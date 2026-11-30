<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <title>Receta simulada - FarmaControl</title>

    <style>
        @page {
            margin: 35px 40px 65px 40px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #334155;
            line-height: 1.5;
        }

        /* ENCABEZADO */

        .encabezado {
            width: 100%;
            border-bottom: 3px solid #1e40af;
            padding-bottom: 15px;
            margin-bottom: 18px;
        }

        .marca {
            font-size: 25px;
            font-weight: bold;
            color: #1e40af;
        }

        .subtitulo {
            font-size: 10px;
            color: #64748b;
        }

        .logo {
            width: 105px;
            height: auto;
        }

        .titulo-documento {
            text-align: center;
            font-size: 19px;
            font-weight: bold;
            color: #1e293b;
            margin-top: 18px;
            margin-bottom: 5px;
        }

        .codigo-receta {
            text-align: center;
            color: #64748b;
            font-size: 12px;
            margin-bottom: 12px;
        }

        .clasificacion-documento {
            text-align: center;
            margin-bottom: 20px;
        }

        /* SECCIONES */

        .seccion {
            margin-top: 17px;
            margin-bottom: 12px;
        }

        .titulo-seccion {
            background-color: #eff6ff;
            color: #1e40af;
            font-size: 12px;
            font-weight: bold;
            padding: 9px 12px;
            border-left: 4px solid #1e40af;
            margin-bottom: 10px;
            page-break-after: avoid;
        }

        .datos {
            width: 100%;
            border-collapse: collapse;
        }

        .datos td {
            width: 50%;
            padding: 7px 10px;
            vertical-align: top;
            overflow-wrap: break-word;
        }

        .datos tr {
            page-break-inside: avoid;
        }

        .etiqueta {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .valor {
            font-size: 11px;
            font-weight: bold;
            color: #1e293b;
        }

        /* ALERTAS */

        .alerta {
            padding: 12px;
            margin-top: 10px;
            margin-bottom: 12px;
            border-radius: 5px;
            page-break-inside: avoid;
        }

        .alerta-roja {
            background-color: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b;
        }

        .alerta-verde {
            background-color: #f0fdf4;
            border: 1px solid #86efac;
            color: #166534;
        }

        .alerta-amarilla {
            background-color: #fffbeb;
            border: 1px solid #fcd34d;
            color: #92400e;
        }

        .alerta-titulo {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .alerta p {
            margin: 5px 0;
        }

        .nota-informativa {
            font-size: 9px;
            color: #64748b;
            line-height: 1.6;
            margin-top: 8px;
        }

        /* CONTROL DE RECETAS */

        .panel-control {
            background-color: #f8fafc;
            border: 1px solid #dbeafe;
            border-radius: 5px;
            padding: 10px;
        }

        .panel-control .datos td {
            padding: 9px 10px;
        }

        .aviso-control {
            margin-top: 12px;
            padding: 11px;
            background-color: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            border-radius: 5px;
            font-size: 10px;
            page-break-inside: avoid;
        }

        .aviso-control strong {
            font-size: 11px;
        }

        .aviso-historico {
            margin-top: 10px;
            padding: 10px;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #475569;
            font-size: 10px;
            border-radius: 5px;
        }

        /* TABLA DE MEDICAMENTOS */

        .tabla-medicamentos {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            table-layout: fixed;
        }

        .tabla-medicamentos thead {
            display: table-header-group;
        }

        .tabla-medicamentos th {
            background-color: #1e40af;
            color: #ffffff;
            padding: 10px 7px;
            font-size: 10px;
            text-align: left;
        }

        .tabla-medicamentos td {
            padding: 10px 7px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            overflow-wrap: break-word;
            font-size: 10px;
        }

        .tabla-medicamentos tr {
            page-break-inside: avoid;
        }

        .fila-alternativa {
            background-color: #f8fafc;
        }

        .detalle-medicamento {
            font-size: 9px;
            color: #64748b;
            margin-top: 4px;
        }

        .medicamento-controlado {
            display: inline-block;
            margin-top: 5px;
            padding: 3px 6px;
            background-color: #fff7ed;
            color: #9a3412;
            font-size: 8px;
            font-weight: bold;
            border-radius: 3px;
        }

        .tipo-control {
            color: #9a3412;
            font-size: 9px;
            margin-top: 4px;
        }

        .condicion-receta {
            color: #1e40af;
            font-size: 9px;
            margin-top: 4px;
        }

        /* OBSERVACIONES */

        .observaciones {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px;
            min-height: 30px;
            overflow-wrap: break-word;
        }

        /* ESTADOS */

        .estado {
            display: inline-block;
            padding: 4px 10px;
            font-size: 10px;
            font-weight: bold;
            border-radius: 4px;
        }

        .estado-vigente {
            background-color: #dcfce7;
            color: #166534;
        }

        .estado-vencida {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .estado-utilizada {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .estado-anulada {
            background-color: #e2e8f0;
            color: #475569;
        }

        .estado-no-vigente {
            background-color: #fef3c7;
            color: #92400e;
        }

        .estado-simple {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .estado-controlado {
            background-color: #ffedd5;
            color: #9a3412;
        }

        .estado-retenida {
            background-color: #dcfce7;
            color: #166534;
        }

        .estado-pendiente {
            background-color: #fef3c7;
            color: #92400e;
        }

        .estado-historico {
            background-color: #e2e8f0;
            color: #475569;
        }

        /* MARCA DE AGUA */

        .marca-agua {
            position: fixed;
            top: 43%;
            left: 0;
            width: 100%;
            text-align: center;
            font-size: 38px;
            font-weight: bold;
            color: #cbd5e1;
            opacity: 0.22;
            transform: rotate(-35deg);
            z-index: -1000;
        }

        /* AVISO ACADÉMICO */

        .aviso-academico {
            margin-top: 25px;
            padding: 12px;
            border: 1px dashed #94a3b8;
            background-color: #f8fafc;
            text-align: center;
            font-size: 9px;
            color: #475569;
            page-break-inside: avoid;
        }

        /* PIE DE PÁGINA */

        .pie-pagina {
            position: fixed;
            bottom: -45px;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            text-align: center;
            font-size: 8px;
            color: #64748b;
        }

        .centrado {
            text-align: center;
        }
    </style>
</head>

<body>

    @php

        $tipoRecetaDocumento = match ($receta->tipo_receta) {
            'simple' => 'Receta simple',
            'retenida' => 'Receta retenida',
            'cheque' => 'Receta cheque',
            default => 'Sin clasificación registrada',
        };

        $formatoRecetaDocumento = match ($receta->formato_receta) {
            'fisica' => 'Receta física',
            'digital' => 'Receta digital',
            default => 'Sin formato registrado',
        };

        $requiereRetencion = in_array(
            $receta->tipo_receta,
            ['retenida', 'cheque'],
            true
        );

        $esHistorica = empty($receta->tipo_receta);

        $estaRetenida = !empty($receta->fecha_retencion);

        $estadoRetencionDocumento = match (true) {
            $estaRetenida => 'Retenida',
            $requiereRetencion => 'Pendiente de retención',
            $esHistorica => 'Sin registro histórico',
            default => 'No requiere retención',
        };

        $claseRetencion = match (true) {
            $estaRetenida => 'estado-retenida',
            $requiereRetencion => 'estado-pendiente',
            default => 'estado-historico',
        };

        $contieneControlados = $receta->detalles->contains(
            fn ($detalle) => (bool) $detalle->medicamento?->es_controlado
        );

    @endphp

    {{-- MARCA DE AGUA --}}

    <div class="marca-agua">
        SIMULACIÓN ACADÉMICA
        <br>
        INACAP
    </div>

    {{-- PIE DE PÁGINA --}}

    <div class="pie-pagina">

        <strong>
            FarmaControl | Uso académico INACAP
        </strong>

        <br>

        Sistema de simulación · Sin validez legal ni clínica

        <br>

        Documento generado:
        {{ $fechaGeneracion->format('d/m/Y H:i') }}

    </div>

    {{-- ENCABEZADO INSTITUCIONAL --}}

    <table class="encabezado">
        <tr>
            <td style="width: 75%;">

                <div class="marca">
                    FarmaControl
                </div>

                <div class="subtitulo">
                    Sistema Web Integrado de Gestión Farmacéutica
                </div>

                <div class="subtitulo">
                    Proyecto Integrado · INACAP
                </div>

            </td>

            <td style="width: 25%; text-align: right;">

                @if ($logoInacap)

                    <img
                        src="{{ $logoInacap }}"
                        class="logo"
                        alt="Logo INACAP"
                    >

                @else

                    <strong>INACAP</strong>

                @endif

            </td>
        </tr>
    </table>

    {{-- TÍTULO --}}

    <div class="titulo-documento">
        RECETA MÉDICA SIMULADA
    </div>

    <div class="codigo-receta">
        Código: {{ $receta->codigo_receta }}
    </div>

    <div class="clasificacion-documento">

        <span class="estado {{
            $requiereRetencion
                ? 'estado-controlado'
                : ($esHistorica
                    ? 'estado-historico'
                    : 'estado-simple')
        }}">

            {{ mb_strtoupper($tipoRecetaDocumento) }}

        </span>

    </div>

    {{-- 01. DATOS DEL PACIENTE --}}

    <div class="seccion">

        <div class="titulo-seccion">
            01. Datos del paciente
        </div>

        <table class="datos">

            <tr>
                <td>

                    <div class="etiqueta">
                        Nombre completo
                    </div>

                    <div class="valor">
                        {{ $paciente?->nombres ?? '' }}
                        {{ $paciente?->apellidos ?? '' }}
                    </div>

                </td>

                <td>

                    <div class="etiqueta">RUT</div>

                    <div class="valor">
                        {{ $paciente?->rut ?? 'No registrado' }}
                    </div>

                </td>
            </tr>

            <tr>
                <td>

                    <div class="etiqueta">
                        Código del paciente
                    </div>

                    <div class="valor">
                        {{ $paciente?->codigo_paciente
                            ?? 'No registrado' }}
                    </div>

                </td>

                <td>

                    <div class="etiqueta">
                        Fecha de nacimiento
                    </div>

                    <div class="valor">

                        @if ($paciente?->fecha_nacimiento)

                            {{ \Carbon\Carbon::parse(
                                $paciente->fecha_nacimiento
                            )->format('d/m/Y') }}

                        @else

                            No registrada

                        @endif

                    </div>

                </td>
            </tr>

        </table>

    </div>

    {{-- 02. ANTECEDENTES DE ALERGIAS --}}

    <div class="seccion">

        <div class="titulo-seccion">
            02. Antecedentes actuales de alergias
        </div>

        @if ($estadoAlergias === 'con_alergias')

            <div class="alerta alerta-roja">

                <div class="alerta-titulo">
                    ALERTA: PACIENTE CON ALERGIAS CONOCIDAS
                </div>

                <strong>
                    Antecedentes registrados:
                </strong>

                <p>
                    {{ $alergias ?? 'Descripción no registrada.' }}
                </p>

                Verificar los antecedentes con el profesional
                responsable antes de simular la dispensación.

            </div>

        @elseif ($estadoAlergias === 'sin_alergias')

            <div class="alerta alerta-verde">

                <div class="alerta-titulo">
                    SIN ALERGIAS CONOCIDAS REGISTRADAS
                </div>

                No se registran alergias conocidas en la ficha
                actual del paciente. Esto no garantiza la
                ausencia de alergias.

            </div>

        @else

            <div class="alerta alerta-amarilla">

                <div class="alerta-titulo">
                    PRECAUCIÓN: ESTADO DE ALERGIAS DESCONOCIDO
                </div>

                No existe información suficiente sobre los
                antecedentes de alergias del paciente.

                Se recomienda revisar y actualizar su ficha.

            </div>

        @endif

        <div class="nota-informativa">

            Información consultada al generar este documento.
            El sistema no realiza una evaluación automática
            de compatibilidad clínica.

        </div>

    </div>

    {{-- 03. INFORMACIÓN DE LA RECETA --}}

    <div class="seccion">

        <div class="titulo-seccion">
            03. Información de la receta
        </div>

        <table class="datos">

            <tr>
                <td>

                    <div class="etiqueta">
                        Profesional prescriptor simulado
                    </div>

                    <div class="valor">
                        {{ $receta->profesional_prescriptor }}
                    </div>

                </td>

                <td>

                    <div class="etiqueta">
                        RUT del profesional prescriptor
                    </div>

                    <div class="valor">
                        {{ $receta->rut_prescriptor
                            ?? 'No registrado' }}
                    </div>

                </td>
            </tr>

            <tr>
                <td>

                    <div class="etiqueta">
                        Fecha de emisión
                    </div>

                    <div class="valor">

                        {{ \Carbon\Carbon::parse(
                            $receta->fecha_emision
                        )->format('d/m/Y') }}

                    </div>

                </td>

                <td>

                    <div class="etiqueta">
                        Fecha de vencimiento
                    </div>

                    <div class="valor">

                        {{ \Carbon\Carbon::parse(
                            $receta->fecha_vencimiento
                        )->format('d/m/Y') }}

                    </div>

                </td>
            </tr>

            <tr>
                <td>

                    <div class="etiqueta">
                        Estado actual de vigencia
                    </div>

                    @if ($vigencia === 'vigente')

                        <span class="estado estado-vigente">
                            VIGENTE
                        </span>

                    @elseif ($vigencia === 'vencida')

                        <span class="estado estado-vencida">
                            VENCIDA
                        </span>

                    @elseif ($vigencia === 'utilizada')

                        <span class="estado estado-utilizada">
                            UTILIZADA
                        </span>

                    @elseif ($vigencia === 'anulada')

                        <span class="estado estado-anulada">
                            ANULADA
                        </span>

                    @else

                        <span class="estado estado-no-vigente">
                            NO VIGENTE
                        </span>

                    @endif

                </td>

                <td>

                    <div class="etiqueta">
                        Formato de la receta
                    </div>

                    <div class="valor">
                        {{ $formatoRecetaDocumento }}
                    </div>

                </td>
            </tr>

        </table>

    </div>

    {{-- 04. CONTROL Y RETENCIÓN --}}

    <div class="seccion">

        <div class="titulo-seccion">
            04. Clasificación y control de la receta
        </div>

        <div class="panel-control">

            <table class="datos">

                <tr>
                    <td>

                        <div class="etiqueta">
                            Tipo de receta
                        </div>

                        <div class="valor">
                            {{ $tipoRecetaDocumento }}
                        </div>

                    </td>

                    <td>

                        <div class="etiqueta">
                            Estado de retención
                        </div>

                        <span class="estado {{ $claseRetencion }}">

                            {{ $estadoRetencionDocumento }}

                        </span>

                    </td>
                </tr>

                <tr>
                    <td>

                        <div class="etiqueta">
                            Fecha y hora de retención
                        </div>

                        <div class="valor">

                            @if ($receta->fecha_retencion)

                                {{ \Carbon\Carbon::parse(
                                    $receta->fecha_retencion
                                )->format('d/m/Y H:i') }}

                            @elseif ($requiereRetencion)

                                Pendiente

                            @elseif ($esHistorica)

                                Sin registro histórico

                            @else

                                No aplica

                            @endif

                        </div>

                    </td>

                    <td>

                        <div class="etiqueta">
                            Responsable de la retención
                        </div>

                        <div class="valor">

                            @if ($estaRetenida)

                                {{ $receta->responsableRetencion?->name
                                    ?? 'No registrado' }}

                            @elseif ($requiereRetencion)

                                Pendiente de asignación

                            @elseif ($esHistorica)

                                Sin registro histórico

                            @else

                                No aplica

                            @endif

                        </div>

                    </td>
                </tr>

                <tr>
                    <td>

                        <div class="etiqueta">
                            Medicamentos controlados
                        </div>

                        @if ($contieneControlados)

                            <span class="estado estado-controlado">
                                CONTIENE CONTROLADOS
                            </span>

                        @else

                            <span class="estado estado-historico">
                                SIN CONTROLADOS IDENTIFICADOS
                            </span>

                        @endif

                    </td>

                    <td>

                        <div class="etiqueta">
                            Formato registrado
                        </div>

                        <div class="valor">
                            {{ $formatoRecetaDocumento }}
                        </div>

                    </td>
                </tr>

            </table>

        </div>

        @if ($requiereRetencion && !$estaRetenida)

            <div class="aviso-control">

                <strong>
                    PRESCRIPCIÓN PENDIENTE DE RETENCIÓN
                </strong>

                <br>

                La receta se encuentra registrada en FarmaControl,
                pero todavía no existe una retención efectiva
                asociada a su entrega.

                El registro de la prescripción no constituye
                una autorización de dispensación.

            </div>

        @elseif ($estaRetenida)

            <div class="alerta alerta-verde">

                <strong>
                    RETENCIÓN REGISTRADA
                </strong>

                <br>

                El sistema contiene un registro de fecha y hora
                de retención de esta receta simulada.

            </div>

        @elseif ($esHistorica)

            <div class="aviso-historico">

                Esta receta fue registrada sin información
                de clasificación y retención.

                Los datos históricos se conservan sin asignar
                una clasificación que no haya sido registrada.

            </div>

        @endif

        @if ($contieneControlados)

            <div class="aviso-control">

                <strong>
                    MEDICAMENTOS SUJETOS A CONTROL ESPECIAL
                </strong>

                <br>

                La entrega simulada deberá considerar la
                compatibilidad de la receta, su vigencia,
                la autorización correspondiente y el registro
                de trazabilidad.

            </div>

        @endif

    </div>

    {{-- 05. MEDICAMENTOS PRESCRITOS --}}

    <div class="seccion">

        <div class="titulo-seccion">
            05. Medicamentos prescritos
        </div>

        <table class="tabla-medicamentos">

            <thead>
                <tr>

                    <th style="width: 6%;">
                        N.º
                    </th>

                    <th style="width: 32%;">
                        Medicamento
                    </th>

                    <th style="width: 17%;">
                        Concentración
                    </th>

                    <th style="width: 12%;">
                        Cantidad
                    </th>

                    <th style="width: 33%;">
                        Indicaciones
                    </th>

                </tr>
            </thead>

            <tbody>

                @forelse ($receta->detalles as $detalle)

                    @php

                        $medicamento = $detalle->medicamento;

                        $clasificacionMedicamento = match (
                            $medicamento?->tipo_control
                        ) {
                            'estupefaciente' => 'Estupefaciente',
                            'psicotropico' => 'Psicotrópico',
                            default => 'Sin clasificación registrada',
                        };

                        $tipoRecetaMedicamento = match (
                            $medicamento?->tipo_receta
                        ) {
                            'simple' => 'Receta simple',
                            'retenida' => 'Receta retenida',
                            'cheque' => 'Receta cheque',
                            default => 'Sin tipo registrado',
                        };

                    @endphp

                    <tr class="{{ $loop->even
                        ? 'fila-alternativa'
                        : '' }}">

                        <td>
                            {{ $loop->iteration }}
                        </td>

                        <td>

                            <strong>
                                {{ $medicamento?->nombre
                                    ?? 'No disponible' }}
                            </strong>

                            <div class="detalle-medicamento">

                                {{ $medicamento?->forma_farmaceutica
                                    ?? '' }}

                            </div>

                            @if ($medicamento?->es_controlado)

                                <span class="medicamento-controlado">
                                    CONTROLADO
                                </span>

                                <div class="tipo-control">

                                    {{ $clasificacionMedicamento }}

                                </div>

                            @endif

                            @if ($medicamento?->requiere_receta)

                                <div class="condicion-receta">

                                    Requiere:
                                    {{ $tipoRecetaMedicamento }}

                                </div>

                            @endif

                        </td>

                        <td>

                            {{ $medicamento?->concentracion
                                ?? 'No registrada' }}

                        </td>

                        <td class="centrado">

                            {{ $detalle->cantidad_prescrita }}

                        </td>

                        <td>

                            {{ $detalle->indicaciones
                                ?? 'Sin indicaciones registradas' }}

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="centrado">

                            No existen medicamentos registrados.

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

        <div class="nota-informativa">

            La clasificación farmacológica mostrada corresponde
            a la información actual del catálogo de medicamentos
            al momento de generar este documento.

        </div>

    </div>

    {{-- 06. OBSERVACIONES --}}

    <div class="seccion">

        <div class="titulo-seccion">
            06. Observaciones
        </div>

        <div class="observaciones">

            {{ $receta->observaciones
                ?? 'Sin observaciones adicionales.' }}

        </div>

    </div>

    {{-- AVISO OBLIGATORIO DE USO ACADÉMICO --}}

    <div class="aviso-academico">

        <strong>
            DOCUMENTO EXCLUSIVAMENTE DE USO ACADÉMICO
        </strong>

        <br><br>

        Este documento ha sido generado mediante FarmaControl,
        sistema desarrollado para fines educativos en INACAP.

        <br>

        Corresponde a una simulación académica y no constituye
        una receta médica real.

        <br>

        No autoriza la adquisición, venta, dispensación
        ni administración real de medicamentos.

        <br><br>

        <strong>
            SIN VALIDEZ LEGAL, CLÍNICA NI COMERCIAL.
        </strong>

    </div>

</body>
</html>