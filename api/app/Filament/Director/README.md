# Director Panel (`App\Filament\Director`)

## Overview
Groups the Filament resources and widgets for the EMS Campus Director and Coordinator Panel, enforcing strict per-campus (`clave_plantel`) data isolation for teacher registration, student validation, and exam assignment.

## Subdirectories & Boundaries
- `Resources`: [./Resources/README.md](./Resources/README.md) - Filament resources for campus teacher registration by subject (`DocentePlantelResource`), director student enrollment review and exam assignment (`InscripcionDirectorResource`), and coordinator student validation (`ValidacionAspiranteResource`).
- `Widgets`: [./Widgets/README.md](./Widgets/README.md) - Campus-scoped statistical overview widget (`DirectorPlantelStatsWidget`).
