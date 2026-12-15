<?php

namespace App\Application\Ports\Outbound;

use App\Application\DTOs\Pagination\PaginatedResult;
use App\Application\DTOs\Planteles\PlantelDetailViewReadModel;
use App\Application\DTOs\Planteles\PlantelFilterCriteriaDTO;

interface PlantelRepositoryPort
{
    /**
     * Consulta paginada y filtrada desde la vista normalizada mediante SP.
     */
    public function searchPaginatedFromView(PlantelFilterCriteriaDTO $criteria): PaginatedResult;

    /**
     * Consulta el detalle consolidado de un plantel por su clave natural.
     */
    public function findByClave(string $clavePlantel): ?PlantelDetailViewReadModel;
}
