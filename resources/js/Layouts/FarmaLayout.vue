<script setup>
import NotificacionesGlobales from '@/Components/NotificacionesGlobales.vue'
// FC-CAMBIO-ENTORNO-DIRECTO
import { computed as computedEntorno } from 'vue'
import { usePage as usePageEntorno } from '@inertiajs/vue3'

const paginaEntorno = usePageEntorno()

const entornoDestino = computedEntorno(() =>
    paginaEntorno.props.entorno === 'cesfam'
        ? 'privada'
        : 'cesfam'
)

const rutaCambioEntorno = computedEntorno(() =>
    `/seleccionar-entorno/${entornoDestino.value}`
)

const textoCambioEntorno = computedEntorno(() =>
    entornoDestino.value === 'cesfam'
        ? 'Cambiar a CESFAM'
        : 'Cambiar a farmacia privada'
)

const puedeCambiarEntorno = computedEntorno(() => {
    const rol = paginaEntorno.props.auth?.user?.rol
    const nombre = typeof rol === 'string'
        ? rol
        : rol?.nombre

    return [
        'Administrador',
        'Quimico Farmaceutico',
        'Tecnico en Farmacia'
    ].includes(nombre)
})

import MarcaAcademica from '@/Components/MarcaAcademica.vue'
import FooterInstitucional from '@/Components/FooterInstitucional.vue'

import { computed, ref, onMounted, onUnmounted } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const page = usePage()

defineProps({
    ocultarEncabezado: {
        type: Boolean,
        default: false,
    },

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
        nombre: 'Auditoría y trazabilidad',
        ruta: '/auditoria',
        icono: 'recetas',
        entornos: ['privada', 'cesfam'],
        roles: rolesGestion,
    },
    {
        nombre: 'Medicamentos',
        ruta: '/medicamentos',
        icono: 'medicamentos',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Medicamentos controlados',
        ruta: '/medicamentos-controlados',
        icono: 'medicamentos',
        entornos: ['privada', 'cesfam'],
        roles: rolesOperativos,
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
nombre: 'Caja diaria',
        ruta: '/caja',
        icono: 'caja',
        entornos: ['privada'],
        roles: ['Administrador', 'Quimico Farmaceutico', 'Tecnico en Farmacia', 'Vendedor'],
    },
    {
        nombre: 'Ventas',
        ruta: '/ventas',
        icono: 'ventas',
        entornos: ['privada'],
    },
    {
        nombre: 'Convenios y coberturas',
        ruta: '/convenios',
        icono: 'convenios',
        entornos: ['privada'],
        roles: rolesGestion,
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
                '/caja',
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
    caja: 'M3 5h18v14H3z M3 10h18 M7 15h4 M16 15h2',

    convenios: 'M3 5h18v14H3z M3 10h18 M7 15h4 M15 15h2',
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
        id: 'seguridad',
        titulo: 'SEGURIDAD Y CONTROL',
        rutas: ['/auditoria'],
    },
    {
        id: 'farmaceutica',
        titulo: 'GESTIÓN FARMACÉUTICA',
        rutas: ['/medicamentos', '/medicamentos-controlados'],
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
        rutas: ['/caja', '/ventas', '/convenios', '/recetas'],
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
    <NotificacionesGlobales />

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
                    v-if="puedeCambiarEntorno"
                    :href="rutaCambioEntorno"
                    class="enlace-menu"
                    :title="textoCambioEntorno"
                >
                    <svg viewBox="0 0 24 24">
                        <path :d="iconos.cambiar" />
                    </svg>

                    <span>{{ textoCambioEntorno }}</span>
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

                                <Link
                                    v-if="puedeCambiarEntorno"
                                    :href="rutaCambioEntorno"
                                    @click="cerrarMenus"
                                >
                                    {{ textoCambioEntorno }}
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

                <slot v-if="!ocultarEncabezado" name="acciones" />

                <slot :modulos="modulosVisibles" :es-administrador="esAdministrador" />

            </main>

            <FooterInstitucional variante="compacto" />

        </div>

        <!-- MARCA DE AGUA -->

        <MarcaAcademica />

    </div>
</template>

<style scoped>
.farma-layout { --ancho-sidebar: 252px; min-height: 100vh; background: var(--fc-background); color: var(--fc-text); font-family: var(--fc-font); }
.farma-layout.menu-contraido { --ancho-sidebar: 76px; }
.sidebar { position: fixed; inset: 0 auto 0 0; z-index: 40; width: var(--ancho-sidebar); display: flex; flex-direction: column; background: var(--fc-sidebar); color: var(--fc-sidebar-texto); border-right: 1px solid var(--fc-border); overflow: hidden; transition: width .2s ease; }
.marca { display: flex; align-items: center; gap: 12px; padding: 24px 18px; color: inherit; text-decoration: none; }
.marca-icono { width: 44px; height: 44px; flex-shrink: 0; }
.marca-icono img { width: 100%; height: 100%; object-fit: contain; }
.texto-marca, .texto-entorno, .datos-perfil, .nota-academica, .informacion-perfil { display: flex; flex-direction: column; gap: 3px; }
.texto-marca strong { font-size: 20px; font-weight: 700; }
.texto-marca span, .texto-entorno span, .nota-academica span { font-size: 11px; color: var(--fc-sidebar-detalle); }
.entorno-sidebar { display: flex; align-items: center; gap: 12px; margin: 0 14px 14px; padding: 12px; background: #ffffff80; border: 1px solid var(--fc-border); border-radius: 10px; }
.punto-entorno { width: 9px; height: 9px; flex-shrink: 0; border-radius: 50%; background: var(--fc-accent); box-shadow: 0 0 0 4px var(--fc-sidebar-activo); }
.texto-entorno small { font-size: 10px; color: var(--fc-sidebar-detalle); }
.texto-entorno strong { font-size: 13px; }
.navegacion { flex: 1; min-height: 0; overflow-y: auto; overflow-x: hidden; padding: 0 12px 14px; scrollbar-width: thin; scrollbar-color: var(--fc-decoracion) transparent; }
.etiqueta-menu { margin: 16px 8px 7px; color: var(--fc-sidebar-texto); font-size: 10px; font-weight: 700; letter-spacing: .4px; }
.fc-grupo-titulo { display: flex; align-items: center; justify-content: space-between; gap: 6px; width: calc(100% - 16px); padding: 10px 0 4px; border-top: 1px solid var(--fc-decoracion); text-align: left; }
.fc-grupo-flecha { width: 13px; height: 13px; transition: transform .2s ease; }
.fc-grupo-cerrado { transform: rotate(-90deg); }
.fc-grupo-enlaces { display: flex; flex-direction: column; }
.enlace-menu { display: flex; align-items: center; gap: 11px; width: 100%; min-height: 40px; padding: 9px 11px; margin-bottom: 3px; border-radius: 8px; color: var(--fc-sidebar-texto); font-size: 13px; text-align: left; text-decoration: none; }
.enlace-menu svg, .boton-menu svg, .flecha-perfil, .fc-grupo-flecha { fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
.enlace-menu svg, .boton-menu svg { width: 19px; height: 19px; }
.enlace-menu:hover { background: var(--fc-sidebar-hover); }
.enlace-menu.activo { background: var(--fc-sidebar-activo); box-shadow: inset 3px 0 var(--fc-accent); font-weight: 700; }
.sidebar-inferior { padding: 12px; border-top: 1px solid var(--fc-decoracion); }
.boton-salir { color: var(--fc-danger); }
.boton-salir:hover { background: var(--fc-danger-light); }
.nota-academica { margin: 10px 8px 0; font-size: 11px; }
.carro-pendiente, .carro-pendiente:hover { opacity: .55; background: transparent; cursor: not-allowed; }
.carro-pendiente small { display: block; font-size: 10px; }
.area-principal { display: flex; flex-direction: column; min-height: 100vh; min-width: 0; margin-left: var(--ancho-sidebar); transition: margin-left .2s ease; }
.barra-superior { position: sticky; top: 0; z-index: 30; display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 76px; padding: 12px 28px; background: white; border-bottom: 1px solid var(--fc-border); }
.barra-izquierda, .barra-derecha { display: flex; align-items: center; gap: 16px; min-width: 0; }
.boton-menu { display: grid; place-items: center; width: 38px; height: 38px; border: 1px solid var(--fc-border); border-radius: 8px; color: var(--fc-primary); flex-shrink: 0; }
.boton-menu:hover { background: var(--fc-light); }
.ruta-navegacion { display: flex; align-items: center; gap: 9px; color: var(--fc-muted); font-size: 13px; }
.ruta-navegacion strong { color: var(--fc-heading); }
.fc-reloj-header { display: flex; flex-direction: column; align-items: flex-end; color: var(--fc-primary); font-size: 13px; text-align: right; }
.fc-reloj-header span { color: var(--fc-muted); font-size: 12px; font-variant-numeric: tabular-nums; }
.fc-reloj-header, .logo-institucional { padding-right: 16px; border-right: 1px solid var(--fc-border); }
.logo-institucional { flex-shrink: 0; }
.logo-institucional img { width: 105px; height: auto; object-fit: contain; }
.logo-alternativo { color: #E30613; font-weight: 900; }
.perfil { position: relative; flex-shrink: 0; }
.boton-perfil { display: flex; align-items: center; gap: 10px; text-align: left; }
.avatar { display: grid; place-items: center; width: 39px; height: 39px; border-radius: 10px; background: var(--fc-light); color: var(--fc-primary); font-weight: 700; }
.datos-perfil strong { font-size: 13px; }
.datos-perfil span { font-size: 11px; color: var(--fc-muted); }
.flecha-perfil { width: 15px; height: 15px; }
.menu-perfil { position: absolute; right: 0; top: calc(100% + 14px); width: 245px; padding: 7px; background: white; border: 1px solid var(--fc-border); border-radius: 12px; box-shadow: var(--fc-shadow-hover); }
.informacion-perfil { padding: 12px; border-bottom: 1px solid var(--fc-border); overflow-wrap: anywhere; }
.informacion-perfil span { font-size: 12px; color: var(--fc-muted); }
.menu-perfil a, .menu-perfil button { display: block; width: 100%; padding: 10px 12px; border-radius: 7px; font-size: 13px; text-align: left; }
.menu-perfil a:hover, .menu-perfil button:hover { background: var(--fc-light); }
.menu-perfil button { color: var(--fc-danger); }
.contenido-principal { flex: 1; width: 100%; max-width: 1600px; min-width: 0; margin: 0 auto; padding: 26px 28px 95px; }
.encabezado-pagina { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid var(--fc-border); }
.encabezado-pagina h1 { color: var(--fc-heading); font-size: var(--fc-font-title); font-weight: 700; }
.encabezado-pagina p { color: var(--fc-muted); margin-top: 6px; }
.fondo-movil { display: none; }
.v-enter-active, .v-leave-active { transition: opacity .18s ease; }
.v-enter-from, .v-leave-to { opacity: 0; }
@media (min-width: 769px) {
    .menu-contraido :is(.texto-marca, .texto-entorno, .enlace-menu span, .etiqueta-menu, .nota-academica) { display: none; }
    .menu-contraido :is(.marca, .entorno-sidebar, .enlace-menu) { justify-content: center; padding-inline: 5px; }
    .menu-contraido .fc-grupo-enlaces { margin-top: 8px; padding-top: 8px; border-top: 1px solid var(--fc-decoracion); }
}
@media (max-width: 1200px) { .ruta-navegacion { display: none; } }
@media (max-width: 768px) {
    .sidebar { width: 252px; transform: translateX(-100%); visibility: hidden; transition: transform .2s ease, visibility .2s; }
    .menu-movil-abierto .sidebar { transform: translateX(0); visibility: visible; }
    .area-principal { margin-left: 0; }
    .fondo-movil { display: block; position: fixed; inset: 0; z-index: 35; background: #0f172a80; }
    .barra-superior { padding: 12px; gap: 8px; }
    .barra-derecha { gap: 8px; }
    .fc-reloj-header { font-size: 11px; }
    .fc-reloj-header, .logo-institucional { padding-right: 8px; }
    .logo-institucional img { width: 80px; }
    .datos-perfil, .flecha-perfil { display: none; }
    .contenido-principal { padding: 20px 16px 95px; }
}
@media (prefers-reduced-motion: reduce) { .sidebar, .area-principal, .fc-grupo-flecha, .v-enter-active, .v-leave-active { transition: none; } }
</style>

<style>
/* FC-ACCIONES-DEFINITIVAS */

.fc-acciones-encabezado:empty {
    display: none;
}

.fc-acciones-encabezado,
.fc-acciones-unificadas {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
}

.fc-acciones-encabezado button {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 10px !important;
    min-height: 50px !important;
    width: auto !important;
    min-width: 190px;
    padding: 12px 22px !important;
    border-radius: 8px !important;
    border: 1px solid var(--fc-accent) !important;
    background: var(--fc-accent) !important;
    color: white !important;
    font-family: inherit !important;
    font-size: calc(14px * var(--fc-font-scale, 1)) !important;
    font-weight: 600 !important;
    text-transform: none !important;
    letter-spacing: 0 !important;
    box-shadow: none !important;
    cursor: pointer;
}

.fc-acciones-encabezado button:hover {
    background: var(--fc-hover) !important;
}

.fc-acciones-encabezado button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.fc-acciones-encabezado button.blanco {
    background: white !important;
    color: var(--fc-primary) !important;
    border-color: var(--fc-border) !important;
}

.fc-acciones-encabezado button svg {
    width: 21px !important;
    height: 21px !important;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
}

@media (max-width: 650px) {
    .fc-acciones-encabezado,
    .fc-acciones-unificadas {
        justify-content: flex-start;
        width: 100%;
    }

    .fc-acciones-encabezado button {
        min-width: 0;
        max-width: 100%;
    }
}
</style>
