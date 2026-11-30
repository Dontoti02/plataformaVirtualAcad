<?php

namespace Modules\Tenant\Modules\User\Helpers;

use Exception;
use Illuminate\Http\Request;
use Modules\Shared\Helpers\SessionManager;
use Illuminate\Support\Facades\Validator;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Models\User;

class UserHelper
{
    public static function studentStatuses(): array
    {
        return [
            'ACTIVO',
            'INACTIVO POR TRASLADO',
            'INACTIVO POR RETIRO',
        ];
    }

    public static function creatableRoleIds(): array
    {
        return [
            RolTenant::SECRETARY,
            RolTenant::TEACHER,
            RolTenant::STUDENT,
            RolTenant::ADMINISTRADOR,
            RolTenant::TRAINING_ADMINISTRADOR,
            RolTenant::TRAINING_TEACHER,
            RolTenant::TRAINING_STUDENT,
            RolTenant::COMPANY,
            RolTenant::QUALITY_HEAD,
        ];
    }

    public static function validateListRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "page"              => "required|integer|gt:0",
            "size"              => "required|integer|gt:0",
            "rol_ids"           => "required|array",
            "rol_ids.*"         => "required|numeric|exists:rol,id",
            "search"            => "nullable|string",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateAccess(int $id)
    {
        $session = SessionManager::get();
        $user_login = User::find($session->id);

        $is_secretary = $user_login->rol_id === RolTenant::SECRETARY;
        $is_admin = $user_login->rol_id === RolTenant::ADMINISTRADOR;

        $user = User::byKey('id', $id);

        if (!$is_secretary && !$is_admin && $user_login->id !== $user->id) {
            throw new Exception("No tienes permisos para realizar esta acción");
        }

        return $user;
    }

    public static function validateCreateRequest(Request $request)
    {
        $roles = implode(',', self::creatableRoleIds());
        $docRule = $request->input('document_type') === 'D.N.I.'
            ? 'required|string|size:8|unique:person,document_number'
            : 'required|string|min:6|max:20|unique:person,document_number';

        $validator = Validator::make($request->all(), [
            "document_type"     => "required|string|exists:person,document_type",
            "document_number"   => $docRule,
            "names"             => "required|string",
            "phone"             => "required|string|size:9",
            "email"             => "required|email|unique:user,email",
            "rol_ids"           => "required|array|min:1",
            "rol_ids.*"         => "required|numeric|exists:rol,id|in:" . $roles,
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $rolIds = array_values(array_unique(array_map('intval', $request->input('rol_ids', []))));
        if (in_array(RolTenant::STUDENT, $rolIds, true)) {
            self::validateStudentAcademicRequest($request, true);
        }
    }

    public static function validateAssignRoleRequest(Request $request, bool $needsEmail, bool $needsStudentAcademic = false)
    {
        $roles = implode(',', self::creatableRoleIds());

        $validator = Validator::make($request->all(), [
            "person_id" => "required|integer|exists:person,id",
            "rol_ids"   => "required|array|min:1",
            "rol_ids.*" => "required|numeric|exists:rol,id|in:" . $roles,
            "email"     => $needsEmail ? "required|email|unique:user,email" : "nullable|email",
            "phone"     => "nullable|string|size:9",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        if ($needsStudentAcademic || $request->filled('study_program_id') || $request->filled('cycle_id')) {
            self::validateStudentAcademicRequest($request, $needsStudentAcademic);
        }
    }

    public static function validateStudentAcademicRequest(Request $request, bool $required = true): void
    {
        $rule = $required ? 'required' : 'nullable';
        $statuses = implode(',', self::studentStatuses());

        $validator = Validator::make(
            $request->all(),
            [
                'period_id'        => 'nullable|integer|exists:period,id',
                'study_program_id' => "$rule|integer|exists:study_program,id",
                'cycle_id'         => "$rule|integer|exists:cycle,id",
                'student_status'   => "nullable|string|in:$statuses",
            ],
            [],
            [
                'period_id'        => 'periodo académico',
                'study_program_id' => 'carrera / programa de estudios',
                'cycle_id'         => 'semestre / ciclo',
                'student_status'   => 'estado de matrícula',
            ]
        );

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateUpdateRolesRequest(Request $request): void
    {
        $roles = implode(',', self::creatableRoleIds());

        $validator = Validator::make(
            $request->all(),
            [
                'rol_ids'   => 'required|array|min:1',
                'rol_ids.*' => 'required|numeric|exists:rol,id|in:' . $roles,
            ],
            [
                'rol_ids.required' => 'Debe asignar al menos un rol al usuario.',
                'rol_ids.min'      => 'Debe asignar al menos un rol al usuario.',
            ],
            [
                'rol_ids' => 'roles',
            ]
        );

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateUpdateRequest(Request $request, User $user, $is_manageable)
    {
        $exceptIdPerson = $user->person_id;
        $exceptIdUser = $user->id;
        $required = $is_manageable ? 'required' : 'nullable';
        $docLength = $request->input('document_type') === 'D.N.I.' ? 'size:8' : 'min:6|max:20';

        $validator = Validator::make($request->all(), [
            "document_type"     => "$required|string|exists:person,document_type",
            "document_number"   => "$required|string|$docLength|unique:person,document_number,$exceptIdPerson",
            "names"             => "$required|string",
            "phone"             => "required|string|size:9",
            "email"             => "required|email|unique:user,email,$exceptIdUser",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateChangePasswordRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "password" => "required|string|min:8",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateChangePhotoRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:jpg,jpeg,png,gif',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateDisableOrDeleteAccess(int $id)
    {
        $session = SessionManager::get();

        $user_login = User::find($session->id);

        $user = User::byKey('id', $id);

        if (!in_array($user_login->rol_id, [RolTenant::SECRETARY, RolTenant::ADMINISTRADOR])) {
            throw new Exception("No tienes permisos para realizar esta acción");
        }

        if ($user_login->id == $user->id) {
            throw new Exception("No puedes desactivar o eliminar tu propio usuario");
        }

        return $user;
    }
}
