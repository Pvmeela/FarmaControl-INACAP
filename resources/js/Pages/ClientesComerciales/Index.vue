<script setup>
import {computed,ref} from 'vue'
import axios from 'axios'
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
const campos=[['rut','RUT'],['nombres','Nombres'],['apellidos','Apellidos'],['telefono','Teléfono (opcional)'],['correo','Correo (opcional)']]
const form=useForm({rut:'',nombres:'',apellidos:'',telefono:'',correo:''})
const detalle=ref(null)
const cargandoDetalle=ref(false)
const errorDetalle=ref('')
let solicitudDetalle=0

const moneda=v=>new Intl.NumberFormat('es-CL',{
    style:'currency',currency:'CLP'
}).format(Number(v)||0)

async function verDetalle(c){
    const solicitud=++solicitudDetalle
    detalle.value=null
    errorDetalle.value=''
    cargandoDetalle.value=true

    try {
        const {data}=await axios.get(
            `/clientes-comerciales/${c.id}/detalle`
        )
        if(solicitud===solicitudDetalle)
            detalle.value=data
    } catch(e){
        if(solicitud===solicitudDetalle)
            errorDetalle.value='No fue posible consultar la ficha.'
    } finally {
        if(solicitud===solicitudDetalle)
            cargandoDetalle.value=false
    }
}

const id=ref(null), buscar=ref(''), abierto=ref(false)
const norm=v=>String(v??'').toLowerCase().replace(/[.\s-]/g,'')
const lista=computed(()=>props.clientes.filter(c=>[c.rut,c.nombres,c.apellidos,`${c.nombres} ${c.apellidos}`].some(v=>norm(v).includes(norm(buscar.value)))))
function abrir(c=null){id.value=c?.id??null;form.reset();form.clearErrors();if(c)for(const [k] of campos)form[k]=c[k]??'';abierto.value=true}
function guardar(){const opt={preserveScroll:true,onSuccess:()=>{abierto.value=false;form.reset()}};id.value?form.put('/clientes-comerciales/'+id.value,opt):form.post('/clientes-comerciales',opt)}
function estado(c){if(!window.confirm(c.activo?'¿Desactivar cliente?':'¿Activar cliente?'))return;router.patch('/clientes-comerciales/'+c.id+'/estado',{activo:!c.activo},{preserveScroll:true})}
</script>
<template>
<Head title="Clientes y afiliaciones"/><FarmaLayout><section class="clientes">
<EncabezadoModulo titulo="Clientes y afiliaciones" descripcion="Registro comercial voluntario de clientes de Farmacia Privada." seccion="Gestión comercial" icono="M3 21h18M5 21V7l7-4 7 4v14M9 10h1M14 10h1M9 14h1M14 14h1M10 21v-4h4v4"><button class="fc-btn fc-btn-primary fc-btn-accion-principal" type="button" :aria-expanded="abierto" @click="abierto ? abierto=false : abrir()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>{{ abierto ? 'Cerrar formulario' : 'Registrar cliente' }}</button></EncabezadoModulo>
<div class="fc-stats-grid"><IndicadorModulo titulo="Total clientes" :valor="clientes.length" tipo="primary"/><IndicadorModulo titulo="Activos" :valor="clientes.filter(c=>c.activo).length" tipo="success"/><IndicadorModulo titulo="Inactivos" :valor="clientes.filter(c=>!c.activo).length" tipo="danger"/></div>
<FormularioIntegrado v-if="abierto" :titulo="id?'Editar cliente':'Nuevo cliente'" descripcion="Utilice exclusivamente datos ficticios. Los campos con * son obligatorios." :procesando="form.processing" @cerrar="abierto=false"><form @submit.prevent="guardar"><FormularioSeccion titulo="Antecedentes comerciales"><div class="campos-grid"><label v-for="[k,t] in campos" :key="k" class="campo">{{t}}{{['correo','telefono'].includes(k)?'':' *'}}<input v-model.trim="form[k]" :type="k==='correo'?'email':'text'" :required="!['correo','telefono'].includes(k)" :maxlength="k==='rut'?16:k==='correo'?254:k==='telefono'?30:150" :aria-invalid="!!form.errors[k]"/><small v-if="form.errors[k]" role="alert">{{form.errors[k]}}</small></label></div></FormularioSeccion><div class="acciones"><button class="fc-btn fc-btn-secondary" type="button" @click="abierto=false">Cancelar</button><button class="fc-btn fc-btn-primary" :disabled="form.processing">Guardar</button></div></form></FormularioIntegrado>

<p v-if="cargandoDetalle" role="status">
    Consultando ficha del cliente...
</p>
<p v-if="errorDetalle" class="error-ficha" role="alert">
    {{errorDetalle}}
</p>

<section v-if="detalle" class="panel">
    <div class="panel-titulo">
        <div>
            <h2>{{detalle.cliente.nombres}}
                {{detalle.cliente.apellidos}}</h2>
            <span>{{detalle.cliente.rut}}</span>
        </div>
        <button class="fc-btn fc-btn-secondary"
            @click="detalle=null">Cerrar ficha</button>
    </div>

    <div class="campos-grid">
        <div v-for="[k,t] in campos" :key="k">
            <strong>{{t}}</strong>
            <p>{{detalle.cliente[k] || 'No informado'}}</p>
        </div>
    </div>

    <div class="fc-stats-grid">
        <IndicadorModulo titulo="Compras realizadas"
            :valor="detalle.total_compras" tipo="primary"/>
        <IndicadorModulo titulo="Total acumulado"
            :valor="moneda(detalle.total_acumulado)"
            tipo="primary"/>
        <IndicadorModulo titulo="Afiliaciones vigentes"
            :valor="detalle.afiliaciones.filter(a=>a.afiliacion_vigente).length"
            tipo="success"/>
    </div>

    <h2>Afiliaciones y beneficios</h2>

    <TablaModulo etiqueta="Afiliaciones" ancho-minimo="650px">
        <thead>
            <tr>
                <th>Beneficio</th>
                <th>Institución</th>
                <th>Descuento</th>
                <th>Vencimiento</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="a in detalle.afiliaciones" :key="a.id">
                <td>{{a.nombre}}</td>
                <td>{{a.institucion}}</td>
                <td>{{a.porcentaje}} %</td>
                <td>{{a.pivot.fecha_termino || 'Sin término'}}</td>
                <td>
                    <EstadoModulo
                        :tipo="a.afiliacion_vigente?'success':'warning'"
                        :texto="a.afiliacion_vigente?'Vigente':'No vigente'"/>
                </td>
            </tr>
            <tr v-if="!detalle.afiliaciones.length">
                <td colspan="5">Sin afiliaciones registradas.</td>
            </tr>
        </tbody>
    </TablaModulo>

    <a href="/convenios" class="fc-btn fc-btn-secondary">
        Gestionar convenios y afiliaciones
    </a>

    <h2>Historial de compras</h2>

    <TablaModulo etiqueta="Compras" ancho-minimo="700px">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Comprobante</th>
                <th>Medicamentos</th>
                <th>Descuento</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="venta in detalle.ventas" :key="venta.id">
                <td>{{venta.fecha_venta?.slice(0,10)}}</td>
                <td>{{venta.tipo_comprobante}} #{{venta.id}}</td>
                <td>
                    <div v-for="d in venta.detalles" :key="d.id">
                        {{d.medicamento?.nombre}} × {{d.cantidad}}
                    </div>
                </td>
                <td>{{moneda(venta.descuento)}}</td>
                <td>{{moneda(venta.total)}}</td>
            </tr>
            <tr v-if="!detalle.ventas.length">
                <td colspan="5">Sin compras asociadas.</td>
            </tr>
        </tbody>
    </TablaModulo>

    <h2>Recetas comerciales</h2>

    <TablaModulo etiqueta="Recetas" ancho-minimo="600px">
        <thead>
            <tr>
                <th>Código</th>
                <th>Emisión</th>
                <th>Vencimiento</th>
                <th>Estado registrado</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="receta in detalle.recetas" :key="receta.id">
                <td>{{receta.codigo_receta}}</td>
                <td>{{receta.fecha_emision?.slice(0,10)}}</td>
                <td>{{receta.fecha_vencimiento?.slice(0,10)}}</td>
                <td>{{receta.estado}}</td>
            </tr>
            <tr v-if="!detalle.recetas.length">
                <td colspan="4">Sin recetas comerciales asociadas.</td>
            </tr>
        </tbody>
    </TablaModulo>
</section>
<FiltrosModulo v-model="buscar" placeholder="Buscar por RUT, nombre o apellido" :filtros-activos="!!buscar" @limpiar="buscar=''"/><section class="panel"><div class="panel-titulo"><h2>Clientes registrados</h2><span>{{ lista.length }} registros</span></div><TablaModulo etiqueta="Listado de clientes" ancho-minimo="650px"><thead><tr><th>RUT</th><th>Cliente</th><th>Fecha de registro</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><tr v-for="c in lista" :key="c.id"><td>{{c.rut}}</td><td>{{c.nombres}} {{c.apellidos}}</td><td>{{c.created_at?.slice(0,10)}}</td><td><EstadoModulo :tipo="c.activo?'success':'danger'" :texto="c.activo?'Activo':'Inactivo'"/></td><td class="fc-celda-acciones"><AccionesTabla ver @ver="verDetalle(c)" editar cambiar-estado :activo="!!c.activo" @editar="abrir(c)" @cambiar-estado="estado(c)"/></td></tr><tr v-if="!lista.length"><td colspan="5" class="fc-celda-vacia"><div class="vacio"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 4h16v16H4zM8 9h8M8 13h8M8 17h4"/></svg><strong>{{ buscar ? 'No se encontraron coincidencias' : 'No hay clientes registrados' }}</strong><span>{{ buscar ? 'Prueba con otro RUT, nombre o apellido.' : 'Registra un cliente comercial voluntariamente.' }}</span></div></td></tr></tbody></TablaModulo></section>
</section></FarmaLayout></template>
<style scoped>
.clientes{display:grid;gap:20px;min-width:0;padding-bottom:90px}.panel{background:var(--fc-white);border:1px solid var(--fc-border);border-radius:14px;padding:20px;display:grid;gap:16px;min-width:0}.panel-titulo{display:flex;align-items:center;justify-content:space-between;gap:12px}.panel h2{font-weight:700;color:var(--fc-primary);font-size:18px}.panel-titulo span,.vacio span{color:var(--fc-muted);font-size:13px}.campos-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 22px}.campo{display:grid;gap:8px;font-weight:600;color:var(--fc-primary);font-size:14px;align-content:start;min-width:0}.campo input{border:1px solid var(--fc-border);border-radius:10px;padding:11px 13px;min-width:0;width:100%;background:white;color:var(--fc-text)}.campo input:focus{outline:2px solid var(--fc-accent);outline-offset:1px}.campo input[aria-invalid=true]{border-color:var(--fc-danger)}small{color:var(--fc-danger)}.acciones{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end;margin-top:20px;padding-bottom:12px}.vacio{display:grid;justify-items:center;gap:8px;padding:10px}.vacio svg{width:34px;height:34px;color:var(--fc-accent)}.vacio strong{color:var(--fc-primary)}@media(max-width:650px){.campos-grid{grid-template-columns:1fr}.panel{padding:14px}}

.error-ficha{
    color:var(--fc-danger);
    padding:14px;
    border-radius:10px;
    background:#FCE8E8;
}
.panel h2{margin:8px 0}
.panel p{margin-top:5px}
.panel>a{justify-self:start}
</style>