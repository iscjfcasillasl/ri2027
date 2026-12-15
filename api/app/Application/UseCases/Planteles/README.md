# Planteles UseCases (`App\Application\UseCases\Planteles`)

## Overview
Caso de uso para la consulta paginada y filtrada del directorio de planteles de Educación Media Superior con acotamiento automático por rol de seguridad.

## Interface
- `[SearchPlantelesUseCase.php:SearchPlantelesUseCase]` (`final class`)
  - `__construct(PlantelRepositoryPort $plantelRepository, SecurityContextPort $securityContext)`
  - `execute(PlantelFilterCriteriaDTO $criteria): PaginatedResult`: Ejecuta la búsqueda paginada aplicando reglas de visibilidad por rol.

## Invariants
- `[SearchPlantelesUseCase.php:execute]`: Si el principal autenticado posee el rol `'DIR_PLANT'` y tiene un `$principal->clavePlantel` asignado, sobreescribe `searchTerm` en `PlantelFilterCriteriaDTO` con `$principal->clavePlantel` para acotar la consulta exclusivamente a su plantel.

## Side Effects
- `[SearchPlantelesUseCase.php:execute]`: Consulta el contexto de seguridad (`SecurityContextPort::getPrincipal`) y el repositorio de planteles (`PlantelRepositoryPort::searchPaginatedFromView`).

## Verification
- Run: `cd api && php artisan test`
