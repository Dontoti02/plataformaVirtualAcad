<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Modules\Shared\Enum\DaysOfWeek;
use Modules\Shared\Utils\Response;
use Modules\Tenant\Modules\Classroom\Enums\AnswerStatus;
use Modules\Tenant\Modules\Classroom\Models\Answer;
use Modules\Tenant\Modules\Classroom\Models\Assistance;
use Modules\Tenant\Modules\Classroom\Models\Capacity;
use Modules\Tenant\Modules\Classroom\Models\Classroom;
use Modules\Tenant\Modules\Classroom\Models\Content;
use Modules\Tenant\Modules\Classroom\Models\ContentGroup;
use Modules\Tenant\Modules\Classroom\Models\Participant;
use Modules\Tenant\Modules\Classroom\Models\Publication;
use Modules\Tenant\Modules\File\Repositories\FileRepository;
use Modules\Tenant\Modules\File\Repositories\LinkRepository;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\Management\Models\Shift;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\User\Helpers\RolHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class QualityMonitoringRepository
{
    public static function filters(): array
    {
        RolHelper::validateQualityMonitorAccess();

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

        $currentPeriod = PeriodHelper::current();

        $shifts = Shift::select(['id', 'name'])
            ->orderBy('name', 'asc')
            ->get()
            ->map(fn ($s) => ['id' => (int) $s->id, 'name' => $s->name])
            ->values();

        $cycles = Cycle::select(['id', 'name'])
            ->get()
            ->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->name])
            ->sort(fn ($a, $b) => self::cycleSortKey($a['name']) <=> self::cycleSortKey($b['name']))
            ->values();

        $programs = $currentPeriod
            ? self::activeProgramsForPeriod((int) $currentPeriod->id)
            : [];

        return [
            'today' => Carbon::now('America/Lima')->format('Y-m-d'),
            'periods' => $periods,
            'current_period_id' => $currentPeriod ? (int) $currentPeriod->id : null,
            'shifts' => $shifts,
            'cycles' => $cycles,
            'study_programs' => $programs,
        ];
    }

    public static function list(Request $request): array
    {
        RolHelper::validateQualityMonitorAccess();

        $validator = Validator::make($request->all(), [
            'period_id' => 'nullable|integer|exists:period,id',
            'date' => 'nullable|date|date_format:Y-m-d',
            'study_program_id' => 'nullable|integer|exists:study_program,id',
            'cycle_id' => 'nullable|integer|exists:cycle,id',
            'shift_id' => 'nullable|integer|exists:shift,id',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $period = $request->filled('period_id')
            ? Period::findOrFail((int) $request->input('period_id'))
            : PeriodHelper::current();

        if (!$period) {
            throw new Exception('No se encontraron periodos académicos registrados.');
        }

        $date = $request->filled('date')
            ? trim((string) $request->input('date'))
            : Carbon::now('America/Lima')->format('Y-m-d');

        $dayNumber = (int) Carbon::parse($date, 'America/Lima')->dayOfWeek;
        $dayName = DaysOfWeek::DAYS[(string) $dayNumber] ?? '';

        $baseRows = DB::table('classroom')
            ->select([
                'classroom.id as classroom_id',
                'classroom.course_id',
                'course.name as course',
                'study_program.id as study_program_id',
                'study_program.name as study_program',
                'cycle.id as cycle_id',
                'cycle.name as cycle',
                'shift.id as shift_id',
                'shift.name as shift',
                'section.id as section_id',
                'section.name as section',
            ])
            ->join('course', 'course.id', '=', 'classroom.course_id')
            ->join('study_program', 'study_program.id', '=', 'course.study_program_id')
            ->join('cycle', 'cycle.id', '=', 'course.cycle_id')
            ->join('shift', 'shift.id', '=', 'classroom.shift_id')
            ->join('section', 'section.id', '=', 'classroom.section_id')
            ->where('classroom.period_id', $period->id)
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->whereNull('study_program.deleted_at')
            ->get();

        $classroomIds = $baseRows->pluck('classroom_id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $teachersMap = [];
        $schedulesMap = [];
        $participantsCount = [];
        $syllabusCount = [];
        $sessionsMap = [];
        $contentsMap = [];
        $contentsOnDateMap = [];
        $attendanceHistoryMap = [];
        $attendanceOnDateMap = [];
        $publicationsMap = [];
        $capacitiesCount = [];

        if (!empty($classroomIds)) {
            $teacherRows = DB::table('teacher')
                ->join('person', 'person.id', '=', 'teacher.person_id')
                ->leftJoin('user', function ($join) {
                    $join->on('user.person_id', '=', 'person.id')
                        ->whereNull('user.deleted_at');
                })
                ->whereIn('teacher.classroom_id', $classroomIds)
                ->whereNull('person.deleted_at')
                ->select([
                    'teacher.classroom_id',
                    'person.id as person_id',
                    'person.names',
                    DB::raw('COALESCE(user.email, person.email) as email'),
                    'person.phone',
                    'user.last_login',
                ])
                ->orderBy('person.names', 'asc')
                ->get();

            foreach ($teacherRows as $tr) {
                $cid = (int) $tr->classroom_id;
                $teachersMap[$cid][] = [
                    'person_id' => (int) $tr->person_id,
                    'names' => $tr->names,
                    'email' => $tr->email,
                    'phone' => $tr->phone,
                    'last_login' => $tr->last_login,
                ];
            }

            $scheduleRows = DB::table('schedule')
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at')
                ->orderBy('day', 'asc')
                ->orderBy('hour_start', 'asc')
                ->get(['classroom_id', 'day', 'hour_start', 'hour_end']);

            foreach ($scheduleRows as $sr) {
                $cid = (int) $sr->classroom_id;
                $d = (int) $sr->day;
                $schedulesMap[$cid][] = [
                    'day' => $d,
                    'day_name' => DaysOfWeek::DAYS[(string) $d] ?? '',
                    'hour_start' => $sr->hour_start,
                    'hour_end' => $sr->hour_end,
                ];
            }

            $participantsCount = DB::table('participant')
                ->selectRaw('classroom_id, COUNT(*) as cnt')
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at')
                ->groupBy('classroom_id')
                ->pluck('cnt', 'classroom_id')
                ->all();

            $syllabusCount = DB::table('content_group')
                ->join('file', function ($join) {
                    $join->on('file.fileable_id', '=', 'content_group.id')
                        ->where('file.fileable_type', ContentGroup::class)
                        ->whereNull('file.deleted_at');
                })
                ->whereIn('content_group.classroom_id', $classroomIds)
                ->whereNull('content_group.deleted_at')
                ->whereRaw("LOWER(TRIM(content_group.title)) IN ('sílabo', 'silabo')")
                ->selectRaw('content_group.classroom_id, COUNT(file.id) as cnt')
                ->groupBy('content_group.classroom_id')
                ->pluck('cnt', 'classroom_id')
                ->all();

            $sessionRows = DB::table('content_group')
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at')
                ->whereRaw("LOWER(TRIM(title)) NOT IN ('sílabo', 'silabo')")
                ->selectRaw('classroom_id, COUNT(*) as cnt, MAX(created_at) as last_at')
                ->groupBy('classroom_id')
                ->get();

            foreach ($sessionRows as $sr) {
                $sessionsMap[(int) $sr->classroom_id] = [
                    'count' => (int) $sr->cnt,
                    'last_at' => $sr->last_at,
                ];
            }

            $contentRows = DB::table('content')
                ->join('content_group', 'content_group.id', '=', 'content.content_group_id')
                ->whereIn('content_group.classroom_id', $classroomIds)
                ->whereNull('content.deleted_at')
                ->whereNull('content_group.deleted_at')
                ->whereRaw("LOWER(TRIM(content_group.title)) NOT IN ('sílabo', 'silabo')")
                ->selectRaw('content_group.classroom_id, COUNT(content.id) as cnt, MAX(content.created_at) as last_at')
                ->groupBy('content_group.classroom_id')
                ->get();

            foreach ($contentRows as $cr) {
                $contentsMap[(int) $cr->classroom_id] = [
                    'count' => (int) $cr->cnt,
                    'last_at' => $cr->last_at,
                ];
            }

            $contentsOnDateMap = DB::table('content')
                ->join('content_group', 'content_group.id', '=', 'content.content_group_id')
                ->whereIn('content_group.classroom_id', $classroomIds)
                ->whereNull('content.deleted_at')
                ->whereNull('content_group.deleted_at')
                ->whereRaw("LOWER(TRIM(content_group.title)) NOT IN ('sílabo', 'silabo')")
                ->whereDate('content.created_at', $date)
                ->selectRaw('content_group.classroom_id, COUNT(content.id) as cnt')
                ->groupBy('content_group.classroom_id')
                ->pluck('cnt', 'classroom_id')
                ->all();

            $attHistoryRows = DB::table('assistance')
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at')
                ->selectRaw('classroom_id, COUNT(DISTINCT DATE(created_at)) as days_cnt, MAX(created_at) as last_at')
                ->groupBy('classroom_id')
                ->get();

            foreach ($attHistoryRows as $ahr) {
                $attendanceHistoryMap[(int) $ahr->classroom_id] = [
                    'days_count' => (int) $ahr->days_cnt,
                    'last_at' => $ahr->last_at,
                ];
            }

            $attDateRows = DB::table('assistance')
                ->leftJoin('content_group', function ($join) {
                    $join->on('content_group.id', '=', 'assistance.content_group_id')
                        ->whereNull('content_group.deleted_at');
                })
                ->whereIn('assistance.classroom_id', $classroomIds)
                ->whereNull('assistance.deleted_at')
                ->whereDate('assistance.created_at', $date)
                ->selectRaw("
                    assistance.classroom_id,
                    COUNT(*) as total,
                    SUM(IF(assistance.status = 'attended', 1, 0)) as attended,
                    SUM(IF(assistance.status = 'late', 1, 0)) as late,
                    SUM(IF(assistance.status = 'absence', 1, 0)) as absence,
                    SUM(IF(assistance.status IS NULL, 1, 0)) as unmarked,
                    MAX(COALESCE(content_group.title, assistance.session_name)) as session_name,
                    MAX(assistance.updated_at) as last_updated_at
                ")
                ->groupBy('assistance.classroom_id')
                ->get();

            foreach ($attDateRows as $adr) {
                $total = (int) $adr->total;
                $unmarked = (int) $adr->unmarked;
                $attendanceOnDateMap[(int) $adr->classroom_id] = [
                    'total' => $total,
                    'attended' => (int) $adr->attended,
                    'late' => (int) $adr->late,
                    'absence' => (int) $adr->absence,
                    'unmarked' => $unmarked,
                    'marked' => $total - $unmarked,
                    'session_name' => $adr->session_name ? trim((string) $adr->session_name) : null,
                    'last_updated_at' => $adr->last_updated_at,
                ];
            }

            $pubRows = DB::table('publication')
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at')
                ->selectRaw('classroom_id, COUNT(*) as cnt, MAX(created_at) as last_at')
                ->groupBy('classroom_id')
                ->get();

            foreach ($pubRows as $pr) {
                $publicationsMap[(int) $pr->classroom_id] = [
                    'count' => (int) $pr->cnt,
                    'last_at' => $pr->last_at,
                ];
            }

            $capacitiesCount = Capacity::query()
                ->whereIn('classroom_id', $classroomIds)
                ->selectRaw('classroom_id, COUNT(*) as cnt')
                ->groupBy('classroom_id')
                ->pluck('cnt', 'classroom_id')
                ->all();
        }

        $programsSummary = [];
        $allItems = [];

        foreach ($baseRows as $row) {
            $cid = (int) $row->classroom_id;
            $pid = (int) $row->study_program_id;
            $teachers = $teachersMap[$cid] ?? [];
            $schedules = $schedulesMap[$cid] ?? [];
            $daySlots = array_values(array_filter($schedules, fn ($s) => $s['day'] === $dayNumber));
            $scheduledOnDate = count($daySlots) > 0;
            $dateHours = $scheduledOnDate
                ? implode(' / ', array_map(fn ($s) => "{$s['hour_start']} - {$s['hour_end']}", $daySlots))
                : null;
            $earliestHour = $scheduledOnDate ? $daySlots[0]['hour_start'] : '99:99';

            $syllabusFiles = (int) ($syllabusCount[$cid] ?? 0);
            $sessionsCount = (int) ($sessionsMap[$cid]['count'] ?? 0);
            $contentsCount = (int) ($contentsMap[$cid]['count'] ?? 0);
            $contentsOnDate = (int) ($contentsOnDateMap[$cid] ?? 0);
            $attHistory = $attendanceHistoryMap[$cid] ?? ['days_count' => 0, 'last_at' => null];
            $attOnDate = $attendanceOnDateMap[$cid] ?? null;
            $pubInfo = $publicationsMap[$cid] ?? ['count' => 0, 'last_at' => null];
            $capCount = (int) ($capacitiesCount[$cid] ?? 0);

            $activityCandidates = array_filter([
                $sessionsMap[$cid]['last_at'] ?? null,
                $contentsMap[$cid]['last_at'] ?? null,
                $attHistory['last_at'] ?? null,
                $pubInfo['last_at'] ?? null,
            ]);
            $lastActivityAt = !empty($activityCandidates) ? max($activityCandidates) : null;

            $teacherLoginCandidates = array_values(array_filter(array_map(fn ($t) => $t['last_login'], $teachers)));
            $teacherLastLogin = !empty($teacherLoginCandidates) ? max($teacherLoginCandidates) : null;

            $hasMarkedAttendanceOnDate = $attOnDate !== null && $attOnDate['marked'] > 0;
            $hasAnyAttendanceOnDate = $attOnDate !== null;

            if (!isset($programsSummary[$pid])) {
                $programsSummary[$pid] = [
                    'id' => $pid,
                    'name' => $row->study_program,
                    'total_classrooms' => 0,
                    'scheduled_day_count' => 0,
                    'attendance_day_count' => 0,
                    'attendance_marked_day_count' => 0,
                    'syllabus_count' => 0,
                    'sessions_count' => 0,
                    'contents_count' => 0,
                    'contents_day_count' => 0,
                ];
            }

            $programsSummary[$pid]['total_classrooms']++;
            if ($scheduledOnDate) {
                $programsSummary[$pid]['scheduled_day_count']++;
            }
            if ($hasAnyAttendanceOnDate) {
                $programsSummary[$pid]['attendance_day_count']++;
            }
            if ($hasMarkedAttendanceOnDate) {
                $programsSummary[$pid]['attendance_marked_day_count']++;
            }
            if ($syllabusFiles > 0) {
                $programsSummary[$pid]['syllabus_count']++;
            }
            if ($sessionsCount > 0) {
                $programsSummary[$pid]['sessions_count']++;
            }
            if ($contentsCount > 0) {
                $programsSummary[$pid]['contents_count']++;
            }
            if ($contentsOnDate > 0) {
                $programsSummary[$pid]['contents_day_count']++;
            }

            $item = [
                'classroom_id' => $cid,
                'course_id' => (int) $row->course_id,
                'course' => $row->course,
                'study_program_id' => $pid,
                'study_program' => $row->study_program,
                'cycle_id' => (int) $row->cycle_id,
                'cycle' => $row->cycle,
                'shift_id' => (int) $row->shift_id,
                'shift' => $row->shift,
                'section_id' => (int) $row->section_id,
                'section' => $row->section,
                'teachers' => $teachers,
                'teacher_name' => !empty($teachers) ? implode(', ', array_column($teachers, 'names')) : '',
                'teacher_last_login' => $teacherLastLogin,
                'students_count' => (int) ($participantsCount[$cid] ?? 0),
                'schedules' => $schedules,
                'scheduled_on_date' => $scheduledOnDate,
                'date_hours' => $dateHours,
                'earliest_hour' => $earliestHour,
                'syllabus_count' => $syllabusFiles,
                'sessions_count' => $sessionsCount,
                'contents_count' => $contentsCount,
                'contents_on_date' => $contentsOnDate,
                'latest_content_at' => $contentsMap[$cid]['last_at'] ?? null,
                'attendance_days_count' => $attHistory['days_count'],
                'latest_attendance_at' => $attHistory['last_at'],
                'attendance_on_date' => $attOnDate,
                'publications_count' => $pubInfo['count'],
                'capacities_count' => $capCount,
                'last_activity_at' => $lastActivityAt,
            ];

            if ($request->filled('study_program_id') && $pid !== (int) $request->input('study_program_id')) {
                continue;
            }
            if ($request->filled('cycle_id') && (int) $row->cycle_id !== (int) $request->input('cycle_id')) {
                continue;
            }
            if ($request->filled('shift_id') && (int) $row->shift_id !== (int) $request->input('shift_id')) {
                continue;
            }

            $allItems[] = $item;
        }

        usort($allItems, function ($a, $b) {
            if ($a['scheduled_on_date'] !== $b['scheduled_on_date']) {
                return $a['scheduled_on_date'] ? -1 : 1;
            }
            $hourCmp = strcmp($a['earliest_hour'], $b['earliest_hour']);
            if ($hourCmp !== 0) {
                return $hourCmp;
            }
            $progCmp = strcasecmp($a['study_program'], $b['study_program']);
            if ($progCmp !== 0) {
                return $progCmp;
            }
            $cycCmp = self::cycleSortKey($a['cycle']) <=> self::cycleSortKey($b['cycle']);
            if ($cycCmp !== 0) {
                return $cycCmp;
            }
            $courseCmp = strcasecmp($a['course'], $b['course']);
            if ($courseCmp !== 0) {
                return $courseCmp;
            }
            return strcasecmp($a['section'], $b['section']);
        });

        usort($programsSummary, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        $summary = [
            'active_programs' => count($programsSummary),
            'total_classrooms' => array_sum(array_column($programsSummary, 'total_classrooms')),
            'scheduled_on_date' => array_sum(array_column($programsSummary, 'scheduled_day_count')),
            'attendance_on_date' => array_sum(array_column($programsSummary, 'attendance_day_count')),
            'attendance_marked_on_date' => array_sum(array_column($programsSummary, 'attendance_marked_day_count')),
            'with_syllabus' => array_sum(array_column($programsSummary, 'syllabus_count')),
            'with_sessions' => array_sum(array_column($programsSummary, 'sessions_count')),
            'with_contents' => array_sum(array_column($programsSummary, 'contents_count')),
            'contents_on_date' => array_sum(array_column($programsSummary, 'contents_day_count')),
        ];

        return [
            'period' => [
                'id' => (int) $period->id,
                'name' => $period->name,
                'status' => $period->status,
                'is_closed' => $period->status !== 'SIN TERMINO',
            ],
            'date' => $date,
            'day_number' => $dayNumber,
            'day_name' => $dayName,
            'summary' => $summary,
            'study_programs' => array_values($programsSummary),
            'classrooms' => $allItems,
        ];
    }

    public static function classroomDetail(int $classroomId, Request $request): array
    {
        RolHelper::validateQualityMonitorAccess();

        $classroom = Classroom::with([
            'course.studyProgram',
            'course.cycle',
            'period',
            'shift',
            'section',
        ])->find($classroomId);

        if (!$classroom) {
            throw new Exception('Clase no encontrada');
        }

        $teachers = DB::table('teacher')
            ->join('person', 'person.id', '=', 'teacher.person_id')
            ->leftJoin('user', function ($join) {
                $join->on('user.person_id', '=', 'person.id')
                    ->whereNull('user.deleted_at');
            })
            ->where('teacher.classroom_id', $classroomId)
            ->whereNull('person.deleted_at')
            ->select([
                'person.id as person_id',
                'person.names',
                'person.phone',
                DB::raw('COALESCE(user.email, person.email) as email'),
                'user.last_login',
            ])
            ->orderBy('person.names', 'asc')
            ->get()
            ->map(fn ($t) => [
                'person_id' => (int) $t->person_id,
                'names' => $t->names,
                'phone' => $t->phone,
                'email' => $t->email,
                'last_login' => $t->last_login,
            ])
            ->values();

        $schedules = DB::table('schedule')
            ->where('classroom_id', $classroomId)
            ->whereNull('deleted_at')
            ->orderBy('day', 'asc')
            ->orderBy('hour_start', 'asc')
            ->get(['id', 'day', 'hour_start', 'hour_end'])
            ->map(fn ($s) => [
                'id' => (int) $s->id,
                'day' => (int) $s->day,
                'day_name' => DaysOfWeek::DAYS[(string) $s->day] ?? '',
                'hour_start' => $s->hour_start,
                'hour_end' => $s->hour_end,
            ])
            ->values();

        $syllabusGroup = ContentGroup::where('classroom_id', $classroomId)
            ->whereRaw("LOWER(TRIM(title)) IN ('sílabo', 'silabo')")
            ->first();

        $syllabus = [
            'id' => $syllabusGroup ? (int) $syllabusGroup->id : null,
            'title' => $syllabusGroup ? $syllabusGroup->title : 'Sílabo',
            'files' => $syllabusGroup ? FileRepository::listByModel($syllabusGroup) : [],
        ];

        $contentGroups = ContentGroup::where('classroom_id', $classroomId)
            ->whereRaw("LOWER(TRIM(title)) NOT IN ('sílabo', 'silabo')")
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $participantsTotal = Participant::where('classroom_id', $classroomId)->count();

        $contentGroupsData = [];
        foreach ($contentGroups as $group) {
            $contents = Content::with(['indicator.capacity'])
                ->where('content_group_id', $group->id)
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $contentsData = [];
            foreach ($contents as $content) {
                $submittedCount = 0;
                $evaluatedCount = 0;
                if ($content->type !== 'content') {
                    $answerStats = Answer::where('content_id', $content->id)
                        ->selectRaw("
                            SUM(IF(status IN (?, ?, ?), 1, 0)) as submitted,
                            SUM(IF(status = ?, 1, 0)) as evaluated
                        ", [
                            AnswerStatus::DELIVERED,
                            AnswerStatus::OVERDUE,
                            AnswerStatus::EVALUATED,
                            AnswerStatus::EVALUATED,
                        ])
                        ->first();
                    $submittedCount = (int) ($answerStats->submitted ?? 0);
                    $evaluatedCount = (int) ($answerStats->evaluated ?? 0);
                }

                $contentsData[] = [
                    'id' => (int) $content->id,
                    'title' => $content->title,
                    'description' => $content->description,
                    'type' => $content->type,
                    'is_visible' => (bool) $content->is_visible,
                    'is_open' => (bool) $content->is_open,
                    'date_start' => $content->date_start,
                    'date_limit' => $content->date_limit,
                    'score' => $content->score,
                    'created_at' => $content->created_at?->format('Y-m-d H:i:s'),
                    'capacity_name' => $content->indicator?->capacity?->name,
                    'indicator_name' => $content->indicator?->name,
                    'answers_submitted_count' => $submittedCount,
                    'answers_evaluated_count' => $evaluatedCount,
                    'answers_total_count' => $participantsTotal,
                    'files' => FileRepository::listByModel($content),
                    'links' => LinkRepository::listByModel($content),
                    'comments' => CommentRepository::listByModel($content),
                ];
            }

            $contentGroupsData[] = [
                'id' => (int) $group->id,
                'title' => $group->title,
                'created_at' => $group->created_at?->format('Y-m-d H:i:s'),
                'contents' => $contentsData,
            ];
        }

        $capacities = Capacity::with(['indicators' => fn ($q) => $q->orderBy('order', 'asc')])
            ->where('classroom_id', $classroomId)
            ->orderBy('order', 'asc')
            ->get()
            ->map(fn ($cap) => [
                'id' => (int) $cap->id,
                'name' => $cap->name,
                'order' => (int) $cap->order,
                'indicators' => $cap->indicators->map(fn ($ind) => [
                    'id' => (int) $ind->id,
                    'name' => $ind->name,
                    'order' => (int) $ind->order,
                ])->values(),
            ])
            ->values();

        $attendanceDates = DB::table('assistance')
            ->leftJoin('content_group', function ($join) {
                $join->on('content_group.id', '=', 'assistance.content_group_id')
                    ->whereNull('content_group.deleted_at');
            })
            ->where('assistance.classroom_id', $classroomId)
            ->whereNull('assistance.deleted_at')
            ->selectRaw("
                DATE(assistance.created_at) as date,
                COUNT(*) as total,
                SUM(IF(assistance.status = 'attended', 1, 0)) as attended,
                SUM(IF(assistance.status = 'late', 1, 0)) as late,
                SUM(IF(assistance.status = 'absence', 1, 0)) as absence,
                SUM(IF(assistance.status IS NULL, 1, 0)) as unmarked,
                MAX(COALESCE(content_group.title, assistance.session_name)) as session_name
            ")
            ->groupByRaw('DATE(assistance.created_at)')
            ->orderByRaw('DATE(assistance.created_at) DESC')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->date,
                'total' => (int) $row->total,
                'attended' => (int) $row->attended,
                'late' => (int) $row->late,
                'absence' => (int) $row->absence,
                'unmarked' => (int) $row->unmarked,
                'session_name' => $row->session_name ? trim((string) $row->session_name) : null,
            ])
            ->values();

        $requestedDate = $request->input('date');
        $selectedAttendanceDate = null;
        if ($requestedDate && $attendanceDates->contains('date', $requestedDate)) {
            $selectedAttendanceDate = $requestedDate;
        } elseif ($attendanceDates->isNotEmpty()) {
            $selectedAttendanceDate = $attendanceDates->first()['date'];
        }

        $attendanceDetail = $selectedAttendanceDate
            ? self::fetchAttendanceByDate($classroomId, $selectedAttendanceDate)
            : [];

        $publications = Publication::select([
            'publication.id',
            'user.id as user_id',
            'person.names as person',
            'user.avatar as photo',
            'publication.created_at as date',
            'publication.value',
        ])
            ->join('person', 'publication.person_id', '=', 'person.id')
            ->leftJoin('user', function ($join) {
                $join->on('person.id', '=', 'user.person_id')
                    ->whereNull('user.deleted_at');
            })
            ->where('publication.classroom_id', $classroomId)
            ->orderBy('publication.created_at', 'desc')
            ->get()
            ->map(function ($pub) {
                return [
                    'id' => (int) $pub->id,
                    'user_id' => $pub->user_id ? (int) $pub->user_id : null,
                    'person' => $pub->person,
                    'photo' => $pub->photo,
                    'date' => $pub->date?->format('Y-m-d H:i:s'),
                    'value' => $pub->value,
                    'files' => FileRepository::listByModel($pub),
                    'comments' => CommentRepository::listByModel($pub),
                ];
            })
            ->values();

        $absencesPerPerson = Assistance::where('classroom_id', $classroomId)
            ->where('status', 'absence')
            ->selectRaw('person_id, COUNT(*) as cnt')
            ->groupBy('person_id')
            ->pluck('cnt', 'person_id')
            ->all();

        $participants = Participant::select([
            'participant.id',
            'participant.person_id',
            'person.document_number',
            'person.names',
            DB::raw('COALESCE(user.email, person.email) as email'),
            'user.last_login',
            DB::raw('CAST(participant.score AS FLOAT) as score'),
        ])
            ->join('person', 'participant.person_id', '=', 'person.id')
            ->leftJoin('user', function ($join) {
                $join->on('person.id', '=', 'user.person_id')
                    ->whereNull('user.deleted_at');
            })
            ->where('participant.classroom_id', $classroomId)
            ->orderBy('person.names', 'asc')
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'person_id' => (int) $p->person_id,
                'document_number' => $p->document_number,
                'names' => $p->names,
                'email' => $p->email,
                'last_login' => $p->last_login,
                'score' => (float) $p->score,
                'absences' => (int) ($absencesPerPerson[$p->person_id] ?? 0),
            ])
            ->values();

        return [
            'classroom' => [
                'id' => (int) $classroom->id,
                'course' => $classroom->course?->name,
                'study_program' => $classroom->course?->studyProgram?->name,
                'cycle' => $classroom->course?->cycle?->name,
                'shift' => $classroom->shift?->name,
                'section' => $classroom->section?->name,
                'period' => $classroom->period?->name,
                'period_closed' => $classroom->period?->status !== 'SIN TERMINO',
                'students_count' => $participantsTotal,
                'teachers' => $teachers,
                'schedules' => $schedules,
            ],
            'syllabus' => $syllabus,
            'content_groups' => $contentGroupsData,
            'capacities' => $capacities,
            'attendance_dates' => $attendanceDates,
            'selected_attendance_date' => $selectedAttendanceDate,
            'attendance_detail' => $attendanceDetail,
            'publications' => $publications,
            'participants' => $participants,
        ];
    }

    public static function classroomAttendance(int $classroomId, Request $request): array
    {
        RolHelper::validateQualityMonitorAccess();

        $validator = Validator::make($request->all(), [
            'date' => 'required|date|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        Classroom::byKey('id', $classroomId);

        return [
            'date' => $request->input('date'),
            'items' => self::fetchAttendanceByDate($classroomId, $request->input('date')),
        ];
    }

    public static function exportDaily(Request $request)
    {
        RolHelper::validateQualityMonitorAccess();

        $data = self::list($request);
        $items = $data['classrooms'];

        $onlyScheduled = $request->boolean('only_scheduled');
        $statusFilter = trim((string) $request->input('status', 'all'));
        $search = mb_strtolower(trim((string) $request->input('search', '')));

        $filtered = array_values(array_filter($items, function ($item) use ($onlyScheduled, $statusFilter, $search) {
            if ($onlyScheduled && !$item['scheduled_on_date']) {
                return false;
            }
            if ($statusFilter === 'with_attendance' && ($item['attendance_on_date'] === null || $item['attendance_on_date']['marked'] === 0)) {
                return false;
            }
            if ($statusFilter === 'no_attendance' && $item['attendance_on_date'] !== null && $item['attendance_on_date']['marked'] > 0) {
                return false;
            }
            if ($statusFilter === 'no_syllabus' && $item['syllabus_count'] > 0) {
                return false;
            }
            if ($statusFilter === 'with_content' && $item['contents_count'] === 0) {
                return false;
            }
            if ($search !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $item['course'],
                    $item['study_program'],
                    $item['teacher_name'],
                    $item['cycle'],
                    $item['section'],
                    $item['shift'],
                ]));
                if (!str_contains($haystack, $search)) {
                    return false;
                }
            }
            return true;
        }));

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monitoreo Diario');

        $sheet->setCellValue('A1', 'REPORTE DE MONITOREO DIARIO DE CLASES - ÁREA DE CALIDAD');
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue('A2', "Periodo: {$data['period']['name']} | Fecha monitoreada: {$data['date']} ({$data['day_name']}) | Programas vigentes: {$data['summary']['active_programs']}");
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A2')->getFont()->setSize(10);

        $headers = [
            'N°',
            'Programa de Estudios',
            'Ciclo',
            'Turno / Sección',
            'Unidad Didáctica',
            'Docente',
            'Último Acceso Docente',
            'Horario en la Fecha',
            'Estudiantes',
            'Sílabo',
            'Asistencia en la Fecha',
            'Sesiones / Contenidos',
        ];

        $rowNum = 4;
        foreach ($headers as $colIdx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$colLetter}{$rowNum}", $label);
        }

        $headerStyle = $sheet->getStyle("A{$rowNum}:L{$rowNum}");
        $headerStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1F4E78');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach ($filtered as $idx => $item) {
            $r = $rowNum + 1 + $idx;
            $att = $item['attendance_on_date'];
            if (!$att) {
                $attLabel = $item['scheduled_on_date'] ? 'No registrada' : 'Sin registro en la fecha';
            } elseif ($att['marked'] === 0) {
                $attLabel = "Lista abierta sin marcar (0/{$att['total']})";
            } else {
                $attLabel = "Registrada ({$att['attended']}P / {$att['late']}T / {$att['absence']}F)";
                if (!empty($att['session_name'])) {
                    $attLabel .= " - {$att['session_name']}";
                }
            }

            $sheet->setCellValue("A{$r}", $idx + 1);
            $sheet->setCellValue("B{$r}", $item['study_program']);
            $sheet->setCellValue("C{$r}", $item['cycle']);
            $sheet->setCellValue("D{$r}", "{$item['shift']} - {$item['section']}");
            $sheet->setCellValue("E{$r}", $item['course']);
            $sheet->setCellValue("F{$r}", $item['teacher_name'] ?: 'Sin docente asignado');
            $sheet->setCellValue("G{$r}", $item['teacher_last_login'] ?: 'Sin acceso');
            $sheet->setCellValue("H{$r}", $item['date_hours'] ?: 'No programado este día');
            $sheet->setCellValue("I{$r}", $item['students_count']);
            $sheet->setCellValue("J{$r}", $item['syllabus_count'] > 0 ? "Cargado ({$item['syllabus_count']})" : 'Pendiente');
            $sheet->setCellValue("K{$r}", $attLabel);
            $sheet->setCellValue("L{$r}", "{$item['sessions_count']} sesiones / {$item['contents_count']} contenidos");
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'monitoreo_clases_' . $data['date'] . '.xlsx';

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $binary = ob_get_clean();

        return Response::file(
            $binary,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $filename
        );
    }

    private static function fetchAttendanceByDate(int $classroomId, string $date): array
    {
        return DB::table('assistance')
            ->join('person', 'person.id', '=', 'assistance.person_id')
            ->leftJoin('content_group', function ($join) {
                $join->on('content_group.id', '=', 'assistance.content_group_id')
                    ->whereNull('content_group.deleted_at');
            })
            ->where('assistance.classroom_id', $classroomId)
            ->whereNull('assistance.deleted_at')
            ->whereDate('assistance.created_at', $date)
            ->select([
                'assistance.id',
                'assistance.person_id',
                'person.document_number',
                'person.names',
                'assistance.status',
                'assistance.date as marked_at',
                'assistance.reason',
                DB::raw('COALESCE(content_group.title, assistance.session_name) as session_name'),
            ])
            ->orderBy('person.names', 'asc')
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'person_id' => (int) $row->person_id,
                'document_number' => $row->document_number,
                'names' => $row->names,
                'status' => $row->status,
                'marked_at' => $row->marked_at,
                'reason' => $row->reason,
                'session_name' => $row->session_name,
            ])
            ->values()
            ->all();
    }

    private static function activeProgramsForPeriod(int $periodId): array
    {
        return StudyProgram::query()
            ->select(['study_program.id', 'study_program.name'])
            ->join('course', 'course.study_program_id', '=', 'study_program.id')
            ->join('classroom', 'classroom.course_id', '=', 'course.id')
            ->where('classroom.period_id', $periodId)
            ->whereNull('course.deleted_at')
            ->whereNull('classroom.deleted_at')
            ->distinct()
            ->orderBy('study_program.name', 'asc')
            ->get()
            ->map(fn ($p) => ['id' => (int) $p->id, 'name' => $p->name])
            ->values()
            ->all();
    }

    private static function cycleSortKey(string $cycle): int
    {
        static $order = [
            'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5,
            'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10,
        ];
        $key = strtoupper(trim($cycle));
        return $order[$key] ?? 99;
    }
}
