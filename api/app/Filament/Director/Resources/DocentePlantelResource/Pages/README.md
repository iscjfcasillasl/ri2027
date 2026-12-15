# DocentePlantelResource Pages

## Overview
Provides Filament page controllers for listing and registering campus teachers by subject/category (`Docente`) in the Director panel (`DocentePlantelResource`).

## Interface
- `[CreateDocentePlantel.php:CreateDocentePlantel]` — Extends `Filament\Resources\Pages\CreateRecord` for `DocentePlantelResource`; overrides `[CreateDocentePlantel.php:handleRecordCreation]` and `[CreateDocentePlantel.php:getRedirectUrl]`.
- `[ListDocentesPlantel.php:ListDocentesPlantel]` — Extends `Filament\Resources\Pages\ListRecords` for `DocentePlantelResource`; registers `CreateAction` in `[ListDocentesPlantel.php:getHeaderActions]`.

## Invariants
- `[CreateDocentePlantel.php:handleRecordCreation]` throws `ValidationException` on `'data.curp'` if `auth()->user()`, `DocentePlantelResource::convocatoriaActiva()`, or `DocentePlantelResource::clavePlantelDelUsuario()` is `null`, or if `DocentePlantelService::registrarEnConvocatoria` throws a `DomainException`.
- `[CreateDocentePlantel.php:handleRecordCreation]` normalizes `curp` to uppercase and `correo_electronico` to lowercase, and displays only `correo_acceso` and the activation link `/activar-cuenta/{token_activacion}` (never exposing plaintext passwords).

## Side Effects
- `[CreateDocentePlantel.php:handleRecordCreation]` calls `DocentePlantelService::registrarEnConvocatoria(...)`, queries `Docente::query()->findOrFail($persona['curp'])`, and dispatches persistent Filament notifications.

## Verification
- Run: `cd api && php artisan test`
