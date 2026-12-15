# Mapa Vivo del Esquema de Base de Datos (`reto_iguanas_v2` — Sin `mysqldump`)

> **Regla:** Actualizar solo los deltas afectados al cierre de cada tarea con etiqueta `[YYYY-MM-DD | SPEC-XXX]`.
> **Línea Base Auditada:** `[2026-12-08 | PLAN-000]` vía `INFORMATION_SCHEMA` (solo lectura).
> **Motor Activo Local vs. Producción:** Local XAMPP `10.4.32-MariaDB` (`utf8mb4_unicode_ci`, InnoDB) · Objetivo producción: **MySQL 8.0+**.
> **Métricas Reales del Esquema:** **232 tablas base** · **247 vistas** · **273 procedimientos (`sp_*`)** · **2 funciones (`fn_*`)** · **20 triggers (`trg_*`)** · **305 llaves foráneas (FK)**. *(Delta `[2026-12-08 | SPEC-002]`: +1 SP `sp_doc_guardar_qr_portal_config`, +4 permisos `document_templates.*`, tipo/plantilla `VERIFICADOR_OFICIAL`).*

---

## 0. Auditoría de Candados Arquitectónicos (`01-arquitectura-reto-iguana.md` & `02-mision-instinto-bd-y-ux.md`)

| Candado | Estado Real | Evidencia Exacta en `INFORMATION_SCHEMA` |
| :--- | :---: | :--- |
| **Cero `ENUM` / `SET`** | **CUMPLE (100%)** | `0` columnas `ENUM`/`SET`. Estados y listas normalizados en **79 catálogos `cat_*`**. |
| **Cero tablas sin PK** | **CUMPLE (100%)** | `0` tablas sin PK (`232/232` tablas base tienen `PRIMARY KEY`). |
| **Cero `AUTO_INCREMENT` en negocio** | **CUMPLE EN NEGOCIO (3 excepciones Laravel)** | `0` en las 229 tablas de dominio. Solo `migrations.id`, `jobs.id` y `failed_jobs.id` (infraestructura Laravel) tienen `AUTO_INCREMENT`. |
| **Dominio 100% en Español** | **PARCIAL (1 tabla de negocio + 7 Laravel + 6 vistas/SP legacy)** | Infraestructura: `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `sessions`. Negocio en inglés: tabla `notification_outbox` (`vw_notification_outbox`), vistas alias legacy (`institution_media`, `institution_profiles`, `institution_profile_audits`, `user_preferences`) y SPs legacy (`sp_get_institution_profile`, `sp_get_public_institution_profile`, `sp_log_institution_audit`, `sp_save_institution_media`, `sp_upsert_institution_profile`). |
| **Política estricta de `JSON`** | **PARCIAL (16 cols: 11 válidas, 3 Laravel, 2 a revisar)** | **Válidas (plantillas/pantalla):** `doc_plantillas.{schema_json, global_style_json}`, `doc_plantillas_versiones.{schema_json, logos_snapshot_json}`, `plantillas_reconocimientos.diseno_documento_json`, `cat_campos_dinamicos.estilo_sugerido_json`, `doc_qr_portal_config.config_extra_json`, `pub_plantillas_combo.config_combo_json`, `pub_publicaciones.content_schema_json`. **Snapshots/Outbox a vigilar:** `doc_emisiones_reconocimientos.datos_hidratados_json`, `doc_actas_rectificacion.detalle_cambios_json`, `notification_outbox.payload_json`, `perfil_evento.payload_dato` (`varchar(255)`). **Laravel:** `jobs.payload`, `failed_jobs.payload`, `sessions.payload`. |
| **Misión Instinto (`mi_l1_*` / `mi_l2_*`)** | **BRECHA ESTRUCTURAL** | `0` tablas con prefijo `mi_l1_*` o `mi_l2_*`. El módulo actual opera sobre 23 tablas sin prefijo de línea (`mision_*`, `perfil_*`, `alumno_*_n4/n5/ronda`, `cat_microjuegos_mision`, `microjuego_catalogo`, `reactivos_psicometricos`, `evaluaciones_aspirantes`) y carece de las columnas `clave_plantel_historico`, `codigo_subsistema_historico`, `clave_generacion_escolar` en sesiones de juego. |
| **Cascadas FK y Triggers** | **PARCIAL** | `305` FKs: `248` con `ON UPDATE CASCADE` (`57` sin cascada de update); `210` `RESTRICT/NO ACTION`, `71` `ON DELETE CASCADE`, `24` `SET NULL`. Tablas puente sin FK física: `usuario_planteles` (54 filas, `FKs=0`), `noticias_reacciones` (`FKs=0`), `plantel_ventana_eje` (`FKs=0`). |
| **Transacciones en `sp_*`** | **ALERTA CQRS** | `24 / 272` SPs declaran `START TRANSACTION` interno (marcados `[TX]` abajo). Prohibido envolverlos en `DB::transaction()` desde Laravel. |

> **Evaluación Agente `06` (SQLite lateral):** Al compactarse por dominio en <280 líneas, `01_MAPA_ESQUEMA_BD.md` se mantiene por debajo del umbral de 400 líneas; **no** se requiere base SQLite lateral en Fase 0.

---

## 1. Tablas Base (153 de Dominio/Infra) y Catálogos (`79 cat_*`) — Total: 232

### 1.1 Identidad Central, Perfiles Históricos y RBAC+ABAC (26 tablas)
| Tabla(s) | Clave Primaria (PK) | Relaciones / Notas Críticas (`[2026-12-08 | PLAN-000]`) |
| :--- | :--- | :--- |
| `personas` (124) | `curp:char(18)` | Raíz de identidad; FKs a género/estado; normalizada por `trg_personas_normalizar_curp_bi/bu` y auditada en borrado por `trg_personas_ad_auditoria`. |
| `cuentas_acceso` (96) | `curp:char(18)` | FK -> `personas.curp`, `cat_roles`; protegida por `trg_cuentas_acceso_proteger_canonicos_del`. |
| `alumnos` (30), `docentes` (13), `directores` (53) | `curp:char(18)` | Perfiles únicos 1:1 con `personas.curp` (cero duplicidad por CURP). |
| `historial_alumnos_plantel` (46), `historial_docentes_plantel` (12), `historial_directores_plantel` (62) | `(curp, clave_plantel, fecha_inicio)` | Preservación histórica 5FN de traslados y cargos EMS (3 FKs cada una). |
| `historial_directores_itnn` (4) | `(clave_plantel, curp_director, fecha_inicio)` | Histórico directivo ITNN. |
| `historial_contrasenas` (103), `tokens_recuperacion_contrasena` (958), `historial_titularidad_cuentas` (0) | `id_historial:char(36)` / `id_token:varchar(64)` / `folio_movimiento:varchar(35)` | Seguridad de credenciales y rotación de titularidad institucional. |
| `preferencias_usuario` (12), `usuario_firma_autografa` (3) | `curp:char(18)` / `codigo_firma:varchar(50)` | Tema visual, accesibilidad y firma autógrafa digitalizada. |
| `rol_permisos` (299), `perfil_roles` (10), `usuario_roles` (59), `usuario_perfiles` (21), `usuario_ejes` (11), `usuario_secciones_estado` (2) | Compuestas naturales `(codigo_rol, codigo_permiso)`, `(curp, ...)` | Matriz RBAC+ABAC activa (26 roles × 46 permisos). |
| `usuario_planteles` (54) | `(curp:char(18), clave_plantel:varchar(30))` | **Brecha FK:** `FKs=0` declaradas físicamente; requiere FK hacia `personas` y `planteles_medio_superior`. |
| `auditoria_eventos_atomicos` (1924), `auditoria_evento_campos` (2321), `auditoria_forense_corridas` (1), `auditoria_perfil_institucional` (958), `auditoria_perfil_usuario` (192), `bitacora_auditoria_rbac` (462), `bitacora_auditoria_sistema` (1705) | `id_evento:char(36)` / `id:char(26)` / `folio_*:varchar(36..40)` | Bitácoras inmutables protegidas por 4 triggers `BEFORE UPDATE/DELETE` (`SIGNAL SQLSTATE '45000'`). |

### 1.2 Planteles EMS, Territorio SEPOMEX e Identidad ITNN (16 tablas)
| Tabla(s) | Clave Primaria (PK) | Relaciones / Notas Críticas |
| :--- | :--- | :--- |
| `planteles_medio_superior` (13,558) | `clave_plantel:varchar(30)` | Catálogo nacional/estatal EMS (3 FKs, 7 índices); auditada por `trg_planteles_medio_superior_au_auditoria`. |
| `planteles_configuracion` (49), `plantel_coordinadores` (5), `plantel_oferta_ejes` (59), `plantel_ventana_eje` (1) | `clave_plantel` / compuestas / `codigo_ventana_eje` | Configuración local EMS, coordinadores históricos y ventanas por eje (`plantel_ventana_eje` tiene `FKs=0`). |
| `codigos_postales` (31,376), `asentamientos` (157,734) | `codigo_postal:varchar(5)` / `(id_asentamiento, codigo_postal)` | Motor SEPOMEX completo ligado a `cat_estados` (32), `cat_municipios` (2,478), `cat_ciudades` (658), `cat_tipos_asentamiento` (24). |
| `identidad_institucional` (2), `perfil_institucional_itnn` (1), `perfil_institucional_actores` (2), `perfil_redes_sociales` (4), `perfil_telefonos_contacto` (4), `institucional_recursos_graficos` (10), `medios_institucionales` (335) | `codigo_institucion` / `clave_plantel:char(10)` / compuestas / `id_medio:char(36)` | Gobernanza institucional ITNN, logotipos versionados y activos multimedia. |
| `estadisticas_portal` (17), `visitas_portal` (3,516), `seguimiento_egresados` (0), `sandbox_registros_temporales` (0), `esquema_versiones` (20) | Claves naturales `varchar(20..50)` | Telemetría del portal, seguimiento longitudinal y control de versiones DDL. |

### 1.3 Convocatorias, Inscripciones Multicategoría y Reprogramaciones (31 tablas)
| Tabla(s) | Clave Primaria (PK) | Relaciones / Notas Críticas |
| :--- | :--- | :--- |
| `convocatorias` (2), `fases_convocatoria` (4), `convocatoria_ejes` (10), `convocatoria_planteles_participantes` (35), `convocatoria_docentes_plantel` (4), `docente_materias` (0), `det_convocatoria_comite` (0) | `codigo_convocatoria:varchar(20)` y compuestas naturales | Núcleo de convocatoria anual Reto Iguana y acreditación por plantel/docente/comité. |
| `convocatoria_seccion` (17), `convocatoria_bloque` (17), `convocatoria_bloque_lista_item` (0), `convocatoria_bloque_tabla_fila` (0), `convocatoria_bloque_tabla_celda` (0), `perfiles_color_convocatoria` (2) | `codigo_seccion`, `codigo_bloque`, `codigo_item`, `codigo_fila`, `codigo_celda`, `codigo_perfil_color` | Estructura editorial 100% relacional (cero JSON) para bases de convocatoria. |
| `cronograma_convocatoria` (6), `convocatoria_cronograma` (7), `convocatoria_hito` (4), `convocatoria_objetivos_especificos` (2), `convocatoria_reglas` (2), `convocatoria_criterio_desempate` (3), `convocatoria_premio` (2), `estimulos_convocatoria` (4), `convocatoria_contacto` (0), `convocatoria_sesion_comite` (0), `convocatoria_version_historial` (0), `tracks_convocatoria` (3), `track_disciplinas` (13) | Claves naturales `codigo_*` y compuestas | **Nota de duplicidad:** `cronograma_convocatoria` sincroniza hacia `convocatoria_cronograma` mediante triggers `trg_cronograma_convocatoria_ai/au_sync`. |
| `inscripciones` (28), `inscripciones_ejes` (130), `alumno_sede_registro` (28), `alumno_elegibilidad_eje` (42) | `folio_inscripcion:varchar(25)` y compuestas `(curp, ...)` | Inscripción multicategoría por ejes y congelamiento de sede/plantel de registro. |
| `reprogramacion_ventana` (0), `reprogramacion_eje_afectado` (0), `reprogramacion_tipo_contingencia` (0), `reprogramacion_evidencia` (0), `historial_reprogramacion_ventana` (0) | `codigo_reprogramacion:varchar(50)` y compuestas | Contingencias por plantel/eje sincronizadas por `trg_reprogramacion_ventana_au_sync_fechas`. |

### 1.4 Evaluación Competitiva, Banco de Reactivos STEM y Ranking (21 tablas)
| Tabla(s) | Clave Primaria (PK) | Relaciones / Notas Críticas |
| :--- | :--- | :--- |
| `asignaturas` (11), `reactivos` (50), `opciones_respuesta` (206), `imagenes_justificacion` (0), `metricas_reactivos` (16), `reactivo_asignacion_evaluador` (0) | `codigo_asignatura`, `clave_reactivo:varchar(25)`, `(clave_reactivo, letra_opcion)` | Banco STEM con autoría de plantel/subsistema e índice de error psicométrico ($\ge 75\%$). |
| `examenes_hechos` (24), `examenes_reactivos` (108), `respuestas_alumnos` (26) | `folio_examen:varchar(30)`, `(folio_examen, clave_reactivo)` | **Inmutabilidad garantizada:** `trg_respuestas_alumnos_bloqueo_insert` y `trg_respuestas_alumnos_bloqueo_update` lanzan `SQLSTATE '45000'` (`USR-06`) si `fecha_finalizacion IS NOT NULL` o `codigo_estado IN ('ENTR','EVAL','EXPI')`. |
| `evaluaciones_respuestas` (0), `evaluacion_apelaciones` (0), `dictamenes_criterios` (4), `dictamenes_rubricas` (0), `dictamenes_doble_arbitro` (0), `dictamenes_evaluaciones` (0), `finalistas` (0), `premios_asignados` (0) | `folio_evaluacion`, `id:char(26)` (ULID), `codigo_*`, `(folio_inscripcion, codigo_eje)` | **Exclusión por plantel en BD:** `trg_validar_exclusion_plantel_evaluador` (`BEFORE INSERT/UPDATE`) impide que un docente califique a un sustentante de su mismo plantel. |
| `ranking_reglas_convocatoria` (0), `ranking_snapshots` (1), `ranking_snapshot_detalle` (23) | `id:char(26)` (ULID) | Snapshots congelados de cuadro de honor (`sp_consolidar_snapshot_ranking[TX]`). |

### 1.5 Reconocimientos Oficiales v3.4 (`doc_*` + Legacy) y Publicaciones (`pub_*` + Noticias) (22 tablas)
| Tabla(s) | Clave Primaria (PK) | Relaciones / Notas Críticas |
| :--- | :--- | :--- |
| `doc_plantillas` (16), `doc_plantillas_versiones` (16), `doc_plantilla_firmantes` (16), `doc_convocatoria_plantillas` (15), `doc_lotes_emision` (0), `doc_emisiones_reconocimientos` (0), `doc_libro_maestro_hojas` (1), `doc_actas_rectificacion` (0), `doc_bitacora_accesos` (7), `doc_qr_portal_config` (0) | `id:char(26)` (ULID) | Motor Estudio Visual v3.4 completo (DRM, versiones congeladas, Libro Maestro 25 reg/hoja, actas de rectificación). |
| `plantillas_reconocimientos` (7), `plantilla_bloques_diseno` (10), `documentos_expedidos` (136) | `codigo_plantilla:varchar(40)`, `folio_documento:varchar(60)` | Modelo v1/v2 protegido por `trg_plantillas_inmutabilidad_bu`; coexiste con `doc_*` v3.4. |
| `pub_publicaciones` (3), `pub_plantillas_combo` (4), `pub_audiencia_objetivos` (0), `pub_media_assets` (0), `pub_auditoria_eventos` (5), `notification_outbox` (0) | `id:char(26)` (ULID) | Módulo desacoplado de Publicaciones y Outbox CID (`notification_outbox` pendiente de renombrar a español si se toca). |
| `noticias_comunicados` (4), `noticias_comentarios` (0), `noticias_reacciones` (0) | `codigo_noticia:varchar(32)`, `(codigo_noticia, curp_usuario)` | Tablas legacy de noticias del portal (`noticias_reacciones` sin FKs). |

### 1.6 Misión Instinto y Psicometría (Estado Actual pre-migración `mi_l1_*` / `mi_l2_*`: 21 tablas)
| Tabla(s) | Clave Primaria (PK) | Brecha frente a `02-mision-instinto-bd-y-ux.md` |
| :--- | :--- | :--- |
| `evaluaciones_aspirantes` (331), `reactivos_psicometricos` (58), `opciones_psicometricas` (232), `respuestas_aspirantes_psi` (4,772) | `folio_evaluacion_psi:varchar(35)`, `clave_reactivo_psi:varchar(25)`, compuestas | Cumple PKs naturales descriptivas (cero `id`/`pk`/`uid`), pero usa sufijo `*_psi` en lugar de separar formalmente `mi_l1_*` (RIASEC V2) y `mi_l2_*` (Psicometría cognitiva / micro-juegos). |
| `microjuego_catalogo` (5) vs `cat_microjuegos_mision` (40) | `codigo_microjuego:varchar(40)` / `varchar(30)` | **Duplicidad de catálogo** de micro-juegos; conciliar en un solo catálogo bajo `mi_l2_*`. |
| `config_dificultad_ronda` (5), `mision_mensaje_teki` (6), `mision_nodo_opcion` (0), `ranking_arcade_mision` (0), `perfil_arcade_alias` (0), `perfil_consentimiento` (10), `perfil_sesion` (56), `perfil_evento` (85), `perfil_features` (0), `perfil_estimacion` (54), `perfil_arquetipo` (30), `perfil_macro_area_puntaje` (30), `alumno_progreso_ronda` (45), `alumno_insignia` (1), `alumno_fracaso` (0), `alumno_creacion_n4` (0), `alumno_crisis_n5` (0) | Claves naturales `codigo_*` y `curp_alumno:char(18)` | Cero `id`/`pk`/`uid`, pero sin prefijos `mi_l1_`/`mi_l2_` ni snapshots `clave_plantel_historico`, `codigo_subsistema_historico`, `clave_generacion_escolar`. |

### 1.7 Catálogos Normalizados (`79 tablas cat_*`) e Infraestructura Laravel (`7 tablas`)
- **79 Catálogos `cat_*`:** `cat_acciones_auditoria_pub`, `cat_activos_institucionales`, `cat_alineaciones_diseno`, `cat_ambitos_acceso`, `cat_areas_vocacionales`, `cat_audiencias_publicacion`, `cat_autoridades_firmantes`, `cat_bloques_plantilla`, `cat_campos_dinamicos`, `cat_cargos_comite`, `cat_carrera_orientacion`, `cat_categorias_campos_dinamicos`, `cat_categorias_documento`, `cat_ciudades`, `cat_disciplinas`, `cat_ejes_conocimiento`, `cat_estados`, `cat_estados_apelacion`, `cat_estados_emision_doc`, `cat_estados_examen`, `cat_estados_historial`, `cat_estados_hoja_doc`, `cat_estados_inscripcion`, `cat_estados_lote_doc`, `cat_estados_outbox`, `cat_estados_participacion_plantel`, `cat_estados_plantilla_doc`, `cat_estados_publicacion`, `cat_estados_reactivo`, `cat_estado_reprogramacion`, `cat_estado_revision_reactivo`, `cat_estatus_cargo_director`, `cat_estatus_perfil`, `cat_estilos_avatar`, `cat_estilos_miniatura_combo`, `cat_firmante_autorizado`, `cat_generos`, `cat_insignia`, `cat_macro_area_conocimiento`, `cat_mascaras_folio`, `cat_microjuegos_mision`, `cat_modos_tema`, `cat_modulos`, `cat_municipios`, `cat_niveles_ranking`, `cat_nivel_formativo_carrera`, `cat_nivel_metamorfosis`, `cat_origenes_datos_plantilla`, `cat_origenes_plantilla`, `cat_origen_datos_columnas`, `cat_perfiles`, `cat_permisos`, `cat_redes_sociales`, `cat_reglas_lineamientos`, `cat_roles`, `cat_roles_actor_institucional`, `cat_subsistemas`, `cat_tamanios_papel`, `cat_tema_ronda`, `cat_tipos_actividad`, `cat_tipos_asentamiento`, `cat_tipos_comite`, `cat_tipos_documento_expedido`, `cat_tipos_evento_outbox`, `cat_tipos_grafico_plantilla`, `cat_tipos_medio_institucional`, `cat_tipos_objetivo_audiencia`, `cat_tipos_operacion_auditoria`, `cat_tipos_pregunta`, `cat_tipos_premio`, `cat_tipos_publicacion`, `cat_tipos_recurso`, `cat_tipos_sostenimiento`, `cat_tipos_telefono`, `cat_tipos_test_psicometrico`, `cat_tipo_bloque_convocatoria`, `cat_tipo_contingencia`, `cat_tipo_microjuego`, `cat_tipo_seccion_convocatoria`. *(Nota: `cat_activos_institucionales` y `cat_autoridades_firmantes` usan `id:char(26)` ULID; los otros 77 usan código natural).*
- **7 Tablas Framework Laravel:** `migrations` (107), `sessions` (8), `cache` (5), `cache_locks` (0), `jobs` (0), `job_batches` (0), `failed_jobs` (0).

---

## 2. Vistas Optimizadas (`247 Vistas` en Total)

| Dominio | Conteo | Familias Principales y Alertas `EXPLAIN` |
| :--- | :---: | :--- |
| **Portal, Institucional y Catálogos** | 61 | `vw_analitica_institucional_resumen`, `vw_carrusel_departamentos_landing`, `vw_cat_*` (21 vistas catálogo), `vw_dashboard_admin_stats`, `vw_documentos_expedidos_detalle`, `vw_verificacion_publica_documentos`, `vw_perfil_institucional_*`, `vw_resultados_oficiales_evento`, más 11 vistas alias legacy (`areas_vocacionales`, `institution_*`, `user_preferences`, etc.). |
| **Identidad, RBAC y Auditoría** | 43 | `vw_personas_identidad`, `vw_cuentas_acceso_*`, `vw_alumnos_*` (`vw_alumnos_perfil` usa `Using filesort`), `vw_docentes_*`, `vw_rbac_*` (`permisos`, `roles`, `usuario_permisos_efectivos`, `usuarios_canonicos_itnn`, `bitacora_auditoria`), `vw_auditoria_eventos`, `vw_auditoria_forense_corridas`. |
| **Planteles EMS y SEPOMEX** | 34 | `vista_consulta_codigo_postal`, `vw_planteles_*` (`activos`, `busqueda_completa`, `detalle_completo`, `participantes_postal`), `vw_estado_situacional_*`. **Alerta `EXPLAIN`:** `plantel_ems` ejecuta `ALL` sobre `13,558` filas si no se filtra por PK/índice. |
| **Convocatorias, Inscripciones y Ventanas** | 31 | `vw_convocatorias_*`, `vw_convocatoria_*` (`bases_completas`, `bloques_detalle`, `hitos_vigentes`, `planteles_participantes`), `vw_inscripciones_aspirantes`, `vw_inscripciones_ejes`, `vw_plantel_ventanas_eje`, `vw_reprogramaciones_ventana`. |
| **Exámenes, Reactivos y Ranking** | 23 | `vw_examenes_asignados`, `vw_examenes_hechos_bloqueo`, `vw_v1_examen_reactivos_asignados`, `vw_reactivos_stem_catalogo`, `vista_reactivos_criticos`, `vw_ranking_global_vigente`, `vw_ranking_plantel_vigente`, `vw_ranking_snapshots`. **Alerta `EXPLAIN`:** `vista_ranking_planteles` usa `<derived2>` + `Using temporary; Using filesort` (preferir `vw_ranking_snapshots` en picos de 1,090 VUs). |
| **Misión Instinto y Psicometría** | 23 | `vw_mision_instinto_*` (10 vistas: `catalogo_niveles`, `creaciones_n4`, `fracasos`, `insignias_catalogo`, `macro_areas`, `pase_oficial`, `progreso_rondas`, `sesiones`, `telemetria_resumen`, `temas_ronda`), `vw_mision_*` (5), `vw_orientador_arquetipos`, `vw_catalogo_carreras_orientacion`, `vw_reactivos_psicometricos_catalogo`, `vw_respuestas_aspirantes_psi`. *(0 vistas `vw_mi_l1_*` / `vw_mi_l2_*` aún).* |
| **Reconocimientos v3.4 (`doc_*`)** | 19 | `vw_doc_plantillas`, `vw_doc_plantillas_versiones`, `vw_doc_plantilla_firmantes`, `vw_doc_convocatoria_plantillas`, `vw_doc_lotes_emision`, `vw_doc_emisiones_reconocimientos`, `vw_doc_libro_maestro_hojas`, `vw_doc_actas_rectificacion`, `vw_doc_bitacora_accesos`, `vw_doc_qr_portal_config`, `vw_libro_maestro_documentos`. |
| **Publicaciones (`pub_*` y Noticias)** | 13 | `vw_publicaciones_landing_home`, `vw_pub_feed_interno_segmentado`, `vw_pub_publicaciones_gestion`, `vw_pub_audiencia_objetivos`, `vw_pub_media_assets`, `vw_pub_auditoria_eventos`, `vw_notification_outbox`, `vw_noticias_*`. |

---

## 3. Procedimientos (`272 sp_*`), Funciones (`2 fn_*`) y Triggers (`20 trg_*`)

### 3.1 Funciones (`2 fn_*`)
1. `fn_generar_folio_compacto(p_prefijo VARCHAR(10), p_semilla VARCHAR(100)) RETURNS VARCHAR(15)` — Generación determinista/compacta de folios naturales.
2. `fn_validar_curp(p_curp VARCHAR(25)) RETURNS TINYINT(1)` — Validación estructural de formato CURP (18 caracteres).

### 3.2 Familias de Procedimientos Almacenados (`272 sp_*` · `[TX]` = contiene `START TRANSACTION` interno, 24 en total)
- **Identidad, RBAC y Auditoría (69):** `sp_seguridad_buscar_principal_*`, `sp_seguridad_obtener_permisos_usuario`, `sp_seguridad_autenticar_sso_google`, `sp_rbac_*` (`actualizar_usuario[TX]`, `alternar_estado_usuario[TX]`, `asignar_rol_usuario[TX]`, `revocar_rol_usuario[TX]`, `guardar_permisos_rol`, `cambiar_perfil_activo`, `registrar_auditoria`), `sp_crear_cuenta_{coordinador,director,docente}`, `sp_crear_o_actualizar_cuenta_aspirante`, `sp_registrar_evento_auditoria`, `sp_verificar_cadena_auditoria`, `sp_sanear_cuentas_demo`, `sp_reiniciar_alumno_sandbox`.
- **Portal, Institucional y Utilerías (57):** `sp_consultar_catalogo`, `sp_obtener_perfil_institucional*`, `sp_guardar_recurso_institucional[TX]`, `sp_activar_version_recurso[TX]`, `sp_sincronizar_recursos_perfil[TX]`, `sp_registrar_participante_reto[TX]`, `sp_registrar_visita_portal`, `sp_preparar_token_recuperacion`, `sp_sembrar_simulacion_demo_base`.
- **Convocatorias, Inscripciones y Ventanas (39):** `sp_crear_convocatoria`, `sp_actualizar_convocatoria[TX]`, `sp_actualizar_fase_convocatoria[TX]`, `sp_guardar_hito_convocatoria[TX]`, `sp_guardar_seccion_convocatoria[TX]`, `sp_rbac_sincronizar_ejes_usuario[TX]`, `sp_registrar_aspirante_academico_inscripcion`, `sp_asociar_eje_inscripcion`, `sp_validar_inscripcion_alumno`, `sp_registrar_reprogramacion_contingencia`, `sp_resolver_reprogramacion_contingencia`, `sp_ejecutar_auditoria_forense`.
- **Exámenes, Reactivos y Ranking (31):** `sp_iniciar_examen`, `sp_v1_iniciar_o_reanudar_examen`, `sp_asegurar_asignacion_examen`, `sp_asignar_reactivo_examen`, `sp_guardar_respuesta_examen`, `sp_guardar_respuesta_alumno`, `sp_guardar_evidencia_respuesta_hash`, `sp_finalizar_examen`, `sp_bloquear_hecho_examen`, `sp_crear_reactivo_stem`, `sp_actualizar_reactivo_stem`, `sp_distribuir_reactivos_evaluadores_eje`, `sp_registrar_doble_arbitro_evaluacion`, `sp_registrar_apelacion_evaluacion`, `sp_consolidar_snapshot_ranking[TX]`.
- **Planteles EMS y SEPOMEX (29):** `sp_planteles_consultar_vista_paginada`, `sp_activar_plantel_ems[TX]`, `sp_actualizar_plantel_ems[TX]`, `sp_actualizar_plantel_medio_superior[TX]`, `sp_actualizar_personal_plantel_completo[TX]`, `sp_rbac_asignar_plantel_usuario[TX]`, `sp_actualizar_ubicacion_plantel_postal`, `sp_asignar_historial_alumno_plantel`, `sp_sustituir_director_plantel_ems`.
- **Misión Instinto y Psicometría (20):** `sp_mision_iniciar_sesion`, `sp_mision_obtener_estado_alumno`, `sp_mision_guardar_consentimiento`, `sp_mision_guardar_progreso_ronda`, `sp_mision_registrar_evento`, `sp_mision_registrar_eventos_lote`, `sp_mision_finalizar_sesion_estimacion`, `sp_mision_guardar_perfil_analitico`, `sp_mision_guardar_creacion_n4`, `sp_mision_guardar_crisis_n5`, `sp_mision_registrar_fracaso`, `sp_mision_asignar_insignia`, `sp_mision_configurar_alias_arcade[TX]`, `sp_mision_registrar_ranking_arcade[TX]`, `sp_crear_reactivo_psicometrico`, `sp_guardar_respuesta_psicometrica`.
- **Reconocimientos v3.4 (`18 sp_doc_*`):** `sp_doc_guardar_plantilla`, `sp_doc_clonar_plantilla`, `sp_doc_publicar_version_plantilla`, `sp_doc_asignar_convocatoria_plantilla`, `sp_doc_activar_plantilla_por_tipo`, `sp_doc_desactivar_plantilla`, `sp_doc_guardar_autoridad_firmante`, `sp_doc_guardar_plantilla_firmante`, `sp_doc_crear_lote_emision`, `sp_doc_actualizar_lote_emision`, `sp_doc_emitir_reconocimiento`, `sp_registrar_documento_libro_maestro`, `sp_doc_registrar_rectificacion`, `sp_doc_registrar_acceso_documento`, `sp_doc_sincronizar_activo_institucional`, `sp_doc_registrar_nueva_version_logo`, `sp_doc_guardar_qr_portal_config` `[2026-12-08 | SPEC-002]`.
- **Publicaciones y Outbox (`10 sp_pub_*`):** `sp_pub_guardar_borrador[TX]`, `sp_pub_agregar_objetivo`, `sp_pub_limpiar_objetivos`, `sp_pub_registrar_media_asset`, `sp_pub_guardar_combo`, `sp_aprobar_y_publicar_comunicado[TX]`, `sp_cancelar_publicacion[TX]`, `sp_outbox_encolar`, `sp_outbox_actualizar_estado`, `sp_conmutar_reaccion_noticia`.

### 3.3 Triggers Activos (`20 trg_*`)
| Trigger | Evento y Tabla | Regla de Integridad / Seguridad que Ejecuta |
| :--- | :--- | :--- |
| `trg_auditoria_eventos_atomicos_bu` / `_bd` | `BEFORE UPDATE / DELETE` en `auditoria_eventos_atomicos` | Bloquea mutación/borrado (`SQLSTATE '45000'`) salvo `@auditoria_mantenimiento = 1`. |
| `trg_auditoria_evento_campos_bu` / `_bd` | `BEFORE UPDATE / DELETE` en `auditoria_evento_campos` | Inmutabilidad estricta de campos auditados (`SQLSTATE '45000'`). |
| `trg_cuentas_acceso_proteger_canonicos_del` | `BEFORE DELETE` en `cuentas_acceso` | Impide borrar cuentas canónicas institucionales ITNN (`es_canonico = 1`). |
| `trg_personas_normalizar_curp_bi` / `_bu` | `BEFORE INSERT / UPDATE` en `personas` | Fuerza `UPPER(curp)` y `LOWER(correo_electronico)`. |
| `trg_personas_ad_auditoria` | `AFTER DELETE` en `personas` | Registra traza en `bitacora_auditoria_sistema`. |
| `trg_planteles_medio_superior_au_auditoria` | `AFTER UPDATE` en `planteles_medio_superior` | Registra cambio de `clave_plantel` en `bitacora_auditoria_sistema`. |
| `trg_ejes_auditar_cambio_clave` | `AFTER UPDATE` en `cat_ejes_conocimiento` | Registra cambio de `codigo_eje` en `bitacora_auditoria_sistema`. |
| `trg_perfil_itnn_after_update` / `_delete` | `AFTER UPDATE / DELETE` en `perfil_institucional_itnn` | Registra hash SHA-256 y traza en bitácora ante cambios en perfil ITNN. |
| `trg_respuestas_alumnos_bloqueo_insert` / `_update` | `BEFORE INSERT / UPDATE` en `respuestas_alumnos` | **Candado USR-06:** Bloquea cualquier alta o cambio si `fecha_finalizacion IS NOT NULL` o `codigo_estado IN ('ENTR','EVAL','EXPI')`. |
| `trg_validar_exclusion_plantel_evaluador` / `_update` | `BEFORE INSERT / UPDATE` en `evaluaciones_respuestas` | **Exclusión por Plantel:** Impide que un evaluador califique respuestas de un alumno de su mismo plantel. |
| `trg_plantillas_inmutabilidad_bu` | `BEFORE UPDATE` en `plantillas_reconocimientos` | Congela metadatos de plantillas que ya tienen `documentos_expedidos`. |
| `trg_cronograma_convocatoria_ai_sync` / `_au_sync` | `AFTER INSERT / UPDATE` en `cronograma_convocatoria` | Sincroniza hitos hacia `convocatoria_cronograma`. |
| `trg_reprogramacion_ventana_au_sync_fechas` | `AFTER UPDATE` en `reprogramacion_ventana` | Propaga reprogramación aprobada a las ventanas horarias afectadas. |
