<?php

declare(strict_types=1);

namespace App\Application\DTOs\Examenes;

final readonly class ExamenSesionDTO
{
    /**
     * @param array<string, mixed> $alumno
     * @param array<int, array<string, mixed>> $reactivos
     * @param array<string, string> $respuestas
     */
    public function __construct(
        public string $folioExamen,
        public string $codigoEstado,
        public int $duracionMinutos,
        public ?string $fechaInicio,
        public ?string $fechaFinalizacion,
        public int $segundosRestantes,
        public bool $finalizado,
        public bool $verificadoComite,
        public bool $resultadosPublicados,
        public ?float $calificacionObtenida,
        public ?int $aciertos,
        public int $totalReactivos,
        public array $alumno,
        public array $reactivos,
        public array $respuestas,
    ) {
    }
}
