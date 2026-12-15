<?php

declare(strict_types=1);

namespace App\Actions\Participantes;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegistrarParticipanteAction
{
    /**
     * Invoca el procedimiento almacenado sp_registrar_participante_reto
     * ejecutando una transacción atómica soberana en MySQL y recuperando el folio compacto generado.
     */
    public function execute(array $datos, string $ip): string
    {
        try {
            $convocatoriaActiva = DB::table('vw_convocatorias_activas')
                ->value('codigo_convocatoria') ?? 'CONV2027';

            $resultado = DB::select('CALL sp_registrar_participante_reto(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @p_folio_generado)', [
                $datos['cve_convocatoria'] ?? $datos['cve_identidad'] ?? $convocatoriaActiva,
                strtoupper(trim((string) $datos['curp'])),
                strtoupper(trim((string) ($datos['nombres'] ?? $datos['nombre']))),
                strtoupper(trim((string) $datos['primer_apellido'])),
                !empty($datos['segundo_apellido']) ? strtoupper(trim((string) $datos['segundo_apellido'])) : null,
                strtolower(trim((string) $datos['correo_electronico'])),
                trim((string) ($datos['telefono_contacto'] ?? $datos['telefono'] ?? '')),
                $datos['cve_institucion'] ?? $datos['clave_plantel'],
                $datos['cve_categoria'] ?? $datos['codigo_eje'] ?? 'MAT',
                strtoupper(trim((string) ($datos['nombre_equipo'] ?? 'Equipo General'))),
                !empty($datos['nombre_asesor']) ? strtoupper(trim((string) $datos['nombre_asesor'])) : null,
                $ip,
            ]);

            $folio = $resultado[0]->folio ?? null;

            if (empty($folio)) {
                throw new \RuntimeException('La base de datos ejecutó la transacción pero no retornó un folio oficial.');
            }

            return (string) $folio;

        } catch (Throwable $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), '1062')) {
                throw ValidationException::withMessages([
                    'curp' => 'El participante o correo ya cuenta con un registro activo para este certamen.',
                ]);
            }

            if (str_contains($e->getMessage(), 'RENAPO')) {
                throw ValidationException::withMessages([
                    'curp' => 'La CURP no cumple con la validación formal de 18 caracteres de la RENAPO.',
                ]);
            }

            report($e);
            throw new \RuntimeException('Error soberano de base de datos al procesar el registro: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
