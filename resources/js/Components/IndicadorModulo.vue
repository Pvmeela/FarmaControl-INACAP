<script setup>
import { computed } from 'vue'

const props = defineProps({
    titulo: {
        type: String,
        required: true
    },

    valor: {
        type: [Number, String],
        default: 0
    },

    descripcion: {
        type: String,
        default: ''
    },

    tipo: {
        type: String,
        default: 'neutral',
        validator: valor => [
            'primary',
            'success',
            'warning',
            'danger',
            'neutral'
        ].includes(valor)
    },

    icono: {
        type: String,
        default: ''
    },

    interactivo: {
        type: Boolean,
        default: false
    },

    seleccionado: {
        type: Boolean,
        default: false
    },

    deshabilitado: {
        type: Boolean,
        default: false
    }
})

const emit = defineEmits(['seleccionar'])

const iconos = {
    primary: 'M4 7l8-4 8 4-8 4zM4 12l8 4 8-4M4 17l8 4 8-4',

    success: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M7 12l3 3 7-7',

    warning: 'M12 3L2 21h20L12 3zM12 9v5M12 17h.01',

    danger: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M12 7v6M12 17h.01',

    neutral: 'M6 3h12v18H6zM9 7h6M9 11h6M9 15h4'
}

const iconoActual = computed(() =>
    props.icono || iconos[props.tipo]
)

const clases = computed(() => [
    `is-${props.tipo}`,
    {
        'is-clickable': props.interactivo,
        'is-selected': props.seleccionado
    }
])

function seleccionar() {
    if (props.interactivo && !props.deshabilitado) {
        emit('seleccionar')
    }
}
</script>

<template>
    <component
        :is="interactivo ? 'button' : 'article'"
        class="fc-stat"
        :class="clases"
        :type="interactivo ? 'button' : undefined"
        :disabled="interactivo ? deshabilitado : undefined"
        :aria-pressed="interactivo ? seleccionado : undefined"
        @click="seleccionar"
    >

        <span class="fc-stat-label">
            {{ titulo }}
        </span>

        <span
            class="fc-stat-icon"
            aria-hidden="true"
        >
            <slot name="icono">
                <svg
                    viewBox="0 0 24 24"
                    width="19"
                    height="19"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path :d="iconoActual"/>
                </svg>
            </slot>
        </span>

        <strong class="fc-stat-value">
            {{ valor }}
        </strong>

        <span
            v-if="descripcion"
            class="fc-stat-description"
        >
            {{ descripcion }}
        </span>

    </component>
</template>