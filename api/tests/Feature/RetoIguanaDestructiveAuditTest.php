<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * RETO IGUANA ITNN (2027) — SUITE DE AUDITORÍA DESTRUCTIVA Y FORENSE (PHPUnit 12)
 * Valida ING-01, ING-03, ING-04, USR-01, USR-05, USR-06, PLT-02, PLT-04, PLT-05,
 * RNK-01, consolidación de los 5 niveles de ranking y 7/7 controles forenses FOR-01..FOR-07.
 */
final class RetoIguanaDestructiveAuditTest extends TestCase
{
    private const CONV_SANDBOX = 'SBOX-AUDIT-99';
    private const CONV_PROD_TEST = 'TSTAUDIT-2027';
    private const CURP_DOCENTE = 'TAUDOC0001HNTNR001';
    private const CURP_ALUMNO_1 = 'TAUALU0001HNTNR001';
    private const CURP_ALUMNO_2 = 'TAUALU0002HNTNR002';
    private const CURP_ALUMNO_3 = 'TAUALU0003HNTNR003';
    private const PASSWORD_PLAIN = 'SandboxPassword2027!';

    private string $plantelA = '';
    private string $plantelB = '';
    private string $subsistemaA = '';
    private string $subsistemaB = '';
    private string $codigoEje = 'MAT';
    private string $codigoAsignatura = 'MAT_ALG';

    protected function setUp(): void
    {
        parent::setUp();

        $planteles = DB::table('vw_planteles_activos')
            ->whereNotNull('codigo_subsistema')
            ->limit(2)
            ->get();

        $this->assertGreaterThanOrEqual(2, $planteles->count(), 'Se requieren al menos 2 planteles activos.');

        $this->plantelA = (string) $planteles[0]->clave_plantel;
        $this->subsistemaA = (string) $planteles[0]->codigo_subsistema;
        $this->plantelB = (string) $planteles[1]->clave_plantel;
        $this->subsistemaB = (string) $planteles[1]->codigo_subsistema;

        $asig = DB::table('vw_cat_asignaturas')
            ->where('codigo_eje', $this->codigoEje)
            ->first();
        if ($asig) {
            $this->codigoAsignatura = (string) $asig->codigo_asignatura;
        }

        $this->limpiarFixtures();
        $this->sembrarFixtures();
    }

    protected function tearDown(): void
    {
        $this->limpiarFixtures();
        parent::tearDown();
    }

    public function test_ing01_rate_limit_bajo_nat_escolar_permite_multiples_alumnos_desde_misma_ip(): void
    {
        $sharedIp = '187.190.44.12';
        $correos = [
            'audit.alumno.1@sandbox.itnn.edu.mx',
            'audit.alumno.2@sandbox.itnn.edu.mx',
            'audit.alumno.3@sandbox.itnn.edu.mx',
        ];

        foreach ($correos as $correo) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
                ->postJson('/api/v1/auth/sandbox-login', [
                    'email' => $correo,
                    'password' => self::PASSWORD_PLAIN,
                    'clave_plantel' => $this->plantelA,
                ]);

            $this->assertNotSame(429, $response->status());
            $response->assertStatus(200);
            $this->assertNotEmpty($response->json('token'));
        }
    }

    public function test_ing03_sesion_concurrente_devuelve_409(): void
    {
        Cache::forget('v1:session:fp:' . self::CURP_ALUMNO_1);

        $resA = $this->postJson('/api/v1/auth/sandbox-login', [
            'email' => 'audit.alumno.1@sandbox.itnn.edu.mx',
            'password' => self::PASSWORD_PLAIN,
            'device_fingerprint' => 'DEVICE-A-AUDIT',
        ]);

        $resA->assertStatus(200);
        $this->assertNotEmpty($resA->json('token'));

        $resB = $this->postJson('/api/v1/auth/sandbox-login', [
            'email' => 'audit.alumno.1@sandbox.itnn.edu.mx',
            'password' => self::PASSWORD_PLAIN,
            'device_fingerprint' => 'DEVICE-B-AUDIT',
        ]);

        $resB->assertStatus(409);
        $this->assertSame('ING-03', $resB->json('code'));
    }

    public function test_ing04_convocatoria_sandbox_jamas_aparece_en_vistas_productivas_ni_se_consolida(): void
    {
        $countSandboxInProd = DB::table('vw_ranking_global_vigente')
            ->where('codigo_convocatoria', self::CONV_SANDBOX)
            ->count();

        $this->assertSame(0, $countSandboxInProd);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('ING-04');
        DB::statement('CALL sp_consolidar_snapshot_ranking(?, ?)', [self::CONV_SANDBOX, self::CURP_DOCENTE]);
    }

    public function test_plt02_plt04_usr01_usr06_ciclo_examen_exclusion_plantel_idempotencia_e_inmutabilidad(): void
    {
        Cache::forget('v1:session:fp:' . self::CURP_ALUMNO_1);

        $login = $this->postJson('/api/v1/auth/sandbox-login', [
            'email' => 'audit.alumno.1@sandbox.itnn.edu.mx',
            'password' => self::PASSWORD_PLAIN,
        ]);
        $login->assertStatus(200);
        $token = (string) $login->json('token');

        // PLT-02 + PLT-04: Iniciar examen sandbox y validar exclusión de plantel + DTO sanitizado
        $iniciar = $this->withToken($token)->postJson('/api/v1/examen/iniciar', ['is_sandbox' => true]);
        $iniciar->assertStatus(200);

        $intentoId = (string) $iniciar->json('intento_id');
        $reactivos = $iniciar->json('reactivos');
        $this->assertNotEmpty($intentoId);
        $this->assertIsArray($reactivos);
        $this->assertNotEmpty($reactivos);

        foreach ($reactivos as $reactivo) {
            $this->assertArrayNotHasKey('es_correcta', $reactivo);
            $this->assertArrayNotHasKey('respuesta_esperada', $reactivo);
            $this->assertArrayNotHasKey('justificacion', $reactivo);

            // Verificar que ningún reactivo asignado sea del mismo plantel del alumno (plantelA)
            $autorPlantel = DB::table('reactivos')
                ->where('clave_reactivo', $reactivo['id'])
                ->value('clave_plantel_autor');
            $this->assertNotSame($this->plantelA, $autorPlantel, 'PLT-02 violado: reactivo del mismo plantel.');

            foreach ($reactivo['opciones'] as $op) {
                $this->assertArrayNotHasKey('es_correcta', $op);
            }
        }

        // USR-01: Idempotencia por X-Idempotency-Key
        $primerReactivo = $reactivos[0];
        $idemKey = (string) Str::ulid();
        $payload = [
            'intento_id' => $intentoId,
            'reactivo_id' => $primerReactivo['id'],
            'opcion_id' => $primerReactivo['opciones'][0]['id'],
            'tiempo_respuesta_ms' => 4200,
        ];

        $r1 = $this->withToken($token)
            ->withHeaders(['X-Idempotency-Key' => $idemKey])
            ->postJson('/api/v1/examen/responder', $payload);
        $r2 = $this->withToken($token)
            ->withHeaders(['X-Idempotency-Key' => $idemKey])
            ->postJson('/api/v1/examen/responder', $payload);

        $r1->assertStatus(200);
        $r2->assertStatus(200);

        $conteoRespuestas = DB::table('respuestas_alumnos')
            ->where('folio_examen', $intentoId)
            ->where('clave_reactivo', $primerReactivo['id'])
            ->count();
        $this->assertSame(1, $conteoRespuestas);

        // Finalizar examen
        $fin = $this->withToken($token)->postJson('/api/v1/examen/finalizar', [
            'intento_id' => $intentoId,
        ]);
        $fin->assertStatus(200);

        // USR-06 vía API: Rechazo 409 tras cierre
        $postCierre = $this->withToken($token)
            ->withHeaders(['X-Idempotency-Key' => ''])
            ->postJson('/api/v1/examen/responder', [
                'intento_id' => $intentoId,
                'reactivo_id' => $primerReactivo['id'],
                'opcion_id' => 'B',
                'tiempo_respuesta_ms' => 1000,
            ]);
        $postCierre->assertStatus(409);
        $this->assertSame('USR-06', $postCierre->json('code'));

        // USR-06 vía Trigger SQL directo: Debe lanzar SQLSTATE 45000 al intentar modificar respuesta cerrada
        $triggerDisparado = false;
        try {
            DB::statement('CALL sp_guardar_respuesta_examen(?, ?, ?, ?, ?)', [
                $intentoId,
                $primerReactivo['id'],
                'B',
                0,
                5,
            ]);
        } catch (QueryException $e) {
            $triggerDisparado = str_contains($e->getMessage(), 'USR-06');
        }
        $this->assertTrue($triggerDisparado, 'El trigger USR-06 debió bloquear mutaciones post-cierre.');
    }

    public function test_usr05_rechazo_de_archivo_php_disfrazado_de_jpg_en_evidencias(): void
    {
        Cache::forget('v1:session:fp:' . self::CURP_ALUMNO_2);

        $login = $this->postJson('/api/v1/auth/sandbox-login', [
            'email' => 'audit.alumno.2@sandbox.itnn.edu.mx',
            'password' => self::PASSWORD_PLAIN,
        ]);
        $token = (string) $login->json('token');

        $fakeJpg = UploadedFile::fake()->createWithContent('evidencia.jpg', '<?php system($_GET["cmd"]); ?>');
        $res = $this->withToken($token)->post('/api/v1/examen/evidencia', [
            'archivo' => $fakeJpg,
        ]);

        $res->assertStatus(422);
        $this->assertSame('USR-05', $res->json('code'));
    }

    public function test_rnk01_plt05_consolidacion_5_niveles_y_7_controles_forenses_en_cero_anomalias(): void
    {
        // PLT-05: Conflicto de interés evaluador mismo plantel debe ser rechazado
        $conflictoRechazado = false;
        try {
            DB::statement('CALL sp_registrar_apelacion_evaluacion(?, ?, ?, ?, ?, ?, ?, ?)', [
                (string) Str::ulid(),
                self::CONV_PROD_TEST,
                'EX-TAUD-01',
                self::CURP_ALUMNO_1,
                $this->plantelA,
                self::CURP_DOCENTE,
                $this->plantelA,
                'Prueba conflicto de interés PLT-05',
            ]);
        } catch (QueryException $e) {
            $conflictoRechazado = str_contains($e->getMessage(), 'PLT-05');
        }
        $this->assertTrue($conflictoRechazado, 'PLT-05 debió bloquear evaluador del mismo plantel.');

        // RNK-01: Apelación ABIERTA con evaluador externo debe bloquear consolidación de ranking
        $apelacionId = (string) Str::ulid();
        DB::statement('CALL sp_registrar_apelacion_evaluacion(?, ?, ?, ?, ?, ?, ?, ?)', [
            $apelacionId,
            self::CONV_PROD_TEST,
            'EX-TAUD-01',
            self::CURP_ALUMNO_1,
            $this->plantelA,
            self::CURP_DOCENTE,
            $this->plantelB,
            'Apelación abierta de prueba RNK-01',
        ]);

        $bloqueoRnk01 = false;
        try {
            DB::statement('CALL sp_consolidar_snapshot_ranking(?, ?)', [self::CONV_PROD_TEST, self::CURP_DOCENTE]);
        } catch (QueryException $e) {
            $bloqueoRnk01 = str_contains($e->getMessage(), 'RNK-01');
        }
        $this->assertTrue($bloqueoRnk01, 'RNK-01 debió bloquear consolidación con apelación abierta.');

        // Resolver apelación y consolidar los 5 niveles de ranking
        DB::table('evaluacion_apelaciones')
            ->where('id', $apelacionId)
            ->update(['codigo_estado' => 'RESUELTA', 'resolucion' => 'Resuelta en prueba automatizada.']);

        $snap = DB::select('CALL sp_consolidar_snapshot_ranking(?, ?)', [self::CONV_PROD_TEST, self::CURP_DOCENTE]);
        $this->assertNotEmpty($snap);
        $this->assertSame(3, (int) $snap[0]->total_evaluados);

        // Verificar que los 5 niveles del catálogo fueron generados
        $nivelesGenerados = DB::table('vw_ranking_snapshot_detalle')
            ->where('codigo_convocatoria', self::CONV_PROD_TEST)
            ->distinct()
            ->pluck('codigo_nivel')
            ->sort()
            ->values()
            ->all();

        $this->assertSame(
            ['EJE_ESTATAL', 'GENERAL_ESTATAL', 'MEDALLERO', 'PLANTEL', 'SUBSISTEMA'],
            $nivelesGenerados
        );

        // Verificar desempate determinista en GENERAL_ESTATAL:
        // ALUMNO_1 (90 pts, 10 min) -> pos 1 (ORO)
        // ALUMNO_2 (90 pts, 20 min) -> pos 2 (PLATA)
        // ALUMNO_3 (70 pts, 15 min) -> pos 3 (BRONCE)
        $general = DB::table('vw_ranking_global_vigente')
            ->where('codigo_convocatoria', self::CONV_PROD_TEST)
            ->orderBy('posicion')
            ->get();

        $this->assertCount(3, $general);
        $this->assertSame(self::CURP_ALUMNO_1, $general[0]->participante_curp);
        $this->assertSame(self::CURP_ALUMNO_2, $general[1]->participante_curp);
        $this->assertSame(self::CURP_ALUMNO_3, $general[2]->participante_curp);

        // Ejecutar auditoría forense (7 controles FOR-01..FOR-07 = 0 anomalías, veredicto = GO)
        $corrida = DB::select('CALL sp_ejecutar_auditoria_forense(?, ?)', [self::CONV_PROD_TEST, self::CURP_DOCENTE]);
        $this->assertNotEmpty($corrida);
        $c = $corrida[0];
        $this->assertSame(0, (int) $c->for_01_duplicados);
        $this->assertSame(0, (int) $c->for_02_mismo_plantel);
        $this->assertSame(0, (int) $c->for_03_post_cierre);
        $this->assertSame(0, (int) $c->for_04_sandbox_en_prod);
        $this->assertSame(0, (int) $c->for_05_conflicto_apelacion);
        $this->assertSame(0, (int) $c->for_06_apelaciones_abiertas);
        $this->assertSame(0, (int) $c->for_07_libro_maestro);
        $this->assertSame(0, (int) $c->total_anomalias);
        $this->assertSame('GO', (string) $c->veredicto);
    }

    private function sembrarFixtures(): void
    {
        $passwordHash = Hash::make(self::PASSWORD_PLAIN);

        foreach ([self::CONV_SANDBOX => 1, self::CONV_PROD_TEST => 0] as $codigo => $esSandbox) {
            DB::table('convocatorias')->insert([
                'codigo_convocatoria' => $codigo,
                'nombre' => "Convocatoria Test {$codigo}",
                'anio' => 2027,
                'es_gratuita' => 1,
                'fecha_inicio_inscripcion' => now()->subDays(5)->toDateString(),
                'fecha_cierre_inscripcion' => now()->addDays(10)->toDateString(),
                'fecha_evento' => now()->addDays(15)->toDateString(),
                'activo' => 1,
                'permite_registro' => 0,
                'es_sandbox' => $esSandbox,
            ]);

            DB::table('ranking_reglas_convocatoria')->insert([
                'id' => (string) Str::ulid(),
                'codigo_convocatoria' => $codigo,
                'umbral_minimo_plantel' => 2,
                'peso_fase_1_pct' => 40.00,
                'peso_fase_2_pct' => 60.00,
                'bloquear_con_apelaciones' => 1,
                'created_at' => now(),
            ]);

            foreach ([$this->plantelA, $this->plantelB] as $pl) {
                DB::table('plantel_oferta_ejes')->insert([
                    'clave_plantel' => $pl,
                    'codigo_eje' => $this->codigoEje,
                    'codigo_convocatoria' => $codigo,
                ]);
            }
        }

        // Docente autor
        DB::table('personas')->insert([
            'curp' => self::CURP_DOCENTE,
            'nombre' => 'Docente',
            'primer_apellido' => 'Auditoria',
            'correo_electronico' => 'docente.audit@sandbox.itnn.edu.mx',
        ]);
        DB::table('docentes')->insert([
            'curp' => self::CURP_DOCENTE,
            'especialidad' => 'Matemáticas',
        ]);

        // Reactivos de plantelB (externos para alumnos de plantelA) y un reactivo de plantelA (debe excluirse!)
        $reactivos = [
            ['clave' => 'TAUD-R-EXT-01', 'plantel' => $this->plantelB, 'sub' => $this->subsistemaB, 'nivel' => 3],
            ['clave' => 'TAUD-R-EXT-02', 'plantel' => $this->plantelB, 'sub' => $this->subsistemaB, 'nivel' => 2],
            ['clave' => 'TAUD-R-PROPIO', 'plantel' => $this->plantelA, 'sub' => $this->subsistemaA, 'nivel' => 3],
        ];

        foreach ($reactivos as $r) {
            DB::table('reactivos')->insert([
                'clave_reactivo' => $r['clave'],
                'codigo_asignatura' => $this->codigoAsignatura,
                'curp_autor' => self::CURP_DOCENTE,
                'clave_plantel_autor' => $r['plantel'],
                'codigo_subsistema_autor' => $r['sub'],
                'planteamiento' => "Planteamiento {$r['clave']}",
                'justificacion' => 'Secreta PLT-04',
                'nivel_dificultad' => $r['nivel'],
                'codigo_tipo_pregunta' => 'OPC_UNI',
                'codigo_estado' => 'APRO',
                'requiere_evidencia' => 0,
                'fecha_aprobacion' => now(),
            ]);

            foreach (['A', 'B'] as $letra) {
                DB::table('opciones_respuesta')->insert([
                    'clave_reactivo' => $r['clave'],
                    'letra_opcion' => $letra,
                    'texto_opcion' => "Opción {$letra}",
                    'es_correcta' => $letra === 'A' ? 1 : 0,
                ]);
            }
        }

        // 3 Alumnos de prueba
        $alumnos = [
            [self::CURP_ALUMNO_1, 'audit.alumno.1@sandbox.itnn.edu.mx', $this->plantelA, 'INS-TAUD-S1', 'INS-TAUD-P1', 'EX-TAUD-01', 90.00, 10],
            [self::CURP_ALUMNO_2, 'audit.alumno.2@sandbox.itnn.edu.mx', $this->plantelA, 'INS-TAUD-S2', 'INS-TAUD-P2', 'EX-TAUD-02', 90.00, 20],
            [self::CURP_ALUMNO_3, 'audit.alumno.3@sandbox.itnn.edu.mx', $this->plantelB, 'INS-TAUD-S3', 'INS-TAUD-P3', 'EX-TAUD-03', 70.00, 15],
        ];

        foreach ($alumnos as [$curp, $correo, $plantel, $insSbox, $insProd, $folioProd, $calif, $minutos]) {
            DB::table('personas')->insert([
                'curp' => $curp,
                'nombre' => 'Alumno',
                'primer_apellido' => 'Audit',
                'correo_electronico' => $correo,
            ]);
            DB::table('alumnos')->insert([
                'curp' => $curp,
                'semestre' => 6,
                'promedio_general' => 9.00,
            ]);
            DB::table('cuentas_acceso')->insert([
                'curp' => $curp,
                'correo_acceso' => $correo,
                'metodo_autenticacion' => 'CREDENCIALES',
                'contrasena_hash' => $passwordHash,
                'codigo_rol' => 'ALUM',
                'rol_activo' => 'ALUM',
                'cuenta_confirmada' => 1,
                'activo' => 1,
            ]);
            DB::table('historial_alumnos_plantel')->insert([
                'curp' => $curp,
                'clave_plantel' => $plantel,
                'fecha_inicio' => now()->subMonth()->toDateString(),
                'codigo_estado' => 'ACT',
            ]);

            // Inscripción sandbox + 5FN elegibilidad/sede
            DB::table('inscripciones')->insert([
                'folio_inscripcion' => $insSbox,
                'curp_alumno' => $curp,
                'clave_plantel' => $plantel,
                'codigo_convocatoria' => self::CONV_SANDBOX,
                'codigo_estado' => 'CONF',
            ]);
            DB::table('inscripciones_ejes')->insert([
                'folio_inscripcion' => $insSbox,
                'codigo_eje' => $this->codigoEje,
            ]);
            DB::table('alumno_elegibilidad_eje')->insert([
                'curp' => $curp,
                'codigo_eje' => $this->codigoEje,
                'codigo_convocatoria' => self::CONV_SANDBOX,
            ]);
            DB::table('alumno_sede_registro')->insert([
                'curp' => $curp,
                'clave_plantel' => $plantel,
                'codigo_convocatoria' => self::CONV_SANDBOX,
            ]);

            // Inscripción + examen evaluado en CONV_PROD_TEST (con reactivo estrictamente externo)
            DB::table('inscripciones')->insert([
                'folio_inscripcion' => $insProd,
                'curp_alumno' => $curp,
                'clave_plantel' => $plantel,
                'codigo_convocatoria' => self::CONV_PROD_TEST,
                'codigo_estado' => 'CONF',
            ]);
            DB::table('inscripciones_ejes')->insert([
                'folio_inscripcion' => $insProd,
                'codigo_eje' => $this->codigoEje,
            ]);
            DB::table('alumno_elegibilidad_eje')->insert([
                'curp' => $curp,
                'codigo_eje' => $this->codigoEje,
                'codigo_convocatoria' => self::CONV_PROD_TEST,
            ]);
            DB::table('alumno_sede_registro')->insert([
                'curp' => $curp,
                'clave_plantel' => $plantel,
                'codigo_convocatoria' => self::CONV_PROD_TEST,
            ]);

            $inicio = now()->subMinutes($minutos + 5);
            $fin = now()->subMinutes(5);
            DB::table('examenes_hechos')->insert([
                'folio_examen' => $folioProd,
                'folio_inscripcion' => $insProd,
                'curp' => $curp,
                'clave_plantel' => $plantel,
                'codigo_eje' => $this->codigoEje,
                'codigo_convocatoria' => self::CONV_PROD_TEST,
                'fecha_programada' => $inicio,
                'fecha_inicio' => $inicio,
                'fecha_finalizacion' => null,
                'duracion_minutos' => 90,
                'total_reactivos' => 1,
                'calificacion_obtenida' => $calif,
                'codigo_estado' => 'INIC',
            ]);

            $reactivoExterno = $plantel === $this->plantelA ? 'TAUD-R-EXT-01' : 'TAUD-R-PROPIO';
            DB::table('examenes_reactivos')->insert([
                'folio_examen' => $folioProd,
                'clave_reactivo' => $reactivoExterno,
                'orden_presentacion' => 1,
                'ponderacion' => 100.00,
            ]);
            DB::table('respuestas_alumnos')->insert([
                'folio_examen' => $folioProd,
                'clave_reactivo' => $reactivoExterno,
                'letra_opcion_seleccionada' => 'A',
                'es_correcta' => 1,
                'tiempo_respuesta_segundos' => $minutos * 60,
                'fecha_registro' => $inicio->copy()->addMinutes(2),
            ]);

            DB::table('examenes_hechos')
                ->where('folio_examen', $folioProd)
                ->update([
                    'fecha_finalizacion' => $fin,
                    'codigo_estado' => 'EVAL',
                ]);
        }
    }

    private function limpiarFixtures(): void
    {
        $convs = [self::CONV_SANDBOX, self::CONV_PROD_TEST];
        $curps = [self::CURP_ALUMNO_1, self::CURP_ALUMNO_2, self::CURP_ALUMNO_3, self::CURP_DOCENTE];

        foreach ($curps as $c) {
            Cache::forget("v1:session:fp:{$c}");
        }

        DB::table('auditoria_forense_corridas')->whereIn('codigo_convocatoria', $convs)->delete();
        DB::table('ranking_snapshot_detalle')->whereIn('codigo_convocatoria', $convs)->delete();
        DB::table('ranking_snapshots')->whereIn('codigo_convocatoria', $convs)->delete();
        DB::table('evaluacion_apelaciones')->whereIn('codigo_convocatoria', $convs)->delete();
        DB::table('ranking_reglas_convocatoria')->whereIn('codigo_convocatoria', $convs)->delete();

        $folios = DB::table('examenes_hechos')->whereIn('codigo_convocatoria', $convs)->pluck('folio_examen')->all();
        if (! empty($folios)) {
            DB::table('respuestas_alumnos')->whereIn('folio_examen', $folios)->delete();
            DB::table('examenes_reactivos')->whereIn('folio_examen', $folios)->delete();
            DB::table('examenes_hechos')->whereIn('folio_examen', $folios)->delete();
        }

        $ins = DB::table('inscripciones')->whereIn('codigo_convocatoria', $convs)->pluck('folio_inscripcion')->all();
        if (! empty($ins)) {
            DB::table('inscripciones_ejes')->whereIn('folio_inscripcion', $ins)->delete();
            DB::table('inscripciones')->whereIn('folio_inscripcion', $ins)->delete();
        }

        DB::table('opciones_respuesta')->whereIn('clave_reactivo', ['TAUD-R-EXT-01', 'TAUD-R-EXT-02', 'TAUD-R-PROPIO'])->delete();
        DB::table('reactivos')->whereIn('clave_reactivo', ['TAUD-R-EXT-01', 'TAUD-R-EXT-02', 'TAUD-R-PROPIO'])->delete();

        DB::table('bitacora_auditoria_rbac')->whereIn('curp_actor', $curps)->delete();
        DB::table('alumno_elegibilidad_eje')->whereIn('codigo_convocatoria', $convs)->delete();
        DB::table('alumno_sede_registro')->whereIn('codigo_convocatoria', $convs)->delete();
        DB::table('plantel_oferta_ejes')->whereIn('codigo_convocatoria', $convs)->delete();
        DB::table('historial_alumnos_plantel')->whereIn('curp', $curps)->delete();
        DB::table('cuentas_acceso')->whereIn('curp', $curps)->delete();
        DB::table('alumnos')->whereIn('curp', $curps)->delete();
        DB::table('docentes')->whereIn('curp', $curps)->delete();
        DB::table('personas')->whereIn('curp', $curps)->delete();
        DB::table('convocatorias')->whereIn('codigo_convocatoria', $convs)->delete();
    }
}
