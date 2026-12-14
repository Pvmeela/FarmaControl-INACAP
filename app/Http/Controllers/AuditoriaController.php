<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $entorno = $request->session()->get('entorno');
        $rol = $request->user()->rol?->nombre;

        abort_unless(
            in_array($entorno, ['privada', 'cesfam'], true),
            403
        );

        abort_unless(
            in_array($rol, [
                'Administrador',
                'Quimico Farmaceutico',
            ], true),
            403
        );

        $filtros = $request->validate([
            'buscar' => 'nullable|string|max:100',
            'modulo' => 'nullable|string|max:100',
            'accion' => 'nullable|string|max:100',
            'rol' => 'nullable|string|max:100',
            'resultado' => 'nullable|in:completada,redirigida,rechazada,fallida',
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d|after_or_equal:desde',
        ]);

        $base = Auditoria::query()
            ->where('entorno', $entorno);

        $hoy = today();
        $inicio = today()->subDays(6);

        $resumen = (clone $base)
            ->selectRaw(
                'COUNT(*) as total,
                SUM(CASE WHEN resultado = ? THEN 1 ELSE 0 END) as completadas,
                SUM(CASE WHEN resultado IN (?, ?) THEN 1 ELSE 0 END) as incidencias,
                SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as hoy',
                [
                    'completada',
                    'rechazada',
                    'fallida',
                    $hoy,
                ]
            )
            ->first();

        $actividad = (clone $base)
            ->where('created_at', '>=', $inicio)
            ->selectRaw('DATE(created_at) as fecha, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'fecha');

        $grafico = collect(range(0, 6))
            ->map(function ($dia) use ($inicio, $actividad) {
                $fecha = $inicio->copy()->addDays($dia);

                return [
                    'etiqueta' => $fecha->format('d/m'),
                    'valor' => (int) (
                        $actividad[$fecha->toDateString()] ?? 0
                    ),
                ];
            });

        $consulta = clone $base;

        if (!empty($filtros['buscar'])) {
            $buscar = $filtros['buscar'];

            $consulta->where(function ($query) use ($buscar) {
                $query->where('usuario', 'like', "%{$buscar}%")
                    ->orWhere('modulo', 'like', "%{$buscar}%")
                    ->orWhere('accion', 'like', "%{$buscar}%")
                    ->orWhere('ruta', 'like', "%{$buscar}%");

                if (ctype_digit($buscar)) {
                    $query->orWhere('id', $buscar);
                }
            });
        }

        foreach (['modulo', 'accion', 'rol', 'resultado'] as $campo) {
            if (!empty($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }

        if (!empty($filtros['desde'])) {
            $consulta->where(
                'created_at',
                '>=',
                $filtros['desde'] . ' 00:00:00'
            );
        }

        if (!empty($filtros['hasta'])) {
            $consulta->where(
                'created_at',
                '<=',
                $filtros['hasta'] . ' 23:59:59'
            );
        }

        $opciones = [];

        foreach (['modulo', 'accion', 'rol'] as $campo) {
            $opciones[$campo] = (clone $base)
                ->whereNotNull($campo)
                ->distinct()
                ->orderBy($campo)
                ->pluck($campo);
        }

        return Inertia::render('Auditoria/Index', [
            'entorno' => $entorno,
            'registros' => $consulta
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString(),
            'filtros' => $filtros,
            'opciones' => $opciones,
            'grafico' => $grafico,
            'resumen' => [
                'total' => (int) $resumen->total,
                'hoy' => (int) $resumen->hoy,
                'completadas' => (int) $resumen->completadas,
                'incidencias' => (int) $resumen->incidencias,
            ],
        ]);
    }
}
