<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $appends = [
        'codigo_interno',
    ];

    public function getCodigoInternoAttribute(): ?string
    {
        if ($this->id === null) {
            return null;
        }

        return 'PRO-' . str_pad(
            (string) $this->id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    protected $fillable = [
        'rut',
        'razon_social',
        'nombre_comercial',
        'direccion',
        'numero_direccion',
        'complemento_direccion',
        'comuna',
        'telefono',
        'email',
        'contacto',
        'tipo',
        'autorizacion_sanitaria',
        'observaciones',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function ordenesCompra(): HasMany
    {
        return $this->hasMany(
            OrdenCompra::class,
            'proveedor_id'
        );
    }
}
