<script setup>
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'




import { computed, ref, watch } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

const props = defineProps({
    entorno: String,
    ubicaciones: {
        type: Array,
        default: () => [],
    },
    lotes: {
        type: Array,
        default: () => [],
    },
    transferencias: {
        type: Array,
        default: () => [],
    },
})

const mensajeExito = ref('')
const busqueda = ref('')
const mostrarFormulario = ref(false)

function alternarFormulario() {
    if (form.processing) return

    mostrarFormulario.value = !mostrarFormulario.value

    if (!mostrarFormulario.value) {
        limpiarFormulario()
    }
}

const form = useForm({
    lote_id: '',
    ubicacion_origen_id: '',
    ubicacion_destino_id: '',
    cantidad: '',
    motivo: '',
})

const nombreEntorno = computed(() =>
    props.entorno === 'cesfam'
        ? 'Farmacia Asistencial — CESFAM'
        : 'Farmacia Privada'
)

const loteSeleccionado = computed(() =>
    props.lotes.find(
        lote => Number(lote.id) === Number(form.lote_id)
    )
)

function stockEnUbicacion(id) {
    const stock = loteSeleccionado.value?.stocks?.find(
        item => Number(item.ubicacion_id) === Number(id)
    )

    return Number(stock?.cantidad ?? 0)
}

const origenesDisponibles = computed(() =>
    props.ubicaciones.filter(
        ubicacion => stockEnUbicacion(ubicacion.id) > 0
    )
)

const destinosDisponibles = computed(() =>
    props.ubicaciones.filter(
        ubicacion =>
            Number(ubicacion.id) !==
            Number(form.ubicacion_origen_id)
    )
)

const stockDisponible = computed(() =>
    stockEnUbicacion(form.ubicacion_origen_id)
)

const stockDestino = computed(() =>
    stockEnUbicacion(form.ubicacion_destino_id)
)

const formularioValido = computed(() =>
    Boolean(
        form.lote_id &&
        form.ubicacion_origen_id &&
        form.ubicacion_destino_id &&
        Number(form.ubicacion_origen_id) !==
            Number(form.ubicacion_destino_id) &&
        Number.isInteger(Number(form.cantidad)) &&
        Number(form.cantidad) > 0 &&
        Number(form.cantidad) <= stockDisponible.value &&
        form.motivo.trim().length > 0
    )
)

watch(() => form.lote_id, () => {
    form.ubicacion_origen_id = ''
    form.ubicacion_destino_id = ''
    form.cantidad = ''
})

watch(() => form.ubicacion_origen_id, () => {
    form.ubicacion_destino_id = ''
    form.cantidad = ''
})

const unidadesTransferidas = computed(() =>
    props.transferencias.reduce(
        (total, item) => total + Number(item.cantidad),
        0
    )
)

const transferenciasFiltradas = computed(() => {
    const texto = busqueda.value.trim().toLowerCase()

    return props.transferencias.filter(item => {
        const contenido = [
            item.codigo_interno,
            item.lote?.codigo_interno,
            item.lote?.medicamento?.nombre,
            item.lote?.medicamento?.codigo,
            textoPresentacion(item.lote?.medicamento),
            item.lote?.numero_lote,
            item.origen?.codigo,
            item.destino?.codigo,
            item.origen?.nombre,
            item.destino?.nombre,
            item.usuario?.name,
            item.motivo,
        ].join(' ').toLowerCase()

        return contenido.includes(texto)
    })
})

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

function formatearNumero(valor) {
    return Number(valor ?? 0).toLocaleString('es-CL')
}

function formatearFecha(valor) {
    if (!valor) return '—'

    return new Date(valor).toLocaleString('es-CL', {
        timeZone: 'America/Santiago',
        dateStyle: 'short',
        timeStyle: 'short',
    })
}

function registrarTransferencia() {
    if (!formularioValido.value || form.processing) return

    mensajeExito.value = ''

    form.post('/transferencias', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
            mostrarFormulario.value = false
            mensajeExito.value =
                'Transferencia registrada correctamente.'
        },
    })
}

function limpiarFormulario() {
    form.reset()
    form.clearErrors()
    mensajeExito.value = ''
}

// FC-TRANSFERENCIAS-ANALITICA

const trFechaChile = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Santiago',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
})

function trClaveFecha(fecha) {
    const valor = new Date(fecha)

    if (!fecha || Number.isNaN(valor.getTime())) {
        return ''
    }

    const partes = Object.fromEntries(
        trFechaChile.formatToParts(valor)
            .map(p => [p.type, p.value])
    )

    return `${partes.year}-${partes.month}-${partes.day}`
}

const trActividad = computed(() => {
    const hoy = trClaveFecha(new Date())
    const base = new Date(hoy + 'T12:00:00Z')

    const dias = Array.from({ length: 7 }, (_, i) => {
        const fecha = new Date(base)
        fecha.setUTCDate(fecha.getUTCDate() - (6 - i))

        const clave = fecha.toISOString().slice(0, 10)

        return {
            clave,
            etiqueta: fecha.toLocaleDateString('es-CL', {
                day: 'numeric',
                month: 'short',
                timeZone: 'UTC',
            }),
            cantidad: 0,
        }
    })

    const mapa = new Map(
        dias.map(dia => [dia.clave, dia])
    )

    props.transferencias.forEach(item => {
        const dia = mapa.get(trClaveFecha(item.created_at))

        if (dia) {
            dia.cantidad += Number(item.cantidad) || 0
        }
    })

    return dias
})

const trTotalSemana = computed(() =>
    trActividad.value.reduce(
        (total, dia) => total + dia.cantidad,
        0
    )
)

const trMaximoGrafico = computed(() => {
    const maximo = Math.max(
        0,
        ...trActividad.value.map(dia => dia.cantidad)
    )

    return Math.max(4, Math.ceil(maximo / 4) * 4)
})

const trPuntosGrafico = computed(() =>
    trActividad.value.map((dia, i) => ({
        ...dia,
        x: 44 + i * 64,
        y: 164 - (dia.cantidad / trMaximoGrafico.value) * 140,
    }))
)

const trLineaGrafico = computed(() =>
    trPuntosGrafico.value
        .map(p => `${p.x},${p.y}`)
        .join(' ')
)

const trAreaGrafico = computed(() =>
    `44,164 ${trLineaGrafico.value} 428,164`
)

const trDistribucion = computed(() => {
    const grupos = new Map()

    props.transferencias.forEach(item => {
        const nombre = item.destino?.nombre || 'Sin ubicación identificada'

        grupos.set(
            nombre,
            (grupos.get(nombre) || 0) +
            (Number(item.cantidad) || 0)
        )
    })

    return Array.from(grupos, ([nombre, cantidad]) => ({
        nombre,
        cantidad,
    })).sort((a, b) => b.cantidad - a.cantidad)
})

const trTotalDistribucion = computed(() =>
    trDistribucion.value.reduce(
        (total, item) => total + item.cantidad,
        0
    )
)

const trSegmentos = computed(() => {
    let acumulado = 0

    return trDistribucion.value.map((item, i) => {
        const porcentaje = trTotalDistribucion.value
            ? item.cantidad / trTotalDistribucion.value * 100
            : 0

        const segmento = {
            ...item,
            porcentaje,
            inicio: acumulado,
            color: `var(--tr-grafico-${i % 5 + 1})`,
        }

        acumulado += porcentaje

        return segmento
    })
})

const trFondoCircular = computed(() => {
    if (!trTotalDistribucion.value) {
        return 'var(--fc-border)'
    }

    return 'conic-gradient(' +
        trSegmentos.value.map(item =>
            `${item.color} ${item.inicio}% ${item.inicio + item.porcentaje}%`
        ).join(', ') + ')'
})

</script>

<template>
    <Head title="Transferencias de inventario" />

    <FarmaLayout v-slot="{ modulos }" :ocultar-encabezado="true"
        titulo="Transferencias de inventario"
    >


        <div class="modulo">



<div class="tr-vista-listado">



<EncabezadoModulo
    titulo="Transferencias"
    descripcion="Gestiona la distribución interna de medicamentos entre las ubicaciones de la farmacia. Permite consultar las existencias disponibles, registrar transferencias y mantener la trazabilidad de los desplazamientos de inventario."
    icono="M3 8h18l-4-4M21 8l-4 4M21 16H3l4-4M3 16l4 4"
    seccion="Logística e inventario"
    :modulos="modulos"
    :rutas="['/lotes', '/movimientos', '/transferencias', '/reposicion-stock']"
>
    <button
                    type="button"
                    class="boton-nueva-transferencia"
                    :disabled="form.processing"
                    :aria-expanded="mostrarFormulario"
                    aria-controls="formulario-transferencia"
                    @click="alternarFormulario"
                >
                    <svg
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    >
                        <path d="M5 12h14" />
                        <path v-if="!mostrarFormulario" d="M12 5v14" />
                    </svg>

                    {{ mostrarFormulario
                        ? 'Cancelar transferencia'
                        : 'Nueva transferencia' }}
                </button>
</EncabezadoModulo>
<div class="fc-registro-integrado">
<Transition name="tr-desplegar">

    <section
        v-if="mostrarFormulario"
        id="formulario-transferencia"
        class="tr-formulario-desplegable"
    >

        <header class="tr-desplegable-header">

            <div class="tr-desplegable-icono">
                <svg viewBox="0 0 24 24">
                    <path d="M3 7h18l-4-4M21 7l-4 4M21 17H3l4-4M3 17l4 4"/>
                </svg>
            </div>

            <div class="tr-desplegable-titulo">
                <h2>Registrar transferencia</h2>
                <p>
                    Completa los antecedentes del traslado
                    interno de medicamentos.
                </p>
            </div>

            <button
                type="button"
                class="tr-desplegable-cerrar"
                aria-label="Cerrar formulario"
                :disabled="form.processing"
                @click="alternarFormulario"
            >
                <svg viewBox="0 0 24 24">
                    <path d="M6 15l6-6 6 6"/>
                </svg>
            </button>

        </header>

        <div class="modulo tr-modal-interior tr-desplegable-contenido">

            <form
                    class="formulario tr-formulario-modal"
                    @submit.prevent="registrarTransferencia"
                >
                    <div class="campos-grid">


    <div class="tr-seccion campo-completo">
        <div class="tr-seccion-icono">
            <svg class="tr-icono" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M8 3h8v4H8zM7 7h10l2 4v10H5V11zM12 12v6M9 15h6"/>
    </svg>
        </div>
        <div>
            <h3>Medicamento y existencias</h3>
            <p>Selecciona el producto y el lote que deseas trasladar.</p>
        </div>
    </div>
    <div class="campo campo-completo">
                            <label for="lote">Medicamento y lote *</label>

                            <select
                                id="lote"
                                v-model="form.lote_id"
                                required
                            >
                                <option value="">
                                    Seleccionar medicamento y lote
                                </option>

                                <option
                                    v-for="lote in lotes"
                                    :key="lote.id"
                                    :value="lote.id"
                                >
                                    {{ lote.medicamento?.nombre }}
                                    {{ textoPresentacion(lote.medicamento)
                                        ? ' · ' + textoPresentacion(lote.medicamento)
                                        : '' }}
                                    {{ lote.codigo_interno
                                        ? ' · ' + lote.codigo_interno
                                        : '' }}
                                    — {{ lote.numero_lote }}
                                    ({{ lote.cantidad_disponible }} unidades)
                                </option>
                            </select>

                            <div
                                v-if="loteSeleccionado"
                                class="detalle-medicamento"
                            >
                                <strong>
                                    {{ loteSeleccionado.medicamento?.nombre }}
                                </strong>

                                <span>
                                    {{ textoPresentacion(loteSeleccionado.medicamento) }}
                                </span>

                                <small
                                    v-if="textoContenido(loteSeleccionado.medicamento)"
                                >
                                    Contenido por unidad:
                                    {{ textoContenido(loteSeleccionado.medicamento) }}.
                                    Las transferencias se realizan por unidades.
                                </small>
                            </div>

                            <small v-if="!lotes.length">
                                No existen lotes disponibles para transferir.
                            </small>
                        </div>

                        <!-- STOCK POR UBICACIÓN -->

                        <div
                            v-if="loteSeleccionado"
                            class="campo-completo"
                        >
                            <h3 class="titulo-stock">
                                Existencias actuales del lote
                            </h3>

                            <div class="stock-grid">
                                <article
                                    v-for="ubicacion in ubicaciones"
                                    :key="ubicacion.id"
                                    class="stock-ubicacion"
                                >
                                    <span>{{ ubicacion.nombre }}</span>

                                    <strong>
                                        {{
                                            formatearNumero(
                                                stockEnUbicacion(ubicacion.id)
                                            )
                                        }}
                                    </strong>

                                    <small>Unidades disponibles</small>
                                </article>
                            </div>
                        </div>


    <div class="tr-seccion campo-completo">
        <div class="tr-seccion-icono">
            <svg class="tr-icono" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 7h18l-4-4M21 7l-4 4M21 17H3l4-4M3 17l4 4"/>
    </svg>
        </div>
        <div>
            <h3>Origen y destino</h3>
            <p>Define las ubicaciones involucradas en el traslado.</p>
        </div>
    </div>
    <div class="campo">
                            <label for="origen">
                                Ubicación de origen *
                            </label>

                            <select
                                id="origen"
                                v-model="form.ubicacion_origen_id"
                                :disabled="!form.lote_id"
                                required
                            >
                                <option value="">
                                    Seleccionar origen
                                </option>

                                <option
                                    v-for="ubicacion in origenesDisponibles"
                                    :key="ubicacion.id"
                                    :value="ubicacion.id"
                                >
                                    {{ ubicacion.nombre }}
                                    ({{ stockEnUbicacion(ubicacion.id) }} disponibles)
                                </option>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="destino">
                                Ubicación de destino *
                            </label>

                            <select
                                id="destino"
                                v-model="form.ubicacion_destino_id"
                                :disabled="!form.ubicacion_origen_id"
                                required
                            >
                                <option value="">
                                    Seleccionar destino
                                </option>

                                <option
                                    v-for="ubicacion in destinosDisponibles"
                                    :key="ubicacion.id"
                                    :value="ubicacion.id"
                                >
                                    {{ ubicacion.nombre }}
                                </option>
                            </select>
                        </div>


    <div class="tr-seccion campo-completo">
        <div class="tr-seccion-icono">
            <svg class="tr-icono" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M5 3h10l4 4v14H5zM14 3v5h5M8 12h8M8 16h6"/>
    </svg>
        </div>
        <div>
            <h3>Detalles del traslado</h3>
            <p>Indica las unidades y el motivo de la transferencia.</p>
        </div>
    </div>
    <div class="campo">
                            <label for="cantidad">
                                Cantidad a transferir *
                            </label>

                            <input
                                id="cantidad"
                                v-model.number="form.cantidad"
                                type="number"
                                min="1"
                                step="1"
                                :max="stockDisponible"
                                :disabled="!form.ubicacion_origen_id"
                                required
                            />


                        </div>


    <div class="tr-stock-disponible">
        <div class="tr-stock-icono">
            <svg class="tr-icono" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/>
    </svg>
        </div>
        <div>
            <span>Stock disponible en origen</span>
            <strong>{{ formatearNumero(stockDisponible) }} unidades</strong>
        </div>
    </div>
    <div class="campo campo-completo">
                            <label for="motivo">
                                Motivo de la transferencia *
                            </label>

                            <textarea
                                id="motivo"
                                v-model="form.motivo"
                                maxlength="255"
                                placeholder="Ejemplo: Reposición de vitrina"
                                required
                            ></textarea>
                        </div>

                        <!-- PREVISUALIZACIÓN -->

                        <div
                            v-if="formularioValido"
                            class="previsualizacion campo-completo"
                        >
                            <h3>Resultado de la transferencia</h3>

                            <p>
                                Stock de origen:
                                {{ stockDisponible }}
                                →
                                {{ stockDisponible - Number(form.cantidad) }}
                            </p>

                            <p>
                                Stock de destino:
                                {{ stockDestino }}
                                →
                                {{ stockDestino + Number(form.cantidad) }}
                            </p>

                            <small>
                                El stock total del lote no cambiará.
                            </small>
                        </div>

                        <!-- ERRORES DEL SERVIDOR -->

                        <div
                            v-if="Object.keys(form.errors).length"
                            class="errores campo-completo"
                            role="alert"
                        >
                            <p
                                v-for="(error, campo) in form.errors"
                                :key="campo"
                            >
                                {{ error }}
                            </p>
                        </div>

                    </div>

                    <div class="acciones">
                        <button
                            type="button"
                            class="boton-secundario"
                            :disabled="form.processing"
                            @click="limpiarFormulario"
                        >
                            Limpiar
                        </button>

                        <button
                            type="submit"
                            class="boton-principal"
                            :disabled="
                                !formularioValido || form.processing
                            "
                        >
                            {{
                                form.processing
                                    ? 'Registrando...'
                                    : 'Registrar transferencia'
                            }}
                        </button>
                    </div>
                </form>

        </div>

    </section>

</Transition>
</div>



<!-- FC-FORMULARIO-DESPLEGABLE -->












            <!-- MENSAJE DE CONFIRMACIÓN -->

            <div
                v-if="mensajeExito"
                class="mensaje-exito"
                role="status"
            >
                {{ mensajeExito }}
            </div>

            <!-- INDICADORES -->



            <!-- INFORMACIÓN DEL ENTORNO -->


<section class="tr-distribucion">
    <header class="tr-distribucion-header">
        <div class="tr-distribucion-icono">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM8 12l3 3 5-6"/>
    </svg>

        </div>
        <div>
            <h2>Distribución interna de existencias</h2>
            <p>Traslado controlado y trazable de medicamentos.</p>
        </div>
    </header>

    <div class="tr-distribucion-flujo">

        <article class="tr-ubicacion">
            <div class="tr-ubicacion-icono">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 21V8l9-5 9 5v13H3zM7 21V12h10v9M7 16h10"/>
    </svg>

            </div>
            <div>
                <span>ALMACENAMIENTO</span>
                <h3>Bodega principal</h3>
                <p>Resguardo de existencias</p>
            </div>
        </article>

        <div class="tr-flujo-central">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 7h18l-4-4M21 7l-4 4M21 17H3l4-4M3 17l4 4"/>
    </svg>

            <span>Transferencia interna</span>
        </div>

        <article class="tr-ubicacion">
            <div class="tr-ubicacion-icono">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 9h18M5 9v12h14V9M3 9l2-6h14l2 6M9 21v-7h6v7"/>
    </svg>

            </div>
            <div>
                <span>OPERACIÓN FARMACÉUTICA</span>
                <h3>
                    {{ nombreEntorno === 'Farmacia Privada'
                        ? 'Vitrina principal'
                        : 'Área de dispensación' }}
                </h3>
                <p>Disponibilidad de medicamentos</p>
            </div>
        </article>

    </div>

    <div class="tr-distribucion-nota">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM8 12l3 3 5-6"/>
    </svg>

        <span>
            Los traslados no modifican el stock total del lote.
            Solo redistribuyen las existencias dentro del mismo entorno.
        </span>
    </div>
</section>


            <!-- FORMULARIO -->





            <!-- HISTORIAL -->


<section class="tr-analitica">

    <!-- ACTIVIDAD SEMANAL -->

    <article class="tr-grafico-card">

        <header class="tr-grafico-header">

            <div class="tr-grafico-icono">
                <svg viewBox="0 0 24 24">
                    <path d="M3 3v18h18M6 15l5-5 4 4 6-8"/>
                </svg>
            </div>

            <div>
                <h3>Actividad de transferencias</h3>
                <p>Unidades trasladadas por día</p>
            </div>

            <span class="tr-periodo">Últimos 7 días</span>

        </header>

        <div class="tr-grafico-resumen">
            <strong>{{ formatearNumero(trTotalSemana) }}</strong>
            <span>unidades durante el periodo</span>
        </div>

        <div class="tr-grafico-lineal">

            <svg
                viewBox="0 0 460 205"
                role="img"
                aria-label="Unidades transferidas durante los últimos siete días"
            >

                <g v-for="i in 5" :key="i">

                    <line
                        x1="44"
                        x2="428"
                        :y1="24 + (i - 1) * 35"
                        :y2="24 + (i - 1) * 35"
                        class="tr-linea-cuadricula"
                    />

                    <text
                        x="35"
                        :y="28 + (i - 1) * 35"
                        text-anchor="end"
                        class="tr-eje-texto"
                    >
                        {{ formatearNumero(
                            trMaximoGrafico * (5 - i) / 4
                        ) }}
                    </text>

                </g>

                <polygon
                    :points="trAreaGrafico"
                    class="tr-area-grafico"
                />

                <polyline
                    :points="trLineaGrafico"
                    class="tr-linea-grafico"
                />

                <g
                    v-for="punto in trPuntosGrafico"
                    :key="punto.clave"
                >

                    <circle
                        :cx="punto.x"
                        :cy="punto.y"
                        r="4"
                        class="tr-punto-grafico"
                    >
                        <title>
                            {{ punto.etiqueta }}:
                            {{ punto.cantidad }} unidades
                        </title>
                    </circle>

                    <text
                        v-if="punto.cantidad > 0"
                        :x="punto.x"
                        :y="punto.y - 10"
                        text-anchor="middle"
                        class="tr-valor-grafico"
                    >
                        {{ punto.cantidad }}
                    </text>

                    <text
                        :x="punto.x"
                        y="187"
                        text-anchor="middle"
                        class="tr-eje-texto"
                    >
                        {{ punto.etiqueta }}
                    </text>

                </g>

            </svg>

        </div>

        <footer class="tr-grafico-footer">
            <span class="tr-leyenda-linea"></span>
            Unidades transferidas

            <span v-if="!trTotalSemana" class="tr-sin-actividad">
                Sin actividad en este periodo
            </span>
        </footer>

    </article>

    <!-- DISTRIBUCIÓN POR DESTINO -->

    <article class="tr-grafico-card">

        <header class="tr-grafico-header">

            <div class="tr-grafico-icono">
                <svg viewBox="0 0 24 24">
                    <path d="M12 3v9h9A9 9 0 1 0 12 21V3zM15 2v7h7a8 8 0 0 0-7-7z"/>
                </svg>
            </div>

            <div>
                <h3>Distribución por destino</h3>
                <p>Unidades trasladadas por ubicación</p>
            </div>

        </header>

        <div class="tr-circular-contenedor">

            <div
                class="tr-circular"
                :style="{ background: trFondoCircular }"
                role="img"
                aria-label="Distribución de unidades por destino"
            >

                <div class="tr-circular-centro">
                    <strong>
                        {{ formatearNumero(trTotalDistribucion) }}
                    </strong>
                    <span>Unidades</span>
                </div>

            </div>

        </div>

        <div
            v-if="trSegmentos.length"
            class="tr-distribucion-leyenda"
        >

            <div
                v-for="item in trSegmentos"
                :key="item.nombre"
                class="tr-distribucion-fila"
            >

                <i :style="{ background: item.color }"></i>

                <span>{{ item.nombre }}</span>

                <strong>
                    {{ formatearNumero(item.cantidad) }} uds.
                </strong>

                <small>
                    {{ item.porcentaje.toFixed(1) }}%
                </small>

            </div>

        </div>

        <p v-else class="tr-grafico-vacio">
            Aún no existen transferencias registradas.
        </p>

        <footer class="tr-grafico-footer">
            Distribución del historial disponible
        </footer>

    </article>

</section>

<section class="tarjeta">
                <header class="tarjeta-encabezado">

    <h2 class="tr-titulo-tarjeta">
        <span class="tr-icono-tarjeta">
            <svg class="tr-icono" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 12a9 9 0 1 0 3-7M3 3v6h6M12 7v5l4 2"/>
    </svg>
        </span>
        Historial de transferencias
    </h2>


                    <p>
                        Consulta los movimientos internos registrados.
                    </p>
                </header>

                <div class="filtros"><svg class="tr-icono-buscar" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M10 17a7 7 0 1 0 0-14 7 7 0 0 0 0 14M15 15l6 6"/>
    </svg>
                    <input
                        v-model="busqueda"
                        type="search"
                        aria-label="Buscar transferencias"
                        placeholder="Buscar código, medicamento, lote..."
                    />
                </div>

                <div class="tabla-contenedor">
                    <table>
                        <thead>
                            <tr>
                            <th>Código</th>
                                <th>Fecha</th>
                                <th>Medicamento / Lote</th>
                                <th>Origen</th>
                                <th>Destino</th>
                                <th>Cantidad</th>
                                <th>Variación de stock</th>
                                <th>Responsable</th>
                                <th>Motivo</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="item in transferenciasFiltradas"
                                :key="item.id"
                            >
                            <td>
                                <span class="codigo-interno">
                                    {{ item.codigo_interno }}
                                </span>
                            </td>
                                <td>
                                    {{ formatearFecha(item.created_at) }}
                                </td>

                                <td>
                                    <strong>
                                        {{ item.lote?.medicamento?.nombre }}
                                <small
                                    v-if="textoPresentacion(item.lote?.medicamento)"
                                    class="contenido-medicamento"
                                >
                                    {{ textoPresentacion(item.lote?.medicamento) }}
                                </small>
                                    </strong>

                                    <small>
                                        {{ item.lote?.numero_lote }}
                                    </small>
                                </td>

                                <td>{{ item.origen?.nombre }}</td>
                                <td>{{ item.destino?.nombre }}</td>

                                <td>
                                    <span class="etiqueta-cantidad">
                                        {{ formatearNumero(item.cantidad) }}
                                    </span>
                                </td>

                                <td>
                                    <small>
                                        Origen:
                                        {{ item.stock_origen_anterior }}
                                        →
                                        {{ item.stock_origen_posterior }}
                                    </small>

                                    <small>
                                        Destino:
                                        {{ item.stock_destino_anterior }}
                                        →
                                        {{ item.stock_destino_posterior }}
                                    </small>
                                </td>

                                <td>{{ item.usuario?.name }}</td>
                                <td>{{ item.motivo }}</td>
                            </tr>

                            <tr v-if="!transferenciasFiltradas.length">
                                <td colspan="9" class="sin-resultados">
                                    No se encontraron transferencias.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="tabla-inferior">
                    Mostrando {{ transferenciasFiltradas.length }}
                    de {{ transferencias.length }} transferencias.
                </footer>
            </section>

        </div>
</div>
    </FarmaLayout>
</template>

<style scoped>
.modulo {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
}

.indicadores {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.indicador,
.tarjeta {
    background: white;
    border: 1px solid var(--fc-border, #e2e8f0);
    border-radius: 14px;
    box-shadow: 0 3px 15px rgba(15, 23, 42, 0.03);
    min-width: 0;
}

.indicador {
    padding: 21px;
}

.indicador span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
    font-weight: 600;
}

.indicador strong {
    display: block;
    font-size: calc(34px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
    margin: 10px 0;
}

small {
    display: block;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748b;
    line-height: 1.6;
}

.panel-informativo {
    padding: 24px;
    border-radius: 14px;
    background: linear-gradient(
        115deg,
        var(--fc-primary),
        var(--fc-accent)
    );
    color: white;
}

.panel-informativo h2 {
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin-bottom: 10px;
}

.panel-informativo p {
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

.tarjeta {
    overflow: hidden;
}

.tarjeta-encabezado {
    padding: 22px;
    border-bottom: 1px solid #edf0f5;
}

.tarjeta-encabezado h2 {
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
}

.tarjeta-encabezado p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
    margin-top: 6px;
}

.formulario {
    padding: 24px;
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
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    color: #475569;
    margin-bottom: 8px;
}

input,
select,
textarea {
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

input:focus,
select:focus,
textarea:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

input:disabled,
select:disabled {
    background: #f1f5f9;
    cursor: not-allowed;
}

textarea {
    min-height: 90px;
    resize: vertical;
}

.campo small {
    margin-top: 7px;
}

.titulo-stock {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
    margin-bottom: 12px;
}

.stock-grid {
    display: grid;
    grid-template-columns: repeat(
        auto-fit,
        minmax(160px, 1fr)
    );
    gap: 12px;
}

.stock-ubicacion {
    padding: 18px;
    border-radius: 10px;
    background: var(--fc-light, #f1f5f9);
    color: var(--fc-primary);
}

.stock-ubicacion span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.stock-ubicacion strong {
    display: block;
    font-size: calc(26px * var(--fc-font-scale, 1));
    margin: 8px 0;
}

.previsualizacion {
    padding: 18px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.9;
}

.previsualizacion h3 {
    font-weight: 700;
    margin-bottom: 8px;
}

.acciones {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 24px;
}

button {
    padding: 12px 18px;
    border-radius: 9px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
}

.boton-principal {
    background: var(--fc-accent);
    color: white;
}

.boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
}

.boton-secundario {
    background: white;
    color: #475569;
    border: 1px solid #e2e8f0;
}

button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.mensaje-exito {
    padding: 16px;
    border: 1px solid #bbf7d0;
    border-radius: 10px;
    background: #ecfdf5;
    color: #166534;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.errores {
    padding: 16px;
    border-radius: 10px;
    background: #fef2f2;
    color: #b91c1c;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.filtros {
    padding: 18px 22px;
}

.filtros input {
    max-width: 450px;
}

.tabla-contenedor {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

th {
    padding: 14px;
    background: #f8fafc;
    color: #64748b;
    font-weight: 600;
    white-space: nowrap;
}

td {
    padding: 15px 14px;
    border-bottom: 1px solid #edf0f5;
    color: #334155;
    vertical-align: middle;
}

td strong {
    display: block;
}

td small {
    white-space: nowrap;
}

.etiqueta-cantidad {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-weight: 700;
}

.sin-resultados {
    padding: 35px;
    text-align: center;
    color: #64748b;
}

.tabla-inferior {
    padding: 16px 22px;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

@media (max-width: 700px) {
    .indicadores,
    .campos-grid {
        grid-template-columns: 1fr;
    }

    .formulario,
    .tarjeta-encabezado {
        padding: 16px;
    }
}

/* FC-TRANSFERENCIAS-COMPACTO */

.modulo {
    container-type: inline-size;
    gap: 16px;
    font-family: var(--fc-font, 'Lato', sans-serif);
    color: #1E293B;
}

.acciones-modulo {
    display: flex;
    justify-content: flex-end;
}

.boton-nueva-transferencia {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 17px;
    border: 0;
    border-radius: 8px;
    background: var(--fc-accent);
    color: #FFFFFF;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    cursor: pointer;
    transition: background .2s;
}

.boton-nueva-transferencia:hover {
    background: var(--fc-hover);
}

.boton-nueva-transferencia:disabled {
    opacity: .6;
    cursor: not-allowed;
}

/* INDICADORES */

.indicadores {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.indicador {
    min-height: 108px;
    padding: 15px 17px;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    background: #FFFFFF;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.indicador span {
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.indicador strong {
    color: var(--fc-primary);
    font-size: calc(30px * var(--fc-font-scale, 1));
    line-height: 1.2;
    margin: 7px 0;
}

.indicador small {
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* PANEL INFORMATIVO */

.panel-informativo {
    padding: 15px 18px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.panel-informativo::before,
.panel-informativo::after {
    display: none;
    content: none;
}

.panel-informativo h2 {
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin-bottom: 6px;
}

.panel-informativo p {
    color: #526174;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

/* TARJETAS */

.tarjeta {
    background: #FFFFFF;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.tarjeta-encabezado {
    padding: 15px 18px;
    border-color: var(--fc-border);
}

.tarjeta-encabezado h2 {
    color: var(--fc-primary);
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tarjeta-encabezado p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748B;
    margin-top: 4px;
}

/* FORMULARIO */

.formulario {
    padding: 18px;
}

.campos-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.campo-completo {
    grid-column: 1 / -1;
}

.campo label {
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    margin-bottom: 6px;
}

.campo input,
.campo select,
.campo textarea {
    min-height: 40px;
    padding: 10px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    background: #FFFFFF;
}

.campo textarea {
    min-height: 76px;
}

.campo input:focus,
.campo select:focus,
.campo textarea:focus {
    outline: 2px solid var(--fc-light);
    border-color: var(--fc-accent);
}

.campo small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.detalle-medicamento {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 12px 14px;
    margin-top: 8px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
}

.detalle-medicamento strong {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.detalle-medicamento span,
.detalle-medicamento small {
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* STOCK POR UBICACIONES */

.titulo-stock {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin-bottom: 10px;
}

.stock-grid {
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px;
}

.stock-ubicacion {
    padding: 13px 15px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 9px;
}

.stock-ubicacion span {
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.stock-ubicacion strong {
    color: var(--fc-primary);
    font-size: calc(27px * var(--fc-font-scale, 1));
}

.stock-ubicacion small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748B;
}

/* BOTONES */

.boton-principal {
    background: var(--fc-accent);
    color: #FFFFFF;
    border-radius: 7px;
    padding: 10px 15px;
}

.boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
}

.boton-secundario {
    background: #FFFFFF;
    color: var(--fc-primary);
    border-color: var(--fc-border);
    border-radius: 7px;
    padding: 10px 15px;
}

/* HISTORIAL */

.tabla {
    min-width: 1050px;
}

.tabla th,
.tabla td {
    padding: 11px 10px;
    border-color: var(--fc-border);
}

.tabla th {
    background: var(--fc-background);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tabla td {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.tabla tbody tr:hover {
    background: var(--fc-light);
}

.codigo-interno {
    display: inline-block;
    padding: 5px 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border-radius: 5px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.contenido-medicamento {
    display: block;
    margin-top: 4px;
    color: var(--fc-accent);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    line-height: 1.5;
}

input[type="search"] {
    border-color: var(--fc-border);
    border-radius: 7px;
    min-height: 40px;
}

/* RESPONSIVE */

@container (max-width: 650px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .campos-grid {
        grid-template-columns: 1fr;
    }

    .formulario,
    .tarjeta-encabezado,
    .panel-informativo {
        padding: 13px;
    }

    .boton-nueva-transferencia {
        width: 100%;
    }
}

@container (max-width: 350px) {
    .indicadores {
        grid-template-columns: 1fr;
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


/* FC-TRANSFERENCIAS-DEFINITIVO */

.modulo {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding-top: 4px;
}

.tr-icono,
.tr-icono-buscar {
    width: 22px;
    height: 22px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* Indicadores */

.modulo .indicadores {
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    gap: 16px !important;
    margin: 0 !important;
}

.modulo .indicadores > .indicador {
    padding: 18px 20px !important;
    min-height: 140px !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 9px !important;
    background: white !important;
    box-shadow: 0 3px 12px #243b5308 !important;
}

.tr-indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.tr-indicador-superior > span {
    color: #475569;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tr-indicador-icono,
.tr-icono-tarjeta,
.tr-seccion-icono,
.tr-stock-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    border-radius: 7px;
    color: var(--fc-accent);
    background: var(--fc-light);
}

.modulo .indicador > strong {
    font-size: calc(30px * var(--fc-font-scale, 1)) !important;
    color: var(--fc-primary);
    line-height: 1.2;
}

.modulo .indicador > small {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
}

/* Aviso */

.modulo .panel-informativo {
    margin: 0 !important;
    padding: 15px 20px !important;
    background: var(--fc-light) !important;
    border: 1px solid var(--fc-border);
    border-left: 4px solid var(--fc-accent);
    border-radius: 7px;
}

.tr-titulo-aviso {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 7px;
    font-size: calc(14px * var(--fc-font-scale, 1)) !important;
}

.modulo .panel-informativo p {
    margin: 3px 0 0 32px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

/* Tarjetas y encabezados */

.modulo .tarjeta {
    margin: 0 !important;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 10px !important;
    box-shadow: 0 3px 12px #243b5308 !important;
    overflow: hidden;
}

.modulo .tarjeta-encabezado {
    padding: 19px 22px !important;
    background: white !important;
    border-bottom: 1px solid var(--fc-border);
}

.tr-titulo-tarjeta {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0;
}

.modulo .tarjeta-encabezado p {
    margin: 3px 0 0 52px;
    color: #64748b;
}

/* Formulario */

.modulo .formulario {
    padding: 22px !important;
}

.modulo .campos-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 20px;
}

.modulo .campo-completo {
    grid-column: 1 / -1;
}

.tr-seccion {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 16px;
    margin-top: 5px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-left: 3px solid var(--fc-accent);
    border-radius: 6px;
}

.tr-seccion:first-child {
    margin-top: 0;
}

.tr-seccion-icono {
    background: white;
    width: 36px;
    height: 36px;
    border: 1px solid var(--fc-border);
}

.tr-seccion h3 {
    color: var(--fc-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin: 0;
}

.tr-seccion p {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    margin: 4px 0 0;
}

.modulo .campo label {
    display: block;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin-bottom: 8px;
}

.modulo .campo :is(input, select, textarea) {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #cbd5e1;
    border-radius: 5px !important;
    padding: 11px 13px;
    background: white;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.modulo .campo :is(input, select) {
    height: 44px;
}

.modulo .campo textarea {
    min-height: 85px;
    resize: vertical;
}

.modulo .campo :is(input, select, textarea):focus {
    outline: none;
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.modulo .campo :is(input, select):disabled {
    background: #f1f5f9;
    cursor: not-allowed;
    color: #94a3b8;
}

/* Existencias */

.tr-stock-disponible {
    display: flex;
    align-items: center;
    align-self: end;
    gap: 13px;
    padding: 12px 16px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 7px;
}

.tr-stock-disponible span {
    display: block;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
    margin-bottom: 4px;
}

.tr-stock-disponible strong {
    color: var(--fc-primary);
    font-size: calc(19px * var(--fc-font-scale, 1));
}

.modulo .stock-ubicacion {
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    padding: 14px;
}

.modulo .previsualizacion {
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-left: 4px solid var(--fc-accent);
    padding: 18px;
    border-radius: 7px;
}

.modulo .acciones {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    border-top: 1px solid var(--fc-border);
    padding-top: 20px;
    margin-top: 22px;
}

/* Historial */

.modulo .filtros {
    position: relative;
    padding: 17px 22px;
    background: white;
}

.tr-icono-buscar {
    position: absolute;
    left: 35px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    width: 18px;
    height: 18px;
    pointer-events: none;
}

.modulo .filtros input {
    width: min(100%, 420px);
    min-height: 43px;
    padding-left: 39px !important;
    border: 1px solid var(--fc-border);
    border-radius: 5px !important;
}

.modulo .tabla-contenedor {
    overflow-x: auto;
}

.modulo table {
    width: 100%;
    border-collapse: collapse;
}

.modulo thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    white-space: nowrap;
    text-align: left;
    padding: 14px !important;
}

.modulo tbody td {
    padding: 14px !important;
    vertical-align: middle;
}

.modulo tbody tr:hover {
    background: var(--fc-background);
}

.modulo .codigo-interno,
.modulo .etiqueta-cantidad {
    display: inline-block;
    padding: 5px 9px;
    color: var(--fc-primary);
    background: var(--fc-light);
    border-radius: 5px;
    font-weight: 700;
    white-space: nowrap;
}

.modulo .tabla-inferior {
    padding: 14px 22px;
    border-top: 1px solid var(--fc-border);
    color: #64748b;
    background: var(--fc-background);
}

@media (max-width: 800px) {
    .modulo .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
}

@media (max-width: 600px) {
    .modulo .indicadores,
    .modulo .campos-grid {
        grid-template-columns: 1fr !important;
    }

    .modulo .formulario {
        padding: 15px !important;
    }

    .modulo .acciones {
        flex-wrap: wrap;
    }
}


/* FC-TRANSFERENCIAS-MODAL */

.tr-modal-interior {
    display: block;
    padding: 0 !important;
    margin: 0 !important;
    width: 100%;
    box-sizing: border-box;
}

.tr-modal-interior .tr-formulario-modal {
    padding: 22px 24px !important;
    margin: 0 !important;
}

.tr-modal-interior .acciones {
    position: sticky;
    bottom: -22px;
    z-index: 2;
    background: white;
    padding: 16px 0 !important;
    border-top: 1px solid var(--fc-border);
    margin-top: 22px;
}

.tr-modal-interior .tr-seccion {
    padding: 11px 14px;
}

.tr-modal-interior .campos-grid {
    gap: 16px;
}

@media (max-width: 600px) {
    .tr-modal-interior .tr-formulario-modal {
        padding: 15px !important;
    }

    .tr-modal-interior .acciones {
        bottom: -15px;
    }
}


/* FC-TRANSFERENCIAS-PREMIUM-FINAL */

.modulo {
    gap: 22px !important;
}

/* Encabezado principal */

.modulo :deep(.fc-modulo-banner) {
    margin-bottom: 0 !important;
    padding: 25px 28px !important;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        #ffffff
    ) !important;
    border-radius: 9px !important;
    border: 1px solid var(--fc-border);
    box-shadow: 0 3px 12px #243b5308;
}

.modulo :deep(.fc-modulo-banner h2) {
    font-size: calc(26px * var(--fc-font-scale, 1));
    font-weight: 800;
}

/* Indicadores */

.modulo .indicadores {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px !important;
    margin: 0 !important;
}

.modulo .indicadores > .indicador {
    position: relative;
    overflow: hidden;
    min-height: 155px !important;
    padding: 20px 22px !important;
    background: #ffffff !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    box-shadow: 0 4px 14px #243b5309 !important;
}

.modulo .indicadores > .indicador::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 3px;
    background: var(--fc-accent);
}

.tr-indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.tr-indicador-superior > span {
    font-weight: 700;
    color: #475569;
}

.tr-indicador-icono {
    width: 43px;
    height: 43px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

.modulo .indicador > strong {
    display: block;
    margin: 10px 0 7px;
    font-size: calc(32px * var(--fc-font-scale, 1)) !important;
    color: var(--fc-primary);
}

/* Distribución interna */

.tr-distribucion {
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 14px #243b5309;
}

.tr-distribucion-header {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px 24px;
    border-bottom: 1px solid var(--fc-border);
}

.tr-distribucion-icono,
.tr-ubicacion-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 46px;
    height: 46px;
    border-radius: 8px;
    color: var(--fc-primary);
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
}

.tr-distribucion svg {
    width: 24px;
    height: 24px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.tr-distribucion-header h2 {
    margin: 0;
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 800;
    color: var(--fc-primary);
}

.tr-distribucion-header p {
    margin: 5px 0 0;
    font-size: calc(13px * var(--fc-font-scale, 1));
    color: #64748b;
}

.tr-distribucion-flujo {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 145px minmax(0, 1fr);
    align-items: center;
    gap: 18px;
    padding: 24px;
}

.tr-ubicacion {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    min-height: 115px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: linear-gradient(
        120deg,
        var(--fc-light),
        white
    );
    box-sizing: border-box;
}

.tr-ubicacion-icono {
    width: 56px;
    height: 56px;
    background: white;
}

.tr-ubicacion-icono svg {
    width: 29px;
    height: 29px;
}

.tr-ubicacion span {
    color: var(--fc-accent);
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: .6px;
}

.tr-ubicacion h3 {
    color: var(--fc-primary);
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 800;
    margin: 6px 0;
}

.tr-ubicacion p {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    margin: 0;
}

.tr-flujo-central {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 9px;
    color: var(--fc-accent);
    text-align: center;
}

.tr-flujo-central svg {
    width: 36px;
    height: 36px;
}

.tr-flujo-central span {
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tr-distribucion-nota {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 24px;
    border-top: 1px solid var(--fc-border);
    background: var(--fc-background);
    color: #526779;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.tr-distribucion-nota svg {
    width: 19px;
    height: 19px;
    flex-shrink: 0;
    color: var(--fc-accent);
}

/* Historial */

.modulo .tarjeta {
    border: 1px solid var(--fc-border) !important;
    border-radius: 10px !important;
    box-shadow: 0 4px 14px #243b5309 !important;
}

.modulo .tarjeta-encabezado {
    padding: 20px 24px !important;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        white
    ) !important;
}

.modulo .filtros {
    padding: 20px 24px;
    border-bottom: 1px solid var(--fc-border);
}

.modulo .filtros input {
    min-height: 44px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 6px !important;
}

.modulo thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    padding: 15px !important;
    font-weight: 800;
}

.modulo tbody td {
    padding: 17px 15px !important;
    border-bottom: 1px solid #edf2f7;
}

.modulo tbody tr:nth-child(even) {
    background: var(--fc-background);
}

.modulo tbody tr:hover {
    background: var(--fc-light);
}

.modulo .codigo-interno {
    background: var(--fc-light);
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    padding: 6px 9px;
    border-radius: 5px;
    font-weight: 800;
}

/* Adaptación a pantallas pequeñas */

@media (max-width: 900px) {
    .tr-distribucion-flujo {
        grid-template-columns: 1fr;
    }

    .tr-flujo-central svg {
        transform: rotate(90deg);
    }
}

@media (max-width: 650px) {
    .modulo .indicadores {
        grid-template-columns: 1fr !important;
    }

    .tr-distribucion-flujo {
        padding: 15px;
    }

    .tr-ubicacion {
        padding: 15px;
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


/* FC-TRANSFERENCIAS-ANALITICA */

.tr-premium-banner {
    padding: 22px 26px;
    display: flex;
    flex-direction: column;
    gap: 16px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: linear-gradient(
        115deg,
        var(--fc-light),
        var(--fc-background)
    );
}

.tr-premium-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

.tr-premium-entorno {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 12px;
    border-radius: 5px;
    background: white;
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .5px;
}

.tr-premium-entorno i {
    width: 6px;
    height: 6px;
    background: var(--fc-accent);
    border-radius: 1px;
}

.tr-premium-categoria {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    color: var(--fc-primary);
}

.tr-premium-central {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
}

.tr-premium-texto {
    flex: 1;
    min-width: 0;
}

.tr-premium-titulo {
    display: flex;
    align-items: center;
    gap: 14px;
}

.tr-premium-titulo h2 {
    margin: 0;
    font-size: calc(25px * var(--fc-font-scale, 1));
    line-height: 1.3;
    font-weight: 800;
    color: var(--fc-primary);
}

.tr-premium-texto p {
    margin: 12px 0 0;
    color: #526779;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.tr-premium-icono,
.tr-premium-kpi-icono,
.tr-grafico-icono {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    border-radius: 7px;
    color: var(--fc-primary);
}

.tr-premium-icono {
    width: 49px;
    height: 49px;
    background: white;
}

.tr-premium-icono svg,
.tr-premium-kpi-icono svg,
.tr-grafico-icono svg,
.tr-premium-acciones span svg {
    width: 23px;
    height: 23px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.tr-premium-ilustracion {
    width: 115px;
    height: 85px;
    flex-shrink: 0;
    color: var(--fc-accent);
    opacity: .85;
}

.tr-premium-acciones {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.tr-premium-acciones > span {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 700;
    color: var(--fc-primary);
}

.tr-premium-acciones > span svg {
    width: 18px;
    height: 18px;
}

.tr-premium-acciones button {
    margin-left: auto;
    min-height: 45px;
}

.tr-premium-indicadores {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    padding: 16px 8px;
}

.tr-premium-indicadores article {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 4px 18px;
    min-width: 0;
}

.tr-premium-indicadores article + article {
    border-left: 1px solid var(--fc-border);
}

.tr-premium-kpi-icono {
    width: 43px;
    height: 43px;
    background: var(--fc-light);
}

.tr-premium-indicadores article > div:last-child {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.tr-premium-indicadores strong {
    color: var(--fc-primary);
    font-size: calc(29px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.1;
}

.tr-premium-indicadores span {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* GRÁFICOS */

.tr-analitica {
    --tr-grafico-1: var(--fc-accent);
    --tr-grafico-2: var(--fc-decoracion, #B8D7E8);
    --tr-grafico-3: #D6B67C;
    --tr-grafico-4: #94A3B8;
    --tr-grafico-5: #A6A2C7;

    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 18px;
    min-width: 0;
}

.tr-grafico-card {
    display: flex;
    flex-direction: column;
    min-width: 0;
    padding: 21px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(15,23,42,.025);
}

.tr-grafico-header {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.tr-grafico-icono {
    width: 39px;
    height: 39px;
    background: var(--fc-light);
}

.tr-grafico-header h3 {
    color: var(--fc-primary);
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 800;
    margin: 0;
}

.tr-grafico-header p {
    margin: 5px 0 0;
    color: #64748b;
    font-size: 12px;
}

.tr-periodo {
    margin-left: auto;
    padding: 7px 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border-radius: 5px;
    font-size: 11px;
    font-weight: 700;
}

.tr-grafico-resumen {
    display: flex;
    align-items: baseline;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 24px;
}

.tr-grafico-resumen strong {
    color: var(--fc-primary);
    font-size: 32px;
    font-weight: 800;
}

.tr-grafico-resumen span {
    font-size: 12px;
    color: #64748b;
}

.tr-grafico-lineal {
    margin: 12px 0;
    flex: 1;
    display: flex;
    align-items: center;
}

.tr-grafico-lineal svg {
    width: 100%;
    height: auto;
    overflow: visible;
}

.tr-linea-cuadricula {
    stroke: var(--fc-border);
    stroke-dasharray: 4 4;
}

.tr-eje-texto {
    fill: #64748b;
    font-size: 10px;
}

.tr-valor-grafico {
    fill: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
}

.tr-area-grafico {
    fill: var(--fc-light);
    opacity: .8;
}

.tr-linea-grafico {
    fill: none;
    stroke: var(--fc-accent);
    stroke-width: 2.5;
    stroke-linejoin: round;
    stroke-linecap: round;
}

.tr-punto-grafico {
    fill: white;
    stroke: var(--fc-accent);
    stroke-width: 2;
}

.tr-grafico-footer {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: auto;
    padding-top: 15px;
    border-top: 1px solid var(--fc-border);
    color: #64748b;
    font-size: 11px;
}

.tr-leyenda-linea {
    width: 20px;
    height: 3px;
    border-radius: 3px;
    background: var(--fc-accent);
}

.tr-sin-actividad {
    margin-left: auto;
}

.tr-circular-contenedor {
    display: flex;
    justify-content: center;
    padding: 23px 0;
}

.tr-circular {
    display: grid;
    place-items: center;
    width: 164px;
    height: 164px;
    border-radius: 50%;
}

.tr-circular-centro {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 116px;
    height: 116px;
    border-radius: 50%;
    background: white;
}

.tr-circular-centro strong {
    color: var(--fc-primary);
    font-size: 29px;
    font-weight: 800;
}

.tr-circular-centro span {
    color: #64748b;
    font-size: 12px;
}

.tr-distribucion-leyenda {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding-bottom: 18px;
}

.tr-distribucion-fila {
    display: grid;
    grid-template-columns: 10px minmax(0, 1fr) auto 48px;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    color: #475569;
}

.tr-distribucion-fila i {
    width: 10px;
    height: 10px;
    border-radius: 2px;
}

.tr-distribucion-fila strong {
    color: var(--fc-primary);
    white-space: nowrap;
}

.tr-distribucion-fila small {
    color: #64748b;
    text-align: right;
}

.tr-grafico-vacio {
    color: #64748b;
    text-align: center;
    font-size: 13px;
}

@media (max-width: 1050px) {
    .tr-analitica {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 800px) {
    .tr-premium-indicadores {
        grid-template-columns: 1fr;
        padding: 8px 16px;
    }

    .tr-premium-indicadores article {
        padding: 12px 0;
    }

    .tr-premium-indicadores article + article {
        border-left: 0;
        border-top: 1px solid var(--fc-border);
    }

    .tr-premium-titulo h2 {
        font-size: 22px;
    }
}

@media (max-width: 550px) {
    .tr-premium-banner {
        padding: 17px;
    }

    .tr-premium-ilustracion {
        width: 65px;
        height: 65px;
    }

    .tr-premium-acciones button {
        width: 100%;
    }

    .tr-grafico-card {
        padding: 16px;
    }
}


/* FC-FORMULARIO-INTEGRADO */

.tr-vista-listado,
.tr-vista-registro {
    display: flex;
    flex-direction: column;
    gap: 20px;
    min-width: 0;
    width: 100%;
}

.tr-volver {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    align-self: flex-start;
    padding: 10px 0;
    border: 0;
    background: transparent;
    color: var(--fc-accent);
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}

.tr-volver svg,
.tr-registro-icono svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.tr-registro-banner {
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 25px 28px;
    background: linear-gradient(
        115deg,
        var(--fc-light),
        var(--fc-background)
    );
    border: 1px solid var(--fc-border);
    border-radius: 9px;
}

.tr-registro-entorno {
    align-self: flex-start;
    padding: 8px 12px;
    background: white;
    border-radius: 5px;
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.tr-registro-titulo {
    display: flex;
    align-items: center;
    gap: 15px;
}

.tr-registro-icono {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    background: white;
    border-radius: 7px;
    color: var(--fc-primary);
}

.tr-registro-titulo h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: 27px;
    font-weight: 800;
}

.tr-registro-titulo p {
    margin: 7px 0 0;
    color: #64748b;
    font-size: 14px;
}

.tr-registro-contenido {
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    padding: 28px;
}

.tr-vista-registro .tr-modal-interior {
    width: 100%;
    max-width: none;
    padding: 0;
    margin: 0;
    background: transparent;
}

.tr-vista-registro .tr-formulario-modal {
    padding: 0;
    margin: 0;
    border: 0;
    box-shadow: none;
}

.tr-vista-registro .campos-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}

.tr-vista-registro .acciones {
    position: static !important;
    margin-top: 25px;
    padding: 20px 0 0;
    border-top: 1px solid var(--fc-border);
    background: white;
}

@media (max-width: 700px) {
    .tr-registro-contenido {
        padding: 18px;
    }

    .tr-vista-registro .campos-grid {
        grid-template-columns: 1fr;
    }
}


/* FC-FORMULARIO-DESPLEGABLE */

.tr-formulario-desplegable {
    display: block;
    width: 100%;
    min-width: 0;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    box-sizing: border-box;
    box-shadow: 0 3px 12px rgba(15,23,42,.035);
    scroll-margin-top: 100px;
}

.tr-desplegable-header {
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
    border-radius: 9px 9px 0 0;
}

.tr-desplegable-icono {
    display: grid;
    place-items: center;
    width: 45px;
    height: 45px;
    flex-shrink: 0;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    color: var(--fc-primary);
}

.tr-desplegable-icono svg,
.tr-desplegable-cerrar svg {
    width: 23px;
    height: 23px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.tr-desplegable-titulo {
    flex: 1;
    min-width: 0;
}

.tr-desplegable-titulo h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(20px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.tr-desplegable-titulo p {
    margin: 6px 0 0;
    color: #64748b;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.tr-desplegable-cerrar {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    border-radius: 5px;
    background: white;
    color: var(--fc-primary);
    cursor: pointer;
}

.tr-desplegable-cerrar:hover:not(:disabled) {
    background: var(--fc-light);
}

.tr-desplegable-cerrar:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.tr-formulario-desplegable .tr-desplegable-contenido {
    display: block;
    width: 100%;
    max-width: none;
    margin: 0;
    padding: 24px;
    box-sizing: border-box;
    background: white;
    border-radius: 0 0 9px 9px;
}

.tr-formulario-desplegable .tr-formulario-modal {
    width: 100%;
    max-width: none;
    padding: 0;
    margin: 0;
    border: 0;
    box-shadow: none;
}

.tr-formulario-desplegable .campos-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px 24px;
}

.tr-formulario-desplegable .campo-completo {
    grid-column: 1 / -1;
}

.tr-formulario-desplegable .acciones {
    position: static !important;
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 12px;
    margin: 24px 0 0;
    padding: 20px 0 0;
    border-top: 1px solid var(--fc-border);
    background: white;
    box-shadow: none;
}

.tr-desplegar-enter-active,
.tr-desplegar-leave-active {
    transition:
        opacity .22s ease,
        transform .22s ease;
}

.tr-desplegar-enter-from,
.tr-desplegar-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

@media (max-width: 700px) {
    .tr-desplegable-header {
        padding: 16px;
    }

    .tr-formulario-desplegable .tr-desplegable-contenido {
        padding: 18px;
    }

    .tr-formulario-desplegable .campos-grid {
        grid-template-columns: 1fr;
    }
}

@media (prefers-reduced-motion: reduce) {
    .tr-desplegar-enter-active,
    .tr-desplegar-leave-active {
        transition: none;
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
