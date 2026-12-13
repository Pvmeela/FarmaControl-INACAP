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

            $referenciaEvento = null;
            $registros = [];

            foreach ($salidas as $salida) {
                $registro = UsoCarroParo::create([
                    'carro_paro_id' => $carro->id,
                    'lote_id' => $salida['lote_id'],
                    'user_id' => $usuarioId,
                    'cantidad' => $salida['cantidad'],
                    'motivo' => $datos['motivo'],
                    'referencia_evento' => $referenciaEvento,
                    'observaciones' => $datos['observaciones'] ?? null,
                    'fecha_utilizacion' => now(),
                ]);

                if ($referenciaEvento === null) {
                    $referenciaEvento = 'SIM-' . str_pad(
                        (string) $registro->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                    $registro->update([
                        'referencia_evento' => $referenciaEvento,
                    ]);
                }

                $registros[] = $registro;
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
                $ultimaRevision = $carro->revisiones()
                    ->latest('fecha_revision')
                    ->orderByDesc('id')
                    ->first();

                if (! $ultimaRevision) {
                    throw ValidationException::withMessages([
                        'estado' => 'Debes registrar una revisión antes de activar el carro.',
                    ]);
                }

                if (! in_array($ultimaRevision->resultado, [
                    'conforme',
                    'con_observaciones',
                ], true)) {
                    throw ValidationException::withMessages([
                        'estado' => 'La última revisión no es conforme. Corrige las observaciones y registra una nueva revisión.',
                    ]);
                }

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
    /**
     * Registrar revisión integral de un carro de paro.
     */
    public function registrarRevision(
        int $carroId,
        array $datos,
        string $entorno,
        int $usuarioId
    ): \App\Models\RevisionCarroParo {
        return DB::transaction(function () use (
            $carroId,
            $datos,
            $entorno,
            $usuarioId
        ) {
            $carro = $this->obtenerCarro($carroId, $entorno);

            $this->validarCarroActivo($carro);

            $usuario = \App\Models\User::with('rol')
                ->findOrFail($usuarioId);

            $alertas = collect($this->alertas($carro));

            if ($alertas->isEmpty()) {
                throw ValidationException::withMessages([
                    'carro' => 'Debes configurar medicamentos antes de revisar el carro.',
                ]);
            }

            $conteos = collect($datos['conteos'] ?? []);

            $idsEsperados = $alertas->pluck('medicamento_id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values();

            $idsRecibidos = $conteos->pluck('medicamento_id')
                ->map(fn ($id) => (int) $id);

            if (
                $idsRecibidos->count() !== $idsEsperados->count() ||
                $idsRecibidos->unique()->count() !== $idsEsperados->count() ||
                $idsEsperados->diff($idsRecibidos)->isNotEmpty()
            ) {
                throw ValidationException::withMessages([
                    'conteos' => 'Debes registrar exactamente una cantidad física para cada medicamento configurado.',
                ]);
            }

            $conteos = $conteos->keyBy(
                fn ($item) => (int) $item['medicamento_id']
            );

            $ultimaRevision = $carro->revisiones()
                ->latest('fecha_revision')
                ->orderByDesc('id')
                ->first();

            $selloAnterior = $ultimaRevision?->sello_nuevo;
            $selloNuevo = trim((string) ($datos['sello_nuevo'] ?? ''));

            if ($selloNuevo === '' || mb_strlen($selloNuevo) > 100) {
                throw ValidationException::withMessages([
                    'sello_nuevo' => 'Debes ingresar un nuevo sello de seguridad válido.',
                ]);
            }

            if (
                $selloAnterior !== null &&
                $selloNuevo === $selloAnterior
            ) {
                throw ValidationException::withMessages([
                    'sello_nuevo' => 'El nuevo sello debe ser diferente al anterior.',
                ]);
            }

            $selloIntegro = (bool) $datos['sello_integro'];
            $limpiezaConforme = (bool) $datos['limpieza_conforme'];
            $ordenConforme = (bool) $datos['orden_conforme'];
            $envasesConformes = (bool) $datos['envases_conformes'];

            $stockConforme = true;
            $vencimientosConformes = true;
            $stockCritico = false;
            $proximosVencer = false;
            $requiereReposicion = false;
            $detalles = [];

            foreach ($alertas as $alerta) {
                $medicamentoId = (int) $alerta['medicamento_id'];
                $conteo = $conteos->get($medicamentoId);

                $stockSistema = (int) $alerta['stock_total'];
                $stockFisico = (int) $conteo['stock_fisico'];
                $diferencia = $stockFisico - $stockSistema;

                if ($stockFisico < 0 || $stockFisico > 1000000) {
                    throw ValidationException::withMessages([
                        'conteos' => 'Existe una cantidad física fuera del rango permitido.',
                    ]);
                }

                if ($diferencia !== 0) {
                    $stockConforme = false;
                }

                if ((int) $alerta['stock_vencido'] > 0) {
                    $vencimientosConformes = false;
                }

                if (
                    (int) $alerta['stock_util'] <
                    (int) $alerta['cantidad_minima']
                ) {
                    $stockCritico = true;
                }

                if ($alerta['estado'] === 'inactivo') {
                    $stockCritico = true;
                }

                if ((int) $alerta['stock_proximo_vencer'] > 0) {
                    $proximosVencer = true;
                }

                if ((int) $alerta['cantidad_reponer'] > 0) {
                    $requiereReposicion = true;
                }

                $detalles[] = [
                    'medicamento_id' => $medicamentoId,
                    'stock_sistema' => $stockSistema,
                    'stock_fisico' => $stockFisico,
                    'diferencia' => $diferencia,
                    'stock_util' => (int) $alerta['stock_util'],
                    'stock_vencido' => (int) $alerta['stock_vencido'],
                    'stock_proximo_vencer' => (int) $alerta['stock_proximo_vencer'],
                    'cantidad_minima' => (int) $alerta['cantidad_minima'],
                    'cantidad_objetivo' => (int) $alerta['cantidad_objetivo'],
                    'observaciones' => $conteo['observaciones'] ?? null,
                ];
            }

            $noConforme =
                ! $selloIntegro ||
                ! $limpiezaConforme ||
                ! $ordenConforme ||
                ! $envasesConformes ||
                ! $stockConforme ||
                ! $vencimientosConformes ||
                $stockCritico;

            $observaciones = trim(
                (string) ($datos['observaciones'] ?? '')
            );

            if ($noConforme && $observaciones === '') {
                throw ValidationException::withMessages([
                    'observaciones' => 'Debes describir las incidencias detectadas.',
                ]);
            }

            $resultado = $noConforme
                ? 'no_conforme'
                : (
                    $proximosVencer ||
                    $requiereReposicion ||
                    $observaciones !== ''
                        ? 'con_observaciones'
                        : 'conforme'
                );

            $revision = $carro->revisiones()->create([
                'user_id' => $usuario->id,
                'responsable_nombre' => $usuario->name,
                'responsable_rut' => $usuario->rut,
                'responsable_rol' => $usuario->rol?->nombre
                    ?? 'Sin rol asignado',
                'fecha_revision' => now(),
                'sello_anterior' => $selloAnterior,
                'sello_nuevo' => $selloNuevo,
                'sello_integro' => $selloIntegro,
                'limpieza_conforme' => $limpiezaConforme,
                'orden_conforme' => $ordenConforme,
                'envases_conformes' => $envasesConformes,
                'vencimientos_conformes' => $vencimientosConformes,
                'stock_conforme' => $stockConforme,
                'resultado' => $resultado,
                'observaciones' => $observaciones ?: null,
            ]);

            $revision->detalles()->createMany($detalles);

            if ($noConforme) {
                $carro->update([
                    'estado' => 'revision',
                ]);
            }

            return $revision->load('detalles.medicamento');
        }, 3);
    }

}
