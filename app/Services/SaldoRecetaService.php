<?php

namespace App\Services;

use App\Models\Receta;
use Illuminate\Support\Facades\DB;

class SaldoRecetaService
{
    public function obtener(
        Receta $receta,
        int $medicamentoId
    ): array {
        $prescrita = (int) $receta->detalles()
            ->where('medicamento_id', $medicamentoId)
            ->sum('cantidad_prescrita');

        $vendida = (int) DB::table('detalle_ventas as detalle')
            ->join(
                'ventas as venta',
                'venta.id',
                '=',
                'detalle.venta_id'
            )
            ->where('venta.receta_id', $receta->id)
            ->where('detalle.medicamento_id', $medicamentoId)
            ->sum('detalle.cantidad');

        $dispensada = (int) DB::table('detalle_dispensaciones as detalle')
            ->join(
                'dispensaciones as dispensacion',
                'dispensacion.id',
                '=',
                'detalle.dispensacion_id'
            )
            ->where('dispensacion.receta_id', $receta->id)
            ->where('detalle.medicamento_id', $medicamentoId)
            ->sum('detalle.cantidad');

        $utilizada = $vendida + $dispensada;

        return [
            'prescrita' => $prescrita,
            'vendida' => $vendida,
            'dispensada' => $dispensada,
            'utilizada' => $utilizada,
            'disponible' => max(0, $prescrita - $utilizada),
        ];
    }

    public function estaAgotada(Receta $receta): bool
    {
        $medicamentos = $receta->detalles()
            ->pluck('medicamento_id')
            ->unique();

        if ($medicamentos->isEmpty()) {
            return false;
        }

        foreach ($medicamentos as $medicamentoId) {
            $saldo = $this->obtener(
                $receta,
                (int) $medicamentoId
            );

            if ($saldo['disponible'] > 0) {
                return false;
            }
        }

        return true;
    }
}