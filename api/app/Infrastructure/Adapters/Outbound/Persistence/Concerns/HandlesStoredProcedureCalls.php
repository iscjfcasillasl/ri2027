<?php

namespace App\Infrastructure\Adapters\Outbound\Persistence\Concerns;

use App\Domain\Exceptions\DomainPersistenceException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

trait HandlesStoredProcedureCalls
{
    /**
     * Ejecuta un procedimiento almacenado de lectura sobre Vistas o tablas.
     * Limpia los cursores PDO residuales para evitar el error SQLSTATE[HY000]: 2014.
     *
     * @param array<int, mixed> $params
     * @return array<int, object>
     */
    protected function executeReadSp(string $spName, array $params = []): array
    {
        try {
            $pdo = DB::connection()->getPdo();
            $placeholders = !empty($params) ? implode(', ', array_fill(0, count($params), '?')) : '';
            $stmt = $pdo->prepare("CALL {$spName}({$placeholders})");

            $this->bindParameters($stmt, $params);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];

            $this->cleanCursor($stmt);

            return $rows;
        } catch (Throwable $e) {
            throw $this->translateQueryException($e, $spName);
        }
    }

    /**
     * Ejecuta un procedimiento almacenado de mutación (INSERT / UPDATE / DELETE).
     *
     * @param array<int, mixed> $params
     */
    protected function executeMutationSp(string $spName, array $params = []): bool
    {
        try {
            $pdo = DB::connection()->getPdo();
            $placeholders = !empty($params) ? implode(', ', array_fill(0, count($params), '?')) : '';
            $stmt = $pdo->prepare("CALL {$spName}({$placeholders})");

            $this->bindParameters($stmt, $params);
            $result = $stmt->execute();

            $this->cleanCursor($stmt);

            return (bool) $result;
        } catch (Throwable $e) {
            throw $this->translateQueryException($e, $spName);
        }
    }

    /**
     * Ejecuta una mutación por procedimiento almacenado que retorna una fila de confirmación.
     *
     * @param array<int, mixed> $params
     */
    protected function executeMutationWithResultSp(string $spName, array $params = []): ?object
    {
        try {
            $pdo = DB::connection()->getPdo();
            $placeholders = !empty($params) ? implode(', ', array_fill(0, count($params), '?')) : '';
            $stmt = $pdo->prepare("CALL {$spName}({$placeholders})");

            $this->bindParameters($stmt, $params);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_OBJ);
            $this->cleanCursor($stmt);

            return $row ?: null;
        } catch (Throwable $e) {
            throw $this->translateQueryException($e, $spName);
        }
    }

    /**
     * Ejecuta una mutación con parámetros IN y variables OUT de sesión MySQL.
     *
     * @param array<int, mixed> $inParams
     * @param array<int, string> $outVarNames Nombres sin '@' (ej. ['p_folio_salida', 'p_estatus'])
     */
    protected function executeMutationWithOutParamsSp(string $spName, array $inParams, array $outVarNames): object
    {
        try {
            $pdo = DB::connection()->getPdo();
            
            $inPlaceholders = !empty($inParams) ? array_fill(0, count($inParams), '?') : [];
            $outSessionVars = array_map(fn(string $var) => "@{$var}", $outVarNames);

            $allArgs = array_merge($inPlaceholders, $outSessionVars);
            $argString = implode(', ', $allArgs);

            $callStmt = $pdo->prepare("CALL {$spName}({$argString})");
            $this->bindParameters($callStmt, $inParams);
            $callStmt->execute();
            $this->cleanCursor($callStmt);

            // Consultar las variables OUT de sesión
            if (!empty($outVarNames)) {
                $selectCols = implode(', ', array_map(fn($v) => "@{$v} AS {$v}", $outVarNames));
                $selectStmt = $pdo->query("SELECT {$selectCols}");
                $outResult = $selectStmt->fetch(PDO::FETCH_OBJ);
                $this->cleanCursor($selectStmt);
                return $outResult ?: (object)[];
            }

            return (object)[];
        } catch (Throwable $e) {
            throw $this->translateQueryException($e, $spName);
        }
    }

    /**
     * Asocia los parámetros tipados al PDOStatement.
     *
     * @param array<int, mixed> $params
     */
    private function bindParameters(PDOStatement $stmt, array $params): void
    {
        foreach (array_values($params) as $index => $value) {
            $position = $index + 1;
            if (is_null($value)) {
                $stmt->bindValue($position, null, PDO::PARAM_NULL);
            } elseif (is_int($value)) {
                $stmt->bindValue($position, $value, PDO::PARAM_INT);
            } elseif (is_bool($value)) {
                $stmt->bindValue($position, $value ? 1 : 0, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($position, (string) $value, PDO::PARAM_STR);
            }
        }
    }

    /**
     * Limpia los cursores de resultado restantes en el driver PDO.
     */
    private function cleanCursor(?PDOStatement $stmt): void
    {
        if ($stmt instanceof PDOStatement) {
            try {
                while ($stmt->nextRowset()) {
                    // Consumir conjuntos residuales
                }
            } catch (Throwable) {
                // Ignorar excepción si el driver no soporta más conjuntos
            }
            $stmt->closeCursor();
        }
    }

    /**
     * Traduce excepciones SQL a DomainPersistenceException con severidad controlada.
     */
    protected function translateQueryException(Throwable $e, string $spName = ''): DomainPersistenceException
    {
        $code = (int) $e->getCode();
        $message = $e->getMessage();

        // Extraer código de driver de PDOException o QueryException
        if ($e instanceof QueryException && isset($e->errorInfo[1])) {
            $code = (int) $e->errorInfo[1];
        } elseif ($e instanceof PDOException && isset($e->errorInfo[1])) {
            $code = (int) $e->errorInfo[1];
        }

        // 1. Mensaje de negocio enviado por SIGNAL SQLSTATE '45000' (Código MySQL 1644)
        if ($code === 1644 || str_contains($message, '45000')) {
            // Limpiar prefijo SQLSTATE si viene en el texto
            if (preg_match('/1644\s+(.+)$/i', $message, $matches)) {
                $businessMessage = trim($matches[1]);
            } else {
                $businessMessage = preg_replace('/SQLSTATE\[.*?\]:\s*/i', '', $message);
            }
            return DomainPersistenceException::fromBusinessConstraint($businessMessage);
        }

        // 2. Clave duplicada (Código MySQL 1062)
        if ($code === 1062) {
            return DomainPersistenceException::fromDuplicateKey('El registro con esta clave o identificador ya existe.');
        }

        // 3. Restricción de llave foránea (Códigos MySQL 1451 / 1452)
        if ($code === 1451 || $code === 1452) {
            return DomainPersistenceException::fromForeignKeyConstraint(
                'No es posible completar la operación debido a integridad referencial con otros registros.'
            );
        }

        // 4. Errores inesperados de base de datos
        Log::error("Error en ejecución de Stored Procedure {$spName}: {$message}", [
            'exception' => $e,
            'sp' => $spName,
        ]);

        return new DomainPersistenceException(
            message: 'Ocurrió un error en el servidor de base de datos al procesar la solicitud.',
            alertType: 'error',
            driverCode: $code,
            previous: $e
        );
    }
}
