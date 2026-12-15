<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alumno extends Model
{
    protected $table = 'alumnos';
    protected $primaryKey = 'curp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'curp',
        'numero_control_ems',
        'semestre',
        'promedio_general',
    ];

    protected function casts(): array
    {
        return [
            'semestre' => 'integer',
            'promedio_general' => 'decimal:2',
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp', 'curp');
    }

    public function historialPlanteles(): HasMany
    {
        return $this->hasMany(HistorialAlumnoPlantel::class, 'curp', 'curp');
    }

    public function cuentaAcceso(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curp', 'curp');
    }
}
