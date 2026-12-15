# ConvocatoriaResource Pages

## Overview
Provides Filament page controllers for listing and editing official olympiad call (`Convocatoria`) records in the Admin panel.

## Interface
- `[ListConvocatorias.php:ListConvocatorias]` — Extends `Filament\Resources\Pages\ListRecords` for `ConvocatoriaResource`; overrides `[ListConvocatorias.php:getHeaderActions]` to return an empty action list (disabling direct record creation from the list header).
- `[EditConvocatoria.php:EditConvocatoria]` — Extends `Filament\Resources\Pages\EditRecord` for `ConvocatoriaResource`; overrides `[EditConvocatoria.php:getHeaderActions]` to return an empty action list (disabling record deletion from the edit header).

## Invariants
- Both `[ListConvocatorias.php:getHeaderActions]` and `[EditConvocatoria.php:getHeaderActions]` return `[]`, preventing creation or physical deletion of `Convocatoria` records via page header actions.

## Side Effects
- Mutates `Convocatoria` records in the database through standard Filament `EditRecord` form submission in `[EditConvocatoria.php:EditConvocatoria]`.

## Verification
- Run: `cd api && php artisan test`
