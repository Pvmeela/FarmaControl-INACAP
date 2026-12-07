<?php

namespace App\Services;

use App\Models\CarroParo;
use App\Models\DetalleCarroParo;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\StockUbicacion;
use App\Models\Ubicacion;
use App\Models\UsoCarroParo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CarroParoService
{
    public function __construct(
        private InventarioService $inventario
    ) {}

    public function validarEntorno(string $entorno): void
    {
        if ($entorno !== 'cesfam') {
            abort(403, 'Módulo exclusivo de CESFAM.');
        }
    }

    public function crear(
        array $datos,
        string $entorno,
        int $usuarioId
    ): CarroParo {
        $this->validarEntorno($entorno);

        return DB::transaction(function () use (
            $datos,
            $usuarioId
        ) {
            $ubicacion = Ubicacion::create([
                'codigo' => 'CES-CP-'.Str::ulid(),
                'nombre' => $datos['nombre'],
                'tipo' => 'carro_paro',
                'entorno' => 'cesfam',
                'descripcion' => $datos['servicio'],
                'activo' => true,
            ]);

            return CarroParo::create([
                'ubicacion_id' => $ubicacion->id,
                'servicio' => $datos['servicio'],
                'estado' => 'revision',
                'observaciones' => $datos['observaciones'] ?? null,
                'user_id' => $usuarioId,
            ]);
        }, 3);
    }

    private function obtenerCarro(
        int $carroId,
        string $entorno
    ): CarroParo {
        $this->validarEntorno($entorno);

        return CarroParo::with('ubicacion')
            ->whereKey($carroId)
            ->whereHas('ubicacion', function ($query) {
                $query->where('entorno', 'cesfam')
                    ->where('tipo', 'carro_paro');
            })
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function validarCarroActivo(
        CarroParo $carro
    ): void {
        if (
            $carro->estado === 'inactivo' ||
            ! $carro->ubicacion->activo
        ) {
            throw ValidationException::withMessages([
                'carro' => 'El carro está inactivo.',
            ]);
        }
    }

    private function obtenerMedicamento(
        int $medicamentoId
    ): Medicamento {
        $medicamento = Medicamento::whereKey(
            $medicamentoId
        )->lockForUpdate()->firstOrFail();

        if (! $medicamento->activo) {
            throw ValidationException::withMessages([
                'medicamento_id' => 'El medicamento está inactivo.',
            ]);
        }

        if (
            $medicamento->es_controlado ||
            in_array($medicamento->tipo_control, [
                'estupefaciente',
                'psicotropico',
            ], true)
        ) {
            throw ValidationException::withMessages([
                'medicamento_id' => 'Los medicamentos controlados requieren un flujo especial.',
            ]);
        }

        return $medicamento;
    }

    public function configurarMedicamento(
        int $carroId,
        array $datos,
        string $entorno
    ): DetalleCarroParo {
        return DB::transaction(function () use (
            $carroId,
            $datos,
            $entorno
        ) {
            $carro = $this->obtenerCarro(
                $carroId,
                $entorno
            );

            $this->validarCarroActivo($carro);

            $medicamento = $this->obtenerMedicamento(
                (int) $datos['medicamento_id']
            );

            $minimo = (int) $datos['cantidad_minima'];
            $objetivo = (int) $datos['cantidad_objetivo'];

            if (
                $minimo < 1 ||
                $objetivo < $minimo ||
                $objetivo > 1000000
            ) {
                throw ValidationException::withMessages([
                    'cantidad_objetivo' => 'La cantidad objetivo debe ser mayor o igual al mínimo y no superar 1000000.',
                ]);
            }

            return DetalleCarroParo::updateOrCreate([
                'carro_paro_id' => $carro->id,
                'medicamento_id' => $medicamento->id,
            ], [
                'cantidad_minima' => $minimo,
                'cantidad_objetivo' => $objetivo,
                'activo' => true,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);
        }, 3);
    }

    public function consultarStock(
        CarroParo $carro,
        int $medicamentoId
    ): array {
        $stocks = StockUbicacion::with('lote')
            ->where('ubicacion_id', $carro->ubicacion_id)
            ->where('cantidad', '>', 0)
            ->whereHas('lote', function ($query) use (
                $medicamentoId
            ) {
                $query->where(
                    'medicamento_id',
                    $medicamentoId
                )->where('entorno', 'cesfam');
            })
            ->get();

        $util = 0;
        $vencido = 0;
        $proximoVencer = 0;

        foreach ($stocks as $stock) {
            $fecha = $stock->lote->fecha_vencimiento;

            if ($fecha->lte(today())) {
                $vencido += $stock->cantidad;

                continue;
            }

            $util += $stock->cantidad;

            if ($fecha->lte(today()->addDays(30))) {
                $proximoVencer += $stock->cantidad;
            }
        }

        return [
            'stock_total' => $util + $vencido,
            'stock_util' => $util,
            'stock_vencido' => $vencido,
            'stock_proximo_vencer' => $proximoVencer,
            'lotes' => $stocks,
        ];
    }

    public function alertas(
        CarroParo $carro
    ): array {
        return $carro->detalles()
            ->with('medicamento')
            ->where('activo', true)
            ->get()
            ->map(function ($detalle) use ($carro) {
                $stock = $this->consultarStock(
                    $carro,
                    $detalle->medicamento_id
                );

                $util = $stock['stock_util'];

                $estado = match (true) {
                    ! $detalle->medicamento->activo => 'inactivo',
                    $util === 0 => 'agotado',
                    $util < $detalle->cantidad_minima => 'critico',
                    $util < $detalle->cantidad_objetivo => 'reposicion',
                    default => 'normal',
                };

                return array_merge($stock, [
                    'medicamento_id' => $detalle->medicamento_id,
                    'medicamento' => $detalle->medicamento,
                    'cantidad_minima' => $detalle->cantidad_minima,
                    'cantidad_objetivo' => $detalle->cantidad_objetivo,
                    'cantidad_reponer' => max(
                        0,
                        $detalle->cantidad_objetivo - $util
                    ),
                    'estado' => $estado,
                ]);
            })->all();
    }

    public function reponer(
        int $carroId,
        int $medicamentoId,
        int $cantidad,
        string $entorno,
        int $usuarioId
    ): array {
        $this->validarCantidad($cantidad);

        return DB::transaction(function () use (
            $carroId,
            $medicamentoId,
            $cantidad,
            $entorno,
            $usuarioId
        ) {
            $carro = $this->obtenerCarro(
                $carroId,
                $entorno
            );

            $this->validarCarroActivo($carro);
            $this->obtenerMedicamento($medicamentoId);

            $detalle = $this->obtenerDetalle(
                $carro,
                $medicamentoId
            );

            $stock = $this->consultarStock(
                $carro,
                $medicamentoId
            );

            $faltante = max(
                0,
                $detalle->cantidad_objetivo -
                $stock['stock_util']
            );

            if ($cantidad > $faltante) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La reposición supera la cantidad objetivo.',
                ]);
            }

            $bodega = $this->inventario
                ->obtenerBodega('cesfam');

            $lotes = Lote::where(
                'medicamento_id',
                $medicamentoId
            )
                ->where('entorno', 'cesfam')
                ->whereDate(
                    'fecha_vencimiento',
                    '>',
                    today()
                )
                ->orderBy('fecha_vencimiento')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $pendiente = $cantidad;
            $transferencias = [];

            foreach ($lotes as $lote) {
                if ($pendiente === 0) {
                    break;
                }

                $stockBodega = StockUbicacion::where(
                    'lote_id',
                    $lote->id
                )
                    ->where(
                        'ubicacion_id',
                        $bodega->id
                    )
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $stockBodega ||
                    $stockBodega->cantidad <= 0
                ) {
                    continue;
                }

                $trasladar = min(
                    $pendiente,
                    $stockBodega->cantidad
                );

                $transferencias[] =
                    $this->inventario->transferir(
                        $lote->id,
                        $bodega->id,
                        $carro->ubicacion_id,
                        $trasladar,
                        'cesfam',
                        $usuarioId,
                        'Reposición carro de paro #'.
                            $carro->id,
                         true
                    );

                $pendiente -= $trasladar;
            }

            if ($pendiente > 0) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Stock vigente insuficiente en bodega.',
                ]);
            }

            return $transferencias;
        }, 3);
    }

    public function registrarUso(
        int $carroId,
        array $datos,
        string $entorno,
        int $usuarioId
    ): array {
        $cantidad = (int) $datos['cantidad'];

        $this->validarCantidad($cantidad);

        return DB::transaction(function () use (
            $carroId,
            $datos,
            $entorno,
            $usuarioId,
            $cantidad
        ) {
            $carro = $this->obtenerCarro(
                $carroId,
                $entorno
            );

            $this->validarCarroActivo($carro);

            if ($carro->estado !== 'operativo') {
                throw ValidationException::withMessages([
                    'carro' => 'El carro debe estar operativo.',
                ]);
            }

            $medicamentoId =
                (int) $datos['medicamento_id'];

            $this->obtenerMedicamento($medicamentoId);

            $this->obtenerDetalle(
                $carro,
                $medicamentoId
            );

            $salidas = $this->inventario
                ->registrarSalida(
                    $medicamentoId,
                    $cantidad,
                    'cesfam',
                    $usuarioId,
                    'Utilización carro de paro #'.
                        $carro->id,
                    $carro->ubicacion->codigo
                );

            $registros = [];

            foreach ($salidas as $salida) {
                $registros[] = UsoCarroParo::create([
                    'carro_paro_id' => $carro->id,
                    'lote_id' => $salida['lote_id'],
                    'user_id' => $usuarioId,
                    'cantidad' => $salida['cantidad'],
                    'motivo' => $datos['motivo'],
                    'referencia_evento' => $datos['referencia_evento'] ?? null,
                    'observaciones' => $datos['observaciones'] ?? null,
                    'fecha_utilizacion' => now(),
                ]);
            }

            return $registros;
        }, 3);
    }

    public function actualizar(
        int $carroId,
        array $datos,
        string $entorno
    ): CarroParo {
        return DB::transaction(function () use (
            $carroId,
            $datos,
            $entorno
        ) {
            $carro = $this->obtenerCarro(
                $carroId,
                $entorno
            );

            $carro->ubicacion()->update([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['servicio'],
            ]);

            $carro->update([
                'servicio' => $datos['servicio'],
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            return $carro->refresh();
        }, 3);
    }

    public function cambiarEstado(
        int $carroId,
        string $estado,
        string $entorno
    ): CarroParo {
        return DB::transaction(function () use (
            $carroId,
            $estado,
            $entorno
        ) {
            $carro = $this->obtenerCarro(
                $carroId,
                $entorno
            );

            if (! in_array($estado, [
                'operativo',
                'revision',
                'inactivo',
            ], true)) {
                throw ValidationException::withMessages([
                    'estado' => 'Estado no válido.',
                ]);
            }

            $ubicacion = Ubicacion::whereKey(
                $carro->ubicacion_id
            )->lockForUpdate()->firstOrFail();

            if ($estado === 'inactivo') {
                $existencias = StockUbicacion::where(
                    'ubicacion_id',
                    $ubicacion->id
                )->sum('cantidad');

                if ($existencias > 0) {
                    throw ValidationException::withMessages([
                        'estado' => 'No se puede desactivar un carro con existencias.',
                    ]);
                }
            }

            if ($estado === 'operativo') {
                $alertas = $this->alertas($carro);

                if (empty($alertas)) {
                    throw ValidationException::withMessages([
                        'estado' => 'Debes configurar medicamentos primero.',
                    ]);
                }

                foreach ($alertas as $alerta) {
                    if (
                        $alerta['stock_util'] <
                            $alerta['cantidad_minima'] ||
                        $alerta['stock_vencido'] > 0 ||
                        $alerta['estado'] === 'inactivo'
                    ) {
                        throw ValidationException::withMessages([
                            'estado' => 'El carro presenta faltantes, medicamentos inactivos o vencidos.',
                        ]);
                    }
                }
            }

            $ubicacion->update([
                'activo' => $estado !== 'inactivo',
            ]);

            $carro->update([
                'estado' => $estado,
            ]);

            return $carro->refresh();
        }, 3);
    }

    private function obtenerDetalle(
        CarroParo $carro,
        int $medicamentoId
    ): DetalleCarroParo {
        $detalle = DetalleCarroParo::where(
            'carro_paro_id',
            $carro->id
        )
            ->where('medicamento_id', $medicamentoId)
            ->where('activo', true)
            ->first();

        if (! $detalle) {
            throw ValidationException::withMessages([
                'medicamento_id' => 'El medicamento no está asignado al carro.',
            ]);
        }

        return $detalle;
    }

    private function validarCantidad(
        int $cantidad
    ): void {
        if ($cantidad < 1 || $cantidad > 1000000) {
            throw ValidationException::withMessages([
                'cantidad' => 'Cantidad no válida.',
            ]);
        }
    }
}
