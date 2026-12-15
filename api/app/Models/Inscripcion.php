<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inscripcion extends Model
{
    protected $table = 'inscripciones';
    protected $primaryKey = 'folio_inscripcion';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'folio_inscripcion',
        'curp_alumno',
        'clave_plantel',
        'codigo_convocatoria',
        'fecha_inscripcion',
        'codigo_estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inscripcion' => 'datetime',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'curp_alumno', 'curp');
    }

    public function plantel(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel', 'clave_plantel');
    }

    public function ejesInscritos(): HasMany
    {
        return $this->hasMany(InscripcionEje::class, 'folio_inscripcion', 'folio_inscripcion');
    }

    public function examenes(): HasMany
    {
        return $this->hasMany(Examen::class, 'folio_inscripcion', 'folio_inscripcion');
    }

    public function evaluacionesPsicometricas(): HasMany
    {
        return $this->hasMany(EvaluacionAspirante::class, 'folio_inscripcion', 'folio_inscripcion');
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }
}
