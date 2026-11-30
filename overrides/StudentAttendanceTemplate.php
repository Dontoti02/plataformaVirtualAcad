<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class StudentAttendanceTemplate
{
    private const COLOR_HEADER_DARK = 'ff1f3864';
    private const COLOR_HEADER_SUB = 'ff2f5597';
    private const COLOR_META_BG = 'ffd9e2f3';
    private const COLOR_DPI_BG = 'fffee2e2';
    private const COLOR_DPI_TEXT = 'ff991b1b';
    private const COLOR_RISK_BG = 'fffef3c7';
    private const COLOR_RISK_TEXT = 'ff92400e';
    private const COLOR_OK_BG = 'ffdcfce7';
    private const COLOR_OK_TEXT = 'ff166534';
    private const COLOR_STRIPE = 'fff7f9fc';
    private const COLOR_BORDER = 'ff8ea9db';

    public static function template($sheet, $data)
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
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
            HeaderTemplate::addCell($sheet, 'D' . $row, $metaItem['value'], 9, false, 'left', false);
            $sheet->mergeCells('D' . $row . ':' . $columnLast . $row);
            $sheet->getRowDimension($row)->setRowHeight(18);
            $row++;
        }
        $sheet->getStyle('B' . $metaStart . ':' . $columnLast . ($row - 1))
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

        $row++;
        $headerRow = $row;
        $colIdx = 2;
        $columnMap = [];
        foreach ($columns as $key => $label) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $align = in_array($key, $data->columnsAligned, true) ? 'center' : 'left';
            HeaderTemplate::addCell($sheet, $colLetter . $headerRow, $label, 9, true, $align, false);
            $columnMap[$key] = $colLetter;
            $colIdx++;
        }
        $headerRange = 'B' . $headerRow . ':' . $columnLast . $headerRow;
        $sheet->getRowDimension($headerRow)->setRowHeight(21);
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_HEADER_SUB);
        $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB('ffffffff');
        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

        $rows = $data->rows ?? [];
        $dataStart = $headerRow + 1;
        foreach ($rows as $idx => $item) {
            $row++;
            $cond = (string) ($item['condition'] ?? '');
            foreach ($columns as $key => $label) {
                $colLetter = $columnMap[$key];
                $coord = $colLetter . $row;
                $align = in_array($key, $data->columnsAligned, true) ? 'center' : 'left';
                $sheet->setCellValue($coord, $item[$key] ?? '-');
                $sheet->getStyle($coord)->getFont()->setSize(9)->setBold($key === 'condition');
                $sheet->getStyle($coord)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal($align)->setWrapText(true);
            }
            if (($idx % 2) === 1) {
                $sheet->getStyle('B' . $row . ':' . $columnLast . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_STRIPE);
            }
            if (isset($columnMap['condition'])) {
                $condCoord = $columnMap['condition'] . $row;
                if (str_starts_with($cond, 'DESAPROBADO')) {
                    $sheet->getStyle($condCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_DPI_BG);
                    $sheet->getStyle($condCoord)->getFont()->getColor()->setARGB(self::COLOR_DPI_TEXT);
                } elseif ($cond === 'EN RIESGO') {
                    $sheet->getStyle($condCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_RISK_BG);
                    $sheet->getStyle($condCoord)->getFont()->getColor()->setARGB(self::COLOR_RISK_TEXT);
                } elseif ($cond === 'REGULAR') {
                    $sheet->getStyle($condCoord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_OK_BG);
                    $sheet->getStyle($condCoord)->getFont()->getColor()->setARGB(self::COLOR_OK_TEXT);
                }
            }
            $sheet->getRowDimension($row)->setRowHeight(19);
        }

        if (count($rows) > 0) {
            $sheet->getStyle('B' . $dataStart . ':' . $columnLast . $row)
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
        }

        $widths = [
            'A' => 3,
            'B' => 6,
            'C' => 11,
            'D' => 26,
            'E' => 30,
            'F' => 14,
            'G' => 24,
            'H' => 7,
            'I' => 7,
            'J' => 7,
            'K' => 11,
            'L' => 20,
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
