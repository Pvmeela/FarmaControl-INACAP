<?php

namespace App\Services;

use App\Models\CarroUnidosis;
use App\Models\Receta;
use App\Models\Medicamento;
use App\Models\Lote;
use App\Models\StockUbicacion;
use App\Models\MovimientoUnidosis;
use App\Models\PreparacionUnidosis;
use App\Models\Ubicacion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CarroUnidosisService
{
    public function validarEntorno(string $entorno): void
    {
        if ($entorno !== 'cesfam') {
            throw ValidationException::withMessages(['entorno' => 'El carro unidosis es exclusivo de CESFAM.']);
        }
    }

    public function crear(array $datos, string $entorno, int $usuarioId): CarroUnidosis
    {
        $this->validarEntorno($entorno);
        $datos = Validator::make($datos, [
            'nombre' => ['required', 'string', 'max:100'],
            'servicio' => ['required', 'string', 'max:150'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($datos, $usuarioId) {
            $ubicacion = Ubicacion::create([
                'codigo' => 'CES-CU-'.Str::ulid(),
                'nombre' => $datos['nombre'],
                'tipo' => 'carro_unidosis',
                'entorno' => 'cesfam',
                'descripcion' => $datos['servicio'],
                'activo' => true,
            ]);

            return CarroUnidosis::create([
                'ubicacion_id' => $ubicacion->id,
                'servicio' => $datos['servicio'],
                'estado' => 'activo',
                'observaciones' => $datos['observaciones'] ?? null,
                'user_id' => $usuarioId,
            ])->load('ubicacion');
        }, 3);
    }

    public function listarCarros(string $entorno): Collection
    {
        $this->validarEntorno($entorno);
        return CarroUnidosis::with(['ubicacion', 'usuario'])
            ->whereHas('ubicacion', function ($query) {
                $query->where('entorno', 'cesfam');
            })->orderBy('servicio')->get();
    }

    public function obtenerCarro(int $carroId, string $entorno): CarroUnidosis
    {
        $this->validarEntorno($entorno);
        $carro = CarroUnidosis::with('ubicacion')->whereKey($carroId)
            ->whereHas('ubicacion', function ($query) {
                $query->where('entorno', 'cesfam')->where('activo', true);
            })->first();
        if (!$carro || $carro->estado !== 'activo') {
            throw ValidationException::withMessages(['carro' => 'El carro unidosis no está disponible.']);
        }
        return $carro;
    }

    public function listarPreparaciones(string $entorno): Collection
    {
        $this->validarEntorno($entorno);
        return PreparacionUnidosis::with([
            'carro.ubicacion', 'paciente', 'receta', 'usuario', 'validador',
            'detalles.medicamento', 'detalles.lote', 'detalles.movimientos.usuario',
        ])->whereHas('carro.ubicacion', function ($query) {
            $query->where('entorno', 'cesfam');
        })->orderByDesc('fecha_programada')->orderByDesc('id')->limit(100)->get();
    }

    public function preparar(array $datos, string $entorno, int $usuarioId): PreparacionUnidosis
    {
        $this->validarEntorno($entorno);
        $datos = Validator::make($datos, [
            'carro_id' => ['required', 'integer', 'min:1'],
            'receta_id' => ['required', 'integer', 'min:1'],
            'medicamento_id' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'horario' => ['required', 'date'],
        ])->validate();

        return DB::transaction(function () use ($datos, $entorno, $usuarioId) {
            $receta = Receta::whereKey($datos['receta_id'])->lockForUpdate()->firstOrFail();
            $horario = \Illuminate\Support\Carbon::parse($datos['horario'], 'UTC')->utc();
            $fechaLocal = $horario->copy()->setTimezone('America/Santiago')->toDateString();
            if ($receta->estado !== 'vigente' || $receta->fecha_vencimiento->toDateString() < now('America/Santiago')->toDateString()) {
                throw ValidationException::withMessages(['receta_id' => 'La receta no está vigente.']);
            }
            if ($horario->lt(now())) {
                throw ValidationException::withMessages(['horario' => 'Seleccione un horario futuro.']);
            }
            if ($fechaLocal > $receta->fecha_vencimiento->toDateString()) {
                throw ValidationException::withMessages(['horario' => 'El horario supera la vigencia de la receta.']);
            }
            if (! $receta->paciente()->where('activo', true)->exists()) {
                throw ValidationException::withMessages(['receta_id' => 'Paciente no disponible.']);
            }
            $medicamento = Medicamento::whereKey($datos['medicamento_id'])->lockForUpdate()->firstOrFail();
            if (! $medicamento->activo || $medicamento->es_controlado || $medicamento->tipo_control) {
                throw ValidationException::withMessages(['medicamento_id' => 'Medicamento no habilitado para este flujo.']);
            }
            $carro = CarroUnidosis::whereKey($datos['carro_id'])->lockForUpdate()->firstOrFail();
            $this->obtenerCarro($carro->id, $entorno);
            $saldo = app(SaldoRecetaService::class)->obtener($receta, $medicamento->id);
            $pendiente = (int) $datos['cantidad'];
            if ($pendiente > $saldo['disponible']) {
                throw ValidationException::withMessages(['cantidad' => 'Cantidad superior al saldo disponible de la receta.']);
            }
            $inventario = app(InventarioService::class);
            $bodega = $inventario->obtenerBodega($entorno);
            $preparacion = PreparacionUnidosis::create([
                'carro_unidosis_id' => $carro->id,
                'paciente_id' => $receta->paciente_id,
                'receta_id' => $receta->id,
                'user_id' => $usuarioId,
                'fecha_programada' => $fechaLocal,
                'estado' => 'preparada',
            ]);
            $lotes = Lote::where('medicamento_id', $medicamento->id)
                ->where('entorno', $entorno)
                ->whereDate('fecha_vencimiento', '>', $fechaLocal)
                ->orderBy('fecha_vencimiento')->orderBy('id')->lockForUpdate()->get();
            foreach ($lotes as $lote) {
                $stock = StockUbicacion::where('lote_id', $lote->id)
                    ->where('ubicacion_id', $bodega->id)->lockForUpdate()->first();
                $cantidad = min($pendiente, (int) ($stock?->cantidad ?? 0));
                if ($cantidad <= 0) continue;
                $inventario->transferir($lote->id, $bodega->id, $carro->ubicacion_id,
                    $cantidad, $entorno, $usuarioId, 'Reserva unidosis '.$preparacion->id, false, true);
                $detalle = $preparacion->detalles()->create([
                    'medicamento_id' => $medicamento->id,
                    'lote_id' => $lote->id,
                    'cantidad' => $cantidad,
                    'horario' => $horario,
                ]);
                MovimientoUnidosis::create([
                    'detalle_unidosis_id' => $detalle->id,
                    'user_id' => $usuarioId,
                    'tipo' => 'preparacion',
                    'cantidad' => $cantidad,
                    'motivo' => 'Reserva de medicamento',
                    'fecha_movimiento' => now(),
                ]);
                $pendiente -= $cantidad;
                if ($pendiente === 0) break;
            }
            if ($pendiente > 0) {
                throw ValidationException::withMessages(['cantidad' => 'Stock vigente insuficiente en bodega.']);
            }
            return $preparacion->load('detalles.movimientos');
        }, 3);
    }

    private function exigirFarmaceutico(int $usuarioId): void
    {
        if (!DB::table('users')->join('roles', 'roles.id', '=', 'users.rol_id')->where('users.id', $usuarioId)->where('roles.nombre', 'Quimico Farmaceutico')->exists()) {
            throw ValidationException::withMessages(['usuario' => 'Se requiere un químico farmacéutico.']);
        }
    }

    private function cerrarPreparacion(int $id, string $entorno, int $usuarioId, string $accion, bool $alergiasRevisadas = false, string $motivo = ''): PreparacionUnidosis
    {
        $this->validarEntorno($entorno);
        $this->exigirFarmaceutico($usuarioId);
        return DB::transaction(function () use ($id, $entorno, $usuarioId, $accion, $alergiasRevisadas, $motivo) {
            $referencia = PreparacionUnidosis::findOrFail($id);
            $receta = Receta::whereKey($referencia->receta_id)->lockForUpdate()->firstOrFail();
            $p = PreparacionUnidosis::whereKey($id)->lockForUpdate()->firstOrFail();
            $permitidos = match ($accion) {
                'validacion' => ['preparada'],
                'entrega' => ['validada'],
                'cancelacion' => ['preparada', 'validada'],
            };
            if (!in_array($p->estado, $permitidos, true) || $p->dispensacion_id) {
                throw ValidationException::withMessages(['estado' => 'Estado incompatible con la operación.']);
            }
            $paciente = $receta->paciente()->lockForUpdate()->firstOrFail();
            if ($p->paciente_id != $paciente->id || ($accion !== 'cancelacion' && (!$paciente->activo || $receta->estado !== 'vigente' || $receta->fecha_vencimiento->toDateString() < now('America/Santiago')->toDateString() || !$alergiasRevisadas))) {
                throw ValidationException::withMessages(['receta' => 'Revise vigencia, paciente y antecedentes de alergias.']);
            }
            $detalles = $p->detalles()->orderBy('lote_id')->lockForUpdate()->get();
            if ($detalles->isEmpty()) throw ValidationException::withMessages(['detalle' => 'Preparación sin detalles.']);
            $medicamentos = Medicamento::whereIn('id', $detalles->pluck('medicamento_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $carro = CarroUnidosis::whereKey($p->carro_unidosis_id)->lockForUpdate()->firstOrFail();
            $this->obtenerCarro($carro->id, $entorno);
            $bodega = app(InventarioService::class)->obtenerBodega($entorno);
            $lotes = Lote::whereIn('id', $detalles->pluck('lote_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $ubicaciones = Ubicacion::whereIn('id', [$bodega->id, $carro->ubicacion_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($ubicaciones->count() !== 2 || $ubicaciones[$carro->ubicacion_id]->tipo !== 'carro_unidosis') throw ValidationException::withMessages(['carro' => 'Ubicación inválida.']);
            foreach ($detalles->groupBy('medicamento_id') as $medId => $grupo) {
                $med = $medicamentos->get($medId);
                if ($accion !== 'cancelacion') {
                    $saldo = app(SaldoRecetaService::class)->obtener($receta, (int)$medId);
                    if (!$med || !$med->activo || $med->es_controlado || $med->tipo_control || $saldo['pendiente_consumo'] < $saldo['reservada']) throw ValidationException::withMessages(['medicamento' => 'Medicamento o saldo incompatible.']);
                }
            }
            $dispensacionId = null;
            if ($accion === 'entrega') {
                $dispensacionId = DB::table('dispensaciones')->insertGetId([
                    'user_id' => $usuarioId, 'paciente_id' => $paciente->id, 'receta_id' => $receta->id,
                    'fecha_dispensacion' => now(), 'observaciones' => 'Entrega unidosis simulada #'.$p->id,
                    'estado_alergias' => $paciente->estado_alergias, 'alergias' => $paciente->alergias,
                    'alergias_revisadas' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach ($detalles->groupBy('medicamento_id') as $medId => $grupo) {
                    DB::table('detalle_dispensaciones')->insert(['dispensacion_id' => $dispensacionId, 'medicamento_id' => $medId, 'cantidad' => $grupo->sum('cantidad'), 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            foreach ($detalles as $d) {
                $lote = $lotes->get($d->lote_id);
                $cantidad = (int)$d->cantidad;
                if (!$lote || $lote->entorno !== $entorno || $lote->medicamento_id != $d->medicamento_id || $cantidad <= 0 || ($accion !== 'cancelacion' && $lote->fecha_vencimiento->toDateString() <= now('America/Santiago')->toDateString())) throw ValidationException::withMessages(['lote' => 'Lote incompatible o vencido.']);
                $stock = StockUbicacion::where('lote_id', $lote->id)->where('ubicacion_id', $carro->ubicacion_id)->lockForUpdate()->first();
                if (!$stock || $stock->cantidad < $cantidad || (int)$lote->stocks()->sum('cantidad') !== (int)$lote->cantidad_disponible) throw ValidationException::withMessages(['stock' => 'Existencias inconsistentes.']);
                $anterior = (int)$stock->cantidad;
                if ($accion !== 'validacion') { $stock->cantidad -= $cantidad; $stock->save(); }
                if ($accion === 'entrega') {
                    $total = (int)$lote->cantidad_disponible;
                    $lote->cantidad_disponible -= $cantidad; $lote->save();
                    DB::table('movimientos_inventario')->insert(['lote_id'=>$lote->id,'ubicacion_id'=>$carro->ubicacion_id,'user_id'=>$usuarioId,'tipo'=>'salida','cantidad'=>$cantidad,'stock_anterior'=>$total,'stock_posterior'=>$lote->cantidad_disponible,'motivo'=>'Entrega unidosis #'.$p->id,'created_at'=>now(),'updated_at'=>now()]);
                }
                if ($accion === 'cancelacion') {
                    $destino = StockUbicacion::firstOrCreate(['lote_id'=>$lote->id,'ubicacion_id'=>$bodega->id],['cantidad'=>0]);
                    $destino = StockUbicacion::whereKey($destino->id)->lockForUpdate()->firstOrFail();
                    $antes = (int)$destino->cantidad; $destino->cantidad += $cantidad; $destino->save();
                    \App\Models\TransferenciaInventario::create(['lote_id'=>$lote->id,'ubicacion_origen_id'=>$carro->ubicacion_id,'ubicacion_destino_id'=>$bodega->id,'user_id'=>$usuarioId,'entorno'=>$entorno,'cantidad'=>$cantidad,'stock_origen_anterior'=>$anterior,'stock_origen_posterior'=>$stock->cantidad,'stock_destino_anterior'=>$antes,'stock_destino_posterior'=>$destino->cantidad,'motivo'=>'Devolución unidosis #'.$p->id]);
                }
                foreach ($accion === 'cancelacion' ? ['cancelacion','devolucion'] : [$accion] as $tipo) {
                    MovimientoUnidosis::create(['detalle_unidosis_id'=>$d->id,'user_id'=>$usuarioId,'tipo'=>$tipo,'cantidad'=>$cantidad,'motivo'=>$motivo ?: 'Operación unidosis: '.$tipo,'fecha_movimiento'=>now()]);
                }
            }
            $p->estado = match ($accion) {'validacion'=>'validada','entrega'=>'entregada','cancelacion'=>'cancelada'};
            if ($accion === 'validacion') { $p->validado_por = $usuarioId; $p->fecha_validacion = now(); }
            if ($accion === 'entrega') $p->dispensacion_id = $dispensacionId;
            $p->save();
            if ($accion === 'entrega' && app(SaldoRecetaService::class)->estaAgotada($receta)) { $receta->estado = 'utilizada'; $receta->save(); }
            return $p->load('detalles.movimientos');
        }, 3);
    }

    public function validar(int $id, string $entorno, int $usuarioId, bool $alergiasRevisadas): PreparacionUnidosis
    {
        return $this->cerrarPreparacion($id, $entorno, $usuarioId, 'validacion', $alergiasRevisadas);
    }

    public function entregar(int $id, string $entorno, int $usuarioId, bool $alergiasRevisadas): PreparacionUnidosis
    {
        return $this->cerrarPreparacion($id, $entorno, $usuarioId, 'entrega', $alergiasRevisadas);
    }

    public function cancelar(int $id, string $entorno, int $usuarioId, string $motivo): PreparacionUnidosis
    {
        Validator::make(['motivo'=>$motivo], ['motivo'=>['required','string','max:255']])->validate();
        return $this->cerrarPreparacion($id, $entorno, $usuarioId, 'cancelacion', false, $motivo);
    }
}
