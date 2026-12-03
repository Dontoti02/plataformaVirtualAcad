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
        $totalColumns = 6;
        $columnLast = Coordinate::stringFromColumnIndex($totalColumns + 1); // G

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
        if (!empty($data->totalCredits)) {
            $row++;
            $sumText = sprintf(
                'RESUMEN: %d unidades didácticas | Créditos teóricos: %d | Créditos prácticos: %d | Créditos totales: %d',
                $data->totalUnits ?? 0,
                $data->totalTheoretical ?? 0,
                $data->totalPractical ?? 0,
                $data->totalCredits ?? 0
            );
            HeaderTemplate::addCell($sheet, 'B' . $row, $sumText, 9, true, 'left', false);
            $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
        }
        $row++;
        HeaderTemplate::addCell($sheet, 'B' . $row, 'FECHA DE EMISIÓN: ' . $data->date, 9, false, 'right', false);
        $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
        $row += 2;

        foreach ($data->cycles as $cycle) {
            $courses = is_array($cycle['courses']) ? $cycle['courses'] : $cycle['courses']->toArray();
            if (count($courses) === 0) {
                continue;
            }

            $cyT = 0;
            $cyP = 0;
            $cyTot = 0;
            foreach ($courses as $co) {
                $ca = is_array($co) ? $co : (array) $co;
                $cyT += (int) ($ca['theoretical_credits'] ?? 0);
                $cyP += (int) ($ca['practical_credits'] ?? 0);
                $cyTot += (int) ($ca['credits'] ?? 0);
            }

            $cycleRange = 'B' . $row . ':' . $columnLast . $row;
            $cycleTitle = 'CICLO ' . $cycle['name'] . ' (' . count($courses) . ' unidades didácticas' . ($cyTot > 0 ? ' · ' . $cyTot . ' créditos' : '') . ')';
            HeaderTemplate::addCell($sheet, 'B' . $row, $cycleTitle, 10, true, 'left', false);
            $sheet->mergeCells($cycleRange);
            $sheet->getStyle($cycleRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_META_BG);
            $sheet->getStyle($cycleRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($cycleRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $sheet->getRowDimension($row)->setRowHeight(20);

            $row++;
            HeaderTemplate::addCell($sheet, 'B' . $row, '#', 9, true, 'center', false);
            HeaderTemplate::addCell($sheet, 'C' . $row, 'UNIDAD DIDÁCTICA', 9, true, 'left', false);
            HeaderTemplate::addCell($sheet, 'D' . $row, 'TIPO', 9, true, 'center', false);
            HeaderTemplate::addCell($sheet, 'E' . $row, 'CRÉD. TEÓR.', 9, true, 'center', false);
            HeaderTemplate::addCell($sheet, 'F' . $row, 'CRÉD. PRÁCT.', 9, true, 'center', false);
            HeaderTemplate::addCell($sheet, 'G' . $row, 'TOTAL CRÉD.', 9, true, 'center', false);
            $hdrRange = 'B' . $row . ':' . $columnLast . $row;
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
                HeaderTemplate::addCell($sheet, 'D' . $row, $cArr['course_type'] ?? '-', 8.5, false, 'center', false);
                HeaderTemplate::addCell($sheet, 'E' . $row, isset($cArr['theoretical_credits']) && $cArr['theoretical_credits'] !== null ? (int) $cArr['theoretical_credits'] : '-', 9, false, 'center', false);
                HeaderTemplate::addCell($sheet, 'F' . $row, isset($cArr['practical_credits']) && $cArr['practical_credits'] !== null ? (int) $cArr['practical_credits'] : '-', 9, false, 'center', false);
                HeaderTemplate::addCell($sheet, 'G' . $row, isset($cArr['credits']) && $cArr['credits'] !== null ? (int) $cArr['credits'] : '-', 9, true, 'center', false);
                if (($idx % 2) === 1) {
                    $sheet->getStyle('B' . $row . ':' . $columnLast . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_STRIPE);
                }
                $sheet->getRowDimension($row)->setRowHeight(18);
            }

            if ($cyTot > 0) {
                $row++;
                HeaderTemplate::addCell($sheet, 'B' . $row, 'SUBTOTAL CICLO ' . $cycle['name'], 9, true, 'left', false);
                $sheet->mergeCells('B' . $row . ':D' . $row);
                HeaderTemplate::addCell($sheet, 'E' . $row, $cyT, 9, true, 'center', false);
                HeaderTemplate::addCell($sheet, 'F' . $row, $cyP, 9, true, 'center', false);
                HeaderTemplate::addCell($sheet, 'G' . $row, $cyTot, 9, true, 'center', false);
                $subRange = 'B' . $row . ':' . $columnLast . $row;
                $sheet->getStyle($subRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('ffeef3fb');
                $sheet->getStyle($subRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);
                $sheet->getRowDimension($row)->setRowHeight(18);
            }

            $sheet->getStyle('B' . $dataStart . ':' . $columnLast . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $row += 2;
        }

        if (!empty($data->totalCredits)) {
            $totRange = 'B' . $row . ':' . $columnLast . $row;
            HeaderTemplate::addCell($sheet, 'B' . $row, 'TOTAL PROGRAMA (' . ($data->totalUnits ?? 0) . ' unidades)', 9.5, true, 'left', false);
            $sheet->mergeCells('B' . $row . ':D' . $row);
            HeaderTemplate::addCell($sheet, 'E' . $row, (int) ($data->totalTheoretical ?? 0), 9.5, true, 'center', false);
            HeaderTemplate::addCell($sheet, 'F' . $row, (int) ($data->totalPractical ?? 0), 9.5, true, 'center', false);
            HeaderTemplate::addCell($sheet, 'G' . $row, (int) ($data->totalCredits ?? 0), 9.5, true, 'center', false);
            $sheet->getStyle($totRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_META_BG);
            $sheet->getStyle($totRange)->getFont()->getColor()->setARGB(self::COLOR_HEADER_DARK);
            $sheet->getStyle($totRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::COLOR_BORDER);
            $sheet->getRowDimension($row)->setRowHeight(21);
            $row++;
            HeaderTemplate::addCell($sheet, 'B' . $row, '* Los totales incluyen las experiencias formativas en situaciones reales de trabajo.', 8, false, 'left', false);
            $sheet->mergeCells('B' . $row . ':' . $columnLast . $row);
        }

        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(3);
        $sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(6);
        $sheet->getColumnDimension('C')->setAutoSize(false)->setWidth(46);
        $sheet->getColumnDimension('D')->setAutoSize(false)->setWidth(20);
        $sheet->getColumnDimension('E')->setAutoSize(false)->setWidth(12);
        $sheet->getColumnDimension('F')->setAutoSize(false)->setWidth(12);
        $sheet->getColumnDimension('G')->setAutoSize(false)->setWidth(12);

        return $sheet;
    }
}
