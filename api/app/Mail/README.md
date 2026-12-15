# Mailables

## Overview

Defines Laravel Mailable classes for institutional email notifications across the Reto Iguana lifecycle: Double Opt-In EMS campus director activation, student credentials delivery, 6-digit email MFA verification, pre-registration confirmation with QR verification links, password recovery tokens, and evaluation results (STEM knowledge, RIASEC vocational, and logical IQ).

## Interface

- `[ActivacionDirectorPlantelMailable.php:ActivacionDirectorPlantelMailable]`: Queued mailable (`ShouldQueue`) rendering `emails.activacion_director_plantel` with a 48-hour Double Opt-In confirmation link for EMS campus directors.
- `[CredencialesAlumno.php:CredencialesAlumno]`: Synchronous mailable rendering `emails.credenciales` with initial login credentials for registered students.
- `[NotificacionCodigoMfaMailable.php:NotificacionCodigoMfaMailable]`: Queued mailable (`ShouldQueue`) rendering `emails.notificacion_codigo_mfa` with a 6-digit MFA verification code and expiration window.
- `[NotificacionPreRegistroMailable.php:NotificacionPreRegistroMailable]`: Queued mailable (`ShouldQueue`) rendering `emails.notificacion_pre_registro` with student folio, selected STEM axes, activation link, and QR verification URL.
- `[NotificacionRecuperacionMailable.php:NotificacionRecuperacionMailable]`: Queued mailable (`ShouldQueue`) rendering `emails.recuperacion_contrasena` with a 120-minute password reset link.
- `[NotificacionResultadosEvaluacionMailable.php:NotificacionResultadosEvaluacionMailable]`: Queued mailable (`ShouldQueue`) rendering `emails.notificacion_resultados_evaluacion` with knowledge exam scores, RIASEC vocational profiles, or logical IQ results.

## Invariants

- `[NotificacionPreRegistroMailable.php:NotificacionPreRegistroMailable::__construct]` automatically generates a QR image URL (`api.qrserver.com`) pointing to `/verificar-documento/{folioInscripcion}` whenever `codigoQrUrl` is empty.
- `[NotificacionResultadosEvaluacionMailable.php:NotificacionResultadosEvaluacionMailable::envelope]` selects the email subject dynamically based on `tipoEvaluacion` (`CONOCIMIENTOS`, `VOCACIONAL_RIASEC`, or `IQ_LOGICO`) and includes `folioEvaluacion`.
- Five institutional mailables (`ActivacionDirectorPlantelMailable`, `NotificacionCodigoMfaMailable`, `NotificacionPreRegistroMailable`, `NotificacionRecuperacionMailable`, `NotificacionResultadosEvaluacionMailable`) implement `ShouldQueue` for asynchronous delivery.

## Side Effects

- **Queue & SMTP**: Serializes public constructor properties onto the Laravel queue (`ShouldQueue`) and renders Blade email templates under `resources/views/emails/` for SMTP dispatch.

## Verification

- Run `cd api && php artisan test` to verify mailable construction, envelope subjects, and queued dispatch assertions.
