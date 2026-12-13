<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarroUnidosis extends Model
{
    protected $table = 'carros_unidosis';

    protected $fillable = [
        'ubicacion_id',
        'servicio',
        'estado',
        'observaciones',
        'user_id',
    ];

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function preparaciones(): HasMany
    {
        return $this->hasMany(PreparacionUnidosis::class, 'carro_unidosis_id');
    }
}
