<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class CurriculumPlanTemplate
{
    private const COLOR_HEADER_DARK = 'ff1f3864';
    private const COLOR_HEADER_SUB = 'ff2f5597';
    private const COLOR_META_BG = 'ffd9e2f3';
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
        $totalColumns = 3;
        $columnLast = Coordinate::stringFromColumnIndex($totalColumns + 1); // D

        HeaderTemplate::addHeader($sheet, $data, $totalColumns, $row);
        $row += 2;

        $titleRange = 'B' . $row . ':' . $columnLast . $row;
        HeaderTemplate::addCell($sheet, 'B' . $row, $data->title, 12, true, 'center', false);
        $sheet->mergeCells($titleRange);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle($titleRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_HEADER_DARK);
        $sheet->getStyle($titleRange)->getFont()->getColor()->setARGB('ffffffff');

        $row++;
        HeaderTemplate::addCell($sheet, 'B' . $row, 'PROGRAMA DE ESTUDIOS: ' . ($data->studyProgram ?? '-'), 9.5, true, 'left', false);
        $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
        $row++;
        HeaderTemplate::addCell($sheet, 'B' . $row, 'FECHA DE EMISIÓN: ' . $data->date, 9, false, 'right', false);
        $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
        $row += 2;

        foreach ($data->cycles as $cycle) {
            $courses = is_array($cycle['courses']) ? $cycle['courses'] : $cycle['courses']->toArray();
            if (count($courses) === 0) {
                continue;
            }

            $cycleRange = 'B' . $row . ':' . $columnLast . $row;
            HeaderTemplate::addCell($sheet, 'B' . $row, 'CICLO ' . $cycle['name'] . ' (' . count($courses) . ' unidades didácticas)', 10, true, 'left', false);
            $sheet->mergeCells($cycleRange);
            $sheet->getStyle($cycleRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_META_BG);
            $sheet->getStyle($cycleRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($cycleRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $sheet->getRowDimension($row)->setRowHeight(20);

            $row++;
            HeaderTemplate::addCell($sheet, 'B' . $row, '#', 9, true, 'center', false);
            HeaderTemplate::addCell($sheet, 'C' . $row, 'UNIDAD DIDÁCTICA', 9, true, 'left', false);
            HeaderTemplate::addCell($sheet, 'D' . $row, 'CICLO', 9, true, 'center', false);
            $hdrRange = 'B' . $row . ':D' . $row;
            $sheet->getStyle($hdrRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_HEADER_SUB);
            $sheet->getStyle($hdrRange)->getFont()->getColor()->setARGB('ffffffff');
            $sheet->getStyle($hdrRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $sheet->getRowDimension($row)->setRowHeight(19);

            $dataStart = $row + 1;
            foreach ($courses as $idx => $course) {
                $row++;
                $cArr = is_array($course) ? $course : (array) $course;
                HeaderTemplate::addCell($sheet, 'B' . $row, $idx + 1, 9, false, 'center', false);
                HeaderTemplate::addCell($sheet, 'C' . $row, $cArr['name'] ?? '-', 9, false, 'left', false);
                HeaderTemplate::addCell($sheet, 'D' . $row, $cycle['name'], 9, false, 'center', false);
                if (($idx % 2) === 1) {
                    $sheet->getStyle('B' . $row . ':D' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_STRIPE);
                }
                $sheet->getRowDimension($row)->setRowHeight(18);
            }
            $sheet->getStyle('B' . $dataStart . ':D' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $row += 2;
        }

        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(3);
        $sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(8);
        $sheet->getColumnDimension('C')->setAutoSize(false)->setWidth(56);
        $sheet->getColumnDimension('D')->setAutoSize(false)->setWidth(14);

        return $sheet;
    }
}
