<script setup>
import { reactive, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import GraficoModulo from '@/Components/GraficoModulo.vue'
import FichaDetalle from '@/Components/FichaDetalle.vue'

const props = defineProps({
    entorno: String,
    registros: Object,
    resumen: Object,
    filtros: Object,
    opciones: Object,
    grafico: Array,
})

const icono = 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M9 12l2 2 4-4'

const campos = [
    'buscar', 'modulo', 'accion',
    'rol', 'resultado', 'desde', 'hasta'
]

const filtros = reactive(
    Object.fromEntries(
        campos.map(campo => [
            campo, props.filtros?.[campo] || ''
        ])
    )
)

const cargando = ref(false)
const seleccionado = ref(null)

const resultados = {
    completada: 'Completada',
    redirigida: 'Redirigida',
    rechazada: 'Rechazada',
    fallida: 'Fallida',
}

function consultar(pagina = 1) {
    router.get('/auditoria', {
        ...Object.fromEntries(
            Object.entries(filtros)
                .filter(([, valor]) => valor !== '')
        ),
        page: pagina,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => cargando.value = true,
        onFinish: () => cargando.value = false,
    })
}

function limpiar() {
    campos.forEach(campo => filtros[campo] = '')
    consultar()
}

function numero(valor) {
    return Number(valor || 0).toLocaleString('es-CL')
}

function fecha(valor) {
    if (!valor) return 'Sin registro'

    return new Date(valor).toLocaleString('es-CL', {
        timeZone: 'America/Santiago',
        dateStyle: 'short',
        timeStyle: 'short',
    })
}

function codigo(id) {
    return 'AUD-' + String(id).padStart(6, '0')
}
</script>

<template>
    <Head title="Auditoría y trazabilidad | FarmaControl"/>

    <FarmaLayout
        titulo="Auditoría y trazabilidad"
        :ocultar-encabezado="true"
        v-slot="{ modulos }"
    >
        <div class="auditoria" :class="{ cesfam: entorno === 'cesfam' }">

            <EncabezadoModulo
                titulo="Auditoría y trazabilidad"
                descripcion="Supervisa las actividades, responsables y resultados de las operaciones registradas en el sistema."
                :icono="icono"
                seccion="Seguridad y control"
                :modulos="modulos"
                :rutas="['/auditoria']"
            />

            <div class="indicadores">
                <IndicadorModulo
                    titulo="Actividades registradas"
                    :valor="numero(resumen.total)"
                    tipo="primary"
                    descripcion="Historial del entorno"
                />

                <IndicadorModulo
                    titulo="Actividades de hoy"
                    :valor="numero(resumen.hoy)"
                    tipo="neutral"
                    descripcion="Actividad de la jornada"
                />

                <IndicadorModulo
                    titulo="Solicitudes completadas"
                    :valor="numero(resumen.completadas)"
                    tipo="success"
                    descripcion="Respuestas confirmadas"
                />

                <IndicadorModulo
                    titulo="Incidencias registradas"
                    :valor="numero(resumen.incidencias)"
                    :tipo="resumen.incidencias ? 'danger' : 'success'"
                    descripcion="Rechazos y errores"
                />
            </div>

            <GraficoModulo
                titulo="Actividad del sistema"
                descripcion="Solicitudes registradas durante los últimos siete días."
                tipo="barras"
                :datos="grafico"
                unidad="Actividades"
            />

            <section class="panel">
                <header class="fc-panel-header cabecera">
                    <div class="icono-panel">
                        <svg viewBox="0 0 24 24">
                            <path :d="icono"/>
                        </svg>
                    </div>

                    <div class="titulo-panel">
                        <h2>Registro de actividades</h2>
                        <p>Consulta las operaciones y sus responsables.</p>
                    </div>

                    <span class="contador">
                        {{ numero(registros.total) }} registros
                    </span>
                </header>

                <div class="contenido">
                    <form class="filtros" @submit.prevent="consultar()">
                        <label class="busqueda">
                            Buscar actividad
                            <input
                                v-model="filtros.buscar"
                                placeholder="Usuario, módulo, acción o ID..."
                                maxlength="100"
                            />
                        </label>

                        <label>
                            Módulo
                            <select v-model="filtros.modulo">
                                <option value="">Todos los módulos</option>
                                <option
                                    v-for="valor in opciones.modulo"
                                    :key="valor"
                                    :value="valor"
                                >{{ valor }}</option>
                            </select>
                        </label>

                        <label>
                            Acción
                            <select v-model="filtros.accion">
                                <option value="">Todas las acciones</option>
                                <option
                                    v-for="valor in opciones.accion"
                                    :key="valor"
                                    :value="valor"
                                >{{ valor }}</option>
                            </select>
                        </label>

                        <label>
                            Rol
                            <select v-model="filtros.rol">
                                <option value="">Todos los roles</option>
                                <option
                                    v-for="valor in opciones.rol"
                                    :key="valor"
                                    :value="valor"
                                >{{ valor }}</option>
                            </select>
                        </label>

                        <label>
                            Resultado
                            <select v-model="filtros.resultado">
                                <option value="">Todos los resultados</option>
                                <option
                                    v-for="(nombre, valor) in resultados"
                                    :key="valor"
                                    :value="valor"
                                >{{ nombre }}</option>
                            </select>
                        </label>

                        <label>
                            Desde
                            <input
                                v-model="filtros.desde"
                                type="date"
                                :max="filtros.hasta || undefined"
                            />
                        </label>

                        <label>
                            Hasta
                            <input
                                v-model="filtros.hasta"
                                type="date"
                                :min="filtros.desde || undefined"
                            />
                        </label>

                        <div class="acciones">
                            <button
                                type="submit"
                                :disabled="cargando"
                            >
                                {{ cargando ? 'Consultando...' : 'Aplicar filtros' }}
                            </button>

                            <button
                                type="button"
                                class="secundario"
                                :disabled="cargando"
                                @click="limpiar"
                            >
                                Limpiar
                            </button>
                        </div>
                    </form>

                    <div
                        v-if="registros.data.length"
                        class="tabla"
                    >
                        <table>
                            <thead>
                                <tr>
                                    <th>Registro</th>
                                    <th>Usuario y rol</th>
                                    <th>Módulo</th>
                                    <th>Acción</th>
                                    <th>Resultado</th>
                                    <th>Detalle</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="registro in registros.data"
                                    :key="registro.id"
                                >
                                    <td>
                                        <strong>{{ codigo(registro.id) }}</strong>
                                        <small>{{ fecha(registro.created_at) }}</small>
                                    </td>

                                    <td>
                                        <strong>
                                            {{ registro.usuario || 'Sin identificar' }}
                                        </strong>
                                        <small>{{ registro.rol || 'Sin rol' }}</small>
                                    </td>

                                    <td>{{ registro.modulo }}</td>
                                    <td>{{ registro.accion }}</td>

                                    <td>
                                        <span
                                            class="estado"
                                            :class="registro.resultado"
                                        >
                                            {{ resultados[registro.resultado] }}
                                        </span>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="ver"
                                            aria-label="Ver detalle de actividad"
                                            @click="seleccionado = registro"
                                        >
                                            <svg viewBox="0 0 24 24">
                                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7S2 12 2 12z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/>
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="vacio">
                        <h3>No se encontraron actividades</h3>
                        <p>Los registros aparecerán al realizar operaciones en el sistema.</p>
                    </div>

                    <div
                        v-if="registros.total"
                        class="paginacion"
                    >
                        <span>
                            Mostrando {{ registros.from }}
                            a {{ registros.to }}
                            de {{ numero(registros.total) }}
                        </span>

                        <div class="acciones">
                            <button
                                type="button"
                                :disabled="cargando || registros.current_page <= 1"
                                @click="consultar(registros.current_page - 1)"
                            >
                                Anterior
                            </button>

                            <strong>
                                {{ registros.current_page }} /
                                {{ registros.last_page }}
                            </strong>

                            <button
                                type="button"
                                :disabled="cargando || registros.current_page >= registros.last_page"
                                @click="consultar(registros.current_page + 1)"
                            >
                                Siguiente
                            </button>
                        </div>
                    </div>
                </div>
            </section>


            <FichaDetalle
                :abierto="!!seleccionado"
                titulo="Detalle de actividad"
                descripcion="Información y trazabilidad de la operación registrada."
                :codigo="seleccionado ? codigo(seleccionado.id) : ''"
                ancho="820px"
                @cerrar="seleccionado = null"
            >
                <div v-if="seleccionado">

                    <div class="resumen-detalle">
                        <div>
                            <strong>Resultado de la operación</strong>
                            <p>{{ seleccionado.accion }}</p>
                        </div>

                        <span
                            class="estado"
                            :class="seleccionado.resultado"
                        >
                            {{ resultados[seleccionado.resultado] }}
                        </span>
                    </div>

                    <div class="datos-detalle">

                        <div>
                            <small>Usuario</small>
                            <strong>{{ seleccionado.usuario || 'Sin identificar' }}</strong>
                        </div>

                        <div>
                            <small>Rol registrado</small>
                            <strong>{{ seleccionado.rol || 'Sin rol' }}</strong>
                        </div>

                        <div>
                            <small>Entorno</small>
                            <strong>{{
                                seleccionado.entorno === 'cesfam'
                                    ? 'Farmacia Asistencial CESFAM'
                                    : seleccionado.entorno === 'privada'
                                        ? 'Farmacia Privada'
                                        : 'Sin entorno'
                            }}</strong>
                        </div>

                        <div>
                            <small>Fecha y hora</small>
                            <strong>{{ fecha(seleccionado.created_at) }}</strong>
                        </div>

                        <div>
                            <small>Módulo</small>
                            <strong>{{ seleccionado.modulo }}</strong>
                        </div>

                        <div>
                            <small>Acción realizada</small>
                            <strong>{{ seleccionado.accion }}</strong>
                        </div>

                        <div>
                            <small>Método HTTP</small>
                            <strong>{{ seleccionado.metodo }}</strong>
                        </div>

                        <div>
                            <small>Código de respuesta</small>
                            <strong>{{ seleccionado.codigo_respuesta }}</strong>
                        </div>

                        <div>
                            <small>Operación sensible</small>
                            <strong>{{ seleccionado.sensible ? 'Sí' : 'No' }}</strong>
                        </div>

                        <div class="ruta-detalle">
                            <small>Ruta de operación</small>
                            <strong>{{ seleccionado.ruta }}</strong>
                        </div>

                    </div>

                    <div class="aviso-detalle">
                        Registro de trazabilidad del sistema.
                        Uso exclusivamente académico de INACAP.
                    </div>

                </div>
            </FichaDetalle>

            <div class="aviso">
                <strong>Registro de trazabilidad académica</strong>
                <p>
                    Las actividades corresponden a solicitudes registradas
                    desde la activación de la auditoría. No se almacenan
                    contraseñas ni contenido de formularios clínicos.
                </p>
            </div>

        </div>
    </FarmaLayout>
</template>

<style scoped>
.auditoria {
    --principal: #294E82;
    --pastel: #DCEBFA;
    --fondo: #F4F8FD;
    --borde: #D8E3EF;
    display: flex;
    flex-direction: column;
    gap: 22px;
    min-width: 0;
    color: #1F2937;
}

.auditoria.cesfam {
    --principal: #594475;
    --pastel: #EDE5F7;
    --fondo: #F8F6FC;
    --borde: #E2D9EE;
}

.indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.panel {
    background: white;
    border: 1px solid var(--borde);
    border-radius: 18px;
    overflow: hidden;
}

.cabecera {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 22px;
    background: var(--pastel);
}

.icono-panel {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: white;
    color: var(--principal);
}

svg {
    width: 21px;
    height: 21px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.titulo-panel {
    flex: 1;
}

.titulo-panel h2 {
    font-size: 18px;
    font-weight: 800;
    color: #111827;
}

.titulo-panel p {
    font-size: 13px;
    color: #374151;
    margin-top: 4px;
}

.contador {
    padding: 8px 12px;
    background: white;
    border-radius: 10px;
    color: var(--principal);
    font-size: 12px;
    font-weight: 700;
}

.contenido {
    padding: 22px;
}

.filtros {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.busqueda {
    grid-column: span 2;
}

label {
    display: flex;
    flex-direction: column;
    gap: 7px;
    font-size: 13px;
    font-weight: 700;
}

input, select {
    width: 100%;
    min-height: 44px;
    border: 1px solid var(--borde);
    border-radius: 14px;
    padding: 10px 12px;
    font-size: 13px;
    font-weight: 400;
    background: white;
}

input:focus, select:focus {
    outline: 2px solid var(--principal);
    outline-offset: 1px;
}

.acciones {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.filtros .acciones {
    grid-column: span 2;
    align-self: end;
}

button {
    background: var(--principal);
    color: white;
    padding: 11px 15px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
}

button.secundario {
    background: var(--pastel);
    color: var(--principal);
}

button:disabled {
    opacity: .45;
    cursor: not-allowed;
}

.tabla {
    overflow-x: auto;
    border: 1px solid var(--borde);
    border-radius: 13px;
}

table {
    width: 100%;
    min-width: 780px;
    border-collapse: collapse;
    text-align: left;
}

thead {
    background: var(--pastel);
}

th, td {
    padding: 14px 12px;
    font-size: 13px;
}

th {
    color: #111827;
    font-weight: 800;
}

td {
    border-top: 1px solid #EDF0F4;
}

td small {
    display: block;
    margin-top: 5px;
    font-size: 11px;
    color: #4B5563;
}

tbody tr:hover {
    background: var(--fondo);
}

.estado {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.completada {
    background: #DCFCE7;
    color: #166534;
}

.redirigida {
    background: var(--pastel);
    color: var(--principal);
}

.rechazada, .fallida {
    background: #FEE2E2;
    color: #B91C1C;
}

.ver {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    padding: 0;
    background: var(--pastel);
    color: var(--principal);
}

.paginacion {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-top: 20px;
    font-size: 12px;
    color: #4B5563;
}

.vacio {
    padding: 45px 20px;
    text-align: center;
    border-radius: 14px;
    background: var(--fondo);
    border: 1px dashed var(--borde);
}

.vacio h3 {
    font-weight: 800;
    color: #111827;
}

.vacio p {
    margin-top: 8px;
    font-size: 13px;
    color: #4B5563;
}


.resumen-detalle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding: 16px;
    border-radius: 12px;
    background: var(--pastel);
    margin-bottom: 18px;
}

.resumen-detalle strong {
    font-size: 14px;
    color: #111827;
}

.resumen-detalle p {
    margin-top: 5px;
    font-size: 13px;
    color: #4B5563;
}

.datos-detalle {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    padding: 0;
}

.datos-detalle > div {
    min-width: 0;
    padding: 14px;
    background: var(--fondo);
    border: 1px solid var(--borde);
    border-radius: 12px;
    overflow-wrap: anywhere;
}

.datos-detalle small {
    display: block;
    color: #4B5563;
    font-size: 12px;
    margin-bottom: 7px;
}

.datos-detalle strong {
    font-size: 13px;
    color: #1F2937;
    font-weight: 700;
}

.ruta-detalle {
    grid-column: 1 / -1;
}

.aviso-detalle {
    margin-top: 18px;
    padding: 13px 15px;
    border-left: 3px solid var(--principal);
    background: var(--fondo);
    border-radius: 8px;
    font-size: 12px;
    color: #4B5563;
}

.aviso {
    padding: 17px 20px;
    background: white;
    border: 1px solid var(--borde);
    border-radius: 14px;
    font-size: 13px;
}

.aviso strong {
    color: var(--principal);
}

.aviso p {
    margin-top: 5px;
    color: #4B5563;
}

@media (max-width: 1100px) {
    .indicadores, .filtros, .datos-detalle {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .indicadores, .filtros, .datos-detalle {
        grid-template-columns: 1fr;
    }

    .busqueda, .filtros .acciones {
        grid-column: span 1;
    }

    .cabecera {
        flex-wrap: wrap;
    }

    .contenido {
        padding: 12px;
    }
}
</style>
