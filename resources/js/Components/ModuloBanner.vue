<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
    titulo: { type: String, required: true },
    descripcion: { type: String, required: true },
    icono: { type: String, required: true },
})

const page = usePage()
const cesfam = computed(() => page.props.entorno === 'cesfam')
</script>

<template>
    <section class="fc-modulo-banner">
        <div class="fc-banner-contenido">
            <div class="fc-entorno-etiqueta">
                <span class="fc-entorno-punto"></span>
                {{ cesfam ? 'FARMACIA ASISTENCIAL · CESFAM' : 'FARMACIA PRIVADA' }}
            </div>

            <div class="fc-banner-titulo">
                <div class="fc-banner-icono">
                    <svg viewBox="0 0 24 24">
                        <path :d="icono"/>
                    </svg>
                </div>
                <h2>{{ titulo }}</h2>
            </div>

            <p>{{ descripcion }}</p>

            <div class="fc-banner-pie">
                <svg viewBox="0 0 24 24">
                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM8 12l3 3 5-6"/>
                </svg>
                Plataforma de simulación farmacéutica
            </div>
        </div>


    </section>
</template>

<style scoped>
.fc-modulo-banner {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    align-items: center;
    position: relative;
    overflow: hidden;
    min-height: 220px;
    padding: 25px 30px;
    margin-bottom: 26px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: linear-gradient(115deg,
        var(--fc-light) 0%, #fff 100%);
    box-shadow: 0 5px 18px #243b5310;
    color: var(--fc-primary);
    box-sizing: border-box;
}
.fc-banner-contenido {
    position: relative;
    z-index: 1;
}
.fc-entorno-etiqueta {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 11px;
    border: 1px solid var(--fc-border);
    background: white;
    border-radius: 5px;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: 1px;
    margin-bottom: 17px;
}
.fc-entorno-punto {
    width: 7px;
    height: 7px;
    background: var(--fc-accent);
    border-radius: 2px;
}
.fc-banner-titulo {
    display: flex;
    align-items: center;
    gap: 13px;
}
.fc-banner-icono {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: white;
}
.fc-banner-icono svg,
.fc-banner-pie svg {
    width: 25px;
    height: 25px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.fc-modulo-banner h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(25px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.25;
}
.fc-modulo-banner p {
    max-width: 630px;
    color: #526779;
    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.7;
    margin: 14px 0 18px;
}
.fc-banner-pie {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
}
.fc-banner-pie svg {
    width: 17px;
    height: 17px;
}
.fc-banner-ilustracion {
    color: var(--fc-accent);
    width: 100%;
}
.fc-banner-ilustracion > svg {
    display: block;
    width: 100%;
    height: auto;
}
@media (max-width: 900px) {
    .fc-modulo-banner {
        grid-template-columns: minmax(0, 1fr) 190px;
        padding: 22px;
    }
}
@media (max-width: 650px) {
    .fc-modulo-banner {
        grid-template-columns: 1fr;
    }
    .fc-banner-ilustracion {
        display: none;
    }
    .fc-modulo-banner h2 {
        font-size: 22px;
    }
}

.fc-modulo-banner {
    grid-template-columns: minmax(0, 1fr) !important;
    min-height: 0 !important;
    padding: 22px 26px !important;
    border-radius: 9px;
}

.fc-banner-contenido {
    width: 100%;
}

.fc-banner-ilustracion {
    display: none !important;
}

.fc-banner-pie {
    display: none;
}

.fc-modulo-banner p {
    max-width: 100%;
    margin: 10px 0 0;
}

.fc-entorno-etiqueta {
    margin-bottom: 12px;
}
</style>
