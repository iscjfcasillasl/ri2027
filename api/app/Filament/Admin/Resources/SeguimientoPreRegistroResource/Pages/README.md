# SeguimientoPreRegistroResource Pages

## Overview
Provides the Filament list page controller for tracking student pre-registrations (`SeguimientoPreRegistroResource`), exposing header export actions and pre-registration overview statistics.

## Interface
- `[ListSeguimientoPreRegistros.php:ListSeguimientoPreRegistros]` — Extends `Filament\Resources\Pages\ListRecords` for `SeguimientoPreRegistroResource`; overrides `[ListSeguimientoPreRegistros.php:getHeaderActions]` and `[ListSeguimientoPreRegistros.php:getHeaderWidgets]`.

## Invariants
- `[ListSeguimientoPreRegistros.php:getHeaderWidgets]` mounts `EstadisticasPreRegistroOverview::class` at the top of the pre-registration tracking page.

## Side Effects
- `[ListSeguimientoPreRegistros.php:getHeaderActions]` generates URLs to named routes `exportar.pre_registros.excel` and `exportar.pre_registros.pdf` in new browser tabs.

## Verification
- Run: `cd api && php artisan test`
