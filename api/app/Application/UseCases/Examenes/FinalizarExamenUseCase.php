<?php

declare(strict_types=1);

namespace App\Application\UseCases\Examenes;

use App\Application\Ports\Outbound\ExamenRepositoryPort;
use App\Services\ExamenCronometradoService;
use DomainException;

final readonly class FinalizarExamenUseCase
{
    public function __construct(
        private ExamenRepositoryPort $examenRepository,
        private ExamenCronometradoService $examenService,
    ) {
    }

    /**
     * @return array{folio_examen: string, codigo_estado: string, calificacion_obtenida: ?float}
     */
    public function execute(string $folioExamen, bool $porExpiracion = false): array
    {
        $folio = trim($folioExamen);
        if ($folio === '') {
            throw new DomainException('Folio de examen inválido.');
        }

        $examen = $this->examenService->finalizarExamen($folio, $porExpiracion);

        return [
            'folio_examen' => $examen->folio_examen,
            'codigo_estado' => $examen->codigo_estado,
            'calificacion_obtenida' => $examen->calificacion_obtenida !== null ? (float) $examen->calificacion_obtenida : null,
        ];
    }
}
