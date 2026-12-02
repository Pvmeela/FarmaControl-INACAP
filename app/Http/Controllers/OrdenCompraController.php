<?php

namespace App\Http\Controllers;

use App\Models\OrdenCompra;
use App\Models\Proveedor;
use App\Models\Medicamento;
use App\Services\CompraService;
use App\Services\InventarioService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class OrdenCompraController extends Controller
{
    public function index(
        Request $request,
        InventarioService $inventario
    ) {
        $entorno = (string) $request->session()->get('entorno');

        $inventario->validarEntorno($entorno);

        return Inertia::render('OrdenesCompra/Index', [
            'entorno' => $entorno,

            'ordenes' => OrdenCompra::with([
                'proveedor',
                'detalles.medicamento',
                'detalles.recepciones.lote',
            ])
                ->where('entorno', $entorno)
                ->orderByDesc('id')
                ->get(),

            'proveedores' => Proveedor::where('activo', true)
                ->orderBy('razon_social')
                ->get(),

            'medicamentos' => Medicamento::where('activo', true)
                ->orderBy('nombre')
                ->get(),
        ]);
    }

    public function store(
        Request $request,
        CompraService $compras
    ) {
        $datos = $request->validate([
            'proveedor_id' => [
                'required',
                'integer',
                'exists:proveedores,id',
            ],

            'fecha_entrega_estimada' =>
                'nullable|date|after_or_equal:today',

            'observaciones' =>
                'nullable|string|max:2000',

            'detalles' => 'required|array|min:1|max:100',

            'detalles.*.medicamento_id' => [
                'required',
                'integer',
                'distinct',
                'exists:medicamentos,id',
            ],

            'detalles.*.cantidad' =>
                'required|integer|min:1|max:1000000',

            'detalles.*.precio_unitario' =>
                'required|numeric|min:0.01|max:100000000|decimal:0,2',

            'detalles.*.observaciones' =>
                'nullable|string|max:2000',
        ]);

        $subtotalCentavos = 0;

        foreach ($datos['detalles'] as $detalle) {
            $subtotalCentavos +=
                (int) round($detalle['precio_unitario'] * 100)
                * (int) $detalle['cantidad'];

            if ($subtotalCentavos > 84033613445378) {
                throw ValidationException::withMessages([
                    'detalles' =>
                        'El importe supera el máximo permitido.',
                ]);
            }
        }

        $compras->crearOrden(
            $datos,
            (string) $request->session()->get('entorno'),
            $request->user()->id
        );

        return back()->with(
            'success',
            'Orden de compra creada correctamente.'
        );
    }

    public function emitir(
        Request $request,
        int $orden,
        CompraService $compras
    ) {
        $compras->emitirOrden(
            $orden,
            (string) $request->session()->get('entorno')
        );

        return back()->with(
            'success',
            'Orden de compra emitida correctamente.'
        );
    }

    public function cancelar(
        Request $request,
        int $orden,
        CompraService $compras
    ) {
        $compras->cancelarOrden(
            $orden,
            (string) $request->session()->get('entorno')
        );

        return back()->with(
            'success',
            'Orden de compra cancelada correctamente.'
        );
    }

    public function recepcionar(
        Request $request,
        int $orden,
        CompraService $compras
    ) {
        $compras->recepcionarMedicamento(
            $orden,
            $request->all(),
            (string) $request->session()->get('entorno'),
            $request->user()->id
        );

        return back()->with(
            'success',
            'Medicamentos recepcionados correctamente.'
        );
    }
}