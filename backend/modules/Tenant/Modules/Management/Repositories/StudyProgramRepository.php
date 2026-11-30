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

        $cycles = Cycle::select('id', 'name')
            ->orderByRaw(self::CYCLE_ORDER_SQL)
            ->get()
            ->each(function ($item) use ($study_program_id) {
                $item->courses = $item->courses()
                    ->select('id', 'name')
                    ->where('study_program_id', $study_program_id)
                    ->whereNull('deleted_at')
                    ->orderBy('name', 'asc')
                    ->distinct()
                    ->get();
            });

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
            ->select(['id', 'name', 'cycle_id'])
            ->where('study_program_id', $studyProgramId)
            ->whereNull('deleted_at')
            ->orderBy('name', 'asc')
            ->get();

        $catalogByCycle = [];
        $courseNameMap = [];
        foreach ($catalogCourses as $cc) {
            $catalogByCycle[(int) $cc->cycle_id][] = $cc;
            $courseNameMap[(int) $cc->id] = (string) $cc->name;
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
                // Include courses student actually took in this cycle
                foreach ($attemptRows as $ar) {
                    if ((int) $ar->cycle_id === $cyId) {
                        $selectedCourseMap[(int) $ar->course_id] = (string) $ar->course_name;
                    }
                }
                // Include courses offered in the period(s) student enrolled in this cycle, OR latest offering period
                $targetPeriodIds = !empty($enrolledPeriodsByCycle[$cyId])
                    ? array_unique($enrolledPeriodsByCycle[$cyId])
                    : (isset($latestPeriodByCycle[$cyId]) ? [$latestPeriodByCycle[$cyId]] : []);

                foreach ($targetPeriodIds as $pid) {
                    foreach ($offeringsByCyclePeriod[$cyId][$pid] ?? [] as $cid => $cname) {
                        $selectedCourseMap[$cid] = $cname;
                    }
                }

                if (empty($selectedCourseMap)) {
                    foreach ($catalogByCycle[$cyId] ?? [] as $cc) {
                        $selectedCourseMap[(int) $cc->id] = (string) $cc->name;
                    }
                }
            }

            if (empty($selectedCourseMap)) {
                continue;
            }

            asort($selectedCourseMap, SORT_NATURAL | SORT_FLAG_CASE);

            $cycleCourses = [];
            $cycleApproved = 0;
            $cycleFailed = 0;
            $cycleInProgress = 0;
            $cyclePending = 0;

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

                $totCourses++;
                if ($status === 'APROBADO') {
                    $totApproved++;
                    $cycleApproved++;
                } elseif ($status === 'DESAPROBADO (DPI)') {
                    $totFailed++;
                    $totDpi++;
                    $cycleFailed++;
                } elseif ($status === 'DESAPROBADO') {
                    $totFailed++;
                    $cycleFailed++;
                } elseif ($status === 'EN CURSO') {
                    $totInProgress++;
                    $cycleInProgress++;
                } else {
                    $totPending++;
                    $cyclePending++;
                }

                if ($score !== null) {
                    $scoreSum += $score;
                    $scoreCount++;
                }

                $cycleCourses[] = [
                    'course_id'      => $courseId,
                    'name'           => $courseName,
                    'period'         => $periodName,
                    'score'          => $score,
                    'score_display'  => $scoreDisplay,
                    'status'         => $status,
                    'attempts_count' => count($attempts),
                    'attempts'       => $attempts,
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
                'id'   => (int) $studyProgram->id,
                'name' => (string) $studyProgram->name,
            ],
            'available_programs' => $availablePrograms,
            'current_cycle'      => $currentCycle,
            'summary' => [
                'total_courses'       => $totCourses,
                'approved_courses'    => $totApproved,
                'failed_courses'      => $totFailed,
                'dpi_courses'         => $totDpi,
                'in_progress_courses' => $totInProgress,
                'pending_courses'     => $totPending,
                'progress_percentage' => $progressPct,
                'accumulated_average' => $accumAvg,
                'passing_score'       => ReportCardRepository::PASSING_SCORE,
            ],
            'cycles' => $cycleBlocks,
        ];
    }
}
