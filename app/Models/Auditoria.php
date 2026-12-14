<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Auditoria extends Model
{
    protected $table = 'auditorias';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'usuario',
        'rol',
        'entorno',
        'modulo',
        'accion',
        'metodo',
        'ruta',
        'codigo_respuesta',
        'resultado',
        'sensible',
    ];

    protected function casts(): array
    {
        return [
            'sensible' => 'boolean',
            'codigo_respuesta' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
