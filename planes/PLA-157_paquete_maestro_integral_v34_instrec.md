# PLA-157 — Integración Integral del Paquete Maestro v3.4 (`docs/Instrec/`: Bloques A, B, C y D)

- **Plan ID**: `PLA-157`
- **Fecha**: `2026-12-04`
- **Autor**: Auditor Fase 0 (`instrec-fase0-cd`) · Arquitectura `/idea-to-prompt` (6 Pilares)
- **Estado**: **Completado (100% Verde)**
- **Alcance Exclusivo**: Plataforma **Reto Iguana ITNN (2027)** — Motor de Documentos Oficiales y Reconocimientos v3.4 (Bloque A), Editor de Publicaciones en Combo y Mensajería Privada (Bloque B), Pruebas de Carga `1,090 VUs` + Motor de Ranking Multi-Nivel y Auditoría Forense (Bloque C), y Rutas Listas para Repositorio Laravel 13 + Reglas Agénticas (Bloque D).
- **Fuera de Alcance**: Módulo InnovaTec (feria de proyectos, prototipos, rúbricas), Docker/Laravel Sail, Nginx y cualquier alteración a `landing-home`, `/login` o cuentas canónicas.

---

## Pilar 1 — Rol, Contexto y Diagnóstico Base

### 1.1 Rol Orquestador y Contexto Institucional
El **Instituto Tecnológico del Norte de Nayarit (ITNN)** consolida mediante el **Paquete Maestro Integral v3.4** (`docs/Instrec/`) cuatro subsistemas interdependientes sobre la plataforma productiva **Reto Iguana 2027** (`Laravel 13.40.0`, `PHP 8.3.36`, `Filament 5.11.2`, `Livewire 4.4.8`, `PHPUnit 12.0`, `Vite 8.3.7`, `Tailwind CSS 4.3.5`, `reto_iguanas_v2` en MariaDB 10.4.32 / MySQL 8.0+):

1. **Bloque A (`01_Motor_Documentos_Reconocimientos_v3.4/`):** Motor unificado de Documentos Oficiales y Reconocimientos (Estudio Visual v3.4, Libro Maestro de 25 reg/hoja, DRM AES-256 con QPDF/Ghostscript, verificación pública QR). *Base ya desplegada en `PLA-155` y conciliada en [`FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md`](../docs/auditoria/FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md).*
2. **Bloque B (`02_Editor_Publicaciones_Combo_Mensajeria/`):** Editor institucional de publicaciones con plantillas en Combo bloqueadas, matriz de permisos/audiencias, restricción `CHECK` inviolable anti-fuga hacia `landing-home`, y mensajería privada por correo (`B01`..`B07`).
3. **Bloque C (`03_Pruebas_Carga_1090_Ranking_Auditoria/`):** Motor SQL de Ranking Multi-Nivel (`PLANTEL`, `SUBSISTEMA`, `GLOBAL_PERSONAL`, `MEJOR_PLANTEL`, `SUBSISTEMA_CAMPEON`), pre-vuelo de cobertura de banco, bloqueo por apelaciones abiertas, suite destructiva de 16 vectores (`ING`/`USR`/`PLT`/`RNK`), prueba de carga `k6` a `1,090 VUs` y verificador forense independiente en Python (`C01`..`C06`). *Conciliado en [`FASE0_INSTREC_BLOQUES_C_D.md`](../docs/auditoria/FASE0_INSTREC_BLOQUES_C_D.md).*
4. **Bloque D (`04_Rutas_Listas_Repositorio_Laravel13/`):** Empaquetado en rutas canónicas del repositorio Laravel 13 (`api/database/seeders/`, `api/tests/Feature/`, `api/tests/load/`, `tools/`) y reglas maestras de gobernanza.

### 1.2 Diagnóstico Empírico Previo a Ejecución
- **Base de datos real (`reto_iguanas_v2`):** MariaDB `10.4.32` con `utf8mb4_unicode_ci` (no soporta `utf8mb4_0900_ai_ci`), `0` ENUMs, `0` AUTO_INCREMENT en dominio, claves naturales en español (`codigo_convocatoria VARCHAR(20)`, `clave_plantel VARCHAR(30)`, `codigo_eje VARCHAR(20)`, `curp CHAR(18)`, `folio_examen VARCHAR(30)`, `clave_reactivo VARCHAR(25)`).
- **Guardia SP-Only:** `AccesoDatosSpOnlyTest` exige **baseline `0`** en `api/app/` (toda lectura vía `vw_*` y toda escritura vía `CALL sp_*`).
- **Infraestructura:** Stack local XAMPP y paquete Linux nativo sin Docker ya afinados en `PLA-156` (`deploy/produccion-nativo-1k/`).
- **Herramientas faltantes en local:** `pymysql` / `mysql-connector-python`, `pandas`/`numpy` (en `Python 3.12.5`) y binario `k6`. `composer.json` utiliza `PHPUnit 12` (sin Pest).

---

## Pilar 2 — Objetivo y Metas Medibles

Integrar, adaptar y certificar de extremo a extremo los **Bloques A, B, C y D** del Paquete Maestro v3.4 sobre `reto_iguanas_v2` y Laravel 13 sin regresiones ni deuda técnica:

1. **Meta A (Reconocimientos v3.4):** Cerrar cualquier delta remanente de `A01`–`A04` respecto a `PLA-155` (verificación `FOR-07` de Libro Maestro 25 reg/hoja, DRM AES-256 / fallback auditable y cero exposición de `CURP`/claves).
2. **Meta B (Publicaciones Combo y Mensajería):** Implementar tablas normalizadas `cat_tipos_publicacion`, `cat_estados_publicacion`, `cat_audiencias_publicacion`, `pub_plantillas_combo`, `pub_publicaciones`, `pub_audiencia_objetivos` y bitácora de envíos con `CHECK` anti-fuga a `landing-home`, vistas `vw_pub_*`, SPs `sp_pub_*` y UI CSP-estricto encapsulada en `/dashboard`.
3. **Meta C (Ranking Multi-Nivel y Auditoría 1,090 VUs):** Desplegar el motor SQL de ranking multi-nivel (`cat_niveles_ranking`, `ranking_reglas_convocatoria`, `ranking_snapshots`, `evaluacion_apelaciones`, `vw_resultados_evaluacion_consolidables`, `sp_auditar_cobertura_banco`, `sp_consolidar_snapshot_ranking`, trigger `USR-06`), fachada API `/api/v1/*` SP-Only, seeder `SandboxLoad1090Seeder` (1,090 alumnos + 20 planteles + 25 reactivos/eje con 4 opciones A–D) y suite destructiva `RetoIguanaDestructiveAuditTest` en PHPUnit 12.
4. **Meta D (Herramientas, Rutas y Go/No-Go):** Provisionar `tools/audit_and_ranking_verifier.py` (con `tools/.venv` y fallback stdlib), `api/tests/load/reto_iguana_1090.js` (`k6`), consolidar reglas en `.agents/rules/` y ejecutar la compuerta **Go/No-Go**:
   - `0` errores `419`/`5xx`, `http_req_failed < 0.001`, `p95 < 450 ms`, `p99 < 900 ms`.
   - `7/7` controles forenses (`FOR-01`..`FOR-07`) en `0` anomalías.
   - `100%` conciliación determinista Ranking MySQL vs Python.
   - Suite completa `php artisan test` (incluyendo `AccesoDatosSpOnlyTest` en baseline `0`) en verde.

---

## Pilar 3 — Reglas Absolutas, Restricciones y Zonas Intocables

1. **Cero `AUTO_INCREMENT` en dominio** (ULID `CHAR(26)` o claves naturales) y **cero `ENUM`** (solo tablas `cat_*` con `ON UPDATE CASCADE` y `ON DELETE RESTRICT`).
2. **Collation unificada `utf8mb4_unicode_ci`** en todas las migraciones/DDL para compatibilidad MariaDB 10.4 + MySQL 8.0+.
3. **SP-Only Estricto (`AccesoDatosSpOnlyTest` baseline `0`):** Cero `DB::table('tabla_base')` y cero escrituras Eloquent directas dentro de `api/app/`.
4. **Dominio 100% en español** (`es_sandbox`, `codigo_convocatoria`, `clave_plantel`, `clave_reactivo`, `curp`).
5. **Zonas Intocables:** Prohibido alterar `landing-home` (`/`), `login-home` (`/login`), `LoginWebController`, autenticación base ni cuentas canónicas (`es_canonico = 1`).
6. **Separación de Módulos:** Motor de Documentos Oficiales y Reconocimientos (Bloque A) estrictamente separado del Editor de Publicaciones y Mensajería (Bloque B).
7. **Stack Nativo sin Docker ni Nginx:** Apache 2.4 (`mpm_event`) + PHP-FPM 8.3+ + MySQL 8/MariaDB + Redis + Python 3.12.
8. **Seguridad Frontend y Backend:** CSP estricto sin `'unsafe-inline'`, JS ES6 compilado con Vite, HTMLPurifier/allowlist contra XSS, `Symfony\Component\Process\Process` en arreglos, cero contraseñas en texto plano, cero exposición de `CURP` o claves DRM en correos o vistas públicas, cero nombres de objetos BD (`vw_*`, `sp_*`, `trg_*`) en la UI.
9. **Alcance Exclusivo Reto Iguana:** Cero código, tablas o vistas de InnovaTec.

---

## Pilar 4 — Arquitectura Técnica y División por Fases (A / B / C / D)

```text
[Gate 0: Auditoría Solo Lectura]
  ├── FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md (Bloque A - Aprobado)
  ├── FASE0_INSTREC_BLOQUES_B.md                   (Bloque B - Conciliación pub_*)
  └── FASE0_INSTREC_BLOQUES_C_D.md                 (Bloques C/D - Aprobado)
           │
           ▼
[Fase 1: Capa de Datos 5FN + CQRS (SPs, Vistas, Triggers)]
  ├── Migración Bloque A (deltas menores / auditoría Libro Maestro FOR-07)
  ├── Migración Bloque B (cat_*_publicacion, pub_plantillas_combo, pub_publicaciones,
  │                       pub_audiencia_objetivos, vw_pub_*, sp_pub_*)
  └── Migración Bloque C (convocatorias.es_sandbox, cat_niveles_ranking,
                          ranking_reglas_convocatoria, ranking_snapshots,
                          cat_estados_apelacion, evaluacion_apelaciones,
                          vw_resultados_evaluacion_consolidables, vw_ranking_*,
                          sp_auditar_cobertura_banco, sp_consolidar_snapshot_ranking,
                          trg_respuestas_alumnos_bloqueo_{insert,update})
           │
           ▼
[Fase 2: Backend Laravel 13 SP-Only + Fachada API v1 + Servicios]
  ├── Bloque B: Servicios y controladores de Publicaciones/Combos/Mensajería (CSP + ABAC)
  └── Bloque C: Fachada `/api/v1/auth/sandbox-login` + `/api/v1/examen/{iniciar,responder,finalizar,evidencia}`
                (Rate-Limit NAT ING-01, Sesión Única 409 ING-03, Idempotencia USR-01,
                 Reloj Servidor USR-03, Validación MIME USR-05, Exclusión Plantel PLT-02/PLT-04)
           │
           ▼
[Fase 3: Frontend Livewire/Filament/Vite (Bloque B + Panel Ranking Bloque C)]
  ├── Editor de Publicaciones Combo encapsulado en `/dashboard` (sin tocar `landing-home`)
  └── Vista administrativa de Ranking Multi-Nivel y Pre-vuelo de Cobertura (sin exponer objetos BD)
           │
           ▼
[Fase 4: Pruebas Destructivas, Carga 1,090 VUs y Verificación Forense (Bloques C y D)]
  ├── `api/database/seeders/SandboxLoad1090Seeder.php` (1,090 alumnos + 20 planteles + banco externo)
  ├── `api/tests/Feature/RetoIguanaDestructiveAuditTest.php` (PHPUnit 12: ING/USR/PLT/RNK)
  ├── `api/tests/load/reto_iguana_1090.js` (k6: 1,090 VUs)
  └── `tools/audit_and_ranking_verifier.py` + `tools/requirements.txt` (7 controles FOR-01..FOR-07 + conciliación)
```

---

## Pilar 5 — Plan de Ejecución, Responsables y Entregables

| Fase | Agente(s) Responsable(s) | Entregables Concretos | Criterio de Cierre |
| :--- | :--- | :--- | :--- |
| **Fase 0** | `arquitecto-datos`, `analista-funcional` | `FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md`, `FASE0_INSTREC_BLOQUES_C_D.md`, matriz Gate 0 de Bloque B | 100% de tablas/rutas conciliadas contra `reto_iguanas_v2` |
| **Fase 1** | `arquitecto-datos` | Migraciones Laravel 13 idempotentes (`utf8mb4_unicode_ci`, 0 ENUM, 0 AUTO_INCREMENT), vistas `vw_*`, SPs `sp_*` y triggers `USR-06` | `php artisan migrate` limpio + `CALL sp_auditar_cobertura_banco` operativo |
| **Fase 2** | `backend-laravel`, `seguridad` | Controladores/Servicios SP-Only Bloque B; Fachada `/api/v1/*` Bloque C; middleware de idempotencia, NAT rate-limit y validación `finfo` | `AccesoDatosSpOnlyTest` en baseline `0`; cero fugas `es_correcta`/`CURP` |
| **Fase 3** | `frontend-livewire-filament`, `disenador-ui-ux` | Editor de Publicaciones Combo en `/dashboard` (Vite ES6, CSP estricto, Tokens ITNN) + tablero de Ranking Multi-Nivel | `npm run build` sin errores; verificación visual 390/820/1280/1600px; `/login` y `/` intactos |
| **Fase 4** | `qa-tester`, `python-analitica-ia`, `devops` | `SandboxLoad1090Seeder.php`, `RetoIguanaDestructiveAuditTest.php` (PHPUnit 12), `reto_iguana_1090.js` (k6), `audit_and_ranking_verifier.py` (`tools/.venv`), consolidación de `.agents/rules/` | Secuencia Go/No-Go en verde: PHPUnit 100%, k6 `0` errores `419`/`5xx`, Python `veredicto: "GO"` |

---

## Pilar 6 — Riesgos, Mitigaciones y Definition of Done (DoD)

### 6.1 Matriz de Riesgos y Mitigaciones
| Riesgo | Severidad | Mitigación Planificada |
| :--- | :--- | :--- |
| **Regresión en `AccesoDatosSpOnlyTest` (baseline `0`)** | Crítica | Toda consulta en `api/app/` pasa exclusivamente por `vw_*` y `CALL sp_*`; ejecutar `AccesoDatosSpOnlyTest` tras cada entrega. |
| **Fallo de migración en MariaDB 10.4 por `utf8mb4_0900_ai_ci` o `JSON`** | Alta | Usar `utf8mb4_unicode_ci` y tipos compatibles MariaDB 10.4 / MySQL 8.0+ en todas las migraciones. |
| **Contaminación de datos `1,090` sandbox en producción** | Crítica | Bandera `convocatorias.es_sandbox = 1`, prefijo CURP `SBOX` (18 chars exactos), filtro `es_sandbox = 0` en todas las vistas productivas y check `FOR-04`. |
| **Ausencia de `k6` o drivers Python en equipo local Windows** | Media | Crear `tools/requirements.txt` + `tools/.venv` con `pymysql`, implementar fallback stdlib en `audit_and_ranking_verifier.py`, y documentar instalación de `k6` en Windows/Linux. |
| **Fuga de publicaciones privadas a `landing-home` (Bloque B)** | Alta | Doble barrera: `CHECK` SQL (`chk_no_fuga_landing`, `chk_privado_correo`) + vista pública exclusiva `vw_pub_landing_home`. |
| **Alteración accidental de `/login` o `landing-home`** | Crítica | Prohibición explícita de edición y prueba de regresión HTTP/Blade sobre `/` y `/login` antes del cierre. |

### 6.2 Checklist Definition of Done (DoD)
- [ ] Cero claves autoincrementales en tablas de dominio (solo PKs naturales o ULID `CHAR(26)`).
- [ ] Cero tipos `ENUM` en base de datos (solo catálogos `cat_*`).
- [ ] Entidades, columnas, vistas y SPs del dominio en español con `utf8mb4_unicode_ci`.
- [ ] `AccesoDatosSpOnlyTest` en verde con baseline `0`.
- [ ] Exclusión por plantel (`PLT-02`) y segmentación por subsistema verificadas por prueba destructiva y auditor forense (`FOR-02`).
- [ ] Trigger `USR-06` de inmutabilidad post-cierre activo y validado (`FOR-03`).
- [ ] Aislamiento `es_sandbox = 1` verificado (`ING-04` / `FOR-04`) y cero fuga de publicaciones privadas a `landing-home`.
- [ ] Cero exposición de contraseñas, `CURP`, claves DRM ni nombres internos de BD (`vw_*`/`sp_*`) en la UI o endpoints públicos.
- [ ] Cero código o tablas de InnovaTec; cero Docker/Nginx.
- [ ] Suite completa `php artisan test` en verde, `audit_and_ranking_verifier.py` en `GO`, y registro de cierre en `planes/bitacora.md`.

### 6.3 Siguiente Paso
Aprobar la transición de **Gate 0 -> Fase 1** para ejecutar las migraciones normalizadas y los SPs/vistas de los Bloques B y C en `reto_iguanas_v2`, seguido del desarrollo de la fachada API `/api/v1/*`, el Editor de Publicaciones Combo y la ejecución de la secuencia Go/No-Go.
