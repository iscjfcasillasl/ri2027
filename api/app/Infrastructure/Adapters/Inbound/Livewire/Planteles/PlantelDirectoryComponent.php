<?php

namespace App\Infrastructure\Adapters\Inbound\Livewire\Planteles;

use App\Application\DTOs\Planteles\PlantelFilterCriteriaDTO;
use App\Application\Ports\Outbound\CatalogRepositoryPort;
use App\Application\Ports\Outbound\SecurityContextPort;
use App\Application\UseCases\Planteles\SearchPlantelesUseCase;
use App\Infrastructure\Adapters\Inbound\Livewire\Concerns\InteractsWithHexagonalUseCases;
use Livewire\Component;
use Livewire\WithPagination;

class PlantelDirectoryComponent extends Component
{
    use WithPagination;
    use InteractsWithHexagonalUseCases;

    public string $searchTerm = '';
    public string $subsistemaFilter = '';
    public bool $soloParticipantes = false;
    public int $perPage = 15;

    public function updatedSearchTerm(): void
    {
        $this->resetPage();
    }

    public function updatedSubsistemaFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSoloParticipantes(): void
    {
        $this->resetPage();
    }

    public function render(
        SearchPlantelesUseCase $searchUseCase,
        CatalogRepositoryPort $catalogPort,
        SecurityContextPort $securityContext
    ) {
        $principal = $securityContext->getPrincipal();
        $tenantCode = $principal?->identityKey->tenantKey ?? 'ITNN';

        $paginatedResult = $searchUseCase->execute(new PlantelFilterCriteriaDTO(
            tenantCode: $tenantCode,
            subsistemaCode: $this->subsistemaFilter,
            searchTerm: $this->searchTerm,
            soloParticipantes: $this->soloParticipantes,
            page: $this->getPage(),
            perPage: $this->perPage
        ));

        return view('livewire.planteles.plantel-directory', [
            'planteles'         => $this->toLivewirePaginator($paginatedResult),
            'subsistemasCatalog'=> $catalogPort->getByView('cat_subsistemas'),
        ]);
    }
}
