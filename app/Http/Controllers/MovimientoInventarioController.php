<?php

namespace App\Http\Controllers;

use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Services\InventarioService;
use Illuminate\Http\Request;

class MovimientoInventarioController extends Controller
{
    /**
     * Mostrar el historial de movimientos del entorno.
     */
    public function index(
        Request $request,
        InventarioService $inventario
    ) {
        $entorno = (string) $request->session()->get('entorno');

        $inventario->validarEntorno($entorno);

        $movimientos = MovimientoInventario::with([
            'lote.medicamento',
            'usuario',
            'ubicacion',
        ])
            ->whereHas('lote', function ($query) use ($entorno) {
                $query->where('entorno', $entorno);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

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

        return inertia('Movimientos/Index', [
            'movimientos' => $movimientos,
            'medicamentos' => $medicamentos,
        ]);
    }

    /**
     * Registrar una salida de inventario aplicando FEFO.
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
            'cantidad' => [
                'required',
                'integer',
                'min:1',
            ],
            'motivo' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        $entorno = (string) $request->session()->get('entorno');

        $inventario->validarEntorno($entorno);

        // Registrar la salida mediante el servicio de inventario.
        $inventario->registrarSalida(
            (int) $datos['medicamento_id'],
            (int) $datos['cantidad'],
            $entorno,
            $request->user()->id,
            $datos['motivo']
        );

        return redirect()
            ->route('movimientos.index')
            ->with(
                'success',
                'Salida de inventario registrada correctamente.'
            );
    }
}
