<script setup>
defineProps({
    texto: { type: String, default: '' },
    tipo: {
        type: String,
        default: 'neutral',
        validator: valor => [
            'primary', 'success', 'warning',
            'danger', 'neutral'
        ].includes(valor),
    },
    mostrarPunto: { type: Boolean, default: true },
})
</script>

<template>
    <span class="fc-estado" :class="'fc-estado--' + tipo">
        <span v-if="mostrarPunto"
            class="fc-estado-punto"
            aria-hidden="true"/>
        <slot>{{ texto }}</slot>
    </span>
</template>

<style scoped>
.fc-estado {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.4;
    white-space: nowrap;
}
.fc-estado-punto {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
    flex-shrink: 0;
}
.fc-estado--primary {
    background: var(--fc-light);
    color: var(--fc-primary);
}
.fc-estado--success {
    background: var(--fc-success-light);
    color: var(--fc-success);
}
.fc-estado--warning {
    background: var(--fc-warning-light);
    color: var(--fc-warning);
}
.fc-estado--danger {
    background: var(--fc-danger-light);
    color: var(--fc-danger);
}
.fc-estado--neutral {
    background: #F1F5F9;
    color: #475569;
}
</style>
