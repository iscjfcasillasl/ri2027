<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialAlumnoPlantel extends Model
{
    protected $table = 'historial_alumnos_plantel';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'curp',
        'clave_plantel',
        'fecha_inicio',
        'fecha_fin',
        'codigo_estado',
        'motivo_traslado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'curp', 'curp');
    }

    public function plantel(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel', 'clave_plantel');
    }
}
