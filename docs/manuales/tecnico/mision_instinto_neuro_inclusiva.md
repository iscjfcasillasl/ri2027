# Manual Técnico — Misión Instinto Neuro-Inclusiva (Línea 1 RIASEC y Línea 2 Psicometría)

> **Última actualización:** `[2026-12-15 | SPEC-004 / SPEC-006]`  
> **Contrato de Datos:** `CD-007 v2.0.0` (`docs/agent-memory/10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md`)  
> **Versión Visual (`09`):** `mision-instinto-l1-l2 v1.1.0`

## 1. Arquitectura y Aislamiento
- **Aislamiento ético y técnico:** Los datos de Misión Instinto L1/L2 jamás se mezclan con el ranking competitivo de Reto Iguana ni utilizan etiquetas clínicas.
- **Controladores y Vistas:**
  - `api/app/Http/Controllers/MisionInstintoController.php` y `api/app/Http/Controllers/PsicometricoEstudianteController.php`.
  - `api/resources/views/dashboard/modulos/seccion_mision_instinto.blade.php` (L2) y `api/resources/views/dashboard/modulos/seccion_test_vocacional.blade.php` (L1).
  - Motor y neuro-inclusión: `api/public/js/mision-instinto/engine.js` y `api/public/js/mision-instinto/neuro-inclusion.js`.

## 2. Esquema Relacional `mi_l1_*` y `mi_l2_*` (FNBC)
- **Migración reversible:** `api/database/migrations/2026_12_15_000165_spec004_mision_instinto_esquema_mi_l1_mi_l2_y_snapshots.php`.
- **Tablas Línea 1:** `mi_l1_cat_dimensiones_riasec`, `mi_l1_cat_estados_sesion`, `mi_l1_sesiones_vocacionales`, `mi_l1_respuestas_vocacionales`.
- **Tablas Línea 2:** `mi_l2_cat_dominios_cognitivos`, `mi_l2_catalogo_microjuegos`, `mi_l2_sesiones_cognitivas`, `mi_l2_intentos_microjuego`.
- **Vistas CQRS (`vw_mi_l*`):** `vw_mi_l1_sesiones_resumen`, `vw_mi_l2_sesiones_resumen`, `vw_mi_l2_microjuegos_activos`.
- **Procedimientos (`sp_mi_l*`):** `sp_mi_l1_iniciar_sesion`, `sp_mi_l2_iniciar_sesion`, `sp_mi_l2_registrar_intento_microjuego`.
- **Candados cumplidos:** Cero columnas `id`/`pk`/`uid`, cero `AUTO_INCREMENT`, cero `ENUM`, claves naturales/compuestas, `esquema_visual_json` solo para renderizado y snapshots históricos (`clave_plantel_historico`, `codigo_subsistema_historico`, `clave_generacion_escolar`).

## 3. Controles Neuro-Inclusivos (`neuro-inclusion.js`)
- **Modo Lectura Fácil (Dislexia):** Alterna `html.mi-modo-dislexia` (persistido en `localStorage` bajo `ri_mi_modo_dislexia`).
- **Audio-Lectura TTS:** Usa `window.speechSynthesis` en `es-MX` sobre `[data-mi-tts-target]` (persistido bajo `ri_mi_audio_tts`).
- **Viewport Lock:** Aplica `.mi-viewport-lock`, `h-dvh`, `w-screen` y `overflow-hidden` sobre `[data-mi-viewport-target]` con salida por tecla `Escape`.
- **Telemetría silenciosa:** Sin contadores `n/N`, sin porcentajes `%` ni cronómetros `Tiempo:` visibles en pantalla.

## 4. Verificación Automatizada
- `php artisan test tests/Feature/Spec004MisionInstintoRelacionalYNeuroInclusionTest.php tests/Feature/MisionInstintoGameEngineTest.php`.
