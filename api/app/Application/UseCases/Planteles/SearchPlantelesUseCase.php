<?php

namespace App\Application\UseCases\Planteles;

use App\Application\DTOs\Pagination\PaginatedResult;
use App\Application\DTOs\Planteles\PlantelFilterCriteriaDTO;
use App\Application\Ports\Outbound\PlantelRepositoryPort;
use App\Application\Ports\Outbound\SecurityContextPort;

final class SearchPlantelesUseCase
{
    public function __construct(
        private readonly PlantelRepositoryPort $plantelRepository,
        private readonly SecurityContextPort $securityContext
    ) {}

    public function execute(PlantelFilterCriteriaDTO $criteria): PaginatedResult
    {
        // En caso de restringir por plantel para directores EMS:
        $principal = $this->securityContext->getPrincipal();

        if ($principal && $principal->hasRole('DIR_PLANT') && $principal->clavePlantel) {
            // El director EMS está acotado a su plantel
            $criteria = new PlantelFilterCriteriaDTO(
                tenantCode: $criteria->tenantCode,
                subsistemaCode: $criteria->subsistemaCode,
                searchTerm: $principal->clavePlantel,
                soloParticipantes: $criteria->soloParticipantes,
                page: $criteria->page,
                perPage: $criteria->perPage
            );
        }

        return $this->plantelRepository->searchPaginatedFromView($criteria);
    }
}
