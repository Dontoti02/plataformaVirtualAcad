@php
    $metaRows = $metaRows ?? [];
    $rows = $rows ?? [];
    $summary = $summary ?? [];
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $heading ?? $title }}</title>
    <style>
        @page {
            margin: 1cm 0.9cm 1.1cm 0.9cm;
            size: a4 landscape;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7.8pt;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }

        .divOne {
            width: 100%;
            height: 68px;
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
            font-size: 10.5pt;
            font-weight: bold;
            padding: 6px 10px;
            margin: 6px 0 8px 0;
            letter-spacing: 0.4px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .meta-table td {
            border: 1px solid #8ea9db;
            padding: 3.5px 6px;
            font-size: 7.5pt;
        }

        .meta-label {
            width: 20%;
            background-color: #d9e2f3;
            color: #1f3864;
            font-weight: bold;
        }

        .meta-value {
            width: 80%;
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
            font-size: 7.2pt;
            padding: 5px 4px;
            text-transform: uppercase;
        }

        .data-table td {
            border: 1px solid #cbd5e1;
            font-size: 7.2pt;
            padding: 4px 4px;
            vertical-align: middle;
        }

        .row-stripe {
            background-color: #f7f9fc;
        }

        .badge-dpi {
            background-color: #fee2e2;
            color: #991b1b;
            font-weight: bold;
        }

        .badge-risk {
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

        .summary-footer {
            margin-top: 8px;
            font-size: 7.5pt;
            color: #374151;
        }

        .signatures {
            width: 100%;
            margin-top: 28px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        .signatures td {
            width: 38%;
            padding-top: 4px;
            border-top: 1px solid #1f2937;
            font-size: 7.5pt;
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

    <div class="title-banner">{{ $heading ?? $title }}</div>

    <table class="meta-table">
        @foreach ($metaRows as $meta)
            <tr>
                <td class="meta-label">{{ $meta['label'] }}</td>
                <td class="meta-value">{{ $meta['value'] }}</td>
            </tr>
        @endforeach
    </table>

    @if (count($rows) === 0)
        <p class="text-center" style="padding: 16px; border: 1px solid #cbd5e1;">
            No se encontraron estudiantes que cumplan la condición seleccionada con los filtros aplicados.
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
                        $isDpi = !empty($item['is_dpi']);
                        $isRisk = !empty($item['is_risk']);
                    @endphp
                    <tr class="{{ ($idx % 2) === 1 ? 'row-stripe' : '' }}">
                        @foreach ($columns as $key => $colLabel)
                            @php
                                $cellClass = in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left';
                                if ($key === 'condition') {
                                    $cellClass .= $isDpi ? ' badge-dpi' : ($isRisk ? ' badge-risk' : '');
                                }
                            @endphp
                            <td class="{{ $cellClass }}">{{ $item[$key] ?? '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="summary-footer">
        <strong>Resumen:</strong>
        Casos DPI: {{ $summary['total_dpi_cases'] ?? 0 }} ({{ $summary['unique_dpi_students'] ?? 0 }} estudiantes únicos) |
        En Riesgo: {{ $summary['total_risk_cases'] ?? 0 }} |
        Registros mostrados: {{ count($rows) }}
    </div>

    <table class="signatures">
        <tr>
            <td><strong>JEFE DE UNIDAD ACADÉMICA</strong><br>V&deg; B&deg;</td>
            <td class="spacer"></td>
            <td><strong>SECRETARÍA ACADÉMICA / DIRECCIÓN</strong><br>V&deg; B&deg;</td>
        </tr>
    </table>
</body>

</html>
