# Filament Admin Pages Views (`api/resources/views/filament/admin/pages`)

## Overview
Blade view templates backing custom Filament v5 admin panel pages (`app/Filament/Admin/Pages/`).

## Responsibility
- Render the collegiate results publication interface (`PublicacionResultadosPage`) allowing the Evaluating Committee to inspect, publish, or hide Phase 1 exam results per thematic axis (`codigo_eje`).

## Interface
- `publicacion-resultados-page.blade.php`: Renders `<x-filament-panels::page>` iterating `$this->estadisticasEjes`, binding `wire:click="seleccionarEje"`, `wire:click="publicarResultadosEje"`, and `wire:click="ocultarResultadosEje"`, and displaying `$this->resultadosEje` when `$this->ejeActual['esta_publicado']` is true `[publicacion-resultados-page.blade.php:estadisticasEjes]`.

## Key Invariants & Rules
- **Institutional Confidentiality Gate**: Student rankings and scores (`$this->resultadosEje`) remain hidden behind the "Resultados Oficiales en Reserva Institucional" lock state until `$ejeAct['esta_publicado']` is true `[publicacion-resultados-page.blade.php:$ejeAct]`.

## Side Effects & I/O
- Dispatches Livewire actions (`seleccionarEje`, `publicarResultadosEje`, `ocultarResultadosEje`) to `App\Filament\Admin\Pages\PublicacionResultadosPage` `[publicacion-resultados-page.blade.php:publicarResultadosEje]`.
