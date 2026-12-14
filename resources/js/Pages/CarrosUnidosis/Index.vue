<script setup>
import { computed, ref, watch } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'
const props=defineProps({carros:Array,recetas:Array,preparaciones:Array})
const page=usePage(), rol=computed(()=>page.props.auth?.user?.rol)
const farmaceutico=computed(()=>rol.value==='Quimico Farmaceutico')
const crearPermitido=computed(()=>farmaceutico.value||rol.value==='Administrador')
const filtro=ref('todos'), busqueda=ref(''), panel=ref(''), seleccion=ref(null)
const estados={preparada:'Preparada',validada:'Validada',entregada:'Entregada',cancelada:'Cancelada'}
const crear=useForm({nombre:'',servicio:'',observaciones:''})
const preparar=useForm({carro_id:'',receta_id:'',medicamento_id:'',cantidad:1,horario:''})
const cierre=useForm({alergias_revisadas:false,motivo:''})
const meds=computed(()=>props.recetas.find(r=>r.id===Number(preparar.receta_id))?.medicamentos??[])
const saldo=computed(()=>meds.value.find(m=>m.id===Number(preparar.medicamento_id))?.disponible??0)
watch(()=>preparar.receta_id,()=>{preparar.medicamento_id='';preparar.cantidad=1})
const tipos={preparacion:'Preparación',validacion:'Validación',entrega:'Entrega',cancelacion:'Cancelación',devolucion:'Devolución'}
const visibles=computed(()=>props.preparaciones.filter(p=>(filtro.value==='todos'||p.estado===filtro.value)&&`${p.id} ${p.paciente} ${p.receta} ${p.carro}`.toLowerCase().includes(busqueda.value.toLowerCase())))
const formulario=computed(()=>panel.value==='crear'?crear:panel.value==='preparar'?preparar:cierre)
function abrir(tipo,p=null){panel.value=tipo;seleccion.value=p;formulario.value.reset();formulario.value.clearErrors()}
function guardar(){const url=panel.value==='crear'?'/carros-unidosis':panel.value==='preparar'?'/carros-unidosis/preparaciones':`/carros-unidosis/${seleccion.value.id}/${panel.value}`;formulario.value.post(url,{preserveScroll:true,onSuccess:()=>{panel.value=''}})}

import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'

import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'
import FormularioSeccion from '@/Components/FormularioSeccion.vue'
import AlertaModulo from '@/Components/AlertaModulo.vue'

const titulosFormulario = {
    crear: 'Registrar carro unidosis',
    preparar: 'Preparar unidosis',
    validar: 'Validación farmacéutica',
    entregar: 'Registrar entrega',
    cancelar: 'Cancelar preparación',
}

const descripcionesFormulario = {
    crear: 'Registra una unidad clínica para la gestión de dosis individuales.',
    preparar: 'Selecciona la receta y reserva las unidades necesarias.',
    validar: 'Revisa los antecedentes de la preparación antes de autorizarla.',
    entregar: 'Registra la entrega simulada de los medicamentos.',
    cancelar: 'Registra el motivo y devuelve las unidades reservadas.',
}

const botonesFormulario = {
    crear: 'Registrar carro',
    preparar: 'Registrar preparación',
    validar: 'Validar preparación',
    entregar: 'Registrar entrega',
    cancelar: 'Cancelar preparación',
}

const buscarReceta = ref('')
const buscarMedicamento = ref('')

const normalizarBusqueda = valor =>
    String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()


const limpiarRut = valor =>
    String(valor ?? '').replace(/[^0-9kK]/g, '').toUpperCase()

function formatearRut(valor) {
    const limpio = limpiarRut(valor)

    if (limpio.length < 2) return limpio

    return limpio.slice(0, -1)
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.') +
        '-' + limpio.slice(-1)
}

function actualizarBusquedaReceta(event) {
    const valor = event.target.value

    buscarReceta.value =
        /^[0-9.kK-]+$/.test(valor) && /\d/.test(valor)
            ? formatearRut(limpiarRut(valor).slice(0, 9))
            : valor

    event.target.value = buscarReceta.value
}

const recetasFiltradas = computed(() => {
    const consulta = normalizarBusqueda(buscarReceta.value)

    if (!consulta) return []

    const esRut = /^[0-9.kK-]+$/.test(consulta) &&
        /\d/.test(consulta)

    return props.recetas.filter(r => {
        if (esRut) {
            return limpiarRut(r.rut)
                .includes(limpiarRut(consulta))
        }

        const texto = normalizarBusqueda(
            `${r.codigo} ${r.paciente} ${r.codigo_paciente ?? ''}`
        )

        return consulta.split(/\s+/)
            .every(palabra => texto.includes(palabra))
    }).slice(0, 10)
})

function seleccionarReceta(r) {
    preparar.receta_id = r.id
    preparar.clearErrors('receta_id')
    buscarReceta.value = ''
}

function cambiarReceta() {
    preparar.receta_id = ''
    preparar.medicamento_id = ''
    preparar.cantidad = 1
    buscarReceta.value = ''
    buscarMedicamento.value = ''
}

const medicamentoSeleccionado = computed(() =>
    meds.value.find(m =>
        m.id === Number(preparar.medicamento_id)
    )
)

function seleccionarMedicamento(m) {
    preparar.medicamento_id = m.id
    preparar.cantidad = 1
    preparar.clearErrors('medicamento_id', 'cantidad')
    buscarMedicamento.value = ''
}

function cambiarMedicamento() {
    preparar.medicamento_id = ''
    preparar.cantidad = 1
    buscarMedicamento.value = ''
}

const medicamentosFiltrados = computed(() =>
    meds.value.filter(m =>
        m.id === Number(preparar.medicamento_id) ||
        normalizarBusqueda(m.nombre)
            .includes(normalizarBusqueda(buscarMedicamento.value))
    )
)

const recetaSeleccionada = computed(() =>
    props.recetas.find(r =>
        r.id === Number(preparar.receta_id)
    )
)

watch(panel, () => {
    buscarReceta.value = ''
    buscarMedicamento.value = ''
})

watch(() => preparar.receta_id, () => {
    buscarMedicamento.value = ''
})

watch(() => preparar.medicamento_id, () => {
    preparar.cantidad = 1
})

function cambiarCantidad(delta) {
    if (!saldo.value) return

    preparar.cantidad = Math.max(
        1,
        Math.min(
            saldo.value,
            (Number(preparar.cantidad) || 1) + delta
        )
    )
}

const puedeGuardar = computed(() => {
    if (formulario.value.processing) return false

    if (panel.value === 'crear') {
        return !!crear.nombre.trim() &&
            !!crear.servicio.trim()
    }

    if (panel.value === 'preparar') {
        return !!preparar.carro_id &&
            !!preparar.receta_id &&
            !!preparar.medicamento_id &&
            !!preparar.horario &&
            Number.isInteger(Number(preparar.cantidad)) &&
            preparar.cantidad >= 1 &&
            preparar.cantidad <= saldo.value
    }

    if (panel.value === 'cancelar') {
        return !!cierre.motivo.trim()
    }

    return cierre.alergias_revisadas
})

import TablaModulo from '@/Components/TablaModulo.vue'
import FichaDetalle from '@/Components/FichaDetalle.vue'
import AccionesTabla from '@/Components/AccionesTabla.vue'

const detalleUnidosis = ref(null)
const paginaUnidosis = ref(1)
const filasUnidosis = ref(10)

const totalPaginasUnidosis = computed(() =>
    Math.max(1, Math.ceil(
        visibles.value.length / filasUnidosis.value
    ))
)

const preparacionesPaginadas = computed(() =>
    visibles.value.slice(
        (paginaUnidosis.value - 1) * filasUnidosis.value,
        paginaUnidosis.value * filasUnidosis.value
    )
)

watch([busqueda, filtro, filasUnidosis], () => {
    paginaUnidosis.value = 1
})

watch(totalPaginasUnidosis, total => {
    paginaUnidosis.value = Math.min(
        paginaUnidosis.value, total
    )
})


const serviciosAsistenciales = [
    'Sala de procedimientos',
    'Sala de observación',
    'Servicio de urgencia',
    'SAPU',
    'SAR',
    'Enfermería',
    'Vacunatorio',
    'Sala de curaciones',
    'Sala de tratamiento',
    'Medicina general',
    'Atención infantil',
    'Atención del adulto',
    'Atención del adulto mayor',
    'Salud mental',
    'Atención maternal',
    'Atención domiciliaria',
    'Servicio odontológico',
    'Sector rojo',
    'Sector azul',
    'Sector verde',
    'Sector amarillo',
]

const otroServicio = ref(false)

watch(panel, () => {
    otroServicio.value = !!crear.servicio &&
        !serviciosAsistenciales.includes(crear.servicio)
})

function seleccionarServicio(event) {
    const valor = event.target.value

    otroServicio.value = valor === '__otro__'
    crear.servicio = otroServicio.value ? '' : valor
}


const pendientesUnidosis = computed(() => {
    const pendientes = []

    if (panel.value === 'crear') {
        if (!crear.nombre.trim())
            pendientes.push('Ingresa el nombre del carro.')

        if (!crear.servicio.trim())
            pendientes.push('Selecciona el servicio asistencial.')
    }

    if (panel.value === 'preparar') {
        if (!preparar.carro_id)
            pendientes.push('Selecciona un carro activo.')

        if (!recetaSeleccionada.value)
            pendientes.push('Selecciona una receta vigente.')

        if (!medicamentoSeleccionado.value)
            pendientes.push('Selecciona un medicamento.')

        if (medicamentoSeleccionado.value &&
            (!Number.isInteger(Number(preparar.cantidad)) ||
             Number(preparar.cantidad) < 1 ||
             Number(preparar.cantidad) > saldo.value))
            pendientes.push('Ingresa una cantidad entera dentro del saldo disponible.')

        if (!preparar.horario)
            pendientes.push('Ingresa la fecha y hora programada.')
    }

    if (panel.value === 'cancelar' && !cierre.motivo.trim())
        pendientes.push('Ingresa el motivo de cancelación.')

    if (['validar', 'entregar'].includes(panel.value) &&
        !cierre.alergias_revisadas)
        pendientes.push('Confirma la revisión de antecedentes de alergias.')

    return pendientes
})


const fechaProgramada = ref('')
const horaProgramada = ref('')
const minutoProgramado = ref('')
const periodoProgramado = ref('')

const horasProgramacion = Array.from(
    { length: 12 },
    (_, i) => String(i + 1).padStart(2, '0')
)

const minutosProgramacion = Array.from(
    { length: 60 },
    (_, i) => String(i).padStart(2, '0')
)

watch(panel, () => {
    fechaProgramada.value = ''
    horaProgramada.value = ''
    minutoProgramado.value = ''
    periodoProgramado.value = ''
})

watch([
    fechaProgramada,
    horaProgramada,
    minutoProgramado,
    periodoProgramado
], () => {
    if (
        !fechaProgramada.value ||
        !horaProgramada.value ||
        minutoProgramado.value === '' ||
        !periodoProgramado.value
    ) {
        preparar.horario = ''
        return
    }

    const hora24 =
        Number(horaProgramada.value) % 12 +
        (periodoProgramado.value === 'PM' ? 12 : 0)

    preparar.horario =
        fechaProgramada.value + 'T' +
        String(hora24).padStart(2, '0') + ':' +
        minutoProgramado.value

    preparar.clearErrors('horario')
})

</script>
<template>
<Head title="Carro unidosis" />
<FarmaLayout titulo="Carro unidosis" subtitulo="Farmacia asistencial">
<section class="uni">

<EncabezadoModulo
    titulo="Carros unidosis"
    descripcion="Gestiona la preparación individual, validación farmacéutica y trazabilidad de medicamentos."
    icono="M4 7h16v13H4z M8 7V3h8v4 M12 10v7 M9 13.5h6"
    seccion="Carros clínicos"
    variante="bento"
/>

<div class="uni-acciones">
    <button
        v-if="crearPermitido"
        class="secondary"
        @click="abrir('crear')"
    >
        + Nuevo carro
    </button>

    <button @click="abrir('preparar')">
        + Preparar unidosis
    </button>
</div>



<div class="stats">
    <IndicadorModulo
        titulo="Carros registrados"
        :valor="carros.length"
        tipo="primary"
        descripcion="Carros clínicos registrados"
        icono="M4 7h16v13H4z M8 7V3h8v4"
    />

    <IndicadorModulo
        titulo="Preparadas"
        :valor="preparaciones.filter(p => p.estado === 'preparada').length"
        tipo="warning"
        descripcion="Pendientes de validación"
        icono="M12 8v4l3 2 M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18"
    />

    <IndicadorModulo
        titulo="Validadas"
        :valor="preparaciones.filter(p => p.estado === 'validada').length"
        tipo="neutral"
        descripcion="Pendientes de entrega"
        icono="M5 3h14v18H5z M8 12l3 3 5-6"
    />

    <IndicadorModulo
        titulo="Entregadas"
        :valor="preparaciones.filter(p => p.estado === 'entregada').length"
        tipo="success"
        descripcion="Dispensaciones registradas"
        icono="M5 12l4 4L19 6"
    />

    <IndicadorModulo
        titulo="Canceladas"
        :valor="preparaciones.filter(p => p.estado === 'cancelada').length"
        tipo="danger"
        descripcion="Preparaciones canceladas"
        icono="M6 6l12 12 M18 6L6 18"
    />
</div>

<p class="muted">Indicadores de las últimas 100 preparaciones.</p>

    <div class="uni-panel">
        <div class="uni-panel-header">
            <div class="uni-icono">
                <svg viewBox="0 0 24 24">
                    <path d="M4 7h16v13H4z M8 7V3h8v4"/>
                </svg>
            </div>
            <div>
                <h2>Carros disponibles</h2>
                <p>Unidades clínicas registradas en CESFAM.</p>
            </div>
        </div>

<div class="uni-tabla-contenido">

    <TablaModulo
        etiqueta="Carros disponibles"
        ancho-minimo="480px"
    >
        <thead>
            <tr>
                <th>Carro unidosis</th>
                <th>Servicio asistencial</th>
                <th>Estado</th>
            </tr>
        </thead>

        <tbody>
            <tr v-for="c in carros" :key="c.id">

                <td>
                    <strong>{{ c.nombre }}</strong>
                </td>

                <td>{{ c.servicio }}</td>

                <td>
                    <span
                        class="pill"
                        :class="c.estado === 'activo' && c.activo
                            ? 'entregada' : 'cancelada'"
                    >
                        {{
                            c.estado === 'activo' && c.activo
                                ? 'Activo' : c.estado
                        }}
                    </span>
                </td>

            </tr>

            <tr v-if="!carros.length">
                <td colspan="3" class="uni-tabla-vacia">
                    No hay carros unidosis registrados.
                </td>
            </tr>

        </tbody>

    </TablaModulo>

</div>


    </div>

    <div class="uni-panel">
        <div class="uni-panel-header">
            <div class="uni-icono">
                <svg viewBox="0 0 24 24">
                    <path d="M5 3h14v18H5z M8 8h8 M8 12h8 M8 16h5"/>
                </svg>
            </div>
            <div>
                <h2>Preparaciones unidosis</h2>
                <p>Seguimiento de reservas, validaciones y entregas.</p>
            </div>
        </div>


<div class="uni-tabla-contenido">

    <div class="uni-filtros-tabla">

        <label>
            Buscar preparación

            <input
                v-model="busqueda"
                placeholder="Paciente, receta o carro"
                autocomplete="off"
            >
        </label>

        <label>
            Estado

            <select v-model="filtro">
                <option value="todos">
                    Todos los estados
                </option>

                <option
                    v-for="(label,key) in estados"
                    :key="key"
                    :value="key"
                >
                    {{ label }}
                </option>
            </select>
        </label>

        <button
            type="button"
            class="secondary"
            @click="busqueda = ''; filtro = 'todos'"
        >
            Limpiar
        </button>

    </div>

    <TablaModulo
        etiqueta="Preparaciones unidosis"
        ancho-minimo="760px"
    >

        <thead>
            <tr>
                <th>Paciente y receta</th>
                <th>Carro</th>
                <th>Medicamentos</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>

        <tbody>

            <tr
                v-for="p in preparacionesPaginadas"
                :key="p.id"
            >
                <td>
                    <strong>{{ p.paciente }}</strong>

                    <small class="uni-segunda-linea">
                        {{ p.receta }}
                    </small>

                    <small class="uni-segunda-linea">
                        Preparación #{{ p.id }}
                    </small>
                </td>

                <td>{{ p.carro }}</td>

                <td>
                    <div
                        v-for="d in p.detalles"
                        :key="d.id"
                        class="uni-medicamento-linea"
                    >
                        <strong>{{ d.medicamento }}</strong>

                        <small class="uni-segunda-linea">
                            {{ d.cantidad }} unidades
                        </small>
                    </div>
                </td>

                <td>
                    <span class="pill" :class="p.estado">
                        {{ estados[p.estado] ?? p.estado }}
                    </span>
                </td>

                <td>

                    <AccionesTabla
                        ver
                        @ver="detalleUnidosis = p"
                    />

                    <div
                        v-if="farmaceutico"
                        class="uni-acciones-fila"
                    >
                        <button
                            v-if="p.estado === 'preparada'"
                            type="button"
                            title="Validar preparación"
                            aria-label="Validar preparación"
                            class="uni-accion-icono uni-accion-exito"
                            @click="abrir('validar', p)"
                        >
                            <svg viewBox="0 0 24 24">
                                <path d="M5 12l4 4L19 6"/>
                            </svg>
                        </button>

                        <button
                            v-if="p.estado === 'validada'"
                            type="button"
                            title="Registrar entrega"
                            aria-label="Registrar entrega"
                            class="uni-accion-icono uni-accion-exito"
                            @click="abrir('entregar', p)"
                        >
                            <svg viewBox="0 0 24 24">
                                <path d="M4 5h16v14H4z M4 10h16 M9 14l2 2 4-4"/>
                            </svg>
                        </button>

                        <button
                            v-if="['preparada','validada'].includes(p.estado)"
                            type="button"
                            title="Cancelar preparación"
                            aria-label="Cancelar preparación"
                            class="uni-accion-icono uni-accion-peligro"
                            @click="abrir('cancelar', p)"
                        >
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M8 8l8 8 M16 8l-8 8"/>
                            </svg>
                        </button>

                    </div>

                </td>

            </tr>

            <tr v-if="!visibles.length">
                <td colspan="5" class="uni-tabla-vacia">
                    No hay preparaciones para mostrar.
                </td>
            </tr>

        </tbody>

    </TablaModulo>

    <div class="uni-paginacion">

        <span>
            {{ visibles.length }} registros
        </span>

        <label>
            Mostrar

            <select v-model.number="filasUnidosis">
                <option :value="10">10</option>
                <option :value="20">20</option>
                <option :value="50">50</option>
            </select>
        </label>

        <div class="uni-paginas">

            <button
                type="button"
                class="secondary"
                :disabled="paginaUnidosis <= 1"
                @click="paginaUnidosis--"
            >
                ‹
            </button>

            <strong>
                {{ paginaUnidosis }} / {{ totalPaginasUnidosis }}
            </strong>

            <button
                type="button"
                class="secondary"
                :disabled="paginaUnidosis >= totalPaginasUnidosis"
                @click="paginaUnidosis++"
            >
                ›
            </button>

        </div>

    </div>

</div>

</div>


<FichaDetalle
    :abierto="!!detalleUnidosis"
    titulo="Detalle de preparación unidosis"
    descripcion="Información y trazabilidad de los medicamentos."
    :codigo="detalleUnidosis
        ? 'UNI-' + String(detalleUnidosis.id).padStart(6,'0')
        : ''"
    ancho="900px"
    @cerrar="detalleUnidosis = null"
>

    <div v-if="detalleUnidosis">

        <div class="uni-ficha">

            <div>
                <small>Paciente</small>
                <strong>{{ detalleUnidosis.paciente }}</strong>
            </div>

            <div>
                <small>Receta médica</small>
                <strong>{{ detalleUnidosis.receta }}</strong>
            </div>

            <div>
                <small>Carro unidosis</small>
                <strong>{{ detalleUnidosis.carro }}</strong>
            </div>

            <div>
                <small>Estado</small>

                <span
                    class="pill"
                    :class="detalleUnidosis.estado"
                >
                    {{ estados[detalleUnidosis.estado] }}
                </span>
            </div>

            <div v-if="detalleUnidosis.dispensacion_id">
                <small>Dispensación asociada</small>
                <strong>#{{ detalleUnidosis.dispensacion_id }}</strong>
            </div>

        </div>

        <div
            v-for="d in detalleUnidosis.detalles"
            :key="d.id"
            class="uni-detalle-medicamento"
        >

            <h3>{{ d.medicamento }}</h3>

            <div class="uni-ficha">

                <div>
                    <small>Lote</small>
                    <strong>{{ d.lote }}</strong>
                </div>

                <div>
                    <small>Cantidad</small>
                    <strong>{{ d.cantidad }} unidades</strong>
                </div>

                <div>
                    <small>Horario programado (Chile)</small>
                    <strong>{{ d.horario }}</strong>
                </div>

            </div>

            <h4 class="uni-historial-titulo">
                Historial de movimientos
            </h4>

            <TablaModulo
                etiqueta="Historial de movimientos"
                ancho-minimo="600px"
            >

                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Movimiento</th>
                        <th>Unidades</th>
                        <th>Responsable</th>
                    </tr>
                </thead>

                <tbody>

                    <tr v-for="m in d.movimientos" :key="m.id">

                        <td>{{ m.fecha }}</td>

                        <td>
                            <strong>{{ tipos[m.tipo] ?? m.tipo }}</strong>

                            <small class="uni-segunda-linea">
                                {{ m.motivo }}
                            </small>
                        </td>

                        <td>{{ m.cantidad }}</td>

                        <td>
                            {{ m.usuario_nombre || `Usuario ${m.usuario}` }}
                        </td>

                    </tr>

                    <tr v-if="!d.movimientos?.length">
                        <td colspan="4" class="uni-tabla-vacia">
                            Sin movimientos registrados.
                        </td>
                    </tr>

                </tbody>

            </TablaModulo>

        </div>

    </div>

</FichaDetalle>

<div v-if="panel" class="overlay">

    <section
        class="dialog"
        role="dialog"
        aria-modal="true"
        :aria-label="titulosFormulario[panel]"
    >

        <FormularioIntegrado
            :titulo="titulosFormulario[panel]"
            :descripcion="descripcionesFormulario[panel]"
            icono="M9 5h6 M9 3h6v4H9z M7 5H5v16h14V5h-2 M8 12h8 M8 16h8"
            :procesando="formulario.processing"
            mostrar-cerrar
            @cerrar="!formulario.processing && (panel='')"
        >

            <form
                class="uni-formulario"
                @submit.prevent="puedeGuardar && guardar()"
            >

                <!-- REGISTRAR CARRO -->

                <template v-if="panel === 'crear'">

                    <FormularioSeccion
                        titulo="Identificación del carro"
                        descripcion="Datos principales de la unidad clínica."
                        icono="M4 7h16v13H4z M8 7V3h8v4"
                    >
                        <div class="uni-form-grid">

                            <label>
                                Nombre del carro *

                                <input
                                    v-model="crear.nombre"
                                    placeholder="Ej. Carro unidosis 01"
                                    maxlength="100"
                                    required
                                >
                            </label>

                            <label>
                                Servicio asistencial *


<select
    :value="otroServicio ? '__otro__' : crear.servicio"
    @change="seleccionarServicio"
    required
>
    <option value="" disabled>
        Seleccionar servicio asistencial
    </option>

    <option
        v-for="servicio in serviciosAsistenciales"
        :key="servicio"
        :value="servicio"
    >
        {{ servicio }}
    </option>

    <option value="__otro__">
        Otro servicio
    </option>
</select>

<template v-if="otroServicio">
    <span>Especificar servicio asistencial *</span>

    <input
        v-model="crear.servicio"
        placeholder="Ingrese el nombre del servicio"
        maxlength="150"
        autocomplete="off"
        required
    >
</template>

                            </label>

                        </div>
                    </FormularioSeccion>

                    <FormularioSeccion
                        titulo="Información adicional"
                        descripcion="Observaciones relevantes del carro."
                        icono="M5 3h14v18H5z M8 8h8 M8 12h8"
                    >
                        <label>
                            Observaciones

                            <textarea
                                v-model="crear.observaciones"
                                placeholder="Información adicional (opcional)"
                                maxlength="1000"
                            />
                        </label>
                    </FormularioSeccion>

                </template>

                <!-- PREPARAR UNIDOSIS -->

                <template v-else-if="panel === 'preparar'">

                    <FormularioSeccion
                        titulo="Unidad clínica"
                        descripcion="Selecciona el carro que recibirá la preparación."
                        icono="M4 7h16v13H4z M8 7V3h8v4"
                    >

                        <label>
                            Carro unidosis *

                            <select
                                v-model="preparar.carro_id"
                                required
                            >
                                <option value="" disabled>
                                    Seleccionar carro
                                </option>

                                <option
                                    v-for="c in carros.filter(c =>
                                        c.estado === 'activo' && c.activo
                                    )"
                                    :key="c.id"
                                    :value="c.id"
                                >
                                    {{ c.nombre }} · {{ c.servicio }}
                                </option>
                            </select>
                        </label>

                        <AlertaModulo
                            v-if="!carros.some(c =>
                                c.estado === 'activo' && c.activo
                            )"
                            tipo="warning"
                            mensaje="No hay carros activos. Debes registrar un carro antes de preparar unidosis."
                        />

                    </FormularioSeccion>

                    <FormularioSeccion
                        titulo="Paciente y receta"
                        descripcion="Localiza una receta vigente con saldo disponible."
                        icono="M5 3h14v18H5z M8 8h8 M8 12h8 M8 16h5"
                    >
    <div v-if="!recetaSeleccionada" class="uni-buscador">

        <label>
            Buscar paciente o receta *

            <input
                :value="buscarReceta"
                @input="actualizarBusquedaReceta"
                placeholder="RUT, nombre o código de receta"
                autocomplete="off"
            >
        </label>

        <small class="uni-ayuda">
            Ingresa el RUT o nombre del paciente para encontrar
            sus recetas vigentes con saldo disponible.
        </small>

        <div
            v-if="recetasFiltradas.length"
            class="uni-resultados"
        >
            <button
                v-for="r in recetasFiltradas"
                :key="r.id"
                type="button"
                class="uni-resultado"
                @click="seleccionarReceta(r)"
            >
                <span class="uni-resultado-icono">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 12a4 4 0 1 0 0-8a4 4 0 0 0 0 8 M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>
                    </svg>
                </span>

                <span class="uni-resultado-texto">
                    <strong>{{ r.paciente }}</strong>

                    <small>
                        {{ formatearRut(r.rut) || 'RUT no registrado' }}
                        · {{ r.codigo }}
                    </small>

                    <small class="uni-texto-exito">
                        Vigente · Saldo disponible
                    </small>
                </span>

                <span>›</span>
            </button>
        </div>

        <AlertaModulo
            v-if="buscarReceta.trim() && !recetasFiltradas.length"
            tipo="warning"
            mensaje="No se encontraron recetas vigentes con saldo disponible para esta búsqueda."
        />

        <AlertaModulo
            v-else-if="!recetas.length"
            tipo="warning"
            mensaje="No existen recetas disponibles para preparar unidosis."
        />

    </div>

    <div v-else class="uni-seleccion-confirmada">

        <div class="uni-seleccion-header">
            <strong>Paciente y receta seleccionados</strong>

            <button
                type="button"
                class="secondary"
                @click="cambiarReceta"
            >
                Cambiar
            </button>
        </div>

        <div class="uni-ficha">

            <div>
                <small>Nombre completo</small>
                <strong>{{ recetaSeleccionada.paciente }}</strong>
            </div>

            <div>
                <small>RUT</small>
                <strong>
                    {{ formatearRut(recetaSeleccionada.rut) || 'No registrado' }}
                </strong>
            </div>

            <div>
                <small>Código del paciente</small>
                <strong>
                    {{ recetaSeleccionada.codigo_paciente || 'No disponible' }}
                </strong>
            </div>

            <div>
                <small>Receta médica</small>
                <strong>{{ recetaSeleccionada.codigo }}</strong>
            </div>

        </div>

        <AlertaModulo
            tipo="success"
            mensaje="Receta vigente seleccionada correctamente."
        />

        <AlertaModulo
            tipo="warning"
            :mensaje="'Antecedentes de alergias: ' +
                (recetaSeleccionada.estado_alergias || 'Sin información') +
                '. ' +
                (recetaSeleccionada.alergias || 'Sin detalle registrado')"
        />

    </div>

</FormularioSeccion>

                    <FormularioSeccion
                        titulo="Medicamento y cantidad"
                        descripcion="Selecciona el medicamento indicado en la receta."
                        icono="M8 3h8v4H8z M6 7h12v14H6z M12 11v6 M9 14h6"
                    >


    <div class="uni-buscador">

        <template v-if="!medicamentoSeleccionado">

            <label>
                Buscar medicamento *

                <input
                    v-model="buscarMedicamento"
                    :disabled="!preparar.receta_id"
                    placeholder="Nombre del medicamento"
                    autocomplete="off"
                >
            </label>

            <small class="uni-ayuda">
                Solo se muestran medicamentos disponibles
                de la receta seleccionada.
            </small>

            <div
                v-if="preparar.receta_id && medicamentosFiltrados.length"
                class="uni-resultados"
            >
                <button
                    v-for="m in medicamentosFiltrados"
                    :key="m.id"
                    type="button"
                    class="uni-resultado"
                    @click="seleccionarMedicamento(m)"
                >
                    <span class="uni-resultado-icono">
                        <svg viewBox="0 0 24 24">
                            <path d="M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7"/>
                        </svg>
                    </span>

                    <span class="uni-resultado-texto">
                        <strong>{{ m.nombre }}</strong>

                        <small class="uni-texto-exito">
                            Saldo de receta: {{ m.disponible }} unidades
                        </small>
                    </span>

                    <span>›</span>
                </button>
            </div>

            <AlertaModulo
                v-if="preparar.receta_id && !medicamentosFiltrados.length"
                tipo="warning"
                mensaje="No se encontraron medicamentos disponibles."
            />

        </template>

        <div v-else class="uni-seleccion-confirmada">
            <div class="uni-seleccion-header">
                <div>
                    <strong>{{ medicamentoSeleccionado.nombre }}</strong>
                    <small class="uni-segunda-linea">
                        Saldo disponible: {{ saldo }} unidades
                    </small>
                </div>

                <button
                    type="button"
                    class="secondary"
                    @click="cambiarMedicamento"
                >
                    Cambiar
                </button>
            </div>
        </div>

    </div>

    <div class="uni-form-grid">

<label>
                                Cantidad de unidades *

                                <div class="uni-cantidad">

                                    <button
                                        type="button"
                                        :disabled="!saldo || preparar.cantidad <= 1"
                                        @click="cambiarCantidad(-1)"
                                        aria-label="Disminuir cantidad"
                                    >
                                        −
                                    </button>

                                    <input
                                        v-model.number="preparar.cantidad"
    :aria-invalid="!!preparar.medicamento_id &&
        (!Number.isInteger(Number(preparar.cantidad)) ||
         Number(preparar.cantidad) < 1 ||
         Number(preparar.cantidad) > saldo)"

                                        type="number"
                                        min="1"
                                        :max="saldo || undefined"
                                        :disabled="!saldo"
                                        required
                                    >

                                    <button
                                        type="button"
                                        :disabled="!saldo || preparar.cantidad >= saldo"
                                        @click="cambiarCantidad(1)"
                                        aria-label="Aumentar cantidad"
                                    >
                                        +
                                    </button>

                                </div>
                            </label>

                            <div
                                v-if="preparar.medicamento_id"
                                class="uni-saldo"
                            >
                                <small>Saldo disponible de receta</small>
                                <strong>{{ saldo }} unidades</strong>
                            </div>

                        </div>

                        <AlertaModulo
                            v-if="preparar.medicamento_id && preparar.cantidad > saldo"
                            tipo="danger"
                            mensaje="La cantidad supera el saldo disponible de la receta."
                        />

                    </FormularioSeccion>

                    <FormularioSeccion
                        titulo="Programación"
                        descripcion="Define la fecha y hora programada de la dosis."
                        icono="M4 5h16v16H4z M8 3v4 M16 3v4 M4 10h16 M12 13v4l3 1"
                    >
<div class="uni-programacion">

    <label>
        Fecha programada *

        <input
            v-model="fechaProgramada"
            type="date"
            required
        >
    </label>

    <div class="uni-horario-grid">

        <label>
            Hora *

            <select v-model="horaProgramada" required>
                <option value="" disabled>Hora</option>

                <option
                    v-for="h in horasProgramacion"
                    :key="h"
                    :value="h"
                >
                    {{ h }}
                </option>
            </select>
        </label>

        <label>
            Minutos *

            <select v-model="minutoProgramado" required>
                <option value="" disabled>Minutos</option>

                <option
                    v-for="m in minutosProgramacion"
                    :key="m"
                    :value="m"
                >
                    {{ m }}
                </option>
            </select>
        </label>

        <label>
            Período *

            <select v-model="periodoProgramado" required>
                <option value="" disabled>AM / PM</option>
                <option value="AM">AM</option>
                <option value="PM">PM</option>
            </select>
        </label>

    </div>

    <small class="uni-ayuda">
        AM: desde medianoche hasta antes del mediodía.
        PM: desde el mediodía hasta antes de medianoche.
    </small>

    <div
        v-if="preparar.horario"
        class="uni-horario-confirmado"
    >
        <span class="uni-horario-icono">
            <svg viewBox="0 0 24 24">
                <path d="M12 8v4l3 2 M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18"/>
            </svg>
        </span>

        <div>
            <small>Horario programado · Hora de Chile</small>

            <strong>
                {{ fechaProgramada.split('-').reverse().join('/') }}
                a las {{ horaProgramada }}:{{ minutoProgramado }}
                {{ periodoProgramado }}
            </strong>

            <small>
                Formato de 24 horas:
                {{ preparar.horario.split('T')[1] }}
            </small>
        </div>
    </div>

    <AlertaModulo
        v-else
        tipo="warning"
        mensaje="Completa la fecha, hora, minutos y período AM o PM."
    />

    <AlertaModulo
        v-if="preparar.errors.horario"
        tipo="danger"
        :mensaje="preparar.errors.horario"
    />

</div>

</FormularioSeccion>

                    <AlertaModulo
                        tipo="info"
                        mensaje="La preparación reserva unidades de la receta. La entrega requiere validación farmacéutica."
                    />

                </template>

                <!-- VALIDAR, ENTREGAR Y CANCELAR -->

                <template v-else-if="seleccion">

                    <FormularioSeccion
                        titulo="Identificación de la preparación"
                        descripcion="Información de la operación seleccionada."
                        icono="M5 3h14v18H5z M8 8h8 M8 12h8"
                    >

                        <div class="uni-ficha">

                            <div>
                                <small>Preparación</small>
                                <strong>#{{ seleccion.id }}</strong>
                            </div>

                            <div>
                                <small>Paciente</small>
                                <strong>{{ seleccion.paciente }}</strong>
                            </div>

                            <div>
                                <small>Receta</small>
                                <strong>{{ seleccion.receta }}</strong>
                            </div>

                            <div>
                                <small>Carro</small>
                                <strong>{{ seleccion.carro }}</strong>
                            </div>

                        </div>

                    </FormularioSeccion>

                    <FormularioSeccion
                        v-if="panel === 'cancelar'"
                        titulo="Motivo de cancelación"
                        descripcion="Justifica la devolución de las unidades."
                        icono="M6 6l12 12 M18 6L6 18"
                    >

                        <AlertaModulo
                            tipo="warning"
                            mensaje="Las unidades reservadas serán devueltas a bodega."
                        />

                        <label>
                            Motivo de cancelación *

                            <textarea
                                v-model="cierre.motivo"
                                placeholder="Describe el motivo..."
                                maxlength="255"
                                required
                            />
                        </label>

                    </FormularioSeccion>

                    <FormularioSeccion
                        v-else
                        titulo="Revisión de antecedentes"
                        descripcion="Verificación farmacéutica de la preparación."
                        icono="M12 3l8 3v6c0 5-8 9-8 9s-8-4-8-9V6z M8 12l3 3 5-6"
                    >

                        <AlertaModulo
                            tipo="warning"
                            :mensaje="'Estado de alergias: ' +
                                (seleccion.estado_alergias ?? 'Sin información') +
                                '. ' +
                                (seleccion.alergias ?? 'Sin detalle registrado')"
                        />

                        <p>
                            La revisión de antecedentes no equivale
                            a ausencia de alergias.
                        </p>

                        <label class="check">
                            <input
                                type="checkbox"
                                v-model="cierre.alergias_revisadas"
                                required
                            >

                            Confirmo la revisión de antecedentes
                            de alergias para esta simulación.
                        </label>

                        <AlertaModulo
                            v-if="panel === 'entregar'"
                            tipo="info"
                            mensaje="La entrega registra la dispensación simulada, no la administración al paciente."
                        />

                    </FormularioSeccion>

                </template>


<div
    v-if="pendientesUnidosis.length"
    class="uni-pendientes"
    role="status"
>
    <strong>Datos pendientes de completar</strong>

    <ul>
        <li
            v-for="mensaje in pendientesUnidosis"
            :key="mensaje"
        >
            {{ mensaje }}
        </li>
    </ul>
</div>

<AlertaModulo
    v-else-if="puedeGuardar && !Object.keys(formulario.errors).length"
    tipo="success"
    mensaje="Formulario listo para guardar."
/>

<!-- ERRORES Y ACCIONES -->

                <AlertaModulo
                    v-for="(error, key) in formulario.errors"
                    :key="key"
                    tipo="danger"
                    :mensaje="error"
                />

                <div class="actions uni-form-actions">

                    <button
                        type="button"
                        class="secondary"
                        :disabled="formulario.processing"
                        @click="panel = ''"
                    >
                        Cerrar
                    </button>

                    <button
                        type="submit"
                        :class="{
                            'uni-btn-danger': panel === 'cancelar'
                        }"
                        :disabled="!puedeGuardar"
                    >
                        {{
                            formulario.processing
                                ? 'Guardando…'
                                : botonesFormulario[panel]
                        }}
                    </button>

                </div>

            </form>

        </FormularioIntegrado>

    </section>

</div>

</section></FarmaLayout>
</template>
<style scoped>

.uni {
    width: 100%;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 20px;
    font-family: inherit;
    color: #1F2937;
}

.uni h2 {
    margin: 0;
    color: #111827;
    font-size: 18px;
    font-weight: 800;
}

.uni p {
    margin: 5px 0;
    color: #4B5563;
    font-size: 13px;
}

.uni-acciones,
.actions,
.toolbar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.uni-acciones,
.actions {
    justify-content: flex-end;
}

.toolbar {
    justify-content: space-between;
}

.uni button {
    min-height: 42px;
    padding: 11px 18px;
    border: 1px solid #594475;
    border-radius: 10px;
    background: #594475;
    color: white;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.uni button:hover {
    background: #49365F;
}

.uni button.secondary {
    background: white;
    color: #594475;
    border-color: #D8CBEA;
}

.uni button.secondary:hover {
    background: #F8F6FC;
}

.uni button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

/* Indicadores */

.stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

.muted {
    font-size: 12px;
}

/* Paneles institucionales */

.uni-panel {
    min-width: 0;
    overflow: hidden;
    background: white;
    border: 1px solid #E3D9F0;
    border-radius: 17px;
}

.uni-panel-header {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 22px;
    background: #EDE5F7;
}

.uni-icono {
    width: 44px;
    height: 44px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    border-radius: 11px;
    background: white;
    color: #594475;
}

.uni-icono svg {
    width: 23px;
    height: 23px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* Carros disponibles */

.cars {
    display: grid;
    grid-template-columns: repeat(
        auto-fit, minmax(min(220px, 100%), 1fr)
    );
    gap: 14px;
    padding: 20px;
}

.cars article {
    padding: 18px;
    background: white;
    border: 1px solid #E3D9F0;
    border-radius: 14px;
}

.cars article > strong {
    color: #111827;
    font-size: 16px;
    font-weight: 700;
}

/* Preparaciones */

.uni-filtros {
    padding: 20px;
}

.uni-filtros input {
    flex: 1 1 280px;
    min-width: 0;
}

.uni-filtros select {
    flex: 0 1 220px;
}

.prep {
    margin: 0 20px 16px;
    padding: 18px;
    background: white;
    border: 1px solid #E3D9F0;
    border-radius: 14px;
}

.prep > .toolbar {
    padding-bottom: 14px;
}

.prep strong {
    color: #111827;
    font-weight: 700;
}

.detail {
    padding: 14px 0;
    border-top: 1px solid #E9E2F2;
}

.movement {
    padding: 10px 12px;
    margin-top: 6px;
    border-radius: 8px;
    background: #F8F6FC;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.uni summary {
    padding: 8px 0;
    color: #594475;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

/* Estados */

.pill {
    display: inline-flex;
    align-items: center;
    width: fit-content;
    padding: 6px 12px;
    border-radius: 20px;
    background: #EDE5F7;
    color: #594475;
    font-size: 12px;
    font-weight: 700;
}

.pill.preparada {
    background: #FFF1DF;
    color: #9A5B12;
}

.pill.validada {
    background: #EDE5F7;
    color: #594475;
}

.pill.entregada {
    background: #DCFCE7;
    color: #166534;
}

.pill.cancelada {
    background: #FEE2E2;
    color: #991B1B;
}

/* Formularios */

.uni input:not([type="checkbox"]),
.uni select,
.uni textarea {
    box-sizing: border-box;
    min-height: 44px;
    max-width: 100%;
    padding: 11px 13px;
    border: 1px solid #D8CBEA;
    border-radius: 12px;
    background: white;
    color: #1F2937;
    font-family: inherit;
    font-size: 14px;
}

.uni textarea {
    min-height: 90px;
    resize: vertical;
}

.uni input[type="checkbox"] {
    accent-color: #594475;
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

.notice {
    padding: 14px;
    border: 1px solid #E3D9F0;
    border-radius: 10px;
    background: #F8F6FC;
}

.uni-panel > .notice {
    margin: 0 20px 20px;
}

.overlay {
    position: fixed;
    inset: 0;
    z-index: 1000;
    display: grid;
    place-items: center;
    padding: 16px;
    background: #11182780;
}

.dialog {
    box-sizing: border-box;
    width: min(640px, 100%);
    max-height: calc(100dvh - 32px);
    overflow: auto;
    padding: 24px;
    background: white;
    border: 1px solid #E3D9F0;
    border-radius: 18px;
    overscroll-behavior: contain;
}

.dialog h2 {
    margin-bottom: 20px;
    padding: 18px;
    border-radius: 14px;
    background: #EDE5F7;
}

.dialog label {
    display: grid;
    gap: 7px;
    margin: 16px 0;
    color: #111827;
    font-size: 14px;
    font-weight: 600;
}

.dialog label > input:not([type="checkbox"]),
.dialog label > select,
.dialog label > textarea {
    width: 100%;
    min-width: 0;
}

.dialog .check {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px;
    border: 1px solid #E3D9F0;
    border-radius: 12px;
    background: #F8F6FC;
}

.dialog .actions {
    margin-top: 22px;
    padding-top: 18px;
    border-top: 1px solid #E3D9F0;
}

.uni .error {
    padding: 10px 12px;
    border-radius: 8px;
    background: #FEE2E2;
    color: #991B1B;
}

.uni :focus-visible {
    outline: 2px solid #8570B5;
    outline-offset: 2px;
}

/* Responsividad */

@media (max-width: 1250px) {
    .stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {
    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .uni-filtros select {
        flex: 1 1 100%;
    }

    .uni-acciones button {
        flex: 1;
    }

    .prep {
        margin-inline: 12px;
    }

    .cars,
    .uni-filtros {
        padding: 14px;
    }

    .dialog {
        padding: 16px;
    }
}

@media (max-width: 420px) {
    .stats {
        grid-template-columns: 1fr;
    }
}


.dialog {
    box-sizing: border-box;
    width: min(900px, 100%);
    max-height: calc(100dvh - 32px);
    overflow-y: auto;
    padding: 0;
    background: white;
    border: 1px solid #E3D9F0;
    border-radius: 18px;
    overscroll-behavior: contain;
}

.uni-formulario {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.uni-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.uni-formulario label {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
    margin: 0;
    color: #111827;
    font-size: 14px;
    font-weight: 600;
}

.uni-formulario input:not([type="checkbox"]),
.uni-formulario select,
.uni-formulario textarea {
    width: 100%;
    min-width: 0;
    border-radius: 14px;
}

.uni-formulario input:disabled,
.uni-formulario select:disabled {
    background: #F3F4F6;
    cursor: not-allowed;
}

.uni-ficha {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-top: 14px;
    padding: 16px;
    border: 1px solid #E3D9F0;
    border-radius: 12px;
    background: #F8F6FC;
}

.uni-ficha small,
.uni-saldo small {
    display: block;
    color: #4B5563;
    font-size: 12px;
    margin-bottom: 6px;
}

.uni-ficha strong {
    display: block;
    color: #111827;
    font-size: 14px;
    overflow-wrap: anywhere;
}

.uni-saldo {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 12px 16px;
    border-radius: 12px;
    background: #EDE5F7;
}

.uni-saldo strong {
    color: #594475;
    font-size: 20px;
    font-weight: 800;
}

.uni-cantidad {
    display: grid;
    grid-template-columns: 44px minmax(0, 1fr) 44px;
    gap: 8px;
}

.uni-cantidad button {
    padding: 0;
    background: #EDE5F7;
    border-color: #E3D9F0;
    color: #594475;
    font-size: 21px;
}

.uni-cantidad button:hover {
    background: #D8CBEA;
}

.uni-cantidad input {
    text-align: center;
    appearance: textfield;
}

.uni-cantidad input::-webkit-inner-spin-button,
.uni-cantidad input::-webkit-outer-spin-button {
    appearance: none;
    margin: 0;
}

.uni-formulario .check {
    display: flex;
    flex-direction: row;
    align-items: flex-start;
    gap: 12px;
    padding: 15px;
    margin-top: 12px;
    border: 1px solid #E3D9F0;
    border-radius: 12px;
    background: #F8F6FC;
}

.uni-form-actions {
    padding-top: 18px;
    border-top: 1px solid #E3D9F0;
}

.uni button.uni-btn-danger {
    background: #B91C1C;
    border-color: #B91C1C;
    color: white;
}

.uni button.uni-btn-danger:hover {
    background: #991B1B;
}

@media (max-width: 650px) {
    .uni-form-grid,
    .uni-ficha {
        grid-template-columns: 1fr;
    }

    .uni-form-actions button {
        flex: 1;
    }
}


/* Tablas institucionales de Unidosis */

.uni-tabla-contenido {
    padding: 20px;
    min-width: 0;
}

.uni-filtros-tabla {
    display: grid;
    grid-template-columns: minmax(0,2fr) minmax(0,1fr) auto;
    align-items: end;
    gap: 14px;
    margin-bottom: 20px;
}

.uni-filtros-tabla label {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
    font-size: 13px;
    font-weight: 600;
    color: #111827;
}

.uni-filtros-tabla input,
.uni-filtros-tabla select {
    width: 100%;
    min-width: 0;
}

.uni-tabla-contenido :deep(th),
.uni-detalle-medicamento :deep(th) {
    background: #EDE5F7;
    color: #111827;
    font-weight: 700;
}

.uni-tabla-contenido :deep(td),
.uni-detalle-medicamento :deep(td) {
    padding: 15px;
    white-space: normal;
    overflow-wrap: anywhere;
    vertical-align: middle;
}

.uni-segunda-linea {
    display: block;
    margin-top: 5px;
    color: #4B5563;
    font-size: 12px;
    line-height: 1.5;
    white-space: pre-line;
}

.uni-medicamento-linea + .uni-medicamento-linea {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #E3D9F0;
}

.uni-tabla-contenido :deep(.uni-tabla-vacia),
.uni-detalle-medicamento :deep(.uni-tabla-vacia) {
    padding: 36px 16px;
    text-align: center;
    color: #6B7280;
    background: white;
}

.uni-acciones-fila {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    margin-top: 6px;
}

.uni button.uni-accion-icono {
    width: 34px;
    height: 34px;
    min-height: 34px;
    padding: 7px;
    border: 0;
    border-radius: 9px;
}

.uni button.uni-accion-exito {
    background: #DCFCE7;
    color: #166534;
}

.uni button.uni-accion-peligro {
    background: #FEE2E2;
    color: #991B1B;
}

.uni-accion-icono svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.uni-paginacion {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-top: 18px;
    font-size: 13px;
    color: #4B5563;
}

.uni-paginacion label,
.uni-paginas {
    display: flex;
    align-items: center;
    gap: 10px;
}

.uni-paginacion select {
    width: 75px;
    min-height: 36px;
    padding: 6px;
}

.uni-paginas button {
    min-width: 36px;
    min-height: 36px;
    padding: 6px 12px;
}

.uni-detalle-medicamento {
    margin-top: 20px;
    padding: 18px;
    border: 1px solid #E3D9F0;
    border-radius: 14px;
}

.uni-detalle-medicamento h3 {
    font-size: 16px;
    font-weight: 700;
    color: #111827;
}

.uni-historial-titulo {
    margin: 20px 0 12px;
    font-size: 14px;
    font-weight: 700;
}

.uni {
    padding-bottom: 32px;
}

@media (max-width: 650px) {
    .uni-filtros-tabla {
        grid-template-columns: 1fr;
    }

    .uni-tabla-contenido {
        padding: 14px;
    }
}


/* Busqueda y validaciones unidosis */

.uni-buscador {
    display: grid;
    gap: 12px;
    min-width: 0;
    margin-bottom: 16px;
}

.uni-ayuda {
    color: #4B5563;
    font-size: 12px;
}

.uni-resultados {
    display: grid;
    gap: 8px;
    max-height: 320px;
    overflow-y: auto;
}

.uni-formulario button.uni-resultado {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 13px;
    background: #FFFFFF;
    color: #111827;
    border: 1px solid #DDD4EB;
    border-radius: 13px;
    text-align: left;
    white-space: normal;
}

.uni-formulario button.uni-resultado:hover {
    background: #F8F6FC;
    border-color: #8570B5;
}

.uni-resultado-icono {
    display: grid;
    place-items: center;
    flex: 0 0 40px;
    height: 40px;
    background: #EDE5F7;
    color: #594475;
    border-radius: 11px;
}

.uni-resultado-icono svg {
    width: 21px;
    height: 21px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.uni-resultado-texto {
    flex: 1;
    min-width: 0;
    display: grid;
    gap: 5px;
    overflow-wrap: anywhere;
}

.uni-resultado-texto small {
    font-size: 12px;
    color: #4B5563;
}

.uni-resultado-texto .uni-texto-exito {
    color: #166534;
}

.uni-seleccion-confirmada {
    display: grid;
    gap: 12px;
    padding: 16px;
    background: #F8F6FC;
    border: 1px solid #DDD4EB;
    border-radius: 14px;
    min-width: 0;
}

.uni-seleccion-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.uni-pendientes {
    padding: 16px;
    background: #FFF7ED;
    color: #9A3412;
    border: 1px solid #FED7AA;
    border-radius: 14px;
    font-size: 13px;
    line-height: 1.7;
}

.uni-pendientes ul {
    list-style: disc;
    padding-left: 20px;
    margin-top: 8px;
}

.uni-formulario [aria-invalid="true"] {
    border-color: #DC2626 !important;
    background: #FEF2F2 !important;
}


/* Programacion de unidosis */

.uni-programacion {
    display: grid;
    gap: 16px;
    width: 100%;
    min-width: 0;
}

.uni-horario-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.uni-horario-grid label {
    min-width: 0;
}

.uni-horario-grid select {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.uni-horario-confirmado {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    background: #F8F6FC;
    border: 1px solid #DDD4EB;
    border-radius: 14px;
}

.uni-horario-confirmado > div {
    display: grid;
    gap: 6px;
    min-width: 0;
}

.uni-horario-confirmado strong {
    color: #111827;
    font-size: 15px;
}

.uni-horario-confirmado small {
    color: #4B5563;
    font-size: 12px;
}

.uni-horario-icono {
    display: grid;
    place-items: center;
    flex: 0 0 42px;
    height: 42px;
    background: #FFFFFF;
    color: #594475;
    border-radius: 12px;
}

.uni-horario-icono svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

@media (max-width: 480px) {
    .uni-horario-grid {
        gap: 8px;
    }
}

</style>
