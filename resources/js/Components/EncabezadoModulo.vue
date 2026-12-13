<script setup>
import { computed } from 'vue'
import FigurasFarmaceuticas from '@/Components/FigurasFarmaceuticas.vue'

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
        <div class="fc-figuras-encabezado">
            <FigurasFarmaceuticas />
        </div>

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

            <div class="fc-identidad-modulo">

                <div class="fc-icono-titulo-modulo">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path :d="icono"/>
                    </svg>
                </div>

                <h1 class="fc-title">
                    {{ titulo }}
                </h1>

            </div>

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

/* FC-ENCABEZADO-UNIFICADO */

.fc-encabezado-compartido {
    position: relative;
    isolation: isolate;
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 18px;
    min-height: 250px;
    padding: 26px 28px;
    background: var(--fc-light) !important;
}

.fc-figuras-encabezado {
    position: absolute;
    inset: 0 0 0 auto;
    width: 48%;
    overflow: hidden;
    border-radius: inherit;
    pointer-events: none;
    z-index: -1;
}

.fc-hero-top,
.fc-hero-content {
    position: relative;
    z-index: 1;
}

.fc-hero-content {
    max-width: 76%;
}

.fc-hero-content .fc-description {
    max-width: 760px;
    color: #374151;
}

.fc-acciones-modulo :deep(button),
.fc-acciones-modulo :deep(.fc-btn-accion-principal) {
    width: 320px !important;
    max-width: 100%;
    min-height: 56px !important;
    padding: 15px 24px;
    font-size: 16px !important;
    font-weight: 700;
    border-radius: 10px;
    background: var(--fc-primary);
    color: #FFFFFF;
}

.fc-acciones-modulo :deep(button:hover:not(:disabled)) {
    background: var(--fc-hover);
}

.fc-acciones-modulo :deep(button svg) {
    width: 22px;
    height: 22px;
}

.fc-hero-top .fc-btn-navegacion {
    min-height: 46px;
    margin-left: 0;
    padding: 12px 20px;
    font-size: 14px;
    border-radius: 9px;
}

@media (max-width: 650px) {
    .fc-encabezado-compartido {
        padding: 18px;
        min-height: 0;
    }

    .fc-hero-content {
        max-width: 100%;
    }

    .fc-figuras-encabezado {
        width: 55%;
        opacity: .45;
    }

    .fc-acciones-modulo :deep(button),
    .fc-acciones-modulo :deep(.fc-btn-accion-principal) {
        width: 100% !important;
    }
}





/* FC-ENCABEZADO-DISENO-DEFINITIVO */

.fc-encabezado-compartido {
    min-height: 230px;
    gap: 16px;
    border-radius: 18px;
    background: var(--fc-light) !important;
}

/* ETIQUETA Y NAVEGACION */

.fc-hero-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.fc-hero-top .fc-btn-navegacion {
    margin-left: auto;
}

/* ICONO Y TITULO EN UNA MISMA FILA */

.fc-identidad-modulo {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    width: 100%;
}

.fc-icono-titulo-modulo {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    min-width: 48px;
    flex-shrink: 0;
    background: #FFFFFF;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 12px;
}

.fc-icono-titulo-modulo svg {
    width: 27px;
    height: 27px;
}

.fc-identidad-modulo .fc-title {
    margin: 0 !important;
    color: #111827 !important;
    font-weight: 800;
    line-height: 1.3;
    text-transform: uppercase;
}

.fc-hero-content {
    max-width: 85%;
}

.fc-hero-content .fc-description {
    margin-top: 10px;
    color: #374151;
}

/* FIGURAS FARMACEUTICAS */

.fc-figuras-encabezado {
    position: absolute;
    inset: 0;
    width: 100%;
    overflow: hidden;
    pointer-events: none;
    border-radius: inherit;
    z-index: -1;
    opacity: 1;
}

.fc-figuras-encabezado :deep(.fc-figuras) {
    color: var(--fc-primary);
}

.fc-figuras-encabezado :deep(.elemento) {
    opacity: 1;
}

/* FRASCO ORIGINAL */

.fc-figuras-encabezado :deep(.frasco) {
    width: 78px;
    top: 17%;
    right: 29%;
    bottom: auto;
    left: auto;
}

/* CAPSULA GRANDE */

.fc-figuras-encabezado :deep(.capsula) {
    width: 70px;
    top: auto;
    right: 5%;
    bottom: 8%;
    left: auto;
}

/* CAPSULA PEQUENA */

.fc-figuras-encabezado :deep(.capsula-pequena) {
    width: 42px;
    top: 24%;
    right: 14%;
    bottom: auto;
    left: auto;
}

/* COMPRIMIDO */

.fc-figuras-encabezado :deep(.comprimido) {
    width: 60px;
    top: auto;
    right: 23%;
    bottom: 8%;
    left: auto;
}

/* CRUCES ORIGINALES */

.fc-figuras-encabezado :deep(.cruz-uno) {
    width: 32px;
    top: 48%;
    right: 18%;
    bottom: auto;
    left: auto;
}

.fc-figuras-encabezado :deep(.cruz-dos) {
    width: 26px;
    top: auto;
    right: auto;
    bottom: 12%;
    left: 54%;
}

.fc-figuras-encabezado :deep(.cruz-tres) {
    width: 22px;
    top: 14%;
    right: auto;
    bottom: auto;
    left: 51%;
}

/* PANTALLAS MEDIANAS */

@media (max-width: 900px) {

    .fc-figuras-encabezado :deep(.elemento) {
        opacity: .85;
    }

    .fc-figuras-encabezado :deep(.frasco) {
        width: 65px;
    }

    .fc-figuras-encabezado :deep(.capsula) {
        width: 58px;
    }

    .fc-figuras-encabezado :deep(.capsula-pequena) {
        width: 34px;
    }

    .fc-figuras-encabezado :deep(.comprimido) {
        width: 48px;
    }
}


/* CELULARES */

@media (max-width: 650px) {
    .fc-encabezado-compartido {
        min-height: 0;
        padding: 18px;
    }

    .fc-hero-content {
        max-width: 100%;
    }

    .fc-identidad-modulo {
        gap: 10px;
    }

    .fc-icono-titulo-modulo {
        width: 42px;
        height: 42px;
        min-width: 42px;
    }

    .fc-icono-titulo-modulo svg {
        width: 23px;
        height: 23px;
    }

    .fc-identidad-modulo .fc-title {
        font-size: 20px;
    }

    .fc-figuras-encabezado {
        opacity: .45;
    }
}

/* ACCESIBILIDAD */

@media (prefers-reduced-motion: reduce) {
    .fc-figuras-encabezado :deep(.elemento) {
        animation: none !important;
    }
}

</style>