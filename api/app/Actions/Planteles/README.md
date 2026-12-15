# Planteles (`App\Actions\Planteles`)

## Overview
Acción de aplicación para la actualización de datos de planteles de Educación Media Superior mediante procedimientos almacenados.

## Interface
- `[ActualizarPlantelAction.php:ActualizarPlantelAction]`
  - `execute(string $cveActual, array $datos): void`: Actualiza los atributos de un plantel identificado por `$cveActual`.

## Invariants
- `[ActualizarPlantelAction.php:execute]`: Normaliza `cve_institucion`/`clave_plantel`, `nombre_institucion`/`nombre` y `cve_subsistema`/`codigo_subsistema` a mayúsculas sin espacios laterales antes de invocar el procedimiento almacenado.
- `[ActualizarPlantelAction.php:execute]`: Encapsula cualquier fallo de base de datos lanzando `\RuntimeException` tras invocar `report($e)`.

## Side Effects
- `[ActualizarPlantelAction.php:execute]`: Ejecuta `CALL sp_actualizar_plantel_medio_superior(?, ?, ?, ?, ?, ?)` en la base de datos.
- `[ActualizarPlantelAction.php:execute]`: Registra excepciones mediante `report($e)`.

## Verification
- Run: `cd api && php artisan test`
