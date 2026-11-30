<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class AttendanceConsolidatedTemplate
{
    private const COLOR_HEADER_DARK = 'ff1f3864';
    private const COLOR_HEADER_SUB = 'ff2f5597';
    private const COLOR_META_BG = 'ffd9e2f3';
    private const COLOR_STRIPE = 'fff7f9fc';
    private const COLOR_BORDER = 'ff8ea9db';
    private const COLOR_DPI_BG = 'fffee2e2';
    private const COLOR_DPI_TEXT = 'ff991b1b';
    private const COLOR_REG_BG = 'ffdcfce7';
    private const COLOR_REG_TEXT = 'ff166534';
    private const COLOR_LATE_TEXT = 'ffb45309';

    public static function template($sheet, $data)
    {
        if (empty($data->hasDpiSummary)) {
            return self::legacyTemplate($sheet, $data);
        }

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $row = 1;

        $assistancesDates = array_keys((array) $data->rows);
        $assistancesDatesCount = count($assistancesDates);

        $fixedColumns = array_filter(
            $data->columns,
            fn ($key) => $key !== 'assistance',
            ARRAY_FILTER_USE_KEY
        );
        $summaryColumns = $data->summaryColumns ?? [];

        $totalDataColumns = count($fixedColumns) + $assistancesDatesCount + count($summaryColumns);
        $lastColIndex = $totalDataColumns + 1; // Data starts at column B (index 2)
        $columnLast = Coordinate::stringFromColumnIndex($lastColIndex);

        HeaderTemplate::addHeader($sheet, $data, $totalDataColumns, $row);

        $row += 2;

        // Title banner
        $coordinate = 'B' . $row;
        $heading = $data->heading ?? $data->title;
        HeaderTemplate::addCell($sheet, $coordinate, $heading, 12, true, 'center', false);
        $range = $coordinate . ':' . $columnLast . $row;
        $sheet->mergeCells($range);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle($range)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB(self::COLOR_HEADER_DARK);
        $sheet->getStyle($range)->getFont()->getColor()->setARGB('ffffffff');
        $sheet->getStyle($range)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB(self::COLOR_BORDER);

        $row++;

        // Metadata block
        $rowInitial = $row;
        $metaEndCol = Coordinate::stringFromColumnIndex(min($lastColIndex, 4));
        $metaValueStartCol = Coordinate::stringFromColumnIndex(min($lastColIndex, 5));

        foreach ($data->classroomColumns as $key => $label) {
            $coordLabel = 'B' . $row;
            HeaderTemplate::addCell($sheet, $coordLabel, $label, 9, true, 'left', false);
            $labelRange = $coordLabel . ':' . $metaEndCol . $row;
            $sheet->mergeCells($labelRange);
            $sheet->getStyle($labelRange)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB(self::COLOR_META_BG);
            $sheet->getStyle($labelRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);

            $coordVal = $metaValueStartCol . $row;
            HeaderTemplate::addCell($sheet, $coordVal, $data->classroomRows[$key] ?? '-', 9, false, 'left', false);
            $valRange = $coordVal . ':' . $columnLast . $row;
            $sheet->mergeCells($valRange);

            $sheet->getRowDimension($row)->setRowHeight(17);
            $row++;
        }

        $sheet->getStyle('B' . $rowInitial . ':' . $columnLast . ($row - 1))
            ->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB(self::COLOR_BORDER);

        $row++;

        // Table header (2 rows)
        $rowHeaderTop = $row;
        $rowHeaderBottom = $row + 1;
        $sheet->getRowDimension($rowHeaderTop)->setRowHeight(22);
        $sheet->getRowDimension($rowHeaderBottom)->setRowHeight(54);

        $colIndex = 2;
        $fixedIndexes = [];

        foreach ($fixedColumns as $key => $label) {
            $colLetter = Coordinate::stringFromColumnIndex($colIndex);
            $coord = $colLetter . $rowHeaderTop;
            $alignment = in_array($key, $data->columnsAligned) ? 'center' : 'left';
            HeaderTemplate::addCell($sheet, $coord, $label, 9, true, $alignment, false);

            $mergeRange = $colLetter . $rowHeaderTop . ':' . $colLetter . $rowHeaderBottom;
            $sheet->mergeCells($mergeRange);
            $sheet->getStyle($mergeRange)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($mergeRange)->getFont()->getColor()->setARGB('ffffffff');

            $fixedIndexes[$key] = $colIndex;
            $colIndex++;
        }

        // Assistance group header + date sub-headers
        $dateStartIndex = $colIndex;
        if ($assistancesDatesCount > 0) {
            $dateStartLetter = Coordinate::stringFromColumnIndex($dateStartIndex);
            $dateEndLetter = Coordinate::stringFromColumnIndex($dateStartIndex + $assistancesDatesCount - 1);
            $coord = $dateStartLetter . $rowHeaderTop;
            HeaderTemplate::addCell($sheet, $coord, $data->columns['assistance'] ?? 'ASISTENCIA', 9, true, 'center', false);
            $assistMerge = $dateStartLetter . $rowHeaderTop . ':' . $dateEndLetter . $rowHeaderTop;
            $sheet->mergeCells($assistMerge);
            $sheet->getStyle($assistMerge)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($assistMerge)->getFont()->getColor()->setARGB('ffffffff');

            foreach ($assistancesDates as $date) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                $coordDate = $colLetter . $rowHeaderBottom;
                $formattedDate = date('d/m/Y', strtotime($date));
                HeaderTemplate::addCell($sheet, $coordDate, $formattedDate, 8, true, 'center', false);
                $sheet->getStyle($coordDate)->getAlignment()->setTextRotation(90);
                $sheet->getStyle($coordDate)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB(self::COLOR_HEADER_SUB);
                $sheet->getStyle($coordDate)->getFont()->getColor()->setARGB('ffffffff');
                $sheet->getColumnDimension($colLetter)->setWidth(4.5);
                $colIndex++;
            }
        }

        // Summary & DPI columns
        $summaryIndexes = [];
        if (count($summaryColumns) > 0) {
            $sumStartLetter = Coordinate::stringFromColumnIndex($colIndex);
            $sumEndLetter = Coordinate::stringFromColumnIndex($colIndex + count($summaryColumns) - 1);
            $coord = $sumStartLetter . $rowHeaderTop;
            HeaderTemplate::addCell($sheet, $coord, 'RESUMEN / CONTROL DPI', 9, true, 'center', false);
            $sumMerge = $sumStartLetter . $rowHeaderTop . ':' . $sumEndLetter . $rowHeaderTop;
            $sheet->mergeCells($sumMerge);
            $sheet->getStyle($sumMerge)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($sumMerge)->getFont()->getColor()->setARGB('ffffffff');

            foreach ($summaryColumns as $key => $label) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                $coordSub = $colLetter . $rowHeaderBottom;
                HeaderTemplate::addCell($sheet, $coordSub, $label, 8.5, true, 'center', false);
                $sheet->getStyle($coordSub)->getAlignment()->setWrapText(true);
                $sheet->getStyle($coordSub)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB(self::COLOR_HEADER_SUB);
                $sheet->getStyle($coordSub)->getFont()->getColor()->setARGB('ffffffff');

                $width = match ($key) {
                    'attended', 'late', 'absence' => 5.5,
                    'absence_percentage' => 11.5,
                    'condition' => 20,
                    default => 10,
                };
                $sheet->getColumnDimension($colLetter)->setWidth($width);

                $summaryIndexes[$key] = $colIndex;
                $colIndex++;
            }
        }

        // Set fixed column widths
        if (isset($fixedIndexes['id'])) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($fixedIndexes['id']))->setWidth(5);
        }
        if (isset($fixedIndexes['document_number'])) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($fixedIndexes['document_number']))->setWidth(12);
        }
        if (isset($fixedIndexes['person'])) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($fixedIndexes['person']))->setWidth(38);
        }

        // Lookup map [date][person_id] => 'P'|'F'|'T'|''
        $attendanceMap = [];
        foreach ($data->rows as $dateKey => $dateRows) {
            foreach ($dateRows as $entry) {
                $attendanceMap[$dateKey][$entry['person_id']] = $entry['assistance'] ?? '';
            }
        }

        // Participant rows
        $row = $rowHeaderBottom;
        foreach ($data->participants as $indexParticipant => $participant) {
            $row++;
            $sheet->getRowDimension($row)->setRowHeight(18);
            $isStriped = ($indexParticipant + 1) % 2 !== 0;

            if ($isStriped) {
                $sheet->getStyle('B' . $row . ':' . $columnLast . $row)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB(self::COLOR_STRIPE);
            }

            foreach ($fixedIndexes as $key => $idx) {
                $colLetter = Coordinate::stringFromColumnIndex($idx);
                $coord = $colLetter . $row;
                $alignment = in_array($key, $data->columnsAligned) ? 'center' : 'left';
                if ($key === 'id') {
                    HeaderTemplate::addCell($sheet, $coord, $indexParticipant + 1, 9, false, $alignment, false);
                } elseif ($key === 'document_number') {
                    $doc = (string) ($participant['document_number'] ?? '-');
                    $sheet->setCellValueExplicit($coord, $doc, DataType::TYPE_STRING);
                    $sheet->getStyle($coord)->getFont()->setSize(9);
                    $sheet->getStyle($coord)->getAlignment()
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                } else {
                    HeaderTemplate::addCell($sheet, $coord, $participant[$key] ?? 'SIN DATOS', 9, false, $alignment, false);
                }
            }

            foreach ($assistancesDates as $indexDate => $dateKey) {
                $colLetter = Coordinate::stringFromColumnIndex($dateStartIndex + $indexDate);
                $coord = $colLetter . $row;
                $mark = $attendanceMap[$dateKey][$participant['id']] ?? '';
                HeaderTemplate::addCell($sheet, $coord, $mark, 9, $mark === 'F', 'center', false);
                if ($mark === 'F') {
                    $sheet->getStyle($coord)->getFont()->getColor()->setARGB(self::COLOR_DPI_TEXT);
                } elseif ($mark === 'T') {
                    $sheet->getStyle($coord)->getFont()->getColor()->setARGB(self::COLOR_LATE_TEXT);
                }
            }

            $isDpi = !empty($participant['is_dpi']);
            $isRisk = !empty($participant['is_risk']);
            $condition = $participant['condition'] ?? '-';

            foreach ($summaryIndexes as $key => $idx) {
                $colLetter = Coordinate::stringFromColumnIndex($idx);
                $coord = $colLetter . $row;

                if ($key === 'absence_percentage') {
                    $pct = ($participant['total_marked'] ?? 0) > 0
                        ? ((float) ($participant['absence_percentage'] ?? 0)) / 100
                        : 0;
                    HeaderTemplate::addCell($sheet, $coord, $pct, 9, $isDpi || $isRisk, 'center', false);
                    $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('0.0%');
                    if ($isDpi) {
                        $sheet->getStyle($coord)->getFont()->getColor()->setARGB(self::COLOR_DPI_TEXT);
                    } elseif ($isRisk) {
                        $sheet->getStyle($coord)->getFont()->getColor()->setARGB(self::COLOR_LATE_TEXT);
                    }
                } elseif ($key === 'condition') {
                    HeaderTemplate::addCell($sheet, $coord, $condition, 9, $isDpi || $isRisk, 'center', false);
                    if ($isDpi || $condition === 'DPI' || $condition === 'DESAPROBADO (DPI)') {
                        $sheet->getStyle($coord)->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB(self::COLOR_DPI_BG);
                        $sheet->getStyle($coord)->getFont()->getColor()->setARGB(self::COLOR_DPI_TEXT);
                    } elseif ($isRisk || $condition === 'EN RIESGO') {
                        $sheet->getStyle($coord)->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB('fffef3c7');
                        $sheet->getStyle($coord)->getFont()->getColor()->setARGB('ff92400e');
                    } elseif ($condition === 'REGULAR') {
                        $sheet->getStyle($coord)->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB(self::COLOR_REG_BG);
                        $sheet->getStyle($coord)->getFont()->getColor()->setARGB(self::COLOR_REG_TEXT);
                    }
                } else {
                    $val = $participant[$key] ?? 0;
                    HeaderTemplate::addCell($sheet, $coord, $val, 9, $key === 'absence' && $isDpi, 'center', false);
                    if ($key === 'absence' && $isDpi) {
                        $sheet->getStyle($coord)->getFont()->getColor()->setARGB(self::COLOR_DPI_TEXT);
                    }
                }
            }
        }
        $rowFinish = $row;

        $tableRange = 'B' . $rowHeaderTop . ':' . $columnLast . $rowFinish;
        $sheet->getStyle($tableRange)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB(self::COLOR_BORDER);

        // Summary & DPI Footer for Unidad Academica
        $summary = $data->summary ?? [];
        $dpiThreshold = (float) ($summary['dpi_threshold'] ?? 30);
        $dpiBaseSessions = (int) ($summary['dpi_base_sessions'] ?? 16);
        $dpiMinAbsences = (int) ($summary['dpi_min_absences'] ?? 5);
        $row += 2;
        $summaryLine = sprintf(
            'RESUMEN UNIDAD ACADÉMICA — Total estudiantes: %d | Sesiones evaluadas en el rango: %d | Regulares: %d | En condición DPI (>= %.0f%% de %d ses. / desde %d F): %d',
            $summary['total_students'] ?? count($data->participants),
            $summary['dates_count'] ?? $assistancesDatesCount,
            $summary['regular_count'] ?? 0,
            $dpiThreshold,
            $dpiBaseSessions,
            $dpiMinAbsences,
            $summary['dpi_count'] ?? 0
        );
        HeaderTemplate::addCell($sheet, 'B' . $row, $summaryLine, 9, true, 'left', false);
        $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
        $sheet->getStyle('B' . $row . ':' . $columnLast . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB(self::COLOR_META_BG);
        $sheet->getStyle('B' . $row)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);
        $sheet->getRowDimension($row)->setRowHeight(20);

        if (!empty($summary['is_partial_range'])) {
            $row++;
            $courseDpiNames = collect($summary['course_dpi_students'] ?? [])
                ->map(fn ($s) => $s['document_number'] . ' - ' . $s['person'] . ' (' . $s['absence_percentage'] . '%)')
                ->implode('; ');
            $noteText = sprintf(
                'Control acumulado de la Unidad Didáctica (%d sesiones totales registradas): %s',
                $summary['total_course_dates'] ?? 0,
                $courseDpiNames !== ''
                    ? 'Estudiantes en DPI acumulado: ' . $courseDpiNames
                    : sprintf('Ningún estudiante alcanza el %.0f%% acumulado.', $dpiThreshold)
            );
            HeaderTemplate::addCell($sheet, 'B' . $row, $noteText, 8.5, false, 'left', false);
            $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
            $sheet->getStyle('B' . $row)->getAlignment()->setWrapText(true);
            $sheet->getRowDimension($row)->setRowHeight(18);
        }

        $row++;
        if (!empty($summary['date_sessions']) && is_array($summary['date_sessions'])) {
            $sessionList = [];
            foreach ($summary['date_sessions'] as $dKey => $sTitle) {
                $sessionList[] = date('d/m/Y', strtotime((string) $dKey)) . ': ' . $sTitle;
            }
            if (!empty($sessionList)) {
                $sessionLine = 'Sesiones vinculadas: ' . implode(' | ', $sessionList);
                HeaderTemplate::addCell($sheet, 'B' . $row, $sessionLine, 8, false, 'left', false);
                $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
                $sheet->getStyle('B' . $row)->getAlignment()->setWrapText(true);
                $row++;
            }
        }

        $legend = sprintf(
            'Leyenda: P = Presente | T = Tardanza | F = Falta (Inasistencia) | %% Inasist. = F / %d × 100 | DPI = Desaprobación por Inasistencias (>= %.0f%% de %d sesiones = desde %d faltas).',
            $dpiBaseSessions,
            $dpiThreshold,
            $dpiBaseSessions,
            $dpiMinAbsences
        );
        HeaderTemplate::addCell($sheet, 'B' . $row, $legend, 8, false, 'left', false);
        $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);

        // Signature block
        $row += 3;
        $midColIndex = (int) floor((2 + $lastColIndex) / 2);
        $leftEndCol = Coordinate::stringFromColumnIndex(max(3, $midColIndex - 1));
        $rightStartCol = Coordinate::stringFromColumnIndex(min($lastColIndex, $midColIndex + 1));

        $sheet->getStyle('B' . $row . ':' . $leftEndCol . $row)->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(Color::COLOR_BLACK);
        HeaderTemplate::addCell($sheet, 'B' . $row, 'DOCENTE: ' . ($summary['teacher_name'] ?? '-'), 8.5, true, 'center', false);
        $sheet->mergeCells('B' . $row . ':' . $leftEndCol . $row);

        $sheet->getStyle($rightStartCol . $row . ':' . $columnLast . $row)->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(Color::COLOR_BLACK);
        HeaderTemplate::addCell($sheet, $rightStartCol . $row, 'JEFE DE UNIDAD ACADÉMICA', 8.5, true, 'center', false);
        $sheet->mergeCells($rightStartCol . $row . ':' . $columnLast . $row);

        return $sheet;
    }

    private static function legacyTemplate($sheet, $data)
    {
        $row = 1;

        $assistancesDates = array_keys((array) $data->rows);
        $assistancesDatesCount = count($assistancesDates);
        if ($assistancesDatesCount < 25) {
            $missingDatesCount = 25 - $assistancesDatesCount;
            $missingDates = array_fill(0, $missingDatesCount, "-1");
            $assistancesDates = array_merge($assistancesDates, $missingDates);
        }

        $totalColumns = count($data->columns) + count($assistancesDates);
        $columnLast = Coordinate::stringFromColumnIndex($totalColumns);

        HeaderTemplate::addHeader($sheet, $data, $totalColumns - 1, $row);

        $row++;
        $row++;
        $coordinate = 'B' . $row;
        HeaderTemplate::addCell($sheet, $coordinate, $data->title, 12, true, 'center');
        $range = $coordinate . ':' . $columnLast . $row;
        $sheet->mergeCells($range);
        $borders = $sheet->getStyle($range)->getBorders();
        $borders->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB(Color::COLOR_BLACK);

        $row++;

        $rowInitial = $row;
        foreach ($data->classroomColumns as $key => $column) {
            $coordinate = 'B' . $row;
            HeaderTemplate::addCell($sheet, $coordinate, $column, 10, true);
            $range = $coordinate . ':C' . $row;
            $sheet->mergeCells($range);

            $coordinate = 'D' . $row;
            HeaderTemplate::addCell($sheet, $coordinate, $data->classroomRows[$key], 10, false);
            $range = $coordinate . ':' . $columnLast . $row;
            $sheet->mergeCells($range);
            $row++;
        }

        $index = 2;
        $indexes = [];
        foreach ($data->columns as $key => $column) {
            $columnLetter = Coordinate::stringFromColumnIndex($index);
            $coordinate = $columnLetter . $row;
            $alignment = in_array($key, $data->columnsAligned) ? 'center' : 'left';
            HeaderTemplate::addCell($sheet, $coordinate, $column, 10, true, $alignment, ($key == 'id' || $key == 'person'));

            if ($key == 'assistance') {
                $range = $coordinate . ':' . $columnLast . $row;
                $sheet->mergeCells($range);
            } else {
                $range = $coordinate . ':' . $columnLetter . ($row + 1);
                $sheet->mergeCells($range);
            }

            $indexes[$key] = $index;
            $index++;
        }
        $row++;

        $index = 4;
        foreach ($assistancesDates as $date) {
            $formattedDate = $date != "-1" ? date('d/m/Y', strtotime($date)) : "";
            $columnLetter = Coordinate::stringFromColumnIndex($index);
            $coordinate = $columnLetter . $row;
            HeaderTemplate::addCell($sheet, $coordinate, $formattedDate, 10, true, 'center', $date != "-1");
            $sheet->getStyle($coordinate)->getAlignment()->setTextRotation(90);

            if ($date == "-1") {
                $sheet->getColumnDimension($columnLetter)->setWidth(3.5);
            }

            $index++;
        }
        $rowAssistance = $row;

        foreach ($data->participants as $indexparticipant => $participant) {
            $row++;
            foreach ($participant as $key => $value) {
                if (!isset($indexes[$key])) continue;
                $columnLetter = Coordinate::stringFromColumnIndex($indexes[$key]);
                $coordinate = $columnLetter . $row;
                $value = $key == 'id' ? $indexparticipant + 1 : $value ?? 'SIN DATOS';
                $alignment = in_array($key, $data->columnsAligned) ? 'center' : 'left';
                HeaderTemplate::addCell($sheet, $coordinate, $value, 10, false, $alignment);
            }

            if (($indexparticipant + 1) % 2 != 0) {
                $sheet->getStyle('B' . $row . ':' . $columnLast . $row)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('ff' . 'f5f5f5');
            }
        }
        $rowFinish = $row;

        foreach ($assistancesDates as $indexDate => $assistancesDate) {
            $columnLetter = Coordinate::stringFromColumnIndex($indexDate + 4);
            $row = $rowAssistance;

            if (!isset($data->rows[$assistancesDate])) continue;
            foreach ($data->participants as $indexparticipant => $participant) {
                $row++;
                $assistanceParticipant = array_filter($data->rows[$assistancesDate], function ($row) use ($participant) {
                    return $row['person_id'] == $participant['id'];
                });
                $assistanceParticipant = reset($assistanceParticipant);
                $coordinate = $columnLetter . $row;
                $value = $assistanceParticipant ? $assistanceParticipant["assistance"] : '';
                HeaderTemplate::addCell($sheet, $coordinate, $value, 10, false, 'center');
            }
        }

        $minColumns = 28;
        if ($totalColumns < $minColumns) {
            $columnLetter = Coordinate::stringFromColumnIndex($totalColumns + 1);
            $sheet->insertNewColumnBefore($columnLetter, $minColumns - $totalColumns);
            $totalColumns = $minColumns;
            $columnLast = Coordinate::stringFromColumnIndex($minColumns);
        }

        $range = 'B' . $rowInitial . ':' . $columnLast . $rowFinish;
        $borders = $sheet->getStyle($range)->getBorders();
        $borders->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB(Color::COLOR_BLACK);

        return $sheet;
    }
}
