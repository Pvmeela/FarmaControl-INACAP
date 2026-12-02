<?php

namespace App\Services;

use App\Models\OrdenCompra;
use App\Models\Proveedor;
use App\Models\Medicamento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\RecepcionCompra;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

class CompraService
{
    public function __construct(
        private InventarioService $inventario
        ) {}

    public function crearOrden(
        array $datos,
        string $entorno,
        int $usuarioId
    ): OrdenCompra {

        $this->inventario->validarEntorno($entorno);

        return DB::transaction(function () use (
            $datos,
            $entorno,
            $usuarioId
        ) {
            $proveedor = Proveedor::whereKey(
                $datos['proveedor_id']
            )->lockForUpdate()->firstOrFail();

            if (!$proveedor->activo) {
                throw ValidationException::withMessages([
                    'proveedor_id' => 'El proveedor no está activo.',
                ]);
            }

            $orden = OrdenCompra::create([
                'numero_orden' => 'OC-'
                    . strtoupper($entorno)
                    . '-'
                    . Str::ulid(),

                'proveedor_id' => $proveedor->id,
                'user_id' => $usuarioId,
                'entorno' => $entorno,
                'fecha_emision' => now()->toDateString(),

                'fecha_entrega_estimada' =>
                    $datos['fecha_entrega_estimada'] ?? null,

                'estado' => 'borrador',
                'subtotal' => 0,
                'impuesto' => 0,
                'total' => 0,

                'observaciones' =>
                    $datos['observaciones'] ?? null,
            ]);

            $subtotalCentavos = 0;

            foreach ($datos['detalles'] as $detalle) {

                $medicamento = Medicamento::whereKey(
                    $detalle['medicamento_id']
                )->where('activo', true)->first();

                if (!$medicamento) {
                    throw ValidationException::withMessages([
                        'detalles' =>
                            'Todos los medicamentos deben estar activos.',
                    ]);
                }

                $cantidad = (int) $detalle['cantidad'];

                $precioCentavos = (int) round(
                    $detalle['precio_unitario'] * 100
                );

                $importeCentavos = $cantidad * $precioCentavos;

                $orden->detalles()->create([
                    'medicamento_id' => $medicamento->id,
                    'cantidad_solicitada' => $cantidad,
                    'cantidad_recibida' => 0,
                    'precio_unitario' => $precioCentavos / 100,
                    'subtotal' => $importeCentavos / 100,

                    'observaciones' =>
                        $detalle['observaciones'] ?? null,
                ]);

                $subtotalCentavos += $importeCentavos;
            }

            $impuestoCentavos = (int) round(
                $subtotalCentavos * 0.19
            );

            $orden->update([
                'subtotal' => $subtotalCentavos / 100,
                'impuesto' => $impuestoCentavos / 100,
                'total' => (
                    $subtotalCentavos + $impuestoCentavos
                ) / 100,
            ]);

            return $orden->load([
                'proveedor',
                'detalles.medicamento',
            ]);

        }, 3);
    }

    public function emitirOrden(
        int $ordenId,
        string $entorno
    ): OrdenCompra {

        $this->inventario->validarEntorno($entorno);

        return DB::transaction(function () use (
            $ordenId,
            $entorno
        ) {
            $orden = OrdenCompra::whereKey($ordenId)
                ->where('entorno', $entorno)
                ->lockForUpdate()
                ->firstOrFail();

            if ($orden->estado !== 'borrador') {
                throw ValidationException::withMessages([
                    'estado' =>
                        'Solo se pueden emitir órdenes en borrador.',
                ]);
            }

            $proveedor = Proveedor::whereKey(
                $orden->proveedor_id
            )->lockForUpdate()->firstOrFail();

            if (!$proveedor->activo) {
                throw ValidationException::withMessages([
                    'proveedor_id' =>
                        'El proveedor no está activo.',
                ]);
            }

            if (!$orden->detalles()->exists()) {
                throw ValidationException::withMessages([
                    'detalles' =>
                        'La orden debe contener medicamentos.',
                ]);
            }

            $orden->update([
                'estado' => 'emitida',
                'fecha_emision' => now()->toDateString(),
            ]);

            return $orden->refresh();

        }, 3);
    }

    public function cancelarOrden(
        int $ordenId,
        string $entorno
    ): OrdenCompra {

        $this->inventario->validarEntorno($entorno);

        return DB::transaction(function () use (
            $ordenId,
            $entorno
        ) {
            $orden = OrdenCompra::whereKey($ordenId)
                ->where('entorno', $entorno)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array(
                $orden->estado,
                ['borrador', 'emitida'],
                true
            )) {
                throw ValidationException::withMessages([
                    'estado' =>
                        'No se puede cancelar esta orden.',
                ]);
            }

            if ($orden->detalles()
                ->where('cantidad_recibida', '>', 0)
                ->exists()) {

                throw ValidationException::withMessages([
                    'estado' =>
                        'La orden tiene medicamentos recibidos.',
                ]);
            }

            $orden->update([
                'estado' => 'cancelada',
            ]);

            return $orden->refresh();

        }, 3);
    }
    public function recepcionarMedicamento(
        int $ordenId,
        array $datos,
        string $entorno,
        int $usuarioId
    ): OrdenCompra {

        $this->inventario->validarEntorno($entorno);

        $datos = Validator::make($datos, [
            'detalle_orden_compra_id' => 'required|integer',
            'cantidad' => 'required|integer|min:1|max:2147483647',
            'numero_lote' => 'required|string|max:100',
            'fecha_vencimiento' => 'required|date_format:Y-m-d|after:today',
            'fecha_recepcion' => 'required|date_format:Y-m-d|before_or_equal:today',
            'numero_documento' => 'nullable|string|max:100',
            'observaciones' => 'nullable|string|max:2000',
        ])->validate();

        return DB::transaction(function () use (
            $ordenId,
            $datos,
            $entorno,
            $usuarioId
        ) {

            $orden = OrdenCompra::whereKey($ordenId)
                ->where('entorno', $entorno)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($orden->estado, [
                'emitida',
                'recepcion_parcial',
            ], true)) {
                throw ValidationException::withMessages([
                    'estado' =>
                        'La orden no admite recepciones.',
                ]);
            }

            $detalle = $orden->detalles()
                ->whereKey($datos['detalle_orden_compra_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $cantidad = (int) $datos['cantidad'];

            $pendiente = $detalle->cantidad_solicitada
                - $detalle->cantidad_recibida;

            if ($cantidad > $pendiente) {
                throw ValidationException::withMessages([
                    'cantidad' =>
                        'La cantidad supera el saldo pendiente.',
                ]);
            }

            $medicamento = Medicamento::whereKey(
                $detalle->medicamento_id
            )->lockForUpdate()->firstOrFail();

            if (!$medicamento->activo) {
                throw ValidationException::withMessages([
                    'medicamento_id' =>
                        'El medicamento está inactivo.',
                ]);
            }

            $numeroLote = trim($datos['numero_lote']);

            if ($numeroLote === '') {
                throw ValidationException::withMessages([
                    'numero_lote' =>
                        'Debes ingresar un número de lote.',
                ]);
            }

            $vencimiento = Carbon::parse(
                $datos['fecha_vencimiento']
            )->startOfDay();

            $lote = Lote::where(
                'medicamento_id',
                $medicamento->id
            )
                ->where('entorno', $entorno)
                ->where('numero_lote', $numeroLote)
                ->lockForUpdate()
                ->first();

            $motivo = 'Recepción orden de compra '
                . $orden->numero_orden;

            if ($lote) {

                if (!$lote->fecha_vencimiento
                    ->isSameDay($vencimiento)) {

                    throw ValidationException::withMessages([
                        'fecha_vencimiento' =>
                            'La fecha no coincide con el lote existente.',
                    ]);
                }

                $this->inventario->incrementarExistencias(
                    $lote->id,
                    $cantidad,
                    $entorno,
                    $usuarioId,
                    $motivo
                );

            } else {

                $lote = Lote::create([
                    'medicamento_id' => $medicamento->id,
                    'entorno' => $entorno,
                    'numero_lote' => $numeroLote,
                    'fecha_vencimiento' => $datos['fecha_vencimiento'],
                    'fecha_recepcion' => $datos['fecha_recepcion'],
                    'cantidad_inicial' => $cantidad,
                    'cantidad_disponible' => $cantidad,
                ]);

                $stock = $this->inventario->registrarEntrada(
                    $lote,
                    $entorno
                );

                MovimientoInventario::create([
                    'lote_id' => $lote->id,
                    'ubicacion_id' => $stock->ubicacion_id,
                    'user_id' => $usuarioId,
                    'tipo' => 'entrada',
                    'cantidad' => $cantidad,
                    'stock_anterior' => 0,
                    'stock_posterior' => $cantidad,
                    'motivo' => $motivo,
                ]);
            }

            RecepcionCompra::create([
                'detalle_orden_compra_id' => $detalle->id,
                'lote_id' => $lote->id,
                'user_id' => $usuarioId,
                'cantidad_recibida' => $cantidad,
                'fecha_recepcion' => $datos['fecha_recepcion'],
                'numero_documento' =>
                    $datos['numero_documento'] ?? null,
                'observaciones' =>
                    $datos['observaciones'] ?? null,
            ]);

            $detalle->cantidad_recibida += $cantidad;
            $detalle->save();

            $tienePendientes = $orden->detalles()
                ->whereColumn(
                    'cantidad_recibida',
                    '<',
                    'cantidad_solicitada'
                )->exists();

            $orden->update([
                'estado' => $tienePendientes
                    ? 'recepcion_parcial'
                    : 'recepcion_completa',
            ]);

            return $orden->refresh()->load([
                'proveedor',
                'detalles.medicamento',
                'detalles.recepciones.lote',
            ]);

        }, 3);
    }

}