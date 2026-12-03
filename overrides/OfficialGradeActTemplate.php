<?php

namespace Modules\Tenant\Modules\Export\Templates;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class OfficialGradeActTemplate
{
    private const COLOR_HEADER_BG = 'ffd9d9d9';
    private const COLOR_BORDER = 'ff333333';
    private const COLOR_FAIL_TEXT = 'ff991b1b';
    private const COLOR_PENDING_TEXT = 'ff6b7280';

    public static function template($sheet, $data)
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $sheet->getPageMargins()
            ->setTop(0.5)
            ->setRight(0.45)
            ->setLeft(0.45)
            ->setBottom(0.55);

        // Encabezado superior: logo (izquierda), institución y oficina/fecha (derecha)
        $sheet->getRowDimension(1)->setRowHeight(22);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(16);
        $sheet->getRowDimension(4)->setRowHeight(8);

        if (!empty($data->institutionLogo)) {
            $logoPath = storage_path("app/$data->institutionLogo");
            if (is_file($logoPath)) {
                $drawing = new Drawing();
                $drawing->setName('Logo');
                $drawing->setDescription('Logo institucional');
                $drawing->setPath($logoPath);
                $drawing->setHeight(52);
                $drawing->setCoordinates('B1');
                $drawing->setOffsetX(2);
                $drawing->setOffsetY(2);
                $drawing->setWorksheet($sheet);
            }
        }

        $sheet->setCellValue('C1', $data->institutionName);
        $sheet->mergeCells('C1:E1');
        $sheet->getStyle('C1:E1')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('C1:E1')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->setCellValue('C2', 'Instituto de Educación Superior Tecnológico Público');
        $sheet->mergeCells('C2:E2');
        $sheet->getStyle('C2:E2')->getFont()->setSize(8.5)->getColor()->setARGB('ff374151');
        $sheet->getStyle('C2:E2')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->setCellValue('F1', 'Oficina de Servicios Académicos');
        $sheet->mergeCells('F1:H1');
        $sheet->getStyle('F1:H1')->getFont()->setBold(true)->setSize(9.5);
        $sheet->getStyle('F1:H1')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->setCellValue('F2', $data->generatedAt ?? '');
        $sheet->mergeCells('F2:H2');
        $sheet->getStyle('F2:H2')->getFont()->setSize(8.5)->getColor()->setARGB('ff374151');
        $sheet->getStyle('F2:H2')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Título central
        $row = 5;
        $sheet->setCellValue('B' . $row, 'ACTA OFICIAL DE NOTAS ' . ($data->period ?? ''));
        $sheet->mergeCells('B' . $row . ':H' . $row);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle('B' . $row . ':H' . $row)->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('B' . $row . ':H' . $row)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Datos informativos (2 columnas simétricas)
        $metaRows = [
            [
                'leftLabel' => 'Programa de Estudios:',
                'leftValue' => $data->studyProgram ?? '-',
                'leftBold' => false,
                'rightLabel' => 'Modalidad:',
                'rightValue' => $data->modality ?? 'REGULAR',
            ],
            [
                'leftLabel' => 'Unidad Didáctica:',
                'leftValue' => $data->course ?? '-',
                'leftBold' => false,
                'rightLabel' => 'Sede:',
                'rightValue' => $data->campus ?? 'PRINCIPAL',
            ],
            [
                'leftLabel' => 'Semestre:',
                'leftValue' => $data->semester ?? '-',
                'leftBold' => true,
                'rightLabel' => 'Turno / Sección:',
                'rightValue' => ($data->shift ?? '-') . ' - Sec. ' . ($data->section ?? '-'),
            ],
            [
                'leftLabel' => 'Docente:',
                'leftValue' => $data->teacher ?? '-',
                'leftBold' => false,
                'rightLabel' => 'Créditos:',
                'rightValue' => $data->creditsDisplay ?? '-',
            ],
        ];

        $row = 7;
        foreach ($metaRows as $meta) {
            $sheet->getRowDimension($row)->setRowHeight(17);

            $sheet->setCellValue('B' . $row, $meta['leftLabel']);
            $sheet->mergeCells('B' . $row . ':C' . $row);
            $sheet->getStyle('B' . $row . ':C' . $row)->getFont()->setBold(true)->setSize(9);
            $sheet->getStyle('B' . $row . ':C' . $row)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $sheet->setCellValue('D' . $row, $meta['leftValue']);
            $sheet->getStyle('D' . $row)->getFont()->setBold($meta['leftBold'])->setSize(9);
            $sheet->getStyle('D' . $row)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);

            $sheet->setCellValue('F' . $row, $meta['rightLabel']);
            $sheet->getStyle('F' . $row)->getFont()->setBold(true)->setSize(9);
            $sheet->getStyle('F' . $row)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $sheet->setCellValueExplicit('G' . $row, (string) $meta['rightValue'], DataType::TYPE_STRING);
            $sheet->mergeCells('G' . $row . ':H' . $row);
            $sheet->getStyle('G' . $row . ':H' . $row)->getFont()->setSize(9);
            $sheet->getStyle('G' . $row . ':H' . $row)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);

            $row++;
        }

        // Encabezado de tabla (con columna separadora E sin bordes, fiel al formato oficial)
        $headerRow1 = $row + 1;
        $headerRow2 = $headerRow1 + 1;
        $sheet->getRowDimension($headerRow1)->setRowHeight(21);
        $sheet->getRowDimension($headerRow2)->setRowHeight(19);

        $sheet->setCellValue('B' . $headerRow1, 'N°');
        $sheet->mergeCells('B' . $headerRow1 . ':B' . $headerRow2);

        $sheet->setCellValue('C' . $headerRow1, 'CÓDIGO');
        $sheet->mergeCells('C' . $headerRow1 . ':C' . $headerRow2);

        $sheet->setCellValue('D' . $headerRow1, 'APELLIDOS Y NOMBRES');
        $sheet->mergeCells('D' . $headerRow1 . ':D' . $headerRow2);

        $sheet->setCellValue('F' . $headerRow1, 'PROMEDIO FINAL');
        $sheet->mergeCells('F' . $headerRow1 . ':G' . $headerRow1);

        $sheet->setCellValue('F' . $headerRow2, 'Nros');
        $sheet->setCellValue('G' . $headerRow2, 'Letras');

        $sheet->setCellValue('H' . $headerRow1, 'OBSERVACIÓN');
        $sheet->mergeCells('H' . $headerRow1 . ':H' . $headerRow2);

        foreach (['B' . $headerRow1 . ':D' . $headerRow2, 'F' . $headerRow1 . ':H' . $headerRow2] as $hdrRange) {
            $sheet->getStyle($hdrRange)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB(self::COLOR_HEADER_BG);
            $sheet->getStyle($hdrRange)->getFont()->setBold(true)->setSize(9);
            $sheet->getStyle($hdrRange)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
            $sheet->getStyle($hdrRange)->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setARGB(self::COLOR_BORDER);
        }

        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow1, $headerRow2);

        // Filas de estudiantes
        $students = $data->students ?? [];
        $dataStartRow = $headerRow2 + 1;
        $currentRow = $dataStartRow;

        foreach ($students as $student) {
            $sheet->getRowDimension($currentRow)->setRowHeight(19);

            $sheet->setCellValue('B' . $currentRow, $student['number']);
            $sheet->setCellValueExplicit('C' . $currentRow, (string) ($student['code'] ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue('D' . $currentRow, (string) ($student['names'] ?? '-'));
            $sheet->setCellValueExplicit('F' . $currentRow, (string) ($student['score_num'] ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue('G' . $currentRow, (string) ($student['score_words'] ?? '-'));
            $sheet->setCellValue('H' . $currentRow, (string) ($student['observation'] ?? '-'));

            foreach (['B', 'C', 'F', 'G', 'H'] as $col) {
                $sheet->getStyle($col . $currentRow)->getFont()->setSize(9);
                $sheet->getStyle($col . $currentRow)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
            }
            $sheet->getStyle('D' . $currentRow)->getFont()->setSize(9);
            $sheet->getStyle('D' . $currentRow)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);

            $obs = (string) ($student['observation'] ?? '');
            if (str_starts_with($obs, 'DESAPROBADO')) {
                $sheet->getStyle('H' . $currentRow)->getFont()->setBold(true)->getColor()->setARGB(self::COLOR_FAIL_TEXT);
            } elseif ($obs === 'PENDIENTE') {
                $sheet->getStyle('H' . $currentRow)->getFont()->setItalic(true)->getColor()->setARGB(self::COLOR_PENDING_TEXT);
            }

            $currentRow++;
        }

        if (count($students) > 0) {
            $lastDataRow = $currentRow - 1;
            foreach (['B' . $dataStartRow . ':D' . $lastDataRow, 'F' . $dataStartRow . ':H' . $lastDataRow] as $bodyRange) {
                $sheet->getStyle($bodyRange)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()
                    ->setARGB(self::COLOR_BORDER);
            }
        } else {
            $sheet->setCellValue('B' . $currentRow, 'No hay estudiantes matriculados en esta unidad didáctica.');
            $sheet->mergeCells('B' . $currentRow . ':H' . $currentRow);
            $sheet->getStyle('B' . $currentRow . ':H' . $currentRow)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
            $currentRow++;
        }

        // Resumen compacto
        $summary = $data->summary ?? [];
        $summaryRow = $currentRow + 1;
        $summaryParts = [
            'Total matriculados: ' . (int) ($summary['total'] ?? 0),
            'Aprobados: ' . (int) ($summary['approved'] ?? 0),
            'Desaprobados: ' . (int) ($summary['failed'] ?? 0),
        ];
        if ((int) ($summary['pending'] ?? 0) > 0) {
            $summaryParts[] = 'Pendientes: ' . (int) $summary['pending'];
        }
        $summaryParts[] = 'Nota mínima aprobatoria: 13.';

        $sheet->setCellValue('B' . $summaryRow, implode('   |   ', $summaryParts));
        $sheet->mergeCells('B' . $summaryRow . ':H' . $summaryRow);
        $sheet->getRowDimension($summaryRow)->setRowHeight(18);
        $sheet->getStyle('B' . $summaryRow)->getFont()->setSize(8.5)->getColor()->setARGB('ff374151');
        $sheet->getStyle('B' . $summaryRow)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Firmas: únicamente DOCENTE y COORDINADOR ACADÉMICO
        $sigRow = $summaryRow + 5;
        $sheet->getRowDimension($sigRow)->setRowHeight(18);

        $sheet->getStyle('B' . $sigRow . ':D' . $sigRow)->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(Color::COLOR_BLACK);
        $sheet->setCellValue('B' . $sigRow, 'DOCENTE');
        $sheet->mergeCells('B' . $sigRow . ':D' . $sigRow);
        $sheet->getStyle('B' . $sigRow . ':D' . $sigRow)->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('B' . $sigRow . ':D' . $sigRow)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        if (!empty($data->teacher) && $data->teacher !== '-') {
            $sheet->getRowDimension($sigRow + 1)->setRowHeight(15);
            $sheet->setCellValue('B' . ($sigRow + 1), $data->teacher);
            $sheet->mergeCells('B' . ($sigRow + 1) . ':D' . ($sigRow + 1));
            $sheet->getStyle('B' . ($sigRow + 1) . ':D' . ($sigRow + 1))->getFont()->setSize(8)->getColor()->setARGB('ff374151');
            $sheet->getStyle('B' . ($sigRow + 1) . ':D' . ($sigRow + 1))->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
        }

        $sheet->getStyle('F' . $sigRow . ':H' . $sigRow)->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(Color::COLOR_BLACK);
        $sheet->setCellValue('F' . $sigRow, 'COORDINADOR ACADÉMICO');
        $sheet->mergeCells('F' . $sigRow . ':H' . $sigRow);
        $sheet->getStyle('F' . $sigRow . ':H' . $sigRow)->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('F' . $sigRow . ':H' . $sigRow)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Anchos de columna calibrados para A4 vertical
        $widths = [
            'A' => 2.5,
            'B' => 6,
            'C' => 14,
            'D' => 40,
            'E' => 2.5,
            'F' => 11,
            'G' => 17,
            'H' => 22,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setAutoSize(false);
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        return $sheet;
    }
}
