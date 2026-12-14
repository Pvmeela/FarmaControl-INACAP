<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PreparacionUnidosis extends Model
{
    protected $table = 'preparaciones_unidosis';

    protected $fillable = [
        'carro_unidosis_id',
        'paciente_id',
        'receta_id',
        'dispensacion_id',
        'user_id',
        'validado_por',
        'fecha_programada',
        'fecha_validacion',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_programada' => 'date',
            'fecha_validacion' => 'datetime',
        ];
    }

    public function carro(): BelongsTo
    {
        return $this->belongsTo(CarroUnidosis::class, 'carro_unidosis_id');
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'paciente_id');
    }

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class, 'receta_id');
    }

    public function dispensacion(): BelongsTo
    {
        return $this->belongsTo(Dispensacion::class, 'dispensacion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function validador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validado_por');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleUnidosis::class, 'preparacion_unidosis_id');
    }
}
