<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Models\Convenio;
use App\Models\DetalleVenta;
use App\Models\Medicamento;
use App\Models\Cliente;
use App\Models\Receta;
use App\Services\SaldoRecetaService;
use App\Services\InventarioService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class VentaController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Mostrar listado de ventas
    |--------------------------------------------------------------------------
    */


    // FC-BUSQUEDA-PACIENTE-RUT

    public function buscarPaciente(Request $request)
    {
        $datos = $request->validate([
            'rut' => ['required', 'string', 'max:20'],
        ]);

        $rut = strtoupper(
            preg_replace('/[.\-\s]/', '', $datos['rut'])
        );

        if (!preg_match('/^(\d{1,8})([\dK])$/', $rut, $partes)) {
            return response()->json([
                'message' => 'Ingresa un RUT válido.',
            ], 422);
        }

        $numero = ltrim($partes[1], '0');

        if ($numero === '') {
            return response()->json([
                'message' => 'Ingresa un RUT válido.',
            ], 422);
        }

        $suma = 0;
        $factor = 2;

        foreach (str_split(strrev($numero)) as $digito) {
            $suma += (int) $digito * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resultado = 11 - ($suma % 11);

        $dv = match ($resultado) {
            11 => '0',
            10 => 'K',
            default => (string) $resultado,
        };

        if ($dv !== $partes[2]) {
            return response()->json([
                'message' => 'El dígito verificador del RUT no es válido.',
            ], 422);
        }

        $rut = $numero . '-' . $dv;

        $paciente = Cliente::where('activo', true)
            ->where('rut', $rut)
            ->first([
                'id',
                'rut',
                'nombres',
                'apellidos',
            ]);

        $recetas = Receta::with(['detalles.medicamento'])
            ->comerciales()
            ->whereRaw("REPLACE(titular_rut, '.', '') = ?", [$rut])
            ->where('estado', 'vigente')
            ->whereDate(
                'fecha_emision',
                '<=',
                Carbon::today()
            )
            ->whereDate(
                'fecha_vencimiento',
                '>=',
                Carbon::today()
            )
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
                    $saldo['vendida']
                );

                $detalle->setAttribute(
                    'cantidad_dispensada',
                    $saldo['dispensada']
                );

                $detalle->setAttribute(
                    'cantidad_disponible',
                    $saldo['disponible']
                );
            }
        }



        return response()->json([
            'paciente' => $paciente ?? [
                'id' => null,
                'rut' => $rut,
                'nombres' => $recetas->first()?->titular_nombres ?? 'Titular',
                'apellidos' => $recetas->first()?->titular_apellidos ?? 'no registrado',
            ],
            'recetas' => $recetas,
            'beneficios' => $this->beneficiosParaCliente($paciente),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function beneficiosParaCliente(?\App\Models\Cliente $paciente)
    {
        $hoy = now('America/Santiago')->toDateString();

        $beneficios = Convenio::query()
            ->where('activo', true)
            ->when(!$paciente, function ($consulta) {
                $consulta->where('modalidad_acreditacion', 'directa');
            })
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->where(function ($consulta) use ($hoy) {
                $consulta->whereNull('fecha_termino')
                    ->orWhereDate('fecha_termino', '>=', $hoy);
            })
            ->with(['clientes' => function ($consulta) use ($hoy, $paciente) {
                $consulta->where('clientes.id', $paciente?->id ?? 0);
                $consulta->where('clientes.activo', true)
                    ->where('cliente_convenio.activo', true)
                    ->where('cliente_convenio.acreditado', true)
                    ->whereDate('cliente_convenio.fecha_inicio', '<=', $hoy)
                    ->where(function ($consulta) use ($hoy) {
                        $consulta->whereNull('cliente_convenio.fecha_termino')
                            ->orWhereDate('cliente_convenio.fecha_termino', '>=', $hoy);
                    });
            }])
            ->orderBy('nombre')
            ->get()
            ->map(fn ($beneficio) => [
                'id' => $beneficio->id,
                'nombre' => $beneficio->nombre,
                'tipo' => $beneficio->tipo,
                'institucion' => $beneficio->institucion,
                'porcentaje' => $beneficio->porcentaje,
                'modalidad_acreditacion' => $beneficio->modalidad_acreditacion,
                'documento_acreditacion' => $beneficio->documento_acreditacion,
                'descripcion' => $beneficio->descripcion,
                'codigo_interno' => $beneficio->codigo_interno,
                'pacientes_ids' => $beneficio->clientes->pluck('id')->values(),
            ]);



        return $beneficios->filter(function ($beneficio) use ($paciente) {
            return $beneficio['modalidad_acreditacion'] === 'directa'
                || (
                    $paciente &&
                    $beneficio['pacientes_ids']->contains($paciente->id)
                );
        })->values();
    }

    public function index(Request $request)
    {
        $ventas = Venta::with([
            'usuario',
            'detalles.medicamento',
            'cliente',
            'receta',
            'responsableAutorizacion',
        ])
            ->orderByDesc('fecha_venta')
            ->orderByDesc('id')
            ->get();

        $medicamentos = Medicamento::where('activo', true)
            ->orderBy('nombre')
            ->get([
                'id',
                'nombre',
                'codigo',
                'precio_venta',
                'principio_activo',
                'laboratorio',
                'grupo_terapeutico',
                'tipo_producto',
                'concentracion',
                'forma_farmaceutica',
                'presentacion',
                'cantidad_contenido',
                'unidad_contenido',
                'es_controlado',
                'tipo_control',
                'requiere_receta',
                'tipo_receta',
            ]);


        // Stock utilizable de la vitrina privada.
        $stockVitrina = DB::table('stock_ubicaciones as stock')
            ->join('lotes as lote', 'lote.id', '=', 'stock.lote_id')
            ->join('ubicaciones as ubicacion', 'ubicacion.id', '=', 'stock.ubicacion_id')
            ->where('ubicacion.codigo', 'PRI-VIT-001')
            ->where('ubicacion.entorno', 'privada')
            ->where('ubicacion.activo', true)
            ->where('lote.entorno', 'privada')
            ->whereDate('lote.fecha_vencimiento', '>', Carbon::today())
            ->where('stock.cantidad', '>', 0)
            ->where('lote.cantidad_disponible', '>', 0)
            ->groupBy('lote.medicamento_id')
            ->selectRaw('lote.medicamento_id, SUM(stock.cantidad) as disponible')
            ->pluck('disponible', 'medicamento_id');

        foreach ($medicamentos as $medicamento) {
            $medicamento->setAttribute(
                'stock_vitrina',
                (int) ($stockVitrina[$medicamento->id] ?? 0)
            );
        }

        $pacientes = [];
        $recetas = [];
        $beneficios = $this->beneficiosParaCliente(null);

        return Inertia::render('Ventas/Index', [
            'clientesFacturacion' => DB::table('clientes_facturacion')->where('activo', true)->orderBy('razon_social')->get(),
            'cajaAbierta' => app(\App\Services\CajaService::class)->obtenerCajaAbierta($request->user()->id) !== null,
            'beneficios' => $beneficios,
            'ventas' => $ventas,

            'medicamentos' => $medicamentos,

            'pacientes' => $pacientes,

            'recetas' => $recetas,

            'esQuimicoFarmaceutico' =>
                $request->user()->rol?->nombre ===
                'Quimico Farmaceutico',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Mostrar boleta o factura simulada
    |--------------------------------------------------------------------------
    */

    public function comprobante(Venta $venta)
    {
        $venta->load([
            'usuario',
            'detalles.medicamento',
            'cliente',
            'receta',
            'responsableAutorizacion',
        ]);

        return Inertia::render('Ventas/Comprobante', [
            'venta' => $venta,

            'totales' => $this->calcularTotalesComprobante(
                $venta
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Visualizar comprobante PDF
    |--------------------------------------------------------------------------
    */

    public function verPdf(Venta $venta)
    {
        return $this->generarPdf($venta)
            ->stream(
                'comprobante-simulado-' . $venta->id . '.pdf'
            )
            ->header(
                'Cache-Control',
                'private, no-store'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Descargar comprobante PDF
    |--------------------------------------------------------------------------
    */

    public function descargarPdf(Venta $venta)
    {
        return $this->generarPdf($venta)
            ->download(
                'comprobante-simulado-' . $venta->id . '.pdf'
            )
            ->header(
                'Cache-Control',
                'private, no-store'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Calcular desglose de IVA
    |--------------------------------------------------------------------------
    */

    private function calcularTotalesComprobante(
        Venta $venta
    ): array {

        $subtotalCentavos = $venta->detalles->sum(
            fn ($detalle) => $this->precioEnCentavos(
                (string) $detalle->subtotal
            )
        );

        $descuentoCentavos = $this->precioEnCentavos(
            (string) ($venta->descuento ?? 0)
        );

        $totalCentavos = $this->precioEnCentavos(
            (string) $venta->total
        );

        // Los precios incluyen IVA del 19%
        // para efectos de la simulación académica.

        $netoCentavos = intdiv(
            ($totalCentavos * 100) + 59,
            119
        );

        $ivaCentavos =
            $totalCentavos - $netoCentavos;

        return [

            'subtotal' => $this->formatearImporte(
                $subtotalCentavos
            ),

            'descuento' => $this->formatearImporte(
                $descuentoCentavos
            ),

            'neto' => $this->formatearImporte(
                $netoCentavos
            ),

            'iva' => $this->formatearImporte(
                $ivaCentavos
            ),

            'tasa_iva' => 19,

            'total' => $this->formatearImporte(
                $totalCentavos
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Generar comprobante PDF académico
    |--------------------------------------------------------------------------
    */

    private function generarPdf(Venta $venta)
    {
        $venta->load([
            'usuario',
            'detalles.medicamento',
            'cliente',
            'receta',
            'responsableAutorizacion',
        ]);

        $totales = $this->calcularTotalesComprobante(
            $venta
        );

        $tituloComprobante =
            $venta->tipo_comprobante === 'factura'
                ? 'FACTURA SIMULADA'
                : 'BOLETA SIMULADA';

        $rutaLogo = public_path(
            'images/logo-inacap.png'
        );

        $logoInacap = null;

        if (
            is_file($rutaLogo) &&
            is_readable($rutaLogo)
        ) {

            $contenidoLogo = file_get_contents(
                $rutaLogo
            );

            if ($contenidoLogo !== false) {

                $logoInacap = 'data:image/png;base64,'
                    . base64_encode($contenidoLogo);
            }
        }

        return Pdf::loadView('pdf.venta', [

            'venta' => $venta,

            'totales' => $totales,

            'tituloComprobante' =>
                $tituloComprobante,

            'logoInacap' => $logoInacap,

            'fechaGeneracion' => now(),

            'paciente' => $venta->cliente,

            'receta' => $venta->receta,

            'responsableAutorizacion' =>
                $venta->responsableAutorizacion,

            'fechaAutorizacion' =>
                $venta->fecha_autorizacion,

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
    | Validar paciente y receta
    |--------------------------------------------------------------------------
    */

    private function obtenerRecetaValidada(
        array $datos
    ): ?Receta {

        if (empty($datos['receta_id'])) {
            return null;
        }

        $receta = Receta::whereKey($datos['receta_id'])
            ->lockForUpdate()
            ->firstOrFail();

        if (
            $receta->paciente_id !== null ||
            !$receta->titular_rut ||
            $this->normalizarRutComercial($receta->titular_rut)
                !== ($datos['titular_rut'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'receta_id' => 'La receta no pertenece al titular seleccionado.',
            ]);
        }

        if ($receta->estado !== 'vigente') {

            throw ValidationException::withMessages([
                'receta_id' =>
                    'La receta no se encuentra vigente.',
            ]);
        }

        if (
            !$receta->fecha_emision ||
            !$receta->fecha_vencimiento ||

            Carbon::parse($receta->fecha_emision)
                ->startOfDay()
                ->gt(Carbon::today()) ||

            Carbon::parse($receta->fecha_vencimiento)
                ->startOfDay()
                ->lt(Carbon::today())
        ) {

            throw ValidationException::withMessages([
                'receta_id' =>
                    'La receta está fuera de su período de vigencia.',
            ]);
        }

        return $receta;
    }

    /*
    |--------------------------------------------------------------------------
    | Validar condición de venta del medicamento
    |--------------------------------------------------------------------------
    */

    private function validarMedicamentoConReceta(
        Request $request,
        Medicamento $medicamento,
        ?Receta $receta
    ): void {

        $requiereReceta =
            $medicamento->requiere_receta ||
            $medicamento->es_controlado;

        $esQuimicoFarmaceutico =
            $request->user()->rol?->nombre ===
            'Quimico Farmaceutico';

        // Bloquear medicamentos sujetos a receta
        // cuando no exista una prescripción.

        if ($requiereReceta && !$receta) {

            throw ValidationException::withMessages([
                'items' =>
                    'El medicamento "'
                    . $medicamento->nombre
                    . '" requiere una receta médica compatible.',
            ]);
        }

        // Las ventas libres mantienen su funcionamiento.

        if (!$receta) {
            return;
        }

        // Validar tipo de receta exigido.

        if ($requiereReceta) {

            if (
                !$medicamento->tipo_receta ||
                $receta->tipo_receta !==
                    $medicamento->tipo_receta
            ) {

                throw ValidationException::withMessages([
                    'receta_id' =>
                        'La receta no es compatible con el medicamento "'
                        . $medicamento->nombre
                        . '".',
                ]);
            }
        }

        // Validaciones adicionales para controlados.

        if ($medicamento->es_controlado) {

            if (
                !$medicamento->requiere_receta ||

                !in_array(
                    $medicamento->tipo_control,
                    [
                        'estupefaciente',
                        'psicotropico',
                    ],
                    true
                ) ||

                !in_array(
                    $receta->tipo_receta,
                    [
                        'retenida',
                        'cheque',
                    ],
                    true
                )
            ) {

                throw ValidationException::withMessages([
                    'items' =>
                        'La clasificación del medicamento controlado no es válida.',
                ]);
            }

            if (!$esQuimicoFarmaceutico) {

                throw ValidationException::withMessages([
                    'items' =>
                        'La venta de medicamentos controlados debe ser realizada por un químico farmacéutico.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validar recetas sujetas a retención
    |--------------------------------------------------------------------------
    */

    private function validarRetencion(
        Request $request,
        ?Receta $receta
    ): bool {

        if (!$receta) {
            return false;
        }

        $requiereRetencion = in_array(
            $receta->tipo_receta,
            [
                'retenida',
                'cheque',
            ],
            true
        );

        if (!$requiereRetencion) {
            return false;
        }

        if (
            !$receta->rut_prescriptor ||

            !in_array(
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

        if (
            $request->user()->rol?->nombre !==
            'Quimico Farmaceutico'
        ) {

            throw ValidationException::withMessages([
                'receta_id' =>
                    'La receta debe ser validada por un químico farmacéutico.',
            ]);
        }

        if (
            ($receta->fecha_retencion &&
                !$receta->retenida_por) ||

            (!$receta->fecha_retencion &&
                $receta->retenida_por)
        ) {

            throw ValidationException::withMessages([
                'receta_id' =>
                    'El registro de retención está incompleto y debe ser revisado.',
            ]);
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar venta simulada
    |--------------------------------------------------------------------------
    */

    private function obtenerBeneficioValidado(array $datos): ?Convenio
    {
        if (empty($datos['convenio_id'])) {
            return null;
        }

        $beneficio = Convenio::whereKey($datos['convenio_id'])
            ->lockForUpdate()
            ->firstOrFail();

        if (!$beneficio->vigente) {
            throw ValidationException::withMessages([
                'convenio_id' => 'El beneficio no se encuentra vigente.',
            ]);
        }

        $porcentaje = $this->precioEnCentavos(
            (string) $beneficio->porcentaje
        );

        if ($porcentaje <= 0 || $porcentaje > 10000) {
            throw ValidationException::withMessages([
                'convenio_id' => 'El porcentaje del beneficio no es válido.',
            ]);
        }

        if ($beneficio->modalidad_acreditacion === 'directa') {

            if (!$beneficio->documento_acreditacion) {
                throw ValidationException::withMessages([
                    'convenio_id' =>
                        'El beneficio no tiene un documento de acreditación configurado.',
                ]);
            }

            if (empty($datos['acreditacion_confirmada'])) {
                throw ValidationException::withMessages([
                    'acreditacion_confirmada' =>
                        'Debe comprobar el documento y confirmar que el cliente cumple los requisitos.',
                ]);
            }

            return $beneficio;
        }

        if ($beneficio->modalidad_acreditacion !== 'afiliacion') {
            throw ValidationException::withMessages([
                'convenio_id' => 'Modalidad de acreditación no válida.',
            ]);
        }

        if (empty($datos['cliente_id'])) {
            throw ValidationException::withMessages([
                'cliente_id' =>
                    'Este beneficio requiere un cliente registrado.',
            ]);
        }

        $hoy = now('America/Santiago')->toDateString();

        $afiliacion = DB::table('cliente_convenio')
            ->where('convenio_id', $beneficio->id)
            ->where('cliente_id', $datos['cliente_id'])
            ->where('acreditado', true)
            ->where('activo', true)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->where(function ($consulta) use ($hoy) {
                $consulta->whereNull('fecha_termino')
                    ->orWhereDate('fecha_termino', '>=', $hoy);
            })
            ->lockForUpdate()
            ->first();

        if (!$afiliacion) {
            throw ValidationException::withMessages([
                'convenio_id' =>
                    'El cliente no posee una afiliación vigente para este beneficio.',
            ]);
        }

        return $beneficio;
    }

    private function normalizarRutComercial(string $valor): string
    {
        $rut = strtoupper(preg_replace('/[.\\s-]/', '', $valor));

        if (!preg_match('/^[0-9]{1,8}[0-9K]$/D', $rut)) {
            throw ValidationException::withMessages([
                'titular_rut' => 'Ingrese un RUT válido.',
            ]);
        }

        $numero = ltrim(substr($rut, 0, -1), '0');
        $suma = 0;
        $factor = 2;

        foreach (str_split(strrev($numero)) as $digito) {
            $suma += (int) $digito * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $v = 11 - ($suma % 11);
        $dv = $v === 11 ? '0' : ($v === 10 ? 'K' : (string) $v);

        if (!$numero || substr($rut, -1) !== $dv) {
            throw ValidationException::withMessages([
                'titular_rut' => 'El RUT del titular no es válido.',
            ]);
        }

        return $numero . '-' . $dv;
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            "medio_pago" => [
                "required",
                Rule::in(['efectivo', 'debito', 'credito']),
            ],

            'tipo_comprobante' => [
                'required',
                Rule::in(['boleta', 'factura']),
            ],

            'receptor' => ['exclude_unless:tipo_comprobante,factura', 'required', 'array:rut,razon_social,giro,direccion,comuna,correo'],
            'receptor.rut' => ['exclude_unless:tipo_comprobante,factura', 'required', 'string', 'max:16'],
            'receptor.razon_social' => ['exclude_unless:tipo_comprobante,factura', 'required', 'string', 'max:150'],
            'receptor.giro' => ['exclude_unless:tipo_comprobante,factura', 'required', 'string', 'max:150'],
            'receptor.direccion' => ['exclude_unless:tipo_comprobante,factura', 'required', 'string', 'max:150'],
            'receptor.comuna' => ['exclude_unless:tipo_comprobante,factura', 'required', 'string', 'max:150'],
            'guardar_receptor' => ['nullable', 'boolean'],
            'receptor.correo' => ['exclude_unless:tipo_comprobante,factura', 'nullable', 'email', 'max:254'],

            'cliente_id' => [
                'nullable',
                'integer',
                'exists:clientes,id',
            ],

            'titular_rut' => [
                'nullable',
                'required_with:receta_id',
                'string',
                'max:20',
            ],

            'receta_id' => [
                'nullable',
                'integer',
                'exists:recetas,id',
            ],

            'acreditacion_confirmada' => [
                'nullable',
                'boolean',
            ],

            'convenio_id' => [
                'nullable',
                'integer',
                'exists:convenios,id',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.medicamento_id' => [
                'required',
                'integer',
                'distinct',
                'exists:medicamentos,id',
            ],

            'items.*.cantidad' => [
                'required',
                'integer',
                'min:1',
            ],

        ], [

            'titular_rut.required_with' =>
                'Debe seleccionar el cliente de la receta.',

            'convenio_id.exists' =>
                'El beneficio seleccionado no existe.',

            'items.required' =>
                'Debe agregar al menos un medicamento.',

            'items.*.medicamento_id.distinct' =>
                'No puede repetir medicamentos en la misma venta.',

            'items.*.cantidad.min' =>
                'La cantidad debe ser mayor que cero.',

        ]);

        /*
        |--------------------------------------------------------------------------
        | Obtener servicios del sistema
        |--------------------------------------------------------------------------
        */

        if ($datos['tipo_comprobante'] === 'factura') {
            $rut = strtoupper(preg_replace('/[.\s-]/', '', $datos['receptor']['rut']));
            if (!preg_match('/^[0-9]{1,8}[0-9K]$/D', $rut)) {
                throw ValidationException::withMessages(['receptor.rut' => 'Ingrese un RUT válido.']);
            }
            $numero = substr($rut, 0, -1);
            $suma = 0;
            $factor = 2;
            foreach (str_split(strrev($numero)) as $digito) {
                $suma += (int) $digito * $factor;
                $factor = $factor === 7 ? 2 : $factor + 1;
            }
            $dv = 11 - ($suma % 11);
            $esperado = $dv === 11 ? '0' : ($dv === 10 ? 'K' : (string) $dv);
            if ((int) $numero === 0 || substr($rut, -1) !== $esperado) {
                throw ValidationException::withMessages(['receptor.rut' => 'El dígito verificador del RUT no es válido.']);
            }
            $datos['receptor']['rut'] = $numero . '-' . $esperado;
        }

        $servicioSaldo = app(
            SaldoRecetaService::class
        );

        $inventario = app(
            InventarioService::class
        );

        /*
        |--------------------------------------------------------------------------
        | Ejecutar venta mediante transacción
        |--------------------------------------------------------------------------
        |
        | Si alguna validación falla, se revierte la venta,
        | sus detalles y los movimientos de inventario.
        |
        */

        $ventaId = DB::transaction(function () use (
            $datos,
            $request,
            $servicioSaldo,
            $inventario
        ) {

            /*
            |--------------------------------------------------------------------------
            | Validar receta asociada
            |--------------------------------------------------------------------------
            */

            if (!empty($datos['cliente_id'])) {
                $paciente = Cliente::whereKey($datos['cliente_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$paciente->activo) {
                    throw ValidationException::withMessages([
                        'cliente_id' => 'El cliente seleccionado está inactivo.',
                    ]);
                }
            }

            if (!empty($datos['titular_rut'])) {
                $datos['titular_rut'] = $this->normalizarRutComercial(
                    $datos['titular_rut']
                );

                $cliente = Cliente::where('rut', $datos['titular_rut'])
                    ->where('activo', true)
                    ->lockForUpdate()
                    ->first();

                if (!empty($datos['cliente_id']) &&
                    (int) $datos['cliente_id'] !== (int) ($cliente?->id ?? 0)) {
                    throw ValidationException::withMessages([
                        'cliente_id' => 'El cliente no coincide con el RUT ingresado.',
                    ]);
                }

                $datos['cliente_id'] = $cliente?->id;
            }

            $beneficio = $this->obtenerBeneficioValidado($datos);

            $receta = $this->obtenerRecetaValidada(
                $datos
            );

            $requiereAutorizacion =
                $this->validarRetencion(
                    $request,
                    $receta
                );

            /*
            |--------------------------------------------------------------------------
            | Ordenar medicamentos
            |--------------------------------------------------------------------------
            */

            $items = collect($datos['items'])
                ->sortBy('medicamento_id')
                ->values();

            $detalles = [];

            $totalCentavos = 0;

            /*
            |--------------------------------------------------------------------------
            | Validar medicamentos y calcular importes
            |--------------------------------------------------------------------------
            */

            foreach ($items as $item) {

                $medicamento = Medicamento::whereKey(
                    $item['medicamento_id']
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$medicamento->activo) {

                    throw ValidationException::withMessages([
                        'items' =>
                            'Uno de los medicamentos seleccionados está inactivo.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Validar prescripción
                |--------------------------------------------------------------------------
                */

                $this->validarMedicamentoConReceta(
                    $request,
                    $medicamento,
                    $receta
                );

                if ($medicamento->es_controlado) {

                    $requiereAutorizacion = true;
                }

                /*
                |--------------------------------------------------------------------------
                | Validar saldo compartido de receta
                |--------------------------------------------------------------------------
                */

                if ($receta) {

                    $saldo = $servicioSaldo->obtener(
                        $receta,
                        (int) $medicamento->id
                    );

                    if ($saldo['prescrita'] <= 0) {

                        throw ValidationException::withMessages([
                            'items' =>
                                'El medicamento "'
                                . $medicamento->nombre
                                . '" no está incluido en la receta seleccionada.',
                        ]);
                    }

                    if (
                        $item['cantidad'] >
                        $saldo['disponible']
                    ) {

                        throw ValidationException::withMessages([
                            'items' =>
                                'La cantidad solicitada de "'
                                . $medicamento->nombre
                                . '" supera el saldo de la receta. '
                                . 'Prescritas: '
                                . $saldo['prescrita']
                                . '. Vendidas: '
                                . $saldo['vendida']
                                . '. Dispensadas: '
                                . $saldo['dispensada']
                                . '. Disponibles: '
                                . $saldo['disponible']
                                . ' unidades.',
                        ]);
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Obtener precio directamente desde MySQL
                |--------------------------------------------------------------------------
                */

                $precio = $medicamento->precio_venta;

                if (
                    $precio === null ||

                    $this->precioEnCentavos(
                        (string) $precio
                    ) <= 0
                ) {

                    throw ValidationException::withMessages([
                        'items' =>
                            'El medicamento "'
                            . $medicamento->nombre
                            . '" no tiene un precio de venta válido configurado.',
                    ]);
                }

                $precioCentavos =
                    $this->precioEnCentavos(
                        (string) $precio
                    );

                // Evitar importes superiores al máximo
                // permitido por la base de datos.

                if (
                    $item['cantidad'] >

                    intdiv(
                        999999999999 - $totalCentavos,
                        $precioCentavos
                    )
                ) {

                    throw ValidationException::withMessages([
                        'items' =>
                            'El total de la venta supera el máximo permitido.',
                    ]);
                }

                $subtotalCentavos =
                    $precioCentavos *
                    $item['cantidad'];

                $totalCentavos += $subtotalCentavos;

                $detalles[] = [

                    'medicamento' => $medicamento,

                    'cantidad' => (int) $item['cantidad'],

                    'precio_unitario' =>
                        $this->formatearImporte(
                            $precioCentavos
                        ),

                    'subtotal' =>
                        $this->formatearImporte(
                            $subtotalCentavos
                        ),
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Registrar venta simulada
            |--------------------------------------------------------------------------
            */

            $caja = app(\App\Services\CajaService::class)
                ->obtenerCajaParaVenta($request->user()->id);

            $porcentajeBeneficio = $beneficio
                ? $this->precioEnCentavos((string) $beneficio->porcentaje)
                : 0;

            $descuentoCentavos = intdiv(
                ($totalCentavos * $porcentajeBeneficio) + 5000,
                10000
            );

            $totalFinalCentavos = $totalCentavos - $descuentoCentavos;

            if ($totalFinalCentavos <= 0) {
                throw ValidationException::withMessages([
                    'convenio_id' => 'El total a pagar debe ser mayor que cero.',
                ]);
            }

            if ($datos['tipo_comprobante'] === 'factura' && !empty($datos['guardar_receptor'])) {
                if (DB::table('clientes_facturacion')->where('rut', $datos['receptor']['rut'])->where('activo', false)->exists()) {
                    throw ValidationException::withMessages(['receptor.rut' => 'Cliente desactivado. Solicite su reactivación o desmarque guardar cliente.']);
                }
                DB::table('clientes_facturacion')->upsert([array_merge($datos['receptor'], ['correo' => $datos['receptor']['correo'] ?? null, 'created_at' => now(), 'updated_at' => now()])], ['rut'], ['razon_social','giro','direccion','comuna','correo','updated_at']);
            }
            $venta = Venta::create([
                "caja_id" => $caja->id,
                "medio_pago" => $datos["medio_pago"],

                'user_id' =>
                    $request->user()->id,

                'fecha_venta' => now(),

                'tipo_comprobante' =>
                    $datos['tipo_comprobante'],

                'cliente_id' =>
                    $datos['cliente_id'] ?? null,

                'receta_id' =>
                    $receta?->id,

                'autorizado_por' =>
                    $requiereAutorizacion
                        ? $request->user()->id
                        : null,

                'fecha_autorizacion' =>
                    $requiereAutorizacion
                        ? now()
                        : null,

                'receptor' => $datos['tipo_comprobante'] === 'factura'
                    ? $datos['receptor']
                    : null,

                'convenio_id' => $beneficio?->id,

                'convenio' => $beneficio ? mb_substr($beneficio->nombre, 0, 100) : null,

                'beneficio_tipo' => $beneficio?->tipo,

                'beneficio_institucion' => $beneficio?->institucion,

                'beneficio_porcentaje' => $beneficio?->porcentaje,

                'beneficio_modalidad' =>
                    $beneficio?->modalidad_acreditacion,

                'beneficio_documento' =>
                    $beneficio?->documento_acreditacion,

                'beneficio_acreditado' =>
                    $beneficio !== null,

                'beneficio_verificado_por' =>
                    $beneficio?->modalidad_acreditacion === 'directa'
                        ? $request->user()->id
                        : null,

                'beneficio_fecha_verificacion' =>
                    $beneficio !== null ? now() : null,


                'descuento' => $this->formatearImporte(
                    $descuentoCentavos
                ),

                'total' => $this->formatearImporte(
                    $totalFinalCentavos
                ),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Registrar detalles y descontar inventario por ubicación
            |--------------------------------------------------------------------------
            |
            | Las ventas utilizan exclusivamente el stock
            | de la vitrina de farmacia privada.
            |
            | InventarioService se encarga de validar el stock,
            | aplicar FEFO y registrar los movimientos.
            |
            */

            foreach ($detalles as $detalle) {

                DetalleVenta::create([

                    'venta_id' => $venta->id,

                    'medicamento_id' =>
                        $detalle['medicamento']->id,

                    'cantidad' =>
                        $detalle['cantidad'],

                    'precio_unitario' =>
                        $detalle['precio_unitario'],

                    'subtotal' =>
                        $detalle['subtotal'],
                ]);

                /*
                |--------------------------------------------------------------------------
                | Construir motivo del movimiento
                |--------------------------------------------------------------------------
                */

                $motivo =
                    'Venta simulada '
                    . $venta->codigo_interno;

                if ($receta) {

                    $motivo .= ' - Receta '
                        . $receta->codigo_receta;
                }

                if (
                    $detalle['medicamento']
                        ->es_controlado
                ) {

                    $motivo .=
                        ' - Medicamento controlado';
                }

                /*
                |--------------------------------------------------------------------------
                | Registrar salida desde vitrina privada
                |--------------------------------------------------------------------------
                */

                try {

                    $inventario->registrarSalida(
                        (int) $detalle['medicamento']->id,
                        (int) $detalle['cantidad'],
                        'privada',
                        (int) $request->user()->id,
                        $motivo,
                        'PRI-VIT-001'
                    );

                } catch (ValidationException $e) {

                    throw ValidationException::withMessages([
                        'items' =>
                            $detalle['medicamento']->nombre
                            . ': '
                            . collect($e->errors())
                                ->flatten()
                                ->implode(' '),
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Registrar retención de receta
            |--------------------------------------------------------------------------
            */

            if ($receta) {

                if (
                    in_array(
                        $receta->tipo_receta,
                        [
                            'retenida',
                            'cheque',
                        ],
                        true
                    ) &&

                    !$receta->fecha_retencion
                ) {

                    $receta->fecha_retencion = now();

                    $receta->retenida_por =
                        $request->user()->id;

                    $receta->save();
                }

                /*
                |--------------------------------------------------------------------------
                | Actualizar estado de la receta
                |--------------------------------------------------------------------------
                */

                if (
                    $servicioSaldo->estaAgotada(
                        $receta
                    )
                ) {

                    $receta->estado = 'utilizada';

                    $receta->save();
                }
            }

            return $venta->id;
        }, 3);

        /*
        |--------------------------------------------------------------------------
        | Confirmar registro exitoso
        |--------------------------------------------------------------------------
        */

        $mensaje =
            'Venta simulada registrada correctamente. '
            . 'Inventario de vitrina actualizado.';

        if (!empty($datos['receta_id'])) {

            $mensaje .=
                ' Prescripción validada y saldo actualizado.';
        }

        return redirect()
            ->route('ventas.comprobante', ['venta' => $ventaId, 'descargar' => 1])
            ->with(
                'success',
                $mensaje
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Convertir importes a centavos
    |--------------------------------------------------------------------------
    */

    private function precioEnCentavos(
        string $precio
    ): int {

        $precio = trim($precio);

        $esNegativo = str_starts_with(
            $precio,
            '-'
        );

        $precio = ltrim($precio, '-');

        $partes = explode('.', $precio, 2);

        $entero = (int) $partes[0];

        $decimales = substr(
            str_pad(
                $partes[1] ?? '',
                2,
                '0'
            ),
            0,
            2
        );

        $importe =
            ($entero * 100) +
            (int) $decimales;

        return $esNegativo
            ? -$importe
            : $importe;
    }

    /*
    |--------------------------------------------------------------------------
    | Formatear importes con dos decimales
    |--------------------------------------------------------------------------
    */

    private function formatearImporte(
        int $centavos
    ): string {

        $signo = $centavos < 0
            ? '-'
            : '';

        $centavos = abs($centavos);

        return $signo . sprintf(
            '%d.%02d',
            intdiv($centavos, 100),
            $centavos % 100
        );
    }
}