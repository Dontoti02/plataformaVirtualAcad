<?php

namespace Modules\Tenant\Modules\Management\Repositories;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Repositories\DpiConfigRepository;
use Modules\Tenant\Modules\Classroom\Repositories\ReportCardRepository;
use Modules\Tenant\Modules\Management\Helpers\StudyProgramHelper;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Helpers\RolHelper;
use Modules\Tenant\Modules\User\Models\Person;
use Modules\Tenant\Modules\User\Models\User;

class StudyProgramRepository
{
    private const CYCLE_ORDER_SQL = "FIELD(name, 'I','II','III','IV','V','VI','VII','VIII','IX','X'), id ASC";

    public static function filters()
    {
        $study_programs = StudyProgramHelper::list();

        return [
            'study_programs' => $study_programs,
        ];
    }

    public static function list(Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);
        $is_student = $user->rol_id === RolTenant::STUDENT;

        StudyProgramHelper::validateListRequest($request, $is_student);

        $study_program_id = $is_student
            ? $user->person->students->last()?->study_program_id
            : (int) $request->study_program_id;

        if (!$study_program_id) {
            return collect();
        }

        $hasPlan2026 = DB::table('course')
            ->where('study_program_id', $study_program_id)
            ->where('in_plan_2026', 1)
            ->whereNull('deleted_at')
            ->exists();

        $cycles = Cycle::select('id', 'name')
            ->orderByRaw(self::CYCLE_ORDER_SQL)
            ->get()
            ->each(function ($item) use ($study_program_id, $hasPlan2026) {
                $q = $item->courses()
                    ->select([
                        'id',
                        'name',
                        'theoretical_credits',
                        'practical_credits',
                        'credits',
                        'course_type',
                        'plan_order',
                    ])
                    ->where('study_program_id', $study_program_id)
                    ->whereNull('deleted_at');

                if ($hasPlan2026) {
                    $q->where('in_plan_2026', 1)
                        ->orderBy('plan_order', 'asc')
                        ->orderBy('id', 'asc');
                } else {
                    $q->orderBy('name', 'asc');
                }

                $courses = $q->get();
                $item->courses = $courses;
                $item->total_theoretical_credits = (int) $courses->sum(fn ($c) => (int) ($c->theoretical_credits ?? 0));
                $item->total_practical_credits = (int) $courses->sum(fn ($c) => (int) ($c->practical_credits ?? 0));
                $item->total_credits = (int) $courses->sum(fn ($c) => (int) ($c->credits ?? 0));
            });

        if ($hasPlan2026) {
            $cycles = $cycles->filter(fn ($cy) => $cy->courses->isNotEmpty())->values();
        }

        return $cycles;
    }

    public static function listStudents(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $query = DB::table('student')
            ->select([
                'person.id',
                'person.document_number',
                'person.names',
            ])
            ->join('person', 'student.person_id', '=', 'person.id')
            ->whereNull('student.deleted_at')
            ->whereNull('person.deleted_at');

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
            ->limit($request->filled('study_program_id') ? 1000 : 150)
            ->get()
            ->map(fn ($r) => [
                'id'              => (int) $r->id,
                'document_number' => (string) ($r->document_number ?? ''),
                'names'           => (string) $r->names,
            ])
            ->all();
    }

    public static function progress(Request $request): array
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $isStudent = $user && ((int) $user->rol_id === RolTenant::STUDENT);

        if (!$user || (!$isStudent && !in_array((int) $user->rol_id, [RolTenant::SECRETARY, RolTenant::ADMINISTRADOR], true))) {
            throw new Exception('No tienes permisos para realizar esta acción');
        }

        StudyProgramHelper::validateProgressRequest($request, $isStudent);

        $personId = $isStudent ? (int) $user->person_id : (int) $request->input('person_id');
        $person = Person::byKey('id', $personId);
        $includeAllPlanCourses = $request->boolean('include_all_plan_courses', false);

        // Programs where student has enrollment or course participation
        $studentPrograms = DB::table('student')
            ->select('study_program.id', 'study_program.name', DB::raw('MAX(period.name) as latest_period'))
            ->join('study_program', 'student.study_program_id', '=', 'study_program.id')
            ->join('period', 'student.period_id', '=', 'period.id')
            ->where('student.person_id', $personId)
            ->whereNull('student.deleted_at')
            ->groupBy('study_program.id', 'study_program.name')
            ->orderBy('latest_period', 'desc')
            ->get();

        if ($studentPrograms->isEmpty()) {
            $studentPrograms = DB::table('participant')
                ->select('study_program.id', 'study_program.name', DB::raw('MAX(period.name) as latest_period'))
                ->join('classroom', 'participant.classroom_id', '=', 'classroom.id')
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->join('study_program', 'course.study_program_id', '=', 'study_program.id')
                ->join('period', 'classroom.period_id', '=', 'period.id')
                ->where('participant.person_id', $personId)
                ->whereNull('participant.deleted_at')
                ->whereNull('classroom.deleted_at')
                ->groupBy('study_program.id', 'study_program.name')
                ->orderBy('latest_period', 'desc')
                ->get();
        }

        $availablePrograms = $studentPrograms
            ->map(fn ($sp) => ['id' => (int) $sp->id, 'name' => (string) $sp->name])
            ->values()
            ->all();

        $studyProgramId = $request->filled('study_program_id')
            ? (int) $request->input('study_program_id')
            : ($availablePrograms[0]['id'] ?? null);

        if (!$studyProgramId) {
            throw new Exception('El estudiante no registra un programa de estudios asignado.');
        }

        $studyProgram = StudyProgram::findOrFail($studyProgramId);

        // Student enrollments in this program (cycle => period_ids)
        $enrollRows = DB::table('student')
            ->select(['student.period_id', 'student.cycle_id', 'cycle.name as cycle_name', 'period.name as period_name'])
            ->join('cycle', 'student.cycle_id', '=', 'cycle.id')
            ->join('period', 'student.period_id', '=', 'period.id')
            ->where('student.person_id', $personId)
            ->where('student.study_program_id', $studyProgramId)
            ->whereNull('student.deleted_at')
            ->orderBy('period.name', 'desc')
            ->get();

        $currentCycle = $enrollRows->first()?->cycle_name ?? '-';
        $enrolledPeriodsByCycle = [];
        foreach ($enrollRows as $er) {
            $enrolledPeriodsByCycle[(int) $er->cycle_id][] = (int) $er->period_id;
        }

        // Student course attempts in this program
        $attemptRows = DB::table('participant')
            ->select([
                'classroom.id as classroom_id',
                'classroom.period_id',
                'period.name as period_name',
                'period.status as period_status',
                'course.id as course_id',
                'course.name as course_name',
                'course.cycle_id',
                'course.credits',
                'course.theoretical_credits',
                'course.practical_credits',
                'course.course_type',
                'course.plan_order',
                'course.in_plan_2026',
                'participant.score',
            ])
            ->join('classroom', 'participant.classroom_id', '=', 'classroom.id')
            ->join('period', 'classroom.period_id', '=', 'period.id')
            ->join('course', 'classroom.course_id', '=', 'course.id')
            ->where('participant.person_id', $personId)
            ->where('course.study_program_id', $studyProgramId)
            ->whereNull('participant.deleted_at')
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->orderBy('period.name', 'asc')
            ->get();

        $roomIds = $attemptRows->pluck('classroom_id')->unique()->values()->all();
        $attByRoom = [];
        $configsMap = [];
        if (!empty($roomIds)) {
            $progMap = array_fill_keys($roomIds, $studyProgramId);
            $configsMap = DpiConfigRepository::resolveClassroomConfigsBulk($roomIds, $progMap);

            $attRows = DB::table('assistance')
                ->selectRaw("
                    classroom_id,
                    SUM(CASE WHEN status = 'absence' THEN 1 ELSE 0 END) as absence_count,
                    SUM(CASE WHEN status IN ('attended', 'late', 'absence') THEN 1 ELSE 0 END) as total_marked
                ")
                ->whereIn('classroom_id', $roomIds)
                ->where('person_id', $personId)
                ->whereNull('deleted_at')
                ->groupBy('classroom_id')
                ->get();
            foreach ($attRows as $ar) {
                $attByRoom[(int) $ar->classroom_id] = $ar;
            }
        }

        $attemptsByCourse = [];
        foreach ($attemptRows as $ar) {
            $cid = (int) $ar->classroom_id;
            $courseId = (int) $ar->course_id;
            $cycleId = (int) $ar->cycle_id;
            $enrolledPeriodsByCycle[$cycleId][] = (int) $ar->period_id;

            $score = round((float) $ar->score, 2);
            $isFinished = $ar->period_status === 'TERMINADO';
            $att = $attByRoom[$cid] ?? null;
            $absence = $att ? (int) $att->absence_count : 0;
            $totalMarked = $att ? (int) $att->total_marked : 0;
            $cfg = $configsMap[$cid] ?? DpiConfigRepository::buildRuleMetrics(
                DpiConfigRepository::DEFAULT_CLASSES,
                DpiConfigRepository::DEFAULT_DPI_PERCENTAGE,
                DpiConfigRepository::DEFAULT_RISK_PERCENTAGE
            );
            $eval = DpiConfigRepository::evaluateStudentStatus($absence, $totalMarked, $cfg);

            $hasScore = $isFinished || $score > 0 || $eval['is_dpi'];
            if ($eval['is_dpi']) {
                $status = 'DESAPROBADO (DPI)';
            } elseif (!$hasScore) {
                $status = 'EN CURSO';
            } elseif ($score >= ReportCardRepository::PASSING_SCORE) {
                $status = 'APROBADO';
            } else {
                $status = 'DESAPROBADO';
            }

            $attemptsByCourse[$courseId][] = [
                'classroom_id' => $cid,
                'period_id'    => (int) $ar->period_id,
                'period'       => (string) $ar->period_name,
                'score'        => $hasScore ? $score : null,
                'status'       => $status,
                'is_dpi'       => (bool) $eval['is_dpi'],
                'is_finished'  => $isFinished,
            ];
        }

        // All catalog courses for this program
        $catalogCourses = DB::table('course')
            ->select([
                'id',
                'name',
                'cycle_id',
                'credits',
                'theoretical_credits',
                'practical_credits',
                'course_type',
                'plan_order',
                'in_plan_2026',
            ])
            ->where('study_program_id', $studyProgramId)
            ->whereNull('deleted_at')
            ->orderByRaw('CASE WHEN plan_order IS NULL THEN 9999 ELSE plan_order END ASC')
            ->orderBy('name', 'asc')
            ->get();

        $catalogByCycle = [];
        $plan2026ByCycle = [];
        $courseMetaMap = [];
        $hasPlan2026 = false;
        foreach ($catalogCourses as $cc) {
            $cid = (int) $cc->id;
            $cyId = (int) $cc->cycle_id;
            $catalogByCycle[$cyId][] = $cc;
            if ((int) ($cc->in_plan_2026 ?? 0) === 1) {
                $plan2026ByCycle[$cyId][] = $cc;
                $hasPlan2026 = true;
            }
            $courseMetaMap[$cid] = [
                'name'                => (string) $cc->name,
                'credits'             => $cc->credits !== null ? (int) $cc->credits : null,
                'theoretical_credits' => $cc->theoretical_credits !== null ? (int) $cc->theoretical_credits : null,
                'practical_credits'   => $cc->practical_credits !== null ? (int) $cc->practical_credits : null,
                'course_type'         => $cc->course_type,
                'plan_order'          => $cc->plan_order !== null ? (int) $cc->plan_order : null,
                'in_plan_2026'        => (int) ($cc->in_plan_2026 ?? 0),
            ];
        }

        // Offerings map per (cycle_id, period_id) => [course_ids]
        $offeringRows = DB::table('classroom')
            ->select([
                'course.cycle_id',
                'classroom.period_id',
                'period.name as period_name',
                'course.id as course_id',
                'course.name as course_name',
            ])
            ->join('course', 'classroom.course_id', '=', 'course.id')
            ->join('period', 'classroom.period_id', '=', 'period.id')
            ->where('course.study_program_id', $studyProgramId)
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->orderBy('period.name', 'desc')
            ->orderBy('course.name', 'asc')
            ->get();

        $offeringsByCyclePeriod = [];
        $latestPeriodByCycle = [];
        foreach ($offeringRows as $or) {
            $cyId = (int) $or->cycle_id;
            $prId = (int) $or->period_id;
            $offeringsByCyclePeriod[$cyId][$prId][(int) $or->course_id] = (string) $or->course_name;
            if (!isset($latestPeriodByCycle[$cyId])) {
                $latestPeriodByCycle[$cyId] = $prId;
            }
        }

        $cycles = Cycle::select('id', 'name')
            ->orderByRaw(self::CYCLE_ORDER_SQL)
            ->get();

        $cycleBlocks = [];
        $totCourses = 0;
        $totApproved = 0;
        $totFailed = 0;
        $totDpi = 0;
        $totInProgress = 0;
        $totPending = 0;
        $totCredits = 0;
        $totApprovedCredits = 0;
        $totFailedCredits = 0;
        $totInProgressCredits = 0;
        $totPendingCredits = 0;
        $scoreSum = 0.0;
        $scoreCount = 0;

        foreach ($cycles as $cycle) {
            $cyId = (int) $cycle->id;
            $selectedCourseMap = [];

            if ($includeAllPlanCourses) {
                foreach ($catalogByCycle[$cyId] ?? [] as $cc) {
                    $selectedCourseMap[(int) $cc->id] = (string) $cc->name;
                }
            } else {
                $cycleAttempts = [];
                $cycleHasPlan2026Attempt = false;
                foreach ($attemptRows as $ar) {
                    if ((int) $ar->cycle_id === $cyId) {
                        $cid = (int) $ar->course_id;
                        $selectedCourseMap[$cid] = (string) $ar->course_name;
                        $cycleAttempts[$cid] = true;
                        if ((int) ($ar->in_plan_2026 ?? 0) === 1) {
                            $cycleHasPlan2026Attempt = true;
                        }
                    }
                }

                if (empty($cycleAttempts) && $hasPlan2026 && !empty($plan2026ByCycle[$cyId])) {
                    foreach ($plan2026ByCycle[$cyId] as $cc) {
                        $selectedCourseMap[(int) $cc->id] = (string) $cc->name;
                    }
                } elseif ($cycleHasPlan2026Attempt && !empty($plan2026ByCycle[$cyId])) {
                    foreach ($plan2026ByCycle[$cyId] as $cc) {
                        $selectedCourseMap[(int) $cc->id] = (string) $cc->name;
                    }
                } else {
                    // Cohorte previa: cursos ofertados en los periodos cursados o última oferta
                    $targetPeriodIds = !empty($enrolledPeriodsByCycle[$cyId])
                        ? array_unique($enrolledPeriodsByCycle[$cyId])
                        : (isset($latestPeriodByCycle[$cyId]) ? [$latestPeriodByCycle[$cyId]] : []);

                    foreach ($targetPeriodIds as $pid) {
                        foreach ($offeringsByCyclePeriod[$cyId][$pid] ?? [] as $cid => $cname) {
                            $selectedCourseMap[$cid] = $cname;
                        }
                    }

                    if (empty($selectedCourseMap)) {
                        $fallbackList = !empty($plan2026ByCycle[$cyId]) ? $plan2026ByCycle[$cyId] : ($catalogByCycle[$cyId] ?? []);
                        foreach ($fallbackList as $cc) {
                            $selectedCourseMap[(int) $cc->id] = (string) $cc->name;
                        }
                    }
                }
            }

            if (empty($selectedCourseMap)) {
                continue;
            }

            // Orden oficial del plan primero; luego alfabético
            uksort($selectedCourseMap, function ($a, $b) use ($selectedCourseMap, $courseMetaMap) {
                $ordA = $courseMetaMap[$a]['plan_order'] ?? 9999;
                $ordB = $courseMetaMap[$b]['plan_order'] ?? 9999;
                if ($ordA !== $ordB) {
                    return $ordA <=> $ordB;
                }
                return strnatcasecmp($selectedCourseMap[$a], $selectedCourseMap[$b]);
            });

            $cycleCourses = [];
            $cycleApproved = 0;
            $cycleFailed = 0;
            $cycleInProgress = 0;
            $cyclePending = 0;
            $cycleCredits = 0;
            $cycleApprovedCredits = 0;
            $cycleTheoreticalCredits = 0;
            $cyclePracticalCredits = 0;

            foreach ($selectedCourseMap as $courseId => $courseName) {
                $attempts = $attemptsByCourse[$courseId] ?? [];
                $chosen = null;

                if (!empty($attempts)) {
                    // Prefer approved attempt, then EN CURSO, then latest attempt
                    foreach ($attempts as $at) {
                        if ($at['status'] === 'APROBADO') {
                            if (!$chosen || ($at['score'] ?? 0) >= ($chosen['score'] ?? 0)) {
                                $chosen = $at;
                            }
                        }
                    }
                    if (!$chosen) {
                        foreach (array_reverse($attempts) as $at) {
                            if ($at['status'] === 'EN CURSO') {
                                $chosen = $at;
                                break;
                            }
                        }
                    }
                    if (!$chosen) {
                        $chosen = end($attempts);
                    }
                }

                $status = $chosen ? $chosen['status'] : 'PENDIENTE';
                $score = $chosen ? $chosen['score'] : null;
                $periodName = $chosen ? $chosen['period'] : '-';
                $scoreDisplay = ($score !== null)
                    ? (fmod($score, 1.0) === 0.0
                        ? str_pad((string) (int) $score, 2, '0', STR_PAD_LEFT)
                        : number_format($score, 2, '.', ''))
                    : '-';

                $meta = $courseMetaMap[$courseId] ?? [];
                $creditsVal = $meta['credits'] ?? null;
                $tCred = $meta['theoretical_credits'] ?? null;
                $pCred = $meta['practical_credits'] ?? null;
                $cType = $meta['course_type'] ?? null;

                if ($creditsVal !== null) {
                    $cycleCredits += $creditsVal;
                    $totCredits += $creditsVal;
                }
                if ($tCred !== null) {
                    $cycleTheoreticalCredits += $tCred;
                }
                if ($pCred !== null) {
                    $cyclePracticalCredits += $pCred;
                }

                $totCourses++;
                if ($status === 'APROBADO') {
                    $totApproved++;
                    $cycleApproved++;
                    if ($creditsVal !== null) {
                        $cycleApprovedCredits += $creditsVal;
                        $totApprovedCredits += $creditsVal;
                    }
                } elseif ($status === 'DESAPROBADO (DPI)') {
                    $totFailed++;
                    $totDpi++;
                    $cycleFailed++;
                    if ($creditsVal !== null) {
                        $totFailedCredits += $creditsVal;
                    }
                } elseif ($status === 'DESAPROBADO') {
                    $totFailed++;
                    $cycleFailed++;
                    if ($creditsVal !== null) {
                        $totFailedCredits += $creditsVal;
                    }
                } elseif ($status === 'EN CURSO') {
                    $totInProgress++;
                    $cycleInProgress++;
                    if ($creditsVal !== null) {
                        $totInProgressCredits += $creditsVal;
                    }
                } else {
                    $totPending++;
                    $cyclePending++;
                    if ($creditsVal !== null) {
                        $totPendingCredits += $creditsVal;
                    }
                }

                if ($score !== null) {
                    $scoreSum += $score;
                    $scoreCount++;
                }

                $cycleCourses[] = [
                    'course_id'           => $courseId,
                    'name'                => $courseName,
                    'course_type'         => $cType,
                    'theoretical_credits' => $tCred,
                    'practical_credits'   => $pCred,
                    'credits'             => $creditsVal,
                    'period'              => $periodName,
                    'score'               => $score,
                    'score_display'       => $scoreDisplay,
                    'status'              => $status,
                    'attempts_count'      => count($attempts),
                    'attempts'            => $attempts,
                ];
            }

            $cycleBlocks[] = [
                'id'                  => $cyId,
                'name'                => $cycle->name,
                'total_courses'       => count($cycleCourses),
                'approved_courses'    => $cycleApproved,
                'failed_courses'      => $cycleFailed,
                'in_progress_courses' => $cycleInProgress,
                'pending_courses'     => $cyclePending,
                'total_credits'       => $cycleCredits,
                'approved_credits'    => $cycleApprovedCredits,
                'theoretical_credits' => $cycleTheoreticalCredits,
                'practical_credits'   => $cyclePracticalCredits,
                'courses'             => $cycleCourses,
            ];
        }

        $progressPct = $totCourses > 0 ? round(($totApproved / $totCourses) * 100, 1) : 0.0;
        $accumAvg = $scoreCount > 0 ? round($scoreSum / $scoreCount, 2) : 0.0;

        return [
            'person' => [
                'id'              => (int) $person->id,
                'document_number' => (string) ($person->document_number ?? '-'),
                'names'           => (string) $person->names,
            ],
            'study_program' => [
                'id'                  => (int) $studyProgram->id,
                'name'                => (string) $studyProgram->name,
                'plan_units_count'    => $studyProgram->plan_units_count !== null ? (int) $studyProgram->plan_units_count : null,
                'theoretical_credits' => $studyProgram->theoretical_credits !== null ? (int) $studyProgram->theoretical_credits : null,
                'practical_credits'   => $studyProgram->practical_credits !== null ? (int) $studyProgram->practical_credits : null,
                'total_credits'       => $studyProgram->total_credits !== null ? (int) $studyProgram->total_credits : null,
            ],
            'available_programs' => $availablePrograms,
            'current_cycle'      => $currentCycle,
            'summary' => [
                'total_courses'               => $totCourses,
                'approved_courses'            => $totApproved,
                'failed_courses'              => $totFailed,
                'dpi_courses'                 => $totDpi,
                'in_progress_courses'         => $totInProgress,
                'pending_courses'             => $totPending,
                'total_credits'               => $totCredits,
                'approved_credits'            => $totApprovedCredits,
                'failed_credits'              => $totFailedCredits,
                'in_progress_credits'         => $totInProgressCredits,
                'pending_credits'             => $totPendingCredits,
                'program_total_credits'       => $studyProgram->total_credits !== null ? (int) $studyProgram->total_credits : $totCredits,
                'program_theoretical_credits' => $studyProgram->theoretical_credits !== null ? (int) $studyProgram->theoretical_credits : null,
                'program_practical_credits'   => $studyProgram->practical_credits !== null ? (int) $studyProgram->practical_credits : null,
                'progress_percentage'         => $progressPct,
                'accumulated_average'         => $accumAvg,
                'passing_score'               => ReportCardRepository::PASSING_SCORE,
            ],
            'cycles' => $cycleBlocks,
        ];
    }
}
