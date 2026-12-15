# Service Providers

## Overview

Bootstraps application-wide services, hexagonal architecture port-to-adapter bindings, custom stored-procedure authentication providers, Gate authorization hooks, global Blade view composers, portal visit tracking, and Filament panel providers.

## Interface

- `[AppServiceProvider.php:AppServiceProvider::register]`: Application service registration hook.
- `[AppServiceProvider.php:AppServiceProvider::boot]`: Registers a global `View::composer('*', ...)` that shares institutional identity and active convocatoria variables across all Blade views and records one portal visit per web request cycle.
- `[HexagonalServiceProvider.php:HexagonalServiceProvider::register]`: Binds hexagonal outbound ports (`SecurityRepositoryPort`, `SecurityContextPort`, `CatalogRepositoryPort`, `PlantelRepositoryPort`, `AspiranteRepositoryPort`, `ExamenRepositoryPort`) as singletons to their stored-procedure and session adapters.
- `[HexagonalServiceProvider.php:HexagonalServiceProvider::boot]`: Registers the `sp_hexagonal` auth user provider (`StoredProcedureUserProvider`), configures `Gate::before` to evaluate permissions against `LaravelSessionUserAdapter::getPrincipal()`, and mounts the `planteles.plantel-directory` Livewire component.
- **[`./Filament`](./Filament/README.md)**: Filament panel providers (`AdminPanelProvider` and `DirectorPanelProvider`) configuring the `/admin` and `/director` panels.

## Invariants

- `[AppServiceProvider.php:AppServiceProvider::boot]` executes `VisitasPortalService::registrarVisita()` at most once per non-console HTTP request cycle (`$visitaRegistradaEnCiclo` static guard) and degrades to fallback values (`totalVisitasPortal = 21745`, `convocatoriaActiva = null`) if the database is unreachable.
- `[HexagonalServiceProvider.php:HexagonalServiceProvider::boot]` grants a permission in `Gate::before` if `$principal->hasPermission($ability)` returns true; otherwise it returns `null` so standard Laravel policies/gates can continue evaluation.

## Side Effects

- **Container & Auth**: Binds hexagonal ports in the service container, extends `Auth` with `sp_hexagonal`, registers a global `Gate::before` callback, and registers Livewire component `planteles.plantel-directory` `[HexagonalServiceProvider.php:HexagonalServiceProvider::boot]`.
- **Database & Session**: Queries `vw_convocatoria_activa_portal`, `IdentidadPortalService`, and `VisitasPortalService::registrarVisita()` during Blade view composition `[AppServiceProvider.php:AppServiceProvider::boot]`.

## Verification

- Run `cd api && php artisan test` to verify service provider bindings, hexagonal auth, and view composer resilience.
