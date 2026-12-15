<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Director\Resources\InscripcionDirectorResource;
use App\Models\Director;
use App\Models\HistorialDirectorPlantel;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use Tests\TestCase;

class DirectorPanelFilamentTest extends TestCase
{
    protected string $plantelDirector = '18TST0001X';
    protected string $plantelOtro = '18TST0002Y';
    protected string $curpDirector = 'DIRP010101HNNTST01';

    protected function setUp(): void
    {
        parent::setUp();

        PlantelMedioSuperior::updateOrCreate(
            ['clave_plantel' => $this->plantelDirector],
            [
                'codigo_subsistema' => 'DGETI',
                'nombre' => 'CBTIS 100 - Plantel Director',
                'codigo_postal' => '63000',
                'id_asentamiento' => '01X8N',
                'activo' => true,
            ]
        );

        PlantelMedioSuperior::updateOrCreate(
            ['clave_plantel' => $this->plantelOtro],
            [
                'codigo_subsistema' => 'DGETI',
                'nombre' => 'CBTIS 200 - Otro Plantel',
                'codigo_postal' => '63000',
                'id_asentamiento' => '01X8N',
                'activo' => true,
            ]
        );

        // Director
        Persona::updateOrCreate(['curp' => $this->curpDirector], [
            'nombre' => 'DIRECTOR', 'primer_apellido' => 'EMS', 'correo_electronico' => 'director.prueba@cbtis100.edu.mx',
        ]);
        Director::updateOrCreate(['curp' => $this->curpDirector], [
            'correo_institucional' => 'director.prueba@cbtis100.edu.mx',
        ]);
        HistorialDirectorPlantel::updateOrCreate(
            ['curp' => $this->curpDirector, 'clave_plantel' => $this->plantelDirector, 'fecha_inicio' => '2026-01-01'],
            ['codigo_estado' => 'ACT']
        );
    }

    public function test_director_resuelve_su_plantel_adscrito_correctamente(): void
    {
        $user = User::updateOrCreate(
            ['curp' => $this->curpDirector],
            [
                'correo_acceso' => 'director.prueba@cbtis100.edu.mx',
                'contrasena_hash' => bcrypt('password123'),
                'codigo_rol' => 'DIR_PLANT',
                'activo' => true,
            ]
        );

        $this->assertEquals($this->plantelDirector, $user->clave_plantel_asignada);

        $directorModel = Director::find($this->curpDirector);
        $this->assertNotNull($directorModel);
        $this->assertEquals($this->plantelDirector, $directorModel->plantelActivo()?->clave_plantel);
    }

    public function test_recurso_director_aplica_filtro_estricto_por_plantel(): void
    {
        $user = User::updateOrCreate(
            ['curp' => $this->curpDirector],
            [
                'correo_acceso' => 'director.prueba@cbtis100.edu.mx',
                'contrasena_hash' => bcrypt('password123'),
                'codigo_rol' => 'DIR_PLANT',
                'activo' => true,
            ]
        );

        // Alumnos de prueba específicos para DirectorPanelFilamentTest
        Persona::updateOrCreate(['curp' => 'DIRALUM0101HNNE01'], ['nombre' => 'ALUMNO', 'primer_apellido' => 'PROPIO']);
        Persona::updateOrCreate(['curp' => 'DIRALUM0202HNNE02'], ['nombre' => 'ALUMNO', 'primer_apellido' => 'AJENO']);
        \App\Models\Alumno::updateOrCreate(['curp' => 'DIRALUM0101HNNE01'], ['semestre' => 6]);
        \App\Models\Alumno::updateOrCreate(['curp' => 'DIRALUM0202HNNE02'], ['semestre' => 6]);

        // Inscripción propia y ajena
        $insPropia = Inscripcion::updateOrCreate(
            ['folio_inscripcion' => 'INS-PROPIA-001'],
            [
                'curp_alumno' => 'DIRALUM0101HNNE01',
                'clave_plantel' => $this->plantelDirector,
                'codigo_convocatoria' => 'CONV-2026',
                'codigo_estado' => 'REG',
            ]
        );

        $insAjena = Inscripcion::updateOrCreate(
            ['folio_inscripcion' => 'INS-AJENA-999'],
            [
                'curp_alumno' => 'DIRALUM0202HNNE02',
                'clave_plantel' => $this->plantelOtro,
                'codigo_convocatoria' => 'CONV-2026',
                'codigo_estado' => 'REG',
            ]
        );

        // Simular autenticación del Director
        $this->actingAs($user);

        // Ejecutar la query del recurso de Filament directamente
        $queryResult = InscripcionDirectorResource::getEloquentQuery()->pluck('folio_inscripcion')->toArray();

        $this->assertContains('INS-PROPIA-001', $queryResult, 'El director debe ver los aspirantes de su plantel.');
        $this->assertNotContains('INS-AJENA-999', $queryResult, 'El director NO debe ver aspirantes de otros planteles.');
    }
}
