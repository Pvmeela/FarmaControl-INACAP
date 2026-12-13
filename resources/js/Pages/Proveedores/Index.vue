<script setup>
import { computed, ref, watch, nextTick } from 'vue'
import { Head, useForm, usePage, router } from '@inertiajs/vue3'

import FarmaLayout from '../../Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import GraficoModulo from '@/Components/GraficoModulo.vue'
import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'
import FormularioSeccion from '@/Components/FormularioSeccion.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import PaginacionModulo from '@/Components/PaginacionModulo.vue'

const props = defineProps({
    proveedores: {
        type: Array,
        default: () => [],
    },
})

const page = usePage()

const busqueda = ref('')
const filtroEstado = ref('todos')
const filtroTipo = ref('todos')

const mostrarFormulario = ref(false)
const editando = ref(null)
const cambiandoEstado = ref(null)
const formularioRef = ref(null)

const paginaActual = ref(1)
const registrosPorPagina = ref(10)

const puedeGestionar = computed(() =>
    ['Administrador', 'Quimico Farmaceutico']
        .includes(page.props.auth?.user?.rol)
)

const tipos = {
    laboratorio: 'Laboratorio',
    drogueria: 'Droguería',
    distribuidor: 'Distribuidor',
    cenabast: 'CENABAST',
    otro: 'Otro',
}

const iconos = {
    proveedores: 'M3 5h12v12H3zM15 9h4l3 4v4h-7M5 19a2 2 0 1 0 4 0a2 2 0 1 0-4 0M16 19a2 2 0 1 0 4 0a2 2 0 1 0-4 0',
    edificio: 'M3 21h18M5 21V5l14-2v18M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1M10 21v-3h4v3',
    activo: 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M8 12l3 3 5-6',
    inactivo: 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M8 12h8',
    sanitario: 'M12 3l8 3v6c0 5-8 9-8 9s-8-4-8-9V6zM8 12l3 3 5-6',
    comercial: 'M3 5h18v14H3zM7 9h4M7 13h10M15 9h2',
    ubicacion: 'M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0ZM12 7a3 3 0 1 0 0 6a3 3 0 1 0 0-6',
    contacto: 'M12 3a4 4 0 1 0 0 8a4 4 0 0 0 0-8M4 21v-2a8 8 0 0 1 16 0v2',
    documento: 'M5 3h14v18H5zM8 8h8M8 12h8M8 16h5',
    listado: 'M3 4h18v16H3zM7 8h10M7 12h10M7 16h10',
    buscar: 'M10.5 3a7.5 7.5 0 1 0 0 15a7.5 7.5 0 0 0 0-15M16 16l5 5',
    editar: 'M13 6l5 5M4 20l5-1L21 7l-5-5L4 14z',
    agregar: 'M12 5v14M5 12h14',
    cerrar: 'M6 6l12 12M18 6L6 18',
    guardar: 'M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8',
    informacion: 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M12 11v6M12 7h.01',
}

/* ==================================================
   CONFIGURACIÓN DEL FORMULARIO
================================================== */

const secciones = [
    {
        titulo: 'Antecedentes comerciales',
        descripcion: 'Identificación y datos comerciales del proveedor.',
        icono: 'comercial',
        campos: [
            {
                nombre: 'rut',
                etiqueta: 'RUT',
                requerido: true,
                max: 12,
                placeholder: '76.123.456-0',
            },
            {
                nombre: 'razon_social',
                etiqueta: 'Razón social',
                requerido: true,
                max: 200,
                placeholder: 'Razón social del proveedor',
            },
            {
                nombre: 'nombre_comercial',
                etiqueta: 'Nombre comercial',
                max: 150,
                placeholder: 'Nombre comercial',
            },
        ],
    },
    {
        titulo: 'Dirección y ubicación',
        descripcion: 'Datos de ubicación física del proveedor.',
        icono: 'ubicacion',
        campos: [
            {
                nombre: 'direccion',
                etiqueta: 'Calle o avenida',
                max: 255,
                placeholder: 'Nombre de la calle',
            },
            {
                nombre: 'numero_direccion',
                etiqueta: 'Número',
                max: 20,
                placeholder: 'Número de dirección',
            },
            {
                nombre: 'complemento_direccion',
                etiqueta: 'Oficina, local o departamento',
                max: 100,
                placeholder: 'Información complementaria',
            },
            {
                nombre: 'comuna',
                etiqueta: 'Comuna',
                max: 100,
                placeholder: 'Comuna',
            },
        ],
    },
    {
        titulo: 'Información de contacto',
        descripcion: 'Medios de comunicación para la gestión de compras.',
        icono: 'contacto',
        campos: [
            {
                nombre: 'telefono',
                etiqueta: 'Teléfono',
                max: 30,
                tipo: 'tel',
                placeholder: '+56',
            },
            {
                nombre: 'email',
                etiqueta: 'Correo electrónico',
                tipo: 'email',
                max: 255,
                placeholder: 'correo@proveedor.cl',
            },
            {
                nombre: 'contacto',
                etiqueta: 'Persona de contacto',
                max: 150,
                placeholder: 'Nombre de contacto',
            },
        ],
    },
    {
        titulo: 'Información sanitaria y clasificación',
        descripcion: 'Clasificación comercial y antecedentes sanitarios.',
        icono: 'sanitario',
        campos: [
            {
                nombre: 'autorizacion_sanitaria',
                etiqueta: 'Autorización sanitaria',
                max: 100,
                placeholder: 'Número o referencia de autorización',
            },
        ],
    },
]

const form = useForm({
    rut: '',
    razon_social: '',
    nombre_comercial: '',
    direccion: '',
    numero_direccion: '',
    complemento_direccion: '',
    comuna: '',
    telefono: '',
    email: '',
    contacto: '',
    tipo: 'distribuidor',
    autorizacion_sanitaria: '',
    observaciones: '',
})

/* ==================================================
   INDICADORES
================================================== */

const total = computed(() => props.proveedores.length)

const activos = computed(() =>
    props.proveedores.filter(p => p.activo).length
)

const inactivos = computed(() =>
    total.value - activos.value
)

const conAutorizacion = computed(() =>
    props.proveedores.filter(p =>
        String(p.autorizacion_sanitaria ?? '').trim() !== ''
    ).length
)

const indicadores = computed(() => [
    {
        titulo: 'Total de proveedores',
        valor: total.value,
        descripcion: 'Proveedores registrados',
        icono: 'proveedores',
        filtro: 'todos',
        tipo: 'primary',
    },
    {
        titulo: 'Proveedores activos',
        valor: activos.value,
        descripcion: 'Disponibles para la gestión de compras',
        icono: 'activo',
        filtro: 'activos',
        tipo: 'success',
    },
    {
        titulo: 'Proveedores inactivos',
        valor: inactivos.value,
        descripcion: 'Desactivados en el sistema',
        icono: 'inactivo',
        filtro: 'inactivos',
        tipo: 'danger',
    },
    {
        titulo: 'Con autorización registrada',
        valor: conAutorizacion.value,
        descripcion: 'Antecedente sanitario ingresado',
        icono: 'sanitario',
        filtro: null,
        tipo: 'neutral',
    },
])

function seleccionarIndicador(indicador) {
    if (indicador.filtro === null) return

    filtroEstado.value = indicador.filtro
    filtroTipo.value = 'todos'
    busqueda.value = ''
}

/* ==================================================
   GRÁFICOS
================================================== */

const distribucionEstados = computed(() => [
    {
        etiqueta: 'Activos',
        valor: activos.value,
        clave: 'activos',
    },
    {
        etiqueta: 'Inactivos',
        valor: inactivos.value,
        clave: 'inactivos',
    },
])

const distribucionTipos = computed(() =>
    Object.entries(tipos).map(([clave, etiqueta]) => ({
        etiqueta,
        valor: props.proveedores.filter(
            p => p.tipo === clave
        ).length,
        clave,
    }))
)

function filtrarEstado(estado) {
    filtroEstado.value =
        filtroEstado.value === estado ? 'todos' : estado
}

function filtrarTipo(tipo) {
    filtroTipo.value =
        filtroTipo.value === tipo ? 'todos' : tipo
}

/* ==================================================
   FORMATO Y BÚSQUEDA
================================================== */

function normalizar(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function rutSinFormato(valor) {
    return String(valor ?? '')
        .replace(/[.\s-]/g, '')
        .toUpperCase()
}

function formatearRut(valor) {
    const limpio = rutSinFormato(valor)

    if (limpio.length < 2) return limpio

    const cuerpo = limpio.slice(0, -1)
    const digito = limpio.slice(-1)

    return cuerpo.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
        + '-' + digito
}

function direccionCompleta(proveedor) {
    const calle = [
        proveedor.direccion,
        proveedor.numero_direccion,
    ].filter(Boolean).join(' ')

    return [
        calle,
        proveedor.complemento_direccion,
        proveedor.comuna,
    ].filter(Boolean).join(', ') || '—'
}

const proveedoresFiltrados = computed(() => {
    const texto = normalizar(busqueda.value)

    return props.proveedores.filter(p => {
        const coincide = [
            p.codigo_interno,
            p.rut,
            formatearRut(p.rut),
            rutSinFormato(p.rut),
            p.razon_social,
            p.nombre_comercial,
            p.comuna,
            p.direccion,
            p.numero_direccion,
            p.complemento_direccion,
            direccionCompleta(p),
            p.contacto,
            p.email,
            p.telefono,
            tipos[p.tipo],
        ].some(valor =>
            normalizar(valor).includes(texto)
        )

        const estado =
            filtroEstado.value === 'todos'
            || (filtroEstado.value === 'activos' && p.activo)
            || (filtroEstado.value === 'inactivos' && !p.activo)

        const tipo =
            filtroTipo.value === 'todos'
            || p.tipo === filtroTipo.value

        return coincide && estado && tipo
    })
})

const filtrosActivos = computed(() =>
    busqueda.value !== ''
    || filtroEstado.value !== 'todos'
    || filtroTipo.value !== 'todos'
)

const filtrosRapidos = computed(() => [
    {
        etiqueta: 'Todos',
        valor: 'todos',
        cantidad: total.value,
    },
    {
        etiqueta: 'Activos',
        valor: 'activos',
        cantidad: activos.value,
    },
    {
        etiqueta: 'Inactivos',
        valor: 'inactivos',
        cantidad: inactivos.value,
    },
])

function limpiarFiltros() {
    busqueda.value = ''
    filtroEstado.value = 'todos'
    filtroTipo.value = 'todos'
    paginaActual.value = 1
}

/* ==================================================
   PAGINACIÓN
================================================== */

const totalPaginas = computed(() =>
    Math.max(
        1,
        Math.ceil(
            proveedoresFiltrados.value.length
            / registrosPorPagina.value
        )
    )
)

const proveedoresPaginados = computed(() => {
    const inicio =
        (paginaActual.value - 1) * registrosPorPagina.value

    return proveedoresFiltrados.value.slice(
        inicio,
        inicio + registrosPorPagina.value
    )
})

const primerRegistro = computed(() =>
    proveedoresFiltrados.value.length
        ? (paginaActual.value - 1) * registrosPorPagina.value + 1
        : 0
)

const ultimoRegistro = computed(() =>
    Math.min(
        paginaActual.value * registrosPorPagina.value,
        proveedoresFiltrados.value.length
    )
)

watch(
    [busqueda, filtroEstado, filtroTipo, registrosPorPagina],
    () => {
        paginaActual.value = 1
    }
)

watch(totalPaginas, valor => {
    if (paginaActual.value > valor) {
        paginaActual.value = valor
    }
})

function cambiarPagina(pagina) {
    if (pagina >= 1 && pagina <= totalPaginas.value) {
        paginaActual.value = pagina
    }
}

/* ==================================================
   GESTIÓN DE PROVEEDORES
================================================== */

async function desplazarFormulario() {
    await nextTick()

    formularioRef.value?.scrollIntoView({
        behavior: window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches ? 'auto' : 'smooth',
        block: 'start',
    })
}

function nuevoProveedor() {
    if (!puedeGestionar.value || form.processing) return

    editando.value = null
    form.reset()
    form.clearErrors()
    mostrarFormulario.value = true

    desplazarFormulario()
}

function editarProveedor(proveedor) {
    if (!puedeGestionar.value || form.processing) return

    editando.value = proveedor.id

    Object.keys(form.data()).forEach(campo => {
        form[campo] = proveedor[campo] ?? ''
    })

    form.clearErrors()
    mostrarFormulario.value = true

    desplazarFormulario()
}

function cerrarFormulario() {
    mostrarFormulario.value = false
    editando.value = null
    form.reset()
    form.clearErrors()
}

function guardar() {
    if (!puedeGestionar.value || form.processing) return

    const opciones = {
        preserveScroll: true,
        onSuccess: cerrarFormulario,
    }

    if (editando.value) {
        form.put(`/proveedores/${editando.value}`, opciones)
    } else {
        form.post('/proveedores', opciones)
    }
}

function cambiarEstado(proveedor) {
    if (!puedeGestionar.value || cambiandoEstado.value !== null) {
        return
    }

    const accion = proveedor.activo
        ? 'desactivar'
        : 'activar'

    if (!confirm(`¿Deseas ${accion} este proveedor?`)) return

    cambiandoEstado.value = proveedor.id

    router.patch(`/proveedores/${proveedor.id}/estado`, {}, {
        preserveScroll: true,
        onFinish: () => {
            cambiandoEstado.value = null
        },
    })
}
</script>

<template>
    <Head title="Proveedores" />

    <FarmaLayout
        :ocultar-encabezado="true"
        titulo="Proveedores"
        subtitulo="Administración de proveedores y abastecimiento farmacéutico."
    >
        <div class="fc-page pv-page">

            <!-- ENCABEZADO -->

            <EncabezadoModulo
                titulo="Proveedores"
                descripcion="Administra los antecedentes comerciales, datos de contacto y disponibilidad de los proveedores vinculados al abastecimiento farmacéutico."
                seccion="Compras y abastecimiento"
                :icono="iconos.proveedores"
            >
                <button
                    v-if="puedeGestionar"
                    type="button"
                    class="fc-btn fc-btn-primary fc-btn-accion-principal"
                    :disabled="form.processing"
                    :aria-expanded="mostrarFormulario"
                    @click="mostrarFormulario
                        ? cerrarFormulario()
                        : nuevoProveedor()"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="mostrarFormulario
                            ? iconos.cerrar
                            : iconos.agregar"
                        />
                    </svg>

                    {{ mostrarFormulario
                        ? 'Cerrar formulario'
                        : 'Registrar proveedor'
                    }}
                </button>
            </EncabezadoModulo>

            <!-- MENSAJES -->

            <div
                v-if="page.props.flash?.success"
                class="fc-alert fc-alert-success pv-message"
                role="status"
            >
                <svg viewBox="0 0 24 24">
                    <path :d="iconos.activo" />
                </svg>

                {{ page.props.flash.success }}
            </div>

            <!-- INDICADORES -->

            <div class="fc-stats-grid">
                <IndicadorModulo
                    v-for="indicador in indicadores"
                    :key="indicador.titulo"
                    :titulo="indicador.titulo"
                    :valor="indicador.valor"
                    :descripcion="indicador.descripcion"
                    :icono="iconos[indicador.icono]"
                    :tipo="indicador.tipo"
                    :interactivo="indicador.filtro !== null"
                    :seleccionado="
                        indicador.filtro !== null
                        && filtroEstado === indicador.filtro
                    "
                    @seleccionar="seleccionarIndicador(indicador)"
                />
            </div>

            <!-- FORMULARIO -->

            <div
                v-if="mostrarFormulario && puedeGestionar"
                ref="formularioRef"
                class="pv-form-anchor"
                @keydown.esc="!form.processing && cerrarFormulario()"
            >
                <FormularioIntegrado
                    :titulo="editando
                        ? 'Editar proveedor'
                        : 'Nuevo proveedor'"
                    descripcion="Completa los antecedentes del proveedor. Los campos con * son obligatorios."
                    :icono="editando
                        ? iconos.editar
                        : iconos.edificio"
                    :procesando="form.processing"
                    @cerrar="cerrarFormulario"
                >
                    <form
                        class="pv-form-content"
                        @submit.prevent="guardar"
                    >
                        <FormularioSeccion
                            v-for="seccion in secciones"
                            :key="seccion.titulo"
                            :titulo="seccion.titulo"
                            :descripcion="seccion.descripcion"
                            :icono="iconos[seccion.icono]"
                        >
                            <div class="pv-fields">

                                <label
                                    v-for="campo in seccion.campos"
                                    :key="campo.nombre"
                                    class="pv-field"
                                    :for="`pv-${campo.nombre}`"
                                >
                                    <span class="fc-label">
                                        {{ campo.etiqueta }}

                                        <span
                                            v-if="campo.requerido"
                                            class="pv-required"
                                        >*</span>
                                    </span>

                                    <input
                                        :id="`pv-${campo.nombre}`"
                                        v-model="form[campo.nombre]"
                                        class="fc-input"
                                        :class="{
                                            'fc-input-error':
                                                form.errors[campo.nombre]
                                        }"
                                        :type="campo.tipo || 'text'"
                                        :required="campo.requerido"
                                        :maxlength="campo.max"
                                        :placeholder="campo.placeholder"
                                        :aria-invalid="Boolean(
                                            form.errors[campo.nombre]
                                        )"
                                        @blur="campo.nombre === 'rut'
                                            && (form.rut = formatearRut(form.rut))"
                                    />

                                    <small
                                        v-if="form.errors[campo.nombre]"
                                        class="fc-error-message"
                                    >
                                        {{ form.errors[campo.nombre] }}
                                    </small>
                                </label>

                                <label
                                    v-if="seccion.icono === 'sanitario'"
                                    class="pv-field"
                                    for="pv-tipo"
                                >
                                    <span class="fc-label">
                                        Tipo de proveedor
                                        <span class="pv-required">*</span>
                                    </span>

                                    <select
                                        id="pv-tipo"
                                        v-model="form.tipo"
                                        class="fc-input"
                                        :class="{
                                            'fc-input-error': form.errors.tipo
                                        }"
                                        :aria-invalid="Boolean(form.errors.tipo)"
                                        required
                                    >
                                        <option
                                            v-for="(nombre, valor) in tipos"
                                            :key="valor"
                                            :value="valor"
                                        >
                                            {{ nombre }}
                                        </option>
                                    </select>

                                    <small
                                        v-if="form.errors.tipo"
                                        class="fc-error-message"
                                    >
                                        {{ form.errors.tipo }}
                                    </small>
                                </label>

                            </div>
                        </FormularioSeccion>

                        <FormularioSeccion
                            titulo="Información adicional"
                            descripcion="Antecedentes complementarios del proveedor."
                            :icono="iconos.documento"
                        >
                            <label
                                class="pv-field"
                                for="pv-observaciones"
                            >
                                <span class="fc-label">
                                    Observaciones
                                </span>

                                <textarea
                                    id="pv-observaciones"
                                    v-model="form.observaciones"
                                    class="fc-input"
                                    :class="{
                                        'fc-input-error':
                                            form.errors.observaciones
                                    }"
                                    :aria-invalid="Boolean(
                                        form.errors.observaciones
                                    )"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Ingresa observaciones si corresponde..."
                                ></textarea>

                                <small
                                    v-if="form.errors.observaciones"
                                    class="fc-error-message"
                                >
                                    {{ form.errors.observaciones }}
                                </small>

                                <small class="pv-character-count">
                                    {{ (form.observaciones || '').length }} / 2000
                                </small>
                            </label>
                        </FormularioSeccion>

                        <div class="fc-form-actions pv-form-actions">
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
                                :disabled="form.processing"
                            >
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.guardar" />
                                </svg>

                                {{ form.processing
                                    ? 'Guardando...'
                                    : editando
                                        ? 'Guardar cambios'
                                        : 'Guardar proveedor'
                                }}
                            </button>
                        </div>
                    </form>
                </FormularioIntegrado>
            </div>

            <!-- GRÁFICOS -->

            <div class="pv-analytics">

                <GraficoModulo
                    titulo="Estado de proveedores"
                    descripcion="Distribución según disponibilidad."
                    tipo="dona"
                    unidad="Proveedores"
                    :datos="distribucionEstados"
                    :interactivo="true"
                    :seleccionado="filtroEstado"
                    mensaje-vacio="No existen proveedores registrados."
                    @seleccionar="filtrarEstado"
                >
                    <template #pie>
                        <p class="pv-chart-footer">
                            Selecciona un estado para filtrar el listado.
                        </p>
                    </template>
                </GraficoModulo>

                <GraficoModulo
                    titulo="Tipos de proveedores"
                    descripcion="Clasificación comercial registrada."
                    tipo="barras"
                    unidad="Proveedores"
                    :datos="distribucionTipos"
                    :interactivo="true"
                    :seleccionado="filtroTipo"
                    mensaje-vacio="No existen proveedores para clasificar."
                    @seleccionar="filtrarTipo"
                >
                    <template #pie>
                        <p class="pv-chart-footer">
                            Selecciona una categoría para consultar sus proveedores.
                        </p>
                    </template>
                </GraficoModulo>

            </div>

            <!-- LISTADO -->

            <section class="fc-card pv-list-card">

                <div class="pv-list-header">
                    <div class="pv-heading">
                        <div class="pv-section-icon">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.listado" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="fc-section-title">
                                Listado de proveedores
                            </h2>

                            <p class="fc-description">
                                Consulta y administra los proveedores registrados.
                            </p>
                        </div>
                    </div>

                    <span class="pv-record-count">
                        {{ proveedoresFiltrados.length }} registros
                    </span>
                </div>

                <!-- FILTROS -->

                <div class="pv-filters">

                    <div class="pv-search">
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.buscar" />
                        </svg>

                        <input
                            v-model="busqueda"
                            class="fc-input"
                            placeholder="Buscar código, RUT o proveedor..."
                            aria-label="Buscar proveedor"
                        />

                        <button
                            v-if="busqueda"
                            type="button"
                            class="pv-search-clear"
                            aria-label="Limpiar búsqueda"
                            @click="busqueda = ''"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.cerrar" />
                            </svg>
                        </button>
                    </div>

                    <select
                        v-model="filtroEstado"
                        class="fc-input pv-filter-select"
                        aria-label="Filtrar estado"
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
                        v-model="filtroTipo"
                        class="fc-input pv-filter-select"
                        aria-label="Filtrar tipo de proveedor"
                    >
                        <option value="todos">
                            Todos los tipos
                        </option>

                        <option
                            v-for="(nombre, valor) in tipos"
                            :key="valor"
                            :value="valor"
                        >
                            {{ nombre }}
                        </option>
                    </select>

                    <button
                        v-if="filtrosActivos"
                        type="button"
                        class="fc-btn fc-btn-secondary pv-clear-filters"
                        @click="limpiarFiltros"
                    >
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.cerrar" />
                        </svg>

                        Limpiar
                    </button>
                </div>

                <!-- FILTROS RÁPIDOS -->

                <div class="pv-quick-filters">
                    <button
                        v-for="filtro in filtrosRapidos"
                        :key="filtro.valor"
                        type="button"
                        class="pv-filter-chip"
                        :class="{
                            'pv-chip-active':
                                filtroEstado === filtro.valor
                        }"
                        :aria-pressed="filtroEstado === filtro.valor"
                        @click="filtroEstado = filtro.valor"
                    >
                        {{ filtro.etiqueta }}
                        <span>{{ filtro.cantidad }}</span>
                    </button>
                </div>

                <!-- TABLA -->

                <TablaModulo
                    etiqueta="Listado de proveedores"
                    ancho-minimo="1000px"
                >
                    <thead>
                        <tr>
                            <th>Proveedor</th>
                            <th>RUT</th>
                            <th>Tipo</th>
                            <th>Ubicación</th>
                            <th>Contacto</th>
                            <th>Estado</th>
                            <th v-if="puedeGestionar">
                                Acciones
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="p in proveedoresPaginados"
                            :key="p.id"
                        >
                            <td>
                                <div class="pv-provider-cell">
                                    <div class="pv-provider-icon">
                                        <svg viewBox="0 0 24 24">
                                            <path :d="iconos.edificio" />
                                        </svg>
                                    </div>

                                    <div class="pv-provider-info">
                                        <strong>
                                            {{ p.razon_social }}
                                        </strong>

                                        <small
                                            v-if="p.nombre_comercial"
                                            class="pv-commercial-name"
                                        >
                                            {{ p.nombre_comercial }}
                                        </small>

                                        <small class="pv-provider-code">
                                            {{ p.codigo_interno || '—' }}
                                        </small>
                                    </div>
                                </div>
                            </td>

                            <td class="pv-rut">
                                {{ formatearRut(p.rut) }}
                            </td>

                            <td>
                                <span class="pv-type">
                                    {{ tipos[p.tipo] ?? p.tipo }}
                                </span>
                            </td>

                            <td class="pv-address">
                                {{ direccionCompleta(p) }}
                            </td>

                            <td>
                                <div class="pv-contact">
                                    <span>
                                        {{ p.contacto || '—' }}
                                    </span>

                                    <small v-if="p.telefono">
                                        {{ p.telefono }}
                                    </small>

                                    <small
                                        v-if="p.email"
                                        class="pv-email"
                                    >
                                        {{ p.email }}
                                    </small>
                                </div>
                            </td>

                            <td>
                                <span
                                    class="pv-status"
                                    :class="p.activo
                                        ? 'pv-status-active'
                                        : 'pv-status-inactive'"
                                >
                                    <i></i>

                                    {{ p.activo
                                        ? 'Activo'
                                        : 'Inactivo'
                                    }}
                                </span>
                            </td>

                            <td v-if="puedeGestionar">
                                <div class="pv-actions">
                                    <button
                                        type="button"
                                        class="pv-action-button"
                                        :disabled="form.processing"
                                        @click="editarProveedor(p)"
                                    >
                                        <svg viewBox="0 0 24 24">
                                            <path :d="iconos.editar" />
                                        </svg>

                                        Editar
                                    </button>

                                    <button
                                        type="button"
                                        class="pv-action-button"
                                        :disabled="cambiandoEstado !== null"
                                        @click="cambiarEstado(p)"
                                    >
                                        <svg viewBox="0 0 24 24">
                                            <path
                                                :d="p.activo
                                                    ? iconos.inactivo
                                                    : iconos.activo"
                                            />
                                        </svg>

                                        {{ cambiandoEstado === p.id
                                            ? 'Procesando...'
                                            : p.activo
                                                ? 'Desactivar'
                                                : 'Activar'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!proveedoresPaginados.length">
                            <td
                                :colspan="puedeGestionar ? 7 : 6"
                                class="pv-empty-cell"
                            >
                                <div class="pv-empty">
                                    <div class="pv-empty-icon">
                                        <svg viewBox="0 0 24 24">
                                            <path :d="iconos.proveedores" />
                                        </svg>
                                    </div>

                                    <strong>
                                        No se encontraron proveedores
                                    </strong>

                                    <p>
                                        {{ filtrosActivos
                                            ? 'Prueba modificando los filtros de búsqueda.'
                                            : 'Todavía no existen proveedores registrados.'
                                        }}
                                    </p>

                                    <button
                                        v-if="filtrosActivos"
                                        type="button"
                                        class="fc-btn fc-btn-secondary"
                                        @click="limpiarFiltros"
                                    >
                                        Limpiar filtros
                                    </button>

                                    <button
                                        v-else-if="puedeGestionar"
                                        type="button"
                                        class="fc-btn fc-btn-primary"
                                        @click="nuevoProveedor"
                                    >
                                        Registrar proveedor
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </TablaModulo>

                <!-- PAGINACIÓN -->
                <PaginacionModulo
                    v-model:registrosPorPagina="registrosPorPagina"
                    :pagina-actual="paginaActual"
                    :total-paginas="totalPaginas"
                    :total-registros="proveedoresFiltrados.length"
                    :primer-registro="primerRegistro"
                    :ultimo-registro="ultimoRegistro"
                    @cambiar-pagina="cambiarPagina"
                />

            </section>

            <!-- INFORMACIÓN COMPLEMENTARIA -->

            <div class="pv-info-banner">
                <div class="pv-section-icon">
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.informacion" />
                    </svg>
                </div>

                <div>
                    <strong>
                        Gestión de abastecimiento
                    </strong>

                    <p>
                        Mantén actualizados los antecedentes comerciales,
                        datos de contacto y autorizaciones sanitarias
                        de los proveedores registrados.
                    </p>
                </div>
            </div>

        </div>
    </FarmaLayout>
</template>

<style scoped>
/* ==================================================
   ESTRUCTURA LOCAL
================================================== */

.pv-page {
    display: flex;
    flex-direction: column;
    gap: 16px;
    width: 100%;
    min-width: 0;
    color: var(--fc-text);
    container-type: inline-size;
}

.pv-page *,
.pv-page *::before,
.pv-page *::after {
    box-sizing: border-box;
}

.pv-page svg {
    display: block;
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.pv-page button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.pv-page button:focus-visible,
.pv-page a:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

.pv-page button,
.pv-page input,
.pv-page select,
.pv-page textarea {
    font-family: inherit;
}

/* ==================================================
   FORMULARIO
================================================== */

.pv-form-anchor {
    scroll-margin-top: 20px;
}

.pv-form-content {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.pv-fields {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.pv-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}

.pv-field .fc-input {
    width: 100%;
    min-width: 0;
}

.pv-field .fc-label {
    font-size: 12px;
}

.pv-required {
    color: var(--fc-danger);
}

.pv-field textarea {
    min-height: 85px;
    resize: vertical;
}

.pv-character-count {
    color: var(--fc-muted);
    font-size: 10px;
    text-align: right;
}

.pv-form-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 16px;
    border-top: 1px solid var(--fc-border);
}

.pv-form-actions .fc-btn {
    min-width: 130px;
}

/* ==================================================
   DISTRIBUCIÓN DE GRÁFICOS
================================================== */

.pv-analytics {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.pv-chart-footer {
    margin: 0;
    color: var(--fc-muted);
    font-size: 10px;
    line-height: 1.5;
}

/* ==================================================
   LISTADO
================================================== */

.pv-list-card {
    min-width: 0;
    padding: 0;
    overflow: hidden;
}

.pv-list-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 17px 18px;
    border-bottom: 1px solid var(--fc-border);
}

.pv-heading {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
}

.pv-heading > div:last-child {
    min-width: 0;
}

.pv-heading .fc-section-title {
    margin: 0;
    font-size: 15px;
    line-height: 1.4;
}

.pv-heading .fc-description {
    margin: 4px 0 0;
    font-size: 11px;
    line-height: 1.5;
}

.pv-section-icon {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    min-width: 36px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.pv-record-count {
    display: inline-flex;
    align-items: center;
    padding: 6px 10px;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

/* ==================================================
   FILTROS
================================================== */

.pv-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    padding: 15px 18px 10px;
}

.pv-search {
    position: relative;
    display: flex;
    align-items: center;
    flex: 1;
    min-width: min(100%, 250px);
}

.pv-search > svg {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    color: var(--fc-muted);
    pointer-events: none;
}

.pv-search input {
    width: 100%;
    min-width: 0;
    padding-left: 37px;
    padding-right: 34px;
}

.pv-search-clear {
    position: absolute;
    right: 9px;
    top: 50%;
    transform: translateY(-50%);
    display: grid;
    place-items: center;
    width: 23px;
    height: 23px;
    border: 0;
    border-radius: 5px;
    background: transparent;
    color: var(--fc-muted);
    cursor: pointer;
}

.pv-search-clear svg {
    width: 13px;
    height: 13px;
}

.pv-search-clear:hover {
    background: var(--fc-light);
}

.pv-filter-select {
    width: auto;
    min-width: 145px;
    max-width: 100%;
}

.pv-clear-filters {
    font-size: 12px;
}

.pv-clear-filters svg {
    width: 14px;
    height: 14px;
}

.pv-quick-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
    padding: 0 18px 14px;
}

.pv-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 6px 11px;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    color: var(--fc-muted);
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
}

.pv-filter-chip span {
    padding: 2px 5px;
    border-radius: 4px;
    background: var(--fc-background);
    color: var(--fc-primary);
    font-size: 10px;
}

.pv-filter-chip:hover,
.pv-chip-active {
    background: var(--fc-light);
    border-color: var(--fc-decoracion);
    color: var(--fc-primary);
}

/* ==================================================
   CONTENIDO ESPECÍFICO DE LA TABLA
================================================== */

.pv-provider-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 190px;
}

.pv-provider-icon {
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

.pv-provider-icon svg {
    width: 19px;
    height: 19px;
    max-width: 19px;
    max-height: 19px;
}

.pv-provider-info {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 3px;
    min-width: 0;
}

.pv-provider-info strong {
    color: var(--fc-heading);
    font-size: 13px;
    font-weight: 700;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.pv-commercial-name {
    color: var(--fc-muted);
    font-size: 11px;
    line-height: 1.4;
}

.pv-provider-code {
    color: var(--fc-accent);
    font-size: 11px;
    font-weight: 600;
    line-height: 1.4;
}

.pv-rut {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.pv-type {
    display: inline-block;
    padding: 5px 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border-radius: 5px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.pv-address {
    min-width: 145px;
    max-width: 220px;
    overflow-wrap: anywhere;
}

.pv-contact {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 120px;
}

.pv-contact small {
    color: var(--fc-muted);
    font-size: 11px;
}

.pv-email {
    max-width: 180px;
    overflow-wrap: anywhere;
}

/* ==================================================
   ESTADOS
================================================== */

.pv-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 5px 9px;
    border: 1px solid transparent;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.pv-status i {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.pv-status-active {
    background: var(--fc-success-light);
    color: var(--fc-success);
}

.pv-status-inactive {
    background: var(--fc-danger-light);
    color: var(--fc-danger);
    border-color: var(--fc-danger-border);
}

/* ==================================================
   ACCIONES DE REGISTROS
================================================== */

.pv-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    min-width: 110px;
}

.pv-action-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    min-height: 30px;
    padding: 6px 8px;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: var(--fc-white);
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}

.pv-action-button svg {
    width: 13px;
    height: 13px;
}

.pv-action-button:hover:not(:disabled) {
    background: var(--fc-light);
    border-color: var(--fc-decoracion);
}

/* ==================================================
   LISTADO VACÍO
================================================== */

.pv-empty-cell {
    padding: 30px 20px;
    text-align: center;
}

.pv-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 9px;
    padding: 15px 0;
}

.pv-empty-icon {
    display: grid;
    place-items: center;
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.pv-empty-icon svg {
    width: 25px;
    height: 25px;
}

.pv-empty strong {
    color: var(--fc-primary);
    font-size: 13px;
}

.pv-empty p {
    margin: 0;
    color: var(--fc-muted);
    font-size: 12px;
}

.pv-empty .fc-btn {
    margin-top: 5px;
    font-size: 12px;
}

/* ==================================================
   MENSAJES E INFORMACIÓN
================================================== */

.pv-info-banner {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        var(--fc-white)
    );
    border: 1px solid var(--fc-border);
    border-left: 3px solid var(--fc-accent);
    border-radius: 9px;
}

.pv-info-banner strong {
    color: var(--fc-primary);
    font-size: 13px;
}

.pv-info-banner p {
    margin: 4px 0 0;
    color: var(--fc-muted);
    font-size: 11px;
    line-height: 1.6;
}

.pv-message {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
}

/* ==================================================
   ADAPTACIÓN RESPONSIVA
================================================== */

@container (max-width: 1050px) {
    .pv-fields {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@container (max-width: 800px) {
    .pv-analytics {
        grid-template-columns: 1fr;
    }
}

@container (max-width: 550px) {
    .pv-fields {
        grid-template-columns: 1fr;
    }

    .pv-form-actions .fc-btn {
        flex: 1;
    }

    .pv-filter-select {
        flex: 1;
        min-width: 120px;
    }

    .pv-list-header {
        padding: 14px;
    }

    .pv-filters {
        padding: 12px;
    }

    .pv-quick-filters {
        padding: 0 12px 12px;
    }


}
</style>
