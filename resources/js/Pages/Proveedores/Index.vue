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
    { nombre: 'direccion', etiqueta: 'Dirección', max: 255 },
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

const proveedoresFiltrados = computed(() => {
    const texto = busqueda.value.trim().toLowerCase()

    return props.proveedores.filter(p => {
        const coincide = [
            p.rut, p.razon_social, p.nombre_comercial,
            p.comuna, p.contacto,
        ].some(valor =>
            String(valor ?? '').toLowerCase().includes(texto)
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
                @click="nuevoProveedor"
            >
                + Nuevo proveedor
            </button>
        </template>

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

        <section class="panel">
            <div class="filtros">
                <input
                    v-model="busqueda"
                    placeholder="Buscar por RUT, nombre o comuna..."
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
                            <th>RUT</th>
                            <th>Razón social</th>
                            <th>Tipo</th>
                            <th>Contacto</th>
                            <th>Estado</th>
                            <th v-if="puedeGestionar">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="p in proveedoresFiltrados" :key="p.id">
                            <td>{{ p.rut }}</td>
                            <td>
                                <strong>{{ p.razon_social }}</strong>
                                <small>{{ p.nombre_comercial }}</small>
                            </td>
                            <td>{{ tipos[p.tipo] ?? p.tipo }}</td>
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
                                :colspan="puedeGestionar ? 6 : 5"
                                class="vacio"
                            >
                                No se encontraron proveedores.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div
            v-if="mostrarFormulario && puedeGestionar"
            class="modal-fondo"
            @click.self="!form.processing && cerrarFormulario()"
            @keydown.esc="!form.processing && cerrarFormulario()"
        >
            <section class="modal" role="dialog" aria-modal="true"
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
    font-size: 13px;
}

.indicador strong {
    display: block;
    margin-top: 8px;
    font-size: 28px;
    color: var(--fc-primary);
}

.btn-principal, .btn-secundario {
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 13px;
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
    font-size: 13px;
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
    font-size: 13px;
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
    font-size: 11px;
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
    font-size: 21px;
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
    font-size: 13px;
    font-weight: 600;
}

.campo-completo {
    grid-column: 1 / -1;
}

.error {
    color: #dc2626;
    font-size: 11px;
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
</style>

