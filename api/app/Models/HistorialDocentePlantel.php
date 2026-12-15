<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialDocentePlantel extends Model
{
    protected $table = 'historial_docentes_plantel';
    protected $primaryKey = 'curp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'curp',
        'clave_plantel',
        'fecha_inicio',
        'fecha_fin',
        'codigo_estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'curp', 'curp');
    }

    public function plantel(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel', 'clave_plantel');
    }
}
