# Admin Filament Pages

## Overview
Provides custom Filament pages in the Admin panel for collegiate verification, publication, and suspension of official olympiad exam results by knowledge axis (`PublicacionResultadosPage`).

## Interface
- `[PublicacionResultadosPage.php:PublicacionResultadosPage]` — Custom `Filament\Pages\Page` (`$slug = 'publicacion-resultados'`, `$view = 'filament.admin.pages.publicacion-resultados-page'`) exposing:
  - `[PublicacionResultadosPage.php:mount]` — Initializes `$ejeSeleccionado` with the first active axis from `vw_cat_ejes_conocimiento_activos`.
  - `[PublicacionResultadosPage.php:seleccionarEje]` — Switches the active `$ejeSeleccionado`.
  - `[PublicacionResultadosPage.php:getEstadisticasEjesProperty]` — Computes per-axis counts (`total_examenes`, `total_evaluados`, `total_verificados`, `total_publicados`), averages, maximum scores, and publication status across `Examen`.
  - `[PublicacionResultadosPage.php:getEjeActualProperty]` — Returns metadata for the currently selected axis.
  - `[PublicacionResultadosPage.php:getParticipantesEjeProperty]` — Returns ranked participant results for the selected axis via `sp_consultar_resultados_oficiales`.
  - `[PublicacionResultadosPage.php:publicarResultadosEje]` — Publishes and verifies results for `$codigoEje` via `sp_publicar_resultados_eje`.
  - `[PublicacionResultadosPage.php:ocultarResultadosEje]` — Suspends/hides published results for `$codigoEje` via `sp_ocultar_resultados_eje`.

## Invariants
- `[PublicacionResultadosPage.php:getEstadisticasEjesProperty]` considers an axis published (`esta_publicado`) only when `$publicados > 0 && $publicados >= $evaluados && $evaluados > 0`.
- `[PublicacionResultadosPage.php:getParticipantesEjeProperty]` returns `[]` if `$this->ejeSeleccionado` is null or `$ejeActual['esta_publicado']` is false, preventing unverified or unpublished results from being listed.
- `[PublicacionResultadosPage.php:publicarResultadosEje]` and `[PublicacionResultadosPage.php:ocultarResultadosEje]` default `$evaluadorCurp` to `'ADMI010101HNNSXX01'` when `auth()->user()?->curp` is null.

## Side Effects
- Queries view `vw_cat_ejes_conocimiento_activos` and model `App\Models\Examen`.
- Executes stored procedures `DB::select('CALL sp_consultar_resultados_oficiales(?)', ...)`, `DB::select('CALL sp_publicar_resultados_eje(?, ?)', ...)`, and `DB::select('CALL sp_ocultar_resultados_eje(?, ?)', ...)`, and dispatches Filament notifications.

## Verification
- Run: `cd api && php artisan test`
