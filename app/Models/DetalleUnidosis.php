<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetalleUnidosis extends Model
{
    protected $table = 'detalle_unidosis';

    protected $fillable = [
        'preparacion_unidosis_id',
        'medicamento_id',
        'lote_id',
        'cantidad',
        'horario',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'horario' => 'datetime',
        ];
    }

    public function preparacion(): BelongsTo
    {
        return $this->belongsTo(PreparacionUnidosis::class, 'preparacion_unidosis_id');
    }

    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(Medicamento::class, 'medicamento_id');
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class, 'lote_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoUnidosis::class, 'detalle_unidosis_id');
    }
}
