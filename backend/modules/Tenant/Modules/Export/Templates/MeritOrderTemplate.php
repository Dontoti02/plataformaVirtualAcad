<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class MeritOrderTemplate
{
    private const COLOR_HEADER_DARK = 'ff1f3864';
    private const COLOR_HEADER_SUB = 'ff2f5597';
    private const COLOR_META_BG = 'ffd9e2f3';
    private const COLOR_GOLD_BG = 'fffef3c7';
    private const COLOR_GOLD_TEXT = 'ff92400e';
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
        $lastColIndex = $totalColumns + 1; // Data starts at column B
        $columnLast = Coordinate::stringFromColumnIndex($lastColIndex);

        HeaderTemplate::addHeader($sheet, $data, $totalColumns, $row);

        $row += 2;

        // Title banner
        $titleRange = 'B' . $row . ':' . $columnLast . $row;
        HeaderTemplate::addCell($sheet, 'B' . $row, $data->heading ?? $data->title, 12, true, 'center', false);
        $sheet->mergeCells($titleRange);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle($titleRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB(self::COLOR_HEADER_DARK);
        $sheet->getStyle($titleRange)->getFont()->getColor()->setARGB('ffffffff');
        $sheet->getStyle($titleRange)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB(self::COLOR_BORDER);

        $row++;

        // Metadata block
        $metaStartRow = $row;
        foreach ($data->metaRows as $metaItem) {
            HeaderTemplate::addCell($sheet, 'B' . $row, $metaItem['label'], 9, true, 'left', false);
            $labelRange = 'B' . $row . ':C' . $row;
            $sheet->mergeCells($labelRange);
            $sheet->getStyle($labelRange)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB(!empty($metaItem['highlight']) ? self::COLOR_GOLD_BG : self::COLOR_META_BG);
            $sheet->getStyle($labelRange)->getFont()->getColor()->setARGB(
                !empty($metaItem['highlight']) ? self::COLOR_GOLD_TEXT : self::COLOR_HEADER_DARK
            );

            HeaderTemplate::addCell($sheet, 'D' . $row, $metaItem['value'], 9, !empty($metaItem['highlight']), 'left', false);
            $valRange = 'D' . $row . ':' . $columnLast . $row;
            $sheet->mergeCells($valRange);
            if (!empty($metaItem['highlight'])) {
                $sheet->getStyle($valRange)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB(self::COLOR_GOLD_BG);
                $sheet->getStyle($valRange)->getFont()->getColor()->setARGB(self::COLOR_GOLD_TEXT);
            }

            $sheet->getRowDimension($row)->setRowHeight(18);
            $row++;
        }

        if ($row > $metaStartRow) {
            $sheet->getStyle('B' . $metaStartRow . ':' . $columnLast . ($row - 1))
                ->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setARGB(self::COLOR_BORDER);
        }

        $row++;

        // Table headers
        $headerRow = $row;
        $colIdx = 2;
        $columnMap = [];
        foreach ($columns as $key => $label) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $coord = $colLetter . $headerRow;
            $align = in_array($key, $data->columnsAligned, true) ? 'center' : 'left';
            HeaderTemplate::addCell($sheet, $coord, $label, 9, true, $align, false);
            $columnMap[$key] = $colLetter;
            $colIdx++;
        }
        $headerRange = 'B' . $headerRow . ':' . $columnLast . $headerRow;
        $sheet->getRowDimension($headerRow)->setRowHeight(22);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB(self::COLOR_HEADER_SUB);
        $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB('ffffffff');
        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB(self::COLOR_BORDER);

        // Table rows
        $rows = $data->rows ?? [];
        $dataStartRow = $headerRow + 1;
        foreach ($rows as $idx => $item) {
            $r = $dataStartRow + $idx;
            $isFirst = ((int) ($item['order'] ?? 0) === 1) || str_starts_with((string) ($item['merit_label'] ?? ''), '1° Puesto');

            foreach ($columns as $key => $label) {
                $colLetter = $columnMap[$key];
                $coord = $colLetter . $r;
                $align = in_array($key, $data->columnsAligned, true) ? 'center' : 'left';
                $val = $item[$key] ?? '-';

                if ($key === 'document_number') {
                    $sheet->setCellValueExplicit($coord, (string) $val, DataType::TYPE_STRING);
                } elseif ($key === 'semester_average') {
                    $sheet->setCellValue($coord, (float) $val);
                    $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('0.00');
                } else {
                    $sheet->setCellValue($coord, $val);
                }

                $sheet->getStyle($coord)->getFont()->setSize(9)->setBold($isFirst && in_array($key, ['order', 'names', 'semester_average', 'merit_label'], true));
                $sheet->getStyle($coord)->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setHorizontal($align);
            }

            $rowRange = 'B' . $r . ':' . $columnLast . $r;
            if ($isFirst) {
                $sheet->getStyle($rowRange)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB(self::COLOR_GOLD_BG);
                $sheet->getStyle($rowRange)->getFont()->getColor()->setARGB(self::COLOR_GOLD_TEXT);
            } elseif (($idx % 2) === 1) {
                $sheet->getStyle($rowRange)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB(self::COLOR_STRIPE);
            }
            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        if (count($rows) > 0) {
            $lastDataRow = $dataStartRow + count($rows) - 1;
            $sheet->getStyle('B' . $dataStartRow . ':' . $columnLast . $lastDataRow)
                ->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setARGB(self::COLOR_BORDER);
        }

        // Fixed clean widths for portrait A4 printing
        $widths = !empty($data->allPrograms)
            ? [
                'A' => 3,
                'B' => 8,
                'C' => 12,
                'D' => 32,
                'E' => 28,
                'F' => 9,
                'G' => 9,
                'H' => 11,
                'I' => 18,
            ]
            : [
                'A' => 3,
                'B' => 9,
                'C' => 13,
                'D' => 38,
                'E' => 10,
                'F' => 9,
                'G' => 12,
                'H' => 18,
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
