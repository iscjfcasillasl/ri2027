<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerfilColorConvocatoria extends Model
{
    protected $table = 'perfiles_color_convocatoria';
    protected $primaryKey = 'codigo_perfil_color';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = true;

    protected $fillable = [
        'codigo_perfil_color',
        'codigo_convocatoria',
        'nombre_perfil',
        'color_primario',
        'color_secundario',
        'color_acento',
        'color_acento_hover',
        'color_resalte',
        'color_fondo',
        'color_superficie',
        'color_texto',
        'color_sidebar',
        'es_activo',
    ];

    protected $casts = [
        'es_activo' => 'boolean',
    ];

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }

    /**
     * Obtiene el perfil de color activo para la convocatoria dada o la convocatoria activa del sistema.
     * Memoizado en memoria por request y protegido ante fallos de BD (p. ej. vistas de error).
     */
    public static function obtenerPerfilActivo(?string $codigoConvocatoria = null): self
    {
        static $cacheRequest = [];
        $llave = $codigoConvocatoria ?: '__activa__';

        if (isset($cacheRequest[$llave])) {
            return $cacheRequest[$llave];
        }

        try {
            $cacheDriverKey = 'paleta_convocatoria_activa_' . $llave;
            $perfilResuelto = \Illuminate\Support\Facades\Cache::remember($cacheDriverKey, 300, function () use ($codigoConvocatoria) {
                if ($codigoConvocatoria) {
                    $perfil = static::query()
                        ->where('codigo_convocatoria', $codigoConvocatoria)
                        ->where('es_activo', true)
                        ->first();
                    if ($perfil) {
                        return $perfil;
                    }
                }

                // Buscar el perfil activo asignado a la convocatoria activa general
                $convocatoriaActiva = Convocatoria::where('activo', true)->first();
                if ($convocatoriaActiva) {
                    $perfil = static::where('codigo_convocatoria', $convocatoriaActiva->codigo_convocatoria)
                        ->where('es_activo', true)
                        ->first();
                    if ($perfil) {
                        return $perfil;
                    }
                }

                // Buscar cualquier perfil activo
                return static::where('es_activo', true)->first();
            });

            if ($perfilResuelto instanceof self) {
                return $cacheRequest[$llave] = $perfilResuelto;
            }
        } catch (\Throwable $e) {
            // Fallback seguro en memoria si BD o driver de caché no están disponibles
        }

        return $cacheRequest[$llave] = static::paletaRespaldoOficial();
    }

    /**
     * Invalida la caché de la paleta activa al guardar cambios de apariencia.
     */
    public static function invalidarCache(?string $codigoConvocatoria = null): void
    {
        try {
            \Illuminate\Support\Facades\Cache::forget('paleta_convocatoria_activa___activa__');
            if ($codigoConvocatoria) {
                \Illuminate\Support\Facades\Cache::forget('paleta_convocatoria_activa_' . $codigoConvocatoria);
            }
        } catch (\Throwable $e) {
            // No bloquear flujo si falla el driver de caché
        }
    }

    /**
     * Paleta de respaldo oficial en memoria (cero consultas SQL).
     */
    public static function paletaRespaldoOficial(): self
    {
        $fallback = new static([
            'codigo_perfil_color' => 'PALETA_DEFAULT',
            'nombre_perfil' => 'Paleta Oficial Reto Iguana',
            'color_primario' => '#11244d',
            'color_secundario' => '#1b396a',
            'color_acento' => '#0f766e',
            'color_acento_hover' => '#0d9488',
            'color_resalte' => '#f59e0b',
            'color_fondo' => '#f4f6f9',
            'color_superficie' => '#ffffff',
            'color_texto' => '#0f172a',
            'color_sidebar' => '#11244d',
            'es_activo' => true,
        ]);

        return $fallback;
    }
}
