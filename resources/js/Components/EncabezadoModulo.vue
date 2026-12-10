<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import NavegacionModulo from '@/Components/NavegacionModulo.vue'

const props = defineProps({
    titulo: {
        type: String,
        required: true
    },
    descripcion: {
        type: String,
        required: true
    },
    icono: {
        type: String,
        required: true
    },
    seccion: {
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

const page = usePage()

const entorno = computed(() =>
    page.props.entorno === 'cesfam'
        ? 'FARMACIA ASISTENCIAL · CESFAM'
        : 'FARMACIA PRIVADA'
)
</script>

<template>
    <section class="fc-encabezado-definitivo">

        <div class="fc-entorno-modulo">
            <span></span>
            {{ entorno }}
        </div>

        <NavegacionModulo
            :seccion="seccion"
            :actual="titulo"
            :modulos="modulos"
            :rutas="rutas"
        />

        <div class="fc-titulo-modulo">

            <div class="fc-icono-modulo">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path :d="icono"/>
                </svg>
            </div>

            <h1>{{ titulo }}</h1>

        </div>

        <p class="fc-descripcion-modulo">
            {{ descripcion }}
        </p>

        <div v-if="$slots.default" class="fc-acciones-modulo">
            <slot/>
        </div>

    </section>
</template>

<style scoped>
/* FC-CONVENIOS-DEFINITIVO */

.fc-encabezado-definitivo {
    position: relative;
    z-index: 10;
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
    width: 100%;
    padding: 24px 26px;
    box-sizing: border-box;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        #ffffff
    );
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    box-shadow: 0 4px 16px rgba(30, 41, 59, .035);
    overflow: visible;
}

.fc-entorno-modulo {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: 8px;
    padding: 8px 11px;
    background: #ffffff;
    border: 1px solid var(--fc-border);
    border-radius: 5px;
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: .5px;
}

.fc-entorno-modulo span {
    width: 7px;
    height: 7px;
    border-radius: 2px;
    background: var(--fc-accent);
}

.fc-titulo-modulo {
    display: flex;
    align-items: center;
    gap: 14px;
}

.fc-icono-modulo {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    background: #ffffff;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    color: var(--fc-primary);
}

.fc-icono-modulo svg {
    width: 25px !important;
    height: 25px !important;
    fill: none !important;
    stroke: currentColor !important;
    stroke-width: 1.7 !important;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-titulo-modulo h1 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(26px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.25;
}

.fc-descripcion-modulo {
    width: 100%;
    max-width: none;
    margin: 0;
    color: #526779;
    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.75;
}

.fc-acciones-modulo {
    width: 100%;
    padding-top: 18px;
    margin-top: 2px;
    border-top: 1px solid var(--fc-border);
}

.fc-acciones-modulo :deep(button) {
    display: flex !important;
    justify-content: center !important;
    align-items: center !important;
    gap: 10px;
    width: 100% !important;
    max-width: none !important;
    min-height: 52px !important;
    margin: 0 !important;
    padding: 14px 20px;
    box-sizing: border-box;
    background: var(--fc-accent) !important;
    color: #ffffff !important;
    border: 0;
    border-radius: 6px;
    font-family: inherit;
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
    cursor: pointer;
    transition: background .18s ease;
}

.fc-acciones-modulo :deep(button):hover {
    background: var(--fc-hover) !important;
}

.fc-acciones-modulo :deep(button):disabled {
    opacity: .6;
    cursor: not-allowed;
}

.fc-acciones-modulo :deep(button svg) {
    width: 21px !important;
    height: 21px !important;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}


.fc-acciones-modulo:empty {
    display: none;
}

.fc-acciones-modulo :deep(div) {
    width: 100%;
    max-width: none;
}

.fc-acciones-modulo {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.fc-acciones-modulo :deep(button) {
    flex-shrink: 0;
}

@media (max-width: 650px) {
    .fc-encabezado-definitivo {
        padding: 18px;
        gap: 14px;
    }

    .fc-titulo-modulo h1 {
        font-size: calc(22px * var(--fc-font-scale, 1));
    }
}

</style>
