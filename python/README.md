# Psychometric Analytics & Official Certificates Service (`python`)

## Overview
Provides Python 3.11+ psychometric analysis, hierarchical finalist tie-breaking, QR-verifiable participation certificate generation, and a FastAPI microservice for the Reto Iguana ITNN platform.

## Interface
- `[analitica_psicometrica.py:AnalizadorPsicometrico]` — Psychometric engine computing item error rates, critical item flags (`UMBRAL_REACTIVO_CRITICO = 75.0`), Kelly's discrimination index (`PORCENTAJE_GRUPO_EXTREMO = 0.27`), point-biserial correlation ($r_{pbi}$), and Differential Item Functioning (DIF) across school subsystems via `calcular_metricas_reactivo` and `clasificar_discriminacion`.
- `[generador_actas_constancias.py:GeneradorActasConstancias]` — Generates HMAC-SHA256 verification tokens (`generar_token_verificacion`), Base64 PNG QR codes in institutional teal `#0F766E` (`generar_qr_base64`), finalist rulings (`dictaminar_finalistas`), and digital participation certificates (`generar_constancia_participacion`).
- `[servidor_analitica.py:app]` — FastAPI application exposing `GET /health` (`[servidor_analitica.py:health_check]`), `POST /analitica/reactivo` (`[servidor_analitica.py:calcular_metricas_reactivo]`), `POST /actas/finalistas` (`[servidor_analitica.py:generar_acta_finalistas]`), and `POST /constancias/generar` (`[servidor_analitica.py:generar_constancia]`), plus Pydantic request schemas `PeticionMetricasReactivo`, `PeticionActaFinalistas`, and `PeticionConstancia`.

## Invariants
- `[analitica_psicometrica.py:AnalizadorPsicometrico.calcular_metricas_reactivo]` — Flags an item as critical (`es_critico = True`) whenever `tasa_error >= 75.0` (`UMBRAL_REACTIVO_CRITICO`), and flags subsystem bias (`alerta_sesgo_dif = True`) when the maximum error-rate gap across subsystems is `>= 25.0` percentage points.
- `[generador_actas_constancias.py:GeneradorActasConstancias.dictaminar_finalistas]` — Enforces hierarchical academic tie-breaking ordered by `(-calificacion_obtenida, duracion_segundos, -aciertos_nivel_3)` and marks the top 3 positions (`pos <= 3`) as finalists.
- `[generador_actas_constancias.py:GeneradorActasConstancias.generar_token_verificacion]` — Signs verification payloads (`curp`, `folio`, `eje`, `ts`) with HMAC-SHA256 using `clave_secreta`.

## Side Effects
- `[servidor_analitica.py:__main__]` — Binds an HTTP server on `127.0.0.1:8005` via `uvicorn.run` when executed directly.
- `[generador_actas_constancias.py:GeneradorActasConstancias.generar_qr_base64]` — Renders QR code PNG images into an in-memory `io.BytesIO` buffer.

## Verification
- Run: `cd api && php artisan test`
