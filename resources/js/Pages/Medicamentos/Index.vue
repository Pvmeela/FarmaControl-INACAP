<script setup>
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'

import { computed, ref, nextTick } from 'vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

const props = defineProps({
    medicamentos: {
        type: Array,
        default: () => [],
    },
})

const page = usePage()

// PERMISOS

const rolUsuario = computed(() =>
    page.props.auth?.user?.rol ?? ''
)

const puedeAdministrarMedicamentos = computed(() =>
    [
        'Administrador',
        'Quimico Farmaceutico',
    ].includes(rolUsuario.value)
)

// ESTADOS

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

// INDICADORES

const totalMedicamentos = computed(() =>
    props.medicamentos.length
)

const totalActivos = computed(() =>
    props.medicamentos.filter(m => m.activo).length
)

const totalInactivos = computed(() =>
    props.medicamentos.filter(m => !m.activo).length
)

const totalAlertas = computed(() =>
    props.medicamentos.filter(m =>
        m.activo &&
        ['quiebre', 'bajo'].includes(m.estado_stock)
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
        color: 'gris',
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

// BÚSQUEDA Y FILTROS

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
            medicamento.estado_stock === filtroStock.value

        const coincideClasificacion =
            filtroClasificacion.value === 'todos' ||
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
// FORMATO DE PRECIOS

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

// ALERTAS DE STOCK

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

// FORMULARIO DE REGISTRO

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

// ACTIVAR Y DESACTIVAR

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
</script>

<template>
    <Head title="Medicamentos | FarmaControl" />

    <FarmaLayout :ocultar-encabezado="true" v-slot="{ modulos }"
        titulo="Medicamentos"
        subtitulo="Consulta y administra el catálogo de medicamentos del sistema."
    >


        <div class="modulo-medicamentos">


<EncabezadoModulo
    titulo="Medicamentos"
    descripcion="Administra el catálogo de medicamentos y sus antecedentes farmacéuticos. Permite registrar principios activos, concentraciones, formas farmacéuticas y presentaciones, además de controlar sus condiciones de dispensación."
    icono="M10 4a5 5 0 0 1 7 0l3 3a5 5 0 0 1 0 7l-6 6a5 5 0 0 1-7 0l-3-3a5 5 0 0 1 0-7zM8 8l8 8"
    seccion="Gestión farmacéutica"
    :modulos="modulos"
    :rutas="['/medicamentos']"
>
    <button
                v-if="puedeAdministrarMedicamentos"
                type="button"
                class="boton-principal"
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
                        ? 'Cancelar registro'
                        : 'Registrar medicamento'
                }}
            </button>
</EncabezadoModulo>
<div class="fc-registro-integrado">
<FormularioIntegrado
        v-if="puedeAdministrarMedicamentos && (mostrarFormulario || mostrarEdicion)"
        :titulo="mostrarEdicion ? 'Editar medicamento' : 'Registrar medicamento'"
        descripcion="Completa los antecedentes farmacéuticos del producto."
        :icono="mostrarEdicion ? iconos.editar : iconos.agregar"
        :procesando="formularioActual.processing"
        @cerrar="cerrarFormulario"
    >
        <div
            ref="formularioRef"
            class="modulo-medicamentos med-modal-interior"
        >
            <form
                        class="formulario"
                        @submit.prevent="enviarFormulario"
                    >

    <div class="med-seccion">
        <div class="med-seccion-icono">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M8 3h8v4H8zM7 7h10l2 4v10H5V11zM12 12v6M9 15h6"/>
            </svg>
        </div>
        <div>
            <h3>Identificación del medicamento</h3>
            <p>Completa los datos que identifican el producto farmacéutico.</p>
        </div>
    </div>


                        <div class="campos-grid">
                            <div
                                v-for="campo in campos"
                                :key="campo.nombre"
                                class="campo"
                                :class="{ 'campo-presentacion': campo.nombre === 'presentacion' }"
                            >
                                <label :for="campo.nombre">
                                    {{ campo.etiqueta }}
                                    <span class="obligatorio">*</span>
                                </label>

                                <input
                                    :id="campo.nombre"
                                    v-model="formularioActual[campo.nombre]"
                                    type="text"
                                    :maxlength="campo.maximo"
                                    :placeholder="campo.ejemplo"
                                    :class="{
                                        'input-error':
                                            formularioActual.errors[campo.nombre]
                                    }"
                                    required
                                />

                                <p
                                    v-if="formularioActual.errors[campo.nombre]"
                                    class="error"
                                >
                                    {{ formularioActual.errors[campo.nombre] }}
                                </p>
                            </div>

                        </div>


    <div class="med-seccion">
        <div class="med-seccion-icono">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/>
            </svg>
        </div>
        <div>
            <h3>Presentación y contenido</h3>
            <p>Especifica la cantidad y unidad contenida en cada presentación.</p>
        </div>
    </div>


                        <div class="campos-grid configuracion-grid">
                            <div class="campo">
                                <label for="cantidad-contenido">
                                    Cantidad de contenido
                                </label>

                                <input
                                    id="cantidad-contenido"
                                    v-model="formularioActual.cantidad_contenido"
                                    type="number"
                                    min="0.0001"
                                    max="99999999.9999"
                                    step="0.0001"
                                    placeholder="Ej: 120"
                                    :required="!!formularioActual.unidad_contenido"
                                    :class="{
                                        'input-error':
                                            formularioActual.errors.cantidad_contenido
                                    }"
                                />

                                <small>
                                    Cantidad contenida en cada presentación.
                                </small>

                                <p
                                    v-if="formularioActual.errors.cantidad_contenido"
                                    class="error"
                                >
                                    {{ formularioActual.errors.cantidad_contenido }}
                                </p>
                            </div>

                            <div class="campo">
                                <label for="unidad-contenido">
                                    Unidad de medida
                                </label>

                                <select
                                    id="unidad-contenido"
                                    v-model="formularioActual.unidad_contenido"
                                    :required="formularioActual.cantidad_contenido !== ''"
                                    :class="{
                                        'input-error':
                                            formularioActual.errors.unidad_contenido
                                    }"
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

                                <small>
                                    Ejemplo: mL, gramos, comprimidos o dosis.
                                </small>

                                <p
                                    v-if="formularioActual.errors.unidad_contenido"
                                    class="error"
                                >
                                    {{ formularioActual.errors.unidad_contenido }}
                                </p>
                            </div>
                        </div>

                        <div class="nota-contenido">
                            El contenido corresponde a cada envase o presentación.
                            No modifica las unidades de stock del inventario.
                        </div>

                        <div class="titulo-grupo segundo-grupo"><svg class="fc-icono-tematico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5zM8 8h8M8 12h8M8 16h5"/></svg>
                            Configuración de inventario y precio
                        </div>

                        <div class="campos-grid configuracion-grid">
                            <div class="campo">
                                <label for="stock-minimo">
                                    Stock mínimo
                                    <span class="obligatorio">*</span>
                                </label>

                                <input
                                    id="stock-minimo"
                                    v-model.number="formularioActual.stock_minimo"
                                    type="number"
                                    min="0"
                                    step="1"
                                    required
                                    placeholder="Ej: 20"
                                />

                                <small>
                                    Cantidad mínima deseada.
                                    Utiliza 0 si no has definido un umbral.
                                </small>

                                <p
                                    v-if="formularioActual.errors.stock_minimo"
                                    class="error"
                                >
                                    {{ formularioActual.errors.stock_minimo }}
                                </p>
                            </div>

                            <div class="campo">
                                <label for="precio-venta">
                                    Precio de venta ($ CLP)
                                </label>

                                <input
                                    id="precio-venta"
                                    v-model="formularioActual.precio_venta"
                                    type="number"
                                    min="0"
                                    max="9999999999.99"
                                    step="0.01"
                                    placeholder="Ej: 2990"
                                />

                                <small>
                                    Precio para ventas simuladas de
                                    Farmacia Privada. Campo opcional.
                                </small>

                                <p
                                    v-if="formularioActual.errors.precio_venta"
                                    class="error"
                                >
                                    {{ formularioActual.errors.precio_venta }}
                                </p>
                            </div>
                        </div>
                         <!-- CLASIFICACIÓN FARMACOLÓGICA -->

<div class="titulo-grupo segundo-grupo"><svg class="fc-icono-tematico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5zM8 8h8M8 12h8M8 16h5"/></svg>
    Clasificación farmacológica y control de recetas
</div>

<div class="panel-clasificacion">

    <div class="clasificacion-encabezado">

        <div class="icono-seccion">
            <svg viewBox="0 0 24 24">
                <path :d="iconos.alerta" />
            </svg>
        </div>

        <div>
            <h3>Condición de dispensación</h3>

            <p>
                Define las restricciones aplicables al medicamento
                dentro de la simulación académica.
            </p>
        </div>

    </div>

    <div class="campos-grid configuracion-grid">

        <div class="campo">

            <label for="es-controlado">
                ¿Es un medicamento controlado?
            </label>

            <select
                id="es-controlado"
                v-model="formularioActual.es_controlado"
                @change="cambiarClasificacion"
            >
                <option :value="false">
                    No
                </option>

                <option :value="true">
                    Sí, medicamento controlado
                </option>
            </select>

            <p
                v-if="formularioActual.errors.es_controlado"
                class="error"
            >
                {{ formularioActual.errors.es_controlado }}
            </p>

        </div>

        <div
            v-if="formularioActual.es_controlado"
            class="campo"
        >

            <label for="tipo-control">
                Tipo de control
                <span class="obligatorio">*</span>
            </label>

            <select
                id="tipo-control"
                v-model="formularioActual.tipo_control"
                required
            >
                <option :value="null" disabled>
                    Seleccionar clasificación
                </option>

                <option value="estupefaciente">
                    Estupefaciente
                </option>

                <option value="psicotropico">
                    Psicotrópico
                </option>
            </select>

            <p
                v-if="formularioActual.errors.tipo_control"
                class="error"
            >
                {{ formularioActual.errors.tipo_control }}
            </p>

        </div>

        <div class="campo">

            <label for="requiere-receta">
                ¿Requiere receta médica?
            </label>

            <select
                id="requiere-receta"
                v-model="formularioActual.requiere_receta"
                :disabled="formularioActual.es_controlado"
                @change="cambiarCondicionReceta"
            >
                <option :value="false">
                    No
                </option>

                <option :value="true">
                    Sí, requiere receta
                </option>
            </select>

            <small v-if="formularioActual.es_controlado">
                Obligatoria para medicamentos controlados.
            </small>

            <p
                v-if="formularioActual.errors.requiere_receta"
                class="error"
            >
                {{ formularioActual.errors.requiere_receta }}
            </p>

        </div>

        <div
            v-if="formularioActual.requiere_receta"
            class="campo"
        >

            <label for="tipo-receta">
                Tipo de receta requerida
                <span class="obligatorio">*</span>
            </label>

            <select
                id="tipo-receta"
                v-model="formularioActual.tipo_receta"
                required
            >

                <option :value="null" disabled>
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

            <p
                v-if="formularioActual.errors.tipo_receta"
                class="error"
            >
                {{ formularioActual.errors.tipo_receta }}
            </p>

        </div>

    </div>

    <div
        v-if="formularioActual.es_controlado"
        class="aviso-controlado"
    >

        <svg viewBox="0 0 24 24">
            <path :d="iconos.alerta" />
        </svg>

        <div>

            <strong>
                Medicamento sujeto a control especial
            </strong>

            <p>
                Su entrega deberá contar con una receta compatible,
                autorización del profesional correspondiente
                y registro de trazabilidad.
            </p>

        </div>

    </div>

    <div class="nota-clasificacion">
        La clasificación debe verificarse antes de habilitar
        el medicamento para operaciones. Información destinada
        exclusivamente a la simulación académica INACAP.
    </div>

 </div>

                        <div class="formulario-inferior">
                            <span>
                                * Campos obligatorios
                            </span>

                            <div class="acciones-formulario">
                                <button
                                    type="button"
                                    class="boton-secundario"
                                    @click="cerrarFormulario"
                                >
                                    Cancelar
                                </button>

                                <button
                                    type="submit"
                                    class="boton-principal"
                                    :disabled="formularioActual.processing"
                                >
                                    {{
                                        formularioActual.processing
                                            ? 'Guardando...'
                                            : mostrarEdicion
                                                ? 'Guardar cambios'
                                                : 'Guardar medicamento'
                                    }}
                                </button>
                            </div>
                        </div>
                    </form>
        </div>
    </FormularioIntegrado>
</div>






            <!-- INDICADORES -->

            <section class="indicadores">
                <article
                    v-for="indicador in indicadores"
                    :key="indicador.titulo"
                    class="tarjeta-indicador"
                    :class="[
                        'indicador-' + indicador.color,
                        {
                            'indicador-alerta-activa':
                                indicador.color === 'naranja' &&
                                indicador.cantidad > 0
                        }
                    ]"
                >
                    <div class="indicador-superior">
                        <span>{{ indicador.titulo }}</span>

                        <div
                            class="icono-indicador"
                            :class="indicador.color"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos[indicador.icono]" />
                            </svg>
                        </div>
                    </div>

                    <strong class="cantidad">
                        {{ indicador.cantidad }}
                    </strong>

                    <p>{{ indicador.descripcion }}</p>
                </article>
            </section>


            <div
                v-if="totalAlertas > 0"
                class="fc-alerta-medicamentos"
                role="status"
            >
                <div class="fc-alerta-icono">
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.alerta" />
                    </svg>
                </div>

                <div class="fc-alerta-texto">
                    <strong>
                        Medicamentos que requieren revisión
                    </strong>

                    <p>
                        {{ totalAlertas }}
                        medicamentos presentan quiebres
                        o stock bajo.
                    </p>
                </div>
            </div>

            <!-- MENSAJES -->

            <div
                v-if="!puedeAdministrarMedicamentos"
                class="aviso-consulta"
            >
                <svg viewBox="0 0 24 24">
                    <path :d="iconos.alerta" />
                </svg>

                <div>
                    <strong>Modo de consulta</strong>

                    <p>
                        Tu rol permite consultar el catálogo,
                        pero no registrar, editar o cambiar
                        el estado de los medicamentos.
                    </p>
                </div>
            </div>

            <Transition>
                <div
                    v-if="mensajeExito"
                    class="mensaje-exito"
                    role="status"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.check" />
                    </svg>

                    <span>{{ mensajeExito }}</span>

                    <button
                        type="button"
                        aria-label="Cerrar mensaje"
                        @click="mensajeExito = ''"
                    >
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.cerrar" />
                        </svg>
                    </button>
                </div>
            </Transition>

            <!-- FORMULARIO -->





            <!-- CATÁLOGO -->

            <section class="tarjeta catalogo">
                <div class="tarjeta-encabezado">
                    <div class="titulo-con-icono">
                        <div class="icono-seccion">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.lista" />
                            </svg>
                        </div>

                        <div>
                            <h2>Catálogo de medicamentos</h2>

                            <p>
                                Información farmacéutica,
                                existencias y disponibilidad.
                            </p>
                        </div>
                    </div>

                    <span class="contador">
                        {{ totalMedicamentos }} registros
                    </span>
                </div>

                <!-- FILTROS -->

<div class="filtros">

    <div class="buscador">
        <svg viewBox="0 0 24 24">
            <path :d="iconos.buscar" />
        </svg>

        <input
            v-model="busqueda"
            type="search"
            aria-label="Buscar medicamento"
            placeholder="Buscar medicamento, código o principio activo..."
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
            Medicamentos controlados
        </option>

        <option value="estupefaciente">
            Estupefacientes
        </option>

        <option value="psicotropico">
            Psicotrópicos
        </option>

        <option value="con_receta">
            Requieren receta
        </option>

        <option value="sin_restriccion">
            Sin restricción registrada
        </option>
    </select>

    <button
        type="button"
        class="boton-limpiar"
        @click="limpiarFiltros"
    >
        Limpiar filtros
    </button>

</div>

<!-- TABLA -->

<div class="tabla-contenedor">

    <table class="tabla">

        <thead>
            <tr>
                <th>Código</th>
                <th>Medicamento</th>
                <th>Principio activo</th>
                <th>Concentración</th>
                <th>Clasificación</th>
                <th>Condición de receta</th>
                <th>Precio de venta</th>
                <th>Stock físico</th>
                <th>Stock utilizable</th>
                <th>Stock mínimo</th>
                <th>Alerta de stock</th>
                <th>Estado</th>

                <th v-if="puedeAdministrarMedicamentos">
                    Acciones
                </th>
            </tr>
        </thead>

        <tbody>

            <tr
                v-for="medicamento in medicamentosFiltrados"
                :key="medicamento.id"
            >

                <td>
                    <span class="codigo">
                        {{ medicamento.codigo }}
                    </span>
                </td>

                <td>
                    <div class="medicamento-nombre">

                        <div class="medicamento-icono">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.medicamento" />
                            </svg>
                        </div>

                        <div>
                            <strong>
                                {{ medicamento.nombre }}
                            </strong>

                            <small>
                                {{ medicamento.forma_farmaceutica }}
                            </small>

                            <small>
                                {{ medicamento.presentacion }}
                            </small>

                            <small
                                v-if="textoContenido(medicamento)"
                                class="contenido-medicamento"
                            >
                                {{ textoContenido(medicamento) }}
                            </small>
                        </div>

                    </div>
                </td>

                <td>
                    {{ medicamento.principio_activo }}
                </td>

                <td>
                    {{ medicamento.concentracion }}
                </td>

                <!-- CLASIFICACIÓN -->

                <td>
                    <span
                        class="estado"
                        :class="medicamento.es_controlado
                            ? 'estado-naranja'
                            : 'estado-gris'"
                    >
                        <span class="punto-estado"></span>

                        {{ textoClasificacion(medicamento) }}
                    </span>
                </td>

                <!-- CONDICIÓN DE RECETA -->

                <td>
                    <span
                        class="estado"
                        :class="medicamento.requiere_receta
                            ? 'estado-receta'
                            : 'estado-gris'"
                    >
                        <span class="punto-estado"></span>

                        {{
                            medicamento.requiere_receta
                                ? textoTipoReceta(medicamento.tipo_receta)
                                : 'Sin exigencia registrada'
                        }}
                    </span>
                </td>

                <!-- PRECIO -->

                <td>
                    <span
                        :class="
                            formatearPrecio(medicamento.precio_venta)
                                === 'Sin precio'
                                ? 'sin-precio'
                                : 'precio'
                        "
                    >
                        {{
                            formatearPrecio(
                                medicamento.precio_venta
                            )
                        }}
                    </span>
                </td>

                <!-- STOCK -->

                <td>
                    {{ medicamento.stock_fisico ?? '—' }}
                </td>

                <td>
                    <strong>
                        {{ medicamento.stock_utilizable ?? '—' }}
                    </strong>
                </td>

                <td>
                    {{
                        Number(medicamento.stock_minimo) > 0
                            ? medicamento.stock_minimo
                            : 'Sin configurar'
                    }}
                </td>

                <!-- ALERTA DE STOCK -->

                <td>
                    <span
                        class="estado"
                        :class="claseStock(medicamento.estado_stock)"
                    >
                        <span class="punto-estado"></span>

                        {{ textoStock(medicamento.estado_stock) }}
                    </span>
                </td>

                <!-- ESTADO -->

                <td>
                    <span
                        class="estado"
                        :class="medicamento.activo
                            ? 'estado-verde'
                            : 'estado-rojo'"
                    >
                        <span class="punto-estado"></span>

                        {{
                            medicamento.activo
                                ? 'Activo'
                                : 'Inactivo'
                        }}
                    </span>
                </td>

                <!-- ACCIONES -->

                <td v-if="puedeAdministrarMedicamentos">

                    <div class="acciones-tabla">

                        <button
                            type="button"
                            class="boton-editar"
                            @click="editarMedicamento(medicamento)"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.editar" />
                            </svg>

                            Editar
                        </button>

                        <button
                            type="button"
                            class="boton-estado"
                            :class="medicamento.activo
                                ? 'desactivar'
                                : 'activar'"
                            :disabled="cambiandoEstadoId !== null"
                            @click="cambiarEstadoMedicamento(medicamento)"
                        >
                            {{
                                cambiandoEstadoId === medicamento.id
                                    ? 'Procesando...'
                                    : medicamento.activo
                                        ? 'Desactivar'
                                        : 'Activar'
                            }}
                        </button>

                    </div>

                </td>

            </tr>

            <!-- SIN RESULTADOS -->

            <tr v-if="medicamentosFiltrados.length === 0">

                <td
                    :colspan="puedeAdministrarMedicamentos ? 13 : 12"
                >

                    <div class="sin-resultados">

                        <div class="icono-vacio">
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
                                    : 'Intenta modificar los filtros de búsqueda.'
                            }}
                        </p>

                        <button
                            v-if="totalMedicamentos > 0"
                            type="button"
                            class="boton-secundario"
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

                <div class="tabla-inferior">
                    Mostrando {{ medicamentosFiltrados.length }}
                    de {{ totalMedicamentos }} medicamentos
                </div>
            </section>

        </div>
    </FarmaLayout>
</template>

<style scoped>
.modulo-medicamentos {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
}

svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

button {
    cursor: pointer;
    transition: all 0.2s ease;
}

button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* BOTONES */

.boton-principal {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 12px 18px;
    border-radius: 9px;
    background: var(--fc-accent);
    color: white;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
}

.boton-secundario {
    padding: 11px 18px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: white;
    color: #475569;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-secundario:hover {
    background: var(--fc-light);
    border-color: var(--fc-border);
}

/* INDICADORES */

.indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.tarjeta-indicador {
    min-width: 0;
    padding: 19px;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: white;
    box-shadow: 0 3px 15px rgba(15, 23, 42, 0.03);
    transition: transform 0.2s, box-shadow 0.2s;
}

.tarjeta-indicador:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
}

.indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.indicador-superior > span {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    line-height: 1.5;
}

.icono-indicador {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    border-radius: 10px;
}

.icono-indicador.principal {
    background: var(--fc-light);
    color: var(--fc-accent);
}

.icono-indicador.verde {
    background: #ecfdf5;
    color: #059669;
}

.icono-indicador.gris {
    background: #f1f5f9;
    color: #64748b;
}

.icono-indicador.naranja {
    background: #fff7ed;
    color: #ea580c;
}

.cantidad {
    display: block;
    margin: 12px 0 5px;
    color: var(--fc-primary);
    font-size: calc(32px * var(--fc-font-scale, 1));
    font-weight: 750;
    letter-spacing: -1px;
}

.tarjeta-indicador p {
    color: #94a3b8;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* MENSAJES */

.aviso-consulta,
.mensaje-exito {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    border-radius: 10px;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.aviso-consulta {
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    color: var(--fc-primary);
}

.aviso-consulta p {
    margin-top: 5px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.mensaje-exito {
    background: #ecfdf5;
    border: 1px solid #bbf7d0;
    color: #166534;
}

.mensaje-exito span {
    flex: 1;
}

/* TARJETAS */

.tarjeta {
    min-width: 0;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: white;
    box-shadow: 0 3px 15px rgba(15, 23, 42, 0.03);
    overflow: hidden;
}

.tarjeta-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding: 22px;
    border-bottom: 1px solid #edf0f5;
}

.titulo-con-icono {
    display: flex;
    align-items: center;
    gap: 13px;
}

.icono-seccion {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 11px;
    background: var(--fc-light);
    color: var(--fc-accent);
}

.tarjeta-encabezado h2 {
    color: var(--fc-primary);
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tarjeta-encabezado p {
    margin-top: 4px;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.contador {
    padding: 7px 12px;
    border-radius: 20px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-icono {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    color: #64748b;
}

.boton-icono:hover {
    background: #f1f5f9;
}

/* FORMULARIO */

.formulario-tarjeta {
    scroll-margin-top: 95px;
}

.formulario {
    padding: 24px;
}

.titulo-grupo {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #edf0f5;
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.segundo-grupo {
    margin-top: 28px;
}

.campos-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.configuracion-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

.campo {
    min-width: 0;
}

.campo label {
    display: block;
    margin-bottom: 8px;
    color: #475569;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.obligatorio {
    color: #dc2626;
}

.campo input,
.filtros select {
    width: 100%;
    min-height: 43px;
    padding: 11px 13px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #fff;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.campo input:focus,
.filtros select:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.campo input::placeholder {
    color: #94a3b8;
}

.campo small {
    display: block;
    margin-top: 7px;
    color: #94a3b8;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.campo .input-error {
    border-color: #ef4444;
}

.error {
    margin-top: 6px;
    color: #dc2626;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.formulario-inferior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 28px;
    padding-top: 22px;
    border-top: 1px solid #edf0f5;
}

.formulario-inferior > span {
    color: #94a3b8;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.acciones-formulario {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

/* FILTROS */

.filtros {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 18px 22px;
}

.buscador {
    display: flex;
    align-items: center;
    flex: 1;
    min-width: 220px;
    gap: 10px;
    padding: 0 13px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #fff;
    color: #94a3b8;
}

.buscador:focus-within {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.buscador svg {
    width: 17px;
    height: 17px;
}

.buscador input {
    width: 100%;
    min-width: 0;
    min-height: 43px;
    border: none;
    outline: none;
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.buscador input::placeholder {
    color: #94a3b8;
}

.filtros select {
    width: auto;
    min-width: 145px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    cursor: pointer;
}

.boton-limpiar {
    padding: 10px;
    color: var(--fc-accent);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-limpiar:hover {
    text-decoration: underline;
}

/* TABLA */

.tabla-contenedor {
    width: 100%;
    overflow-x: auto;
}

.tabla {
    width: 100%;
    min-width: 1250px;
    border-collapse: collapse;
    text-align: left;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.tabla thead {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.tabla th {
    padding: 15px 17px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.tabla td {
    padding: 17px;
    border-bottom: 1px solid #edf0f5;
    color: #475569;
    vertical-align: middle;
}

.tabla tbody tr {
    transition: background 0.2s;
}

.tabla tbody tr:hover {
    background: var(--fc-background);
}

.codigo {
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    white-space: nowrap;
}

.medicamento-nombre {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 165px;
}

.medicamento-icono {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    border-radius: 9px;
    background: var(--fc-light);
    color: var(--fc-accent);
}

.medicamento-icono svg {
    width: 18px;
    height: 18px;
}

.medicamento-nombre strong {
    display: block;
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 650;
}

.medicamento-nombre small {
    display: block;
    margin-top: 4px;
    color: #94a3b8;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.precio {
    color: var(--fc-primary);
    font-weight: 700;
    white-space: nowrap;
}

.sin-precio {
    color: #b45309;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* ESTADOS */

.estado {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 600;
    white-space: nowrap;
}

.punto-estado {
    width: 6px;
    height: 6px;
    flex-shrink: 0;
    border-radius: 50%;
    background: currentColor;
}

.estado-verde {
    background: #ecfdf5;
    color: #047857;
}

.estado-rojo {
    background: #fef2f2;
    color: #b91c1c;
}

.estado-naranja {
    background: #fff7ed;
    color: #c2410c;
}

.estado-gris {
    background: #f1f5f9;
    color: #64748b;
}

/* ACCIONES */

.acciones-tabla {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    min-width: 105px;
}

.boton-editar,
.boton-estado {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 7px 10px;
    border-radius: 7px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-editar {
    background: var(--fc-light);
    color: var(--fc-accent);
    border: 1px solid var(--fc-border);
}

.boton-editar svg {
    width: 13px;
    height: 13px;
}

.boton-editar:hover {
    background: var(--fc-accent);
    color: white;
}

.boton-estado.desactivar {
    background: #fff;
    border: 1px solid #fecaca;
    color: #b91c1c;
}

.boton-estado.desactivar:hover:not(:disabled) {
    background: #fef2f2;
}

.boton-estado.activar {
    background: #fff;
    border: 1px solid #bbf7d0;
    color: #047857;
}

.boton-estado.activar:hover:not(:disabled) {
    background: #ecfdf5;
}

.tabla-inferior {
    padding: 16px 22px;
    color: #94a3b8;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* SIN RESULTADOS */

.sin-resultados {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    padding: 40px 20px;
    text-align: center;
}

.icono-vacio {
    display: grid;
    place-items: center;
    width: 55px;
    height: 55px;
    border-radius: 15px;
    background: var(--fc-light);
    color: var(--fc-accent);
}

.sin-resultados strong {
    color: var(--fc-primary);
    font-size: calc(15px * var(--fc-font-scale, 1));
}

.sin-resultados p {
    color: #94a3b8;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* ANIMACIONES */

.v-enter-active,
.v-leave-active {
    transition: opacity 0.25s, transform 0.25s;
}

.v-enter-from,
.v-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

/* RESPONSIVE */

@media (max-width: 1250px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .campos-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .indicadores {
        gap: 10px;
    }

    .tarjeta-indicador {
        padding: 13px;
    }

    .indicador-superior {
        align-items: flex-start;
    }

    .indicador-superior > span {
        font-size: calc(10px * var(--fc-font-scale, 1));
    }

    .icono-indicador {
        width: 30px;
        height: 30px;
    }

    .cantidad {
        font-size: calc(26px * var(--fc-font-scale, 1));
    }

    .campos-grid {
        grid-template-columns: 1fr;
    }

    .tarjeta-encabezado,
    .formulario,
    .filtros {
        padding: 16px;
    }

    .filtros select {
        flex: 1;
        min-width: 120px;
    }

    .buscador {
        flex-basis: 100%;
    }

    .acciones-formulario {
        width: 100%;
    }

    .acciones-formulario button {
        flex: 1;
    }
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        transition: none !important;
        animation: none !important;
    }
}
/* CLASIFICACIÓN FARMACOLÓGICA */

.panel-clasificacion {
    padding: 24px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: var(--fc-background);
}

.clasificacion-encabezado {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 24px;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--fc-border);
}

.clasificacion-encabezado .icono-seccion {
    width: 44px;
    height: 44px;
    background: var(--fc-light);
    color: var(--fc-accent);
    border: 1px solid var(--fc-border);
}

.clasificacion-encabezado h3 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.clasificacion-encabezado p {
    margin-top: 5px;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

/* SELECTORES DEL FORMULARIO */

.campo select {
    display: block;
    box-sizing: border-box;
    width: 100%;
    min-height: 43px;
    padding: 11px 36px 11px 13px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background-color: #ffffff;
    color: #334155;
    font-family: inherit;
    font-size: calc(13px * var(--fc-font-scale, 1));
    outline: none;
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.campo select:hover:not(:disabled) {
    border-color: var(--fc-accent);
}

.campo select:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.campo select:disabled {
    background-color: #f1f5f9;
    color: #64748b;
    cursor: not-allowed;
    opacity: 1;
}

.campo select:required:invalid {
    color: #94a3b8;
}

.campo select option {
    color: #334155;
    background: white;
}

.panel-clasificacion .campos-grid {
    align-items: start;
    gap: 22px;
}

/* AVISO DE MEDICAMENTO CONTROLADO */

.aviso-controlado {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 24px;
    padding: 16px;
    border: 1px solid #fed7aa;
    border-radius: 10px;
    background: #fff7ed;
    color: #9a3412;
}

.aviso-controlado > svg {
    width: 21px;
    height: 21px;
    flex-shrink: 0;
    margin-top: 2px;
}

.aviso-controlado strong {
    display: block;
    margin-bottom: 5px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.aviso-controlado p {
    margin: 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

/* NOTA ACADÉMICA */

.nota-clasificacion {
    margin-top: 22px;
    padding: 13px 15px;
    border: 1px solid var(--fc-border);
    border-left: 3px solid var(--fc-accent);
    border-radius: 7px;
    background: white;
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

/* ETIQUETA DE RECETA */

.estado-receta {
    background: var(--fc-light);
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
}

/* DISTRIBUCIÓN DE FILTROS */

.filtros {
    display: grid;
    grid-template-columns:
        minmax(220px, 1.5fr)
        repeat(3, minmax(140px, 1fr))
        auto;
    align-items: center;
    gap: 12px;
}

.filtros .buscador {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.filtros select {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    cursor: pointer;
}

.boton-limpiar {
    white-space: nowrap;
}

/* CATÁLOGO DE MEDICAMENTOS */

.tabla {
    min-width: 1550px;
}

.tabla th,
.tabla td {
    padding: 14px;
}

.tabla-contenedor {
    scrollbar-width: thin;
    scrollbar-color: var(--fc-accent) var(--fc-light);
}

.tabla-contenedor::-webkit-scrollbar {
    height: 8px;
}

.tabla-contenedor::-webkit-scrollbar-track {
    background: var(--fc-light);
}

.tabla-contenedor::-webkit-scrollbar-thumb {
    background: var(--fc-accent);
    border-radius: 10px;
}

/* DISEÑO RESPONSIVO */

@media (max-width: 1400px) {
    .filtros {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .filtros .buscador {
        grid-column: 1 / -1;
    }

    .boton-limpiar {
        justify-self: start;
    }
}

@media (max-width: 900px) {
    .filtros {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .panel-clasificacion {
        padding: 16px;
    }

    .clasificacion-encabezado {
        align-items: flex-start;
        gap: 10px;
    }

    .panel-clasificacion .campos-grid {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .filtros {
        grid-template-columns: 1fr;
    }

    .aviso-controlado {
        padding: 13px;
    }

    .nota-clasificacion {
        font-size: calc(11px * var(--fc-font-scale, 1));
    }
}

/* FC-MEDICAMENTOS-REDISENO */

.modulo-medicamentos {
    font-family: var(--fc-font);
    gap: 22px;
    color: #334155;
}

/* BOTONES */

.boton-principal,
.boton-secundario {
    min-height: 43px;
    border-radius: 8px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.boton-principal {
    border: 1px solid transparent;
    background: var(--fc-accent);
}

/* INDICADORES */

.indicadores {
    gap: 16px;
}

.tarjeta-indicador {
    min-height: 155px;
    padding: 20px;
    border-radius: 12px;
    border: 1px solid var(--fc-border);
    border-top: 3px solid var(--fc-accent);
    box-shadow: none;
}

.tarjeta-indicador:hover {
    transform: none;
    box-shadow: none;
}

.indicador-principal {
    background: var(--fc-light);
}

.indicador-verde {
    background: #F0FDF4;
    border-color: #BBF7D0;
    border-top-color: #15803D;
}

.indicador-gris {
    background: #F8FAFC;
    border-color: #E2E8F0;
    border-top-color: #64748B;
}

.indicador-naranja {
    background: #F0FDF4;
    border-color: #BBF7D0;
    border-top-color: #15803D;
}

.indicador-alerta-activa {
    background: #FEF2F2;
    border-color: #FECACA;
    border-top-color: #B91C1C;
}

.indicador-superior > span {
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 500;
    color: #334155;
}

.icono-indicador {
    width: 40px;
    height: 40px;
    border-radius: 9px;
    background: rgba(255,255,255,.8);
}

.indicador-naranja .icono-indicador {
    background: #FFFFFF;
    color: #15803D;
}

.indicador-alerta-activa .icono-indicador {
    color: #B91C1C;
}

.cantidad {
    font-size: calc(40px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -.5px;
    font-variant-numeric: tabular-nums;
    line-height: 1.1;
}

.indicador-verde .cantidad,
.indicador-naranja .cantidad {
    color: #15803D;
}

.indicador-gris .cantidad {
    color: #475569;
}

.indicador-alerta-activa .cantidad {
    color: #B91C1C;
}

.tarjeta-indicador p {
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

/* MENSAJE DE ALERTA */

.fc-alerta-medicamentos {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 18px 20px;
    border: 1px solid #FECACA;
    border-left: 5px solid #DC2626;
    border-radius: 10px;
    background: #FEF2F2;
    color: #991B1B;
}

.fc-alerta-icono {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    background: #FFFFFF;
    border-radius: 9px;
}

.fc-alerta-icono svg {
    width: 25px;
    height: 25px;
}

.fc-alerta-texto strong {
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.fc-alerta-texto p {
    margin-top: 5px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

/* TARJETAS Y ENCABEZADOS */

.tarjeta {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    box-shadow: none;
}

.tarjeta-encabezado {
    padding: 20px 22px;
}

.tarjeta-encabezado h2 {
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.tarjeta-encabezado p {
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.contador {
    border-radius: 6px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
}

/* BUSCADOR Y FILTROS */

.filtros {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr)) auto;
    gap: 12px;
    padding: 20px 22px;
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
}

.filtros .buscador {
    grid-column: 1 / -1;
    width: 100%;
    min-width: 0;
}

.buscador input {
    min-height: 46px;
    font-size: calc(14px * var(--fc-font-scale, 1));
}

.filtros select {
    min-height: 44px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    padding: 10px 12px;
}

.boton-limpiar {
    min-height: 44px;
    padding: 10px 15px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: #FFFFFF;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.boton-limpiar:hover {
    background: var(--fc-light);
    text-decoration: none;
}

/* TABLA */

.tabla-contenedor {
    max-width: 100%;
    overflow-x: auto;
}

.tabla {
    min-width: 1550px;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.tabla thead {
    background: var(--fc-light);
}

.tabla th {
    padding: 13px 12px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.tabla td {
    padding: 13px 12px;
    line-height: 1.5;
    border-bottom: 1px solid #E2E8F0;
}

.tabla tbody tr:nth-child(even) {
    background: #F8FAFC;
}

.tabla tbody tr:hover {
    background: var(--fc-light);
}

.codigo {
    color: #475569;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.medicamento-nombre {
    min-width: 165px;
}

.medicamento-nombre strong {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.medicamento-nombre small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748B;
}

.medicamento-icono {
    width: 32px;
    height: 32px;
    border-radius: 7px;
}

.precio {
    font-weight: 600;
}

.estado {
    border-radius: 6px;
    padding: 5px 8px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 500;
    white-space: normal;
    line-height: 1.4;
}

.acciones-tabla {
    gap: 6px;
    min-width: 100px;
}

.boton-editar,
.boton-estado {
    min-height: 32px;
    border-radius: 6px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.tabla-inferior {
    padding: 16px 22px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748B;
    background: #FFFFFF;
}

/* FORMULARIOS */

.formulario {
    padding: 24px;
}

.titulo-grupo {
    margin-bottom: 18px;
    padding: 12px 15px;
    border: 0;
    border-left: 3px solid var(--fc-accent);
    border-radius: 5px;
    background: var(--fc-light);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.segundo-grupo {
    margin-top: 26px;
}

.campos-grid {
    gap: 18px;
}

.campo label {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 500;
    color: #334155;
}

.campo input,
.campo select {
    min-height: 45px;
    font-size: calc(14px * var(--fc-font-scale, 1));
    border-color: #CBD5E1;
    border-radius: 7px;
}

.campo small {
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.campo input::placeholder,
.buscador input::placeholder {
    color: #64748B;
}

.campo .input-error {
    border-color: #DC2626;
}

.panel-clasificacion {
    padding: 20px;
    background: #F8FAFC;
    border-radius: 10px;
}

.clasificacion-encabezado h3 {
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.clasificacion-encabezado p {
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.aviso-controlado {
    border-left: 4px solid #C2410C;
}

.nota-clasificacion {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.formulario-inferior > span {
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* ACCESIBILIDAD */

button:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

/* RESPONSIVE */

@media (max-width: 1250px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .filtros {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .boton-limpiar {
        justify-self: start;
    }
}

@media (max-width: 900px) {
    .filtros {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .modulo-medicamentos {
        gap: 16px;
    }

    .tarjeta-indicador {
        min-height: 135px;
        padding: 14px;
    }

    .indicador-superior > span {
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .cantidad {
        font-size: calc(32px * var(--fc-font-scale, 1));
    }

    .filtros {
        grid-template-columns: 1fr;
        padding: 16px;
    }

    .boton-limpiar {
        width: 100%;
    }

    .formulario,
    .panel-clasificacion,
    .tarjeta-encabezado {
        padding: 16px;
    }

    .fc-alerta-medicamentos {
        padding: 14px;
        gap: 10px;
    }

    .fc-alerta-texto strong {
        font-size: calc(14px * var(--fc-font-scale, 1));
    }
}

@media (max-width: 380px) {
    .indicadores {
        grid-template-columns: 1fr;
    }
}


/* FC-MEDICAMENTOS-COMPACTO */

.modulo-medicamentos {
    font-family: var(--fc-font, 'Lato', sans-serif);
    gap: 16px;
    container-type: inline-size;
}

/* INDICADORES COMPACTOS */

.indicadores {
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 175px), 1fr));
    gap: 12px;
}

.tarjeta-indicador {
    min-height: 112px;
    padding: 14px 16px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: #FFFFFF;
    box-shadow: none;
}

.indicador-superior {
    align-items: center;
    gap: 8px;
}

.indicador-superior > span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
    line-height: 1.4;
}

.icono-indicador {
    width: 32px;
    height: 32px;
    border-radius: 7px;
}

.icono-indicador svg {
    width: 18px;
    height: 18px;
}

.cantidad {
    margin: 7px 0 4px;
    font-size: calc(30px * var(--fc-font-scale, 1));
    font-weight: 700;
    line-height: 1.1;
}

.tarjeta-indicador p {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.4;
}

.indicador-alerta-activa {
    border-color: #FECACA;
}

/* ALERTAS Y MENSAJES */

.fc-alerta-medicamentos {
    padding: 12px 15px;
    gap: 10px;
    border-left-width: 3px;
    border-radius: 8px;
    background: #FFF7F7;
}

.fc-alerta-icono {
    width: 32px;
    height: 32px;
    background: transparent;
}

.fc-alerta-icono svg {
    width: 22px;
    height: 22px;
}

.fc-alerta-texto strong {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.fc-alerta-texto p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    margin-top: 3px;
}

.aviso-consulta,
.mensaje-exito {
    padding: 12px 15px;
    border-radius: 8px;
}

/* TARJETAS */

.tarjeta {
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    background: #FFFFFF;
    box-shadow: none;
}

.tarjeta-encabezado {
    padding: 16px 18px;
    gap: 12px;
    border-bottom: 1px solid var(--fc-border);
}

.tarjeta-encabezado h2 {
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tarjeta-encabezado p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    margin-top: 3px;
}

.titulo-con-icono {
    gap: 10px;
}

.icono-seccion {
    width: 35px;
    height: 35px;
    border-radius: 8px;
}

.icono-seccion svg {
    width: 18px;
    height: 18px;
}

.contador {
    padding: 5px 9px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    border-radius: 6px;
}

/* BOTONES */

.boton-principal,
.boton-secundario {
    min-height: 38px;
    padding: 9px 14px;
    border-radius: 7px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.boton-principal svg {
    width: 17px;
    height: 17px;
}

.boton-principal:hover:not(:disabled) {
    box-shadow: none;
}

/* FORMULARIO */

.formulario {
    padding: 18px;
}

.titulo-grupo {
    margin-bottom: 14px;
    padding: 9px 12px;
    border-left: 3px solid var(--fc-accent);
    border-radius: 5px;
    background: var(--fc-light);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.segundo-grupo {
    margin-top: 22px;
}

.campos-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px 16px;
}

.configuracion-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

.campo label {
    margin-bottom: 6px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: #334155;
}

.campo input,
.campo select {
    box-sizing: border-box;
    min-height: 39px;
    padding: 9px 11px;
    font-family: inherit;
    font-size: calc(13px * var(--fc-font-scale, 1));
    border: 1px solid #CBD5E1;
    border-radius: 7px;
}

.campo select {
    padding-right: 34px;
}

.campo input:focus,
.campo select:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.campo .input-error {
    border-color: #DC2626;
}

.campo small {
    margin-top: 5px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.error {
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* CLASIFICACION FARMACOLOGICA */

.panel-clasificacion {
    padding: 15px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
}

.clasificacion-encabezado {
    gap: 10px;
    margin-bottom: 15px;
    padding-bottom: 12px;
}

.clasificacion-encabezado .icono-seccion {
    width: 35px;
    height: 35px;
    border-radius: 7px;
}

.clasificacion-encabezado h3 {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.clasificacion-encabezado p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
    margin-top: 3px;
}

.panel-clasificacion .campos-grid {
    gap: 14px 16px;
}

.aviso-controlado {
    margin-top: 15px;
    padding: 12px;
    border-radius: 7px;
    border-left-width: 3px;
}

.aviso-controlado strong {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.aviso-controlado p {
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.nota-clasificacion {
    margin-top: 14px;
    padding: 10px 12px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.formulario-inferior {
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid var(--fc-border);
}

.formulario-inferior > span {
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* BUSCADOR Y FILTROS */

.filtros {
    display: grid;
    grid-template-columns:
        minmax(200px, 1.5fr)
        repeat(3, minmax(120px, 1fr))
        auto;
    gap: 9px;
    padding: 14px 16px;
    background: var(--fc-background);
    border-bottom: 1px solid var(--fc-border);
}

.filtros .buscador {
    grid-column: auto;
    border-radius: 7px;
    padding: 0 10px;
    gap: 8px;
    border-color: #CBD5E1;
}

.buscador input {
    min-height: 38px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-family: inherit;
}

.filtros select {
    min-height: 40px;
    padding: 8px 10px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-family: inherit;
    border-radius: 7px;
    border-color: #CBD5E1;
}

.boton-limpiar {
    min-height: 40px;
    padding: 8px 11px;
    border-radius: 7px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

/* TABLA COMPACTA */

.tabla {
    min-width: 1180px;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.tabla thead {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.tabla th {
    padding: 11px 9px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: normal;
    line-height: 1.4;
}

.tabla td {
    padding: 10px 9px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.4;
    border-bottom: 1px solid #E8EDF2;
}

.tabla tbody tr:nth-child(even) {
    background: #FAFBFC;
}

.tabla tbody tr:hover {
    background: var(--fc-light);
}

.codigo {
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.medicamento-nombre {
    min-width: 135px;
    gap: 8px;
}

.medicamento-icono {
    width: 28px;
    height: 28px;
    border-radius: 6px;
}

.medicamento-icono svg {
    width: 15px;
    height: 15px;
}

.medicamento-nombre strong {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.medicamento-nombre small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    margin-top: 3px;
}

.estado {
    padding: 4px 7px;
    border-radius: 5px;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: normal;
}

.acciones-tabla {
    min-width: 85px;
    gap: 5px;
}

.boton-editar,
.boton-estado {
    min-height: 30px;
    padding: 5px 8px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    border-radius: 5px;
}

.tabla-inferior {
    padding: 12px 16px;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.sin-resultados {
    padding: 30px 16px;
}

/* ADAPTACION AL ANCHO REAL DEL MODULO */

@container (max-width: 1000px) {
    .filtros {
        grid-template-columns: repeat(3, minmax(0, 1fr)) auto;
    }

    .filtros .buscador {
        grid-column: 1 / -1;
    }
}

@container (max-width: 720px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .campos-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .filtros {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .boton-limpiar {
        width: 100%;
    }
}

@container (max-width: 480px) {
    .campos-grid,
    .configuracion-grid,
    .panel-clasificacion .campos-grid,
    .filtros {
        grid-template-columns: 1fr;
    }

    .tarjeta-indicador {
        padding: 11px;
        min-height: 105px;
    }

    .indicador-superior > span {
        font-size: calc(11px * var(--fc-font-scale, 1));
    }

    .cantidad {
        font-size: calc(27px * var(--fc-font-scale, 1));
    }

    .formulario,
    .tarjeta-encabezado,
    .panel-clasificacion {
        padding: 13px;
    }
}

@container (max-width: 300px) {
    .indicadores {
        grid-template-columns: 1fr;
    }
}


/* FC-CONTENIDO-MEDICAMENTO */

.campo input.codigo-automatico {
    background: var(--fc-background);
    border-color: var(--fc-border);
    color: var(--fc-primary);
    font-weight: 700;
    cursor: default;
}

.campo input.codigo-automatico:focus {
    box-shadow: none;
    border-color: var(--fc-border);
}

.nota-contenido {
    margin-top: 12px;
    padding: 10px 12px;
    border: 1px solid var(--fc-border);
    border-left: 3px solid var(--fc-accent);
    border-radius: 6px;
    background: var(--fc-background);
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.medicamento-nombre .contenido-medicamento {
    color: var(--fc-primary);
    font-weight: 700;
    font-size: calc(11px * var(--fc-font-scale, 1));
}


/* FC-FORMULARIO-SIN-CODIGO */

.campo-presentacion {
    grid-column: span 2;
}

@container (max-width: 480px) {
    .campo-presentacion {
        grid-column: span 1;
    }
}

/* FC-HOMOLOGACION-VISUAL */

/* Tarjetas y paneles principales */

:is(.tarjeta, .panel, .fc-card, .panel-filtros) {
    background: #ffffff !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 8px !important;
    box-shadow: 0 2px 5px rgba(15, 23, 42, .025) !important;
}

/* Encabezados */

h2 {
    color: var(--fc-primary);
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -.2px;
}

h3 {
    font-weight: 700;
    letter-spacing: 0;
}

/* Indicadores */

.indicadores {
    gap: 14px !important;
}

.indicadores > :is(article, .indicador, .tarjeta-indicador) {
    background: #ffffff !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 8px !important;
    box-shadow: none !important;
}

/* Botones principales */

:is(.boton-principal, .btn-primary, .fc-btn-primary) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 10px 18px;
    background: var(--fc-accent) !important;
    color: #ffffff !important;
    border: 1px solid var(--fc-accent) !important;
    border-radius: 5px !important;
    font-weight: 700;
    box-shadow: none !important;
}

:is(.boton-principal, .btn-primary, .fc-btn-primary):hover:not(:disabled) {
    background: var(--fc-hover) !important;
}

/* Botones secundarios */

:is(.boton-secundario, .btn-secondary, .fc-btn-secondary) {
    min-height: 40px;
    background: #ffffff;
    border: 1px solid var(--fc-border);
    border-radius: 5px !important;
    color: var(--fc-primary);
    box-shadow: none !important;
}

/* Formularios */

input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="range"]):not([type="file"]),
select,
textarea {
    border-radius: 3px !important;
    font-family: inherit;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="range"]):not([type="file"]),
select {
    min-height: 42px;
}

:is(input, select, textarea):focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 1px;
}

label {
    font-weight: 600;
}

/* Tablas */

table {
    border-collapse: collapse;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    font-weight: 700;
    padding: 13px 14px;
    border-bottom: 1px solid var(--fc-border);
}

tbody td {
    padding: 13px 14px;
    border-bottom: 1px solid #edf1f5;
}

tbody tr:hover {
    background-color: var(--fc-background);
}

/* Accesibilidad */

button:disabled {
    cursor: not-allowed;
    opacity: .55;
}

button:focus-visible,
a:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

@media (max-width: 768px) {
    .indicadores {
        gap: 10px !important;
    }

    :is(.boton-principal, .btn-primary, .fc-btn-primary) {
        max-width: 100%;
    }
}


/* FC-DISENO-UNIFICADO-FINAL */

:is(.indicadores, .indicadores-grid, .resumen) {
    display: grid !important;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)) !important;
    gap: 16px !important;
    margin-bottom: 24px !important;
    align-items: stretch !important;
}

:is(.indicadores, .indicadores-grid, .resumen)
> :is(.tarjeta-indicador, .indicador-card, .indicador, article) {
    background: #ffffff !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 8px !important;
    padding: 18px !important;
    min-height: 142px !important;
    height: auto !important;
    box-shadow: none !important;
    text-align: left !important;
    position: relative;
    display: flex !important;
    flex-direction: column !important;
    gap: 8px !important;
    box-sizing: border-box;
}

.indicador-superior {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    gap: 10px !important;
    min-height: 36px;
    margin-bottom: 2px !important;
}

.indicador-superior > span,
.indicador-titulo {
    font-size: calc(13px * var(--fc-font-scale, 1)) !important;
    font-weight: 600 !important;
    color: #475569 !important;
}

:is(.icono-indicador, .indicador-icono) {
    width: 36px !important;
    height: 36px !important;
    min-width: 36px !important;
    border-radius: 7px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}

:is(.icono-indicador, .indicador-icono) svg {
    width: 20px !important;
    height: 20px !important;
}

:is(.tarjeta-indicador, .indicador-card, .indicador)
:is(strong, .cantidad, .valor-indicador, .indicador-numero) {
    font-size: calc(28px * var(--fc-font-scale, 1)) !important;
    font-weight: 700 !important;
    line-height: 1.2 !important;
    margin: 0 !important;
}

:is(.tarjeta-indicador, .indicador-card, .indicador)
:is(small, .descripcion-indicador, .indicador-descripcion) {
    font-size: calc(12px * var(--fc-font-scale, 1)) !important;
    line-height: 1.5 !important;
    color: #64748b !important;
}

.tarjeta-indicador > p {
    font-size: calc(12px * var(--fc-font-scale, 1)) !important;
    color: #64748b !important;
    margin: 0 !important;
    line-height: 1.5 !important;
}

:is(.indicadores, .indicadores-grid)
> button:not(:disabled):hover {
    border-color: var(--fc-accent) !important;
    background: var(--fc-light) !important;
}

:is(.indicadores, .indicadores-grid)
> :is(.seleccionado, .indicador-activo, [aria-pressed="true"]) {
    border-color: var(--fc-accent) !important;
    background: var(--fc-light) !important;
}

:is(.tarjeta, .panel, .fc-card, .panel-filtros) {
    border-radius: 8px !important;
    box-shadow: none !important;
}

:is(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select, textarea) {
    border-radius: 3px !important;
    font-family: inherit !important;
}

:is(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select) {
    min-height: 42px;
}

table {
    border-collapse: collapse !important;
    font-size: calc(13px * var(--fc-font-scale, 1)) !important;
}

thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    font-weight: 700 !important;
    padding: 13px 14px !important;
}

tbody td {
    padding: 13px 14px !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

@media (max-width: 650px) {
    :is(.indicadores, .indicadores-grid, .resumen) {
        grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)) !important;
        gap: 10px !important;
    }
}


/* FC-INTERFAZ-PREMIUM */

:is(.titulo-seccion, .titulo-formulario,
    .titulo-subseccion, .subtitulo-formulario, .titulo-grupo) {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    padding: 14px 17px !important;
    margin-top: 14px !important;
    margin-bottom: 16px !important;
    background: linear-gradient(105deg, var(--fc-light), #fff) !important;
    color: var(--fc-primary) !important;
    border: 1px solid var(--fc-border) !important;
    border-left: 4px solid var(--fc-accent) !important;
    border-radius: 6px !important;
    font-size: calc(14px * var(--fc-font-scale, 1)) !important;
    font-weight: 800 !important;
    grid-column: 1 / -1;
    box-sizing: border-box;
}

:is(.titulo-seccion, .titulo-formulario,
    .titulo-subseccion, .subtitulo-formulario, .titulo-grupo) svg {
    width: 22px !important;
    height: 22px !important;
    min-width: 22px !important;
    fill: none !important;
    stroke: currentColor !important;
    stroke-width: 1.7 !important;
    stroke-linecap: round;
    stroke-linejoin: round;
}

:is(.tarjeta-encabezado, .encabezado-tarjeta,
    .encabezado-panel, .panel-encabezado,
    .encabezado-formulario, .modal-encabezado) {
    background: linear-gradient(110deg, var(--fc-light), white) !important;
    border-bottom: 1px solid var(--fc-border) !important;
    padding: 20px 23px !important;
    border-radius: 9px 9px 0 0;
}

:is(.tarjeta-encabezado, .encabezado-tarjeta,
    .encabezado-panel, .panel-encabezado,
    .encabezado-formulario, .modal-encabezado) h2 {
    color: var(--fc-primary) !important;
    font-weight: 800 !important;
    font-size: calc(18px * var(--fc-font-scale, 1)) !important;
}

:is(.icono-seccion, .icono-formulario, .icono-panel) {
    width: 43px !important;
    height: 43px !important;
    min-width: 43px !important;
    background: white !important;
    border: 1px solid var(--fc-border);
    border-radius: 8px !important;
    color: var(--fc-accent) !important;
}

:is(.tarjeta, .panel, .fc-card) {
    box-shadow: 0 4px 16px #243b5309 !important;
    border-radius: 10px !important;
}

:is(.tarjeta-indicador, .indicador-card, .indicador) {
    border-top: 3px solid var(--fc-accent) !important;
    box-shadow: 0 3px 12px #243b5309 !important;
}

:is(.icono-indicador, .indicador-icono) {
    border: 1px solid var(--fc-border);
}

tbody tr:hover {
    background: var(--fc-background);
}

:is(.boton-principal, .fc-btn-primary, .boton-principal-convenios) {
    box-shadow: 0 3px 7px #243b5318;
    font-weight: 700 !important;
    border-radius: 6px !important;
}

@media (max-width: 650px) {
    :is(.titulo-seccion, .titulo-formulario,
        .titulo-subseccion, .subtitulo-formulario, .titulo-grupo) {
        padding: 12px !important;
    }
}


/* FC-MEDICAMENTOS-DEFINITIVO */

.modulo-medicamentos {
    display: flex;
    flex-direction: column;
    gap: 22px;
}

/* Encabezado */

.modulo-medicamentos :deep(.fc-modulo-banner) {
    margin-bottom: 0 !important;
    padding: 25px 28px !important;
    border-radius: 9px !important;
    background: linear-gradient(
        110deg, var(--fc-light), white
    ) !important;
    box-shadow: 0 3px 12px #243b5308;
}

.modulo-medicamentos :deep(.fc-modulo-banner h2) {
    font-size: calc(26px * var(--fc-font-scale, 1));
    font-weight: 800;
}

/* Indicadores */

.modulo-medicamentos .indicadores {
    display: grid;
    grid-template-columns: repeat(
        auto-fit, minmax(165px, 1fr)
    ) !important;
    gap: 16px !important;
    margin: 0 !important;
}

.modulo-medicamentos .tarjeta-indicador {
    position: relative;
    overflow: hidden;
    min-height: 155px !important;
    padding: 20px !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    background: white !important;
    box-shadow: 0 4px 14px #243b5309 !important;
}

.modulo-medicamentos .tarjeta-indicador::before {
    content: "";
    position: absolute;
    inset: 0 0 auto;
    height: 3px;
    background: var(--fc-accent);
}

.modulo-medicamentos .indicador-alerta-activa::before {
    background: #D97706;
}

.modulo-medicamentos .indicador-superior {
    min-height: 43px;
    gap: 10px;
}

.modulo-medicamentos .indicador-superior > span {
    font-weight: 700;
    color: #475569;
}

.modulo-medicamentos .icono-indicador {
    width: 43px !important;
    height: 43px !important;
    min-width: 43px !important;
    border-radius: 8px !important;
}

.modulo-medicamentos .icono-indicador svg {
    width: 23px !important;
    height: 23px !important;
}

.modulo-medicamentos .cantidad {
    font-size: calc(32px * var(--fc-font-scale, 1)) !important;
    line-height: 1.2;
}

.modulo-medicamentos .tarjeta-indicador p {
    line-height: 1.5;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* Alertas de stock */

.modulo-medicamentos .fc-alerta-medicamentos {
    border: 1px solid #FCD9A0;
    border-left: 4px solid #D97706;
    background: #FFFBEB;
    border-radius: 8px;
    padding: 17px 20px;
    margin: 0;
}

/* Catálogo */

.modulo-medicamentos .tarjeta {
    margin: 0 !important;
    background: white;
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    box-shadow: 0 4px 14px #243b5309 !important;
    overflow: hidden;
}

.modulo-medicamentos .tarjeta-encabezado {
    padding: 20px 24px !important;
    background: linear-gradient(
        110deg, var(--fc-light), white
    ) !important;
    border-bottom: 1px solid var(--fc-border);
}

.modulo-medicamentos .icono-seccion {
    width: 43px !important;
    height: 43px !important;
    border: 1px solid var(--fc-border);
    border-radius: 8px !important;
    background: white;
    color: var(--fc-primary);
}

.modulo-medicamentos .filtros {
    padding: 18px 24px;
    border-bottom: 1px solid var(--fc-border);
    background: white;
}

.modulo-medicamentos .filtros :is(input, select) {
    min-height: 44px;
    border-radius: 5px !important;
}

.modulo-medicamentos thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    font-weight: 800;
    padding: 15px !important;
    white-space: nowrap;
}

.modulo-medicamentos tbody td {
    padding: 16px 15px !important;
    vertical-align: middle;
}

.modulo-medicamentos tbody tr:nth-child(even) {
    background: var(--fc-background);
}

.modulo-medicamentos tbody tr:hover {
    background: var(--fc-light);
}

.modulo-medicamentos .tabla-inferior {
    background: var(--fc-background);
    padding: 15px 24px;
    border-top: 1px solid var(--fc-border);
}

/* Formulario modal */

.med-modal-interior {
    display: block !important;
    width: 100%;
    margin: 0 !important;
    padding: 0 !important;
    background: white;
    box-sizing: border-box;
}

.med-modal-interior .formulario {
    padding: 24px !important;
    margin: 0 !important;
}

.med-seccion {
    display: flex;
    align-items: center;
    gap: 13px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-left: 3px solid var(--fc-accent);
    border-radius: 6px;
    padding: 13px 16px;
    margin: 22px 0 18px;
}

.med-seccion:first-child {
    margin-top: 0;
}

.med-seccion-icono {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    border-radius: 6px;
    border: 1px solid var(--fc-border);
    background: white;
    color: var(--fc-primary);
}

.med-seccion-icono svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.med-seccion h3 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.med-seccion p {
    margin: 4px 0 0;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.med-modal-interior .campos-grid {
    gap: 18px 20px;
}

.med-modal-interior .campo label {
    color: #334155;
    font-weight: 700;
    margin-bottom: 8px;
}

.med-modal-interior .campo :is(input, select, textarea) {
    min-height: 44px;
    border-radius: 5px !important;
    border: 1px solid #CBD5E1;
    box-sizing: border-box;
}

.med-modal-interior .campo .input-error {
    border-color: #DC2626 !important;
}

.med-modal-interior .campo :is(input, select, textarea):focus {
    outline: none;
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.med-modal-interior .formulario-inferior {
    border-top: 1px solid var(--fc-border);
    padding-top: 18px;
    margin-top: 22px;
}

@media (max-width: 650px) {
    .med-modal-interior .formulario {
        padding: 15px !important;
    }

    .med-modal-interior .campos-grid {
        grid-template-columns: 1fr !important;
    }

    .modulo-medicamentos .indicadores {
        grid-template-columns: repeat(
            auto-fit, minmax(140px, 1fr)
        ) !important;
    }
}


/* FC-INDICADORES-SIN-LINEAS */

.indicadores .indicador::before,
.indicadores .tarjeta-indicador::before {
    display: none !important;
    content: none !important;
}

.indicadores .indicador,
.indicadores .tarjeta-indicador {
    border-top: 1px solid var(--fc-border) !important;
}



/* FC-HOMOLOGACION-CONVENIOS */

.indicadores,
.indicadores-grid {
    gap: 16px !important;
    margin-bottom: 24px;
}

.indicadores > :is(article, button, .indicador),
.indicadores-grid > :is(article, button, .indicador),
.tarjeta-indicador,
.indicador-card {
    background: #FFFFFF !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 9px !important;
    box-shadow: 0 3px 12px #243b5308 !important;
    box-sizing: border-box;
}

:is(.tarjeta-indicador, .indicador-card, .indicador)::before {
    content: none !important;
    display: none !important;
}

.indicadores > button:hover,
.indicadores-grid > button:hover {
    background: var(--fc-light) !important;
    border-color: var(--fc-accent) !important;
}

.indicadores > button[aria-pressed="true"],
.indicadores > .indicador-activo,
.indicadores > .seleccionado,
.indicadores > .indicador-seleccionado {
    background: var(--fc-light) !important;
    border-color: var(--fc-accent) !important;
}

:is(.icono-indicador, .indicador-icono) {
    border-radius: 8px !important;
}

:is(.tarjeta, .panel, .fc-card) {
    border-radius: 9px !important;
    box-shadow: 0 3px 12px #243b5308 !important;
}

:is(
    .tarjeta-encabezado,
    .encabezado-tarjeta,
    .encabezado-panel,
    .panel-encabezado,
    .encabezado-formulario,
    .tr-desplegable-header
) {
    background: linear-gradient(
        110deg,
        var(--fc-light),
        #FFFFFF
    ) !important;
    border-bottom: 1px solid var(--fc-border) !important;
    border-radius: 9px 9px 0 0;
    padding: 20px 23px !important;
}

:is(
    .tarjeta-encabezado,
    .encabezado-tarjeta,
    .encabezado-panel,
    .panel-encabezado,
    .encabezado-formulario,
    .tr-desplegable-header
) h2 {
    color: var(--fc-primary) !important;
    font-weight: 800 !important;
    font-size: calc(18px * var(--fc-font-scale, 1)) !important;
}

:is(
    .icono-seccion,
    .icono-formulario,
    .icono-panel
) {
    width: 43px !important;
    height: 43px !important;
    min-width: 43px !important;
    background: #FFFFFF !important;
    border: 1px solid var(--fc-border);
    border-radius: 8px !important;
    color: var(--fc-accent) !important;
}

:is(
    .titulo-seccion,
    .titulo-formulario,
    .titulo-subseccion,
    .subtitulo-formulario,
    .titulo-grupo
) {
    color: var(--fc-primary) !important;
    border-radius: 6px !important;
}

form input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="range"]):not([type="file"]),
form select,
form textarea {
    border-radius: 5px !important;
    box-sizing: border-box;
    font-family: inherit;
}

form input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="range"]):not([type="file"]),
form select {
    min-height: 44px;
}

form :is(input, select, textarea):focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 1px;
}

form label {
    font-weight: 700;
}

:is(
    .boton-principal,
    .fc-btn-primary,
    .boton-guardar
) {
    border-radius: 6px !important;
    font-weight: 700 !important;
}

thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    font-weight: 700 !important;
}

tbody tr:hover {
    background: var(--fc-background);
}

@media (max-width: 650px) {
    :is(
        .tarjeta-encabezado,
        .encabezado-tarjeta,
        .encabezado-panel,
        .panel-encabezado,
        .encabezado-formulario,
        .tr-desplegable-header
    ) {
        padding: 16px !important;
    }

    .indicadores,
    .indicadores-grid {
        gap: 12px !important;
    }
}

/* FIN FC-HOMOLOGACION-CONVENIOS */

</style>
