<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class PerfilInstitucionalItnn extends Model
{
    protected $table = 'vw_perfil_institucional_completo';
    protected $primaryKey = 'clave_plantel';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = true;

    protected $fillable = [
        'clave_plantel',
        'nombre_oficial',
        'nombre_corto',
        'subsistema',
        'tipo_institucion',
        'lema',
        'eslogan_campana',
        'rfc_institucional',
        'clave_institucional',
        'descripcion',
        'sitio_web',
        'correo_institucional',
        'telefono_principal',
        'extension_telefonica',
        'telefono_secundario',
        'telefono_soporte',
        'correo_soporte',
        'calle',
        'numero_exterior',
        'numero_interior',
        'colonia_comunidad',
        'municipio',
        'estado',
        'codigo_postal',
        'referencia_direccion',
        'latitud',
        'longitud',
        'director_nombre',
        'director_cargo',
        'director_correo',
        'director_telefono',
        'director_extension',
        'director_fecha_inicio',
        'director_fecha_fin',
        'director_ruta_fotografia',
        'firma_director',
        'fondo_hero_url',
        'cve_estatus_cargo',
        'red_facebook',
        'red_twitter_x',
        'red_instagram',
        'red_youtube',
        'red_tiktok',
        'red_otros',
        'cve_estatus_perfil',
        'curp_creador',
        'curp_actualizador',
        'curp_aprobador',
        'fecha_aprobacion',
    ];

    protected function casts(): array
    {
        return [
            'latitud'               => 'float',
            'longitud'              => 'float',
            'director_fecha_inicio' => 'date',
            'director_fecha_fin'    => 'date',
            'fecha_aprobacion'      => 'datetime',
            'created_at'            => 'datetime',
            'updated_at'            => 'datetime',
        ];
    }

    public function estatusPerfil(): BelongsTo
    {
        return $this->belongsTo(CatEstatusPerfil::class, 'cve_estatus_perfil', 'cve_estatus_perfil');
    }

    public function estatusCargo(): BelongsTo
    {
        return $this->belongsTo(CatEstatusCargoDirector::class, 'cve_estatus_cargo', 'cve_estatus_cargo');
    }

    public function medios(): HasMany
    {
        return $this->hasMany(MedioInstitucional::class, 'clave_plantel', 'clave_plantel');
    }

    public function auditorias(): HasMany
    {
        return $this->hasMany(AuditoriaPerfilInstitucional::class, 'clave_plantel', 'clave_plantel')
            ->orderByDesc('fecha_cambio');
    }

    // Resolutores de URLs seguras para medios
    public function getLogoPrincipalUrlAttribute(): string
    {
        return $this->resolverUrlActivo($this->ruta_logo_principal, 'images/logos/logo_itnn.png');
    }

    public function getIsotipoUrlAttribute(): string
    {
        return $this->resolverUrlActivo($this->ruta_isotipo, 'images/logos/logo-reto-iguana.png');
    }

    public function getLogoSecundarioUrlAttribute(): string
    {
        return $this->resolverUrlActivo($this->ruta_logo_secundario, $this->logo_principal_url);
    }

    public function getBannerUrlAttribute(): string
    {
        return $this->resolverUrlActivo($this->ruta_banner_portada, 'img/banner_convocatoria_reto_iguana_2027.png');
    }

    public function getFaviconUrlAttribute(): string
    {
        return $this->resolverUrlActivo($this->ruta_favicon, 'favicon.ico');
    }

    public function getDirectorFotoUrlAttribute(): ?string
    {
        if (empty($this->director_ruta_fotografia)) {
            return null;
        }
        return $this->resolverUrlActivo($this->director_ruta_fotografia, '');
    }

    public function getFirmaDirectorUrlAttribute(?string $value = null): string
    {
        $path = $value ?? $this->attributes['firma_director'] ?? null;
        if (empty($path)) {
            return asset('images/firmas/firma_director_itnn.png');
        }
        return $this->resolverUrlActivo($path, 'images/firmas/firma_director_itnn.png');
    }

    public function getFondoHeroUrlAttribute(?string $value = null): string
    {
        $path = $value ?? $this->attributes['fondo_hero_url'] ?? null;
        if (empty($path)) {
            return asset('img/building_itnn.png');
        }
        return $this->resolverUrlActivo($path, 'img/building_itnn.png');
    }

    protected function resolverUrlActivo(?string $path, string $default): string
    {
        if (empty($path)) {
            return asset($default);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            if (file_exists(public_path($path)) || Storage::disk('public')->exists(str_replace('storage/', '', $path))) {
                return asset($path);
            }
            return asset($default);
        }

        if (str_starts_with($path, 'institucional/')) {
            if (Storage::disk('public')->exists($path) || file_exists(public_path('storage/' . $path))) {
                return asset('storage/' . $path);
            }
            return asset($default);
        }

        if (Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        if (file_exists(public_path($path))) {
            return asset($path);
        }

        return asset($default);
    }

    /**
     * Retorna una representación pública segura, sanitizada sin datos personales internos.
     */
    public function toPublicArray(): array
    {
        return [
            'clave_plantel'            => $this->clave_plantel,
            'nombre_oficial'           => $this->nombre_oficial,
            'nombre_corto'             => $this->nombre_corto,
            'subsistema'               => $this->subsistema,
            'tipo_institucion'         => $this->tipo_institucion,
            'lema'                     => $this->lema,
            'eslogan_campana'          => $this->eslogan_campana,
            'descripcion'              => $this->descripcion,
            'sitio_web'                => $this->sitio_web,
            'correo_institucional'     => $this->correo_institucional,
            'telefono_principal'       => $this->telefono_principal,
            'extension_telefonica'     => $this->extension_telefonica,
            'calle'                    => $this->calle,
            'numero_exterior'          => $this->numero_exterior,
            'colonia_comunidad'        => $this->colonia_comunidad,
            'municipio'                => $this->municipio,
            'estado'                   => $this->estado,
            'codigo_postal'            => $this->codigo_postal,
            'logo_principal_url'       => $this->logo_principal_url,
            'isotipo_url'              => $this->isotipo_url,
            'logo_secundario_url'      => $this->logo_secundario_url,
            'banner_url'               => $this->banner_url,
            'favicon_url'              => $this->favicon_url,
            'director_nombre'          => $this->director_nombre,
            'director_cargo'           => $this->director_cargo,
            'director_foto_url'        => $this->director_foto_url,
            'firma_director_url'       => $this->firma_director_url,
            'fondo_hero_url'           => $this->fondo_hero_url,
            'red_facebook'             => $this->red_facebook,
            'red_twitter_x'            => $this->red_twitter_x,
            'red_instagram'            => $this->red_instagram,
            'red_youtube'              => $this->red_youtube,
            'red_tiktok'               => $this->red_tiktok,
            'cve_estatus_perfil'       => $this->cve_estatus_perfil,
        ];
    }
}
