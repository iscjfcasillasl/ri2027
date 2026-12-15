<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ResultadosInstitucionalesService;
use App\Services\Rbac\RbacAutorizacionService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pla122EstadoSituacionalYPortalTest extends TestCase
{
    public function test_cat_modulos_contiene_estado_situacional(): void
    {
        $modulo = DB::table('vw_cat_modulos_activos')
            ->where('codigo_modulo', 'estado-situacional')
            ->where('activo', 1)
            ->first();

        $this->assertNotNull($modulo, 'El módulo estado-situacional debe existir y estar activo en vw_cat_modulos_activos');
        $this->assertEquals('estado-situacional', $modulo->codigo_modulo);
    }

    public function test_rbac_permite_acceso_a_usuarios_no_alumnos(): void
    {
        $rbac = app(RbacAutorizacionService::class);

        $directorEms = new User(['codigo_rol' => 'DIR_EMS', 'curp' => 'DIRE010101HNNPL01']);
        $coordEms = new User(['codigo_rol' => 'COORD_EMS', 'curp' => 'COOR010101HNNPL01']);
        $orientador = new User(['codigo_rol' => 'DOC_ORIENT', 'curp' => 'ORIE010101HNNPL01']);
        $evaluador = new User(['codigo_rol' => 'DOC_EVAL', 'curp' => 'EVAL010101HNNPL01']);
        $docente = new User(['codigo_rol' => 'DOC_EMS', 'curp' => 'DOCE010101HNNPL01']);
        $dirItnn = new User(['codigo_rol' => 'DIR_ITNN', 'curp' => 'DIRI010101HNNIT01']);
        $alumno = new User(['codigo_rol' => 'ALUM', 'curp' => 'ALUM010101HNNAL01']);

        $this->assertTrue($rbac->puedeAccederModulo($directorEms, 'estado-situacional'), 'Director EMS debe acceder al diagnóstico');
        $this->assertTrue($rbac->puedeAccederModulo($coordEms, 'estado-situacional'), 'Coordinador EMS debe acceder al diagnóstico');
        $this->assertTrue($rbac->puedeAccederModulo($orientador, 'estado-situacional'), 'Orientador Vocacional debe acceder al diagnóstico');
        $this->assertTrue($rbac->puedeAccederModulo($evaluador, 'estado-situacional'), 'Docente Evaluador debe acceder al diagnóstico');
        $this->assertTrue($rbac->puedeAccederModulo($docente, 'estado-situacional'), 'Docente EMS debe acceder al diagnóstico');
        $this->assertTrue($rbac->puedeAccederModulo($dirItnn, 'estado-situacional'), 'Director ITNN debe acceder al diagnóstico');
        $this->assertFalse($rbac->puedeAccederModulo($alumno, 'estado-situacional'), 'Alumno no debe acceder al diagnóstico directivo');
    }

    public function test_servicio_resultados_genera_estado_situacional(): void
    {
        $servicio = app(ResultadosInstitucionalesService::class);
        $usuario = new User(['codigo_rol' => 'DIR_ITNN', 'curp' => 'DIRI010101HNNIT01']);

        $diagnostico = $servicio->obtenerEstadoSituacionalPlantel($usuario);

        $this->assertIsArray($diagnostico);
        $this->assertArrayHasKey('plantel', $diagnostico);
        $this->assertArrayHasKey('kpis', $diagnostico);
        $this->assertArrayHasKey('macroareas', $diagnostico);
        $this->assertArrayHasKey('evolucion_interanual', $diagnostico);
        $this->assertArrayHasKey('preguntas_estrategicas', $diagnostico);
        $this->assertArrayNotHasKey('afinidad_itnn', $diagnostico);

        $this->assertNotEmpty($diagnostico['plantel']['clave_plantel']);
        $this->assertNotEmpty($diagnostico['plantel']['nombre']);
        $this->assertIsArray($diagnostico['macroareas']);
        $this->assertLessThanOrEqual(15, count($diagnostico['macroareas']));
        $this->assertCount(4, $diagnostico['preguntas_estrategicas']);
    }

    public function test_endpoint_cargar_modulo_estado_situacional_html(): void
    {
        $user = User::where('codigo_rol', 'DIR_EMS')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();

        $this->assertNotNull($user, 'Debe existir al menos un usuario para la prueba');

        $user->token_sesion_activa = 'TEST-SESION-TOKEN-122';
        $user->save();

        $response = $this->actingAs($user)
            ->withSession(['token_sesion_activa' => 'TEST-SESION-TOKEN-122'])
            ->get('/dashboard/modulo/estado-situacional', [
                'Accept' => 'text/html',
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertStatus(200);
        $html = $response->json('html') ?? $response->getContent();
        $this->assertStringContainsString('Diagnóstico Situacional del Plantel', $html);
        $this->assertStringContainsString('Preguntas y Respuestas Clave', $html);
        $this->assertStringContainsString('Mapa Vocacional en las 15 Macroáreas', $html);
    }

    public function test_landing_home_carga_exitosamente(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Instituto Tecnológico del Norte de Nayarit');
        $response->assertSee('Reto Iguana');
        $response->assertSee('Áreas de Evaluación y Exploración Vocacional Universal');
    }
}
