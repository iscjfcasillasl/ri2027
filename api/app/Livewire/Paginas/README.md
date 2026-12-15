# Livewire Public Pages

## Overview

Provides Livewire page components for the public-facing Reto Iguana portal, rendering institutional landings, olympiad categories, active convocatorias, schedules, participating EMS campuses, awards, official results by STEM axis, legal notices, and QR document authenticity verification.

## Interface

- `[Categorias.php:Categorias::render]`: Renders the knowledge axes and olympiad categories page (`livewire.paginas.categorias`).
- `[Contacto.php:Contacto::render]`: Renders the institutional contact information page (`livewire.paginas.contacto`).
- `[Convocatorias.php:Convocatorias::render]`: Renders the olympiad convocatoria details page (`livewire.paginas.convocatorias`).
- `[Cronograma.php:Cronograma::render]`: Renders the event timeline and schedule milestones page (`livewire.paginas.cronograma`).
- `[Inicio.php:Inicio::render]`: Renders the main portal landing page (`livewire.paginas.inicio`).
- `[Planteles.php:Planteles::render]`: Renders the participating EMS campuses directory page (`livewire.paginas.planteles`).
- `[Premiacion.php:Premiacion::render]`: Renders the stimuli, medals, and awards page (`livewire.paginas.premiacion`).
- `[Privacidad.php:Privacidad::render]`: Renders the privacy notice page (`livewire.paginas.privacidad`).
- `[Resultados.php:Resultados::cambiarEje]`: Switches the active STEM knowledge axis (`MAT`, `FIS`, `QUI`, `BIO`) for official results filtering.
- `[Resultados.php:Resultados::render]`: Queries `CALL sp_consultar_resultados_oficiales(?)` for `RETO-IGUANA-2026`, groups results by `codigo_eje`, and renders `livewire.paginas.resultados`.
- `[Terminos.php:Terminos::render]`: Renders the terms and conditions page (`livewire.paginas.terminos`).
- `[VerificarDocumento.php:VerificarDocumento::mount]`: Looks up an issued recognition or pre-registration folio in `vw_documentos_expedidos_detalle` by `folio_documento` (uppercased and trimmed) and populates `esValido` and `documento`.
- `[VerificarDocumento.php:VerificarDocumento::render]`: Renders the public document verification view (`livewire.paginas.verificar-documento`).

## Invariants

- All public page components render inside the shared `components.layouts.app` layout `[Inicio.php:Inicio::render]`, `[Resultados.php:Resultados::render]`.
- `[VerificarDocumento.php:VerificarDocumento::mount]` normalizes `folio` with `strtoupper(trim($folio))` before querying `vw_documentos_expedidos_detalle` and sets `esValido = true` if and only if a matching view record exists.
- `[Resultados.php:Resultados::render]` catches database exceptions during `CALL sp_consultar_resultados_oficiales('RETO-IGUANA-2026')` and falls back to an empty collection without failing page rendering.

## Side Effects

- **Database**: Calls `CALL sp_consultar_resultados_oficiales('RETO-IGUANA-2026')` `[Resultados.php:Resultados::render]` and queries read-only view `vw_documentos_expedidos_detalle` `[VerificarDocumento.php:VerificarDocumento::mount]`.

## Verification

- Run `cd api && php artisan test` to verify public portal page rendering and document verification routes.
