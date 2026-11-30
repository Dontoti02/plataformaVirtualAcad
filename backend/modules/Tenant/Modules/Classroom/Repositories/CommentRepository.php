<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Exception;
use Illuminate\Http\Request;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Helpers\ClassroomHelper;
use Modules\Tenant\Modules\Classroom\Helpers\CommentHelper;
use Modules\Tenant\Modules\Classroom\Models\Comment;
use Modules\Tenant\Modules\Classroom\Models\Content;
use Modules\Tenant\Modules\Classroom\Models\Publication;
use Modules\Tenant\Modules\Classroom\Models\Teacher;
use Modules\Tenant\Modules\File\Repositories\FileRepository;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\User\Models\User;
use Modules\Tenant\Services\FileTenantService;

class CommentRepository
{
    public static function listByModel($model, ?array $teacherPersonIds = null)
    {
        if ($teacherPersonIds === null && $model instanceof Publication) {
            $teacherPersonIds = Teacher::where('classroom_id', $model->classroom_id)
                ->pluck('person_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }
        $teacherSet = array_flip($teacherPersonIds ?? []);

        $comments = $model->comments()
            ->select([
                'comment.id',
                'comment.person_id',
                'user.id as user_id',
                'person.names as person',
                'user.avatar as photo',
                'comment.created_at as date',
                'comment.value',
            ])
            ->join('person', 'comment.person_id', 'person.id')
            ->join('user', function ($join) {
                $join->on('person.id', '=', 'user.person_id')
                    ->whereNull('user.deleted_at');
            })
            ->with(['files' => function ($query) {
                $query->select('id', 'fileable_id', 'fileable_type', 'name as uuid', 'url', 'metadata');
            }])
            ->orderBy('comment.created_at', 'desc')
            ->get();

        return $comments->map(function ($comment) use ($teacherSet) {
            $files = $comment->files->map(function ($file) {
                return [
                    'id' => $file->id,
                    'uuid' => $file->uuid,
                    'url' => $file->url,
                    'metadata' => is_string($file->metadata) ? json_decode($file->metadata) : $file->metadata,
                ];
            })->values()->all();

            return [
                'id' => $comment->id,
                'person_id' => (int) $comment->person_id,
                'user_id' => (int) $comment->user_id,
                'person' => $comment->person,
                'photo' => $comment->photo,
                'date' => $comment->date,
                'value' => $comment->value,
                'is_teacher' => isset($teacherSet[(int) $comment->person_id]),
                'files' => $files,
            ];
        })->values();
    }

    public static function get(int $id)
    {
        $comment = Comment::select([
            'comment.id',
            'comment.person_id',
            'comment.commentable_type',
            'comment.commentable_id',
            'user.id as user_id',
            'person.names as person',
            'user.avatar as photo',
            'comment.created_at as date',
            'comment.value',
        ])
            ->join('person', 'comment.person_id', '=', 'person.id')
            ->join('user', function ($join) {
                $join->on('person.id', '=', 'user.person_id')
                    ->whereNull('user.deleted_at');
            })
            ->where('comment.id', $id)
            ->first();

        if (!$comment) {
            return null;
        }

        $isTeacher = false;
        if ($comment->commentable_type === Publication::class) {
            $pub = Publication::find($comment->commentable_id);
            if ($pub) {
                $isTeacher = Teacher::where('classroom_id', $pub->classroom_id)
                    ->where('person_id', $comment->person_id)
                    ->exists();
            }
        }

        return [
            'id' => $comment->id,
            'person_id' => (int) $comment->person_id,
            'user_id' => (int) $comment->user_id,
            'person' => $comment->person,
            'photo' => $comment->photo,
            'date' => $comment->date,
            'value' => $comment->value,
            'is_teacher' => $isTeacher,
            'files' => FileRepository::listByModel($comment),
        ];
    }

    public static function create(Request $request)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);

        CommentHelper::validateRequest($request);

        $models = [
            "content" => Content::class,
            "publication" => Publication::class,
        ];

        $morph = $models[$request->model]::find($request->model_id);
        if (!$morph) {
            throw new Exception('Elemento no encontrado');
        }

        $classroom_id = (int) ($morph->contentGroup?->classroom_id ?? $morph->classroom_id);
        ClassroomHelper::validateAccess($user->person_id, $classroom_id);
        PeriodHelper::validateByClassroom($classroom_id);

        if ($morph instanceof Publication && !PublicationRepository::isClassroomManager($user, $classroom_id)) {
            $config = PublicationRepository::getConfigData($classroom_id);
            if ($config['student_response_mode'] === 'read_only') {
                throw new Exception('El foro se encuentra en modo solo lectura; no se permiten nuevas respuestas.');
            }
        }

        $comment = $morph->comments()->create([
            'person_id' => $user->person_id,
            'value' => $request->comment,
        ]);

        return self::get($comment->id);
    }

    public static function update(int $id, Request $request)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $comment = Comment::byKey('id', $id);

        CommentHelper::validateRequest($request, $id);

        if ((int) $comment->person_id !== (int) $user->person_id) {
            throw new Exception('No tiene permisos para editar este comentario');
        }

        $morph = $comment->commentable;
        $classroom_id = (int) ($morph->contentGroup?->classroom_id ?? $morph->classroom_id);
        PeriodHelper::validateByClassroom($classroom_id);

        $comment->update([
            'value' => $request->comment,
        ]);

        return self::get($comment->id);
    }

    public static function delete(int $id)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $comment = Comment::byKey('id', $id);

        $morph = $comment->commentable;
        $classroom_id = (int) ($morph->contentGroup?->classroom_id ?? $morph->classroom_id);

        $isOwner = (int) $comment->person_id === (int) $user->person_id;
        $isForumManager = ($morph instanceof Publication)
            && PublicationRepository::isClassroomManager($user, $classroom_id);

        if (!$isOwner && !$isForumManager) {
            throw new Exception('No tiene permisos para eliminar este comentario');
        }

        PeriodHelper::validateByClassroom($classroom_id);

        $files = $comment->files;
        if ($files->isNotEmpty()) {
            FileTenantService::delete($files->all());
        }

        $comment->delete();

        return 'Comentario eliminado correctamente';
    }
}
