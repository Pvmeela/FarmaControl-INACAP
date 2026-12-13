<script setup>
import { computed, ref, watch } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import PaginacionModulo from '@/Components/PaginacionModulo.vue'
import AccionesTabla from '@/Components/AccionesTabla.vue'
import EstadoModulo from '@/Components/EstadoModulo.vue'
import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'
import FormularioSeccion from '@/Components/FormularioSeccion.vue'
import AlertaModulo from '@/Components/AlertaModulo.vue'
const props = defineProps({ entorno: String, carros: {type:Array,default:()=>[]}, medicamentos:{type:Array,default:()=>[]} })
const page = usePage()
const administrar = computed(()=>['Administrador','Quimico Farmaceutico','Químico Farmacéutico'].includes(page.props.auth?.user?.rol?.nombre ?? page.props.auth?.user?.rol))
const seleccionado = ref(null), accion = ref(''), tab = ref('stock')
const carro = computed(()=>props.carros.find(c=>c.id===seleccionado.value) ?? props.carros[0])
const servicios = computed(()=>[...new Set(props.carros.map(c=>c.servicio).filter(Boolean))].sort())
const alertas = computed(()=>carro.value?.alertas ?? [])
const fecha = v=>v?new Date(v).toLocaleString('es-CL'):'Sin registro'
function elegir(id){seleccionado.value=Number(id);tab.value='stock';accion.value=''}
const datos = useForm({nombre:'',servicio:'',observaciones:''})
const config = useForm({medicamento_id:'',cantidad_minima:1,cantidad_objetivo:1,observaciones:''})
const repo = useForm({medicamento_id:'',cantidad:1})
const uso = useForm({medicamento_id:'',cantidad:1,motivo:'',observaciones:''})
const revision = useForm({sello_nuevo:'',sello_integro:'',limpieza_conforme:'',orden_conforme:'',envases_conformes:'',observaciones:'',conteos:[]})
const checklist = [{clave:'sello_integro',texto:'Sello íntegro'},{clave:'limpieza_conforme',texto:'Limpieza conforme'},{clave:'orden_conforme',texto:'Orden conforme'},{clave:'envases_conformes',texto:'Envases íntegros'}]
const responsable = computed(()=>page.props.auth?.user ?? {})
const tipoEstado = e => ['operativo','normal','conforme'].includes(e)?'success':['critico','agotado','no_conforme'].includes(e)?'danger':['revision','reposicion','con_observaciones'].includes(e)?'warning':'neutral'
const resultadoTexto = e => ({conforme:'Conforme',con_observaciones:'Con observaciones',no_conforme:'No conforme'}[e] ?? e)
const estado = useForm({estado:'revision'})
const etiquetas = {operativo:'Operativo',revision:'En revisión',inactivo:'Inactivo',agotado:'Agotado',critico:'Crítico',reposicion:'Por reponer',normal:'Normal'}
const base = computed(()=>`/carros-paro/${carro.value?.id}`)
const formulario = computed(()=>({crear:datos,editar:datos,configurar:config,reponer:repo,uso,estado,revision}[accion.value]))
function abrir(tipo,a){
 accion.value=tipo
 const f=formulario.value; f.reset(); f.clearErrors()
 if(tipo==='editar') Object.assign(datos,{nombre:carro.value.ubicacion.nombre,servicio:carro.value.servicio,observaciones:carro.value.observaciones??''})
 if(tipo==='configurar' && a) Object.assign(config,{medicamento_id:a.medicamento_id,cantidad_minima:a.cantidad_minima,cantidad_objetivo:a.cantidad_objetivo,observaciones:carro.value.detalles.find(d=>d.medicamento_id===a.medicamento_id)?.observaciones??''})
 if(tipo==='reponer') Object.assign(repo,{medicamento_id:a.medicamento_id,cantidad:a.cantidad_reponer})
 if(tipo==='uso') uso.medicamento_id=a.medicamento_id
 if(tipo==='revision') revision.conteos=(carro.value.alertas??[]).map(a=>({medicamento_id:a.medicamento_id,stock_fisico:'',observaciones:''}))
 if(tipo==='estado') estado.estado=carro.value.estado
}
function guardar(){
 const opts={preserveScroll:true,onSuccess:()=>{accion.value=''}}
 if(accion.value==='crear') datos.post('/carros-paro',opts)
 if(accion.value==='editar') datos.put(base.value,opts)
 if(accion.value==='configurar') config.post(base.value+'/medicamentos',opts)
 if(accion.value==='reponer') repo.post(base.value+'/reponer',opts)
 if(accion.value==='uso') uso.post(base.value+'/usos',opts)
 if(accion.value==='revision') revision.post(base.value+'/revisiones',opts)
 if(accion.value==='estado') estado.patch(base.value+'/estado',opts)
}
const descripciones = {crear:'Identifica el carro y el servicio asistencial al que pertenece.',editar:'Actualiza la identificación del carro.',configurar:'Define las cantidades mínima y objetivo del medicamento.',reponer:'Traslada existencias disponibles desde bodega CESFAM.',uso:'Registra la salida de medicamentos en un evento simulado.',estado:'Actualiza la disponibilidad operativa del carro.',revision:'Verifica las condiciones de seguridad y las existencias físicas.'}
const titulos={revision:'Registrar revisión integral',crear:'Nuevo carro de paro',editar:'Editar carro',configurar:'Configurar medicamento',reponer:'Reposición desde bodega',uso:'Registrar utilización simulada',estado:'Cambiar estado'}

const paginaActual = ref(1)
const registrosPorPagina = ref(10)

const registros = computed(() => {
    if (tab.value === 'stock') return alertas.value
    if (tab.value === 'reposiciones') return carro.value?.reposiciones ?? []
    if (tab.value === 'usos') return carro.value?.usos ?? []
    return carro.value?.revisiones ?? []
})

const totalRegistros = computed(() => registros.value.length)

const totalPaginas = computed(() =>
    Math.max(1, Math.ceil(totalRegistros.value / registrosPorPagina.value))
)

const primerRegistro = computed(() =>
    totalRegistros.value
        ? (paginaActual.value - 1) * registrosPorPagina.value + 1
        : 0
)

const ultimoRegistro = computed(() =>
    Math.min(paginaActual.value * registrosPorPagina.value, totalRegistros.value)
)

const registrosVisibles = computed(() =>
    registros.value.slice(
        (paginaActual.value - 1) * registrosPorPagina.value,
        paginaActual.value * registrosPorPagina.value
    )
)

watch(
    [tab, () => carro.value?.id, registrosPorPagina],
    () => { paginaActual.value = 1 }
)

watch(totalPaginas, total => {
    paginaActual.value = Math.min(paginaActual.value, total)
})

const verificacionesRevision = [
    ...checklist,
    { clave: 'stock_conforme', texto: 'Concordancia de stock' },
    { clave: 'vencimientos_conformes', texto: 'Vencimientos conformes' },
]

</script>
<template>
<Head title="Carros de paro" />
<FarmaLayout titulo="Carros de paro" subtitulo="Farmacia asistencial">
<section class="cp">
<EncabezadoModulo variante="bento" titulo="Carros de paro" descripcion="Control de existencias, revisiones y trazabilidad de emergencias simuladas" icono="M4 7h16v13H4z M9 7V4h6v3 M12 10v7 M8.5 13.5h7" seccion="Gestión de inventario">
<button v-if="administrar" class="cp-btn" @click="abrir('crear')">+ Nuevo carro de paro</button>
<template #ilustracion>
<svg viewBox="0 0 180 180" aria-hidden="true" class="cp-ilustracion">
<circle cx="90" cy="90" r="72" fill="currentColor" opacity=".07"/>
<g stroke="currentColor" stroke-width="2" stroke-linejoin="round">
<path d="M39 53V37h22" fill="none" stroke-linecap="round"/>
<rect x="48" y="48" width="91" height="99" rx="9" fill="white"/>
<rect x="43" y="43" width="101" height="13" rx="5" fill="currentColor" fill-opacity=".22"/>
<rect x="56" y="64" width="75" height="26" rx="4" fill="currentColor" fill-opacity=".12"/>
<rect x="56" y="96" width="75" height="19" rx="4" fill="currentColor" fill-opacity=".2"/>
<rect x="56" y="121" width="75" height="18" rx="4" fill="currentColor" fill-opacity=".1"/>
<path d="M94 69v16m-8-8h16 M85 105h18 M85 130h18" fill="none" stroke-linecap="round"/>
<circle cx="65" cy="153" r="7" fill="white"/><circle cx="123" cy="153" r="7" fill="white"/>
<path d="M25 91h12m-6-6v12 M149 27h14m-7-7v14" opacity=".4" stroke-linecap="round"/>
</g></svg>
</template>
</EncabezadoModulo>
<AlertaModulo v-if="page.props.flash?.success" tipo="success" :mensaje="page.props.flash.success" />
<div class="cp-kpis">
<IndicadorModulo titulo="Carros registrados" :valor="carros.length" tipo="primary" icono="M4 7h16v13H4z M9 7V4h6v3 M12 10v7 M8.5 13.5h7" />
<IndicadorModulo titulo="Operativos" :valor="carros.filter(c=>c.estado==='operativo').length" tipo="success" icono="M9 12l2 2 5-5 M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0" />
<IndicadorModulo titulo="En revisión" :valor="carros.filter(c=>c.estado==='revision').length" tipo="warning" icono="M12 3L2 21h20L12 3z M12 9v5 M12 17h.01" />
<IndicadorModulo titulo="Inactivos" :valor="carros.filter(c=>c.estado==='inactivo').length" tipo="danger" icono="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0 M8 8l8 8" />
</div>
<div v-if="!carro" class="panel cp-vacio"><h2>Sin carros registrados</h2><p>Registra un carro para comenzar a gestionar sus medicamentos.</p><button v-if="administrar" @click="abrir('crear')">Registrar primer carro</button></div>
<template v-if="carro">
<section class="panel cp-ficha">

    <label class="cp-selector">
        Seleccionar carro de paro
        <select :value="carro.id" @change="elegir($event.target.value)">
            <option v-for="c in carros" :key="c.id" :value="c.id">
                {{c.codigo_interno}} · {{c.ubicacion?.nombre}} — {{c.servicio}}
            </option>
        </select>
    </label>

    <div class="cp-identificacion">
        <div>
            <h2>{{carro.ubicacion?.nombre}}</h2>
            <p class="cp-identificacion-codigo">
                {{carro.codigo_interno}} · {{carro.servicio}}
            </p>

            <EstadoModulo
                :texto="etiquetas[carro.estado]"
                :tipo="tipoEstado(carro.estado)"
            />
        </div>

        <button
            v-if="administrar"
            type="button"
            class="cp-editar-carro"
            @click="abrir('editar')"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                <path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15z"/>
            </svg>
            Editar
        </button>
    </div>

    <p v-if="carro.observaciones" class="cp-observacion">
        {{carro.observaciones}}
    </p>

    <div class="cp-ultima-revision">
        <small>
            Última revisión: {{fecha(carro.ultima_revision?.fecha_revision)}}
        </small>

        <small v-if="carro.ultima_revision">
            Responsable: {{carro.ultima_revision.responsable_nombre}}
            · Sello: {{carro.ultima_revision.sello_nuevo}}
            · {{resultadoTexto(carro.ultima_revision.resultado)}}
        </small>
    </div>

    <div class="cp-grupos-acciones">

        <section class="cp-documentacion">

            <h3>Documentación</h3>

            <div class="cp-documentacion-ficha">
                <div class="cp-documentacion-icono">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <path d="M14 2v6h6M8 12h8M8 16h8"/>
                    </svg>
                </div>

                <div>
                    <strong>Ficha de control</strong>
                    <small>Documento PDF del carro de paro</small>
                </div>
            </div>

            <div class="cp-documentacion-enlaces">

                <a
                    :href="base + '/pdf'"
                    target="_blank"
                    rel="noopener"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    Visualizar
                </a>

                <a :href="base + '/pdf?descargar=1'">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>
                    </svg>
                    Descargar
                </a>

            </div>

        </section>

        <section class="cp-gestion-operativa">

            <h3>Gestión operativa</h3>

            <button
                v-if="carro.estado !== 'inactivo'"
                type="button"
                class="cp-revision-principal"
                :disabled="!alertas.length"
                @click="abrir('revision')"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <rect x="5" y="4" width="14" height="18" rx="2"/>
                    <rect x="9" y="2" width="6" height="4" rx="1" fill="currentColor"/>
                    <path d="m8 13 3 3 5-6"/>
                </svg>
                Registrar revisión
            </button>

            <button
                v-if="administrar"
                type="button"
                class="cp-cambiar-estado"
                @click="abrir('estado')"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="M20 7v5h-5M4 17v-5h5"/>
                    <path d="M5 8a8 8 0 0 1 13-3l2 3M19 16a8 8 0 0 1-13 3l-2-3"/>
                </svg>
                Cambiar estado
            </button>

            <small v-if="!alertas.length && carro.estado !== 'inactivo'">
                Configura los medicamentos antes de registrar una revisión.
            </small>

        </section>

    </div>

</section>
<nav class="cp-pestanas" aria-label="Gestión del carro"><button v-for="t in [{id:'stock',nombre:'Medicamentos'},{id:'reposiciones',nombre:'Reposiciones'},{id:'usos',nombre:'Utilizaciones'},{id:'revisiones',nombre:'Revisiones'}]" :key="t.id" :class="{active:tab===t.id}" :aria-pressed="tab===t.id" @click="tab=t.id">{{t.nombre}}</button></nav>
<div v-if="tab==='stock'" class="panel scroll"><header class="fc-panel-header"><h2>Medicamentos del carro</h2><button v-if="administrar && carro.estado!=='inactivo'" @click="abrir('configurar')">+ Medicamento</button></header><TablaModulo etiqueta="Registros del carro" anchoMinimo="850px"><thead><tr><th>Medicamento</th><th>Mínimo</th><th>Objetivo</th><th>Stock útil</th><th>Vencido</th><th>Por vencer</th><th>Faltante</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><tr v-for="a in registrosVisibles" :key="a.medicamento_id"><td>
    <div class="cp-medicamento">
        <div class="cp-medicamento-icono">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
                <rect x="7" y="3" width="10" height="18" rx="5" transform="rotate(-45 12 12)"/>
                <path d="m8.5 8.5 7 7"/>
            </svg>
        </div>
        <div class="cp-medicamento-info">
            <strong>{{a.medicamento.nombre}}</strong>
            <span>{{a.medicamento.concentracion}} · {{a.medicamento.forma_farmaceutica}}</span>
            <small>{{a.medicamento.codigo}}</small>
        </div>
    </div><details v-if="a.lotes?.length"><summary>Lotes</summary><div v-for="s in a.lotes" :key="s.id">{{s.lote.numero_lote}} · {{s.cantidad}} u. · {{s.lote.fecha_vencimiento?.slice(0,10)}}</div></details></td><td class="cp-cantidad-neutra">{{a.cantidad_minima}}</td><td class="cp-cantidad-neutra">{{a.cantidad_objetivo}}</td><td>
    <EstadoModulo
        :texto="String(a.stock_util)"
        :tipo="a.stock_util < a.cantidad_minima ? 'danger' : a.stock_util < a.cantidad_objetivo ? 'warning' : 'success'"
        :mostrarPunto="false"
    />
</td><td>
    <EstadoModulo
        :texto="String(a.stock_vencido)"
        :tipo="a.stock_vencido > 0 ? 'danger' : 'neutral'"
        :mostrarPunto="false"
    />
</td><td>
    <EstadoModulo
        :texto="String(a.stock_proximo_vencer)"
        :tipo="a.stock_proximo_vencer > 0 ? 'warning' : 'neutral'"
        :mostrarPunto="false"
    />
</td><td>
    <EstadoModulo
        :texto="String(a.cantidad_reponer)"
        :tipo="a.cantidad_reponer === 0 ? 'neutral' : a.stock_util < a.cantidad_minima ? 'danger' : 'warning'"
        :mostrarPunto="false"
    />
</td><td><EstadoModulo :texto="etiquetas[a.estado] || a.estado" :tipo="tipoEstado(a.estado)" /></td><td><div class="cp-acciones-tabla" v-if="carro.estado !== 'inactivo'">
    <AccionesTabla
        :editar="administrar"
        @editar="abrir('configurar', a)"
    >
        <button
            v-if="a.cantidad_reponer > 0 && a.estado !== 'inactivo'"
            type="button"
            class="cp-accion-icono"
            title="Reponer medicamento"
            aria-label="Reponer medicamento"
            @click.stop="abrir('reponer', a)"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 8h16v13H4z M3 3h18v5H3z M12 11v7 M8.5 14.5h7"/>
            </svg>
        </button>

        <button
            v-if="carro.estado === 'operativo' && a.stock_util > 0 && a.estado !== 'inactivo'"
            type="button"
            class="cp-accion-icono"
            title="Registrar utilización"
            aria-label="Registrar utilización"
            @click.stop="abrir('uso', a)"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 4h10v16H4z M9 12h12 M17 8l4 4-4 4"/>
            </svg>
        </button>
    </AccionesTabla>
</div></td></tr><tr v-if="!carro.alertas?.length"><td colspan="9">Sin medicamentos configurados.</td></tr></tbody></TablaModulo>

</div>
<div v-else-if="tab==='reposiciones'" class="panel scroll">
    <h2 class="fc-panel-title-direct">Historial de reposiciones</h2>
    <TablaModulo etiqueta="Reposiciones del carro" anchoMinimo="850px">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Medicamento</th>
                <th>Lote</th>
                <th>Cantidad</th>
                <th>Origen</th>
                <th>Responsable</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="r in registrosVisibles" :key="r.id">
                <td>{{fecha(r.created_at)}}</td>
                <td>
                    <strong>{{r.lote?.medicamento?.nombre}}</strong>
                    <small>{{r.codigo_interno}}</small>
                </td>
                <td>{{r.lote?.numero_lote || 'Sin registro'}}</td>
                <td><strong>{{r.cantidad}} unidades</strong></td>
                <td>{{r.origen?.nombre}}</td>
                <td>{{r.usuario?.name}}</td>
            </tr>
            <tr v-if="!carro.reposiciones?.length">
                <td colspan="6">Sin reposiciones registradas.</td>
            </tr>
        </tbody>
    </TablaModulo>

</div>
<div v-else-if="tab==='usos'" class="panel scroll"><h2 class="fc-panel-title-direct">Historial de utilizaciones</h2><TablaModulo etiqueta="Registros del carro" anchoMinimo="850px"><thead><tr><th>Fecha</th><th>Medicamento</th><th>Lote</th><th>Cantidad</th><th>Motivo</th><th>Evento</th><th>Usuario</th></tr></thead><tbody><tr v-for="u in registrosVisibles" :key="u.id"><td>{{new Date(u.fecha_utilizacion).toLocaleString('es-CL')}}</td><td>{{u.lote?.medicamento?.nombre}}</td><td>{{u.lote?.numero_lote}}</td><td>{{u.cantidad}}</td><td>{{u.motivo}}<small>{{u.observaciones}}</small></td><td>{{u.referencia_evento||'—'}}</td><td>{{u.usuario?.name}}</td></tr><tr v-if="!carro.usos?.length"><td colspan="7">Sin utilizaciones registradas.</td></tr></tbody></TablaModulo></div>
<div v-else-if="tab==='revisiones'" class="panel cp-historial-revisiones">

    <header class="fc-panel-header">
        <div>
            <h2>Historial de revisiones</h2>
            <p>Consulta los controles realizados y sus resultados.</p>
        </div>
    </header>

    <p v-if="!carro.revisiones?.length">
        Sin revisiones registradas.
    </p>

    <details
        v-for="r in registrosVisibles"
        :key="r.id"
        class="revision-item"
    >
        <summary class="cp-revision-cabecera">

            <div class="cp-revision-identidad">
                <div class="cp-documentacion-icono">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <rect x="5" y="4" width="14" height="18" rx="2"/>
                        <path d="M9 2h6v5H9z M8 13l3 3 5-6"/>
                    </svg>
                </div>

                <div>
                    <strong>{{r.codigo_interno}}</strong>
                    <small>{{fecha(r.fecha_revision)}}</small>
                </div>
            </div>

            <div class="cp-revision-responsable">
                <small>Responsable</small>
                <strong>{{r.responsable_nombre}}</strong>
            </div>

            <EstadoModulo
                :texto="resultadoTexto(r.resultado)"
                :tipo="tipoEstado(r.resultado)"
            />

            <svg class="cp-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="m6 9 6 6 6-6"/>
            </svg>

        </summary>

        <div class="cp-revision-contenido">

            <div class="cp-revision-datos">

                <div>
                    <small>Responsable</small>
                    <strong>{{r.responsable_nombre}}</strong>
                </div>

                <div>
                    <small>RUT</small>
                    <strong>{{r.responsable_rut || 'No registrado'}}</strong>
                </div>

                <div>
                    <small>Cargo registrado</small>
                    <strong>{{r.responsable_rol}}</strong>
                </div>

                <div>
                    <small>Fecha de revisión</small>
                    <strong>{{fecha(r.fecha_revision)}}</strong>
                </div>

                <div>
                    <small>Sello anterior</small>
                    <strong>{{r.sello_anterior || 'Sin registro'}}</strong>
                </div>

                <div>
                    <small>Nuevo sello</small>
                    <strong>{{r.sello_nuevo}}</strong>
                </div>

            </div>

            <section class="cp-revision-seccion">

                <h3>Lista de verificación</h3>

                <div class="cp-checklist-historial">
                    <div
                        v-for="c in verificacionesRevision"
                        :key="c.clave"
                        class="cp-checklist-item"
                    >
                        <span>{{c.texto}}</span>

                        <EstadoModulo
                            :texto="r[c.clave] ? 'Conforme' : 'No conforme'"
                            :tipo="r[c.clave] ? 'success' : 'danger'"
                        />
                    </div>
                </div>

            </section>

            <section class="cp-revision-seccion">

                <h3>Conteo físico registrado</h3>

                <TablaModulo etiqueta="Detalle de conteo" anchoMinimo="700px">
                    <thead>
                        <tr>
                            <th>Medicamento</th>
                            <th>Sistema</th>
                            <th>Físico</th>
                            <th>Diferencia</th>
                            <th>Vencido</th>
                            <th>Por vencer</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="d in r.detalles" :key="d.id">

                            <td><strong>{{d.medicamento?.nombre}}</strong></td>
                            <td>{{d.stock_sistema}}</td>
                            <td>{{d.stock_fisico}}</td>

                            <td>
                                <EstadoModulo
                                    :texto="String(d.diferencia)"
                                    :tipo="Number(d.diferencia) === 0 ? 'success' : 'danger'"
                                    :mostrarPunto="false"
                                />
                            </td>

                            <td>
                                <EstadoModulo
                                    :texto="String(d.stock_vencido)"
                                    :tipo="d.stock_vencido > 0 ? 'danger' : 'neutral'"
                                    :mostrarPunto="false"
                                />
                            </td>

                            <td>
                                <EstadoModulo
                                    :texto="String(d.stock_proximo_vencer)"
                                    :tipo="d.stock_proximo_vencer > 0 ? 'warning' : 'neutral'"
                                    :mostrarPunto="false"
                                />
                            </td>

                            <td>{{d.observaciones || '—'}}</td>

                        </tr>

                        <tr v-if="!r.detalles?.length">
                            <td colspan="7">Sin detalles registrados.</td>
                        </tr>
                    </tbody>
                </TablaModulo>

            </section>

            <section class="cp-revision-seccion">
                <h3>Observaciones</h3>
                <div class="cp-revision-observaciones">
                    {{r.observaciones || 'Sin observaciones registradas.'}}
                </div>
            </section>

            <section class="cp-revision-documentacion">

                <div class="cp-documentacion-ficha">
                    <div class="cp-documentacion-icono">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="M14 2H5v20h14V7z M14 2v5h5 M8 12h8 M8 16h8"/>
                        </svg>
                    </div>

                    <div>
                        <strong>Acta de revisión integral</strong>
                        <small>Documento PDF · {{r.codigo_interno}}</small>
                    </div>
                </div>

                <div class="cp-documentacion-enlaces">

                    <a
                        :href="base + '/revisiones/' + r.id + '/pdf'"
                        target="_blank"
                        rel="noopener"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        Visualizar
                    </a>

                    <a :href="base + '/revisiones/' + r.id + '/pdf?descargar=1'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>
                        </svg>
                        Descargar
                    </a>

                </div>

            </section>

        </div>

    </details>

</div>

<div class="cp-paginacion">
    <PaginacionModulo
        :paginaActual="paginaActual"
        :totalPaginas="totalPaginas"
        :totalRegistros="totalRegistros"
        :primerRegistro="primerRegistro"
        :ultimoRegistro="ultimoRegistro"
        v-model:registrosPorPagina="registrosPorPagina"
        :opciones="[10, 20, 50]"
        @cambiar-pagina="paginaActual = $event"
    />

    <small v-if="tab !== 'stock'">
        {{tab === 'revisiones'
            ? 'Se muestran hasta las últimas 50 revisiones.'
            : 'Se muestran hasta los últimos 100 registros.'}}
    </small>
</div>

</template>
<div v-if="accion" class="overlay"><div class="dialog" :class="{'dialog-amplio':accion==='revision'}" role="dialog" aria-modal="true" :aria-label="titulos[accion]">
<FormularioIntegrado :titulo="titulos[accion]" :descripcion="descripciones[accion]" icono="M9 5h6 M9 3h6v4H9z M7 5H5v16h14V5h-2 M8 12h8 M8 16h8" :procesando="formulario.processing" mostrar-cerrar @cerrar="!formulario.processing && (accion='')">
<form class="cp-form" @submit.prevent="guardar"><template v-if="['crear','editar'].includes(accion)"><FormularioSeccion titulo="Identificación del carro" descripcion="Datos de ubicación y servicio."><div class="cp-form-grid"><label>Nombre del carro *<input placeholder="Ej. Carro de paro 01" v-model="datos.nombre" required maxlength="100"></label><label>Servicio asistencial *<input list="cp-servicios" placeholder="Ej. Sala de procedimientos" v-model="datos.servicio" required maxlength="150"><datalist id="cp-servicios"><option v-for="s in servicios" :key="s" :value="s"/></datalist></label><label>Estado<input :value="accion==='crear'?'En revisión':etiquetas[carro.estado]" readonly></label></div></FormularioSeccion><FormularioSeccion :titulo="accion==='crear'?'Responsable del registro':'Responsable de la edición'" descripcion="Información del usuario autenticado."><div class="cp-form-grid"><label>Nombre<input :value="responsable.name || 'Usuario autenticado'" readonly></label><label>RUT<input :value="responsable.rut || 'No disponible en sesión'" readonly></label><label>Cargo<input :value="responsable.rol?.nombre ?? responsable.rol ?? 'Sin rol'" readonly></label><label>Fecha<input value="Automática al guardar" readonly></label></div></FormularioSeccion><FormularioSeccion titulo="Información adicional" descripcion="Observaciones relevantes del carro."><label>Observaciones<textarea placeholder="Información adicional (opcional)" v-model="datos.observaciones" maxlength="2000"/></label></FormularioSeccion><AlertaModulo v-if="accion==='crear'" tipo="info" mensaje="El carro comienza en revisión. Configura sus medicamentos, completa el abastecimiento y registra una revisión satisfactoria antes de activarlo."/></template>
<template v-if="accion==='configurar'"><FormularioSeccion titulo="Configuración de existencias" descripcion="Selecciona el medicamento y sus niveles de stock."><div class="cp-form-grid"><label>Medicamento<select v-model="config.medicamento_id" required><option value="" disabled>Seleccionar</option><option v-for="m in medicamentos" :key="m.id" :value="m.id">{{m.nombre}} {{m.concentracion}} ({{m.codigo}})</option></select></label><label>Cantidad mínima<input type="number" v-model.number="config.cantidad_minima" min="1" max="1000000" required></label><label>Cantidad objetivo<input type="number" v-model.number="config.cantidad_objetivo" :min="config.cantidad_minima" max="1000000" required></label><label class="cp-full">Observaciones<textarea placeholder="Información adicional (opcional)" v-model="config.observaciones" maxlength="2000"/></label></div></FormularioSeccion></template>
<template v-if="accion==='reponer'"><FormularioSeccion titulo="Reposición de existencias" descripcion="Cantidad que se trasladará desde bodega."><div class="cp-form-grid"><p>{{carro.alertas.find(a=>a.medicamento_id===repo.medicamento_id)?.medicamento.nombre}}</p><label>Cantidad a trasladar<input type="number" v-model.number="repo.cantidad" min="1" :max="carro.alertas.find(a=>a.medicamento_id===repo.medicamento_id)?.cantidad_reponer" required></label></div></FormularioSeccion></template>
<template v-if="accion==='uso'"><FormularioSeccion titulo="Datos de utilización" descripcion="Registra el consumo de medicamentos. La referencia del evento se genera automáticamente."><div class="cp-form-grid"><p>{{carro.alertas.find(a=>a.medicamento_id===uso.medicamento_id)?.medicamento.nombre}}</p><label>Cantidad utilizada<input type="number" v-model.number="uso.cantidad" min="1" :max="carro.alertas.find(a=>a.medicamento_id===uso.medicamento_id)?.stock_util" required></label><label>Motivo<input v-model="uso.motivo" maxlength="255" required></label><label class="cp-full">Observaciones<textarea placeholder="Información adicional (opcional)" v-model="uso.observaciones" maxlength="2000"/></label></div></FormularioSeccion></template>
<template v-if="accion==='revision'">
<AlertaModulo tipo="info" mensaje="Simulación académica. El conteo registra diferencias, no modifica automáticamente las existencias." />
<FormularioSeccion titulo="Responsable de la revisión" descripcion="Identificación automática del usuario autenticado."><div class="revision-resumen"><div><small>Responsable</small>{{responsable.name || 'Usuario autenticado'}}</div><div><small>RUT</small>{{responsable.rut || 'Se obtendrá del registro de usuario'}}</div><div><small>Fecha</small>Automática al guardar</div></div></FormularioSeccion>
<FormularioSeccion titulo="Checklist de seguridad" descripcion="Selecciona el resultado de cada verificación."><div class="check-grid"><label v-for="c in checklist" :key="c.clave">{{c.texto}}<select v-model="revision[c.clave]" required><option value="" disabled>Seleccionar</option><option :value="true">Sí</option><option :value="false">No</option></select></label></div>
<div class="cp-form-grid"><label>Sello anterior<input :value="carro.ultima_revision?.sello_nuevo || 'Sin registro'" readonly></label><label>Nuevo sello<input v-model="revision.sello_nuevo" maxlength="100" required placeholder="Código del nuevo sello"></label></div></FormularioSeccion>
<FormularioSeccion titulo="Conteo físico de medicamentos" descripcion="Ingresa las cantidades verificadas. Las diferencias no ajustan el inventario automáticamente.">
<TablaModulo etiqueta="Conteo físico" anchoMinimo="700px"><thead><tr><th>Medicamento</th><th>Sistema</th><th>Vencido</th><th>Físico</th><th>Diferencia</th><th>Observaciones</th></tr></thead><tbody><tr v-for="(c,i) in revision.conteos" :key="c.medicamento_id"><td>{{carro.alertas[i].medicamento.nombre}}</td><td>{{carro.alertas[i].stock_total}}</td><td>{{carro.alertas[i].stock_vencido}}</td><td><input :aria-label="'Conteo de '+carro.alertas[i].medicamento.nombre" type="number" min="0" max="1000000" step="1" v-model.number="c.stock_fisico" required></td><td>{{c.stock_fisico===''?'—':c.stock_fisico-carro.alertas[i].stock_total}}</td><td><input v-model="c.observaciones" maxlength="1000" aria-label="Observaciones del medicamento"></td></tr></tbody></TablaModulo></FormularioSeccion>
<FormularioSeccion titulo="Observaciones y confirmación"><label>Observaciones generales<textarea v-model="revision.observaciones" maxlength="2000" placeholder="Describe las incidencias detectadas" /></label><p>El resultado se calculará en el servidor al confirmar.</p></FormularioSeccion>
</template>
<FormularioSeccion v-if="accion==='estado'" titulo="Estado operativo"><label>Estado<select v-model="estado.estado"><option v-for="e in ['operativo','revision','inactivo']" :key="e" :value="e">{{etiquetas[e]}}</option></select></label></FormularioSeccion>
<AlertaModulo v-for="(error,key) in formulario.errors" :key="key" tipo="danger" :mensaje="error" /><div class="actions cp-form-actions"><button type="button" class="secondary" :disabled="formulario.processing" @click="accion=''">Cancelar</button><button :disabled="formulario.processing">{{formulario.processing?'Guardando…':accion==='revision'?'Registrar revisión':accion==='crear'?'Crear carro':'Guardar cambios'}}</button></div></form></FormularioIntegrado></div></div>
</section>
</FarmaLayout>
</template>
<style scoped>
.cp {
    color: var(--fc-heading);
    padding: 12px 0;
}

.cp h1 {
    font-size: calc(28px * var(--fc-font-scale, 1));
    font-weight: 750;
    margin: 12px 0 4px;
}

.cp h2 {
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin: 8px 0;
}

.cp p {
    color: var(--fc-muted);
    margin: 6px 0 14px;
}

.back {
    color: var(--fc-accent);
    font-weight: 600;
}

.cp header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(150px,1fr));
    gap: 14px;
    margin: 20px 0;
}

.cards>div,.panel,.dialog {
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    padding: 18px;
}

.cards strong {
    display: block;
    font-size: calc(28px * var(--fc-font-scale, 1));
    color: var(--fc-accent);
}

.cp small {
    display: block;
    color: var(--fc-muted);
}

.panel {
    margin: 12px 0;
}

.cp button.cp-btn, .cp .panel button, .cp nav button, .cp .dialog button {
    background: var(--fc-accent);
    color: white;
    border: 0;
    border-radius: 8px;
    padding: 9px 13px;
    font-weight: 600;
    cursor: pointer;
}

.cp button.secondary,.cp nav button {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.cp nav button.active {
    background: var(--fc-accent);
    color: white;
}

.cp button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.actions,.cp nav {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.cp label {
    display: block;
    font-weight: 600;
    margin: 10px 0;
}

.cp input,.cp select,.cp textarea {
    display: block;
    width: 100%;
    border: 1px solid var(--fc-border);
    padding: 9px;
    margin-top: 5px;
    background: white;
    color: var(--fc-heading);
    border-radius: 14px !important;
}

.scroll {
    overflow-x: auto;
}

.cp table {
    border-collapse: collapse;
    width: 100%;
    font-size: calc(14px * var(--fc-font-scale, 1));
}

.cp th,.cp td {
    text-align: left;
    padding: 12px 9px;
    border-bottom: 1px solid var(--fc-line);
    vertical-align: top;
}

.cp th {
    background: var(--fc-light);
    white-space: nowrap;
}

.tag {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 12px;
    background: var(--fc-line);
    white-space: nowrap;
}

.tag.normal,.tag.operativo,.success {
    background: var(--fc-success-light);
    color: var(--fc-success);
}

.tag.critico,.tag.agotado,.error {
    background: var(--fc-danger-light);
    color: var(--fc-danger);
}

.tag.revision,.tag.reposicion {
    background: var(--fc-warning-light);
    color: var(--fc-warning);
}

.success,.error {
    padding: 10px;
    border-radius: 8px;
    margin: 8px 0;
}

.overlay {
    position: fixed;
    inset: 0;
    z-index: 1000;
    background: rgba(23,43,56,.5);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}

.dialog {
    width: min(100%,520px);
    max-height: 90vh;
    overflow: auto;
}

.dialog .actions {
    justify-content: flex-end;
    margin-top: 18px;
}
.cp-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:20px 0}
.revision-resumen{display:flex;gap:20px;align-items:center;flex-wrap:wrap;justify-content:space-between}
.revision-item{border:1px solid var(--fc-border);border-radius:10px;padding:14px;margin:10px 0}
.revision-item summary{cursor:pointer;line-height:2}
.dialog.dialog-amplio{width:min(100%,1050px)}
.check-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}

.cp-ilustracion{width:100%;height:100%;max-width:180px;max-height:180px;color:var(--fc-accent)}
@media(max-width:760px){.cp-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:420px){.cp-kpis{grid-template-columns:1fr}}

.cp .dialog { width:min(100%,760px); padding:0; border:0; background:transparent; box-shadow:0 24px 80px #29213b33; }
.cp .dialog.dialog-amplio { width:min(100%,1150px); }
.cp-form { display:grid; gap:16px; padding: 4px; }
.cp-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 18px; }
.cp-form-grid .cp-full, .cp-form-grid label:has(select), .cp-form-grid label:only-child {grid-column:1/-1;}
.cp-form label {margin:0; font-size:14px;}
.cp-form input,.cp-form select,.cp-form textarea {min-height:44px; padding:11px 13px; box-sizing:border-box;}
.cp-form textarea {min-height:92px; resize:vertical;}
.cp-form input:focus,.cp-form select:focus,.cp-form textarea:focus {outline:2px solid var(--fc-accent); outline-offset:1px;}
.cp-form input[readonly] {background:var(--fc-background);}
.cp-form-actions {border-top:1px solid var(--fc-border); padding-top:16px; margin-top:0!important;}
.cp-form-actions button {min-height:44px; min-width:130px;}
@media(max-width:600px){.cp-form-grid{grid-template-columns:1fr}.cp-form-actions button{flex:1}.overlay{padding:8px}}

.cp-ficha p{margin:4px 0 10px}.cp-ficha>label{max-width:620px;margin-bottom:20px}.cp-ficha header{border-top:1px solid var(--fc-border);padding-top:14px}.cp-vacio{text-align:center;padding:28px}.cp .dialog{width:min(100%,850px)}

/* Documentos y homologación de tablas */

.cp-documento {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 42px;
    padding: 9px 14px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: background .2s, color .2s;
}

.cp-documento:hover {
    background: var(--fc-primary);
    color: white;
}

.cp-documento svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

.cp-acta {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin: 14px 0;
}

.cp-medicamento {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 230px;
}

.cp-medicamento-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.cp-medicamento-icono svg {
    width: 22px;
    height: 22px;
}

.cp-medicamento-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.cp-medicamento-info strong {
    color: #111827;
    font-size: 16px;
    font-weight: 750;
}

.cp-medicamento-info span {
    color: #374151;
    font-size: 13px;
}

.cp-medicamento-info small {
    color: var(--fc-primary);
    font-size: 12px;
}

.cp .panel :deep(tbody td) {
    padding: 18px 14px;
    vertical-align: middle;
    border-bottom: 1px solid var(--fc-border);
    background: white;
}

.cp .panel :deep(thead th) {
    background: var(--fc-light);
    color: var(--fc-primary);
    padding: 13px 14px;
    font-weight: 700;
}

.cp .panel :deep(tbody tr:hover td) {
    background: var(--fc-background);
}

.cp td details {
    margin-top: 8px;
    padding-left: 54px;
    font-size: 12px;
}

.cp-registros {
    padding: 16px 6px 2px;
    color: #374151;
    font-size: 13px;
}


/* Jerarquía visual del carro de paro */

.cp-ficha {
    padding: 26px;
}

.cp-selector {
    max-width: 620px;
    margin-bottom: 24px !important;
}

.cp-identificacion {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    border-top: 1px solid var(--fc-border);
    padding-top: 22px;
}

.cp-identificacion h2 {
    margin: 0 0 8px;
    color: #111827;
    font-size: 23px;
    font-weight: 750;
    text-transform: none;
}

.cp-identificacion-codigo {
    color: #374151 !important;
    margin-bottom: 12px !important;
}

.cp-observacion {
    margin: 18px 0 12px !important;
    color: #374151 !important;
}

.cp-ultima-revision {
    margin: 12px 0 22px;
    line-height: 1.7;
}

.cp .panel button.cp-editar-carro {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: white;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    padding: 10px 15px;
    min-height: 42px;
}

.cp-editar-carro svg {
    width: 17px;
    height: 17px;
}

.cp-grupos-acciones {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
    border-top: 1px solid var(--fc-border);
    padding-top: 24px;
}

.cp-grupos-acciones h3 {
    color: #111827;
    font-size: 13px;
    font-weight: 750;
    text-transform: none;
    letter-spacing: .6px;
    margin: 0 0 18px;
}

.cp-documentacion {
    padding: 4px 24px 4px 0;
    border-right: 1px solid var(--fc-border);
}

.cp-documentacion-ficha {
    display: flex;
    align-items: center;
    gap: 14px;
}

.cp-documentacion-ficha strong {
    display: block;
    font-size: 16px;
    color: #111827;
    margin-bottom: 5px;
}

.cp-documentacion-ficha small {
    font-size: 12px;
    color: #4B5563;
}

.cp-documentacion-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 52px;
    flex-shrink: 0;
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.cp-documentacion-icono svg {
    width: 25px;
    height: 25px;
}

.cp-documentacion-enlaces {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 26px;
    margin-top: 20px;
}

.cp-documentacion-enlaces a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--fc-primary);
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    padding: 6px 0;
}

.cp-documentacion-enlaces a:hover {
    text-decoration: underline;
}

.cp-documentacion-enlaces svg {
    width: 19px;
    height: 19px;
}

.cp-gestion-operativa {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
}

.cp-gestion-operativa h3 {
    margin-bottom: 6px;
}

.cp .panel button.cp-revision-principal,
.cp .panel button.cp-cambiar-estado {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 46px;
    width: 100%;
    font-size: 14px;
    font-weight: 650;
    border-radius: 8px;
}

.cp .panel button.cp-revision-principal {
    background: var(--fc-primary);
    color: white;
    border: 1px solid var(--fc-primary);
}

.cp .panel button.cp-cambiar-estado {
    background: white;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
}

.cp-gestion-operativa button svg {
    width: 19px;
    height: 19px;
}

.cp .panel button.cp-editar-carro:hover,
.cp .panel button.cp-cambiar-estado:hover {
    background: var(--fc-light);
}

.cp .panel button.cp-revision-principal:hover:not(:disabled) {
    filter: brightness(.92);
}

/* Navegación mediante pestañas subrayadas */

.cp nav.cp-pestanas {
    display: flex;
    flex-wrap: nowrap;
    gap: 26px;
    margin: 28px 0 18px;
    padding: 0 12px;
    border-bottom: 1px solid var(--fc-border);
    overflow-x: auto;
}

.cp nav.cp-pestanas button {
    background: transparent;
    color: #4B5563;
    border: 0;
    border-bottom: 3px solid transparent;
    border-radius: 0;
    padding: 14px 8px;
    font-weight: 600;
    white-space: nowrap;
    font-size: 14px;
}

.cp nav.cp-pestanas button.active {
    background: transparent;
    color: var(--fc-primary);
    border-bottom-color: var(--fc-primary);
    font-weight: 750;
}

.cp nav.cp-pestanas button:hover {
    color: var(--fc-primary);
}

@media (max-width: 650px) {
    .cp-ficha {
        padding: 18px;
    }

    .cp-grupos-acciones {
        grid-template-columns: 1fr;
        gap: 22px;
    }

    .cp-documentacion {
        border-right: 0;
        border-bottom: 1px solid var(--fc-border);
        padding: 0 0 20px;
    }

    .cp-identificacion h2 {
        font-size: 19px;
    }

    .cp nav.cp-pestanas {
        gap: 14px;
        padding: 0;
    }
}


.cp-cantidad-neutra {
    color: #374151;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

.cp .panel :deep(tbody td) {
    vertical-align: middle;
    padding: 18px 14px;
    background: #FFFFFF;
    border-bottom: 1px solid var(--fc-border);
}

.cp .panel :deep(tbody tr:hover td) {
    background: var(--fc-background, #F8F6FC);
}


/* Homologación final del carro de paro */

.cp-acciones-tabla {
    display: flex;
    align-items: center;
    white-space: nowrap;
}

.cp .panel button.cp-accion-icono {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    padding: 0;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    color: var(--fc-primary);
}

.cp .panel button.cp-accion-icono:hover {
    background: var(--fc-light);
}

.cp-accion-icono svg {
    width: 17px;
    height: 17px;
}

.cp-paginacion {
    margin: 16px 0 24px;
}

.cp-paginacion > small {
    margin-top: 10px;
    font-size: 12px;
}

.cp .revision-item {
    padding: 0;
    border-radius: 12px;
    overflow: hidden;
    background: white;
    margin: 12px 0;
}

.cp .revision-item summary {
    list-style: none;
}

.cp .revision-item summary::-webkit-details-marker {
    display: none;
}

.cp-revision-cabecera {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 16px 18px;
    cursor: pointer;
}

.cp-revision-cabecera:hover {
    background: var(--fc-background);
}

.cp-revision-identidad {
    display: flex;
    align-items: center;
    gap: 12px;
}

.cp-revision-identidad strong,
.cp-revision-responsable strong {
    color: #111827;
    font-weight: 700;
}

.cp-revision-identidad small,
.cp-revision-responsable small {
    font-size: 12px;
    line-height: 1.5;
}

.cp-chevron {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    color: var(--fc-primary);
    transition: transform .2s;
}

.revision-item[open] .cp-chevron {
    transform: rotate(180deg);
}

.cp-revision-contenido {
    padding: 22px;
    border-top: 1px solid var(--fc-border);
}

.cp-revision-datos {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.cp-revision-datos > div {
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    padding: 14px;
    overflow-wrap: anywhere;
}

.cp-revision-datos small {
    font-size: 12px;
    margin-bottom: 6px;
}

.cp-revision-datos strong {
    color: #111827;
    font-size: 14px;
}

.cp-revision-seccion {
    margin-top: 24px;
}

.cp-revision-seccion h3 {
    color: #111827;
    font-size: 14px;
    font-weight: 750;
    text-transform: none;
    margin-bottom: 12px;
}

.cp-checklist-historial {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.cp-checklist-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 12px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: #374151;
    font-size: 13px;
}

.cp-revision-observaciones {
    padding: 14px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: #374151;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.cp-revision-documentacion {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid var(--fc-border);
}

.cp-revision-documentacion .cp-documentacion-enlaces {
    margin: 0;
}

@media (max-width: 760px) {
    .cp-revision-cabecera {
        flex-wrap: wrap;
    }

    .cp-revision-datos {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .cp-checklist-historial {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .cp-revision-datos {
        grid-template-columns: 1fr;
    }

    .cp-revision-contenido {
        padding: 14px;
    }
}

</style>
