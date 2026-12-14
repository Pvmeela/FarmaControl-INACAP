<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\TransferenciaInventario;
use App\Models\Ubicacion;
use App\Services\InventarioService;
use Illuminate\Http\Request;

class TransferenciaInventarioController extends Controller
{
    /**
     * Mostrar transferencias del entorno seleccionado.
     */
    public function index(
        Request $request,
        InventarioService $inventario
    ) {
        $entorno = (string) $request->session()->get('entorno');

        $inventario->validarEntorno($entorno);

        $ubicaciones = Ubicacion::where('entorno', $entorno)
            ->where('activo', true)
            ->whereNotIn('tipo', ['carro_paro', 'carro_unidosis'])
            ->orderBy('nombre')
            ->get();

        $lotes = Lote::with([
            'medicamento',
            'stocks.ubicacion',
        ])
            ->where('entorno', $entorno)
            ->whereDate('fecha_vencimiento', '>', today())
            ->where('cantidad_disponible', '>', 0)
            ->whereHas('medicamento', function ($query) {
                $query->where('activo', true);
            })
            ->orderBy('fecha_vencimiento')
            ->get();

        $transferencias = TransferenciaInventario::with([
            'lote.medicamento',
            'origen',
            'destino',
            'usuario',
        ])
            ->where('entorno', $entorno)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return inertia('Transferencias/Index', [
            'entorno' => $entorno,
            'ubicaciones' => $ubicaciones,
            'lotes' => $lotes,
            'transferencias' => $transferencias,
        ]);
    }

    /**
     * Registrar una transferencia.
     */
    public function store(
        Request $request,
        InventarioService $inventario
    ) {
        $datos = $request->validate([
            'lote_id' => [
                'required',
                'integer',
                'exists:lotes,id',
            ],
            'ubicacion_origen_id' => [
                'required',
                'integer',
                'exists:ubicaciones,id',
            ],
            'ubicacion_destino_id' => [
                'required',
                'integer',
                'exists:ubicaciones,id',
                'different:ubicacion_origen_id',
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

        $inventario->transferir(
            (int) $datos['lote_id'],
            (int) $datos['ubicacion_origen_id'],
            (int) $datos['ubicacion_destino_id'],
            (int) $datos['cantidad'],
            $entorno,
            $request->user()->id,
            $datos['motivo']
        );

        return redirect()
            ->route('transferencias.index')
            ->with(
                'success',
                'Transferencia registrada correctamente.'
            );
    }
}
