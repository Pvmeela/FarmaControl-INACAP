<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCarroParo extends Model
{
    protected $table = 'detalle_carros_paro';

    protected $fillable = [
        'carro_paro_id',
        'medicamento_id',
        'cantidad_minima',
        'cantidad_objetivo',
        'activo',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_minima' => 'integer',
            'cantidad_objetivo' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function carroParo(): BelongsTo
    {
        return $this->belongsTo(
            CarroParo::class,
            'carro_paro_id'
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
