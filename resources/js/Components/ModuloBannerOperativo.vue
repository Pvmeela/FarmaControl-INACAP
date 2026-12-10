<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

defineProps({
    titulo: {
        type: String,
        required: true
    },
    descripcion: {
        type: String,
        required: true
    },
    icono: {
        type: String,
        required: true
    },
    categoria: {
        type: String,
        default: ''
    },
    indicadorTitulo: {
        type: String,
        default: ''
    },
    indicadorValor: {
        type: [String, Number],
        default: 0
    },
    indicadorDescripcion: {
        type: String,
        default: 'Entorno actual'
    },
    indicadorIcono: {
        type: String,
        default: 'M3 10l9-7 9 7v11H3zM7 21V11h10v10M7 15h10'
    },
    contexto: {
        type: String,
        default: ''
    }
})

const page = usePage()

const cesfam = computed(() =>
    page.props.entorno === 'cesfam'
)
</script>

<template>
    <section class="fc-operativo">

        <!-- IDENTIDAD DEL ENTORNO -->

        <div class="fc-operativo-superior">

            <div class="fc-operativo-entorno">
                <span class="fc-operativo-punto"></span>

                {{ cesfam
                    ? 'FARMACIA ASISTENCIAL · CESFAM'
                    : 'FARMACIA PRIVADA' }}
            </div>

            <span
                v-if="categoria"
                class="fc-operativo-categoria"
            >
                {{ categoria }}
            </span>

        </div>

        <!-- TITULO Y RESUMEN OPERATIVO -->

        <div class="fc-operativo-central">

            <div class="fc-operativo-informacion">

                <div class="fc-operativo-titulo">

                    <div class="fc-operativo-icono">
                        <svg
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <path :d="icono"/>
                        </svg>
                    </div>

                    <h2>{{ titulo }}</h2>

                </div>

                <p>{{ descripcion }}</p>

            </div>

            <article
                v-if="indicadorTitulo"
                class="fc-operativo-resumen"
            >
                <div class="fc-operativo-resumen-superior">

                    <strong>{{ indicadorValor }}</strong>

                    <div class="fc-operativo-resumen-icono">
                        <svg
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <path :d="indicadorIcono"/>
                        </svg>
                    </div>

                </div>

                <span>{{ indicadorTitulo }}</span>

                <small>{{ indicadorDescripcion }}</small>

            </article>

        </div>

        <!-- CONTEXTO Y ACCIONES -->

        <div
            v-if="contexto || $slots.acciones"
            class="fc-operativo-inferior"
        >

            <div
                v-if="contexto"
                class="fc-operativo-contexto"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 3l8 3v6c0 5-4 8-8 10-4-2-8-5-8-10V6zM8 12l3 3 5-6"/>
                </svg>

                <span>{{ contexto }}</span>
            </div>

            <div class="fc-operativo-acciones">
                <slot name="acciones"/>
            </div>

        </div>

    </section>
</template>

<style scoped>

.fc-operativo {
    container-type: inline-size;
    display: flex;
    flex-direction: column;
    gap: 20px;
    width: 100%;
    padding: 24px 28px;
    box-sizing: border-box;
    background: linear-gradient(
        115deg,
        var(--fc-light),
        var(--fc-background)
    );
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    box-shadow: 0 3px 12px rgba(15,23,42,.035);
}

.fc-operativo-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.fc-operativo-entorno {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 12px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: 5px;
    color: var(--fc-primary);
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: .65px;
}

.fc-operativo-punto {
    width: 6px;
    height: 6px;
    border-radius: 1px;
    background: var(--fc-accent);
}

.fc-operativo-categoria {
    color: var(--fc-primary);
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.fc-operativo-central {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(190px, 230px);
    align-items: center;
    gap: 26px;
}

.fc-operativo-informacion {
    min-width: 0;
}

.fc-operativo-titulo {
    display: flex;
    align-items: center;
    gap: 14px;
}

.fc-operativo-icono {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    color: var(--fc-primary);
}

.fc-operativo svg {
    width: 24px;
    height: 24px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fc-operativo-titulo h2 {
    color: var(--fc-primary);
    font-size: calc(25px * var(--fc-font-scale, 1));
    line-height: 1.3;
    font-weight: 800;
    margin: 0;
    overflow-wrap: anywhere;
}

.fc-operativo-informacion p {
    color: #526779;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.7;
    margin: 12px 0 0;
}

.fc-operativo-resumen {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
    padding: 16px 18px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;
    background: white;
    box-shadow: 0 3px 10px rgba(15,23,42,.035);
}

.fc-operativo-resumen-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.fc-operativo-resumen strong {
    font-size: calc(30px * var(--fc-font-scale, 1));
    line-height: 1.2;
    color: var(--fc-primary);
    font-weight: 800;
}

.fc-operativo-resumen-icono {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    border-radius: 7px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.fc-operativo-resumen-icono svg {
    width: 21px;
    height: 21px;
}

.fc-operativo-resumen > span {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.fc-operativo-resumen > small {
    color: #64748b;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.fc-operativo-inferior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding-top: 17px;
    border-top: 1px solid var(--fc-border);
}

.fc-operativo-contexto {
    display: flex;
    align-items: center;
    gap: 9px;
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.fc-operativo-contexto svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.fc-operativo-acciones {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    margin-left: auto;
}

.fc-operativo-acciones :deep(button) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 46px;
    padding: 11px 19px;
    border: 1px solid var(--fc-accent);
    border-radius: 5px;
    background: var(--fc-accent);
    color: white;
    font-family: inherit;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s;
}

.fc-operativo-acciones :deep(button:hover:not(:disabled)) {
    background: var(--fc-hover);
}

.fc-operativo-acciones :deep(button:disabled) {
    opacity: .55;
    cursor: not-allowed;
}

@container (max-width: 580px) {
    .fc-operativo-central {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .fc-operativo-titulo h2 {
        font-size: calc(21px * var(--fc-font-scale, 1));
    }

    .fc-operativo-acciones {
        width: 100%;
    }

    .fc-operativo-acciones :deep(button) {
        width: 100%;
    }
}

@media (max-width: 600px) {
    .fc-operativo {
        padding: 18px;
        gap: 16px;
    }
}

</style>
