<script setup>
import { computed, ref, watch, nextTick } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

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

async function verDetalleMovimiento(movimiento) {
    detalleMovimiento.value =
        detalleMovimiento.value?.id === movimiento.id
            ? null
            : movimiento

    if (detalleMovimiento.value) {
        await nextTick()

        document.getElementById('detalle-movimiento')
            ?.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest',
            })
    }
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

            <section
                class="relative grid items-center gap-6
                    rounded-[14px] border border-[var(--fc-border)]
                    bg-gradient-to-br from-[var(--fc-light)] to-white
                    px-7 pb-7 pt-16
                    md:grid-cols-[minmax(0,1fr)_170px]"
            >
                <Link
                    href="/dashboard"
                    class="fc-btn fc-btn-secondary absolute right-5 top-4"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.volver" />
                    </svg>

                    Volver al menú
                </Link>

                <div class="grid min-w-0 gap-3">

                    <span
                        class="flex items-center gap-2 text-[11px]
                            font-bold uppercase tracking-wide
                            text-[var(--fc-primary)]"
                    >
                        <i
                            class="size-[7px] rounded-full
                                bg-[var(--fc-accent)]"
                        ></i>

                        {{ nombreEntorno }}
                    </span>

                    <p class="text-xs text-[var(--fc-muted)]">
                        Logística e inventario / Movimientos
                    </p>

                    <h1
                        class="text-[30px] font-black
                            text-[var(--fc-primary)]"
                    >
                        Movimientos de inventario
                    </h1>

                    <p
                        class="max-w-[650px] text-sm leading-relaxed
                            text-[var(--fc-muted)]"
                    >
                        Gestiona las entradas y salidas de medicamentos,
                        consulta la trazabilidad por lote y registra
                        retiros de inventario mediante el método FEFO.
                    </p>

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
                </div>

                <!-- ILUSTRACIÓN FARMACÉUTICA -->

                <svg
                    viewBox="0 0 180 160"
                    class="hidden h-[153px] w-[170px] md:block"
                    aria-hidden="true"
                >
                    <circle
                        cx="90"
                        cy="80"
                        r="70"
                        fill="white"
                        opacity=".65"
                    />

                    <g
                        stroke="var(--fc-primary)"
                        stroke-width="1.8"
                        stroke-linejoin="round"
                    >
                        <path
                            d="M48 58L90 38L132 58L90 80Z"
                            fill="var(--fc-light)"
                        />

                        <path
                            d="M48 58V108L90 130V80Z"
                            fill="var(--fc-sidebar-activo)"
                        />

                        <path
                            d="M90 80V130L132 108V58Z"
                            fill="var(--fc-decoracion)"
                        />

                        <path
                            d="M69 48L111 69"
                            fill="none"
                        />
                    </g>

                    <g
                        fill="none"
                        stroke="var(--fc-accent)"
                        stroke-width="4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M25 35H65M55 25L65 35L55 45" />

                        <path
                            d="M155 132H115M125 122L115 132L125 142"
                        />
                    </g>
                </svg>
            </section>

            <!-- MENSAJE DE CONFIRMACIÓN -->

            <div
                v-if="mensajeExito"
                role="status"
                class="flex items-center gap-3 rounded-[10px]
                    border border-[#C6E3CE] bg-[#E4F3E8]
                    p-4 text-sm text-[#166534]"
            >
                <svg
                    viewBox="0 0 24 24"
                    class="size-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path :d="iconos.check" />
                </svg>

                {{ mensajeExito }}
            </div>

            <!-- INDICADORES -->

            <section class="grid gap-3.5 sm:grid-cols-3">

                <button
                    v-for="indicador in indicadores"
                    :key="indicador.filtro"
                    type="button"
                    class="fc-card relative grid min-h-[140px]
                        gap-3 p-[18px] text-left
                        transition-colors
                        hover:border-[var(--fc-accent)]"
                    @click="filtrarDesdeIndicador(indicador.filtro)"
                >
                    <span
                        class="absolute right-3.5 top-3.5
                            grid size-[34px] place-items-center
                            rounded-lg"
                        :class="indicador.color"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            class="size-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path :d="iconos[indicador.icono]" />
                        </svg>
                    </span>

                    <span
                        class="pr-10 text-[13px] font-bold
                            text-[var(--fc-muted)]"
                    >
                        {{ indicador.titulo }}
                    </span>

                    <strong
                        class="text-[32px] font-black leading-none
                            text-[var(--fc-heading)]"
                    >
                        {{ numero(indicador.cantidad) }}
                    </strong>

                    <span
                        class="text-xs leading-relaxed
                            text-[var(--fc-muted)]"
                    >
                        {{ indicador.descripcion }}
                    </span>
                </button>
            </section>

            <!-- FORMULARIO DE REGISTRO -->

            <section
                v-if="mostrarFormulario"
                ref="formularioRef"
                class="fc-card scroll-mt-24 overflow-hidden"
            >
                <header
                    class="flex items-center gap-4
                        border-b border-[var(--fc-border)]
                        bg-gradient-to-r
                        from-[var(--fc-light)] to-white p-5"
                >
                    <span
                        class="grid size-11 shrink-0
                            place-items-center rounded-lg
                            bg-[var(--fc-sidebar-activo)]
                            text-[var(--fc-primary)]"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            class="size-6"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path :d="iconos.salida" />
                        </svg>
                    </span>

                    <div class="min-w-0 flex-1">
                        <h2 class="fc-section-title">
                            Registrar salida de inventario
                        </h2>

                        <p class="fc-description">
                            Completa los datos del medicamento
                            que será retirado.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="fc-btn fc-btn-secondary"
                        aria-label="Cerrar formulario"
                        :disabled="form.processing"
                        @click="cerrarFormulario"
                    >
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.cerrar" />
                        </svg>
                    </button>
                </header>

                <form
                    class="grid gap-6 p-6"
                    @submit.prevent="registrarSalida"
                >
                    <div
                        class="flex items-center gap-3.5
                            rounded-xl border
                            border-[var(--fc-border)]
                            bg-gradient-to-r
                            from-[var(--fc-light)] to-white p-4"
                    >
                        <span
                            class="grid size-11 shrink-0
                                place-items-center rounded-lg
                                bg-[var(--fc-sidebar-activo)]
                                text-[var(--fc-primary)]"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                class="size-6"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                            >
                                <path :d="iconos.documento" />
                            </svg>
                        </span>

                        <div>
                            <h3
                                class="text-[15px] font-bold
                                    text-[var(--fc-primary)]"
                            >
                                Información de la salida
                            </h3>

                            <p class="fc-description">
                                Identificación y cantidad del medicamento.
                            </p>
                        </div>
                    </div>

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

                    <!-- INFORMACIÓN FEFO -->

                    <div
                        class="flex items-start gap-3 rounded-xl
                            border border-[#C6E3CE]
                            bg-[#E4F3E8] p-4 text-[#166534]"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            class="size-6 shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path :d="iconos.informacion" />
                        </svg>

                        <div class="grid gap-1">
                            <strong class="text-sm">
                                Método FEFO
                            </strong>

                            <p class="text-xs leading-relaxed">
                                El sistema prioriza los lotes utilizables
                                con fecha de vencimiento más próxima,
                                de acuerdo con las reglas de inventario.
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="medicamentosDisponibles.length === 0"
                        class="rounded-lg bg-[#FFF1DC]
                            p-4 text-sm text-[#92400E]"
                    >
                        No hay medicamentos disponibles para seleccionar.
                    </div>

                    <div
                        v-if="Object.keys(form.errors).length"
                        role="alert"
                        class="rounded-lg border border-[#F2C7C7]
                            bg-[#FCE8E8] p-4 text-sm text-[#B91C1C]"
                    >
                        <strong>
                            No fue posible registrar la salida.
                        </strong>

                        <ul class="mt-2 list-disc pl-5">
                            <li
                                v-for="(error, campo) in form.errors"
                                :key="campo"
                            >
                                {{ error }}
                            </li>
                        </ul>
                    </div>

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
            </section>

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

                <article class="fc-card grid min-w-0 gap-5 p-5">
                    <header
                        class="flex items-start
                            justify-between gap-3"
                    >
                        <div>
                            <h3 class="fc-section-title">
                                Actividad de inventario
                            </h3>

                            <p class="fc-description">
                                Unidades ingresadas y retiradas por día.
                            </p>
                        </div>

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
                                <path :d="iconos.grafico" />
                            </svg>
                        </span>
                    </header>

                    <div class="grid grid-cols-2 gap-3">
                        <div
                            class="grid gap-2 rounded-lg
                                bg-[var(--fc-background)] p-3"
                        >
                            <span
                                class="flex items-center gap-2
                                    text-xs text-[var(--fc-muted)]"
                            >
                                <i
                                    class="size-2.5 rounded-sm
                                        bg-[var(--fc-accent)]"
                                ></i>

                                Unidades ingresadas
                            </span>

                            <strong
                                class="text-[26px] font-black
                                    text-[var(--fc-heading)]"
                            >
                                {{ numero(resumen.entradas) }}
                            </strong>
                        </div>

                        <div
                            class="grid gap-2 rounded-lg
                                bg-[var(--fc-background)] p-3"
                        >
                            <span
                                class="flex items-center gap-2
                                    text-xs text-[var(--fc-muted)]"
                            >
                                <i
                                    class="size-2.5 rounded-sm
                                        bg-[var(--fc-decoracion)]"
                                ></i>

                                Unidades retiradas
                            </span>

                            <strong
                                class="text-[26px] font-black
                                    text-[var(--fc-heading)]"
                            >
                                {{ numero(resumen.salidas) }}
                            </strong>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <div
                            class="flex items-end gap-2"
                            :style="{
                                minWidth: `${periodo * 24}px`
                            }"
                        >
                            <div
                                v-for="dia in actividad"
                                :key="dia.clave"
                                class="grid min-w-0 flex-1 gap-2"
                            >
                                <div
                                    class="flex h-[145px] items-end
                                        justify-center gap-1 border-b
                                        border-[var(--fc-border)]"
                                >
                                    <div
                                        class="w-[42%] max-w-5
                                            rounded-t
                                            bg-[var(--fc-accent)]"
                                        :style="{
                                            height: alturaBarra(dia.entradas)
                                        }"
                                        :title="
                                            `${dia.etiqueta}: ${numero(dia.entradas)} unidades ingresadas`
                                        "
                                    ></div>

                                    <div
                                        class="w-[42%] max-w-5
                                            rounded-t
                                            bg-[var(--fc-decoracion)]"
                                        :style="{
                                            height: alturaBarra(dia.salidas)
                                        }"
                                        :title="
                                            `${dia.etiqueta}: ${numero(dia.salidas)} unidades retiradas`
                                        "
                                    ></div>
                                </div>

                                <span
                                    class="text-center text-[10px]
                                        text-[var(--fc-muted)]"
                                >
                                    {{ dia.etiqueta }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <p
                        v-if="totalPeriodo === 0"
                        class="rounded-lg bg-[var(--fc-background)]
                            p-3 text-center text-xs
                            text-[var(--fc-muted)]"
                    >
                        No existen movimientos durante
                        el período seleccionado.
                    </p>
                </article>

                <!-- DISTRIBUCIÓN -->

                <article class="fc-card grid min-w-0 gap-5 p-5">
                    <header>
                        <h3 class="fc-section-title">
                            Distribución de movimientos
                        </h3>

                        <p class="fc-description">
                            Proporción de registros de entrada y salida.
                        </p>
                    </header>

                    <div
                        class="flex flex-wrap items-center
                            justify-center gap-7 py-3"
                    >
                        <div class="relative size-[170px] shrink-0">
                            <svg
                                viewBox="0 0 120 120"
                                class="size-full -rotate-90"
                                role="img"
                                :aria-label="
                                    `${porcentajeEntrada}% entradas y ${porcentajeSalida}% salidas`
                                "
                            >
                                <circle
                                    cx="60"
                                    cy="60"
                                    r="49"
                                    fill="none"
                                    stroke="#E8EEF2"
                                    stroke-width="13"
                                />

                                <template v-if="totalPeriodo">
                                    <circle
                                        cx="60"
                                        cy="60"
                                        r="49"
                                        fill="none"
                                        stroke="var(--fc-decoracion)"
                                        stroke-width="13"
                                    />

                                    <circle
                                        cx="60"
                                        cy="60"
                                        r="49"
                                        fill="none"
                                        stroke="var(--fc-accent)"
                                        stroke-width="13"
                                        pathLength="100"
                                        :stroke-dasharray="
                                            `${porcentajeEntrada} 100`
                                        "
                                    />
                                </template>
                            </svg>

                            <div
                                class="absolute inset-0 flex
                                    flex-col items-center
                                    justify-center gap-1"
                            >
                                <strong
                                    class="text-[30px] font-black
                                        text-[var(--fc-heading)]"
                                >
                                    {{ numero(totalPeriodo) }}
                                </strong>

                                <span
                                    class="text-xs
                                        text-[var(--fc-muted)]"
                                >
                                    Movimientos
                                </span>
                            </div>
                        </div>

                        <div class="grid gap-5">
                            <div class="grid gap-1">
                                <span
                                    class="flex items-center gap-2
                                        text-xs text-[var(--fc-muted)]"
                                >
                                    <i
                                        class="size-2.5 rounded-sm
                                            bg-[var(--fc-accent)]"
                                    ></i>

                                    Entradas
                                </span>

                                <strong
                                    class="text-2xl font-black
                                        text-[var(--fc-primary)]"
                                >
                                    {{ porcentajeEntrada }}%
                                </strong>

                                <small class="text-[var(--fc-muted)]">
                                    {{
                                        numero(resumen.registrosEntrada)
                                    }}
                                    registros
                                </small>
                            </div>

                            <div class="grid gap-1">
                                <span
                                    class="flex items-center gap-2
                                        text-xs text-[var(--fc-muted)]"
                                >
                                    <i
                                        class="size-2.5 rounded-sm
                                            bg-[var(--fc-decoracion)]"
                                    ></i>

                                    Salidas
                                </span>

                                <strong
                                    class="text-2xl font-black
                                        text-[var(--fc-primary)]"
                                >
                                    {{ porcentajeSalida }}%
                                </strong>

                                <small class="text-[var(--fc-muted)]">
                                    {{
                                        numero(resumen.registrosSalida)
                                    }}
                                    registros
                                </small>
                            </div>
                        </div>
                    </div>

                    <footer
                        class="flex items-center justify-between
                            gap-3 border-t
                            border-[var(--fc-border)] pt-4"
                    >
                        <span class="text-xs text-[var(--fc-muted)]">
                            Total de operaciones del período
                        </span>

                        <strong class="text-[var(--fc-primary)]">
                            {{ numero(totalPeriodo) }}
                        </strong>
                    </footer>
                </article>
            </section>

            <!-- HISTORIAL -->

            <section
                id="historial-movimientos"
                class="fc-card scroll-mt-24 overflow-hidden"
            >
                <header
                    class="flex flex-wrap items-center
                        justify-between gap-4 p-5"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="grid size-11 shrink-0
                                place-items-center rounded-lg
                                bg-[var(--fc-light)]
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
                        class="rounded-lg bg-[var(--fc-light)]
                            px-3 py-2 text-xs font-bold
                            text-[var(--fc-primary)]"
                    >
                        {{ numero(totalMovimientos) }} registros
                    </span>
                </header>

                <!-- BÚSQUEDA -->

                <div
                    class="grid gap-3 px-5 pb-4
                        md:grid-cols-[minmax(0,1fr)_auto]"
                >
                    <div class="relative">
                        <svg
                            viewBox="0 0 24 24"
                            class="pointer-events-none absolute
                                left-3 top-3 size-5
                                text-[var(--fc-muted)]"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path :d="iconos.buscar" />
                        </svg>

                        <input
                            v-model="busqueda"
                            type="search"
                            class="fc-input w-full"
style="padding-left: 2.75rem;"
                            placeholder="Buscar medicamento, lote, código o responsable..."
                            aria-label="Buscar movimientos"
                        />
                    </div>

                    <button
                        type="button"
                        class="fc-btn fc-btn-secondary"
                        @click="limpiarFiltros"
                    >
                        Limpiar filtros
                    </button>
                </div>

                <!-- FILTROS RÁPIDOS -->

                <div class="flex flex-wrap gap-2 px-5 pb-5">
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
                </div>

                <!-- TABLA -->

                <div class="fc-table-container overflow-x-auto">
                    <table class="fc-table w-full">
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
                                    <span
                                        class="inline-flex items-center
                                            gap-1.5 rounded-md px-2.5
                                            py-1.5 text-[11px] font-bold"
                                        :class="claseTipo(movimiento.tipo)"
                                    >
                                        <i
                                            class="size-1.5 rounded-full
                                                bg-current"
                                        ></i>

                                        {{ textoTipo(movimiento.tipo) }}
                                    </span>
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
                                    <button
                                        type="button"
                                        class="fc-btn fc-btn-secondary"
                                        @click="
                                            verDetalleMovimiento(movimiento)
                                        "
                                    >
                                        <svg viewBox="0 0 24 24">
                                            <path :d="iconos.detalle" />
                                        </svg>

                                        Ver
                                    </button>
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
                    </table>
                </div>

                <!-- PAGINACIÓN -->

                <footer
                    class="flex flex-wrap items-center
                        justify-between gap-4 border-t
                        border-[var(--fc-border)] p-5"
                >
                    <span class="text-xs text-[var(--fc-muted)]">
                        Mostrando {{ movimientosPaginados.length }}
                        de {{ movimientosFiltrados.length }} registros
                    </span>

                    <div class="flex flex-wrap items-center gap-2">
                        <select
                            v-model.number="registrosPorPagina"
                            class="fc-input w-auto"
                            aria-label="Registros por página"
                        >
                            <option :value="10">
                                10 por página
                            </option>

                            <option :value="20">
                                20 por página
                            </option>

                            <option :value="50">
                                50 por página
                            </option>
                        </select>

                        <button
                            type="button"
                            class="fc-btn fc-btn-secondary"
                            :disabled="paginaActual <= 1"
                            @click="paginaActual--"
                        >
                            Anterior
                        </button>

                        <span
                            class="px-2 text-xs font-bold
                                text-[var(--fc-primary)]"
                        >
                            {{ paginaActual }} / {{ totalPaginas }}
                        </span>

                        <button
                            type="button"
                            class="fc-btn fc-btn-secondary"
                            :disabled="paginaActual >= totalPaginas"
                            @click="paginaActual++"
                        >
                            Siguiente
                        </button>
                    </div>
                </footer>
            </section>

            <!-- FICHA DE DETALLE -->

            <section
                v-if="detalleMovimiento"
                id="detalle-movimiento"
                class="fc-card scroll-mt-24 overflow-hidden"
            >
                <header
                    class="flex items-center justify-between
                        gap-4 border-b border-[var(--fc-border)]
                        bg-gradient-to-r
                        from-[var(--fc-light)] to-white p-5"
                >
                    <div>
                        <h2 class="fc-section-title">
                            Detalle del movimiento
                        </h2>

                        <p class="fc-description">
                            Información de trazabilidad de la operación.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="fc-btn fc-btn-secondary"
                        aria-label="Cerrar detalle"
                        @click="detalleMovimiento = null"
                    >
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.cerrar" />
                        </svg>
                    </button>
                </header>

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
            </section>

        </main>
    </FarmaLayout>
</template>