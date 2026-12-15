# SPEC-004 — Evolución Relacional (`mi_l1_*` / `mi_l2_*`) con Snapshots Históricos y Neuro-Inclusión UX en Misión Instinto

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P2` (Arquitectura de Datos `v1.2.0` + Contrato `CD-007 v2.0.0` + Neuro-Inclusión UX `v1.1.0`)
- **Zonas Protegidas:** `landing-home`, `login-home`, `verificador-publico-qr` y ranking competitivo de Reto Iguana **intactos**.

## 1. Objetivo
1. Evolucionar el esquema de Misión Instinto a la nomenclatura oficial `mi_l1_*` (RIASEC Adaptativo) y `mi_l2_*` (Psicometría Cognitiva y Micro-Juegos), cumpliendo cero `id`/`pk`/`uid`, cero `AUTO_INCREMENT`, cero `ENUM`, claves naturales/compuestas, 100 % español `snake_case` <= 64 caracteres y snapshots históricos (`clave_plantel_historico`, `codigo_subsistema_historico`, `clave_generacion_escolar`).
2. Implementar los controles neuro-inclusivos obligatorios de `.agent/rules/02-mision-instinto-bd-y-ux.md`: **Modo Lectura Dislexia**, **Audio-Lectura TTS (`es-MX`)** y **Viewport Lock (`h-dvh w-screen overflow-hidden`)**.
3. Retirar contadores `n/N`, porcentajes `%`, cronómetros `Tiempo:` visibles y lenguaje clínico de la interfaz activa de L1 y L2, preservando la telemetría silenciosa para psicometría.

## 2. Entregables Ejecutados
- **Base de Datos (Modelo `v1.2.0` · Contrato `CD-007 v2.0.0`):**
  - Migración reversible `api/database/migrations/2026_12_15_000165_spec004_mision_instinto_esquema_mi_l1_mi_l2_y_snapshots.php` (`302.80ms DONE`):
    - **8 tablas:** `mi_l1_cat_dimensiones_riasec`, `mi_l1_cat_estados_sesion`, `mi_l1_sesiones_vocacionales`, `mi_l1_respuestas_vocacionales`, `mi_l2_cat_dominios_cognitivos`, `mi_l2_catalogo_microjuegos`, `mi_l2_sesiones_cognitivas`, `mi_l2_intentos_microjuego`.
    - **3 vistas CQRS:** `vw_mi_l1_sesiones_resumen`, `vw_mi_l2_sesiones_resumen`, `vw_mi_l2_microjuegos_activos`.
    - **3 SPs:** `sp_mi_l1_iniciar_sesion`, `sp_mi_l2_iniciar_sesion`, `sp_mi_l2_registrar_intento_microjuego`.
- **Neuro-Inclusión UX (100% CSP-safe, 100% tokens `var(--ri-*)`):**
  - `api/public/js/mision-instinto/neuro-inclusion.js` (Modo Dislexia, `window.speechSynthesis` en `es-MX`, Viewport Lock con salida `Escape`).
  - `api/resources/css/themes/theme-default.css` -> `api/public/css/theme-default.css` (`.mi-modo-dislexia`, `.mi-neuro-pill`, `.mi-viewport-lock`).
  - `api/public/js/mision-instinto/engine.js`: eliminación de contadores `n/N`, porcentajes `%` y cronómetros `Tiempo:` visibles en 11 puntos de renderizado.
  - `api/resources/views/dashboard/modulos/seccion_mision_instinto.blade.php` y `seccion_test_vocacional.blade.php`: barra neuro-inclusiva, `"Perfil Explorado"` (cero etiqueta clínica), ocultamiento visual de cronómetro y porcentaje.

## 3. Verificación y Evidencia
- `php artisan retoiguana:auditar-acceso-datos`: `0` accesos directos.
- `php artisan test tests/Feature/Spec004MisionInstintoRelacionalYNeuroInclusionTest.php tests/Feature/AccesoDatosSpOnlyTest.php`: **5 passed (347 assertions)**.
- **Agente `08` (Validador Independiente):** Verificación en `INFORMATION_SCHEMA` + diff de código + pruebas -> veredicto **`CUMPLE`**.
