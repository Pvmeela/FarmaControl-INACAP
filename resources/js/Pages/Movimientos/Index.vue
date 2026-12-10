<script setup>
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

import GraficosMovimientos from '@/Components/GraficosMovimientos.vue'



import { computed, ref, nextTick } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

const props = defineProps({
    movimientos: {
        type: Array,
        default: () => [],
    },
    medicamentos: {
        type: Array,
        default: () => [],
    },
})

const page = usePage()

// ESTADOS

const busqueda = ref('')
const filtroTipo = ref('todos')
const mostrarFormulario = ref(false)
const enviando = ref(false)
const formularioRef = ref(null)

// FORMULARIO

const form = useForm({
    medicamento_id: '',
    cantidad: '',
    motivo: '',
})

const mensajeExito = computed(() =>
    page.props.flash?.success ?? ''
)

const medicamentosDisponibles = computed(() =>
    props.medicamentos.filter(medicamento =>
        medicamento.nombre && medicamento.codigo
    )
)

// ICONOS

const iconos = {
    movimientos: 'M3 7h17 M16 3l4 4-4 4 M21 17H4 M8 13l-4 4 4 4',
    entrada: 'M12 3v14 M6 11l6 6 6-6 M4 17v4h16v-4',
    salida: 'M12 17V3 M6 9l6-6 6 6 M4 17v4h16v-4',
    agregar: 'M12 5v14 M5 12h14',
    cerrar: 'M6 6l12 12 M18 6L6 18',
    buscar: 'M16 16l5 5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
    check: 'M20 6L9 17l-5-5',
    inventario: 'M3 7l9-4 9 4v10l-9 4-9-4z M3 7l9 4 9-4 M12 11v10',
    medicamento: 'M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7',
    historial: 'M3 4v6h6 M3 10a9 9 0 1 1 1 8 M12 7v5l4 2',
    usuario: 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z M4 21v-2a8 8 0 0 1 16 0v2',
    informacion: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z M12 11v6 M12 7h.01',
    calendario: 'M3 5h18v16H3z M7 3v4 M17 3v4 M3 10h18',
    flecha: 'M4 12h16 M14 6l6 6-6 6',
}

// INDICADORES

const totalMovimientos = computed(() =>
    props.movimientos.length
)

const totalSalidas = computed(() =>
    props.movimientos
        .filter(movimiento =>
            movimiento.tipo === 'salida'
        )
        .reduce(
            (total, movimiento) =>
                total + Number(movimiento.cantidad || 0),
            0
        )
)

const totalEntradas = computed(() =>
    props.movimientos
        .filter(movimiento =>
            movimiento.tipo === 'entrada'
        )
        .reduce(
            (total, movimiento) =>
                total + Number(movimiento.cantidad || 0),
            0
        )
)

const indicadores = computed(() => [
    {
        titulo: 'Movimientos registrados',
        cantidad: totalMovimientos.value,
        descripcion: 'Total de operaciones registradas',
        icono: 'movimientos',
        color: 'principal',
        filtro: 'todos',
    },
    {
        titulo: 'Unidades retiradas',
        cantidad: totalSalidas.value,
        descripcion: 'Salidas de inventario registradas',
        icono: 'salida',
        color: 'naranja',
        filtro: 'salida',
    },
    {
        titulo: 'Unidades ingresadas',
        cantidad: totalEntradas.value,
        descripcion: 'Según el historial de movimientos',
        icono: 'entrada',
        color: 'verde',
        filtro: 'entrada',
    },
])

// BÚSQUEDA Y FILTROS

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

    const unidad = medicamento.unidad_contenido === 'capsulas'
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

const medicamentoSeleccionado = computed(() =>
    props.medicamentos.find(
        medicamento =>
            String(medicamento.id) ===
            String(form.medicamento_id)
    )
)

function normalizar(texto) {
    return String(texto ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

const movimientosFiltrados = computed(() => {
    const texto = normalizar(busqueda.value)

    return props.movimientos.filter(movimiento => {
        const medicamento = movimiento.lote?.medicamento
        const usuario = movimiento.usuario

        const coincideBusqueda = [
            movimiento.codigo_interno,
            medicamento?.nombre,
            medicamento?.codigo,
            textoPresentacion(medicamento),
            movimiento.lote?.codigo_interno,
            movimiento.lote?.numero_lote,
            movimiento.ubicacion?.nombre,
            movimiento.ubicacion?.codigo,
            movimiento.tipo,
            movimiento.motivo,
            usuario?.name,
        ].some(valor =>
            normalizar(valor).includes(texto)
        )

        const coincideTipo =
            filtroTipo.value === 'todos' ||
            movimiento.tipo === filtroTipo.value

        return coincideBusqueda && coincideTipo
    })
})

function limpiarFiltros() {
    busqueda.value = ''
    filtroTipo.value = 'todos'
}

function filtrarDesdeIndicador(tipo) {
    busqueda.value = ''
    filtroTipo.value = tipo
}

// FORMATO DE DATOS

function formatearFecha(fecha) {
    if (!fecha) return 'Sin registro'

    const fechaObj = new Date(fecha)

    if (Number.isNaN(fechaObj.getTime())) {
        return fecha
    }

    return fechaObj.toLocaleString('es-CL', {
        timeZone: 'America/Santiago',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

function formatearNumero(numero) {
    return Number(numero || 0).toLocaleString('es-CL')
}

function textoTipo(tipo) {
    if (tipo === 'entrada') return 'Entrada'
    if (tipo === 'salida') return 'Salida'

    return tipo || 'Sin tipo'
}

function claseTipo(tipo) {
    if (tipo === 'entrada') return 'estado-verde'
    if (tipo === 'salida') return 'estado-naranja'

    return 'estado-gris'
}

// FORMULARIO DESPLEGABLE

async function alternarFormulario() {
    if (enviando.value || form.processing) return

    mostrarFormulario.value = !mostrarFormulario.value

    if (mostrarFormulario.value) {
        await nextTick()

        formularioRef.value?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        })
    } else {
        form.clearErrors()
    }
}

function cerrarFormulario() {
    if (enviando.value || form.processing) return

    mostrarFormulario.value = false
    form.clearErrors()
}

// REGISTRAR SALIDA

function registrarSalida() {
    if (enviando.value || form.processing) return
    if (medicamentosDisponibles.value.length === 0) return

    enviando.value = true

    form.post('/movimientos', {
        preserveScroll: true,

        onSuccess: () => {
            form.reset()
            mostrarFormulario.value = false
        },

        onFinish: () => {
            enviando.value = false
        },
    })
}

// FC-MOVIMIENTOS-ANALITICA

const detalleMovimiento = ref(null)

const registrosEntrada = computed(() =>
    props.movimientos.filter(m => m.tipo === 'entrada').length
)

const registrosSalida = computed(() =>
    props.movimientos.filter(m => m.tipo === 'salida').length
)

const porcentajeEntradas = computed(() => {
    const total = registrosEntrada.value + registrosSalida.value

    return total
        ? Math.round(registrosEntrada.value / total * 100)
        : 0
})

const porcentajeSalidas = computed(() =>
    registrosEntrada.value + registrosSalida.value
        ? 100 - porcentajeEntradas.value
        : 0
)

const actividadSemanal = computed(() => {
    const zona = 'America/Santiago'

    const formato = new Intl.DateTimeFormat('en-CA', {
        timeZone: zona,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    })

    function claveFecha(fecha) {
        const partes = formato.formatToParts(fecha)

        return ['year', 'month', 'day']
            .map(tipo =>
                partes.find(p => p.type === tipo)?.value
            )
            .join('-')
    }

    const hoy = claveFecha(new Date())

    const dias = Array.from({ length: 7 }, (_, i) => {
        const fecha = new Date(hoy + 'T12:00:00Z')

        fecha.setUTCDate(fecha.getUTCDate() - (6 - i))

        return {
            fecha: fecha.toISOString().slice(0, 10),
            etiqueta: fecha.toLocaleDateString('es-CL', {
                timeZone: 'UTC',
                day: '2-digit',
                month: '2-digit',
            }),
            entradas: 0,
            salidas: 0,
        }
    })

    for (const movimiento of props.movimientos) {
        if (!movimiento.created_at) continue

        const fecha = new Date(movimiento.created_at)

        if (Number.isNaN(fecha.getTime())) continue

        const dia = dias.find(d =>
            d.fecha === claveFecha(fecha)
        )

        if (!dia) continue

        if (movimiento.tipo === 'entrada') {
            dia.entradas += Number(movimiento.cantidad || 0)
        }

        if (movimiento.tipo === 'salida') {
            dia.salidas += Number(movimiento.cantidad || 0)
        }
    }

    return dias
})

const maximoActividad = computed(() =>
    Math.max(
        1,
        ...actividadSemanal.value.flatMap(dia =>
            [dia.entradas, dia.salidas]
        )
    )
)

function alturaBarra(valor) {
    return valor / maximoActividad.value * 120
}

async function verDetalleMovimiento(movimiento) {
    detalleMovimiento.value =
        detalleMovimiento.value?.id === movimiento.id
            ? null
            : movimiento

    if (detalleMovimiento.value) {
        await nextTick()

        document.getElementById('mov-detalle')
            ?.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest',
            })
    }
}

</script>

<template>
    <Head title="Movimientos de inventario | FarmaControl" />

    <FarmaLayout v-slot="{ modulos }" :ocultar-encabezado="true"
        titulo="Movimientos"
        subtitulo="Control de entradas, salidas y trazabilidad de medicamentos por lote."
    >


        <div class="modulo-movimientos">



<EncabezadoModulo
    titulo="Movimientos"
    descripcion="Gestiona y consulta las entradas y salidas de medicamentos. Permite registrar retiros mediante el método FEFO, verificar las variaciones de existencias por lote y ubicación, e identificar los responsables de cada operación."
    icono="M3 7h18l-4-4M21 7l-4 4M21 17H3l4-4M3 17l4 4"
    seccion="Logística e inventario"
    :modulos="modulos"
    :rutas="['/lotes', '/movimientos', '/transferencias', '/reposicion-stock']"
>
    <button
                type="button"
                class="boton-principal"
                :disabled="enviando || form.processing"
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
                        ? 'Cerrar formulario'
                        : 'Registrar salida'
                }}
            </button>
</EncabezadoModulo>
<div class="fc-registro-integrado">
<Transition name="mov-desplegar">

    <section
        v-if="mostrarFormulario"
        class="tarjeta mov-formulario-integrado"
    >

        <header class="mov-formulario-header">

            <div class="mov-banner-icono">
                <svg viewBox="0 0 24 24">
                    <path :d="iconos.salida"/>
                </svg>
            </div>

            <div class="mov-formulario-titulo">
                <h2>Registrar salida de inventario</h2>
                <p>
                    Selecciona el medicamento y especifica
                    las unidades a retirar.
                </p>
            </div>

            <button
                type="button"
                class="mov-cerrar"
                aria-label="Cerrar formulario"
                :disabled="enviando || form.processing"
                @click="cerrarFormulario"
            >
                <svg viewBox="0 0 24 24">
                    <path d="M6 15l6-6 6 6"/>
                </svg>
            </button>

        </header>


        <div
            ref="formularioRef"
            class="modulo-movimientos mov-modal-interior"
        >
            <form
                        class="formulario"
                        @submit.prevent="registrarSalida"
                    >
                        <h3 class="titulo-grupo"><svg class="fc-icono-tematico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5zM8 8h8M8 12h8M8 16h5"/></svg>
                            Información de la salida
                        </h3>

                        <div class="campos-grid">

                            <!-- MEDICAMENTO -->

                            <div class="campo">
                                <label for="medicamento">
                                    Medicamento
                                    <span class="obligatorio">*</span>
                                </label>

                                <select
                                    id="medicamento"
                                    v-model="form.medicamento_id"
                                    required
                                    :class="{
                                        'input-error':
                                            form.errors.medicamento_id
                                    }"
                                >
                                    <option value="">
                                        Selecciona un medicamento
                                    </option>

                                    <option
                                        v-for="medicamento in medicamentosDisponibles"
                                        :key="medicamento.id"
                                        :value="medicamento.id"
                                    >
                                        {{ medicamento.nombre }}
                                        {{ textoPresentacion(medicamento)
                                            ? ' · ' + textoPresentacion(medicamento)
                                            : '' }}
                                        —
                                        {{ medicamento.codigo }}
                                    </option>
                                </select>

                                <div
                                    v-if="medicamentoSeleccionado"
                                    class="detalle-medicamento"
                                >
                                    <strong>
                                        {{ medicamentoSeleccionado.nombre }}
                                    </strong>

                                    <span>
                                        {{ textoPresentacion(medicamentoSeleccionado) }}
                                    </span>
                                </div>

                                <small>
                                    Medicamento que será retirado
                                    del inventario.
                                </small>

                                <p
                                    v-if="form.errors.medicamento_id"
                                    class="error"
                                >
                                    {{ form.errors.medicamento_id }}
                                </p>
                            </div>

                            <!-- CANTIDAD -->

                            <div class="campo">
                                <label for="cantidad">
                                    Cantidad a retirar
                                    <span class="obligatorio">*</span>
                                </label>

                                <input
                                    id="cantidad"
                                    v-model="form.cantidad"
                                    type="number"
                                    min="1"
                                    step="1"
                                    required
                                    placeholder="Ej: 5"
                                    :class="{
                                        'input-error':
                                            form.errors.cantidad
                                    }"
                                />

                                <small>
                                    Ingresa una cantidad entera
                                    mayor que cero.

                                    <template
                                        v-if="textoContenido(medicamentoSeleccionado)"
                                    >
                                        Contenido por unidad:
                                        {{ textoContenido(medicamentoSeleccionado) }}.
                                    </template>
                                </small>

                                <p
                                    v-if="form.errors.cantidad"
                                    class="error"
                                >
                                    {{ form.errors.cantidad }}
                                </p>
                            </div>

                            <!-- MOTIVO -->

                            <div class="campo campo-completo">
                                <label for="motivo">
                                    Motivo de la salida
                                    <span class="obligatorio">*</span>
                                </label>

                                <textarea
                                    id="motivo"
                                    v-model="form.motivo"
                                    maxlength="255"
                                    rows="3"
                                    required
                                    placeholder="Ej: Salida de prueba académica"
                                    :class="{
                                        'input-error':
                                            form.errors.motivo
                                    }"
                                ></textarea>

                                <div class="detalle-campo">
                                    <small>
                                        Describe el motivo del retiro
                                        para mantener la trazabilidad.
                                    </small>

                                    <small>
                                        {{ form.motivo.length }}/255
                                    </small>
                                </div>

                                <p
                                    v-if="form.errors.motivo"
                                    class="error"
                                >
                                    {{ form.errors.motivo }}
                                </p>
                            </div>
                        </div>

                        <!-- INFORMACIÓN FEFO -->

                        <div class="aviso-formulario">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.informacion" />
                            </svg>

                            <div>
                                <strong>Validación automática de stock</strong>

                                <p>
                                    No se retirarán unidades de lotes
                                    vencidos. Si la cantidad solicitada
                                    supera el stock utilizable,
                                    la operación será rechazada.
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="medicamentosDisponibles.length === 0"
                            class="aviso-sin-medicamentos"
                        >
                            No hay medicamentos disponibles
                            para registrar una salida.
                        </div>

                        <div class="formulario-inferior">
                            <span>* Campos obligatorios</span>

                            <div class="acciones-formulario">
                                <button
                                    type="button"
                                    class="boton-secundario"
                                    :disabled="enviando || form.processing"
                                    @click="cerrarFormulario"
                                >
                                    Cancelar
                                </button>

                                <button
                                    type="submit"
                                    class="boton-principal"
                                    :disabled="
                                        form.processing ||
                                        enviando ||
                                        medicamentosDisponibles.length === 0
                                    "
                                >
                                    <svg viewBox="0 0 24 24">
                                        <path :d="iconos.salida" />
                                    </svg>

                                    {{
                                        form.processing || enviando
                                            ? 'Registrando salida...'
                                            : 'Registrar salida'
                                    }}
                                </button>
                            </div>
                        </div>
                    </form>
        </div>


    </section>

</Transition>
</div>







            <!-- MENSAJE DE ÉXITO -->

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
                </div>
            </Transition>

            <!-- INDICADORES -->

            <section class="indicadores">
                <button
                    v-for="indicador in indicadores"
                    :key="indicador.titulo"
                    type="button"
                    class="tarjeta-indicador"
                    :class="{
                        seleccionado:
                            filtroTipo === indicador.filtro &&
                            indicador.filtro !== 'todos'
                    }"
                    :aria-pressed="filtroTipo === indicador.filtro"
                    @click="filtrarDesdeIndicador(indicador.filtro)"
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

                    <strong
                        class="cantidad"
                        :class="indicador.color"
                    >
                        {{ formatearNumero(indicador.cantidad) }}
                    </strong>

                    <p>{{ indicador.descripcion }}</p>

                    <div class="indicador-inferior">
                        <span>Consultar movimientos</span>

                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.flecha" />
                        </svg>
                    </div>
                </button>
            </section>


<GraficosMovimientos :movimientos="props.movimientos" />

<!-- PANEL FEFO -->

    <section class="panel-fefo mov-panel-fefo">
        <div class="fefo-icono">
            <svg viewBox="0 0 24 24">
                <path :d="iconos.inventario"/>
            </svg>
        </div>

        <div class="fefo-texto">
            <h2>Control de salidas mediante FEFO</h2>
            <p>
                El sistema prioriza los lotes vigentes con fecha
                de vencimiento más próxima para realizar las salidas
                de inventario.
            </p>
        </div>

        <Link href="/lotes" class="boton-fefo">
            Consultar inventario
            <svg viewBox="0 0 24 24">
                <path d="M5 12h14M13 6l6 6-6 6"/>
            </svg>
        </Link>
    </section>




            <!-- FORMULARIO -->





            <!-- HISTORIAL -->

            <section class="tarjeta">
                <div class="tarjeta-encabezado">
                    <div class="titulo-con-icono">
                        <div class="icono-seccion">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.historial" />
                            </svg>
                        </div>

                        <div>
                            <h2>Historial de movimientos</h2>

                            <p>
                                Consulta las operaciones realizadas, identifica los lotes,
                                ubicaciones y responsables, y verifica
                                las variaciones de existencias.
                            </p>
                        </div>
                    </div>

                    <span class="contador">
                        {{ totalMovimientos }} registros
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
                            aria-label="Buscar movimientos"
                            placeholder="Buscar código, medicamento, lote..."
                        />
                    </div>

                    <select
                        v-model="filtroTipo"
                        aria-label="Filtrar tipo de movimiento"
                    >
                        <option value="todos">
                            Todos los movimientos
                        </option>

                        <option value="entrada">
                            Entradas de inventario
                        </option>

                        <option value="salida">
                            Salidas de inventario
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
                                <th>Fecha y hora</th>
                                <th>Medicamento</th>
                                <th>Número de lote</th>
                                <th>Ubicación</th>
                                <th>Tipo</th>
                                <th>Cantidad</th>
                                <th>Stock anterior</th>
                                <th>Stock posterior</th>
                                <th>Responsable</th>
                                <th>Motivo</th>
<th>Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="movimiento in movimientosFiltrados"
                                :key="movimiento.id"
                            >
                                <!-- CODIGO AUTOMATICO -->

                                <td>
                                    <span class="codigo-interno">
                                        {{ movimiento.codigo_interno }}
                                    </span>
                                </td>

                                <!-- FECHA -->

                                <td>
                                    <div class="fecha">
                                        <svg viewBox="0 0 24 24">
                                            <path :d="iconos.calendario" />
                                        </svg>

                                        {{
                                            formatearFecha(
                                                movimiento.created_at
                                            )
                                        }}
                                    </div>
                                </td>

                                <!-- MEDICAMENTO -->

                                <td>
                                    <div class="medicamento-nombre">
                                        <div class="medicamento-icono">
                                            <svg viewBox="0 0 24 24">
                                                <path :d="iconos.medicamento" />
                                            </svg>
                                        </div>

                                        <div>
                                            <strong>
                                                {{
                                                    movimiento.lote
                                                        ?.medicamento
                                                        ?.nombre
                                                        ?? 'Sin medicamento'
                                                }}
                                            </strong>

                                            <small
                                                v-if="textoPresentacion(movimiento.lote?.medicamento)"
                                                class="contenido-medicamento"
                                            >
                                                {{ textoPresentacion(movimiento.lote?.medicamento) }}
                                            </small>

                                            <small>
                                                {{
                                                    movimiento.lote
                                                        ?.medicamento
                                                        ?.codigo
                                                        ?? '—'
                                                }}
                                            </small>
                                        </div>
                                    </div>
                                </td>

                                <!-- LOTE -->

                                <td>
                                    <small
                                        v-if="movimiento.lote?.codigo_interno"
                                        class="codigo-lote"
                                    >
                                        {{ movimiento.lote.codigo_interno }}
                                    </small>

                                    <span class="numero-lote">
                                        {{
                                            movimiento.lote?.numero_lote
                                                ?? '—'
                                        }}
                                    </span>
                                </td>

                                <!-- UBICACION -->

                                <td>
                                    <div class="ubicacion-movimiento">
                                        <strong>
                                            {{ movimiento.ubicacion?.nombre
                                                ?? 'Sin ubicación registrada' }}
                                        </strong>

                                        <small>
                                            {{ movimiento.ubicacion?.codigo }}
                                        </small>
                                    </div>
                                </td>

                                <!-- TIPO -->

                                <td>
                                    <span
                                        class="estado"
                                        :class="claseTipo(movimiento.tipo)"
                                    >
                                        <svg
                                            v-if="
                                                movimiento.tipo === 'entrada' ||
                                                movimiento.tipo === 'salida'
                                            "
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                :d="movimiento.tipo === 'entrada'
                                                    ? iconos.entrada
                                                    : iconos.salida"
                                            />
                                        </svg>

                                        {{ textoTipo(movimiento.tipo) }}
                                    </span>
                                </td>

                                <!-- CANTIDAD -->

                                <td>
                                    <strong
                                        class="cantidad-movimiento"
                                        :class="{
                                            'texto-verde':
                                                movimiento.tipo === 'entrada',
                                            'texto-naranja':
                                                movimiento.tipo === 'salida'
                                        }"
                                    >
                                        {{
                                            movimiento.tipo === 'entrada'
                                                ? '+'
                                                : movimiento.tipo === 'salida'
                                                    ? '−'
                                                    : ''
                                        }}{{
                                            formatearNumero(
                                                movimiento.cantidad
                                            )
                                        }}
                                    </strong>

                                    <small class="unidad">
                                        unidades
                                    </small>
                                </td>

                                <!-- STOCK ANTERIOR -->

                                <td>
                                    <span class="stock-anterior">
                                        {{
                                            formatearNumero(
                                                movimiento.stock_anterior
                                            )
                                        }}
                                    </span>
                                </td>

                                <!-- STOCK POSTERIOR -->

                                <td>
                                    <strong class="stock-posterior">
                                        {{
                                            formatearNumero(
                                                movimiento.stock_posterior
                                            )
                                        }}
                                    </strong>
                                </td>

                                <!-- RESPONSABLE -->

                                <td>
                                    <div class="responsable">
                                        <div class="usuario-icono">
                                            <svg viewBox="0 0 24 24">
                                                <path :d="iconos.usuario" />
                                            </svg>
                                        </div>

                                        <span>
                                            {{
                                                movimiento.usuario?.name
                                                    ?? 'Sin usuario'
                                            }}
                                        </span>
                                    </div>
                                </td>

                                <!-- MOTIVO -->

                                <td class="motivo">
                                    {{ movimiento.motivo }}
                                </td>
        <td>
            <button
                type="button"
                class="mov-ver-detalle"
                @click="verDetalleMovimiento(movimiento)"
                :aria-expanded="detalleMovimiento?.id === movimiento.id"
                aria-controls="mov-detalle"
            >
                <svg viewBox="0 0 24 24">
                    <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/>
                </svg>
                Ver detalle
            </button>
        </td>

                            </tr>

                            <!-- SIN RESULTADOS -->

                            <tr v-if="movimientosFiltrados.length === 0">
                                <td colspan="12">
                                    <div class="sin-resultados">
                                        <div class="icono-vacio">
                                            <svg viewBox="0 0 24 24">
                                                <path :d="iconos.historial" />
                                            </svg>
                                        </div>

                                        <strong>
                                            {{
                                                totalMovimientos === 0
                                                    ? 'No hay movimientos registrados'
                                                    : 'No se encontraron resultados'
                                            }}
                                        </strong>

                                        <p>
                                            {{
                                                totalMovimientos === 0
                                                    ? 'El historial todavía está vacío.'
                                                    : 'Intenta modificar los filtros de búsqueda.'
                                            }}
                                        </p>

                                        <button
                                            v-if="totalMovimientos > 0"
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
                    Mostrando {{ movimientosFiltrados.length }}
                    de {{ totalMovimientos }} movimientos
                </div>
            </section>


<Transition name="mov-desplegar">

    <section
        v-if="detalleMovimiento"
        id="mov-detalle"
        class="tarjeta mov-detalle"
    >

        <header class="mov-formulario-header">

            <div class="mov-banner-icono">
                <svg viewBox="0 0 24 24">
                    <path d="M5 3h14v18H5zM8 8h8M8 12h8M8 16h5"/>
                </svg>
            </div>

            <div class="mov-formulario-titulo">
                <h2>Detalle del movimiento</h2>
                <p>{{ detalleMovimiento.codigo_interno }}</p>
            </div>

            <button
                type="button"
                class="mov-cerrar"
                aria-label="Cerrar detalle"
                @click="detalleMovimiento = null"
            >
                <svg viewBox="0 0 24 24">
                    <path d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>

        </header>

        <div class="mov-detalle-grid">

            <div>
                <span>Medicamento</span>
                <strong>
                    {{ detalleMovimiento.lote?.medicamento?.nombre ?? 'Sin registro' }}
                </strong>
                <small>
                    {{ textoPresentacion(detalleMovimiento.lote?.medicamento) }}
                </small>
            </div>

            <div>
                <span>Fecha y hora</span>
                <strong>{{ formatearFecha(detalleMovimiento.created_at) }}</strong>
            </div>

            <div>
                <span>Número de lote</span>
                <strong>{{ detalleMovimiento.lote?.numero_lote ?? '—' }}</strong>
            </div>

            <div>
                <span>Ubicación</span>
                <strong>{{ detalleMovimiento.ubicacion?.nombre ?? 'Sin registro' }}</strong>
            </div>

            <div>
                <span>Tipo de movimiento</span>
                <strong>{{ textoTipo(detalleMovimiento.tipo) }}</strong>
            </div>

            <div>
                <span>Cantidad</span>
                <strong>{{ formatearNumero(detalleMovimiento.cantidad) }} unidades</strong>
            </div>

            <div>
                <span>Stock anterior</span>
                <strong>{{ formatearNumero(detalleMovimiento.stock_anterior) }}</strong>
            </div>

            <div>
                <span>Stock posterior</span>
                <strong>{{ formatearNumero(detalleMovimiento.stock_posterior) }}</strong>
            </div>

            <div>
                <span>Responsable</span>
                <strong>{{ detalleMovimiento.usuario?.name ?? 'Sin registro' }}</strong>
            </div>

            <div class="mov-detalle-motivo">
                <span>Motivo del movimiento</span>
                <strong>{{ detalleMovimiento.motivo || 'Sin motivo registrado' }}</strong>
            </div>

        </div>

    </section>

</Transition>

<!-- INFORMACIÓN COMPLEMENTARIA -->

            <section class="informacion-movimientos">
                <div class="icono-seccion">
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.informacion" />
                    </svg>
                </div>

                <div>
                    <h3>Información sobre la trazabilidad</h3>

                    <p>
                        Cada movimiento permite identificar el
                        medicamento, el lote, la cantidad,
                        el responsable y la variación del stock.
                    </p>

                    <p>
                        El indicador de unidades ingresadas
                        considera únicamente las entradas
                        registradas en el historial. No incluye
                        los lotes registrados anteriormente
                        que no tengan un movimiento asociado.
                    </p>
                </div>
            </section>

        </div>
    </FarmaLayout>
</template>

<style scoped>
.modulo-movimientos {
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

.boton-secundario:hover:not(:disabled) {
    background: var(--fc-light);
    border-color: var(--fc-border);
}

/* MENSAJES */

.mensaje-exito {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    border: 1px solid #bbf7d0;
    border-radius: 10px;
    background: #ecfdf5;
    color: #166534;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

/* INDICADORES */

.indicadores {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.tarjeta-indicador {
    min-width: 0;
    padding: 21px;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: white;
    text-align: left;
    box-shadow: 0 3px 15px rgba(15, 23, 42, 0.03);
}

.tarjeta-indicador:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.07);
    border-color: var(--fc-accent);
}

.tarjeta-indicador.seleccionado {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 2px var(--fc-light);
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
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 11px;
}

.icono-indicador.principal {
    background: var(--fc-light);
    color: var(--fc-accent);
}

.icono-indicador.verde {
    background: #ecfdf5;
    color: #059669;
}

.icono-indicador.naranja {
    background: #fff7ed;
    color: #ea580c;
}

.cantidad {
    display: block;
    margin: 14px 0 5px;
    color: var(--fc-primary);
    font-size: calc(34px * var(--fc-font-scale, 1));
    font-weight: 750;
    letter-spacing: -1px;
    overflow-wrap: anywhere;
}

.cantidad.verde {
    color: #047857;
}

.cantidad.naranja {
    color: #c2410c;
}

.tarjeta-indicador p {
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.indicador-inferior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: 18px;
    padding-top: 12px;
    border-top: 1px solid #edf0f5;
    color: var(--fc-accent);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.indicador-inferior svg {
    width: 15px;
    height: 15px;
}

/* PANEL FEFO */

.panel-fefo {
    position: relative;
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 25px;
    overflow: hidden;
    border-radius: 15px;
    background: linear-gradient(
        115deg,
        var(--fc-primary),
        var(--fc-accent)
    );
    color: white;
}

.panel-fefo::after {
    position: absolute;
    top: -100px;
    right: -45px;
    width: 260px;
    height: 260px;
    border: 35px solid rgba(255, 255, 255, 0.06);
    border-radius: 50%;
    content: '';
    pointer-events: none;
}

.fefo-icono {
    display: grid;
    place-items: center;
    width: 65px;
    height: 65px;
    flex-shrink: 0;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.1);
}

.fefo-icono svg {
    width: 32px;
    height: 32px;
}

.fefo-texto {
    position: relative;
    z-index: 1;
    flex: 1;
}

.etiqueta-fefo {
    font-size: calc(9px * var(--fc-font-scale, 1));
    font-weight: 600;
    letter-spacing: 1.5px;
    opacity: 0.8;
}

.fefo-texto h2 {
    margin: 6px 0;
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.fefo-texto p {
    max-width: 650px;
    color: rgba(255, 255, 255, 0.85);
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

.boton-fefo {
    position: relative;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 15px;
    flex-shrink: 0;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 9px;
    background: rgba(255, 255, 255, 0.1);
    color: white;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    transition: background 0.2s;
}

.boton-fefo:hover {
    background: rgba(255, 255, 255, 0.2);
}

/* TARJETAS */

.tarjeta {
    min-width: 0;
    overflow: hidden;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: white;
    box-shadow: 0 3px 15px rgba(15, 23, 42, 0.03);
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

.boton-icono:hover:not(:disabled) {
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

.campos-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.campo {
    min-width: 0;
}

.campo-completo {
    grid-column: 1 / -1;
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
.campo select,
.campo textarea,
.filtros select {
    width: 100%;
    min-height: 43px;
    padding: 11px 13px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: white;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.campo textarea {
    min-height: 95px;
    resize: vertical;
}

.campo input:focus,
.campo select:focus,
.campo textarea:focus,
.filtros select:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.campo input::placeholder,
.campo textarea::placeholder {
    color: #94a3b8;
}

.campo small {
    display: block;
    margin-top: 7px;
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.detalle-campo {
    display: flex;
    justify-content: space-between;
    gap: 12px;
}

.campo .input-error {
    border-color: #ef4444;
}

.error {
    margin-top: 6px;
    color: #dc2626;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.aviso-formulario {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 24px;
    padding: 16px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

.aviso-formulario strong {
    display: block;
    margin-bottom: 4px;
}

.aviso-sin-medicamentos {
    margin-top: 15px;
    padding: 14px;
    border: 1px solid #fed7aa;
    border-radius: 9px;
    background: #fff7ed;
    color: #9a3412;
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
    color: #64748b;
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
    background: white;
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
    min-width: 185px;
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
    min-width: 1150px;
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

.fecha {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    white-space: nowrap;
}

.fecha svg {
    width: 15px;
    height: 15px;
}

.medicamento-nombre {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 155px;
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
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.numero-lote {
    display: inline-block;
    padding: 5px 8px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #f8fafc;
    color: #475569;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    white-space: nowrap;
}

/* TIPOS DE MOVIMIENTO */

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

.estado svg {
    width: 13px;
    height: 13px;
}

.estado-verde {
    background: #ecfdf5;
    color: #047857;
}

.estado-naranja {
    background: #fff7ed;
    color: #c2410c;
}

.estado-gris {
    background: #f1f5f9;
    color: #64748b;
}

.cantidad-movimiento {
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.texto-verde {
    color: #047857;
}

.texto-naranja {
    color: #c2410c;
}

.unidad {
    display: block;
    margin-top: 3px;
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.stock-anterior {
    color: #64748b;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.stock-posterior {
    display: inline-block;
    min-width: 35px;
    padding: 5px 9px;
    border-radius: 7px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    text-align: center;
}

/* RESPONSABLE */

.responsable {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 125px;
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

.motivo {
    min-width: 190px;
    max-width: 300px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.tabla-inferior {
    padding: 16px 22px;
    color: #64748b;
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
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* INFORMACIÓN COMPLEMENTARIA */

.informacion-movimientos {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 20px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: white;
}

.informacion-movimientos h3 {
    margin-bottom: 8px;
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.informacion-movimientos p {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

.informacion-movimientos p + p {
    margin-top: 6px;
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

@media (max-width: 1050px) {
    .panel-fefo {
        flex-wrap: wrap;
    }

    .boton-fefo {
        margin-left: 85px;
    }

    .tarjeta-indicador {
        padding: 16px;
    }

    .indicador-superior > span {
        font-size: calc(11px * var(--fc-font-scale, 1));
    }

    .icono-indicador {
        width: 34px;
        height: 34px;
    }
}

@media (max-width: 650px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .tarjeta-indicador:first-child {
        grid-column: 1 / -1;
    }

    .cantidad {
        font-size: calc(28px * var(--fc-font-scale, 1));
    }

    .panel-fefo {
        padding: 18px;
        gap: 13px;
    }

    .fefo-icono {
        width: 45px;
        height: 45px;
    }

    .fefo-icono svg {
        width: 24px;
        height: 24px;
    }

    .fefo-texto {
        min-width: 180px;
    }

    .fefo-texto h2 {
        font-size: calc(16px * var(--fc-font-scale, 1));
    }

    .boton-fefo {
        width: 100%;
        margin-left: 0;
    }

    .campos-grid {
        grid-template-columns: 1fr;
    }

    .tarjeta-encabezado,
    .formulario,
    .filtros {
        padding: 16px;
    }

    .buscador {
        flex-basis: 100%;
    }

    .filtros select {
        flex: 1;
        min-width: 150px;
    }

    .acciones-formulario {
        width: 100%;
    }

    .acciones-formulario button {
        flex: 1;
    }

    .detalle-campo {
        flex-wrap: wrap;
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

/* FC-MOVIMIENTOS-COMPACTO */

.modulo-movimientos {
    gap: 16px;
    container-type: inline-size;
}

.indicadores {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.tarjeta-indicador {
    grid-column: auto;
    padding: 14px 16px;
    border-radius: 11px;
    background: white;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .025);
}

.tarjeta-indicador:first-child {
    grid-column: auto;
}

.tarjeta-indicador:hover {
    transform: none;
    background: var(--fc-background);
    border-color: var(--fc-accent);
}

.indicador-superior > span {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.icono-indicador {
    width: 34px;
    height: 34px;
    border-radius: 8px;
}

.icono-indicador svg {
    width: 18px;
    height: 18px;
}

.cantidad {
    margin: 7px 0 3px;
    font-size: calc(30px * var(--fc-font-scale, 1));
    line-height: 1.2;
}

.indicador-inferior {
    margin-top: 9px;
    padding-top: 8px;
    border-color: var(--fc-border);
    font-size: calc(10px * var(--fc-font-scale, 1));
}

/* PANEL FEFO CLARO */

.panel-fefo {
    flex-wrap: wrap;
    gap: 13px;
    padding: 15px 18px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.panel-fefo::after {
    display: none;
    content: none;
}

.fefo-icono {
    width: 42px;
    height: 42px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: white;
    color: var(--fc-accent);
}

.fefo-icono svg {
    width: 23px;
    height: 23px;
}

.fefo-texto {
    min-width: 0;
}

.etiqueta-fefo {
    font-size: calc(9px * var(--fc-font-scale, 1));
    letter-spacing: .7px;
}

.fefo-texto h2 {
    margin: 3px 0;
    font-size: calc(15px * var(--fc-font-scale, 1));
}

.fefo-texto p {
    color: #526174;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.boton-fefo {
    width: auto;
    margin-left: 0;
    padding: 9px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: white;
    color: var(--fc-primary);
}

.boton-fefo:hover {
    background: var(--fc-background);
}

/* TARJETAS Y FORMULARIOS */

.tarjeta {
    border-radius: 11px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .025);
}

.tarjeta-encabezado {
    padding: 16px 18px;
    gap: 12px;
    border-color: var(--fc-border);
}

.icono-seccion {
    width: 34px;
    height: 34px;
    border-radius: 8px;
}

.icono-seccion svg {
    width: 18px;
    height: 18px;
}

.formulario {
    padding: 18px;
}

.titulo-grupo {
    margin-bottom: 14px;
    padding: 10px 12px;
    border: none;
    border-radius: 6px;
    background: var(--fc-light);
}

.campos-grid {
    grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
    gap: 15px;
}

.campo label {
    margin-bottom: 6px;
}

.campo input,
.campo select,
.campo textarea,
.filtros select {
    min-height: 39px;
    padding: 9px 12px;
    border-color: var(--fc-border);
    border-radius: 7px;
}

.campo textarea {
    min-height: 78px;
}

.campo .input-error {
    border-color: #ef4444;
}

.detalle-medicamento {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-top: 8px;
    padding: 10px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: var(--fc-background);
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.detalle-medicamento strong {
    color: var(--fc-primary);
}

.detalle-medicamento span {
    color: #64748b;
    line-height: 1.5;
}

.aviso-formulario {
    margin-top: 16px;
    padding: 12px;
}

.formulario-inferior {
    margin-top: 16px;
    padding-top: 14px;
    border-color: var(--fc-border);
}

.boton-principal,
.boton-secundario {
    padding: 10px 15px;
    border-radius: 7px;
}

/* FILTROS Y TABLA */

.filtros {
    padding: 13px 18px;
    gap: 10px;
}

.buscador {
    border-color: var(--fc-border);
    border-radius: 7px;
}

.buscador input {
    min-height: 39px;
}

.tabla {
    min-width: 1280px;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.tabla th {
    padding: 11px 10px;
}

.tabla td {
    padding: 11px 10px;
}

.codigo-interno {
    display: inline-block;
    padding: 5px 8px;
    border-radius: 5px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.codigo-lote {
    display: block;
    margin-bottom: 5px;
    color: var(--fc-accent);
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.numero-lote {
    border-color: var(--fc-border);
    background: var(--fc-background);
}

.ubicacion-movimiento {
    min-width: 115px;
}

.ubicacion-movimiento strong {
    display: block;
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.ubicacion-movimiento small {
    display: block;
    margin-top: 4px;
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.medicamento-icono {
    width: 28px;
    height: 28px;
    border-radius: 7px;
}

.medicamento-nombre {
    gap: 7px;
}

.medicamento-nombre .contenido-medicamento {
    color: var(--fc-accent);
    font-weight: 600;
    line-height: 1.5;
}

.motivo {
    min-width: 150px;
    max-width: 240px;
    line-height: 1.5;
}

.tabla-inferior {
    padding: 12px 18px;
}

.informacion-movimientos {
    padding: 14px 16px;
    gap: 12px;
    border-radius: 10px;
}

@container (max-width: 700px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .tarjeta-indicador:first-child {
        grid-column: 1 / -1;
    }

    .campos-grid {
        grid-template-columns: 1fr;
    }

    .boton-fefo {
        width: 100%;
    }
}

@container (max-width: 350px) {
    .indicadores {
        grid-template-columns: 1fr;
    }

    .buscador {
        min-width: 0;
        flex-basis: 100%;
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


/* FC-MOVIMIENTOS-DEFINITIVO */

.modulo-movimientos {
    display: flex;
    flex-direction: column;
    gap: 22px;
}

/* Encabezado principal */

.modulo-movimientos :deep(.fc-modulo-banner) {
    margin-bottom: 0 !important;
    padding: 25px 28px !important;
    border: 1px solid var(--fc-border);
    border-radius: 9px !important;
    background: linear-gradient(
        110deg, var(--fc-light), white
    ) !important;
    box-shadow: 0 3px 12px #243b5308;
}

.modulo-movimientos :deep(.fc-modulo-banner h2) {
    font-size: calc(26px * var(--fc-font-scale, 1));
    font-weight: 800;
}

/* Indicadores interactivos */

.modulo-movimientos .indicadores {
    display: grid;
    grid-template-columns: repeat(
        auto-fit, minmax(165px, 1fr)
    ) !important;
    gap: 16px !important;
    margin: 0 !important;
}

.modulo-movimientos .tarjeta-indicador {
    min-height: 155px !important;
    padding: 20px !important;
    background: white !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    box-shadow: 0 4px 14px #243b5309 !important;
    text-align: left;
    cursor: pointer;
    transition: background .2s, border-color .2s;
}

/* Sin líneas superiores */

.modulo-movimientos .tarjeta-indicador::before,
.modulo-movimientos .tarjeta-indicador::after {
    display: none !important;
    content: none !important;
}

.modulo-movimientos .tarjeta-indicador:hover {
    border-color: var(--fc-accent) !important;
    background: var(--fc-background) !important;
}

.modulo-movimientos .tarjeta-indicador.seleccionado {
    border-color: var(--fc-accent) !important;
    background: var(--fc-light) !important;
    box-shadow: 0 0 0 1px var(--fc-accent) !important;
}

.modulo-movimientos .tarjeta-indicador:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

.modulo-movimientos .indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 43px;
    gap: 10px;
}

.modulo-movimientos .indicador-superior > span {
    color: #475569;
    font-weight: 700;
}

.modulo-movimientos .icono-indicador {
    width: 43px !important;
    height: 43px !important;
    min-width: 43px;
    border-radius: 8px !important;
}

.modulo-movimientos .icono-indicador svg {
    width: 23px;
    height: 23px;
}

.modulo-movimientos .cantidad {
    font-size: calc(32px * var(--fc-font-scale, 1)) !important;
    line-height: 1.2;
}

.modulo-movimientos .tarjeta-indicador p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.modulo-movimientos .indicador-inferior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding-top: 12px;
    margin-top: 12px;
    border-top: 1px solid var(--fc-border);
    color: var(--fc-accent);
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.modulo-movimientos .indicador-inferior svg {
    width: 17px;
    height: 17px;
}

/* Panel FEFO */

.modulo-movimientos .panel-fefo {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    padding: 20px 24px !important;
    background: white !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    color: var(--fc-primary) !important;
    box-shadow: 0 4px 14px #243b5309;
}

.modulo-movimientos .fefo-icono {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

.modulo-movimientos .fefo-texto {
    flex: 1;
    min-width: 180px;
}

.modulo-movimientos .fefo-texto h2 {
    color: var(--fc-primary) !important;
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 800;
    margin: 0 0 6px;
}

.modulo-movimientos .fefo-texto p {
    color: #64748b !important;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.6;
    margin: 0;
}

.modulo-movimientos .boton-fefo {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 44px;
    padding: 10px 16px;
    background: var(--fc-light) !important;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    color: var(--fc-primary) !important;
    font-weight: 700;
    text-decoration: none;
}

.modulo-movimientos .boton-fefo svg {
    width: 18px;
    height: 18px;
}

/* Historial de movimientos */

.modulo-movimientos .tarjeta {
    margin: 0 !important;
    background: white;
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    box-shadow: 0 4px 14px #243b5309 !important;
    overflow: hidden;
}

.modulo-movimientos .tarjeta-encabezado {
    padding: 20px 24px !important;
    background: linear-gradient(
        110deg, var(--fc-light), white
    ) !important;
    border-bottom: 1px solid var(--fc-border);
}

.modulo-movimientos .tarjeta-encabezado h2 {
    color: var(--fc-primary);
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.modulo-movimientos .icono-seccion {
    width: 43px !important;
    height: 43px !important;
    background: white;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 8px !important;
}

.modulo-movimientos .filtros {
    padding: 20px 24px;
    background: white;
    border-bottom: 1px solid var(--fc-border);
}

.modulo-movimientos .filtros :is(input, select) {
    min-height: 44px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 5px !important;
}

.modulo-movimientos thead th {
    padding: 15px !important;
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    font-weight: 800;
    white-space: nowrap;
}

.modulo-movimientos tbody td {
    padding: 16px 15px !important;
    vertical-align: middle;
}

.modulo-movimientos tbody tr:nth-child(even) {
    background: var(--fc-background);
}

.modulo-movimientos tbody tr:hover {
    background: var(--fc-light);
}

.modulo-movimientos .tabla-inferior {
    padding: 15px 24px;
    background: var(--fc-background);
    border-top: 1px solid var(--fc-border);
}

/* Formulario emergente */

.mov-modal-interior {
    display: block !important;
    width: 100%;
    padding: 0 !important;
    margin: 0 !important;
    background: white;
    box-sizing: border-box;
}

.mov-modal-interior .formulario {
    padding: 24px !important;
    margin: 0 !important;
}

.mov-seccion {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 14px 16px;
    margin-bottom: 20px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-radius: 6px;
}

.mov-seccion-icono {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    background: white;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 6px;
}

.mov-seccion-icono svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.mov-seccion h3 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.mov-seccion p {
    margin: 5px 0 0;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.mov-modal-interior .campos-grid {
    gap: 18px 20px;
}

.mov-modal-interior .campo label {
    color: #334155;
    font-weight: 700;
    margin-bottom: 8px;
}

.mov-modal-interior .campo :is(input, select, textarea) {
    min-height: 44px;
    border: 1px solid #CBD5E1;
    border-radius: 5px !important;
    box-sizing: border-box;
}

.mov-modal-interior .campo :is(input, select, textarea):focus {
    outline: none;
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.mov-modal-interior .campo .input-error {
    border-color: #DC2626 !important;
}

.mov-modal-interior .formulario-inferior {
    border-top: 1px solid var(--fc-border);
    padding-top: 18px;
    margin-top: 22px;
}

.mov-modal-interior .acciones-formulario {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    flex-wrap: wrap;
}

@media (max-width: 650px) {
    .mov-modal-interior .formulario {
        padding: 15px !important;
    }

    .mov-modal-interior .campos-grid {
        grid-template-columns: 1fr !important;
    }

    .modulo-movimientos .indicadores {
        grid-template-columns: repeat(
            auto-fit, minmax(140px, 1fr)
        ) !important;
    }
}


/* FC-MOVIMIENTOS-ANALITICA */

.mov-banner {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 24px 28px;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        var(--fc-background)
    );
    border: 1px solid var(--fc-border);
    border-radius: 10px;
}

.mov-banner-superior,
.mov-banner-centro,
.mov-banner-inferior,
.mov-banner-titulo,
.mov-banner-seguridad {
    display: flex;
    align-items: center;
    gap: 14px;
}

.mov-banner-superior,
.mov-banner-centro,
.mov-banner-inferior {
    justify-content: space-between;
}

.mov-entorno {
    background: white;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 5px;
    padding: 9px 12px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .3px;
}

.mov-entorno::before {
    content: '';
    display: inline-block;
    width: 6px;
    height: 6px;
    background: var(--fc-accent);
    margin-right: 7px;
}

.mov-categoria {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .7px;
    color: var(--fc-primary);
}

.mov-banner-texto {
    flex: 1;
    min-width: 0;
}

.mov-banner-titulo h1 {
    margin: 0;
    font-size: calc(27px * var(--fc-font-scale, 1));
    font-weight: 800;
    color: var(--fc-primary);
}

.mov-banner-texto p {
    margin: 13px 0 0;
    color: #526779;
    line-height: 1.6;
}

.mov-banner-icono,
.mov-grafico-icono {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: var(--fc-primary);
}

.mov-banner-icono svg,
.mov-grafico-icono svg,
.mov-banner-seguridad svg,
.mov-cerrar svg,
.mov-ver-detalle svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.mov-ilustracion {
    width: 145px;
    height: 106px;
    flex-shrink: 0;
    color: var(--fc-accent);
}

.mov-banner-inferior {
    padding-top: 18px;
    border-top: 1px solid var(--fc-border);
}

.mov-banner-seguridad {
    color: var(--fc-primary);
    font-size: 12px;
    font-weight: 700;
    gap: 8px;
}

.mov-banner-inferior .boton-principal {
    min-height: 46px;
    min-width: 175px;
}

/* Indicadores sin líneas superiores */

.modulo-movimientos .indicadores {
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
}

.modulo-movimientos .indicadores > .tarjeta-indicador {
    border-top: 1px solid var(--fc-border) !important;
    min-height: 155px !important;
}

.modulo-movimientos .indicadores > .tarjeta-indicador[aria-pressed="true"] {
    border-color: var(--fc-accent) !important;
}

/* Formulario desplegable */

.mov-formulario-integrado {
    scroll-margin-top: 100px;
}

.mov-formulario-header {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px 24px;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        var(--fc-background)
    );
    border-bottom: 1px solid var(--fc-border);
}

.mov-formulario-titulo {
    flex: 1;
    min-width: 0;
}

.mov-formulario-titulo h2 {
    margin: 0;
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 800;
    color: var(--fc-primary);
}

.mov-formulario-titulo p {
    margin: 6px 0 0;
    color: #64748b;
    font-size: 13px;
}

.mov-cerrar {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    color: var(--fc-primary);
    cursor: pointer;
}

.mov-formulario-integrado .formulario-inferior {
    position: static !important;
}

.mov-formulario-integrado .titulo-grupo {
    margin-top: 0 !important;
    border-left: 1px solid var(--fc-border) !important;
}

/* Gráficos */

.mov-graficos {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
    gap: 18px;
}

.mov-grafico {
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    box-shadow: 0 3px 12px #243b5309;
    overflow: hidden;
    min-width: 0;
}

.mov-grafico-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 19px 22px;
    border-bottom: 1px solid var(--fc-border);
}

.mov-grafico-header h2 {
    margin: 0;
    font-size: calc(16px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
    font-weight: 800;
}

.mov-grafico-header p {
    margin: 6px 0 0;
    font-size: 12px;
    color: #64748b;
}

.mov-grafico-icono {
    width: 38px;
    height: 38px;
    background: var(--fc-light);
}

.mov-grafico-cuerpo {
    padding: 18px 22px;
}

.mov-barras {
    display: block;
    width: 100%;
    height: auto;
}

.mov-eje {
    fill: #64748b;
    font-size: 10px;
}

.mov-leyenda {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 22px;
    font-size: 12px;
    color: #64748b;
}

.mov-leyenda span,
.mov-distribucion-item > span {
    display: flex;
    align-items: center;
    gap: 8px;
}

.mov-punto-entrada,
.mov-punto-salida {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 3px;
    flex-shrink: 0;
}

.mov-punto-entrada {
    background: var(--fc-accent);
}

.mov-punto-salida {
    background: var(--fc-decoracion, #91C0DA);
}

.mov-distribucion {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 22px;
    padding: 22px;
    min-height: 220px;
}

.mov-dona {
    width: 52%;
    max-width: 200px;
}

.mov-dona-total {
    fill: var(--fc-primary);
    font-size: 27px;
    font-weight: 800;
    text-anchor: middle;
}

.mov-dona-texto {
    fill: #64748b;
    font-size: 11px;
    text-anchor: middle;
}

.mov-distribucion-datos {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.mov-distribucion-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.mov-distribucion-item span {
    color: #475569;
    font-size: 13px;
}

.mov-distribucion-item strong {
    color: var(--fc-primary);
    font-size: 25px;
    font-weight: 800;
}

.mov-distribucion-item small {
    color: #64748b;
    font-size: 11px;
}

/* Consulta de detalles */

.mov-ver-detalle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 8px 12px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 5px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
}

.mov-ver-detalle svg {
    width: 17px;
    height: 17px;
}

.mov-ver-detalle:hover {
    border-color: var(--fc-accent);
}

.mov-detalle {
    scroll-margin-top: 100px;
}

.mov-detalle-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    padding: 24px;
}

.mov-detalle-grid > div {
    display: flex;
    flex-direction: column;
    gap: 7px;
    padding: 16px;
    border: 1px solid var(--fc-border);
    background: var(--fc-background);
    border-radius: 7px;
    overflow-wrap: anywhere;
}

.mov-detalle-grid span,
.mov-detalle-grid small {
    color: #64748b;
    font-size: 12px;
}

.mov-detalle-grid strong {
    color: var(--fc-primary);
    font-size: 14px;
}

.mov-detalle-motivo {
    grid-column: 1 / -1;
}

/* Transiciones */

.mov-desplegar-enter-active,
.mov-desplegar-leave-active {
    transition: opacity .2s ease, transform .2s ease;
}

.mov-desplegar-enter-from,
.mov-desplegar-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}

@media (max-width: 950px) {
    .mov-graficos {
        grid-template-columns: 1fr;
    }

    .mov-detalle-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .mov-banner {
        padding: 18px;
    }

    .mov-categoria,
    .mov-ilustracion {
        display: none;
    }

    .mov-banner-inferior {
        flex-wrap: wrap;
    }

    .modulo-movimientos .indicadores {
        grid-template-columns: 1fr !important;
    }

    .mov-detalle-grid {
        grid-template-columns: 1fr;
        padding: 16px;
    }

    .mov-formulario-header {
        padding: 16px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .mov-desplegar-enter-active,
    .mov-desplegar-leave-active {
        transition: none;
    }
}


/* FC-NAVEGACION-MOVIMIENTOS */

.mov-banner {
    overflow: visible !important;
    position: relative;
    z-index: 10;
}

.mov-banner .fc-navegacion-modulo {
    margin-top: -5px;
    margin-bottom: -5px;
}


/* FC-BANNER-MOVIMIENTOS-LIMPIO */

.mov-banner .mov-banner-texto {
    width: 100%;
    max-width: none;
}

.mov-banner .mov-banner-texto p {
    max-width: none !important;
    width: 100%;
    margin: 14px 0 0;
    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.7;
    color: #526779;
}

.mov-banner .mov-banner-centro {
    display: block;
}

.mov-banner .mov-ilustracion {
    display: none !important;
}


/* FC-BOTON-ANCHO-COMPLETO */

.mov-banner .mov-banner-inferior {
    display: flex !important;
    flex-direction: column !important;
    align-items: stretch !important;
    gap: 16px;
    width: 100%;
}

.mov-banner .mov-banner-seguridad {
    justify-content: flex-start;
}

.mov-banner .mov-banner-inferior button {
    display: flex !important;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100% !important;
    max-width: none !important;
    min-height: 52px !important;
    box-sizing: border-box;
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
    border-radius: 6px;
    margin: 0 !important;
}

.mov-banner .mov-banner-inferior button svg {
    width: 21px;
    height: 21px;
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
