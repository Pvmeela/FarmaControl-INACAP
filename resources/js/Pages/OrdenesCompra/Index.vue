<script setup>
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'
const props = defineProps({ ordenes: {type:Array,default:()=>[]}, proveedores:{type:Array,default:()=>[]}, medicamentos:{type:Array,default:()=>[]}, entorno:String })
const page = usePage()
const gestionar = computed(()=>['Administrador','Quimico Farmaceutico'].includes(page.props.auth?.user?.rol))
const consultar = computed(()=>gestionar.value || page.props.auth?.user?.rol === 'Tecnico en Farmacia')
const estados = {borrador:'Borrador',emitida:'Emitida',recepcion_parcial:'Recepción parcial',recepcion_completa:'Recepción completa',cancelada:'Cancelada'}
function fechaHoy() {
    return new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'America/Santiago',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    }).format(new Date())
}

const hoy = fechaHoy()

function normalizar(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function textoContenido(m) {
    if (!m?.cantidad_contenido || !m?.unidad_contenido) {
        return ''
    }

    const cantidad = new Intl.NumberFormat('es-CL', {
        maximumFractionDigits: 4
    }).format(Number(m.cantidad_contenido))

    const unidad = m.unidad_contenido === 'capsulas'
        ? 'cápsulas'
        : m.unidad_contenido

    return cantidad + ' ' + unidad
}

function textoPresentacion(m) {
    return [
        m?.concentracion,
        m?.forma_farmaceutica,
        m?.presentacion,
        textoContenido(m)
    ].filter(Boolean).join(' · ')
}

function medicamentoSeleccionado(id) {
    return props.medicamentos.find(
        m => String(m.id) === String(id)
    )
}

function proveedorSeleccionado(id) {
    return props.proveedores.find(
        p => String(p.id) === String(id)
    )
}

function ubicacionProveedor(p) {
    if (!p) return ''

    return [
        [p.direccion, p.numero_direccion]
            .filter(Boolean).join(' '),
        p.complemento_direccion,
        p.comuna
    ].filter(Boolean).join(', ')
}
const fecha = v => v ? String(v).slice(0,10) : '—'
const dinero = v => new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP',minimumFractionDigits:0,maximumFractionDigits:0}).format(Number(v)||0)
const pendiente = d => d.cantidad_solicitada-d.cantidad_recibida
const linea = ()=>({medicamento_id:'',cantidad:1,precio_unitario:'',observaciones:''})
const form = useForm({proveedor_id:'',fecha_entrega_estimada:'',observaciones:'',detalles:[linea()]})
const subtotal = computed(()=>form.detalles.reduce((s,d)=>s+Math.round(Number(d.precio_unitario||0)*100)*Number(d.cantidad||0),0))
const iva = computed(()=>Math.round(subtotal.value*.19))
const mostrar = ref(false), filtro = ref(''), busqueda = ref(''), abierta = ref(null), recepcion = ref(null), ocupado = ref(false)
const lista = computed(() => {
    const texto = normalizar(busqueda.value)

    return props.ordenes.filter(o => {
        const coincideEstado =
            !filtro.value || o.estado === filtro.value

        const contenido = [
            o.codigo_interno,
            o.numero_orden,
            o.proveedor?.codigo_interno,
            o.proveedor?.razon_social,
            o.proveedor?.rut,
            estados[o.estado],
            ...(o.detalles ?? []).map(d =>
                d.medicamento?.nombre
            )
        ].map(normalizar).join(' ')

        return coincideEstado && contenido.includes(texto)
    })
})
const recibir = useForm({detalle_orden_compra_id:null,cantidad:1,numero_lote:'',fecha_vencimiento:'',fecha_recepcion:hoy,numero_documento:'',observaciones:''})
function crear(){form.post('/ordenes-compra',{preserveScroll:true,onSuccess:()=>{form.reset();mostrar.value=false}})}
function cambiar(o,accion){if(ocupado.value||!confirm(`¿Confirmar ${accion} de la orden?`))return;ocupado.value=true;router.patch(`/ordenes-compra/${o.id}/${accion}`,{}, {preserveScroll:true,onFinish:()=>ocupado.value=false})}
function iniciar(o,d){recibir.reset();recibir.clearErrors();recibir.fecha_recepcion=fechaHoy();recibir.detalle_orden_compra_id=d.id;recepcion.value={orden:o.id,detalle:d.id,nombre:d.medicamento?.nombre,max:pendiente(d)}}
function guardarRecepcion(){recibir.post(`/ordenes-compra/${recepcion.value.orden}/recepcionar`,{preserveScroll:true,onSuccess:()=>{recepcion.value=null;recibir.reset()}})}

const indicadoresCompra = computed(() => [
    {
        clave: 'total',
        nombre: 'Total de órdenes',
        cantidad: props.ordenes.length,
        icono: 'M9 5H5v16h14V5h-4 M9 3h6v4H9z M8 12h8 M8 16h8'
    },
    {
        clave: 'borrador',
        nombre: 'Borradores',
        cantidad: props.ordenes.filter(o => o.estado === 'borrador').length,
        icono: 'M5 3h10l4 4v14H5z M14 3v5h5 M8 12h8 M8 16h5'
    },
    {
        clave: 'emitida',
        nombre: 'Emitidas',
        cantidad: props.ordenes.filter(o => o.estado === 'emitida').length,
        icono: 'M3 11L21 3l-8 18-3-7z M10 14L21 3'
    },
    {
        clave: 'recepcion_parcial',
        nombre: 'Recepción parcial',
        cantidad: props.ordenes.filter(o => o.estado === 'recepcion_parcial').length,
        icono: 'M3 7l9-4 9 4v10l-9 4-9-4z M3 7l9 5 9-5 M12 12v9 M7 5l9 5'
    },
    {
        clave: 'recepcion_completa',
        nombre: 'Completadas',
        cantidad: props.ordenes.filter(o => o.estado === 'recepcion_completa').length,
        icono: 'M3 5h18v14H3z M8 12l3 3 5-6'
    },
    {
        clave: 'cancelada',
        nombre: 'Canceladas',
        cantidad: props.ordenes.filter(o => o.estado === 'cancelada').length,
        icono: 'M5 3h10l4 4v14H5z M14 3v5h5 M9 12l6 6 M15 12l-6 6'
    }
])

const unidadesSolicitadas = computed(() =>
    form.detalles.reduce(
        (s, d) => s + (Number(d.cantidad) || 0), 0
    )
)

function subtotalLinea(d) {
    return Math.round(Number(d.precio_unitario || 0) * 100)
        * Number(d.cantidad || 0) / 100
}

function fechaVisible(valor) {
    if (!valor) return '—'

    const partes = String(valor).slice(0, 10).split('-')

    return partes.length === 3
        ? partes.reverse().join('/')
        : String(valor)
}

function abrirDetalle(o) {
    if (recibir.processing) return

    recepcion.value = null
    abierta.value = abierta.value === o.id ? null : o.id
}

function cerrarFormulario() {
    if (form.processing) return

    mostrar.value = false
    form.clearErrors()
}

function filtrarIndicador(clave) {
    if (recibir.processing) return

    filtro.value = clave === 'total' ? '' : clave
    abierta.value = null
    recepcion.value = null
}

</script>


<template>
    <Head title="Órdenes de compra | FarmaControl" />

    <FarmaLayout :ocultar-encabezado="true" v-slot="{ modulos }"
        titulo="Órdenes de compra"
        subtitulo="Administración y control del abastecimiento farmacéutico."
    >


        <div class="compras">


<EncabezadoModulo
    titulo="Órdenes de compra"
    descripcion="Gestiona las solicitudes de abastecimiento de medicamentos y su recepción. Permite consultar los proveedores, productos, cantidades y estados de las órdenes, manteniendo el seguimiento de las recepciones parciales y completas."
    icono="M9 3h6v4H9zM9 5H5v16h14V5h-4M8 12h8M8 16h8"
    seccion="Compras y abastecimiento"
    :modulos="modulos"
    :rutas="['/proveedores', '/ordenes-compra']"
>
    <div class="fc-acciones-unificadas">
<button
                    v-if="gestionar"
                    type="button"
                    class="btn"
                    :disabled="form.processing"
                    @click="mostrar ? cerrarFormulario() : mostrar = true"
                >
                    <svg viewBox="0 0 24 24" class="icono">
                        <path v-if="mostrar" d="M6 6l12 12M18 6L6 18"/>
                        <path v-else d="M12 5v14M5 12h14"/>
                    </svg>
                    {{ mostrar ? 'Cerrar formulario' : 'Registrar orden de compra' }}
                </button>
</div>
</EncabezadoModulo>
<!-- FC-PENDIENTES-FINAL -->
<div class="fc-registro-integrado">
<form
                v-if="mostrar && gestionar"
                class="panel formulario"
                @submit.prevent="crear"
            >
                <div class="encabezado-panel">
                    <div class="encabezado-identidad">
                        <div class="icono-panel">
                            <svg viewBox="0 0 24 24" class="icono">
                                <path d="M9 5H5v16h14V5h-4M9 3h6v4H9zM12 10v7M8.5 13.5h7"/>
                            </svg>
                        </div>

                        <div>
                            <h2>Nueva orden de compra</h2>
                            <p>Completa los antecedentes de la solicitud.</p>
                        </div>
                    </div>

                    <span class="fecha-registro">
                        Registro: {{ fechaVisible(hoy) }}
                    </span>
                </div>

                <!-- SECCION 1 -->

                <div class="titulo-seccion">
                    <svg viewBox="0 0 24 24" class="icono">
                        <path d="M3 21h18M5 21V3h14v18M9 7h1M14 7h1M9 11h1M14 11h1M10 21v-6h4v6"/>
                    </svg> Información del proveedor
                </div>

                <div class="campos proveedor-campos">
                    <label>
                        Proveedor *
                        <select v-model="form.proveedor_id" required>
                            <option value="">Seleccionar proveedor</option>
                            <option
                                v-for="p in proveedores"
                                :key="p.id"
                                :value="p.id"
                            >
                                {{ [p.codigo_interno, p.razon_social].filter(Boolean).join(' · ') }}
                            </option>
                        </select>
                    </label>

                    <label>
                        Fecha de entrega estimada
                        <input
                            type="date"
                            v-model="form.fecha_entrega_estimada"
                            :min="hoy"
                        />
                    </label>
                </div>

                <div
                    v-if="proveedorSeleccionado(form.proveedor_id)"
                    class="proveedor-seleccionado"
                >
                    <div class="icono-panel">
                        <svg viewBox="0 0 24 24" class="icono">
                            <path d="M3 5h12v12H3zM15 9h4l3 4v4h-7M7 17v3M18 17v3"/>
                        </svg>
                    </div>

                    <div>
                        <strong>
                            {{ proveedorSeleccionado(form.proveedor_id).razon_social }}
                        </strong>

                        <small>
                            {{ proveedorSeleccionado(form.proveedor_id).rut }}
                        </small>

                        <small>
                            {{ ubicacionProveedor(proveedorSeleccionado(form.proveedor_id)) }}
                        </small>
                    </div>
                </div>

                <!-- SECCION 2 -->

                <div class="titulo-seccion">
                    <svg viewBox="0 0 24 24" class="icono">
                        <path d="M5 19a5 5 0 010-7l7-7a5 5 0 017 7l-7 7a5 5 0 01-7 0zM8 9l7 7"/>
                    </svg> Detalle de medicamentos
                </div>

                <div
                    v-for="(d,i) in form.detalles"
                    :key="i"
                    class="detalle"
                >
                    <div class="detalle-encabezado">
                        <strong>Medicamento {{ i + 1 }}</strong>

                        <button
                            v-if="form.detalles.length > 1"
                            type="button"
                            class="btn peligro"
                            @click="form.detalles.splice(i,1)"
                        >
                            <svg viewBox="0 0 24 24" class="icono">
                                <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>
                            </svg>
                            Quitar
                        </button>
                    </div>

                    <label>
                        Seleccionar medicamento *
                        <select v-model="d.medicamento_id" required>
                            <option value="">Seleccionar medicamento</option>

                            <option
                                v-for="m in medicamentos"
                                :key="m.id"
                                :value="m.id"
                                :disabled="form.detalles.some((x,j) => j !== i && x.medicamento_id === m.id)"
                            >
                                {{ [m.codigo, m.nombre, textoPresentacion(m)].filter(Boolean).join(' · ') }}
                            </option>
                        </select>
                    </label>

                    <div
                        v-if="medicamentoSeleccionado(d.medicamento_id)"
                        class="medicamento-seleccionado"
                    >
                        <strong>
                            {{ medicamentoSeleccionado(d.medicamento_id).nombre }}
                        </strong>

                        <small>
                            {{ textoPresentacion(medicamentoSeleccionado(d.medicamento_id)) }}
                        </small>

                        <small>
                            La cantidad corresponde a unidades de la presentación comercial.
                        </small>
                    </div>

                    <div class="campos medicamento-campos">
                        <label>
                            Cantidad *
                            <input
                                type="number"
                                v-model.number="d.cantidad"
                                min="1"
                                max="1000000"
                                required
                            />
                        </label>

                        <label>
                            Precio unitario neto ($) *
                            <input
                                type="number"
                                v-model="d.precio_unitario"
                                min="1"
                                max="100000000"
                                step="1"
                                placeholder="Ej. 1500"
                                required
                            />
                        </label>

                        <div class="subtotal-linea">
                            <small>Subtotal del medicamento</small>
                            <strong>{{ dinero(subtotalLinea(d)) }}</strong>
                        </div>
                    </div>

                    <label>
                        Observaciones del medicamento
                        <input
                            v-model="d.observaciones"
                            maxlength="2000"
                            placeholder="Información adicional (opcional)"
                        />
                    </label>
                </div>

                <button
                    type="button"
                    class="btn agregar"
                    :disabled="form.detalles.length >= 100"
                    @click="form.detalles.push(linea())"
                >
                    <svg viewBox="0 0 24 24" class="icono">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    Agregar medicamento
                </button>

                <!-- SECCION 3 -->

                <div class="titulo-seccion">
                    <svg viewBox="0 0 24 24" class="icono">
                        <path d="M5 3h10l4 4v14H5zM14 3v5h5M8 12h8M8 16h8"/>
                    </svg> Observaciones y resumen
                </div>

                <div class="resumen-compra">
                    <div>
                        <label>
                            Observaciones generales
                            <textarea
                                v-model="form.observaciones"
                                maxlength="2000"
                                placeholder="Información adicional de la orden..."
                            ></textarea>
                        </label>
                    </div>

                    <div class="resumen-economico">
                        <h3>Resumen de la orden</h3>

                        <div class="resumen-fila">
                            <span>Medicamentos seleccionados</span>
                            <strong>
                                {{ form.detalles.filter(d => d.medicamento_id).length }}
                            </strong>
                        </div>

                        <div class="resumen-fila">
                            <span>Unidades solicitadas</span>
                            <strong>{{ unidadesSolicitadas }}</strong>
                        </div>

                        <div class="resumen-fila">
                            <span>Subtotal neto</span>
                            <strong>{{ dinero(subtotal / 100) }}</strong>
                        </div>

                        <div class="resumen-fila">
                            <span>IVA (19%)</span>
                            <strong>{{ dinero(iva / 100) }}</strong>
                        </div>

                        <div class="total-final">
                            <span>Total de la compra</span>
                            <strong>{{ dinero((subtotal + iva) / 100) }}</strong>
                        </div>
                    </div>
                </div>

                <div class="formulario-pie">
                    <button
                        type="button"
                        class="btn secundario"
                        :disabled="form.processing"
                        @click="cerrarFormulario"
                    >
                        Cerrar
                    </button>

                    <button
                        type="submit"
                        class="btn"
                        :disabled="form.processing"
                    >
                        <svg viewBox="0 0 24 24" class="icono">
                            <path d="M4 3h13l3 3v15H4zM8 3v7h8V3M8 21v-7h8v7"/>
                        </svg>

                        {{ form.processing ? 'Guardando...' : 'Guardar borrador' }}
                    </button>
                </div>
            </form>
</div>




            <!-- ACCIONES SUPERIORES -->



            <div v-if="page.props.flash?.success" class="exito">
                {{ page.props.flash.success }}
            </div>

            <div
                v-if="Object.keys(page.props.errors || {}).length"
                class="error"
                role="alert"
            >
                <div
                    v-for="(e,k) in page.props.errors"
                    :key="k"
                >
                    {{ e }}
                </div>
            </div>

            <!-- INDICADORES -->

            <div class="indicadores">
                <button
                    v-for="item in indicadoresCompra"
                    :key="item.clave"
                    type="button"
                    class="indicador"
                    :class="[
                        item.clave,
                        {
                            seleccionado:
                                filtro === item.clave ||
                                (!filtro && item.clave === 'total')
                        }
                    ]"
                    :disabled="recibir.processing"
                    @click="filtrarIndicador(item.clave)"
                >
                    <div class="indicador-superior">
                        <div class="indicador-icono">
                            <svg viewBox="0 0 24 24" class="icono">
                                <path :d="item.icono"/>
                            </svg>
                        </div>

                        <strong>{{ item.cantidad }}</strong>
                    </div>

                    <span>{{ item.nombre }}</span>
                </button>
            </div>

            <!-- FORMULARIO NUEVA ORDEN -->



            <!-- REGISTRO DE ORDENES -->

            <section class="panel registro">
                <div class="encabezado-panel">
                    <div class="encabezado-identidad">
                        <div class="icono-panel">
                            <svg viewBox="0 0 24 24" class="icono">
                                <path d="M9 5H5v16h14V5h-4M9 3h6v4H9zM8 12h8M8 16h8"/>
                            </svg>
                        </div>

                        <div>
                            <h2>Registro de órdenes</h2>
                            <p>Consulta y seguimiento de compras.</p>
                        </div>
                    </div>

                    <span class="contador">
                        {{ lista.length }} registros
                    </span>
                </div>

                <div class="filtros">
                    <div class="buscador">
                        <svg viewBox="0 0 24 24" class="icono">
                            <circle cx="10.5" cy="10.5" r="6.5"/>
                            <path d="M16 16l5 5"/>
                        </svg>

                        <input
                            v-model="busqueda"
                            aria-label="Buscar orden"
                            placeholder="Buscar código, proveedor o medicamento..."
                        />
                    </div>

                    <select v-model="filtro" aria-label="Filtrar estado">
                        <option value="">Todos los estados</option>
                        <option
                            v-for="(n,k) in estados"
                            :key="k"
                            :value="k"
                        >
                            {{ n }}
                        </option>
                    </select>

                    <button
                        v-if="busqueda || filtro"
                        type="button"
                        class="btn secundario"
                        @click="busqueda=''; filtro=''"
                    >
                        Limpiar filtros
                    </button>
                </div>

                <div class="tabla-contenedor">
                    <table>
                        <thead>
                            <tr>
                                <th>Código de orden</th>
                                <th>Proveedor</th>
                                <th>Fecha de emisión</th>
                                <th>Entrega estimada</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <template v-for="o in lista" :key="o.id">
                                <tr :class="{ 'fila-abierta': abierta === o.id }">
                                    <td>
                                        <strong class="codigo-orden">
                                            {{ o.codigo_interno || o.numero_orden }}
                                        </strong>
                                    </td>

                                    <td>
                                        <strong>{{ o.proveedor?.razon_social || '—' }}</strong>
                                        <small>{{ o.proveedor?.rut }}</small>
                                    </td>

                                    <td>{{ fechaVisible(o.fecha_emision) }}</td>
                                    <td>{{ fechaVisible(o.fecha_entrega_estimada) }}</td>

                                    <td class="precio-tabla">
                                        {{ dinero(o.total) }}
                                    </td>

                                    <td>
                                        <span class="estado" :class="o.estado">
                                            {{ estados[o.estado] }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="acciones">
                                            <button
                                                type="button"
                                                class="btn secundario"
                                                :disabled="recibir.processing"
                                                :aria-expanded="abierta === o.id"
                                                @click="abrirDetalle(o)"
                                            >
                                                <svg viewBox="0 0 24 24" class="icono">
                                                    <path v-if="abierta === o.id" d="M6 15l6-6 6 6"/>
                                                    <path v-else d="M6 9l6 6 6-6"/>
                                                </svg>

                                                {{ abierta === o.id ? 'Ocultar' : 'Detalle' }}
                                            </button>

                                            <button
                                                v-if="gestionar && o.estado === 'borrador'"
                                                type="button"
                                                class="btn"
                                                :disabled="ocupado"
                                                @click="cambiar(o,'emitir')"
                                            >
                                                Emitir
                                            </button>

                                            <button
                                                v-if="gestionar && ['borrador','emitida'].includes(o.estado) && !o.detalles.some(d => d.cantidad_recibida > 0)"
                                                type="button"
                                                class="btn peligro"
                                                :disabled="ocupado || recibir.processing"
                                                @click="cambiar(o,'cancelar')"
                                            >
                                                Cancelar
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- DETALLE DESPLEGABLE -->

                                <tr v-if="abierta === o.id">
                                    <td colspan="7" class="celda-detalle">
                                        <div class="orden-detalle">
                                            <div class="detalle-encabezado">
                                                <div>
                                                    <h3>Detalle de la orden</h3>
                                                    <small>
                                                        {{ o.codigo_interno || o.numero_orden }}
                                                    </small>
                                                </div>

                                                <strong>{{ dinero(o.total) }}</strong>
                                            </div>

                                            <p v-if="o.observaciones">
                                                {{ o.observaciones }}
                                            </p>

                                            <div class="totales-orden">
                                                <span>Subtotal: <strong>{{ dinero(o.subtotal) }}</strong></span>
                                                <span>IVA: <strong>{{ dinero(o.impuesto) }}</strong></span>
                                                <span>Total: <strong>{{ dinero(o.total) }}</strong></span>
                                            </div>

                                            <div
                                                v-for="d in o.detalles"
                                                :key="d.id"
                                                class="detalle"
                                            >
                                                <strong>{{ d.medicamento?.nombre }}</strong>

                                                <small class="presentacion-detalle">
                                                    {{ textoPresentacion(d.medicamento) }}
                                                </small>

                                                <div class="cantidades">
                                                    <div>
                                                        <small>Solicitado</small>
                                                        <strong>{{ d.cantidad_solicitada }}</strong>
                                                    </div>

                                                    <div>
                                                        <small>Recibido</small>
                                                        <strong>{{ d.cantidad_recibida }}</strong>
                                                    </div>

                                                    <div>
                                                        <small>Pendiente</small>
                                                        <strong>{{ pendiente(d) }}</strong>
                                                    </div>
                                                </div>

                                                <div class="progreso">
                                                    <div
                                                        :style="{
                                                            width: Math.min(100,
                                                                d.cantidad_recibida /
                                                                Math.max(1,d.cantidad_solicitada) * 100
                                                            ) + '%'
                                                        }"
                                                    ></div>
                                                </div>

                                                <p>
                                                    Precio neto: {{ dinero(d.precio_unitario) }}
                                                    · Subtotal: {{ dinero(d.subtotal) }}
                                                </p>

                                                <p v-if="d.observaciones">
                                                    {{ d.observaciones }}
                                                </p>

                                                <!-- HISTORIAL -->

                                                <div v-if="d.recepciones?.length" class="historial-titulo">
                                                    Historial de recepciones
                                                </div>

                                                <div
                                                    v-for="r in d.recepciones"
                                                    :key="r.id"
                                                    class="historial"
                                                >
                                                    <div class="detalle-encabezado">
                                                        <strong class="codigo-orden">
                                                            {{ r.codigo_interno || ('REC-' + String(r.id).padStart(6,'0')) }}
                                                        </strong>

                                                        <span>{{ fechaVisible(r.fecha_recepcion) }}</span>
                                                    </div>

                                                    <div class="datos-recepcion">
                                                        <span>Cantidad: <strong>{{ r.cantidad_recibida }}</strong></span>
                                                        <span>Lote: <strong>{{ r.lote?.numero_lote }}</strong></span>
                                                        <span>Vencimiento: <strong>{{ fechaVisible(r.lote?.fecha_vencimiento) }}</strong></span>
                                                        <span>Documento: <strong>{{ r.numero_documento || '—' }}</strong></span>
                                                    </div>

                                                    <p v-if="r.observaciones">
                                                        {{ r.observaciones }}
                                                    </p>
                                                </div>

                                                <button
                                                    v-if="consultar && ['emitida','recepcion_parcial'].includes(o.estado) && pendiente(d) > 0"
                                                    type="button"
                                                    class="btn"
                                                    :disabled="recibir.processing"
                                                    @click="iniciar(o,d)"
                                                >
                                                    <svg viewBox="0 0 24 24" class="icono">
                                                        <path d="M3 5h18v14H3zM12 8v8M8 12l4 4 4-4"/>
                                                    </svg>
                                                    Recepcionar medicamento
                                                </button>

                                                <!-- FORMULARIO DE RECEPCION -->

                                                <form
                                                    v-if="recepcion?.orden === o.id && recepcion?.detalle === d.id"
                                                    class="formulario-recepcion"
                                                    @submit.prevent="guardarRecepcion"
                                                >
                                                    <div class="titulo-seccion">
                                                        Recepción de {{ recepcion.nombre }}
                                                    </div>

                                                    <div class="campos recepcion-campos">
                                                        <label>
                                                            Cantidad recibida *
                                                            <input
                                                                type="number"
                                                                v-model.number="recibir.cantidad"
                                                                min="1"
                                                                :max="recepcion.max"
                                                                required
                                                            />
                                                        </label>

                                                        <label>
                                                            Número de lote *
                                                            <input
                                                                v-model="recibir.numero_lote"
                                                                maxlength="100"
                                                                required
                                                            />
                                                        </label>

                                                        <label>
                                                            Fecha de vencimiento *
                                                            <input
                                                                type="date"
                                                                v-model="recibir.fecha_vencimiento"
                                                                required
                                                            />
                                                        </label>

                                                        <label>
                                                            Fecha de recepción *
                                                            <input
                                                                type="date"
                                                                v-model="recibir.fecha_recepcion"
                                                                :max="hoy"
                                                                required
                                                            />
                                                        </label>

                                                        <label>
                                                            Número de documento
                                                            <input
                                                                v-model="recibir.numero_documento"
                                                                maxlength="100"
                                                            />
                                                        </label>
                                                    </div>

                                                    <label>
                                                        Observaciones
                                                        <textarea
                                                            v-model="recibir.observaciones"
                                                            maxlength="2000"
                                                        ></textarea>
                                                    </label>

                                                    <div
                                                        v-for="(e,k) in recibir.errors"
                                                        :key="k"
                                                        class="error"
                                                    >
                                                        {{ e }}
                                                    </div>

                                                    <div class="formulario-pie">
                                                        <button
                                                            type="button"
                                                            class="btn secundario"
                                                            :disabled="recibir.processing"
                                                            @click="recepcion=null"
                                                        >
                                                            Cerrar
                                                        </button>

                                                        <button
                                                            type="submit"
                                                            class="btn"
                                                            :disabled="recibir.processing"
                                                        >
                                                            {{ recibir.processing ? 'Registrando...' : 'Confirmar recepción' }}
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <tr v-if="!lista.length">
                                <td colspan="7">
                                    <div class="estado-vacio">
                                        <div class="icono-vacio">
                                            <svg viewBox="0 0 24 24" class="icono">
                                                <path d="M9 5H5v16h14V5h-4M9 3h6v4H9zM8 12h8M8 16h8"/>
                                            </svg>
                                        </div>

                                        <strong>
                                            {{ busqueda || filtro ? 'Sin resultados' : 'No hay órdenes registradas' }}
                                        </strong>

                                        <p>
                                            {{ busqueda || filtro
                                                ? 'Prueba con otros criterios de búsqueda.'
                                                : 'Las órdenes de compra registradas aparecerán aquí.' }}
                                        </p>

                                        <button
                                            v-if="gestionar && !busqueda && !filtro && !mostrar"
                                            type="button"
                                            class="btn secundario"
                                            @click="mostrar=true"
                                        >
                                            + Crear primera orden
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="tabla-pie">
                    Mostrando {{ lista.length }} de {{ ordenes.length }} órdenes
                </div>
            </section>
        </div>
    </FarmaLayout>
</template>


<style scoped>
/* FC-COMPRAS-PROFESIONAL */

.compras {
    display: grid;
    gap: 18px;
    min-width: 0;
    font-family: 'Lato', sans-serif;
    color: #334155;
}

.compras * {
    box-sizing: border-box;
}

.icono {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.barra-superior,
.encabezado-panel,
.detalle-encabezado,
.formulario-pie,
.acciones {
    display: flex;
    align-items: center;
    gap: 10px;
}

.barra-superior,
.encabezado-panel,
.detalle-encabezado {
    justify-content: space-between;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 37px;
    padding: 9px 14px;
    border: 1px solid transparent;
    border-radius: 7px;
    background: var(--fc-accent);
    color: white;
    font-family: inherit;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    transition: background .15s ease;
}

.btn:hover:not(:disabled) {
    background: var(--fc-hover);
}

button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.btn.secundario {
    background: white;
    color: var(--fc-primary);
    border-color: var(--fc-border);
}

.btn.secundario:hover:not(:disabled) {
    background: var(--fc-light);
}

.btn.peligro {
    background: #fff;
    border-color: #fecaca;
    color: #b91c1c;
}

.btn.peligro:hover:not(:disabled) {
    background: #fef2f2;
}

.btn.agregar {
    width: 100%;
    border: 1px dashed var(--fc-accent);
    background: var(--fc-background);
    color: var(--fc-primary);
}

.btn.agregar:hover:not(:disabled) {
    background: var(--fc-light);
}

/* INDICADORES */

.indicadores {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(140px,1fr));
    gap: 12px;
}

.indicador {
    display: grid;
    gap: 12px;
    text-align: left;
    min-width: 0;
    min-height: 108px;
    padding: 14px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    font-family: inherit;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(15,23,42,.025);
}

.indicador.seleccionado {
    border-color: var(--fc-accent);
}

.indicador:hover {
    border-color: var(--fc-accent);
    background: var(--fc-background);
}

.indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.indicador-icono,
.icono-panel {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 6px;
    color: var(--fc-primary);
    background: var(--fc-light);
}

.indicador-icono .icono {
    width: 21px;
    height: 21px;
}

.indicador.borrador .indicador-icono {
    background: #f1f5f9;
    color: #64748b;
}

.indicador.emitida .indicador-icono {
    background: #dbeafe;
    color: #2563eb;
}

.indicador.recepcion_parcial .indicador-icono {
    background: #fef3c7;
    color: #a16207;
}

.indicador.recepcion_completa .indicador-icono {
    background: #dcfce7;
    color: #166534;
}

.indicador.cancelada .indicador-icono {
    background: #fee2e2;
    color: #b91c1c;
}

.indicador strong {
    font-size: calc(29px * var(--fc-font-scale, 1));
    line-height: 1;
    color: var(--fc-primary);
    font-weight: 900;
}

.indicador > span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: #64748b;
}

/* PANELES */

.panel {
    min-width: 0;
    padding: 20px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.encabezado-panel {
    padding-bottom: 16px;
    margin-bottom: 16px;
    border-bottom: 1px solid var(--fc-border);
}

.encabezado-identidad {
    display: flex;
    align-items: center;
    gap: 12px;
}

.encabezado-identidad .icono-panel {
    width: 42px;
    height: 42px;
}

h2,
h3,
p {
    margin: 0;
}

h2 {
    color: var(--fc-primary);
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 700;
}

h3 {
    color: var(--fc-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.encabezado-panel p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
    margin-top: 4px;
}

.fecha-registro,
.contador {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
    background: var(--fc-light);
    border-radius: 5px;
    padding: 7px 11px;
    font-weight: 700;
}

.titulo-seccion {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 11px 13px;
    margin: 18px 0 12px;
    border-radius: 5px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

/* FORMULARIOS */

.campos {
    display: grid;
    gap: 14px;
}

.proveedor-campos {
    grid-template-columns: 2fr 1fr;
}

.medicamento-campos,
.recepcion-campos {
    grid-template-columns: repeat(3,minmax(0,1fr));
}

label {
    display: grid;
    gap: 7px;
    margin: 10px 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: #334155;
    min-width: 0;
}

input,
select,
textarea {
    width: 100%;
    min-width: 0;
    min-height: 40px;
    padding: 10px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: var(--fc-background);
    color: #334155;
    font-family: inherit;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 400;
}

input:focus,
select:focus,
textarea:focus {
    outline: 2px solid var(--fc-light);
    border-color: var(--fc-accent);
}

textarea {
    min-height: 95px;
    resize: vertical;
}

.proveedor-seleccionado {
    display: flex;
    align-items: center;
    gap: 12px;
}

.proveedor-seleccionado,
.medicamento-seleccionado {
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    padding: 12px;
    margin: 10px 0;
}

.proveedor-seleccionado strong,
.medicamento-seleccionado strong {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.proveedor-seleccionado small,
.medicamento-seleccionado small,
.presentacion-detalle {
    display: block;
    margin-top: 4px;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.detalle {
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    padding: 16px;
    margin: 12px 0;
    overflow-wrap: anywhere;
}

.detalle-encabezado {
    margin-bottom: 10px;
}

.detalle-encabezado strong {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.detalle p {
    margin: 10px 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
}

.subtotal-linea {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 7px;
    background: var(--fc-light);
    padding: 10px 14px;
    margin: 10px 0;
    border-radius: 7px;
}

.subtotal-linea small {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
}

.subtotal-linea strong {
    font-size: calc(20px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
    overflow-wrap: anywhere;
}

/* RESUMEN ECONOMICO */

.resumen-compra {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    align-items: start;
}

.resumen-compra textarea {
    min-height: 160px;
}

.resumen-economico {
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    padding: 16px;
}

.resumen-economico h3 {
    margin-bottom: 10px;
}

.resumen-fila {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 0;
    font-size: calc(13px * var(--fc-font-scale, 1));
    color: #64748b;
}

.resumen-fila strong {
    color: #334155;
    text-align: right;
}

.total-final {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border-radius: 6px;
    padding: 15px;
    margin-top: 10px;
    font-weight: 700;
    flex-wrap: wrap;
}

.total-final strong {
    font-size: calc(24px * var(--fc-font-scale, 1));
    overflow-wrap: anywhere;
}

.formulario-pie {
    justify-content: flex-end;
    border-top: 1px solid var(--fc-border);
    padding-top: 16px;
    margin-top: 18px;
    flex-wrap: wrap;
}

/* BUSCADOR Y TABLA */

.filtros {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.buscador {
    position: relative;
    flex: 1;
    min-width: 200px;
}

.buscador > .icono {
    position: absolute;
    top: 11px;
    left: 12px;
    color: #64748b;
    pointer-events: none;
}

.buscador input {
    padding-left: 39px;
}

.filtros select {
    width: 210px;
    max-width: 100%;
}

.tabla-contenedor {
    overflow-x: auto;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
}

table {
    width: 100%;
    min-width: 1030px;
    border-collapse: collapse;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

th {
    padding: 14px 12px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    text-align: left;
    white-space: nowrap;
    font-weight: 700;
}

td {
    padding: 15px 12px;
    border-bottom: 1px solid var(--fc-border);
    vertical-align: middle;
}

tbody tr:last-child td {
    border-bottom: 0;
}

td small {
    display: block;
    color: #64748b;
    margin-top: 4px;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

tbody tr:hover {
    background: var(--fc-background);
}

.fila-abierta {
    background: var(--fc-background);
}

.codigo-orden {
    display: inline-block;
    padding: 6px 8px;
    border-radius: 5px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.precio-tabla {
    font-weight: 700;
    white-space: nowrap;
}

.acciones {
    flex-wrap: wrap;
}

.acciones .btn {
    min-height: 31px;
    padding: 6px 9px;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.acciones .icono {
    width: 14px;
    height: 14px;
}

.estado {
    display: inline-block;
    padding: 6px 9px;
    border-radius: 5px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.estado.borrador {
    background: #f1f5f9;
    color: #475569;
}

.estado.emitida {
    background: #dbeafe;
    color: #1e40af;
}

.estado.recepcion_parcial {
    background: #fef3c7;
    color: #92400e;
}

.estado.recepcion_completa {
    background: #dcfce7;
    color: #166534;
}

.estado.cancelada {
    background: #fee2e2;
    color: #991b1b;
}

.tabla-pie {
    padding-top: 14px;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* DETALLES Y RECEPCIONES */

.celda-detalle {
    padding: 16px;
    background: var(--fc-background);
}

.orden-detalle {
    padding: 16px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: white;
}

.totales-orden {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    padding: 12px;
    background: var(--fc-light);
    border-radius: 6px;
    color: var(--fc-primary);
}

.cantidades {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 12px;
    margin: 15px 0;
}

.cantidades > div {
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    padding: 12px;
}

.cantidades small {
    margin: 0 0 5px;
}

.cantidades strong {
    font-size: calc(22px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
}

.progreso {
    height: 6px;
    border-radius: 3px;
    background: #e2e8f0;
    overflow: hidden;
}

.progreso > div {
    height: 100%;
    background: var(--fc-accent);
}

.historial-titulo {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
    margin-top: 16px;
}

.historial {
    border: 1px solid var(--fc-border);
    background: var(--fc-background);
    border-radius: 7px;
    padding: 13px;
    margin: 10px 0;
}

.datos-recepcion {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
}

.formulario-recepcion {
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    padding: 14px;
    margin-top: 15px;
}

.formulario-recepcion .titulo-seccion {
    margin-top: 0;
}

/* ESTADO VACIO Y MENSAJES */

.estado-vacio {
    display: grid;
    justify-items: center;
    gap: 12px;
    padding: 40px 15px;
    color: var(--fc-primary);
    text-align: center;
}

.icono-vacio {
    display: grid;
    place-items: center;
    width: 54px;
    height: 54px;
    background: var(--fc-light);
    border-radius: 8px;
}

.icono-vacio .icono {
    width: 28px;
    height: 28px;
}

.estado-vacio strong {
    font-size: calc(15px * var(--fc-font-scale, 1));
}

.estado-vacio p {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.error,
.exito {
    padding: 12px 15px;
    border-radius: 7px;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
}

.exito {
    background: #dcfce7;
    border: 1px solid #bbf7d0;
    color: #166534;
}

@media (max-width: 900px) {
    .resumen-compra,
    .proveedor-campos {
        grid-template-columns: 1fr;
    }

    .medicamento-campos,
    .recepcion-campos {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }
}

@media (max-width: 600px) {
    .panel {
        padding: 13px;
    }

    .indicadores {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

    .medicamento-campos,
    .recepcion-campos {
        grid-template-columns: 1fr;
    }

    .filtros select {
        width: 100%;
    }

    .buscador {
        min-width: 100%;
    }

    .resumen-compra {
        gap: 10px;
    }
}

/* FC-DISENO-UNIFICADO-FINAL */

:is(.indicadores, .indicadores-grid, .resumen) {
    display: grid !important;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)) !important;
    gap: 16px !important;
    margin-bottom: 24px !important;
    align-items: stretch !important;
}

:is(.indicadores, .indicadores-grid, .resumen)
> :is(.tarjeta-indicador, .indicador-card, .indicador, article) {
    background: #ffffff !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 8px !important;
    padding: 18px !important;
    min-height: 142px !important;
    height: auto !important;
    box-shadow: none !important;
    text-align: left !important;
    position: relative;
    display: flex !important;
    flex-direction: column !important;
    gap: 8px !important;
    box-sizing: border-box;
}

.indicador-superior {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    gap: 10px !important;
    min-height: 36px;
    margin-bottom: 2px !important;
}

.indicador-superior > span,
.indicador-titulo {
    font-size: calc(13px * var(--fc-font-scale, 1)) !important;
    font-weight: 600 !important;
    color: #475569 !important;
}

:is(.icono-indicador, .indicador-icono) {
    width: 36px !important;
    height: 36px !important;
    min-width: 36px !important;
    border-radius: 7px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}

:is(.icono-indicador, .indicador-icono) svg {
    width: 20px !important;
    height: 20px !important;
}

:is(.tarjeta-indicador, .indicador-card, .indicador)
:is(strong, .cantidad, .valor-indicador, .indicador-numero) {
    font-size: calc(28px * var(--fc-font-scale, 1)) !important;
    font-weight: 700 !important;
    line-height: 1.2 !important;
    margin: 0 !important;
}

:is(.tarjeta-indicador, .indicador-card, .indicador)
:is(small, .descripcion-indicador, .indicador-descripcion) {
    font-size: calc(12px * var(--fc-font-scale, 1)) !important;
    line-height: 1.5 !important;
    color: #64748b !important;
}

.tarjeta-indicador > p {
    font-size: calc(12px * var(--fc-font-scale, 1)) !important;
    color: #64748b !important;
    margin: 0 !important;
    line-height: 1.5 !important;
}

:is(.indicadores, .indicadores-grid)
> button:not(:disabled):hover {
    border-color: var(--fc-accent) !important;
    background: var(--fc-light) !important;
}

:is(.indicadores, .indicadores-grid)
> :is(.seleccionado, .indicador-activo, [aria-pressed="true"]) {
    border-color: var(--fc-accent) !important;
    background: var(--fc-light) !important;
}

:is(.tarjeta, .panel, .fc-card, .panel-filtros) {
    border-radius: 8px !important;
    box-shadow: none !important;
}

:is(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select, textarea) {
    border-radius: 3px !important;
    font-family: inherit !important;
}

:is(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select) {
    min-height: 42px;
}

table {
    border-collapse: collapse !important;
    font-size: calc(13px * var(--fc-font-scale, 1)) !important;
}

thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    font-weight: 700 !important;
    padding: 13px 14px !important;
}

tbody td {
    padding: 13px 14px !important;
    border-bottom: 1px solid var(--fc-border) !important;
}

@media (max-width: 650px) {
    :is(.indicadores, .indicadores-grid, .resumen) {
        grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)) !important;
        gap: 10px !important;
    }
}


/* FC-INTERFAZ-PREMIUM */

:is(.titulo-seccion, .titulo-formulario,
    .titulo-subseccion, .subtitulo-formulario, .titulo-grupo) {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    padding: 14px 17px !important;
    margin-top: 14px !important;
    margin-bottom: 16px !important;
    background: linear-gradient(105deg, var(--fc-light), #fff) !important;
    color: var(--fc-primary) !important;
    border: 1px solid var(--fc-border) !important;
    border-left: 4px solid var(--fc-accent) !important;
    border-radius: 6px !important;
    font-size: calc(14px * var(--fc-font-scale, 1)) !important;
    font-weight: 800 !important;
    grid-column: 1 / -1;
    box-sizing: border-box;
}

:is(.titulo-seccion, .titulo-formulario,
    .titulo-subseccion, .subtitulo-formulario, .titulo-grupo) svg {
    width: 22px !important;
    height: 22px !important;
    min-width: 22px !important;
    fill: none !important;
    stroke: currentColor !important;
    stroke-width: 1.7 !important;
    stroke-linecap: round;
    stroke-linejoin: round;
}

:is(.tarjeta-encabezado, .encabezado-tarjeta,
    .encabezado-panel, .panel-encabezado,
    .encabezado-formulario, .modal-encabezado) {
    background: linear-gradient(110deg, var(--fc-light), white) !important;
    border-bottom: 1px solid var(--fc-border) !important;
    padding: 20px 23px !important;
    border-radius: 9px 9px 0 0;
}

:is(.tarjeta-encabezado, .encabezado-tarjeta,
    .encabezado-panel, .panel-encabezado,
    .encabezado-formulario, .modal-encabezado) h2 {
    color: var(--fc-primary) !important;
    font-weight: 800 !important;
    font-size: calc(18px * var(--fc-font-scale, 1)) !important;
}

:is(.icono-seccion, .icono-formulario, .icono-panel) {
    width: 43px !important;
    height: 43px !important;
    min-width: 43px !important;
    background: white !important;
    border: 1px solid var(--fc-border);
    border-radius: 8px !important;
    color: var(--fc-accent) !important;
}

:is(.tarjeta, .panel, .fc-card) {
    box-shadow: 0 4px 16px #243b5309 !important;
    border-radius: 10px !important;
}

:is(.tarjeta-indicador, .indicador-card, .indicador) {
    border-top: 3px solid var(--fc-accent) !important;
    box-shadow: 0 3px 12px #243b5309 !important;
}

:is(.icono-indicador, .indicador-icono) {
    border: 1px solid var(--fc-border);
}

tbody tr:hover {
    background: var(--fc-background);
}

:is(.boton-principal, .fc-btn-primary, .boton-principal-convenios) {
    box-shadow: 0 3px 7px #243b5318;
    font-weight: 700 !important;
    border-radius: 6px !important;
}

@media (max-width: 650px) {
    :is(.titulo-seccion, .titulo-formulario,
        .titulo-subseccion, .subtitulo-formulario, .titulo-grupo) {
        padding: 12px !important;
    }
}



/* FC-HOMOLOGACION-CONVENIOS */

.indicadores,
.indicadores-grid {
    gap: 16px !important;
    margin-bottom: 24px;
}

.indicadores > :is(article, button, .indicador),
.indicadores-grid > :is(article, button, .indicador),
.tarjeta-indicador,
.indicador-card {
    background: #FFFFFF !important;
    border: 1px solid var(--fc-border) !important;
    border-radius: 9px !important;
    box-shadow: 0 3px 12px #243b5308 !important;
    box-sizing: border-box;
}

:is(.tarjeta-indicador, .indicador-card, .indicador)::before {
    content: none !important;
    display: none !important;
}

.indicadores > button:hover,
.indicadores-grid > button:hover {
    background: var(--fc-light) !important;
    border-color: var(--fc-accent) !important;
}

.indicadores > button[aria-pressed="true"],
.indicadores > .indicador-activo,
.indicadores > .seleccionado,
.indicadores > .indicador-seleccionado {
    background: var(--fc-light) !important;
    border-color: var(--fc-accent) !important;
}

:is(.icono-indicador, .indicador-icono) {
    border-radius: 8px !important;
}

:is(.tarjeta, .panel, .fc-card) {
    border-radius: 9px !important;
    box-shadow: 0 3px 12px #243b5308 !important;
}

:is(
    .tarjeta-encabezado,
    .encabezado-tarjeta,
    .encabezado-panel,
    .panel-encabezado,
    .encabezado-formulario,
    .tr-desplegable-header
) {
    background: linear-gradient(
        110deg,
        var(--fc-light),
        #FFFFFF
    ) !important;
    border-bottom: 1px solid var(--fc-border) !important;
    border-radius: 9px 9px 0 0;
    padding: 20px 23px !important;
}

:is(
    .tarjeta-encabezado,
    .encabezado-tarjeta,
    .encabezado-panel,
    .panel-encabezado,
    .encabezado-formulario,
    .tr-desplegable-header
) h2 {
    color: var(--fc-primary) !important;
    font-weight: 800 !important;
    font-size: calc(18px * var(--fc-font-scale, 1)) !important;
}

:is(
    .icono-seccion,
    .icono-formulario,
    .icono-panel
) {
    width: 43px !important;
    height: 43px !important;
    min-width: 43px !important;
    background: #FFFFFF !important;
    border: 1px solid var(--fc-border);
    border-radius: 8px !important;
    color: var(--fc-accent) !important;
}

:is(
    .titulo-seccion,
    .titulo-formulario,
    .titulo-subseccion,
    .subtitulo-formulario,
    .titulo-grupo
) {
    color: var(--fc-primary) !important;
    border-radius: 6px !important;
}

form input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="range"]):not([type="file"]),
form select,
form textarea {
    border-radius: 5px !important;
    box-sizing: border-box;
    font-family: inherit;
}

form input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="range"]):not([type="file"]),
form select {
    min-height: 44px;
}

form :is(input, select, textarea):focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 1px;
}

form label {
    font-weight: 700;
}

:is(
    .boton-principal,
    .fc-btn-primary,
    .boton-guardar
) {
    border-radius: 6px !important;
    font-weight: 700 !important;
}

thead th {
    background: var(--fc-light) !important;
    color: var(--fc-primary) !important;
    font-weight: 700 !important;
}

tbody tr:hover {
    background: var(--fc-background);
}

@media (max-width: 650px) {
    :is(
        .tarjeta-encabezado,
        .encabezado-tarjeta,
        .encabezado-panel,
        .panel-encabezado,
        .encabezado-formulario,
        .tr-desplegable-header
    ) {
        padding: 16px !important;
    }

    .indicadores,
    .indicadores-grid {
        gap: 12px !important;
    }
}

/* FIN FC-HOMOLOGACION-CONVENIOS */

</style>
