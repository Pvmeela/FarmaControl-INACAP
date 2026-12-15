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
        'receptor',
        'convenio',
        'convenio_id',
        'beneficio_tipo',
        'beneficio_institucion',
        'beneficio_porcentaje',
        'beneficio_modalidad',
        'beneficio_documento',
        'beneficio_acreditado',
        'beneficio_verificado_por',
        'beneficio_fecha_verificacion',
        'descuento',
        'paciente_id',
        'cliente_id',

        'receta_id',
        'autorizado_por',
        'fecha_autorizacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_venta' => 'datetime',
            'receptor' => 'array',
            'total' => 'decimal:2',
            'descuento' => 'decimal:2',
            'beneficio_porcentaje' => 'decimal:2',
            'beneficio_acreditado' => 'boolean',
            'beneficio_fecha_verificacion' => 'datetime',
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
    public function beneficio(): BelongsTo
    {
        return $this->belongsTo(Convenio::class, 'convenio_id');
    }

    public function responsableBeneficio(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'beneficio_verificado_por'
        );
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, "caja_id");
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }
}