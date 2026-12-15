# PlantelConfiguracionResource RelationManagers

## Overview
Provides the Filament `RelationManager` for managing historical and active campus director tenure periods (`historicoDirectores`) on `PlantelConfiguracionResource`.

## Interface
- `[DirectoresPeriodosRelationManager.php:DirectoresPeriodosRelationManager]` — Manages the `historicoDirectores` relationship (`[DirectoresPeriodosRelationManager.php:form]`, `[DirectoresPeriodosRelationManager.php:table]`) on `PlantelMedioSuperior`.

## Invariants
- `[DirectoresPeriodosRelationManager.php:form]` requires an 18-character `nuevo_curp`, `nombre`, `primer_apellido`, and valid `correo_institucional` when `es_nuevo_director` is enabled, or an existing `curp` from `Persona` when `es_nuevo_director` is false.
- `[DirectoresPeriodosRelationManager.php:table]` omits delete actions to preserve historical director mandate traceability (`ACT` and `HIST` states).

## Side Effects
- `[DirectoresPeriodosRelationManager.php:table]` executes `DB::statement('CALL sp_registrar_periodo_director_5fn(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', ...)` inside `DB::transaction`, queries `vw_personas_identidad` for fallback display names, and mutates `HistorialDirectorPlantel` records via `EditAction`.

## Verification
- Run: `cd api && php artisan test`
