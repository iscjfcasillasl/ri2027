# Planteles DTOs (`App\Application\DTOs\Planteles`)

## Overview
Modelos de lectura (ReadModels) y criterios de filtrado inmutables para consultas del catálogo de planteles de Educación Media Superior.

## Interface
- `[PlantelDetailViewReadModel.php:PlantelDetailViewReadModel]` (`final readonly class implements ReadModelInterface`)
  - `__construct(string $clavePlantel, string $nombre, ?string $nombreCorto, ?string $siglas, ?string $codigoSubsistema, ?string $nombreSubsistema, ?string $tipoSostenimiento, ?string $idAsentamiento, ?string $codigoPostal, ?string $nombreAsentamiento, ?string $tipoAsentamiento, ?string $calleYNumero, ?string $telefonoContacto, ?string $correoContacto, bool $activo, ?string $logoSubsistema, ?string $logoPlantel, ?string $sitioWeb, bool $participaEvento, ?string $curpDirector, ?string $nombreDirector)`
  - `fromDatabaseRow(object $row): self`: Hidrata el modelo de lectura desde una fila de base de datos o vista.
- `[PlantelFilterCriteriaDTO.php:PlantelFilterCriteriaDTO]` (`final readonly class`)
  - `__construct(string $tenantCode = 'ITNN', string $subsistemaCode = '', string $searchTerm = '', bool $soloParticipantes = false, int $page = 1, int $perPage = 15)`
  - `offset(): int`: Calcula el desplazamiento de paginación.

## Invariants
- `[PlantelFilterCriteriaDTO.php:offset]`: Garantiza un desplazamiento no negativo mediante `max(0, ($this->page - 1) * $this->perPage)`.
- `[PlantelDetailViewReadModel.php:fromDatabaseRow]`: Convierte cadenas vacías en campos opcionales a `null` y mapea `activo` (por defecto `true`) y `participa_evento` (por defecto `false`) a booleanos.

## Side Effects
- `None`

## Verification
- Run: `cd api && php artisan test`
