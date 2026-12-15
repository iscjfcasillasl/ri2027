<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Ports\Outbound\ExamenRepositoryPort;
use App\Application\UseCases\Examenes\FinalizarExamenUseCase;
use App\Application\UseCases\Examenes\GuardarRespuestaExamenUseCase;
use App\Application\UseCases\Examenes\IniciarOSincronizarExamenUseCase;
use App\Services\ExamenCronometradoService;
use DomainException;
use PHPUnit\Framework\TestCase;

final class ExamenHexagonalUseCaseTest extends TestCase
{
    public function test_iniciar_sesion_rechaza_folio_vacio(): void
    {
        $repo = $this->createMock(ExamenRepositoryPort::class);
        $service = $this->createMock(ExamenCronometradoService::class);
        $useCase = new IniciarOSincronizarExamenUseCase($repo, $service);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('El folio de examen no puede estar vacío');

        $useCase->execute('   ');
    }

    public function test_iniciar_sesion_exitoso(): void
    {
        $repo = $this->createMock(ExamenRepositoryPort::class);
        $service = $this->createMock(ExamenCronometradoService::class);
        $service->method('iniciarOSincronizarSesion')->willReturn([
            'folio_examen' => 'EXAM-2027-001',
            'codigo_estado' => 'INIC',
            'duracion_minutos' => 90,
            'segundos_restantes' => 5400,
            'finalizado' => false,
            'verificado_comite' => false,
            'resultados_publicados' => false,
            'total_reactivos' => 30,
        ]);

        $useCase = new IniciarOSincronizarExamenUseCase($repo, $service);
        $dto = $useCase->execute('EXAM-2027-001');

        $this->assertSame('EXAM-2027-001', $dto->folioExamen);
        $this->assertSame('INIC', $dto->codigoEstado);
        $this->assertSame(5400, $dto->segundosRestantes);
        $this->assertFalse($dto->finalizado);
    }

    public function test_guardar_respuesta_valida_parametros(): void
    {
        $repo = $this->createMock(ExamenRepositoryPort::class);
        $service = $this->createMock(ExamenCronometradoService::class);
        $useCase = new GuardarRespuestaExamenUseCase($repo, $service);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Parámetros de respuesta incompletos');

        $useCase->execute('EXAM-001', '', 'A');
    }

    public function test_finalizar_examen_valida_folio(): void
    {
        $repo = $this->createMock(ExamenRepositoryPort::class);
        $service = $this->createMock(ExamenCronometradoService::class);
        $useCase = new FinalizarExamenUseCase($repo, $service);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Folio de examen inválido');

        $useCase->execute(' ');
    }
}
