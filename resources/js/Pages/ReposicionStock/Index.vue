<script setup>
import { computed, ref, watch, nextTick } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'

const props = defineProps({
    entorno: String,
    alertas: { type: Array, default: () => [] },
    lotes: { type: Array, default: () => [] },
    ubicaciones: { type: Array, default: () => [] },
    ajustes: { type: Array, default: () => [] },
})

const page = usePage()

const ubicacionesConteo = computed(() =>
    props.ubicaciones.filter(u => u.tipo !== 'carro_paro')
)

const rol = computed(() => {
    const u = page.props.auth?.user
    const r = u?.rol ?? u?.role

    return typeof r === 'string'
        ? r
        : (r?.nombre ?? r?.name ?? '')
})

const puedeAutorizar = computed(() =>
    [
        'Administrador',
        'Quimico Farmaceutico',
        'Químico Farmacéutico',
    ].includes(rol.value)
)

const nombreEntorno = computed(() =>
    props.entorno === 'privada'
        ? 'Farmacia Privada'
        : 'Farmacia Asistencial — CESFAM'
)

const nombreSalida = computed(() =>
    props.entorno === 'privada'
        ? 'Vitrina'
        : 'Dispensación'
)

const tab = ref('alertas')
const buscar = ref('')
const filtro = ref('todos')
const buscarAjuste = ref('')
const filtroAjuste = ref('todos')
const filtroReposicion = ref(false)
const filtroCritico = ref(false)
const panelContenido = ref(null)

const paginaAlertas = ref(1)
const paginaAjustes = ref(1)
const registrosPorPagina = 10

const iconos = {
    reposicion: 'M20 7v5h-5M4 17v-5h5M5 9a8 8 0 0 1 13-4l2 2M4 17l2 2a8 8 0 0 0 13-4',
    alerta: 'M10.3 3.9L2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01',
    caja: 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10',
    reloj: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 6v6l4 2',
    documento: 'M5 3h10l4 4v14H5zM14 3v5h5M8 12h8M8 16h6',
    historial: 'M3 12a9 9 0 1 0 3-7M3 3v6h6M12 7v5l4 2',
    buscar: 'M10.5 17.5a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM16 16l5 5',
    agregar: 'M5 12h14M12 5v14',
    cerrar: 'M6 6l12 12M18 6L6 18',
    volver: 'M19 12H5M12 19l-7-7 7-7',
    izquierda: 'M15 18l-6-6 6-6',
    derecha: 'M9 18l6-6-6-6',
    check: 'M5 12l4 4L19 6',
    grafico: 'M3 3v18h18M7 16v-5M12 16V7M17 16V4',
    seguridad: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM8 12l3 3 5-6',
    ubicacion: 'M3 21V8l9-5 9 5v13H3zM7 21V12h10v9M7 16h10',
    compra: 'M3 3h2l3 12h11l3-9H6M9 20h.01M18 20h.01',
}

const etiquetas = {
    agotado: 'Agotado',
    critico: 'Crítico',
    reposicion: 'Por reponer',
    normal: 'Normal',
    pendiente: 'Pendiente',
    aprobado: 'Aprobado',
    rechazado: 'Rechazado',
}

const pestanas = [
    {
        id: 'alertas',
        nombre: 'Alertas y reposición',
        icono: iconos.reposicion,
    },
    {
        id: 'conteo',
        nombre: 'Conteo físico',
        icono: iconos.documento,
    },
    {
        id: 'historial',
        nombre: 'Historial de ajustes',
        icono: iconos.historial,
    },
]

function normalizar(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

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
        day: '2-digit',
        month: '2-digit',
        year: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    })
}

function claseEstado(estado) {
    if (['agotado', 'critico', 'rechazado'].includes(estado)) {
        return 'rs-danger'
    }

    if (['reposicion', 'pendiente'].includes(estado)) {
        return 'rs-warning'
    }

    if (['normal', 'aprobado'].includes(estado)) {
        return 'rs-success'
    }

    return 'rs-neutral'
}

// Indicadores

const criticos = computed(() =>
    props.alertas.filter(a =>
        ['critico', 'agotado'].includes(a.estado)
    ).length
)

const reposicionesDisponibles = computed(() =>
    props.alertas.filter(a => a.cantidad_reponer > 0).length
)

const pendientes = computed(() =>
    props.ajustes.filter(a => a.estado === 'pendiente').length
)

const comprasNecesarias = computed(() =>
    props.alertas.filter(a => a.cantidad_comprar > 0).length
)

const indicadores = computed(() => [
    {
        id: 'criticos',
        titulo: 'Stock crítico o agotado',
        valor: criticos.value,
        descripcion: 'Medicamentos que requieren atención',
        icono: iconos.alerta,
        clase: 'rs-kpi-danger',
    },
    {
        id: 'reposicion',
        titulo: 'Reposición disponible',
        valor: reposicionesDisponibles.value,
        descripcion: 'Medicamentos disponibles en bodega',
        icono: iconos.reposicion,
        clase: 'rs-kpi-success',
    },
    {
        id: 'compras',
        titulo: 'Necesidad de compra',
        valor: comprasNecesarias.value,
        descripcion: 'Medicamentos que requieren abastecimiento',
        icono: iconos.compra,
        clase: '',
    },
    {
        id: 'pendientes',
        titulo: 'Ajustes pendientes',
        valor: pendientes.value,
        descripcion: 'Solicitudes pendientes de resolución',
        icono: iconos.reloj,
        clase: 'rs-kpi-warning',
    },
])

async function cambiarTab(valor, desplazar = false) {
    if (conteo.processing) return

    tab.value = valor

    if (desplazar) {
        await nextTick()

        panelContenido.value?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        })
    }
}

function seleccionarIndicador(id) {
    if (conteo.processing) return

    if (id === 'criticos') {
        const activo = tab.value === 'alertas' && filtroCritico.value
        limpiarAlertas()
        filtroCritico.value = !activo
        cambiarTab('alertas', true)
    }

    if (id === 'reposicion') {
        const activo = tab.value === 'alertas' && filtroReposicion.value
        limpiarAlertas()
        filtroReposicion.value = !activo
        cambiarTab('alertas', true)
    }

    if (id === 'pendientes') {
        buscarAjuste.value = ''
        filtroAjuste.value =
            tab.value === 'historial' &&
            filtroAjuste.value === 'pendiente'
                ? 'todos'
                : 'pendiente'

        cambiarTab('historial', true)
    }
}

function indicadorActivo(id) {
    return (
        (id === 'criticos' &&
            tab.value === 'alertas' &&
            filtroCritico.value) ||
        (id === 'reposicion' &&
            tab.value === 'alertas' &&
            filtroReposicion.value) ||
        (id === 'pendientes' &&
            tab.value === 'historial' &&
            filtroAjuste.value === 'pendiente')
    )
}

// Filtros de alertas

const visibles = computed(() =>
    props.alertas.filter(a => {
        const coincideEstado =
            filtro.value === 'todos' ||
            a.estado === filtro.value

        const coincideCritico =
            !filtroCritico.value ||
            ['critico', 'agotado'].includes(a.estado)

        const coincideReposicion =
            !filtroReposicion.value ||
            a.cantidad_reponer > 0

        const texto = [
            a.nombre,
            a.codigo,
            textoPresentacion(a),
        ].join(' ')

        return (
            coincideEstado &&
            coincideCritico &&
            coincideReposicion &&
            normalizar(texto).includes(normalizar(buscar.value))
        )
    })
)

function limpiarAlertas() {
    buscar.value = ''
    filtro.value = 'todos'
    filtroCritico.value = false
    filtroReposicion.value = false
    paginaAlertas.value = 1
}

function filtrarEstado(estado) {
    const activo =
        tab.value === 'alertas' &&
        filtro.value === estado

    limpiarAlertas()
    filtro.value = activo ? 'todos' : estado
    cambiarTab('alertas', true)
}

// Filtros del historial

const ajustesVisibles = computed(() =>
    props.ajustes.filter(a => {
        const coincideEstado =
            filtroAjuste.value === 'todos' ||
            a.estado === filtroAjuste.value

        const texto = [
            a.codigo_interno,
            a.lote?.codigo_interno,
            a.lote?.numero_lote,
            a.lote?.medicamento?.nombre,
            a.lote?.medicamento?.codigo,
            textoPresentacion(a.lote?.medicamento),
            a.ubicacion?.nombre,
            a.ubicacion?.codigo,
            a.motivo,
            a.usuario?.name,
            a.usuario?.nombre,
        ].filter(Boolean).join(' ')

        return coincideEstado &&
            normalizar(texto).includes(
                normalizar(buscarAjuste.value)
            )
    })
)

function limpiarAjustes() {
    buscarAjuste.value = ''
    filtroAjuste.value = 'todos'
    paginaAjustes.value = 1
}

function filtrarAjuste(estado) {
    const activo =
        tab.value === 'historial' &&
        filtroAjuste.value === estado

    limpiarAjustes()
    filtroAjuste.value = activo ? 'todos' : estado
    cambiarTab('historial', true)
}

// Paginación

const totalPaginasAlertas = computed(() =>
    Math.max(
        1,
        Math.ceil(visibles.value.length / registrosPorPagina)
    )
)

const totalPaginasAjustes = computed(() =>
    Math.max(
        1,
        Math.ceil(ajustesVisibles.value.length / registrosPorPagina)
    )
)

const alertasPaginadas = computed(() => {
    const inicio =
        (paginaAlertas.value - 1) * registrosPorPagina

    return visibles.value.slice(
        inicio,
        inicio + registrosPorPagina
    )
})

const ajustesPaginados = computed(() => {
    const inicio =
        (paginaAjustes.value - 1) * registrosPorPagina

    return ajustesVisibles.value.slice(
        inicio,
        inicio + registrosPorPagina
    )
})

watch(
    [buscar, filtro, filtroCritico, filtroReposicion],
    () => { paginaAlertas.value = 1 }
)

watch(
    [buscarAjuste, filtroAjuste],
    () => { paginaAjustes.value = 1 }
)

watch(totalPaginasAlertas, total => {
    paginaAlertas.value = Math.min(paginaAlertas.value, total)
})

watch(totalPaginasAjustes, total => {
    paginaAjustes.value = Math.min(paginaAjustes.value, total)
})

// Distribución de estados

const coloresEstado = {
    agotado: 'var(--fc-primary)',
    critico: 'var(--fc-accent)',
    reposicion: 'var(--fc-decoracion)',
    normal: 'var(--fc-sidebar-activo)',
    pendiente: 'var(--fc-decoracion)',
    aprobado: 'var(--fc-primary)',
    rechazado: 'var(--fc-sidebar-activo)',
} 

const distribucionAlertas = computed(() =>
    ['agotado', 'critico', 'reposicion', 'normal'].map(estado => {
        const cantidad = props.alertas.filter(
            a => a.estado === estado
        ).length

        return {
            estado,
            nombre: etiquetas[estado],
            cantidad,
            color: coloresEstado[estado],
            porcentaje: props.alertas.length
                ? cantidad / props.alertas.length * 100
                : 0,
        }
    })
)

const fondoCircular = computed(() => {
    if (!props.alertas.length) {
        return 'var(--fc-border)'
    }

    let acumulado = 0

    const segmentos = distribucionAlertas.value
        .filter(item => item.cantidad > 0)
        .map(item => {
            const inicio = acumulado
            acumulado += item.porcentaje

            return `${item.color} ${inicio}% ${acumulado}%`
        })

    return segmentos.length
        ? `conic-gradient(${segmentos.join(', ')})`
        : 'var(--fc-border)'
})

const distribucionAjustes = computed(() =>
    ['pendiente', 'aprobado', 'rechazado'].map(estado => {
        const cantidad = props.ajustes.filter(
            a => a.estado === estado
        ).length

        return {
            estado,
            nombre: etiquetas[estado],
            cantidad,
            color: coloresEstado[estado],
            porcentaje: props.ajustes.length
                ? cantidad / props.ajustes.length * 100
                : 0,
        }
    })
)

// Formularios

const reposicion = useForm({
    medicamento_id: '',
    cantidad: 1,
})

const conteo = useForm({
    lote_id: '',
    ubicacion_id: '',
    stock_fisico: '',
    motivo: '',
    observaciones: '',
})

const resolucion = useForm({
    aprobar: true,
    motivo_resolucion: '',
})

const seleccionado = ref(null)
const ajusteActivo = ref(null)

const lote = computed(() =>
    props.lotes.find(
        l => String(l.id) === String(conteo.lote_id)
    )
)

const stockSistema = computed(() =>
    Number(
        lote.value?.stocks?.find(
            s => String(s.ubicacion_id) ===
                String(conteo.ubicacion_id)
        )?.cantidad ?? 0
    )
)

const diferencia = computed(() =>
    Number(conteo.stock_fisico) - stockSistema.value
)

const conteoValido = computed(() =>
    Boolean(
        conteo.lote_id &&
        conteo.ubicacion_id &&
        conteo.stock_fisico !== '' &&
        Number.isInteger(Number(conteo.stock_fisico)) &&
        Number(conteo.stock_fisico) >= 0 &&
        Number(conteo.stock_fisico) <= 4294967295 &&
        conteo.motivo.trim()
    )
)

const reposicionValida = computed(() =>
    Boolean(
        seleccionado.value &&
        Number.isInteger(Number(reposicion.cantidad)) &&
        Number(reposicion.cantidad) >= 1 &&
        Number(reposicion.cantidad) <= Math.min(
            Number(seleccionado.value.stock_bodega),
            1000000
        )
    )
)

function abrirReposicion(a) {
    seleccionado.value = a
    reposicion.clearErrors()
    reposicion.medicamento_id = a.medicamento_id
    reposicion.cantidad = a.cantidad_reponer
}

function cerrarReposicion() {
    if (reposicion.processing) return

    seleccionado.value = null
    reposicion.reset()
    reposicion.clearErrors()
}

function reponer() {
    if (!reposicionValida.value || reposicion.processing) return

    reposicion.post('/reposicion-stock/reponer', {
        preserveScroll: true,
        onSuccess: () => {
            seleccionado.value = null
            reposicion.reset()
        },
    })
}

function limpiarConteo() {
    if (conteo.processing) return

    conteo.reset()
    conteo.clearErrors()
}

function cancelarConteo() {
    if (conteo.processing) return

    limpiarConteo()
    tab.value = 'alertas'
}

function registrar() {
    if (!conteoValido.value || conteo.processing) return

    conteo.post('/reposicion-stock/conteos', {
        preserveScroll: true,
        onSuccess: () => {
            conteo.reset()
            tab.value = 'historial'
            limpiarAjustes()
        },
    })
}

function abrirResolucion(a, aprobar) {
    if (!puedeAutorizar.value || a.estado !== 'pendiente') {
        return
    }

    if (aprobar && a.ubicacion?.tipo === 'carro_paro') {
        return
    }

    ajusteActivo.value = a
    resolucion.clearErrors()
    resolucion.aprobar = aprobar
    resolucion.motivo_resolucion = ''
}

function cerrarResolucion() {
    if (resolucion.processing) return

    ajusteActivo.value = null
    resolucion.reset()
    resolucion.clearErrors()
}

function resolver() {
    if (
        !ajusteActivo.value ||
        !puedeAutorizar.value ||
        !resolucion.motivo_resolucion.trim() ||
        resolucion.processing
    ) {
        return
    }

    if (
        resolucion.aprobar &&
        ajusteActivo.value.ubicacion?.tipo === 'carro_paro'
    ) {
        return
    }

    resolucion.patch(
        `/reposicion-stock/ajustes/${ajusteActivo.value.id}/resolver`,
        {
            preserveScroll: true,
            onSuccess: () => {
                ajusteActivo.value = null
                resolucion.reset()
            },
        }
    )
}
</script>

<template>
    <Head title="Reposición y ajustes" />

    <FarmaLayout
        :ocultar-encabezado="true"
        titulo="Reposición y ajustes"
        subtitulo="Control de existencias y diferencias de inventario"
    >
        <div class="fc-page rs-page">

            <!-- ENCABEZADO -->

            <section class="fc-hero rs-hero">

                <div class="rs-hero-top">
                    <span class="rs-entorno">
                        <i></i>
                        {{ nombreEntorno }}
                    </span>

                    <Link
                        href="/dashboard"
                        class="fc-btn fc-btn-secondary fc-btn-navegacion"
                    >
                        <svg class="rs-icon" viewBox="0 0 24 24">
                            <path :d="iconos.volver" />
                        </svg>
                        Volver al menú
                    </Link>
                </div>

                <div class="rs-hero-main">

                    <div class="rs-hero-content">

                        <div class="rs-breadcrumb">
                            Logística e inventario
                            <span>/</span>
                            Reposición y ajustes
                        </div>

                        <h1 class="fc-title">
                            Reposición y ajustes
                        </h1>

                        <p class="fc-description">
                            Supervisa las necesidades de reposición,
                            controla las diferencias de inventario y
                            mantén actualizadas las existencias mediante
                            solicitudes de ajuste y autorizaciones.
                        </p>

                        <button
                            type="button"
                            class="fc-btn fc-btn-primary fc-btn-accion-principal"
                            :disabled="conteo.processing"
                            @click="tab === 'conteo'
                                ? cancelarConteo()
                                : cambiarTab('conteo', true)"
                        >
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="tab === 'conteo'
                                    ? iconos.cerrar
                                    : iconos.agregar"
                                />
                            </svg>

                            {{ tab === 'conteo'
                                ? 'Cancelar conteo'
                                : 'Registrar conteo físico' }}
                        </button>
                    </div>

                    <div class="rs-hero-art" aria-hidden="true">
                        <svg viewBox="0 0 240 165">

                            <circle
                                cx="120"
                                cy="82"
                                r="70"
                                fill="var(--fc-light)"
                                opacity=".65"
                            />

                            <rect
                                x="35"
                                y="25"
                                width="103"
                                height="115"
                                rx="13"
                                fill="var(--fc-white)"
                                stroke="var(--fc-border)"
                            />

                            <rect
                                x="65"
                                y="17"
                                width="43"
                                height="17"
                                rx="5"
                                fill="var(--fc-sidebar-activo)"
                                stroke="var(--fc-primary)"
                            />

                            <g
                                fill="none"
                                stroke="var(--fc-accent)"
                                stroke-width="2.4"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M51 54l5 5 9-10" />
                                <path d="M77 55h44" />
                                <path d="M51 77l5 5 9-10" />
                                <path d="M77 78h44" />
                                <path d="M51 100l5 5 9-10" />
                                <path d="M77 101h44" />
                            </g>

                            <g
                                stroke="var(--fc-primary)"
                                stroke-width="1.6"
                                stroke-linejoin="round"
                            >
                                <path
                                    d="M129 92L165 74L201 92L165 110Z"
                                    fill="var(--fc-light)"
                                />
                                <path
                                    d="M129 92V126L165 144V110Z"
                                    fill="var(--fc-sidebar-activo)"
                                />
                                <path
                                    d="M165 110V144L201 126V92Z"
                                    fill="var(--fc-decoracion)"
                                />
                            </g>

                            <g
                                fill="none"
                                stroke="var(--fc-accent)"
                                stroke-width="2.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M151 52a24 24 0 0 1 44-8" />
                                <path d="M195 33v12h-12" />
                                <path d="M196 60a24 24 0 0 1-44 8" />
                                <path d="M152 79V67h12" />
                            </g>

                        </svg>
                    </div>

                </div>
            </section>

            <!-- MENSAJES -->

            <div
                v-if="page.props.flash?.success"
                class="rs-flash"
                role="status"
            >
                <svg class="rs-icon" viewBox="0 0 24 24">
                    <path :d="iconos.check" />
                </svg>

                {{ page.props.flash.success }}
            </div>

            <!-- INDICADORES -->

            <section class="rs-kpi-grid">

                <template
                    v-for="item in indicadores"
                    :key="item.id"
                >
                    <Link
                        v-if="item.id === 'compras'"
                        href="/ordenes-compra"
                        class="fc-stat rs-stat rs-stat-interactive"
                    >
                        <div class="rs-stat-top">
                            <span class="fc-stat-label">
                                {{ item.titulo }}
                            </span>

                            <div class="rs-stat-icon">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="item.icono" />
                                </svg>
                            </div>
                        </div>

                        <strong class="fc-stat-value">
                            {{ formatearNumero(item.valor) }}
                        </strong>

                        <small class="fc-stat-description">
                            {{ item.descripcion }}
                        </small>
                    </Link>

                    <button
                        v-else
                        type="button"
                        class="fc-stat rs-stat rs-stat-interactive"
                        :class="[
                            item.clase,
                            { 'rs-stat-active': indicadorActivo(item.id) }
                        ]"
                        :aria-pressed="indicadorActivo(item.id)"
                        :disabled="conteo.processing"
                        @click="seleccionarIndicador(item.id)"
                    >
                        <div class="rs-stat-top">
                            <span class="fc-stat-label">
                                {{ item.titulo }}
                            </span>

                            <div class="rs-stat-icon">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="item.icono" />
                                </svg>
                            </div>
                        </div>

                        <strong class="fc-stat-value">
                            {{ formatearNumero(item.valor) }}
                        </strong>

                        <small class="fc-stat-description">
                            {{ item.descripcion }}
                        </small>
                    </button>
                </template>

            </section>

            <!-- GRÁFICOS -->

            <section class="rs-analytics">

                <article class="fc-card rs-chart-card">

                    <header class="rs-chart-header">
                        <div class="rs-header-icon">
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="iconos.grafico" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="fc-section-title">
                                Estado de existencias
                            </h2>

                            <p class="fc-description">
                                Distribución de medicamentos según stock
                            </p>
                        </div>
                    </header>

                    <div class="rs-donut-layout">

                        <div
                            class="rs-donut"
                            :style="{ background: fondoCircular }"
                            role="img"
                            aria-label="Distribución de estados de existencias"
                        >
                            <div class="rs-donut-center">
                                <strong>
                                    {{ formatearNumero(alertas.length) }}
                                </strong>
                                <span>Medicamentos</span>
                            </div>
                        </div>

                        <div class="rs-legend">

                            <button
                                v-for="item in distribucionAlertas"
                                :key="item.estado"
                                type="button"
                                class="rs-legend-row"
                                :class="{
                                    'rs-legend-active':
                                        tab === 'alertas' &&
                                        filtro === item.estado
                                }"
                                :aria-pressed="
                                    tab === 'alertas' &&
                                    filtro === item.estado
                                "
                                :disabled="conteo.processing"
                                @click="filtrarEstado(item.estado)"
                            >
                                <i :style="{ background: item.color }"></i>

                                <span>{{ item.nombre }}</span>

                                <strong>{{ item.cantidad }}</strong>

                                <small>
                                    {{ item.porcentaje.toFixed(1) }}%
                                </small>
                            </button>

                        </div>

                    </div>

                    <footer class="rs-chart-footer">
                        Selecciona un estado para consultar los medicamentos.
                    </footer>

                </article>

                <article class="fc-card rs-chart-card">

                    <header class="rs-chart-header">
                        <div class="rs-header-icon">
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="iconos.historial" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="fc-section-title">
                                Resolución de ajustes
                            </h2>

                            <p class="fc-description">
                                Seguimiento de solicitudes registradas
                            </p>
                        </div>
                    </header>

                    <div class="rs-chart-total">
                        <strong>{{ ajustes.length }}</strong>
                        <span>Solicitudes de ajuste</span>
                    </div>

                    <div class="rs-bars">

                        <button
                            v-for="item in distribucionAjustes"
                            :key="item.estado"
                            type="button"
                            class="rs-bar-item"
                            :class="{
                                'rs-legend-active':
                                    tab === 'historial' &&
                                    filtroAjuste === item.estado
                            }"
                            :aria-pressed="
                                tab === 'historial' &&
                                filtroAjuste === item.estado
                            "
                            :disabled="conteo.processing"
                            @click="filtrarAjuste(item.estado)"
                        >
                            <div class="rs-bar-label">
                                <span>{{ item.nombre }}</span>

                                <strong>
                                    {{ item.cantidad }}
                                    <small>
                                        ({{ item.porcentaje.toFixed(1) }}%)
                                    </small>
                                </strong>
                            </div>

                            <div class="rs-bar-track">
                                <div
                                    class="rs-bar-fill"
                                    :style="{
                                        width: item.porcentaje + '%',
                                        background: item.color
                                    }"
                                ></div>
                            </div>
                        </button>

                    </div>

                    <footer class="rs-chart-footer">
                        {{ ajustes.length
                            ? 'Distribución del historial de solicitudes.'
                            : 'Aún no existen solicitudes registradas.' }}
                    </footer>

                </article>

            </section>

            <!-- NAVEGACIÓN DEL MÓDULO -->

            <section class="rs-navigation">

                <nav class="rs-tabs" aria-label="Reposición y ajustes">
                    <button
                        v-for="t in pestanas"
                        :key="t.id"
                        type="button"
                        :class="{ 'rs-tab-active': tab === t.id }"
                        :aria-pressed="tab === t.id"
                        :disabled="conteo.processing"
                        @click="cambiarTab(t.id)"
                    >
                        <svg class="rs-icon" viewBox="0 0 24 24">
                            <path :d="t.icono" />
                        </svg>

                        {{ t.nombre }}

                        <span
                            v-if="t.id === 'historial' && pendientes"
                            class="rs-tab-count"
                        >
                            {{ pendientes }}
                        </span>
                    </button>
                </nav>

                <Link
                    href="/lotes"
                    class="fc-btn fc-btn-secondary rs-inventory-link"
                >
                    <svg class="rs-icon" viewBox="0 0 24 24">
                        <path :d="iconos.caja" />
                    </svg>

                    Inventario y lotes
                </Link>

            </section>

            <div ref="panelContenido" class="rs-content">

                <!-- ALERTAS Y REPOSICIÓN -->

                <section
                    v-if="tab === 'alertas'"
                    class="fc-card rs-panel"
                >
                    <header class="rs-panel-header">
                        <div class="rs-header-icon">
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="iconos.reposicion" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="fc-section-title">
                                Alertas y reposición de medicamentos
                            </h2>

                            <p class="fc-description">
                                Consulta las existencias y las necesidades
                                de abastecimiento de la farmacia.
                            </p>
                        </div>
                    </header>

                    <div class="rs-panel-body">

                        <div class="rs-notice">
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="iconos.seguridad" />
                            </svg>

                            <div>
                                <strong>Reposición interna mediante FEFO</strong>

                                <p>
                                    La reposición utiliza lotes vigentes,
                                    priorizando los de vencimiento más próximo.
                                </p>
                            </div>
                        </div>

                        <div class="rs-filters">

                            <div class="rs-search">
                                <svg
                                    class="rs-icon rs-search-icon"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path :d="iconos.buscar" />
                                </svg>

                                <input
                                    v-model="buscar"
                                    type="search"
                                    class="fc-input rs-search-input"
                                    placeholder="Buscar medicamento o código..."
                                    aria-label="Buscar medicamento"
                                />
                            </div>

                            <select
                                v-model="filtro"
                                class="fc-input rs-filter-select"
                                aria-label="Estado de existencias"
                                @change="
                                    filtroCritico = false;
                                    filtroReposicion = false
                                "
                            >
                                <option value="todos">
                                    Todos los estados
                                </option>

                                <option
                                    v-for="e in [
                                        'agotado',
                                        'critico',
                                        'reposicion',
                                        'normal'
                                    ]"
                                    :key="e"
                                    :value="e"
                                >
                                    {{ etiquetas[e] }}
                                </option>
                            </select>

                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary"
                                @click="limpiarAlertas"
                            >
                                Limpiar filtros
                            </button>

                        </div>

                        <div class="rs-quick-filters">

                            <button
                                type="button"
                                :class="{
                                    active:
                                        filtro === 'todos' &&
                                        !filtroCritico &&
                                        !filtroReposicion
                                }"
                                @click="limpiarAlertas"
                            >
                                Todos
                                <span>{{ alertas.length }}</span>
                            </button>

                            <button
                                type="button"
                                :class="{ active: filtroCritico }"
                                @click="seleccionarIndicador('criticos')"
                            >
                                Críticos y agotados
                                <span>{{ criticos }}</span>
                            </button>

                            <button
                                type="button"
                                :class="{ active: filtroReposicion }"
                                @click="seleccionarIndicador('reposicion')"
                            >
                                Reposición disponible
                                <span>{{ reposicionesDisponibles }}</span>
                            </button>

                        </div>

                        <div class="fc-table-container rs-table-container">

                            <table class="fc-table rs-table">

                                <thead>
                                    <tr>
                                        <th>Medicamento</th>
                                        <th>Stock mínimo</th>
                                        <th>Bodega</th>
                                        <th>{{ nombreSalida }}</th>
                                        <th>Total útil</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <tr
                                        v-for="a in alertasPaginadas"
                                        :key="a.medicamento_id"
                                    >
                                        <td>
    <div class="rs-medicamento-cell">
        <div class="rs-medicamento-icon">
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <rect
                    x="7"
                    y="3"
                    width="10"
                    height="18"
                    rx="5"
                    transform="rotate(-45 12 12)"
                />
                <path d="M8.5 15.5l7-7" />
            </svg>
        </div>

        <div class="rs-medicamento-info">
            <strong class="rs-medication-name">
                {{ a.nombre }}
            </strong>

            <small class="rs-presentation">
                {{ textoPresentacion(a) }}
            </small>

            <small class="rs-medicamento-codigo">
                {{ a.codigo }}
            </small>
        </div>
    </div>
</td>

                                        <td>
                                            {{ formatearNumero(a.stock_minimo) }}
                                        </td>

                                        <td>
                                            {{ formatearNumero(a.stock_bodega) }}
                                        </td>

                                        <td>
                                            {{ formatearNumero(a.stock_salida) }}
                                        </td>

                                        <td>
                                            <strong class="rs-quantity">
                                                {{ formatearNumero(a.stock_total) }}
                                            </strong>
                                        </td>

                                        <td>
                                            <span
                                                class="rs-status"
                                                :class="claseEstado(a.estado)"
                                            >
                                                <i></i>
                                                {{ etiquetas[a.estado] || a.estado }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="rs-row-actions">

                                                <button
                                                    v-if="a.cantidad_reponer > 0"
                                                    type="button"
                                                    class="fc-btn fc-btn-primary rs-small-btn"
                                                    @click="abrirReposicion(a)"
                                                >
                                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                                        <path :d="iconos.reposicion" />
                                                    </svg>

                                                    Reponer {{ a.cantidad_reponer }}
                                                </button>

                                                <Link
                                                    v-if="a.cantidad_comprar > 0"
                                                    href="/ordenes-compra"
                                                    class="fc-btn fc-btn-secondary rs-small-btn"
                                                >
                                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                                        <path :d="iconos.compra" />
                                                    </svg>

                                                    Comprar {{ a.cantidad_comprar }}
                                                </Link>

                                                <span
                                                    v-if="
                                                        !a.cantidad_reponer &&
                                                        !a.cantidad_comprar
                                                    "
                                                    class="rs-muted"
                                                >
                                                    —
                                                </span>

                                            </div>
                                        </td>
                                    </tr>

                                    <tr v-if="!visibles.length">
                                        <td colspan="7">
                                            <div class="rs-empty">
                                                <svg class="rs-icon" viewBox="0 0 24 24">
                                                    <path :d="iconos.buscar" />
                                                </svg>

                                                <strong>
                                                    No se encontraron medicamentos
                                                </strong>

                                                <span>
                                                    Prueba modificando los filtros de búsqueda.
                                                </span>
                                            </div>
                                        </td>
                                    </tr>

                                </tbody>
                            </table>

                        </div>

                        <footer class="rs-pagination-footer">
                            <span>
                                Mostrando {{ alertasPaginadas.length }}
                                de {{ visibles.length }} resultados
                            </span>

                            <div class="rs-pagination">
                                <button
                                    type="button"
                                    class="fc-btn fc-btn-secondary rs-icon-btn"
                                    :disabled="paginaAlertas <= 1"
                                    aria-label="Página anterior"
                                    @click="paginaAlertas--"
                                >
                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                        <path :d="iconos.izquierda" />
                                    </svg>
                                </button>

                                <strong>
                                    {{ paginaAlertas }} / {{ totalPaginasAlertas }}
                                </strong>

                                <button
                                    type="button"
                                    class="fc-btn fc-btn-secondary rs-icon-btn"
                                    :disabled="paginaAlertas >= totalPaginasAlertas"
                                    aria-label="Página siguiente"
                                    @click="paginaAlertas++"
                                >
                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                        <path :d="iconos.derecha" />
                                    </svg>
                                </button>
                            </div>
                        </footer>

                    </div>
                </section>

                <!-- CONTEO FÍSICO -->

                <section
                    v-if="tab === 'conteo'"
                    class="fc-card rs-panel"
                >
                    <header class="rs-panel-header">

                        <div class="rs-header-icon">
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="iconos.documento" />
                            </svg>
                        </div>

                        <div class="rs-header-text">
                            <h2 class="fc-section-title">
                                Registrar diferencia de inventario
                            </h2>

                            <p class="fc-description">
                                Registra el resultado del conteo físico
                                de medicamentos.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="fc-btn fc-btn-secondary rs-icon-btn"
                            aria-label="Cerrar formulario"
                            :disabled="conteo.processing"
                            @click="cancelarConteo"
                        >
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="iconos.cerrar" />
                            </svg>
                        </button>

                    </header>

                    <form
                        class="rs-panel-body rs-form"
                        @submit.prevent="registrar"
                    >

                        <div class="rs-notice rs-notice-warning">
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="iconos.seguridad" />
                            </svg>

                            <div>
                                <strong>
                                    Solicitud sujeta a autorización
                                </strong>

                                <p>
                                    El conteo físico no modifica el stock
                                    del sistema hasta que la solicitud sea
                                    aprobada por un usuario autorizado.
                                </p>
                            </div>
                        </div>

                        <div class="fc-form-grid rs-form-grid">

                            <div class="fc-form-full rs-form-section">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.caja" />
                                </svg>

                                <div>
                                    <h3>Medicamento y ubicación</h3>
                                    <p>Identifica las existencias verificadas.</p>
                                </div>
                            </div>

                            <div>
                                <label for="rs-lote" class="fc-label">
                                    Medicamento y lote *
                                </label>

                                <select
                                    id="rs-lote"
                                    v-model="conteo.lote_id"
                                    class="fc-input"
                                    required
                                >
                                    <option value="">
                                        Seleccionar lote
                                    </option>

                                    <option
                                        v-for="l in lotes"
                                        :key="l.id"
                                        :value="l.id"
                                    >
                                        {{ l.medicamento?.nombre }}
                                        {{ textoPresentacion(l.medicamento)
                                            ? ' · ' + textoPresentacion(l.medicamento)
                                            : '' }}
                                        — {{ l.codigo_interno || l.numero_lote }}
                                    </option>
                                </select>

                                <p
                                    v-if="conteo.errors.lote_id"
                                    class="fc-error-message"
                                >
                                    {{ conteo.errors.lote_id }}
                                </p>
                            </div>

                            <div>
                                <label for="rs-ubicacion" class="fc-label">
                                    Ubicación *
                                </label>

                                <select
                                    id="rs-ubicacion"
                                    v-model="conteo.ubicacion_id"
                                    class="fc-input"
                                    required
                                >
                                    <option value="">
                                        Seleccionar ubicación
                                    </option>

                                    <option
                                        v-for="u in ubicacionesConteo"
                                        :key="u.id"
                                        :value="u.id"
                                    >
                                        {{ u.nombre || u.codigo }}
                                    </option>
                                </select>

                                <p
                                    v-if="conteo.errors.ubicacion_id"
                                    class="fc-error-message"
                                >
                                    {{ conteo.errors.ubicacion_id }}
                                </p>
                            </div>

                            <div
                                v-if="lote"
                                class="fc-form-full rs-medication-detail"
                            >
                                <div class="rs-header-icon">
                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                        <path :d="iconos.caja" />
                                    </svg>
                                </div>

                                <div>
                                    <strong>
                                        {{ lote.medicamento?.nombre }}
                                    </strong>

                                    <small>
                                        {{ textoPresentacion(lote.medicamento) }}
                                    </small>

                                    <small>
                                        Lote: {{ lote.numero_lote }}
                                    </small>
                                </div>
                            </div>

                            <div class="fc-form-full rs-form-section">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.grafico" />
                                </svg>

                                <div>
                                    <h3>Verificación de existencias</h3>

                                    <p>
                                        Compara el stock registrado
                                        con el conteo físico.
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label for="rs-stock-fisico" class="fc-label">
                                    Stock físico *
                                </label>

                                <input
                                    id="rs-stock-fisico"
                                    v-model.number="conteo.stock_fisico"
                                    type="number"
                                    class="fc-input"
                                    min="0"
                                    max="4294967295"
                                    step="1"
                                    placeholder="Cantidad contabilizada"
                                    required
                                />

                                <p
                                    v-if="conteo.errors.stock_fisico"
                                    class="fc-error-message"
                                >
                                    {{ conteo.errors.stock_fisico }}
                                </p>
                            </div>

                            <div class="rs-stock-system">
                                <span>Stock registrado en el sistema</span>

                                <strong>
                                    {{ conteo.lote_id && conteo.ubicacion_id
                                        ? formatearNumero(stockSistema)
                                        : '—' }}
                                </strong>

                                <small>Unidades registradas</small>
                            </div>

                            <div
                                v-if="conteo.lote_id && conteo.ubicacion_id"
                                class="fc-form-full rs-comparison"
                            >
                                <article>
                                    <span>Stock del sistema</span>

                                    <strong>
                                        {{ formatearNumero(stockSistema) }}
                                    </strong>
                                </article>

                                <article>
                                    <span>Stock físico</span>

                                    <strong>
                                        {{ conteo.stock_fisico === ''
                                            ? '—'
                                            : formatearNumero(conteo.stock_fisico) }}
                                    </strong>
                                </article>

                                <article
                                    :class="{
                                        'rs-difference-negative':
                                            conteo.stock_fisico !== '' &&
                                            diferencia < 0,
                                        'rs-difference-positive':
                                            conteo.stock_fisico !== '' &&
                                            diferencia > 0
                                    }"
                                >
                                    <span>Diferencia detectada</span>

                                    <strong>
                                        {{ conteo.stock_fisico === ''
                                            ? '—'
                                            : (diferencia > 0 ? '+' : '') +
                                                formatearNumero(diferencia) }}
                                    </strong>

                                    <small v-if="conteo.stock_fisico !== ''">
                                        {{ diferencia < 0
                                            ? 'Faltante de unidades'
                                            : diferencia > 0
                                                ? 'Excedente de unidades'
                                                : 'Sin diferencias' }}
                                    </small>
                                </article>
                            </div>

                            <div class="fc-form-full rs-form-section">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.documento" />
                                </svg>

                                <div>
                                    <h3>Justificación del conteo</h3>

                                    <p>
                                        Registra los antecedentes de la solicitud.
                                    </p>
                                </div>
                            </div>

                            <div class="fc-form-full">
                                <label for="rs-motivo" class="fc-label">
                                    Motivo *
                                </label>

                                <input
                                    id="rs-motivo"
                                    v-model="conteo.motivo"
                                    class="fc-input"
                                    maxlength="255"
                                    placeholder="Ejemplo: Diferencia detectada durante inventario"
                                    required
                                />

                                <p
                                    v-if="conteo.errors.motivo"
                                    class="fc-error-message"
                                >
                                    {{ conteo.errors.motivo }}
                                </p>
                            </div>

                            <div class="fc-form-full">
                                <label for="rs-observaciones" class="fc-label">
                                    Observaciones
                                </label>

                                <textarea
                                    id="rs-observaciones"
                                    v-model="conteo.observaciones"
                                    class="fc-input"
                                    maxlength="2000"
                                    placeholder="Información adicional del conteo físico..."
                                ></textarea>

                                <div class="rs-character-count">
                                    {{ conteo.observaciones.length }}/2000
                                </div>

                                <p
                                    v-if="conteo.errors.observaciones"
                                    class="fc-error-message"
                                >
                                    {{ conteo.errors.observaciones }}
                                </p>
                            </div>

                            <div
                                v-if="Object.keys(conteo.errors).length"
                                class="fc-form-full rs-error-box"
                                role="alert"
                            >
                                <strong>
                                    No se pudo registrar la solicitud.
                                </strong>

                                <p
                                    v-for="(error, k) in conteo.errors"
                                    :key="k"
                                >
                                    {{ error }}
                                </p>
                            </div>

                        </div>

                        <div class="fc-form-actions rs-form-actions">

                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary"
                                :disabled="conteo.processing"
                                @click="limpiarConteo"
                            >
                                Limpiar
                            </button>

                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary"
                                :disabled="conteo.processing"
                                @click="cancelarConteo"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="fc-btn fc-btn-primary"
                                :disabled="!conteoValido || conteo.processing"
                            >
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.check" />
                                </svg>

                                {{ conteo.processing
                                    ? 'Registrando...'
                                    : 'Registrar solicitud' }}
                            </button>

                        </div>
                    </form>
                </section>

                <!-- HISTORIAL DE AJUSTES -->

                <section
                    v-if="tab === 'historial'"
                    class="fc-card rs-panel"
                >
                    <header class="rs-panel-header">

                        <div class="rs-header-icon">
                            <svg class="rs-icon" viewBox="0 0 24 24">
                                <path :d="iconos.historial" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="fc-section-title">
                                Historial de ajustes
                            </h2>

                            <p class="fc-description">
                                Consulta las solicitudes de ajuste,
                                sus responsables y resoluciones.
                            </p>
                        </div>

                    </header>

                    <div class="rs-panel-body">

                        <div class="rs-filters">

                            <div class="rs-search">
                                <svg
                                    class="rs-icon rs-search-icon"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path :d="iconos.buscar" />
                                </svg>

                                <input
                                    v-model="buscarAjuste"
                                    type="search"
                                    class="fc-input rs-search-input"
                                    placeholder="Buscar código, medicamento o lote..."
                                    aria-label="Buscar ajuste"
                                />
                            </div>

                            <select
                                v-model="filtroAjuste"
                                class="fc-input rs-filter-select"
                                aria-label="Estado del ajuste"
                            >
                                <option value="todos">
                                    Todos los estados
                                </option>

                                <option value="pendiente">
                                    Pendientes
                                </option>

                                <option value="aprobado">
                                    Aprobados
                                </option>

                                <option value="rechazado">
                                    Rechazados
                                </option>
                            </select>

                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary"
                                @click="limpiarAjustes"
                            >
                                Limpiar filtros
                            </button>

                        </div>

                        <div class="rs-quick-filters">

                            <button
                                type="button"
                                :class="{ active: filtroAjuste === 'todos' }"
                                @click="limpiarAjustes"
                            >
                                Todos
                                <span>{{ ajustes.length }}</span>
                            </button>

                            <button
                                v-for="item in distribucionAjustes"
                                :key="item.estado"
                                type="button"
                                :class="{
                                    active: filtroAjuste === item.estado
                                }"
                                @click="filtrarAjuste(item.estado)"
                            >
                                {{ item.nombre }}
                                <span>{{ item.cantidad }}</span>
                            </button>

                        </div>

                        <div class="fc-table-container rs-table-container">

                            <table class="fc-table rs-table rs-history-table">

                                <thead>
                                    <tr>
                                        <th>Código / Fecha</th>
                                        <th>Medicamento / Ubicación</th>
                                        <th>Sistema</th>
                                        <th>Físico</th>
                                        <th>Diferencia</th>
                                        <th>Motivo / Responsables</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <tr
                                        v-for="a in ajustesPaginados"
                                        :key="a.id"
                                    >
                                        <td>
                                            <span class="rs-code">
                                                {{ a.codigo_interno }}
                                            </span>

                                            <small class="rs-muted rs-nowrap">
                                                {{ formatearFecha(a.created_at) }}
                                            </small>
                                        </td>

                                        <td>
                                            <strong class="rs-medication-name">
                                                {{ a.lote?.medicamento?.nombre }}
                                            </strong>

                                            <small class="rs-presentation">
                                                {{ textoPresentacion(a.lote?.medicamento) }}
                                            </small>

                                            <small
                                                v-if="a.lote?.codigo_interno"
                                                class="rs-muted"
                                            >
                                                {{ a.lote.codigo_interno }}
                                            </small>

                                            <small class="rs-muted">
                                                Lote: {{ a.lote?.numero_lote }}
                                            </small>

                                            <small class="rs-location">
                                                {{ a.ubicacion?.nombre ||
                                                    a.ubicacion?.codigo }}
                                            </small>
                                        </td>

                                        <td>
                                            {{ formatearNumero(a.stock_sistema) }}
                                        </td>

                                        <td>
                                            {{ formatearNumero(a.stock_fisico) }}
                                        </td>

                                        <td>
                                            <span
                                                class="rs-status"
                                                :class="Number(a.diferencia) < 0
                                                    ? 'rs-danger'
                                                    : Number(a.diferencia) > 0
                                                        ? 'rs-success'
                                                        : 'rs-neutral'"
                                            >
                                                {{ Number(a.diferencia) > 0 ? '+' : '' }}
                                                {{ formatearNumero(a.diferencia) }}
                                            </span>
                                        </td>

                                        <td class="rs-reason">

                                            <strong>{{ a.motivo }}</strong>

                                            <small
                                                v-if="a.observaciones"
                                                class="rs-muted"
                                            >
                                                {{ a.observaciones }}
                                            </small>

                                            <small class="rs-muted">
                                                Solicitante:
                                                {{ a.usuario?.name ||
                                                    a.usuario?.nombre ||
                                                    '—' }}
                                            </small>

                                            <div
                                                v-if="a.autorizador"
                                                class="rs-resolution-detail"
                                            >
                                                <small>
                                                    Resolución:
                                                    {{ a.autorizador.name ||
                                                        a.autorizador.nombre }}
                                                </small>

                                                <small>
                                                    {{ a.motivo_resolucion }}
                                                </small>
                                            </div>

                                        </td>

                                        <td>
                                            <span
                                                class="rs-status"
                                                :class="claseEstado(a.estado)"
                                            >
                                                <i></i>
                                                {{ etiquetas[a.estado] || a.estado }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="rs-row-actions">

                                                <template
                                                    v-if="
                                                        a.estado === 'pendiente' &&
                                                        puedeAutorizar
                                                    "
                                                >
                                                    <button
                                                        v-if="a.ubicacion?.tipo !== 'carro_paro'"
                                                        type="button"
                                                        class="fc-btn rs-approve-btn rs-small-btn"
                                                        @click="abrirResolucion(a, true)"
                                                    >
                                                        <svg class="rs-icon" viewBox="0 0 24 24">
                                                            <path :d="iconos.check" />
                                                        </svg>

                                                        Aprobar
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="fc-btn rs-reject-btn rs-small-btn"
                                                        @click="abrirResolucion(a, false)"
                                                    >
                                                        <svg class="rs-icon" viewBox="0 0 24 24">
                                                            <path :d="iconos.cerrar" />
                                                        </svg>

                                                        Rechazar
                                                    </button>
                                                </template>

                                                <span v-else class="rs-muted">
                                                    —
                                                </span>

                                            </div>
                                        </td>
                                    </tr>

                                    <tr v-if="!ajustesVisibles.length">
                                        <td colspan="8">
                                            <div class="rs-empty">
                                                <svg class="rs-icon" viewBox="0 0 24 24">
                                                    <path :d="iconos.historial" />
                                                </svg>

                                                <strong>
                                                    No se encontraron ajustes
                                                </strong>

                                                <span>
                                                    Las solicitudes registradas
                                                    aparecerán en este historial.
                                                </span>
                                            </div>
                                        </td>
                                    </tr>

                                </tbody>
                            </table>

                        </div>

                        <footer class="rs-pagination-footer">
                            <span>
                                Mostrando {{ ajustesPaginados.length }}
                                de {{ ajustesVisibles.length }} resultados
                            </span>

                            <div class="rs-pagination">

                                <button
                                    type="button"
                                    class="fc-btn fc-btn-secondary rs-icon-btn"
                                    :disabled="paginaAjustes <= 1"
                                    aria-label="Página anterior"
                                    @click="paginaAjustes--"
                                >
                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                        <path :d="iconos.izquierda" />
                                    </svg>
                                </button>

                                <strong>
                                    {{ paginaAjustes }} / {{ totalPaginasAjustes }}
                                </strong>

                                <button
                                    type="button"
                                    class="fc-btn fc-btn-secondary rs-icon-btn"
                                    :disabled="paginaAjustes >= totalPaginasAjustes"
                                    aria-label="Página siguiente"
                                    @click="paginaAjustes++"
                                >
                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                        <path :d="iconos.derecha" />
                                    </svg>
                                </button>

                            </div>
                        </footer>

                    </div>
                </section>

            </div>

            <!-- MODAL DE REPOSICIÓN -->

            <Transition name="rs-modal">

                <div
                    v-if="seleccionado"
                    class="rs-overlay"
                    @click.self="cerrarReposicion"
                    @keydown.esc="cerrarReposicion"
                >
                    <section
                        class="rs-dialog"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="rs-reposicion-title"
                    >
                        <header class="rs-panel-header">

                            <div class="rs-header-icon">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.reposicion" />
                                </svg>
                            </div>

                            <div class="rs-header-text">
                                <h2
                                    id="rs-reposicion-title"
                                    class="fc-section-title"
                                >
                                    Reposición interna
                                </h2>

                                <p class="fc-description">
                                    Traslado de existencias desde bodega
                                </p>
                            </div>

                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary rs-icon-btn"
                                aria-label="Cerrar"
                                :disabled="reposicion.processing"
                                @click="cerrarReposicion"
                            >
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.cerrar" />
                                </svg>
                            </button>

                        </header>

                        <form
                            class="rs-dialog-body"
                            @submit.prevent="reponer"
                        >

                            <div class="rs-medication-detail">

                                <div class="rs-header-icon">
                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                        <path :d="iconos.caja" />
                                    </svg>
                                </div>

                                <div>
                                    <strong>{{ seleccionado.nombre }}</strong>

                                    <small>
                                        {{ textoPresentacion(seleccionado) }}
                                    </small>

                                    <small>{{ seleccionado.codigo }}</small>
                                </div>

                            </div>

                            <div class="rs-replenishment-stock">

                                <article>
                                    <span>Bodega disponible</span>

                                    <strong>
                                        {{ formatearNumero(seleccionado.stock_bodega) }}
                                    </strong>

                                    <small>Unidades</small>
                                </article>

                                <article>
                                    <span>{{ nombreSalida }}</span>

                                    <strong>
                                        {{ formatearNumero(seleccionado.stock_salida) }}
                                    </strong>

                                    <small>Unidades actuales</small>
                                </article>

                            </div>

                            <div>
                                <label for="rs-cantidad" class="fc-label">
                                    Cantidad a reponer *
                                </label>

                                <input
                                    id="rs-cantidad"
                                    v-model.number="reposicion.cantidad"
                                    type="number"
                                    class="fc-input"
                                    min="1"
                                    step="1"
                                    :max="Math.min(
                                        seleccionado.stock_bodega,
                                        1000000
                                    )"
                                    required
                                />

                                <p
                                    v-if="reposicion.errors.cantidad"
                                    class="fc-error-message"
                                >
                                    {{ reposicion.errors.cantidad }}
                                </p>

                                <p
                                    v-else-if="
                                        Number(reposicion.cantidad) >
                                        Number(seleccionado.stock_bodega)
                                    "
                                    class="fc-error-message"
                                >
                                    La cantidad supera el stock disponible.
                                </p>
                            </div>

                            <div
                                v-if="reposicionValida"
                                class="rs-preview"
                            >
                                <h3>Resultado de la reposición</h3>

                                <div class="rs-preview-grid">

                                    <div>
                                        <span>Bodega</span>

                                        <strong>
                                            {{ seleccionado.stock_bodega }}
                                            →
                                            {{ Number(seleccionado.stock_bodega) -
                                                Number(reposicion.cantidad) }}
                                        </strong>
                                    </div>

                                    <div>
                                        <span>{{ nombreSalida }}</span>

                                        <strong>
                                            {{ seleccionado.stock_salida }}
                                            →
                                            {{ Number(seleccionado.stock_salida) +
                                                Number(reposicion.cantidad) }}
                                        </strong>
                                    </div>

                                </div>
                            </div>

                            <div class="rs-notice">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.seguridad" />
                                </svg>

                                <p>
                                    La reposición utiliza lotes vigentes
                                    mediante FEFO y no modifica el stock
                                    total del medicamento.
                                </p>
                            </div>

                            <div
                                v-if="Object.keys(reposicion.errors).length"
                                class="rs-error-box"
                                role="alert"
                            >
                                <p
                                    v-for="(error, k) in reposicion.errors"
                                    :key="k"
                                >
                                    {{ error }}
                                </p>
                            </div>

                            <div class="rs-form-actions">

                                <button
                                    type="button"
                                    class="fc-btn fc-btn-secondary"
                                    :disabled="reposicion.processing"
                                    @click="cerrarReposicion"
                                >
                                    Cancelar
                                </button>

                                <button
                                    type="submit"
                                    class="fc-btn fc-btn-primary"
                                    :disabled="
                                        !reposicionValida ||
                                        reposicion.processing
                                    "
                                >
                                    {{ reposicion.processing
                                        ? 'Procesando...'
                                        : 'Confirmar reposición' }}
                                </button>

                            </div>

                        </form>
                    </section>
                </div>

            </Transition>

            <!-- MODAL DE AUTORIZACIÓN -->

            <Transition name="rs-modal">

                <div
                    v-if="ajusteActivo"
                    class="rs-overlay"
                    @click.self="cerrarResolucion"
                    @keydown.esc="cerrarResolucion"
                >
                    <section
                        class="rs-dialog"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="rs-resolucion-title"
                    >
                        <header class="rs-panel-header">

                            <div class="rs-header-icon">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="resolucion.aprobar
                                        ? iconos.seguridad
                                        : iconos.cerrar"
                                    />
                                </svg>
                            </div>

                            <div class="rs-header-text">

                                <h2
                                    id="rs-resolucion-title"
                                    class="fc-section-title"
                                >
                                    {{ resolucion.aprobar
                                        ? 'Aprobar ajuste'
                                        : 'Rechazar ajuste' }}
                                </h2>

                                <p class="fc-description">
                                    {{ ajusteActivo.codigo_interno }}
                                </p>

                            </div>

                            <button
                                type="button"
                                class="fc-btn fc-btn-secondary rs-icon-btn"
                                aria-label="Cerrar"
                                :disabled="resolucion.processing"
                                @click="cerrarResolucion"
                            >
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.cerrar" />
                                </svg>
                            </button>

                        </header>

                        <form
                            class="rs-dialog-body"
                            @submit.prevent="resolver"
                        >

                            <div class="rs-medication-detail">

                                <div class="rs-header-icon">
                                    <svg class="rs-icon" viewBox="0 0 24 24">
                                        <path :d="iconos.documento" />
                                    </svg>
                                </div>

                                <div>
                                    <strong>
                                        {{ ajusteActivo.lote?.medicamento?.nombre }}
                                    </strong>

                                    <small>
                                        {{ textoPresentacion(
                                            ajusteActivo.lote?.medicamento
                                        ) }}
                                    </small>

                                    <small>
                                        {{ ajusteActivo.ubicacion?.nombre ||
                                            ajusteActivo.ubicacion?.codigo }}
                                    </small>
                                </div>

                            </div>

                            <div class="rs-comparison rs-modal-comparison">

                                <article>
                                    <span>Sistema</span>

                                    <strong>
                                        {{ formatearNumero(
                                            ajusteActivo.stock_sistema
                                        ) }}
                                    </strong>
                                </article>

                                <article>
                                    <span>Físico</span>

                                    <strong>
                                        {{ formatearNumero(
                                            ajusteActivo.stock_fisico
                                        ) }}
                                    </strong>
                                </article>

                                <article
                                    :class="Number(ajusteActivo.diferencia) < 0
                                        ? 'rs-difference-negative'
                                        : Number(ajusteActivo.diferencia) > 0
                                            ? 'rs-difference-positive'
                                            : ''"
                                >
                                    <span>Diferencia</span>

                                    <strong>
                                        {{ Number(ajusteActivo.diferencia) > 0
                                            ? '+'
                                            : '' }}
                                        {{ formatearNumero(
                                            ajusteActivo.diferencia
                                        ) }}
                                    </strong>
                                </article>

                            </div>

                            <div class="rs-notice rs-notice-warning">
                                <svg class="rs-icon" viewBox="0 0 24 24">
                                    <path :d="iconos.alerta" />
                                </svg>

                                <p>
                                    {{ resolucion.aprobar
                                        ? 'Al aprobar la solicitud, se aplicará el ajuste correspondiente al inventario.'
                                        : 'Al rechazar la solicitud, el ajuste no será aplicado al inventario.' }}
                                </p>
                            </div>

                            <div>
                                <label for="rs-resolucion" class="fc-label">
                                    Motivo de resolución *
                                </label>

                                <textarea
                                    id="rs-resolucion"
                                    v-model="resolucion.motivo_resolucion"
                                    class="fc-input"
                                    maxlength="2000"
                                    placeholder="Justifica la resolución de esta solicitud..."
                                    required
                                ></textarea>

                                <div class="rs-character-count">
                                    {{ resolucion.motivo_resolucion.length }}/2000
                                </div>
                            </div>

                            <div
                                v-if="Object.keys(resolucion.errors).length"
                                class="rs-error-box"
                                role="alert"
                            >
                                <p
                                    v-for="(error, k) in resolucion.errors"
                                    :key="k"
                                >
                                    {{ error }}
                                </p>
                            </div>

                            <div class="rs-form-actions">

                                <button
                                    type="button"
                                    class="fc-btn fc-btn-secondary"
                                    :disabled="resolucion.processing"
                                    @click="cerrarResolucion"
                                >
                                    Cancelar
                                </button>

                                <button
                                    type="submit"
                                    class="fc-btn"
                                    :class="resolucion.aprobar
                                        ? 'rs-approve-btn'
                                        : 'rs-reject-btn'"
                                    :disabled="
                                        !resolucion.motivo_resolucion.trim() ||
                                        resolucion.processing
                                    "
                                >
                                    {{ resolucion.processing
                                        ? 'Procesando...'
                                        : resolucion.aprobar
                                            ? 'Confirmar aprobación'
                                            : 'Confirmar rechazo' }}
                                </button>

                            </div>

                        </form>
                    </section>
                </div>

            </Transition>

        </div>
    </FarmaLayout>
</template>

<style scoped>
.rs-page {
    display: flex;
    flex-direction: column;
    gap: 18px;
    min-width: 0;
    color: var(--fc-text);
    container-type: inline-size;
}

.rs-icon {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* ENCABEZADO */

.rs-hero {
    display: flex;
    flex-direction: column;
    align-items: stretch;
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

.rs-hero-top,
.rs-hero-main {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    width: 100%;
    align-self: stretch;
}

.rs-hero-top {
    flex-wrap: wrap;
}

.rs-hero-top .fc-btn-navegacion {
    margin-left: auto;
}

.rs-entorno {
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
    margin: 0;
}

.rs-entorno i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--fc-accent);
}

.rs-hero-content {
    flex: 1;
    min-width: 0;
}

.rs-breadcrumb {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    color: var(--fc-accent);
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 10px;
}

.rs-hero .fc-title {
    margin: 0 0 10px;
}

.rs-hero .fc-description {
    max-width: 760px;
    line-height: 1.7;
}

.rs-hero .fc-btn-accion-principal {
    width: 280px;
    max-width: 100%;
    margin-top: 18px;
}

.rs-hero-art {
    flex: 0 0 210px;
}

.rs-hero-art svg {
    display: block;
    width: 100%;
    height: auto;
}

/* MENSAJES */

.rs-flash {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
    background: var(--fc-success-light);
    color: var(--fc-success);
    border: 1px solid var(--fc-success-border);
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
}

/* INDICADORES */

.rs-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.rs-stat {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 10px;
    min-width: 0;
    min-height: 132px;
    padding: 16px;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    text-align: left;
    text-decoration: none;
    color: var(--fc-primary);
}

.rs-stat-interactive {
    cursor: pointer;
    transition:
        background .18s ease,
        border-color .18s ease,
        transform .18s ease;
}

.rs-stat-interactive:hover:not(:disabled) {
    border-color: var(--fc-accent);
    transform: translateY(-2px);
}

.rs-stat-active {
    border-color: var(--fc-accent);
    background: var(--fc-light);
}

.rs-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.rs-stat .fc-stat-label {
    font-size: 12px;
    font-weight: 700;
    color: var(--fc-text);
    line-height: 1.5;
}

.rs-stat-icon {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.rs-stat .fc-stat-value {
    color: var(--fc-primary);
    font-size: calc(30px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.2;
}

.rs-stat .fc-stat-description {
    font-size: 11px;
    line-height: 1.5;
    color: var(--fc-muted);
}

.rs-kpi-danger .rs-stat-icon {
    background: var(--fc-danger-light);
    color: var(--fc-danger);
}

.rs-kpi-danger .fc-stat-value {
    color: var(--fc-danger);
}

.rs-kpi-success .rs-stat-icon {
    background: var(--fc-success-light);
    color: var(--fc-success);
}

.rs-kpi-success .fc-stat-value {
    color: var(--fc-success);
}

.rs-kpi-warning .rs-stat-icon {
    background: var(--fc-warning-light);
    color: var(--fc-warning);
}

.rs-kpi-warning .fc-stat-value {
    color: var(--fc-warning);
}

/* ENCABEZADOS DE TARJETAS */

.rs-header-icon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    background: var(--fc-light);
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

.rs-header-text {
    flex: 1;
    min-width: 0;
}

.rs-panel {
    padding: 0;
    overflow: hidden;
    min-width: 0;
}

.rs-panel-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 20px;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        var(--fc-white)
    );
    border-bottom: 1px solid var(--fc-border);
}

.rs-panel-header .rs-header-icon {
    background: var(--fc-white);
}

.rs-panel-header .fc-description,
.rs-chart-header .fc-description {
    margin-top: 4px;
    font-size: 12px;
}

.rs-panel-body {
    padding: 20px;
    min-width: 0;
}

/* GRÁFICOS */
/* GRÁFICOS */

.rs-analytics {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.rs-chart-card {
    display: flex;
    flex-direction: column;
    min-width: 0;
    padding: 16px;
}

.rs-chart-header {
    display: flex;
    align-items: center;
    gap: 10px;
}

.rs-chart-header .fc-section-title {
    font-size: 14px;
}

.rs-chart-header .fc-description {
    font-size: 11px;
}

.rs-donut-layout {
    display: grid;
    grid-template-columns: 120px minmax(0, 1fr);
    align-items: center;
    justify-content: center;
    gap: 14px;
    padding: 16px 0;
    flex: 1;
}

.rs-donut {
    display: grid;
    place-items: center;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    margin: auto;
}

.rs-donut-center {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 88px;
    height: 88px;
    border-radius: 50%;
    background: var(--fc-white);
}

.rs-donut-center strong {
    color: var(--fc-primary);
    font-size: 25px;
    font-weight: 800;
    line-height: 1.2;
}

.rs-donut-center span {
    font-size: 10px;
    color: var(--fc-muted);
}

.rs-legend {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
    width: 100%;
    max-width: 260px;
}

.rs-legend-row {
    display: grid;
    grid-template-columns: 9px minmax(0, 1fr) auto 38px;
    align-items: center;
    gap: 6px;
    padding: 7px 5px;
    border: 1px solid transparent;
    border-radius: 6px;
    background: transparent;
    color: var(--fc-text);
    text-align: left;
    font-size: 11px;
    cursor: pointer;
}

.rs-legend-row i {
    width: 9px;
    height: 9px;
    border-radius: 3px;
}

.rs-legend-row strong {
    color: var(--fc-primary);
}

.rs-legend-row small {
    text-align: right;
    font-size: 10px;
    color: var(--fc-muted);
}

.rs-legend-row:hover,
.rs-legend-active {
    background: var(--fc-light);
    border-color: var(--fc-border);
}

.rs-chart-total {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 8px;
    margin: 12px 0 8px;
}

.rs-chart-total strong {
    font-size: 25px;
    font-weight: 800;
    color: var(--fc-primary);
}

.rs-chart-total span {
    color: var(--fc-muted);
    font-size: 11px;
}

.rs-bars {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding-bottom: 12px;
}

.rs-bar-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
    width: 100%;
    padding: 5px;
    background: transparent;
    border: 1px solid transparent;
    border-radius: 6px;
    text-align: left;
    cursor: pointer;
}

.rs-bar-item:hover,
.rs-bar-item.rs-legend-active {
    background: var(--fc-light);
    border-color: var(--fc-border);
}

.rs-bar-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    color: var(--fc-text);
    font-size: 11px;
}

.rs-bar-label strong {
    color: var(--fc-primary);
}

.rs-bar-label small {
    color: var(--fc-muted);
    font-weight: 400;
    font-size: 10px;
}

.rs-bar-track {
    height: 8px;
    border-radius: 5px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    overflow: hidden;
}

.rs-bar-fill {
    height: 100%;
    border-radius: 5px;
    transition: width .25s ease;
}

.rs-chart-footer {
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px solid var(--fc-border);
    color: var(--fc-muted);
    font-size: 10px;
    line-height: 1.5;
}

/* PESTAÑAS */

.rs-navigation {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.rs-tabs {
    display: flex;
    flex: 1;
    flex-wrap: wrap;
    gap: 5px;
    padding: 5px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: var(--fc-white);
}

.rs-tabs button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 1;
    gap: 8px;
    padding: 11px 13px;
    border: 1px solid transparent;
    border-radius: 6px;
    background: transparent;
    color: var(--fc-muted);
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
}

.rs-tabs button .rs-icon {
    width: 17px;
    height: 17px;
}

.rs-tabs button:hover,
.rs-tabs button.rs-tab-active {
    background: var(--fc-light);
    color: var(--fc-primary);
    border-color: var(--fc-border);
}

.rs-tab-count {
    display: inline-grid;
    place-items: center;
    min-width: 20px;
    height: 20px;
    padding: 0 5px;
    border-radius: 5px;
    background: var(--fc-warning-light);
    color: var(--fc-warning);
    font-size: 10px;
}

.rs-content {
    min-width: 0;
    scroll-margin-top: 20px;
}

/* AVISOS */

.rs-notice {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 13px 15px;
    margin-bottom: 16px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
    color: var(--fc-primary);
    font-size: 12px;
    line-height: 1.6;
}

.rs-notice strong {
    display: block;
    margin-bottom: 3px;
    font-size: 13px;
}

.rs-notice p {
    margin: 0;
    color: var(--fc-muted);
}

.rs-notice-warning {
    background: var(--fc-warning-light);
    border-color: var(--fc-warning-border);
    color: var(--fc-warning);
}

.rs-notice-warning p {
    color: var(--fc-warning);
}

/* BUSCADORES */

.rs-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
}

.rs-search {
    position: relative;
    flex: 1;
    min-width: 220px;
    max-width: 450px;
}

.rs-search-icon {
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

.rs-search input.rs-search-input {
    width: 100%;
    padding-left: 42px;
    box-sizing: border-box;
}

.rs-filter-select {
    width: 210px;
    max-width: 100%;
}

.rs-quick-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}

.rs-quick-filters button {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 11px;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: var(--fc-white);
    color: var(--fc-muted);
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
}

.rs-quick-filters button:hover,
.rs-quick-filters button.active {
    background: var(--fc-light);
    color: var(--fc-primary);
    border-color: var(--fc-accent);
}

.rs-quick-filters button span {
    padding: 2px 5px;
    border-radius: 4px;
    background: var(--fc-background);
    color: var(--fc-primary);
    font-size: 10px;
}

/* TABLAS */
.rs-medicamento-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 210px;
}

.rs-medicamento-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    min-width: 38px;
    flex-shrink: 0;
    border-radius: 9px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.rs-medicamento-icon svg {
    display: block;
    width: 19px;
    height: 19px;
    max-width: 19px;
    max-height: 19px;
    flex-shrink: 0;
}

.rs-medicamento-info {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 3px;
    min-width: 0;
}

.rs-medicamento-info .rs-medication-name {
    color: var(--fc-heading);
    font-size: 13px;
    font-weight: 700;
    line-height: 1.4;
}

.rs-medicamento-info .rs-presentation {
    margin: 0;
    color: var(--fc-muted);
    font-size: 11px;
    font-weight: 400;
    line-height: 1.4;
}

.rs-medicamento-codigo {
    display: block;
    color: var(--fc-accent);
    font-size: 11px;
    font-weight: 600;
    line-height: 1.4;
}

.rs-table-container {
    width: 100%;
    overflow-x: auto;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

.rs-table {
    width: 100%;
    min-width: 800px;
}

.rs-history-table {
    min-width: 1100px;
}

.rs-table th {
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.rs-table td {
    padding: 12px;
    vertical-align: middle;
    font-size: 12px;
}

.rs-table tbody tr:hover {
    background: var(--fc-background);
}

.rs-medication-name {
    display: block;
    color: var(--fc-heading);
    font-size: 13px;
    font-weight: 700;
}

.rs-muted,
.rs-presentation,
.rs-location {
    display: block;
    margin-top: 4px;
    font-size: 11px;
    line-height: 1.5;
}

.rs-muted {
    color: var(--fc-muted);
}

.rs-presentation {
    color: var(--fc-accent);
    font-weight: 600;
}

.rs-location {
    color: var(--fc-primary);
    font-weight: 600;
}

.rs-nowrap {
    white-space: nowrap;
}

.rs-code,
.rs-quantity {
    display: inline-flex;
    padding: 5px 8px;
    border-radius: 5px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.rs-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.rs-status i {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.rs-danger {
    background: var(--fc-danger-light);
    color: var(--fc-danger);
}

.rs-warning {
    background: var(--fc-warning-light);
    color: var(--fc-warning);
}

.rs-success {
    background: var(--fc-success-light);
    color: var(--fc-success);
}

.rs-neutral {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.rs-row-actions {
    display: flex;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 6px;
}

.rs-small-btn {
    min-height: 32px;
    padding: 7px 9px;
    font-size: 11px;
    white-space: nowrap;
}

.rs-small-btn .rs-icon {
    width: 14px;
    height: 14px;
}

.rs-approve-btn {
    background: var(--fc-success-light);
    border: 1px solid var(--fc-success-border);
    color: var(--fc-success);
}

.rs-reject-btn {
    background: var(--fc-danger-light);
    border: 1px solid var(--fc-danger-border);
    color: var(--fc-danger);
}

.rs-approve-btn:hover:not(:disabled),
.rs-reject-btn:hover:not(:disabled) {
    filter: brightness(.96);
}

.rs-reason {
    min-width: 175px;
    max-width: 260px;
    overflow-wrap: anywhere;
}

.rs-resolution-detail {
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 7px 9px;
    margin-top: 7px;
    border-left: 2px solid var(--fc-accent);
    background: var(--fc-background);
    color: var(--fc-muted);
    font-size: 11px;
}

.rs-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 32px 15px;
    text-align: center;
    color: var(--fc-muted);
}

.rs-empty .rs-icon {
    width: 34px;
    height: 34px;
    color: var(--fc-decoracion);
}

.rs-empty strong {
    color: var(--fc-primary);
    font-size: 14px;
}

.rs-empty span {
    font-size: 12px;
}

/* PAGINACIÓN */

.rs-pagination-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding-top: 15px;
    color: var(--fc-muted);
    font-size: 12px;
}

.rs-pagination {
    display: flex;
    align-items: center;
    gap: 10px;
}

.rs-pagination strong {
    color: var(--fc-primary);
    font-size: 12px;
}

.rs-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    min-width: 34px;
    min-height: 34px;
    padding: 6px;
}

/* FORMULARIO */

.rs-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.rs-form-grid > div {
    min-width: 0;
}

.rs-form-grid .fc-form-full {
    grid-column: 1 / -1;
}

.rs-form-section {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        var(--fc-white)
    );
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: var(--fc-primary);
}

.rs-form-section h3 {
    font-size: 14px;
    font-weight: 700;
    margin: 0;
}

.rs-form-section p {
    font-size: 12px;
    color: var(--fc-muted);
    margin-top: 3px;
}

.rs-form textarea,
.rs-dialog textarea {
    min-height: 90px;
    resize: vertical;
}

.rs-medication-detail {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
    color: var(--fc-primary);
}

.rs-medication-detail strong {
    display: block;
    font-size: 14px;
    font-weight: 700;
}

.rs-medication-detail small {
    display: block;
    color: var(--fc-muted);
    font-size: 12px;
    margin-top: 4px;
    line-height: 1.5;
}

.rs-stock-system {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 4px;
    padding: 12px 15px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
}

.rs-stock-system span {
    color: var(--fc-muted);
    font-size: 12px;
}

.rs-stock-system strong {
    color: var(--fc-primary);
    font-size: 25px;
    font-weight: 800;
}

.rs-stock-system small {
    color: var(--fc-muted);
    font-size: 11px;
}

.rs-comparison {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.rs-comparison article {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 16px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
    color: var(--fc-primary);
}

.rs-comparison article span {
    font-size: 12px;
    font-weight: 600;
}

.rs-comparison article strong {
    font-size: 28px;
    font-weight: 800;
}

.rs-comparison article small {
    font-size: 11px;
}

.rs-comparison article.rs-difference-negative {
    background: var(--fc-danger-light);
    border-color: var(--fc-danger-border);
    color: var(--fc-danger);
}

.rs-comparison article.rs-difference-positive {
    background: var(--fc-success-light);
    border-color: var(--fc-success-border);
    color: var(--fc-success);
}

.rs-character-count {
    margin-top: 5px;
    text-align: right;
    font-size: 11px;
    color: var(--fc-muted);
}

.rs-error-box {
    padding: 13px 15px;
    background: var(--fc-danger-light);
    color: var(--fc-danger);
    border: 1px solid var(--fc-danger-border);
    border-radius: 8px;
    font-size: 12px;
    line-height: 1.6;
}

.rs-form-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 18px;
    margin-top: 20px;
    border-top: 1px solid var(--fc-border);
}

/* VENTANAS DE CONFIRMACIÓN */

.rs-overlay {
    position: fixed;
    inset: 0;
    z-index: 100;
    display: grid;
    place-items: center;
    padding: 20px;
    background: rgba(15, 23, 42, .42);
    backdrop-filter: blur(3px);
}

.rs-dialog {
    width: min(100%, 550px);
    max-height: 90vh;
    overflow-y: auto;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    box-shadow: 0 15px 45px rgba(15, 23, 42, .15);
    color: var(--fc-text);
}

.rs-dialog-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 20px;
}

.rs-dialog-body .rs-notice,
.rs-dialog-body .rs-form-actions {
    margin: 0;
}

.rs-replenishment-stock {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.rs-replenishment-stock article {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 14px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
    color: var(--fc-primary);
}

.rs-replenishment-stock span {
    font-size: 12px;
    font-weight: 600;
}

.rs-replenishment-stock strong {
    font-size: 26px;
    font-weight: 800;
}

.rs-replenishment-stock small {
    color: var(--fc-muted);
    font-size: 11px;
}

.rs-preview {
    padding: 14px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.rs-preview h3 {
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 10px;
}

.rs-preview-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.rs-preview-grid > div {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 11px;
    background: var(--fc-white);
    border-radius: 6px;
}

.rs-preview-grid span {
    font-size: 11px;
    color: var(--fc-muted);
}

.rs-preview-grid strong {
    font-size: 21px;
    font-weight: 800;
}

.rs-modal-comparison {
    gap: 8px;
}

.rs-modal-comparison article {
    padding: 12px;
}

.rs-modal-comparison article strong {
    font-size: 22px;
}

/* TRANSICIONES Y ACCESIBILIDAD */

.rs-modal-enter-active,
.rs-modal-leave-active {
    transition: opacity .2s ease;
}

.rs-modal-enter-active .rs-dialog,
.rs-modal-leave-active .rs-dialog {
    transition: transform .2s ease;
}

.rs-modal-enter-from,
.rs-modal-leave-to {
    opacity: 0;
}

.rs-modal-enter-from .rs-dialog,
.rs-modal-leave-to .rs-dialog {
    transform: translateY(8px) scale(.98);
}

.rs-page button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.rs-page button:focus-visible,
.rs-page a:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

/* RESPONSIVE */

@container (max-width: 1050px) {
    .rs-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@container (max-width: 850px) {
    .rs-analytics {
        grid-template-columns: 1fr;
    }
}

@container (max-width: 650px) {
    .rs-hero {
        padding: 18px;
    }

    .rs-hero-main {
        display: block;
    }

    .rs-hero-art {
        display: none;
    }

    .rs-panel-header {
        padding: 15px;
    }

    .rs-panel-body {
        padding: 14px;
    }

    .rs-form-grid {
        grid-template-columns: 1fr;
    }

    .rs-search {
        flex: 1 1 100%;
        min-width: 0;
        max-width: none;
    }

    .rs-filter-select {
        width: 100%;
    }

    .rs-tabs {
        flex: 1 1 100%;
    }

    .rs-tabs button {
        flex: 1 1 100%;
        justify-content: flex-start;
    }

    .rs-inventory-link {
        width: 100%;
    }

    .rs-comparison {
        grid-template-columns: 1fr;
    }

    .rs-modal-comparison {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .rs-donut-layout {
        grid-template-columns: 1fr;
        justify-items: center;
    }

    .rs-legend {
        width: 100%;
    }
}

@container (max-width: 380px) {
    .rs-kpi-grid {
        grid-template-columns: 1fr;
    }

    .rs-form-actions .fc-btn {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .rs-overlay {
        padding: 10px;
    }

    .rs-dialog-body {
        padding: 14px;
    }

    .rs-dialog .rs-panel-header {
        padding: 14px;
    }

    .rs-modal-comparison article {
        padding: 8px;
    }

    .rs-modal-comparison article strong {
        font-size: 18px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .rs-page *,
    .rs-page *::before,
    .rs-page *::after {
        transition: none;
        scroll-behavior: auto;
    }
}
</style>