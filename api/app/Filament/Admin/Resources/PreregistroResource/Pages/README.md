# PreregistroResource Pages

## Overview
Provides Filament page controllers for listing, viewing, and creating official pre-registration records (`VwPreregistroDetalle`) in the Admin panel.

## Interface
- `[CreatePreregistro.php:CreatePreregistro]` — Extends `Filament\Resources\Pages\CreateRecord` for `PreregistroResource`; overrides `[CreatePreregistro.php:handleRecordCreation]`.
- `[ListPreregistros.php:ListPreregistros]` — Extends `Filament\Resources\Pages\ListRecords` for `PreregistroResource`; registers `CreateAction` in `[ListPreregistros.php:getHeaderActions]`.
- `[ViewPreregistro.php:ViewPreregistro]` — Extends `Filament\Resources\Pages\ViewRecord` for `PreregistroResource`.

## Invariants
- `[CreatePreregistro.php:handleRecordCreation]` resolves the active call code from `Convocatoria::query()->where('activo', 1)->value('codigo_convocatoria')` (defaulting to `'CONV2027'`), delegates persistence to `RegistrarParticipanteAction::execute`, and reloads the created record from the read-only SQL view model via `where('folio_preregistro', $folio)->firstOrFail()`.

## Side Effects
- `[CreatePreregistro.php:handleRecordCreation]` invokes `RegistrarParticipanteAction::execute($data, request()->ip() ?? '127.0.0.1')`, queries `Convocatoria` and `VwPreregistroDetalle`, and sends a Filament `Notification`.

## Verification
- Run: `cd api && php artisan test`
