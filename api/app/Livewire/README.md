# Livewire Components

## Overview

Contains stateful Livewire components driving the core student and institutional workflows of the Reto Iguana platform: account activation via cryptographic tokens, the 3-step student pre-registration wizard with SEPOMEX and EMS campus selection, the timed knowledge exam room, optional RIASEC vocational and logical IQ psychometric evaluations, public portal pages, and the read-only workspace explorer.

## Interface

- `[ActivarCuenta.php:ActivarCuenta]`: Handles account confirmation via token validation (`mount`) and password setup (`activarCuenta`).
- `[EvaluacionPsicometricaAspirante.php:EvaluacionPsicometricaAspirante]`: Orchestrates the 2-phase psychometric flow (RIASEC vocational test via `seleccionarRespuestaVocacional`/`guardarVocacional` followed by optional logical IQ test via `aceptarTestIQ`/`omitirTestIQ`/`seleccionarRespuestaIQ`/`guardarIQ`).
- `[RegistroAspirante.php:RegistroAspirante]`: Implements the 3-step student pre-registration wizard (`validarPaso1`, `validarPaso2`, `validarPaso3`, `seleccionarPlantel`, `seleccionarAsentamiento`, `toggleEje`, `registrar`, `reiniciar`).
- `[SalaExamen.php:SalaExamen]`: Drives the timed student exam interface (`mount`, `sincronizarEstado`, `seleccionarRespuesta`, `cambiarPregunta`, `preguntaAnterior`, `preguntaSiguiente`, `tiempoAgotado`, `abrirModalFinalizar`, `cerrarModalFinalizar`, `finalizarExamen`).
- **[`./Paginas`](./Paginas/README.md)**: Public portal Livewire pages (`Inicio`, `Convocatorias`, `Categorias`, `Cronograma`, `Planteles`, `Premiacion`, `Resultados`, `VerificarDocumento`, `Contacto`, `Privacidad`, `Terminos`).
- **[`./Workspace`](./Workspace/README.md)**: Read-only Livewire workspace explorer (`ExploradorWorkspace`) for source tree inspection, snapshots, and unified diffs.

## Invariants

- `[ActivarCuenta.php:ActivarCuenta::activarCuenta]` requires password confirmation and enforces institutional password complexity rules via `ActivacionCuentaService::activarCuentaConContrasena()` before redirecting to `/login`.
- `[RegistroAspirante.php:RegistroAspirante::validarPaso1]` enforces an 18-character uppercase CURP matching the official RENAPO regex, validates `id_asentamiento` and `codigo_postal` against `vw_cat_asentamientos`, and blocks duplicate enrollment in the active convocatoria (`vw_inscripciones_aspirantes`).
- `[RegistroAspirante.php:RegistroAspirante::registrar]` executes inside a `DB::transaction`, generates a deterministic folio (`RI27-XXXX`) via `RegistroParticipanteService`, registers the student and selected STEM axes through stored procedures (`sp_guardar_aspirante_persona`, `sp_registrar_aspirante_academico_inscripcion`, `sp_limpiar_ejes_inscripcion`, `sp_asociar_eje_inscripcion`, `sp_crear_o_actualizar_cuenta_aspirante`), and issues a 48-hour activation token.
- `[SalaExamen.php:SalaExamen::sincronizarEstado]` auto-grades the exam via `ExamenCronometradoService::finalizarYCalificar()` and sets `examenFinalizado = true` as soon as `segundosRestantes <= 0` or `codigo_estado === 'FINALIZADO'`.
- `[EvaluacionPsicometricaAspirante.php:EvaluacionPsicometricaAspirante::guardarVocacional]` requires every vocational item to be answered (`count($respuestasVocacionales) < count($reactivosVocacionales)` rejected) before transitioning to `INVITACION_IQ`.

## Side Effects

- **Database**: Calls stored procedures for account activation, student registration (`sp_guardar_aspirante_persona`, `sp_registrar_aspirante_academico_inscripcion`, `sp_limpiar_ejes_inscripcion`, `sp_asociar_eje_inscripcion`, `sp_crear_o_actualizar_cuenta_aspirante`), timed exam answer persistence and grading, and psychometric test scoring; queries `vw_convocatoria_activa_portal`, `vw_planteles_selector_publico`, `vw_cat_asentamientos`, `vw_inscripciones_aspirantes`, and `vw_evaluaciones_aspirantes_resumen` `[RegistroAspirante.php:RegistroAspirante::registrar]`, `[EvaluacionPsicometricaAspirante.php:EvaluacionPsicometricaAspirante::mount]`.
- **Email & Auth Session**: Sends `NotificacionPreRegistroMailable` upon registration `[RegistroAspirante.php:RegistroAspirante::registrar]`, sends `NotificacionResultadosEvaluacionMailable` upon exam or psychometric completion `[SalaExamen.php:SalaExamen::finalizarExamen]`, `[EvaluacionPsicometricaAspirante.php:EvaluacionPsicometricaAspirante::guardarIQ]`, and logs the student into the `web` guard during psychometric evaluation if not already authenticated `[EvaluacionPsicometricaAspirante.php:EvaluacionPsicometricaAspirante::mount]`.

## Verification

- Run `cd api && php artisan test` to verify Livewire registration, exam room, account activation, and psychometric flows.
