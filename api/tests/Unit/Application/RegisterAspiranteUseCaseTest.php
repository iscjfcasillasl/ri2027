<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\DTOs\Aspirantes\AspiranteRegistrationDTO;
use App\Application\Ports\Outbound\AspiranteRepositoryPort;
use App\Application\UseCases\Aspirantes\RegisterAspiranteUseCase;
use App\Services\RegistroParticipanteService;
use DomainException;
use PHPUnit\Framework\TestCase;

final class RegisterAspiranteUseCaseTest extends TestCase
{
    public function test_rejects_already_registered_curp(): void
    {
        $repo = $this->createMock(AspiranteRepositoryPort::class);
        $repo->method('yaInscritoEnConvocatoria')->willReturn(true);

        $regService = new RegistroParticipanteService();
        $useCase = new RegisterAspiranteUseCase($repo, $regService);

        $dto = AspiranteRegistrationDTO::fromArray([
            'curp' => 'TEST990101HNNRXX01',
            'nombre' => 'JUAN',
            'primer_apellido' => 'PEREZ',
            'codigo_convocatoria' => 'CONV2027',
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Ya existe un pre-registro formal para esta CURP');

        $useCase->execute($dto);
    }

    public function test_rejects_duplicate_email(): void
    {
        $repo = $this->createMock(AspiranteRepositoryPort::class);
        $repo->method('yaInscritoEnConvocatoria')->willReturn(false);
        $repo->method('correoRegistradoPorOtroUsuario')->willReturn(true);

        $regService = new RegistroParticipanteService();
        $useCase = new RegisterAspiranteUseCase($repo, $regService);

        $dto = AspiranteRegistrationDTO::fromArray([
            'curp' => 'TEST990101HNNRXX01',
            'correo_electronico' => 'duplicado@nortenayarit.tecnm.mx',
            'codigo_convocatoria' => 'CONV2027',
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('ya se encuentra registrado por otro usuario');

        $useCase->execute($dto);
    }

    public function test_registers_aspirante_successfully(): void
    {
        $repo = $this->createMock(AspiranteRepositoryPort::class);
        $repo->method('yaInscritoEnConvocatoria')->willReturn(false);
        $repo->method('correoRegistradoPorOtroUsuario')->willReturn(false);
        $repo->expects($this->once())
            ->method('registrarAspiranteAtomico')
            ->willReturn([
                'folio_inscripcion' => 'RI27-H65Y',
                'folio_participante' => 'RI27-H65Y',
                'hash_contrasena' => 'hash_test',
            ]);

        $regService = new RegistroParticipanteService();
        $useCase = new RegisterAspiranteUseCase($repo, $regService);

        $dto = AspiranteRegistrationDTO::fromArray([
            'curp' => 'TEST990101HNNRXX01',
            'nombre' => 'JUAN',
            'primer_apellido' => 'PEREZ',
            'segundo_apellido' => 'LOPEZ',
            'correo_electronico' => 'juan.perez@nortenayarit.tecnm.mx',
            'clave_plantel' => '18ETC0001Z',
            'codigo_convocatoria' => 'CONV2027',
            'codigos_ejes' => ['MAT'],
        ]);

        $result = $useCase->execute($dto);

        $this->assertNotEmpty($result['folio']);
        $this->assertSame('TEST990101HNNRXX01', $result['curp']);
        $this->assertSame('JUAN PEREZ LOPEZ', $result['nombre_completo']);
        $this->assertSame('juan.perez@nortenayarit.tecnm.mx', $result['correo']);
    }
}
