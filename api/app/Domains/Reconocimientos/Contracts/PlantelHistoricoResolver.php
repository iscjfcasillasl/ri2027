<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Contracts;

interface PlantelHistoricoResolver
{
    /**
     * Resuelve el plantel histórico exacto de un participante en una convocatoria
     * (congelado en el momento del certamen, inmutable ante traslados posteriores).
     *
     * @return array{clave_plantel: ?string, nombre_oficial: string, subsistema: string, municipio: string, entidad_federativa: string}
     */
    public function resolverPlantelEnConvocatoria(string $curp, string $codigoConvocatoria): array;
}
