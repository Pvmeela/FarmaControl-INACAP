<script setup>
defineProps({
    titulo: {
        type: String,
        required: true,
    },
    descripcion: {
        type: String,
        default: '',
    },
    icono: {
        type: String,
        default: 'M9 12h6M9 16h6M9 8h6M5 3h14v18H5z',
    },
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
                    <path :d="icono" />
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
                <slot name="acciones" />
            </div>

        </header>

        <div class="fc-seccion-contenido">
            <slot />
        </div>

    </section>
</template>

<style scoped>
.fc-formulario-seccion {
    width: 100%;
    min-width: 0;
    margin-bottom: 20px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: #ffffff;
    overflow: hidden;
    box-sizing: border-box;
    box-shadow: 0 2px 6px rgba(15, 23, 42, .025);
}

.fc-seccion-banner {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    background: linear-gradient(
        110deg,
        var(--fc-light),
        #ffffff
    );
    border-bottom: 1px solid var(--fc-border);
}

.fc-seccion-icono {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #ffffff;
    color: var(--fc-accent);
    border: 1px solid var(--fc-border);
    border-radius: 7px;
}

.fc-seccion-icono svg {
    width: 23px;
    height: 23px;
}

.fc-seccion-texto {
    flex: 1;
    min-width: 0;
}

.fc-seccion-texto h3 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
    line-height: 1.4;
}

.fc-seccion-texto p {
    margin: 5px 0 0;
    color: #64748b;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.fc-seccion-contenido {
    padding: 22px;
}

.fc-seccion-acciones {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

@media (max-width: 650px) {
    .fc-seccion-banner {
        padding: 13px;
        gap: 10px;
        flex-wrap: wrap;
    }

    .fc-seccion-icono {
        width: 36px;
        height: 36px;
    }

    .fc-seccion-icono svg {
        width: 20px;
        height: 20px;
    }

    .fc-seccion-contenido {
        padding: 15px;
    }
}
</style>
