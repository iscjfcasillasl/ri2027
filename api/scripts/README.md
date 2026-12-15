# Database Ingestion Scripts (`api/scripts`)

## Overview
Provides Python CLI utilities for extracting official EMS (Educación Media Superior) school catalogs from PDF documents and national postal codes from SEPOMEX files, generating batch SQL scripts and ingesting normalized records into MySQL (`reto_iguanas` and `cod_post`).

## Interface
- `[importar_planteles_ems.py:normalizar_texto]` — Strips accents and special characters for normalized geographic comparisons.
- `[importar_planteles_ems.py:cargar_cache_postal_nacional]` — Queries `reto_iguanas` (`codigos_postales`, `asentamientos`, `geo_municipios`) to build an in-memory `(id_estado, municipio) -> cp_oficial` lookup dictionary.
- `[importar_planteles_ems.py:buscar_codigo_postal]` — Resolves a 5-digit postal code for a given municipality, locality, and state using `CODIGOS_POSTALES_NAYARIT`, SEPOMEX cache, or state defaults (`CODIGOS_POSTALES_ESTADOS`).
- `[importar_planteles_ems.py:extraer_planteles_pdf]` — Parses `docs/Catalogo_Escuelas_MediaSuperior.pdf` via PyMuPDF (`fitz`) to extract CCTs, schools, and subsystems.
- `[importar_planteles_ems.py:generar_sql]` — Generates batch `INSERT ... ON DUPLICATE KEY UPDATE` SQL statements for `subsistemas` and `planteles_medio_superior`.
- `[importar_planteles_ems.py:ejecutar_en_mysql]` — Executes the generated SQL file (`api/database/sql/04_planteles_ems.sql`) against MySQL `reto_iguanas`.
- `[importar_planteles_ems.py:main]` — CLI entrypoint accepting `--ambito`, `--estado`, `--pdf`, and `--sql-only`.
- `[poblar_catalogo_postal_nacional.py:int_to_base36]` — Converts sequential integers into 5-character uppercase Base-36 natural keys (`00001` to `ZZZZZ`) for `id_asentamiento`.
- `[poblar_catalogo_postal_nacional.py:cargar_catalogos_existentes]` — Loads existing geographic catalog primary keys from MySQL (`geo_estados`, `geo_municipios`, `geo_ciudades`, `geo_tipos_asentamiento`, `codigos_postales`).
- `[poblar_catalogo_postal_nacional.py:iterar_filas_catalogo]` — Streams SEPOMEX records from `CPdescarga.txt` or `CPdescarga.xls`.
- `[poblar_catalogo_postal_nacional.py:extraer_y_mapear_datos]` — Maps SEPOMEX rows to normalized natural keys without `AUTO_INCREMENT`.
- `[poblar_catalogo_postal_nacional.py:generar_archivo_sql]` — Writes batch SQL dump files (`05_poblacion_postal_reto_iguanas.sql`, `05_poblacion_postal_cod_post.sql`).
- `[poblar_catalogo_postal_nacional.py:recrear_vistas]` — Recreates `vista_consulta_codigo_postal` (and `vista_sepomex` in `cod_post`) with `utf8mb4_unicode_ci` collation.
- `[poblar_catalogo_postal_nacional.py:main]` — CLI entrypoint accepting `--archivo`, `--db`, and `--limite`.

## Invariants
- `[poblar_catalogo_postal_nacional.py:extraer_y_mapear_datos]` — Preserves natural string primary keys (`id_estado` and `id_tipo_asenta` as `VARCHAR(2)`; `id_municipio`, `id_ciudad`, `id_cp`, `cp_oficial`, and `id_asentamiento` as `VARCHAR(5)` Base-36 `[00001 - ZZZZZ]`).
- `[importar_planteles_ems.py:extraer_planteles_pdf]` — Validates CCT identifiers against regex `^[0-9]{2}[A-Z0-9]{8}$` and normalizes subsystem codes via `INFO_SUBSISTEMAS`.

## Side Effects
- Reads `docs/Catalogo_Escuelas_MediaSuperior.pdf` and `docs/CPdescargatxt/CPdescarga.txt` (or `.xls`) from disk.
- Writes SQL dump files to `api/database/sql/04_planteles_ems.sql` and `api/database/sql/05_poblacion_postal_*.sql`.
- Invokes `C:\xampp\mysql\bin\mysql.exe` via `subprocess.run` to mutate tables (`subsistemas`, `planteles_medio_superior`, `geo_estados`, `geo_municipios`, `geo_ciudades`, `geo_tipos_asentamiento`, `codigos_postales`, `asentamientos`) and views (`vista_consulta_codigo_postal`, `vista_sepomex`) in MySQL (`reto_iguanas` and `cod_post`).

## Verification
- Run: `cd api && php artisan test`
