<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class ReportCardTemplate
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

            HeaderTemplate::addCell($sheet, 'D' . $row, $metaItem['value'], 9, !empty($metaItem['bold']), 'left', false);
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
            $cond = (string) ($item['condition'] ?? '');

            foreach ($columns as $key => $label) {
                $colLetter = $columnMap[$key];
                $coord = $colLetter . $r;
                $align = in_array($key, $data->columnsAligned, true) ? 'center' : 'left';
                $val = $item[$key] ?? '-';
                $sheet->setCellValue($coord, $val);

                $sheet->getStyle($coord)->getFont()->setSize(9)->setBold(in_array($key, ['score_display', 'condition'], true));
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
            $sheet->getRowDimension($r)->setRowHeight(20);
        }

        if (count($rows) > 0) {
            $lastDataRow = $dataStartRow + count($rows) - 1;
            $sheet->getStyle('B' . $dataStartRow . ':' . $columnLast . $lastDataRow)
                ->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setARGB(self::COLOR_BORDER);
            $row = $lastDataRow + 2;
        } else {
            $row = $dataStartRow + 1;
        }

        // Summary row
        $summaryText = $data->summaryLine ?? '';
        if ($summaryText !== '') {
            HeaderTemplate::addCell($sheet, 'B' . $row, $summaryText, 9.5, true, 'left', false);
            $sumRange = 'B' . $row . ':' . $columnLast . $row;
            $sheet->mergeCells($sumRange);
            $sheet->getStyle($sumRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_META_BG);
            $sheet->getStyle($sumRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($sumRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $sheet->getRowDimension($row)->setRowHeight(20);
        }

        $widths = [
            'A' => 3,
            'B' => 6,
            'C' => 36,
            'D' => 8,
            'E' => 8,
            'F' => 26,
            'G' => 10,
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
