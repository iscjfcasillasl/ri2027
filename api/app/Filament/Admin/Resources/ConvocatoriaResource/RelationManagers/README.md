# ConvocatoriaResource RelationManagers

## Overview
Provides Filament `RelationManager` classes attached to `ConvocatoriaResource` to manage participating EMS campuses (`plantelesParticipantes`), committee members (`comite`), specific 5NF objectives (`objetivosEspecificos`), official rules (`convocatoriaReglas`), and schedule phases (`cronogramaRelacional`).

## Interface
- `[PlantelesParticipantesRelationManager.php:PlantelesParticipantesRelationManager]` — Manages the `plantelesParticipantes` many-to-many relationship (`[PlantelesParticipantesRelationManager.php:getRelationship]`, `[PlantelesParticipantesRelationManager.php:canViewForRecord]`, `[PlantelesParticipantesRelationManager.php:table]`) on pivot table `convocatoria_planteles_participantes` with wizard enrollment, postal settlement lookup, validation, and logical deactivation actions.
- `[ComiteRelationManager.php:ComiteRelationManager]` — Manages the `comite` relationship (`[ComiteRelationManager.php:form]`, `[ComiteRelationManager.php:table]`) for `DetConvocatoriaComite` members and their `CatCargoComite` roles.
- `[CronogramaRelationManager.php:CronogramaRelationManager]` — Manages the `cronogramaRelacional` relationship (`[CronogramaRelationManager.php:form]`, `[CronogramaRelationManager.php:table]`) for official call schedule activities and milestones.
- `[ObjetivosEspecificosRelationManager.php:ObjetivosEspecificosRelationManager]` — Manages the `objetivosEspecificos` 5NF relationship (`[ObjetivosEspecificosRelationManager.php:form]`, `[ObjetivosEspecificosRelationManager.php:table]`).
- `[ReglasRelationManager.php:ReglasRelationManager]` — Manages the `convocatoriaReglas` 5NF relationship (`[ReglasRelationManager.php:form]`, `[ReglasRelationManager.php:table]`).

## Invariants
- `[PlantelesParticipantesRelationManager.php:directorDesdeFormulario]` enforces that `curp_director` matches `/^[A-Z0-9]{18}$/` and `correo_director` is a valid non-empty email address.
- `[PlantelesParticipantesRelationManager.php:accionValidarParticipacion]` requires an authenticated user with a valid CURP (`[PlantelesParticipantesRelationManager.php:curpUsuarioActual]`) before transitioning campus participation to `CONF`.
- `[PlantelesParticipantesRelationManager.php:accionDarDeBajaParticipacion]` performs logical deactivation (`BAJA`) preserving historical records rather than physical deletion.
- `[ComiteRelationManager.php:form]` enforces an 18-character `nuevo_curp` when registering a new person (`es_nueva_persona`) and disables editing `curp` and `cve_cargo_comite` on existing records.
- `[CronogramaRelationManager.php:form]` enforces `fecha_fin` `afterOrEqual('fecha_inicio')` (`chk_cronograma_fechas`) and disables `codigo_cronograma` when `$operation === 'edit'`.

## Side Effects
- `[PlantelesParticipantesRelationManager.php:accionInscribirPlantel]` and `[PlantelesParticipantesRelationManager.php:accionEditarDatosPlantel]` invoke `InscripcionPlantelConvocatoriaService::inscribir`, `InscripcionPlantelConvocatoriaService::actualizarUbicacionPlantel`, `CatalogoPostalService`, and `DirectorPlantelService::directorVigente`, querying views `vw_planteles_medio_superior_detalle`, `vw_convocatoria_planteles_participantes`, and `vw_cat_generos`.
- `[PlantelesParticipantesRelationManager.php:enviarCorreoDirector]` sends `ActivacionDirectorPlantelMailable` via `Mail::to($correo)->send(...)` and dispatches Filament UI notifications.
- `[ComiteRelationManager.php:table]` executes stored procedures `CALL sp_guardar_aspirante_persona(...)`, `CALL sp_registrar_integrante_comite(...)`, `CALL sp_actualizar_integrante_comite(...)`, and `CALL sp_eliminar_integrante_comite(...)` inside `DB::transaction`.
- `[CronogramaRelationManager.php:table]`, `[ObjetivosEspecificosRelationManager.php:table]`, and `[ReglasRelationManager.php:table]` create, update, and delete related Eloquent records on `cronogramaRelacional`, `objetivosEspecificos`, and `convocatoriaReglas`.

## Verification
- Run: `cd api && php artisan test`
