<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ConvocatoriaPlantillaLogoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SimuladorDemosYReconocimientoDirectorTest extends TestCase
{
    private ?User $alumnoDemo = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alumnoDemo = User::where('curp', 'DEMO010101HNNSAL01')->first()
            ?? User::where('curp', 'TEST060515HNLRNS09')->first()
            ?? User::where('codigo_rol', 'ALUM')->first();
    }

    /**
     * Valida que el acceso al simulador esté desacoplado del folio rígido
     * y asigne/utilice el examen de simulación del alumno demo.
     */
    public function test_simulador_acceso_desacoplado_de_examen_rigido(): void
    {
        // 1. Acceso directo: Selector oficial de cuentas demo (PLA-108)
        $response = $this->get('/simulador');
        $response->assertStatus(200);
        $response->assertSee('Simulador Oficial');
        $response->assertSee('DEMO010101HNNSAL01');

        // 2. Acceso con selección de cuenta demo o modo auto
        $responseAuto = $this->get('/simulador?auto=1');
        $responseAuto->assertStatus(302);
        $targetUrl = $responseAuto->headers->get('Location') ?? '';
        $this->assertStringContainsString('/examen/', $targetUrl);
        $this->assertStringNotContainsString('EX-MATE-ALUM01-261015170022', $targetUrl);
    }

    /**
     * Valida la existencia de los 10 alumnos demo adicionales y el personal completo demo.
     */
    public function test_existencia_de_10_alumnos_demo_adicionales_y_personal_completo(): void
    {
        // 1. Verificar personal directivo y docente demo
        $director = DB::table('vw_usuarios_seguridad_principal')->where('curp', 'DEMO010101HNNSDR02')->first();
        $this->assertNotNull($director, 'Debe existir el director demo.');
        $this->assertEquals('DIR_EMS', $director->codigo_rol);

        $coordinador = DB::table('vw_usuarios_seguridad_principal')->where('curp', 'DEMO010101HNNSCO03')->first();
        $this->assertNotNull($coordinador, 'Debe existir el coordinador demo.');
        $this->assertEquals('COORD_EMS', $coordinador->codigo_rol);

        $evaluador = DB::table('vw_usuarios_seguridad_principal')->where('curp', 'DEMO010101HNNSEV04')->first();
        $this->assertNotNull($evaluador, 'Debe existir el docente evaluador demo.');

        // 2. Verificar los 10 alumnos demo adicionales (DEMO010101HNNSAL02 a AL11)
        for ($i = 2; $i <= 11; $i++) {
            $numIndice = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $curpAlum = "DEMO010101HNNSAL{$numIndice}";

            $alumno = DB::table('vw_usuarios_seguridad_principal')->where('curp', $curpAlum)->first();
            $this->assertNotNull($alumno, "Debe existir el alumno demo {$curpAlum}");
            $this->assertEquals('ALUM', $alumno->codigo_rol);

            // Verificar contraseña estándar demo P@55word&2027
            $cuenta = DB::table('cuentas_acceso')->where('curp', $curpAlum)->first();
            $this->assertTrue(Hash::check('P@55word&2027', $cuenta->contrasena_hash));

            // Verificar datos de escolaridad
            $alumnoFicha = DB::table('alumnos')->where('curp', $curpAlum)->first();
            $this->assertNotNull($alumnoFicha);
            $this->assertNotEmpty($alumnoFicha->numero_control_ems);
            $this->assertContains((int) $alumnoFicha->semestre, [2, 4, 6]);
        }
    }

    /**
     * Valida el campo firma_director en perfil institucional y su renderizado en PDF Carta.
     */
    public function test_firma_director_en_perfil_institucional_y_reconocimiento_carta_pdf(): void
    {
        $perfil = DB::table('vw_perfil_institucional_publico')->first();
        $this->assertNotNull($perfil);
        $this->assertNotEmpty($perfil->firma_director);

        $folio = 'FOL-RI27-TEST-0001';
        $response = $this->get("/reconocimiento/pdf/{$folio}");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString("Reconocimiento_Oficial_{$folio}.pdf", $response->headers->get('Content-Disposition') ?? '');
    }

    /**
     * Valida la actualización de datos escolares del alumno con validación de número de control y semestre.
     */
    public function test_actualizacion_datos_escolares_alumno_valida_semestre_y_control(): void
    {
        $this->assertNotNull($this->alumnoDemo);

        $alumnoPerfil = DB::table('vw_alumnos_perfil')->where('curp', $this->alumnoDemo->curp)->first();
        $matricula = (string) ($alumnoPerfil?->numero_control_ems ?: '24EMS8888');

        // 1. Actualización exitosa con datos válidos preservando matrícula institucional (PLA-101)
        $response = $this->actingAs($this->alumnoDemo, 'web')
            ->postJson('/usuario/estudiante/actualizar-datos', [
                'numero_control_ems' => $matricula,
                'semestre' => 4,
                'telefono' => '3191234599',
            ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertTrue($data['success']);

        // Verificar en BD vía vista aprobada
        $alumnoDb = DB::table('vw_alumnos_perfil')->where('curp', $this->alumnoDemo->curp)->first();
        $this->assertEquals($matricula, $alumnoDb->numero_control_ems);
        $this->assertEquals(4, (int) $alumnoDb->semestre);

        // 2. Falla de validación por semestre fuera de rango
        $resInvalido = $this->actingAs($this->alumnoDemo, 'web')
            ->postJson('/usuario/estudiante/actualizar-datos', [
                'numero_control_ems' => $matricula,
                'semestre' => 8, // Fuera del rango 1-6
            ]);

        $resInvalido->assertStatus(422);
        $resInvalido->assertJsonValidationErrors(['semestre']);
    }

    /**
     * Valida el servicio de plantillas de logotipos de convocatoria.
     */
    public function test_servicio_plantilla_logos_convocatoria_resuelve_logos(): void
    {
        $servicio = new ConvocatoriaPlantillaLogoService();
        $logos = $servicio->obtenerLogosConvocatoria();

        $this->assertArrayHasKey('logo_evento', $logos);
        $this->assertArrayHasKey('logo_itnn', $logos);
        $this->assertArrayHasKey('logo_tecnm', $logos);
        $this->assertArrayHasKey('logo_sep', $logos);
        $this->assertNotEmpty($logos['logo_evento']);
        $this->assertNotEmpty($logos['logo_itnn']);
    }
}
