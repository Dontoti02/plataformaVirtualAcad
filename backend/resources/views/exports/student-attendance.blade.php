@php
    $metaRows = $metaRows ?? [];
    $rows = $rows ?? [];
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $heading ?? $title }}</title>
    <style>
        @page { margin: 1cm 0.9cm 1.1cm 0.9cm; size: a4 landscape; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.8pt; color: #1f2937; margin: 0; padding: 0; }
        .divOne { width: 100%; height: 68px; position: relative; background-color: #e0f7fa; }
        .divTwo { width: 78%; height: 100%; position: relative; }
        .pOne { text-align: left; font-size: 9.5pt; margin: 0; position: absolute; top: 50%; transform: translateY(-50%); padding-left: 10px; }
        .divThree { max-width: 22%; height: 100%; text-align: center; position: absolute; right: 8px; top: 0; }
        .imgOne { height: 92%; margin-top: 3px; }
        .title-banner { background-color: #1f3864; color: #fff; text-align: center; font-size: 10.5pt; font-weight: bold; padding: 6px 10px; margin: 6px 0 8px 0; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .meta-table td { border: 1px solid #8ea9db; padding: 3.5px 6px; font-size: 7.5pt; }
        .meta-label { width: 20%; background-color: #d9e2f3; color: #1f3864; font-weight: bold; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table thead { display: table-header-group; }
        .data-table tr { page-break-inside: avoid; }
        .data-table th { background-color: #2f5597; color: #fff; border: 1px solid #8ea9db; font-size: 7.2pt; padding: 5px 4px; text-transform: uppercase; }
        .data-table td { border: 1px solid #cbd5e1; font-size: 7.3pt; padding: 4px 4px; vertical-align: middle; }
        .row-stripe { background-color: #f7f9fc; }
        .badge-dpi { background-color: #fee2e2; color: #991b1b; font-weight: bold; }
        .badge-risk { background-color: #fef3c7; color: #92400e; font-weight: bold; }
        .badge-ok { background-color: #dcfce7; color: #166534; font-weight: bold; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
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

    <table class="data-table">
        <thead>
            <tr>
                @foreach ($columns as $key => $colLabel)
                    <th class="{{ in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left' }}">{{ $colLabel }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $item)
                @php
                    $cond = (string) ($item['condition'] ?? '');
                @endphp
                <tr class="{{ ($idx % 2) === 1 ? 'row-stripe' : '' }}">
                    @foreach ($columns as $key => $colLabel)
                        @php
                            $cls = in_array($key, $columnsAligned, true) ? 'text-center' : 'text-left';
                            if ($key === 'condition') {
                                $cls .= str_starts_with($cond, 'DESAPROBADO') ? ' badge-dpi' : ($cond === 'EN RIESGO' ? ' badge-risk' : ($cond === 'REGULAR' ? ' badge-ok' : ''));
                            }
                        @endphp
                        <td class="{{ $cls }}">{{ $item[$key] ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" class="text-center">No se encontraron registros.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
