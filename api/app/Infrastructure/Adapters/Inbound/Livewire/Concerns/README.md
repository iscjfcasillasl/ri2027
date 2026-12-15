# Livewire Inbound Concerns (`App\Infrastructure\Adapters\Inbound\Livewire\Concerns`)

## Overview
Trait reutilizable para componentes Livewire que estandariza la ejecución segura de casos de uso hexagonales, el manejo de excepciones de dominio y la conversión de resultados paginados.

## Interface
- `[InteractsWithHexagonalUseCases.php:InteractsWithHexagonalUseCases]` (`trait`)
  - `executeUseCaseSafely(callable $action, ?string $successMessage = null): mixed`: Ejecuta `$action()`, captura `DomainPersistenceException`, `UnauthorizedDomainActionException` y `Throwable`, y emite notificaciones `swal:notify`.
  - `toLivewirePaginator(PaginatedResult $result): LengthAwarePaginator`: Convierte un `PaginatedResult` de la capa de aplicación en un `Illuminate\Pagination\LengthAwarePaginator`.

## Invariants
- `[InteractsWithHexagonalUseCases.php:executeUseCaseSafely]`: Retorna `null` cuando se captura cualquier excepción (`DomainPersistenceException`, `UnauthorizedDomainActionException` o `Throwable`) en lugar de propagarla a la interfaz Livewire.

## Side Effects
- `[InteractsWithHexagonalUseCases.php:executeUseCaseSafely]`: Emite eventos de navegador `swal:notify` mediante `$this->dispatch('swal:notify', ...)` cuando el componente define `dispatch`.
- `[InteractsWithHexagonalUseCases.php:executeUseCaseSafely]`: Registra excepciones no controladas en `Log::error`.

## Verification
- Run: `cd api && php artisan test`
