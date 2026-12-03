<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Illuminate\Support\Facades\DB;
use Modules\Tenant\Modules\Classroom\Enums\AnswerStatus;
use Modules\Tenant\Modules\Classroom\Models\Participant;

/**
 * Recalcula promedios por indicador, capacidad y nota final de unidad didáctica.
 *
 * Combina tareas/evaluaciones calificadas (answer) con campos de notas directos
 * configurados por Administración (student_indicator_grade): solo cuentan los
 * campos efectivamente llenados por el docente (no nulos).
 */
class CapacityScoreRepository
{
    public const RECOVERY_MIN = 10.0;
    public const PASSING_MIN = 13.0;

    private static bool $recoveryColumnChecked = false;

    public static function ensureRecoveryColumn(): void
    {
        if (self::$recoveryColumnChecked) {
            return;
        }

        $hasCol = !empty(DB::select("SHOW COLUMNS FROM participant LIKE 'recover_score'"));
        if (!$hasCol) {
            DB::statement('ALTER TABLE participant ADD COLUMN recover_score DECIMAL(4,2) NULL DEFAULT NULL AFTER score');
        }

        self::$recoveryColumnChecked = true;
    }

    public static function isRecoveryEligible(?float $baseScore): bool
    {
        return $baseScore !== null
            && $baseScore >= self::RECOVERY_MIN
            && $baseScore < self::PASSING_MIN;
    }

    public static function activeIndicatorIds(int $classroomId): array
    {
        return DB::table('indicator')
            ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
            ->where('capacity.classroom_id', $classroomId)
            ->whereNull('capacity.deleted_at')
            ->whereNull('indicator.deleted_at')
            ->pluck('indicator.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public static function evaluatedIndicatorCountByPerson(int $classroomId, array $personIds = []): array
    {
        $activeIndicatorIds = self::activeIndicatorIds($classroomId);
        if (empty($activeIndicatorIds)) {
            return [];
        }

        $query = DB::table('student_indicator')
            ->whereIn('indicator_id', $activeIndicatorIds)
            ->selectRaw('person_id, COUNT(DISTINCT indicator_id) as cnt')
            ->groupBy('person_id');

        if (!empty($personIds)) {
            $query->whereIn('person_id', $personIds);
        }

        return $query->pluck('cnt', 'person_id')
            ->map(fn ($cnt) => (int) $cnt)
            ->all();
    }

    public static function hasAllIndicatorsEvaluated(int $classroomId, int $personId): bool
    {
        $activeIndicatorIds = self::activeIndicatorIds($classroomId);
        if (empty($activeIndicatorIds)) {
            return false;
        }

        $evaluatedCount = (int) DB::table('student_indicator')
            ->where('person_id', $personId)
            ->whereIn('indicator_id', $activeIndicatorIds)
            ->distinct()
            ->count('indicator_id');

        return $evaluatedCount === count($activeIndicatorIds);
    }

    public static function calculateBaseFinal(int $classroomId, int $personId): ?float
    {
        $activeIndicatorIds = self::activeIndicatorIds($classroomId);
        if (!empty($activeIndicatorIds) && !self::hasAllIndicatorsEvaluated($classroomId, $personId)) {
            return null;
        }

        $row = DB::table('student_capacity')
            ->join('capacity', 'student_capacity.capacity_id', '=', 'capacity.id')
            ->where('capacity.classroom_id', $classroomId)
            ->whereNull('capacity.deleted_at')
            ->where('student_capacity.person_id', $personId)
            ->selectRaw('COUNT(*) as cnt, AVG(student_capacity.score) as avg_score')
            ->first();

        if (!$row || (int) $row->cnt === 0 || $row->avg_score === null) {
            return null;
        }

        return self::round($row->avg_score);
    }

    public static function recalculate(int $classroomId, int $personId): float
    {
        CapacityRepository::ensureGradeFieldTables();
        self::ensureRecoveryColumn();

        $now = now();

        $answers = DB::table('answer')
            ->join('content', 'answer.content_id', '=', 'content.id')
            ->join('content_group', 'content.content_group_id', '=', 'content_group.id')
            ->join('indicator', 'content.indicator_id', '=', 'indicator.id')
            ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
            ->where('content_group.classroom_id', $classroomId)
            ->where('capacity.classroom_id', $classroomId)
            ->whereNull('capacity.deleted_at')
            ->whereNull('indicator.deleted_at')
            ->where('answer.person_id', $personId)
            ->where('answer.status', AnswerStatus::EVALUATED)
            ->whereIn('content.type', ['task', 'evaluation'])
            ->get([
                'answer.score',
                'content.indicator_id',
                'indicator.capacity_id',
                'capacity.weight',
            ]);

        $directGrades = DB::table('student_indicator_grade')
            ->join('indicator_grade_field', 'student_indicator_grade.indicator_grade_field_id', '=', 'indicator_grade_field.id')
            ->join('indicator', 'indicator_grade_field.indicator_id', '=', 'indicator.id')
            ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
            ->where('capacity.classroom_id', $classroomId)
            ->whereNull('capacity.deleted_at')
            ->whereNull('indicator.deleted_at')
            ->where('student_indicator_grade.person_id', $personId)
            ->get([
                'student_indicator_grade.score',
                'indicator.id as indicator_id',
                'indicator.capacity_id',
                'capacity.weight',
            ]);

        $scoresByIndicator = [];
        $capacityOf = [];
        $weightOf = [];

        foreach ($answers as $row) {
            $indId = (int) $row->indicator_id;
            $capId = (int) $row->capacity_id;
            $scoresByIndicator[$indId][] = (float) $row->score;
            $capacityOf[$indId] = $capId;
            $weightOf[$capId] = $row->weight;
        }

        foreach ($directGrades as $row) {
            $indId = (int) $row->indicator_id;
            $capId = (int) $row->capacity_id;
            $scoresByIndicator[$indId][] = (float) $row->score;
            $capacityOf[$indId] = $capId;
            $weightOf[$capId] = $row->weight;
        }

        $indicatorScores = collect($scoresByIndicator)
            ->map(fn (array $items) => self::round(array_sum($items) / count($items)));

        foreach ($indicatorScores as $indicatorId => $score) {
            DB::table('student_indicator')->upsert(
                [[
                    'person_id' => $personId,
                    'indicator_id' => $indicatorId,
                    'score' => $score,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['person_id', 'indicator_id'],
                ['score', 'updated_at'],
            );
        }

        $capacityScores = $indicatorScores
            ->groupBy(fn ($score, $indicatorId) => $capacityOf[$indicatorId], true)
            ->map(fn ($scores) => self::round($scores->avg()));

        foreach ($capacityScores as $capacityId => $score) {
            $weight = $weightOf[$capacityId] ?? null;

            DB::table('student_capacity')->upsert(
                [[
                    'person_id' => $personId,
                    'capacity_id' => $capacityId,
                    'score' => $score,
                    'score_by_weight' => $weight ? round($score * $weight, 2) : null,
                    'recover_score' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['person_id', 'capacity_id'],
                ['score', 'score_by_weight', 'recover_score', 'updated_at'],
            );
        }

        $hadCapacityNotesBefore = DB::table('student_capacity')
            ->where('person_id', $personId)
            ->whereIn('capacity_id', DB::table('capacity')
                ->where('classroom_id', $classroomId)
                ->select('id'))
            ->exists();

        self::removeStale($classroomId, $personId, $indicatorScores->keys()->all(), $capacityScores->keys()->all());

        $activeIndicatorIds = self::activeIndicatorIds($classroomId);
        $evaluatedIndicatorIds = $indicatorScores->keys()->map(fn ($id) => (int) $id)->all();
        $allIndicatorsEvaluated = !empty($activeIndicatorIds)
            && count(array_diff($activeIndicatorIds, $evaluatedIndicatorIds)) === 0;

        $participant = DB::table('participant')
            ->where('classroom_id', $classroomId)
            ->where('person_id', $personId)
            ->first(['id', 'score', 'recover_score']);

        // No se calcula promedio final si al menos un indicador activo está totalmente vacío.
        if (!empty($activeIndicatorIds) && !$allIndicatorsEvaluated) {
            if ($participant) {
                DB::table('participant')
                    ->where('id', $participant->id)
                    ->update([
                        'score' => 0.00,
                        'recover_score' => null,
                        'updated_at' => $now,
                    ]);
            }
            return 0.0;
        }

        $baseFinal = self::calculateBaseFinal($classroomId, $personId);

        if ($baseFinal === null) {
            if ($hadCapacityNotesBefore && $participant) {
                DB::table('participant')
                    ->where('id', $participant->id)
                    ->update([
                        'score' => 0.00,
                        'recover_score' => null,
                        'updated_at' => $now,
                    ]);
                return 0.0;
            }
            return (float) ($participant->score ?? 0);
        }

        $recoverScore = ($participant && $participant->recover_score !== null)
            ? self::round($participant->recover_score)
            : null;

        // La evaluación de recuperación de fin de curso solo aplica si el promedio
        // base está entre 10 y < 13; cuando existe, reemplaza a todas las demás notas.
        if (self::isRecoveryEligible($baseFinal)) {
            $final = $recoverScore !== null ? $recoverScore : $baseFinal;
        } else {
            $recoverScore = null;
            $final = $baseFinal;
        }

        if ($participant) {
            DB::table('participant')
                ->where('id', $participant->id)
                ->update([
                    'score' => $final,
                    'recover_score' => $recoverScore,
                    'updated_at' => $now,
                ]);
        }

        return (float) $final;
    }

    private static function removeStale(int $classroomId, int $personId, array $indicatorIds, array $capacityIds): void
    {
        DB::table('student_indicator')
            ->where('person_id', $personId)
            ->whereIn('indicator_id', DB::table('indicator')
                ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
                ->where('capacity.classroom_id', $classroomId)
                ->select('indicator.id'))
            ->when(!empty($indicatorIds), fn ($q) => $q->whereNotIn('indicator_id', $indicatorIds))
            ->delete();

        DB::table('student_capacity')
            ->where('person_id', $personId)
            ->whereIn('capacity_id', DB::table('capacity')
                ->where('classroom_id', $classroomId)
                ->select('id'))
            ->when(!empty($capacityIds), fn ($q) => $q->whereNotIn('capacity_id', $capacityIds))
            ->delete();
    }

    public static function round($value): float
    {
        return $value === null ? 0.0 : round((float) $value, 2);
    }
}
