# HTTP Controllers

## Overview

Implements the HTTP and JSON API transport layer for the Reto Iguana platform, handling authentication (JWT, web session, and Google OAuth with email MFA), password recovery, RBAC administration, EMS campus activation and Double Opt-In workflows, stem and psychometric question banks, timed exam execution, evaluator grading, user preferences, and institutional reporting/exports.

## Interface

- `[Controller.php:Controller]`: Abstract base controller class for all HTTP controllers.
- `[AdminController.php:AdminController]`: Provides administrative endpoints `stats`, `ranking`, `crearEvento`, `listarEventos`, `actualizarEvento`, `eliminarEvento`, `crearPregunta`, `listarPreguntas`, `actualizarPregunta`, `eliminarPregunta`, `listarUsuarios`, `listarCategorias`, `listarExamenes`, `crearUsuario`, `actualizarUsuario`, `eliminarUsuario`, `reenviarCredenciales`, `listarRoles`, `generarReconocimiento`, `enviarReconocimientoEmail`, `verificarParticipante`, `generarReconocimientoEvaluador`, and `enviarReconocimientoEvaluadorEmail`.
- `[AuthController.php:AuthController]`: Provides JWT API authentication endpoints `registro`, `login`, `logout`, and `perfil`.
- `[BancoReactivosController.php:BancoReactivosController]`: Manages STEM and psychometric question bank views and updates via `index`, `actualizar`, and `conmutarEstado`.
- `[CoordinadorPlantelController.php:CoordinadorPlantelController]`: Manages campus coordinator appointments via `listar`, `designar`, and `concluir`.
- `[EvaluatorController.php:EvaluatorController]`: Provides evaluator grading and verification endpoints `examenes`, `verRespuestas`, `calificar`, `finalizarVerificacion`, `reabrirVerificacion`, `reabrirExamen`, `listarAlumnos`, and `reenviarCredenciales`.
- `[ExamController.php:ExamController]`: Handles student exam session endpoints `iniciar`, `guardarRespuesta`, `subirJustificacion`, `eliminarJustificacion`, `enviar`, and `estado`.
- `[LoginWebController.php:LoginWebController]`: Manages web session login and Google OAuth + email MFA endpoints `mostrarLogin`, `procesarLogin`, `redirectGoogle`, `callbackGoogle`, `loginGoogle`, `reenviarMfaGoogle`, `verificarMfaGoogle`, and `logout`.
- `[PerfilInstitucionalController.php:PerfilInstitucionalController]`: Manages ITNN institutional identity and color palettes via `formulario`, `obtener`, `obtenerPublico`, `guardar`, `vistaPrevia`, `guardarPaleta`, and `obtenerPaletaActiva`.
- `[PlantelesEmsController.php:PlantelesEmsController]`: Manages EMS campuses, Double Opt-In activation, and SEPOMEX location lookups via `index`, `disponibles`, `inscribirParticipante`, `quitarParticipante`, `validarParticipante`, `confirmarActivacionPlantel`, `confirmarActivacionPlantelApi`, `consultarCodigoPostal`, `datos`, `obtener`, `conmutarParticipacion`, `inscribirConvocatoria`, `guardar`, `guardarLogotipoSubsistema`, `activarPlantelV1`, `actualizarPlantelV1`, `buscarUbicacionesV1`, `obtenerEstadosNacionalesV1`, `obtenerMunicipiosNacionalesV1`, and `obtenerAsentamientosNacionalesV1`.
- `[PreferenciaUsuarioController.php:PreferenciaUsuarioController]`: Manages user theme, sidebar, and avatar preferences via `obtener`, `guardar`, `subirAvatar`, `eliminarAvatar`, and `cargarModulo`.
- `[PreRegistroExportController.php:PreRegistroExportController]`: Exports pre-registration rosters in CSV (`exportarExcel`) and DomPDF (`exportarPdf`) formats.
- `[RbacApiController.php:RbacApiController]`: Exposes role-scoped API actions `actualizarMiPerfil`, `sustituirDirectorPlantel`, `dictaminarInscripcion`, and `consultarResultadosPublicos`.
- `[RecuperacionContrasenaController.php:RecuperacionContrasenaController]`: Handles password reset flows via `mostrarFormularioSolicitud`, `procesarSolicitud`, `mostrarFormularioRestablecer`, and `procesarRestablecer`.
- `[ResultadosInstitucionalesController.php:ResultadosInstitucionalesController]`: Serves role-scoped institutional analytics and student validation via `obtenerResultados`, `obtenerIqVocacional`, `obtenerDocentesEvaluadores`, `obtenerAlumnos`, `obtenerTiposUsuario`, `obtenerMetricasDepartamento`, `simularPerfil`, `validarInscripcionAlumno`, `actualizarAlumno`, and `obtenerAlumnosCoordinador`.

## Invariants

- CURP inputs across registration, user creation, director replacement, and coordinator designation must be exactly 18 uppercase alphanumeric characters (`size:18`) `[AuthController.php:AuthController::registro]`, `[CoordinadorPlantelController.php:CoordinadorPlantelController::designar]`, `[RbacApiController.php:RbacApiController::sustituirDirectorPlantel]`.
- Question bank edits and status toggles are restricted to roles `SUPER_ADMIN`, `ADM`, `DPTO_ACAD`, and `SUB_ACAD`; read-only access is additionally granted to `DIR_ITNN` and `DOC_EVAL` `[BancoReactivosController.php:BancoReactivosController::usuarioPuedeEditarBanco]`.
- In evaluator grading, an answer marked incorrect (`!$isAnswerCorrect`) cannot be assigned a maximum score of `10` (`422 Unprocessable Entity`) `[EvaluatorController.php:EvaluatorController::calificar]`.
- Traditional password login completes immediately in a single step without MFA, whereas Google OAuth login requires an institutional domain (`nortenayarit.tecnm.mx` or `tecnm.mx`) and a 6-digit email MFA verification code valid for 10 minutes `[LoginWebController.php:LoginWebController::procesarLogin]`, `[LoginWebController.php:LoginWebController::callbackGoogle]`.
- Removing a participating campus deletes its participation record if zero students are enrolled, or transitions it to `BAJA` while preserving historical records if students are already registered `[PlantelesEmsController.php:PlantelesEmsController::quitarParticipante]`.
- Campus-scoped roles (`DIR_PLANT`, `DIR_EMS`) are restricted to their assigned `clave_plantel_asignada` when managing coordinators, exporting pre-registrations, or validating students `[CoordinadorPlantelController.php:CoordinadorPlantelController::verificarAlcancePlantel]`, `[PreRegistroExportController.php:PreRegistroExportController::resolverFiltroPlantel]`.

## Side Effects

- **Database**: Executes stored procedures (`CALL sp_*`) and queries read-only views (`vw_*`) for event management, question bank updates, exam attempts, campus participation, user preferences, and 5NF atomic auditing (`AuditoriaAtomicaService`) `[BancoReactivosController.php:BancoReactivosController::actualizar]`, `[PlantelesEmsController.php:PlantelesEmsController::inscribirParticipante]`, `[PreferenciaUsuarioController.php:PreferenciaUsuarioController::guardar]`.
- **Filesystem**: Writes and deletes student exam justification images in `storage/app/public/justificaciones/{examId}` `[ExamController.php:ExamController::subirJustificacion]`, subsystem logos in `public/img/subsistemas` `[PlantelesEmsController.php:PlantelesEmsController::guardarLogotipoSubsistema]`, and user avatars in `public/storage/avatares` and `storage/app/public/avatares` `[PreferenciaUsuarioController.php:PreferenciaUsuarioController::subirAvatar]`.
- **Email & External I/O**: Dispatches `CredencialesAlumno` `[AuthController.php:AuthController::registro]`, `NotificacionCodigoMfaMailable` `[LoginWebController.php:LoginWebController::callbackGoogle]`, `ActivacionDirectorPlantelMailable` `[PlantelesEmsController.php:PlantelesEmsController::inscribirParticipante]`, and PDF recognition emails `[AdminController.php:AdminController::enviarReconocimientoEmail]`; performs Google OAuth HTTP exchanges via Laravel Socialite `[LoginWebController.php:LoginWebController::callbackGoogle]`.

## Verification

- Run `cd api && php artisan test` to verify HTTP controller endpoints, RBAC constraints, and SP-only baseline compliance.
