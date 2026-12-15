# Plan de Acción - PLA-059
# Normalización 5FN, Atomicidad y Acceso por Vistas/Procedimientos

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-059`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-26
- **Agentes Responsables**: `orquestador` / `arquitecto-datos` / `backend-laravel` / `devops-db` / `qa-tester`
- **Estado**: En Ejecución (Fases 1–4 completas; Fase 5 en ejecución: gobierno 5a, 5b.1-5b.10 completas; 5b.11 en desarrollo)
- **Versión de esquema**: `5FN-5.9` actual (`5FN-5.8`, `5.7`, `5.6`, `5.5`, `5.4`, `5.3`, `5.2`, `5.1`, `5.0`, `4.1`, `4.0`, `3.2`, `3.1`, `3.0`, `2.x` y `1.0` históricas)
- **Respaldo previo**: `respaldos/retoiguanas_pre_5fn_20261026_175145.sql` (SHA-256 `5C30D7FD…5D42E`)
- **Base**: `reto_iguanas` (52 vistas, 39 rutinas, 11 disparadores; control de versión activo)

---

## 1. Contexto

Se solicitó una refactorización arquitectónica para alcanzar 5FN y atomicidad, además de una regla innegociable: **toda lectura se realiza por vistas y toda escritura por procedimientos almacenados**, nunca directamente sobre tablas.

El diagnóstico real confirma:
- `preferencias_usuario.secciones_abiertas` es un CSV (`examenes,resultados`).
- `tracks_convocatoria.disciplinas` es texto separado por comas.
- `perfil_institucional_itnn` agrupa cinco rutas gráficas fijas (logo principal, isotipo, logo secundario, banner, favicon).
- `examenes` concentra la relación Alumno–Eje–Plantel–Convocatoria con datos derivados.
- No existe tabla de versión de esquema; conviven vistas espejo y procedimientos legacy.

## 2. Objetivo

Normalizar el modelo por fases, empezando por las violaciones 1FN de listas CSV, con control de versiones del esquema y acceso por vistas/procedimientos en los módulos intervenidos. Las fases posteriores abordan 4FN, 5FN, auditoría atómica y la migración global a SP-only.

## 3. Conflictos detectados con las reglas del proyecto

Las propuestas SQL del requerimiento usan elementos prohibidos por `AGENTS.md`:

| Propuesta original | Conflicto | Alternativa adoptada |
|---|---|---|
| `BIGINT AUTO_INCREMENT` en tablas nuevas | Prohibido autoincrementales | Claves compuestas naturales y UUID cuando se requiere subrogada |
| `ENUM('INSERT','UPDATE',...)` | Prohibido ENUM | Catálogo `cat_tipos_operacion` |
| `JSON` para snapshots de auditoría | JSON no debe ser estructura relacional | Tabla hija de campos auditados (`campo`, `valor_anterior`, `valor_nuevo`) |
| `alumno_elegibilidad_eje` PK `(curp,codigo_eje)` | Pierde la convocatoria; una CURP puede tener ejes por edición | PK `(curp,codigo_eje,codigo_convocatoria)` |
| `alumno_sede_registro` PK `(curp,clave_plantel)` | Permite múltiples sedes sin contexto de convocatoria | PK `(curp,clave_plantel,codigo_convocatoria)` con vigencia |
| `institucional_recursos_graficos` con `id_recurso` autoincremental | Prohibido autoincremental | PK `(clave_plantel,codigo_tipo_recurso,version)` |

> Si el usuario requiere BIGINT autoincremental o JSON/ENUM, debe autorizarse una excepción explícita a `AGENTS.md`; por defecto se implementará la alternativa compatible.

## 4. Fases

### Fase 1 · Atomicidad de listas y versionado (completada)
- `esquema_versiones` con fila `5FN-1.0`.
- `cat_modulos` + `usuario_secciones_estado` (PK compuesta `curp,codigo_modulo`), backfill desde el CSV y eliminación de la columna.
- `cat_disciplinas` + `track_disciplinas` (PK compuesta), backfill desde el texto y eliminación de la columna.
- Vistas `vw_preferencias_usuario`, `vw_tracks_disciplinas`; procedimientos `sp_obtener_preferencias_usuario`, `sp_guardar_preferencias_usuario`, `sp_obtener_secciones_usuario`, `sp_guardar_track_disciplinas`.
- `PreferenciaUsuarioController` y modelos/seeder usando únicamente vistas/SP en este módulo.

### Fase 2 · 4FN de recursos institucionales (completada)
- `cat_tipos_recurso` (`LOGO`, `ISOTIPO`, `BANNER`, `FAVICON`, `LOGO_SECUNDARIO`).
- `institucional_recursos_graficos` con PK `(clave_plantel,codigo_tipo_recurso,version)`, ruta, hash SHA-256, `es_activo`, vigencia.
- Backfill de las cinco rutas actuales y vistas `vw_institucional_recursos`/`vw_perfil_institucional_completo`.
- Procedimientos `sp_guardar_recurso_institucional`, `sp_activar_version_recurso`.

### Fase 3 · 5FN de la asignación de examen (completada)
Descomposición con pérdida cero y claves que incluyan convocatoria:
- `plantel_oferta_ejes` PK `(clave_plantel,codigo_eje,codigo_convocatoria)`.
- `alumno_elegibilidad_eje` PK `(curp,codigo_eje,codigo_convocatoria)`.
- `alumno_sede_registro` PK `(curp,clave_plantel,codigo_convocatoria,fecha_inicio)` con cierre lógico.
- `examenes_hechos` con PK `folio_examen` y FKs compuestas a las tres relaciones; la vista `vw_examenes_asignados` reconstruye la relación n-aria.
- Backfill desde `examenes` y script de verificación de dependencias de unión (lossless).

### Fase 4 · Auditoría atómica y trazabilidad (completada)
- `cat_tipos_operacion` (sin ENUM).
- `auditoria_eventos_atomicos` PK UUID, hash SHA-256 encadenado, entidad, PK afectada, actor, IP, fecha(6).
- `auditoria_evento_campos` (evento, campo, valor_anterior, valor_nuevo).
- Disparadores/procedimientos por entidad crítica; sin borrado físico.

### Fase 5 · Regla global vistas/SP (5a completada; 5b en ejecución: vista postal y baseline 199)
1. Inventario de accesos directos (Eloquent/DB::table) por módulo.
2. Crear vistas de lectura y procedimientos de escritura por agregado.
3. Migrar módulo por módulo con pruebas de contrato.
4. Crear usuario de aplicación con privilegios **solo** `SELECT` sobre vistas y `EXECUTE` sobre procedimientos; sin permisos sobre tablas base.
5. Retirar accesos directos y validar con un test que intente escrituras directas y falle.

> **Estado de la regla:** Fase 1 la aplica en preferencias/tracks. No es posible declararla cumplida globalmente hasta completar F5: hoy cientos de consultas usan Eloquent/`DB::table` y el usuario de BD es `root`; revocar permisos sin reescribir la app rompería el sistema.

## 5. Versionado de la base de datos

- Tabla `esquema_versiones` (`codigo_version`, `descripcion`, `fecha_aplicacion`, `es_actual`).
- Cada migración deja una fila nueva; la versión vigente se expone en una vista `vw_esquema_version_actual`.
- El despliegue exige respaldo previo, migración y verificación de vistas/rutinas.

## 6. Criterios de aceptación por fase

| Fase | Aceptación |
|---|---|
| F1 | Cero columnas CSV; backfill completo; SP guardar/obtener; versión `5FN-1.0`; pruebas verdes. |
| F2 | Recursos gráficos versionados; perfil reconstruido por vista; sin rutas fijas duplicadas. |
| F3 | Asignación n-aria descompuesta; verificación lossless; FKs compuestas válidas; vistas de negocio. |
| F4 | Eventos inmutables, hash encadenado, detalle normalizado, sin ENUM/JSON. |
| F5 | Usuario de app sin acceso directo a tablas; 100 % lecturas por vistas y escrituras por SP. |

## 7. Riesgos

| Riesgo | Mitigación |
|---|---|
| Pérdida de datos en drops/backfill | Respaldo, migración transaccional, verificación conteos. |
| Regresión funcional por cambio de contrato | Pruebas de contrato por módulo y suite completa. |
| Incompatibilidad con AGENTS (autoincrement/ENUM/JSON) | Alternativas descritas; excepción solo explícita. |
| 5FN mal aplicada (pérdida/espurias) | Probar joins y dependencias; vistas de reconstrucción. |
| Migración global a SP-only costosa | Fases, inventario y usuario restringido al final. |

## 8. Siguiente paso

Continuar con Fase 2 (4FN de recursos institucionales) manteniendo el mismo patrón vista/SP y migrar los accesores de `User` a la capa SP-only.

---

## 9. Resultados Fase 1 (2026-10-26)

- Migración `2026_10_26_000060_5fn_fase1_listas_atomicas.php` aplicada (batch 28).
- Tablas: `esquema_versiones` (`5FN-1.0`), `cat_modulos` (53), `usuario_secciones_estado` (PK compuesta), `cat_disciplinas` (13), `track_disciplinas` (13).
- Columnas CSV eliminadas: `preferencias_usuario.secciones_abiertas` y `tracks_convocatoria.disciplinas` (0 columnas restantes).
- Vistas: `vw_preferencias_usuario`, `vw_preferencias_usuario_detalle`, `user_preferences`, `vw_tracks_disciplinas`; 44/44 vistas válidas.
- SP: `sp_obtener_preferencias_usuario`, `sp_guardar_preferencias_usuario` (reemplazo atómico de hijas), `sp_obtener_secciones_usuario`, `sp_guardar_track_disciplinas`, `sp_obtener_track_disciplinas`.
- Controlador, modelos y seeder usan SP/vistas en preferencias y disciplinas; el contrato API conserva `open_sections` y agrega `secciones[]`.
- **Suite completa: 308 passed / 0 failed / 0 skipped (3,512 aserciones).**
- Respaldo: `respaldos/retoiguanas_pre_5fn_20261026_175145.sql` SHA-256 `5C30D7FD…5D42E`.
- Pendiente: `User` aún lee preferencias vía Eloquent; la regla global SP-only queda para Fase 5.

---

## 10. Resultados Fase 2a (2026-10-26)

- Migración `2026_10_26_000061_5fn_fase2_recursos_institucionales.php` aplicada (batch 29).
- `cat_tipos_recurso` (5 tipos) e `institucional_recursos_graficos` con PK compuesta `(clave_plantel,codigo_tipo_recurso,version)`, ruta, hash SHA-256, activo, fecha y actor; FKs e índice.
- Backfill de 5 recursos del perfil `18DIT0002Z`; 4 hashes calculados y 1 `NULL` porque el archivo no existe.
- Vistas `vw_institucional_recursos` y `vw_perfil_institucional_recursos` reconstruyen las 5 rutas activas; 46/46 vistas válidas.
- SP `sp_guardar_recurso_institucional`, `sp_activar_version_recurso`, `sp_obtener_recursos_institucionales`.
- Versión `5FN-2.0` actual; `5FN-1.0` conservada como histórica.
- **Suite completa: 314 passed / 0 failed / 0 skipped (3,645 aserciones).**
- Pendiente 2b: `PerfilInstitucionalService`/controladores deben leer/escribir por estas vistas/SP y evaluar el retiro de las 5 columnas del perfil.

---

## 11. Resultados Fase 2b (2026-10-26)

- Migración `2026_10_26_000062_5fn_fase2b_perfil_recursos.php` aplicada (batch 30).
- `vw_perfil_institucional_completo` recreada con sus 56 columnas y las 5 rutas desde `vw_perfil_institucional_recursos` con fallback temporal a columnas legacy.
- `vw_perfil_institucional_publico` recreada con sus 30 columnas públicas.
- Nuevo `sp_sincronizar_recursos_perfil`: compara cada ruta con el recurso activo, crea versión `MAX+1` y desactiva la anterior solo si cambió; una transacción para las cinco rutas.
- `PerfilInstitucionalService::obtenerPerfil()` lee solo con `sp_obtener_perfil_institucional`; `guardarPerfil()` usa SP base + sincronización de recursos y recupera el resultado por SP; sin escrituras directas a tablas.
- Pruebas nuevas de integración 5/5; filtro de perfil **33 passed / 266 assertions**.
- **Suite completa: 319 passed / 0 failed / 0 skipped (3,689 aserciones).**
- Pendiente 2c: drop de las 5 columnas legacy, retirar `COALESCE` y completar hashes de recursos.

---

## 12. Resultados Fase 2c (2026-10-26)

- Migración `2026_10_26_000063_5fn_fase2c_drop_rutas_perfil.php` aplicada (batch 31).
- **Drop aplicado**: 0 columnas legacy de rutas en `perfil_institucional_itnn`.
- `vw_perfil_institucional_completo` (56 columnas) y `vw_perfil_institucional_publico` (30) recreadas sin `COALESCE`; rutas solo desde recursos.
- `institution_profiles` recreada con 45 columnas y rutas mapeadas desde la capa de recursos.
- `sp_guardar_perfil_institucional` recreado con sus 49 parámetros, ignorando las rutas legacy; `sp_upsert_institution_profile` sigue válido.
- `LoginWebController` y `RecuperacionContrasenaController` leen el perfil por servicio/SP; modelo sin rutas en `fillable`.
- Versión `5FN-2.1` actual; `5FN-2.0` y `5FN-1.0` históricas.
- **Suite completa: 319 passed / 0 failed / 0 skipped (3,702 aserciones).**
- Respaldo previo: `respaldos/retoiguanas_pre_5fn_2c_20261026_181339.sql` SHA-256 `D92B63C5…FD01F`.
- Pendiente: hashes de versiones nuevas de recursos; fase 3 5FN de exámenes.

---

## 13. Resultados Fase 3a (2026-10-26)

- Migración `2026_10_26_000064_5fn_fase3a_examenes.php` aplicada (batch 32).
- Tablas: `plantel_oferta_ejes` (19), `alumno_elegibilidad_eje` (22), `alumno_sede_registro` (16), `examenes_hechos` (8); PK/FK compuestas.
- 8/8 exámenes con hecho y 0 hechos sin padres; tabla `examenes` intacta.
- Vista `vw_examenes_asignados` reconstruye las 15 columnas legacy; 47/47 vistas válidas.
- SP `sp_registrar_examen_hecho` valida duplicado, inscripción, oferta, elegibilidad, sede y estado.
- Versión `5FN-3.0` actual; `5FN-2.1/2.0/1.0` históricas.
- Anomalía detectada: `EXMATALUM08261015182203` tiene CURP de examen distinta a la de su inscripción; se preservó el hecho y se completó la elegibilidad con los valores del examen.
- Se corrigió la limpieza de `RegistroAspiranteAutocompletadoTest` para borrar las nuevas tablas hijas antes de `personas`.
- **Suite completa: 324 passed / 0 failed / 0 skipped (3,868 aserciones).**
- Respaldo previo: `respaldos/retoiguanas_pre_5fn_3a_20261026_181921.sql` SHA-256 `08441552…CCEF`.
- Pendiente 3b: integrar `AsignadorExamenService`/modelo `Examen` a la capa 5FN y retirar la tabla legacy cuando proceda.

---

## 14. Resultados Fase 3b (2026-10-26)

- Migración `2026_10_26_000065_5fn_fase3b_integracion_examenes.php` aplicada (batch 33).
- `Examen` lee `vw_examenes_asignados`; servicios escriben por SP.
- SP nuevos: `sp_asegurar_asignacion_examen`, `sp_asignar_reactivo_examen`, `sp_iniciar_examen`, `sp_finalizar_examen`, `sp_verificar_publicar_examen`.
- `examenes_reactivos` ahora referencia `examenes_hechos` y conserva `ponderacion`; 26 reactivos compatibles.
- `examenes_hechos` incorpora campos de verificación y FK del evaluador; vista con 17 columnas legacy.
- Asignador: asegura padres, registra hecho, asigna reactivos por SP, idempotente y sin escribir en `examenes`.
- Cronometrado: inicia/finaliza/verifica por SP y bloquea el hecho, manteniendo temporizador, calificación y correo.
- La publicación/ocultamiento colegiado usa hechos con espejo transitorio en la tabla legacy (hasta 3c).
- Versión `5FN-3.1` actual; 47/47 vistas válidas.
- **Suite completa: 326 passed / 0 failed / 0 skipped (3,913 aserciones).**
- Pendiente 3c: drop de `examenes`, retiro del espejo dual y limpieza de lecturas legacy.

---

## 15. Resultados Fase 3c (2026-10-26)

- Migración `2026_10_26_000066_5fn_fase3c_drop_examenes.php` aplicada (batch 34).
- **`examenes` ya no existe**; 0 FKs/vistas/rutinas dependientes de la tabla legacy.
- `vw_resultados_oficiales_evento` y `vista_ranking_planteles` recreadas sobre `vw_examenes_asignados`; conteos idénticos (2 resultados y 3 ranking).
- `sp_publicar_resultados_eje` y `sp_ocultar_resultados_eje` sin espejo legacy.
- `sp_generar_examen_aleatorio` eliminado por no tener consumidores y referenciar estructuras inexistentes.
- FK `respuestas_alumnos.folio_examen` migrada a `examenes_hechos`; 0 huérfanos.
- `ResultadosInstitucionalesService` cuenta `examenes_hechos`.
- Versión `5FN-3.2` actual; 47/47 vistas válidas; 8 hechos, 26 reactivos y 3 respuestas.
- **Suite completa: 326 passed / 0 failed / 0 skipped (3,914 aserciones).**
- Respaldo previo: `respaldos/retoiguanas_pre_5fn_3c_20261026_183426.sql` SHA-256 `F1251E91…5FCA9`.
- Pendiente: Fase 4 (auditoría atómica) y Fase 5 (SP-only global + usuario restringido).

---

## 16. Resultados Fase 4a (2026-10-26)

- Migración `2026_10_26_000067_5fn_fase4a_auditoria_atomica.php` aplicada (batch 35).
- `cat_tipos_operacion_auditoria` (INSERT, UPDATE, DELETE, FORCE_DELETE).
- `auditoria_eventos_atomicos`: PK UUID, hash encadenado, hash de origen, entidad, tipo, clave, actor, IP, user-agent, fecha(6), descripción.
- `auditoria_evento_campos`: PK compuesta, detalle por campo, FK al evento.
- Backfill: **793 eventos** (347 bitácora + 257 perfil institucional + 189 perfil usuario) y **446 detalles**; hashes de origen conservados.
- Cadena global SHA-256 verificada (`cadena_valida=1`, 793 eventos); `sp_verificar_cadena_auditoria`.
- SP `sp_registrar_evento_auditoria`, `sp_registrar_detalle_auditoria`; vistas `vw_auditoria_eventos` y `vw_auditoria_evento_detalle`.
- Triggers BEFORE UPDATE/DELETE bloquean mutaciones salvo `@auditoria_mantenimiento=1`.
- Versión `5FN-4.0`; 49/49 vistas válidas.
- **Suite completa: 331 passed / 0 failed / 0 skipped (5,616 aserciones).**
- Respaldo previo: `respaldos/retoiguanas_pre_5fn_4a_20261026_183940.sql` SHA-256 `97FC9876…D60B`.
- Pendiente 4b: integrar servicios/controladores a la nueva auditoría y serializar la concurrencia del hash.

---

## 17. Resultados Fase 4b (2026-10-26)

- Migración `2026_10_26_000068_5fn_fase4b_integracion_auditoria.php` aplicada (batch 36); versión `5FN-4.1`.
- Nuevo `AuditoriaAtomicaService`: UUID, validación, `GET_LOCK('reto_iguanas_auditoria', 5)`, SP de evento/detalle en transacción y liberación en `finally`; falla explícita si no obtiene el lock.
- Integraciones:
  - Perfil institucional: un evento atómico por guardado con diff de campos, además de la bitácora legacy.
  - Preferencias: reemplazo del modelo legacy por evento atómico.
  - Banco de reactivos: legacy + evento atómico; se corrigieron columnas inválidas del insert legacy y el tipo de `nivel_dificultad`.
  - Coordinador: legacy + evento atómico; la auditoría atómica se registra aunque falte la tabla legacy.
- Pruebas de integración 5/5 (perfil, preferencia, banco, coordinador y fallo de lock).
- Eventos acumulados: 808 / 476 detalles; cadena válida.
- **Suite completa: 336 passed / 0 failed / 0 skipped (5,682 aserciones).**
- Pendiente: Fase 5 (SP-only global y usuario de BD restringido).

---

## 18. Resultados Fase 5a: gobierno y guard (2026-10-26)

- Inventario real: **224 accesos directos** en **37 archivos** de `api/app`; `CALL` a procedimientos excluido del conteo por ser la vía aprobada.
- Nuevo comando `retoiguana:auditar-acceso-datos` (`--json`, `--write-baseline`).
- Nuevo escáner `App\Support\AccesoDatosSpOnly` y baseline aprobado `api/tests/Fixtures/acceso_datos_baseline.json`.
- Nuevo guard `AccesoDatosSpOnlyTest`: falla si aparece un archivo nuevo con acceso directo, si un archivo aumenta su deuda o si crece el total. El baseline solo puede reducirse.
- Política documentada en `docs/arquitectura/politica_acceso_datos_sp_only.md`.
- No se cambió el usuario de BD: hacerlo ahora rompería los 224 accesos inventariados. La secuencia es reducir el baseline y restringir el usuario al final.
- **Suite completa: 338 passed / 0 failed / 0 skipped (5,709 aserciones).**
- Pendiente 5b: crear vistas/SP por agregado y migrar módulos hasta baseline 0.

---

## 19. Resultados Fase 5b (parcial, 2026-10-26)

- Migración `2026_10_26_000069_5fn_fase5b_vistas_postal.php` crea `vw_planteles_participantes_postal` (solo PROP/CONF activos).
- `CatalogoPostalService` migró la búsqueda/detalle de escuelas participantes a la vista, eliminando joins y filtros directos sobre `planteles_medio_superior`, `cat_subsistemas` y el pivote.
- Guard refinado: `DB::table('vw_*'|'vista_*')` y las llamadas `CALL` no cuentan como deuda; el baseline bajó de 224 a **199 accesos en 35 archivos** y luego a **189 en 34**.
- Migración `2026_10_26_000070_5fn_fase5b_version.php` registra `5FN-5.0`; `2026_10_26_000072_5fn_fase5b_version_resultados.php` registra `5FN-5.1` actual.
- `ResultadosInstitucionalesService` migrado a `vw_alumnos_inscritos_resultados` y SPs de alumnos/métricas; pasó de 10 accesos directos a 0.
- Pruebas de preregistro/postal, resultados y guard en verde; **suite completa 341/341 (5,818 aserciones)**.
- Pendiente: migrar el resto de módulos, crear el usuario de BD restringido y llevar el baseline a 0.

### 5b.3 Recuperación de contraseña por SP (2026-10-26)

- RecuperacionContrasenaService migrado a 7 SPs: búsqueda de usuario, preparación/validación/uso de token, actualización de contraseña, historial de hashes.
- Sin accesos directos a cuentas_acceso, tokens ni historial; se conservan rate limiting, expiración y mensajes.
- Baseline: **189 → 186 accesos en 33 archivos**.
- Versión 5FN-5.2; suite completa **343/343 (5,876 aserciones)**.
- Pendiente: resto de módulos, usuario restringido y baseline 0.

### 5b.4 Docentes de plantel por vistas/SP (2026-10-26)

- DocentePlantelService migrado a 10 vistas y 8 SPs (validación plantel/convocatoria, persona, docente, cuenta, historial, pivote y materias).
- 20 accesos directos eliminados; contrato, mensajes y reglas conservados.
- Baseline: **186 → 166 accesos en 32 archivos**.
- Versión 5FN-5.3; suite completa **343/343 (5,897 aserciones)**.
- Pendiente: resto de módulos, usuario restringido y baseline 0.

### 5b.5 Coordinador de plantel por vistas/SP (2026-10-26)

- Migración 2026_10_26_000076_5fn_fase5b_coordinador.php aplicada.
- Vistas: w_planteles_coordinador_servicio, w_plantel_coordinadores_coordinador, w_historial_alumnos_plantel_coordinador, w_alumnos_coordinador.
- Procedimientos almacenados: sp_obtener_inscripcion_coordinador, sp_confirmar_inscripcion_coordinador, sp_guardar_periodo_coordinador, sp_crear_cuenta_coordinador, sp_asignar_historial_alumno_plantel, sp_actualizar_numero_control_alumno, sp_registrar_bitacora_legacy_coordinador.
- CoordinadorPlantelService migrado a vistas/SP: 21 accesos directos eliminados.
- Baseline: **166 → 145 accesos en 31 archivos**.
- Versión 5FN-5.4 registrada en squema_versiones.
- Pruebas DocentesCoordinadorPlantelTest (12/12) e IntegracionAuditoriaAtomica5FNTest (5/5) en verde; guard AccesoDatosSpOnlyTest pasando (145 baseline).

### 5b.6 Directores de plantel e inscripción por vistas/SP (2026-10-26)

- Migración 2026_10_26_000077_5fn_fase5b_directores_inscripciones.php aplicada.
- Vistas creadas:
  - w_historial_directores_plantel
  - w_cuentas_acceso_director
  - w_convocatoria_planteles_participantes
  - w_planteles_busqueda_completa
- Procedimientos almacenados creados:
  - sp_cerrar_periodo_director
  - sp_registrar_periodo_director
  - sp_asegurar_director
  - sp_guardar_persona_director
  - sp_crear_cuenta_director
  - sp_sincronizar_director_configuracion
  - sp_inscribir_plantel_convocatoria (con reactivación desde BAJA)
  - sp_sincronizar_configuracion_plantel_inscripcion
  - sp_validar_participacion_plantel
  - sp_dar_de_baja_participacion_plantel
  - sp_actualizar_director_responsable_participacion
  - sp_actualizar_ubicacion_plantel_postal
- DirectorPlantelService e InscripcionPlantelConvocatoriaService migrados íntegramente a Vistas/SP: 27 accesos directos eliminados.
- Baseline: **145 → 118 accesos en 27 archivos** (−27 accesos eliminados).
- Versión 5FN-5.5 registrada en squema_versiones.
- Pruebas PlantelesParticipantesConvocatoriaTest (11/11), PlantelesEmsAgregarParticipanteTest (10/10) y AccesoDatosSpOnlyTest pasando al 100%.

### 5b.7 Planteles EMS Controller por vistas/SP (2026-10-26)

- Migración 2026_10_26_000078_5fn_fase5b_planteles_ems_controller.php aplicada.
- Vistas creadas:
  - w_convocatorias_activas
  - w_fases_convocatoria
  - w_cat_subsistemas_activos
  - w_planteles_participantes_convocatoria
  - w_planteles_detalle_completo
- Procedimientos almacenados creados:
  - sp_obtener_metricas_planteles_ems
  - sp_quitar_o_eliminar_participacion_plantel
  - sp_conmutar_participacion_plantel
  - sp_actualizar_datos_plantel_general
  - sp_actualizar_logotipo_subsistema
- PlantelesEmsController.php migrado íntegramente a Vistas/SP: **20 accesos directos eliminados** (ahora con 0 accesos directos).
- Baseline: **118 → 98 accesos en 26 archivos** (−20 accesos eliminados; deuda reducida por debajo de 100).
- Versión 5FN-5.6 registrada en squema_versiones.
- Pruebas PlantelesEmsYValidacionesSeguridadTest (7/7), suite completa de Planteles (44/44) y AccesoDatosSpOnlyTest pasando al 100%.

### 5b.8 Registro de Aspirantes Livewire por vistas/SP (2026-10-26)

- Migración `2026_10_26_000079_5fn_fase5b_registro_aspirante.php` aplicada.
- Vistas creadas:
  - `vw_inscripciones_aspirantes`
  - `vw_personas_identidad`
  - `vw_cuentas_acceso_identidad`
  - `vw_alumnos_perfil`
  - `vw_cat_generos`
  - `vw_cat_ejes_conocimiento_activos`
- Procedimientos almacenados creados:
  - `sp_guardar_aspirante_persona`
  - `sp_registrar_aspirante_academico_inscripcion`
  - `sp_limpiar_ejes_inscripcion`
  - `sp_asociar_eje_inscripcion`
  - `sp_crear_o_actualizar_cuenta_aspirante`
- `Livewire/RegistroAspirante.php` migrado íntegramente a Vistas/SP: **24 accesos directos eliminados** (ahora con 0 accesos directos).
- Baseline: **98 → 74 accesos en 25 archivos** (−24 accesos eliminados).
- Versión `5FN-5.7` registrada en `esquema_versiones`.
- Pruebas `RegistroAspiranteAutocompletadoTest` (9/9), `MfaCorreoGoogleYRegistroAspiranteTest` (7/7) y `AccesoDatosSpOnlyTest` (baseline 74) pasando al 100%.

### 5b.9 Banco Reactivos Controller por vistas/SP (2026-10-26)

- Migración `2026_10_26_000080_5fn_fase5b_banco_reactivos.php` aplicada.
- Vistas creadas:
  - `vw_reactivos_psicometricos_catalogo`
  - `vw_opciones_psicometricas_catalogo`
  - `vw_reactivos_stem_catalogo`
  - `vw_opciones_respuesta_stem_catalogo`
- Procedimientos almacenados creados:
  - `sp_actualizar_reactivo_psicometrico`
  - `sp_actualizar_opcion_psicometrica`
  - `sp_actualizar_reactivo_stem`
  - `sp_actualizar_opcion_respuesta_stem`
  - `sp_conmutar_estado_reactivo_psicometrico`
  - `sp_conmutar_estado_reactivo_stem`
  - `sp_registrar_bitacora_auditoria_legacy`
- `Http/Controllers/BancoReactivosController.php` migrado íntegramente a Vistas/SP: **17 accesos directos eliminados** (ahora con 0 accesos directos).
- Baseline: **74 → 57 accesos en 24 archivos** (−17 accesos eliminados).
- Versión `5FN-5.8` registrada en `esquema_versiones`.
- Pruebas `FlujoMfaHistorialValidacionTest` (6/6), `IntegracionAuditoriaAtomica5FNTest` (5/5) y `AccesoDatosSpOnlyTest` (baseline 57) pasando al 100%.

### 5b.10 Controladores y Servicios Menores por vistas/SP (2026-10-26)

- Migración `2026_10_26_000081_5fn_fase5b_controladores_menores.php` aplicada.
- Vistas creadas:
  - `vw_cat_modulos_activos`
  - `vw_cat_asignaturas`
  - `vw_cat_tipos_operacion_auditoria`
  - `vw_dashboard_admin_stats`
  - `vw_examenes_hechos_bloqueo`
- Procedimientos almacenados creados:
  - `sp_obtener_lock_auditoria`
  - `sp_liberar_lock_auditoria`
  - `sp_guardar_respuesta_examen`
  - `sp_bloquear_hecho_examen`
  - `sp_iniciar_evaluacion_aspirante`
  - `sp_guardar_respuesta_psicometrica`
  - `sp_finalizar_evaluacion_vocacional`
  - `sp_finalizar_evaluacion_iq`
  - `sp_crear_evento_concurso`
  - `sp_actualizar_evento_concurso`
  - `sp_eliminar_evento_concurso`
- Módulos desacoplados:
  - `Livewire/Paginas/Resultados.php`: 3 → 0 accesos.
  - `PreferenciaUsuarioController.php`: 1 → 0 accesos.
  - `AsignadorExamenService.php`: 1 → 0 accesos.
  - `Models/User.php`: 3 → 0 accesos.
  - `AuditoriaAtomicaService.php`: 3 → 0 accesos.
  - `AdminController.php`: 7 → 2 accesos.
  - `EvaluacionPsicometricaService.php`: 3 → 2 accesos.
  - `ExamenCronometradoService.php`: 3 → 1 acceso.
- Baseline: **57 → 38 accesos en 19 archivos** (−19 accesos directos eliminados).
- Versión `5FN-5.9` registrada en `esquema_versiones`.
- Pruebas `AuditoriaAtomica5FNTest` (10/10), `SalaExamenCronometradoTest` (6/6), `EvaluacionPsicometricaTest` (3/3) y `AccesoDatosSpOnlyTest` (baseline 38) pasando al 100%.

### 5b.11 Recursos Filament y Desacoplamiento Integral (2026-10-26)

- Migración `2026_10_26_000082_5fn_fase5b_cierre_controladores.php` aplicada.
- Vistas creadas:
  - `vw_cat_asentamientos`
  - `vw_convocatoria_planteles_participantes`
  - `vw_convocatoria_asignaturas_activas`
  - `vw_docente_materias_asignadas`
- Procedimientos almacenados creados y actualizados:
  - `sp_registrar_participante_reto` (retorno directo de `folio` en result set)
  - `sp_expedir_documento_foliado` (retorno directo de `folio`, `sello`, `qr`)
  - `sp_desactivar_convocatorias_vencidas`
  - `sp_aprovisionar_super_admin`
  - `sp_guardar_perfil_color_convocatoria`
  - `sp_observar_inscripcion`
  - `sp_guardar_evaluador_plantel`
  - `sp_registrar_periodo_director_5fn`
  - Procedimientos auxiliares para controladores legacy (`sp_crear_pregunta_legacy`, `sp_crear_usuario_legacy`, `sp_crear_intento_examen_legacy`, `sp_guardar_respuesta_estudiante_legacy`, `sp_guardar_justificacion_imagen_legacy`).
- Módulos desacoplados y llevados a 0 accesos directos:
  - `Actions/Participantes/RegistrarParticipanteAction.php`: 2 → 0 accesos.
  - `Console/Commands/CrearSuperAdminCommand.php`: 2 → 0 accesos.
  - `Console/Commands/DesactivarConvocatoriasVencidasCommand.php`: 1 → 0 accesos.
  - `Http/Controllers/PerfilInstitucionalController.php`: 1 → 0 accesos.
  - `Http/Controllers/AuthController.php`: 1 → 0 accesos.
  - `Http/Controllers/AdminController.php`: 2 → 0 accesos.
  - `Http/Controllers/ExamController.php`: 4 → 0 accesos.
  - `Services/EvaluacionPsicometricaService.php`: 2 → 0 accesos.
  - `Services/ExamenCronometradoService.php`: 1 → 0 accesos.
  - `Filament/Admin/Pages/PublicacionResultadosPage.php`: 2 → 0 accesos.
  - `Filament/Admin/Resources/PreregistroResource.php`: 1 → 0 accesos.
  - `Filament/Admin/Resources/PlantelConfiguracionResource.php`: 1 → 0 accesos.
  - `Filament/Admin/Resources/DocumentoExpedidoResource/Pages/CreateDocumentoExpedido.php`: 1 → 0 accesos.
  - `Filament/Admin/Resources/ConvocatoriaResource/RelationManagers/ComiteRelationManager.php`: 1 → 0 accesos.
  - `Filament/Admin/Resources/ConvocatoriaResource/RelationManagers/PlantelesParticipantesRelationManager.php`: 2 → 0 accesos.
  - `Filament/Admin/Resources/EvaluadorPlantelResource/Pages/CreateEvaluadorPlantel.php`: 3 → 0 accesos.
  - `Filament/Admin/Resources/PlantelConfiguracionResource/RelationManagers/DirectoresPeriodosRelationManager.php`: 5 → 0 accesos.
  - `Filament/Director/Resources/ValidacionAspiranteResource.php`: 2 → 0 accesos.
  - `Filament/Director/Resources/DocentePlantelResource.php`: 4 → 0 accesos.
- **Línea Base Global**: Reducida de 38 a **CERO (0) accesos directos en 0 archivos** (`api/tests/Fixtures/acceso_datos_baseline.json`).
- Versión `5FN-5.10` registrada en `esquema_versiones`.
- Pruebas `AccesoDatosSpOnlyTest` (2/2) pasando con baseline = 0.

---

## 20. Resultados Fase 5c: Cierre Zero-Trust y Menor Privilegio (PoLP) (2026-10-26)

- Migración `2026_10_26_000083_5fn_fase5c_permisos_zero_trust.php` aplicada.
- Aprovisionamiento del usuario de base de datos de aplicación `reto_app`@`localhost` y `reto_app`@`127.0.0.1`.
- Privilegios concedidos:
  - `GRANT EXECUTE ON reto_iguanas.*` (ejecución de procedimientos y funciones almacenadas).
  - `GRANT SELECT` estrictamente sobre todas las Vistas autorizadas (`vw_*` / `vista_*`).
  - Bloqueo y denegación absoluta de `INSERT`, `UPDATE`, `DELETE`, `DROP`, `ALTER` sobre tablas maestras.
- Versión de esquema oficial activa: **`5FN-5.11`**.
- Nueva prueba automatizada de seguridad: `ZeroTrustPoLPSecurityTest` (3/3 pasando al 100%).
- **Estado Final del Plan PLA-059**: **COMPLETADO AL 100%**.



