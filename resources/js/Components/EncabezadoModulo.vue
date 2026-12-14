
<script setup>
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import FigurasFarmaceuticas from '@/Components/FigurasFarmaceuticas.vue'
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

        <!-- FIGURAS FARMACÉUTICAS -->

        <div class="fc-figuras-encabezado">
            <FigurasFarmaceuticas />
        </div>

        <!-- IDENTIFICACIÓN DEL ENTORNO -->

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

                <span>Volver al menú</span>
            </Link>

        </div>

        <!-- CONTENIDO DEL MÓDULO -->

        <div class="fc-hero-content">

            <div class="fc-navegacion-encabezado">
                <NavegacionModulo
                    :seccion="seccion"
                    :actual="titulo"
                    :modulos="modulos"
                    :rutas="rutas"
                />
            </div>

            <!-- ICONO Y TÍTULO -->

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

            <!-- DESCRIPCIÓN -->

            <p class="fc-description">
                {{ descripcion }}
            </p>

            <!-- ACCIONES DEL MÓDULO -->

            <div
                v-if="$slots.default"
                class="fc-acciones-modulo"
            >
                <slot />
            </div>

        </div>

    </section>
</template>

<style scoped>

/* =====================================================
   FARMACONTROL
   ENCABEZADO INSTITUCIONAL COMPARTIDO
   ===================================================== */

/* CONTENEDOR PRINCIPAL */

.fc-encabezado-compartido {
    position: relative;
    isolation: isolate;

    display: grid;
    grid-template-columns: minmax(0, 1fr);

    gap: 16px;
    min-height: 230px;
    padding: 26px 28px;

    background: var(--fc-light) !important;

    border-radius: 18px;
    overflow: visible;
    box-sizing: border-box;
}

/* =====================================================
   ETIQUETA DEL ENTORNO Y BOTÓN VOLVER
   ===================================================== */

.fc-hero-top {
    position: relative;
    z-index: 1;

    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;

    gap: 12px;
    min-width: 0;
}

.fc-hero-top .fc-btn-navegacion {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 9px;

    min-height: 46px;
    margin-left: auto;
    padding: 12px 20px;

    font-size: 14px;
    border-radius: 9px;

    flex-shrink: 0;
    text-decoration: none;
    box-sizing: border-box;
}

.fc-hero-top .fc-btn-navegacion svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

/* =====================================================
   CONTENIDO
   ===================================================== */

.fc-hero-content {
    position: relative;
    z-index: 1;

    min-width: 0;
    max-width: 85%;
}

.fc-navegacion-encabezado {
    min-width: 0;
    max-width: 100%;
}

/* =====================================================
   ICONO Y TÍTULO
   ===================================================== */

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
    text-transform: none;

    min-width: 0;
    overflow-wrap: break-word;
}

/* =====================================================
   DESCRIPCIÓN
   ===================================================== */

.fc-hero-content .fc-description {
    max-width: 760px;

    margin: 10px 0 0;

    color: #374151;
}

/* =====================================================
   BOTONES DE ACCIÓN
   ===================================================== */

.fc-acciones-modulo {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;

    gap: 10px;

    width: 100%;
    min-width: 0;
    margin-top: 8px;
}

.fc-acciones-modulo :deep(button) {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 10px;

    min-width: 0;
    max-width: 100%;

    margin: 0;

    border: 1px solid transparent;

    font-family: inherit;
    font-weight: 700;

    cursor: pointer;
    box-sizing: border-box;

    transition: background .18s ease;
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

.fc-acciones-modulo :deep(button:disabled) {
    opacity: .6;
    cursor: not-allowed;
}

.fc-acciones-modulo :deep(button svg) {
    display: block;

    width: 22px;
    height: 22px;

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

/* =====================================================
   FIGURAS FARMACÉUTICAS ORIGINALES
   ===================================================== */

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

/* FRASCO */

.fc-figuras-encabezado :deep(.frasco) {
    width: 78px;

    top: 17%;
    right: 29%;
    bottom: auto;
    left: auto;
}

/* CÁPSULA GRANDE */

.fc-figuras-encabezado :deep(.capsula) {
    width: 70px;

    top: auto;
    right: 5%;
    bottom: 8%;
    left: auto;
}

/* CÁPSULA PEQUEÑA */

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

/* CRUCES FARMACÉUTICAS */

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

/* =====================================================
   RESPONSIVE — TABLETS
   ===================================================== */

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

/* =====================================================
   RESPONSIVE — CELULARES
   ===================================================== */

@media (max-width: 650px) {

    /* CONTENEDOR COMPACTO */

    .fc-encabezado-compartido {
        display: grid;

        grid-template-columns: minmax(0, 1fr);

        width: 100%;
        max-width: 100%;
        min-width: 0;
        min-height: 0;

        padding: 14px !important;
        gap: 14px;

        border-radius: 14px;
        box-sizing: border-box;
    }

    /* ETIQUETA Y BOTÓN ALINEADOS */

    .fc-hero-top {
        display: flex;
        flex-direction: column;

        align-items: flex-start;
        justify-content: flex-start;

        gap: 8px;

        width: 100%;
        min-width: 0;
    }

    .fc-hero-top .fc-entorno-label {
        display: inline-flex;
        align-items: center;

        width: fit-content;
        max-width: 100%;

        padding: 7px 10px;

        font-size: 10px;
        line-height: 1.4;
        font-weight: 700;

        white-space: normal;
        overflow-wrap: break-word;

        box-sizing: border-box;
    }

    .fc-hero-top .fc-btn-navegacion {
        display: inline-flex;

        align-items: center;
        justify-content: center;

        width: auto !important;
        max-width: 100%;
        min-height: 44px;

        margin: 0 !important;
        padding: 8px 12px;

        gap: 6px;

        font-size: 12px;
        line-height: 1.3;

        border-radius: 8px;
        box-sizing: border-box;
    }

    .fc-hero-top .fc-btn-navegacion svg {
        width: 15px;
        height: 15px;
    }

    /* CONTENIDO */

    .fc-hero-content {
        width: 100%;
        max-width: 100% !important;
        min-width: 0;

        gap: 10px;

        box-sizing: border-box;
    }

    /* NAVEGACIÓN DEL MÓDULO */

    .fc-navegacion-encabezado {
        width: 100%;
        max-width: 100%;
        min-width: 0;

        font-size: 12px;
    }

    /* ICONO Y TÍTULO */

    .fc-identidad-modulo {
        display: flex;
        align-items: center;

        width: 100%;
        min-width: 0;

        gap: 10px;
    }

    .fc-icono-titulo-modulo {
        width: 38px;
        height: 38px;
        min-width: 38px;

        border-radius: 9px;
    }

    .fc-icono-titulo-modulo svg {
        width: 21px;
        height: 21px;
    }

    .fc-identidad-modulo .fc-title {
        font-size: 19px !important;
        line-height: 1.25;

        min-width: 0;

        white-space: normal;
        overflow-wrap: anywhere;
    }

    /* DESCRIPCIÓN */

    .fc-hero-content .fc-description {
        width: 100%;
        max-width: 100%;

        font-size: 13px !important;
        line-height: 1.55;

        margin-top: 6px;

        overflow-wrap: break-word;
    }

    /* BOTONES DE ACCIÓN */

    .fc-acciones-modulo {
        display: flex;
        flex-direction: column;

        align-items: stretch;
        justify-content: flex-start;

        width: 100%;
        min-width: 0;

        margin-top: 6px;
        gap: 8px;
    }

    .fc-acciones-modulo :deep(button),
    .fc-acciones-modulo :deep(.fc-btn-accion-principal) {
        width: 100% !important;
        max-width: 100%;
        min-width: 0;

        min-height: 44px !important;

        padding: 10px 12px !important;

        font-size: 13px !important;
        line-height: 1.4;

        white-space: normal;
        overflow-wrap: anywhere;

        border-radius: 8px;
        box-sizing: border-box;
    }

    .fc-acciones-modulo :deep(button svg) {
        width: 18px;
        height: 18px;
    }

    /* FIGURAS MÁS SUTILES EN CELULARES */

    .fc-figuras-encabezado {
        width: 100%;
        opacity: .18;
    }
}

/* =====================================================
   RESPONSIVE — CELULARES PEQUEÑOS
   ===================================================== */

@media (max-width: 360px) {

    .fc-encabezado-compartido {
        padding: 12px !important;
        gap: 12px;
    }

    .fc-identidad-modulo {
        gap: 8px;
    }

    .fc-identidad-modulo .fc-title {
        font-size: 18px !important;
    }

    .fc-icono-titulo-modulo {
        width: 36px;
        height: 36px;
        min-width: 36px;
    }

    .fc-hero-content .fc-description {
        font-size: 13px !important;
    }

    .fc-acciones-modulo :deep(button),
    .fc-acciones-modulo :deep(.fc-btn-accion-principal) {
        padding: 10px !important;
        font-size: 12px !important;
    }
}

/* =====================================================
   ACCESIBILIDAD
   ===================================================== */

@media (prefers-reduced-motion: reduce) {

    .fc-figuras-encabezado :deep(.elemento) {
        animation: none !important;
    }

    .fc-acciones-modulo :deep(button) {
        transition: none;
    }
}

</style>
