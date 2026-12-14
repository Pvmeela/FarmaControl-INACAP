<?php

namespace App\Http\Controllers;

use App\Models\AjusteInventario;
use App\Models\Lote;
use App\Models\Ubicacion;
use App\Services\InventarioService;
use App\Services\ReposicionStockService;
use Illuminate\Http\Request;

class ReposicionStockController extends Controller
{
    public function index(
        Request $request,
        ReposicionStockService $servicio,
        InventarioService $inventario
    ) {
        $entorno = (string) $request->session()->get('entorno');

        $inventario->validarEntorno($entorno);

        $lotes = Lote::with([
            'medicamento',
            'stocks.ubicacion',
        ])
            ->where('entorno', $entorno)
            ->orderBy('fecha_vencimiento')
            ->get();

        $ubicaciones = Ubicacion::where('entorno', $entorno)
            ->where('activo', true)
            ->whereNotIn('tipo', ['carro_paro', 'carro_unidosis'])
            ->orderBy('codigo')
            ->get();

        $ajustes = AjusteInventario::with([
            'lote.medicamento',
            'ubicacion',
            'usuario',
            'autorizador',
        ])
            ->where('entorno', $entorno)
            ->orderByDesc('id')
            ->get();

        return inertia('ReposicionStock/Index', [
            'entorno' => $entorno,
            'alertas' => $servicio->alertas($entorno),
            'lotes' => $lotes,
            'ubicaciones' => $ubicaciones,
            'ajustes' => $ajustes,
        ]);
    }

    public function reponer(
        Request $request,
        ReposicionStockService $servicio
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
                'max:1000000',
            ],
        ]);

        $servicio->reponer(
            (int) $datos['medicamento_id'],
            (int) $datos['cantidad'],
            (string) $request->session()->get('entorno'),
            $request->user()->id
        );

        return redirect()
            ->route('reposicion-stock.index')
            ->with('success', 'Reposición realizada correctamente.');
    }

    public function registrarConteo(
        Request $request,
        ReposicionStockService $servicio
    ) {
        $datos = $request->validate([
            'lote_id' => [
                'required',
                'integer',
                'exists:lotes,id',
            ],
            'ubicacion_id' => [
                'required',
                'integer',
                'exists:ubicaciones,id',
            ],
            'stock_fisico' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],
            'motivo' => [
                'required',
                'string',
                'max:255',
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $servicio->registrarConteo(
            (int) $datos['lote_id'],
            (int) $datos['ubicacion_id'],
            (int) $datos['stock_fisico'],
            $datos['motivo'],
            $datos['observaciones'] ?? null,
            (string) $request->session()->get('entorno'),
            $request->user()->id
        );

        return redirect()
            ->route('reposicion-stock.index')
            ->with('success', 'Solicitud de ajuste registrada.');
    }

    public function resolver(
        Request $request,
        int $ajuste,
        ReposicionStockService $servicio
    ) {
        $datos = $request->validate([
            'aprobar' => [
                'required',
                'boolean',
            ],
            'motivo_resolucion' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        $resultado = $servicio->resolver(
            $ajuste,
            $request->boolean('aprobar'),
            $datos['motivo_resolucion'],
            (string) $request->session()->get('entorno'),
            $request->user()->id
        );

        return redirect()
            ->route('reposicion-stock.index')
            ->with(
                'success',
                $resultado->estado === 'aprobado'
                    ? 'Ajuste aprobado correctamente.'
                    : 'Solicitud de ajuste rechazada.'
            );
    }
}
