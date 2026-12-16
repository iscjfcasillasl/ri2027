<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Publicaciones\Services\PublicationContentValidator;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Spec035WordSandboxEvidenciaTekiComitesYCanonicosTest extends TestCase
{
    private function usuarioPorCurp(string $curp): User
    {
        return User::where('curp', $curp)->firstOrFail();
    }

    public function test_editor_word_ribbon_y_rutas_subruta_sin_404(): void
    {
        $admin = $this->usuarioPorCurp('ITNN000101HNNSAD00');
        $res = $this->actingAs($admin)->get('/dashboard/publicaciones');
        $res->assertStatus(200);
        $html = (string) $res->getContent();

        $this->assertStringContainsString('ri-word-ribbon', $html);
        $this->assertStringContainsString('ri-word-ruler', $html);
        $this->assertStringContainsString('ri-word-desk', $html);
        $this->assertStringContainsString('ri-word-page', $html);
        $this->assertStringContainsString('id="pubWordFontFamily"', $html);
        $this->assertStringContainsString('id="pubWordHighlight"', $html);
        $this->assertStringContainsString('id="pubWordCountLabel"', $html);
        $this->assertStringContainsString('"base_url"', $html);

        $val = app(PublicationContentValidator::class);
        $htmlIn = '<p class="ri-doc-font-serif"><mark class="ri-doc-mark-gold">Aviso</mark></p>'
            . '<table class="ri-doc-table"><thead><tr><th>Eje</th></tr></thead><tbody><tr><td>MAT</td></tr></tbody></table>'
            . '<img src="/images/logos/logo_itnn.png" class="ri-doc-img" alt="ITNN">'
            . '<img src="https://evil.example/x.png" alt="bad">';
        $san = $val->purificarHtmlEditorial($htmlIn);

        $this->assertStringContainsString('ri-doc-font-serif', $san);
        $this->assertStringContainsString('ri-doc-mark-gold', $san);
        $this->assertStringContainsString('<table class="ri-doc-table">', $san);
        $this->assertStringContainsString('/images/logos/logo_itnn.png', $san);
        $this->assertStringNotContainsString('evil.example', $san);

        $webRendered = $val->renderizarHtmlEditorialParaWeb($san);
        $this->assertStringContainsString(asset('images/logos/logo_itnn.png'), $webRendered);
    }

    public function test_sandbox_7_subsistemas_completo_y_evidencia_selectiva_en_examen(): void
    {
        // 1. CONV-SANDBOX-2027 tiene estructura completa (5 ejes, 4 fases, 7 planteles confirmados, L1 y L2)
        $this->assertSame(5, DB::table('convocatoria_ejes')->where('codigo_convocatoria', 'CONV-SANDBOX-2027')->count());
        $this->assertSame(4, DB::table('fases_convocatoria')->where('codigo_convocatoria', 'CONV-SANDBOX-2027')->count());
        $this->assertGreaterThanOrEqual(7, DB::table('convocatoria_planteles_participantes')->where('codigo_convocatoria', 'CONV-SANDBOX-2027')->where('codigo_estado', 'CONF')->count());
        $this->assertGreaterThanOrEqual(14, DB::table('mi_l1_sesiones_vocacionales')->where('es_sandbox', 1)->count());
        $this->assertGreaterThanOrEqual(14, DB::table('mi_l2_sesiones_cognitivas')->where('es_sandbox', 1)->count());

        // Cero contaminación en vistas reales
        $this->assertSame(0, DB::table('vw_pub_planteles_confirmados')->where('clave_plantel', 'like', '18DEMO%')->count());

        // El selector /simulador muestra los 7 subsistemas EMS sin quemar el plantel real CBTIS 100
        $simHtml = (string) $this->get('/simulador')->assertOk()->getContent();
        $this->assertStringContainsString('CONV-SANDBOX-2027', $simHtml);
        $this->assertStringContainsString('18DEMO0007U', $simHtml);
        $this->assertStringNotContainsString('CBTIS 100', $simHtml);

        // 2. Mezcla real de reactivos CON y SIN evidencia en examen sandbox EX-SBX-01-MAT-1
        $conEv = DB::table('examenes_reactivos as er')
            ->join('reactivos as r', 'r.clave_reactivo', '=', 'er.clave_reactivo')
            ->where('er.folio_examen', 'EX-SBX-01-MAT-1')
            ->where('r.requiere_evidencia', 1)
            ->count();
        $sinEv = DB::table('examenes_reactivos as er')
            ->join('reactivos as r', 'r.clave_reactivo', '=', 'er.clave_reactivo')
            ->where('er.folio_examen', 'EX-SBX-01-MAT-1')
            ->where('r.requiere_evidencia', 0)
            ->count();
        $this->assertGreaterThanOrEqual(1, $conEv, 'El examen sandbox debe tener reactivos con evidencia obligatoria.');
        $this->assertGreaterThanOrEqual(1, $sinEv, 'El examen sandbox debe tener reactivos sin evidencia obligatoria.');

        // 3. Subida de evidencia web (/dashboard/examen/subir-evidencia) + bloqueo IDOR
        Storage::fake('public');
        $claveEv = DB::table('examenes_reactivos as er')
            ->join('reactivos as r', 'r.clave_reactivo', '=', 'er.clave_reactivo')
            ->where('er.folio_examen', 'EX-SBX-01-MAT-1')
            ->where('r.requiere_evidencia', 1)
            ->value('r.clave_reactivo');
        $this->assertNotEmpty($claveEv);

        $alumSbx = $this->usuarioPorCurp('DEMOA010505HNNA01');
        $otroAlum = $this->usuarioPorCurp('DEMOA020505HNNA01');
        $imgFake = UploadedFile::fake()->image('desarrollo_mat.png', 320, 240);

        $this->actingAs($otroAlum)->post('/dashboard/examen/subir-evidencia', [
            'folio_examen'   => 'EX-SBX-01-MAT-1',
            'clave_reactivo' => $claveEv,
            'evidencia'      => $imgFake,
        ], ['Accept' => 'application/json'])->assertStatus(403);

        $ok = $this->actingAs($alumSbx)->post('/dashboard/examen/subir-evidencia', [
            'folio_examen'   => 'EX-SBX-01-MAT-1',
            'clave_reactivo' => $claveEv,
            'evidencia'      => UploadedFile::fake()->image('desarrollo_mat.png', 320, 240),
        ], ['Accept' => 'application/json']);
        $ok->assertStatus(200)->assertJsonPath('success', true);
        $this->assertNotEmpty($ok->json('evidencia.hash'));

        // Limpiar fila de evidencia de prueba
        DB::table('respuestas_alumnos')
            ->where('folio_examen', 'EX-SBX-01-MAT-1')
            ->where('clave_reactivo', $claveEv)
            ->delete();
    }

    public function test_test_vocacional_rostro_real_teki_y_libre_arrepentimiento_csp_safe(): void
    {
        $this->assertFileExists(public_path('images/teki/teki-rostro-likert.webp'));
        $this->assertFileExists(public_path('images/teki/teki-oficial-completo.webp'));

        $bladeSrc = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $this->assertStringContainsString('images/teki/teki-likert-a.webp', $bladeSrc);
        $this->assertStringContainsString('images/teki/teki-likert-d.webp', $bladeSrc);
        $this->assertStringContainsString('data-voc-action="ir-a"', $bladeSrc);
        $this->assertStringNotContainsString('Afirmación #', $bladeSrc);
        $this->assertStringNotContainsString('<svg viewBox="0 0 48 48"', $bladeSrc);

        $jsSrc = (string) file_get_contents(public_path('js/mision-instinto/test-vocacional.js'));
        $this->assertStringNotContainsString('}, 240)', $jsSrc);
        $this->assertStringContainsString("accion === 'ir-a'", $jsSrc);
    }

    public function test_modulo_comites_evaluacion_crud_sp_only_y_rbac(): void
    {
        $sa = $this->usuarioPorCurp('ITNN000101HNNSAD00');
        $subAcad = $this->usuarioPorCurp('SUBA010101HNNSUB01');
        $comiteCb = $this->usuarioPorCurp('ITNN000101HNNECB11');
        $alum = $this->usuarioPorCurp('DEMOA010505HNNA01');

        $this->actingAs($sa)->get('/dashboard/modulo/comites-evaluacion')->assertOk()->assertSee('Conformación de Comités de Evaluación');
        $this->actingAs($subAcad)->get('/dashboard/modulo/comites-evaluacion')->assertOk();
        $this->actingAs($comiteCb)->get('/dashboard/modulo/comites-evaluacion')->assertOk();
        $this->actingAs($alum)->get('/dashboard/modulo/comites-evaluacion')->assertStatus(403);

        $datos = $this->actingAs($sa)->getJson('/dashboard/comites-evaluacion/datos?convocatoria=CONV2027');
        $datos->assertOk()->assertJsonPath('success', true);
        $this->assertGreaterThanOrEqual(4, count($datos->json('integrantes') ?? []));

        // Alta vía SP + sincronización usuario_ejes + desactivación sin borrado físico
        $curpPrueba = 'ITNN000101HNNDIN12';
        $save = $this->actingAs($sa)->postJson('/dashboard/comites-evaluacion/guardar', [
            'cve_convocatoria'         => 'CONV2027',
            'curp'                     => $curpPrueba,
            'cve_cargo_comite'         => 'PRES-EJE',
            'codigo_eje'               => 'FIS',
            'grado_academico'          => 'Dr.',
            'departamento_adscripcion' => 'Depto. Ingenierías ITNN',
            'orden_firma'              => 8,
            'es_activo'                => true,
        ]);
        $save->assertStatus(201)->assertJsonPath('success', true);

        $this->assertTrue(
            DB::table('usuario_ejes')->where('curp', $curpPrueba)->where('codigo_eje', 'FIS')->where('activo', 1)->exists()
        );

        $this->actingAs($sa)->postJson('/dashboard/comites-evaluacion/desactivar', [
            'cve_convocatoria' => 'CONV2027',
            'curp'             => $curpPrueba,
            'cve_cargo_comite' => 'PRES-EJE',
        ])->assertOk()->assertJsonPath('success', true);

        // Limpiar fila de prueba
        DB::table('det_convocatoria_comite')
            ->where('cve_convocatoria', 'CONV2027')
            ->where('curp', $curpPrueba)
            ->where('cve_cargo_comite', 'PRES-EJE')
            ->delete();
        DB::table('usuario_ejes')->where('curp', $curpPrueba)->where('codigo_eje', 'FIS')->delete();
    }

    public function test_cuentas_canonicas_itnn_100_completas_rbac_y_colab_mcp(): void
    {
        $canonicas = [
            'ITNN000101HNNSAD00', 'ADMI010101HNNSXX01', 'DITN010101HNNDIR01',
            'SUBA010101HNNSUB01', 'ITNN000101HNNSAD04', 'ITNN000101HNNSPL05',
            'ITNN000101HNNECB11', 'VINC010101HNNVNC01', 'ACAD010101HNNACD01',
            'PLAN010101HNNPLN01', 'ITNN000101HNNDPP08', 'ITNN000101HNNDEP09',
            'ITNN000101HNNDES10', 'ITNN000101HNNDIN12', 'ITNN000101HNNDRF13',
            'ITNN000101HNNDRH14', 'ITNN000101HNNDRM15',
        ];

        foreach ($canonicas as $curp) {
            $row = DB::table('vw_perfil_puesto_institucional')->where('curp', $curp)->first();
            $this->assertNotNull($row, "Falta cuenta canónica {$curp} en vw_perfil_puesto_institucional.");
            $this->assertSame(100, (int) $row->porcentaje_completitud_perfil, "Perfil incompleto para cuenta canónica {$curp}.");
        }

        // Perfil de SuperAdmin renderiza 100% completo y sidebar expone Comités de Evaluación
        $sa = $this->usuarioPorCurp('ITNN000101HNNSAD00');
        $this->actingAs($sa)->get('/dashboard/modulo/perfil')->assertOk()->assertSee('Perfil 100% completo');

        $sidebarSa = view('partials.dashboard-sidebar', ['user' => $sa])->render();
        $this->assertStringContainsString('Comités de Evaluación', $sidebarSa);

        $comiteUser = $this->usuarioPorCurp('ITNN000101HNNECB11');
        $sidebarCb = view('partials.dashboard-sidebar', ['user' => $comiteUser])->render();
        $this->assertStringContainsString('Comités de Evaluación', $sidebarCb);
        $this->assertStringContainsString('Banco de Preguntas', $sidebarCb);

        $subPlan = $this->usuarioPorCurp('ITNN000101HNNSPL05');
        $sidebarSp = view('partials.dashboard-sidebar', ['user' => $subPlan])->render();
        $this->assertStringContainsString('Mi Área ITNN', $sidebarSp);

        // Permisos del puesto COMITE_CB completos
        $permsCb = DB::table('vw_rbac_rol_permisos')->where('codigo_rol', 'COMITE_CB')->pluck('codigo_permiso')->all();
        $this->assertContains('comites.manage', $permsCb);
        $this->assertContains('reactivos.review', $permsCb);
        $this->assertContains('resultados.evaluate', $permsCb);

        // Gobernanza colab-mcp registrada en .mcp.json y agente orquestador
        $mcpJson = (string) file_get_contents(dirname(base_path()) . '/.mcp.json');
        $this->assertStringContainsString('"colab-mcp"', $mcpJson);
        $orqMd = (string) file_get_contents(dirname(base_path()) . '/.agent/agents/00-orquestador.md');
        $this->assertStringContainsString('colab-mcp', $orqMd);
    }
}
