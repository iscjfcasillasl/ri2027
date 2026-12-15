# EMS Campus Domain Services

## Overview

Provides Stored-Procedure-only domain services (PLA-059) for managing Upper Secondary Education (EMS) campuses in the Reto Iguana platform: campus coordinator appointments and student enrollment dictamination, campus director appointments with historical affiliation preservation, teacher registration and subject synchronization per convocatoria, and campus participation lifecycle management.

## Interface

- `[CoordinadorPlantelService.php:CoordinadorPlantelService]`: Manages campus coordinators via `designar`, `coordinadorVigente`, and `validarInscripcion`.
- `[DirectorPlantelService.php:DirectorPlantelService]`: Manages campus directors and historical periods via `designar`, `cerrarPeriodoVigente`, and `directorVigente`.
- `[DocentePlantelService.php:DocentePlantelService]`: Registers teachers in convocatorias and synchronizes their STEM subjects via `registrarEnConvocatoria`, `sincronizarMaterias`, and `docentesDeConvocatoria`.
- `[InscripcionPlantelConvocatoriaService.php:InscripcionPlantelConvocatoriaService]`: Manages campus participation in a convocatoria via `buscarPlantel`, `inscribir`, `validar`, `actualizarUbicacionPlantel`, `darDeBaja`, and `participacion`.

## Invariants

- All CURPs (`curp`, `curp_director`, `curp_coordinador`, `curp_docente`, `curp_actor`) are normalized to uppercase (`strtoupper(trim(...))`) and must be exactly 18 characters (`strlen !== 18` throws `InvalidArgumentException`) `[CoordinadorPlantelService.php:CoordinadorPlantelService::normalizarCurp]`, `[DirectorPlantelService.php:DirectorPlantelService::normalizarCurp]`.
- `[CoordinadorPlantelService.php:CoordinadorPlantelService::validarInscripcion]` accepts only dictamen states `VALIDADO`, `RECHAZADO`, or `PENDIENTE_VALIDACION`, and verifies that an active (`ACT`) coordinator matches `curpCoordinador` on the student's campus before calling `sp_validar_inscripcion_por_coordinador`.
- `[DirectorPlantelService.php:DirectorPlantelService::designar]` never overwrites or deletes prior director records; it closes any active period (`ACT` -> `FIN`) and records the new appointment via `CALL sp_designar_director_plantel(...)` while logging a 5NF audit event.
- `[DocentePlantelService.php:DocentePlantelService::registrarEnConvocatoria]` validates that every subject code exists in `vw_asignaturas_catalogo` before invoking `sp_sincronizar_materias_docente`.
- `[InscripcionPlantelConvocatoriaService.php:InscripcionPlantelConvocatoriaService::actualizarUbicacionPlantel]` verifies that `id_asentamiento` and `codigo_postal` match in `vw_cat_asentamientos` before invoking `sp_actualizar_ubicacion_plantel`.

## Side Effects

- **Database**: Executes stored procedures `sp_designar_coordinador_plantel`, `sp_validar_inscripcion_por_coordinador`, `sp_designar_director_plantel`, `sp_cerrar_periodo_director_plantel`, `sp_registrar_docente_convocatoria`, `sp_sincronizar_materias_docente`, `sp_inscribir_plantel_convocatoria`, `sp_validar_participacion_plantel`, `sp_actualizar_ubicacion_plantel`, and `sp_dar_baja_participacion_plantel`; queries read-only views `vw_plantel_coordinadores_coordinador`, `vw_inscripciones_aspirantes`, `vw_historial_directores_plantel`, `vw_asignaturas_catalogo`, `vw_docentes_convocatoria_detalle`, `vw_planteles_catalogo`, `vw_cat_asentamientos`, and `vw_participacion_planteles_convocatoria`; and records 5NF audit events via `AuditoriaAtomicaService::registrarEvento()`.

## Verification

- Run `cd api && php artisan test` to verify EMS campus services, historical director/coordinator transitions, and SP-only compliance.
