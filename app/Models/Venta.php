<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    protected $table = 'ventas';

    protected $appends = [
        'codigo_interno',
    ];

    public function getCodigoInternoAttribute(): string
    {
        return 'VEN-' . str_pad(
            (string) $this->id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }


    protected $fillable = [
        'caja_id',
        'medio_pago',
        'user_id',
        'fecha_venta',
        'total',
        'tipo_comprobante',
        'convenio',
        'descuento',
        'paciente_id',
        'receta_id',
        'autorizado_por',
        'fecha_autorizacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_venta' => 'datetime',
            'total' => 'decimal:2',
            'descuento' => 'decimal:2',
            'fecha_autorizacion' => 'datetime',
        ];
    }

    // Usuario responsable de la venta.
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Medicamentos incluidos en la venta.
    public function detalles(): HasMany
    {
        return $this->hasMany(
            DetalleVenta::class,
            'venta_id'
        );
    }

    // Paciente asociado a la venta.
    public function paciente(): BelongsTo
    {
        return $this->belongsTo(
            Paciente::class,
            'paciente_id'
        );
    }

    // Receta asociada a la venta.
    public function receta(): BelongsTo
    {
        return $this->belongsTo(
            Receta::class,
            'receta_id'
        );
    }

    // Profesional que autorizó la operación.
    public function responsableAutorizacion(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'autorizado_por'
        );
    }
    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, "caja_id");
    }
}