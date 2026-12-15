<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examen extends Model
{
    /**
     * PLA-059 · Fase 3b: las lecturas se resuelven sobre la vista 5FN; las
     * escrituras se realizan exclusivamente mediante los procedimientos
     * almacenados de la capa de asignación de examen.
     */
    protected $table = 'vw_examenes_asignados';
    protected $primaryKey = 'folio_examen';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'folio_examen',
        'folio_inscripcion',
        'codigo_eje',
        'curp_alumno',
        'clave_plantel_alumno',
        'codigo_subsistema_alumno',
        'fecha_programada',
        'fecha_inicio',
        'fecha_finalizacion',
        'duracion_minutos',
        'total_reactivos',
        'calificacion_obtenida',
        'verificado_comite',
        'resultados_publicados',
        'curp_evaluador_verifico',
        'fecha_verificacion',
        'codigo_estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_programada' => 'datetime',
            'fecha_inicio' => 'datetime',
            'fecha_finalizacion' => 'datetime',
            'duracion_minutos' => 'integer',
            'total_reactivos' => 'integer',
            'calificacion_obtenida' => 'decimal:2',
            'verificado_comite' => 'boolean',
            'resultados_publicados' => 'boolean',
            'fecha_verificacion' => 'datetime',
        ];
    }


    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'folio_inscripcion', 'folio_inscripcion');
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'curp_alumno', 'curp');
    }

    public function plantelAlumno(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel_alumno', 'clave_plantel');
    }

    public function subsistemaAlumno(): BelongsTo
    {
        return $this->belongsTo(Subsistema::class, 'codigo_subsistema_alumno', 'codigo_subsistema');
    }

    public function examenesReactivos(): HasMany
    {
        return $this->hasMany(ExamenReactivo::class, 'folio_examen', 'folio_examen');
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(RespuestaAlumno::class, 'folio_examen', 'folio_examen');
    }
}

