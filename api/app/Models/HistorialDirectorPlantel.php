<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialDirectorPlantel extends Model
{
    protected $table = 'historial_directores_plantel';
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
        'oficio_designacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function director(): BelongsTo
    {
        return $this->belongsTo(Director::class, 'curp', 'curp');
    }

    public function plantel(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel', 'clave_plantel');
    }
}
