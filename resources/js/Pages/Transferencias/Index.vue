<script setup>
import { watch as watchNotificacion } from 'vue'
import { computed, ref, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import GraficoModulo from '@/Components/GraficoModulo.vue'
import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'
import FormularioSeccion from '@/Components/FormularioSeccion.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import PaginacionModulo from '@/Components/PaginacionModulo.vue'
import FiltrosModulo from '@/Components/FiltrosModulo.vue'
import AlertaModulo from '@/Components/AlertaModulo.vue'

const props = defineProps({
    entorno: String,
    ubicaciones: {
        type: Array,
        default: () => [],
    },
    lotes: {
        type: Array,
        default: () => [],
    },
    transferencias: {
        type: Array,
        default: () => [],
    },
})

const mensajeExito = ref('')

// FC-NOTIFICACION-LOCAL
watchNotificacion(mensajeExito, mensaje => {
    if (!mensaje) return

    window.dispatchEvent(new CustomEvent('fc:notificacion', {
        detail: {
            mensaje,
            tipo: 'success',
        },
    }))
})
const busqueda = ref('')
const mostrarFormulario = ref(false)
const filtroDestino = ref('')
const pagina = ref(1)
const registrosPorPagina = 10

const form = useForm({
    lote_id: '',
    ubicacion_origen_id: '',
    ubicacion_destino_id: '',
    cantidad: '',
    motivo: '',
})

const nombreEntorno = computed(() =>
    props.entorno === 'cesfam'
        ? 'Farmacia Asistencial — CESFAM'
        : 'Farmacia Privada'
)

const iconos = {
    transferencia: 'M3 7h18l-4-4M21 7l-4 4M21 17H3l4-4M3 17l4 4',
    caja: 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10',
    ubicacion: 'M3 21V8l9-5 9 5v13H3zM7 21V12h10v9M7 16h10',
    farmacia: 'M3 9h18M5 9v12h14V9M3 9l2-6h14l2 6M9 21v-7h6v7',
    medicamento: 'M8 3h8v4H8zM7 7h10l2 4v10H5V11zM12 12v6M9 15h6',
    documento: 'M5 3h10l4 4v14H5zM14 3v5h5M8 12h8M8 16h6',
    historial: 'M3 12a9 9 0 1 0 3-7M3 3v6h6M12 7v5l4 2',
    grafico: 'M3 3v18h18M6 15l5-5 4 4 6-8',
    circular: 'M12 3v9h9A9 9 0 1 0 12 21V3zM15 2v7h7a8 8 0 0 0-7-7z',
    seguridad: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM8 12l3 3 5-6',
    buscar: 'M10 17a7 7 0 1 0 0-14 7 7 0 0 0 0 14M15 15l6 6',
    agregar: 'M5 12h14M12 5v14',
    cerrar: 'M6 6l12 12M18 6L6 18',
    volver: 'M19 12H5M12 19l-7-7 7-7',
    izquierda: 'M15 18l-6-6 6-6',
    derecha: 'M9 18l6-6-6-6',
    check: 'M5 12l4 4L19 6',
}

function alternarFormulario() {
    if (form.processing) return

    mostrarFormulario.value = !mostrarFormulario.value

    if (!mostrarFormulario.value) {
        limpiarFormulario()
    }
}

const loteSeleccionado = computed(() =>
    props.lotes.find(
        lote => Number(lote.id) === Number(form.lote_id)
    )
)

function stockEnUbicacion(id) {
    const stock = loteSeleccionado.value?.stocks?.find(
        item => Number(item.ubicacion_id) === Number(id)
    )

    return Number(stock?.cantidad ?? 0)
}

const origenesDisponibles = computed(() =>
    props.ubicaciones.filter(
        ubicacion => stockEnUbicacion(ubicacion.id) > 0
    )
)

const destinosDisponibles = computed(() =>
    props.ubicaciones.filter(
        ubicacion =>
            Number(ubicacion.id) !==
            Number(form.ubicacion_origen_id)
    )
)

const stockDisponible = computed(() =>
    stockEnUbicacion(form.ubicacion_origen_id)
)

const stockDestino = computed(() =>
    stockEnUbicacion(form.ubicacion_destino_id)
)

const formularioValido = computed(() =>
    Boolean(
        form.lote_id &&
        form.ubicacion_origen_id &&
        form.ubicacion_destino_id &&
        Number(form.ubicacion_origen_id) !==
            Number(form.ubicacion_destino_id) &&
        Number.isInteger(Number(form.cantidad)) &&
        Number(form.cantidad) > 0 &&
        Number(form.cantidad) <= stockDisponible.value &&
        form.motivo.trim().length > 0
    )
)

watch(() => form.lote_id, () => {
    form.ubicacion_origen_id = ''
    form.ubicacion_destino_id = ''
    form.cantidad = ''
})

watch(() => form.ubicacion_origen_id, () => {
    form.ubicacion_destino_id = ''
    form.cantidad = ''
})

function textoContenido(medicamento) {
    if (
        !medicamento ||
        medicamento.cantidad_contenido == null ||
        medicamento.cantidad_contenido === '' ||
        !medicamento.unidad_contenido
    ) {
        return ''
    }

    const cantidad = new Intl.NumberFormat('es-CL', {
        maximumFractionDigits: 4,
    }).format(Number(medicamento.cantidad_contenido))

    const unidad =
        medicamento.unidad_contenido === 'capsulas'
            ? 'cápsulas'
            : medicamento.unidad_contenido

    return `${cantidad} ${unidad}`
}

function textoPresentacion(medicamento) {
    return [
        medicamento?.concentracion,
        medicamento?.presentacion,
        textoContenido(medicamento),
    ].filter(Boolean).join(' · ')
}

function formatearNumero(valor) {
    return Number(valor ?? 0).toLocaleString('es-CL')
}

function formatearFecha(valor) {
    if (!valor) return '—'

    return new Date(valor).toLocaleString('es-CL', {
        timeZone: 'America/Santiago',
        dateStyle: 'short',
        timeStyle: 'short',
    })
}

function registrarTransferencia() {
    if (!formularioValido.value || form.processing) return

    mensajeExito.value = ''

    form.post('/transferencias', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
            mostrarFormulario.value = false
            mensajeExito.value =
                'Transferencia registrada correctamente.'
        },
    })
}

function limpiarFormulario() {
    form.reset()
    form.clearErrors()
    mensajeExito.value = ''
}

// Indicadores

const unidadesTransferidas = computed(() =>
    props.transferencias.reduce(
        (total, item) => total + (Number(item.cantidad) || 0),
        0
    )
)

const fechaChile = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Santiago',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
})

function claveFecha(fecha) {
    const valor = new Date(fecha)

    if (!fecha || Number.isNaN(valor.getTime())) {
        return ''
    }

    const partes = Object.fromEntries(
        fechaChile.formatToParts(valor)
            .map(p => [p.type, p.value])
    )

    return `${partes.year}-${partes.month}-${partes.day}`
}

const transferenciasHoy = computed(() =>
    props.transferencias.filter(
        item =>
            claveFecha(item.created_at) ===
            claveFecha(new Date())
    ).length
)

const indicadores = computed(() => [
    {
        titulo: 'Transferencias registradas',
        valor: props.transferencias.length,
        descripcion: 'Traslados del historial disponible',
        icono: iconos.transferencia,
    },
    {
        titulo: 'Unidades transferidas',
        valor: unidadesTransferidas.value,
        descripcion: 'Total de unidades trasladadas',
        icono: iconos.caja,
    },
    {
        titulo: 'Ubicaciones disponibles',
        valor: props.ubicaciones.length,
        descripcion: 'Ubicaciones del entorno actual',
        icono: iconos.ubicacion,
    },
    {
        titulo: 'Transferencias de hoy',
        valor: transferenciasHoy.value,
        descripcion: 'Actividad registrada durante el día',
        icono: iconos.historial,
    },
])

// Búsqueda y paginación

const transferenciasFiltradas = computed(() => {
    const texto = busqueda.value.trim().toLowerCase()

    return props.transferencias.filter(item => {
        const contenido = [
            item.codigo_interno,
            item.lote?.codigo_interno,
            item.lote?.medicamento?.nombre,
            item.lote?.medicamento?.codigo,
            textoPresentacion(item.lote?.medicamento),
            item.lote?.numero_lote,
            item.origen?.codigo,
            item.destino?.codigo,
            item.origen?.nombre,
            item.destino?.nombre,
            item.usuario?.name,
            item.motivo,
        ].join(' ').toLowerCase()

        const coincideDestino =
            !filtroDestino.value ||
            item.destino?.nombre === filtroDestino.value

        return contenido.includes(texto) && coincideDestino
    })
})

const destinosHistorial = computed(() =>
    [...new Set(
        props.transferencias
            .map(item => item.destino?.nombre)
            .filter(Boolean)
    )].sort()
)

const totalPaginas = computed(() =>
    Math.max(
        1,
        Math.ceil(
            transferenciasFiltradas.value.length /
            registrosPorPagina
        )
    )
)

const transferenciasPaginadas = computed(() => {
    const inicio = (pagina.value - 1) * registrosPorPagina

    return transferenciasFiltradas.value.slice(
        inicio,
        inicio + registrosPorPagina
    )
})

watch([busqueda, filtroDestino], () => {
    pagina.value = 1
})

watch(totalPaginas, total => {
    if (pagina.value > total) {
        pagina.value = total
    }
})

function limpiarFiltros() {
    busqueda.value = ''
    filtroDestino.value = ''
    pagina.value = 1
}

// Actividad de los últimos siete días

const actividad = computed(() => {
    const hoy = claveFecha(new Date())
    const base = new Date(hoy + 'T12:00:00Z')

    const dias = Array.from({ length: 7 }, (_, i) => {
        const fecha = new Date(base)

        fecha.setUTCDate(fecha.getUTCDate() - (6 - i))

        return {
            clave: fecha.toISOString().slice(0, 10),
            etiqueta: fecha.toLocaleDateString('es-CL', {
                day: 'numeric',
                month: 'short',
                timeZone: 'UTC',
            }),
            cantidad: 0,
        }
    })

    const mapa = new Map(
        dias.map(dia => [dia.clave, dia])
    )

    props.transferencias.forEach(item => {
        const dia = mapa.get(claveFecha(item.created_at))

        if (dia) {
            dia.cantidad += Number(item.cantidad) || 0
        }
    })

    return dias
})

const totalSemana = computed(() =>
    actividad.value.reduce(
        (total, dia) => total + dia.cantidad,
        0
    )
)

const maximoGrafico = computed(() => {
    const maximo = Math.max(
        0,
        ...actividad.value.map(dia => dia.cantidad)
    )

    return Math.max(4, Math.ceil(maximo / 4) * 4)
})

const puntosGrafico = computed(() =>
    actividad.value.map((dia, i) => ({
        ...dia,
        x: 44 + i * 64,
        y: 164 - (dia.cantidad / maximoGrafico.value) * 140,
    }))
)

const lineaGrafico = computed(() =>
    puntosGrafico.value
        .map(punto => `${punto.x},${punto.y}`)
        .join(' ')
)

const areaGrafico = computed(() =>
    `44,164 ${lineaGrafico.value} 428,164`
)

// Distribución por destino

const distribucion = computed(() => {
    const grupos = new Map()

    props.transferencias.forEach(item => {
        const nombre =
            item.destino?.nombre ||
            'Sin ubicación identificada'

        grupos.set(
            nombre,
            (grupos.get(nombre) || 0) +
            (Number(item.cantidad) || 0)
        )
    })

    return Array.from(grupos, ([nombre, cantidad]) => ({
        nombre,
        cantidad,
    })).sort((a, b) => b.cantidad - a.cantidad)
})

const coloresGrafico = [
    'var(--fc-accent)',
    'var(--fc-decoracion)',
    'var(--fc-sidebar-activo)',
    'var(--fc-primary)',
    'var(--fc-border)',
]

const segmentos = computed(() => {
    let acumulado = 0

    return distribucion.value.map((item, i) => {
        const porcentaje = unidadesTransferidas.value
            ? item.cantidad / unidadesTransferidas.value * 100
            : 0

        const segmento = {
            ...item,
            porcentaje,
            inicio: acumulado,
            color: coloresGrafico[i % coloresGrafico.length],
        }

        acumulado += porcentaje

        return segmento
    })
})

const fondoCircular = computed(() => {
    if (!unidadesTransferidas.value) {
        return 'var(--fc-border)'
    }

    return 'conic-gradient(' +
        segmentos.value.map(item =>
            `${item.color} ${item.inicio}% ${
                item.inicio + item.porcentaje
            }%`
        ).join(', ') + ')'
})

function seleccionarDestino(nombre) {
    filtroDestino.value =
        filtroDestino.value === nombre ? '' : nombre
}
</script>

<template>
    <Head title="Transferencias de inventario" />

    <FarmaLayout
        :ocultar-encabezado="true"
        titulo="Transferencias de inventario"
    >
        <div class="fc-page tr-page">

            <!-- ENCABEZADO PRINCIPAL -->

            <EncabezadoModulo variante="bento" titulo="Transferencias internas" descripcion="Gestiona el traslado de medicamentos entre las ubicaciones de la farmacia, consulta las existencias y conserva la trazabilidad de cada transferencia." :icono="iconos.transferencia" seccion="Logística e inventario" :modulos="['Inventario y lotes', 'Transferencias']" :rutas="['/lotes', '/transferencias']">
<button
                            type="button"
                            class="fc-btn fc-btn-primary fc-btn-accion-principal"
                            :disabled="form.processing"
                            :aria-expanded="mostrarFormulario"
                            aria-controls="formulario-transferencia"
                            @click="alternarFormulario"
                        >
                            <svg class="tr-icono" viewBox="0 0 24 24">
                                <path
                                    :d="mostrarFormulario
                                        ? iconos.cerrar
                                        : iconos.agregar"
                                />
                            </svg>

                            {{ mostrarFormulario
                                ? 'Cancelar transferencia'
                                : 'Nueva transferencia' }}
                        </button>
</EncabezadoModulo>

            <!-- FORMULARIO -->

            <Transition name="tr-desplegar">
                <FormularioIntegrado v-if="mostrarFormulario" id="formulario-transferencia" titulo="Registrar transferencia" descripcion="Completa los antecedentes del traslado." :icono="iconos.transferencia" :procesando="form.processing" @cerrar="alternarFormulario">

                    <form
                        class="tr-form"
                        @submit.prevent="registrarTransferencia"
                    >
                        <div class="fc-form-grid">

                            <FormularioSeccion class="fc-form-full" titulo="Medicamento y existencias" descripcion="Selecciona el producto y su lote." :icono="iconos.medicamento"><div class="fc-form-grid">

                            <div class="fc-form-full">
                                <label for="lote" class="fc-label">
                                    Medicamento y lote *
                                </label>

                                <select
                                    id="lote"
                                    v-model="form.lote_id"
                                    class="fc-input"
                                    :class="{ 'fc-input-error': form.errors.lote_id }"
                                    required
                                >
                                    <option value="">
                                        Seleccionar medicamento y lote
                                    </option>

                                    <option
                                        v-for="lote in lotes"
                                        :key="lote.id"
                                        :value="lote.id"
                                    >
                                        {{ lote.medicamento?.nombre }}
                                        {{ textoPresentacion(lote.medicamento)
                                            ? ' · ' + textoPresentacion(lote.medicamento)
                                            : '' }}
                                        {{ lote.codigo_interno
                                            ? ' · ' + lote.codigo_interno
                                            : '' }}
                                        — {{ lote.numero_lote }}
                                        ({{ lote.cantidad_disponible }} unidades)
                                    </option>
                                </select>

                                <p
                                    v-if="form.errors.lote_id"
                                    class="fc-error-message"
                                >
                                    {{ form.errors.lote_id }}
                                </p>

                                <div
                                    v-if="loteSeleccionado"
                                    class="tr-medication"
                                >
                                    <svg class="tr-icono" viewBox="0 0 24 24">
                                        <path :d="iconos.medicamento" />
                                    </svg>

                                    <div>
                                        <strong>
                                            {{ loteSeleccionado.medicamento?.nombre }}
                                        </strong>

                                        <p>
                                            {{ textoPresentacion(
                                                loteSeleccionado.medicamento
                                            ) }}
                                        </p>

                                        <small
                                            v-if="textoContenido(
                                                loteSeleccionado.medicamento
                                            )"
                                        >
                                            Contenido por unidad:
                                            {{ textoContenido(
                                                loteSeleccionado.medicamento
                                            ) }}.
                                            Las transferencias se realizan
                                            por unidades.
                                        </small>
                                    </div>
                                </div>

                                <p
                                    v-if="!lotes.length"
                                    class="tr-muted"
                                >
                                    No existen lotes disponibles para transferir.
                                </p>
                            </div>

                            <div
                                v-if="loteSeleccionado"
                                class="fc-form-full"
                            >
                                <h3 class="tr-stock-title">
                                    Existencias actuales del lote
                                </h3>

                                <div class="tr-stock-grid">
                                    <article
                                        v-for="ubicacion in ubicaciones"
                                        :key="ubicacion.id"
                                        class="tr-stock-card"
                                    >
                                        <span>{{ ubicacion.nombre }}</span>

                                        <strong>
                                            {{ formatearNumero(
                                                stockEnUbicacion(ubicacion.id)
                                            ) }}
                                        </strong>

                                        <small>Unidades disponibles</small>
                                    </article>
                                </div>
                            </div>

                            </div></FormularioSeccion>
<FormularioSeccion class="fc-form-full" titulo="Origen y destino" descripcion="Define las ubicaciones del traslado." :icono="iconos.transferencia"><div class="fc-form-grid">

                            <div>
                                <label for="origen" class="fc-label">
                                    Ubicación de origen *
                                </label>

                                <select
                                    id="origen"
                                    v-model="form.ubicacion_origen_id"
                                    class="fc-input"
                                    :disabled="!form.lote_id"
                                    required
                                >
                                    <option value="">
                                        Seleccionar origen
                                    </option>

                                    <option
                                        v-for="ubicacion in origenesDisponibles"
                                        :key="ubicacion.id"
                                        :value="ubicacion.id"
                                    >
                                        {{ ubicacion.nombre }}
                                        ({{ stockEnUbicacion(ubicacion.id) }}
                                        disponibles)
                                    </option>
                                </select>

                                <p
                                    v-if="form.errors.ubicacion_origen_id"
                                    class="fc-error-message"
                                >
                                    {{ form.errors.ubicacion_origen_id }}
                                </p>
                            </div>

                            <div>
                                <label for="destino" class="fc-label">
                                    Ubicación de destino *
                                </label>

                                <select
                                    id="destino"
                                    v-model="form.ubicacion_destino_id"
                                    class="fc-input"
                                    :disabled="!form.ubicacion_origen_id"
                                    required
                                >
                                    <option value="">
                                        Seleccionar destino
                                    </option>

                                    <option
                                        v-for="ubicacion in destinosDisponibles"
                                        :key="ubicacion.id"
                                        :value="ubicacion.id"
                                    >
                                        {{ ubicacion.nombre }}
                                    </option>
                                </select>

                                <p
                                    v-if="form.errors.ubicacion_destino_id"
                                    class="fc-error-message"
                                >
                                    {{ form.errors.ubicacion_destino_id }}
                                </p>
                            </div>

                            </div></FormularioSeccion>
<FormularioSeccion class="fc-form-full" titulo="Detalles del traslado" descripcion="Indica la cantidad y su motivo." :icono="iconos.documento"><div class="fc-form-grid">

                            <div>
                                <label for="cantidad" class="fc-label">
                                    Cantidad a transferir *
                                </label>

                                <input
                                    id="cantidad"
                                    v-model.number="form.cantidad"
                                    class="fc-input"
                                    type="number"
                                    min="1"
                                    step="1"
                                    :max="stockDisponible"
                                    :disabled="!form.ubicacion_origen_id"
                                    placeholder="Ej: 10"
                                    required
                                />

                                <p
                                    v-if="form.errors.cantidad"
                                    class="fc-error-message"
                                >
                                    {{ form.errors.cantidad }}
                                </p>

                                <p
                                    v-else-if="Number(form.cantidad) > stockDisponible"
                                    class="fc-error-message"
                                >
                                    La cantidad supera el stock disponible.
                                </p>
                            </div>

                            <div class="tr-stock-available">
                                <div class="tr-header-icon">
                                    <svg class="tr-icono" viewBox="0 0 24 24">
                                        <path :d="iconos.caja" />
                                    </svg>
                                </div>

                                <div>
                                    <span>Stock disponible en origen</span>
                                    <strong>
                                        {{ formatearNumero(stockDisponible) }}
                                        unidades
                                    </strong>
                                </div>
                            </div>

                            <div class="fc-form-full">
                                <label for="motivo" class="fc-label">
                                    Motivo de la transferencia *
                                </label>

                                <textarea
                                    id="motivo"
                                    v-model="form.motivo"
                                    class="fc-input"
                                    maxlength="255"
                                    placeholder="Ejemplo: Reposición de vitrina"
                                    required
                                ></textarea>

                                <div class="tr-character-count">
                                    {{ form.motivo.length }}/255
                                </div>

                                <p
                                    v-if="form.errors.motivo"
                                    class="fc-error-message"
                                >
                                    {{ form.errors.motivo }}
                                </p>
                            </div>

                            <div
                                v-if="formularioValido"
                                class="fc-form-full tr-preview"
                            >
                                <h3>Resultado de la transferencia</h3>

                                <div class="tr-preview-grid">
                                    <article>
                                        <span>Stock de origen</span>
                                        <strong>
                                            {{ stockDisponible }}
                                            →
                                            {{ stockDisponible - Number(form.cantidad) }}
                                        </strong>
                                    </article>

                                    <article>
                                        <span>Stock de destino</span>
                                        <strong>
                                            {{ stockDestino }}
                                            →
                                            {{ stockDestino + Number(form.cantidad) }}
                                        </strong>
                                    </article>
                                </div>

                                <small>
                                    El stock total del lote no cambiará.
                                </small>
                            </div>

                            <div
                                v-if="Object.keys(form.errors).length"
                                class="fc-form-full tr-errors"
                                role="alert"
                            >
                                <strong>
                                    No se pudo registrar la transferencia.
                                </strong>

                                <p
                                    v-for="(error, campo) in form.errors"
                                    :key="campo"
                                >
                                    {{ error }}
                                </p>
                            </div>
                        </div></FormularioSeccion></div>

                        <div class="fc-form-actions tr-form-actions">
                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary"
                                :disabled="form.processing"
                                @click="limpiarFormulario"
                            >
                                Limpiar
                            </button>

                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary"
                                :disabled="form.processing"
                                @click="alternarFormulario"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="fc-btn fc-btn-primary"
                                :disabled="!formularioValido || form.processing"
                            >
                                <svg class="tr-icono" viewBox="0 0 24 24">
                                    <path :d="iconos.check" />
                                </svg>

                                {{ form.processing
                                    ? 'Registrando...'
                                    : 'Registrar transferencia' }}
                            </button>
                        </div>
                    </form>
                </FormularioIntegrado>
            </Transition>

            <!-- CONFIRMACIÓN -->

            <AlertaModulo v-if="mensajeExito" tipo="success" :mensaje="mensajeExito" cerrable @cerrar="mensajeExito = ''" />

            <!-- INDICADORES -->

            <section class="tr-kpi-grid"><IndicadorModulo v-for="(indicador, i) in indicadores" :key="indicador.titulo" :titulo="indicador.titulo" :valor="formatearNumero(indicador.valor)" :descripcion="indicador.descripcion" :icono="indicador.icono" :tipo="i === 0 ? 'primary' : 'neutral'" /></section>

            <!-- DISTRIBUCIÓN INTERNA -->

            <section class="fc-card tr-flow-card">
                <header class="tr-panel-header fc-panel-header">
    <div class="tr-distribucion-heading">
        <div class="tr-header-icon fc-panel-header-icon">
            <svg class="tr-icono" viewBox="0 0 24 24">
                <path :d="iconos.seguridad" />
            </svg>
        </div>

        <div class="tr-distribucion-texto">
            <h2 class="fc-section-title">
                Distribución interna de existencias
            </h2>
            <p class="fc-description">
                Traslado controlado y trazable de medicamentos.
            </p>
        </div>
    </div>
</header>

                <div class="tr-flow">
                    <article class="tr-location">
                        <div class="tr-location-icon">
                            <svg class="tr-icono" viewBox="0 0 24 24">
                                <path :d="iconos.ubicacion" />
                            </svg>
                        </div>

                        <div>
                            <span>ALMACENAMIENTO</span>
                            <h3>Bodega principal</h3>
                            <p>Resguardo de existencias</p>
                        </div>
                    </article>

                    <div class="tr-flow-arrow">
                        <svg class="tr-icono" viewBox="0 0 24 24">
                            <path :d="iconos.transferencia" />
                        </svg>
                        <span>Transferencia interna</span>
                    </div>

                    <article class="tr-location">
                        <div class="tr-location-icon">
                            <svg class="tr-icono" viewBox="0 0 24 24">
                                <path :d="iconos.farmacia" />
                            </svg>
                        </div>

                        <div>
                            <span>OPERACIÓN FARMACÉUTICA</span>

                            <h3>
                                {{ entorno === 'cesfam'
                                    ? 'Área de dispensación'
                                    : 'Vitrina principal' }}
                            </h3>

                            <p>Disponibilidad de medicamentos</p>
                        </div>
                    </article>
                </div>

                <div class="tr-flow-note">
                    <svg class="tr-icono" viewBox="0 0 24 24">
                        <path :d="iconos.seguridad" />
                    </svg>

                    Los traslados no modifican el stock total del lote.
                    Solo redistribuyen las existencias dentro del mismo entorno.
                </div>
            </section>

            <!-- GRÁFICOS -->

            <section class="tr-analytics">
<GraficoModulo titulo="Actividad de transferencias" descripcion="Unidades trasladadas por día · Últimos 7 días" tipo="actividad" unidad="Unidades" :etiquetas="actividad.map(d => d.etiqueta)" :series="[{ etiqueta: 'Unidades transferidas', valores: actividad.map(d => d.cantidad) }]" mensaje-vacio="Sin actividad en este periodo"><template #pie>{{ formatearNumero(totalSemana) }} unidades durante el periodo</template></GraficoModulo>
<GraficoModulo titulo="Distribución por destino" descripcion="Unidades trasladadas por ubicación" tipo="dona" unidad="Unidades" :datos="distribucion.map(d => ({ etiqueta: d.nombre, valor: d.cantidad, clave: d.nombre }))" interactivo :seleccionado="filtroDestino" @seleccionar="$event !== 'Sin ubicación identificada' && seleccionarDestino($event)" mensaje-vacio="Aún no existen transferencias registradas."><template #pie>Distribución del historial disponible</template></GraficoModulo>
</section>

            <!-- HISTORIAL -->

            <section class="fc-card tr-history">
                <header class="tr-panel-header tr-gradient fc-panel-header">
                    <div class="tr-header-icon fc-panel-header-icon">
                        <svg class="tr-icono" viewBox="0 0 24 24">
                            <path :d="iconos.historial" />
                        </svg>
                    </div>

                    <div>
                        <h2 class="fc-section-title">
                            Historial de transferencias
                        </h2>

                        <p class="fc-description">
                            Consulta los movimientos internos registrados.
                        </p>
                    </div>
                </header>

                <FiltrosModulo v-model="busqueda" placeholder="Buscar código, medicamento, lote..." :filtros-activos="!!busqueda || !!filtroDestino" @limpiar="limpiarFiltros"><select
                        v-model="filtroDestino"
                        class="fc-input tr-filter-select"
                        aria-label="Filtrar por destino"
                    >
                        <option value="">
                            Todos los destinos
                        </option>

                        <option
                            v-for="destino in destinosHistorial"
                            :key="destino"
                            :value="destino"
                        >
                            {{ destino }}
                        </option>
                    </select></FiltrosModulo>

                <TablaModulo etiqueta="Historial de transferencias" ancho-minimo="1100px">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Fecha</th>
                                <th>Medicamento / Lote</th>
                                <th>Origen</th>
                                <th>Destino</th>
                                <th>Cantidad</th>
                                <th>Variación de stock</th>
                                <th>Responsable</th>
                                <th>Motivo</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="item in transferenciasPaginadas"
                                :key="item.id"
                            >
                                <td>
                                    <span class="tr-code">
                                        {{ item.codigo_interno }}
                                    </span>
                                </td>

                                <td class="tr-nowrap">
                                    {{ formatearFecha(item.created_at) }}
                                </td>

                                <td>
                                    <strong class="tr-medication-name">
                                        {{ item.lote?.medicamento?.nombre }}
                                    </strong>

                                    <small class="tr-table-content">
                                        {{ textoPresentacion(
                                            item.lote?.medicamento
                                        ) }}
                                    </small>

                                    <small class="tr-muted">
                                        Lote: {{ item.lote?.numero_lote }}
                                    </small>
                                </td>

                                <td>{{ item.origen?.nombre }}</td>
                                <td>{{ item.destino?.nombre }}</td>

                                <td>
                                    <span class="tr-quantity">
                                        {{ formatearNumero(item.cantidad) }}
                                        uds.
                                    </span>
                                </td>

                                <td>
                                    <div class="tr-stock-change">
                                        <small>
                                            Origen:
                                            {{ item.stock_origen_anterior }}
                                            →
                                            <strong class="tr-stock-out">
                                                {{ item.stock_origen_posterior }}
                                            </strong>
                                        </small>

                                        <small>
                                            Destino:
                                            {{ item.stock_destino_anterior }}
                                            →
                                            <strong class="tr-stock-in">
                                                {{ item.stock_destino_posterior }}
                                            </strong>
                                        </small>
                                    </div>
                                </td>

                                <td>{{ item.usuario?.name }}</td>
                                <td class="tr-reason">{{ item.motivo }}</td>
                            </tr>

                            <tr v-if="!transferenciasFiltradas.length">
                                <td colspan="9">
                                    <div class="tr-empty">
                                        <svg class="tr-icono" viewBox="0 0 24 24">
                                            <path :d="iconos.historial" />
                                        </svg>

                                        <strong>
                                            No se encontraron transferencias
                                        </strong>

                                        <span>
                                            Los registros aparecerán en este historial.
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </TablaModulo>

                <PaginacionModulo :pagina-actual="pagina" :total-paginas="totalPaginas" :total-registros="transferenciasFiltradas.length" :primer-registro="transferenciasFiltradas.length ? (pagina - 1) * registrosPorPagina + 1 : 0" :ultimo-registro="Math.min(pagina * registrosPorPagina, transferenciasFiltradas.length)" :registros-por-pagina="registrosPorPagina" :opciones="[10]" @cambiar-pagina="pagina = $event" />
            </section>

        </div>
    </FarmaLayout>
</template>

<style scoped>
.tr-page {
    display: flex;
    flex-direction: column;
    gap: 18px;
    min-width: 0;
    color: var(--fc-text);
    container-type: inline-size;
}

.tr-icono {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.tr-hero {
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 24px;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        var(--fc-white)
    );
    border: 1px solid var(--fc-border);
    border-radius: 12px;
}

.tr-hero-superior,
.tr-hero-central {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
}

.tr-hero-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    width: 100%;
    align-self: stretch;
    gap: 12px;
}

.tr-hero-superior .tr-entorno {
    margin: 0;
}

.tr-hero-superior .fc-btn-navegacion {
    margin-left: auto;
}

.tr-hero-central {
    width: 100%;
    align-self: stretch;
}

.tr-entorno {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 11px;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: var(--fc-white);
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.tr-entorno i {
    width: 7px;
    height: 7px;
    background: var(--fc-accent);
    border-radius: 50%;
}

.tr-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--fc-accent);
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 9px;
}

.tr-hero .fc-hero-content {
    flex: 1;
    min-width: 0;
}

.tr-hero .fc-title {
    margin: 0 0 10px;
}

.tr-hero .fc-description {
    max-width: 720px;
    line-height: 1.7;
}

.tr-hero .fc-btn-accion-principal {
    width: 280px;
    max-width: 100%;
    margin-top: 18px;
}

.tr-hero-art {
    flex: 0 0 210px;
}

.tr-hero-art svg {
    width: 100%;
    height: auto;
}

/* Indicadores */

.tr-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.tr-stat {
    min-width: 0;
    min-height: 130px;
    padding: 16px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 10px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: var(--fc-white);
}

.tr-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.tr-stat .fc-stat-icon {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.tr-stat .fc-stat-value {
    color: var(--fc-primary);
    font-size: calc(30px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.1;
}

.tr-stat .fc-stat-description {
    color: var(--fc-muted);
    font-size: 12px;
    line-height: 1.5;
}

/* Encabezados de tarjetas */

.tr-form-card,
.tr-flow-card,
.tr-history {
    padding: 0;
    overflow: hidden;
    min-width: 0;
}

.tr-panel-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 24px !important;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

.tr-gradient {
    background: var(--fc-light) !important;
    background-image: none !important;
}

.tr-header-icon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    background: #FFFFFF !important;
    background-image: none !important;
    border-radius: 10px !important;
    color: var(--fc-primary) !important;
}

.tr-gradient .tr-header-icon {
    background: #FFFFFF !important;
    background-image: none !important;
    border-radius: 10px !important;
    color: var(--fc-primary) !important;
}

.tr-header-text {
    flex: 1;
    min-width: 0;
}

.tr-panel-header .fc-description,
.tr-chart-header .fc-description {
    margin-top: 4px;
    font-size: 12px;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

.tr-icon-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    min-width: 34px;
    min-height: 34px;
    padding: 6px;
}

/* Formulario */

.tr-form {
    padding: 22px;
}

.tr-form .fc-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.tr-form .fc-form-full {
    grid-column: 1 / -1;
}

.tr-form-section {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;

    background: var(--fc-light, #DCEBFA) !important;
    background-image: none !important;
    border: none !important;
    border-left: none !important;
    border-radius: 18px !important;
    box-shadow: none !important;
    color: #111827 !important;
}

.tr-form-section h3 {
    font-size: 14px;
    font-weight: 700;
}

.tr-form-section p {
    font-size: 12px;
    color: var(--fc-muted);
    margin-top: 3px;
}

.tr-form textarea {
    min-height: 90px;
    resize: vertical;
}

.tr-form .fc-input:disabled {
    background: var(--fc-background);
    color: var(--fc-muted);
    cursor: not-allowed;
}

.tr-medication {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 10px;
    padding: 14px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: var(--fc-primary);
}

.tr-medication strong {
    font-size: 14px;
}

.tr-medication p,
.tr-medication small {
    display: block;
    margin-top: 4px;
    color: var(--fc-muted);
    font-size: 12px;
    line-height: 1.6;
}

.tr-stock-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--fc-primary);
    margin-bottom: 10px;
}

.tr-stock-grid {
    display: grid;
    grid-template-columns: repeat(
        auto-fit,
        minmax(150px, 1fr)
    );
    gap: 10px;
}

.tr-stock-card {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 14px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

.tr-stock-card span {
    font-size: 12px;
    font-weight: 700;
    color: var(--fc-primary);
}

.tr-stock-card strong {
    font-size: 26px;
    font-weight: 800;
    color: var(--fc-primary);
}

.tr-stock-card small {
    font-size: 11px;
    color: var(--fc-muted);
}

.tr-stock-available {
    display: flex;
    align-items: center;
    align-self: end;
    gap: 12px;
    padding: 12px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

.tr-stock-available span {
    display: block;
    font-size: 12px;
    color: var(--fc-muted);
}

.tr-stock-available strong {
    display: block;
    margin-top: 4px;
    color: var(--fc-primary);
    font-size: 18px;
}

.tr-character-count {
    margin-top: 5px;
    text-align: right;
    color: var(--fc-muted);
    font-size: 11px;
}

.tr-preview {
    padding: 16px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: var(--fc-primary);
}

.tr-preview h3 {
    font-size: 14px;
    font-weight: 700;
}

.tr-preview-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin: 12px 0;
}

.tr-preview-grid article {
    display: flex;
    flex-direction: column;
    gap: 7px;
    padding: 12px;
    background: var(--fc-white);
    border-radius: 7px;
}

.tr-preview-grid span {
    font-size: 12px;
}

.tr-preview-grid strong {
    font-size: 22px;
}

.tr-preview small {
    font-size: 12px;
}

.tr-errors {
    padding: 14px;
    border: 1px solid var(--fc-danger-border);
    border-radius: 8px;
    background: var(--fc-danger-light);
    color: var(--fc-danger);
    font-size: 13px;
}

.tr-errors p {
    margin-top: 5px;
}

.tr-form-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 18px;
    margin-top: 22px;
    border-top: 1px solid var(--fc-border);
}

.tr-success {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
    border: 1px solid var(--fc-success-border);
    border-radius: 8px;
    background: var(--fc-success-light);
    color: var(--fc-success);
    font-size: 13px;
    font-weight: 600;
}

.tr-success button {
    margin-left: auto;
    display: grid;
    place-items: center;
    padding: 4px;
    color: inherit;
    background: transparent;
    border: 0;
    cursor: pointer;
}

/* Distribución interna */

.tr-flow {
    display: grid;
    grid-template-columns:
        minmax(0, 1fr)
        130px
        minmax(0, 1fr);
    align-items: center;
    gap: 16px;
    padding: 20px;
}

.tr-location {
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 100px;
    padding: 16px;
    background: #FFFFFF !important;
    background-image: none !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 14px !important;
    box-shadow: none !important;
}

.tr-location-icon {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    background: var(--fc-light) !important;
    background-image: none !important;
    color: var(--fc-primary) !important;
    border-radius: 12px !important;
}

.tr-location-icon .tr-icono {
    width: 26px;
    height: 26px;
}

.tr-location span {
    color: var(--fc-accent);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .5px;
}

.tr-location h3 {
    color: var(--fc-primary);
    font-size: 16px;
    font-weight: 800;
    margin: 5px 0;
}

.tr-location p {
    color: var(--fc-muted);
    font-size: 12px;
}

.tr-flow-arrow {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    color: var(--fc-accent);
    text-align: center;
}

.tr-flow-arrow .tr-icono {
    width: 32px;
    height: 32px;
}

.tr-flow-arrow span {
    font-size: 11px;
    font-weight: 700;
}

.tr-flow-note {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 13px 20px;
    border-top: 1px solid var(--fc-border);
    background: var(--fc-background);
    color: var(--fc-muted);
    font-size: 12px;
    line-height: 1.6;
}

.tr-flow-note .tr-icono {
    color: var(--fc-accent);
}

/* Gráficos */

.tr-analytics {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 16px;
    min-width: 0;
}

.tr-chart-card {
    display: flex;
    flex-direction: column;
    min-width: 0;
    padding: 18px;
}

.tr-chart-header {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.tr-chart-header .fc-section-title {
    font-size: 15px;
}

.tr-period {
    margin-left: auto;
    padding: 6px 9px;
    background: var(--fc-light);
    border-radius: 6px;
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
}

.tr-chart-total {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 20px;
}

.tr-chart-total strong {
    color: var(--fc-primary);
    font-size: 30px;
    font-weight: 800;
}

.tr-chart-total span {
    color: var(--fc-muted);
    font-size: 12px;
}

.tr-line-chart {
    display: flex;
    align-items: center;
    flex: 1;
    margin: 14px 0;
    min-height: 170px;
}

.tr-line-chart svg {
    width: 100%;
    height: auto;
    overflow: visible;
}

.tr-chart-grid {
    stroke: var(--fc-border);
    stroke-dasharray: 4 4;
}

.tr-axis-text {
    fill: var(--fc-muted);
    font-size: 10px;
}

.tr-chart-value {
    fill: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
}

.tr-chart-area {
    fill: var(--fc-light);
    opacity: .7;
}

.tr-chart-line {
    fill: none;
    stroke: var(--fc-accent);
    stroke-width: 2.5;
    stroke-linejoin: round;
    stroke-linecap: round;
}

.tr-chart-point {
    fill: var(--fc-white);
    stroke: var(--fc-accent);
    stroke-width: 2;
}

.tr-chart-footer {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: auto;
    padding-top: 12px;
    border-top: 1px solid var(--fc-border);
    color: var(--fc-muted);
    font-size: 11px;
}

.tr-chart-footer span {
    margin-left: auto;
}

.tr-line-legend {
    width: 20px;
    height: 3px;
    border-radius: 3px;
    background: var(--fc-accent);
}

.tr-donut-container {
    display: flex;
    justify-content: center;
    padding: 20px 0;
}

.tr-donut {
    display: grid;
    place-items: center;
    width: 150px;
    height: 150px;
    border-radius: 50%;
}

.tr-donut-center {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 108px;
    height: 108px;
    border-radius: 50%;
    background: var(--fc-white);
}

.tr-donut-center strong {
    color: var(--fc-primary);
    font-size: 27px;
    font-weight: 800;
}

.tr-donut-center span {
    color: var(--fc-muted);
    font-size: 12px;
}

.tr-donut-legend {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 12px;
}

.tr-legend-row {
    display: grid;
    grid-template-columns:
        10px minmax(0, 1fr) auto 46px;
    align-items: center;
    gap: 9px;
    width: 100%;
    padding: 8px;
    border: 1px solid transparent;
    border-radius: 6px;
    background: transparent;
    color: var(--fc-text);
    text-align: left;
    font-size: 12px;
    cursor: pointer;
}

.tr-legend-row:hover:not(:disabled),
.tr-legend-active {
    background: var(--fc-light);
    border-color: var(--fc-border);
}

.tr-legend-row i {
    width: 10px;
    height: 10px;
    border-radius: 3px;
}

.tr-legend-row strong {
    color: var(--fc-primary);
    white-space: nowrap;
}

.tr-legend-row small {
    color: var(--fc-muted);
    text-align: right;
}

.tr-empty-chart {
    padding: 8px 0 20px;
    color: var(--fc-muted);
    font-size: 12px;
    text-align: center;
}

/* Buscador y filtros */

.tr-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px 20px;
}

.tr-search {
    position: relative;
    flex: 1;
    min-width: 220px;
    max-width: 450px;
}

.tr-search-icon {
    position: absolute;
    top: 50%;
    left: 13px;
    transform: translateY(-50%);
    width: 18px;
    height: 18px;
    color: var(--fc-muted);
    pointer-events: none;
    z-index: 1;
}

.tr-search .tr-search-input {
    width: 100%;
    padding-left: 42px;
    box-sizing: border-box;
}

.tr-filter-select {
    width: 210px;
    max-width: 100%;
}

/* Historial */

.tr-table {
    width: 100%;
    min-width: 1100px;
}

.tr-table th {
    background: var(--fc-light);
    color: var(--fc-primary);
    font-weight: 700;
    white-space: nowrap;
}

.tr-table td {
    vertical-align: middle;
    font-size: 12px;
}

.tr-table tbody tr:hover {
    background: var(--fc-background);
}

.tr-code,
.tr-quantity {
    display: inline-flex;
    align-items: center;
    padding: 5px 8px;
    border-radius: 6px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.tr-medication-name {
    display: block;
    color: var(--fc-heading);
    font-size: 13px;
}

.tr-table-content {
    display: block;
    margin: 4px 0;
    color: var(--fc-accent);
    font-size: 11px;
}

.tr-muted {
    color: var(--fc-muted);
    font-size: 11px;
    line-height: 1.6;
}

.tr-nowrap {
    white-space: nowrap;
}

.tr-stock-change {
    display: flex;
    flex-direction: column;
    gap: 5px;
    white-space: nowrap;
}

.tr-stock-change small {
    color: var(--fc-muted);
    font-size: 11px;
}

.tr-stock-out {
    color: var(--fc-warning);
}

.tr-stock-in {
    color: var(--fc-success);
}

.tr-reason {
    min-width: 140px;
    max-width: 240px;
    overflow-wrap: anywhere;
}

.tr-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 30px;
    text-align: center;
    color: var(--fc-muted);
}

.tr-empty .tr-icono {
    width: 34px;
    height: 34px;
    color: var(--fc-decoracion);
}

.tr-empty strong {
    color: var(--fc-primary);
    font-size: 14px;
}

.tr-empty span {
    font-size: 12px;
}

.tr-table-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 20px;
    border-top: 1px solid var(--fc-border);
    color: var(--fc-muted);
    font-size: 12px;
}

.tr-pagination {
    display: flex;
    align-items: center;
    gap: 10px;
}

.tr-pagination span {
    font-weight: 700;
    color: var(--fc-primary);
}

/* Transiciones */

.tr-desplegar-enter-active,
.tr-desplegar-leave-active {
    transition: opacity .2s ease, transform .2s ease;
}

.tr-desplegar-enter-from,
.tr-desplegar-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

/* Responsive */

@container (max-width: 950px) {
    .tr-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .tr-analytics {
        grid-template-columns: 1fr;
    }

    .tr-flow {
        grid-template-columns: 1fr;
    }

    .tr-flow-arrow .tr-icono {
        transform: rotate(90deg);
    }
}

@container (max-width: 650px) {
    .tr-hero {
        padding: 18px;
    }

    .tr-hero-art {
        display: none;
    }

    .tr-hero-central {
        display: block;
    }

    .tr-form {
        padding: 16px;
    }

    .tr-form .fc-form-grid {
        grid-template-columns: 1fr;
    }

    .tr-panel-header {
        padding: 20px 24px !important;
        background: var(--fc-light) !important;
        background-image: none !important;
        border-radius: 17px 17px 0 0 !important;
        color: #111827 !important;
        border-bottom: 1px solid var(--fc-border) !important;
    }

    .tr-filters {
        padding: 14px;
    }

    .tr-search {
        flex: 1 1 100%;
        min-width: 0;
        max-width: none;
    }

    .tr-filter-select {
        width: 100%;
    }

    .tr-chart-card {
        padding: 15px;
    }

    .tr-table-footer {
        padding: 14px;
    }
}

@container (max-width: 380px) {
    .tr-kpi-grid {
        grid-template-columns: 1fr;
    }

    .tr-preview-grid {
        grid-template-columns: 1fr;
    }

    .tr-form-actions .fc-btn {
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .tr-desplegar-enter-active,
    .tr-desplegar-leave-active {
        transition: none;
    }
}

.tr-location :is(.tr-location-icon, .tr-location-icono, .tr-icon-box) {
    background: var(--fc-light) !important;
    background-image: none !important;
    color: var(--fc-primary) !important;
    border-radius: 12px !important;
}

/* Alineacion del encabezado de distribucion interna */
.tr-distribucion-heading {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 14px;
    width: 100%;
    min-width: 0;
}

.tr-distribucion-heading > .tr-header-icon {
    flex-shrink: 0;
    margin: 0;
}

.tr-distribucion-texto {
    flex: 1;
    min-width: 0;
    text-align: left;
}

.tr-distribucion-texto h2 {
    margin: 0 0 4px;
}

.tr-distribucion-texto p {
    margin: 0;
}

</style>