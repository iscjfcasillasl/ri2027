# Outbound Adapters (`App\Infrastructure\Adapters\Outbound`)

## Overview
Agrupa los adaptadores secundarios (de salida) que implementan los puertos `App\Application\Ports\Outbound` mediante procedimientos almacenados en base de datos y servicios de sesión/autenticación de Laravel.

## Subdirectories & Boundaries
- **Persistence**: [`./Persistence/README.md`](./Persistence/README.md) - Repositorios basados en procedimientos almacenados y vistas (`StoredProcedureAspiranteRepository`, `StoredProcedureCatalogRepository`, `StoredProcedureExamenRepository`, `StoredProcedurePlantelRepository`, `StoredProcedureSecurityRepository`).
- **Security**: [`./Security/README.md`](./Security/README.md) - Contexto de seguridad y proveedor de usuarios para Laravel Auth (`LaravelSecurityContext`, `LaravelSessionUserAdapter`, `StoredProcedureUserProvider`).
