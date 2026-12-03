<?php

namespace Modules\Tenant\Modules\Export\Repositories;

use Modules\Tenant\Modules\Classroom\Models\Classroom;
use Modules\Tenant\Modules\Classroom\Models\Student;
use Modules\Tenant\Modules\Management\Models\Cycle;
use Modules\Tenant\Modules\Management\Models\StudyProgram;
use Modules\Tenant\Modules\Classroom\Repositories\DpiReportRepository;
use Modules\Tenant\Modules\Classroom\Repositories\NoteReportRepository;
use Modules\Tenant\Modules\Classroom\Repositories\ReportCardRepository;
use Modules\Tenant\Modules\Classroom\Repositories\SecretaryAttendanceRepository;
use Modules\Tenant\Modules\Export\Templates\AttendanceSummaryTemplate;
use Modules\Tenant\Modules\Export\Templates\CurriculumPlanTemplate;
use Modules\Tenant\Modules\Export\Templates\CurriculumProgressTemplate;
use Modules\Tenant\Modules\Export\Templates\DpiReportTemplate;
use Modules\Tenant\Modules\Export\Templates\EvaluationRecordTemplate;
use Modules\Tenant\Modules\Export\Templates\OfficialGradeActTemplate;
use Modules\Tenant\Modules\Export\Templates\ReportCardTemplate;
use Modules\Tenant\Modules\Export\Templates\StudentAttendanceTemplate;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Modules\Admin\Helpers\SystemConfigurationHelper as AdminSystemConfigurationHelper;
use Modules\Shared\Utils\Generate;
use Modules\Tenant\Modules\Classroom\Repositories\AssistanceRepository;
use Modules\Tenant\Modules\Classroom\Repositories\ContentRepository;
use Modules\Tenant\Modules\Classroom\Repositories\EvaluationRepository;
use Modules\Tenant\Modules\Export\Templates\AbsencesTemplate;
use Modules\Tenant\Modules\Export\Templates\AttendanceConsolidatedTemplate;
use Modules\Tenant\Modules\Export\Templates\ConsolidatedRegistrationTemplate;
use Modules\Tenant\Modules\Export\Templates\ContentListTemplate;
use Modules\Tenant\Modules\Export\Templates\FinalNotesTemplate;
use Modules\Tenant\Modules\Export\Templates\HistoryTemplate;
use Modules\Tenant\Modules\Export\Templates\MeritOrderTemplate;
use Modules\Tenant\Modules\Export\Templates\PaymentConceptsTemplate;
use Modules\Tenant\Modules\Export\Templates\RegistrationTemplate;
use Modules\Tenant\Modules\Management\Repositories\HistoryRepository;
use Modules\Tenant\Modules\Management\Repositories\RegistrationRepository;
use Modules\Tenant\Modules\Management\Repositories\StudyProgramRepository;
use Modules\Tenant\Modules\MeritOrder\Repositories\MeritOrderRepository;
use Modules\Tenant\Modules\Schedule\Repositories\ScheduleRepository;
use Modules\Tenant\Modules\SystemConfiguration\Helpers\SystemConfigurationHelper;
use Modules\Tenant\Modules\Training\Repositories\TrainingAssistanceRepository;
use Modules\Tenant\Modules\Training\Repositories\TrainingContentRepository;
use Modules\Tenant\Modules\Training\Repositories\TrainingEvaluationRepository;
use Modules\Tenant\Modules\Treasury\Models\PaymentConcept;

class ExportRepository
{
    public static function execute(string $key, string $type, Request $request)
    {
        $institutionName = SystemConfigurationHelper::getInstitutionName();
        $institutionName = mb_strtoupper((string) $institutionName, 'UTF-8');

        $institutionLogo = SystemConfigurationHelper::getInstitutionLogo();

        $applicationName = AdminSystemConfigurationHelper::getName();
        $applicationName = mb_strtoupper((string) $applicationName, 'UTF-8');

        $date = Carbon::now();
        $date = $date->isoFormat('dddd, D [de] MMMM [del] YYYY');

        $info = (object) [
            'institutionName' => $institutionName,
            'institutionLogo' => $institutionLogo,
            'applicationName' => $applicationName,
            'date' => $date,
        ];

        switch ($key) {
            case 'registration':
                [$data, $template, $view] = self::exportRegistration($request, $info);
                break;
            case 'history':
                [$data, $template, $view] = self::exportHistory($request, $info);
                break;
            case 'schedule':
                [$data, $template, $view] = self::exportSchedule($request, $info);
                break;
            case 'consolidated-registration':
                [$data, $template, $view] = self::exportConsolidatedRegistration($request, $info);
                break;
            case 'absences':
                [$data, $template, $view] = self::exportAbsences($request, $info);
                break;
            case 'capacitation-absences':
                [$data, $template, $view] = self::exportCapacitationAbsences($request, $info);
                break;
            case 'attendance-consolidated':
                [$data, $template, $view] = self::exportAttendanceConsolidated($request, $info);
                break;
            case 'capacitation-attendance-consolidated':
                [$data, $template, $view] = self::exportCapacitationAttendanceConsolidated($request, $info);
                break;
            case 'consolidated-notes':
                [$data, $template, $view] = self::exportFinalNotes($request, $info);
                break;
            case 'capacitation-consolidated-notes':
                [$data, $template, $view] = self::exportCapacitationFinalNotes($request, $info);
                break;
            case 'content-list':
                [$data, $template, $view] = self::exportContentList($request, $info);
                break;
            case 'capacitation-content-list':
                [$data, $template, $view] = self::exportCapacitationContentList($request, $info);
                break;
            case 'payment-concepts':
                [$data, $template, $view] = self::exportPaymentConcepts($request, $info);
                break;
            case 'evaluation-record':
                [$data, $template, $view] = self::exportEvaluationRecord($request, $info);
                break;
            case 'evaluation-record-wide':
                [$data, $template, $view] = self::exportEvaluationRecordWide($request, $info);
                break;
            case 'official-grade-act':
                [$data, $template, $view] = self::exportOfficialGradeAct($request, $info);
                break;
            case 'merit-order':
                [$data, $template, $view] = self::exportMeritOrder($request, $info);
                break;
            case 'curriculum-plan':
                [$data, $template, $view] = self::exportCurriculumPlan($request, $info);
                break;
            case 'curriculum-progress':
                [$data, $template, $view] = self::exportCurriculumProgress($request, $info);
                break;
            case 'dpi-report':
                [$data, $template, $view] = self::exportDpiReport($request, $info);
                break;
            case 'report-card':
                [$data, $template, $view] = self::exportReportCard($request, $info);
                break;
            case 'student-attendance':
                [$data, $template, $view] = self::exportStudentAttendance($request, $info);
                break;
            case 'attendance-summary':
                [$data, $template, $view] = self::exportAttendanceSummary($request, $info);
                break;
            default:
                throw new Exception('Key no admitida');
        }

        $ensureNotNull = function ($value, $errorMessage) {
            if (!$value) {
                throw new Exception($errorMessage);
            }
        };

        switch ($type) {
            case 'xlsx':
                $ensureNotNull($template, 'Formato no disponible');
                $result = Generate::generateXlsx($template, $data);
                break;
            case 'pdf':
                $ensureNotNull($view, 'Formato no disponible');
                $result = Generate::generatePdf($view, $data);
                break;
            default:
                throw new Exception('Tipo de exportación no admitido');
        }

        return $result;
    }

    /**
     * Registro de evaluación por capacidades (el auxiliar de evaluación). Los
     * datos y el control de acceso son los de la pantalla (note/report).
     */
    public static function exportEvaluationRecord(Request $request, object $info)
    {
        $result = NoteReportRepository::report($request);

        $filename = implode('_', [
            'registro_evaluacion',
            $result->classroomRows['course'] ?? '',
            bin2hex(random_bytes(3)),
        ]);

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => 'REGISTRO DE EVALUACIÓN',
            'heading' => 'REGISTRO DE CONTROL DE EVALUACIÓN',
            'filename' => $filename,
            'date' => $info->date,
            'protectSheet' => false,
            'classroomColumns' => $result->classroomColumns,
            'classroomRows' => $result->classroomRows,
            'capacities' => $result->capacities,
            'students' => $result->students,
        ];

        return [$data, EvaluationRecordTemplate::class, 'exports/evaluation-record'];
    }

    /** La misma hoja en A3 apaisado, con todas las columnas. Solo PDF. */
    public static function exportEvaluationRecordWide(Request $request, object $info)
    {
        [$data] = self::exportEvaluationRecord($request, $info);

        $data->paper = 'a3';
        $data->orientation = 'landscape';
        $data->filename = str_replace('registro_evaluacion', 'registro_evaluacion_completo', $data->filename);

        return [$data, null, 'exports/evaluation-record-wide'];
    }

    /**
     * Acta Oficial de Notas por unidad didáctica (PDF y Excel), separada del
     * Registro de Control de Evaluación. Incluye semestre y firmas de Docente y
     * Coordinador Académico.
     */
    public static function exportOfficialGradeAct(Request $request, object $info)
    {
        $result = NoteReportRepository::officialAct($request);

        $filename = implode('_', [
            'acta_oficial_notas',
            $result->period ?? '',
            $result->course ?? '',
            bin2hex(random_bytes(3)),
        ]);

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => 'ACTA OFICIAL DE NOTAS',
            'heading' => 'ACTA OFICIAL DE NOTAS ' . ($result->period ?? ''),
            'filename' => $filename,
            'date' => $info->date,
            'generatedAt' => Carbon::now()->format('Y-m-d H:i:s'),
            'paper' => 'a4',
            'orientation' => 'portrait',
            'protectSheet' => false,
            'period' => $result->period,
            'studyProgram' => $result->studyProgram,
            'course' => $result->course,
            'semester' => $result->semester,
            'teacher' => $result->teacher,
            'modality' => $result->modality,
            'campus' => $result->campus,
            'shift' => $result->shift,
            'section' => $result->section,
            'credits' => $result->credits,
            'creditsDisplay' => $result->creditsDisplay,
            'students' => $result->students,
            'summary' => $result->summary,
        ];

        return [$data, OfficialGradeActTemplate::class, 'exports/official-grade-act'];
    }

    public static function exportRegistration(Request $request, object $info)
    {
        [$result, $person, $period] = RegistrationRepository::list($request);

        $title = 'BOLETA DE MATRÍCULA';

        $person_id = $person->id;
        $studentModel = Student::with(['studyProgram', 'cycle'])
            ->where('period_id', $request->period_id)
            ->where('person_id', $person_id)
            ->first();

        $studyProgram = $studentModel?->studyProgram?->name;
        if (!$studyProgram && $result->isNotEmpty()) {
            $studyProgram = Classroom::join('course', 'classroom.course_id', 'course.id')
                ->join('study_program', 'course.study_program_id', 'study_program.id')
                ->whereIn('classroom.id', $result->pluck('id'))
                ->value('study_program.name');
        }

        if ($request->cycle_id) {
            $cycle = \Modules\Tenant\Modules\Management\Models\Cycle::find($request->cycle_id)?->name;
        } else {
            $cyclesList = $result->pluck('cycle_name')->filter()->unique()->values();
            if ($cyclesList->isNotEmpty()) {
                $cycle = $cyclesList->implode(', ');
            } else {
                $cycle = $studentModel?->cycle?->name;
            }
        }

        $studentStatus = $studentModel?->status ?? 'ACTIVO';
        $registrationDate = $studentModel?->registration_date;

        $periodName = $period->name;
        $periodFormatted = str_replace(['-1', '-2'], [' I', ' II'], $periodName);

        $student = $person->document_number . ' - ' . $person->names;

        $shift = $result->first()?->shift ?? 'MAÑANA';

        $columns = [
            'id' => '#',
            'course' => 'UNIDAD DIDÁCTICA / ASIGNATURA',
            'teacher' => 'DOCENTE',
            'credits' => 'CRÉDITOS',
            'status' => 'ESTADO',
        ];
        $columnsAligned = [
            'id',
            'credits',
            'status',
        ];
        $totalCredits = 0;
        $rows = $result->map(function ($item) use (&$totalCredits) {
            $arr = $item->toArray();
            $arr['teacher'] = $arr['teacher'] ?? '-';
            if (isset($arr['credits']) && $arr['credits'] !== null && $arr['credits'] !== '' && $arr['credits'] !== '-') {
                $cVal = (int) $arr['credits'];
                $totalCredits += $cVal;
                $arr['credits'] = $cVal;
            } else {
                $arr['credits'] = '-';
            }
            $arr['status'] = $arr['status'] ?? 'ACTIVO';
            return $arr;
        })->toArray();

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'filename' => 'boleta_de_matricula_' . ($person->document_number ?? 'alumno'),
            'date' => $info->date,
            'student' => $student,
            'person' => $person,
            'studyProgram' => $studyProgram,
            'cycle' => $cycle,
            'shift' => $shift,
            'period' => $periodName,
            'periodFormatted' => $periodFormatted,
            'studentStatus' => $studentStatus,
            'registrationDate' => $registrationDate,
            'totalCredits' => $totalCredits,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $rows,
        ];

        $template = RegistrationTemplate::class;
        $view = 'exports/registration';

        return [$data, $template, $view];
    }

    public static function exportHistory(Request $request, object $info)
    {
        [$result, $person] = HistoryRepository::list($request);

        $title = 'RÉCORD ACADÉMICO';

        $student = ($person->document_number ?? '-') . ' - ' . $person->names;

        $columns = [
            'id'              => '#',
            'cycle_name'      => 'CICLO',
            'name'            => 'UNIDAD DIDÁCTICA',
            'credits_display' => 'CRÉD.',
            'score_display'   => 'NOTA',
            'condition'       => 'CONDICIÓN',
        ];
        $columnsAligned = [
            'id',
            'cycle_name',
            'credits_display',
            'score_display',
            'condition',
        ];
        $rows = $result->toArray();

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title'           => $title,
            'filename'        => 'record_academico_' . ($person->document_number ?? 'alumno'),
            'date'            => $info->date,
            'protectSheet'    => false,
            'student'         => $student,
            'studyProgram'    => $person->study_program_name ?? '-',
            'summary'         => $person->record_summary ?? [],
            'columns'         => $columns,
            'columnsAligned'  => $columnsAligned,
            'rows'            => $rows,
        ];

        $template = HistoryTemplate::class;
        $view = 'exports/history';

        return [$data, $template, $view];
    }

    public static function exportSchedule(Request $request, object $info)
    {
        $result = ScheduleRepository::listByExport($request);

        $title = 'HORARIO DE CLASES';

        $days = SystemConfigurationHelper::getStudyDays();

        $hours = SystemConfigurationHelper::getStudyHours();
        $hour_start = Carbon::createFromFormat('H:i', $hours->start);
        $hour_end = Carbon::createFromFormat('H:i', $hours->end);

        $columns = ['hour' => 'Hora'] + $days;

        $generarColorSuave = function ()
        {
            $r = mt_rand(160, 255);
            $g = mt_rand(160, 255);
            $b = mt_rand(160, 255);

            return sprintf('#%02x%02x%02x', $r, $g, $b);
        };

        $daysMap = [];
        foreach ($result->list as $a) {
            $aName = $a['name'];
            $aDays = $a['days'];
            $color = $generarColorSuave();

            foreach ($aDays as $b) {
                $bDay = $b['day'];
                $bHourStart = $b['hour_start'];
                $bHourEnd = $b['hour_end'];

                $add = [
                    'name' => $bHourStart . ' - ' . $bHourEnd . '<br>' . $aName,
                    'color' => $color,
                    'hour_start' => $bHourStart,
                    'hour_end' => $bHourEnd,
                ];

                $daysMap[$bDay][] = $add;
            }
        }

        $hoursMap = [];
        while ($hour_start->lte($hour_end)) {
            $hour = $hour_start->format('H:i');

            foreach ($days as $numberDay => $nameDay) {
                $hoursMap[$hour][$numberDay] = [];

                if (isset($daysMap[$numberDay])) {
                    foreach ($daysMap[$numberDay] as $c) {
                        if ($hour >= $c['hour_start'] && $hour <= $c['hour_end']) {
                            $hoursMap[$hour][$numberDay] = [$c['name'], $c['color']];
                        }
                    }
                }
            }

            $hour_start->addMinutes(30);
        }

        $rowsMap = [];
        foreach ($hoursMap as $keyHour => $itemDay) {
            if (array_filter($itemDay)) {
                $valueDay = array_values($itemDay);
                array_unshift($valueDay, [$keyHour, '#e0e0e0']);
                $rowsMap[] = $valueDay;
            }
        }

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'date' => $info->date,
            'studyProgram' => $result->studyProgram,
            'rol' => $result->rol,
            'person' => $result->person,
            'period' => $result->period,
            'columns' => $columns,
            'rows' => $rowsMap,
        ];

        $template = null;
        $view = 'exports/schedule';

        return [$data, $template, $view];
    }

    public static function exportConsolidatedRegistration(Request $request, object $info)
    {
        [$result, $person] = RegistrationRepository::consolidated($request);

        $title = 'HISTORIAL DE MATRÍCULAS';

        $studentDocumentNumber = $person->document_number;
        $studentNames = $person->names;

        $columns = [
            'id'                => '#',
            'period'            => 'PERIODO',
            'study_program'     => 'PROGRAMA DE ESTUDIOS',
            'cycle'             => 'CICLO',
            'status'            => 'ESTADO',
            'total_courses'     => 'CURSOS INSCRITOS',
            'total_credits'     => 'CRÉDITOS',
            'registration_date' => 'FECHA DE REGISTRO',
        ];
        $columnsAligned = [
            'id',
            'period',
            'cycle',
            'status',
            'total_courses',
            'total_credits',
            'registration_date',
        ];
        $rows = $result->map(function ($row) {
            $arr = $row->toArray();
            $arr['registration_date'] = $arr['registration_date_formatted'] ?? ($arr['registration_date'] ?? '-');
            return $arr;
        })->toArray();

        $data = (object) [
            'institutionName'       => $info->institutionName,
            'institutionLogo'       => $info->institutionLogo,
            'applicationName'       => $info->applicationName,
            'title'                 => $title,
            'filename'              => 'historial_matriculas_' . ($person->document_number ?? 'alumno'),
            'date'                  => $info->date,
            'protectSheet'          => false,
            'studentDocumentNumber' => $studentDocumentNumber,
            'studentNames'          => $studentNames,
            'columns'               => $columns,
            'columnsAligned'        => $columnsAligned,
            'rows'                  => $rows,
        ];

        $template = ConsolidatedRegistrationTemplate::class;
        $view = 'exports/consolidated-registration';

        return [$data, $template, $view];
    }

    public static function exportAbsences(Request $request, object $info)
    {
        [$result, $classroom, $date, $sessionName] = AssistanceRepository::absencesPerDay($request);

        $title = 'ASISTENCIAS DEL ' . $date;

        $classroomColumns = [
            'study_program' => 'PROGRAMA DE ESTUDIOS',
            'course' => 'UNIDAD DIDÁCTICA',
            'period' => 'PERIODO ACADÉMICO',
        ];
        $classroomRows = [
            'study_program' => $classroom->course->studyProgram->name,
            'course' => $classroom->course->name,
            'period' => $classroom->period->name,
        ];
        if (!empty($sessionName)) {
            $classroomColumns['session'] = 'SESIÓN';
            $classroomRows['session'] = $sessionName;
        }

        $columns = [
            'id' => '#',
            'person' => 'APELLIDOS Y NOMBRES',
            'attended' => 'P',
            'absence' => 'F',
            'late' => 'T',
            'reason' => 'MOTIVO',
        ];
        $columnsAligned = [
            'id',
            'attended',
            'absence',
            'late',
        ];
        $rows = $result->toArray();

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'classroomColumns' => $classroomColumns,
            'classroomRows' => $classroomRows,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $rows,
        ];

        $template = AbsencesTemplate::class;
        $view = 'exports/absences';

        return [$data, $template, $view];
    }
    public static function exportCapacitationAbsences(Request $request, object $info)
    {
        [$result, $training, $date] = TrainingAssistanceRepository::absencesPerDay($request);

        $title = 'ASISTENCIAS DEL ' . $date;

        $classroomColumns = [
            'course' => 'UNIDAD DIDÁCTICA',
            'period' => 'PERIODO ACADÉMICO',
        ];
        $classroomRows = [
            'course' => $training->name,
            'period' => $training->period->name,
        ];

        $columns = [
            'id' => '#',
            'person' => 'APELLIDOS Y NOMBRES',
            'attended' => 'P',
            'absence' => 'F',
            'late' => 'T',
            'reason' => 'MOTIVO',
        ];
        $columnsAligned = [
            'id',
            'attended',
            'absence',
            'late',
        ];
        $rows = $result->toArray();

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'classroomColumns' => $classroomColumns,
            'classroomRows' => $classroomRows,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $rows,
        ];

        $template = AbsencesTemplate::class;
        $view = null;

        return [$data, $template, $view];
    }

    public static function exportAttendanceConsolidated(Request $request, object $info)
    {
        [$result, $classroom, $participants, $meta] = AssistanceRepository::consolidated($request);

        if ($result->isEmpty()) {
            $message = !empty($meta['has_range'])
                ? 'No existen registros de asistencia en el rango de fechas seleccionado.'
                : 'No existen registros de asistencia para esta unidad didáctica.';
            throw new Exception($message);
        }

        $startDate = $meta['start_date'] ?? null;
        $endDate = $meta['end_date'] ?? null;

        if ($startDate && $endDate) {
            $dateRangeLabel = 'Del ' . Carbon::parse($startDate)->format('d/m/Y') . ' al ' . Carbon::parse($endDate)->format('d/m/Y');
        } elseif ($startDate) {
            $dateRangeLabel = 'Desde el ' . Carbon::parse($startDate)->format('d/m/Y');
        } elseif ($endDate) {
            $dateRangeLabel = 'Hasta el ' . Carbon::parse($endDate)->format('d/m/Y');
        } elseif (!empty($meta['first_date']) && !empty($meta['last_date'])) {
            $dateRangeLabel = 'Todas las sesiones (' . Carbon::parse($meta['first_date'])->format('d/m/Y') . ' al ' . Carbon::parse($meta['last_date'])->format('d/m/Y') . ')';
        } else {
            $dateRangeLabel = 'Todas las sesiones registradas';
        }

        $meta['date_range_label'] = $dateRangeLabel;

        $title = 'CONSOLIDADO DE ASISTENCIAS';
        $heading = 'CONSOLIDADO DE ASISTENCIAS — UNIDAD ACADÉMICA';

        $classroomColumns = [
            'study_program' => 'PROGRAMA DE ESTUDIOS',
            'course'        => 'UNIDAD DIDÁCTICA',
            'period'        => 'PERIODO ACADÉMICO',
            'cycle_section' => 'CICLO / SECCIÓN / TURNO',
            'teacher'       => 'DOCENTE',
            'date_range'    => 'RANGO DE FECHAS',
            'dpi_rule'      => 'CRITERIO DPI',
        ];
        $classroomRows = [
            'study_program' => $classroom->course?->studyProgram?->name ?? '-',
            'course'        => $classroom->course?->name ?? '-',
            'period'        => $classroom->period?->name ?? '-',
            'cycle_section' => ($classroom->course?->cycle?->name ?? '-') . ' / ' . ($classroom->section?->name ?? '-') . ' / ' . ($classroom->shift?->name ?? '-'),
            'teacher'       => $meta['teacher_name'] ?? '-',
            'date_range'    => $dateRangeLabel,
            'dpi_rule'      => 'Clases asignadas: ' . ($meta['dpi_base_sessions'] ?? 16)
                . ' | Riesgo >= ' . ($meta['risk_threshold'] ?? 20) . '% (' . ($meta['risk_min_absences'] ?? 4) . '+ faltas)'
                . ' | Desaprobado DPI >= ' . ($meta['dpi_threshold'] ?? 30) . '% (' . ($meta['dpi_min_absences'] ?? 5) . '+ faltas)',
        ];

        $columns = [
            'id'              => '#',
            'document_number' => 'DNI',
            'person'          => 'APELLIDOS Y NOMBRES',
            'assistance'      => 'ASISTENCIA',
        ];
        $summaryColumns = [
            'attended'           => 'P',
            'late'               => 'T',
            'absence'            => 'F',
            'absence_percentage' => '% INASIST.',
            'condition'          => 'CONDICIÓN',
        ];
        $columnsAligned = [
            'id',
            'document_number',
            'assistance',
            'attended',
            'late',
            'absence',
            'absence_percentage',
            'condition',
        ];
        $rows = $result->groupBy('date')->toArray();
        $participants = $participants->toArray();

        $filenameParts = [
            'consolidado_asistencia',
            $classroom->course?->name ?? 'curso',
        ];
        if ($startDate) {
            $filenameParts[] = $startDate;
        }
        if ($endDate) {
            $filenameParts[] = $endDate;
        }

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title'           => $title,
            'heading'         => $heading,
            'filename'        => implode('_', $filenameParts),
            'date'            => $info->date,
            'paper'           => 'a4',
            'orientation'     => 'landscape',
            'protectSheet'    => false,
            'hasDpiSummary'   => true,
            'classroomColumns'=> $classroomColumns,
            'classroomRows'   => $classroomRows,
            'columns'         => $columns,
            'summaryColumns'  => $summaryColumns,
            'columnsAligned'  => $columnsAligned,
            'rows'            => $rows,
            'participants'    => $participants,
            'summary'         => $meta,
        ];

        $template = AttendanceConsolidatedTemplate::class;
        $view = 'exports/attendance-consolidated';

        return [$data, $template, $view];
    }

    public static function exportCapacitationAttendanceConsolidated(Request $request, object $info)
    {
        [$result, $training, $participants] = TrainingAssistanceRepository::consolidated($request);

        $title = 'CONSOLIDADO DE ASISTENCIAS';

        $classroomColumns = [
            'course' => 'UNIDAD DIDÁCTICA',
            'period' => 'PERIODO ACADÉMICO',
        ];
        $classroomRows = [
            'course' => $training->name,
            'period' => $training->period->name,
        ];

        $columns = [
            'id' => '#',
            'person' => 'APELLIDOS Y NOMBRES',
            'assistance' => 'ASISTENCIA',
        ];
        $columnsAligned = [
            'id',
            'assistance',
        ];
        $rows = $result->groupBy('date')->toArray();
        $participants = $participants->toArray();

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'classroomColumns' => $classroomColumns,
            'classroomRows' => $classroomRows,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $rows,
            'participants' => $participants,
        ];

        $template = AttendanceConsolidatedTemplate::class;
        $view = null;

        return [$data, $template, $view];
    }

    public static function exportFinalNotes(Request $request, object $info)
    {
        $result = EvaluationRepository::finalNotes($request);

        $title = 'Plantilla';

        $columns = [
            'id' => 'NRO',
            'document_number' => 'CÓDIGO DE ALUMNO',
            'names' => 'ALUMNO',
            'score' => 'NOTA',
        ];
        $columnsAligned = [
            'id',
            'document_number',
            'score',
        ];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'date' => $info->date,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $result,
        ];

        $template = FinalNotesTemplate::class;
        $view = null;

        return [$data, $template, $view];
    }

    public static function exportPaymentConcepts(Request $request, object $info)
    {
        $concepts = PaymentConcept::with('denomination')
            ->where('deleted_at', null)
            ->get()
            ->map(function ($concept) {
                $concept['denomination_name'] = $concept->denomination->name;
                $concept['active'] = $concept->is_active ? 'ACTIVO' : 'INACTIVO';
                $concept['can_quotas'] = $concept->can_be_paid_in_quotas ? 'SI' : 'NO';
                $concept['include_enrollment'] = $concept->include_in_enrollment ? 'SI' : 'NO';
                return $concept;
            });

        $title = 'LISTADO DE CONCEPTOS DE PAGO';

        $columns = [
            'id' => '#',
            'code' => 'CÓDIGO',
            'name' => 'NOMBRE',
            'denomination_name' => 'DENOMINACIÓN',
            'gross_amount' => 'MONTO BRUTO',
            'igv_amount' => 'MONTO IGV',
            'net_amount' => 'MONTO NETO',
            'max_quotas' => 'CUOTAS MÁXIMAS',
            'active' => 'ESTADO',
            'can_quotas' => 'PUEDE PAGARSE EN CUOTAS',
            'include_enrollment' => 'INCLUIR EN MATRÍCULA',
        ];
        $columnsAligned = [
            'id',
            'gross_amount',
            'igv_amount',
            'net_amount',
            'is_active',
            'max_quotas',
            'can_quotas',
            'include_enrollment',
        ];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'date' => $info->date,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $concepts,
        ];

        $template = PaymentConceptsTemplate::class;
        $view = null;

        return [$data, $template, $view];
    }

    public static function exportContentList(Request $request, object $info)
    {
        [$result, $classroom] = ContentRepository::report($request);

        $title = 'LISTADO DE CONTENIDO';

        $classroomColumns = [
            'teacher' => 'DOCENTE',
            'course' => 'CURSO',
            'period' => 'PERIODO ACADÉMICO',
        ];
        $classroomRows = [
            'teacher' => $classroom->teacher->person->name ?? '-',
            'course' => $classroom->course->name,
            'period' => $classroom->period->name,
        ];

        $columns = [
            'id' => '#',
            'content_group_title' => 'GRUPO DE CONTENIDO',
            'title' => 'NOMBRE',
            'type' => 'TIPO',
            'evaluation_group_title' => 'GRUPO DE EVALUACIÓN',
            'date' => 'FECHA DE PUBLICACIÓN',
            'date_limit' => 'FECHA DE ENTREGA',
            'status' => 'ESTADO',
        ];
        $columnsAligned = [
            'id',
            'type',
            'date',
            'date_limit',
            'status',
        ];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'classroomColumns' => $classroomColumns,
            'classroomRows' => $classroomRows,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $result,
        ];

        $template = ContentListTemplate::class;
        $view = 'exports/content-list';

        return [$data, $template, $view];
    }
    public static function exportCapacitationFinalNotes(Request $request, object $info)
    {
        $result = TrainingEvaluationRepository::finalNotes($request);

        $title = 'Plantilla';

        $columns = [
            'id' => 'NRO',
            'document_number' => 'CÓDIGO DE ALUMNO',
            'names' => 'ALUMNO',
            'score' => 'NOTA',
        ];
        $columnsAligned = [
            'id',
            'document_number',
            'score',
        ];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'date' => $info->date,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $result,
        ];

        $template = FinalNotesTemplate::class;
        $view = null;

        return [$data, $template, $view];
    }

    public static function exportCapacitationContentList(Request $request, object $info)
    {
        [$result, $training] = TrainingContentRepository::report($request);

        $title = 'LISTADO DE CONTENIDO';

        $classroomColumns = [
            'teacher' => 'DOCENTE',
            'course' => 'CURSO',
            'period' => 'PERIODO ACADÉMICO',
        ];
        $trainingRows = [
            'teacher' => $training->teacher->person->name ?? '-',
            'course' => $training->name,
            'period' => $training->period->name,
        ];

        $columns = [
            'id' => '#',
            'content_group_title' => 'GRUPO DE CONTENIDO',
            'title' => 'NOMBRE',
            'type' => 'TIPO',
            'evaluation_group_title' => 'GRUPO DE EVALUACIÓN',
            'date' => 'FECHA DE PUBLICACIÓN',
            'date_limit' => 'FECHA DE ENTREGA',
            'status' => 'ESTADO',
        ];
        $columnsAligned = [
            'id',
            'type',
            'date',
            'date_limit',
            'status',
        ];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title' => $title,
            'classroomColumns' => $classroomColumns,
            'classroomRows' => $trainingRows,
            'columns' => $columns,
            'columnsAligned' => $columnsAligned,
            'rows' => $result,
        ];

        $template = ContentListTemplate::class;
        $view = null;

        return [$data, $template, $view];
    }

    /** Cuadro de Orden de Mérito por semestre, programa de estudios y ciclo académico. */
    public static function exportMeritOrder(Request $request, object $info)
    {
        $export = MeritOrderRepository::exportData($request);

        $periodName = $export['period']->name;
        $allPrograms = !empty($export['all_programs']);
        $programName = $export['study_program']?->name ?? 'Todos los programas de estudios';
        $cycleLabel = $export['cycle_label'];

        $filename = implode('_', array_filter([
            'orden_de_merito',
            $periodName,
            $export['cycle'] ? ('ciclo_' . $export['cycle']->name) : 'todos_los_ciclos',
            $allPrograms ? 'todos_los_programas' : $programName,
        ]));

        $metaRows = [
            ['label' => 'SEMESTRE / PERIODO', 'value' => $periodName],
            ['label' => 'PROGRAMA DE ESTUDIOS', 'value' => $programName],
            ['label' => 'CICLO ACADÉMICO', 'value' => $cycleLabel],
            ['label' => 'ALCANCE / SEGMENTO', 'value' => $export['segment_label'] . ' (' . count($export['rows']) . ' de ' . $export['total_ranked'] . ' estudiantes)'],
            ['label' => '1° PUESTO', 'value' => $export['first_place_text'], 'highlight' => true],
            ['label' => 'FECHA DE EMISIÓN', 'value' => $info->date],
        ];

        $columns = [
            'order'           => 'PUESTO',
            'document_number' => 'DNI',
            'names'           => 'APELLIDOS Y NOMBRES',
        ];
        if ($allPrograms) {
            $columns['study_program'] = 'PROGRAMA DE ESTUDIOS';
        }
        $columns += [
            'cycle_name'       => 'CICLO',
            'courses_count'    => 'U. DID.',
            'semester_average' => 'PROMEDIO',
            'merit_label'      => 'MÉRITO',
        ];
        $columnsAligned = [
            'order',
            'document_number',
            'cycle_name',
            'courses_count',
            'semester_average',
            'merit_label',
        ];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title'           => 'ORDEN DE MÉRITO',
            'heading'         => 'CUADRO DE ORDEN DE MÉRITO',
            'filename'        => $filename,
            'date'            => $info->date,
            'protectSheet'    => false,
            'allPrograms'     => $allPrograms,
            'metaRows'        => $metaRows,
            'firstPlaceText'  => $export['first_place_text'],
            'columns'         => $columns,
            'columnsAligned'  => $columnsAligned,
            'rows'            => $export['rows'],
        ];

        return [$data, MeritOrderTemplate::class, 'exports/merit-order'];
    }

    public static function exportCurriculumPlan(Request $request, object $info)
    {
        $cycles = StudyProgramRepository::list($request);

        $studyProgramObj = null;
        if ($request->filled('study_program_id')) {
            $studyProgramObj = StudyProgram::find((int) $request->input('study_program_id'));
        } else {
            $session = \Modules\Shared\Helpers\SessionManager::get();
            $user = $session ? \Modules\Tenant\Modules\User\Models\User::find($session->id) : null;
            $spId = $user?->person?->students?->last()?->study_program_id;
            if ($spId) {
                $studyProgramObj = StudyProgram::find((int) $spId);
            }
        }
        $studyProgram = $studyProgramObj?->name ?? '-';

        $cyclesArr = $cycles->map(function ($cy) {
            $arr = $cy->toArray();
            $courses = $cy->courses;
            $arr['courses'] = is_array($courses)
                ? $courses
                : (is_object($courses) && method_exists($courses, 'toArray') ? $courses->toArray() : []);
            return $arr;
        })->all();

        $totalUnits = 0;
        $totalTheoretical = 0;
        $totalPractical = 0;
        $totalCredits = 0;
        foreach ($cyclesArr as $cy) {
            $list = $cy['courses'];
            $totalUnits += count($list);
            foreach ($list as $co) {
                $ca = is_array($co) ? $co : (array) $co;
                $totalTheoretical += (int) ($ca['theoretical_credits'] ?? 0);
                $totalPractical += (int) ($ca['practical_credits'] ?? 0);
                $totalCredits += (int) ($ca['credits'] ?? 0);
            }
        }

        $data = (object) [
            'institutionName'  => $info->institutionName,
            'institutionLogo'  => $info->institutionLogo,
            'applicationName'  => $info->applicationName,
            'title'            => 'PLAN DE ESTUDIOS',
            'filename'         => 'plan_de_estudios_' . ($studyProgram ?: 'programa'),
            'date'             => $info->date,
            'protectSheet'     => false,
            'studyProgram'     => $studyProgram ?: '-',
            'totalUnits'       => $totalUnits,
            'totalTheoretical' => $totalTheoretical,
            'totalPractical'   => $totalPractical,
            'totalCredits'     => $totalCredits,
            'cycles'           => $cyclesArr,
        ];

        return [$data, CurriculumPlanTemplate::class, 'exports/curriculum-plan'];
    }

    public static function exportCurriculumProgress(Request $request, object $info)
    {
        $progress = StudyProgramRepository::progress($request);
        $person = $progress['person'];
        $summary = $progress['summary'];

        $cyclesWithCredits = array_map(function ($cy) {
            $cy['courses'] = array_map(function ($c) {
                $c['credits_display'] = isset($c['credits']) && $c['credits'] !== null ? (string) $c['credits'] : '-';
                return $c;
            }, $cy['courses'] ?? []);
            return $cy;
        }, $progress['cycles'] ?? []);

        $metaRows = [
            ['label' => 'ESTUDIANTE', 'value' => ($person['document_number'] ?: '-') . ' - ' . $person['names'], 'bold' => true],
            ['label' => 'PROGRAMA DE ESTUDIOS', 'value' => $progress['study_program']['name'] ?? '-'],
            ['label' => 'CICLO ACTUAL', 'value' => $progress['current_cycle'] ?? '-'],
            [
                'label' => 'AVANCE CURRICULAR',
                'value' => sprintf(
                    '%d / %d unidades aprobadas (%s%%) | Créditos: %d / %d | Desaprobadas: %d | En curso: %d | Pendientes: %d | PPA: %s',
                    $summary['approved_courses'],
                    $summary['total_courses'],
                    number_format((float) $summary['progress_percentage'], 1, '.', ''),
                    $summary['approved_credits'] ?? 0,
                    $summary['total_credits'] ?? 0,
                    $summary['failed_courses'],
                    $summary['in_progress_courses'],
                    $summary['pending_courses'],
                    number_format((float) $summary['accumulated_average'], 2, '.', '')
                ),
                'bold' => true,
            ],
            ['label' => 'FECHA DE EMISIÓN', 'value' => $info->date],
        ];

        $columns = [
            'number'          => '#',
            'name'            => 'UNIDAD DIDÁCTICA',
            'credits_display' => 'CRÉD.',
            'period'          => 'PERIODO',
            'score_display'   => 'NOTA',
            'status'          => 'ESTADO',
        ];
        $columnsAligned = ['number', 'credits_display', 'period', 'score_display', 'status'];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title'           => 'AVANCE CURRICULAR',
            'heading'         => 'AVANCE CURRICULAR DEL ESTUDIANTE',
            'filename'        => 'avance_curricular_' . ($person['document_number'] ?: 'estudiante'),
            'date'            => $info->date,
            'protectSheet'    => false,
            'metaRows'        => $metaRows,
            'summary'         => $summary,
            'columns'         => $columns,
            'columnsAligned'  => $columnsAligned,
            'cycles'          => $cyclesWithCredits,
        ];

        return [$data, CurriculumProgressTemplate::class, 'exports/curriculum-progress'];
    }

    public static function exportDpiReport(Request $request, object $info)
    {
        $export = DpiReportRepository::exportData($request);
        $periodName = $export['period']['name'];

        $dateRange = 'Todas las sesiones registradas';
        if ($export['start_date'] && $export['end_date']) {
            $dateRange = 'Del ' . Carbon::parse($export['start_date'])->format('d/m/Y') . ' al ' . Carbon::parse($export['end_date'])->format('d/m/Y');
        } elseif ($export['start_date']) {
            $dateRange = 'Desde el ' . Carbon::parse($export['start_date'])->format('d/m/Y');
        } elseif ($export['end_date']) {
            $dateRange = 'Hasta el ' . Carbon::parse($export['end_date'])->format('d/m/Y');
        }

        $metaRows = [
            ['label' => 'PERIODO ACADÉMICO', 'value' => $periodName],
            ['label' => 'PROGRAMA DE ESTUDIOS', 'value' => $export['study_program_name']],
            ['label' => 'CICLO / TURNO', 'value' => $export['cycle_label'] . ' · ' . $export['shift_label']],
            ['label' => 'CONDICIÓN FILTRADA', 'value' => $export['condition_label']],
            ['label' => 'RANGO DE FECHAS', 'value' => $dateRange],
            ['label' => 'FECHA DE EMISIÓN', 'value' => $info->date],
        ];

        $columns = [
            'number'             => '#',
            'document_number'    => 'DNI',
            'student_names'      => 'APELLIDOS Y NOMBRES',
            'study_program'      => 'PROGRAMA DE ESTUDIOS',
            'course'             => 'UNIDAD DIDÁCTICA',
            'cycle_section'      => 'CICLO / TURNO / SEC.',
            'teacher_name'       => 'DOCENTE',
            'attended'           => 'P',
            'late'               => 'T',
            'absence'            => 'F',
            'total_classes'      => 'CLASES BASE',
            'absence_percentage' => '% INASIST.',
            'condition'          => 'CONDICIÓN',
        ];
        $columnsAligned = [
            'number',
            'document_number',
            'attended',
            'late',
            'absence',
            'total_classes',
            'absence_percentage',
            'condition',
        ];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title'           => 'DESAPROBADOS DPI',
            'heading'         => 'REPORTE DE ESTUDIANTES DESAPROBADOS POR INASISTENCIA (DPI)',
            'filename'        => 'reporte_desaprobados_dpi_' . $periodName,
            'date'            => $info->date,
            'paper'           => 'a4',
            'orientation'     => 'landscape',
            'protectSheet'    => false,
            'metaRows'        => $metaRows,
            'summary'         => $export['summary'],
            'columns'         => $columns,
            'columnsAligned'  => $columnsAligned,
            'rows'            => $export['rows'],
        ];

        return [$data, DpiReportTemplate::class, 'exports/dpi-report'];
    }

    public static function exportReportCard(Request $request, object $info)
    {
        $card = ReportCardRepository::get($request);
        $person = (object) $card['person'];
        $period = $card['period'];
        $enrollment = $card['enrollment'];
        $summary = $card['summary'];

        $metaRows = [
            ['label' => 'ESTUDIANTE', 'value' => $person->document_number . ' - ' . $person->names, 'bold' => true],
            ['label' => 'PROGRAMA DE ESTUDIOS', 'value' => $enrollment['study_program']],
            ['label' => 'PERIODO ACADÉMICO', 'value' => $period['formatted'] ?? $period['name']],
            ['label' => 'SEMESTRE / CICLO', 'value' => ($enrollment['cycle'] ?? '-') . ' · Turno: ' . ($enrollment['shift'] ?? '-') . ' · Estado: ' . ($enrollment['status'] ?? 'ACTIVO')],
            ['label' => 'FECHA DE EMISIÓN', 'value' => $info->date],
        ];

        $columns = [
            'number'          => '#',
            'course'          => 'UNIDAD DIDÁCTICA',
            'cycle'           => 'CICLO',
            'credits_display' => 'CRÉD.',
            'teacher'         => 'DOCENTE',
            'score_display'   => 'NOTA',
            'condition'       => 'CONDICIÓN',
        ];
        $columnsAligned = ['number', 'cycle', 'credits_display', 'score_display', 'condition'];

        $rows = array_values(array_map(function ($item, $idx) {
            return [
                'number'          => $idx + 1,
                'course'          => $item['course'],
                'cycle'           => $item['cycle'],
                'credits_display' => isset($item['credits']) && $item['credits'] !== null ? (string) $item['credits'] : '-',
                'teacher'         => $item['teacher'],
                'score_display'   => $item['score_display'],
                'condition'       => $item['condition'],
            ];
        }, $card['courses'], array_keys($card['courses'])));

        $ppsText = $summary['semester_average'] !== null
            ? number_format((float) $summary['semester_average'], 2, '.', '')
            : '-';

        $summaryLine = sprintf(
            'RESUMEN: U. Didácticas: %d | Aprobadas: %d | Desaprobadas: %d | Créditos: %d / %d | PPS: %s',
            $summary['total_courses'],
            $summary['approved_count'],
            $summary['failed_count'],
            $summary['approved_credits'] ?? 0,
            $summary['total_credits'] ?? 0,
            $ppsText
        );

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title'           => 'BOLETA DE NOTAS',
            'heading'         => 'BOLETA DE NOTAS DEL ESTUDIANTE',
            'filename'        => 'boleta_de_notas_' . ($person->document_number ?: 'alumno') . '_' . $period['name'],
            'date'            => $info->date,
            'protectSheet'    => false,
            'person'          => $person,
            'period'          => $period,
            'enrollment'      => $enrollment,
            'summary'         => $summary,
            'courses'         => $card['courses'],
            'metaRows'        => $metaRows,
            'columns'         => $columns,
            'columnsAligned'  => $columnsAligned,
            'rows'            => $rows,
            'summaryLine'     => $summaryLine,
        ];

        return [$data, ReportCardTemplate::class, 'exports/report-card'];
    }

    public static function exportStudentAttendance(Request $request, object $info)
    {
        $report = SecretaryAttendanceRepository::studentAttendance($request);
        $person = $report['person'];
        $summary = $report['summary'];

        $metaRows = [
            ['label' => 'ESTUDIANTE', 'value' => $person['document_number'] . ' - ' . $person['names']],
            ['label' => 'PERIODO ACADÉMICO', 'value' => $report['period'] ? $report['period']['name'] : 'Todos los periodos'],
            [
                'label' => 'RESUMEN GLOBAL',
                'value' => sprintf(
                    'Cursos: %d (con asistencia: %d) | Presentes (P): %d | Tardanzas (T): %d | Faltas (F): %d | Cursos DPI: %d',
                    $summary['total_courses'],
                    $summary['courses_with_attendance'],
                    $summary['attended'],
                    $summary['late'],
                    $summary['absence'],
                    $summary['dpi_courses']
                ),
            ],
            ['label' => 'FECHA DE EMISIÓN', 'value' => $info->date],
        ];

        $columns = [
            'number'             => '#',
            'period_name'        => 'PERIODO',
            'study_program'      => 'PROGRAMA DE ESTUDIOS',
            'course'             => 'UNIDAD DIDÁCTICA',
            'cycle_section'      => 'CICLO / TURNO / SEC.',
            'teacher_name'       => 'DOCENTE',
            'attended'           => 'P',
            'late'               => 'T',
            'absence'            => 'F',
            'absence_percentage' => '% INASIST.',
            'condition'          => 'CONDICIÓN',
        ];
        $columnsAligned = ['number', 'period_name', 'attended', 'late', 'absence', 'absence_percentage', 'condition'];

        $rows = array_values(array_map(function ($item, $idx) {
            return [
                'number'             => $idx + 1,
                'period_name'        => $item['period_name'],
                'study_program'      => $item['study_program'],
                'course'             => $item['course'],
                'cycle_section'      => 'Ciclo ' . $item['cycle'] . ' · ' . $item['shift'] . ' · Sec. ' . $item['section'],
                'teacher_name'       => $item['teacher_name'],
                'attended'           => $item['attended'],
                'late'               => $item['late'],
                'absence'            => $item['absence'],
                'absence_percentage' => $item['total_marked'] > 0 ? number_format((float) $item['absence_percentage'], 1) . '%' : '-',
                'condition'          => $item['condition'],
            ];
        }, $report['courses'], array_keys($report['courses'])));

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title'           => 'ASISTENCIA ESTUDIANTE',
            'heading'         => 'REPORTE DE ASISTENCIA INDIVIDUAL DEL ESTUDIANTE',
            'filename'        => 'asistencia_estudiante_' . ($person['document_number'] ?: 'alumno'),
            'date'            => $info->date,
            'paper'           => 'a4',
            'orientation'     => 'landscape',
            'protectSheet'    => false,
            'metaRows'        => $metaRows,
            'columns'         => $columns,
            'columnsAligned'  => $columnsAligned,
            'rows'            => $rows,
        ];

        return [$data, StudentAttendanceTemplate::class, 'exports/student-attendance'];
    }

    public static function exportAttendanceSummary(Request $request, object $info)
    {
        $export = SecretaryAttendanceRepository::exportSummaryData($request);
        $periodName = $export['period']['name'];

        $metaRows = [
            ['label' => 'PERIODO ACADÉMICO', 'value' => $periodName],
            ['label' => 'PROGRAMA DE ESTUDIOS', 'value' => $export['study_program_name']],
            ['label' => 'CICLO / TURNO', 'value' => $export['cycle_label'] . ' · ' . $export['shift_label']],
            [
                'label' => 'RESUMEN GENERAL',
                'value' => sprintf(
                    'Aulas mostradas: %d | Sesiones: %d | DPI: %d | En riesgo: %d',
                    count($export['rows']),
                    $export['summary']['sessions_count'] ?? 0,
                    $export['summary']['dpi_alerts'] ?? 0,
                    $export['summary']['risk_alerts'] ?? 0
                ),
            ],
            ['label' => 'FECHA DE EMISIÓN', 'value' => $info->date],
        ];

        $columns = [
            'number'         => '#',
            'study_program'  => 'PROGRAMA DE ESTUDIOS',
            'course'         => 'UNIDAD DIDÁCTICA',
            'cycle_section'  => 'CICLO / TURNO / SEC.',
            'teacher_name'   => 'DOCENTE',
            'students_count' => 'ALUMNOS',
            'sessions_count' => 'SES.',
            'attended_count' => 'P',
            'late_count'     => 'T',
            'absence_count'  => 'F',
            'risk_count'     => 'RIESGO',
            'dpi_count'      => 'DPI',
        ];
        $columnsAligned = ['number', 'students_count', 'sessions_count', 'attended_count', 'late_count', 'absence_count', 'risk_count', 'dpi_count'];

        $data = (object) [
            'institutionName' => $info->institutionName,
            'institutionLogo' => $info->institutionLogo,
            'applicationName' => $info->applicationName,
            'title'           => 'RESUMEN ASISTENCIAS',
            'heading'         => 'REPORTE GENERAL DE ASISTENCIA DE ESTUDIANTES',
            'filename'        => 'resumen_asistencia_estudiantes_' . $periodName,
            'date'            => $info->date,
            'paper'           => 'a4',
            'orientation'     => 'landscape',
            'protectSheet'    => false,
            'metaRows'        => $metaRows,
            'columns'         => $columns,
            'columnsAligned'  => $columnsAligned,
            'rows'            => $export['rows'],
        ];

        return [$data, AttendanceSummaryTemplate::class, 'exports/attendance-summary'];
    }
}
