# Read-Only View Models

## Overview

Provides Eloquent models backed by SQL read-only views (`vw_*`) for Filament administrative and director panels, enforcing Zero-Trust read-only access over convocatoria summaries, EMS campus details, and student pre-registration records.

## Interface

- `[VwConvocatoriaResumen.php:VwConvocatoriaResumen]`: Read-only model mapped to `vw_convocatorias_resumen` with string primary key `cve_convocatoria`.
- `[VwPlantelDetalle.php:VwPlantelDetalle]`: Read-only model mapped to `vw_planteles_medio_superior_detalle` with string primary key `clave_plantel`.
- `[VwPreregistroDetalle.php:VwPreregistroDetalle]`: Read-only model mapped to `vw_preregistros_detalle` with string primary key `folio_preregistro`.

## Invariants

- All view models extend `App\Models\ReadOnlyViewModel`, use natural non-incrementing string primary keys (`$incrementing = false`, `$keyType = 'string'`), disable Eloquent timestamps (`$timestamps = false`), and throw `RuntimeException` on any `create()`, `save()`, `update()`, or `delete()` call.

## Side Effects

- **Database**: Performs read-only `SELECT` queries against `vw_convocatorias_resumen`, `vw_planteles_medio_superior_detalle`, and `vw_preregistros_detalle`.

## Verification

- Run `cd api && php artisan test` to verify read-only view model queries and mutation guards.
