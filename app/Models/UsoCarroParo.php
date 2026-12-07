<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsoCarroParo extends Model
{
    protected $table = 'usos_carros_paro';

    protected $fillable = [
        'carro_paro_id',
        'lote_id',
        'user_id',
        'cantidad',
        'motivo',
        'referencia_evento',
        'observaciones',
        'fecha_utilizacion',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'fecha_utilizacion' => 'datetime',
        ];
    }

    public function carroParo(): BelongsTo
    {
        return $this->belongsTo(
            CarroParo::class,
            'carro_paro_id'
        );
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(
            Lote::class,
            'lote_id'
        );
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }
}
