<script setup>
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import GraficoModulo from '@/Components/GraficoModulo.vue'
import FormularioSeccion from '@/Components/FormularioSeccion.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import FiltrosModulo from '@/Components/FiltrosModulo.vue'
import EstadoModulo from '@/Components/EstadoModulo.vue'
import AlertaModulo from '@/Components/AlertaModulo.vue'
import PaginacionModulo from '@/Components/PaginacionModulo.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'

import { computed, ref, nextTick, watch } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

const props = defineProps({
    lotes: {
        type: Array,
        default: () => [],
    },
    medicamentos: {
        type: Array,
        default: () => [],
    },
    entorno: {
        type: String,
        default: 'privada',
    },
    ubicaciones: {
        type: Object,
        default: () => ({}),
    },
})

const page = usePage()
const puedeConsultar = computed(() => ['Administrador', 'Quimico Farmaceutico', 'Tecnico en Farmacia'].includes(page.props.auth?.user?.rol))

const esCesfam = computed(() => props.entorno === 'cesfam')

const nombreEntorno = computed(() =>
    esCesfam.value
        ? 'Farmacia asistencial CESFAM'
        : 'Farmacia privada'
)

const nombreBodega = computed(() =>
    props.ubicaciones.bodega?.nombre ||
    (esCesfam.value ? 'Bodega asistencial' : 'Bodega principal')
)

const nombreSalida = computed(() =>
    props.ubicaciones.salida?.nombre ||
    (esCesfam.value ? 'Área de dispensación' : 'Vitrina principal')
)

const mostrarFormulario = ref(false)
const formularioRef = ref(null)
const mensajeExito = ref('')
const busqueda = ref('')
const filtroEstado = ref('todos')
const filtroExistencias = ref('todos')
const filtroUbicacion = ref('todos')

function fechaHoy() {
    const partes = new Intl.DateTimeFormat('es-CL', {
        timeZone: 'America/Santiago',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(new Date())

    const obtener = tipo =>
        partes.find(parte => parte.type === tipo).value

    return `${obtener('year')}-${obtener('month')}-${obtener('day')}`
}

const form = useForm({
    medicamento_id: '',
    fecha_recepcion: fechaHoy(),
    fecha_vencimiento: '',
    cantidad_inicial: '',
})

const iconos = {
    inventario: 'M3 7l9-4 9 4v10l-9 4-9-4z M3 7l9 4 9-4 M12 11v10',
    bodega: 'M3 21V8l9-5 9 5v13H3z M7 21V11h10v10 M7 15h10 M7 18h10',
    vitrina: 'M3 9h18 M4 9v12h16V9 M3 9l2-6h14l2 6 M9 21v-7h6v7',
    check: 'M20 6L9 17l-5-5',
    reloj: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z M12 6v6l4 2',
    alerta: 'M12 3L2 21h20L12 3z M12 9v5 M12 17h.01',
    agregar: 'M12 5v14 M5 12h14',
    cerrar: 'M6 6l12 12 M18 6L6 18',
    buscar: 'M16 16l5 5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
    movimientos: 'M3 7h17 M16 3l4 4-4 4 M21 17H4 M8 13l-4 4 4 4',
    medicamento: 'M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7',
    informacion: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z M12 11v6 M12 7h.01',
}

function numero(valor) {
    return new Intl.NumberFormat('es-CL').format(
        Number(valor ?? 0)
    )
}

function fecha(valor) {
    if (!valor) return '—'

    const [anio, mes, dia] = String(valor)
        .substring(0, 10)
        .split('-')

    return `${dia}-${mes}-${anio}`
}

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

function sumar(campo) {
    return props.lotes.reduce(
        (total, lote) => total + Number(lote[campo] ?? 0),
        0
    )
}

const totalLotes = computed(() => props.lotes.length)

const stockTotal = computed(() =>
    sumar('cantidad_disponible')
)

const stockBodega = computed(() =>
    sumar('stock_bodega')
)

const stockSalida = computed(() =>
    sumar('stock_salida')
)

const stockOtrasUbicaciones = computed(() =>
    sumar('stock_otras_ubicaciones')
)

const stockUtilizable = computed(() =>
    sumar('cantidad_utilizable')
)

const stockSalidaUtilizable = computed(() =>
    sumar('stock_salida_utilizable')
)

const lotesProximos = computed(() =>
    props.lotes.filter(
        lote => lote.estado_vencimiento === 'proximo_vencer'
    ).length
)

const lotesVencidos = computed(() =>
    props.lotes.filter(
        lote => lote.estado_vencimiento === 'vencido'
    ).length
)

const lotesConDiferencias = computed(() =>
    props.lotes.filter(
        lote => Number(lote.diferencia_stock ?? 0) !== 0
    )
)

function porcentaje(cantidad) {
    if (stockTotal.value === 0) return 0

    return (cantidad / stockTotal.value) * 100
}

const indicadores = computed(() => [
    {
        titulo: 'Lotes registrados',
        cantidad: totalLotes.value,
        descripcion: 'Lotes del entorno actual',
        icono: 'inventario',
        color: 'principal',
    },
    {
        titulo: 'Existencias físicas',
        cantidad: stockTotal.value,
        descripcion: 'Incluye unidades vencidas',
        icono: 'inventario',
        color: 'principal',
    },
    {
        titulo: 'Unidades utilizables',
        cantidad: stockUtilizable.value,
        descripcion: 'Medicamentos activos y no vencidos',
        icono: 'check',
        color: 'verde',
    },
    {
        titulo: 'Próximos a vencer',
        cantidad: lotesProximos.value,
        descripcion: 'Dentro de 30 días',
        icono: 'reloj',
        color: 'naranja',
    },
    {
        titulo: 'Lotes vencidos',
        cantidad: lotesVencidos.value,
        descripcion: 'No aptos para entrega',
        icono: 'alerta',
        color: 'rojo',
    },
])

function estadoLote(lote) {
    const estados = {
        vigente: {
            texto: 'Vigente',
            clase: 'estado-verde',
        },
        proximo_vencer: {
            texto: 'Próximo a vencer',
            clase: 'estado-naranja',
        },
        vencido: {
            texto: 'Vencido',
            clase: 'estado-rojo',
        },
    }

    return estados[lote.estado_vencimiento] ?? {
        texto: 'Sin información',
        clase: 'estado-gris',
    }
}

const lotesFiltrados = computed(() => {
    const texto = normalizar(busqueda.value)

    return props.lotes.filter(lote => {
        const coincideBusqueda = [
            lote.medicamento?.nombre,
            lote.medicamento?.codigo,
            lote.codigo_interno,
            lote.medicamento?.concentracion,
            textoPresentacion(lote.medicamento),
            lote.numero_lote,
        ].some(valor =>
            normalizar(valor).includes(texto)
        )

        const coincideEstado =
            filtroEstado.value === 'todos' ||
            lote.estado_vencimiento === filtroEstado.value

        const cantidad = Number(
            filtroUbicacion.value === 'bodega'
                ? lote.stock_bodega ?? 0
                : filtroUbicacion.value === 'salida'
                    ? lote.stock_salida ?? 0
                    : filtroUbicacion.value === 'otras'
                        ? lote.stock_otras_ubicaciones ?? 0
                        : lote.cantidad_disponible ?? 0
        )

        const coincideUbicacion =
            filtroUbicacion.value === 'todos' ||
            cantidad > 0 ||
            filtroExistencias.value === 'sin_stock'

        const coincideExistencias =
            filtroExistencias.value === 'todos' ||
            (
                filtroExistencias.value === 'con_stock' &&
                cantidad > 0
            ) ||
            (
                filtroExistencias.value === 'sin_stock' &&
                cantidad === 0
            )

        return coincideBusqueda &&
            coincideEstado &&
            coincideUbicacion &&
            coincideExistencias
    })
})

const filtrosActivos = computed(() => !!busqueda.value || [filtroEstado.value, filtroExistencias.value, filtroUbicacion.value].some(v => v !== 'todos'))
const paginaActual = ref(1)
const registrosPorPagina = ref(10)
const totalPaginas = computed(() => Math.max(1, Math.ceil(lotesFiltrados.value.length / registrosPorPagina.value)))
const primerRegistro = computed(() => lotesFiltrados.value.length ? (paginaActual.value - 1) * registrosPorPagina.value + 1 : 0)
const ultimoRegistro = computed(() => Math.min(paginaActual.value * registrosPorPagina.value, lotesFiltrados.value.length))
const lotesPaginados = computed(() => lotesFiltrados.value.slice(Math.max(0, primerRegistro.value - 1), ultimoRegistro.value))
watch([busqueda, filtroEstado, filtroExistencias, filtroUbicacion, registrosPorPagina], () => { paginaActual.value = 1 })
watch(totalPaginas, n => { paginaActual.value = Math.min(paginaActual.value, n) })
const datosExistencias = computed(() => [
    { etiqueta: 'Utilizables', valor: stockUtilizable.value, clave: 'utilizables' },
    { etiqueta: 'No utilizables', valor: Math.max(0, stockTotal.value - stockUtilizable.value), clave: 'no_utilizables' },
])
const datosUbicaciones = computed(() => [
    { etiqueta: nombreBodega.value, valor: stockBodega.value, clave: 'bodega' },
    { etiqueta: nombreSalida.value, valor: stockSalida.value, clave: 'salida' },
    ...(stockOtrasUbicaciones.value > 0 ? [{ etiqueta: 'Otras ubicaciones', valor: stockOtrasUbicaciones.value, clave: 'otras' }] : []),
])

function limpiarFiltros() {
    busqueda.value = ''
    filtroEstado.value = 'todos'
    filtroExistencias.value = 'todos'
    filtroUbicacion.value = 'todos'
}

function seleccionarUbicacion(ubicacion) {
    limpiarFiltros()
    filtroUbicacion.value = ubicacion
}

async function alternarFormulario() {
    mostrarFormulario.value = !mostrarFormulario.value
    mensajeExito.value = ''

    if (mostrarFormulario.value) {
        form.fecha_recepcion = fechaHoy()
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
    mostrarFormulario.value = false
    form.clearErrors()
}

function guardarLote() {
    if (form.processing) return

    mensajeExito.value = ''

    form.post('/lotes', {
        preserveScroll: true,

        onSuccess: () => {
            form.reset()
            mostrarFormulario.value = false

            mensajeExito.value =
                'Lote registrado correctamente en ' +
                nombreBodega.value + '.'
        },
    })
}
</script>

<template>
    <Head title="Inventario y lotes | FarmaControl" />

    <FarmaLayout :ocultar-encabezado="true" v-slot="{ modulos }"
        titulo="Inventario y lotes"
        subtitulo="Control de existencias, ubicaciones y fechas de vencimiento."
    >


        <div class="modulo-inventario inventario-bento">


<div class="bento-superior">
<EncabezadoModulo
    variante="normal"
    titulo="Inventario y lotes"
    descripcion="Gestiona las existencias, ubicaciones y vencimientos de medicamentos mediante el método FEFO."
    icono="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 5 9-5M12 12v9"
    seccion="Logística e inventario"
    :modulos="modulos"
    :rutas="['/lotes', '/movimientos', '/transferencias', '/reposicion-stock']"
>
    <button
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

                {{ mostrarFormulario
                    ? 'Cerrar formulario'
                    : 'Registrar lote' }}
            </button>

    

</EncabezadoModulo>


</div>

<div class="fc-registro-integrado">
<FormularioIntegrado
        v-if="mostrarFormulario"
        titulo="Registrar nuevo lote"
        descripcion="Completa los antecedentes de recepción y almacenamiento."
        icono="M12 3l9 5v8l-9 5-9-5V8zM3 8l9 5 9-5M12 13v8"
        :procesando="form.processing"
        @cerrar="cerrarFormulario"
    >
        <div
            ref="formularioRef"
            class="modulo-inventario lote-modal-interior"
        >
            <form
                        class="formulario"
                        @submit.prevent="guardarLote"
                    >
                        <FormularioSeccion titulo="Información del medicamento" :icono="iconos.medicamento">

                        <div class="campos-grid">
                            <div class="campo campo-completo">
                                <label for="medicamento_id">
                                    Medicamento
                                    <span class="obligatorio">*</span>
                                </label>

                                <select
                                    id="medicamento_id"
                                    v-model="form.medicamento_id"
                                    required
                                >
                                    <option value="">
                                        Seleccionar medicamento
                                    </option>

                                    <option
                                        v-for="medicamento in medicamentos"
                                        :key="medicamento.id"
                                        :value="medicamento.id"
                                    >
                                        {{ medicamento.nombre }}
                                        {{ medicamento.concentracion
                                            ? ' · ' + medicamento.concentracion
                                            : '' }}
                                        {{ textoPresentacion(medicamento)
                                            ? ' · ' + textoPresentacion(medicamento)
                                            : '' }}
                                        - {{ medicamento.codigo }}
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
                                        {{ [
                                            medicamentoSeleccionado.concentracion,
                                            medicamentoSeleccionado.forma_farmaceutica,
                                            textoPresentacion(medicamentoSeleccionado)
                                        ].filter(Boolean).join(' · ') }}
                                    </span>
                                </div>

                                <p
                                    v-if="form.errors.medicamento_id"
                                    class="error"
                                >
                                    {{ form.errors.medicamento_id }}
                                </p>
                            </div>


                            <div class="campo campo-completo">
                                <label for="cantidad_inicial">
                                    Cantidad recibida
                                    <span class="obligatorio">*</span>
                                </label>

                                <input
                                    id="cantidad_inicial"
                                    v-model="form.cantidad_inicial"
                                    type="number"
                                    min="1"
                                    step="1"
                                    placeholder="Ej: 100"
                                    required
                                />

                                <p
                                    v-if="form.errors.cantidad_inicial"
                                    class="error"
                                >
                                    {{ form.errors.cantidad_inicial }}
                                </p>

                                <small
                                    v-if="textoContenido(medicamentoSeleccionado)"
                                    class="ayuda-contenido"
                                >
                                    Contenido por unidad:
                                    {{ textoContenido(medicamentoSeleccionado) }}.
                                    Ingresa la cantidad de unidades recibidas.
                                </small>
                            </div>

                            <div class="campo campo-completo">
                                <label>Ubicación de recepción</label>

                                <div class="ubicacion-recepcion">
                                    <svg viewBox="0 0 24 24">
                                        <path :d="iconos.bodega" />
                                    </svg>

                                    <div>
                                        <strong>{{ nombreBodega }}</strong>
                                        <small>
                                            Asignación automática
                                            según el entorno seleccionado.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        </FormularioSeccion>
<FormularioSeccion titulo="Recepción y vencimiento" :icono="iconos.reloj">

                        <div class="campos-grid">
                            <div class="campo">
                                <label for="fecha_recepcion">
                                    Fecha de recepción
                                    <span class="obligatorio">*</span>
                                </label>

                                <input
                                    id="fecha_recepcion"
                                    v-model="form.fecha_recepcion"
                                    type="date"
                                    required
                                    :max="fechaHoy()"
                                />

                                <p
                                    v-if="form.errors.fecha_recepcion"
                                    class="error"
                                >
                                    {{ form.errors.fecha_recepcion }}
                                </p>
                            </div>

                            <div class="campo">
                                <label for="fecha_vencimiento">
                                    Fecha de vencimiento
                                    <span class="obligatorio">*</span>
                                </label>

                                <input
                                    id="fecha_vencimiento"
                                    v-model="form.fecha_vencimiento"
                                    type="date"
                                    required
                                />

                                <p
                                    v-if="form.errors.fecha_vencimiento"
                                    class="error"
                                >
                                    {{ form.errors.fecha_vencimiento }}
                                </p>
                            </div>
                        </div>

                        </FormularioSeccion>
                        <p
                            v-if="form.errors.ubicacion ||
                                form.errors.lote ||
                                form.errors.entorno"
                            class="error"
                        >
                            {{ form.errors.ubicacion ||
                                form.errors.lote ||
                                form.errors.entorno }}
                        </p>

                        <div class="aviso-formulario">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.informacion" />
                            </svg>

                            <p>
                                Verifica las cantidades y fechas antes de registrar la recepción.
                            </p>
                        </div>

                        <div class="formulario-inferior">
                            <small>* Campos obligatorios</small>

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
                                    :disabled="form.processing"
                                >
                                    {{ form.processing
                                        ? 'Guardando...'
                                        : 'Guardar lote' }}
                                </button>
                            </div>
                        </div>
                    </form>
        </div>
    </FormularioIntegrado>
</div>






            <!-- ENCABEZADO -->





            <!-- INDICADORES GENERALES -->

            <section class="indicadores">
    <IndicadorModulo v-for="indicador in indicadores" :key="indicador.titulo" :titulo="indicador.titulo" :valor="numero(indicador.cantidad)" :descripcion="indicador.descripcion" :icono="iconos[indicador.icono]" :tipo="({principal: 'primary', verde: 'success', naranja: 'warning', rojo: 'danger'})[indicador.color]" />
</section>

            <!-- INVENTARIO POR UBICACIONES -->


<div class="bento-analisis">

    <GraficoModulo titulo="Distribución por ubicación" descripcion="Existencias físicas actuales" tipo="barras" unidad="Unidades" :datos="datosUbicaciones" :interactivo="true" :seleccionado="filtroUbicacion" @seleccionar="seleccionarUbicacion">
    <template #pie><p class="bento-nota">Los nuevos lotes ingresan a {{ nombreBodega }}. Utiliza transferencias internas para distribuir existencias. {{ nombreSalida }} dispone de {{ numero(stockSalidaUtilizable) }} unidades utilizables.</p></template>
</GraficoModulo>

    <AlertaModulo
    :tipo="totalLotes === 0
        ? 'info'
        : lotesVencidos > 0
            ? 'danger'
            : lotesProximos > 0
                ? 'warning'
                : 'success'"
    :titulo="totalLotes === 0
        ? 'Sin lotes registrados'
        : lotesVencidos > 0
            ? 'Revisión requerida'
            : lotesProximos > 0
                ? 'Vencimientos próximos'
                : 'Inventario sin alertas'"
    :mensaje="totalLotes === 0
        ? 'Registra lotes para iniciar el seguimiento.'
        : lotesVencidos || lotesProximos
            ? `${lotesVencidos} lotes vencidos y ${lotesProximos} próximos a vencer.`
            : 'No existen lotes vencidos ni próximos a vencer.'"
/>

</div>


            <!-- ALERTA DE CONSISTENCIA -->

            <AlertaModulo v-if="lotesConDiferencias.length" tipo="warning" titulo="Diferencias de inventario detectadas" :mensaje="`${lotesConDiferencias.length} lote(s) presentan diferencias entre el stock registrado y la suma de sus ubicaciones. Requieren revisión.`" />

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





            <!-- TABLA DE INVENTARIO -->

            <section class="tarjeta">
                <div class="tarjeta-encabezado fc-panel-header">
                    <div class="titulo-con-icono">
                        <div class="icono-seccion fc-panel-header-icon">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.inventario" />
                            </svg>
                        </div>

                        <div>
                            <h2>Lotes registrados</h2>
                            <p>
                                Existencias por ubicación y orden FEFO.
                            </p>
                        </div>
                    </div>

                    <span class="contador">
                        {{ totalLotes }} lotes
                    </span>
                </div>

                <!-- FILTROS -->

                <FiltrosModulo v-model="busqueda" placeholder="Buscar código, medicamento o lote..." :filtros-activos="filtrosActivos" @limpiar="limpiarFiltros">

                    <select
                        v-model="filtroUbicacion"
                        aria-label="Filtrar por ubicación"
                    >
                        <option value="todos">
                            Todas las ubicaciones
                        </option>

                        <option value="bodega">
                            {{ nombreBodega }}
                        </option>

                        <option value="salida">
                            {{ nombreSalida }}
                        </option>

                        <option
                            v-if="stockOtrasUbicaciones > 0"
                            value="otras"
                        >
                            Otras ubicaciones
                        </option>
                    </select>

                    <select
                        v-model="filtroEstado"
                        aria-label="Filtrar por vencimiento"
                    >
                        <option value="todos">
                            Todos los vencimientos
                        </option>

                        <option value="vigente">
                            Vigentes
                        </option>

                        <option value="proximo_vencer">
                            Próximos a vencer
                        </option>

                        <option value="vencido">
                            Vencidos
                        </option>
                    </select>

                    <select
                        v-model="filtroExistencias"
                        aria-label="Filtrar por existencias"
                    >
                        <option value="todos">
                            Todas las existencias
                        </option>

                        <option value="con_stock">
                            Con existencias
                        </option>

                        <option value="sin_stock">
                            Sin existencias
                        </option>
                    </select>

                    </FiltrosModulo>

                <!-- TABLA -->

                <TablaModulo etiqueta="Lotes registrados" ancho-minimo="1100px">
                        <thead>
                            <tr>
                                <th>Código interno</th>
                                <th>Medicamento</th>
                                <th>Número de lote</th>
                                <th>Recepción</th>
                                <th>Vencimiento</th>
                                <th>Cantidad inicial</th>
                                <th>Bodega</th>
                                <th>
                                    {{ esCesfam
                                        ? 'Dispensación'
                                        : 'Vitrina' }}
                                </th>
                                <th v-if="stockOtrasUbicaciones > 0">
                                    Otras ubicaciones
                                </th>
                                <th>Stock total</th>
                                <th>Estado</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="lote in lotesPaginados"
                                :key="lote.id"
                            >
                                <td>
                                    <span class="codigo-interno">
                                        {{ lote.codigo_interno }}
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
                                                {{ lote.medicamento?.nombre
                                                    ?? 'Sin medicamento' }}
                                            </strong>

                                            <small
                                                v-if="textoPresentacion(lote.medicamento)"
                                                class="contenido-lote"
                                            >
                                                {{ textoPresentacion(lote.medicamento) }}
                                            </small>

                                            <small>
                                                {{ lote.medicamento?.codigo
                                                    ?? '—' }}
                                            </small>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="numero-lote">
                                        {{ lote.numero_lote }}
                                    </span>
                                </td>

                                <td>
                                    {{ fecha(lote.fecha_recepcion) }}
                                </td>

                                <td>
                                    {{ fecha(lote.fecha_vencimiento) }}
                                </td>

                                <td>
                                    {{ numero(lote.cantidad_inicial) }}
                                    <small class="unidad">unidades</small>
                                </td>

                                <td>
                                    <span
                                        class="stock-etiqueta"
                                        :class="{
                                            'stock-cero':
                                                Number(lote.stock_bodega) === 0
                                        }"
                                    >
                                        {{ numero(lote.stock_bodega) }}
                                    </span>

                                    <small class="unidad">unidades</small>
                                </td>

                                <td>
                                    <span
                                        class="stock-etiqueta"
                                        :class="{
                                            'stock-cero':
                                                Number(lote.stock_salida) === 0
                                        }"
                                    >
                                        {{ numero(lote.stock_salida) }}
                                    </span>

                                    <small class="unidad">unidades</small>
                                </td>

                                <td v-if="stockOtrasUbicaciones > 0">
                                    {{ numero(lote.stock_otras_ubicaciones) }}
                                </td>

                                <td>
                                    <strong class="existencia">
                                        {{ numero(lote.cantidad_disponible) }}
                                    </strong>

                                    <small class="unidad">unidades</small>

                                    <small
                                        v-if="Number(lote.diferencia_stock) !== 0"
                                        class="error"
                                    >
                                        Requiere revisión
                                    </small>
                                </td>

                                <td>
                                    <EstadoModulo :texto="estadoLote(lote).texto" :tipo="({vigente: 'success', proximo_vencer: 'warning', vencido: 'danger'})[lote.estado_vencimiento] || 'neutral'" />

                                    <small
                                        v-if="lote.medicamento?.activo === false"
                                        class="unidad"
                                    >
                                        Medicamento inactivo
                                    </small>
                                </td>
                            </tr>

                            <tr v-if="lotesFiltrados.length === 0">
                                <td
                                    :colspan="stockOtrasUbicaciones > 0
                                        ? 11
                                        : 10"
                                >
                                    <div class="sin-resultados">
                                        <div class="icono-seccion">
                                            <svg viewBox="0 0 24 24">
                                                <path :d="iconos.inventario" />
                                            </svg>
                                        </div>

                                        <strong>
                                            {{ totalLotes === 0
                                                ? 'No hay lotes registrados'
                                                : 'No se encontraron resultados' }}
                                        </strong>

                                        <p>
                                            {{ totalLotes === 0
                                                ? 'Registra un lote para comenzar.'
                                                : 'Intenta modificar los filtros.' }}
                                        </p>

                                        <button
                                            v-if="totalLotes > 0"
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

                <PaginacionModulo v-model:registrosPorPagina="registrosPorPagina" :pagina-actual="paginaActual" :total-paginas="totalPaginas" :total-registros="lotesFiltrados.length" :primer-registro="primerRegistro" :ultimo-registro="ultimoRegistro" @cambiar-pagina="paginaActual = $event" />
            </section>

            <!-- INFORMACIÓN COMPLEMENTARIA -->

            <section class="informacion-inventario">
                <div class="icono-seccion">
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.informacion" />
                    </svg>
                </div>

                <div>
                    <h3>Información sobre el inventario</h3>

                    <p>
                        Las existencias físicas incluyen las unidades
                        vencidas. Las unidades utilizables corresponden
                        a medicamentos activos con vencimiento posterior
                        a la fecha actual.
                    </p>

                    <p>
                        Las transferencias internas modifican la
                        distribución de existencias, pero no disminuyen
                        el stock total del lote.
                    </p>

                    <p>
                        {{ esCesfam
                            ? 'Las dispensaciones descuentan existencias del área de dispensación.'
                            : 'Las ventas descuentan existencias de la vitrina principal.' }}
                        Las salidas utilizan el método FEFO.
                    </p>
                </div>
            </section>
        </div>
    </FarmaLayout>
</template>

<style scoped>
.inventario-bento :deep(.fc-input) { min-width: 0; }

.modulo-inventario {
    --bento-light: var(--fc-light);
    --bento-accent: var(--fc-accent);
    color: var(--fc-text);
    min-width: 0;
}

.inventario-bento {
    display: grid;
    gap: 18px;
}

.modulo-inventario svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.bento-superior {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(260px, 1fr);
    gap: 16px;
}

.bento-superior :deep(.fc-encabezado-definitivo) {
    min-width: 0;
    border-radius: 14px;
}

.bento-superior :deep(.fc-acciones-modulo) {
    justify-content: flex-start;
}

.bento-superior :deep(.fc-acciones-modulo button) {
    max-width: 280px;
}

.bento-superior :deep(.fc-ilustracion-modulo svg) {
    width: 145px;
    height: 145px;
    max-width: 100%;
}

.bento-existencias,
.bento-distribucion,
.tarjeta,
.tarjeta-indicador,
.informacion-inventario {
    min-width: 0;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
}

.bento-existencias {
    display: grid;
    align-content: center;
    gap: 18px;
    padding: 22px;
}

.bento-titulo {
    display: grid;
    gap: 6px;
}

.bento-titulo h2,
.tarjeta-encabezado h2 {
    margin: 0;
    font-size: 18px;
    color: #111827 !important;
    font-weight: 800 !important;
    text-transform: none !important;
}

.bento-titulo span,
.tarjeta-encabezado p {
    color: var(--fc-muted);
    font-size: 12px;
}

.bento-grafico-contenido {
    display: flex;
    align-items: center;
    gap: 20px;
}

.bento-anillo {
    position: relative;
    width: 132px;
    height: 132px;
    flex-shrink: 0;
}

.bento-anillo > svg {
    width: 100%;
    height: 100%;
}

.bento-anillo-texto {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.bento-anillo-texto strong {
    font-size: 27px;
    font-weight: 900;
    color: var(--fc-heading);
}

.bento-anillo-texto small {
    color: var(--fc-muted);
    font-size: 11px;
}

.bento-existencias-datos {
    display: grid;
    gap: 7px;
}

.bento-existencias-datos span,
.bento-existencias-datos small {
    color: var(--fc-muted);
    font-size: 12px;
}

.bento-existencias-datos strong {
    color: var(--fc-primary);
    font-size: 28px;
    font-weight: 900;
}

.bento-existencias-pie {
    display: flex;
    align-items: center;
    gap: 8px;
    padding-top: 14px;
    border-top: 1px solid var(--fc-border);
    font-size: 12px;
    color: var(--fc-muted);
}

.bento-punto,
.estado i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
    flex-shrink: 0;
}

/* INDICADORES */

.indicadores {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

.tarjeta-indicador {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 18px;
}

.indicador-superior {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
}

.indicador-superior > span {
    font-size: 13px;
    font-weight: 700;
    color: var(--fc-muted);
}

.icono-indicador,
.icono-seccion,
.bento-escudo {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 9px;
    color: var(--fc-primary);
    background: var(--fc-light);
}

.icono-indicador svg,
.icono-seccion svg,
.bento-escudo svg,
.buscador svg,
.alerta-diferencia svg,
.mensaje-exito svg,
.aviso-formulario svg,
.ubicacion-recepcion svg,
.fc-icono-tematico {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.icono-indicador.verde {
    color: #166534;
    background: #E4F3E8;
}

.icono-indicador.naranja {
    color: #92400E;
    background: #FFF1DC;
}

.icono-indicador.rojo {
    color: #B91C1C;
    background: #FCE8E8;
}

.cantidad {
    color: var(--fc-heading);
    font-size: 32px;
    font-weight: 900;
    line-height: 1.1;
}

.tarjeta-indicador p {
    margin: 0;
    color: var(--fc-muted);
    font-size: 12px;
    line-height: 1.5;
}

/* ANÁLISIS DE INVENTARIO */

.bento-analisis {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 16px;
}

.bento-distribucion,
.bento-vencimientos {
    padding: 22px;
}

.bento-ubicaciones {
    display: grid;
    gap: 18px;
    margin: 24px 0;
}

.bento-ubicacion {
    display: grid;
    grid-template-columns: minmax(90px, 1fr) 2fr auto;
    align-items: center;
    gap: 12px;
    font-size: 13px;
    background: #FFFFFF !important;
    background-image: none !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 14px !important;
    box-shadow: none !important;
}

.bento-ubicacion-nombre {
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--fc-primary);
    text-align: left;
    font-weight: 700;
    cursor: pointer;
}

.bento-ubicacion-nombre:hover {
    text-decoration: underline;
}

.bento-barra {
    height: 9px;
    overflow: hidden;
    border-radius: 20px;
    background: #EEF2F5;
}

.bento-barra > div {
    height: 100%;
    border-radius: inherit;
    background: var(--fc-decoracion);
}

.bento-distribucion-pie {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding-top: 14px;
    border-top: 1px solid var(--fc-border);
    font-size: 13px;
}

.bento-nota {
    margin: 14px 0 0;
    font-size: 12px;
    line-height: 1.7;
    color: var(--fc-muted);
}

.bento-vencimientos {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 14px;
    border: 1px solid #C6E3CE;
    border-radius: 14px;
    background: linear-gradient(120deg, #E4F3E8, white);
    color: #166534;
}

.bento-vencimientos-titulo {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
    font-weight: 700;
}

.bento-escudo {
    background: rgba(255,255,255,.7);
    color: inherit;
}

.bento-vencimientos h2 {
    margin: 0;
    font-size: 21px;
    font-weight: 800;
}

.bento-vencimientos p {
    margin: 0;
    font-size: 13px;
    line-height: 1.7;
}

.bento-fefo {
    display: flex;
    align-items: center;
    gap: 8px;
    width: fit-content;
    padding: 7px 12px;
    border: 1px solid currentColor;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.bento-alerta-ambar {
    color: #92400E;
    border-color: #F0D8B0;
    background: linear-gradient(120deg, #FFF1DC, white);
}

.bento-alerta-roja {
    color: #B91C1C;
    border-color: #F2C7C7;
    background: linear-gradient(120deg, #FCE8E8, white);
}

/* FORMULARIO */

.formulario {
    display: grid;
    gap: 18px;
    padding: 22px;
}

.titulo-grupo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0;
    min-height: 64px;
    padding: 15px 18px;
    font-size: 15px;
    font-weight: 800;
    border-left: none !important;
    background: var(--fc-light) !important;
    background-image: none !important;
    border: none !important;
    border-radius: 18px !important;
    color: #111827 !important;
    box-shadow: none !important;
}

.titulo-grupo svg {
    width: 26px;
    height: 26px;
}

.campos-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.campo {
    display: grid;
    align-content: start;
    gap: 8px;
    min-width: 0;
}

.campo-completo {
    grid-column: 1 / -1;
}

.campo label {
    font-size: 13px;
    font-weight: 700;
    color: var(--fc-heading);
}

.campo input,
.campo select,
.filtros select,
.buscador input {
    width: 100%;
    min-width: 0;
    min-height: 44px;
    padding: 10px 12px;
    border: 1px solid #CBD5E1;
    background: white;
    color: var(--fc-text);
    font-size: 13px;
    border-radius: 14px !important;
}

.campo input:focus,
.campo select:focus,
.filtros select:focus,
.buscador input:focus {
    outline: 2px solid var(--fc-decoracion);
    outline-offset: 1px;
}

.obligatorio,
.error {
    color: #B91C1C;
}

.error {
    font-size: 12px;
}

.ayuda-contenido,
.unidad {
    color: var(--fc-muted);
    font-size: 11px;
}

.detalle-medicamento,
.ubicacion-recepcion,
.aviso-formulario {
    padding: 14px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: var(--fc-background);
    font-size: 13px;
}

.detalle-medicamento,
.ubicacion-recepcion > div {
    display: grid;
    gap: 5px;
}

.ubicacion-recepcion,
.aviso-formulario {
    display: flex;
    align-items: center;
    gap: 12px;
}

.formulario-inferior {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    padding-top: 18px;
    border-top: 1px solid var(--fc-border);
}

.acciones-formulario {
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
    min-height: 44px;
    padding: 10px 20px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    color: var(--fc-primary);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.boton-principal {
    background: var(--fc-accent);
    border-color: var(--fc-accent);
    color: white;
}

.boton-principal:hover {
    background: var(--fc-hover);
}

.boton-secundario:hover {
    background: var(--fc-light);
}

button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

/* CATÁLOGO */

.tarjeta {
    overflow: hidden;
}

.tarjeta-encabezado {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    padding: 20px 24px;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

.tarjeta-encabezado .icono-seccion {
    background: #FFFFFF !important;
    background-image: none !important;
    border-radius: 10px !important;
    color: var(--fc-primary) !important;
}

.tarjeta-encabezado .contador {
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

.tarjeta-encabezado h2 {
    font-size: 20px;
    color: #111827 !important;
    font-weight: 800 !important;
    text-transform: none !important;
}

.titulo-con-icono {
    display: flex;
    align-items: center;
    gap: 12px;
}

.tarjeta-encabezado p {
    margin: 5px 0 0;
}

.contador {
    padding: 7px 12px;
    border-radius: 7px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 12px;
    font-weight: 700;
}

.filtros {
    display: grid;
    grid-template-columns: minmax(200px, 1.5fr)
        repeat(3, minmax(120px, 1fr)) auto;
    align-items: center;
    gap: 10px;
    padding: 0 22px 20px;
}

.buscador {
    position: relative;
    min-width: 0;
}

.buscador svg {
    position: absolute;
    top: 12px;
    left: 12px;
    color: var(--fc-muted);
    pointer-events: none;
}

.buscador input {
    padding-left: 40px;
}

.tabla-contenedor,
.tabla-responsive,
.tabla-scroll {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

th {
    padding: 14px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-weight: 800;
    text-align: left;
    white-space: nowrap;
}

td {
    padding: 15px 14px;
    border-bottom: 1px solid #E2E8F0;
    vertical-align: middle;
    color: var(--fc-text);
}

tbody tr:hover {
    background: var(--fc-background);
}

td small {
    display: block;
    margin-top: 5px;
}

.estado,
.stock-etiqueta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 9px;
    border-radius: 6px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.estado.verde,
.estado.vigente,
.estado.estado-verde {
    background: #E4F3E8;
    color: #166534;
}

.estado.naranja,
.estado.proximo,
.estado.estado-naranja {
    background: #FFF1DC;
    color: #92400E;
}

.estado.rojo,
.estado.vencido,
.estado.estado-rojo {
    background: #FCE8E8;
    color: #B91C1C;
}

.stock-cero {
    color: #64748B;
    background: #F1F5F9;
}

.existencia {
    font-size: 15px;
    color: var(--fc-heading);
}

.tabla-inferior {
    padding: 18px 22px;
    color: var(--fc-muted);
    font-size: 12px;
}

.sin-resultados {
    display: grid;
    justify-items: center;
    gap: 12px;
    padding: 35px;
    text-align: center;
}

.sin-resultados p {
    color: var(--fc-muted);
}

/* MENSAJES */

.alerta-diferencia,
.mensaje-exito,
.informacion-inventario {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 18px;
    border-radius: 10px;
    font-size: 13px;
    line-height: 1.7;
}

.alerta-diferencia {
    background: #FFF1DC;
    border: 1px solid #F0D8B0;
    color: #92400E;
}

.mensaje-exito {
    align-items: center;
    background: #E4F3E8;
    border: 1px solid #C6E3CE;
    color: #166534;
}

.mensaje-exito button {
    margin-left: auto;
    border: 0;
    background: transparent;
    color: inherit;
    cursor: pointer;
}

.informacion-inventario h3 {
    margin: 0 0 8px;
    font-weight: 800;
    color: var(--fc-heading);
}

.informacion-inventario p {
    margin: 5px 0;
    color: var(--fc-muted);
}

/* RESPONSIVE */

@media (max-width: 1200px) {
    .indicadores {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .filtros {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 950px) {
    .bento-superior,
    .bento-analisis {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 600px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .campos-grid,
    .filtros {
        grid-template-columns: minmax(0, 1fr);
    }

    .bento-existencias,
    .bento-distribucion,
    .bento-vencimientos,
    .formulario {
        padding: 16px;
    }

    .bento-grafico-contenido {
        flex-wrap: wrap;
    }

    .tarjeta-indicador {
        padding: 14px;
    }

    .cantidad {
        font-size: 26px;
    }

    .bento-ubicacion {
        grid-template-columns: 1fr 1fr auto;
        background: #FFFFFF !important;
        background-image: none !important;
        border: 1px solid var(--fc-border) !important;
        border-radius: 14px !important;
        box-shadow: none !important;
    }
}

/* FC-INVENTARIO-SIMPLIFICADO */

.inventario-bento {
    display: flex;
    flex-direction: column;
    gap: 18px;
    min-width: 0;
}

/* Encabezado de ancho completo */

.inventario-bento .bento-superior {
    display: block !important;
    width: 100%;
    min-width: 0;
}

.inventario-bento .bento-superior > * {
    width: 100%;
    max-width: none;
    box-sizing: border-box;
}

/* Indicadores institucionales */

.inventario-bento .indicadores {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
    margin: 0;
}

.inventario-bento .indicadores :deep(.fc-stat) {
    min-height: 128px;
    padding: 16px;
}

/* Distribucion por ubicaciones */

.inventario-bento .bento-analisis {
    display: flex !important;
    flex-direction: column;
    align-items: stretch;
    gap: 14px;
    margin: 0;
    width: 100%;
    min-width: 0;
}

.inventario-bento .bento-analisis > * {
    width: 100%;
    min-width: 0;
    max-width: none;
    box-sizing: border-box;
}

.inventario-bento .bento-analisis
:deep(.fc-card) {
    min-height: 0 !important;
    height: auto;
    padding: 18px 22px;
}

.inventario-bento .bento-nota {
    margin: 8px 0 0;
    color: #4B5563;
    font-size: 13px;
    line-height: 1.6;
}

/* Tabla de inventario */

.inventario-bento .tarjeta {
    margin: 0;
    min-width: 0;
}

.inventario-bento .medicamento-nombre {
    display: flex !important;
    flex-direction: row;
    align-items: center;
    gap: 12px;
    text-align: left;
}

.inventario-bento .medicamento-icono {
    display: grid !important;
    place-items: center;
    width: 40px;
    height: 40px;
    min-width: 40px;
    flex-shrink: 0;
    border-radius: 9px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.inventario-bento .medicamento-icono svg {
    display: block;
    width: 21px;
    height: 21px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.inventario-bento .medicamento-nombre strong {
    display: block;
    color: #111827;
    font-weight: 700;
}

.inventario-bento .medicamento-nombre small {
    display: block;
    color: #64748B;
    font-size: 12px;
    line-height: 1.5;
}

/* Informacion complementaria */

.inventario-bento .informacion-inventario {
    padding: 16px 20px;
    margin: 0;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 12px;
}

.inventario-bento .informacion-inventario p {
    font-size: 13px;
    line-height: 1.6;
}

/* Adaptacion responsiva */

@media (max-width: 1200px) {
    .inventario-bento .indicadores {
        grid-template-columns:
            repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 750px) {
    .inventario-bento .indicadores {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 420px) {
    .inventario-bento .indicadores {
        grid-template-columns: minmax(0, 1fr);
    }
}

</style>