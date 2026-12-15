# Livewire Planteles Adapters (`App\Infrastructure\Adapters\Inbound\Livewire\Planteles`)

## Overview
Componente reactivo Livewire para la consulta, filtrado por subsistema y paginación del directorio de planteles de Educación Media Superior.

## Interface
- `[PlantelDirectoryComponent.php:PlantelDirectoryComponent]` (`extends Livewire\Component`)
  - Propiedades públicas: `$searchTerm = ''`, `$subsistemaFilter = ''`, `$soloParticipantes = false`, `$perPage = 15`.
  - `updatedSearchTerm(): void`, `updatedSubsistemaFilter(): void`, `updatedSoloParticipantes(): void`: Reinician la paginación (`$this->resetPage()`) al cambiar filtros.
  - `render(SearchPlantelesUseCase $searchUseCase, CatalogRepositoryPort $catalogPort, SecurityContextPort $securityContext)`: Ejecuta la búsqueda de planteles y renderiza la vista `livewire.planteles.plantel-directory`.

## Invariants
- `[PlantelDirectoryComponent.php:render]`: Resuelve `tenantCode` desde `$securityContext->getPrincipal()?->identityKey->tenantKey` con fallback a `'ITNN'`.
- `[PlantelDirectoryComponent.php:updatedSearchTerm]`, `[PlantelDirectoryComponent.php:updatedSubsistemaFilter]`, `[PlantelDirectoryComponent.php:updatedSoloParticipantes]`: Todo cambio en los criterios de búsqueda restablece la página activa a la primera página.

## Side Effects
- `[PlantelDirectoryComponent.php:render]`: Invoca `SearchPlantelesUseCase::execute(...)` y consulta el catálogo `'cat_subsistemas'` mediante `CatalogRepositoryPort::getByView('cat_subsistemas')`.

## Verification
- Run: `cd api && php artisan test`
