
<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'

import FarmaLayout from '@/Layouts/FarmaLayout.vue'

const page = usePage()

const props = defineProps({
    alertas: {
        type: Object,
        default: () => ({}),
    },
})

const cerrandoSesion = ref(false)
const menuAbierto = ref(false)
const menuContraido = ref(false)
const menuMovil = ref(false)
const logoDisponible = ref(true)

// USUARIO Y PERMISOS

const usuario = computed(() => page.props.auth?.user ?? null)

const nombreUsuario = computed(
    () => usuario.value?.name ?? 'Usuario'
)

const rolUsuario = computed(
    () => usuario.value?.rol ?? 'Sin rol asignado'
)

const iniciales = computed(() =>
    nombreUsuario.value
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(nombre => nombre.charAt(0).toUpperCase())
        .join('')
)

const esAdministrador = computed(
    () => rolUsuario.value === 'Administrador'
)

const puedeConsultarDispensaciones = computed(() =>
    [
        'Administrador',
        'Quimico Farmaceutico',
        'Tecnico en Farmacia',
    ].includes(rolUsuario.value)
)

// ENTORNO DE TRABAJO

const entornoActual = computed(() =>
    ['privada', 'cesfam'].includes(page.props.entorno)
        ? page.props.entorno
        : null
)

const nombreEntorno = computed(() => {
    if (entornoActual.value === 'privada') {
        return 'Farmacia Privada'
    }

    if (entornoActual.value === 'cesfam') {
        return 'Farmacia Asistencial (CESFAM)'
    }

    return 'Entorno no seleccionado'
})

const descripcionEntorno = computed(() => {
    if (entornoActual.value === 'privada') {
        return 'Gestiona medicamentos, inventario y ventas simuladas desde un solo lugar.'
    }

    if (entornoActual.value === 'cesfam') {
        return 'Gestiona medicamentos, pacientes, recetas y dispensaciones asistenciales.'
    }

    return 'Selecciona un entorno de trabajo para comenzar.'
})

const fechaActual = new Intl.DateTimeFormat('es-CL', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'America/Santiago',
}).format(new Date())

// ICONOS SVG

const iconos = {
    dashboard: 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',

    medicamentos: 'M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7',

    inventario: 'M3 7l9-4 9 4-9 4-9-4z M3 7v10l9 4 9-4V7 M12 11v10 M7.5 5l9 4',

    movimientos: 'M3 7h17 M16 3l4 4-4 4 M21 17H4 M8 13l-4 4 4 4',

    transferencias: 'M3 7h18 M17 3l4 4-4 4 M21 17H3 M7 13l-4 4 4 4',

    ventas: 'M2 3h3l3 13h11l3-9H6 M9 21h.01 M18 21h.01',

    pacientes: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75',

    recetas: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h6',

    dispensaciones: 'M8 4h8v4h4v13H4V8h4z M8 4V2h8v2 M12 11v7 M8.5 14.5h7',

    usuarios: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M9 12l2 2 4-4',

    cambiar: 'M4 7h16 M16 3l4 4-4 4 M20 17H4 M8 13l-4 4 4 4',

    salir: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4 M16 17l5-5-5-5 M21 12H9',

    menu: 'M3 6h18 M3 12h18 M3 18h18',

    flecha: 'M5 12h14 M13 6l6 6-6 6',

    derecha: 'M9 6l6 6-6 6',

    abajo: 'M6 9l6 6 6-6',

    cerrar: 'M6 6l12 12 M18 6L6 18',

    alerta: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20 M12 7v6 M12 17h.01',

    stock: 'M3 4v16h18 M6 8l5 5 4-4 6 6 M16 15h5v-5',

    reloj: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20 M12 6v6l4 2',

    vencido: 'M3 5h18v16H3z M7 2v6 M17 2v6 M3 10h18 M9 13l6 5 M15 13l-6 5',

    calendario: 'M3 5h18v16H3z M7 2v6 M17 2v6 M3 10h18',

    informacion: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20 M12 11v6 M12 7h.01',

    farmacia: 'M3 10l9-7 9 7v11H3z M9 14h6 M12 11v6',

    panel: 'M3 3h18v18H3z M9 3v18',

    check: 'M5 12l4 4L19 6',
}

// INDICADORES REALES DEL INVENTARIO

const indicadores = computed(() => [
    {
        nombre: 'Quiebres de stock',
        cantidad: Number(props.alertas?.quiebres_stock ?? 0),
        descripcion: 'Medicamentos sin stock utilizable',
        icono: 'alerta',
        color: '#B91C1C',
        fondo: '#FEF2F2',
    },
    {
        nombre: 'Stock bajo',
        cantidad: Number(props.alertas?.stock_bajo ?? 0),
        descripcion: 'Medicamentos bajo el mínimo configurado',
        icono: 'stock',
        color: '#C2410C',
        fondo: '#FFF7ED',
    },
    {
        nombre: 'Próximos a vencer',
        cantidad: Number(props.alertas?.proximos_vencer ?? 0),
        descripcion: 'Lotes con vencimiento cercano',
        icono: 'reloj',
        color: '#A16207',
        fondo: '#FFFBEB',
    },
    {
        nombre: 'Lotes vencidos',
        cantidad: Number(props.alertas?.lotes_vencidos ?? 0),
        descripcion: 'Lotes vencidos con existencias',
        icono: 'vencido',
        color: '#B91C1C',
        fondo: '#FEF2F2',
    },
])

const totalAlertas = computed(() =>
    indicadores.value.reduce(
        (suma, item) => suma + item.cantidad,
        0
    )
)

// MÓDULOS EXISTENTES

const modulos = [
    {
        nombre: 'Medicamentos',
        descripcion: 'Consulta y gestión del catálogo de medicamentos.',
        enlace: '/medicamentos',
        icono: 'medicamentos',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Inventario y lotes',
        descripcion: 'Control de existencias, lotes y vencimientos.',
        enlace: '/lotes',
        icono: 'inventario',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Movimientos',
        descripcion: 'Registro de entradas y salidas de inventario.',
        enlace: '/movimientos',
        icono: 'movimientos',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Transferencias',
        descripcion: 'Redistribución de medicamentos entre ubicaciones internas.',
        enlace: '/transferencias',
        icono: 'transferencias',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Ventas',
        descripcion: 'Ventas y comprobantes de compra simulados.',
        enlace: '/ventas',
        icono: 'ventas',
        entornos: ['privada'],
    },
    {
        nombre: 'Pacientes',
        descripcion: 'Registro de pacientes y antecedentes.',
        enlace: '/pacientes',
        icono: 'pacientes',
        entornos: ['cesfam'],
    },
    {
        nombre: 'Programas de salud',
        descripcion: 'Gestion de programas GES/AUGE y pacientes cronicos.',
        enlace: '/programas-salud',
        icono: 'pacientes',
        entornos: ['cesfam'],
    },
    {
        nombre: 'Recetas',
        descripcion: 'Registro y consulta de recetas médicas simuladas.',
        enlace: '/recetas',
        icono: 'recetas',
        entornos: ['privada', 'cesfam'],
    },
    {
        nombre: 'Dispensaciones',
        descripcion: 'Registro de entrega asistencial de medicamentos.',
        enlace: '/dispensaciones',
        icono: 'dispensaciones',
        entornos: ['cesfam'],
    },
]

const modulosVisibles = computed(() =>
    modulos.filter(modulo => {
        if (
            !entornoActual.value ||
            !modulo.entornos.includes(entornoActual.value)
        ) {
            return false
        }

        if (modulo.nombre === 'Programas de salud') {
            return [
                'Administrador',
                'Quimico Farmaceutico',
            ].includes(rolUsuario.value)
        }

        if (
            ['Dispensaciones', 'Transferencias'].includes(modulo.nombre)
        ) {
            return puedeConsultarDispensaciones.value
        }

        return true
    })
)

// NAVEGACIÓN Y SESIÓN

function alternarMenu() {
    if (window.innerWidth <= 768) {
        menuMovil.value = !menuMovil.value
    } else {
        menuContraido.value = !menuContraido.value
    }
}

function cerrarMenu() {
    menuAbierto.value = false
    menuMovil.value = false
}

function cerrarSesion() {
    if (cerrandoSesion.value) return

    cerrarMenu()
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
]

const gruposCerrados = ref({})

const gruposMenu = computed(() => {

    const categorias = categoriasMenu.filter(
        categoria =>
            !categoria.entornos ||
            categoria.entornos.includes(entornoActual.value)
    )

    const grupos = categorias.map(categoria => ({
        ...categoria,
        modulos: categoria.rutas
            .map(ruta =>
                modulosVisibles.value.find(
                    modulo => modulo.enlace === ruta
                )
            )
            .filter(Boolean),
    }))

    const rutasAsignadas = new Set(
        categorias.flatMap(categoria => categoria.rutas)
    )

    const otros = modulosVisibles.value.filter(
        modulo => !rutasAsignadas.has(modulo.enlace)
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


const relojDashboard = ref(new Date())

let intervaloDashboard = null

const fechaDashboard = computed(() => {
    const fecha = new Intl.DateTimeFormat('es-CL', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'America/Santiago'
    }).format(relojDashboard.value)

    return fecha.charAt(0).toUpperCase() + fecha.slice(1)
})

const horaDashboard = computed(() => {
    return new Intl.DateTimeFormat('es-CL', {
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
        timeZone: 'America/Santiago'
    }).format(relojDashboard.value)
})

onMounted(() => {
    intervaloDashboard = setInterval(() => {
        relojDashboard.value = new Date()
    }, 1000)
})

onUnmounted(() => {
    clearInterval(intervaloDashboard)
})


const descripcionesAccesos = {
    '/medicamentos': 'Consulta y gestión del catálogo.',
    '/lotes': 'Control de existencias, lotes y vencimientos.',
    '/movimientos': 'Registro de entradas y salidas.',
    '/transferencias': 'Distribución interna de medicamentos.',
    '/reposicion-stock': 'Reposición y diferencias de inventario.',
    '/proveedores': 'Gestión de proveedores farmacéuticos.',
    '/ordenes-compra': 'Compras y recepción de medicamentos.',
    '/ventas': 'Ventas y comprobantes simulados.',
    '/pacientes': 'Registro y consulta de pacientes.',
    '/programas-salud': 'Programas GES/AUGE y pacientes crónicos.',
    '/recetas': 'Registro y consulta de recetas médicas.',
    '/dispensaciones': 'Entrega asistencial de medicamentos.',
    '/carros-paro': 'Gestión del carro de paro.',
    '/usuarios': 'Administración de usuarios del sistema.',
}

Object.assign(iconos, {
    reposicion: 'M20 7v5h-5 M4 17v-5h5 M5 9a8 8 0 0 1 13-4l2 2 M4 17l2 2a8 8 0 0 0 13-4',
    proveedores: 'M3 4h12v13H3z M15 8h4l3 4v5h-7 M7 20h.01 M18 20h.01',
    compras: 'M6 3h12v18H6z M9 9h6 M9 13h6 M9 17h4',
    cruz: 'M9 3h6v6h6v6h-6v6H9v-6H3V9h6z',
})

function accesosDashboard(modulos, administrador) {
    const disponibles = modulos.map(modulo => ({
        ...modulo,
        enlace: modulo.ruta,
        descripcion: descripcionesAccesos[modulo.ruta] ?? '',
    }))

    if (administrador) {
        disponibles.push({
            nombre: 'Usuarios',
            enlace: '/usuarios',
            icono: 'usuarios',
            descripcion: descripcionesAccesos['/usuarios'],
        })
    }

    return disponibles
}

</script>


<template>
    <Head title="Panel principal" />

    <FarmaLayout
        titulo="Panel principal"
        subtitulo="Resumen general y accesos al sistema"
        v-slot="{ modulos, esAdministrador }"
    >
        <div
            class="fc-dashboard-unificado"
            :data-entorno="entornoActual || 'privada'"
        >


                <!-- BIENVENIDA -->

                <section class="bienvenida">

                    <div class="bienvenida-decoracion" aria-hidden="true">

                        <svg viewBox="0 0 280 220">

                            <circle
                                cx="200" cy="100" r="95"
                                fill="none"
                                stroke="white"
                                stroke-opacity=".12"
                            />

                            <circle
                                cx="200" cy="100" r="125"
                                fill="none"
                                stroke="white"
                                stroke-opacity=".08"
                            />

                            <g transform="rotate(35 185 110)">

                                <rect
                                    x="155" y="35"
                                    width="60" height="150"
                                    rx="30"
                                    fill="white"
                                    fill-opacity=".10"
                                    stroke="white"
                                    stroke-opacity=".35"
                                    stroke-width="2"
                                />

                                <path
                                    d="M155 110H215V155A30 30 0 0 1 155 155Z"
                                    fill="white"
                                    fill-opacity=".25"
                                />

                                <path
                                    d="M155 110H215"
                                    stroke="white"
                                    stroke-opacity=".4"
                                />

                            </g>

                            <path
                                d="M60 30V60M45 45H75"
                                stroke="white"
                                stroke-opacity=".2"
                                stroke-width="8"
                            />

                            <path
                                d="M245 160V180M235 170H255"
                                stroke="white"
                                stroke-opacity=".2"
                                stroke-width="5"
                            />

                        </svg>

                    </div>

                    <div class="bienvenida-contenido">



                        <h2>
                            ¡Bienvenido/a, {{ nombreUsuario }}!
                        </h2>

                        <p>{{ descripcionEntorno }}</p>

                        <div class="bienvenida-inferior">

                            <span>
                                <svg class="icono" viewBox="0 0 24 24">
                                    <path :d="iconos.usuarios"/>
                                </svg>

                                {{ rolUsuario }}
                            </span>

                            <span>
                                <svg class="icono" viewBox="0 0 24 24">
                                    <path :d="iconos.informacion"/>
                                </svg>

                                Simulación académica
                            </span>

                        </div>

                    </div>

                </section>

<!-- ALERTAS DE INVENTARIO -->

                <section
                    class="seccion"
                    aria-labelledby="titulo-alertas"
                >

                    <div class="seccion-encabezado">

                        <div>
                            <h2 id="titulo-alertas">
                                Alertas de inventario
                            </h2>

                            <p>
                                Indicadores obtenidos de los registros del sistema.
                            </p>
                        </div>


                    </div>

                    <div
                        class="fc-aviso-inventario"
                        :class="totalAlertas > 0
                            ? 'fc-aviso-pendiente'
                            : 'fc-aviso-correcto'"
                        role="status"
                    >
                        <div class="fc-aviso-icono">
                            <svg class="icono" viewBox="0 0 24 24">
                                <path :d="totalAlertas > 0
                                    ? iconos.alerta
                                    : iconos.check"/>
                            </svg>
                        </div>

                        <div class="fc-aviso-texto">
                            <strong>
                                {{ totalAlertas > 0
                                    ? '¡Atención! El inventario requiere revisión'
                                    : 'Inventario sin alertas registradas' }}
                            </strong>

                            <p>
                                {{ totalAlertas > 0
                                    ? 'Se registran ' + totalAlertas +
                                      ' alertas de stock y vencimiento.'
                                    : 'No se registran alertas de stock ni vencimiento.' }}
                            </p>
                        </div>

                        <Link href="/lotes" class="fc-aviso-boton">
                            Revisar inventario
                            <svg class="icono" viewBox="0 0 24 24">
                                <path :d="iconos.flecha"/>
                            </svg>
                        </Link>


                    </div>

                    <div class="indicadores-grid">

                        <article
                            v-for="indicador in indicadores"
                            :key="indicador.nombre"
                            class="indicador"
                            :class="{
                                'indicador-sin-alertas':
                                    indicador.cantidad === 0
                            }"
                            :style="{
                                '--indicador-color': indicador.color,
                                '--indicador-fondo': indicador.fondo
                            }"
                        >

                            <div class="indicador-superior">

                                <div class="indicador-icono">

                                    <svg class="icono" viewBox="0 0 24 24">
                                        <path :d="iconos[indicador.icono]"/>
                                    </svg>

                                </div>

                                <span class="indicador-estado">
                                    {{ indicador.cantidad > 0
                                        ? 'Revisar'
                                        : 'Sin alertas' }}
                                </span>

                            </div>

                            <p class="indicador-nombre">
                                {{ indicador.nombre }}
                            </p>

                            <strong class="indicador-numero">
                                {{ indicador.cantidad }}
                            </strong>

                            <p class="indicador-descripcion">
                                {{ indicador.descripcion }}
                            </p>

                        </article>

                    </div>

                    <div class="nota-inventario">

                        <div>

                            <svg class="icono" viewBox="0 0 24 24">
                                <path :d="iconos.informacion"/>
                            </svg>

                            <p>
                                Las alertas de vencimiento consideran
                                un plazo de 30 días.
                            </p>

                        </div>

                        <Link
                            href="/lotes"
                            class="enlace-inventario"
                        >
                            Ver inventario y lotes

                            <svg class="icono" viewBox="0 0 24 24">
                                <path :d="iconos.flecha"/>
                            </svg>
                        </Link>

                    </div>

                </section>

<!-- ACCESOS RÁPIDOS -->

                <section
                    class="seccion"
                    aria-labelledby="titulo-modulos"
                >

                    <div class="seccion-encabezado">

                        <div>
                            <h2 id="titulo-modulos">
                                Accesos rápidos
                            </h2>

                            <p>
                                Módulos disponibles según tu entorno y rol.
                            </p>
                        </div>

                        <span class="cantidad-modulos">
                            {{ modulosVisibles.length }} módulos
                        </span>

                    </div>

                    <div class="modulos-grid">

                        <Link
                            v-for="modulo in accesosDashboard(modulos, esAdministrador)"
                            :key="modulo.enlace"
                            :href="modulo.enlace"
                            class="modulo"
                        >

                            <div class="modulo-icono">

                                <svg class="icono" viewBox="0 0 24 24">
                                    <path :d="iconos[modulo.icono]"/>
                                </svg>

                            </div>

                            <div class="modulo-texto">
                                <h3>{{ modulo.nombre }}</h3>
                                <p>{{ modulo.descripcion }}</p>
                            </div>

                            <svg
                                class="icono modulo-flecha"
                                viewBox="0 0 24 24"
                            >
                                <path :d="iconos.derecha"/>
                            </svg>

                        </Link>

                    </div>

                    <div
                        v-if="modulosVisibles.length === 0"
                        class="sin-modulos"
                    >
                        <svg class="icono" viewBox="0 0 24 24">
                            <path :d="iconos.informacion"/>
                        </svg>

                        <p>
                            No hay módulos disponibles para este entorno.
                        </p>

                        <Link href="/">
                            Seleccionar entorno
                        </Link>
                    </div>

                </section>

<!-- PIE DE PÁGINA -->




        </div>
    </FarmaLayout>
</template>

<style scoped>

/* =========================================
   CONFIGURACIÓN GENERAL
   ========================================= */

.dashboard {
    --ancho-sidebar: 252px;
    --alto-header: 72px;

    min-height: 100vh;
    background: var(--fc-background);
    color: #1E293B;
    font-family: var(--fc-font);
}

.dashboard * {
    box-sizing: border-box;
}





.icono {
    width: 21px;
    height: 21px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.dashboard button {
    cursor: pointer;
}

.dashboard button:disabled {
    cursor: wait;
    opacity: .6;
}

/* =========================================
   MENÚ LATERAL
   ========================================= */

.sidebar {
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 60;

    display: flex;
    flex-direction: column;

    width: var(--ancho-sidebar);
    height: 100dvh;
    padding: 24px 14px 15px;

    background: var(--fc-primary);
    color: white;

    overflow: hidden;
    transition: width .25s ease;
}

.marca {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 0 7px 25px;
    text-decoration: none;
    color: white;
    flex-shrink: 0;
}

.marca-icono {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 39px;
    height: 39px;
    flex-shrink: 0;

    border-radius: 11px;
    background: rgba(255, 255, 255, .14);
}

.marca-icono svg {
    width: 23px;
    height: 23px;
}

.texto-marca {
    display: flex;
    flex-direction: column;
    white-space: nowrap;
}

.texto-marca strong {
    font-size: calc(20px * var(--fc-font-scale, 1));
    font-weight: 800;
    letter-spacing: -.6px;
}

.texto-marca small {
    margin-top: 2px;
    color: rgba(255, 255, 255, .60);
    font-size: calc(10px * var(--fc-font-scale, 1));
}

/* ENTORNO EN EL MENÚ */

.entorno-sidebar {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    padding: 12px;

    border: 1px solid rgba(255, 255, 255, .12);
    border-radius: 10px;
    background: rgba(255, 255, 255, .07);
}

.entorno-sidebar > .icono {
    color: rgba(255, 255, 255, .85);
}

.texto-entorno {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}

.texto-entorno small {
    color: rgba(255, 255, 255, .60);
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.texto-entorno strong {
    color: white;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    line-height: 1.5;
}

/* NAVEGACIÓN */

.navegacion {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    scrollbar-width: thin;
    scrollbar-color: #ffffff33 transparent;
}

.grupo-titulo {
    margin: 20px 10px 9px;
    color: rgba(255, 255, 255, .48);
    font-size: calc(9px * var(--fc-font-scale, 1));
    font-weight: 600;
    letter-spacing: 1.2px;
    white-space: nowrap;
}

.grupo-titulo:first-child {
    margin-top: 0;
}

.nav-item {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;

    width: 100%;
    min-height: 43px;
    margin-bottom: 4px;
    padding: 11px 12px;

    border: none;
    border-radius: 8px;

    background: transparent;
    color: rgba(255, 255, 255, .78);

    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 500;
    text-align: left;
    text-decoration: none;
    white-space: nowrap;

    transition: background .2s, color .2s;
}

.nav-item .icono {
    width: 19px;
    height: 19px;
}

.nav-item:hover {
    background: rgba(255, 255, 255, .10);
    color: white;
}

.nav-item.activo {
    background: rgba(255, 255, 255, .16);
    color: white;
    font-weight: 600;
}

.nav-item.activo::before {
    position: absolute;
    left: 0;
    top: 10px;
    bottom: 10px;

    width: 3px;
    border-radius: 5px;
    background: white;

    content: '';
}

/* MENÚ INFERIOR */

.sidebar-inferior {
    flex-shrink: 0;
    padding-top: 12px;
    border-top: 1px solid rgba(255, 255, 255, .12);
}

.boton-salir {
    color: #FECACA;
}

.boton-salir:hover {
    background: rgba(239, 68, 68, .15);
    color: white;
}

.sidebar-academico {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 15px 9px 3px;

    color: rgba(255, 255, 255, .48);
    font-size: calc(9px * var(--fc-font-scale, 1));
    white-space: nowrap;
}

.punto-academico {
    width: 6px;
    height: 6px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #FCA5A5;
}

/* =========================================
   MENÚ CONTRAÍDO
   ========================================= */

.menu-contraido {
    --ancho-sidebar: 76px;
}

.menu-contraido .texto-marca,
.menu-contraido .texto-entorno,
.menu-contraido .grupo-titulo,
.menu-contraido .nav-item span,
.menu-contraido .sidebar-academico {
    display: none;
}

.menu-contraido .marca {
    justify-content: center;
    padding-left: 0;
    padding-right: 0;
}

.menu-contraido .entorno-sidebar {
    justify-content: center;
    padding: 10px;
}

.menu-contraido .nav-item {
    justify-content: center;
    padding: 12px 8px;
}

/* =========================================
   ÁREA PRINCIPAL
   ========================================= */

.area-principal {
    min-height: 100vh;
    margin-left: var(--ancho-sidebar);
    transition: margin-left .25s ease;
}

/* =========================================
   BARRA SUPERIOR
   ========================================= */

.barra-superior {
    position: sticky;
    top: 0;
    z-index: 40;

    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;

    min-height: var(--alto-header);
    padding: 12px 28px;

    border-bottom: 1px solid #E2E8F0;
    background: white;
}

.barra-izquierda,
.barra-derecha {
    display: flex;
    align-items: center;
    gap: 17px;
    min-width: 0;
}

.boton-menu {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 37px;
    height: 37px;

    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: white;
    color: var(--fc-primary);
}

.boton-menu:hover {
    background: var(--fc-light);
}

.separador-vertical {
    width: 1px;
    height: 30px;
    flex-shrink: 0;
    background: #E2E8F0;
}

.ruta-actual {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #94A3B8;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.ruta-actual strong {
    color: #334155;
    font-weight: 600;
}

.ruta-actual .icono {
    width: 13px;
    height: 13px;
}

/* LOGO INSTITUCIONAL */

.logo-inacap img {
    display: block;
    width: 105px;
    max-height: 40px;
    object-fit: contain;
}

.logo-alternativo {
    color: #222222;
    font-size: calc(22px * var(--fc-font-scale, 1));
    font-weight: 800;
    font-style: italic;
    border-bottom: 3px solid #E30613;
}

/* =========================================
   PERFIL DEL USUARIO
   ========================================= */

.perfil-contenedor {
    position: relative;
}

.perfil {
    display: flex;
    align-items: center;
    gap: 10px;

    padding: 5px;
    border-radius: 9px;
    background: transparent;
    text-align: left;
}

.perfil:hover {
    background: var(--fc-light);
}

.avatar {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 38px;
    height: 38px;
    flex-shrink: 0;

    border-radius: 50%;
    background: var(--fc-light);
    color: var(--fc-primary);

    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.perfil-texto {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.perfil-texto strong {
    max-width: 155px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;

    color: #1E293B;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.perfil-texto small {
    color: #64748B;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.perfil-flecha {
    width: 15px;
    height: 15px;
    color: #64748B;
    transition: transform .2s;
}

.perfil-flecha.girado {
    transform: rotate(180deg);
}

.fondo-menu {
    position: fixed;
    inset: 0;
    z-index: 41;
    background: transparent;
    border: none;
}

.menu-perfil {
    position: absolute;
    right: 0;
    top: calc(100% + 12px);
    z-index: 42;

    width: 250px;
    padding: 7px;

    border: 1px solid #E2E8F0;
    border-radius: 12px;
    background: white;
    box-shadow: 0 12px 35px rgba(15, 23, 42, .12);
}

.menu-perfil-datos {
    display: flex;
    flex-direction: column;
    gap: 6px;

    margin-bottom: 5px;
    padding: 13px;
    border-radius: 8px;
    background: var(--fc-light);
}

.menu-perfil-datos strong {
    color: var(--fc-primary);
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.menu-perfil-datos small {
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    overflow-wrap: anywhere;
}

.opcion-perfil {
    display: flex;
    align-items: center;
    gap: 10px;

    width: 100%;
    padding: 12px;

    border-radius: 7px;
    background: transparent;
    color: #475569;

    font-size: calc(12px * var(--fc-font-scale, 1));
    text-decoration: none;
    text-align: left;
}

.opcion-perfil .icono {
    width: 18px;
    height: 18px;
}

.opcion-perfil:hover {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.opcion-salir {
    color: #B91C1C;
}

.opcion-salir:hover {
    background: #FEF2F2;
    color: #B91C1C;
}

/* =========================================
   CONTENIDO PRINCIPAL
   ========================================= */

.contenido {
    width: 100%;
    max-width: 1600px;
    margin: 0 auto;
    padding: 30px 28px 95px;
}

.encabezado-pagina {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 24px;
}

.etiqueta-pagina {
    margin-bottom: 8px;
    color: var(--fc-accent);
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: 1.5px;
}

.encabezado-pagina h1 {
    color: #172033;
    font-size: calc(29px * var(--fc-font-scale, 1));
    font-weight: 750;
    line-height: 1.2;
    letter-spacing: -.8px;
}

.subtitulo {
    margin-top: 8px;
    color: #64748B;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.fecha {
    display: flex;
    align-items: center;
    gap: 8px;

    padding: 10px 13px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: white;

    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    text-transform: capitalize;
}

.fecha .icono {
    width: 16px;
    height: 16px;
    color: var(--fc-accent);
}

/* =========================================
   BIENVENIDA
   ========================================= */

.bienvenida {
    position: relative;
    isolation: isolate;
    overflow: hidden;

    padding: 28px 30px;
    border-radius: 15px;

    background: linear-gradient(
        115deg,
        var(--fc-primary),
        var(--fc-accent)
    );

    color: white;
}

.bienvenida-contenido {
    position: relative;
    z-index: 1;
    max-width: 75%;
}

.bienvenida-decoracion {
    position: absolute;
    right: 0;
    top: 50%;
    width: 280px;
    transform: translateY(-50%);
    pointer-events: none;
}

.bienvenida-decoracion svg {
    width: 100%;
}

.entorno-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;

    padding: 6px 10px;
    border: 1px solid rgba(255, 255, 255, .20);
    border-radius: 6px;
    background: rgba(255, 255, 255, .10);

    color: white;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.entorno-badge span {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #FFFFFF;
}

.bienvenida h2 {
    margin-top: 17px;
    color: white;
    font-size: clamp(23px, 2.5vw, 34px);
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -.7px;
    overflow-wrap: anywhere;
}

.bienvenida-contenido > p {
    margin-top: 10px;
    color: rgba(255, 255, 255, .85);
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.8;
}

.bienvenida-inferior {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 22px;
}

.bienvenida-inferior span {
    display: flex;
    align-items: center;
    gap: 7px;
    color: rgba(255, 255, 255, .85);
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.bienvenida-inferior .icono {
    width: 16px;
    height: 16px;
}

/* =========================================
   SECCIONES
   ========================================= */

.seccion {
    margin-top: 30px;
}

.seccion-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 17px;
}

.seccion-encabezado h2 {
    color: #1E293B;
    font-size: calc(18px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: -.3px;
}

.seccion-encabezado p {
    margin-top: 6px;
    color: #64748B;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* ESTADO DE ALERTAS */

.estado-alertas {
    display: flex;
    align-items: center;
    gap: 7px;

    padding: 7px 11px;
    border-radius: 20px;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.estado-pendiente {
    background: #FFFBEB;
    color: #92400E;
    border: 1px solid #FDE68A;
}

.estado-correcto {
    background: #F0FDF4;
    color: #166534;
    border: 1px solid #BBF7D0;
}

.estado-punto {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

/* =========================================
   TARJETAS DE INDICADORES
   ========================================= */

.indicadores-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
}

.indicador {
    min-width: 0;
    padding: 18px;

    border: 1px solid #E2E8F0;
    border-radius: 12px;
    background: white;

    box-shadow: 0 3px 8px rgba(15, 23, 42, .025);
    transition: box-shadow .2s, transform .2s;
}

.indicador:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, .06);
}

.indicador-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 7px;
    margin-bottom: 16px;
}

.indicador-icono {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 39px;
    height: 39px;

    border-radius: 10px;
    background: var(--indicador-fondo);
    color: var(--indicador-color);
}

.indicador-estado {
    padding: 4px 7px;
    border-radius: 5px;

    background: #F8FAFC;
    color: #64748B;

    font-size: calc(9px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.indicador-nombre {
    color: #475569;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
}

.indicador-numero {
    display: block;
    margin-top: 7px;

    color: var(--indicador-color);
    font-size: calc(34px * var(--fc-font-scale, 1));
    font-weight: 750;
    font-variant-numeric: tabular-nums;
    line-height: 1.2;
}

.indicador-descripcion {
    margin-top: 9px;
    color: #64748B;
    font-size: calc(10px * var(--fc-font-scale, 1));
    line-height: 1.7;
}

/* NOTA DE INVENTARIO */

.nota-inventario {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;

    margin-top: 13px;
    padding: 12px 15px;

    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: var(--fc-light);
}

.nota-inventario > div {
    display: flex;
    align-items: center;
    gap: 9px;
}

.nota-inventario p {
    color: #475569;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.nota-inventario .icono {
    width: 16px;
    height: 16px;
    color: var(--fc-accent);
}

.enlace-inventario {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--fc-primary);
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    text-decoration: none;
}

.enlace-inventario:hover {
    text-decoration: underline;
}

/* =========================================
   ACCESOS RÁPIDOS
   ========================================= */

.cantidad-modulos {
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.modulos-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

.modulo {
    display: flex;
    align-items: center;
    gap: 14px;

    min-width: 0;
    min-height: 92px;
    padding: 17px;

    border: 1px solid #E2E8F0;
    border-radius: 11px;
    background: white;

    text-decoration: none;
    transition: border-color .2s, box-shadow .2s, transform .2s;
}

.modulo:hover {
    transform: translateY(-2px);
    border-color: var(--fc-accent);
    box-shadow: 0 6px 20px rgba(15, 23, 42, .05);
}

.modulo-icono {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 46px;
    height: 46px;
    flex-shrink: 0;

    border-radius: 11px;
    background: var(--fc-light);
    color: var(--fc-accent);

    transition: background .2s, color .2s;
}

.modulo:hover .modulo-icono {
    background: var(--fc-primary);
    color: white;
}

.modulo-icono .icono {
    width: 23px;
    height: 23px;
}

.modulo-texto {
    flex: 1;
    min-width: 0;
}

.modulo-texto h3 {
    color: #1E293B;
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 650;
}

.modulo-texto p {
    margin-top: 5px;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.modulo-flecha {
    width: 16px;
    height: 16px;
    color: #94A3B8;
    transition: transform .2s;
}

.modulo:hover .modulo-flecha {
    transform: translateX(3px);
    color: var(--fc-accent);
}

.sin-modulos {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 13px;

    padding: 30px;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    background: white;

    color: #64748B;
    font-size: calc(13px * var(--fc-font-scale, 1));
    text-align: center;
}

.sin-modulos a {
    color: var(--fc-accent);
    font-weight: 600;
}

/* =========================================
   ENTORNO DE TRABAJO
   ========================================= */

.tarjeta-entorno {
    display: flex;
    align-items: center;
    gap: 15px;

    margin-top: 30px;
    padding: 20px;

    border: 1px solid #E2E8F0;
    border-radius: 12px;
    background: white;
}

.tarjeta-entorno-icono {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 49px;
    height: 49px;
    flex-shrink: 0;

    border-radius: 12px;
    background: var(--fc-light);
    color: var(--fc-accent);
}

.tarjeta-entorno-texto {
    flex: 1;
}

.tarjeta-entorno-texto h3 {
    margin-bottom: 5px;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 500;
}

.tarjeta-entorno-texto strong {
    color: var(--fc-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.tarjeta-entorno-texto p {
    margin-top: 6px;
    color: #64748B;
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.boton-cambiar {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;

    padding: 10px 14px;
    border: 1px solid var(--fc-border);
    border-radius: 8px;

    background: var(--fc-light);
    color: var(--fc-primary);

    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;

    transition: background .2s, color .2s;
}

.boton-cambiar .icono {
    width: 16px;
    height: 16px;
}

.boton-cambiar:hover {
    background: var(--fc-primary);
    color: white;
}

/* =========================================
   PIE DE PÁGINA Y MARCA DE AGUA
   ========================================= */

.pie-pagina {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;

    margin-top: 35px;
    padding-top: 18px;

    border-top: 1px solid #E2E8F0;
    color: #64748B;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.marca-agua {
    position: fixed;
    right: 14px;
    bottom: 12px;
    z-index: 45;

    display: flex;
    flex-direction: column;
    gap: 3px;

    padding: 8px 12px;

    border: 1px solid #E2E8F0;
    border-left: 3px solid #E30613;
    border-radius: 7px;

    background: rgba(255, 255, 255, .96);
    box-shadow: 0 3px 12px rgba(15, 23, 42, .05);

    color: #64748B;
    font-size: calc(9px * var(--fc-font-scale, 1));
    text-align: right;

    pointer-events: none;
}

.marca-agua strong {
    color: var(--fc-primary);
    font-weight: 650;
}

/* =========================================
   ANIMACIONES
   ========================================= */

.desplegar-enter-active,
.desplegar-leave-active {
    transition: opacity .18s, transform .18s;
}

.desplegar-enter-from,
.desplegar-leave-to {
    opacity: 0;
    transform: translateY(-7px);
}

.fondo-movil {
    display: none;
}

/* =========================================
   PANTALLAS MEDIANAS
   ========================================= */

@media (max-width: 1200px) {

    .dashboard:not(.menu-contraido) {
        --ancho-sidebar: 230px;
    }

    .indicadores-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .contenido {
        padding-left: 22px;
        padding-right: 22px;
    }

    .barra-superior {
        padding-left: 22px;
        padding-right: 22px;
    }

    .ruta-actual > span,
    .ruta-actual > .icono {
        display: none;
    }

}

@media (max-width: 950px) {

    .perfil-texto {
        display: none;
    }

    .modulos-grid {
        grid-template-columns: 1fr;
    }

    .tarjeta-entorno {
        flex-wrap: wrap;
    }

    .bienvenida-contenido {
        max-width: 100%;
    }

    .bienvenida-decoracion {
        opacity: .55;
    }

}

/* =========================================
   TABLETS Y CELULARES
   ========================================= */

@media (max-width: 768px) {

    .dashboard,
    .dashboard:not(.menu-contraido),
    .dashboard.menu-contraido {
        --ancho-sidebar: 252px;
    }

    .sidebar {
        transform: translateX(-100%);
        transition: transform .25s ease;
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
        z-index: 55;
        border: none;
        background: rgba(15, 23, 42, .45);
    }

    .menu-contraido .texto-marca,
    .menu-contraido .texto-entorno {
        display: flex;
    }

    .menu-contraido .grupo-titulo,
    .menu-contraido .nav-item span {
        display: block;
    }

    .menu-contraido .sidebar-academico {
        display: flex;
    }

    .menu-contraido .nav-item,
    .menu-contraido .marca,
    .menu-contraido .entorno-sidebar {
        justify-content: flex-start;
    }

    .barra-superior {
        min-height: 64px;
        padding: 10px 15px;
    }

    .barra-izquierda,
    .barra-derecha {
        gap: 10px;
    }

    .barra-izquierda .separador-vertical {
        display: none;
    }

    .ruta-actual {
        font-size: calc(11px * var(--fc-font-scale, 1));
    }

    .logo-inacap img {
        width: 80px;
    }

    .contenido {
        padding: 22px 16px 90px;
    }

    .encabezado-pagina h1 {
        font-size: calc(25px * var(--fc-font-scale, 1));
    }

    .bienvenida {
        padding: 23px;
    }

    .bienvenida h2 {
        font-size: calc(24px * var(--fc-font-scale, 1));
    }

    .indicadores-grid {
        gap: 10px;
    }

    .indicador {
        padding: 14px;
    }

    .indicador-numero {
        font-size: calc(29px * var(--fc-font-scale, 1));
    }

    .modulo {
        min-height: 85px;
    }

}

@media (max-width: 400px) {

    .ruta-actual {
        display: none;
    }

    .indicadores-grid {
        grid-template-columns: 1fr;
    }

    .tarjeta-entorno-texto {
        flex-basis: 65%;
    }

    .boton-cambiar {
        width: 100%;
    }

    .marca-agua {
        font-size: 8px;
    }

}

/* =========================================
   ACCESIBILIDAD
   ========================================= */

.dashboard a:focus-visible,
.dashboard button:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

.sidebar a:focus-visible,
.sidebar button:focus-visible {
    outline-color: white;
}

@media (prefers-reduced-motion: reduce) {

    .dashboard *,
    .dashboard *::before,
    .dashboard *::after {
        transition: none !important;
        animation: none !important;
    }

    .indicador:hover,
    .modulo:hover {
        transform: none;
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

[data-entorno="cesfam"] .fc-grupo-titulo {
    color: var(--fc-sidebar-texto);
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



/* =========================================
   DASHBOARD - DISTRIBUCIÓN DEFINITIVA
   ========================================= */

.dashboard,
.area-principal,
.contenido {
    background: #FFFFFF;
}

.contenido {
    max-width: 1600px;
    padding: 26px 28px 95px;
}

/* IDENTIDAD Y MENÚ LATERAL */

.sidebar {
    background: var(--fc-primary);
    padding-top: 22px;
}

.marca {
    padding-bottom: 22px;
}

.marca-icono {
    width: 44px;
    height: 44px;
    background: transparent;
}

.marca-icono img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.texto-marca strong {
    color: #FFFFFF;
}

.texto-marca small,
.texto-entorno small,
.grupo-titulo,
[data-entorno="cesfam"] .fc-grupo-titulo {
    color: var(--fc-sidebar-texto);
}

.grupo-titulo {
    font-size: calc(10px * var(--fc-font-scale, 1));
    letter-spacing: .7px;
    margin-top: 18px;
    margin-bottom: 8px;
}

.nav-item {
    min-height: 40px;
    padding: 10px 12px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    color: var(--fc-sidebar-texto);
}

.nav-item.activo {
    background: var(--fc-accent);
    color: #FFFFFF;
}

.nav-item:hover {
    background: rgba(255,255,255,.12);
    color: #FFFFFF;
}

.boton-salir {
    color: #FECACA;
}

.entorno-sidebar {
    margin-bottom: 18px;
}

/* ENCABEZADO Y RELOJ */

.barra-superior {
    background: #FFFFFF;
    gap: 14px;
}

.barra-derecha {
    gap: 16px;
}

.fc-reloj {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 3px;
    white-space: nowrap;
}

.fc-reloj strong {
    color: var(--fc-primary);
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 650;
}

.fc-reloj small {
    color: #64748B;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

/* BIENVENIDA COMPACTA */

.bienvenida {
    display: flex;
    align-items: center;
    min-height: 145px;
    padding: 24px 28px;
    background: var(--fc-light);
    border: 1px solid var(--fc-border);
    border-radius: 14px;
    color: var(--fc-primary);
}

.bienvenida-contenido {
    max-width: 85%;
}

.bienvenida h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: clamp(24px, 2.2vw, 32px);
    font-weight: 750;
}

.bienvenida-contenido > p {
    margin-top: 8px;
    color: #475569;
    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.bienvenida-inferior {
    margin-top: 12px;
    gap: 18px;
}

.bienvenida-inferior span {
    color: var(--fc-primary);
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.bienvenida-decoracion {
    width: 235px;
    right: 10px;
    opacity: .8;
}

.bienvenida-decoracion svg [stroke="white"] {
    stroke: var(--fc-decoracion);
}

.bienvenida-decoracion svg [fill="white"] {
    fill: var(--fc-decoracion);
}

/* SECCIONES PRINCIPALES */

.seccion {
    margin-top: 26px;
}

.seccion-encabezado {
    margin-bottom: 16px;
}

.seccion-encabezado h2 {
    font-size: calc(22px * var(--fc-font-scale, 1));
    color: var(--fc-primary);
    font-weight: 750;
}

.seccion-encabezado p {
    font-size: calc(13px * var(--fc-font-scale, 1));
    margin-top: 4px;
}

/* MENSAJE DE ALERTA */

.fc-aviso-inventario {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    margin-bottom: 18px;
    border: 1px solid;
    border-left: 5px solid;
    border-radius: 10px;
}

.fc-aviso-pendiente {
    background: #FEF2F2;
    border-color: #FECACA;
    border-left-color: #DC2626;
    color: #991B1B;
}

.fc-aviso-correcto {
    background: #F0FDF4;
    border-color: #BBF7D0;
    border-left-color: #15803D;
    color: #166534;
}

.fc-aviso-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    background: rgba(255,255,255,.7);
    border-radius: 12px;
}

.fc-aviso-icono .icono {
    width: 29px;
    height: 29px;
}

.fc-aviso-texto {
    flex: 1;
    min-width: 0;
}

.fc-aviso-texto strong {
    display: block;
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 750;
    line-height: 1.4;
}

.fc-aviso-texto p {
    margin-top: 5px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.fc-aviso-boton {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 12px 16px;
    background: #B91C1C;
    color: #FFFFFF;
    border-radius: 8px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 650;
    text-decoration: none;
    white-space: nowrap;
}

.fc-aviso-correcto .fc-aviso-boton {
    background: #166534;
}

.fc-aviso-boton:hover {
    filter: brightness(.9);
}

.fc-aviso-boton .icono {
    width: 17px;
    height: 17px;
}

/* INDICADORES GRANDES */

.indicadores-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.indicador {
    display: flex;
    flex-direction: column;
    min-height: 190px;
    padding: 18px;
    background: var(--indicador-fondo);
    border: 1px solid var(--indicador-color);
    border-top: 4px solid var(--indicador-color);
    border-radius: 12px;
    box-shadow: none;
}

.indicador:hover {
    transform: none;
    box-shadow: none;
}

.indicador-superior {
    margin-bottom: 12px;
}

.indicador-icono {
    width: 40px;
    height: 40px;
    background: rgba(255,255,255,.8);
}

.indicador-estado {
    background: transparent;
    color: var(--indicador-color);
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 750;
    text-transform: uppercase;
}

.indicador-nombre {
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: #334155;
}

.indicador-numero {
    font-size: calc(46px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.1;
    margin-top: 10px;
}

.indicador-descripcion {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
    margin-top: 9px;
}

.indicador-sin-alertas {
    --indicador-color: #15803D !important;
    --indicador-fondo: #F0FDF4 !important;
}

.nota-inventario {
    padding: 12px 0;
    margin-top: 8px;
    background: transparent;
    border: 0;
}

.nota-inventario p,
.enlace-inventario {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* ACCESOS RÁPIDOS ORDENADOS */

.modulos-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    grid-auto-rows: 1fr;
}

.modulo {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 13px;
    min-height: 96px;
    padding: 15px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 11px;
    box-shadow: 0 2px 8px rgba(15,23,42,.025);
}

.modulo-icono {
    width: 45px;
    height: 45px;
    background: var(--fc-light);
    color: var(--fc-accent);
}

.modulo-texto h3 {
    color: var(--fc-primary);
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.modulo-texto p {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.5;
}

.modulo-flecha {
    position: static;
    color: var(--fc-accent);
}

.pie-pagina {
    margin-top: 26px;
}

/* ADAPTACIÓN A DISTINTAS PANTALLAS */

@media (max-width: 1450px) {
    .fc-reloj strong {
        font-size: calc(14px * var(--fc-font-scale, 1));
    }

    .barra-derecha {
        gap: 12px;
    }
}

@media (max-width: 1200px) {
    .indicadores-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .modulos-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .indicador {
        min-height: 175px;
    }
}

@media (max-width: 950px) {
    .ruta-actual {
        display: none;
    }

    .bienvenida-contenido {
        max-width: 100%;
    }

    .bienvenida-decoracion {
        opacity: .3;
    }
}

@media (max-width: 768px) {
    .contenido {
        padding: 20px 16px 90px;
    }

    .bienvenida {
        padding: 20px;
    }

    .bienvenida h2 {
        font-size: calc(24px * var(--fc-font-scale, 1));
    }

    .fc-reloj {
        white-space: normal;
        text-align: right;
    }

    .fc-reloj strong {
        font-size: calc(11px * var(--fc-font-scale, 1));
    }

    .fc-reloj small {
        font-size: calc(10px * var(--fc-font-scale, 1));
    }

    .barra-derecha {
        gap: 8px;
    }

    .barra-derecha .separador-vertical {
        display: none;
    }

    .fc-aviso-inventario {
        flex-wrap: wrap;
        padding: 16px;
        gap: 12px;
    }

    .fc-aviso-boton {
        width: 100%;
    }

    .fc-aviso-texto strong {
        font-size: calc(15px * var(--fc-font-scale, 1));
    }

    .indicadores-grid {
        gap: 12px;
    }

    .indicador {
        padding: 14px;
    }

    .indicador-numero {
        font-size: calc(38px * var(--fc-font-scale, 1));
    }

    .modulos-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 400px) {
    .indicadores-grid {
        grid-template-columns: 1fr;
    }

    .bienvenida-decoracion {
        display: none;
    }

    .logo-inacap img {
        width: 65px;
    }

    .barra-superior {
        padding: 10px;
    }

    .perfil-flecha {
        display: none;
    }
}


/* FC-ORDEN-ENCABEZADO-FINAL */

.barra-derecha {
    display: flex;
    align-items: center;
    gap: 20px;
}

.barra-derecha > .fc-reloj {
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

    .barra-derecha > .fc-reloj,
    .barra-derecha > .logo-institucional,
    .barra-derecha > .logo-inacap {
        padding-right: 10px;
    }
}


/* ==========================================
   FC-DASHBOARD-PASTEL
   Nueva identidad visual FarmaControl
   ========================================== */

.dashboard,
.area-principal,
.contenido {
    background: var(--fc-background);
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

.texto-marca small {
    color: var(--fc-sidebar-detalle);
}

/* ENTORNO ACTIVO */

.entorno-sidebar {
    background: rgba(255, 255, 255, .48);
    border: 1px solid var(--fc-border);
}

.entorno-sidebar > .icono {
    color: var(--fc-accent);
}

.texto-entorno small {
    color: var(--fc-sidebar-detalle);
}

.texto-entorno strong {
    color: var(--fc-sidebar-texto);
}

/* NAVEGACION */

.navegacion {
    scrollbar-width: thin;
    scrollbar-color: var(--fc-decoracion) transparent;
}

.grupo-titulo,
.fc-grupo-titulo,
[data-entorno="cesfam"] .fc-grupo-titulo {
    color: var(--fc-sidebar-texto);
    font-weight: 600;
}

.fc-grupo-titulo:hover {
    color: var(--fc-primary);
    filter: none;
}

.fc-grupo-flecha {
    color: var(--fc-sidebar-detalle);
}

.nav-item {
    color: var(--fc-sidebar-texto);
    background: transparent;
}

.nav-item .icono {
    color: var(--fc-sidebar-detalle);
}

.nav-item:hover {
    background: var(--fc-sidebar-hover);
    color: var(--fc-primary);
}

.nav-item.activo {
    background: var(--fc-sidebar-activo);
    color: var(--fc-sidebar-texto);
    font-weight: 650;
}

.nav-item.activo::before {
    background: var(--fc-accent);
}

.nav-item.activo .icono,
.nav-item:hover .icono {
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
.boton-salir .icono {
    color: #B91C1C;
}

.boton-salir:hover {
    background: #FEE2E2;
    color: #991B1B;
}

.boton-salir:hover .icono {
    color: #991B1B;
}

.sidebar-academico {
    color: var(--fc-sidebar-detalle);
}

.punto-academico {
    background: #E30613;
}

/* ENCABEZADO */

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
}

.ruta-actual strong {
    color: var(--fc-primary);
}

.separador-vertical {
    background: var(--fc-border);
}

.barra-derecha > .fc-reloj,
.barra-derecha > .logo-institucional,
.barra-derecha > .logo-inacap {
    border-right-color: var(--fc-border);
}

.fc-reloj strong {
    color: var(--fc-primary);
}

.avatar {
    background: var(--fc-light);
    color: var(--fc-primary);
}

.menu-perfil {
    border-color: var(--fc-border);
}

/* TARJETA DE BIENVENIDA */

.bienvenida {
    background: linear-gradient(
        115deg,
        var(--fc-light) 0%,
        var(--fc-sidebar) 55%,
        var(--fc-sidebar-activo) 100%
    );
    border: 1px solid var(--fc-border);
    color: var(--fc-primary);
}

.bienvenida h2 {
    color: var(--fc-primary);
}

.bienvenida-contenido > p {
    color: var(--fc-sidebar-texto);
}

.bienvenida-inferior span {
    color: var(--fc-primary);
}

.bienvenida-decoracion svg [stroke="white"] {
    stroke: var(--fc-decoracion);
}

.bienvenida-decoracion svg [fill="white"] {
    fill: var(--fc-decoracion);
}

/* SECCIONES Y ACCESOS RAPIDOS */

.seccion-encabezado h2 {
    color: var(--fc-primary);
}

.modulo {
    background: #FFFFFF;
    border-color: var(--fc-border);
}

.modulo:hover {
    border-color: var(--fc-accent);
    background: var(--fc-light);
}

.modulo-icono {
    background: var(--fc-light);
    color: var(--fc-accent);
}

.modulo:hover .modulo-icono {
    background: var(--fc-sidebar-activo);
    color: var(--fc-primary);
}

.modulo-texto h3 {
    color: var(--fc-primary);
}

.modulo-flecha {
    color: var(--fc-accent);
}

.enlace-inventario {
    color: var(--fc-primary);
}

.pie-pagina {
    border-top-color: var(--fc-border);
}

@media (min-width: 769px) {
    .menu-contraido .fc-grupo-enlaces {
        border-top-color: var(--fc-decoracion);
    }
}


/* FC-DASHBOARD-COMPACTO */

.contenido {
    padding: 22px;
}

.bienvenida {
    min-height: 120px;
    padding: 22px 26px;
    margin-bottom: 24px;
    border-radius: 12px;
}

.bienvenida h2 {
    font-size: calc(25px * var(--fc-font-scale, 1));
    line-height: 1.3;
}

.bienvenida-contenido > p {
    font-size: calc(13px * var(--fc-font-scale, 1));
    margin-top: 6px;
}

.bienvenida-inferior {
    margin-top: 12px;
}

.seccion {
    margin-bottom: 24px;
}

.seccion-encabezado {
    margin-bottom: 14px;
}

.seccion-encabezado h2 {
    font-size: calc(22px * var(--fc-font-scale, 1));
    font-weight: 750;
    letter-spacing: -.4px;
}

.seccion-encabezado p {
    font-size: calc(13px * var(--fc-font-scale, 1));
}

/* AVISO DE INVENTARIO */

.fc-aviso-inventario {
    display: flex;
    flex-direction: row;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 13px 16px;
    margin-bottom: 16px;
    border-width: 1px;
    border-left-width: 3px;
    border-radius: 9px;
}

.fc-aviso-pendiente {
    background: #FFF7F7;
    border-color: #F1D4D4;
    border-left-color: #B91C1C;
}

.fc-aviso-correcto {
    background: #F5FBF6;
    border-color: #DCEBDD;
    border-left-color: #15803D;
}

.fc-aviso-icono {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: transparent;
}

.fc-aviso-icono .icono {
    width: 23px;
    height: 23px;
}

.fc-aviso-texto {
    flex: 1;
    min-width: 180px;
}

.fc-aviso-texto strong {
    font-size: calc(14px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.fc-aviso-texto p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    margin-top: 3px;
}

.fc-aviso-boton,
.fc-aviso-correcto .fc-aviso-boton {
    width: auto;
    padding: 8px 10px;
    background: transparent;
    color: inherit;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.fc-aviso-boton:hover {
    background: rgba(0,0,0,.035);
}

/* INDICADORES */

.indicadores-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 175px), 1fr));
    gap: 12px;
}

.indicador {
    position: relative;
    display: flex;
    flex-direction: column;
    min-height: 138px;
    padding: 15px;
    background: #FFFFFF;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    box-shadow: 0 2px 5px rgba(15,23,42,.025);
    transition: border-color .2s, box-shadow .2s;
}

.indicador:hover {
    border-color: var(--indicador-color);
    box-shadow: 0 4px 12px rgba(15,23,42,.05);
    transform: none;
}

.indicador-superior {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.indicador-icono {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: var(--indicador-fondo);
    color: var(--indicador-color);
}

.indicador-icono .icono {
    width: 19px;
    height: 19px;
}

.indicador-estado {
    padding: 4px 7px;
    border-radius: 5px;
    background: var(--indicador-fondo);
    color: var(--indicador-color);
    font-size: calc(9px * var(--fc-font-scale, 1));
    font-weight: 700;
}

.indicador-nombre {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    color: #334155;
}

.indicador-numero {
    margin-top: 6px;
    font-size: calc(32px * var(--fc-font-scale, 1));
    font-weight: 800;
    line-height: 1.15;
    color: var(--indicador-color);
}

.indicador-descripcion {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.4;
    margin-top: 5px;
    color: #64748B;
}

/* NOTA DE INVENTARIO */

.nota-inventario {
    margin-top: 10px;
    padding: 8px 0;
    gap: 8px;
}

.nota-inventario p,
.enlace-inventario {
    font-size: calc(12px * var(--fc-font-scale, 1));
}

/* ACCESOS RAPIDOS */

.modulos-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 235px), 1fr));
    gap: 12px;
    grid-auto-rows: 1fr;
}

.modulo {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 12px;
    min-height: 78px;
    padding: 13px;
    border: 1px solid var(--fc-border);
    border-radius: 10px;
    background: #FFFFFF;
    box-shadow: none;
}

.modulo:hover {
    transform: none;
    border-color: var(--fc-accent);
    background: var(--fc-light);
    box-shadow: none;
}

.modulo-icono {
    width: 38px;
    height: 38px;
    min-width: 38px;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-accent);
}

.modulo-icono .icono {
    width: 20px;
    height: 20px;
}

.modulo-texto {
    flex: 1;
    min-width: 0;
}

.modulo-texto h3 {
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin-bottom: 4px;
}

.modulo-texto p {
    font-size: calc(11px * var(--fc-font-scale, 1));
    line-height: 1.4;
}

.modulo-flecha {
    position: static;
    flex-shrink: 0;
    color: var(--fc-accent);
}

.pie-pagina {
    margin-top: 20px;
}

/* RESPONSIVE */

@media (max-width: 768px) {
    .contenido {
        padding: 16px;
    }

    .bienvenida {
        padding: 18px;
    }

    .bienvenida h2 {
        font-size: calc(22px * var(--fc-font-scale, 1));
    }

    .seccion-encabezado h2 {
        font-size: calc(20px * var(--fc-font-scale, 1));
    }

    .indicador {
        padding: 12px;
    }

    .indicador-numero {
        font-size: calc(29px * var(--fc-font-scale, 1));
    }
}

@media (max-width: 480px) {
    .indicadores-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .modulos-grid {
        grid-template-columns: 1fr;
    }

    .fc-aviso-boton {
        width: 100%;
        justify-content: flex-end;
    }

    .indicador-estado {
        font-size: 8px;
        padding: 3px 4px;
    }
}


/* FC-DASHBOARD-UNIFICADO */

.fc-dashboard-unificado {
    width: 100%;
    min-width: 0;
    font-family: var(--fc-font);
    color: var(--fc-text);
    background: transparent;
}

.fc-dashboard-unificado .bienvenida {
    margin-top: 0;
}

.fc-dashboard-unificado .bienvenida-decoracion {
    display: none;
}

.fc-dashboard-unificado .bienvenida-contenido {
    max-width: 100%;
}

.fc-dashboard-unificado .contenido {
    padding: 0;
    margin: 0;
    max-width: none;
}

</style>
