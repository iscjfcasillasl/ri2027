<?php

namespace App\Infrastructure\Adapters\Outbound\Persistence;

use App\Application\DTOs\Pagination\PaginatedResult;
use App\Application\DTOs\Planteles\PlantelDetailViewReadModel;
use App\Application\DTOs\Planteles\PlantelFilterCriteriaDTO;
use App\Application\Ports\Outbound\PlantelRepositoryPort;
use App\Infrastructure\Adapters\Outbound\Persistence\Concerns\HandlesStoredProcedureCalls;

class StoredProcedurePlantelRepository implements PlantelRepositoryPort
{
    use HandlesStoredProcedureCalls;

    public function searchPaginatedFromView(PlantelFilterCriteriaDTO $criteria): PaginatedResult
    {
        $rows = $this->executeReadSp('sp_planteles_consultar_vista_paginada', [
            $criteria->searchTerm,
            $criteria->subsistemaCode,
            $criteria->soloParticipantes ? 1 : 0,
            $criteria->offset(),
            $criteria->perPage,
        ]);

        $total = !empty($rows) ? (int) ($rows[0]->total_registros ?? count($rows)) : 0;

        $items = array_map(
            fn(object $row) => PlantelDetailViewReadModel::fromDatabaseRow($row),
            $rows
        );

        return new PaginatedResult(
            items: $items,
            total: $total,
            perPage: $criteria->perPage,
            currentPage: $criteria->page
        );
    }

    public function findByClave(string $clavePlantel): ?PlantelDetailViewReadModel
    {
        $rows = $this->executeReadSp('sp_planteles_consultar_vista_paginada', [
            $clavePlantel,
            '',
            0,
            0,
            1,
        ]);

        if (empty($rows)) {
            return null;
        }

        return PlantelDetailViewReadModel::fromDatabaseRow($rows[0]);
    }
}
