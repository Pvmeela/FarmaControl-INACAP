<script setup>
import { computed, ref } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'

import FarmaLayout from '@/Layouts/FarmaLayout.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import AlertaModulo from '@/Components/AlertaModulo.vue'
import FigurasFarmaceuticas from '@/Components/FigurasFarmaceuticas.vue'

const page = usePage()

const props = defineProps({
    alertas: {
        type: Object,
        default: () => ({}),
    },
})

const usuario = computed(() => page.props.auth?.user ?? null)

const nombreUsuario = computed(
    () => usuario.value?.name ?? 'Usuario'
)

const rolUsuario = computed(
    () => usuario.value?.rol ?? 'Sin rol asignado'
)

const entornoActual = computed(() =>
    ['privada', 'cesfam'].includes(page.props.entorno)
        ? page.props.entorno
        : null
)

const descripcionEntorno = computed(() => {
    if (entornoActual.value === 'privada') {
        return 'Gestiona medicamentos, inventario y ventas simuladas desde un solo lugar.'
    }

    if (entornoActual.value === 'cesfam') {
        return 'Gestiona medicamentos, pacientes, recetas y dispensaciones asistenciales.'
    }

    return 'Selecciona un entorno de trabajo para comenzar.'
})

const iconos = {

    convenios: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M8 12l3 3 5-6',

    medicamentos: 'M8 4a5 5 0 0 1 7 0l5 5a5 5 0 0 1-7 7l-5-5a5 5 0 0 1 0-7z M10 13l7-7',

    inventario: 'M3 7l9-4 9 4-9 4-9-4z M3 7v10l9 4 9-4V7 M12 11v10 M7.5 5l9 4',

    movimientos: 'M3 7h17 M16 3l4 4-4 4 M21 17H4 M8 13l-4 4 4 4',

    transferencias: 'M3 7h18 M17 3l4 4-4 4 M21 17H3 M7 13l-4 4 4 4',

    ventas: 'M2 3h3l3 13h11l3-9H6 M9 21h.01 M18 21h.01',

    pacientes: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75',

    recetas: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h6',

    dispensaciones: 'M8 4h8v4h4v13H4V8h4z M8 4V2h8v2 M12 11v7 M8.5 14.5h7',

    usuarios: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M9 12l2 2 4-4',

    flecha: 'M5 12h14 M13 6l6 6-6 6',

    derecha: 'M9 6l6 6-6 6',

    alerta: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20 M12 7v6 M12 17h.01',

    stock: 'M3 4v16h18 M6 8l5 5 4-4 6 6 M16 15h5v-5',

    reloj: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20 M12 6v6l4 2',

    vencido: 'M3 5h18v16H3z M7 2v6 M17 2v6 M3 10h18 M9 13l6 5 M15 13l-6 5',

    informacion: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20 M12 11v6 M12 7h.01',

    check: 'M5 12l4 4L19 6',
}

// INDICADORES REALES DEL INVENTARIO

const indicadores = computed(() => [
    {
        nombre: 'Quiebres de stock',
        cantidad: Number(props.alertas?.quiebres_stock ?? 0),
        descripcion: 'Medicamentos sin stock utilizable',
        icono: 'alerta',
    },
    {
        nombre: 'Stock bajo',
        cantidad: Number(props.alertas?.stock_bajo ?? 0),
        descripcion: 'Medicamentos bajo el mínimo configurado',
        icono: 'stock',
    },
    {
        nombre: 'Próximos a vencer',
        cantidad: Number(props.alertas?.proximos_vencer ?? 0),
        descripcion: 'Lotes con vencimiento cercano',
        icono: 'reloj',
    },
    {
        nombre: 'Lotes vencidos',
        cantidad: Number(props.alertas?.lotes_vencidos ?? 0),
        descripcion: 'Lotes vencidos con existencias',
        icono: 'vencido',
    },
])

const totalAlertas = computed(() =>
    indicadores.value.reduce(
        (suma, item) => suma + item.cantidad,
        0
    )
)

// MÓDULOS EXISTENTES

const descripcionesAccesos = {
    '/caja': 'Apertura, cierre y cuadratura de caja diaria.',
    '/convenios': 'Convenios, seguros y beneficios.',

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
    caja: 'M3 5h18v14H3z M3 10h18 M7 15h4 M16 15h2',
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

    if (administrador && !disponibles.some(m => m.enlace === '/usuarios')) {
        disponibles.push({
            nombre: 'Usuarios',
            enlace: '/usuarios',
            icono: 'usuarios',
            descripcion: descripcionesAccesos['/usuarios'],
        })
    }

    return disponibles
}


const tipoIndicador = item => item.cantidad === 0 ? 'success' : ['alerta', 'vencido'].includes(item.icono) ? 'danger' : 'warning'

// FC-DASHBOARD-PRINCIPAL

const animacionesActivas = ref(true)

const nombreBienvenida = computed(() =>
    nombreUsuario.value.trim().split(/\s+/)[0]
)

const nombreRolDashboard = computed(() => {
    const rol = rolUsuario.value

    return typeof rol === 'string'
        ? rol
        : rol?.nombre ?? 'Sin rol asignado'
})

const areasGestion = [
    {
        nombre: 'Gestión farmacéutica',
        descripcion: 'Catálogo y documentación farmacéutica.',
        icono: 'medicamentos',
        rutas: [
            '/medicamentos',
            '/recetas',
        ],
    },
    {
        nombre: 'Logística e inventario',
        descripcion: 'Control de existencias y abastecimiento.',
        icono: 'inventario',
        rutas: [
            '/lotes',
            '/movimientos',
            '/transferencias',
            '/reposicion-stock',
            '/proveedores',
            '/ordenes-compra',
        ],
    },
    {
        nombre: 'Gestión comercial',
        descripcion: 'Operaciones de farmacia privada.',
        icono: 'ventas',
        rutas: [
            '/caja',
            '/ventas',
            '/convenios',
        ],
    },
    {
        nombre: 'Gestión asistencial',
        descripcion: 'Atención farmacéutica y seguimiento.',
        icono: 'dispensaciones',
        rutas: [
            '/pacientes',
            '/programas-salud',
            '/dispensaciones',
            '/carros-paro',
        ],
    },
    {
        nombre: 'Administración',
        descripcion: 'Control y administración del sistema.',
        icono: 'usuarios',
        rutas: [
            '/usuarios',
        ],
    },
]

function gruposDashboard(modulos, administrador) {
    const accesos = accesosDashboard(
        modulos,
        administrador
    ).filter(m => m.enlace && m.enlace !== '/dashboard')

    const grupos = areasGestion.map(area => ({
        ...area,
        accesos: accesos.filter(
            modulo => area.rutas.includes(modulo.enlace)
        ),
    })).filter(area => area.accesos.length > 0)

    const rutasAgrupadas = areasGestion.flatMap(
        area => area.rutas
    )

    const adicionales = accesos.filter(
        modulo => !rutasAgrupadas.includes(modulo.enlace)
    )

    if (adicionales.length) {
        grupos.push({
            nombre: 'Otros servicios',
            descripcion: 'Servicios adicionales disponibles.',
            icono: 'informacion',
            accesos: adicionales,
        })
    }

    return grupos
}

function accesosRapidos(modulos, administrador) {
    const accesos = accesosDashboard(
        modulos,
        administrador
    )

    const preferencias = entornoActual.value === 'cesfam'
        ? [
            {
                ruta: '/dispensaciones',
                titulo: 'Dispensaciones',
                detalle: 'Gestionar entregas',
            },
            {
                ruta: '/pacientes',
                titulo: 'Pacientes',
                detalle: 'Consultar pacientes',
            },
            {
                ruta: '/lotes',
                titulo: 'Inventario',
                detalle: 'Consultar existencias',
            },
        ]
        : [
            {
                ruta: '/ventas',
                titulo: 'Ventas',
                detalle: 'Gestionar ventas',
            },
            {
                ruta: '/caja',
                titulo: 'Caja diaria',
                detalle: 'Controlar operaciones',
            },
            {
                ruta: '/lotes',
                titulo: 'Inventario',
                detalle: 'Consultar existencias',
            },
        ]

    return preferencias.map(preferencia => {
        const acceso = accesos.find(
            modulo => modulo.enlace === preferencia.ruta
        )

        return acceso
            ? { ...acceso, ...preferencia }
            : null
    }).filter(Boolean)
}

</script>

<template>
    <Head title="Panel principal | FarmaControl" />

    <FarmaLayout
        titulo="Panel principal"
        subtitulo="Centro de operaciones de FarmaControl"
        :ocultar-encabezado="true"
        v-slot="{ modulos, esAdministrador }"
    >
        <div
            class="dashboard-principal"
            :data-entorno="entornoActual || 'privada'"
        >

            <!-- IDENTIFICACION DEL PANEL -->

            <header class="dp-encabezado">
                <div>
                    

                    <h1>Panel principal</h1>

                    <p>
                        Resumen general y gestión de operaciones.
                    </p>
                </div>

                
            </header>

            <!-- BIENVENIDA PRINCIPAL -->

            <section class="dp-bienvenida">

                <div class="dp-decoraciones">
                    <FigurasFarmaceuticas
                        :activas="animacionesActivas"
                        claras
                    />
                </div>

                <div class="dp-bienvenida-contenido">

                    <span class="dp-entorno">
                        <span class="dp-punto"></span>

                        {{ entornoActual === 'cesfam'
                            ? 'FARMACIA ASISTENCIAL · CESFAM'
                            : 'FARMACIA PRIVADA' }}
                    </span>

                    <div class="dp-marca">
                        FARMACONTROL
                    </div>

                    <h2>
                        ¡Te damos la bienvenida,
                        {{ nombreBienvenida }}!
                    </h2>

                    <p>{{ descripcionEntorno }}</p>

                    <div class="dp-sesion">

                        <span class="dp-rol">
                            <svg viewBox="0 0 24 24">
                                <path :d="iconos.usuarios"/>
                            </svg>

                            {{ nombreRolDashboard }}
                        </span>

                        <span class="dp-sesion-activa">
                            <span></span>
                            Sesión activa
                        </span>

                    </div>

                </div>

                <div class="dp-bienvenida-pie">

                    <span>
                        Proyecto Integrado · INACAP
                    </span>

                    <button
                        type="button"
                        class="dp-pausa"
                        :aria-label="animacionesActivas
                            ? 'Pausar animaciones'
                            : 'Activar animaciones'"
                        :title="animacionesActivas
                            ? 'Pausar animaciones'
                            : 'Activar animaciones'"
                        :aria-pressed="!animacionesActivas"
                        @click="animacionesActivas = !animacionesActivas"
                    >
                        <svg viewBox="0 0 24 24">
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

            <!-- RESUMEN OPERATIVO -->

            <section
                class="dp-seccion"
                aria-labelledby="dp-alertas"
            >

                <div class="dp-seccion-encabezado">

                    <div>
                        <h2 id="dp-alertas">
                            Resumen de inventario
                        </h2>

                        <p>
                            Monitoreo de stock y vencimientos.
                        </p>
                    </div>

                    <Link
                        v-if="modulos.some(m => m.ruta === '/lotes')"
                        href="/lotes"
                        class="dp-enlace"
                    >
                        Ver inventario

                        <svg viewBox="0 0 24 24">
                            <path :d="iconos.flecha"/>
                        </svg>
                    </Link>

                </div>

                <div class="dp-indicadores">

                    <IndicadorModulo
                        v-for="indicador in indicadores"
                        :key="indicador.nombre"
                        :titulo="indicador.nombre"
                        :valor="indicador.cantidad"
                        :descripcion="indicador.descripcion"
                        :tipo="tipoIndicador(indicador)"
                        :icono="iconos[indicador.icono]"
                    />

                </div>

                <AlertaModulo
                    :tipo="totalAlertas > 0
                        ? 'warning'
                        : 'success'"
                    :titulo="totalAlertas > 0
                        ? 'El inventario requiere revisión'
                        : 'Inventario sin alertas registradas'"
                    :mensaje="totalAlertas > 0
                        ? 'Se registran ' + totalAlertas + ' alertas de stock y vencimiento. Las categorías pueden coincidir.'
                        : 'No se registran alertas de stock ni vencimiento.'"
                />

                <p class="dp-nota">
                    Las alertas de vencimiento consideran
                    un plazo de 30 días.
                </p>

            </section>

            
            <!-- AREAS DE GESTION -->

            <section
                class="dp-seccion dp-modulos-seccion"
                aria-labelledby="dp-areas"
            >

                <div class="dp-seccion-encabezado">

                    <div>
                        <h2 id="dp-areas">
                            Módulos del sistema
                        </h2>

                        <p>
                            Accede a las funcionalidades de tu entorno.
                        </p>
                    </div>

                    <span class="dp-contador">
                        {{ gruposDashboard(modulos, esAdministrador)
                            .reduce((total, area) =>
                                total + area.accesos.length, 0) }}
                        módulos disponibles
                    </span>

                </div>

                <div class="dp-categorias">

                    <section
                        v-for="area in gruposDashboard(modulos, esAdministrador)"
                        :key="area.nombre"
                        class="dp-categoria"
                    >

                        <div class="dp-categoria-encabezado">

                            <h3>{{ area.nombre }}</h3>

                            <span
                                class="dp-categoria-linea"
                                aria-hidden="true"
                            ></span>

                        </div>

                        <div class="dp-tarjetas-grid">

                            <Link
                                v-for="modulo in area.accesos"
                                :key="modulo.enlace"
                                :href="modulo.enlace"
                                class="dp-tarjeta-modulo"
                            >

                                <div class="dp-tarjeta-superior">

                                    <div class="dp-tarjeta-icono">

                                        <svg viewBox="0 0 24 24">
                                            <path
                                                :d="iconos[modulo.icono]
                                                    || iconos.inventario"
                                            />
                                        </svg>

                                    </div>

                                    <svg
                                        class="dp-tarjeta-flecha"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path d="M7 17L17 7M7 7H17V17"/>
                                    </svg>

                                </div>

                                <h4>{{ modulo.nombre }}</h4>

                            </Link>

                        </div>

                    </section>

                </div>

                <AlertaModulo
                    v-if="gruposDashboard(modulos, esAdministrador).length === 0"
                    tipo="info"
                    titulo="Sin módulos disponibles"
                    mensaje="No existen módulos habilitados para tu rol en este entorno."
                />

            </section>


        </div>
    </FarmaLayout>
</template>

<style scoped>

.dashboard-principal {
    display: flex;
    flex-direction: column;
    gap: 26px;
    width: 100%;
    min-width: 0;
    color: #1F2937;
}

.dashboard-principal *,
.dashboard-principal *::before,
.dashboard-principal *::after {
    box-sizing: border-box;
}

.dashboard-principal svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.dp-encabezado {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
}

.dp-sobretitulo {
    display: block;
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
    margin-bottom: 6px;
}

.dp-encabezado h1 {
    margin: 0;
    color: #111827;
    font-size: 30px;
    font-weight: 800;
    line-height: 1.2;
    text-transform: uppercase;
}

.dp-encabezado p {
    margin: 6px 0 0;
    color: #4B5563;
    font-size: 14px;
}

.dp-fecha {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border: 1px solid var(--fc-border);
    border-radius: 9px;
    background: #FFFFFF;
    color: #374151;
    font-size: 13px;
    text-transform: capitalize;
}

.dp-fecha svg {
    width: 19px;
    height: 19px;
    color: var(--fc-primary);
}

/* BIENVENIDA */

.dp-bienvenida {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 30px;
    min-height: 305px;
    padding: 32px 36px 22px;
    border-radius: 16px;
    background: var(--fc-primary) !important;
    color: #FFFFFF;
}

.dp-decoraciones {
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;
}

.dp-decoraciones :deep(.fc-figuras) {
    color: #FFFFFF;
}

.dp-decoraciones :deep(.elemento) {
    opacity: .8;
}

.dp-decoraciones :deep(.frasco) {
    width: 108px;
    top: 12%;
    right: 22%;
}

.dp-decoraciones :deep(.capsula) {
    width: 90px;
    bottom: 9%;
    right: 6%;
}

.dp-decoraciones :deep(.capsula-pequena) {
    width: 45px;
    top: 12%;
    right: 5%;
}

.dp-decoraciones :deep(.comprimido) {
    width: 70px;
    bottom: 12%;
    right: 30%;
}

.dp-decoraciones :deep(.cruz-uno) {
    width: 40px;
    top: 42%;
    right: 13%;
}

.dp-decoraciones :deep(.cruz-dos) {
    width: 27px;
    bottom: 15%;
    left: 55%;
}

.dp-decoraciones :deep(.cruz-tres) {
    width: 24px;
    top: 12%;
    left: 55%;
}

.dp-bienvenida-contenido {
    position: relative;
    z-index: 1;
    max-width: 68%;
}

.dp-entorno {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 13px;
    border-radius: 6px;
    background: #FFFFFF;
    color: var(--fc-primary);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .5px;
}

.dp-punto {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--fc-primary);
}

.dp-marca {
    margin-top: 23px;
    color: #FFFFFF;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 3px;
    opacity: .8;
}

.dp-bienvenida h2 {
    margin: 9px 0 12px;
    color: #FFFFFF !important;
    font-size: clamp(26px, 3vw, 42px);
    line-height: 1.18;
    font-weight: 800;
    text-transform: none !important;
    letter-spacing: -.6px;
}

.dp-bienvenida-contenido > p {
    max-width: 590px;
    margin: 0;
    color: #FFFFFF !important;
    font-size: 16px;
    line-height: 1.7;
    opacity: .9;
}

.dp-sesion {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 16px;
    margin-top: 22px;
}

.dp-rol {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 13px;
    border-radius: 7px;
    background: #FFFFFF;
    color: var(--fc-primary);
    font-size: 13px;
    font-weight: 700;
}

.dp-rol svg {
    width: 17px;
    height: 17px;
}

.dp-sesion-activa {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #FFFFFF;
    font-size: 13px;
}

.dp-sesion-activa > span {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #FFFFFF;
}

.dp-bienvenida-pie {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    color: #FFFFFF;
    font-size: 12px;
}

.dp-bienvenida-pie > span {
    opacity: .75;
}

.dp-pausa {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    padding: 0;
    border: 1px solid rgba(255,255,255,.35);
    border-radius: 8px;
    background: rgba(255,255,255,.12);
    color: #FFFFFF;
    cursor: pointer;
}

.dp-pausa:hover {
    background: rgba(255,255,255,.24);
}

.dp-pausa svg {
    width: 19px;
    height: 19px;
}

/* SECCIONES */

.dp-seccion {
    display: flex;
    flex-direction: column;
    gap: 15px;
    min-width: 0;
}

.dp-seccion-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.dp-seccion-encabezado h2 {
    margin: 0;
    color: #111827;
    font-size: 19px;
    font-weight: 800;
    text-transform: uppercase;
}

.dp-seccion-encabezado p {
    margin: 5px 0 0;
    color: #4B5563;
    font-size: 13px;
    line-height: 1.5;
}

.dp-enlace {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: var(--fc-primary);
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.dp-enlace svg {
    width: 18px;
    height: 18px;
}

.dp-enlace:hover {
    text-decoration: underline;
}

.dp-indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
}

.dp-indicadores > * {
    min-width: 0;
}

.dp-nota {
    margin: -5px 0 0;
    color: #64748B;
    font-size: 12px;
}

/* ACCESOS RAPIDOS */

.dp-rapidos-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
}

.dp-acceso-rapido {
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 104px;
    padding: 18px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: #FFFFFF;
    color: #1F2937;
    text-decoration: none;
    transition: background .2s, border-color .2s;
}

.dp-acceso-rapido:hover {
    background: var(--fc-light);
    border-color: var(--fc-accent);
}

.dp-acceso-icono {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    border-radius: 11px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.dp-acceso-icono svg {
    width: 26px;
    height: 26px;
}

.dp-acceso-texto {
    flex: 1;
    min-width: 0;
}

.dp-acceso-texto h3 {
    margin: 0;
    color: #111827;
    font-size: 16px;
    font-weight: 800;
    text-transform: none;
}

.dp-acceso-texto p {
    margin: 5px 0 0;
    color: #4B5563;
    font-size: 12px;
    line-height: 1.4;
}

.dp-flecha {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    color: var(--fc-primary);
}

/* AREAS DE GESTION */

.dp-contador {
    padding: 7px 12px;
    border: 1px solid var(--fc-border);
    border-radius: 7px;
    background: var(--fc-light);
    color: var(--fc-primary);
    font-size: 12px;
    font-weight: 700;
}

.dp-areas-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    align-items: start;
}

.dp-area {
    min-width: 0;
    overflow: hidden;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: #FFFFFF;
}

.dp-area-encabezado {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px;
    border-bottom: 1px solid var(--fc-border);
    background: var(--fc-light);
}

.dp-area-icono {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border-radius: 9px;
    background: #FFFFFF;
    color: var(--fc-primary);
}

.dp-area-icono svg {
    width: 23px;
    height: 23px;
}

.dp-area-titulo {
    flex: 1;
    min-width: 0;
}

.dp-area-titulo h3 {
    margin: 0;
    color: #111827;
    font-size: 15px;
    font-weight: 800;
    text-transform: uppercase;
}

.dp-area-titulo p {
    margin: 5px 0 0;
    color: #4B5563;
    font-size: 12px;
    line-height: 1.4;
}

.dp-area-cantidad {
    display: grid;
    place-items: center;
    min-width: 28px;
    height: 28px;
    padding: 0 6px;
    border-radius: 7px;
    background: #FFFFFF;
    color: var(--fc-primary);
    font-size: 12px;
    font-weight: 800;
}

.dp-area-modulos {
    padding: 5px 16px;
}

.dp-modulo {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 72px;
    padding: 13px 5px;
    color: #1F2937;
    text-decoration: none;
    transition: background .18s;
}

.dp-modulo + .dp-modulo {
    border-top: 1px solid #E5E7EB;
}

.dp-modulo:hover {
    background: var(--fc-light);
}

.dp-modulo-icono {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-primary);
}

.dp-modulo-icono svg {
    width: 20px;
    height: 20px;
}

.dp-modulo-texto {
    flex: 1;
    min-width: 0;
}

.dp-modulo-texto h4 {
    margin: 0;
    color: #111827;
    font-size: 14px;
    font-weight: 700;
    text-transform: none;
}

.dp-modulo-texto p {
    margin: 4px 0 0;
    color: #64748B;
    font-size: 12px;
    line-height: 1.5;
}

/* ACCESIBILIDAD */

.dashboard-principal a:focus-visible,
.dashboard-principal button:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

.dp-pausa:focus-visible {
    outline-color: #FFFFFF;
}

/* RESPONSIVE */

@media (max-width: 1150px) {
    .dp-indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .dp-acceso-rapido {
        padding: 14px;
        gap: 10px;
    }

    .dp-acceso-icono {
        width: 44px;
        height: 44px;
    }
}

@media (max-width: 850px) {
    .dp-areas-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .dp-rapidos-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .dp-acceso-rapido {
        min-height: 80px;
    }

    .dp-bienvenida {
        padding: 25px;
    }

    .dp-bienvenida-contenido {
        max-width: 85%;
    }

    .dp-decoraciones {
        opacity: .5;
    }
}

@media (max-width: 550px) {
    .dashboard-principal {
        gap: 20px;
    }

    .dp-encabezado h1 {
        font-size: 24px;
    }

    .dp-bienvenida {
        min-height: 0;
        padding: 20px;
    }

    .dp-bienvenida-contenido {
        max-width: 100%;
    }

    .dp-bienvenida h2 {
        font-size: 28px;
    }

    .dp-bienvenida-contenido > p {
        font-size: 14px;
    }

    .dp-decoraciones {
        opacity: .25;
    }

    .dp-indicadores {
        grid-template-columns: minmax(0, 1fr);
    }

    .dp-entorno {
        font-size: 10px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .dp-pausa {
        display: none;
    }

    .dp-acceso-rapido,
    .dp-modulo {
        transition: none;
    }
}


/* FC-DASHBOARD-CORRECCION-VISUAL */

.dashboard-principal .dp-bienvenida
.dp-bienvenida-contenido h2 {
    color: #FFFFFF !important;
    -webkit-text-fill-color: #FFFFFF !important;
    text-transform: none !important;
    font-size: clamp(26px, 3vw, 38px) !important;
    font-weight: 800 !important;
    line-height: 1.2;
}

.dashboard-principal .dp-bienvenida
.dp-bienvenida-contenido > p {
    color: #FFFFFF !important;
    -webkit-text-fill-color: #FFFFFF !important;
}

.dashboard-principal .dp-encabezado {
    margin: 0;
    padding: 0;
}

.dashboard-principal .dp-encabezado h1 {
    margin: 0;
}


/* FC-DASHBOARD-MODULOS-COMPACTOS */

.dashboard-principal {
    gap: 24px;
}

.dashboard-principal .dp-modulos-seccion {
    gap: 22px;
}

.dp-categorias {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
}

.dp-categoria {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
    padding: 0;
    margin: 0;
    background: transparent;
    border: none;
    box-shadow: none;
}

.dp-categoria-encabezado {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 0;
}

.dashboard-principal .dp-categoria-encabezado h3 {
    margin: 0;
    color: var(--fc-primary) !important;
    font-size: 13px !important;
    font-weight: 800;
    line-height: 1.5;
    letter-spacing: .6px;
    text-transform: uppercase !important;
}

.dp-categoria-linea {
    flex: 1;
    height: 1px;
    background: var(--fc-border);
}

.dp-tarjetas-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.dp-tarjeta-modulo {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 16px;
    min-width: 0;
    min-height: 124px;
    padding: 17px 20px;
    background: #FFFFFF;
    border: 1px solid var(--fc-border);
    border-radius: 11px;
    color: #111827;
    text-decoration: none !important;
    box-shadow: 0 2px 5px rgba(15, 23, 42, .025);
    transition:
        background .18s ease,
        border-color .18s ease,
        box-shadow .18s ease,
        transform .18s ease;
}

.dp-tarjeta-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.dp-tarjeta-icono {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 46px;
    height: 46px;
    border-radius: 10px;
    background: var(--fc-light);
    color: var(--fc-primary);
    transition: background .18s, color .18s;
}

.dp-tarjeta-icono svg {
    width: 24px;
    height: 24px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.dp-tarjeta-flecha {
    width: 19px;
    height: 19px;
    color: var(--fc-accent);
    transition: transform .18s;
}

.dashboard-principal .dp-tarjeta-modulo h4 {
    margin: 0;
    color: #111827 !important;
    font-size: 15px !important;
    font-weight: 700 !important;
    line-height: 1.4;
    text-transform: none !important;
    letter-spacing: 0 !important;
}

.dp-tarjeta-modulo:hover {
    background: var(--fc-light);
    border-color: var(--fc-accent);
    box-shadow: 0 5px 14px rgba(15, 23, 42, .07);
    transform: translateY(-2px);
}

.dp-tarjeta-modulo:hover .dp-tarjeta-icono {
    background: var(--fc-primary);
    color: #FFFFFF;
}

.dp-tarjeta-modulo:hover .dp-tarjeta-flecha {
    transform: translate(2px, -2px);
}

.dp-tarjeta-modulo:focus-visible {
    outline: 2px solid var(--fc-accent);
    outline-offset: 3px;
}

/* CONTADOR GENERAL */

.dashboard-principal .dp-contador {
    background: transparent;
    border: 1px solid var(--fc-border);
    color: var(--fc-primary);
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
}

/* ADAPTACION RESPONSIVA */

@media (max-width: 1000px) {
    .dp-tarjetas-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 550px) {
    .dp-categorias {
        gap: 20px;
    }

    .dp-tarjetas-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .dp-tarjeta-modulo {
        min-height: 115px;
        padding: 13px;
        gap: 12px;
    }

    .dp-tarjeta-icono {
        width: 40px;
        height: 40px;
    }

    .dp-tarjeta-icono svg {
        width: 21px;
        height: 21px;
    }

    .dashboard-principal .dp-tarjeta-modulo h4 {
        font-size: 13px !important;
    }

    .dashboard-principal .dp-categoria-encabezado h3 {
        font-size: 11px !important;
    }
}

@media (max-width: 340px) {
    .dp-tarjetas-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (prefers-reduced-motion: reduce) {
    .dp-tarjeta-modulo,
    .dp-tarjeta-icono,
    .dp-tarjeta-flecha {
        transition: none;
    }

    .dp-tarjeta-modulo:hover,
    .dp-tarjeta-modulo:hover .dp-tarjeta-flecha {
        transform: none;
    }
}

</style>
