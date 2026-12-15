# HTTP Middleware

## Overview

Enforces role-based access control (RBAC) with institutional role alias resolution and single-active-session concurrency protection across web and API routes.

## Interface

- `[RoleMiddleware.php:RoleMiddleware::handle]`: Authenticates the current user via `auth('api')->user() ?? auth('web')->user()`, resolves legacy and institutional role aliases (`admin`, `super_admin`, `coordinator`, `evaluator`, `student`), and authorizes request execution.
- `[VerificarSesionUnica.php:VerificarSesionUnica::handle]`: Verifies that the authenticated user's session token matches the active database session via `AutenticacionSesionUnicaService::esSesionActivaValida()` and terminates concurrent sessions on mismatch.

## Invariants

- Unauthenticated requests intercepted by `[RoleMiddleware.php:RoleMiddleware::handle]` return HTTP `401` JSON; authenticated users lacking a matching `role_id`, `role->name`, or `codigo_rol` in the expanded role map return HTTP `403` JSON.
- Role aliases in `[RoleMiddleware.php:RoleMiddleware::handle]` map `admin`/`super_admin` to `ADM` and `SUPER_ADMIN`, `coordinator` to `COORD`, `DIR_PLANT`, `DIR_EMS`, `ADM`, and `SUPER_ADMIN`, `evaluator` to `DOC_EVAL`, `EVALUADOR`, `ADM`, and `SUPER_ADMIN`, and `student` to `ALUM` and `ALUMNO`.
- If `AutenticacionSesionUnicaService::esSesionActivaValida()` returns `false` for an authenticated user, `[VerificarSesionUnica.php:VerificarSesionUnica::handle]` invalidates the local session and rejects the request with HTTP `401` (`CODIGO_SESION_DUPLICADA`) for JSON clients or redirects to `/` with flash error `error_sesion_unica`.

## Side Effects

- **Session & Auth State**: Invokes `AutenticacionSesionUnicaService::cerrarSesionPorConcurrencia()` to log out the `web` guard, invalidate the session, and regenerate the CSRF token when a concurrent login is detected `[VerificarSesionUnica.php:VerificarSesionUnica::handle]`.

## Verification

- Run `cd api && php artisan test` to verify RBAC middleware and single-session enforcement.
