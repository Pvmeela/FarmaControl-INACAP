<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrdenCompra extends Model
{
    protected $table = 'ordenes_compra';

    protected $appends = ['codigo_interno'];

    public function getCodigoInternoAttribute(): ?string
    {
        if ($this->id === null) {
            return null;
        }

        return 'OC-' . str_pad(
            (string) $this->id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    protected $fillable = [
        'numero_orden',
        'proveedor_id',
        'user_id',
        'entorno',
        'fecha_emision',
        'fecha_entrega_estimada',
        'estado',
        'subtotal',
        'impuesto',
        'total',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
            'fecha_entrega_estimada' => 'date',
            'subtotal' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(
            DetalleOrdenCompra::class,
            'orden_compra_id'
        );
    }
}
