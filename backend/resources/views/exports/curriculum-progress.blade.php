@php
    $metaRows = $metaRows ?? [];
    $cycles = $cycles ?? [];
    $summary = $summary ?? [];
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $heading ?? $title }}</title>
    <style>
        @page { margin: 1cm; size: a4 portrait; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.3pt; color: #1f2937; margin: 0; padding: 0; }
        .divOne { width: 100%; height: 70px; position: relative; background-color: #e0f7fa; }
        .divTwo { width: 78%; height: 100%; position: relative; }
        .pOne { text-align: left; font-size: 9.5pt; margin: 0; position: absolute; top: 50%; transform: translateY(-50%); padding-left: 10px; }
        .divThree { max-width: 22%; height: 100%; text-align: center; position: absolute; right: 8px; top: 0; }
        .imgOne { height: 92%; margin-top: 3px; }
        .title-banner { background-color: #1f3864; color: #fff; text-align: center; font-size: 11pt; font-weight: bold; padding: 6px 10px; margin: 6px 0 8px 0; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .meta-table td { border: 1px solid #8ea9db; padding: 4px 6px; font-size: 7.8pt; }
        .meta-label { width: 25%; background-color: #d9e2f3; color: #1f3864; font-weight: bold; }
        .cycle-block { margin-bottom: 11px; page-break-inside: avoid; }
        .cycle-hdr { background-color: #d9e2f3; color: #1f3864; border: 1px solid #8ea9db; border-bottom: none; padding: 4px 7px; font-size: 8.2pt; font-weight: bold; }
        .cycle-stat { float: right; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { background-color: #2f5597; color: #fff; border: 1px solid #8ea9db; font-size: 7.4pt; padding: 5px 4px; text-transform: uppercase; }
        .data-table td { border: 1px solid #cbd5e1; font-size: 7.7pt; padding: 4px 4px; vertical-align: middle; }
        .row-stripe { background-color: #f7f9fc; }
        .badge-ok { background-color: #dcfce7; color: #166534; font-weight: bold; }
        .badge-bad { background-color: #fee2e2; color: #991b1b; font-weight: bold; }
        .badge-warn { background-color: #fef3c7; color: #92400e; font-weight: bold; }
        .badge-pend { background-color: #f1f5f9; color: #475569; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .signatures { width: 100%; margin-top: 32px; border-collapse: collapse; page-break-inside: avoid; }
        .signatures td { width: 38%; padding-top: 4px; border-top: 1px solid #1f2937; font-size: 7.6pt; text-align: center; }
        .signatures td.spacer { width: 24%; border-top: none; }
    </style>
</head>

<body>
    @include('exports/header')
    <div class="title-banner">{{ $heading ?? $title }}</div>

    <table class="meta-table">
        @foreach ($metaRows as $meta)
            <tr>
                <td class="meta-label">{{ $meta['label'] }}</td>
                <td>{{ $meta['value'] }}</td>
            </tr>
        @endforeach
    </table>

    @foreach ($cycles as $cycle)
        @php $courses = $cycle['courses'] ?? []; @endphp
        @if (count($courses) === 0) @continue @endif
        <div class="cycle-block">
            <div class="cycle-hdr">
                CICLO {{ $cycle['name'] }}
                <span class="cycle-stat">Aprobadas: {{ $cycle['approved_courses'] }} / {{ $cycle['total_courses'] }} &nbsp;|&nbsp; Créditos: {{ $cycle['approved_credits'] ?? 0 }} / {{ $cycle['total_credits'] ?? 0 }}</span>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 5%;">#</th>
                        <th class="text-left" style="width: 45%;">UNIDAD DIDÁCTICA</th>
                        <th class="text-center" style="width: 8%;">CRÉD.</th>
                        <th class="text-center" style="width: 11%;">PERIODO</th>
                        <th class="text-center" style="width: 9%;">NOTA</th>
                        <th class="text-center" style="width: 22%;">ESTADO</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($courses as $idx => $course)
                        @php
                            $st = $course['status'] ?? 'PENDIENTE';
                            $cls = $st === 'APROBADO' ? 'badge-ok' : (str_starts_with($st, 'DESAPROBADO') ? 'badge-bad' : ($st === 'EN CURSO' ? 'badge-warn' : 'badge-pend'));
                        @endphp
                        <tr class="{{ ($idx % 2) === 1 ? 'row-stripe' : '' }}">
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="text-left">{{ $course['name'] }}</td>
                            <td class="text-center">{{ $course['credits_display'] ?? ($course['credits'] ?? '-') }}</td>
                            <td class="text-center">{{ $course['period'] }}</td>
                            <td class="text-center" style="font-weight: bold;">{{ $course['score_display'] }}</td>
                            <td class="text-center {{ $cls }}">{{ $st }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    <table class="signatures">
        <tr>
            <td><strong>SECRETARÍA ACADÉMICA</strong><br>V&deg; B&deg;</td>
            <td class="spacer"></td>
            <td><strong>JEFE DE UNIDAD ACADÉMICA / DIRECCIÓN</strong><br>V&deg; B&deg;</td>
        </tr>
    </table>
</body>

</html>
