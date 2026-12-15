# Console

## Overview

Coordinates CLI entrypoints and scheduled maintenance commands for the Reto Iguana platform.

## Architecture

- **[`./Commands`](./Commands/README.md)**: Artisan command handlers for SP-only data access auditing, Super Admin provisioning, convocatoria expiration, Python-backed EMS and postal catalog imports, workspace snapshots, and CSS theme publishing.

## Cross-Cutting Invariants

- All database mutations initiated from CLI commands execute through stored procedures (`CALL sp_*`) or read-only views (`vw_*`), preserving the SP-only data-access baseline enforced by [`./Commands/README.md`](./Commands/README.md).
