<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'
const props = defineProps({ entorno: String, carros: {type:Array,default:()=>[]}, medicamentos:{type:Array,default:()=>[]} })
const page = usePage()
const administrar = computed(()=>['Administrador','Quimico Farmaceutico','Químico Farmacéutico'].includes(page.props.auth?.user?.rol))
const seleccionado = ref(null), accion = ref(''), tab = ref('stock')
const carro = computed(()=>props.carros.find(c=>c.id===seleccionado.value) ?? props.carros[0])
const datos = useForm({nombre:'',servicio:'',observaciones:''})
const config = useForm({medicamento_id:'',cantidad_minima:1,cantidad_objetivo:1,observaciones:''})
const repo = useForm({medicamento_id:'',cantidad:1})
const uso = useForm({medicamento_id:'',cantidad:1,motivo:'',referencia_evento:'',observaciones:''})
const estado = useForm({estado:'revision'})
const etiquetas = {operativo:'Operativo',revision:'En revisión',inactivo:'Inactivo',agotado:'Agotado',critico:'Crítico',reposicion:'Por reponer',normal:'Normal'}
const base = computed(()=>`/carros-paro/${carro.value?.id}`)
const formulario = computed(()=>({crear:datos,editar:datos,configurar:config,reponer:repo,uso,estado}[accion.value]))
function abrir(tipo,a){
 accion.value=tipo
 const f=formulario.value; f.reset(); f.clearErrors()
 if(tipo==='editar') Object.assign(datos,{nombre:carro.value.ubicacion.nombre,servicio:carro.value.servicio,observaciones:carro.value.observaciones??''})
 if(tipo==='configurar' && a) Object.assign(config,{medicamento_id:a.medicamento_id,cantidad_minima:a.cantidad_minima,cantidad_objetivo:a.cantidad_objetivo,observaciones:carro.value.detalles.find(d=>d.medicamento_id===a.medicamento_id)?.observaciones??''})
 if(tipo==='reponer') Object.assign(repo,{medicamento_id:a.medicamento_id,cantidad:a.cantidad_reponer})
 if(tipo==='uso') uso.medicamento_id=a.medicamento_id
 if(tipo==='estado') estado.estado=carro.value.estado
}
function guardar(){
 const opts={preserveScroll:true,onSuccess:()=>{accion.value=''}}
 if(accion.value==='crear') datos.post('/carros-paro',opts)
 if(accion.value==='editar') datos.put(base.value,opts)
 if(accion.value==='configurar') config.post(base.value+'/medicamentos',opts)
 if(accion.value==='reponer') repo.post(base.value+'/reponer',opts)
 if(accion.value==='uso') uso.post(base.value+'/usos',opts)
 if(accion.value==='estado') estado.patch(base.value+'/estado',opts)
}
const titulos={crear:'Nuevo carro de paro',editar:'Editar carro',configurar:'Configurar medicamento',reponer:'Reposición desde bodega',uso:'Registrar utilización simulada',estado:'Cambiar estado'}
</script>
<template>
<Head title="Carros de paro" />
<FarmaLayout titulo="Carros de paro" subtitulo="Farmacia asistencial">
<section class="cp">
<Link href="/lotes" class="back fc-btn-navegacion"><svg class="fc-icono-volver" viewBox="0 0 24 24"
    fill="none" stroke-width="1.8"
    stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true">
    <path d="M19 12H5M12 19l-7-7 7-7"/>
</svg>Inventario y lotes</Link>
<header><div><h1>Carros de paro</h1><p>Control de existencias y utilización · CESFAM · Simulación académica</p></div><button v-if="administrar" @click="abrir('crear')">+ Nuevo carro</button></header>
<div v-if="page.props.flash?.success" class="success">{{page.props.flash.success}}</div>
<div class="cards"><div><small>Carros registrados</small><strong>{{carros.length}}</strong></div><div><small>Operativos</small><strong>{{carros.filter(c=>c.estado==='operativo').length}}</strong></div><div><small>En revisión</small><strong>{{carros.filter(c=>c.estado==='revision').length}}</strong></div></div>
<div v-if="!carro" class="panel">No hay carros registrados. {{administrar?'Crea el primero para comenzar.':''}}</div>
<template v-else>
<div class="panel"><label>Seleccionar carro<select :value="carro.id" @change="seleccionado=Number($event.target.value);accion=''" ><option v-for="c in carros" :key="c.id" :value="c.id">{{c.ubicacion.nombre}} — {{c.servicio}}</option></select></label><header><div><h2>{{carro.ubicacion.nombre}}</h2><p>{{carro.servicio}} · {{carro.ubicacion.codigo}}</p><span class="tag" :class="carro.estado">{{etiquetas[carro.estado]}}</span><p v-if="carro.observaciones">{{carro.observaciones}}</p></div><div class="actions" v-if="administrar"><button class="secondary" @click="abrir('editar')">Editar</button><button class="secondary" @click="abrir('estado')">Cambiar estado</button><button v-if="carro.estado!=='inactivo'" @click="abrir('configurar')">+ Medicamento</button></div></header></div>
<nav><button :class="{active:tab==='stock'}" @click="tab='stock'">Existencias y alertas</button><button :class="{active:tab==='usos'}" @click="tab='usos'">Historial de utilización</button></nav>
<div v-if="tab==='stock'" class="panel scroll"><table><thead><tr><th>Medicamento</th><th>Mínimo</th><th>Objetivo</th><th>Stock útil</th><th>Vencido</th><th>Por vencer</th><th>Faltante</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><tr v-for="a in carro.alertas" :key="a.medicamento_id"><td>{{a.medicamento.nombre}} {{a.medicamento.concentracion}}<small>{{a.medicamento.codigo}}</small><details v-if="a.lotes?.length"><summary>Lotes</summary><div v-for="s in a.lotes" :key="s.id">{{s.lote.numero_lote}} · {{s.cantidad}} u. · {{s.lote.fecha_vencimiento?.slice(0,10)}}</div></details></td><td>{{a.cantidad_minima}}</td><td>{{a.cantidad_objetivo}}</td><td>{{a.stock_util}}</td><td>{{a.stock_vencido}}</td><td>{{a.stock_proximo_vencer}}</td><td>{{a.cantidad_reponer}}</td><td><span class="tag" :class="a.estado">{{etiquetas[a.estado]}}</span></td><td><div class="actions" v-if="carro.estado!=='inactivo'"><button v-if="administrar" class="secondary" @click="abrir('configurar',a)">Editar</button><button v-if="a.cantidad_reponer>0 && a.estado!=='inactivo'" @click="abrir('reponer',a)">Reponer</button><button v-if="carro.estado==='operativo' && a.stock_util>0 && a.estado!=='inactivo'" class="secondary" @click="abrir('uso',a)">Registrar uso</button></div></td></tr><tr v-if="!carro.alertas?.length"><td colspan="9">Sin medicamentos configurados.</td></tr></tbody></table></div>
<div v-else class="panel scroll"><h2>Últimos 100 registros</h2><table><thead><tr><th>Fecha</th><th>Medicamento</th><th>Lote</th><th>Cantidad</th><th>Motivo</th><th>Evento</th><th>Usuario</th></tr></thead><tbody><tr v-for="u in carro.usos" :key="u.id"><td>{{new Date(u.fecha_utilizacion).toLocaleString('es-CL')}}</td><td>{{u.lote?.medicamento?.nombre}}</td><td>{{u.lote?.numero_lote}}</td><td>{{u.cantidad}}</td><td>{{u.motivo}}<small>{{u.observaciones}}</small></td><td>{{u.referencia_evento||'—'}}</td><td>{{u.usuario?.name}}</td></tr><tr v-if="!carro.usos?.length"><td colspan="7">Sin utilizaciones registradas.</td></tr></tbody></table></div>
</template>
<div v-if="accion" class="overlay"><form class="dialog" @submit.prevent="guardar"><h2>{{titulos[accion]}}</h2><template v-if="['crear','editar'].includes(accion)"><label>Nombre<input v-model="datos.nombre" required maxlength="100"></label><label>Servicio<input v-model="datos.servicio" required maxlength="150"></label><label>Observaciones<textarea v-model="datos.observaciones" maxlength="2000"/></label></template>
<template v-if="accion==='configurar'"><label>Medicamento<select v-model="config.medicamento_id" required><option value="" disabled>Seleccionar</option><option v-for="m in medicamentos" :key="m.id" :value="m.id">{{m.nombre}} {{m.concentracion}} ({{m.codigo}})</option></select></label><label>Cantidad mínima<input type="number" v-model.number="config.cantidad_minima" min="1" max="1000000" required></label><label>Cantidad objetivo<input type="number" v-model.number="config.cantidad_objetivo" :min="config.cantidad_minima" max="1000000" required></label><label>Observaciones<textarea v-model="config.observaciones" maxlength="2000"/></label></template>
<template v-if="accion==='reponer'"><p>{{carro.alertas.find(a=>a.medicamento_id===repo.medicamento_id)?.medicamento.nombre}}</p><label>Cantidad a trasladar<input type="number" v-model.number="repo.cantidad" min="1" :max="carro.alertas.find(a=>a.medicamento_id===repo.medicamento_id)?.cantidad_reponer" required></label></template>
<template v-if="accion==='uso'"><p>{{carro.alertas.find(a=>a.medicamento_id===uso.medicamento_id)?.medicamento.nombre}}</p><label>Cantidad utilizada<input type="number" v-model.number="uso.cantidad" min="1" :max="carro.alertas.find(a=>a.medicamento_id===uso.medicamento_id)?.stock_util" required></label><label>Motivo<input v-model="uso.motivo" maxlength="255" required></label><label>Referencia de evento simulado<input v-model="uso.referencia_evento" maxlength="100"></label><label>Observaciones<textarea v-model="uso.observaciones" maxlength="2000"/></label></template>
<label v-if="accion==='estado'">Estado<select v-model="estado.estado"><option v-for="e in ['operativo','revision','inactivo']" :key="e" :value="e">{{etiquetas[e]}}</option></select></label>
<div v-for="(error,key) in formulario.errors" :key="key" class="error">{{error}}</div><div class="actions"><button type="button" class="secondary" :disabled="formulario.processing" @click="accion=''">Cancelar</button><button :disabled="formulario.processing">{{formulario.processing?'Guardando…':'Confirmar'}}</button></div></form></div>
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

.cp button {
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
    border-radius: 8px;
    padding: 9px;
    margin-top: 5px;
    background: white;
    color: var(--fc-heading);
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
</style>
