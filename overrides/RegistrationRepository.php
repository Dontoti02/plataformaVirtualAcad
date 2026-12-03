<?php

namespace Modules\Tenant\Modules\Management\Repositories;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Models\Classroom;
use Modules\Tenant\Modules\Classroom\Models\Student;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\Management\Helpers\RegistrationHelper;
use Modules\Tenant\Modules\Management\Helpers\StudyProgramHelper;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Models\Person;
use Modules\Tenant\Modules\User\Models\User;

class RegistrationRepository
{
    public static function filters()
    {
        $periods = PeriodHelper::list();
        $study_programs = StudyProgramHelper::list();

        $romanOrder = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10];
        $cycles = Cycle::all()->sortBy(fn ($c) => $romanOrder[$c->name] ?? 99)->values();

        return [
            'periods'        => $periods,
            'study_programs' => $study_programs,
            'cycles'         => $cycles,
        ];
    }

    public static function listStudents(Request $request)
    {
        RegistrationHelper::validateListStudentsRequest($request);

        $search = trim((string) $request->input('search', ''));
        $hasFilters = $request->filled('period_id') && $request->filled('study_program_id');

        $query = Student::select([
            'person.id',
            'person.document_number',
            'person.names',
        ])
            ->join('person', 'student.person_id', '=', 'person.id')
            ->whereNull('student.deleted_at')
            ->whereNull('person.deleted_at')
            ->when($request->filled('period_id'), function ($q) use ($request) {
                $q->where('student.period_id', (int) $request->period_id);
            })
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

        if (!$hasFilters) {
            $query->limit(150);
        }

        return $query->get();
    }

    public static function list(Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);
        $is_student = $user->rol_id == RolTenant::STUDENT;

        RegistrationHelper::validateListRequest($request, $is_student);

        $person_id = $is_student ? $user->person_id : $request->person_id;

        $person = Person::byKey('id', $person_id);
        $period = Period::byKey('id', $request->period_id);

        $result = Classroom::select([
            'classroom.id',
            'course.name as course',
            'course.credits',
            'course.theoretical_credits',
            'course.practical_credits',
            'course.course_type',
            'course.cycle_id',
            'cycle.name as cycle_name',
            'person.names as teacher',
            'shift.name as shift',
            'student.status',
            'student.registration_date',
        ])
            ->join('participant', 'classroom.id', 'participant.classroom_id')
            ->join('shift', 'classroom.shift_id', 'shift.id')
            ->join('course', 'classroom.course_id', 'course.id')
            ->leftJoin('cycle', 'course.cycle_id', 'cycle.id')
            ->join('study_program', 'course.study_program_id', 'study_program.id')
            ->leftJoin('teacher', 'classroom.id', 'teacher.classroom_id')
            ->leftJoin('person', 'teacher.person_id', 'person.id')
            ->leftJoin('student', function ($join) use ($request, $person_id) {
                $join->on('study_program.id', 'student.study_program_id')
                    ->where('student.period_id', $request->period_id)
                    ->where('student.person_id', $person_id);
            })
            ->where('classroom.period_id', $request->period_id)
            ->where('participant.person_id', $person_id)
            ->whereNull('participant.deleted_at')
            ->whereNull('classroom.deleted_at')
            ->when($request->cycle_id, function ($q) use ($request) {
                $q->where('course.cycle_id', $request->cycle_id);
            })
            ->orderBy('course.name', 'asc')
            ->distinct()
            ->get();

        return [$result, $person, $period];
    }

    public static function consolidated(Request $request, bool $withCourses = false)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);
        $is_student = $user->rol_id == RolTenant::STUDENT;

        RegistrationHelper::validateConsolidatedRequest($request, $is_student);

        $person_id = $is_student ? (int) $user->person_id : (int) $request->person_id;

        $person = Person::byKey('id', $person_id);

        $result = Student::selectRaw("
            student.id,
            period.id as period_id,
            period.name as period,
            study_program.name as study_program,
            cycle.name as cycle,
            student.registration_date,
            student.status,
            (
                SELECT COUNT(DISTINCT pa.classroom_id)
                FROM participant pa
                JOIN classroom cl ON cl.id = pa.classroom_id
                WHERE pa.person_id = student.person_id
                  AND cl.period_id = student.period_id
                  AND pa.deleted_at IS NULL
                  AND cl.deleted_at IS NULL
            ) as total_courses,
            (
                SELECT COALESCE(SUM(co.credits), 0)
                FROM (
                    SELECT DISTINCT pa.classroom_id, cl.course_id
                    FROM participant pa
                    JOIN classroom cl ON cl.id = pa.classroom_id
                    WHERE pa.person_id = student.person_id
                      AND cl.period_id = student.period_id
                      AND pa.deleted_at IS NULL
                      AND cl.deleted_at IS NULL
                ) distinct_enroll
                JOIN course co ON co.id = distinct_enroll.course_id
            ) as total_credits
        ")
            ->join('period', 'student.period_id', '=', 'period.id')
            ->join('cycle', 'student.cycle_id', '=', 'cycle.id')
            ->join('study_program', 'student.study_program_id', '=', 'study_program.id')
            ->where('student.person_id', $person_id)
            ->whereNull('student.deleted_at')
            ->orderBy('period.name', 'desc')
            ->get();

        $coursesByPeriod = [];
        if ($withCourses && $result->isNotEmpty()) {
            $courseRows = DB::table('participant')
                ->select([
                    'classroom.id as classroom_id',
                    'classroom.period_id',
                    'course.name as course',
                    'course.credits',
                    'course.theoretical_credits',
                    'course.practical_credits',
                    'cycle.name as cycle',
                    'shift.name as shift',
                    'section.name as section',
                    'teacher_person.names as teacher',
                ])
                ->join('classroom', 'participant.classroom_id', '=', 'classroom.id')
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->join('cycle', 'course.cycle_id', '=', 'cycle.id')
                ->join('shift', 'classroom.shift_id', '=', 'shift.id')
                ->join('section', 'classroom.section_id', '=', 'section.id')
                ->leftJoin('teacher', 'classroom.id', '=', 'teacher.classroom_id')
                ->leftJoin('person as teacher_person', function ($join) {
                    $join->on('teacher.person_id', '=', 'teacher_person.id')
                        ->whereNull('teacher_person.deleted_at');
                })
                ->where('participant.person_id', $person_id)
                ->whereNull('participant.deleted_at')
                ->whereNull('classroom.deleted_at')
                ->orderBy('course.name', 'asc')
                ->get();

            $seenRoom = [];
            foreach ($courseRows as $cr) {
                $key = $cr->period_id . '-' . $cr->classroom_id;
                if (isset($seenRoom[$key])) {
                    continue;
                }
                $seenRoom[$key] = true;
                $coursesByPeriod[(int) $cr->period_id][] = [
                    'classroom_id'        => (int) $cr->classroom_id,
                    'course'              => $cr->course,
                    'credits'             => $cr->credits !== null ? (int) $cr->credits : null,
                    'theoretical_credits' => $cr->theoretical_credits !== null ? (int) $cr->theoretical_credits : null,
                    'practical_credits'   => $cr->practical_credits !== null ? (int) $cr->practical_credits : null,
                    'cycle'               => $cr->cycle,
                    'shift'               => $cr->shift,
                    'section'             => $cr->section,
                    'teacher'             => $cr->teacher ?: '-',
                ];
            }
        }

        $result->each(function ($row) use ($withCourses, $coursesByPeriod) {
            $row->total_courses = (int) $row->total_courses;
            $row->total_credits = (int) ($row->total_credits ?? 0);
            $row->registration_date_formatted = $row->registration_date
                ? Carbon::parse($row->registration_date)->format('d/m/Y')
                : '-';
            if ($withCourses) {
                $row->courses = $coursesByPeriod[(int) $row->period_id] ?? [];
            }
        });

        return [$result, $person];
    }
}
