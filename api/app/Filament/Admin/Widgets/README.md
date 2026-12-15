# Admin Filament Widgets

## Overview
Provides statistical overview widgets for the Admin panel to monitor student pre-registrations and participating campuses.

## Interface
- `[EstadisticasPreRegistroOverview.php:EstadisticasPreRegistroOverview]` — Extends `Filament\Widgets\StatsOverviewWidget`; implements `[EstadisticasPreRegistroOverview.php:getStats]` returning four `Stat` cards (`Total Pre-Registros`, `Edición 2027 Activa`, `Candidatos 6º Semestre`, `Planteles Concursantes`).

## Invariants
- `[EstadisticasPreRegistroOverview.php:getStats]` filters active edition counts by `codigo_convocatoria = 'CONV2027'`, 6th-semester candidates via `whereHas('alumno', fn ($q) => $q->where('semestre', 6))`, and distinct campuses by `distinct('clave_plantel')->count('clave_plantel')`.

## Side Effects
- Executes read-only aggregate Eloquent queries against `App\Models\Inscripcion` and `App\Models\Alumno`.

## Verification
- Run: `cd api && php artisan test`
