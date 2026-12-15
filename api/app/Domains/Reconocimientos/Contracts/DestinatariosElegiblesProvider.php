<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Contracts;

interface DestinatariosElegiblesProvider
{
    /**
     * Obtiene los destinatarios elegibles para una convocatoria y tipo de documento.
     *
     * @return list<array<string, mixed>>
     */
    public function obtenerElegibles(
        string $codigoConvocatoria,
        string $codigoTipoDocumento,
        ?string $codigoEje = null,
        ?string $clavePlantel = null,
    ): array;

    /**
     * Verifica si el tipo de documento exige aprobación previa de Subdirección Académica (SUB_ACAD).
     */
    public function requiereAprobacionAcademica(string $codigoTipoDocumento): bool;
}
