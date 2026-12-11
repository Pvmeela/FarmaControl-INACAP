<script setup>
import { computed, ref, watch, nextTick } from 'vue'
import { Head, useForm, usePage, router } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'

const props = defineProps({
    proveedores: { type: Array, default: () => [] },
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
    contacto: 'M12 3a4 4 0 1 0 0 8a4 4 0 1 0 0-8M4 21v-2a8 8 0 0 1 16 0v2',
    documento: 'M5 3h14v18H5zM8 8h8M8 12h8M8 16h5',
    listado: 'M3 4h18v16H3zM7 8h10M7 12h10M7 16h10',
    buscar: 'M10.5 3a7.5 7.5 0 1 0 0 15a7.5 7.5 0 1 0 0-15M16 16l5 5',
    grafico: 'M3 3v18h18M7 16v-4M12 16V7M17 16v-7',
    editar: 'M13 6l5 5M4 20l5-1L21 7l-5-5L4 14z',
    agregar: 'M12 5v14M5 12h14',
    cerrar: 'M6 6l12 12M18 6L6 18',
    volver: 'M19 12H5M12 5l-7 7 7 7',
    izquierda: 'M15 6l-6 6 6 6',
    derecha: 'M9 6l6 6-6 6',
    guardar: 'M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8',
    informacion: 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M12 11v6M12 7h.01',
}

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

/* ========================================
   INDICADORES
======================================== */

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

const porcentaje = (cantidad, base = total.value) =>
    base ? Math.round((cantidad / base) * 100) : 0

const indicadores = computed(() => [
    {
        titulo: 'Total de proveedores',
        valor: total.value,
        descripcion: 'Proveedores registrados',
        icono: 'proveedores',
        filtro: 'todos',
    },
    {
        titulo: 'Proveedores activos',
        valor: activos.value,
        descripcion: 'Disponibles para la gestión de compras',
        icono: 'activo',
        filtro: 'activos',
    },
    {
        titulo: 'Proveedores inactivos',
        valor: inactivos.value,
        descripcion: 'Desactivados en el sistema',
        icono: 'inactivo',
        filtro: 'inactivos',
    },
    {
        titulo: 'Con autorización registrada',
        valor: conAutorizacion.value,
        descripcion: 'Antecedente sanitario ingresado',
        icono: 'sanitario',
        filtro: null,
    },
])

/* ========================================
   GRÁFICOS
======================================== */

const coloresGrafico = [
    'var(--fc-primary)',
    'var(--fc-accent)',
    'var(--fc-decoracion)',
    'var(--fc-sidebar-hover)',
    'var(--fc-light)',
]

const distribucionTipos = computed(() =>
    Object.entries(tipos).map(([valor, nombre], indice) => {
        const cantidad = props.proveedores.filter(
            p => p.tipo === valor
        ).length

        return {
            valor,
            nombre,
            cantidad,
            porcentaje: porcentaje(cantidad),
            color: coloresGrafico[indice],
        }
    })
)

const distribucionEstados = computed(() => [
    {
        valor: 'activos',
        nombre: 'Activos',
        cantidad: activos.value,
        porcentaje: porcentaje(activos.value),
        color: 'var(--fc-primary)',
    },
    {
        valor: 'inactivos',
        nombre: 'Inactivos',
        cantidad: inactivos.value,
        porcentaje: porcentaje(inactivos.value),
        color: 'var(--fc-decoracion)',
    },
])

const fondoCircular = computed(() => {
    if (!total.value) {
        return 'var(--fc-light)'
    }

    const corte = activos.value / total.value * 100

    return `conic-gradient(
        var(--fc-primary) 0% ${corte}%,
        var(--fc-decoracion) ${corte}% 100%
    )`
})

function filtrarEstado(estado) {
    filtroEstado.value =
        filtroEstado.value === estado
            ? 'todos'
            : estado
}

function filtrarTipo(tipo) {
    filtroTipo.value =
        filtroTipo.value === tipo
            ? 'todos'
            : tipo
}

function seleccionarIndicador(indicador) {
    if (indicador.filtro === null) return

    filtroEstado.value = indicador.filtro
    filtroTipo.value = 'todos'
    busqueda.value = ''
}

/* ========================================
   FORMATO Y BÚSQUEDA
======================================== */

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

function limpiarFiltros() {
    busqueda.value = ''
    filtroEstado.value = 'todos'
    filtroTipo.value = 'todos'
    paginaActual.value = 1
}

/* ========================================
   PAGINACIÓN
======================================== */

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

/* ========================================
   FORMULARIO
======================================== */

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

    const accion = proveedor.activo ? 'desactivar' : 'activar'

    if (!confirm(`¿Deseas ${accion} este proveedor?`)) return

    cambiandoEstado.value = proveedor.id

    router.patch(`/proveedores/${proveedor.id}/estado`, {}, {
        preserveScroll: true,
        onFinish: () => cambiandoEstado.value = null,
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
<!-- INDICADORES -->

<div class="fc-stats-grid">
    <IndicadorModulo
        v-for="indicador in indicadores"
        :key="indicador.titulo"
        :titulo="indicador.titulo"
        :valor="indicador.valor"
        :descripcion="indicador.descripcion"
        :icono="iconos[indicador.icono]"
        :tipo="
            indicador.filtro === 'todos'
                ? 'primary'
                : indicador.filtro === 'activos'
                    ? 'success'
                    : indicador.filtro === 'inactivos'
                        ? 'danger'
                        : 'neutral'
        "
        :interactivo="indicador.filtro !== null"
        :seleccionado="
            indicador.filtro !== null
            && filtroEstado === indicador.filtro
        "
        @seleccionar="seleccionarIndicador(indicador)"
    />
</div>

            <!-- FORMULARIO -->

            <section
                v-if="mostrarFormulario && puedeGestionar"
                ref="formularioRef"
                class="fc-card pv-form-card"
                aria-labelledby="pv-form-title"
                @keydown.esc="!form.processing && cerrarFormulario()"
            >

                <div class="pv-form-header">

                    <div class="pv-heading">

                        <div class="pv-section-icon">
                            <svg viewBox="0 0 24 24">
                                <path :d="editando
                                    ? iconos.editar
                                    : iconos.edificio"
                                />
                            </svg>
                        </div>

                        <div>
                            <h2
                                id="pv-form-title"
                                class="fc-section-title"
                            >
                                {{
                                    editando
                                        ? 'Editar proveedor'
                                        : 'Nuevo proveedor'
                                }}
                            </h2>

                            <p class="fc-description">
                                Completa los antecedentes del proveedor.
                                Los campos con * son obligatorios.
                            </p>
                        </div>

                    </div>

                    <button
                        type="button"
                        class="pv-icon-button"
                        aria-label="Cerrar formulario"
                        :disabled="form.processing"
                        @click="cerrarFormulario"
                    >
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.cerrar" />
                        </svg>
                    </button>

                </div>

                <form
                    class="pv-form"
                    @submit.prevent="guardar"
                >

                    <section
                        v-for="seccion in secciones"
                        :key="seccion.titulo"
                        class="pv-form-section"
                    >

                        <div class="pv-form-section-heading">

                            <svg viewBox="0 0 24 24">
                                <path :d="iconos[seccion.icono]" />
                            </svg>

                            <div>
                                <h3>{{ seccion.titulo }}</h3>
                                <p>{{ seccion.descripcion }}</p>
                            </div>

                        </div>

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
                                            form.errors[campo.nombre],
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
                                        'fc-input-error': form.errors.tipo,
                                    }"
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

                    </section>

                    <section class="pv-form-section">

                        <div class="pv-form-section-heading">

                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.documento" />
                            </svg>

                            <div>
                                <h3>Información adicional</h3>
                                <p>
                                    Antecedentes complementarios
                                    del proveedor.
                                </p>
                            </div>

                        </div>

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
                                        form.errors.observaciones,
                                }"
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
                                {{ form.observaciones.length }} / 2000
                            </small>

                        </label>

                    </section>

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

                            {{
                                form.processing
                                    ? 'Guardando...'
                                    : editando
                                        ? 'Guardar cambios'
                                        : 'Guardar proveedor'
                            }}
                        </button>

                    </div>

                </form>

            </section>

            <!-- GRÁFICOS -->

            <div class="pv-analytics">

                <section class="fc-card pv-chart-card">

                    <div class="pv-heading">

                        <div class="pv-section-icon">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.grafico" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="fc-section-title">
                                Estado de proveedores
                            </h2>

                            <p class="fc-description">
                                Distribución según disponibilidad.
                            </p>
                        </div>

                    </div>

                    <div class="pv-donut-layout">

                        <div
                            class="pv-donut"
                            :style="{ background: fondoCircular }"
                            role="img"
                            :aria-label="`${activos} activos y ${inactivos} inactivos`"
                        >
                            <div class="pv-donut-center">
                                <strong>{{ total }}</strong>
                                <span>Proveedores</span>
                            </div>
                        </div>

                        <div class="pv-legend">

                            <button
                                v-for="estado in distribucionEstados"
                                :key="estado.valor"
                                type="button"
                                class="pv-legend-row"
                                :class="{
                                    'pv-legend-selected':
                                        filtroEstado === estado.valor,
                                }"
                                :aria-pressed="
                                    filtroEstado === estado.valor
                                "
                                @click="filtrarEstado(estado.valor)"
                            >
                                <i
                                    :style="{
                                        background: estado.color,
                                    }"
                                ></i>

                                <span>{{ estado.nombre }}</span>

                                <strong>{{ estado.cantidad }}</strong>

                                <small>{{ estado.porcentaje }}%</small>
                            </button>

                            <div class="pv-chart-summary">
                                <strong>
                                    {{ porcentaje(activos) }}%
                                </strong>
                                de proveedores activos.
                            </div>

                        </div>

                    </div>

                    <div class="pv-chart-footer">
                        Selecciona un estado para filtrar el listado.
                    </div>

                </section>

                <section class="fc-card pv-chart-card">

                    <div class="pv-heading">

                        <div class="pv-section-icon">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.edificio" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="fc-section-title">
                                Tipos de proveedores
                            </h2>

                            <p class="fc-description">
                                Clasificación comercial registrada.
                            </p>
                        </div>

                    </div>

                    <div class="pv-bars">

                        <button
                            v-for="tipo in distribucionTipos"
                            :key="tipo.valor"
                            type="button"
                            class="pv-bar-item"
                            :class="{
                                'pv-legend-selected':
                                    filtroTipo === tipo.valor,
                            }"
                            :aria-pressed="filtroTipo === tipo.valor"
                            @click="filtrarTipo(tipo.valor)"
                        >

                            <div class="pv-bar-label">

                                <span>{{ tipo.nombre }}</span>

                                <span>
                                    <strong>{{ tipo.cantidad }}</strong>
                                    <small>
                                        · {{ tipo.porcentaje }}%
                                    </small>
                                </span>

                            </div>

                            <div class="pv-bar-track">

                                <div
                                    class="pv-bar-fill"
                                    :style="{
                                        width: `${tipo.porcentaje}%`,
                                        background: tipo.color,
                                    }"
                                ></div>

                            </div>

                        </button>

                    </div>

                    <div class="pv-chart-footer">
                        Selecciona una categoría para consultar sus proveedores.
                    </div>

                </section>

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
                        type="button"
                        class="pv-filter-chip"
                        :class="{
                            'pv-chip-active': filtroEstado === 'todos',
                        }"
                        :aria-pressed="filtroEstado === 'todos'"
                        @click="filtroEstado = 'todos'"
                    >
                        Todos
                        <span>{{ total }}</span>
                    </button>

                    <button
                        type="button"
                        class="pv-filter-chip"
                        :class="{
                            'pv-chip-active': filtroEstado === 'activos',
                        }"
                        :aria-pressed="filtroEstado === 'activos'"
                        @click="filtroEstado = 'activos'"
                    >
                        Activos
                        <span>{{ activos }}</span>
                    </button>

                    <button
                        type="button"
                        class="pv-filter-chip"
                        :class="{
                            'pv-chip-active': filtroEstado === 'inactivos',
                        }"
                        :aria-pressed="filtroEstado === 'inactivos'"
                        @click="filtroEstado = 'inactivos'"
                    >
                        Inactivos
                        <span>{{ inactivos }}</span>
                    </button>

                </div>

                <!-- TABLA -->

                <div class="fc-table-container pv-table-container">

                    <table class="fc-table pv-table">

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

                                        {{
                                            p.activo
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

                                            {{
                                                cambiandoEstado === p.id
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
                                            {{
                                                filtrosActivos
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

                    </table>

                </div>

                <!-- PAGINACIÓN -->

                <div class="pv-pagination">

                    <div class="pv-pagination-info">

                        Mostrando
                        <strong>{{ primerRegistro }}</strong>
                        a
                        <strong>{{ ultimoRegistro }}</strong>
                        de
                        <strong>{{ proveedoresFiltrados.length }}</strong>
                        registros

                    </div>

                    <div class="pv-pagination-controls">

                        <label class="pv-page-size">

                            <span>Filas:</span>

                            <select
                                v-model.number="registrosPorPagina"
                                class="fc-input"
                                aria-label="Registros por página"
                            >
                                <option :value="10">10</option>
                                <option :value="20">20</option>
                                <option :value="50">50</option>
                            </select>

                        </label>

                        <button
                            type="button"
                            class="pv-page-button"
                            aria-label="Página anterior"
                            :disabled="paginaActual === 1"
                            @click="cambiarPagina(paginaActual - 1)"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.izquierda" />
                            </svg>
                        </button>

                        <span class="pv-page-number">
                            {{ paginaActual }} / {{ totalPaginas }}
                        </span>

                        <button
                            type="button"
                            class="pv-page-button"
                            aria-label="Página siguiente"
                            :disabled="paginaActual >= totalPaginas"
                            @click="cambiarPagina(paginaActual + 1)"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.derecha" />
                            </svg>
                        </button>

                    </div>

                </div>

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
/* ========================================
   ESTRUCTURA GENERAL
======================================== */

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

/* ========================================
   ENCABEZADO
======================================== */

.pv-hero {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 22px 25px;
    min-width: 0;
    overflow: hidden;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        var(--fc-white) 88%
    );
    border: 1px solid var(--fc-border);
    border-radius: 14px;
}

.pv-hero-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    position: relative;
    z-index: 1;
}

.pv-volver {
    flex-shrink: 0;
    font-size: 12px;
    text-decoration: none;
}

.pv-volver svg {
    width: 15px;
    height: 15px;
}

.pv-hero-main {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 230px;
    align-items: center;
    gap: 24px;
}

.pv-hero-content {
    min-width: 0;
}

.pv-breadcrumb {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
    margin-bottom: 10px;
    color: var(--fc-muted);
    font-size: 11px;
}

.pv-breadcrumb span {
    color: var(--fc-decoracion);
}

.pv-hero-content .fc-title {
    margin: 0 0 9px;
}

.pv-hero-content .fc-description {
    max-width: 650px;
    margin: 0;
    line-height: 1.65;
}

.pv-registro {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    width: 280px;
    max-width: 100%;
    min-height: 42px;
    margin-top: 18px;
}

.pv-hero-art {
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--fc-primary);
}

.pv-hero-art svg {
    width: 100%;
    height: auto;
    max-width: 230px;
    stroke-width: 1.6;
}

.pv-art-circle {
    fill: var(--fc-light);
    stroke: none;
    opacity: .8;
}

.pv-art-body {
    fill: var(--fc-white);
    stroke: var(--fc-accent);
}

.pv-art-window {
    fill: var(--fc-sidebar);
    stroke: var(--fc-accent);
}

.pv-art-wheel {
    fill: var(--fc-light);
    stroke: var(--fc-primary);
}

.pv-art-cross {
    fill: var(--fc-sidebar);
    stroke: none;
}

.pv-art-cross-line {
    stroke: var(--fc-primary);
    stroke-width: 4;
}

.pv-art-ground {
    stroke: var(--fc-decoracion);
}

/* ========================================
   INDICADORES
======================================== */

.pv-kpis {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
}

.pv-kpi {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    justify-content: space-between;
    gap: 8px;
    min-width: 0;
    min-height: 126px;
    padding: 15px;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    text-align: left;
}

.pv-kpi-clickable {
    cursor: pointer;
    transition:
        background .2s ease,
        border-color .2s ease,
        transform .2s ease;
}

.pv-kpi-clickable:hover {
    transform: translateY(-2px);
    border-color: var(--fc-decoracion);
}

.pv-kpi-selected {
    background: linear-gradient(
        130deg,
        var(--fc-light),
        var(--fc-white)
    );
    border-color: var(--fc-decoracion);
}

.pv-kpi-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
}

.pv-kpi-label {
    color: var(--fc-muted);
    font-size: 12px;
    font-weight: 600;
    line-height: 1.5;
}

.pv-kpi-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    min-width: 34px;
    flex-shrink: 0;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.pv-kpi-icon svg {
    width: 18px;
    height: 18px;
}

.pv-kpi-value {
    color: var(--fc-primary);
    font-size: 29px;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.pv-kpi-description {
    color: var(--fc-muted);
    font-size: 11px;
    line-height: 1.5;
}

/* ========================================
   ENCABEZADOS DE TARJETAS
======================================== */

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

.pv-section-icon svg {
    width: 18px;
    height: 18px;
}

/* ========================================
   FORMULARIO
======================================== */

.pv-form-card {
    padding: 0;
    overflow: hidden;
    scroll-margin-top: 20px;
}

.pv-form-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 17px 20px;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        var(--fc-white)
    );
    border-bottom: 1px solid var(--fc-border);
}

.pv-icon-button {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    min-width: 32px;
    background: var(--fc-white);
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    cursor: pointer;
}

.pv-icon-button svg {
    width: 15px;
    height: 15px;
}

.pv-icon-button:hover:not(:disabled) {
    background: var(--fc-light);
}

.pv-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 20px;
}

.pv-form-section {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 15px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: var(--fc-white);
}

.pv-form-section-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 11px;
    border-bottom: 1px solid var(--fc-border);
    color: var(--fc-primary);
}

.pv-form-section-heading svg {
    width: 19px;
    height: 19px;
}

.pv-form-section-heading h3 {
    margin: 0;
    font-size: 13px;
    font-weight: 700;
}

.pv-form-section-heading p {
    margin: 4px 0 0;
    color: var(--fc-muted);
    font-size: 11px;
    line-height: 1.5;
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

/* ========================================
   GRÁFICOS
======================================== */

.pv-analytics {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.pv-chart-card {
    display: flex;
    flex-direction: column;
    min-width: 0;
    padding: 16px;
}

.pv-donut-layout {
    display: grid;
    grid-template-columns: 125px minmax(0, 1fr);
    align-items: center;
    gap: 20px;
    padding: 18px 0;
    flex: 1;
}

.pv-donut {
    display: grid;
    place-items: center;
    width: 125px;
    height: 125px;
    margin: auto;
    border-radius: 50%;
}

.pv-donut-center {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    width: 92px;
    height: 92px;
    border-radius: 50%;
    background: var(--fc-white);
}

.pv-donut-center strong {
    color: var(--fc-primary);
    font-size: 27px;
    font-weight: 800;
    line-height: 1;
}

.pv-donut-center span {
    color: var(--fc-muted);
    font-size: 10px;
}

.pv-legend {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
    max-width: 280px;
}

.pv-legend-row {
    display: grid;
    grid-template-columns: 9px minmax(0, 1fr) auto 36px;
    align-items: center;
    gap: 7px;
    padding: 8px 6px;
    border: 1px solid transparent;
    border-radius: 6px;
    background: transparent;
    color: var(--fc-text);
    font-size: 11px;
    text-align: left;
    cursor: pointer;
}

.pv-legend-row i {
    width: 9px;
    height: 9px;
    border-radius: 3px;
}

.pv-legend-row strong {
    color: var(--fc-primary);
    font-size: 12px;
}

.pv-legend-row small {
    color: var(--fc-muted);
    font-size: 10px;
    text-align: right;
}

.pv-legend-row:hover,
.pv-bar-item:hover,
.pv-legend-selected {
    background: var(--fc-light);
    border-color: var(--fc-border);
}

.pv-chart-summary {
    padding: 9px 6px 0;
    color: var(--fc-muted);
    font-size: 11px;
    line-height: 1.5;
}

.pv-chart-summary strong {
    color: var(--fc-primary);
}

.pv-bars {
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 12px 0;
    flex: 1;
}

.pv-bar-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
    width: 100%;
    padding: 5px 6px;
    background: transparent;
    border: 1px solid transparent;
    border-radius: 6px;
    text-align: left;
    cursor: pointer;
}

.pv-bar-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    color: var(--fc-text);
    font-size: 11px;
}

.pv-bar-label strong {
    color: var(--fc-primary);
}

.pv-bar-label small {
    color: var(--fc-muted);
    font-size: 10px;
}

.pv-bar-track {
    height: 7px;
    border-radius: 5px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    overflow: hidden;
}

.pv-bar-fill {
    height: 100%;
    border-radius: 5px;
    transition: width .25s ease;
}

.pv-chart-footer {
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px solid var(--fc-border);
    color: var(--fc-muted);
    font-size: 10px;
    line-height: 1.5;
}

/* ========================================
   LISTADO Y FILTROS
======================================== */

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

/* ========================================
   TABLA
======================================== */

.pv-table-container {
    min-width: 0;
    max-width: 100%;
    margin: 0 18px;
    overflow-x: auto;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

.pv-table {
    width: 100%;
    min-width: 980px;
    border-collapse: collapse;
    font-size: 12px;
}

.pv-table th {
    padding: 11px 12px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border-bottom: 1px solid var(--fc-border);
    font-size: 11px;
    font-weight: 700;
    text-align: left;
    white-space: nowrap;
}

.pv-table td {
    padding: 12px;
    border-bottom: 1px solid var(--fc-border);
    color: var(--fc-text);
    text-align: left;
    vertical-align: middle;
    line-height: 1.5;
}

.pv-table tbody tr:hover {
    background: var(--fc-background);
}

.pv-table tbody tr:last-child td {
    border-bottom: 0;
}

/* Identificación del proveedor */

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
    max-width: 38px;
    flex-shrink: 0;
    border-radius: 9px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.pv-provider-icon svg {
    display: block;
    width: 19px;
    height: 19px;
    max-width: 19px;
    max-height: 19px;
    flex-shrink: 0;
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
    display: block;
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

/* Estados */

.pv-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 5px 9px;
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
    background: var(--fc-background);
    color: var(--fc-muted);
    border: 1px solid var(--fc-line);
}

/* Acciones */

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

/* Estado vacío */

.pv-table .pv-empty-cell {
    padding: 30px 20px;
    text-align: center;
}

.pv-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 9px;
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

/* ========================================
   PAGINACIÓN
======================================== */

.pv-pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 18px;
}

.pv-pagination-info {
    color: var(--fc-muted);
    font-size: 11px;
}

.pv-pagination-info strong {
    color: var(--fc-primary);
}

.pv-pagination-controls {
    display: flex;
    align-items: center;
    gap: 8px;
}

.pv-page-size {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--fc-muted);
    font-size: 11px;
}

.pv-page-size select {
    width: 65px;
    min-height: 32px;
    padding: 5px 8px;
    font-size: 11px;
}

.pv-page-button {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: var(--fc-white);
    color: var(--fc-primary);
    cursor: pointer;
}

.pv-page-button svg {
    width: 15px;
    height: 15px;
}

.pv-page-button:hover:not(:disabled) {
    background: var(--fc-light);
}

.pv-page-number {
    min-width: 40px;
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
    text-align: center;
}

/* ========================================
   INFORMACIÓN Y MENSAJES
======================================== */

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
    padding: 12px 15px;
    border: 1px solid var(--fc-success-border);
    border-radius: 8px;
    background: var(--fc-success-light);
    color: var(--fc-success);
    font-size: 12px;
}

/* ========================================
   ADAPTACIÓN RESPONSIVA
======================================== */

@container (max-width: 1050px) {
    .pv-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .pv-fields {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@container (max-width: 800px) {
    .pv-analytics {
        grid-template-columns: 1fr;
    }

    .pv-hero-main {
        grid-template-columns: minmax(0, 1fr) 150px;
        gap: 12px;
    }

    .pv-hero-art svg {
        max-width: 150px;
    }

    .pv-donut-layout {
        grid-template-columns: 125px minmax(0, 1fr);
        max-width: 420px;
        width: 100%;
        margin: auto;
    }
}

@container (max-width: 550px) {
    .pv-hero {
        padding: 16px;
    }

    .pv-hero-main {
        grid-template-columns: 1fr;
    }

    .pv-hero-art {
        display: none;
    }

    .pv-hero-top {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .pv-registro {
        width: 100%;
    }

    .pv-kpis {
        gap: 9px;
    }

    .pv-kpi {
        min-height: 120px;
        padding: 11px;
    }

    .pv-kpi-value {
        font-size: 25px;
    }

    .pv-kpi-icon {
        width: 29px;
        height: 29px;
        min-width: 29px;
    }

    .pv-kpi-icon svg {
        width: 15px;
        height: 15px;
    }

    .pv-fields {
        grid-template-columns: 1fr;
    }

    .pv-form {
        padding: 12px;
    }

    .pv-form-section {
        padding: 12px;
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

    .pv-table-container {
        margin: 0 12px;
    }

    .pv-pagination {
        padding: 12px;
    }
}

@container (max-width: 340px) {
    .pv-kpis {
        grid-template-columns: 1fr;
    }

    .pv-donut-layout {
        grid-template-columns: 1fr;
        justify-items: center;
    }

    .pv-legend {
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .pv-kpi-clickable,
    .pv-bar-fill {
        transition: none;
    }

    .pv-kpi-clickable:hover {
        transform: none;
    }
}
/* Alineación del encabezado */

.pv-page .pv-hero {
    align-items: stretch;
    justify-content: flex-start;
    text-align: left;
}

.pv-hero-top {
    width: 100%;
    justify-content: space-between;
    align-items: center;
}

.pv-hero-main {
    width: 100%;
    max-width: none;
    margin: 0;
    grid-template-columns: minmax(0, 1fr) 230px;
}

.pv-hero-content {
    width: 100%;
    max-width: none;
    margin: 0;
    text-align: left;
}

.pv-hero-content .fc-description {
    margin-left: 0;
    text-align: left;
}

.pv-hero-top .pv-volver {
    margin-left: auto;
    align-self: flex-start;
}

/* Identificación del entorno */

.pv-hero-labels {
    display: flex;
    align-items: flex-start;
    flex-direction: column;
    gap: 9px;
}

.pv-entorno-label {
    display: inline-flex;
    align-items: center;
    padding: 7px 12px;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    color: var(--fc-primary);
    font-size: 12px;
    font-weight: 700;
}

.pv-label-cesfam {
    display: none;
}

:global([data-entorno="cesfam"]) .pv-label-privada {
    display: none;
}

:global([data-entorno="cesfam"]) .pv-label-cesfam {
    display: inline;
}

/* Indicadores de estado */

.pv-kpi.pv-kpi-success {
    background: var(--fc-success-light);
    border-color: var(--fc-success-border);
}

.pv-kpi-success .pv-kpi-icon {
    background: var(--fc-white);
    color: var(--fc-success);
}

.pv-kpi-success .pv-kpi-value {
    color: var(--fc-success);
}

.pv-kpi.pv-kpi-danger {
    background: var(--fc-danger-light);
    border-color: var(--fc-danger-border);
}

.pv-kpi-danger .pv-kpi-icon {
    background: var(--fc-white);
    color: var(--fc-danger);
}

.pv-kpi-danger .pv-kpi-value {
    color: var(--fc-danger);
}

.pv-kpi-selected {
    box-shadow: inset 0 0 0 1px var(--fc-accent);
}

/* Estado inactivo en la tabla */

.pv-status-inactive {
    background: var(--fc-danger-light);
    color: var(--fc-danger);
    border-color: var(--fc-danger-border);
}

/* Adaptación responsiva */

@container (max-width: 800px) {
    .pv-hero-main {
        grid-template-columns: minmax(0, 1fr) 150px;
    }
}

@container (max-width: 550px) {
    .pv-hero-main {
        grid-template-columns: 1fr;
    }
}
</style>
