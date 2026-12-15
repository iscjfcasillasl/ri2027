# Application Layer (`App\Application`)

## Overview
Capa de aplicación de la arquitectura hexagonal del sistema Reto Iguana. Coordina los casos de uso del negocio utilizando DTOs inmutables y comunicándose con el exterior exclusivamente a través de puertos de salida (`Ports\Outbound`).

## Subdirectories & Boundaries
- **DTOs**: [`./DTOs/README.md`](./DTOs/README.md) - Contratos de lectura (`ReadModelInterface`) y DTOs inmutables para aspirantes, exámenes, paginación y planteles.
- **Ports**: [`./Ports/README.md`](./Ports/README.md) - Puertos de salida (`Outbound`) que abstraen repositorios de persistencia y el contexto de seguridad.
- **UseCases**: [`./UseCases/README.md`](./UseCases/README.md) - Orquestadores de casos de uso para aspirantes, exámenes, planteles y seguridad.
