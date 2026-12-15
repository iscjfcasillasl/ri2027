# PlantelConfiguracionResource Pages

## Overview
Provides Filament page controllers for listing, creating, and editing campus configurations (`PlantelMedioSuperior` and its related `PlantelConfiguracion`) in the Admin panel.

## Interface
- `[ListPlantelConfiguracions.php:ListPlantelConfiguracions]` — Extends `Filament\Resources\Pages\ListRecords` for `PlantelConfiguracionResource`; returns `[]` in `[ListPlantelConfiguracions.php:getHeaderActions]`.
- `[CreatePlantelConfiguracion.php:CreatePlantelConfiguracion]` — Extends `Filament\Resources\Pages\CreateRecord` for `PlantelConfiguracionResource`; redirects to `index` in `[CreatePlantelConfiguracion.php:getRedirectUrl]`.
- `[EditPlantelConfiguracion.php:EditPlantelConfiguracion]` — Extends `Filament\Resources\Pages\EditRecord` for `PlantelConfiguracionResource`; returns `[]` in `[EditPlantelConfiguracion.php:getHeaderActions]` and redirects to `index` in `[EditPlantelConfiguracion.php:getRedirectUrl]`.

## Invariants
- `[EditPlantelConfiguracion.php:getHeaderActions]` explicitly returns `[]` (no delete action) to preserve campus and authority history records.
- `[ListPlantelConfiguracions.php:getHeaderActions]` returns `[]`, preventing ad-hoc campus creation from the list header.

## Side Effects
- Mutates `PlantelMedioSuperior` and related `PlantelConfiguracion` records through Filament's `CreateRecord` and `EditRecord` lifecycles.

## Verification
- Run: `cd api && php artisan test`
