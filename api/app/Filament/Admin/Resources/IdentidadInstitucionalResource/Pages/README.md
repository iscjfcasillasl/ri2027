# IdentidadInstitucionalResource Pages

## Overview
Provides Filament page controllers for listing and editing institutional identity configurations (`IdentidadInstitucional`) in the Admin panel.

## Interface
- `[ListIdentidadInstitucionals.php:ListIdentidadInstitucionals]` — Extends `Filament\Resources\Pages\ListRecords` for `IdentidadInstitucionalResource`; overrides `[ListIdentidadInstitucionals.php:getHeaderActions]` to return `[]`.
- `[EditIdentidadInstitucional.php:EditIdentidadInstitucional]` — Extends `Filament\Resources\Pages\EditRecord` for `IdentidadInstitucionalResource`; overrides `[EditIdentidadInstitucional.php:getHeaderActions]` to return `[]` and `[EditIdentidadInstitucional.php:getRedirectUrl]` to redirect to the index route.

## Invariants
- Both `[ListIdentidadInstitucionals.php:getHeaderActions]` and `[EditIdentidadInstitucional.php:getHeaderActions]` return `[]`, preventing ad-hoc creation or deletion of `IdentidadInstitucional` records from page headers.

## Side Effects
- Mutates `IdentidadInstitucional` records in the database through Filament's `EditRecord` lifecycle in `[EditIdentidadInstitucional.php:EditIdentidadInstitucional]`.

## Verification
- Run: `cd api && php artisan test`
