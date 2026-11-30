<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 1cm; size: a4 landscape; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; color: #1f2937; margin: 0; padding: 0; }
        .divOne { width: 100%; height: 68px; position: relative; background-color: #e0f7fa; }
        .divTwo { width: 78%; height: 100%; position: relative; }
        .pOne { text-align: left; font-size: 9.5pt; margin: 0; position: absolute; top: 50%; transform: translateY(-50%); padding-left: 10px; }
        .divThree { max-width: 22%; height: 100%; text-align: center; position: absolute; right: 8px; top: 0; }
        .imgOne { height: 92%; margin-top: 3px; }
        .title-banner { background-color: #1f3864; color: #fff; text-align: center; font-size: 11pt; font-weight: bold; padding: 6px 10px; margin: 6px 0 8px 0; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .meta-table td { border: 1px solid #8ea9db; padding: 4px 6px; font-size: 8pt; }
        .meta-label { width: 20%; background-color: #d9e2f3; color: #1f3864; font-weight: bold; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { background-color: #2f5597; color: #fff; border: 1px solid #8ea9db; font-size: 7.8pt; padding: 5px 5px; text-transform: uppercase; }
        .data-table td { border: 1px solid #cbd5e1; font-size: 8pt; padding: 5px 5px; vertical-align: middle; }
        .row-stripe { background-color: #f7f9fc; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .footer-note { margin-top: 8px; font-size: 8pt; font-weight: bold; color: #1f3864; }
    </style>
</head>

<body>
    @include('exports/header')
    <div class="title-banner">{{ $title }}</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">ESTUDIANTE</td>
            <td><strong>{{ $studentDocumentNumber }} - {{ $studentNames }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">FECHA DE EMISIÓN</td>
            <td>{{ $date }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                @foreach ($columns as $key => $column)
                    <th class="{{ in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left' }}">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $indexRows => $row)
                <tr class="{{ ($indexRows % 2) === 1 ? 'row-stripe' : '' }}">
                    @foreach ($columns as $key => $column)
                        <td class="{{ in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left' }}">
                            {{ $key === 'id' ? $indexRows + 1 : ($row[$key] ?? '-') }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" class="text-center">No se encontraron matrículas registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">NRO. DE MATRÍCULAS REGISTRADAS: {{ count($rows) }}</div>
</body>

</html>
