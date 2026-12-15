<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetricaReactivo extends Model
{
    protected $table = 'metricas_reactivos';
    protected $primaryKey = 'clave_reactivo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'clave_reactivo',
        'total_aplicaciones',
        'total_aciertos',
        'total_errores',
        'tasa_error',
        'es_critico',
        'ultima_actualizacion',
    ];

    protected function casts(): array
    {
        return [
            'total_aplicaciones' => 'integer',
            'total_aciertos' => 'integer',
            'total_errores' => 'integer',
            'tasa_error' => 'decimal:2',
            'es_critico' => 'boolean',
            'ultima_actualizacion' => 'datetime',
        ];
    }

    public function reactivo(): BelongsTo
    {
        return $this->belongsTo(Reactivo::class, 'clave_reactivo', 'clave_reactivo');
    }
}
