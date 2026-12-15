# Pagination DTOs (`App\Application\DTOs\Pagination`)

## Overview
Contenedor inmutable de resultados paginados agnóstico del framework para la capa de aplicación.

## Interface
- `[PaginatedResult.php:PaginatedResult]` (`final readonly class`)
  - `__construct(array $items, int $total, int $perPage = 15, int $currentPage = 1)`
  - `lastPage(): int`: Calcula el número total de páginas disponibles.
  - `hasMorePages(): bool`: Indica si `currentPage` es menor que `lastPage()`.

## Invariants
- `[PaginatedResult.php:lastPage]`: Garantiza un mínimo de `1` página y evita división por cero acotando `max(1, $this->perPage)`.

## Side Effects
- `None`

## Verification
- Run: `cd api && php artisan test`
