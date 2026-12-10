<script setup>
import { computed, ref, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
    titulo: {
        type: String,
        required: true
    },
    descripcion: {
        type: String,
        default: ''
    },
    icono: {
        type: String,
        default: 'M5 3h14v18H5zM8 8h8M8 12h8M8 16h5'
    },
    ancho: {
        type: String,
        default: '900px'
    },
    procesando: {
        type: Boolean,
        default: false
    }
})

const emit = defineEmits(['cerrar'])
const page = usePage()
const entorno = computed(() => page.props.entorno === 'cesfam' ? 'cesfam' : 'privada')
const dialogo = ref(null)

let focoAnterior = null
let overflowAnterior = ''

function cerrar() {
    if (!props.procesando) {
        emit('cerrar')
    }
}

function manejarTeclado(evento) {
    if (evento.key === 'Escape') {
        evento.preventDefault()
        cerrar()
    }

    if (evento.key !== 'Tab' || !dialogo.value) return

    const elementos = Array.from(
        dialogo.value.querySelectorAll(
            'button, input, select, textarea, a[href], [tabindex]'
        )
    ).filter(elemento =>
        !elemento.disabled &&
        elemento.tabIndex >= 0 &&
        elemento.getClientRects().length
    )

    if (!elementos.length) {
        evento.preventDefault()
        dialogo.value.focus()
        return
    }

    const primero = elementos[0]
    const ultimo = elementos[elementos.length - 1]

    if (evento.shiftKey &&
        (document.activeElement === primero ||
         document.activeElement === dialogo.value)) {
        evento.preventDefault()
        ultimo.focus()
    } else if (!evento.shiftKey &&
               document.activeElement === ultimo) {
        evento.preventDefault()
        primero.focus()
    }
}

onMounted(async () => {
    focoAnterior = document.activeElement
    overflowAnterior = document.body.style.overflow
    document.body.style.overflow = 'hidden'

    document.addEventListener('keydown', manejarTeclado)

    await nextTick()
    dialogo.value?.focus()
})

onBeforeUnmount(() => {
    document.body.style.overflow = overflowAnterior
    document.removeEventListener('keydown', manejarTeclado)
    focoAnterior?.focus()
})
</script>

<template>
    <Teleport to="body">
        <div
            class="fc-modal-overlay"
            :data-entorno="entorno"
        >
            <section
                ref="dialogo"
                class="fc-modal"
                role="dialog"
                aria-modal="true"
                :aria-label="titulo"
                :style="{ '--modal-ancho': ancho }"
                tabindex="-1"
            >
                <header class="fc-modal-header">
                    <div class="fc-modal-icono">
                        <svg viewBox="0 0 24 24">
                            <path :d="icono"/>
                        </svg>
                    </div>

                    <div class="fc-modal-titulos">
                        <h2>{{ titulo }}</h2>
                        <p v-if="descripcion">
                            {{ descripcion }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="fc-modal-cerrar"
                        aria-label="Cerrar formulario"
                        :disabled="procesando"
                        @click="cerrar"
                    >
                        <svg viewBox="0 0 24 24">
                            <path d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </header>

                <div class="fc-modal-contenido">
                    <slot/>
                </div>

                <footer
                    v-if="$slots.acciones"
                    class="fc-modal-footer"
                >
                    <slot name="acciones"/>
                </footer>
            </section>
        </div>
    </Teleport>
</template>

<style scoped>
.fc-modal-overlay {
    --fc-primary: #285574;
    --fc-accent: #356B8C;
    --fc-hover: #285574;
    --fc-light: #E2EFF7;
    --fc-border: #D7E6EF;
    --fc-background: #F7FAFC;
    --fc-font-scale: 1.08;

    position: fixed;
    inset: 0;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: rgba(15, 23, 42, .48);
    backdrop-filter: blur(3px);
    font-family: Lato, sans-serif;
    box-sizing: border-box;
}

.fc-modal-overlay[data-entorno="cesfam"] {
    --fc-primary: #315F39;
    --fc-accent: #427549;
    --fc-hover: #315F39;
    --fc-light: #E4FDE1;
    --fc-border: #DCEBDD;
    --fc-background: #F7FBF6;
}

.fc-modal {
    display: flex;
    flex-direction: column;
    width: min(100%, var(--modal-ancho));
    max-height: 90dvh;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 24px 80px #0f172a40;
    outline: none;
    animation: fc-modal-entrada .18s ease-out;
}

.fc-modal-header {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px 24px;
    background: var(--fc-light);
    border-bottom: 1px solid var(--fc-border);
    flex-shrink: 0;
}

.fc-modal-icono {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    color: var(--fc-primary);
}

.fc-modal-icono svg,
.fc-modal-cerrar svg {
    width: 24px;
    height: 24px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-modal-titulos {
    flex: 1;
    min-width: 0;
}

.fc-modal-titulos h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: 21px;
    font-weight: 700;
}

.fc-modal-titulos p {
    margin: 5px 0 0;
    color: #64748b;
    font-size: 13px;
    line-height: 1.5;
}

.fc-modal-cerrar {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: white;
    color: var(--fc-primary);
    cursor: pointer;
}

.fc-modal-cerrar:hover {
    background: var(--fc-border);
}

.fc-modal-cerrar:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.fc-modal-contenido {
    overflow-y: auto;
    min-height: 0;
    flex: 1;
    overscroll-behavior: contain;
    scrollbar-width: thin;
}

.fc-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    padding: 16px 24px;
    border-top: 1px solid var(--fc-border);
    background: var(--fc-background);
    flex-shrink: 0;
}

@keyframes fc-modal-entrada {
    from {
        opacity: 0;
        transform: translateY(10px) scale(.99);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@media (max-width: 600px) {
    .fc-modal-overlay {
        padding: 10px;
    }

    .fc-modal {
        max-height: 96dvh;
    }

    .fc-modal-header {
        padding: 15px;
    }

    .fc-modal-titulos h2 {
        font-size: 18px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-modal {
        animation: none;
    }
}
</style>


<style>
/* FC-POPUP-CORRECCION */

body .fc-modal-overlay {
    position: fixed !important;
    inset: 0 !important;
    width: 100% !important;
    height: 100dvh !important;
    z-index: 999999 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: rgba(15, 23, 42, .55) !important;
    backdrop-filter: blur(3px);
    padding: 24px !important;
    box-sizing: border-box !important;
    overflow: hidden !important;
}

body .fc-modal-overlay > .fc-modal {
    position: relative !important;
    display: flex !important;
    flex-direction: column !important;
    width: min(950px, 100%) !important;
    max-width: 100% !important;
    max-height: 90dvh !important;
    margin: 0 !important;
    background: #ffffff !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    box-shadow: 0 24px 80px rgba(15, 23, 42, .35) !important;
}

body .fc-modal-header {
    flex-shrink: 0 !important;
}

body .fc-modal-contenido {
    flex: 1 1 auto !important;
    min-height: 0 !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
}

@media (max-width: 600px) {
    body .fc-modal-overlay {
        padding: 10px !important;
    }

    body .fc-modal-overlay > .fc-modal {
        max-height: 96dvh !important;
    }
}
</style>
