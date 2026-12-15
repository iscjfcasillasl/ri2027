# PlantillaReconocimientoResource Pages

## Overview
Provides Filament page controllers for listing, creating, and editing recognition and diploma templates (`PlantillaReconocimiento`) in the Admin panel.

## Interface
- `[ListPlantillaReconocimientos.php:ListPlantillaReconocimientos]` — Extends `Filament\Resources\Pages\ListRecords` for `PlantillaReconocimientoResource`; registers `CreateAction` in `[ListPlantillaReconocimientos.php:getHeaderActions]`.
- `[CreatePlantillaReconocimiento.php:CreatePlantillaReconocimiento]` — Extends `Filament\Resources\Pages\CreateRecord` for `PlantillaReconocimientoResource`; redirects to `index` in `[CreatePlantillaReconocimiento.php:getRedirectUrl]`.
- `[EditPlantillaReconocimiento.php:EditPlantillaReconocimiento]` — Extends `Filament\Resources\Pages\EditRecord` for `PlantillaReconocimientoResource`; returns `[]` in `[EditPlantillaReconocimiento.php:getHeaderActions]` and redirects to `index` in `[EditPlantillaReconocimiento.php:getRedirectUrl]`.

## Invariants
- `[EditPlantillaReconocimiento.php:getHeaderActions]` returns `[]`, preventing deletion of recognition templates from the edit page header.

## Side Effects
- Creates and updates `PlantillaReconocimiento` records in the database through Filament's `CreateRecord` and `EditRecord` lifecycles.

## Verification
- Run: `cd api && php artisan test`
