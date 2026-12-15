<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\RegistroAspirante;
use App\Models\User;
use App\Services\CacheInstitucionalService;
use App\Services\EvaluacionPsicometricaService as ServicioPsi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AdversarialAlgoritmosYIntegridadPla118Test extends TestCase
{
    use DatabaseTransactions;

    public function test_vistas_analiticas_resumen_subsistema_y_eje_sin_fanout_cartesiano_ni_estados_rotos(): void
    {
        $resumen = DB::table('vw_analitica_institucional_resumen')->first();
        $this->assertNotNull($resumen);

        $totalAprobadosReal = (int) DB::table('reactivos')
            ->where('codigo_estado', 'APRO')
            ->count();

        $this->assertSame(
            $totalAprobadosReal,
            (int) $resumen->total_reactivos_aprobados,
            'vw_analitica_institucional_resumen debe filtrar reactivos por codigo_estado = APRO y coincidir exactamente.'
        );

        $subsistemasVista = DB::table('vw_analitica_por_subsistema')->get()->keyBy('codigo_subsistema');
        $inscripcionesPorSub = DB::table('inscripciones as i')
            ->join('planteles_medio_superior as p', 'p.clave_plantel', '=', 'i.clave_plantel')
            ->where('i.curp_alumno', 'not like', 'DEMO%')
            ->groupBy('p.codigo_subsistema')
            ->selectRaw('p.codigo_subsistema, COUNT(DISTINCT i.curp_alumno) as real_inscritos')
            ->pluck('real_inscritos', 'codigo_subsistema');

        foreach ($inscripcionesPorSub as $sub => $esperado) {
            $filaVista = $subsistemasVista->get($sub);
            $this->assertNotNull($filaVista);
            $this->assertSame(
                (int) $esperado,
                (int) $filaVista->alumnos_inscritos,
                "Subsistema {$sub}: no debe existir multiplicación cartesiana en alumnos_inscritos."
            );
        }

        $ejesVista = DB::table('vw_analitica_por_eje')->get()->keyBy('codigo_eje');
        $inscritosPorEje = DB::table('inscripciones_ejes as ie')
            ->join('inscripciones as i', 'i.folio_inscripcion', '=', 'ie.folio_inscripcion')
            ->where('i.curp_alumno', 'not like', 'DEMO%')
            ->groupBy('ie.codigo_eje')
            ->selectRaw('ie.codigo_eje, COUNT(DISTINCT i.folio_inscripcion) as total')
            ->pluck('total', 'ie.codigo_eje');

        foreach ($inscritosPorEje as $eje => $esperado) {
            $filaEje = $ejesVista->get($eje);
            $this->assertNotNull($filaEje);
            $this->assertSame(
                (int) $esperado,
                (int) $filaEje->total_inscritos,
                "Eje {$eje}: total_inscritos debe coincidir sin inflado por JOINs."
            );
        }
    }

    public function test_motor_psicometrico_integral_ignora_afinidad_fija_falsa_y_calcula_desde_bd(): void
    {
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumno);

        $this->actingAs($alumno, 'web');

        $inicio = $this->postJson('/api/mision-instinto/iniciar', [
            'curp' => $alumno->curp,
        ]);
        $inicio->assertOk();
        $codigoSesion = (string) $inicio->json('codigo_sesion');
        $this->assertNotEmpty($codigoSesion);

        $final = $this->postJson('/api/mision-instinto/finalizar', [
            'codigo_sesion' => $codigoSesion,
            'curp' => $alumno->curp,
            'ronda_numero' => 2,
            'macro_area' => 'TECH',
            'carrera' => 'ITIC',
            'afinidad' => 99.9, // Payload manipulado que el servidor debe ignorar
        ]);

        $this->assertSame(200, $final->getStatusCode(), (string) $final->getContent());
        $final->assertJson(['success' => true, 'ronda_numero' => 2]);
        $this->assertNotSame(99.9, (float) $final->json('afinidad'));
        $this->assertSame('NEUTRO', (string) $final->json('carrera'));
        $this->assertContains((string) $final->json('macro_area'), [
            'MED', 'BIO', 'TIERRA', 'VET', 'AGRO', 'DER', 'ARTE', 'ING',
            'CIENCIA', 'NEG', 'EDU', 'IND', 'PSI', 'SALUD_PUB', 'COM',
        ]);
        $this->assertIsArray($final->json('perfil_integral'));
    }

    public function test_paridad_formula_iq_email_itnn_y_contrato_tabla_psicometrico_vocacional(): void
    {
        Mail::fake();

        $alumno = User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumno);

        $servicio = app(ServicioPsi::class);
        $eval = $servicio->iniciarEvaluacion((string) $alumno->curp, 'IQ_LOGICO');
        $finalizada = $servicio->finalizarEvaluacion($eval->folio_evaluacion_psi);

        $this->assertStringContainsString('Razonamiento Lógico-Abstracto', (string) $finalizada->perfil_resultante);
        $this->assertStringNotContainsString('CI ~', (string) $finalizada->perfil_resultante);

        $html = view('dashboard.modulos.seccion_psicometrico_vocacional', [
            'user' => User::where('codigo_rol', 'ADM')->first(),
            'evaluaciones' => [
                [
                    'folio_evaluacion_psi' => 'PSI-ADV-0118',
                    'curp_alumno' => $alumno->curp,
                    'nombre_completo' => 'SUSTENTANTE ADVERSARIAL',
                    'codigo_tipo' => 'IQ_LOGICO',
                    'puntaje_obtenido' => 118,
                    'percentil_estimado' => 88.5,
                    'perfil_resultante' => 'Desempeño Alto en Razonamiento Lógico-Abstracto (Percentil 88.5%)',
                    'fecha_finalizacion' => '2026-11-10 12:00:00',
                ],
                [
                    'folio_evaluacion_psi' => 'PSI-ADV-0119',
                    'curp_alumno' => $alumno->curp,
                    'nombre_completo' => 'SUSTENTANTE ADVERSARIAL',
                    'codigo_tipo' => 'VOCACIONAL_RIASEC',
                    'puntaje_obtenido' => 4.2,
                    'codigo_area_primaria' => 'I_INVESTIGATIVO',
                    'perfil_resultante' => 'Perfil de Intereses Vocacionales: Predominio Investigativo',
                    'fecha_finalizacion' => '2026-11-10 12:05:00',
                ],
            ],
        ])->render();

        $this->assertStringContainsString('PSI-ADV-0118', $html);
        $this->assertStringContainsString('Percentil 88.5%', $html);
        $this->assertStringContainsString('Ciencias Exactas e Ingenierías', $html);
        $this->assertStringNotContainsString('Ingeniería Civil', $html);
        $this->assertStringNotContainsString('Agronomía', $html);
    }

    public function test_busqueda_postal_unificada_sin_switcheo_y_protegida_contra_wildcards(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $this->assertNotNull($admin);
        $this->actingAs($admin, 'web');

        $muestra = DB::table('vista_consulta_codigo_postal')
            ->whereNotNull('codigo_postal')
            ->whereNotNull('estado')
            ->whereNotNull('municipio')
            ->first();
        $this->assertNotNull($muestra);

        // 1. Por CP + estado/municipio sin cambiar endpoint ni switchear modo
        $respCp = $this->getJson('/dashboard/ubicaciones/buscar?q=' . urlencode((string) $muestra->codigo_postal)
            . '&estado=' . urlencode((string) $muestra->estado)
            . '&municipio=' . urlencode((string) $muestra->municipio));
        $respCp->assertOk();
        $this->assertTrue((bool) $respCp->json('success'));
        $this->assertNotEmpty($respCp->json('resultados'));
        $this->assertArrayHasKey('descripcion_completa', $respCp->json('resultados.0'));

        // 2. Solo por Estado + Municipio con filtro localidad vacío o texto parcial
        $respEdoMun = $this->getJson('/dashboard/ubicaciones/buscar?estado=' . urlencode((string) $muestra->estado)
            . '&municipio=' . urlencode((string) $muestra->municipio));
        $respEdoMun->assertOk();
        $this->assertNotEmpty($respEdoMun->json('resultados'));

        // 3. Intento de inyección de comodines SQL LIKE `%___%`
        $respW = $this->getJson('/dashboard/ubicaciones/buscar?q=' . urlencode('%%%___'));
        $respW->assertOk();
        $this->assertSame(0, (int) $respW->json('total'));

        // 4. Componente Livewire responde naturalmente a cambio de texto + estado sin switcheo
        Livewire::test(RegistroAspirante::class)
            ->set('filtro_estado_domicilio', (string) $muestra->estado)
            ->set('termino_busqueda_domicilio', (string) $muestra->codigo_postal)
            ->assertSet('mostrar_sugerencias', true);
    }

    public function test_generador_qr_local_instantaneo_y_cache_versionado_o1(): void
    {
        $folio = 'FOL-ADV-118-LOCAL';
        $res = $this->get('/reconocimiento/qr/' . $folio);
        $res->assertOk();
        $this->assertStringContainsString('image/png', (string) $res->headers->get('Content-Type'));
        $bytes = (string) $res->getContent();
        $this->assertStringStartsWith("\x89PNG", $bytes);
        $this->assertGreaterThan(800, strlen($bytes));

        $cache = app(CacheInstitucionalService::class);
        $v1 = $cache->remember('clave_test_adv', 60, static fn (): string => 'val-1', [CacheInstitucionalService::NS_ANALITICA]);
        $this->assertSame('val-1', $v1);

        $cache->invalidarNamespace(CacheInstitucionalService::NS_ANALITICA);
        $v2 = $cache->remember('clave_test_adv', 60, static fn (): string => 'val-2', [CacheInstitucionalService::NS_ANALITICA]);
        $this->assertSame('val-2', $v2);
    }

    public function test_validaciones_obligatorias_correo_y_control_abac_mision_instinto(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $plantel = DB::table('planteles_medio_superior')->whereNull('deleted_at')->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($plantel);

        $this->actingAs($admin, 'web');

        // 1. Participante sin correo -> 422
        $respAl = $this->postJson('/dashboard/alumnos/registrar', [
            'curp' => 'ABCD010203HNNSXX01',
            'nombre' => 'JUAN',
            'primer_apellido' => 'PEREZ',
            'correo' => '',
            'numero_control' => '21320001',
            'semestre' => 5,
            'clave_plantel' => $plantel->clave_plantel,
        ]);
        $respAl->assertStatus(422);

        // 2. Coordinador con correo inválido -> 422
        $respCoord = $this->postJson('/dashboard/coordinadores/designar', [
            'clave_plantel' => $plantel->clave_plantel,
            'curp' => 'ABCD010203HNNSXX02',
            'nombre' => 'ANA',
            'primer_apellido' => 'LOPEZ',
            'correo_acceso' => 'correo-invalido',
        ]);
        $respCoord->assertStatus(422);

        // 3. Guardar plantel enviando correo vacío explícito -> 422
        $respPl = $this->postJson('/dashboard/planteles-ems/' . urlencode((string) $plantel->clave_plantel) . '/guardar', [
            'nombre' => 'PLANTEL TEST',
            'correo_contacto' => '',
        ]);
        $respPl->assertStatus(422);

        // 4. Alumno intentando exportar delegación de un plantel -> 403
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if ($alumno) {
            $this->actingAs($alumno, 'web')
                ->getJson('/api/mision-instinto/delegacion/' . urlencode((string) $plantel->clave_plantel))
                ->assertStatus(403);
        }
    }
}
