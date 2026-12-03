<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Helpers\AssistanceHelper;
use Modules\Tenant\Modules\Classroom\Helpers\ClassroomHelper;
use Modules\Tenant\Modules\Classroom\Models\Assistance;
use Modules\Tenant\Modules\Classroom\Models\Classroom;
use Modules\Tenant\Modules\Classroom\Models\ContentGroup;
use Modules\Tenant\Modules\Classroom\Models\Participant;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Models\User;

class AssistanceRepository
{
    public const DPI_THRESHOLD = DpiConfigRepository::DEFAULT_DPI_PERCENTAGE;
    public const DPI_BASE_SESSIONS = DpiConfigRepository::DEFAULT_CLASSES;
    public const DPI_MIN_ABSENCES = 5;

    public static function isSyllabusTitle(?string $title): bool
    {
        $normalized = mb_strtolower(trim((string) $title));
        return in_array($normalized, ['sílabo', 'silabo'], true);
    }

    public static function dates(int $classroom_id)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);

        $classroom = Classroom::byKey('id', $classroom_id);

        ClassroomHelper::validateTeacherAccess($user->person_id, $classroom_id);

        $dates = $classroom->assistances()
            ->selectRaw("
                DATE(assistance.created_at) as date,
                CONCAT(SUM(IF(assistance.status IN ('attended', 'late'), 1, 0)), '/', COUNT(assistance.id)) as value,
                MAX(assistance.content_group_id) as content_group_id,
                MAX(COALESCE(content_group.title, assistance.session_name)) as session_name
            ")
            ->leftJoin('content_group', function ($join) {
                $join->on('assistance.content_group_id', '=', 'content_group.id')
                    ->whereNull('content_group.deleted_at');
            })
            ->whereNull('assistance.deleted_at')
            ->groupByRaw('DATE(assistance.created_at)')
            ->orderByRaw('DATE(assistance.created_at) DESC')
            ->get();

        return $dates->map(function ($row) {
            $row->content_group_id = $row->content_group_id !== null ? (int) $row->content_group_id : null;
            $row->session_name = $row->session_name ? trim((string) $row->session_name) : null;
            return $row;
        });
    }

    public static function classroomSessionsCatalog(int $classroom_id): array
    {
        $groups = ContentGroup::where('classroom_id', $classroom_id)
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(title)) NOT IN (?, ?)', ['sílabo', 'silabo'])
            ->orderBy('id', 'asc')
            ->get(['id', 'title', 'created_at'])
            ->reject(fn ($group) => self::isSyllabusTitle($group->title))
            ->values();

        $linkedRows = Assistance::selectRaw('content_group_id, DATE(created_at) as date')
            ->where('classroom_id', $classroom_id)
            ->whereNull('deleted_at')
            ->whereNotNull('content_group_id')
            ->groupBy('content_group_id', DB::raw('DATE(created_at)'))
            ->orderBy('date', 'asc')
            ->get();

        $linkedDatesMap = [];
        foreach ($linkedRows as $row) {
            $linkedDatesMap[(int) $row->content_group_id][] = $row->date;
        }

        $sessions = $groups->map(function ($group) use ($linkedDatesMap) {
            return [
                'id'           => (int) $group->id,
                'title'        => trim((string) $group->title),
                'created_date' => $group->created_at ? Carbon::parse($group->created_at)->format('Y-m-d') : null,
                'linked_dates' => $linkedDatesMap[(int) $group->id] ?? [],
            ];
        })->values();

        $nextUnlinked = $sessions->first(fn ($item) => empty($item['linked_dates']));

        if ($nextUnlinked) {
            $suggested = [
                'mode'             => 'existing',
                'content_group_id' => $nextUnlinked['id'],
                'session_name'     => $nextUnlinked['title'],
            ];
        } else {
            $maxNumber = 0;
            foreach ($sessions as $s) {
                if (preg_match('/(\d+)/', $s['title'], $m)) {
                    $maxNumber = max($maxNumber, (int) $m[1]);
                }
            }
            $totalAssistanceDates = Assistance::where('classroom_id', $classroom_id)
                ->whereNull('deleted_at')
                ->distinct()
                ->count(DB::raw('DATE(created_at)'));
            $nextNumber = max($maxNumber, $sessions->count(), $totalAssistanceDates) + 1;

            $suggested = [
                'mode'             => 'new',
                'content_group_id' => null,
                'session_name'     => 'SESIÓN ' . $nextNumber,
            ];
        }

        return [
            'sessions'               => $sessions->toArray(),
            'next_suggested_session' => $suggested,
        ];
    }

    private static function resolveOrCreateContentGroup(int $classroom_id, string $title): ContentGroup
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || self::isSyllabusTitle($cleanTitle)) {
            throw new Exception('El nombre de la sesión no es válido.');
        }

        $existing = ContentGroup::where('classroom_id', $classroom_id)
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(title)) = ?', [mb_strtolower($cleanTitle)])
            ->first();

        if ($existing) {
            return $existing;
        }

        return ContentGroup::create([
            'classroom_id' => $classroom_id,
            'title'        => $cleanTitle,
        ]);
    }

    private static function findAutoUnlinkedContentGroup(int $classroom_id, ?string $targetDate = null): ?ContentGroup
    {
        $usedGroupIds = Assistance::where('classroom_id', $classroom_id)
            ->whereNull('deleted_at')
            ->whereNotNull('content_group_id')
            ->distinct()
            ->pluck('content_group_id')
            ->toArray();

        $baseQuery = ContentGroup::where('classroom_id', $classroom_id)
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(title)) NOT IN (?, ?)', ['sílabo', 'silabo']);

        if (!empty($usedGroupIds)) {
            $baseQuery->whereNotIn('id', $usedGroupIds);
        }

        if ($targetDate) {
            $sameDay = (clone $baseQuery)
                ->whereDate('created_at', $targetDate)
                ->orderBy('id', 'asc')
                ->first();
            if ($sameDay) {
                return $sameDay;
            }
        }

        return $baseQuery->orderBy('id', 'asc')->first();
    }

    private static function resolveSessionLinkPayload(Request $request, int $classroom_id, bool $autoFallback = true): array
    {
        if ($request->boolean('unlink')) {
            return [null, null];
        }

        if ($request->filled('content_group_id')) {
            $group = ContentGroup::where('id', (int) $request->input('content_group_id'))
                ->where('classroom_id', $classroom_id)
                ->whereNull('deleted_at')
                ->first();

            if (!$group || self::isSyllabusTitle($group->title)) {
                throw new Exception('La sesión seleccionada no pertenece a esta unidad didáctica.');
            }

            return [(int) $group->id, trim((string) $group->title)];
        }

        $sessionName = trim((string) $request->input('session_name', ''));
        if ($sessionName !== '') {
            if ($request->boolean('create_content_group')) {
                $group = self::resolveOrCreateContentGroup($classroom_id, $sessionName);
                return [(int) $group->id, trim((string) $group->title)];
            }

            return [null, $sessionName];
        }

        if ($autoFallback) {
            $autoGroup = self::findAutoUnlinkedContentGroup($classroom_id, $request->input('date'));
            if ($autoGroup) {
                return [(int) $autoGroup->id, trim((string) $autoGroup->title)];
            }
        }

        return [null, null];
    }

    /**
     * Al crear una sesión en Contenido, vincula automáticamente la asistencia de hoy si estaba sin sesión,
     * o la apertura en blanco para el docente si aún no existía lista hoy y la clase tiene participantes.
     */
    public static function autoLinkOrCreateForSession(ContentGroup $content_group): array
    {
        if (self::isSyllabusTitle($content_group->title)) {
            return ['action' => null, 'date' => null];
        }

        $classroom_id = (int) $content_group->classroom_id;
        $today = Carbon::now()->format('Y-m-d');
        $title = trim((string) $content_group->title);

        $todayQuery = Assistance::where('classroom_id', $classroom_id)
            ->whereDate('created_at', $today)
            ->whereNull('deleted_at');

        if ((clone $todayQuery)->exists()) {
            $hasLinked = (clone $todayQuery)
                ->where(function ($q) {
                    $q->whereNotNull('content_group_id')
                        ->orWhere(function ($q2) {
                            $q2->whereNotNull('session_name')
                                ->where('session_name', '<>', '');
                        });
                })
                ->exists();

            if (!$hasLinked) {
                (clone $todayQuery)->update([
                    'content_group_id' => $content_group->id,
                    'session_name'     => $title,
                    'updated_at'       => Carbon::now(),
                ]);

                return ['action' => 'linked', 'date' => $today];
            }

            return ['action' => 'queued', 'date' => null];
        }

        $persons_id = Participant::where('classroom_id', $classroom_id)
            ->whereNull('deleted_at')
            ->pluck('person_id')
            ->toArray();

        if (empty($persons_id)) {
            return ['action' => 'no_participants', 'date' => null];
        }

        $now = Carbon::now();
        $records = [];
        foreach ($persons_id as $person_id) {
            $records[] = [
                'classroom_id'     => $classroom_id,
                'content_group_id' => $content_group->id,
                'session_name'     => $title,
                'person_id'        => $person_id,
                'status'           => null,
                'date'             => null,
                'reason'           => null,
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
        }

        Assistance::insert($records);

        return ['action' => 'created', 'date' => $today];
    }

    public static function linkSession(Request $request): array
    {
        $session = SessionManager::get();

        $user = User::find($session->id);

        ClassroomHelper::validateTeacherAccess($user->person_id, (int) $request->classroom_id);
        PeriodHelper::validateByClassroom((int) $request->classroom_id);

        $classroom = Classroom::byKey('id', (int) $request->classroom_id);

        return DB::transaction(function () use ($request, $classroom) {
            $exists = $classroom->assistances()
                ->whereDate('created_at', $request->date)
                ->whereNull('deleted_at')
                ->exists();

            if (!$exists) {
                throw new Exception('No existe lista de asistencia registrada para la fecha seleccionada.');
            }

            [$contentGroupId, $sessionName] = self::resolveSessionLinkPayload($request, $classroom->id, false);

            $classroom->assistances()
                ->whereDate('created_at', $request->date)
                ->whereNull('deleted_at')
                ->update([
                    'content_group_id' => $contentGroupId,
                    'session_name'     => $sessionName,
                    'updated_at'       => Carbon::now(),
                ]);

            return [
                'date'               => $request->date,
                'content_group_id'   => $contentGroupId,
                'session_name'       => $sessionName,
                'available_sessions' => self::classroomSessionsCatalog($classroom->id),
            ];
        });
    }

    public static function markAll(Request $request): array
    {
        $session = SessionManager::get();

        $user = User::find($session->id);

        ClassroomHelper::validateTeacherAccess($user->person_id, (int) $request->classroom_id);
        PeriodHelper::validateByClassroom((int) $request->classroom_id);

        $classroom = Classroom::byKey('id', (int) $request->classroom_id);
        $targetDate = (string) $request->date;

        self::syncMissingParticipantsForDate($classroom, $targetDate);

        $rawStatus = $request->input('status');
        $status = ($rawStatus === null || $rawStatus === '') ? null : (string) $rawStatus;

        return DB::transaction(function () use ($classroom, $targetDate, $status) {
            $query = $classroom->assistances()
                ->whereDate('created_at', $targetDate)
                ->whereNull('deleted_at');

            if (!(clone $query)->exists()) {
                throw new Exception('No existe lista de asistencia registrada para la fecha seleccionada.');
            }

            $now = Carbon::now();
            $updated = (clone $query)->update([
                'status'     => $status,
                'date'       => $status !== null ? $now : null,
                'reason'     => null,
                'updated_at' => $now,
            ]);

            return [
                'date'    => $targetDate,
                'status'  => $status,
                'updated' => $updated,
            ];
        });
    }

    public static function list(Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);
        $is_teacher = $user->rol_id == RolTenant::TEACHER;

        AssistanceHelper::validateListRequest($request, $is_teacher);

        if ($is_teacher && $request->boolean('summary')) {
            return self::summary($request);
        }

        $classroom = Classroom::byKey('id', $request->classroom_id);

        if ($is_teacher) {
            ClassroomHelper::validateTeacherAccess($user->person_id, $request->classroom_id);

            if ($request->input('action') === 'sessions') {
                return self::classroomSessionsCatalog($classroom->id);
            }

            if ($request->input('action') === 'link_session') {
                return self::linkSession($request);
            }

            if ($request->input('action') === 'mark_all') {
                return self::markAll($request);
            }

            self::syncMissingParticipantsForDate($classroom, (string) $request->date);

            $assistances = $classroom->assistances()
                ->select([
                    'assistance.id',
                    'person.names as person',
                    'user.avatar as photo',
                    'assistance.content_group_id',
                    DB::raw('COALESCE(content_group.title, assistance.session_name) as session_name'),
                    'assistance.status',
                    'assistance.date',
                    'assistance.reason',
                ])
                ->join('person', 'assistance.person_id', 'person.id')
                ->leftJoin('user', function ($join) {
                    $join->on('person.id', '=', 'user.person_id')
                        ->whereNull('user.deleted_at');
                })
                ->leftJoin('content_group', function ($join) {
                    $join->on('assistance.content_group_id', '=', 'content_group.id')
                        ->whereNull('content_group.deleted_at');
                })
                ->whereDate('assistance.created_at', $request->date)
                ->whereNull('assistance.deleted_at')
                ->orderBy('person.names', 'asc')
                ->get();

            if ($request->boolean('with_session_meta')) {
                $first = $assistances->first();
                return [
                    'items' => $assistances,
                    'session' => [
                        'date'             => $request->date,
                        'content_group_id' => $first && $first->content_group_id !== null ? (int) $first->content_group_id : null,
                        'session_name'     => $first && $first->session_name ? trim((string) $first->session_name) : null,
                    ],
                    'available_sessions' => self::classroomSessionsCatalog($classroom->id),
                ];
            }

            return $assistances;
        }

        ClassroomHelper::validateStudentAccess($user->person_id, $request->classroom_id);

        $assistances = $classroom->assistances()
            ->selectRaw("
                assistance.id,
                DATE(assistance.created_at) as date,
                assistance.status
            ")
            ->whereNull('assistance.deleted_at')
            ->where('assistance.person_id', $user->person_id)
            ->orderBy('assistance.created_at', 'desc')
            ->get();

        return $assistances;
    }

    public static function create(Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);

        AssistanceHelper::validateRequest($request);
        ClassroomHelper::validateTeacherAccess($user->person_id, $request->classroom_id);
        PeriodHelper::validateByClassroom($request->classroom_id);

        $count = Assistance::select()
            ->where('classroom_id', $request->classroom_id)
            ->whereDate('created_at', $request->date)
            ->whereNull('deleted_at')
            ->count();

        if ($count) {
            throw new Exception('Ya se ha creado la asistencia para esa fecha');
        }

        [$contentGroupId, $sessionName] = self::resolveSessionLinkPayload($request, (int) $request->classroom_id, false);

        $persons_id = Participant::select()
            ->where('classroom_id', $request->classroom_id)
            ->whereNull('deleted_at')
            ->pluck('person_id')
            ->toArray();

        $date = Carbon::parse($request->date . ' ' . Carbon::now('America/Lima')->format('H:i:s'));

        $records = [];
        foreach ($persons_id as $person_id) {
            $records[] = [
                'classroom_id'     => $request->classroom_id,
                'content_group_id' => $contentGroupId,
                'session_name'     => $sessionName,
                'person_id'        => $person_id,
                'status'           => null,
                'date'             => null,
                'reason'           => null,
                'created_at'       => $date,
                'updated_at'       => $date,
            ];
        }

        Assistance::insert($records);

        return self::list($request);
    }

    /**
     * Si un estudiante se inscribe al aula después de creada la lista de asistencia de una
     * fecha en periodo abierto, inserta su fila en blanco para que aparezca al tomar lista.
     */
    private static function syncMissingParticipantsForDate(Classroom $classroom, string $targetDate): void
    {
        $period = $classroom->period;
        if (!$period || $period->status !== 'SIN TERMINO') {
            return;
        }

        $existingRows = $classroom->assistances()
            ->whereDate('assistance.created_at', $targetDate)
            ->whereNull('assistance.deleted_at')
            ->orderBy('assistance.id', 'asc')
            ->get(['person_id', 'content_group_id', 'session_name', 'created_at']);

        if ($existingRows->isEmpty()) {
            return;
        }

        $existingPersonIds = $existingRows->pluck('person_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        $missingPersonIds = Participant::where('classroom_id', $classroom->id)
            ->whereNull('deleted_at')
            ->whereNotIn('person_id', $existingPersonIds)
            ->pluck('person_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($missingPersonIds)) {
            return;
        }

        $template = $existingRows->first();
        $updatedAt = Carbon::now();
        $records = [];

        foreach ($missingPersonIds as $personId) {
            $records[] = [
                'classroom_id'     => $classroom->id,
                'content_group_id' => $template->content_group_id,
                'session_name'     => $template->session_name,
                'person_id'        => $personId,
                'status'           => null,
                'date'             => null,
                'reason'           => null,
                'created_at'       => $template->created_at,
                'updated_at'       => $updatedAt,
            ];
        }

        Assistance::insert($records);
    }

    public static function mark(int $id, Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);

        $assistance = Assistance::byKey('id', $id);

        AssistanceHelper::validateMarkRequest($request);
        ClassroomHelper::validateTeacherAccess($user->person_id, $assistance->classroom_id);
        PeriodHelper::validateByClassroom($assistance->classroom_id);

        $date = Carbon::now();

        $assistance->update([
            'status' => $request->status,
            'date'   => $date,
            'reason' => $request->status == 'late' && $request->reason ? $request->reason : null,
        ]);

        return 'Asistencia actualizada correctamente';
    }

    public static function absencesPerDay(Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);

        AssistanceHelper::validateAbsencesPerDayRequest($request);
        ClassroomHelper::validateTeacherAccess($user->person_id, $request->classroom_id);

        $classroom = Classroom::byKey('id', $request->classroom_id);

        $result = $classroom->assistances()
            ->selectRaw("
                assistance.id,
                person.names as person,
                IF(assistance.status = 'attended', 1, 0) as attended,
                IF(assistance.status = 'absence', 1, 0) as absence,
                IF(assistance.status = 'late', 1, 0) as late,
                assistance.reason,
                COALESCE(content_group.title, assistance.session_name) as session_name
            ")
            ->join('person', 'assistance.person_id', 'person.id')
            ->leftJoin('content_group', function ($join) {
                $join->on('assistance.content_group_id', '=', 'content_group.id')
                    ->whereNull('content_group.deleted_at');
            })
            ->whereDate('assistance.created_at', $request->date)
            ->whereNull('assistance.deleted_at')
            ->orderBy('person.names', 'asc')
            ->get();

        $firstWithSession = $result->first(fn ($row) => !empty($row->session_name));
        $sessionName = $firstWithSession ? trim((string) $firstWithSession->session_name) : null;

        return [$result, $classroom, $request->date, $sessionName];
    }

    public static function summary(Request $request): array
    {
        [$result, $classroom, $participants, $meta] = self::consolidated($request);

        return [
            'dates_count'        => $meta['dates_count'],
            'total_course_dates' => $meta['total_course_dates'],
            'is_partial_range'   => $meta['is_partial_range'],
            'dpi_threshold'      => $meta['dpi_threshold'],
            'risk_threshold'     => $meta['risk_threshold'],
            'dpi_base_sessions'  => $meta['dpi_base_sessions'],
            'dpi_min_absences'   => $meta['dpi_min_absences'],
            'risk_min_absences'  => $meta['risk_min_absences'],
            'total_students'     => $meta['total_students'],
            'dpi_count'          => $meta['dpi_count'],
            'risk_count'         => $meta['risk_count'],
            'regular_count'      => $meta['regular_count'],
            'course_dpi_count'   => $meta['course_dpi_count'],
            'course_risk_count'  => $meta['course_risk_count'],
            'date_sessions'      => $meta['date_sessions'],
            'participants'       => $participants->values()->toArray(),
        ];
    }

    public static function consolidated(Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);

        AssistanceHelper::validateAttendanceConsolidatedRequest($request);
        if (!in_array((int) $user->rol_id, [RolTenant::QUALITY_HEAD, RolTenant::ADMINISTRADOR, RolTenant::SECRETARY], true)) {
            ClassroomHelper::validateTeacherAccess($user->person_id, $request->classroom_id);
        }

        $classroom = Classroom::byKey('id', $request->classroom_id);
        $classroom->load([
            'course.studyProgram',
            'course.cycle',
            'period',
            'section',
            'shift',
            'teacher.person',
        ]);

        $startDate = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? $request->input('end_date') : null;

        $allAssistances = $classroom->assistances()
            ->selectRaw("
                DATE(assistance.created_at) as date,
                assistance.id,
                person.id as person_id,
                person.names as person,
                COALESCE(content_group.title, assistance.session_name) as session_name,
                CASE
                    WHEN assistance.status = 'attended' THEN 'P'
                    WHEN assistance.status = 'absence' THEN 'F'
                    WHEN assistance.status = 'late' THEN 'T'
                    ELSE ''
                END as assistance
            ")
            ->join('person', 'assistance.person_id', 'person.id')
            ->leftJoin('content_group', function ($join) {
                $join->on('assistance.content_group_id', '=', 'content_group.id')
                    ->whereNull('content_group.deleted_at');
            })
            ->whereNull('assistance.deleted_at')
            ->orderBy('date', 'asc')
            ->orderBy('person.names', 'asc')
            ->get();

        $result = $allAssistances->filter(function ($item) use ($startDate, $endDate) {
            if ($startDate && $item->date < $startDate) {
                return false;
            }
            if ($endDate && $item->date > $endDate) {
                return false;
            }
            return true;
        })->values();

        $dateSessions = [];
        foreach ($result as $item) {
            if (!empty($item->session_name) && !isset($dateSessions[$item->date])) {
                $dateSessions[$item->date] = trim((string) $item->session_name);
            }
        }

        $participants = $classroom->participants()
            ->selectRaw("
                person.id as id,
                person.document_number as document_number,
                person.names as person
            ")
            ->join('person', 'participant.person_id', 'person.id')
            ->whereNull('participant.deleted_at')
            ->orderBy('person.names', 'asc')
            ->get();

        $rangeByPerson = $result->groupBy('person_id');
        $allByPerson = $allAssistances->groupBy('person_id');

        $allDates = $allAssistances->pluck('date')->unique()->sort()->values();
        $rangeDates = $result->pluck('date')->unique()->sort()->values();
        $isPartialRange = ($startDate !== null || $endDate !== null) && ($rangeDates->count() < $allDates->count());

        $dpiConfig = DpiConfigRepository::resolveClassroomConfig(
            (int) $classroom->id,
            $classroom->course?->study_program_id ? (int) $classroom->course->study_program_id : null
        );

        $dpiStudents = [];
        $riskStudents = [];
        $courseDpiStudents = [];
        $dpiCount = 0;
        $riskCount = 0;
        $regularCount = 0;
        $courseDpiCount = 0;
        $courseRiskCount = 0;

        $participants = $participants->map(function ($participant) use (
            $rangeByPerson,
            $allByPerson,
            $dpiConfig,
            &$dpiStudents,
            &$riskStudents,
            &$courseDpiStudents,
            &$dpiCount,
            &$riskCount,
            &$regularCount,
            &$courseDpiCount,
            &$courseRiskCount
        ) {
            $rangeStats = self::computePersonStats($rangeByPerson->get($participant->id, collect()), $dpiConfig);
            $courseStats = self::computePersonStats($allByPerson->get($participant->id, collect()), $dpiConfig);

            $participant->attended = $rangeStats['attended'];
            $participant->late = $rangeStats['late'];
            $participant->absence = $rangeStats['absence'];
            $participant->total_marked = $rangeStats['total_marked'];
            $participant->absence_percentage = $rangeStats['absence_percentage'];
            $participant->is_dpi = $rangeStats['is_dpi'];
            $participant->is_risk = $rangeStats['is_risk'];
            $participant->condition = $rangeStats['condition'];

            $participant->course_attended = $courseStats['attended'];
            $participant->course_late = $courseStats['late'];
            $participant->course_absence = $courseStats['absence'];
            $participant->course_total_marked = $courseStats['total_marked'];
            $participant->course_absence_percentage = $courseStats['absence_percentage'];
            $participant->course_is_dpi = $courseStats['is_dpi'];
            $participant->course_is_risk = $courseStats['is_risk'];
            $participant->course_condition = $courseStats['condition'];

            if ($rangeStats['is_dpi']) {
                $dpiCount++;
                $dpiStudents[] = [
                    'id'                 => $participant->id,
                    'document_number'    => $participant->document_number ?? '-',
                    'person'             => $participant->person,
                    'absence'            => $rangeStats['absence'],
                    'total_marked'       => $rangeStats['total_marked'],
                    'absence_percentage' => $rangeStats['absence_percentage'],
                ];
            } elseif ($rangeStats['is_risk']) {
                $riskCount++;
                $riskStudents[] = [
                    'id'                 => $participant->id,
                    'document_number'    => $participant->document_number ?? '-',
                    'person'             => $participant->person,
                    'absence'            => $rangeStats['absence'],
                    'total_marked'       => $rangeStats['total_marked'],
                    'absence_percentage' => $rangeStats['absence_percentage'],
                ];
            } elseif ($rangeStats['condition'] === 'REGULAR') {
                $regularCount++;
            }

            if ($courseStats['is_dpi']) {
                $courseDpiCount++;
                $courseDpiStudents[] = [
                    'id'                 => $participant->id,
                    'document_number'    => $participant->document_number ?? '-',
                    'person'             => $participant->person,
                    'absence'            => $courseStats['absence'],
                    'total_marked'       => $courseStats['total_marked'],
                    'absence_percentage' => $courseStats['absence_percentage'],
                ];
            } elseif ($courseStats['is_risk']) {
                $courseRiskCount++;
            }

            return $participant;
        });

        $meta = [
            'start_date'          => $startDate,
            'end_date'            => $endDate,
            'has_range'           => $startDate !== null || $endDate !== null,
            'is_partial_range'    => $isPartialRange,
            'dates_count'         => $rangeDates->count(),
            'total_course_dates'  => $allDates->count(),
            'first_date'          => $rangeDates->first(),
            'last_date'           => $rangeDates->last(),
            'date_sessions'       => $dateSessions,
            'dpi_threshold'       => $dpiConfig['dpi_percentage'],
            'risk_threshold'      => $dpiConfig['risk_percentage'],
            'dpi_base_sessions'   => $dpiConfig['total_classes'],
            'dpi_min_absences'    => $dpiConfig['dpi_min_absences'],
            'risk_min_absences'   => $dpiConfig['risk_min_absences'],
            'total_students'      => $participants->count(),
            'dpi_count'           => $dpiCount,
            'risk_count'          => $riskCount,
            'regular_count'       => $regularCount,
            'course_dpi_count'    => $courseDpiCount,
            'course_risk_count'   => $courseRiskCount,
            'dpi_students'        => $dpiStudents,
            'risk_students'       => $riskStudents,
            'course_dpi_students' => $courseDpiStudents,
            'teacher_name'        => $classroom->teacher?->person?->names ?? '-',
        ];

        return [$result, $classroom, $participants, $meta];
    }

    private static function computePersonStats(Collection $records, array $dpiConfig): array
    {
        $attended = 0;
        $late = 0;
        $absence = 0;

        foreach ($records as $record) {
            if ($record->assistance === 'P') {
                $attended++;
            } elseif ($record->assistance === 'T') {
                $late++;
            } elseif ($record->assistance === 'F') {
                $absence++;
            }
        }

        $totalMarked = $attended + $late + $absence;
        $eval = DpiConfigRepository::evaluateStudentStatus($absence, $totalMarked, $dpiConfig);

        return [
            'attended'           => $attended,
            'late'               => $late,
            'absence'            => $absence,
            'total_marked'       => $totalMarked,
            'absence_percentage' => $eval['absence_percentage'],
            'is_dpi'             => $eval['is_dpi'],
            'is_risk'            => $eval['is_risk'],
            'condition'          => $eval['condition'],
        ];
    }

    public static function deleteMultiple(Request $request)
    {
        $session = SessionManager::get();

        $user = User::find($session->id);

        AssistanceHelper::validateDeleteMultipleRequest($request);
        ClassroomHelper::validateTeacherAccess($user->person_id, $request->classroom_id);

        $classroom = Classroom::byKey('id', $request->classroom_id);

        $classroom->assistances()
            ->whereDate('created_at', $request->date)
            ->where('classroom_id', $request->classroom_id)
            ->update(['deleted_at' => Carbon::now()]);

        $updatedAssistances = $classroom->assistances()
            ->select([
                'assistance.id',
                'person.names as person',
                'user.avatar as photo',
                'assistance.status',
                'assistance.date',
                'assistance.reason',
            ])
            ->join('person', 'assistance.person_id', 'person.id')
            ->leftJoin('user', function ($join) {
                $join->on('person.id', '=', 'user.person_id')
                    ->whereNull('user.deleted_at');
            })
            ->whereDate('assistance.created_at', $request->date)
            ->whereNull('assistance.deleted_at')
            ->orderBy('person.names', 'asc')
            ->get();

        return $updatedAssistances;
    }
}
