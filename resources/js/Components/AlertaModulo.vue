<script setup>
defineProps({
    titulo: { type: String, default: '' },
    mensaje: { type: String, default: '' },
    tipo: {
        type: String,
        default: 'info',
        validator: valor => [
            'info', 'success', 'warning', 'danger'
        ].includes(valor),
    },
    cerrable: { type: Boolean, default: false },
})

defineEmits(['cerrar'])
</script>

<template>
    <div
        class="fc-alerta"
        :class="'fc-alerta--' + tipo"
        :role="tipo === 'danger' ? 'alert' : 'status'"
    >
        <div class="fc-alerta-icono">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <template v-if="tipo === 'success'">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="m8 12 3 3 5-6"/>
                </template>

                <template v-else-if="tipo === 'warning'">
                    <path d="M12 3 2 20h20L12 3Z"/>
                    <path d="M12 9v5m0 3h.01"/>
                </template>

                <template v-else-if="tipo === 'danger'">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="m9 9 6 6m0-6-6 6"/>
                </template>

                <template v-else>
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v6m0-10h.01"/>
                </template>
            </svg>
        </div>

        <div class="fc-alerta-contenido">
            <strong v-if="titulo">{{ titulo }}</strong>
            <div v-if="mensaje">{{ mensaje }}</div>
            <slot />
        </div>

        <button v-if="cerrable"
            type="button"
            class="fc-alerta-cerrar"
            aria-label="Cerrar alerta"
            @click="$emit('cerrar')">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="m6 6 12 12M18 6 6 18"/>
            </svg>
        </button>
    </div>
</template>

<style scoped>
.fc-alerta {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 15px 17px;
    border: 1px solid;
    border-radius: 11px;
    font-size: 13px;
    line-height: 1.6;
}
.fc-alerta-icono {
    flex-shrink: 0;
    width: 30px;
    height: 30px;
    display: grid;
    place-items: center;
    border-radius: 8px;
    background: white;
}
.fc-alerta svg {
    width: 19px;
    height: 19px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.fc-alerta-contenido {
    flex: 1;
    min-width: 0;
}
.fc-alerta-contenido strong {
    display: block;
    font-size: 13px;
    font-weight: 800;
}
.fc-alerta--info {
    background: var(--fc-light);
    border-color: var(--fc-border);
    color: var(--fc-primary);
}
.fc-alerta--success {
    background: var(--fc-success-light);
    border-color: var(--fc-success-border);
    color: var(--fc-success);
}
.fc-alerta--warning {
    background: var(--fc-warning-light);
    border-color: var(--fc-warning-border);
    color: var(--fc-warning);
}
.fc-alerta--danger {
    background: var(--fc-danger-light);
    border-color: var(--fc-danger-border);
    color: var(--fc-danger);
}
.fc-alerta-cerrar {
    display: grid;
    place-items: center;
    background: transparent;
    border: 0;
    color: inherit;
    cursor: pointer;
    padding: 4px;
}
</style>
