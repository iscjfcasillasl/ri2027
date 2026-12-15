# Database Migrations (`api/database/migrations`)

## Overview
Defines incremental Laravel schema migrations establishing the 5NF relational data model in Spanish, natural primary keys, catalog tables (`cat_*`), historical affiliation tracking, read-only SQL views (`vw_*` / `vista_*`), transactional stored procedures (`sp_*`), cryptographic audit triggers (`trg_*`), and Principle of Least Privilege (PoLP) database permissions for the Reto Iguana ITNN platform.

## Interface
- `[2026_01_01_000001_crear_tablas_catalogos_base.php:up]` — Creates base catalog tables (`generos`, `roles`, `subsistemas`, `estados_historial`, `estados_examen`, `estados_inscripcion`, `estados_reactivo`, `tipos_pregunta`, `tipos_premio`).
- `[2026_01_01_000002_crear_tablas_geografia_cod_post.php:up]` — Creates SEPOMEX geographic tables (`geo_estados`, `geo_municipios`, `geo_ciudades`, `geo_tipos_asentamiento`, `codigos_postales`, `asentamientos`).
- `[2026_01_01_000003_crear_tabla_planteles_medio_superior.php:up]` — Creates `planteles_medio_superior` keyed by `clave_plantel`.
- `[2026_01_01_000004_crear_tablas_identidad_personas_cuentas.php:up]` — Creates `personas`, `cuentas_acceso`, `alumnos`, `docentes`, and `directores` keyed by `curp` (`CHAR(18)`).
- `[2026_01_01_000005_crear_tablas_historico_afiliaciones.php:up]` — Creates historical affiliation tables (`historial_alumnos_plantel`, `historial_docentes_plantel`, `historial_directores_plantel`).
- `[2026_01_01_000006_crear_tablas_convocatorias_ejes_inscripciones.php:up]` — Creates `convocatorias`, `fases_convocatoria`, `ejes_conocimiento`, `asignaturas`, `inscripciones`, and `inscripciones_ejes`.
- `[2026_01_01_000007_crear_tablas_reactivos_banco.php:up]` — Creates question bank tables (`reactivos`, `opciones_respuesta`, `imagenes_justificacion`, `metricas_reactivos`).
- `[2026_01_01_000008_crear_tablas_examenes_evaluaciones.php:up]` — Creates exam tables (`examenes`, `examenes_reactivos`, `respuestas_alumnos`, `finalistas`, `premios_asignados`).
- `[2026_01_01_000009_crear_vistas_retoiguana.php:up]` — Creates views `vista_consulta_codigo_postal`, `vista_ranking_planteles`, and `vista_reactivos_criticos`.
- `[2026_01_01_000012_crear_tablas_evaluaciones_psicometricas.php:up]` — Creates psychometric and vocational RIASEC tables (`tipos_test_psicometrico`, `areas_vocacionales`, `reactivos_psicometricos`, `opciones_psicometricas`, `evaluaciones_aspirantes`, `respuestas_aspirantes_psi`).
- `[2026_01_01_000021_refactorizacion_5nf_convocatorias_planteles_y_folios.php:up]` — Creates 5NF tables (`cat_subsistemas`, `convocatoria_objetivos_especificos`, `cat_reglas_lineamientos`, `convocatoria_reglas`, `cat_tipos_actividad`, `convocatoria_cronograma`), view `vw_planteles_medio_superior_detalle`, and procedure `sp_generar_folio_inscripcion_corto`.
- `[2026_01_01_000022_crear_procedimientos_resultados_y_configuracion_plantel.php:up]` — Creates `planteles_configuracion`, views `vw_planteles_configuracion_detalle` and `vw_resultados_oficiales_evento`, and procedures `sp_publicar_resultados_eje`, `sp_ocultar_resultados_eje`, `sp_consultar_resultados_oficiales`.
- `[2026_01_01_000023_crear_plantillas_reconocimientos_documentos_y_directores.php:up]` — Creates `cat_tipos_documento_expedido`, `plantillas_reconocimientos`, `documentos_expedidos`, and `sp_expedir_documento_foliado`.
- `[2026_10_26_000060_5fn_fase1_listas_atomicas.php:up]` — Creates 5NF atomic list tables (`esquema_versiones`, `cat_modulos`, `usuario_secciones_estado`, `cat_disciplinas`, `track_disciplinas`) and procedures `sp_guardar_preferencias_usuario`, `sp_obtener_preferencias_usuario`, `sp_guardar_track_disciplinas`.
- `[2026_10_26_000064_5fn_fase3a_examenes.php:up]` — Creates 5NF exam projection tables (`plantel_oferta_ejes`, `alumno_elegibilidad_eje`, `alumno_sede_registro`, `examenes_hechos`), view `vw_examenes_asignados`, and `sp_registrar_examen_hecho`.
- `[2026_10_26_000067_5fn_fase4a_auditoria_atomica.php:up]` — Creates hash-chained audit tables (`cat_tipos_operacion_auditoria`, `auditoria_eventos_atomicos`, `auditoria_evento_campos`) and procedures `sp_registrar_evento_auditoria`, `sp_verificar_cadena_auditoria`.
- `[2026_10_26_000075_5fn_fase5b_docentes.php:up]` — Creates teacher views and stored procedures (`sp_insertar_persona_docente`, `sp_guardar_docente_plantel`, `sp_vincular_docente_convocatoria`, `sp_asignar_materias_docente`).
- `[2026_10_26_000076_5fn_fase5b_coordinador.php:up]` — Creates coordinator views and stored procedures (`sp_confirmar_inscripcion_coordinador`, `sp_guardar_periodo_coordinador`).
- `[2026_10_26_000077_5fn_fase5b_directores_inscripciones.php:up]` — Creates principal and school enrollment stored procedures (`sp_inscribir_plantel_convocatoria`, `sp_validar_participacion_plantel`, `sp_dar_de_baja_participacion_plantel`).
- `[2026_10_26_000078_5fn_fase5b_planteles_ems_controller.php:up]` — Creates EMS directory views (`vw_planteles_participantes_convocatoria`, `vw_planteles_detalle_completo`) and procedures (`sp_obtener_metricas_planteles_ems`, `sp_conmutar_participacion_plantel`, `sp_actualizar_datos_plantel_general`).
- `[2026_10_26_000079_5fn_fase5b_registro_aspirante.php:up]` — Creates aspirant registration views and procedures (`sp_guardar_aspirante_persona`, `sp_registrar_aspirante_academico_inscripcion`, `sp_asociar_eje_inscripcion`, `sp_crear_o_actualizar_cuenta_aspirante`).
- `[2026_10_26_000080_5fn_fase5b_banco_reactivos.php:up]` — Creates question bank views and procedures (`sp_actualizar_reactivo_psicometrico`, `sp_actualizar_reactivo_stem`, `sp_conmutar_estado_reactivo_stem`).
- `[2026_10_26_000083_5fn_fase5c_permisos_zero_trust.php:up]` — Provisions database user `reto_app` with `SELECT` on views and `EXECUTE` on stored procedures.
- `[2026_10_29_000090_canonicos_itnn_y_trigger_exclusion_plantel.php:up]` — Creates `historial_titularidad_cuentas`, `evaluaciones_respuestas`, school exclusion triggers (`trg_validar_exclusion_plantel_evaluador`, `trg_validar_exclusion_plantel_evaluador_update`), and `sp_sustituir_director_plantel_ems`.
- `[2026_10_29_000091_crear_mecanismo_conteo_visitas_sitio.php:up]` — Creates `estadisticas_portal`, `visitas_portal`, `vw_estadisticas_visitas`, and `sp_registrar_visita_portal`.
- `[2026_10_29_000091_maquina_estados_validacion_plantel_double_optin.php:up]` — Creates Double Opt-In school activation procedures `sp_iniciar_activacion_plantel` and `sp_confirmar_activacion_plantel`.
- `[2026_10_29_000092_normalizacion_3nf_perfil_itnn_y_cct_oficial.php:up]` — Normalizes institutional social networks and phone contacts (`cat_redes_sociales`, `cat_tipos_telefono`, `perfil_redes_sociales`, `perfil_telefonos_contacto`, `sp_guardar_red_social_plantel`, `sp_guardar_telefono_plantel`).
- `[2026_10_29_000093_procedimientos_gestion_planteles_ems_3nf_cero_json.php:up]` & `[2026_10_30_000095_corregir_sp_actualizar_plantel_ems_historial_director.php:up]` — Defines and refines `sp_activar_plantel_ems` and `sp_actualizar_plantel_ems`.

## Invariants
- Domain tables use natural string primary keys (`personas.curp`, `planteles_medio_superior.clave_plantel`, `convocatorias.codigo_convocatoria`, `inscripciones.folio_inscripcion`) without `AUTO_INCREMENT` or `ENUM` columns.
- `[2026_10_29_000090_canonicos_itnn_y_trigger_exclusion_plantel.php:trg_validar_exclusion_plantel_evaluador]` — Signals `SQLSTATE '45000'` if an evaluator attempts to grade an exam belonging to a student from the evaluator's own active school (`v_plantel_sustentante = v_plantel_evaluador`).
- `[2026_10_30_000095_corregir_sp_actualizar_plantel_ems_historial_director.php:sp_actualizar_plantel_ems]` — Preserves historical principal records in `historial_directores_plantel` by closing prior periods (`codigo_estado = 'CONC'`, `fecha_fin = CURDATE()`) instead of deleting rows.

## Side Effects
- Executes DDL (`CREATE TABLE`, `ALTER TABLE`, `CREATE OR REPLACE VIEW`, `CREATE PROCEDURE`, `CREATE TRIGGER`, `GRANT`) and catalog seed `INSERT` statements on the configured MySQL/MariaDB connection.

## Verification
- Run: `cd api && php artisan test`
