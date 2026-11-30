<?php

namespace Modules\Tenant\Modules\Classroom\Helpers;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Models\Publication;
use Modules\Tenant\Modules\Classroom\Repositories\PublicationRepository;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\User\Models\User;

class PublicationHelper
{
    public static function validateListRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "page"          => "required|integer|gt:0",
            "size"          => "required|integer|gt:0",
            "classroom_id"  => "required|numeric|exists:classroom,id",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateRequest($request, $exceptId = 0)
    {
        $required = $exceptId ? "nullable" : "required";

        $validator = Validator::make($request->all(), [
            "classroom_id"      => "$required|numeric|exists:classroom,id",
            "value"             => "required|string",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    /**
     * Valida la petición de configuración del foro del curso.
     */
    public static function validateConfigRequest(Request $request): void
    {
        $validator = Validator::make($request->all(), [
            'student_response_mode' => 'required|string|in:open,comment_only,reply_first,read_only',
            'allow_student_files' => 'required|boolean',
            'enable_grading' => 'required|boolean',
            'max_score' => 'nullable|numeric|min:1|max:100',
            'indicator_grade_field_id' => 'nullable|integer|exists:indicator_grade_field,id',
            'instructions' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    /**
     * Valida la petición de guardado masivo/individual de notas de participación del foro.
     */
    public static function validateParticipationGradesRequest(Request $request): void
    {
        $validator = Validator::make($request->all(), [
            'grades' => 'required|array',
            'grades.*.person_id' => 'required|integer|exists:person,id',
            'grades.*.score' => 'nullable|numeric|min:0|max:100',
            'grades.*.feedback' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateUploadFile(Request $request)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $publication = Publication::find($request->model_id);

        if (!$publication) {
            throw new Exception("Publicación no encontrada");
        }

        if ((int) $publication->person_id !== (int) $user->person_id) {
            throw new Exception("La publicación no te pertenece");
        }

        $classroom_id = (int) $publication->classroom_id;

        PeriodHelper::validateByClassroom($classroom_id);

        if (!PublicationRepository::isClassroomManager($user, $classroom_id)) {
            $config = PublicationRepository::getConfigData($classroom_id);
            if ($config['student_response_mode'] !== 'open') {
                throw new Exception("Solo el docente puede crear publicaciones en el modo actual del foro");
            }
            if (!$config['allow_student_files']) {
                throw new Exception("El docente no permite adjuntar archivos en este foro");
            }
        }

        return (object) [
            'polymorphic' => $publication,
            'classroom_id' => $classroom_id,
        ];
    }

    public static function validateDelete(string $model, Model $polymorphic)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $publication = $model === 'file'
            ? $polymorphic->fileable
            : $polymorphic->linkable;

        if (!$publication) {
            throw new Exception("Publicación no encontrada");
        }

        $classroom_id = (int) $publication->classroom_id;
        $isOwner = (int) $publication->person_id === (int) $user->person_id;
        $isManager = PublicationRepository::isClassroomManager($user, $classroom_id);

        if (!$isOwner && !$isManager) {
            throw new Exception("La publicación no te pertenece");
        }

        PeriodHelper::validateByClassroom($classroom_id);
    }
}
