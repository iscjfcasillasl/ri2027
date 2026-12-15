# EvaluadorPlantelResource Pages

## Overview
Provides Filament page controllers for listing and registering campus evaluator teachers (`Docente`) and their `DOC_EVAL` access accounts in the Admin panel.

## Interface
- `[CreateEvaluadorPlantel.php:CreateEvaluadorPlantel]` — Extends `Filament\Resources\Pages\CreateRecord` for `EvaluadorPlantelResource`; overrides `[CreateEvaluadorPlantel.php:handleRecordCreation]` and `[CreateEvaluadorPlantel.php:getRedirectUrl]`.
- `[ListEvaluadoresPlantel.php:ListEvaluadoresPlantel]` — Extends `Filament\Resources\Pages\ListRecords` for `EvaluadorPlantelResource`; provides `CreateAction` in `[ListEvaluadoresPlantel.php:getHeaderActions]`.

## Invariants
- `[CreateEvaluadorPlantel.php:handleRecordCreation]` runs inside `DB::transaction`, normalizes `curp` to uppercase and `correo_electronico` to lowercase, assigns role `'DOC_EVAL'` with `activo = true` and `cuenta_confirmada = false`, and hashes a random 32-character placeholder password via `Hash::make(Str::random(32))` for new `User` accounts (never storing plaintext passwords).

## Side Effects
- `[CreateEvaluadorPlantel.php:handleRecordCreation]` executes `DB::statement('CALL sp_guardar_evaluador_plantel(?, ?, ?, ?, ?, ?, ?, ?, ?)', ...)`, creates or updates a `User` record, generates an activation link via `ActivacionCuentaService::generarEnlaceActivacion`, and sends a persistent Filament `Notification`.

## Verification
- Run: `cd api && php artisan test`
