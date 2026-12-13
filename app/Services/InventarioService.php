<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Models\StockUbicacion;
use App\Models\TransferenciaInventario;
use App\Models\Ubicacion;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    /**
     * Validar el entorno de trabajo.
     */
    public function validarEntorno(string $entorno): void
    {
        if (! in_array($entorno, ['privada', 'cesfam'], true)) {
            throw ValidationException::withMessages([
                'entorno' => 'El entorno seleccionado no es válido.',
            ]);
        }
    }

    /**
     * Obtener la bodega del entorno seleccionado.
     */
    public function obtenerBodega(string $entorno): Ubicacion
    {
        $this->validarEntorno($entorno);

        $codigo = $entorno === 'privada'
            ? 'PRI-BOD-001'
            : 'CES-BOD-001';

        return $this->obtenerUbicacion($codigo, $entorno);
    }

    /**
     * Obtener la ubicación desde donde se entregan
     * los medicamentos al cliente o paciente.
     */
    public function obtenerUbicacionSalida(
        string $entorno
    ): Ubicacion {
        $this->validarEntorno($entorno);

        $codigo = $entorno === 'privada'
            ? 'PRI-VIT-001'
            : 'CES-DIS-001';

        return $this->obtenerUbicacion($codigo, $entorno);
    }

    /**
     * Obtener una ubicación activa del entorno.
     */
    public function obtenerUbicacion(
        string $codigo,
        string $entorno
    ): Ubicacion {
        $this->validarEntorno($entorno);

        $ubicacion = Ubicacion::where('codigo', $codigo)
            ->where('entorno', $entorno)
            ->where('activo', true)
            ->first();

        if (! $ubicacion) {
            throw ValidationException::withMessages([
                'ubicacion' => 'La ubicación no está disponible.',
            ]);
        }

        return $ubicacion;
    }

    /**
     * Consultar el stock físico total de un medicamento
     * dentro de un entorno.
     */
    public function stockTotal(
        int $medicamentoId,
        string $entorno
    ): int {
        $this->validarEntorno($entorno);

        return (int) StockUbicacion::query()
            ->whereHas('ubicacion', function ($query) use ($entorno) {
                $query->where('entorno', $entorno);
            })
            ->whereHas('lote', function ($query) use ($medicamentoId) {
                $query->where('medicamento_id', $medicamentoId);
            })
            ->sum('cantidad');
    }

    /**
     * Consultar el stock físico de un medicamento
     * en una ubicación específica.
     */
    public function stockPorUbicacion(
        int $medicamentoId,
        string $codigo,
        string $entorno
    ): int {
        $ubicacion = $this->obtenerUbicacion(
            $codigo,
            $entorno
        );

        return (int) StockUbicacion::query()
            ->where('ubicacion_id', $ubicacion->id)
            ->whereHas('lote', function ($query) use ($medicamentoId) {
                $query->where('medicamento_id', $medicamentoId);
            })
            ->sum('cantidad');
    }

    /**
     * Asignar las existencias iniciales de un lote
     * a la bodega del entorno seleccionado.
     */
    public function registrarEntrada(
        Lote $lote,
        string $entorno
    ): StockUbicacion {

        return DB::transaction(function () use ($lote, $entorno) {

            $bodega = $this->obtenerBodega($entorno);

            $lote = Lote::whereKey($lote->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lote->entorno !== $entorno) {
                throw ValidationException::withMessages([
                    'lote' => 'El lote pertenece a otro entorno.',
                ]);
            }
            if ($lote->stocks()->exists()) {
                throw ValidationException::withMessages([
                    'lote' => 'El lote ya tiene existencias asignadas.',
                ]);
            }

            return StockUbicacion::create([
                'lote_id' => $lote->id,
                'ubicacion_id' => $bodega->id,
                'cantidad' => $lote->cantidad_disponible,
            ]);
        });
    }

    public function incrementarExistencias(
        int $loteId,
        int $cantidad,
        string $entorno,
        int $usuarioId,
        string $motivo
    ): StockUbicacion {

        $this->validarEntorno($entorno);

        if ($cantidad <= 0) {
            throw ValidationException::withMessages([
                'cantidad' => 'La cantidad debe ser mayor que cero.',
            ]);
        }

        return DB::transaction(function () use (
            $loteId,
            $cantidad,
            $entorno,
            $usuarioId,
            $motivo
        ) {
            $referencia = Lote::whereKey($loteId)
                ->where('entorno', $entorno)
                ->firstOrFail();

            $medicamento = Medicamento::whereKey(
                $referencia->medicamento_id
            )->lockForUpdate()->firstOrFail();

            if (!$medicamento->activo) {
                throw ValidationException::withMessages([
                    'medicamento_id' =>
                        'El medicamento está inactivo.',
                ]);
            }

            $lote = Lote::whereKey($loteId)
                ->where('entorno', $entorno)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lote->fecha_vencimiento->lte(Carbon::today())) {
                throw ValidationException::withMessages([
                    'lote' => 'No se puede ingresar un lote vencido.',
                ]);
            }

            $bodega = $this->obtenerBodega($entorno);

            $stockAnterior = (int) $lote->cantidad_disponible;

            $totalUbicaciones = (int) $lote->stocks()
                ->sum('cantidad');

            if ($stockAnterior !== $totalUbicaciones) {
                throw ValidationException::withMessages([
                    'cantidad' =>
                        'Se detectó una diferencia de stock en el lote.',
                ]);
            }

            $stock = StockUbicacion::where(
                'lote_id',
                $lote->id
            )
                ->where('ubicacion_id', $bodega->id)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $stock = StockUbicacion::create([
                    'lote_id' => $lote->id,
                    'ubicacion_id' => $bodega->id,
                    'cantidad' => 0,
                ]);
            }

            $stock->cantidad += $cantidad;
            $stock->save();

            $lote->cantidad_inicial += $cantidad;
            $lote->cantidad_disponible += $cantidad;
            $lote->save();

            MovimientoInventario::create([
                'lote_id' => $lote->id,
                'ubicacion_id' => $bodega->id,
                'user_id' => $usuarioId,
                'tipo' => 'entrada',
                'cantidad' => $cantidad,
                'stock_anterior' => $stockAnterior,
                'stock_posterior' => $lote->cantidad_disponible,
                'motivo' => $motivo,
            ]);

            return $stock;

        }, 3);
    }

    /**
     * Registrar una salida de medicamentos aplicando FEFO.
     */
    public function registrarSalida(
        int $medicamentoId,
        int $cantidad,
        string $entorno,
        int $usuarioId,
        string $motivo,
        ?string $codigoUbicacion = null
    ): array {

        $this->validarEntorno($entorno);

        if ($cantidad <= 0) {
            throw ValidationException::withMessages([
                'cantidad' => 'La cantidad debe ser mayor que cero.',
            ]);
        }

        return DB::transaction(function () use (
            $medicamentoId,
            $cantidad,
            $entorno,
            $usuarioId,
            $motivo,
            $codigoUbicacion
        ) {

            // Bloquear el medicamento.
            $medicamento = Medicamento::whereKey($medicamentoId)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $medicamento->activo) {
                throw ValidationException::withMessages([
                    'medicamento_id' => 'El medicamento está inactivo.',
                ]);
            }

            // Identificar la ubicación de salida.
            $ubicacion = $codigoUbicacion === null
                ? $this->obtenerUbicacionSalida($entorno)
                : $this->obtenerUbicacion(
                    $codigoUbicacion,
                    $entorno
                );

            if ($ubicacion->tipo === 'carro_unidosis') {
                throw ValidationException::withMessages(['ubicacion' => 'Utilice el módulo unidosis.']);
            }

            // Obtener lotes utilizables aplicando FEFO.
            $lotes = Lote::where('medicamento_id', $medicamentoId)
                ->where('entorno', $entorno)
                ->whereDate('fecha_vencimiento', '>', Carbon::today())
                ->orderBy('fecha_vencimiento')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $existencias = [];

            foreach ($lotes as $lote) {
                $stock = StockUbicacion::where('lote_id', $lote->id)
                    ->where('ubicacion_id', $ubicacion->id)
                    ->where('cantidad', '>', 0)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $existencias[] = [
                        'lote' => $lote,
                        'stock' => $stock,
                    ];
                }
            }

            // Calcular el stock disponible en la ubicación.
            $disponible = collect($existencias)->sum(
                fn ($item) => $item['stock']->cantidad
            );

            if ($disponible < $cantidad) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Stock insuficiente en la ubicación. Disponible: '
                        .$disponible.' unidades.',
                ]);
            }

            $pendiente = $cantidad;
            $salidas = [];

            foreach ($existencias as $item) {

                if ($pendiente <= 0) {
                    break;
                }

                $lote = $item['lote'];
                $stock = $item['stock'];

                $stockAnterior = $lote->cantidad_disponible;

                $retirada = min(
                    $stock->cantidad,
                    $pendiente
                );

                // Comprobar la consistencia del inventario.
                $totalUbicaciones = (int) $lote->stocks()
                    ->sum('cantidad');

                if ($stockAnterior !== $totalUbicaciones) {
                    throw ValidationException::withMessages([
                        'cantidad' => 'Se detectó una diferencia de stock en el lote.',
                    ]);
                }

                // Descontar existencias de la ubicación.
                $stock->cantidad -= $retirada;
                $stock->save();

                // Actualizar el stock total del lote.
                $lote->cantidad_disponible -= $retirada;
                $lote->save();

                // Registrar el movimiento.
                MovimientoInventario::create([
                    'lote_id' => $lote->id,
                    'ubicacion_id' => $ubicacion->id,
                    'user_id' => $usuarioId,
                    'tipo' => 'salida',
                    'cantidad' => $retirada,
                    'stock_anterior' => $stockAnterior,
                    'stock_posterior' => $lote->cantidad_disponible,
                    'motivo' => $motivo,
                ]);

                $salidas[] = [
                    'lote_id' => $lote->id,
                    'ubicacion_id' => $ubicacion->id,
                    'cantidad' => $retirada,
                ];

                $pendiente -= $retirada;
            }

            return $salidas;

        }, 3);
    }

    /**
     * Transferir existencias entre ubicaciones
     * pertenecientes al mismo entorno.
     */
    public function transferir(
        int $loteId,
        int $origenId,
        int $destinoId,
        int $cantidad,
        string $entorno,
        int $usuarioId,
        string $motivo,
        bool $reposicionCarroParo = false,
        bool $reservaUnidosis = false
    ): TransferenciaInventario {

        $this->validarEntorno($entorno);

        if ($cantidad <= 0) {
            throw ValidationException::withMessages([
                'cantidad' => 'La cantidad debe ser mayor que cero.',
            ]);
        }

        if ($origenId === $destinoId) {
            throw ValidationException::withMessages([
                'ubicacion_destino_id' => 'El origen y destino deben ser diferentes.',
            ]);
        }

        return DB::transaction(function () use (
            $loteId,
            $origenId,
            $destinoId,
            $cantidad,
            $entorno,
            $usuarioId,
            $motivo,
            $reposicionCarroParo,
            $reservaUnidosis
        ) {

            // Identificar el medicamento del lote.
            $referencia = Lote::whereKey($loteId)
                ->where('entorno', $entorno)
                ->first();

            if (! $referencia) {
                throw ValidationException::withMessages([
                    'lote_id' => 'El lote no pertenece al entorno seleccionado.',
                ]);
            }

            // Bloquear el medicamento.
            $medicamento = Medicamento::whereKey(
                $referencia->medicamento_id
            )->lockForUpdate()->firstOrFail();

            if (! $medicamento->activo) {
                throw ValidationException::withMessages([
                    'lote_id' => 'El medicamento está inactivo.',
                ]);
            }

            // Bloquear el lote.
            $lote = Lote::whereKey($loteId)
                ->where('entorno', $entorno)
                ->lockForUpdate()
                ->firstOrFail();

            // Validar fecha de vencimiento.
            if (
                Carbon::parse($lote->fecha_vencimiento)
                    ->lte(Carbon::today())
            ) {
                throw ValidationException::withMessages([
                    'lote_id' => 'No se pueden transferir lotes vencidos.',
                ]);
            }

            // Validar las ubicaciones.
            $ubicaciones = Ubicacion::whereIn('id', [
                $origenId,
                $destinoId,
            ])
                ->where('entorno', $entorno)
                ->where('activo', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($ubicaciones->count() !== 2) {
                throw ValidationException::withMessages([
                    'ubicacion_destino_id' => 'Las ubicaciones deben estar activas y pertenecer al mismo entorno.',
                ]);
            }

            $origen = $ubicaciones->get($origenId);
            $destino = $ubicaciones->get($destinoId);

            if ($origen->tipo === 'carro_unidosis' || $destino->tipo === 'carro_unidosis') {
                if (! $reservaUnidosis || $entorno !== 'cesfam' ||
                    $origen->codigo !== 'CES-BOD-001' || $destino->tipo !== 'carro_unidosis') {
                    throw ValidationException::withMessages([
                        'ubicacion_destino_id' => 'Utilice el módulo unidosis para gestionar estas existencias.',
                    ]);
                }
            }

            if ($origen->tipo === 'carro_paro' || $destino->tipo === 'carro_paro') {
                if (! $reposicionCarroParo || $entorno !== 'cesfam' ||
                    $origen->codigo !== 'CES-BOD-001' || $destino->tipo !== 'carro_paro') {
                    throw ValidationException::withMessages([
                        'ubicacion_destino_id' => 'Utilice el módulo de carro de paro para gestionar sus existencias.',
                    ]);
                }
            }

            // Comprobar consistencia del inventario.
            $totalUbicaciones = (int) $lote->stocks()
                ->sum('cantidad');

            if (
                $totalUbicaciones !==
                (int) $lote->cantidad_disponible
            ) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Se detectó una diferencia de stock en el lote.',
                ]);
            }

            // Consultar stock del origen.
            $stockOrigen = StockUbicacion::where(
                'lote_id',
                $lote->id
            )
                ->where('ubicacion_id', $origenId)
                ->lockForUpdate()
                ->first();

            if (
                ! $stockOrigen ||
                $stockOrigen->cantidad < $cantidad
            ) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Stock insuficiente en la ubicación de origen.',
                ]);
            }

            // Obtener o crear stock en destino.
            $stockDestino = StockUbicacion::firstOrCreate([
                'lote_id' => $lote->id,
                'ubicacion_id' => $destinoId,
            ], [
                'cantidad' => 0,
            ]);

            $stockDestino = StockUbicacion::whereKey(
                $stockDestino->id
            )->lockForUpdate()->firstOrFail();

            $origenAnterior = (int) $stockOrigen->cantidad;
            $destinoAnterior = (int) $stockDestino->cantidad;

            // Descontar del origen.
            $stockOrigen->cantidad = $origenAnterior - $cantidad;
            $stockOrigen->save();

            // Aumentar stock en destino.
            $stockDestino->cantidad = $destinoAnterior + $cantidad;
            $stockDestino->save();

            // El stock total del lote permanece igual.

            // Registrar la transferencia.
            return TransferenciaInventario::create([
                'lote_id' => $lote->id,
                'ubicacion_origen_id' => $origenId,
                'ubicacion_destino_id' => $destinoId,
                'user_id' => $usuarioId,
                'entorno' => $entorno,
                'cantidad' => $cantidad,
                'stock_origen_anterior' => $origenAnterior,
                'stock_origen_posterior' => $stockOrigen->cantidad,
                'stock_destino_anterior' => $destinoAnterior,
                'stock_destino_posterior' => $stockDestino->cantidad,
                'motivo' => $motivo,
            ]);

        }, 3);
    }
}
