<?php

namespace Modules\Tenant\Modules\Classroom\Helpers;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Models\Comment;
use Modules\Tenant\Modules\Classroom\Models\Publication;
use Modules\Tenant\Modules\Classroom\Repositories\PublicationRepository;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\User\Models\User;

class CommentHelper
{
    public static function validateRequest($request, $exceptId = 0)
    {
        $required = $exceptId ? "nullable" : "required";

        $validator = Validator::make($request->all(), [
            "model"     => "$required|string|in:content,publication",
            "model_id"  => "$required|numeric|exists:$request->model,id",
            "comment"   => "required|string",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    /**
     * Valida la carga de archivos adjuntos a un comentario del foro según permisos y configuración.
     */
    public static function validateUploadFile(Request $request)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $comment = Comment::find($request->model_id);

        if (!$comment) {
            throw new Exception('Comentario no encontrado');
        }

        if ((int) $comment->person_id !== (int) $user->person_id) {
            throw new Exception('El comentario no te pertenece');
        }

        $morph = $comment->commentable;
        $classroom_id = (int) ($morph->contentGroup?->classroom_id ?? $morph->classroom_id);

        ClassroomHelper::validateAccess($user->person_id, $classroom_id);
        PeriodHelper::validateByClassroom($classroom_id);

        if ($morph instanceof Publication && !PublicationRepository::isClassroomManager($user, $classroom_id)) {
            $config = PublicationRepository::getConfigData($classroom_id);
            if ($config['student_response_mode'] === 'read_only') {
                throw new Exception('El foro está en modo solo lectura; no puedes adjuntar archivos.');
            }
            if (!$config['allow_student_files']) {
                throw new Exception('El docente no permite adjuntar archivos en los comentarios del foro.');
            }
        }

        return (object) [
            'polymorphic' => $comment,
            'classroom_id' => $classroom_id,
        ];
    }

    /**
     * Valida la eliminación de archivos adjuntos a un comentario (autor o gestor del curso).
     */
    public static function validateDelete(string $model, Model $polymorphic): void
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $comment = $model === 'file' ? $polymorphic->fileable : $polymorphic->linkable;

        if (!$comment) {
            throw new Exception('Comentario no encontrado');
        }

        $morph = $comment->commentable;
        $classroom_id = (int) ($morph->contentGroup?->classroom_id ?? $morph->classroom_id);

        $isOwner = (int) $comment->person_id === (int) $user->person_id;
        $isForumManager = ($morph instanceof Publication)
            && PublicationRepository::isClassroomManager($user, $classroom_id);

        if (!$isOwner && !$isForumManager) {
            throw new Exception('El comentario no te pertenece');
        }

        PeriodHelper::validateByClassroom($classroom_id);
    }
}
