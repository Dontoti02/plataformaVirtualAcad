<?php

namespace Modules\Tenant\Modules\User\Repositories;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Models\Classroom;
use Modules\Tenant\Modules\Classroom\Models\Participant;
use Modules\Tenant\Modules\Classroom\Models\Student;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\Management\Models\Staff;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Helpers\RolHelper;
use Modules\Tenant\Modules\User\Helpers\UserHelper;
use Modules\Tenant\Modules\User\Models\Person;
use Modules\Tenant\Modules\User\Models\Rol;
use Modules\Tenant\Modules\User\Models\User;

class UserRepository
{
    public static function params()
    {
        $documents = Person::select('document_type')
            ->distinct()
            ->pluck('document_type')
            ->toArray();

        $roles = Rol::select('id', 'name')
            ->orderBy('id', 'asc')
            ->get();

        $studyPrograms = StudyProgram::select('id', 'name')
            ->orderBy('name', 'asc')
            ->get();

        $romanOrder = [
            'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5,
            'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10,
        ];
        $cycles = Cycle::select('id', 'name')
            ->get()
            ->sortBy(fn ($c) => $romanOrder[strtoupper(trim((string) $c->name))] ?? (99 + (int) $c->id))
            ->values();

        $periods = Period::select('id', 'name', 'status')
            ->orderByDesc('id')
            ->get();

        $defaultPeriodId = self::resolveTargetPeriodId(null);

        $result = [
            'documents' => $documents,
            'roles' => $roles,
            'study_programs' => $studyPrograms,
            'cycles' => $cycles,
            'periods' => $periods,
            'default_period_id' => $defaultPeriodId,
            'student_statuses' => UserHelper::studentStatuses(),
        ];

        return $result;
    }

    public static function list(Request $request)
    {
        RolHelper::validateSecretaryOrAdminAccess();

        UserHelper::validateListRequest($request);

        $users = User::select([
            'user.id',
            'user.person_id',
            'rol.id as rol_id',
            'user.avatar as photo',
            'person.names',
            'person.phone',
            'person.document_type',
            'person.document_number',
            'user.email',
            'user.is_active',
            'user.last_login',
        ])
            ->join('rol_user', 'user.id', 'rol_user.user_id')
            ->join('rol', function ($join) use ($request) {
                $join->on('rol_user.rol_id', 'rol.id')
                    ->whereIn('rol.id', $request->rol_ids);
            })
            ->join('person', 'person.id', 'user.person_id')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->search);
                $query->where(function ($query) use ($search) {
                    $query->where('person.names', 'like', "%$search%")
                        ->orWhere('person.document_number', 'like', "%$search%")
                        ->orWhere('person.phone', 'like', "%$search%")
                        ->orWhere('person.email', 'like', "%$search%")
                        ->orWhere('user.email', 'like', "%$search%");
                });
            })
            ->orderBy('person.names')
            ->distinct()
            ->paginate($request->size, ['*'], 'page', $request->page);

        $items = $users->items();
        $userIds = array_values(array_unique(array_map(fn ($i) => (int) $i->id, $items)));
        $rolesByUser = [];
        if (!empty($userIds)) {
            $roleRows = DB::table('rol_user')
                ->whereIn('user_id', $userIds)
                ->orderBy('rol_id', 'asc')
                ->get(['user_id', 'rol_id']);
            foreach ($roleRows as $rr) {
                $rolesByUser[(int) $rr->user_id][] = (int) $rr->rol_id;
            }
        }

        $pagePersonIds = array_values(array_unique(array_map(fn ($i) => (int) $i->person_id, $items)));
        $studentMap = self::fetchStudentSummariesByPersonIds($pagePersonIds);

        foreach ($items as $item) {
            $uid = (int) $item->id;
            $item->rol_ids = $rolesByUser[$uid] ?? [(int) $item->rol_id];

            $summary = $studentMap[(int) $item->person_id] ?? null;
            if ($summary !== null || in_array(RolTenant::STUDENT, $item->rol_ids, true)) {
                $current = $summary['current'] ?? null;
                $item->student_id = $current['id'] ?? null;
                $item->period_id = $current['period_id'] ?? null;
                $item->period_name = $current['period_name'] ?? null;
                $item->study_program_id = $current['study_program_id'] ?? null;
                $item->study_program_name = $current['study_program_name'] ?? null;
                $item->cycle_id = $current['cycle_id'] ?? null;
                $item->cycle_name = $current['cycle_name'] ?? null;
                $item->student_status = $current['student_status'] ?? null;
                $item->student_records = $summary['records'] ?? [];
            }
        }

        $result = [
            'page' => $request->page,
            'size' => $request->size,
            'total' => $users->total(),
            'users' => $items,
        ];

        return $result;
    }

    public static function candidates(Request $request)
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $search = trim((string) $request->input('search', ''));

        $rows = Person::query()
            ->select([
                'person.id as person_id',
                'person.document_type',
                'person.document_number',
                'person.names',
                'person.phone',
                'person.email as person_email',
                'user.id as user_id',
                'user.email as user_email',
                'user.is_active',
                DB::raw("EXISTS (SELECT 1 FROM staff WHERE staff.person_id = person.id AND staff.deleted_at IS NULL) as is_staff"),
            ])
            ->leftJoin('user', function ($join) {
                $join->on('user.person_id', '=', 'person.id')
                    ->whereNull('user.deleted_at');
            })
            ->whereNull('person.deleted_at')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('person.names', 'like', "%$search%")
                        ->orWhere('person.document_number', 'like', "%$search%")
                        ->orWhere('person.email', 'like', "%$search%")
                        ->orWhere('user.email', 'like', "%$search%");
                });
            })
            ->orderByDesc('is_staff')
            ->orderBy('person.names', 'asc')
            ->limit(25)
            ->get();

        $userIds = $rows->pluck('user_id')->filter()->unique()->values()->all();
        $rolesMap = [];

        if (!empty($userIds)) {
            $roleRows = DB::table('rol_user')
                ->join('rol', 'rol.id', '=', 'rol_user.rol_id')
                ->whereIn('rol_user.user_id', $userIds)
                ->select(['rol_user.user_id', 'rol.id', 'rol.name'])
                ->get();

            foreach ($roleRows as $rr) {
                $rolesMap[(int) $rr->user_id][] = [
                    'id' => (int) $rr->id,
                    'name' => $rr->name,
                ];
            }
        }

        $candPersonIds = $rows->pluck('person_id')->map(fn ($id) => (int) $id)->all();
        $studentMap = self::fetchStudentSummariesByPersonIds($candPersonIds);

        return $rows->map(function ($row) use ($rolesMap, $studentMap) {
            $uid = $row->user_id ? (int) $row->user_id : null;
            $pid = (int) $row->person_id;
            $stuSummary = $studentMap[$pid] ?? null;
            return [
                'person_id' => $pid,
                'user_id' => $uid,
                'names' => $row->names,
                'document_type' => $row->document_type,
                'document_number' => $row->document_number,
                'phone' => $row->phone,
                'email' => $row->user_email ?: $row->person_email,
                'is_staff' => (bool) $row->is_staff,
                'is_active' => $uid ? (bool) $row->is_active : null,
                'roles' => $uid ? ($rolesMap[$uid] ?? []) : [],
                'student' => $stuSummary['current'] ?? null,
                'student_records' => $stuSummary['records'] ?? [],
            ];
        })->values();
    }

    public static function create(Request $request)
    {
        RolHelper::validateSecretaryOrAdminAccess();

        UserHelper::validateCreateRequest($request);

        $rolIds = array_values(array_unique(array_map('intval', $request->input('rol_ids', []))));

        $person = Person::create([
            'document_type' => $request->document_type,
            'document_number' => $request->document_number,
            'names' => $request->names,
            'phone' => $request->phone,
            'email' => $request->email,
        ]);

        $user = User::create([
            'person_id' => $person->id,
            'rol_id' => $rolIds[0],
            'email' => $request->email,
            'password' => Hash::make($request->document_number),
            'is_active' => true,
        ]);

        $user->roles()->attach($rolIds);

        self::ensureStaffRecords((int) $person->id, $rolIds);
        if (in_array(RolTenant::STUDENT, $rolIds, true)) {
            self::syncStudentRecord((int) $person->id, $request);
        }

        return 'Usuario creado correctamente';
    }

    public static function assignRole(Request $request)
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $personId = (int) $request->input('person_id');
        $person = Person::findOrFail($personId);
        $existingUser = User::withTrashed()->where('person_id', $person->id)->first();

        $rolIds = array_values(array_unique(array_map('intval', $request->input('rol_ids', []))));
        $hasStudentRole = in_array(RolTenant::STUDENT, $rolIds, true);
        $targetPeriodId = self::resolveTargetPeriodId(
            $request->filled('period_id') ? (int) $request->input('period_id') : null
        );
        $hasStudentInPeriod = ($hasStudentRole && $targetPeriodId)
            ? Student::where('person_id', $person->id)
                ->where('period_id', $targetPeriodId)
                ->whereNull('deleted_at')
                ->exists()
            : false;
        $needsStudentAcademic = $hasStudentRole
            && (!$hasStudentInPeriod || $request->filled('study_program_id') || $request->filled('cycle_id'));

        UserHelper::validateAssignRoleRequest($request, !$existingUser, $needsStudentAcademic);

        if ($existingUser) {
            if ($existingUser->trashed()) {
                $existingUser->restore();
            }

            $existingUser->roles()->syncWithoutDetaching($rolIds);

            $updates = [];
            if (!$existingUser->is_active) {
                $updates['is_active'] = true;
            }
            if (!$existingUser->rol_id) {
                $updates['rol_id'] = $rolIds[0];
            }
            if (!empty($updates)) {
                $existingUser->update($updates);
            }

            self::ensureStaffRecords((int) $person->id, $rolIds);
            if ($hasStudentRole && ($request->filled('study_program_id') || $request->filled('cycle_id'))) {
                self::syncStudentRecord((int) $person->id, $request);
            }

            return 'Rol asignado correctamente al usuario existente';
        }

        $email = trim((string) $request->input('email'));
        $phone = $request->filled('phone')
            ? trim((string) $request->input('phone'))
            : ($person->phone ?: '000000000');

        $personUpdates = [];
        if (empty($person->email)) {
            $personUpdates['email'] = $email;
        }
        if (empty($person->phone)) {
            $personUpdates['phone'] = $phone;
        }
        if (!empty($personUpdates)) {
            $person->update($personUpdates);
        }

        $user = User::create([
            'person_id' => $person->id,
            'rol_id' => $rolIds[0],
            'email' => $email,
            'password' => Hash::make($person->document_number),
            'is_active' => true,
        ]);

        $user->roles()->attach($rolIds);

        self::ensureStaffRecords((int) $person->id, $rolIds);
        if ($hasStudentRole && ($request->filled('study_program_id') || $request->filled('cycle_id'))) {
            self::syncStudentRecord((int) $person->id, $request);
        }

        return 'Usuario habilitado y rol asignado correctamente';
    }

    private static function resolveTargetPeriodId(?int $periodId): ?int
    {
        if ($periodId) {
            return Period::where('id', $periodId)->value('id');
        }

        return Period::where('status', 'SIN TERMINO')->orderByDesc('id')->value('id')
            ?? Period::orderByDesc('id')->value('id');
    }

    private static function fetchStudentSummariesByPersonIds(array $personIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $personIds), fn ($id) => $id > 0)));
        if (empty($ids)) {
            return [];
        }

        $rows = DB::table('student')
            ->select([
                'student.id',
                'student.person_id',
                'student.period_id',
                'period.name as period_name',
                'period.status as period_status',
                'student.study_program_id',
                'study_program.name as study_program_name',
                'student.cycle_id',
                'cycle.name as cycle_name',
                'student.status as student_status',
            ])
            ->join('period', 'student.period_id', '=', 'period.id')
            ->join('study_program', 'student.study_program_id', '=', 'study_program.id')
            ->join('cycle', 'student.cycle_id', '=', 'cycle.id')
            ->whereIn('student.person_id', $ids)
            ->whereNull('student.deleted_at')
            ->orderByRaw("CASE WHEN period.status = 'SIN TERMINO' THEN 0 ELSE 1 END ASC")
            ->orderBy('period.name', 'desc')
            ->orderBy('student.id', 'desc')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row->person_id;
            $entry = [
                'id' => (int) $row->id,
                'period_id' => (int) $row->period_id,
                'period_name' => (string) $row->period_name,
                'study_program_id' => (int) $row->study_program_id,
                'study_program_name' => (string) $row->study_program_name,
                'cycle_id' => (int) $row->cycle_id,
                'cycle_name' => (string) $row->cycle_name,
                'student_status' => (string) $row->student_status,
            ];
            if (!isset($map[$pid])) {
                $map[$pid] = [
                    'current' => $entry,
                    'records' => [],
                ];
            }
            $map[$pid]['records'][] = $entry;
        }

        return $map;
    }

    private static function syncStudentRecord(int $personId, Request $request): void
    {
        $periodId = self::resolveTargetPeriodId(
            $request->filled('period_id') ? (int) $request->input('period_id') : null
        );
        if (!$periodId) {
            throw new Exception('No hay un periodo académico disponible para registrar al estudiante.');
        }

        $studyProgramId = (int) $request->input('study_program_id');
        $cycleId = (int) $request->input('cycle_id');
        $status = trim((string) ($request->input('student_status') ?: 'ACTIVO'));

        $existing = Student::where('person_id', $personId)
            ->where('period_id', $periodId)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first();

        if ($existing) {
            $updates = [
                'study_program_id' => $studyProgramId,
                'cycle_id' => $cycleId,
                'status' => $status,
            ];
            if (empty($existing->registration_date)) {
                $updates['registration_date'] = Carbon::now();
            }
            $existing->update($updates);
            if ($status === 'ACTIVO') {
                self::syncStudentClassrooms($personId, $periodId, $studyProgramId, $cycleId, $request);
            }
            return;
        }

        Student::create([
            'period_id' => $periodId,
            'person_id' => $personId,
            'study_program_id' => $studyProgramId,
            'cycle_id' => $cycleId,
            'status' => $status,
            'registration_date' => Carbon::now(),
        ]);

        if ($status === 'ACTIVO') {
            self::syncStudentClassrooms($personId, $periodId, $studyProgramId, $cycleId, $request);
        }
    }

    /**
     * Sincroniza al estudiante en las aulas activas del periodo abierto cuando el turno/sección
     * es explícito o inequívoco, evitando que quede matriculado sin figurar en cursos ni listas.
     */
    private static function syncStudentClassrooms(int $personId, int $periodId, int $studyProgramId, int $cycleId, Request $request): void
    {
        $period = Period::find($periodId);
        if (!$period || $period->status !== 'SIN TERMINO') {
            return;
        }

        $classrooms = Classroom::query()
            ->join('course', 'classroom.course_id', '=', 'course.id')
            ->where('classroom.period_id', $periodId)
            ->where('course.study_program_id', $studyProgramId)
            ->where('course.cycle_id', $cycleId)
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->get([
                'classroom.id',
                'classroom.shift_id',
                'classroom.section_id',
            ]);

        if ($classrooms->isEmpty()) {
            return;
        }

        $targetClassrooms = collect();

        if ($request->filled('shift_id')) {
            $shiftId = (int) $request->input('shift_id');
            $filtered = $classrooms->where('shift_id', $shiftId);
            if ($request->filled('section_id')) {
                $sectionId = (int) $request->input('section_id');
                $filtered = $filtered->where('section_id', $sectionId);
            }
            $sections = $filtered->pluck('section_id')->unique()->values();
            if ($sections->count() === 1) {
                $targetClassrooms = $filtered;
            }
        } else {
            $classroomIds = $classrooms->pluck('id')->all();
            $enrolledClassroomIds = Participant::where('person_id', $personId)
                ->whereIn('classroom_id', $classroomIds)
                ->whereNull('deleted_at')
                ->pluck('classroom_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (!empty($enrolledClassroomIds)) {
                $enrolledGroups = $classrooms
                    ->whereIn('id', $enrolledClassroomIds)
                    ->map(fn ($c) => $c->shift_id . '-' . $c->section_id)
                    ->unique()
                    ->values();

                if ($enrolledGroups->count() === 1) {
                    $sample = $classrooms->whereIn('id', $enrolledClassroomIds)->first();
                    $targetClassrooms = $classrooms
                        ->where('shift_id', $sample->shift_id)
                        ->where('section_id', $sample->section_id);
                }
            } else {
                $groups = $classrooms
                    ->map(fn ($c) => $c->shift_id . '-' . $c->section_id)
                    ->unique()
                    ->values();

                if ($groups->count() === 1) {
                    $targetClassrooms = $classrooms;
                }
            }
        }

        foreach ($targetClassrooms as $classroom) {
            $existing = DB::table('participant')
                ->where('person_id', $personId)
                ->where('classroom_id', $classroom->id)
                ->first();

            if (is_null($existing)) {
                Participant::create([
                    'person_id'    => $personId,
                    'classroom_id' => $classroom->id,
                    'score'        => 0.00,
                ]);
            } elseif (!is_null($existing->deleted_at)) {
                DB::table('participant')
                    ->where('id', $existing->id)
                    ->update(['deleted_at' => null, 'updated_at' => Carbon::now()]);
            }
        }
    }

    private static function ensureStaffRecords(int $personId, array $rolIds): void
    {
        $types = [];
        if (in_array(RolTenant::SECRETARY, $rolIds, true)) {
            $types[] = 'SECRETARIO ACADÉMICO';
        }
        if (in_array(RolTenant::TEACHER, $rolIds, true)) {
            $types[] = 'DOCENTE';
        }
        if (empty($types)) {
            return;
        }

        $period = Period::where('status', 'SIN TERMINO')->orderByDesc('id')->first()
            ?? Period::orderByDesc('id')->first();
        if (!$period) {
            return;
        }

        $today = Carbon::now()->toDateString();
        foreach ($types as $type) {
            $exists = Staff::where('period_id', $period->id)
                ->where('person_id', $personId)
                ->where('type', $type)
                ->whereNull('deleted_at')
                ->exists();
            if (!$exists) {
                Staff::create([
                    'period_id'         => $period->id,
                    'person_id'         => $personId,
                    'type'              => $type,
                    'registration_date' => $today,
                    'working_condition' => 'CONTRATADO',
                ]);
            }
        }
    }

    public static function update(int $id, Request $request)
    {
        $user = UserHelper::validateAccess($id);

        $roles = $user->roles();

        $is_manageable = $roles
            ->whereIn('rol.id', [RolTenant::ADMINISTRADOR, RolTenant::QUALITY_HEAD])
            ->exists();

        UserHelper::validateUpdateRequest($request, $user, $is_manageable);

        $columns = $is_manageable ? [
            'document_type' => $request->document_type,
            'document_number' => $request->document_number,
            'names' => $request->names,
            'phone' => $request->phone,
            'email' => $request->email,
        ] : [
            'phone' => $request->phone,
            'email' => $request->email,
        ];

        $user->person->update($columns);

        $session = SessionManager::get();
        $actor = User::find($session->id);
        $canManageAdminFields = $actor && in_array((int) $actor->rol_id, [RolTenant::ADMINISTRADOR, RolTenant::SECRETARY], true);

        $userUpdates = [
            'email' => $request->email,
        ];

        $rolesChanged = $request->has('rol_ids');
        $newRolIds = null;
        if ($rolesChanged) {
            if (!$canManageAdminFields) {
                throw new Exception('No tienes permisos para modificar roles de usuario.');
            }
            UserHelper::validateUpdateRolesRequest($request);
            $newRolIds = array_values(array_unique(array_map('intval', $request->input('rol_ids', []))));
            if ((int) $actor->id === (int) $user->id && !in_array((int) $actor->rol_id, $newRolIds, true)) {
                throw new Exception('No puedes quitarte tu propio rol activo.');
            }
            $user->roles()->sync($newRolIds);
            if (!$user->rol_id || !in_array((int) $user->rol_id, $newRolIds, true)) {
                $userUpdates['rol_id'] = $newRolIds[0];
            }
            self::ensureStaffRecords((int) $user->person_id, $newRolIds);
        }

        $user->update($userUpdates);

        $hasStudentRoleAfter = $newRolIds !== null
            ? in_array(RolTenant::STUDENT, $newRolIds, true)
            : $user->hasRole(RolTenant::STUDENT);

        $hasAcademicPayload = $request->hasAny(['study_program_id', 'cycle_id', 'period_id', 'student_status']);

        if ($hasAcademicPayload) {
            if (!$canManageAdminFields) {
                throw new Exception('No tienes permisos para asignar carrera o semestre.');
            }
            if ($hasStudentRoleAfter) {
                UserHelper::validateStudentAcademicRequest($request, true);
                self::syncStudentRecord((int) $user->person_id, $request);
            } elseif (!$rolesChanged) {
                throw new Exception('Solo se puede asignar carrera y semestre a usuarios con rol estudiante.');
            }
        } elseif ($rolesChanged && $hasStudentRoleAfter) {
            $targetPeriodId = self::resolveTargetPeriodId(null);
            $hasStudentRow = $targetPeriodId
                ? Student::where('person_id', $user->person_id)
                    ->where('period_id', $targetPeriodId)
                    ->whereNull('deleted_at')
                    ->exists()
                : Student::where('person_id', $user->person_id)
                    ->whereNull('deleted_at')
                    ->exists();
            if (!$hasStudentRow) {
                UserHelper::validateStudentAcademicRequest($request, true);
            }
        }

        return 'Usuario actualizado correctamente';
    }

    public static function changePassword(int $id, Request $request)
    {
        $user = UserHelper::validateAccess($id);

        UserHelper::validateChangePasswordRequest($request);

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return 'Contraseña actualizada correctamente';
    }

    public static function changePhoto(int $id, Request $request)
    {
        $user = UserHelper::validateAccess($id);

        UserHelper::validateChangePhotoRequest($request);

        if ($user->avatar) {
            $user->avatar = 'public/' . $user->avatar;

            if (Storage::exists($user->avatar)) {
                Storage::delete($user->avatar);
            }
        }

        $file = $request->file('file');
        $path = $file->store('public/user');
        $path = str_replace('public/', '', $path);

        $user->update([
            'avatar' => $path,
        ]);

        return $path;
    }

    public static function deletePhoto(int $id)
    {
        $user = UserHelper::validateAccess($id);

        if ($user->avatar) {
            $user->avatar = 'public/' . $user->avatar;

            if (Storage::exists($user->avatar)) {
                Storage::delete($user->avatar);
            }
        }

        $user->update([
            'avatar' => null,
        ]);

        return "Foto eliminada correctamente";
    }

    public static function resetPassword(int $id)
    {
        $user = UserHelper::validateAccess($id);

        $user->update([
            'password' => Hash::make($user->person->document_number),
        ]);

        return 'Contraseña restablecida correctamente';
    }

    public static function disable(int $id)
    {
        $user = UserHelper::validateDisableOrDeleteAccess($id);

        $user->update([
            'is_active' => !$user->is_active,
        ]);

        return "Usuario " . ($user->is_active ? "habilitado" : "deshabilitado") . " correctamente";
    }

    public static function delete(int $id, ?Request $request = null)
    {
        $user = UserHelper::validateDisableOrDeleteAccess($id);

        $manageableRoles = [RolTenant::ADMINISTRADOR, RolTenant::QUALITY_HEAD];
        $roles = $user->roles();

        $hasManageable = (clone $roles)
            ->whereIn('rol.id', $manageableRoles)
            ->exists();

        if (!$hasManageable) {
            throw new Exception('Solo se pueden eliminar usuarios administradores o del área de calidad');
        }

        $targetRolId = $request && $request->filled('rol_id') ? (int) $request->input('rol_id') : null;
        $count = (clone $roles)->count();

        if ($targetRolId && in_array($targetRolId, $manageableRoles, true) && $user->hasRole($targetRolId)) {
            if ($count > 1) {
                $user->roles()->detach($targetRolId);
                if ((int) $user->rol_id === $targetRolId) {
                    $fallbackRolId = $user->roles()->orderBy('rol.id', 'asc')->value('rol.id');
                    $user->update(['rol_id' => $fallbackRolId]);
                }
                return "Rol removido del usuario correctamente";
            }

            $user->roles()->detach();
            $user->delete();
            return "Usuario eliminado correctamente";
        }

        if ($count > 1) {
            $nonManageableCount = (clone $roles)->whereNotIn('rol.id', $manageableRoles)->count();
            if ($nonManageableCount > 0) {
                $user->roles()->detach($manageableRoles);
                if (in_array((int) $user->rol_id, $manageableRoles, true)) {
                    $fallbackRolId = $user->roles()->orderBy('rol.id', 'asc')->value('rol.id');
                    $user->update(['rol_id' => $fallbackRolId]);
                }
                return "Rol removido del usuario correctamente";
            }
        }

        $user->roles()->detach();
        $user->delete();

        return "Usuario eliminado correctamente";
    }
}
