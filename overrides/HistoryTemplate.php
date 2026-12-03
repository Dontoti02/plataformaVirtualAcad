<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class HistoryTemplate
{
    private const COLOR_HEADER_DARK = 'ff1f3864';
    private const COLOR_HEADER_SUB = 'ff2f5597';
    private const COLOR_META_BG = 'ffd9e2f3';
    private const COLOR_OK_BG = 'ffdcfce7';
    private const COLOR_OK_TEXT = 'ff166534';
    private const COLOR_BAD_BG = 'fffee2e2';
    private const COLOR_BAD_TEXT = 'ff991b1b';
    private const COLOR_WARN_BG = 'fffef3c7';
    private const COLOR_WARN_TEXT = 'ff92400e';
    private const COLOR_STRIPE = 'fff7f9fc';
    private const COLOR_BORDER = 'ff8ea9db';

    public static function template($sheet, $data)
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $row = 1;
        $totalColumns = count($data->columns);
        $lastColIndex = $totalColumns + 1;
        $columnLast = Coordinate::stringFromColumnIndex($lastColIndex);

        HeaderTemplate::addHeader($sheet, $data, $totalColumns, $row);
        $row += 2;

        $titleRange = 'B' . $row . ':' . $columnLast . $row;
        HeaderTemplate::addCell($sheet, 'B' . $row, $data->title, 12, true, 'center', false);
        $sheet->mergeCells($titleRange);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle($titleRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_HEADER_DARK);
        $sheet->getStyle($titleRange)->getFont()->getColor()->setARGB('ffffffff');
        $sheet->getStyle($titleRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

        $row++;
        $metaRows = [
            ['ESTUDIANTE', $data->student],
            ['PROGRAMA DE ESTUDIOS', $data->studyProgram ?? '-'],
            ['FECHA DE EMISIÓN', $data->date],
        ];
        if (!empty($data->summary)) {
            $s = $data->summary;
            $metaRows[] = [
                'RESUMEN GENERAL',
                sprintf(
                    'U. Didácticas: %d | Aprobadas: %d | Desaprobadas: %d | Créditos: %d / %d | PPA General: %s',
                    $s['total_courses'] ?? 0,
                    $s['approved_courses'] ?? 0,
                    $s['failed_courses'] ?? 0,
                    $s['approved_credits'] ?? 0,
                    $s['total_credits'] ?? 0,
                    number_format((float) ($s['accumulated_average'] ?? 0), 2, '.', '')
                ),
            ];
        }

        $metaStart = $row;
        foreach ($metaRows as [$label, $val]) {
            HeaderTemplate::addCell($sheet, 'B' . $row, $label, 9, true, 'left', false);
            $sheet->mergeCells('B' . $row . ':C' . $row);
            $sheet->getStyle('B' . $row . ':C' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_META_BG);
            $sheet->getStyle('B' . $row . ':C' . $row)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);

            HeaderTemplate::addCell($sheet, 'D' . $row, $val, 9, false, 'left', false);
            $sheet->mergeCells('D' . $row . ':' . $columnLast . $row);
            $sheet->getRowDimension($row)->setRowHeight(18);
            $row++;
        }
        $sheet->getStyle('B' . $metaStart . ':' . $columnLast . ($row - 1))
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

        $row++;

        foreach ($data->rows as $period) {
            $courses = is_array($period['courses']) ? $period['courses'] : $period['courses']->toArray();
            $total = count($courses);
            if ($total == 0) {
                continue;
            }

            $periodRange = 'B' . $row . ':' . $columnLast . $row;
            $periodText = 'SEMESTRE: ' . $period['name'] . '   |   PPS: ' . $period['semester_average'] . '   |   PPA: ' . $period['accumulated_average'];
            HeaderTemplate::addCell($sheet, 'B' . $row, $periodText, 9.5, true, 'left', false);
            $sheet->mergeCells($periodRange);
            $sheet->getStyle($periodRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_META_BG);
            $sheet->getStyle($periodRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($periodRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $sheet->getRowDimension($row)->setRowHeight(20);

            $row++;
            $index = 2;
            $indexes = [];
            foreach ($data->columns as $key => $column) {
                $columnLetter = Coordinate::stringFromColumnIndex($index);
                $alignment = in_array($key, $data->columnsAligned) ? 'center' : 'left';
                HeaderTemplate::addCell($sheet, $columnLetter . $row, $column, 9, true, $alignment, false);
                $indexes[$key] = $index;
                $index++;
            }

            $headerRange = 'B' . $row . ':' . $columnLast . $row;
            $sheet->getRowDimension($row)->setRowHeight(20);
            $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_HEADER_SUB);
            $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB('ffffffff');
            $sheet->getStyle($headerRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

            $dataStart = $row + 1;
            foreach ($courses as $indexCourse => $course) {
                $row++;
                $courseArr = is_array($course) ? $course : (array) $course;
                $cond = (string) ($courseArr['condition'] ?? '');

                foreach ($data->columns as $key => $colTitle) {
                    if (!isset($indexes[$key])) {
                        continue;
                    }
                    $columnLetter = Coordinate::stringFromColumnIndex($indexes[$key]);
                    $coordinate = $columnLetter . $row;
                    $value = $key === 'id' ? $indexCourse + 1 : ($courseArr[$key] ?? '-');
                    $alignment = in_array($key, $data->columnsAligned) ? 'center' : 'left';
                    HeaderTemplate::addCell($sheet, $coordinate, $value, 9, in_array($key, ['score_display', 'condition'], true), $alignment, false);
                }

                if (($indexCourse % 2) === 1) {
                    $sheet->getStyle('B' . $row . ':' . $columnLast . $row)
                        ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_STRIPE);
                }
                if (isset($indexes['condition'])) {
                    $condLetter = Coordinate::stringFromColumnIndex($indexes['condition']);
                    $condCoord = $condLetter . $row;
                    if ($cond === 'APROBADO') {
                        $sheet->getStyle($condCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_OK_BG);
                        $sheet->getStyle($condCoord)->getFont()->getColor()->setARGB(self::COLOR_OK_TEXT);
                    } elseif (str_starts_with($cond, 'DESAPROBADO')) {
                        $sheet->getStyle($condCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_BAD_BG);
                        $sheet->getStyle($condCoord)->getFont()->getColor()->setARGB(self::COLOR_BAD_TEXT);
                    } elseif ($cond === 'EN CURSO') {
                        $sheet->getStyle($condCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_WARN_BG);
                        $sheet->getStyle($condCoord)->getFont()->getColor()->setARGB(self::COLOR_WARN_TEXT);
                    }
                }
                $sheet->getRowDimension($row)->setRowHeight(18);
            }

            $sheet->getStyle('B' . $dataStart . ':' . $columnLast . $row)
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

            $row++;
            HeaderTemplate::addCell($sheet, 'B' . $row, 'NRO. DE UNIDADES DIDÁCTICAS: ' . $total . '   |   CRÉDITOS DEL SEMESTRE: ' . ($period['semester_credits'] ?? 0), 8.5, true, 'left', false);
            $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
            $row += 2;
        }

        $widths = [
            'A' => 3,
            'B' => 6,
            'C' => 9,
            'D' => 40,
            'E' => 9,
            'F' => 10,
            'G' => 20,
        ];
        foreach ($widths as $col => $w) {
            if (Coordinate::columnIndexFromString($col) <= $lastColIndex) {
                $sheet->getColumnDimension($col)->setAutoSize(false);
                $sheet->getColumnDimension($col)->setWidth($w);
            }
        }

        return $sheet;
    }
}
