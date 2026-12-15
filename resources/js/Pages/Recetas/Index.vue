<script setup>
import axiosRecetas from 'axios'
import {
    ref as refBusquedaReceta,
    watch as watchBusquedaReceta
} from 'vue'

import { reactive as reactivoBusquedaReceta } from 'vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import AlertaModulo from '@/Components/AlertaModulo.vue'
import FiltrosModulo from '@/Components/FiltrosModulo.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import EstadoModulo from '@/Components/EstadoModulo.vue'
import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

import { computed, ref, nextTick } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

const props = defineProps({
    esPrivada: { type: Boolean, default: false },
    recetas: {
        type: Array,
        default: () => [],
    },
    pacientes: {
        type: Array,
        default: () => [],
    },
    medicamentos: {
        type: Array,
        default: () => [],
    },
})

const page = usePage()

const busqueda = ref('')
const filtroVigencia = ref('todos')
const mostrarFormulario = ref(false)
const formularioRef = ref(null)

function obtenerFechaHoy() {
    const partes = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'America/Santiago',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(new Date())

    const valor = tipo =>
        partes.find(parte => parte.type === tipo)?.value

    return `${valor('year')}-${valor('month')}-${valor('day')}`
}

const hoy = obtenerFechaHoy()

function nuevoDetalle() {
    return {
        medicamento_id: '',
        cantidad_prescrita: 1,
        indicaciones: '',
    }
}

const form = useForm({
    paciente_id: '',
    cliente_id: null,
    titular_rut: '',
    titular_nombres: '',
    titular_apellidos: '',
    fecha_emision: hoy,
    fecha_vencimiento: '',
    profesional_prescriptor: '',
    rut_prescriptor: '',
    tipo_receta: 'simple',
    formato_receta: 'fisica',
    observaciones: '',
    detalles: [nuevoDetalle()],
})

// ==========================================
// MENSAJES
// ==========================================

const mensajeExito = computed(() =>
    page.props.flash?.success || ''
)

// ==========================================
// INFORMACIÓN DEL PACIENTE
// ==========================================


// FC-BUSQUEDA-PACIENTE-RECETAS

const rutBusquedaPaciente = refBusquedaReceta('')
const pacienteEncontrado = refBusquedaReceta(null)
const buscandoPaciente = refBusquedaReceta(false)
const errorBusquedaPaciente = refBusquedaReceta('')

let solicitudPaciente = 0

const pacienteSeleccionado = computed(() => {
    const paciente = pacienteEncontrado.value

    return paciente &&
        String(paciente.id) === String(form.paciente_id)
        ? paciente
        : null
})

function limpiarBusquedaPaciente() {
    solicitudPaciente++

    pacienteEncontrado.value = null
    rutBusquedaPaciente.value = ''
    errorBusquedaPaciente.value = ''
    buscandoPaciente.value = false
    form.paciente_id = ''
    form.clearErrors('paciente_id')
}

async function buscarPacienteReceta() {
    if (buscandoPaciente.value || form.processing) return

    errorBusquedaPaciente.value = ''
    pacienteEncontrado.value = null
    form.paciente_id = ''
    form.clearErrors('paciente_id')

    if (!rutValido(rutBusquedaPaciente.value)) {
        errorBusquedaPaciente.value = 'Ingresa un RUT válido.'
        return
    }

    const solicitud = ++solicitudPaciente

    buscandoPaciente.value = true

    try {
        const respuesta = await axiosRecetas.post(
            '/recetas/buscar-paciente',
            {
                rut: rutBusquedaPaciente.value
            },
            {
                headers: {
                    Accept: 'application/json'
                }
            }
        )

        if (solicitud !== solicitudPaciente) return

        const paciente = respuesta.data.paciente

        pacienteEncontrado.value = paciente
        form.paciente_id = paciente.id
        rutBusquedaPaciente.value = formatearRut(paciente.rut)

    } catch (error) {
        if (solicitud !== solicitudPaciente) return

        errorBusquedaPaciente.value =
            error.response?.data?.errors?.rut?.[0] ||
            error.response?.data?.message ||
            'No fue posible realizar la búsqueda.'

    } finally {
        if (solicitud === solicitudPaciente) {
            buscandoPaciente.value = false
        }
    }
}

watchBusquedaReceta(mostrarFormulario, visible => {
    if (!visible) limpiarBusquedaPaciente()
})


const estadoAlergias = computed(() =>
    pacienteSeleccionado.value?.estado_alergias
    || 'desconocido'
)

function personaReceta(receta) {
    return props.esPrivada ? {
        nombres: receta.titular_nombres,
        apellidos: receta.titular_apellidos,
        rut: receta.titular_rut
    } : receta.paciente
}

function nombrePaciente(paciente) {
    if (!paciente) return 'Paciente no disponible'

    return `${paciente.nombres} ${paciente.apellidos}`
}

function inicialesPaciente(paciente) {
    if (!paciente) return '?'

    return (
        (paciente.nombres?.charAt(0) || '') +
        (paciente.apellidos?.charAt(0) || '')
    ).toUpperCase()
}

function normalizarRut(valor) {
    return String(valor || '')
        .replace(/[.\-\s]/g, '')
        .toUpperCase()
}

function formatearRut(valor) {
    if (!valor) return 'No registrado'

    const rut = normalizarRut(valor)

    if (rut.length < 2) return valor

    return rut.slice(0, -1)
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.')
        + '-' + rut.slice(-1)
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

// ==========================================
// INDICADORES
// ==========================================

const recetasVigentes = computed(() =>
    props.recetas.filter(
        receta => receta.vigencia_actual === 'vigente'
    ).length
)

const recetasVencidas = computed(() =>
    props.recetas.filter(
        receta => receta.vigencia_actual === 'vencida'
    ).length
)

const recetasUtilizadas = computed(() =>
    props.recetas.filter(
        receta => receta.vigencia_actual === 'utilizada'
    ).length
)

const indicadores = computed(() => [
    {
        titulo: 'Recetas registradas',
        valor: props.recetas.length,
        descripcion: 'Total de prescripciones',
        filtro: 'todos',
        color: 'principal',
        icono: 'documento',
    },
    {
        titulo: 'Recetas vigentes',
        valor: recetasVigentes.value,
        descripcion: 'Dentro de su vigencia',
        filtro: 'vigente',
        color: 'verde',
        icono: 'check',
    },
    {
        titulo: 'Recetas vencidas',
        valor: recetasVencidas.value,
        descripcion: 'Fuera de su vigencia',
        filtro: 'vencida',
        color: 'rojo',
        icono: 'reloj',
    },
    {
        titulo: 'Recetas utilizadas',
        valor: recetasUtilizadas.value,
        descripcion: 'Prescripciones completadas',
        filtro: 'utilizada',
        color: 'azul',
        icono: 'archivo',
    },
])

const iconos = {
    documento: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8',
    check: 'M22 11.08V12a10 10 0 1 1-5.93-9.14 M22 4 12 14.01 9 11.01',
    reloj: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20 M12 6v6l4 2',
    archivo: 'M4 7h16v14H4z M3 3h18v4H3z M10 11h4',
    buscar: 'M21 21l-4.35-4.35 M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
    mas: 'M12 5v14 M5 12h14',
    cerrar: 'M18 6 6 18 M6 6l12 12',
    alerta: 'M10.3 3.9 2 18a2 2 0 0 0 1.7 3h16.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0 M12 9v4 M12 17h.01',
    ojo: 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
    descargar: 'M12 3v12 M7 10l5 5 5-5 M4 17v4h16v-4',
    usuario: 'M20 21v-2a7 7 0 0 0-7-7h-2a7 7 0 0 0-7 7v2 M16 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
    flecha: 'M5 12h14 M12 5l7 7-7 7',
    escudo: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11 M9 12l2 2 4-4',
}

function seleccionarFiltro(filtro) {
    filtroVigencia.value = filtro
    busqueda.value = ''
}

function limpiarFiltros() {
    filtroVigencia.value = 'todos'
    busqueda.value = ''
}

// ==========================================
// BÚSQUEDA Y FILTROS
// ==========================================

const recetasFiltradas = computed(() => {
    const termino = normalizarTexto(busqueda.value)
    const rutBusqueda = normalizarRut(busqueda.value)

    return props.recetas.filter(receta => {
        const paciente = personaReceta(receta)

        const contenido = normalizarTexto([
            receta.codigo_receta,
            paciente?.codigo_paciente,
            paciente?.nombres,
            paciente?.apellidos,
            paciente?.rut,
            receta.profesional_prescriptor,
            ...(receta.detalles || []).map(
                detalle => detalle.medicamento?.nombre
            ),
        ].join(' '))

        const coincideBusqueda =
            !termino ||
            contenido.includes(termino) ||
            (
                rutBusqueda.length > 0 &&
                normalizarRut(paciente?.rut)
                    .includes(rutBusqueda)
            )

        const coincideVigencia =
            filtroVigencia.value === 'todos' ||
            receta.vigencia_actual === filtroVigencia.value

        return coincideBusqueda && coincideVigencia
    })
})

// ==========================================
// FORMULARIO
// ==========================================

async function alternarFormulario() {
    if (form.processing) return

    if (mostrarFormulario.value) {
        cancelarFormulario()
        return
    }

    form.clearErrors()
    mostrarFormulario.value = true

    await nextTick()

    formularioRef.value?.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
    })
}

function reiniciarFormulario() {
    form.reset()
    form.clearErrors()
    form.fecha_emision = obtenerFechaHoy()
    form.detalles = [nuevoDetalle()]
}

function cancelarFormulario() {
    if (form.processing) return

    if (
        form.isDirty &&
        !window.confirm(
            '¿Deseas cancelar el registro? Los datos ingresados se perderán.'
        )
    ) {
        return
    }

    reiniciarFormulario()
    mostrarFormulario.value = false
}

function agregarMedicamento() {
    if (form.processing) return

    if (form.detalles.length >= props.medicamentos.length) {
        return
    }

    form.detalles.push(nuevoDetalle())
}

function quitarMedicamento(indice) {
    if (form.processing || form.detalles.length <= 1) {
        return
    }

    form.detalles.splice(indice, 1)

    Object.keys(form.errors)
        .filter(campo => campo.startsWith('detalles.'))
        .forEach(campo => form.clearErrors(campo))
}

function medicamentoSeleccionadoEnOtraFila(id, indice) {
    return form.detalles.some(
        (detalle, posicion) =>
            posicion !== indice &&
            String(detalle.medicamento_id) === String(id)
    )
}
function rutValido(valor) {
    const rut = normalizarRut(valor)

    if (!/^[0-9]{1,8}[0-9K]$/.test(rut)) {
        return false
    }

    const cuerpo = rut.slice(0, -1)
    const dv = rut.slice(-1)

    if (Number(cuerpo) === 0) return false

    let suma = 0
    let multiplicador = 2

    for (let i = cuerpo.length - 1; i >= 0; i--) {
        suma += Number(cuerpo[i]) * multiplicador
        multiplicador = multiplicador === 7
            ? 2
            : multiplicador + 1
    }

    const resultado = 11 - (suma % 11)

    const esperado = resultado === 11
        ? '0'
        : resultado === 10
            ? 'K'
            : String(resultado)

    return dv === esperado
}

function textoTipoReceta(tipo) {
    return {
        simple: 'Receta simple',
        retenida: 'Receta retenida',
        cheque: 'Receta cheque',
    }[tipo] || 'Sin clasificación registrada'
}

function textoFormatoReceta(formato) {
    return {
        fisica: 'Física',
        digital: 'Digital',
    }[formato] || 'Sin formato registrado'
}

function obtenerMedicamento(id) {
    return props.medicamentos.find(
        medicamento =>
            String(medicamento.id) === String(id)
    ) || null
}

function textoPresentacion(medicamento) {
    if (!medicamento) return ''

    const contenido =
        medicamento.cantidad_contenido &&
        medicamento.unidad_contenido
            ? Number(medicamento.cantidad_contenido)
                + ' ' + medicamento.unidad_contenido
            : ''

    return [
        medicamento.concentracion,
        medicamento.forma_farmaceutica,
        medicamento.presentacion,
        contenido,
    ].filter(Boolean).join(' · ')
}

function porcentajeUtilizado(detalle) {
    const prescrita = Number(detalle.cantidad_prescrita || 0)
    const utilizada = Number(detalle.cantidad_utilizada || 0)

    return prescrita > 0
        ? Math.min(100, Math.round(utilizada * 100 / prescrita))
        : 0
}

function medicamentoCompatible(id) {
    const medicamento = obtenerMedicamento(id)

    if (!medicamento) return false

    if (
        !medicamento.requiere_receta &&
        !medicamento.es_controlado
    ) {
        return true
    }

    return medicamento.tipo_receta === form.tipo_receta
}

const medicamentosIncompatibles = computed(() =>
    form.detalles.filter(detalle =>
        detalle.medicamento_id &&
        !medicamentoCompatible(detalle.medicamento_id)
    )
)

const contieneControlados = computed(() =>
    form.detalles.some(detalle =>
        obtenerMedicamento(detalle.medicamento_id)?.es_controlado
    )
)

const titularValido = computed(() =>
    rutValido(form.titular_rut) &&
    !!form.titular_nombres.trim() &&
    !!form.titular_apellidos.trim()
)

async function buscarTitular() {
    if (!rutValido(form.titular_rut)) return

    buscandoPaciente.value = true
    try {
        const respuesta = await axiosRecetas.post(
            '/recetas/buscar-paciente',
            { rut: form.titular_rut }
        )

        const cliente = respuesta.data.cliente

        if (cliente) {
            form.titular_nombres = cliente.nombres
            form.titular_apellidos = cliente.apellidos
        }
    } catch (error) {
        errorBusquedaPaciente.value =
            'No se pudo consultar el cliente. Puedes ingresar sus datos manualmente.'
    } finally {
        buscandoPaciente.value = false
    }
}

const puedeRegistrar = computed(() => {
    if (buscandoPaciente.value || (props.esPrivada ? !titularValido.value : !pacienteSeleccionado.value)) {
        return false
    }

    if (form.processing) return false

    if (
        (!props.esPrivada && !form.paciente_id) ||
        !form.fecha_emision ||
        !form.fecha_vencimiento ||
        !form.profesional_prescriptor.trim() ||
        !form.tipo_receta ||
        !form.formato_receta ||
        !rutValido(form.rut_prescriptor)
    ) {
        return false
    }

    if (
        form.fecha_emision > hoy ||
        form.fecha_vencimiento < hoy ||
        form.fecha_vencimiento < form.fecha_emision
    ) {
        return false
    }

    if (!form.detalles.length) return false

    if (medicamentosIncompatibles.value.length > 0) {
        return false
    }

    const ids = form.detalles.map(
        detalle => String(detalle.medicamento_id)
    )

    if (new Set(ids).size !== ids.length) {
        return false
    }

    return form.detalles.every(detalle =>
        detalle.medicamento_id &&
        Number.isInteger(Number(detalle.cantidad_prescrita)) &&
        Number(detalle.cantidad_prescrita) >= 1
    )
})

function registrarReceta() {
    if (!puedeRegistrar.value) return

    form.post('/recetas', {
        preserveScroll: true,

        onSuccess: () => {
            reiniciarFormulario()
            mostrarFormulario.value = false
            limpiarFiltros()
        },
    })
}

// ==========================================
// FORMATOS Y ESTADOS
// ==========================================

function formatearFecha(valor) {
    if (!valor) return '—'

    const partes = String(valor)
        .slice(0, 10)
        .split('-')

    if (partes.length !== 3) return String(valor)

    return `${partes[2]}/${partes[1]}/${partes[0]}`
}

function etiquetaVigencia(vigencia) {
    const etiquetas = {
        vigente: 'Vigente',
        vencida: 'Vencida',
        utilizada: 'Utilizada',
        anulada: 'Anulada',
        no_vigente: 'No vigente',
    }

    return etiquetas[vigencia] || vigencia || 'Sin estado'
}

function claseVigencia(vigencia) {
    const clases = {
        vigente: 'estado-verde',
        vencida: 'estado-rojo',
        utilizada: 'estado-azul',
        anulada: 'estado-gris',
        no_vigente: 'estado-amarillo',
    }

    return clases[vigencia] || 'estado-gris'
}

function etiquetaAlergias(paciente) {
    if (paciente?.estado_alergias === 'con_alergias') {
        return 'Con alergias'
    }

    if (paciente?.estado_alergias === 'sin_alergias') {
        return 'Sin alergias conocidas'
    }

    return 'Alergias desconocidas'
}

function claseAlergias(paciente) {
    if (paciente?.estado_alergias === 'con_alergias') {
        return 'estado-rojo'
    }

    if (paciente?.estado_alergias === 'sin_alergias') {
        return 'estado-verde'
    }

    return 'estado-amarillo'
}

// FC-BUSCADOR-RECETAS

const busquedasReceta = reactivoBusquedaReceta(new WeakMap())

function normalizarBusquedaReceta(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function textoBusquedaReceta(detalle) {
    return busquedasReceta.get(detalle) || ''
}

function actualizarBusquedaReceta(detalle, valor) {
    busquedasReceta.set(detalle, valor)
}

function medicamentoActualReceta(detalle) {
    return props.medicamentos.find(
        m => String(m.id) === String(detalle.medicamento_id)
    )
}

function compatibleReceta(medicamento) {
    if (medicamento.es_controlado &&
        (!medicamento.tipo_control ||
         !medicamento.requiere_receta ||
         !['retenida', 'cheque'].includes(medicamento.tipo_receta))) {
        return false
    }

    return !medicamento.requiere_receta ||
        medicamento.tipo_receta === form.tipo_receta
}

function resultadosBusquedaReceta(detalle, indice) {
    const texto = normalizarBusquedaReceta(
        textoBusquedaReceta(detalle)
    )

    if (!texto) return []

    return props.medicamentos.filter(m => {
        if (medicamentoSeleccionadoEnOtraFila(m.id, indice)) {
            return false
        }

        const contenido = normalizarBusquedaReceta([
            m.nombre,
            m.principio_activo,
            m.codigo,
            m.laboratorio,
            m.concentracion,
            m.forma_farmaceutica,
            m.presentacion
        ].join(' '))

        return texto.split(/\s+/).every(
            palabra => contenido.includes(palabra)
        )
    }).slice(0, 8)
}

function seleccionarMedicamentoReceta(detalle, medicamento) {
    if (!compatibleReceta(medicamento)) return

    detalle.medicamento_id = medicamento.id
    busquedasReceta.delete(detalle)
}

function cambiarMedicamentoReceta(detalle) {
    detalle.medicamento_id = ''
    busquedasReceta.delete(detalle)
}

function ajustarCantidadReceta(detalle, cambio) {
    detalle.cantidad_prescrita = Math.max(
        1,
        Math.min(
            2147483647,
            Math.trunc(Number(detalle.cantidad_prescrita) || 1) + cambio
        )
    )
}


function formatoRutEnEscritura(valor) {
    const limpio = String(valor ?? '')
        .replace(/[^0-9kK]/g, '')
        .toUpperCase()
        .slice(0, 9)

    return limpio.length < 2
        ? limpio
        : formatearRut(limpio)
}

function actualizarRutPaciente(event) {
    rutBusquedaPaciente.value =
        formatoRutEnEscritura(event.target.value)

    event.target.value = rutBusquedaPaciente.value
    errorBusquedaPaciente.value = ''
}

function actualizarRutPrescriptor(event) {
    form.rut_prescriptor =
        formatoRutEnEscritura(event.target.value)

    event.target.value = form.rut_prescriptor
    form.clearErrors('rut_prescriptor')
}


const requisitosPendientes = computed(() => {
    const errores = []

    if (props.esPrivada) {
        if (!titularValido.value)
            errores.push('Completa los datos del titular.')
    } else if (!pacienteSeleccionado.value || !form.paciente_id) {
        errores.push('Busca y selecciona un paciente.')
    }

    if (!form.fecha_emision)
        errores.push('Ingresa la fecha de emisión.')

    if (!form.fecha_vencimiento)
        errores.push('Ingresa la fecha de vencimiento.')

    if (!form.profesional_prescriptor.trim())
        errores.push('Ingresa el profesional prescriptor.')

    if (!rutValido(form.rut_prescriptor))
        errores.push('Ingresa un RUT válido del profesional.')

    if (!form.tipo_receta)
        errores.push('Selecciona el tipo de receta.')

    if (!form.formato_receta)
        errores.push('Selecciona el formato de receta.')

    if (form.fecha_emision > hoy)
        errores.push('La fecha de emisión no puede ser futura.')

    if (form.fecha_vencimiento &&
        (form.fecha_vencimiento < hoy ||
         form.fecha_vencimiento < form.fecha_emision))
        errores.push('Revisa la fecha de vencimiento.')

    if (!form.detalles.length)
        errores.push('Agrega al menos un medicamento.')

    if (medicamentosIncompatibles.value.length)
        errores.push('Existen medicamentos incompatibles con el tipo de receta.')

    const ids = form.detalles.map(d => String(d.medicamento_id))

    if (new Set(ids).size !== ids.length)
        errores.push('No puedes repetir medicamentos.')

    form.detalles.forEach((d, i) => {
        if (!d.medicamento_id)
            errores.push(`Selecciona el medicamento ${i + 1}.`)

        if (!Number.isInteger(Number(d.cantidad_prescrita)) ||
            Number(d.cantidad_prescrita) < 1)
            errores.push(`Revisa la cantidad del medicamento ${i + 1}.`)
    })

    return errores
})

</script>

<template>
    <Head title="Recetas médicas | FarmaControl" />

    <FarmaLayout :ocultar-encabezado="true" v-slot="{ modulos }"
        titulo="Recetas médicas"
        subtitulo="Registra, consulta y genera prescripciones farmacéuticas simuladas."
    >



        <div class="modulo-recetas">


<EncabezadoModulo
    titulo="Recetas"
    descripcion="Gestiona las prescripciones médicas, sus medicamentos, cantidades autorizadas y períodos de vigencia. Permite consultar el saldo disponible y mantener el seguimiento de las operaciones asociadas a cada receta."
    icono="M6 3h9l4 4v14H6zM14 3v5h5M9 12h7M9 16h7"
    :seccion="esPrivada ? 'Gestión farmacéutica' : 'Gestión asistencial'"
    :modulos="modulos"
    :rutas="esPrivada ? ['/clientes-comerciales', '/recetas', '/ventas', '/convenios'] : ['/pacientes', '/recetas', '/dispensaciones', '/programas-salud']" 
>
    <button
                type="button"
                class="boton-primario fc-btn-primary fc-btn-accion-principal"
                :disabled="form.processing"
                @click="alternarFormulario"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                >
                    <path
                        :d="mostrarFormulario
                            ? iconos.cerrar
                            : iconos.mas"
                    />
                </svg>

                {{ mostrarFormulario
                    ? 'Cerrar formulario'
                    : 'Registrar receta' }}
            </button>
</EncabezadoModulo>
<div class="fc-registro-integrado">
<div v-if="mostrarFormulario" ref="formularioRef">
<FormularioIntegrado titulo="Registrar receta simulada" descripcion="Completa los datos de la prescripción." :icono="iconos.documento" :procesando="form.processing" mostrar-cerrar @cerrar="cancelarFormulario">
<form
                    class="formulario"
                    @submit.prevent="registrarReceta"
                >
                    <fieldset :disabled="form.processing">

                        <!-- DATOS GENERALES -->

                        <div class="subtitulo-formulario">

    <span class="receta-icono-seccion">
        <svg viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true">
            <path d="M9 3h6v4H9z M9 5H5v16h14V5h-4 M8 11h8 M8 15h8"/>
        </svg>
    </span>


                            <div>
                                <h3>Información general</h3>
                                <p>
                                    Identificación del paciente y
                                    datos de la receta.
                                </p>
                            </div>
                        </div>

                        <div class="grilla-formulario">


<template v-if="esPrivada">
    <div class="campo">
        <label>RUT del titular *</label>
        <div class="fc-busqueda-paciente-receta">
            <input
                v-model="form.titular_rut"
                class="fc-input"
                maxlength="12"
                placeholder="Ej.: 12.345.678-5"
                required
                @keydown.enter.prevent="buscarTitular"
            />
            <button
                type="button"
                class="fc-boton-buscar-paciente"
                :disabled="buscandoPaciente || !rutValido(form.titular_rut)"
                @click="buscarTitular"
            >
                {{ buscandoPaciente ? 'Buscando...' : 'Buscar cliente' }}
            </button>
        </div>
        <small>El registro comercial es opcional.</small>
        <p class="error" v-if="form.errors.titular_rut">
            {{ form.errors.titular_rut }}
        </p>
        <p class="error" v-if="errorBusquedaPaciente">
            {{ errorBusquedaPaciente }}
        </p>
    </div>

    <div class="campo">
        <label>Nombres del titular *</label>
        <input v-model="form.titular_nombres"
            class="fc-input" maxlength="150" required />
        <p class="error">{{ form.errors.titular_nombres }}</p>
    </div>

    <div class="campo">
        <label>Apellidos del titular *</label>
        <input v-model="form.titular_apellidos"
            class="fc-input" maxlength="150" required />
        <p class="error">{{ form.errors.titular_apellidos }}</p>
    </div>
</template>

<div v-if="!esPrivada" class="campo">
                                <label for="paciente_id">
                                    RUT del paciente *
                                </label>


<div class="fc-busqueda-paciente-receta">
    <div class="fc-rut-receta">
        <input
            id="paciente_id"
            required
            class="fc-input"
            :value="rutBusquedaPaciente"
    :aria-invalid="!!rutBusquedaPaciente &&
        !rutValido(rutBusquedaPaciente)"

            type="text"
            maxlength="12"
            placeholder="Ej.: 12.345.678-5"
            autocomplete="off"
            :disabled="buscandoPaciente || !!pacienteSeleccionado"
            @keydown.enter.prevent="buscarPacienteReceta"
            @input="actualizarRutPaciente"
        />

        <button
            v-if="!pacienteSeleccionado"
            type="button"
            class="fc-boton-buscar-paciente"
            :disabled="buscandoPaciente || !rutValido(rutBusquedaPaciente)"
            @click="buscarPacienteReceta"
        >
            <svg viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round">
                <circle cx="10.5" cy="10.5" r="6.5"/>
                <path d="m16 16 5 5"/>
            </svg>

            {{ buscandoPaciente ? 'Buscando...' : 'Buscar' }}
        </button>

        <button
            v-else
            type="button"
            class="fc-boton-cambiar-paciente"
            @click="limpiarBusquedaPaciente"
        >
            Cambiar
        </button>
    </div>

    <small v-if="!pacienteSeleccionado && !errorBusquedaPaciente"
           class="fc-ayuda-rut">
        Ingresa el RUT de un paciente registrado.
    </small>


<p
    v-if="rutBusquedaPaciente &&
        !rutValido(rutBusquedaPaciente) &&
        !errorBusquedaPaciente"
    class="receta-error-campo"
    role="status"
>
    El RUT ingresado no es válido.
</p>

<small
    v-if="rutValido(rutBusquedaPaciente) &&
        !errorBusquedaPaciente"
    class="rut-correcto"
>
    RUT válido
</small>

<p v-if="errorBusquedaPaciente"
       class="error"
       role="alert">
        {{ errorBusquedaPaciente }}
    </p>
</div>


                                <p
                                    v-if="form.errors.paciente_id"
                                    class="error"
                                >
                                    {{ form.errors.paciente_id }}
                                </p>
                            </div>

                            <!-- INFORMACIÓN DEL PACIENTE -->

                            <div
                                v-if="!esPrivada && pacienteSeleccionado"
                                class="ancho-completo paciente-panel"
                            >
                                <div class="paciente-encabezado">
                                    <div class="avatar avatar-grande">
                                        {{
                                            inicialesPaciente(
                                                pacienteSeleccionado
                                            )
                                        }}
                                    </div>

                                    <div>
                                        <small>Paciente seleccionado</small>

                                        <h3>
                                            {{
                                                nombrePaciente(
                                                    pacienteSeleccionado
                                                )
                                            }}
                                        </h3>
                                    </div>
                                </div>

                                <div class="datos-paciente">
                                    <div>
                                        <small>RUT</small>

                                        <strong>
                                            {{
                                                formatearRut(
                                                    pacienteSeleccionado.rut
                                                )
                                            }}
                                        </strong>
                                    </div>

                                    <div>
                                        <small>Código del paciente</small>

                                        <strong>
                                            {{
                                                pacienteSeleccionado
                                                    .codigo_paciente
                                            }}
                                        </strong>
                                    </div>

                                    <div>
                                        <small>Fecha de nacimiento</small>

                                        <strong>
                                            {{
                                                formatearFecha(
                                                    pacienteSeleccionado
                                                        .fecha_nacimiento
                                                )
                                            }}
                                        </strong>
                                    </div>
                                </div>

                                <!-- ALERTA DE ALERGIAS -->

                                <div
                                    v-if="estadoAlergias === 'con_alergias'"
                                    class="alerta alergia-roja"
                                    role="alert"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path :d="iconos.alerta" />
                                    </svg>

                                    <div>
                                        <h4>
                                            Paciente con alergias conocidas
                                        </h4>

                                        <p class="texto-alergias">
                                            {{
                                                pacienteSeleccionado.alergias
                                                || 'Descripción no registrada.'
                                            }}
                                        </p>

                                        <small>
                                            Revisa estos antecedentes con
                                            el profesional responsable
                                            antes de continuar.
                                        </small>
                                    </div>
                                </div>

                                <div
                                    v-else-if="
                                        estadoAlergias === 'sin_alergias'
                                    "
                                    class="alerta alergia-verde"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                    >
                                        <path :d="iconos.check" />
                                    </svg>

                                    <div>
                                        <h4>
                                            Sin alergias conocidas registradas
                                        </h4>

                                        <p>
                                            Esto no garantiza la ausencia
                                            de alergias.
                                        </p>
                                    </div>
                                </div>

                                <div
                                    v-else
                                    class="alerta alergia-amarilla"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                    >
                                        <path :d="iconos.alerta" />
                                    </svg>

                                    <div>
                                        <h4>
                                            Estado de alergias desconocido
                                        </h4>

                                        <p>
                                            No existe información suficiente
                                            sobre los antecedentes de alergias.
                                        </p>
                                    </div>
                                </div>

                                <p class="nota-clinica">
                                    FarmaControl muestra los antecedentes
                                    registrados y no realiza evaluaciones
                                    automáticas de compatibilidad clínica.
                                </p>
                            </div>

                            <!-- FECHAS -->

                            <div class="campo">
                                <label for="fecha_emision">
                                    Fecha de emisión *
                                </label>

                                <input class="fc-input"
                                    id="fecha_emision"
                                    v-model="form.fecha_emision"
:aria-invalid="!!(form.fecha_emision && form.fecha_emision > hoy)"
                                    type="date"
                                    :max="hoy"
                                    required
                                />
    <p
        v-if="form.fecha_emision && form.fecha_emision > hoy"
        class="receta-error-campo"
        role="status"
    >
        La fecha de emisión no puede ser futura.
    </p>


                                <p
                                    v-if="form.errors.fecha_emision"
                                    class="error"
                                >
                                    {{ form.errors.fecha_emision }}
                                </p>
                            </div>

                            <div class="campo">
                                <label for="fecha_vencimiento">
                                    Fecha de vencimiento *
                                </label>

                                <input class="fc-input"
                                    id="fecha_vencimiento"
                                    v-model="form.fecha_vencimiento"
:aria-invalid="!!(form.fecha_vencimiento && (form.fecha_vencimiento < hoy || form.fecha_vencimiento < form.fecha_emision))"
                                    type="date"
                                    :min="hoy"
                                    required
                                />
    <p
        v-if="form.fecha_vencimiento && (form.fecha_vencimiento < hoy || form.fecha_vencimiento < form.fecha_emision)"
        class="receta-error-campo"
        role="status"
    >
        La fecha de vencimiento debe ser vigente y posterior o igual a la emisión.
    </p>


                                <p
                                    v-if="form.errors.fecha_vencimiento"
                                    class="error"
                                >
                                    {{ form.errors.fecha_vencimiento }}
                                </p>
                            </div>

                            <!-- PROFESIONAL -->

                            <div class="campo ancho-completo">
                                <label for="profesional_prescriptor">
                                    Profesional prescriptor simulado *
                                </label>

                                <input class="fc-input"
                                    id="profesional_prescriptor"
                                    v-model="form.profesional_prescriptor"
                                    type="text"
                                    maxlength="150"
                                    placeholder="Ej.: Dra. Andrea López (ficticia)"
                                    required
                                />

                                <p
                                    v-if="form.errors.profesional_prescriptor"
                                    class="error"
                                >
                                    {{
                                        form.errors.profesional_prescriptor
                                    }}
                                </p>
                            </div>
<!-- CLASIFICACIÓN DE LA RECETA -->

<div class="campo">
    <label for="tipo_receta">
        Tipo de receta *
    </label>

    <select class="fc-input"
        id="tipo_receta"
        v-model="form.tipo_receta"
        required
    >
        <option value="simple">
            Receta simple
        </option>

        <option value="retenida">
            Receta retenida
        </option>

        <option value="cheque">
            Receta cheque
        </option>
    </select>

    <p v-if="form.errors.tipo_receta" class="error">
        {{ form.errors.tipo_receta }}
    </p>
</div>

<div class="campo">
    <label for="formato_receta">
        Formato de receta *
    </label>

    <select class="fc-input"
        id="formato_receta"
        v-model="form.formato_receta"
        required
    >
        <option value="fisica">
            Receta física
        </option>

        <option value="digital">
            Receta digital
        </option>
    </select>

    <p v-if="form.errors.formato_receta" class="error">
        {{ form.errors.formato_receta }}
    </p>
</div>

<div class="campo ancho-completo">
    <label for="rut_prescriptor">
        RUT del profesional prescriptor simulado *
    </label>

    <input class="fc-input"
        id="rut_prescriptor"
        :value="form.rut_prescriptor"
    @input="actualizarRutPrescriptor"
    :aria-invalid="!!form.rut_prescriptor &&
        !rutValido(form.rut_prescriptor)"

        type="text"
        maxlength="12"
        placeholder="Ej.: 12.345.678-5"
        required
        @blur="
            rutValido(form.rut_prescriptor)
                && (form.rut_prescriptor =
                    formatearRut(form.rut_prescriptor))
        "
    />

    <p
        v-if="form.errors.rut_prescriptor"
        class="error"
    >
        {{ form.errors.rut_prescriptor }}
    </p>

    <p
        v-else-if="
            form.rut_prescriptor &&
            !rutValido(form.rut_prescriptor)
        "
        class="error"
    >
        El RUT ingresado no es válido.
    </p>

    <small
        v-else-if="rutValido(form.rut_prescriptor)"
        class="rut-correcto"
    >
        RUT válido
    </small>
</div>

<div
    v-if="form.tipo_receta !== 'simple'"
    class="ancho-completo alerta alergia-amarilla"
>
    <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
    >
        <path :d="iconos.escudo" />
    </svg>

    <div>
        <h4>Prescripción con control especial</h4>

        <p>
            Esta receta requiere controles adicionales
            durante la entrega de medicamentos.
            Su registro no implica que haya sido retenida.
        </p>
    </div>
</div>
                            <!-- OBSERVACIONES -->

                            <div class="campo ancho-completo">
                                <label for="observaciones">
                                    Observaciones
                                    <span class="opcional">
                                        (opcional)
                                    </span>
                                </label>

                                <textarea class="fc-input"
                                    id="observaciones"
                                    v-model="form.observaciones"
                                    rows="3"
                                    maxlength="255"
                                    placeholder="Agrega observaciones académicas..."
                                ></textarea>

                                <div class="contador">
                                    {{ form.observaciones.length }}/255
                                </div>

                                <p
                                    v-if="form.errors.observaciones"
                                    class="error"
                                >
                                    {{ form.errors.observaciones }}
                                </p>
                            </div>
                        </div>

                        <!-- MEDICAMENTOS -->

                        <div class="seccion-medicamentos">

                            <div class="medicamentos-encabezado">
                                <div class="subtitulo-formulario">

    <span class="receta-icono-seccion">
        <svg viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true">
            <path d="M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7"/>
        </svg>
    </span>


                                    <div>
                                        <h3>Medicamentos prescritos</h3>

                                        <p>
                                            Agrega los medicamentos
                                            correspondientes a la receta.
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    class="boton-secundario"
                                    :disabled="
                                        form.processing ||
                                        form.detalles.length >=
                                            medicamentos.length
                                    "
                                    @click="agregarMedicamento"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path :d="iconos.mas" />
                                    </svg>

                                    Agregar medicamento
                                </button>
                            </div>

                            <p
                                v-if="form.errors.detalles"
                                class="error"
                            >
                                {{ form.errors.detalles }}
                            </p>

                            <div
                                v-for="(detalle, indice) in form.detalles"
                                :key="indice"
                                class="medicamento-tarjeta"
                            >
                                <div class="medicamento-encabezado">
                                    <span class="medicamento-numero">
                                        Medicamento {{ indice + 1 }}
                                    </span>

                                    <button
                                        v-if="form.detalles.length > 1"
                                        type="button"
                                        class="boton-quitar"
                                        @click="quitarMedicamento(indice)"
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        >
                                            <path :d="iconos.cerrar" />
                                        </svg>

                                        Quitar
                                    </button>
                                </div>

                                <div class="grilla-medicamento">

                                    <div class="campo">
                                        <label
                                            :for="`medicamento-${indice}`"
                                        >
                                            Medicamento *
                                        </label>


<div class="fc-busqueda-receta">
    <template v-if="medicamentoActualReceta(detalle)">
        <div class="fc-medicamento-elegido">
            <strong>
                {{ medicamentoActualReceta(detalle).nombre }}
            </strong>

            <small>
                {{ textoPresentacion(medicamentoActualReceta(detalle)) }}
            </small>

            <small v-if="medicamentoActualReceta(detalle).requiere_receta">
                {{ textoTipoReceta(medicamentoActualReceta(detalle).tipo_receta) }}
            </small>

            <p v-if="!compatibleReceta(medicamentoActualReceta(detalle))"
               class="error">
                Medicamento incompatible con el tipo de receta seleccionado.
            </p>

            <button type="button"
                class="fc-cambiar-medicamento"
                @click="cambiarMedicamentoReceta(detalle)">
                Cambiar medicamento
            </button>
        </div>
    </template>

    <template v-else>
        <input
            class="fc-input"
            :id="`medicamento-${indice}`"
            :value="textoBusquedaReceta(detalle)"
            placeholder="Nombre, código o principio activo"
            autocomplete="off"
            type="search"
            @keydown.enter.prevent
            @input="actualizarBusquedaReceta(detalle, $event.target.value)"
        />

        <div v-if="textoBusquedaReceta(detalle)"
             class="fc-resultados-receta">

            <button
                v-for="medicamento in resultadosBusquedaReceta(detalle, indice)"
                :key="medicamento.id"
                type="button"
                class="fc-resultado-receta"
                :disabled="!compatibleReceta(medicamento)"
                @click="seleccionarMedicamentoReceta(detalle, medicamento)"
            >
                <strong>{{ medicamento.nombre }}</strong>

                <small>
                    {{ textoPresentacion(medicamento) }}
                </small>

                <small>
                    {{ medicamento.laboratorio || medicamento.codigo }}
                </small>

                <small v-if="medicamento.requiere_receta">
                    {{ textoTipoReceta(medicamento.tipo_receta) }}
                </small>

                <small v-if="medicamento.es_controlado"
                       class="fc-controlado-receta">
                    Medicamento controlado
                </small>

                <small v-if="!compatibleReceta(medicamento)"
                       class="error">
                    No compatible con esta receta
                </small>
            </button>

            <small v-if="!resultadosBusquedaReceta(detalle, indice).length">
                No se encontraron medicamentos.
            </small>
        </div>
    </template>
</div>


                                        <p
                                            v-if="form.errors[
                                                `detalles.${indice}.medicamento_id`
                                            ]"
                                            class="error"
                                        >
                                            {{
                                                form.errors[
                                                    `detalles.${indice}.medicamento_id`
                                                ]
                                            }}
                                        </p>
                                    </div>

                                    <div class="campo">
                                        <label
                                            :for="`cantidad-${indice}`"
                                        >
                                            Cantidad prescrita *
                                        </label>


<div class="fc-cantidad-receta">
    <button type="button"
        aria-label="Disminuir cantidad"
        :disabled="Number(detalle.cantidad_prescrita) <= 1"
        @click="ajustarCantidadReceta(detalle, -1)">
        −
    </button>

    <input class="fc-input"
                                            :id="`cantidad-${indice}`"
                                            v-model.number="
                                                detalle.cantidad_prescrita
                                            "
                                            type="number"
                                            min="1"
                                            step="1"
                                            required
                                        />

    <button type="button"
        aria-label="Aumentar cantidad"
        @click="ajustarCantidadReceta(detalle, 1)">
        +
    </button>
</div>


                                        <p
                                            v-if="form.errors[
                                                `detalles.${indice}.cantidad_prescrita`
                                            ]"
                                            class="error"
                                        >
                                            {{
                                                form.errors[
                                                    `detalles.${indice}.cantidad_prescrita`
                                                ]
                                            }}
                                        </p>
                                    </div>

                                    <div class="campo">
                                        <label
                                            :for="`indicaciones-${indice}`"
                                        >
                                            Indicaciones
                                            <span class="opcional">
                                                (opcional)
                                            </span>
                                        </label>

                                        <input class="fc-input"
                                            :id="`indicaciones-${indice}`"
                                            v-model="detalle.indicaciones"
                                            type="text"
                                            maxlength="255"
                                            placeholder="Indicaciones ficticias"
                                        />

                                        <p
                                            v-if="form.errors[
                                                `detalles.${indice}.indicaciones`
                                            ]"
                                            class="error"
                                        >
                                            {{
                                                form.errors[
                                                    `detalles.${indice}.indicaciones`
                                                ]
                                            }}
                                        </p>
                                    </div>

                                </div>
                            </div>

                            <div class="resumen-medicamentos">
                                <span>
                                    Medicamentos incluidos
                                </span>

                                <strong>
                                    {{ form.detalles.length }}
                                </strong>
                            </div>
                        </div>
<!-- VALIDACIÓN FARMACÉUTICA -->

<div
    v-if="medicamentosIncompatibles.length"
    class="alerta alergia-roja"
    role="alert"
>
    <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
    >
        <path :d="iconos.alerta" />
    </svg>

    <div>
        <h4>Tipo de receta incompatible</h4>

        <p>
            Los siguientes medicamentos requieren
            otro tipo de receta:
        </p>

        <p
            v-for="detalle in medicamentosIncompatibles"
            :key="detalle.medicamento_id"
        >
            <strong>
                {{
                    obtenerMedicamento(
                        detalle.medicamento_id
                    )?.nombre
                }}
            </strong>

            —

            {{
                textoTipoReceta(
                    obtenerMedicamento(
                        detalle.medicamento_id
                    )?.tipo_receta
                )
            }}
        </p>

        <small>
            Corrige el tipo de receta o los medicamentos
            seleccionados para continuar.
        </small>
    </div>
</div>

<div
    v-else-if="contieneControlados"
    class="alerta alergia-amarilla"
>
    <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
    >
        <path :d="iconos.escudo" />
    </svg>

    <div>
        <h4>Medicamentos sujetos a control</h4>

        <p>
            Esta prescripción contiene medicamentos
            controlados. Su entrega estará sujeta
            a las validaciones correspondientes.
        </p>
    </div>
</div>

                        <!-- AVISO ACADÉMICO -->

                        <div class="aviso-academico">
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                            >
                                <path :d="iconos.escudo" />
                            </svg>

                            <div>
                                <strong>Uso exclusivamente académico</strong>

                                <p>
                                    Utiliza únicamente datos ficticios.
                                    Las recetas generadas no tienen
                                    validez legal ni clínica.
                                </p>
                            </div>
                        </div>


<div
    v-if="Object.keys(form.errors).length"
    class="receta-alerta-error"
    role="alert"
>
    <strong>No se pudo registrar la receta</strong>

    <p>Corrige los siguientes datos:</p>

    <ul>
        <li
            v-for="(mensaje, campo) in form.errors"
            :key="campo"
        >
            {{ mensaje }}
        </li>
    </ul>
</div>


    <div
        v-if="requisitosPendientes.length"
        class="receta-alerta-pendiente"
        role="status"
    >
        <strong>Datos pendientes de completar</strong>

        <ul>
            <li
                v-for="mensaje in requisitosPendientes"
                :key="mensaje"
            >
                {{ mensaje }}
            </li>
        </ul>
    </div>

    <div
        v-else-if="puedeRegistrar"
        class="receta-alerta-correcta"
    >
        Receta lista para registrar.
    </div>

    <!-- BOTONES DEL FORMULARIO -->

                        <div class="acciones-formulario">
                            <button
                                type="button"
                                class="boton-cancelar"
                                @click="cancelarFormulario"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="boton-primario"
                                :disabled="!puedeRegistrar"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path :d="iconos.check" />
                                </svg>

                                {{ form.processing
                                    ? 'Registrando...'
                                    : 'Registrar receta' }}
                            </button>
                        </div>

                    </fieldset>
                </form>
</FormularioIntegrado>
</div>
</div>




            <!-- MENSAJE DE ÉXITO -->

            <AlertaModulo v-if="mensajeExito" tipo="success" :mensaje="mensajeExito" />

            <!-- INDICADORES INTERACTIVOS -->

            <section class="indicadores">
<IndicadorModulo v-for="indicador in indicadores" :key="indicador.filtro" :titulo="indicador.titulo" :valor="indicador.valor" :descripcion="indicador.descripcion" :icono="iconos[indicador.icono]" :tipo="({ principal: 'primary', verde: 'success', rojo: 'danger', azul: 'neutral' })[indicador.color]" interactivo :seleccionado="filtroVigencia === indicador.filtro" @seleccionar="seleccionarFiltro(indicador.filtro)" />
</section>

            <!-- BANNER INFORMATIVO -->



            <!-- FORMULARIO DE REGISTRO -->



            <!-- HISTORIAL DE RECETAS -->

            <section class="tarjeta fc-card historial">

                <div class="encabezado-tarjeta fc-panel-header">
                    <div class="titulo-con-icono">
                        <div class="icono-seccion fc-panel-header-icon">
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <path :d="iconos.archivo" />
                            </svg>
                        </div>

                        <div>
                            <h2>Historial de recetas</h2>

                            <p>
                                Consulta las prescripciones
                                y sus documentos asociados.
                            </p>
                        </div>
                    </div>

                    <span class="contador-registros">
                        {{ recetas.length }} registros
                    </span>
                </div>

                <!-- BUSCADOR Y FILTROS -->

                <FiltrosModulo v-model="busqueda" placeholder="Buscar receta, paciente, RUT o medicamento..." :filtros-activos="!!busqueda || filtroVigencia !== 'todos'" @limpiar="limpiarFiltros">
<select
                        v-model="filtroVigencia"
                        class="selector-filtro"
                        aria-label="Filtrar por vigencia"
                    >
                        <option value="todos">
                            Todos los estados
                        </option>

                        <option value="vigente">Vigentes</option>
                        <option value="vencida">Vencidas</option>
                        <option value="utilizada">Utilizadas</option>
                        <option value="anulada">Anuladas</option>
                        <option value="no_vigente">No vigentes</option>
                    </select>
</FiltrosModulo>

                <!-- TABLA -->

                <TablaModulo etiqueta="Historial de recetas" ancho-minimo="1150px">

                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>{{ esPrivada ? 'Titular' : 'Paciente' }}</th>
                                <th>RUT</th>
                                <th>Emisión</th>
                                <th>Vencimiento</th>
                                <th>Medicamentos</th>
                                <th>Clasificación</th>
                                <th>Vigencia</th>
                                <th>Documentos</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="receta in recetasFiltradas"
                                :key="receta.id"
                            >
                                <!-- CÓDIGO -->

                                <td>
                                    <span class="codigo-receta">
                                        {{ receta.codigo_receta }}
                                    </span>

                                    <small class="texto-secundario">
                                        {{
                                            receta.profesional_prescriptor
                                            || 'Sin profesional'
                                        }}
                                    </small>
                                </td>

                                <!-- PACIENTE -->

                                <td>
                                    <div class="paciente-tabla">
                                        <div class="avatar">
                                            {{
                                                inicialesPaciente(
                                                    personaReceta(receta)
                                                )
                                            }}
                                        </div>

                                        <div>
                                            <strong>
                                                {{
                                                    nombrePaciente(
                                                        personaReceta(receta)
                                                    )
                                                }}
                                            </strong>

                                            <small class="texto-secundario">
                                                {{
                                                    personaReceta(receta)
                                                        ?.codigo_paciente
                                                    || '—'
                                                }}
                                            </small>
                                        </div>
                                    </div>

                                    <span
                                        v-if="!esPrivada"
                                        class="estado estado-alergia"
                                        :class="
                                            claseAlergias(personaReceta(receta))
                                        "
                                    >
                                        {{
                                            etiquetaAlergias(
                                                personaReceta(receta)
                                            )
                                        }}
                                    </span>
                                </td>

                                <!-- RUT -->

                                <td class="sin-salto">
                                    {{
                                        formatearRut(
                                            personaReceta(receta)?.rut
                                        )
                                    }}
                                </td>

                                <!-- FECHAS -->

                                <td class="sin-salto">
                                    {{
                                        formatearFecha(
                                            receta.fecha_emision
                                        )
                                    }}
                                </td>

                                <td class="sin-salto">
                                    {{
                                        formatearFecha(
                                            receta.fecha_vencimiento
                                        )
                                    }}
                                </td>

                                <!-- MEDICAMENTOS -->

                                <td>
                                    <div
                                        v-for="detalle in receta.detalles || []"
                                        :key="detalle.id"
                                        class="medicamento-tabla"
                                    >
                                        <strong>
                                            {{
                                                detalle.medicamento?.nombre
                                                || 'Medicamento no disponible'
                                            }}
                                        </strong>

                                        <small class="texto-secundario">
                                            {{ textoPresentacion(detalle.medicamento) }}
                                        </small>

                                        <div class="saldo-receta">
                                            <div>
                                                <span>Prescritas</span>
                                                <strong>{{ detalle.cantidad_prescrita }}</strong>
                                            </div>

                                            <div>
                                                <span>Vendidas</span>
                                                <strong>{{ detalle.cantidad_vendida }}</strong>
                                            </div>

                                            <div>
                                                <span>Dispensadas</span>
                                                <strong>{{ detalle.cantidad_dispensada }}</strong>
                                            </div>

                                            <div class="saldo-disponible"
                                                :class="{ 'saldo-agotado': detalle.cantidad_disponible === 0 }">
                                                <span>Disponibles</span>
                                                <strong>{{ detalle.cantidad_disponible }}</strong>
                                            </div>
                                        </div>

                                        <div class="saldo-progreso">
                                            <div :style="{ width: porcentajeUtilizado(detalle) + '%' }"></div>
                                        </div>

                                        <small
                                            v-if="detalle.indicaciones"
                                            class="indicaciones"
                                        >
                                            {{ detalle.indicaciones }}
                                        </small>
                                    </div>
                                </td>
                                <!-- CLASIFICACIÓN Y RETENCIÓN -->

<td>
    <span
        class="estado"
        :class="
            receta.tipo_receta === 'retenida' ||
            receta.tipo_receta === 'cheque'
                ? 'estado-amarillo'
                : 'estado-gris'
        "
    >
        {{ textoTipoReceta(receta.tipo_receta) }}
    </span>

    <small class="texto-secundario">
        Formato:
        {{ textoFormatoReceta(receta.formato_receta) }}
    </small>

    <small class="texto-secundario">
        RUT prescriptor:
        {{ formatearRut(receta.rut_prescriptor) }}
    </small>

    <div class="retencion-receta">

        <span
            v-if="receta.fecha_retencion"
            class="estado estado-verde"
        >
            Retenida
        </span>

        <span
            v-else-if="
                receta.tipo_receta === 'retenida' ||
                receta.tipo_receta === 'cheque'
            "
            class="estado estado-amarillo"
        >
            Pendiente de retención
        </span>

        <span
            v-else-if="receta.tipo_receta === 'simple'"
            class="estado estado-gris"
        >
            No aplica retención
        </span>

        <span
            v-else
            class="estado estado-gris"
        >
            Sin registro histórico
        </span>

        <small
            v-if="receta.fecha_retencion"
            class="texto-secundario"
        >
            {{ formatearFecha(receta.fecha_retencion) }}
            <span v-if="receta.responsable_retencion?.name">
                · {{ receta.responsable_retencion.name }}
            </span>
        </small>

    </div>
</td>

                                <!-- VIGENCIA -->

                                <td>
                                    <EstadoModulo :texto="etiquetaVigencia(receta.vigencia_actual)" :tipo="({ vigente: 'success', vencida: 'danger', utilizada: 'neutral', anulada: 'neutral', no_vigente: 'warning' })[receta.vigencia_actual] || 'neutral'" />
                                </td>

                                <!-- DOCUMENTOS PDF -->

                                <td>
                                    <div class="acciones-documentos">

                                        <a
                                            :href="`/recetas/${receta.id}/pdf`"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="boton-pdf"
                                        >
                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                            >
                                                <path :d="iconos.ojo" />
                                            </svg>

                                            Ver PDF
                                        </a>

                                        <a
                                            :href="`/recetas/${receta.id}/pdf/descargar`"
                                            class="boton-descargar"
                                        >
                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                            >
                                                <path :d="iconos.descargar" />
                                            </svg>

                                            Descargar
                                        </a>

                                    </div>
                                </td>
                            </tr>

                            <!-- SIN RESULTADOS -->

                            <tr v-if="recetasFiltradas.length === 0">
                                <td colspan="9">
                                    <div class="estado-vacio">
                                        <div class="icono-vacio">
                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                            >
                                                <path :d="iconos.documento" />
                                            </svg>
                                        </div>

                                        <h3>
                                            {{
                                                recetas.length
                                                    ? 'No se encontraron resultados'
                                                    : 'Aún no hay recetas registradas'
                                            }}
                                        </h3>

                                        <p>
                                            {{
                                                recetas.length
                                                    ? 'Intenta modificar los filtros de búsqueda.'
                                                    : 'Registra una receta simulada para comenzar.'
                                            }}
                                        </p>

                                        <button
                                            v-if="recetas.length"
                                            type="button"
                                            class="boton-secundario"
                                            @click="limpiarFiltros"
                                        >
                                            Limpiar filtros
                                        </button>

                                        <button
                                            v-else-if="!mostrarFormulario"
                                            type="button"
                                            class="boton-secundario"
                                            @click="alternarFormulario"
                                        >
                                            Registrar receta
                                        </button>
                                    </div>
                                </td>
                            </tr>

                        </tbody>
                    </TablaModulo>

                <!-- PIE DE TABLA -->

                <div class="pie-tabla">
                    <span>
                        Mostrando {{ recetasFiltradas.length }}
                        de {{ recetas.length }} recetas
                    </span>

                    <span>
                        Documentos de simulación académica
                    </span>
                </div>

            </section>

            <!-- INFORMACIÓN INFERIOR -->

            <div class="nota-final">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                >
                    <path :d="iconos.escudo" />
                </svg>

                <p>
                    Los documentos generados por FarmaControl
                    son exclusivamente de uso académico.
                    Los antecedentes de alergias mostrados
                    corresponden a la información actual
                    registrada del paciente.
                </p>
            </div>

        </div>

    </FarmaLayout>
</template>

<style scoped>

/* ==========================================
   CONFIGURACIÓN GENERAL
   ========================================== */

.modulo-recetas {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
    color: var(--fc-text, #1E293B);
}

.modulo-recetas *,
.boton-primario {
    box-sizing: border-box;
}

button,
a,
input,
select,
textarea {
    -webkit-tap-highlight-color: transparent;
}

button:disabled {
    cursor: not-allowed;
    opacity: .5;
}

button:focus-visible,
a:focus-visible {
    outline: 3px solid var(--fc-accent);
    outline-offset: 3px;
}

/* ==========================================
   BOTONES
   ========================================== */

.boton-primario,
.boton-secundario,
.boton-cancelar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 42px;
    padding: 11px 18px;
    border-radius: 9px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
    transition: .2s ease;
}

.boton-primario {
    border: 1px solid transparent;
    background: var(--fc-primary, #172554);
    color: #FFFFFF;
}

.boton-primario:hover:not(:disabled) {
    background: var(--fc-hover);
    box-shadow: 0 4px 12px rgba(15, 23, 42, .12);
}

.boton-secundario {
    border: 1px solid var(--fc-border);
    background: var(--fc-light);
    color: var(--fc-primary);
}

.boton-secundario:hover:not(:disabled) {
    border-color: var(--fc-accent);
}

.boton-cancelar {
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
    color: #475569;
}

.boton-cancelar:hover {
    background: #F8FAFC;
}

.boton-primario svg,
.boton-secundario svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
}

.boton-icono {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: #FFFFFF;
    color: #64748B;
    cursor: pointer;
}

.boton-icono:hover {
    background: #F1F5F9;
}

.boton-icono svg {
    width: 17px;
    height: 17px;
}

/* ==========================================
   MENSAJE DE ÉXITO
   ========================================== */

.mensaje-exito {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 18px;
    border: 1px solid #BBF7D0;
    border-radius: 12px;
    background: #F0FDF4;
    color: #166534;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.mensaje-exito svg {
    width: 21px;
    height: 21px;
    flex-shrink: 0;
}

/* ==========================================
   INDICADORES
   ========================================== */

.indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.tarjeta-indicador {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
    padding: 20px;
    border: 1px solid #E2E8F0;
    border-radius: 14px;
    background: #FFFFFF;
    text-align: left;
    cursor: pointer;
    box-shadow: 0 3px 12px rgba(15, 23, 42, .025);
    transition: .2s ease;
}

.tarjeta-indicador:hover {
    transform: translateY(-3px);
    border-color: var(--fc-accent);
    box-shadow: 0 7px 20px rgba(15, 23, 42, .07);
}

.indicador-activo {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 2px var(--fc-light);
}

.indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.indicador-superior > span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    color: #64748B;
}

.icono-indicador {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 11px;
}

.icono-indicador svg {
    width: 21px;
    height: 21px;
}

.principal {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.verde {
    background: #DCFCE7;
    color: #15803D;
}

.rojo {
    background: #FEE2E2;
    color: #B91C1C;
}

.azul {
    background: #DBEAFE;
    color: #1D4ED8;
}

.tarjeta-indicador strong {
    font-size: calc(32px * var(--fc-font-scale, 1));
    line-height: 1.2;
    font-weight: 750;
    color: var(--fc-primary);
    letter-spacing: -1px;
}

.tarjeta-indicador small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748B;
}

/* ==========================================
   BANNER
   ========================================== */

.banner-recetas {
    position: relative;
    isolation: isolate;
    display: flex;
    align-items: center;
    gap: 20px;
    min-height: 145px;
    padding: 26px 30px;
    border-radius: 16px;
    overflow: hidden;
    background: linear-gradient(
        115deg,
        var(--fc-primary),
        var(--fc-accent)
    );
    color: #FFFFFF;
}

.banner-icono {
    display: grid;
    place-items: center;
    width: 66px;
    height: 66px;
    flex-shrink: 0;
    border: 1px solid rgba(255, 255, 255, .2);
    border-radius: 18px;
    background: rgba(255, 255, 255, .12);
}

.banner-icono svg {
    width: 34px;
    height: 34px;
}

.banner-contenido {
    position: relative;
    z-index: 1;
}

.banner-contenido > span {
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 600;
    letter-spacing: 1.5px;
    color: rgba(255, 255, 255, .8);
}

.banner-contenido h2 {
    margin: 6px 0;
    font-size: calc(23px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -.5px;
}

.banner-contenido p {
    max-width: 650px;
    margin: 0;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.7;
    color: rgba(255, 255, 255, .88);
}

.banner-decoracion {
    position: absolute;
    right: 15px;
    top: -35px;
    width: 220px;
    height: 220px;
    opacity: .09;
    transform: rotate(-15deg);
    pointer-events: none;
    z-index: -1;
}

.banner-decoracion svg {
    width: 100%;
    height: 100%;
}

/* ==========================================
   TARJETAS GENERALES
   ========================================== */

.tarjeta {
    min-width: 0;
    border: 1px solid #E2E8F0;
    border-radius: 16px;
    background: #FFFFFF;
    box-shadow: 0 4px 18px rgba(15, 23, 42, .035);
}

.encabezado-tarjeta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 22px 24px;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

.titulo-con-icono {
    display: flex;
    align-items: center;
    gap: 13px;
}

.icono-seccion {
    display: grid;
    place-items: center;
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    background: #FFFFFF !important;
    background-image: none !important;
    border-radius: 10px !important;
    color: var(--fc-primary) !important;
}

.icono-seccion svg {
    width: 23px;
    height: 23px;
}

.encabezado-tarjeta h2 {
    margin: 0;
    font-size: calc(17px * var(--fc-font-scale, 1));
    color: #111827 !important;
    font-weight: 800 !important;
    text-transform: none !important;
}

.encabezado-tarjeta p {
    margin: 4px 0 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748B;
    line-height: 1.6;
}

/* ==========================================
   FORMULARIO
   ========================================== */

.formulario-tarjeta {
    scroll-margin-top: 90px;
    animation: aparecer .25s ease;
}

.formulario {
    padding: 26px;
}

.formulario fieldset {
    min-width: 0;
    padding: 0;
    margin: 0;
    border: 0;
}

.subtitulo-formulario {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
}

.numero-paso {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    flex-shrink: 0;
    border-radius: 9px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.subtitulo-formulario h3 {
    margin: 0;
    font-size: calc(15px * var(--fc-font-scale, 1));
    color: #111827 !important;
    font-weight: 800 !important;
    text-transform: none !important;
}

.subtitulo-formulario p {
    margin: 4px 0 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748B;
}

.grilla-formulario {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}

.ancho-completo {
    grid-column: 1 / -1;
}

.campo {
    min-width: 0;
}

.campo label {
    display: block;
    margin-bottom: 8px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
    color: #334155;
}

.opcional {
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 400;
}

.campo input,
.campo select,
.campo textarea {
    display: block;
    width: 100%;
    min-width: 0;
    min-height: 43px;
    padding: 11px 13px;
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
    outline: none;
    transition: .2s ease;
    border-radius: 14px !important;
}

.campo textarea {
    resize: vertical;
}

.campo input:focus,
.campo select:focus,
.campo textarea:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.campo input::placeholder,
.campo textarea::placeholder {
    color: #94A3B8;
}

.campo .campo-error {
    border-color: #DC2626;
}

.error {
    margin: 7px 0 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #B91C1C;
    line-height: 1.5;
}

.contador {
    margin-top: 5px;
    text-align: right;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* ==========================================
   INFORMACIÓN DEL PACIENTE
   ========================================== */

.paciente-panel {
    padding: 20px;
    border: 1px solid var(--fc-border);
    border-radius: 13px;
    background: var(--fc-background);
}

.paciente-encabezado {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-bottom: 18px;
}

.avatar {
    display: grid;
    place-items: center;
    width: 35px;
    height: 35px;
    flex-shrink: 0;
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.avatar-grande {
    width: 47px;
    height: 47px;
    border-radius: 13px;
    font-size: calc(17px * var(--fc-font-scale, 1));
}

.paciente-encabezado small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748B;
}

.paciente-encabezado h3 {
    margin: 3px 0 0;
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
}

.datos-paciente {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    padding: 16px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: #FFFFFF;
}

.datos-paciente small {
    display: block;
    margin-bottom: 5px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748B;
}

.datos-paciente strong {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
    color: #334155;
    overflow-wrap: anywhere;
}

/* ==========================================
   ALERTAS DE ALERGIAS
   ========================================== */

.alerta {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 15px;
    padding: 16px;
    border: 1px solid;
    border-radius: 10px;
}

.alerta svg {
    width: 22px;
    height: 22px;
    flex-shrink: 0;
}

.alerta h4 {
    margin: 0;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.alerta p {
    margin: 6px 0 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

.alerta small {
    display: block;
    margin-top: 8px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.texto-alergias {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    font-weight: 600;
}

.alergia-roja {
    background: #FEF2F2;
    border-color: #FECACA;
    color: #991B1B;
}

.alergia-verde {
    background: #F0FDF4;
    border-color: #BBF7D0;
    color: #166534;
}

.alergia-amarilla {
    background: #FFFBEB;
    border-color: #FDE68A;
    color: #92400E;
}

.nota-clinica {
    margin: 12px 0 0;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
    color: #64748B;
}

/* ==========================================
   MEDICAMENTOS PRESCRITOS
   ========================================== */

.seccion-medicamentos {
    margin-top: 28px;
    padding-top: 26px;
    border-top: 1px solid #E2E8F0;
}

.medicamentos-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 20px;
}

.medicamentos-encabezado .subtitulo-formulario {
    margin: 0;
}

.medicamento-tarjeta {
    margin-bottom: 15px;
    padding: 19px;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    background: #F8FAFC;
}

.medicamento-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
}

.medicamento-numero {
    display: inline-flex;
    padding: 6px 10px;
    border-radius: 6px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.boton-quitar {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 8px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: #B91C1C;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
}

.boton-quitar:hover {
    background: #FEE2E2;
}

.boton-quitar svg {
    width: 14px;
    height: 14px;
}

.grilla-medicamento {
    display: grid;
    grid-template-columns:
        minmax(0, 1.5fr)
        minmax(0, .8fr)
        minmax(0, 1.5fr);
    gap: 15px;
}

.resumen-medicamentos {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 18px;
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.resumen-medicamentos strong {
    font-size: calc(20px * var(--fc-font-scale, 1));
}

/* ==========================================
   AVISO Y ACCIONES
   ========================================== */

.aviso-academico {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 24px;
    padding: 16px;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    background: #F8FAFC;
    color: #475569;
}

.aviso-academico svg {
    width: 23px;
    height: 23px;
    flex-shrink: 0;
    color: var(--fc-primary);
}

.aviso-academico strong {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.aviso-academico p {
    margin: 5px 0 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

.acciones-formulario {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid #E2E8F0;
}

/* ==========================================
   HISTORIAL Y FILTROS
   ========================================== */

.historial {
    overflow: hidden;
}

.contador-registros {
    flex-shrink: 0;
    padding: 7px 12px;
    border: 1px solid var(--fc-border);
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
    gap: 12px;
    padding: 20px 24px;
}

.buscador {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 200px;
    min-height: 42px;
    padding: 0 13px;
    border: 1px solid #CBD5E1;
    border-radius: 9px;
    background: #FFFFFF;
}

.buscador:focus-within {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.buscador svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    color: #94A3B8;
}

.buscador input {
    width: 100%;
    min-width: 0;
    padding: 11px 0;
    border: 0;
    outline: none;
    background: transparent;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #334155;
}

.buscador input::placeholder {
    color: #94A3B8;
}

.selector-filtro {
    min-height: 42px;
    padding: 10px 14px;
    border: 1px solid #CBD5E1;
    border-radius: 9px;
    background: #FFFFFF;
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
    outline: none;
}

.selector-filtro:focus {
    border-color: var(--fc-accent);
}

.boton-limpiar {
    padding: 10px 12px;
    border: 0;
    background: transparent;
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
}

.boton-limpiar:hover {
    text-decoration: underline;
}

/* ==========================================
   TABLA
   ========================================== */

.tabla-contenedor {
    width: 100%;
    overflow-x: auto;
}

.tabla-recetas {
    width: 100%;
    min-width: 1150px;
    border-collapse: collapse;
    text-align: left;
}

.tabla-recetas thead {
    background: #F8FAFC;
}

.tabla-recetas th {
    padding: 14px 17px;
    border-top: 1px solid #E2E8F0;
    border-bottom: 1px solid #E2E8F0;
    color: #64748B;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: .6px;
    text-transform: uppercase;
    white-space: nowrap;
}

.tabla-recetas td {
    padding: 17px;
    border-bottom: 1px solid #F1F5F9;
    color: #475569;
    font-size: calc(12px * var(--fc-font-scale, 1));
    vertical-align: top;
}

.tabla-recetas tbody tr:hover {
    background: var(--fc-background);
}

.tabla-recetas tbody tr:last-child td {
    border-bottom: 0;
}

.codigo-receta {
    display: inline-block;
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.texto-secundario {
    display: block;
    margin-top: 5px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748B;
    line-height: 1.5;
}

.sin-salto {
    white-space: nowrap;
}

.paciente-tabla {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 160px;
}

.paciente-tabla strong {
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.medicamento-tabla {
    min-width: 145px;
    max-width: 240px;
    margin-bottom: 12px;
    padding-bottom: 10px;
    border-bottom: 1px dashed #E2E8F0;
}

.medicamento-tabla:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: 0;
}

.medicamento-tabla strong {
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.indicaciones {
    display: block;
    margin-top: 5px;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
    overflow-wrap: anywhere;
}

/* ==========================================
   ETIQUETAS DE ESTADO
   ========================================== */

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

.estado-alergia {
    margin-top: 10px;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.estado-verde {
    background: #DCFCE7;
    color: #166534;
}

.estado-rojo {
    background: #FEE2E2;
    color: #B91C1C;
}

.estado-azul {
    background: #DBEAFE;
    color: #1D4ED8;
}

.estado-amarillo {
    background: #FEF3C7;
    color: #92400E;
}

.estado-gris {
    background: #E2E8F0;
    color: #475569;
}

/* ==========================================
   DOCUMENTOS PDF
   ========================================== */

.acciones-documentos {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 115px;
}

.boton-pdf,
.boton-descargar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 33px;
    padding: 8px 11px;
    border-radius: 7px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    transition: .2s ease;
}

.boton-pdf {
    border: 1px solid transparent;
    background: var(--fc-primary);
    color: #FFFFFF;
}

.boton-pdf:hover {
    background: var(--fc-hover);
}

.boton-descargar {
    border: 1px solid var(--fc-border);
    background: var(--fc-light);
    color: var(--fc-primary);
}

.boton-descargar:hover {
    border-color: var(--fc-accent);
}

.boton-pdf svg,
.boton-descargar svg {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
}

/* ==========================================
   ESTADO VACÍO
   ========================================== */

.estado-vacio {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 40px 20px;
    text-align: center;
}

.icono-vacio {
    display: grid;
    place-items: center;
    width: 62px;
    height: 62px;
    margin-bottom: 5px;
    border-radius: 17px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.icono-vacio svg {
    width: 30px;
    height: 30px;
}

.estado-vacio h3 {
    margin: 0;
    color: #334155;
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.estado-vacio p {
    margin: 0 0 5px;
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* ==========================================
   PIE DE TABLA
   ========================================== */

.pie-tabla {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 16px 24px;
    border-top: 1px solid #E2E8F0;
    background: #FAFBFC;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.nota-final {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 0 4px;
    color: #64748B;
}

.nota-final svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

.nota-final p {
    margin: 0;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

/* ==========================================
   ANIMACIONES
   ========================================== */

@keyframes aparecer {
    from {
        opacity: 0;
        transform: translateY(-8px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ==========================================
   DISEÑO RESPONSIVO
   ========================================== */

@media (max-width: 1250px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .grilla-medicamento {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .grilla-medicamento > :last-child {
        grid-column: 1 / -1;
    }
}

@media (max-width: 768px) {
    .modulo-recetas {
        gap: 18px;
    }

    .indicadores {
        gap: 12px;
    }

    .tarjeta-indicador {
        padding: 15px;
    }

    .tarjeta-indicador strong {
        font-size: calc(27px * var(--fc-font-scale, 1));
    }

    .icono-indicador {
        width: 34px;
        height: 34px;
    }

    .banner-recetas {
        padding: 20px;
        gap: 15px;
    }

    .banner-icono {
        width: 48px;
        height: 48px;
    }

    .banner-icono svg {
        width: 26px;
        height: 26px;
    }

    .banner-contenido h2 {
        font-size: calc(18px * var(--fc-font-scale, 1));
    }

    .banner-contenido p {
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .encabezado-tarjeta {
        padding: 18px;
        flex-wrap: wrap;
        background: var(--fc-light) !important;
        background-image: none !important;
        border-radius: 17px 17px 0 0 !important;
        color: #111827 !important;
        border-bottom: 1px solid var(--fc-border) !important;
    }

    .formulario {
        padding: 18px;
    }

    .grilla-formulario,
    .grilla-medicamento {
        grid-template-columns: minmax(0, 1fr);
        gap: 18px;
    }

    .datos-paciente {
        grid-template-columns: minmax(0, 1fr);
    }

    .medicamentos-encabezado {
        flex-direction: column;
        align-items: flex-start;
    }

    .filtros {
        padding: 16px;
    }

    .buscador,
    .selector-filtro {
        width: 100%;
    }

    .pie-tabla {
        padding: 15px 18px;
    }
}

@media (max-width: 480px) {
    .indicadores {
        grid-template-columns: minmax(0, 1fr);
    }

    .banner-icono {
        display: none;
    }

    .acciones-formulario {
        flex-direction: column-reverse;
    }

    .acciones-formulario button {
        width: 100%;
    }

    .paciente-panel {
        padding: 14px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .formulario-tarjeta {
        animation: none;
    }

    .tarjeta-indicador,
    .boton-primario,
    .boton-secundario,
    .boton-pdf,
    .boton-descargar {
        transition: none;
    }

    .tarjeta-indicador:hover {
        transform: none;
    }
}
/* CONTROL DE RECETAS */

.rut-correcto {
    display: block;
    margin-top: 7px;
    color: #15803D;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.retencion-receta {
    margin-top: 10px;
}

.retencion-receta .estado {
    margin-bottom: 4px;
}

/* FC-RECETAS-COMPACTO */

.modulo-recetas {
    gap: 16px;
    font-family: var(--fc-font, inherit);
}

.indicadores {
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 12px;
}

.tarjeta-indicador {
    min-height: 132px;
    padding: 16px;
    gap: 6px;
    border-radius: var(--fc-radius-card, 6px);
    border-color: var(--fc-border);
    box-shadow: none;
}

.tarjeta-indicador:hover {
    transform: none;
    box-shadow: none;
}

.indicador-activo {
    border-color: var(--fc-accent);
}

.icono-indicador,
.icono-seccion {
    width: 34px;
    height: 34px;
    border-radius: 5px;
}

.banner-recetas {
    min-height: 100px;
    padding: 18px 22px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: var(--fc-radius-card, 6px);
}

.banner-icono {
    width: 46px;
    height: 46px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 5px;
}

.banner-icono svg {
    width: 25px;
    height: 25px;
}

.banner-contenido > span,
.banner-contenido p {
    color: var(--fc-primary);
}

.banner-contenido h2 {
    font-size: calc(19px * var(--fc-font-scale, 1));
}

.banner-decoracion {
    display: none;
}

.tarjeta {
    border-radius: var(--fc-radius-card, 6px);
    border-color: var(--fc-border);
    box-shadow: none;
}

.encabezado-tarjeta {
    padding: 16px 20px;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

.formulario {
    padding: 20px;
}

.grilla-formulario {
    gap: 16px;
}

.campo input,
.campo select,
.campo textarea,
.selector-filtro,
.buscador {
    min-height: var(--fc-input-height, 42px);
    border-radius: 14px !important;
}

.boton-primario,
.boton-secundario,
.boton-cancelar {
    min-height: var(--fc-button-height, 42px);
    border-radius: var(--fc-radius-button, 4px);
}

.boton-primario.fc-btn-accion-principal {
    min-height: var(--fc-button-primary-height, 48px);
    min-width: 210px;
    padding: 14px 24px;
    font-size: var(--fc-font-base, 15px);
    font-weight: 700;
}

.paciente-panel,
.datos-paciente,
.medicamento-tarjeta,
.resumen-medicamentos,
.aviso-academico,
.alerta,
.numero-paso,
.avatar,
.boton-icono,
.boton-pdf,
.boton-descargar {
    border-radius: var(--fc-radius-input, 4px);
}

.filtros {
    padding: 16px 20px;
}

.tabla-recetas {
    min-width: 1380px;
}

.tabla-recetas th,
.tabla-recetas td {
    padding: 12px 14px;
}

.tabla-recetas thead {
    background: var(--fc-light);
}

.medicamento-tabla {
    min-width: 205px;
    max-width: 280px;
}

.saldo-receta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 5px;
    margin-top: 9px;
}

.saldo-receta > div {
    padding: 7px;
    border: 1px solid var(--fc-border);
    border-radius: 4px;
    background: var(--fc-background);
}

.saldo-receta span {
    display: block;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.saldo-receta strong {
    display: block;
    margin-top: 3px;
    font-size: calc(15px * var(--fc-font-scale, 1));
}

.saldo-receta .saldo-disponible {
    background: #F0FDF4;
    border-color: #BBF7D0;
}

.saldo-disponible strong {
    color: #166534;
}

.saldo-receta .saldo-agotado {
    background: #FEF2F2;
    border-color: #FECACA;
}

.saldo-agotado strong {
    color: #B91C1C;
}

.saldo-progreso {
    height: 5px;
    margin-top: 9px;
    background: #E2E8F0;
    border-radius: 3px;
    overflow: hidden;
}

.saldo-progreso > div {
    height: 100%;
    background: var(--fc-accent);
}

@media (max-width: 480px) {
    .indicadores {
        grid-template-columns: 1fr;
    }

    .banner-recetas,
    .formulario {
        padding: 14px;
    }

    .boton-primario.fc-btn-accion-principal {
        min-width: 0;
        max-width: 100%;
    }
}

/* FC-HOMOLOGACION-VISUAL */



/* Homologacion y validaciones de recetas */

.formulario {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    padding: 0 !important;
}

.formulario fieldset {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.formulario .subtitulo-formulario {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    min-width: 0;
    padding: 15px 18px;
    margin-bottom: 20px;
    box-sizing: border-box;
    background: var(--fc-light);
    border-radius: 18px;
}

.receta-icono-seccion {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    min-width: 40px;
    background: white;
    color: #111827;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
}

.receta-icono-seccion svg {
    width: 21px;
    height: 21px;
}

.subtitulo-formulario h3 {
    color: #111827;
    font-size: 15px;
    font-weight: 800;
}

.subtitulo-formulario p {
    color: #4B5563;
    font-size: 12px;
}

.medicamentos-encabezado {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    width: 100%;
    min-width: 0;
}

.medicamentos-encabezado .subtitulo-formulario {
    margin-bottom: 0;
}

.medicamentos-encabezado > button {
    align-self: flex-end;
}

.grilla-formulario {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.grilla-formulario > *,
.campo,
.seccion-medicamentos,
.medicamento-tarjeta {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
}

.ancho-completo {
    grid-column: 1 / -1;
}

.fc-rut-receta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.fc-rut-receta input {
    flex: 1 1 150px;
    width: 0;
    min-width: 0;
}

.formulario [aria-invalid="true"] {
    border-color: #DC2626 !important;
    background: #FEF2F2 !important;
}

.receta-error-campo {
    margin-top: 6px;
    color: #B91C1C;
    font-size: 12px;
    font-weight: 600;
}

.receta-alerta-error,
.receta-alerta-pendiente,
.receta-alerta-correcta {
    padding: 16px 18px;
    margin: 18px 0;
    border: 1px solid;
    border-radius: 14px;
    font-size: 13px;
    line-height: 1.7;
}

.receta-alerta-error {
    background: #FEF2F2;
    border-color: #FECACA;
    color: #991B1B;
}

.receta-alerta-pendiente {
    background: #FFF7ED;
    border-color: #FED7AA;
    color: #9A3412;
}

.receta-alerta-correcta {
    background: #F0FDF4;
    border-color: #BBF7D0;
    color: #166534;
}

.receta-alerta-error ul,
.receta-alerta-pendiente ul {
    padding-left: 20px;
    margin-top: 8px;
    list-style: disc;
}

.acciones-formulario {
    flex-wrap: wrap;
    padding-bottom: 12px;
}

.fc-registro-integrado {
    min-width: 0;
    width: 100%;
    margin-bottom: 28px;
}

@media (max-width: 768px) {
    .grilla-formulario {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 480px) {
    .acciones-formulario button,
    .medicamentos-encabezado > button {
        width: 100%;
    }
}

</style>

<style scoped src="../../../css/compartidos/homologacion-visual.css"></style>

<style scoped>



/* FC-DISENO-UNIFICADO-FINAL */


</style>

<style scoped src="../../../css/compartidos/diseno-unificado.css"></style>

<style scoped>



/* FC-INTERFAZ-PREMIUM */


</style>

<style scoped src="../../../css/compartidos/interfaz-premium.css"></style>

<style scoped>




/* FC-HOMOLOGACION-CONVENIOS */


</style>

<style scoped src="../../../css/compartidos/homologacion-paneles.css"></style>

<style scoped>


/* FIN FC-HOMOLOGACION-CONVENIOS */


.historial :deep(.fc-filtros) { margin: 16px 0; }
.historial :deep(.selector-filtro) { min-height:42px; border:1px solid var(--fc-border); border-radius:8px; padding:0 12px; background:white; color:var(--fc-primary); }
</style>

<style scoped>
.fc-busqueda-receta {
    display: grid;
    gap: 8px;
    min-width: 0;
}

.fc-resultados-receta {
    display: grid;
    gap: 6px;
    max-height: 290px;
    overflow-y: auto;
    padding: 6px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
}

.fc-resultado-receta,
.fc-medicamento-elegido {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 12px;
    text-align: left;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: white;
    color: #111827;
    overflow-wrap: anywhere;
}

.fc-resultado-receta {
    cursor: pointer;
}

.fc-resultado-receta:hover:not(:disabled) {
    background: var(--fc-light);
    border-color: var(--fc-accent);
}

.fc-resultado-receta:disabled {
    opacity: .65;
    cursor: not-allowed;
}

.fc-resultado-receta small,
.fc-medicamento-elegido small {
    color: #4B5563;
    font-size: 12px;
}

.fc-medicamento-elegido {
    background: var(--fc-light);
}

.fc-cambiar-medicamento {
    align-self: flex-start;
    color: var(--fc-primary);
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    padding: 7px 10px;
    cursor: pointer;
}

.fc-cantidad-receta {
    display: flex;
    align-items: center;
    gap: 6px;
}

.fc-cantidad-receta input {
    flex: 1;
    width: 100%;
    min-width: 0;
    text-align: center;
    appearance: textfield;
}

.fc-cantidad-receta input::-webkit-inner-spin-button,
.fc-cantidad-receta input::-webkit-outer-spin-button {
    appearance: none;
}

.fc-cantidad-receta button {
    flex-shrink: 0;
    width: 36px;
    height: 42px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    font-size: 20px;
    cursor: pointer;
}

.fc-cantidad-receta button:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.fc-controlado-receta {
    color: #92400E !important;
    font-weight: 700;
}

.grilla-medicamento {
    grid-template-columns:
        minmax(0, 1.7fr)
        minmax(0, 1fr)
        minmax(0, 1.3fr);
}

@media (max-width: 900px) {
    .grilla-medicamento {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>

<style scoped>
.fc-busqueda-paciente-receta {
    display: grid;
    gap: 8px;
    width: 100%;
}

.fc-rut-receta {
    display: flex;
    align-items: center;
    gap: 8px;
}

.fc-rut-receta input {
    flex: 1;
    width: 100%;
    min-width: 0;
}

.fc-boton-buscar-paciente,
.fc-boton-cambiar-paciente {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    flex-shrink: 0;
    min-height: 42px;
    padding: 10px 16px;
    border: 1px solid var(--fc-primary);
    border-radius: 12px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
}

.fc-boton-buscar-paciente {
    background: var(--fc-primary);
    color: white;
}

.fc-boton-cambiar-paciente {
    background: var(--fc-light);
    color: var(--fc-primary);
    border-color: var(--fc-border);
}

.fc-boton-buscar-paciente svg {
    width: 17px;
    height: 17px;
}

.fc-boton-buscar-paciente:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.fc-ayuda-rut {
    color: #4B5563;
    font-size: 12px;
}

@media (max-width: 480px) {
    .fc-rut-receta {
        flex-wrap: wrap;
    }

    .fc-rut-receta input {
        flex-basis: 100%;
    }
}
</style>

<style scoped>
/* Homologación local de secciones de registro. */
form :is(.subtitulo-formulario) {
    background: var(--fc-light) !important;
    border-radius: 18px !important;
    padding: 14px 18px !important;
    min-width: 0;
    box-sizing: border-box;
    flex-wrap: wrap;
}
form :is(.subtitulo-formulario) h3 {
    color: #111827 !important;
    font-size: 16px !important;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
form :is(.subtitulo-formulario) p { color: #4B5563 !important; overflow-wrap: anywhere; }
form :is(p,small,span).error, form .receta-error-campo, form .fc-error-message {
    color: var(--fc-danger) !important;
    font-size: 12px;
    overflow-wrap: anywhere;
}
form fieldset { min-width: 0; }
@media (max-width: 650px) {
    form :is(.subtitulo-formulario) { padding: 12px 14px !important; gap: 8px; }
}
</style>
