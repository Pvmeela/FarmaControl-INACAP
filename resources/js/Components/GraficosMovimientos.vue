<script setup>
import {
    ref,
    computed,
    watch,
    onMounted,
    onBeforeUnmount,
    nextTick
} from 'vue'

import { usePage } from '@inertiajs/vue3'
import Chart from 'chart.js/auto'

const props = defineProps({
    movimientos: {
        type: Array,
        default: () => []
    }
})

const page = usePage()

const periodo = ref(30)
const contenedor = ref(null)
const canvasBarras = ref(null)
const canvasDona = ref(null)

let graficoBarras = null
let graficoDona = null

const colores = computed(() => {
    const cesfam = page.props.entorno === 'cesfam'

    return {
        principal: cesfam ? '#427549' : '#356B8C',
        secundario: cesfam ? '#A7DCA5' : '#91C0DA',
        texto: cesfam ? '#315F39' : '#285574',
        gris: '#64748B',
        vacio: '#E8EEF2'
    }
})

const formatoFecha = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Santiago',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
})

function claveFecha(fecha) {
    const partes = formatoFecha.formatToParts(fecha)

    return ['year', 'month', 'day']
        .map(tipo => partes.find(p => p.type === tipo)?.value)
        .join('-')
}

function numero(valor) {
    return Number(valor || 0).toLocaleString('es-CL')
}

const dias = computed(() => {
    const hoy = claveFecha(new Date())

    return Array.from({ length: Number(periodo.value) }, (_, i) => {
        const fecha = new Date(hoy + 'T12:00:00Z')

        fecha.setUTCDate(
            fecha.getUTCDate() - (Number(periodo.value) - 1 - i)
        )

        return {
            clave: fecha.toISOString().slice(0, 10),
            etiqueta: fecha.toLocaleDateString('es-CL', {
                timeZone: 'UTC',
                day: '2-digit',
                month: '2-digit'
            }),
            entradas: 0,
            salidas: 0,
            registrosEntrada: 0,
            registrosSalida: 0
        }
    })
})

const actividad = computed(() => {
    const resultado = dias.value.map(dia => ({ ...dia }))

    const mapa = new Map(
        resultado.map(dia => [dia.clave, dia])
    )

    for (const movimiento of props.movimientos) {
        if (!movimiento.created_at) continue

        const fecha = new Date(movimiento.created_at)

        if (Number.isNaN(fecha.getTime())) continue

        const dia = mapa.get(claveFecha(fecha))

        if (!dia) continue

        const cantidad = Math.abs(Number(movimiento.cantidad || 0))

        if (movimiento.tipo === 'entrada') {
            dia.entradas += cantidad
            dia.registrosEntrada++
        }

        if (movimiento.tipo === 'salida') {
            dia.salidas += cantidad
            dia.registrosSalida++
        }
    }

    return resultado
})

const unidadesEntrada = computed(() =>
    actividad.value.reduce((total, dia) => total + dia.entradas, 0)
)

const unidadesSalida = computed(() =>
    actividad.value.reduce((total, dia) => total + dia.salidas, 0)
)

const entradas = computed(() =>
    actividad.value.reduce(
        (total, dia) => total + dia.registrosEntrada, 0
    )
)

const salidas = computed(() =>
    actividad.value.reduce(
        (total, dia) => total + dia.registrosSalida, 0
    )
)

const total = computed(() => entradas.value + salidas.value)

const porcentajeEntrada = computed(() =>
    total.value
        ? Math.round(entradas.value / total.value * 100)
        : 0
)

const porcentajeSalida = computed(() =>
    total.value ? 100 - porcentajeEntrada.value : 0
)

const sinActividad = computed(() => total.value === 0)

function destruirGraficos() {
    graficoBarras?.destroy()
    graficoDona?.destroy()

    graficoBarras = null
    graficoDona = null
}

async function dibujarGraficos() {
    await nextTick()

    destruirGraficos()

    if (!canvasBarras.value || !canvasDona.value) return

    const paleta = colores.value

    const fuente = {
        family: 'Lato, Arial, sans-serif',
        size: 12
    }

    graficoBarras = new Chart(canvasBarras.value, {
        type: 'bar',

        data: {
            labels: actividad.value.map(dia => dia.etiqueta),

            datasets: [
                {
                    label: 'Entradas',
                    data: actividad.value.map(dia => dia.entradas),
                    backgroundColor: paleta.principal,
                    borderRadius: 4,
                    maxBarThickness: 25
                },
                {
                    label: 'Salidas',
                    data: actividad.value.map(dia => dia.salidas),
                    backgroundColor: paleta.secundario,
                    borderRadius: 4,
                    maxBarThickness: 25
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            animation: {
                duration: 350
            },

            interaction: {
                mode: 'index',
                intersect: false
            },

            layout: {
                padding: 8
            },

            plugins: {
                legend: {
                    display: false
                },

                tooltip: {
                    backgroundColor: '#243746',
                    padding: 12,
                    cornerRadius: 7,
                    titleFont: fuente,
                    bodyFont: fuente,

                    callbacks: {
                        label(contexto) {
                            return contexto.dataset.label
                                + ': '
                                + numero(contexto.raw)
                                + ' unidades'
                        }
                    }
                }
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
                        color: paleta.gris,
                        font: fuente,
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 7
                    }
                },

                y: {
                    beginAtZero: true,

                    suggestedMax: 4,

                    grid: {
                        color: '#E8EEF2'
                    },

                    border: {
                        display: false
                    },

                    ticks: {
                        color: paleta.gris,
                        font: fuente,
                        precision: 0,
                        maxTicksLimit: 6
                    }
                }
            }
        }
    })

    graficoDona = new Chart(canvasDona.value, {
        type: 'doughnut',

        data: {
            labels: sinActividad.value
                ? ['Sin movimientos']
                : ['Entradas', 'Salidas'],

            datasets: [
                {
                    data: sinActividad.value
                        ? [1]
                        : [entradas.value, salidas.value],

                    backgroundColor: sinActividad.value
                        ? [paleta.vacio]
                        : [paleta.principal, paleta.secundario],

                    borderWidth: 0,
                    hoverOffset: sinActividad.value ? 0 : 5
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '74%',

            animation: {
                duration: 350
            },

            layout: {
                padding: 10
            },

            plugins: {
                legend: {
                    display: false
                },

                tooltip: {
                    enabled: !sinActividad.value,
                    backgroundColor: '#243746',
                    padding: 12,
                    cornerRadius: 7,

                    callbacks: {
                        label(contexto) {
                            const cantidad = Number(contexto.raw)

                            const porcentaje = total.value
                                ? Math.round(cantidad / total.value * 100)
                                : 0

                            return contexto.label
                                + ': '
                                + numero(cantidad)
                                + ' registros (' + porcentaje + '%)'
                        }
                    }
                }
            }
        }
    })
}

onMounted(dibujarGraficos)

watch(
    [actividad, colores],
    dibujarGraficos,
    { deep: true }
)

onBeforeUnmount(destruirGraficos)
</script>

<template>
    <section
        ref="contenedor"
        class="fc-analitica-movimientos"
        :style="{
            '--grafico-principal': colores.principal,
            '--grafico-secundario': colores.secundario,
            '--grafico-texto': colores.texto
        }"
    >

        <header class="fc-analitica-encabezado">

            <div>
                <h2>Análisis de movimientos</h2>

                <p>
                    Supervisa la actividad del inventario y compara
                    las operaciones de entrada y salida durante
                    el período seleccionado.
                </p>
            </div>

            <div class="fc-periodo">
                <label for="periodo-movimientos">
                    Período de consulta
                </label>

                <select
                    id="periodo-movimientos"
                    v-model.number="periodo"
                >
                    <option :value="7">Últimos 7 días</option>
                    <option :value="15">Últimos 15 días</option>
                    <option :value="30">Últimos 30 días</option>
                </select>
            </div>

        </header>

        <div class="fc-analitica-grid">

            <!-- GRÁFICO DE BARRAS -->

            <article class="fc-grafico-tarjeta">

                <header class="fc-grafico-header">

                    <div>
                        <h3>Actividad de inventario</h3>

                        <p>
                            Compara las unidades ingresadas y retiradas
                            diariamente para identificar variaciones
                            en las existencias.
                        </p>
                    </div>

                    <div class="fc-grafico-icono">
                        <svg viewBox="0 0 24 24">
                            <path d="M4 3v17h17M8 15v-5M13 15V6M18 15v-8"/>
                        </svg>
                    </div>

                </header>

                <div class="fc-grafico-resumen">

                    <div>
                        <span>
                            <i class="fc-punto-entrada"></i>
                            Unidades ingresadas
                        </span>

                        <strong>{{ numero(unidadesEntrada) }}</strong>
                    </div>

                    <div>
                        <span>
                            <i class="fc-punto-salida"></i>
                            Unidades retiradas
                        </span>

                        <strong>{{ numero(unidadesSalida) }}</strong>
                    </div>

                </div>

                <div class="fc-grafico-barras">

                    <canvas
                        ref="canvasBarras"
                        role="img"
                        :aria-label="'Entradas: ' + unidadesEntrada
                            + ' unidades. Salidas: '
                            + unidadesSalida + ' unidades.'"
                    ></canvas>

                </div>

                <div class="fc-grafico-leyenda">

                    <span>
                        <i class="fc-punto-entrada"></i>
                        Entradas
                    </span>

                    <span>
                        <i class="fc-punto-salida"></i>
                        Salidas
                    </span>

                </div>

                <p v-if="sinActividad" class="fc-grafico-vacio">
                    No existen movimientos registrados
                    durante el período seleccionado.
                </p>

            </article>

            <!-- GRÁFICO CIRCULAR -->

            <article class="fc-grafico-tarjeta">

                <header class="fc-grafico-header">

                    <div>
                        <h3>Distribución de movimientos</h3>

                        <p>
                            Identifica la proporción de operaciones
                            de entrada y salida realizadas
                            durante el período seleccionado.
                        </p>
                    </div>

                    <div class="fc-grafico-icono">
                        <svg viewBox="0 0 24 24">
                            <path d="M11 3v10h10M21 15a9 9 0 1 1-12-12M14 3a9 9 0 0 1 7 9h-7z"/>
                        </svg>
                    </div>

                </header>

                <div class="fc-dona-contenedor">

                    <canvas
                        ref="canvasDona"
                        role="img"
                        :aria-label="entradas + ' entradas y '
                            + salidas + ' salidas'"
                    ></canvas>

                    <div class="fc-dona-centro">
                        <strong>{{ numero(total) }}</strong>
                        <span>Movimientos</span>
                    </div>

                </div>

                <div class="fc-dona-resumen">

                    <div>

                        <span>
                            <i class="fc-punto-entrada"></i>
                            Entradas
                        </span>

                        <strong>{{ porcentajeEntrada }}%</strong>

                        <small>
                            {{ numero(entradas) }}
                            {{ entradas === 1 ? 'registro' : 'registros' }}
                        </small>

                    </div>

                    <div>

                        <span>
                            <i class="fc-punto-salida"></i>
                            Salidas
                        </span>

                        <strong>{{ porcentajeSalida }}%</strong>

                        <small>
                            {{ numero(salidas) }}
                            {{ salidas === 1 ? 'registro' : 'registros' }}
                        </small>

                    </div>

                </div>

                <p v-if="sinActividad" class="fc-grafico-vacio">
                    No hay registros para calcular la distribución.
                </p>

            </article>

        </div>

    </section>
</template>

<style scoped>

.fc-analitica-movimientos {
    display: flex;
    flex-direction: column;
    gap: 18px;
    min-width: 0;
    font-family: inherit;
}

.fc-analitica-encabezado {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

.fc-analitica-encabezado h2 {
    margin: 0 0 7px;
    color: var(--grafico-texto);
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.fc-analitica-encabezado p,
.fc-grafico-header p {
    margin: 0;
    color: #64748B;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.fc-periodo {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 175px;
}

.fc-periodo label {
    color: #64748B;
    font-size: 12px;
    font-weight: 700;
}

.fc-periodo select {
    width: 100%;
    min-height: 42px;
    padding: 9px 12px;
    background: white;
    border: 1px solid var(--fc-border, #D7E6EF);
    border-radius: 5px;
    color: var(--grafico-texto);
    font-family: inherit;
    font-size: 13px;
    cursor: pointer;
}

.fc-analitica-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
    gap: 20px;
    align-items: stretch;
}

.fc-grafico-tarjeta {
    display: flex;
    flex-direction: column;
    min-width: 0;
    background: white;
    border: 1px solid var(--fc-border, #D7E6EF);
    border-radius: 9px;
    box-shadow: 0 3px 12px rgba(36, 59, 83, .035);
    overflow: hidden;
}

.fc-grafico-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    padding: 20px 22px;
    min-height: 105px;
    box-sizing: border-box;
    border-bottom: 1px solid var(--fc-border, #D7E6EF);
}

.fc-grafico-header h3 {
    margin: 0 0 8px;
    color: var(--grafico-texto);
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.fc-grafico-icono {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    background: var(--fc-light, #E2EFF7);
    color: var(--grafico-principal);
    border-radius: 6px;
}

.fc-grafico-icono svg {
    width: 21px !important;
    height: 21px !important;
    fill: none !important;
    stroke: currentColor !important;
    stroke-width: 1.7 !important;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-grafico-resumen {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    padding: 20px 22px 8px;
}

.fc-grafico-resumen > div {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.fc-grafico-resumen span,
.fc-dona-resumen span {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #64748B;
    font-size: 12px;
}

.fc-grafico-resumen strong {
    color: var(--grafico-texto);
    font-size: calc(27px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.fc-grafico-barras {
    position: relative;
    width: 100%;
    height: 230px;
    padding: 12px 18px;
    box-sizing: border-box;
}

.fc-grafico-barras canvas,
.fc-dona-contenedor canvas {
    display: block !important;
    max-width: 100% !important;
    max-height: 100% !important;
}

.fc-grafico-leyenda {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 24px;
    padding: 10px 15px 22px;
}

.fc-grafico-leyenda span {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #64748B;
    font-size: 12px;
}

.fc-punto-entrada,
.fc-punto-salida {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 2px;
    flex-shrink: 0;
}

.fc-punto-entrada {
    background: var(--grafico-principal);
}

.fc-punto-salida {
    background: var(--grafico-secundario);
}

.fc-dona-contenedor {
    position: relative;
    width: 230px;
    height: 230px;
    max-width: 100%;
    margin: 15px auto;
}

.fc-dona-centro {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    pointer-events: none;
}

.fc-dona-centro strong {
    color: var(--grafico-texto);
    font-size: 36px;
    font-weight: 800;
    line-height: 1.2;
}

.fc-dona-centro span {
    color: #64748B;
    font-size: 12px;
}

.fc-dona-resumen {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    margin: auto 22px 20px;
    padding-top: 18px;
    border-top: 1px solid var(--fc-border, #D7E6EF);
}

.fc-dona-resumen > div {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}

.fc-dona-resumen > div + div {
    border-left: 1px solid var(--fc-border, #D7E6EF);
}

.fc-dona-resumen strong {
    color: var(--grafico-texto);
    font-size: 26px;
    font-weight: 800;
}

.fc-dona-resumen small {
    color: #64748B;
    font-size: 12px;
}

.fc-grafico-vacio {
    margin: 0 20px 20px;
    padding: 12px;
    background: var(--fc-background, #F7FAFC);
    border: 1px solid var(--fc-border, #D7E6EF);
    border-radius: 5px;
    color: #64748B;
    font-size: 12px;
    text-align: center;
    line-height: 1.5;
}

@media (max-width: 950px) {
    .fc-analitica-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .fc-analitica-encabezado {
        flex-direction: column;
        align-items: stretch;
    }

    .fc-grafico-header {
        padding: 16px;
    }

    .fc-grafico-resumen {
        padding: 16px;
    }

    .fc-grafico-barras {
        height: 210px;
    }
}

</style>
