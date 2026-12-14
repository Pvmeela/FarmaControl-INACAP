<script setup>
import {computed,ref} from 'vue'
import {Head,useForm,router} from '@inertiajs/vue3'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'
import FormularioSeccion from '@/Components/FormularioSeccion.vue'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import FiltrosModulo from '@/Components/FiltrosModulo.vue'
import EstadoModulo from '@/Components/EstadoModulo.vue'
import AccionesTabla from '@/Components/AccionesTabla.vue'
const props=defineProps({clientes:Array})
const campos=[['rut','RUT'],['razon_social','Razón social'],['giro','Giro'],['direccion','Dirección'],['comuna','Comuna'],['correo','Correo (opcional)']]
const form=useForm({rut:'',razon_social:'',giro:'',direccion:'',comuna:'',correo:''})
const id=ref(null), buscar=ref(''), abierto=ref(false)
const norm=v=>String(v??'').toLowerCase().replace(/[.\s-]/g,'')
const lista=computed(()=>props.clientes.filter(c=>[c.rut,c.razon_social].some(v=>norm(v).includes(norm(buscar.value)))))
function abrir(c=null){id.value=c?.id??null;form.reset();form.clearErrors();if(c)for(const [k] of campos)form[k]=c[k]??'';abierto.value=true}
function guardar(){const opt={preserveScroll:true,onSuccess:()=>{abierto.value=false;form.reset()}};id.value?form.put('/clientes-facturacion/'+id.value,opt):form.post('/clientes-facturacion',opt)}
function estado(c){router.patch('/clientes-facturacion/'+c.id+'/estado',{activo:!c.activo},{preserveScroll:true})}
</script>
<template>
<Head title="Clientes de facturación"/><FarmaLayout><section class="clientes">
<EncabezadoModulo titulo="Clientes de facturación" descripcion="Administra los receptores de futuras facturas simuladas. Los comprobantes históricos no se modifican." seccion="Gestión comercial" icono="M3 21h18M5 21V7l7-4 7 4v14M9 10h1M14 10h1M9 14h1M14 14h1M10 21v-4h4v4"><button class="fc-btn fc-btn-primary fc-btn-accion-principal" type="button" :aria-expanded="abierto" @click="abierto ? abierto=false : abrir()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>{{ abierto ? 'Cerrar formulario' : 'Registrar cliente' }}</button></EncabezadoModulo>
<div class="fc-stats-grid"><IndicadorModulo titulo="Total clientes" :valor="clientes.length" tipo="primary"/><IndicadorModulo titulo="Activos" :valor="clientes.filter(c=>c.activo).length" tipo="success"/><IndicadorModulo titulo="Inactivos" :valor="clientes.filter(c=>!c.activo).length" tipo="danger"/></div>
<FormularioIntegrado v-if="abierto" :titulo="id?'Editar cliente':'Nuevo cliente'" descripcion="Utilice exclusivamente datos ficticios. Los campos con * son obligatorios." :procesando="form.processing" @cerrar="abierto=false"><form @submit.prevent="guardar"><FormularioSeccion titulo="Antecedentes comerciales"><div class="campos-grid"><label v-for="[k,t] in campos" :key="k" class="campo">{{t}}{{k==='correo'?'':' *'}}<input v-model.trim="form[k]" :type="k==='correo'?'email':'text'" :required="k!=='correo'" :maxlength="k==='rut'?16:k==='correo'?254:150" :aria-invalid="!!form.errors[k]"/><small v-if="form.errors[k]" role="alert">{{form.errors[k]}}</small></label></div></FormularioSeccion><div class="acciones"><button class="fc-btn fc-btn-secondary" type="button" @click="abierto=false">Cancelar</button><button class="fc-btn fc-btn-primary" :disabled="form.processing">Guardar</button></div></form></FormularioIntegrado>
<FiltrosModulo v-model="buscar" placeholder="Buscar por RUT o razón social" :filtros-activos="!!buscar" @limpiar="buscar=''"/><section class="panel"><div class="panel-titulo"><h2>Clientes registrados</h2><span>{{ lista.length }} registros</span></div><TablaModulo etiqueta="Listado de clientes" ancho-minimo="650px"><thead><tr><th>RUT</th><th>Razón social</th><th>Comuna</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><tr v-for="c in lista" :key="c.id"><td>{{c.rut}}</td><td>{{c.razon_social}}</td><td>{{c.comuna}}</td><td><EstadoModulo :tipo="c.activo?'success':'danger'" :texto="c.activo?'Activo':'Inactivo'"/></td><td class="fc-celda-acciones"><AccionesTabla editar cambiar-estado :activo="!!c.activo" @editar="abrir(c)" @cambiar-estado="estado(c)"/></td></tr><tr v-if="!lista.length"><td colspan="5" class="fc-celda-vacia"><div class="vacio"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 4h16v16H4zM8 9h8M8 13h8M8 17h4"/></svg><strong>{{ buscar ? 'No se encontraron coincidencias' : 'No hay clientes registrados' }}</strong><span>{{ buscar ? 'Prueba con otro RUT o razón social.' : 'Registra un cliente para utilizar sus datos en futuras facturas.' }}</span></div></td></tr></tbody></TablaModulo></section>
</section></FarmaLayout></template>
<style scoped>
.clientes{display:grid;gap:20px;min-width:0;padding-bottom:90px}.panel{background:var(--fc-white);border:1px solid var(--fc-border);border-radius:14px;padding:20px;display:grid;gap:16px;min-width:0}.panel-titulo{display:flex;align-items:center;justify-content:space-between;gap:12px}.panel h2{font-weight:700;color:var(--fc-primary);font-size:18px}.panel-titulo span,.vacio span{color:var(--fc-muted);font-size:13px}.campos-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 22px}.campo{display:grid;gap:8px;font-weight:600;color:var(--fc-primary);font-size:14px;align-content:start;min-width:0}.campo input{border:1px solid var(--fc-border);border-radius:10px;padding:11px 13px;min-width:0;width:100%;background:white;color:var(--fc-text)}.campo input:focus{outline:2px solid var(--fc-accent);outline-offset:1px}.campo input[aria-invalid=true]{border-color:var(--fc-danger)}small{color:var(--fc-danger)}.acciones{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end;margin-top:20px;padding-bottom:12px}.vacio{display:grid;justify-items:center;gap:8px;padding:10px}.vacio svg{width:34px;height:34px;color:var(--fc-accent)}.vacio strong{color:var(--fc-primary)}@media(max-width:650px){.campos-grid{grid-template-columns:1fr}.panel{padding:14px}}
</style>