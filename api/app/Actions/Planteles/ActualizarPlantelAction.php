<?php

declare(strict_types=1);

namespace App\Actions\Planteles;

use Illuminate\Support\Facades\DB;
use Throwable;

class ActualizarPlantelAction
{
    /**
     * Actualiza el plantel vía procedimiento almacenado sp_actualizar_plantel_medio_superior.
     * Si la clave natural cambia, el motor dispara automáticamente ON UPDATE CASCADE
     * y el trigger de auditoría trg_planteles_medio_superior_au_auditoria asienta el hash SHA-256.
     */
    public function execute(string $cveActual, array $datos): void
    {
        try {
            DB::statement('CALL sp_actualizar_plantel_medio_superior(?, ?, ?, ?, ?, ?)', [
                $cveActual,
                strtoupper(trim((string) ($datos['cve_institucion'] ?? $datos['clave_plantel']))),
                strtoupper(trim((string) ($datos['nombre_institucion'] ?? $datos['nombre']))),
                strtoupper(trim((string) ($datos['cve_subsistema'] ?? $datos['codigo_subsistema']))),
                trim((string) $datos['codigo_postal']),
                trim((string) ($datos['id_asentamiento'] ?? '')),
            ]);
        } catch (Throwable $e) {
            report($e);
            throw new \RuntimeException('No se pudo actualizar el plantel en la base de datos: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
