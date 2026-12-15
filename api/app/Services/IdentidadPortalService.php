<?php

declare(strict_types=1);

namespace App\Services;

class IdentidadPortalService
{
    /**
     * Retorna la identidad institucional en caché para ITNN y Reto Iguana.
     * Cero consultas SQL repetitivas en cada render de vistas Filament/Livewire.
     */
    public static function obtenerIdentidad(): array
    {
        $servicio = app(IdentidadInstitucionalService::class);

        return [
            'itnn' => $servicio->itnn(),
            'reto_iguana' => $servicio->retoIguana(),
        ];
    }
}
