<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetalleOrdenCompra extends Model
{
    protected $table = 'detalle_ordenes_compra';

    protected $fillable = [
        'orden_compra_id',
        'medicamento_id',
        'cantidad_solicitada',
        'cantidad_recibida',
        'precio_unitario',
        'subtotal',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_solicitada' => 'integer',
            'cantidad_recibida' => 'integer',
            'precio_unitario' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function ordenCompra(): BelongsTo
    {
        return $this->belongsTo(
            OrdenCompra::class,
            'orden_compra_id'
        );
    }

    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(Medicamento::class);
    }

    public function recepciones(): HasMany
    {
        return $this->hasMany(
            RecepcionCompra::class,
            'detalle_orden_compra_id'
        );
    }

    public function getCantidadPendienteAttribute(): int
    {
        return $this->cantidad_solicitada
            - $this->cantidad_recibida;
    }
}