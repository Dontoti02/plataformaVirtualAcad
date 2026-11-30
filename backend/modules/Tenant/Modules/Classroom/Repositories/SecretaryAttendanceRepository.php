<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Modules\Admin\Helpers\SystemConfigurationHelper as AdminSystemConfigurationHelper;
use Modules\Shared\Utils\Generate;
use Modules\Tenant\Modules\Export\Repositories\ExportRepository;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\Management\Models\Shift;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\SystemConfiguration\Helpers\SystemConfigurationHelper;
use Modules\Tenant\Modules\User\Helpers\RolHelper;
use Modules\Tenant\Modules\User\Models\Person;

class SecretaryAttendanceRepository
{
    private const CYCLE_ORDER_SQL = "FIELD(cycle.name, 'I','II','III','IV','V','VI','VII','VIII','IX','X')";

    public static function filters(): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $periods = Period::select(['id', 'name', 'status'])
            ->orderBy('name', 'desc')
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'name' => $p->name,
                'status' => $p->status,
                'is_current' => $p->status === 'SIN TERMINO',
            ])
            ->values();

        $current = $periods->firstWhere('is_current', true) ?? $periods->first();

        $studyPrograms = StudyProgram::select(['id', 'name'])
            ->orderBy('name', 'asc')
            ->get()
            ->map(fn ($sp) => ['id' => (int) $sp->id, 'name' => $sp->name])
            ->values();

        $cycles = Cycle::select(['id', 'name'])
            ->orderByRaw("FIELD(name, 'I','II','III','IV','V','VI','VII','VIII','IX','X'), id ASC")
            ->get()
            ->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->name])
            ->values();

        $shifts = Shift::select(['id', 'name'])
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn ($s) => ['id' => (int) $s->id, 'name' => $s->name])
            ->values();

        return [
            'today' => Carbon::now('America/Lima')->toDateString(),
            'current_period_id' => $current ? (int) $current['id'] : null,
            'periods' => $periods,
            'study_programs' => $studyPrograms,
            'cycles' => $cycles,
            'shifts' => $shifts,
            'dpi_threshold' => DpiConfigRepository::DEFAULT_DPI_PERCENTAGE,
            'risk_threshold' => DpiConfigRepository::DEFAULT_RISK_PERCENTAGE,
            'dpi_base_sessions' => DpiConfigRepository::DEFAULT_CLASSES,
            'dpi_min_absences' => DpiConfigRepository::minAbsencesForThreshold(DpiConfigRepository::DEFAULT_CLASSES, DpiConfigRepository::DEFAULT_DPI_PERCENTAGE),
        ];
    }

    public static function list(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $rules = [
            'period_id' => 'nullable|integer|exists:period,id',
            'study_program_id' => 'nullable|integer|exists:study_program,id',
            'cycle_id' => 'nullable|integer|exists:cycle,id',
            'shift_id' => 'nullable|integer|exists:shift,id',
            'start_date' => 'nullable|date|date_format:Y-m-d',
            'end_date' => 'nullable|date|date_format:Y-m-d',
            'only_with_attendance' => 'nullable|boolean',
            'search' => 'nullable|string|max:120',
        ];
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $rules['end_date'] .= '|after_or_equal:start_date';
        }

        $validator = Validator::make($request->all(), $rules, [
            'end_date.after_or_equal' => 'La fecha fin debe ser mayor o igual a la fecha de inicio',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $period = $request->filled('period_id')
            ? Period::find((int) $request->period_id)
            : (Period::where('status', 'SIN TERMINO')->orderBy('name', 'desc')->first()
                ?? Period::orderBy('name', 'desc')->first());

        if (!$period) {
            throw new Exception('No existe periodo académico configurado.');
        }

        $startDate = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? $request->input('end_date') : null;

        $rows = DB::table('classroom')
            ->select([
                'classroom.id as classroom_id',
                'study_program.id as study_program_id',
                'study_program.name as study_program',
                'course.id as course_id',
                'course.name as course',
                'cycle.id as cycle_id',
                'cycle.name as cycle',
                'shift.id as shift_id',
                'shift.name as shift',
                'section.name as section',
                'person.names as teacher_name',
            ])
            ->join('course', 'classroom.course_id', '=', 'course.id')
            ->join('study_program', 'course.study_program_id', '=', 'study_program.id')
            ->join('cycle', 'course.cycle_id', '=', 'cycle.id')
            ->join('shift', 'classroom.shift_id', '=', 'shift.id')
            ->join('section', 'classroom.section_id', '=', 'section.id')
            ->leftJoin('teacher', 'classroom.id', '=', 'teacher.classroom_id')
            ->leftJoin('person', function ($join) {
                $join->on('teacher.person_id', '=', 'person.id')
                    ->whereNull('person.deleted_at');
            })
            ->where('classroom.period_id', (int) $period->id)
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->whereNull('study_program.deleted_at')
            ->orderBy('study_program.name', 'asc')
            ->orderByRaw(self::CYCLE_ORDER_SQL . ' ASC')
            ->orderBy('course.name', 'asc')
            ->orderBy('section.name', 'asc')
            ->get();

        // Deduplicate classrooms if multiple teacher rows exist (preserve first teacher found)
        $classroomRows = [];
        $classroomProgramMap = [];
        foreach ($rows as $row) {
            $cid = (int) $row->classroom_id;
            if (!isset($classroomRows[$cid])) {
                $classroomRows[$cid] = $row;
                $classroomProgramMap[$cid] = (int) $row->study_program_id;
            }
        }
        $classroomIds = array_keys($classroomRows);
        $configsMap = DpiConfigRepository::resolveClassroomConfigsBulk($classroomIds, $classroomProgramMap);

        $studentsCountMap = [];
        $attSummaryMap = [];
        $dpiCountMap = [];
        $riskCountMap = [];

        if (!empty($classroomIds)) {
            $studentsCountMap = DB::table('participant')
                ->selectRaw('classroom_id, COUNT(DISTINCT person_id) as cnt')
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at')
                ->groupBy('classroom_id')
                ->pluck('cnt', 'classroom_id')
                ->all();

            $attBase = DB::table('assistance')
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at');
            if ($startDate) {
                $attBase->whereDate('created_at', '>=', $startDate);
            }
            if ($endDate) {
                $attBase->whereDate('created_at', '<=', $endDate);
            }

            $attRows = (clone $attBase)
                ->selectRaw("
                    classroom_id,
                    COUNT(DISTINCT DATE(created_at)) as sessions_count,
                    MIN(DATE(created_at)) as first_date,
                    MAX(DATE(created_at)) as last_date,
                    SUM(CASE WHEN status = 'attended' THEN 1 ELSE 0 END) as attended_count,
                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
                    SUM(CASE WHEN status = 'absence' THEN 1 ELSE 0 END) as absence_count
                ")
                ->groupBy('classroom_id')
                ->get();

            foreach ($attRows as $ar) {
                $attSummaryMap[(int) $ar->classroom_id] = $ar;
            }

            $personStats = (clone $attBase)
                ->selectRaw("
                    classroom_id,
                    person_id,
                    SUM(CASE WHEN status IN ('attended', 'late', 'absence') THEN 1 ELSE 0 END) as total_marked,
                    SUM(CASE WHEN status = 'absence' THEN 1 ELSE 0 END) as absence_count
                ")
                ->groupBy('classroom_id', 'person_id')
                ->get();

            foreach ($personStats as $ps) {
                $cid = (int) $ps->classroom_id;
                $cfg = $configsMap[$cid] ?? DpiConfigRepository::buildRuleMetrics(DpiConfigRepository::DEFAULT_CLASSES, DpiConfigRepository::DEFAULT_DPI_PERCENTAGE, DpiConfigRepository::DEFAULT_RISK_PERCENTAGE);
                $eval = DpiConfigRepository::evaluateStudentStatus((int) $ps->absence_count, (int) $ps->total_marked, $cfg);
                if ($eval['is_dpi']) {
                    $dpiCountMap[$cid] = ($dpiCountMap[$cid] ?? 0) + 1;
                } elseif ($eval['is_risk']) {
                    $riskCountMap[$cid] = ($riskCountMap[$cid] ?? 0) + 1;
                }
            }
        }

        // Build per-program summary over the whole period (respecting cycle/shift/date filters except study_program_id)
        $programMap = [];
        $allItems = [];
        $filterCycleId = $request->filled('cycle_id') ? (int) $request->input('cycle_id') : null;
        $filterShiftId = $request->filled('shift_id') ? (int) $request->input('shift_id') : null;
        $filterProgramId = $request->filled('study_program_id') ? (int) $request->input('study_program_id') : null;
        $onlyWithAtt = $request->boolean('only_with_attendance', false);
        $search = mb_strtolower(trim((string) $request->input('search', '')), 'UTF-8');

        foreach ($classroomRows as $cid => $row) {
            $att = $attSummaryMap[$cid] ?? null;
            $sessionsCount = $att ? (int) $att->sessions_count : 0;
            $dpiCount = (int) ($dpiCountMap[$cid] ?? 0);
            $riskCount = (int) ($riskCountMap[$cid] ?? 0);
            $studentsCount = (int) ($studentsCountMap[$cid] ?? 0);
            $cfg = $configsMap[$cid] ?? DpiConfigRepository::buildRuleMetrics(DpiConfigRepository::DEFAULT_CLASSES, DpiConfigRepository::DEFAULT_DPI_PERCENTAGE, DpiConfigRepository::DEFAULT_RISK_PERCENTAGE);

            $item = [
                'classroom_id' => $cid,
                'study_program_id' => (int) $row->study_program_id,
                'study_program' => $row->study_program,
                'course_id' => (int) $row->course_id,
                'course' => $row->course,
                'cycle_id' => (int) $row->cycle_id,
                'cycle' => $row->cycle,
                'shift_id' => (int) $row->shift_id,
                'shift' => $row->shift,
                'section' => $row->section,
                'teacher_name' => $row->teacher_name ?: null,
                'students_count' => $studentsCount,
                'sessions_count' => $sessionsCount,
                'first_date' => $att?->first_date,
                'last_date' => $att?->last_date,
                'attended_count' => $att ? (int) $att->attended_count : 0,
                'late_count' => $att ? (int) $att->late_count : 0,
                'absence_count' => $att ? (int) $att->absence_count : 0,
                'dpi_count' => $dpiCount,
                'risk_count' => $riskCount,
                'configured_classes' => $cfg['total_classes'],
                'dpi_percentage' => $cfg['dpi_percentage'],
                'risk_percentage' => $cfg['risk_percentage'],
                'dpi_min_absences' => $cfg['dpi_min_absences'],
                'has_attendance' => $sessionsCount > 0,
            ];

            if (
                ($filterCycleId === null || $item['cycle_id'] === $filterCycleId) &&
                ($filterShiftId === null || $item['shift_id'] === $filterShiftId)
            ) {
                $pid = $item['study_program_id'];
                if (!isset($programMap[$pid])) {
                    $programMap[$pid] = [
                        'id' => $pid,
                        'name' => $item['study_program'],
                        'total_classrooms' => 0,
                        'with_attendance' => 0,
                        'sessions_count' => 0,
                        'dpi_alerts' => 0,
                        'risk_alerts' => 0,
                    ];
                }
                $programMap[$pid]['total_classrooms']++;
                if ($item['has_attendance']) {
                    $programMap[$pid]['with_attendance']++;
                    $programMap[$pid]['sessions_count'] += $item['sessions_count'];
                }
                $programMap[$pid]['dpi_alerts'] += $item['dpi_count'];
                $programMap[$pid]['risk_alerts'] += $item['risk_count'];
            }

            if ($filterProgramId !== null && $item['study_program_id'] !== $filterProgramId) {
                continue;
            }
            if ($filterCycleId !== null && $item['cycle_id'] !== $filterCycleId) {
                continue;
            }
            if ($filterShiftId !== null && $item['shift_id'] !== $filterShiftId) {
                continue;
            }
            if ($onlyWithAtt && !$item['has_attendance']) {
                continue;
            }
            if ($search !== '') {
                $haystack = mb_strtolower(
                    implode(' ', [
                        $item['study_program'],
                        $item['course'],
                        $item['cycle'],
                        $item['shift'],
                        $item['section'],
                        $item['teacher_name'] ?? '',
                    ]),
                    'UTF-8'
                );
                if (mb_strpos($haystack, $search) === false) {
                    continue;
                }
            }

            $allItems[] = $item;
        }

        $programsList = array_values($programMap);
        usort($programsList, fn ($a, $b) => strcmp($a['name'], $b['name']));

        $summary = [
            'total_classrooms' => count($allItems),
            'with_attendance' => count(array_filter($allItems, fn ($i) => $i['has_attendance'])),
            'sessions_count' => array_sum(array_column($allItems, 'sessions_count')),
            'total_students' => array_sum(array_column($allItems, 'students_count')),
            'dpi_alerts' => array_sum(array_column($allItems, 'dpi_count')),
            'risk_alerts' => array_sum(array_column($allItems, 'risk_count')),
        ];

        return [
            'period' => [
                'id' => (int) $period->id,
                'name' => $period->name,
                'status' => $period->status,
            ],
            'summary' => $summary,
            'study_programs' => $programsList,
            'classrooms' => $allItems,
        ];
    }

    public static function classroomDetail(int $classroomId, Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $subRequest = new Request([
            'classroom_id' => $classroomId,
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
        ]);

        [$result, $classroom, $participants, $meta] = AssistanceRepository::consolidated($subRequest);

        $dates = $result->pluck('date')->unique()->sort()->values()->all();
        $matrix = [];
        foreach ($result as $entry) {
            $matrix[(int) $entry->person_id][$entry->date] = $entry->assistance;
        }

        return [
            'classroom' => [
                'id' => (int) $classroom->id,
                'study_program' => $classroom->course?->studyProgram?->name ?? '-',
                'course' => $classroom->course?->name ?? '-',
                'period' => $classroom->period?->name ?? '-',
                'cycle' => $classroom->course?->cycle?->name ?? '-',
                'shift' => $classroom->shift?->name ?? '-',
                'section' => $classroom->section?->name ?? '-',
                'teacher_name' => $meta['teacher_name'] ?? '-',
            ],
            'meta' => $meta,
            'dates' => $dates,
            'participants' => $participants->values()->toArray(),
            'matrix' => $matrix,
        ];
    }

    public static function exportProgramZip(string $type, Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $format = strtolower(trim($type));
        if (!in_array($format, ['xlsx', 'pdf'], true)) {
            throw new Exception('Tipo de exportación no admitido.');
        }

        $dataList = self::list($request);
        $classrooms = array_values(array_filter(
            $dataList['classrooms'],
            fn ($item) => (int) $item['sessions_count'] > 0
        ));

        if (empty($classrooms)) {
            throw new Exception('No existen unidades didácticas con asistencias registradas para los filtros seleccionados.');
        }

        @set_time_limit(180);

        $info = (object) [
            'institutionName' => strtoupper(SystemConfigurationHelper::getInstitutionName()),
            'institutionLogo' => SystemConfigurationHelper::getInstitutionLogo(),
            'applicationName' => strtoupper(AdminSystemConfigurationHelper::getName()),
            'date' => Carbon::now()->isoFormat('dddd, D [de] MMMM [del] YYYY'),
        ];

        $startDate = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? $request->input('end_date') : null;

        $files = [];
        foreach ($classrooms as $idx => $item) {
            $subReq = new Request([
                'classroom_id' => $item['classroom_id'],
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);

            [$exportData, $template, $view] = ExportRepository::exportAttendanceConsolidated($subReq, $info);

            if ($format === 'xlsx') {
                [$binary] = Generate::generateXlsx($template, $exportData);
            } else {
                [$binary] = Generate::generatePdf($view, $exportData);
            }

            $prefix = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
            $rawName = implode('_', [
                $prefix,
                $item['study_program'],
                $item['course'],
                $item['cycle'],
                $item['section'],
            ]);
            $safeName = substr(Generate::sanitizeFilename($rawName), 0, 95) . '.' . $format;
            $files[] = [$binary, $safeName];
        }

        $programTitle = 'asistencias_' . $dataList['period']['name'];
        if ($request->filled('study_program_id')) {
            $sp = StudyProgram::find((int) $request->input('study_program_id'));
            if ($sp) {
                $programTitle .= '_' . $sp->name;
            }
        } else {
            $programTitle .= '_programas';
        }
        $programTitle .= '_' . $format;

        return Generate::generateZip($files, $programTitle);
    }

    public static function listStudents(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $validator = Validator::make($request->all(), [
            'period_id'        => 'nullable|integer|exists:period,id',
            'study_program_id' => 'nullable|integer|exists:study_program,id',
            'search'           => 'nullable|string|max:120',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $query = DB::table('student')
            ->select([
                'person.id',
                'person.document_number',
                'person.names',
            ])
            ->join('person', 'student.person_id', '=', 'person.id')
            ->whereNull('student.deleted_at')
            ->whereNull('person.deleted_at');

        if ($request->filled('period_id')) {
            $query->where('student.period_id', (int) $request->input('period_id'));
        }
        if ($request->filled('study_program_id')) {
            $query->where('student.study_program_id', (int) $request->input('study_program_id'));
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('person.names', 'like', $like)
                    ->orWhere('person.document_number', 'like', $like);
            });
        }

        return $query
            ->groupBy('person.id', 'person.document_number', 'person.names')
            ->orderBy('person.names', 'asc')
            ->limit(100)
            ->get()
            ->map(fn ($row) => [
                'id'              => (int) $row->id,
                'document_number' => (string) ($row->document_number ?? ''),
                'names'           => (string) $row->names,
            ])
            ->all();
    }

    public static function studentAttendance(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $rules = [
            'person_id'  => 'required|integer|exists:person,id',
            'period_id'  => 'nullable|integer|exists:period,id',
            'start_date' => 'nullable|date|date_format:Y-m-d',
            'end_date'   => 'nullable|date|date_format:Y-m-d',
        ];
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $rules['end_date'] .= '|after_or_equal:start_date';
        }
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $personId = (int) $request->input('person_id');
        $person = Person::byKey('id', $personId);
        $period = $request->filled('period_id') ? Period::find((int) $request->input('period_id')) : null;
        $startDate = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? $request->input('end_date') : null;

        $classroomRows = DB::table('participant')
            ->select([
                'classroom.id as classroom_id',
                'period.id as period_id',
                'period.name as period_name',
                'study_program.id as study_program_id',
                'study_program.name as study_program',
                'course.name as course',
                'cycle.name as cycle',
                'shift.name as shift',
                'section.name as section',
                'teacher_person.names as teacher_name',
            ])
            ->join('classroom', 'participant.classroom_id', '=', 'classroom.id')
            ->join('period', 'classroom.period_id', '=', 'period.id')
            ->join('course', 'classroom.course_id', '=', 'course.id')
            ->join('study_program', 'course.study_program_id', '=', 'study_program.id')
            ->join('cycle', 'course.cycle_id', '=', 'cycle.id')
            ->join('shift', 'classroom.shift_id', '=', 'shift.id')
            ->join('section', 'classroom.section_id', '=', 'section.id')
            ->leftJoin('teacher', 'classroom.id', '=', 'teacher.classroom_id')
            ->leftJoin('person as teacher_person', function ($join) {
                $join->on('teacher.person_id', '=', 'teacher_person.id')
                    ->whereNull('teacher_person.deleted_at');
            })
            ->where('participant.person_id', $personId)
            ->whereNull('participant.deleted_at')
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->when($period, fn ($q) => $q->where('classroom.period_id', (int) $period->id))
            ->orderBy('period.name', 'desc')
            ->orderByRaw(self::CYCLE_ORDER_SQL . ' ASC')
            ->orderBy('course.name', 'asc')
            ->get();

        $dedup = [];
        $progMap = [];
        foreach ($classroomRows as $row) {
            $cid = (int) $row->classroom_id;
            if (!isset($dedup[$cid])) {
                $dedup[$cid] = $row;
                $progMap[$cid] = (int) $row->study_program_id;
            }
        }

        $classroomIds = array_keys($dedup);
        $configsMap = DpiConfigRepository::resolveClassroomConfigsBulk($classroomIds, $progMap);

        $sessionsByRoom = [];
        $recordsByRoom = [];

        if (!empty($classroomIds)) {
            $sessQ = DB::table('assistance')
                ->selectRaw('classroom_id, COUNT(DISTINCT DATE(created_at)) as sessions_count')
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at');
            if ($startDate) {
                $sessQ->whereDate('created_at', '>=', $startDate);
            }
            if ($endDate) {
                $sessQ->whereDate('created_at', '<=', $endDate);
            }
            $sessionsByRoom = $sessQ->groupBy('classroom_id')->pluck('sessions_count', 'classroom_id')->all();

            $recQ = DB::table('assistance')
                ->select([
                    'assistance.classroom_id',
                    DB::raw('DATE(assistance.created_at) as att_date'),
                    'assistance.status',
                    'assistance.reason',
                    DB::raw('COALESCE(content_group.title, assistance.session_name) as session_name'),
                ])
                ->leftJoin('content_group', function ($join) {
                    $join->on('assistance.content_group_id', '=', 'content_group.id')
                        ->whereNull('content_group.deleted_at');
                })
                ->whereIn('assistance.classroom_id', $classroomIds)
                ->where('assistance.person_id', $personId)
                ->whereNull('assistance.deleted_at');

            if ($startDate) {
                $recQ->whereDate('assistance.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $recQ->whereDate('assistance.created_at', '<=', $endDate);
            }

            $attRecords = $recQ->orderBy('att_date', 'asc')->get();
            foreach ($attRecords as $r) {
                $recordsByRoom[(int) $r->classroom_id][] = $r;
            }
        }

        $courses = [];
        $totAttended = 0;
        $totLate = 0;
        $totAbsence = 0;
        $withAttCourses = 0;
        $dpiCourses = 0;
        $riskCourses = 0;

        foreach ($dedup as $cid => $row) {
            $recs = $recordsByRoom[$cid] ?? [];
            $attended = 0;
            $late = 0;
            $absence = 0;
            $formattedRecs = [];

            foreach ($recs as $r) {
                $code = '';
                $label = 'Sin marcar';
                if ($r->status === 'attended') {
                    $attended++;
                    $code = 'P';
                    $label = 'Presente';
                } elseif ($r->status === 'late') {
                    $late++;
                    $code = 'T';
                    $label = 'Tardanza';
                } elseif ($r->status === 'absence') {
                    $absence++;
                    $code = 'F';
                    $label = 'Falta';
                }
                $formattedRecs[] = [
                    'date'         => $r->att_date,
                    'status'       => $r->status,
                    'code'         => $code,
                    'label'        => $label,
                    'session_name' => $r->session_name ? trim((string) $r->session_name) : null,
                    'reason'       => $r->reason,
                ];
            }

            $totalMarked = $attended + $late + $absence;
            $cfg = $configsMap[$cid] ?? DpiConfigRepository::buildRuleMetrics(DpiConfigRepository::DEFAULT_CLASSES, DpiConfigRepository::DEFAULT_DPI_PERCENTAGE, DpiConfigRepository::DEFAULT_RISK_PERCENTAGE);
            $eval = DpiConfigRepository::evaluateStudentStatus($absence, $totalMarked, $cfg);

            $sessionsCount = (int) ($sessionsByRoom[$cid] ?? 0);
            if ($sessionsCount > 0 || $totalMarked > 0) {
                $withAttCourses++;
            }
            $totAttended += $attended;
            $totLate += $late;
            $totAbsence += $absence;
            if ($eval['is_dpi']) {
                $dpiCourses++;
            } elseif ($eval['is_risk']) {
                $riskCourses++;
            }

            $courses[] = [
                'classroom_id'       => $cid,
                'period_id'          => (int) $row->period_id,
                'period_name'        => $row->period_name,
                'study_program'      => $row->study_program,
                'course'             => $row->course,
                'cycle'              => $row->cycle,
                'shift'              => $row->shift,
                'section'            => $row->section,
                'teacher_name'       => $row->teacher_name ?: '-',
                'sessions_count'     => $sessionsCount,
                'total_classes'      => $cfg['total_classes'],
                'dpi_percentage'     => $cfg['dpi_percentage'],
                'dpi_min_absences'   => $cfg['dpi_min_absences'],
                'attended'           => $attended,
                'late'               => $late,
                'absence'            => $absence,
                'total_marked'       => $totalMarked,
                'absence_percentage' => $eval['absence_percentage'],
                'is_dpi'             => $eval['is_dpi'],
                'is_risk'            => $eval['is_risk'],
                'condition'          => $eval['condition'],
                'records'            => $formattedRecs,
            ];
        }

        return [
            'person' => [
                'id'              => (int) $person->id,
                'document_number' => (string) ($person->document_number ?? '-'),
                'names'           => (string) $person->names,
                'email'           => $person->email,
                'phone'           => $person->phone,
            ],
            'period' => $period ? [
                'id'   => (int) $period->id,
                'name' => $period->name,
            ] : null,
            'filters' => [
                'start_date' => $startDate,
                'end_date'   => $endDate,
            ],
            'summary' => [
                'total_courses'           => count($courses),
                'courses_with_attendance' => $withAttCourses,
                'attended'                => $totAttended,
                'late'                    => $totLate,
                'absence'                 => $totAbsence,
                'dpi_courses'             => $dpiCourses,
                'risk_courses'            => $riskCourses,
            ],
            'courses' => $courses,
        ];
    }

    public static function exportSummaryData(Request $request): array
    {
        $dataList = self::list($request);
        $onlyWithAtt = $request->boolean('only_with_attendance', true);
        $classrooms = $onlyWithAtt
            ? array_values(array_filter($dataList['classrooms'], fn ($c) => !empty($c['has_attendance'])))
            : $dataList['classrooms'];

        $studyProgramName = 'Todos los programas';
        if ($request->filled('study_program_id')) {
            $sp = StudyProgram::find((int) $request->input('study_program_id'));
            if ($sp) {
                $studyProgramName = $sp->name;
            }
        }

        $cycleLabel = 'Todos los ciclos';
        if ($request->filled('cycle_id')) {
            $cy = Cycle::find((int) $request->input('cycle_id'));
            if ($cy) {
                $cycleLabel = 'Ciclo ' . $cy->name;
            }
        }

        $shiftLabel = 'Todos los turnos';
        if ($request->filled('shift_id')) {
            $sh = Shift::find((int) $request->input('shift_id'));
            if ($sh) {
                $shiftLabel = $sh->name;
            }
        }

        $rows = array_values(array_map(function ($item, $idx) {
            return [
                'number'         => $idx + 1,
                'study_program'  => $item['study_program'],
                'course'         => $item['course'],
                'cycle_section'  => 'Ciclo ' . $item['cycle'] . ' · ' . $item['shift'] . ' · Sec. ' . $item['section'],
                'teacher_name'   => $item['teacher_name'] ?: '-',
                'students_count' => (int) $item['students_count'],
                'sessions_count' => (int) $item['sessions_count'],
                'attended_count' => (int) $item['attended_count'],
                'late_count'     => (int) $item['late_count'],
                'absence_count'  => (int) $item['absence_count'],
                'risk_count'     => (int) $item['risk_count'],
                'dpi_count'      => (int) $item['dpi_count'],
            ];
        }, $classrooms, array_keys($classrooms)));

        return [
            'period'             => $dataList['period'],
            'study_program_name' => $studyProgramName,
            'cycle_label'        => $cycleLabel,
            'shift_label'        => $shiftLabel,
            'start_date'         => $request->filled('start_date') ? $request->input('start_date') : null,
            'end_date'           => $request->filled('end_date') ? $request->input('end_date') : null,
            'summary'            => $dataList['summary'],
            'rows'               => $rows,
        ];
    }
}
