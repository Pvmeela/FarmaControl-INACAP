<script setup>
defineProps({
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
        default: 'M9 12h6M9 16h6M9 8h6M5 3h14v18H5z'
    }
})
</script>

<template>
    <section class="fc-formulario-seccion">

        <header class="fc-seccion-banner">

            <div class="fc-seccion-icono">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path :d="icono"/>
                </svg>

            </div>

            <div class="fc-seccion-texto">

                <h3>{{ titulo }}</h3>

                <p v-if="descripcion">
                    {{ descripcion }}
                </p>

            </div>

            <div
                v-if="$slots.acciones"
                class="fc-seccion-acciones"
            >
                <slot name="acciones"/>
            </div>

        </header>

        <div class="fc-seccion-contenido">
            <slot/>
        </div>

    </section>
</template>

<style scoped>
.fc-formulario-seccion {
    width: 100%;
    min-width: 0;
    margin: 0 0 16px;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 20px;
    box-sizing: border-box;
}

.fc-formulario-seccion:last-child {
    margin-bottom: 0;
}

.fc-seccion-banner {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px 16px;
    margin: 10px 10px 0;
    min-height: 52px;
    background: var(--fc-light) !important;
    background-image: none !important;
    border: none !important;
    border-radius: 18px !important;
    color: #111827 !important;
    box-shadow: none !important;
}

.fc-seccion-icono {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    min-width: 34px;
    flex-shrink: 0;
    background: var(--fc-white);
    color: #111827;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
}

.fc-seccion-icono svg {
    display: block;
    width: 18px;
    height: 18px;
}

.fc-seccion-texto {
    flex: 1;
    min-width: 0;
}

.fc-seccion-texto h3 {
    margin: 0;
    text-transform: none;
    color: #111827;
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.4;
}

.fc-seccion-texto p {
    margin: 3px 0 0;
    color: #4B5563;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.fc-seccion-contenido {
    min-width: 0;
    padding: 18px;
    box-sizing: border-box;
}

.fc-seccion-acciones {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

@media (max-width: 650px) {
    .fc-seccion-banner {
        padding: 11px;
        gap: 9px;
        flex-wrap: wrap;
    }

    .fc-seccion-contenido {
        padding: 13px;
    }
}
</style>