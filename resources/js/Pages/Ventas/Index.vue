<script setup>
import FormularioSeccion from '@/Components/FormularioSeccion.vue'
import axiosBusquedaPaciente from 'axios'
import AlertaModulo from '@/Components/AlertaModulo.vue'
import EstadoModulo from '@/Components/EstadoModulo.vue'
import FiltrosModulo from '@/Components/FiltrosModulo.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

import { computed, ref, nextTick } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

const props = defineProps({
    clientesFacturacion: { type: Array, default: () => [] },
    cajaAbierta: { type: Boolean, default: false },
    beneficios: {
        type: Array,
        default: () => [],
    },
    ventas: {
        type: Array,
        default: () => [],
    },
    medicamentos: {
        type: Array,
        default: () => [],
    },
    pacientes: {
        type: Array,
        default: () => [],
    },
    recetas: {
        type: Array,
        default: () => [],
    },
    esQuimicoFarmaceutico: {
        type: Boolean,
        default: false,
    },
    flash: {
        type: Object,
        default: () => ({}),
    },
})

const page = usePage()

const mostrarFormulario = ref(false)
const busqueda = ref('')
const filtroTipo = ref('todos')
const formularioRef = ref(null)
const historialRef = ref(null)

// FORMULARIO

const nuevoItem = () => ({
    medicamento_id: '',
    cantidad: 1,
})

const form = useForm({
    guardar_receptor: false,
    tipo_comprobante: 'boleta',
    receptor: {
        rut: '',
        razon_social: '',
        giro: '',
        direccion: '',
        comuna: '',
        correo: '',
    },
    medio_pago: '',
    cliente_id: '',
    titular_rut: '',
    receta_id: '',
    convenio_id: '',
    acreditacion_confirmada: false,
    items: [nuevoItem()],
})


const buscarReceptor = ref('')
const normalizarCliente = v => String(v ?? '').toLowerCase().replace(/[.\s-]/g, '')
const clientesCoincidentes = computed(() => {
    const q = normalizarCliente(buscarReceptor.value)
    return q ? props.clientesFacturacion.filter(c => [c.rut,c.razon_social].some(v => normalizarCliente(v).includes(q))).slice(0,8) : []
})
function seleccionarReceptor(c) {
    for (const k of Object.keys(form.receptor)) form.receptor[k] = c[k] ?? ''
    formatearRutReceptor()
    buscarReceptor.value = ''
}
const camposReceptor = [
    { clave: 'rut', etiqueta: 'RUT', maximo: 16 },
    { clave: 'razon_social', etiqueta: 'Razón social', maximo: 150 },
    { clave: 'giro', etiqueta: 'Giro comercial', maximo: 150 },
    { clave: 'direccion', etiqueta: 'Dirección', maximo: 150 },
    { clave: 'comuna', etiqueta: 'Comuna', maximo: 150 },
    { clave: 'correo', etiqueta: 'Correo electrónico (opcional)', maximo: 254, opcional: true },
]

function rutReceptorValido(valor) {
    const rut = String(valor || '').replace(/[.\s-]/g, '').toUpperCase()

    if (!/^\d{1,8}[0-9K]$/.test(rut)) return false

    const numero = rut.slice(0, -1)
    if (Number(numero) === 0) return false

    let suma = 0
    let factor = 2

    for (const digito of numero.split('').reverse()) {
        suma += Number(digito) * factor
        factor = factor === 7 ? 2 : factor + 1
    }

    const dv = 11 - suma % 11
    const esperado = dv === 11 ? '0' : dv === 10 ? 'K' : String(dv)

    return rut.slice(-1) === esperado
}

function formatearRutReceptor() {
    const rut = form.receptor.rut
        .replace(/[^0-9kK]/g, '')
        .toUpperCase()
        .slice(0, 9)

    form.receptor.rut = rut.length > 1
        ? rut.slice(0, -1).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '-' + rut.slice(-1)
        : rut
}

const receptorValido = computed(() => {
    if (form.tipo_comprobante !== 'factura') return true

    return rutReceptorValido(form.receptor.rut) &&
        camposReceptor.every(campo =>
            campo.opcional || Boolean(form.receptor[campo.clave]?.trim())
        ) &&
        (!form.receptor.correo ||
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.receptor.correo))
})

const mensajeExito = computed(() =>
    props.flash?.success ||
    page.props.flash?.success ||
    ''
)

// ICONOS

const iconos = {
    venta: 'M3 3h2l3 12h12l3-9H6 M9 20h.01 M19 20h.01',
    dinero: 'M3 5h18v14H3z M12 9a3 3 0 1 0 0 6a3 3 0 1 0 0-6 M6 12h.01 M18 12h.01',
    medicamento: 'M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7',
    agregar: 'M12 5v14 M5 12h14',
    eliminar: 'M3 6h18 M9 6V3h6v3 M5 6l1 15h12l1-15 M10 10v7 M14 10v7',
    documento: 'M5 3h10l4 4v14H5z M14 3v5h5 M8 12h8 M8 16h8',
    buscar: 'M16 16l5 5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
    check: 'M20 6L9 17l-5-5',
    historial: 'M3 4v6h6 M3 10a9 9 0 1 1 1 8 M12 7v5l4 2',
    escudo: 'M12 3l8 3v6c0 5-8 9-8 9s-8-4-8-9V6z M8 12l3 3 5-6',
    usuario: 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z M4 21v-2a8 8 0 0 1 16 0v2',
    informacion: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z M12 11v6 M12 7h.01',
    flecha: 'M4 12h16 M14 6l6 6-6 6',
}

// FORMATO DE DATOS

const dinero = valor =>
    new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(Number(valor) || 0)

const numero = valor =>
    Number(valor || 0).toLocaleString('es-CL')

const fecha = valor => {
    if (!valor) return '—'

    const resultado = new Date(valor)

    if (Number.isNaN(resultado.getTime())) {
        return '—'
    }

    return resultado.toLocaleString('es-CL', {
        timeZone: 'America/Santiago',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

// MEDICAMENTOS Y PRECIOS

function medicamentoSeleccionado(id) {
    return props.medicamentos.find(
        medicamento =>
            String(medicamento.id) === String(id)
    )
}

function codigoVenta(venta) {
    return venta.codigo_interno ||
        'VEN-' + String(venta.id).padStart(6, '0')
}

function textoPresentacion(m) {
    if (!m) return ''

    const contenido = m.cantidad_contenido && m.unidad_contenido
        ? Number(m.cantidad_contenido).toLocaleString('es-CL', {
            maximumFractionDigits: 4
        }) + ' ' + m.unidad_contenido
        : ''

    return [
        m.concentracion,
        m.forma_farmaceutica,
        m.presentacion,
        contenido
    ].filter(Boolean).join(' · ')
}

// FC-BUSQUEDA-PACIENTE-RUT

const rutBusqueda = ref('')
const pacienteEncontrado = ref(null)
const recetasEncontradas = ref([])
const beneficiosEncontrados = ref([])
const buscandoPaciente = ref(false)
const errorBusquedaPaciente = ref('')

let solicitudPaciente = 0

function quitarPaciente() {
    solicitudPaciente++
    buscandoPaciente.value = false
    pacienteEncontrado.value = null
    recetasEncontradas.value = []
    beneficiosEncontrados.value = []
    rutBusqueda.value = ''
    errorBusquedaPaciente.value = ''
    form.cliente_id = ''
    form.titular_rut = ''
    cambiarPaciente()
}

async function buscarPacientePorRut() {
    const rut = rutBusqueda.value.trim()

    if (!rut || buscandoPaciente.value || form.processing) {
        return
    }

    quitarPaciente()
    rutBusqueda.value = rut

    const solicitud = ++solicitudPaciente

    buscandoPaciente.value = true

    try {
        const { data } = await axiosBusquedaPaciente.post(
            '/ventas/buscar-paciente',
            { rut },
            { headers: { Accept: 'application/json' } }
        )

        if (solicitud !== solicitudPaciente) return

        pacienteEncontrado.value = data.paciente
        recetasEncontradas.value = data.recetas || []
        beneficiosEncontrados.value = data.beneficios || []

        form.cliente_id = data.paciente.id || ''
        form.titular_rut = data.paciente.rut
        rutBusqueda.value = data.paciente.rut

        cambiarPaciente()

    } catch (error) {
        if (solicitud !== solicitudPaciente) return

        errorBusquedaPaciente.value =
            error.response?.status === 429
                ? 'Demasiadas búsquedas. Intenta nuevamente en un minuto.'
                : error.response?.data?.message ||
                    'No fue posible consultar al cliente.'

    } finally {
        if (solicitud === solicitudPaciente) {
            buscandoPaciente.value = false
        }
    }
}

const recetasPaciente = computed(() =>
    recetasEncontradas.value.filter(r =>
        form.titular_rut &&
        String(r.titular_rut || '').replace(/\./g, '') ===
        String(form.titular_rut).replace(/\./g, '')
    )
)

const recetaSeleccionada = computed(() =>
    recetasPaciente.value.find(r =>
        String(r.id) === String(form.receta_id)
    )
)

function detalleReceta(id) {
    return recetaSeleccionada.value?.detalles?.find(d =>
        String(d.medicamento_id) === String(id)
    )
}


const beneficiosPaciente = computed(() =>
    (pacienteEncontrado.value
        ? beneficiosEncontrados.value
        : props.beneficios
    ).filter(beneficio => {

        if (beneficio.modalidad_acreditacion === 'directa') {
            return true
        }

        if (!form.cliente_id) return false

        return (beneficio.pacientes_ids || []).some(id =>
            String(id) === String(form.cliente_id)
        )
    })
)

const beneficioSeleccionado = computed(() =>
    beneficiosPaciente.value.find(beneficio =>
        String(beneficio.id) === String(form.convenio_id)
    ) || null
)

const tiposBeneficio = {
    comercial: 'Convenio comercial',
    isapre: 'Isapre',
    seguro_complementario: 'Seguro complementario',
    descuento_especial: 'Descuento especial',
}


const documentosAcreditacion = {
    tne: 'Tarjeta Nacional Estudiantil (TNE)',
    credencial_estudiantil: 'Credencial estudiantil',
    tne_o_credencial: 'TNE o credencial estudiantil',
    cedula: 'Cédula de identidad',
    credencial_institucional: 'Credencial institucional',
    otro: 'Otro documento según los requisitos',
}

const requiereAcreditacion = computed(() =>
    beneficioSeleccionado.value?.modalidad_acreditacion === 'directa'
)

const beneficioAcreditado = computed(() =>
    Boolean(beneficioSeleccionado.value) &&
    (
        !requiereAcreditacion.value ||
        form.acreditacion_confirmada
    )
)

function cambiarBeneficio() {
    form.acreditacion_confirmada = false
    form.clearErrors('convenio_id', 'acreditacion_confirmada')
}

function cambiarPaciente() {
    form.receta_id = ''
    form.convenio_id = ''
    form.acreditacion_confirmada = false
    form.clearErrors()
}

function cambiarReceta() {
    form.clearErrors()
}

function stockDisponible(item) {
    return Number(
        medicamentoSeleccionado(item.medicamento_id)?.stock_vitrina || 0
    )
}

function limiteCantidad(item) {
    const stock = stockDisponible(item)

    if (form.receta_id) {
        return Math.min(
            stock,
            Number(detalleReceta(item.medicamento_id)?.cantidad_disponible || 0)
        )
    }

    return stock
}

function problemaMedicamento(item) {
    const m = medicamentoSeleccionado(item.medicamento_id)

    if (!m) return ''

    if (m.es_controlado && !props.esQuimicoFarmaceutico) {
        return 'Venta exclusiva del químico farmacéutico.'
    }

    if ((m.requiere_receta || m.es_controlado) && !recetaSeleccionada.value) {
        return 'Este medicamento requiere una receta médica.'
    }

    if (recetaSeleccionada.value) {
        const receta = recetaSeleccionada.value

        if (!detalleReceta(m.id)) {
            return 'El medicamento no está incluido en la receta.'
        }

        if (
            (m.requiere_receta || m.es_controlado) &&
            receta.tipo_receta !== m.tipo_receta
        ) {
            return 'El tipo de receta no es compatible.'
        }

        if (
            ['retenida', 'cheque'].includes(receta.tipo_receta) &&
            !props.esQuimicoFarmaceutico
        ) {
            return 'La receta debe ser validada por un químico farmacéutico.'
        }

        if (Number(item.cantidad) > Number(detalleReceta(m.id).cantidad_disponible)) {
            return 'La cantidad supera el saldo de la receta.'
        }
    }

    if (stockDisponible(item) <= 0) {
        return 'Sin stock utilizable en vitrina.'
    }

    if (Number(item.cantidad) > stockDisponible(item)) {
        return 'La cantidad supera el stock disponible en vitrina.'
    }

    return ''
}

function precioCentavos(item) {
    const medicamento = medicamentoSeleccionado(
        item.medicamento_id
    )

    if (
        !medicamento ||
        medicamento.precio_venta === null ||
        medicamento.precio_venta === undefined ||
        medicamento.precio_venta === ''
    ) {
        return null
    }

    const precio = Number(medicamento.precio_venta)

    if (!Number.isFinite(precio) || precio <= 0) {
        return null
    }

    return Math.round(precio * 100)
}

function subtotalCentavos(item) {
    const cantidad = Number(item.cantidad)
    const precio = precioCentavos(item)

    if (
        precio === null ||
        !Number.isInteger(cantidad) ||
        cantidad < 1
    ) {
        return 0
    }

    return cantidad * precio
}

function subtotal(item) {
    return subtotalCentavos(item) / 100
}

const totalCentavos = computed(() =>
    form.items.reduce(
        (suma, item) => suma + subtotalCentavos(item),
        0
    )
)


const porcentajeBeneficio = computed(() =>
    beneficioAcreditado.value ? Number(beneficioSeleccionado.value?.porcentaje || 0) : 0
)

const descuentoCentavos = computed(() =>
    Math.round(
        totalCentavos.value *
        Math.round(porcentajeBeneficio.value * 100) /
        10000
    )
)

const totalFinalCentavos = computed(() =>
    totalCentavos.value - descuentoCentavos.value
)

const descuentoPesos = computed(() =>
    descuentoCentavos.value / 100
)

const total = computed(() =>
    totalFinalCentavos.value / 100
)

// Desglose de IVA incluido en el precio.

const netoCentavos = computed(() =>
    Math.floor(
        (totalFinalCentavos.value * 100 + 59) / 119
    )
)

const totalPesos = computed(() =>
    totalFinalCentavos.value / 100
)

const netoPesos = computed(() =>
    Math.round(netoCentavos.value / 100)
)

const ivaPesos = computed(() =>
    Math.round(totalFinalCentavos.value / 100) - netoPesos.value
)

const itemsSeleccionados = computed(() =>
    form.items.filter(
        item => item.medicamento_id !== ''
    )
)

const unidadesSeleccionadas = computed(() =>
    itemsSeleccionados.value.reduce(
        (suma, item) => {
            const cantidad = Number(item.cantidad)

            return suma + (
                Number.isInteger(cantidad) &&
                cantidad > 0
                    ? cantidad
                    : 0
            )
        },
        0
    )
)

// VALIDACIÓN DE VENTA

const ventaValida = computed(() =>
    props.cajaAbierta &&

    ['efectivo', 'debito', 'credito'].includes(form.medio_pago) &&

    (form.medio_pago !== 'efectivo' || efectivoSuficiente.value) &&
    form.items.length > 0 &&

    (!form.receta_id || Boolean(form.titular_rut)) &&

    (!form.convenio_id || beneficioAcreditado.value) &&

    totalFinalCentavos.value > 0 &&

    (!form.receta_id || Boolean(recetaSeleccionada.value)) &&

    form.items.every(item => !problemaMedicamento(item)) &&

    receptorValido.value &&

    ['boleta', 'factura'].includes(
        form.tipo_comprobante
    ) &&

    form.items.every(item =>
        item.medicamento_id !== '' &&
        Number.isInteger(Number(item.cantidad)) &&
        Number(item.cantidad) > 0 &&
        precioCentavos(item) !== null
    ) &&

    new Set(
        form.items.map(
            item => String(item.medicamento_id)
        )
    ).size === form.items.length &&

    Number.isSafeInteger(totalCentavos.value) &&
    totalCentavos.value > 0 &&
    totalCentavos.value <= 999999999999
)

// INDICADORES

const totalUnidades = computed(() =>
    props.ventas.reduce(
        (suma, venta) =>
            suma + (venta.detalles || []).reduce(
                (cantidad, detalle) =>
                    cantidad + Number(detalle.cantidad || 0),
                0
            ),
        0
    )
)

const montoAcumulado = computed(() =>
    props.ventas.reduce(
        (suma, venta) =>
            suma + Number(venta.total || 0),
        0
    )
)

const indicadores = computed(() => [
    {
        titulo: 'Ventas registradas',
        valor: numero(props.ventas.length),
        descripcion: 'Operaciones de venta simuladas',
        icono: 'venta',
        color: 'principal',
    },
    {
        titulo: 'Unidades vendidas',
        valor: numero(totalUnidades.value),
        descripcion: 'Medicamentos retirados del inventario',
        icono: 'medicamento',
        color: 'azul',
    },
    {
        titulo: 'Monto acumulado',
        valor: dinero(montoAcumulado.value),
        descripcion: 'Total de ventas simuladas',
        icono: 'dinero',
        color: 'verde',
    },
])

// HISTORIAL

function tipoComprobante(venta) {
    return venta.tipo_comprobante === 'factura'
        ? 'Factura simulada'
        : 'Boleta simulada'
}

function resumenMedicamentos(venta) {
    const detalles = venta.detalles || []

    if (!detalles.length) return 'Sin detalles'

    return detalles.map(detalle => {
        const nombre =
            detalle.medicamento?.nombre || 'Medicamento'

        return `${nombre} (${detalle.cantidad})`
    }).join(', ')
}

function cantidadVenta(venta) {
    return (venta.detalles || []).reduce(
        (suma, detalle) =>
            suma + Number(detalle.cantidad || 0),
        0
    )
}

function normalizar(texto) {
    return String(texto ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

const ventasFiltradas = computed(() => {
    const termino = normalizar(busqueda.value)

    return props.ventas.filter(venta => {
        const coincideBusqueda = [
            venta.id,
            codigoVenta(venta),
            venta.cliente?.rut,
            venta.cliente?.nombres,
            venta.cliente?.apellidos,
            venta.receta?.codigo_receta,
            `#${venta.id}`,
            resumenMedicamentos(venta),
            venta.usuario?.name,
            tipoComprobante(venta),
            fecha(venta.fecha_venta),
        ].some(valor =>
            normalizar(valor).includes(termino)
        )

        const coincideTipo =
            filtroTipo.value === 'todos' ||
            venta.tipo_comprobante === filtroTipo.value

        return coincideBusqueda && coincideTipo
    })
})

function limpiarFiltros() {
    busqueda.value = ''
    filtroTipo.value = 'todos'
}

// ACCIONES DEL FORMULARIO

function medicamentoOcupado(id, indiceActual) {
    return form.items.some(
        (item, indice) =>
            indice !== indiceActual &&
            String(item.medicamento_id) === String(id)
    )
}

async function agregarMedicamento() {
    if (
        form.processing ||
        form.items.length >= props.medicamentos.length
    ) {
        return
    }

    form.items.push(nuevoItem())
    form.clearErrors()

    await nextTick()

    document.getElementById(
        `medicamento-${form.items.length - 1}`
    )?.focus()
}

function quitarMedicamento(indice) {
    if (
        form.processing ||
        form.items.length <= 1
    ) return

    form.items.splice(indice, 1)
    form.clearErrors()
}

function limpiarVenta() {
    if (form.processing) return

    if (
        itemsSeleccionados.value.length > 0 &&
        !window.confirm(
            '¿Deseas limpiar los medicamentos de esta venta?'
        )
    ) {
        return
    }

    form.reset()
    form.items = [nuevoItem()]
    form.tipo_comprobante = 'boleta'
    form.medio_pago = ''
    form.clearErrors()
}

function registrarVenta() {
    if (form.processing || !ventaValida.value) {
        return
    }

    form.clearErrors()

    form.post('/ventas', {
        preserveScroll: true,

        onSuccess: () => {
            montoRecibido.value = ''
            consultasMedicamentos.value.clear()
            quitarPaciente()
            mostrarFormulario.value = false
            form.reset()
            form.items = [nuevoItem()]
            form.tipo_comprobante = 'boleta'
    form.medio_pago = ''
            form.clearErrors()
        },
    })
}

function verComprobante(venta) {
    router.visit(`/ventas/${venta.id}/comprobante`)
}

async function irFormulario() {
    if (!props.cajaAbierta) return
    mostrarFormulario.value = true
    await nextTick()

    formularioRef.value?.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
    })
}

function irHistorial() {
    historialRef.value?.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
    })
}

// FC-MEDIOS-PAGO

const mediosPagoVenta = [
    {
        valor: 'efectivo',
        nombre: 'Efectivo',
        icono: 'M3 5h18v14H3z M3 9a4 4 0 0 0 4-4 M17 5a4 4 0 0 0 4 4 M3 15a4 4 0 0 1 4 4 M17 19a4 4 0 0 1 4-4 M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
    },
    {
        valor: 'debito',
        nombre: 'Débito',
        icono: 'M3 5h18v14H3z M3 10h18 M7 15h4',
    },
    {
        valor: 'credito',
        nombre: 'Crédito',
        icono: 'M3 5h18v14H3z M3 10h18 M7 15h4 M15 15h2',
    },
]


// FC-PUNTO-VENTA-COMPACTO

const consultasMedicamentos = ref(new Map())
const montoRecibido = ref('')

function normalizarBusquedaVenta(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function resultadosMedicamentosVenta(item, indice) {
    const consulta = normalizarBusquedaVenta(
        consultasMedicamentos.value.get(item)
    )

    if (!consulta) return []

    const palabras = consulta.split(/\s+/)

    return props.medicamentos.filter(m => {
        const texto = normalizarBusquedaVenta([
            m.nombre,
            m.principio_activo,
            m.codigo,
            m.laboratorio,
            m.concentracion,
            m.forma_farmaceutica,
            m.presentacion
        ].filter(Boolean).join(' '))

        return palabras.every(p => texto.includes(p)) &&
            !medicamentoOcupado(m.id, indice) &&
            Number(m.stock_vitrina) > 0
    }).slice(0, 8)
}

function seleccionarMedicamentoVenta(item, medicamento) {
    item.medicamento_id = medicamento.id
    item.cantidad = 1

    consultasMedicamentos.value.delete(item)
}

function cambiarMedicamentoVenta(item) {
    item.medicamento_id = ''
    item.cantidad = 1

    consultasMedicamentos.value.delete(item)
}

function modificarCantidadVenta(item, diferencia) {
    const cantidad = Number(item.cantidad || 1)
    const limite = limiteCantidad(item)

    if (limite < 1) return

    item.cantidad = Math.max(
        1,
        Math.min(limite, cantidad + diferencia)
    )
}

const recibidoCentavos = computed(() =>
    Math.round(Number(montoRecibido.value || 0) * 100)
)

const efectivoSuficiente = computed(() =>
    montoRecibido.value !== '' &&
    Number.isSafeInteger(recibidoCentavos.value) &&
    Number(montoRecibido.value) >= 0 &&
    recibidoCentavos.value >= totalFinalCentavos.value
)

const vueltoCentavos = computed(() =>
    Math.max(
        0,
        recibidoCentavos.value - totalFinalCentavos.value
    )
)

const faltanteCentavos = computed(() =>
    Math.max(
        0,
        totalFinalCentavos.value - recibidoCentavos.value
    )
)

function dineroEfectivo(centavos) {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: centavos % 100 === 0 ? 0 : 2,
        maximumFractionDigits: 2
    }).format(centavos / 100)
}

</script>

<template>
    <Head title="Ventas | FarmaControl" />

    <FarmaLayout :ocultar-encabezado="true" v-slot="{ modulos }"
        titulo="Ventas simuladas"
        subtitulo="Punto de venta, comprobantes académicos y control de inventario."
    >


        <div class="modulo-ventas">



<EncabezadoModulo
    titulo="Ventas"
    descripcion="Gestiona las operaciones de venta de medicamentos, verifica la disponibilidad de existencias y las condiciones de dispensación. Permite registrar transacciones y consultar los comprobantes emitidos en el entorno de simulación académica."
    icono="M3 3h2l3 12h11l2-9H6M9 20h.01M18 20h.01"
    seccion="Gestión comercial"
    :modulos="modulos"
    :rutas="['/ventas', '/convenios']"
>
    <div class="acciones-encabezado">
                <button
                    type="button"
                    class="boton-secundario"
                    @click="irHistorial"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.historial" />
                    </svg>

                    Historial
                </button>

                <button
                    type="button"
                    class="boton-principal boton-nueva-venta"
                    @click="irFormulario"
                    :disabled="!cajaAbierta"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.agregar" />
                    </svg>

                    Registrar venta
                </button>
            </div>
</EncabezadoModulo>
<AlertaModulo v-if="!cajaAbierta" tipo="warning" titulo="Caja cerrada" mensaje="Debes abrir una caja antes de registrar una venta.">
    <Link href="/caja" class="fc-btn fc-btn-secondary" style="margin-top: 8px; display: inline-flex;">Ir a apertura de caja</Link>
</AlertaModulo>
<div class="fc-registro-integrado">
<form
                v-if="mostrarFormulario"
                ref="formularioRef"
                class="punto-venta"
                @submit.prevent="registrarVenta"
            >

                <!-- PANEL DE MEDICAMENTOS -->

                <section class="tarjeta panel-productos">

                    <div class="tarjeta-encabezado fc-panel-header">
                        <div class="titulo-con-icono">
                            <div class="icono-seccion fc-panel-header-icon">
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.venta" />
                                </svg>
                            </div>

                            <div>
                                <h2>Registrar nueva venta</h2>

                                <p>
                                    Selecciona los medicamentos
                                    de la operación.
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="boton-limpiar"
                            :disabled="form.processing"
                            @click="limpiarVenta"
                        >
                            Limpiar venta
                        </button>

                        <button
                            type="button"
                            class="boton-secundario"
                            :disabled="form.processing"
                            @click="mostrarFormulario = false"
                        >
                            Cerrar formulario
                        </button>
                    </div>

                    <div class="contenido-productos">

                        <!-- COMPROBANTE -->

                        <div class="campo">
                            <label>
                                Tipo de comprobante
                            </label>

                            <div class="tipos-comprobante">
                                <button
                                    v-for="tipo in ['boleta', 'factura']"
                                    :key="tipo"
                                    type="button"
                                    class="opcion-comprobante"
                                    :class="{
                                        seleccionado:
                                            form.tipo_comprobante === tipo
                                    }"
                                    :aria-pressed="
                                        form.tipo_comprobante === tipo
                                    "
                                    :disabled="form.processing"
                                    @click="form.tipo_comprobante = tipo"
                                >
                                    <svg viewBox="0 0 24 24">
                                        <path :d="iconos.documento" />
                                    </svg>

                                    <div>
                                        <strong>
                                            {{
                                                tipo === 'boleta'
                                                    ? 'Boleta'
                                                    : 'Factura'
                                            }}
                                        </strong>

                                        <small>
                                            Documento simulado
                                        </small>
                                    </div>

                                    <span class="radio-visual"></span>
                                </button>
                            </div>

                            <p
                                v-if="form.errors.tipo_comprobante"
                                class="error"
                            >
                                {{ form.errors.tipo_comprobante }}
                            </p>
                        </div>


                        <FormularioSeccion
                            v-if="form.tipo_comprobante === 'factura'"
                            titulo="Datos del receptor"
                            descripcion="Utilice exclusivamente datos ficticios para la simulación académica."
                            :icono="iconos.documento"
                        >
                            <div class="campo" style="grid-column:1/-1">
                                <label for="buscar-receptor">Buscar cliente registrado</label>
                                <input id="buscar-receptor" v-model="buscarReceptor" placeholder="RUT o razón social" />
                                <button v-for="c in clientesCoincidentes" :key="c.id" type="button" class="fc-btn fc-btn-secondary" @click="seleccionarReceptor(c)">{{ c.rut }} · {{ c.razon_social }}</button>
                            </div>
                            <div
                                v-for="campo in camposReceptor"
                                :key="campo.clave"
                                class="campo"
                            >
                                <label :for="'receptor-' + campo.clave">
                                    {{ campo.etiqueta }}{{ campo.opcional ? '' : ' *' }}
                                </label>

                                <input
                                    :id="'receptor-' + campo.clave"
                                    v-model.trim="form.receptor[campo.clave]"
                                    :type="campo.clave === 'correo' ? 'email' : 'text'"
                                    :maxlength="campo.maximo"
                                    :required="!campo.opcional"
                                    :disabled="form.processing"
                                    :aria-invalid="Boolean(form.errors['receptor.' + campo.clave])"
                                    @blur="campo.clave === 'rut' && formatearRutReceptor()"
                                />

                                <p
                                    v-if="form.errors['receptor.' + campo.clave]"
                                    class="error"
                                >
                                    {{ form.errors['receptor.' + campo.clave] }}
                                </p>

                                <p
                                    v-else-if="campo.clave === 'rut' && form.receptor.rut && !rutReceptorValido(form.receptor.rut)"
                                    class="error"
                                >
                                    Ingrese un RUT válido.
                                </p>
                            </div>

                            <label style="grid-column:1/-1;display:flex;align-items:center;gap:8px"><input type="checkbox" v-model="form.guardar_receptor" style="width:18px;height:18px;min-height:0" /> Guardar o actualizar cliente para futuras facturas</label>
                            <p v-if="form.errors.receptor" class="error">
                                {{ form.errors.receptor }}
                            </p>
                        </FormularioSeccion>

                        <div class="campo">
                            <label for="medio-pago">Medio de pago</label>

<div class="venta-medios-pago"
    role="group"
    aria-label="Medio de pago">

    <button
        v-for="medio in mediosPagoVenta"
        :key="medio.valor"
        type="button"
        class="venta-medio-pago"
        :class="{
            seleccionado: form.medio_pago === medio.valor
        }"
        :aria-pressed="form.medio_pago === medio.valor"
        :disabled="form.processing"
        @click="form.medio_pago = medio.valor"
    >
        <div class="venta-medio-icono">
            <svg viewBox="0 0 24 24">
                <path :d="medio.icono"/>
            </svg>
        </div>

        <span>{{ medio.nombre }}</span>

        <span class="venta-medio-check">
            <svg
                v-if="form.medio_pago === medio.valor"
                viewBox="0 0 24 24"
            >
                <path d="m5 12 4 4L19 6"/>
            </svg>
        </span>
    </button>
</div>

                            <p v-if="form.errors.medio_pago" class="error">
                                {{ form.errors.medio_pago }}
                            </p>
                            <p v-if="form.errors.caja" class="error">
                                {{ form.errors.caja }}
                                <Link href="/caja">Ir a caja diaria</Link>
                            </p>
                        </div>

                        <section class="datos-receta">
                            <h3>Paciente, prescripción y beneficios</h3>

                            <p class="texto-ayuda">
                                Los beneficios directos no requieren cliente registrado. La receta es obligatoria cuando el medicamento la requiere.
                            </p>

                            <div class="campos-receta">

                            <div class="campo campo-beneficio-venta">
                                <label for="beneficio-venta">
                                    Convenio o beneficio
                                </label>

                                <select
                                    id="beneficio-venta"
                                    v-model="form.convenio_id"
                                    :disabled="form.processing"
                                    :class="{ 'fc-selector-vacio': !form.convenio_id }"
                                    @change="cambiarBeneficio"
                                >
                                    <option value="">
                                        Sin beneficio asociado
                                    </option>

                                    <option
                                        v-for="beneficio in beneficiosPaciente"
                                        :key="beneficio.id"
                                        :value="beneficio.id"
                                    >
                                        {{ beneficio.nombre }} · {{ Number(beneficio.porcentaje) }} % · {{ beneficio.modalidad_acreditacion === "directa" ? "Acreditación directa" : "Afiliación" }}
                                    </option>
                                </select>

                                <p
                                    v-if="!form.cliente_id"
                                    class="fc-ayuda-beneficio"
                                >
                                    Puedes aplicar beneficios directos sin cliente. Para consultar afiliaciones, selecciona un cliente.
                                </p>

                                <p
                                    v-else-if="!beneficiosPaciente.length"
                                    class="fc-ayuda-beneficio"
                                >
                                    No existen beneficios vigentes disponibles para esta venta.
                                </p>


                                <!-- FC-ACREDITACION-DIRECTA-VENTAS -->

                                <div
                                    v-if="requiereAcreditacion"
                                    class="fc-acreditacion-venta"
                                >
                                    <div class="fc-acreditacion-titulo">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M3 5h18v14H3z M7 9h4 M7 13h4 M15 9h3 M15 13h3"/>
                                        </svg>

                                        <strong>Verificación del beneficio</strong>
                                    </div>

                                    <span>Documento requerido</span>

                                    <strong>
                                        {{ documentosAcreditacion[beneficioSeleccionado.documento_acreditacion] || 'Revisar condiciones del beneficio' }}
                                    </strong>

                                    <p v-if="beneficioSeleccionado.descripcion">
                                        {{ beneficioSeleccionado.descripcion }}
                                    </p>

                                    <label class="fc-confirmar-acreditacion">
                                        <input
                                            type="checkbox"
                                            v-model="form.acreditacion_confirmada"
                                            :disabled="form.processing"
                                            @change="form.clearErrors('acreditacion_confirmada')"
                                        />

                                        <span>
                                            Confirmo que revisé el documento presentado y que el cliente cumple los requisitos del beneficio.
                                        </span>
                                    </label>

                                    <p
                                        v-if="form.errors.acreditacion_confirmada"
                                        class="error"
                                    >
                                        {{ form.errors.acreditacion_confirmada }}
                                    </p>
                                </div>

                                <div
                                    v-if="beneficioAcreditado"
                                    class="fc-beneficio-confirmado"
                                >
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M8 12l3 3 5-6"/>
                                    </svg>

                                    <div>
                                        <strong>{{ requiereAcreditacion ? "Acreditación verificada" : "Afiliación vigente" }}</strong>
                                        <span>
                                            {{ tiposBeneficio[beneficioSeleccionado.tipo] }}
                                            · {{ beneficioSeleccionado.institucion }}
                                            · {{ porcentajeBeneficio }} %
                                        </span>
                                    </div>
                                </div>

                                <p
                                    v-if="form.errors.convenio_id"
                                    class="error"
                                >
                                    {{ form.errors.convenio_id }}
                                </p>
                            </div>

                                <div class="campo">
                                    <label for="paciente-venta">RUT del cliente</label>

<div class="venta-buscador-paciente">

    <div
        v-if="!pacienteEncontrado"
        class="venta-busqueda-rut"
    >
        <input
            id="paciente-venta"
            v-model="rutBusqueda"
            type="text"
            maxlength="20"
            placeholder="Ej. 12.345.678-5"
            autocomplete="off"
            :disabled="buscandoPaciente || form.processing"
            @keydown.enter.prevent="buscarPacientePorRut"
            @input="errorBusquedaPaciente = ''"
        />

        <button
            type="button"
            class="venta-boton-buscar"
            :disabled="
                !rutBusqueda.trim() ||
                buscandoPaciente ||
                form.processing
            "
            @click="buscarPacientePorRut"
        >
            <svg viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="7"/>
                <path d="m16 16 5 5"/>
            </svg>

            {{ buscandoPaciente ? 'Buscando...' : 'Buscar' }}
        </button>
    </div>

    <div
        v-if="pacienteEncontrado"
        class="venta-paciente-identificado"
    >
        <div class="venta-paciente-icono">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
            </svg>
        </div>

        <div class="venta-paciente-datos">
            <strong>
                {{ pacienteEncontrado.nombres }}
                {{ pacienteEncontrado.apellidos }}
            </strong>

            <small>{{ pacienteEncontrado.rut }}</small>

            <small class="venta-paciente-confirmado">
                Paciente identificado
            </small>
        </div>

        <button
            type="button"
            class="venta-quitar-paciente"
            aria-label="Quitar cliente"
            title="Quitar cliente"
            :disabled="form.processing"
            @click="quitarPaciente"
        >
            <svg viewBox="0 0 24 24">
                <path d="m6 6 12 12M18 6 6 18"/>
            </svg>
        </button>
    </div>

    <p
        v-if="errorBusquedaPaciente"
        class="error"
        role="alert"
    >
        {{ errorBusquedaPaciente }}
    </p>

    <small
        v-if="!pacienteEncontrado"
        class="venta-paciente-ayuda"
    >
        Opcional para ventas sin cliente asociado.
    </small>

</div>

                                    <p v-if="form.errors.cliente_id" class="error">
                                        {{ form.errors.cliente_id }}
                                    </p>
                                </div>

                                <div class="campo">
                                    <label for="receta-venta">Receta vigente</label>
                                    <select
                                        id="receta-venta"
                                        v-model="form.receta_id"
                                        :class="{ 'fc-selector-vacio': !form.receta_id }"
                                        :disabled="!form.titular_rut || form.processing"
                                        @change="cambiarReceta"
                                    >
                                        <option value="">Sin receta asociada</option>
                                        <option
                                            v-for="r in recetasPaciente"
                                            :key="r.id"
                                            :value="r.id"
                                        >
                                            {{ r.codigo_receta }} · {{ r.tipo_receta }}
                                        </option>
                                    </select>
                                    <p v-if="form.errors.receta_id" class="error">
                                        {{ form.errors.receta_id }}
                                    </p>
                                    <p
                                        v-if="form.titular_rut && !recetasPaciente.length"
                                        class="error"
                                    >
                                        El titular no tiene recetas vigentes.
                                    </p>
                                </div>
                            </div>

                            <div v-if="recetaSeleccionada" class="receta-informacion">
                                <strong>Medicamentos prescritos</strong>
                                <div
                                    v-for="d in recetaSeleccionada.detalles"
                                    :key="d.id"
                                    class="saldo-receta"
                                >
                                    <span>{{ d.medicamento?.nombre }}</span>
                                    <strong>
                                        Saldo: {{ d.cantidad_disponible }} unidades
                                    </strong>
                                </div>
                            </div>

                            <Link href="/recetas" class="enlace">
                                Consultar recetas médicas
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.flecha" />
                                </svg>
                            </Link>
                        </section>

                        <div class="separador">
                            <h3>Medicamentos de la venta</h3>

                            <span>
                                {{ form.items.length }}
                                producto(s)
                            </span>
                        </div>

                        <!-- LISTADO DE PRODUCTOS -->

                        <div
                            v-for="(item, indice) in form.items"
                            :key="indice"
                            class="producto"
                        >
                            <div class="producto-encabezado">
                                <div class="producto-titulo">
                                    <span class="numero-producto">
                                        {{ indice + 1 }}
                                    </span>

                                    <strong>
                                        Medicamento {{ indice + 1 }}
                                    </strong>
                                </div>

                                <button
                                    v-if="form.items.length > 1"
                                    type="button"
                                    class="boton-eliminar"
                                    :disabled="form.processing"
                                    @click="quitarMedicamento(indice)"
                                >
                                    <svg viewBox="0 0 24 24">
                                        <path :d="iconos.eliminar" />
                                    </svg>

                                    Quitar
                                </button>
                            </div>

                            <div class="campos-producto">

                                <!-- MEDICAMENTO -->

                                <div class="campo campo-medicamento">
                                    <label
                                        :for="`medicamento-${indice}`"
                                    >
                                        Medicamento
                                        <span class="obligatorio">*</span>
                                    </label>


<div class="pv-buscador">

    <template v-if="!item.medicamento_id">

        <div class="pv-busqueda">
            <svg viewBox="0 0 24 24">
                <path :d="iconos.buscar"/>
            </svg>

            <input
                :id="`medicamento-${indice}`"
                :value="consultasMedicamentos.get(item) || ''"
                type="search"
                placeholder="Nombre, principio activo o código..."
                autocomplete="off"
                :disabled="form.processing"
                @input="consultasMedicamentos.set(item, $event.target.value)"
                @keydown.enter.prevent
            />
        </div>

        <div
            v-if="consultasMedicamentos.get(item)?.trim()"
            class="pv-resultados"
        >
            <button
                v-for="medicamento in resultadosMedicamentosVenta(item, indice)"
                :key="medicamento.id"
                type="button"
                class="pv-resultado"
                :disabled="form.processing"
                @click="seleccionarMedicamentoVenta(item, medicamento)"
            >
                <div class="pv-producto-icono">
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.medicamento"/>
                    </svg>
                </div>

                <div class="pv-producto-datos">
                    <strong>{{ medicamento.nombre }}</strong>

                    <small>{{ textoPresentacion(medicamento) }}</small>

                    <small v-if="medicamento.laboratorio">
                        {{ medicamento.laboratorio }}
                    </small>

                    <small>{{ medicamento.codigo }}</small>

                    <span class="pv-stock">
                        {{ medicamento.stock_vitrina }} disponibles
                    </span>

                    <span
                        v-if="medicamento.es_controlado || medicamento.requiere_receta"
                        class="pv-receta"
                    >
                        {{ medicamento.es_controlado
                            ? 'Medicamento controlado'
                            : 'Requiere receta' }}
                    </span>
                </div>

                <div class="pv-producto-precio">
                    <strong>
                        {{ Number(medicamento.precio_venta) > 0
                            ? dinero(medicamento.precio_venta)
                            : 'Sin precio' }}
                    </strong>

                    <span>+ Agregar</span>
                </div>
            </button>

            <p
                v-if="resultadosMedicamentosVenta(item, indice).length === 0"
                class="pv-sin-resultados"
            >
                No se encontraron medicamentos disponibles.
            </p>
        </div>

        <small v-else class="pv-ayuda">
            Busca por nombre comercial, principio activo,
            laboratorio o código.
        </small>

    </template>

    <div v-else class="pv-seleccionado">

        <div class="pv-producto-icono">
            <svg viewBox="0 0 24 24">
                <path :d="iconos.medicamento"/>
            </svg>
        </div>

        <div class="pv-producto-datos">
            <strong>
                {{ medicamentoSeleccionado(item.medicamento_id)?.nombre }}
            </strong>

            <small>
                {{ textoPresentacion(
                    medicamentoSeleccionado(item.medicamento_id)
                ) }}
            </small>

            <small>
                {{ medicamentoSeleccionado(item.medicamento_id)?.codigo }}
            </small>
        </div>

        <button
            type="button"
            class="pv-cambiar"
            :disabled="form.processing"
            @click="cambiarMedicamentoVenta(item)"
        >
            Cambiar
        </button>

    </div>

</div>


                                    <p
                                        v-if="
                                            form.errors[
                                                `items.${indice}.medicamento_id`
                                            ]
                                        "
                                        class="error"
                                    >
                                        {{
                                            form.errors[
                                                `items.${indice}.medicamento_id`
                                            ]
                                        }}
                                    </p>
                                </div>

                                <!-- CANTIDAD -->

                                <div class="campo">
                                    <label
                                        :for="`cantidad-${indice}`"
                                    >
                                        Cantidad
                                        <span class="obligatorio">*</span>
                                    </label>


<div class="pv-cantidad">

    <button
        type="button"
        aria-label="Disminuir cantidad"
        :disabled="form.processing || !item.medicamento_id || Number(item.cantidad) <= 1"
        @click="modificarCantidadVenta(item, -1)"
    >
        −
    </button>

    <input
                                        :id="`cantidad-${indice}`"
                                        v-model.number="item.cantidad"
                                        :disabled="form.processing"
                                        type="number"
                                        min="1"
                                        :max="item.medicamento_id ? limiteCantidad(item) : undefined"
                                        step="1"
                                        required
                                        :class="{
                                            'input-error':
                                                form.errors[
                                                    `items.${indice}.cantidad`
                                                ]
                                        }"
                                    />

    <button
        type="button"
        aria-label="Aumentar cantidad"
        :disabled="form.processing || !item.medicamento_id || Number(item.cantidad) >= limiteCantidad(item)"
        @click="modificarCantidadVenta(item, 1)"
    >
        +
    </button>

</div>


                                    <p
                                        v-if="
                                            form.errors[
                                                `items.${indice}.cantidad`
                                            ]
                                        "
                                        class="error"
                                    >
                                        {{
                                            form.errors[
                                                `items.${indice}.cantidad`
                                            ]
                                        }}
                                    </p>
                                </div>

                                <!-- PRECIO AUTOMÁTICO -->

                                <div class="campo">
                                    <label>Precio unitario</label>

                                    <div class="precio-unitario">
                                        {{
                                            !item.medicamento_id
                                                ? '—'
                                                : precioCentavos(item) === null
                                                    ? 'Sin precio'
                                                    : dinero(
                                                        precioCentavos(item) / 100
                                                    )
                                        }}
                                    </div>

                                    <small class="texto-ayuda">
                                        Precio del catálogo
                                    </small>
                                </div>
                            </div>

                            <!-- ALERTA DE PRECIO -->

                            <div
                                v-if="
                                    item.medicamento_id &&
                                    precioCentavos(item) === null
                                "
                                class="alerta-precio"
                            >
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.informacion" />
                                </svg>

                                <div>
                                    Este medicamento no tiene un
                                    precio de venta válido.

                                    <Link
                                        href="/medicamentos"
                                        class="enlace"
                                    >
                                        Consultar catálogo
                                    </Link>
                                </div>
                            </div>

                            <!-- SUBTOTAL -->

                            <div
                                v-if="item.medicamento_id"
                                class="informacion-medicamento"
                            >
                                <strong>
                                    {{ medicamentoSeleccionado(item.medicamento_id)?.codigo }}
                                </strong>

                                <p>
                                    {{ textoPresentacion(medicamentoSeleccionado(item.medicamento_id)) }}
                                </p>

                                <div class="datos-stock">
                                    <span :class="stockDisponible(item) > 0 ? 'stock-positivo' : 'stock-negativo'">
                                        Stock en vitrina: {{ stockDisponible(item) }} unidades
                                    </span>

                                    <span v-if="detalleReceta(item.medicamento_id)">
                                        Saldo receta: {{ detalleReceta(item.medicamento_id).cantidad_disponible }}
                                    </span>

                                    <span v-if="medicamentoSeleccionado(item.medicamento_id)?.es_controlado" class="etiqueta-controlado">
                                        Medicamento controlado
                                    </span>

                                    <span v-else-if="medicamentoSeleccionado(item.medicamento_id)?.requiere_receta">
                                        Requiere receta
                                    </span>
                                </div>
                            </div>

                            <div v-if="problemaMedicamento(item)" class="alerta-error">
                                {{ problemaMedicamento(item) }}
                            </div>

                            <div class="producto-inferior">
                                <span>
                                    {{
                                        medicamentoSeleccionado(
                                            item.medicamento_id
                                        )?.nombre ||
                                        'Medicamento no seleccionado'
                                    }}
                                </span>

                                <div>
                                    <small>Subtotal</small>

                                    <strong>
                                        {{ dinero(subtotal(item)) }}
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <!-- ERRORES GENERALES -->

                        <div
                            v-if="form.errors.items"
                            class="alerta-error"
                            role="alert"
                        >
                            {{ form.errors.items }}
                        </div>

                        <div
                            v-if="medicamentos.length === 0"
                            class="alerta-precio"
                        >
                            No hay medicamentos disponibles
                            para registrar una venta.
                        </div>

                        <!-- AGREGAR PRODUCTO -->

                        <button
                            type="button"
                            class="boton-agregar"
                            :disabled="
                                form.processing ||
                                form.items.length >= medicamentos.length
                            "
                            @click="agregarMedicamento"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.agregar" />
                            </svg>

                            Agregar otro medicamento
                        </button>

                        <p class="texto-ayuda">
                            Los precios se obtienen automáticamente
                            del catálogo y no pueden modificarse
                            durante la venta.
                        </p>
                    </div>
                </section>

                <!-- RESUMEN DE VENTA -->

                <aside class="panel-resumen">

                    <section class="tarjeta resumen">

                        <div class="resumen-encabezado fc-panel-header">
                            <div class="icono-resumen fc-panel-header-icon">
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.documento" />
                                </svg>
                            </div>

                            <div>
                                <h2>Resumen de venta</h2>

                                <p>
                                    {{
                                        form.tipo_comprobante === 'factura'
                                            ? 'Factura simulada'
                                            : 'Boleta simulada'
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="resumen-contenido">

                            <div
                                v-if="itemsSeleccionados.length === 0"
                                class="carrito-vacio"
                            >
                                <div class="icono-vacio">
                                    <svg viewBox="0 0 24 24">
                                        <path :d="iconos.venta" />
                                    </svg>
                                </div>

                                <strong>Tu venta está vacía</strong>

                                <p>
                                    Selecciona medicamentos
                                    para comenzar.
                                </p>
                            </div>

                            <div
                                v-else
                                class="resumen-productos"
                            >
                                <div
                                    v-for="(item, indice) in itemsSeleccionados"
                                    :key="indice"
                                    class="resumen-producto"
                                >
                                    <div>
                                        <strong>
                                            {{
                                                medicamentoSeleccionado(
                                                    item.medicamento_id
                                                )?.nombre ||
                                                'Medicamento'
                                            }}
                                        </strong>

                                        <small>
                                            {{ item.cantidad }} unidad(es)

                                            <template
                                                v-if="precioCentavos(item) !== null"
                                            >
                                                ×
                                                {{
                                                    dinero(
                                                        precioCentavos(item) / 100
                                                    )
                                                }}
                                            </template>
                                        </small>
                                    </div>

                                    <strong class="importe">
                                        {{ dinero(subtotal(item)) }}
                                    </strong>
                                </div>
                            </div>

                            <div class="resumen-detalles">
                                <div>
                                    <span>Medicamentos</span>

                                    <strong>
                                        {{ itemsSeleccionados.length }}
                                    </strong>
                                </div>

                                <div>
                                    <span>Total de unidades</span>

                                    <strong>
                                        {{ unidadesSeleccionadas }}
                                    </strong>
                                </div>
                            </div>

                            <div class="desglose-tributario">
                                <div>
                                    <span>Subtotal antes del descuento</span>
                                    <strong>{{ dinero(totalCentavos / 100) }}</strong>
                                </div>

                                <div>
                                    <span>Descuento {{ porcentajeBeneficio > 0 ? `(${porcentajeBeneficio} %)` : '' }}</span>
                                    <strong class="fc-descuento-aplicado">
                                        {{ descuentoPesos > 0 ? '−' : '' }}{{ dinero(descuentoPesos) }}
                                    </strong>
                                </div>

                                <div>
                                    <span>Monto neto</span>
                                    <strong>{{ dinero(netoPesos) }}</strong>
                                </div>

                                <div>
                                    <span>IVA (19 %)</span>
                                    <strong>{{ dinero(ivaPesos) }}</strong>
                                </div>
                            </div>

                            <div
                                class="total-venta"
                                aria-live="polite"
                            >
                                <span>Total a pagar</span>

                                <strong>{{ dinero(total) }}</strong>

                                <small>Pesos chilenos · IVA incluido</small>
                            </div>


<div
    v-if="form.medio_pago === 'efectivo' && total > 0"
    class="pv-pago-efectivo"
>
    <h3>Pago en efectivo</h3>

    <label for="monto-recibido-venta">
        Monto recibido
    </label>

    <div class="pv-monto-recibido">
        <span>$</span>

        <input
            id="monto-recibido-venta"
            v-model.number="montoRecibido"
            type="number"
            min="0"
            step="1"
            placeholder="Ingresa el monto"
            :disabled="form.processing"
            @keydown.enter.prevent
        />
    </div>

    <div class="pv-montos-rapidos">
        <button
            v-for="monto in [1000, 5000, 10000, 20000]"
            :key="monto"
            type="button"
            :disabled="form.processing"
            @click="montoRecibido = monto"
        >
            {{ dinero(monto) }}
        </button>
    </div>

    <button
        type="button"
        class="pv-monto-exacto"
        :disabled="form.processing"
        @click="montoRecibido = Math.ceil(total)"
    >
        Pagar monto exacto
    </button>

    <div
        v-if="montoRecibido !== ''"
        class="pv-vuelto"
        :class="efectivoSuficiente ? 'suficiente' : 'insuficiente'"
        aria-live="polite"
    >
        <span>
            {{ efectivoSuficiente
                ? 'Vuelto a entregar'
                : 'Monto faltante' }}
        </span>

        <strong>
            {{ dineroEfectivo(
                efectivoSuficiente
                    ? vueltoCentavos
                    : faltanteCentavos
            ) }}
        </strong>
    </div>
</div>

<button
                                type="submit"
                                class="boton-confirmar"

                                :disabled="
                                    form.processing ||
                                    !ventaValida
                                "
                            >
                                <span
                                    v-if="form.processing"
                                    class="spinner"
                                ></span>

                                <svg
                                    v-else
                                    viewBox="0 0 24 24"
                                >
                                    <path :d="iconos.check" />
                                </svg>

                                {{
                                    form.processing
                                        ? 'Registrando venta...'
                                        : 'Registrar venta simulada'
                                }}
                            </button>

                            <p
                                v-if="!ventaValida"
                                class="ayuda-resumen"
                            >
                                {{ !cajaAbierta ? 'Debes abrir una caja antes de registrar una venta.' : !form.medio_pago
        ? 'Selecciona un medio de pago.'
        : form.medio_pago === 'efectivo' && !efectivoSuficiente
            ? 'Ingresa un monto recibido suficiente.'
            : 'Revisa los medicamentos, cantidades y requisitos de la venta.' }}
                            </p>

                            <div class="aviso-academico">
                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.escudo" />
                                </svg>

                                <div>
                                    <strong>Simulación académica</strong>

                                    <p>
                                        Documento sin validez
                                        tributaria.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- INFORMACIÓN FEFO -->

                    <section class="panel-fefo">
                        <div class="icono-seccion">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.escudo" />
                            </svg>
                        </div>

                        <div>
                            <h3>Control de inventario FEFO</h3>

                            <p>
                                El sistema validará el stock
                                disponible y priorizará los lotes
                                vigentes con vencimiento más próximo.
                            </p>

                            <Link
                                href="/lotes"
                                class="enlace"
                            >
                                Consultar inventario

                                <svg viewBox="0 0 24 24">
                                    <path :d="iconos.flecha" />
                                </svg>
                            </Link>
                        </div>
                    </section>
                </aside>
            </form>
</div>




            <!-- MENSAJE DE ÉXITO -->

            <Transition>
                <AlertaModulo v-if="mensajeExito" titulo="Operación completada" :mensaje="mensajeExito" tipo="success" />
            </Transition>

            <!-- INDICADORES -->

            <section class="indicadores">
                <IndicadorModulo v-for="(indicador, i) in indicadores" :key="indicador.titulo" :titulo="indicador.titulo" :valor="indicador.valor" :descripcion="indicador.descripcion" :icono="iconos[indicador.icono]" :tipo="i === 0 ? 'primary' : indicador.color === 'verde' ? 'success' : 'neutral'" />
            </section>

            <!-- PUNTO DE VENTA -->



            <!-- HISTORIAL DE VENTAS -->

            <section
                ref="historialRef"
                class="tarjeta historial"
            >
                <div class="tarjeta-encabezado fc-panel-header">
                    <div class="titulo-con-icono">
                        <div class="icono-seccion fc-panel-header-icon">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.historial" />
                            </svg>
                        </div>

                        <div>
                            <h2>Historial de ventas</h2>

                            <p>
                                Consulta las operaciones
                                y sus comprobantes simulados.
                            </p>
                        </div>
                    </div>

                    <span class="contador">
                        {{ ventas.length }} registros
                    </span>
                </div>

                <!-- FILTROS -->

                <FiltrosModulo v-model="busqueda" placeholder="Buscar código, medicamento, cliente o receta..." :filtros-activos="!!busqueda || filtroTipo !== 'todos'" @limpiar="limpiarFiltros">
                    <select class="fc-input"
                        v-model="filtroTipo"
                        aria-label="Tipo de comprobante"
                    >
                        <option value="todos">
                            Todos los comprobantes
                        </option>

                        <option value="boleta">
                            Boletas simuladas
                        </option>

                        <option value="factura">
                            Facturas simuladas
                        </option>
                    </select>
                </FiltrosModulo>

                <!-- TABLA -->

                <TablaModulo etiqueta="Historial de ventas" ancho-minimo="1100px">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Fecha y hora</th>
                                <th>Comprobante</th>
                                <th>Medicamentos</th>
                                <th>Unidades</th>
                                <th>Total</th>
                                <th>Paciente / receta</th>
                                <th>Responsable</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="venta in ventasFiltradas"
                                :key="venta.id"
                            >
                                <td>
                                    <strong class="numero-venta">
                                        {{ codigoVenta(venta) }}
                                    </strong>
                                </td>

                                <td class="fecha">
                                    {{ fecha(venta.fecha_venta) }}
                                </td>

                                <td>
                                    <EstadoModulo :texto="tipoComprobante(venta)" :tipo="venta.tipo_comprobante === 'factura' ? 'primary' : 'neutral'" />
                                </td>

                                <td class="medicamentos-tabla">
                                    <div
                                        v-for="(detalle, indice) in (venta.detalles || [])"
                                        :key="indice"
                                        class="detalle-medicamento"
                                    >
                                        <span>
                                            {{
                                                detalle.medicamento?.nombre ||
                                                'Medicamento'
                                            }}
                                        </span>

                                        <small>
                                            × {{ detalle.cantidad }}
                                        </small>
                                    </div>

                                    <span
                                        v-if="!(venta.detalles || []).length"
                                    >
                                        Sin detalles
                                    </span>
                                </td>

                                <td>
                                    <span class="unidades-tabla">
                                        {{ cantidadVenta(venta) }}
                                    </span>
                                </td>

                                <td>
                                    <strong class="total-tabla">
                                        {{ dinero(venta.total) }}
                                    </strong>
                                </td>

                                <td>
                                    <div v-if="venta.cliente">
                                        <strong>
                                            {{ venta.cliente.nombres }}
                                            {{ venta.cliente.apellidos }}
                                        </strong>
                                        <small class="dato-historial">
                                            {{ venta.cliente.rut }}
                                        </small>
                                        <small v-if="venta.receta" class="dato-historial">
                                            {{ venta.receta.codigo_receta }}
                                        </small>
                                    </div>
                                    <span v-else>Venta libre</span>
                                </td>

                                <td>
                                    <div class="responsable">
                                        <div class="usuario-icono">
                                            <svg viewBox="0 0 24 24">
                                                <path :d="iconos.usuario" />
                                            </svg>
                                        </div>

                                        <span>
                                            {{
                                                venta.usuario?.name ||
                                                'No disponible'
                                            }}
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="boton-comprobante"
                                        @click="verComprobante(venta)"
                                    >
                                        <svg viewBox="0 0 24 24">
                                            <path :d="iconos.documento" />
                                        </svg>

                                        Ver comprobante
                                    </button>
                                </td>
                            </tr>

                            <!-- SIN RESULTADOS -->

                            <tr v-if="ventasFiltradas.length === 0">
                                <td colspan="9">
                                    <div class="sin-resultados">
                                        <div class="icono-vacio">
                                            <svg viewBox="0 0 24 24">
                                                <path :d="iconos.historial" />
                                            </svg>
                                        </div>

                                        <strong>
                                            {{
                                                ventas.length === 0
                                                    ? 'No hay ventas registradas'
                                                    : 'No se encontraron resultados'
                                            }}
                                        </strong>

                                        <p>
                                            {{
                                                ventas.length === 0
                                                    ? 'Registra una venta para comenzar.'
                                                    : 'Modifica los filtros de búsqueda.'
                                            }}
                                        </p>

                                        <button
                                            v-if="ventas.length > 0"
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
                    </TablaModulo>

                <div class="tabla-inferior">
                    Mostrando {{ ventasFiltradas.length }}
                    de {{ ventas.length }} ventas
                </div>
            </section>
        </div>
    </FarmaLayout>
</template>

<style scoped src="../../../css/compartidos/homologacion-visual.css"></style>

<style scoped src="../../../css/compartidos/diseno-unificado.css"></style>

<style scoped src="../../../css/compartidos/interfaz-premium.css"></style>

<style scoped src="../../../css/compartidos/homologacion-paneles.css"></style>

<style scoped>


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

.acciones-encabezado {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.boton-principal,
.boton-secundario {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 17px;
    border-radius: 9px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-principal {
    background: var(--fc-accent);
    color: white;
}

.boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
}

.boton-secundario {
    border: 1px solid #e2e8f0;
    background: white;
    color: #475569;
}

.boton-secundario:hover:not(:disabled) {
    background: var(--fc-light);
    border-color: var(--fc-border);
    color: var(--fc-primary);
}

.boton-principal svg,
.boton-secundario svg {
    width: 17px;
    height: 17px;
}

.boton-limpiar {
    color: var(--fc-accent);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-limpiar:hover:not(:disabled) {
    text-decoration: underline;
}

.tarjeta-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    padding: 22px;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

.titulo-con-icono {
    display: flex;
    align-items: center;
    gap: 12px;
}

.tarjeta-encabezado h2 {
    font-size: calc(16px * var(--fc-font-scale, 1));
    color: #111827 !important;
    font-weight: 800 !important;
    text-transform: none !important;
}

.tarjeta-encabezado p {
    margin-top: 4px;
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.campo {
    min-width: 0;
}

.obligatorio {
    color: #dc2626;
}

.campo select,
.campo input,
.filtros select {
    width: 100%;
    min-height: 43px;
    padding: 10px 12px;
    border: 1px solid #dbe2ea;
    background: white;
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
    border-radius: 14px !important;
}

.campo select:focus,
.campo input:focus,
.filtros select:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.campo input:disabled,
.campo select:disabled {
    opacity: 0.65;
}

.campo .input-error {
    border-color: #ef4444;
}

.texto-ayuda {
    display: block;
    margin-top: 8px;
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

.error {
    margin-top: 7px;
    color: #dc2626;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.opcion-comprobante:hover:not(:disabled) {
    border-color: var(--fc-accent);
}

.opcion-comprobante.seleccionado {
    border-color: var(--fc-accent);
    background: var(--fc-light);
    color: var(--fc-accent);
    box-shadow: 0 0 0 1px var(--fc-accent);
}

.opcion-comprobante strong {
    display: block;
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 650;
}

.opcion-comprobante small {
    display: block;
    margin-top: 3px;
    color: #64748b;
    font-size: calc(9px * var(--fc-font-scale, 1));
}

.radio-visual {
    width: 15px;
    height: 15px;
    margin-left: auto;
    flex-shrink: 0;
    border: 1px solid #cbd5e1;
    border-radius: 50%;
    background: white;
}

.seleccionado .radio-visual {
    border: 4px solid var(--fc-accent);
}

.separador h3 {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.separador span {
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.producto-titulo {
    display: flex;
    align-items: center;
    gap: 9px;
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.numero-producto {
    display: grid;
    place-items: center;
    width: 25px;
    height: 25px;
    border-radius: 7px;
    background: var(--fc-light);
    color: var(--fc-accent);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.boton-eliminar {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 8px;
    border-radius: 6px;
    color: #dc2626;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-eliminar svg {
    width: 15px;
    height: 15px;
}

.boton-eliminar:hover:not(:disabled) {
    background: #fee2e2;
}

.producto-inferior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 15px;
    padding-top: 14px;
    border-top: 1px solid #e2e8f0;
}

.producto-inferior > span {
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.producto-inferior > div {
    flex-shrink: 0;
    text-align: right;
}

.producto-inferior small {
    display: block;
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.producto-inferior strong {
    display: block;
    margin-top: 3px;
    color: var(--fc-primary);
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.boton-agregar:hover:not(:disabled) {
    background: white;
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.06);
}

.boton-agregar svg {
    width: 17px;
    height: 17px;
}

.alerta-precio {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    margin: 13px 0;
    padding: 12px;
    border: 1px solid #fed7aa;
    border-radius: 8px;
    background: #fff7ed;
    color: #9a3412;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

.alerta-precio svg {
    width: 17px;
    height: 17px;
}

.alerta-error {
    margin: 15px 0;
    padding: 13px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: #fef2f2;
    color: #b91c1c;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.carrito-vacio {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 9px;
    padding: 17px 8px 23px;
    text-align: center;
}

.icono-vacio {
    display: grid;
    place-items: center;
    width: 53px;
    height: 53px;
    margin-bottom: 4px;
    border-radius: 15px;
    background: var(--fc-light);
    color: var(--fc-accent);
}

.icono-vacio svg {
    width: 25px;
    height: 25px;
}

.carrito-vacio strong {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.carrito-vacio p {
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

.resumen-productos {
    max-height: 270px;
    overflow-y: auto;
}

.resumen-producto {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 0;
    border-bottom: 1px solid #edf0f5;
}

.resumen-producto > div {
    min-width: 0;
}

.resumen-producto strong {
    display: block;
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
    overflow-wrap: anywhere;
}

.resumen-producto small {
    display: block;
    margin-top: 4px;
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.resumen-producto .importe {
    flex-shrink: 0;
    color: var(--fc-primary);
    font-weight: 700;
}

.resumen-detalles > div {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.resumen-detalles strong {
    color: var(--fc-primary);
}

.boton-confirmar:hover:not(:disabled) {
    background: var(--fc-hover);
    box-shadow: 0 5px 15px rgba(15, 23, 42, 0.15);
}

.ayuda-resumen {
    margin-top: 10px;
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
    line-height: 1.7;
    text-align: center;
}

.aviso-academico {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #edf0f5;
    color: #64748b;
}

.aviso-academico svg {
    width: 18px;
    height: 18px;
    color: var(--fc-accent);
}

.aviso-academico strong {
    color: #475569;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.aviso-academico p {
    margin-top: 3px;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.panel-fefo h3 {
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.panel-fefo p {
    margin: 6px 0 10px;
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

.enlace:hover {
    text-decoration: underline;
}

.enlace svg {
    width: 14px;
    height: 14px;
}

.historial {
    scroll-margin-top: 95px;
}

.contador {
    padding: 7px 12px;
    border-radius: 20px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.filtros {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 13px;
    padding: 18px 22px;
}

.filtros select {
    width: auto;
    min-width: 190px;
}

.tabla thead {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.tabla th {
    padding: 15px 16px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.tabla td {
    padding: 17px 16px;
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

.numero-venta {
    color: var(--fc-accent);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.fecha {
    white-space: nowrap;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.medicamentos-tabla {
    min-width: 180px;
    max-width: 280px;
}

.detalle-medicamento {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 9px;
    padding: 3px 0;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.detalle-medicamento small {
    flex-shrink: 0;
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.unidades-tabla {
    display: inline-block;
    min-width: 28px;
    padding: 5px 8px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #475569;
    text-align: center;
    font-weight: 600;
}

.total-tabla {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 750;
    white-space: nowrap;
}

.responsable {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 120px;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.usuario-icono {
    display: grid;
    place-items: center;
    width: 28px;
    height: 28px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #f1f5f9;
    color: #64748b;
}

.usuario-icono svg {
    width: 15px;
    height: 15px;
}

.boton-comprobante {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 11px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: var(--fc-light);
    color: var(--fc-accent);
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 650;
    white-space: nowrap;
}

.boton-comprobante svg {
    width: 15px;
    height: 15px;
}

.boton-comprobante:hover {
    border-color: var(--fc-accent);
    background: var(--fc-accent);
    color: white;
}

.tabla-inferior {
    padding: 16px 22px;
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.sin-resultados {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    padding: 40px 20px;
    text-align: center;
}

.sin-resultados strong {
    color: var(--fc-primary);
    font-size: calc(15px * var(--fc-font-scale, 1));
}

.sin-resultados p {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.spinner {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-top-color: white;
    border-radius: 50%;
    animation: girar 0.8s linear infinite;
}

@keyframes girar {
    to {
        transform: rotate(360deg);
    }
}

.v-enter-active,
.v-leave-active {
    transition: opacity 0.25s, transform 0.25s;
}

.v-enter-from,
.v-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

@media (max-width: 650px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .tarjeta-encabezado,
    .filtros {
        padding: 16px;
        background: var(--fc-light) !important;
        background-image: none !important;
        border-radius: 17px 17px 0 0 !important;
        color: #111827 !important;
        border-bottom: 1px solid var(--fc-border) !important;
    }

    .opcion-comprobante svg {
        width: 16px;
        height: 16px;
    }

    .opcion-comprobante small {
        font-size: 8px;
    }

    .filtros select {
        flex: 1;
        min-width: 150px;
    }

    .acciones-encabezado {
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation: none !important;
        transition: none !important;
    }
}

.modulo-ventas {
    min-width: 0;
    flex-direction: column;
    display: flex;
    gap: 16px;
    font-family: "Lato", sans-serif;
}

.indicadores {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    display: grid;
    gap: 12px;
}

.icono-seccion {
    color: var(--fc-primary) !important;
    border-radius: 10px !important;
    background-image: none !important;
    background: #FFFFFF !important;
    flex-shrink: 0;
    place-items: center;
    display: grid;
    width: 34px;
    height: 34px;
}

.tarjeta-encabezado {
    padding: 17px;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

.campo input,
.campo select,
.filtros select {
    min-height: 39px;
    border-radius: 14px !important;
}

.boton-principal,
.boton-secundario,
.boton-agregar,
.boton-comprobante {
    border-radius: 5px;
}

.boton-agregar {
    font-weight: 600;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--fc-accent);
    background: var(--fc-light);
    border-radius: 9px;
    border: 1px dashed var(--fc-accent);
    width: 100%;
    gap: 8px;
    justify-content: center;
    align-items: center;
    display: flex;
    padding: 10px;
}

.datos-receta h3 {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
}

.receta-informacion {
    padding: 12px;
    margin-bottom: 12px;
    background: white;
    border: 1px solid var(--fc-border);
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
}

.saldo-receta {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #edf0f5;
}

.informacion-medicamento {
    margin-top: 12px;
    padding: 12px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
}

.informacion-medicamento p {
    margin-top: 4px;
    color: #64748b;
}

.datos-stock {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}

.datos-stock span {
    padding: 5px 8px;
    background: var(--fc-light);
    border-radius: 4px;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.datos-stock .stock-positivo {
    background: #ecfdf5;
    color: #166534;
}

.datos-stock .stock-negativo,
.datos-stock .etiqueta-controlado {
    background: #fef2f2;
    color: #b91c1c;
}

.dato-historial {
    display: block;
    margin-top: 4px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748b;
}

.tabla {
    font-size: calc(12px * var(--fc-font-scale, 1));
    text-align: left;
    border-collapse: collapse;
    width: 100%;
    min-width: 1150px;
}

.tabla th,
.tabla td {
    padding: 12px;
}

.contador,
.usuario-icono,
.icono-vacio {
    border-radius: 5px;
}

.enlace {
    font-weight: 600;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: var(--fc-accent);
    gap: 5px;
    align-items: center;
    display: inline-flex;
    padding: 7px 10px;
    border: 1px solid var(--fc-border);
    border-radius: 4px;
    background: white;
}

.boton-nueva-venta svg {
    width: 22px;
    height: 22px;
    stroke-width: 2;
}

.boton-nueva-venta:hover:not(:disabled) {
    background: var(--fc-hover);
}

.fc-selector-vacio {
    color: #9CA3AF !important;
}

.fc-selector-vacio option {
    color: #111827;
}

.fc-ayuda-beneficio {
    font-size: 12px;
    color: #6B7280;
    margin: 6px 0 0;
    line-height: 1.5;
}

.fc-beneficio-confirmado {
    display: flex;
    align-items: center;
    gap: 12px;
    background: #DCFCE7;
    border: 1px solid #BBF7D0;
    border-radius: 9px;
    padding: 12px 14px;
    margin-top: 10px;
    color: #166534;
}

.fc-beneficio-confirmado svg {
    width: 24px;
    height: 24px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-beneficio-confirmado div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.fc-beneficio-confirmado strong {
    color: #166534;
    font-size: 13px;
}

.fc-beneficio-confirmado span {
    font-size: 12px;
    color: #166534;
}

.fc-acreditacion-venta {
    display: flex;
    flex-direction: column;
    gap: 9px;
    margin-top: 12px;
    padding: 16px;
    background: var(--fc-background, #F4F8FD);
    border: 1px solid var(--fc-border, #DCEBFA);
    border-radius: 10px;
    color: #374151;
    font-size: 13px;
}

.fc-acreditacion-titulo {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--fc-primary, #294E82);
    margin-bottom: 5px;
}

.fc-acreditacion-titulo svg {
    width: 24px;
    height: 24px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-acreditacion-venta p {
    color: #4B5563;
    line-height: 1.5;
    margin: 0;
}

.fc-confirmar-acreditacion {
    display: flex !important;
    align-items: flex-start;
    gap: 10px;
    padding-top: 12px;
    border-top: 1px solid var(--fc-border, #DCEBFA);
    font-size: 13px;
    font-weight: 400 !important;
    line-height: 1.5;
    cursor: pointer;
}

.fc-confirmar-acreditacion input[type="checkbox"] {
    width: 18px !important;
    height: 18px !important;
    min-height: 18px !important;
    flex-shrink: 0;
    margin: 2px 0 0;
    accent-color: var(--fc-primary, #294E82);
}

.punto-venta {
        display: grid;
        grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
        align-items: start;
        gap: 18px;
        scroll-margin-top: 95px;
    }

.tarjeta {
        min-width: 0;
        overflow: hidden;
        border: 1px solid var(--fc-border);
        border-radius: 17px;
        background: #ffffff;
        box-shadow: none;
    }

.contenido-productos {
        display: flex;
        flex-direction: column;
        gap: 16px;
        padding: 20px;
        background: #ffffff !important;
        border-radius: 0 !important;
        border-bottom: 0 !important;
    }

.resumen-encabezado h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 800;
        color: #111827 !important;
        text-transform: none;
    }

.resumen-encabezado p {
        margin: 4px 0 0;
        color: #4B5563 !important;
        font-size: 12px;
    }

.icono-resumen {
        display: grid;
        place-items: center;
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        background: #ffffff !important;
        color: var(--fc-primary);
        border: 0;
        border-radius: 10px;
    }

.datos-receta {
        margin: 0;
        padding: 16px;
        background: #ffffff;
        border: 1px solid var(--fc-border);
        border-radius: 12px;
    }

.campos-receta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin: 14px 0;
    }

.campo-beneficio-venta {
        grid-column: 1 / -1;
        order: 10;
    }

.campo label {
        display: block;
        margin-bottom: 6px;
        color: #374151;
        font-size: 12px;
        font-weight: 700;
    }

.tipos-comprobante {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

.opcion-comprobante {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        padding: 12px;
        border: 1px solid var(--fc-border);
        border-radius: 12px;
        background: #ffffff;
        color: #4B5563;
        text-align: left;
    }

.producto {
        margin: 0;
        padding: 14px;
        border: 1px solid var(--fc-border);
        border-radius: 12px;
        background: #ffffff;
    }

.producto-encabezado {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
    }

.campos-producto {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        align-items: start;
        gap: 12px;
    }

.campo-medicamento {
        grid-column: 1 / -1;
    }

.separador {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 4px 0 0;
    }

.precio-unitario {
        display: flex;
        align-items: center;
        min-height: 46px;
        padding: 10px 12px;
        border: 1px solid var(--fc-border);
        border-radius: 14px;
        background: var(--fc-light);
        color: var(--fc-primary);
        font-size: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

.resumen-detalles {
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding: 16px 0;
        border-top: 1px solid #E5E7EB;
    }

.desglose-tributario {
        display: flex;
        flex-direction: column;
        gap: 13px;
        padding: 16px 0;
        margin-bottom: 12px;
        border-top: 1px solid #E5E7EB;
    }

.desglose-tributario > div {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 13px;
        color: #4B5563;
    }

.desglose-tributario strong {
        color: #111827;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

.total-venta {
        padding: 22px 20px;
        border: 1px solid var(--fc-border);
        border-radius: 14px;
        background: var(--fc-light);
    }

.total-venta > span {
        display: block;
        color: #111827;
        font-size: 14px;
        font-weight: 700;
    }

.total-venta strong {
        display: block;
        margin: 8px 0;
        color: var(--fc-primary);
        font-size: clamp(32px, 3vw, 44px);
        font-weight: 900;
        letter-spacing: -1px;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

.total-venta small {
        color: #4B5563;
        font-size: 11px;
    }

.boton-confirmar {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        width: 100%;
        min-height: 48px;
        margin-top: 16px;
        padding: 13px;
        border-radius: 12px;
        background: var(--fc-primary);
        color: #ffffff !important;
        font-size: 13px;
        font-weight: 700;
    }

.panel-fefo {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 16px;
        border: 1px solid var(--fc-border);
        border-radius: 14px;
        background: #ffffff;
    }

.panel-fefo .icono-seccion {
        width: 40px;
        height: 40px;
        background: var(--fc-light) !important;
        color: var(--fc-primary) !important;
        border-radius: 10px;
    }

.fc-descuento-aplicado {
        color: #166534 !important;
        font-weight: 700;
    }

.boton-nueva-venta {
        min-height: 46px;
        padding: 12px 20px;
        font-size: 13px;
        font-weight: 700;
        border-radius: 12px;
        background: var(--fc-primary);
        color: #ffffff !important;
        text-transform: none;
    }

@media (max-width: 1050px) {
    .punto-venta {
        grid-template-columns: minmax(0, 1fr);
    }

    .panel-resumen {
        position: static;
    }
}

@media (max-width: 650px) {
    .contenido-productos,
    .resumen-contenido {
        padding: 14px;
    }

    .campos-receta {
        grid-template-columns: minmax(0, 1fr);
    }

    .tipos-comprobante {
        grid-template-columns: minmax(0, 1fr);
    }

    .indicadores {
        grid-template-columns: minmax(0, 1fr);
    }

    .total-venta strong {
        font-size: 34px;
    }
}

.panel-resumen {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 16px;
        min-width: 0;
        position: sticky;
        top: 90px;
    }

.tarjeta.resumen {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        width: 100%;
        min-width: 0;
        overflow: hidden;
        background: white !important;
        border: 1px solid var(--fc-border);
        border-radius: 17px;
    }

.resumen-encabezado {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: flex-start !important;
        flex-wrap: nowrap !important;
        width: 100% !important;
        height: auto !important;
        min-height: 80px !important;
        gap: 12px;
        padding: 18px 20px;
        background: var(--fc-light) !important;
        border-radius: 17px 17px 0 0 !important;
        border-bottom: 1px solid var(--fc-border);
    }

.resumen-encabezado > div:last-child {
        display: flex !important;
        flex-direction: column !important;
        justify-content: center !important;
        align-items: flex-start !important;
        flex: 1;
        min-width: 0;
        margin: 0 !important;
    }

.resumen-contenido {
        display: block !important;
        width: 100% !important;
        min-width: 0;
        padding: 20px;
        background: white !important;
        border-radius: 0 !important;
        border: none !important;
    }

@media (max-width: 1050px) {
    .panel-resumen {
        position: static !important;
    }
}

</style>


<style scoped>
/* FC-MEDIOS-PAGO */

.venta-medios-pago {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    width: 100%;
}

.venta-medio-pago {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 100px;
    padding: 12px 8px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 13px;
    color: #374151;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background .18s, border-color .18s;
}

.venta-medio-pago:hover {
    background: #F4F8FD;
    border-color: #A9C9ED;
}

.venta-medio-pago.seleccionado {
    background: #DCEBFA;
    border-color: #507DB5;
    color: #294E82;
}

.venta-medio-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: #F4F8FD;
    border-radius: 11px;
    color: #294E82;
}

.seleccionado .venta-medio-icono {
    background: #FFFFFF;
}

.venta-medio-icono svg,
.venta-medio-check svg {
    width: 23px;
    height: 23px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.venta-medio-check {
    position: absolute;
    top: 8px;
    right: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 16px;
    height: 16px;
    border: 1px solid #CBD5E1;
    border-radius: 50%;
    background: #FFFFFF;
}

.seleccionado .venta-medio-check {
    background: #294E82;
    border-color: #294E82;
    color: #FFFFFF;
}

.venta-medio-check svg {
    width: 11px;
    height: 11px;
    stroke-width: 2.5;
}

.venta-medio-pago:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.venta-medio-pago:focus-visible {
    outline: 2px solid #507DB5;
    outline-offset: 2px;
}
</style>


<style scoped>
/* FC-BUSQUEDA-PACIENTE-RUT */

.venta-buscador-paciente {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
}

.venta-busqueda-rut {
    display: flex;
    align-items: stretch;
    gap: 8px;
}

.venta-busqueda-rut input {
    flex: 1;
    min-width: 0;
    width: 100%;
}

.venta-boton-buscar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 10px 14px;
    border: 0;
    border-radius: 12px;
    background: #294E82;
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.venta-boton-buscar:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.venta-paciente-identificado {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border: 1px solid #A9C9ED;
    border-radius: 13px;
    background: #F4F8FD;
}

.venta-paciente-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 11px;
    background: #DCEBFA;
    color: #294E82;
}

.venta-paciente-datos {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
    overflow-wrap: anywhere;
}

.venta-paciente-datos strong {
    font-size: 14px;
    color: #111827;
}

.venta-paciente-datos small,
.venta-paciente-ayuda {
    font-size: 12px;
    color: #4B5563;
}

.venta-paciente-datos .venta-paciente-confirmado {
    color: #15803D;
    font-weight: 700;
}

.venta-quitar-paciente {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    flex-shrink: 0;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: #FFFFFF;
    color: #374151;
    cursor: pointer;
}

.venta-boton-buscar svg,
.venta-paciente-icono svg,
.venta-quitar-paciente svg {
    width: 19px;
    height: 19px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

@media (max-width: 480px) {
    .venta-busqueda-rut {
        flex-direction: column;
    }
}
</style>


<style scoped>
/* FC-PUNTO-VENTA-COMPACTO */

.pv-buscador {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
}

.pv-busqueda {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 0 12px;
    border: 1px solid #CBD5E1;
    border-radius: 12px;
    background: #FFFFFF;
}

.pv-busqueda:focus-within {
    border-color: #507DB5;
    box-shadow: 0 0 0 3px #DCEBFA;
}

.pv-busqueda input {
    width: 100%;
    min-width: 0;
    padding: 12px 0;
    border: 0 !important;
    box-shadow: none !important;
    background: transparent;
    outline: none;
}

.pv-busqueda svg,
.pv-producto-icono svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
    color: #294E82;
}

.pv-resultados {
    display: flex;
    flex-direction: column;
    gap: 5px;
    max-height: 340px;
    overflow-y: auto;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 6px;
    background: #FFFFFF;
}

.pv-resultado,
.pv-seleccionado {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-width: 0;
    padding: 11px;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    background: #FFFFFF;
    text-align: left;
}

.pv-resultado {
    cursor: pointer;
}

.pv-resultado:hover {
    background: #F4F8FD;
    border-color: #A9C9ED;
}

.pv-seleccionado {
    background: #F4F8FD;
    border-color: #A9C9ED;
}

.pv-producto-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    border-radius: 10px;
    background: #DCEBFA;
}

.pv-producto-datos {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
    overflow-wrap: anywhere;
}

.pv-producto-datos strong {
    font-size: 13px;
    color: #111827;
}

.pv-producto-datos small,
.pv-ayuda,
.pv-sin-resultados {
    font-size: 11px;
    color: #4B5563;
}

.pv-stock {
    font-size: 11px;
    font-weight: 700;
    color: #15803D;
}

.pv-receta {
    font-size: 11px;
    font-weight: 700;
    color: #B45309;
}

.pv-producto-precio {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 6px;
    color: #294E82;
    font-size: 13px;
    white-space: nowrap;
}

.pv-producto-precio span {
    font-size: 11px;
    font-weight: 700;
}

.pv-cambiar {
    padding: 7px 9px;
    border: 1px solid #A9C9ED;
    border-radius: 8px;
    background: #FFFFFF;
    color: #294E82;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.pv-cantidad {
    display: flex;
    align-items: center;
    gap: 4px;
    min-width: 0;
}

.pv-cantidad input {
    flex: 1;
    width: 100%;
    min-width: 35px;
    text-align: center;
    padding: 10px 3px !important;
    appearance: textfield;
}

.pv-cantidad input::-webkit-inner-spin-button,
.pv-cantidad input::-webkit-outer-spin-button {
    appearance: none;
    margin: 0;
}

.pv-cantidad button {
    width: 30px;
    height: 36px;
    flex-shrink: 0;
    border: 1px solid #A9C9ED;
    border-radius: 8px;
    background: #DCEBFA;
    color: #294E82;
    font-size: 19px;
    font-weight: 700;
    cursor: pointer;
}

.pv-cantidad button:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.pv-pago-efectivo {
    display: flex;
    flex-direction: column;
    gap: 11px;
    padding: 15px;
    margin: 15px 0;
    border: 1px solid #E2E8F0;
    border-radius: 13px;
    background: #FFFFFF;
}

.pv-pago-efectivo h3 {
    font-size: 15px;
    font-weight: 800;
    margin: 0;
}

.pv-pago-efectivo label {
    font-size: 12px;
    font-weight: 700;
}

.pv-monto-recibido {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 12px;
    border: 1px solid #CBD5E1;
    border-radius: 10px;
}

.pv-monto-recibido input {
    width: 100%;
    min-width: 0;
    border: 0 !important;
    box-shadow: none !important;
    padding: 12px 0;
    background: transparent;
}

.pv-montos-rapidos {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6px;
}

.pv-montos-rapidos button,
.pv-monto-exacto {
    padding: 9px;
    border: 1px solid #A9C9ED;
    border-radius: 8px;
    background: #F4F8FD;
    color: #294E82;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.pv-monto-exacto {
    background: #DCEBFA;
}

.pv-vuelto {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 13px;
    border-radius: 10px;
}

.pv-vuelto span {
    font-size: 12px;
    font-weight: 700;
}

.pv-vuelto strong {
    font-size: 25px;
    font-weight: 800;
}

.pv-vuelto.suficiente {
    background: #DCFCE7;
    color: #166534;
}

.pv-vuelto.insuficiente {
    background: #FEE2E2;
    color: #B91C1C;
}
</style>

<style scoped>
/* Homologación local de secciones de registro. */
form :is(.separador) {
    background: var(--fc-light) !important;
    border-radius: 18px !important;
    padding: 14px 18px !important;
    min-width: 0;
    box-sizing: border-box;
    flex-wrap: wrap;
}
form :is(.separador) h3 {
    color: #111827 !important;
    font-size: 16px !important;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
form :is(.separador) p { color: #4B5563 !important; overflow-wrap: anywhere; }
form :is(p,small,span).error, form .receta-error-campo, form .fc-error-message {
    color: var(--fc-danger) !important;
    font-size: 12px;
    overflow-wrap: anywhere;
}
form fieldset { min-width: 0; }
@media (max-width: 650px) {
    form :is(.separador) { padding: 12px 14px !important; gap: 8px; }
}
</style>
