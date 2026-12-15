<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetConvocatoriaComite extends Model
{
    protected $table = 'det_convocatoria_comite';
    protected $primaryKey = 'curp'; // Clave primaria compuesta en BD (cve_convocatoria, curp, cve_cargo_comite), curp como identificador por fila
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'cve_convocatoria',
        'curp',
        'cve_cargo_comite',
        'grado_academico',
        'departamento_adscripcion',
        'orden_firma',
        'es_activo',
    ];

    protected function casts(): array
    {
        return [
            'orden_firma' => 'integer',
            'es_activo'   => 'boolean',
            'created_at'  => 'datetime',
            'updated_at'  => 'datetime',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'cve_convocatoria', 'codigo_convocatoria');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp', 'curp');
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(CatCargoComite::class, 'cve_cargo_comite', 'cve_cargo_comite');
    }

    public function getNombreCompletoAttribute(): string
    {
        if ($this->persona) {
            return trim("{$this->grado_academico} {$this->persona->nombre} {$this->persona->primer_apellido} " . ($this->persona->segundo_apellido ?? ''));
        }
        return 'Integrante Asignado';
    }
}
