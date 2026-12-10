<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecepcionCompra extends Model
{
    protected $table = 'recepciones_compra';

    protected $appends = ['codigo_interno'];

    public function getCodigoInternoAttribute(): ?string
    {
        if ($this->id === null) {
            return null;
        }

        return 'REC-' . str_pad(
            (string) $this->id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    protected $fillable = [
        'detalle_orden_compra_id',
        'lote_id',
        'user_id',
        'cantidad_recibida',
        'fecha_recepcion',
        'numero_documento',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_recibida' => 'integer',
            'fecha_recepcion' => 'date',
        ];
    }

    public function detalleOrdenCompra(): BelongsTo
    {
        return $this->belongsTo(
            DetalleOrdenCompra::class,
            'detalle_orden_compra_id'
        );
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
