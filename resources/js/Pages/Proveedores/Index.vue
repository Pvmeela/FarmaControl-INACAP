<script setup>
import { computed, ref } from 'vue'
import { useForm, usePage, router } from '@inertiajs/vue3'
import FarmaLayout from '../../Layouts/FarmaLayout.vue'

const props = defineProps({
    proveedores: { type: Array, default: () => [] },
})

const page = usePage()
const busqueda = ref('')
const filtroEstado = ref('todos')
const mostrarFormulario = ref(false)
const editando = ref(null)
const cambiandoEstado = ref(null)

const puedeGestionar = computed(() =>
    ['Administrador', 'Quimico Farmaceutico']
        .includes(page.props.auth?.user?.rol)
)

const tipos = {
    laboratorio: 'Laboratorio',
    drogueria: 'Droguería',
    distribuidor: 'Distribuidor',
    cenabast: 'CENABAST',
    otro: 'Otro',
}

const campos = [
    { nombre: 'rut', etiqueta: 'RUT', requerido: true, max: 12 },
    { nombre: 'razon_social', etiqueta: 'Razón social', requerido: true, max: 200 },
    { nombre: 'nombre_comercial', etiqueta: 'Nombre comercial', max: 150 },
    { nombre: 'direccion', etiqueta: 'Calle o avenida', max: 255 },
    { nombre: 'numero_direccion', etiqueta: 'Número', max: 20 },
    { nombre: 'complemento_direccion', etiqueta: 'Oficina, local o departamento', max: 100 },
    { nombre: 'comuna', etiqueta: 'Comuna', max: 100 },
    { nombre: 'telefono', etiqueta: 'Teléfono', max: 30 },
    { nombre: 'email', etiqueta: 'Correo electrónico', tipo: 'email', max: 255 },
    { nombre: 'contacto', etiqueta: 'Persona de contacto', max: 150 },
    { nombre: 'autorizacion_sanitaria', etiqueta: 'Autorización sanitaria', max: 100 },
]

const form = useForm({
    rut: '',
    razon_social: '',
    nombre_comercial: '',
    direccion: '',
    numero_direccion: '',
    complemento_direccion: '',
    comuna: '',
    telefono: '',
    email: '',
    contacto: '',
    tipo: 'distribuidor',
    autorizacion_sanitaria: '',
    observaciones: '',
})

const activos = computed(() =>
    props.proveedores.filter(p => p.activo).length
)

function normalizar(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function rutSinFormato(valor) {
    return String(valor ?? '')
        .replace(/[.\s-]/g, '')
        .toUpperCase()
}

function formatearRut(valor) {
    const limpio = rutSinFormato(valor)

    if (limpio.length < 2) return limpio

    const cuerpo = limpio.slice(0, -1)
    const digito = limpio.slice(-1)

    return cuerpo.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
        + '-' + digito
}

function direccionCompleta(proveedor) {
    const calle = [
        proveedor.direccion,
        proveedor.numero_direccion,
    ].filter(Boolean).join(' ')

    return [
        calle,
        proveedor.complemento_direccion,
        proveedor.comuna,
    ].filter(Boolean).join(', ') || '—'
}

const proveedoresFiltrados = computed(() => {
    const texto = normalizar(busqueda.value)

    return props.proveedores.filter(p => {
        const coincide = [
            p.codigo_interno,
            p.rut,
            formatearRut(p.rut),
            rutSinFormato(p.rut),
            p.razon_social,
            p.nombre_comercial,
            p.comuna,
            p.direccion,
            p.numero_direccion,
            p.complemento_direccion,
            direccionCompleta(p),
            p.contacto,
            p.email,
            tipos[p.tipo],
        ].some(valor =>
            normalizar(valor).includes(texto)
        )

        const estado = filtroEstado.value === 'todos'
            || (filtroEstado.value === 'activos' && p.activo)
            || (filtroEstado.value === 'inactivos' && !p.activo)

        return coincide && estado
    })
})

function nuevoProveedor() {
    editando.value = null
    form.reset()
    form.clearErrors()
    mostrarFormulario.value = true
}

function editarProveedor(proveedor) {
    editando.value = proveedor.id

    Object.keys(form.data()).forEach(campo => {
        form[campo] = proveedor[campo] ?? ''
    })

    form.clearErrors()
    mostrarFormulario.value = true
}

function cerrarFormulario() {
    mostrarFormulario.value = false
    editando.value = null
    form.reset()
    form.clearErrors()
}

function guardar() {
    const opciones = {
        preserveScroll: true,
        onSuccess: cerrarFormulario,
    }

    if (editando.value) {
        form.put(`/proveedores/${editando.value}`, opciones)
    } else {
        form.post('/proveedores', opciones)
    }
}

function cambiarEstado(proveedor) {
    const accion = proveedor.activo ? 'desactivar' : 'activar'

    if (!confirm(`¿Deseas ${accion} este proveedor?`)) return

    cambiandoEstado.value = proveedor.id

    router.patch(`/proveedores/${proveedor.id}/estado`, {}, {
        preserveScroll: true,
        onFinish: () => cambiandoEstado.value = null,
    })
}
</script>

<template>
    <FarmaLayout
        titulo="Proveedores"
        subtitulo="Administración de proveedores y abastecimiento farmacéutico."
    >
        <template #acciones>
            <button
                v-if="puedeGestionar"
                class="btn-principal"
                @click="mostrarFormulario
                    ? cerrarFormulario()
                    : nuevoProveedor()"
                :disabled="form.processing"
                :aria-expanded="mostrarFormulario"
            >
                {{ mostrarFormulario ? '− Cerrar formulario' : '+ Nuevo proveedor' }}
            </button>
        </template>

        <div class="proveedores-info">
            <div>
                <strong>Gestión de abastecimiento</strong>
                <p>
                    Administra los proveedores farmacéuticos
                    asociados a las órdenes de compra.
                </p>
            </div>
        </div>

        <div class="resumen">
            <div class="indicador">
                <span>Total de proveedores</span>
                <strong>{{ proveedores.length }}</strong>
            </div>

            <div class="indicador">
                <span>Proveedores activos</span>
                <strong>{{ activos }}</strong>
            </div>

            <div class="indicador">
                <span>Proveedores inactivos</span>
                <strong>{{ proveedores.length - activos }}</strong>
            </div>
        </div>

        <div v-if="page.props.flash?.success" class="mensaje">
            {{ page.props.flash.success }}
        </div>

        <div
            v-if="mostrarFormulario && puedeGestionar"
            class="formulario-contenedor"
            @keydown.esc="!form.processing && cerrarFormulario()"
        >
            <section class="modal formulario-integrado"
                aria-labelledby="titulo-formulario">

                <div class="modal-encabezado">
                    <h2 id="titulo-formulario">
                        {{ editando ? 'Editar proveedor' : 'Nuevo proveedor' }}
                    </h2>
                    <button
                        type="button"
                        aria-label="Cerrar formulario"
                        :disabled="form.processing"
                        @click="cerrarFormulario"
                    >✕</button>
                </div>

                <form @submit.prevent="guardar">
                    <div class="formulario">
                        <label v-for="campo in campos" :key="campo.nombre">
                            {{ campo.etiqueta }}
                            {{ campo.requerido ? '*' : '' }}

                            <input
                                v-model="form[campo.nombre]"
                                :type="campo.tipo || 'text'"
                                :required="campo.requerido"
                                :maxlength="campo.max"
                                :placeholder="campo.nombre === 'rut'
                                    ? '76.123.456-0'
                                    : ''"
                                @blur="campo.nombre === 'rut'
                                    && (form.rut = formatearRut(form.rut))"
                            />

                            <small class="error" v-if="form.errors[campo.nombre]">
                                {{ form.errors[campo.nombre] }}
                            </small>
                        </label>

                        <label>
                            Tipo de proveedor *
                            <select v-model="form.tipo" required>
                                <option
                                    v-for="(nombre, valor) in tipos"
                                    :key="valor"
                                    :value="valor"
                                >
                                    {{ nombre }}
                                </option>
                            </select>
                            <small class="error">{{ form.errors.tipo }}</small>
                        </label>

                        <label class="campo-completo">
                            Observaciones
                            <textarea
                                v-model="form.observaciones"
                                rows="3"
                                maxlength="2000"
                            ></textarea>
                            <small class="error">
                                {{ form.errors.observaciones }}
                            </small>
                        </label>
                    </div>

                    <div class="modal-pie">
                        <button
                            type="button"
                            class="btn-secundario"
                            :disabled="form.processing"
                            @click="cerrarFormulario"
                        >
                            Cancelar
                        </button>

                        <button
                            type="submit"
                            class="btn-principal"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Guardando...' : 'Guardar proveedor' }}
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <section class="panel">
            <div class="filtros">
                <input
                    v-model="busqueda"
                    placeholder="Buscar código, RUT o proveedor..."
                    aria-label="Buscar proveedor"
                />

                <select v-model="filtroEstado" aria-label="Filtrar estado">
                    <option value="todos">Todos los estados</option>
                    <option value="activos">Activos</option>
                    <option value="inactivos">Inactivos</option>
                </select>
            </div>

            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>RUT</th>
                            <th>Razón social</th>
                            <th>Tipo</th>
                            <th>Ubicación</th>
                            <th>Contacto</th>
                            <th>Estado</th>
                            <th v-if="puedeGestionar">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="p in proveedoresFiltrados" :key="p.id">
                            <td>
                                <span class="codigo-proveedor">
                                    {{ p.codigo_interno }}
                                </span>
                            </td>
                            <td class="rut-proveedor">
                                {{ formatearRut(p.rut) }}
                            </td>
                            <td>
                                <strong>{{ p.razon_social }}</strong>
                                <small>{{ p.nombre_comercial }}</small>
                            </td>
                            <td>{{ tipos[p.tipo] ?? p.tipo }}</td>
                            <td class="ubicacion-proveedor">
                                {{ direccionCompleta(p) }}
                            </td>
                            <td>
                                {{ p.contacto || '—' }}
                                <small>{{ p.telefono }}</small>
                            </td>
                            <td>
                                <span
                                    class="estado"
                                    :class="p.activo ? 'activo' : 'inactivo'"
                                >
                                    {{ p.activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td v-if="puedeGestionar">
                                <div class="acciones">
                                    <button
                                        class="btn-secundario"
                                        @click="editarProveedor(p)"
                                    >
                                        Editar
                                    </button>

                                    <button
                                        class="btn-secundario"
                                        :disabled="cambiandoEstado === p.id"
                                        @click="cambiarEstado(p)"
                                    >
                                        {{ p.activo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!proveedoresFiltrados.length">
                            <td
                                :colspan="puedeGestionar ? 8 : 7"
                                class="vacio"
                            >
                                No se encontraron proveedores.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

    </FarmaLayout>
</template>

<style scoped>
.resumen {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.indicador, .panel {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
}

.indicador span {
    display: block;
    color: #64748b;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.indicador strong {
    display: block;
    margin-top: 8px;
    font-size: calc(28px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
}

.btn-principal, .btn-secundario {
    padding: 10px 16px;
    border-radius: 8px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
}

.btn-principal {
    background: var(--fc-primary);
    color: white;
}

.btn-secundario {
    border: 1px solid #e2e8f0;
    color: var(--fc-primary);
    background: white;
}

.btn-secundario:hover {
    background: var(--fc-light);
}

button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.filtros {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.filtros input {
    flex: 1;
    min-width: 180px;
}

input, select, textarea {
    width: 100%;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 10px 12px;
    background: white;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.filtros select {
    width: auto;
}

.tabla-contenedor {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

th {
    background: var(--fc-light);
    color: var(--fc-primary);
    white-space: nowrap;
}

td small {
    display: block;
    color: #64748b;
    margin-top: 4px;
}

.estado {
    display: inline-block;
    border-radius: 20px;
    padding: 5px 10px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.activo {
    background: #dcfce7;
    color: #166534;
}

.inactivo {
    background: #f1f5f9;
    color: #64748b;
}

.acciones {
    display: flex;
    gap: 6px;
}

.vacio {
    padding: 35px;
    text-align: center;
    color: #64748b;
}

.mensaje {
    background: #dcfce7;
    color: #166534;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 16px;
}

.modal-fondo {
    position: fixed;
    inset: 0;
    z-index: 100;
    background: rgba(15, 23, 42, .55);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal {
    width: 760px;
    max-width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    background: white;
    border-radius: 16px;
    padding: 24px;
}

.modal-encabezado {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.modal-encabezado h2 {
    color: var(--fc-primary);
    font-size: calc(21px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.formulario {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.formulario label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.campo-completo {
    grid-column: 1 / -1;
}

.error {
    color: #dc2626;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.modal-pie {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 24px;
}

@media (max-width: 700px) {
    .resumen, .formulario {
        grid-template-columns: 1fr;
    }
}

/* FC-PROVEEDORES-COMPACTO */

.proveedores-info {
    padding: 15px 18px;
    margin-bottom: 16px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    font-family: 'Lato', sans-serif;
}

.proveedores-info strong {
    color: var(--fc-primary);
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.proveedores-info p {
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    margin: 5px 0 0;
    line-height: 1.6;
}

/* INDICADORES */

.resumen {
    gap: 12px;
    margin-bottom: 16px;
}

.indicador {
    min-height: 105px;
    padding: 15px 17px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.indicador span {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    color: #64748b;
}

.indicador strong {
    color: var(--fc-primary);
    font-size: calc(30px * var(--fc-font-scale, 1));
    line-height: 1.3;
    margin-top: 8px;
}

/* BOTONES */

.btn-principal,
.btn-secundario {
    padding: 10px 14px;
    border-radius: 7px;
    font-family: 'Lato', sans-serif;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.btn-principal {
    background: var(--fc-accent);
    border: 1px solid transparent;
    color: white;
}

.btn-principal:hover:not(:disabled) {
    background: var(--fc-hover);
}

.btn-secundario {
    border-color: var(--fc-border);
    color: var(--fc-primary);
}

.btn-secundario:hover:not(:disabled) {
    background: var(--fc-light);
}

/* PANEL Y BUSCADOR */

.panel {
    padding: 18px;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    background: white;
    min-width: 0;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.filtros {
    gap: 10px;
    margin-bottom: 15px;
}

input,
select,
textarea {
    min-height: 40px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    padding: 9px 12px;
    color: #334155;
    font-family: 'Lato', sans-serif;
    font-size: calc(13px * var(--fc-font-scale, 1));
    box-sizing: border-box;
}

input:focus,
select:focus,
textarea:focus {
    outline: 2px solid var(--fc-light);
    border-color: var(--fc-accent);
}

/* TABLA */

.tabla-contenedor {
    overflow-x: auto;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
}

table {
    min-width: 850px;
    font-family: 'Lato', sans-serif;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

th,
td {
    padding: 11px 12px;
    border-color: var(--fc-border);
    vertical-align: middle;
}

th {
    background: var(--fc-background);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

tbody tr:hover {
    background: var(--fc-background);
}

tbody tr:last-child td {
    border-bottom: 0;
}

td strong {
    color: #334155;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

td small {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.codigo-proveedor {
    display: inline-block;
    padding: 5px 8px;
    border-radius: 5px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    white-space: nowrap;
}

.rut-proveedor {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.estado {
    font-size: calc(11px * var(--fc-font-scale, 1));
    padding: 5px 9px;
    font-weight: 700;
}

.acciones {
    gap: 6px;
    flex-wrap: wrap;
}

.acciones button {
    padding: 7px 10px;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* FORMULARIO INTEGRADO */

.formulario-contenedor {
    margin-bottom: 16px;
}

.formulario-integrado {
    width: 100%;
    max-width: none;
    max-height: none;
    overflow: visible;
    padding: 18px;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    box-sizing: border-box;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.modal-encabezado {
    padding-bottom: 13px;
    margin-bottom: 16px;
    border-bottom: 1px solid var(--fc-border);
}

.modal-encabezado h2 {
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: var(--fc-primary);
}

.modal-encabezado button {
    color: var(--fc-primary);
    background: var(--fc-light);
    border-radius: 6px;
    width: 30px;
    height: 30px;
}

.formulario {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.formulario label {
    min-width: 0;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #334155;
    font-weight: 600;
    gap: 6px;
}

.formulario textarea {
    min-height: 75px;
    resize: vertical;
}

.modal-pie {
    border-top: 1px solid var(--fc-border);
    padding-top: 15px;
    margin-top: 18px;
}

.error {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #b91c1c;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .formulario {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .resumen {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .formulario {
        grid-template-columns: 1fr;
    }

    .panel,
    .formulario-integrado {
        padding: 13px;
    }

    .filtros input,
    .filtros select {
        width: 100%;
    }
}

@media (max-width: 400px) {
    .resumen {
        grid-template-columns: 1fr;
    }
}


/* FC-UBICACION-PROVEEDORES */

.ubicacion-proveedor {
    min-width: 160px;
    max-width: 240px;
    line-height: 1.6;
    color: #475569;
    overflow-wrap: anywhere;
}

table {
    min-width: 1100px;
}

</style>

