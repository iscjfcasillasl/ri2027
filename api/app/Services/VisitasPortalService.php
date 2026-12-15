<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Servicio Centralizado de Conteo y Registro de Visitas al Portal Reto Iguana
 * Cumple con:
 * - Cero Claves Autoincrementales (Folios Naturales Únicos)
 * - Cero ENUMs
 * - Protección de Datos Personales (Hashing criptográfico de IP con Sal institucional)
 * - Registro Atómico en Stored Procedure (sp_registrar_visita_portal con sharding 16x)
 * - Consulta desacoplada a través de vista institucional (vw_estadisticas_visitas) con caché
 */
class VisitasPortalService
{
    private const CLAVE_ESTADISTICA_CENTRAL = 'TOTAL_VISITAS';
    private const CACHE_KEY_TOTAL = 'portal:total_visitas_v1';
    private const CACHE_TTL_SEGUNDOS = 30;

    /**
     * Registra una visita en el portal de manera atómica y controlada por sesión.
     * Retorna el número acumulado actualizado de visitas.
     */
    public static function registrarVisita(?Request $request = null): int
    {
        $request = $request ?? request();

        // 1. Detección de dispositivo
        $userAgent = $request->header('User-Agent', '');
        $dispositivo = 'DESKTOP';
        if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $userAgent)) {
            $dispositivo = 'TABLET';
        } elseif (preg_match('/Mobile|Android|iP(hone|od)|IEMobile|BlackBerry|Kindle|Opera M(obi|ini)/i', $userAgent)) {
            $dispositivo = 'MOVIL';
        }

        // 2. Hash criptográfico de IP para estricta privacidad
        $ip = $request->ip() ?? '127.0.0.1';
        $ipHash = hash('sha256', $ip . (config('app.key') ?: 'retoiguana-salt'));

        // 3. Ruta visitada normalizada
        $ruta = Str::limit($request->path() ?: '/', 250);

        // 4. Determinar si es visita nueva o única en la sesión
        $esSesionNueva = false;
        if (session() && !session()->has('retoiguana_visita_registrada')) {
            $esSesionNueva = true;
            session()->put('retoiguana_visita_registrada', true);
            session()->put('retoiguana_visita_hora', now()->toIso8601String());
        }

        // Si ya registró visita en esta sesión, solo retornamos el conteo sin inflar la BD
        if (!$esSesionNueva) {
            return self::obtenerTotalVisitas();
        }

        // 5. Generar Folio Natural Único (Cero Autoincrementales)
        $folio = 'VIS-' . strtoupper(Str::random(12)) . '-' . date('ymd');

        try {
            $resultado = DB::select(
                'CALL sp_registrar_visita_portal(?, ?, ?, ?, ?)',
                [$folio, $ipHash, $ruta, $dispositivo, $esSesionNueva ? 1 : 0]
            );

            if (!empty($resultado) && isset($resultado[0]->valor_conteo)) {
                $total = (int) $resultado[0]->valor_conteo;
                Cache::put(self::CACHE_KEY_TOTAL, $total, self::CACHE_TTL_SEGUNDOS);
                return $total;
            }
        } catch (\Throwable $e) {
            Log::warning('No fue posible ejecutar sp_registrar_visita_portal: ' . $e->getMessage());
        }

        return self::obtenerTotalVisitas();
    }

    /**
     * Obtiene el total consolidado de visitas desde la vista institucional con caché de alta concurrencia.
     */
    public static function obtenerTotalVisitas(): int
    {
        try {
            return (int) Cache::remember(self::CACHE_KEY_TOTAL, self::CACHE_TTL_SEGUNDOS, function (): int {
                try {
                    $valor = DB::table('vw_estadisticas_visitas')
                        ->where('clave_estadistica', self::CLAVE_ESTADISTICA_CENTRAL)
                        ->value('valor_conteo');

                    return $valor !== null ? (int) $valor : 0;
                } catch (\Throwable) {
                    return 0;
                }
            });
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Retorna todas las estadísticas registradas.
     */
    public static function obtenerEstadisticas(): array
    {
        try {
            $registro = DB::table('vw_estadisticas_visitas')
                ->where('clave_estadistica', self::CLAVE_ESTADISTICA_CENTRAL)
                ->first();

            if ($registro) {
                return [
                    'total_visitas' => (int) $registro->valor_conteo,
                    'visitantes_unicos' => (int) $registro->valor_unicos,
                    'ultima_actualizacion' => $registro->ultima_actualizacion,
                ];
            }
        } catch (\Throwable $e) {
            // Fallback
        }

        return [
            'total_visitas' => 0,
            'visitantes_unicos' => 0,
            'ultima_actualizacion' => now()->toIso8601String(),
        ];
    }
}
