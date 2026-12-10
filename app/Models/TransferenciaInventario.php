<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferenciaInventario extends Model
{
    protected $table = 'transferencia_inventarios';

    protected $appends = [
        'codigo_interno',
    ];

    public function getCodigoInternoAttribute(): ?string
    {
        if ($this->id === null) {
            return null;
        }

        return 'TRA-' . str_pad(
            (string) $this->id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    protected $fillable = [
        'lote_id',
        'ubicacion_origen_id',
        'ubicacion_destino_id',
        'user_id',
        'entorno',
        'cantidad',
        'stock_origen_anterior',
        'stock_origen_posterior',
        'stock_destino_anterior',
        'stock_destino_posterior',
        'motivo',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'stock_origen_anterior' => 'integer',
        'stock_origen_posterior' => 'integer',
        'stock_destino_anterior' => 'integer',
        'stock_destino_posterior' => 'integer',
    ];

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(
            Ubicacion::class,
            'ubicacion_origen_id'
        );
    }

    public function destino(): BelongsTo
    {
        return $this->belongsTo(
            Ubicacion::class,
            'ubicacion_destino_id'
        );
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
