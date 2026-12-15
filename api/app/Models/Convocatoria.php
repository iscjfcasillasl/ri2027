<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Convocatoria extends Model
{
    protected $table = 'convocatorias';
    protected $primaryKey = 'codigo_convocatoria';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_convocatoria',
        'nombre',
        'anio',
        'periodo',
        'lema',
        'institucion_convocante',
        'objetivo_general',
        'sitio_web',
        'correo_contacto',
        'redes_sociales',
        'sede_campus',
        'ruta_banner',
        'ruta_logotipo',
        'ruta_logo_institucional',
        'ruta_logo_tecnm',
        'es_gratuita',
        'fecha_inicio_inscripcion',
        'fecha_cierre_inscripcion',
        'fecha_evento',
        'activo',
        'permite_registro',
    ];

    /**
     * Sólo puede existir una convocatoria activa. MariaDB no permite que un
     * trigger de `convocatorias` actualice la misma tabla (error 1442), por lo
     * que la invariante se garantiza aquí, antes de guardar la nueva activa.
     */
    protected static function booted(): void
    {
        static::saving(function (self $convocatoria): void {
            if ((bool) $convocatoria->activo) {
                static::query()
                    ->where('codigo_convocatoria', '!=', (string) $convocatoria->codigo_convocatoria)
                    ->where('activo', 1)
                    ->update(['activo' => 0]);
            }
        });
    }

    public function getBannerUrlAttribute(): string
    {
        return asset($this->ruta_banner ?: 'img/banner_convocatoria_reto_iguana_2027.png');
    }

    public function getLogotipoUrlAttribute(): string
    {
        return asset($this->ruta_logotipo ?: 'img/logo_reto_iguana_oficial.png');
    }

    public function getLogoInstitucionalUrlAttribute(): string
    {
        return asset($this->ruta_logo_institucional ?: 'img/logo_itnn.png');
    }

    public function getLogoTecnmUrlAttribute(): string
    {
        return asset($this->ruta_logo_tecnm ?: 'img/TecNM.png');
    }

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'es_gratuita' => 'boolean',
            'activo' => 'boolean',
            'permite_registro' => 'boolean',
            'fecha_inicio_inscripcion' => 'date',
            'fecha_cierre_inscripcion' => 'date',
            'fecha_evento' => 'date',
        ];
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(TrackConvocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria')
            ->orderBy('orden');
    }

    public function fases(): HasMany
    {
        return $this->hasMany(FaseConvocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria')
            ->orderBy('numero_fase');
    }

    public function cronograma(): HasMany
    {
        return $this->hasMany(CronogramaConvocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria')
            ->orderBy('orden');
    }

    public function estimulos(): HasMany
    {
        return $this->hasMany(EstimuloConvocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }

    public function objetivosEspecificos(): HasMany
    {
        return $this->hasMany(ConvocatoriaObjetivoEspecifico::class, 'codigo_convocatoria', 'codigo_convocatoria')
            ->orderBy('orden');
    }

    public function convocatoriaReglas(): HasMany
    {
        return $this->hasMany(ConvocatoriaRegla::class, 'codigo_convocatoria', 'codigo_convocatoria')
            ->orderBy('orden');
    }

    public function cronogramaRelacional(): HasMany
    {
        return $this->hasMany(ConvocatoriaCronograma::class, 'codigo_convocatoria', 'codigo_convocatoria')
            ->orderBy('orden')
            ->orderBy('fecha_inicio');
    }

    public function comite(): HasMany
    {
        return $this->hasMany(DetConvocatoriaComite::class, 'cve_convocatoria', 'codigo_convocatoria')
            ->orderBy('orden_firma');
    }
}
