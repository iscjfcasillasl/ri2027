<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\SandboxGuardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * PLA-125: Pruebas integrales de Sandbox Operativo (CRUD Demo sin alterar contraseñas ni producción),
 * edición de fases/fechas de convocatoria publicadas en Landing Home, corrección UI/JS y terminología neutra.
 */
class Pla125SandboxOperativoYTerminologiaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cuentas_demo_y_reactivos_demo_existen_en_catalogo_v2(): void
    {
        foreach ([
            'DEMO010101HNNSAL01',
            'DEMO010101HNNSDR02',
            'DEMO010101HNNSCO03',
            'DEMO010101HNNSEV04',
            'DEMO010101HNNSDO05',
            'DEMO010101HNNSDO06',
            'DEMO010101HNNSOR07',
        ] as $curpDemo) {
            $this->assertTrue(
                DB::table('vw_cuentas_acceso_identidad')->where('curp', $curpDemo)->exists(),
                "La cuenta demo [{$curpDemo}] debe existir."
            );
        }

        $totalStemDemo = DB::table('vw_reactivos_stem_catalogo')
            ->where('clave', 'like', 'READEM%')
            ->count();
        $this->assertGreaterThanOrEqual(8, $totalStemDemo);

        $totalPsiDemo = DB::table('vw_reactivos_psicometricos_catalogo')
            ->where(function ($q): void {
                $q->where('clave', 'like', 'IQDEM%')
                    ->orWhere('clave', 'like', 'VOCDEM%');
            })
            ->count();
        $this->assertGreaterThanOrEqual(4, $totalPsiDemo);
    }

    public function test_simulador_selector_muestra_terminologia_neutra_y_todos_los_perfiles_operativos(): void
    {
        $res = $this->get('/simulador');
        $res->assertStatus(200);
        $res->assertSee('Simulador Oficial');
        $res->assertSee('DEMO010101HNNSDO05');
        $res->assertSee('DEMO010101HNNSOR07');
        $res->assertSee('Nivel Medio Superior');
        $res->assertSee('TecNM | Norte Nayarit');
        $res->assertDontSee('Gobernanza EMS');
        $res->assertDontSee('Subsistema UEMSTIS');
    }

    public function test_sandbox_permite_crear_editar_y_conmutar_reactivos_demo_pero_bloquea_produccion_y_contrasenas(): void
    {
        // Entrar como Docente Demo
        $this->get('/simulador?curp=DEMO010101HNNSDO05')->assertRedirect('/dashboard/admin');

        // 1. Listar banco en Sandbox solo expone reactivos Demo/Sandbox (aísla producción)
        $listar = $this->getJson('/dashboard/banco-reactivos/listar?seccion=stem');
        $listar->assertStatus(200)->assertJson(['success' => true]);
        $clavesListadas = collect($listar->json('reactivos', []))->pluck('clave')->all();
        $this->assertContains('READEM01', $clavesListadas);
        $this->assertNotContains('REA_AJENO_01', $clavesListadas);

        // 2. Crear reactivo en Sandbox -> clave REASBX-* + rastro en sandbox_registros_temporales
        $crear = $this->postJson('/dashboard/banco-reactivos/crear', [
            'seccion' => 'stem',
            'codigo_asignatura' => 'MATEMATICAS',
            'nivel_dificultad' => 2,
            'planteamiento' => 'Pregunta Demo Sandbox: ¿Cuánto es 7 * 8?',
            'opciones' => [
                ['texto_opcion' => '56', 'es_correcta' => true],
                ['texto_opcion' => '54', 'es_correcta' => false],
                ['texto_opcion' => '48', 'es_correcta' => false],
                ['texto_opcion' => '64', 'es_correcta' => false],
            ],
        ]);
        $crear->assertStatus(201)->assertJson(['success' => true]);
        $claveNueva = (string) $crear->json('clave');
        $this->assertStringStartsWith('REASBX-', $claveNueva);
        $this->assertTrue(app(SandboxGuardService::class)->estaEnRegistroTemporal('REACTIVO_STEM', $claveNueva));

        // 3. Editar reactivo Demo recién creado -> permitido
        $editarDemo = $this->postJson("/dashboard/banco-reactivos/{$claveNueva}/actualizar", [
            'seccion' => 'stem',
            'planteamiento' => 'Pregunta Demo Sandbox Actualizada: ¿Cuánto es 7 * 8?',
            'nivel_dificultad' => 2,
            'opciones' => [
                ['texto_opcion' => '56', 'es_correcta' => true],
                ['texto_opcion' => '52', 'es_correcta' => false],
                ['texto_opcion' => '49', 'es_correcta' => false],
                ['texto_opcion' => '63', 'es_correcta' => false],
            ],
        ]);
        $editarDemo->assertStatus(200)->assertJson(['success' => true]);

        // 4. Conmutar estado de reactivo Demo -> permitido
        $conmutarDemo = $this->postJson("/dashboard/banco-reactivos/{$claveNueva}/conmutar", [
            'seccion' => 'stem',
            'activo' => false,
        ]);
        $conmutarDemo->assertStatus(200)->assertJson(['success' => true]);

        // 5. Intentar editar o conmutar un reactivo de producción -> 403
        $editarProd = $this->postJson('/dashboard/banco-reactivos/REA_AJENO_01/actualizar', [
            'seccion' => 'stem',
            'planteamiento' => 'Alteración no autorizada en Sandbox',
        ]);
        $editarProd->assertStatus(403)->assertJson(['sandbox_isolated' => true]);

        $conmutarProd = $this->postJson('/dashboard/banco-reactivos/REA_AJENO_01/conmutar', [
            'seccion' => 'stem',
            'activo' => false,
        ]);
        $conmutarProd->assertStatus(403)->assertJson(['sandbox_isolated' => true]);

        $this->postJson('/sandbox/reiniciar')->assertStatus(200)->assertJson(['success' => true]);
    }

    public function test_sandbox_permite_gestion_operativa_demo_de_alumnos_personal_y_examenes_sin_tocar_contrasenas(): void
    {
        // Entrar como Director de Plantel Demo (CBTIS 100 - 18DCT0100F)
        $this->get('/simulador?curp=DEMO010101HNNSDR02')->assertRedirect('/dashboard/admin');

        // Módulos críticos de la vista previa (incluyendo estudiantes y estado-situacional) cargan 200
        $this->getJson('/dashboard/modulo/estudiantes')->assertStatus(200)->assertJson(['success' => true]);
        $situacional = $this->getJson('/dashboard/modulo/estado-situacional');
        $situacional->assertStatus(200);
        $htmlSituacional = (string) ($situacional->json('html') ?? '');
        $this->assertStringContainsString('moduloEstadoSituacional', $htmlSituacional);
        $this->assertStringNotContainsString('RI-09', $htmlSituacional);
        $this->assertStringNotContainsString('concluyeron N5', $htmlSituacional);

        // Registrar participante Demo en Sandbox -> 201, sin enlace de activación para modificar password
        $curpAlumSbx = 'SBXA080515HNTRZX01';
        $codigoEje = (string) (DB::table('vw_cat_ejes_conocimiento_activos')->value('codigo_eje') ?? 'MAT');
        $regAlum = $this->postJson('/dashboard/alumnos/registrar', [
            'curp' => $curpAlumSbx,
            'nombre' => 'Sofía Demo',
            'primer_apellido' => 'Nayarit',
            'segundo_apellido' => 'Prueba',
            'correo' => 'sofia.sbx@retoiguana.mx',
            'telefono' => '3191002233',
            'numero_control' => 'SBX2027001',
            'semestre' => 4,
            'codigo_convocatoria' => 'CONV2027',
            'codigo_eje' => $codigoEje,
        ]);
        $regAlum->assertStatus(201)->assertJson([
            'success' => true,
            'sandbox_isolated' => true,
            'url_activacion' => null,
        ]);
        $folioIns = (string) $regAlum->json('folio_inscripcion');
        $this->assertTrue(app(SandboxGuardService::class)->esInscripcionSandbox($folioIns));

        // Validar inscripción Demo -> 200
        $valIns = $this->postJson('/institucional/alumnos/validar', [
            'folio_inscripcion' => $folioIns,
            'nuevo_estado' => 'CONF',
            'observaciones' => 'Validación Demo Sandbox',
        ]);
        $valIns->assertStatus(200)->assertJson(['success' => true]);

        // Ensamblar examen para participante Demo -> 200, usando reactivos compatibles y sin autoexclusión
        $ensamblar = $this->postJson('/dashboard/examen/ensamblar', [
            'folio_inscripcion' => $folioIns,
            'codigo_eje' => $codigoEje,
        ]);
        $ensamblar->assertStatus(200)->assertJson(['success' => true]);
        $folioExamen = (string) $ensamblar->json('folio_examen');
        $this->assertTrue(app(SandboxGuardService::class)->esExamenSandbox($folioExamen));

        // Intentar cambiar contraseña de personal Demo vía endpoint de edición -> 403 sandbox_password_locked
        $blockedPassEdit = $this->postJson('/dashboard/planteles-ems/docentes/editar', [
            'curp_objetivo' => 'DEMO010101HNNSCO03',
            'nombre' => 'Carmen Demo',
            'primer_apellido' => 'Delgadillo',
            'correo_acceso' => 'demo.coord@retoiguana.mx',
            'contrasena' => 'NuevaClaveProhibida123!',
        ]);
        $blockedPassEdit->assertStatus(403)->assertJson(['sandbox_password_locked' => true]);

        // Editar datos no-sensibles del personal Demo -> 200 y hash intacto
        $hashAntes = (string) DB::table('cuentas_acceso')->where('curp', 'DEMO010101HNNSCO03')->value('contrasena_hash');
        $editDemoSinPass = $this->postJson('/dashboard/planteles-ems/docentes/editar', [
            'curp_objetivo' => 'DEMO010101HNNSCO03',
            'nombre' => 'Carmen Demo',
            'primer_apellido' => 'Delgadillo',
            'segundo_apellido' => 'Sandbox',
            'correo_acceso' => 'demo.coord@retoiguana.mx',
            'telefono' => '3112223344',
        ]);
        $editDemoSinPass->assertStatus(200)->assertJson(['success' => true]);
        $hashDespues = (string) DB::table('cuentas_acceso')->where('curp', 'DEMO010101HNNSCO03')->value('contrasena_hash');
        $this->assertSame($hashAntes, $hashDespues);

        // Intentar activar/cambiar contraseña vía sp_rbac_actualizar_usuario directo sobre DEMO -> falla o bloqueado en Servicio
        $rbacResp = app(\App\Services\Rbac\RbacAutorizacionService::class)->actualizarUsuario(
            User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail(),
            'DEMO010101HNNSCO03',
            [
                'nombre' => 'Carmen',
                'primer_apellido' => 'Delgadillo',
                'correo_acceso' => 'demo.coord@retoiguana.mx',
                'contrasena' => 'ProhibidoDesdeAdmin123!',
            ]
        );
        $this->assertFalse((bool) ($rbacResp['success'] ?? true));
        $this->assertSame(403, $rbacResp['status'] ?? 0);

        // Reinicio de Sandbox elimina los artefactos temporales y mantiene las cuentas Demo base íntegras
        $this->postJson('/sandbox/reiniciar')->assertStatus(200)->assertJson(['success' => true]);
        $this->assertFalse(app(SandboxGuardService::class)->estaEnRegistroTemporal('ALUMNO', $curpAlumSbx));
    }

    public function test_edicion_de_fases_y_fechas_de_convocatoria_se_publica_en_landing_home(): void
    {
        $admin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();
        $this->actingAs($admin, 'web');

        $conv = DB::table('vw_convocatorias_activas')->first();
        $this->assertNotNull($conv);

        $fase = DB::table('fases_convocatoria')
            ->where('codigo_convocatoria', $conv->codigo_convocatoria)
            ->orderBy('numero_fase')
            ->first();
        $this->assertNotNull($fase);

        $updConv = $this->postJson('/institucional/convocatorias/actualizar', [
            'codigo_convocatoria'      => $conv->codigo_convocatoria,
            'nombre'                   => $conv->nombre,
            'anio'                     => (int) $conv->anio,
            'periodo'                  => 'Enero - Junio 2027',
            'lema'                     => $conv->lema,
            'objetivo_general'         => $conv->objetivo_general,
            'sede_campus'              => 'TecNM | Norte Nayarit · Campus Ruiz',
            'fecha_inicio_inscripcion' => '2027-02-15',
            'fecha_cierre_inscripcion' => '2027-05-20',
            'fecha_evento'             => '2027-06-18',
            'permite_registro'         => true,
            'activo'                   => true,
        ]);
        $updConv->assertStatus(200)->assertJson(['success' => true]);

        $updFase = $this->postJson('/institucional/convocatoria/fases/actualizar', [
            'codigo_convocatoria' => $fase->codigo_convocatoria,
            'codigo_fase'         => $fase->codigo_fase,
            'nombre'              => 'Eliminatoria Regional Actualizada',
            'modalidad'           => 'Híbrida Institucional',
            'sede'                => 'TecNM | Norte Nayarit',
            'fecha_inicio'        => '2027-05-22T09:00',
            'fecha_fin'           => '2027-05-23T18:00',
            'descripcion'         => 'Etapa regional verificada para publicación en portada.',
            'regla_clave'         => 'Exclusión estricta por plantel.',
            'activa'              => true,
        ]);
        $updFase->assertStatus(200)->assertJson(['success' => true]);

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('15/02/2027');
        $home->assertSee('20/05/2027');
        $home->assertSee('18/06/2027');
        $home->assertSee('Eliminatoria Regional Actualizada');
    }
}
