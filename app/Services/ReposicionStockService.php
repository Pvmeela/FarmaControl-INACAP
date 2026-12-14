<?php

namespace App\Services;

use App\Models\AjusteInventario;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Models\StockUbicacion;
use App\Models\Ubicacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReposicionStockService
{
    public function __construct(
        private InventarioService $inventario
    ) {}

    /**
     * Obtener alertas y sugerencias de reposición.
     */
    public function alertas(string $entorno): array
    {
        $this->inventario->validarEntorno($entorno);

        $bodega = $this->inventario->obtenerBodega($entorno);
        $salida = $this->inventario->obtenerUbicacionSalida($entorno);

        $medicamentos = Medicamento::where('activo', true)
            ->orderBy('nombre')
            ->get();

        $stocks = StockUbicacion::query()
            ->whereHas('lote', function ($query) use ($entorno) {
                $query->where('entorno', $entorno)
                    ->whereDate('fecha_vencimiento', '>', today());
            })
            ->whereHas('ubicacion', function ($query) use ($entorno) {
                $query->where('entorno', $entorno)
                    ->where('activo', true);
            })
            ->with('lote')
            ->get()
            ->groupBy(fn ($stock) => $stock->lote->medicamento_id);

        return $medicamentos->map(function ($medicamento) use (
            $stocks,
            $bodega,
            $salida
        ) {
            $existencias = $stocks->get(
                $medicamento->id,
                collect()
            );

            $stockBodega = (int) $existencias
                ->where('ubicacion_id', $bodega->id)
                ->sum('cantidad');

            $stockSalida = (int) $existencias
                ->where('ubicacion_id', $salida->id)
                ->sum('cantidad');

            $stockTotal = (int) $existencias->sum('cantidad');

            $minimo = (int) $medicamento->stock_minimo;

            $faltante = max(0, $minimo - $stockSalida);

            $reposicion = min($faltante, $stockBodega);

            $compra = max(0, $minimo - $stockTotal);

            $estado = match (true) {
                $stockTotal === 0 => 'agotado',
                $stockTotal < $minimo => 'critico',
                $stockSalida < $minimo => 'reposicion',
                default => 'normal',
            };

            return [
                'medicamento_id' => $medicamento->id,
                'nombre' => $medicamento->nombre,
                'codigo' => $medicamento->codigo,
                'concentracion' => $medicamento->concentracion,
                'presentacion' => $medicamento->presentacion,
                'cantidad_contenido' => $medicamento->cantidad_contenido,
                'unidad_contenido' => $medicamento->unidad_contenido,
                'stock_minimo' => $minimo,
                'stock_bodega' => $stockBodega,
                'stock_salida' => $stockSalida,
                'stock_total' => $stockTotal,
                'cantidad_reponer' => $reposicion,
                'cantidad_comprar' => $compra,
                'estado' => $estado,
            ];
        })->values()->all();
    }

    /**
     * Reponer medicamentos desde bodega aplicando FEFO.
     */
    public function reponer(
        int $medicamentoId,
        int $cantidad,
        string $entorno,
        int $usuarioId
    ): array {
        $this->inventario->validarEntorno($entorno);

        if ($cantidad <= 0) {
            throw ValidationException::withMessages([
                'cantidad' => 'La cantidad debe ser mayor que cero.',
            ]);
        }

        return DB::transaction(function () use (
            $medicamentoId,
            $cantidad,
            $entorno,
            $usuarioId
        ) {
            $medicamento = Medicamento::whereKey($medicamentoId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$medicamento->activo) {
                throw ValidationException::withMessages([
                    'medicamento_id' => 'El medicamento está inactivo.',
                ]);
            }

            $bodega = $this->inventario->obtenerBodega($entorno);
            $salida = $this->inventario->obtenerUbicacionSalida($entorno);

            $lotes = Lote::where('medicamento_id', $medicamentoId)
                ->where('entorno', $entorno)
                ->whereDate('fecha_vencimiento', '>', today())
                ->orderBy('fecha_vencimiento')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $existencias = [];

            foreach ($lotes as $lote) {
                $stock = StockUbicacion::where('lote_id', $lote->id)
                    ->where('ubicacion_id', $bodega->id)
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

            $disponible = collect($existencias)
                ->sum(fn ($item) => $item['stock']->cantidad);

            if ($disponible < $cantidad) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Stock insuficiente en bodega.',
                ]);
            }

            $pendiente = $cantidad;
            $transferencias = [];

            foreach ($existencias as $item) {
                if ($pendiente <= 0) {
                    break;
                }

                $traslado = min(
                    $pendiente,
                    $item['stock']->cantidad
                );

                $transferencias[] = $this->inventario->transferir(
                    $item['lote']->id,
                    $bodega->id,
                    $salida->id,
                    $traslado,
                    $entorno,
                    $usuarioId,
                    'Reposición interna de medicamentos'
                );

                $pendiente -= $traslado;
            }

            return $transferencias;
        }, 3);
    }

    /**
     * Registrar una diferencia detectada mediante conteo físico.
     */
    public function registrarConteo(
        int $loteId,
        int $ubicacionId,
        int $stockFisico,
        string $motivo,
        ?string $observaciones,
        string $entorno,
        int $usuarioId
    ): AjusteInventario {
        $this->inventario->validarEntorno($entorno);

        if ($stockFisico < 0 || $stockFisico > 4294967295) {
            throw ValidationException::withMessages([
                'stock_fisico' => 'Cantidad física no válida.',
            ]);
        }

        return DB::transaction(function () use (
            $loteId,
            $ubicacionId,
            $stockFisico,
            $motivo,
            $observaciones,
            $entorno,
            $usuarioId
        ) {
            $lote = $this->bloquearLote($loteId, $entorno);

            $ubicacion = Ubicacion::whereKey($ubicacionId)
                ->where('entorno', $entorno)
                ->where('activo', true)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($ubicacion->tipo, ['carro_paro', 'carro_unidosis'], true)) {
                throw ValidationException::withMessages([
                    'ubicacion_id' => 'Los ajustes de carros especializados requieren un flujo específico.',
                ]);
            }

            $stock = StockUbicacion::where('lote_id', $lote->id)
                ->where('ubicacion_id', $ubicacion->id)
                ->lockForUpdate()
                ->first();

            $stockSistema = (int) ($stock?->cantidad ?? 0);

            $diferencia = $stockFisico - $stockSistema;

            if ($diferencia === 0) {
                throw ValidationException::withMessages([
                    'stock_fisico' =>
                        'El conteo coincide con el sistema. No requiere ajuste.',
                ]);
            }

            $pendiente = AjusteInventario::where('lote_id', $loteId)
                ->where('ubicacion_id', $ubicacionId)
                ->where('estado', 'pendiente')
                ->exists();

            if ($pendiente) {
                throw ValidationException::withMessages([
                    'lote_id' =>
                        'Ya existe un ajuste pendiente para esta ubicación y lote.',
                ]);
            }

            return AjusteInventario::create([
                'lote_id' => $loteId,
                'ubicacion_id' => $ubicacionId,
                'user_id' => $usuarioId,
                'entorno' => $entorno,
                'stock_sistema' => $stockSistema,
                'stock_fisico' => $stockFisico,
                'diferencia' => $diferencia,
                'motivo' => $motivo,
                'observaciones' => $observaciones,
                'estado' => 'pendiente',
            ]);
        }, 3);
    }

    /**
     * Aprobar o rechazar una solicitud de ajuste.
     */
    public function resolver(
        int $ajusteId,
        bool $aprobar,
        string $motivoResolucion,
        string $entorno,
        int $usuarioId
    ): AjusteInventario {
        $this->inventario->validarEntorno($entorno);

        return DB::transaction(function () use (
            $ajusteId,
            $aprobar,
            $motivoResolucion,
            $entorno,
            $usuarioId
        ) {
            $referencia = AjusteInventario::whereKey($ajusteId)
                ->where('entorno', $entorno)
                ->firstOrFail();

            $lote = $this->bloquearLote(
                $referencia->lote_id,
                $entorno
            );

            $ajuste = AjusteInventario::whereKey($ajusteId)
                ->where('entorno', $entorno)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ajuste->estado !== 'pendiente') {
                throw ValidationException::withMessages([
                    'ajuste' => 'La solicitud ya fue resuelta.',
                ]);
            }

            if ($aprobar) {
                $ubicacion = Ubicacion::whereKey($ajuste->ubicacion_id)
                    ->where('entorno', $entorno)
                    ->where('activo', true)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array($ubicacion->tipo, ['carro_paro', 'carro_unidosis'], true)) {
                    throw ValidationException::withMessages([
                        'ajuste' => 'No se permiten ajustes generales en carros especializados.',
                    ]);
                }

                $stock = StockUbicacion::where('lote_id', $lote->id)
                    ->where('ubicacion_id', $ubicacion->id)
                    ->lockForUpdate()
                    ->first();

                $actual = (int) ($stock?->cantidad ?? 0);

                if ($actual !== $ajuste->stock_sistema) {
                    throw ValidationException::withMessages([
                        'ajuste' =>
                            'El stock cambió después del conteo. Rechace la solicitud y registre un nuevo conteo.',
                    ]);
                }

                $stockAnterior = (int) $lote->cantidad_disponible;

                $totalUbicaciones = (int) $lote->stocks()
                    ->sum('cantidad');

                if ($stockAnterior !== $totalUbicaciones) {
                    throw ValidationException::withMessages([
                        'ajuste' =>
                            'Existe una inconsistencia interna en las existencias del lote.',
                    ]);
                }

                $nuevoTotal = $stockAnterior + $ajuste->diferencia;

                if ($nuevoTotal < 0 || $nuevoTotal > 4294967295) {
                    throw ValidationException::withMessages([
                        'ajuste' => 'El stock resultante no es válido.',
                    ]);
                }

                if (!$stock) {
                    $stock = StockUbicacion::create([
                        'lote_id' => $lote->id,
                        'ubicacion_id' => $ubicacion->id,
                        'cantidad' => 0,
                    ]);
                }

                $stock->cantidad = $ajuste->stock_fisico;
                $stock->save();

                $lote->cantidad_disponible = $nuevoTotal;
                $lote->save();

                MovimientoInventario::create([
                    'lote_id' => $lote->id,
                    'ubicacion_id' => $ubicacion->id,
                    'user_id' => $usuarioId,
                    'tipo' => $ajuste->diferencia > 0
                        ? 'entrada'
                        : 'salida',
                    'cantidad' => abs($ajuste->diferencia),
                    'stock_anterior' => $stockAnterior,
                    'stock_posterior' => $nuevoTotal,
                    'motivo' => mb_substr(
                        'Ajuste de inventario ' . $ajuste->codigo_interno
                        . ': ' . $ajuste->motivo,
                        0,
                        255
                    ),
                ]);
            }

            $ajuste->update([
                'estado' => $aprobar ? 'aprobado' : 'rechazado',
                'autorizado_por' => $usuarioId,
                'motivo_resolucion' => $motivoResolucion,
                'fecha_resolucion' => now(),
            ]);

            return $ajuste->refresh();
        }, 3);
    }

    /**
     * Mantener el orden de bloqueo del servicio de inventario.
     */
    private function bloquearLote(
        int $loteId,
        string $entorno
    ): Lote {
        $referencia = Lote::whereKey($loteId)
            ->where('entorno', $entorno)
            ->firstOrFail();

        Medicamento::whereKey($referencia->medicamento_id)
            ->lockForUpdate()
            ->firstOrFail();

        return Lote::whereKey($loteId)
            ->where('entorno', $entorno)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
