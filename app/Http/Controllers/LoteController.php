<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Services\InventarioService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoteController extends Controller
{
    public function index(
        Request $request,
        InventarioService $inventario
    ) {
        $entorno = (string) $request->session()->get('entorno');

        $inventario->validarEntorno($entorno);

        $bodega = $inventario->obtenerBodega($entorno);
        $salida = $inventario->obtenerUbicacionSalida($entorno);

        $hoy = Carbon::today();
        $limiteAlerta = $hoy->copy()->addDays(30);

        $lotes = Lote::with([
            'medicamento',
            'stocks' => function ($query) use ($entorno) {
                $query->whereHas(
                    'ubicacion',
                    function ($query) use ($entorno) {
                        $query->where('entorno', $entorno);
                    }
                )->with('ubicacion');
            },
        ])
            ->where('entorno', $entorno)
            ->whereHas(
                'stocks.ubicacion',
                function ($query) use ($entorno) {
                    $query->where('entorno', $entorno);
                }
            )
            ->orderBy('fecha_vencimiento')
            ->orderBy('id')
            ->get()
            ->map(function ($lote) use (
                $hoy,
                $limiteAlerta,
                $bodega,
                $salida
            ) {
                $vencimiento = $lote->fecha_vencimiento;

                if ($vencimiento->lte($hoy)) {
                    $estado = 'vencido';
                } elseif ($vencimiento->lte($limiteAlerta)) {
                    $estado = 'proximo_vencer';
                } else {
                    $estado = 'vigente';
                }

                $stockBodega = (int) $lote->stocks
                    ->where('ubicacion_id', $bodega->id)
                    ->sum('cantidad');

                $stockSalida = (int) $lote->stocks
                    ->where('ubicacion_id', $salida->id)
                    ->sum('cantidad');

                $stockTotal = (int) $lote->stocks
                    ->sum('cantidad');

                $utilizable = $vencimiento->gt($hoy)
                    && $lote->medicamento?->activo;

                $lote->setAttribute(
                    'estado_vencimiento',
                    $estado
                );

                $lote->setAttribute(
                    'dias_para_vencer',
                    (int) $hoy->diffInDays($vencimiento, false)
                );

                $lote->setAttribute(
                    'stock_bodega',
                    $stockBodega
                );

                $lote->setAttribute(
                    'stock_salida',
                    $stockSalida
                );

                $lote->setAttribute(
                    'stock_otras_ubicaciones',
                    $stockTotal - $stockBodega - $stockSalida
                );

                $lote->setAttribute(
                    'diferencia_stock',
                    (int) $lote->cantidad_disponible - $stockTotal
                );

                $lote->setAttribute(
                    'cantidad_disponible',
                    $stockTotal
                );

                $lote->setAttribute(
                    'cantidad_utilizable',
                    $utilizable ? $stockTotal : 0
                );

                $lote->setAttribute(
                    'stock_salida_utilizable',
                    $utilizable ? $stockSalida : 0
                );

                return $lote;
            });

        $medicamentos = Medicamento::where('activo', true)
            ->orderBy('nombre')
            ->get([
                'id',
                'nombre',
                'codigo',
                'concentracion',
                'forma_farmaceutica',
                'presentacion',
                'cantidad_contenido',
                'unidad_contenido',
            ]);

        return inertia('Lotes/Index', [
            'lotes' => $lotes,
            'medicamentos' => $medicamentos,
            'entorno' => $entorno,

            'ubicaciones' => [
                'bodega' => [
                    'id' => $bodega->id,
                    'codigo' => $bodega->codigo,
                    'nombre' => $bodega->nombre,
                ],

                'salida' => [
                    'id' => $salida->id,
                    'codigo' => $salida->codigo,
                    'nombre' => $salida->nombre,
                ],
            ],
        ]);
    }

    public function store(
        Request $request,
        InventarioService $inventario
    ) {
        $datos = $request->validate([
            'medicamento_id' => [
                'required',
                'integer',
                'exists:medicamentos,id',
            ],


            'fecha_vencimiento' => [
                'required',
                'date',
            ],

            'fecha_recepcion' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'cantidad_inicial' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $entorno = (string) $request->session()->get('entorno');

        $inventario->validarEntorno($entorno);

        DB::transaction(function () use (
            $datos,
            $request,
            $inventario,
            $entorno
        ) {
            $medicamento = Medicamento::whereKey(
                $datos['medicamento_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            if (! $medicamento->activo) {
                throw ValidationException::withMessages([
                    'medicamento_id' =>
                        'Debes seleccionar un medicamento activo.',
                ]);
            }

            $lote = Lote::create([
                'medicamento_id' => $datos['medicamento_id'],
                'entorno' => $entorno,
                'numero_lote' => 'TMP-' . Str::uuid(),
                'fecha_vencimiento' => $datos['fecha_vencimiento'],
                'fecha_recepcion' => $datos['fecha_recepcion'],
                'cantidad_inicial' => $datos['cantidad_inicial'],
                'cantidad_disponible' => $datos['cantidad_inicial'],
            ]);

            $base = 'SIM-LOT-' . str_pad(
                (string) $lote->id,
                6,
                '0',
                STR_PAD_LEFT
            );

            $numeroLote = $base;
            $sufijo = 1;

            while (
                Lote::where('numero_lote', $numeroLote)
                    ->where('id', '!=', $lote->id)
                    ->exists()
            ) {
                $numeroLote = $base . '-' . $sufijo;
                $sufijo++;
            }

            $lote->update([
                'numero_lote' => $numeroLote,
            ]);

            $stockUbicacion = $inventario->registrarEntrada(
                $lote,
                $entorno
            );

            MovimientoInventario::create([
                'lote_id' => $lote->id,
                'ubicacion_id' => $stockUbicacion->ubicacion_id,
                'user_id' => $request->user()->id,
                'tipo' => 'entrada',
                'cantidad' => $datos['cantidad_inicial'],
                'stock_anterior' => 0,
                'stock_posterior' => $datos['cantidad_inicial'],
                'motivo' => 'Registro inicial del lote ' .
                    $lote->numero_lote,
            ]);

        }, 3);

        return redirect()
            ->route('lotes.index')
            ->with(
                'success',
                'Lote registrado correctamente en la bodega del entorno.'
            );
    }
}
