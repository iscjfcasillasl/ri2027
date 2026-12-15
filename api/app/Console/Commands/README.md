# Console Commands

## Overview

Provides Artisan CLI commands for stored-procedure-only data access auditing, super-administrator account provisioning with TOTP MFA, expired convocatoria deactivation, national EMS campus and postal catalog ETL imports via Python subprocesses, workspace snapshot management, and CSS design-token bundle compilation.

## Interface

- `[AuditarAccesoDatosSpOnlyCommand.php:AuditarAccesoDatosSpOnlyCommand::handle]`: Executes `retoiguana:auditar-acceso-datos {--write-baseline} {--json}` by scanning `app/` via `AccesoDatosSpOnly::escanear()` and comparing against `tests/Fixtures/acceso_datos_baseline.json`.
- `[CrearSuperAdminCommand.php:CrearSuperAdminCommand::handle]`: Executes `retoiguana:crear-super-admin {--password=} {--secret=}` to provision or update the institutional Super Administrator account (`ADMI010101HNNSXX01`) via `CALL sp_aprovisionar_super_admin(...)` and generate TOTP MFA credentials.
- `[DesactivarConvocatoriasVencidasCommand.php:DesactivarConvocatoriasVencidasCommand::handle]`: Executes `convocatorias:desactivar-vencidas` to deactivate expired convocatorias via `CALL sp_desactivar_convocatorias_vencidas()`.
- `[ImportarPlantelesEmsCommand.php:ImportarPlantelesEmsCommand::handle]`: Executes `retoiguana:importar-planteles {--ambito=nacional} {--estado=} {--pdf=} {--sql-only}` by running `scripts/importar_planteles_ems.py` against `docs/Catalogo_Escuelas_MediaSuperior.pdf`.
- `[InstantaneaWorkspaceCommand.php:InstantaneaWorkspaceCommand::handle]`: Executes `retoiguana:workspace:instantanea {etiqueta?} {--origen=cli} {--listar}` to list or create workspace snapshots via `ExploradorWorkspaceService`.
- `[PoblarCatalogoPostalCommand.php:PoblarCatalogoPostalCommand::handle]`: Executes `retoiguana:poblar-codigos-postales {--origen=} {--db=ambas} {--limite=} {--sql-only}` by invoking `scripts/poblar_catalogo_postal_nacional.py`.
- `[PublicarTemaCss.php:PublicarTemaCss::handle]`: Executes `retoiguana:publicar-tema {--check}` to concatenate `resources/css/tokens.css` and `resources/css/themes/theme-default.css` into `public/css/theme-default.css` or verify bundle synchronization.

## Invariants

- Direct SQL/Eloquent data-access debt in `app/` must not exceed the recorded counts in `tests/Fixtures/acceso_datos_baseline.json`, or `[AuditarAccesoDatosSpOnlyCommand.php:AuditarAccesoDatosSpOnlyCommand::handle]` returns `Command::FAILURE`.
- Super Administrator provisioning enforces natural primary key `ADMI010101HNNSXX01`, institutional email `superadmin@nortenayarit.tecnm.mx`, role `ADM`, and hashes both password and recovery code (`REC-2026-IGUANA-ADM`) via `Hash::make()` `[CrearSuperAdminCommand.php:CrearSuperAdminCommand::handle]`.
- Subprocess timeouts are bounded to 300 seconds for EMS campus imports `[ImportarPlantelesEmsCommand.php:ImportarPlantelesEmsCommand::handle]` and 600 seconds for national postal catalog imports `[PoblarCatalogoPostalCommand.php:PoblarCatalogoPostalCommand::handle]`.
- When `--check` is passed to `retoiguana:publicar-tema`, `public/css/theme-default.css` must byte-match the generated concatenation of `resources/css/tokens.css` and `resources/css/themes/theme-default.css` `[PublicarTemaCss.php:PublicarTemaCss::handle]`.

## Side Effects

- **Database**: Calls stored procedures `sp_aprovisionar_super_admin` `[CrearSuperAdminCommand.php:CrearSuperAdminCommand::handle]` and `sp_desactivar_convocatorias_vencidas` `[DesactivarConvocatoriasVencidasCommand.php:DesactivarConvocatoriasVencidasCommand::handle]`, and queries `vw_cuentas_acceso_identidad` `[CrearSuperAdminCommand.php:CrearSuperAdminCommand::handle]`.
- **Filesystem**: Writes `tests/Fixtures/acceso_datos_baseline.json` when `--write-baseline` is set `[AuditarAccesoDatosSpOnlyCommand.php:AuditarAccesoDatosSpOnlyCommand::handle]`, writes workspace snapshots under `storage/app/workspace-snapshots` `[InstantaneaWorkspaceCommand.php:InstantaneaWorkspaceCommand::handle]`, and writes `public/css/theme-default.css` `[PublicarTemaCss.php:PublicarTemaCss::handle]`.
- **External Processes**: Spawns Python 3 subprocesses for `scripts/importar_planteles_ems.py` `[ImportarPlantelesEmsCommand.php:ImportarPlantelesEmsCommand::handle]` and `scripts/poblar_catalogo_postal_nacional.py` `[PoblarCatalogoPostalCommand.php:PoblarCatalogoPostalCommand::handle]`.

## Verification

- Run `cd api && php artisan test` to verify command contracts and SP-only baseline compliance.
