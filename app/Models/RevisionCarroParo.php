<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RevisionCarroParo extends Model
{
    protected $table = 'revisiones_carros_paro';

    protected $appends = ['codigo_interno'];

    protected $fillable = [
        'carro_paro_id',
        'user_id',
        'responsable_nombre',
        'responsable_rut',
        'responsable_rol',
        'fecha_revision',
        'sello_anterior',
        'sello_nuevo',
        'sello_integro',
        'limpieza_conforme',
        'orden_conforme',
        'envases_conformes',
        'vencimientos_conformes',
        'stock_conforme',
        'resultado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_revision' => 'datetime',
            'sello_integro' => 'boolean',
            'limpieza_conforme' => 'boolean',
            'orden_conforme' => 'boolean',
            'envases_conformes' => 'boolean',
            'vencimientos_conformes' => 'boolean',
            'stock_conforme' => 'boolean',
        ];
    }

    public function getCodigoInternoAttribute(): ?string
    {
        return $this->id === null
            ? null
            : 'REV-' . str_pad(
                (string) $this->id,
                6,
                '0',
                STR_PAD_LEFT
            );
    }

    public function carroParo(): BelongsTo
    {
        return $this->belongsTo(
            CarroParo::class,
            'carro_paro_id'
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
            DetalleRevisionCarroParo::class,
            'revision_carro_paro_id'
        );
    }
}
