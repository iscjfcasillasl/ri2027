<?php

declare(strict_types=1);

namespace App\Support;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Helper centralizado de saneamiento de excepciones (PLA-146).
 * Registra el error real en bitácora del servidor y NUNCA expone trazas SQL,
 * nombres de tablas/columnas ni errores internos SMTP en respuestas JSON al cliente.
 */
final class ErrorSeguro
{
    public static function mensajeSeguro(Throwable $e, string $fallback = 'Ocurrió un error al procesar la solicitud. Intenta nuevamente.'): string
    {
        if ($e instanceof DomainException) {
            $msg = trim($e->getMessage());
            return $msg !== '' ? $msg : $fallback;
        }

        $raw = (string) $e->getMessage();

        // Mensajes de negocio explícitos emitidos por SIGNAL SQLSTATE '45000' (código MySQL 1644)
        if (str_contains($raw, '1644')) {
            $extraido = preg_replace('/^.*1644\s+(?:\[(?:403|404|409|422)\]\s*)?(.+?)(\s+\(Connection:|$).*$/s', '$1', $raw);
            if (is_string($extraido)) {
                $limpio = trim($extraido);
                if ($limpio !== '' && !str_contains($limpio, 'SQLSTATE') && !str_contains($limpio, 'SELECT ') && !str_contains($limpio, 'CALL ')) {
                    return $limpio;
                }
            }
        }

        return $fallback;
    }

    public static function responder(
        Throwable $e,
        string $contexto,
        string $fallback = 'No fue posible completar la operación en este momento.',
        int $status = 500,
        string $claveMensaje = 'message'
    ): JsonResponse {
        Log::error("[{$contexto}] " . $e->getMessage(), [
            'exception' => $e::class,
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
        ]);

        return response()->json([
            'success'     => false,
            $claveMensaje => self::mensajeSeguro($e, $fallback),
        ], $status);
    }
}
