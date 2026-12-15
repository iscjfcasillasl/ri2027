# Application & Domain Services

## Overview

Implements the core domain and application service layer for the Reto Iguana platform: account activation and password recovery with Bcrypt history checks, single-active-session concurrency management, RFC 6238 TOTP MFA calculation, 5NF atomic audit logging, deterministic Base32 participant folio generation, timed exam assembly with strict campus exclusion and subsystem segmentation, RIASEC vocational and logical IQ psychometric evaluation scoring, SEPOMEX postal catalog lookups, ITNN institutional identity and media management, role-scoped institutional analytics, and privacy-preserving portal visit tracking.

## Interface

- `[ActivacionCuentaService.php:ActivacionCuentaService]`: Manages account activation tokens and initial password setup via `generarTokenActivacion`, `validarToken`, `activarCuentaConContrasena`, and `validarPoliticaContrasena`.
- `[AsignadorExamenService.php:AsignadorExamenService]`: Assembles randomized student exams enforcing campus exclusion and subsystem segmentation via `generarExamenParaAlumno`.
- `[AuditoriaAtomicaService.php:AuditoriaAtomicaService]`: Records 5NF master-detail audit events via `registrarEvento` and `registrarCambios`.
- `[AutenticacionSesionUnicaService.php:AutenticacionSesionUnicaService]`: Enforces single active sessions via `iniciarSesionUnica`, `esSesionActivaValida`, `cerrarSesionPorConcurrencia`, and `cerrarSesionExplicitamente`.
- `[CatalogoPostalService.php:CatalogoPostalService]`: Queries SEPOMEX settlements and postal codes via `consultarPorCodigoPostal`, `validarAsentamientoEnCp`, and `obtenerEstadisticasCobertura`.
- `[EvaluacionPsicometricaService.php:EvaluacionPsicometricaService]`: Administers and scores RIASEC vocational and logical IQ assessments via `iniciarEvaluacion`, `obtenerReactivosPorTipo`, `finalizarEvaluacionVocacional`, and `finalizarEvaluacionIQ`.
- `[ExamenCronometradoService.php:ExamenCronometradoService]`: Manages timed exam execution, answer persistence, remaining seconds calculation, and auto-grading via `iniciarExamen`, `calcularSegundosRestantes`, `obtenerReactivosExamen`, `guardarRespuesta`, and `finalizarYCalificar`.
- `[IdentidadInstitucionalService.php:IdentidadInstitucionalService]`: Resolves cached ITNN and Reto Iguana branding tokens via `obtenerIdentidad`, `obtenerITNN`, `obtenerRetoIguana`, and `limpiarCache`.
- `[IdentidadPortalService.php:IdentidadPortalService]`: Consolidates portal-wide institutional identity, active convocatoria, and visit counters via `obtenerIdentidadCompleta` and `invalidarCache`.
- `[PerfilInstitucionalService.php:PerfilInstitucionalService]`: Reads, updates, uploads media for, and audits the official ITNN institutional profile via `obtenerPerfil`, `obtenerPerfilPublico`, `guardarPerfil`, and `generarVistaPrevia`.
- `[RecuperacionContrasenaService.php:RecuperacionContrasenaService]`: Executes password reset token issuance, complexity validation, and 10-password reuse prevention via `validarContrasenaSegura`, `solicitarRecuperacion`, `validarToken`, and `restablecerContrasena`.
- `[RegistroParticipanteService.php:RegistroParticipanteService]`: Generates unambiguous deterministic Base32 participant folios (`RI27-XXXX`) via `generarFolioParticipante`, `generarFolioInscripcion`, and `asegurarFolioParticipante`.
- `[ResultadosInstitucionalesService.php:ResultadosInstitucionalesService]`: Queries role-scoped exam results, IQ/vocational profiles, evaluator rosters, and department metrics via `obtenerResultadosExamen`, `obtenerEvaluacionesIqVocacional`, `obtenerDocentesEvaluadoresPlantel`, `obtenerAlumnosInscritos`, `obtenerMetricasDepartamentoItnn`, and `obtenerCatalogoTiposUsuario`.
- `[SeguridadMfaService.php:SeguridadMfaService]`: Implements RFC 6238 TOTP secret generation, 6-digit code calculation, recovery code verification, and `otpauth://` URI building via `generarSecreto`, `generarCodigoRecuperacion`, `calcularCodigoTotp`, `verificarCodigoTotp`, `verificarCodigoRecuperacion`, and `generarUriTotp`.
- `[VisitasPortalService.php:VisitasPortalService]`: Tracks unique session portal visits with SHA-256 salted IP hashing via `registrarVisita`, `obtenerTotalVisitas`, and `obtenerEstadisticas`.
- **[`./Planteles`](./Planteles/README.md)**: Stored-procedure domain services for EMS campus coordinators, directors, teachers, and convocatoria participation (`CoordinadorPlantelService`, `DirectorPlantelService`, `DocentePlantelService`, `InscripcionPlantelConvocatoriaService`).
- **[`./Workspace`](./Workspace/README.md)**: Read-only workspace file explorer, snapshot manifest, and unified diff services (`ExploradorWorkspaceService`, `DiffService`).

## Invariants

- **Strict Campus Exclusion & Subsystem Segmentation**: `[AsignadorExamenService.php:AsignadorExamenService::generarExamenParaAlumno]` and `[ExamenCronometradoService.php:ExamenCronometradoService::iniciarExamen]` require an active student affiliation (`codigo_estado = 'ACT'`), include only `APROBADO` items matching the student's `codigo_subsistema`, and strictly exclude any question whose `clave_plantel_autor` equals the student's active `clave_plantel` (`!= $afiliacionActiva->clave_plantel` / `sp_iniciar_examen_cronometrado`).
- **Password Policy & Non-Reuse**: `[ActivacionCuentaService.php:ActivacionCuentaService::validarPoliticaContrasena]` and `[RecuperacionContrasenaService.php:RecuperacionContrasenaService::validarContrasenaSegura]` enforce a strict 8-to-14-character length with uppercase, lowercase, digit, and special character (`@$!%*?&#^._-`), and reject any password matching the current hash or the last 10 historical hashes (`sp_listar_historial_contrasenas`).
- **Deterministic Unambiguous Folios**: `[RegistroParticipanteService.php:RegistroParticipanteService::generarFolioParticipante]` requires an 18-character CURP and encodes a CRC32 hash of `"{$codigoConvocatoria}:{$curpLimpia}"` using the 32-character alphabet `23456789ABCDEFGHJKLMNPQRSTUVWXYZ` (excluding `0`, `O`, `1`, `I`).
- **5NF Atomic Auditing**: `[AuditoriaAtomicaService.php:AuditoriaAtomicaService::registrarEvento]` normalizes changed fields by ignoring pairs where `(string) $anterior === (string) $nuevo` and persists one master audit event (`sp_registrar_evento_auditoria`) plus per-field detail rows (`sp_registrar_detalle_auditoria_campo`).
- **Role-Scoped Institutional Results**: `[ResultadosInstitucionalesService.php:ResultadosInstitucionalesService::obtenerResultadosExamen]` and `[ResultadosInstitucionalesService.php:ResultadosInstitucionalesService::obtenerEvaluacionesIqVocacional]` force `clavePlantel` to `$usuario->clave_plantel_asignada` whenever the caller holds role `DIR_EMS` or `DIR_PLANT`.

## Side Effects

- **Database**: Executes stored procedures (`CALL sp_*`) for account activation, password resets, single-session token updates, 5NF audit logging, timed exam assembly/grading, psychometric test scoring, institutional profile persistence, and portal visit counting; queries read-only views (`vw_*`) for SEPOMEX lookups, institutional identity, and exam/psychometric catalogs.
- **Cache, Session & Filesystem**: Stores and invalidates institutional identity and profile keys in `Cache` (`identidad_institucional_catalogo`, `perfil_institucional_itnn_oficial_*`, `identidad_portal_completa_v1`) `[PerfilInstitucionalService.php:PerfilInstitucionalService::guardarPerfil]`, writes institutional media assets to disk `public` under `institucional/{clavePlantel}` `[PerfilInstitucionalService.php:PerfilInstitucionalService::procesarArchivos]`, and mutates Laravel session keys (`token_sesion_activa`, `retoiguana_visita_registrada`) `[AutenticacionSesionUnicaService.php:AutenticacionSesionUnicaService::iniciarSesionUnica]`, `[VisitasPortalService.php:VisitasPortalService::registrarVisita]`.
- **Email**: Sends `NotificacionRecuperacionMailable` on password reset requests `[RecuperacionContrasenaService.php:RecuperacionContrasenaService::solicitarRecuperacion]`.

## Verification

- Run `cd api && php artisan test` to verify campus exclusion, subsystem segmentation, password policy, TOTP MFA, 5NF auditing, and SP-only compliance.
