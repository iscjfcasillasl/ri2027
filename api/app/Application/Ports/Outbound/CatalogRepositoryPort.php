<?php

namespace App\Application\Ports\Outbound;

interface CatalogRepositoryPort
{
    /**
     * Consulta una vista catálogo autorizada y retorna la lista de elementos en stdClass.
     *
     * @return array<int, object>
     */
    public function getByView(string $viewName): array;
}
