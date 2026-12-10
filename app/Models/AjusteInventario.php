<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AjusteInventario extends Model
{
    protected $table = 'ajustes_inventario';

    protected $appends = [
        'codigo_interno',
    ];

    public function getCodigoInternoAttribute(): ?string
    {
        if ($this->id === null) {
            return null;
        }

        return 'AJU-' . str_pad(
            (string) $this->id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    protected $fillable = [
        'lote_id',
        'ubicacion_id',
        'user_id',
        'autorizado_por',
        'entorno',
        'stock_sistema',
        'stock_fisico',
        'diferencia',
        'motivo',
        'observaciones',
        'estado',
        'motivo_resolucion',
        'fecha_resolucion',
    ];

    protected function casts(): array
    {
        return [
            'stock_sistema' => 'integer',
            'stock_fisico' => 'integer',
            'diferencia' => 'integer',
            'fecha_resolucion' => 'datetime',
        ];
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function autorizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por');
    }
}
