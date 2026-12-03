<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Enum\DaysOfWeek;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Enums\AnswerStatus;
use Modules\Tenant\Modules\Classroom\Helpers\ClassroomHelper;
use Modules\Tenant\Modules\Classroom\Helpers\NoteHelper;
use Modules\Tenant\Modules\Classroom\Models\Answer;
use Modules\Tenant\Modules\Classroom\Models\Capacity;
use Modules\Tenant\Modules\Classroom\Models\Classroom;
use Modules\Tenant\Modules\Classroom\Models\Content;
use Modules\Tenant\Modules\Classroom\Models\Participant;
use Modules\Tenant\Modules\Classroom\Models\StudentCapacity;
use Modules\Tenant\Modules\Classroom\Models\StudentIndicator;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\Schedule\Models\Schedule;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Models\User;

/**
 * Registro de evaluación de una clase (pantalla y exportación) y nota de
 * recuperación por capacidad. Misma respuesta que la línea actual; aquí el
 * estudiante se identifica por su persona.
 */
class NoteReportRepository
{
    private const GROUP_EXCLUDED = 'Sílabo';

    public static function report(Request $request)
    {
        NoteHelper::validateReportRequest($request);

        $classroomId = (int) $request->input('classroom_id');
        $capacityId = $request->input('capacity_id');

        $user = self::authorize($classroomId);
        CapacityRepository::ensureGradeFieldTables();
        CapacityScoreRepository::ensureRecoveryColumn();

        $classroom = Classroom::with(['course.studyProgram', 'period', 'shift'])->findOrFail($classroomId);

        $capacities = Capacity::query()
            ->with(['indicators' => fn ($query) => $query->orderBy('order', 'asc')])
            ->where('classroom_id', $classroomId)
            ->when($capacityId, fn ($query) => $query->where('id', $capacityId))
            ->orderBy('order', 'asc')
            ->get();

        $indicatorIds = $capacities->pluck('indicators')->flatten()->pluck('id');
        CapacityRepository::ensureDefaultGradeFieldsForIndicators($indicatorIds->all());

        $gradeFields = $indicatorIds->isNotEmpty()
            ? DB::table('indicator_grade_field')
                ->whereIn('indicator_id', $indicatorIds)
                ->orderBy('order', 'asc')
                ->orderBy('id', 'asc')
                ->get(['id', 'indicator_id', 'label', 'order'])
            : collect();

        $fieldsByIndicator = $gradeFields->groupBy('indicator_id');

        $contents = Content::query()
            ->join('content_group', 'content.content_group_id', '=', 'content_group.id')
            ->where('content_group.classroom_id', $classroomId)
            ->where('content_group.title', '!=', self::GROUP_EXCLUDED)
            ->whereIn('content.indicator_id', $indicatorIds)
            ->whereIn('content.type', ['task', 'evaluation'])
            ->orderBy('content_group.created_at', 'asc')
            ->orderBy('content_group.id', 'asc')
            ->orderBy('content.date_start', 'asc')
            ->orderBy('content.id', 'asc')
            ->get([
                'content.id',
                'content.title',
                'content.type',
                'content.indicator_id',
                'content_group.id as group_id',
                'content_group.title as group_title',
            ]);

        $students = Participant::query()
            ->join('person', 'participant.person_id', '=', 'person.id')
            ->where('participant.classroom_id', $classroomId)
            ->orderBy('person.names', 'asc')
            ->get([
                'participant.person_id',
                'person.names',
                'participant.score',
                'participant.recover_score',
            ]);

        $personIds = $students->pluck('person_id');

        $scores = Answer::query()
            ->whereIn('content_id', $contents->pluck('id'))
            ->whereIn('person_id', $personIds)
            ->where('status', AnswerStatus::EVALUATED)
            ->get(['person_id', 'content_id', 'score'])
            ->groupBy('person_id')
            ->map(fn ($items) => $items->keyBy('content_id')->map(fn ($item) => $item->score));

        if ($gradeFields->isNotEmpty() && $personIds->isNotEmpty()) {
            $directGrades = DB::table('student_indicator_grade')
                ->whereIn('indicator_grade_field_id', $gradeFields->pluck('id'))
                ->whereIn('person_id', $personIds)
                ->get(['person_id', 'indicator_grade_field_id', 'score']);

            foreach ($directGrades as $dg) {
                $pid = (int) $dg->person_id;
                $colKey = 'f_' . $dg->indicator_grade_field_id;
                if (!$scores->has($pid)) {
                    $scores->put($pid, collect());
                }
                $scores->get($pid)->put($colKey, $dg->score);
            }
        }

        $notesByIndicator = StudentIndicator::query()
            ->whereIn('person_id', $personIds)
            ->whereIn('indicator_id', $indicatorIds)
            ->get()
            ->groupBy('person_id')
            ->map(fn ($items) => $items->keyBy('indicator_id')->map(fn ($item) => $item->score));

        $notesByCapacity = StudentCapacity::query()
            ->whereIn('person_id', $personIds)
            ->whereIn('capacity_id', $capacities->pluck('id'))
            ->get()
            ->groupBy('person_id')
            ->map(fn ($items) => $items->keyBy('capacity_id')->map(fn ($item) => [
                'score' => $item->score,
                'recover_score' => $item->recover_score,
            ]));

        $baseFinalByPerson = $personIds->isNotEmpty()
            ? DB::table('student_capacity')
                ->join('capacity', 'student_capacity.capacity_id', '=', 'capacity.id')
                ->where('capacity.classroom_id', $classroomId)
                ->whereNull('capacity.deleted_at')
                ->whereIn('student_capacity.person_id', $personIds)
                ->groupBy('student_capacity.person_id')
                ->selectRaw('student_capacity.person_id, AVG(student_capacity.score) as avg_score')
                ->pluck('avg_score', 'person_id')
                ->map(fn ($v) => $v !== null ? CapacityScoreRepository::round($v) : null)
            : collect();

        $activeIndicatorIds = CapacityScoreRepository::activeIndicatorIds($classroomId);
        $totalActiveIndicators = count($activeIndicatorIds);
        $evaluatedIndCountByPerson = ($totalActiveIndicators > 0 && $personIds->isNotEmpty())
            ? CapacityScoreRepository::evaluatedIndicatorCountByPerson($classroomId, $personIds->all())
            : [];

        $structure = self::buildStructure($capacities, $contents, $fieldsByIndicator);

        return (object) [
            'classroomId' => $classroomId,
            'canEditRecovery' => (int) $user->rol_id === RolTenant::TEACHER,
            'classroomColumns' => [
                'study_program' => 'PROGRAMA DE ESTUDIOS',
                'module' => 'MÓDULO FORMATIVO',
                'course' => 'UNIDAD DIDÁCTICA',
                'period' => 'PERIODO ACADÉMICO',
                'shift' => 'TURNO',
                'schedule' => 'HORARIO',
            ],
            'classroomRows' => [
                'study_program' => $classroom->course?->studyProgram?->name ?? '-',
                // Esta línea no tiene módulos formativos.
                'module' => '-',
                'course' => $classroom->course?->name ?? '-',
                'period' => $classroom->period?->name ?? '-',
                'shift' => $classroom->shift?->name ?? '-',
                'schedule' => self::scheduleLabel($classroomId),
            ],
            'capacities' => $structure,
            'students' => self::buildStudents(
                $students,
                $structure,
                $scores,
                $notesByIndicator,
                $notesByCapacity,
                self::evaluatedPersons($classroomId),
                $baseFinalByPerson,
                $totalActiveIndicators,
                $evaluatedIndCountByPerson
            ),
        ];
    }

    /**
     * Genera los datos para el Acta Oficial de Notas de una unidad didáctica.
     * Solo considera con nota final a los estudiantes que tengan todos los
     * indicadores evaluados (en periodos activos con indicadores configurados).
     */
    public static function officialAct(Request $request): object
    {
        NoteHelper::validateReportRequest($request);

        $classroomId = (int) $request->input('classroom_id');
        self::authorize($classroomId);
        CapacityScoreRepository::ensureRecoveryColumn();

        $classroom = Classroom::with([
            'course.studyProgram',
            'course.cycle',
            'period',
            'shift',
            'section',
        ])->findOrFail($classroomId);

        $teacherNames = DB::table('teacher')
            ->join('person', 'teacher.person_id', '=', 'person.id')
            ->where('teacher.classroom_id', $classroomId)
            ->whereNull('person.deleted_at')
            ->orderBy('teacher.id', 'asc')
            ->pluck('person.names')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $teacherName = !empty($teacherNames) ? implode(' / ', $teacherNames) : '-';

        $students = Participant::query()
            ->join('person', 'participant.person_id', '=', 'person.id')
            ->where('participant.classroom_id', $classroomId)
            ->orderBy('person.names', 'asc')
            ->get([
                'participant.person_id',
                'person.document_number',
                'person.names',
                'participant.score',
                'participant.recover_score',
            ]);

        $personIds = $students->pluck('person_id');
        $isFinishedPeriod = ($classroom->period?->status === 'TERMINADO');

        $activeIndicatorIds = CapacityScoreRepository::activeIndicatorIds($classroomId);
        $totalActiveIndicators = count($activeIndicatorIds);
        $evaluatedIndCountByPerson = ($totalActiveIndicators > 0 && $personIds->isNotEmpty())
            ? CapacityScoreRepository::evaluatedIndicatorCountByPerson($classroomId, $personIds->all())
            : [];

        $studyProgramId = (int) ($classroom->course?->study_program_id ?? 0);
        $configsMap = DpiConfigRepository::resolveClassroomConfigsBulk(
            [$classroomId],
            [$classroomId => $studyProgramId]
        );
        $dpiCfg = $configsMap[$classroomId] ?? DpiConfigRepository::buildRuleMetrics(
            DpiConfigRepository::DEFAULT_CLASSES,
            DpiConfigRepository::DEFAULT_DPI_PERCENTAGE,
            DpiConfigRepository::DEFAULT_RISK_PERCENTAGE
        );

        $attByPerson = $personIds->isNotEmpty()
            ? DB::table('assistance')
                ->selectRaw("
                    person_id,
                    SUM(CASE WHEN status = 'absence' THEN 1 ELSE 0 END) as absence_count,
                    SUM(CASE WHEN status IN ('attended', 'late', 'absence') THEN 1 ELSE 0 END) as total_marked
                ")
                ->where('classroom_id', $classroomId)
                ->whereIn('person_id', $personIds)
                ->whereNull('deleted_at')
                ->groupBy('person_id')
                ->get()
                ->keyBy('person_id')
            : collect();

        $rows = [];
        $approvedCount = 0;
        $failedCount = 0;
        $dpiCount = 0;
        $pendingCount = 0;

        foreach ($students->values() as $idx => $student) {
            $att = $attByPerson->get($student->person_id);
            $absence = $att ? (int) $att->absence_count : 0;
            $totalMarked = $att ? (int) $att->total_marked : 0;
            $dpiEval = DpiConfigRepository::evaluateStudentStatus($absence, $totalMarked, $dpiCfg);
            $isDpi = (bool) $dpiEval['is_dpi'];

            if ($totalActiveIndicators > 0) {
                $finalComplete = ((int) ($evaluatedIndCountByPerson[$student->person_id] ?? 0)) === $totalActiveIndicators;
            } else {
                $finalComplete = $isFinishedPeriod || ((float) ($student->score ?? 0) > 0);
            }

            if ($isDpi) {
                $scoreInt = $finalComplete
                    ? max(0, min(20, (int) round((float) $student->score, 0, PHP_ROUND_HALF_UP)))
                    : null;
                $scoreNum = $scoreInt !== null ? str_pad((string) $scoreInt, 2, '0', STR_PAD_LEFT) : '-';
                $scoreWords = $scoreInt !== null ? self::scoreToSpanishWords($scoreInt) : '-';
                $observation = 'DESAPROBADO (DPI)';
                $dpiCount++;
                $failedCount++;
            } elseif (!$finalComplete) {
                $scoreInt = null;
                $scoreNum = '-';
                $scoreWords = '-';
                $observation = 'PENDIENTE';
                $pendingCount++;
            } else {
                $scoreInt = max(0, min(20, (int) round((float) $student->score, 0, PHP_ROUND_HALF_UP)));
                $scoreNum = str_pad((string) $scoreInt, 2, '0', STR_PAD_LEFT);
                $scoreWords = self::scoreToSpanishWords($scoreInt);
                if ($scoreInt >= (int) CapacityScoreRepository::PASSING_MIN) {
                    $observation = 'APROBADO';
                    $approvedCount++;
                } else {
                    $observation = 'DESAPROBADO';
                    $failedCount++;
                }
            }

            $rows[] = [
                'number' => $idx + 1,
                'code' => (string) ($student->document_number ?? '-'),
                'names' => mb_strtoupper(trim((string) $student->names), 'UTF-8'),
                'score_int' => $scoreInt,
                'score_num' => $scoreNum,
                'score_words' => $scoreWords,
                'observation' => $observation,
                'is_dpi' => $isDpi,
                'final_complete' => $finalComplete,
            ];
        }

        $credits = $classroom->course?->credits;
        $creditsDisplay = ($credits !== null && $credits !== '')
            ? number_format((float) $credits, 2, '.', '')
            : '-';

        return (object) [
            'classroomId' => $classroomId,
            'period' => (string) ($classroom->period?->name ?? '-'),
            'studyProgram' => (string) ($classroom->course?->studyProgram?->name ?? '-'),
            'course' => (string) ($classroom->course?->name ?? '-'),
            'semester' => (string) ($classroom->course?->cycle?->name ?? '-'),
            'teacher' => $teacherName,
            'modality' => 'REGULAR',
            'campus' => 'PRINCIPAL',
            'shift' => (string) ($classroom->shift?->name ?? '-'),
            'section' => (string) ($classroom->section?->name ?? '-'),
            'credits' => $credits !== null ? (float) $credits : null,
            'creditsDisplay' => $creditsDisplay,
            'students' => $rows,
            'summary' => [
                'total' => count($rows),
                'approved' => $approvedCount,
                'failed' => $failedCount,
                'dpi' => $dpiCount,
                'pending' => $pendingCount,
            ],
        ];
    }

    public static function scoreToSpanishWords(int $score): string
    {
        $words = [
            0 => 'Cero',
            1 => 'Uno',
            2 => 'Dos',
            3 => 'Tres',
            4 => 'Cuatro',
            5 => 'Cinco',
            6 => 'Seis',
            7 => 'Siete',
            8 => 'Ocho',
            9 => 'Nueve',
            10 => 'Diez',
            11 => 'Once',
            12 => 'Doce',
            13 => 'Trece',
            14 => 'Catorce',
            15 => 'Quince',
            16 => 'Dieciséis',
            17 => 'Diecisiete',
            18 => 'Dieciocho',
            19 => 'Diecinueve',
            20 => 'Veinte',
        ];

        return $words[$score] ?? (string) $score;
    }

    /**
     * Pone (o quita, con valor vacío) la nota de recuperación final del curso
     * para cada estudiante. Solo está permitido para el rol Docente asignado y
     * únicamente cuando el promedio base del curso está entre 10 y < 13; la nota
     * ingresada reemplaza a todas las demás notas en el promedio final.
     */
    public static function saveRecovery(Request $request)
    {
        NoteHelper::validateRecoveryRequest($request);
        CapacityScoreRepository::ensureRecoveryColumn();

        $session = SessionManager::get();
        $user = User::find($session->id);

        if (!$user || (int) $user->rol_id !== RolTenant::TEACHER) {
            throw new Exception('Solo los usuarios con rol Docente pueden registrar notas de recuperación.');
        }

        $notes = $request->input('notes', []);
        $requestClassroomId = $request->filled('classroom_id') ? (int) $request->input('classroom_id') : null;

        $capacityIds = array_values(array_filter(array_column($notes, 'capacityId')));
        $capacities = !empty($capacityIds)
            ? Capacity::query()->whereIn('id', $capacityIds)->get()->keyBy('id')
            : collect();

        $classroomIds = [];
        foreach ($notes as $note) {
            $cid = $requestClassroomId ?? (isset($note['capacityId'], $capacities[$note['capacityId']])
                ? (int) $capacities[$note['capacityId']]->classroom_id
                : null);
            if (!$cid) {
                throw new Exception('No se pudo identificar la unidad didáctica para registrar la recuperación.');
            }
            $classroomIds[$cid] = true;
        }

        foreach (array_keys($classroomIds) as $classroomId) {
            ClassroomHelper::validateTeacherAccess($user->person_id, (int) $classroomId);
            PeriodHelper::validateByClassroom((int) $classroomId);
        }

        $now = now();
        $result = [];
        $recalculate = [];

        DB::transaction(function () use ($notes, $requestClassroomId, $capacities, $now, &$result, &$recalculate) {
            foreach ($notes as $note) {
                $studentId = (int) $note['studentId'];
                $classroomId = $requestClassroomId ?? (int) $capacities[$note['capacityId']]->classroom_id;

                $participant = DB::table('participant')
                    ->where('classroom_id', $classroomId)
                    ->where('person_id', $studentId)
                    ->first(['id', 'score', 'recover_score']);

                if (!$participant) {
                    throw new Exception('El estudiante no pertenece a esta clase.');
                }

                $rawRec = $note['value'] ?? null;
                $recoverScore = ($rawRec === null || $rawRec === '') ? null : round((float) $rawRec, 2);

                $activeIndIds = CapacityScoreRepository::activeIndicatorIds($classroomId);
                if ($recoverScore !== null && !empty($activeIndIds) && !CapacityScoreRepository::hasAllIndicatorsEvaluated($classroomId, $studentId)) {
                    throw new Exception('No se puede registrar recuperación mientras existan indicadores sin notas registradas.');
                }

                $baseFinal = CapacityScoreRepository::calculateBaseFinal($classroomId, $studentId);

                if ($recoverScore !== null) {
                    if ($baseFinal === null) {
                        throw new Exception('El estudiante aún no tiene todas sus notas registradas en esta unidad didáctica.');
                    }
                    if ($baseFinal < CapacityScoreRepository::RECOVERY_MIN) {
                        throw new Exception('Las notas menores a 10 no tienen opción a recuperación.');
                    }
                    if ($baseFinal >= CapacityScoreRepository::PASSING_MIN) {
                        throw new Exception('El estudiante ya alcanzó la nota mínima aprobatoria (13) y no requiere recuperación.');
                    }
                }

                $updated = DB::table('participant')
                    ->where('id', $participant->id)
                    ->update([
                        'recover_score' => $recoverScore,
                        'updated_at' => $now,
                    ]);

                // Limpia cualquier recuperación legada por capacidad para mantener
                // la recuperación de fin de curso como única fuente de verdad.
                DB::table('student_capacity')
                    ->where('person_id', $studentId)
                    ->whereIn('capacity_id', DB::table('capacity')
                        ->where('classroom_id', $classroomId)
                        ->select('id'))
                    ->whereNotNull('recover_score')
                    ->update([
                        'recover_score' => null,
                        'updated_at' => $now,
                    ]);

                $result[] = [
                    'student_id' => $studentId,
                    'classroom_id' => $classroomId,
                    'value' => $recoverScore,
                    'updated' => $updated >= 0,
                ];

                $recalculate[$classroomId . '-' . $studentId] = [$classroomId, $studentId];
            }

            foreach ($recalculate as [$classroomId, $personId]) {
                CapacityScoreRepository::recalculate($classroomId, $personId);
            }
        });

        return $result;
    }

    /**
     * Guarda notas directas en los campos configurados por Administración para
     * cada indicador, permitiendo llenar solo los campos que el docente decida
     * utilizar, y recalcula automáticamente los promedios.
     */
    public static function saveDirect(Request $request)
    {
        NoteHelper::validateDirectGradesRequest($request);
        CapacityRepository::ensureGradeFieldTables();

        $classroomId = (int) $request->input('classroom_id');
        $grades = $request->input('grades', []);

        $session = SessionManager::get();
        $user = User::find($session->id);
        if ((int) $user->rol_id !== RolTenant::ADMINISTRADOR) {
            ClassroomHelper::validateTeacherAccess($user->person_id, $classroomId);
        }
        PeriodHelper::validateByClassroom($classroomId);

        $validFieldIds = DB::table('indicator_grade_field')
            ->join('indicator', 'indicator_grade_field.indicator_id', '=', 'indicator.id')
            ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
            ->where('capacity.classroom_id', $classroomId)
            ->whereNull('capacity.deleted_at')
            ->whereNull('indicator.deleted_at')
            ->pluck('indicator_grade_field.id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $validStudentIds = Participant::query()
            ->where('classroom_id', $classroomId)
            ->pluck('person_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $now = now();
        $affectedStudents = [];
        $upsertByKey = [];
        $deleteByStudent = [];

        foreach ($grades as $entry) {
            $studentId = (int) $entry['studentId'];
            $fieldId = (int) $entry['fieldId'];
            $rawValue = $entry['value'] ?? null;

            if (!$validFieldIds->has($fieldId)) {
                throw new Exception('El campo de nota seleccionado no pertenece a esta unidad didáctica.');
            }
            if (!$validStudentIds->has($studentId)) {
                throw new Exception('El estudiante no pertenece a esta unidad didáctica.');
            }

            $pairKey = $studentId . ':' . $fieldId;
            if ($rawValue === null || $rawValue === '') {
                unset($upsertByKey[$pairKey]);
                $deleteByStudent[$studentId][$fieldId] = $fieldId;
            } else {
                unset($deleteByStudent[$studentId][$fieldId]);
                $upsertByKey[$pairKey] = [
                    'person_id' => $studentId,
                    'indicator_grade_field_id' => $fieldId,
                    'score' => round((float) $rawValue, 2),
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $affectedStudents[$studentId] = true;
        }

        DB::transaction(function () use ($classroomId, $deleteByStudent, $upsertByKey, $affectedStudents) {
            foreach ($deleteByStudent as $studentId => $fieldIds) {
                if (empty($fieldIds)) {
                    continue;
                }
                DB::table('student_indicator_grade')
                    ->where('person_id', $studentId)
                    ->whereIn('indicator_grade_field_id', array_values($fieldIds))
                    ->delete();
            }

            if (!empty($upsertByKey)) {
                foreach (array_chunk(array_values($upsertByKey), 500) as $chunk) {
                    DB::table('student_indicator_grade')->upsert(
                        $chunk,
                        ['person_id', 'indicator_grade_field_id'],
                        ['score', 'updated_by', 'updated_at'],
                    );
                }
            }

            foreach (array_keys($affectedStudents) as $personId) {
                CapacityScoreRepository::recalculate($classroomId, (int) $personId);
            }
        });

        return self::report(new Request(['classroom_id' => $classroomId]));
    }

    /**
     * Borra todos los registros de notas de una fila de estudiante en el
     * Control de Evaluación (notas directas, recuperaciones y evaluaciones) y
     * deja al estudiante sin promedio registrado en la unidad didáctica.
     */
    public static function clearStudent(Request $request)
    {
        NoteHelper::validateClearStudentRequest($request);
        CapacityRepository::ensureGradeFieldTables();
        CapacityScoreRepository::ensureRecoveryColumn();

        $classroomId = (int) $request->input('classroom_id');
        $studentId = (int) $request->input('student_id');

        $session = SessionManager::get();
        $user = User::find($session->id);
        if ((int) $user->rol_id !== RolTenant::ADMINISTRADOR) {
            ClassroomHelper::validateTeacherAccess($user->person_id, $classroomId);
        }
        PeriodHelper::validateByClassroom($classroomId);

        $participant = Participant::query()
            ->where('classroom_id', $classroomId)
            ->where('person_id', $studentId)
            ->first();

        if (!$participant) {
            throw new Exception('El estudiante no pertenece a esta unidad didáctica.');
        }

        $capacityIds = Capacity::query()
            ->where('classroom_id', $classroomId)
            ->pluck('id');

        $indicatorIds = $capacityIds->isNotEmpty()
            ? DB::table('indicator')->whereIn('capacity_id', $capacityIds)->pluck('id')
            : collect();

        $fieldIds = $indicatorIds->isNotEmpty()
            ? DB::table('indicator_grade_field')->whereIn('indicator_id', $indicatorIds)->pluck('id')
            : collect();

        if ($fieldIds->isNotEmpty()) {
            DB::table('student_indicator_grade')
                ->where('person_id', $studentId)
                ->whereIn('indicator_grade_field_id', $fieldIds)
                ->delete();
        }

        $evaluatedAnswers = Answer::query()
            ->join('content', 'answer.content_id', '=', 'content.id')
            ->join('content_group', 'content.content_group_id', '=', 'content_group.id')
            ->where('content_group.classroom_id', $classroomId)
            ->where('answer.person_id', $studentId)
            ->where('answer.status', AnswerStatus::EVALUATED)
            ->whereIn('content.type', ['task', 'evaluation'])
            ->select('answer.*')
            ->get();

        foreach ($evaluatedAnswers as $ans) {
            $hasSubmission = $ans->files()->exists() || $ans->links()->exists();
            $ans->update([
                'status' => $hasSubmission ? AnswerStatus::DELIVERED : AnswerStatus::PENDING,
                'score' => 0.00,
            ]);
        }

        if ($capacityIds->isNotEmpty()) {
            DB::table('student_capacity')
                ->where('person_id', $studentId)
                ->whereIn('capacity_id', $capacityIds)
                ->delete();
        }

        if ($indicatorIds->isNotEmpty()) {
            DB::table('student_indicator')
                ->where('person_id', $studentId)
                ->whereIn('indicator_id', $indicatorIds)
                ->delete();
        }

        DB::table('participant')
            ->where('id', $participant->id)
            ->update([
                'score' => 0.00,
                'recover_score' => null,
                'updated_at' => now(),
            ]);
        CapacityScoreRepository::recalculate($classroomId, $studentId);

        return self::report(new Request(['classroom_id' => $classroomId]));
    }

    private static function evaluatedPersons(int $classroomId)
    {
        $fromAnswers = Answer::query()
            ->join('content', 'answer.content_id', '=', 'content.id')
            ->join('content_group', 'content.content_group_id', '=', 'content_group.id')
            ->where('content_group.classroom_id', $classroomId)
            ->whereNotNull('content.indicator_id')
            ->where('answer.status', AnswerStatus::EVALUATED)
            ->distinct()
            ->pluck('answer.person_id')
            ->all();

        $fromDirect = DB::table('student_indicator_grade')
            ->join('indicator_grade_field', 'student_indicator_grade.indicator_grade_field_id', '=', 'indicator_grade_field.id')
            ->join('indicator', 'indicator_grade_field.indicator_id', '=', 'indicator.id')
            ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
            ->where('capacity.classroom_id', $classroomId)
            ->distinct()
            ->pluck('student_indicator_grade.person_id')
            ->all();

        $fromCapacity = StudentCapacity::query()
            ->join('capacity', 'student_capacity.capacity_id', '=', 'capacity.id')
            ->where('capacity.classroom_id', $classroomId)
            ->distinct()
            ->pluck('student_capacity.person_id')
            ->all();

        return collect(array_unique(array_merge($fromAnswers, $fromDirect, $fromCapacity)))->flip();
    }

    private static function buildStructure($capacities, $contents, $fieldsByIndicator = null): array
    {
        $structure = [];
        $fieldsByIndicator = $fieldsByIndicator ?? collect();

        foreach ($capacities as $capacityIndex => $capacity) {
            $indicators = [];

            foreach ($capacity->indicators as $indicatorIndex => $indicator) {
                $weeks = [];
                $contentKeys = [];

                $indicatorContents = $contents->where('indicator_id', $indicator->id);

                foreach ($indicatorContents->groupBy('group_id') as $groupContents) {
                    $groupTitle = $groupContents->first()->group_title;

                    $weeks[] = [
                        'label' => self::weekLabel($groupTitle),
                        'title' => $groupTitle,
                        'span' => $groupContents->count(),
                        'contents' => $groupContents
                            ->map(fn ($content) => [
                                'id' => $content->id,
                                'isGradeField' => false,
                                'label' => $content->type == 'evaluation' ? 'EV' : 'T',
                                'title' => $content->title,
                            ])
                            ->values()
                            ->all(),
                    ];

                    foreach ($groupContents as $content) {
                        $contentKeys[] = $content->id;
                    }
                }

                $directFields = $fieldsByIndicator->get($indicator->id) ?? collect();
                if ($directFields->isNotEmpty()) {
                    $fieldContents = $directFields->values()->map(function ($field, $idx) {
                        return [
                            'id' => 'f_' . $field->id,
                            'fieldId' => (int) $field->id,
                            'isGradeField' => true,
                            'label' => self::shortFieldLabel((string) $field->label, $idx),
                            'title' => (string) $field->label,
                        ];
                    })->all();

                    $weeks[] = [
                        'label' => 'NOTAS',
                        'title' => 'Notas por indicador',
                        'span' => count($fieldContents),
                        'contents' => $fieldContents,
                    ];

                    foreach ($fieldContents as $fc) {
                        $contentKeys[] = $fc['id'];
                    }
                }

                $indicators[] = [
                    'id' => $indicator->id,
                    'label' => 'INDICADOR DE LOGRO N° ' . ($indicatorIndex + 1),
                    'name' => $indicator->name,
                    'span' => count($contentKeys) + 1,
                    'weeks' => $weeks,
                    'contents' => $contentKeys,
                ];
            }

            $structure[] = [
                'id' => $capacity->id,
                'short' => 'C' . ($capacityIndex + 1),
                'label' => 'CAPACIDAD ' . ($capacityIndex + 1),
                'name' => $capacity->name,
                'span' => array_sum(array_column($indicators, 'span')),
                'indicators' => $indicators,
            ];
        }

        return $structure;
    }

    private static function shortFieldLabel(string $label, int $index): string
    {
        $clean = trim($label);
        if ($clean === '') {
            return 'N' . ($index + 1);
        }
        if (mb_strlen($clean) <= 10) {
            return $clean;
        }
        return 'N' . ($index + 1);
    }

    private static function buildStudents(
        $students,
        array $structure,
        $scores,
        $notesByIndicator,
        $notesByCapacity,
        $evaluatedPersons,
        $baseFinalByPerson = null,
        int $totalActiveIndicators = 0,
        array $evaluatedIndCountByPerson = []
    ): array {
        $rows = [];
        $baseFinalByPerson = $baseFinalByPerson ?? collect();

        foreach ($students->values() as $index => $student) {
            $studentScores = $scores->get($student->person_id);
            $studentIndicators = $notesByIndicator->get($student->person_id);
            $studentCapacities = $notesByCapacity->get($student->person_id);

            $contentCells = [];
            $indicatorCells = [];
            $capacityCells = [];
            $capacityRecoverScores = [];

            foreach ($structure as $capacity) {
                $capacityEvaluated = false;

                foreach ($capacity['indicators'] as $indicator) {
                    $indicatorEvaluated = false;

                    foreach ($indicator['contents'] as $contentId) {
                        $score = $studentScores ? $studentScores->get($contentId) : null;
                        $contentCells[$contentId] = self::formatScore($score);

                        if ($score !== null) {
                            $indicatorEvaluated = true;
                            $capacityEvaluated = true;
                        }
                    }

                    $indicatorCells[$indicator['id']] = $indicatorEvaluated
                        ? self::formatScore($studentIndicators ? $studentIndicators->get($indicator['id']) : null)
                        : '-';
                }

                $capacityNote = $studentCapacities?->get($capacity['id']);

                $capacityCells[$capacity['id']] = $capacityEvaluated
                    ? self::formatScore($capacityNote['score'] ?? null)
                    : '-';
                $capacityRecoverScores[$capacity['id']] = '-';
            }

            $isEvaluated = $evaluatedPersons->has($student->person_id);
            $evaluatedIndCount = (int) ($evaluatedIndCountByPerson[$student->person_id] ?? 0);
            $finalComplete = $totalActiveIndicators > 0
                ? ($evaluatedIndCount === $totalActiveIndicators)
                : $isEvaluated;
            $missingIndicatorsCount = $totalActiveIndicators > 0
                ? max(0, $totalActiveIndicators - $evaluatedIndCount)
                : 0;

            $baseFinalVal = $finalComplete ? $baseFinalByPerson->get($student->person_id) : null;
            $recoveryEligible = $finalComplete && CapacityScoreRepository::isRecoveryEligible($baseFinalVal);
            $savedRecover = ($recoveryEligible && $student->recover_score !== null)
                ? self::formatScore($student->recover_score)
                : '-';

            $rows[] = [
                // La persona: es lo que save-recovery espera como studentId.
                'id' => $student->person_id,
                'number' => $index + 1,
                'name' => $student->names,
                'contents' => $contentCells,
                'indicators' => $indicatorCells,
                'capacities' => $capacityCells,
                'capacityRecoverScores' => $capacityRecoverScores,
                'baseFinal' => ($finalComplete && $baseFinalVal !== null)
                    ? self::formatScore($baseFinalVal)
                    : '-',
                'recoveryEligible' => $recoveryEligible,
                'recoverScore' => $savedRecover,
                'finalComplete' => $finalComplete,
                'missingIndicatorsCount' => $missingIndicatorsCount,
                'final' => $finalComplete
                    ? self::formatScore($student->score)
                    : '-',
            ];
        }

        return $rows;
    }

    private static function weekLabel(string $title): string
    {
        if (preg_match('/\d+/', $title, $matches)) {
            return 'S' . (int) $matches[0];
        }

        $words = preg_split('/\s+/', trim($title), -1, PREG_SPLIT_NO_EMPTY);

        if (count($words) > 1) {
            $initials = array_map(fn ($word) => mb_substr($word, 0, 1), array_slice($words, 0, 3));

            return mb_strtoupper(implode('', $initials));
        }

        return mb_strtoupper(mb_substr($title, 0, 3));
    }

    private static function formatScore($value): string
    {
        if ($value === null) {
            return '-';
        }

        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    private static function scheduleLabel(int $classroomId): string
    {
        $schedules = Schedule::query()
            ->where('classroom_id', $classroomId)
            ->orderBy('day', 'asc')
            ->orderBy('hour_start', 'asc')
            ->get();

        if ($schedules->isEmpty()) {
            return '-';
        }

        return $schedules
            ->map(function ($schedule) {
                $day = DaysOfWeek::DAYS[(string) $schedule->day] ?? '';

                return trim("$day $schedule->hour_start - $schedule->hour_end");
            })
            ->implode(' / ');
    }

    private static function authorize(int $classroomId): User
    {
        $session = SessionManager::get();
        $user = User::find($session->id);

        if ((int) $user->rol_id === RolTenant::QUALITY_HEAD) {
            return $user;
        }

        ClassroomHelper::validateASTAccess($user->person_id, $user->rol_id, $classroomId);

        return $user;
    }
}
