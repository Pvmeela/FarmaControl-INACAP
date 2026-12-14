<script setup>
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'

const props = defineProps({
    reporte: Object,
})

const tipo = ref(props.reporte.tipo)
const desde = ref(props.reporte.filtros.desde || '')
const hasta = ref(props.reporte.filtros.hasta || '')
const carro = ref(props.reporte.filtros.carro_id || '')
const estado = ref(props.reporte.filtros.estado || '')
const error = ref('')
const consultando = ref(false)

const iconos = {
    reporte: 'M4 3h16v18H4z M8 16v-4 M12 16V7 M16 16v-6',
    filtro: 'M3 4h18l-7 8v7l-4 2v-9z',
    tabla: 'M3 4h18v16H3z M3 9h18 M10 9v11 M3 14h18',
    archivo: 'M6 3h9l5 5v13H6z M14 3v6h6',
    descarga: 'M12 3v12 M7 10l5 5 5-5 M4 16v5h16v-5',
    buscar: 'M21 21l-5-5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
    limpiar: 'M3 12a9 9 0 1 0 3-7 M3 3v6h6',
}

const capital = v => v.charAt(0).toUpperCase() + v.slice(1)

const moneda = v => new Intl.NumberFormat('es-CL', {
    style: 'currency',
    currency: 'CLP',
    minimumFractionDigits: Number.isInteger(Number(v)) ? 0 : 2,
    maximumFractionDigits: 2,
}).format(Number(v))

function mostrar(v, c) {
    if (v == null) return ''

    if (c === 'Total CLP') {
        return moneda(v)
    }

    if ([
        'Fecha Chile',
        'Horario Chile',
        'Vencimiento',
        'Emisión',
    ].includes(c)) {
        return String(v).replace(
            /^(\d{4})-(\d{2})-(\d{2})/,
            '$3/$2/$1'
        )
    }

    return v
}

const historico = computed(() =>
    !['inventario', 'vencimientos'].includes(tipo.value)
)

const params = () => ({
    tipo: tipo.value,

    ...(tipo.value === 'unidosis' ? {
        ...(carro.value ? { carro_id: carro.value } : {}),
        ...(estado.value ? { estado: estado.value } : {}),
    } : {}),

    ...(historico.value ? {
        ...(desde.value ? { desde: desde.value } : {}),
        ...(hasta.value ? { hasta: hasta.value } : {}),
    } : {}),
})

function consultar() {
    if (consultando.value) return

    error.value = ''

    if (
        historico.value &&
        desde.value &&
        hasta.value &&
        hasta.value < desde.value
    ) {
        error.value = 'La fecha final no puede ser anterior a la inicial.'
        return
    }

    consultando.value = true

    router.get('/reportes', params(), {
        preserveState: true,
        preserveScroll: true,

        onError: e => {
            error.value = Object.values(e).join(' ')
        },

        onFinish: () => {
            consultando.value = false
        },
    })
}

function limpiar() {
    desde.value = ''
    hasta.value = ''
    carro.value = ''
    estado.value = ''
    consultar()
}

const enlace = formato =>
    '/reportes/exportar/' + formato + '?' +
    new URLSearchParams(
        props.reporte.filtros.tipo
            ? props.reporte.filtros
            : {
                ...props.reporte.filtros,
                tipo: props.reporte.tipo,
            }
    ).toString()

const filtrosPendientes = computed(() => {
    const actuales = params()
    const aplicados = {
        ...props.reporte.filtros,
        tipo: props.reporte.tipo,
    }

    return ['tipo', 'desde', 'hasta', 'carro_id', 'estado']
        .some(k =>
            String(actuales[k] ?? '') !==
            String(aplicados[k] ?? '')
        )
})

</script>

<template>
    <Head title="Reportes" />

    <FarmaLayout titulo="Reportes">

        <section
            class="reportes"
            :class="reporte.entorno"
        >

            <EncabezadoModulo
                titulo="Reportes"
                descripcion="Consulta, analiza y exporta información de la gestión farmacéutica del entorno seleccionado."
                :icono="iconos.reporte"
                seccion="Reportes"
                variante="bento"
            />

            <!-- INDICADORES -->

            <div class="rp-indicadores">

                <IndicadorModulo
                    titulo="Tipos de reportes"
                    :valor="Object.keys(reporte.tipos).length"
                    descripcion="Reportes disponibles"
                    tipo="primary"
                    :icono="iconos.reporte"
                />

                <IndicadorModulo
                    titulo="Registros encontrados"
                    :valor="reporte.registros"
                    descripcion="Última consulta aplicada"
                    tipo="neutral"
                    :icono="iconos.tabla"
                />

                <IndicadorModulo
                    titulo="Formatos de exportación"
                    :valor="2"
                    descripcion="Documentos PDF y Excel"
                    tipo="neutral"
                    :icono="iconos.archivo"
                />

            </div>

            <!-- FILTROS -->

            <section class="rp-panel">

                <div class="fc-panel-header rp-header">

                    <div class="rp-header-contenido">

                        <div class="rp-icono">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.filtro"/>
                            </svg>
                        </div>

                        <div>
                            <h2>Configuración del reporte</h2>
                            <p>
                                Selecciona la información que deseas consultar.
                            </p>
                        </div>

                    </div>

                </div>

                <form
                    class="rp-formulario"
                    @submit.prevent="consultar"
                >

                    <div class="rp-campos">

                        <label>
                            Tipo de reporte

                            <select v-model="tipo">
                                <option
                                    v-for="(nombre, key) in reporte.tipos"
                                    :key="key"
                                    :value="key"
                                >
                                    {{ nombre }}
                                </option>
                            </select>
                        </label>

                        <template v-if="historico">

                            <label>
                                Fecha desde

                                <input
                                    v-model="desde"
                                    type="date"
                                />
                            </label>

                            <label>
                                Fecha hasta

                                <input
                                    v-model="hasta"
                                    type="date"
                                    :min="desde"
                                />
                            </label>

                        </template>

                        <template v-if="tipo === 'unidosis'">

                            <label>
                                Carro unidosis

                                <select v-model="carro">

                                    <option value="">
                                        Todos los carros
                                    </option>

                                    <option
                                        v-for="c in reporte.carros"
                                        :key="c.id"
                                        :value="c.id"
                                    >
                                        {{ c.nombre }}
                                    </option>

                                </select>
                            </label>

                            <label>
                                Estado de preparación

                                <select v-model="estado">

                                    <option value="">
                                        Todos los estados
                                    </option>

                                    <option
                                        v-for="e in [
                                            'borrador',
                                            'preparada',
                                            'validada',
                                            'entregada',
                                            'cancelada'
                                        ]"
                                        :key="e"
                                        :value="e"
                                    >
                                        {{ capital(e) }}
                                    </option>

                                </select>
                            </label>

                        </template>

                    </div>

                    <div
                        v-if="error"
                        class="rp-error"
                        role="alert"
                    >
                        {{ error }}
                    </div>

                    <div class="rp-acciones">

                        <button
                            type="button"
                            class="rp-boton secundario"
                            :disabled="consultando"
                            @click="limpiar"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.limpiar"/>
                            </svg>

                            Limpiar filtros
                        </button>

                        <button
                            type="submit"
                            class="rp-boton"
                            :disabled="consultando"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.buscar"/>
                            </svg>

                            {{ consultando
                                ? 'Consultando…'
                                : 'Consultar reporte' }}
                        </button>

                    </div>

                </form>

            </section>

            <!-- RESULTADOS -->

            <section class="rp-panel">

                <div class="fc-panel-header rp-header">

                    <div class="rp-header-contenido">

                        <div class="rp-icono">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.tabla"/>
                            </svg>
                        </div>

                        <div>
                            <h2>{{ reporte.titulo }}</h2>
                            <p>Resultados de la consulta aplicada.</p>
                        </div>

                    </div>

                    <span class="rp-contador">
                        {{ reporte.registros }} registros
                    </span>

                </div>

                <div class="rp-exportacion">

                    <div>
                        <strong>Exportar información</strong>

                        <p>
                            Descarga los resultados de la última consulta.
                        </p>
                    </div>

                    <div class="rp-acciones">

                        <a
                            :href="enlace('pdf')"
                            class="rp-boton"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.archivo"/>
                            </svg>

                            Descargar PDF
                        </a>

                        <a
                            :href="enlace('xlsx')"
                            class="rp-boton"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.tabla"/>
                            </svg>

                            Descargar Excel
                        </a>

                    </div>

                </div>

                <div
                    v-if="filtrosPendientes"
                    class="rp-aviso"
                >
                    Hay filtros sin aplicar. Consulta nuevamente
                    para actualizar los resultados y las descargas.
                </div>

                <div class="rp-tabla">

                    <table>

                        <thead>
                            <tr>
                                <th
                                    v-for="c in reporte.columnas"
                                    :key="c"
                                    scope="col"
                                >
                                    {{ c }}
                                </th>
                            </tr>
                        </thead>

                        <tbody>

                            <tr
                                v-for="(fila, i) in reporte.filas"
                                :key="i"
                            >
                                <td
                                    v-for="(v, j) in fila"
                                    :key="j"
                                >
                                    {{ mostrar(
                                        v,
                                        reporte.columnas[j]
                                    ) }}
                                </td>
                            </tr>

                            <tr v-if="!reporte.filas.length">

                                <td
                                    :colspan="reporte.columnas.length"
                                    class="rp-vacio"
                                >
                                    <svg viewBox="0 0 24 24">
                                        <path :d="iconos.archivo"/>
                                    </svg>

                                    <strong>
                                        No se encontraron registros
                                    </strong>

                                    <p>
                                        Modifica los filtros para realizar
                                        una nueva consulta.
                                    </p>
                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

                <div
                    v-if="Object.keys(reporte.totales || {}).length"
                    class="rp-totales"
                >

                    <article
                        v-for="(v, k) in reporte.totales"
                        :key="k"
                    >
                        <span>{{ k }}</span>

                        <strong>{{ mostrar(v, k) }}</strong>
                    </article>

                </div>

            </section>

            <div class="rp-nota">
                <svg viewBox="0 0 24 24">
                    <path :d="iconos.archivo"/>
                </svg>

                <p>
                    Documentos generados exclusivamente para uso
                    académico de INACAP. Sistema de simulación
                    sin validez legal.
                </p>
            </div>

        </section>

    </FarmaLayout>

</template>

<style scoped>

.reportes {
    --rp-primario: #294E82;
    --rp-acento: #507DB5;
    --rp-pastel: #DCEBFA;
    --rp-fondo: #F4F8FD;
    --rp-borde: #D8E5F2;

    display: flex;
    flex-direction: column;
    gap: 20px;
    width: 100%;
    min-width: 0;
    color: #1F2937;
    font-family: inherit;
}

.reportes.cesfam {
    --rp-primario: #594475;
    --rp-acento: #8570B5;
    --rp-pastel: #EDE5F7;
    --rp-fondo: #F8F6FC;
    --rp-borde: #E3D9F0;
}

.rp-indicadores {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.rp-panel {
    min-width: 0;
    overflow: hidden;
    background: #FFFFFF;
    border: 1px solid var(--rp-borde);
    border-radius: 17px;
}

.rp-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding: 18px 22px;
    background: var(--rp-pastel);
}

.rp-header-contenido {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
}

.rp-icono {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    background: white;
    color: var(--rp-primario);
    border-radius: 11px;
}

.reportes svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rp-icono svg {
    width: 23px;
    height: 23px;
}

.rp-header h2 {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
    color: #111827;
}

.rp-header p,
.rp-exportacion p {
    margin: 4px 0 0;
    font-size: 13px;
    color: #4B5563;
}

.rp-contador {
    padding: 8px 13px;
    background: white;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    color: var(--rp-primario);
}

.rp-formulario {
    padding: 22px;
}

.rp-campos {
    display: grid;
    grid-template-columns: repeat(
        auto-fit,
        minmax(min(210px, 100%), 1fr)
    );
    gap: 18px;
}

.rp-campos label {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
    font-size: 14px;
    font-weight: 600;
    color: #111827;
}

.rp-campos input,
.rp-campos select {
    box-sizing: border-box;
    width: 100%;
    min-width: 0;
    min-height: 44px;
    padding: 10px 13px;
    border: 1px solid var(--rp-borde);
    border-radius: 12px;
    background: white;
    color: #1F2937;
    font-family: inherit;
    font-size: 14px;
}

.rp-acciones {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
}

.rp-formulario > .rp-acciones {
    margin-top: 22px;
    padding-top: 18px;
    border-top: 1px solid var(--rp-borde);
}

.rp-boton {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 42px;
    padding: 10px 17px;
    border: 1px solid var(--rp-primario);
    border-radius: 10px;
    background: var(--rp-primario);
    color: #FFFFFF;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

.rp-boton svg {
    width: 19px;
    height: 19px;
    flex-shrink: 0;
}

.rp-boton.secundario {
    background: white;
    border-color: var(--rp-borde);
    color: var(--rp-primario);
}

.rp-boton:hover {
    filter: brightness(.95);
}

.rp-boton:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.rp-exportacion {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding: 20px 22px;
}

.rp-exportacion strong {
    font-size: 14px;
    color: #111827;
}

.rp-tabla {
    width: 100%;
    overflow-x: auto;
}

.rp-tabla table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.rp-tabla th {
    padding: 14px 16px;
    background: var(--rp-pastel);
    color: #111827;
    text-align: left;
    font-weight: 700;
    white-space: nowrap;
}

.rp-tabla td {
    padding: 15px 16px;
    border-bottom: 1px solid var(--rp-borde);
    background: white;
    color: #374151;
    white-space: nowrap;
}

.rp-tabla tbody tr:hover td {
    background: var(--rp-fondo);
}

.rp-tabla .rp-vacio {
    padding: 42px 20px;
    text-align: center;
    white-space: normal;
}

.rp-vacio svg {
    display: block;
    width: 36px;
    height: 36px;
    margin: 0 auto 14px;
    color: var(--rp-acento);
}

.rp-vacio strong {
    color: #111827;
    font-size: 15px;
}

.rp-vacio p {
    margin-top: 6px;
    color: #6B7280;
}

.rp-totales {
    display: grid;
    grid-template-columns: repeat(
        auto-fit,
        minmax(min(180px, 100%), 1fr)
    );
    gap: 14px;
    padding: 20px;
}

.rp-totales article {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 16px;
    border-radius: 12px;
    background: var(--rp-pastel);
}

.rp-totales span {
    font-size: 13px;
    color: #374151;
}

.rp-totales strong {
    font-size: 22px;
    color: var(--rp-primario);
    overflow-wrap: anywhere;
}

.rp-error,
.rp-aviso {
    padding: 13px 16px;
    border-radius: 10px;
    font-size: 13px;
}

.rp-error {
    margin-top: 16px;
    background: #FEE2E2;
    color: #991B1B;
}

.rp-aviso {
    margin: 0 22px 18px;
    background: #FFF1DF;
    color: #92400E;
}

.rp-nota {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 18px;
    border: 1px solid var(--rp-borde);
    border-radius: 12px;
    background: white;
    color: #4B5563;
    font-size: 12px;
}

.rp-nota svg {
    width: 22px;
    height: 22px;
    color: var(--rp-primario);
    flex-shrink: 0;
}

.rp-nota p {
    margin: 0;
}

.reportes :focus-visible {
    outline: 2px solid var(--rp-acento);
    outline-offset: 2px;
}

@media (max-width: 850px) {
    .rp-indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .rp-indicadores {
        grid-template-columns: 1fr;
    }

    .rp-formulario,
    .rp-exportacion {
        padding: 16px;
    }

    .rp-acciones {
        width: 100%;
    }

    .rp-boton {
        flex: 1;
    }

    .rp-header {
        padding: 16px;
    }
}

</style>
