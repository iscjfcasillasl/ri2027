# Livewire Workspace Explorer

## Overview

Provides an interactive, read-only Livewire IDE-style workspace inspector (`ExploradorWorkspace`) for authorized roles to browse project files, search filenames, create or compare manifest snapshots, and inspect unified line diffs.

## Interface

- `[ExploradorWorkspace.php:ExploradorWorkspace::mount]`: Enforces workspace availability and role authorization, ensures an initial baseline snapshot exists, and expands top-level directories (`api/app`, `api/routes`, `api/tests`, `planes`).
- `[ExploradorWorkspace.php:ExploradorWorkspace::refrescar]`: Clears the workspace scan cache (`ExploradorWorkspaceService::limpiarCache`) and refreshes the active view.
- `[ExploradorWorkspace.php:ExploradorWorkspace::crearInstantanea]`: Creates a new workspace snapshot labeled `etiquetaNueva` with origin `ui` and selects it as the active comparison baseline.
- `[ExploradorWorkspace.php:ExploradorWorkspace::alternar]`: Expands or collapses a relative directory path in the tree state (`abiertos`).
- `[ExploradorWorkspace.php:ExploradorWorkspace::seleccionar]`: Selects a file path and switches the right pane to either `contenido` or `diff`.
- `[ExploradorWorkspace.php:ExploradorWorkspace::verVista]`: Switches the left navigation tab between `arbol`, `cambios`, `recientes`, and `buscar`.
- `[ExploradorWorkspace.php:ExploradorWorkspace::verPanel]`: Switches the main inspection pane between `resumen`, `contenido`, and `diff`.
- `[ExploradorWorkspace.php:ExploradorWorkspace::updatedBusqueda]`: Automatically activates the `buscar` tab when the search query reaches at least 2 characters.
- `[ExploradorWorkspace.php:ExploradorWorkspace::render]`: Computes workspace summary metrics, change indices against `instantaneaActiva`, tree nodes, and selected file content/diffs for `livewire.workspace.explorador-workspace`.

## Invariants

- Mounting `[ExploradorWorkspace.php:ExploradorWorkspace::mount]` aborts with HTTP `404` if `config('workspace.habilitado')` is false, and aborts with HTTP `403` if the authenticated user is missing or their `codigo_rol` is not in `config('workspace.roles')` (`ADM`, `SUPER_ADMIN`, `DPTO_ACAD`, `DPTO_PLAN`).
- Directory expansion in `[ExploradorWorkspace.php:ExploradorWorkspace::construirArbol]` recurses only into directories present in `abiertos` and skips paths rejected by `ExploradorWorkspaceService`.

## Side Effects

- **Filesystem & Cache**: Reads workspace files and creates/reads JSON snapshot manifests under `storage/app/workspace-snapshots`, and flushes in-memory scan state via `ExploradorWorkspaceService` `[ExploradorWorkspace.php:ExploradorWorkspace::crearInstantanea]`, `[ExploradorWorkspace.php:ExploradorWorkspace::refrescar]`.

## Verification

- Run `cd api && php artisan test` to verify workspace authorization and explorer behavior.
