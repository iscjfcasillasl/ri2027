# Evidencia — Respaldo de BD `retoiguana` y creación de `reto_iguanas`

- **Tarea**: shared task `task-2` (T2 — Respaldo de BD y nueva versión `reto_iguanas`)
- **Responsable**: agente `devops-db` (DevOps / Arquitecto de datos)
- **Fecha**: 2026-10-22
- **Zona horaria**: America/Mazatlan (UTC−07:00)
- **Ventana de ejecución**: 16:43 – 16:52 h
- **Entorno**: Windows / XAMPP · MariaDB **10.4.32-MariaDB** · PHP **8.2.30** · Laravel **12.70.0** · `C:\xampp\htdocs\retoiguana\api`
- **Alcance de la tarea**: respaldar `retoiguana`, crear e importar `reto_iguanas`, verificar paridad y actualizar la configuración del proyecto. **Sin** cambios de datos de negocio, sin tocar `api/app` (salvo el comando citado), `api/resources`, CSS ni vistas.

---

## 1. Diagnóstico previo (línea base)

Comandos ejecutados:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "SHOW DATABASES;"
C:\xampp\mysql\bin\mysql.exe -u root -e "SELECT VERSION(), @@character_set_server, @@collation_server;"
C:\xampp\mysql\bin\mysql.exe -u root -N -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='retoiguana' AND TABLE_TYPE='BASE TABLE';"
C:\xampp\mysql\bin\mysql.exe -u root -N -e "SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA='retoiguana';"
C:\xampp\mysql\bin\mysql.exe -u root -N -e "SELECT ROUTINE_TYPE, COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA='retoiguana' GROUP BY ROUTINE_TYPE;"
C:\xampp\mysql\bin\mysql.exe -u root -N -e "SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='retoiguana';"
C:\xampp\mysql\bin\mysql.exe -u root -N -e "SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA='retoiguana';"
```

| Métrica | Línea base `retoiguana` |
|---|---|
| Servidor | MariaDB 10.4.32-MariaDB |
| Charset/collation del servidor | `utf8mb4` / `utf8mb4_general_ci` |
| Charset/collation de la BD | `utf8mb4` / `utf8mb4_unicode_ci` |
| Tablas base | **81** |
| Vistas | **42** |
| Rutinas | **31** (2 `FUNCTION` + 29 `PROCEDURE`) |
| Triggers | **7** |
| Eventos | 0 |
| Filas totales (81 tablas) | **209,780** |

> **Nota sobre el estimado de ~123 tablas**: el conteo real es **81 tablas base + 42 vistas = 123 objetos de esquema**. El estimado de la tarea se cumple si se cuentan tablas y vistas juntas; el desglose real se reporta arriba.

Se levantó además una instantánea exacta de filas de las **81 tablas** (`SELECT COUNT(*)` por tabla) que se usó como línea base de paridad; el total fue 209,780 filas.

---

## 2. Respaldo generado

| Dato | Valor |
|---|---|
| Archivo | `C:\xampp\htdocs\retoiguana\respaldos\retoiguana_pre_reto_iguanas_20261022_164417.sql` |
| Fecha/hora | 2026-10-22 16:44:17 (inicio) → 16:44:19 (fin, marca del dump) |
| Tamaño | **12,534,724 bytes (11.95 MiB)** |
| SHA-256 | `C0E422E6494BF2317EFC978A13B009A3DAC4873B74CE89EF0F214113567484C0` |
| Estado | Íntegro, verificado antes de importar (ver §3) |

Comando exacto usado:

```powershell
$ts = Get-Date -Format 'yyyyMMdd_HHmmss'
$out = "C:\xampp\htdocs\retoiguana\respaldos\retoiguana_pre_reto_iguanas_$ts.sql"
cmd /c "C:\xampp\mysql\bin\mysqldump.exe -u root --routines --triggers --events --single-transaction --default-character-set=utf8mb4 --hex-blob --databases retoiguana > `"$out`""
Get-FileHash -Algorithm SHA256 -Path $out
```

- El archivo usa nombre con **timestamp real**; no se sobrescribió ningún respaldo existente.
- `root` local no tiene contraseña (entorno XAMPP de desarrollo), por lo que no se pasó password.
- Se creó `respaldos/.gitignore` (`*.sql`, `*.sql.gz`, `*.zip`, `*.gpg`) y `respaldos/README.md` indicando que contienen **datos personales (CURP)** y no deben versionarse.
- No se agregó `respaldos/` a `api/.gitignore` (regla de la tarea); el control se hizo a nivel del propio directorio.

---

## 3. Verificación del dump antes de importar

| Elemento buscado | Ocurrencias en el dump | Resultado |
|---|---|---|
| `CREATE TABLE` | 81 | ✅ |
| `CREATE ... VIEW` (definiciones de vista) | 42 vistas completas | ✅ |
| `CREATE PROCEDURE` | 29 | ✅ |
| `CREATE FUNCTION` | 2 | ✅ |
| `CREATE TRIGGER` | 7 (5 con backticks + 2 sin) | ✅ |
| `INSERT INTO` | 83 sentencias (81 tablas + extensiones) | ✅ |
| `-- Dump completed on 2026-10-22 16:44:19` | 1 (última línea) | ✅ |

El dump **no estaba vacío ni truncado** y termina con `-- Dump completed`, por lo que se procedió a importar.

---

## 4. Creación de la nueva BD e importación

### 4.1 Creación

```sql
CREATE DATABASE IF NOT EXISTS reto_iguanas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Verificación: `reto_iguanas` → `utf8mb4` / `utf8mb4_unicode_ci` (idéntico a `retoiguana`).

### 4.2 Método de importación (documentado)

El respaldo se generó con `--databases retoiguana`, por lo que contiene 3 líneas que apuntan a `retoiguana`:

1. `CREATE DATABASE /*!32312 IF NOT EXISTS*/ \`retoiguana\` ...;`
2. `USE \`retoiguana\`;` (línea 24, cabecera)
3. `USE \`retoiguana\`;` (línea 5624, antes del bloque de vistas)

**Procedimiento aplicado (sin `sed`, con PowerShell):**

```powershell
$src = 'C:\xampp\htdocs\retoiguana\respaldos\retoiguana_pre_reto_iguanas_20261022_164417.sql'
$dst = "$env:TEMP\reto_iguanas_import_20261022_164417.sql"
$lines = [System.IO.File]::ReadAllLines($src)
$filtered = foreach ($l in $lines) {
  if ($l -like 'CREATE DATABASE *') { continue }
  if ($l -eq 'USE `retoiguana`;') { continue }
  $l
}
[System.IO.File]::WriteAllLines($dst, $filtered, (New-Object System.Text.UTF8Encoding($false)))
# 6391 líneas origen → 6388 líneas importables (3 líneas eliminadas, 0 residuales CREATE DATABASE/USE retoiguana)

cmd /c "C:\xampp\mysql\bin\mysql.exe -u root --comments --default-character-set=utf8mb4 reto_iguanas < `"$dst`""
```

**Incidente corregido (documentado por transparencia):** el primer intento de importación se ejecutó sin `--comments`. El cliente `mysql` de MariaDB **descarta comentarios por defecto** (`--skip-comments`), lo que provocó pérdida de los comentarios internos en 10 de las 31 rutinas almacenadas (diferencia detectada comparando `MD5(ROUTINE_DEFINITION)` entre ambas BD; p. ej. `fn_validar_curp`). Como `reto_iguanas` es una BD nueva del proyecto, se **dropeó y recreó únicamente `reto_iguanas`** y se reimportó con `--comments`. Tras la corrección las definiciones quedaron **31/31 idénticas**. `retoiguana` nunca fue tocada.

### 4.3 Verificación de que `retoiguana` no fue modificada

- No se ejecutó ningún `DROP`/`ALTER`/`INSERT`/`UPDATE`/`DELETE` sobre `retoiguana` ni sobre ninguna otra BD ajena.
- Al cierre: tablas=81, vistas=42, rutinas=31, triggers=7 (idéntico a la línea base) y **81/81 tablas con exactamente las mismas filas** que la línea base (total 209,780).
- Única BD creada/importada: `reto_iguanas`.

---

## 5. Verificación de paridad `retoiguana` → `reto_iguanas`

### 5.1 Conteos estructurales (antes → después)

| Objeto | `retoiguana` (antes) | `reto_iguanas` (después) | Resultado |
|---|---|---|---|
| Tablas base | 81 | 81 | ✅ 81/81 |
| Vistas | 42 | 42 | ✅ 42/42 |
| Rutinas | 31 (2 funciones + 29 procedimientos) | 31 (2 + 29) | ✅ 31/31 |
| Triggers | 7 | 7 | ✅ 7/7 |
| Eventos | 0 | 0 | ✅ |
| Charset/collation BD | utf8mb4 / utf8mb4_unicode_ci | utf8mb4 / utf8mb4_unicode_ci | ✅ |
| DDL (`SHOW CREATE TABLE`) | 81 tablas | 81 tablas | ✅ **81/81 idénticos** |
| Definiciones de vistas | 42 | 42 | ✅ **42/42 idénticas** (normalizando el nombre de esquema, que ahora es `reto_iguanas`) |
| Definiciones de rutinas/comentarios | 31 | 31 | ✅ **31/31 idénticas** (`MD5(ROUTINE_DEFINITION)`) |
| Definiciones de triggers | 7 | 7 | ✅ **7/7 idénticas** (`MD5(ACTION_STATEMENT)`) |
| Filas totales (81 tablas) | 209,780 | 209,780 | ✅ |
| Comparación de conteos de filas | — | — | ✅ **81/81 tablas iguales** |
| Datos (volcado `--no-create-info` de las 81 tablas) | SHA-256 `B1A85371…EB75A2` | SHA-256 `B1A85371…EB75A2` | ✅ **volcados byte a byte idénticos** |

> **Nota técnica**: `CHECKSUM TABLE` de InnoDB en MariaDB 10.4 no resultó determinista entre tablas físicas con contenido idéntico (caso `cuentas_acceso`: la copia `LIKE`+`INSERT … SELECT` dentro de la misma BD devolvió un checksum distinto al de la tabla origen). Por eso la paridad de datos se demostró con el **volcado de datos byte a byte** (SHA-256 idéntico), conteos exactos de las 81 tablas y una suma de `CRC32` por fila (13 filas, suma `34834837725` en ambas BD). No representa diferencia de datos.

### 5.2 Tablas representativas (12 tablas base reales, conteo exacto)

La tarea sugería `municipios`, `estados` y `participantes`; se verificó que esos nombres son **vistas**, no tablas base, por lo que se sustituyeron por las tablas base reales equivalentes (`cat_municipios`, `cat_estados`, etc.):

| Tabla base | `retoiguana` (antes) | `reto_iguanas` (después) | Resultado |
|---|---|---|---|
| `personas` | 31 | 31 | ✅ |
| `cuentas_acceso` | 13 | 13 | ✅ |
| `alumnos` | 16 | 16 | ✅ |
| `docentes` | 5 | 5 | ✅ |
| `planteles_medio_superior` | 13,643 | 13,643 | ✅ |
| `convocatorias` | 4 | 4 | ✅ |
| `reactivos` | 22 | 22 | ✅ |
| `examenes` | 8 | 8 | ✅ |
| `asentamientos` | 159,363 | 159,363 | ✅ |
| `cat_subsistemas` | 46 | 46 | ✅ |
| `cat_municipios` | 2,478 | 2,478 | ✅ |
| `codigos_postales` | 31,869 | 31,869 | ✅ |

### 5.3 Pruebas funcionales de vistas, función y SP

```sql
-- Vista (reto_iguanas) — responde con datos
SELECT * FROM reto_iguanas.vw_convocatorias_resumen LIMIT 3;          -- OK: 4 convocatorias
SELECT * FROM reto_iguanas.vista_consulta_codigo_postal LIMIT 2;     -- OK: CP 01000/01010

-- Función (reto_iguanas) — mismo resultado que en retoiguana
SELECT reto_iguanas.fn_validar_curp('ABCD800101HNTXXX01'),           -- 1
       reto_iguanas.fn_validar_curp('X');                            -- 0
```

- `reto_iguanas` **no contiene** referencias a `retoiguana` en vistas, rutinas ni triggers (consultas a `information_schema` con `LIKE '%retoiguana%'` → 0 filas). Las vistas resuelven contra `reto_iguanas` y las rutinas son relativas al esquema, por lo que no hay riesgo de lecturas/escrituras cruzadas hacia la BD base.
- No se ejecutaron SPs que escriben datos (solo función de validación `fn_validar_curp`, determinista y sin escritura).

### 5.4 Anexo — conteo exacto de filas por tabla (idéntico en ambas BD, 81/81)

| Tabla | Filas | Tabla | Filas |
|---|---:|---|---:|
| `alumnos` | 16 | `inscripciones` | 16 |
| `asentamientos` | 159,363 | `inscripciones_ejes` | 20 |
| `asignaturas` | 11 | `job_batches` | 0 |
| `auditoria_perfil_institucional` | 13 | `jobs` | 0 |
| `auditoria_perfil_usuario` | 31 | `medios_institucionales` | 4 |
| `bitacora_auditoria_sistema` | 73 | `metricas_reactivos` | 6 |
| `cache` | 5 | `migrations` | 30 |
| `cache_locks` | 0 | `opciones_psicometricas` | 96 |
| `cat_areas_vocacionales` | 6 | `opciones_respuesta` | 16 |
| `cat_cargos_comite` | 7 | `perfil_institucional_itnn` | 1 |
| `cat_ciudades` | 658 | `perfiles_color_convocatoria` | 2 |
| `cat_ejes_conocimiento` | 6 | `personas` | 31 |
| `cat_estados` | 32 | `planteles_configuracion` | 2 |
| `cat_estados_examen` | 5 | `planteles_medio_superior` | 13,643 |
| `cat_estados_historial` | 4 | `plantillas_reconocimientos` | 4 |
| `cat_estados_inscripcion` | 6 | `preferencias_usuario` | 4 |
| `cat_estados_reactivo` | 4 | `premios_asignados` | 0 |
| `cat_estatus_cargo_director` | 3 | `reactivos` | 22 |
| `cat_estatus_perfil` | 4 | `reactivos_psicometricos` | 24 |
| `cat_estilos_avatar` | 4 | `respuestas_alumnos` | 3 |
| `cat_generos` | 3 | `respuestas_aspirantes_psi` | 738 |
| `cat_modos_tema` | 3 | `sessions` | 4 |
| `cat_municipios` | 2,478 | `tokens_recuperacion_contrasena` | 182 |
| `cat_reglas_lineamientos` | 6 | `tracks_convocatoria` | 3 |
| `cat_roles` | 12 | `cat_subsistemas` | 46 |
| `cat_tipos_actividad` | 12 | `cat_tipos_asentamiento` | 24 |
| `cat_tipos_comite` | 4 | `cat_tipos_documento_expedido` | 5 |
| `cat_tipos_medio_institucional` | 7 | `cat_tipos_pregunta` | 3 |
| `cat_tipos_premio` | 0 | `cat_tipos_test_psicometrico` | 4 |
| `codigos_postales` | 31,869 | `convocatoria_cronograma` | 7 |
| `convocatoria_objetivos_especificos` | 3 | `convocatoria_reglas` | 3 |
| `convocatorias` | 4 | `cronograma_convocatoria` | 6 |
| `cuentas_acceso` | 13 | `det_convocatoria_comite` | 0 |
| `directores` | 2 | `docentes` | 5 |
| `documentos_expedidos` | 8 | `estimulos_convocatoria` | 4 |
| `evaluaciones_aspirantes` | 91 | `examenes` | 8 |
| `examenes_reactivos` | 26 | `failed_jobs` | 0 |
| `fases_convocatoria` | 6 | `finalistas` | 0 |
| `historial_alumnos_plantel` | 9 | `historial_directores_plantel` | 2 |
| `historial_docentes_plantel` | 3 | `identidad_institucional` | 2 |
| `imagenes_justificacion` | 0 | | |

**Total: 209,780 filas en 81 tablas — idéntico en `retoiguana` y `reto_iguanas`.**

---

## 6. Configuración final del proyecto (sin secretos)

### 6.1 `api/.env`

| Variable | Antes | Después |
|---|---|---|
| `APP_URL` | `http://localhost/ciencias-basicas/api/public` | `http://localhost/retoiguana/api/public` |
| `DB_DATABASE` | `retoIguana` | `reto_iguanas` |
| `GOOGLE_REDIRECT_URI` | `http://localhost/ciencias-basicas/api/public/auth/google/callback` | `http://localhost/retoiguana/api/public/auth/google/callback` |
| `GOOGLE_REDIRECT_URI_LOCAL` | `http://localhost/ciencias-basicas/api/public/auth/google/callback` | `http://localhost/retoiguana/api/public/auth/google/callback` |

- Resto de variables y **secretos conservados tal cual** (`APP_KEY`, `MAIL_PASSWORD`, `JWT_SECRET`, `GOOGLE_CLIENT_SECRET`, etc.). No se imprimen valores en esta evidencia; solo se verificó su presencia y longitud (p. ej. `APP_KEY` len=51, `JWT_SECRET` len=64, `GOOGLE_CLIENT_SECRET` len=35, `MAIL_PASSWORD` len=17, `DB_PASSWORD` vacío en XAMPP local).

### 6.2 `api/.env.example` (placeholders, sin secretos reales)

```
APP_URL=http://localhost/retoiguana/api/public

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reto_iguanas
DB_USERNAME=root
DB_PASSWORD=

MAIL_PASSWORD=

# Credenciales externas: dejar vacias en el repositorio (sin secretos reales)
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost/retoiguana/api/public/auth/google/callback
GOOGLE_REDIRECT_URI_LOCAL=http://localhost/retoiguana/api/public/auth/google/callback
JWT_SECRET=
```

### 6.3 Otros archivos de configuración

| Archivo | Cambio | Estado verificado |
|---|---|---|
| `api/config/database.php` | fallback de la conexión `mysql`: `env('DB_DATABASE', 'reto_iguanas')` (línea 52) | ✅ aplicado; otras conexiones (`sqlite`, `mariadb`, `pgsql`, `sqlsrv`) intactas |
| `api/phpunit.xml` | `<env name="DB_DATABASE" value="reto_iguanas"/>` | ✅ verificado; `DB_CONNECTION=mysql`, `DB_USERNAME=root` sin cambios |
| `api/app/Console/Commands/PoblarCatalogoPostalCommand.php` | descripción del option `--db`: `(reto_iguanas, cod_post, ambas)` | ✅ solo texto, sin cambio de lógica (`base_path`, `Process`, opciones intactas) |
| `api/config/services.php` | **no editado** (lo gestiona el Lead) | ✅ sin cambios |

### 6.4 Limpieza de cachés

```powershell
C:\xampp\php\php.exe artisan config:clear   # OK
C:\xampp\php\php.exe artisan cache:clear    # OK
C:\xampp\php\php.exe artisan route:clear    # OK
C:\xampp\php\php.exe artisan view:clear     # OK
```

---

## 7. Smoke tests

| Prueba | Comando | Resultado |
|---|---|---|
| Arranque de la app | `php artisan about` | ✅ sin errores. URL = `localhost/retoiguana/api/public`, Database = `mysql`, Laravel 12.70.0, locale `es`, TZ `America/Mazatlan` |
| BD activa vía Eloquent | `php artisan tinker --execute="echo DB::connection()->getDatabaseName();"` | ✅ **`reto_iguanas`** |
| Conexión real a la BD nueva | `php artisan tinker --execute="...count information_schema..."` | ✅ `tablas_base=81` en `reto_iguanas` (sin insertar datos) |
| Pruebas contra la BD nueva | `php artisan test --filter=ExampleTest` | ✅ **2 passed (2 assertions)** — Unit `that true is true` + Feature `the application returns a successful response` |

**Incidente transitorio documentado**: el primer intento de `--filter=ExampleTest` (16:49 h) falló con HTTP 500 `Illuminate\View\ViewException: rename(...storage\framework\views\...tmp → ....php): Acceso denegado (code: 5)` en `resources/views/partials/estilos-paleta-convocatoria.blade.php`. Causa: colisión de escritura en la caché de vistas compiladas por procesos concurrentes (otros agentes del plan v41 ejecutando peticiones/pruebas contra el mismo `storage/framework/views`). **No está relacionado con la base de datos**; se reintentó a las 16:50 h y pasó **2/2**. No se modificó código ni vistas para “arreglarlo”.

---

## 8. Procedimiento de rollback (volver a `retoiguana`)

La BD `retoiguana` quedó **intacta**, por lo que el rollback normal es solo de configuración:

1. **Revertir configuración** en `api/.env`:

```dotenv
DB_DATABASE=retoiguana
APP_URL=http://localhost/ciencias-basicas/api/public   # o la ruta previa que corresponda
```

2. **Revertir** `api/phpunit.xml` → `<env name="DB_DATABASE" value="retoIguana"/>` y, si se desea, el fallback de `api/config/database.php` → `env('DB_DATABASE', 'retoIguana')`.
3. Limpiar cachés:

```powershell
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
```

4. Verificar: `php artisan tinker --execute="echo DB::connection()->getDatabaseName();"` debe devolver `retoiguana`.

**Restauración desde respaldo** (solo si `retoiguana` se dañara; **no ejecutada en esta tarea**):

```powershell
# El dump incluye CREATE DATABASE / USE `retoiguana`, por lo que restaura la BD base.
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root < ""C:\xampp\htdocs\retoiguana\respaldos\retoiguana_pre_reto_iguanas_20261022_164417.sql"""
```

- Restaurar es una operación destructiva sobre objetos existentes; debe hacerse con la app detenida y tras un respaldo fresco del estado actual.
- Verificar hash antes de restaurar: `Get-FileHash -Algorithm SHA256` debe devolver `C0E422E6494BF2317EFC978A13B009A3DAC4873B74CE89EF0F214113567484C0`.

**Recrear `reto_iguanas` desde cero** (si se requiere reimportar):

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "DROP DATABASE reto_iguanas; CREATE DATABASE reto_iguanas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# Generar copia del dump sin CREATE DATABASE / USE `retoiguana` (ver §4.2) y:
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root --comments --default-character-set=utf8mb4 reto_iguanas < ""%TEMP%\reto_iguanas_import_20261022_164417.sql"""
```

> `--comments` es obligatorio con el cliente MariaDB 10.4 para preservar los comentarios internos de rutinas/trailers.

---

## 9. Guardarraíles cumplidos

- ✅ No se dropeó/alteró `retoiguana` ni ninguna BD ajena. Única BD creada: `reto_iguanas` (y su recreación correctiva del mismo esquema nuevo).
- ✅ No se modificaron datos de negocio (solo se importó una copia).
- ✅ No se tocaron `api/resources`, CSS ni vistas. En `api/app` solo se cambió el texto de descripción del option `--db` del comando indicado.
- ✅ Sin secretos impresos en esta evidencia (valores enmascarados; solo longitudes).
- ✅ Respaldo verificado antes de importar; nombre único con timestamp; no se sobrescribió nada.
- ✅ `respaldos/.gitignore` + `respaldos/README.md` creados (datos personales con CURP, no versionar).

## 10. Desviaciones / pendientes detectados

1. **Estimado de tablas**: 81 tablas base + 42 vistas = 123 objetos (el estimado “~123 tablas” incluía vistas). Sin impacto.
2. **`retoIguana` (nombre anterior)**: la tarea pedía cambiar `phpunit.xml` y el option `--db` desde `retoIguana`; se hizo. El fallback de la conexión `mariadb` en `config/database.php` sigue como `'laravel'` (no era parte del alcance; solo se pidió el fallback de `mysql`).
3. **Script Python del catálogo postal**: `api/scripts/poblar_catalogo_postal_nacional.py` podría conservar el nombre `retoIguana` internamente; **fuera de alcance** (solo se pidió el texto del comando). Se recomienda revisarlo en tarea aparte si se usará ese comando.
4. **`--comments` en importaciones futuras**: recomendación operativa permanente para este proyecto (cliente MariaDB 10.4 descarta comentarios por defecto).
