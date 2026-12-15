# SPEC-010 — CSP Estricto en Misión Instinto L1 y L2 (Cero `<style>` y Cero `<script>` Inline)

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P1` (Seguridad CSP `default-src 'self'` en Misión Instinto L1 y L2)
- **Zonas Protegidas:** `landing-home`, `login-home` y esquema BD **intactos**.

## 1. Entregables Ejecutados
- **Misión Instinto L2 (`seccion_mision_instinto.blade.php`):**
  - Extraído el bloque `<style>` (90 líneas) a `api/public/css/mision-instinto-consola.css`.
  - Extraído el bloque `<script>` (548 líneas) a `api/public/js/mision-instinto/consola-dashboard.js`, hidratado vía `<script type="application/json" id="riMisionInstintoBootstrap">`.
- **Exploración Vocacional L1 (`seccion_test_vocacional.blade.php`):**
  - Extraído el bloque `<script>` (298 líneas) a `api/public/js/mision-instinto/test-vocacional.js`, hidratado vía `<script type="application/json" id="riTestVocacionalBootstrap">`.
- **Verificación:**
  - `node --check` (`exit 0`), `0` `innerHTML`/`eval`/`onclick=`/`onchange=`, `0` `<style>` y `0` `<script>` ejecutables inline.
  - `Spec010*Test` + `MisionInstintoGameEngineTest` + `Pla147*Test`: **12 passed (111 assertions)**.
