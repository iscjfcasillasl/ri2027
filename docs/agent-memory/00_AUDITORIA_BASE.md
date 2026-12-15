# Auditoría Base Fase 0 (`PLAN-000`)

- **Estado:** `COMPLETADA` (Modo estricto solo lectura · Cero `mysqldump` · Cero `git commit`/`push`)
- **Fecha:** `2026-12-08`
- **Orquestación:** `00-orquestador.md` + `06-arquitecto-herramientas.md` + `01-auditor-fase0.md` + `11-arquitecto-datos-full.md` + `10-guardian-diseno-ux.md`
- **Estado GitNexus:** `Status: ✅ up-to-date` (v1.6.12 · 36,843 símbolos · 76,525 relaciones · 727 flujos).

---

## 1. Matriz de Brechas Consolidada (`PLAN-000` -> Cierre Integral `SPEC-001`..`SPEC-008`)

| Capa | Hallazgo Verificado y Resolución Aplicada | Estado Final | SPEC(s) |
| :--- | :--- | :---: | :--- |
| **Git / Secretos / Kit v4.3** | **[RESUELTO `2026-12-08`]** `.gitignore` blindado (76 líneas), `0` secretos/SQL/ZIP/firmas en staging o repo remoto (`origin/dev`), Kit v4.3 promovido a raíz (`GEMINI.md`, `.mcp.json`, `.agent/`, `docs/agent-memory/`, `docs/manuales/`, `tools/*.bat`) y 83 archivos originales respaldados en `respaldos/archivo-agentico-pre-v4.3-20261208/`. | **RESUELTA (`CUMPLE`)** | `SPEC-001` (`7f181be`) |
| **Backend / Rutas Legacy / RBAC** | **[RESUELTO `2026-12-08`]** Clausuradas rutas legacy `/api/examen/*` y `/api/evaluador/*` (`410 Gone`), titularidad `OWN` estricta en `PreferenciaUsuarioController`, fix PDF `PLA-162` (`descargarKardexEstudiante`), 4 permisos `document_templates.*` + `VERIFICADOR_OFICIAL` + `sp_doc_guardar_qr_portal_config` (`15/15 PASS`). | **RESUELTA (`CUMPLE`)** | `SPEC-002` (`7f181be`) |
| **UI/UX, CSP y Sistema de Diseño (`09`)** | **[RESUELTO `2026-12-15`]** Conciliación Apache `setifempty` + `SecurityHeadersMiddleware` (`frame-src blob:`), fuentes locales `Inter`/`Montserrat`, `ImagenInstitucionalService` (5 perfiles/WebP/alfa), kit `<x-ui.*>` + `ri-image-dropzone.js` + `ri-form-guard.js` (`SPEC-003`), `0` `.innerHTML` en `sala-examen-dashboard.js` y `0` `onclick=`/`onchange=` en `seccion_test_vocacional.blade.php` (`SPEC-007`/`SPEC-008`). | **RESUELTA (`CUMPLE`)** | `SPEC-003` (`c8fcd53`), `SPEC-007`, `SPEC-008` |
| **BD MySQL 8 y Misión Instinto (`01` / `10`)** | **[RESUELTO `2026-12-15`]** Esquema relacional `mi_l1_*`/`mi_l2_*` (8 tablas, 3 `vw_mi_l*`, 3 `sp_mi_l*`, cero `id`/`ENUM`/`AUTO_INCREMENT`, snapshots históricos), `neuro-inclusion.js` (Dislexia, TTS `es-MX`, Viewport Lock), cero `n/N`/`%`/`Tiempo:`/lenguaje clínico en L1/L2 (`SPEC-004`), más FKs ABAC en `usuario_planteles` (`SPEC-008`). | **RESUELTA (`CUMPLE`)** | `SPEC-004` (`8dd6f2f`), `SPEC-008` |
| **Servidores / Tuning 1,090 VUs / Seguridad Python** | **[RESUELTO `2026-12-15`]** Migración `000166` (eliminado índice duplicado `idx_hap_plantel_fechafin`, creados `idx_hap_curp_inicio_plantel` e `idx_planteles_subsistema_activo_del` con `EXPLAIN` de `13,558` -> `7` filas), fix `500` avatar en `Storage::disk('public')`, alineación `MisionInstintoGameEngineTest` (`SPEC-005`), retiro de secreto quemado en `python/generador_actas_constancias.py` y creación de unidad `systemd` `retoiguana-analitica-py.service` `:8005` (`SPEC-008`). | **RESUELTA (`CUMPLE`)** | `SPEC-005` (`6f0e554`), `SPEC-008` |
| **Manuales / Operación (`07`)** | **[RESUELTO `2026-12-15`]** Poblados 8 manuales oficiales + índice maestro en `docs/manuales/` (`tecnico/`, `procesos/`, `usuario/` y `asistente-ayuda/` con `0` fugas técnicas de BD) en `SPEC-006` y actualizado `README.md` raíz a Laravel 13 / `reto_iguanas_v2` en `SPEC-008`. | **RESUELTA (`CUMPLE`)** | `SPEC-006` (`e7b62e4`), `SPEC-008` |

---

## 2. Resumen del Descubrimiento a Ciegas (Reglas, Agentes, Skills, Tools y MCPs)

- **Dictamen de Arquitectura de Herramientas (`06-arquitecto-herramientas.md`):**
  1. **Mover `reto-iguana-kit-agentico-v4.3/` a la raíz `C:\xampp\htdocs\retoiguana\`** (`GEMINI.md`, `.mcp.json`, `.agent/`, `docs/agent-memory/`, `docs/manuales/` y fusionar los 3 `.bat` del kit junto a `tools/audit_and_ranking_verifier.py`).
  2. **Eliminar copia espejo redundante** `docs/reto-iguana-kit-agentico-v4.3/` (51 archivos con hash SHA-256 100% idéntico).
  3. **Archivar `.agents/` (4 reglas + 20 skills) y `.antigravity/` (1 skill)** tras haber rescatado en `04_MAPA_REGLAS_RBAC.md` y `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md` las Reglas 15–16 de `reglas-retoiguana.md` y el Design-Lock/DRM v3.4 de `reto-iguana-reconocimientos-v3.4.md`. Esto erradica los conflictos directos (`mysqldump`, `Docker/Sail`, respuesta rígida de 11 secciones, sesgo ITNN en `prompt-engineer`) y evita doble carga de ~33 skills en el KV-cache.
  4. **Mantener `CLAUDE.md` + `.claude/skills/gitnexus-*`**, **`tools/audit_and_ranking_verifier.py`** y **`scripts/*`** (documentando que `scripts/actualizar_planteles_desde_pdf.py` apunta a la BD histórica `reto_iguanas`).
  5. **Fusionar/reducir `AGENTS.md`** a un puente ligero hacia `GEMINI.md` + bloque `GitNexus`, y **archivar `PR.md`, `PRD.md` (a `docs/olds/`) y `describe_noticias.py`**.

---

## 3. Resumen Crítico de Seguridad Git (`.gitignore` y Staging Actual)

- **Bloqueo preventivo activo:** **NO ejecutar `git commit` ni `git push`** hasta completar `SPEC-001`.
- **Archivos sensibles actualmente en staging (`A`) que deben retirarse con `git rm --cached` (sin borrar de disco):**
  - `docs/credenciales.docx`
  - `docs/Rectivos de Ciencias Básicas a Nivel Medio Superior 2026 constestados.docx` y `docs/olds/Reactivos ECB.pdf`
  - `api/public/debug_login_view.php`, `describe_noticias.py`, `api/scratch/*` y `api/brain/*`
  - `api/database/migrations_olds/*` (contienen `add_plain_password_to_users_table`)
  - `api/public/images/firmas/firma_director_itnn.png` y `api/public/img/firma_director.png` (resguardar trazos reales fuera del repo público)
  - `ejemplo/**`, `docs/CPdescarga*`, `docs/**/*.zip`, `docs/**/~$*` y `python/__pycache__/*`
- **Entradas obligatorias a agregar en `.gitignore` raíz en `SPEC-001`:** `.env*` (`!.env.example`), `*.sql`, `*.sql.gz`, `*.pem`, `*.key`, `*.pfx`, `*AccessKey*.csv`, `.agent/browser-profile/`, `storageState.json`, `**/scratch/`, `**/brain/`, `__pycache__/`, `*.pyc`, `~$*`, `*.zip`, `/ejemplo/`.
