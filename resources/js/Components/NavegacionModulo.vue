
<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    seccion: {
        type: String,
        required: true
    },
    actual: {
        type: String,
        required: true
    },
    modulos: {
        type: Array,
        default: () => []
    },
    rutas: {
        type: Array,
        default: () => []
    }
})

const abierto = ref(false)
const navegacion = ref(null)
const boton = ref(null)

const disponibles = computed(() =>
    props.modulos.filter(modulo =>
        props.rutas.includes(modulo.ruta)
    )
)

const iconos = {
    '/lotes': 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 5 9-5M12 12v9',
    '/movimientos': 'M3 7h18l-4-4M21 7l-4 4M21 17H3l4-4M3 17l4 4',
    '/transferencias': 'M3 8h18l-4-4M21 8l-4 4M21 16H3l4-4M3 16l4 4',
    '/reposicion-stock': 'M20 7v5h-5M4 17v-5h5M5 9a8 8 0 0 1 13-4l2 2M4 17l2 2a8 8 0 0 0 13-4'
}

function cerrarFuera(evento) {
    if (!navegacion.value?.contains(evento.target)) {
        abierto.value = false
    }
}

function cerrarTeclado(evento) {
    if (evento.key === 'Escape' && abierto.value) {
        abierto.value = false
        boton.value?.focus()
    }
}

onMounted(() => {
    document.addEventListener('click', cerrarFuera)
    document.addEventListener('keydown', cerrarTeclado)
})

onBeforeUnmount(() => {
    document.removeEventListener('click', cerrarFuera)
    document.removeEventListener('keydown', cerrarTeclado)
})
</script>

<template>
    <nav
        ref="navegacion"
        class="fc-navegacion-modulo"
        aria-label="Navegación del módulo"
    >
        <Link
            href="/dashboard"
            class="fc-nav-inicio"
            title="Volver al panel principal"
            aria-label="Volver al panel principal"
        >
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 10l9-7 9 7v11h-7v-7h-4v7H3z"/>
            </svg>
        </Link>

        <svg class="fc-nav-separador" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M9 6l6 6-6 6"/>
        </svg>

        <div class="fc-nav-grupo">
            <button
                ref="boton"
                type="button"
                class="fc-nav-seccion"
                :aria-expanded="abierto"
                @click="abierto = !abierto"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 3l9 5-9 5-9-5zM3 12l9 5 9-5M3 16l9 5 9-5"/>
                </svg>

                <span>{{ seccion }}</span>

                <svg
                    class="fc-nav-flecha"
                    :class="{ girada: abierto }"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>

            <Transition name="fc-nav">
                <div
                    v-if="abierto"
                    class="fc-nav-desplegable"
                >
                    <div class="fc-nav-etiqueta">
                        {{ seccion }}
                    </div>

                    <Link
                        v-for="modulo in disponibles"
                        :key="modulo.ruta"
                        :href="modulo.ruta"
                        class="fc-nav-opcion"
                        :class="{ activa: modulo.nombre === actual }"
                        :aria-current="modulo.nombre === actual ? 'page' : undefined"
                        @click="abierto = false"
                    >
                        <span class="fc-nav-icono">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path :d="iconos[modulo.ruta] || 'M4 4h16v16H4z'"/>
                            </svg>
                        </span>

                        <span class="fc-nav-nombre">
                            {{ modulo.nombre }}
                        </span>

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                :d="modulo.nombre === actual
                                    ? 'M5 12l4 4L19 6'
                                    : 'M9 6l6 6-6 6'"
                            />
                        </svg>
                    </Link>

                    <div class="fc-nav-pie">
                        <Link
                            href="/dashboard"
                            class="fc-nav-opcion"
                            @click="abierto = false"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M19 12H5M12 5l-7 7 7 7"/>
                            </svg>

                            Volver al panel principal
                        </Link>
                    </div>
                </div>
            </Transition>
        </div>

        <svg class="fc-nav-separador" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M9 6l6 6-6 6"/>
        </svg>

        <span class="fc-nav-actual" aria-current="page">
            {{ actual }}
        </span>
    </nav>
</template>

<style scoped>
.fc-navegacion-modulo {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 9px;
    position: relative;
    min-width: 0;
    max-width: 100%;
    font-family: inherit;
    font-size: calc(13px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
    margin: -5px 0;
}

.fc-navegacion-modulo svg {
    width: 17px !important;
    height: 17px !important;
    flex-shrink: 0;
    fill: none !important;
    stroke: currentColor !important;
    stroke-width: 1.7 !important;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-nav-inicio {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: var(--fc-accent);
    padding: 5px;
    border-radius: 4px;
    text-decoration: none;
    flex-shrink: 0;
}

.fc-nav-inicio:hover {
    background: var(--fc-white);
}

.fc-nav-separador {
    color: #94A3B8;
    width: 12px !important;
    height: 12px !important;
}

.fc-nav-grupo {
    position: relative;
    min-width: 0;
    max-width: 100%;
}

.fc-nav-seccion {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border: 1px solid transparent;
    border-radius: 5px;
    background: transparent;
    padding: 6px 8px;
    color: var(--fc-primary);
    font-family: inherit;
    font-size: inherit;
    font-weight: 700;
    cursor: pointer;
    max-width: 100%;
    box-sizing: border-box;
}

.fc-nav-seccion span {
    min-width: 0;
    overflow-wrap: anywhere;
}

.fc-nav-seccion:hover,
.fc-nav-seccion[aria-expanded="true"] {
    background: var(--fc-white);
    border-color: var(--fc-border);
}

.fc-nav-flecha {
    transition: transform .18s ease;
}

.fc-nav-flecha.girada {
    transform: rotate(180deg);
}

.fc-nav-actual {
    color: #64748B;
    font-weight: 500;
    min-width: 0;
    overflow-wrap: anywhere;
}

.fc-nav-desplegable {
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    width: 295px;
    max-width: calc(100vw - 48px);
    max-height: 55vh;
    overflow-y: auto;
    z-index: 30;
    padding: 8px;
    box-sizing: border-box;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, .12);
}

.fc-nav-etiqueta {
    padding: 12px 10px;
    color: #64748B;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .6px;
    text-transform: uppercase;
}

.fc-nav-opcion {
    display: flex;
    align-items: center;
    gap: 11px;
    min-height: 45px;
    padding: 8px 10px;
    box-sizing: border-box;
    border-radius: 5px;
    color: var(--fc-primary);
    text-decoration: none;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.fc-nav-opcion:hover {
    background: var(--fc-background);
}

.fc-nav-opcion.activa {
    background: var(--fc-light);
    font-weight: 700;
}

.fc-nav-icono {
    display: grid;
    place-items: center;
    width: 31px;
    height: 31px;
    flex-shrink: 0;
    background: var(--fc-light);
    border-radius: 5px;
}

.fc-nav-nombre {
    flex: 1;
    min-width: 0;
    overflow-wrap: anywhere;
}

.fc-nav-pie {
    margin-top: 7px;
    padding-top: 7px;
    border-top: 1px solid var(--fc-border);
}

.fc-nav-enter-active,
.fc-nav-leave-active {
    transition: opacity .15s ease, transform .15s ease;
}

.fc-nav-enter-from,
.fc-nav-leave-to {
    opacity: 0;
    transform: translateY(-5px);
}

.fc-nav-opcion:focus-visible,
.fc-nav-seccion:focus-visible,
.fc-nav-inicio:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 2px;
}

@media (max-width: 650px) {
    .fc-navegacion-modulo {
        width: 100%;
        gap: 6px;
        margin: 0;
        font-size: 12px;
    }

    .fc-nav-inicio {
        min-width: 36px;
        min-height: 44px;
    }

    .fc-nav-grupo {
        position: static;
    }

    .fc-nav-seccion {
        min-height: 44px;
        padding: 7px;
        gap: 5px;
    }

    .fc-nav-desplegable {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        width: 100%;
        max-width: 100%;
        max-height: 50vh;
    }

    .fc-nav-opcion {
        font-size: 12px;
    }
}

@media (max-width: 360px) {
    .fc-navegacion-modulo {
        gap: 4px;
        font-size: 11px;
    }

    .fc-nav-seccion {
        padding: 5px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-nav-enter-active,
    .fc-nav-leave-active,
    .fc-nav-flecha {
        transition: none;
    }
}
</style>
