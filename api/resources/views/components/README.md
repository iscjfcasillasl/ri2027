# Anonymous Blade UI Components (`api/resources/views/components`)

## Overview
Contains reusable anonymous Blade UI components for SEPOMEX postal/settlement lookup, accredited EMS school search, multi-step wizard tabs, dashboard sidebar, theme switching, and user avatars.

## Interface
- `[buscador-codigo-postal.blade.php:x-buscador-codigo-postal]` — Interactive SEPOMEX address finder supporting fast postal-code/locality search (`modoBusqueda === 'rapida'`) and hierarchical state/municipality/settlement selection (`modoBusqueda === 'estado_municipio'`). Props: `postalResuelto`, `codigoPostal`, `idAsentamiento`, `domicilioResumen`, `mostrarSugerencias`, `asentamientosSugeridos`, `terminoBusqueda`, `wireTermino`, `wireSeleccionar`, `wireCambiar`, `modoBusqueda`, `wireCambiarModo`, `estados`, `municipios`, `asentamientosMunicipio`, `filtroEstado`, `filtroMunicipio`, `terminoAsentamiento`, `wireEstado`, `wireMunicipio`, `wireTerminoAsentamiento`.
- `[buscador-plantel-procedencia.blade.php:x-buscador-plantel-procedencia]` — Accredited EMS school selector displaying subsystem logos, CCT badges, and public/private funding badges (`tipo_sostenimiento`). Props: `plantelResuelto`, `clavePlantel`, `plantelResumen`, `plantelDetalle`, `mostrarSugerencias`, `plantelesSugeridos`, `terminoBusqueda`, `wireTermino`, `wireSeleccionar`, `wireCambiar`.
- `[componente-cp-asentamiento.blade.php:x-componente-cp-asentamiento]` — Alias wrapper forwarding all address-search props to `<x-buscador-codigo-postal>`.
- `[sidebar-dashboard.blade.php:x-sidebar-dashboard]` — Wrapper component delegating to `@include('partials.dashboard-sidebar')`.
- `[tab-menu-panel.blade.php:x-tab-menu-panel]` — Standardized multi-step wizard tab header and panel container (`pasos`, `pasoActual`, `wireClick`, `id`).
- `[theme-toggle.blade.php:x-theme-toggle]` — Wrapper component delegating to `@include('partials.theme-toggle')` (`id`, `showLabel`).
- `[user-avatar.blade.php:x-user-avatar]` — Wrapper component delegating to `@include('partials.user-avatar')` (`user`, `name`, `gender`, `avatarUrl`, `size`, `id`).
- Subdirectories:
  - [`./layouts/README.md`](./layouts/README.md) — Root HTML5 layout components (`app`, `auth`, `workspace`).

## Invariants
- `[buscador-codigo-postal.blade.php:x-buscador-codigo-postal]` & `[buscador-plantel-procedencia.blade.php:x-buscador-plantel-procedencia]` — Normalizes user search input to uppercase via `@input="$el.value = $el.value.toUpperCase()"` and binds selections by natural keys (`id_asentamiento` and `clave_plantel`).

## Side Effects
- Dispatches Livewire property updates (`wire:model.live.debounce.300ms`) and method calls (`wire:click` / `@this.call`) to the parent Livewire component.

## Verification
- Run: `cd api && php artisan test`
