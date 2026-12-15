# Application UseCases (`App\Application\UseCases`)

## Overview
Agrupa los casos de uso de la capa de aplicación organizados por subdominio funcional (aspirantes, exámenes, planteles y seguridad).

## Subdirectories & Boundaries
- **Aspirantes**: [`./Aspirantes/README.md`](./Aspirantes/README.md) - Inscripción atómica de aspirantes (`RegisterAspiranteUseCase`).
- **Examenes**: [`./Examenes/README.md`](./Examenes/README.md) - Inicio/sincronización, guardado de respuestas y finalización de exámenes (`IniciarOSincronizarExamenUseCase`, `GuardarRespuestaExamenUseCase`, `FinalizarExamenUseCase`).
- **Planteles**: [`./Planteles/README.md`](./Planteles/README.md) - Búsqueda paginada de planteles con restricción por rol (`SearchPlantelesUseCase`).
- **Security**: [`./Security/README.md`](./Security/README.md) - Autenticación federada con Google Workspace SSO (`AuthenticateWithGoogleSsoUseCase`).
