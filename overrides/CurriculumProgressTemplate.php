<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class CurriculumProgressTemplate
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
    private const COLOR_PEND_BG = 'fff1f5f9';
    private const COLOR_PEND_TEXT = 'ff475569';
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
        $columns = $data->columns;
        $totalColumns = count($columns);
        $lastColIndex = $totalColumns + 1;
        $columnLast = Coordinate::stringFromColumnIndex($lastColIndex);

        HeaderTemplate::addHeader($sheet, $data, $totalColumns, $row);
        $row += 2;

        $titleRange = 'B' . $row . ':' . $columnLast . $row;
        HeaderTemplate::addCell($sheet, 'B' . $row, $data->heading ?? $data->title, 12, true, 'center', false);
        $sheet->mergeCells($titleRange);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle($titleRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_HEADER_DARK);
        $sheet->getStyle($titleRange)->getFont()->getColor()->setARGB('ffffffff');

        $row++;
        $metaStart = $row;
        foreach ($data->metaRows as $metaItem) {
            HeaderTemplate::addCell($sheet, 'B' . $row, $metaItem['label'], 9, true, 'left', false);
            $sheet->mergeCells('B' . $row . ':C' . $row);
            $sheet->getStyle('B' . $row . ':C' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_META_BG);
            $sheet->getStyle('B' . $row . ':C' . $row)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);

            HeaderTemplate::addCell($sheet, 'D' . $row, $metaItem['value'], 9, !empty($metaItem['bold']), 'left', false);
            $sheet->mergeCells('D' . $row . ':' . $columnLast . $row);
            $sheet->getRowDimension($row)->setRowHeight(18);
            $row++;
        }
        $sheet->getStyle('B' . $metaStart . ':' . $columnLast . ($row - 1))
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

        $row++;

        foreach ($data->cycles as $cycle) {
            $courses = $cycle['courses'] ?? [];
            if (count($courses) === 0) {
                continue;
            }

            $cycleRange = 'B' . $row . ':' . $columnLast . $row;
            $cycleLabel = sprintf(
                'CICLO %s — Aprobadas: %d / %d | Créditos: %d / %d',
                $cycle['name'],
                $cycle['approved_courses'] ?? 0,
                $cycle['total_courses'] ?? count($courses),
                $cycle['approved_credits'] ?? 0,
                $cycle['total_credits'] ?? 0
            );
            HeaderTemplate::addCell($sheet, 'B' . $row, $cycleLabel, 9.5, true, 'left', false);
            $sheet->mergeCells($cycleRange);
            $sheet->getStyle($cycleRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_META_BG);
            $sheet->getStyle($cycleRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($cycleRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $sheet->getRowDimension($row)->setRowHeight(20);

            $row++;
            $colIdx = 2;
            $columnMap = [];
            foreach ($columns as $key => $label) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx);
                $align = in_array($key, $data->columnsAligned, true) ? 'center' : 'left';
                HeaderTemplate::addCell($sheet, $colLetter . $row, $label, 9, true, $align, false);
                $columnMap[$key] = $colLetter;
                $colIdx++;
            }
            $headerRange = 'B' . $row . ':' . $columnLast . $row;
            $sheet->getRowDimension($row)->setRowHeight(20);
            $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_HEADER_SUB);
            $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB('ffffffff');
            $sheet->getStyle($headerRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

            $dataStart = $row + 1;
            foreach ($courses as $idx => $course) {
                $row++;
                $status = (string) ($course['status'] ?? 'PENDIENTE');
                foreach ($columns as $key => $label) {
                    $colLetter = $columnMap[$key];
                    $coord = $colLetter . $row;
                    $align = in_array($key, $data->columnsAligned, true) ? 'center' : 'left';
                    $val = $key === 'number' ? ($idx + 1) : ($course[$key] ?? '-');
                    $sheet->setCellValue($coord, $val);
                    $sheet->getStyle($coord)->getFont()->setSize(9)->setBold(in_array($key, ['score_display', 'status'], true));
                    $sheet->getStyle($coord)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal($align)->setWrapText(true);
                }
                if (($idx % 2) === 1) {
                    $sheet->getStyle('B' . $row . ':' . $columnLast . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_STRIPE);
                }
                if (isset($columnMap['status'])) {
                    $stCoord = $columnMap['status'] . $row;
                    if ($status === 'APROBADO') {
                        $sheet->getStyle($stCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_OK_BG);
                        $sheet->getStyle($stCoord)->getFont()->getColor()->setARGB(self::COLOR_OK_TEXT);
                    } elseif (str_starts_with($status, 'DESAPROBADO')) {
                        $sheet->getStyle($stCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_BAD_BG);
                        $sheet->getStyle($stCoord)->getFont()->getColor()->setARGB(self::COLOR_BAD_TEXT);
                    } elseif ($status === 'EN CURSO') {
                        $sheet->getStyle($stCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_WARN_BG);
                        $sheet->getStyle($stCoord)->getFont()->getColor()->setARGB(self::COLOR_WARN_TEXT);
                    } else {
                        $sheet->getStyle($stCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_PEND_BG);
                        $sheet->getStyle($stCoord)->getFont()->getColor()->setARGB(self::COLOR_PEND_TEXT);
                    }
                }
                $sheet->getRowDimension($row)->setRowHeight(18);
            }
            $sheet->getStyle('B' . $dataStart . ':' . $columnLast . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $row += 2;
        }

        $widths = [
            'A' => 3,
            'B' => 6,
            'C' => 40,
            'D' => 9,
            'E' => 11,
            'F' => 9,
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
