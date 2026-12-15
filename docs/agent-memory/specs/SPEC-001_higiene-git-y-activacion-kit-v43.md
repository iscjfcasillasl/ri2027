# SPEC-001: Blindaje de `.gitignore`, Saneamiento de Staging Git y Activación del Kit Agéntico v4.3 en Raíz
- **Fecha:** `2026-12-08` | **Tipo:** Mejora Incremental / Seguridad y Gobernanza (P0)
- **Estado:** `CERRADA` (Cierre local validado por Agente `08` · Sin `git commit`/`push`)
- **Plan histórico relacionado:** `PLAN-000` (`00_AUDITORIA_BASE.md`)

## 1. Objetivo
- **Para quién:** Orquestador Maestro (`00`), los 12 subagentes del Kit v4.3 y desarrolladores en esquema de relevo entre 2 equipos (PC ITNN y Laptop).
- **Resultado esperado:** Activar oficialmente el Kit Agéntico v4.3 en la raíz de `C:\xampp\htdocs\retoiguana`, eliminar conflictos de reglas heredadas (`.agents/`, `.antigravity/`, copias duplicadas del kit), blindar `.gitignore` y retirar del índice de staging de Git (`git rm --cached`, sin borrar archivos útiles de disco) todas las credenciales, reactivos contestados, firmas autógrafas reales, dumps SQL, paquetes ZIP y scripts de depuración expuestos.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Respaldo íntegro previo en `respaldos/archivo-agentico-pre-v4.3-20261208/`, promoción de archivos del Kit v4.3 a raíz, fusión de `AGENTS.md` como puente hacia `GEMINI.md` + bloque GitNexus, actualización de `.gitignore` y limpieza del índice con `git rm --cached`.
- **Fuera de alcance:** Modificar tablas/vistas/SPs de `reto_iguanas_v2`, editar controladores/vistas de zonas protegidas (`landing-home`, `login-home`), borrar de disco local activos requeridos por el runtime local (`api/.env`, `api/public/images/firmas/firma_director_itnn.png`, `docs/credenciales.docx`, `respaldos/`) o ejecutar `git commit` / `git push` sin orden explícita posterior.
- **Candados aplicables:** Regla Bloqueante de `06-arquitecto-herramientas.md` (respaldo previo obligatorio), `auditoria-seguridad-github` (cero `.env`, `*.sql`, `*.pem`, `*.key`, `*AccessKey*.csv`, `.agent/browser-profile/`, `storageState.json` en Git) e Higiene de KV-Cache (`GEMINI.md` §8).

## 3. Pronto Cuando (Criterios Binarios Sí / No)
- [x] **Criterio 1 (Respaldo íntegro):** Existe `respaldos/archivo-agentico-pre-v4.3-20261208/` con respaldo completo de `.agents/`, `.antigravity/`, `AGENTS.md`, `.gitignore`, `PR.md`, `PRD.md`, `describe_noticias.py`, `debug_login_view.php` y el paquete original `reto-iguana-kit-agentico-v4.3/`.
- [x] **Criterio 2 (Kit v4.3 activo en raíz y cero conflictos):** Existen en `C:\xampp\htdocs\retoiguana\` los artefactos `GEMINI.md`, `.mcp.json`, `.agent/` (3 reglas, 12 agentes, 13 skills), `docs/agent-memory/` (`00`..`10` + `specs/`), `docs/manuales/` y `tools/*.bat` coexistiendo con `tools/audit_and_ranking_verifier.py`; y ya no existen `.agents/`, `.antigravity/`, `reto-iguana-kit-agentico-v4.3/`, `docs/reto-iguana-kit-agentico-v4.3/`, `PR.md`, `describe_noticias.py` ni `api/public/debug_login_view.php`.
- [x] **Criterio 3 (Blindaje `.gitignore` y Staging Git limpio de secretos):** `git ls-files` reporta **`0` coincidencias** de archivos sensibles/prohibidos (`credenciales*.docx`, `*constestados*`, `Reactivos*.pdf`, `*.sql`, `*.zip`, `*.pem`, `*.key`, `~$*`, `*.pyc`, `firma_director*`, `migrations_olds`, `debug_login_view.php`, `/scratch/`, `/brain/`, `/ejemplo/`, `docs/main`, `.agents/`, `.antigravity/`), mientras los archivos locales necesarios (`api/.env`, `api/public/images/firmas/firma_director_itnn.png`, `docs/credenciales.docx`) siguen existiendo intactos en disco.
- [x] **Prueba de integridad / no regresión:** `php artisan retoiguana:auditar-acceso-datos` y `php artisan test --filter=AccesoDatosSpOnlyTest` pasan en verde (`0` regresiones).
- [x] **Validación Independiente (`08-validador-cumplimiento.md`):** Veredicto independiente `CUMPLE` en formato REA.
- [x] **Mapas Vivos actualizados:** `00_AUDITORIA_BASE.md`, `05_INDEX_PLANES_Y_SPECS.md`, `06_REGISTRO_APRENDIZAJES.md` y `00_SESION_ACTIVA.md` actualizados en `C:\xampp\htdocs\retoiguana\docs\agent-memory\`.

## 4. Afectaciones Quirúrgicas (Sin barrer el repo)
- **BD y Contratos (`01` y `10`):** Sin cambios (`v1.0.0` intacto).
- **Configuración y Herramientas (`06`):** `GEMINI.md`, `.mcp.json`, `AGENTS.md`, `.gitignore`, `.agent/**`, `docs/agent-memory/**`, `docs/manuales/**`, `tools/*.bat`.
- **UI/Diseño (`09`) y Seguridad RBAC (`04`):** Zonas protegidas intactas; retiro de `api/public/debug_login_view.php` del webroot público.

## 5. Cierre REA (Evidencia · Mapa · Límites · Desconocidos)
- **Evidencia:** 83 archivos respaldados en `respaldos/archivo-agentico-pre-v4.3-20261208/`; Kit v4.3 promovido a raíz (`GEMINI.md`, `.mcp.json`, `.agent/`, `docs/agent-memory/`, `docs/manuales/`, `tools/*.bat`); `git ls-files -i -c --exclude-standard = 0`; `0` secretos en tracked/untracked; `retoiguana:auditar-acceso-datos = 0` y `AccesoDatosSpOnlyTest = 2/2 PASS`; veredicto independiente `08-validador-cumplimiento.md`: **`CUMPLE`**.
- **Mapa:** 6/6 criterios binarios cumplidos; zonas protegidas (`landing-home`, `login-home`) intactas.
- **Límites:** Cierre estrictamente local (sin `git commit` ni `git push`).
- **Desconocidos / Pendientes:** Al momento de autorizar el primer commit/push a GitHub, enlazar `HEAD` local con `origin/main` (`89f80c9`, que solo contiene `README.md`) para evitar `unrelated histories`.
