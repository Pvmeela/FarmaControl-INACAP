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
        default: 'M12 5v14 M5 12h14',
    },
    procesando: {
        type: Boolean,
        default: false,
    },
})

defineEmits(['cerrar'])
</script>

<template>
    <section class="fc-formulario-integrado">
        <header class="fc-formulario-cabecera">
            <div class="fc-formulario-icono">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path :d="icono"/>
                </svg>
            </div>

            <div class="fc-formulario-titulos">
                <h2>{{ titulo }}</h2>
                <p v-if="descripcion">{{ descripcion }}</p>
            </div>

            <button
                type="button"
                class="fc-formulario-cerrar"
                aria-label="Cerrar formulario"
                :disabled="procesando"
                @click="$emit('cerrar')"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </header>

        <div class="fc-formulario-contenido">
            <slot/>
        </div>
    </section>
</template>

<style scoped>
.fc-formulario-integrado {
    width: 100%;
    box-sizing: border-box;
    background: #fff;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    margin: 0 0 22px;
    box-shadow: 0 3px 12px rgba(30, 41, 59, .035);
    animation: fc-aparecer .22s ease-out;
}

.fc-formulario-cabecera {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px 24px;
    border-bottom: 1px solid var(--fc-border);
    background: var(--fc-light);
    border-radius: 8px 8px 0 0;
}

.fc-formulario-icono {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: #fff;
    color: var(--fc-primary);
    border: 1px solid var(--fc-border);
    border-radius: 7px;
}

.fc-formulario-icono svg,
.fc-formulario-cerrar svg {
    width: 23px;
    height: 23px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-formulario-titulos {
    flex: 1;
    min-width: 0;
}

.fc-formulario-titulos h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.fc-formulario-titulos p {
    margin: 5px 0 0;
    color: #64748b;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.fc-formulario-cerrar {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: var(--fc-primary);
    background: #fff;
    border: 1px solid var(--fc-border);
    border-radius: 5px;
    cursor: pointer;
}

.fc-formulario-cerrar:hover {
    background: var(--fc-border);
}

.fc-formulario-cerrar:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.fc-formulario-contenido {
    padding: 10px 24px 24px;
    min-width: 0;
}

.fc-formulario-contenido :deep(.med-modal-interior),
.fc-formulario-contenido :deep(.lote-modal-interior) {
    width: 100% !important;
    max-width: none !important;
    margin: 0 !important;
    padding: 0 !important;
}

.fc-formulario-contenido :deep(.formulario) {
    max-width: none !important;
    width: 100% !important;
    box-sizing: border-box;
}

@keyframes fc-aparecer {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 650px) {
    .fc-formulario-cabecera {
        padding: 16px;
    }

    .fc-formulario-contenido {
        padding: 10px 14px 16px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-formulario-integrado {
        animation: none;
    }
}
</style>
