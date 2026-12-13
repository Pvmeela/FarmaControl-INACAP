<script setup>
import { computed, ref, nextTick, watch } from 'vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

// PROPIEDADES Y PERMISOS

const props = defineProps({
    medicamentos: {
        type: Array,
        default: () => [],
    },
})

const page = usePage()

const rolUsuario = computed(() => page.props.auth?.user?.rol ?? '')

const puedeAdministrarMedicamentos = computed(() =>
    ['Administrador', 'Quimico Farmaceutico'].includes(rolUsuario.value)
)

const nombreEntorno = computed(() =>
    page.props.entorno === 'cesfam'
        ? 'Farmacia asistencial · CESFAM'
        : 'Farmacia privada'
)

// ESTADOS DEL MÓDULO

const mostrarFormulario = ref(false)
const mostrarEdicion = ref(false)
const medicamentoEnEdicion = ref(null)
const mensajeExito = ref('')
const cambiandoEstadoId = ref(null)
const formularioRef = ref(null)

const busqueda = ref('')
const filtroEstado = ref('todos')
const filtroStock = ref('todos')
const filtroClasificacion = ref('todos')

// FORMULARIOS

const datosIniciales = {
    nombre: '',
    principio_activo: '',
    concentracion: '',
    forma_farmaceutica: '',
    presentacion: '',
    cantidad_contenido: '',
    unidad_contenido: '',
    stock_minimo: 0,
    precio_venta: '',
    es_controlado: false,
    tipo_control: null,
    requiere_receta: false,
    tipo_receta: null,
}

const form = useForm({ ...datosIniciales })
const formEditar = useForm({ ...datosIniciales })

const formularioActual = computed(() =>
    mostrarEdicion.value ? formEditar : form
)

const campos = [
    {
        nombre: 'nombre',
        etiqueta: 'Nombre del medicamento',
        ejemplo: 'Ej: Paracetamol',
        maximo: 150,
    },
    {
        nombre: 'principio_activo',
        etiqueta: 'Principio activo',
        ejemplo: 'Ej: Paracetamol',
        maximo: 150,
    },
    {
        nombre: 'concentracion',
        etiqueta: 'Concentración',
        ejemplo: 'Ej: 500 mg',
        maximo: 100,
    },
    {
        nombre: 'forma_farmaceutica',
        etiqueta: 'Forma farmacéutica',
        ejemplo: 'Ej: Comprimido',
        maximo: 100,
    },
    {
        nombre: 'presentacion',
        etiqueta: 'Presentación',
        ejemplo: 'Ej: Caja de 30 comprimidos',
        maximo: 150,
    },
]

const unidadesContenido = [
    { valor: 'mL', etiqueta: 'Mililitros (mL)' },
    { valor: 'L', etiqueta: 'Litros (L)' },
    { valor: 'mg', etiqueta: 'Miligramos (mg)' },
    { valor: 'g', etiqueta: 'Gramos (g)' },
    { valor: 'kg', etiqueta: 'Kilogramos (kg)' },
    { valor: 'mcg', etiqueta: 'Microgramos (mcg)' },
    { valor: 'unidades', etiqueta: 'Unidades' },
    { valor: 'comprimidos', etiqueta: 'Comprimidos' },
    { valor: 'capsulas', etiqueta: 'Cápsulas' },
    { valor: 'dosis', etiqueta: 'Dosis' },
    { valor: 'sobres', etiqueta: 'Sobres' },
    { valor: 'ampollas', etiqueta: 'Ampollas' },
    { valor: 'UI', etiqueta: 'Unidades internacionales (UI)' },
]

// ICONOS

const iconos = {
    medicamento: 'M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7',
    check: 'M20 6L9 17l-5-5',
    inactivo: 'M12 8v8 M8 12h8 M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z',
    alerta: 'M12 3L2 21h20L12 3z M12 9v5 M12 17h.01',
    buscar: 'M16 16l5 5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
    agregar: 'M12 5v14 M5 12h14',
    editar: 'M13 6l5 5 M4 20l5-1L21 7l-5-5L4 14z',
    cerrar: 'M6 6l12 12 M18 6L6 18',
    lista: 'M8 6h13 M8 12h13 M8 18h13 M3 6h.01 M3 12h.01 M3 18h.01',
}

// INDICADORES

const totalMedicamentos = computed(() => props.medicamentos.length)

const totalActivos = computed(() =>
    props.medicamentos.filter(m => m.activo).length
)

const totalInactivos = computed(() =>
    props.medicamentos.filter(m => !m.activo).length
)

const totalAlertas = computed(() =>
    props.medicamentos.filter(m =>
        m.activo && ['quiebre', 'bajo'].includes(m.estado_stock)
    ).length
)

const indicadores = computed(() => [
    {
        titulo: 'Medicamentos registrados',
        cantidad: totalMedicamentos.value,
        descripcion: 'Total del catálogo',
        color: 'principal',
        icono: 'medicamento',
    },
    {
        titulo: 'Medicamentos activos',
        cantidad: totalActivos.value,
        descripcion: 'Habilitados en el sistema',
        color: 'verde',
        icono: 'check',
    },
    {
        titulo: 'Medicamentos inactivos',
        cantidad: totalInactivos.value,
        descripcion: 'Deshabilitados',
        color: 'rojo',
        icono: 'inactivo',
    },
    {
        titulo: 'Alertas de stock',
        cantidad: totalAlertas.value,
        descripcion: 'Quiebres y stock bajo',
        color: 'naranja',
        icono: 'alerta',
    },
])

// FORMATO DE INFORMACIÓN

function textoContenido(medicamento) {
    if (
        medicamento.cantidad_contenido === null ||
        medicamento.cantidad_contenido === undefined ||
        medicamento.cantidad_contenido === '' ||
        !medicamento.unidad_contenido
    ) {
        return ''
    }

    const cantidad = new Intl.NumberFormat('es-CL', {
        maximumFractionDigits: 4,
    }).format(Number(medicamento.cantidad_contenido))

    const unidad = medicamento.unidad_contenido === 'capsulas'
        ? 'cápsulas'
        : medicamento.unidad_contenido

    return `${cantidad} ${unidad}`
}

function normalizar(texto) {
    return String(texto ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function textoClasificacion(medicamento) {
    if (medicamento.es_controlado) {
        return medicamento.tipo_control === 'estupefaciente'
            ? 'Estupefaciente'
            : medicamento.tipo_control === 'psicotropico'
                ? 'Psicotrópico'
                : 'Controlado sin clasificación'
    }

    if (medicamento.requiere_receta) {
        return 'No controlado con receta'
    }

    return 'Sin restricción registrada'
}

function textoTipoReceta(tipo) {
    const tipos = {
        simple: 'Receta simple',
        retenida: 'Receta retenida',
        cheque: 'Receta cheque',
    }

    return tipos[tipo] ?? 'Sin tipo registrado'
}

function formatearPrecio(precio) {
    if (
        precio === null ||
        precio === undefined ||
        precio === ''
    ) {
        return 'Sin precio'
    }

    const valor = Number(precio)

    if (!Number.isFinite(valor)) {
        return 'Sin precio'
    }

    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(valor)
}

function textoStock(estado) {
    const estados = {
        quiebre: 'Quiebre de stock',
        bajo: 'Stock bajo',
        suficiente: 'Stock suficiente',
    }

    return estados[estado] ?? 'Umbral sin configurar'
}

function claseStock(estado) {
    const clases = {
        quiebre: 'estado-rojo',
        bajo: 'estado-naranja',
        suficiente: 'estado-verde',
    }

    return clases[estado] ?? 'estado-gris'
}

// BÚSQUEDA Y FILTROS

const medicamentosFiltrados = computed(() => {
    const termino = normalizar(busqueda.value)

    return props.medicamentos.filter(medicamento => {
        const coincideBusqueda = [
            medicamento.nombre,
            medicamento.codigo,
            medicamento.principio_activo,
            medicamento.concentracion,
            medicamento.forma_farmaceutica,
            medicamento.presentacion,
            textoContenido(medicamento),
            textoClasificacion(medicamento),
            textoTipoReceta(medicamento.tipo_receta),
        ].some(valor =>
            normalizar(valor).includes(termino)
        )

        const coincideEstado =
            filtroEstado.value === 'todos' ||
            (
                filtroEstado.value === 'activos' &&
                medicamento.activo
            ) ||
            (
                filtroEstado.value === 'inactivos' &&
                !medicamento.activo
            )

        const coincideStock =
            filtroStock.value === 'todos' ||
            medicamento.estado_stock === filtroStock.value ||
            (
                filtroStock.value === 'alertas' &&
                ['quiebre', 'bajo'].includes(medicamento.estado_stock)
            )

        const coincideClasificacion =
            filtroClasificacion.value === 'todos' ||
            (
                filtroClasificacion.value === 'receta_no_controlada' &&
                !medicamento.es_controlado &&
                medicamento.requiere_receta
            ) ||
            (
                filtroClasificacion.value === 'controlados' &&
                medicamento.es_controlado
            ) ||
            (
                filtroClasificacion.value === 'estupefaciente' &&
                medicamento.es_controlado &&
                medicamento.tipo_control === 'estupefaciente'
            ) ||
            (
                filtroClasificacion.value === 'psicotropico' &&
                medicamento.es_controlado &&
                medicamento.tipo_control === 'psicotropico'
            ) ||
            (
                filtroClasificacion.value === 'con_receta' &&
                medicamento.requiere_receta
            ) ||
            (
                filtroClasificacion.value === 'sin_restriccion' &&
                !medicamento.es_controlado &&
                !medicamento.requiere_receta
            )

        return coincideBusqueda &&
            coincideEstado &&
            coincideStock &&
            coincideClasificacion
    })
})

function limpiarFiltros() {
    busqueda.value = ''
    filtroEstado.value = 'todos'
    filtroStock.value = 'todos'
    filtroClasificacion.value = 'todos'
}

// CLASIFICACIÓN FARMACOLÓGICA

function cambiarClasificacion() {
    const actual = formularioActual.value

    if (actual.es_controlado) {
        actual.requiere_receta = true

        if (!['retenida', 'cheque'].includes(actual.tipo_receta)) {
            actual.tipo_receta = null
        }
    } else {
        actual.tipo_control = null
    }

    actual.clearErrors(
        'es_controlado',
        'tipo_control',
        'requiere_receta',
        'tipo_receta'
    )
}

function cambiarCondicionReceta() {
    const actual = formularioActual.value

    if (actual.es_controlado) {
        actual.requiere_receta = true
    }

    if (!actual.requiere_receta) {
        actual.tipo_receta = null
    }

    actual.clearErrors(
        'requiere_receta',
        'tipo_receta'
    )
}

// REGISTRO

async function alternarFormulario() {
    if (!puedeAdministrarMedicamentos.value) return

    if (mostrarEdicion.value) {
        cancelarEdicion()
    }

    mostrarFormulario.value = !mostrarFormulario.value
    mensajeExito.value = ''

    if (!mostrarFormulario.value) {
        form.clearErrors()
    } else {
        await nextTick()

        formularioRef.value?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        })
    }
}

function guardarMedicamento() {
    if (!puedeAdministrarMedicamentos.value) return
    if (form.processing) return

    mensajeExito.value = ''

    form.post('/medicamentos', {
        preserveScroll: true,

        onSuccess: () => {
            form.reset()
            mostrarFormulario.value = false
            mensajeExito.value =
                'Medicamento registrado correctamente.'
        },
    })
}

// EDICIÓN

async function editarMedicamento(medicamento) {
    if (!puedeAdministrarMedicamentos.value) return

    mostrarFormulario.value = false
    mostrarEdicion.value = true
    medicamentoEnEdicion.value = medicamento.id
    mensajeExito.value = ''

    for (const campo of campos) {
        formEditar[campo.nombre] =
            medicamento[campo.nombre] ?? ''
    }

    formEditar.cantidad_contenido =
        medicamento.cantidad_contenido ?? ''

    formEditar.unidad_contenido =
        medicamento.unidad_contenido ?? ''

    formEditar.stock_minimo =
        medicamento.stock_minimo ?? 0

    formEditar.precio_venta =
        medicamento.precio_venta ?? ''

    formEditar.es_controlado =
        Boolean(medicamento.es_controlado)

    formEditar.tipo_control =
        medicamento.tipo_control ?? null

    formEditar.requiere_receta =
        Boolean(medicamento.requiere_receta)

    formEditar.tipo_receta =
        medicamento.tipo_receta ?? null

    formEditar.clearErrors()

    await nextTick()

    formularioRef.value?.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
    })
}

function cancelarEdicion() {
    mostrarEdicion.value = false
    medicamentoEnEdicion.value = null
    formEditar.reset()
    formEditar.clearErrors()
}

function cerrarFormulario() {
    if (mostrarEdicion.value) {
        cancelarEdicion()
    } else {
        mostrarFormulario.value = false
        form.clearErrors()
    }
}

function actualizarMedicamento() {
    if (!puedeAdministrarMedicamentos.value) return
    if (medicamentoEnEdicion.value === null) return
    if (formEditar.processing) return

    mensajeExito.value = ''

    formEditar.put(
        `/medicamentos/${medicamentoEnEdicion.value}`,
        {
            preserveScroll: true,

            onSuccess: () => {
                cancelarEdicion()

                mensajeExito.value =
                    'Medicamento actualizado correctamente.'
            },
        }
    )
}

function enviarFormulario() {
    if (mostrarEdicion.value) {
        actualizarMedicamento()
    } else {
        guardarMedicamento()
    }
}

// ACTIVACIÓN Y DESACTIVACIÓN

function cambiarEstadoMedicamento(medicamento) {
    if (!puedeAdministrarMedicamentos.value) return
    if (cambiandoEstadoId.value !== null) return

    const estabaActivo = medicamento.activo
    const accion = estabaActivo ? 'desactivar' : 'activar'

    const confirmado = window.confirm(
        `¿Estás seguro de que deseas ${accion} el medicamento "${medicamento.nombre}"?`
    )

    if (!confirmado) return

    mensajeExito.value = ''
    cambiandoEstadoId.value = medicamento.id

    router.patch(
        `/medicamentos/${medicamento.id}/estado`,
        {},
        {
            preserveScroll: true,

            onSuccess: () => {
                mensajeExito.value = estabaActivo
                    ? 'Medicamento desactivado correctamente.'
                    : 'Medicamento activado correctamente.'
            },

            onFinish: () => {
                cambiandoEstadoId.value = null
            },
        }
    )
}

// ANÁLISIS DEL CATÁLOGO

const porcentajeActivos = computed(() =>
    totalMedicamentos.value
        ? Math.round(totalActivos.value / totalMedicamentos.value * 100)
        : 0
)

const distribucionFarmacologica = computed(() => [
    {
        titulo: 'Sin restricción registrada',
        cantidad: props.medicamentos.filter(
            m => !m.es_controlado && !m.requiere_receta
        ).length,
        color: 'principal',
        filtro: 'sin_restriccion',
    },
    {
        titulo: 'Con receta no controlados',
        cantidad: props.medicamentos.filter(
            m => !m.es_controlado && m.requiere_receta
        ).length,
        color: 'verde',
        filtro: 'receta_no_controlada',
    },
    {
        titulo: 'Medicamentos controlados',
        cantidad: props.medicamentos.filter(
            m => m.es_controlado
        ).length,
        color: 'naranja',
        filtro: 'controlados',
    },
])

function porcentajeCatalogo(cantidad) {
    return totalMedicamentos.value
        ? cantidad / totalMedicamentos.value * 100
        : 0
}

function seleccionarIndicador(indice) {
    limpiarFiltros()

    if (indice === 1) filtroEstado.value = 'activos'
    if (indice === 2) filtroEstado.value = 'inactivos'

    if (indice === 3) {
        filtroEstado.value = 'activos'
        filtroStock.value = 'alertas'
    }

    irAlCatalogo()
}

function seleccionarClasificacion(filtro) {
    limpiarFiltros()
    filtroClasificacion.value = filtro
    irAlCatalogo()
}

function irAlCatalogo() {
    nextTick(() => {
        document.getElementById('med-catalogo')?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        })
    })
}

// PAGINACIÓN

const paginaActual = ref(1)
const registrosPorPagina = ref(10)

const totalPaginas = computed(() =>
    Math.max(
        1,
        Math.ceil(
            medicamentosFiltrados.value.length /
            registrosPorPagina.value
        )
    )
)

const medicamentosPaginados = computed(() => {
    const inicio =
        (paginaActual.value - 1) * registrosPorPagina.value

    return medicamentosFiltrados.value.slice(
        inicio,
        inicio + registrosPorPagina.value
    )
})

const primerRegistro = computed(() =>
    medicamentosFiltrados.value.length
        ? (paginaActual.value - 1) *
          registrosPorPagina.value + 1
        : 0
)

const ultimoRegistro = computed(() =>
    Math.min(
        paginaActual.value * registrosPorPagina.value,
        medicamentosFiltrados.value.length
    )
)

const paginasVisibles = computed(() => {
    const inicio = Math.max(
        1,
        Math.min(
            paginaActual.value - 2,
            totalPaginas.value - 4
        )
    )

    const fin = Math.min(
        totalPaginas.value,
        inicio + 4
    )

    return Array.from(
        { length: fin - inicio + 1 },
        (_, indice) => inicio + indice
    )
})

function cambiarPagina(numero) {
    if (numero >= 1 && numero <= totalPaginas.value) {
        paginaActual.value = numero
        menuAccionesId.value = null
    }
}

watch(
    [
        busqueda,
        filtroEstado,
        filtroStock,
        filtroClasificacion,
        registrosPorPagina,
    ],
    () => {
        paginaActual.value = 1
        menuAccionesId.value = null
    }
)

watch(totalPaginas, cantidad => {
    if (paginaActual.value > cantidad) {
        paginaActual.value = cantidad
    }
})

// FICHA DE CONSULTA Y ACCIONES

const medicamentoConsultado = ref(null)
const menuAccionesId = ref(null)
const fichaRef = ref(null)

function abrirFicha(medicamento) {
    medicamentoConsultado.value = medicamento
    menuAccionesId.value = null

    nextTick(() => {
        fichaRef.value?.showModal()
    })
}

function cerrarFicha() {
    fichaRef.value?.close()
    medicamentoConsultado.value = null
}

function alternarAcciones(id) {
    menuAccionesId.value =
        menuAccionesId.value === id ? null : id
}

function editarDesdeFicha(medicamento) {
    cerrarFicha()
    editarMedicamento(medicamento)
}

function editarDesdeMenu(medicamento) {
    menuAccionesId.value = null
    editarMedicamento(medicamento)
}

function cambiarEstadoDesdeMenu(medicamento) {
    menuAccionesId.value = null
    cambiarEstadoMedicamento(medicamento)
}

const detallesMedicamento = computed(() => {
    const m = medicamentoConsultado.value

    if (!m) return []

    return [
        { etiqueta: 'Código', valor: m.codigo },
        { etiqueta: 'Nombre', valor: m.nombre },
        { etiqueta: 'Principio activo', valor: m.principio_activo },
        { etiqueta: 'Concentración', valor: m.concentracion },
        { etiqueta: 'Forma farmacéutica', valor: m.forma_farmaceutica },
        { etiqueta: 'Presentación', valor: m.presentacion },
        { etiqueta: 'Contenido', valor: textoContenido(m) },
        { etiqueta: 'Stock mínimo', valor: m.stock_minimo ?? 0 },
        { etiqueta: 'Precio de venta', valor: formatearPrecio(m.precio_venta) },
        { etiqueta: 'Clasificación', valor: textoClasificacion(m) },
        {
            etiqueta: 'Tipo de receta',
            valor: m.requiere_receta
                ? textoTipoReceta(m.tipo_receta)
                : 'No requiere receta registrada',
        },
        { etiqueta: 'Estado de stock', valor: textoStock(m.estado_stock) },
        { etiqueta: 'Estado', valor: m.activo ? 'Activo' : 'Inactivo' },
    ]
})

</script>

<template>
    <Head title="Medicamentos | FarmaControl" />

    <FarmaLayout
        :ocultar-encabezado="true"
        titulo="Medicamentos"
    >
        <main class="med-pagina">

            <!-- ENCABEZADO -->

            <section class="med-banner" style="position: relative; padding-top: 64px;">

    <button
        type="button"
        class="med-boton med-boton-secundario"
        style="position: absolute; top: 16px; right: 20px; min-height: 36px; padding: 8px 14px;"
        @click="router.visit('/dashboard')"
    >
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M19 12H5M12 5l-7 7 7 7" />
        </svg>

        Volver al menú
    </button>

                <div class="med-banner-contenido">

                    <div class="med-entorno">
                        <span class="med-punto"></span>
                        {{ nombreEntorno }}
                    </div>

                    <div class="med-ruta">
                        Gestión farmacéutica
                        <span>/</span>
                        Medicamentos
                    </div>

                    <h1>Medicamentos</h1>

                    <p class="med-descripcion">
                        Administra el catálogo de medicamentos,
                        sus antecedentes farmacéuticos y sus
                        condiciones de dispensación.
                    </p>

                    <button
                        v-if="puedeAdministrarMedicamentos"
                        type="button"
                        class="med-boton med-boton-principal med-boton-registro"
                        @click="alternarFormulario"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                :d="mostrarFormulario
                                    ? iconos.cerrar
                                    : iconos.agregar
                                "
                            />
                        </svg>

                        {{
                            mostrarFormulario
                                ? 'Cancelar registro'
                                : 'Registrar medicamento'
                        }}
                    </button>

                </div>

                <div
                    class="med-banner-ilustracion"
                    aria-hidden="true"
                >
                    <svg
                        viewBox="0 0 200 180"
                        width="170"
                        height="153"
                        fill="none"
                    >
                        <circle
                            cx="100"
                            cy="90"
                            r="69"
                            fill="white"
                            opacity=".65"
                        />

                        <g transform="translate(73 72) rotate(-35)">
                            <rect
                                x="-23"
                                y="-43"
                                width="46"
                                height="86"
                                rx="23"
                                fill="var(--fc-sidebar-active)"
                                stroke="var(--fc-primary)"
                                stroke-width="1.5"
                            />

                            <path
                                d="M-23 0H23V20A23 23 0 0 1-23 20Z"
                                fill="white"
                                stroke="var(--fc-primary)"
                                stroke-width="1.5"
                            />

                            <path
                                d="M-13 -24V-10"
                                stroke="white"
                                stroke-width="4"
                                stroke-linecap="round"
                            />
                        </g>

                        <g transform="translate(132 112) rotate(35)">
                            <rect
                                x="-18"
                                y="-34"
                                width="36"
                                height="68"
                                rx="18"
                                fill="var(--fc-decoracion)"
                                stroke="var(--fc-primary)"
                                stroke-width="1.5"
                            />

                            <path
                                d="M-18 0H18V16A18 18 0 0 1-18 16Z"
                                fill="white"
                                stroke="var(--fc-primary)"
                                stroke-width="1.5"
                            />
                        </g>

                        <path
                            d="M153 35v16m-8-8h16M34 122v12m-6-6h12"
                            stroke="var(--fc-primary)"
                            stroke-width="2"
                            stroke-linecap="round"
                            opacity=".5"
                        />
                    </svg>
                </div>

            </section>

            <!-- INDICADORES -->

            <section class="med-indicadores">

                <article
                    v-for="(indicador, indice) in indicadores"
                    :key="indicador.titulo"
                    class="med-indicador med-indicador-interactivo"
                    role="button"
                    tabindex="0"
                    @click="seleccionarIndicador(indice)"
                    @keydown.enter.prevent="seleccionarIndicador(indice)"
                    @keydown.space.prevent="seleccionarIndicador(indice)"
                >
                    <div
                        class="med-indicador-icono"
                        :class="`med-color-${indicador.color}`"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path :d="iconos[indicador.icono]" />
                        </svg>
                    </div>

                    <span class="med-indicador-titulo">
                        {{ indicador.titulo }}
                    </span>

                    <strong class="med-indicador-numero">
                        {{ indicador.cantidad }}
                    </strong>

                    <p>{{ indicador.descripcion }}</p>

                </article>

            </section>

            
            <!-- ANÁLISIS DEL CATÁLOGO -->

            <section class="med-analisis">

                <article class="med-panel-analisis">

                    <header class="med-analisis-encabezado">
                        <div>
                            <span class="med-etiqueta-analisis">
                                ESTADO OPERATIVO
                            </span>

                            <h2>Composición del catálogo</h2>

                            <p>Disponibilidad administrativa de medicamentos.</p>
                        </div>

                        <div class="med-icono-seccion">
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 3v9h9" />
                            </svg>
                        </div>
                    </header>

                    <div class="med-composicion">

                        <div class="med-grafico-circular">

                            <svg viewBox="0 0 160 160"
                                 aria-hidden="true">

                                <circle
                                    cx="80"
                                    cy="80"
                                    r="62"
                                    fill="none"
                                    stroke="#E4EBEF"
                                    stroke-width="17"
                                />

                                <circle
                                    cx="80"
                                    cy="80"
                                    r="62"
                                    fill="none"
                                    stroke="var(--fc-accent)"
                                    stroke-width="17"
                                    pathLength="100"
                                    :stroke-dasharray="
                                        porcentajeActivos + ' 100'
                                    "
                                    transform="rotate(-90 80 80)"
                                />

                            </svg>

                            <div class="med-grafico-centro">
                                <strong>{{ porcentajeActivos }}%</strong>
                                <span>Activos</span>
                            </div>

                        </div>

                        <div class="med-leyenda">

                            <button
                                type="button"
                                class="med-leyenda-fila"
                                @click="seleccionarIndicador(1)"
                            >
                                <span class="med-leyenda-punto principal"></span>
                                <span>Activos</span>
                                <strong>{{ totalActivos }}</strong>
                            </button>

                            <button
                                type="button"
                                class="med-leyenda-fila"
                                @click="seleccionarIndicador(2)"
                            >
                                <span class="med-leyenda-punto neutro"></span>
                                <span>Inactivos</span>
                                <strong>{{ totalInactivos }}</strong>
                            </button>

                            <div class="med-leyenda-total">
                                <span>Total registrados</span>
                                <strong>{{ totalMedicamentos }}</strong>
                            </div>

                        </div>

                    </div>

                </article>

                <article class="med-panel-analisis">

                    <header class="med-analisis-encabezado">
                        <div>
                            <span class="med-etiqueta-analisis">
                                CONTROL FARMACÉUTICO
                            </span>

                            <h2>Clasificación farmacológica</h2>

                            <p>Distribución según condiciones de dispensación.</p>
                        </div>

                        <div class="med-icono-seccion">
                            <svg viewBox="0 0 24 24">
                                <path d="M4 20V4M4 20h17M9 16v-5M14 16V7M19 16V3" />
                            </svg>
                        </div>
                    </header>

                    <div class="med-distribucion">

                        <button
                            v-for="grupo in distribucionFarmacologica"
                            :key="grupo.filtro"
                            type="button"
                            class="med-distribucion-fila"
                            @click="seleccionarClasificacion(grupo.filtro)"
                        >
                            <div class="med-distribucion-texto">
                                <span>{{ grupo.titulo }}</span>

                                <strong>{{ grupo.cantidad }}</strong>
                            </div>

                            <div class="med-barra-fondo">
                                <div
                                    class="med-barra-valor"
                                    :class="'barra-' + grupo.color"
                                    :style="{
                                        width: porcentajeCatalogo(
                                            grupo.cantidad
                                        ) + '%'
                                    }"
                                ></div>
                            </div>

                            <small>
                                {{ porcentajeCatalogo(grupo.cantidad).toFixed(1) }}%
                                del catálogo
                            </small>
                        </button>

                    </div>

                </article>

            </section>


            <!-- MENSAJES -->

            <div
                v-if="mensajeExito"
                class="med-alerta med-alerta-exito"
                role="status"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path :d="iconos.check" />
                </svg>

                <span>{{ mensajeExito }}</span>

                <button
                    type="button"
                    class="med-boton-icono"
                    aria-label="Cerrar mensaje"
                    @click="mensajeExito = ''"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.cerrar" />
                    </svg>
                </button>
            </div>

            <div
                v-if="totalAlertas > 0"
                class="med-alerta med-alerta-advertencia"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path :d="iconos.alerta" />
                </svg>

                <div>
                    <strong>Alertas de existencias</strong>

                    <p>
                        Hay {{ totalAlertas }} medicamentos activos
                        con stock bajo o quiebre de stock.
                    </p>
                </div>
            </div>

            <div
                v-if="!puedeAdministrarMedicamentos"
                class="med-alerta med-alerta-informacion"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path :d="iconos.lista" />
                </svg>

                <span>
                    Tu perfil dispone de acceso de consulta al
                    catálogo de medicamentos.
                </span>
            </div>

            <!-- FORMULARIO INTEGRADO -->

            <section
                v-if="
                    puedeAdministrarMedicamentos &&
                    (mostrarFormulario || mostrarEdicion)
                "
                ref="formularioRef"
                class="med-tarjeta med-formulario-tarjeta"
            >
                <header class="med-tarjeta-encabezado">

                    <div class="med-titulo-icono">

                        <div class="med-icono-seccion">
                            <svg viewBox="0 0 24 24">
                                <path
                                    :d="mostrarEdicion
                                        ? iconos.editar
                                        : iconos.agregar"
                                />
                            </svg>
                        </div>

                        <div>
                            <h2>
                                {{
                                    mostrarEdicion
                                        ? 'Editar medicamento'
                                        : 'Registrar medicamento'
                                }}
                            </h2>

                            <p>
                                Completa los antecedentes del medicamento.
                            </p>
                        </div>

                    </div>

                    <button
                        type="button"
                        class="med-boton-icono"
                        aria-label="Cerrar formulario"
                        @click="cerrarFormulario"
                    >
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.cerrar" />
                        </svg>
                    </button>

                </header>

                <form
                    class="med-formulario"
                    @submit.prevent="enviarFormulario"
                >

                    <!-- IDENTIFICACIÓN FARMACÉUTICA -->

                    <div class="med-formulario-seccion">

                        <div class="med-banner-seccion">

                            <div class="med-banner-seccion-icono">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z"
                                    />
                                    <path d="M10 13l7-7" />
                                </svg>
                            </div>

                            <div class="med-banner-seccion-texto">
                                <h3>Identificación farmacéutica</h3>
                                <p>
                                    Información principal del medicamento.
                                </p>
                            </div>

                        </div>

                        <div class="med-campos-grid">

                            <div
                                v-for="campo in campos"
                                :key="campo.nombre"
                                class="med-campo"
                            >
                                <label :for="`med-${campo.nombre}`">
                                    {{ campo.etiqueta }}
                                    <span class="med-obligatorio">*</span>
                                </label>

                                <input
                                    :id="`med-${campo.nombre}`"
                                    v-model="formularioActual[campo.nombre]"
                                    type="text"
                                    :placeholder="campo.ejemplo"
                                    :maxlength="campo.maximo"
                                    :aria-invalid="
                                        !!formularioActual.errors[campo.nombre]
                                    "
                                    required
                                />

                                <span
                                    v-if="formularioActual.errors[campo.nombre]"
                                    class="med-error"
                                >
                                    {{ formularioActual.errors[campo.nombre] }}
                                </span>
                            </div>

                            <div class="med-campo">
                                <label for="med-cantidad">
                                    Cantidad de contenido
                                </label>

                                <input
                                    id="med-cantidad"
                                    v-model="formularioActual.cantidad_contenido"
                                    type="number"
                                    min="0.0001"
                                    step="0.0001"
                                    placeholder="Ej: 30"
                                />

                                <span
                                    v-if="formularioActual.errors.cantidad_contenido"
                                    class="med-error"
                                >
                                    {{ formularioActual.errors.cantidad_contenido }}
                                </span>
                            </div>

                            <div class="med-campo">
                                <label for="med-unidad">
                                    Unidad de contenido
                                </label>

                                <select
                                    id="med-unidad"
                                    v-model="formularioActual.unidad_contenido"
                                >
                                    <option value="">
                                        Seleccionar unidad
                                    </option>

                                    <option
                                        v-for="unidad in unidadesContenido"
                                        :key="unidad.valor"
                                        :value="unidad.valor"
                                    >
                                        {{ unidad.etiqueta }}
                                    </option>
                                </select>

                                <span
                                    v-if="formularioActual.errors.unidad_contenido"
                                    class="med-error"
                                >
                                    {{ formularioActual.errors.unidad_contenido }}
                                </span>
                            </div>

                        </div>

                    </div>

                    <!-- CONFIGURACIÓN DE INVENTARIO -->

                    <div class="med-formulario-seccion">

                        <div class="med-banner-seccion">

                            <div class="med-banner-seccion-icono">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M12 3L3 7.5v9L12 21l9-4.5v-9L12 3z"
                                    />
                                    <path d="M3 7.5l9 4.5 9-4.5" />
                                    <path d="M12 12v9" />
                                    <path d="M7.5 5.25l9 4.5" />
                                </svg>
                            </div>

                            <div class="med-banner-seccion-texto">
                                <h3>Configuración de inventario</h3>
                                <p>
                                    Define el umbral de stock y el precio de venta.
                                </p>
                            </div>

                        </div>

                        <div class="med-campos-grid med-campos-dos">

                            <div class="med-campo">

                                <label for="med-stock">
                                    Stock mínimo
                                </label>

                                <input
                                    id="med-stock"
                                    v-model="formularioActual.stock_minimo"
                                    type="number"
                                    min="0"
                                    step="1"
                                    required
                                />

                                <small>
                                    Umbral utilizado para las alertas
                                    de existencias.
                                </small>

                                <span
                                    v-if="formularioActual.errors.stock_minimo"
                                    class="med-error"
                                >
                                    {{ formularioActual.errors.stock_minimo }}
                                </span>

                            </div>

                            <div class="med-campo">

                                <label for="med-precio">
                                    Precio de venta (CLP)
                                </label>

                                <input
                                    id="med-precio"
                                    v-model="formularioActual.precio_venta"
                                    type="number"
                                    min="0"
                                    step="1"
                                    placeholder="Ej: 2500"
                                />

                                <span
                                    v-if="formularioActual.errors.precio_venta"
                                    class="med-error"
                                >
                                    {{ formularioActual.errors.precio_venta }}
                                </span>

                            </div>

                        </div>

                    </div>

                    <!-- CLASIFICACIÓN FARMACOLÓGICA -->

                    <div class="med-formulario-seccion">

                        <div class="med-banner-seccion">

                            <div class="med-banner-seccion-icono">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <rect
                                        x="5"
                                        y="5"
                                        width="14"
                                        height="16"
                                        rx="2"
                                    />
                                    <rect
                                        x="9"
                                        y="3"
                                        width="6"
                                        height="4"
                                        rx="1"
                                    />
                                    <path d="M9 11h6M9 15h6M9 18h4" />
                                </svg>
                            </div>

                            <div class="med-banner-seccion-texto">
                                <h3>Clasificación farmacológica</h3>
                                <p>
                                    Establece las condiciones de control y receta.
                                </p>
                            </div>

                        </div>

                        <div class="med-clasificacion">

                            <div class="med-campos-grid med-campos-dos">

                                <div class="med-campo">

                                    <label for="med-controlado">
                                        Medicamento controlado
                                    </label>

                                    <select
                                        id="med-controlado"
                                        v-model="formularioActual.es_controlado"
                                        @change="cambiarClasificacion"
                                    >
                                        <option :value="false">
                                            No
                                        </option>

                                        <option :value="true">
                                            Sí
                                        </option>
                                    </select>

                                    <span
                                        v-if="formularioActual.errors.es_controlado"
                                        class="med-error"
                                    >
                                        {{ formularioActual.errors.es_controlado }}
                                    </span>

                                </div>

                                <div
                                    v-if="formularioActual.es_controlado"
                                    class="med-campo"
                                >
                                    <label for="med-tipo-control">
                                        Tipo de control
                                        <span class="med-obligatorio">*</span>
                                    </label>

                                    <select
                                        id="med-tipo-control"
                                        v-model="formularioActual.tipo_control"
                                        required
                                    >
                                        <option :value="null">
                                            Seleccionar clasificación
                                        </option>

                                        <option value="estupefaciente">
                                            Estupefaciente
                                        </option>

                                        <option value="psicotropico">
                                            Psicotrópico
                                        </option>
                                    </select>

                                    <span
                                        v-if="formularioActual.errors.tipo_control"
                                        class="med-error"
                                    >
                                        {{ formularioActual.errors.tipo_control }}
                                    </span>

                                </div>

                                <div class="med-campo">

                                    <label for="med-requiere-receta">
                                        Requiere receta
                                    </label>

                                    <select
                                        id="med-requiere-receta"
                                        v-model="formularioActual.requiere_receta"
                                        :disabled="formularioActual.es_controlado"
                                        @change="cambiarCondicionReceta"
                                    >
                                        <option :value="false">
                                            No
                                        </option>

                                        <option :value="true">
                                            Sí
                                        </option>
                                    </select>

                                    <span
                                        v-if="formularioActual.errors.requiere_receta"
                                        class="med-error"
                                    >
                                        {{ formularioActual.errors.requiere_receta }}
                                    </span>

                                </div>

                                <div
                                    v-if="formularioActual.requiere_receta"
                                    class="med-campo"
                                >
                                    <label for="med-tipo-receta">
                                        Tipo de receta
                                        <span class="med-obligatorio">*</span>
                                    </label>

                                    <select
                                        id="med-tipo-receta"
                                        v-model="formularioActual.tipo_receta"
                                        required
                                    >
                                        <option :value="null">
                                            Seleccionar tipo de receta
                                        </option>

                                        <option
                                            v-if="!formularioActual.es_controlado"
                                            value="simple"
                                        >
                                            Receta simple
                                        </option>

                                        <option value="retenida">
                                            Receta retenida
                                        </option>

                                        <option value="cheque">
                                            Receta cheque
                                        </option>
                                    </select>

                                    <span
                                        v-if="formularioActual.errors.tipo_receta"
                                        class="med-error"
                                    >
                                        {{ formularioActual.errors.tipo_receta }}
                                    </span>

                                </div>

                            </div>

                            <div
                                v-if="formularioActual.es_controlado"
                                class="med-alerta med-alerta-advertencia"
                            >
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.alerta" />
                                </svg>

                                <span>
                                    Los medicamentos controlados requieren
                                    clasificación y receta retenida o cheque.
                                </span>
                            </div>

                        </div>

                    </div>

                    <!-- ERRORES DEL SERVIDOR -->

                    <div
                        v-if="Object.keys(formularioActual.errors).length"
                        class="med-alerta med-alerta-advertencia"
                        role="alert"
                    >
                        <div>
                            <strong>
                                Revisa los datos ingresados.
                            </strong>

                            <ul class="med-lista-errores">
                                <li
                                    v-for="(error, campo) in formularioActual.errors"
                                    :key="campo"
                                >
                                    {{ error }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- ACCIONES DEL FORMULARIO -->

                    <footer class="med-formulario-acciones">

                        <span class="med-nota">
                            Los campos marcados con * son obligatorios.
                        </span>

                        <div class="med-grupo-botones">

                            <button
                                type="button"
                                class="med-boton med-boton-secundario"
                                :disabled="formularioActual.processing"
                                @click="cerrarFormulario"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="med-boton med-boton-principal"
                                :disabled="formularioActual.processing"
                            >
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.check" />
                                </svg>

                                {{
                                    formularioActual.processing
                                        ? 'Guardando...'
                                        : mostrarEdicion
                                            ? 'Guardar cambios'
                                            : 'Registrar medicamento'
                                }}
                            </button>

                        </div>

                    </footer>

                </form>

            </section>

            <!-- CATÁLOGO -->

            <section id="med-catalogo" class="med-tarjeta">

                <header class="med-tarjeta-encabezado">

                    <div class="med-titulo-icono">

                        <div class="med-icono-seccion">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.lista" />
                            </svg>
                        </div>

                        <div>
                            <h2>Catálogo de medicamentos</h2>

                            <p>
                                Consulta y administra los medicamentos registrados.
                            </p>
                        </div>

                    </div>

                    <span class="med-contador">
                        {{ totalMedicamentos }} medicamentos
                    </span>

                </header>

                <!-- FILTROS -->

                <div class="med-filtros">

                    <div class="med-buscador">

                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.buscar" />
                        </svg>

                        <input
                            v-model="busqueda"
                            type="search"
                            aria-label="Buscar medicamento"
                            placeholder="Buscar medicamento..."
                        />

                    </div>

                    <select
                        v-model="filtroEstado"
                        aria-label="Filtrar por estado"
                    >
                        <option value="todos">
                            Todos los estados
                        </option>

                        <option value="activos">
                            Activos
                        </option>

                        <option value="inactivos">
                            Inactivos
                        </option>
                    </select>

                    <select
                        v-model="filtroStock"
                        aria-label="Filtrar por stock"
                    >
                        <option value="todos">
                            Todo el stock
                        </option>

                        <option value="alertas">
                            Todas las alertas
                        </option>

                        <option value="quiebre">
                            Quiebre de stock
                        </option>

                        <option value="bajo">
                            Stock bajo
                        </option>

                        <option value="suficiente">
                            Stock suficiente
                        </option>
                    </select>

                    <select
                        v-model="filtroClasificacion"
                        aria-label="Filtrar por clasificación"
                    >
                        <option value="todos">
                            Todas las clasificaciones
                        </option>

                        <option value="controlados">
                            Controlados
                        </option>

                        <option value="estupefaciente">
                            Estupefacientes
                        </option>

                        <option value="psicotropico">
                            Psicotrópicos
                        </option>

                        <option value="receta_no_controlada">
                            Con receta no controlados
                        </option>

                        <option value="con_receta">
                            Con receta
                        </option>

                        <option value="sin_restriccion">
                            Sin restricción registrada
                        </option>
                    </select>

                    <button
                        type="button"
                        class="med-boton med-boton-secundario"
                        @click="limpiarFiltros"
                    >
                        Limpiar
                    </button>

                </div>

                
                <!-- FILTROS RÁPIDOS -->

                <div class="med-filtros-rapidos">

                    <button
                        v-for="opcion in [
                            {
                                valor: 'todos',
                                texto: 'Todos',
                                cantidad: totalMedicamentos
                            },
                            {
                                valor: 'activos',
                                texto: 'Activos',
                                cantidad: totalActivos
                            },
                            {
                                valor: 'inactivos',
                                texto: 'Inactivos',
                                cantidad: totalInactivos
                            }
                        ]"
                        :key="opcion.valor"
                        type="button"
                        :class="{
                            seleccionado: filtroEstado === opcion.valor
                        }"
                        :aria-pressed="filtroEstado === opcion.valor"
                        @click="filtroEstado = opcion.valor"
                    >
                        {{ opcion.texto }}

                        <span>{{ opcion.cantidad }}</span>
                    </button>

                    <div class="med-cantidad-registros">
                        <label for="med-registros">Mostrar</label>

                        <select
                            id="med-registros"
                            v-model.number="registrosPorPagina"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                    </div>

                </div>

                <div class="med-tabla-contenedor">

                    <table class="med-tabla med-tabla-compacta">

                        <thead>
                            <tr>
                                <th>Medicamento</th>
                                <th>Clasificación y receta</th>
                                <th>Stock</th>
                                <th>Precio</th>
                                <th>Estado</th>
                                <th class="med-columna-acciones">
                                    Acciones
                                </th>
                            </tr>
                        </thead>

                        <tbody>

                            <tr
                                v-for="medicamento in medicamentosPaginados"
                                :key="medicamento.id"
                            >

                                <td>
                                    <div class="med-nombre">

                                        <div class="med-icono-medicamento">
                                            <svg viewBox="0 0 24 24">
                                                <path :d="iconos.medicamento" />
                                            </svg>
                                        </div>

                                        <div class="med-identificacion">

                                            <button
                                                type="button"
                                                class="med-nombre-enlace"
                                                @click="abrirFicha(medicamento)"
                                            >
                                                {{ medicamento.nombre }}
                                            </button>

                                            <span class="med-detalle-producto">
                                                {{ medicamento.concentracion }}
                                                ·
                                                {{ medicamento.forma_farmaceutica }}
                                            </span>

                                            <small class="med-codigo">
                                                {{ medicamento.codigo ?? '—' }}
                                            </small>

                                        </div>

                                    </div>
                                </td>

                                <td>

                                    <span
                                        class="med-estado"
                                        :class="
                                            medicamento.es_controlado
                                                ? 'estado-naranja'
                                                : 'estado-gris'
                                        "
                                    >
                                        {{ textoClasificacion(medicamento) }}
                                    </span>

                                    <small
                                        v-if="medicamento.requiere_receta"
                                        class="med-receta"
                                    >
                                        {{ textoTipoReceta(medicamento.tipo_receta) }}
                                    </small>

                                </td>

                                <td>

                                    <span
                                        class="med-estado"
                                        :class="claseStock(medicamento.estado_stock)"
                                    >
                                        <span class="med-punto"></span>

                                        {{ textoStock(medicamento.estado_stock) }}
                                    </span>

                                    <small class="med-receta">
                                        Mínimo: {{ medicamento.stock_minimo ?? 0 }}
                                    </small>

                                </td>

                                <td class="med-precio">
                                    {{ formatearPrecio(medicamento.precio_venta) }}
                                </td>

                                <td>
                                    <span
                                        class="med-estado"
                                        :class="
                                            medicamento.activo
                                                ? 'estado-verde'
                                                : 'estado-gris'
                                        "
                                    >
                                        <span class="med-punto"></span>

                                        {{ medicamento.activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>

                                <td class="med-columna-acciones">

                                    <button
                                        type="button"
                                        class="med-boton-icono med-menu-disparador"
                                        :aria-label="'Acciones de ' + medicamento.nombre"
                                        :aria-expanded="menuAccionesId === medicamento.id"
                                        @click="alternarAcciones(medicamento.id)"
                                    >
                                        <svg viewBox="0 0 24 24">
                                            <circle cx="5" cy="12" r="1.5" />
                                            <circle cx="12" cy="12" r="1.5" />
                                            <circle cx="19" cy="12" r="1.5" />
                                        </svg>
                                    </button>

                                    <div
                                        v-if="menuAccionesId === medicamento.id"
                                        class="med-menu-acciones"
                                        @keydown.esc="menuAccionesId = null"
                                    >

                                        <button
                                            type="button"
                                            @click="abrirFicha(medicamento)"
                                        >
                                            <svg viewBox="0 0 24 24">
                                                <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>

                                            Ver detalles
                                        </button>

                                        <template v-if="puedeAdministrarMedicamentos">

                                            <button
                                                type="button"
                                                @click="editarDesdeMenu(medicamento)"
                                            >
                                                <svg viewBox="0 0 24 24">
                                                    <path :d="iconos.editar" />
                                                </svg>

                                                Editar medicamento
                                            </button>

                                            <button
                                                type="button"
                                                :class="
                                                    medicamento.activo
                                                        ? 'med-accion-peligro'
                                                        : 'med-accion-exito'
                                                "
                                                :disabled="cambiandoEstadoId !== null"
                                                @click="cambiarEstadoDesdeMenu(medicamento)"
                                            >
                                                <svg viewBox="0 0 24 24">
                                                    <path d="M12 2v10M6 5a9 9 0 1 0 12 0" />
                                                </svg>

                                                {{ medicamento.activo ? 'Desactivar' : 'Activar' }}
                                            </button>

                                        </template>

                                        <button
                                            type="button"
                                            @click="menuAccionesId = null"
                                        >
                                            Cerrar opciones
                                        </button>

                                    </div>

                                </td>

                            </tr>

                            <tr v-if="medicamentosFiltrados.length === 0">

                                <td colspan="6">

                                    <div class="med-sin-resultados">

                                        <div class="med-icono-vacio">
                                            <svg viewBox="0 0 24 24">
                                                <path :d="iconos.buscar" />
                                            </svg>
                                        </div>

                                        <strong>
                                            {{
                                                totalMedicamentos === 0
                                                    ? 'No hay medicamentos registrados'
                                                    : 'No se encontraron resultados'
                                            }}
                                        </strong>

                                        <p>
                                            {{
                                                totalMedicamentos === 0
                                                    ? 'El catálogo todavía está vacío.'
                                                    : 'Intenta modificar los filtros.'
                                            }}
                                        </p>

                                        <button
                                            v-if="totalMedicamentos > 0"
                                            type="button"
                                            class="med-boton med-boton-secundario"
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

                <footer class="med-paginacion">

                    <span>
                        Mostrando
                        <strong>{{ primerRegistro }}–{{ ultimoRegistro }}</strong>
                        de {{ medicamentosFiltrados.length }} resultados
                    </span>

                    <div class="med-paginas">

                        <button
                            type="button"
                            aria-label="Página anterior"
                            :disabled="paginaActual === 1"
                            @click="cambiarPagina(paginaActual - 1)"
                        >
                            ‹
                        </button>

                        <button
                            v-for="numero in paginasVisibles"
                            :key="numero"
                            type="button"
                            :class="{ actual: paginaActual === numero }"
                            :aria-current="paginaActual === numero ? 'page' : undefined"
                            @click="cambiarPagina(numero)"
                        >
                            {{ numero }}
                        </button>

                        <button
                            type="button"
                            aria-label="Página siguiente"
                            :disabled="paginaActual === totalPaginas"
                            @click="cambiarPagina(paginaActual + 1)"
                        >
                            ›
                        </button>

                    </div>

                </footer>



            </section>

        
            <!-- FICHA DEL MEDICAMENTO -->

            <dialog
                ref="fichaRef"
                class="med-ficha"
                @close="medicamentoConsultado = null"
            >

                <template v-if="medicamentoConsultado">

                    <header class="med-ficha-encabezado">

                        <div class="med-ficha-identidad">

                            <div class="med-ficha-icono">
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.medicamento" />
                                </svg>
                            </div>

                            <div>
                                <span class="med-etiqueta-analisis">
                                    FICHA FARMACÉUTICA
                                </span>

                                <h2>
                                    {{ medicamentoConsultado.nombre }}
                                </h2>

                                <p>
                                    {{ medicamentoConsultado.concentracion }}
                                    ·
                                    {{ medicamentoConsultado.forma_farmaceutica }}
                                </p>
                            </div>

                        </div>

                        <button
                            type="button"
                            class="med-boton-icono"
                            aria-label="Cerrar ficha"
                            @click="cerrarFicha"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.cerrar" />
                            </svg>
                        </button>

                    </header>

                    <div class="med-ficha-contenido">

                        <div class="med-ficha-subtitulo">
                            <div class="med-icono-seccion">
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.lista" />
                                </svg>
                            </div>

                            <div>
                                <h3>Antecedentes del medicamento</h3>
                                <p>Información registrada en FarmaControl.</p>
                            </div>
                        </div>

                        <dl class="med-ficha-grid">

                            <div
                                v-for="detalle in detallesMedicamento"
                                :key="detalle.etiqueta"
                                class="med-ficha-dato"
                            >
                                <dt>{{ detalle.etiqueta }}</dt>

                                <dd>{{ detalle.valor ?? '—' }}</dd>
                            </div>

                        </dl>

                    </div>

                    <footer class="med-ficha-pie">

                        <button
                            type="button"
                            class="med-boton med-boton-secundario"
                            @click="cerrarFicha"
                        >
                            Cerrar
                        </button>

                        <button
                            v-if="puedeAdministrarMedicamentos"
                            type="button"
                            class="med-boton med-boton-principal"
                            @click="editarDesdeFicha(medicamentoConsultado)"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.editar" />
                            </svg>

                            Editar medicamento
                        </button>

                    </footer>

                </template>

            </dialog>


        </main>
    </FarmaLayout>
</template>

<style scoped>
/* ==================================================
   1. ESTRUCTURA GENERAL
   ================================================== */

.med-pagina {
    display: grid;
    gap: 18px;
    width: 100%;
    min-width: 0;
    color: var(--fc-text);
    font-family: var(--fc-font, 'Lato', Arial, sans-serif);
}

.med-pagina *,
.med-pagina *::before,
.med-pagina *::after {
    box-sizing: border-box;
}

.med-punto {
    display: inline-block;
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
    flex-shrink: 0;
}

/* ==================================================
   2. BANNER PRINCIPAL
   ================================================== */

.med-banner {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 180px;
    align-items: center;
    gap: 24px;
    padding: 26px 28px;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: linear-gradient(
        115deg,
        var(--fc-light) 0%,
        #ffffff 95%
    );
}

.med-banner-contenido {
    min-width: 0;
}

.med-entorno {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 14px;
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .5px;
    text-transform: uppercase;
}

.med-ruta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
    color: var(--fc-muted);
    font-size: 12px;
}

.med-ruta span {
    color: var(--fc-primary);
}

.med-banner h1 {
    margin: 0 0 10px;
    color: var(--fc-heading);
    font-size: 30px;
    font-weight: 900;
    letter-spacing: -.7px;
    line-height: 1.2;
}

.med-descripcion {
    max-width: 650px;
    margin: 0 0 20px;
    color: var(--fc-muted);
    font-size: 14px;
    line-height: 1.7;
}

.med-banner-ilustracion {
    display: grid;
    place-items: center;
    width: 180px;
    max-width: 100%;
    pointer-events: none;
}

.med-banner-ilustracion > svg {
    display: block;
    width: 170px;
    height: 153px;
    max-width: 100%;
}

/* ==================================================
   3. BOTONES
   ================================================== */

.med-boton {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 44px;
    padding: 10px 18px;
    border: 1px solid transparent;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.4;
    cursor: pointer;
    transition:
        background-color .2s ease,
        border-color .2s ease;
}

.med-boton svg,
.med-boton-icono svg,
.med-icono-seccion svg,
.med-indicador-icono svg,
.med-icono-medicamento svg,
.med-icono-vacio svg,
.med-alerta > svg,
.med-buscador > svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.med-boton-principal {
    color: white;
    background: var(--fc-accent);
    border-color: var(--fc-accent);
}

.med-boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
    border-color: var(--fc-hover);
}

.med-boton-registro {
    width: 280px;
    max-width: 100%;
}

.med-boton-secundario {
    color: var(--fc-primary);
    background: white;
    border-color: var(--fc-border);
}

.med-boton-secundario:hover:not(:disabled) {
    background: var(--fc-light);
}

.med-boton-icono {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    padding: 0;
    border: 1px solid transparent;
    border-radius: 8px;
    background: transparent;
    color: inherit;
    cursor: pointer;
}

.med-boton-icono:hover {
    background: rgba(100, 116, 139, .08);
}

.med-boton-pequeno {
    min-height: 34px;
    padding: 7px 10px;
    font-size: 12px;
    white-space: nowrap;
}

.med-boton-pequeno svg {
    width: 15px;
    height: 15px;
}

.med-boton-desactivar {
    color: #b91c1c;
    background: #ffffff;
    border-color: #f2c7c7;
}

.med-boton-desactivar:hover:not(:disabled) {
    background: #fce8e8;
}

.med-boton-activar {
    color: #166534;
    background: #ffffff;
    border-color: #c6e3ce;
}

.med-boton-activar:hover:not(:disabled) {
    background: #e4f3e8;
}

.med-pagina button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.med-pagina button:focus-visible,
.med-pagina input:focus-visible,
.med-pagina select:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 2px;
}

/* ==================================================
   4. INDICADORES
   ================================================== */

.med-indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.med-indicador {
    position: relative;
    min-width: 0;
    min-height: 142px;
    padding: 18px;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: #ffffff;
}

.med-indicador-icono {
    position: absolute;
    top: 14px;
    right: 14px;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 9px;
}

.med-color-principal {
    color: var(--fc-primary);
    background: var(--fc-light);
}

.med-color-verde {
    color: #166534;
    background: #e4f3e8;
}

.med-color-rojo {
    color: #b91c1c;
    background: #fce8e8;
}

.med-color-naranja {
    color: #92400e;
    background: #fff1dc;
}

.med-indicador-titulo {
    display: flex;
    align-items: center;
    min-height: 36px;
    padding-right: 40px;
    color: var(--fc-text);
    font-size: 13px;
    font-weight: 700;
}

.med-indicador-numero {
    display: block;
    margin: 8px 0 4px;
    color: var(--fc-heading);
    font-size: 32px;
    font-weight: 900;
    line-height: 1.15;
}

.med-indicador p {
    margin: 0;
    color: var(--fc-muted);
    font-size: 12px;
    line-height: 1.5;
}

/* ==================================================
   5. TARJETAS
   ================================================== */

.med-tarjeta {
    min-width: 0;
    overflow: hidden;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: #ffffff;
}

.med-tarjeta-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding: 22px;
}

.med-titulo-icono {
    display: flex;
    align-items: center;
    gap: 12px;
}

.med-icono-seccion {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.med-tarjeta-encabezado h2 {
    margin: 0;
    color: var(--fc-heading);
    font-size: 18px;
    font-weight: 800;
}

.med-tarjeta-encabezado p {
    margin: 5px 0 0;
    color: var(--fc-muted);
    font-size: 13px;
    line-height: 1.5;
}

.med-contador {
    padding: 7px 12px;
    border-radius: 20px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 12px;
    font-weight: 700;
}

/* ==================================================
   6. ALERTAS
   ================================================== */

.med-alerta {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 18px;
    border: 1px solid;
    border-radius: 10px;
    font-size: 13px;
    line-height: 1.6;
}

.med-alerta p {
    margin: 3px 0 0;
}

.med-alerta-exito {
    color: #166534;
    background: #e4f3e8;
    border-color: #c6e3ce;
}

.med-alerta-advertencia {
    color: #92400e;
    background: #fff1dc;
    border-color: #f0d8b0;
}

.med-alerta-informacion {
    color: var(--fc-primary);
    background: var(--fc-light);
    border-color: var(--fc-border);
}

.med-alerta .med-boton-icono {
    margin-left: auto;
}

.med-lista-errores {
    margin: 8px 0 0;
    padding-left: 18px;
    list-style: disc;
}

/* ==================================================
   7. FORMULARIOS
   ================================================== */

.med-formulario-tarjeta {
    scroll-margin-top: 95px;
}

.med-formulario-tarjeta > .med-tarjeta-encabezado {
    border-bottom: 1px solid var(--fc-border);
    background: linear-gradient(
        110deg,
        var(--fc-light),
        white
    );
}

.med-formulario {
    display: grid;
    gap: 24px;
    padding: 24px;
}

.med-formulario-seccion {
    display: grid;
    gap: 14px;
}

.med-formulario-seccion + .med-formulario-seccion {
    padding-top: 24px;
    border-top: 1px solid var(--fc-border);
}

/* BANNERS DE IDENTIFICACIÓN, INVENTARIO Y CLASIFICACIÓN */

.med-banner-seccion {
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 76px;
    padding: 14px 16px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: linear-gradient(
        110deg,
        var(--fc-light) 0%,
        #ffffff 100%
    );
}

.med-banner-seccion-icono {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border-radius: 9px;
    background: var(--fc-sidebar-active);
    color: var(--fc-primary);
}

.med-banner-seccion-icono svg {
    display: block;
    width: 23px;
    height: 23px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.med-banner-seccion-texto {
    display: grid;
    gap: 5px;
    min-width: 0;
}

.med-banner-seccion-texto h3 {
    margin: 0;
    color: var(--fc-primary);
    font-size: 15px;
    font-weight: 800;
    line-height: 1.4;
}

.med-banner-seccion-texto p {
    margin: 0;
    color: var(--fc-muted);
    font-size: 12px;
    line-height: 1.5;
}

/* CAMPOS DEL FORMULARIO */

.med-campos-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.med-campos-dos {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

.med-campo {
    display: grid;
    align-content: start;
    gap: 7px;
    min-width: 0;
}

.med-campo label {
    color: var(--fc-text);
    font-size: 13px;
    font-weight: 700;
}

.med-campo small {
    color: var(--fc-muted);
    font-size: 12px;
    line-height: 1.5;
}

.med-campo input,
.med-campo select,
.med-filtros input,
.med-filtros select {
    width: 100%;
    min-width: 0;
    min-height: 44px;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #ffffff;
    color: var(--fc-text);
    font-family: inherit;
    font-size: 13px;
}

.med-campo input::placeholder,
.med-filtros input::placeholder {
    color: #64748b;
}

.med-campo input[aria-invalid="true"] {
    border-color: #b91c1c;
}

.med-campo select:disabled {
    background: #f1f5f9;
    color: #64748b;
    cursor: not-allowed;
}

.med-obligatorio,
.med-error {
    color: #b91c1c;
}

.med-error {
    font-size: 12px;
    line-height: 1.5;
}

.med-clasificacion {
    display: grid;
    gap: 18px;
    padding: 18px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: var(--fc-background);
}

.med-formulario-acciones {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding-top: 20px;
    border-top: 1px solid var(--fc-border);
}

.med-nota {
    color: var(--fc-muted);
    font-size: 12px;
}

.med-grupo-botones {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

/* ==================================================
   8. FILTROS
   ================================================== */

.med-filtros {
    display: grid;
    grid-template-columns:
        minmax(180px, 1.5fr)
        repeat(3, minmax(130px, 1fr))
        auto;
    gap: 10px;
    padding: 0 22px 20px;
}

.med-buscador {
    position: relative;
    min-width: 0;
}

.med-buscador > svg {
    position: absolute;
    top: 12px;
    left: 12px;
    color: var(--fc-muted);
    pointer-events: none;
}

.med-buscador input {
    padding-left: 40px;
}

/* ==================================================
   9. TABLA
   ================================================== */

.med-tabla-contenedor {
    width: 100%;
    overflow-x: auto;
}

.med-tabla {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    text-align: left;
}

.med-tabla th {
    padding: 13px 15px;
    border-top: 1px solid var(--fc-border);
    border-bottom: 1px solid var(--fc-border);
    background: var(--fc-light);
    color: var(--fc-primary);
    font-weight: 800;
    white-space: nowrap;
}

.med-tabla td {
    padding: 15px;
    border-bottom: 1px solid #e2e8f0;
    color: var(--fc-text);
    vertical-align: middle;
    line-height: 1.5;
}

.med-tabla tbody tr:hover {
    background: #f8fafc;
}

.med-codigo {
    color: var(--fc-primary);
    font-weight: 700;
    white-space: nowrap;
}

.med-nombre {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 170px;
}

.med-icono-medicamento {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.med-icono-medicamento svg {
    width: 18px;
    height: 18px;
}

.med-precio {
    font-weight: 700;
    white-space: nowrap;
}

.med-receta {
    display: block;
    margin-top: 6px;
    color: var(--fc-muted);
    font-size: 12px;
}

.med-acciones-tabla {
    display: flex;
    align-items: center;
    gap: 6px;
}

/* ==================================================
   10. ESTADOS
   ================================================== */

.med-estado {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.5;
    white-space: nowrap;
}

.estado-verde {
    color: #166534;
    background: #e4f3e8;
}

.estado-rojo {
    color: #b91c1c;
    background: #fce8e8;
}

.estado-naranja {
    color: #92400e;
    background: #fff1dc;
}

.estado-gris {
    color: #475569;
    background: #f1f5f9;
}

/* ==================================================
   11. RESULTADOS
   ================================================== */

.med-sin-resultados {
    display: grid;
    justify-items: center;
    gap: 12px;
    padding: 42px 18px;
    text-align: center;
}

.med-icono-vacio {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.med-sin-resultados strong {
    color: var(--fc-heading);
    font-size: 15px;
}

.med-sin-resultados p {
    margin: 0;
    color: var(--fc-muted);
    font-size: 13px;
}

.med-tabla-pie {
    padding: 15px 22px;
    color: var(--fc-muted);
    font-size: 12px;
}

/* ==================================================
   12. DISEÑO RESPONSIVO
   ================================================== */

@media (max-width: 1200px) {
    .med-indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .med-filtros {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .med-buscador {
        grid-column: 1 / -1;
    }
}

@media (max-width: 900px) {
    .med-campos-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .med-banner {
        grid-template-columns: minmax(0, 1fr) 130px;
        padding: 22px;
    }

    .med-banner-ilustracion {
        width: 130px;
    }

    .med-banner-ilustracion > svg {
        width: 130px;
        height: 117px;
    }
}

@media (max-width: 600px) {
    .med-banner {
        grid-template-columns: minmax(0, 1fr);
        padding: 20px;
    }

    .med-banner h1 {
        font-size: 26px;
    }

    .med-banner-ilustracion {
        display: none;
    }

    .med-boton-registro {
        width: 100%;
    }

    .med-campos-grid,
    .med-campos-dos,
    .med-filtros {
        grid-template-columns: minmax(0, 1fr);
    }

    .med-formulario,
    .med-tarjeta-encabezado {
        padding: 16px;
    }

    .med-filtros {
        padding: 0 16px 16px;
    }

    .med-formulario-acciones {
        align-items: stretch;
        flex-direction: column;
    }

    .med-grupo-botones > button {
        flex: 1;
    }

    .med-indicador {
        padding: 14px;
    }

    .med-indicador-numero {
        font-size: 28px;
    }
}

@media (max-width: 380px) {
    .med-indicadores {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (prefers-reduced-motion: reduce) {
    .med-boton {
        transition: none;
    }
}

/* ANÁLISIS DEL CATÁLOGO */

.med-indicador-interactivo {
    cursor: pointer;
    transition: border-color .2s, box-shadow .2s;
}

.med-indicador-interactivo:hover {
    border-color: var(--fc-accent);
    box-shadow: 0 4px 14px rgba(35, 76, 99, .07);
}

.med-indicador-interactivo:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

.med-analisis {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.med-panel-analisis {
    min-width: 0;
    padding: 22px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
}

.med-analisis-encabezado {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 14px;
    margin-bottom: 22px;
}

.med-etiqueta-analisis {
    display: block;
    margin-bottom: 7px;
    color: var(--fc-primary);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .8px;
}

.med-analisis-encabezado h2 {
    margin: 0;
    color: var(--fc-heading);
    font-size: 18px;
    font-weight: 800;
}

.med-analisis-encabezado p {
    margin: 7px 0 0;
    color: var(--fc-muted);
    font-size: 12px;
    line-height: 1.6;
}

.med-composicion {
    display: grid;
    grid-template-columns: 150px minmax(0, 1fr);
    align-items: center;
    gap: 24px;
}

.med-grafico-circular {
    position: relative;
    width: 150px;
    height: 150px;
}

.med-grafico-circular > svg {
    display: block;
    width: 100%;
    height: 100%;
}

.med-grafico-centro {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    pointer-events: none;
}

.med-grafico-centro strong {
    color: var(--fc-heading);
    font-size: 30px;
    font-weight: 900;
}

.med-grafico-centro span {
    color: var(--fc-muted);
    font-size: 12px;
}

.med-leyenda {
    display: grid;
    gap: 10px;
}

.med-leyenda-fila {
    display: flex;
    align-items: center;
    gap: 9px;
    width: 100%;
    padding: 9px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: var(--fc-text);
    font-size: 13px;
    text-align: left;
    cursor: pointer;
}

.med-leyenda-fila:hover {
    background: var(--fc-background);
}

.med-leyenda-fila strong {
    margin-left: auto;
    color: var(--fc-heading);
    font-weight: 800;
}

.med-leyenda-punto {
    width: 10px;
    height: 10px;
    border-radius: 3px;
    flex-shrink: 0;
}

.med-leyenda-punto.principal {
    background: var(--fc-accent);
}

.med-leyenda-punto.neutro {
    background: #E4EBEF;
}

.med-leyenda-total {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 14px 9px 0;
    border-top: 1px solid var(--fc-border);
    color: var(--fc-muted);
    font-size: 12px;
}

.med-leyenda-total strong {
    color: var(--fc-heading);
    font-size: 14px;
}

.med-distribucion {
    display: grid;
    gap: 15px;
}

.med-distribucion-fila {
    display: grid;
    gap: 7px;
    width: 100%;
    padding: 0;
    border: 0;
    background: transparent;
    text-align: left;
    cursor: pointer;
}

.med-distribucion-texto {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    color: var(--fc-text);
    font-size: 13px;
}

.med-distribucion-texto strong {
    color: var(--fc-heading);
    font-weight: 800;
}

.med-distribucion-fila:hover .med-distribucion-texto {
    color: var(--fc-primary);
}

.med-distribucion-fila small {
    color: var(--fc-muted);
    font-size: 11px;
}

.med-barra-fondo {
    height: 9px;
    overflow: hidden;
    border-radius: 20px;
    background: #EEF2F5;
}

.med-barra-valor {
    height: 100%;
    border-radius: inherit;
    transition: width .3s ease;
}

.barra-principal {
    background: var(--fc-decoracion);
}

.barra-verde {
    background: #79A98A;
}

.barra-naranja {
    background: #D6AA70;
}

/* CATÁLOGO Y FILTROS RÁPIDOS */

#med-catalogo {
    scroll-margin-top: 95px;
}

.med-filtros-rapidos {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    padding: 0 22px 18px;
}

.med-filtros-rapidos > button {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 13px;
    border: 1px solid transparent;
    border-radius: 8px;
    background: transparent;
    color: var(--fc-muted);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.med-filtros-rapidos > button.seleccionado {
    background: var(--fc-light);
    border-color: var(--fc-border);
    color: var(--fc-primary);
}

.med-filtros-rapidos > button span {
    min-width: 22px;
    padding: 3px 6px;
    border-radius: 6px;
    background: rgba(100, 116, 139, .09);
    font-size: 11px;
    text-align: center;
}

.med-cantidad-registros {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-left: auto;
    color: var(--fc-muted);
    font-size: 12px;
}

.med-cantidad-registros select {
    padding: 7px 10px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: white;
    color: var(--fc-text);
    font-size: 12px;
}

/* TABLA PROFESIONAL */

.med-tabla-compacta {
    min-width: 790px;
}

.med-tabla-compacta td {
    padding: 16px 14px;
}

.med-identificacion {
    display: grid;
    gap: 4px;
    min-width: 0;
}

.med-nombre-enlace {
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--fc-heading);
    font-size: 14px;
    font-weight: 800;
    text-align: left;
    cursor: pointer;
}

.med-nombre-enlace:hover {
    color: var(--fc-primary);
    text-decoration: underline;
}

.med-detalle-producto {
    color: var(--fc-muted);
    font-size: 12px;
}

.med-identificacion .med-codigo {
    font-size: 10px;
    letter-spacing: .3px;
}

.med-tabla-compacta .med-icono-medicamento {
    width: 40px;
    height: 40px;
    border-radius: 10px;
}

.med-tabla-compacta .med-estado {
    white-space: normal;
}

.med-columna-acciones {
    width: 90px;
    text-align: center;
}

.med-menu-disparador {
    margin: 0 auto;
    border: 1px solid var(--fc-border);
    background: white;
    color: var(--fc-primary);
}

.med-menu-acciones {
    display: grid;
    gap: 4px;
    width: 185px;
    margin-top: 8px;
    padding: 6px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: white;
    box-shadow: 0 4px 16px rgba(23, 43, 56, .09);
    text-align: left;
}

.med-menu-acciones button {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    padding: 9px;
    border: 0;
    border-radius: 6px;
    background: white;
    color: var(--fc-text);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    cursor: pointer;
}

.med-menu-acciones button:hover {
    background: var(--fc-light);
}

.med-menu-acciones svg,
.med-ficha-icono svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.med-menu-acciones .med-accion-peligro {
    color: #B91C1C;
}

.med-menu-acciones .med-accion-exito {
    color: #166534;
}

/* PAGINACIÓN */

.med-paginacion {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    padding: 18px 22px;
    color: var(--fc-muted);
    font-size: 12px;
}

.med-paginacion strong {
    color: var(--fc-heading);
}

.med-paginas {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}

.med-paginas button {
    display: grid;
    place-items: center;
    min-width: 32px;
    height: 32px;
    padding: 5px 9px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: white;
    color: var(--fc-primary);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.med-paginas button.actual {
    background: var(--fc-accent);
    border-color: var(--fc-accent);
    color: white;
}

.med-paginas button:hover:not(:disabled):not(.actual) {
    background: var(--fc-light);
}

/* FICHA DETALLADA */

.med-ficha {
    position: fixed;
    inset: 0;
    width: min(760px, calc(100% - 32px));
    max-height: 88dvh;
    margin: auto;
    padding: 0;
    overflow: auto;
    border: 1px solid var(--fc-border);
    border-radius: 16px;
    background: white;
    color: var(--fc-text);
    box-shadow: 0 20px 60px rgba(23, 43, 56, .18);
}

.med-ficha::backdrop {
    background: rgba(23, 43, 56, .40);
    backdrop-filter: blur(3px);
}

.med-ficha-encabezado {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 25px;
    border-bottom: 1px solid var(--fc-border);
    background: linear-gradient(
        115deg,
        var(--fc-light),
        white
    );
}

.med-ficha-identidad {
    display: flex;
    align-items: center;
    gap: 16px;
}

.med-ficha-icono {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    flex-shrink: 0;
    border-radius: 13px;
    background: var(--fc-sidebar-active);
    color: var(--fc-primary);
}

.med-ficha-icono svg {
    width: 29px;
    height: 29px;
}

.med-ficha-encabezado h2 {
    margin: 0;
    color: var(--fc-heading);
    font-size: 25px;
    font-weight: 900;
}

.med-ficha-encabezado p {
    margin: 7px 0 0;
    color: var(--fc-muted);
    font-size: 13px;
}

.med-ficha-contenido {
    padding: 24px;
}

.med-ficha-subtitulo {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    margin-bottom: 18px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: var(--fc-background);
}

.med-ficha-subtitulo h3 {
    margin: 0;
    color: var(--fc-primary);
    font-size: 15px;
    font-weight: 800;
}

.med-ficha-subtitulo p {
    margin: 5px 0 0;
    color: var(--fc-muted);
    font-size: 12px;
}

.med-ficha-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin: 0;
}

.med-ficha-dato {
    padding: 14px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: white;
}

.med-ficha-dato dt {
    margin-bottom: 7px;
    color: var(--fc-muted);
    font-size: 12px;
}

.med-ficha-dato dd {
    margin: 0;
    color: var(--fc-heading);
    font-size: 14px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.med-ficha-pie {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    padding: 18px 24px;
    border-top: 1px solid var(--fc-border);
}

/* ADAPTACIÓN RESPONSIVA */

@media (max-width: 1150px) {
    .med-composicion {
        grid-template-columns: 125px minmax(0, 1fr);
        gap: 12px;
    }

    .med-grafico-circular {
        width: 125px;
        height: 125px;
    }
}

@media (max-width: 950px) {
    .med-analisis {
        grid-template-columns: minmax(0, 1fr);
    }

    .med-composicion {
        grid-template-columns: 150px minmax(0, 1fr);
        gap: 24px;
    }

    .med-grafico-circular {
        width: 150px;
        height: 150px;
    }
}

@media (max-width: 600px) {
    .med-panel-analisis {
        padding: 16px;
    }

    .med-composicion {
        grid-template-columns: minmax(0, 1fr);
        justify-items: center;
    }

    .med-leyenda {
        width: 100%;
    }

    .med-filtros-rapidos {
        padding: 0 16px 16px;
    }

    .med-cantidad-registros {
        margin-left: 0;
    }

    .med-paginacion {
        justify-content: center;
        padding: 16px;
    }

    .med-ficha-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .med-ficha-encabezado,
    .med-ficha-contenido {
        padding: 16px;
    }

    .med-ficha-encabezado h2 {
        font-size: 20px;
    }

    .med-ficha-icono {
        width: 42px;
        height: 42px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .med-indicador-interactivo,
    .med-barra-valor {
        transition: none;
    }
}

</style>