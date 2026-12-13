<?php

namespace App\Http\Controllers;

use App\Models\DetalleDispensacion;
use App\Models\Dispensacion;
use App\Models\Medicamento;
use App\Models\Paciente;
use App\Models\ProgramaSalud;
use App\Models\Receta;
use App\Services\SaldoRecetaService;
use App\Services\InventarioService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DispensacionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Consultar dispensaciones
    |--------------------------------------------------------------------------
    */


    public function buscarPaciente(Request $request)
    {
        $request->validate([
            'rut' => ['required', 'string', 'max:20'],
        ]);

        $limpio = strtoupper(preg_replace(
            '/[.\-\s]/', '', $request->rut
        ));

        if (!preg_match('/^[0-9]{1,8}[0-9K]$/', $limpio)) {
            throw ValidationException::withMessages([
                'rut' => 'Ingresa un RUT válido.',
            ]);
        }

        $numero = ltrim(substr($limpio, 0, -1), '0');
        $dv = substr($limpio, -1);
        $suma = 0;
        $factor = 2;

        foreach (str_split(strrev($numero)) as $digito) {
            $suma += (int) $digito * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resultado = 11 - ($suma % 11);
        $esperado = match ($resultado) {
            11 => '0',
            10 => 'K',
            default => (string) $resultado,
        };

        if ($numero === '' || $dv !== $esperado) {
            throw ValidationException::withMessages([
                'rut' => 'El RUT ingresado no es válido.',
            ]);
        }

        $rut = $numero . '-' . $dv;

        $pacientes = Paciente::where('activo', true)->where('rut', $rut)
            ->with([
                'programas' => function ($consulta) {
                    $consulta
                        ->where('programas_salud.activo', true)
                        ->wherePivot('estado', 'Activo')
                        ->wherePivot(
                            'fecha_ingreso',
                            '<=',
                            Carbon::today()->toDateString()
                        );
                },

                'programas.medicamentos' => function ($consulta) {
                    $consulta
                        ->where('medicamentos.activo', true)
                        ->wherePivot('activo', true);
                },
            ])
            ->orderBy('nombres')
            ->orderBy('apellidos')
            ->get();

        $paciente = $pacientes->first();

        if (!$paciente) {
            return response()->json([
                'message' => 'No se encontró un paciente activo con ese RUT.',
            ], 404)->header('Cache-Control', 'private, no-store');
        }

        $recetas = Receta::with([
            'paciente',
            'detalles.medicamento',
        ])
            ->where('paciente_id', $paciente->id)
            ->where('estado', 'vigente')
            ->whereDate('fecha_emision', '<=', Carbon::today())
            ->whereDate('fecha_vencimiento', '>=', Carbon::today())
            ->orderByDesc('fecha_emision')
            ->orderByDesc('id')
            ->get();

        $servicioSaldo = app(SaldoRecetaService::class);

        foreach ($recetas as $receta) {
            foreach ($receta->detalles as $detalle) {
                $saldo = $servicioSaldo->obtener(
                    $receta,
                    (int) $detalle->medicamento_id
                );

                $detalle->setAttribute(
                    'cantidad_vendida',
                    (int) $saldo['vendida']
                );

                $detalle->setAttribute(
                    'cantidad_dispensada',
                    (int) $saldo['dispensada']
                );

                $detalle->setAttribute(
                    'cantidad_disponible',
                    (int) $saldo['disponible']
                );
            }
        }



        return response()->json([
            'paciente' => $paciente,
            'recetas' => $recetas,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index()
    {
        $pacientes = collect();

        $recetas = collect();

        $medicamentos = Medicamento::where('activo', true)
            ->orderBy('nombre')
            ->get();


        $stockDisponible = DB::table('stock_ubicaciones as stock')
            ->join('lotes as lote', 'lote.id', '=', 'stock.lote_id')
            ->join(
                'ubicaciones as ubicacion',
                'ubicacion.id',
                '=',
                'stock.ubicacion_id'
            )
            ->where('ubicacion.codigo', 'CES-DIS-001')
            ->where('ubicacion.entorno', 'cesfam')
            ->where('ubicacion.activo', true)
            ->where('lote.entorno', 'cesfam')
            ->whereDate(
                'lote.fecha_vencimiento',
                '>',
                Carbon::today()
            )
            ->where('stock.cantidad', '>', 0)
            ->where('lote.cantidad_disponible', '>', 0)
            ->groupBy('lote.medicamento_id')
            ->selectRaw(
                'lote.medicamento_id, SUM(stock.cantidad) as total'
            )
            ->pluck('total', 'medicamento_id');

        foreach ($medicamentos as $medicamento) {
            $medicamento->setAttribute(
                'stock_dispensacion',
                (int) ($stockDisponible[$medicamento->id] ?? 0)
            );
        }

        $dispensaciones = Dispensacion::with([
            'paciente',
            'receta',
            'usuario',
            'programa',
            'detalles.medicamento',
        ])
            ->orderByDesc('fecha_dispensacion')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Dispensaciones/Index', [
            'pacientes' => $pacientes,
            'recetas' => $recetas,
            'medicamentos' => $medicamentos,
            'dispensaciones' => $dispensaciones,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Visualizar comprobante PDF
    |--------------------------------------------------------------------------
    */

    public function verPdf(Dispensacion $dispensacion)
    {
        return $this->generarPdf($dispensacion)
            ->stream(
                'dispensacion-simulada-' . $dispensacion->id . '.pdf',
                ['Attachment' => false]
            )
            ->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Descargar comprobante PDF
    |--------------------------------------------------------------------------
    */

    public function descargarPdf(Dispensacion $dispensacion)
    {
        return $this->generarPdf($dispensacion)
            ->download(
                'dispensacion-simulada-' . $dispensacion->id . '.pdf'
            )
            ->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Generar comprobante académico
    |--------------------------------------------------------------------------
    */

    private function generarPdf(Dispensacion $dispensacion)
    {
        $dispensacion->load([
            'paciente',
            'receta',
            'usuario',
            'programa',
            'detalles.medicamento',
        ]);

        $estadoAlergias = $dispensacion->estado_alergias;

        $alergias = $dispensacion->alergias;

        $alergiasRevisadas =
            (bool) $dispensacion->alergias_revisadas;

        $textoEstadoAlergias = match ($estadoAlergias) {
            'con_alergias' => 'Paciente con alergias conocidas',
            'sin_alergias' => 'Sin alergias conocidas registradas',
            'desconocido' => 'Antecedentes de alergias desconocidos',
            default => 'Sin antecedentes históricos registrados',
        };

        $totalUnidades = $dispensacion->detalles->sum('cantidad');

        $folio = 'DIS-' . str_pad(
            (string) $dispensacion->id,
            6,
            '0',
            STR_PAD_LEFT
        );

        $rutaLogo = public_path('images/logo-inacap.png');

        $logoInacap = null;

        if (is_file($rutaLogo) && is_readable($rutaLogo)) {
            $contenidoLogo = file_get_contents($rutaLogo);

            if ($contenidoLogo !== false) {
                $logoInacap = 'data:image/png;base64,'
                    . base64_encode($contenidoLogo);
            }
        }

        $tipoRetiroTexto = match ($dispensacion->tipo_retiro) {
            'paciente' => 'Retiro por el propio paciente',
            'tercero_autorizado' => 'Retiro por tercero autorizado',
            default => 'Información histórica no registrada',
        };

        return Pdf::loadView('pdf.dispensacion', [

            'dispensacion' => $dispensacion,

            'paciente' => $dispensacion->paciente,

            'receta' => $dispensacion->receta,

            'responsable' => $dispensacion->usuario,

            'folio' => $folio,

            'estadoAlergias' => $estadoAlergias,

            'textoEstadoAlergias' => $textoEstadoAlergias,

            'alergias' => $alergias,

            'alergiasRevisadas' => $alergiasRevisadas,

            'totalUnidades' => $totalUnidades,

            'logoInacap' => $logoInacap,

            'fechaGeneracion' => now(),

            // Información del programa de salud.

            'programaNombre' => $dispensacion->programa_nombre,

            'programaTipo' => $dispensacion->programa_tipo,

            'cobertura' => $dispensacion->cobertura,

            'cuotaMaxima' => $dispensacion->cuota_maxima,

            'periodoDias' => $dispensacion->periodo_dias,

            'costoEntrega' => 0,

            // Información histórica del retirante.

            'tipoRetiro' => $dispensacion->tipo_retiro,

            'tipoRetiroTexto' => $tipoRetiroTexto,

            'retiranteNombre' => $dispensacion->retirante_nombre,

            'retiranteRut' => $dispensacion->retirante_rut,

            'retiranteParentesco' =>
                $dispensacion->retirante_parentesco,

            'autorizacionVerificada' =>
                $dispensacion->autorizacion_verificada,

        ])
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Validar y normalizar RUT chileno
    |--------------------------------------------------------------------------
    */

    private function normalizarRutRetirante(
        string $rut,
        string $campo = 'retirante_rut'
    ): string {

        $rut = strtoupper(
            preg_replace('/[.\s-]/', '', $rut)
        );

        if (!preg_match('/^[0-9]{1,8}[0-9K]$/', $rut)) {
            throw ValidationException::withMessages([
                $campo => 'El formato del RUT no es válido.',
            ]);
        }

        $cuerpo = substr($rut, 0, -1);

        $dv = substr($rut, -1);

        $cuerpo = ltrim($cuerpo, '0');

        if ($cuerpo === '') {
            throw ValidationException::withMessages([
                $campo => 'El RUT ingresado no es válido.',
            ]);
        }

        $suma = 0;

        $multiplicador = 2;

        for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {

            $suma += (int) $cuerpo[$i] * $multiplicador;

            $multiplicador++;

            if ($multiplicador > 7) {
                $multiplicador = 2;
            }
        }

        $resultado = 11 - ($suma % 11);

        $dvEsperado = match ($resultado) {
            11 => '0',
            10 => 'K',
            default => (string) $resultado,
        };

        if ($dv !== $dvEsperado) {
            throw ValidationException::withMessages([
                $campo =>
                    'El dígito verificador del RUT no es válido.',
            ]);
        }

        return number_format(
            (int) $cuerpo,
            0,
            ',',
            '.'
        ) . '-' . $dv;
    }

    /*
    |--------------------------------------------------------------------------
    | Validar identificación de quien retira
    |--------------------------------------------------------------------------
    */

    private function validarRetirante(
        array $datos,
        Paciente $paciente
    ): array {

        // Retiro por el propio paciente.

        if ($datos['tipo_retiro'] === 'paciente') {

            if (empty($paciente->rut)) {
                throw ValidationException::withMessages([
                    'paciente_id' =>
                        'El paciente debe tener un RUT registrado.',
                ]);
            }

            $nombrePaciente = trim(
                $paciente->nombres . ' ' .
                $paciente->apellidos
            );

            if ($nombrePaciente === '') {
                throw ValidationException::withMessages([
                    'paciente_id' =>
                        'El paciente debe tener un nombre registrado.',
                ]);
            }

            return [
                'tipo_retiro' => 'paciente',

                'retirante_nombre' => $nombrePaciente,

                'retirante_rut' =>
                    $this->normalizarRutRetirante(
                        $paciente->rut,
                        'paciente_id'
                    ),

                'retirante_parentesco' => null,

                'autorizacion_verificada' => null,
            ];
        }

        // Retiro por tercero autorizado.

        $nombreTercero = trim(
            $datos['retirante_nombre']
        );

        $parentesco = trim(
            $datos['retirante_parentesco']
        );

        if ($nombreTercero === '') {
            throw ValidationException::withMessages([
                'retirante_nombre' =>
                    'Debe ingresar el nombre del tercero.',
            ]);
        }

        if ($parentesco === '') {
            throw ValidationException::withMessages([
                'retirante_parentesco' =>
                    'Debe indicar la relación con el paciente.',
            ]);
        }

        $rutTercero = $this->normalizarRutRetirante(
            $datos['retirante_rut']
        );

        // Evitar registrar al paciente como tercero.

        if (!empty($paciente->rut)) {

            $rutPacienteLimpio = strtoupper(
                preg_replace(
                    '/[^0-9kK]/',
                    '',
                    $paciente->rut
                )
            );

            $rutTerceroLimpio = strtoupper(
                preg_replace(
                    '/[^0-9kK]/',
                    '',
                    $rutTercero
                )
            );

            if (
                ltrim($rutPacienteLimpio, '0') ===
                ltrim($rutTerceroLimpio, '0')
            ) {
                throw ValidationException::withMessages([
                    'retirante_rut' =>
                        'El RUT del tercero debe ser diferente al del paciente.',
                ]);
            }
        }

        return [
            'tipo_retiro' => 'tercero_autorizado',

            'retirante_nombre' => $nombreTercero,

            'retirante_rut' => $rutTercero,

            'retirante_parentesco' => $parentesco,

            'autorizacion_verificada' => true,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validar programa, beneficiario, canasta y cuota
    |--------------------------------------------------------------------------
    */

    private function validarPrograma(
        array $datos,
        Paciente $paciente,
        Medicamento $medicamento
    ): array {

        $informacion = [
            'programa_id' => null,
            'programa_nombre' => null,
            'programa_tipo' => null,
            'cobertura' => null,
            'cuota_maxima' => null,
            'periodo_dias' => null,
        ];

        // Permitir dispensaciones asistenciales generales.

        if (empty($datos['programa_id'])) {
            return $informacion;
        }

        // Validar programa activo.

        $programa = ProgramaSalud::whereKey(
            $datos['programa_id']
        )
            ->lockForUpdate()
            ->first();

        if (!$programa || !$programa->activo) {
            throw ValidationException::withMessages([
                'programa_id' =>
                    'El programa seleccionado no está disponible.',
            ]);
        }

        // Validar beneficiario activo.

        $beneficiario = DB::table('paciente_programa')
            ->where('paciente_id', $paciente->id)
            ->where('programa_id', $programa->id)
            ->lockForUpdate()
            ->first();

        if (
            !$beneficiario
            || $beneficiario->estado !== 'Activo'
            || Carbon::parse($beneficiario->fecha_ingreso)
                ->startOfDay()
                ->gt(Carbon::today())
        ) {
            throw ValidationException::withMessages([
                'programa_id' =>
                    'El paciente no es beneficiario activo de este programa.',
            ]);
        }

        // Validar medicamento incluido en la canasta.

        $canasta = DB::table('programa_medicamento')
            ->where('programa_id', $programa->id)
            ->where('medicamento_id', $medicamento->id)
            ->lockForUpdate()
            ->first();

        if (!$canasta || !$canasta->activo) {
            throw ValidationException::withMessages([
                'medicamento_id' =>
                    'El medicamento no pertenece a la canasta activa del programa.',
            ]);
        }

        $cuotaMaxima = (int) $canasta->cantidad_maxima;

        $periodoDias = (int) $canasta->periodo_dias;

        $cobertura = (float) $canasta->cobertura;

        // Validar configuración de la canasta.

        if ($cuotaMaxima < 1 || $periodoDias < 1) {
            throw ValidationException::withMessages([
                'programa_id' =>
                    'La cuota o el período del programa no están configurados correctamente.',
            ]);
        }

        if ($cobertura <= 0 || $cobertura > 100) {
            throw ValidationException::withMessages([
                'programa_id' =>
                    'El medicamento no dispone de una cobertura válida.',
            ]);
        }

        // Calcular período móvil de entrega.

        $inicioPeriodo = Carbon::today()
            ->subDays($periodoDias - 1);

        $finPeriodo = Carbon::today()
            ->endOfDay();

        // Consultar entregas anteriores del programa.

        $cantidadEntregada = DB::table(
            'detalle_dispensaciones as detalle'
        )
            ->join(
                'dispensaciones as dispensacion',
                'detalle.dispensacion_id',
                '=',
                'dispensacion.id'
            )
            ->where(
                'dispensacion.paciente_id',
                $paciente->id
            )
            ->where(
                'dispensacion.programa_id',
                $programa->id
            )
            ->where(
                'detalle.medicamento_id',
                $medicamento->id
            )
            ->whereBetween(
                'dispensacion.fecha_dispensacion',
                [
                    $inicioPeriodo,
                    $finPeriodo,
                ]
            )
            ->sum('detalle.cantidad');

        $cantidadDisponible = max(
            0,
            $cuotaMaxima - $cantidadEntregada
        );

        if ($datos['cantidad'] > $cantidadDisponible) {
            throw ValidationException::withMessages([
                'cantidad' =>
                    'La cantidad solicitada supera la cuota disponible del programa. '
                    . 'Cuota máxima: '
                    . $cuotaMaxima
                    . ' unidades. Entregadas: '
                    . $cantidadEntregada
                    . '. Disponibles: '
                    . $cantidadDisponible
                    . '.',
            ]);
        }

        // Conservar información histórica del programa.

        return [
            'programa_id' => $programa->id,

            'programa_nombre' => $programa->nombre,

            'programa_tipo' => $programa->tipo,

            'cobertura' => $cobertura,

            'cuota_maxima' => $cuotaMaxima,

            'periodo_dias' => $periodoDias,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validar condición de prescripción y control farmacéutico
    |--------------------------------------------------------------------------
    */

    private function validarControlFarmaceutico(
        Request $request,
        Receta $receta,
        Medicamento $medicamento
    ): void {

        $nombreRol = $request->user()->rol?->nombre;

        $esQuimicoFarmaceutico =
            $nombreRol === 'Quimico Farmaceutico';

        // Validar medicamentos sujetos a prescripción.

        if (
            $medicamento->es_controlado
            || $medicamento->requiere_receta
        ) {

            if (
                !$medicamento->tipo_receta
                || $receta->tipo_receta !==
                    $medicamento->tipo_receta
            ) {
                throw ValidationException::withMessages([
                    'receta_id' =>
                        'La receta no es compatible con la condición de prescripción del medicamento.',
                ]);
            }
        }

        // Validar medicamentos controlados.

        if ($medicamento->es_controlado) {

            if (
                !$medicamento->requiere_receta
                || !in_array(
                    $medicamento->tipo_control,
                    [
                        'estupefaciente',
                        'psicotropico',
                    ],
                    true
                )
                || !in_array(
                    $receta->tipo_receta,
                    [
                        'retenida',
                        'cheque',
                    ],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'medicamento_id' =>
                        'La clasificación del medicamento controlado no es válida.',
                ]);
            }

            if (!$esQuimicoFarmaceutico) {
                throw ValidationException::withMessages([
                    'medicamento_id' =>
                        'Esta dispensación debe ser realizada por un químico farmacéutico.',
                ]);
            }
        }

        // Validar recetas sujetas a retención.

        if (
            in_array(
                $receta->tipo_receta,
                [
                    'retenida',
                    'cheque',
                ],
                true
            )
        ) {

            if (
                !$receta->rut_prescriptor
                || !in_array(
                    $receta->formato_receta,
                    [
                        'fisica',
                        'digital',
                    ],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'receta_id' =>
                        'La receta no contiene los antecedentes necesarios para su retención.',
                ]);
            }

            if (!$esQuimicoFarmaceutico) {
                throw ValidationException::withMessages([
                    'receta_id' =>
                        'La receta debe ser validada por un químico farmacéutico.',
                ]);
            }

            // Verificar consistencia del registro de retención.

            if (
                ($receta->fecha_retencion && !$receta->retenida_por)
                || (!$receta->fecha_retencion && $receta->retenida_por)
            ) {
                throw ValidationException::withMessages([
                    'receta_id' =>
                        'El registro de retención de la receta está incompleto y debe ser revisado.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar retención académica de receta
    |--------------------------------------------------------------------------
    */

    private function registrarRetencion(
        Request $request,
        Receta $receta
    ): void {

        if (
            !in_array(
                $receta->tipo_receta,
                [
                    'retenida',
                    'cheque',
                ],
                true
            )
        ) {
            return;
        }

        // Conservar la fecha y responsable de la primera retención.

        if (!$receta->fecha_retencion) {

            $receta->fecha_retencion = now();

            $receta->retenida_por = $request->user()->id;

            $receta->save();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar dispensación asistencial
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Validar datos del formulario
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate([

            'paciente_id' => [
                'required',
                'integer',
                'exists:pacientes,id',
            ],

            'receta_id' => [
                'required',
                'integer',
                'exists:recetas,id',
            ],

            'medicamento_id' => [
                'required',
                'integer',
                'exists:medicamentos,id',
            ],

            'programa_id' => [
                'nullable',
                'integer',
                'exists:programas_salud,id',
            ],

            'cantidad' => [
                'required',
                'integer',
                'min:1',
            ],

            'observaciones' => [
                'nullable',
                'string',
                'max:255',
            ],

            'alergias_revisadas' => [
                'required',
                'accepted',
            ],

            // Validaciones del retirante.

            'tipo_retiro' => [
                'required',
                'in:paciente,tercero_autorizado',
            ],

            'retirante_nombre' => [
                'exclude_unless:tipo_retiro,tercero_autorizado',
                'required',
                'string',
                'min:3',
                'max:200',
            ],

            'retirante_rut' => [
                'exclude_unless:tipo_retiro,tercero_autorizado',
                'required',
                'string',
                'max:12',
            ],

            'retirante_parentesco' => [
                'exclude_unless:tipo_retiro,tercero_autorizado',
                'required',
                'string',
                'max:100',
            ],

            'autorizacion_verificada' => [
                'exclude_unless:tipo_retiro,tercero_autorizado',
                'required',
                'accepted',
            ],

        ], [

            'paciente_id.required' =>
                'Debe seleccionar un paciente.',

            'receta_id.required' =>
                'Debe seleccionar una receta.',

            'medicamento_id.required' =>
                'Debe seleccionar un medicamento.',

            'cantidad.required' =>
                'Debe ingresar la cantidad a dispensar.',

            'cantidad.integer' =>
                'La cantidad debe ser un número entero.',

            'cantidad.min' =>
                'La cantidad debe ser mayor que cero.',

            'alergias_revisadas.accepted' =>
                'Debe confirmar la revisión de antecedentes de alergias.',

            'tipo_retiro.required' =>
                'Debe indicar quién retira los medicamentos.',

            'tipo_retiro.in' =>
                'La modalidad de retiro seleccionada no es válida.',

            'retirante_nombre.required' =>
                'Debe ingresar el nombre completo del tercero.',

            'retirante_nombre.min' =>
                'El nombre debe contener al menos tres caracteres.',

            'retirante_rut.required' =>
                'Debe ingresar el RUT del tercero autorizado.',

            'retirante_parentesco.required' =>
                'Debe indicar la relación del tercero con el paciente.',

            'autorizacion_verificada.required' =>
                'Debe confirmar la autorización del tercero.',

            'autorizacion_verificada.accepted' =>
                'Debe verificar la autorización antes de registrar la entrega.',

        ]);

        /*
        |--------------------------------------------------------------------------
        | Obtener servicios del sistema
        |--------------------------------------------------------------------------
        */

        $servicioSaldo = app(SaldoRecetaService::class);

        $inventario = app(InventarioService::class);

        /*
        |--------------------------------------------------------------------------
        | Transacción de base de datos
        |--------------------------------------------------------------------------
        |
        | La dispensación, su detalle, el descuento de inventario
        | y la actualización de la receta forman una sola operación.
        |
        */

        DB::transaction(function () use (
            $datos,
            $request,
            $servicioSaldo,
            $inventario
        ) {

            /*
            |--------------------------------------------------------------------------
            | Validar paciente activo
            |--------------------------------------------------------------------------
            */

            $paciente = Paciente::whereKey(
                $datos['paciente_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            if (!$paciente->activo) {
                throw ValidationException::withMessages([
                    'paciente_id' =>
                        'El paciente seleccionado está inactivo.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validar receta
            |--------------------------------------------------------------------------
            */

            $receta = Receta::whereKey(
                $datos['receta_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            if (
                (int) $receta->paciente_id !==
                (int) $paciente->id
            ) {
                throw ValidationException::withMessages([
                    'receta_id' =>
                        'La receta seleccionada no pertenece al paciente.',
                ]);
            }

            if ($receta->estado !== 'vigente') {
                throw ValidationException::withMessages([
                    'receta_id' =>
                        'La receta seleccionada no se encuentra vigente.',
                ]);
            }

            if (
                !$receta->fecha_emision
                || !$receta->fecha_vencimiento
                || Carbon::parse($receta->fecha_emision)
                    ->startOfDay()
                    ->gt(Carbon::today())
                || Carbon::parse($receta->fecha_vencimiento)
                    ->startOfDay()
                    ->lt(Carbon::today())
            ) {
                throw ValidationException::withMessages([
                    'receta_id' =>
                        'La receta se encuentra fuera de su período de vigencia.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Conservar antecedentes históricos de alergias
            |--------------------------------------------------------------------------
            */

            $estadoAlergias = $paciente->estado_alergias;

            $antecedentesAlergias =
                $estadoAlergias === 'con_alergias'
                    ? $paciente->alergias
                    : null;

            /*
            |--------------------------------------------------------------------------
            | Validar identificación del retirante
            |--------------------------------------------------------------------------
            */

            $informacionRetirante = $this->validarRetirante(
                $datos,
                $paciente
            );

            /*
            |--------------------------------------------------------------------------
            | Validar medicamento activo
            |--------------------------------------------------------------------------
            */

            $medicamento = Medicamento::whereKey(
                $datos['medicamento_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            if (!$medicamento->activo) {
                throw ValidationException::withMessages([
                    'medicamento_id' =>
                        'El medicamento seleccionado está inactivo.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validar medicamento incluido en la receta
            |--------------------------------------------------------------------------
            */

            $detallesReceta = $receta->detalles()
                ->where(
                    'medicamento_id',
                    $medicamento->id
                )
                ->get();

            if ($detallesReceta->isEmpty()) {
                throw ValidationException::withMessages([
                    'medicamento_id' =>
                        'Este medicamento no está incluido en la receta.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validar prescripción y autorización farmacéutica
            |--------------------------------------------------------------------------
            */

            $this->validarControlFarmaceutico(
                $request,
                $receta,
                $medicamento
            );

            /*
            |--------------------------------------------------------------------------
            | Validar programa de salud y cuota
            |--------------------------------------------------------------------------
            */

            $informacionPrograma = $this->validarPrograma(
                $datos,
                $paciente,
                $medicamento
            );

            /*
            |--------------------------------------------------------------------------
            | Validar saldo compartido de la receta
            |--------------------------------------------------------------------------
            |
            | Considera las cantidades utilizadas en Farmacia Privada
            | y Farmacia Asistencial.
            |
            */

            $saldoReceta = $servicioSaldo->obtener(
                $receta,
                (int) $medicamento->id
            );

            $cantidadPendienteReceta =
                $saldoReceta['disponible'];

            if (
                $cantidadPendienteReceta <= 0
                || $datos['cantidad'] > $cantidadPendienteReceta
            ) {
                throw ValidationException::withMessages([
                    'cantidad' =>
                        'La cantidad solicitada supera lo pendiente en la receta. '
                        . 'Cantidad prescrita: '
                        . $saldoReceta['prescrita']
                        . '. Vendidas: '
                        . $saldoReceta['vendida']
                        . '. Dispensadas: '
                        . $saldoReceta['dispensada']
                        . '. Disponibles: '
                        . $cantidadPendienteReceta
                        . ' unidades.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Registrar dispensación
            |--------------------------------------------------------------------------
            */

            $dispensacion = Dispensacion::create(
                array_merge([

                    'user_id' => $request->user()->id,

                    'paciente_id' => $paciente->id,

                    'receta_id' => $receta->id,

                    'fecha_dispensacion' => now(),

                    'observaciones' =>
                        $datos['observaciones'] ?? null,

                    'estado_alergias' => $estadoAlergias,

                    'alergias' => $antecedentesAlergias,

                    'alergias_revisadas' => true,

                ],
                    $informacionPrograma,
                    $informacionRetirante
                )
            );

            /*
            |--------------------------------------------------------------------------
            | Registrar detalle de dispensación
            |--------------------------------------------------------------------------
            */

            DetalleDispensacion::create([

                'dispensacion_id' => $dispensacion->id,

                'medicamento_id' => $medicamento->id,

                'cantidad' => (int) $datos['cantidad'],

            ]);

            /*
            |--------------------------------------------------------------------------
            | Construir motivo del movimiento de inventario
            |--------------------------------------------------------------------------
            */

            $motivo =
                'Dispensación asistencial simulada #'
                . $dispensacion->id;

            $motivo .= ' - Receta '
                . $receta->codigo_receta;

            if ($dispensacion->programa_id) {

                $motivo .= ' - Programa '
                    . $dispensacion->programa_tipo;
            }

            if (
                $dispensacion->tipo_retiro ===
                'tercero_autorizado'
            ) {

                $motivo .=
                    ' - Retiro por tercero autorizado';

            } else {

                $motivo .=
                    ' - Retiro por paciente';
            }

            if ($medicamento->es_controlado) {

                $motivo .=
                    ' - Medicamento controlado';
            }

            /*
            |--------------------------------------------------------------------------
            | Descontar inventario asistencial por ubicación
            |--------------------------------------------------------------------------
            |
            | Las dispensaciones utilizan exclusivamente el stock
            | del área de dispensación CESFAM.
            |
            | InventarioService centraliza la validación de stock,
            | la aplicación de FEFO y el registro de movimientos.
            |
            */

            try {

                $inventario->registrarSalida(
                    (int) $medicamento->id,
                    (int) $datos['cantidad'],
                    'cesfam',
                    (int) $request->user()->id,
                    $motivo,
                    'CES-DIS-001'
                );

            } catch (ValidationException $e) {

                throw ValidationException::withMessages([
                    'cantidad' =>
                        $medicamento->nombre
                        . ': '
                        . collect($e->errors())
                            ->flatten()
                            ->implode(' '),
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Registrar retención de receta
            |--------------------------------------------------------------------------
            */

            $this->registrarRetencion(
                $request,
                $receta
            );

            /*
            |--------------------------------------------------------------------------
            | Verificar si la receta fue utilizada completamente
            |--------------------------------------------------------------------------
            |
            | El saldo considera las ventas y dispensaciones asociadas
            | a la misma receta.
            |
            */

            if ($servicioSaldo->estaAgotada($receta)) {

                $receta->estado = 'utilizada';

                $receta->save();
            }

        }, 3);

        /*
        |--------------------------------------------------------------------------
        | Confirmar registro exitoso
        |--------------------------------------------------------------------------
        */

        $mensaje = !empty($datos['programa_id'])

            ? 'Dispensación del programa de salud registrada correctamente. Entrega gratuita simulada.'

            : 'Dispensación asistencial simulada registrada correctamente.';

        if (
            $datos['tipo_retiro'] ===
            'tercero_autorizado'
        ) {

            $mensaje .=
                ' Retiro por tercero autorizado registrado.';

        } else {

            $mensaje .=
                ' Retiro por paciente registrado.';
        }

        $mensaje .=
            ' Inventario del área de dispensación actualizado.';

        return redirect()
            ->route('dispensaciones.index')
            ->with('success', $mensaje);
    }
}
