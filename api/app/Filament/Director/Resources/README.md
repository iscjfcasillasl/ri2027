# Director Filament Resources

## Overview
Defines the Filament `Resource` classes for the Director and Campus Coordinator panel (`App\Filament\Director\Resources`), enabling campus-isolated registration of teachers by subject (`DocentePlantelResource`), director-level review and exam assignment for campus students (`InscripcionDirectorResource`), and coordinator-level identity validation and EMS control number assignment (`ValidacionAspiranteResource`).

## Interface
- `[DocentePlantelResource.php:DocentePlantelResource]` — Resource for `App\Models\Docente` (`[DocentePlantelResource.php:canViewAny]`, `[DocentePlantelResource.php:canCreate]`, `[DocentePlantelResource.php:canEdit]`, `[DocentePlantelResource.php:canDelete]`, `[DocentePlantelResource.php:convocatoriaActiva]`, `[DocentePlantelResource.php:clavePlantelDelUsuario]`, `[DocentePlantelResource.php:materiasDisponibles]`, `[DocentePlantelResource.php:materiasDelDocente]`, `[DocentePlantelResource.php:getEloquentQuery]`, `[DocentePlantelResource.php:form]`, `[DocentePlantelResource.php:table]`, `[DocentePlantelResource.php:getPages]`, `[DocentePlantelResource.php:tieneRol]`).
- `[InscripcionDirectorResource.php:InscripcionDirectorResource]` — Resource for `App\Models\Inscripcion` (`[InscripcionDirectorResource.php:getEloquentQuery]`, `[InscripcionDirectorResource.php:form]`, `[InscripcionDirectorResource.php:table]`, `[InscripcionDirectorResource.php:getPages]`).
- `[ValidacionAspiranteResource.php:ValidacionAspiranteResource]` — Resource for `App\Models\Inscripcion` reading from SQL view `vw_alumnos_coordinador_plantel as inscripciones` (`[ValidacionAspiranteResource.php:canViewAny]`, `[ValidacionAspiranteResource.php:canCreate]`, `[ValidacionAspiranteResource.php:canEdit]`, `[ValidacionAspiranteResource.php:canDelete]`, `[ValidacionAspiranteResource.php:convocatoriaActiva]`, `[ValidacionAspiranteResource.php:coordinadorVigente]`, `[ValidacionAspiranteResource.php:getEloquentQuery]`, `[ValidacionAspiranteResource.php:table]`, `[ValidacionAspiranteResource.php:getPages]`, `[ValidacionAspiranteResource.php:tieneRol]`).
- Subdirectories:
  - `DocentePlantelResource`: [./DocentePlantelResource/README.md](./DocentePlantelResource/README.md)
  - `InscripcionDirectorResource`: [./InscripcionDirectorResource/README.md](./InscripcionDirectorResource/README.md)
  - `ValidacionAspiranteResource`: [./ValidacionAspiranteResource/README.md](./ValidacionAspiranteResource/README.md)

## Invariants
- `[DocentePlantelResource.php:canViewAny]` restricts visibility to roles `['DIR_PLANT', 'DIR_EMS', 'ADM', 'SUPER_ADMIN']`; `[DocentePlantelResource.php:canCreate]` additionally requires both `convocatoriaActiva() !== null` and `clavePlantelDelUsuario() !== null`; `[DocentePlantelResource.php:canEdit]` and `[DocentePlantelResource.php:canDelete]` always return `false`.
- `[DocentePlantelResource.php:getEloquentQuery]` isolates rows via `whereExists` on `convocatoria_docentes_plantel` for the active call and the authenticated user's `clave_plantel_asignada` (returning `whereRaw('1 = 0')` if no call is active or if a non-admin user lacks a campus).
- `[InscripcionDirectorResource.php:getEloquentQuery]` filters `Inscripcion` by `$user->clave_plantel_asignada` when set, and `[InscripcionDirectorResource.php:table]` only allows `asignar_examen` when `$record->codigo_estado === 'CONF'`.
- `[ValidacionAspiranteResource.php:canViewAny]` restricts visibility to roles `['COORD', 'ADM', 'SUPER_ADMIN']`, while `[ValidacionAspiranteResource.php:canCreate]`, `[ValidacionAspiranteResource.php:canEdit]`, and `[ValidacionAspiranteResource.php:canDelete]` always return `false`.
- `[ValidacionAspiranteResource.php:getEloquentQuery]` reads exclusively from `vw_alumnos_coordinador_plantel as inscripciones` scoped to the active call and, for `COORD` users, to `coordinadorVigente()['clave_plantel']` (returning `whereRaw('1 = 0')` when no active call or active coordinator mandate exists).

## Side Effects
- `[DocentePlantelResource.php:DocentePlantelResource]` queries views `vw_convocatorias_activas`, `vw_convocatoria_asignaturas_activas`, `vw_docente_materias_asignadas`, `vw_cat_generos`, and table `convocatoria_docentes_plantel`.
- `[InscripcionDirectorResource.php:table]` mutates `Inscripcion.codigo_estado` (`'CONF'`, `'OBS'`), invokes `RegistroParticipanteService::asegurarFolioParticipante` on validation, and invokes `AsignadorExamenService::asignarExamenParaInscripcion` (defaulting to `'MATEMATICAS'` if `ejesInscritos` is empty) to assemble exams enforcing campus exclusion.
- `[ValidacionAspiranteResource.php:table]` queries `vw_convocatorias_activas`, calls `CoordinadorPlantelService::coordinadorVigente` and `CoordinadorPlantelService::validarInscripcion`, and executes `DB::statement('CALL sp_observar_inscripcion(?)', [$record->folio_inscripcion])`.

## Verification
- Run: `cd api && php artisan test`
