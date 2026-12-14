<script setup>
defineProps({
    ver: { type: Boolean, default: false },
    editar: { type: Boolean, default: false },
    cambiarEstado: { type: Boolean, default: false },
    activo: { type: Boolean, default: true },
    deshabilitado: { type: Boolean, default: false },
})

defineEmits(['ver', 'editar', 'cambiar-estado'])
</script>

<template>
    <div class="fc-acciones-tabla">
        <button v-if="ver"
            type="button"
            class="fc-accion"
            title="Ver detalle"
            aria-label="Ver detalle"
            :disabled="deshabilitado"
            @click.stop="$emit('ver')">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        </button>

        <button v-if="editar"
            type="button"
            class="fc-accion"
            title="Editar registro"
            aria-label="Editar registro"
            :disabled="deshabilitado"
            @click.stop="$emit('editar')">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15Z"/>
            </svg>
        </button>

        <button v-if="cambiarEstado"
            type="button"
            class="fc-accion"
            :class="activo ? 'fc-accion--danger' : 'fc-accion--success'"
            :title="activo ? 'Desactivar' : 'Activar'"
            :aria-label="activo ? 'Desactivar registro' : 'Activar registro'"
            :disabled="deshabilitado"
            @click.stop="$emit('cambiar-estado')">
            <svg v-if="activo" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m6 6 12 12"/>
            </svg>
            <svg v-else viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m8 12 3 3 5-6"/>
            </svg>
        </button>

        <slot />
    </div>
</template>

<style scoped>
.fc-acciones-tabla {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
}
.fc-accion {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
    cursor: pointer;
    transition: background .15s;
}
.fc-accion svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.fc-accion:hover:not(:disabled) {
    background: var(--fc-primary);
    color: white;
}
.fc-accion--danger {
    background: var(--fc-danger-light);
    border-color: var(--fc-danger-border);
    color: var(--fc-danger);
}
.fc-accion--danger:hover:not(:disabled) {
    background: var(--fc-danger);
}
.fc-accion--success {
    background: var(--fc-success-light);
    border-color: var(--fc-success-border);
    color: var(--fc-success);
}
.fc-accion--success:hover:not(:disabled) {
    background: var(--fc-success);
}
.fc-accion:disabled {
    opacity: .45;
    cursor: not-allowed;
}
.fc-accion:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}
</style>
