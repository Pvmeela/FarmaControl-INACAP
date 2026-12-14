<script setup>
import gruposTerapeuticos from '@/Data/gruposTerapeuticos.json'

// FC-CLASIFICACION-TERAPEUTICA
import compatibilidadFarmaceutica from '@/Data/compatibilidadFarmaceutica.json'
import { watch as watchNotificacion } from 'vue'
import { computed, ref, nextTick, watch } from 'vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import GraficoModulo from '@/Components/GraficoModulo.vue'
import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'
import FormularioSeccion from '@/Components/FormularioSeccion.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import PaginacionModulo from '@/Components/PaginacionModulo.vue'

import FiltrosModulo from '@/Components/FiltrosModulo.vue'

import EstadoModulo from '@/Components/EstadoModulo.vue'

import AccionesTabla from '@/Components/AccionesTabla.vue'

import FichaDetalle from '@/Components/FichaDetalle.vue'

import AlertaModulo from '@/Components/AlertaModulo.vue'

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

const datosClasificacion = {
    grupo_terapeutico: '',
    laboratorio: '',
    tipo_producto: '',
}

const form = useForm({
    ...datosIniciales,
    ...datosClasificacion,
})
const formEditar = useForm({
    ...datosIniciales,
    ...datosClasificacion,
})

const formularioActual = computed(() =>
    mostrarEdicion.value ? formEditar : form
)

const campos = [
    {
        nombre: 'nombre',
        etiqueta: 'Nombre comercial',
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

]


// FC-COMPATIBILIDAD-FARMACEUTICA

const opcionesForma = Object.keys(compatibilidadFarmaceutica)

const reglaActual = computed(() =>
    compatibilidadFarmaceutica[
        formularioActual.value.forma_farmaceutica
    ] ?? null
)

const opcionesPresentacion = computed(() =>
    reglaActual.value?.presentaciones ?? []
)

const opcionesConcentracion = computed(() =>
    reglaActual.value?.concentraciones ?? []
)

const partesConcentracion = ref([
    { valor: '', unidad: '' },
])

const concentracionAnterior = ref('')

function sincronizarConcentracion() {
    formularioActual.value.concentracion =
        partesConcentracion.value.every(
            p => Number(p.valor) > 0 &&
                opcionesConcentracion.value.includes(p.unidad)
        )
        ? partesConcentracion.value
            .map(p => p.valor + ' ' + p.unidad)
            .join(' + ')
        : ''
}

function agregarConcentracion() {
    partesConcentracion.value.push({
        valor: '',
        unidad: '',
    })

    sincronizarConcentracion()
}

function quitarConcentracion(indice) {
    partesConcentracion.value.splice(indice, 1)
    sincronizarConcentracion()
}

function cambiarFormaFarmaceutica() {
    const actual = formularioActual.value

    actual.concentracion = ''
    actual.presentacion = ''
    actual.cantidad_contenido = ''
    actual.unidad_contenido = ''

    partesConcentracion.value = [
        { valor: '', unidad: '' },
    ]

    concentracionAnterior.value = ''

    if (reglaActual.value?.contenidos.length === 1) {
        actual.unidad_contenido =
            reglaActual.value.contenidos[0]
    }

    actual.clearErrors(
        'forma_farmaceutica',
        'concentracion',
        'presentacion',
        'cantidad_contenido',
        'unidad_contenido'
    )
}

function cargarConcentracion(medicamento) {
    const original = medicamento.concentracion ?? ''

    const partes = original.split(/\s*\+\s*/).map(texto => {
        const resultado = texto.trim().match(
            /^([0-9]+(?:[.,][0-9]+)?)\s+(.+)$/
        )

        if (!resultado) return null

        const unidad = resultado[2]
            .replace(/µg|μg/g, 'mcg')
            .replace(/ml/gi, 'mL')

        return {
            valor: resultado[1].replace(',', '.'),
            unidad,
        }
    })

    const compatibles = partes.every(p =>
        p && Number(p.valor) > 0 &&
        opcionesConcentracion.value.includes(p.unidad)
    )

    concentracionAnterior.value =
        compatibles ? '' : original

    partesConcentracion.value = compatibles
        ? partes
        : [{ valor: '', unidad: '' }]

    sincronizarConcentracion()
}

const contenidoEntero = computed(() =>
    [
        'unidades',
        'comprimidos',
        'capsulas',
        'dosis',
        'sobres',
        'ampollas',
    ].includes(formularioActual.value.unidad_contenido)
)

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

const unidadesContenidoCompatibles = computed(() =>
    unidadesContenido.filter(unidad =>
        reglaActual.value?.contenidos.includes(unidad.valor)
    )
)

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


// FC-CATEGORIAS-LATERALES

const categoriaSeleccionada = ref('todos')
const laboratorioSeleccionado = ref('todos')
const principioSeleccionado = ref('todos')
const mostrarCategorias = ref(true)

const categoriasCatalogo = computed(() => {
    const cantidades = new Map()

    for (const medicamento of props.medicamentos) {
        const categoria =
            medicamento.grupo_terapeutico || 'Sin clasificar'

        cantidades.set(
            categoria,
            (cantidades.get(categoria) || 0) + 1
        )
    }

    return [
        {
            nombre: 'Todos los medicamentos',
            valor: 'todos',
            cantidad: props.medicamentos.length,
        },
        ...Array.from(cantidades.entries())
            .sort((a, b) => a[0].localeCompare(b[0], 'es'))
            .map(([nombre, cantidad]) => ({
                nombre,
                valor: nombre,
                cantidad,
            })),
    ]
})

const productosCategoria = computed(() =>
    props.medicamentos.filter(medicamento =>
        categoriaSeleccionada.value === 'todos' ||
        (medicamento.grupo_terapeutico || 'Sin clasificar') ===
            categoriaSeleccionada.value
    )
)

const laboratoriosCatalogo = computed(() =>
    [...new Set(
        productosCategoria.value
            .map(m => m.laboratorio)
            .filter(Boolean)
    )].sort((a, b) => a.localeCompare(b, 'es'))
)

const principiosCatalogo = computed(() =>
    [...new Set(
        productosCategoria.value
            .map(m => m.principio_activo)
            .filter(Boolean)
    )].sort((a, b) => a.localeCompare(b, 'es'))
)

function seleccionarCategoria(categoria) {
    categoriaSeleccionada.value = categoria
    laboratorioSeleccionado.value = 'todos'
    principioSeleccionado.value = 'todos'
    paginaActual.value = 1
}

function limpiarClasificacionCatalogo() {
    categoriaSeleccionada.value = 'todos'
    laboratorioSeleccionado.value = 'todos'
    principioSeleccionado.value = 'todos'
    paginaActual.value = 1
}

const medicamentosFiltradosOriginales = computed(() => {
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
    limpiarClasificacionCatalogo()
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

    if (mostrarFormulario.value) {
        cargarConcentracion(form)
    }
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

    formEditar.presentacion =
        medicamento.presentacion ?? ''

    formEditar.grupo_terapeutico =
        medicamento.grupo_terapeutico ?? ''

    formEditar.laboratorio =
        medicamento.laboratorio ?? ''

    formEditar.tipo_producto =
        medicamento.tipo_producto ?? ''

    cargarConcentracion(medicamento)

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
    sincronizarConcentracion()

    const actual = formularioActual.value

    if (!actual.concentracion) {
        actual.setError(
            'concentracion',
            'Completa una concentración válida.'
        )
        return
    }

    if (!opcionesPresentacion.value.includes(actual.presentacion)) {
        actual.setError(
            'presentacion',
            'Selecciona una presentación compatible.'
        )
        return
    }

    if (!reglaActual.value?.contenidos.includes(actual.unidad_contenido)) {
        actual.setError(
            'unidad_contenido',
            'Selecciona una unidad compatible.'
        )
        return
    }

    if (
        !(Number(actual.cantidad_contenido) > 0) ||
        (contenidoEntero.value &&
            !Number.isInteger(Number(actual.cantidad_contenido)))
    ) {
        actual.setError(
            'cantidad_contenido',
            contenidoEntero.value
                ? 'Ingresa una cantidad entera mayor que cero.'
                : 'Ingresa una cantidad mayor que cero.'
        )
        return
    }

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

const medicamentosFiltrados = computed(() =>
    medicamentosFiltradosOriginales.value.filter(medicamento => {
        const categoria =
            medicamento.grupo_terapeutico || 'Sin clasificar'

        return (
            (
                categoriaSeleccionada.value === 'todos' ||
                categoriaSeleccionada.value === categoria
            ) &&
            (
                laboratorioSeleccionado.value === 'todos' ||
                laboratorioSeleccionado.value === medicamento.laboratorio
            ) &&
            (
                principioSeleccionado.value === 'todos' ||
                principioSeleccionado.value === medicamento.principio_activo
            )
        )
    })
)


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

function abrirFicha(medicamento) {
    medicamentoConsultado.value = medicamento
    menuAccionesId.value = null

}

function cerrarFicha() {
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

            <EncabezadoModulo titulo="Medicamentos"
                descripcion="Administra el catálogo de medicamentos, sus antecedentes farmacéuticos y sus condiciones de dispensación."
                seccion="Gestión farmacéutica" :icono="iconos.medicamento">
                <button
                        v-if="puedeAdministrarMedicamentos"
                        type="button"
                        class="fc-btn fc-btn-primary fc-btn-accion-principal"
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
            </EncabezadoModulo>

            <!-- INDICADORES -->

            <div class="fc-stats-grid">
                <IndicadorModulo v-for="(indicador, indice) in indicadores" :key="indicador.titulo"
                    :titulo="indicador.titulo" :valor="indicador.cantidad" :descripcion="indicador.descripcion"
                    :icono="iconos[indicador.icono]" :tipo="['primary', 'success', 'danger', 'warning'][indice]"
                    :interactivo="true"
                    :seleccionado="filtroClasificacion === 'todos' && (indice === 3 ? filtroStock === 'alertas' && filtroEstado === 'activos' : filtroStock === 'todos' && filtroEstado === ['todos', 'activos', 'inactivos'][indice])"
                    @seleccionar="seleccionarIndicador(indice)" />
            </div>
            <section class="med-analisis">
                <GraficoModulo titulo="Composición del catálogo" descripcion="Disponibilidad administrativa de medicamentos."
                    tipo="dona" unidad="Medicamentos" :datos="[{ etiqueta: 'Activos', valor: totalActivos, clave: 'activos' }, { etiqueta: 'Inactivos', valor: totalInactivos, clave: 'inactivos' }]"
                    :interactivo="true" :seleccionado="filtroEstado" @seleccionar="seleccionarIndicador($event === 'activos' ? 1 : 2)">
                    <template #pie>Selecciona un estado para filtrar el catálogo.</template>
                </GraficoModulo>
                <GraficoModulo titulo="Clasificación farmacológica" descripcion="Distribución según condiciones de dispensación."
                    tipo="barras" unidad="Medicamentos" :datos="distribucionFarmacologica.map(g => ({ etiqueta: g.titulo, valor: g.cantidad, clave: g.filtro }))"
                    :interactivo="true" :seleccionado="filtroClasificacion" @seleccionar="seleccionarClasificacion">
                    <template #pie>Selecciona una clasificación para consultar sus medicamentos.</template>
                </GraficoModulo>
            </section>

            <AlertaModulo v-if="mensajeExito" tipo="success" :mensaje="mensajeExito" cerrable @cerrar="mensajeExito = ''" />
            <AlertaModulo v-if="totalAlertas > 0" tipo="warning" titulo="Alertas de existencias">
                Hay {{ totalAlertas }} medicamentos activos con stock bajo o quiebre de stock.
            </AlertaModulo>
            <AlertaModulo v-if="!puedeAdministrarMedicamentos" tipo="info" mensaje="Tu perfil dispone de acceso de consulta al catálogo de medicamentos." />

            <!-- FORMULARIO INTEGRADO -->

            <section
                v-if="
                    puedeAdministrarMedicamentos &&
                    (mostrarFormulario || mostrarEdicion)
                "
                ref="formularioRef"
                class="med-form-anchor"
            >
                <FormularioIntegrado :titulo="mostrarEdicion ? 'Editar medicamento' : 'Registrar medicamento'"
                    descripcion="Completa los antecedentes del medicamento."
                    :icono="mostrarEdicion ? iconos.editar : iconos.medicamento"
                    :procesando="formularioActual.processing" @cerrar="cerrarFormulario">

                <form
                    class="med-formulario"
                    @submit.prevent="enviarFormulario"
                >

                    <!-- IDENTIFICACIÓN FARMACÉUTICA -->


<FormularioSeccion
    titulo="Identificación farmacéutica"
    descripcion="Información principal del medicamento."
    :icono="iconos.medicamento"
>
    <div class="med-campos-grid">
        <div class="med-campo" style="grid-column: 1 / -1">
            <label for="med-grupo-terapeutico">
                Grupo terapéutico
                <span class="med-obligatorio">*</span>
            </label>

            <select
                id="med-grupo-terapeutico"
                v-model="formularioActual.grupo_terapeutico"
                required
            >
                <option value="">Seleccionar grupo terapéutico</option>

                <option
                    v-for="grupo in gruposTerapeuticos"
                    :key="grupo"
                    :value="grupo"
                >
                    {{ grupo }}
                </option>
            </select>

            <span
                v-if="formularioActual.errors.grupo_terapeutico"
                class="med-error"
            >
                {{ formularioActual.errors.grupo_terapeutico }}
            </span>
        </div>

        <div class="med-campo">
            <label for="med-laboratorio">
                Laboratorio fabricante
                <span class="med-obligatorio">*</span>
            </label>

            <input
                id="med-laboratorio"
                v-model="formularioActual.laboratorio"
                type="text"
                maxlength="150"
                placeholder="Ingresar laboratorio"
                required
            />

            <span
                v-if="formularioActual.errors.laboratorio"
                class="med-error"
            >
                {{ formularioActual.errors.laboratorio }}
            </span>
        </div>

        <div class="med-campo">
            <label for="med-tipo-producto">
                Tipo de producto
                <span class="med-obligatorio">*</span>
            </label>

            <select
                id="med-tipo-producto"
                v-model="formularioActual.tipo_producto"
                required
            >
                <option value="">Seleccionar tipo</option>
                <option value="generico">Genérico</option>
                <option value="marca">De marca</option>
            </select>

            <span
                v-if="formularioActual.errors.tipo_producto"
                class="med-error"
            >
                {{ formularioActual.errors.tipo_producto }}
            </span>
        </div>

        <div
            v-for="campo in campos.filter(c =>
                ['nombre', 'principio_activo'].includes(c.nombre)
            )"
            :key="campo.nombre"
            class="med-campo"
        >
            <label :for="'med-' + campo.nombre">
                {{ campo.etiqueta }}
                <span class="med-obligatorio">*</span>
            </label>

            <input
                :id="'med-' + campo.nombre"
                v-model="formularioActual[campo.nombre]"
                :placeholder="campo.ejemplo"
                :maxlength="campo.maximo"
                required
            />

            <span
                v-if="formularioActual.errors[campo.nombre]"
                class="med-error"
            >
                {{ formularioActual.errors[campo.nombre] }}
            </span>
        </div>

        <div class="med-campo" style="grid-column: 1 / -1">
            <label for="med-forma-farmaceutica">
                Forma farmacéutica
                <span class="med-obligatorio">*</span>
            </label>

            <select
                id="med-forma-farmaceutica"
                v-model="formularioActual.forma_farmaceutica"
                @change="cambiarFormaFarmaceutica"
                required
            >
                <option value="">Seleccionar forma farmacéutica</option>

                <option
                    v-if="formularioActual.forma_farmaceutica &&
                        !opcionesForma.includes(formularioActual.forma_farmaceutica)"
                    :value="formularioActual.forma_farmaceutica"
                    disabled
                >
                    {{ formularioActual.forma_farmaceutica }} (requiere corrección)
                </option>

                <option
                    v-for="forma in opcionesForma"
                    :key="forma"
                    :value="forma"
                >
                    {{ forma }}
                </option>
            </select>

            <span
                v-if="formularioActual.errors.forma_farmaceutica"
                class="med-error"
            >
                {{ formularioActual.errors.forma_farmaceutica }}
            </span>
        </div>

        <div
            v-if="concentracionAnterior"
            class="med-error"
            style="grid-column: 1 / -1"
        >
            Concentración anterior: {{ concentracionAnterior }}.
            Debes corregir este valor antes de guardar.
        </div>

        <template
            v-for="(parte, indice) in partesConcentracion"
            :key="indice"
        >
            <div class="med-campo">
                <label :for="'med-concentracion-' + indice">
                    Concentración
                    <span v-if="indice > 0">{{ indice + 1 }}</span>
                    <span class="med-obligatorio">*</span>
                </label>

                <input
                    :id="'med-concentracion-' + indice"
                    v-model="parte.valor"
                    type="number"
                    min="0.000001"
                    step="0.000001"
                    placeholder="Ej: 500"
                    :disabled="!reglaActual"
                    @input="sincronizarConcentracion"
                    required
                />
            </div>

            <div class="med-campo">
                <label :for="'med-unidad-concentracion-' + indice">
                    Unidad de concentración
                    <span class="med-obligatorio">*</span>
                </label>

                <select
                    :id="'med-unidad-concentracion-' + indice"
                    v-model="parte.unidad"
                    :disabled="!reglaActual"
                    @change="sincronizarConcentracion"
                    required
                >
                    <option value="">Seleccionar unidad</option>

                    <option
                        v-for="unidad in opcionesConcentracion"
                        :key="unidad"
                        :value="unidad"
                    >
                        {{ unidad }}
                    </option>
                </select>

                <button
                    v-if="indice > 0"
                    type="button"
                    class="med-boton"
                    @click="quitarConcentracion(indice)"
                >
                    Quitar concentración
                </button>
            </div>
        </template>

        <div class="med-campo" style="grid-column: 1 / -1">
            <span
                v-if="formularioActual.errors.concentracion"
                class="med-error"
            >
                {{ formularioActual.errors.concentracion }}
            </span>

            <span class="med-nota">
                Las unidades disponibles dependen de la forma farmacéutica.
            </span>

            <button
                v-if="reglaActual && partesConcentracion.length < 4"
                type="button"
                class="med-boton"
                @click="agregarConcentracion"
            >
                + Agregar otra concentración
            </button>
        </div>
    </div>
</FormularioSeccion>

                    <FormularioSeccion titulo="Presentación y contenido" descripcion="Formato comercial y cantidad por envase." :icono="iconos.medicamento">
                        <div class="med-campos-grid">
                            <div class="med-campo">
                                <label for="med-presentacion">Presentación <span class="med-obligatorio">*</span></label>

<select
    id="med-presentacion"
    v-model="formularioActual.presentacion"
    :disabled="!reglaActual"
    required
    :aria-invalid="!!formularioActual.errors.presentacion"
>
    <option value="">Seleccionar presentación</option>

    <option
        v-for="opcion in opcionesPresentacion"
        :key="opcion"
        :value="opcion"
    >
        {{ opcion }}
    </option>
</select>

                                <span v-if="formularioActual.errors.presentacion" class="med-error">{{ formularioActual.errors.presentacion }}</span>
                            </div>
                            <div class="med-campo">
                                <label for="med-cantidad">
                                    Cantidad de contenido
                                </label>

                                <input
                                    id="med-cantidad"
                                    v-model="formularioActual.cantidad_contenido"
                                    type="number"
                                    :min="contenidoEntero ? 1 : 0.0001"
                                    :step="contenidoEntero ? 1 : 0.0001"
                                    :disabled="!reglaActual"
                                    required
                                    placeholder="Ej: 30 o 100"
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
                                    :disabled="!reglaActual"
                                    required
                                >
                                    <option value="">
                                        Seleccionar unidad
                                    </option>

                                    <option
                                        v-for="unidad in unidadesContenidoCompatibles"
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

                    </FormularioSeccion>

                    <!-- CONFIGURACIÓN DE INVENTARIO -->

                    <FormularioSeccion titulo="Configuración de inventario" descripcion="Define el umbral de stock y el precio de venta." :icono="iconos.medicamento">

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

                    </FormularioSeccion>

                    <!-- CLASIFICACIÓN FARMACOLÓGICA -->

                    <FormularioSeccion titulo="Clasificación farmacológica" descripcion="Establece las condiciones de control y receta." :icono="iconos.medicamento">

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

                    </FormularioSeccion>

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
                </FormularioIntegrado>

            </section>

            <!-- CATÁLOGO -->

            <section id="med-catalogo" class="med-tarjeta">

                <header class="med-tarjeta-encabezado fc-panel-header">

                    <div class="med-titulo-icono">

                        <div class="med-icono-seccion fc-panel-header-icon">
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

                <FiltrosModulo v-model="busqueda" placeholder="Buscar medicamento..."
                    :filtros-activos="!!busqueda || filtroEstado !== 'todos' || filtroStock !== 'todos' || filtroClasificacion !== 'todos'"
                    @limpiar="limpiarFiltros">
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

                    <template #rapidos>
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



                </div>
                    </template>
                </FiltrosModulo>




<div class="med-catalogo-distribucion"
    :class="{ 'med-catalogo-sin-lateral': !mostrarCategorias }">

    <aside
        v-if="mostrarCategorias"
        class="med-categorias-lateral"
    >
        <div class="med-categorias-titulo">
            <strong>Categorías</strong>

            <button
                type="button"
                class="med-categorias-toggle"
                aria-label="Ocultar categorías"
                @click="mostrarCategorias = false"
            >
                <svg viewBox="0 0 24 24">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
            </button>
        </div>

        <button
            v-for="categoria in categoriasCatalogo"
            :key="categoria.valor"
            type="button"
            class="med-categoria-opcion"
            :class="{
                seleccionada:
                    categoriaSeleccionada === categoria.valor
            }"
            :aria-pressed="
                categoriaSeleccionada === categoria.valor
            "
            @click="seleccionarCategoria(categoria.valor)"
        >
            <svg viewBox="0 0 24 24">
                <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10H3z"/>
            </svg>

            <span>{{ categoria.nombre }}</span>

            <small>{{ categoria.cantidad }}</small>
        </button>
    </aside>

    <div class="med-catalogo-contenido">

        <div class="med-catalogo-barra">

            <button
                v-if="!mostrarCategorias"
                type="button"
                class="med-categorias-mostrar"
                @click="mostrarCategorias = true"
            >
                <svg viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                    <path d="M9 4v16"/>
                </svg>

                Categorías
            </button>

            <div class="med-catalogo-seleccion">
                <strong>
                    {{
                        categoriaSeleccionada === 'todos'
                            ? 'Todos los medicamentos'
                            : categoriaSeleccionada
                    }}
                </strong>

                <small>
                    {{ medicamentosFiltrados.length }}
                    productos encontrados
                </small>
            </div>

        </div>

        <div class="med-catalogo-filtros">

            <select
                v-model="principioSeleccionado"
                aria-label="Filtrar por principio activo"
                @change="paginaActual = 1"
            >
                <option value="todos">
                    Todos los principios activos
                </option>

                <option
                    v-for="principio in principiosCatalogo"
                    :key="principio"
                    :value="principio"
                >
                    {{ principio }}
                </option>
            </select>

            <select
                v-model="laboratorioSeleccionado"
                aria-label="Filtrar por laboratorio"
                @change="paginaActual = 1"
            >
                <option value="todos">
                    Todos los laboratorios
                </option>

                <option
                    v-for="laboratorio in laboratoriosCatalogo"
                    :key="laboratorio"
                    :value="laboratorio"
                >
                    {{ laboratorio }}
                </option>
            </select>

        </div>

<TablaModulo etiqueta="Catálogo de medicamentos" ancho-minimo="1000px">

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


<tr v-for="medicamento in medicamentosPaginados" :key="medicamento.id">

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

                                            <span class="med-laboratorio-catalogo">
        {{ medicamento.laboratorio || 'Laboratorio por identificar' }}
        <template v-if="medicamento.tipo_producto">
            · {{ medicamento.tipo_producto === 'generico'
                ? 'Genérico'
                : 'De marca' }}
        </template>
    </span>

    <span class="med-presentacion-catalogo">
        {{ medicamento.presentacion }}
        <template v-if="medicamento.cantidad_contenido">
            · {{ Number(medicamento.cantidad_contenido) }}
            {{ medicamento.unidad_contenido }}
        </template>
    </span>

    <small class="med-codigo">
                                                {{ medicamento.codigo ?? '—' }}
                                            </small>

                                        </div>

                                    </div>
                                </td>

                                <td>

                                    <EstadoModulo :tipo="medicamento.es_controlado ? 'warning' : 'neutral'" :mostrar-punto="false">{{ textoClasificacion(medicamento) }}</EstadoModulo>

                                    <small
                                        v-if="medicamento.requiere_receta"
                                        class="med-receta"
                                    >
                                        {{ textoTipoReceta(medicamento.tipo_receta) }}
                                    </small>

                                </td>

                                <td>

                                    <EstadoModulo :tipo="({ quiebre: 'danger', bajo: 'warning', suficiente: 'success' })[medicamento.estado_stock] || 'neutral'" :mostrar-punto="true">{{ textoStock(medicamento.estado_stock) }}</EstadoModulo>

                                    <small class="med-receta">
                                        Mínimo: {{ medicamento.stock_minimo ?? 0 }}
                                    </small>

                                </td>

                                <td class="med-precio">
                                    {{ formatearPrecio(medicamento.precio_venta) }}
                                </td>

                                <td>
                                    <EstadoModulo :tipo="medicamento.activo ? 'success' : 'danger'" :mostrar-punto="true">{{ medicamento.activo ? 'Activo' : 'Inactivo' }}</EstadoModulo>
                                </td>

                                <td class="med-columna-acciones">
                                    <AccionesTabla ver :editar="puedeAdministrarMedicamentos"
                                        :cambiar-estado="puedeAdministrarMedicamentos" :activo="!!medicamento.activo"
                                        :deshabilitado="cambiandoEstadoId !== null"
                                        @ver="abrirFicha(medicamento)" @editar="editarDesdeMenu(medicamento)"
                                        @cambiar-estado="cambiarEstadoDesdeMenu(medicamento)" />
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

                    </TablaModulo>
    </div>
</div>

                <PaginacionModulo
                    v-model:registrosPorPagina="registrosPorPagina"
                    :pagina-actual="paginaActual"
                    :total-paginas="totalPaginas"
                    :total-registros="medicamentosFiltrados.length"
                    :primer-registro="primerRegistro"
                    :ultimo-registro="ultimoRegistro"
                    @cambiar-pagina="cambiarPagina"
                />



            </section>


            <!-- FICHA DEL MEDICAMENTO -->

            <FichaDetalle :abierto="!!medicamentoConsultado"
                :titulo="medicamentoConsultado?.nombre || 'Ficha farmacéutica'"
                :descripcion="medicamentoConsultado ? `${medicamentoConsultado.concentracion || ''} · ${medicamentoConsultado.forma_farmaceutica || ''}` : ''"
                :codigo="medicamentoConsultado?.codigo || ''" @cerrar="cerrarFicha">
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

                    <template #acciones>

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

                    </template>
            </FichaDetalle>


        </main>
    </FarmaLayout>
</template>

<style scoped>
.med-pagina :deep(.fc-filtros-contenido select) { min-height: 42px; flex: 1 1 160px; border: 1px solid var(--fc-border); padding: 10px; background: white; font: inherit; font-size: 13px; border-radius: 14px !important; }

.med-form-anchor { scroll-margin-top: 24px; }
.med-formulario { padding: 0; }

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
    background: var(--fc-light);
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
    background: var(--fc-sidebar-activo);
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
    background: #ffffff;
    color: var(--fc-text);
    font-family: inherit;
    font-size: 13px;
    border-radius: 14px !important;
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
    background: white;
    color: var(--fc-text);
    font-size: 12px;
    border-radius: 14px !important;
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
    background: var(--fc-light);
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
    background: var(--fc-sidebar-activo);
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




<style scoped>
/* FC-CATEGORIAS-LATERALES */

.med-catalogo-distribucion {
    --catalogo-pastel: #DCEBFA;
    --catalogo-principal: #294E82;

    display: grid;
    grid-template-columns: 225px minmax(0, 1fr);
    gap: 18px;
    align-items: start;
    padding-top: 16px;
}

:global([data-entorno="cesfam"]) .med-catalogo-distribucion {
    --catalogo-pastel: #EDE5F7;
    --catalogo-principal: #594475;
}

.med-catalogo-sin-lateral {
    grid-template-columns: minmax(0, 1fr);
}

.med-categorias-lateral {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 14px;
    padding: 10px;
    min-width: 0;
}

.med-categorias-titulo {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 9px 14px;
    color: #111827;
    font-size: 14px;
}

.med-categorias-toggle,
.med-categorias-mostrar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: 1px solid #E5E7EB;
    border-radius: 9px;
    background: #FFFFFF;
    color: var(--catalogo-principal);
    padding: 7px;
    cursor: pointer;
}

.med-categoria-opcion {
    display: flex;
    align-items: center;
    gap: 9px;
    width: 100%;
    padding: 11px 9px;
    margin-bottom: 3px;
    border: 1px solid transparent;
    border-radius: 10px;
    background: transparent;
    color: #374151;
    text-align: left;
    font-size: 12px;
    cursor: pointer;
}

.med-categoria-opcion:hover {
    background: #F8FAFC;
}

.med-categoria-opcion.seleccionada {
    background: var(--catalogo-pastel);
    color: var(--catalogo-principal);
    font-weight: 800;
}

.med-categoria-opcion span {
    flex: 1;
    line-height: 1.4;
}

.med-categoria-opcion small {
    flex-shrink: 0;
    min-width: 23px;
    padding: 3px 5px;
    background: #F1F5F9;
    border-radius: 6px;
    text-align: center;
    font-size: 10px;
    font-weight: 700;
}

.med-categoria-opcion.seleccionada small {
    background: #FFFFFF;
}

.med-categoria-opcion svg,
.med-categorias-toggle svg,
.med-categorias-mostrar svg {
    flex-shrink: 0;
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.med-catalogo-contenido {
    min-width: 0;
}

.med-catalogo-barra {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}

.med-catalogo-seleccion {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.med-catalogo-seleccion strong {
    font-size: 15px;
    font-weight: 800;
    color: #111827;
}

.med-catalogo-seleccion small {
    font-size: 12px;
    color: #4B5563;
}

.med-catalogo-filtros {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 16px;
}

.med-catalogo-filtros select {
    width: 100%;
    min-width: 0;
    min-height: 42px;
    padding: 9px 12px;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    background: #FFFFFF;
    color: #374151;
    font-size: 12px;
}

.med-laboratorio-catalogo,
.med-presentacion-catalogo {
    display: block;
    font-size: 11px;
    line-height: 1.6;
    color: #4B5563;
}

.med-laboratorio-catalogo {
    font-weight: 700;
}

@media (max-width: 1100px) {
    .med-catalogo-distribucion {
        grid-template-columns: 190px minmax(0, 1fr);
        gap: 12px;
    }

    .med-catalogo-sin-lateral {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 850px) {
    .med-catalogo-distribucion {
        grid-template-columns: minmax(0, 1fr);
    }

    .med-categorias-lateral {
        display: flex;
        align-items: center;
        gap: 7px;
        overflow-x: auto;
    }

    .med-categoria-opcion {
        width: auto;
        flex-shrink: 0;
        margin: 0;
    }

    .med-categoria-opcion span {
        white-space: nowrap;
    }

    .med-categorias-titulo {
        flex-shrink: 0;
        padding: 8px;
        gap: 8px;
    }
}

@media (max-width: 550px) {
    .med-catalogo-filtros {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>

<style scoped>
/* Homologación de formularios: validaciones y adaptación local. */
form :is(small,span,p):is(.error,.texto-error,.med-error,.error-texto,.fc-error-message) {
    color: var(--fc-danger) !important;
    font-size: 12px;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
form fieldset, form .campo { min-width: 0; }
form :is(input,select,textarea):not([type="checkbox"]):not([type="radio"]):not([type="hidden"]) {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
}
</style>
