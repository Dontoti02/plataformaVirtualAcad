<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class ConsolidatedRegistrationTemplate
{
    private const COLOR_HEADER_DARK = 'ff1f3864';
    private const COLOR_HEADER_SUB = 'ff2f5597';
    private const COLOR_META_BG = 'ffd9e2f3';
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

        $row++;
        $metaRows = [
            ['ESTUDIANTE', $data->studentDocumentNumber . ' - ' . $data->studentNames],
            ['FECHA DE EMISIÓN', $data->date],
        ];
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
        $headerRow = $row;
        $index = 2;
        $indexes = [];
        foreach ($data->columns as $key => $column) {
            $columnLetter = Coordinate::stringFromColumnIndex($index);
            $alignment = in_array($key, $data->columnsAligned) ? 'center' : 'left';
            HeaderTemplate::addCell($sheet, $columnLetter . $headerRow, $column, 9, true, $alignment, false);
            $indexes[$key] = $index;
            $index++;
        }
        $headerRange = 'B' . $headerRow . ':' . $columnLast . $headerRow;
        $sheet->getRowDimension($headerRow)->setRowHeight(21);
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_HEADER_SUB);
        $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB('ffffffff');
        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);

        $dataStart = $headerRow + 1;
        $total = count($data->rows);
        foreach ($data->rows as $idx => $course) {
            $row++;
            foreach ($data->columns as $key => $colLabel) {
                $columnLetter = Coordinate::stringFromColumnIndex($indexes[$key]);
                $coordinate = $columnLetter . $row;
                $value = $key === 'id' ? $idx + 1 : ($course[$key] ?? '-');
                $alignment = in_array($key, $data->columnsAligned) ? 'center' : 'left';
                HeaderTemplate::addCell($sheet, $coordinate, $value, 9, false, $alignment, false);
            }
            if (($idx % 2) === 1) {
                $sheet->getStyle('B' . $row . ':' . $columnLast . $row)
                    ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_STRIPE);
            }
            $sheet->getRowDimension($row)->setRowHeight(19);
        }

        if ($total > 0) {
            $sheet->getStyle('B' . $dataStart . ':' . $columnLast . $row)
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
        }

        $row++;
        HeaderTemplate::addCell($sheet, 'B' . $row, 'NRO. DE MATRÍCULAS REGISTRADAS: ' . $total, 9.5, true, 'left', false);
        $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);

        $widths = [
            'A' => 3,
            'B' => 6,
            'C' => 12,
            'D' => 34,
            'E' => 10,
            'F' => 14,
            'G' => 15,
            'H' => 11,
            'I' => 16,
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
