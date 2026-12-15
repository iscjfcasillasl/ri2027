# Email Views (`api/resources/views/emails`)

## Overview
Transactional HTML email templates rendered by Laravel `Mailable` classes in `app/Mail/` for plantel director activation, temporary credential delivery, MFA verification codes, student pre-registration receipts, evaluation score reports, and password recovery.

## Responsibility
- Render inline-styled, email-client-compatible HTML layouts with embedded institutional logos (`$message->embed` with Base64/asset fallback).
- Display security expiration notices, one-time tokens, and QR verification links for Reto Iguana 2027 participants and authorities.

## Interface
- `activacion_director_plantel.blade.php`: Plantel confirmation and director account activation email displaying `$nombreDirector`, `$nombrePlantel`, `$clavePlantel`, `$curp`, and 48-hour `$enlaceActivacion` (`ActivacionDirectorPlantelMail`) `[activacion_director_plantel.blade.php:$enlaceActivacion]`.
- `credenciales.blade.php`: Temporary credential delivery email displaying `$nombreAlumno`, `$correo`, and `$passwordPlano` (`CredencialesMail`) `[credenciales.blade.php:$passwordPlano]`.
- `notificacion_codigo_mfa.blade.php`: 6-digit single-use MFA verification code email (`$codigoMfa`, `$minutosVigencia`, `$curp`) for Google Workspace institutional login (`NotificacionCodigoMfaMail`) `[notificacion_codigo_mfa.blade.php:$codigoMfa]`.
- `notificacion_pre_registro.blade.php`: Official student pre-registration receipt displaying `$folioInscripcion`, `$curp`, `$plantelNombre`, `$estadoInscripcion`, and QR verification image (`NotificacionPreRegistroMail`) `[notificacion_pre_registro.blade.php:$folioInscripcion]`.
- `notificacion_resultados_evaluacion.blade.php`: Evaluation report email adapting layout to `$tipoEvaluacion` (`CONOCIMIENTOS`, `VOCACIONAL_RIASEC`, `IQ_LOGICO`) with `$folioReferencia` and `$detallesResultados` (`NotificacionResultadosEvaluacionMail`) `[notificacion_resultados_evaluacion.blade.php:$tipoEvaluacion]`.
- `recuperacion_contrasena.blade.php`: Password reset email with 120-minute `$enlaceRecuperacion` and `$curp` reference (`RecuperacionContrasenaMail`) `[recuperacion_contrasena.blade.php:$enlaceRecuperacion]`.

## Key Invariants & Rules
- **Logo Embedding Fallback**: Templates check `isset($message) && method_exists($message, 'embed')` before embedding `public/images/logos/logo_itnn.png` or `logo-reto-iguana.png`, falling back to `data:image/png;base64` or `asset()` so previews and queued mails render without error `[notificacion_codigo_mfa.blade.php:$logoSrc]`, `[notificacion_pre_registro.blade.php:$logoItnnSrc]`.
- **Strict Token Expiration Notices**: Activation links state a 48-hour validity window, password recovery links state `$minutosVigencia` (2 hours), and MFA codes state single-use `$minutosVigencia` expiration `[activacion_director_plantel.blade.php:$enlaceActivacion]`, `[recuperacion_contrasena.blade.php:$minutosVigencia]`, `[notificacion_codigo_mfa.blade.php:$minutosVigencia]`.

## Side Effects & I/O
- Reads local image files from `public_path('images/logos/...')` and `public_path('img/...')` during template rendering for CID attachment or Base64 encoding `[notificacion_pre_registro.blade.php:$logoItnnPath]`, `[credenciales.blade.php:embed]`.
