# Domain Layer (`App\Domain`)

## Overview
Núcleo de dominio de la arquitectura hexagonal de Reto Iguana. Contiene entidades inmutables, excepciones de negocio/persistencia y objetos de valor para claves naturales compuestas, sin dependencias hacia el framework ni motores de base de datos.

## Subdirectories & Boundaries
- **Entities**: [`./Entities/README.md`](./Entities/README.md) - Entidades del dominio (`AuthenticatedPrincipal`).
- **Exceptions**: [`./Exceptions/README.md`](./Exceptions/README.md) - Excepciones de persistencia y autorización (`DomainPersistenceException`, `UnauthorizedDomainActionException`).
- **ValueObjects**: [`./ValueObjects/README.md`](./ValueObjects/README.md) - Claves naturales compuestas (`CompositeKeyInterface`, `AbstractCompositeKey`, `PlantelIdentityKey`, `UserIdentityKey`).
