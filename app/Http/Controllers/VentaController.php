<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Models\DetalleVenta;
use App\Models\Medicamento;
use App\Models\Paciente;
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

    public function index(Request $request)
    {
        $ventas = Venta::with([
            'usuario',
            'detalles.medicamento',
            'paciente',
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
                'es_controlado',
                'tipo_control',
                'requiere_receta',
                'tipo_receta',
            ]);

        $pacientes = Paciente::where('activo', true)
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get([
                'id',
                'rut',
                'nombres',
                'apellidos',
                'codigo_paciente',
            ]);

        $recetas = Receta::with([
            'detalles.medicamento',
        ])
            ->whereHas('paciente', function ($consulta) {
                $consulta->where('activo', true);
            })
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

        return Inertia::render('Ventas/Index', [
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
            'paciente',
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
            ($totalCentavos * 100) + 5950,
            11900
        ) * 100;

        if ($totalCentavos % 100 !== 0) {
            $netoCentavos = intdiv(($totalCentavos * 100) + 59, 119);
        }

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
            'paciente',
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

            'paciente' => $venta->paciente,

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

        // Bloquear primero el paciente y después la receta.
        // Mantiene el orden utilizado en dispensaciones.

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
                    'La receta no pertenece al paciente seleccionado.',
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

    public function store(Request $request)
    {
        $datos = $request->validate([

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
            'receptor.correo' => ['exclude_unless:tipo_comprobante,factura', 'nullable', 'email', 'max:254'],

            'paciente_id' => [
                'nullable',
                'required_with:receta_id',
                'integer',
                'exists:pacientes,id',
            ],

            'receta_id' => [
                'nullable',
                'required_with:paciente_id',
                'integer',
                'exists:recetas,id',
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

            'paciente_id.required_with' =>
                'Debe seleccionar el paciente de la receta.',

            'receta_id.required_with' =>
                'Debe seleccionar una receta médica.',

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

            $venta = Venta::create([

                'user_id' =>
                    $request->user()->id,

                'fecha_venta' => now(),

                'tipo_comprobante' =>
                    $datos['tipo_comprobante'],

                'paciente_id' =>
                    $receta?->paciente_id,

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

                'receptor' => $datos['tipo_comprobante'] === 'factura' ? $datos['receptor'] : null,

                'convenio' => null,

                'descuento' => 0,

                'total' =>
                    $this->formatearImporte(
                        $totalCentavos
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
                    'Venta simulada #'
                    . $venta->id;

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