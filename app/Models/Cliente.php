<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'rut',
        'nombres',
        'apellidos',
        'telefono',
        'correo',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function convenios(): BelongsToMany
    {
        return $this->belongsToMany(
            Convenio::class,
            'cliente_convenio'
        )->withPivot([
            'numero_afiliacion',
            'documento_acreditacion',
            'acreditado',
            'fecha_inicio',
            'fecha_termino',
            'activo',
        ])->withTimestamps();
    }

    public function ventas()
    {
        return $this->hasMany(Venta::class);
    }

    public function recetas()
    {
        return $this->hasMany(Receta::class);
    }
}
