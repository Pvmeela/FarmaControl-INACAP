<script setup>
defineProps({
    titulo: { type: String, default: 'Filtros de búsqueda' },
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Buscar registros...' },
    mostrarBuscador: { type: Boolean, default: true },
    mostrarLimpiar: { type: Boolean, default: true },
    filtrosActivos: { type: Boolean, default: false },
})

defineEmits(['update:modelValue', 'limpiar'])
</script>

<template>
    <section class="fc-filtros">
        <div class="fc-filtros-superior">
            <h3>{{ titulo }}</h3>

            <button
                v-if="mostrarLimpiar && filtrosActivos"
                type="button"
                class="fc-filtros-limpiar"
                @click="$emit('limpiar')"
            >
                Limpiar filtros
            </button>
        </div>

        <div class="fc-filtros-contenido">
            <div v-if="mostrarBuscador" class="fc-filtros-buscador">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8"
                    aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m16 16 4 4"/>
                </svg>

                <input
                    type="search"
                    :value="modelValue"
                    :placeholder="placeholder"
                    :aria-label="placeholder"
                    @input="$emit('update:modelValue', $event.target.value)"
                />
            </div>

            <slot />
        </div>

        <div v-if="$slots.rapidos" class="fc-filtros-rapidos">
            <slot name="rapidos"/>
        </div>

        <div v-if="$slots.resumen" class="fc-filtros-resumen">
            <slot name="resumen"/>
        </div>
    </section>
</template>

<style scoped>
.fc-filtros {
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.fc-filtros-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.fc-filtros-superior h3 {
    margin: 0;
    color: var(--fc-primary);
    font-size: 15px;
    font-weight: 700;
}
.fc-filtros-contenido {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: 12px;
}
.fc-filtros-buscador {
    position: relative;
    flex: 1 1 260px;
    min-width: 0;
}
.fc-filtros-buscador svg {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    width: 19px;
    height: 19px;
    color: var(--fc-primary);
    pointer-events: none;
}
.fc-filtros-buscador input {
    width: 100%;
    min-height: 46px;
    padding: 11px 15px 11px 42px !important;
    box-sizing: border-box;
    border: 1px solid var(--fc-border);
    background: white;
    color: #334155;
    font: inherit;
    font-size: 13px;
    border-radius: 14px !important;
}
.fc-filtros-buscador input::placeholder {
    color: #94a3b8;
}
.fc-filtros-buscador input:focus {
    outline: 2px solid var(--fc-accent);
    outline-offset: 1px;
}
.fc-filtros-limpiar {
    border: 0;
    background: var(--fc-light);
    color: var(--fc-primary);
    padding: 9px 14px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}
.fc-filtros-rapidos {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.fc-filtros-resumen {
    color: #64748b;
    font-size: 12px;
}
@media (max-width: 640px) {
    .fc-filtros {
        padding: 15px;
    }
    .fc-filtros-contenido {
        flex-direction: column;
        align-items: stretch;
    }
    .fc-filtros-buscador {
        flex: auto;
        width: 100%;
    }
    .fc-filtros-contenido :deep(select) {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100%;
        flex: auto !important;
    }
}
</style>
