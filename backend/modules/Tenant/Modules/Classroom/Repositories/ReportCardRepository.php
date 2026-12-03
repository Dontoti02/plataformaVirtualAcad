<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Enums\AnswerStatus;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Helpers\RolHelper;
use Modules\Tenant\Modules\User\Models\Person;
use Modules\Tenant\Modules\User\Models\User;

class ReportCardRepository
{
    public const PASSING_SCORE = 13.0;
    private const CYCLE_ORDER_SQL = "FIELD(cycle.name, 'I','II','III','IV','V','VI','VII','VIII','IX','X')";

    public static function filters(): array
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        if (!$user || !in_array((int) $user->rol_id, [RolTenant::SECRETARY, RolTenant::ADMINISTRADOR, RolTenant::STUDENT], true)) {
            throw new Exception('No tienes permisos para realizar esta acción');
        }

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

        $defaultPeriod = $periods->firstWhere('status', 'TERMINADO') ?? $periods->first();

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

        return [
            'default_period_id' => $defaultPeriod ? (int) $defaultPeriod['id'] : null,
            'periods'           => $periods,
            'study_programs'    => $studyPrograms,
            'cycles'            => $cycles,
        ];
    }

    public static function listStudents(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $validator = Validator::make($request->all(), [
            'period_id'        => 'required|integer|exists:period,id',
            'study_program_id' => 'nullable|integer|exists:study_program,id',
            'cycle_id'         => 'nullable|integer|exists:cycle,id',
            'search'           => 'nullable|string|max:120',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $periodId = (int) $request->input('period_id');
        $studyProgramId = $request->filled('study_program_id') ? (int) $request->input('study_program_id') : null;
        $cycleId = $request->filled('cycle_id') ? (int) $request->input('cycle_id') : null;
        $search = trim((string) $request->input('search', ''));

        $query = DB::table('participant')
            ->selectRaw("
                person.id,
                person.document_number,
                person.names,
                MIN(study_program.name) as study_program,
                MIN(cycle.name) as cycle
            ")
            ->join('person', 'participant.person_id', '=', 'person.id')
            ->join('classroom', 'participant.classroom_id', '=', 'classroom.id')
            ->join('course', 'classroom.course_id', '=', 'course.id')
            ->join('study_program', 'course.study_program_id', '=', 'study_program.id')
            ->join('cycle', 'course.cycle_id', '=', 'cycle.id')
            ->where('classroom.period_id', $periodId)
            ->whereNull('participant.deleted_at')
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->whereNull('person.deleted_at')
            ->when($studyProgramId !== null, fn ($q) => $q->where('course.study_program_id', $studyProgramId))
            ->when($cycleId !== null, fn ($q) => $q->where('course.cycle_id', $cycleId));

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
            ->limit($studyProgramId !== null ? 800 : 120)
            ->get()
            ->map(fn ($row) => [
                'id'              => (int) $row->id,
                'document_number' => (string) ($row->document_number ?? ''),
                'names'           => (string) $row->names,
                'study_program'   => (string) $row->study_program,
                'cycle'           => (string) $row->cycle,
                'label'           => trim(($row->document_number ? $row->document_number . ' - ' : '') . $row->names),
            ])
            ->all();
    }

    public static function get(Request $request): array
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $isStudent = $user && ((int) $user->rol_id === RolTenant::STUDENT);

        if (!$user || (!$isStudent && !in_array((int) $user->rol_id, [RolTenant::SECRETARY, RolTenant::ADMINISTRADOR], true))) {
            throw new Exception('No tienes permisos para realizar esta acción');
        }

        $rules = [
            'period_id'        => 'required|integer|exists:period,id',
            'person_id'        => ($isStudent ? 'nullable' : 'required') . '|integer|exists:person,id',
            'study_program_id' => 'nullable|integer|exists:study_program,id',
            'cycle_id'         => 'nullable|integer|exists:cycle,id',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $periodId = (int) $request->input('period_id');
        $personId = $isStudent ? (int) $user->person_id : (int) $request->input('person_id');
        $studyProgramId = $request->filled('study_program_id') ? (int) $request->input('study_program_id') : null;
        $cycleId = $request->filled('cycle_id') ? (int) $request->input('cycle_id') : null;

        $person = Person::byKey('id', $personId);
        $period = Period::byKey('id', $periodId);
        $isFinishedPeriod = $period->status === 'TERMINADO';

        $studentRow = DB::table('student')
            ->select([
                'student.id',
                'student.status',
                'student.registration_date',
                'study_program.id as study_program_id',
                'study_program.name as study_program',
                'cycle.id as cycle_id',
                'cycle.name as cycle',
            ])
            ->join('study_program', 'student.study_program_id', '=', 'study_program.id')
            ->join('cycle', 'student.cycle_id', '=', 'cycle.id')
            ->where('student.period_id', $periodId)
            ->where('student.person_id', $personId)
            ->whereNull('student.deleted_at')
            ->when($studyProgramId !== null, fn ($q) => $q->where('student.study_program_id', $studyProgramId))
            ->first();

        $rawCourses = DB::table('participant')
            ->select([
                'classroom.id as classroom_id',
                'course.id as course_id',
                'course.name as course',
                'course.credits',
                'course.theoretical_credits',
                'course.practical_credits',
                'course.course_type',
                'study_program.id as study_program_id',
                'study_program.name as study_program',
                'cycle.id as cycle_id',
                'cycle.name as cycle',
                'shift.name as shift',
                'section.name as section',
                'participant.score',
                'teacher_person.names as teacher_name',
            ])
            ->join('classroom', 'participant.classroom_id', '=', 'classroom.id')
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
            ->where('classroom.period_id', $periodId)
            ->where('participant.person_id', $personId)
            ->whereNull('participant.deleted_at')
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->when($studyProgramId !== null, fn ($q) => $q->where('course.study_program_id', $studyProgramId))
            ->when($cycleId !== null, fn ($q) => $q->where('course.cycle_id', $cycleId))
            ->orderByRaw(self::CYCLE_ORDER_SQL . ' ASC')
            ->orderBy('course.name', 'asc')
            ->get();

        $dedup = [];
        $progMap = [];
        foreach ($rawCourses as $row) {
            $cid = (int) $row->classroom_id;
            if (!isset($dedup[$cid])) {
                $dedup[$cid] = $row;
                $progMap[$cid] = (int) $row->study_program_id;
            }
        }

        $classroomIds = array_keys($dedup);
        $configsMap = DpiConfigRepository::resolveClassroomConfigsBulk($classroomIds, $progMap);

        $attByRoom = [];
        $evaluatedRooms = [];
        $totalIndByRoom = [];
        if (!empty($classroomIds)) {
            $attRows = DB::table('assistance')
                ->selectRaw("
                    classroom_id,
                    SUM(CASE WHEN status = 'absence' THEN 1 ELSE 0 END) as absence_count,
                    SUM(CASE WHEN status IN ('attended', 'late', 'absence') THEN 1 ELSE 0 END) as total_marked
                ")
                ->whereIn('classroom_id', $classroomIds)
                ->where('person_id', $personId)
                ->whereNull('deleted_at')
                ->groupBy('classroom_id')
                ->get();

            foreach ($attRows as $ar) {
                $attByRoom[(int) $ar->classroom_id] = $ar;
            }

            if (!$isFinishedPeriod) {
                $totalIndByRoom = DB::table('indicator')
                    ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
                    ->whereIn('capacity.classroom_id', $classroomIds)
                    ->whereNull('capacity.deleted_at')
                    ->whereNull('indicator.deleted_at')
                    ->groupBy('capacity.classroom_id')
                    ->selectRaw('capacity.classroom_id, COUNT(DISTINCT indicator.id) as total_inds')
                    ->pluck('total_inds', 'classroom_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();

                $evalIndByRoom = DB::table('student_indicator')
                    ->join('indicator', 'student_indicator.indicator_id', '=', 'indicator.id')
                    ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
                    ->whereIn('capacity.classroom_id', $classroomIds)
                    ->where('student_indicator.person_id', $personId)
                    ->whereNull('capacity.deleted_at')
                    ->whereNull('indicator.deleted_at')
                    ->groupBy('capacity.classroom_id')
                    ->selectRaw('capacity.classroom_id, COUNT(DISTINCT indicator.id) as eval_inds')
                    ->pluck('eval_inds', 'classroom_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();

                foreach ($totalIndByRoom as $ecid => $tot) {
                    if ($tot > 0 && (int) ($evalIndByRoom[$ecid] ?? 0) === $tot) {
                        $evaluatedRooms[(int) $ecid] = true;
                    }
                }

                $roomsWithoutIndicators = array_values(array_filter(
                    $classroomIds,
                    fn ($cid) => (int) ($totalIndByRoom[$cid] ?? 0) === 0
                ));

                if (!empty($roomsWithoutIndicators)) {
                    $evalCapRooms = DB::table('student_capacity')
                        ->join('capacity', 'student_capacity.capacity_id', '=', 'capacity.id')
                        ->whereIn('capacity.classroom_id', $roomsWithoutIndicators)
                        ->whereNull('capacity.deleted_at')
                        ->where('student_capacity.person_id', $personId)
                        ->pluck('capacity.classroom_id')
                        ->all();

                    $evalAnsRooms = DB::table('answer')
                        ->join('content', 'answer.content_id', '=', 'content.id')
                        ->join('content_group', 'content.content_group_id', '=', 'content_group.id')
                        ->whereIn('content_group.classroom_id', $roomsWithoutIndicators)
                        ->where('answer.person_id', $personId)
                        ->where('answer.status', AnswerStatus::EVALUATED)
                        ->pluck('content_group.classroom_id')
                        ->all();

                    foreach (array_merge($evalCapRooms, $evalAnsRooms) as $ecid) {
                        $evaluatedRooms[(int) $ecid] = true;
                    }
                }
            }
        }

        $courses = [];
        $gradedSum = 0.0;
        $gradedCount = 0;
        $approvedCount = 0;
        $failedCount = 0;
        $dpiCount = 0;
        $inProgressCount = 0;
        $totalCredits = 0;
        $approvedCredits = 0;

        foreach ($dedup as $cid => $row) {
            $score = round((float) $row->score, 2);
            $att = $attByRoom[$cid] ?? null;
            $absence = $att ? (int) $att->absence_count : 0;
            $totalMarked = $att ? (int) $att->total_marked : 0;

            $cfg = $configsMap[$cid] ?? DpiConfigRepository::buildRuleMetrics(
                DpiConfigRepository::DEFAULT_CLASSES,
                DpiConfigRepository::DEFAULT_DPI_PERCENTAGE,
                DpiConfigRepository::DEFAULT_RISK_PERCENTAGE
            );
            $eval = DpiConfigRepository::evaluateStudentStatus($absence, $totalMarked, $cfg);

            $hasConfiguredIndicators = !$isFinishedPeriod && ((int) ($totalIndByRoom[$cid] ?? 0) > 0);
            $hasScore = $isFinishedPeriod
                || ($hasConfiguredIndicators
                    ? isset($evaluatedRooms[$cid])
                    : ($score > 0 || isset($evaluatedRooms[$cid])));

            if ($eval['is_dpi']) {
                $condition = 'DESAPROBADO (DPI)';
                $dpiCount++;
                $failedCount++;
                $gradedSum += $score;
                $gradedCount++;
            } elseif (!$hasScore) {
                $condition = 'EN CURSO';
                $inProgressCount++;
            } elseif ($score >= self::PASSING_SCORE) {
                $condition = 'APROBADO';
                $approvedCount++;
                $gradedSum += $score;
                $gradedCount++;
            } else {
                $condition = 'DESAPROBADO';
                $failedCount++;
                $gradedSum += $score;
                $gradedCount++;
            }

            $scoreDisplay = $condition === 'EN CURSO'
                ? '-'
                : (fmod($score, 1.0) === 0.0
                    ? str_pad((string) (int) $score, 2, '0', STR_PAD_LEFT)
                    : number_format($score, 2, '.', ''));

            $creditsVal = $row->credits !== null ? (int) $row->credits : null;
            if ($creditsVal !== null) {
                $totalCredits += $creditsVal;
                if ($condition === 'APROBADO') {
                    $approvedCredits += $creditsVal;
                }
            }

            $courses[] = [
                'classroom_id'        => $cid,
                'course_id'           => (int) $row->course_id,
                'course'              => (string) $row->course,
                'credits'             => $creditsVal,
                'theoretical_credits' => $row->theoretical_credits !== null ? (int) $row->theoretical_credits : null,
                'practical_credits'   => $row->practical_credits !== null ? (int) $row->practical_credits : null,
                'course_type'         => $row->course_type,
                'study_program'       => (string) $row->study_program,
                'cycle'              => (string) $row->cycle,
                'shift'              => (string) $row->shift,
                'section'            => (string) $row->section,
                'teacher'            => (string) ($row->teacher_name ?: '-'),
                'score'              => $condition === 'EN CURSO' ? null : $score,
                'score_display'      => $scoreDisplay,
                'absence'            => $absence,
                'absence_percentage' => (float) $eval['absence_percentage'],
                'is_dpi'             => (bool) $eval['is_dpi'],
                'condition'          => $condition,
            ];
        }

        $resolvedProgramId = $studentRow?->study_program_id
            ?? ($dedup ? (int) reset($dedup)->study_program_id : $studyProgramId);
        $resolvedProgramName = $studentRow?->study_program
            ?? ($dedup ? (string) reset($dedup)->study_program : '-');

        $cyclesList = array_values(array_unique(array_map(fn ($c) => $c['cycle'], $courses)));
        $resolvedCycle = $studentRow?->cycle ?: (!empty($cyclesList) ? implode(', ', $cyclesList) : '-');

        $shiftsList = array_values(array_unique(array_map(fn ($c) => $c['shift'], $courses)));
        $resolvedShift = !empty($shiftsList) ? implode(' / ', $shiftsList) : '-';

        $semesterAverage = $gradedCount > 0 ? round($gradedSum / $gradedCount, 2) : null;

        // Compute merit rank within period + study_program when graded
        $meritPosition = null;
        $meritTotal = null;
        if ($resolvedProgramId && $gradedCount > 0 && $isFinishedPeriod) {
            $ranks = DB::table('participant')
                ->selectRaw('participant.person_id, ROUND(SUM(participant.score) / COUNT(participant.id), 2) as avg_score, COUNT(participant.id) as cnt')
                ->join('classroom', 'participant.classroom_id', '=', 'classroom.id')
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->where('classroom.period_id', $periodId)
                ->where('course.study_program_id', (int) $resolvedProgramId)
                ->whereNull('participant.deleted_at')
                ->whereNull('classroom.deleted_at')
                ->whereNull('course.deleted_at')
                ->groupBy('participant.person_id')
                ->orderBy('avg_score', 'desc')
                ->orderBy('cnt', 'desc')
                ->orderBy('participant.person_id', 'asc')
                ->get();

            $meritTotal = $ranks->count();
            foreach ($ranks as $idx => $rk) {
                if ((int) $rk->person_id === $personId) {
                    $meritPosition = $idx + 1;
                    break;
                }
            }
        }

        return [
            'person' => [
                'id'              => (int) $person->id,
                'document_type'   => (string) ($person->document_type ?? 'DNI'),
                'document_number' => (string) ($person->document_number ?? '-'),
                'names'           => (string) $person->names,
            ],
            'period' => [
                'id'        => (int) $period->id,
                'name'      => $period->name,
                'formatted' => str_replace(['-1', '-2'], [' I', ' II'], $period->name),
                'status'    => $period->status,
            ],
            'enrollment' => [
                'study_program_id'  => $resolvedProgramId ? (int) $resolvedProgramId : null,
                'study_program'     => $resolvedProgramName,
                'cycle'             => $resolvedCycle,
                'shift'             => $resolvedShift,
                'status'            => $studentRow?->status ?? 'ACTIVO',
                'registration_date' => $studentRow?->registration_date,
            ],
            'summary' => [
                'total_courses'       => count($courses),
                'graded_courses'      => $gradedCount,
                'approved_count'      => $approvedCount,
                'failed_count'        => $failedCount,
                'dpi_count'           => $dpiCount,
                'in_progress_count'   => $inProgressCount,
                'total_credits'       => $totalCredits,
                'approved_credits'    => $approvedCredits,
                'semester_average'    => $semesterAverage,
                'passing_score'       => self::PASSING_SCORE,
                'merit_position'      => $meritPosition,
                'merit_total'         => $meritTotal,
            ],
            'courses' => $courses,
        ];
    }
}
