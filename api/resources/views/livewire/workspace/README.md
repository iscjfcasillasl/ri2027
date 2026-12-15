# Workspace Explorer Livewire Views (`api/resources/views/livewire/workspace`)

## Overview
Blade templates for the read-only VS Code-style workspace file explorer and snapshot diff viewer (`App\Livewire\Workspace\ExploradorWorkspace`).

## Responsibility
- Render the snapshot selector, diff summary counters (`modificados`, `nuevos`, `eliminados`, `total`), recursive directory tree (`partial-arbol.blade.php`), flat search/filter results (`partial-resultado.blade.php`), and side-by-side file metadata/content inspector.

## Interface
- `explorador-workspace.blade.php`: Master explorer view binding `wire:model.live="instantaneaId"`, `wire:model="nuevaEtiqueta"`, `wire:click="crearInstantanea"`, `wire:click="refrescar"`, `wire:model.live.debounce.250ms="busqueda"`, and `wire:model.live="filtroEstado"` `[explorador-workspace.blade.php:instantaneaId]`.
- `partial-arbol.blade.php`: Recursive directory/file tree partial rendering `$nodos` with `wire:click="alternar(@js($nodo['ruta']))"` for folders and `wire:click="seleccionar(@js($nodo['ruta']))"` for files `[partial-arbol.blade.php:alternar]`.
- `partial-resultado.blade.php`: Flat file result row partial rendering `$item['ruta']`, status badge (`M`, `A`, `D`), and modification timestamp with `wire:click="seleccionar(@js($item['ruta']))"` `[partial-resultado.blade.php:seleccionar]`.

## Key Invariants & Rules
- **Read-Only Workspace Inspection**: Templates expose only snapshot creation (`crearInstantanea`), tree navigation (`alternar`, `seleccionar`), and refresh (`refrescar`) actions without any file mutation controls `[explorador-workspace.blade.php:crearInstantanea]`.

## Side Effects & I/O
- Invokes Livewire actions on `ExploradorWorkspace` (`crearInstantanea`, `refrescar`, `alternar`, `seleccionar`) which read workspace files and manage snapshot JSON files on disk `[explorador-workspace.blade.php:refrescar]`.
