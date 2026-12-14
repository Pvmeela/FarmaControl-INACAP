<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const page = usePage()
const notificaciones = ref([])
const temporizadores = new Map()
const tiempos = new Map()

let secuencia = 0
let detenerEvento = null

const titulos = {
    success: 'Operación completada',
    warning: 'Atención requerida',
    danger: 'Operación no completada',
    info: 'Información',
}

function cerrar(id) {
    clearTimeout(temporizadores.get(id))
    temporizadores.delete(id)
    tiempos.delete(id)

    notificaciones.value = notificaciones.value.filter(
        item => item.id !== id
    )
}

function reanudar(id) {
    const tiempo = tiempos.get(id)

    if (!tiempo || temporizadores.has(id)) return

    tiempo.inicio = Date.now()

    temporizadores.set(
        id,
        setTimeout(() => cerrar(id), tiempo.restante)
    )
}

function pausar(id) {
    const tiempo = tiempos.get(id)

    if (!tiempo || !temporizadores.has(id)) return

    clearTimeout(temporizadores.get(id))
    temporizadores.delete(id)

    tiempo.restante = Math.max(
        0,
        tiempo.restante - (Date.now() - tiempo.inicio)
    )
}

function mostrar(mensaje, tipo = 'success', titulo = '') {
    if (typeof mensaje !== 'string' || !mensaje.trim()) return

    if (tipo === 'error') tipo = 'danger'
    if (!Object.hasOwn(titulos, tipo)) tipo = 'info'

    if (notificaciones.value.some(
        item => item.mensaje === mensaje && item.tipo === tipo
    )) return

    const id = ++secuencia

    notificaciones.value.push({
        id,
        tipo,
        titulo: titulo || titulos[tipo],
        mensaje,
    })

    if (['success', 'info'].includes(tipo)) {
        tiempos.set(id, {
            restante: 5000,
            inicio: Date.now(),
        })

        reanudar(id)
    }
}

function recibirFlash(flash = {}) {
    if (!flash) return

    mostrar(flash.success, 'success')
    mostrar(flash.error, 'danger')
    mostrar(flash.warning, 'warning')
    mostrar(flash.message, 'info')
    mostrar(flash.info, 'info')
}

function recibirLocal(evento) {
    mostrar(
        evento.detail?.mensaje,
        evento.detail?.tipo || 'success',
        evento.detail?.titulo || ''
    )
}

onMounted(() => {
    recibirFlash(page.props.flash)

    detenerEvento = router.on('success', evento => {
        recibirFlash(evento.detail.page.props.flash)
    })

    window.addEventListener(
        'fc:notificacion',
        recibirLocal
    )
})

onUnmounted(() => {
    detenerEvento?.()

    window.removeEventListener(
        'fc:notificacion',
        recibirLocal
    )

    temporizadores.forEach(timer => clearTimeout(timer))
    temporizadores.clear()
    tiempos.clear()
})
</script>

<template>
    <Teleport to="body">
        <div class="fc-notificaciones">
            <TransitionGroup name="fc-toast">
                <article
                    v-for="item in notificaciones"
                    :key="item.id"
                    class="fc-toast"
                    :class="'fc-toast--' + item.tipo"
                    :role="item.tipo === 'danger' ? 'alert' : 'status'"
                    @mouseenter="pausar(item.id)"
                    @mouseleave="reanudar(item.id)"
                >
                    <div class="fc-toast-cuerpo">
                        <div class="fc-toast-icono">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <template v-if="item.tipo === 'success'">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="m8 12 3 3 5-6"/>
                                </template>

                                <template v-else-if="item.tipo === 'warning'">
                                    <path d="M12 3 2 20h20L12 3Z"/>
                                    <path d="M12 9v5m0 3h.01"/>
                                </template>

                                <template v-else-if="item.tipo === 'danger'">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="m9 9 6 6m0-6-6 6"/>
                                </template>

                                <template v-else>
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 11v6m0-10h.01"/>
                                </template>
                            </svg>
                        </div>

                        <div class="fc-toast-texto">

                            <p>{{ item.mensaje }}</p>
                        </div>

                        <button
                            type="button"
                            class="fc-toast-cerrar"
                            aria-label="Cerrar notificación"
                            @click="cerrar(item.id)"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m6 6 12 12M18 6 6 18"/>
                            </svg>
                        </button>
                    </div>

                    <div
                        v-if="['success', 'info'].includes(item.tipo)"
                        class="fc-toast-progreso"
                        aria-hidden="true"
                    >
                        <span></span>
                    </div>
                </article>
            </TransitionGroup>
        </div>
    </Teleport>
</template>

<style scoped>
.fc-notificaciones {
    position: fixed;
    top: 88px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 9999;
    width: max-content;
    max-width: calc(100vw - 32px);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    pointer-events: none;
    font-family: Lato, sans-serif;
}

.fc-toast {
    --toast-color: var(--fc-success, #166534);

    width: fit-content;
    max-width: min(440px, calc(100vw - 32px));
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    border-left: 3px solid var(--toast-color);
    box-shadow: 0 4px 18px rgba(15, 23, 42, .10);
    pointer-events: auto;
}

.fc-toast--warning {
    --toast-color: var(--fc-warning, #92400E);
}

.fc-toast--danger {
    --toast-color: var(--fc-danger, #B91C1C);
}

.fc-toast--info {
    --toast-color: #294E82;
}

.fc-toast-cuerpo {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
}

.fc-toast-icono {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    color: var(--toast-color);
}

.fc-toast-icono svg {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-toast-texto {
    flex: 1;
    min-width: 0;
}

.fc-toast-texto p {
    margin: 0;
    color: #1F2937;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.fc-toast-cerrar {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    padding: 0;
    background: transparent;
    border: 0;
    border-radius: 50%;
    color: #94A3B8;
    cursor: pointer;
}

.fc-toast-cerrar:hover {
    background: #F1F5F9;
    color: #1F2937;
}

.fc-toast-cerrar svg {
    width: 13px;
    height: 13px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
}

.fc-toast-progreso {
    display: none;
}

.fc-toast-enter-active,
.fc-toast-leave-active,
.fc-toast-move {
    transition: opacity .25s ease, transform .25s ease;
}

.fc-toast-enter-from,
.fc-toast-leave-to {
    opacity: 0;
    transform: translateY(-12px);
}

@media (max-width: 650px) {
    .fc-notificaciones {
        top: 82px;
    }

    .fc-toast-texto p {
        font-size: 12px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-toast-enter-active,
    .fc-toast-leave-active,
    .fc-toast-move {
        transition: none;
    }
}
</style>
