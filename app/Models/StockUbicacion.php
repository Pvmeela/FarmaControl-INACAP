<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockUbicacion extends Model
{
    protected $table = 'stock_ubicaciones';

    protected $fillable = [
        'lote_id',
        'ubicacion_id',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
        ];
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(
            Lote::class,
            'lote_id'
        );
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(
            Ubicacion::class,
            'ubicacion_id'
        );
    }
}