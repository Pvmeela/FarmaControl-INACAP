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
        default: 'M12 5v14M5 12h14'
    },

    procesando: {
        type: Boolean,
        default: false
    },

    mostrarCerrar: {
        type: Boolean,
        default: true
    }
})

defineEmits(['cerrar'])
</script>

<template>
    <section class="fc-formulario-integrado">

        <header class="fc-formulario-cabecera">

            <div class="fc-formulario-icono">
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

            <div class="fc-formulario-titulos">

                <h2>{{ titulo }}</h2>

                <p v-if="descripcion">
                    {{ descripcion }}
                </p>

            </div>

            <button
                v-if="mostrarCerrar"
                type="button"
                class="fc-formulario-cerrar"
                aria-label="Cerrar formulario"
                :disabled="procesando"
                @click="$emit('cerrar')"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    aria-hidden="true"
                >
                    <path d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>

        </header>

        <div class="fc-formulario-contenido">
            <slot/>
        </div>

        <footer
            v-if="$slots.acciones"
            class="fc-formulario-pie"
        >
            <slot name="acciones"/>
        </footer>

    </section>
</template>

<style scoped>
.fc-formulario-integrado {
    display: flex;
    flex-direction: column;
    width: 100%;
    min-width: 0;
    margin: 0;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 20px;
    box-sizing: border-box;
    animation: fi-aparecer .2s ease-out;
}

.fc-formulario-cabecera {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 20px;
    margin: 12px 12px 0;
    background: var(--fc-light) !important;
    background-image: none !important;
    border: none !important;
    border-radius: 18px !important;
    color: #111827 !important;
    box-shadow: none !important;
}

.fc-formulario-icono {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    min-width: 44px;
    flex-shrink: 0;
    background: var(--fc-white);
    color: #111827;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
}

.fc-formulario-icono svg {
    display: block;
    width: 22px;
    height: 22px;
}

.fc-formulario-titulos {
    flex: 1;
    min-width: 0;
}

.fc-formulario-titulos h2 {
    margin: 0;
    text-transform: none;
    color: #111827;
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.4;
}

.fc-formulario-titulos p {
    margin: 5px 0 0;
    color: #4B5563;
    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.fc-formulario-cerrar {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    background: var(--fc-white);
    color: #111827;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    cursor: pointer;
    transition: background .15s ease;
}

.fc-formulario-cerrar svg {
    display: block;
    width: 19px;
    height: 19px;
}

.fc-formulario-cerrar:hover:not(:disabled) {
    background: var(--fc-light);
}

.fc-formulario-cerrar:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 2px;
}

.fc-formulario-cerrar:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.fc-formulario-contenido {
    padding: 20px;
    min-width: 0;
    box-sizing: border-box;
}

.fc-formulario-pie {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    padding: 16px 20px;
    background: var(--fc-background);
    border-top: 1px solid var(--fc-border);
    border-radius: 0 0 19px 19px;
}

/* Compatibilidad temporal con formularios existentes */

.fc-formulario-contenido :deep(.med-modal-interior),
.fc-formulario-contenido :deep(.lote-modal-interior) {
    width: 100% !important;
    max-width: none !important;
    margin: 0 !important;
    padding: 0 !important;
}

.fc-formulario-contenido :deep(.formulario) {
    width: 100% !important;
    max-width: none !important;
    box-sizing: border-box;
}

@keyframes fi-aparecer {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 650px) {
    .fc-formulario-cabecera {
        padding: 14px;
        gap: 10px;
    }

    .fc-formulario-icono {
        width: 38px;
        height: 38px;
        min-width: 38px;
    }

    .fc-formulario-contenido {
        padding: 14px;
    }

    .fc-formulario-pie {
        padding: 14px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-formulario-integrado {
        animation: none;
    }

    .fc-formulario-cerrar {
        transition: none;
    }
}
</style>