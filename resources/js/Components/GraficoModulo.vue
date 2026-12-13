<script setup>
import {
    computed,
    ref,
    watch,
    onMounted,
    onBeforeUnmount,
    nextTick
} from 'vue'

import { usePage } from '@inertiajs/vue3'
import Chart from 'chart.js/auto'

const props = defineProps({
    titulo: {
        type: String,
        required: true
    },

    descripcion: {
        type: String,
        default: ''
    },

    tipo: {
        type: String,
        default: 'dona',
        validator: valor => [
            'dona',
            'barras',
            'actividad'
        ].includes(valor)
    },

    datos: {
        type: Array,
        default: () => []
    },

    etiquetas: {
        type: Array,
        default: () => []
    },

    series: {
        type: Array,
        default: () => []
    },

    unidad: {
        type: String,
        default: 'Registros'
    },

    interactivo: {
        type: Boolean,
        default: false
    },

    seleccionado: {
        type: [String, Number],
        default: null
    },

    mensajeVacio: {
        type: String,
        default: 'No existen datos para mostrar.'
    }
})

const emit = defineEmits(['seleccionar'])

const page = usePage()

const contenedor = ref(null)
const canvas = ref(null)

let grafico = null
let montado = false

const paleta = computed(() => {
    return page.props.entorno === 'cesfam'
        ? [
            '#594475',
            '#70568F',
            '#8C72AD',
            '#CBB8E6',
            '#CBB8E6',
            '#DED0F0',
            '#EDE5F7'
        ]
        : [
            '#294E82',
            '#3B659B',
            '#507DB5',
            '#789FCE',
            '#A9C9ED',
            '#C5DDF5',
            '#DCEBFA'
        ]
})

function numero(valor) {
    return Number(valor || 0).toLocaleString('es-CL')
}

function cantidad(valor) {
    const resultado = Number(valor)

    return Number.isFinite(resultado)
        ? Math.max(0, resultado)
        : 0
}

const registros = computed(() =>
    props.datos.map((dato, indice) => ({
        etiqueta: dato.etiqueta,
        valor: cantidad(dato.valor),
        clave: dato.clave ?? indice,
        color: paleta.value[indice % paleta.value.length]
    }))
)

const total = computed(() =>
    registros.value.reduce(
        (suma, dato) => suma + dato.valor,
        0
    )
)

const sinDatos = computed(() => {
    if (props.tipo === 'actividad') {
        return !props.series.some(serie =>
            serie.valores?.some(valor => cantidad(valor) > 0)
        )
    }

    return total.value === 0
})

function porcentaje(valor) {
    return total.value > 0
        ? Math.round(valor / total.value * 100)
        : 0
}

function seleccionar(dato) {
    if (props.interactivo) {
        emit('seleccionar', dato.clave)
    }
}

function destruirGrafico() {
    grafico?.destroy()
    grafico = null
}

function colorVariable(nombre, respaldo) {
    if (!contenedor.value) return respaldo

    return getComputedStyle(contenedor.value)
        .getPropertyValue(nombre)
        .trim() || respaldo
}

async function dibujarGrafico() {
    await nextTick()

    if (!montado) return

    destruirGrafico()

    if (!canvas.value || props.tipo === 'barras') {
        return
    }

    const colorTexto = colorVariable(
        '--fc-muted',
        '#64748B'
    )

    const colorBorde = colorVariable(
        '--fc-border',
        '#DCE5EB'
    )

    const colorVacio = colorVariable(
        '--fc-line',
        '#E8EEF2'
    )

    const reducirMovimiento = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches

    const fuente = {
        family: 'Lato, Arial, sans-serif',
        size: 12
    }

    const opciones = {
        responsive: true,
        maintainAspectRatio: false,

        animation: reducirMovimiento
            ? false
            : { duration: 300 },

        plugins: {
            legend: {
                display: false
            },

            tooltip: {
                enabled: !sinDatos.value,
                padding: 10,
                cornerRadius: 7,
                backgroundColor: '#243746',

                callbacks: {
                    label(contexto) {
                        const valor = cantidad(contexto.raw)

                        if (props.tipo === 'dona') {
                            return `${contexto.label}: ${
                                numero(valor)
                            } (${porcentaje(valor)}%)`
                        }

                        return `${contexto.dataset.label}: ${
                            numero(valor)
                        } ${props.unidad.toLowerCase()}`
                    }
                }
            }
        }
    }

    if (props.tipo === 'dona') {
        grafico = new Chart(canvas.value, {
            type: 'doughnut',

            data: {
                labels: sinDatos.value
                    ? ['Sin datos']
                    : registros.value.map(dato => dato.etiqueta),

                datasets: [{
                    data: sinDatos.value
                        ? [1]
                        : registros.value.map(dato => dato.valor),

                    backgroundColor: sinDatos.value
                        ? [colorVacio]
                        : registros.value.map(dato => dato.color),

                    borderWidth: 0,
                    hoverOffset: sinDatos.value ? 0 : 4
                }]
            },

            options: {
                ...opciones,
                cutout: '72%',

                layout: {
                    padding: 5
                },

                onClick(evento, elementos) {
                    if (
                        props.interactivo &&
                        !sinDatos.value &&
                        elementos.length
                    ) {
                        const dato = registros.value[
                            elementos[0].index
                        ]

                        if (dato) seleccionar(dato)
                    }
                }
            }
        })

        return
    }

    grafico = new Chart(canvas.value, {
        type: 'bar',

        data: {
            labels: props.etiquetas,

            datasets: props.series.map((serie, indice) => ({
                label: serie.etiqueta,
                data: (serie.valores || []).map(cantidad),

                backgroundColor:
                    paleta.value[indice % paleta.value.length],

                borderRadius: 4,
                maxBarThickness: 25
            }))
        },

        options: {
            ...opciones,

            interaction: {
                mode: 'index',
                intersect: false
            },

            scales: {
                x: {
                    grid: {
                        display: false
                    },

                    border: {
                        display: false
                    },

                    ticks: {
                        color: colorTexto,
                        font: fuente,
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 7
                    }
                },

                y: {
                    beginAtZero: true,

                    grid: {
                        color: colorBorde
                    },

                    border: {
                        display: false
                    },

                    ticks: {
                        color: colorTexto,
                        font: fuente,
                        precision: 0,
                        maxTicksLimit: 5
                    }
                }
            }
        }
    })
}

onMounted(() => {
    montado = true
    dibujarGrafico()
})

watch(
    [
        registros,
        paleta,
        () => props.tipo,
        () => props.etiquetas,
        () => props.series,
        () => props.unidad
    ],
    dibujarGrafico,
    {
        deep: true,
        flush: 'post'
    }
)

onBeforeUnmount(() => {
    montado = false
    destruirGrafico()
})
</script>

<template>
    <article
        ref="contenedor"
        class="fc-grafico-compartido"
    >

        <!-- Encabezado -->

        <header class="gc-encabezado fc-panel-header">

            <div class="gc-icono fc-panel-header-icon">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path
                        v-if="tipo === 'dona'"
                        d="M11 3v10h10M21 15a9 9 0 1 1-12-12M14 3a9 9 0 0 1 7 9h-7z"
                    />

                    <path
                        v-else
                        d="M4 3v17h17M8 15v-5M13 15V6M18 15v-8"
                    />
                </svg>
            </div>

            <div class="gc-titulos">
                <h3>{{ titulo }}</h3>

                <p v-if="descripcion">
                    {{ descripcion }}
                </p>
            </div>

            <slot name="acciones"/>

        </header>

        <!-- Resumen opcional -->

        <div
            v-if="$slots.resumen"
            class="gc-resumen"
        >
            <slot name="resumen"/>
        </div>

        <!-- Gráfico circular -->

        <div
            v-if="tipo === 'dona'"
            class="gc-distribucion"
        >

            <div class="gc-dona">

                <canvas
                    ref="canvas"
                    role="img"
                    :aria-label="titulo"
                ></canvas>

                <div class="gc-dona-centro">
                    <strong>{{ numero(total) }}</strong>
                    <span>{{ unidad }}</span>
                </div>

            </div>

            <div class="gc-leyenda">

                <component
                    :is="interactivo ? 'button' : 'div'"
                    v-for="dato in registros"
                    :key="dato.clave"
                    class="gc-leyenda-fila"
                    :class="{
                        'gc-seleccionado':
                            seleccionado === dato.clave
                    }"
                    :type="interactivo ? 'button' : undefined"
                    :aria-pressed="
                        interactivo
                            ? seleccionado === dato.clave
                            : undefined
                    "
                    @click="seleccionar(dato)"
                >

                    <span
                        class="gc-punto"
                        :style="{ background: dato.color }"
                    ></span>

                    <span class="gc-etiqueta">
                        {{ dato.etiqueta }}
                    </span>

                    <strong>
                        {{ numero(dato.valor) }}
                    </strong>

                    <span class="gc-porcentaje">
                        {{ porcentaje(dato.valor) }}%
                    </span>

                </component>

            </div>

        </div>

        <!-- Barras horizontales -->

        <div
            v-else-if="tipo === 'barras'"
            class="gc-barras"
        >

            <component
                :is="interactivo ? 'button' : 'div'"
                v-for="dato in registros"
                :key="dato.clave"
                class="gc-barra-fila"
                :class="{
                    'gc-seleccionado':
                        seleccionado === dato.clave
                }"
                :type="interactivo ? 'button' : undefined"
                :aria-pressed="
                    interactivo
                        ? seleccionado === dato.clave
                        : undefined
                "
                @click="seleccionar(dato)"
            >

                <div class="gc-barra-info">

                    <span>{{ dato.etiqueta }}</span>

                    <strong>
                        {{ numero(dato.valor) }}

                        <small>
                            ({{ porcentaje(dato.valor) }}%)
                        </small>
                    </strong>

                </div>

                <div class="gc-barra-fondo">

                    <div
                        class="gc-barra-valor"
                        :style="{
                            width: porcentaje(dato.valor) + '%',
                            background: dato.color
                        }"
                    ></div>

                </div>

            </component>

        </div>

        <!-- Actividad por período -->

        <template v-else>

            <div class="gc-actividad">

                <canvas
                    ref="canvas"
                    role="img"
                    :aria-label="titulo"
                ></canvas>

            </div>

            <div class="gc-series">

                <span
                    v-for="(serie, indice) in series"
                    :key="indice"
                >

                    <i
                        class="gc-punto"
                        :style="{
                            background:
                                paleta[indice % paleta.length]
                        }"
                    ></i>

                    {{ serie.etiqueta }}

                </span>

            </div>

        </template>

        <!-- Estado vacío -->

        <p
            v-if="sinDatos"
            class="gc-vacio"
        >
            {{ mensajeVacio }}
        </p>

        <slot name="pie"/>

    </article>
</template>

<style scoped>
.fc-grafico-compartido {
    display: flex;
    flex-direction: column;
    gap: 16px;
    min-width: 0;
    height: 100%;
    padding: 18px;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    box-sizing: border-box;
    border-radius: 18px !important;
    overflow: hidden !important;
}

.gc-encabezado {
    display: flex;
    gap: 12px;
    min-width: 0;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
    background: var(--fc-light) !important;
    align-items: center !important;
    margin: -18px -18px 0 !important;
    padding: 20px 24px !important;
}

.gc-icono {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    background: #FFFFFF !important;
    background-image: none !important;
    border-radius: 10px !important;
    color: var(--fc-primary) !important;
    width: 43px !important;
    height: 43px !important;
    min-width: 43px !important;
}

.gc-icono svg {
    display: block;
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.gc-titulos {
    flex: 1;
    min-width: 0;
}

.gc-titulos h3 {
    margin: 0 0 5px;
    line-height: 1.4;
    color: #111827 !important;
    font-weight: 800 !important;
    text-transform: none !important;
    font-size: calc(18px * var(--fc-font-scale, 1)) !important;
}

.gc-titulos p {
    margin: 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
    color: #374151 !important;
}

.gc-resumen {
    padding: 12px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
}

.gc-distribucion {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 22px;
    flex: 1;
    min-height: 140px;
}

.gc-dona {
    position: relative;
    width: 120px;
    height: 120px;
    flex: 0 0 120px;
}

.gc-dona-centro {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    pointer-events: none;
}

.gc-dona-centro strong {
    color: var(--fc-primary);
    font-size: 25px;
    font-weight: 800;
    line-height: 1;
}

.gc-dona-centro span {
    color: var(--fc-muted);
    font-size: 10px;
}

.gc-leyenda {
    display: flex;
    flex-direction: column;
    gap: 6px;
    width: 100%;
    max-width: 260px;
    min-width: 0;
}

.gc-leyenda-fila {
    display: grid;
    grid-template-columns: 10px minmax(0, 1fr) auto 36px;
    align-items: center;
    gap: 8px;
    width: 100%;
    min-width: 0;
    padding: 7px 6px;
    border: 1px solid transparent;
    border-radius: 6px;
    background: transparent;
    color: var(--fc-text);
    font-family: inherit;
    font-size: 12px;
    text-align: left;
    box-sizing: border-box;
}

.gc-punto {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 3px;
    flex-shrink: 0;
}

.gc-etiqueta {
    overflow-wrap: anywhere;
    line-height: 1.4;
}

.gc-leyenda-fila strong {
    color: var(--fc-primary);
    font-weight: 800;
}

.gc-porcentaje {
    color: var(--fc-muted);
    text-align: right;
    font-size: 11px;
}

.gc-barras {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 10px;
    flex: 1;
    min-height: 140px;
}

.gc-barra-fila {
    display: flex;
    flex-direction: column;
    gap: 7px;
    width: 100%;
    padding: 5px 6px;
    border: 1px solid transparent;
    border-radius: 6px;
    background: transparent;
    color: var(--fc-text);
    font-family: inherit;
    text-align: left;
    box-sizing: border-box;
}

.gc-barra-info {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 12px;
}

.gc-barra-info strong {
    color: var(--fc-primary);
    white-space: nowrap;
    font-weight: 800;
}

.gc-barra-info small {
    color: var(--fc-muted);
    font-size: 11px;
    font-weight: 400;
}

.gc-barra-fondo {
    height: 8px;
    overflow: hidden;
    border-radius: 10px;
    background: var(--fc-background);
}

.gc-barra-valor {
    height: 100%;
    border-radius: inherit;
    transition: width .25s ease;
}

button.gc-leyenda-fila,
button.gc-barra-fila {
    cursor: pointer;
}

button.gc-leyenda-fila:hover,
button.gc-barra-fila:hover {
    background: var(--fc-background);
    border-color: var(--fc-border);
}

.gc-leyenda-fila.gc-seleccionado,
.gc-barra-fila.gc-seleccionado {
    background: var(--fc-light);
    border-color: var(--fc-accent);
}

button.gc-leyenda-fila:focus-visible,
button.gc-barra-fila:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 2px;
}

.gc-actividad {
    position: relative;
    width: 100%;
    height: 190px;
    min-width: 0;
}

.gc-series {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 15px;
}

.gc-series span {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--fc-muted);
    font-size: 12px;
}

.gc-vacio {
    margin: 0;
    padding: 10px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    color: var(--fc-muted);
    font-size: 12px;
    text-align: center;
}

@media (max-width: 600px) {
    .gc-encabezado {
        background-image: none !important;
        border-radius: 17px 17px 0 0 !important;
        color: #111827 !important;
        border-bottom: 1px solid var(--fc-border) !important;
        background: var(--fc-light) !important;
        align-items: center !important;
        margin: -18px -18px 0 !important;
        padding: 20px 24px !important;
    }

    .fc-grafico-compartido {
        padding: 15px;
        border-radius: 18px !important;
        overflow: hidden !important;
    }

    .gc-distribucion {
        flex-direction: column;
        gap: 15px;
    }

    .gc-leyenda {
        max-width: 100%;
    }

    .gc-actividad {
        height: 175px;
    }

    .gc-encabezado {
        margin: -15px -15px 0 !important;
        padding: 16px !important;
    }
}

@media (prefers-reduced-motion: reduce) {
    .gc-barra-valor {
        transition: none;
    }
}
</style>