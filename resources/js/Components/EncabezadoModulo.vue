<script setup>
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import NavegacionModulo from '@/Components/NavegacionModulo.vue'

const props = defineProps({
    variante: {
        type: String,
        default: 'normal'
    },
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
    <section class="fc-hero fc-encabezado-compartido">

        <!-- Identificación y navegación principal -->

        <div class="fc-hero-top">

            <span class="fc-entorno-label">
                {{ entorno }}
            </span>

            <Link
                href="/dashboard"
                class="fc-btn fc-btn-navegacion"
            >
                <svg
                    viewBox="0 0 24 24"
                    width="18"
                    height="18"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M19 12H5M12 5l-7 7 7 7"/>
                </svg>

                Volver al menú
            </Link>

        </div>

        <!-- Contenido del módulo -->

        <div class="fc-hero-content">

            <NavegacionModulo
                :seccion="seccion"
                :actual="titulo"
                :modulos="modulos"
                :rutas="rutas"
            />

            <h1 class="fc-title">
                {{ titulo }}
            </h1>

            <p class="fc-description">
                {{ descripcion }}
            </p>

            <div
                v-if="$slots.default"
                class="fc-acciones-modulo"
            >
                <slot/>
            </div>

        </div>

        <!-- Ilustración temática -->

        <div
            class="fc-hero-art"
            aria-hidden="true"
        >
            <slot name="ilustracion">

                <svg
                    viewBox="0 0 180 150"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                >
                    <circle
                        cx="90"
                        cy="75"
                        r="59"
                        fill="var(--fc-light)"
                    />

                    <rect
                        x="48"
                        y="33"
                        width="84"
                        height="84"
                        rx="18"
                        fill="var(--fc-white)"
                        stroke="var(--fc-border)"
                    />

                    <svg
                        x="64"
                        y="49"
                        width="52"
                        height="52"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="var(--fc-primary)"
                        stroke-width="1.4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path :d="icono"/>
                    </svg>

                    <path
                        d="M151 28v14M144 35h14"
                        stroke="var(--fc-decoracion)"
                        stroke-width="1.5"
                        stroke-linecap="round"
                    />

                    <path
                        d="M25 106v10M20 111h10"
                        stroke="var(--fc-decoracion)"
                        stroke-width="1.5"
                        stroke-linecap="round"
                    />

                    <circle
                        cx="32"
                        cy="37"
                        r="3"
                        stroke="var(--fc-accent)"
                    />

                </svg>

            </slot>
        </div>

    </section>
</template>

<style scoped>
/*
 * Encabezado compartido de FarmaControl.
 * Los estilos institucionales principales
 * se encuentran en resources/css/app.css.
 */

.fc-encabezado-compartido {
    isolation: isolate;
    overflow: visible;
    box-sizing: border-box;
}

.fc-hero-top {
    align-items: center;
}

.fc-hero-top .fc-btn-navegacion {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    flex-shrink: 0;
    text-decoration: none;
}

.fc-hero-top .fc-btn-navegacion svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

.fc-hero-content {
    min-width: 0;
}

.fc-hero-content .fc-title {
    margin: 0;
}

.fc-hero-content .fc-description {
    margin: 0;
}

.fc-acciones-modulo {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;
    gap: 10px;
    width: 100%;
    margin-top: 8px;
}

.fc-acciones-modulo :deep(button) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;

    width: 280px;
    max-width: 100%;
    min-width: 0;
    min-height: 44px;

    padding: 11px 18px;
    margin: 0;

    background: var(--fc-accent);
    color: var(--fc-white);

    border: 1px solid transparent;
    border-radius: 8px;

    font-family: inherit;
    font-size: var(--fc-font-base);
    font-weight: 700;

    cursor: pointer;
    box-sizing: border-box;
    transition: background .18s ease;
}

.fc-acciones-modulo :deep(button:hover:not(:disabled)) {
    background: var(--fc-hover);
}

.fc-acciones-modulo :deep(button:disabled) {
    opacity: .6;
    cursor: not-allowed;
}

.fc-acciones-modulo :deep(button svg) {
    display: block;
    width: 19px;
    height: 19px;
    flex-shrink: 0;

    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-acciones-modulo :deep(button:focus-visible),
.fc-btn-navegacion:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

.fc-hero-art :deep(svg) {
    display: block;
    width: 100%;
    max-width: 200px;
    height: auto;
}

@media (max-width: 650px) {
    .fc-hero-top {
        gap: 10px;
    }

    .fc-acciones-modulo :deep(button) {
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-acciones-modulo :deep(button) {
        transition: none;
    }
}
</style>