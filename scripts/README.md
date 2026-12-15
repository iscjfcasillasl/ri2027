# Operational & Media Utility Scripts (`scripts`)

## Overview
Contains standalone Python operational scripts for analyzing and synchronizing EMS school records from official PDF catalogs into MySQL, rendering the official Reto Iguana 2027 promotional banner, and monitoring MySQL/Redis telemetry during exam sessions.

## Interface
- `[actualizar_planteles_desde_pdf.py:normalizar_texto]` — Normalizes locality, municipality, and state names for geographic matching.
- `[actualizar_planteles_desde_pdf.py:main]` — Extracts EMS schools from `docs/Catalogo_Escuelas_MediaSuperior.pdf`, matches localities against `vista_consulta_codigo_postal` in `reto_iguanas`, and batch-updates `planteles_medio_superior`.
- `[analizar_catalogo_pdf.py:main]` — Scans `docs/Catalogo_Escuelas_MediaSuperior.pdf` tables via PyMuPDF (`fitz`) and reports total school count and maximum string lengths for `nombre` and `localidad`.
- `[generar_banner_convocatoria.py:create_banner]` — Synthesizes the 2200x700 RGBA official call-for-entries banner using Pillow (`PIL`) with institutional ITNN colors and saves it to `api/public/img/banner_convocatoria_reto_iguana_2027.png` and `docs/banner_convocatoria_reto_iguana_2027.png`.
- `[monitoreo_recursos_jornada.py:obtener_metricas_mysql]` — Queries MySQL global status (`Threads_connected`, `Threads_running`, `Questions`, `Uptime`, `Max_used_connections`) via `php api/artisan tinker`.
- `[monitoreo_recursos_jornada.py:verificar_redis]` — Probes TCP connectivity to Redis at `127.0.0.1:6379`.
- `[monitoreo_recursos_jornada.py:reporte_telemetria]` — Prints a consolidated database and cache telemetry report to stdout.

## Invariants
- `[actualizar_planteles_desde_pdf.py:main]` — Deduplicates extracted schools by `cct`, truncates `nombre` to 350 chars, `localidad` to 255 chars, `municipio` to 150 chars, and `entidad` to 50 chars, and preserves existing `codigo_postal` and `id_asentamiento` via `COALESCE` when no geographic match is found.

## Side Effects
- `[actualizar_planteles_desde_pdf.py:main]` — Connects to MySQL (`127.0.0.1`, database `reto_iguanas`) via `pymysql` and executes batch `UPDATE planteles_medio_superior` transactions.
- `[generar_banner_convocatoria.py:create_banner]` — Reads `docs/Reto Iguana_ Descubre tu talento.png` and writes PNG files to `api/public/img/banner_convocatoria_reto_iguana_2027.png` and `docs/banner_convocatoria_reto_iguana_2027.png`.
- `[monitoreo_recursos_jornada.py:obtener_metricas_mysql]` — Spawns a `php api/artisan tinker` subprocess and opens a TCP socket to `127.0.0.1:6379` (`[monitoreo_recursos_jornada.py:verificar_redis]`).

## Verification
- Run: `cd api && php artisan test`
