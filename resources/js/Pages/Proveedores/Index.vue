<script setup>
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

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
    <FarmaLayout :ocultar-encabezado="true" v-slot="{ modulos }"
        titulo="Proveedores"
        subtitulo="Administración de proveedores y abastecimiento farmacéutico."
    >

<div class="proveedores-modulo">
<EncabezadoModulo
    titulo="Proveedores"
    descripcion="Administra los proveedores vinculados al abastecimiento farmacéutico. Permite registrar sus antecedentes comerciales, datos de contacto y estado de disponibilidad para facilitar la gestión de las compras."
    icono="M3 5h12v12H3zM15 9h4l3 4v4h-7M7 17v3M18 17v3"
    seccion="Compras y abastecimiento"
    :modulos="modulos"
    :rutas="['/proveedores', '/ordenes-compra']"
>
    <button
                v-if="puedeGestionar"
                class="btn-principal boton-registro"
                @click="mostrarFormulario
                    ? cerrarFormulario()
                    : nuevoProveedor()"
                :disabled="form.processing"
                :aria-expanded="mostrarFormulario"
            >
                {{ mostrarFormulario ? '− Cerrar formulario' : '+ Registrar proveedor' }}
            </button>
</EncabezadoModulo>

<div class="resumen">
            <article class="indicador indicador-total">
                <div class="indicador-superior">
                    <span>Total de proveedores</span>
                    <div class="indicador-icono">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/>
                            <circle cx="7" cy="18" r="2"/>
                            <circle cx="18" cy="18" r="2"/>
                        </svg>
                    </div>
                </div>
                <strong>{{ proveedores.length }}</strong>
                <small>Proveedores registrados</small>
            </article>

            <article class="indicador indicador-activo">
                <div class="indicador-superior">
                    <span>Proveedores activos</span>
                    <div class="indicador-icono">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="m8 12 3 3 5-6"/>
                        </svg>
                    </div>
                </div>
                <strong>{{ activos }}</strong>
                <small>Con estado activo en el sistema</small>
            </article>

            <article class="indicador indicador-inactivo">
                <div class="indicador-superior">
                    <span>Proveedores inactivos</span>
                    <div class="indicador-icono">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M8 12h8"/>
                        </svg>
                    </div>
                </div>
                <strong>{{ proveedores.length - activos }}</strong>
                <small>Con estado inactivo en el sistema</small>
            </article>
        </div>

        <div class="proveedores-info">
            <div class="info-icono">
                <svg viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v6M12 7h.01"/>
                </svg>
            </div>
            <div>
                <strong>Gestión de abastecimiento</strong>
                <p>
                    Mantén actualizados los antecedentes comerciales,
                    datos de contacto y autorizaciones sanitarias
                    de los proveedores registrados.
                </p>
            </div>
        </div>

<div class="fc-registro-integrado">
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
                        <template v-for="(campo, indice) in campos" :key="campo.nombre">

                            <h3 v-if="indice === 0" class="titulo-seccion">
                                <svg viewBox="0 0 24 24">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path d="M7 9h4M7 13h10M15 9h2"/>
                                </svg>
                                Antecedentes comerciales
                            </h3>

                            <h3 v-if="indice === 3" class="titulo-seccion">
                                <svg viewBox="0 0 24 24">
                                    <path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/>
                                    <circle cx="12" cy="10" r="2.5"/>
                                </svg>
                                Dirección y ubicación
                            </h3>

                            <h3 v-if="indice === 7" class="titulo-seccion">
                                <svg viewBox="0 0 24 24">
                                    <circle cx="12" cy="7" r="4"/>
                                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                                </svg>
                                Información de contacto
                            </h3>

                            <h3 v-if="indice === 10" class="titulo-seccion">
                                <svg viewBox="0 0 24 24">
                                    <path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6z"/>
                                    <path d="m8 12 3 3 5-6"/>
                                </svg>
                                Información sanitaria y clasificación
                            </h3>

                            <label>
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
                        </template>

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

                        <h3 class="titulo-seccion">
                            <svg viewBox="0 0 24 24">
                                <path d="M5 3h14v18H5zM8 8h8M8 12h8M8 16h5"/>
                            </svg>
                            Información adicional
                        </h3>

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
</div>

        <div v-if="page.props.flash?.success" class="mensaje">
            {{ page.props.flash.success }}
        </div>

        <section class="panel">
            <div class="listado-encabezado">
                <div class="listado-icono">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M7 8h10M7 12h10M7 16h10"/>
                    </svg>
                </div>
                <div>
                    <h2>Listado de proveedores</h2>
                    <p>Consulta y administra los proveedores registrados.</p>
                </div>
                <span class="total-registros">
                    {{ proveedoresFiltrados.length }} registros
                </span>
            </div>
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

    </div>
    </FarmaLayout>
</template>

<style scoped>
.proveedores-modulo {
    width: 100%;
    min-width: 0;
    font-family: var(--fc-font, Lato, sans-serif);
    color: var(--fc-text);
}

.proveedores-modulo svg {
    width: 21px;
    height: 21px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* Indicadores */

.resumen {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin: 20px 0 16px;
}

.indicador {
    --estado-color: var(--fc-primary);
    --estado-fondo: var(--fc-light);
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
    min-height: 130px;
    padding: 16px 18px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    box-shadow: 0 3px 12px #243b5308;
}

.indicador-activo {
    --estado-color: #166534;
    --estado-fondo: #E7F5E9;
}

.indicador-inactivo {
    --estado-color: #64748B;
    --estado-fondo: #F1F5F9;
}

.indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.indicador-superior span {
    color: var(--fc-muted);
    font-size: var(--fc-font-sm);
    font-weight: 600;
}

.indicador-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    background: var(--estado-fondo);
    color: var(--estado-color);
    border-radius: 8px;
}

.indicador strong {
    color: var(--estado-color);
    font-size: calc(30px * var(--fc-font-scale, 1));
    font-weight: 700;
    line-height: 1.2;
}

.indicador small {
    color: var(--fc-muted);
    font-size: var(--fc-font-xs);
    line-height: 1.5;
}

/* Banner informativo */

.proveedores-info {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 15px 18px;
    margin-bottom: 20px;
    background: linear-gradient(110deg, var(--fc-light), white);
    border: 1px solid var(--fc-border);
    border-left: 3px solid var(--fc-accent);
    border-radius: 8px;
}

.info-icono,
.listado-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: var(--fc-primary);
}

.proveedores-info strong {
    color: var(--fc-primary);
    font-size: var(--fc-font-base);
    font-weight: 700;
}

.proveedores-info p {
    margin: 4px 0 0;
    color: var(--fc-muted);
    font-size: var(--fc-font-sm);
    line-height: 1.6;
}

/* Botones */

.btn-principal,
.btn-secundario {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: 10px 16px;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    font-size: var(--fc-font-sm);
    font-weight: 700;
    cursor: pointer;
}

.btn-principal {
    background: var(--fc-accent);
    border-color: var(--fc-accent);
    color: white;
}

.btn-principal:hover:not(:disabled) {
    background: var(--fc-hover);
}

.btn-secundario {
    background: white;
    color: var(--fc-primary);
}

.btn-secundario:hover:not(:disabled) {
    background: var(--fc-light);
}

.proveedores-modulo .boton-registro {
    width: auto !important;
    min-width: 190px;
    max-width: 100%;
    min-height: 44px;
    align-self: flex-end;
    margin-left: auto;
}

button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

button:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

/* Formulario integrado */

.formulario-contenedor {
    width: 100%;
    min-width: 0;
    margin-bottom: 20px;
}

.formulario-integrado {
    width: 100%;
    min-width: 0;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    overflow: hidden;
    box-sizing: border-box;
}

.modal-encabezado,
.listado-encabezado {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 22px;
    background: linear-gradient(110deg, var(--fc-light), white);
    border-bottom: 1px solid var(--fc-border);
}

.modal-encabezado {
    justify-content: space-between;
}

.modal-encabezado h2,
.listado-encabezado h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: var(--fc-font-lg);
    font-weight: 800;
}

.modal-encabezado button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: white;
    color: var(--fc-primary);
}

.formulario-integrado form {
    padding: 20px;
}

.formulario {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 235px), 1fr));
    gap: 16px;
}

.titulo-seccion {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 8px 0 0;
    padding: 12px 15px;
    background: linear-gradient(105deg, var(--fc-light), white);
    border: 1px solid var(--fc-border);
    border-left: 3px solid var(--fc-accent);
    border-radius: 6px;
    color: var(--fc-primary);
    font-size: var(--fc-font-base);
    font-weight: 700;
}

.titulo-seccion:first-child {
    margin-top: 0;
}

.titulo-seccion svg {
    flex-shrink: 0;
}

.formulario label {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
    color: var(--fc-text);
    font-size: var(--fc-font-sm);
    font-weight: 600;
}

.campo-completo {
    grid-column: 1 / -1;
}

input,
select,
textarea {
    width: 100%;
    min-width: 0;
    padding: 10px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 5px;
    background: white;
    color: var(--fc-text);
    font-family: inherit;
    font-size: var(--fc-font-sm);
    font-weight: 400;
    box-sizing: border-box;
}

input,
select {
    min-height: 42px;
}

textarea {
    min-height: 85px;
    resize: vertical;
}

input:focus,
select:focus,
textarea:focus {
    outline: none;
    border-color: var(--fc-accent);
    box-shadow: 0 0 0 3px var(--fc-light);
}

.error {
    color: #B91C1C;
    font-size: var(--fc-font-xs);
}

.modal-pie {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
    padding-top: 18px;
    border-top: 1px solid var(--fc-border);
}

/* Listado */

.panel {
    min-width: 0;
    width: 100%;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    box-shadow: 0 3px 12px #243b5308;
    overflow: hidden;
    box-sizing: border-box;
}

.listado-encabezado {
    flex-wrap: wrap;
}

.listado-encabezado p {
    margin: 4px 0 0;
    color: var(--fc-muted);
    font-size: var(--fc-font-xs);
}

.total-registros {
    margin-left: auto;
    padding: 6px 10px;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: white;
    color: var(--fc-primary);
    font-size: var(--fc-font-xs);
    font-weight: 700;
}

.filtros {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    padding: 18px;
}

.filtros input {
    flex: 1;
    min-width: min(100%, 220px);
}

.filtros select {
    width: auto;
    min-width: 170px;
}

.tabla-contenedor {
    min-width: 0;
    max-width: 100%;
    margin: 0 18px 18px;
    overflow-x: auto;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
}

table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
    font-size: var(--fc-font-sm);
}

th,
td {
    padding: 13px 14px;
    text-align: left;
    vertical-align: middle;
    border-bottom: 1px solid var(--fc-border);
}

th {
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: var(--fc-font-xs);
    font-weight: 700;
    white-space: nowrap;
}

tbody tr:hover {
    background: var(--fc-background);
}

tbody tr:last-child td {
    border-bottom: 0;
}

td strong {
    font-weight: 700;
}

td small {
    display: block;
    margin-top: 4px;
    color: var(--fc-muted);
    font-size: var(--fc-font-xs);
}

.codigo-proveedor {
    display: inline-block;
    padding: 5px 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
    border-radius: 5px;
    font-size: var(--fc-font-xs);
    font-weight: 700;
    white-space: nowrap;
}

.rut-proveedor {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.ubicacion-proveedor {
    min-width: 160px;
    max-width: 240px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.estado {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: var(--fc-font-xs);
    font-weight: 700;
}

.activo {
    background: #E7F5E9;
    color: #166534;
}

.inactivo {
    background: #F1F5F9;
    color: #64748B;
}

.acciones {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.acciones button {
    min-height: 32px;
    padding: 6px 10px;
    font-size: var(--fc-font-xs);
}

.vacio {
    padding: 35px;
    text-align: center;
    color: var(--fc-muted);
}

.mensaje {
    padding: 14px 18px;
    margin-bottom: 16px;
    border: 1px solid #BBF7D0;
    border-radius: 8px;
    background: #F0FDF4;
    color: #166534;
}

/* Responsive */

@media (max-width: 900px) {
    .resumen {
        grid-template-columns:
            repeat(auto-fit, minmax(min(100%, 170px), 1fr));
    }
}

@media (max-width: 600px) {
    .formulario {
        grid-template-columns: 1fr;
    }

    .formulario-integrado form {
        padding: 14px;
    }

    .resumen {
        gap: 10px;
    }

    .indicador {
        padding: 13px;
    }

    .filtros select {
        width: 100%;
    }

    .total-registros {
        margin-left: 0;
    }

    .tabla-contenedor {
        margin: 0 12px 12px;
    }

    .modal-pie button {
        flex: 1;
    }
}
</style>
