<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RespuestaAspirantePsi extends Model
{
    protected $table = 'respuestas_aspirantes_psi';
    protected $primaryKey = 'folio_evaluacion_psi';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'folio_evaluacion_psi',
        'clave_reactivo_psi',
        'letra_opcion_seleccionada',
        'puntaje_asignado',
        'fecha_registro',
    ];

    protected function casts(): array
    {
        return [
            'puntaje_asignado' => 'integer',
            'fecha_registro' => 'datetime',
        ];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(EvaluacionAspirante::class, 'folio_evaluacion_psi', 'folio_evaluacion_psi');
    }

    public function reactivo(): BelongsTo
    {
        return $this->belongsTo(ReactivoPsicometrico::class, 'clave_reactivo_psi', 'clave_reactivo_psi');
    }
}
