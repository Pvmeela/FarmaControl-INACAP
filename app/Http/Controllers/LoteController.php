<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Services\InventarioService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoteController extends Controller
{
    /**
     * Mostrar lotes, medicamentos y alertas de vencimiento.
     */
    public function index(
        Request $request,
        InventarioService $inventario
    ) {
        $entorno = (string) $request->session()->get('entorno');

        $inventario->validarEntorno($entorno);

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
            ->whereHas(
                'stocks.ubicacion',
                function ($query) use ($entorno) {
                    $query->where('entorno', $entorno);
                }
            )
            ->where('entorno', $entorno)
            ->orderBy('fecha_vencimiento')
            ->get()
            ->map(function ($lote) use ($hoy, $limiteAlerta) {

                $vencimiento = $lote->fecha_vencimiento;

                // Clasificar el estado de vencimiento.
                if ($vencimiento->lt($hoy)) {
                    $estado = 'vencido';
                } elseif ($vencimiento->lte($limiteAlerta)) {
                    $estado = 'proximo_vencer';
                } else {
                    $estado = 'vigente';
                }

                // Agregar información para la pantalla.
                $lote->setAttribute(
                    'estado_vencimiento',
                    $estado
                );

                $lote->setAttribute(
                    'dias_para_vencer',
                    (int) $hoy->diffInDays($vencimiento, false)
                );

                // Mostrar solamente el stock del entorno seleccionado.
                $lote->setAttribute(
                    'cantidad_disponible',
                    (int) $lote->stocks->sum('cantidad')
                );

                return $lote;
            });

        // Obtener medicamentos activos.
        $medicamentos = Medicamento::where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo']);

        return inertia('Lotes/Index', [
            'lotes' => $lotes,
            'medicamentos' => $medicamentos,
        ]);
    }

    /**
     * Registrar un nuevo lote y su movimiento de entrada.
     */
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
            'numero_lote' => [
                'required',
                'string',
                'max:100',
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

            // Bloquear el medicamento durante el registro.
            $medicamento = Medicamento::whereKey(
                $datos['medicamento_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            // Validar que el medicamento esté activo.
            if (! $medicamento->activo) {
                throw ValidationException::withMessages([
                    'medicamento_id' => 'Debes seleccionar un medicamento activo.',
                ]);
            }

            // Evitar duplicados del mismo lote y medicamento.
            $existe = Lote::where(
                'medicamento_id',
                $datos['medicamento_id']
            )
                ->where(
                    'numero_lote',
                    $datos['numero_lote']
                )
                ->where('entorno', $entorno)
                ->exists();

            if ($existe) {
                throw ValidationException::withMessages([
                    'numero_lote' => 'Este número de lote ya está registrado para el medicamento.',
                ]);
            }

            // Crear el lote con sus existencias iniciales.
            $lote = Lote::create([
                'medicamento_id' => $datos['medicamento_id'],
                'entorno' => $entorno,
                'numero_lote' => $datos['numero_lote'],
                'fecha_vencimiento' => $datos['fecha_vencimiento'],
                'fecha_recepcion' => $datos['fecha_recepcion'],
                'cantidad_inicial' => $datos['cantidad_inicial'],
                'cantidad_disponible' => $datos['cantidad_inicial'],
            ]);

            // Asignar el stock a la bodega del entorno seleccionado.
            $stockUbicacion = $inventario->registrarEntrada(
                $lote,
                $entorno
            );

            // Registrar automáticamente el movimiento de entrada.
            MovimientoInventario::create([
                'lote_id' => $lote->id,
                'ubicacion_id' => $stockUbicacion->ubicacion_id,
                'user_id' => $request->user()->id,
                'tipo' => 'entrada',
                'cantidad' => $datos['cantidad_inicial'],
                'stock_anterior' => 0,
                'stock_posterior' => $datos['cantidad_inicial'],
                'motivo' => 'Registro inicial del lote '.
                    $datos['numero_lote'],
            ]);

        }, 3);

        return redirect()
            ->route('lotes.index')
            ->with(
                'success',
                'Lote registrado correctamente y entrada de inventario registrada.'
            );
    }
}
