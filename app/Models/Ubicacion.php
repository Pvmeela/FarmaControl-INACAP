<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ubicacion extends Model
{
    protected $table = 'ubicaciones';

    protected $fillable = [
        'codigo',
        'nombre',
        'tipo',
        'entorno',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(
            StockUbicacion::class,
            'ubicacion_id'
        );
    }
}