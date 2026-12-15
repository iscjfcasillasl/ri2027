<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\IdentidadInstitucional;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class IdentidadInstitucionalService
{
    public const CLAVE_CACHE = 'identidad_institucional_catalogo';

    /**
     * Recupera todos los registros de identidad institucional en caché permanente.
     * Cero consultas repetitivas a la base de datos en peticiones Livewire/SPA.
     */
    public function obtenerTodas(): Collection
    {
        try {
            return Cache::rememberForever(self::CLAVE_CACHE, function () {
                try {
                    return IdentidadInstitucional::where('activo', true)
                        ->get()
                        ->keyBy('codigo_institucion');
                } catch (\Throwable) {
                    return collect();
                }
            });
        } catch (\Throwable) {
            try {
                return IdentidadInstitucional::where('activo', true)
                    ->get()
                    ->keyBy('codigo_institucion');
            } catch (\Throwable) {
                return collect();
            }
        }
    }

    /**
     * Obtiene los metadatos de una institución o evento específico.
     */
    public function obtener(string $codigo): ?IdentidadInstitucional
    {
        $coleccion = $this->obtenerTodas();
        return $coleccion->get($codigo);
    }

    /**
     * Acceso rápido a datos del ITNN
     */
    public function itnn(): ?IdentidadInstitucional
    {
        return $this->obtener('ITNN');
    }

    /**
     * Acceso rápido a datos de Reto Iguana
     */
    public function retoIguana(): ?IdentidadInstitucional
    {
        return $this->obtener('RETO_IGUANA');
    }

    /**
     * Invalida la caché cuando se modifica la identidad o configuración.
     */
    public function invalidarCache(): void
    {
        Cache::forget(self::CLAVE_CACHE);
    }
}
