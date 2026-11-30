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
    public static function recalculate(int $classroomId, int $personId): float
    {
        CapacityRepository::ensureGradeFieldTables();

        $now = now();

        $answers = DB::table('answer')
            ->join('content', 'answer.content_id', '=', 'content.id')
            ->join('content_group', 'content.content_group_id', '=', 'content_group.id')
            ->join('indicator', 'content.indicator_id', '=', 'indicator.id')
            ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
            ->where('content_group.classroom_id', $classroomId)
            ->where('capacity.classroom_id', $classroomId)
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
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['person_id', 'capacity_id'],
                ['score', 'score_by_weight', 'updated_at'],
            );

            if ($score < 10.0 || $score >= 13.0) {
                DB::table('student_capacity')
                    ->where('person_id', $personId)
                    ->where('capacity_id', $capacityId)
                    ->whereNotNull('recover_score')
                    ->update([
                        'recover_score' => null,
                        'updated_at' => $now,
                    ]);
            }
        }

        $hadCapacityNotesBefore = DB::table('student_capacity')
            ->where('person_id', $personId)
            ->whereIn('capacity_id', DB::table('capacity')
                ->where('classroom_id', $classroomId)
                ->select('id'))
            ->exists();

        self::removeStale($classroomId, $personId, $indicatorScores->keys()->all(), $capacityScores->keys()->all());

        $participant = Participant::query()
            ->where('classroom_id', $classroomId)
            ->where('person_id', $personId)
            ->first();

        $activeCapacityIds = DB::table('student_capacity')
            ->join('capacity', 'student_capacity.capacity_id', '=', 'capacity.id')
            ->where('capacity.classroom_id', $classroomId)
            ->where('student_capacity.person_id', $personId)
            ->pluck('capacity.id');

        if ($activeCapacityIds->isEmpty()) {
            if ($hadCapacityNotesBefore && $participant) {
                $participant->update(['score' => 0]);
                return 0.0;
            }
            return (float) ($participant?->score ?? 0);
        }

        $final = DB::table('student_capacity')
            ->where('person_id', $personId)
            ->whereIn('capacity_id', $activeCapacityIds)
            ->avg(DB::raw('COALESCE(recover_score, score)'));

        $final = self::round($final);

        $participant?->update(['score' => $final]);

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
            ->whereNull('recover_score')
            ->delete();
    }

    public static function round($value): float
    {
        return $value === null ? 0.0 : round((float) $value, 2);
    }
}
