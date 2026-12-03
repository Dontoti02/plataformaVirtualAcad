@php
    $person = $person ?? (object) [];
    $period = $period ?? (object) [];
    $enrollment = $enrollment ?? [];
    $summary = $summary ?? [];
    $courses = $courses ?? [];
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $heading ?? $title }}</title>
    <style>
        @page {
            margin: 1cm 1cm 1.2cm 1cm;
            size: a4 portrait;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }

        .divOne {
            width: 100%;
            height: 70px;
            position: relative;
            background-color: #e0f7fa;
        }

        .divTwo {
            width: 78%;
            height: 100%;
            position: relative;
        }

        .pOne {
            text-align: left;
            font-size: 9.5pt;
            margin: 0;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            padding-left: 10px;
        }

        .divThree {
            max-width: 22%;
            height: 100%;
            text-align: center;
            position: absolute;
            right: 8px;
            top: 0;
        }

        .imgOne {
            height: 92%;
            margin-top: 3px;
        }

        .title-banner {
            background-color: #1f3864;
            color: #ffffff;
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            padding: 7px 10px;
            margin: 6px 0 8px 0;
            letter-spacing: 0.5px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .meta-table td {
            border: 1px solid #8ea9db;
            padding: 4px 6px;
            font-size: 8pt;
        }

        .meta-label {
            width: 22%;
            background-color: #d9e2f3;
            color: #1f3864;
            font-weight: bold;
        }

        .meta-value {
            width: 28%;
            background-color: #ffffff;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table th {
            background-color: #2f5597;
            color: #ffffff;
            border: 1px solid #8ea9db;
            font-size: 7.8pt;
            padding: 6px 5px;
            text-transform: uppercase;
        }

        .data-table td {
            border: 1px solid #cbd5e1;
            font-size: 8pt;
            padding: 5px 5px;
            vertical-align: middle;
        }

        .row-stripe {
            background-color: #f7f9fc;
        }

        .badge-ok {
            background-color: #dcfce7;
            color: #166534;
            font-weight: bold;
        }

        .badge-bad {
            background-color: #fee2e2;
            color: #991b1b;
            font-weight: bold;
        }

        .badge-warn {
            background-color: #fef3c7;
            color: #92400e;
            font-weight: bold;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .summary-box {
            margin-top: 10px;
            border: 1px solid #8ea9db;
            background-color: #f8fafc;
            padding: 7px 10px;
            page-break-inside: avoid;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }

        .summary-table td {
            font-size: 8.2pt;
            padding: 2px 4px;
        }

        .pps-highlight {
            font-size: 9.5pt;
            font-weight: bold;
            color: #1f3864;
        }

        .note-footer {
            margin-top: 6px;
            font-size: 7.2pt;
            color: #4b5563;
        }

        .signatures {
            width: 100%;
            margin-top: 38px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        .signatures td {
            width: 38%;
            padding-top: 4px;
            border-top: 1px solid #1f2937;
            font-size: 7.8pt;
            text-align: center;
        }

        .signatures td.spacer {
            width: 24%;
            border-top: none;
        }
    </style>
</head>

<body>
    @include('exports/header')

    <div class="title-banner">{{ $heading ?? 'BOLETA DE NOTAS' }}</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">ESTUDIANTE</td>
            <td class="meta-value" colspan="3"><strong>{{ $person->names ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">DNI / DOCUMENTO</td>
            <td class="meta-value">{{ $person->document_number ?? '-' }}</td>
            <td class="meta-label">PERIODO ACADÉMICO</td>
            <td class="meta-value">{{ $period['formatted'] ?? ($period['name'] ?? '-') }}</td>
        </tr>
        <tr>
            <td class="meta-label">PROGRAMA DE ESTUDIOS</td>
            <td class="meta-value" colspan="3">{{ $enrollment['study_program'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">SEMESTRE / CICLO</td>
            <td class="meta-value">{{ $enrollment['cycle'] ?? '-' }}</td>
            <td class="meta-label">TURNO / ESTADO</td>
            <td class="meta-value">{{ $enrollment['shift'] ?? '-' }} · {{ $enrollment['status'] ?? 'ACTIVO' }}</td>
        </tr>
        <tr>
            <td class="meta-label">FECHA DE EMISIÓN</td>
            <td class="meta-value" colspan="3">{{ $date }}</td>
        </tr>
    </table>

    @if (count($courses) === 0)
        <p class="text-center" style="padding: 16px; border: 1px solid #cbd5e1;">
            No se encontraron unidades didácticas matriculadas en este periodo.
        </p>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">N°</th>
                    <th class="text-left" style="width: 36%;">UNIDAD DIDÁCTICA</th>
                    <th class="text-center" style="width: 7%;">CICLO</th>
                    <th class="text-center" style="width: 7%;">CRÉD.</th>
                    <th class="text-left" style="width: 22%;">DOCENTE</th>
                    <th class="text-center" style="width: 8%;">NOTA</th>
                    <th class="text-center" style="width: 15%;">CONDICIÓN</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($courses as $idx => $item)
                    @php
                        $cond = $item['condition'] ?? '-';
                        $condClass = $cond === 'APROBADO'
                            ? 'badge-ok'
                            : (str_starts_with($cond, 'DESAPROBADO') ? 'badge-bad' : ($cond === 'EN CURSO' ? 'badge-warn' : ''));
                    @endphp
                    <tr class="{{ ($idx % 2) === 1 ? 'row-stripe' : '' }}">
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-left">{{ $item['course'] }}</td>
                        <td class="text-center">{{ $item['cycle'] }}</td>
                        <td class="text-center">{{ isset($item['credits']) && $item['credits'] !== null ? $item['credits'] : '-' }}</td>
                        <td class="text-left">{{ $item['teacher'] }}</td>
                        <td class="text-center" style="font-weight: bold;">{{ $item['score_display'] }}</td>
                        <td class="text-center {{ $condClass }}">{{ $cond }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td><strong>U. Didácticas:</strong> {{ $summary['total_courses'] ?? 0 }}</td>
                <td><strong>Aprobadas:</strong> {{ $summary['approved_count'] ?? 0 }}</td>
                <td><strong>Desaprobadas:</strong> {{ $summary['failed_count'] ?? 0 }}</td>
                <td><strong>Créditos:</strong> {{ $summary['approved_credits'] ?? 0 }} / {{ $summary['total_credits'] ?? 0 }}</td>
                <td class="pps-highlight" style="text-align: right;">
                    PPS: {{ $summary['semester_average'] !== null ? number_format((float) $summary['semester_average'], 2, '.', '') : '-' }}
                </td>
            </tr>
            @if (!empty($summary['merit_position']))
                <tr>
                    <td colspan="5" style="padding-top: 4px; color: #1f3864;">
                        <strong>Orden de Mérito en el Programa:</strong> {{ $summary['merit_position'] }}° puesto de {{ $summary['merit_total'] }} estudiantes
                    </td>
                </tr>
            @endif
        </table>
        <div class="note-footer">
            Nota mínima aprobatoria: {{ (int) ($summary['passing_score'] ?? 13) }}.
            DPI = Desaprobado por Inasistencias.
        </div>
    </div>

    <table class="signatures">
        <tr>
            <td><strong>SECRETARÍA ACADÉMICA</strong><br>V&deg; B&deg;</td>
            <td class="spacer"></td>
            <td><strong>JEFE DE UNIDAD ACADÉMICA / DIRECCIÓN</strong><br>V&deg; B&deg;</td>
        </tr>
    </table>
</body>

</html>
