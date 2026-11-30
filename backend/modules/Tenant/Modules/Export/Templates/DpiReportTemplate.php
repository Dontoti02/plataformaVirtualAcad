<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class DpiReportTemplate
{
    private const COLOR_HEADER_DARK = 'ff1f3864';
    private const COLOR_HEADER_SUB = 'ff2f5597';
    private const COLOR_META_BG = 'ffd9e2f3';
    private const COLOR_DPI_BG = 'fffee2e2';
    private const COLOR_DPI_TEXT = 'ff991b1b';
    private const COLOR_RISK_BG = 'fffef3c7';
    private const COLOR_RISK_TEXT = 'ff92400e';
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
        $metaStartRow = $row;
        foreach ($data->metaRows as $metaItem) {
            HeaderTemplate::addCell($sheet, 'B' . $row, $metaItem['label'], 9, true, 'left', false);
            $labelRange = 'B' . $row . ':C' . $row;
            $sheet->mergeCells($labelRange);
            $sheet->getStyle($labelRange)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB(self::COLOR_META_BG);
            $sheet->getStyle($labelRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);

            HeaderTemplate::addCell($sheet, 'D' . $row, $metaItem['value'], 9, false, 'left', false);
            $valRange = 'D' . $row . ':' . $columnLast . $row;
            $sheet->mergeCells($valRange);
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

        $rows = $data->rows ?? [];
        $dataStartRow = $headerRow + 1;
        foreach ($rows as $idx => $item) {
            $r = $dataStartRow + $idx;
            $isDpi = !empty($item['is_dpi']);
            $isRisk = !empty($item['is_risk']);

            foreach ($columns as $key => $label) {
                $colLetter = $columnMap[$key];
                $coord = $colLetter . $r;
                $align = in_array($key, $data->columnsAligned, true) ? 'center' : 'left';
                $val = $item[$key] ?? '-';

                if ($key === 'document_number') {
                    $sheet->setCellValueExplicit($coord, (string) $val, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($coord, $val);
                }

                $sheet->getStyle($coord)->getFont()->setSize(9)->setBold($key === 'condition' && ($isDpi || $isRisk));
                $sheet->getStyle($coord)->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setHorizontal($align)
                    ->setWrapText(true);
            }

            $rowRange = 'B' . $r . ':' . $columnLast . $r;
            if (($idx % 2) === 1) {
                $sheet->getStyle($rowRange)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB(self::COLOR_STRIPE);
            }
            if (isset($columnMap['condition'])) {
                $condCoord = $columnMap['condition'] . $r;
                if ($isDpi) {
                    $sheet->getStyle($condCoord)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB(self::COLOR_DPI_BG);
                    $sheet->getStyle($condCoord)->getFont()->getColor()->setARGB(self::COLOR_DPI_TEXT);
                } elseif ($isRisk) {
                    $sheet->getStyle($condCoord)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB(self::COLOR_RISK_BG);
                    $sheet->getStyle($condCoord)->getFont()->getColor()->setARGB(self::COLOR_RISK_TEXT);
                }
            }
            $sheet->getRowDimension($r)->setRowHeight(20);
        }

        if (count($rows) > 0) {
            $lastDataRow = $dataStartRow + count($rows) - 1;
            $sheet->getStyle('B' . $dataStartRow . ':' . $columnLast . $lastDataRow)
                ->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setARGB(self::COLOR_BORDER);
        }

        $widths = [
            'A' => 3,
            'B' => 6,
            'C' => 12,
            'D' => 28,
            'E' => 24,
            'F' => 26,
            'G' => 18,
            'H' => 22,
            'I' => 6,
            'J' => 6,
            'K' => 6,
            'L' => 9,
            'M' => 11,
            'N' => 20,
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
