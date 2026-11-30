<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\User\Helpers\RolHelper;

class DpiConfigRepository
{
    public const DEFAULT_CLASSES = 16;
    public const DEFAULT_DPI_PERCENTAGE = 30.0;
    public const DEFAULT_RISK_PERCENTAGE = 20.0;

    private const CYCLE_ORDER_SQL = "FIELD(cycle.name, 'I','II','III','IV','V','VI','VII','VIII','IX','X')";

    public static function minAbsencesForThreshold(int $totalClasses, float $percentage): int
    {
        if ($totalClasses <= 0 || $percentage <= 0) {
            return 0;
        }
        return max(1, (int) ceil((($totalClasses * $percentage) / 100) - 1e-9));
    }

    public static function buildRuleMetrics(int $totalClasses, float $dpiPct, float $riskPct): array
    {
        $totalClasses = max(1, $totalClasses);
        $dpiPct = max(1.0, min(100.0, round($dpiPct, 2)));
        $riskPct = max(0.0, min($dpiPct, round($riskPct, 2)));

        $dpiMin = self::minAbsencesForThreshold($totalClasses, $dpiPct);
        $riskMin = $riskPct > 0 && $riskPct < $dpiPct
            ? self::minAbsencesForThreshold($totalClasses, $riskPct)
            : $dpiMin;

        return [
            'total_classes' => $totalClasses,
            'dpi_percentage' => $dpiPct,
            'risk_percentage' => $riskPct,
            'dpi_min_absences' => $dpiMin,
            'risk_min_absences' => $riskMin,
        ];
    }

    public static function evaluateStudentStatus(int $absence, int $totalMarked, array $config): array
    {
        $totalClasses = max(1, (int) ($config['total_classes'] ?? self::DEFAULT_CLASSES));
        $dpiThreshold = (float) ($config['dpi_percentage'] ?? self::DEFAULT_DPI_PERCENTAGE);
        $riskThreshold = (float) ($config['risk_percentage'] ?? self::DEFAULT_RISK_PERCENTAGE);

        if ($totalMarked <= 0) {
            return [
                'absence_percentage' => 0.0,
                'is_dpi' => false,
                'is_risk' => false,
                'condition' => '-',
            ];
        }

        $exactPct = round(($absence * 100) / $totalClasses, 4);
        $absencePercentage = round(($absence * 100) / $totalClasses, 1);
        $isDpi = $exactPct >= $dpiThreshold;
        $isRisk = !$isDpi && $riskThreshold > 0 && $exactPct >= $riskThreshold;

        $condition = $isDpi
            ? 'DESAPROBADO (DPI)'
            : ($isRisk ? 'EN RIESGO' : 'REGULAR');

        return [
            'absence_percentage' => $absencePercentage,
            'is_dpi' => $isDpi,
            'is_risk' => $isRisk,
            'condition' => $condition,
        ];
    }

    public static function resolveClassroomConfig(int $classroomId, ?int $studyProgramId = null): array
    {
        if ($studyProgramId === null) {
            $studyProgramId = DB::table('classroom')
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->where('classroom.id', $classroomId)
                ->value('course.study_program_id');
            $studyProgramId = $studyProgramId !== null ? (int) $studyProgramId : null;
        }

        $spCfg = $studyProgramId !== null
            ? DB::table('study_program_dpi_config')->where('study_program_id', $studyProgramId)->first()
            : null;
        $roomCfg = DB::table('classroom_dpi_config')->where('classroom_id', $classroomId)->first();

        $totalClasses = $roomCfg
            ? (int) $roomCfg->total_classes
            : ($spCfg ? (int) $spCfg->default_classes : self::DEFAULT_CLASSES);

        $dpiPct = $spCfg ? (float) $spCfg->dpi_percentage : self::DEFAULT_DPI_PERCENTAGE;
        $riskPct = $spCfg ? (float) $spCfg->risk_percentage : self::DEFAULT_RISK_PERCENTAGE;

        $metrics = self::buildRuleMetrics($totalClasses, $dpiPct, $riskPct);
        $metrics['has_classroom_override'] = $roomCfg !== null;
        $metrics['study_program_id'] = $studyProgramId;

        return $metrics;
    }

    /**
     * @param array<int> $classroomIds
     * @param array<int,int> $classroomProgramMap [classroom_id => study_program_id]
     * @return array<int,array>
     */
    public static function resolveClassroomConfigsBulk(array $classroomIds, array $classroomProgramMap): array
    {
        if (empty($classroomIds)) {
            return [];
        }

        $programIds = array_values(array_unique(array_filter($classroomProgramMap)));
        $spConfigs = !empty($programIds)
            ? DB::table('study_program_dpi_config')->whereIn('study_program_id', $programIds)->get()->keyBy('study_program_id')
            : collect();
        $roomConfigs = DB::table('classroom_dpi_config')->whereIn('classroom_id', $classroomIds)->get()->keyBy('classroom_id');

        $out = [];
        foreach ($classroomIds as $cid) {
            $cid = (int) $cid;
            $spId = $classroomProgramMap[$cid] ?? null;
            $spCfg = $spId !== null ? $spConfigs->get($spId) : null;
            $roomCfg = $roomConfigs->get($cid);

            $totalClasses = $roomCfg
                ? (int) $roomCfg->total_classes
                : ($spCfg ? (int) $spCfg->default_classes : self::DEFAULT_CLASSES);
            $dpiPct = $spCfg ? (float) $spCfg->dpi_percentage : self::DEFAULT_DPI_PERCENTAGE;
            $riskPct = $spCfg ? (float) $spCfg->risk_percentage : self::DEFAULT_RISK_PERCENTAGE;

            $metrics = self::buildRuleMetrics($totalClasses, $dpiPct, $riskPct);
            $metrics['has_classroom_override'] = $roomCfg !== null;
            $metrics['study_program_id'] = $spId;
            $out[$cid] = $metrics;
        }

        return $out;
    }

    public static function index(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $periods = Period::select(['id', 'name', 'status'])
            ->orderBy('name', 'desc')
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'name' => $p->name,
                'status' => $p->status,
                'is_current' => $p->status === 'SIN TERMINO',
            ])
            ->values();

        $current = $periods->firstWhere('is_current', true) ?? $periods->first();
        $periodId = $request->filled('period_id')
            ? (int) $request->input('period_id')
            : ($current ? (int) $current['id'] : null);

        $cycles = Cycle::select(['id', 'name'])
            ->orderByRaw("FIELD(name, 'I','II','III','IV','V','VI','VII','VIII','IX','X'), id ASC")
            ->get()
            ->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->name])
            ->values();

        $spConfigs = DB::table('study_program_dpi_config')->get()->keyBy('study_program_id');
        $spRoomCounts = $periodId
            ? DB::table('classroom')
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->where('classroom.period_id', $periodId)
                ->whereNull('classroom.deleted_at')
                ->whereNull('course.deleted_at')
                ->selectRaw('course.study_program_id, COUNT(classroom.id) as cnt')
                ->groupBy('course.study_program_id')
                ->pluck('cnt', 'study_program_id')
                ->all()
            : [];

        $programs = StudyProgram::select(['id', 'name'])
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($sp) use ($spConfigs, $spRoomCounts) {
                $cfg = $spConfigs->get($sp->id);
                $dpiPct = $cfg ? (float) $cfg->dpi_percentage : self::DEFAULT_DPI_PERCENTAGE;
                $riskPct = $cfg ? (float) $cfg->risk_percentage : self::DEFAULT_RISK_PERCENTAGE;
                $defClasses = $cfg ? (int) $cfg->default_classes : self::DEFAULT_CLASSES;
                $metrics = self::buildRuleMetrics($defClasses, $dpiPct, $riskPct);

                return [
                    'study_program_id' => (int) $sp->id,
                    'name' => $sp->name,
                    'dpi_percentage' => $metrics['dpi_percentage'],
                    'risk_percentage' => $metrics['risk_percentage'],
                    'default_classes' => $metrics['total_classes'],
                    'dpi_min_absences' => $metrics['dpi_min_absences'],
                    'risk_min_absences' => $metrics['risk_min_absences'],
                    'classrooms_count' => (int) ($spRoomCounts[$sp->id] ?? 0),
                ];
            })
            ->values();

        $classroomsList = [];
        if ($periodId) {
            $query = DB::table('classroom')
                ->select([
                    'classroom.id as classroom_id',
                    'study_program.id as study_program_id',
                    'study_program.name as study_program',
                    'course.id as course_id',
                    'course.name as course',
                    'cycle.id as cycle_id',
                    'cycle.name as cycle',
                    'shift.name as shift',
                    'section.name as section',
                    'person.names as teacher_name',
                ])
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->join('study_program', 'course.study_program_id', '=', 'study_program.id')
                ->join('cycle', 'course.cycle_id', '=', 'cycle.id')
                ->join('shift', 'classroom.shift_id', '=', 'shift.id')
                ->join('section', 'classroom.section_id', '=', 'section.id')
                ->leftJoin('teacher', 'classroom.id', '=', 'teacher.classroom_id')
                ->leftJoin('person', function ($join) {
                    $join->on('teacher.person_id', '=', 'person.id')
                        ->whereNull('person.deleted_at');
                })
                ->where('classroom.period_id', $periodId)
                ->whereNull('classroom.deleted_at')
                ->whereNull('course.deleted_at')
                ->whereNull('study_program.deleted_at');

            if ($request->filled('study_program_id')) {
                $query->where('study_program.id', (int) $request->input('study_program_id'));
            }
            if ($request->filled('cycle_id')) {
                $query->where('cycle.id', (int) $request->input('cycle_id'));
            }

            $rows = $query
                ->orderBy('study_program.name', 'asc')
                ->orderByRaw(self::CYCLE_ORDER_SQL . ' ASC')
                ->orderBy('course.name', 'asc')
                ->orderBy('section.name', 'asc')
                ->get();

            $dedup = [];
            $progMap = [];
            foreach ($rows as $row) {
                $cid = (int) $row->classroom_id;
                if (!isset($dedup[$cid])) {
                    $dedup[$cid] = $row;
                    $progMap[$cid] = (int) $row->study_program_id;
                }
            }

            $ids = array_keys($dedup);
            $configsMap = self::resolveClassroomConfigsBulk($ids, $progMap);
            $sessionsMap = !empty($ids)
                ? DB::table('assistance')
                    ->selectRaw('classroom_id, COUNT(DISTINCT DATE(created_at)) as cnt')
                    ->whereIn('classroom_id', $ids)
                    ->whereNull('deleted_at')
                    ->groupBy('classroom_id')
                    ->pluck('cnt', 'classroom_id')
                    ->all()
                : [];

            $search = mb_strtolower(trim((string) $request->input('search', '')), 'UTF-8');

            foreach ($dedup as $cid => $row) {
                if ($search !== '') {
                    $haystack = mb_strtolower(
                        implode(' ', [
                            $row->study_program,
                            $row->course,
                            $row->cycle,
                            $row->shift,
                            $row->section,
                            $row->teacher_name ?? '',
                        ]),
                        'UTF-8'
                    );
                    if (mb_strpos($haystack, $search) === false) {
                        continue;
                    }
                }

                $cfg = $configsMap[$cid];
                $classroomsList[] = [
                    'classroom_id' => $cid,
                    'study_program_id' => (int) $row->study_program_id,
                    'study_program' => $row->study_program,
                    'course_id' => (int) $row->course_id,
                    'course' => $row->course,
                    'cycle_id' => (int) $row->cycle_id,
                    'cycle' => $row->cycle,
                    'shift' => $row->shift,
                    'section' => $row->section,
                    'teacher_name' => $row->teacher_name ?: null,
                    'sessions_marked' => (int) ($sessionsMap[$cid] ?? 0),
                    'total_classes' => $cfg['total_classes'],
                    'has_classroom_override' => $cfg['has_classroom_override'],
                    'dpi_percentage' => $cfg['dpi_percentage'],
                    'risk_percentage' => $cfg['risk_percentage'],
                    'dpi_min_absences' => $cfg['dpi_min_absences'],
                    'risk_min_absences' => $cfg['risk_min_absences'],
                ];
            }
        }

        return [
            'current_period_id' => $periodId,
            'periods' => $periods,
            'cycles' => $cycles,
            'programs' => $programs,
            'classrooms' => $classroomsList,
        ];
    }

    public static function savePrograms(Request $request): string
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $items = $request->has('programs')
            ? $request->input('programs')
            : [$request->only(['study_program_id', 'dpi_percentage', 'risk_percentage', 'default_classes'])];

        $validator = Validator::make(['programs' => $items], [
            'programs' => 'required|array|min:1',
            'programs.*.study_program_id' => 'required|integer|exists:study_program,id',
            'programs.*.dpi_percentage' => 'required|numeric|min:1|max:100',
            'programs.*.risk_percentage' => 'required|numeric|min:0|max:100|lte:programs.*.dpi_percentage',
            'programs.*.default_classes' => 'required|integer|min:1|max:200',
        ], [
            'programs.*.risk_percentage.lte' => 'El porcentaje de riesgo no puede ser mayor que el límite DPI.',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $now = Carbon::now();
        $rows = [];
        foreach ($items as $it) {
            $rows[] = [
                'study_program_id' => (int) $it['study_program_id'],
                'dpi_percentage' => round((float) $it['dpi_percentage'], 2),
                'risk_percentage' => round((float) $it['risk_percentage'], 2),
                'default_classes' => (int) $it['default_classes'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('study_program_dpi_config')->upsert(
            $rows,
            ['study_program_id'],
            ['dpi_percentage', 'risk_percentage', 'default_classes', 'updated_at']
        );

        return 'Configuración de porcentajes DPI por programa guardada correctamente';
    }

    public static function saveClassrooms(Request $request): array
    {
        RolHelper::validateSecretaryOrAdminAccess();

        $now = Carbon::now();

        if ($request->has('items')) {
            $validator = Validator::make($request->all(), [
                'items' => 'required|array|min:1',
                'items.*.classroom_id' => 'required|integer|exists:classroom,id',
                'items.*.total_classes' => 'required|integer|min:1|max:200',
            ]);
            if ($validator->fails()) {
                throw new Exception($validator->errors()->first());
            }

            $rows = [];
            foreach ($request->input('items') as $it) {
                $rows[] = [
                    'classroom_id' => (int) $it['classroom_id'],
                    'total_classes' => (int) $it['total_classes'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('classroom_dpi_config')->upsert(
                $rows,
                ['classroom_id'],
                ['total_classes', 'updated_at']
            );

            return [
                'updated_count' => count($rows),
                'message' => 'Cantidad de clases actualizada correctamente',
            ];
        }

        $validator = Validator::make($request->all(), [
            'period_id' => 'required|integer|exists:period,id',
            'total_classes' => 'required|integer|min:1|max:200',
            'study_program_id' => 'nullable|integer|exists:study_program,id',
            'cycle_id' => 'nullable|integer|exists:cycle,id',
            'classroom_ids' => 'nullable|array',
            'classroom_ids.*' => 'integer|exists:classroom,id',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $totalClasses = (int) $request->input('total_classes');
        $targetIds = $request->input('classroom_ids');

        if (empty($targetIds)) {
            $q = DB::table('classroom')
                ->join('course', 'classroom.course_id', '=', 'course.id')
                ->where('classroom.period_id', (int) $request->input('period_id'))
                ->whereNull('classroom.deleted_at')
                ->whereNull('course.deleted_at');

            if ($request->filled('study_program_id')) {
                $q->where('course.study_program_id', (int) $request->input('study_program_id'));
            }
            if ($request->filled('cycle_id')) {
                $q->where('course.cycle_id', (int) $request->input('cycle_id'));
            }
            $targetIds = $q->pluck('classroom.id')->all();
        }

        $targetIds = array_values(array_unique(array_map('intval', $targetIds)));
        if (empty($targetIds)) {
            throw new Exception('No hay unidades didácticas que coincidan para asignar clases.');
        }

        $rows = array_map(fn ($cid) => [
            'classroom_id' => $cid,
            'total_classes' => $totalClasses,
            'created_at' => $now,
            'updated_at' => $now,
        ], $targetIds);

        DB::table('classroom_dpi_config')->upsert(
            $rows,
            ['classroom_id'],
            ['total_classes', 'updated_at']
        );

        return [
            'updated_count' => count($rows),
            'message' => sprintf('Se asignaron %d clases a %d unidad(es) didáctica(s)', $totalClasses, count($rows)),
        ];
    }
}
