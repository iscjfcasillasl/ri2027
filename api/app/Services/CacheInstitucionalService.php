<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * PLA-118: Capa de Caché Institucional Auto-Adaptativa (Redis / File / Array).
 * Utiliza namespaces versionados para invalidación O(1) sin depender de CACHE::flush() global
 * ni requerir obligatoriamente phpredis en entornos locales Windows/XAMPP.
 */
class CacheInstitucionalService
{
    public const NS_ANALITICA = 'analitica';
    public const NS_CONVOCATORIAS = 'convocatorias';
    public const NS_PLANTELES = 'planteles';
    public const NS_PSICOMETRICO = 'psicometrico';
    public const NS_RBAC = 'rbac';
    public const NS_POSTAL = 'postal';
    public const NS_CATALOGOS = 'catalogos';

    private const NAMESPACE_TTL_SEGUNDOS = 86400;

    /**
     * Alias ergonómico de rememberVersionado() aceptando arreglo de namespaces.
     *
     * @template T
     * @param  callable(): T  $callback
     * @param  array<int, string>  $namespaces
     * @return T
     */
    public function remember(string $clave, int $ttlSegundos, callable $callback, array $namespaces = ['general']): mixed
    {
        $namespace = (string) ($namespaces[0] ?? 'general');

        return $this->rememberVersionado($namespace, $clave, $ttlSegundos, $callback);
    }

    /**
     * Memoriza una consulta costosa bajo un namespace con invalidación atómica por versión.
     *
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public function rememberVersionado(string $namespace, string $clave, int $ttlSegundos, callable $callback): mixed
    {
        if (app()->runningUnitTests() && ! config('cache.forzar_en_pruebas', false)) {
            $store = config('cache.default');
            if ($store === 'array') {
                return Cache::remember($this->construirClave($namespace, $clave), $ttlSegundos, $callback);
            }
        }

        return Cache::remember($this->construirClave($namespace, $clave), $ttlSegundos, $callback);
    }

    /**
     * Invalida lógicamente todas las claves pertenecientes a un namespace institucional en O(1).
     */
    public function invalidarNamespace(string $namespace): int
    {
        $verKey = $this->claveVersion($namespace);
        $siguiente = ((int) Cache::get($verKey, 1)) + 1;
        Cache::put($verKey, $siguiente, self::NAMESPACE_TTL_SEGUNDOS);

        return $siguiente;
    }

    /**
     * SPEC-019: Invalida en O(1) todos los namespaces institucionales registrados.
     */
    public function invalidarTodo(): void
    {
        foreach ([
            self::NS_ANALITICA,
            self::NS_CONVOCATORIAS,
            self::NS_PLANTELES,
            self::NS_PSICOMETRICO,
            self::NS_RBAC,
            self::NS_POSTAL,
            self::NS_CATALOGOS,
        ] as $ns) {
            $this->invalidarNamespace($ns);
        }
    }

    public function obtenerVersion(string $namespace): int
    {
        return (int) Cache::remember(
            $this->claveVersion($namespace),
            self::NAMESPACE_TTL_SEGUNDOS,
            static fn (): int => 1
        );
    }

    public function diagnostico(): array
    {
        $driver = (string) config('cache.default', 'file');
        $redisExt = extension_loaded('redis') || class_exists('Predis\\Client');

        return [
            'driver_activo'    => $driver,
            'redis_habilitado' => $driver === 'redis' && $redisExt,
            'extension_redis'  => $redisExt,
            'estrategia'       => $driver === 'redis' ? 'Redis Distribuido (Versionado)' : 'File/Array Versionado O(1)',
        ];
    }

    private function construirClave(string $namespace, string $clave): string
    {
        $version = $this->obtenerVersion($namespace);

        return "ri:v{$version}:{$namespace}:{$clave}";
    }

    private function claveVersion(string $namespace): string
    {
        return "ri:ns_ver:{$namespace}";
    }
}
