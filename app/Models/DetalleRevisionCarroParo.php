<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleRevisionCarroParo extends Model
{
    protected $table = 'detalle_revisiones_carros_paro';

    protected $fillable = [
        'revision_carro_paro_id',
        'medicamento_id',
        'stock_sistema',
        'stock_fisico',
        'diferencia',
        'stock_util',
        'stock_vencido',
        'stock_proximo_vencer',
        'cantidad_minima',
        'cantidad_objetivo',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'stock_sistema' => 'integer',
            'stock_fisico' => 'integer',
            'diferencia' => 'integer',
            'stock_util' => 'integer',
            'stock_vencido' => 'integer',
            'stock_proximo_vencer' => 'integer',
            'cantidad_minima' => 'integer',
            'cantidad_objetivo' => 'integer',
        ];
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(
            RevisionCarroParo::class,
            'revision_carro_paro_id'
        );
    }

    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(
            Medicamento::class,
            'medicamento_id'
        );
    }
}
