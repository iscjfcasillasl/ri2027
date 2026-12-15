# Participantes (`App\Actions\Participantes`)

## Overview
Acción de aplicación para el registro atómico de participantes del certamen Reto Iguana mediante procedimientos almacenados en MySQL/MariaDB.

## Interface
- `[RegistrarParticipanteAction.php:RegistrarParticipanteAction]`
  - `execute(array $datos, string $ip): string`: Invoca el procedimiento almacenado de registro y devuelve el folio oficial generado.

## Invariants
- `[RegistrarParticipanteAction.php:execute]`: Normaliza cadenas de identidad (`curp`, `nombres`, `primer_apellido`, `segundo_apellido`, `nombre_equipo`, `nombre_asesor`) a mayúsculas sin espacios laterales y `correo_electronico` a minúsculas.
- `[RegistrarParticipanteAction.php:execute]`: Resuelve por defecto la convocatoria desde `vw_convocatorias_activas.codigo_convocatoria` (fallback `'CONV2027'`) y categoría `'MAT'` cuando no se especifican en `$datos`.
- `[RegistrarParticipanteAction.php:execute]`: Lanza `\RuntimeException` si la transacción en base de datos no devuelve un atributo `folio` no vacío.
- `[RegistrarParticipanteAction.php:execute]`: Traduce errores de clave duplicada (`Duplicate entry` / `1062`) o validación de `RENAPO` a `Illuminate\Validation\ValidationException` sobre el campo `curp`.

## Side Effects
- `[RegistrarParticipanteAction.php:execute]`: Consulta de lectura sobre la vista `vw_convocatorias_activas`.
- `[RegistrarParticipanteAction.php:execute]`: Ejecuta `CALL sp_registrar_participante_reto(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @p_folio_generado)` mutando el estado de registro en la base de datos.
- `[RegistrarParticipanteAction.php:execute]`: Registra excepciones no controladas mediante el helper `report($e)`.

## Verification
- Run: `cd api && php artisan test`
