<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\AreaVocacional;
use App\Models\EvaluacionAspirante;
use App\Models\Persona;
use App\Models\ReactivoPsicometrico;
use App\Models\TipoTestPsicometrico;
use App\Services\EvaluacionPsicometricaService;
use Tests\TestCase;

class EvaluacionPsicometricaTest extends TestCase
{
    protected string $curpAlumno = 'PSIC010101HNNEEE01';

    protected function setUp(): void
    {
        parent::setUp();

        Persona::updateOrCreate(['curp' => $this->curpAlumno], [
            'nombre' => 'MARIA FERNANDA', 'primer_apellido' => 'LOPEZ', 'correo_electronico' => 'maria@test.edu',
        ]);
        Alumno::updateOrCreate(['curp' => $this->curpAlumno], [
            'semestre' => 6, 'promedio_general' => 9.8,
        ]);

        \App\Models\Inscripcion::updateOrCreate(
            ['folio_inscripcion' => 'INS-TEST-VOC'],
            [
                'curp_alumno' => $this->curpAlumno,
                'clave_plantel' => '18DIT0001A',
                'codigo_convocatoria' => 'CONV-2026',
                'codigo_estado' => 'REG',
            ]
        );

        \App\Models\Inscripcion::updateOrCreate(
            ['folio_inscripcion' => 'INS-TEST-IQ'],
            [
                'curp_alumno' => $this->curpAlumno,
                'clave_plantel' => '18DIT0001A',
                'codigo_convocatoria' => 'CONV2027',
                'codigo_estado' => 'REG',
            ]
        );
    }

    public function test_catalogo_riasec_contiene_las_seis_areas_universales_neutrales(): void
    {
        $areasEsperadas = [
            'R_REALISTA',
            'I_INVESTIGATIVO',
            'A_ARTISTICO',
            'S_SOCIAL',
            'E_EMPRENDEDOR',
            'C_CONVENCIONAL',
        ];

        foreach ($areasEsperadas as $codigo) {
            $area = AreaVocacional::find($codigo);
            $this->assertNotNull($area, "El área vocacional RIASEC {$codigo} debe existir.");
            $this->assertNotEmpty($area->nombre);
            $this->assertNotEmpty($area->descripcion);
        }

        // Verificar que el test de IQ esté marcado como estrictamente opcional
        $tipoIQ = TipoTestPsicometrico::find('IQ_LOGICO');
        $this->assertNotNull($tipoIQ);
        $this->assertTrue($tipoIQ->es_opcional, "El test de IQ DEBE ser estrictamente opcional.");

        // El test vocacional debe estar registrado
        $tipoVoc = TipoTestPsicometrico::find('VOCACIONAL_RIASEC');
        $this->assertNotNull($tipoVoc);
    }

    public function test_evaluacion_vocacional_calcula_perfil_riasec_neutral(): void
    {
        $servicio = new EvaluacionPsicometricaService();

        $eval = $servicio->iniciarEvaluacion($this->curpAlumno, 'VOCACIONAL_RIASEC', 'INS-TEST-VOC');
        $this->assertEquals('EN_PROCESO', $eval->codigo_estado);

        // Responder con mayor puntaje (4) a Investigativo (I) y Realista (R)
        $reactivosVoc = ReactivoPsicometrico::where('codigo_tipo', 'VOCACIONAL_RIASEC')->get();

        foreach ($reactivosVoc as $r) {
            // Si es de Investigativo o Realista, asignar máxima afinidad (D = 4), si no mínima (A = 1)
            $letra = match ($r->codigo_area) {
                'I_INVESTIGATIVO' => 'D',
                'R_REALISTA' => 'C',
                default => 'A',
            };

            $servicio->registrarRespuesta($eval->folio_evaluacion_psi, $r->clave_reactivo_psi, $letra);
        }

        $evalFinalizada = $servicio->finalizarEvaluacion($eval->folio_evaluacion_psi);

        $this->assertEquals('COMPLETADA', $evalFinalizada->codigo_estado);
        $this->assertEquals('I_INVESTIGATIVO', $evalFinalizada->codigo_area_primaria);
        $this->assertEquals('R_REALISTA', $evalFinalizada->codigo_area_secundaria);

        // Aserción de Neutralidad Absoluta: El perfil describe intereses vocacionales sin jerga clínica ni carreras ITNN forzadas
        $this->assertStringContainsString('Perfil de Intereses Vocacionales', $evalFinalizada->perfil_resultante);
        $this->assertStringContainsString('Investigativo', $evalFinalizada->perfil_resultante);
        $this->assertStringNotContainsString('RIASEC', $evalFinalizada->perfil_resultante);
    }

    public function test_evaluacion_iq_opcional_calcula_percentil_y_clasificacion(): void
    {
        $servicio = new EvaluacionPsicometricaService();

        $eval = $servicio->iniciarEvaluacion($this->curpAlumno, 'IQ_LOGICO', 'INS-TEST-IQ');

        // Responder todas las preguntas de lógica con la respuesta correcta
        $reactivosIQ = ReactivoPsicometrico::where('codigo_tipo', 'IQ_LOGICO')->with('opciones')->get();

        foreach ($reactivosIQ as $r) {
            $opcionCorrecta = $r->opciones->firstWhere('es_correcta', true);
            $servicio->registrarRespuesta($eval->folio_evaluacion_psi, $r->clave_reactivo_psi, $opcionCorrecta->letra_opcion);
        }

        $evalFinalizada = $servicio->finalizarEvaluacion($eval->folio_evaluacion_psi);

        $this->assertEquals('COMPLETADA', $evalFinalizada->codigo_estado);
        $this->assertEquals((float) count($reactivosIQ), (float)$evalFinalizada->puntaje_obtenido);
        $this->assertEquals(100.0, (float)$evalFinalizada->percentil_estimado);
        $this->assertStringContainsString('Desempeño Sobresaliente', $evalFinalizada->perfil_resultante);
        $this->assertStringContainsString('Percentil 100%', $evalFinalizada->perfil_resultante);
    }
}
