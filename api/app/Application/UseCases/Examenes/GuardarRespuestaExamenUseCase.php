<?php

declare(strict_types=1);

namespace App\Application\UseCases\Examenes;

use App\Application\Ports\Outbound\ExamenRepositoryPort;
use App\Services\ExamenCronometradoService;
use DomainException;

final readonly class GuardarRespuestaExamenUseCase
{
    public function __construct(
        private ExamenRepositoryPort $examenRepository,
        private ExamenCronometradoService $examenService,
    ) {
    }

    /**
     * @return array{folio_examen: string, clave_reactivo: string, letra_opcion_seleccionada: string, es_correcta: bool}
     */
    public function execute(string $folioExamen, string $claveReactivo, string $letraOpcion, ?int $tiempoSegundos = null): array
    {
        $folio = trim($folioExamen);
        $reactivo = trim($claveReactivo);
        $opcion = strtoupper(trim($letraOpcion));

        if ($folio === '' || $reactivo === '' || $opcion === '') {
            throw new DomainException('Parámetros de respuesta incompletos.');
        }

        return $this->examenService->guardarRespuesta($folio, $reactivo, $opcion, $tiempoSegundos);
    }
}
