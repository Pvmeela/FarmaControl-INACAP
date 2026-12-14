<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <title>FarmaControl - {{ $r['titulo'] }}</title>

    @php
        $cesfam = $r['entorno'] === 'cesfam';

        $primario = $cesfam ? '#594475' : '#294E82';
        $pastel = $cesfam ? '#EDE5F7' : '#DCEBFA';
        $fondo = $cesfam ? '#F8F6FC' : '#F4F8FD';
        $borde = $cesfam ? '#E3D9F0' : '#D8E5F2';

        $mostrar = function ($v, $col) {

            if ($v === null) {
                return '';
            }

            if (in_array($col, [
                'Fecha Chile',
                'Horario Chile',
                'Vencimiento',
                'Emisión'
            ], true)) {

                return preg_replace(
                    '/^(\d{4})-(\d{2})-(\d{2})/',
                    '$3/$2/$1',
                    (string)$v
                );
            }

            if ($col === 'Total CLP' && is_numeric($v)) {

                return '$'.number_format(
                    $v,
                    floor($v) == $v ? 0 : 2,
                    ',',
                    '.'
                );
            }

            return $v;
        };
    @endphp

    <style>

        @page {
            margin: 28px 30px 48px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #1F2937;
        }

        .logos {
            width: 100%;
            margin-bottom: 16px;
            border-collapse: collapse;
        }

        .logos td {
            vertical-align: middle;
        }

        .logo-farma {
            height: 43px;
        }

        .logo-inacap {
            width: 112px;
        }

        .marca {
            font-size: 17px;
            font-weight: bold;
            color: {{ $primario }};
        }

        .submarca {
            font-size: 9px;
            color: #4B5563;
        }

        .encabezado {
            background: {{ $pastel }};
            padding: 18px;
            border: 1px solid {{ $borde }};
        }

        .entorno {
            display: inline-block;
            background: white;
            color: {{ $primario }};
            padding: 6px 10px;
            font-size: 8px;
            font-weight: bold;
        }

        h1 {
            margin: 10px 0 5px;
            font-size: 21px;
            color: #111827;
        }

        h2 {
            font-size: 13px;
            color: {{ $primario }};
            margin: 20px 0 10px;
        }

        p {
            margin: 5px 0;
        }

        .metadatos {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0;
        }

        .metadatos td {
            padding: 10px;
            border: 1px solid {{ $borde }};
            background: {{ $fondo }};
            vertical-align: top;
        }

        .etiqueta {
            font-size: 8px;
            color: #4B5563;
        }

        .valor {
            font-size: 10px;
            font-weight: bold;
            color: #111827;
            margin-top: 4px;
        }

        .filtros {
            padding: 10px 12px;
            margin-bottom: 16px;
            border: 1px solid {{ $borde }};
            color: #374151;
        }

        .datos {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .datos th {
            padding: 9px 6px;
            background: {{ $pastel }};
            border: 1px solid {{ $borde }};
            text-align: left;
            color: #111827;
            font-weight: bold;
            font-size: 8px;
            word-wrap: break-word;
        }

        .datos td {
            padding: 8px 6px;
            border: 1px solid {{ $borde }};
            vertical-align: top;
            font-size: 8px;
            word-wrap: break-word;
        }

        .datos tbody tr:nth-child(even) {
            background: {{ $fondo }};
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .vacio {
            text-align: center;
            padding: 20px !important;
            color: #6B7280;
        }

        .totales {
            margin-top: 18px;
            width: 100%;
            border-collapse: collapse;
        }

        .totales td {
            padding: 10px 12px;
            background: {{ $pastel }};
            border: 1px solid {{ $borde }};
        }

        .total-valor {
            font-size: 13px;
            font-weight: bold;
            color: {{ $primario }};
            text-align: right;
        }

        .nota {
            margin-top: 18px;
            padding: 10px;
            border: 1px solid {{ $borde }};
            font-size: 8px;
            color: #4B5563;
        }

        .pie {
            position: fixed;
            bottom: -29px;
            left: 0;
            right: 0;
            border-top: 1px solid {{ $borde }};
            padding-top: 8px;
            color: #6B7280;
            font-size: 8px;
        }

        .marca-agua {
            position: fixed;
            right: 0;
            bottom: -12px;
            color: #9CA3AF;
            font-size: 8px;
            font-weight: bold;
        }

    </style>
</head>

<body>

    <div class="pie">
        FarmaControl · INACAP Sede Temuco · Simulación académica
    </div>

    <div class="marca-agua">
        USO ACADÉMICO INACAP
    </div>

    <table class="logos">
        <tr>

            <td style="width: 65px;">

                @if(is_file(public_path('images/logo-farmacontrol.png')))

                    <img
                        class="logo-farma"
                        src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/logo-farmacontrol.png'))) }}"
                    >

                @endif

            </td>

            <td>
                <div class="marca">FarmaControl</div>
                <div class="submarca">
                    Sistema de gestión farmacéutica
                </div>
            </td>

            <td style="text-align: right;">

                @if(is_file(public_path('images/logo-inacap.png')))

                    <img
                        class="logo-inacap"
                        src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/logo-inacap.png'))) }}"
                    >

                @endif

            </td>

        </tr>
    </table>

    <div class="encabezado">

        <span class="entorno">
            {{ $cesfam
                ? 'FARMACIA ASISTENCIAL · CESFAM'
                : 'FARMACIA PRIVADA' }}
        </span>

        <h1>{{ $r['titulo'] }}</h1>

        <p>
            Reporte de gestión farmacéutica del entorno seleccionado.
        </p>

    </div>

    <table class="metadatos">
        <tr>

            <td>
                <div class="etiqueta">Periodo consultado</div>
                <div class="valor">{{ $r['periodo'] }}</div>
            </td>

            <td>
                <div class="etiqueta">Fecha de generación</div>
                <div class="valor">
                    {{ \Carbon\Carbon::parse($r['generado'])->format('d/m/Y H:i:s') }}
                    (Chile)
                </div>
            </td>

            <td>
                <div class="etiqueta">Registros encontrados</div>
                <div class="valor">{{ $r['registros'] }}</div>
            </td>

        </tr>
    </table>

    <div class="filtros">
        <strong>Filtros aplicados:</strong>
        {{ $r['descripcionFiltros'] }}
    </div>

    <h2>Resultados del reporte</h2>

    <table class="datos">

        <thead>
            <tr>
                @foreach($r['columnas'] as $c)
                    <th>{{ $c }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>

            @forelse($r['filas'] as $fila)

                <tr>

                    @foreach($fila as $i => $v)

                        <td>
                            {{ $mostrar($v, $r['columnas'][$i]) }}
                        </td>

                    @endforeach

                </tr>

            @empty

                <tr>
                    <td
                        colspan="{{ count($r['columnas']) }}"
                        class="vacio"
                    >
                        No se encontraron registros para los filtros aplicados.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    @if(!empty($r['totales']))

        <h2>Resumen de resultados</h2>

        <table class="totales">

            @foreach($r['totales'] as $k => $v)

                <tr>
                    <td>{{ $k }}</td>
                    <td class="total-valor">
                        {{ $mostrar($v, $k) }}
                    </td>
                </tr>

            @endforeach

        </table>

    @endif

    <div class="nota">

        <strong>Uso exclusivamente académico.</strong>

        Este documento ha sido generado mediante FarmaControl,
        plataforma de simulación académica de INACAP Sede Temuco.
        No constituye un documento oficial ni posee validez legal.

    </div>

</body>
</html>
