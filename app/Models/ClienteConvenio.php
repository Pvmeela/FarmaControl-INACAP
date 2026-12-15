<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClienteConvenio extends Model
{
    protected $table = 'cliente_convenio';

    protected $fillable = [
        'cliente_id',
        'convenio_id',
        'fecha_inicio',
        'fecha_termino',
        'numero_afiliacion',
        'documento_acreditacion',
        'acreditado',
        'activo',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_termino' => 'date',
        'acreditado' => 'boolean',
        'activo' => 'boolean',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    public function scopeVigentes($query)
    {
        return $query
            ->where('activo', true)
            ->where('acreditado', true)
            ->whereDate('fecha_inicio', '<=', today())
            ->where(function ($q) {
                $q->whereNull('fecha_termino')
                  ->orWhereDate('fecha_termino', '>=', today());
            });
    }
}
