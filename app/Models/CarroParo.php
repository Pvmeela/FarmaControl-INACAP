<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarroParo extends Model
{
    protected $table = 'carros_paro';

    protected $fillable = [
        'ubicacion_id',
        'servicio',
        'estado',
        'observaciones',
        'user_id',
    ];

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(
            Ubicacion::class,
            'ubicacion_id'
        );
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(
            DetalleCarroParo::class,
            'carro_paro_id'
        );
    }

    public function usos(): HasMany
    {
        return $this->hasMany(
            UsoCarroParo::class,
            'carro_paro_id'
        );
    }
}
