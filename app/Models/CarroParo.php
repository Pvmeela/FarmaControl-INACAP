<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CarroParo extends Model
{
    protected $table = 'carros_paro';

    protected $appends = ['codigo_interno'];

    protected $fillable = [
        'ubicacion_id',
        'servicio',
        'estado',
        'observaciones',
        'user_id',
    ];

    public function getCodigoInternoAttribute(): ?string
    {
        return $this->id === null
            ? null
            : 'CP-' . str_pad(
                (string) $this->id,
                4,
                '0',
                STR_PAD_LEFT
            );
    }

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

    public function revisiones(): HasMany
    {
        return $this->hasMany(
            RevisionCarroParo::class,
            'carro_paro_id'
        );
    }

    public function ultimaRevision(): HasOne
    {
        return $this->hasOne(
            RevisionCarroParo::class,
            'carro_paro_id'
        )->latestOfMany();
    }

    public function reposiciones(): HasMany
    {
        return $this->hasMany(
            TransferenciaInventario::class,
            'ubicacion_destino_id',
            'ubicacion_id'
        )->where('entorno', 'cesfam')
         ->where('motivo', 'like', 'Reposición carro de paro #%');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(
            MovimientoInventario::class,
            'ubicacion_id',
            'ubicacion_id'
        );
    }

    public function ajustes(): HasMany
    {
        return $this->hasMany(
            AjusteInventario::class,
            'ubicacion_id',
            'ubicacion_id'
        )->where('entorno', 'cesfam');
    }
}
