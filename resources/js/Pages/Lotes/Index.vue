<script setup>
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'

import { computed, ref, nextTick } from 'vue'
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


        <div class="modulo-inventario">


<EncabezadoModulo
    titulo="Inventario y lotes"
    descripcion="Supervisa las existencias de medicamentos por lote y ubicación. Consulta las cantidades disponibles, fechas de vencimiento y condiciones de almacenamiento, facilitando la rotación de productos mediante el método FEFO."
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
                        <h3 class="titulo-grupo"><svg class="fc-icono-tematico" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8v4H8zM7 7h10l2 4v10H5V11zM12 12v6M9 15h6"/></svg>
                            Información del medicamento
                        </h3>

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

                        <h3 class="titulo-grupo segundo-grupo"><svg class="fc-icono-tematico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5zM8 8h8M8 12h8M8 16h5"/></svg>
                            Recepción y vencimiento
                        </h3>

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
                <article
                    v-for="indicador in indicadores"
                    :key="indicador.titulo"
                    class="tarjeta-indicador"
                    :class="[
                        'indicador-' + indicador.color,
                        {
                            'indicador-sin-alertas':
                                indicador.cantidad === 0 &&
                                ['naranja', 'rojo'].includes(indicador.color)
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

                    <strong
                        class="cantidad"
                        :class="indicador.color"
                    >
                        {{ numero(indicador.cantidad) }}
                    </strong>

                    <p>{{ indicador.descripcion }}</p>
                </article>
            </section>

            <!-- INVENTARIO POR UBICACIONES -->

            <section class="tarjeta">
                <div class="tarjeta-encabezado">
                    <div class="titulo-con-icono">
                        <div class="icono-seccion">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.bodega" />
                            </svg>
                        </div>

                        <div>
                            <h2>Distribución del inventario</h2>
                            <p>
                                Existencias físicas por ubicación.
                            </p>
                        </div>
                    </div>

                    <span class="contador">
                        {{ numero(stockTotal) }} unidades
                    </span>
                </div>

                <div class="distribucion-contenido">
                    <div class="ubicaciones-grid">

                        <!-- BODEGA -->

                        <article class="ubicacion">
                            <div class="ubicacion-superior">
                                <div class="icono-ubicacion">
                                    <svg viewBox="0 0 24 24">
                                        <path :d="iconos.bodega" />
                                    </svg>
                                </div>

                                <span class="etiqueta-ubicacion">
                                    ALMACENAMIENTO
                                </span>
                            </div>

                            <h3>{{ nombreBodega }}</h3>

                            <strong class="stock-ubicacion">
                                {{ numero(stockBodega) }}
                            </strong>

                            <p>Unidades físicas almacenadas</p>

                            <div class="barra-ubicacion">
                                <div
                                    class="barra-bodega"
                                    :style="{
                                        width: porcentaje(stockBodega) + '%'
                                    }"
                                ></div>
                            </div>

                            <button
                                type="button"
                                class="boton-enlace"
                                @click="seleccionarUbicacion('bodega')"
                            >
                                Consultar existencias
                            </button>
                        </article>

                        <!-- VITRINA O DISPENSACIÓN -->

                        <article class="ubicacion">
                            <div class="ubicacion-superior">
                                <div class="icono-ubicacion">
                                    <svg viewBox="0 0 24 24">
                                        <path :d="iconos.vitrina" />
                                    </svg>
                                </div>

                                <span class="etiqueta-ubicacion">
                                    {{ esCesfam
                                        ? 'DISPENSACIÓN'
                                        : 'PUNTO DE VENTA' }}
                                </span>
                            </div>

                            <h3>{{ nombreSalida }}</h3>

                            <strong class="stock-ubicacion">
                                {{ numero(stockSalida) }}
                            </strong>

                            <p>
                                {{ numero(stockSalidaUtilizable) }}
                                unidades utilizables
                            </p>

                            <div class="barra-ubicacion">
                                <div
                                    class="barra-salida"
                                    :style="{
                                        width: porcentaje(stockSalida) + '%'
                                    }"
                                ></div>
                            </div>

                            <button
                                type="button"
                                class="boton-enlace"
                                @click="seleccionarUbicacion('salida')"
                            >
                                Consultar existencias
                            </button>
                        </article>
                    </div>

                    <div class="resumen-distribucion">
                        <div class="resumen-superior">
                            <strong>Distribución de existencias</strong>
                            <span>{{ numero(stockTotal) }} unidades</span>
                        </div>

                        <div class="barra-distribucion">
                            <div
                                class="barra-bodega"
                                :style="{
                                    width: porcentaje(stockBodega) + '%'
                                }"
                            ></div>

                            <div
                                class="barra-salida"
                                :style="{
                                    width: porcentaje(stockSalida) + '%'
                                }"
                            ></div>

                            <div
                                class="barra-otras"
                                :style="{
                                    width: porcentaje(stockOtrasUbicaciones) + '%'
                                }"
                            ></div>
                        </div>

                        <div class="leyenda">
                            <span>
                                <i class="punto-bodega"></i>
                                Bodega: {{ numero(stockBodega) }}
                            </span>

                            <span>
                                <i class="punto-salida"></i>
                                {{ esCesfam ? 'Dispensación' : 'Vitrina' }}:
                                {{ numero(stockSalida) }}
                            </span>

                            <span v-if="stockOtrasUbicaciones > 0">
                                <i class="punto-otras"></i>
                                Otras: {{ numero(stockOtrasUbicaciones) }}
                            </span>
                        </div>
                    </div>

                    <div class="aviso-formulario">
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.informacion" />
                        </svg>

                        <p>
                            Los nuevos lotes ingresan automáticamente
                            a {{ nombreBodega }}. Utiliza el módulo de
                            transferencias internas para distribuir las
                            existencias hacia {{ nombreSalida }}.
                        </p>
                    </div>
                </div>
            </section>

            <!-- ALERTA DE CONSISTENCIA -->

            <div
                v-if="lotesConDiferencias.length"
                class="alerta-diferencia"
                role="alert"
            >
                <svg viewBox="0 0 24 24">
                    <path :d="iconos.alerta" />
                </svg>

                <div>
                    <strong>Diferencias de inventario detectadas</strong>

                    <p>
                        {{ lotesConDiferencias.length }} lote(s)
                        presentan diferencias entre el stock registrado
                        y la suma de sus ubicaciones. Requieren revisión.
                    </p>
                </div>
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
                <div class="tarjeta-encabezado">
                    <div class="titulo-con-icono">
                        <div class="icono-seccion">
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

                <div class="filtros">
                    <div class="buscador">
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.buscar" />
                        </svg>

                        <input
                            v-model="busqueda"
                            type="search"
                            aria-label="Buscar código, medicamento o lote"
                            placeholder="Buscar código, medicamento o lote..."
                        />
                    </div>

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

                    <button
                        type="button"
                        class="boton-enlace"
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
                                v-for="lote in lotesFiltrados"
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
                                    <span
                                        class="estado"
                                        :class="estadoLote(lote).clase"
                                    >
                                        <i></i>
                                        {{ estadoLote(lote).texto }}
                                    </span>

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
                    </table>
                </div>

                <div class="tabla-inferior">
                    Mostrando {{ lotesFiltrados.length }}
                    de {{ totalLotes }} lotes
                </div>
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
.accesos-inventario {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.acceso-inventario {
    flex: 1 1 180px;
    padding: 18px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: white;
    color: var(--fc-primary);
    font-weight: 650;
    text-align: center;
}
.acceso-inventario:hover {
    background: var(--fc-light);
    border-color: var(--fc-accent);
}

.modulo-inventario {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
    padding-bottom: 55px;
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
    transition: all .2s ease;
}

button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

/* BOTONES */

.boton-principal,
.boton-secundario,
.boton-fefo {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 18px;
    border-radius: 9px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.boton-principal {
    background: var(--fc-accent);
    color: white;
}

.boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
}

.boton-secundario {
    border: 1px solid #e2e8f0;
    background: white;
    color: #475569;
}

.boton-secundario:hover {
    background: var(--fc-light);
}

.boton-enlace {
    color: var(--fc-accent);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    text-align: left;
}

.boton-enlace:hover {
    text-decoration: underline;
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

/* ENCABEZADO */

.panel-fefo {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    padding: 27px;
    border-radius: 15px;
    background: linear-gradient(
        115deg,
        var(--fc-primary),
        var(--fc-accent)
    );
    color: white;
}

.fefo-icono {
    display: grid;
    place-items: center;
    width: 64px;
    height: 64px;
    border: 1px solid rgba(255,255,255,.25);
    border-radius: 15px;
    background: rgba(255,255,255,.12);
}

.fefo-icono svg {
    width: 30px;
    height: 30px;
}

.fefo-texto {
    flex: 1;
    min-width: 200px;
}

.etiqueta {
    font-size: calc(10px * var(--fc-font-scale, 1));
    text-transform: uppercase;
    letter-spacing: 1.4px;
    font-weight: 600;
    opacity: .85;
}

.fefo-texto h2 {
    margin: 7px 0;
    font-size: calc(21px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.fefo-texto p {
    max-width: 650px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.8;
    color: rgba(255,255,255,.9);
}

.boton-fefo {
    border: 1px solid rgba(255,255,255,.3);
    background: rgba(255,255,255,.12);
    color: white;
}

.boton-fefo:hover {
    background: rgba(255,255,255,.22);
}

/* INDICADORES */

.indicadores {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

.tarjeta-indicador {
    min-width: 0;
    padding: 17px;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: white;
    box-shadow: 0 3px 15px rgba(15,23,42,.03);
}

.indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.indicador-superior > span {
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.icono-indicador,
.icono-seccion,
.icono-ubicacion,
.medicamento-icono {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    background: var(--fc-light);
    color: var(--fc-accent);
    border-radius: 10px;
}

.icono-indicador {
    width: 35px;
    height: 35px;
}

.icono-indicador.verde {
    background: #ecfdf5;
    color: #059669;
}

.icono-indicador.naranja {
    background: #fff7ed;
    color: #ea580c;
}

.icono-indicador.rojo {
    background: #fef2f2;
    color: #dc2626;
}

.cantidad {
    display: block;
    margin: 13px 0 6px;
    font-size: calc(30px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
    overflow-wrap: anywhere;
}

.cantidad.verde {
    color: #047857;
}

.cantidad.naranja {
    color: #c2410c;
}

.cantidad.rojo {
    color: #b91c1c;
}

.tarjeta-indicador p {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
    color: #64748b;
}

/* TARJETAS */

.tarjeta {
    min-width: 0;
    overflow: hidden;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    background: white;
    box-shadow: 0 3px 15px rgba(15,23,42,.03);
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
    width: 42px;
    height: 42px;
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

/* DISTRIBUCIÓN */

.distribucion-contenido {
    padding: 24px;
}

.ubicaciones-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.ubicacion {
    min-width: 0;
    padding: 22px;
    border: 1px solid var(--fc-border);
    border-radius: 13px;
    background: var(--fc-background);
}

.ubicacion-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 18px;
}

.icono-ubicacion {
    width: 46px;
    height: 46px;
    background: white;
    border: 1px solid var(--fc-border);
}

.icono-ubicacion svg {
    width: 24px;
    height: 24px;
}

.etiqueta-ubicacion {
    font-size: calc(9px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: 1px;
    color: var(--fc-accent);
}

.ubicacion h3 {
    color: var(--fc-primary);
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.stock-ubicacion {
    display: block;
    margin: 8px 0;
    color: var(--fc-primary);
    font-size: calc(36px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -1px;
}

.ubicacion p {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.barra-ubicacion {
    height: 8px;
    margin: 20px 0 15px;
    overflow: hidden;
    border-radius: 10px;
    background: #e2e8f0;
}

.barra-bodega,
.barra-salida,
.barra-otras {
    height: 100%;
    transition: width .3s ease;
}

.barra-bodega,
.punto-bodega {
    background: var(--fc-primary);
}

.barra-salida,
.punto-salida {
    background: var(--fc-accent);
}

.barra-otras,
.punto-otras {
    background: #94a3b8;
}

.resumen-distribucion {
    margin-top: 24px;
    padding: 20px;
    border: 1px solid #e2e8f0;
    border-radius: 11px;
}

.resumen-superior {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    color: #475569;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.resumen-superior strong {
    color: var(--fc-primary);
}

.barra-distribucion {
    display: flex;
    height: 15px;
    margin: 16px 0;
    overflow: hidden;
    border-radius: 8px;
    background: #e2e8f0;
}

.leyenda {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748b;
}

.leyenda span {
    display: flex;
    align-items: center;
    gap: 7px;
}

.leyenda i {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 3px;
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
    padding-bottom: 12px;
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
}

.campo input:focus,
.campo select:focus,
.filtros select:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.ubicacion-recepcion {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.ubicacion-recepcion strong {
    display: block;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.ubicacion-recepcion small {
    display: block;
    margin-top: 5px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748b;
}

.aviso-formulario {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
    padding: 15px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.7;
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

.formulario-inferior small {
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.acciones-formulario {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.error {
    display: block;
    margin-top: 6px;
    color: #dc2626;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* MENSAJES */

.mensaje-exito,
.alerta-diferencia {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    border-radius: 10px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

.mensaje-exito {
    border: 1px solid #bbf7d0;
    background: #ecfdf5;
    color: #166534;
}

.mensaje-exito span {
    flex: 1;
}

.alerta-diferencia {
    border: 1px solid #fed7aa;
    background: #fff7ed;
    color: #9a3412;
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
    min-width: 210px;
    gap: 10px;
    padding: 0 13px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: white;
    color: #94a3b8;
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

.buscador:focus-within {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.filtros select {
    width: auto;
    min-width: 150px;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* TABLA */

.tabla-contenedor {
    width: 100%;
    overflow-x: auto;
}

.tabla {
    width: 100%;
    min-width: 1120px;
    border-collapse: collapse;
    text-align: left;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.tabla thead {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.tabla th {
    padding: 15px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.tabla td {
    padding: 17px 15px;
    border-bottom: 1px solid #edf0f5;
    color: #475569;
    vertical-align: middle;
}

.tabla tbody tr:hover {
    background: var(--fc-background);
}

.medicamento-nombre {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 150px;
}

.medicamento-icono {
    width: 34px;
    height: 34px;
}

.medicamento-nombre strong {
    display: block;
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.medicamento-nombre small {
    display: block;
    margin-top: 4px;
    font-size: calc(10px * var(--fc-font-scale, 1));
    color: #64748b;
}

.numero-lote {
    display: inline-block;
    padding: 6px 8px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #f8fafc;
    font-size: calc(11px * var(--fc-font-scale, 1));
    white-space: nowrap;
}

.stock-etiqueta {
    display: inline-flex;
    justify-content: center;
    min-width: 38px;
    padding: 6px 10px;
    border-radius: 7px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.stock-cero {
    background: #f1f5f9;
    color: #94a3b8;
}

.existencia {
    color: var(--fc-primary);
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.unidad {
    display: block;
    margin-top: 4px;
    color: #64748b;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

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

.estado i {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.estado-verde {
    background: #ecfdf5;
    color: #047857;
}

.estado-naranja {
    background: #fff7ed;
    color: #c2410c;
}

.estado-rojo {
    background: #fef2f2;
    color: #b91c1c;
}

.estado-gris {
    background: #f1f5f9;
    color: #64748b;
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

/* INFORMACIÓN COMPLEMENTARIA */

.informacion-inventario {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 22px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: white;
}

.informacion-inventario h3 {
    margin-bottom: 8px;
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.informacion-inventario p {
    margin-top: 6px;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

/* ANIMACIONES */

.v-enter-active,
.v-leave-active {
    transition: opacity .25s, transform .25s;
}

.v-enter-from,
.v-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

/* RESPONSIVE */

@media (max-width: 1450px) {
    .indicadores {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 1050px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .ubicaciones-grid,
    .campos-grid {
        grid-template-columns: 1fr;
    }

    .indicadores {
        gap: 10px;
    }

    .tarjeta-indicador {
        padding: 13px;
    }

    .cantidad {
        font-size: calc(25px * var(--fc-font-scale, 1));
    }

    .panel-fefo {
        padding: 18px;
    }

    .fefo-texto h2 {
        font-size: calc(17px * var(--fc-font-scale, 1));
    }

    .boton-fefo {
        width: 100%;
    }

    .tarjeta-encabezado,
    .formulario,
    .distribucion-contenido,
    .filtros {
        padding: 16px;
    }

    .buscador {
        flex-basis: 100%;
    }

    .filtros select {
        flex: 1;
        min-width: 130px;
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

/* FC-INVENTARIO-FINAL */

.modulo-inventario {
    font-family: var(--fc-font);
    font-weight: 400;
    gap: 20px;
    padding-bottom: 30px;
}

/* ENCABEZADO DEL MODULO */

.panel-fefo {
    gap: 18px;
    padding: 22px 24px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.fefo-icono {
    width: 54px;
    height: 54px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: #FFFFFF;
    color: var(--fc-accent);
}

.fefo-icono svg {
    width: 27px;
    height: 27px;
}

.etiqueta {
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 500;
    letter-spacing: 1px;
    color: var(--fc-accent);
    opacity: 1;
}

.fefo-texto h2 {
    margin: 5px 0;
    font-size: calc(21px * var(--fc-font-scale, 1));
    font-weight: 600;
    letter-spacing: -.3px;
}

.fefo-texto p {
    color: #475569;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.boton-fefo {
    background: #FFFFFF;
    border: 1px solid var(--fc-border);
    color: var(--fc-accent);
    font-weight: 500;
    text-decoration: none;
}

.boton-fefo:hover {
    background: var(--fc-light);
    border-color: var(--fc-accent);
}

/* BOTONES */

.boton-principal,
.boton-secundario,
.boton-fefo {
    min-height: 40px;
    padding: 10px 16px;
    border-radius: 8px;
    font-family: var(--fc-font);
    font-weight: 500;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.boton-principal {
    background: var(--fc-accent);
    color: #FFFFFF;
}

.boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
}

.boton-enlace {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
}

button:focus-visible,
a:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

/* INDICADORES GENERALES */

.indicadores {
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 12px;
}

.tarjeta-indicador {
    position: relative;
    padding: 16px;
    overflow: hidden;
    border: 1px solid #E2E8F0;
    border-top: 3px solid var(--fc-accent);
    border-radius: 12px;
    background: #FFFFFF;
    box-shadow: 0 2px 8px rgba(15,23,42,.04);
}

.indicador-superior {
    align-items: flex-start;
}

.indicador-superior > span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
    color: #334155;
    line-height: 1.5;
}

.icono-indicador {
    width: 32px;
    height: 32px;
    border-radius: 8px;
}

.icono-indicador svg {
    width: 18px;
    height: 18px;
}

.cantidad {
    margin: 9px 0 5px;
    font-size: calc(36px * var(--fc-font-scale, 1));
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -.8px;
    font-variant-numeric: tabular-nums;
}

.tarjeta-indicador p {
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 400;
    line-height: 1.5;
}

.indicador-verde {
    border-top-color: #15803D;
}

.indicador-naranja {
    border-top-color: #EA580C;
    background: #FFFAF5;
}

.indicador-rojo {
    border-top-color: #DC2626;
    background: #FFFAFA;
}

.indicador-sin-alertas {
    border-top-color: #15803D;
    background: #FFFFFF;
}

.indicador-sin-alertas .cantidad {
    color: #15803D;
}

.indicador-sin-alertas .icono-indicador {
    background: #ECFDF5;
    color: #15803D;
}

/* TARJETAS GENERALES */

.tarjeta {
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(15,23,42,.04);
}

.tarjeta-encabezado {
    padding: 17px 20px;
    gap: 12px;
}

.tarjeta-encabezado h2 {
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.tarjeta-encabezado p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 400;
}

.icono-seccion {
    width: 38px;
    height: 38px;
    border-radius: 9px;
}

.contador {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
    border-radius: 6px;
    padding: 6px 10px;
}

/* DISTRIBUCION DE INVENTARIO */

.distribucion-contenido {
    padding: 18px 20px;
}

.ubicaciones-grid {
    gap: 14px;
}

.ubicacion {
    padding: 16px 18px;
    border-radius: 10px;
    background: #FFFFFF;
}

.ubicacion-superior {
    margin-bottom: 10px;
}

.icono-ubicacion {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: var(--fc-light);
    border: none;
}

.icono-ubicacion svg {
    width: 20px;
    height: 20px;
}

.etiqueta-ubicacion {
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 500;
    letter-spacing: .6px;
}

.ubicacion h3 {
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.stock-ubicacion {
    margin: 6px 0;
    font-size: calc(32px * var(--fc-font-scale, 1));
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.barra-ubicacion {
    height: 7px;
    margin: 12px 0 10px;
}

.barra-bodega,
.punto-bodega {
    background: var(--fc-accent);
}

.barra-salida,
.punto-salida {
    background: color-mix(
        in srgb,
        var(--fc-accent) 55%,
        white
    );
}

.resumen-distribucion {
    margin-top: 14px;
    padding: 14px 16px;
    background: #F8FAFC;
    border-radius: 9px;
}

.resumen-superior strong {
    font-weight: 600;
}

.barra-distribucion {
    height: 10px;
    margin: 12px 0;
}

.leyenda {
    font-size: calc(12px * var(--fc-font-scale, 1));
    gap: 16px;
}

.aviso-formulario {
    margin-top: 14px;
    padding: 12px 14px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    border-radius: 8px;
    line-height: 1.6;
}

/* FORMULARIO DE RECEPCION */

.formulario {
    padding: 20px;
}

.titulo-grupo {
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 600;
    margin-bottom: 16px;
    padding-bottom: 10px;
}

.segundo-grupo {
    margin-top: 22px;
}

.campos-grid {
    gap: 16px;
}

.campo label {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 500;
    margin-bottom: 7px;
}

.campo input,
.campo select,
.filtros select {
    min-height: 42px;
    font-family: var(--fc-font);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 400;
    border-radius: 8px;
    border-color: #CBD5E1;
}

.campo input::placeholder,
.buscador input::placeholder {
    color: #64748B;
}

.ubicacion-recepcion {
    padding: 13px;
    border-radius: 8px;
}

.ubicacion-recepcion strong {
    font-weight: 600;
}

.formulario-inferior {
    margin-top: 22px;
    padding-top: 18px;
}

.error {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* FILTROS */

.filtros {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 16px 20px;
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
}

.buscador {
    flex: 2 1 230px;
    min-width: 0;
    border-color: #CBD5E1;
}

.buscador input {
    min-height: 40px;
    font-family: var(--fc-font);
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.filtros select {
    flex: 1 1 155px;
    width: auto;
    min-width: 0;
    max-width: 100%;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.filtros .boton-enlace {
    padding: 10px 8px;
    white-space: nowrap;
}

/* TABLA DE LOTES */

.tabla {
    min-width: 980px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-variant-numeric: tabular-nums;
}

.tabla thead {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.tabla th {
    padding: 12px 10px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    line-height: 1.5;
    white-space: normal;
}

.tabla td {
    padding: 12px 10px;
    border-bottom: 1px solid #E2E8F0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 400;
}

.tabla tbody tr:nth-child(even) {
    background: #FAFBFC;
}

.tabla tbody tr:hover {
    background: var(--fc-light);
}

.medicamento-nombre {
    gap: 8px;
    min-width: 140px;
}

.medicamento-icono {
    width: 30px;
    height: 30px;
    border-radius: 7px;
}

.medicamento-icono svg {
    width: 17px;
    height: 17px;
}

.medicamento-nombre strong {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.medicamento-nombre small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    margin-top: 3px;
}

.numero-lote {
    padding: 4px 6px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 500;
    background: #F8FAFC;
    white-space: normal;
    overflow-wrap: anywhere;
}

.stock-etiqueta {
    padding: 4px 8px;
    min-width: 32px;
    border-radius: 6px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.stock-cero {
    background: #F1F5F9;
    color: #64748B;
}

.existencia {
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.unidad {
    margin-top: 3px;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.estado {
    padding: 5px 8px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 500;
    border-radius: 6px;
}

.tabla-inferior {
    padding: 13px 20px;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* MENSAJES OPERACIONALES */

.alerta-diferencia {
    border-left: 4px solid #EA580C;
    padding: 14px 16px;
}

.mensaje-exito {
    border-left: 4px solid #15803D;
    padding: 14px 16px;
}

/* INFORMACION COMPLEMENTARIA */

.informacion-inventario {
    padding: 16px 20px;
    background: #F8FAFC;
    border-color: #E2E8F0;
    border-radius: 10px;
}

.informacion-inventario h3 {
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.informacion-inventario p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

/* RESPONSIVE */

@media (max-width: 1450px) {
    .indicadores {
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }

    .tarjeta-indicador {
        padding: 13px;
    }

    .cantidad {
        font-size: calc(30px * var(--fc-font-scale, 1));
    }
}

@media (max-width: 1200px) {
    .indicadores {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 900px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .modulo-inventario {
        gap: 16px;
    }

    .panel-fefo {
        padding: 16px;
        gap: 12px;
    }

    .fefo-texto {
        min-width: 0;
        flex-basis: 100%;
    }

    .fefo-texto h2 {
        font-size: calc(18px * var(--fc-font-scale, 1));
    }

    .ubicaciones-grid,
    .campos-grid {
        grid-template-columns: 1fr;
    }

    .tarjeta-encabezado,
    .distribucion-contenido,
    .formulario,
    .filtros {
        padding: 14px;
    }

    .cantidad {
        font-size: calc(28px * var(--fc-font-scale, 1));
    }

    .buscador {
        flex-basis: 100%;
    }

    .filtros select {
        flex: 1 1 140px;
    }

    .boton-fefo {
        width: 100%;
    }
}

@media (max-width: 360px) {
    .indicadores {
        grid-template-columns: 1fr;
    }
}


/* FC-INVENTARIO-COMPACTO */

.modulo-inventario {
    container-type: inline-size;
    font-family: var(--fc-font, 'Lato', sans-serif);
    gap: 16px;
    padding-bottom: 24px;
}

/* ENCABEZADO */

.panel-fefo {
    padding: 16px 20px;
    gap: 14px;
    border-radius: 11px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
}

.fefo-icono {
    width: 44px;
    height: 44px;
    border-radius: 9px;
}

.fefo-icono svg {
    width: 23px;
    height: 23px;
}

.fefo-texto h2 {
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin: 3px 0;
}

.fefo-texto p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.etiqueta {
    font-size: calc(10px * var(--fc-font-scale, 1));
    letter-spacing: .5px;
}

/* ACCESOS RAPIDOS */

.accesos-inventario {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
    gap: 8px;
}

.acceso-inventario {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    text-decoration: none;
    background: #FFFFFF;
    border: 1px solid var(--fc-border);
    color: var(--fc-primary);
}

.acceso-inventario:hover {
    background: var(--fc-light);
    border-color: var(--fc-accent);
}

/* INDICADORES COMPACTOS */

.indicadores {
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 10px;
}

.tarjeta-indicador {
    min-height: 112px;
    padding: 13px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: #FFFFFF;
    box-shadow: 0 2px 6px rgba(15,23,42,.025);
}

.indicador-superior {
    align-items: center;
    gap: 6px;
}

.indicador-superior > span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    line-height: 1.3;
}

.icono-indicador {
    width: 29px;
    height: 29px;
    border-radius: 7px;
}

.icono-indicador svg {
    width: 16px;
    height: 16px;
}

.cantidad {
    font-size: calc(29px * var(--fc-font-scale, 1));
    margin: 6px 0 3px;
    letter-spacing: -.5px;
}

.tarjeta-indicador p {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.4;
}

.indicador-naranja,
.indicador-rojo,
.indicador-sin-alertas {
    background: #FFFFFF;
    border-color: var(--fc-border);
}

/* TARJETAS GENERALES */

.tarjeta {
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    box-shadow: 0 2px 6px rgba(15,23,42,.025);
}

.tarjeta-encabezado {
    padding: 14px 17px;
    gap: 10px;
    border-bottom-color: var(--fc-border);
}

.tarjeta-encabezado h2 {
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tarjeta-encabezado p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    margin-top: 3px;
}

.icono-seccion {
    width: 34px;
    height: 34px;
    border-radius: 8px;
}

.titulo-con-icono {
    gap: 10px;
}

/* DISTRIBUCION */

.distribucion-contenido {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
    align-items: stretch;
    gap: 12px;
    padding: 14px 17px;
}

.ubicaciones-grid {
    gap: 12px;
}

.ubicacion {
    padding: 13px 15px;
    background: var(--fc-background);
    border-radius: 9px;
}

.ubicacion-superior {
    margin-bottom: 7px;
}

.icono-ubicacion {
    width: 32px;
    height: 32px;
}

.etiqueta-ubicacion {
    font-size: calc(9px * var(--fc-font-scale, 1));
    letter-spacing: .3px;
}

.ubicacion h3 {
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.stock-ubicacion {
    font-size: calc(29px * var(--fc-font-scale, 1));
    margin: 4px 0;
}

.ubicacion p {
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.barra-ubicacion {
    height: 6px;
    margin: 10px 0;
}

.resumen-distribucion {
    display: flex;
    flex-direction: column;
    justify-content: center;
    margin: 0;
    padding: 15px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
}

.barra-distribucion {
    height: 9px;
    flex-shrink: 0;
    margin: 15px 0;
}

.leyenda {
    gap: 9px;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.distribucion-contenido > .aviso-formulario {
    grid-column: 1 / -1;
    margin-top: 0;
}

/* FORMULARIO */

.formulario {
    padding: 17px;
}

.titulo-grupo {
    background: var(--fc-light);
    color: var(--fc-primary);
    border: none;
    border-radius: 6px;
    padding: 9px 12px;
    margin-bottom: 12px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.segundo-grupo {
    margin-top: 17px;
}

.campos-grid {
    gap: 13px;
}

.campo label {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    margin-bottom: 6px;
}

.campo input,
.campo select,
.filtros select {
    min-height: 40px;
    padding: 9px 11px;
    border-color: var(--fc-border);
    border-radius: 7px;
}

.ubicacion-recepcion {
    padding: 10px 12px;
    background: var(--fc-background);
}

.aviso-formulario {
    padding: 10px 12px;
    margin-top: 12px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.formulario-inferior {
    margin-top: 17px;
    padding-top: 14px;
}

/* FILTROS Y TABLA */

.filtros {
    gap: 8px;
    padding: 12px 17px;
    background: var(--fc-background);
    border-bottom-color: var(--fc-border);
}

.buscador {
    border-color: var(--fc-border);
}

.tabla {
    min-width: 900px;
}

.tabla th {
    padding: 11px 9px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tabla td {
    padding: 11px 9px;
    border-bottom-color: var(--fc-border);
}

.tabla tbody tr:nth-child(even) {
    background: var(--fc-background);
}

.tabla tbody tr:hover {
    background: var(--fc-light);
}

.medicamento-nombre {
    gap: 8px;
}

.medicamento-nombre strong {
    font-weight: 700;
}

.stock-etiqueta {
    background: transparent;
    padding: 2px 5px;
    font-size: calc(14px * var(--fc-font-scale, 1));
}

.stock-cero {
    color: #64748B;
}

.estado {
    font-size: calc(11px * var(--fc-font-scale, 1));
    border-radius: 5px;
}

.tabla-inferior {
    padding: 11px 17px;
}

/* INFORMACION COMPLEMENTARIA */

.informacion-inventario {
    padding: 13px 16px;
    background: var(--fc-background);
    border-color: var(--fc-border);
}

.informacion-inventario p {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

/* ADAPTACION AL ESPACIO DISPONIBLE */

@container (max-width: 1050px) {
    .indicadores {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .distribucion-contenido {
        grid-template-columns: 1fr;
    }
}

@container (max-width: 600px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .ubicaciones-grid,
    .campos-grid {
        grid-template-columns: 1fr;
    }

    .panel-fefo,
    .formulario,
    .distribucion-contenido,
    .tarjeta-encabezado,
    .filtros {
        padding: 12px;
    }

    .cantidad {
        font-size: calc(25px * var(--fc-font-scale, 1));
    }

    .accesos-inventario {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@container (max-width: 320px) {
    .indicadores,
    .accesos-inventario {
        grid-template-columns: 1fr;
    }
}


/* FC-LOTES-CODIGO-CONTENIDO */

.codigo-interno {
    display: inline-block;
    padding: 5px 8px;
    border-radius: 5px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.detalle-medicamento {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-top: 9px;
    padding: 10px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: var(--fc-background);
}

.detalle-medicamento strong {
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.detalle-medicamento span {
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.ayuda-contenido {
    display: block;
    margin-top: 7px;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.medicamento-nombre .contenido-lote {
    color: var(--fc-accent);
    font-weight: 600;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.tabla {
    min-width: 1020px;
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


/* FC-LOTES-DEFINITIVO */

.modulo-inventario {
    display: flex;
    flex-direction: column;
    gap: 22px;
}

/* Encabezado principal */

.modulo-inventario :deep(.fc-modulo-banner) {
    margin-bottom: 0 !important;
    padding: 25px 28px !important;
    border: 1px solid var(--fc-border);
    border-radius: 9px !important;
    background: linear-gradient(
        110deg, var(--fc-light), white
    ) !important;
    box-shadow: 0 3px 12px #243b5308;
}

.modulo-inventario :deep(.fc-modulo-banner h2) {
    font-size: calc(26px * var(--fc-font-scale, 1));
    font-weight: 800;
}

/* Indicadores sin líneas superiores */

.modulo-inventario .indicadores {
    display: grid;
    grid-template-columns: repeat(
        auto-fit, minmax(165px, 1fr)
    ) !important;
    gap: 16px !important;
    margin: 0 !important;
}

.modulo-inventario .tarjeta-indicador {
    min-height: 155px !important;
    padding: 20px !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    background: white !important;
    box-shadow: 0 4px 14px #243b5309 !important;
}

.modulo-inventario .tarjeta-indicador::before,
.modulo-inventario .tarjeta-indicador::after {
    display: none !important;
    content: none !important;
}

.modulo-inventario .indicador-superior {
    display: flex;
    justify-content: space-between;
    align-items: center;
    min-height: 43px;
    gap: 10px;
}

.modulo-inventario .indicador-superior > span {
    color: #475569;
    font-weight: 700;
}

.modulo-inventario .icono-indicador {
    width: 43px !important;
    height: 43px !important;
    min-width: 43px;
    border-radius: 8px !important;
}

.modulo-inventario .icono-indicador svg {
    width: 23px;
    height: 23px;
}

.modulo-inventario .cantidad {
    font-size: calc(32px * var(--fc-font-scale, 1)) !important;
    line-height: 1.2;
}

.modulo-inventario .tarjeta-indicador p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

/* Tarjetas principales */

.modulo-inventario .tarjeta {
    margin: 0 !important;
    background: white;
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    box-shadow: 0 4px 14px #243b5309 !important;
    overflow: hidden;
}

.modulo-inventario .tarjeta-encabezado {
    padding: 20px 24px !important;
    background: linear-gradient(
        110deg, var(--fc-light), white
    ) !important;
    border-bottom: 1px solid var(--fc-border);
}

.modulo-inventario .tarjeta-encabezado h2 {
    color: var(--fc-primary);
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.modulo-inventario .icono-seccion {
    width: 43px !important;
    height: 43px !important;
    background: white;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 8px !important;
}

/* Distribución del inventario */

.modulo-inventario .distribucion-contenido {
    padding: 24px !important;
    gap: 18px;
}

.modulo-inventario .icono-ubicacion {
    width: 48px;
    height: 48px;
    border-radius: 8px;
    border: 1px solid var(--fc-border);
}

.modulo-inventario .aviso-formulario {
    padding: 14px 16px;
    border-radius: 7px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    color: var(--fc-primary);
    line-height: 1.6;
}

/* Buscadores y filtros */

.modulo-inventario .filtros {
    padding: 20px 24px;
    background: white;
    border-bottom: 1px solid var(--fc-border);
}

.modulo-inventario .filtros :is(input, select) {
    min-height: 44px;
    border: 1px solid var(--fc-border);
    border-radius: 5px !important;
    background: white;
}

/* Historial */

.modulo-inventario thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    font-weight: 800;
    padding: 15px !important;
    white-space: nowrap;
}

.modulo-inventario tbody td {
    padding: 16px 15px !important;
    vertical-align: middle;
}

.modulo-inventario tbody tr:nth-child(even) {
    background: var(--fc-background);
}

.modulo-inventario tbody tr:hover {
    background: var(--fc-light);
}

.modulo-inventario .tabla-inferior {
    padding: 15px 24px;
    background: var(--fc-background);
    border-top: 1px solid var(--fc-border);
}

/* Formulario emergente */

.lote-modal-interior {
    display: block !important;
    width: 100%;
    padding: 0 !important;
    margin: 0 !important;
    background: white;
    box-sizing: border-box;
}

.lote-modal-interior .formulario {
    padding: 24px !important;
    margin: 0 !important;
}

/* Banners internos sin numeración */

.lote-modal-interior .titulo-grupo {
    display: flex;
    align-items: center;
    gap: 12px;
    grid-column: 1 / -1;
    padding: 15px 17px;
    margin: 0 0 18px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-left: 3px solid var(--fc-accent);
    border-radius: 6px;
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.lote-modal-interior .segundo-grupo {
    margin-top: 22px;
}

.lote-modal-interior .titulo-grupo svg {
    width: 23px;
    height: 23px;
    flex-shrink: 0;
}

.lote-modal-interior .campos-grid {
    gap: 18px 20px;
}

.lote-modal-interior .campo label {
    color: #334155;
    font-weight: 700;
    margin-bottom: 8px;
}

.lote-modal-interior .campo :is(input, select, textarea) {
    min-height: 44px;
    border: 1px solid #CBD5E1;
    border-radius: 5px !important;
    box-sizing: border-box;
}

.lote-modal-interior .campo :is(input, select, textarea):focus {
    outline: none;
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.lote-modal-interior .campo .input-error {
    border-color: #DC2626 !important;
}

.lote-modal-interior .formulario-inferior {
    border-top: 1px solid var(--fc-border);
    padding-top: 18px;
    margin-top: 22px;
}

.lote-modal-interior .acciones-formulario {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    flex-wrap: wrap;
}

@media (max-width: 650px) {
    .lote-modal-interior .formulario {
        padding: 15px !important;
    }

    .lote-modal-interior .campos-grid {
        grid-template-columns: 1fr !important;
    }

    .modulo-inventario .indicadores {
        grid-template-columns: repeat(
            auto-fit, minmax(140px, 1fr)
        ) !important;
    }

    .modulo-inventario .distribucion-contenido {
        padding: 15px !important;
    }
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
