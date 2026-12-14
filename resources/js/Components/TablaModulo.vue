<script setup>
defineProps({
    etiqueta: {
        type: String,
        default: 'Listado de registros'
    },

    anchoMinimo: {
        type: String,
        default: '760px'
    }
})
</script>

<template>
    <div
        class="fc-tabla-compartida"
        role="region"
        :aria-label="etiqueta"
        tabindex="0"
    >

        <table
            class="fc-tabla"
            :aria-label="etiqueta"
            :style="{
                '--tabla-ancho-minimo': anchoMinimo
            }"
        >

            <slot/>

        </table>

    </div>
</template>

<style scoped>
.fc-tabla-compartida {
    width: 100%;
    min-width: 0;
    max-width: 100%;
    overflow-x: auto;
    background: var(--fc-white);
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    box-sizing: border-box;
    scrollbar-width: thin;
    scrollbar-color: var(--fc-decoracion) var(--fc-background);
}

.fc-tabla {
    width: 100%;
    min-width: var(--tabla-ancho-minimo);
    border-collapse: separate;
    border-spacing: 0;
    font-family: inherit;
    text-align: left;
}

.fc-tabla :deep(thead) {
    background: var(--fc-light);
}

.fc-tabla :deep(th) {
    padding: 13px 15px;
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.4;
    text-align: left;
    white-space: nowrap;
    border-bottom: 1px solid var(--fc-border);
}

.fc-tabla :deep(td) {
    padding: 13px 15px;
    color: var(--fc-text);
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.5;
    vertical-align: middle;
    border-bottom: 1px solid var(--fc-line);
}

.fc-tabla :deep(tbody tr) {
    background: var(--fc-white);
    transition: background .15s ease;
}

.fc-tabla :deep(tbody tr:hover) {
    background: var(--fc-background);
}

.fc-tabla :deep(tbody tr:last-child td) {
    border-bottom: 0;
}

.fc-tabla :deep(th:first-child),
.fc-tabla :deep(td:first-child) {
    padding-left: 18px;
}

.fc-tabla :deep(th:last-child),
.fc-tabla :deep(td:last-child) {
    padding-right: 18px;
}

.fc-tabla :deep(.fc-celda-centro) {
    text-align: center;
}

.fc-tabla :deep(.fc-celda-derecha) {
    text-align: right;
}

.fc-tabla :deep(.fc-celda-acciones) {
    text-align: right;
    white-space: nowrap;
}

.fc-tabla :deep(.fc-celda-vacia) {
    padding: 35px 20px;
    text-align: center;
    color: var(--fc-muted);
}

.fc-tabla-compartida:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 2px;
}

@media (max-width: 650px) {
    .fc-tabla :deep(th),
    .fc-tabla :deep(td) {
        padding: 11px 12px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-tabla :deep(tbody tr) {
        transition: none;
    }
}
</style>