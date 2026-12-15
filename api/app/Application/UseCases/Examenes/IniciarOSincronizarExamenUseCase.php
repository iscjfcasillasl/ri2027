<?php

declare(strict_types=1);

namespace App\Application\UseCases\Examenes;

use App\Application\DTOs\Examenes\ExamenSesionDTO;
use App\Application\Ports\Outbound\ExamenRepositoryPort;
use App\Services\ExamenCronometradoService;
use DomainException;

final readonly class IniciarOSincronizarExamenUseCase
{
    public function __construct(
        private ExamenRepositoryPort $examenRepository,
        private ExamenCronometradoService $examenService,
    ) {
    }

    public function execute(string $folioExamen): ExamenSesionDTO
    {
        $folioLimpio = trim($folioExamen);
        if ($folioLimpio === '') {
            throw new DomainException('El folio de examen no puede estar vacío.');
        }

        $datos = $this->examenService->iniciarOSincronizarSesion($folioLimpio);

        return new ExamenSesionDTO(
            folioExamen: (string) $datos['folio_examen'],
            codigoEstado: (string) $datos['codigo_estado'],
            duracionMinutos: (int) $datos['duracion_minutos'],
            fechaInicio: $datos['fecha_inicio'] ?? null,
            fechaFinalizacion: $datos['fecha_finalizacion'] ?? null,
            segundosRestantes: (int) $datos['segundos_restantes'],
            finalizado: (bool) $datos['finalizado'],
            verificadoComite: (bool) $datos['verificado_comite'],
            resultadosPublicados: (bool) $datos['resultados_publicados'],
            calificacionObtenida: isset($datos['calificacion_obtenida']) ? (float) $datos['calificacion_obtenida'] : null,
            aciertos: isset($datos['aciertos']) ? (int) $datos['aciertos'] : null,
            totalReactivos: (int) $datos['total_reactivos'],
            alumno: (array) ($datos['alumno'] ?? []),
            reactivos: (array) ($datos['reactivos'] ?? []),
            respuestas: (array) ($datos['respuestas'] ?? []),
        );
    }
}
