<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Director extends Model
{
    protected $table = 'directores';
    protected $primaryKey = 'curp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'curp',
        'telefono_oficina',
        'correo_institucional',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp', 'curp');
    }

    public function historialPlanteles(): HasMany
    {
        return $this->hasMany(HistorialDirectorPlantel::class, 'curp', 'curp');
    }

    public function getNombreCompletoAttribute(): string
    {
        return $this->persona ? $this->persona->nombre_completo : $this->curp;
    }

    public function plantelActivo(): ?PlantelMedioSuperior
    {
        $historial = $this->historialPlanteles()
            ->where('codigo_estado', 'ACT')
            ->first();

        return $historial ? PlantelMedioSuperior::find($historial->clave_plantel) : null;
    }
}
