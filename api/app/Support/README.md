# Support Utilities

## Overview

Provides static code-analysis utilities (`AccesoDatosSpOnly`) that audit the `app/` directory to enforce the Stored-Procedure-Only (SP-Only) and Read-Only View (`vw_*`) data-access architecture across the Reto Iguana backend.

## Interface

- `[AccesoDatosSpOnly.php:AccesoDatosSpOnly::escanear]`: Recursively scans all `.php` files in `$directorio` (excluding `Models/Vistas` and `Support/AccesoDatosSpOnly.php`) and returns direct `DB::*` and Eloquent write call counts per relative file path alongside aggregate totals (`total_archivos_con_deuda`, `total_db_directo`, `total_eloquent_escritura`).
- `[AccesoDatosSpOnly.php:AccesoDatosSpOnly::diferencias]`: Compares a baseline scan array against a current scan array and returns `archivos_nuevos` (files newly introducing direct data access) and `incrementos` (existing files whose `db_directo` or `eloquent_escritura` counts increased).

## Invariants

- `[AccesoDatosSpOnly.php:AccesoDatosSpOnly::analizarContenido]` strips PHP comments before matching `DB::(table|select|selectOne|insert|update|delete|statement|unprepared)` and model write calls `::(create|updateOrCreate|firstOrCreate|insert|update|delete)`.
- `DB::(select|selectOne|statement)` invocations whose snippet contains `CALL ` (case-insensitive) and `DB::table(...)` calls targeting views (`vw_*`, `vista_*`, `user_preferences`, `institution_profiles`) are whitelisted and excluded from `db_directo` debt counts `[AccesoDatosSpOnly.php:AccesoDatosSpOnly::analizarContenido]`.
- `[AccesoDatosSpOnly.php:AccesoDatosSpOnly::diferencias]` permits debt counts to decrease or remain equal to the baseline, flagging only strictly positive increases or newly added files with non-zero counts.

## Side Effects

- **Filesystem**: Recursively reads `.php` source files under the target directory via `RecursiveDirectoryIterator` `[AccesoDatosSpOnly.php:AccesoDatosSpOnly::escanear]`.

## Verification

- Run `cd api && php artisan test` (specifically `AccesoDatosSpOnlyTest` and `php artisan retoiguana:auditar-acceso-datos`) to verify zero regressions against `tests/Fixtures/acceso_datos_baseline.json`.
