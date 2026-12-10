<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { ref } from 'vue'

const animacionesActivas = ref(true)

const entornos = [
    {
        id: 'privada',
        nombre: 'Farmacia Privada',
        descripcion: 'Entorno de simulación farmacéutica comercial.',
        boton: 'Ingresar a Farmacia Privada',
        ruta: '/seleccionar-entorno/privada',
    },
    {
        id: 'cesfam',
        nombre: 'Farmacia Asistencial',
        descripcion: 'Entorno de atención primaria de salud · CESFAM.',
        boton: 'Ingresar a Farmacia Asistencial (CESFAM)',
        ruta: '/seleccionar-entorno/cesfam',
    },
]
</script>

<template>
    <Head title="Inicio | FarmaControl" />

    <main
        class="fc-inicio"
        :class="{ 'animacion-pausada': !animacionesActivas }"
    >

        <!-- FONDO Y FIGURAS FARMACÉUTICAS -->

        <div class="fondo-degradado" aria-hidden="true"></div>

        <div class="decoraciones" aria-hidden="true">

            <div class="orbita orbita-uno"></div>
            <div class="orbita orbita-dos"></div>
            <div class="orbita orbita-tres"></div>

            <!-- CÁPSULA IZQUIERDA -->

            <svg
                class="figura capsula-uno"
                viewBox="0 0 100 200"
            >
                <rect
                    x="10" y="10"
                    width="80" height="180"
                    rx="40"
                    fill="currentColor"
                    fill-opacity=".08"
                    stroke="currentColor"
                    stroke-opacity=".6"
                    stroke-width="2"
                />

                <path
                    d="M10 100H90V150A40 40 0 0 1 10 150Z"
                    fill="currentColor"
                    fill-opacity=".20"
                />

                <path
                    d="M10 100H90"
                    stroke="currentColor"
                    stroke-opacity=".6"
                    stroke-width="2"
                />
            </svg>

            <!-- FRASCO DERECHO -->

            <svg
                class="figura frasco"
                viewBox="0 0 100 140"
            >
                <rect
                    x="20" y="30"
                    width="60" height="100"
                    rx="12"
                    fill="currentColor"
                    fill-opacity=".10"
                    stroke="currentColor"
                    stroke-width="2"
                />

                <rect
                    x="26" y="10"
                    width="48" height="24"
                    rx="5"
                    fill="currentColor"
                    fill-opacity=".25"
                />

                <rect
                    x="20" y="58"
                    width="60" height="45"
                    fill="currentColor"
                    fill-opacity=".15"
                />

                <path
                    d="M50 68V93M37 80H63"
                    stroke="currentColor"
                    stroke-width="5"
                    stroke-linecap="round"
                />
            </svg>

            <!-- COMPRIMIDOS -->

            <svg
                class="figura comprimido-uno"
                viewBox="0 0 80 80"
            >
                <circle
                    cx="40" cy="40" r="33"
                    fill="currentColor"
                    fill-opacity=".08"
                    stroke="currentColor"
                    stroke-width="2"
                />

                <path
                    d="M17 63L63 17"
                    stroke="currentColor"
                    stroke-width="2"
                />
            </svg>

            <svg
                class="figura comprimido-dos"
                viewBox="0 0 80 80"
            >
                <circle
                    cx="40" cy="40" r="33"
                    fill="currentColor"
                    fill-opacity=".08"
                    stroke="currentColor"
                    stroke-width="2"
                />

                <path
                    d="M17 63L63 17"
                    stroke="currentColor"
                    stroke-width="2"
                />
            </svg>

            <!-- CÁPSULA PEQUEÑA -->

            <svg
                class="figura capsula-dos"
                viewBox="0 0 80 150"
                fill="none"
            >
                <rect
                    x="15" y="10"
                    width="50" height="130"
                    rx="25"
                    stroke="currentColor"
                    stroke-width="2"
                />

                <path
                    d="M15 75H65"
                    stroke="currentColor"
                    stroke-width="2"
                />
            </svg>

            <!-- CRUCES FARMACÉUTICAS -->

            <svg
                class="figura cruz cruz-uno"
                viewBox="0 0 40 40"
            >
                <path
                    d="M15 3H25V15H37V25H25V37H15V25H3V15H15Z"
                    fill="currentColor"
                />
            </svg>

            <svg
                class="figura cruz cruz-dos"
                viewBox="0 0 40 40"
            >
                <path
                    d="M15 3H25V15H37V25H25V37H15V25H3V15H15Z"
                    fill="currentColor"
                />
            </svg>

        </div>

        <!-- ENCABEZADO -->

        <header class="encabezado">

            <div class="marca-farma">

                <img
                    :src="'/images/logo-farmacontrol.svg'"
                    alt="Logo FarmaControl"
                    class="logo-farma"
                />

                <div class="identidad">

                    <span class="nombre-marca">
                        FarmaControl
                    </span>

                    <span class="subtitulo-marca">
                        Gestión farmacéutica integrada
                    </span>

                </div>

            </div>

            <div class="marca-institucional">

                <img
                    :src="'/images/logo-inacap.png'"
                    alt="INACAP"
                    class="logo-inacap"
                />

            </div>

        </header>

        <!-- CONTENIDO PRINCIPAL -->

        <div class="contenido-principal">

            <!-- PRESENTACIÓN SUPERIOR -->

            <section class="presentacion">

                <p class="sobre-titulo">
                    SISTEMA INTEGRADO DE GESTIÓN
                </p>

                <h1>
                    La farmacia del futuro comienza aquí.
                </h1>

                <p class="texto-presentacion">
                    Aprende, gestiona y transforma la atención farmacéutica
                    en un entorno de simulación profesional.
                </p>

            </section>

            <!-- SELECCIÓN DE ENTORNOS -->

            <section
                class="seleccion-entornos"
                aria-label="Selección de entorno de trabajo"
            >

                <div class="titulo-seleccion">

                    <h2>
                        Selecciona tu entorno de trabajo
                    </h2>

                    <p>
                        Elige la farmacia a la que deseas ingresar.
                    </p>

                </div>

                <div class="entornos-grid">

                    <article
                        v-for="entorno in entornos"
                        :key="entorno.id"
                        class="tarjeta-entorno"
                        :data-entorno="entorno.id"
                    >

                        <div class="informacion-entorno">

                            <!-- ICONO FARMACIA PRIVADA -->

                            <svg
                                v-if="entorno.id === 'privada'"
                                class="icono-entorno"
                                viewBox="0 0 48 48"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M8 19L12 6H36L40 19"/>
                                <path d="M8 19V23Q12 30 19 23Q24 30 29 23Q36 30 40 23V19"/>
                                <path d="M8 19H40"/>
                                <path d="M12 27V42H36V27"/>
                                <path d="M20 42V31H28V42"/>
                                <path d="M24 9V15M21 12H27"/>
                            </svg>

                            <!-- ICONO FARMACIA ASISTENCIAL -->

                            <svg
                                v-else
                                class="icono-entorno"
                                viewBox="0 0 48 48"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <rect
                                    x="11" y="5"
                                    width="26" height="37"
                                    rx="3"
                                />

                                <path d="M5 42H43"/>
                                <path d="M24 11V23M18 17H30"/>
                                <path d="M19 42V31H29V42"/>
                                <path d="M15 27H17M31 27H33"/>
                            </svg>

                            <div class="texto-entorno">

                                <h3>{{ entorno.nombre }}</h3>

                                <p>{{ entorno.descripcion }}</p>

                            </div>

                        </div>

                        <!-- BOTÓN DE INGRESO -->

                        <Link
                            :href="entorno.ruta"
                            class="boton-ingresar"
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
                                <path d="M5 12H19M12 5L19 12L12 19"/>
                            </svg>

                        </Link>

                    </article>

                </div>

            </section>

        </div>

        <!-- PIE DE PÁGINA -->

        <footer class="pie-pagina">

            <div class="proyecto">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M2 10L12 5L22 10L12 15Z"/>
                    <path d="M6 12V17Q12 22 18 17V12"/>
                    <path d="M22 10V16"/>
                </svg>

                <span>Proyecto Integrado · INACAP</span>

            </div>

            <button
                type="button"
                class="boton-animacion"
                :title="animacionesActivas
                    ? 'Pausar animaciones'
                    : 'Activar animaciones'"
                :aria-label="animacionesActivas
                    ? 'Pausar animaciones'
                    : 'Activar animaciones'"
                :aria-pressed="!animacionesActivas"
                @click="animacionesActivas = !animacionesActivas"
            >

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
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

            </button>

            <div class="marca-agua">

                <strong>Uso académico · INACAP</strong>

                <span>
                    Sistema de simulación · Sin validez legal
                </span>

            </div>

        </footer>

    </main>
</template>

<style scoped>

/* ==========================================
   IDENTIDAD VISUAL GENERAL
   ========================================== */

.fc-inicio {
    --fc-azul: #172554;
    --fc-azul-acento: #1D4ED8;
    --fc-azul-hover: #1E40AF;

    --fc-violeta: #665579;
    --fc-violeta-hover: #51435F;

    --fc-fondo: #F1F5F9;
    --fc-texto: #172033;

    position: fixed;
    inset: 0;

    display: flex;
    flex-direction: column;

    width: 100%;
    height: 100vh;
    height: 100dvh;

    overflow: hidden;
    isolation: isolate;

    background: var(--fc-fondo);

    font-family: var(--fc-font);
    color: var(--fc-texto);
}

.fc-inicio * {
    box-sizing: border-box;
}

/* ==========================================
   DEGRADADO CONTINUO
   SIN SEPARACIONES HORIZONTALES
   ========================================== */

.fondo-degradado {
    position: absolute;
    inset: 0;

    z-index: -3;

    background:
        linear-gradient(
            180deg,
            #172554 0%,
            #1A2E70 14%,
            #1E40AF 27%,
            #496CC4 38%,
            #91A8DB 48%,
            #D3DFF1 58%,
            #F1F5F9 72%,
            #F1F5F9 100%
        );

    pointer-events: none;
}

/* ==========================================
   ENCABEZADO INSTITUCIONAL
   ========================================== */

.encabezado {
    position: relative;
    z-index: 2;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 25px;

    width: 100%;

    padding: 30px clamp(30px, 5vw, 100px);
}

.marca-farma {
    display: flex;
    align-items: center;

    gap: 15px;
}

.logo-farma {
    display: block;

    width: 53px;
    height: 53px;

    object-fit: contain;
}

.identidad {
    display: flex;
    flex-direction: column;

    gap: 5px;
}

.nombre-marca {
    color: #FFFFFF;

    font-size: calc(28px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.1;
}

.subtitulo-marca {
    color: #DBEAFE;

    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 400;
}

.marca-institucional {
    display: flex;
    align-items: center;
    justify-content: center;

    padding: 13px 20px;

    border-radius: 10px;

    background: #FFFFFF;

    box-shadow:
        0 5px 20px rgba(15, 23, 42, .08);
}

.logo-inacap {
    display: block;

    width: 135px;
    height: auto;
    max-height: 45px;

    object-fit: contain;
}

/* ==========================================
   CONTENIDO PRINCIPAL
   ========================================== */

.contenido-principal {
    position: relative;
    z-index: 1;

    display: flex;
    flex-direction: column;
    justify-content: center;

    flex: 1;
    min-height: 0;

    width: 100%;
    max-width: 1440px;

    margin: 0 auto;
    padding: 0 55px 20px;
}

/* ==========================================
   PRESENTACIÓN SUPERIOR
   ========================================== */

.presentacion {
    width: 100%;
    max-width: 1100px;

    margin: 0 auto;

    padding: 12px 0 55px;

    text-align: center;
}

.sobre-titulo {
    margin: 0 0 20px;

    color: #C7D2FE;

    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: 2.5px;
}

.presentacion h1 {
    margin: 0;

    color: #FFFFFF;

    font-size: clamp(35px, 3.7vw, 64px);
    font-weight: 750;
    line-height: 1.15;
    letter-spacing: -1.8px;

    text-wrap: balance;

    text-shadow:
        0 3px 15px rgba(23, 37, 84, .12);
}

.texto-presentacion {
    max-width: 730px;

    margin: 20px auto 0;

    color: #FFFFFF;

    font-size: calc(16px * var(--fc-font-scale, 1));
    line-height: 1.8;

    text-wrap: balance;
}

/* ==========================================
   SELECCIÓN DE ENTORNOS
   ========================================== */

.seleccion-entornos {
    width: 100%;
    max-width: 1150px;

    margin: 0 auto;
}

.titulo-seleccion {
    margin-bottom: 25px;

    text-align: center;
}

.titulo-seleccion h2 {
    margin: 0;

    color: #172554;

    font-size: clamp(23px, 2.2vw, 32px);
    font-weight: 700;
    letter-spacing: -.7px;
}

.titulo-seleccion p {
    margin: 9px 0 0;

    color: #475569;

    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.entornos-grid {
    display: grid;

    grid-template-columns:
        minmax(0, 1fr)
        minmax(0, 1fr);

    gap: 26px;
}

/* ==========================================
   COLORES FARMACIA PRIVADA
   ========================================== */

.tarjeta-entorno[data-entorno="privada"] {
    --entorno-primary: #172554;
    --entorno-accent: #1D4ED8;
    --entorno-hover: #1E40AF;
    --entorno-border: #DBEAFE;

    --entorno-fondo:
        linear-gradient(
            180deg,
            #FFFFFF 0%,
            #FFFFFF 30%,
            #F5F9FF 65%,
            #EAF2FC 100%
        );
}

/* ==========================================
   COLORES FARMACIA ASISTENCIAL
   ========================================== */

.tarjeta-entorno[data-entorno="cesfam"] {
    --entorno-primary: #665579;
    --entorno-accent: #665579;
    --entorno-hover: #51435F;
    --entorno-border: #E6E0EF;

    --entorno-fondo:
        linear-gradient(
            180deg,
            #FFFFFF 0%,
            #FFFFFF 30%,
            #F9F6FC 65%,
            #F1EAF9 100%
        );
}

/* ==========================================
   RECUADROS SIN FRANJAS DE COLOR
   ========================================== */

.tarjeta-entorno {
    position: relative;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    min-width: 0;
    min-height: 225px;

    padding: 35px 32px 28px;

    border: 1px solid var(--entorno-border);
    border-radius: 20px;

    background: var(--entorno-fondo);

    box-shadow:
        0 15px 35px rgba(15, 23, 42, .08),
        0 3px 8px rgba(15, 23, 42, .03);

    transition:
        transform .3s ease,
        box-shadow .3s ease,
        border-color .3s ease;
}

.tarjeta-entorno:hover {
    transform: translateY(-5px);

    border-color: var(--entorno-accent);

    box-shadow:
        0 20px 40px rgba(15, 23, 42, .12);
}

/* ==========================================
   INFORMACIÓN DE CADA FARMACIA
   ========================================== */

.informacion-entorno {
    display: flex;
    align-items: center;

    gap: 22px;
}

.icono-entorno {
    display: block;

    width: 62px;
    height: 62px;

    flex-shrink: 0;

    color: var(--entorno-primary);
}

.texto-entorno {
    min-width: 0;
}

.texto-entorno h3 {
    margin: 0;

    color: var(--entorno-primary);

    font-size: clamp(23px, 2vw, 30px);
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -.6px;
}

.texto-entorno p {
    margin: 10px 0 0;

    color: #64748B;

    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

/* ==========================================
   BOTONES DE INGRESO
   ========================================== */

.boton-ingresar {
    display: flex;
    align-items: center;
    justify-content: center;

    gap: 14px;

    width: 100%;
    min-height: 53px;

    margin-top: 30px;
    padding: 15px 20px;

    border-radius: 9px;

    background: var(--entorno-primary);

    color: #FFFFFF;

    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 600;
    line-height: 1.4;

    text-align: center;
    text-decoration: none;

    transition:
        background .25s ease,
        box-shadow .25s ease;
}

.boton-ingresar:hover {
    background: var(--entorno-hover);

    color: #FFFFFF;

    box-shadow:
        0 6px 18px rgba(15, 23, 42, .14);
}

.boton-ingresar svg {
    width: 19px;
    height: 19px;

    flex-shrink: 0;

    transition: transform .25s ease;
}

.boton-ingresar:hover svg {
    transform: translateX(4px);
}

/* ==========================================
   FIGURAS FARMACÉUTICAS ANIMADAS
   ========================================== */

.decoraciones {
    position: absolute;
    inset: 0;

    z-index: -2;

    overflow: hidden;
    pointer-events: none;
}

.figura {
    position: absolute;

    animation: flotar 14s ease-in-out infinite;
}

.capsula-uno {
    top: 15%;
    left: 4%;

    width: clamp(70px, 8vw, 135px);

    opacity: .36;

    --rotacion: -35deg;

    animation-delay: -2s;
}

.frasco {
    top: 16%;
    right: 5%;

    width: clamp(80px, 8vw, 140px);

    opacity: .30;

    --rotacion: 16deg;

    animation-delay: -5s;
}

.comprimido-uno {
    top: 38%;
    left: 13%;

    width: 65px;

    opacity: .25;

    --rotacion: 10deg;

    animation-delay: -7s;
}

.comprimido-dos {
    top: 37%;
    right: 13%;

    width: 55px;

    opacity: .25;

    --rotacion: -15deg;

    animation-delay: -3s;
}

.capsula-dos {
    top: 7%;
    right: 24%;

    width: 48px;

    opacity: .14;

    --rotacion: 35deg;

    animation-delay: -6s;
}

.cruz {
    width: 25px;
    opacity: .16;
}

.cruz-uno {
    top: 13%;
    left: 23%;

    --rotacion: 12deg;

    animation-delay: -4s;
}

.cruz-dos {
    top: 34%;
    right: 4%;

    --rotacion: -15deg;

    animation-delay: -8s;
}

/* ÓRBITAS DECORATIVAS */

.orbita {
    position: absolute;

    width: 650px;
    height: 650px;

    border: 1px solid rgba(255, 255, 255, .07);
    border-radius: 50%;
}

.orbita-uno {
    top: -380px;
    left: -180px;
}

.orbita-dos {
    top: -300px;
    right: -200px;
}

.orbita-tres {
    top: -520px;
    left: 30%;

    width: 850px;
    height: 850px;
}

/* MOVIMIENTO SUAVE */

@keyframes flotar {
    0%, 100% {
        transform:
            translateY(0)
            rotate(var(--rotacion, 0deg));
    }

    50% {
        transform:
            translateY(-18px)
            rotate(calc(var(--rotacion, 0deg) + 5deg));
    }
}

.animacion-pausada .figura {
    animation-play-state: paused;
}

/* ==========================================
   PIE DE PÁGINA
   ========================================== */

.pie-pagina {
    position: relative;
    z-index: 2;

    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: center;

    gap: 20px;

    width: 100%;

    padding: 14px 30px 18px;
}

.proyecto {
    display: flex;
    align-items: center;

    gap: 9px;

    color: #64748B;

    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.proyecto svg {
    width: 20px;
    height: 20px;

    flex-shrink: 0;
}

/* ==========================================
   CONTROL DE ANIMACIONES
   ========================================== */

.boton-animacion {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 36px;
    height: 36px;

    border: 1px solid #DCE4EF;
    border-radius: 9px;

    background: rgba(255, 255, 255, .65);

    color: #64748B;

    cursor: pointer;

    transition:
        background .2s ease,
        color .2s ease;
}

.boton-animacion:hover {
    background: #FFFFFF;
    color: #172554;
}

.boton-animacion svg {
    width: 16px;
    height: 16px;
}

/* ==========================================
   MARCA DE AGUA ACADÉMICA
   ========================================== */

.marca-agua {
    justify-self: end;

    display: flex;
    flex-direction: column;
    align-items: flex-end;

    gap: 4px;

    padding: 9px 13px;

    border-left: 3px solid #E30613;
    border-radius: 7px;

    background: rgba(255, 255, 255, .85);

    color: #64748B;

    font-size: calc(10px * var(--fc-font-scale, 1));
    line-height: 1.4;

    pointer-events: none;
    user-select: none;
}

.marca-agua strong {
    font-weight: 600;
}

/* ==========================================
   ACCESIBILIDAD
   ========================================== */

button:focus-visible,
a:focus-visible {
    outline: 3px solid #60A5FA;
    outline-offset: 4px;
}

/* ==========================================
   COMPUTADORES PORTÁTILES
   ========================================== */

@media (max-height: 850px) {

    .encabezado {
        padding-top: 22px;
        padding-bottom: 22px;
    }

    .logo-farma {
        width: 45px;
        height: 45px;
    }

    .nombre-marca {
        font-size: calc(25px * var(--fc-font-scale, 1));
    }

    .logo-inacap {
        width: 120px;
    }

    .presentacion {
        padding-top: 5px;
        padding-bottom: 40px;
    }

    .presentacion h1 {
        font-size: clamp(32px, 3.5vw, 54px);
    }

    .sobre-titulo {
        margin-bottom: 15px;
    }

    .texto-presentacion {
        margin-top: 15px;
        font-size: calc(15px * var(--fc-font-scale, 1));
    }

    .titulo-seleccion {
        margin-bottom: 20px;
    }

    .tarjeta-entorno {
        min-height: 200px;

        padding: 27px 28px 24px;
    }

    .icono-entorno {
        width: 53px;
        height: 53px;
    }

    .boton-ingresar {
        margin-top: 24px;
        min-height: 49px;
    }
}

/* ==========================================
   PANTALLAS DE MENOR ALTURA
   ========================================== */

@media (max-height: 680px) and (min-width: 901px) {

    .encabezado {
        padding-top: 15px;
        padding-bottom: 15px;
    }

    .logo-farma {
        width: 38px;
        height: 38px;
    }

    .nombre-marca {
        font-size: calc(23px * var(--fc-font-scale, 1));
    }

    .subtitulo-marca {
        font-size: calc(10px * var(--fc-font-scale, 1));
    }

    .marca-institucional {
        padding: 8px 14px;
    }

    .logo-inacap {
        width: 105px;
    }

    .presentacion {
        padding: 0 0 28px;
    }

    .sobre-titulo {
        margin-bottom: 10px;
        font-size: calc(10px * var(--fc-font-scale, 1));
    }

    .presentacion h1 {
        font-size: clamp(30px, 3vw, 43px);
    }

    .texto-presentacion {
        margin-top: 10px;
        font-size: calc(13px * var(--fc-font-scale, 1));
    }

    .titulo-seleccion {
        margin-bottom: 15px;
    }

    .titulo-seleccion h2 {
        font-size: calc(24px * var(--fc-font-scale, 1));
    }

    .titulo-seleccion p {
        margin-top: 5px;
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .tarjeta-entorno {
        min-height: 170px;

        padding: 20px 24px;
    }

    .icono-entorno {
        width: 43px;
        height: 43px;
    }

    .texto-entorno h3 {
        font-size: calc(23px * var(--fc-font-scale, 1));
    }

    .texto-entorno p {
        margin-top: 6px;
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .boton-ingresar {
        min-height: 43px;

        margin-top: 17px;
        padding: 10px 14px;

        font-size: calc(13px * var(--fc-font-scale, 1));
    }

    .pie-pagina {
        padding-top: 5px;
        padding-bottom: 8px;
    }
}

/* ==========================================
   TABLETS
   ========================================== */

@media (max-width: 1100px) {

    .contenido-principal {
        padding-left: 30px;
        padding-right: 30px;
    }

    .entornos-grid {
        gap: 18px;
    }

    .tarjeta-entorno {
        padding-left: 23px;
        padding-right: 23px;
    }

    .informacion-entorno {
        gap: 15px;
    }

    .texto-entorno h3 {
        font-size: calc(24px * var(--fc-font-scale, 1));
    }

    .texto-entorno p {
        font-size: calc(13px * var(--fc-font-scale, 1));
    }

    .capsula-uno,
    .frasco {
        opacity: .18;
    }
}

/* ==========================================
   DISPOSITIVOS MÓVILES
   ========================================== */

@media (max-width: 900px), (max-height: 540px) {

    .fc-inicio {
        display: block;

        overflow-y: auto;
        overflow-x: hidden;
    }

    .fondo-degradado {
        height: 650px;

        background:
            linear-gradient(
                180deg,
                #172554 0%,
                #1E40AF 30%,
                #6C8BD1 50%,
                #D3DFF1 70%,
                #F1F5F9 100%
            );
    }

    .encabezado {
        padding: 25px;
    }

    .logo-farma {
        width: 40px;
        height: 40px;
    }

    .nombre-marca {
        font-size: calc(23px * var(--fc-font-scale, 1));
    }

    .subtitulo-marca {
        font-size: calc(10px * var(--fc-font-scale, 1));
    }

    .logo-inacap {
        width: 100px;
    }

    .marca-institucional {
        padding: 10px 13px;
    }

    .contenido-principal {
        padding: 20px 25px 35px;
    }

    .presentacion {
        padding: 15px 0 55px;
    }

    .presentacion h1 {
        font-size: clamp(30px, 5vw, 44px);
    }

    .texto-presentacion {
        font-size: calc(14px * var(--fc-font-scale, 1));
    }

    .entornos-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .seleccion-entornos {
        max-width: 600px;
    }

    .tarjeta-entorno {
        min-height: 190px;
        padding: 25px;
    }

    .titulo-seleccion h2 {
        font-size: calc(25px * var(--fc-font-scale, 1));
    }

    .pie-pagina {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;

        padding: 15px 25px;
    }

    .marca-agua {
        margin-left: auto;
    }

    .figura {
        opacity: .13;
    }
}

@media (max-width: 480px) {

    .encabezado {
        padding: 20px 16px;
        gap: 10px;
    }

    .marca-farma {
        gap: 8px;
    }

    .nombre-marca {
        font-size: calc(20px * var(--fc-font-scale, 1));
    }

    .logo-farma {
        width: 35px;
        height: 35px;
    }

    .subtitulo-marca {
        font-size: 8px;
    }

    .logo-inacap {
        width: 80px;
    }

    .marca-institucional {
        padding: 8px 10px;
    }

    .contenido-principal {
        padding-left: 18px;
        padding-right: 18px;
    }

    .presentacion h1 {
        font-size: calc(33px * var(--fc-font-scale, 1));
    }

    .sobre-titulo {
        font-size: calc(9px * var(--fc-font-scale, 1));
        letter-spacing: 1.5px;
    }

    .tarjeta-entorno {
        padding: 22px 20px;
    }

    .icono-entorno {
        width: 42px;
        height: 42px;
    }

    .texto-entorno h3 {
        font-size: calc(22px * var(--fc-font-scale, 1));
    }

    .texto-entorno p {
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .boton-ingresar {
        font-size: calc(13px * var(--fc-font-scale, 1));
    }

    .proyecto {
        font-size: calc(10px * var(--fc-font-scale, 1));
    }
}

/* ==========================================
   MOVIMIENTO REDUCIDO
   ========================================== */

@media (prefers-reduced-motion: reduce) {

    .figura {
        animation: none;
    }

    .boton-animacion {
        display: none;
    }

    .tarjeta-entorno,
    .boton-ingresar,
    .boton-ingresar svg {
        transition: none;
    }

    .tarjeta-entorno:hover,
    .boton-ingresar:hover svg {
        transform: none;
    }
}


/* ==========================================
   FC-INICIO-MINIMALISTA
   ========================================== */

.fc-inicio {
    --fc-fondo: #FFFFFF;
    --fc-texto: #244B68;

    background: #FFFFFF;
    color: #244B68;
}

/* FONDO BLANCO CON ILUMINACION PASTEL */

.fondo-degradado {
    height: 100%;

    background:
        radial-gradient(
            ellipse at 0% 42%,
            rgba(184, 215, 232, .65) 0%,
            rgba(226, 239, 247, .35) 23%,
            transparent 48%
        ),
        radial-gradient(
            ellipse at 100% 45%,
            rgba(198, 237, 195, .65) 0%,
            rgba(228, 253, 225, .35) 23%,
            transparent 48%
        ),
        #FFFFFF;
}

/* ENCABEZADO */

.nombre-marca {
    color: #285574;
}

.subtitulo-marca {
    color: #64748B;
}

.marca-institucional {
    background: #FFFFFF;
    border: 1px solid #E8EDF2;
    box-shadow: 0 3px 12px rgba(15, 23, 42, .04);
}

/* PRESENTACION */

.presentacion {
    padding-bottom: 35px;
}

.sobre-titulo {
    color: #52778D;
}

.presentacion h1 {
    color: #244B68;
    text-shadow: none;
}

.texto-presentacion {
    color: #64748B;
}

.titulo-seleccion {
    margin-bottom: 24px;
}

.titulo-seleccion h2 {
    color: #244B68;
}

.titulo-seleccion p {
    color: #64748B;
}

/* RECUADROS PRINCIPALES */

.seleccion-entornos {
    max-width: 1320px;
}

.entornos-grid {
    gap: 28px;
}

.tarjeta-entorno[data-entorno="privada"] {
    --entorno-primary: #285574;
    --entorno-accent: #356B8C;
    --entorno-hover: #244B68;
    --entorno-border: #B8D7E8;

    --entorno-fondo: linear-gradient(
        180deg,
        #FFFFFF 0%,
        #F5F9FC 45%,
        #E2EFF7 100%
    );
}

.tarjeta-entorno[data-entorno="cesfam"] {
    --entorno-primary: #315F39;
    --entorno-accent: #427549;
    --entorno-hover: #254B2C;
    --entorno-border: #C6EDC3;

    --entorno-fondo: linear-gradient(
        180deg,
        #FFFFFF 0%,
        #F5FBF4 45%,
        #E4FDE1 100%
    );
}

.tarjeta-entorno {
    min-height: 320px;

    padding: 32px 35px 28px;

    border-radius: 18px;

    box-shadow:
        0 12px 35px rgba(15, 23, 42, .06);
}

.tarjeta-entorno:hover {
    transform: translateY(-5px);

    box-shadow:
        0 18px 40px rgba(15, 23, 42, .09);
}

/* CONTENIDO CENTRADO */

.informacion-entorno {
    flex-direction: column;
    justify-content: center;
    align-items: center;

    gap: 18px;

    flex: 1;

    text-align: center;
}

.icono-entorno {
    width: 76px;
    height: 76px;
}

.texto-entorno h3 {
    font-size: clamp(25px, 2.3vw, 34px);
    font-weight: 700;
}

.texto-entorno p {
    margin-top: 10px;

    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

/* BOTONES DE INGRESO */

.boton-ingresar {
    min-height: 56px;

    margin-top: 25px;
    padding: 15px 18px;

    border-radius: 9px;

    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 600;

    color: #FFFFFF;
}

.boton-ingresar:hover {
    color: #FFFFFF;
}

/* DECORACIONES MINIMAS */

.orbita,
.comprimido-uno,
.comprimido-dos,
.capsula-dos,
.cruz-uno,
.cruz-dos {
    display: none;
}

.capsula-uno {
    top: 20%;
    left: 2%;

    width: 85px;

    color: #65A4CF;
    opacity: .15;
}

.frasco {
    top: 19%;
    right: 2%;

    width: 85px;

    color: #89C786;
    opacity: .15;
}

/* PIE DE PAGINA */

.proyecto {
    color: #64748B;
}

.boton-animacion {
    border-color: #D7E6EF;
    color: #52778D;
}

.boton-animacion:hover {
    color: #285574;
}

.marca-agua {
    border-left-color: #E30613;
    background: rgba(255, 255, 255, .95);
}

/* ACCESIBILIDAD */

button:focus-visible,
a:focus-visible {
    outline-color: #356B8C;
}

.tarjeta-entorno[data-entorno="cesfam"] a:focus-visible {
    outline-color: #427549;
}

/* COMPUTADORES PORTATILES */

@media (max-height: 850px) {
    .presentacion {
        padding-bottom: 25px;
    }

    .tarjeta-entorno {
        min-height: 275px;
        padding: 25px 28px;
    }

    .icono-entorno {
        width: 62px;
        height: 62px;
    }

    .informacion-entorno {
        gap: 14px;
    }

    .boton-ingresar {
        min-height: 50px;
        margin-top: 20px;
    }
}

@media (max-height: 680px) and (min-width: 901px) {
    .presentacion {
        padding-bottom: 18px;
    }

    .titulo-seleccion {
        margin-bottom: 14px;
    }

    .tarjeta-entorno {
        min-height: 220px;
        padding: 18px 24px;
    }

    .icono-entorno {
        width: 48px;
        height: 48px;
    }

    .informacion-entorno {
        gap: 9px;
    }

    .texto-entorno h3 {
        font-size: calc(25px * var(--fc-font-scale, 1));
    }

    .texto-entorno p {
        font-size: calc(12px * var(--fc-font-scale, 1));
        margin-top: 5px;
    }

    .boton-ingresar {
        min-height: 44px;
        margin-top: 15px;
        font-size: calc(13px * var(--fc-font-scale, 1));
    }
}

/* DISPOSITIVOS MOVILES */

@media (max-width: 900px), (max-height: 540px) {
    .seleccion-entornos {
        max-width: 600px;
    }

    .entornos-grid {
        gap: 20px;
    }

    .tarjeta-entorno {
        min-height: 260px;
        padding: 25px;
    }

    .icono-entorno {
        width: 60px;
        height: 60px;
    }

    .texto-entorno h3 {
        font-size: calc(26px * var(--fc-font-scale, 1));
    }

    .boton-ingresar {
        font-size: calc(14px * var(--fc-font-scale, 1));
    }

    .capsula-uno,
    .frasco {
        opacity: .09;
    }
}

@media (max-width: 480px) {
    .tarjeta-entorno {
        min-height: 240px;
        padding: 22px 18px;
    }

    .texto-entorno h3 {
        font-size: calc(24px * var(--fc-font-scale, 1));
    }

    .boton-ingresar {
        font-size: calc(12px * var(--fc-font-scale, 1));
    }
}

</style>