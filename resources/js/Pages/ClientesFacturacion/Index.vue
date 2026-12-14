<script setup>
import {computed,ref} from 'vue'
import {Head,useForm,router} from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'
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
<template><Head title="Clientes de facturación"/><FarmaLayout><section class="clientes"><h1>Clientes de facturación</h1><p>Administra los receptores de futuras facturas. Los comprobantes históricos no se modifican.</p><div class="barra"><input v-model="buscar" placeholder="Buscar RUT o razón social"/><button @click="abrir()">Nuevo cliente</button></div><form v-if="abierto" @submit.prevent="guardar" class="panel"><h2>{{id?'Editar cliente':'Nuevo cliente'}}</h2><div class="campos"><label v-for="[k,t] in campos" :key="k">{{t}}<input v-model.trim="form[k]" :type="k==='correo'?'email':'text'" :required="k!=='correo'"/><small v-if="form.errors[k]">{{form.errors[k]}}</small></label></div><button :disabled="form.processing">Guardar</button> <button type="button" @click="abierto=false">Cancelar</button></form><div class="panel" v-for="c in lista" :key="c.id"><strong>{{c.razon_social}}</strong><p>{{c.rut}} · {{c.comuna}} · {{c.activo?'Activo':'Inactivo'}}</p><button @click="abrir(c)">Editar</button> <button @click="estado(c)">{{c.activo?'Desactivar':'Activar'}}</button></div><p v-if="!lista.length">No hay clientes coincidentes.</p></section></FarmaLayout></template>
<style scoped>.clientes{max-width:1000px;margin:auto;padding:20px}.clientes h1{font-size:26px;font-weight:700}.barra,.panel{margin:14px 0;padding:16px;background:white;border:1px solid #cbd5e1;border-radius:12px}.barra{display:flex;gap:10px;flex-wrap:wrap}.campos{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:12px 0}label{display:grid;gap:5px}input{border:1px solid #94a3b8;border-radius:8px;padding:9px;min-width:0}button{background:#244a78;color:white;border-radius:8px;padding:9px 14px}small{color:#b91c1c}</style>
