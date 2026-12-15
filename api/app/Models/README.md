# Domain & Eloquent Models

## Overview

Defines Eloquent domain models and read-only SQL view models for the Reto Iguana platform. Enforces natural string primary keys (`curp`, `clave_plantel`, `codigo_convocatoria`, `folio_inscripcion`, `folio_examen`, `clave_reactivo`), normalized Spanish catalog entities, historical campus affiliation tracking, JWT/Filament authentication contracts on `User`, and Zero-Trust write blocking on `ReadOnlyViewModel`.

## Interface

- `[ReadOnlyViewModel.php:ReadOnlyViewModel]`: Abstract base model for SQL views that blocks `create`, `save`, `update`, and `delete` with `RuntimeException`.
- `[User.php:User]`: Authenticatable account model (`cuentas_acceso`, PK `curp`) implementing `JWTSubject` and `FilamentUser` (`canAccessPanel`, `getClavePlantelAsignadaAttribute`, `esSuperAdmin`, `esDirectorItnn`, `esDirectorEms`, `esEvaluador`, `esAlumno`, `esPersonalItnn`, `getAvatarEfectivoAttribute`, `getUserInitials`).
- `[Persona.php:Persona]`, `[Alumno.php:Alumno]`, `[Docente.php:Docente]`, `[Director.php:Director]`: Core identity (`personas.curp`) and role profile models linked by 18-character `curp`, paired with historical affiliation models `[HistorialAlumnoPlantel.php:HistorialAlumnoPlantel]`, `[HistorialDocentePlantel.php:HistorialDocentePlantel]`, and `[HistorialDirectorPlantel.php:HistorialDirectorPlantel]`.
- `[PlantelMedioSuperior.php:PlantelMedioSuperior]`, `[PlantelConfiguracion.php:PlantelConfiguracion]`, `[Subsistema.php:Subsistema]`, `[CatSubsistema.php:CatSubsistema]`, `[CodigoPostal.php:CodigoPostal]`, `[Asentamiento.php:Asentamiento]`: EMS campus, subsystem, and SEPOMEX geographic catalog models.
- `[Convocatoria.php:Convocatoria]`, `[FaseConvocatoria.php:FaseConvocatoria]`, `[CronogramaConvocatoria.php:CronogramaConvocatoria]`, `[ConvocatoriaCronograma.php:ConvocatoriaCronograma]`, `[ConvocatoriaObjetivoEspecifico.php:ConvocatoriaObjetivoEspecifico]`, `[ConvocatoriaRegla.php:ConvocatoriaRegla]`, `[EstimuloConvocatoria.php:EstimuloConvocatoria]`, `[TrackConvocatoria.php:TrackConvocatoria]`, `[DetConvocatoriaComite.php:DetConvocatoriaComite]`: Olympiad convocatoria master and normalized detail models.
- `[Inscripcion.php:Inscripcion]`, `[InscripcionEje.php:InscripcionEje]`, `[Examen.php:Examen]`, `[ExamenReactivo.php:ExamenReactivo]`, `[RespuestaAlumno.php:RespuestaAlumno]`, `[Reactivo.php:Reactivo]`, `[OpcionRespuesta.php:OpcionRespuesta]`, `[MetricaReactivo.php:MetricaReactivo]`, `[Asignatura.php:Asignatura]`: Student enrollment, timed knowledge exam (`vw_examenes_asignados`), and STEM question bank models with full authorship metadata.
- `[EvaluacionAspirante.php:EvaluacionAspirante]`, `[RespuestaAspirantePsi.php:RespuestaAspirantePsi]`, `[ReactivoPsicometrico.php:ReactivoPsicometrico]`, `[OpcionPsicometrica.php:OpcionPsicometrica]`, `[AreaVocacional.php:AreaVocacional]`, `[TipoTestPsicometrico.php:TipoTestPsicometrico]`: RIASEC vocational and logical IQ psychometric evaluation models.
- `[PerfilInstitucionalItnn.php:PerfilInstitucionalItnn]`, `[IdentidadInstitucional.php:IdentidadInstitucional]`, `[MedioInstitucional.php:MedioInstitucional]`, `[PerfilColorConvocatoria.php:PerfilColorConvocatoria]`, `[AuditoriaPerfilInstitucional.php:AuditoriaPerfilInstitucional]`, `[AuditoriaPerfilUsuario.php:AuditoriaPerfilUsuario]`, `[PreferenciaUsuario.php:PreferenciaUsuario]`, `[TokenRecuperacionContrasena.php:TokenRecuperacionContrasena]`, `[DocumentoExpedido.php:DocumentoExpedido]`, `[PlantillaReconocimiento.php:PlantillaReconocimiento]`, `[Role.php:Role]`: Institutional identity, 5NF audit logs, user preferences, password recovery tokens, issued certificates, and normalized catalog models (`Cat*`).
- **[`./Vistas`](./Vistas/README.md)**: Read-only Eloquent view models (`VwConvocatoriaResumen`, `VwPlantelDetalle`, `VwPreregistroDetalle`) extending `ReadOnlyViewModel`.

## Invariants

- Domain models use natural string primary keys (`$incrementing = false`, `$keyType = 'string'`) centered on `curp` (`personas`, `cuentas_acceso`, `alumnos`, `docentes`, `directores`), `clave_plantel`, `codigo_convocatoria`, `folio_inscripcion`, and `folio_examen`.
- `[ReadOnlyViewModel.php:ReadOnlyViewModel]` forbids all direct ORM mutations (`create`, `save`, `update`, `delete`) by throwing `RuntimeException`.
- `[User.php:User::setPasswordAttribute]` hashes plaintext values with `bcrypt()` whenever `password_needs_rehash($value, PASSWORD_BCRYPT)` is true, and hides `contrasena_hash`, `mfa_secreto`, `mfa_codigo_recuperacion`, `codigo_mfa_correo`, `token_sesion_activa`, and `token_activacion` from serialization.
- `[User.php:User::canAccessPanel]` restricts the `director` Filament panel to roles `DIR_PLANT`, `ADM`, `COORD`, `DPTO_PLAN`, and `DPTO_VINC`, and the `admin` panel to `ADM`, `COORD`, `DOC_EVAL`, `DPTO_PLAN`, `DPTO_VINC`, and `DPTO_ACAD`.
- `[User.php:User::getAvatarEfectivoAttribute]` resolves user avatars in strict precedence order: uploaded personal photo (`foto_personal_url`), Google Workspace avatar (`avatar_url`), gender illustration (`genero_masculino`/`genero_femenino`), and Spanish stop-word-filtered initials (`getUserInitials`).

## Side Effects

- **Database**: Queries relational tables and read-only views (`vw_examenes_asignados`, `vw_planteles_detalle_completo`, `vw_plantel_coordinadores_coordinador`, `vw_docentes_docente`, `vw_inscripciones_aspirantes`) when resolving Eloquent relationships and campus assignment attributes `[User.php:User::getClavePlantelAsignadaAttribute]`.

## Verification

- Run `cd api && php artisan test` to verify model relationships, authentication contracts, and SP-only data access rules.
