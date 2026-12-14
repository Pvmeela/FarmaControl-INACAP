<?php

namespace App\Http\Controllers;

use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Models\DetalleVenta;
use App\Models\DetalleDispensacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MedicamentoControladoController extends Controller
{
    public function index(Request $request)
    {
        $entorno = $request->session()->get('entorno');

        abort_unless(
            in_array($entorno, ['privada', 'cesfam'], true),
            403
        );

        $rol = $request->user()->rol?->nombre;

        $gestion = in_array($rol, [
            'Administrador',
            'Quimico Farmaceutico',
        ], true);

        abort_unless(
            $gestion || $rol === 'Tecnico en Farmacia',
            403
        );

        $hoy = today();
        $limite = today()->addDays(30);

        $medicamentos = Medicamento::query()
            ->where('es_controlado', true)
            ->with([
                'lotes' => function ($query) use ($entorno) {
                    $query->where('entorno', $entorno);
                },
                'lotes.stocks' => function ($query) use ($entorno) {
                    $query->whereHas(
                        'ubicacion',
                        fn ($q) => $q->where('entorno', $entorno)
                    )->with('ubicacion');
                },
            ])
            ->orderBy('nombre')
            ->get()
            ->map(function ($medicamento) use ($hoy, $limite) {

                $fisico = 0;
                $utilizable = 0;
                $vencido = 0;
                $proximo = 0;

                foreach ($medicamento->lotes as $lote) {
                    foreach ($lote->stocks as $stock) {
                        $cantidad = (int) $stock->cantidad;

                        $fisico += $cantidad;

                        if ($lote->fecha_vencimiento->lte($hoy)) {
                            $vencido += $cantidad;
                            continue;
                        }

                        if (!$medicamento->activo ||
                            !$stock->ubicacion?->activo) {
                            continue;
                        }

                        $utilizable += $cantidad;

                        if ($lote->fecha_vencimiento->lte($limite)) {
                            $proximo += $cantidad;
                        }
                    }
                }

                return [
                    'id' => $medicamento->id,
                    'codigo' => $medicamento->codigo,
                    'nombre' => $medicamento->nombre,
                    'principio_activo' => $medicamento->principio_activo,
                    'concentracion' => $medicamento->concentracion,
                    'tipo_control' => $medicamento->tipo_control,
                    'tipo_receta' => $medicamento->tipo_receta,
                    'activo' => $medicamento->activo,
                    'stock_minimo' => $medicamento->stock_minimo,
                    'stock_fisico' => $fisico,
                    'stock_utilizable' => $utilizable,
                    'stock_vencido' => $vencido,
                    'stock_proximo' => $proximo,
                ];
            });

        $movimientos = collect();
        $operaciones = collect();
        $retenciones = collect();

        if ($gestion) {
            $movimientos = MovimientoInventario::query()
                ->whereHas('lote', function ($query) use ($entorno) {
                    $query->where('entorno', $entorno)
                        ->whereHas('medicamento', fn ($q) =>
                            $q->where('es_controlado', true)
                        );
                })
                ->whereHas('ubicacion', fn ($q) =>
                    $q->where('entorno', $entorno)
                )
                ->with([
                    'lote.medicamento',
                    'ubicacion',
                    'usuario:id,name',
                ])
                ->latest('id')
                ->limit(200)
                ->get()
                ->map(fn ($movimiento) => [
                    'codigo' => $movimiento->codigo_interno,
                    'medicamento' => $movimiento->lote?->medicamento?->nombre,
                    'lote' => $movimiento->lote?->numero_lote,
                    'ubicacion' => $movimiento->ubicacion?->nombre,
                    'tipo' => $movimiento->tipo,
                    'cantidad' => $movimiento->cantidad,
                    'anterior' => $movimiento->stock_anterior,
                    'posterior' => $movimiento->stock_posterior,
                    'responsable' => $movimiento->usuario?->name,
                    'motivo' => $movimiento->motivo,
                    'fecha' => $movimiento->created_at?->toDateTimeString(),
                ]);

            if ($entorno === 'privada') {
                $operaciones = DetalleVenta::query()
                    ->whereHas('medicamento', fn ($q) =>
                        $q->where('es_controlado', true)
                    )
                    ->with([
                        'medicamento',
                        'venta.receta.responsableRetencion:id,name',
                        'venta.usuario:id,name',
                        'venta.responsableAutorizacion:id,name',
                    ])
                    ->latest('id')
                    ->limit(200)
                    ->get()
                    ->map(fn ($detalle) => [
                        'id' => $detalle->id,
                        'codigo' => $detalle->venta?->codigo_interno,
                        'medicamento' => $detalle->medicamento?->nombre,
                        'cantidad' => $detalle->cantidad,
                        'fecha' => $detalle->venta?->fecha_venta?->toDateTimeString(),
                        'responsable' => $detalle->venta?->usuario?->name,
                        'autorizado_por' => $detalle->venta?->responsableAutorizacion?->name,
                        'receta' => $detalle->venta?->receta?->codigo_receta,
                    ]);
            } else {
                $operaciones = DetalleDispensacion::query()
                    ->whereHas('medicamento', fn ($q) =>
                        $q->where('es_controlado', true)
                    )
                    ->with([
                        'medicamento',
                        'dispensacion.receta.responsableRetencion:id,name',
                        'dispensacion.usuario:id,name',
                    ])
                    ->latest('id')
                    ->limit(200)
                    ->get()
                    ->map(fn ($detalle) => [
                        'id' => $detalle->id,
                        'codigo' => 'DIS-' . str_pad(
                            (string) $detalle->dispensacion_id,
                            6, '0', STR_PAD_LEFT
                        ),
                        'medicamento' => $detalle->medicamento?->nombre,
                        'cantidad' => $detalle->cantidad,
                        'fecha' => $detalle->dispensacion?->fecha_dispensacion?->toDateTimeString(),
                        'responsable' => $detalle->dispensacion?->usuario?->name,
                        'autorizado_por' => null,
                        'receta' => $detalle->dispensacion?->receta?->codigo_receta,
                    ]);
            }

            $tabla = $entorno === 'privada'
                ? 'ventas'
                : 'dispensaciones';

            $detalles = $entorno === 'privada'
                ? 'detalle_ventas'
                : 'detalle_dispensaciones';

            $clave = $entorno === 'privada'
                ? 'venta_id'
                : 'dispensacion_id';

            $retenciones = DB::table('recetas as r')
                ->join('users as u', 'u.id', '=', 'r.retenida_por')
                ->whereNotNull('r.fecha_retencion')
                ->whereExists(function ($query) use (
                    $tabla, $detalles, $clave
                ) {
                    $query->selectRaw('1')
                        ->from($tabla . ' as o')
                        ->join(
                            $detalles . ' as d',
                            'd.' . $clave,
                            '=',
                            'o.id'
                        )
                        ->join(
                            'medicamentos as m',
                            'm.id',
                            '=',
                            'd.medicamento_id'
                        )
                        ->whereColumn('o.receta_id', 'r.id')
                        ->where('m.es_controlado', true);
                })
                ->orderByDesc('r.fecha_retencion')
                ->limit(200)
                ->get([
                    'r.id',
                    'r.codigo_receta',
                    'r.tipo_receta',
                    'r.fecha_retencion',
                    'u.name as responsable',
                ]);
        }

        return Inertia::render('MedicamentosControlados/Index', [
            'entorno' => $entorno,
            'gestion' => $gestion,
            'medicamentos' => $medicamentos,
            'movimientos' => $movimientos,
            'operaciones' => $operaciones,
            'retenciones' => $retenciones,
        ]);
    }
}
