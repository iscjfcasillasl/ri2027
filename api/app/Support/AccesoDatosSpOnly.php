<?php

declare(strict_types=1);

namespace App\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Auditoría estática del acceso a datos (PLA-059 · Fase 5).
 *
 * La regla del proyecto exige que las lecturas se hagan por vistas y las
 * escrituras por procedimientos almacenados. Este escáner cuenta los accesos
 * directos restantes para impedir que el legado siga creciendo: el baseline
 * solo puede reducirse, nunca incrementarse.
 */
final class AccesoDatosSpOnly
{
    /** @var array<string, string> */
    private const PATRONES = [
        'db_facade' => '/DB::(table|select|selectOne|insert|update|delete|statement|unprepared)\s*\(/',
        'modelo_escritura' => '/::(create|updateOrCreate|firstOrCreate|insert|update|delete)\s*\(/',
    ];

    /**
     * @return array{total:int, archivos:array<string,array{db_facade:int, modelo_escritura:int, total:int}>}
     */
    public static function escanear(string $directorio): array
    {
        $resultado = ['total' => 0, 'archivos' => []];

        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directorio, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $archivo */
        foreach ($iterador as $archivo) {
            if (! $archivo->isFile() || $archivo->getExtension() !== 'php') {
                continue;
            }

            $contenido = (string) file_get_contents($archivo->getPathname());
            $relativo = str_replace('\\', '/', substr($archivo->getPathname(), strlen($directorio) + 1));

            // Las llamadas CALL a procedimientos son la vía aprobada, no deuda.
            $contenido = (string) preg_replace(
                '/DB::(select|selectOne|statement)\s*\(\s*[\'"](?:CALL|call)\s[^\'"]*[\'"]/',
                '',
                $contenido
            );

            // Consultar una vista por nombre literal es la vía de lectura aprobada.
            $contenido = (string) preg_replace(
                '/DB::table\s*\(\s*[\'"](?:vw_|vista_|user_preferences|institution_profiles)[^\'"]*[\'"]/',
                '',
                $contenido
            );

            $conteos = [];
            $totalArchivo = 0;
            foreach (self::PATRONES as $clave => $patron) {
                $conteo = preg_match_all($patron, $contenido);
                $conteos[$clave] = $conteo;
                $totalArchivo += $conteo;
            }

            if ($totalArchivo === 0) {
                continue;
            }

            $conteos['total'] = $totalArchivo;
            $resultado['archivos'][$relativo] = $conteos;
            $resultado['total'] += $totalArchivo;
        }

        ksort($resultado['archivos']);

        return $resultado;
    }

    /**
     * Compara el estado actual contra el baseline aprobado.
     *
     * @param array{total:int, archivos:array<string,array{db_facade:int, modelo_escritura:int, total:int}>} $baseline
     * @param array{total:int, archivos:array<string,array{db_facade:int, modelo_escritura:int, total:int}>} $actual
     * @return list<string>
     */
    public static function diferencias(array $baseline, array $actual): array
    {
        $errores = [];

        foreach ($actual['archivos'] as $archivo => $conteos) {
            if (! isset($baseline['archivos'][$archivo])) {
                $errores[] = "Acceso directo nuevo en {$archivo} ({$conteos['total']} coincidencias): debe usar vista/SP.";
                continue;
            }

            foreach (['db_facade', 'modelo_escritura', 'total'] as $clave) {
                if ($conteos[$clave] > $baseline['archivos'][$archivo][$clave]) {
                    $errores[] = "Aumentó {$clave} en {$archivo}: baseline {$baseline['archivos'][$archivo][$clave]}, actual {$conteos[$clave]}.";
                }
            }
        }

        if ($actual['total'] > $baseline['total']) {
            $errores[] = "El total de accesos directos creció: baseline {$baseline['total']}, actual {$actual['total']}.";
        }

        return $errores;
    }
}
