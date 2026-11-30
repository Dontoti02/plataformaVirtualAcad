<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 1cm; size: a4 portrait; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; color: #1f2937; margin: 0; padding: 0; }
        .divOne { width: 100%; height: 70px; position: relative; background-color: #e0f7fa; }
        .divTwo { width: 78%; height: 100%; position: relative; }
        .pOne { text-align: left; font-size: 9.5pt; margin: 0; position: absolute; top: 50%; transform: translateY(-50%); padding-left: 10px; }
        .divThree { max-width: 22%; height: 100%; text-align: center; position: absolute; right: 8px; top: 0; }
        .imgOne { height: 92%; margin-top: 3px; }
        .title-banner { background-color: #1f3864; color: #fff; text-align: center; font-size: 11pt; font-weight: bold; padding: 6px 10px; margin: 6px 0 8px 0; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .meta-table td { border: 1px solid #8ea9db; padding: 4px 6px; font-size: 8pt; }
        .meta-label { width: 25%; background-color: #d9e2f3; color: #1f3864; font-weight: bold; }
        .cycle-block { margin-bottom: 10px; page-break-inside: avoid; }
        .cycle-hdr { background-color: #d9e2f3; color: #1f3864; border: 1px solid #8ea9db; border-bottom: none; padding: 4px 7px; font-size: 8.5pt; font-weight: bold; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { background-color: #2f5597; color: #fff; border: 1px solid #8ea9db; font-size: 7.5pt; padding: 5px 4px; text-transform: uppercase; }
        .data-table td { border: 1px solid #cbd5e1; font-size: 8pt; padding: 4px 5px; }
        .row-stripe { background-color: #f7f9fc; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
    </style>
</head>

<body>
    @include('exports/header')
    <div class="title-banner">{{ $title }}</div>
    <table class="meta-table">
        <tr>
            <td class="meta-label">PROGRAMA DE ESTUDIOS</td>
            <td><strong>{{ $studyProgram ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">FECHA DE EMISIÓN</td>
            <td>{{ $date }}</td>
        </tr>
    </table>

    @foreach ($cycles as $cycle)
        @php $courses = is_array($cycle['courses']) ? $cycle['courses'] : $cycle['courses']->toArray(); @endphp
        @if (count($courses) === 0) @continue @endif
        <div class="cycle-block">
            <div class="cycle-hdr">CICLO {{ $cycle['name'] }} ({{ count($courses) }} unidades didácticas)</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 10%;">#</th>
                        <th class="text-left" style="width: 75%;">UNIDAD DIDÁCTICA</th>
                        <th class="text-center" style="width: 15%;">CICLO</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($courses as $idx => $course)
                        @php $cArr = is_array($course) ? $course : (array) $course; @endphp
                        <tr class="{{ ($idx % 2) === 1 ? 'row-stripe' : '' }}">
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="text-left">{{ $cArr['name'] ?? '-' }}</td>
                            <td class="text-center">{{ $cycle['name'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
</body>

</html>
