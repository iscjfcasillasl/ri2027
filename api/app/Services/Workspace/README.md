# Workspace Inspection Services

## Overview

Provides read-only workspace file scanning, path traversal protection, `.env` secret masking, JSON manifest snapshot persistence, and Myers/LCS unified line diff computation for the internal Workspace Explorer.

## Interface

- `[DiffService.php:DiffService::unificado]`: Computes a unified line diff (`contexto` lines around hunks, additions, deletions, and line numbers) between two strings using a longest-common-subsequence (LCS) matrix with a linear fallback for large files.
- `[ExploradorWorkspaceService.php:ExploradorWorkspaceService]`: Scans and inspects the repository workspace via `raiz`, `almacen`, `resolver`, `normalizar`, `esExcluido`, `listar`, `instantaneas`, `ultimaInstantanea`, `crearInstantanea`, `manifiesto`, `cambios`, `indiceCambios`, `recientes`, `buscar`, `resumen`, `archivo`, `diffArchivo`, and `limpiarCache`.

## Invariants

- `[ExploradorWorkspaceService.php:ExploradorWorkspaceService::resolver]` rejects any path containing `..` segments, resolving outside `raiz()` via `realpath`, or matching excluded directories (`.git`, `vendor`, `node_modules`, `storage`, `bootstrap/cache`, `.idea`, `.vscode`, `.fleet`, `public/build`, `public/hot`) by throwing `InvalidArgumentException`.
- `[ExploradorWorkspaceService.php:ExploradorWorkspaceService::archivo]` masks values of `.env*` files (except `.env.example`, `.env.sample`, `.env.template`) with `•••••••• (enmascarado por seguridad)` and skips content extraction for binary extensions or files exceeding `tamano_max_vista_bytes` (`262144` bytes).
- `[DiffService.php:DiffService::unificado]` switches from full LCS matrix dynamic programming to `diffLineal` whenever `count($a) * count($b) > MAX_PRODUCTO_LCS` (`1,200,000`).

## Side Effects

- **Filesystem**: Reads workspace directories and source files under `raiz()`, and writes/reads JSON snapshot manifests (`*.json`) and file copies (`blobs/`) inside `storage/app/workspace-snapshots` `[ExploradorWorkspaceService.php:ExploradorWorkspaceService::crearInstantanea]`.

## Verification

- Run `cd api && php artisan test` to verify workspace traversal guards, `.env` masking, snapshot diffs, and unified diff calculation.
