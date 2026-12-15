# Plantel Directory Livewire Views (`api/resources/views/livewire/planteles`)

## Overview
Blade template backing the `App\Livewire\Planteles\PlantelDirectory` component for reactive searching, subsystem filtering, and pagination of EMS planteles hydrated from read models.

## Responsibility
- Render reactive search (`searchTerm`), subsystem filter (`subsistemaFilter`), participant toggle (`soloParticipantes`), and paginated table of `PlantelReadModel` items.

## Interface
- `plantel-directory.blade.php`: Binds `wire:model.live.debounce.300ms="searchTerm"`, `wire:model.live="subsistemaFilter"`, and `wire:model.live="soloParticipantes"`, iterating `$planteles` (`clavePlantel`, `nombre`, `nombreDirector`, `siglas`, `nombreAsentamiento`, `codigoPostal`, `participaEvento`) and rendering `{{ $planteles->links() }}` `[plantel-directory.blade.php:searchTerm]`, `[plantel-directory.blade.php:$planteles]`.

## Key Invariants & Rules
- **Natural Key Row Identity**: Table rows are keyed by the natural plantel identifier `wire:key="plantel-{{ $plantel->clavePlantel }}"` `[plantel-directory.blade.php:clavePlantel]`.

## Side Effects & I/O
- Triggers Livewire round-trips on debounced text input, subsystem selection, and pagination links `[plantel-directory.blade.php:subsistemaFilter]`.
