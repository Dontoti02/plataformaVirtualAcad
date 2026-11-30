<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\Management\Models\Shift;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\User\Helpers\RolHelper;

class DpiReportRepository
{
    private const CYCLE_ORDER_SQL = "FIELD(cycle.name, 'I','II','III','IV','V','VI','VII','VIII','IX','X')";

    public static function filters(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $periods = Period::select(['id', 'name', 'status'])
            ->orderBy('name', 'desc')
            ->get()
            ->map(fn ($p) => [
                'id'         => (int) $p->id,
                'name'       => $p->name,
                'status'     => $p->status,
                'is_current' => $p->status === 'SIN TERMINO',
            ])
            ->values();

        $current = $periods->firstWhere('is_current', true) ?? $periods->first();
        $periodId = $request->filled('period_id')
            ? (int) $request->input('period_id')
            : ($current ? (int) $current['id'] : null);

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

        $classrooms = [];
        if ($periodId) {
            $classrooms = DB::table('classroom')
                ->select([
                    'classroom.id',
                    'course.study_program_id',
                    'course.cycle_id',
                    'classroom.shift_id',
                    'course.name as course',
                    'cycle.name as cycle',
                    'shift.name as shift',
                    'section.name as section',
                    'study_program.name as study_program',
                ])
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->join('study_program', 'course.study_program_id', '=', 'study_program.id')
                ->join('cycle', 'course.cycle_id', '=', 'cycle.id')
                ->join('shift', 'classroom.shift_id', '=', 'shift.id')
                ->join('section', 'classroom.section_id', '=', 'section.id')
                ->where('classroom.period_id', $periodId)
                ->whereNull('classroom.deleted_at')
                ->whereNull('course.deleted_at')
                ->orderBy('study_program.name', 'asc')
                ->orderByRaw(self::CYCLE_ORDER_SQL . ' ASC')
                ->orderBy('course.name', 'asc')
                ->get()
                ->map(fn ($c) => [
                    'id'               => (int) $c->id,
                    'study_program_id' => (int) $c->study_program_id,
                    'cycle_id'         => (int) $c->cycle_id,
                    'shift_id'         => (int) $c->shift_id,
                    'course'           => $c->course,
                    'label'            => $c->course . ' (Ciclo ' . $c->cycle . ' · ' . $c->shift . ' · Sec. ' . $c->section . ')',
                    'study_program'    => $c->study_program,
                ])
                ->values()
                ->all();
        }

        return [
            'today'             => Carbon::now('America/Lima')->toDateString(),
            'current_period_id' => $current ? (int) $current['id'] : null,
            'periods'           => $periods,
            'study_programs'    => $studyPrograms,
            'cycles'            => $cycles,
            'shifts'            => $shifts,
            'classrooms'        => $classrooms,
        ];
    }

    public static function list(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $rules = [
            'period_id'        => 'nullable|integer|exists:period,id',
            'study_program_id' => 'nullable|integer|exists:study_program,id',
            'cycle_id'         => 'nullable|integer|exists:cycle,id',
            'shift_id'         => 'nullable|integer|exists:shift,id',
            'classroom_id'     => 'nullable|integer|exists:classroom,id',
            'condition'        => 'nullable|string|in:dpi,risk,all_alerts,with_absences',
            'start_date'       => 'nullable|date|date_format:Y-m-d',
            'end_date'         => 'nullable|date|date_format:Y-m-d',
            'search'           => 'nullable|string|max:120',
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
            ? Period::find((int) $request->input('period_id'))
            : (Period::where('status', 'SIN TERMINO')->orderBy('name', 'desc')->first()
                ?? Period::orderBy('name', 'desc')->first());

        if (!$period) {
            throw new Exception('No existe periodo académico configurado.');
        }

        $conditionFilter = (string) $request->input('condition', 'dpi');
        $filterProgramId = $request->filled('study_program_id') ? (int) $request->input('study_program_id') : null;
        $filterCycleId = $request->filled('cycle_id') ? (int) $request->input('cycle_id') : null;
        $filterShiftId = $request->filled('shift_id') ? (int) $request->input('shift_id') : null;
        $filterClassroomId = $request->filled('classroom_id') ? (int) $request->input('classroom_id') : null;
        $startDate = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? $request->input('end_date') : null;
        $search = mb_strtolower(trim((string) $request->input('search', '')), 'UTF-8');

        $roomRows = DB::table('classroom')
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
                'teacher_person.names as teacher_name',
            ])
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
            ->where('classroom.period_id', (int) $period->id)
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->whereNull('study_program.deleted_at')
            ->when($filterCycleId !== null, fn ($q) => $q->where('cycle.id', $filterCycleId))
            ->when($filterShiftId !== null, fn ($q) => $q->where('shift.id', $filterShiftId))
            ->when($filterClassroomId !== null, fn ($q) => $q->where('classroom.id', $filterClassroomId))
            ->orderBy('study_program.name', 'asc')
            ->orderByRaw(self::CYCLE_ORDER_SQL . ' ASC')
            ->orderBy('course.name', 'asc')
            ->get();

        $allRoomMap = [];
        $allProgMap = [];
        foreach ($roomRows as $row) {
            $cid = (int) $row->classroom_id;
            if (!isset($allRoomMap[$cid])) {
                $allRoomMap[$cid] = $row;
                $allProgMap[$cid] = (int) $row->study_program_id;
            }
        }

        $allClassroomIds = array_keys($allRoomMap);
        $configsMap = DpiConfigRepository::resolveClassroomConfigsBulk($allClassroomIds, $allProgMap);

        $programBreakdown = [];
        foreach ($allRoomMap as $row) {
            $pid = (int) $row->study_program_id;
            if (!isset($programBreakdown[$pid])) {
                $programBreakdown[$pid] = [
                    'id'         => $pid,
                    'name'       => $row->study_program,
                    'dpi_cases'  => 0,
                    'risk_cases' => 0,
                    'absences_cases' => 0,
                ];
            }
        }

        $allCases = [];
        $dpiStudentSet = [];
        $riskStudentSet = [];
        $dpiClassroomSet = [];
        $dpiProgramSet = [];
        $totalDpiCases = 0;
        $totalRiskCases = 0;
        $totalWithAbsences = 0;

        if (!empty($allClassroomIds)) {
            $sessionsQ = DB::table('assistance')
                ->selectRaw('classroom_id, COUNT(DISTINCT DATE(created_at)) as sessions_count')
                ->whereIn('classroom_id', $allClassroomIds)
                ->whereNull('deleted_at');
            if ($startDate) {
                $sessionsQ->whereDate('created_at', '>=', $startDate);
            }
            if ($endDate) {
                $sessionsQ->whereDate('created_at', '<=', $endDate);
            }
            $sessionsMap = $sessionsQ->groupBy('classroom_id')->pluck('sessions_count', 'classroom_id')->all();

            $statsQ = DB::table('assistance')
                ->selectRaw("
                    assistance.classroom_id,
                    assistance.person_id,
                    person.document_number,
                    person.names as student_names,
                    MAX(participant.score) as score,
                    SUM(CASE WHEN assistance.status = 'attended' THEN 1 ELSE 0 END) as attended,
                    SUM(CASE WHEN assistance.status = 'late' THEN 1 ELSE 0 END) as late,
                    SUM(CASE WHEN assistance.status = 'absence' THEN 1 ELSE 0 END) as absence,
                    SUM(CASE WHEN assistance.status IN ('attended', 'late', 'absence') THEN 1 ELSE 0 END) as total_marked
                ")
                ->join('person', 'assistance.person_id', '=', 'person.id')
                ->leftJoin('participant', function ($join) {
                    $join->on('assistance.classroom_id', '=', 'participant.classroom_id')
                        ->on('assistance.person_id', '=', 'participant.person_id')
                        ->whereNull('participant.deleted_at');
                })
                ->whereIn('assistance.classroom_id', $allClassroomIds)
                ->whereNull('assistance.deleted_at')
                ->whereNull('person.deleted_at');

            if ($startDate) {
                $statsQ->whereDate('assistance.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $statsQ->whereDate('assistance.created_at', '<=', $endDate);
            }

            $personStats = $statsQ
                ->groupBy('assistance.classroom_id', 'assistance.person_id', 'person.document_number', 'person.names')
                ->get();

            foreach ($personStats as $ps) {
                $cid = (int) $ps->classroom_id;
                $room = $allRoomMap[$cid] ?? null;
                if (!$room) {
                    continue;
                }

                $absence = (int) $ps->absence;
                $totalMarked = (int) $ps->total_marked;
                if ($totalMarked <= 0 && $absence <= 0) {
                    continue;
                }

                $cfg = $configsMap[$cid] ?? DpiConfigRepository::buildRuleMetrics(
                    DpiConfigRepository::DEFAULT_CLASSES,
                    DpiConfigRepository::DEFAULT_DPI_PERCENTAGE,
                    DpiConfigRepository::DEFAULT_RISK_PERCENTAGE
                );
                $eval = DpiConfigRepository::evaluateStudentStatus($absence, $totalMarked, $cfg);

                $pid = (int) $room->study_program_id;
                if ($eval['is_dpi']) {
                    $programBreakdown[$pid]['dpi_cases']++;
                } elseif ($eval['is_risk']) {
                    $programBreakdown[$pid]['risk_cases']++;
                }
                if ($absence > 0) {
                    $programBreakdown[$pid]['absences_cases']++;
                }

                // Apply study_program_id filter for summary/list metrics
                if ($filterProgramId !== null && $pid !== $filterProgramId) {
                    continue;
                }

                if ($eval['is_dpi']) {
                    $totalDpiCases++;
                    $dpiStudentSet[(int) $ps->person_id] = true;
                    $dpiClassroomSet[$cid] = true;
                    $dpiProgramSet[$pid] = true;
                } elseif ($eval['is_risk']) {
                    $totalRiskCases++;
                    $riskStudentSet[(int) $ps->person_id] = true;
                }
                if ($absence > 0) {
                    $totalWithAbsences++;
                }

                $matchesCondition = match ($conditionFilter) {
                    'dpi'           => $eval['is_dpi'],
                    'risk'          => $eval['is_risk'],
                    'all_alerts'    => $eval['is_dpi'] || $eval['is_risk'],
                    'with_absences' => $absence > 0,
                    default         => $eval['is_dpi'],
                };
                if (!$matchesCondition) {
                    continue;
                }

                $item = [
                    'classroom_id'       => $cid,
                    'person_id'          => (int) $ps->person_id,
                    'document_number'    => (string) ($ps->document_number ?? '-'),
                    'student_names'      => (string) $ps->student_names,
                    'study_program_id'   => $pid,
                    'study_program'      => (string) $room->study_program,
                    'course'             => (string) $room->course,
                    'cycle'              => (string) $room->cycle,
                    'shift'              => (string) $room->shift,
                    'section'            => (string) $room->section,
                    'teacher_name'       => (string) ($room->teacher_name ?: '-'),
                    'sessions_marked'    => (int) ($sessionsMap[$cid] ?? 0),
                    'total_classes'      => (int) $cfg['total_classes'],
                    'attended'           => (int) $ps->attended,
                    'late'               => (int) $ps->late,
                    'absence'            => $absence,
                    'total_marked'       => $totalMarked,
                    'absence_percentage' => (float) $eval['absence_percentage'],
                    'dpi_percentage'     => (float) $cfg['dpi_percentage'],
                    'risk_percentage'    => (float) $cfg['risk_percentage'],
                    'dpi_min_absences'   => (int) $cfg['dpi_min_absences'],
                    'is_dpi'             => (bool) $eval['is_dpi'],
                    'is_risk'            => (bool) $eval['is_risk'],
                    'condition'          => (string) $eval['condition'],
                    'score'              => $ps->score !== null ? (float) $ps->score : null,
                ];

                if ($search !== '') {
                    $haystack = mb_strtolower(
                        implode(' ', [
                            $item['document_number'],
                            $item['student_names'],
                            $item['study_program'],
                            $item['course'],
                            $item['teacher_name'],
                            $item['cycle'],
                            $item['section'],
                        ]),
                        'UTF-8'
                    );
                    if (mb_strpos($haystack, $search) === false) {
                        continue;
                    }
                }

                $allCases[] = $item;
            }
        }

        usort($allCases, function ($a, $b) {
            if ($a['is_dpi'] !== $b['is_dpi']) {
                return $a['is_dpi'] ? -1 : 1;
            }
            if ($a['absence_percentage'] !== $b['absence_percentage']) {
                return $b['absence_percentage'] <=> $a['absence_percentage'];
            }
            if ($a['absence'] !== $b['absence']) {
                return $b['absence'] <=> $a['absence'];
            }
            return strcmp($a['student_names'], $b['student_names']);
        });

        $breakdownList = array_values($programBreakdown);
        usort($breakdownList, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return [
            'period' => [
                'id'     => (int) $period->id,
                'name'   => $period->name,
                'status' => $period->status,
            ],
            'summary' => [
                'total_dpi_cases'      => $totalDpiCases,
                'unique_dpi_students'  => count($dpiStudentSet),
                'total_risk_cases'     => $totalRiskCases,
                'unique_risk_students' => count($riskStudentSet),
                'total_with_absences'  => $totalWithAbsences,
                'affected_classrooms'  => count($dpiClassroomSet),
                'affected_programs'    => count($dpiProgramSet),
                'showing_count'        => count($allCases),
            ],
            'programs_breakdown' => $breakdownList,
            'rows'               => $allCases,
        ];
    }

    public static function exportData(Request $request): array
    {
        $result = self::list($request);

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

        $conditionLabels = [
            'dpi'           => 'Solo Desaprobados por Inasistencia (DPI)',
            'risk'          => 'Solo Estudiantes en Riesgo de DPI',
            'all_alerts'    => 'Desaprobados (DPI) y En Riesgo',
            'with_absences' => 'Todos los Estudiantes con Inasistencias',
        ];
        $conditionKey = (string) $request->input('condition', 'dpi');

        $rows = array_values(array_map(function ($item, $idx) {
            return [
                'number'             => $idx + 1,
                'document_number'    => $item['document_number'],
                'student_names'      => $item['student_names'],
                'study_program'      => $item['study_program'],
                'course'             => $item['course'],
                'cycle_section'      => 'Ciclo ' . $item['cycle'] . ' · ' . $item['shift'] . ' · Sec. ' . $item['section'],
                'teacher_name'       => $item['teacher_name'],
                'attended'           => $item['attended'],
                'late'               => $item['late'],
                'absence'            => $item['absence'],
                'total_classes'      => $item['total_classes'],
                'absence_percentage' => number_format((float) $item['absence_percentage'], 1) . '%',
                'dpi_threshold'      => number_format((float) $item['dpi_percentage'], 0) . '%',
                'condition'          => $item['condition'],
                'is_dpi'             => $item['is_dpi'],
                'is_risk'            => $item['is_risk'],
            ];
        }, $result['rows'], array_keys($result['rows'])));

        return [
            'period'             => $result['period'],
            'study_program_name' => $studyProgramName,
            'cycle_label'        => $cycleLabel,
            'shift_label'        => $shiftLabel,
            'condition_label'    => $conditionLabels[$conditionKey] ?? $conditionLabels['dpi'],
            'start_date'         => $request->filled('start_date') ? $request->input('start_date') : null,
            'end_date'           => $request->filled('end_date') ? $request->input('end_date') : null,
            'summary'            => $result['summary'],
            'rows'               => $rows,
        ];
    }
}
