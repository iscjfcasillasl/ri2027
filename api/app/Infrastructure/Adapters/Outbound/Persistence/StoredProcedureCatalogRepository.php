<?php

namespace App\Infrastructure\Adapters\Outbound\Persistence;

use App\Application\Ports\Outbound\CatalogRepositoryPort;
use App\Infrastructure\Adapters\Outbound\Persistence\Concerns\HandlesStoredProcedureCalls;
use InvalidArgumentException;

class StoredProcedureCatalogRepository implements CatalogRepositoryPort
{
    use HandlesStoredProcedureCalls;

    public function getByView(string $viewName): array
    {
        $cleanName = preg_replace('/[^a-zA-Z0-9_]/', '', $viewName);

        if (empty($cleanName)) {
            throw new InvalidArgumentException("Nombre de catálogo inválido.");
        }

        return $this->executeReadSp('sp_consultar_catalogo', [$cleanName]);
    }
}
