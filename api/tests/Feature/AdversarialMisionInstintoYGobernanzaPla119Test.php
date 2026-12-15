<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Paginas\Convocatorias;
use App\Models\User;
use App\Services\PerfilPsicometricoIntegralService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdversarialMisionInstintoYGobernanzaPla119Test extends TestCase
{
    use DatabaseTransactions;

    public function test_mision_instinto_n4_n5_fracaso_y_consentimiento_persisten_y_rechazan_sesion_ajena(): void
    {
        $alumno = User::where('codigo_rol', 'ALUM')
            ->where('curp', 'NOT LIKE', 'DEMO%')
            ->first() ?? User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumno);
        $this->actingAs($alumno, 'web');

        // 1. Iniciar sesión válida
        $ini = $this->postJson('/api/mision-instinto/iniciar', ['curp' => $alumno->curp]);
        $ini->assertOk()->assertJsonPath('success', true);
        $sesion = (string) $ini->json('codigo_sesion');
        $this->assertNotEmpty($sesion);

        // 2. Temas de las 5 rondas
        $temas = $this->getJson('/api/mision-instinto/temas');
        $temas->assertOk()->assertJsonPath('success', true);
        $this->assertGreaterThanOrEqual(5, count((array) $temas->json('temas')));

        // 3. Guardar Creación N4 (18 módulos en juego, selección de 4)
        $n4 = $this->postJson('/api/mision-instinto/creacion-n4', [
            'codigo_sesion' => $sesion,
            'modulos' => ['Invernadero Aeropónico', 'Sensores IoT de Campo', 'Biblioteca Comunitaria', 'Sistema de Acuaponía'],
            'balance_energia' => 85,
            'impacto_comunitario' => 92,
        ]);
        $n4->assertOk()->assertJsonPath('success', true);
        $this->assertNotEmpty($n4->json('codigo_creacion'));

        // 4. Guardar Crisis N5 y Fracaso Controlado (Resiliencia)
        $n5 = $this->postJson('/api/mision-instinto/crisis-n5', [
            'codigo_sesion' => $sesion,
            'superada' => true,
            'tiempo_ms' => 11200,
            'estrategia' => 'C_DER_RESILIENTE',
        ]);
        $n5->assertOk()->assertJsonPath('success', true);

        $fracaso = $this->postJson('/api/mision-instinto/fracaso', [
            'codigo_sesion' => $sesion,
            'codigo_nivel' => 'N5',
            'codigo_microjuego' => 'N5_MICRO1',
            'motivo_fallo' => 'CRISIS_ESTABILIDAD_MENOR_35',
            'tiempo_segundos' => 14,
            'intentos_previos' => 1,
        ]);
        $fracaso->assertOk()->assertJsonPath('success', true);

        // 5. LGPDPPSO Consentimiento opt-in -> revocar y volver a otorgar
        $revocar = $this->postJson('/api/mision-instinto/consentimiento', [
            'acepta_vinculacion_vocacional' => false,
            'acepta_anonimato_orientador' => true,
            'estado_consentimiento' => 'REVOCADO',
        ]);
        $revocar->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('estado_consentimiento', 'REVOCADO');

        $otorgar = $this->postJson('/api/mision-instinto/consentimiento', [
            'acepta_vinculacion_vocacional' => true,
            'acepta_anonimato_orientador' => true,
            'estado_consentimiento' => 'OTORGADO',
        ]);
        $otorgar->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('estado_consentimiento', 'OTORGADO');

        // 6. Prueba adversarial: rechazar sesión inexistente/forjada
        $forjado = $this->postJson('/api/mision-instinto/creacion-n4', [
            'codigo_sesion' => 'SES-FORJADA-INVALIDA-999',
            'modulos' => ['Invernadero Aeropónico'],
        ]);
        $forjado->assertStatus(403);
    }

    public function test_panel_orientador_top3_arquetipos_no_etiquetador_y_privacidad_grupal_menor_a_10(): void
    {
        $subAcad = User::where('codigo_rol', 'SUB_ACAD')->first()
            ?? User::where('codigo_rol', 'SUPER_ADMIN')->first();
        $this->assertNotNull($subAcad);
        $this->actingAs($subAcad, 'web');

        // Verificar inferencia conductual de 5 arquetipos no etiquetadores
        $service = app(PerfilPsicometricoIntegralService::class);
        $rondas = [
            (object) ['completado' => 1, 'puntaje_obtenido' => 100, 'puntos_meta' => 100],
            (object) ['completado' => 1, 'puntaje_obtenido' => 120, 'puntos_meta' => 120],
            (object) ['completado' => 1, 'puntaje_obtenido' => 150, 'puntos_meta' => 150],
            (object) ['completado' => 1, 'puntaje_obtenido' => 180, 'puntos_meta' => 180],
        ];
        $telemetria = (object) [
            'latencia_promedio_ms' => 3100,
            'eventos_resiliencia' => 2,
            'total_eventos' => 14,
        ];
        $arquetipos = $service->inferirArquetiposConductuales($rondas, $telemetria, 112.0, 'Investigador');

        $this->assertCount(3, $arquetipos['top3']);
        $this->assertSame('ALTO', $arquetipos['nivel_confianza']);
        $this->assertCount(3, $arquetipos['fortalezas']);
        $this->assertCount(2, $arquetipos['areas_a_explorar']);
        $this->assertStringContainsString('sin etiquetas', mb_strtolower($arquetipos['guion_conversacion']));
        $this->assertNotEmpty($arquetipos['ruta_no_universitaria']);

        // Privacidad grupal n >= 10: un plantel con < 10 alumnos debe activar privacidad_protegida
        $res = $this->getJson('/institucional/orientador/resumen?clave_plantel=18DCT9999Z');
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('grupo.privacidad_protegida', true);
        $this->assertLessThan(10, (int) $res->json('grupo.n_muestra'));
    }

    public function test_reprogramacion_maximo_una_por_fase_max_3_dias_y_exclusividad_sub_acad(): void
    {
        $alumno = User::where('codigo_rol', 'ALUM')->where('curp', 'NOT LIKE', 'DEMO%')->first()
            ?? User::where('codigo_rol', 'ALUM')->first();
        $solicitante = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DIR_EMS'])->where('curp', 'NOT LIKE', 'DEMO%')->first()
            ?? User::where('codigo_rol', 'DIR_EMS')->first()
            ?? User::where('codigo_rol', 'COORD_EMS')->first()
            ?? User::where('codigo_rol', 'SUPER_ADMIN')->first();
        $subAcad = User::where('codigo_rol', 'SUB_ACAD')->where('curp', 'NOT LIKE', 'DEMO%')->first()
            ?? User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->where('curp', 'NOT LIKE', 'DEMO%')->first()
            ?? User::where('codigo_rol', 'SUPER_ADMIN')->first();

        $this->assertNotNull($alumno);
        $this->assertNotNull($solicitante);
        $this->assertNotNull($subAcad);

        // Solicitar reprogramación
        $this->actingAs($solicitante, 'web');
        $sol = $this->postJson('/institucional/reprogramaciones/solicitar', [
            'curp_alumno' => $alumno->curp,
            'codigo_fase' => 'FASE1',
            'folio_telefonico' => 'TEL-PLA119-001',
            'motivo_solicitud' => 'Corte de energía eléctrica reportado en subestación del plantel.',
        ]);
        $sol->assertStatus(201)->assertJsonPath('success', true);
        $codigoRep = (string) $sol->json('codigo_reprogramacion');
        $this->assertNotEmpty($codigoRep);

        // Un usuario no-SUB_ACAD (p. ej. ALUM o DIR_EMS) recibe 403 al intentar resolver
        $this->actingAs($alumno, 'web');
        $forb = $this->postJson('/institucional/reprogramaciones/resolver', [
            'codigo_reprogramacion' => $codigoRep,
            'curp_alumno' => $alumno->curp,
            'codigo_fase' => 'FASE1',
            'codigo_estado' => 'APROBADA',
            'fecha_nueva_asignada' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ]);
        $forb->assertStatus(403);

        // SUB_ACAD intenta aprobar > 3 días hábiles (+6 días) -> SP rechaza (422)
        $this->actingAs($subAcad, 'web');
        $exceso = $this->postJson('/institucional/reprogramaciones/resolver', [
            'codigo_reprogramacion' => $codigoRep,
            'curp_alumno' => $alumno->curp,
            'codigo_fase' => 'FASE1',
            'codigo_estado' => 'APROBADA',
            'fecha_nueva_asignada' => now()->addDays(6)->format('Y-m-d H:i:s'),
        ]);
        $exceso->assertStatus(422);

        // SUB_ACAD aprueba dentro de <= 3 días (+2 días) -> éxito
        $ok = $this->postJson('/institucional/reprogramaciones/resolver', [
            'codigo_reprogramacion' => $codigoRep,
            'curp_alumno' => $alumno->curp,
            'codigo_fase' => 'FASE1',
            'codigo_estado' => 'APROBADA',
            'fecha_nueva_asignada' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ]);
        $ok->assertOk()->assertJsonPath('success', true);

        // Segunda reprogramación en la MISMA fase (FASE1) -> rechazada (422)
        $duplicada = $this->postJson('/institucional/reprogramaciones/solicitar', [
            'curp_alumno' => $alumno->curp,
            'codigo_fase' => 'FASE1',
            'folio_telefonico' => 'TEL-PLA119-002',
            'motivo_solicitud' => 'Segunda solicitud en misma fase prohibida por convocatoria.',
        ]);
        $duplicada->assertStatus(422);
    }

    public function test_doble_arbitro_exclusion_por_plantel_y_escalamiento_tercer_arbitro_c(): void
    {
        $perfilAlum = DB::table('vw_alumnos_perfil')
            ->whereNotNull('clave_plantel_actual')
            ->where('curp', 'NOT LIKE', 'DEMO%')
            ->first();
        $this->assertNotNull($perfilAlum);

        $docMismoPlantel = DB::table('docentes as d')
            ->join('cuentas_acceso as u', 'u.curp', '=', 'd.curp')
            ->where('d.clave_plantel_adscripcion', $perfilAlum->clave_plantel_actual)
            ->where('u.activo', 1)
            ->select('u.curp')
            ->first();

        if ($docMismoPlantel) {
            $userMismo = User::where('curp', $docMismoPlantel->curp)->first();
            if ($userMismo) {
                $rolOriginal = $userMismo->codigo_rol;
                DB::table('cuentas_acceso')->where('curp', $userMismo->curp)->update(['codigo_rol' => 'DOC_EVAL']);
                $userMismo->refresh();
                $this->actingAs($userMismo, 'web');

                $conflicto = $this->postJson('/institucional/dictamenes/doble-arbitro', [
                    'codigo_convocatoria' => 'CONV2027',
                    'codigo_eje' => 'EJE-MAT',
                    'curp_sustentante' => $perfilAlum->curp,
                    'criterio_contenido' => 2.5,
                    'criterio_proc' => 2.5,
                    'criterio_claridad' => 1.5,
                ]);
                $conflicto->assertStatus(422);
                DB::table('cuentas_acceso')->where('curp', $userMismo->curp)->update(['codigo_rol' => $rolOriginal]);
            }
        }

        // Dos árbitros sin conflicto de plantel con discrepancia >= 20% -> DISCREPANCIA_C
        $arbitroA = User::where('codigo_rol', 'SUB_ACAD')->first() ?? User::where('codigo_rol', 'SUPER_ADMIN')->first();
        $arbitroB = User::where('codigo_rol', 'DPTO_ACAD')->first() ?? User::where('codigo_rol', 'ADM')->first();
        $this->assertNotNull($arbitroA);
        $this->assertNotNull($arbitroB);

        $this->actingAs($arbitroA, 'web');
        $d1 = $this->postJson('/institucional/dictamenes/doble-arbitro', [
            'codigo_convocatoria' => 'CONV2027',
            'codigo_eje' => 'EJE-MAT',
            'curp_sustentante' => $perfilAlum->curp,
            'criterio_contenido' => 1.0,
            'criterio_proc' => 1.0,
            'criterio_claridad' => 0.5,
            'observaciones' => 'Evaluación Árbitro A (31.25/100)',
        ]);
        $d1->assertStatus(201)->assertJsonPath('success', true);
        $codAsig = (string) $d1->json('dictamen.codigo_asignacion');
        $this->assertNotEmpty($codAsig);

        $this->actingAs($arbitroB, 'web');
        $d2 = $this->postJson('/institucional/dictamenes/doble-arbitro', [
            'codigo_asignacion' => $codAsig,
            'codigo_convocatoria' => 'CONV2027',
            'codigo_eje' => 'EJE-MAT',
            'curp_sustentante' => $perfilAlum->curp,
            'criterio_contenido' => 3.0,
            'criterio_proc' => 3.0,
            'criterio_claridad' => 2.0,
            'observaciones' => 'Evaluación Árbitro B (100/100 -> discrepancia >= 20%)',
        ]);
        $d2->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('dictamen.codigo_estado_dictamen', 'DISCREPANCIA_C');
        $this->assertSame(1, (int) $d2->json('dictamen.requiere_tercer_arbitro'));
    }

    public function test_ventanas_firma_autografa_egresados_convocatoria_16_secciones_y_modulos_spa(): void
    {
        $subAcad = User::where('codigo_rol', 'SUB_ACAD')->where('curp', 'NOT LIKE', 'DEMO%')->first()
            ?? User::where('codigo_rol', 'SUPER_ADMIN')->where('curp', 'NOT LIKE', 'DEMO%')->first();
        $this->assertNotNull($subAcad);
        $this->actingAs($subAcad, 'web');

        // 1. Firma autógrafa oficial del Director ITNN sembrada
        $firmas = $this->getJson('/institucional/firmas');
        $firmas->assertOk()->assertJsonPath('success', true);
        $this->assertGreaterThanOrEqual(1, count((array) $firmas->json('firmas')));

        // 2. Ventana diferida por plantel y eje
        $plantel = DB::table('vw_planteles_medio_superior_detalle')->first();
        $this->assertNotNull($plantel);
        $ven = $this->postJson('/institucional/ventanas/guardar', [
            'codigo_convocatoria' => 'CONV2027',
            'clave_plantel' => $plantel->clave_plantel,
            'codigo_eje' => 'EJE-MAT',
            'fecha_apertura' => now()->addDays(1)->format('Y-m-d H:i:s'),
            'fecha_cierre' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'tolerancia_minutos' => 20,
        ]);
        $ven->assertOk()->assertJsonPath('success', true);

        // 3. Seguimiento longitudinal de egresados
        $alumno = User::where('codigo_rol', 'ALUM')->where('curp', 'NOT LIKE', 'DEMO%')->first()
            ?? User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumno);
        $egr = $this->postJson('/institucional/egresados/registrar', [
            'curp_alumno' => $alumno->curp,
            'codigo_convocatoria_origen' => 'CONV2027',
            'anio_ingreso' => 2027,
            'institucion_destino' => 'Instituto Tecnológico del Norte de Nayarit',
            'carrera_destino' => 'Ingeniería en Tecnologías de la Información y Comunicaciones',
            'estudio_stem_itnn' => true,
            'estatus_academico' => 'INSCRITO_ITNN',
        ]);
        $egr->assertStatus(201)->assertJsonPath('success', true);

        // 4. Convocatoria viva 16 secciones + filtro por texto
        $seccionesDb = DB::table('vw_convocatoria_bloques_detalle')->count();
        $this->assertGreaterThanOrEqual(16, $seccionesDb);
        Livewire::test(Convocatorias::class)
            ->assertSee('Desempate')
            ->set('filtroSeccion', 'Inscripción')
            ->assertSee('Inscripción');

        // 5. Carga asíncrona SPA dentro de <main> sin recarga completa
        foreach (['orientador', 'reprogramaciones', 'ventanas-plantel', 'egresados'] as $mod) {
            $resp = $this->getJson("/dashboard/modulo/{$mod}", [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);
            $resp->assertOk()->assertJsonPath('success', true);
            $this->assertNotEmpty((string) $resp->json('html'));
        }
    }
}
