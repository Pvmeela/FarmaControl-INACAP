<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CajaService
{
    public const MEDIOS_PAGO = [
        'efectivo',
        'debito',
        'credito',
        'transferencia',
    ];

    public function obtenerCajaAbierta(int $usuarioId): ?Caja
    {
        return Caja::query()
            ->where('user_id', $usuarioId)
            ->where('estado', 'abierta')
            ->first();
    }

    public function bloquearUsuario(int $usuarioId): void
    {
        User::query()
            ->whereKey($usuarioId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function abrir(
        int $usuarioId,
        string $monto,
        ?string $observaciones = null
    ): Caja {
        return DB::transaction(function () use (
            $usuarioId,
            $monto,
            $observaciones
        ) {
            $this->bloquearUsuario($usuarioId);

            if ($this->obtenerCajaAbierta($usuarioId)) {
                throw ValidationException::withMessages([
                    'caja' => 'Ya tienes una caja abierta.',
                ]);
            }

            $usuario = User::with("rol")->findOrFail($usuarioId);

            return Caja::create([
                "responsable_nombre" => $usuario->name,
                "responsable_rut" => $usuario->rut,
                "responsable_rol" => $usuario->rol?->nombre,

                'user_id' => $usuarioId,
                'fecha_apertura' => now(),
                'monto_apertura' => $monto,
                'estado' => 'abierta',
                'observaciones_apertura' => $observaciones,
            ]);
        }, 3);
    }

    // Debe ejecutarse dentro de la transacción de venta.
    public function obtenerCajaParaVenta(int $usuarioId): Caja
    {
        $this->bloquearUsuario($usuarioId);

        $caja = Caja::query()
            ->where('user_id', $usuarioId)
            ->where('estado', 'abierta')
            ->lockForUpdate()
            ->first();

        if (!$caja) {
            throw ValidationException::withMessages([
                'caja' => 'Debes abrir una caja antes de registrar ventas.',
            ]);
        }

        return $caja;
    }

    public function resumen(Caja $caja): array
    {
        $totales = [
            'efectivo' => 0,
            'debito' => 0,
            'credito' => 0,
            'transferencia' => 0,
        ];

        $ventas = $caja->ventas()
            ->select(['total', 'medio_pago'])
            ->get();

        foreach ($ventas as $venta) {
            if (!array_key_exists($venta->medio_pago, $totales)) {
                throw ValidationException::withMessages([
                    'caja' => 'Existe una venta con medio de pago inválido.',
                ]);
            }

            $totales[$venta->medio_pago] +=
                $this->centavos((string) $venta->total);
        }

        $esperado =
            $this->centavos((string) $caja->monto_apertura)
            + $totales['efectivo'];

        return [
            'cantidad_ventas' => $ventas->count(),
            'total_ventas' => $this->importe(array_sum($totales)),
            'total_efectivo' => $this->importe($totales['efectivo']),
            'total_debito' => $this->importe($totales['debito']),
            'total_credito' => $this->importe($totales['credito']),
            'total_transferencia' => $this->importe($totales['transferencia']),
            'efectivo_esperado' => $this->importe($esperado),
        ];
    }

    public function cerrar(
        int $usuarioId,
        int $cajaId,
        string $efectivoDeclarado,
        ?string $observaciones = null
    ): Caja {
        return DB::transaction(function () use (
            $usuarioId,
            $cajaId,
            $efectivoDeclarado,
            $observaciones
        ) {
            $this->bloquearUsuario($usuarioId);

            $caja = Caja::query()
                ->whereKey($cajaId)
                ->where('user_id', $usuarioId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$caja->estaAbierta()) {
                throw ValidationException::withMessages([
                    'caja' => 'Esta caja ya se encuentra cerrada.',
                ]);
            }

            $resumen = $this->resumen($caja);

            $diferencia =
                $this->centavos($efectivoDeclarado)
                - $this->centavos($resumen['efectivo_esperado']);

            $usuario = User::with("rol")->findOrFail($usuarioId);


            // FC-VALIDACION-CUADRATURA
            if ($diferencia !== 0 && trim($observaciones ?? '') === '') {
                throw ValidationException::withMessages([
                    'observaciones' =>
                        'Debes justificar la diferencia de efectivo antes de cerrar la caja.',
                ]);
            }

            $caja->update([
                "cerrado_por" => $usuario->id,
                "cierre_nombre" => $usuario->name,
                "cierre_rut" => $usuario->rut,
                "cierre_rol" => $usuario->rol?->nombre,

                'fecha_cierre' => now(),
                'estado' => 'cerrada',
                'total_ventas' => $resumen['total_ventas'],
                'total_efectivo' => $resumen['total_efectivo'],
                'total_debito' => $resumen['total_debito'],
                'total_credito' => $resumen['total_credito'],
                'total_transferencia' => $resumen['total_transferencia'],
                'efectivo_esperado' => $resumen['efectivo_esperado'],
                'efectivo_declarado' => $efectivoDeclarado,
                'diferencia' => $this->importe($diferencia),
                'observaciones_cierre' => $observaciones,
            ]);

            return $caja->refresh();
        }, 3);
    }

    private function centavos(string $valor): int
    {
        $partes = explode('.', $valor, 2);

        return ((int) $partes[0] * 100)
            + (int) substr(
                str_pad($partes[1] ?? '', 2, '0'),
                0,
                2
            );
    }

    private function importe(int $centavos): string
    {
        $signo = $centavos < 0 ? '-' : '';
        $centavos = abs($centavos);

        return $signo . sprintf(
            '%d.%02d',
            intdiv($centavos, 100),
            $centavos % 100
        );
    }
}
