<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaseConvocatoria extends Model
{
    protected $table = 'fases_convocatoria';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    // Composite primary key handled manually or through query
    protected $primaryKey = 'codigo_fase';

    protected $fillable = [
        'codigo_convocatoria',
        'codigo_fase',
        'numero_fase',
        'nombre',
        'modalidad',
        'sede',
        'descripcion',
        'regla_clave',
        'fecha_inicio',
        'fecha_fin',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'numero_fase' => 'integer',
            'activa' => 'boolean',
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }
}
