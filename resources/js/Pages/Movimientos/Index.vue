<script setup>
import { computed, ref, watch, nextTick } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'
import EncabezadoModulo from '../../Components/EncabezadoModulo.vue'
import IndicadorModulo from '../../Components/IndicadorModulo.vue'
import GraficoModulo from '../../Components/GraficoModulo.vue'
import FormularioIntegrado from '../../Components/FormularioIntegrado.vue'
import FormularioSeccion from '../../Components/FormularioSeccion.vue'
import TablaModulo from '../../Components/TablaModulo.vue'
import PaginacionModulo from '../../Components/PaginacionModulo.vue'
import FiltrosModulo from '../../Components/FiltrosModulo.vue'
import EstadoModulo from '../../Components/EstadoModulo.vue'
import AccionesTabla from '../../Components/AccionesTabla.vue'
import FichaDetalle from '../../Components/FichaDetalle.vue'
import AlertaModulo from '../../Components/AlertaModulo.vue'

// PROPIEDADES

const props = defineProps({
    movimientos: {
        type: Array,
        default: () => [],
    },
    medicamentos: {
        type: Array,
        default: () => [],
    },
})

const page = usePage()

const nombreEntorno = computed(() =>
    page.props.entorno === 'cesfam'
        ? 'Farmacia asistencial · CESFAM'
        : 'Farmacia privada'
)

// ESTADOS

const busqueda = ref('')
const filtroTipo = ref('todos')
const mostrarFormulario = ref(false)
const formularioRef = ref(null)
const detalleMovimiento = ref(null)
const paginaActual = ref(1)
const registrosPorPagina = ref(10)
const periodo = ref(7)

const mensajeExito = computed(() =>
    page.props.flash?.success ?? ''
)

// FORMULARIO

const form = useForm({
    medicamento_id: '',
    cantidad: '',
    motivo: '',
})

const medicamentosDisponibles = computed(() =>
    props.medicamentos.filter(m => m.nombre && m.codigo)
)

const medicamentoSeleccionado = computed(() =>
    props.medicamentos.find(m =>
        String(m.id) === String(form.medicamento_id)
    )
)

// ICONOS

const iconos = {
    movimientos: 'M3 7h17M16 3l4 4-4 4M21 17H4M8 13l-4 4 4 4',
    entrada: 'M12 3v14M6 11l6 6 6-6M4 17v4h16v-4',
    salida: 'M12 17V3M6 9l6-6 6 6M4 17v4h16v-4',
    agregar: 'M12 5v14M5 12h14',
    cerrar: 'M6 6l12 12M18 6L6 18',
    buscar: 'M16 16l5 5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
    check: 'M20 6L9 17l-5-5',
    inventario: 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10',
    medicamento: 'M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7zM10 13l7-7',
    historial: 'M3 4v6h6M3 10a9 9 0 1 1 1 8M12 7v5l4 2',
    informacion: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM12 11v6M12 7h.01',
    volver: 'M20 12H4M10 6l-6 6 6 6',
    grafico: 'M4 3v17h17M8 15v-5M13 15V6M18 15v-8',
    documento: 'M5 3h14v18H5zM8 8h8M8 12h8M8 16h5',
    detalle: 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
}

// FORMATO DE DATOS

const formatoNumero = new Intl.NumberFormat('es-CL')

function numero(valor) {
    return formatoNumero.format(Number(valor) || 0)
}

function textoContenido(medicamento) {
    if (
        !medicamento ||
        medicamento.cantidad_contenido == null ||
        medicamento.cantidad_contenido === '' ||
        !medicamento.unidad_contenido
    ) return ''

    const cantidad = new Intl.NumberFormat('es-CL', {
        maximumFractionDigits: 4,
    }).format(Number(medicamento.cantidad_contenido))

    const unidad = medicamento.unidad_contenido === 'capsulas'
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

function formatearFecha(fecha) {
    if (!fecha) return 'Sin registro'

    const valor = new Date(fecha)

    if (Number.isNaN(valor.getTime())) return fecha

    return valor.toLocaleString('es-CL', {
        timeZone: 'America/Santiago',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

function textoTipo(tipo) {
    if (tipo === 'entrada') return 'Entrada'
    if (tipo === 'salida') return 'Salida'

    return tipo || 'Sin tipo'
}

function claseTipo(tipo) {
    if (tipo === 'entrada') {
        return 'bg-[#E4F3E8] text-[#166534]'
    }

    if (tipo === 'salida') {
        return 'bg-[#FFF1DC] text-[#92400E]'
    }

    return 'bg-slate-100 text-slate-600'
}

function normalizar(texto) {
    return String(texto ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

// INDICADORES

const totalMovimientos = computed(() =>
    props.movimientos.length
)

const totalEntradas = computed(() =>
    props.movimientos
        .filter(m => m.tipo === 'entrada')
        .reduce((total, m) =>
            total + Math.abs(Number(m.cantidad) || 0), 0
        )
)

const totalSalidas = computed(() =>
    props.movimientos
        .filter(m => m.tipo === 'salida')
        .reduce((total, m) =>
            total + Math.abs(Number(m.cantidad) || 0), 0
        )
)

const indicadores = computed(() => [
    {
        titulo: 'Movimientos registrados',
        cantidad: totalMovimientos.value,
        descripcion: 'Total de operaciones registradas',
        icono: 'movimientos',
        color: 'bg-[var(--fc-light)] text-[var(--fc-primary)]',
        filtro: 'todos',
    },
    {
        titulo: 'Unidades ingresadas',
        cantidad: totalEntradas.value,
        descripcion: 'Entradas de inventario registradas',
        icono: 'entrada',
        color: 'bg-[#E4F3E8] text-[#166534]',
        filtro: 'entrada',
    },
    {
        titulo: 'Unidades retiradas',
        cantidad: totalSalidas.value,
        descripcion: 'Salidas de inventario registradas',
        icono: 'salida',
        color: 'bg-[#FFF1DC] text-[#92400E]',
        filtro: 'salida',
    },
])

// FILTROS Y PAGINACIÓN

const movimientosFiltrados = computed(() => {
    const texto = normalizar(busqueda.value)

    return props.movimientos.filter(movimiento => {
        const medicamento = movimiento.lote?.medicamento

        const coincideBusqueda = [
            movimiento.codigo_interno,
            medicamento?.nombre,
            medicamento?.codigo,
            textoPresentacion(medicamento),
            movimiento.lote?.codigo_interno,
            movimiento.lote?.numero_lote,
            movimiento.ubicacion?.nombre,
            movimiento.ubicacion?.codigo,
            movimiento.tipo,
            movimiento.motivo,
            movimiento.usuario?.name,
        ].some(valor =>
            normalizar(valor).includes(texto)
        )

        const coincideTipo =
            filtroTipo.value === 'todos' ||
            movimiento.tipo === filtroTipo.value

        return coincideBusqueda && coincideTipo
    })
})

const totalPaginas = computed(() =>
    Math.max(
        1,
        Math.ceil(
            movimientosFiltrados.value.length /
            registrosPorPagina.value
        )
    )
)

const movimientosPaginados = computed(() => {
    const inicio =
        (paginaActual.value - 1) * registrosPorPagina.value

    return movimientosFiltrados.value.slice(
        inicio,
        inicio + registrosPorPagina.value
    )
})

watch(
    [busqueda, filtroTipo, registrosPorPagina],
    () => {
        paginaActual.value = 1
    }
)

watch(totalPaginas, valor => {
    paginaActual.value = Math.min(paginaActual.value, valor)
})

function limpiarFiltros() {
    busqueda.value = ''
    filtroTipo.value = 'todos'
}

async function filtrarDesdeIndicador(tipo) {
    busqueda.value = ''
    filtroTipo.value = tipo

    await nextTick()

    document.getElementById('historial-movimientos')
        ?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        })
}

// ANÁLISIS DE MOVIMIENTOS

const formatoFecha = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Santiago',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
})

function claveFecha(fecha) {
    const partes = formatoFecha.formatToParts(fecha)

    return ['year', 'month', 'day']
        .map(tipo =>
            partes.find(p => p.type === tipo)?.value
        )
        .join('-')
}

const actividad = computed(() => {
    const hoy = claveFecha(new Date())

    const dias = Array.from(
        { length: periodo.value },
        (_, indice) => {
            const fecha = new Date(`${hoy}T12:00:00Z`)

            fecha.setUTCDate(
                fecha.getUTCDate() -
                (periodo.value - 1 - indice)
            )

            return {
                clave: fecha.toISOString().slice(0, 10),
                etiqueta: fecha.toLocaleDateString('es-CL', {
                    timeZone: 'UTC',
                    day: '2-digit',
                    month: '2-digit',
                }),
                entradas: 0,
                salidas: 0,
                registrosEntrada: 0,
                registrosSalida: 0,
            }
        }
    )

    const mapa = new Map(
        dias.map(dia => [dia.clave, dia])
    )

    for (const movimiento of props.movimientos) {
        if (!movimiento.created_at) continue

        const fecha = new Date(movimiento.created_at)

        if (Number.isNaN(fecha.getTime())) continue

        const dia = mapa.get(claveFecha(fecha))

        if (!dia) continue

        const cantidad = Math.abs(
            Number(movimiento.cantidad) || 0
        )

        if (movimiento.tipo === 'entrada') {
            dia.entradas += cantidad
            dia.registrosEntrada++
        }

        if (movimiento.tipo === 'salida') {
            dia.salidas += cantidad
            dia.registrosSalida++
        }
    }

    return dias
})

const resumen = computed(() =>
    actividad.value.reduce(
        (total, dia) => {
            total.entradas += dia.entradas
            total.salidas += dia.salidas
            total.registrosEntrada += dia.registrosEntrada
            total.registrosSalida += dia.registrosSalida

            return total
        },
        {
            entradas: 0,
            salidas: 0,
            registrosEntrada: 0,
            registrosSalida: 0,
        }
    )
)

const totalPeriodo = computed(() =>
    resumen.value.registrosEntrada +
    resumen.value.registrosSalida
)

const porcentajeEntrada = computed(() =>
    totalPeriodo.value
        ? Math.round(
            resumen.value.registrosEntrada /
            totalPeriodo.value * 100
        )
        : 0
)

const porcentajeSalida = computed(() =>
    totalPeriodo.value
        ? 100 - porcentajeEntrada.value
        : 0
)

const maximoActividad = computed(() =>
    Math.max(
        1,
        ...actividad.value.flatMap(dia => [
            dia.entradas,
            dia.salidas,
        ])
    )
)

function alturaBarra(valor) {
    return `${valor / maximoActividad.value * 100}%`
}

// REGISTRO DE SALIDAS

async function alternarFormulario() {
    if (form.processing) return

    mostrarFormulario.value = !mostrarFormulario.value

    if (mostrarFormulario.value) {
        await nextTick()

        formularioRef.value?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        })
    } else {
        form.clearErrors()
    }
}

function cerrarFormulario() {
    if (form.processing) return

    mostrarFormulario.value = false
    form.clearErrors()
}

function registrarSalida() {
    if (
        form.processing ||
        medicamentosDisponibles.value.length === 0
    ) return

    form.post('/movimientos', {
        preserveScroll: true,

        onSuccess: () => {
            form.reset()
            mostrarFormulario.value = false
        },
    })
}

// DETALLE DEL MOVIMIENTO

function verDetalleMovimiento(movimiento) {
    detalleMovimiento.value = movimiento
}

const camposDetalle = computed(() => {
    const movimiento = detalleMovimiento.value

    if (!movimiento) return []

    return [
        {
            etiqueta: 'Código del movimiento',
            valor: movimiento.codigo_interno,
        },
        {
            etiqueta: 'Fecha y hora',
            valor: formatearFecha(movimiento.created_at),
        },
        {
            etiqueta: 'Medicamento',
            valor: movimiento.lote?.medicamento?.nombre,
        },
        {
            etiqueta: 'Presentación',
            valor: textoPresentacion(
                movimiento.lote?.medicamento
            ),
        },
        {
            etiqueta: 'Número de lote',
            valor: movimiento.lote?.numero_lote,
        },
        {
            etiqueta: 'Código interno del lote',
            valor: movimiento.lote?.codigo_interno,
        },
        {
            etiqueta: 'Tipo de movimiento',
            valor: textoTipo(movimiento.tipo),
        },
        {
            etiqueta: 'Cantidad',
            valor: numero(movimiento.cantidad),
        },
        {
            etiqueta: 'Ubicación',
            valor: movimiento.ubicacion?.nombre,
        },
        {
            etiqueta: 'Responsable',
            valor: movimiento.usuario?.name,
        },
        {
            etiqueta: 'Motivo',
            valor: movimiento.motivo,
        },
    ]
})
</script>

<template>
    <Head title="Movimientos de inventario | FarmaControl" />

    <FarmaLayout
        :ocultar-encabezado="true"
        titulo="Movimientos"
    >
        <main class="fc-page grid min-w-0 gap-[18px]">

            <!-- BANNER PRINCIPAL -->

            <EncabezadoModulo variante="bento" titulo="Movimientos de inventario"
                descripcion="Gestiona las entradas y salidas de medicamentos, consulta la trazabilidad por lote y registra retiros mediante FEFO."
                :icono="iconos.movimientos" seccion="Logística e inventario"
                :modulos="['Inventario y lotes', 'Movimientos']" :rutas="['/lotes', '/movimientos']">
                    <button
                        type="button"
                        class="fc-btn fc-btn-primary
                            fc-btn-accion-principal mt-2
                            w-[280px] max-w-full"
                        :disabled="form.processing"
                        @click="alternarFormulario"
                    >
                        <svg viewBox="0 0 24 24">
                            <path
                                :d="mostrarFormulario
                                    ? iconos.cerrar
                                    : iconos.agregar"
                            />
                        </svg>

                        {{
                            mostrarFormulario
                                ? 'Cerrar formulario'
                                : 'Registrar salida'
                        }}
                    </button>
            </EncabezadoModulo>

            <!-- MENSAJE DE CONFIRMACIÓN -->

            <AlertaModulo v-if="mensajeExito" tipo="success" :mensaje="mensajeExito" />

            <!-- INDICADORES -->

            <section class="grid gap-3.5 sm:grid-cols-3">

                <IndicadorModulo v-for="indicador in indicadores" :key="indicador.filtro"
                    :titulo="indicador.titulo" :valor="numero(indicador.cantidad)" :descripcion="indicador.descripcion"
                    :icono="iconos[indicador.icono]" :tipo="({todos: 'primary', entrada: 'success', salida: 'warning'})[indicador.filtro]"
                    interactivo :seleccionado="filtroTipo === indicador.filtro" @seleccionar="filtrarDesdeIndicador(indicador.filtro)" />
            </section>

            <!-- FORMULARIO DE REGISTRO -->

            <div v-if="mostrarFormulario" ref="formularioRef" class="scroll-mt-24">
                <FormularioIntegrado titulo="Registrar salida de inventario" descripcion="Completa los datos del medicamento que será retirado."
                    :icono="iconos.salida" :procesando="form.processing" @cerrar="cerrarFormulario">
                <form
                    class="grid gap-6 p-6"
                    @submit.prevent="registrarSalida"
                >
                    <FormularioSeccion titulo="Información de la salida" descripcion="Identificación y cantidad del medicamento." :icono="iconos.documento">
                    <div class="grid gap-5 md:grid-cols-2">

                        <!-- MEDICAMENTO -->

                        <div class="grid content-start gap-2">
                            <label
                                for="medicamento"
                                class="fc-label"
                            >
                                Medicamento
                                <span class="text-red-700">*</span>
                            </label>

                            <select
                                id="medicamento"
                                v-model="form.medicamento_id"
                                class="fc-input"
                                required
                            >
                                <option value="">
                                    Selecciona un medicamento
                                </option>

                                <option
                                    v-for="medicamento in medicamentosDisponibles"
                                    :key="medicamento.id"
                                    :value="medicamento.id"
                                >
                                    {{ medicamento.nombre }}
                                    · {{ textoPresentacion(medicamento) }}
                                    — {{ medicamento.codigo }}
                                </option>
                            </select>

                            <div
                                v-if="medicamentoSeleccionado"
                                class="grid gap-1 rounded-lg
                                    border border-[var(--fc-border)]
                                    bg-[var(--fc-background)] p-3"
                            >
                                <strong
                                    class="text-sm
                                        text-[var(--fc-primary)]"
                                >
                                    {{ medicamentoSeleccionado.nombre }}
                                </strong>

                                <small class="text-[var(--fc-muted)]">
                                    {{
                                        textoPresentacion(
                                            medicamentoSeleccionado
                                        )
                                    }}
                                </small>
                            </div>

                            <p
                                v-if="form.errors.medicamento_id"
                                class="fc-error"
                            >
                                {{ form.errors.medicamento_id }}
                            </p>
                        </div>

                        <!-- CANTIDAD -->

                        <div class="grid content-start gap-2">
                            <label
                                for="cantidad"
                                class="fc-label"
                            >
                                Cantidad a retirar
                                <span class="text-red-700">*</span>
                            </label>

                            <input
                                id="cantidad"
                                v-model="form.cantidad"
                                class="fc-input"
                                type="number"
                                min="1"
                                step="1"
                                required
                                placeholder="Ej: 5"
                            />

                            <small class="text-[var(--fc-muted)]">
                                Ingresa una cantidad entera mayor que cero.

                                <template
                                    v-if="textoContenido(medicamentoSeleccionado)"
                                >
                                    Contenido por unidad:
                                    {{
                                        textoContenido(
                                            medicamentoSeleccionado
                                        )
                                    }}.
                                </template>
                            </small>

                            <p
                                v-if="form.errors.cantidad"
                                class="fc-error"
                            >
                                {{ form.errors.cantidad }}
                            </p>
                        </div>

                        <!-- MOTIVO -->

                        <div class="grid gap-2 md:col-span-2">
                            <label
                                for="motivo"
                                class="fc-label"
                            >
                                Motivo de la salida
                                <span class="text-red-700">*</span>
                            </label>

                            <textarea
                                id="motivo"
                                v-model="form.motivo"
                                class="fc-input resize-y"
                                rows="3"
                                maxlength="255"
                                required
                                placeholder="Ej: Salida de prueba académica"
                            ></textarea>

                            <div
                                class="flex flex-wrap justify-between
                                    gap-2 text-xs
                                    text-[var(--fc-muted)]"
                            >
                                <span>
                                    Describe el motivo para mantener
                                    la trazabilidad.
                                </span>

                                <span>
                                    {{ form.motivo.length }}/255
                                </span>
                            </div>

                            <p
                                v-if="form.errors.motivo"
                                class="fc-error"
                            >
                                {{ form.errors.motivo }}
                            </p>
                        </div>
                    </div>
                    </FormularioSeccion>
                    <AlertaModulo tipo="info" titulo="Método FEFO" mensaje="El sistema prioriza los lotes utilizables con fecha de vencimiento más próxima, de acuerdo con las reglas de inventario." />

                    <AlertaModulo v-if="medicamentosDisponibles.length === 0" tipo="warning" mensaje="No hay medicamentos disponibles para seleccionar." />

                    <AlertaModulo v-if="Object.keys(form.errors).length" tipo="danger" titulo="No fue posible registrar la salida.">

                        <ul class="mt-2 list-disc pl-5">
                            <li
                                v-for="(error, campo) in form.errors"
                                :key="campo"
                            >
                                {{ error }}
                            </li>
                        </ul>
                    </AlertaModulo>

                    <!-- ACCIONES -->

                    <footer
                        class="flex flex-wrap items-center
                            justify-between gap-4 border-t
                            border-[var(--fc-border)] pt-5"
                    >
                        <small class="text-[var(--fc-muted)]">
                            * Campos obligatorios
                        </small>

                        <div class="flex flex-wrap gap-3">
                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary"
                                :disabled="form.processing"
                                @click="cerrarFormulario"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="fc-btn fc-btn-primary"
                                :disabled="
                                    form.processing ||
                                    medicamentosDisponibles.length === 0
                                "
                            >
                                {{
                                    form.processing
                                        ? 'Registrando...'
                                        : 'Registrar salida'
                                }}
                            </button>
                        </div>
                    </footer>
                </form>
                </FormularioIntegrado>
            </div>

            <!-- ENCABEZADO DE ANÁLISIS -->

            <section
                class="flex flex-wrap items-center
                    justify-between gap-4"
            >
                <div>
                    <h2 class="fc-section-title">
                        Análisis de movimientos
                    </h2>

                    <p class="fc-description">
                        Actividad y distribución de operaciones
                        de inventario.
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <label
                        for="periodo-movimientos"
                        class="fc-label"
                    >
                        Período de consulta
                    </label>

                    <select
                        id="periodo-movimientos"
                        v-model.number="periodo"
                        class="fc-input min-w-[180px]"
                    >
                        <option :value="7">
                            Últimos 7 días
                        </option>

                        <option :value="15">
                            Últimos 15 días
                        </option>

                        <option :value="30">
                            Últimos 30 días
                        </option>
                    </select>
                </div>
            </section>

            <!-- GRÁFICOS -->

            <section
                class="grid gap-4
                    xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]"
            >
                <!-- ACTIVIDAD -->

                <GraficoModulo titulo="Actividad de inventario" descripcion="Unidades ingresadas y retiradas por día." tipo="actividad" unidad="Unidades"
                    :etiquetas="actividad.map(d => d.etiqueta)" :series="[{etiqueta: 'Entradas', valores: actividad.map(d => d.entradas)}, {etiqueta: 'Salidas', valores: actividad.map(d => d.salidas)}]"
                    mensaje-vacio="No existen movimientos durante el período seleccionado.">
                    <template #pie>Ingresadas: {{ numero(resumen.entradas) }} · Retiradas: {{ numero(resumen.salidas) }}</template>
                </GraficoModulo>
                <GraficoModulo titulo="Distribución de movimientos" descripcion="Proporción de registros de entrada y salida." tipo="dona" unidad="Movimientos"
                    :datos="[{etiqueta: 'Entradas', valor: resumen.registrosEntrada, clave: 'entrada'}, {etiqueta: 'Salidas', valor: resumen.registrosSalida, clave: 'salida'}]">
                    <template #pie>Entradas: {{ porcentajeEntrada }}% · Salidas: {{ porcentajeSalida }}% · Total: {{ numero(totalPeriodo) }}</template>
                </GraficoModulo>
            </section>

            <!-- HISTORIAL -->

            <section
                id="historial-movimientos"
                class="fc-card scroll-mt-24 overflow-hidden !p-0"
            >
                <header
                    class="tarjeta-encabezado flex flex-wrap items-center
                        justify-between gap-4 p-5 fc-panel-header"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="grid size-11 shrink-0
                                place-items-center rounded-lg
                                bg-white
                                text-[var(--fc-primary)]"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                class="size-6"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                            >
                                <path :d="iconos.historial" />
                            </svg>
                        </span>

                        <div>
                            <h2 class="fc-section-title">
                                Historial de movimientos
                            </h2>

                            <p class="fc-description">
                                Consulta la trazabilidad del inventario.
                            </p>
                        </div>
                    </div>

                    <span
                        class="rounded-lg bg-white
                            px-3 py-2 text-xs font-bold
                            text-[var(--fc-primary)]"
                    >
                        {{ numero(totalMovimientos) }} registros
                    </span>
                </header>

                <!-- BÚSQUEDA -->

                <FiltrosModulo v-model="busqueda" placeholder="Buscar medicamento, lote, código o responsable..." :filtros-activos="!!busqueda || filtroTipo !== 'todos'" @limpiar="limpiarFiltros">
                    <template #rapidos><div class="flex flex-wrap gap-2">
                    <button
                        v-for="filtro in [
                            { valor: 'todos', nombre: 'Todos' },
                            { valor: 'entrada', nombre: 'Entradas' },
                            { valor: 'salida', nombre: 'Salidas' },
                        ]"
                        :key="filtro.valor"
                        type="button"
                        class="rounded-lg border px-4 py-2
                            text-xs font-bold transition-colors"
                        :class="
                            filtroTipo === filtro.valor
                                ? 'border-[var(--fc-accent)] bg-[var(--fc-light)] text-[var(--fc-primary)]'
                                : 'border-[var(--fc-border)] bg-white text-[var(--fc-muted)]'
                        "
                        :aria-pressed="filtroTipo === filtro.valor"
                        @click="filtroTipo = filtro.valor"
                    >
                        {{ filtro.nombre }}
                    </button>
                    </div></template>
                </FiltrosModulo>

                <!-- TABLA -->

                <TablaModulo etiqueta="Historial de movimientos" ancho-minimo="950px">
                        <thead>
                            <tr>
                                <th>Movimiento</th>
                                <th>Medicamento</th>
                                <th>Tipo</th>
                                <th>Cantidad</th>
                                <th>Lote y ubicación</th>
                                <th>Responsable</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="movimiento in movimientosPaginados"
                                :key="movimiento.id"
                            >
                                <td>
                                    <div class="grid gap-1">
                                        <strong
                                            class="text-[var(--fc-primary)]"
                                        >
                                            {{
                                                movimiento.codigo_interno
                                                || 'Sin código'
                                            }}
                                        </strong>

                                        <small
                                            class="text-[var(--fc-muted)]"
                                        >
                                            {{
                                                formatearFecha(
                                                    movimiento.created_at
                                                )
                                            }}
                                        </small>
                                    </div>
                                </td>

                                <td>
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="grid size-9 shrink-0
                                                place-items-center rounded-lg
                                                bg-[var(--fc-light)]
                                                text-[var(--fc-primary)]"
                                        >
                                            <svg
                                                viewBox="0 0 24 24"
                                                class="size-5"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.7"
                                            >
                                                <path
                                                    :d="iconos.medicamento"
                                                />
                                            </svg>
                                        </span>

                                        <div class="grid gap-1">
                                            <strong>
                                                {{
                                                    movimiento.lote
                                                        ?.medicamento
                                                        ?.nombre
                                                    || 'Sin medicamento'
                                                }}
                                            </strong>

                                            <small
                                                class="text-[var(--fc-muted)]"
                                            >
                                                {{
                                                    textoPresentacion(
                                                        movimiento.lote
                                                            ?.medicamento
                                                    )
                                                }}
                                            </small>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <EstadoModulo :texto="textoTipo(movimiento.tipo)" :tipo="movimiento.tipo === 'entrada' ? 'success' : movimiento.tipo === 'salida' ? 'warning' : 'neutral'" />
                                </td>

                                <td>
                                    <strong class="text-[15px]">
                                        {{ numero(movimiento.cantidad) }}
                                    </strong>
                                </td>

                                <td>
                                    <div class="grid gap-1">
                                        <strong>
                                            {{
                                                movimiento.lote?.numero_lote
                                                || 'Sin lote'
                                            }}
                                        </strong>

                                        <small
                                            class="text-[var(--fc-muted)]"
                                        >
                                            {{
                                                movimiento.ubicacion?.nombre
                                                || 'Sin ubicación'
                                            }}
                                        </small>
                                    </div>
                                </td>

                                <td>
                                    {{
                                        movimiento.usuario?.name
                                        || 'Sin registro'
                                    }}
                                </td>

                                <td>
                                    <AccionesTabla ver @ver="verDetalleMovimiento(movimiento)" />
                                </td>
                            </tr>

                            <tr v-if="!movimientosPaginados.length">
                                <td colspan="7">
                                    <div
                                        class="grid justify-items-center
                                            gap-3 py-10 text-center"
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            class="size-10
                                                text-[var(--fc-decoracion)]"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                        >
                                            <path :d="iconos.historial" />
                                        </svg>

                                        <strong>
                                            No se encontraron movimientos
                                        </strong>

                                        <p
                                            class="text-xs
                                                text-[var(--fc-muted)]"
                                        >
                                            Prueba con otra búsqueda
                                            o modifica los filtros.
                                        </p>

                                        <button
                                            type="button"
                                            class="fc-btn fc-btn-secondary"
                                            @click="limpiarFiltros"
                                        >
                                            Limpiar filtros
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                </TablaModulo>

                <!-- PAGINACIÓN -->

                <PaginacionModulo v-model:registrosPorPagina="registrosPorPagina" :pagina-actual="paginaActual" :total-paginas="totalPaginas" :total-registros="movimientosFiltrados.length"
                    :primer-registro="movimientosFiltrados.length ? (paginaActual - 1) * registrosPorPagina + 1 : 0" :ultimo-registro="Math.min(paginaActual * registrosPorPagina, movimientosFiltrados.length)" :opciones="[10, 20, 50]" @cambiar-pagina="paginaActual = $event" />
            </section>

            <!-- FICHA DE DETALLE -->

            <FichaDetalle :abierto="!!detalleMovimiento" titulo="Detalle del movimiento" descripcion="Información de trazabilidad de la operación." :codigo="detalleMovimiento?.codigo_interno || ''" @cerrar="detalleMovimiento = null">

                <div class="grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="campo in camposDetalle"
                        :key="campo.etiqueta"
                        class="grid content-start gap-2
                            rounded-lg border
                            border-[var(--fc-border)]
                            bg-[var(--fc-background)] p-4"
                        :class="{
                            'sm:col-span-2 lg:col-span-3':
                                campo.etiqueta === 'Motivo'
                        }"
                    >
                        <span
                            class="text-xs font-bold
                                text-[var(--fc-muted)]"
                        >
                            {{ campo.etiqueta }}
                        </span>

                        <strong
                            class="break-words text-sm
                                text-[var(--fc-heading)]"
                        >
                            {{ campo.valor || 'Sin registro' }}
                        </strong>
                    </div>
                </div>
            </FichaDetalle>

        </main>
    </FarmaLayout>
</template>

<style scoped>

/* FC-HISTORIAL-MOVIMIENTOS */

#historial-movimientos {
    padding: 0 !important;
    overflow: hidden;
    border-radius: 18px;
}

#historial-movimientos > header.tarjeta-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    width: 100%;
    margin: 0 !important;
    padding: 20px 24px !important;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

#historial-movimientos > header h2 {
    color: #111827 !important;
    font-size: 20px !important;
    font-weight: 800 !important;
    text-transform: none;
}

#historial-movimientos > header p {
    color: #374151 !important;
    font-size: 13px;
}

#historial-movimientos > header span {
    background: #FFFFFF !important;
    color: var(--fc-primary);
    border-radius: 10px;
}

#historial-movimientos > header span:has(svg) {
    width: 46px;
    height: 46px;
    min-width: 46px;
}

</style>
