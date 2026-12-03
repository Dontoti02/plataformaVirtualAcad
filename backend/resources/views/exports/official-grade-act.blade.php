@php
    $students = $students ?? [];
    $summary = $summary ?? ['total' => 0, 'approved' => 0, 'failed' => 0, 'dpi' => 0, 'pending' => 0];
    $logoDataUri = null;
    if (!empty($institutionLogo)) {
        $logoPath = storage_path("app/$institutionLogo");
        if (is_file($logoPath)) {
            $mime = @mime_content_type($logoPath) ?: 'image/png';
            $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
        }
    }
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $heading ?? 'ACTA OFICIAL DE NOTAS' }}</title>
    <style>
        @page {
            margin: 1.1cm 1.1cm 1.4cm 1.1cm;
            size: a4 portrait;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        .top-header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .top-header td {
            vertical-align: middle;
            padding: 0;
        }

        .logo-cell {
            width: 68px;
            padding-right: 10px;
        }

        .logo-img {
            max-width: 62px;
            max-height: 68px;
            display: block;
        }

        .inst-cell {
            text-align: left;
        }

        .inst-name {
            font-size: 10.5pt;
            font-weight: bold;
            color: #111827;
            margin: 0 0 3px 0;
        }

        .inst-sub {
            font-size: 8.2pt;
            color: #374151;
            margin: 0;
        }

        .office-cell {
            width: 250px;
            text-align: right;
            vertical-align: top;
            padding-top: 4px;
            white-space: nowrap;
        }

        .office-name {
            font-size: 9.2pt;
            font-weight: bold;
            color: #111827;
            margin: 0 0 4px 0;
        }

        .office-date {
            font-size: 8pt;
            color: #374151;
            margin: 0;
        }

        .act-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 2.2px;
            color: #000000;
            margin: 8px 0 12px 0;
            text-transform: uppercase;
        }

        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .meta-grid td {
            font-size: 8.4pt;
            padding: 2.5px 3px;
            vertical-align: top;
        }

        .meta-label-left {
            width: 21%;
            font-weight: bold;
            color: #111827;
            white-space: nowrap;
        }

        .meta-colon {
            width: 2%;
            text-align: center;
            font-weight: bold;
        }

        .meta-val-left {
            width: 38%;
            color: #111827;
        }

        .meta-label-right {
            width: 15%;
            font-weight: bold;
            color: #111827;
            padding-left: 8px;
            white-space: nowrap;
        }

        .meta-val-right {
            width: 22%;
            color: #111827;
        }

        .act-table {
            width: 100%;
            border-collapse: collapse;
        }

        .act-table thead {
            display: table-header-group;
        }

        .act-table tr {
            page-break-inside: avoid;
        }

        .act-table th {
            background-color: #d9d9d9;
            color: #000000;
            border: 1px solid #333333;
            font-size: 8.2pt;
            font-weight: bold;
            padding: 5px 4px;
            text-align: center;
            vertical-align: middle;
        }

        .act-table td {
            border: 1px solid #333333;
            font-size: 8pt;
            padding: 4.5px 5px;
            vertical-align: middle;
        }

        .act-table th.col-gap,
        .act-table td.col-gap {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            width: 1.8%;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .obs-approved {
            color: #111827;
            font-weight: normal;
        }

        .obs-failed {
            color: #991b1b;
            font-weight: bold;
            font-size: 7.4pt;
            white-space: nowrap;
        }

        .obs-pending {
            color: #6b7280;
            font-style: italic;
        }

        .summary-line {
            margin-top: 10px;
            font-size: 7.8pt;
            color: #374151;
            border-top: 1px solid #d1d5db;
            padding-top: 5px;
        }

        .signatures {
            width: 100%;
            margin-top: 54px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        .signatures td.sig-box {
            width: 38%;
            border-top: 1px solid #111827;
            padding-top: 5px;
            text-align: center;
            vertical-align: top;
        }

        .signatures td.sig-spacer {
            width: 24%;
            border-top: none;
        }

        .sig-role {
            font-size: 8.3pt;
            font-weight: bold;
            color: #111827;
            letter-spacing: 0.4px;
        }

        .sig-name {
            font-size: 7.4pt;
            color: #374151;
            margin-top: 2px;
        }
    </style>
</head>

<body>
    <table class="top-header">
        <tr>
            @if ($logoDataUri)
                <td class="logo-cell">
                    <img class="logo-img" src="{{ $logoDataUri }}" alt="Logo">
                </td>
            @endif
            <td class="inst-cell">
                <p class="inst-name">{{ $institutionName }}</p>
                <p class="inst-sub">Instituto de Educación Superior Tecnológico Público</p>
            </td>
            <td class="office-cell">
                <p class="office-name">Oficina de Servicios Académicos</p>
                <p class="office-date">{{ $generatedAt ?? '' }}</p>
            </td>
        </tr>
    </table>

    <div class="act-title">ACTA OFICIAL DE NOTAS {{ $period }}</div>

    <table class="meta-grid">
        <tr>
            <td class="meta-label-left">Programa de Estudios</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-left">{{ $studyProgram }}</td>
            <td class="meta-label-right">Modalidad</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-right">{{ $modality ?? 'REGULAR' }}</td>
        </tr>
        <tr>
            <td class="meta-label-left">Unidad Didáctica</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-left">{{ $course }}</td>
            <td class="meta-label-right">Sede</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-right">{{ $campus ?? 'PRINCIPAL' }}</td>
        </tr>
        <tr>
            <td class="meta-label-left">Semestre</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-left"><strong>{{ $semester }}</strong></td>
            <td class="meta-label-right">Turno / Sección</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-right">{{ $shift }} - Sec. {{ $section }}</td>
        </tr>
        <tr>
            <td class="meta-label-left">Docente</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-left">{{ $teacher }}</td>
            <td class="meta-label-right">Créditos</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-right">{{ $creditsDisplay }}</td>
        </tr>
    </table>

    <table class="act-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 4.5%;">N°</th>
                <th rowspan="2" style="width: 12%;">CÓDIGO</th>
                <th rowspan="2" style="width: 37.7%;">APELLIDOS Y NOMBRES</th>
                <th rowspan="2" class="col-gap"></th>
                <th colspan="2" style="width: 23.5%;">PROMEDIO FINAL</th>
                <th rowspan="2" style="width: 20.5%;">OBSERVACIÓN</th>
            </tr>
            <tr>
                <th style="width: 7%;">Nros</th>
                <th style="width: 16.5%;">Letras</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $student)
                @php
                    $obs = $student['observation'] ?? '-';
                    $obsClass = $obs === 'APROBADO'
                        ? 'obs-approved'
                        : (str_starts_with($obs, 'DESAPROBADO') ? 'obs-failed' : 'obs-pending');
                @endphp
                <tr>
                    <td class="text-center">{{ $student['number'] }}</td>
                    <td class="text-center">{{ $student['code'] }}</td>
                    <td class="text-left">{{ $student['names'] }}</td>
                    <td class="col-gap"></td>
                    <td class="text-center">{{ $student['score_num'] }}</td>
                    <td class="text-center">{{ $student['score_words'] }}</td>
                    <td class="text-center {{ $obsClass }}">{{ $obs }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center" style="padding: 12px;">No hay estudiantes matriculados en esta unidad didáctica.</td>
                    <td class="col-gap"></td>
                    <td colspan="3" class="text-center">-</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary-line">
        <strong>Total matriculados:</strong> {{ $summary['total'] ?? 0 }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Aprobados:</strong> {{ $summary['approved'] ?? 0 }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Desaprobados:</strong> {{ $summary['failed'] ?? 0 }}
        @if (($summary['pending'] ?? 0) > 0)
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Pendientes:</strong> {{ $summary['pending'] }}
        @endif
        &nbsp;&nbsp;&middot;&nbsp;&nbsp;Nota mínima aprobatoria: 13.
    </div>

    <table class="signatures">
        <tr>
            <td class="sig-box">
                <div class="sig-role">DOCENTE</div>
                @if (!empty($teacher) && $teacher !== '-')
                    <div class="sig-name">{{ $teacher }}</div>
                @endif
            </td>
            <td class="sig-spacer"></td>
            <td class="sig-box">
                <div class="sig-role">COORDINADOR ACADÉMICO</div>
            </td>
        </tr>
    </table>
</body>

</html>
