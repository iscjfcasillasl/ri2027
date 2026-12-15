# InscripcionDirectorResource Pages

## Overview
Provides the Filament list page controller for viewing and exporting student enrollments of the director's EMS campus (`InscripcionDirectorResource`).

## Interface
- `[ListInscripcionesDirector.php:ListInscripcionesDirector]` — Extends `Filament\Resources\Pages\ListRecords` for `InscripcionDirectorResource`; defines `exportar_excel` and `exportar_pdf` header actions in `[ListInscripcionesDirector.php:getHeaderActions]`.

## Invariants
- None.

## Side Effects
- `[ListInscripcionesDirector.php:getHeaderActions]` links to named routes `exportar.pre_registros.excel` and `exportar.pre_registros.pdf` in new browser tabs.

## Verification
- Run: `cd api && php artisan test`
