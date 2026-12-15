<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Contracts;

interface PerfilInstitucionalProvider
{
    /**
     * Obtiene la identidad oficial, leyendas, dirección y logos del ITNN.
     *
     * @return array<string, mixed>
     */
    public function obtenerPerfilInstitucional(): array;

    /**
     * Obtiene el director(a) vigente del ITNN para firma oficial.
     *
     * @return array<string, mixed>
     */
    public function obtenerDirectorVigente(): array;

    /**
     * Lista los activos gráficos oficiales sincronizados para el Estudio Visual.
     *
     * @return list<array<string, mixed>>
     */
    public function listarActivosGraficos(): array;
}
