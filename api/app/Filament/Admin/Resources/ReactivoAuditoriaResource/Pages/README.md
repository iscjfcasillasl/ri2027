# ReactivoAuditoriaResource Pages

## Overview
Provides the Filament list page controller for collegiate auditing of exam items (`Reactivo`) under `ReactivoAuditoriaResource`.

## Interface
- `[ListReactivosAuditoria.php:ListReactivosAuditoria]` — Extends `Filament\Resources\Pages\ListRecords` for `ReactivoAuditoriaResource`; overrides `[ListReactivosAuditoria.php:getHeaderActions]` to return `[]`.

## Invariants
- `[ListReactivosAuditoria.php:getHeaderActions]` returns `[]`, ensuring exam items are audited in-place rather than created directly from the audit list header.

## Side Effects
- None.

## Verification
- Run: `cd api && php artisan test`
