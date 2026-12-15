# PLA-126 · Manifiesto Técnico de 40 Microjuegos Híbridos, Escenarios Visuales de Tekí, Modo Arcade (15 Niveles) y Ranking 5FN

- **Fecha**: 2026-11-17
- **Estado**: COMPLETADO (100% Verde · Deuda SP-Only = 0 · Regresión Cero)
- **Objetivo**: Implementar el Manifiesto Técnico integral de Misión Instinto con catálogo normalizado de 40 microjuegos (8 por nivel `N1..N5`, incluyendo 17 híbridos de máximo 2 mecánicas), 5 escenarios base y 5 vestuarios vectoriales de Tekí en Canvas 2D, 5 motores estandarizados, rejugabilidad real sin repetición ante fallos, escala Arcade de 15 niveles con activación de Glitch y medición de `cambioMecanicaMs`, ranking normalizado 5FN libre de fuga de CURP, telemetría unificada (`/api/telemetria` y `/api/mision-instinto/telemetria`) y modal UI CSP-safe.

---

## 1. Entregables Realizados

### 1.1 Base de Datos Relacional 5FN y Stored Procedures (`db-arcade`)
- **Migración `api/database/migrations/2026_11_17_000125_manifiesto_microjuegos_hibridos_y_ranking_arcade_pla126.php`**:
  - **Tablas (Cero `AUTO_INCREMENT`, Cero `ENUM`, Cero `JSON` relacional, dominio 100% en español, `utf8mb4_unicode_ci`)**:
    - `cat_microjuegos_mision` (PK `codigo_microjuego` VARCHAR(30), UQ `numero_catalogo`, FK hacia `cat_nivel_metamorfosis`): siembra los 40 microjuegos (`MJ01_BLITZ_DOKU` a `MJ40_SUPERVIVENCIA`), 8 por nivel (`N1..N5`), 17 híbridos con `HYBRID_ENGINE` y máximo 2 mecánicas (`mecanica_primaria` y `mecanica_secundaria`), `nivel_maximo = 15`.
    - `perfil_arcade_alias` (PK `curp_alumno` CHAR(18) con FK hacia `personas(curp)`, UQ `alias_jugador` VARCHAR(20), `codigo_avatar` VARCHAR(30), `opt_in_activo` TINYINT(1), `fecha_actualizacion` DATETIME).
    - `ranking_arcade_mision` (PK natural `codigo_registro_ranking` VARCHAR(40) determinista `'RK-' + SHA2_32`, UQ `(curp_alumno, codigo_microjuego)`, índices `idx_ram_microjuego_desempate`, `idx_ram_nivel_desempate`, `idx_ram_curp`, FKs a `cat_microjuegos_mision` y `cat_nivel_metamorfosis`).
  - **Vistas de Lectura SP-Only**:
    - `vw_mision_catalogo_microjuegos`
    - `vw_mision_perfil_arcade_alias`
    - `vw_mision_ranking_arcade`
  - **Stored Procedures Blindados (validaciones previas antes de `START TRANSACTION;` + `EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;`)**:
    - `sp_mision_configurar_alias_arcade(p_curp, p_alias, p_avatar, p_opt_in)`: valida existencia en `personas` (`[404]`), longitud 3..20 (`[422]`), unicidad case-insensitive de alias (`[409]`) y sincroniza alias/avatar en `ranking_arcade_mision`.
    - `sp_mision_registrar_ranking_arcade(p_curp, p_codigo_microjuego, p_nivel_alcanzado, p_tiempo_total_ms, p_errores, p_precision, p_cambio_mecanica_ms)`: acota niveles `1..15`, conserva únicamente la mejor marca histórica según el orden oficial `nivel_alcanzado DESC -> tiempo_total_ms ASC -> precision_porcentaje DESC`.
    - `sp_sanear_cuentas_demo()`: conserva íntegro el cuerpo de la migración `000124` e incorpora purga de `ranking_arcade_mision` y `perfil_arcade_alias` para cuentas `DEMO%`.

### 1.2 Backend Laravel 13 (`backend-api`)
- **`api/app/Http/Controllers/MisionInstintoController.php` y `api/routes/web.php`** (`middleware: ['auth:web,api', 'throttle:mision-telemetria']`, 100% SP-Only / View-Only):
  - `GET /api/mision-instinto/microjuegos` (`obtenerCatalogoMicrojuegos`): filtros `nivel`, `motor`, `solo_hibridos` leyendo `vw_mision_catalogo_microjuegos`.
  - `GET /api/mision-instinto/arcade/ranking` (`obtenerRankingArcade`): entrega `perfil_arcade`, `top_microjuego`, `top_nivel` y `ranking_global` agregada con desempate oficial y cero exposición de `curp_alumno` (incluyendo bandera booleana `es_propio`).
  - `POST /api/mision-instinto/arcade/alias` (`guardarAliasArcade`): configuración opt-in de alias/avatar vía `sp_mision_configurar_alias_arcade` con respuesta `409` ante alias duplicado.
  - `POST /api/mision-instinto/arcade/registrar` (`registrarResultadoArcade`): registro hasta nivel 15 vía `sp_mision_registrar_ranking_arcade`.
  - `POST /api/mision-instinto/telemetria` y `POST /api/telemetria` (`registrarTelemetriaUnificada`): registro en `perfil_evento` para evento único (`sp_mision_registrar_evento`) o lote (`sp_mision_registrar_eventos_lote`), resolviendo sesión activa en `vw_mision_instinto_sesiones` o devolviendo `422` si no existe sesión.
- **`api/app/Http/Middleware/BloquearEscrituraSandboxMiddleware.php`**:
  - Inclusión de `'api/telemetria'` en `RUTAS_MUTANTES_PERMITIDAS` junto a `'mision-instinto/*'` y `'api/mision-instinto/*'`, habilitando la telemetría unificada para sesiones Demo/Simulador sin relajar aislamiento de producción ni bloqueo de contraseñas.

### 1.3 Motor Canvas 2D e Interfaz Blade CSP-Safe (`engine-juegos`)
- **`api/public/js/mision-instinto/engine.js`** (295,114 bytes · < 3 MB):
  - `ESCENARIOS_VISUALES` (`N1..N5`) con ambientación vectorial diferenciada y 5 vestuarios/accesorios vectoriales de Tekí (`TEKI_AR`, `TEKI_TALLER`, `TEKI_MEDIADOR`, `TEKI_LAB`, `TEKI_CRISIS`), más `drawTekiVestuarioOverlay` y `drawTekiCardEmblem`.
  - `UNIVERSAL_ENGINES` (`GRID_ENGINE`, `CARD_ENGINE`, `GRAPH_ENGINE`, `NARRATIVE_ENGINE`, `HYBRID_ENGINE`) y `MICROGAME_CATALOG` completo con los 40 microjuegos.
  - Rejugabilidad real sin repetición ante fallos (`STORY_VARIANT_POOLS`, `jugadosEnSesion`, `seleccionarVarianteMicrojuego`, `manejarFalloMicrojuego` enviando `MICRO_FAIL` a `/api/telemetria`).
  - Modo Arcade (`ARCADE_PLAY`, `iniciarMicrojuegoArcade`, `arcadeSession`) en escala `1..15`, activación de **Glitch** a partir del nivel 4+, medición de `cambioMecanicaMs` (`CAMBIO_MECANICA` a `/api/telemetria`) y conservación íntegra de `/api/mision-instinto/eventos-lote` y de todas las invariantes de `Pla123`, `Pla116` y `Pla113`.
- **`api/resources/views/dashboard/modulos/seccion_mision_instinto.blade.php`**:
  - Botón `Modo Arcade y Ranking` (`data-mi-action="abrir-arcade"`) y modal `#modalArcadeRanking` 100% CSP-safe (cero `onclick=""` inline, construcción DOM vía `document.createElement` y `textContent`, cero `.innerHTML`, limpieza registrada en `DashboardShell.registrarCleanup`).
  - Perfil Arcade Opt-In, Catálogo filtrable de 40 microjuegos con lanzamiento directo a 15 niveles (`iniciarMicrojuegoArcade`) y Tabs de Ranking (`Top por Microjuego`, `Top por Nivel`, `Ranking Global`).

---

## 2. Verificación de Calidad y Cumplimiento DoD (`qa-verifier`)
- **Auditoría Estática SP-Only (`AccesoDatosSpOnlyTest`)**: **2 passed (8 assertions)** · Deuda nueva = `0`.
- **Suite Dedicada `tests/Feature/Pla126ManifiestoMicrojuegosYModoArcadeTest.php`**: **6 passed (565 assertions)**.
- **Suite Combinada de Regresión e Invariantes** (`MisionInstintoGameEngineTest`, `AdversarialMisionInstintoYGobernanzaPla119Test`, `OptimizacionConcurrencia1kYMisionInstintoPla116Test`, `Pla121GobernanzaSesionesYJuegoTest`, `Pla123RemediacionIntegralTest`, `ValidacionIntegralPlataformaPla113Test`, `Pla125SandboxOperativoYTerminologiaTest`, `Pla126ManifiestoMicrojuegosYModoArcadeTest`): **45 passed (998 assertions)**, `0` fallos.
- **Validación de Sintaxis**: `php -l` sin errores en migración, controlador, middleware, rutas y suite de pruebas; `node --check api/public/js/mision-instinto/engine.js` sin errores.
- **Reindexación GitNexus (`node .gitnexus/run.cjs analyze --index-only`)**: **39,260 nodos | 187,810 aristas | 672 clusters | 758 flujos** (`changed=6, added=3, deleted=0`).
