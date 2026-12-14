<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import FarmaLayout from '@/Layouts/FarmaLayout.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'

import FormularioIntegrado from '@/Components/FormularioIntegrado.vue'

import FormularioSeccion from '@/Components/FormularioSeccion.vue'

import TablaModulo from '@/Components/TablaModulo.vue'

import EstadoModulo from '@/Components/EstadoModulo.vue'

import AlertaModulo from '@/Components/AlertaModulo.vue'

import GraficoModulo from '@/Components/GraficoModulo.vue'

const props = defineProps({
    responsable: {
        type: Object,
        default: () => ({})
    },
    cajaActual: {
        type: Object,
        default: null
    },
    resumen: {
        type: Object,
        default: null
    },
    historial: {
        type: Object,
        required: true
    },
    ventas: {
        type: Array,
        default: () => []
    },
    mediosPago: {
        type: Array,
        default: () => []
    }
})

const page = usePage()

// FC-CAJA-MEJORADA
const confirmarCierre = ref(false)

const apertura = useForm({
    monto_apertura: '',
    observaciones: ''
})

const cierre = useForm({
    efectivo_declarado: '',
    observaciones: ''
})

const iconoCaja = 'M3 5h18v14H3z M3 10h18 M7 15h4 M16 15h2'

const nombresPago = {
    efectivo: 'Efectivo',
    debito: 'Tarjeta de débito',
    credito: 'Tarjeta de crédito',
    transferencia: 'Transferencia'
}

const cajaAbierta = computed(() =>
    props.cajaActual?.estado === 'abierta'
)

const diferencia = computed(() =>
    Math.round(
        (
            Number(cierre.efectivo_declarado || 0) -
            Number(props.resumen?.efectivo_esperado || 0)
        ) * 100
    ) / 100
)

const pagos = computed(() => [
    {
        nombre: 'Efectivo',
        total: props.resumen?.total_efectivo || 0
    },
    {
        nombre: 'Tarjeta de débito',
        total: props.resumen?.total_debito || 0
    },
    {
        nombre: 'Tarjeta de crédito',
        total: props.resumen?.total_credito || 0
    },
    {
        nombre: 'Transferencia',
        total: props.resumen?.total_transferencia || 0
    }
])

const datosPagos = computed(() => pagos.value
    .filter(pago =>
        pago.nombre !== 'Transferencia' ||
        Number(pago.total) > 0
    ).map(pago => ({ etiqueta: pago.nombre, valor: Number(pago.total), clave: pago.nombre })))

function moneda(valor) {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2
    }).format(Number(valor || 0))
}

function fecha(valor) {
    if (!valor) return '—'

    return new Intl.DateTimeFormat('es-CL', {
        timeZone: 'America/Santiago',
        dateStyle: 'short',
        timeStyle: 'short'
    }).format(new Date(valor))
}


function abrirCaja() {
    apertura.post('/caja/abrir', {
        preserveScroll: true,
        onSuccess: () => apertura.reset()
    })
}

const cierreValido = computed(() =>
    cierre.efectivo_declarado !== '' &&
    Number.isFinite(Number(cierre.efectivo_declarado)) &&
    Number(cierre.efectivo_declarado) >= 0 &&
    Number(cierre.efectivo_declarado) <= 999999999999.99 &&
    (diferencia.value === 0 ||
        cierre.observaciones.trim().length > 0)
)

function cerrarCaja() {
    if (!props.cajaActual || cierre.processing) return

    if (!cierreValido.value) return

    if (!confirmarCierre.value) {
        confirmarCierre.value = true
        return
    }

    const cajaId = props.cajaActual.id
    cierre.post(`/caja/${cajaId}/cerrar`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmarCierre.value = false
            cierre.reset()
            const enlace = document.createElement('a')
            enlace.href = `/caja/${cajaId}/reporte`
            enlace.download = ''
            document.body.appendChild(enlace)
            enlace.click()
            enlace.remove()
        },
        onError: () => {
            confirmarCierre.value = false
        }
    })
}
</script>

<template>
    <Head title="Caja diaria" />

    <FarmaLayout>
        <div class="caja-pagina">

            <EncabezadoModulo
                titulo="Caja diaria"
                descripcion="Administra la apertura, los ingresos, los medios de pago y la cuadratura de caja."
                seccion="Gestión comercial"
                :icono="iconoCaja"
                :modulos="['Caja diaria', 'Ventas']"
                :rutas="['/caja', '/ventas']"
            >
                <Link
                    v-if="cajaAbierta"
                    href="/ventas"
                    class="fc-btn fc-btn-primary caja-boton"
                >
                    Ir al módulo de ventas
                </Link>
                <a v-if="cajaAbierta" :href="`/caja/${cajaActual.id}/reporte`" class="fc-btn fc-btn-primary caja-boton">Descargar reporte PDF</a>
            </EncabezadoModulo>

            <AlertaModulo v-if="page.props.flash?.success" tipo="success" :mensaje="page.props.flash.success" />

            <!-- INDICADORES -->

            <section class="caja-indicadores">
                <IndicadorModulo
                    titulo="Estado de caja"
                    :valor="cajaAbierta ? 'Abierta' : 'Cerrada'"
                    :tipo="cajaAbierta ? 'success' : 'neutral'"
                    descripcion="Estado de tu jornada"
                />

                <IndicadorModulo
                    titulo="Monto de apertura"
                    :valor="moneda(cajaActual?.monto_apertura)"
                    tipo="primary"
                    descripcion="Fondo inicial de caja"
                />

                <IndicadorModulo
                    titulo="Total de ventas"
                    :valor="moneda(resumen?.total_ventas)"
                    tipo="neutral"
                    :descripcion="`${resumen?.cantidad_ventas || 0} ventas registradas`"
                />

                <IndicadorModulo
                    titulo="Efectivo esperado"
                    :valor="moneda(resumen?.efectivo_esperado)"
                    tipo="primary"
                    descripcion="Fondo inicial más ventas en efectivo"
                />
            </section>

            <!-- APERTURA -->

            <FormularioIntegrado v-if="!cajaAbierta" titulo="Apertura de caja" descripcion="Registra el fondo inicial para comenzar una nueva jornada de ventas." :icono="iconoCaja" :mostrar-cerrar="false" :procesando="apertura.processing">
                <AlertaModulo tipo="warning" mensaje="Debes abrir una caja antes de registrar ventas." />

                <form
                    class="caja-formulario"
                    @submit.prevent="abrirCaja"
                >
                    <FormularioSeccion titulo="Identificación del responsable" :icono="iconoCaja">
                        <div class="caja-identificacion-grid">
                            <div class="caja-campo">
                                <label>Nombre completo</label>
                                <input :value="responsable.nombre || ''" placeholder="Ej. María González" readonly />
                            </div>
                            <div class="caja-campo">
                                <label>RUT</label>
                                <input :value="responsable.rut || ''" placeholder="Ej. 12.345.678-5" readonly />
                            </div>
                            <div class="caja-campo">
                                <label>Rol del responsable</label>
                                <input :value="responsable.rol || ''" placeholder="Ej. Vendedor" readonly />
                            </div>
                            <div class="caja-campo">
                                <label>Fecha y hora de apertura</label>
                                <input value="Registro automático al confirmar" readonly />
                            </div>
                        </div>
                        <p class="caja-identificacion-ayuda">
                            Los datos se obtienen automáticamente del usuario autenticado.
                        </p>
                    </FormularioSeccion>
                    <div class="caja-campo">
                        <label for="monto-apertura">
                            Monto inicial ($)
                        </label>

                        <input
                            id="monto-apertura"
                            v-model="apertura.monto_apertura"
                            type="number"
                            min="0"
                            max="999999999999.99"
                            step="0.01"
                            placeholder="Ej. 20.000"
                            required
                        />

                        <small class="caja-error">
                            {{ apertura.errors.monto_apertura }}
                        </small>
                    </div>

                    <div class="caja-campo">
                        <label for="observaciones-apertura">
                            Observaciones
                        </label>

                        <textarea
                            id="observaciones-apertura"
                            v-model="apertura.observaciones"
                            rows="3"
                            maxlength="1000"
                            placeholder="Ej. Fondo inicial de la jornada"
                        />

                        <small class="caja-error">
                            {{ apertura.errors.observaciones }}
                        </small>
                    </div>

                    <p
                        v-if="apertura.errors.caja"
                        class="caja-error"
                    >
                        {{ apertura.errors.caja }}
                    </p>

                    <button
                        type="submit"
                        class="fc-btn fc-btn-primary caja-boton"
                        :disabled="apertura.processing"
                    >
                        {{ apertura.processing
                            ? 'Abriendo caja...'
                            : 'Abrir caja' }}
                    </button>
                </form>
            </FormularioIntegrado>

            <!-- CAJA ABIERTA -->

            <template v-else>

                <div class="caja-columnas">

                    <section class="caja-panel">
                        <div class="caja-panel-titulo fc-panel-header">
                            <h2>Resumen de jornada</h2>
                            <p>
                                {{ cajaActual.codigo_interno }} ·
                                Apertura: {{ fecha(cajaActual.fecha_apertura) }}
                            </p>
                        </div>

                        <GraficoModulo titulo="Medios de pago" descripcion="Distribución de ingresos de la jornada." tipo="barras" unidad="CLP" :datos="datosPagos" />

                        <div class="caja-total">
                            <span>Total de ventas</span>
                            <strong>
                                {{ moneda(resumen?.total_ventas) }}
                            </strong>
                        </div>
                    </section>

                    <!-- CIERRE -->

                    <FormularioIntegrado titulo="Cierre y cuadratura" descripcion="Ingresa el efectivo contado físicamente." :icono="iconoCaja" :mostrar-cerrar="false" :procesando="cierre.processing">

                        <form
                            class="caja-formulario"
                            @submit.prevent="cerrarCaja"
                        >
                            <FormularioSeccion titulo="Responsable del cierre" :icono="iconoCaja">
                                <div class="caja-identificacion-grid">
                                    <div class="caja-campo">
                                        <label>Nombre completo</label>
                                        <input :value="responsable.nombre || ''" placeholder="Ej. María González" readonly />
                                    </div>
                                    <div class="caja-campo">
                                        <label>RUT</label>
                                        <input :value="responsable.rut || ''" placeholder="Ej. 12.345.678-5" readonly />
                                    </div>
                                    <div class="caja-campo">
                                        <label>Rol</label>
                                        <input :value="responsable.rol || ''" placeholder="Ej. Vendedor" readonly />
                                    </div>
                                    <div class="caja-campo">
                                        <label>Código de caja</label>
                                        <input :value="cajaActual.codigo_interno" readonly />
                                    </div>
                                </div>
                            </FormularioSeccion>
                            <div class="caja-total">
                                <span>Efectivo esperado</span>
                                <strong>
                                    {{ moneda(resumen?.efectivo_esperado) }}
                                </strong>
                            </div>

                            <div class="caja-campo">
                                <label for="efectivo-declarado">
                                    Efectivo contado ($)
                                </label>

                                <input
                                    id="efectivo-declarado"
                                    placeholder="Ej. 35.000"
                                    v-model="cierre.efectivo_declarado"
        :disabled="cierre.processing"
        @input="confirmarCierre = false"
                                    type="number"
                                    min="0"
                                    max="999999999999.99"
                                    step="0.01"
                                    required
                                />

                                <small class="caja-error">
                                    {{ cierre.errors.efectivo_declarado }}
                                </small>
                            </div>

                            <AlertaModulo v-if="cierre.efectivo_declarado !== ''"
                                :tipo="diferencia === 0 ? 'success' : diferencia < 0 ? 'danger' : 'warning'"
                                :titulo="diferencia === 0 ? 'Caja cuadrada' : diferencia < 0 ? 'Faltante de efectivo' : 'Sobrante de efectivo'"
                                :mensaje="moneda(Math.abs(diferencia))" />

                            <div class="caja-campo">
                                <label for="observaciones-cierre">
                                    Observaciones del cierre
        <span
            v-if="cierre.efectivo_declarado !== '' && diferencia !== 0"
            class="caja-obligatorio"
        >
            *
        </span>
                                </label>

                                <textarea
                                    id="observaciones-cierre"
                                    v-model="cierre.observaciones"
        :required="cierre.efectivo_declarado !== '' && diferencia !== 0"
        :disabled="cierre.processing"
        @input="confirmarCierre = false"
                                    rows="3"
                                    maxlength="1000"
                                    placeholder="Ej. Cierre sin diferencias"
                                />

                                <small class="caja-error">
                                    {{ cierre.errors.observaciones }}
                                </small>
                            </div>

                            <p
                                v-if="cierre.errors.caja"
                                class="caja-error"
                            >
                                {{ cierre.errors.caja }}
                            </p>


<div
    v-if="confirmarCierre"
    class="caja-confirmacion"
    role="status"
>
    <strong>¿Finalizar la jornada?</strong>

    <p>
        Se registrarán los totales de ventas,
        el efectivo declarado y la diferencia de caja.
        Esta caja no podrá recibir nuevas ventas.
    </p>

    <div class="caja-confirmacion-datos">
        <span>Efectivo declarado</span>
        <strong>{{ moneda(cierre.efectivo_declarado) }}</strong>

        <span>Diferencia</span>
        <strong>{{ moneda(diferencia) }}</strong>
    </div>

    <button
        type="button"
        class="caja-cancelar-cierre"
        :disabled="cierre.processing"
        @click="confirmarCierre = false"
    >
        Cancelar cierre
    </button>
</div>

<button
                                type="submit"
                                class="fc-btn fc-btn-primary caja-boton"
                                :disabled="cierre.processing || !cierreValido"

                            >
                                {{ cierre.processing
                                    ? 'Cerrando caja...'
                                    : confirmarCierre ? 'Finalizar jornada' : 'Confirmar cierre de caja' }}
                            </button>
                        </form>
                    </FormularioIntegrado>
                </div>

                <!-- VENTAS DE LA CAJA -->

                <section class="caja-panel">
                    <div class="caja-panel-titulo fc-panel-header">
                        <h2>Ventas de la jornada</h2>
                        <p>Últimas 100 operaciones de la caja actual.</p>
                    </div>

                    <TablaModulo etiqueta="Ventas de la jornada" ancho-minimo="700px">
                        <table class="caja-tabla">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Fecha y hora</th>
                                    <th>Comprobante</th>
                                    <th>Medio de pago</th>
                                    <th>Total</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="venta in ventas"
                                    :key="venta.id"
                                >
                                    <td>{{ venta.codigo_interno }}</td>
                                    <td>{{ fecha(venta.fecha_venta) }}</td>
                                    <td class="capitalizar">
                                        {{ venta.tipo_comprobante }}
                                    </td>
                                    <td>
                                        {{ nombresPago[venta.medio_pago] || 'Sin informar' }}
                                    </td>
                                    <td>
                                        <strong>{{ moneda(venta.total) }}</strong>
                                    </td>
                                </tr>

                                <tr v-if="!ventas.length">
                                    <td colspan="5" class="caja-vacio">
                                        No hay ventas registradas en esta caja.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </TablaModulo>
                </section>

            </template>

            <!-- HISTORIAL -->

            <section class="caja-panel">
                <div class="caja-panel-titulo fc-panel-header">
                    <h2>Historial de cajas</h2>
                    <p>
                        Consulta las jornadas finalizadas y sus resultados.
                    </p>
                </div>

                <TablaModulo etiqueta="Historial de cajas" ancho-minimo="1400px">
                    <table class="caja-tabla">
                        <thead>
                            <tr>
                                <th>Caja</th>
                                <th>Responsable de apertura</th><th>Responsable de cierre</th>
                                <th>Apertura</th>
                                <th>Cierre</th>
                                <th>Ventas</th>
                                <th>Total vendido</th>
                                <th>Efectivo esperado</th>
                                <th>Efectivo declarado</th>
                                <th>Diferencia</th>
                                <th>Resultado</th><th>Reporte</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="caja in historial.data"
                                :key="caja.id"
                            >
                                <td>{{ caja.codigo_interno }}</td>
                                <td><div class="caja-persona"><strong>{{ caja.responsable_nombre || caja.usuario?.name || "—" }}</strong><small>{{ caja.responsable_rut || "RUT no registrado" }}</small><small>{{ caja.responsable_rol || "—" }}</small></div></td><td><div class="caja-persona"><strong>{{ caja.cierre_nombre || "—" }}</strong><small>{{ caja.cierre_rut || "RUT no registrado" }}</small><small>{{ caja.cierre_rol || "—" }}</small></div></td>
                                <td>{{ fecha(caja.fecha_apertura) }}</td>
                                <td>{{ fecha(caja.fecha_cierre) }}</td>
                                <td>{{ caja.ventas_count }}</td>
                                <td>{{ moneda(caja.total_ventas) }}</td>
                                <td>{{ moneda(caja.efectivo_esperado) }}</td>
                                <td>{{ moneda(caja.efectivo_declarado) }}</td>
                                <td>{{ moneda(caja.diferencia) }}</td>

                                <td>
                                    <EstadoModulo :tipo="Number(caja.diferencia) === 0 ? 'success' : Number(caja.diferencia) < 0 ? 'danger' : 'warning'"
                                        :texto="Number(caja.diferencia) === 0 ? 'Cuadrada' : Number(caja.diferencia) < 0 ? 'Faltante' : 'Sobrante'" />
                                </td>
                                <td><a :href="`/caja/${caja.id}/reporte`" class="fc-btn fc-btn-primary">PDF</a></td>
                            </tr>

                            <tr v-if="!historial.data?.length">
                                <td colspan="12" class="caja-vacio">
                                    No existen cajas cerradas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    </TablaModulo>

                <div class="caja-paginacion">
                    <span>
                        {{ historial.total }} registros
                    </span>

                    <div class="caja-paginacion-botones">
                        <Link
                            v-if="historial.prev_page_url"
                            :href="historial.prev_page_url"
                            preserve-scroll
                            class="fc-btn"
                        >
                            Anterior
                        </Link>

                        <span>
                            {{ historial.current_page }}
                            de {{ historial.last_page }}
                        </span>

                        <Link
                            v-if="historial.next_page_url"
                            :href="historial.next_page_url"
                            preserve-scroll
                            class="fc-btn"
                        >
                            Siguiente
                        </Link>
                    </div>
                </div>
            </section>
        </div>
    </FarmaLayout>
</template>

<style scoped>
.caja-campo input::placeholder,
.caja-campo textarea::placeholder {
    color: #94A3B8;
    font-weight: 400;
    opacity: 1;
}

.caja-identificacion {
    padding: 20px;
    border: 1px solid var(--fc-border, #BFD9E4);
    border-radius: 12px;
    background: var(--fc-background, #F7FAFC);
}

.caja-identificacion h3 {
    margin: 0 0 18px;
    font-size: 15px;
    font-weight: 800;
    color: var(--fc-primary, #234C63);
}

.caja-identificacion-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.caja-identificacion-grid input[readonly] {
    background: #EDF3F6;
    color: var(--fc-primary, #234C63);
    cursor: default;
    font-weight: 600;
}

.caja-identificacion-ayuda {
    margin: 14px 0 0;
    font-size: 12px;
    color: #64748b;
    line-height: 1.6;
}

.caja-persona {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.caja-persona small {
    font-size: 11px;
    color: #64748b;
}

@media (max-width: 760px) {
    .caja-identificacion-grid {
        grid-template-columns: 1fr;
    }
}

.caja-pagina {
    display: flex;
    flex-direction: column;
    gap: 22px;
    color: var(--fc-primary, #234C63);
}

.caja-indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.caja-columnas {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    align-items: start;
}

.caja-panel {
    min-width: 0;
    padding: 24px;
    border: 1px solid var(--fc-border, #BFD9E4);
    border-radius: 14px;
    background: #fff;
}

.caja-panel-titulo {
    margin-bottom: 22px;
}

.caja-panel-titulo h2 {
    margin: 0 0 6px;
    font-size: 18px;
    font-weight: 800;
    color: var(--fc-primary, #234C63);
}

.caja-panel-titulo p {
    margin: 0;
    font-size: 13px;
    line-height: 1.6;
    color: #64748b;
}

.caja-formulario {
    display: flex;
    flex-direction: column;
    gap: 17px;
}

.caja-campo {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.caja-campo label {
    font-size: 13px;
    font-weight: 700;
}

.caja-campo input,
.caja-campo textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid var(--fc-border, #BFD9E4);
    background: #fff;
    color: #334155;
    font-size: 14px;
    outline: none;
    border-radius: 14px !important;
}

.caja-campo input:focus,
.caja-campo textarea:focus {
    border-color: var(--fc-accent, #2C617A);
    box-shadow: 0 0 0 3px var(--fc-light, #CDE6EF);
}

.caja-campo textarea {
    resize: vertical;
}

.caja-boton {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    width: fit-content;
    min-height: 44px;
    padding: 11px 22px;
    border-radius: 9px;
    background: var(--fc-accent, #2C617A);
    color: #fff;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
}

.caja-boton:hover {
    background: var(--fc-hover, #204B60);
}

.caja-boton:disabled {
    opacity: .55;
    cursor: not-allowed;
}





.caja-error {
    font-size: 12px;
    color: #b91c1c;
}





.caja-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 17px;
    border-radius: 10px;
    background: var(--fc-light, #CDE6EF);
    font-size: 13px;
}

.caja-total strong {
    font-size: 21px;
    font-weight: 800;
}


.caja-tabla {
    width: 100%;
    border-collapse: collapse;
    white-space: nowrap;
    font-size: 13px;
}

.caja-tabla th {
    padding: 13px 15px;
    text-align: left;
    background: var(--fc-light, #CDE6EF);
    font-weight: 700;
}

.caja-tabla td {
    padding: 15px;
    border-bottom: 1px solid #e8eef3;
    color: #334155;
}

.caja-tabla tbody tr:hover {
    background: #f8fafc;
}


.caja-vacio {
    padding: 36px !important;
    text-align: center;
    color: #64748b !important;
}

.caja-paginacion,
.caja-paginacion-botones {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
}

.caja-paginacion {
    justify-content: space-between;
    flex-wrap: wrap;
    margin-top: 20px;
}

.capitalizar {
    text-transform: capitalize;
}

@media (max-width: 1100px) {
    .caja-indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 760px) {
    .caja-columnas {
        grid-template-columns: 1fr;
    }

    .caja-panel {
        padding: 17px;
    }
}

@media (max-width: 480px) {
    .caja-indicadores {
        grid-template-columns: 1fr;
    }

    .caja-boton {
        width: 100%;
    }
}


</style>


<style scoped>
/* FC-CAJA-MEJORADA */

.caja-obligatorio {
    color: #B91C1C;
    font-weight: 800;
}

.caja-confirmacion {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 16px;
    border: 1px solid #A9C9ED;
    border-radius: 14px;
    background: #F4F8FD;
}

.caja-confirmacion > strong {
    color: #111827;
    font-size: 15px;
    font-weight: 800;
}

.caja-confirmacion p {
    color: #4B5563;
    font-size: 13px;
    line-height: 1.6;
    margin: 0;
}

.caja-confirmacion-datos {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 10px;
    padding: 12px;
    border-radius: 10px;
    background: #FFFFFF;
    font-size: 13px;
    color: #374151;
}

.caja-cancelar-cierre {
    padding: 10px 14px;
    border: 1px solid #A9C9ED;
    border-radius: 10px;
    background: #FFFFFF;
    color: #294E82;
    font-weight: 700;
    cursor: pointer;
}

.caja-cancelar-cierre:hover {
    background: #DCEBFA;
}
</style>
