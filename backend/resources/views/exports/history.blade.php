@php
    $summary = $summary ?? [];
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 1cm;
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
            font-size: 11pt;
            font-weight: bold;
            padding: 6px 10px;
            margin: 6px 0 8px 0;
            letter-spacing: 0.4px;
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
            width: 24%;
            background-color: #d9e2f3;
            color: #1f3864;
            font-weight: bold;
        }

        .meta-value {
            width: 76%;
            background-color: #ffffff;
        }

        .period-block {
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .period-hdr {
            background-color: #d9e2f3;
            color: #1f3864;
            border: 1px solid #8ea9db;
            border-bottom: none;
            padding: 4px 7px;
            font-size: 8.5pt;
            font-weight: bold;
        }

        .period-avg {
            float: right;
            font-weight: bold;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background-color: #2f5597;
            color: #ffffff;
            border: 1px solid #8ea9db;
            font-size: 7.5pt;
            padding: 5px 4px;
            text-transform: uppercase;
        }

        .data-table td {
            border: 1px solid #cbd5e1;
            font-size: 7.8pt;
            padding: 4px 4px;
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

        .period-foot {
            font-size: 7.5pt;
            color: #4b5563;
            padding: 3px 2px;
        }
    </style>
</head>

<body>
    @include('exports/header')

    <div class="title-banner">{{ $title }}</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">ESTUDIANTE</td>
            <td class="meta-value"><strong>{{ $student }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">PROGRAMA DE ESTUDIOS</td>
            <td class="meta-value">{{ $studyProgram ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">FECHA DE EMISIÓN</td>
            <td class="meta-value">{{ $date }}</td>
        </tr>
        @if (!empty($summary))
            <tr>
                <td class="meta-label">RESUMEN GENERAL</td>
                <td class="meta-value">
                    <strong>U. Didácticas:</strong> {{ $summary['total_courses'] ?? 0 }} |
                    <strong>Aprobadas:</strong> {{ $summary['approved_courses'] ?? 0 }} |
                    <strong>Desaprobadas:</strong> {{ $summary['failed_courses'] ?? 0 }} |
                    <strong>Créditos:</strong> {{ $summary['approved_credits'] ?? 0 }} / {{ $summary['total_credits'] ?? 0 }} |
                    <strong>PPA General:</strong> {{ number_format((float) ($summary['accumulated_average'] ?? 0), 2, '.', '') }}
                </td>
            </tr>
        @endif
    </table>

    @foreach ($rows as $row)
        @php
            $courses = is_array($row['courses']) ? $row['courses'] : $row['courses']->toArray();
        @endphp
        @if (count($courses) === 0)
            @continue
        @endif
        <div class="period-block">
            <div class="period-hdr">
                SEMESTRE: {{ $row['name'] }}
                <span class="period-avg">
                    PPS: {{ number_format((float) $row['semester_average'], 2, '.', '') }} &nbsp;|&nbsp;
                    PPA: {{ number_format((float) $row['accumulated_average'], 2, '.', '') }}
                </span>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        @foreach ($columns as $key => $column)
                            <th class="{{ in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left' }}">
                                {{ $column }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($courses as $index => $course)
                        @php
                            $cArr = is_array($course) ? $course : (array) $course;
                            $cond = (string) ($cArr['condition'] ?? '');
                        @endphp
                        <tr class="{{ ($index % 2) === 1 ? 'row-stripe' : '' }}">
                            @foreach ($columns as $key => $column)
                                @php
                                    $align = in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left';
                                    $cls = $align;
                                    if ($key === 'condition') {
                                        $cls .= $cond === 'APROBADO' ? ' badge-ok' : (str_starts_with($cond, 'DESAPROBADO') ? ' badge-bad' : ($cond === 'EN CURSO' ? ' badge-warn' : ''));
                                    }
                                    $val = $key === 'id' ? $index + 1 : ($cArr[$key] ?? '-');
                                @endphp
                                <td class="{{ $cls }}">{{ $val }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="period-foot">
                <strong>NRO. DE UNIDADES DIDÁCTICAS:</strong> {{ count($courses) }}
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>CRÉDITOS DEL SEMESTRE:</strong> {{ $row['semester_credits'] ?? 0 }}
            </div>
        </div>
    @endforeach
</body>

</html>
