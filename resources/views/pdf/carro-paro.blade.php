<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $codigo }} - FarmaControl</title>

    <style>
        @page {
            margin: 35px 35px 75px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111827;
            line-height: 1.5;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .encabezado {
            border-bottom: 3px solid #8570B5;
            margin-bottom: 20px;
        }

        .encabezado td {
            padding: 10px 0;
        }

        .marca {
            font-size: 24px;
            font-weight: bold;
            color: #111827;
        }

        .submarca {
            font-size: 10px;
            color: #374151;
        }

        .institucion {
            text-align: right;
            color: #E30613;
            font-size: 21px;
            font-weight: bold;
        }

        .titulo {
            text-align: center;
            margin: 20px 0;
        }

        h1 {
            font-size: 19px;
            color: #111827;
            margin: 0 0 5px;
        }

        .folio {
            color: #111827;
            font-weight: bold;
            font-size: 13px;
        }

        .aviso {
            background: #F8F6FC;
            border: 1px solid #C9B9E8;
            padding: 9px;
            text-align: center;
            font-size: 9px;
            font-weight: bold;
            margin-bottom: 18px;
        }

        .seccion {
            margin-bottom: 18px;
        }

        h2 {
            background: #EDE5F7;
            border-left: 4px solid #8570B5;
            color: #111827;
            padding: 8px 10px;
            font-size: 11px;
            margin: 0 0 8px;
            text-transform: uppercase;
        }

        .datos td {
            width: 50%;
            padding: 8px;
            border: 1px solid #E5E7EB;
            vertical-align: top;
        }

        .etiqueta {
            font-size: 9px;
            color: #374151;
            margin-bottom: 3px;
        }

        .valor {
            font-weight: bold;
            font-size: 11px;
        }

        .registros th {
            background: #594475;
            color: #FFFFFF;
            padding: 8px 5px;
            font-size: 9px;
            text-align: left;
        }

        .registros td {
            border: 1px solid #E5E7EB;
            padding: 8px 5px;
            vertical-align: top;
        }

        .registros tr:nth-child(even) td {
            background: #F8F6FC;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .centrado {
            text-align: center;
        }

        .verde {
            color: #166534;
            font-weight: bold;
        }

        .rojo {
            color: #B91C1C;
            font-weight: bold;
        }

        .ambar {
            color: #92400E;
            font-weight: bold;
        }

        .observaciones {
            background: #F8FAFC;
            border: 1px solid #E5E7EB;
            padding: 10px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        .nota {
            font-size: 9px;
            color: #374151;
        }

        .marca-agua {
            position: fixed;
            top: 40%;
            left: 0;
            width: 100%;
            text-align: center;
            font-size: 38px;
            font-weight: bold;
            color: #594475;
            opacity: 0.06;
            transform: rotate(-30deg);
            z-index: -1;
        }

        .pie {
            position: fixed;
            bottom: -50px;
            left: 0;
            right: 0;
            text-align: center;
            border-top: 1px solid #C9B9E8;
            padding-top: 8px;
            color: #374151;
            font-size: 8px;
        }
        .encabezado td { vertical-align: middle; }
        .etiqueta { font-weight: 600; }
        .valor, .registros td, .observaciones { color: #111827; }
        .valor.verde, .registros td.verde { color: #166534; }
        .valor.rojo, .registros td.rojo { color: #991B1B; }
        .valor.ambar, .registros td.ambar { color: #78350F; }
        .registros th { background: #EDE5F7; color: #111827; border: 1px solid #C9B9E8; }
        .nota { font-size: 9px; color: #374151; }

        /* FORMATO A4 COMPACTO */

        @page {
            margin: 22px 28px 45px;
        }

        body {
            margin: 0;
            font-size: 10px;
            line-height: 1.2;
            color: #111827;
        }

        .encabezado {
            margin: 0 0 8px;
            border-bottom: 2px solid #8570B5;
        }

        .encabezado td {
            padding: 2px 0;
        }

        .identidad-farma {
            margin-bottom: 2px;
        }

        .marca {
            font-size: 19px;
        }

        .submarca {
            font-size: 9px;
            line-height: 1.2;
        }

        .titulo {
            margin: 8px 0;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 3px;
        }

        .folio {
            font-size: 10px;
        }

        .aviso {
            padding: 5px;
            margin-bottom: 8px;
            font-size: 8px;
        }

        .seccion {
            margin: 0 0 7px;
        }

        h2 {
            font-size: 10px;
            padding: 5px 8px;
            margin: 0 0 4px;
            page-break-after: avoid;
        }

        .datos td {
            padding: 4px 7px;
            vertical-align: middle;
        }

        .etiqueta {
            font-size: 8px;
            margin: 0 0 2px;
            line-height: 1.15;
        }

        .valor {
            font-size: 10px;
            line-height: 1.2;
        }

        .registros th {
            font-size: 8px;
            padding: 5px 4px;
        }

        .registros td {
            font-size: 9px;
            padding: 5px 4px;
            line-height: 1.2;
        }

        .checklist-pdf td {
            padding: 4px 7px;
        }

        .observaciones {
            padding: 5px 7px;
            font-size: 9px;
            line-height: 1.25;
        }

        p {
            margin: 4px 0;
        }

        .nota {
            font-size: 8px;
            line-height: 1.2;
            margin: 4px 0;
        }

        .pie {
            bottom: -32px;
            padding-top: 4px;
            font-size: 7px;
            line-height: 1.2;
        }


        /* Diseño institucional definitivo */

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #111827;
            line-height: 1.35;
        }

        .encabezado {
            margin-bottom: 14px;
            border-bottom: 2px solid #8570B5;
        }

        .encabezado td {
            padding: 5px 0;
            vertical-align: middle;
        }

        .identidad-farma {
            width: auto;
            margin-bottom: 5px;
        }

        .identidad-farma td {
            border: 0;
            padding: 0;
        }

        .identidad-farma .logo-farma {
            width: 50px;
            padding-right: 8px;
        }

        .marca {
            font-size: 20px;
            font-weight: bold;
            color: #111827;
        }

        .submarca {
            font-size: 9px;
            color: #374151;
            line-height: 1.4;
        }

        .institucion {
            width: 32%;
            text-align: right;
        }

        .titulo {
            margin: 12px 0;
        }

        h1 {
            font-size: 17px;
            font-weight: bold;
            color: #111827;
        }

        .folio {
            font-size: 11px;
            color: #374151;
        }

        .aviso {
            padding: 7px;
            margin-bottom: 12px;
            font-size: 8px;
        }

        .seccion {
            margin-bottom: 12px;
        }

        h2 {
            padding: 7px 9px;
            font-size: 10px;
            margin-bottom: 5px;
            page-break-after: avoid;
            color: #111827;
            background: #EDE5F7;
        }

        .datos td {
            padding: 6px 8px;
        }

        .etiqueta {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            font-weight: normal;
            color: #374151;
        }

        .valor {
            font-size: 10px;
            font-weight: bold;
        }

        .registros th {
            background: #EDE5F7;
            color: #594475;
            font-size: 8px;
            padding: 7px 4px;
        }

        .registros td {
            font-size: 9px;
            padding: 7px 4px;
            vertical-align: middle;
        }

        .observaciones {
            padding: 7px;
            font-size: 10px;
        }

        .nota {
            font-size: 8px;
            line-height: 1.4;
            color: #374151;
        }

        .checklist-pdf td {
            padding: 7px 9px;
        }

    </style>
</head>

<body>

@php
    $imagen = function ($archivo, $mime) {
        $ruta = public_path('images/' . $archivo);
        $contenido = is_file($ruta) && is_readable($ruta)
            ? file_get_contents($ruta) : false;
        return $contenido !== false
            ? 'data:' . $mime . ';base64,' . base64_encode($contenido)
            : null;
    };
    $logoInacap = $imagen('logo-inacap.png', 'image/png');
    $logoFarma = $imagen('logo-farmacontrol.png', 'image/png');

    $titulos = [
        'ficha' => 'FICHA DE CONTROL DEL CARRO DE PARO',
        'revision' => 'ACTA DE REVISIÓN INTEGRAL',
        'reposicion' => 'REGISTRO DE REPOSICIÓN',
        'utilizacion' => 'REGISTRO DE UTILIZACIÓN',
    ];

    $estados = [
        'operativo' => 'Operativo',
        'revision' => 'En revisión',
        'inactivo' => 'Inactivo',
        'normal' => 'Normal',
        'critico' => 'Crítico',
        'agotado' => 'Agotado',
        'reposicion' => 'Requiere reposición',
        'conforme' => 'Conforme',
        'con_observaciones' => 'Con observaciones',
        'no_conforme' => 'No conforme',
    ];

    $fecha = fn ($valor) => $valor
        ? \Carbon\Carbon::parse($valor)->format('d/m/Y H:i')
        : 'Sin registro';

    $claseEstado = fn ($estado) => match ($estado) {
        'operativo', 'normal', 'conforme' => 'verde',
        'revision', 'reposicion', 'con_observaciones' => 'ambar',
        'critico', 'agotado', 'inactivo', 'no_conforme' => 'rojo',
        default => '',
    };
@endphp

<div class="marca-agua">
    DOCUMENTO SIMULADO<br>
    USO ACADÉMICO
</div>

<div class="pie">
    <strong>FarmaControl | Proyecto Integrado INACAP</strong>
    <br>
    Uso exclusivamente académico. Sin validez legal ni clínica.
    <br>
    Emitido el {{ $fecha($emitidoEn) }}
</div>

<table class="encabezado">
    <tr>
        <td>
            <table class="identidad-farma">
                <tr>
                    @if ($logoFarma)
                        <td class="logo-farma">
                            <img src="{{ $logoFarma }}" width="42" height="42" alt="FarmaControl">
                        </td>
                    @endif
                    <td>
                        <div class="marca">FarmaControl</div>
                    </td>
                </tr>
            </table>

            <div class="submarca">
                Sistema integrado de gestión farmacéutica
            </div>

            <div class="submarca">
                Farmacia Asistencial - CESFAM
            </div>
        </td>

        <td class="institucion">
            @if ($logoInacap)
                <img src="{{ $logoInacap }}" style="width: 125px; height: auto;" alt="INACAP">
            @else
                INACAP
            @endif
        </td>
    </tr>
</table>

<div class="titulo">
    <h1>{{ $titulos[$tipo] }}</h1>

    <div class="folio">
        Folio: {{ $codigo }}
    </div>
</div>

<div class="aviso">
    DOCUMENTO DE SIMULACIÓN ACADÉMICA
    - SIN VALIDEZ LEGAL NI CLÍNICA
</div>

<div class="seccion">

    <h2>01. Identificación del carro de paro</h2>

    <table class="datos">
        <tr>
            <td>
                <div class="etiqueta">Código interno</div>
                <div class="valor">
                    {{ $carro->codigo_interno }}
                </div>
            </td>

            <td>
                <div class="etiqueta">Nombre del carro</div>
                <div class="valor">
                    {{ $carro->ubicacion?->nombre }}
                </div>
            </td>
        </tr>

        <tr>
            <td>
                <div class="etiqueta">Servicio asistencial actual</div>
                <div class="valor">
                    {{ $carro->servicio }}
                </div>
            </td>

            <td>
                <div class="etiqueta">Estado actual</div>

                <div class="valor {{ $claseEstado($carro->estado) }}">
                    {{ $estados[$carro->estado] ?? $carro->estado }}
                </div>
            </td>
        </tr>

        <tr>
            <td>
                <div class="etiqueta">Fecha de registro del carro</div>
                <div class="valor">
                    {{ $fecha($carro->created_at) }}
                </div>
            </td>

            <td>
                <div class="etiqueta">Entorno</div>
                <div class="valor">
                    Farmacia Asistencial - CESFAM
                </div>
            </td>
        </tr>
    </table>

</div>

@if ($tipo === 'ficha')

    <div class="seccion">

        <h2>02. Responsable del registro</h2>

        <table class="datos">
            <tr>
                <td>
                    <div class="etiqueta">Nombre</div>
                    <div class="valor">
                        {{ $carro->usuario?->name ?? 'Sin registro' }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">RUT</div>
                    <div class="valor">
                        {{ $carro->usuario?->rut ?? 'Sin registro' }}
                    </div>
                </td>
            </tr>

            <tr>
                <td colspan="2">
                    <div class="etiqueta">Cargo actual</div>
                    <div class="valor">
                        {{ $carro->usuario?->rol?->nombre ?? 'Sin registro' }}
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <div class="seccion">

        <h2>03. Inventario actual de medicamentos</h2>

        <table class="registros">
            <thead>
                <tr>
                    <th>Medicamento</th>
                    <th>Mín.</th>
                    <th>Obj.</th>
                    <th>Total</th>
                    <th>Útil</th>
                    <th>Venc.</th>
                    <th>Por vencer</th>
                    <th>Faltante</th>
                    <th>Estado</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($alertas as $item)

                    @php
                        $estado = data_get($item, 'estado');

                        $medicamento = data_get(
                            $item,
                            'medicamento'
                        );

                        $nombre = is_string($medicamento)
                            ? $medicamento
                            : data_get($medicamento, 'nombre', 'Sin registro');
                    @endphp

                    <tr>
                        <td>{{ $nombre }}</td>
                        <td>{{ data_get($item, 'cantidad_minima') }}</td>
                        <td>{{ data_get($item, 'cantidad_objetivo') }}</td>
                        <td>{{ data_get($item, 'stock_total') }}</td>
                        <td>{{ data_get($item, 'stock_util') }}</td>

                        <td class="{{ data_get($item, 'stock_vencido', 0) > 0 ? 'rojo' : '' }}">
                            {{ data_get($item, 'stock_vencido', 0) }}
                        </td>

                        <td class="centrado {{ data_get($item, 'stock_proximo_vencer', 0) > 0 ? 'ambar' : '' }}">
                            {{ data_get($item, 'stock_proximo_vencer', 0) }}
                        </td>

                        <td class="centrado {{ data_get($item, 'cantidad_reponer', 0) > 0 ? 'ambar' : '' }}">
                            {{ data_get($item, 'cantidad_reponer', 0) }}
                        </td>

                        <td class="{{ $claseEstado($estado) }}">
                            {{ $estados[$estado] ?? $estado }}
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="9" class="centrado">
                            No existen medicamentos configurados.
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>

        <p class="nota">
            Las existencias corresponden al inventario registrado
            en el sistema al momento de emitir esta ficha.
            No constituyen una certificación del conteo físico.
        </p>

    </div>

    <div class="seccion">

        <h2>04. Última revisión registrada</h2>

        <table class="datos">
            <tr>
                <td>
                    <div class="etiqueta">Fecha de revisión</div>
                    <div class="valor">
                        {{ $fecha($carro->ultimaRevision?->fecha_revision) }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">Responsable</div>
                    <div class="valor">
                        {{ $carro->ultimaRevision?->responsable_nombre ?? 'Sin registro' }}
                    </div>
                </td>
            </tr>

            <tr>
                <td>
                    <div class="etiqueta">Último sello registrado</div>
                    <div class="valor">
                        {{ $carro->ultimaRevision?->sello_nuevo ?? 'Sin registro' }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">Resultado</div>

                    @php
                        $resultado = $carro->ultimaRevision?->resultado;
                    @endphp

                    <div class="valor {{ $claseEstado($resultado) }}">
                        {{ $estados[$resultado] ?? 'Pendiente' }}
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <div class="seccion">
        <h2>05. Observaciones del carro</h2>

        <div class="observaciones">{{ $carro->observaciones ?: 'Sin observaciones.' }}</div>
    </div>

@elseif ($tipo === 'revision')

    <div class="seccion">

        <h2>02. Identificación de la revisión</h2>

        <table class="datos">
            <tr>
                <td>
                    <div class="etiqueta">Fecha y hora</div>
                    <div class="valor">
                        {{ $fecha($revision->fecha_revision) }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">Resultado</div>

                    <div class="valor {{ $claseEstado($revision->resultado) }}">
                        {{ $estados[$revision->resultado] ?? $revision->resultado }}
                    </div>
                </td>
            </tr>

            <tr>
                <td>
                    <div class="etiqueta">Sello anterior</div>
                    <div class="valor">
                        {{ $revision->sello_anterior ?? 'Sin registro' }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">Nuevo sello</div>
                    <div class="valor">
                        {{ $revision->sello_nuevo }}
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <div class="seccion">

        <h2>03. Lista de verificación</h2>

        @php
            $verificaciones = [
                'Integridad del sello' => $revision->sello_integro,
                'Limpieza' => $revision->limpieza_conforme,
                'Orden' => $revision->orden_conforme,
                'Integridad de envases' => $revision->envases_conformes,
                'Vencimientos según sistema' => $revision->vencimientos_conformes,
                'Concordancia de stock' => $revision->stock_conforme,
            ];
        @endphp

        <table class="datos checklist-pdf">
            @foreach (array_chunk($verificaciones, 2, true) as $grupo)
                <tr>
                    @foreach ($grupo as $nombre => $valor)
                        <td>
                            <div class="etiqueta">{{ $nombre }}</div>
                            <div class="valor {{ $valor ? 'verde' : 'rojo' }}">
                                {{ $valor ? 'Conforme' : 'No conforme' }}
                            </div>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>

    </div>

    <div class="seccion">

        <h2>04. Conteo físico registrado</h2>

        <table class="registros">
            <thead>
                <tr>
                    <th>Medicamento</th>
                    <th>Sistema</th>
                    <th>Físico</th>
                    <th>Útil</th>
                    <th>Venc.</th>
                    <th>Diferencia</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($revision->detalles as $detalle)

                    <tr>
                        <td>
                            {{ $detalle->medicamento?->nombre ?? 'Sin registro' }}
                        </td>

                        <td>{{ $detalle->stock_sistema }}</td>
                        <td>{{ $detalle->stock_fisico }}</td>
                        <td>{{ $detalle->stock_util }}</td>
                        <td>{{ $detalle->stock_vencido }}</td>

                        <td class="{{ $detalle->diferencia != 0 ? 'rojo' : 'verde' }}">
                            {{ $detalle->diferencia }}
                        </td>
                    </tr>

                    @if ($detalle->observaciones)

                        <tr>
                            <td colspan="6">
                                Observaciones:
                                {{ $detalle->observaciones }}
                            </td>
                        </tr>

                    @endif

                @empty

                    <tr>
                        <td colspan="6" class="centrado">
                            Sin detalles registrados.
                        </td>
                    </tr>

                @endforelse
            </tbody>
        </table>

        <p class="nota">
            Los valores corresponden al momento de registrar
            la revisión. Las diferencias no representan
            ajustes automáticos del inventario.
        </p>

    </div>

    <div class="seccion">

        <h2>05. Responsable de la revisión</h2>

        <table class="datos">
            <tr>
                <td>
                    <div class="etiqueta">Nombre</div>
                    <div class="valor">
                        {{ $revision->responsable_nombre }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">RUT</div>
                    <div class="valor">
                        {{ $revision->responsable_rut ?? 'Sin registro' }}
                    </div>
                </td>
            </tr>

            <tr>
                <td colspan="2">
                    <div class="etiqueta">Cargo registrado</div>
                    <div class="valor">
                        {{ $revision->responsable_rol }}
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <div class="seccion">
        <h2>06. Observaciones de la revisión</h2>

        <div class="observaciones">{{ $revision->observaciones ?: 'Sin observaciones.' }}</div>
    </div>

@elseif ($tipo === 'reposicion')

    <div class="seccion">

        <h2>02. Información de la reposición</h2>

        <table class="datos">
            <tr>
                <td>
                    <div class="etiqueta">Fecha de registro</div>
                    <div class="valor">
                        {{ $fecha($reposicion->created_at) }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">Cantidad trasladada</div>
                    <div class="valor">
                        {{ $reposicion->cantidad }} unidades
                    </div>
                </td>
            </tr>

            <tr>
                <td>
                    <div class="etiqueta">Ubicación de origen</div>
                    <div class="valor">
                        {{ $reposicion->origen?->nombre ?? 'Sin registro' }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">Ubicación de destino</div>
                    <div class="valor">
                        {{ $reposicion->destino?->nombre ?? 'Sin registro' }}
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <div class="seccion">

        <h2>03. Medicamento repuesto</h2>

        <table class="registros">
            <thead>
                <tr>
                    <th>Medicamento</th>
                    <th>ID de lote</th>
                    <th>Vencimiento</th>
                    <th>Cantidad</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>
                        {{ $reposicion->lote?->medicamento?->nombre ?? 'Sin registro' }}
                    </td>

                    <td>{{ $reposicion->lote_id }}</td>

                    <td>
                        {{ $reposicion->lote?->fecha_vencimiento
                            ? \Carbon\Carbon::parse($reposicion->lote->fecha_vencimiento)->format('d/m/Y')
                            : 'Sin registro' }}
                    </td>

                    <td>{{ $reposicion->cantidad }}</td>
                </tr>
            </tbody>
        </table>

    </div>

    <div class="seccion">

        <h2>04. Responsable de la reposición</h2>

        <table class="datos">
            <tr>
                <td>
                    <div class="etiqueta">Nombre</div>
                    <div class="valor">
                        {{ $reposicion->usuario?->name ?? 'Sin registro' }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">RUT</div>
                    <div class="valor">
                        {{ $reposicion->usuario?->rut ?? 'Sin registro' }}
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <div class="seccion">
        <h2>05. Motivo de la reposición</h2>

        <div class="observaciones">{{ $reposicion->motivo ?: 'Sin registro.' }}</div>
    </div>

@elseif ($tipo === 'utilizacion')

    <div class="seccion">

        <h2>02. Información de la utilización</h2>

        <table class="datos">
            <tr>
                <td>
                    <div class="etiqueta">Fecha de utilización</div>
                    <div class="valor">
                        {{ $fecha($uso->fecha_utilizacion) }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">Referencia del evento</div>
                    <div class="valor">
                        {{ $uso->referencia_evento ?? 'Sin registro' }}
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <div class="seccion">

        <h2>03. Medicamento utilizado</h2>

        <table class="registros">
            <thead>
                <tr>
                    <th>Medicamento</th>
                    <th>ID de lote</th>
                    <th>Cantidad utilizada</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>
                        {{ $uso->lote?->medicamento?->nombre ?? 'Sin registro' }}
                    </td>

                    <td>{{ $uso->lote_id }}</td>
                    <td>{{ $uso->cantidad }}</td>
                </tr>
            </tbody>
        </table>

    </div>

    <div class="seccion">

        <h2>04. Responsable de la utilización</h2>

        <table class="datos">
            <tr>
                <td>
                    <div class="etiqueta">Nombre</div>
                    <div class="valor">
                        {{ $uso->usuario?->name ?? 'Sin registro' }}
                    </div>
                </td>

                <td>
                    <div class="etiqueta">RUT</div>
                    <div class="valor">
                        {{ $uso->usuario?->rut ?? 'Sin registro' }}
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <div class="seccion">

        <h2>05. Motivo y observaciones</h2>

        <div class="observaciones">{{ $uso->motivo ?: 'Sin motivo registrado.' }}</div>

        <p>
            {{ $uso->observaciones ?: 'Sin observaciones.' }}
        </p>

    </div>

@endif

<div class="seccion">

    <h2>Identificación de la emisión</h2>

    <table class="datos">
        <tr>
            <td>
                <div class="etiqueta">Documento emitido por</div>
                <div class="valor">
                    {{ $emitidoPor?->name ?? 'Sin registro' }}
                </div>
            </td>

            <td>
                <div class="etiqueta">Fecha de emisión</div>
                <div class="valor">
                    {{ $fecha($emitidoEn) }}
                </div>
            </td>
        </tr>
    </table>

</div>

<p class="nota">
    Los datos de identificación relacionados se consultan
    al momento de emitir el documento. Los datos históricos
    de revisión corresponden al registro almacenado.
</p>

<p class="nota">
    Este documento pertenece a una Simulacion Academica de INACAP.
    No constituye una firma profesional ni una certificación
    clínica, comercial o legal.
</p>

</body>
</html>
