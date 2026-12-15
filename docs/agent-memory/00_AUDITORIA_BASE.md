# Auditoría Base Fase 0 (`PLAN-000`)

- **Estado:** `COMPLETADA` (Modo estricto solo lectura · Cero `mysqldump` · Cero `git commit`/`push`)
- **Fecha:** `2026-12-08`
- **Orquestación:** `00-orquestador.md` + `06-arquitecto-herramientas.md` + `01-auditor-fase0.md` + `11-arquitecto-datos-full.md` + `10-guardian-diseno-ux.md`
- **Estado GitNexus:** `Status: ✅ up-to-date` (v1.6.12 · 36,843 símbolos · 76,525 relaciones · 727 flujos).

---

## 1. Matriz de Brechas Consolidada (`PLAN-000` -> Roadmap SDD)

| Capa | Hallazgo Verificado (Evidencia Real) | Severidad | SPEC Propuesta |
| :--- | :--- | :---: | :--- |
| **Git / Secretos / Kit v4.3** | **[RESUELTO EN `SPEC-001` · `2026-12-08`]** `.gitignore` blindado (76 líneas), `0` secretos/SQL/ZIP/firmas en staging o untracked (`git rm --cached` preservando disco), Kit v4.3 promovido a raíz (`GEMINI.md`, `.mcp.json`, `.agent/`, `docs/agent-memory/`, `docs/manuales/`, `tools/*.bat`) y 83 archivos originales respaldados en `respaldos/archivo-agentico-pre-v4.3-20261208/`. | **RESUELTA (`CUMPLE`)** | `SPEC-001` (`CERRADA_LOCAL`) |
| **Backend / Rutas Legacy / RBAC** | **[RESUELTO PARCIALMENTE EN `SPEC-002` · `2026-12-08`]** Clausuradas rutas legacy `/api/examen/*` y `/api/evaluador/*` (`410 Gone`), aplicada titularidad `OWN` estricta en `PreferenciaUsuarioController`, corregido bug fatal PDF en `descargarKardexEstudiante`, sembrados 4 permisos `document_templates.*` + `VERIFICADOR_OFICIAL` + `sp_doc_guardar_qr_portal_config` y cubierta suite QA `Spec002*` (`15/15 PASS`). *(Pendiente en futura limpieza ampliar `AccesoDatosSpOnly` sobre `Model::where/find`).* | **RESUELTA (`CUMPLE`)** | `SPEC-002` (`CERRADA`) |
| **UI/UX, CSP y Sistema de Diseño (`09`)** | **Colisión crítica CSP en producción:** `deploy/produccion-nativo-1k/apache2/retoiguana-vhost.conf:83` impone `Header always set Content-Security-Policy "default-src 'self'; script-src 'self'..."`, sobrescribiendo el nonce de `SecurityHeadersMiddleware.php` y rompiendo Livewire/Alpine, Google OAuth, CDNs (`jsdelivr`, `cdnjs`, Google Fonts, MathJax) y las vistas que aún acumulan **123 `onclick=`**, **21 `<script>` sin nonce** y **148 `.innerHTML`** en `public/js/modulos/*.js`. Además están pendientes el componente global Drag & Drop de imágenes y el grid proporcional de formularios con Heroicons en `<input>`. | **ALTA (P1)** | `SPEC-003` |
| **BD MySQL 8 y Misión Instinto (`01` / `10`)** | En `reto_iguanas_v2` (local `10.4.32-MariaDB`, 232 tablas, 247 vistas, 272 SPs, 2 funciones, 20 triggers): **0 `ENUM`**, **0 `AUTO_INCREMENT` en negocio** (3 en Laravel). **Brechas:** (1) **0 tablas/vistas/SPs `mi_l1_*` o `mi_l2_*`** y ausencia de snapshots históricos (`clave_plantel_historico`, `codigo_subsistema_historico`, `clave_generacion_escolar`) en sesiones de juego + duplicidad `cat_microjuegos_mision` (40) vs `microjuego_catalogo` (5); (2) en UI de Misión Instinto (`engine.js`) existen contadores `n/N` y relojes en segundos visibles, y faltan Modo Dislexia y TTS; (3) `usuario_planteles`, `noticias_reacciones` y `plantel_ventana_eje` tienen `FKs=0`, y `notification_outbox` tiene nombre en inglés. | **MEDIA-ALTA (P2)** | `SPEC-004` |
| **Servidores / Tuning 1,090 VUs** | `deploy/produccion-nativo-1k/` ya provee configs nativas Apache 2.4 (`mpm_event`), PHP-FPM 8.3, MySQL 8, Redis y `k6`, pero `api/.env` local usa `SESSION_DRIVER=file`, `CACHE_STORE=file` y `QUEUE_CONNECTION=sync` (contención `flock` y bloqueo SMTP síncrono), `vista_ranking_planteles` usa `Using temporary; Using filesort` en vivo, `python/generador_actas_constancias.py` tiene secreto fallback en código y falta unidad `systemd` para `servidor_analitica.py` (`:8005`). | **MEDIA (P2)** | `SPEC-005` |
| **Manuales / Operación (`07`)** | `README.md` raíz declara Laravel 12.70 / PHP 8.2 / `reto_iguanas` (desfasado vs Laravel 13.40 / PHP 8.3+ / `reto_iguanas_v2`), `PRD.md` aún describe auto pre-registro público (retirado en `PLA-117`), `PR.md` está congelado en `PLA-108` y `docs/manuales/` del Kit v4.3 está pendiente de poblar. | **BAJA-MEDIA (P3)** | `SPEC-006` |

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
