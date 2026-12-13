<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Caja extends Model
{
    protected $table = 'cajas';

    protected $appends = ['codigo_interno'];

    protected $fillable = [
        'user_id',
        'responsable_nombre',
        'responsable_rut',
        'responsable_rol',
        'cerrado_por',
        'cierre_nombre',
        'cierre_rut',
        'cierre_rol',
        'fecha_apertura',
        'fecha_cierre',
        'monto_apertura',
        'total_ventas',
        'total_efectivo',
        'total_debito',
        'total_credito',
        'total_transferencia',
        'efectivo_esperado',
        'efectivo_declarado',
        'diferencia',
        'estado',
        'observaciones_apertura',
        'observaciones_cierre',
    ];

    protected function casts(): array
    {
        return [
            'fecha_apertura' => 'datetime',
            'fecha_cierre' => 'datetime',
            'monto_apertura' => 'decimal:2',
            'total_ventas' => 'decimal:2',
            'total_efectivo' => 'decimal:2',
            'total_debito' => 'decimal:2',
            'total_credito' => 'decimal:2',
            'total_transferencia' => 'decimal:2',
            'efectivo_esperado' => 'decimal:2',
            'efectivo_declarado' => 'decimal:2',
            'diferencia' => 'decimal:2',
        ];
    }

    public function getCodigoInternoAttribute(): string
    {
        return 'CAJ-' . str_pad(
            (string) $this->id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responsableCierre(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'caja_id');
    }

    public function estaAbierta(): bool
    {
        return $this->estado === 'abierta';
    }
}
