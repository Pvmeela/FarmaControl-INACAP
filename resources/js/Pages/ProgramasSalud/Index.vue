<script setup>
import EstadoModulo from '@/Components/EstadoModulo.vue'
import TablaModulo from '@/Components/TablaModulo.vue'
import FiltrosModulo from '@/Components/FiltrosModulo.vue'
import AlertaModulo from '@/Components/AlertaModulo.vue'
import IndicadorModulo from '@/Components/IndicadorModulo.vue'
import EncabezadoModulo from '@/Components/EncabezadoModulo.vue'

import FarmaLayout from '../../Layouts/FarmaLayout.vue';
import { computed, ref } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    programas: {
        type: Array,
        default: () => [],
    },
    pacientes: {
        type: Array,
        default: () => [],
    },
    medicamentos: {
        type: Array,
        default: () => [],
    },
});

// ICONOS

const iconos = {
    corazon: 'M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z M3 12h5l2-4 4 8 2-4h5',
    pacientes: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M22 21v-2a4 4 0 0 0-3-3.9 M16 3.1a4 4 0 0 1 0 7.8',
    documento: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8',
    medicamento: 'M10.5 3.5a5.7 5.7 0 0 1 8 8l-7 7a5.7 5.7 0 0 1-8-8z M7 7l10 10',
    buscar: 'M21 21l-5-5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
    agregar: 'M12 5v14 M5 12h14',
    volver: 'M19 12H5 M12 19l-7-7 7-7',
    editar: 'M12 20h9 M16 3a2.8 2.8 0 0 1 4 4L9 18l-5 1 1-5z',
    cerrar: 'M6 6l12 12 M18 6L6 18',
    estado: 'M12 2v10 M6.3 5.7a9 9 0 1 0 11.4 0',
    check: 'M5 12l4 4L19 6',
    alerta: 'M12 9v4 M12 17h.01 M10.3 3.8L2.5 18a2 2 0 0 0 1.8 3h15.4a2 2 0 0 0 1.8-3L13.7 3.8a2 2 0 0 0-3.4 0',
    calendario: 'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2',
};

// ESTADOS

const busqueda = ref('');
const filtroTipo = ref('');
const filtroEstado = ref('');
const busquedaAsignacion = ref('');
const selectorAsignacionAbierto = ref(false);
const gesRegistroId = ref('');
const catalogoGES = [
  {
    "id": 1,
    "nombre": "GES 001 - Enfermedad renal crónica etapa 4 y 5"
  },
  {
    "id": 2,
    "nombre": "GES 002 - Cardiopatías congénitas operables en menores de 15 años"
  },
  {
    "id": 3,
    "nombre": "GES 003 - Cáncer cervicouterino desde los 15 años"
  },
  {
    "id": 4,
    "nombre": "GES 004 - Alivio del dolor y cuidados paliativos por cáncer"
  },
  {
    "id": 5,
    "nombre": "GES 005 - Infarto agudo del miocardio"
  },
  {
    "id": 6,
    "nombre": "GES 006 - Diabetes mellitus tipo 1"
  },
  {
    "id": 7,
    "nombre": "GES 007 - Diabetes mellitus tipo 2"
  },
  {
    "id": 8,
    "nombre": "GES 008 - Cáncer de mama desde los 15 años"
  },
  {
    "id": 9,
    "nombre": "GES 009 - Disrafias espinales"
  },
  {
    "id": 10,
    "nombre": "GES 010 - Cirugía de escoliosis en menores de 25 años"
  },
  {
    "id": 11,
    "nombre": "GES 011 - Cirugía de cataratas"
  },
  {
    "id": 12,
    "nombre": "GES 012 - Endoprótesis total de cadera por artrosis severa desde los 65 años"
  },
  {
    "id": 13,
    "nombre": "GES 013 - Fisura labiopalatina"
  },
  {
    "id": 14,
    "nombre": "GES 014 - Cáncer en menores de 15 años"
  },
  {
    "id": 15,
    "nombre": "GES 015 - Esquizofrenia"
  },
  {
    "id": 16,
    "nombre": "GES 016 - Cáncer testicular desde los 15 años"
  },
  {
    "id": 17,
    "nombre": "GES 017 - Linfomas desde los 15 años"
  },
  {
    "id": 18,
    "nombre": "GES 018 - VIH/SIDA"
  },
  {
    "id": 19,
    "nombre": "GES 019 - Infección respiratoria aguda ambulatoria en menores de 5 años"
  },
  {
    "id": 20,
    "nombre": "GES 020 - Neumonía ambulatoria desde los 65 años"
  },
  {
    "id": 21,
    "nombre": "GES 021 - Hipertensión arterial primaria o esencial desde los 15 años"
  },
  {
    "id": 22,
    "nombre": "GES 022 - Epilepsia no refractaria desde 1 año y menores de 15 años"
  },
  {
    "id": 23,
    "nombre": "GES 023 - Salud oral integral a los 6 años"
  },
  {
    "id": 24,
    "nombre": "GES 024 - Prevención de parto prematuro"
  },
  {
    "id": 25,
    "nombre": "GES 025 - Trastornos de conducción cardíaca que requieren marcapasos desde los 15 años"
  },
  {
    "id": 26,
    "nombre": "GES 026 - Colecistectomía preventiva del cáncer de vesícula entre 35 y 49 años"
  },
  {
    "id": 27,
    "nombre": "GES 027 - Cáncer gástrico"
  },
  {
    "id": 28,
    "nombre": "GES 028 - Cáncer de próstata desde los 15 años"
  },
  {
    "id": 29,
    "nombre": "GES 029 - Vicios de refracción desde los 65 años"
  },
  {
    "id": 30,
    "nombre": "GES 030 - Estrabismo en menores de 9 años"
  },
  {
    "id": 31,
    "nombre": "GES 031 - Retinopatía diabética"
  },
  {
    "id": 32,
    "nombre": "GES 032 - Desprendimiento de retina regmatógeno no traumático"
  },
  {
    "id": 33,
    "nombre": "GES 033 - Hemofilia"
  },
  {
    "id": 34,
    "nombre": "GES 034 - Depresión desde los 15 años"
  },
  {
    "id": 35,
    "nombre": "GES 035 - Hiperplasia benigna de próstata sintomática"
  },
  {
    "id": 36,
    "nombre": "GES 036 - Ayudas técnicas desde los 65 años"
  },
  {
    "id": 37,
    "nombre": "GES 037 - Ataque cerebrovascular isquémico desde los 15 años"
  },
  {
    "id": 38,
    "nombre": "GES 038 - Enfermedad pulmonar obstructiva crónica ambulatoria"
  },
  {
    "id": 39,
    "nombre": "GES 039 - Asma bronquial moderada y grave en menores de 15 años"
  },
  {
    "id": 40,
    "nombre": "GES 040 - Síndrome de dificultad respiratoria del recién nacido"
  },
  {
    "id": 41,
    "nombre": "GES 041 - Artrosis leve o moderada de cadera o rodilla desde los 55 años"
  },
  {
    "id": 42,
    "nombre": "GES 042 - Hemorragia subaracnoidea por ruptura de aneurisma cerebral"
  },
  {
    "id": 43,
    "nombre": "GES 043 - Tumores primarios del sistema nervioso central desde los 15 años"
  },
  {
    "id": 44,
    "nombre": "GES 044 - Cirugía de hernia del núcleo pulposo lumbar"
  },
  {
    "id": 45,
    "nombre": "GES 045 - Leucemia desde los 15 años"
  },
  {
    "id": 46,
    "nombre": "GES 046 - Urgencia odontológica ambulatoria"
  },
  {
    "id": 47,
    "nombre": "GES 047 - Salud oral integral a los 60 años"
  },
  {
    "id": 48,
    "nombre": "GES 048 - Politraumatizado grave"
  },
  {
    "id": 49,
    "nombre": "GES 049 - Traumatismo craneoencefálico moderado o grave"
  },
  {
    "id": 50,
    "nombre": "GES 050 - Trauma ocular grave"
  },
  {
    "id": 51,
    "nombre": "GES 051 - Fibrosis quística"
  },
  {
    "id": 52,
    "nombre": "GES 052 - Artritis reumatoidea"
  },
  {
    "id": 53,
    "nombre": "GES 053 - Consumo perjudicial o dependencia de alcohol y drogas de riesgo bajo a moderado en menores de 20 años"
  },
  {
    "id": 54,
    "nombre": "GES 054 - Analgesia del parto"
  },
  {
    "id": 55,
    "nombre": "GES 055 - Gran quemado"
  },
  {
    "id": 56,
    "nombre": "GES 056 - Hipoacusia bilateral con indicación de audífono desde los 65 años"
  },
  {
    "id": 57,
    "nombre": "GES 057 - Retinopatía del prematuro"
  },
  {
    "id": 58,
    "nombre": "GES 058 - Displasia broncopulmonar del prematuro"
  },
  {
    "id": 59,
    "nombre": "GES 059 - Hipoacusia neurosensorial bilateral del prematuro"
  },
  {
    "id": 60,
    "nombre": "GES 060 - Epilepsia no refractaria desde los 15 años"
  },
  {
    "id": 61,
    "nombre": "GES 061 - Asma bronquial desde los 15 años"
  },
  {
    "id": 62,
    "nombre": "GES 062 - Enfermedad de Parkinson"
  },
  {
    "id": 63,
    "nombre": "GES 063 - Artritis idiopática juvenil"
  },
  {
    "id": 64,
    "nombre": "GES 064 - Prevención secundaria de enfermedad renal crónica terminal"
  },
  {
    "id": 65,
    "nombre": "GES 065 - Displasia luxante de caderas"
  },
  {
    "id": 66,
    "nombre": "GES 066 - Salud oral integral de la persona gestante"
  },
  {
    "id": 67,
    "nombre": "GES 067 - Esclerosis múltiple remitente recurrente"
  },
  {
    "id": 68,
    "nombre": "GES 068 - Hepatitis crónica B"
  },
  {
    "id": 69,
    "nombre": "GES 069 - Hepatitis crónica C"
  },
  {
    "id": 70,
    "nombre": "GES 070 - Cáncer colorrectal desde los 15 años"
  },
  {
    "id": 71,
    "nombre": "GES 071 - Cáncer de ovario epitelial"
  },
  {
    "id": 72,
    "nombre": "GES 072 - Cáncer vesical desde los 15 años"
  },
  {
    "id": 73,
    "nombre": "GES 073 - Osteosarcoma desde los 15 años"
  },
  {
    "id": 74,
    "nombre": "GES 074 - Cirugía de lesiones crónicas de válvula aórtica desde los 15 años"
  },
  {
    "id": 75,
    "nombre": "GES 075 - Trastorno bipolar desde los 15 años"
  },
  {
    "id": 76,
    "nombre": "GES 076 - Hipotiroidismo desde los 15 años"
  },
  {
    "id": 77,
    "nombre": "GES 077 - Hipoacusia moderada, severa y profunda en menores de 4 años"
  },
  {
    "id": 78,
    "nombre": "GES 078 - Lupus eritematoso sistémico"
  },
  {
    "id": 79,
    "nombre": "GES 079 - Cirugía de lesiones crónicas de válvulas mitral y tricúspide desde los 15 años"
  },
  {
    "id": 80,
    "nombre": "GES 080 - Erradicación de Helicobacter pylori"
  },
  {
    "id": 81,
    "nombre": "GES 081 - Cáncer de pulmón desde los 15 años"
  },
  {
    "id": 82,
    "nombre": "GES 082 - Cáncer de tiroides desde los 15 años"
  },
  {
    "id": 83,
    "nombre": "GES 083 - Cáncer renal desde los 15 años"
  },
  {
    "id": 84,
    "nombre": "GES 084 - Mieloma múltiple desde los 15 años"
  },
  {
    "id": 85,
    "nombre": "GES 085 - Enfermedad de Alzheimer y otras demencias"
  },
  {
    "id": 86,
    "nombre": "GES 086 - Atención integral de salud en agresión sexual aguda"
  },
  {
    "id": 87,
    "nombre": "GES 087 - Rehabilitación SARS-CoV-2"
  },
  {
    "id": 88,
    "nombre": "GES 088 - Tratamiento farmacológico tras alta hospitalaria por cirrosis hepática"
  },
  {
    "id": 89,
    "nombre": "GES 089 - Tratamiento hospitalario de depresión grave refractaria o psicótica con riesgo suicida en menores de 15 años"
  },
  {
    "id": 90,
    "nombre": "GES 090 - Cesación del consumo de tabaco desde los 25 años"
  }
];
const gesRegistroResultados = computed(() => {
    const texto = normalizarTexto(formularioPrograma.nombre);
    return catalogoGES.filter(p => normalizarTexto(p.nombre).includes(texto));
});
const gesRegistroSeleccionado = computed(() => catalogoGES.find(p => String(p.id) === String(gesRegistroId.value)));
function programaExistenteGES(item) {
    if (!item) return null;
    const nombre = normalizarTexto(item.nombre.replace(/^GES \d+ - /, ''));
    return props.programas.find(p => p.tipo === 'GES' && (normalizarTexto(p.nombre).startsWith(normalizarTexto(item.nombre.split(' - ')[0]) + ' - ') || normalizarTexto(p.nombre.replace(/^GES \d+ - /i, '')) === nombre));
}

const modal = ref(null);
const pestanas = ref({});

const mensaje = ref('');
const mensajeError = ref('');
const cambiandoEstado = ref(false);

const programaSeleccionado = ref(null);
const medicamentoSeleccionado = ref(null);
const modoEdicion = ref(false);

const fechaActual = new Date();

const fechaLocal = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Santiago',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
}).format(fechaActual);

const fechaFormateada = fechaActual.toLocaleDateString(
    'es-CL',
    {
        timeZone: 'America/Santiago',
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }
);

// FORMULARIOS

const formularioPrograma = useForm({
    nombre: '',
    tipo: 'GES',
    descripcion: '',
});

const formularioAsignacion = useForm({
    paciente_id: '',
    programa_id: '',
    fecha_ingreso: fechaLocal,
});

const formularioCanasta = useForm({
    medicamento_id: '',
    cantidad_maxima: '',
    periodo_dias: 30,
    cobertura: 100,
});

// INDICADORES

const programasActivos = computed(() =>
    props.programas.filter(programa => programa.activo)
);

const totalGES = computed(() =>
    programasActivos.value.filter(
        programa => programa.tipo === 'GES'
    ).length
);

const totalCronicos = computed(() =>
    programasActivos.value.filter(
        programa => programa.tipo === 'Cronico'
    ).length
);

const totalBeneficiarios = computed(() => {
    const ids = new Set();

    programasActivos.value.forEach(programa => {
        (programa.pacientes || []).forEach(paciente => {
            if (
                paciente.activo &&
                paciente.pivot?.estado === 'Activo'
            ) {
                ids.add(paciente.id);
            }
        });
    });

    return ids.size;
});

const totalMedicamentos = computed(() => {
    const ids = new Set();

    programasActivos.value.forEach(programa => {
        (programa.medicamentos || []).forEach(medicamento => {
            if (
                medicamento.activo &&
                medicamento.pivot?.activo
            ) {
                ids.add(medicamento.id);
            }
        });
    });

    return ids.size;
});

const indicadores = computed(() => [
    {
        titulo: 'Programas GES/AUGE',
        valor: totalGES.value,
        descripcion: 'Programas activos',
        icono: 'corazon',
        color: 'lavanda',
    },
    {
        titulo: 'Programas crónicos',
        valor: totalCronicos.value,
        descripcion: 'Programas activos',
        icono: 'documento',
        color: 'azul',
    },
    {
        titulo: 'Beneficiarios',
        valor: totalBeneficiarios.value,
        descripcion: 'Pacientes activos',
        icono: 'pacientes',
        color: 'verde',
    },
    {
        titulo: 'Medicamentos',
        valor: totalMedicamentos.value,
        descripcion: 'En canastas activas',
        icono: 'medicamento',
        color: 'ambar',
    },
]);

// FILTROS

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

function codigoPrograma(programa) {
    return programa.codigo_interno ||
        'PRG-' + String(programa.id).padStart(6, '0');
}

function textoPresentacion(medicamento) {
    if (!medicamento) return '';

    const contenido = medicamento.cantidad_contenido &&
        medicamento.unidad_contenido
        ? `${Number(medicamento.cantidad_contenido)} ${medicamento.unidad_contenido}`
        : '';

    return [
        medicamento.concentracion,
        medicamento.forma_farmaceutica,
        medicamento.presentacion,
        contenido
    ].filter(Boolean).join(' · ');
}

const programasAsignacionFiltrados = computed(() => {
    const texto = normalizarTexto(busquedaAsignacion.value);
    return programasActivos.value.filter(programa =>
        String(programa.id) === String(formularioAsignacion.programa_id) ||
        [codigoPrograma(programa), programa.nombre, programa.tipo, programa.descripcion]
            .some(valor => normalizarTexto(valor).includes(texto))
    );
});

const pacientesDisponibles = computed(() => {
    const programa = props.programas.find(
        p => String(p.id) === String(formularioAsignacion.programa_id)
    );

    const asociados = new Set(
        (programa?.pacientes || []).map(p => String(p.id))
    );

    return props.pacientes.filter(
        p => p.activo && !asociados.has(String(p.id))
    );
});

const programasFiltrados = computed(() => {
    const texto = normalizarTexto(busqueda.value);

    return props.programas.filter(programa => {
        const coincideBusqueda =
            normalizarTexto(codigoPrograma(programa)).includes(texto) ||
            normalizarTexto(programa.nombre).includes(texto) ||
            normalizarTexto(programa.descripcion).includes(texto) ||
            (programa.pacientes || []).some(paciente =>
                normalizarTexto(
                    `${paciente.nombres} ${paciente.apellidos} ${paciente.rut || ''}`
                ).includes(texto)
            ) ||
            (programa.medicamentos || []).some(medicamento =>
                normalizarTexto(
                    `${medicamento.nombre} ${textoPresentacion(medicamento)} ${medicamento.codigo || ''}`
                ).includes(texto)
            );

        const coincideTipo =
            !filtroTipo.value ||
            programa.tipo === filtroTipo.value;

        const coincideEstado =
            !filtroEstado.value ||
            (
                filtroEstado.value === 'activo'
                    ? Boolean(programa.activo)
                    : !programa.activo
            );

        return (
            coincideBusqueda &&
            coincideTipo &&
            coincideEstado
        );
    });
});

const medicamentosDisponibles = computed(() => {
    if (!programaSeleccionado.value) {
        return [];
    }

    const programa = props.programas.find(
        p => p.id === programaSeleccionado.value.id
    );

    const asociados = new Set(
        (programa?.medicamentos || []).map(m => m.id)
    );

    return props.medicamentos.filter(
        medicamento =>
            medicamento.activo &&
            !asociados.has(medicamento.id)
    );
});

function limpiarFiltros() {
    busqueda.value = '';
    filtroTipo.value = '';
    filtroEstado.value = '';
}

// FUNCIONES AUXILIARES

function beneficiariosActivos(programa) {
    return (programa.pacientes || []).filter(
        paciente =>
            paciente.activo &&
            paciente.pivot?.estado === 'Activo' &&
            programa.activo
    ).length;
}

function medicamentosActivos(programa) {
    return (programa.medicamentos || []).filter(
        medicamento =>
            medicamento.activo &&
            medicamento.pivot?.activo &&
            programa.activo
    ).length;
}

function formatearFecha(fecha) {
    if (!fecha) return 'Sin fecha';

    const partes = fecha.substring(0, 10).split('-');

    return `${partes[2]}/${partes[1]}/${partes[0]}`;
}

function formatearCobertura(cobertura) {
    return `${Number(cobertura).toLocaleString('es-CL')} %`;
}

function inicialesPaciente(paciente) {
    return (
        (paciente.nombres || '').charAt(0) +
        (paciente.apellidos || '').charAt(0)
    ).toUpperCase();
}

function pestanaActual(programaId) {
    return pestanas.value[programaId] || 'canasta';
}

function cambiarPestana(programaId, pestana) {
    pestanas.value[programaId] = pestana;
}

function limpiarMensajes() {
    mensaje.value = '';
    mensajeError.value = '';
}

function mostrarError(errors) {
    mensajeError.value =
        Object.values(errors || {}).flat().join(' ') ||
        'No fue posible completar la operación.';
}

// MODALES

function cerrarModal() {
    modal.value = null;

    formularioPrograma.reset();
    formularioPrograma.clearErrors();

    formularioAsignacion.reset();
    formularioAsignacion.clearErrors();

    formularioCanasta.reset();
    formularioCanasta.clearErrors();

    programaSeleccionado.value = null;
    medicamentoSeleccionado.value = null;
    modoEdicion.value = false;
}

function solicitarCierre() {
    if (
        formularioPrograma.processing ||
        formularioAsignacion.processing ||
        formularioCanasta.processing
    ) {
        return;
    }

    cerrarModal();
}

// PROGRAMAS

function abrirRegistro() {
    limpiarMensajes();
    gesRegistroId.value = '';

    formularioPrograma.reset();
    formularioPrograma.clearErrors();

    modal.value = 'programa';

    requestAnimationFrame(() => {
        document.getElementById('registro-programa')
            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
}

function registrarPrograma() {
    limpiarMensajes();
    if (formularioPrograma.tipo === 'GES') {
        const programa = gesRegistroSeleccionado.value;
        if (!programa) {
            formularioPrograma.setError('nombre', 'Selecciona un programa GES del catálogo.');
            return;
        }
        const existente = programaExistenteGES(programa);
        if (existente) {
            cerrarModal();
            busqueda.value = existente.nombre;
            filtroTipo.value = 'GES';
            filtroEstado.value = '';
            requestAnimationFrame(() => document.getElementById('directorio-ges-' + existente.id)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            return;
        }
        formularioPrograma.nombre = programa.nombre;

    }

    formularioPrograma.post('/programas-salud', {
        preserveScroll: true,

        onSuccess: () => {
            cerrarModal();

            mensaje.value =
                'Programa de salud registrado correctamente.';
        },
    });
}

// BENEFICIARIOS

function abrirAsignacion(programaId = '') {
    limpiarMensajes();

    formularioAsignacion.reset();
    formularioAsignacion.clearErrors();

    busquedaAsignacion.value = '';
    selectorAsignacionAbierto.value = false;
    formularioAsignacion.programa_id = programaId || (programasActivos.value.length === 1 ? programasActivos.value[0].id : '');

    modal.value = 'paciente';
}

function validarPacienteAsignacion() {
    if (!pacientesDisponibles.value.some(p => String(p.id) === String(formularioAsignacion.paciente_id))) {
        formularioAsignacion.paciente_id = '';
    }
}

function asignarPaciente() {
    limpiarMensajes();

    const programaId = formularioAsignacion.programa_id;

    formularioAsignacion.post('/programas-salud/asignar', {
        preserveScroll: true,

        onSuccess: () => {
            cambiarPestana(programaId, 'pacientes');

            cerrarModal();

            mensaje.value =
                'Paciente incorporado correctamente al programa.';
        },
    });
}

function cambiarEstadoPaciente(programa, paciente) {
    const nuevoEstado =
        paciente.pivot.estado === 'Activo'
            ? 'Inactivo'
            : 'Activo';

    if (
        !confirm(
            `¿Deseas cambiar la participación a ${nuevoEstado}?`
        )
    ) {
        return;
    }

    limpiarMensajes();

    cambiandoEstado.value = true;

    router.patch(
        `/programas-salud/${programa.id}/pacientes/${paciente.id}/estado`,
        {
            estado: nuevoEstado,
        },
        {
            preserveScroll: true,

            onSuccess: () => {
                mensaje.value =
                    'Estado del beneficiario actualizado.';
            },

            onError: mostrarError,

            onFinish: () => {
                cambiandoEstado.value = false;
            },
        }
    );
}

// CANASTAS

function abrirCanasta(programa) {
    limpiarMensajes();

    formularioCanasta.reset();
    formularioCanasta.clearErrors();

    programaSeleccionado.value = programa;
    medicamentoSeleccionado.value = null;
    modoEdicion.value = false;

    modal.value = 'canasta';
}

function editarCanasta(programa, medicamento) {
    limpiarMensajes();

    formularioCanasta.reset();
    formularioCanasta.clearErrors();

    programaSeleccionado.value = programa;
    medicamentoSeleccionado.value = medicamento;

    modoEdicion.value = true;

    formularioCanasta.medicamento_id = medicamento.id;

    formularioCanasta.cantidad_maxima =
        medicamento.pivot.cantidad_maxima;

    formularioCanasta.periodo_dias =
        medicamento.pivot.periodo_dias;

    formularioCanasta.cobertura =
        Number(medicamento.pivot.cobertura);

    modal.value = 'canasta';
}

function guardarCanasta() {
    if (!programaSeleccionado.value) return;

    limpiarMensajes();

    const programaId = programaSeleccionado.value.id;

    const opciones = {
        preserveScroll: true,

        onSuccess: () => {
            cambiarPestana(programaId, 'canasta');

            mensaje.value = modoEdicion.value
                ? 'Canasta actualizada correctamente.'
                : 'Medicamento incorporado correctamente.';

            cerrarModal();
        },
    };

    if (modoEdicion.value) {
        formularioCanasta.put(
            `/programas-salud/${programaId}/medicamentos/${medicamentoSeleccionado.value.id}`,
            opciones
        );

        return;
    }

    formularioCanasta.post(
        `/programas-salud/${programaId}/medicamentos`,
        opciones
    );
}

function cambiarEstadoMedicamento(programa, medicamento) {
    const nuevoEstado = !medicamento.pivot.activo;

    const accion = nuevoEstado
        ? 'activar'
        : 'desactivar';

    if (
        !confirm(
            `¿Deseas ${accion} ${medicamento.nombre} en esta canasta?`
        )
    ) {
        return;
    }

    limpiarMensajes();

    cambiandoEstado.value = true;

    router.patch(
        `/programas-salud/${programa.id}/medicamentos/${medicamento.id}/estado`,
        {
            activo: nuevoEstado,
        },
        {
            preserveScroll: true,

            onSuccess: () => {
                mensaje.value = nuevoEstado
                    ? 'Medicamento habilitado en la canasta.'
                    : 'Medicamento deshabilitado en la canasta.';
            },

            onError: mostrarError,

            onFinish: () => {
                cambiandoEstado.value = false;
            },
        }
    );
}
</script>

<template>
    <Head title="Programas de salud | FarmaControl" />

    <FarmaLayout :ocultar-encabezado="true" v-slot="{ modulos }"
        titulo="Programas de salud"
        subtitulo="Gestión de programas GES/AUGE y pacientes crónicos."
    >


        <div class="pagina-programas">


<EncabezadoModulo
    titulo="Programas de salud"
    descripcion="Administra los programas de salud y sus beneficiarios. Permite gestionar las asignaciones de pacientes, las canastas de medicamentos, cantidades autorizadas y períodos de entrega correspondientes a cada programa."
    icono="M3 5h18v16H3zM7 3v4M17 3v4M3 10h18M12 13v5M9.5 15.5h5"
    seccion="Gestión asistencial"
    :modulos="modulos"
    :rutas="['/pacientes', '/recetas', '/dispensaciones', '/programas-salud']"
>
    <div class="fc-acciones-unificadas">
<button
                            class="boton principal fc-btn-accion-principal"
                            @click="abrirRegistro"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                            >
                                <path :d="iconos.agregar" />
                            </svg>

                            Registrar programa
                        </button>
<button
                            class="boton blanco"
                            @click="abrirAsignacion()"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path :d="iconos.pacientes" />
                            </svg>

                            Incorporar paciente
                        </button>
</div>
</EncabezadoModulo>
<!-- FC-PENDIENTES-FINAL -->
<div class="fc-registro-integrado">
<section
                v-if="modal === 'programa'"
                id="registro-programa"
                class="registro-programa fc-card"
            >
                <div class="registro-encabezado">
                    <div>
                        <h2>Registrar programa de salud</h2>
                        <p>Completa los datos del nuevo programa asistencial.</p>
                    </div>

                    <button
                        type="button"
                        class="boton secundario"
                        @click="solicitarCierre"
                        :disabled="formularioPrograma.processing"
                    >
                        Cerrar
                    </button>
                </div>
<form
                                class="formulario-programa"
                                @submit.prevent="registrarPrograma"
                            >

                                <div class="modal-cuerpo">

                                    <div class="campo">

                                        <label for="nombre-programa">
                                            Nombre del programa *
                                        </label>

                                        <input
                                            id="nombre-programa"
                                            v-model="formularioPrograma.nombre"
                                            maxlength="150"
                                             :placeholder="formularioPrograma.tipo === 'GES' ? 'Buscar por nombre o código GES...' : 'Nombre del programa crónico'"
                                            autocomplete="off"
                                            @input="gesRegistroId = ''; formularioPrograma.clearErrors('nombre')"
                                            :required="formularioPrograma.tipo !== 'GES'"
                                        />

                                        <template v-if="formularioPrograma.tipo === 'GES'">
                                            <select v-model="gesRegistroId" aria-label="Seleccionar problema de salud GES" class="fc-input" @change="formularioPrograma.clearErrors('nombre')">
                                                <option value="">Seleccionar del catálogo ({{ gesRegistroResultados.length }})</option>
                                                <option v-for="p in gesRegistroResultados" :key="p.id" :value="String(p.id)">{{ p.nombre }}{{ programaExistenteGES(p) ? ' · Registrado' : '' }}</option>
                                            </select>
                                            <small v-if="!gesRegistroResultados.length">No hay coincidencias.</small>
                                            <small v-else>Selecciona una patología del catálogo. Solo se registrará el programa elegido.</small>
                                        </template>
                                        <span class="error">
                                            {{ formularioPrograma.errors.nombre }}
                                        </span>

                                    </div>

                                    <div class="campo">

                                        <label for="tipo-programa">
                                            Tipo de programa *
                                        </label>

                                        <select
                                            id="tipo-programa"
                                            v-model="formularioPrograma.tipo"
                                            @change="gesRegistroId = ''; formularioPrograma.nombre = ''; formularioPrograma.clearErrors()"
                                            required
                                        >
                                            <option value="GES">
                                                GES/AUGE
                                            </option>

                                            <option value="Cronico">
                                                Pacientes crónicos
                                            </option>
                                        </select>

                                        <span class="error">
                                            {{ formularioPrograma.errors.tipo }}
                                        </span>

                                    </div>

                                    <div class="campo">

                                        <label for="descripcion-programa">
                                            Descripción
                                        </label>

                                        <textarea
                                            id="descripcion-programa"
                                            v-model="formularioPrograma.descripcion"
                                            maxlength="1000"
                                            rows="4"
                                            placeholder="Describe el programa de salud..."
                                        ></textarea>

                                        <span class="error">
                                            {{ formularioPrograma.errors.descripcion }}
                                        </span>

                                    </div>

                                </div>

                                <div class="modal-pie">

                                    <button
                                        type="button"
                                        class="boton secundario"
                                        @click="solicitarCierre"
                                    >
                                        Cancelar
                                    </button>

                                    <button
                                        type="submit"
                                        class="boton principal"
                                        :disabled="formularioPrograma.processing"
                                    >
                                        {{
                                            formularioPrograma.processing
                                                ? 'Guardando...'
                                                : (formularioPrograma.tipo === 'GES' && programaExistenteGES(gesRegistroSeleccionado) ? 'Abrir programa' : 'Guardar programa')
                                        }}
                                    </button>

                                </div>

                            </form>
            </section>
</div>


            <!-- NAVEGACIÓN SUPERIOR -->


            <!-- BANNER PRINCIPAL -->


<!-- INDICADORES -->

            <div class="titulo-bloque">
                <div>
                    <h2>Resumen general</h2>
                    <p>Estado actual de los programas asistenciales.</p>
                </div>

                <span class="etiqueta-resumen">
                    <span class="punto-verde"></span>
                    Información del sistema
                </span>
            </div>

            <section class="programas-kpi-grid">
                <IndicadorModulo v-for="indicador in indicadores" :key="indicador.titulo" :titulo="indicador.titulo" :valor="indicador.valor" :descripcion="indicador.descripcion" :icono="iconos[indicador.icono]" :tipo="indicador.color === 'lavanda' ? 'primary' : 'neutral'" />
            </section>

            <!-- MENSAJES -->

            <AlertaModulo v-if="mensaje" tipo="success" :mensaje="mensaje" cerrable @cerrar="mensaje = ''" />
            <AlertaModulo v-if="mensajeError" tipo="danger" :mensaje="mensajeError" cerrable @cerrar="mensajeError = ''" />

            <!-- DIRECTORIO DE PROGRAMAS -->

            <div class="titulo-bloque directorio-titulo fc-panel-header">


        <div class="programa-identidad">
            <div class="programa-icono">
                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <path :d="iconos.documento" />
                </svg>
            </div>
            <div class="programa-texto">
                <h2>Directorio de programas</h2>

                    <p>
                        Consulta y administra las canastas
                        y los pacientes beneficiarios.
                    </p>
            </div>
        </div>


                <span class="contador">
                    {{ programasFiltrados.length }}
                    {{ programasFiltrados.length === 1
                        ? 'programa'
                        : 'programas' }}
                </span>

            </div>

            <!-- BUSCADOR Y FILTROS -->

            <FiltrosModulo v-model="busqueda" placeholder="Código, programa, paciente, RUT o medicamento..." :filtros-activos="!!(busqueda || filtroTipo || filtroEstado)" @limpiar="limpiarFiltros">
                <select v-model="filtroTipo" class="fc-input" aria-label="Tipo de programa">
                    <option value="">Todos los tipos</option><option value="GES">GES/AUGE</option><option value="Cronico">Pacientes crónicos</option>
                </select>
                <select v-model="filtroEstado" class="fc-input" aria-label="Estado">
                    <option value="">Todos los estados</option><option value="activo">Activos</option><option value="inactivo">Inactivos</option>
                </select>
            </FiltrosModulo>

            <!-- ESTADO VACÍO -->

            <section
                v-if="programasFiltrados.length === 0"
                class="estado-vacio"
            >

                <div class="vacio-icono">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path :d="iconos.documento" />
                    </svg>
                </div>

                <h3>
                    {{
                        programas.length === 0
                            ? 'Comienza registrando un programa'
                            : 'No se encontraron resultados'
                    }}
                </h3>

                <p v-if="programas.length === 0">
                    Registra tu primer programa de salud para
                    administrar sus medicamentos y beneficiarios.
                </p>

                <p v-else>
                    Prueba con otros términos de búsqueda
                    o modifica los filtros seleccionados.
                </p>

                <button
                    v-if="programas.length === 0"
                    class="boton principal"
                    @click="abrirRegistro"
                >
                    + Registrar programa
                </button>

                <button
                    v-else
                    class="boton secundario"
                    @click="limpiarFiltros"
                >
                    Limpiar filtros
                </button>

            </section>

            <!-- TARJETAS DE PROGRAMAS -->

            <section class="listado-programas">

                <article
                    v-for="programa in programasFiltrados"
                    :key="programa.id"
                    :id="'directorio-ges-' + programa.id"
                    class="tarjeta-programa fc-card"
                >

                    <div class="programa-superior">

                        <div class="programa-identidad">

                            <div class="programa-icono">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        :d="programa.tipo === 'GES'
                                            ? iconos.corazon
                                            : iconos.documento"
                                    />
                                </svg>
                            </div>

                            <div class="programa-texto">

                                <div class="insignias">
                                    <span class="insignia codigo-programa">
                                        {{ codigoPrograma(programa) }}
                                    </span>

                                    <span class="insignia tipo">
                                        {{
                                            programa.tipo === 'GES'
                                                ? 'GES/AUGE'
                                                : 'Programa crónico'
                                        }}
                                    </span>

                                    <EstadoModulo :texto="(programa.activo) ? 'Activo' : 'Inactivo'" :tipo="(programa.activo) ? 'success' : 'danger'" />

                                </div>

                                <h3>{{ programa.nombre }}</h3>

                                <p>
                                    {{
                                        programa.descripcion ||
                                        'Sin descripción registrada.'
                                    }}
                                </p>

                            </div>

                        </div>

                        <button
                            v-if="programa.activo"
                            class="boton secundario"
                            @click="abrirAsignacion(programa.id)"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                            >
                                <path :d="iconos.pacientes" />
                            </svg>

                            Incorporar paciente
                        </button>

                    </div>

                    <!-- RESUMEN DEL PROGRAMA -->

                    <div class="resumen-programa">

                        <div class="resumen-item">

                            <div class="resumen-icono lavanda">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                >
                                    <path :d="iconos.pacientes" />
                                </svg>
                            </div>

                            <div>
                                <span>Beneficiarios activos</span>

                                <strong>
                                    {{ beneficiariosActivos(programa) }}
                                </strong>
                            </div>

                        </div>

                        <div class="resumen-item">

                            <div class="resumen-icono lavanda">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                >
                                    <path :d="iconos.medicamento" />
                                </svg>
                            </div>

                            <div>
                                <span>Medicamentos habilitados</span>

                                <strong>
                                    {{ medicamentosActivos(programa) }}
                                </strong>
                            </div>

                        </div>

                    </div>

                    <!-- PESTAÑAS -->

                    <div class="pestanas">

                        <button
                            class="pestana"
                            :class="{
                                seleccionada:
                                    pestanaActual(programa.id) === 'canasta'
                            }"
                            :aria-pressed="pestanaActual(programa.id) === 'canasta'"
                            @click="cambiarPestana(programa.id, 'canasta')"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                            >
                                <path :d="iconos.medicamento" />
                            </svg>

                            Canasta de medicamentos

                            <span class="numero-pestana">
                                {{ programa.medicamentos?.length || 0 }}
                            </span>
                        </button>

                        <button
                            class="pestana"
                            :class="{
                                seleccionada:
                                    pestanaActual(programa.id) === 'pacientes'
                            }"
                            :aria-pressed="pestanaActual(programa.id) === 'pacientes'"
                            @click="cambiarPestana(programa.id, 'pacientes')"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                            >
                                <path :d="iconos.pacientes" />
                            </svg>

                            Beneficiarios

                            <span class="numero-pestana">
                                {{ programa.pacientes?.length || 0 }}
                            </span>
                        </button>

                    </div>

                    <!-- CONTENIDO CANASTAS -->

                    <div
                        v-if="pestanaActual(programa.id) === 'canasta'"
                        class="contenido-pestana"
                    >

                        <div class="seccion-encabezado fc-panel-header">


        <div class="programa-identidad">
            <div class="programa-icono">
                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <path :d="iconos.medicamento" />
                </svg>
            </div>
            <div class="programa-texto">
                <h4>Canasta de medicamentos</h4>

                                <p>
                                    Configuración de cuotas,
                                    períodos y cobertura.
                                </p>
            </div>
        </div>


                            <button
                                v-if="programa.activo"
                                class="boton principal"
                                @click="abrirCanasta(programa)"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                >
                                    <path :d="iconos.agregar" />
                                </svg>

                                Agregar medicamento
                            </button>

                        </div>

                        <div
                            v-if="!programa.medicamentos?.length"
                            class="vacio-interno"
                        >
                            <div class="vacio-icono pequeno-icono">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                >
                                    <path :d="iconos.medicamento" />
                                </svg>
                            </div>

                            <strong>Canasta sin medicamentos</strong>

                            <p>
                                Todavía no existen medicamentos
                                asociados a este programa.
                            </p>
                        </div>

                        <TablaModulo v-else etiqueta="Registros del programa" ancho-minimo="760px">

                                <thead>
                                    <tr>
                                        <th>Medicamento</th>
                                        <th>Cuota máxima</th>
                                        <th>Período</th>
                                        <th>Cobertura</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <tr
                                        v-for="medicamento in programa.medicamentos"
                                        :key="medicamento.id"
                                    >

                                        <td>
                                            <div class="celda-identidad">

                                                <div class="celda-icono">
                                                    <svg
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="1.6"
                                                    >
                                                        <path :d="iconos.medicamento" />
                                                    </svg>
                                                </div>

                                                <div>
                                                    <strong>
                                                        {{ medicamento.nombre }}
                                                    </strong>

                                                    <small>
                                                        {{ textoPresentacion(medicamento) }}
                                                    </small>

                                                    <small>
                                                        {{ medicamento.codigo }}
                                                    </small>

                                                    <small
                                                        v-if="!medicamento.activo"
                                                        class="texto-error"
                                                    >
                                                        Desactivado en catálogo
                                                    </small>
                                                </div>

                                            </div>
                                        </td>

                                        <td>
                                            <strong>
                                                {{ medicamento.pivot.cantidad_maxima }}
                                            </strong>

                                            <small>Unidades</small>
                                        </td>

                                        <td>
                                            {{ medicamento.pivot.periodo_dias }}
                                            días
                                        </td>

                                        <td>
                                            <span class="cobertura">
                                                {{
                                                    formatearCobertura(
                                                        medicamento.pivot.cobertura
                                                    )
                                                }}
                                            </span>
                                        </td>

                                        <td>
                                            <EstadoModulo :texto="(medicamento.pivot.activo && medicamento.activo && programa.activo) ? 'Activo' : 'Inactivo'" :tipo="(medicamento.pivot.activo && medicamento.activo && programa.activo) ? 'success' : 'danger'" />
                                        </td>

                                        <td>

                                            <div class="acciones-tabla">

                                                <button
                                                    class="boton-icono editar"
                                                    title="Editar medicamento"
                                                    aria-label="Editar medicamento"
                                                    :disabled="!programa.activo"
                                                    @click="editarCanasta(
                                                        programa,
                                                        medicamento
                                                    )"
                                                >
                                                    <svg
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="1.8"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                    >
                                                        <path :d="iconos.editar" />
                                                    </svg>
                                                </button>

                                                <button
                                                    class="boton-icono"
                                                    :class="medicamento.pivot.activo
                                                        ? 'desactivar'
                                                        : 'activar'"
                                                    :title="medicamento.pivot.activo
                                                        ? 'Desactivar'
                                                        : 'Activar'"
                                                    :aria-label="medicamento.pivot.activo
                                                        ? 'Desactivar medicamento'
                                                        : 'Activar medicamento'"
                                                    :disabled="cambiandoEstado ||
                                                        (!medicamento.pivot.activo &&
                                                        (!medicamento.activo ||
                                                        !programa.activo))"
                                                    @click="cambiarEstadoMedicamento(
                                                        programa,
                                                        medicamento
                                                    )"
                                                >
                                                    <svg
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="1.8"
                                                        stroke-linecap="round"
                                                    >
                                                        <path :d="iconos.estado" />
                                                    </svg>
                                                </button>

                                            </div>

                                        </td>

                                    </tr>

                                </tbody>

                            </TablaModulo>

                    </div>

                    <!-- CONTENIDO BENEFICIARIOS -->

                    <div v-else class="contenido-pestana">

                        <div class="seccion-encabezado fc-panel-header">


        <div class="programa-identidad">
            <div class="programa-icono">
                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <path :d="iconos.pacientes" />
                </svg>
            </div>
            <div class="programa-texto">
                <h4>Pacientes beneficiarios</h4>

                                <p>
                                    Participación de pacientes
                                    en el programa de salud.
                                </p>
            </div>
        </div>


                            <button
                                v-if="programa.activo"
                                class="boton principal"
                                @click="abrirAsignacion(programa.id)"
                            >
                                + Incorporar paciente
                            </button>

                        </div>

                        <div
                            v-if="!programa.pacientes?.length"
                            class="vacio-interno"
                        >
                            <div class="vacio-icono pequeno-icono">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    stroke-linecap="round"
                                >
                                    <path :d="iconos.pacientes" />
                                </svg>
                            </div>

                            <strong>Sin beneficiarios registrados</strong>

                            <p>
                                Incorpora pacientes para asociarlos
                                a este programa de salud.
                            </p>
                        </div>

                        <TablaModulo v-else etiqueta="Registros del programa" ancho-minimo="760px">

                                <thead>
                                    <tr>
                                        <th>Paciente</th>
                                        <th>RUT</th>
                                        <th>Fecha de ingreso</th>
                                        <th>Participación</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <tr
                                        v-for="paciente in programa.pacientes"
                                        :key="paciente.id"
                                    >

                                        <td>
                                            <div class="celda-identidad">

                                                <div class="avatar-paciente">
                                                    {{ inicialesPaciente(paciente) }}
                                                </div>

                                                <div>
                                                    <strong>
                                                        {{ paciente.nombres }}
                                                        {{ paciente.apellidos }}
                                                    </strong>

                                                    <small
                                                        v-if="!paciente.activo"
                                                        class="texto-error"
                                                    >
                                                        Paciente desactivado
                                                    </small>
                                                </div>

                                            </div>
                                        </td>

                                        <td>
                                            {{ paciente.rut || 'Sin RUT' }}
                                        </td>

                                        <td>
                                            {{
                                                formatearFecha(
                                                    paciente.pivot.fecha_ingreso
                                                )
                                            }}
                                        </td>

                                        <td>
                                            <EstadoModulo :texto="(paciente.pivot.estado === 'Activo' && paciente.activo && programa.activo) ? 'Activo' : 'Inactivo'" :tipo="(paciente.pivot.estado === 'Activo' && paciente.activo && programa.activo) ? 'success' : 'danger'" />
                                        </td>

                                        <td>
                                            <button
                                                class="boton pequeno"
                                                :class="paciente.pivot.estado === 'Activo'
                                                    ? 'desactivar'
                                                    : 'activar'"
                                                :disabled="cambiandoEstado ||
                                                    (paciente.pivot.estado !== 'Activo' &&
                                                    (!paciente.activo ||
                                                    !programa.activo))"
                                                @click="cambiarEstadoPaciente(
                                                    programa,
                                                    paciente
                                                )"
                                            >
                                                {{
                                                    paciente.pivot.estado === 'Activo'
                                                        ? 'Desactivar'
                                                        : 'Activar'
                                                }}
                                            </button>
                                        </td>

                                    </tr>

                                </tbody>

                            </TablaModulo>

                    </div>

                </article>

            </section>

            <!-- MODALES -->

            <Teleport to="body">

                <Transition name="modal">

                    <div
                        v-if="modal && modal !== 'programa'"
                        class="modal-fondo"
                        data-entorno="cesfam"
                        @click.self="solicitarCierre"
                        @keydown.esc="solicitarCierre"
                    >

                        <section
                            class="modal-panel"
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="modal-titulo"
                        >

                            <!-- Encabezado -->

                            <div class="modal-encabezado">

                                <div class="modal-identidad">

                                    <div class="modal-icono">

                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.7"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <path
                                                :d="modal === 'programa'
                                                    ? iconos.documento
                                                    : modal === 'paciente'
                                                        ? iconos.pacientes
                                                        : iconos.medicamento"
                                            />
                                        </svg>

                                    </div>

                                    <div>

                                        <h2 id="modal-titulo">
                                            {{
                                                modal === 'programa'
                                                    ? 'Nuevo programa'
                                                    : modal === 'paciente'
                                                        ? 'Incorporar paciente'
                                                        : modoEdicion
                                                            ? 'Editar medicamento'
                                                            : 'Agregar medicamento'
                                            }}
                                        </h2>

                                        <p>Farmacia Asistencial · CESFAM</p>

                                    </div>

                                </div>

                                <button
                                    class="cerrar-modal"
                                    aria-label="Cerrar"
                                    @click="solicitarCierre"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                    >
                                        <path :d="iconos.cerrar" />
                                    </svg>
                                </button>

                            </div>

                            <!-- FORMULARIO PROGRAMA -->


                            <!-- FORMULARIO PACIENTE -->

                            <form
                                v-if="modal === 'paciente'"
                                @submit.prevent="asignarPaciente"
                            >

                                <div class="modal-cuerpo">

                                    <div class="campo">

                                        <label for="paciente">
                                            Paciente *
                                        </label>

                                        <select
                                            id="paciente"
                                            v-model="formularioAsignacion.paciente_id"
                                            required
                                        >
                                            <option value="" disabled>
                                                Selecciona un paciente
                                            </option>

                                            <option
                                                v-for="paciente in pacientesDisponibles"
                                                :key="paciente.id"
                                                :value="paciente.id"
                                            >
                                                {{ paciente.nombres }}
                                                {{ paciente.apellidos }}
                                                — {{ paciente.rut }}
                                            </option>
                                        </select>

                                        <span class="error">
                                            {{ formularioAsignacion.errors.paciente_id }}
                                        </span>

                                    </div>

                                    <div class="campo">

                                        <label for="programa-asignacion">
                                            Programa de salud *
                                        </label>

                                        <button id="programa-asignacion" type="button"
                                            class="ges-selector" :aria-expanded="selectorAsignacionAbierto"
                                            @click="selectorAsignacionAbierto = !selectorAsignacionAbierto; busquedaAsignacion = ''">
                                            <span>{{ programasActivos.find(p => String(p.id) === String(formularioAsignacion.programa_id))?.nombre || 'Selecciona un programa de salud' }}</span>
                                            <span aria-hidden="true">⌄</span>
                                        </button>
                                        <div v-if="selectorAsignacionAbierto" class="ges-selector-opciones" @keydown.esc="selectorAsignacionAbierto = false">
                                            <input v-model="busquedaAsignacion" type="search" class="fc-input"
                                                placeholder="Buscar por nombre o código..." aria-label="Buscar programa" autocomplete="off" />
                                            <button v-for="programa in programasAsignacionFiltrados" :key="programa.id" type="button"
                                                class="ges-selector-opcion"
                                                @click="formularioAsignacion.programa_id = programa.id; validarPacienteAsignacion(); selectorAsignacionAbierto = false">
                                                {{ programa.nombre }} — {{ programa.tipo }}
                                            </button>
                                            <small v-if="!programasAsignacionFiltrados.length">No se encontraron programas.</small>
                                        </div>
                                        <small v-if="!programasActivos.length">Registra primero un programa de salud.</small>

                                        <span class="error">
                                            {{ formularioAsignacion.errors.programa_id }}
                                        </span>

                                    </div>

                                    <div class="campo">

                                        <label for="fecha-ingreso">
                                            Fecha de ingreso *
                                        </label>

                                        <input
                                            id="fecha-ingreso"
                                            v-model="formularioAsignacion.fecha_ingreso"
                                            type="date"
                                            :max="fechaLocal"
                                            required
                                        />

                                        <span class="error">
                                            {{ formularioAsignacion.errors.fecha_ingreso }}
                                        </span>

                                    </div>

                                    <div
                                        v-if="!pacientesDisponibles.length ||
                                            !programasActivos.length"
                                        class="aviso"
                                    >
                                        Debes contar con pacientes
                                        y programas activos para
                                        registrar una incorporación.
                                    </div>

                                </div>

                                <div class="modal-pie">

                                    <button
                                        type="button"
                                        class="boton secundario"
                                        @click="solicitarCierre"
                                    >
                                        Cancelar
                                    </button>

                                    <button
                                        type="submit"
                                        class="boton principal"
                                        :disabled="formularioAsignacion.processing ||
                                            !pacientesDisponibles.length ||
                                            !programasActivos.length"
                                    >
                                        {{
                                            formularioAsignacion.processing
                                                ? 'Guardando...'
                                                : 'Incorporar paciente'
                                        }}
                                    </button>

                                </div>

                            </form>

                            <!-- FORMULARIO CANASTA -->

                            <form
                                v-else
                                @submit.prevent="guardarCanasta"
                            >

                                <div class="modal-cuerpo">

                                    <div class="programa-seleccionado">

                                        <span>Programa de salud</span>

                                        <strong>
                                            {{ programaSeleccionado?.nombre }}
                                        </strong>

                                    </div>

                                    <div class="campo">

                                        <label for="medicamento-canasta">
                                            Medicamento *
                                        </label>

                                        <input
                                            v-if="modoEdicion"
                                            id="medicamento-canasta"
                                            :value="`${medicamentoSeleccionado?.nombre || ''} · ${textoPresentacion(medicamentoSeleccionado)}`"
                                            readonly
                                        />

                                        <select
                                            v-else
                                            id="medicamento-canasta"
                                            v-model="formularioCanasta.medicamento_id"
                                            required
                                        >
                                            <option value="" disabled>
                                                Selecciona un medicamento
                                            </option>

                                            <option
                                                v-for="medicamento in medicamentosDisponibles"
                                                :key="medicamento.id"
                                                :value="medicamento.id"
                                            >
                                                {{ medicamento.nombre }} · {{ textoPresentacion(medicamento) }}
                                                — {{ medicamento.codigo }}
                                            </option>
                                        </select>

                                        <span
                                            v-if="!modoEdicion &&
                                                !medicamentosDisponibles.length"
                                            class="ayuda"
                                        >
                                            No hay medicamentos activos
                                            disponibles para incorporar.
                                        </span>

                                        <span class="error">
                                            {{ formularioCanasta.errors.medicamento_id }}
                                        </span>

                                    </div>

                                    <div class="campos-dobles">

                                        <div class="campo">

                                            <label for="cuota">
                                                Cuota máxima *
                                            </label>

                                            <input
                                                id="cuota"
                                                v-model.number="formularioCanasta.cantidad_maxima"
                                                type="number"
                                                min="1"
                                                step="1"
                                                placeholder="Unidades"
                                                required
                                            />

                                            <span class="error">
                                                {{ formularioCanasta.errors.cantidad_maxima }}
                                            </span>

                                        </div>

                                        <div class="campo">

                                            <label for="periodo">
                                                Período en días *
                                            </label>

                                            <input
                                                id="periodo"
                                                v-model.number="formularioCanasta.periodo_dias"
                                                type="number"
                                                min="1"
                                                step="1"
                                                required
                                            />

                                            <span class="error">
                                                {{ formularioCanasta.errors.periodo_dias }}
                                            </span>

                                        </div>

                                    </div>

                                    <div class="campo">

                                        <label for="cobertura">
                                            Cobertura (%) *
                                        </label>

                                        <input
                                            id="cobertura"
                                            v-model.number="formularioCanasta.cobertura"
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            required
                                        />

                                        <span class="ayuda">
                                            Parámetro de cobertura académica.
                                            No genera cobros al paciente.
                                        </span>

                                        <span class="error">
                                            {{ formularioCanasta.errors.cobertura }}
                                        </span>

                                    </div>

                                    <div class="aviso">

                                        <strong>
                                            Información académica
                                        </strong>

                                        <p>
                                            Las cuotas y coberturas
                                            corresponden a parámetros de
                                            simulación y no constituyen
                                            indicaciones médicas.
                                        </p>

                                    </div>

                                </div>

                                <div class="modal-pie">

                                    <button
                                        type="button"
                                        class="boton secundario"
                                        @click="solicitarCierre"
                                    >
                                        Cancelar
                                    </button>

                                    <button
                                        type="submit"
                                        class="boton principal"
                                        :disabled="formularioCanasta.processing ||
                                            (!modoEdicion &&
                                            !medicamentosDisponibles.length)"
                                    >
                                        {{
                                            formularioCanasta.processing
                                                ? 'Guardando...'
                                                : modoEdicion
                                                    ? 'Guardar cambios'
                                                    : 'Agregar medicamento'
                                        }}
                                    </button>

                                </div>

                            </form>

                            <div class="modal-nota">
                                Uso académico · INACAP
                                <br />
                                Sistema de simulación · Sin validez legal
                            </div>

                        </section>

                    </div>

                </Transition>

            </Teleport>

        </div>
    </FarmaLayout>
</template>

<style scoped>
.programas-kpi-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; margin-bottom:24px; }
@media(max-width:1000px){.programas-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:540px){.programas-kpi-grid{grid-template-columns:1fr;}}
* {
    box-sizing: border-box;
}

.pagina-programas,
.modal-fondo {
    --salud-primary: #665579;
    --salud-hover: #51435f;
    --salud-light: #e3d5f5;
    --salud-background: #f8f7fc;
    --salud-border: #e6e0ef;
    --salud-text: #333344;
    --salud-muted: #777181;

    font-family: var(--fc-font);
    color: var(--salud-text);
}

.pagina-programas {
    width: 100%;
    min-width: 0;
    padding-bottom: 90px;
}

button,
input,
select,
textarea {
    font-family: inherit;
}

button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

button:focus-visible,
a:focus-visible {
    outline: 3px solid #b9a2d9;
    outline-offset: 3px;
}

/* NAVEGACIÓN */

.navegacion-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.boton-volver {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 12px;
    border: 1px solid var(--salud-border);
    border-radius: 8px;
    background: #ffffff;
    color: var(--salud-primary);
    text-decoration: none;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    transition: all .2s ease;
}

.boton-volver:hover {
    background: var(--salud-light);
    border-color: #d2bfea;
    transform: translateX(-2px);
}

.boton-volver svg,
.fecha-actual svg {
    width: 15px;
    height: 15px;
}

.fecha-actual {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--salud-muted);
    text-transform: capitalize;
}

/* BANNER */

.banner {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 245px;
    padding: 34px 38px;
    background: linear-gradient(
        115deg,
        #e3d5f5 0%,
        #ede4f8 60%,
        #f4effb 100%
    );
    border: 1px solid #ddd0ed;
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 30px;
    box-shadow: 0 6px 24px #6655790a;
}

.banner-contenido {
    position: relative;
    z-index: 2;
    max-width: 680px;
}

.banner-etiqueta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #ffffff80;
    color: #665579;
    padding: 7px 11px;
    border: 1px solid #ffffff90;
    border-radius: 7px;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 700;
    letter-spacing: .9px;
}

.punto {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #8e75ae;
}

.banner h1 {
    font-size: clamp(26px, 3vw, 36px);
    font-weight: 800;
    color: #333344;
    letter-spacing: -1.1px;
    line-height: 1.2;
    margin: 17px 0 12px;
}

.banner p {
    max-width: 570px;
    font-size: calc(14px * var(--fc-font-scale, 1));
    line-height: 1.8;
    color: #665579;
    margin: 0;
}

.banner-acciones {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 24px;
}

.banner-ilustracion {
    position: relative;
    flex: 0 0 230px;
    color: #a18bbd;
    z-index: 1;
}

.banner-ilustracion svg {
    width: 100%;
    display: block;
}

.circulo-decorativo {
    position: absolute;
    border: 1px solid #ffffff65;
    border-radius: 50%;
    pointer-events: none;
}

.circulo-uno {
    width: 360px;
    height: 360px;
    right: -70px;
    top: -180px;
}

.circulo-dos {
    width: 290px;
    height: 290px;
    right: 80px;
    bottom: -240px;
}

/* BOTONES */

.boton {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 16px;
    border: 1px solid transparent;
    border-radius: 9px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: all .2s ease;
}

.boton svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
}

.principal {
    background: var(--salud-primary);
    color: #ffffff;
    box-shadow: 0 3px 8px #66557918;
}

.principal:hover:not(:disabled) {
    background: var(--salud-hover);
    transform: translateY(-1px);
}

.blanco {
    background: #ffffff;
    color: var(--salud-primary);
    border-color: #ddd0ed;
}

.blanco:hover:not(:disabled) {
    background: #f8f7fc;
}

.secundario {
    background: #f0e8f9;
    color: var(--salud-primary);
    border-color: #e0d3ef;
}

.secundario:hover:not(:disabled) {
    background: var(--salud-light);
}

.limpiar {
    background: #ffffff;
    color: var(--salud-muted);
    border-color: var(--salud-border);
}

.limpiar:hover {
    background: var(--salud-background);
    color: var(--salud-primary);
}

/* TÍTULOS */

.titulo-bloque {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 17px;
}

.titulo-bloque h2 {
    font-size: calc(19px * var(--fc-font-scale, 1));
    font-weight: 750;
    color: var(--salud-text);
    letter-spacing: -.4px;
    margin: 0 0 5px;
}

.titulo-bloque p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--salud-muted);
    margin: 0;
    line-height: 1.6;
}

.etiqueta-resumen {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--salud-muted);
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.punto-verde {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #22a06b;
}

/* INDICADORES */

.indicadores {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.tarjeta-indicador {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    min-width: 0;
    background: #ffffff;
    padding: 22px 18px;
    border: 1px solid var(--salud-border);
    border-radius: 15px;
    box-shadow: 0 3px 15px #33334406;
    transition: all .2s ease;
}

.tarjeta-indicador:hover {
    transform: translateY(-3px);
    border-color: #d2bfea;
    box-shadow: 0 8px 22px #6655790c;
}

.indicador-icono {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.indicador-icono svg {
    width: 25px;
    height: 25px;
}

.lavanda {
    background: #eee4fa;
    color: #8062a5;
}

.azul {
    background: #e4efff;
    color: #3970bc;
}

.verde {
    background: #e0f5eb;
    color: #20835a;
}

.ambar {
    background: #fff3dc;
    color: #b47a26;
}

.indicador-informacion {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}

.indicador-titulo {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #6e6879;
    font-weight: 600;
}

.indicador-informacion strong {
    font-size: calc(30px * var(--fc-font-scale, 1));
    font-weight: 750;
    color: var(--salud-text);
    line-height: 1.2;
}

.indicador-descripcion {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #918b9b;
}

/* FILTROS */

.contador {
    padding: 7px 12px;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 600;
    white-space: nowrap;
    background:#FFFFFF;
    color:var(--salud-primary);
    border-radius:9px;
}

.panel-filtros {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto;
    gap: 16px;
    align-items: end;
    background: #ffffff;
    border: 1px solid var(--salud-border);
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 24px;
    box-shadow: 0 3px 15px #33334404;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
}

.campo label {
    color: var(--salud-text);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 650;
}

.campo input,
.campo select,
.campo textarea {
    width: 100%;
    min-width: 0;
    padding: 11px 12px;
    background: #ffffff;
    border: 1px solid var(--salud-border);
    color: var(--salud-text);
    font-size: calc(13px * var(--fc-font-scale, 1));
    transition: all .2s ease;
    border-radius:14px !important;
}

.campo input,
.campo select {
    min-height: 42px;
}

.campo textarea {
    resize: vertical;
}

.campo input::placeholder,
.campo textarea::placeholder {
    color: #aaa3b3;
}

.campo input:focus,
.campo select:focus,
.campo textarea:focus {
    outline: none;
    border-color: #a58abb;
    box-shadow: 0 0 0 3px #e3d5f580;
}

.campo input[readonly] {
    background: #f8f7fc;
}

.input-icono {
    position: relative;
}

.input-icono svg {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    width: 17px;
    height: 17px;
    color: #9b8bad;
    pointer-events: none;
}

.input-icono input {
    padding-left: 39px;
}

/* TARJETAS DE PROGRAMAS */

.listado-programas {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.tarjeta-programa {
    min-width: 0;
    border: 1px solid var(--salud-border);
    background:#FFFFFF;
    border-radius:18px;
    padding:0;
    box-shadow:none;
    overflow:hidden;
}

.programa-superior {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.programa-identidad {
    display: flex;
    min-width: 0;
    align-items:center;
    gap:14px;
}

.programa-icono {
    flex-shrink: 0;
    display: grid;
    place-items: center;
}

.programa-texto {
    min-width: 0;
    overflow-wrap: anywhere;
}

.programa-texto h3 {
    letter-spacing: -.4px;
}

.programa-texto p {
    line-height: 1.6;
    margin: 0;
    color:#374151;
    font-size:13px;
}

.insignias {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.insignia {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 9px;
    border-radius: 6px;
    font-size: calc(10px * var(--fc-font-scale, 1));
    font-weight: 650;
    white-space: nowrap;
}

.tipo { background:#FFFFFF; color:var(--salud-primary);
}

.activo {
    background: #e1f5e9;
    color: #228252;
}

.inactivo {
    background: #fce7e9;
    color: #b74c58;
}

.estado-punto {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

/* RESUMEN */

.resumen-programa {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

.resumen-icono {
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.resumen-icono svg {
    width: 22px;
    height: 22px;
}

.resumen-item > div:last-child {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.resumen-item span { font-size:13px; color:#374151;
}

.resumen-item strong { font-size:28px; font-weight:800; color:#111827;
}

/* PESTAÑAS */

.pestanas {
    display: flex;
    align-items: center;
    gap: 22px;
    border-bottom: 1px solid var(--salud-border);
    overflow-x: auto;
}

.pestana {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: transparent;
    border: none;
    border-bottom: 3px solid transparent;
    padding: 15px 4px;
    color: var(--salud-muted);
    font-size: calc(13px * var(--fc-font-scale, 1));
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: all .2s ease;
}

.pestana svg {
    width: 18px;
    height: 18px;
}

.pestana:hover {
    color: var(--salud-primary);
}

.pestana.seleccionada {
    color: var(--salud-primary);
    border-bottom-color: #8e75ae;
}

.numero-pestana {
    padding: 3px 7px;
    background: #f0edf4;
    color: var(--salud-muted);
    border-radius: 6px;
    font-size: calc(10px * var(--fc-font-scale, 1));
}

.seleccionada .numero-pestana {
    background: var(--salud-light);
    color: var(--salud-primary);
}

.seccion-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    background:var(--salud-light);
    border-radius:14px 14px 0 0;
    padding:18px 20px;
    margin-bottom:0;
    flex-wrap:wrap;
}

.seccion-encabezado h4 {
    margin: 0 0 5px;
    font-size:17px;
    font-weight:800;
    color:#111827;
}

.seccion-encabezado p {
    margin: 0;
    font-size:13px;
    color:#374151;
}

/* TABLAS */

.tabla-contenedor {
    width: 100%;
    overflow-x: auto;
    border: 1px solid var(--salud-border);
    border-radius: 11px;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

th {
    padding: 13px 15px;
    background: #f4f0f9;
    color: #756587;
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 650;
    white-space: nowrap;
    border-bottom: 1px solid var(--salud-border);
}

td {
    padding: 16px 15px;
    color: #625c6c;
    border-bottom: 1px solid #f0edf4;
    vertical-align: middle;
}

tbody tr:last-child td {
    border-bottom: none;
}

tbody tr:hover {
    background: #fbf9fd;
}

td strong {
    color: var(--salud-text);
    font-size: calc(12px * var(--fc-font-scale, 1));
    font-weight: 650;
}

td small {
    display: block;
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: var(--salud-muted);
    margin-top: 4px;
}

.celda-identidad {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 175px;
}

.celda-icono,
.avatar-paciente {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    display: grid;
    place-items: center;
    background: #f0e8fa;
    color: var(--salud-primary);
    flex-shrink: 0;
}

.celda-icono svg {
    width: 19px;
    height: 19px;
}

.avatar-paciente {
    font-size: calc(11px * var(--fc-font-scale, 1));
    font-weight: 700;
    border-radius: 50%;
}

.cobertura {
    display: inline-block;
    padding: 6px 9px;
    background: #eee4fa;
    color: #665579;
    border-radius: 6px;
    font-weight: 650;
    white-space: nowrap;
}

.acciones-tabla {
    display: flex;
    align-items: center;
    gap: 7px;
}

.boton-icono {
    display: grid;
    place-items: center;
    width: 33px;
    height: 33px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all .2s ease;
}

.boton-icono svg {
    width: 16px;
    height: 16px;
}

.boton-icono:hover:not(:disabled) {
    transform: translateY(-2px);
    filter: brightness(.96);
}

.editar {
    background: #eee4fa;
    color: #795c9b;
}

.desactivar {
    background: #fce8eb;
    color: #bd5363;
}

.activar {
    background: #e1f5e9;
    color: #228252;
}

.pequeno {
    padding: 7px 11px;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

/* ESTADOS VACÍOS */

.estado-vacio {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 55px 25px;
    background: #ffffff;
    border: 1px solid var(--salud-border);
    border-radius: 16px;
}

.vacio-icono {
    display: grid;
    place-items: center;
    width: 70px;
    height: 70px;
    border-radius: 20px;
    background: #eee4fa;
    color: #9b81b9;
    margin-bottom: 18px;
}

.vacio-icono svg {
    width: 34px;
    height: 34px;
}

.estado-vacio h3 {
    color: var(--salud-text);
    font-size: calc(17px * var(--fc-font-scale, 1));
    font-weight: 700;
    margin: 0 0 8px;
}

.estado-vacio p {
    max-width: 410px;
    font-size: calc(13px * var(--fc-font-scale, 1));
    line-height: 1.7;
    color: var(--salud-muted);
    margin: 0 0 22px;
}

.vacio-interno {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.pequeno-icono {
    width: 47px;
    height: 47px;
    border-radius: 12px;
    margin-bottom: 12px;
}

.pequeno-icono svg {
    width: 24px;
    height: 24px;
}

.vacio-interno strong {
    font-size: calc(13px * var(--fc-font-scale, 1));
    color: var(--salud-text);
    font-weight: 650;
}

.vacio-interno p {
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: var(--salud-muted);
    line-height: 1.6;
    margin: 7px 0 0;
}

/* NOTIFICACIONES */

.notificacion {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 18px;
    border-radius: 11px;
    margin-bottom: 22px;
    font-size: calc(13px * var(--fc-font-scale, 1));
}

.notificacion > svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.notificacion > span {
    flex: 1;
}

.exito {
    background: #e9f8ef;
    color: #217a4e;
    border: 1px solid #ccebd9;
}

.error-notificacion {
    background: #fef0f1;
    color: #b74c58;
    border: 1px solid #f6d0d5;
}

.cerrar-notificacion {
    border: none;
    background: transparent;
    color: inherit;
    font-size: calc(22px * var(--fc-font-scale, 1));
    cursor: pointer;
}

/* MODALES */

.modal-fondo {
    position: fixed;
    inset: 0;
    z-index: 2000;
    background: #29243e85;
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-panel {
    width: 100%;
    max-width: 580px;
    max-height: 92vh;
    overflow-y: auto;
    background: #ffffff;
    border: 1px solid #e6e0ef;
    border-radius: 20px;
    box-shadow: 0 25px 80px #29243e30;
}

.modal-encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 24px;
    background:var(--fc-light) !important;
    background-image:none !important;
    border-radius:17px 17px 0 0 !important;
    color:#111827 !important;
    border-bottom:1px solid var(--fc-border) !important;
}

.modal-identidad {
    display: flex;
    align-items: center;
    gap: 13px;
}

.modal-icono {
    display: grid;
    place-items: center;
    width: 45px;
    height: 45px;
    background: #ffffff85;
    color: #8062a5;
    border-radius: 12px;
    flex-shrink: 0;
}

.modal-icono svg {
    width: 24px;
    height: 24px;
}

.modal-encabezado h2 {
    font-size: calc(19px * var(--fc-font-scale, 1));
    margin: 0 0 5px;
    color:#111827 !important;
    font-weight:800 !important;
    text-transform:none !important;
}

.modal-encabezado p {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #806d94;
    margin: 0;
}

.cerrar-modal {
    width: 33px;
    height: 33px;
    display: grid;
    place-items: center;
    background: #ffffff80;
    color: #665579;
    border: 1px solid #ffffff;
    border-radius: 8px;
    cursor: pointer;
}

.cerrar-modal svg {
    width: 18px;
    height: 18px;
}

.modal-cuerpo {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 26px;
}

.modal-pie {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 18px 26px;
    border-top: 1px solid #eee9f4;
    background: #fcfbfe;
}

.modal-nota {
    padding: 0 26px 16px;
    text-align: right;
    background: #fcfbfe;
    color: #918b9b;
    font-size: calc(10px * var(--fc-font-scale, 1));
    line-height: 1.6;
}

.campos-dobles {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.programa-seleccionado {
    display: flex;
    flex-direction: column;
    gap: 7px;
    background: #f1eafa;
    border: 1px solid #e3d5f5;
    border-radius: 10px;
    padding: 15px;
}

.programa-seleccionado span {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #806d94;
}

.programa-seleccionado strong {
    font-size: calc(14px * var(--fc-font-scale, 1));
    color: #333344;
}

.aviso {
    background: #f8f7fc;
    border: 1px solid #e6e0ef;
    border-left: 3px solid #a18bbd;
    border-radius: 8px;
    padding: 14px;
    font-size: calc(12px * var(--fc-font-scale, 1));
    color: #777181;
    line-height: 1.7;
}

.aviso strong {
    color: #665579;
    font-size: calc(12px * var(--fc-font-scale, 1));
}

.aviso p {
    margin: 5px 0 0;
}

.ayuda {
    font-size: calc(11px * var(--fc-font-scale, 1));
    color: #918b9b;
    line-height: 1.6;
}

.error,
.texto-error {
    color: #bd5363 !important;
    font-size: calc(11px * var(--fc-font-scale, 1));
}

.error:empty {
    display: none;
}

/* ANIMACIONES */

.modal-enter-active,
.modal-leave-active {
    transition: opacity .2s ease;
}

.modal-enter-active .modal-panel,
.modal-leave-active .modal-panel {
    transition: transform .2s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from .modal-panel,
.modal-leave-to .modal-panel {
    transform: translateY(15px) scale(.98);
}

/* RESPONSIVE */

@media (max-width: 1300px) {
    .indicadores {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .panel-filtros {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 950px) {
    .banner {
        padding: 28px;
    }

    .banner-ilustracion {
        flex-basis: 170px;
    }

    .programa-superior {
        flex-wrap: wrap;
    }

    .seccion-encabezado {
        flex-wrap: wrap;
    }
}

@media (max-width: 700px) {
    .banner {
        min-height: auto;
        padding: 25px;
    }

    .banner-ilustracion {
        display: none;
    }

    .indicadores {
        gap: 12px;
    }

    .tarjeta-indicador {
        padding: 17px;
    }

    .etiqueta-resumen {
        display: none;
    }

    .panel-filtros {
        grid-template-columns: 1fr;
    }

    .programa-superior {
        padding: 18px;
    }

    .resumen-programa {
        padding: 0 18px 18px;
    }

    .pestanas {
        padding: 0 18px;
        gap: 15px;
    }

    .contenido-pestana {
        padding: 18px;
    }
}

@media (max-width: 480px) {
    .indicadores,
    .resumen-programa,
    .campos-dobles {
        grid-template-columns: 1fr;
    }

    .banner-acciones {
        flex-direction: column;
    }

    .banner-acciones .boton {
        width: 100%;
    }

    .titulo-bloque {
        align-items: flex-start;
    }

    .programa-icono {
        width: 44px;
        height: 44px;
    }

    .programa-icono svg {
        width: 23px;
        height: 23px;
    }

    .programa-texto h3 {
        font-size: calc(17px * var(--fc-font-scale, 1));
    }

    .programa-superior > .boton {
        width: 100%;
    }

    .modal-fondo {
        padding: 12px;
    }

    .modal-cuerpo,
    .modal-encabezado,
    .modal-pie {
        padding: 18px;
        background:var(--fc-light) !important;
        background-image:none !important;
        border-radius:17px 17px 0 0 !important;
        color:#111827 !important;
        border-bottom:1px solid var(--fc-border) !important;
    }

    .modal-pie .boton {
        flex: 1;
    }

    .modal-encabezado h2 {
        font-size: calc(16px * var(--fc-font-scale, 1));
        color:#111827 !important;
        font-weight:800 !important;
        text-transform:none !important;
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

/* FC-PROGRAMAS-COMPACTO */

.pagina-programas,
.modal-fondo {
    --salud-primary: var(--fc-primary, #594475);
    --salud-hover: var(--fc-hover, #594475);
    --salud-light: var(--fc-light, #EDE5F7);
    --salud-background: var(--fc-background, #F8F6FC);
    --salud-border: var(--fc-border, #DED0F0);
    --salud-text: #1E293B;
    --salud-muted: #64748B;
    font-family: var(--fc-font, Lato, Arial, sans-serif);
}

/* El modal se encuentra fuera del layout por Teleport. */
.modal-fondo {
    --salud-primary: #594475;
    --salud-hover: #594475;
    --salud-light: #EDE5F7;
    --salud-background: #F8F6FC;
    --salud-border: #DED0F0;
    background: #172B1D70;
    backdrop-filter: none;
}

.banner {
    min-height: 175px;
    padding: 24px;
    background: var(--salud-light);
    border: 1px solid var(--salud-border);
    border-radius: var(--fc-radius-card, 8px);
    box-shadow: none;
    margin-bottom: 22px;
}

.circulo-decorativo,
.banner-ilustracion {
    display: none;
}

.banner-etiqueta {
    background: #FFFFFF;
    color: var(--salud-primary);
    border-radius: 3px;
    border-color: var(--salud-border);
    letter-spacing: .6px;
}

.punto {
    background: var(--salud-primary);
}

.banner h1 {
    color: var(--salud-text);
    font-size: var(--fc-font-title, 26px);
    margin: 12px 0 8px;
    letter-spacing: -.4px;
}

.banner p {
    color: var(--salud-muted);
    font-size: var(--fc-font-base, 14px);
    line-height: 1.6;
}

.banner-acciones {
    margin-top: 18px;
}

.boton {
    border-radius: var(--fc-radius-button, 5px);
    min-height: 38px;
    font-size: var(--fc-font-sm, 13px);
    box-shadow: none;
}

.banner-acciones .boton {
    min-height: var(--fc-button-primary-height, 50px);
    padding: 12px 20px;
}

.banner-acciones .principal {
    min-width: 210px;
    font-weight: 800;
}

.principal:hover:not(:disabled),
.tarjeta-indicador:hover,
.boton-icono:hover:not(:disabled) {
    transform: none;
    box-shadow: none;
}

.secundario,
.blanco {
    background: #FFFFFF;
    color: var(--salud-primary);
    border-color: var(--salud-border);
}

.blanco:hover:not(:disabled),
.secundario:hover:not(:disabled) {
    background: var(--salud-light);
}

.indicadores {
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}

.tarjeta-indicador {
    min-height: 112px;
    padding: 16px;
    gap: 12px;
    border-radius: var(--fc-radius-card, 8px);
    box-shadow: none;
}

.tarjeta-indicador:hover {
    border-color: var(--salud-primary);
}

.indicador-icono {
    width: 38px;
    height: 38px;
    border-radius: 5px;
}

.indicador-icono svg {
    width: 21px;
    height: 21px;
}

.indicador-informacion strong {
    font-size: calc(28px * var(--fc-font-scale, 1));
}

.indicador-titulo,
.indicador-descripcion {
    color: var(--salud-muted);
}

.lavanda,
.celda-icono,
.avatar-paciente,
.cobertura,
.editar,
.vacio-icono {
    background: var(--salud-light);
    color: var(--salud-primary);
}

.panel-filtros,
.estado-vacio,
.tabla-contenedor {
    border-radius: var(--fc-radius-card, 8px);
    box-shadow: none;
}

.panel-filtros {
    padding: 16px;
    gap: 12px;
}

.campo input,
.campo select,
.campo textarea {
    font-size: var(--fc-font-base, 14px);
    border-color: var(--salud-border);
    border-radius:14px !important;
}

.campo input,
.campo select {
    min-height: var(--fc-input-height, 42px);
}

.campo input:focus,
.campo select:focus,
.campo textarea:focus {
    border-color: var(--salud-primary);
    box-shadow: 0 0 0 2px var(--salud-light);
}

.campo input[readonly] {
    background: var(--salud-background);
}

.input-icono svg {
    color: var(--salud-muted);
}

.programa-superior { background:var(--salud-light); padding:20px 24px; border-radius:17px 17px 0 0; border-bottom:1px solid var(--salud-border); flex-wrap:wrap; gap:16px;
}

.programa-icono { width:48px; height:48px; background:#FFFFFF; color:var(--salud-primary); border-radius:12px;
}

.programa-icono svg { width:24px; height:24px;
}

.programa-texto h3 { font-size:20px; font-weight:800; color:#111827; margin:8px 0 5px;
}

.codigo-programa {
    font-variant-numeric: tabular-nums;
    background:#FFFFFF;
    color:var(--salud-primary);
    border-radius:8px;
}

.resumen-programa { padding:20px 24px; gap:14px;
}

.resumen-item {
    border-color: var(--salud-border);
    position:relative;
    display:flex;
    align-items:center;
    gap:14px;
    background:#FFFFFF;
    border:1px solid var(--salud-border);
    border-radius:14px;
    padding:16px;
    min-height:92px;
    box-shadow:none;
}

.resumen-icono { width:40px; height:40px; background:var(--salud-light); color:var(--salud-primary); border-radius:10px;
}

.pestanas { padding:0 24px; background:#FFFFFF;
}

.pestana.seleccionada {
    border-bottom-color: var(--salud-primary);
}

.contenido-pestana { padding:20px 24px 24px; background:#FFFFFF;
}

.tabla-contenedor table {
    min-width: 780px;
}

th {
    background: var(--salud-background);
    color: var(--salud-primary);
    padding: 12px;
}

td {
    padding: 12px;
    color: var(--salud-text);
    border-bottom-color: var(--salud-border);
}

tbody tr:hover {
    background: var(--salud-background);
}

.boton-icono,
.celda-icono,
.avatar-paciente {
    border-radius: 5px;
}

.modal-panel {
    border-radius: var(--fc-radius-card, 8px);
    border-color: var(--salud-border);
    max-width: 650px;
}

.modal-encabezado {
    border-color: var(--salud-border);
    padding: 18px;
    background:var(--fc-light) !important;
    background-image:none !important;
    border-radius:17px 17px 0 0 !important;
    color:#111827 !important;
    border-bottom:1px solid var(--fc-border) !important;
}

.modal-encabezado h2,
.modal-encabezado p,
.modal-icono,
.cerrar-modal { color:#111827 !important; font-weight:800 !important; text-transform:none !important;
}

.modal-cuerpo {
    padding: 20px;
    gap: 16px;
}

.modal-pie,
.modal-nota {
    background: var(--salud-background);
    border-color: var(--salud-border);
}

.programa-seleccionado,
.aviso {
    background: var(--salud-background);
    border-color: var(--salud-border);
    color: var(--salud-muted);
    border-radius: 5px;
}

.programa-seleccionado strong,
.aviso strong {
    color: var(--salud-primary);
}

.programa-seleccionado span,
.ayuda {
    color: var(--salud-muted);
}

.registro-programa {
    background: #FFFFFF;
    border: 1px solid var(--salud-border);
    border-radius: var(--fc-radius-card, 8px);
    margin-bottom: 24px;
    overflow: hidden;
    scroll-margin-top: 100px;
}

.registro-encabezado {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 18px 20px;
    border-bottom: 1px solid var(--salud-border);
}

.registro-encabezado h2 {
    font-size: var(--fc-font-lg, 18px);
    color: var(--salud-text);
    font-weight: 750;
    margin: 0 0 5px;
}

.registro-encabezado p {
    color: var(--salud-muted);
    font-size: var(--fc-font-sm, 13px);
    margin: 0;
}

.formulario-programa .modal-cuerpo {
    display: grid;
    grid-template-columns: 2fr 1fr;
}

.formulario-programa .campo:last-child {
    grid-column: 1 / -1;
}

.vacio-interno {
    border-color: var(--salud-border);
    background:#FFFFFF;
    border:1px solid var(--salud-border);
    border-top:0;
    border-radius:0 0 14px 14px;
    padding:28px 20px;
}

button:focus-visible,
a:focus-visible {
    outline-color: var(--salud-primary);
}

@media (max-width: 700px) {
    .formulario-programa .modal-cuerpo {
        grid-template-columns: 1fr;
    }

    .banner {
        padding: 18px;
    }

    .banner-acciones .boton {
        width: 100%;
        min-width: 0;
    }
}

/* FC-HOMOLOGACION-VISUAL */


</style>

<style scoped src="../../../css/compartidos/homologacion-visual.css"></style>


<style scoped src="../../../css/compartidos/diseno-unificado.css"></style>


<style scoped src="../../../css/compartidos/interfaz-premium.css"></style>


<style scoped src="../../../css/compartidos/homologacion-paneles.css"></style>
<style scoped>
/* Homologación de formularios: validaciones y adaptación local. */
form :is(small,span,p):is(.error,.texto-error,.med-error,.error-texto,.fc-error-message) {
    color: var(--fc-danger) !important;
    font-size: 12px;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
form fieldset, form .campo { min-width: 0; }
form :is(input,select,textarea):not([type="checkbox"]):not([type="radio"]):not([type="hidden"]) {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
}
.registro-programa > .registro-encabezado, .modal-panel > .modal-encabezado {
    background: var(--fc-light) !important;
    border-radius: 18px !important;
    padding: 14px 18px !important;
    box-sizing: border-box;
    min-width: 0;
    flex-wrap: wrap;
    overflow-wrap: anywhere;
}
@media (max-width: 650px) {
    .registro-programa > .registro-encabezado, .modal-panel > .modal-encabezado { padding: 12px 14px !important; gap: 8px; }
}
</style>

<style scoped>
#buscar-programa-asignacion { width: 100%; min-width: 0; margin-bottom: 6px; }
#buscar-programa-asignacion + small { display: block; color: #64748b; font-size: 12px; margin-bottom: 6px; }
</style>

<style scoped>
.modal-fondo[data-entorno="cesfam"] { box-sizing: border-box; padding: 12px; overflow: auto; }
.modal-fondo[data-entorno="cesfam"] .modal-panel { box-sizing: border-box; min-width: 0; width: min(650px, 100%); max-width: 100%; margin: auto; max-height: calc(100dvh - 24px); }
.modal-fondo[data-entorno="cesfam"] .modal-encabezado { background: var(--fc-light) !important; }
.modal-fondo[data-entorno="cesfam"] .modal-cuerpo { background: white !important; border-radius: 0 !important; min-width: 0; }
.modal-fondo[data-entorno="cesfam"] .modal-pie { background: var(--fc-background) !important; border-radius: 0 !important; }
</style>

<style scoped>
.ges-selector { display:flex; align-items:center; justify-content:space-between; gap:12px; width:100%; min-height:46px; padding:11px 15px; border:1px solid var(--fc-border); border-radius:14px; background:white; text-align:left; color:inherit; }
.ges-selector-opciones { display:grid; gap:6px; padding:10px; border:1px solid var(--fc-border); border-radius:14px; background:white; max-height:240px; overflow:auto; }
.ges-selector-opcion { text-align:left; padding:10px; border-radius:8px; color:inherit; }
.ges-selector-opcion:hover,.ges-selector-opcion:focus-visible { background:var(--fc-light); }
</style>
