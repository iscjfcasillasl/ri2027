<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RespuestaAlumno extends Model
{
    protected $table = 'respuestas_alumnos';
    protected $primaryKey = 'folio_examen';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'folio_examen',
        'clave_reactivo',
        'letra_opcion_seleccionada',
        'es_correcta',
        'tiempo_respuesta_segundos',
        'fecha_registro',
    ];

    protected function casts(): array
    {
        return [
            'es_correcta' => 'boolean',
            'tiempo_respuesta_segundos' => 'integer',
            'fecha_registro' => 'datetime',
        ];
    }

    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'folio_examen', 'folio_examen');
    }

    public function reactivo(): BelongsTo
    {
        return $this->belongsTo(Reactivo::class, 'clave_reactivo', 'clave_reactivo');
    }
}
