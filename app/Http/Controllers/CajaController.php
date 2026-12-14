<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Services\CajaService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CajaController extends Controller
{
    public function index(
        Request $request,
        CajaService $servicio
    ) {
        $usuario = $request->user();

        $caja = $servicio->obtenerCajaAbierta($usuario->id);

        $historial = Caja::query()
            ->with('usuario:id,name')
            ->withCount('ventas')
            ->when(
                !in_array($usuario->rol?->nombre, [
                    'Administrador',
                    'Quimico Farmaceutico',
                ], true),
                fn ($consulta) => $consulta->where(
                    'user_id',
                    $usuario->id
                )
            )
            ->where('estado', 'cerrada')
            ->orderByDesc('fecha_cierre')
            ->paginate(15);

        $ventas = $caja
            ? $caja->ventas()
                ->select([
                    'id',
                    'caja_id',
                    'fecha_venta',
                    'tipo_comprobante',
                    'medio_pago',
                    'total',
                ])
                ->orderByDesc('fecha_venta')
                ->limit(100)
                ->get()
            : [];

        return Inertia::render('Caja/Index', [
'responsable' => [                'nombre' => $usuario->name,                'rut' => $usuario->rut,                'rol' => $usuario->rol?->nombre,            ],
            'cajaActual' => $caja,
            'resumen' => $caja
                ? $servicio->resumen($caja)
                : null,
            'historial' => $historial,
            'ventas' => $ventas,
            'mediosPago' => CajaService::MEDIOS_PAGO,
        ]);
    }

    public function reporte(Request $request, int $caja, CajaService $servicio)
    {
        $usuario = $request->user();
        $caja = Caja::with('usuario:id,name')->findOrFail($caja);
        abort_unless((int) $caja->user_id === (int) $usuario->id || (
            !$caja->estaAbierta() && in_array($usuario->rol?->nombre,
                ['Administrador', 'Quimico Farmaceutico'], true)
        ), 403);
        $resumen = $caja->estaAbierta() ? $servicio->resumen($caja) : $caja->toArray();
        $ventas = $caja->ventas()->orderBy('fecha_venta')->get();
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.caja', compact('caja', 'resumen', 'ventas'))
            ->setPaper('a4')->download($caja->codigo_interno . '.pdf');
    }

    public function abrir(
        Request $request,
        CajaService $servicio
    ) {
        $datos = $request->validate([
            'monto_apertura' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $servicio->abrir(
            $request->user()->id,
            (string) $datos['monto_apertura'],
            $datos['observaciones'] ?? null
        );

        return redirect()
            ->route('caja.index')
            ->with('success', 'Caja abierta correctamente.');
    }

    public function cerrar(
        Request $request,
        int $caja,
        CajaService $servicio
    ) {
        $datos = $request->validate([
            'efectivo_declarado' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $servicio->cerrar(
            $request->user()->id,
            $caja,
            (string) $datos['efectivo_declarado'],
            $datos['observaciones'] ?? null
        );

        return redirect()
            ->route('caja.index')
            ->with('success', 'Caja cerrada correctamente.');
    }
}
