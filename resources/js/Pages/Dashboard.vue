<script setup>
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'

import FarmaLayout from '@/Layouts/FarmaLayout.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import AlertaModulo from '@/Components/AlertaModulo.vue'
import GraficoModulo from '@/Components/GraficoModulo.vue'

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

const datosAlertas = computed(() => indicadores.value.map(item => ({ etiqueta: item.nombre, valor: item.cantidad, clave: item.icono })))
const tipoIndicador = item => item.cantidad === 0 ? 'success' : ['alerta', 'vencido'].includes(item.icono) ? 'danger' : 'warning'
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



                <section class="bienvenida">



                    <div class="bienvenida-contenido">
                        <span class="entorno-etiqueta"><span></span>{{ entornoActual === 'cesfam' ? 'FARMACIA ASISTENCIAL · CESFAM' : entornoActual === 'privada' ? 'FARMACIA PRIVADA' : 'FARMACONTROL' }}</span>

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

                    <svg class="bienvenida-ilustracion" viewBox="0 0 280 160" fill="none" aria-hidden="true">
                        <circle cx="150" cy="80" r="72" fill="currentColor" opacity=".07"/>
                        <rect x="67" y="28" width="130" height="105" rx="13" fill="white" fill-opacity=".8" stroke="currentColor" stroke-width="2"/>
                        <rect x="80" y="43" width="104" height="18" rx="5" fill="currentColor" opacity=".12"/>
                        <path d="M92 52h37M90 112V80M90 112h83M103 101l20-19 18 10 26-23" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="174" y="87" width="65" height="49" rx="10" fill="white" stroke="currentColor" stroke-width="2"/>
                        <path d="M206 98v27M193 111.5h26" stroke="currentColor" stroke-width="7" stroke-linecap="round"/>
                        <g transform="rotate(-35 52 106)"><rect x="35" y="79" width="34" height="54" rx="17" fill="white" stroke="currentColor" stroke-width="2"/><path d="M35 106h34" stroke="currentColor" stroke-width="2"/></g>
                    </svg>
                </section>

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

                    <AlertaModulo :tipo="totalAlertas > 0 ? 'warning' : 'success'"
                        :titulo="totalAlertas > 0 ? 'El inventario requiere revisión' : 'Inventario sin alertas registradas'"
                        :mensaje="totalAlertas > 0 ? 'Se registran ' + totalAlertas + ' alertas de stock y vencimiento.' : 'No se registran alertas de stock ni vencimiento.'" />
                    <div class="dashboard-kpis">
                        <IndicadorModulo v-for="indicador in indicadores" :key="indicador.nombre"
                            :titulo="indicador.nombre" :valor="indicador.cantidad"
                            :descripcion="indicador.descripcion" :tipo="tipoIndicador(indicador)"
                            :icono="iconos[indicador.icono]" />
                    </div>
                    <div class="dashboard-grafico" v-if="totalAlertas > 0">
                        <GraficoModulo titulo="Distribución de alertas" descripcion="Cantidad de alertas por categoría; no representa medicamentos únicos." tipo="barras" :datos="datosAlertas" unidad="alertas" />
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
                            {{ accesosDashboard(modulos, esAdministrador).length }} módulos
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
                                    <path :d="iconos[modulo.icono] || iconos.inventario"/>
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
                        v-if="accesosDashboard(modulos, esAdministrador).length === 0"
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

        </div>
    </FarmaLayout>
</template>

<style scoped>
.fc-dashboard-unificado {
    width: 100%;
    min-width: 0;
    font-family: var(--fc-font);
    color: var(--fc-text);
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

/* Bienvenida */

.bienvenida {
    display: flex;
    align-items: center;
    min-height: 120px;
    padding: 22px 26px;
    border: 1px solid var(--fc-border);
    border-radius: 12px;
    background: linear-gradient(
        115deg,
        var(--fc-light),
        var(--fc-sidebar) 55%,
        var(--fc-sidebar-activo)
    );
    color: var(--fc-primary);
}

.bienvenida-contenido {
    width: 100%;
    min-width: 0;
}

.bienvenida h2 {
    margin: 0;
    color: var(--fc-primary);
    font-size: calc(25px * var(--fc-font-scale, 1));
    font-weight: 700;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.bienvenida-contenido > p {
    margin-top: 6px;
    color: var(--fc-sidebar-texto);
    font-size: var(--fc-font-sm);
    line-height: 1.6;
}

.bienvenida-inferior {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin-top: 12px;
}

.bienvenida-inferior span {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--fc-primary);
    font-size: var(--fc-font-xs);
}

.bienvenida-inferior .icono {
    width: 16px;
    height: 16px;
}

/* Secciones */

.seccion {
    margin-top: 26px;
}

.seccion-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
}

.seccion-encabezado h2 {
    color: var(--fc-primary);
    font-size: var(--fc-font-xl);
    font-weight: 700;
    letter-spacing: -.4px;
}

.seccion-encabezado p {
    margin-top: 4px;
    color: var(--fc-muted);
    font-size: var(--fc-font-sm);
}

/* Indicadores compartidos */
.dashboard-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-top:16px; }
.dashboard-grafico { margin-top:16px; }
.bienvenida { min-height: 170px; gap:24px; overflow:hidden; }
.bienvenida-contenido { flex:1; }
.bienvenida-ilustracion { width: min(30%, 280px); flex-shrink:0; color:var(--fc-primary); }
.entorno-etiqueta { display:inline-flex; align-items:center; gap:7px; background:white; border-radius:6px; padding:6px 10px; font-size:11px; font-weight:800; margin-bottom:12px; }
.entorno-etiqueta span { width:7px; height:7px; border-radius:50%; background:var(--fc-accent); }
@media(max-width:1050px) { .dashboard-kpis {grid-template-columns:repeat(2,minmax(0,1fr));} }
@media(max-width:600px) { .bienvenida-ilustracion {display:none;} }
@media(max-width:420px) { .dashboard-kpis {grid-template-columns:1fr;} }

/* Nota de inventario */

.nota-inventario {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
    padding: 8px 0;
}

.nota-inventario > div {
    display: flex;
    align-items: center;
    gap: 9px;
}

.nota-inventario p {
    color: var(--fc-muted);
    font-size: var(--fc-font-xs);
    line-height: 1.6;
}

.nota-inventario .icono {
    width: 16px;
    height: 16px;
    color: var(--fc-accent);
}

.enlace-inventario {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--fc-primary);
    font-size: var(--fc-font-xs);
    font-weight: 700;
    text-decoration: none;
}

.enlace-inventario:hover {
    text-decoration: underline;
}

/* Accesos rapidos */

.cantidad-modulos {
    color: var(--fc-muted);
    font-size: var(--fc-font-xs);
}

.modulos-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 235px), 1fr));
    grid-auto-rows: 1fr;
    gap: 12px;
}

.modulo {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    min-height: 78px;
    padding: 13px;
    background: white;
    border: 1px solid var(--fc-border);
    border-radius: var(--fc-radius-card);
    text-decoration: none;
    transition: border-color .2s, background .2s;
}

.modulo:hover {
    border-color: var(--fc-accent);
    background: var(--fc-light);
}

.modulo-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    border-radius: 8px;
    background: var(--fc-light);
    color: var(--fc-accent);
    transition: background .2s, color .2s;
}

.modulo:hover .modulo-icono {
    background: var(--fc-sidebar-activo);
    color: var(--fc-primary);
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
    margin-bottom: 4px;
    color: var(--fc-primary);
    font-size: var(--fc-font-sm);
    font-weight: 700;
    overflow-wrap: anywhere;
}

.modulo-texto p {
    color: var(--fc-muted);
    font-size: var(--fc-font-xs);
    line-height: 1.4;
}

.modulo-flecha {
    width: 16px;
    height: 16px;
    color: var(--fc-accent);
    transition: transform .2s;
}

.modulo:hover .modulo-flecha {
    transform: translateX(3px);
}

.sin-modulos {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 13px;
    padding: 30px;
    border: 1px solid var(--fc-border);
    border-radius: var(--fc-radius-card);
    background: white;
    color: var(--fc-muted);
    font-size: var(--fc-font-sm);
    text-align: center;
}

.sin-modulos a {
    color: var(--fc-primary);
    font-weight: 700;
}

/* Adaptacion a pantallas pequenas */

@media (max-width: 768px) {
    .bienvenida {
        padding: 18px;
    }

    .bienvenida h2 {
        font-size: var(--fc-font-xl);
    }

    .seccion-encabezado h2 {
        font-size: var(--fc-font-lg);
    }


}

@media (max-width: 480px) {

    .modulos-grid {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 340px) {
}

@media (prefers-reduced-motion: reduce) {
    .modulo,
    .modulo-icono,
    .modulo-flecha {
        transition: none;
    }

    .modulo:hover .modulo-flecha {
        transform: none;
    }
}
</style>
