<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoUnidosis extends Model
{
    protected $table = 'movimientos_unidosis';

    protected $fillable = [
        'detalle_unidosis_id',
        'user_id',
        'tipo',
        'cantidad',
        'motivo',
        'fecha_movimiento',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'fecha_movimiento' => 'datetime',
        ];
    }

    public function detalle(): BelongsTo
    {
        return $this->belongsTo(DetalleUnidosis::class, 'detalle_unidosis_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
