# ValidacionAspiranteResource Pages

## Overview
Provides the Filament list page controller for the campus coordinator's student validation inbox (`ValidacionAspiranteResource`).

## Interface
- `[ListValidacionAspirantes.php:ListValidacionAspirantes]` — Extends `Filament\Resources\Pages\ListRecords` for `ValidacionAspiranteResource`; overrides `[ListValidacionAspirantes.php:getHeaderActions]` to return `[]`.

## Invariants
- `[ListValidacionAspirantes.php:getHeaderActions]` returns `[]`, ensuring coordinators only validate or flag existing student enrollments rather than creating records from the header.

## Side Effects
- None.

## Verification
- Run: `cd api && php artisan test`
