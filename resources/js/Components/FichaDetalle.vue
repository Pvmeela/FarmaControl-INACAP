<script setup>
import { ref, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'

const props = defineProps({
    abierto: { type: Boolean, default: false },
    titulo: { type: String, default: 'Detalle del registro' },
    descripcion: { type: String, default: '' },
    codigo: { type: String, default: '' },
    ancho: { type: String, default: '860px' },
})

const emit = defineEmits(['cerrar'])
const dialogo = ref(null)

async function sincronizar() {
    await nextTick()

    if (!dialogo.value) return

    if (props.abierto && !dialogo.value.open) {
        dialogo.value.showModal()
    } else if (!props.abierto && dialogo.value.open) {
        dialogo.value.close()
    }
}

watch(() => props.abierto, sincronizar)
onMounted(sincronizar)

onBeforeUnmount(() => {
    if (dialogo.value?.open) {
        dialogo.value.close()
    }
})

function cerrar() {
    emit('cerrar')
}

function cancelar(evento) {
    evento.preventDefault()
    cerrar()
}
</script>

<template>
    <dialog
        ref="dialogo"
        class="fc-ficha"
        :style="{ '--ficha-ancho': ancho }"
        :aria-label="titulo"
        @cancel="cancelar"
        @click.self="cerrar"
    >
        <article class="fc-ficha-contenedor">
            <header class="fc-ficha-encabezado">
                <div>
                    <span v-if="codigo" class="fc-ficha-codigo">
                        {{ codigo }}
                    </span>

                    <h2>{{ titulo }}</h2>
                    <p v-if="descripcion">{{ descripcion }}</p>
                </div>

                <button type="button"
                    class="fc-ficha-cerrar"
                    aria-label="Cerrar ficha"
                    @click="cerrar">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </header>

            <div class="fc-ficha-cuerpo">
                <slot />
            </div>

            <footer class="fc-ficha-pie">
                <slot name="acciones">
                    <button type="button"
                        class="fc-ficha-boton"
                        @click="cerrar">
                        Cerrar
                    </button>
                </slot>
            </footer>
        </article>
    </dialog>
</template>

<style scoped>
.fc-ficha {
    position: fixed;
    inset: 0;
    margin: auto;
    padding: 0;
    width: min(var(--ficha-ancho), calc(100% - 32px));
    max-height: 90dvh;
    border: 1px solid var(--fc-border);
    border-radius: 16px;
    background: white;
    color: #334155;
    box-shadow: 0 20px 60px #0f172a26;
    overflow: hidden;
}
.fc-ficha::backdrop {
    background: #0f172a66;
    backdrop-filter: blur(3px);
}
.fc-ficha-contenedor {
    display: flex;
    flex-direction: column;
    max-height: 90dvh;
}
.fc-ficha-encabezado {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    padding: 20px 24px !important;
    background: var(--fc-light) !important;
    background-image: none !important;
    border-radius: 17px 17px 0 0 !important;
    color: #111827 !important;
    border-bottom: 1px solid var(--fc-border) !important;
}
.fc-ficha-encabezado h2 {
    margin: 5px 0;
    font-size: 21px;
    color: #111827 !important;
    font-weight: 800 !important;
    text-transform: none !important;
}
.fc-ficha-encabezado p {
    margin: 0;
    font-size: 13px;
    color: #64748b;
}
.fc-ficha-codigo {
    display: inline-block;
    background: white;
    border: 1px solid var(--fc-border);
    color: var(--fc-primary);
    border-radius: 7px;
    padding: 4px 9px;
    font-size: 11px;
    font-weight: 700;
}
.fc-ficha-cerrar {
    flex-shrink: 0;
    width: 34px;
    height: 34px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    color: var(--fc-primary);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.fc-ficha-cerrar svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
}
.fc-ficha-cuerpo {
    overflow-y: auto;
    min-height: 0;
    padding: 24px;
}
.fc-ficha-pie {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 24px;
    border-top: 1px solid var(--fc-border);
    background: var(--fc-background);
}
.fc-ficha-boton {
    padding: 10px 24px;
    border: 0;
    border-radius: 8px;
    background: var(--fc-primary);
    color: white;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
}
.fc-ficha-boton:hover {
    background: var(--fc-hover);
}
@media (max-width: 640px) {
    .fc-ficha-cuerpo {
        padding: 16px;
    }
    .fc-ficha-encabezado {
        padding: 16px;
        background: var(--fc-light) !important;
        background-image: none !important;
        border-radius: 17px 17px 0 0 !important;
        color: #111827 !important;
        border-bottom: 1px solid var(--fc-border) !important;
    }
}
</style>
