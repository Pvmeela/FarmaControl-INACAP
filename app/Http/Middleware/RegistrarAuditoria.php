<?php

namespace App\Http\Middleware;

use App\Models\Auditoria;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class RegistrarAuditoria
{
    private const MODULOS = [
        'login' => 'Autenticacion',
        'logout' => 'Autenticacion',
        'seleccionar' => 'Autenticacion',
        'medicamentos' => 'Medicamentos',
        'lotes' => 'Inventario y lotes',
        'movimientos' => 'Movimientos',
        'transferencias' => 'Transferencias',
        'reposicion-stock' => 'Reposicion y ajustes',
        'proveedores' => 'Proveedores',
        'ordenes-compra' => 'Ordenes de compra',
        'caja' => 'Caja diaria',
        'ventas' => 'Ventas',
        'convenios' => 'Convenios',
        'pacientes' => 'Pacientes',
        'recetas' => 'Recetas',
        'dispensaciones' => 'Dispensaciones',
        'programas-salud' => 'Programas de salud',
        'canastas' => 'Programas de salud',
        'carros-paro' => 'Carro de paro',
        'carros-unidosis' => 'Carro unidosis',
        'usuarios' => 'Usuarios',
        'auditoria' => 'Auditoria',
        'reportes' => 'Reportes',
    ];

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $ruta = $request->route();
        $nombre = $ruta?->getName() ?? '';
        $prefijo = explode('.', $nombre)[0];

        $modulo = self::MODULOS[$prefijo] ?? null;

        $esEscritura = in_array(
            $request->method(),
            ['POST', 'PUT', 'PATCH', 'DELETE'],
            true
        );

        $esConsultaSensible =
            $nombre === 'auditoria.index' ||
            $nombre === 'reportes.exportar' ||
            $nombre === 'seleccionar.entorno' ||
            str_contains($nombre, '.pdf') ||
            str_contains($nombre, '.comprobante');

        if (
            !$modulo ||
            str_contains($nombre, 'buscar-paciente') ||
            (!$esEscritura && !$esConsultaSensible)
        ) {
            return $next($request);
        }

        $usuario = $request->user();
        $rol = $usuario?->rol?->nombre;
        $entorno = $request->session()->get('entorno');

        $codigo = 500;
        $resultado = 'fallida';

        try {
            $respuesta = $next($request);
            $codigo = $respuesta->getStatusCode();

            $errores = $request->session()->get('errors');

            if ($codigo >= 500) {
                $resultado = 'fallida';
            } elseif (
                $codigo >= 400 ||
                ($errores && $errores->any())
            ) {
                $resultado = 'rechazada';
            } elseif ($codigo >= 300) {
                $resultado = 'redirigida';
            } else {
                $resultado = 'completada';
            }

            if (
                $nombre === 'login.attempt' &&
                $request->user() &&
                $codigo < 400
            ) {
                $usuario = $request->user();
                $rol = $usuario->rol?->nombre;
                $resultado = 'completada';
            }

            if (
                $nombre === 'logout' &&
                $usuario &&
                !$request->user() &&
                $codigo < 400
            ) {
                $resultado = 'completada';
            }

            return $respuesta;

        } catch (Throwable $error) {

            $codigo = match (true) {
                $error instanceof ValidationException => 422,
                $error instanceof AuthenticationException => 401,
                $error instanceof AuthorizationException => 403,
                $error instanceof HttpExceptionInterface =>
                    $error->getStatusCode(),
                default => 500,
            };

            $resultado = $codigo >= 500
                ? 'fallida'
                : 'rechazada';

            throw $error;

        } finally {

            if (
                $nombre === 'login.attempt' ||
                $nombre === 'seleccionar.entorno'
            ) {
                $entorno = $request->session()->get('entorno');
            }

            if (!in_array($entorno, ['privada', 'cesfam'], true)) {
                $entorno = null;
            }

            try {
                Auditoria::create([
                    'user_id' => $usuario?->id,
                    'usuario' => $usuario?->name,
                    'rol' => $rol,
                    'entorno' => $entorno,
                    'modulo' => $modulo,
                    'accion' => $nombre === 'reportes.exportar'
                        ? match ($ruta?->parameter('formato')) {
                            'pdf' => 'Exportacion PDF',
                            'xlsx' => 'Exportacion Excel',
                            default => 'Exportacion de reporte',
                        }
                        : $this->accion($nombre),
                    'metodo' => $request->method(),
                    'ruta' => $ruta?->uri() ?? $nombre,
                    'codigo_respuesta' => $codigo,
                    'resultado' => $resultado,
                    'sensible' => in_array($prefijo, [
                        'login',
                        'logout',
                        'usuarios',
                        'ventas',
                        'recetas',
                        'dispensaciones',
                        'caja',
                        'auditoria',
                        'reportes',
                        'carros-unidosis',
                    ], true),
                ]);
            } catch (Throwable $errorAuditoria) {
                Log::error('Fallo en registro de auditoria', [
                    'ruta' => $nombre,
                    'tipo' => get_class($errorAuditoria),
                ]);
            }
        }
    }

    private function accion(string $nombre): string
    {
        $acciones = [
            'login.attempt' => 'Inicio de sesion',
            'logout' => 'Cierre de sesion',
            'seleccionar.entorno' => 'Seleccion de entorno',
            'auditoria.index' => 'Consulta de auditoria',
        ];

        if (isset($acciones[$nombre])) {
            return $acciones[$nombre];
        }

        $partes = explode('.', $nombre);
        $accion = end($partes);

        return match ($accion) {
            'store' => 'Registro',
            'update' => 'Modificacion',
            'estado' => 'Cambio de estado',
            'abrir' => 'Apertura',
            'cerrar' => 'Cierre',
            'cancelar' => 'Cancelacion',
            'emitir' => 'Emision',
            'recepcionar' => 'Recepcion',
            'reponer' => 'Reposicion',
            'resolver' => 'Resolucion de ajuste',
            'conteos' => 'Conteo de inventario',
            'asignar' => 'Asignacion',
            'revisiones' => 'Revision',
            'usos' => 'Utilizacion',
            'pdf' => 'Consulta de documento',
            'descargar' => 'Descarga de documento',
            'exportar' => 'Exportacion de reporte',
            'preparar' => 'Preparacion unidosis',
            'validar' => 'Validacion farmaceutica',
            'entregar' => 'Entrega de unidosis',
            'comprobante' => 'Consulta de comprobante',
            default => ucfirst(str_replace('-', ' ', $accion)),
        };
    }
}
