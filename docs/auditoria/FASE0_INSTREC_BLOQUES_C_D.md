# FASE 0 — Matriz de Conciliación: Bloques C y D (`docs/Instrec/`) vs BD Real `reto_iguanas_v2` y Repositorio Laravel 13

| Control Documental | Detalle |
| :--- | :--- |
| **Compuerta** | **Gate 0 — Auditoría Obligatoria Solo Lectura (Bloques C y D · Paquete Maestro v3.4)** |
| **Fecha de Auditoría** | 2026-12-04 |
| **Responsable** | Auditor Fase 0 (`instrec-fase0-cd`) |
| **Fuentes Auditadas** | `docs/Instrec/03_Pruebas_Carga_1090_Ranking_Auditoria/` (`C01`..`C06`) y `docs/Instrec/04_Rutas_Listas_Repositorio_Laravel13/` |
| **Base de Datos Auditada** | `reto_iguanas_v2` (`10.4.32-MariaDB`, `utf8mb4_unicode_ci`, compatible MySQL 8) |
| **Codebase Auditado** | `c:\xampp\htdocs\retoiguana\api` (Laravel 13.40.0 · PHP 8.3.36 · Filament 5.11.2 · Livewire 4.4.8 · PHPUnit 12.0 · Vite 8) |
| **Guardia Arquitectónica** | `AccesoDatosSpOnlyTest` (baseline `0` en `api/tests/Fixtures/acceso_datos_baseline.json`) |
| **Estado Gate 0** | **APROBADO CON ADAPTACIONES OBLIGATORIAS** (cero modificaciones de código/BD ejecutadas en Fase 0) |

---

## 1. Resumen Ejecutivo de Hallazgos Críticos

1. **Bloque C vs Bloque D (Integridad de Copias):**
   Se verificó por hash SHA-256 que los 4 artefactos ejecutables en `04_Rutas_Listas_Repositorio_Laravel13/` son **idénticos byte a byte** a `C03`–`C06` en `03_Pruebas_Carga_1090_Ranking_Auditoria/`:
   - `C03_reto_iguana_1090.js` == `tests/load/reto_iguana_1090.js` (`True`)
   - `C04_SandboxLoad1090Seeder.php` == `database/seeders/SandboxLoad1090Seeder.php` (`True`)
   - `C05_RetoIguanaDestructiveAuditTest.php` == `tests/Feature/RetoIguanaDestructiveAuditTest.php` (`True`)
   - `C06_audit_and_ranking_verifier.py` == `tools/audit_and_ranking_verifier.py` (`True`)
   - Adicionalmente, Bloque D incluye `.agent/rules/reto-iguana-master-rules.md` (9 líneas), el cual debe consolidarse en `.agents/rules/` (directorio activo del proyecto) sin duplicar ni contradecir `reglas-retoiguana.md` ni `reto-iguana-reconocimientos-v3.4.md`.

2. **Incompatibilidad de Collation con MariaDB 10.4.32:**
   `C02_Motor_Ranking_y_Auditoria_MySQL8.sql` declara `COLLATE=utf8mb4_0900_ai_ci`, el cual **no existe en MariaDB 10.4.32** (`ERROR 1273: Unknown collation`). Toda tabla y rutina nueva debe usar `COLLATE=utf8mb4_unicode_ci` para compatibilidad simultánea en desarrollo Windows (MariaDB 10.4) y producción Linux (MySQL 8.0+).

3. **Divergencia Estructural de PKs, FKs y Nombres de Tabla:**
   Los artefactos `C02`, `C04`, `C05` y `C06` fueron redactados contra un esquema genérico (`convocatorias.id CHAR(26)`, `users`, `planteles_ems`, `cat_ejes_tematicos`, `evaluaciones_intentos`, `examen_reactivos_asignados`, `respuestas_participante`, `evaluacion_apelaciones`, `documentos_emitidos`). En `reto_iguanas_v2` el dominio real usa **claves naturales en español** (`codigo_convocatoria VARCHAR(20)`, `clave_plantel VARCHAR(30)`, `codigo_eje VARCHAR(20)`, `curp CHAR(18)`, `folio_examen VARCHAR(30)`, `clave_reactivo VARCHAR(25)`, `codigo_estado = 'APRO'`).

4. **Divergencia de Rutas API (`/api/v1/*`) y Zonas Intocables:**
   - `/login` (`LoginWebController`) y `landing-home` (`/`) están **protegidos e intocables**.
   - Las rutas propuestas por `C03`/`C05` (`/api/v1/auth/sandbox-login`, `/api/v1/examen/iniciar`, `/api/v1/examen/responder`, `/api/v1/examen/finalizar`, `/api/v1/examen/evidencia`) **no existen hoy** en `api/routes/api.php` ni `api/routes/web.php`.
   - Existen rutas equivalentes reales (`/api/login`, `/api/examen/iniciar`, `/api/examen/{examId}/respuesta`, `/api/examen/{examId}/justificacion`, `/api/examen/{examId}/enviar`, y `/dashboard/examen/*`). Se requiere una fachada API `/api/v1/*` delgada que delegue a servicios SP-Only sin alterar `/login`, `landing-home` ni el flujo productivo existente.

5. **Framework de Pruebas (`PHPUnit 12` vs `Pest`):**
   `api/composer.json` tiene `phpunit/phpunit: ^12.0` y **NO tiene instalado `pestphp/pest`**. `C05_RetoIguanaDestructiveAuditTest.php` está escrito en sintaxis funcional Pest (`test('...', fn)` / `expect(...)`). Para correr en verde con `php artisan test` sin añadir dependencias innecesarias, debe adaptarse a clase PHPUnit 12 (`declare(strict_types=1); class RetoIguanaDestructiveAuditTest extends TestCase`).

6. **Guardia `AccesoDatosSpOnlyTest` (Baseline = `0`):**
   `AccesoDatosSpOnly::escanear(app_path())` bloquea cualquier `DB::table('tabla_base')` o mutación Eloquent directa en `api/app/`. Por tanto, todo controlador/servicio nuevo para `/api/v1/auth/sandbox-login`, `/api/v1/examen/*` y el motor de ranking **debe leer exclusivamente de vistas `vw_*` y escribir exclusivamente mediante `CALL sp_*`**. (`database/seeders/` queda fuera de `app_path()`, pero se recomienda igualmente encapsular escrituras críticas en SPs).

7. **Estado del Entorno Local (Python y k6):**
   - **Python:** `Python 3.12.5` (64-bit, Windows) — **DISPONIBLE**.
   - **Paquetes Python MySQL / Analítica:** `pymysql` (`False`), `mysql-connector-python` (`False`), `MySQLdb` (`False`), `pandas` (`False`), `numpy` (`False`), `pytest` (`False`), `fastapi` (`False`), `sqlalchemy` (`False`) — **NINGUNO INSTALADO** en el intérprete global ni existe `.venv` en el repositorio.
   - **k6:** **NO INSTALADO** (`NOT FOUND` en `PATH`).

---

## 2. Puntos Clave Extraídos de `C01_Especificacion_Maestra_Pruebas_1090_Ranking_y_Stack_Apache.docx`

- **Identificación:** `ITNN-RI-QA-1090-V3.4` (v3.4, Diciembre 2026), alcance exclusivo Reto Iguana (sin InnovaTec).
- **Perfil de Carga Objetivo (`1,090 VUs`):** Rampa `0 -> 250 (1m) -> 600 (2m) -> 1,090 (2m) -> meseta 1,090 (6m) -> 0 (1m)`.
- **Umbrales Go/No-Go:**
  - Errores HTTP `5xx` y `419 CSRF`: **`0` (`0.00%`)**.
  - Tasa de fallo HTTP (`http_req_failed`): **`< 0.1%` (`rate<0.001`)**.
  - Latencia al guardar respuesta (`answer_submit_duration_ms`): **`p95 < 450 ms`**, **`p99 < 900 ms`**.
  - Tasa de idempotencia (`idempotency_ok_rate`): **`> 99%`**.
  - Controles forenses Python (`FOR-01`..`FOR-07`): **`0` anomalías**.
  - Conciliación Ranking MySQL vs Python: **`100%` coincidencia exacta** en posiciones y desempates.
- **16 Vectores de Falla y Blindaje Obligatorio:**
  - **Infraestructura (`ING-01`..`ING-04`):** Rate-limit compuesto por `(usuario + clave_plantel)` bajo NAT escolar; sesiones/caché en Redis (sin disco en producción); bloqueo HTTP `409` en sesión concurrente con bitácora inmutable; aislamiento estricto `es_sandbox = 1` en vistas productivas.
  - **Usuario/Examen (`USR-01`..`USR-06`):** `X-Idempotency-Key` + `UNIQUE (folio_examen, clave_reactivo)`; guardado atómico `1x1`; reloj 100% en servidor (rechazo `422` post-expiración); validación estricta de pertenencia del reactivo al examen (`examenes_reactivos`, rechazo `403`/`422`); validación `finfo` MIME real + re-codificación en evidencias (rechazo `422` de PHP disfrazado de JPG); trigger SQL de inmutabilidad cuando el examen ya está cerrado (`fecha_finalizacion IS NOT NULL`).
  - **Plantel/Equidad (`PLT-01`..`PLT-05`):** Pre-vuelo `sp_auditar_cobertura_banco` (`>= 25` reactivos externos por eje); exclusión estricta `clave_plantel_autor <> clave_plantel_alumno`; equidad de complejidad/peso; DTOs sin `es_correcta` ni `justificacion`/`respuesta_esperada`; bloqueo ABAC anti-conflicto de interés evaluador-plantel en apelaciones/dictámenes.
  - **Ranking (`RNK-01`):** Bloqueo de consolidación si existen apelaciones abiertas + umbral mínimo parametrizable (`>= 10` alumnos por plantel) para *Mejor Plantel del Evento*.
- **Motor de Ranking Multi-Nivel (4 niveles + desempate determinista):**
  1. `PLANTEL` (Ranking Interno por Plantel EMS).
  2. `SUBSISTEMA` (Ranking por Subsistema Educativo).
  3. `GLOBAL_PERSONAL` (Top Global y Campeón Personal Absoluto con pesos Fase 1 / Fase 2 parametrizados).
  4. `MEJOR_PLANTEL` (umbral `>= 10` alumnos) y `SUBSISTEMA_CAMPEON`.
  - **Orden de desempate:** `puntaje_ponderado DESC`, `aciertos_alta_complejidad DESC`, `tiempo_efectivo_ms ASC`, `menor_penalizacion_incidencias ASC` / `curp ASC`.
- **Stack Nativo Obligatorio (Sin Docker / Sin Nginx):** Apache 2.4 (`mpm_event`, `MaxRequestWorkers 1536`) + PHP-FPM 8.3/8.4 (`pm.max_children = 160`, OPcache 256M) + MySQL 8.0 (`innodb_buffer_pool_size = 6G`, `max_connections = 600`+; ya cubierto y superado en `PLA-156`) + Redis.
- **Secuencia Go/No-Go (4 pasos):** Seeder `1090` -> Suite Destructiva -> Carga `k6` -> Verificador Forense Python.

---

## 3. Matriz de Conciliación Detallada: `C02_Motor_Ranking_y_Auditoria_MySQL8.sql` vs `reto_iguanas_v2`

| Objeto en `C02` | Estado en `reto_iguanas_v2` | Brecha Detectada | Adaptación Obligatoria (0 ENUM, 0 AUTO_INCREMENT, SP-Only) |
| :--- | :--- | :--- | :--- |
| `COLLATE=utf8mb4_0900_ai_ci` | Inexistente en MariaDB 10.4.32 | Falla con `ERROR 1273` al migrar en XAMPP | Reemplazar por `COLLATE=utf8mb4_unicode_ci` en todas las tablas nuevas. |
| `cat_niveles_ranking` | No existe | Tabla nueva limpia (PK natural `codigo VARCHAR(32)`) | **CREAR** con `utf8mb4_unicode_ci` y exponer vista `vw_cat_niveles_ranking`. |
| `ranking_reglas_convocatoria` | No existe | `convocatoria_id CHAR(26)` no empata con PK real `convocatorias.codigo_convocatoria VARCHAR(20)` | **CREAR** usando `codigo_convocatoria VARCHAR(20) NOT NULL` con FK a `convocatorias(codigo_convocatoria) ON UPDATE CASCADE ON DELETE RESTRICT`, PK `id CHAR(26)` ULID. Exponer `vw_ranking_reglas_convocatoria` + `sp_ranking_guardar_reglas_convocatoria`. |
| `ranking_snapshots` | No existe (`vista_ranking_planteles` es vista legacy simple) | `convocatoria_id CHAR(26)`, `plantel_clave_cct VARCHAR(16)`, `subsistema_codigo VARCHAR(32)` no empatan con `codigo_convocatoria VARCHAR(20)`, `clave_plantel VARCHAR(30)`, `cve_subsistema VARCHAR(50)` | **CREAR** con tipos reales: `codigo_convocatoria VARCHAR(20)`, `participante_curp CHAR(18)`, `clave_plantel VARCHAR(30)`, `codigo_subsistema VARCHAR(50)`, PK `id CHAR(26)` ULID, FKs a `convocatorias`, `cat_niveles_ranking`, `personas` (nullable para agregados de plantel/subsistema), `planteles_medio_superior` (nullable). |
| `convocatorias.is_sandbox` | **Columna NO existe** en `convocatorias` | C02, C04, C05 y C06 filtran por `is_sandbox = 0/1` | **AGREGAR** columna `es_sandbox TINYINT(1) NOT NULL DEFAULT 0` en `convocatorias` (español según Regla #4) + índice `idx_conv_sandbox (es_sandbox, activo)`. Actualizar `vw_convocatorias_activas` para excluir `es_sandbox = 1`. |
| `vw_ranking_plantel_vigente` / `vw_ranking_global_vigente` | No existen | Referencian columnas de `ranking_snapshots` | **CREAR** usando `codigo_convocatoria`, `clave_plantel`, `participante_curp`, `codigo_subsistema` y filtrando `c.es_sandbox = 0` mediante `JOIN convocatorias c`. Agregar también `vw_ranking_subsistema_vigente` y `vw_ranking_mejor_plantel_vigente`. |
| `vw_resultados_evaluacion_consolidables` | **NO existe** (referenciada por `C02` y `C06`) | C02 la consume en `sp_consolidar_snapshot_ranking` y C06 en Pandas/Python | **CREAR** sobre `examenes_hechos h` + `inscripciones i` + `planteles_medio_superior p` + `convocatorias c` + agregación de `respuestas_alumnos ra` + `reactivos r`: expone `codigo_convocatoria`, `es_sandbox`, `participante_curp` (`h.curp`), `clave_plantel` (`h.clave_plantel`), `codigo_subsistema` (`p.codigo_subsistema`), `puntaje_ponderado` (`COALESCE(h.calificacion_obtenida, 0)`), `aciertos_alta_complejidad` (`SUM(ra.es_correcta = 1 AND r.nivel_dificultad >= 3)`), `tiempo_efectivo_ms` (`GREATEST(0, COALESCE(TIMESTAMPDIFF(SECOND, h.fecha_inicio, h.fecha_finalizacion), 0) * 1000)`), filtrando `h.codigo_estado IN ('ENTR','EVAL')`. |
| `evaluacion_apelaciones` | **NO existe** (existe `dictamenes_doble_arbitro` con `codigo_estado_dictamen`) | C02 (`RNK-01`) y C06 (`FOR-05`, `FOR-06`) la consultan directamente | **CREAR** catálogo `cat_estados_apelacion` (`ABIERTA`, `EN_REVISION`, `RESUELTA`, `DESECHADA`) + tabla `evaluacion_apelaciones` (PK `id CHAR(26)`, `codigo_convocatoria VARCHAR(20)`, `folio_examen VARCHAR(30)`, `curp_alumno CHAR(18)`, `clave_plantel_alumno VARCHAR(30)`, `curp_evaluador CHAR(18) NULL`, `clave_plantel_evaluador VARCHAR(30) NULL`, `codigo_estado VARCHAR(24)` FK a `cat_estados_apelacion`, `CONSTRAINT chk_apelacion_abac CHECK (clave_plantel_evaluador IS NULL OR clave_plantel_evaluador <> clave_plantel_alumno)`) + vista `vw_evaluacion_apelaciones` + SP `sp_registrar_apelacion_examen` / `sp_resolver_apelacion_examen`. |
| `sp_auditar_cobertura_banco` | No existe | Usa `planteles_ems`, `cat_ejes_tematicos`, `r.id`, `r.convocatoria_id`, `r.eje_tematico_cod`, `r.estado_cod = 'APROBADO'`, `r.deleted_at`, `r.plantel_autor_cct` | **ADAPTAR** a esquema real: `FROM planteles_medio_superior p` (acotado a `convocatoria_planteles_participantes` de `p_codigo_convocatoria` para no cruzar los 13,657 planteles nacionales) `CROSS JOIN cat_ejes_conocimiento e` (activos en `convocatoria_ejes`) `LEFT JOIN asignaturas a ON a.codigo_eje = e.codigo_eje` `LEFT JOIN reactivos r ON r.codigo_asignatura = a.codigo_asignatura AND r.codigo_estado = 'APRO' AND r.clave_plantel_autor <> p.clave_plantel`. |
| `sp_consolidar_snapshot_ranking` | No existe | Solo inserta `GLOBAL_PERSONAL` (omite `PLANTEL`, `SUBSISTEMA`, `MEJOR_PLANTEL`, `SUBSISTEMA_CAMPEON`) y usa `p_convocatoria_id CHAR(26)` | **ADAPTAR Y COMPLETAR**: parámetro `p_codigo_convocatoria VARCHAR(20)`, `p_actor_curp CHAR(18)`; validar `RNK-01` (bloqueo si hay apelaciones `ABIERTA`/`EN_REVISION` o `dictamenes_doble_arbitro` pendientes); bloquear consolidación productiva si `es_sandbox = 1` (o exigir bandera explícita solo en entorno sandbox); poblar los 5 códigos de `cat_niveles_ranking` aplicando `ROW_NUMBER()` y umbral `>= umbral_minimo_plantel` en `MEJOR_PLANTEL`. |
| Trigger USR-06 (inmutabilidad post-cierre) | **NO existe** ningún trigger en `respuestas_alumnos` ni `examenes_hechos` | Requerido por `C01` (`USR-06`), `C05` y `C06` (`FOR-03`) | **CREAR** triggers `trg_respuestas_alumnos_bloqueo_insert` y `trg_respuestas_alumnos_bloqueo_update` que lancen `SQLSTATE '45000'` (`USR-06: Examen cerrado o expirado; respuestas inmutables`) cuando el `examenes_hechos` asociado tenga `fecha_finalizacion IS NOT NULL` o `codigo_estado IN ('ENTR','EVAL','EXPI')`. |

---

## 4. Matriz de Conciliación: Rutas y Contratos (`C03` k6 y `C05` Auditoría Destructiva) vs `api/routes/api.php` y `web.php`

### 4.1 Mapeo de Endpoints

| Endpoint en `C03` / `C05` | ¿Existe hoy? | Ruta Real Equivalente en Repo | Adaptación Requerida (Sin tocar `/login` ni `landing-home`) |
| :--- | :--- | :--- | :--- |
| `POST /api/v1/auth/sandbox-login` | **NO** | `POST /api/login` (`AuthController@login`) · Web `/login` (INTOCABLE) | Crear `POST /api/v1/auth/sandbox-login` en `api/routes/api.php` bajo `Route::prefix('v1')`, habilitado **exclusivamente** cuando `config('app.sandbox_enabled') === true` y validando que la cuenta pertenezca a `SBOX*`/`DEMO*` (`es_sandbox`). Aplicar rate-limiter dedicado `sandbox-nat-login` con clave `($identificador . '|' . $clavePlantel)` (**ING-01**). Emitir JWT (`Tymon\JWTAuth`) y validar sesión única por `device_fingerprint` vía `AutenticacionSesionUnicaService` devolviendo **HTTP `409`** + registro inmutable en `bitacora_auditoria_sistema` si ya existe dispositivo distinto activo (**ING-03**). |
| `POST /api/v1/examen/iniciar` | **NO** | `POST /api/examen/iniciar` (`ExamController@iniciar`) y `POST /dashboard/examen/iniciar` | Crear fachada `POST /api/v1/examen/iniciar` (`middleware(['auth:api', 'throttle:api-examen'])`) que invoque `sp_iniciar_examen` / `sp_asegurar_asignacion_examen`, filtrando estrictamente `clave_plantel_autor <> clave_plantel_alumno` (**PLT-02**) y devolviendo DTO sanitizado (`intento_id` = `folio_examen`, `reactivos` con `id` = `clave_reactivo`, `opciones` con `id` = `letra_opcion`) **sin** `es_correcta`, `respuesta_esperada` ni `justificacion` (**PLT-04**). |
| `POST /api/v1/examen/responder` | **NO** | `POST /api/examen/{examId}/respuesta` (`ExamController@guardarRespuesta`) y `POST /dashboard/examen/guardar-respuesta` | Crear fachada `POST /api/v1/examen/responder` (`middleware(['auth:api', 'throttle:api-examen'])`): 1) Leer `X-Idempotency-Key` en caché (`Cache::lock` / Redis) para retornar respuesta idempotente sin duplicar (**USR-01**); 2) Validar en servidor pertenencia `(folio_examen, clave_reactivo)` en `vw_examenes_asignados` / `examenes_reactivos` (**USR-04**); 3) Validar reloj del servidor (`NOW() <= fecha_inicio + duracion_minutos`) y estado `INIC` devolviendo `409`/`422` si expiró o cerró (**USR-03** / **USR-06**); 4) Persistir vía `CALL sp_guardar_respuesta_alumno(...)` (PK natural `(folio_examen, clave_reactivo)`). |
| `POST /api/v1/examen/finalizar` | **NO** | `POST /api/examen/{examId}/enviar` (`ExamController@enviar`) y `POST /dashboard/examen/finalizar` | Crear fachada `POST /api/v1/examen/finalizar` que invoque `CALL sp_finalizar_examen(...)`, fije `fecha_finalizacion = NOW()` y transicione a `ENTR`/`EVAL` (activando bloqueo inmutable **USR-06**). |
| `POST /api/v1/examen/evidencia` | **NO** | `POST /api/examen/{examId}/justificacion` (`ExamController@subirJustificacion`) | Crear fachada `POST /api/v1/examen/evidencia` con validación estricta `finfo` (`mime_content_type` real en `image/jpeg`, `image/png`, `image/webp`), verificación `getimagesize()` / rechazo de firma `<?php`, almacenamiento en disco privado (`storage/app/private/evidencias/`) y registro de `hash_sha256_evidencia` vía `CALL sp_guardar_evidencia_respuesta_hash(...)` (**USR-05**). |

### 4.2 Auditoría de Rate-Limiters Actuales (`AppServiceProvider.php`)

- `login-plataforma`: `Limit::perMinute(15)->by(($request->ip() ?? '0.0.0.0') . '|' . $identificador)`. Ya incorpora `$identificador`, evitando que un alumno bloquee a otro tras el mismo NAT escolar (`ING-01`). Para `sandbox-login` se añadirá además `clave_plantel` y techo adecuado para ráfagas de 1,090 VUs.
- `api-examen`: `Limit::perMinute(240)->by('examen|' . ($request->user()?->curp ?? $request->ip()))`. Clave por `curp` (independiente de IP NAT) con holgura suficiente para 10–30 reactivos por examen + reintentos idempotentes.

---

## 5. Matriz de Conciliación: `C04_SandboxLoad1090Seeder.php`, `C05_RetoIguanaDestructiveAuditTest.php` y `C06_audit_and_ranking_verifier.py`

### 5.1 `C04_SandboxLoad1090Seeder.php`

| Referencia en `C04` | Realidad en `reto_iguanas_v2` | Adaptación Obligatoria |
| :--- | :--- | :--- |
| `convocatorias` (`id`, `is_sandbox`, `estado_cod`) | `codigo_convocatoria VARCHAR(20)` (ej. `SBOX-LOAD-1090`), `es_sandbox TINYINT(1)`, `activo`, `fecha_inicio_inscripcion`, `fecha_cierre_inscripcion`, `fecha_evento` | Insertar convocatoria con PK natural `SBOX-LOAD-1090`, `es_sandbox = 1`, `activo = 1`, fechas vigentes, e inscribir los 20 planteles en `convocatoria_planteles_participantes` y ejes en `convocatoria_ejes`. |
| `vw_planteles_activos` | **NO existe** (existe `vw_planteles_detalle_completo` y `vw_estado_situacional_planteles_activos`; `13,657` planteles activos) | Leer 20 planteles reales activos desde `vw_planteles_detalle_completo` (con `codigo_subsistema` válido) o crear alias `vw_planteles_activos`. |
| `cat_ejes_tematicos` | **NO existe** -> real: `cat_ejes_conocimiento` (`MAT`, `FIS`, `QUI`, `BIO`, `ADM`, `MATEMATICAS`) + `asignaturas` | Leer desde `vw_cat_ejes_conocimiento_activos` y resolver `codigo_asignatura` por eje en `vw_cat_asignaturas`. |
| `reactivos` (`id`, `convocatoria_id`, `eje_tematico_cod`, `plantel_autor_cct`, `nivel_complejidad_cod`, `factor_peso`, `estado_cod='APROBADO'`) | PK `clave_reactivo VARCHAR(25)`, `codigo_asignatura`, `curp_autor`, `clave_plantel_autor`, `codigo_subsistema_autor`, `planteamiento`, `nivel_dificultad` (`1..3`), `codigo_tipo_pregunta`, `codigo_estado = 'APRO'` | Generar `clave_reactivo` natural (`SBOX-R-{plt}-{eje}-{n}`), autor docente sandbox (`SBOXDOC...`), `codigo_estado = 'APRO'`, `nivel_dificultad` (`1`, `2`, `3`) y **sembrar 4 filas en `opciones_respuesta` (`A`, `B`, `C`, `D`, una con `es_correcta = 1`)** por reactivo (C04 original omitía las opciones, lo que rompería `C03` línea 110!). |
| `users` (`id`, `curp`, `name`, `email`, `password`, `plantel_clave_cct`, `is_sandbox`) | No existe tabla `users` física; identidad normalizada en `personas` (`curp`) + `alumnos` (`curp`) + `cuentas_acceso` (`curp`, `correo_acceso`, `contrasena_hash`, `codigo_rol = 'ALUM'`) + `historial_alumnos_plantel` + `inscripciones` + `inscripciones_ejes` | Sembrar los 1,090 alumnos respetando 5FN: `personas` -> `alumnos` -> `cuentas_acceso` -> `historial_alumnos_plantel` -> `inscripciones` -> `inscripciones_ejes` (dejando el plantel #20 con exactamente 6 alumnos para probar umbral `< 10`). Usar `SBOX%06dHNTRR%02d` (verificar exactamente 18 chars: `SBOX` 4 + `000001` 6 + `HNTRR` 5 + `01` 2 = **17 chars** -> **BUG EN C04!** Corregir a `sprintf('SBOX%06dHNTNRR%02d', $i, $i % 99)` = 18 chars exactos!). |
| `tests/load/sandbox_1090_students.json` | En este repo Laravel vive bajo `api/` (`base_path()` = `c:\xampp\htdocs\retoiguana\api`) | Exportar a `api/tests/load/sandbox_1090_students.json` (y asegurar que `reto_iguana_1090.js` resida en `api/tests/load/reto_iguana_1090.js`) y agregar a `.gitignore` el JSON generado con credenciales sandbox. |

### 5.2 `C05_RetoIguanaDestructiveAuditTest.php`

| Aspecto en `C05` | Brecha Detectada | Adaptación Obligatoria |
| :--- | :--- | :--- |
| Sintaxis Pest (`test(...)`, `expect(...)`) | `composer.json` usa **PHPUnit 12**, sin `pestphp/pest` | Reescribir en clase `Tests\Feature\RetoIguanaDestructiveAuditTest extends TestCase` con `declare(strict_types=1);` y aserciones `$this->assert*` (o `#[Test]`). |
| Dependencia de datos pre-sembrados sin setup | Asume que `sandbox.alumno.0001..0015` y ULIDs hardcoded (`01JTESTINTENTO...`) existen en BD | Crear fixtures autocontenidos (o invocar helper de sandbox ligero en `setUp()`/`tearDown()` con limpieza determinista) para que el test sea 100% reproducible en `php artisan test`. |
| `ING-04` consulta `convocatorias.id` e `is_sandbox` | Reales: `convocatorias.codigo_convocatoria` y `es_sandbox` | Consultar `vw_ranking_global_vigente` filtrando `codigo_convocatoria` de convocatorias con `es_sandbox = 1`. |
| `RNK-01` llama `sp_consolidar_snapshot_ranking('01JCONVCONAPELACIONABIERTA', ...)` | Parámetro real `VARCHAR(20)` + necesita fila real en `evaluacion_apelaciones` en estado `ABIERTA` | Sembrar convocatoria temporal + apelación `ABIERTA`, invocar `CALL sp_consolidar_snapshot_ranking(?, ?)` y esperar `QueryException` con código `RNK-01`. |
| `USR-01`, `PLT-02`, `USR-03`/`USR-06`, `USR-05` | Sin token JWT autenticado en `C05` original (daría `401` antes de probar la regla) | Autenticar con `withToken($token)` obtenido de `/api/v1/auth/sandbox-login` en cada caso que requiere sesión de alumno. |

### 5.3 `C06_audit_and_ranking_verifier.py`

| Control / Sección en `C06` | Tabla/Columna en `C06` | Equivalente Real en `reto_iguanas_v2` |
| :--- | :--- | :--- |
| Conexión DB | `DB_DATABASE = reto_iguana_itnn`, `mysql.connector` | Default `reto_iguanas_v2`, soportar `pymysql` y `mysql.connector` (con fallback claro), mantener `SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ` + `START TRANSACTION READ ONLY`. |
| **FOR-01** (0 respuestas duplicadas) | `respuestas_participante (intento_id, reactivo_id, convocatoria_id)` | `respuestas_alumnos ra JOIN examenes_hechos h ON h.folio_examen = ra.folio_examen WHERE h.codigo_convocatoria = %s GROUP BY ra.folio_examen, ra.clave_reactivo HAVING COUNT(*) > 1`. |
| **FOR-02** (0 reactivos del mismo plantel PLT-02) | `examen_reactivos_asignados`, `reactivos.plantel_autor_cct`, `evaluaciones_intentos.plantel_clave_cct` | `examenes_reactivos er JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo JOIN examenes_hechos h ON h.folio_examen = er.folio_examen WHERE h.codigo_convocatoria = %s AND r.clave_plantel_autor = h.clave_plantel`. |
| **FOR-03** (0 respuestas post-cierre USR-06) | `respuestas_participante.created_at > evaluaciones_intentos.cerrado_at` | `respuestas_alumnos ra JOIN examenes_hechos h ON h.folio_examen = ra.folio_examen WHERE h.codigo_convocatoria = %s AND h.fecha_finalizacion IS NOT NULL AND ra.fecha_registro > h.fecha_finalizacion`. |
| **FOR-04** (0 contaminación sandbox en ranking ING-04) | `ranking_snapshots.convocatoria_id` + `convocatorias.is_sandbox` | `ranking_snapshots rs JOIN convocatorias c ON c.codigo_convocatoria = rs.codigo_convocatoria WHERE rs.codigo_convocatoria = %s AND c.es_sandbox = 1`. |
| **FOR-05** (0 conflicto de interés en apelaciones PLT-05) | `evaluacion_apelaciones (evaluador_plantel_cct = alumno_plantel_cct)` | `evaluacion_apelaciones ap WHERE ap.codigo_convocatoria = %s AND ap.clave_plantel_evaluador IS NOT NULL AND ap.clave_plantel_evaluador = ap.clave_plantel_alumno`. |
| **FOR-06** (0 apelaciones abiertas RNK-01) | `evaluacion_apelaciones.estado_cod IN ('ABIERTA','EN_REVISION')` | `evaluacion_apelaciones WHERE codigo_convocatoria = %s AND codigo_estado IN ('ABIERTA','EN_REVISION')`. |
| **FOR-07** (0 huecos/duplicados en Libro Maestro F-01) | `documentos_emitidos (numero_libro, numero_hoja, numero_registro)` | Auditar `doc_emisiones_reconocimientos e JOIN doc_libro_maestro_hojas h ON h.id = e.hoja_id WHERE e.codigo_convocatoria = %s GROUP BY h.codigo_libro, h.numero_hoja, e.numero_registro_en_hoja HAVING COUNT(*) > 1` (y en paralelo validar `documentos_expedidos` legado). |
| Reconciliación Ranking | `pandas` + `numpy` (`pd.read_sql`) | Usar `pandas`/`numpy` si están disponibles en `.venv`, con **fallback en biblioteca estándar Python** (`sorted` + `collections.defaultdict`) para que el verificador corra siempre con `Python 3.12` incluso sin dependencias científicas pesadas. |

---

## 6. Auditoría de Entorno Local (Python y k6)

| Herramienta / Paquete | Estado Verificado | Detalle | Acción Recomendada |
| :--- | :--- | :--- | :--- |
| **Python** | **INSTALADO** | `Python 3.12.5` (64-bit Windows) | Crear entorno virtual aislado `tools/.venv` (excluido en `.gitignore`). |
| **`pymysql` / `mysql-connector-python`** | **NO INSTALADO** | `pymysql: False`, `mysql: False`, `MySQLdb: False` | Instalar `pymysql` (puro Python, sin compilación C) y/o `mysql-connector-python` dentro de `tools/.venv` + generar `tools/requirements.txt`. |
| **`pandas` / `numpy`** | **NO INSTALADO** | `pandas: False`, `numpy: False` | Incluir en `tools/requirements.txt` y soportar fallback determinista en stdlib Python 3.12 dentro de `tools/audit_and_ranking_verifier.py`. |
| **`k6` (Grafana k6)** | **NO INSTALADO** | `Get-Command k6` -> `NOT FOUND` | Instalar en Windows vía `winget install GrafanaLabs.k6 --source winget` (o binario portable en `C:\tools\k6\`) y en VPS Linux vía repositorio oficial `k6`. |

---

## 7. Criterio de Salida Gate 0 (Bloques C y D)

- [x] Todos los archivos de Bloque C (`C01`..`C06`) y Bloque D (`04_Rutas_Listas_Repositorio_Laravel13/`) leídos y verificados por hash.
- [x] Esquema real `reto_iguanas_v2` contrastado tabla por tabla y columna por columna.
- [x] Rutas reales `api/routes/api.php` y `api/routes/web.php` contrastadas sin colisiones con `/login` ni `landing-home`.
- [x] Restricciones `AccesoDatosSpOnlyTest` (baseline `0`), `0 ENUM`, `0 AUTO_INCREMENT` y `utf8mb4_unicode_ci` incorporadas al diseño.
- [x] Entorno local Python (`3.12.5`) y `k6` (ausente) auditados empíricamente.
- [x] Cero archivos de aplicación modificados y cero migraciones ejecutadas en esta compuerta.
