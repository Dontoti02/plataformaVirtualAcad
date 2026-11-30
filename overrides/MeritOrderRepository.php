<?php

namespace Modules\Tenant\Modules\MeritOrder\Repositories;

use Illuminate\Http\Request;
use Modules\Tenant\Modules\Classroom\Models\Participant;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\MeritOrder\Helpers\MeritOrderHelper;
use Modules\Tenant\Modules\User\Helpers\RolHelper;

class MeritOrderRepository
{
    public static function filters()
    {
        $periods = Period::select()
            ->orderBy('name', 'desc')
            ->get();

        $study_programs = StudyProgram::select('id', 'name')
            ->orderBy('name', 'asc')
            ->get();

        $cycles = Cycle::select('id', 'name')
            ->orderByRaw("FIELD(name, 'I','II','III','IV','V','VI','VII','VIII','IX','X'), id ASC")
            ->get();

        return [
            'periods'        => $periods,
            'study_programs' => $study_programs,
            'cycles'         => $cycles,
        ];
    }

    public static function list(Request $request)
    {
        RolHelper::validateSecretaryOrAdminAccess();
        MeritOrderHelper::validateListRequest($request);

        $query = Participant::selectRaw("
            person.id,
            person.document_number,
            person.names,
            GROUP_CONCAT(DISTINCT study_program.name ORDER BY study_program.name SEPARATOR ', ') AS study_program,
            GROUP_CONCAT(DISTINCT cycle.name ORDER BY FIELD(cycle.name, 'I','II','III','IV','V','VI','VII','VIII','IX','X') SEPARATOR ', ') AS cycle_name,
            COUNT(participant.id) AS courses_count,
            CAST((ROUND(SUM(participant.score) / COUNT(participant.id), 2)) AS FLOAT) AS semester_average
            ")
            ->join('person', 'participant.person_id', 'person.id')
            ->join('classroom', 'participant.classroom_id', 'classroom.id')
            ->join('course', 'classroom.course_id', 'course.id')
            ->join('study_program', 'course.study_program_id', 'study_program.id')
            ->join('cycle', 'course.cycle_id', 'cycle.id')
            ->whereNull('participant.deleted_at')
            ->whereNull('person.deleted_at')
            ->whereNull('classroom.deleted_at')
            ->whereNull('course.deleted_at')
            ->where('classroom.period_id', (int) $request->period_id);

        if ($request->filled('study_program_id')) {
            $query->where('course.study_program_id', (int) $request->study_program_id);
        }

        if ($request->filled('cycle_id')) {
            $query->where('course.cycle_id', (int) $request->cycle_id);
        }

        $select = $query
            ->groupBy('person.id', 'person.document_number', 'person.names')
            ->orderBy('semester_average', 'desc')
            ->orderBy('courses_count', 'desc')
            ->orderBy('person.names', 'asc')
            ->get();

        $total = $select->count();
        $decimoLimit = max(1, (int) floor($total / 10));
        $tercioLimit = max(1, (int) floor($total / 3));
        $medioLimit = max(1, (int) floor($total / 2));
        $topAverage = $total > 0 ? (float) $select->first()->semester_average : 0.0;

        $select->each(function ($item, $key) use ($decimoLimit, $tercioLimit, $medioLimit, $topAverage) {
            $order = $key + 1;
            $item->order = $order;
            $item->courses_count = (int) $item->courses_count;
            $item->semester_average = (float) $item->semester_average;

            if ($order === 1) {
                $item->merit_label = '1° Puesto';
            } elseif ((float) $item->semester_average === $topAverage && $topAverage > 0) {
                $item->merit_label = '1° Puesto (Empate)';
            } elseif ($order <= $decimoLimit) {
                $item->merit_label = 'Décimo Superior';
            } elseif ($order <= $tercioLimit) {
                $item->merit_label = 'Tercio Superior';
            } elseif ($order <= $medioLimit) {
                $item->merit_label = 'Medio Superior';
            } else {
                $item->merit_label = 'Regular';
            }
        });

        return $select;
    }

    public static function exportData(Request $request): array
    {
        $fullList = self::list($request);

        $period = Period::findOrFail((int) $request->period_id);
        $studyProgram = $request->filled('study_program_id')
            ? StudyProgram::findOrFail((int) $request->study_program_id)
            : null;
        $cycle = $request->filled('cycle_id') ? Cycle::find((int) $request->cycle_id) : null;

        $segment = strtolower(trim((string) ($request->segment ?? 'todos')));
        if (!in_array($segment, ['todos', 'medio', 'tercio', 'decimo'], true)) {
            $segment = 'todos';
        }

        $total = $fullList->count();
        $segmented = $fullList;
        if ($total > 0) {
            switch ($segment) {
                case 'decimo':
                    $segmented = $fullList->slice(0, max(1, (int) floor($total / 10)))->values();
                    break;
                case 'tercio':
                    $segmented = $fullList->slice(0, max(1, (int) floor($total / 3)))->values();
                    break;
                case 'medio':
                    $segmented = $fullList->slice(0, max(1, (int) floor($total / 2)))->values();
                    break;
            }
        }

        $search = trim((string) ($request->search ?? ''));
        if ($search !== '') {
            $needle = mb_strtolower($search, 'UTF-8');
            $segmented = $segmented->filter(function ($item) use ($needle) {
                $nameMatch = mb_strpos(mb_strtolower((string) $item->names, 'UTF-8'), $needle) !== false;
                $dniMatch = mb_strpos(mb_strtolower((string) ($item->document_number ?? ''), 'UTF-8'), $needle) !== false;
                $progMatch = mb_strpos(mb_strtolower((string) ($item->study_program ?? ''), 'UTF-8'), $needle) !== false;
                return $nameMatch || $dniMatch || $progMatch;
            })->values();
        }

        $segmentLabels = [
            'todos'  => 'Todos los estudiantes',
            'medio'  => 'Medio Superior',
            'tercio' => 'Tercio Superior',
            'decimo' => 'Décimo Superior',
        ];

        $firstPlaceItem = $fullList->first();
        $firstPlaceText = 'Sin registros calificados';
        if ($firstPlaceItem) {
            $topAvg = (float) $firstPlaceItem->semester_average;
            $winners = $fullList->filter(fn ($i) => (float) $i->semester_average === $topAvg)->values();
            if ($winners->count() === 1) {
                $firstPlaceText = sprintf(
                    '%s (DNI: %s) — Promedio: %s',
                    $firstPlaceItem->names,
                    $firstPlaceItem->document_number ?: '-',
                    number_format($topAvg, 2, '.', '')
                );
            } else {
                $parts = $winners->map(fn ($w) => sprintf('%s (DNI: %s)', $w->names, $w->document_number ?: '-'))->all();
                $firstPlaceText = sprintf(
                    'Empate (%s): %s',
                    number_format($topAvg, 2, '.', ''),
                    implode(' / ', $parts)
                );
            }
        }

        $rows = $segmented->map(function ($item) {
            return [
                'order'            => (int) $item->order,
                'document_number'  => (string) ($item->document_number ?? '-'),
                'names'            => (string) $item->names,
                'study_program'    => (string) ($item->study_program ?? '-'),
                'cycle_name'       => (string) ($item->cycle_name ?: '-'),
                'courses_count'    => (int) $item->courses_count,
                'semester_average' => (float) $item->semester_average,
                'merit_label'      => (string) ($item->merit_label ?? 'Regular'),
            ];
        })->all();

        return [
            'period'          => $period,
            'study_program'   => $studyProgram,
            'all_programs'    => $studyProgram === null,
            'cycle'           => $cycle,
            'cycle_label'     => $cycle ? ('Ciclo ' . $cycle->name) : 'Todos los ciclos',
            'segment'         => $segment,
            'segment_label'   => $segmentLabels[$segment],
            'search'          => $search,
            'total_ranked'    => $total,
            'first_place'     => $firstPlaceItem,
            'first_place_text'=> $firstPlaceText,
            'rows'            => $rows,
        ];
    }
}
