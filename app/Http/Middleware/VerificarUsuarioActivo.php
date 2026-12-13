<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class VerificarUsuarioActivo
{
    private const ROLES_PERMITIDOS = [
        'Administrador',
        'Quimico Farmaceutico',
        'Tecnico en Farmacia',
        'Vendedor',
        'Personal Clinico',
    ];

    /**
     * Verificar que el usuario esté activo
     * y tenga un rol autorizado.
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $usuario = $request->user();

        if (
            $usuario &&
            (
                !$usuario->activo ||
                !$usuario->rol ||
                !in_array(
                    $usuario->rol->nombre,
                    self::ROLES_PERMITIDOS,
                    true
                )
            )
        ) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Invalidar el historial de navegación anterior.
            Inertia::clearHistory();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Tu cuenta no está habilitada para acceder al sistema.',
                ]);
        }

        $rol = $usuario?->rol?->nombre;
        $entorno = $request->session()->get('entorno');

        // Permitir cerrar sesion a cualquier usuario autenticado.
        if (
            !$usuario ||
            $request->routeIs(
                'logout',
                'inicio',
                'seleccionar.entorno'
            )
        ) {
            return $next($request);
        }

        $entornosPermitidos = match ($rol) {
            'Administrador',
            'Quimico Farmaceutico',
            'Tecnico en Farmacia' => ['privada', 'cesfam'],
            'Vendedor' => ['privada'],
            'Personal Clinico' => ['cesfam'],
            default => [],
        };

        if (!in_array($entorno, $entornosPermitidos, true)) {
            $request->session()->forget('entorno');

            if ($request->routeIs('dashboard') && ($request->isMethod('GET') || $request->isMethod('HEAD'))) {
                return redirect()->route('inicio');
            }

            abort(403, 'Debes seleccionar un entorno autorizado.');
        }

        if ($rol === 'Vendedor') {
            abort_unless(
                $entorno === 'privada',
                403,
                'El vendedor solo puede acceder a farmacia privada.'
            );

            $rutasPermitidas = [
                'dashboard',
                'medicamentos.index',
                'ventas.index',
                'ventas.store',
                'ventas.comprobante',
                'ventas.pdf',
                'ventas.pdf.descargar',
            ];

            abort_unless(
                in_array(
                    $request->route()?->getName(),
                    $rutasPermitidas,
                    true
                ),
                403,
                'No tienes permisos para realizar esta operacion.'
            );
        }

        if ($rol === 'Personal Clinico') {
            abort_unless(
                $entorno === 'cesfam',
                403,
                'El personal clinico solo puede acceder a CESFAM.'
            );

            $rutasPermitidas = [
                'dashboard',
                'medicamentos.index',
            ];

            abort_unless(
                in_array(
                    $request->route()?->getName(),
                    $rutasPermitidas,
                    true
                ),
                403,
                'No tienes permisos para realizar esta operacion.'
            );
        }

        return $next($request);
    }
}
