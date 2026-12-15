# Director Filament Widgets

## Overview
Provides statistical overview widgets for the Director panel (`App\Filament\Director\Widgets`) scoped to the authenticated director's EMS campus.

## Interface
- `[DirectorPlantelStatsWidget.php:DirectorPlantelStatsWidget]` — Extends `Filament\Widgets\StatsOverviewWidget`; implements `[DirectorPlantelStatsWidget.php:getStats]` returning four `Stat` cards (`Total Aspirantes del Plantel`, `Inscripciones Validadas`, `Inscripciones Pendientes`, `Exámenes Asignados`).

## Invariants
- `[DirectorPlantelStatsWidget.php:getStats]` scopes `Inscripcion` by `where('clave_plantel', $clavePlantel)` and `Examen` by `where('clave_plantel_alumno', $clavePlantel)` whenever `auth()->user()?->clave_plantel_asignada` is present.

## Side Effects
- Executes read-only aggregate Eloquent queries against `App\Models\Inscripcion` (`codigo_estado` `'CONF'` and `'REG'`) and `App\Models\Examen`.

## Verification
- Run: `cd api && php artisan test`
