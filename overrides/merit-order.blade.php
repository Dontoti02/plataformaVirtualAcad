@php
    $metaRows = $metaRows ?? [];
    $rows = $rows ?? [];
    $firstPlaceText = $firstPlaceText ?? null;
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
            font-size: 11pt;
            font-weight: bold;
            padding: 7px 10px;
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
            padding: 4px 7px;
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

        .first-place-box {
            border: 1px solid #d97706;
            background-color: #fef3c7;
            color: #92400e;
            padding: 6px 10px;
            font-size: 8.5pt;
            font-weight: bold;
            margin-bottom: 10px;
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
            font-size: 8pt;
            padding: 6px 5px;
            text-transform: uppercase;
        }

        .data-table td {
            border: 1px solid #cbd5e1;
            font-size: 8pt;
            padding: 4.5px 5px;
        }

        .row-stripe {
            background-color: #f7f9fc;
        }

        .row-first {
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

        .footer-note {
            margin-top: 8px;
            font-size: 7.5pt;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>

<body>
    @include('exports/header')

    <div class="title-banner">{{ $heading ?? $title }}</div>

    <table class="meta-table">
        @foreach ($metaRows as $meta)
            @if (!empty($meta['highlight']))
                @continue
            @endif
            <tr>
                <td class="meta-label">{{ $meta['label'] }}</td>
                <td class="meta-value">{{ $meta['value'] }}</td>
            </tr>
        @endforeach
    </table>

    @if ($firstPlaceText)
        <div class="first-place-box">1° PUESTO: {{ $firstPlaceText }}</div>
    @endif

    @if (count($rows) === 0)
        <p class="text-center" style="padding: 16px; border: 1px solid #cbd5e1;">
            No se encontraron estudiantes con calificaciones para los filtros seleccionados.
        </p>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    @foreach ($columns as $key => $colLabel)
                        <th class="{{ in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left' }}">
                            {{ $colLabel }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $idx => $item)
                    @php
                        $isFirst = ((int) ($item['order'] ?? 0) === 1) || str_starts_with((string) ($item['merit_label'] ?? ''), '1° Puesto');
                        $rowClass = $isFirst ? 'row-first' : ($idx % 2 === 1 ? 'row-stripe' : '');
                    @endphp
                    <tr class="{{ $rowClass }}">
                        @foreach ($columns as $key => $colLabel)
                            @php
                                $val = $item[$key] ?? '-';
                                if ($key === 'semester_average') {
                                    $val = number_format((float) $val, 2, '.', '');
                                }
                            @endphp
                            <td class="{{ in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left' }}">
                                {{ $val }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="footer-note">Total de estudiantes en reporte: {{ count($rows) }}</div>
    @endif
</body>

</html>
