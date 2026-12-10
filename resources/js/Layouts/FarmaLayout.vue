<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const page = usePage()

defineProps({
    titulo: {
        type: String,
        default: 'Panel principal',
    },
    subtitulo: {
        type: String,
        default: '',
    },
})

const menuContraido = ref(false)
const menuMovil = ref(false)
const menuUsuario = ref(false)
const cerrandoSesion = ref(false)
const logoDisponible = ref(true)

const usuario = computed(() => page.props.auth?.user ?? null)
const nombreUsuario = computed(() => usuario.value?.name ?? 'Usuario')

const rolUsuario = computed(() => {
    const rol = usuario.value?.rol
    return typeof rol === 'string'
        ? rol
        : rol?.nombre ?? 'Sin rol asignado'
})

const entorno = computed(() =>
    ['privada', 'cesfam'].includes(page.props.entorno)
        ? page.props.entorno
        : null
)

const nombreEntorno = computed(() => {
    if (entorno.value === 'cesfam') return 'Farmacia Asistencial'
    if (entorno.value === 'privada') return 'Farmacia Privada'
    return 'Entorno no seleccionado'
})

const iniciales = computed(() =>
    nombreUsuario.value
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(nombre => nombre.charAt(0))
        .join('')
        .toUpperCase()
)

// ROLES Y PERMISOS

const rolesOperativos = [
    'Administrador',
    'Quimico Farmaceutico',
    'Tecnico en Farmacia',
]

const rolesGestion = [
    'Administrador',
    'Quimico Farmaceutico',
]

const esAdministrador = computed(() =>
    rolUsuario.value === 'Administrador'
)

const puedeConsultarDispensaciones = computed(() =>
    rolesOperativos.includes(rolUsuario.value)
)

// MÓDULOS DEL SISTEMA

const modulos = [
    {
        nombre: 'Medicamentos',
        ruta: '/medicamentos',
        icono: 'medicamentos',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Inventario y lotes',
        ruta: '/lotes',
        icono: 'inventario',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Movimientos',
        ruta: '/movimientos',
        icono: 'movimientos',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Transferencias',
        ruta: '/transferencias',
        icono: 'transferencias',
        entornos: ['privada', 'cesfam'],
        roles: rolesOperativos,
    },
    {
        nombre: 'Reposición y ajustes',
        ruta: '/reposicion-stock',
        icono: 'reposicion',
        entornos: ['privada', 'cesfam'],
        roles: rolesOperativos,
    },
    {
        nombre: 'Proveedores',
        ruta: '/proveedores',
        icono: 'proveedores',
        entornos: ['privada', 'cesfam'],
        roles: rolesOperativos,
    },
    {
        nombre: 'Órdenes de compra',
        ruta: '/ordenes-compra',
        icono: 'compras',
        entornos: ['privada', 'cesfam'],
        roles: rolesOperativos,
    },
    {
        nombre: 'Ventas',
        ruta: '/ventas',
        icono: 'ventas',
        entornos: ['privada'],
    },
    {
        nombre: 'Pacientes',
        ruta: '/pacientes',
        icono: 'pacientes',
        entornos: ['cesfam'],
    },
    {
        nombre: 'Programas de salud',
        ruta: '/programas-salud',
        icono: 'pacientes',
        entornos: ['cesfam'],
        roles: rolesGestion,
    },
    {
        nombre: 'Recetas',
        ruta: '/recetas',
        icono: 'recetas',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Dispensaciones',
        ruta: '/dispensaciones',
        icono: 'dispensaciones',
        entornos: ['cesfam'],
        roles: rolesOperativos,
    },
    {
        nombre: 'Carro de paro',
        ruta: '/carros-paro',
        icono: 'cruz',
        entornos: ['cesfam'],
        roles: rolesOperativos,
    },
]

const modulosVisibles = computed(() =>
    modulos.filter(modulo => {
        if (!modulo.entornos.includes(entorno.value)) {
            return false
        }

        if (
            modulo.roles &&
            !modulo.roles.includes(rolUsuario.value)
        ) {
            return false
        }

        if (rolUsuario.value === 'Vendedor') {
            return [
                '/medicamentos',
                '/ventas',
            ].includes(modulo.ruta)
        }

        if (rolUsuario.value === 'Personal Clinico') {
            return modulo.ruta === '/medicamentos'
        }

        return true
    })
)

// ICONOS

const iconos = {
    dashboard: 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
    medicamentos: 'M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7',
    inventario: 'M3 7l9-4 9 4v10l-9 4-9-4z M3 7l9 4 9-4 M12 11v10',
    movimientos: 'M3 7h17 M16 3l4 4-4 4 M21 17H4 M8 13l-4 4 4 4',
    transferencias: 'M3 7h18 M17 3l4 4-4 4 M21 17H3 M7 13l-4 4 4 4',
    reposicion: 'M20 7v5h-5 M4 17v-5h5 M5 9a8 8 0 0 1 13-4l2 2 M4 17l2 2a8 8 0 0 0 13-4',
    proveedores: 'M3 4h12v13H3z M15 8h4l3 4v5h-7 M7 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4 M18 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4',
    compras: 'M6 3h12v18H6z M9 3V2h6v1 M9 9h6 M9 13h6 M9 17h4',
    ventas: 'M3 3h2l3 12h11l2-9H6 M9 20h.01 M18 20h.01',
    pacientes: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M19 8v6 M16 11h6',
    recetas: 'M6 3h9l5 5v13H6z M14 3v6h6 M9 13h8 M9 17h8',
    dispensaciones: 'M4 8h16v13H4z M8 8V4h8v4 M12 11v7 M9 14h6',
    usuarios: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-4 M16 3a4 4 0 0 1 0 8',
    cambiar: 'M3 7h18 M17 3l4 4-4 4 M21 17H3 M7 13l-4 4 4 4',
    salir: 'M10 17l5-5-5-5 M15 12H3 M14 3h6v18h-6',
    menu: 'M4 6h16 M4 12h16 M4 18h16',
    flecha: 'M6 9l6 6 6-6',
    cruz: 'M9 3h6v6h6v6h-6v6H9v-6H3V9h6z',
}

function rutaActiva(ruta) {
    const actual = page.url.split('?')[0]

    return actual === ruta || actual.startsWith(ruta + '/')
}

function alternarMenu() {
    if (window.innerWidth <= 768) {
        menuMovil.value = !menuMovil.value
    } else {
        menuContraido.value = !menuContraido.value
    }
}

function cerrarMenus() {
    menuMovil.value = false
    menuUsuario.value = false
}

function cerrarSesion() {
    if (cerrandoSesion.value) return

    cerrarMenus()
    cerrandoSesion.value = true

    router.post('/logout', {}, {
        onFinish: () => {
            cerrandoSesion.value = false
        },
    })
}

// ORGANIZACIÓN DEL MENÚ POR CATEGORÍAS

const categoriasMenu = [
    {
        id: 'farmaceutica',
        titulo: 'GESTIÓN FARMACÉUTICA',
        rutas: ['/medicamentos'],
    },
    {
        id: 'logistica',
        titulo: 'LOGÍSTICA E INVENTARIO',
        rutas: [
            '/lotes',
            '/movimientos',
            '/transferencias',
            '/reposicion-stock',
        ],
    },
    {
        id: 'abastecimiento',
        titulo: 'COMPRAS Y ABASTECIMIENTO',
        rutas: [
            '/proveedores',
            '/ordenes-compra',
        ],
    },
    {
        id: 'comercial',
        titulo: 'GESTIÓN COMERCIAL',
        entornos: ['privada'],
        rutas: ['/ventas', '/recetas'],
    },
    {
        id: 'asistencial',
        titulo: 'GESTIÓN ASISTENCIAL',
        entornos: ['cesfam'],
        rutas: [
            '/pacientes',
            '/recetas',
            '/programas-salud',
            '/dispensaciones',
        ],
    },
    {
        id: 'carros',
        titulo: 'CARROS CLÍNICOS',
        entornos: ['cesfam'],
        rutas: ['/carros-paro'],
    },
]

const gruposCerrados = ref({})

const gruposMenu = computed(() => {

    const categorias = categoriasMenu.filter(
        categoria =>
            !categoria.entornos ||
            categoria.entornos.includes(entorno.value)
    )

    const grupos = categorias.map(categoria => ({
        ...categoria,
        modulos: categoria.rutas
            .map(ruta =>
                modulosVisibles.value.find(
                    modulo => modulo.ruta === ruta
                )
            )
            .filter(Boolean),
    }))

    const rutasAsignadas = new Set(
        categorias.flatMap(categoria => categoria.rutas)
    )

    const otros = modulosVisibles.value.filter(
        modulo => !rutasAsignadas.has(modulo.ruta)
    )

    if (otros.length) {
        grupos.push({
            id: 'otros',
            titulo: 'OTROS MÓDULOS',
            modulos: otros,
        })
    }

    return grupos.filter(
        grupo => grupo.modulos.length > 0
    )
})

function grupoAbierto(id) {
    return (menuContraido.value && !menuMovil.value) ||
        !gruposCerrados.value[id]
}

function alternarGrupo(id) {
    gruposCerrados.value[id] =
        !gruposCerrados.value[id]
}

// FECHA Y HORA DE CHILE

const relojChile = ref(new Date())
let intervaloRelojChile = null

const fechaChile = computed(() => {
    const fecha = new Intl.DateTimeFormat('es-CL', {
        timeZone: 'America/Santiago',
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(relojChile.value)

    return fecha.charAt(0).toUpperCase() + fecha.slice(1)
})

const horaChile = computed(() =>
    new Intl.DateTimeFormat('es-CL', {
        timeZone: 'America/Santiago',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(relojChile.value) + ' hrs.'
)

onMounted(() => {
    relojChile.value = new Date()

    intervaloRelojChile = setInterval(() => {
        relojChile.value = new Date()
    }, 1000)
})

onUnmounted(() => {
    if (intervaloRelojChile !== null) {
        clearInterval(intervaloRelojChile)
    }
})

</script>

<template>
    <div
        class="farma-layout"
        :data-entorno="entorno || 'privada'"
        :class="{
            'menu-contraido': menuContraido,
            'menu-movil-abierto': menuMovil,
        }"
        @keydown.esc="cerrarMenus"
    >
        <button
            v-if="menuMovil"
            class="fondo-movil"
            aria-label="Cerrar menú"
            @click="cerrarMenus"
        ></button>

        <!-- MENÚ LATERAL -->

        <aside class="sidebar">

            <Link
                href="/dashboard"
                class="marca"
                @click="cerrarMenus"
            >
                <div class="marca-icono">
                    <img
                        :src="'/images/logo-farmacontrol.svg'"
                        alt="FarmaControl"
                    />
                </div>

                <div class="texto-marca">
                    <strong>FarmaControl</strong>
                    <span>Gestión farmacéutica</span>
                </div>
            </Link>

            <div class="entorno-sidebar">
                <span class="punto-entorno"></span>

                <div class="texto-entorno">
                    <small>ENTORNO ACTUAL</small>
                    <strong>{{ nombreEntorno }}</strong>
                    <span v-if="entorno === 'cesfam'">CESFAM</span>
                </div>
            </div>

            <nav class="navegacion">

                <p class="etiqueta-menu">GENERAL</p>

                <Link
                    href="/dashboard"
                    class="enlace-menu"
                    :class="{ activo: rutaActiva('/dashboard') }"
                    title="Panel principal"
                    @click="cerrarMenus"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.dashboard" />
                    </svg>

                    <span>Panel principal</span>
                </Link>

                <template
                    v-for="grupo in gruposMenu"
                    :key="grupo.id"
                >
                    <button
                        type="button"
                        class="etiqueta-menu fc-grupo-titulo"
                        :aria-expanded="grupoAbierto(grupo.id)"
                        :aria-controls="'menu-' + grupo.id"
                        @click="alternarGrupo(grupo.id)"
                    >
                        <span>{{ grupo.titulo }}</span>

                        <svg
                            viewBox="0 0 24 24"
                            class="fc-grupo-flecha"
                            :class="{
                                'fc-grupo-cerrado':
                                    !grupoAbierto(grupo.id)
                            }"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" />
                        </svg>
                    </button>

                    <div
                        v-show="grupoAbierto(grupo.id)"
                        :id="'menu-' + grupo.id"
                        class="fc-grupo-enlaces"
                    >
                        <Link
                            v-for="modulo in grupo.modulos"
                            :key="modulo.ruta"
                            :href="modulo.ruta"
                            :title="modulo.nombre"
                            class="enlace-menu"
                            :class="{ activo: rutaActiva(modulo.ruta) }"
                            @click="cerrarMenus"
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos[modulo.icono]" />
                            </svg>

                            <span>{{ modulo.nombre }}</span>
                        </Link>

                        <button
                            v-if="grupo.id === 'carros'"
                            type="button"
                            class="enlace-menu carro-pendiente"
                            title="Carro unidosis: Próximamente"
                            disabled
                        >
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.medicamentos" />
                            </svg>

                            <span>
                                Carro unidosis
                                <small>Próximamente</small>
                            </span>
                        </button>
                    </div>
                </template>

                <template v-if="esAdministrador">
                    <p class="etiqueta-menu">ADMINISTRACIÓN</p>

                    <Link
                        href="/usuarios"
                        class="enlace-menu"
                        :class="{ activo: rutaActiva('/usuarios') }"
                        title="Usuarios"
                        @click="cerrarMenus"
                    >
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.usuarios" />
                        </svg>

                        <span>Usuarios</span>
                    </Link>
                </template>

            </nav>

            <div class="sidebar-inferior">

                <Link
                    href="/"
                    class="enlace-menu"
                    title="Cambiar entorno"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.cambiar" />
                    </svg>

                    <span>Cambiar entorno</span>
                </Link>

                <button
                    class="enlace-menu boton-salir"
                    title="Cerrar sesión"
                    :disabled="cerrandoSesion"
                    @click="cerrarSesion"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.salir" />
                    </svg>

                    <span>
                        {{ cerrandoSesion ? 'Cerrando...' : 'Cerrar sesión' }}
                    </span>
                </button>

                <div class="nota-academica">
                    <strong>Proyecto académico</strong>
                    <span>INACAP · FarmaControl</span>
                </div>

            </div>
        </aside>

        <!-- ÁREA PRINCIPAL -->

        <div class="area-principal">

            <header class="barra-superior">

                <div class="barra-izquierda">

                    <button
                        class="boton-menu"
                        aria-label="Alternar menú lateral"
                        @click="alternarMenu"
                    >
                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.menu" />
                        </svg>
                    </button>

                    <div class="ruta-navegacion">
                        <span>FarmaControl</span>
                        <span class="separador">/</span>
                        <strong>{{ titulo }}</strong>
                    </div>

                </div>

                <div class="barra-derecha">

                    <div class="fc-reloj-header">
                        <strong>{{ fechaChile }}</strong>
                        <span>{{ horaChile }}</span>
                    </div>

                    <div class="logo-institucional">
                        <img
                            v-if="logoDisponible"
                            :src="'/images/logo-inacap.png'"
                            alt="INACAP"
                            @error="logoDisponible = false"
                        />

                        <strong v-else class="logo-alternativo">
                            INACAP
                        </strong>
                    </div>

                    <div class="perfil">

                        <button
                            class="boton-perfil"
                            :aria-expanded="menuUsuario"
                            @click="menuUsuario = !menuUsuario"
                        >
                            <div class="avatar">
                                {{ iniciales }}
                            </div>

                            <div class="datos-perfil">
                                <strong>{{ nombreUsuario }}</strong>
                                <span>{{ rolUsuario }}</span>
                            </div>

                            <svg viewBox="0 0 24 24" class="flecha-perfil">
                                <path :d="iconos.flecha" />
                            </svg>
                        </button>

                        <Transition>
                            <div v-if="menuUsuario" class="menu-perfil">

                                <div class="informacion-perfil">
                                    <strong>{{ nombreUsuario }}</strong>
                                    <span>{{ usuario?.email }}</span>
                                </div>

                                <Link
                                    v-if="esAdministrador"
                                    href="/usuarios"
                                    @click="cerrarMenus"
                                >
                                    Administración de usuarios
                                </Link>

                                <Link href="/" @click="cerrarMenus">
                                    Cambiar entorno
                                </Link>

                                <button
                                    :disabled="cerrandoSesion"
                                    @click="cerrarSesion"
                                >
                                    Cerrar sesión
                                </button>

                            </div>
                        </Transition>

                    </div>
                </div>

            </header>

            <!-- CONTENIDO DE CADA MÓDULO -->

            <main class="contenido-principal">

                <div class="encabezado-pagina">
                    <div>
                        <h1>{{ titulo }}</h1>
                        <p v-if="subtitulo">{{ subtitulo }}</p>
                    </div>

                    <slot name="acciones" />
                </div>

                <slot :modulos="modulosVisibles" :es-administrador="esAdministrador" />

            </main>

            <footer class="pie-pagina">
                <span>FarmaControl · Proyecto Integrado INACAP</span>
                <span>Sistema de simulación académica</span>
            </footer>

        </div>

        <!-- MARCA DE AGUA -->

        <div class="fc-watermark">
            <strong>Uso académico · INACAP</strong>
            <br />
            Sistema de simulación · Sin validez legal
        </div>

    </div>
</template>

<style scoped>
.farma-layout {
    --ancho-sidebar: 252px;
    min-height: 100vh;
    background: var(--fc-background);
    color: #1e293b;
    font-family: var(--fc-font);
}

.farma-layout.menu-contraido {
    --ancho-sidebar: 76px;
}

/* MENÚ LATERAL */

.sidebar {
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 40;
    width: var(--ancho-sidebar);
    display: flex;
    flex-direction: column;
    background: var(--fc-primary);
    color: white;
    transition: width 0.25s ease;
    overflow: hidden;
}

.marca {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 28px 20px;
    text-decoration: none;
    color: white;
}

.marca-icono {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.14);
}

.marca-icono svg {
    width: 24px;
    height: 24px;
}

.texto-marca {
    display: flex;
    flex-direction: column;
    white-space: nowrap;
}

.texto-marca strong {
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -0.6px;
}

.texto-marca span {
    font-size: calc(10px * var(--fc-font-scale, 1));
    opacity: 0.65;
}

.entorno-sidebar {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0 15px 20px;
    padding: 14px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.07);
}

.punto-entorno {
    width: 9px;
    height: 9px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #c4b5fd;
    box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.08);
}

[data-entorno="privada"] .punto-entorno {
    background: #93c5fd;
}

.texto-entorno {
    display: flex;
    flex-direction: column;
    gap: 3px;
    white-space: nowrap;
}

.texto-entorno small {
    font-size: calc(9px * var(--fc-font-scale, 1));
    letter-spacing: 0.8px;
    opacity: 0.6;
}

.texto-entorno strong {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.texto-entorno span {
    font-size: calc(10px * var(--fc-font-scale, 1));
    opacity: 0.7;
}

.navegacion {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 0 12px;
}

.etiqueta-menu {
    margin: 20px 10px 9px;
    color: rgba(255, 255, 255, 0.5);
    font-size: calc(9px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: 0.8px;
    white-space: nowrap;
}

.enlace-menu {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    min-height: 43px;
    margin-bottom: 4px;
    padding: 11px 13px;
    border-radius: 9px;
    color: rgba(255, 255, 255, 0.75);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 500;
    text-decoration: none;
    text-align: left;
    white-space: nowrap;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}

.enlace-menu svg,
.boton-menu svg,
.flecha-perfil {
    width: 19px;
    height: 19px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.enlace-menu:hover {
    color: white;
    background: rgba(255, 255, 255, 0.08);
}

.enlace-menu.activo {
    background: rgba(255, 255, 255, 0.15);
    color: white;
    font-weight: 600;
    box-shadow: inset 3px 0 0 #dbeafe;
}

.sidebar-inferior {
    padding: 14px 12px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.boton-salir:hover {
    color: #fecaca;
    background: rgba(239, 68, 68, 0.12);
}

.nota-academica {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 12px 10px 4px;
    white-space: nowrap;
}

.nota-academica strong {
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 600;
    opacity: 0.7;
}

.nota-academica span {
    font-size: calc(9px * var(--fc-font-scale, 1));
    opacity: 0.45;
}

/* BARRA SUPERIOR */

.area-principal {
    min-height: 100vh;
    margin-left: var(--ancho-sidebar);
    display: flex;
    flex-direction: column;
    transition: margin-left 0.25s ease;
}

.barra-superior {
    position: sticky;
    top: 0;
    z-index: 30;
    min-height: 76px;
    padding: 12px 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    background: white;
    border-bottom: 1px solid #e8edf3;
}

.barra-izquierda,
.barra-derecha {
    display: flex;
    align-items: center;
    gap: 20px;
}

.boton-menu {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    color: #64748b;
    cursor: pointer;
}

.boton-menu:hover {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.ruta-navegacion {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #94a3b8;
}

.ruta-navegacion strong {
    color: #334155;
    font-weight: 600;
}

.separador {
    color: #cbd5e1;
}

.logo-institucional {
    padding-right: 20px;
    border-right: 1px solid #e2e8f0;
}

.logo-institucional img {
    width: 105px;
    height: auto;
    object-fit: contain;
}

.logo-alternativo {
    color: #e30613;
    font-size: calc(20px * var(--fc-font-scale, 1));
    font-weight: 800;
}

/* PERFIL */

.perfil {
    position: relative;
}

.boton-perfil {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    text-align: left;
}

.avatar {
    width: 39px;
    height: 39px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.datos-perfil {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.datos-perfil strong {
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    color: #1e293b;
}

.datos-perfil span {
    font-size: calc(10px * var(--fc-font-scale, 1));
    color: #64748b;
}

.flecha-perfil {
    width: 15px;
    height: 15px;
    color: #94a3b8;
}

.menu-perfil {
    position: absolute;
    right: 0;
    top: calc(100% + 18px);
    width: 245px;
    padding: 7px;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 12px 35px rgba(15, 23, 42, 0.12);
}

.informacion-perfil {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 13px;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}

.informacion-perfil strong {
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.informacion-perfil span {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #64748b;
}

.menu-perfil a,
.menu-perfil button {
    display: block;
    width: 100%;
    padding: 11px 13px;
    border-radius: 7px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    text-align: left;
    cursor: pointer;
}

.menu-perfil a:hover,
.menu-perfil button:hover {
    background: var(--fc-light);
}

.menu-perfil button {
    color: #dc2626;
}

/* CONTENIDO */

.contenido-principal {
    width: 100%;
    max-width: 1600px;
    flex: 1;
    margin: 0 auto;
    padding: 30px;
    min-width: 0;
}

.encabezado-pagina {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 26px;
}

.encabezado-pagina h1 {
    color: var(--fc-primary);
    font-size: calc(27px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -0.8px;
}

.encabezado-pagina p {
    margin-top: 6px;
    color: #64748b;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.pie-pagina {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 20px 30px 65px;
    color: #94a3b8;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

/* MENÚ CONTRAÍDO */

.menu-contraido .texto-marca,
.menu-contraido .texto-entorno,
.menu-contraido .enlace-menu span,
.menu-contraido .etiqueta-menu,
.menu-contraido .nota-academica {
    display: none;
}

.menu-contraido .marca {
    justify-content: center;
    padding: 28px 10px;
}

.menu-contraido .entorno-sidebar {
    justify-content: center;
    padding: 14px 5px;
}

.menu-contraido .enlace-menu {
    justify-content: center;
    padding: 13px 5px;
}

.fondo-movil {
    display: none;
}

/* ANIMACIONES */

.v-enter-active,
.v-leave-active {
    transition: opacity 0.18s, transform 0.18s;
}

.v-enter-from,
.v-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}

/* DISEÑO RESPONSIVO */

@media (max-width: 1050px) {
    .ruta-navegacion {
        display: none;
    }

    .contenido-principal {
        padding: 24px;
    }
}

@media (max-width: 768px) {
    .sidebar {
        width: 252px;
        transform: translateX(-100%);
        transition: transform 0.25s ease;
    }

    .menu-movil-abierto .sidebar {
        transform: translateX(0);
    }

    .area-principal {
        margin-left: 0;
    }

    .fondo-movil {
        display: block;
        position: fixed;
        inset: 0;
        z-index: 35;
        background: rgba(15, 23, 42, 0.5);
    }

    .barra-superior {
        padding: 12px 16px;
        gap: 10px;
    }

    .barra-derecha {
        gap: 12px;
    }

    .datos-perfil,
    .flecha-perfil {
        display: none;
    }

    .logo-institucional {
        padding-right: 12px;
    }

    .logo-institucional img {
        width: 85px;
    }

    .contenido-principal {
        padding: 20px 16px;
    }

    .encabezado-pagina h1 {
        font-size: calc(23px * var(--fc-font-scale, 1));
    }

    .menu-contraido .texto-marca,
    .menu-contraido .texto-entorno {
        display: flex;
    }

    .menu-contraido .enlace-menu span,
    .menu-contraido .etiqueta-menu {
        display: block;
    }

    .menu-contraido .enlace-menu {
        justify-content: flex-start;
        padding: 11px 13px;
    }
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        transition: none !important;
        animation: none !important;
    }
}

/* AGRUPACIÓN DE MÓDULOS */

.fc-grupo-titulo {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    width: calc(100% - 20px);
    padding: 4px 0;
    border: 0;
    background: transparent;
    font-family: inherit;
    text-align: left;
    cursor: pointer;
}

.fc-grupo-titulo span {
    white-space: normal;
    line-height: 1.5;
}

.fc-grupo-titulo:hover {
    opacity: 1;
    filter: brightness(1.15);
}

.fc-grupo-titulo:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 3px;
    border-radius: 4px;
}

.fc-grupo-flecha {
    width: 13px;
    height: 13px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform .2s ease;
}

.fc-grupo-cerrado {
    transform: rotate(-90deg);
}

.fc-grupo-enlaces {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

@media (min-width: 769px) {
    .menu-contraido .fc-grupo-titulo {
        display: none;
    }

    .menu-contraido .fc-grupo-enlaces {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid rgba(128, 128, 128, .18);
    }
}

@media (max-width: 768px) {
    .menu-contraido .fc-grupo-titulo {
        display: flex;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fc-grupo-flecha {
        transition: none;
    }
}

/* FC-IDENTIDAD-UNIFICADA */

.farma-layout {
    background: #FFFFFF;
    --ancho-sidebar: 252px;
}

.farma-layout.menu-contraido {
    --ancho-sidebar: 76px;
}





.sidebar {
    background: var(--fc-primary);
    color: #FFFFFF;
    border-right: 0;
}

.marca {
    padding: 24px 18px;
    gap: 12px;
}

.marca-icono {
    width: 43px;
    height: 43px;
    background: transparent;
    border-radius: 10px;
}

.marca-icono img {
    width: 39px;
    height: 39px;
    object-fit: contain;
}

.texto-marca strong {
    font-size: calc(20px * var(--fc-font-scale, 1));
    color: #FFFFFF;
}

.texto-marca span {
    font-size: calc(10px * var(--fc-font-scale, 1));
    color: var(--fc-sidebar-detalle);
    opacity: 1;
}

.entorno-sidebar {
    margin: 0 14px 14px;
    padding: 14px 12px;
    background: rgba(255,255,255,.08);
    border-color: rgba(255,255,255,.13);
}

.texto-entorno strong {
    font-size: calc(13px * var(--fc-font-scale, 1));
    white-space: normal;
}

.texto-entorno small {
    color: var(--fc-sidebar-detalle);
    opacity: 1;
}

.punto-entorno {
    background: var(--fc-sidebar-detalle);
}

.navegacion {
    padding: 0 12px 14px;
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,.2) transparent;
}

.etiqueta-menu {
    margin: 19px 10px 8px;
    color: var(--fc-sidebar-detalle);
    font-size: calc(10px * var(--fc-font-scale, 1));
    letter-spacing: .6px;
    line-height: 1.5;
}

.fc-grupo-titulo {
    padding-top: 10px;
    border-top: 1px solid rgba(255,255,255,.1);
}

.enlace-menu {
    min-height: 44px;
    margin-bottom: 3px;
    padding: 11px 12px;
    gap: 12px;
    border-radius: 8px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    color: rgba(255,255,255,.86);
}

.enlace-menu:hover {
    background: rgba(255,255,255,.1);
    color: #FFFFFF;
}

.enlace-menu.activo {
    background: var(--fc-sidebar-activo);
    color: #FFFFFF;
    box-shadow: inset 3px 0 0 var(--fc-sidebar-detalle);
}

.sidebar a:focus-visible,
.sidebar button:focus-visible {
    outline: 2px solid var(--fc-sidebar-detalle);
    outline-offset: 2px;
}

.sidebar-inferior {
    padding: 12px;
    border-top-color: rgba(255,255,255,.15);
}

.boton-salir:hover {
    color: #FECACA;
    background: rgba(239,68,68,.12);
}

/* ENCABEZADO */

.area-principal {
    background: #FFFFFF;
    min-width: 0;
}

.barra-superior {
    min-height: 82px;
    padding: 14px 30px;
    background: #FFFFFF;
    border-bottom: 1px solid #E2E8F0;
}

.barra-derecha {
    gap: 22px;
}

.logo-institucional {
    padding-right: 20px;
    border-right: 1px solid #E2E8F0;
}

.logo-institucional img {
    width: 110px;
    height: auto;
    object-fit: contain;
}

.fc-reloj-header {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    padding-right: 22px;
    border-right: 1px solid #E2E8F0;
}

.fc-reloj-header strong {
    font-size: calc(17px * var(--fc-font-scale, 1));
    line-height: 1.4;
    font-weight: 700;
    color: var(--fc-primary);
}

.fc-reloj-header span {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 500;
    color: #64748B;
    font-variant-numeric: tabular-nums;
}

.avatar {
    width: 43px;
    height: 43px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.datos-perfil strong {
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.datos-perfil span {
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* CONTENIDO DE LOS MODULOS */

.contenido-principal {
    max-width: 1600px;
    padding: 32px 32px 85px;
    background: #FFFFFF;
}

.encabezado-pagina {
    margin-bottom: 30px;
    padding-bottom: 24px;
    border-bottom: 1px solid #E2E8F0;
    gap: 20px;
}

.encabezado-pagina h1 {
    font-size: calc(30px * var(--fc-font-scale, 1));
    line-height: 1.25;
    font-weight: 700;
    color: var(--fc-primary);
}

.encabezado-pagina p {
    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.7;
    margin-top: 8px;
}

.pie-pagina {
    border-top: 1px solid #F1F5F9;
    padding: 20px 32px 75px;
    background: #FFFFFF;
}

@media (min-width: 769px) {
    .menu-contraido .marca {
        padding: 24px 10px;
    }

    .menu-contraido .enlace-menu {
        justify-content: center;
        padding: 12px 5px;
    }

    .menu-contraido .fc-grupo-titulo {
        display: none;
    }
}

@media (max-width: 1200px) {
    .ruta-navegacion {
        display: none;
    }

    .barra-derecha {
        gap: 15px;
    }

    .fc-reloj-header {
        padding-right: 15px;
    }

    .fc-reloj-header strong {
        font-size: calc(14px * var(--fc-font-scale, 1));
    }
}

@media (max-width: 768px) {
    .barra-superior {
        padding: 12px 16px;
        gap: 12px;
        min-height: 76px;
        flex-wrap: wrap;
    }

    .barra-derecha {
        flex: 1;
        justify-content: flex-end;
        gap: 12px;
    }

    .logo-institucional {
        padding-right: 10px;
    }

    .logo-institucional img {
        width: 80px;
    }

    .fc-reloj-header {
        padding-right: 0;
        border: 0;
    }

    .fc-reloj-header strong {
        font-size: calc(11px * var(--fc-font-scale, 1));
    }

    .fc-reloj-header span {
        font-size: calc(10px * var(--fc-font-scale, 1));
    }

    .contenido-principal {
        padding: 24px 16px 85px;
    }

    .encabezado-pagina {
        margin-bottom: 22px;
        padding-bottom: 18px;
    }

    .encabezado-pagina h1 {
        font-size: calc(25px * var(--fc-font-scale, 1));
    }

    .encabezado-pagina p {
        font-size: calc(13px * var(--fc-font-scale, 1));
    }
}

@media (max-width: 480px) {
    .barra-derecha {
        flex-wrap: wrap;
    }

    .fc-reloj-header {
        order: 3;
        flex-basis: 100%;
        align-items: flex-end;
    }
}

/* FC-LAYOUT-FINAL */

.farma-layout {
    font-family: var(--fc-font);
    font-weight: 400;
    background: #FFFFFF;
}





/* MENÚ LATERAL */

.sidebar {
    background: var(--fc-primary);
}

.marca {
    padding: 28px 20px 22px;
}

.marca-icono {
    width: 44px;
    height: 44px;
}

.marca-icono img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.texto-marca strong {
    font-size: calc(20px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -.3px;
}

.texto-marca span {
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.etiqueta-menu {
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 500;
    letter-spacing: .5px;
}

.enlace-menu {
    min-height: 40px;
    padding: 10px 12px;
    font-weight: 500;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.enlace-menu.activo {
    font-weight: 500;
    background: var(--fc-sidebar-activo);
    color: #FFFFFF;
}

.boton-salir {
    color: #FECACA;
}

/* ENCABEZADO */

.barra-superior {
    min-height: 76px;
    padding: 12px 28px;
    gap: 14px;
    background: #FFFFFF;
}

.barra-derecha {
    gap: 16px;
    min-width: 0;
}

.fc-reloj-header {
    order: 0;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 3px;
    padding-right: 20px;
    border-right: 1px solid #E2E8F0;
    text-align: right;
    white-space: nowrap;
}

.fc-reloj-header strong {
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 600;
    color: var(--fc-primary);
}

.fc-reloj-header span {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 400;
    color: #64748B;
}

.logo-institucional {
    order: 1;
    padding-right: 20px;
    border-right: 1px solid #E2E8F0;
    flex-shrink: 0;
}

.logo-institucional img {
    width: 105px;
    height: auto;
    object-fit: contain;
}

.perfil {
    order: 2;
    flex-shrink: 0;
}

.avatar {
    width: 39px;
    height: 39px;
    font-weight: 600;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.datos-perfil strong {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.datos-perfil span {
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 400;
}

/* CONTENIDO GENERAL */

.area-principal,
.contenido-principal {
    background: #FFFFFF;
    min-width: 0;
}

.contenido-principal {
    max-width: 1600px;
    padding: 26px 28px 95px;
}

.encabezado-pagina {
    margin-bottom: 24px;
    padding-bottom: 18px;
    border-bottom: 1px solid #E2E8F0;
    gap: 16px;
}

.encabezado-pagina h1 {
    font-size: calc(28px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -.4px;
    color: var(--fc-primary);
}

.encabezado-pagina p {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 400;
    line-height: 1.6;
    margin-top: 6px;
    color: #64748B;
}

.pie-pagina {
    padding: 20px 28px 75px;
}

/* ADAPTACIÓN RESPONSIVA */

@media (max-width: 1450px) {
    .fc-reloj-header strong {
        font-size: calc(14px * var(--fc-font-scale, 1));
    }

    .barra-derecha {
        gap: 12px;
    }
}

@media (max-width: 768px) {
    .barra-superior {
        padding: 12px 16px;
        flex-wrap: nowrap;
    }

    .barra-derecha {
        gap: 10px;
        flex-wrap: nowrap;
    }

    .fc-reloj-header {
        order: 0;
        flex-basis: auto;
        white-space: normal;
        padding-right: 10px;
        border-right: 1px solid #E2E8F0;
    }

    .fc-reloj-header strong {
        font-size: calc(11px * var(--fc-font-scale, 1));
    }

    .fc-reloj-header span {
        font-size: calc(10px * var(--fc-font-scale, 1));
    }

    .logo-institucional {
        padding-right: 10px;
    }

    .logo-institucional img {
        width: 80px;
    }

    .contenido-principal {
        padding: 20px 16px 90px;
    }

    .encabezado-pagina h1 {
        font-size: calc(24px * var(--fc-font-scale, 1));
    }

    .encabezado-pagina {
        margin-bottom: 20px;
    }
}

@media (max-width: 400px) {
    .barra-superior {
        padding: 10px;
        gap: 8px;
    }

    .barra-derecha {
        gap: 8px;
    }

    .logo-institucional img {
        width: 65px;
    }

    .fc-reloj-header,
    .logo-institucional {
        padding-right: 6px;
    }
}

/* FC-ORDEN-ENCABEZADO-FINAL */

.barra-derecha {
    display: flex;
    align-items: center;
    gap: 20px;
}

.barra-derecha > .fc-reloj-header {
    order: -3;
    padding-right: 20px;
    border-right: 1px solid #E2E8F0;
}

.barra-derecha > .logo-institucional,
.barra-derecha > .logo-inacap {
    order: -2;
    padding-right: 20px;
    border-right: 1px solid #E2E8F0;
}

.barra-derecha > .perfil {
    order: -1;
}

.barra-derecha > .separador-vertical {
    display: none;
}

@media (max-width: 768px) {
    .barra-derecha {
        gap: 10px;
    }

    .barra-derecha > .fc-reloj-header,
    .barra-derecha > .logo-institucional,
    .barra-derecha > .logo-inacap {
        padding-right: 10px;
    }
}


.carro-pendiente,
.carro-pendiente:hover {
    opacity: 0.55;
    cursor: not-allowed;
    background: transparent;
}

.carro-pendiente small {
    display: block;
    font-size: calc(10px * var(--fc-font-scale, 1));
    margin-top: 3px;
    font-weight: 400;
}


/* ==========================================
   FC-PALETA-PASTEL
   Identidad visual por entorno
   ========================================== */

.farma-layout {
    background: var(--fc-background);
    color: var(--fc-text);
}

/* MENU LATERAL */

.sidebar {
    background: var(--fc-sidebar);
    color: var(--fc-sidebar-texto);
    border-right: 1px solid var(--fc-border);
}

.marca {
    color: var(--fc-sidebar-texto);
}

.marca-icono {
    background: transparent;
}

.texto-marca strong {
    color: var(--fc-sidebar-texto);
}

.texto-marca span {
    color: var(--fc-sidebar-detalle);
    opacity: 1;
}

/* IDENTIFICACION DEL ENTORNO */

.entorno-sidebar {
    background: rgba(255, 255, 255, .48);
    border: 1px solid var(--fc-border);
    color: var(--fc-sidebar-texto);
}

.punto-entorno,
[data-entorno="privada"] .punto-entorno,
[data-entorno="cesfam"] .punto-entorno {
    background: var(--fc-accent);
    box-shadow: 0 0 0 4px var(--fc-sidebar-activo);
}

.texto-entorno small,
.texto-entorno span {
    color: var(--fc-sidebar-detalle);
    opacity: 1;
}

.texto-entorno strong {
    color: var(--fc-sidebar-texto);
}

/* NAVEGACION */

.navegacion {
    scrollbar-width: thin;
    scrollbar-color: var(--fc-decoracion) transparent;
}

.etiqueta-menu {
    color: var(--fc-sidebar-texto);
    font-weight: 600;
}

.fc-grupo-titulo {
    border-top-color: var(--fc-decoracion);
}

.fc-grupo-titulo:hover {
    color: var(--fc-primary);
    filter: none;
}

.fc-grupo-flecha {
    color: var(--fc-sidebar-detalle);
}

.enlace-menu {
    color: var(--fc-sidebar-texto);
    background: transparent;
}

.enlace-menu svg {
    color: var(--fc-sidebar-detalle);
}

.enlace-menu:hover {
    background: var(--fc-sidebar-hover);
    color: var(--fc-primary);
}

.enlace-menu.activo {
    background: var(--fc-sidebar-activo);
    color: var(--fc-sidebar-texto);
    font-weight: 600;
    box-shadow: inset 3px 0 0 var(--fc-accent);
}

.enlace-menu.activo svg,
.enlace-menu:hover svg {
    color: var(--fc-primary);
}

.sidebar a:focus-visible,
.sidebar button:focus-visible {
    outline-color: var(--fc-accent);
}

/* PARTE INFERIOR DEL MENU */

.sidebar-inferior {
    border-top-color: var(--fc-decoracion);
}

.boton-salir,
.boton-salir svg {
    color: #B91C1C;
}

.boton-salir:hover {
    color: #991B1B;
    background: #FEE2E2;
}

.boton-salir:hover svg {
    color: #991B1B;
}

.nota-academica strong,
.nota-academica span {
    color: var(--fc-sidebar-texto);
    opacity: 1;
}

/* MODULOS PENDIENTES */

.carro-pendiente,
.carro-pendiente:hover {
    color: var(--fc-sidebar-texto);
    background: transparent;
    opacity: .55;
    cursor: not-allowed;
}

/* ENCABEZADO SUPERIOR */

.barra-superior {
    background: #FFFFFF;
    border-bottom-color: var(--fc-border);
}

.boton-menu {
    border-color: var(--fc-border);
    color: var(--fc-primary);
}

.boton-menu:hover {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.ruta-navegacion strong {
    color: var(--fc-primary);
}

.barra-derecha > .fc-reloj-header,
.barra-derecha > .logo-institucional,
.barra-derecha > .logo-inacap {
    border-right-color: var(--fc-border);
}

.fc-reloj-header strong {
    color: var(--fc-primary);
}

.avatar {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.menu-perfil {
    border-color: var(--fc-border);
}

.informacion-perfil {
    border-bottom-color: var(--fc-border);
}

/* CONTENIDO PRINCIPAL */

.area-principal,
.contenido-principal {
    background: var(--fc-background);
}

.encabezado-pagina {
    border-bottom-color: var(--fc-border);
}

.encabezado-pagina h1 {
    color: var(--fc-primary);
}

.pie-pagina {
    background: var(--fc-background);
    border-top-color: var(--fc-border);
}

@media (min-width: 769px) {
    .menu-contraido .fc-grupo-enlaces {
        border-top-color: var(--fc-decoracion);
    }
}

</style>
