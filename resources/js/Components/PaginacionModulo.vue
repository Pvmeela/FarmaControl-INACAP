
<script setup>
defineProps({
    paginaActual: {
        type: Number,
        required: true,
    },
    totalPaginas: {
        type: Number,
        required: true,
    },
    totalRegistros: {
        type: Number,
        required: true,
    },
    primerRegistro: {
        type: Number,
        default: 0,
    },
    ultimoRegistro: {
        type: Number,
        default: 0,
    },
    registrosPorPagina: {
        type: Number,
        default: 10,
    },
    opciones: {
        type: Array,
        default: () => [10, 20, 50],
    },
})

const emit = defineEmits([
    'cambiar-pagina',
    'update:registrosPorPagina',
])
</script>

<template>
    <div class="fc-paginacion">

        <div class="fc-paginacion-info">
            Mostrando
            <strong>{{ primerRegistro }}</strong>
            a
            <strong>{{ ultimoRegistro }}</strong>
            de
            <strong>{{ totalRegistros }}</strong>
            registros
        </div>

        <div class="fc-paginacion-controles">

            <label class="fc-paginacion-filas">
                <span>Filas:</span>

                <select
                    class="fc-input"
                    :value="registrosPorPagina"
                    aria-label="Registros por página"
                    @change="emit(
                        'update:registrosPorPagina',
                        Number($event.target.value)
                    )"
                >
                    <option
                        v-for="opcion in opciones"
                        :key="opcion"
                        :value="opcion"
                    >
                        {{ opcion }}
                    </option>
                </select>
            </label>

            <button
                type="button"
                class="fc-paginacion-boton"
                aria-label="Página anterior"
                :disabled="paginaActual <= 1"
                @click="emit(
                    'cambiar-pagina',
                    paginaActual - 1
                )"
            >
                <svg viewBox="0 0 24 24">
                    <path d="M15 6l-6 6 6 6" />
                </svg>
            </button>

            <span
                class="fc-paginacion-numero"
                aria-live="polite"
            >
                {{ paginaActual }} / {{ totalPaginas }}
            </span>

            <button
                type="button"
                class="fc-paginacion-boton"
                aria-label="Página siguiente"
                :disabled="paginaActual >= totalPaginas"
                @click="emit(
                    'cambiar-pagina',
                    paginaActual + 1
                )"
            >
                <svg viewBox="0 0 24 24">
                    <path d="M9 6l6 6-6 6" />
                </svg>
            </button>

        </div>
    </div>
</template>

<style scoped>
.fc-paginacion {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 18px;
}

.fc-paginacion-info {
    color: var(--fc-muted);
    font-size: 11px;
    line-height: 1.5;
}

.fc-paginacion-info strong {
    color: var(--fc-primary);
    font-weight: 700;
}

.fc-paginacion-controles {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.fc-paginacion-filas {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--fc-muted);
    font-size: 11px;
}

.fc-paginacion-filas select {
    width: 65px;
    min-height: 32px;
    padding: 5px 8px;
    font-size: 11px;
}

.fc-paginacion-boton {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    border-radius: 6px;
    background: var(--fc-white);
    color: var(--fc-primary);
    cursor: pointer;
    transition: background .15s ease;
}

.fc-paginacion-boton svg {
    display: block;
    width: 15px;
    height: 15px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-paginacion-boton:hover:not(:disabled) {
    background: var(--fc-light);
    border-color: var(--fc-decoracion);
}

.fc-paginacion-boton:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.fc-paginacion-boton:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 2px;
}

.fc-paginacion-numero {
    min-width: 40px;
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 700;
    text-align: center;
    font-variant-numeric: tabular-nums;
}

@media (max-width: 550px) {
    .fc-paginacion {
        padding: 12px;
        gap: 10px;
    }

    .fc-paginacion-controles {
        justify-content: flex-start;
        max-width: 100%;
    }
    .fc-paginacion-boton {
        width: 44px;
        height: 44px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-paginacion-boton {
        transition: none;
    }
}
</style>
