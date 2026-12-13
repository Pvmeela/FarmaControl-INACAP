<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { ref } from 'vue'
import FooterInstitucional from '@/Components/FooterInstitucional.vue'
import MarcaAcademica from '@/Components/MarcaAcademica.vue'

const animacionesActivas = ref(true)

const entornos = [
    {
        id: 'privada',
        numero: '01',
        categoria: 'GESTIÓN COMERCIAL',
        nombre: 'Farmacia Privada',
        descripcion: 'Gestiona ventas, inventario y procesos comerciales en un entorno farmacéutico profesional.',
        modulos: [
            'Ventas y convenios',
            'Caja diaria',
            'Inventario',
            'Recetas'
        ],
        boton: 'Acceder a Farmacia Privada',
        ruta: '/seleccionar-entorno/privada'
    },
    {
        id: 'cesfam',
        numero: '02',
        categoria: 'ATENCIÓN PRIMARIA · CESFAM',
        nombre: 'Farmacia Asistencial',
        descripcion: 'Gestiona la atención de pacientes, dispensaciones y programas de salud del CESFAM.',
        modulos: [
            'Dispensaciones',
            'Pacientes',
            'Programas de salud',
            'Carros de paro'
        ],
        boton: 'Acceder a Farmacia Asistencial',
        ruta: '/seleccionar-entorno/cesfam'
    }
]
</script>

<template>
    <Head title="FarmaControl | Inicio" />

    <div
        class="fc-nuevo-inicio"
        :class="{ 'animaciones-pausadas': !animacionesActivas }"
    >

        <!-- ENCABEZADO -->

        <header class="inicio-header">

            <div class="inicio-header-contenido">

                <Link href="/" class="inicio-marca">

                    <img
                        :src="'/images/logo-farmacontrol.svg'"
                        alt="FarmaControl"
                        class="inicio-logo-farma"
                    />

                    <div class="inicio-marca-textos">
                        <strong>FarmaControl</strong>
                        <span>Gestión farmacéutica integrada</span>
                    </div>

                </Link>

                <img
                    :src="'/images/logo-inacap.png'"
                    alt="INACAP"
                    class="inicio-logo-inacap"
                />

            </div>

        </header>

        <!-- CONTENIDO PRINCIPAL -->

        <main class="inicio-contenido">

            <section class="inicio-bienvenida">

                <div class="inicio-etiqueta">
                    <span class="inicio-punto"></span>
                    PROYECTO INTEGRADO · 2026
                </div>

                <h1>
                    Una plataforma.<br />
                    Dos entornos de aprendizaje.
                </h1>

                <p>
                    Explora una nueva forma de gestionar la atención
                    farmacéutica.
                    <br class="salto-escritorio" />
                    Selecciona tu entorno de trabajo para comenzar.
                </p>

            </section>

            <!-- SELECCION DE ENTORNOS -->

            <section
                class="inicio-entornos"
                aria-label="Seleccionar entorno farmacéutico"
            >

                <article
                    v-for="entorno in entornos"
                    :key="entorno.id"
                    class="inicio-tarjeta"
                    :class="entorno.id"
                >

                    <div class="tarjeta-categoria">

                        <span class="tarjeta-numero">
                            {{ entorno.numero }}
                        </span>

                        <span class="categoria-separador"></span>

                        {{ entorno.categoria }}

                    </div>

                    <!-- ILUSTRACION FARMACIA PRIVADA -->

                    <div class="tarjeta-ilustracion">

                        <svg
                            v-if="entorno.id === 'privada'"
                            viewBox="0 0 240 180"
                            fill="none"
                            class="ilustracion-principal"
                            aria-hidden="true"
                        >

                            <circle
                                cx="120" cy="90" r="76"
                                fill="#CDE6EF"
                            />

                            <circle
                                cx="120" cy="90" r="63"
                                stroke="#78B6CA"
                                stroke-dasharray="4 6"
                            />

                            <g
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linejoin="round"
                                stroke-linecap="round"
                            >

                                <rect
                                    x="65" y="61"
                                    width="110" height="99"
                                    rx="9" fill="white"
                                />

                                <path
                                    d="M57 63L70 33H170L183 63V79
                                       Q167 94 151 79
                                       Q135 94 120 79
                                       Q104 94 88 79
                                       Q73 94 57 79Z"
                                    fill="#BEDDE8"
                                />

                                <path d="M88 63L97 33M151 63L143 33"/>
                                <path d="M120 33V63M57 63H183"/>

                                <rect
                                    x="79" y="102"
                                    width="34" height="29"
                                    rx="4" fill="#CDE6EF"
                                />

                                <path
                                    d="M130 160V104H159V160"
                                    fill="#CDE6EF"
                                />

                                <path d="M146 130H150"/>

                                <path
                                    d="M115 12H125V21H134V31
                                       H125V40H115V31H106V21H115Z"
                                    fill="white"
                                />

                                <path d="M53 160H187"/>

                                <g class="detalle-flotante">
                                    <rect
                                        x="187" y="105"
                                        width="19" height="43"
                                        rx="9.5"
                                        transform="rotate(24 196 126)"
                                        fill="#CDE6EF"
                                    />
                                    <path d="M185 122L202 130"/>
                                </g>

                                <path d="M30 91V107M22 99H38"/>
                                <path d="M207 44V56M201 50H213"/>

                            </g>

                        </svg>

                        <!-- ILUSTRACION FARMACIA ASISTENCIAL -->

                        <svg
                            v-else
                            viewBox="0 0 240 180"
                            fill="none"
                            class="ilustracion-principal"
                            aria-hidden="true"
                        >

                            <circle
                                cx="120" cy="90" r="76"
                                fill="#DED0F0"
                            />

                            <circle
                                cx="120" cy="90" r="63"
                                stroke="#A58BCB"
                                stroke-dasharray="4 6"
                            />

                            <g
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linejoin="round"
                                stroke-linecap="round"
                            >

                                <rect
                                    x="70" y="29"
                                    width="100" height="131"
                                    rx="9" fill="white"
                                />

                                <path
                                    d="M114 42H126V54H138V66
                                       H126V78H114V66H102V54H114Z"
                                    fill="#A58BCB"
                                />

                                <rect
                                    x="85" y="91"
                                    width="24" height="23"
                                    rx="3" fill="#DED0F0"
                                />

                                <rect
                                    x="131" y="91"
                                    width="24" height="23"
                                    rx="3" fill="#DED0F0"
                                />

                                <path
                                    d="M102 160V129H138V160"
                                    fill="#EDE5F7"
                                />

                                <path d="M120 129V160"/>
                                <path d="M57 160H184"/>

                                <g class="detalle-flotante">

                                    <rect
                                        x="180" y="115"
                                        width="29" height="41"
                                        rx="6" fill="#EDE5F7"
                                    />

                                    <rect
                                        x="185" y="106"
                                        width="19" height="10"
                                        rx="2" fill="#A58BCB"
                                    />

                                    <path d="M194 125V144M185 134H203"/>

                                </g>

                                <path d="M31 49V65M23 57H39"/>
                                <path d="M205 54V66M199 60H211"/>

                            </g>

                        </svg>

                    </div>

                    <!-- INFORMACION -->

                    <div class="tarjeta-informacion">

                        <h2>{{ entorno.nombre }}</h2>

                        <p>{{ entorno.descripcion }}</p>

                        <div class="tarjeta-modulos">

                            <span
                                v-for="modulo in entorno.modulos"
                                :key="modulo"
                            >
                                {{ modulo }}
                            </span>

                        </div>

                    </div>

                    <!-- BOTON DE ACCESO -->

                    <Link
                        :href="entorno.ruta"
                        class="tarjeta-acceso"
                    >

                        <span>{{ entorno.boton }}</span>

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M5 12H19M13 6L19 12L13 18"/>
                        </svg>

                    </Link>

                </article>

            </section>

            <!-- CARACTERISTICAS -->

            <section class="inicio-caracteristicas">

                <div>
                    <svg viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.6">
                        <path d="M12 3L20 6V12C20 17 12 21 12 21
                                 C12 21 4 17 4 12V6Z"/>
                        <path d="M8 12L11 15L16 9"/>
                    </svg>
                    Acceso por roles
                </div>

                <div>
                    <svg viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.6">
                        <rect x="3" y="3" width="7" height="7" rx="2"/>
                        <rect x="14" y="3" width="7" height="7" rx="2"/>
                        <rect x="3" y="14" width="7" height="7" rx="2"/>
                        <rect x="14" y="14" width="7" height="7" rx="2"/>
                    </svg>
                    Gestión integrada
                </div>

                <div>
                    <svg viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.6">
                        <path d="M2 9L12 4L22 9L12 14Z"/>
                        <path d="M6 11V17Q12 22 18 17V11M22 9V17"/>
                    </svg>
                    Simulación académica
                </div>

            </section>

            <!-- CONTROL DE ANIMACIONES -->

            <div class="inicio-preferencias">

                <button
                    type="button"
                    class="control-animaciones"
                    :aria-pressed="!animacionesActivas"
                    @click="animacionesActivas = !animacionesActivas"
                >

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                    >
                        <path
                            v-if="animacionesActivas"
                            d="M9 5V19M15 5V19"
                        />
                        <path
                            v-else
                            d="M8 5L19 12L8 19Z"
                        />
                    </svg>

                    {{ animacionesActivas
                        ? 'Pausar animaciones'
                        : 'Activar animaciones' }}

                </button>

            </div>

        </main>

        <!-- PIE INSTITUCIONAL -->

        <FooterInstitucional variante="completo" />

        <!-- IDENTIFICACION ACADEMICA -->

        <MarcaAcademica />

    </div>
</template>

<style scoped>

/* IDENTIDAD GENERAL */

.fc-nuevo-inicio {
    --inicio-texto: #252C35;
    --inicio-secundario: #737373;

    display: flex;
    flex-direction: column;

    width: 100%;
    min-height: 100dvh;

    box-sizing: border-box;
    background: #F7FAFC;
    color: var(--inicio-texto);

    font-family: "Lato", Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
}

.fc-nuevo-inicio *,
.fc-nuevo-inicio *::before,
.fc-nuevo-inicio *::after {
    box-sizing: border-box;
}

/* ENCABEZADO */

.inicio-header {
    width: 100%;
    background: #FFFFFF;
    border-bottom: 1px solid #EEEEEE;
}

.inicio-header-contenido {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;

    max-width: 1440px;
    margin: 0 auto;
    padding: 22px 5%;
}

.inicio-marca {
    display: flex;
    align-items: center;
    gap: 13px;
    color: inherit;
    text-decoration: none;
}

.inicio-logo-farma {
    display: block;
    width: 48px;
    height: 48px;
    object-fit: contain;
}

.inicio-marca-textos {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.inicio-marca-textos strong {
    color: #252C35;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -.7px;
}

.inicio-marca-textos span {
    color: #737373;
    font-size: 12px;
}

.inicio-logo-inacap {
    display: block;
    width: 125px;
    max-height: 46px;
    object-fit: contain;
}

/* CONTENIDO */

.inicio-contenido {
    width: 100%;
    max-width: 1120px;
    margin: 0 auto;
    padding: 0 30px;
    flex: 1;
}

.inicio-bienvenida {
    text-align: center;
    padding: 58px 0 36px;
}

.inicio-etiqueta {
    display: inline-flex;
    align-items: center;
    gap: 9px;

    padding: 8px 14px;

    background: #F7F7F8;
    border: 1px solid #EAEAEA;
    border-radius: 30px;

    color: #737373;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.8px;
}

.inicio-punto {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #737373;
}

.inicio-bienvenida h1 {
    margin: 22px 0 18px;

    font-size: clamp(32px, 4.3vw, 54px);
    line-height: 1.12;
    font-weight: 800;
    letter-spacing: -1.8px;
    color: #252C35;
}

.inicio-bienvenida p {
    margin: 0;
    color: #737373;
    font-size: 15px;
    line-height: 1.85;
}

/* TARJETAS */

.inicio-entornos {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
    padding: 8px 0 30px;
}

.inicio-tarjeta.privada {
    --tarjeta-color: #234C63;
    --tarjeta-acento: #2C617A;
    --tarjeta-fondo: #CDE6EF;
    --tarjeta-borde: #BFD9E4;
}

.inicio-tarjeta.cesfam {
    --tarjeta-color: #594475;
    --tarjeta-acento: #70568F;
    --tarjeta-fondo: #EDE5F7;
    --tarjeta-borde: #DED0F0;
}

.inicio-tarjeta {
    position: relative;
    display: flex;
    flex-direction: column;

    min-width: 0;
    padding: 26px;

    border: 1px solid var(--tarjeta-borde);
    border-radius: 20px;

    background: linear-gradient(
        145deg,
        var(--tarjeta-fondo),
        #FFFFFF 90%
    );

    transition:
        transform .3s ease,
        box-shadow .3s ease,
        border-color .3s ease;
}

.inicio-tarjeta:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(36,59,83,.09);
    border-color: var(--tarjeta-acento);
}

.tarjeta-categoria {
    display: flex;
    align-items: center;
    gap: 10px;

    color: var(--tarjeta-color);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.1px;
}

.tarjeta-numero {
    font-size: 12px;
    font-weight: 800;
}

.categoria-separador {
    height: 14px;
    width: 1px;
    background: currentColor;
    opacity: .3;
}

/* ILUSTRACIONES */

.tarjeta-ilustracion {
    display: flex;
    align-items: center;
    justify-content: center;

    height: 180px;
    margin: 8px 0;

    color: var(--tarjeta-acento);
}

.ilustracion-principal {
    width: 225px;
    max-width: 100%;
    height: 170px;

    animation: fc-flotar 6s ease-in-out infinite;
}

.cesfam .ilustracion-principal {
    animation-delay: -3s;
}

.detalle-flotante {
    transform-box: fill-box;
    transform-origin: center;
    animation: fc-detalle 5s ease-in-out infinite;
}

@keyframes fc-flotar {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-7px);
    }
}

@keyframes fc-detalle {
    0%, 100% {
        transform: rotate(0deg);
    }
    50% {
        transform: rotate(5deg);
    }
}

/* INFORMACION DE LOS ENTORNOS */

.tarjeta-informacion {
    display: flex;
    flex-direction: column;
    flex: 1;
}

.tarjeta-informacion h2 {
    margin: 8px 0 10px;
    color: var(--tarjeta-color);
    font-size: 28px;
    line-height: 1.2;
    font-weight: 800;
    letter-spacing: -.7px;
}

.tarjeta-informacion p {
    margin: 0;
    color: #647078;
    font-size: 14px;
    line-height: 1.75;
}

.tarjeta-modulos {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin: 20px 0 25px;
}

.tarjeta-modulos span {
    display: inline-flex;
    align-items: center;

    padding: 6px 10px;

    border: 1px solid var(--tarjeta-borde);
    border-radius: 30px;
    background: rgba(255,255,255,.85);

    color: var(--tarjeta-color);
    font-size: 11px;
    font-weight: 600;
}

/* ACCESO */

.tarjeta-acceso {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;

    min-height: 53px;
    width: 100%;
    margin-top: auto;
    padding: 14px 18px;

    border-radius: 10px;
    background: var(--tarjeta-acento);

    color: #FFFFFF;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;

    transition: background .2s ease;
}

.tarjeta-acceso svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    transition: transform .2s ease;
}

.tarjeta-acceso:hover {
    background: var(--tarjeta-color);
    color: #FFFFFF;
}

.tarjeta-acceso:hover svg {
    transform: translateX(3px);
}

/* CARACTERISTICAS */

.inicio-caracteristicas {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;

    gap: 18px 36px;
    padding: 24px 0;

    border-top: 1px solid #EEEEEE;
}

.inicio-caracteristicas > div {
    display: flex;
    align-items: center;
    gap: 8px;

    color: #737373;
    font-size: 13px;
}

.inicio-caracteristicas svg {
    width: 19px;
    height: 19px;
}

/* CONTROL DE ANIMACIONES */

.inicio-preferencias {
    display: flex;
    justify-content: center;
    padding: 0 0 28px;
}

.control-animaciones {
    display: inline-flex;
    align-items: center;
    gap: 6px;

    padding: 7px 12px;

    border: 1px solid #EAEAEA;
    border-radius: 20px;
    background: #FFFFFF;

    color: #737373;
    font-family: inherit;
    font-size: 11px;
    cursor: pointer;
}

.control-animaciones:hover {
    background: #F5F5F5;
    color: #333333;
}

.control-animaciones svg {
    width: 14px;
    height: 14px;
}

.animaciones-pausadas .ilustracion-principal,
.animaciones-pausadas .detalle-flotante {
    animation-play-state: paused;
}

.animaciones-pausadas .inicio-tarjeta,
.animaciones-pausadas .tarjeta-acceso svg {
    transition: none;
}

.animaciones-pausadas .inicio-tarjeta:hover,
.animaciones-pausadas .tarjeta-acceso:hover svg {
    transform: none;
}

/* ESPACIO PARA LA MARCA ACADEMICA */

.fc-nuevo-inicio :deep(.fc-footer-completo) {
    padding-bottom: 100px;
}

/* ACCESIBILIDAD */

a:focus-visible,
button:focus-visible {
    outline: 3px solid #78B6CA;
    outline-offset: 4px;
}

/* RESPONSIVE */

@media (min-width: 1600px) {
    .inicio-contenido {
        max-width: 1200px;
    }

    .inicio-bienvenida {
        padding-top: 75px;
    }
}

@media (max-width: 850px) {
    .inicio-contenido {
        padding: 0 22px;
    }

    .inicio-entornos {
        gap: 16px;
    }

    .inicio-tarjeta {
        padding: 20px;
    }

    .tarjeta-informacion h2 {
        font-size: 24px;
    }

    .tarjeta-categoria {
        font-size: 10px;
        letter-spacing: .5px;
    }

    .tarjeta-acceso {
        font-size: 12px;
    }
}

@media (max-width: 650px) {
    .inicio-header-contenido {
        padding: 18px 20px;
        gap: 12px;
    }

    .inicio-logo-farma {
        width: 38px;
        height: 38px;
    }

    .inicio-marca {
        gap: 8px;
    }

    .inicio-marca-textos strong {
        font-size: 19px;
    }

    .inicio-marca-textos span {
        font-size: 10px;
    }

    .inicio-logo-inacap {
        width: 90px;
    }

    .inicio-contenido {
        padding: 0 18px;
    }

    .inicio-bienvenida {
        padding: 40px 0 28px;
    }

    .inicio-bienvenida h1 {
        font-size: 34px;
        letter-spacing: -1px;
    }

    .inicio-bienvenida p {
        font-size: 14px;
    }

    .salto-escritorio {
        display: none;
    }

    .inicio-entornos {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .tarjeta-ilustracion {
        height: 160px;
    }

    .tarjeta-acceso {
        font-size: 14px;
    }

    .inicio-caracteristicas {
        gap: 15px 22px;
    }

    .inicio-caracteristicas > div {
        font-size: 11px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .ilustracion-principal,
    .detalle-flotante {
        animation: none;
    }

    .inicio-tarjeta,
    .tarjeta-acceso,
    .tarjeta-acceso svg {
        transition: none;
    }

    .inicio-tarjeta:hover {
        transform: none;
    }
}


/* Distribución institucional de los accesos */
@media (min-width: 651px) {
    .inicio-entornos { grid-template-columns: 1fr; gap: 18px; }
    .inicio-tarjeta {
        display: grid;
        grid-template-columns: minmax(150px, 25%) minmax(0, 1fr);
        grid-template-areas: "categoria categoria" "ilustracion informacion" "acceso acceso";
        column-gap: 26px;
        row-gap: 10px;
        padding: 22px 28px;
    }
    .tarjeta-categoria { grid-area: categoria; }
    .tarjeta-ilustracion { grid-area: ilustracion; height: 150px; margin: 0; }
    .ilustracion-principal { height: 150px; }
    .tarjeta-informacion { grid-area: informacion; justify-content: center; }
    .tarjeta-modulos { margin: 14px 0 8px; }
    .tarjeta-acceso { grid-area: acceso; }
    .inicio-bienvenida { padding: 38px 0 26px; }
}
.tarjeta-categoria { background: rgba(255,255,255,.9); border: 1px solid var(--tarjeta-borde); border-radius: 8px; padding: 8px 12px; width: fit-content; max-width: 100%; flex-wrap: wrap; }
.inicio-tarjeta { border-radius: 15px; }
.inicio-etiqueta { background: #fff; }

</style>
