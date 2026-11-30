<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Helpers\ClassroomHelper;
use Modules\Tenant\Modules\Classroom\Helpers\PublicationHelper;
use Modules\Tenant\Modules\Classroom\Models\Classroom;
use Modules\Tenant\Modules\Classroom\Models\Comment;
use Modules\Tenant\Modules\Classroom\Models\Participant;
use Modules\Tenant\Modules\Classroom\Models\Publication;
use Modules\Tenant\Modules\Classroom\Models\Teacher;
use Modules\Tenant\Modules\File\Repositories\FileRepository;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Models\User;
use Modules\Tenant\Services\FileTenantService;

/**
 * Gestión de publicaciones, reglas de participación y calificación del foro de clase.
 */
class PublicationRepository
{
    private static bool $forumTablesEnsured = false;

    public static function ensureForumTables(): void
    {
        if (self::$forumTablesEnsured) {
            return;
        }

        if (!Schema::hasTable('classroom_forum_config')) {
            DB::statement(<<<'SQL'
                CREATE TABLE `classroom_forum_config` (
                    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                    `classroom_id` bigint unsigned NOT NULL,
                    `student_response_mode` varchar(32) NOT NULL DEFAULT 'open',
                    `allow_student_files` tinyint(1) NOT NULL DEFAULT 1,
                    `enable_grading` tinyint(1) NOT NULL DEFAULT 0,
                    `max_score` decimal(4,2) NOT NULL DEFAULT 20.00,
                    `indicator_grade_field_id` bigint unsigned NULL,
                    `instructions` text NULL,
                    `updated_by` bigint unsigned NULL,
                    `created_at` datetime NULL,
                    `updated_at` datetime NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_forum_config_classroom` (`classroom_id`),
                    CONSTRAINT `fk_forum_config_classroom` FOREIGN KEY (`classroom_id`) REFERENCES `classroom` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
        }

        if (!Schema::hasTable('forum_participation_grade')) {
            DB::statement(<<<'SQL'
                CREATE TABLE `forum_participation_grade` (
                    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                    `classroom_id` bigint unsigned NOT NULL,
                    `person_id` bigint unsigned NOT NULL,
                    `score` decimal(4,2) NULL,
                    `feedback` text NULL,
                    `graded_by` bigint unsigned NULL,
                    `graded_at` datetime NULL,
                    `created_at` datetime NULL,
                    `updated_at` datetime NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_forum_grade_classroom_person` (`classroom_id`, `person_id`),
                    CONSTRAINT `fk_forum_grade_classroom` FOREIGN KEY (`classroom_id`) REFERENCES `classroom` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_forum_grade_person` FOREIGN KEY (`person_id`) REFERENCES `person` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
        }

        self::$forumTablesEnsured = true;
    }

    /**
     * Determina si el usuario actual administra este foro (docente asignado, admin o secretario).
     */
    public static function isClassroomManager(User $user, int $classroomId): bool
    {
        if (in_array((int) $user->rol_id, [RolTenant::SECRETARY, RolTenant::ADMINISTRADOR], true)) {
            return true;
        }
        if ((int) $user->rol_id === RolTenant::STUDENT) {
            return false;
        }

        return Teacher::where('classroom_id', $classroomId)
            ->where('person_id', $user->person_id)
            ->exists();
    }

    /**
     * Obtiene la configuración normalizada del foro sin validar rol (uso interno / alumno / docente).
     */
    public static function getConfigData(int $classroomId): array
    {
        self::ensureForumTables();
        CapacityRepository::ensureGradeFieldTables();

        $row = DB::table('classroom_forum_config')
            ->where('classroom_id', $classroomId)
            ->first();

        $linkedField = null;
        if ($row && $row->indicator_grade_field_id) {
            $linkedField = DB::table('indicator_grade_field as igf')
                ->join('indicator as i', 'igf.indicator_id', '=', 'i.id')
                ->join('capacity as c', 'i.capacity_id', '=', 'c.id')
                ->where('igf.id', (int) $row->indicator_grade_field_id)
                ->where('c.classroom_id', $classroomId)
                ->whereNull('c.deleted_at')
                ->whereNull('i.deleted_at')
                ->first([
                    'igf.id',
                    'igf.label as field_label',
                    'i.name as indicator_name',
                ]);
        }

        return [
            'classroom_id' => $classroomId,
            'student_response_mode' => $row->student_response_mode ?? 'open',
            'allow_student_files' => $row ? (bool) $row->allow_student_files : true,
            'enable_grading' => $row ? (bool) $row->enable_grading : false,
            'max_score' => $row ? (float) $row->max_score : 20.0,
            'indicator_grade_field_id' => $linkedField ? (int) $linkedField->id : null,
            'linked_field_label' => $linkedField ? ($linkedField->indicator_name . ' → ' . $linkedField->field_label) : null,
            'instructions' => $row?->instructions,
        ];
    }

    /**
     * Campos de notas por indicador configurados para este curso (vinculación opcional).
     */
    public static function getIndicatorGradeFieldOptions(int $classroomId): array
    {
        CapacityRepository::ensureGradeFieldTables();

        return DB::table('indicator_grade_field as igf')
            ->join('indicator as i', 'igf.indicator_id', '=', 'i.id')
            ->join('capacity as c', 'i.capacity_id', '=', 'c.id')
            ->where('c.classroom_id', $classroomId)
            ->whereNull('c.deleted_at')
            ->whereNull('i.deleted_at')
            ->orderBy('c.order')
            ->orderBy('i.order')
            ->orderBy('igf.order')
            ->get([
                'igf.id',
                'igf.label as field_label',
                'i.name as indicator_name',
                'c.name as capacity_name',
            ])
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'title' => "{$r->capacity_name} · {$r->indicator_name} → {$r->field_label}",
                'field_label' => $r->field_label,
                'indicator_name' => $r->indicator_name,
                'capacity_name' => $r->capacity_name,
            ])
            ->values()
            ->all();
    }

    public static function getConfig(int $classroomId): array
    {
        Classroom::byKey('id', $classroomId);
        $user = User::find(SessionManager::get()->id);
        ClassroomHelper::validateASTSAccess($user->person_id, $user->rol_id, $classroomId);

        return [
            'config' => self::getConfigData($classroomId),
            'grade_field_options' => self::getIndicatorGradeFieldOptions($classroomId),
        ];
    }

    public static function saveConfig(int $classroomId, Request $request): array
    {
        Classroom::byKey('id', $classroomId);
        $user = User::find(SessionManager::get()->id);
        ClassroomHelper::validateASTAccess($user->person_id, $user->rol_id, $classroomId);
        PeriodHelper::validateByClassroom($classroomId);
        PublicationHelper::validateConfigRequest($request);
        self::ensureForumTables();
        CapacityRepository::ensureGradeFieldTables();

        $fieldId = $request->input('indicator_grade_field_id');
        $fieldId = $fieldId ? (int) $fieldId : null;

        if ($fieldId !== null) {
            $belongs = DB::table('indicator_grade_field as igf')
                ->join('indicator as i', 'igf.indicator_id', '=', 'i.id')
                ->join('capacity as c', 'i.capacity_id', '=', 'c.id')
                ->where('igf.id', $fieldId)
                ->where('c.classroom_id', $classroomId)
                ->whereNull('c.deleted_at')
                ->whereNull('i.deleted_at')
                ->exists();

            if (!$belongs) {
                throw new Exception('El campo de nota seleccionado no pertenece a este curso');
            }
        }

        $now = now();
        $maxScore = $request->input('max_score');
        $maxScore = ($maxScore === null || $maxScore === '') ? 20.0 : round((float) $maxScore, 2);
        $instructions = trim((string) ($request->input('instructions') ?? ''));

        DB::table('classroom_forum_config')->upsert(
            [[
                'classroom_id' => $classroomId,
                'student_response_mode' => $request->input('student_response_mode'),
                'allow_student_files' => $request->boolean('allow_student_files') ? 1 : 0,
                'enable_grading' => $request->boolean('enable_grading') ? 1 : 0,
                'max_score' => $maxScore,
                'indicator_grade_field_id' => $fieldId,
                'instructions' => $instructions !== '' ? $instructions : null,
                'updated_by' => $user->person_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['classroom_id'],
            [
                'student_response_mode',
                'allow_student_files',
                'enable_grading',
                'max_score',
                'indicator_grade_field_id',
                'instructions',
                'updated_by',
                'updated_at',
            ]
        );

        return [
            'config' => self::getConfigData($classroomId),
            'grade_field_options' => self::getIndicatorGradeFieldOptions($classroomId),
        ];
    }

    public static function list(Request $request)
    {
        PublicationHelper::validateListRequest($request);

        $classroomId = (int) $request->classroom_id;
        $user = User::find(SessionManager::get()->id);
        ClassroomHelper::validateASTSAccess($user->person_id, $user->rol_id, $classroomId);

        $config = self::getConfigData($classroomId);
        $isManager = self::isClassroomManager($user, $classroomId);
        $teacherPersonIds = Teacher::where('classroom_id', $classroomId)
            ->pluck('person_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $teacherSet = array_flip($teacherPersonIds);

        $gradesByPerson = [];
        if ($isManager && $config['enable_grading']) {
            $gradesByPerson = DB::table('forum_participation_grade')
                ->where('classroom_id', $classroomId)
                ->get(['person_id', 'score', 'feedback'])
                ->keyBy('person_id')
                ->map(fn ($g) => [
                    'score' => $g->score !== null ? (float) $g->score : null,
                    'feedback' => $g->feedback,
                ])
                ->all();
        }

        $publications = Publication::select([
            'publication.id',
            'publication.person_id',
            'user.id as user_id',
            'person.names as person',
            'user.avatar as photo',
            'publication.created_at as date',
            'publication.value',
        ])
            ->join('person', 'publication.person_id', 'person.id')
            ->join('user', function ($join) {
                $join->on('person.id', '=', 'user.person_id')
                    ->whereNull('user.deleted_at');
            })
            ->where('publication.classroom_id', $classroomId)
            ->orderBy('publication.created_at', 'desc')
            ->paginate($request->size, ['*'], 'page', $request->page);

        $aux = [];
        foreach ($publications->items() as $publication) {
            $pubPersonId = (int) $publication->person_id;
            $isPubTeacher = isset($teacherSet[$pubPersonId]);
            $comments = CommentRepository::listByModel($publication, $teacherPersonIds)->all();

            $studentHasReplied = true;
            $hiddenCommentsCount = 0;

            if (!$isManager && $config['student_response_mode'] === 'reply_first') {
                $myPersonId = (int) $user->person_id;
                $hasCommented = false;
                foreach ($comments as $comment) {
                    if ((int) $comment['person_id'] === $myPersonId) {
                        $hasCommented = true;
                        break;
                    }
                }
                if (!$hasCommented && $pubPersonId !== $myPersonId) {
                    $studentHasReplied = false;
                    $visibleComments = [];
                    foreach ($comments as $comment) {
                        if ($comment['is_teacher']) {
                            $visibleComments[] = $comment;
                        } else {
                            $hiddenCommentsCount++;
                        }
                    }
                    $comments = $visibleComments;
                }
            }

            if ($isManager && $config['enable_grading']) {
                foreach ($comments as &$comment) {
                    $comment['participation_grade'] = !$comment['is_teacher']
                        ? ($gradesByPerson[(int) $comment['person_id']] ?? null)
                        : null;
                }
                unset($comment);
            }

            $aux[] = [
                ...$publication->toArray(),
                'person_id' => $pubPersonId,
                'is_teacher' => $isPubTeacher,
                'participation_grade' => ($isManager && $config['enable_grading'] && !$isPubTeacher)
                    ? ($gradesByPerson[$pubPersonId] ?? null)
                    : null,
                'files' => FileRepository::listByModel($publication),
                'comments' => $comments,
                'student_has_replied' => $studentHasReplied,
                'hidden_comments_count' => $hiddenCommentsCount,
            ];
        }

        $myParticipation = null;
        if (!$isManager) {
            $myPersonId = (int) $user->person_id;
            $postsCount = (int) Publication::where('classroom_id', $classroomId)
                ->where('person_id', $myPersonId)
                ->count();
            $commentsCount = (int) DB::table('comment')
                ->join('publication', function ($join) use ($classroomId) {
                    $join->on('comment.commentable_id', '=', 'publication.id')
                        ->where('comment.commentable_type', Publication::class)
                        ->where('publication.classroom_id', $classroomId);
                })
                ->where('comment.person_id', $myPersonId)
                ->whereNull('comment.deleted_at')
                ->whereNull('publication.deleted_at')
                ->count();
            $myGradeRow = DB::table('forum_participation_grade')
                ->where('classroom_id', $classroomId)
                ->where('person_id', $myPersonId)
                ->first();

            $myParticipation = [
                'posts_count' => $postsCount,
                'comments_count' => $commentsCount,
                'total_count' => $postsCount + $commentsCount,
                'score' => ($myGradeRow && $myGradeRow->score !== null) ? (float) $myGradeRow->score : null,
                'feedback' => $myGradeRow?->feedback,
                'graded_at' => $myGradeRow?->graded_at,
            ];
        }

        return [
            'page' => $request->page,
            'size' => $request->size,
            'total' => $publications->total(),
            'publications' => $aux,
            'forum_config' => $config,
            'my_participation' => $myParticipation,
            'viewer' => [
                'can_manage' => $isManager,
                'person_id' => (int) $user->person_id,
                'user_id' => (int) $user->id,
            ],
        ];
    }

    public static function get(int $id)
    {
        $publication = Publication::select([
            'publication.id',
            'publication.classroom_id',
            'publication.person_id',
            'user.id as user_id',
            'person.names as person',
            'user.avatar as photo',
            'publication.created_at as date',
            'publication.value',
        ])
            ->join('person', 'publication.person_id', '=', 'person.id')
            ->join('user', function ($join) {
                $join->on('person.id', '=', 'user.person_id')
                    ->whereNull('user.deleted_at');
            })
            ->where('publication.id', $id)
            ->first();

        $isTeacher = Teacher::where('classroom_id', $publication->classroom_id)
            ->where('person_id', $publication->person_id)
            ->exists();

        return [
            ...$publication->toArray(),
            'person_id' => (int) $publication->person_id,
            'is_teacher' => $isTeacher,
            'files' => FileRepository::listByModel($publication),
            'comments' => CommentRepository::listByModel($publication)->all(),
            'student_has_replied' => true,
            'hidden_comments_count' => 0,
        ];
    }

    public static function create(Request $request)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);

        PublicationHelper::validateRequest($request);

        $classroomId = (int) $request->classroom_id;
        ClassroomHelper::validateAccess($user->person_id, $classroomId);
        PeriodHelper::validateByClassroom($classroomId);

        if (!self::isClassroomManager($user, $classroomId)) {
            $config = self::getConfigData($classroomId);
            if ($config['student_response_mode'] === 'read_only') {
                throw new Exception('El foro se encuentra en modo solo lectura; no puedes crear publicaciones.');
            }
            if ($config['student_response_mode'] !== 'open') {
                throw new Exception('Solo el docente puede crear nuevos temas en este foro; puedes participar respondiendo mediante comentarios.');
            }
        }

        $publication = Publication::create([
            'classroom_id' => $classroomId,
            'person_id' => $user->person_id,
            'value' => $request->value,
        ]);

        return self::get($publication->id);
    }

    public static function update(int $id, Request $request)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $publication = Publication::byKey('id', $id);

        PublicationHelper::validateRequest($request, $id);

        if ((int) $publication->person_id !== (int) $user->person_id) {
            throw new Exception("No tienes permisos para editar esta publicación");
        }

        PeriodHelper::validateByClassroom($publication->classroom_id);

        $publication->update([
            'value' => $request->value,
        ]);

        return self::get($publication->id);
    }

    public static function delete(int $id)
    {
        $session = SessionManager::get();
        $user = User::find($session->id);
        $publication = Publication::byKey('id', $id);

        $isOwner = (int) $publication->person_id === (int) $user->person_id;
        $isManager = self::isClassroomManager($user, (int) $publication->classroom_id);

        if (!$isOwner && !$isManager) {
            throw new Exception("No tienes permisos para eliminar esta publicación");
        }

        PeriodHelper::validateByClassroom($publication->classroom_id);

        $files = $publication->files;
        if ($files->isNotEmpty()) {
            FileTenantService::delete($files->all());
        }

        foreach ($publication->comments as $comment) {
            $commentFiles = $comment->files;
            if ($commentFiles->isNotEmpty()) {
                FileTenantService::delete($commentFiles->all());
            }
        }

        DB::beginTransaction();
        try {
            $publication->comments()->delete();
            $publication->delete();
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return 'Publicación eliminada correctamente';
    }

    /**
     * Resumen de participación y notas por estudiante matriculado en el curso.
     */
    public static function participation(int $classroomId): array
    {
        Classroom::byKey('id', $classroomId);
        $user = User::find(SessionManager::get()->id);
        ClassroomHelper::validateASTAccess($user->person_id, $user->rol_id, $classroomId);
        self::ensureForumTables();

        $config = self::getConfigData($classroomId);

        $participants = Participant::query()
            ->join('person', 'participant.person_id', '=', 'person.id')
            ->where('participant.classroom_id', $classroomId)
            ->whereNull('participant.deleted_at')
            ->whereNull('person.deleted_at')
            ->orderBy('person.names', 'asc')
            ->get([
                'person.id as person_id',
                'person.names',
                'person.document_number',
            ]);

        $posts = Publication::query()
            ->where('classroom_id', $classroomId)
            ->orderBy('created_at', 'desc')
            ->get(['id', 'person_id', 'value', 'created_at']);

        $comments = DB::table('comment')
            ->join('publication', function ($join) use ($classroomId) {
                $join->on('comment.commentable_id', '=', 'publication.id')
                    ->where('comment.commentable_type', Publication::class)
                    ->where('publication.classroom_id', $classroomId);
            })
            ->whereNull('comment.deleted_at')
            ->whereNull('publication.deleted_at')
            ->orderBy('comment.created_at', 'desc')
            ->get([
                'comment.id',
                'comment.person_id',
                'comment.value',
                'comment.created_at',
                'publication.id as publication_id',
            ]);

        $grades = DB::table('forum_participation_grade')
            ->where('classroom_id', $classroomId)
            ->get()
            ->keyBy('person_id');

        $postsByPerson = $posts->groupBy('person_id');
        $commentsByPerson = $comments->groupBy('person_id');

        $students = $participants->map(function ($p) use ($postsByPerson, $commentsByPerson, $grades) {
            $pid = (int) $p->person_id;
            $pList = $postsByPerson->get($pid, collect());
            $cList = $commentsByPerson->get($pid, collect());
            $grade = $grades->get($pid);

            $interventions = [];
            foreach ($pList as $row) {
                $interventions[] = [
                    'kind' => 'Publicación',
                    'date' => $row->created_at,
                    'excerpt' => self::toExcerpt((string) $row->value),
                ];
            }
            foreach ($cList as $row) {
                $interventions[] = [
                    'kind' => 'Comentario',
                    'date' => $row->created_at,
                    'excerpt' => self::toExcerpt((string) $row->value),
                ];
            }
            usort($interventions, fn ($a, $b) => strcmp((string) $b['date'], (string) $a['date']));

            return [
                'person_id' => $pid,
                'names' => $p->names,
                'document_number' => $p->document_number,
                'posts_count' => $pList->count(),
                'comments_count' => $cList->count(),
                'total_participations' => $pList->count() + $cList->count(),
                'score' => ($grade && $grade->score !== null) ? (float) $grade->score : null,
                'feedback' => $grade?->feedback,
                'graded_at' => $grade?->graded_at,
                'interventions' => array_slice($interventions, 0, 8),
            ];
        })->values()->all();

        return [
            'config' => $config,
            'grade_field_options' => self::getIndicatorGradeFieldOptions($classroomId),
            'students' => $students,
        ];
    }

    /**
     * Guarda las notas y retroalimentación de participación, y sincroniza con el campo de indicador si está vinculado.
     */
    public static function saveParticipation(int $classroomId, Request $request): array
    {
        Classroom::byKey('id', $classroomId);
        $user = User::find(SessionManager::get()->id);
        ClassroomHelper::validateASTAccess($user->person_id, $user->rol_id, $classroomId);
        PeriodHelper::validateByClassroom($classroomId);
        PublicationHelper::validateParticipationGradesRequest($request);
        self::ensureForumTables();

        $config = self::getConfigData($classroomId);
        $maxScore = (float) ($config['max_score'] ?: 20.0);
        $linkedFieldId = $config['indicator_grade_field_id'];

        $enrolledSet = array_flip(
            Participant::where('classroom_id', $classroomId)
                ->whereNull('deleted_at')
                ->pluck('person_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        $now = now();
        $touchedPersons = [];

        DB::transaction(function () use ($classroomId, $request, $user, $maxScore, $linkedFieldId, $enrolledSet, $now, &$touchedPersons) {
            foreach ($request->input('grades') as $item) {
                $pid = (int) $item['person_id'];
                if (!isset($enrolledSet[$pid])) {
                    throw new Exception('Uno de los estudiantes no está matriculado en esta clase');
                }

                $rawScore = $item['score'] ?? null;
                $score = ($rawScore === '' || $rawScore === null) ? null : round((float) $rawScore, 2);
                if ($score !== null && ($score < 0 || $score > $maxScore)) {
                    throw new Exception("La nota debe estar entre 0 y {$maxScore}");
                }

                $feedback = isset($item['feedback']) ? trim((string) $item['feedback']) : '';
                $feedback = $feedback !== '' ? $feedback : null;

                if ($score === null && $feedback === null) {
                    DB::table('forum_participation_grade')
                        ->where('classroom_id', $classroomId)
                        ->where('person_id', $pid)
                        ->delete();
                } else {
                    DB::table('forum_participation_grade')->upsert(
                        [[
                            'classroom_id' => $classroomId,
                            'person_id' => $pid,
                            'score' => $score,
                            'feedback' => $feedback,
                            'graded_by' => $user->person_id,
                            'graded_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]],
                        ['classroom_id', 'person_id'],
                        ['score', 'feedback', 'graded_by', 'graded_at', 'updated_at']
                    );
                }

                if ($linkedFieldId !== null) {
                    if ($score === null) {
                        DB::table('student_indicator_grade')
                            ->where('person_id', $pid)
                            ->where('indicator_grade_field_id', $linkedFieldId)
                            ->delete();
                    } else {
                        $normalized = $maxScore != 20.0 ? round(($score / $maxScore) * 20.0, 2) : $score;
                        DB::table('student_indicator_grade')->upsert(
                            [[
                                'person_id' => $pid,
                                'indicator_grade_field_id' => $linkedFieldId,
                                'score' => $normalized,
                                'created_by' => $user->person_id,
                                'updated_by' => $user->person_id,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]],
                            ['person_id', 'indicator_grade_field_id'],
                            ['score', 'updated_by', 'updated_at']
                        );
                    }
                    $touchedPersons[$pid] = true;
                }
            }

            foreach (array_keys($touchedPersons) as $pid) {
                CapacityScoreRepository::recalculate($classroomId, (int) $pid);
            }
        });

        return self::participation($classroomId);
    }

    private static function toExcerpt(string $html): string
    {
        $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));
        if ($plain === '') {
            return '(Contenido multimedia / archivo adjunto)';
        }
        return mb_strlen($plain) > 160 ? mb_substr($plain, 0, 157) . '...' : $plain;
    }
}
