# Database Seeders (`api/database/seeders`)

## Overview
Populates initial and canonical reference data for the Reto Iguana ITNN platform, including the 2027 Call for Entries (`CONV2027`), tracks, phases, schedule milestones, institutional roles and accounts, certificate templates, RIASEC/IQ psychometric item banks, and basic sciences questions.

## Interface
- `[Convocatoria2027Seeder.php:Convocatoria2027Seeder::run]` — Seeds `CONV2027` in `convocatorias`, disciplinary tracks (`TRACKTIC`, `TRACKIGE`, `TRACKIDC`) via `TrackConvocatoria` and `CALL sp_guardar_track_disciplinas(?, ?)`, phases (`FASE1LOC`, `FASEINT`, `FASE2FIN`), milestones (`HITO01`–`HITO06`), and institutional awards (`EST6TO`, `ESTMENOR`, `ESTPLANTEL`, `ESTDOCENTE`).
- `[CuentasCanonicasItnnSeeder.php:CuentasCanonicasItnnSeeder::run]` — Seeds 22 canonical roles into `cat_roles` / `roles`, 15 institutional ITNN accounts (`@nortenayarit.tecnm.mx`) into `personas` and `cuentas_acceso`, and canonical EMS profiles (`DIRE010101HNNEEE01`, `DOCE800101MNNRXX01`, `ALUM080808HNNPRT01`).
- `[DatabaseSeeder.php:DatabaseSeeder::run]` — Seeds legacy `Role`, `Category`, `User`, and invokes `ReactivosSeeder`.
- `[PlantillasReconocimientosSeeder.php:PlantillasReconocimientosSeeder::run]` — Seeds 4 official certificate templates (`PLANTILLA-DIPLOMA-RI2027`, `PLANTILLA-PART-RI2027`, `PLANTILLA-ASESOR-RI2027`, `PLANTILLA-ESCUELA-RI2027`) into `plantillas_reconocimientos`.
- `[PsicometricoSeeder.php:PsicometricoSeeder::run]` — Seeds `TipoTestPsicometrico` (`IQ_LOGICO`, `VOCACIONAL_RIASEC`), 6 neutral RIASEC `AreaVocacional` records (`R_REALISTA`, `I_INVESTIGATIVO`, `A_ARTISTICO`, `S_SOCIAL`, `E_EMPRENDEDOR`, `C_CONVENCIONAL`), 18 vocational items (`VOC_*`) with Likert options, and 6 logical IQ items (`IQ_001`–`IQ_006`).
- `[ReactivosSeeder.php:ReactivosSeeder::run]` — Seeds 30 multiple-choice Physics, Chemistry, and Mathematics items via `Question` and `options()`.
- `[UsuariosCanonicosSeeder.php:UsuariosCanonicosSeeder::run]` — Seeds 7 canonical profiles with Google OAuth and MFA metadata into `personas`, `cuentas_acceso`, and `historial_directores_plantel`.

## Invariants
- `[CuentasCanonicasItnnSeeder.php:CuentasCanonicasItnnSeeder::run]` & `[UsuariosCanonicosSeeder.php:UsuariosCanonicosSeeder::run]` — All seeded credentials use Bcrypt hashes via `Hash::make(...)` and 18-character `curp` natural keys.
- `[Convocatoria2027Seeder.php:Convocatoria2027Seeder::run]` — Persists track disciplines atomically in 5NF via `CALL sp_guardar_track_disciplinas(?, ?)` rather than storing CSV columns on `tracks_convocatoria`.

## Side Effects
- Inserts and updates rows in `convocatorias`, `tracks_convocatoria`, `track_disciplinas`, `fases_convocatoria`, `cronograma_convocatoria`, `estimulos_convocatoria`, `cat_roles`, `roles`, `personas`, `cuentas_acceso`, `directores`, `historial_directores_plantel`, `docentes`, `alumnos`, `plantillas_reconocimientos`, `tipos_test_psicometrico`, `areas_vocacionales`, `reactivos_psicometricos`, and `opciones_psicometricas`.

## Verification
- Run: `cd api && php artisan test`
