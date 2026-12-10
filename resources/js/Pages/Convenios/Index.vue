<script setup>
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'


import { computed, ref } from 'vue'
import { Head, useForm, usePage, router } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'

const props = defineProps({
    convenios: {
        type: Array,
        default: () => [],
    },
    pacientes: {
        type: Array,
        default: () => [],
    },
})

const page = usePage()

const mostrarFormulario = ref(false)
const editando = ref(null)
const busqueda = ref('')
const filtroTipo = ref('')
const filtroEstado = ref('')
const seleccionado = ref(null)
const mensaje = ref('')

const tipos = {
    comercial: 'Convenio comercial',
    isapre: 'Isapre',
    seguro_complementario: 'Seguro complementario',
}


const iconos = {
    comercial: 'M3 7l4-4 5 4 5-4 4 4-4 5-5 6-9-9z M7 10l5 5 M12 7l-3 3 3 3 3-3',
    isapre: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M12 8v8 M8 12h8',
    seguro_complementario: 'M20 5a5 5 0 0 0-8 2 5 5 0 0 0-8-2c-5 5 3 12 8 16 5-4 13-11 8-16z M3 12h5l2-4 3 8 2-4h6',
    vigente: 'M12 2l8 4v6c0 5-4 8-8 10-4-2-8-5-8-10V6z M8 12l3 3 5-6',
    buscar: 'M21 21l-6-6 M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0z',
    editar: 'M12 20h9 M16 3l5 5-12 12H4v-5z M14 5l5 5',
    pacientes: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M19 8v6 M16 11h6',
    estado: 'M12 2v10 M7 5a9 9 0 1 0 10 0',
    carpeta: 'M3 6h7l2 3h9v11H3z M3 6V4h7l2 2',
    mas: 'M12 5v14 M5 12h14',
    cerrar: 'M6 6l12 12 M18 6L6 18',
    calendario: 'M3 5h18v16H3z M7 2v6 M17 2v6 M3 10h18',
    info: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z M12 11v6 M12 7h.01',
}

const clavesIndicadores = [
    'comercial',
    'isapre',
    'seguro_complementario',
    'vigente',
]

const pestanas = [
    { clave: '', nombre: 'Todos los beneficios' },
    { clave: 'comercial', nombre: 'Convenios' },
    { clave: 'isapre', nombre: 'Isapres' },
    { clave: 'seguro_complementario', nombre: 'Seguros complementarios' },
]

function contarTipo(tipo) {
    return tipo
        ? props.convenios.filter(c => c.tipo === tipo).length
        : props.convenios.length
}

function porcentajeVisual(valor) {
    return new Intl.NumberFormat('es-CL', {
        maximumFractionDigits: 2,
    }).format(Number(valor) || 0)
}

function hoyChile() {
    const partes = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'America/Santiago',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(new Date())

    const obtener = tipo =>
        partes.find(p => p.type === tipo)?.value

    return `${obtener('year')}-${obtener('month')}-${obtener('day')}`
}

const form = useForm({
    nombre: '',
    institucion: '',
    tipo: 'comercial',
    porcentaje: '',
    fecha_inicio: hoyChile(),
    fecha_termino: '',
    descripcion: '',
})

const afiliacion = useForm({
    paciente_id: '',
    numero_afiliacion: '',
    fecha_inicio: hoyChile(),
    fecha_termino: '',
})

const indicadores = computed(() => [
    {
        nombre: 'Convenios comerciales',
        valor: props.convenios.filter(
            c => c.tipo === 'comercial'
        ).length,
    },
    {
        nombre: 'Isapres',
        valor: props.convenios.filter(
            c => c.tipo === 'isapre'
        ).length,
    },
    {
        nombre: 'Seguros complementarios',
        valor: props.convenios.filter(
            c => c.tipo === 'seguro_complementario'
        ).length,
    },
    {
        nombre: 'Beneficios vigentes',
        valor: props.convenios.filter(
            c => c.vigente
        ).length,
    },
])

function normalizar(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

const filtrados = computed(() => {
    const texto = normalizar(busqueda.value)

    return props.convenios.filter(c => {
        const coincide = normalizar([
            c.codigo_interno,
            c.nombre,
            c.institucion,
            tipos[c.tipo],
        ].join(' ')).includes(texto)

        return coincide
            && (!filtroTipo.value || c.tipo === filtroTipo.value)
            && (
                !filtroEstado.value
                || estado(c) === filtroEstado.value
            )
    })
})

const convenioActual = computed(() =>
    props.convenios.find(
        c => c.id === seleccionado.value
    ) || null
)

const pacientesDisponibles = computed(() => {
    const asociados = new Set(
        (convenioActual.value?.pacientes || [])
            .map(p => p.id)
    )

    return props.pacientes.filter(
        p => !asociados.has(p.id)
    )
})

function estado(c) {
    if (!c.activo) return 'Inactivo'
    if (c.vigente) return 'Vigente'
    if (c.fecha_inicio > hoyChile()) return 'Programado'
    return 'Vencido'
}

function fecha(valor) {
    if (!valor) return 'Sin término'

    const partes = String(valor).slice(0, 10).split('-')

    return partes.length === 3
        ? partes.reverse().join('/')
        : valor
}

function nuevo() {
    if (mostrarFormulario.value && !editando.value) {
        cerrar()
        return
    }

    form.reset()
    form.clearErrors()
    form.fecha_inicio = hoyChile()
    editando.value = null
    mostrarFormulario.value = true
}

function editar(c) {
    editando.value = c.id
    form.nombre = c.nombre
    form.institucion = c.institucion
    form.tipo = c.tipo
    form.porcentaje = c.porcentaje
    form.fecha_inicio = c.fecha_inicio
    form.fecha_termino = c.fecha_termino || ''
    form.descripcion = c.descripcion || ''
    form.clearErrors()
    mostrarFormulario.value = true
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

function cerrar() {
    mostrarFormulario.value = false
    editando.value = null
    form.reset()
    form.clearErrors()
}

function guardar() {
    const opciones = {
        preserveScroll: true,
        onSuccess: () => {
            mensaje.value = editando.value
                ? 'Beneficio actualizado correctamente.'
                : 'Beneficio registrado correctamente.'
            cerrar()
        },
    }

    if (editando.value) {
        form.put(`/convenios/${editando.value}`, opciones)
    } else {
        form.post('/convenios', opciones)
    }
}

function cambiarEstado(c) {
    const accion = c.activo ? 'desactivar' : 'activar'

    if (!window.confirm(
        `¿Deseas ${accion} el beneficio ${c.nombre}?`
    )) return

    router.patch(`/convenios/${c.id}/estado`, {
        activo: !c.activo,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            mensaje.value = 'Estado actualizado correctamente.'
        },
    })
}

function abrirPacientes(c) {
    if (seleccionado.value === c.id) {
        seleccionado.value = null
        return
    }

    seleccionado.value = c.id
    afiliacion.reset()
    afiliacion.clearErrors()

    afiliacion.fecha_inicio =
        c.fecha_inicio > hoyChile()
            ? c.fecha_inicio
            : hoyChile()

    afiliacion.fecha_termino = c.fecha_termino || ''
}

function asignarPaciente() {
    if (!convenioActual.value) return

    afiliacion.post(
        `/convenios/${convenioActual.value.id}/pacientes`,
        {
            preserveScroll: true,
            onSuccess: () => {
                afiliacion.paciente_id = ''
                afiliacion.numero_afiliacion = ''
                mensaje.value = 'Paciente asociado correctamente.'
            },
        }
    )
}

function estadoPaciente(p) {
    const accion = p.pivot.activo
        ? 'desactivar'
        : 'activar'

    if (!window.confirm(
        `¿Deseas ${accion} esta afiliación?`
    )) return

    router.patch(
        `/convenios/${convenioActual.value.id}/pacientes/${p.id}/estado`,
        { activo: !p.pivot.activo },
        {
            preserveScroll: true,
            onSuccess: () => {
                mensaje.value = 'Afiliación actualizada.'
            },
        }
    )
}
</script>

<template>
    <Head title="Convenios y coberturas" />


<FarmaLayout
    :ocultar-encabezado="true"
    v-slot="{ modulos }"
    titulo="Convenios y coberturas"
    subtitulo="Administración de convenios, seguros y coberturas de pacientes."
>


    <div class="convenios-page">




<EncabezadoModulo
    titulo="Convenios y coberturas"
    descripcion="Administra los convenios comerciales, Isapres y seguros complementarios disponibles en la farmacia. Permite registrar beneficios, configurar porcentajes de cobertura, controlar su vigencia y gestionar las afiliaciones de pacientes para su aplicación en las operaciones de venta simuladas."
    icono="M12 21s-8-5-8-11a4 4 0 0 1 8-1 4 4 0 0 1 8 1c0 6-8 11-8 11Z"
    seccion="Gestión comercial"
    :modulos="modulos"
    :rutas="['/ventas', '/convenios']"
>
    <button
            type="button"
            class="boton-principal-convenios fc-registro-completo"
            :disabled="form.processing"
            :aria-expanded="mostrarFormulario"
            @click="nuevo"
        >
            <svg viewBox="0 0 24 24">
                <path :d="mostrarFormulario && !editando
                    ? iconos.cerrar : iconos.mas" />
            </svg>

            {{ mostrarFormulario && !editando
                ? 'Cerrar formulario'
                : 'Registrar beneficio' }}
        </button>
</EncabezadoModulo>






            <div v-if="mensaje" class="aviso exito">
                {{ mensaje }}
                <button
                    type="button"
                    @click="mensaje = ''"
                >Cerrar</button>
            </div>

            <div
                v-if="page.props.errors?.activo"
                class="aviso error"
            >
                {{ page.props.errors.activo }}
            </div>

            <section
                v-if="mostrarFormulario"
                class="panel formulario-unificado"
            >

<div class="encabezado-formulario">
    <div class="identidad-formulario">
        <div class="icono-formulario">
            <svg viewBox="0 0 24 24" class="icono-lineal">
                <path d="M9 5H5v16h14V5h-4M9 3h6v4H9zM12 10v7M8.5 13.5h7"/>
            </svg>
        </div>

        <div>
            <h2>{{ editando ? 'Editar beneficio' : 'Nuevo beneficio' }}</h2>
            <p>Completa los antecedentes del beneficio.</p>
        </div>
    </div>

    <span v-if="!editando" class="fecha-formulario">
        Registro: {{ new Date().toLocaleDateString('es-CL', {
            timeZone: 'America/Santiago',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        }).replace(/-/g, '/') }}
    </span>
</div>


                <form @submit.prevent="guardar">
                    <div class="form-grid">


<div class="titulo-formulario completo">
    <svg viewBox="0 0 24 24" class="icono-lineal">
        <path d="M3 21h18M5 21V3h14v18M9 7h1M14 7h1M9 11h1M14 11h1M10 21v-6h4v6"/>
    </svg> Información del beneficio
</div>


                        <div class="campo">
                            <label>Nombre del beneficio *</label>
                            <input
                                v-model="form.nombre"
                                required
                                maxlength="150"
                                placeholder="Ej. Convenio estudiantil"
                            />
                            <small class="error">
                                {{ form.errors.nombre }}
                            </small>
                        </div>

                        <div class="campo">
                            <label>Institución *</label>
                            <input
                                v-model="form.institucion"
                                required
                                maxlength="150"
                                placeholder="Institución asociada"
                            />
                            <small class="error">
                                {{ form.errors.institucion }}
                            </small>
                        </div>


<div class="titulo-formulario completo">
    <svg viewBox="0 0 24 24" class="icono-lineal">
        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM9 12l2 2 4-4"/>
    </svg> Configuración de cobertura
</div>


                        <div class="campo">
                            <label>Tipo de beneficio *</label>
                            <select
                                v-model="form.tipo"
                                :disabled="!!editando"
                                required
                            >
                                <option
                                    v-for="(nombre, clave) in tipos"
                                    :key="clave"
                                    :value="clave"
                                >
                                    {{ nombre }}
                                </option>
                            </select>
                            <small class="error">
                                {{ form.errors.tipo }}
                            </small>
                        </div>

                        <div class="campo">
                            <label>Porcentaje de beneficio (%) *</label>
                            <input
                                v-model="form.porcentaje"
                                type="number"
                                min="0.01"
                                max="100"
                                step="0.01"
                                required
                                placeholder="Ej. 20"
                            />
                            <small class="error">
                                {{ form.errors.porcentaje }}
                            </small>
                        </div>


<div class="titulo-formulario completo">
    <svg viewBox="0 0 24 24" class="icono-lineal">
        <path d="M3 5h18v16H3zM7 3v4M17 3v4M3 10h18M8 14h2M14 14h2"/>
    </svg> Vigencia y condiciones
</div>


                        <div class="campo">
                            <label>Fecha de inicio *</label>
                            <input
                                v-model="form.fecha_inicio"
                                type="date"
                                required
                            />
                            <small class="error">
                                {{ form.errors.fecha_inicio }}
                            </small>
                        </div>

                        <div class="campo">
                            <label>Fecha de término</label>
                            <input
                                v-model="form.fecha_termino"
                                type="date"
                                :min="form.fecha_inicio"
                            />
                            <small class="error">
                                {{ form.errors.fecha_termino }}
                            </small>
                        </div>

                        <div class="campo completo">
                            <label>Descripción</label>
                            <textarea
                                v-model="form.descripcion"
                                maxlength="2000"
                                rows="3"
                                placeholder="Condiciones del beneficio..."
                            />
                            <small class="error">
                                {{ form.errors.descripcion }}
                            </small>
                        </div>

                    </div>

                    <div class="acciones-form">
                        <button
                            type="button"
                            class="btn secundario"
                            @click="cerrar"
                        >
                            Cancelar
                        </button>

                        <button
                            type="submit"
                            class="btn primario"
                            :disabled="form.processing"
                        >
                            {{ form.processing
                                ? 'Guardando...'
                                : 'Guardar beneficio' }}
                        </button>
                    </div>
                </form>
            </section>


            <section class="indicadores">
                <article
                    v-for="(item, i) in indicadores"
                    :key="item.nombre"
                    class="indicador"
                    :data-tipo="clavesIndicadores[i]"
                >
                    <div class="indicador-superior">
                        <div class="icono-indicador">
                            <svg viewBox="0 0 24 24" class="svg-icono">
                                <path :d="iconos[clavesIndicadores[i]]" />
                            </svg>
                        </div>

                        <span class="indicador-etiqueta">
                            {{ i === 3 ? 'VIGENCIA' : 'BENEFICIOS' }}
                        </span>
                    </div>

                    <div class="indicador-datos">
                        <strong>{{ item.valor }}</strong>
                        <span>{{ item.nombre }}</span>
                    </div>

                    <div class="indicador-pie">
                        {{ i === 3
                            ? 'Habilitados y dentro de vigencia'
                            : 'Total de registros' }}
                    </div>
                </article>
            </section>



            <div class="aviso academico">
                <div class="icono-aviso">
                    <svg viewBox="0 0 24 24" class="svg-icono">
                        <path :d="iconos.vigente" />
                    </svg>
                </div>

                <div class="aviso-contenido">
                    <strong>Gestión centralizada de beneficios</strong>
                    <p>
                        Administra las coberturas y afiliaciones
                        desde un único módulo.
                        Todas las operaciones son simulaciones académicas.
                    </p>
                </div>

                <span class="etiqueta-academica">
                    USO ACADÉMICO
                </span>
            </div>



            <section class="panel directorio">
                <div class="directorio-cabecera">
                    <div>
                        <h2>Directorio de beneficios</h2>
                        <p>
                            Consulta y administra los beneficios registrados.
                        </p>
                    </div>

                    <span class="contador-registros">
                        {{ filtrados.length }} registros
                    </span>
                </div>

                <div class="pestanas" aria-label="Tipos de beneficios">
                    <button
                        v-for="tab in pestanas"
                        :key="tab.clave"
                        type="button"
                        class="pestana"
                        :class="{ activa: filtroTipo === tab.clave }"
                        :aria-pressed="filtroTipo === tab.clave"
                        @click="filtroTipo = tab.clave"
                    >
                        {{ tab.nombre }}
                        <span>{{ contarTipo(tab.clave) }}</span>
                    </button>
                </div>

                <div class="filtros">
                    <div class="buscador">
                        <svg viewBox="0 0 24 24" class="svg-icono">
                            <path :d="iconos.buscar" />
                        </svg>

                        <input
                            v-model="busqueda"
                            aria-label="Buscar beneficio"
                            placeholder="Buscar por código, beneficio o institución..."
                        />
                    </div>

                    <select
                        v-model="filtroEstado"
                        aria-label="Filtrar por estado"
                    >
                        <option value="">Todos los estados</option>
                        <option>Vigente</option>
                        <option>Programado</option>
                        <option>Vencido</option>
                        <option>Inactivo</option>
                    </select>

                    <button
                        class="btn secundario"
                        type="button"
                        @click="busqueda = ''; filtroTipo = ''; filtroEstado = ''"
                    >
                        Limpiar filtros
                    </button>
                </div>


                <div class="tabla-scroll">
                    <table class="tabla-beneficios">
                        <thead>
                            <tr>
                                <th>Beneficio e institución</th>
                                <th>Tipo de beneficio</th>
                                <th>Cobertura</th>
                                <th>Afiliados</th>
                                <th>Vigencia</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="c in filtrados" :key="c.id">
                                <td>
                                    <div class="identidad-beneficio">
                                        <div
                                            class="icono-beneficio"
                                            :data-tipo="c.tipo"
                                        >
                                            <svg viewBox="0 0 24 24" class="svg-icono">
                                                <path :d="iconos[c.tipo]" />
                                            </svg>
                                        </div>

                                        <div class="datos-beneficio">
                                            <span class="codigo">
                                                {{ c.codigo_interno }}
                                            </span>

                                            <strong>{{ c.nombre }}</strong>
                                            <small>{{ c.institucion }}</small>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span
                                        class="tipo-beneficio"
                                        :data-tipo="c.tipo"
                                    >
                                        {{ tipos[c.tipo] }}
                                    </span>
                                </td>

                                <td>
                                    <div class="cobertura">
                                        <strong>
                                            {{ porcentajeVisual(c.porcentaje) }}%
                                        </strong>

                                        <div
                                            class="barra-cobertura"
                                            role="progressbar"
                                            :aria-valuenow="Number(c.porcentaje)"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                            aria-label="Porcentaje de cobertura"
                                        >
                                            <span :style="{
                                                width: Math.min(100, Math.max(0, Number(c.porcentaje))) + '%'
                                            }"></span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="afiliados-link"
                                        @click="abrirPacientes(c)"
                                    >
                                        <svg viewBox="0 0 24 24" class="svg-icono">
                                            <path :d="iconos.pacientes" />
                                        </svg>

                                        {{ c.pacientes?.length || 0 }}
                                    </button>
                                </td>

                                <td>
                                    <div class="fechas-vigencia">
                                        <span>{{ fecha(c.fecha_inicio) }}</span>
                                        <small>{{ fecha(c.fecha_termino) }}</small>
                                    </div>
                                </td>

                                <td>
                                    <span
                                        class="estado"
                                        :class="estado(c).toLowerCase()"
                                    >
                                        <i></i>
                                        {{ estado(c) }}
                                    </span>
                                </td>

                                <td>
                                    <div class="acciones">
                                        <button
                                            type="button"
                                            class="btn-icono"
                                            title="Editar beneficio"
                                            aria-label="Editar beneficio"
                                            @click="editar(c)"
                                        >
                                            <svg viewBox="0 0 24 24" class="svg-icono">
                                                <path :d="iconos.editar" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            class="btn-icono"
                                            title="Gestionar afiliados"
                                            aria-label="Gestionar afiliados"
                                            @click="abrirPacientes(c)"
                                        >
                                            <svg viewBox="0 0 24 24" class="svg-icono">
                                                <path :d="iconos.pacientes" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            class="btn-icono"
                                            :class="{ desactivar: c.activo }"
                                            :title="c.activo ? 'Desactivar' : 'Activar'"
                                            :aria-label="c.activo ? 'Desactivar beneficio' : 'Activar beneficio'"
                                            @click="cambiarEstado(c)"
                                        >
                                            <svg viewBox="0 0 24 24" class="svg-icono">
                                                <path :d="iconos.estado" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="!filtrados.length">
                                <td colspan="7" class="vacio">
                                    <div class="estado-vacio">
                                        <div class="icono-vacio">
                                            <svg viewBox="0 0 24 24" class="svg-icono">
                                                <path :d="iconos.carpeta" />
                                            </svg>
                                        </div>

                                        <h3>
                                            {{ convenios.length
                                                ? 'No se encontraron resultados'
                                                : 'Aún no hay beneficios registrados' }}
                                        </h3>

                                        <p>
                                            {{ convenios.length
                                                ? 'Prueba con otros filtros de búsqueda.'
                                                : 'Registra tu primer convenio, Isapre o seguro complementario.' }}
                                        </p>

                                        <button
                                            v-if="!convenios.length && !mostrarFormulario"
                                            class="btn primario"
                                            type="button"
                                            @click="nuevo"
                                        >
                                            Registrar primer beneficio
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="directorio-pie">
                    Mostrando {{ filtrados.length }}
                    de {{ convenios.length }} beneficios registrados.
                </div>
            </section>


            <div
                v-if="convenioActual"
                class="modal-fondo"
                @click.self="seleccionado = null"
                @keydown.esc="seleccionado = null"
            >
            <section
                class="panel modal-afiliaciones"
                role="dialog"
                aria-modal="true"
                aria-label="Gestión de afiliaciones"
            >
                <div class="panel-titulo cabecera">
                    <div>
                        <div class="ruta-seccion">GESTIÓN DE AFILIACIONES</div>
                        <h2>Pacientes asociados</h2>
                        <p>
                            {{ convenioActual.codigo_interno }}
                            — {{ convenioActual.nombre }}
                        </p>
                    </div>

                    <button
                        class="btn secundario"
                        @click="seleccionado = null"
                        aria-label="Cerrar afiliaciones"
                    >
                        Cerrar
                    </button>
                </div>

                <div v-if="mensaje" class="aviso exito">{{ mensaje }}</div>
                <div v-if="page.props.errors?.activo" class="aviso error">{{ page.props.errors.activo }}</div>
                <form
                    v-if="convenioActual.activo"
                    class="formulario-afiliacion"
                    @submit.prevent="asignarPaciente"
                >
                    <div class="form-grid">


<div class="titulo-formulario completo">
    <svg viewBox="0 0 24 24" class="icono-lineal">
        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 3a4 4 0 100 8 4 4 0 000-8"/>
    </svg> Información del paciente
</div>
<div class="campo completo">
                            <label>Paciente *</label>
                            <select
                                v-model="afiliacion.paciente_id"
                                required
                            >
                                <option value="">
                                    Seleccionar paciente
                                </option>

                                <option
                                    v-for="p in pacientesDisponibles"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.nombres }} {{ p.apellidos }}
                                    — {{ p.rut || p.codigo_paciente }}
                                </option>
                            </select>
                            <small class="error">
                                {{ afiliacion.errors.paciente_id }}
                            </small>
                        </div>

                        <div class="campo completo">
                            <label>Número de afiliación</label>
                            <input
                                v-model="afiliacion.numero_afiliacion"
                                maxlength="100"
                                placeholder="Identificador ficticio"
                            />
                            <small class="error">
                                {{ afiliacion.errors.numero_afiliacion }}
                            </small>
                        </div>


<div class="titulo-formulario completo">
    <svg viewBox="0 0 24 24" class="icono-lineal">
        <path d="M3 5h18v16H3zM7 3v4M17 3v4M3 10h18"/>
    </svg> Vigencia de la afiliación
</div>
<div class="campo">
                            <label>Inicio de afiliación *</label>
                            <input
                                v-model="afiliacion.fecha_inicio"
                                type="date"
                                :min="convenioActual.fecha_inicio"
                                :max="convenioActual.fecha_termino || undefined"
                                required
                            />
                            <small class="error">
                                {{ afiliacion.errors.fecha_inicio }}
                            </small>
                        </div>

                        <div class="campo">
                            <label>Término de afiliación</label>
                            <input
                                v-model="afiliacion.fecha_termino"
                                type="date"
                                :min="afiliacion.fecha_inicio"
                                :max="convenioActual.fecha_termino || undefined"
                            />
                            <small class="error">
                                {{ afiliacion.errors.fecha_termino }}
                            </small>
                        </div>

                    </div>

                    <div class="acciones-form">
                        <button
                            class="btn primario"
                            type="submit"
                            :disabled="afiliacion.processing"
                        >
                            Asociar paciente
                        </button>
                    </div>
                </form>

                <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>RUT</th>
                                <th>Afiliación</th>
                                <th>Inicio</th>
                                <th>Término</th>
                                <th>Estado administrativo</th>
                                <th>Acción</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="p in convenioActual.pacientes"
                                :key="p.id"
                            >
                                <td>
                                    {{ p.nombres }} {{ p.apellidos }}
                                </td>
                                <td>{{ p.rut || 'No registrado' }}</td>
                                <td>
                                    {{ p.pivot.numero_afiliacion || '—' }}
                                </td>
                                <td>{{ fecha(p.pivot.fecha_inicio) }}</td>
                                <td>{{ fecha(p.pivot.fecha_termino) }}</td>
                                <td>
                                    {{ p.pivot.activo
                                        ? 'Activo'
                                        : 'Inactivo' }}
                                </td>
                                <td>
                                    <button
                                        class="btn pequeno"
                                        @click="estadoPaciente(p)"
                                    >
                                        {{ p.pivot.activo
                                            ? 'Desactivar'
                                            : 'Activar' }}
                                    </button>
                                </td>
                            </tr>

                            <tr
                                v-if="!convenioActual.pacientes?.length"
                            >
                                <td colspan="7" class="vacio">
                                    No hay pacientes asociados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            </div>


        </div>
    </FarmaLayout>
</template>

<style scoped>
/* FC-CONVENIOS-COMPACTO */

.convenios-page {
    --primary: var(--fc-primary, #285574);
    --accent: var(--fc-accent, #356B8C);
    --light: var(--fc-light, #E2EFF7);
    --border: var(--fc-border, #D7E6EF);

    display: flex;
    flex-direction: column;
    gap: 18px;
    color: #1E293B;
    font-family: Lato, sans-serif;
    font-size: calc(14px * var(--fc-font-scale, 1));
}

.cabecera {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

h1, h2, p {
    margin: 0;
}

h1 {
    color: var(--primary);
    font-size: calc(26px * var(--fc-font-scale, 1));
    font-weight: 800;
}

h2 {
    color: var(--primary);
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 700;
}

p {
    color: #64748B;
    margin-top: 5px;
}

.panel, .indicador {
    background: #FFFFFF;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 18px;
}

.panel-titulo {
    margin-bottom: 18px;
}

.indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.indicador {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-height: 105px;
    border-top: 3px solid var(--accent);
}

.indicador span {
    color: #64748B;
    font-weight: 600;
}

.indicador strong {
    color: var(--primary);
    font-size: calc(30px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.campo.completo {
    grid-column: 1 / -1;
}

label {
    color: var(--primary);
    font-weight: 700;
}

input, select, textarea {
    width: 100%;
    min-width: 0;
    border: 1px solid var(--border);
    border-radius: 3px;
    background: #FFFFFF;
    color: #1E293B;
    font: inherit;
    padding: 10px 12px;
    outline: none;
    box-sizing: border-box;
}

input, select {
    min-height: 42px;
}

input:focus, select:focus, textarea:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 2px var(--light);
}

textarea {
    resize: vertical;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 42px;
    border-radius: 5px;
    border: 1px solid var(--border);
    padding: 9px 16px;
    font: inherit;
    font-weight: 700;
    background: #FFFFFF;
    color: var(--primary);
    cursor: pointer;
}

.btn.primario {
    background: var(--accent);
    color: #FFFFFF;
    border-color: var(--accent);
}

.btn.principal {
    min-height: 50px;
    min-width: 210px;
}

.btn:hover {
    background: var(--light);
    color: var(--primary);
}

.btn.primario:hover {
    background: var(--primary);
    color: #FFFFFF;
}

.btn:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.btn.pequeno {
    min-height: 32px;
    padding: 6px 10px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    white-space: nowrap;
}

.acciones-form {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 18px;
    margin-top: 18px;
    border-top: 1px solid var(--border);
}

.acciones {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.filtros {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 12px;
    margin-bottom: 16px;
}

.tabla-scroll {
    width: 100%;
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 5px;
}

table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
    text-align: left;
}

th {
    padding: 13px;
    background: var(--light);
    color: var(--primary);
    font-weight: 700;
    white-space: nowrap;
}

td {
    padding: 13px;
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}

tbody tr:last-child td {
    border-bottom: 0;
}

tbody tr:hover {
    background: #F7FAFC;
}

.codigo {
    background: var(--light);
    color: var(--primary);
    padding: 5px 8px;
    border-radius: 4px;
    font-weight: 700;
    white-space: nowrap;
}

.estado {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 4px;
    font-weight: 700;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.vigente {
    background: #DCFCE7;
    color: #166534;
}

.programado {
    background: #E2EFF7;
    color: #285574;
}

.vencido {
    background: #FEF3C7;
    color: #92400E;
}

.inactivo {
    background: #F1F5F9;
    color: #64748B;
}

.aviso {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    padding: 14px 16px;
    border: 1px solid var(--border);
    border-radius: 6px;
}

.academico {
    background: var(--light);
    color: var(--primary);
}

.exito {
    background: #F0FDF4;
    color: #166534;
}

.exito button {
    margin-left: auto;
    cursor: pointer;
    font-weight: 700;
}

.error {
    color: #B91C1C;
}

small.error:empty {
    display: none;
}

.vacio {
    padding: 36px;
    text-align: center;
    color: #64748B;
}

@media (max-width: 1050px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .filtros {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 640px) {
    .form-grid, .indicadores {
        grid-template-columns: 1fr;
    }

    .btn.principal {
        width: 100%;
    }
}

/* FC-CONVENIOS-PROFESIONAL */

.convenios-page {
    gap: 20px;
    min-width: 0;
}

.svg-icono {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}

.ruta-seccion {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #52778D;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: 1.2px;
    margin-bottom: 9px;
}

.ruta-seccion span {
    color: #A0B7C6;
}

.cabecera h1 {
    font-size: calc(28px * var(--fc-font-scale, 1));
    letter-spacing: -.5px;
}

.cabecera p {
    margin-top: 7px;
}

.indicadores {
    gap: 15px;
}

.indicador {
    border: 1px solid var(--border);
    border-radius: 8px;
    min-height: 160px;
    padding: 16px;
    gap: 12px;
    box-shadow: 0 2px 6px #28557406;
}

.indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.icono-indicador,
.icono-beneficio {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #E2EFF7;
    color: #356B8C;
    border-radius: 6px;
    flex-shrink: 0;
}

.icono-indicador {
    width: 43px;
    height: 43px;
}

.icono-indicador .svg-icono {
    width: 24px;
    height: 24px;
}

[data-tipo="isapre"] .icono-indicador,
.icono-beneficio[data-tipo="isapre"],
.tipo-beneficio[data-tipo="isapre"] {
    background: #E5EEF8;
    color: #42658B;
}

[data-tipo="seguro_complementario"] .icono-indicador,
.icono-beneficio[data-tipo="seguro_complementario"],
.tipo-beneficio[data-tipo="seguro_complementario"] {
    background: #EDE8F7;
    color: #665579;
}

[data-tipo="vigente"] .icono-indicador {
    background: #E3F3E2;
    color: #427549;
}

.indicador .indicador-etiqueta {
    font-size: calc(9px * var(--fc-font-scale, 1));
    letter-spacing: .7px;
    color: #8494A5;
}

.indicador-datos {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.indicador-datos strong {
    font-size: calc(32px * var(--fc-font-scale, 1));
    line-height: 1.1;
}

.indicador-datos span {
    color: var(--primary);
    font-weight: 700;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.indicador-pie {
    border-top: 1px solid #EDF2F6;
    padding-top: 10px;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    margin-top: auto;
}

.academico {
    display: flex;
    flex-wrap: nowrap;
    gap: 14px;
    background: #EAF3F9;
    border: 1px solid #D7E6EF;
    border-left: 4px solid #91C0DA;
    padding: 16px;
}

.icono-aviso {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #D5E7F2;
    color: #356B8C;
    width: 44px;
    height: 44px;
    border-radius: 6px;
    flex-shrink: 0;
}

.icono-aviso .svg-icono {
    width: 25px;
    height: 25px;
}

.aviso-contenido {
    flex: 1;
}

.aviso-contenido p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #52778D;
    line-height: 1.5;
}

.etiqueta-academica {
    font-size: calc(9px * var(--fc-font-scale, 1));
    letter-spacing: .7px;
    font-weight: 800;
    border: 1px solid #B8D7E8;
    padding: 7px 10px;
    border-radius: 4px;
    white-space: nowrap;
}

.directorio {
    padding: 0;
    overflow: hidden;
    box-shadow: 0 2px 6px #28557406;
}

.directorio-cabecera {
    padding: 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.contador-registros {
    background: #EFF5F9;
    color: #52778D;
    border-radius: 4px;
    padding: 7px 12px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.pestanas {
    display: flex;
    gap: 22px;
    padding: 0 22px;
    border-bottom: 1px solid var(--border);
    overflow-x: auto;
}

.pestana {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border: 0;
    border-bottom: 3px solid transparent;
    padding: 13px 0;
    background: transparent;
    color: #64748B;
    font: inherit;
    font-weight: 600;
    font-size: calc(13px * var(--fc-font-scale, 1));
    white-space: nowrap;
    cursor: pointer;
}

.pestana span {
    background: #F0F3F6;
    color: #64748B;
    padding: 3px 7px;
    border-radius: 4px;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.pestana.activa {
    border-bottom-color: var(--accent);
    color: var(--primary);
    font-weight: 800;
}

.pestana.activa span {
    background: var(--light);
    color: var(--primary);
}

.directorio .filtros {
    padding: 18px 22px;
    margin: 0;
    grid-template-columns: minmax(220px, 1fr) 190px auto;
}

.buscador {
    position: relative;
    display: flex;
    align-items: center;
}

.buscador > svg {
    position: absolute;
    left: 12px;
    color: #7890A3;
    width: 18px;
    height: 18px;
    pointer-events: none;
}

.buscador input {
    padding-left: 40px;
}

.directorio .tabla-scroll {
    border-left: 0;
    border-right: 0;
    border-radius: 0;
}

.tabla-beneficios {
    min-width: 1080px;
}

.tabla-beneficios th {
    background: #EAF2F7;
    padding: 14px 16px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    letter-spacing: .3px;
}

.tabla-beneficios td {
    padding: 16px;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.identidad-beneficio {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 190px;
}

.icono-beneficio {
    width: 42px;
    height: 42px;
}

.datos-beneficio {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 5px;
}

.datos-beneficio strong {
    color: #244B68;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.datos-beneficio small {
    color: #64748B;
}

.datos-beneficio .codigo {
    padding: 3px 6px;
    font-size: calc(9px * var(--fc-font-scale, 1));
}

.tipo-beneficio {
    display: inline-block;
    padding: 6px 9px;
    border-radius: 4px;
    background: #E2EFF7;
    color: #356B8C;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.cobertura {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 80px;
}

.cobertura strong {
    color: var(--primary);
    font-size: calc(19px * var(--fc-font-scale, 1));
}

.barra-cobertura {
    height: 6px;
    background: #E8EFF4;
    border-radius: 3px;
    overflow: hidden;
}

.barra-cobertura span {
    display: block;
    height: 100%;
    background: #6B9FBD;
    border-radius: 3px;
}

.afiliados-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #F0F6FA;
    color: var(--primary);
    border: 1px solid var(--border);
    border-radius: 4px;
    padding: 7px 10px;
    cursor: pointer;
    font: inherit;
    font-weight: 700;
}

.afiliados-link .svg-icono {
    width: 16px;
    height: 16px;
}

.fechas-vigencia {
    display: flex;
    flex-direction: column;
    gap: 5px;
    white-space: nowrap;
}

.fechas-vigencia small {
    color: #64748B;
}

.estado {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.estado i {
    width: 6px;
    height: 6px;
    background: currentColor;
    border-radius: 50%;
}

.acciones {
    flex-wrap: nowrap;
}

.btn-icono {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border: 1px solid var(--border);
    background: #FFFFFF;
    color: #52778D;
    border-radius: 5px;
    cursor: pointer;
}

.btn-icono .svg-icono {
    width: 17px;
    height: 17px;
}

.btn-icono:hover,
.afiliados-link:hover {
    background: var(--light);
    color: var(--primary);
}

.btn-icono.desactivar {
    color: #A66565;
}

.btn-icono.desactivar:hover {
    background: #FCECEC;
    border-color: #EBCACA;
}

.estado-vacio {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 28px 15px;
}

.icono-vacio {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 76px;
    height: 76px;
    background: #EAF3F9;
    border: 1px solid #D7E6EF;
    border-radius: 10px;
    color: #729BB5;
    margin-bottom: 5px;
}

.icono-vacio .svg-icono {
    width: 38px;
    height: 38px;
}

.estado-vacio h3 {
    margin: 0;
    color: var(--primary);
    font-size: calc(17px * var(--fc-font-scale, 1));
}

.estado-vacio p {
    max-width: 420px;
    line-height: 1.6;
}

.estado-vacio .btn {
    margin-top: 8px;
}

.directorio-pie {
    padding: 15px 22px;
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.seccion-form {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    gap: 12px;
    background: #F0F6FA;
    border: 1px solid var(--border);
    border-radius: 5px;
    padding: 12px 14px;
    margin-top: 6px;
}

.seccion-form > span {
    background: #D5E7F2;
    color: var(--primary);
    font-weight: 800;
    border-radius: 4px;
    padding: 9px;
}

.seccion-form > div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.seccion-form strong {
    color: var(--primary);
}

.seccion-form small {
    color: #64748B;
}

.modal-fondo {
    position: fixed;
    inset: 0;
    background: rgba(36, 61, 82, .35);
    backdrop-filter: blur(3px);
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 24px;
    overflow-y: auto;
}

.modal-afiliaciones {
    width: min(1080px, 100%);
    max-height: 90vh;
    overflow-y: auto;
    padding: 24px;
    box-shadow: 0 16px 50px #244B6826;
    border-radius: 10px;
}

.modal-afiliaciones .panel-titulo {
    border-bottom: 1px solid var(--border);
    padding-bottom: 18px;
}

.modal-afiliaciones form {
    background: #F7FAFC;
    border: 1px solid var(--border);
    padding: 18px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.modal-afiliaciones .aviso {
    margin-bottom: 14px;
}

.modal-afiliaciones table {
    min-width: 780px;
}

button:focus-visible {
    outline: 2px solid var(--accent);
    outline-offset: 3px;
}

@media (max-width: 1100px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .directorio .filtros {
        grid-template-columns: minmax(0, 1fr) 170px;
    }

    .directorio .filtros > button {
        grid-column: 1 / -1;
    }

    .etiqueta-academica {
        display: none;
    }
}

@media (max-width: 640px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .indicador {
        padding: 12px;
    }

    .indicador-etiqueta {
        display: none;
    }

    .directorio .filtros {
        grid-template-columns: 1fr;
        padding: 14px;
    }

    .directorio-cabecera {
        padding: 16px;
    }

    .pestanas {
        padding: 0 16px;
    }

    .modal-fondo {
        padding: 10px;
    }

    .modal-afiliaciones {
        padding: 15px;
    }
}


/* FC-CONVENIOS-FORMULARIO-UNIFICADO */

.formulario-unificado {
    background: #FFFFFF;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    padding: 18px;
}

.encabezado-formulario {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding-bottom: 18px;
    margin-bottom: 16px;
    border-bottom: 1px solid var(--fc-border);
}

.identidad-formulario {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.icono-formulario {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--fc-light);
    color: var(--fc-primary);
    border-radius: 5px;
}

.icono-lineal {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.6;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.encabezado-formulario h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.encabezado-formulario p {
    margin: 4px 0 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748B;
}

.fecha-formulario {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
    background: var(--fc-light);
    border-radius: 5px;
    padding: 7px 11px;
    font-weight: 700;
    white-space: nowrap;
}

.titulo-formulario {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 11px 13px;
    margin: 8px 0 0;
    border-radius: 5px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.titulo-formulario:first-child {
    margin-top: 0;
}

.formulario-unificado .form-grid,
.formulario-afiliacion .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.formulario-unificado .campo,
.formulario-afiliacion .campo {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
    margin: 4px 0 8px;
}

.formulario-unificado .campo label,
.formulario-afiliacion .campo label {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: #334155;
}

.formulario-unificado input,
.formulario-unificado select,
.formulario-unificado textarea,
.formulario-afiliacion input,
.formulario-afiliacion select {
    width: 100%;
    min-width: 0;
    min-height: 40px;
    padding: 10px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: var(--fc-background);
    color: #334155;
    font-family: inherit;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 400;
    box-sizing: border-box;
}

.formulario-unificado input:focus,
.formulario-unificado select:focus,
.formulario-unificado textarea:focus,
.formulario-afiliacion input:focus,
.formulario-afiliacion select:focus {
    outline: 2px solid var(--fc-light);
    border-color: var(--fc-accent);
    box-shadow: none;
}

.formulario-unificado textarea {
    min-height: 95px;
    resize: vertical;
}

.formulario-unificado .error:empty,
.formulario-afiliacion .error:empty {
    display: none;
}

.formulario-unificado .acciones-form,
.formulario-afiliacion .acciones-form {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    border-top: 1px solid var(--fc-border);
    padding-top: 16px;
    margin-top: 18px;
}

.modal-afiliaciones .formulario-afiliacion {
    background: #FFFFFF;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 20px;
}

@media (max-width: 900px) {
    .formulario-unificado .form-grid,
    .formulario-afiliacion .form-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .formulario-unificado {
        padding: 13px;
    }

    .encabezado-formulario {
        align-items: flex-start;
    }

    .formulario-unificado .acciones-form .btn {
        flex: 1;
    }
}


/* FC-CONVENIOS-ENCABEZADO-UNIFICADO */

.boton-principal-convenios {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: auto;
    min-height: 50px;
    padding: 12px 22px;
    background: var(--fc-accent);
    color: #FFFFFF;
    border: none;
    border-radius: 8px;
    font-family: inherit;
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}

.boton-principal-convenios:hover {
    background: var(--fc-hover);
}

.boton-principal-convenios svg,
.beneficios-icono svg {
    width: 23px;
    height: 23px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}

.convenios-page {
    width: 100%;
    max-width: none;
    min-width: 0;
    margin: 0;
    padding: 0;
}

.panel-beneficios {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    margin-bottom: 20px;
}

.beneficios-icono {
    width: 54px;
    height: 54px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #FFFFFF;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 9px;
}

.beneficios-texto {
    min-width: 0;
}

.beneficios-etiqueta {
    display: block;
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
    margin-bottom: 10px;
}

.beneficios-texto h2 {
    margin: 0 0 8px;
    color: var(--fc-primary);
    font-size: calc(22px * var(--fc-font-scale, 1));
    font-weight: 700;
    line-height: 1.3;
}

.beneficios-texto p {
    margin: 0;
    color: #475569;
    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

@media (max-width: 900px) {
    .panel-beneficios {
        flex-direction: column;
        align-items: flex-start;
        padding: 16px;
        gap: 20px;
    }
}

.boton-principal-convenios {
    flex: 0 0 auto;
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


/* FC-CONVENIOS-DEFINITIVO */

.fc-encabezado-definitivo {
    position: relative;
    z-index: 10;
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
    width: 100%;
    padding: 24px 26px;
    box-sizing: border-box;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        #ffffff
    );
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    box-shadow: 0 4px 16px rgba(30, 41, 59, .035);
    overflow: visible;
}

.fc-entorno-modulo {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: 8px;
    padding: 8px 11px;
    background: #ffffff;
    border: 1px solid var(--fc-border);
    border-radius: 5px;
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: .5px;
}

.fc-entorno-modulo span {
    width: 7px;
    height: 7px;
    border-radius: 2px;
    background: var(--fc-accent);
}

.fc-titulo-modulo {
    display: flex;
    align-items: center;
    gap: 14px;
}

.fc-icono-modulo {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    background: #ffffff;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: var(--fc-primary);
}

.fc-icono-modulo svg {
    width: 25px !important;
    height: 25px !important;
    fill: none !important;
    stroke: currentColor !important;
    stroke-width: 1.7 !important;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-titulo-modulo h1 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(26px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.25;
}

.fc-descripcion-modulo {
    width: 100%;
    max-width: none;
    margin: 0;
    color: #526779;
    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.75;
}

.fc-acciones-modulo {
    width: 100%;
    padding-top: 18px;
    margin-top: 2px;
    border-top: 1px solid var(--fc-border);
}

.fc-acciones-modulo .fc-registro-completo {
    display: flex !important;
    justify-content: center !important;
    align-items: center !important;
    gap: 10px;
    width: 100% !important;
    max-width: none !important;
    min-height: 52px !important;
    margin: 0 !important;
    padding: 14px 20px;
    box-sizing: border-box;
    background: var(--fc-accent) !important;
    color: #ffffff !important;
    border: 0;
    border-radius: 6px;
    font-family: inherit;
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
    cursor: pointer;
    transition: background .18s ease;
}

.fc-acciones-modulo .fc-registro-completo:hover {
    background: var(--fc-hover) !important;
}

.fc-acciones-modulo .fc-registro-completo:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.fc-registro-completo svg {
    width: 21px !important;
    height: 21px !important;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* FORMULARIO INTEGRADO */

.convenios-page .formulario-unificado {
    width: 100%;
    max-width: none;
    box-sizing: border-box;
    background: #ffffff;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    animation: fc-desplegar-beneficio .22s ease-out;
}

.convenios-page .formulario-unificado
.encabezado-formulario {
    background: var(--fc-light);
    border-bottom: 1px solid var(--fc-border);
    border-radius: 8px 8px 0 0;
}

.convenios-page .formulario-unificado .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 22px;
}

.convenios-page .formulario-unificado .completo {
    grid-column: 1 / -1;
}

.convenios-page .formulario-unificado
.campo :is(input, select, textarea) {
    min-height: 44px;
    border-radius: 4px;
    box-sizing: border-box;
}

@keyframes fc-desplegar-beneficio {
    from {
        opacity: 0;
        transform: translateY(-7px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 650px) {
    .fc-encabezado-definitivo {
        padding: 18px;
        gap: 14px;
    }

    .fc-titulo-modulo h1 {
        font-size: calc(22px * var(--fc-font-scale, 1));
    }

    .convenios-page .formulario-unificado .form-grid {
        grid-template-columns: 1fr;
    }
}

@media (prefers-reduced-motion: reduce) {
    .convenios-page .formulario-unificado {
        animation: none;
    }
}

</style>
