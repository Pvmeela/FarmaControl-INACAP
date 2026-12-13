<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { ref } from 'vue'
import FigurasFarmaceuticas from '@/Components/FigurasFarmaceuticas.vue'
import FooterInstitucional from '@/Components/FooterInstitucional.vue'
import MarcaAcademica from '@/Components/MarcaAcademica.vue'

const animacionesActivas = ref(true)

const entornos = [
    {
        id: 'privada',
        numero: '01',
        categoria: 'GESTIÓN COMERCIAL',
        nombre: 'Farmacia privada',
        descripcion: 'Gestiona ventas, inventario y procesos comerciales en un entorno farmacéutico profesional.',
        modulos: [
            'Ventas y convenios',
            'Caja diaria',
            'Inventario',
            'Recetas'
        ],
        boton: 'Acceder a farmacia privada',
        ruta: '/seleccionar-entorno/privada'
    },
    {
        id: 'cesfam',
        numero: '02',
        categoria: 'ATENCIÓN PRIMARIA · CESFAM',
        nombre: 'Farmacia asistencial',
        descripcion: 'Gestiona la atención de pacientes, dispensaciones y programas de salud del CESFAM.',
        modulos: [
            'Dispensaciones',
            'Pacientes',
            'Programas de salud',
            'Carros de paro'
        ],
        boton: 'Acceder a farmacia asistencial',
        ruta: '/seleccionar-entorno/cesfam'
    }
]
</script>

<template>
    <Head title="Seleccionar entorno | FarmaControl" />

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

                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    class="fc-btn fc-btn-secondary"
                >
                    Cerrar sesión
                </Link>

            </div>

        </header>

        <!-- CONTENIDO PRINCIPAL -->

        <main class="inicio-contenido">

            <section class="inicio-bienvenida">

                <div class="inicio-etiqueta">
                    <span class="inicio-punto"></span>
                    PROYECTO INTEGRADO · 2026
                </div>

                <h1>Selecciona tu entorno de trabajo</h1>

                <p>
                    Elige la farmacia en la que deseas trabajar.
                </p>

            </section>

            <!-- SELECCION DE ENTORNOS -->

            <section
                class="inicio-entornos"
                aria-label="Seleccionar entorno farmacéutico"
            >

                <Link
                    v-for="entorno in entornos"
                    :key="entorno.id"
                    :href="entorno.ruta"
                    class="inicio-tarjeta"
                    :class="entorno.id"
                    :aria-label="'Acceder a ' + entorno.nombre"
                >
                    <div class="tarjeta-figuras">
                        <FigurasFarmaceuticas
                            :activas="animacionesActivas"
                        />
                    </div>

                    <div class="tarjeta-categoria">
                        <span class="tarjeta-numero">
                            {{ entorno.numero }}
                        </span>
                        <span class="categoria-separador"></span>
                        {{ entorno.categoria }}
                    </div>

                    <div class="tarjeta-cuerpo">
                        <div class="tarjeta-ilustracion">
                            <svg
                                v-if="entorno.id === 'privada'"
                                viewBox="0 0 48 48"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M8 21V40H40V21"/>
                                <path d="M6 21L10 10H38L42 21"/>
                                <path d="M6 21Q12 29 18 21Q24 29 30 21Q36 29 42 21"/>
                                <path d="M20 40V29H28V40"/>
                                <path d="M24 2V8M21 5H27"/>
                            </svg>

                            <svg
                                v-else
                                viewBox="0 0 48 48"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <rect x="9" y="5" width="30" height="36" rx="4"/>
                                <path d="M24 10V22M18 16H30"/>
                                <path d="M15 28H19M29 28H33"/>
                                <path d="M20 41V33H28V41"/>
                                <path d="M5 41H43"/>
                            </svg>
                        </div>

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
                    </div>

                    <div class="tarjeta-acceso">
                        <span>{{ entorno.boton }}</span>
                        <svg
                            viewBox="0 0 24 24"
                            width="21"
                            height="21"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M4 12H20M14 6L20 12L14 18"/>
                        </svg>
                    </div>
                </Link>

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

/* ILUSTRACIONES */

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

/* ACCESO */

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

    .inicio-caracteristicas {
        gap: 15px 22px;
    }

    .inicio-caracteristicas > div {
        font-size: 11px;
    }
}


/* Distribución institucional de los accesos */
@media (min-width: 651px) {
    .inicio-bienvenida { padding: 38px 0 26px; }
}
.inicio-etiqueta { background: #fff; }
.inicio-entornos {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 20px;
    padding: 8px 0 32px;
}
.inicio-tarjeta.privada {
    --tarjeta-color: #294E82;
    --tarjeta-acento: #507DB5;
    --tarjeta-fondo: #294E82;
    --tarjeta-borde: #294E82;
}
.inicio-tarjeta.cesfam {
    --tarjeta-color: #594475;
    --tarjeta-acento: #8570B5;
    --tarjeta-fondo: #594475;
    --tarjeta-borde: #594475;
}
.inicio-tarjeta {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    gap: 22px;
    padding: 26px 30px;
    text-decoration: none;
    cursor: pointer;
    transition: border-color .25s, box-shadow .25s;
    background: var(--tarjeta-fondo);
    color: #FFFFFF;
    border: 1px solid var(--tarjeta-borde);
    border-radius: 18px;
}
.inicio-tarjeta:hover,
.inicio-tarjeta:focus-visible {
    border-color: var(--tarjeta-acento);
    box-shadow: 0 8px 25px rgba(15,23,42,.18);
}
.inicio-tarjeta:focus-visible {
    outline: 3px solid var(--tarjeta-acento);
    outline-offset: 4px;
}
.tarjeta-figuras {
    position: absolute;
    inset: 0 0 0 auto;
    width: 34%;
    overflow: hidden;
    pointer-events: none;
    z-index: -1;
    color: #FFFFFF;
    --fc-accent: #FFFFFF;
    --fc-primary: #FFFFFF;
    opacity: .55;
}

.tarjeta-figuras :deep(.fc-figuras) {
    position: absolute;
    inset: 12px 15px 55px 0;
    color: #FFFFFF;
}

.tarjeta-figuras :deep(.frasco) {
    width: 58px;
    height: auto;
    top: 8%;
    right: 38%;
    bottom: auto;
    left: auto;
}

.tarjeta-figuras :deep(.capsula) {
    width: 46px;
    height: auto;
    top: 44%;
    right: 7%;
    bottom: auto;
    left: auto;
}

.tarjeta-figuras :deep(.capsula-pequena) {
    width: 29px;
    height: auto;
    top: 5%;
    right: 5%;
    bottom: auto;
    left: auto;
}

.tarjeta-figuras :deep(.comprimido) {
    width: 42px;
    height: auto;
    top: 65%;
    left: 12%;
    right: auto;
    bottom: auto;
}

.tarjeta-figuras :deep(.cruz) {
    max-width: 18px;
    max-height: 18px;
}

.tarjeta-categoria {
    display: flex;
    align-items: center;
    align-self: flex-start;
    gap: 10px;
    padding: 9px 14px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .6px;
    background: #FFFFFF;
    color: var(--tarjeta-color);
}
.tarjeta-numero {
    font-weight: 800;
}
.categoria-separador {
    width: 1px;
    height: 14px;
    background: currentColor;
    opacity: .25;
}
.tarjeta-cuerpo {
    display: flex;
    align-items: center;
    gap: 24px;
}
.tarjeta-ilustracion {
    display: grid;
    place-items: center;
    width: 104px;
    height: 104px;
    flex-shrink: 0;
    border-radius: 18px;
    background: #FFFFFF;
    color: var(--tarjeta-color);
}
.tarjeta-ilustracion svg {
    width: 58px;
    height: 58px;
}
.tarjeta-informacion {
    flex: 1;
    min-width: 0;
}
#app .inicio-tarjeta.inicio-tarjeta .tarjeta-informacion h2 {
    margin: 0 0 8px;
    font-size: 27px;
    font-weight: 800;
    color: #FFFFFF !important;
    text-transform: none;
}
.tarjeta-informacion p {
    margin: 0;
    font-size: 14px;
    line-height: 1.7;
    color: rgba(255,255,255,.90) !important;
}
.tarjeta-modulos {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 14px;
}
.tarjeta-modulos span {
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    background: rgba(255,255,255,.10);
    border: 1px solid rgba(255,255,255,.22);
    color: #FFFFFF;
}
.tarjeta-acceso {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    font-size: 14px;
    color: #FFFFFF;
    font-weight: 700;
}
@media (max-width: 640px) {
    .inicio-tarjeta {
        padding: 20px;
        gap: 18px;
    }

    .tarjeta-cuerpo {
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }

    .tarjeta-ilustracion {
        width: 76px;
        height: 76px;
    }

    .tarjeta-ilustracion svg {
        width: 44px;
        height: 44px;
    }

    #app .inicio-tarjeta.inicio-tarjeta .tarjeta-informacion h2 {
        font-size: 23px;
    }

    .tarjeta-figuras {
        width: 55%;
        opacity: .35;
    }
}


</style>
