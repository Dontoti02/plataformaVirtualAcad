<?php

namespace Modules\Tenant\Modules\Classroom\Repositories;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\Classroom\Helpers\CapacityHelper;
use Modules\Tenant\Modules\Classroom\Helpers\ClassroomHelper;
use Modules\Tenant\Modules\Classroom\Models\Capacity;
use Modules\Tenant\Modules\Classroom\Models\Classroom;
use Modules\Tenant\Modules\Classroom\Models\ContentGroup;
use Modules\Tenant\Modules\Classroom\Models\Indicator;
use Modules\Tenant\Modules\File\Repositories\FileRepository;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\Management\Helpers\StudyProgramHelper;
use Modules\Tenant\Modules\Management\Models\Period;
use Modules\Tenant\Modules\User\Enums\RolTenant;
use Modules\Tenant\Modules\User\Helpers\RolHelper;
use Modules\Tenant\Modules\User\Models\User;

/**
 * Capacidades e indicadores de una clase. Mismas operaciones y respuestas que
 * la línea actual (Packages/Capacity), para que su frontend sirva aquí.
 *
 * En vez de «clase cerrada» (que esta línea no tiene) se bloquea cuando el
 * periodo de la clase ha terminado, como hacían las competencias.
 */
class CapacityRepository
{
    private static array $gradeFieldTablesEnsuredByDb = [];

    public static function list(int $classroomId)
    {
        Classroom::byKey('id', $classroomId);

        self::authorize($classroomId, false);
        self::ensureGradeFieldTables();

        $capacities = Capacity::query()
            ->with(['indicators' => fn ($query) => $query->orderBy('order', 'asc')])
            ->where('classroom_id', $classroomId)
            ->orderBy('order', 'asc')
            ->get();

        $indicatorIds = $capacities->pluck('indicators')->flatten()->pluck('id')->all();
        self::ensureDefaultGradeFieldsForIndicators($indicatorIds);

        return self::attachGradeFields($capacities);
    }

    public static function create(Request $request)
    {
        CapacityHelper::validateCreateOrUpdateRequest($request);

        $classroomId = (int) $request->input('classroom_id');
        $name = trim($request->input('name'));

        self::authorizeChange($classroomId);
        self::validateUniqueName($classroomId, $name);

        return Capacity::create([
            'classroom_id' => $classroomId,
            'name' => $name,
            'order' => self::nextCapacityOrder($classroomId),
        ]);
    }

    public static function createWithIndicators(Request $request)
    {
        CapacityHelper::validateSaveRequest($request);

        $classroomId = (int) $request->input('classroom_id');
        $name = trim($request->input('name'));
        $indicators = array_values($request->input('indicators'));

        self::authorizeChange($classroomId);
        self::ensureGradeFieldTables();
        self::validateUniqueName($classroomId, $name);

        $capacity = Capacity::create([
            'classroom_id' => $classroomId,
            'name' => $name,
            'order' => self::nextCapacityOrder($classroomId),
        ]);

        foreach ($indicators as $index => $indicator) {
            $createdInd = Indicator::create([
                'capacity_id' => $capacity->id,
                'name' => trim($indicator['name']),
                'order' => $index + 1,
            ]);
            if (array_key_exists('grade_fields', $indicator) && is_array($indicator['grade_fields'])) {
                self::syncIndicatorGradeFields($createdInd->id, $indicator['grade_fields']);
            } else {
                self::ensureDefaultGradeFieldsForIndicators([$createdInd->id]);
            }
        }

        if ($request->boolean('sync_siblings', false)) {
            self::syncOpenSiblingClassrooms($classroomId);
        }

        $capacity->load(['indicators' => fn ($query) => $query->orderBy('order', 'asc')]);
        return self::attachGradeFields(collect([$capacity]))->first();
    }

    public static function update(int $id, Request $request)
    {
        $capacity = Capacity::byKey('id', $id);

        CapacityHelper::validateCreateOrUpdateRequest($request);

        $name = trim($request->input('name'));

        self::authorizeChange($capacity->classroom_id);
        self::validateUniqueName($capacity->classroom_id, $name, $id);

        $capacity->update(['name' => $name]);

        return $capacity;
    }

    public static function updateWithIndicators(int $id, Request $request)
    {
        $capacity = Capacity::byKey('id', $id);

        CapacityHelper::validateSaveRequest($request, true);

        $name = trim($request->input('name'));
        $indicators = array_values($request->input('indicators'));

        self::authorizeChange($capacity->classroom_id);
        self::ensureGradeFieldTables();
        self::validateUniqueName($capacity->classroom_id, $name, $id);

        $capacity->update(['name' => $name]);

        $currentIndicators = Indicator::query()
            ->where('capacity_id', $id)
            ->get()
            ->keyBy('id');

        $keptIds = [];

        foreach ($indicators as $index => $indicator) {
            $indicatorId = isset($indicator['id']) ? (int) $indicator['id'] : null;
            $indicatorName = trim($indicator['name']);
            $order = $index + 1;
            $hasFieldsPayload = array_key_exists('grade_fields', $indicator) && is_array($indicator['grade_fields']);

            if ($indicatorId === null) {
                $createdInd = Indicator::create([
                    'capacity_id' => $id,
                    'name' => $indicatorName,
                    'order' => $order,
                ]);
                if ($hasFieldsPayload) {
                    self::syncIndicatorGradeFields($createdInd->id, $indicator['grade_fields']);
                } else {
                    self::ensureDefaultGradeFieldsForIndicators([$createdInd->id]);
                }

                continue;
            }

            if (!$currentIndicators->has($indicatorId)) {
                throw new Exception('El indicador que intentas actualizar no pertenece a esta capacidad.');
            }

            $currentIndicators->get($indicatorId)->update([
                'name' => $indicatorName,
                'order' => $order,
            ]);

            if ($hasFieldsPayload) {
                self::syncIndicatorGradeFields($indicatorId, $indicator['grade_fields']);
            }

            $keptIds[] = $indicatorId;
        }

        $removedIndicators = $currentIndicators->reject(fn ($item) => in_array($item->id, $keptIds));

        foreach ($removedIndicators as $indicator) {
            self::validateIndicatorRemovable($indicator, '"' . $indicator->name . '" ');
            $indicator->delete();
        }

        if ($request->boolean('sync_siblings', false)) {
            self::syncOpenSiblingClassrooms((int) $capacity->classroom_id);
        }

        $capacity->load(['indicators' => fn ($query) => $query->orderBy('order', 'asc')]);
        return self::attachGradeFields(collect([$capacity]))->first();
    }

    public static function sort(int $id, int $position)
    {
        $capacity = Capacity::byKey('id', $id);

        self::authorizeChange($capacity->classroom_id);

        $capacities = Capacity::query()
            ->where('classroom_id', $capacity->classroom_id)
            ->orderBy('order', 'asc')
            ->get();

        self::reorder($capacities, $capacity, $position);

        return 'Capacidad reordenada correctamente.';
    }

    public static function delete(int $id)
    {
        $capacity = Capacity::byKey('id', $id);

        self::authorizeChange($capacity->classroom_id);

        if ($capacity->studentCapacities()->exists()) {
            throw new Exception('No se puede eliminar una capacidad que tiene capacidades de estudiantes asociadas.');
        }

        $indicators = $capacity->indicators()->get();
        foreach ($indicators as $indicator) {
            self::validateIndicatorRemovable($indicator, '"' . $indicator->name . '" ');
        }

        foreach ($indicators as $indicator) {
            $indicator->delete();
        }

        $classroomId = $capacity->classroom_id;
        $capacity->delete();

        $remaining = Capacity::query()
            ->where('classroom_id', $classroomId)
            ->orderBy('order', 'asc')
            ->get();

        foreach ($remaining as $index => $item) {
            if ((int) $item->order !== $index + 1) {
                $item->update(['order' => $index + 1]);
            }
        }

        return 'Capacidad eliminada correctamente.';
    }

    public static function createIndicator(Request $request)
    {
        CapacityHelper::validateCreateOrUpdateIndicatorRequest($request);

        $capacity = Capacity::byKey('id', (int) $request->input('capacity_id'));
        $name = trim($request->input('name'));

        self::authorizeChange($capacity->classroom_id);
        self::ensureGradeFieldTables();
        self::validateUniqueIndicatorName($capacity->id, $name);

        $lastOrder = Indicator::query()
            ->where('capacity_id', $capacity->id)
            ->max('order');

        $indicator = Indicator::create([
            'capacity_id' => $capacity->id,
            'name' => $name,
            'order' => $lastOrder ? $lastOrder + 1 : 1,
        ]);

        if ($request->has('grade_fields') && is_array($request->input('grade_fields'))) {
            self::syncIndicatorGradeFields($indicator->id, $request->input('grade_fields'));
        } else {
            self::ensureDefaultGradeFieldsForIndicators([$indicator->id]);
        }

        $fieldsMap = self::fetchGradeFieldsMap([$indicator->id]);
        $indicator->setAttribute('grade_fields', $fieldsMap[$indicator->id] ?? []);

        return $indicator;
    }

    public static function updateIndicator(int $id, Request $request)
    {
        $indicator = Indicator::byKey('id', $id);

        CapacityHelper::validateCreateOrUpdateIndicatorRequest($request);

        $name = trim($request->input('name'));

        self::authorizeChange($indicator->capacity->classroom_id);
        self::validateUniqueIndicatorName($indicator->capacity_id, $name, $id);

        $indicator->update(['name' => $name]);

        return $indicator;
    }

    public static function sortIndicator(int $id, int $position)
    {
        $indicator = Indicator::byKey('id', $id);

        self::authorizeChange($indicator->capacity->classroom_id);

        $indicators = Indicator::query()
            ->where('capacity_id', $indicator->capacity_id)
            ->orderBy('order', 'asc')
            ->get();

        self::reorder($indicators, $indicator, $position);

        return 'Indicador reordenado correctamente.';
    }

    public static function deleteIndicator(int $id)
    {
        $indicator = Indicator::byKey('id', $id);

        self::authorizeChange($indicator->capacity->classroom_id);
        self::validateIndicatorRemovable($indicator);

        // Una capacidad nunca se queda sin indicador: sin él no hay dónde
        // colgar tareas y evaluaciones.
        $remaining = Indicator::query()
            ->where('capacity_id', $indicator->capacity_id)
            ->where('id', '!=', $id)
            ->exists();

        if (!$remaining) {
            throw new Exception('Una capacidad debe tener al menos un indicador.');
        }

        $indicator->delete();

        return 'Indicador eliminado correctamente.';
    }

    /**
     * Filtros iniciales del módulo de Administración: periodos y programas de estudio.
     */
    public static function adminFilters()
    {
        RolHelper::validateAdminAccess();

        $current = PeriodHelper::current();

        return [
            'periods' => PeriodHelper::list(),
            'current_period_id' => $current ? $current->id : null,
            'study_programs' => StudyProgramHelper::list(),
        ];
    }

    /**
     * Lista las unidades didácticas (clases) de un programa de estudios en un periodo,
     * junto con su docente, estado de capacidades/indicadores y archivos del sílabo.
     */
    public static function adminClassroomsByProgram(Request $request)
    {
        RolHelper::validateAdminAccess();

        $validator = Validator::make($request->all(), [
            'period_id' => 'nullable|integer|exists:period,id',
            'study_program_id' => 'required|integer|exists:study_program,id',
            'cycle_id' => 'nullable|integer|exists:cycle,id',
            'search' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $period = $request->filled('period_id')
            ? Period::byKey('id', (int) $request->input('period_id'))
            : PeriodHelper::current();

        if (!$period) {
            throw new Exception('No se encontró un periodo académico disponible.');
        }

        $studyProgramId = (int) $request->input('study_program_id');
        $cycleId = $request->filled('cycle_id') ? (int) $request->input('cycle_id') : null;
        $search = trim((string) $request->input('search', ''));

        $availableCycles = self::cyclesForProgramPeriod($period->id, $studyProgramId);

        $rows = Classroom::query()
            ->select([
                'classroom.id as classroom_id',
                'classroom.course_id',
                'classroom.period_id',
                'course.name as course',
                'course.cycle_id',
                'cycle.name as cycle',
                'study_program.name as study_program',
                'section.name as section',
                'shift.name as shift',
                'person.names as teacher_name',
            ])
            ->join('course', 'course.id', '=', 'classroom.course_id')
            ->join('study_program', 'study_program.id', '=', 'course.study_program_id')
            ->join('cycle', 'cycle.id', '=', 'course.cycle_id')
            ->join('section', 'section.id', '=', 'classroom.section_id')
            ->join('shift', 'shift.id', '=', 'classroom.shift_id')
            ->leftJoin('teacher', 'teacher.classroom_id', '=', 'classroom.id')
            ->leftJoin('person', function ($join) {
                $join->on('person.id', '=', 'teacher.person_id')
                    ->whereNull('person.deleted_at');
            })
            ->where('classroom.period_id', $period->id)
            ->where('course.study_program_id', $studyProgramId)
            ->when($cycleId, fn ($query) => $query->where('course.cycle_id', $cycleId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('course.name', 'like', "%{$search}%")
                        ->orWhere('person.names', 'like', "%{$search}%")
                        ->orWhere('section.name', 'like', "%{$search}%")
                        ->orWhere('shift.name', 'like', "%{$search}%");
                });
            })
            ->get();

        $grouped = self::deduplicateClassroomRows($rows);
        $classroomIds = array_values(array_map(fn ($item) => $item['classroom_id'], $grouped));

        $capacityCounts = $classroomIds
            ? Capacity::query()
                ->selectRaw('classroom_id, COUNT(*) as cnt')
                ->whereIn('classroom_id', $classroomIds)
                ->groupBy('classroom_id')
                ->pluck('cnt', 'classroom_id')
            : collect();

        $indicatorCounts = $classroomIds
            ? Indicator::query()
                ->join('capacity', 'capacity.id', '=', 'indicator.capacity_id')
                ->selectRaw('capacity.classroom_id, COUNT(indicator.id) as cnt')
                ->whereIn('capacity.classroom_id', $classroomIds)
                ->groupBy('capacity.classroom_id')
                ->pluck('cnt', 'classroom_id')
            : collect();

        $courseIds = array_values(array_unique(array_map(fn ($item) => $item['course_id'], $grouped)));
        $siblingCounts = $courseIds
            ? Classroom::query()
                ->selectRaw('course_id, COUNT(*) as cnt')
                ->where('period_id', $period->id)
                ->whereIn('course_id', $courseIds)
                ->groupBy('course_id')
                ->pluck('cnt', 'course_id')
            : collect();

        $syllabusGroups = $classroomIds
            ? ContentGroup::query()
                ->with(['files' => fn ($query) => $query->select('id', 'fileable_type', 'fileable_id', 'name as uuid', 'url', 'metadata')])
                ->whereIn('classroom_id', $classroomIds)
                ->where('title', 'Sílabo')
                ->get()
                ->keyBy('classroom_id')
            : collect();

        self::ensureSyllabusReviewTable();
        $reviewsMap = $classroomIds
            ? DB::table('syllabus_review')
                ->leftJoin('user', 'user.id', '=', 'syllabus_review.reviewed_by')
                ->leftJoin('person', 'person.id', '=', 'user.person_id')
                ->whereIn('syllabus_review.classroom_id', $classroomIds)
                ->get([
                    'syllabus_review.classroom_id',
                    'syllabus_review.status',
                    'syllabus_review.observation',
                    'syllabus_review.reviewed_at',
                    'person.names as reviewer_name',
                ])
                ->keyBy('classroom_id')
            : collect();

        $isClosed = $period->status !== 'SIN TERMINO';
        $items = [];

        foreach ($grouped as $item) {
            $cid = $item['classroom_id'];
            $syllabusGroup = $syllabusGroups->get($cid);
            $files = [];
            if ($syllabusGroup) {
                foreach ($syllabusGroup->files as $file) {
                    $files[] = [
                        'id' => $file->id,
                        'uuid' => $file->uuid,
                        'url' => $file->url,
                        'metadata' => is_string($file->metadata) ? json_decode($file->metadata) : $file->metadata,
                    ];
                }
            }

            $rev = $reviewsMap->get($cid);
            $item['capacities_count'] = (int) ($capacityCounts->get($cid) ?? 0);
            $item['indicators_count'] = (int) ($indicatorCounts->get($cid) ?? 0);
            $item['sibling_count'] = (int) ($siblingCounts->get($item['course_id']) ?? 1);
            $item['period_closed'] = $isClosed;
            $item['syllabus_content_group_id'] = $syllabusGroup ? $syllabusGroup->id : null;
            $item['syllabus_files'] = $files;
            $item['syllabus_review'] = count($files) === 0
                ? [
                    'status' => 'missing',
                    'observation' => null,
                    'reviewer_name' => null,
                    'reviewed_at' => null,
                ]
                : [
                    'status' => $rev ? (string) $rev->status : 'pending',
                    'observation' => $rev?->observation,
                    'reviewer_name' => $rev?->reviewer_name,
                    'reviewed_at' => $rev?->reviewed_at,
                ];
            $items[] = $item;
        }

        usort($items, function ($a, $b) {
            $cycleCmp = self::cycleSortKey($a['cycle']) <=> self::cycleSortKey($b['cycle']);
            if ($cycleCmp !== 0) {
                return $cycleCmp;
            }
            $courseCmp = strcasecmp($a['course'], $b['course']);
            if ($courseCmp !== 0) {
                return $courseCmp;
            }
            $shiftCmp = strcasecmp($a['shift'], $b['shift']);
            return $shiftCmp !== 0 ? $shiftCmp : strcasecmp($a['section'], $b['section']);
        });

        return [
            'period' => [
                'id' => $period->id,
                'name' => $period->name,
                'status' => $period->status,
                'is_closed' => $isClosed,
            ],
            'cycles' => $availableCycles,
            'classrooms' => $items,
        ];
    }

    /**
     * Asegura la existencia del grupo de contenido Sílabo para poder adjuntar archivos desde Administración.
     */
    public static function adminEnsureSyllabusGroup(int $classroomId)
    {
        RolHelper::validateAdminAccess();
        Classroom::byKey('id', $classroomId);
        PeriodHelper::validateByClassroom($classroomId);

        $syllabus = ContentGroup::firstOrCreate([
            'classroom_id' => $classroomId,
            'title' => 'Sílabo',
        ]);

        return [
            'id' => $syllabus->id,
            'title' => $syllabus->title,
            'files' => $files = FileRepository::listByModel($syllabus),
            'review' => self::getSyllabusReviewForClassroom($classroomId, count($files) > 0),
        ];
    }

    public static function ensureSyllabusReviewTable(): void
    {
        if (Schema::hasTable('syllabus_review')) {
            return;
        }

        DB::statement("
            CREATE TABLE IF NOT EXISTS syllabus_review (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              classroom_id BIGINT UNSIGNED NOT NULL UNIQUE,
              status VARCHAR(20) NOT NULL DEFAULT 'pending',
              observation TEXT NULL,
              reviewed_by BIGINT UNSIGNED NULL,
              reviewed_at DATETIME NULL,
              created_at DATETIME NULL,
              updated_at DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public static function getSyllabusReviewForClassroom(int $classroomId, bool $hasFiles): array
    {
        if (!$hasFiles) {
            return [
                'status'        => 'missing',
                'observation'   => null,
                'reviewer_name' => null,
                'reviewed_at'   => null,
            ];
        }

        self::ensureSyllabusReviewTable();

        $rev = DB::table('syllabus_review')
            ->leftJoin('user', 'user.id', '=', 'syllabus_review.reviewed_by')
            ->leftJoin('person', 'person.id', '=', 'user.person_id')
            ->where('syllabus_review.classroom_id', $classroomId)
            ->first([
                'syllabus_review.status',
                'syllabus_review.observation',
                'syllabus_review.reviewed_at',
                'person.names as reviewer_name',
            ]);

        return [
            'status'        => $rev ? (string) $rev->status : 'pending',
            'observation'   => $rev?->observation,
            'reviewer_name' => $rev?->reviewer_name,
            'reviewed_at'   => $rev?->reviewed_at,
        ];
    }

    public static function resetSyllabusReviewOnFileChange(int $classroomId, bool $hasFiles): void
    {
        self::ensureSyllabusReviewTable();

        if (!$hasFiles) {
            DB::table('syllabus_review')->where('classroom_id', $classroomId)->delete();
            return;
        }

        $now = now();
        $exists = DB::table('syllabus_review')->where('classroom_id', $classroomId)->exists();
        if ($exists) {
            DB::table('syllabus_review')
                ->where('classroom_id', $classroomId)
                ->update([
                    'status'      => 'pending',
                    'observation' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'updated_at'  => $now,
                ]);
        } else {
            DB::table('syllabus_review')->insert([
                'classroom_id' => $classroomId,
                'status'       => 'pending',
                'observation'  => null,
                'reviewed_by'  => null,
                'reviewed_at'  => null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }
    }

    public static function adminReviewSyllabus(int $classroomId, Request $request): array
    {
        RolHelper::validateAdminAccess();
        Classroom::byKey('id', $classroomId);
        self::ensureSyllabusReviewTable();

        $validator = Validator::make($request->all(), [
            'status'      => 'required|string|in:pending,verified,observed',
            'observation' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $status = (string) $request->input('status');
        $observation = trim((string) $request->input('observation', ''));

        $syllabusGroup = ContentGroup::where('classroom_id', $classroomId)
            ->where('title', 'Sílabo')
            ->first();
        $hasFiles = $syllabusGroup && $syllabusGroup->files()->exists();

        if (!$hasFiles) {
            throw new Exception('No hay ningún archivo de sílabo subido en esta unidad didáctica para validar.');
        }

        if ($status === 'observed' && $observation === '') {
            throw new Exception('Ingresa una observación para indicar al docente qué debe corregir en el sílabo.');
        }

        $session = SessionManager::get();
        $now = now();
        $reviewerId = $status === 'pending' ? null : (int) $session->id;
        $reviewedAt = $status === 'pending' ? null : $now;

        $exists = DB::table('syllabus_review')->where('classroom_id', $classroomId)->exists();
        $payload = [
            'status'      => $status,
            'observation' => $status === 'pending' ? null : ($observation !== '' ? $observation : null),
            'reviewed_by' => $reviewerId,
            'reviewed_at' => $reviewedAt,
            'updated_at'  => $now,
        ];

        if ($exists) {
            DB::table('syllabus_review')->where('classroom_id', $classroomId)->update($payload);
        } else {
            $payload['classroom_id'] = $classroomId;
            $payload['created_at'] = $now;
            DB::table('syllabus_review')->insert($payload);
        }

        return self::getSyllabusReviewForClassroom($classroomId, true);
    }

    public static function adminSyncSiblings(int $classroomId): array
    {
        RolHelper::validateAdminAccess();
        Classroom::byKey('id', $classroomId);
        PeriodHelper::validateByClassroom($classroomId);

        $capacitiesCount = Capacity::where('classroom_id', $classroomId)->count();
        if ($capacitiesCount === 0) {
            throw new Exception('Primero registra al menos una capacidad antes de sincronizar.');
        }

        return self::syncOpenSiblingClassrooms($classroomId);
    }

    private static function syncOpenSiblingClassrooms(int $sourceClassroomId): array
    {
        $source = Classroom::with('period')->findOrFail($sourceClassroomId);
        $targetIds = Classroom::query()
            ->join('period', 'period.id', '=', 'classroom.period_id')
            ->where('classroom.period_id', $source->period_id)
            ->where('classroom.course_id', $source->course_id)
            ->where('classroom.id', '!=', $sourceClassroomId)
            ->where('period.status', 'SIN TERMINO')
            ->pluck('classroom.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($targetIds)) {
            return ['applied' => [], 'skipped' => []];
        }

        $sourceCapacities = Capacity::query()
            ->with(['indicators' => fn ($query) => $query->orderBy('order', 'asc')])
            ->where('classroom_id', $sourceClassroomId)
            ->orderBy('order', 'asc')
            ->get();

        foreach ($sourceCapacities as $cap) {
            if ($cap->indicators->isEmpty()) {
                return ['applied' => [], 'skipped' => []];
            }
        }

        $usage = self::classroomCapacityUsageMap($targetIds);
        $applied = [];
        $skipped = [];

        $srcIndicatorIds = $sourceCapacities->pluck('indicators')->flatten()->pluck('id')->all();
        self::ensureDefaultGradeFieldsForIndicators($srcIndicatorIds);
        $srcFieldsByInd = self::fetchGradeFieldsMap($srcIndicatorIds);

        foreach ($targetIds as $targetId) {
            $target = Classroom::with(['shift', 'section'])->find($targetId);
            $label = trim(($target->shift?->name ?? '') . ' - ' . ($target->section?->name ?? ''));
            $u = $usage[$targetId] ?? ['capacities_count' => 0, 'has_used_data' => false];

            if ($u['has_used_data']) {
                $skipped[] = ['classroom_id' => $targetId, 'label' => $label, 'reason' => 'Ya tiene tareas, evaluaciones o calificaciones registradas.'];
                continue;
            }

            $existingIds = Capacity::query()->where('classroom_id', $targetId)->pluck('id');
            if ($existingIds->isNotEmpty()) {
                Indicator::query()->whereIn('capacity_id', $existingIds)->delete();
                Capacity::query()->where('classroom_id', $targetId)->delete();
            }

            foreach ($sourceCapacities as $capIndex => $srcCap) {
                $newCap = Capacity::create([
                    'classroom_id' => $targetId,
                    'name'         => $srcCap->name,
                    'order'        => $capIndex + 1,
                ]);
                foreach ($srcCap->indicators as $indIndex => $srcInd) {
                    $newInd = Indicator::create([
                        'capacity_id' => $newCap->id,
                        'name'        => $srcInd->name,
                        'order'       => $indIndex + 1,
                    ]);
                    self::copyGradeFields(
                        $srcFieldsByInd[$srcInd->id] ?? [],
                        $newInd->id,
                        (bool) ($srcInd->direct_fields_disabled ?? false)
                    );
                }
            }

            $applied[] = ['classroom_id' => $targetId, 'label' => $label];
        }

        return ['applied' => $applied, 'skipped' => $skipped];
    }

    /**
     * Lista otras secciones/turnos (destinos en periodo abierto) y antecedentes con capacidades
     * (fuentes de cualquier periodo) para la misma unidad didáctica (course_id).
     */
    public static function adminSiblings(int $classroomId)
    {
        RolHelper::validateAdminAccess();

        $classroom = Classroom::byKey('id', $classroomId);

        $siblings = Classroom::query()
            ->select([
                'classroom.id as classroom_id',
                'classroom.period_id',
                'period.name as period',
                'period.status as period_status',
                'cycle.name as cycle',
                'section.name as section',
                'shift.name as shift',
                'person.names as teacher_name',
            ])
            ->join('period', 'period.id', '=', 'classroom.period_id')
            ->join('course', 'course.id', '=', 'classroom.course_id')
            ->join('cycle', 'cycle.id', '=', 'course.cycle_id')
            ->join('section', 'section.id', '=', 'classroom.section_id')
            ->join('shift', 'shift.id', '=', 'classroom.shift_id')
            ->leftJoin('teacher', 'teacher.classroom_id', '=', 'classroom.id')
            ->leftJoin('person', function ($join) {
                $join->on('person.id', '=', 'teacher.person_id')
                    ->whereNull('person.deleted_at');
            })
            ->where('classroom.course_id', $classroom->course_id)
            ->where('classroom.id', '!=', $classroomId)
            ->orderBy('period.name', 'desc')
            ->orderBy('shift.name', 'asc')
            ->orderBy('section.name', 'asc')
            ->get();

        $siblingIds = $siblings->pluck('classroom_id')->unique()->values()->all();
        $usage = self::classroomCapacityUsageMap($siblingIds);

        $grouped = [];
        foreach ($siblings as $row) {
            $cid = (int) $row->classroom_id;
            if (!isset($grouped[$cid])) {
                $u = $usage[$cid] ?? ['capacities_count' => 0, 'indicators_count' => 0, 'has_used_data' => false];
                $grouped[$cid] = [
                    'classroom_id' => $cid,
                    'period_id' => (int) $row->period_id,
                    'period' => $row->period,
                    'period_closed' => $row->period_status !== 'SIN TERMINO',
                    'cycle' => $row->cycle,
                    'section' => $row->section,
                    'shift' => $row->shift,
                    'teacher_name' => $row->teacher_name ?: '',
                    'capacities_count' => $u['capacities_count'],
                    'indicators_count' => $u['indicators_count'],
                    'has_used_data' => $u['has_used_data'],
                ];
            } elseif ($row->teacher_name && !str_contains($grouped[$cid]['teacher_name'], $row->teacher_name)) {
                $grouped[$cid]['teacher_name'] = trim($grouped[$cid]['teacher_name'] . ', ' . $row->teacher_name, ', ');
            }
        }

        $targets = [];
        $sources = [];
        foreach ($grouped as $item) {
            if (!$item['period_closed']) {
                $targets[] = $item;
            }
            if ($item['capacities_count'] > 0) {
                $sources[] = $item;
            }
        }

        return [
            'targets' => $targets,
            'sources' => $sources,
        ];
    }

    /**
     * Copia capacidades e indicadores desde una clase origen hacia clases destino de la misma unidad didáctica.
     */
    public static function adminClone(Request $request)
    {
        RolHelper::validateAdminAccess();

        $validator = Validator::make($request->all(), [
            'source_classroom_id' => 'required|integer|exists:classroom,id',
            'target_classroom_ids' => 'required|array|min:1',
            'target_classroom_ids.*' => 'required|integer|exists:classroom,id',
            'replace_unused' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $sourceId = (int) $request->input('source_classroom_id');
        $replaceUnused = (bool) $request->input('replace_unused', false);
        $targetIds = array_values(array_unique(array_filter(
            array_map('intval', $request->input('target_classroom_ids')),
            fn ($id) => $id !== $sourceId
        )));

        if (empty($targetIds)) {
            throw new Exception('Selecciona al menos una sección o turno destino diferente al origen.');
        }

        $source = Classroom::byKey('id', $sourceId);
        $sourceCapacities = Capacity::query()
            ->with(['indicators' => fn ($query) => $query->orderBy('order', 'asc')])
            ->where('classroom_id', $sourceId)
            ->orderBy('order', 'asc')
            ->get();

        if ($sourceCapacities->isEmpty()) {
            throw new Exception('La unidad didáctica de origen no tiene capacidades registradas.');
        }

        foreach ($sourceCapacities as $cap) {
            if ($cap->indicators->isEmpty()) {
                throw new Exception('Todas las capacidades de origen deben tener al menos un indicador antes de copiar.');
            }
        }

        $applied = [];
        $skipped = [];
        $usage = self::classroomCapacityUsageMap($targetIds);

        $cloneSrcIndicatorIds = $sourceCapacities->pluck('indicators')->flatten()->pluck('id')->all();
        $cloneFieldsByInd = self::fetchGradeFieldsMap($cloneSrcIndicatorIds);

        foreach ($targetIds as $targetId) {
            $target = Classroom::with(['period', 'section', 'shift'])->find($targetId);
            $label = trim("{$target->shift->name} - {$target->section->name}");

            if ((int) $target->course_id !== (int) $source->course_id) {
                $skipped[] = ['classroom_id' => $targetId, 'label' => $label, 'reason' => 'No pertenece a la misma unidad didáctica.'];
                continue;
            }

            if ($target->period->status !== 'SIN TERMINO') {
                $skipped[] = ['classroom_id' => $targetId, 'label' => $label, 'reason' => 'El periodo está finalizado.'];
                continue;
            }

            $u = $usage[$targetId] ?? ['capacities_count' => 0, 'has_used_data' => false];
            if ($u['capacities_count'] > 0) {
                if (!$replaceUnused) {
                    $skipped[] = ['classroom_id' => $targetId, 'label' => $label, 'reason' => 'Ya tiene capacidades configuradas.'];
                    continue;
                }
                if ($u['has_used_data']) {
                    $skipped[] = ['classroom_id' => $targetId, 'label' => $label, 'reason' => 'Ya tiene tareas, evaluaciones o calificaciones registradas.'];
                    continue;
                }

                $existingIds = Capacity::query()->where('classroom_id', $targetId)->pluck('id');
                Indicator::query()->whereIn('capacity_id', $existingIds)->delete();
                Capacity::query()->where('classroom_id', $targetId)->delete();
            }

            foreach ($sourceCapacities as $capIndex => $srcCap) {
                $newCap = Capacity::create([
                    'classroom_id' => $targetId,
                    'name' => $srcCap->name,
                    'order' => $capIndex + 1,
                ]);
                foreach ($srcCap->indicators as $indIndex => $srcInd) {
                    $newInd = Indicator::create([
                        'capacity_id' => $newCap->id,
                        'name' => $srcInd->name,
                        'order' => $indIndex + 1,
                    ]);
                    self::copyGradeFields(
                        $cloneFieldsByInd[$srcInd->id] ?? [],
                        $newInd->id,
                        (bool) ($srcInd->direct_fields_disabled ?? false)
                    );
                }
            }

            $applied[] = ['classroom_id' => $targetId, 'label' => $label];
        }

        if (empty($applied) && !empty($skipped)) {
            throw new Exception($skipped[0]['label'] . ': ' . $skipped[0]['reason']);
        }

        return [
            'applied' => $applied,
            'skipped' => $skipped,
        ];
    }

    /**
     * Ver: docente, secretaría, administración y estudiantes de la clase.
     * Modificar: solo administración, con el periodo abierto.
     */
    private static function authorize(int $classroomId, bool $write = true): void
    {
        $session = SessionManager::get();
        $user = User::find($session->id);

        if ($write) {
            if ((int) $user->rol_id !== RolTenant::ADMINISTRADOR) {
                throw new Exception('Solo Administración tiene permisos para configurar capacidades e indicadores.');
            }
        } else {
            ClassroomHelper::validateASTSAccess($user->person_id, $user->rol_id, $classroomId);
        }
    }

    private static function cyclesForProgramPeriod(int $periodId, int $studyProgramId): array
    {
        $cycles = Classroom::query()
            ->select(['cycle.id', 'cycle.name'])
            ->join('course', 'course.id', '=', 'classroom.course_id')
            ->join('cycle', 'cycle.id', '=', 'course.cycle_id')
            ->where('classroom.period_id', $periodId)
            ->where('course.study_program_id', $studyProgramId)
            ->distinct()
            ->get()
            ->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->name])
            ->values()
            ->all();

        usort($cycles, fn ($a, $b) => self::cycleSortKey($a['name']) <=> self::cycleSortKey($b['name']));

        return $cycles;
    }

    private static function deduplicateClassroomRows($rows): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $cid = (int) $row->classroom_id;
            if (!isset($grouped[$cid])) {
                $grouped[$cid] = [
                    'classroom_id' => $cid,
                    'course_id' => (int) $row->course_id,
                    'period_id' => (int) $row->period_id,
                    'course' => $row->course,
                    'cycle_id' => (int) $row->cycle_id,
                    'cycle' => $row->cycle,
                    'study_program' => $row->study_program,
                    'section' => $row->section,
                    'shift' => $row->shift,
                    'teacher_name' => $row->teacher_name ?: '',
                ];
            } elseif ($row->teacher_name && !str_contains($grouped[$cid]['teacher_name'], $row->teacher_name)) {
                $grouped[$cid]['teacher_name'] = trim($grouped[$cid]['teacher_name'] . ', ' . $row->teacher_name, ', ');
            }
        }
        return array_values($grouped);
    }

    private static function classroomCapacityUsageMap(array $classroomIds): array
    {
        if (empty($classroomIds)) {
            return [];
        }

        $capCounts = Capacity::query()
            ->selectRaw('classroom_id, COUNT(*) as cnt')
            ->whereIn('classroom_id', $classroomIds)
            ->groupBy('classroom_id')
            ->pluck('cnt', 'classroom_id');

        $indCounts = Indicator::query()
            ->join('capacity', 'capacity.id', '=', 'indicator.capacity_id')
            ->selectRaw('capacity.classroom_id, COUNT(indicator.id) as cnt')
            ->whereIn('capacity.classroom_id', $classroomIds)
            ->groupBy('capacity.classroom_id')
            ->pluck('cnt', 'classroom_id');

        $usedByContent = Indicator::query()
            ->join('capacity', 'capacity.id', '=', 'indicator.capacity_id')
            ->join('content', 'content.indicator_id', '=', 'indicator.id')
            ->whereIn('capacity.classroom_id', $classroomIds)
            ->distinct()
            ->pluck('capacity.classroom_id')
            ->flip();

        $usedByStudentInd = Indicator::query()
            ->join('capacity', 'capacity.id', '=', 'indicator.capacity_id')
            ->join('student_indicator', 'student_indicator.indicator_id', '=', 'indicator.id')
            ->whereIn('capacity.classroom_id', $classroomIds)
            ->distinct()
            ->pluck('capacity.classroom_id')
            ->flip();

        $usedByStudentCap = Capacity::query()
            ->join('student_capacity', 'student_capacity.capacity_id', '=', 'capacity.id')
            ->whereIn('capacity.classroom_id', $classroomIds)
            ->distinct()
            ->pluck('capacity.classroom_id')
            ->flip();

        self::ensureGradeFieldTables();
        $usedByDirectGrades = DB::table('student_indicator_grade')
            ->join('indicator_grade_field', 'student_indicator_grade.indicator_grade_field_id', '=', 'indicator_grade_field.id')
            ->join('indicator', 'indicator_grade_field.indicator_id', '=', 'indicator.id')
            ->join('capacity', 'indicator.capacity_id', '=', 'capacity.id')
            ->whereIn('capacity.classroom_id', $classroomIds)
            ->distinct()
            ->pluck('capacity.classroom_id')
            ->flip();

        $map = [];
        foreach ($classroomIds as $cid) {
            $map[$cid] = [
                'capacities_count' => (int) ($capCounts->get($cid) ?? 0),
                'indicators_count' => (int) ($indCounts->get($cid) ?? 0),
                'has_used_data' => $usedByContent->has($cid) || $usedByStudentInd->has($cid) || $usedByStudentCap->has($cid) || $usedByDirectGrades->has($cid),
            ];
        }

        return $map;
    }

    private static function cycleSortKey(string $cycle): int
    {
        static $order = [
            'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5,
            'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10,
        ];
        $key = strtoupper(trim($cycle));
        return $order[$key] ?? 99;
    }

    private static function authorizeChange(int $classroomId): void
    {
        self::authorize($classroomId);
        PeriodHelper::validateByClassroom($classroomId);
    }

    private static function validateUniqueName(int $classroomId, string $name, ?int $exceptId = null): void
    {
        $exists = Capacity::query()
            ->where('classroom_id', $classroomId)
            ->where('name', $name)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->exists();

        if ($exists) {
            throw new Exception('Ya existe una capacidad con el mismo nombre en esta clase.');
        }
    }

    private static function validateUniqueIndicatorName(int $capacityId, string $name, ?int $exceptId = null): void
    {
        $exists = Indicator::query()
            ->where('capacity_id', $capacityId)
            ->where('name', $name)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->exists();

        if ($exists) {
            throw new Exception('Ya existe un indicador con el mismo nombre en esta capacidad.');
        }
    }

    private static function validateIndicatorRemovable(Indicator $indicator, string $label = ''): void
    {
        if ($indicator->contents()->exists()) {
            throw new Exception('No se puede eliminar el indicador ' . $label . 'porque tiene contenidos asociados.');
        }

        if ($indicator->studentIndicators()->exists()) {
            throw new Exception('No se puede eliminar el indicador ' . $label . 'porque tiene notas de estudiantes.');
        }

        self::ensureGradeFieldTables();
        $hasDirectGrades = DB::table('student_indicator_grade')
            ->join('indicator_grade_field', 'student_indicator_grade.indicator_grade_field_id', '=', 'indicator_grade_field.id')
            ->where('indicator_grade_field.indicator_id', $indicator->id)
            ->exists();

        if ($hasDirectGrades) {
            throw new Exception('No se puede eliminar el indicador ' . $label . 'porque tiene notas directas registradas.');
        }
    }

    public static function ensureGradeFieldTables(): void
    {
        $dbKey = (string) (DB::connection()->getDatabaseName() ?? '__default__');
        if (!empty(self::$gradeFieldTablesEnsuredByDb[$dbKey])) {
            return;
        }

        $hasIgf = !empty(DB::select("SHOW TABLES LIKE 'indicator_grade_field'"));
        $hasSig = !empty(DB::select("SHOW TABLES LIKE 'student_indicator_grade'"));

        if (!$hasIgf) {
            DB::statement("
                CREATE TABLE IF NOT EXISTS indicator_grade_field (
                  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  indicator_id BIGINT UNSIGNED NOT NULL,
                  label VARCHAR(100) NOT NULL,
                  `order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                  created_at DATETIME NULL,
                  updated_at DATETIME NULL,
                  INDEX idx_igf_indicator_order (indicator_id, `order`),
                  CONSTRAINT fk_igf_indicator FOREIGN KEY (indicator_id) REFERENCES indicator(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (!$hasSig) {
            DB::statement("
                CREATE TABLE IF NOT EXISTS student_indicator_grade (
                  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  person_id BIGINT UNSIGNED NOT NULL,
                  indicator_grade_field_id BIGINT UNSIGNED NOT NULL,
                  score DECIMAL(4,2) NOT NULL,
                  created_by BIGINT UNSIGNED NULL,
                  updated_by BIGINT UNSIGNED NULL,
                  created_at DATETIME NULL,
                  updated_at DATETIME NULL,
                  UNIQUE KEY uq_sig_person_field (person_id, indicator_grade_field_id),
                  INDEX idx_sig_field (indicator_grade_field_id),
                  CONSTRAINT fk_sig_person FOREIGN KEY (person_id) REFERENCES person(id) ON DELETE CASCADE,
                  CONSTRAINT fk_sig_field FOREIGN KEY (indicator_grade_field_id) REFERENCES indicator_grade_field(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        $hasDisabledCol = !empty(DB::select("SHOW COLUMNS FROM `indicator` LIKE 'direct_fields_disabled'"));
        if (!$hasDisabledCol) {
            try {
                DB::statement("
                    ALTER TABLE `indicator`
                    ADD COLUMN `direct_fields_disabled` TINYINT(1) NOT NULL DEFAULT 0
                ");
            } catch (Exception $e) {
                if (!str_contains($e->getMessage(), 'Duplicate column')) {
                    throw $e;
                }
            }
        }

        self::$gradeFieldTablesEnsuredByDb[$dbKey] = true;
    }

    public static function ensureDefaultGradeFieldsForIndicators(array $indicatorIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $indicatorIds), fn ($id) => $id > 0)));
        if (empty($ids)) {
            return;
        }

        self::ensureGradeFieldTables();

        $missingIds = DB::table('indicator as i')
            ->whereIn('i.id', $ids)
            ->where('i.direct_fields_disabled', 0)
            ->whereNull('i.deleted_at')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('indicator_grade_field as igf')
                    ->whereColumn('igf.indicator_id', 'i.id');
            })
            ->pluck('i.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($missingIds)) {
            return;
        }

        DB::transaction(function () use ($missingIds) {
            $lockedIds = DB::table('indicator as i')
                ->whereIn('i.id', $missingIds)
                ->where('i.direct_fields_disabled', 0)
                ->whereNull('i.deleted_at')
                ->lockForUpdate()
                ->pluck('i.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($lockedIds)) {
                return;
            }

            $existingIds = DB::table('indicator_grade_field')
                ->whereIn('indicator_id', $lockedIds)
                ->distinct()
                ->pluck('indicator_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $toSeed = array_values(array_diff($lockedIds, $existingIds));
            if (empty($toSeed)) {
                return;
            }

            $now = now();
            $rows = [];
            foreach ($toSeed as $indId) {
                foreach (['Nota 1', 'Nota 2', 'Nota 3', 'Nota 4'] as $idx => $label) {
                    $rows[] = [
                        'indicator_id' => $indId,
                        'label' => $label,
                        'order' => $idx + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            DB::table('indicator_grade_field')->insert($rows);
        });
    }

    private static function fetchGradeFieldsMap(array $indicatorIds): array
    {
        self::ensureGradeFieldTables();
        if (empty($indicatorIds)) {
            return [];
        }

        $rows = DB::table('indicator_grade_field')
            ->whereIn('indicator_id', $indicatorIds)
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'indicator_id', 'label', 'order']);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->indicator_id][] = [
                'id' => (int) $row->id,
                'indicator_id' => (int) $row->indicator_id,
                'label' => $row->label,
                'order' => (int) $row->order,
            ];
        }

        return $map;
    }

    private static function attachGradeFields($capacities)
    {
        $indicatorIds = $capacities->pluck('indicators')->flatten()->pluck('id')->all();
        $map = self::fetchGradeFieldsMap($indicatorIds);

        foreach ($capacities as $cap) {
            foreach ($cap->indicators as $ind) {
                $ind->setAttribute('grade_fields', $map[(int) $ind->id] ?? []);
            }
        }

        return $capacities;
    }

    private static function syncIndicatorGradeFields(int $indicatorId, array $fields): void
    {
        self::ensureGradeFieldTables();
        $now = now();

        $current = DB::table('indicator_grade_field')
            ->where('indicator_id', $indicatorId)
            ->get()
            ->keyBy('id');

        $keptIds = [];

        foreach (array_values($fields) as $idx => $field) {
            $fieldId = isset($field['id']) ? (int) $field['id'] : null;
            $label = trim((string) ($field['label'] ?? ''));
            $order = $idx + 1;

            if ($fieldId === null || $fieldId <= 0) {
                DB::table('indicator_grade_field')->insert([
                    'indicator_id' => $indicatorId,
                    'label' => $label,
                    'order' => $order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                continue;
            }

            if (!$current->has($fieldId)) {
                throw new Exception('El campo de nota "' . $label . '" no pertenece a este indicador.');
            }

            DB::table('indicator_grade_field')
                ->where('id', $fieldId)
                ->update([
                    'label' => $label,
                    'order' => $order,
                    'updated_at' => $now,
                ]);

            $keptIds[] = $fieldId;
        }

        $removed = $current->reject(fn ($item) => in_array((int) $item->id, $keptIds, true));
        foreach ($removed as $item) {
            $hasScores = DB::table('student_indicator_grade')
                ->where('indicator_grade_field_id', $item->id)
                ->exists();
            if ($hasScores) {
                throw new Exception('No se puede quitar el campo "' . $item->label . '" porque ya tiene notas registradas.');
            }
            DB::table('indicator_grade_field')->where('id', $item->id)->delete();
        }

        DB::table('indicator')
            ->where('id', $indicatorId)
            ->update([
                'direct_fields_disabled' => empty($fields) ? 1 : 0,
            ]);
    }

    private static function copyGradeFields(array $sourceFields, int $targetIndicatorId, bool $disabled = false): void
    {
        self::ensureGradeFieldTables();
        if (empty($sourceFields)) {
            if ($disabled) {
                DB::table('indicator')
                    ->where('id', $targetIndicatorId)
                    ->update(['direct_fields_disabled' => 1]);
            } else {
                self::ensureDefaultGradeFieldsForIndicators([$targetIndicatorId]);
            }
            return;
        }
        $now = now();
        $rows = [];
        foreach (array_values($sourceFields) as $idx => $field) {
            $rows[] = [
                'indicator_id' => $targetIndicatorId,
                'label' => $field['label'],
                'order' => $idx + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('indicator_grade_field')->insert($rows);
    }

    private static function nextCapacityOrder(int $classroomId): int
    {
        $lastOrder = Capacity::query()
            ->where('classroom_id', $classroomId)
            ->max('order');

        return $lastOrder ? $lastOrder + 1 : 1;
    }

    private static function reorder($items, $item, int $position): void
    {
        if ($position < 1 || $position > $items->count()) {
            throw new Exception('La posición está fuera de rango.');
        }

        $ordered = $items->reject(fn ($current) => $current->id === $item->id)->values();
        $ordered->splice($position - 1, 0, [$item]);

        foreach ($ordered as $index => $current) {
            $current->update(['order' => $index + 1]);
        }
    }
}
