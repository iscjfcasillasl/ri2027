# Application DTOs (`App\Application\DTOs`)

## Overview
Contratos base y objetos de transferencia de datos (DTOs / ReadModels) de la arquitectura hexagonal para desacoplar las entradas y salidas de los casos de uso respecto al transporte HTTP/Livewire y la persistencia.

## Interface
- `[ReadModelInterface.php:ReadModelInterface]`
  - `fromDatabaseRow(object $row): self`: Contrato de hidratación estática a partir de filas `stdClass` provenientes de vistas o procedimientos almacenados.
- **Aspirantes**: [`./Aspirantes/README.md`](./Aspirantes/README.md) - DTO de inscripción de aspirantes (`AspiranteRegistrationDTO`).
- **Examenes**: [`./Examenes/README.md`](./Examenes/README.md) - DTO de estado de sesión de examen (`ExamenSesionDTO`).
- **Pagination**: [`./Pagination/README.md`](./Pagination/README.md) - Resultado paginado agnóstico (`PaginatedResult`).
- **Planteles**: [`./Planteles/README.md`](./Planteles/README.md) - Modelo de lectura y criterios de búsqueda de planteles (`PlantelDetailViewReadModel`, `PlantelFilterCriteriaDTO`).

## Invariants
- `[ReadModelInterface.php:fromDatabaseRow]`: Toda implementación debe retornar una instancia de sí misma (`self`) hidratada desde un `object` fila de base de datos.

## Side Effects
- `None`

## Verification
- Run: `cd api && php artisan test`
