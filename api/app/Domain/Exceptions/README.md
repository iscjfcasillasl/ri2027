# Domain Exceptions (`App\Domain\Exceptions`)

## Overview
Excepciones semánticas del núcleo de dominio para representar fallos de persistencia (restricciones de negocio en procedimientos almacenados, claves duplicadas, integridad referencial) y violaciones de autorización.

## Interface
- `[DomainPersistenceException.php:DomainPersistenceException]` (`extends RuntimeException`)
  - `__construct(string $message = '', string $alertType = 'error', ?string $sqlStateCode = null, ?int $driverCode = null, ?Throwable $previous = null)`
  - `fromBusinessConstraint(string $message): self`: Factoría para señales de negocio (`alertType: 'warning'`, `sqlStateCode: '45000'`, `driverCode: 1644`).
  - `fromDuplicateKey(string $keyDescription = 'El registro ya existe en el sistema.'): self`: Factoría para colisiones de clave única (`alertType: 'warning'`, `driverCode: 1062`).
  - `fromForeignKeyConstraint(string $relationDescription = 'No es posible modificar o eliminar el registro porque tiene datos vinculados.'): self`: Factoría para fallos de llave foránea (`alertType: 'error'`, `driverCode: 1451`).
- `[UnauthorizedDomainActionException.php:UnauthorizedDomainActionException]` (`extends RuntimeException`)
  - `__construct(string $message = 'No tienes autorización para realizar esta acción en el dominio.', int $code = 403, ?Throwable $previous = null)`

## Invariants
- `[DomainPersistenceException.php:fromBusinessConstraint]`: Asigna invariablemente `sqlStateCode = '45000'`, `driverCode = 1644` y `alertType = 'warning'`.
- `[UnauthorizedDomainActionException.php:__construct]`: Utiliza por defecto el código de estado `403`.

## Side Effects
- `None`

## Verification
- Run: `cd api && php artisan test`
