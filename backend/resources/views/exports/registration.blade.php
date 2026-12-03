@php
    $docTitle = !empty($title) && $title !== 'LISTADO DE INSCRIPCIONES' ? $title : 'BOLETA DE MATRÍCULA';
    $periodFormatted = $periodFormatted ?? str_replace(['-1', '-2'], [' I', ' II'], $period ?? '');
    $shift = $shift ?? ($rows[0]['shift'] ?? 'MAÑANA');
@endphp
<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>{{ $docTitle }}</title>
    <style>
        @page {
            margin: 1cm;
            size: landscape;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #000;
            margin: 0;
            padding: 0;
        }

        .divOne {
            width: 100%;
            height: 80px;
            position: relative;
            background-color: #e0f7fa;
        }

        .divTwo {
            width: 80%;
            height: 100%;
            position: relative;
        }

        .pOne {
            text-align: left;
            font-size: 10pt;
            margin-top: 0;
            margin-bottom: 0;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
        }

        .divThree {
            max-width: 20%;
            height: 100%;
            text-align: center;
            position: absolute;
            right: 0px;
            top: 0px;
        }

        .imgOne {
            height: 100%;
        }

        .h1One {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .pTwo {
            text-align: right;
            font-size: 9.5pt;
            margin-top: 0;
            margin-bottom: 8px;
        }

        .tableInfo {
            width: 100%;
            margin: 0 0 10px 0;
            border-collapse: collapse;
            font-size: 9.5pt;
        }

        .tableInfo td {
            vertical-align: top;
            padding: 2.5px 4px;
        }

        .pFour {
            text-align: left;
            font-size: 9.5pt;
            margin-top: 8px;
            margin-bottom: 0;
            padding: 4px;
        }

        .tableOne {
            width: 100%;
            margin: auto;
            border-collapse: collapse;
        }

        .thOne {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-size: 9.5pt;
            font-weight: bold;
            padding: 5px 4px;
        }

        .tdOne {
            font-size: 9pt;
            padding: 5px 4px;
        }
    </style>
</head>

<body>
    @include('exports/header')
    <h1 class="h1One">{{ $docTitle }}</h1>
    <p class="pTwo">{{ $date }}</p>

    <table class="tableInfo">
        <tr>
            <td style="width: 54%;"><strong>ALUMNO:</strong> {{ $student }}</td>
            <td style="width: 46%;"><strong>PROGRAMA DE ESTUDIOS:</strong> {{ $studyProgram ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>PERIODO ACADÉMICO:</strong> {{ $periodFormatted ?? $period }}</td>
            <td><strong>SEMESTRE / CICLO:</strong> {{ $cycle ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>TURNO:</strong> {{ $shift ?? 'MAÑANA' }}</td>
            <td><strong>ESTADO:</strong> {{ $studentStatus ?? 'ACTIVO' }}</td>
        </tr>
    </table>

    <table class="tableOne">
        <thead>
            <tr>
                <th class="thOne" style="width: 5%; text-align: center;">#</th>
                <th class="thOne" style="width: 53%; text-align: left;">UNIDAD DIDÁCTICA / ASIGNATURA</th>
                <th class="thOne" style="width: 27%; text-align: left;">DOCENTE</th>
                <th class="thOne" style="width: 7%; text-align: center;">CRÉDITOS</th>
                <th class="thOne" style="width: 8%; text-align: center;">ESTADO</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $indexRows => $row)
                <tr style="{{ $indexRows + 1 == count($rows) ? 'border-bottom: 1px solid #000;' : '' }}
                    {{ ($indexRows + 1) % 2 != 0 ? 'background-color: #f5f5f5;' : '' }}">
                    <td class="tdOne" style="text-align: center;">{{ $indexRows + 1 }}</td>
                    <td class="tdOne" style="text-align: left;">{{ $row['course'] ?? '-' }}</td>
                    <td class="tdOne" style="text-align: left;">{{ $row['teacher'] ?? '-' }}</td>
                    <td class="tdOne" style="text-align: center;">{{ $row['credits'] ?? '-' }}</td>
                    <td class="tdOne" style="text-align: center;">{{ $row['status'] ?? 'ACTIVO' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="pFour">
        <strong>NRO. DE CURSOS:</strong> {{ count($rows) }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>TOTAL DE CRÉDITOS:</strong> {{ $totalCredits ?? 0 }}
    </p>
</body>

</html>
