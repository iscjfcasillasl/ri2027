<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluacionAspirante extends Model
{
    protected $table = 'evaluaciones_aspirantes';
    protected $primaryKey = 'folio_evaluacion_psi';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'folio_evaluacion_psi',
        'curp_alumno',
        'codigo_tipo',
        'folio_inscripcion',
        'puntaje_obtenido',
        'percentil_estimado',
        'perfil_resultante',
        'codigo_area_primaria',
        'codigo_area_secundaria',
        'fecha_inicio',
        'fecha_finalizacion',
        'codigo_estado',
    ];

    protected function casts(): array
    {
        return [
            'puntaje_obtenido' => 'decimal:2',
            'percentil_estimado' => 'decimal:2',
            'fecha_inicio' => 'datetime',
            'fecha_finalizacion' => 'datetime',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'curp_alumno', 'curp');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoTestPsicometrico::class, 'codigo_tipo', 'codigo_tipo');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'folio_inscripcion', 'folio_inscripcion');
    }

    public function areaPrimaria(): BelongsTo
    {
        return $this->belongsTo(AreaVocacional::class, 'codigo_area_primaria', 'codigo_area');
    }

    public function areaSecundaria(): BelongsTo
    {
        return $this->belongsTo(AreaVocacional::class, 'codigo_area_secundaria', 'codigo_area');
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(RespuestaAspirantePsi::class, 'folio_evaluacion_psi', 'folio_evaluacion_psi');
    }
}
