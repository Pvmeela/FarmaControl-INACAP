<script setup>
defineProps({
    variante: {
        type: String,
        default: 'compacto'
    }
})

const anio = new Date().getFullYear()
</script>

<template>

    <footer class="fc-footer-institucional"
        :class="'fc-footer-' + variante">

        <template v-if="variante === 'completo'">

            <div class="fc-footer-columnas">

                <section class="fc-footer-identidad">

                    <div class="fc-footer-marca">

                        <div class="fc-footer-icono">

                            <img
                                :src="'/images/logo-farmacontrol.svg'"
                                alt="Logo FarmaControl"
                                class="fc-footer-logo-original"
                            />

                        </div>

                        <div>
                            <h2>FarmaControl</h2>
                            <span>Sistema integrado de gestión farmacéutica</span>
                        </div>

                    </div>

                    <p class="fc-footer-descripcion">
                        Plataforma de simulación académica orientada
                        al aprendizaje y la gestión de procesos
                        farmacéuticos en entornos privados y asistenciales.
                    </p>

                </section>

                <section class="fc-footer-columna">

                    <h3>Desarrollo académico</h3>

                    <p>Proyecto Integrado 2026</p>
                    <p>Analista Programador</p>
                    <p>INACAP · Sede Temuco</p>

                </section>

                <section class="fc-footer-columna">

                    <h3>Entornos de simulación</h3>

                    <div class="fc-footer-entorno privada">
                        <svg viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linejoin="round">
                            <path d="M3 9l2-6h14l2 6v3H3z"/>
                            <path d="M5 12v9h14v-9M10 21v-6h4v6"/>
                        </svg>
                        Farmacia Privada
                    </div>

                    <div class="fc-footer-entorno cesfam">
                        <svg viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linejoin="round">
                            <rect x="4" y="3" width="16" height="18" rx="2"/>
                            <path d="M12 6v6M9 9h6M9 21v-5h6v5"/>
                        </svg>
                        Farmacia Asistencial
                    </div>

                </section>

            </div>

            <div class="fc-footer-inferior">

                <div>
                    <strong>FarmaControl © {{ anio }}</strong>
                    <p>Desarrollado con fines educativos.</p>
                </div>



            </div>

        </template>

        <template v-else>

            <div class="fc-footer-resumen">
                <strong>FarmaControl © {{ anio }}</strong>
                <p>Sistema integrado de gestión farmacéutica</p>
                <span>Proyecto Integrado · INACAP Temuco</span>
            </div>

            <div class="fc-footer-estado">

                <div>
                    <svg viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linejoin="round">
                        <path d="M2 9l10-5 10 5-10 5z"/>
                        <path d="M6 11v6c4 3 8 3 12 0v-6M22 9v7"/>
                    </svg>
                    Uso académico
                </div>

                <span>Entorno de simulación</span>

            </div>

        </template>

    </footer>

</template>

<style scoped>

.fc-footer-institucional {
    --footer-primary: var(--fc-primary, #285574);
    --footer-light: var(--fc-light, #E2EFF7);
    --footer-border: var(--fc-border, #D7E6EF);

    position: relative;
    z-index: 1;
    width: 100%;
    flex-shrink: 0;
    box-sizing: border-box;
    margin-top: auto;
    background: #FFFFFF;
    border-top: 1px solid var(--footer-border);
    color: #64748B;
    font-family: var(--fc-font, 'Lato', Arial, sans-serif);
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.7;
    text-align: left;
}

.fc-footer-institucional * {
    box-sizing: border-box;
}

.fc-footer-institucional p,
.fc-footer-institucional h2,
.fc-footer-institucional h3 {
    margin: 0;
}

.fc-footer-institucional svg {
    width: 19px;
    height: 19px;
    flex-shrink: 0;
}

.fc-footer-completo {
    padding: 30px 5% 20px;
}

.fc-footer-columnas {
    display: grid;
    grid-template-columns: 1.65fr 1fr 1fr;
    gap: 38px;
    max-width: 1200px;
    margin: 0 auto;
}

.fc-footer-marca {
    display: flex;
    align-items: center;
    gap: 12px;
}

.fc-footer-icono {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: var(--footer-light);
    color: var(--footer-primary);
}

.fc-footer-icono svg {
    width: 25px;
    height: 25px;
}

.fc-footer-marca h2 {
    font-size: calc(22px * var(--fc-font-scale, 1));
    color: var(--footer-primary);
    font-weight: 800;
    line-height: 1.3;
}

.fc-footer-marca span {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.fc-footer-descripcion {
    margin-top: 14px !important;
    max-width: 440px;
    line-height: 1.8;
}

.fc-footer-columna h3 {
    margin-bottom: 12px;
    color: var(--footer-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.fc-footer-columna p {
    margin-bottom: 5px;
}

.fc-footer-entorno {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 10px;
}

.fc-footer-entorno.privada svg {
    color: #356B8C;
}

.fc-footer-entorno.cesfam svg {
    color: #427549;
}

.fc-footer-inferior {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    max-width: 1200px;
    margin: 25px auto 0;
    padding-top: 18px;
    border-top: 1px solid var(--footer-border);
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.fc-footer-inferior strong {
    color: #475569;
    font-weight: 700;
}

.fc-footer-academico {
    display: flex;
    flex-direction: column;
    padding: 8px 13px;
    background: #F7FAFC;
    border-left: 2px solid #E30613;
    border-radius: 5px;
}

.fc-footer-compacto {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 18px 26px 60px;
}

.fc-footer-resumen strong {
    color: var(--footer-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 800;
}

.fc-footer-resumen p,
.fc-footer-resumen span,
.fc-footer-estado span {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.fc-footer-estado {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 3px;
}

.fc-footer-estado > div {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--footer-primary);
    font-weight: 700;
}

@media (max-width: 900px) {
    .fc-footer-columnas {
        grid-template-columns: 1fr 1fr;
        gap: 24px;
    }

    .fc-footer-identidad {
        grid-column: 1 / -1;
    }
}

@media (max-width: 550px) {
    .fc-footer-columnas {
        grid-template-columns: 1fr;
        gap: 22px;
    }

    .fc-footer-completo {
        padding: 24px 6% 18px;
    }

    .fc-footer-inferior,
    .fc-footer-compacto {
        flex-direction: column;
        align-items: flex-start;
    }

    .fc-footer-estado {
        align-items: flex-start;
    }
}

/* FC-FOOTER-NEUTRAL */

.fc-footer-institucional {
    --footer-primary: #334155 !important;
    --footer-accent: #475569 !important;
    --footer-light: #F8FAFC !important;
    --footer-border: #E2E8F0 !important;

    background: #FFFFFF !important;
    color: #64748B !important;
    border-top: 1px solid #E2E8F0 !important;
}

.fc-footer-icono {
    width: 48px !important;
    height: 48px !important;
    background: transparent !important;
    border: none !important;
    padding: 0 !important;
}

.fc-footer-logo-original {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: none !important;
}

.fc-footer-marca h2,
.fc-footer-columna h3,
.fc-footer-resumen strong {
    color: #334155 !important;
}

.fc-footer-entorno.privada svg,
.fc-footer-entorno.cesfam svg,
.fc-footer-estado > div,
.fc-footer-estado svg {
    color: #64748B !important;
}

.fc-footer-inferior {
    border-color: #E2E8F0 !important;
}

.fc-footer-academico {
    background: #F8FAFC !important;
    color: #64748B !important;
    border-left: 2px solid #E30613 !important;
}

.fc-footer-academico strong {
    color: #475569 !important;
}

/* FIN FC-FOOTER-NEUTRAL */

</style>
