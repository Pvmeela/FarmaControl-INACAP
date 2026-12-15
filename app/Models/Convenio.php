<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Convenio extends Model
{
    protected $table = 'convenios';

    protected $fillable = [
        'nombre',
        'institucion',
        'tipo',
        'porcentaje',
        'modalidad_acreditacion',
        'documento_acreditacion',
        'fecha_inicio',
        'fecha_termino',
        'descripcion',
        'activo',
    ];

    protected $appends = [
        'codigo_interno',
        'vigente',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje' => 'decimal:2',
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_termino' => 'date:Y-m-d',
            'activo' => 'boolean',
        ];
    }

    public function getCodigoInternoAttribute(): string
    {
        $prefijo = match ($this->tipo) {
            'isapre' => 'ISA',
            'seguro_complementario' => 'SEG',
            'descuento_especial' => 'DES',
            default => 'CON',
        };

        return $prefijo . '-' . str_pad(
            (string) $this->id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    public function getVigenteAttribute(): bool
    {
        $hoy = now('America/Santiago')->toDateString();

        return $this->activo
            && $this->fecha_inicio->toDateString() <= $hoy
            && (
                !$this->fecha_termino
                || $this->fecha_termino->toDateString() >= $hoy
            );
    }

    public function pacientes(): BelongsToMany
    {
        return $this->belongsToMany(
            Paciente::class,
            'paciente_convenio'
        )->withPivot([
            'numero_afiliacion',
            'fecha_inicio',
            'fecha_termino',
            'activo',
        ])->withTimestamps();
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }

    public function clientes(): BelongsToMany
    {
        return $this->belongsToMany(
            Cliente::class,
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
}
