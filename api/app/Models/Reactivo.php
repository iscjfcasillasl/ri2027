<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reactivo extends Model
{
    protected $table = 'reactivos';
    protected $primaryKey = 'clave_reactivo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'clave_reactivo',
        'codigo_asignatura',
        'curp_autor',
        'clave_plantel_autor',
        'codigo_subsistema_autor',
        'planteamiento',
        'ruta_imagen',
        'justificacion',
        'nivel_dificultad',
        'codigo_tipo_pregunta',
        'codigo_estado',
        'fecha_creacion',
        'fecha_aprobacion',
    ];

    protected function casts(): array
    {
        return [
            'nivel_dificultad' => 'integer',
            'fecha_creacion' => 'datetime',
            'fecha_aprobacion' => 'datetime',
        ];
    }

    public function plantelAutor(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel_autor', 'clave_plantel');
    }

    public function subsistemaAutor(): BelongsTo
    {
        return $this->belongsTo(Subsistema::class, 'codigo_subsistema_autor', 'codigo_subsistema');
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(OpcionRespuesta::class, 'clave_reactivo', 'clave_reactivo');
    }

    public function metrica(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MetricaReactivo::class, 'clave_reactivo', 'clave_reactivo');
    }

    public function autorDocente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'curp_autor', 'curp');
    }

    public function asignatura(): BelongsTo
    {
        return $this->belongsTo(Asignatura::class, 'codigo_asignatura', 'codigo_asignatura');
    }
}

