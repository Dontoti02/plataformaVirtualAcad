<?php

namespace Modules\Tenant\Modules\Management\Repositories;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Models\Student;
use Modules\Tenant\Modules\Classroom\Repositories\DpiConfigRepository;
use Modules\Tenant\Modules\Classroom\Repositories\ReportCardRepository;
use Modules\Tenant\Modules\Management\Helpers\HistoryHelper;
use Modules\Tenant\Modules\Management\Helpers\StudyProgramHelper;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Models\Person;
use Modules\Tenant\Modules\User\Models\User;

class HistoryRepository
{
    public static function filters()
    {
        $study_programs = StudyProgramHelper::list();

        return [
            'study_programs' => $study_programs,
        ];
    }

    public static function listStudents(Request $request)
    {
        HistoryHelper::validateListStudentsRequest($request);

        $search = trim((string) $request->input('search', ''));

        $query = Student::select([
            'person.id',
            'person.document_number',
            'person.names',
        ])
            ->join('person', 'student.person_id', '=', 'person.id')
            ->whereNull('student.deleted_at')
            ->whereNull('person.deleted_at')
            ->when($request->filled('study_program_id'), function ($q) use ($request) {
                $q->where('student.study_program_id', (int) $request->study_program_id);
            })
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('person.names', 'like', $like)
                        ->orWhere('person.document_number', 'like', $like);
                });
            })
            ->orderBy('person.names', 'asc')
            ->distinct();

        if (!$request->filled('study_program_id')) {
            $query->limit(150);
        }

        return $query->get();
    }

    public static function list(Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);
        $is_student = $user->rol_id == RolTenant::STUDENT;

        HistoryHelper::validateListRequest($request, $is_student);

        $person_id = $is_student ? (int) $user->person_id : (int) $request->person_id;
        $studyProgramId = $request->filled('study_program_id') ? (int) $request->study_program_id : null;

        $person = Person::byKey('id', $person_id);

        // Fetch chronological periods first to compute true cumulative average (PPA)
        $periodsAsc = Period::select('id', 'name', 'status')
            ->orderBy('period.name', 'asc')
            ->get();

        $allRoomIds = DB::table('participant')
            ->join('classroom', 'participant.classroom_id', '=', 'classroom.id')
            ->where('participant.person_id', $person_id)
            ->whereNull('participant.deleted_at')
            ->whereNull('classroom.deleted_at')
            ->pluck('classroom.id')
            ->all();

        $attByRoom = [];
        $configsMap = [];
        if (!empty($allRoomIds)) {
            $roomProgMap = DB::table('classroom')
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->whereIn('classroom.id', $allRoomIds)
                ->pluck('course.study_program_id', 'classroom.id')
                ->all();
            $configsMap = DpiConfigRepository::resolveClassroomConfigsBulk($allRoomIds, $roomProgMap);

            $attRows = DB::table('assistance')
                ->selectRaw("
                    classroom_id,
                    SUM(CASE WHEN status = 'absence' THEN 1 ELSE 0 END) as absence_count,
                    SUM(CASE WHEN status IN ('attended', 'late', 'absence') THEN 1 ELSE 0 END) as total_marked
                ")
                ->whereIn('classroom_id', $allRoomIds)
                ->where('person_id', $person_id)
                ->whereNull('deleted_at')
                ->groupBy('classroom_id')
                ->get();
            foreach ($attRows as $ar) {
                $attByRoom[(int) $ar->classroom_id] = $ar;
            }
        }

        $cumSum = 0.0;
        $cumCount = 0;
        $totalApproved = 0;
        $totalFailed = 0;
        $totalInProgress = 0;
        $totalCoursesCount = 0;
        $totalCredits = 0;
        $totalApprovedCredits = 0;

        foreach ($periodsAsc as $period) {
            $isFinished = $period->status === 'TERMINADO';

            $courses = $period->classrooms()
                ->selectRaw("
                    course.id,
                    course.name,
                    course.credits,
                    course.theoretical_credits,
                    course.practical_credits,
                    cycle.name as cycle_name,
                    study_program.name as study_program,
                    classroom.id as classroom_id,
                    CAST(participant.score AS FLOAT) AS score
                ")
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->join('cycle', 'course.cycle_id', '=', 'cycle.id')
                ->join('study_program', 'course.study_program_id', '=', 'study_program.id')
                ->join('participant', 'classroom.id', '=', 'participant.classroom_id')
                ->where('participant.person_id', $person_id)
                ->whereNull('participant.deleted_at')
                ->whereNull('classroom.deleted_at')
                ->whereNull('course.deleted_at')
                ->when($studyProgramId !== null, fn ($q) => $q->where('course.study_program_id', $studyProgramId))
                ->orderBy('course.name', 'asc')
                ->get();

            $periodSum = 0.0;
            $periodGradedCount = 0;
            $periodCredits = 0;
            $periodApprovedCredits = 0;

            foreach ($courses as $course) {
                $cid = (int) $course->classroom_id;
                $score = round((float) $course->score, 2);
                $att = $attByRoom[$cid] ?? null;
                $absence = $att ? (int) $att->absence_count : 0;
                $totalMarked = $att ? (int) $att->total_marked : 0;
                $cfg = $configsMap[$cid] ?? DpiConfigRepository::buildRuleMetrics(
                    DpiConfigRepository::DEFAULT_CLASSES,
                    DpiConfigRepository::DEFAULT_DPI_PERCENTAGE,
                    DpiConfigRepository::DEFAULT_RISK_PERCENTAGE
                );
                $eval = DpiConfigRepository::evaluateStudentStatus($absence, $totalMarked, $cfg);

                $isGraded = $isFinished || $score > 0 || $eval['is_dpi'];

                if ($eval['is_dpi']) {
                    $course->condition = 'DESAPROBADO (DPI)';
                    $totalFailed++;
                } elseif (!$isGraded) {
                    $course->condition = 'EN CURSO';
                    $totalInProgress++;
                } elseif ($score >= ReportCardRepository::PASSING_SCORE) {
                    $course->condition = 'APROBADO';
                    $totalApproved++;
                } else {
                    $course->condition = 'DESAPROBADO';
                    $totalFailed++;
                }

                $creditsVal = $course->credits !== null ? (int) $course->credits : null;
                $course->credits = $creditsVal;
                $course->credits_display = $creditsVal !== null ? (string) $creditsVal : '-';
                if ($creditsVal !== null) {
                    $periodCredits += $creditsVal;
                    $totalCredits += $creditsVal;
                    if ($course->condition === 'APROBADO') {
                        $periodApprovedCredits += $creditsVal;
                        $totalApprovedCredits += $creditsVal;
                    }
                }

                $course->is_dpi = $eval['is_dpi'];
                $course->score_display = $course->condition === 'EN CURSO'
                    ? '-'
                    : (fmod($score, 1.0) === 0.0
                        ? str_pad((string) (int) $score, 2, '0', STR_PAD_LEFT)
                        : number_format($score, 2, '.', ''));

                $totalCoursesCount++;
                if ($isGraded) {
                    $periodSum += $score;
                    $periodGradedCount++;
                    $cumSum += $score;
                    $cumCount++;
                }
            }

            $semesterAverage = $periodGradedCount > 0 ? round($periodSum / $periodGradedCount, 2) : 0;
            $accumulatedAverage = $cumCount > 0 ? round($cumSum / $cumCount, 2) : 0;

            $period->semester_average = $semesterAverage;
            $period->accumulated_average = $accumulatedAverage;
            $period->semester_credits = $periodCredits;
            $period->approved_credits = $periodApprovedCredits;
            $period->courses = $courses;
        }

        // Reverse to descending period order (newest first) as expected by frontend and exports
        $result = $periodsAsc->reverse()->values();

        $programNames = DB::table('student')
            ->join('study_program', 'student.study_program_id', '=', 'study_program.id')
            ->join('period', 'student.period_id', '=', 'period.id')
            ->where('student.person_id', $person_id)
            ->whereNull('student.deleted_at')
            ->when($studyProgramId !== null, fn ($q) => $q->where('student.study_program_id', $studyProgramId))
            ->orderBy('period.name', 'desc')
            ->pluck('study_program.name')
            ->unique()
            ->values()
            ->all();

        $person->study_program_name = !empty($programNames) ? implode(' / ', $programNames) : '-';
        $person->record_summary = [
            'total_courses'       => $totalCoursesCount,
            'approved_courses'    => $totalApproved,
            'failed_courses'      => $totalFailed,
            'in_progress_courses' => $totalInProgress,
            'total_credits'       => $totalCredits,
            'approved_credits'    => $totalApprovedCredits,
            'accumulated_average' => $cumCount > 0 ? round($cumSum / $cumCount, 2) : 0,
        ];

        return [$result, $person];
    }
}
