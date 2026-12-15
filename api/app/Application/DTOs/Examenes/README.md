# Examenes DTOs (`App\Application\DTOs\Examenes`)

## Overview
Objetos de transferencia de datos (DTO) inmutables que representan el estado de una sesión de examen cronometrado.

## Interface
- `[ExamenSesionDTO.php:ExamenSesionDTO]` (`final readonly class`)
  - `__construct(string $folioExamen, string $codigoEstado, int $duracionMinutos, ?string $fechaInicio, ?string $fechaFinalizacion, int $segundosRestantes, bool $finalizado, bool $verificadoComite, bool $resultadosPublicados, ?float $calificacionObtenida, ?int $aciertos, int $totalReactivos, array $alumno, array $reactivos, array $respuestas)`

## Invariants
- `[ExamenSesionDTO.php:ExamenSesionDTO]`: Estructura de solo lectura (`readonly`) sin mutadores posteriores a la construcción.

## Side Effects
- `None`

## Verification
- Run: `cd api && php artisan test`
