<script setup>
import { computed, ref, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

const props = defineProps({
    entorno: String,
    gestion: Boolean,
    medicamentos: {
        type: Array,
        default: () => [],
    },
    movimientos: {
        type: Array,
        default: () => [],
    },
    operaciones: {
        type: Array,
        default: () => [],
    },
    retenciones: {
        type: Array,
        default: () => [],
    },
})

const iconos = {
    escudo: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M9 12l2 2 4-4',
    caja: 'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5 M12 12v10',
    alerta: 'M12 3L2 21h20L12 3z M12 9v5 M12 17h.01',
    calendario: 'M3 5h18v16H3z M7 2v6 M17 2v6 M3 10h18',
    buscar: 'M21 21l-5-5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
    movimientos: 'M3 7h18 M17 3l4 4-4 4 M21 17H3 M7 13l-4 4 4 4',
    receta: 'M6 3h9l5 5v13H6z M14 3v6h6 M9 13h8 M9 17h8',
    usuario: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8',
}

const pestana = ref('existencias')
const busqueda = ref('')
const filtroTipo = ref('todos')
const filtroEstado = ref('todos')
const pagina = ref(1)
const porPagina = 10

const tabs = computed(() => [
    {
        id: 'existencias',
        nombre: 'Existencias',
        icono: iconos.caja,
    },
    ...(props.gestion ? [
        {
            id: 'movimientos',
            nombre: 'Movimientos',
            icono: iconos.movimientos,
        },
        {
            id: 'retenciones',
            nombre: 'Recetas retenidas',
            icono: iconos.receta,
        },
        {
            id: 'operaciones',
            nombre: 'Autorizaciones y operaciones',
            icono: iconos.usuario,
        },
    ] : []),
])

const activos = computed(() =>
    props.medicamentos.filter(m => m.activo)
)

const stockTotal = computed(() =>
    activos.value.reduce(
        (total, m) => total + Number(m.stock_utilizable || 0),
        0
    )
)

const criticos = computed(() =>
    activos.value.filter(m =>
        Number(m.stock_utilizable) === 0 ||
        Number(m.stock_utilizable) <= Number(m.stock_minimo)
    ).length
)

const proximos = computed(() =>
    activos.value.reduce(
        (total, m) => total + Number(m.stock_proximo || 0),
        0
    )
)

const vencidos = computed(() =>
    props.medicamentos.reduce(
        (total, m) => total + Number(m.stock_vencido || 0),
        0
    )
)

const indicadores = computed(() => [
    {
        titulo: 'Medicamentos controlados activos',
        valor: activos.value.length,
        icono: iconos.escudo,
        clase: 'principal',
        descripcion: 'Catálogo farmacéutico',
    },
    {
        titulo: 'Unidades utilizables',
        valor: stockTotal.value,
        icono: iconos.caja,
        clase: 'neutro',
        descripcion: 'Existencias del entorno',
    },
    {
        titulo: 'Stock crítico',
        valor: criticos.value,
        icono: iconos.alerta,
        clase: criticos.value ? 'critico' : 'correcto',
        descripcion: 'Medicamentos bajo el mínimo o agotados',
    },
    {
        titulo: 'Próximas a vencer',
        valor: proximos.value,
        icono: iconos.calendario,
        clase: proximos.value ? 'advertencia' : 'correcto',
        descripcion: 'Unidades dentro de 30 días',
    },
])

function normalizar(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function formatoTipo(valor) {
    const tipos = {
        psicotropico: 'Psicotrópico',
        estupefaciente: 'Estupefaciente',
        retenida: 'Receta retenida',
        cheque: 'Receta cheque',
        simple: 'Receta simple',
    }

    return tipos[valor] || valor || 'Sin especificar'
}

function estadoMedicamento(m) {
    if (!m.activo) {
        return { texto: 'Inactivo', clase: 'inactivo' }
    }

    if (Number(m.stock_utilizable) === 0) {
        return { texto: 'Agotado', clase: 'critico' }
    }

    if (Number(m.stock_utilizable) <= Number(m.stock_minimo)) {
        return { texto: 'Stock crítico', clase: 'critico' }
    }

    if (Number(m.stock_vencido) > 0) {
        return { texto: 'Con vencidos', clase: 'critico' }
    }

    if (Number(m.stock_proximo) > 0) {
        return { texto: 'Próximo a vencer', clase: 'advertencia' }
    }

    return { texto: 'Disponible', clase: 'correcto' }
}

const tiposControl = computed(() =>
    [...new Set(
        props.medicamentos
            .map(m => m.tipo_control)
            .filter(Boolean)
    )]
)

const registros = computed(() => {
    const origen = {
        existencias: props.medicamentos,
        movimientos: props.movimientos,
        retenciones: props.retenciones,
        operaciones: props.operaciones,
    }[pestana.value] || []

    const palabras = normalizar(busqueda.value)
        .split(/\s+/)
        .filter(Boolean)

    return origen.filter(registro => {
        const texto = normalizar(
            Object.values(registro).join(' ') +
            ' ' + formatoTipo(registro.tipo_control) +
            ' ' + formatoTipo(registro.tipo_receta)
        )

        if (!palabras.every(p => texto.includes(p))) {
            return false
        }

        if (pestana.value !== 'existencias') {
            return true
        }

        if (
            filtroTipo.value !== 'todos' &&
            registro.tipo_control !== filtroTipo.value
        ) {
            return false
        }

        if (
            filtroEstado.value !== 'todos' &&
            estadoMedicamento(registro).clase !== filtroEstado.value
        ) {
            return false
        }

        return true
    })
})

const totalPaginas = computed(() =>
    Math.max(1, Math.ceil(registros.value.length / porPagina))
)

const registrosVisibles = computed(() =>
    registros.value.slice(
        (pagina.value - 1) * porPagina,
        pagina.value * porPagina
    )
)

watch(
    [busqueda, filtroTipo, filtroEstado, pestana],
    () => { pagina.value = 1 }
)

watch(totalPaginas, total => {
    if (pagina.value > total) pagina.value = total
})

function cambiarPestana(id) {
    pestana.value = id
    limpiarFiltros()
}

function limpiarFiltros() {
    busqueda.value = ''
    filtroTipo.value = 'todos'
    filtroEstado.value = 'todos'
    pagina.value = 1
}

function numero(valor) {
    return Number(valor || 0).toLocaleString('es-CL')
}

function fecha(valor) {
    if (!valor) return 'Sin registro'

    const partes = String(valor).split(' ')
    const dia = partes[0].split('-')

    if (dia.length !== 3) return valor

    return `${dia[2]}/${dia[1]}/${dia[0]}${partes[1] ? ' ' + partes[1].slice(0, 5) : ''}`
}

const titulos = {
    existencias: 'Existencias de medicamentos controlados',
    movimientos: 'Historial de movimientos',
    retenciones: 'Recetas retenidas asociadas',
    operaciones: 'Registro de operaciones',
}

const descripciones = {
    existencias: 'Consulta la clasificación y disponibilidad de los medicamentos sujetos a control especial.',
    movimientos: 'Consulta los últimos 200 movimientos registrados en este entorno.',
    retenciones: 'Consulta las retenciones asociadas a operaciones con medicamentos controlados de este entorno.',
    operaciones: 'Consulta los últimos 200 detalles de operaciones y sus responsables registrados.',
}
</script>

<template>
    <Head title="Medicamentos controlados | FarmaControl" />

    <FarmaLayout
        :ocultar-encabezado="true"
        v-slot="{ modulos }"
        titulo="Medicamentos controlados"
        subtitulo="Control y trazabilidad farmacéutica"
    >
        <div
            class="controlados"
            :class="{ cesfam: entorno === 'cesfam' }"
        >
            <EncabezadoModulo
                titulo="Medicamentos controlados"
                descripcion="Supervisa las existencias, movimientos, prescripciones retenidas y operaciones asociadas a medicamentos sujetos a control especial."
                :icono="iconos.escudo"
                seccion="Gestión farmacéutica"
                :modulos="modulos"
                :rutas="[
                    '/medicamentos',
                    '/medicamentos-controlados',
                    '/lotes',
                    '/movimientos',
                    '/recetas'
                ]"
            />

            <div class="indicadores">
                <article
                    v-for="item in indicadores"
                    :key="item.titulo"
                    class="indicador"
                    :class="item.clase"
                >
                    <div class="indicador-superior">
                        <span>{{ item.titulo }}</span>
                        <div class="icono-indicador">
                            <svg viewBox="0 0 24 24">
                                <path :d="item.icono" />
                            </svg>
                        </div>
                    </div>

                    <strong>{{ numero(item.valor) }}</strong>
                    <small>{{ item.descripcion }}</small>
                </article>
            </div>

            <div v-if="vencidos > 0" class="alerta-vencidos">
                <svg viewBox="0 0 24 24">
                    <path :d="iconos.alerta" />
                </svg>

                <div>
                    <strong>Existencias vencidas o no utilizables por fecha</strong>
                    <p>
                        Se registran {{ numero(vencidos) }} unidades
                        con vencimiento alcanzado.
                        Estas unidades no se consideran utilizables.
                    </p>
                </div>
            </div>

            <nav class="pestanas" aria-label="Consultas de controlados">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    :class="{ seleccionada: pestana === tab.id }"
                    :aria-pressed="pestana === tab.id"
                    @click="cambiarPestana(tab.id)"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="tab.icono" />
                    </svg>
                    {{ tab.nombre }}
                </button>
            </nav>

            <section class="panel">
                <div class="fc-panel-header encabezado-panel">
                    <div class="icono-panel">
                        <svg viewBox="0 0 24 24">
                            <path :d="tabs.find(t => t.id === pestana)?.icono" />
                        </svg>
                    </div>

                    <div class="titulo-panel">
                        <h2>{{ titulos[pestana] }}</h2>
                        <p>{{ descripciones[pestana] }}</p>
                    </div>

                    <span class="contador">
                        {{ registros.length }} registros
                    </span>
                </div>

                <div class="contenido-panel">
                    <div class="filtros">
                        <div class="buscador">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.buscar" />
                            </svg>

                            <input
                                v-model="busqueda"
                                aria-label="Buscar registros"
                                placeholder="Buscar registros..."
                            />
                        </div>

                        <template v-if="pestana === 'existencias'">
                            <select
                                v-model="filtroTipo"
                                aria-label="Tipo de control"
                            >
                                <option value="todos">
                                    Todos los tipos
                                </option>

                                <option
                                    v-for="tipo in tiposControl"
                                    :key="tipo"
                                    :value="tipo"
                                >
                                    {{ formatoTipo(tipo) }}
                                </option>
                            </select>

                            <select
                                v-model="filtroEstado"
                                aria-label="Estado de existencias"
                            >
                                <option value="todos">Todos los estados</option>
                                <option value="correcto">Disponible</option>
                                <option value="critico">Crítico</option>
                                <option value="advertencia">Próximo a vencer</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </template>

                        <button
                            type="button"
                            class="boton-limpiar"
                            @click="limpiarFiltros"
                        >
                            Limpiar filtros
                        </button>
                    </div>

                    <div
                        v-if="registrosVisibles.length"
                        class="tabla-contenedor"
                    >
                        <table v-if="pestana === 'existencias'">
                            <thead>
                                <tr>
                                    <th>Medicamento</th>
                                    <th>Clasificación</th>
                                    <th>Tipo de receta</th>
                                    <th>Stock físico</th>
                                    <th>Utilizable</th>
                                    <th>Vencidos</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="m in registrosVisibles"
                                    :key="m.id"
                                >
                                    <td>
                                        <strong>{{ m.nombre }}</strong>
                                        <small>
                                            {{ m.concentracion }} · {{ m.codigo }}
                                        </small>
                                        <small>{{ m.principio_activo }}</small>
                                    </td>

                                    <td>{{ formatoTipo(m.tipo_control) }}</td>
                                    <td>{{ formatoTipo(m.tipo_receta) }}</td>
                                    <td>{{ numero(m.stock_fisico) }}</td>
                                    <td>{{ numero(m.stock_utilizable) }}</td>
                                    <td>
                                        <span :class="{ 'texto-critico': m.stock_vencido > 0 }">
                                            {{ numero(m.stock_vencido) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span
                                            class="estado"
                                            :class="estadoMedicamento(m).clase"
                                        >
                                            {{ estadoMedicamento(m).texto }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <table v-else-if="pestana === 'movimientos'">
                            <thead>
                                <tr>
                                    <th>Movimiento</th>
                                    <th>Medicamento y lote</th>
                                    <th>Ubicación</th>
                                    <th>Tipo</th>
                                    <th>Cantidad</th>
                                    <th>Stock anterior / posterior</th>
                                    <th>Responsable</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="m in registrosVisibles"
                                    :key="m.codigo"
                                >
                                    <td>
                                        <strong>{{ m.codigo }}</strong>
                                        <small>{{ fecha(m.fecha) }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ m.medicamento }}</strong>
                                        <small>Lote: {{ m.lote }}</small>
                                    </td>
                                    <td>{{ m.ubicacion }}</td>
                                    <td class="capitalizar">
                                        {{ m.tipo?.replaceAll('_', ' ') }}
                                    </td>
                                    <td>{{ numero(m.cantidad) }}</td>
                                    <td>{{ m.anterior }} / {{ m.posterior }}</td>
                                    <td>{{ m.responsable || 'Sin registro' }}</td>
                                    <td>{{ m.motivo || 'Sin especificar' }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <table v-else-if="pestana === 'retenciones'">
                            <thead>
                                <tr>
                                    <th>Código de receta</th>
                                    <th>Tipo</th>
                                    <th>Fecha de retención</th>
                                    <th>Responsable de retención</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="r in registrosVisibles"
                                    :key="r.id"
                                >
                                    <td><strong>{{ r.codigo_receta }}</strong></td>
                                    <td>{{ formatoTipo(r.tipo_receta) }}</td>
                                    <td>{{ fecha(r.fecha_retencion) }}</td>
                                    <td>{{ r.responsable }}</td>
                                    <td>
                                        <span class="estado correcto">
                                            Retenida
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <table v-else>
                            <thead>
                                <tr>
                                    <th>Operación</th>
                                    <th>Medicamento</th>
                                    <th>Cantidad</th>
                                    <th>Receta</th>
                                    <th>Responsable</th>
                                    <th v-if="entorno === 'privada'">
                                        Autorizado por
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="o in registrosVisibles"
                                    :key="o.id"
                                >
                                    <td>
                                        <strong>{{ o.codigo }}</strong>
                                        <small>{{ fecha(o.fecha) }}</small>
                                    </td>
                                    <td>{{ o.medicamento }}</td>
                                    <td>{{ numero(o.cantidad) }}</td>
                                    <td>{{ o.receta || 'Sin registro' }}</td>
                                    <td>{{ o.responsable || 'Sin registro' }}</td>
                                    <td v-if="entorno === 'privada'">
                                        {{ o.autorizado_por || 'Sin registro' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="estado-vacio">
                        <div class="icono-vacio">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.escudo" />
                            </svg>
                        </div>

                        <h3>No se encontraron registros</h3>
                        <p>
                            No existen registros disponibles para
                            esta consulta o los filtros seleccionados.
                        </p>
                    </div>

                    <div class="paginacion" v-if="registros.length">
                        <span>
                            Mostrando
                            {{ (pagina - 1) * porPagina + 1 }}
                            a
                            {{ Math.min(pagina * porPagina, registros.length) }}
                            de {{ registros.length }} registros
                        </span>

                        <div class="controles-pagina">
                            <button
                                type="button"
                                :disabled="pagina <= 1"
                                @click="pagina--"
                            >
                                Anterior
                            </button>

                            <strong>
                                {{ pagina }} / {{ totalPaginas }}
                            </strong>

                            <button
                                type="button"
                                :disabled="pagina >= totalPaginas"
                                @click="pagina++"
                            >
                                Siguiente
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <div class="aviso-academico">
                <svg viewBox="0 0 24 24">
                    <path :d="iconos.escudo" />
                </svg>

                <div>
                    <strong>Control farmacéutico académico</strong>
                    <p>
                        Módulo de consulta y trazabilidad simulada.
                        No constituye un libro oficial de control
                        de estupefacientes o psicotrópicos.
                    </p>
                </div>
            </div>
        </div>
    </FarmaLayout>
</template>

<style scoped>
.controlados {
    --principal: #294E82;
    --acento: #507DB5;
    --pastel: #DCEBFA;
    --fondo: #F4F8FD;
    --borde: #D8E3EF;

    color: #1F2937;
    display: flex;
    flex-direction: column;
    gap: 22px;
    min-width: 0;
}

.controlados.cesfam {
    --principal: #594475;
    --acento: #8570B5;
    --pastel: #EDE5F7;
    --fondo: #F8F6FC;
    --borde: #E2D9EE;
}

.controlados svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}

.indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.indicador {
    background: white;
    border: 1px solid var(--borde);
    border-radius: 17px;
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 0;
}

.indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.indicador-superior span {
    font-size: 13px;
    font-weight: 700;
    color: #374151;
}

.icono-indicador,
.icono-panel {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: white;
    color: var(--principal);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.indicador.neutro .icono-indicador {
    background: var(--pastel);
}

.indicador strong {
    font-size: 30px;
    line-height: 1.15;
    font-weight: 800;
    color: var(--principal);
}

.indicador small {
    font-size: 12px;
    color: #4B5563;
}

.indicador.principal {
    background: var(--pastel);
}

.indicador.critico {
    background: #FEE2E2;
    border-color: #FECACA;
}

.indicador.critico strong,
.indicador.critico svg {
    color: #B91C1C;
}

.indicador.advertencia {
    background: #FEF3C7;
    border-color: #FDE68A;
}

.indicador.advertencia strong,
.indicador.advertencia svg {
    color: #92400E;
}

.indicador.correcto {
    background: #DCFCE7;
    border-color: #BBF7D0;
}

.indicador.correcto strong,
.indicador.correcto svg {
    color: #166534;
}

.pestanas {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    background: white;
    padding: 8px;
    border: 1px solid var(--borde);
    border-radius: 16px;
}

.pestanas button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 12px 16px;
    border-radius: 11px;
    font-size: 13px;
    font-weight: 700;
    color: #4B5563;
    flex: 1;
    white-space: nowrap;
    transition: background .18s;
}

.pestanas button:hover {
    background: var(--fondo);
}

.pestanas button.seleccionada {
    background: var(--pastel);
    color: var(--principal);
}

.pestanas svg {
    width: 19px;
    height: 19px;
}

.panel {
    background: white;
    border: 1px solid var(--borde);
    border-radius: 18px;
    overflow: hidden;
}

.encabezado-panel {
    background: var(--pastel);
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 22px;
}

.titulo-panel {
    flex: 1;
    min-width: 0;
}

.titulo-panel h2 {
    font-size: 18px;
    font-weight: 800;
    color: #111827;
    margin: 0 0 4px;
}

.titulo-panel p {
    font-size: 13px;
    color: #374151;
    margin: 0;
}

.contador {
    background: white;
    border-radius: 10px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 700;
    color: var(--principal);
}

.contenido-panel {
    padding: 20px;
}

.filtros {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.buscador {
    position: relative;
    flex: 1;
    min-width: 210px;
}

.buscador svg {
    position: absolute;
    left: 13px;
    top: 13px;
    width: 19px;
    height: 19px;
    color: var(--acento);
}

.buscador input,
.filtros select {
    border: 1px solid var(--borde);
    border-radius: 14px;
    background: white;
    color: #1F2937;
    font-size: 13px;
    min-height: 45px;
}

.buscador input {
    width: 100%;
    padding: 11px 14px 11px 42px;
}

.filtros select {
    padding: 10px 34px 10px 12px;
}

.buscador input:focus,
.filtros select:focus {
    outline: 2px solid var(--acento);
    outline-offset: 1px;
}

.boton-limpiar {
    background: var(--principal);
    color: white;
    border-radius: 12px;
    padding: 13px 16px;
    font-size: 13px;
    font-weight: 700;
}

.tabla-contenedor {
    overflow-x: auto;
    border: 1px solid var(--borde);
    border-radius: 13px;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    min-width: 760px;
}

thead {
    background: var(--pastel);
}

th {
    padding: 14px 12px;
    font-size: 12px;
    font-weight: 800;
    color: #111827;
}

td {
    padding: 15px 12px;
    border-top: 1px solid #EDF0F4;
    font-size: 13px;
    vertical-align: middle;
}

td strong {
    font-weight: 700;
    color: #111827;
}

td small {
    display: block;
    color: #4B5563;
    font-size: 11px;
    margin-top: 4px;
}

tbody tr:hover {
    background: var(--fondo);
}

.estado {
    display: inline-block;
    border-radius: 20px;
    padding: 6px 10px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.estado.correcto {
    background: #DCFCE7;
    color: #166534;
}

.estado.critico {
    background: #FEE2E2;
    color: #B91C1C;
}

.estado.advertencia {
    background: #FEF3C7;
    color: #92400E;
}

.estado.inactivo {
    background: #F3F4F6;
    color: #4B5563;
}

.texto-critico {
    color: #B91C1C;
    font-weight: 800;
}

.capitalizar {
    text-transform: capitalize;
}

.estado-vacio {
    text-align: center;
    padding: 45px 20px;
    background: var(--fondo);
    border: 1px dashed var(--borde);
    border-radius: 14px;
}

.icono-vacio {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    border-radius: 16px;
    background: var(--pastel);
    color: var(--principal);
    margin: 0 auto 15px;
}

.icono-vacio svg {
    width: 30px;
    height: 30px;
}

.estado-vacio h3 {
    color: #111827;
    font-weight: 800;
    font-size: 16px;
}

.estado-vacio p {
    font-size: 13px;
    color: #4B5563;
    margin-top: 6px;
}

.paginacion {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-top: 20px;
    font-size: 12px;
    color: #4B5563;
}

.controles-pagina {
    display: flex;
    align-items: center;
    gap: 12px;
}

.controles-pagina button {
    background: var(--principal);
    color: white;
    border-radius: 9px;
    padding: 9px 13px;
    font-weight: 700;
}

.controles-pagina button:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.alerta-vencidos,
.aviso-academico {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px 18px;
    border-radius: 14px;
    font-size: 13px;
}

.alerta-vencidos {
    background: #FEE2E2;
    border: 1px solid #FECACA;
    color: #991B1B;
}

.aviso-academico {
    background: white;
    border: 1px solid var(--borde);
    color: var(--principal);
}

.alerta-vencidos strong,
.aviso-academico strong {
    font-weight: 800;
}

.alerta-vencidos p,
.aviso-academico p {
    margin: 4px 0 0;
    color: #374151;
    line-height: 1.5;
}

@media (max-width: 1100px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .indicadores {
        grid-template-columns: 1fr;
    }

    .contenido-panel {
        padding: 12px;
    }

    .pestanas button {
        flex-basis: 100%;
        justify-content: flex-start;
    }

    .filtros > * {
        width: 100%;
    }

    .encabezado-panel {
        flex-wrap: wrap;
    }
}

@media (prefers-reduced-motion: reduce) {
    .controlados * {
        transition: none !important;
    }
}
</style>
