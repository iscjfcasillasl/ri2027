<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\DTOs\Aspirantes\AspiranteRegistrationDTO;
use App\Application\Ports\Outbound\AspiranteRepositoryPort;
use App\Application\Ports\Outbound\ExamenRepositoryPort;
use App\Application\UseCases\Aspirantes\RegisterAspiranteUseCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HexagonalAspiranteAndExamenTest extends TestCase
{
    use DatabaseTransactions;

    public function test_aspirante_repository_checks_curp_and_email_uniqueness(): void
    {
        /** @var AspiranteRepositoryPort $repo */
        $repo = app(AspiranteRepositoryPort::class);

        // Curp existente en fixture
        $yaInscrito = $repo->yaInscritoEnConvocatoria('INEXISTENTE990101H', 'CONV2027');
        $this->assertFalse($yaInscrito);

        // Correo inexistente
        $correoExiste = $repo->correoRegistradoPorOtroUsuario('correo.totalmente.inexistente@itnn.mx', 'TEST990101HNNXXX01');
        $this->assertFalse($correoExiste);
    }

    public function test_aspirante_registration_use_case_persists_via_sp(): void
    {
        /** @var RegisterAspiranteUseCase $useCase */
        $useCase = app(RegisterAspiranteUseCase::class);

        $curp = 'TEST990101MNNXXX01';
        $email = 'aspirante.hexagonal@nortenayarit.tecnm.mx';

        $dto = AspiranteRegistrationDTO::fromArray([
            'curp' => $curp,
            'nombre' => 'DANIELA',
            'primer_apellido' => 'RAMIREZ',
            'segundo_apellido' => 'SOTO',
            'codigo_genero' => 'F',
            'fecha_nacimiento' => '2008-05-10',
            'telefono' => '3111234567',
            'correo_electronico' => $email,
            'codigo_postal' => '63000',
            'id_asentamiento' => '00001',
            'calle' => 'AV MEXICO',
            'numero_exterior' => '100',
            'clave_plantel' => '01DBH0004I',
            'semestre' => 6,
            'codigo_convocatoria' => 'CONV2027',
            'codigos_ejes' => ['MAT'],
        ]);

        $res = $useCase->execute($dto);

        $this->assertNotEmpty($res['folio']);
        $this->assertNotEmpty($res['folio_participante']);
        $this->assertSame($curp, $res['curp']);
        $this->assertSame('DANIELA RAMIREZ SOTO', $res['nombre_completo']);

        // Verificar que persona y alumno existen en BD mediante vista
        $persona = DB::table('vw_personas_identidad')->where('curp', $curp)->first();
        $this->assertNotNull($persona);
        $this->assertSame('DANIELA', $persona->nombre);
    }

    public function test_examen_repository_handles_sp_calls(): void
    {
        /** @var ExamenRepositoryPort $repo */
        $repo = app(ExamenRepositoryPort::class);

        // Consultar examen inexistente retorna null
        $examen = $repo->obtenerExamenPorFolio('FOLIO-INEXISTENTE-999');
        $this->assertNull($examen);
    }
}
