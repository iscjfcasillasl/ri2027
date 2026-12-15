<?php

declare(strict_types=1);

namespace App\Infrastructure\Adapters\Outbound\Persistence;

use App\Application\Ports\Outbound\ExamenRepositoryPort;
use App\Infrastructure\Adapters\Outbound\Persistence\Concerns\HandlesStoredProcedureCalls;
use Illuminate\Support\Facades\DB;

final class StoredProcedureExamenRepository implements ExamenRepositoryPort
{
    use HandlesStoredProcedureCalls;

    public function obtenerExamenPorFolio(string $folioExamen): ?object
    {
        return DB::table('vw_examenes_asignados')
            ->where('folio_examen', $folioExamen)
            ->first();
    }

    public function iniciarExamenSp(string $folioExamen): ?object
    {
        $rows = $this->executeReadSp('sp_iniciar_examen', [$folioExamen]);
        return $rows[0] ?? null;
    }

    public function guardarRespuestaSp(
        string $folioExamen,
        string $claveReactivo,
        string $letraOpcion,
        bool $esCorrecta,
        ?int $tiempoSegundos
    ): void {
        $this->executeMutationSp('sp_guardar_respuesta_examen', [
            $folioExamen,
            $claveReactivo,
            $letraOpcion,
            $esCorrecta ? 1 : 0,
            $tiempoSegundos,
        ]);
    }

    public function finalizarExamenSp(string $folioExamen, string $nuevoEstado, float $calificacion): ?object
    {
        $rows = $this->executeReadSp('sp_finalizar_examen', [$folioExamen, $nuevoEstado, $calificacion]);
        return $rows[0] ?? null;
    }

    public function bloquearExamenParaFinalizacion(string $folioExamen): ?object
    {
        $rows = $this->executeReadSp('sp_bloquear_hecho_examen', [$folioExamen]);
        return $rows[0] ?? null;
    }

    public function verificarYPublicarPorComite(string $folioExamen, string $curpEvaluador): ?object
    {
        $rows = $this->executeReadSp('sp_verificar_publicar_examen', [$folioExamen, $curpEvaluador]);
        return $rows[0] ?? null;
    }
}
