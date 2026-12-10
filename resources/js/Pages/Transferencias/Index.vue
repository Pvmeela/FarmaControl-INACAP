<script setup>
import { computed, ref, watch } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

const props = defineProps({
    entorno: String,
    ubicaciones: {
        type: Array,
        default: () => [],
    },
    lotes: {
        type: Array,
        default: () => [],
    },
    transferencias: {
        type: Array,
        default: () => [],
    },
})

const mensajeExito = ref('')
const busqueda = ref('')
const mostrarFormulario = ref(false)

function alternarFormulario() {
    if (form.processing) return

    mostrarFormulario.value = !mostrarFormulario.value

    if (!mostrarFormulario.value) {
        limpiarFormulario()
    }
}

const form = useForm({
    lote_id: '',
    ubicacion_origen_id: '',
    ubicacion_destino_id: '',
    cantidad: '',
    motivo: '',
})

const nombreEntorno = computed(() =>
    props.entorno === 'cesfam'
        ? 'Farmacia Asistencial — CESFAM'
        : 'Farmacia Privada'
)

const loteSeleccionado = computed(() =>
    props.lotes.find(
        lote => Number(lote.id) === Number(form.lote_id)
    )
)

function stockEnUbicacion(id) {
    const stock = loteSeleccionado.value?.stocks?.find(
        item => Number(item.ubicacion_id) === Number(id)
    )

    return Number(stock?.cantidad ?? 0)
}

const origenesDisponibles = computed(() =>
    props.ubicaciones.filter(
        ubicacion => stockEnUbicacion(ubicacion.id) > 0
    )
)

const destinosDisponibles = computed(() =>
    props.ubicaciones.filter(
        ubicacion =>
            Number(ubicacion.id) !==
            Number(form.ubicacion_origen_id)
    )
)

const stockDisponible = computed(() =>
    stockEnUbicacion(form.ubicacion_origen_id)
)

const stockDestino = computed(() =>
    stockEnUbicacion(form.ubicacion_destino_id)
)

const formularioValido = computed(() =>
    Boolean(
        form.lote_id &&
        form.ubicacion_origen_id &&
        form.ubicacion_destino_id &&
        Number(form.ubicacion_origen_id) !==
            Number(form.ubicacion_destino_id) &&
        Number.isInteger(Number(form.cantidad)) &&
        Number(form.cantidad) > 0 &&
        Number(form.cantidad) <= stockDisponible.value &&
        form.motivo.trim().length > 0
    )
)

watch(() => form.lote_id, () => {
    form.ubicacion_origen_id = ''
    form.ubicacion_destino_id = ''
    form.cantidad = ''
})

watch(() => form.ubicacion_origen_id, () => {
    form.ubicacion_destino_id = ''
    form.cantidad = ''
})

const unidadesTransferidas = computed(() =>
    props.transferencias.reduce(
        (total, item) => total + Number(item.cantidad),
        0
    )
)

const transferenciasFiltradas = computed(() => {
    const texto = busqueda.value.trim().toLowerCase()

    return props.transferencias.filter(item => {
        const contenido = [
            item.codigo_interno,
            item.lote?.codigo_interno,
            item.lote?.medicamento?.nombre,
            item.lote?.medicamento?.codigo,
            textoPresentacion(item.lote?.medicamento),
            item.lote?.numero_lote,
            item.origen?.codigo,
            item.destino?.codigo,
            item.origen?.nombre,
            item.destino?.nombre,
            item.usuario?.name,
            item.motivo,
        ].join(' ').toLowerCase()

        return contenido.includes(texto)
    })
})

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

function formatearNumero(valor) {
    return Number(valor ?? 0).toLocaleString('es-CL')
}

function formatearFecha(valor) {
    if (!valor) return '—'

    return new Date(valor).toLocaleString('es-CL', {
        timeZone: 'America/Santiago',
        dateStyle: 'short',
        timeStyle: 'short',
    })
}

function registrarTransferencia() {
    if (!formularioValido.value || form.processing) return

    mensajeExito.value = ''

    form.post('/transferencias', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
            mostrarFormulario.value = false
            mensajeExito.value =
                'Transferencia registrada correctamente.'
        },
    })
}

function limpiarFormulario() {
    form.reset()
    form.clearErrors()
    mensajeExito.value = ''
}
</script>

<template>
    <Head title="Transferencias de inventario" />

    <FarmaLayout
        titulo="Transferencias de inventario"
        subtitulo="Gestión de existencias entre ubicaciones internas."
    >
        <div class="modulo">

            <div class="acciones-modulo">
                <button
                    type="button"
                    class="boton-nueva-transferencia"
                    :disabled="form.processing"
                    :aria-expanded="mostrarFormulario"
                    aria-controls="formulario-transferencia"
                    @click="alternarFormulario"
                >
                    <svg
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    >
                        <path d="M5 12h14" />
                        <path v-if="!mostrarFormulario" d="M12 5v14" />
                    </svg>

                    {{ mostrarFormulario
                        ? 'Cancelar transferencia'
                        : 'Nueva transferencia' }}
                </button>
            </div>

            <!-- MENSAJE DE CONFIRMACIÓN -->

            <div
                v-if="mensajeExito"
                class="mensaje-exito"
                role="status"
            >
                {{ mensajeExito }}
            </div>

            <!-- INDICADORES -->

            <section class="indicadores">
                <article class="indicador">
                    <span>Transferencias registradas</span>
                    <strong>
                        {{ formatearNumero(transferencias.length) }}
                    </strong>
                    <small>Historial del entorno actual</small>
                </article>

                <article class="indicador">
                    <span>Unidades transferidas</span>
                    <strong>
                        {{ formatearNumero(unidadesTransferidas) }}
                    </strong>
                    <small>Total acumulado de movimientos</small>
                </article>

                <article class="indicador">
                    <span>Ubicaciones activas</span>
                    <strong>{{ ubicaciones.length }}</strong>
                    <small>{{ nombreEntorno }}</small>
                </article>
            </section>

            <!-- INFORMACIÓN DEL ENTORNO -->

            <section class="panel-informativo">
                <h2>{{ nombreEntorno }}</h2>

                <p>
                    Las transferencias permiten redistribuir
                    medicamentos entre ubicaciones sin modificar
                    el stock total del lote.
                </p>

                <p>
                    No se permiten transferencias entre
                    Farmacia Privada y CESFAM.
                </p>
            </section>

            <!-- FORMULARIO -->

            <section
                v-if="mostrarFormulario"
                id="formulario-transferencia"
                class="tarjeta"
            >
                <header class="tarjeta-encabezado">
                    <h2>Nueva transferencia</h2>
                    <p>
                        Selecciona el lote, origen, destino
                        y cantidad que deseas transferir.
                    </p>
                </header>

                <form
                    class="formulario"
                    @submit.prevent="registrarTransferencia"
                >
                    <div class="campos-grid">

                        <div class="campo campo-completo">
                            <label for="lote">Medicamento y lote *</label>

                            <select
                                id="lote"
                                v-model="form.lote_id"
                                required
                            >
                                <option value="">
                                    Seleccionar medicamento y lote
                                </option>

                                <option
                                    v-for="lote in lotes"
                                    :key="lote.id"
                                    :value="lote.id"
                                >
                                    {{ lote.medicamento?.nombre }}
                                    {{ textoPresentacion(lote.medicamento)
                                        ? ' · ' + textoPresentacion(lote.medicamento)
                                        : '' }}
                                    {{ lote.codigo_interno
                                        ? ' · ' + lote.codigo_interno
                                        : '' }}
                                    — {{ lote.numero_lote }}
                                    ({{ lote.cantidad_disponible }} unidades)
                                </option>
                            </select>

                            <div
                                v-if="loteSeleccionado"
                                class="detalle-medicamento"
                            >
                                <strong>
                                    {{ loteSeleccionado.medicamento?.nombre }}
                                </strong>

                                <span>
                                    {{ textoPresentacion(loteSeleccionado.medicamento) }}
                                </span>

                                <small
                                    v-if="textoContenido(loteSeleccionado.medicamento)"
                                >
                                    Contenido por unidad:
                                    {{ textoContenido(loteSeleccionado.medicamento) }}.
                                    Las transferencias se realizan por unidades.
                                </small>
                            </div>

                            <small v-if="!lotes.length">
                                No existen lotes disponibles para transferir.
                            </small>
                        </div>

                        <!-- STOCK POR UBICACIÓN -->

                        <div
                            v-if="loteSeleccionado"
                            class="campo-completo"
                        >
                            <h3 class="titulo-stock">
                                Existencias actuales del lote
                            </h3>

                            <div class="stock-grid">
                                <article
                                    v-for="ubicacion in ubicaciones"
                                    :key="ubicacion.id"
                                    class="stock-ubicacion"
                                >
                                    <span>{{ ubicacion.nombre }}</span>

                                    <strong>
                                        {{
                                            formatearNumero(
                                                stockEnUbicacion(ubicacion.id)
                                            )
                                        }}
                                    </strong>

                                    <small>Unidades disponibles</small>
                                </article>
                            </div>
                        </div>

                        <div class="campo">
                            <label for="origen">
                                Ubicación de origen *
                            </label>

                            <select
                                id="origen"
                                v-model="form.ubicacion_origen_id"
                                :disabled="!form.lote_id"
                                required
                            >
                                <option value="">
                                    Seleccionar origen
                                </option>

                                <option
                                    v-for="ubicacion in origenesDisponibles"
                                    :key="ubicacion.id"
                                    :value="ubicacion.id"
                                >
                                    {{ ubicacion.nombre }}
                                    ({{ stockEnUbicacion(ubicacion.id) }} disponibles)
                                </option>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="destino">
                                Ubicación de destino *
                            </label>

                            <select
                                id="destino"
                                v-model="form.ubicacion_destino_id"
                                :disabled="!form.ubicacion_origen_id"
                                required
                            >
                                <option value="">
                                    Seleccionar destino
                                </option>

                                <option
                                    v-for="ubicacion in destinosDisponibles"
                                    :key="ubicacion.id"
                                    :value="ubicacion.id"
                                >
                                    {{ ubicacion.nombre }}
                                </option>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="cantidad">
                                Cantidad a transferir *
                            </label>

                            <input
                                id="cantidad"
                                v-model.number="form.cantidad"
                                type="number"
                                min="1"
                                step="1"
                                :max="stockDisponible"
                                :disabled="!form.ubicacion_origen_id"
                                required
                            />

                            <small>
                                Stock disponible:
                                {{ formatearNumero(stockDisponible) }}
                                unidades.
                            </small>
                        </div>

                        <div class="campo campo-completo">
                            <label for="motivo">
                                Motivo de la transferencia *
                            </label>

                            <textarea
                                id="motivo"
                                v-model="form.motivo"
                                maxlength="255"
                                placeholder="Ejemplo: Reposición de vitrina"
                                required
                            ></textarea>
                        </div>

                        <!-- PREVISUALIZACIÓN -->

                        <div
                            v-if="formularioValido"
                            class="previsualizacion campo-completo"
                        >
                            <h3>Resultado de la transferencia</h3>

                            <p>
                                Stock de origen:
                                {{ stockDisponible }}
                                →
                                {{ stockDisponible - Number(form.cantidad) }}
                            </p>

                            <p>
                                Stock de destino:
                                {{ stockDestino }}
                                →
                                {{ stockDestino + Number(form.cantidad) }}
                            </p>

                            <small>
                                El stock total del lote no cambiará.
                            </small>
                        </div>

                        <!-- ERRORES DEL SERVIDOR -->

                        <div
                            v-if="Object.keys(form.errors).length"
                            class="errores campo-completo"
                            role="alert"
                        >
                            <p
                                v-for="(error, campo) in form.errors"
                                :key="campo"
                            >
                                {{ error }}
                            </p>
                        </div>

                    </div>

                    <div class="acciones">
                        <button
                            type="button"
                            class="boton-secundario"
                            :disabled="form.processing"
                            @click="limpiarFormulario"
                        >
                            Limpiar
                        </button>

                        <button
                            type="submit"
                            class="boton-principal"
                            :disabled="
                                !formularioValido || form.processing
                            "
                        >
                            {{
                                form.processing
                                    ? 'Registrando...'
                                    : 'Registrar transferencia'
                            }}
                        </button>
                    </div>
                </form>
            </section>

            <!-- HISTORIAL -->

            <section class="tarjeta">
                <header class="tarjeta-encabezado">
                    <h2>Historial de transferencias</h2>

                    <p>
                        Consulta los movimientos internos registrados.
                    </p>
                </header>

                <div class="filtros">
                    <input
                        v-model="busqueda"
                        type="search"
                        aria-label="Buscar transferencias"
                        placeholder="Buscar código, medicamento, lote..."
                    />
                </div>

                <div class="tabla-contenedor">
                    <table>
                        <thead>
                            <tr>
                            <th>Código</th>
                                <th>Fecha</th>
                                <th>Medicamento / Lote</th>
                                <th>Origen</th>
                                <th>Destino</th>
                                <th>Cantidad</th>
                                <th>Variación de stock</th>
                                <th>Responsable</th>
                                <th>Motivo</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="item in transferenciasFiltradas"
                                :key="item.id"
                            >
                            <td>
                                <span class="codigo-interno">
                                    {{ item.codigo_interno }}
                                </span>
                            </td>
                                <td>
                                    {{ formatearFecha(item.created_at) }}
                                </td>

                                <td>
                                    <strong>
                                        {{ item.lote?.medicamento?.nombre }}
                                <small
                                    v-if="textoPresentacion(item.lote?.medicamento)"
                                    class="contenido-medicamento"
                                >
                                    {{ textoPresentacion(item.lote?.medicamento) }}
                                </small>
                                    </strong>

                                    <small>
                                        {{ item.lote?.numero_lote }}
                                    </small>
                                </td>

                                <td>{{ item.origen?.nombre }}</td>
                                <td>{{ item.destino?.nombre }}</td>

                                <td>
                                    <span class="etiqueta-cantidad">
                                        {{ formatearNumero(item.cantidad) }}
                                    </span>
                                </td>

                                <td>
                                    <small>
                                        Origen:
                                        {{ item.stock_origen_anterior }}
                                        →
                                        {{ item.stock_origen_posterior }}
                                    </small>

                                    <small>
                                        Destino:
                                        {{ item.stock_destino_anterior }}
                                        →
                                        {{ item.stock_destino_posterior }}
                                    </small>
                                </td>

                                <td>{{ item.usuario?.name }}</td>
                                <td>{{ item.motivo }}</td>
                            </tr>

                            <tr v-if="!transferenciasFiltradas.length">
                                <td colspan="9" class="sin-resultados">
                                    No se encontraron transferencias.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="tabla-inferior">
                    Mostrando {{ transferenciasFiltradas.length }}
                    de {{ transferencias.length }} transferencias.
                </footer>
            </section>

        </div>
    </FarmaLayout>
</template>

<style scoped>
.modulo {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
}

.indicadores {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.indicador,
.tarjeta {
    background: white;
    border: 1px solid var(--fc-border, #e2e8f0);
    border-radius: 14px;
    box-shadow: 0 3px 15px rgba(15, 23, 42, 0.03);
    min-width: 0;
}

.indicador {
    padding: 21px;
}

.indicador span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
    font-weight: 600;
}

.indicador strong {
    display: block;
    font-size: calc(34px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
    margin: 10px 0;
}

small {
    display: block;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748b;
    line-height: 1.6;
}

.panel-informativo {
    padding: 24px;
    border-radius: 14px;
    background: linear-gradient(
        115deg,
        var(--fc-primary),
        var(--fc-accent)
    );
    color: white;
}

.panel-informativo h2 {
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin-bottom: 10px;
}

.panel-informativo p {
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

.tarjeta {
    overflow: hidden;
}

.tarjeta-encabezado {
    padding: 22px;
    border-bottom: 1px solid #edf0f5;
}

.tarjeta-encabezado h2 {
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
}

.tarjeta-encabezado p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748b;
    margin-top: 6px;
}

.formulario {
    padding: 24px;
}

.campos-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.campo {
    min-width: 0;
}

.campo-completo {
    grid-column: 1 / -1;
}

.campo label {
    display: block;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    color: #475569;
    margin-bottom: 8px;
}

input,
select,
textarea {
    width: 100%;
    min-height: 43px;
    padding: 11px 13px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: white;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
    outline: none;
}

input:focus,
select:focus,
textarea:focus {
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

input:disabled,
select:disabled {
    background: #f1f5f9;
    cursor: not-allowed;
}

textarea {
    min-height: 90px;
    resize: vertical;
}

.campo small {
    margin-top: 7px;
}

.titulo-stock {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
    margin-bottom: 12px;
}

.stock-grid {
    display: grid;
    grid-template-columns: repeat(
        auto-fit,
        minmax(160px, 1fr)
    );
    gap: 12px;
}

.stock-ubicacion {
    padding: 18px;
    border-radius: 10px;
    background: var(--fc-light, #f1f5f9);
    color: var(--fc-primary);
}

.stock-ubicacion span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.stock-ubicacion strong {
    display: block;
    font-size: calc(26px * var(--fc-font-scale, 1));
    margin: 8px 0;
}

.previsualizacion {
    padding: 18px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.9;
}

.previsualizacion h3 {
    font-weight: 700;
    margin-bottom: 8px;
}

.acciones {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 24px;
}

button {
    padding: 12px 18px;
    border-radius: 9px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
}

.boton-principal {
    background: var(--fc-accent);
    color: white;
}

.boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
}

.boton-secundario {
    background: white;
    color: #475569;
    border: 1px solid #e2e8f0;
}

button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.mensaje-exito {
    padding: 16px;
    border: 1px solid #bbf7d0;
    border-radius: 10px;
    background: #ecfdf5;
    color: #166534;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.errores {
    padding: 16px;
    border-radius: 10px;
    background: #fef2f2;
    color: #b91c1c;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.filtros {
    padding: 18px 22px;
}

.filtros input {
    max-width: 450px;
}

.tabla-contenedor {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

th {
    padding: 14px;
    background: #f8fafc;
    color: #64748b;
    font-weight: 600;
    white-space: nowrap;
}

td {
    padding: 15px 14px;
    border-bottom: 1px solid #edf0f5;
    color: #334155;
    vertical-align: middle;
}

td strong {
    display: block;
}

td small {
    white-space: nowrap;
}

.etiqueta-cantidad {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-weight: 700;
}

.sin-resultados {
    padding: 35px;
    text-align: center;
    color: #64748b;
}

.tabla-inferior {
    padding: 16px 22px;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

@media (max-width: 700px) {
    .indicadores,
    .campos-grid {
        grid-template-columns: 1fr;
    }

    .formulario,
    .tarjeta-encabezado {
        padding: 16px;
    }
}

/* FC-TRANSFERENCIAS-COMPACTO */

.modulo {
    container-type: inline-size;
    gap: 16px;
    font-family: var(--fc-font, 'Lato', sans-serif);
    color: #1E293B;
}

.acciones-modulo {
    display: flex;
    justify-content: flex-end;
}

.boton-nueva-transferencia {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 17px;
    border: 0;
    border-radius: 8px;
    background: var(--fc-accent);
    color: #FFFFFF;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    cursor: pointer;
    transition: background .2s;
}

.boton-nueva-transferencia:hover {
    background: var(--fc-hover);
}

.boton-nueva-transferencia:disabled {
    opacity: .6;
    cursor: not-allowed;
}

/* INDICADORES */

.indicadores {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.indicador {
    min-height: 108px;
    padding: 15px 17px;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    background: #FFFFFF;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.indicador span {
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.indicador strong {
    color: var(--fc-primary);
    font-size: calc(30px * var(--fc-font-scale, 1));
    line-height: 1.2;
    margin: 7px 0;
}

.indicador small {
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* PANEL INFORMATIVO */

.panel-informativo {
    padding: 15px 18px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.panel-informativo::before,
.panel-informativo::after {
    display: none;
    content: none;
}

.panel-informativo h2 {
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin-bottom: 6px;
}

.panel-informativo p {
    color: #526174;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

/* TARJETAS */

.tarjeta {
    background: #FFFFFF;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.tarjeta-encabezado {
    padding: 15px 18px;
    border-color: var(--fc-border);
}

.tarjeta-encabezado h2 {
    color: var(--fc-primary);
    font-size: calc(16px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tarjeta-encabezado p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #64748B;
    margin-top: 4px;
}

/* FORMULARIO */

.formulario {
    padding: 18px;
}

.campos-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.campo-completo {
    grid-column: 1 / -1;
}

.campo label {
    color: #334155;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    margin-bottom: 6px;
}

.campo input,
.campo select,
.campo textarea {
    min-height: 40px;
    padding: 10px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    background: #FFFFFF;
}

.campo textarea {
    min-height: 76px;
}

.campo input:focus,
.campo select:focus,
.campo textarea:focus {
    outline: 2px solid var(--fc-light);
    border-color: var(--fc-accent);
}

.campo small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.detalle-medicamento {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 12px 14px;
    margin-top: 8px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-background);
}

.detalle-medicamento strong {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.detalle-medicamento span,
.detalle-medicamento small {
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* STOCK POR UBICACIONES */

.titulo-stock {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin-bottom: 10px;
}

.stock-grid {
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px;
}

.stock-ubicacion {
    padding: 13px 15px;
    background: var(--fc-background);
    border: 1px solid var(--fc-border);
    border-radius: 9px;
}

.stock-ubicacion span {
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.stock-ubicacion strong {
    color: var(--fc-primary);
    font-size: calc(27px * var(--fc-font-scale, 1));
}

.stock-ubicacion small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748B;
}

/* BOTONES */

.boton-principal {
    background: var(--fc-accent);
    color: #FFFFFF;
    border-radius: 7px;
    padding: 10px 15px;
}

.boton-principal:hover:not(:disabled) {
    background: var(--fc-hover);
}

.boton-secundario {
    background: #FFFFFF;
    color: var(--fc-primary);
    border-color: var(--fc-border);
    border-radius: 7px;
    padding: 10px 15px;
}

/* HISTORIAL */

.tabla {
    min-width: 1050px;
}

.tabla th,
.tabla td {
    padding: 11px 10px;
    border-color: var(--fc-border);
}

.tabla th {
    background: var(--fc-background);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tabla td {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.tabla tbody tr:hover {
    background: var(--fc-light);
}

.codigo-interno {
    display: inline-block;
    padding: 5px 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border-radius: 5px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.contenido-medicamento {
    display: block;
    margin-top: 4px;
    color: var(--fc-accent);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    line-height: 1.5;
}

input[type="search"] {
    border-color: var(--fc-border);
    border-radius: 7px;
    min-height: 40px;
}

/* RESPONSIVE */

@container (max-width: 650px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .campos-grid {
        grid-template-columns: 1fr;
    }

    .formulario,
    .tarjeta-encabezado,
    .panel-informativo {
        padding: 13px;
    }

    .boton-nueva-transferencia {
        width: 100%;
    }
}

@container (max-width: 350px) {
    .indicadores {
        grid-template-columns: 1fr;
    }
}

</style>
