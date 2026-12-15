# Persistence Outbound Concerns (`App\Infrastructure\Adapters\Outbound\Persistence\Concerns`)

## Overview
Trait de bajo nivel para la invocación segura de procedimientos almacenados MySQL/MariaDB mediante PDO, manejo de variables `OUT` de sesión, limpieza de cursores múltiples y traducción de errores SQL a excepciones de dominio.

## Interface
- `[HandlesStoredProcedureCalls.php:HandlesStoredProcedureCalls]` (`trait`)
  - `executeReadSp(string $spName, array $params = []): array`: Ejecuta `CALL {$spName}(...)` y retorna las filas como `array<int, object>` (`PDO::FETCH_OBJ`).
  - `executeMutationSp(string $spName, array $params = []): bool`: Ejecuta un procedimiento almacenado de mutación y retorna el estado booleano de ejecución.
  - `executeMutationWithResultSp(string $spName, array $params = []): ?object`: Ejecuta un procedimiento almacenado de mutación y retorna la primera fila de confirmación o `null`.
  - `executeMutationWithOutParamsSp(string $spName, array $inParams, array $outVarNames): object`: Ejecuta `CALL {$spName}(..., @var)` seguido de `SELECT @var AS var` y retorna un objeto con las variables de salida.
  - `translateQueryException(Throwable $e, string $spName = ''): DomainPersistenceException`: Convierte excepciones PDO/SQL en instancias tipadas de `DomainPersistenceException`.

## Invariants
- `[HandlesStoredProcedureCalls.php:cleanCursor]`: Consume siempre todos los conjuntos de resultados residuales (`while ($stmt->nextRowset())`) y ejecuta `$stmt->closeCursor()` tras cada llamada para prevenir el error `SQLSTATE[HY000]: 2014`.
- `[HandlesStoredProcedureCalls.php:translateQueryException]`: Mapea el código MySQL `1644` / `SQLSTATE '45000'` a `DomainPersistenceException::fromBusinessConstraint`, el código `1062` a `DomainPersistenceException::fromDuplicateKey`, y los códigos `1451` / `1452` a `DomainPersistenceException::fromForeignKeyConstraint`.

## Side Effects
- `[HandlesStoredProcedureCalls.php:executeReadSp]`, `[HandlesStoredProcedureCalls.php:executeMutationSp]`, `[HandlesStoredProcedureCalls.php:executeMutationWithResultSp]`, `[HandlesStoredProcedureCalls.php:executeMutationWithOutParamsSp]`: Prepara y ejecuta sentencias `CALL` (y `SELECT @var` para parámetros `OUT`) sobre la conexión PDO activa (`DB::connection()->getPdo()`).
- `[HandlesStoredProcedureCalls.php:translateQueryException]`: Registra errores SQL no catalogados en `Log::error`.

## Verification
- Run: `cd api && php artisan test`
