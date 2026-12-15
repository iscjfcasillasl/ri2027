<?php

namespace Tests\Feature;

use App\Application\DTOs\Planteles\PlantelFilterCriteriaDTO;
use App\Application\Ports\Outbound\PlantelRepositoryPort;
use App\Infrastructure\Adapters\Inbound\Livewire\Planteles\PlantelDirectoryComponent;
use Livewire\Livewire;
use Tests\TestCase;

class HexagonalPlantelDirectoryTest extends TestCase
{
    public function test_plantel_repository_searches_paginated_from_sp_view(): void
    {
        /** @var PlantelRepositoryPort $repo */
        $repo = app(PlantelRepositoryPort::class);

        $result = $repo->searchPaginatedFromView(new PlantelFilterCriteriaDTO(
            searchTerm: '',
            subsistemaCode: '',
            soloParticipantes: false,
            page: 1,
            perPage: 10
        ));

        $this->assertGreaterThan(0, $result->total);
        $this->assertCount(10, $result->items);
        $this->assertNotEmpty($result->items[0]->clavePlantel);
    }

    public function test_livewire_plantel_directory_component_renders_and_filters(): void
    {
        Livewire::test(PlantelDirectoryComponent::class)
            ->assertStatus(200)
            ->assertSee('Todos los subsistemas')
            ->set('searchTerm', 'CECYTE')
            ->assertStatus(200)
            ->set('subsistemaFilter', 'EMSAD')
            ->assertStatus(200);
    }
}
