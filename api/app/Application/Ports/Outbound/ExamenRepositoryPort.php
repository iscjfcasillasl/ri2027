<?php

declare(strict_types=1);

namespace App\Application\Ports\Outbound;

use App\Application\DTOs\Examenes\ExamenSesionDTO;

interface ExamenRepositoryPort
{
    /**
     * @return object|null Datos del examen desde la vista oficial
     */
    public function obtenerExamenPorFolio(string $folioExamen): ?object;

    /**
     * Inicia formalmente el examen mediante SP en la base de datos.
     */
    public function iniciarExamenSp(string $folioExamen): ?object;

    /**
     * Guarda la respuesta de un alumno mediante SP.
     */
    public function guardarRespuestaSp(
        string $folioExamen,
        string $claveReactivo,
        string $letraOpcion,
        bool $esCorrecta,
        ?int $tiempoSegundos
    ): void;

    /**
     * Finaliza y califica el examen mediante SP.
     */
    public function finalizarExamenSp(string $folioExamen, string $nuevoEstado, float $calificacion): ?object;

    /**
     * Bloquea transaccionalmente el examen para evaluación concurrente.
     */
    public function bloquearExamenParaFinalizacion(string $folioExamen): ?object;

    /**
     * Verifica y publica formalmente los resultados del examen por el comité evaluador.
     */
    public function verificarYPublicarPorComite(string $folioExamen, string $curpEvaluador): ?object;
}
