# SQL DDL, Views, Stored Procedures & Bulk Dumps (`api/database/sql`)

## Overview
Contains raw MySQL 8.0+ / MariaDB DDL scripts, catalog consolidations, 5NF Zero-Trust views and stored procedures, cryptographic audit triggers, and generated bulk SQL ingestion scripts for EMS schools and the national SEPOMEX postal catalog.

## Interface
- `[01_modelo_retoiguana_ddl.sql:sp_generar_examen_aleatorio]` — Base relational DDL (`generos`, `roles`, `subsistemas`, `planteles`, `estados_historial`, `personas`, `cuentas_acceso`, `alumnos`, `docentes`, `directores`, `historial_*`, `ejes_conocimiento`, `asignaturas`, `convocatorias`, `inscripciones`, `reactivos`, `opciones_respuesta`, `examenes`, `examenes_reactivos`, `respuestas_alumnos`, `imagenes_justificacion`, `metricas_reactivos`, `finalistas`, `premios_asignados`), analytical views (`vista_reactivos_criticos`, `vista_ranking_planteles`), and `sp_generar_examen_aleatorio`.
- `[02_catalogos_iniciales.sql:generos]` — Initial `INSERT ... ON DUPLICATE KEY UPDATE` statements for `generos`, `roles`, `subsistemas`, `estados_historial`, `ejes_conocimiento`, `asignaturas`, `tipos_pregunta`, `estados_reactivo`, `estados_inscripcion`, and `estados_examen`.
- `[03_integracion_cod_post_vistas.sql:vista_consulta_codigo_postal]` — Creates `geo_estados`, `geo_municipios`, `geo_ciudades`, `geo_tipos_asentamiento`, `codigos_postales`, `asentamientos`, and view `vista_consulta_codigo_postal`.
- `[04_planteles_ems.sql:planteles_medio_superior]` — Generated batch `INSERT ... ON DUPLICATE KEY UPDATE` script populating `subsistemas` and 13,636 national EMS schools into `planteles_medio_superior`.
- `[05_poblacion_postal_retoiguana.sql:asentamientos]` & `[05_poblacion_postal_cod_post.sql:asentamientos]` — Generated batch SQL scripts populating 32 states, municipalities, cities, 31,869 postal codes, and 159,363 settlements with Base-36 keys `[00001 - ZZZZZ]`.
- `[consolidacion_catalogos_y_renombrado.sql:cat_subsistemas]` — Consolidates catalog tables under the `cat_*` naming standard (`cat_subsistemas`, `cat_generos`, `cat_roles`, `cat_estados_*`, `cat_tipos_*`, `cat_areas_vocacionales`, `cat_ejes_conocimiento`, `cat_estados`, `cat_municipios`, `cat_ciudades`), creates backwards-compatibility views, and defines trigger `trg_ejes_auditar_cambio_clave`.
- `[ddl_5nf_convocatorias_planteles_vistas_procedimientos.sql:sp_generar_folio_inscripcion_corto]` — Defines 5NF tables (`cat_subsistemas`, `convocatoria_objetivos_especificos`, `cat_reglas_lineamientos`, `convocatoria_reglas`, `cat_tipos_actividad`, `convocatoria_cronograma`), view `vw_planteles_medio_superior_detalle`, and procedure `sp_generar_folio_inscripcion_corto`.
- `[ddl_enterprise_zerotrust_5nf.sql:sp_registrar_participante_reto]` — Defines `bitacora_auditoria_sistema`, deterministic functions `fn_validar_curp` and `fn_generar_folio_compacto`, views `vw_convocatorias_resumen` and `vw_preregistros_detalle`, audit triggers `trg_planteles_medio_superior_au_auditoria` and `trg_personas_ad_auditoria`, and procedures `sp_registrar_participante_reto`, `sp_actualizar_plantel_medio_superior`, and `sp_consultar_preregistros`.
- `[ddl_identidad_auditoria_triggers.sql:identidad_institucional]` — Defines `identidad_institucional`, `bitacora_cambios_catalogos`, normalization triggers `trg_personas_normalizar_curp_bi` and `trg_personas_normalizar_curp_bu`, and `trg_ejes_auditar_cambio_clave`.

## Invariants
- `[01_modelo_retoiguana_ddl.sql:sp_generar_examen_aleatorio]` — Enforces school exclusion (`r.clave_plantel_autor != in_clave_plantel_alumno`), subsystem segmentation (`r.codigo_subsistema_autor = in_codigo_subsistema_alumno`), and approved item status (`r.codigo_estado = 'APRO'`).
- `[ddl_enterprise_zerotrust_5nf.sql:fn_validar_curp]` — Validates 18-character RENAPO CURP format (`^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$`) before participant registration in `sp_registrar_participante_reto`.
- `[ddl_identidad_auditoria_triggers.sql:trg_personas_normalizar_curp_bi]` — Normalizes `NEW.curp` to uppercase and `NEW.correo_electronico` to lowercase before `INSERT` and `UPDATE` on `personas`.

## Side Effects
- Executes schema creation, table renaming, view replacement, trigger registration, stored procedure compilation, and bulk data ingestion when sourced into MySQL/MariaDB.

## Verification
- Run: `cd api && php artisan test`
