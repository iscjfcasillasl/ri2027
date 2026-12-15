# HTTP, SPA & Console Routes (`api/routes`)

## Overview
Defines all HTTP REST API endpoints, Livewire SPA web routes, authentication callbacks, institutional dashboard endpoints, and scheduled Artisan console tasks for the Reto Iguana ITNN platform.

## Interface
- `[api.php:POST /registro]` — Public student registration and authentication endpoints (`POST /registro`, `POST /login`, `POST /recuperar-contrasena`, `POST /restablecer-contrasena`, `GET /institucional/perfil/publico`, `GET /publico/convocatorias/{codigo_convocatoria}/resultados`).
- `[api.php:PUT /personas/mi-perfil]` — RBAC profile, principal substitution, enrollment ruling, and school activation endpoints (`PUT /personas/mi-perfil`, `POST /vinculacion/planteles/{clave_plantel}/director`, `PATCH /planteles/{clave_plantel}/inscripciones/{folio_inscripcion}/dictamen`, `POST /planteles/confirmar-activacion`).
- `[api.php:v1]` — Versioned `/api/v1` endpoints for EMS school activation/updates and SEPOMEX geographic lookups (`POST /v1/planteles/activar`, `PUT|POST /v1/planteles/actualizar`, `GET /v1/ubicaciones/buscar`, `GET /v1/ubicaciones/estados`, `GET /v1/ubicaciones/municipios`, `GET /v1/ubicaciones/asentamientos`).
- `[api.php:auth:api]` — JWT-protected API routes for user preferences (`GET|POST /usuario/preferencias`, `POST /usuario/avatar/subir`, `POST /usuario/avatar/eliminar`, `GET /modulos/{modulo}`), institutional profile/results (`/institucional/*`), student exam flow (`prefix('examen')` with `role:student`), evaluator grading (`prefix('evaluador')` with `role:evaluator`), and admin management (`prefix('admin')` with `role:admin,coordinator`).
- `[web.php:inicio]` — Public SPA Livewire routes (`GET /`, `GET /convocatoria`, `GET /convocatorias`, `GET /categorias`, `GET /servicios`, `GET /cronograma`, `GET /planteles`, `GET /premiacion`, `GET /resultados`, `GET /verificar-documento/{folio}`, `GET /aviso-de-privacidad`, `GET /terminos-de-uso`, `GET /contacto`).
- `[web.php:login]` — Web session and Google OAuth/MFA authentication routes (`GET|POST /login`, `GET /auth/google/redirect`, `GET /auth/google/callback`, `POST /auth/google`, `POST /auth/google/verificar`, `POST /auth/google/reenviar`, `GET|POST /logout`).
- `[web.php:dashboard]` — Authenticated dashboard, workspace explorer (`GET /workspace`), coordinator management (`/dashboard/coordinadores/*`), question bank (`/dashboard/banco-reactivos/*`), aspirant registration/exam Livewire routes (`GET /registro`, `GET /evaluacion-vocacional/{folio}`, `GET /examen/{folio}`, `GET /activar-cuenta/{token}`), Excel/PDF exports (`/exportar/pre-registros/*`), and EMS directory management (`/dashboard/planteles-ems/*`).
- `[console.php:inspire]` — Registers Artisan command `inspire` and schedules `convocatorias:desactivar-vencidas` daily at `00:05`.

## Invariants
- `[api.php:auth:api]` — Enforces `auth:api` JWT middleware and role-specific middleware (`role:student`, `role:evaluator`, `role:admin,coordinator`) on protected API route groups.
- `[web.php:dashboard]` — Enforces `auth` session middleware on dashboard views, workspace explorer, user preferences, coordinator management, and EMS school administration routes.
- `[console.php:convocatorias:desactivar-vencidas]` — Enforces single active call-for-entries policy (PLA-050) by scheduling daily deactivation of expired convocatorias at `00:05`.

## Side Effects
- Registers HTTP routes in Laravel's `Route` facade and scheduled commands in the `Schedule` facade during application bootstrapping.

## Verification
- Run: `cd api && php artisan test`
