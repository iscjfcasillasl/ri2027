<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlantelConfiguracion extends Model
{
    use SoftDeletes;

    protected $table = 'planteles_configuracion';
    protected $primaryKey = 'clave_plantel';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'clave_plantel',
        'es_sede_itnn',
        'cve_subsistema',
        'nombre_institucion',
        'siglas',
        'codigo_postal',
        'id_asentamiento',
        'calle_y_numero',
        'telefono_principal',
        'telefono_contacto',
        'telefono_secundario',
        'correo_contacto',
        'sitio_web',
        'curp_director_actual',
        'grado_academico_director',
        'ruta_logo_institucional',
        'ruta_logotipo',
        'ruta_fachada',
        'ruta_portada_itnn',
        'es_activo',
        'curp_enlace_academico',
        'notas_institucionales',
        'fecha_registro',
        'fecha_actualizacion',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'es_sede_itnn'        => 'boolean',
            'es_activo'           => 'boolean',
            'fecha_registro'      => 'datetime',
            'fecha_actualizacion' => 'datetime',
            'deleted_at'          => 'datetime',
        ];
    }

    public function plantel(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel', 'clave_plantel');
    }

    public function director(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp_director_actual', 'curp');
    }

    public function enlace(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp_enlace_academico', 'curp');
    }
}
