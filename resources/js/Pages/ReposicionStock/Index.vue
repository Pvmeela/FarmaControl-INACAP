<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'
const props = defineProps({ entorno: String, alertas: Array, lotes: Array, ubicaciones: Array, ajustes: Array })
const page = usePage()
const ubicacionesConteo = computed(() => (props.ubicaciones ?? []).filter(u => u.tipo !== 'carro_paro'))
const rol = computed(() => { const u = page.props.auth?.user; const r = u?.rol ?? u?.role; return typeof r === 'string' ? r : (r?.nombre ?? r?.name ?? '') })
const puedeAutorizar = computed(() => ['Administrador','Quimico Farmaceutico','Químico Farmacéutico'].includes(rol.value))
const tab = ref('alertas')
const buscar = ref('')
const filtro = ref('todos')
const buscarAjuste = ref('')
const filtroAjuste = ref('todos')

function normalizar(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function textoContenido(medicamento) {
    if (
        !medicamento ||
        medicamento.cantidad_contenido == null ||
        medicamento.cantidad_contenido === '' ||
        !medicamento.unidad_contenido
    ) {
        return ''
    }

    const cantidad = new Intl.NumberFormat('es-CL', {
        maximumFractionDigits: 4,
    }).format(Number(medicamento.cantidad_contenido))

    const unidad = medicamento.unidad_contenido === 'capsulas'
        ? 'cápsulas'
        : medicamento.unidad_contenido

    return `${cantidad} ${unidad}`
}

function textoPresentacion(medicamento) {
    return [
        medicamento?.concentracion,
        medicamento?.presentacion,
        textoContenido(medicamento),
    ].filter(Boolean).join(' · ')
}

function formatearFecha(valor) {
    if (!valor) return '—'

    return new Date(valor).toLocaleString('es-CL', {
        timeZone: 'America/Santiago',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    })
}

const ajustesVisibles = computed(() =>
    (props.ajustes ?? []).filter(a => {
        const coincideEstado =
            filtroAjuste.value === 'todos' ||
            a.estado === filtroAjuste.value

        const texto = [
            a.codigo_interno,
            a.lote?.codigo_interno,
            a.lote?.numero_lote,
            a.lote?.medicamento?.nombre,
            a.lote?.medicamento?.codigo,
            textoPresentacion(a.lote?.medicamento),
            a.ubicacion?.nombre,
            a.ubicacion?.codigo,
            a.motivo,
            a.usuario?.name,
            a.usuario?.nombre,
        ].filter(Boolean).join(' ')

        return coincideEstado &&
            normalizar(texto).includes(normalizar(buscarAjuste.value))
    })
)
const nombreSalida = computed(() => props.entorno === 'privada' ? 'Vitrina' : 'Dispensación')
const visibles = computed(() => props.alertas.filter(a => (filtro.value === 'todos' || a.estado === filtro.value) && normalizar([
        a.nombre,
        a.codigo,
        textoPresentacion(a),
    ].join(' ')).includes(normalizar(buscar.value))))
const pendientes = computed(() => props.ajustes.filter(a => a.estado === 'pendiente').length)
const reposicion = useForm({ medicamento_id: '', cantidad: 1 })
const conteo = useForm({ lote_id: '', ubicacion_id: '', stock_fisico: '', motivo: '', observaciones: '' })
const resolucion = useForm({ aprobar: true, motivo_resolucion: '' })
const seleccionado = ref(null)
const ajusteActivo = ref(null)
const lote = computed(() => props.lotes.find(l => String(l.id) === String(conteo.lote_id)))
const stockSistema = computed(() => Number(lote.value?.stocks?.find(s => String(s.ubicacion_id) === String(conteo.ubicacion_id))?.cantidad ?? 0))
const diferencia = computed(() => Number(conteo.stock_fisico) - stockSistema.value)
const etiquetas = { agotado:'Agotado', critico:'Crítico', reposicion:'Por reponer', normal:'Normal', pendiente:'Pendiente', aprobado:'Aprobado', rechazado:'Rechazado' }
function abrirReposicion(a) { seleccionado.value = a; reposicion.clearErrors(); reposicion.medicamento_id = a.medicamento_id; reposicion.cantidad = a.cantidad_reponer }
function reponer() { reposicion.post('/reposicion-stock/reponer', { preserveScroll:true, onSuccess:()=>{ seleccionado.value=null; reposicion.reset() } }) }
function registrar() { conteo.post('/reposicion-stock/conteos', { preserveScroll:true, onSuccess:()=>{ conteo.reset(); tab.value='historial' } }) }
function abrirResolucion(a, aprobar) { ajusteActivo.value=a; resolucion.clearErrors(); resolucion.aprobar=aprobar; resolucion.motivo_resolucion='' }
function resolver() { resolucion.patch(`/reposicion-stock/ajustes/${ajusteActivo.value.id}/resolver`, { preserveScroll:true, onSuccess:()=>{ ajusteActivo.value=null; resolucion.reset() } }) }
</script>
<template>
<Head title="Reposición y ajustes" />
<FarmaLayout
    titulo="Reposición y ajustes"
    subtitulo="Control de existencias y diferencias de inventario"
>
<section class="rs">
<Link href="/lotes" class="rs-link fc-btn-navegacion"><svg class="fc-icono-volver" viewBox="0 0 24 24"
    fill="none" stroke-width="1.8"
    stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true">
    <path d="M19 12H5M12 19l-7-7 7-7"/>
</svg>Inventario y lotes</Link>
<div class="rs-intro">
    <div>
        <strong>Control de existencias</strong>
        <p>Gestiona la reposición interna y las diferencias detectadas mediante conteos físicos.</p>
    </div>
    <span class="rs-entorno">
        {{ entorno === 'privada' ? 'Farmacia privada' : 'CESFAM' }}
    </span>
</div>
<div v-if="page.props.flash?.success" class="rs-success">{{ page.props.flash.success }}</div>
<div class="rs-cards">
<div><small>Stock crítico o agotado</small><strong>{{ alertas.filter(a=>['critico','agotado'].includes(a.estado)).length }}</strong></div>
<div><small>Reposición interna disponible</small><strong>{{ alertas.filter(a=>a.cantidad_reponer>0).length }}</strong></div>
<div><small>Ajustes pendientes</small><strong>{{ pendientes }}</strong></div>
</div>
<nav class="rs-tabs"><button v-for="t in [{id:'alertas',nombre:'Alertas y reposición'},{id:'conteo',nombre:'Conteo físico'},{id:'historial',nombre:'Historial de ajustes'}]" :key="t.id" :class="{active:tab===t.id}" @click="tab=t.id">{{ t.nombre }}</button></nav>
<div v-if="tab==='alertas'" class="rs-panel">
<div class="rs-tools"><input v-model="buscar" placeholder="Buscar medicamento o código"/><select v-model="filtro"><option value="todos">Todos los estados</option><option v-for="e in ['agotado','critico','reposicion','normal']" :key="e" :value="e">{{ etiquetas[e] }}</option></select></div>
<div class="rs-scroll"><table><thead><tr><th>Medicamento</th><th>Mínimo</th><th>Bodega</th><th>{{ nombreSalida }}</th><th>Total útil</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><tr v-for="a in visibles" :key="a.medicamento_id"><td><strong class="rs-medicamento">{{ a.nombre }}</strong>
<small>{{ a.codigo }}</small>
<small class="rs-contenido">{{ textoPresentacion(a) }}</small></td><td>{{ a.stock_minimo }}</td><td>{{ a.stock_bodega }}</td><td>{{ a.stock_salida }}</td><td>{{ a.stock_total }}</td><td><span class="rs-badge" :data-estado="a.estado">{{ etiquetas[a.estado] }}</span></td><td><button v-if="a.cantidad_reponer>0" @click="abrirReposicion(a)">Reponer {{ a.cantidad_reponer }}</button> <Link v-if="a.cantidad_comprar>0" href="/ordenes-compra" class="rs-link">Comprar {{ a.cantidad_comprar }}</Link><span v-if="!a.cantidad_reponer&&!a.cantidad_comprar">—</span></td></tr><tr v-if="!visibles.length"><td colspan="7">No hay resultados.</td></tr></tbody></table></div>
</div>
<div v-if="tab==='conteo'" class="rs-panel"><h2>Registrar diferencia de inventario</h2><p>El conteo no modifica el stock hasta su aprobación.</p><form @submit.prevent="registrar" class="rs-form"><label>Lote<select v-model="conteo.lote_id" required><option value="">Seleccionar lote</option><option v-for="l in lotes" :key="l.id" :value="l.id">{{ l.medicamento?.nombre }}
{{ textoPresentacion(l.medicamento)
    ? ' · ' + textoPresentacion(l.medicamento)
    : '' }}
— {{ l.codigo_interno || l.numero_lote }}</option></select></label><label>Ubicación<select v-model="conteo.ubicacion_id" required><option value="">Seleccionar ubicación</option><option v-for="u in ubicacionesConteo" :key="u.id" :value="u.id">{{ u.nombre || u.codigo }}</option></select></label><div v-if="lote" class="rs-detalle">
    <strong>{{ lote.medicamento?.nombre }}</strong>
    <small>{{ textoPresentacion(lote.medicamento) }}</small>
    <small>Lote: {{ lote.numero_lote }}</small>
</div>
<label>Stock físico<input v-model.number="conteo.stock_fisico" type="number" min="0" max="4294967295" required /></label><div v-if="conteo.lote_id && conteo.ubicacion_id" class="rs-diferencia">Stock del sistema: <b>{{ stockSistema }}</b><br/>Diferencia: <b>{{ conteo.stock_fisico === '' ? '—' : diferencia }}</b></div><label>Motivo<input v-model="conteo.motivo" maxlength="255" required /></label><label>Observaciones<textarea v-model="conteo.observaciones" maxlength="2000" /></label><p v-for="(error,k) in conteo.errors" :key="k" class="rs-error">{{ error }}</p><button :disabled="conteo.processing">Registrar solicitud</button></form></div>
<div v-if="tab==='historial'" class="rs-panel"><h2>Historial de ajustes</h2>
<p>Consulta las solicitudes y sus resoluciones.</p>

<div class="rs-tools rs-filtros">
    <input
        v-model="buscarAjuste"
        placeholder="Buscar código, medicamento o lote..."
        aria-label="Buscar ajuste"
    />

    <select
        v-model="filtroAjuste"
        aria-label="Estado del ajuste"
    >
        <option value="todos">Todos los estados</option>
        <option value="pendiente">Pendientes</option>
        <option value="aprobado">Aprobados</option>
        <option value="rechazado">Rechazados</option>
    </select>

    <button
        type="button"
        class="secondary"
        @click="buscarAjuste=''; filtroAjuste='todos'"
    >
        Limpiar filtros
    </button>
</div><div class="rs-scroll"><table><thead><tr><th>Código / fecha</th><th>Lote / ubicación</th><th>Sistema</th><th>Físico</th><th>Diferencia</th><th>Motivo / responsables</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><tr v-for="a in ajustesVisibles" :key="a.id"><td>
    <span class="rs-codigo">{{ a.codigo_interno }}</span>
    <small>{{ formatearFecha(a.created_at) }}</small>
</td><td><strong class="rs-medicamento">
    {{ a.lote?.medicamento?.nombre }}
</strong>
<small class="rs-contenido">
    {{ textoPresentacion(a.lote?.medicamento) }}
</small>
<small v-if="a.lote?.codigo_interno">
    {{ a.lote.codigo_interno }}
</small>
<small>{{ a.lote?.numero_lote }} · {{ a.ubicacion?.nombre || a.ubicacion?.codigo }}</small></td><td>{{ a.stock_sistema }}</td><td>{{ a.stock_fisico }}</td><td>{{ a.diferencia > 0 ? '+' : '' }}{{ a.diferencia }}</td><td>{{ a.motivo }}<small>{{ a.observaciones }}</small><small>Solicitante: {{ a.usuario?.name || a.usuario?.nombre || '—' }}</small><small v-if="a.autorizador">Resolución: {{ a.autorizador.name || a.autorizador.nombre }} · {{ a.motivo_resolucion }}</small></td><td><span class="rs-badge" :data-estado="a.estado">{{ etiquetas[a.estado] }}</span></td><td><template v-if="a.estado==='pendiente' && puedeAutorizar"><button v-if="a.ubicacion?.tipo !== 'carro_paro'" @click="abrirResolucion(a,true)">Aprobar</button> <button class="secondary" @click="abrirResolucion(a,false)">Rechazar</button></template><span v-else>—</span></td></tr><tr v-if="!ajustesVisibles.length"><td colspan="8">No hay ajustes que coincidan con la búsqueda.</td></tr></tbody></table></div></div>
<div v-if="seleccionado" class="rs-overlay"><form class="rs-dialog rs-form" @submit.prevent="reponer"><h2>Reposición interna</h2><p>{{ seleccionado.nombre }} · Disponible en bodega: {{ seleccionado.stock_bodega }}</p><div class="rs-detalle">
    <strong>{{ seleccionado.nombre }}</strong>
    <small>{{ textoPresentacion(seleccionado) }}</small>
    <small>La reposición utiliza lotes vigentes mediante FEFO.</small>
</div>
<label>Cantidad<input type="number" v-model.number="reposicion.cantidad" min="1" :max="Math.min(seleccionado.stock_bodega,1000000)" required /></label><p v-for="(error,k) in reposicion.errors" :key="k" class="rs-error">{{ error }}</p><div class="rs-tools"><button :disabled="reposicion.processing">Confirmar reposición</button><button type="button" class="secondary" @click="seleccionado=null" :disabled="reposicion.processing">Cancelar</button></div></form></div>
<div v-if="ajusteActivo" class="rs-overlay"><form class="rs-dialog rs-form" @submit.prevent="resolver"><h2>{{ resolucion.aprobar ? 'Aprobar' : 'Rechazar' }} ajuste {{ ajusteActivo.codigo_interno }}</h2><p>Diferencia: {{ ajusteActivo.diferencia }} unidades.</p><label>Motivo de resolución<textarea v-model="resolucion.motivo_resolucion" required maxlength="2000" /></label><p v-for="(error,k) in resolucion.errors" :key="k" class="rs-error">{{ error }}</p><div class="rs-tools"><button :disabled="resolucion.processing">Confirmar</button><button type="button" class="secondary" @click="ajusteActivo=null" :disabled="resolucion.processing">Cancelar</button></div></form></div>
</section>
</FarmaLayout>
</template>
<style scoped>
.rs{padding:24px;color:inherit}.rs h1{font-size:1.65rem;font-weight:700;margin:12px 0 4px}.rs h2{font-size:1.2rem;font-weight:650}.rs p{margin:8px 0}.rs-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin:24px 0}.rs-cards>div,.rs-panel,.rs-dialog{background:var(--fc-light,#fff);border:1px solid var(--fc-border,#dce3e8);border-radius:12px;padding:18px}.rs-cards strong{display:block;font-size:2rem}.rs small{display:block;font-size:.8rem;opacity:.8}.rs-tabs,.rs-tools{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}.rs button{background:var(--fc-primary,#176b68);color:white;border:0;border-radius:7px;padding:9px 13px;cursor:pointer;font-size:.85rem}.rs button:disabled{opacity:.5;cursor:not-allowed}.rs button.secondary,.rs-tabs button:not(.active){background:#e8edf0;color:#263b42}.rs-link{color:var(--fc-primary,#176b68);font-weight:600;text-decoration:underline}.rs input,.rs select,.rs textarea{border:1px solid var(--fc-border,#cbd5e1);border-radius:7px;padding:9px;background:white;color:#24323d;max-width:100%}.rs-form{display:grid;gap:14px;max-width:640px}.rs-form label{display:grid;gap:5px;font-weight:500}.rs-scroll{overflow-x:auto}.rs table{width:100%;border-collapse:collapse;font-size:.87rem}.rs th,.rs td{text-align:left;padding:12px 9px;border-bottom:1px solid var(--fc-border,#e2e8f0);vertical-align:top}.rs th{background:#eef3f5;color:#24323d}.rs-badge{display:inline-block;border-radius:20px;padding:4px 9px;background:#e5e7eb;color:#374151;white-space:nowrap}.rs-badge[data-estado=critico],.rs-badge[data-estado=agotado],.rs-badge[data-estado=rechazado]{background:#fee2e2;color:#991b1b}.rs-badge[data-estado=pendiente],.rs-badge[data-estado=reposicion]{background:#fef3c7;color:#92400e}.rs-badge[data-estado=normal],.rs-badge[data-estado=aprobado],.rs-success{background:#dcfce7;color:#166534}.rs-success{padding:12px;border-radius:8px}.rs-error{color:#b91c1c}.rs-overlay{position:fixed;inset:0;background:#0006;z-index:100;display:grid;place-items:center;padding:20px}.rs-dialog{width:min(100%,520px);max-height:90vh;overflow:auto;color:#24323d;background:white}

/* FC-REPOSICION-COMPACTO */

.rs {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 0;
    color: #1e293b;
    font-family: 'Lato', sans-serif;
    container-type: inline-size;
}

.rs p {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
    margin: 5px 0;
}

.rs h2 {
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
    margin: 0 0 8px;
}

.rs-link {
    color: var(--fc-accent);
    font-size: calc(12px * var(--fc-font-scale, 1));
    text-decoration: none;
}

.rs-link:hover {
    text-decoration: underline;
}

.rs-intro {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 15px 18px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-radius: 10px;
}

.rs-intro strong {
    color: var(--fc-primary);
    font-size: calc(15px * var(--fc-font-scale, 1));
}

.rs-entorno {
    background: white;
    border: 1px solid var(--fc-border);
    color: var(--fc-primary);
    padding: 7px 11px;
    border-radius: 6px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

/* INDICADORES */

.rs-cards {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin: 0;
}

.rs-cards > div {
    min-height: 105px;
    padding: 15px 17px;
    background: #fff;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.rs-cards small {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    opacity: 1;
}

.rs-cards strong {
    color: var(--fc-primary);
    font-size: calc(30px * var(--fc-font-scale, 1));
    line-height: 1.3;
    margin-top: 9px;
}

.rs-cards > div:first-child strong {
    color: #b91c1c;
}

.rs-cards > div:last-child strong {
    color: #92400e;
}

/* PESTANAS */

.rs-tabs {
    display: flex;
    gap: 6px;
    margin: 0;
    padding: 5px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
}

.rs-tabs button {
    flex: 1;
    min-width: 140px;
    padding: 11px 13px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.rs-tabs button:not(.active) {
    background: white;
    color: #64748b;
}

.rs-tabs button.active {
    background: var(--fc-light);
    color: var(--fc-primary);
}

/* PANELES */

.rs-panel {
    padding: 18px;
    background: white;
    border-radius: 11px;
    border: 1px solid var(--fc-border);
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
    min-width: 0;
}

.rs-tools {
    align-items: center;
    gap: 10px;
    margin: 0 0 15px;
}

.rs-filtros {
    margin-top: 16px;
}

.rs-tools > input {
    flex: 1;
    min-width: 180px;
}

.rs input,
.rs select,
.rs textarea {
    min-height: 40px;
    padding: 9px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: white;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
    box-sizing: border-box;
    min-width: 0;
}

.rs input:focus,
.rs select:focus,
.rs textarea:focus {
    outline: 2px solid var(--fc-light);
    border-color: var(--fc-accent);
}

/* FORMULARIO DE CONTEO */

.rs-panel .rs-form {
    max-width: none;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    margin-top: 18px;
}

.rs-form label {
    min-width: 0;
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    gap: 7px;
}

.rs-form label:has(textarea),
.rs-form > .rs-detalle,
.rs-form > .rs-error {
    grid-column: 1 / -1;
}

.rs-form textarea {
    min-height: 80px;
    resize: vertical;
}

.rs-detalle,
.rs-diferencia {
    padding: 13px 15px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

.rs-detalle small {
    opacity: 1;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.rs-form > button {
    grid-column: 1 / -1;
    justify-self: end;
}

.rs button {
    background: var(--fc-accent);
    border-radius: 7px;
    padding: 10px 14px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.rs button:hover:not(:disabled) {
    filter: brightness(.96);
}

.rs button.secondary {
    background: var(--fc-light);
    color: var(--fc-primary);
}

/* TABLAS */

.rs-scroll {
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

.rs table {
    min-width: 760px;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.rs th {
    background: var(--fc-background);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.rs th,
.rs td {
    padding: 11px 12px;
    border-color: var(--fc-border);
    vertical-align: middle;
}

.rs tbody tr:last-child td {
    border-bottom: 0;
}

.rs tbody tr:hover {
    background: var(--fc-background);
}

.rs td small {
    margin-top: 4px;
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
    opacity: 1;
}

.rs-medicamento {
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.rs td .rs-contenido {
    color: var(--fc-accent);
    font-weight: 600;
}

.rs-codigo {
    display: inline-block;
    background: var(--fc-light);
    color: var(--fc-primary);
    padding: 5px 8px;
    border-radius: 5px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.rs-badge {
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    padding: 5px 9px;
}

/* VENTANAS DE CONFIRMACION */

.rs-overlay {
    background: rgba(15,23,42,.42);
    z-index: 100;
    backdrop-filter: blur(2px);
}

.rs-dialog {
    box-sizing: border-box;
    width: min(100%, 480px);
    padding: 22px;
    border-radius: 13px;
    border: 1px solid var(--fc-border);
    box-shadow: 0 15px 45px rgba(15,23,42,.15);
}

.rs-dialog .rs-tools {
    justify-content: flex-end;
    margin: 8px 0 0;
}

.rs .rs-error {
    color: #b91c1c;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* RESPONSIVE */

@container (max-width: 650px) {
    .rs-cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .rs-panel .rs-form {
        grid-template-columns: 1fr;
    }

    .rs-panel {
        padding: 13px;
    }

    .rs-tabs button {
        min-width: 100%;
    }

    .rs-tools > input,
    .rs-tools > select {
        width: 100%;
    }
}

@container (max-width: 350px) {
    .rs-cards {
        grid-template-columns: 1fr;
    }
}

</style>
