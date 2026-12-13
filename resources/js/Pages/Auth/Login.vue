
<script setup>
import FigurasFarmaceuticas from '@/Components/FigurasFarmaceuticas.vue'
import MarcaAcademica from '@/Components/MarcaAcademica.vue'
import FooterInstitucional from '@/Components/FooterInstitucional.vue'

import { Head, Link, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

const mostrarPassword = ref(false)
const logoDisponible = ref(true)
const animacionesActivas = ref(true)

const entornoActual = 'institucional'
const nombreEntorno = 'Acceso institucional'

const form = useForm({
    email: '',
    password: '',
})

const iniciarSesion = () => {
    if (form.processing) return

    form.post('/login', {
        onFinish: () => {
            form.reset('password')
            mostrarPassword.value = false
        },
    })
}
</script>

<template>

    <Head title="Iniciar sesión | FarmaControl" />

    <main
        class="login-page"
        :data-entorno="entornoActual"
        :class="{ 'sin-animaciones': !animacionesActivas }"
    >

        <div class="tarjeta-login">

            <!-- =====================================
                 PANEL IZQUIERDO ANIMADO
                 ===================================== -->

            <section class="panel-visual">




                <!-- DECORACIONES FARMACÉUTICAS -->

                <FigurasFarmaceuticas :activas="animacionesActivas" claras />

                <!-- IDENTIDAD FARMACONTROL -->

                <Link href="/" class="marca-farma">

                    <div class="marca-icono">
                        <img
                            :src="'/images/logo-farmacontrol.svg'"
                            alt=""
                            aria-hidden="true"
                        />
                    </div>

                    <span>FarmaControl</span>

                </Link>

                <!-- MENSAJE PRINCIPAL -->

                <div class="contenido-visual">

                    <p class="sobre-titulo">
                        SISTEMA INTEGRADO DE GESTIÓN
                    </p>

                    <h1>Una plataforma,<br />dos entornos de aprendizaje.</h1>

                    <p class="descripcion-visual">
        Gestiona y aprende sobre los procesos farmacéuticos
        desde un único lugar.
    </p>

                    <div class="entornos-institucionales">
        <div class="entorno-institucional privada">
            <svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.7"
                stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M3 9l2-5h14l2 5M4 10v11h16V10"/>
                <path d="M3 9q3 5 6 0q3 5 6 0q3 5 6 0"/>
                <path d="M9 21v-7h6v7"/>
            </svg>
            <span>Farmacia privada</span>
        </div>

        <div class="entorno-institucional cesfam">
            <svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.7"
                stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <rect x="4" y="3" width="16" height="18" rx="2"/>
                <path d="M12 6v6M9 9h6M9 21v-5h6v5"/>
            </svg>
            <span>Farmacia asistencial · CESFAM</span>
        </div>
    </div>

                </div>

                <!-- INFORMACIÓN INFERIOR -->

                <div class="inferior-visual">

                    <p>Proyecto Integrado · INACAP</p>

                    <button
                        type="button"
                        class="control-animacion"
                        :aria-label="animacionesActivas
                            ? 'Pausar animaciones'
                            : 'Activar animaciones'"
                        :title="animacionesActivas
                            ? 'Pausar animaciones'
                            : 'Activar animaciones'"
                        :aria-pressed="!animacionesActivas"
                        @click="animacionesActivas = !animacionesActivas"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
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

                </div>

            </section>

            <!-- =====================================
                 PANEL DERECHO: INICIO DE SESIÓN
                 ===================================== -->

            <section class="panel-login">

                <div class="contenido-login">

                    <!-- LOGO INACAP -->

                    <div class="logo-institucional">

                        <img
                            v-if="logoDisponible"
                            :src="'/images/logo-inacap.png'"
                            alt="INACAP"
                            @error="logoDisponible = false"
                        />

                        <span
                            v-else
                            class="logo-alternativo"
                        >
                            INACAP
                        </span>

                    </div>

                    <!-- ACCESO INSTITUCIONAL -->

                    <div class="entorno">

                        <span class="punto-entorno"></span>

                        {{ nombreEntorno }}

                    </div>

                    <!-- BIENVENIDA -->

                    <div class="bienvenida">

                        <h2>Bienvenido a FarmaControl</h2>

                        <p>
                            Inicia sesión para acceder a tu entorno de trabajo.
                        </p>

                    </div>

                    <!-- FORMULARIO -->

                    <form
                        class="formulario"
                        @submit.prevent="iniciarSesion"
                    >

                        <!-- CORREO ELECTRÓNICO -->

                        <div class="campo">

                            <label for="email">
                                Correo electrónico
                            </label>

                            <div
                                class="input-contenedor"
                                :class="{ 'input-error': form.errors.email }"
                            >

                                <svg
                                    class="input-icono"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <rect
                                        x="3" y="5"
                                        width="18" height="14"
                                        rx="2"
                                    />

                                    <path d="M3 7L12 13L21 7"/>
                                </svg>

                                <input
                                    id="email"
                                    v-model="form.email"
                                    name="email"
                                    type="email"
                                    autocomplete="email"
                                    placeholder="usuario@farmacontrol.test"
                                    :disabled="form.processing"
                                    :aria-invalid="!!form.errors.email"
                                    :aria-describedby="form.errors.email
                                        ? 'error-email'
                                        : undefined"
                                    required
                                />

                            </div>

                            <p
                                v-if="form.errors.email"
                                id="error-email"
                                class="mensaje-error"
                                role="alert"
                            >
                                {{ form.errors.email }}
                            </p>

                        </div>

                        <!-- CONTRASEÑA -->

                        <div class="campo">

                            <label for="password">
                                Contraseña
                            </label>

                            <div
                                class="input-contenedor"
                                :class="{ 'input-error': form.errors.password }"
                            >

                                <svg
                                    class="input-icono"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <rect
                                        x="5" y="10"
                                        width="14" height="11"
                                        rx="2"
                                    />

                                    <path d="M8 10V7A4 4 0 0 1 16 7V10"/>
                                    <path d="M12 14V17"/>
                                </svg>

                                <input
                                    id="password"
                                    v-model="form.password"
                                    name="password"
                                    :type="mostrarPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    placeholder="Ingresa tu contraseña"
                                    :disabled="form.processing"
                                    :aria-invalid="!!form.errors.password"
                                    :aria-describedby="form.errors.password
                                        ? 'error-password'
                                        : undefined"
                                    required
                                />

                                <button
                                    type="button"
                                    class="boton-password"
                                    :aria-label="mostrarPassword
                                        ? 'Ocultar contraseña'
                                        : 'Mostrar contraseña'"
                                    :aria-pressed="mostrarPassword"
                                    :disabled="form.processing"
                                    @click="mostrarPassword = !mostrarPassword"
                                >

                                    <svg
                                        v-if="!mostrarPassword"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M2 12S6 5 12 5S22 12 22 12S18 19 12 19S2 12 2 12Z"
                                        />

                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>

                                    <svg
                                        v-else
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path d="M3 3L21 21"/>

                                        <path
                                            d="M10 5.2A11 11 0 0 1 12 5C18 5 22 12 22 12A18 18 0 0 1 19 15.5"
                                        />

                                        <path
                                            d="M6.5 6.5C3.5 9 2 12 2 12S6 19 12 19A10 10 0 0 0 16.5 18"
                                        />
                                    </svg>

                                </button>

                            </div>

                            <p
                                v-if="form.errors.password"
                                id="error-password"
                                class="mensaje-error"
                                role="alert"
                            >
                                {{ form.errors.password }}
                            </p>

                        </div>

                        <!-- BOTÓN INICIAR SESIÓN -->

                        <button
                            type="submit"
                            class="boton-ingresar"
                            :disabled="form.processing"
                            :aria-busy="form.processing"
                        >

                            <span
                                v-if="form.processing"
                                class="spinner"
                                aria-hidden="true"
                            ></span>

                            <span aria-live="polite">
                                {{ form.processing
                                    ? 'Iniciando sesión...'
                                    : 'Iniciar sesión' }}
                            </span>

                            <svg
                                v-if="!form.processing"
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

                        </button>

                    </form>

                    <!-- CAMBIAR ENTORNO -->


    <p class="acceso-seguro">
        <svg viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="1.7"
            stroke-linecap="round" stroke-linejoin="round"
            aria-hidden="true">
            <rect x="5" y="10" width="14" height="11" rx="2"/>
            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
        </svg>
        Acceso según tu rol y permisos
    </p>


                </div>

            </section>

        </div>

    </main>

    <MarcaAcademica />

    <div class="fc-login-footer" :data-entorno="entornoActual">
        <FooterInstitucional variante="completo" />
    </div>

</template>

<style scoped>


/* ==========================================
   PALETA FARMACIA PRIVADA
   ========================================== */

/* ==========================================
   PALETA CESFAM
   ========================================== */

/* ==========================================
   PANTALLA FIJA Y FONDO EXTERIOR
   ========================================== */

.login-page {
    position: fixed;
    inset: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    width: 100%;
    height: 100vh;
    height: 100dvh;

    padding: 32px;

    overflow: hidden;

    font-family: var(--fc-font);
}

.login-page * {
    box-sizing: border-box;
}

/* ==========================================
   TARJETA CENTRAL
   ========================================== */

.tarjeta-login {
    position: relative;

    display: grid;

    grid-template-rows: minmax(0, 1fr);

    width: 100%;
    max-width: 1050px;

    height: 620px;
    max-height: calc(100dvh - 80px);

    border: 1px solid rgba(148, 163, 184, .16);

    background: #FFFFFF;

    overflow: hidden;

    box-shadow:
        0 25px 65px rgba(15, 23, 42, .13),
        0 5px 15px rgba(15, 23, 42, .04);
}

/* ==========================================
   PANEL IZQUIERDO
   ========================================== */

.panel-visual {
    position: relative;
    isolation: isolate;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    min-width: 0;
    min-height: 0;

    padding: 36px 42px 28px;

    overflow-x: hidden;
    overflow-y: auto;
}

/* ==========================================
   CÍRCULOS DECORATIVOS
   ========================================== */

.brillo {
    position: absolute;

    width: 280px;
    height: 280px;

    border-radius: 50%;

    background: #FFFFFF;

    filter: blur(90px);
    opacity: .06;

    pointer-events: none;
    z-index: -1;
}

.brillo-uno {
    top: -80px;
    right: -80px;
}

.brillo-dos {
    bottom: -80px;
    left: -80px;
}

/* ==========================================
   ELEMENTOS FARMACÉUTICOS ANIMADOS
   ========================================== */

.decoraciones {
    position: absolute;
    inset: 0;

    overflow: hidden;
    pointer-events: none;

    z-index: -1;
}

.elemento {
    position: absolute;

    animation: flotar 8s ease-in-out infinite;
}

.frasco {
    width: 90px;

    top: 12%;
    right: 9%;

    --rotacion: -9deg;

    animation-delay: -1s;
}

.capsula {
    width: 82px;

    bottom: 9%;
    right: 8%;

    --rotacion: 35deg;

    animation-delay: -3s;
}

.capsula-pequena {
    width: 42px;

    top: 40%;
    right: 5%;

    --rotacion: -35deg;

    animation-delay: -5s;
}

.cruz-uno {
    width: 38px;

    top: 29%;
    right: 18%;

    --rotacion: 10deg;

    animation-delay: -2s;
}

.cruz-dos {
    width: 28px;

    bottom: 18%;
    left: 7%;

    --rotacion: 15deg;

    animation-delay: -4s;
}

.cruz-tres {
    width: 20px;

    top: 19%;
    left: 43%;

    --rotacion: -15deg;

    animation-delay: -6s;
}

.comprimido {
    width: 60px;

    bottom: 25%;
    right: 27%;

    --rotacion: 0deg;

    animation-delay: -2.5s;
}

/* ==========================================
   IDENTIDAD FARMACONTROL
   ========================================== */

.marca-farma {
    display: flex;
    align-items: center;

    gap: 10px;

    width: fit-content;

    color: #FFFFFF;
    text-decoration: none;

    flex-shrink: 0;
}

.marca-icono {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 40px;
    height: 40px;

    flex-shrink: 0;

    border-radius: 11px;

    background: rgba(255, 255, 255, .13);
}

.marca-farma span {
    font-size: calc(23px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: -.7px;
}

/* ==========================================
   CONTENIDO PRINCIPAL IZQUIERDO
   ========================================== */

.contenido-visual {
    width: 100%;
    max-width: 450px;

    margin: 25px 0;
}

.sobre-titulo {
    margin-bottom: 20px;

    color: rgba(255, 255, 255, .78);

    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 600;

    letter-spacing: 1.8px;
}

.contenido-visual h1 {
    margin: 0;

    color: #FFFFFF;
    font-weight: 700;
    letter-spacing: -1.5px;
}

.contenido-visual h1 span {
    display: block;

    color: #FFFFFF;
}

.descripcion-visual {
    max-width: 370px;

    margin-top: 20px;

    color: rgba(255, 255, 255, .85);

    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

/* ==========================================
   INFORMACIÓN INFERIOR IZQUIERDA
   ========================================== */

.inferior-visual {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 12px;

    flex-shrink: 0;
}

.inferior-visual p {
    color: rgba(255, 255, 255, .75);

    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.control-animacion {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 32px;
    height: 32px;

    flex-shrink: 0;

    border: 1px solid rgba(255, 255, 255, .2);
    border-radius: 8px;

    color: rgba(255, 255, 255, .85);

    background: rgba(255, 255, 255, .05);

    cursor: pointer;
}

.control-animacion:hover {
    background: rgba(255, 255, 255, .15);
}

.control-animacion svg {
    width: 15px;
    height: 15px;
}

/* ==========================================
   PANEL DERECHO
   ========================================== */

.panel-login {
    display: flex;
    flex-direction: column;
    align-items: center;

    min-width: 0;
    min-height: 0;

    padding: 28px 42px;

    overflow-x: hidden;
    overflow-y: auto;

    background: #FFFFFF;
}

.contenido-login {
    width: 100%;
    max-width: 380px;

    flex-shrink: 0;

    margin: auto 0;
}

/* ==========================================
   LOGO INACAP
   ========================================== */

.logo-institucional {
    display: flex;
    align-items: center;
    justify-content: flex-end;

    min-height: 40px;

    margin-bottom: 16px;
}

.logo-institucional img {
    display: block;

    width: 140px;
    max-width: 100%;
    max-height: 48px;

    object-fit: contain;
}

.logo-alternativo {
    color: #222222;

    font-size: calc(28px * var(--fc-font-scale, 1));
    font-weight: 800;
    font-style: italic;

    border-bottom: 4px solid #E30613;
}

/* ==========================================
   IDENTIFICACIÓN DEL ENTORNO
   ========================================== */

.entorno {
    display: inline-flex;
    align-items: center;

    gap: 7px;

    padding: 8px 11px;

    border: 1px solid var(--fc-border);
    border-radius: 7px;

    background: var(--fc-light);

    color: var(--fc-accent);

    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 700;

    text-transform: uppercase;
    letter-spacing: .7px;
}

.punto-entorno {
    width: 6px;
    height: 6px;

    flex-shrink: 0;

    border-radius: 50%;

    background: var(--fc-accent);
}

/* ==========================================
   BIENVENIDA
   ========================================== */

.bienvenida {
    margin-top: 18px;
}

.bienvenida h2 {
    margin: 0;

    color: #172033;
    font-weight: 700;
    letter-spacing: -1.3px;
}

.bienvenida p {
    margin-top: 9px;

    color: #64748B;

    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

/* ==========================================
   FORMULARIO
   ========================================== */

.formulario {
    display: flex;
    flex-direction: column;

    gap: 17px;

    margin-top: 25px;
}

.campo {
    min-width: 0;
}

.campo label {
    display: block;

    margin-bottom: 8px;

    color: #1E293B;

    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.input-contenedor {
    display: flex;
    align-items: center;

    gap: 10px;

    padding: 0 13px;

    transition:
        border-color .2s ease,
        box-shadow .2s ease,
        background-color .2s ease;
}

.input-contenedor:focus-within {

    background: #FFFFFF;

    border-color: #69658E;

    box-shadow: 0 0 0 3px rgba(105,101,142,.12);
}

.input-icono {
    width: 17px;
    height: 17px;

    flex-shrink: 0;

    color: #94A3B8;
}

.input-contenedor input {
    width: 100%;
    min-width: 0;

    padding: 12px 0;

    color: #334155;

    font-size: calc(13px * var(--fc-font-scale, 1));
}

.input-contenedor input:focus {
    outline: none;
    box-shadow: none;
}

.input-contenedor input::placeholder {
    color: #94A3B8;
}

.input-contenedor input:disabled {
    opacity: .6;
}

/* ==========================================
   MOSTRAR Y OCULTAR CONTRASEÑA
   ========================================== */

.boton-password {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 29px;
    height: 29px;

    flex-shrink: 0;

    border: none;
    border-radius: 6px;

    background: transparent;

    color: #64748B;

    cursor: pointer;
}

.boton-password:hover:not(:disabled) {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.boton-password:disabled {
    cursor: not-allowed;
    opacity: .6;
}

.boton-password svg {
    width: 18px;
    height: 18px;
}

/* ==========================================
   ERRORES DE AUTENTICACIÓN
   ========================================== */

.input-contenedor.input-error {
    border-color: #DC2626;
    background: #FFFAFA;
}

.input-contenedor.input-error:focus-within {
    box-shadow: 0 0 0 3px #FEE2E2;
}

.mensaje-error {
    margin-top: 7px;

    color: #B91C1C;

    font-size: calc(12px * var(--fc-font-scale, 1));
    line-height: 1.5;

    overflow-wrap: anywhere;
}

/* ==========================================
   BOTÓN INICIAR SESIÓN
   ========================================== */

.boton-ingresar {
    display: flex;
    align-items: center;
    justify-content: center;

    gap: 10px;

    width: 100%;

    margin-top: 3px;
    padding: 13px 18px;

    border: none;

    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 600;

    cursor: pointer;

    transition:
        background-color .25s ease,
        box-shadow .25s ease;
}

.boton-ingresar:hover:not(:disabled) {

    box-shadow: 0 5px 18px rgba(15, 23, 42, .12);
}

.boton-ingresar:disabled {
    opacity: .7;
    cursor: wait;
}

.boton-ingresar svg {
    width: 17px;
    height: 17px;

    flex-shrink: 0;

    transition: transform .2s ease;
}

.boton-ingresar:hover:not(:disabled) svg {
    transform: translateX(4px);
}

.spinner {
    width: 17px;
    height: 17px;

    flex-shrink: 0;

    border: 2px solid rgba(255, 255, 255, .3);
    border-top-color: #FFFFFF;
    border-radius: 50%;

    animation: girar .8s linear infinite;
}

/* ==========================================
   CAMBIAR ENTORNO
   ========================================== */

/* ==========================================
   MARCA ACADÉMICA INTERIOR
   ========================================== */

/* ==========================================
   MARCA DE AGUA EXTERIOR
   ========================================== */

/* ==========================================
   ANIMACIONES
   ========================================== */

@keyframes flotar {

    0%, 100% {
        transform:
            translateY(0)
            rotate(var(--rotacion, 0deg));
    }

    50% {
        transform:
            translateY(-14px)
            rotate(calc(var(--rotacion, 0deg) + 5deg));
    }

}

@keyframes girar {

    from {
        transform: rotate(0deg);
    }

    to {
        transform: rotate(360deg);
    }

}

.sin-animaciones .elemento {
    animation-play-state: paused;
}

/* ==========================================
   ACCESIBILIDAD DEL TECLADO
   ========================================== */

button:focus-visible,
a:focus-visible {
    outline: 3px solid var(--fc-accent);
    outline-offset: 4px;
}

.panel-visual button:focus-visible,
.panel-visual a:focus-visible {
    outline-color: #FFFFFF;
}

/* ==========================================
   COMPUTADORES PORTÁTILES
   ========================================== */

@media (max-height: 760px) {

    .tarjeta-login {
        max-height: calc(100dvh - 70px);
    }

    .panel-visual {
        padding: 27px 34px 23px;
    }

    .panel-login {
        padding: 22px 34px;
    }

    .contenido-visual {
        margin: 18px 0;
    }

    .contenido-visual h1 {
        font-size: clamp(28px, 3.3vw, 40px);
    }

    .sobre-titulo {
        margin-bottom: 15px;
    }

    .descripcion-visual {
        margin-top: 15px;
        font-size: calc(13px * var(--fc-font-scale, 1));
    }

    .logo-institucional {
        min-height: 35px;
        margin-bottom: 12px;
    }

    .logo-institucional img {
        width: 125px;
        max-height: 40px;
    }

    .bienvenida {
        margin-top: 14px;
    }

    .bienvenida h2 {
        font-size: calc(32px * var(--fc-font-scale, 1));
    }

    .formulario {
        margin-top: 20px;
        gap: 14px;
    }

    .input-contenedor {
        min-height: 45px;
    }

    .input-contenedor input {
        padding: 10px 0;
    }

    .boton-ingresar {
        min-height: 46px;
        padding: 11px 15px;
    }

}

/* ==========================================
   PANTALLAS MEDIANAS
   ========================================== */

@media (max-width: 1000px) {

    .login-page {
        padding: 24px;
    }

    .panel-visual {
        padding-left: 28px;
        padding-right: 28px;
    }

    .panel-login {
        padding-left: 28px;
        padding-right: 28px;
    }

    .contenido-visual h1 {
        font-size: clamp(26px, 3.8vw, 40px);
    }
}

/* ==========================================
   PANTALLAS DE POCA ALTURA
   ========================================== */

@media (max-height: 580px) {

    .login-page {
        padding: 15px;
    }

    .tarjeta-login {
        max-height: calc(100dvh - 45px);
        border-radius: 16px;
    }

    .panel-visual {
        padding-top: 18px;
        padding-bottom: 18px;
    }

    .panel-login {
        padding-top: 18px;
        padding-bottom: 18px;
    }

    .contenido-visual h1 {
        font-size: calc(30px * var(--fc-font-scale, 1));
    }

    .descripcion-visual {
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .bienvenida h2 {
        font-size: calc(28px * var(--fc-font-scale, 1));
    }

    .formulario {
        gap: 12px;
        margin-top: 16px;
    }

}

/* ==========================================
   TABLETS Y PANTALLAS ESTRECHAS
   CONSERVAR LOS DOS PANELES LATERALES
   ========================================== */

@media (max-width: 768px) {

    .login-page {
        padding: 12px;
    }

    .tarjeta-login {
        grid-template-columns:
            minmax(0, 1fr)
            minmax(0, 1fr);

        max-height: calc(100dvh - 60px);

        border-radius: 16px;
    }

    .panel-visual {
        padding: 22px 16px;
    }

    .panel-login {
        padding: 22px 16px;
    }

    .marca-farma {
        gap: 6px;
    }

    .marca-farma span {
        font-size: clamp(12px, 2.8vw, 20px);
    }

    .marca-icono {
        width: 29px;
        height: 29px;
    }

    .contenido-visual h1 {
        font-size: clamp(20px, 4vw, 32px);

        letter-spacing: -.8px;
        overflow-wrap: anywhere;
    }

    .sobre-titulo {
        font-size: calc(9px * var(--fc-font-scale, 1));
        letter-spacing: .8px;
    }

    .descripcion-visual {
        font-size: calc(11px * var(--fc-font-scale, 1));
        line-height: 1.6;
    }

    .inferior-visual p {
        font-size: calc(9px * var(--fc-font-scale, 1));
    }

    .logo-institucional img {
        width: 110px;
    }

    .entorno {
        font-size: calc(9px * var(--fc-font-scale, 1));
        letter-spacing: .3px;
        padding: 7px 8px;
    }

    .bienvenida h2 {
        font-size: clamp(21px, 4vw, 30px);
    }

    .bienvenida p {
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .campo label {
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .input-contenedor {
        padding: 0 8px;
        gap: 5px;
    }

    .input-contenedor input {
        font-size: calc(16px * var(--fc-font-scale, 1));
    }

    .input-icono {
        display: none;
    }

    .boton-ingresar {
        padding: 10px 8px;
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .boton-ingresar svg {
        display: none;
    }

}

/* ==========================================
   PANTALLAS MUY ESTRECHAS
   ========================================== */

@media (max-width: 480px) {

    .tarjeta-login {
        grid-template-columns:
            minmax(0, 36fr)
            minmax(0, 64fr);
    }

    .panel-visual {
        padding: 16px 10px;
    }

    .panel-login {
        padding: 18px 12px;
    }

    .marca-farma {
        flex-direction: column;
        align-items: flex-start;
    }

    .marca-farma span {
        font-size: calc(12px * var(--fc-font-scale, 1));
    }

    .contenido-visual h1 {
        font-size: calc(20px * var(--fc-font-scale, 1));
    }

    .sobre-titulo {
        font-size: 8px;
    }

    .descripcion-visual {
        font-size: calc(11px * var(--fc-font-scale, 1));
    }

    .inferior-visual {
        flex-wrap: wrap;
    }

    .frasco {
        width: 65px;
    }

    .capsula {
        width: 55px;
    }

    .boton-password {
        width: 23px;
    }

    .logo-alternativo {
        font-size: calc(22px * var(--fc-font-scale, 1));
    }
}

/* ==========================================
   MOVIMIENTO REDUCIDO
   ========================================== */

@media (prefers-reduced-motion: reduce) {

    .elemento,
    .spinner {
        animation: none;
    }

    .control-animacion {
        display: none;
    }

    .boton-ingresar,
    .boton-ingresar svg,
    .input-contenedor {
        transition: none;
    }

    .boton-ingresar:hover svg {
        transform: none;
    }
}

/* ==========================================
   LOGIN CESFAM - LAVANDA CLARO
   ========================================== */

/* PANEL VISUAL IZQUIERDO */

/* DECORACIONES Y ANIMACIONES */

/* PANEL DERECHO */

/* FORMULARIO */

/* BOTON DE INGRESO */

/* ==========================================
   FC-LOGIN-PASTEL
   ========================================== */

.login-page {
    font-family: var(--fc-font);

    padding: 30px;

    overflow-y: auto;
}

/* DISTRIBUCION 38% - 62% */

.tarjeta-login {

    width: 100%;
    max-width: 1200px;

    height: auto;
    max-height: none;

    grid-template-rows: auto;

    margin: auto;

    border: 1px solid var(--fc-border);

    box-shadow:
        0 18px 55px rgba(15, 23, 42, .08);

    grid-template-columns: minmax(0, 45fr) minmax(0, 55fr);

    min-height: 640px;

    border-radius: 22px;
}

/* PANEL FARMACEUTICO ANIMADO */

.panel-visual {
    padding: 32px 30px 25px;

    overflow: hidden;
}

/* SIN LINEAS CIRCULARES */

/* LOGO FARMACONTROL */

.marca-farma {
    color: var(--fc-primary);
    gap: 10px;
}

.marca-icono {
    width: 42px;
    height: 42px;

    background: transparent;
    border-radius: 0;
}

.marca-icono img {
    display: block;

    width: 100%;
    height: 100%;

    object-fit: contain;
}

.marca-farma span {
    font-size: calc(25px * var(--fc-font-scale, 1));
    font-weight: 900;
    letter-spacing: -.7px;
}

/* MENSAJE PRINCIPAL */

.contenido-visual {
    max-width: 100%;
    margin: 25px 0;
}

.sobre-titulo {
    color: var(--fc-primary);

    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 700;

    letter-spacing: 1.4px;
}

.contenido-visual h1 {
    color: var(--fc-primary);
    font-weight: 700;
    letter-spacing: -1px;
    font-size: clamp(28px, 2.8vw, 40px);
    line-height: 1.2;
    text-transform: none;
}

.contenido-visual h1 span {
    color: var(--fc-primary);
}

.descripcion-visual {
    color: var(--fc-sidebar-texto);

    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

/* FIGURAS FARMACEUTICAS */

.decoraciones {
    color: var(--fc-accent);
}

.decoraciones [fill="white"] {
    fill: currentColor;
}

.decoraciones [stroke="white"] {
    stroke: currentColor;
}

.elemento {
    opacity: .65;
}

.frasco {
    width: 90px;
}

.capsula {
    width: 82px;
}

.brillo {
    opacity: .30;
}

/* PIE DEL PANEL ANIMADO */

.inferior-visual p {
    color: var(--fc-primary);
}

.control-animacion {
    width: 36px;
    height: 36px;

    color: var(--fc-primary);

    background: rgba(255, 255, 255, .55);

    border: 1px solid var(--fc-sidebar-activo);
}

.control-animacion:hover {
    background: #FFFFFF;
}

/* PANEL DE ACCESO AMPLIADO */

.panel-login {
    padding: 32px 55px;

    background: #FFFFFF;

    overflow: visible;
}

.contenido-login {
    width: 100%;
    max-width: 510px;
}

.logo-institucional {
    margin-bottom: 20px;
}

.logo-institucional img {
    width: 150px;
    max-height: 48px;
}

/* ENTORNO */

.entorno {
    color: var(--fc-primary);

    background: var(--fc-light);
    border-color: var(--fc-border);

    padding: 9px 12px;

    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
}

/* BIENVENIDA */

.bienvenida {
    margin-top: 20px;
}

.bienvenida h2 {
    color: #1E293B;
    font-weight: 700;
    font-size: clamp(27px, 2.8vw, 36px);
    line-height: 1.2;
    text-transform: none;
}

.bienvenida p {
    font-size: calc(14px * var(--fc-font-scale, 1));
    color: #64748B;
}

/* FORMULARIO */

.formulario {
    margin-top: 28px;
    gap: 20px;
}

.campo label {
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.input-contenedor {

    border-color: var(--fc-border);

    background: #F8F9FC !important;

    border: 1px solid #DADCE6;

    border-radius: 12px;

    min-height: 54px;
}

.input-contenedor input {
    font-family: var(--fc-font);
    font-size: calc(15px * var(--fc-font-scale, 1));
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    outline: none;
    border-radius: 0 !important;
}

.input-icono {
    color: var(--fc-sidebar-detalle);
}

.boton-password {
    color: var(--fc-sidebar-detalle);
}

.boton-ingresar {

    font-family: var(--fc-font);
    font-size: calc(15px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.boton-ingresar:hover:not(:disabled) {
    background: linear-gradient(110deg, #23436F, #4C3966) !important;
}

/* CAMBIAR ENTORNO */

/* MARCA ACADEMICA */

/* ACCESIBILIDAD */

.panel-visual button:focus-visible,
.panel-visual a:focus-visible {
    outline-color: var(--fc-primary);
}

/* PORTATILES */

@media (max-height: 800px) and (min-width: 769px) {

    .login-page {
        padding: 20px 25px 35px;
    }

    .tarjeta-login {
        min-height: 560px;
    }

    .panel-visual {
        padding: 25px;
    }

    .panel-login {
        padding: 24px 40px;
    }

    .logo-institucional {
        margin-bottom: 12px;
    }

    .bienvenida {
        margin-top: 15px;
    }

    .bienvenida h2 {
        font-size: calc(33px * var(--fc-font-scale, 1));
    }

    .formulario {
        margin-top: 22px;
        gap: 16px;
    }

    .input-contenedor,
    .boton-ingresar {
        min-height: 48px;
    }

}

/* PANTALLAS MEDIANAS */

@media (max-width: 1000px) {

    .panel-visual {
        padding-left: 22px;
        padding-right: 22px;
    }

    .panel-login {
        padding-left: 30px;
        padding-right: 30px;
    }

    .marca-farma span {
        font-size: calc(21px * var(--fc-font-scale, 1));
    }
}

/* CELULARES Y TABLETS ESTRECHAS */

@media (max-width: 768px) {

    .login-page {
        padding: 15px 15px 35px;

        align-items: flex-start;
    }

    .tarjeta-login {
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: auto auto;

        max-width: 540px;
        min-height: 0;

        border-radius: 18px;
    }

    .panel-visual {
        min-height: 260px;
        padding: 22px;
    }

    .marca-farma {
        flex-direction: row;
        align-items: center;
    }

    .marca-icono {
        width: 34px;
        height: 34px;
    }

    .marca-farma span {
        font-size: calc(22px * var(--fc-font-scale, 1));
    }

    .contenido-visual {
        margin: 20px 0;
    }

    .contenido-visual h1 {
        font-size: calc(27px * var(--fc-font-scale, 1));
    }

    .descripcion-visual {
        font-size: calc(13px * var(--fc-font-scale, 1));
        margin-top: 12px;
    }

    .panel-login {
        padding: 25px;
    }

    .contenido-login {
        max-width: 100%;
    }

    .bienvenida h2 {
        font-size: calc(30px * var(--fc-font-scale, 1));
    }

    .input-contenedor input {
        font-size: calc(16px * var(--fc-font-scale, 1));
    }

    .formulario {
        gap: 17px;
        margin-top: 22px;
    }

}

/* FC-LOGIN-CON-FOOTER */

.login-page {
    position: relative !important;
    inset: auto !important;
    min-height: 100dvh !important;
    height: auto !important;
    overflow: visible !important;
}

.fc-login-footer {
    position: relative;
    width: 100%;
    background: #FFFFFF;
    --fc-primary: #45466F;
    --fc-accent: #69658E;
    --fc-light: #EFEDF6;
    --fc-border: #DDDDE8;
}

.fc-login-footer[data-entorno="privada"] {
    --fc-primary: #285574;
    --fc-accent: #356B8C;
    --fc-light: #E2EFF7;
    --fc-border: #D7E6EF;
}

.fc-login-footer[data-entorno="cesfam"] {
    --fc-primary: #594475;
    --fc-accent: #70568F;
    --fc-light: #EDE5F7;
    --fc-border: #DED0F0;
}


/* FC-LOGIN-FONDO-UNIFORME */

.login-page {
    --fc-primary: #45466F !important;
    --fc-accent: #69658E !important;
    --fc-hover: #393B60 !important;
    --fc-light: #EFEDF6 !important;
    --fc-background: #F6F5FA !important;
    --fc-border: #DDDDE8 !important;
    --fc-sidebar-detalle: #69658E !important;
    background: #F6F5FA !important;
}

.panel-visual {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    background: linear-gradient(145deg, #294E82 0%, #41476F 48%, #594475 100%) !important;
    color: #FFFFFF !important;
}

.panel-visual > .fc-figuras {
    z-index: -1;
}

.panel-visual .marca-farma,
.panel-visual .sobre-titulo,
.panel-visual .contenido-visual h1,
.panel-visual .contenido-visual h1 span,
.panel-visual .descripcion-visual,
.panel-visual .inferior-visual p {
    color: #FFFFFF !important;
}

.panel-visual .control-animacion {
    color: #FFFFFF;
    background: rgba(255, 255, 255, .12);
    border-color: rgba(255, 255, 255, .30);
}

.panel-visual .control-animacion:hover {
    background: rgba(255, 255, 255, .22);
}

.panel-visual button:focus-visible,
.panel-visual a:focus-visible {
    outline-color: #FFFFFF;
}

.panel-login {
    background: #FFFFFF;
}

.boton-ingresar {
    font-size: 16px;
    background: linear-gradient(110deg, #294E82, #594475) !important;
    border-radius: 12px;
    min-height: 56px;
    color: #FFFFFF !important;
}

.entornos-institucionales {
    display: grid;
    gap: 10px;
    margin-top: 25px;
    max-width: 340px;
}

.entorno-institucional {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    background: rgba(255,255,255,.10);
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 10px;
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 600;
}

.entorno-institucional svg {
    width: 23px;
    height: 23px;
    flex-shrink: 0;
}

.entorno-institucional.privada svg {
    color: #DCEBFA;
}

.entorno-institucional.cesfam svg {
    color: #EDE5F7;
}

.acceso-seguro {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin: 20px 0 0;
    font-size: 12px;
    color: #64748B;
}

.acceso-seguro svg {
    width: 15px;
    height: 15px;
}


</style>
