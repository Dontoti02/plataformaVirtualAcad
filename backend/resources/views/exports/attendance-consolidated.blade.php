@php
    $assistancesDates = array_keys((array) $rows);
    $assistancesDatesCount = count($assistancesDates);
    $dateChunks = $assistancesDatesCount > 0 ? array_chunk($assistancesDates, 18) : [[]];
    $totalChunks = count($dateChunks);

    $attendanceMap = [];
    foreach ($rows as $dateKey => $dateRows) {
        foreach ($dateRows as $entry) {
            $attendanceMap[$dateKey][$entry['person_id']] = $entry['assistance'] ?? '';
        }
    }

    $summaryData = $summary ?? [];
    $dpiThreshold = $summaryData['dpi_threshold'] ?? 30;
    $dpiBaseSessions = $summaryData['dpi_base_sessions'] ?? 16;
    $dpiMinAbsences = $summaryData['dpi_min_absences'] ?? 5;
    $totalStudents = $summaryData['total_students'] ?? count($participants);
    $dpiCount = $summaryData['dpi_count'] ?? 0;
    $regularCount = $summaryData['regular_count'] ?? 0;
    $dpiStudents = $summaryData['dpi_students'] ?? [];
    $isPartialRange = !empty($summaryData['is_partial_range']);
    $courseDpiStudents = $summaryData['course_dpi_students'] ?? [];
    $dateSessions = $summaryData['date_sessions'] ?? [];
    $teacherName = $summaryData['teacher_name'] ?? '-';
    $headingTitle = $heading ?? $title;

    $metaPairs = collect($classroomColumns)
        ->map(fn ($label, $key) => ['label' => $label, 'value' => $classroomRows[$key] ?? '-'])
        ->values()
        ->chunk(2);
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $headingTitle }}</title>
    <style>
        @page {
            margin: 2.2cm 0.9cm 1.1cm 0.9cm;
            size: a4 landscape;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7.5pt;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }

        .header {
            position: fixed;
            top: -1.8cm;
            left: 0;
            right: 0;
            height: 54px;
        }

        .header-bar {
            width: 100%;
            height: 54px;
            position: relative;
            border-bottom: 2px solid #1f3864;
        }

        .header-name {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 72%;
            margin: 0;
            font-size: 9.5pt;
            font-weight: bold;
            color: #1f3864;
        }

        .header-meta-right {
            position: absolute;
            right: 58px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 7pt;
            color: #4b5563;
            text-align: right;
        }

        .header-logo {
            position: absolute;
            right: 0;
            top: 3px;
            height: 44px;
        }

        .title {
            margin: 0 0 6px;
            padding: 5px 8px;
            background-color: #1f3864;
            color: #ffffff;
            font-size: 10.5pt;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.03em;
        }

        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .meta th,
        .meta td {
            border: 1px solid #8ea9db;
            padding: 3px 5px;
            font-size: 7pt;
            text-align: left;
            vertical-align: middle;
        }

        .meta th {
            width: 16%;
            background-color: #d9e2f3;
            color: #1f3864;
            font-weight: bold;
        }

        .meta td {
            width: 34%;
            background-color: #ffffff;
        }

        .grid {
            width: 100%;
            border-collapse: collapse;
        }

        .grid thead {
            display: table-header-group;
        }

        .grid tr {
            page-break-inside: avoid;
        }

        .grid th,
        .grid td {
            border: 1px solid #8ea9db;
            padding: 2.5px 3px;
            font-size: 7pt;
            text-align: center;
            vertical-align: middle;
        }

        .grid th.hdr-dark {
            background-color: #1f3864;
            color: #ffffff;
            font-weight: bold;
            padding: 4px 3px;
        }

        .grid th.hdr-sub {
            background-color: #2f5597;
            color: #ffffff;
            font-weight: bold;
        }

        .grid th.date-cell {
            height: 48px;
            padding: 0;
            position: relative;
        }

        .rot-date {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 42px;
            height: 12px;
            margin-top: -6px;
            margin-left: -21px;
            transform: rotate(-90deg);
            font-size: 6pt;
            line-height: 12px;
            font-weight: bold;
            white-space: nowrap;
            text-align: center;
        }

        .grid td.student-name {
            text-align: left;
            padding: 2.5px 5px;
            word-wrap: break-word;
            font-size: 6.9pt;
        }

        .grid tr.striped td {
            background-color: #f7f9fc;
        }

        .mark-p {
            color: #1f2937;
        }

        .mark-t {
            color: #b45309;
            font-weight: bold;
        }

        .mark-f {
            color: #b91c1c;
            font-weight: bold;
        }

        .badge-dpi {
            background-color: #fee2e2 !important;
            color: #991b1b;
            font-weight: bold;
        }

        .badge-risk {
            background-color: #fef3c7 !important;
            color: #92400e;
            font-weight: bold;
        }

        .badge-regular {
            background-color: #dcfce7 !important;
            color: #166534;
            font-weight: bold;
        }

        .badge-none {
            color: #6b7280;
        }

        .pct-dpi {
            color: #991b1b;
            font-weight: bold;
        }

        .pct-warn {
            color: #b45309;
            font-weight: bold;
        }

        .summary-box {
            margin-top: 8px;
            border: 1px solid #8ea9db;
            background-color: #f8fafc;
            padding: 6px 8px;
            page-break-inside: avoid;
        }

        .summary-title {
            margin: 0 0 4px;
            font-size: 7.8pt;
            font-weight: bold;
            color: #1f3864;
            text-transform: uppercase;
        }

        .summary-stats {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .summary-stats td {
            font-size: 7pt;
            padding: 2px 6px 2px 0;
        }

        .dpi-alert {
            margin-top: 4px;
            padding: 4px 6px;
            background-color: #fef2f2;
            border-left: 3px solid #b91c1c;
            font-size: 6.8pt;
            color: #7f1d1d;
        }

        .partial-note {
            margin-top: 4px;
            padding: 4px 6px;
            background-color: #eff6ff;
            border-left: 3px solid #1d4ed8;
            font-size: 6.8pt;
            color: #1e3a8a;
        }

        .legend {
            margin-top: 5px;
            font-size: 6.5pt;
            color: #4b5563;
        }

        .signatures {
            width: 100%;
            margin-top: 26px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        .signatures td {
            width: 38%;
            padding-top: 4px;
            border-top: 1px solid #1f2937;
            font-size: 7.2pt;
            text-align: center;
            color: #1f2937;
        }

        .signatures td.spacer {
            width: 24%;
            border-top: none;
        }

        .page-break {
            page-break-before: always;
        }

        .chunk-label {
            margin: 0 0 4px;
            font-size: 7.2pt;
            font-weight: bold;
            color: #2f5597;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="header-bar">
            <p class="header-name">{{ $institutionName }}</p>
            <div class="header-meta-right">
                Fecha de emisión: {{ $date ?? date('d/m/Y') }}
            </div>
            @if ($institutionLogo)
                <img class="header-logo"
                    src="data:image/{{ mime_content_type(storage_path("app/$institutionLogo")) }};base64,{{ base64_encode(file_get_contents(storage_path("app/$institutionLogo"))) }}"
                    alt="Logo">
            @endif
        </div>
    </div>

    @foreach ($dateChunks as $chunkIndex => $dateChunk)
        @php
            $isLastChunk = $chunkIndex === $totalChunks - 1;
            $chunkCount = count($dateChunk);
            $numPct = 3.0;
            $dniPct = 7.5;
            $datePct = $chunkCount > 12 ? 2.5 : 3.2;
            $datesTotalPct = $chunkCount * $datePct;
            $summaryTotalPct = $isLastChunk ? 23.0 : 0.0;
            $studentPct = max(20.0, 100.0 - $numPct - $dniPct - $datesTotalPct - $summaryTotalPct);
        @endphp

        @if ($chunkIndex > 0)
            <div class="page-break"></div>
        @endif

        <h1 class="title">{{ $headingTitle }}</h1>

        @if ($chunkIndex === 0)
            <table class="meta">
                @foreach ($metaPairs as $pair)
                    <tr>
                        @foreach ($pair as $item)
                            <th>{{ $item['label'] }}</th>
                            <td>{{ $item['value'] }}</td>
                        @endforeach
                        @if ($pair->count() === 1)
                            <th>SESIONES EN RANGO</th>
                            <td>{{ $assistancesDatesCount }}</td>
                        @endif
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($totalChunks > 1)
            <p class="chunk-label">
                Bloque {{ $chunkIndex + 1 }} de {{ $totalChunks }}
                ({{ \Carbon\Carbon::parse($dateChunk[0])->format('d/m/Y') }} al
                {{ \Carbon\Carbon::parse($dateChunk[$chunkCount - 1])->format('d/m/Y') }})
            </p>
        @endif

        <table class="grid">
            <thead>
                <tr>
                    <th rowspan="2" class="hdr-dark" style="width: {{ $numPct }}%;">N°</th>
                    <th rowspan="2" class="hdr-dark" style="width: {{ $dniPct }}%;">DNI</th>
                    <th rowspan="2" class="hdr-dark" style="width: {{ $studentPct }}%; text-align: left; padding-left: 5px;">APELLIDOS Y NOMBRES</th>
                    <th colspan="{{ $chunkCount }}" class="hdr-dark" style="width: {{ $datesTotalPct }}%;">ASISTENCIA</th>
                    @if ($isLastChunk)
                        <th colspan="5" class="hdr-dark" style="width: {{ $summaryTotalPct }}%;">RESUMEN / CONTROL DPI</th>
                    @endif
                </tr>
                <tr>
                    @foreach ($dateChunk as $date)
                        <th class="hdr-sub date-cell" style="width: {{ $datePct }}%;">
                            <div class="rot-date">{{ \Carbon\Carbon::parse($date)->format('d/m/y') }}</div>
                        </th>
                    @endforeach
                    @if ($isLastChunk)
                        <th class="hdr-sub" style="width: 3.0%;">P</th>
                        <th class="hdr-sub" style="width: 3.0%;">T</th>
                        <th class="hdr-sub" style="width: 3.0%;">F</th>
                        <th class="hdr-sub" style="width: 6.0%;">% INAS.</th>
                        <th class="hdr-sub" style="width: 8.0%;">CONDICIÓN</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($participants as $indexParticipant => $participant)
                    @php
                        $isDpi = !empty($participant['is_dpi']);
                        $isRisk = !empty($participant['is_risk']);
                        $condition = $participant['condition'] ?? '-';
                        $pct = (float) ($participant['absence_percentage'] ?? 0);
                        $totalMarked = (int) ($participant['total_marked'] ?? 0);
                        $condClass = $isDpi ? 'badge-dpi' : ($isRisk ? 'badge-risk' : ($condition === 'REGULAR' ? 'badge-regular' : 'badge-none'));
                    @endphp
                    <tr class="{{ ($indexParticipant + 1) % 2 !== 0 ? 'striped' : '' }}">
                        <td>{{ $indexParticipant + 1 }}</td>
                        <td>{{ $participant['document_number'] ?? '-' }}</td>
                        <td class="student-name">{{ $participant['person'] ?? 'SIN DATOS' }}</td>

                        @foreach ($dateChunk as $dateKey)
                            @php
                                $mark = $attendanceMap[$dateKey][$participant['id']] ?? '';
                                $markClass = $mark === 'F' ? 'mark-f' : ($mark === 'T' ? 'mark-t' : 'mark-p');
                            @endphp
                            <td class="{{ $markClass }}">{{ $mark }}</td>
                        @endforeach

                        @if ($isLastChunk)
                            <td>{{ $participant['attended'] ?? 0 }}</td>
                            <td class="{{ ($participant['late'] ?? 0) > 0 ? 'mark-t' : '' }}">{{ $participant['late'] ?? 0 }}</td>
                            <td class="{{ $isDpi ? 'mark-f' : '' }}">{{ $participant['absence'] ?? 0 }}</td>
                            <td class="{{ $isDpi ? 'pct-dpi' : ($isRisk ? 'pct-warn' : '') }}">
                                {{ $totalMarked > 0 ? number_format($pct, 1) . '%' : '-' }}
                            </td>
                            <td class="{{ $condClass }}">
                                {{ $condition }}
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <div class="summary-box">
        <p class="summary-title">Resumen para Unidad Académica</p>
        <table class="summary-stats">
            <tr>
                <td><strong>Total estudiantes:</strong> {{ $totalStudents }}</td>
                <td><strong>Sesiones evaluadas en el rango:</strong> {{ $assistancesDatesCount }}</td>
                <td><strong>Estudiantes regulares:</strong> {{ $regularCount }}</td>
                <td style="{{ $dpiCount > 0 ? 'color: #991b1b; font-weight: bold;' : '' }}">
                    <strong>Estudiantes en DPI (&ge; {{ number_format($dpiThreshold, 0) }}% de {{ $dpiBaseSessions }} ses.):</strong> {{ $dpiCount }}
                </td>
            </tr>
        </table>

        @if ($dpiCount > 0)
            <div class="dpi-alert">
                <strong>Relación de estudiantes en situación DPI en el rango evaluado:</strong>
                @foreach ($dpiStudents as $idx => $s)
                    {{ $idx > 0 ? ' | ' : '' }}{{ $s['document_number'] }} - {{ $s['person'] }} ({{ $s['absence'] }}/{{ $dpiBaseSessions }} = {{ number_format($s['absence_percentage'], 1) }}%)
                @endforeach
            </div>
        @endif

        @if ($isPartialRange)
            <div class="partial-note">
                <strong>Nota sobre rango parcial:</strong> El rango seleccionado incluye {{ $assistancesDatesCount }} de {{ $summaryData['total_course_dates'] ?? $assistancesDatesCount }} sesiones registradas en la unidad didáctica.
                @if (count($courseDpiStudents) > 0)
                    <strong>DPI acumulado total del curso:</strong>
                    @foreach ($courseDpiStudents as $idx => $s)
                        {{ $idx > 0 ? ' | ' : '' }}{{ $s['document_number'] }} - {{ $s['person'] }} ({{ $s['absence'] }}/{{ $dpiBaseSessions }} = {{ number_format($s['absence_percentage'], 1) }}%)
                    @endforeach
                @else
                    En el acumulado total del curso ningún estudiante alcanza el {{ number_format($dpiThreshold, 0) }}% de {{ $dpiBaseSessions }} sesiones.
                @endif
            </div>
        @endif

        @if (!empty($dateSessions) && is_array($dateSessions))
            <div class="partial-note" style="background: #f8fafc; border-color: #cbd5e1; color: #334155;">
                <strong>Sesiones vinculadas:</strong>
                @foreach ($dateSessions as $dKey => $sTitle)
                    {{ !$loop->first ? ' | ' : '' }}{{ \Carbon\Carbon::parse($dKey)->format('d/m/Y') }}: {{ $sTitle }}
                @endforeach
            </div>
        @endif

        <p class="legend">
            <strong>Leyenda:</strong> P = Presente | T = Tardanza | F = Falta (Inasistencia) | % Inas. = F / {{ $dpiBaseSessions }} &times; 100 |
            <strong>DPI</strong> = Desaprobación por Inasistencias (&ge; {{ number_format($dpiThreshold, 0) }}% de {{ $dpiBaseSessions }} sesiones = desde {{ $dpiMinAbsences }} faltas).
        </p>
    </div>

    <table class="signatures">
        <tr>
            <td>
                <strong>DOCENTE</strong><br>
                {{ $teacherName }}
            </td>
            <td class="spacer"></td>
            <td>
                <strong>JEFE DE UNIDAD ACADÉMICA</strong><br>
                V&deg; B&deg; Unidad Académica
            </td>
        </tr>
    </table>
</body>

</html>
