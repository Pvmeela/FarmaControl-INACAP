<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $fillable = [
        'rut',
        'razon_social',
        'nombre_comercial',
        'direccion',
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