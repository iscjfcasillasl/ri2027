<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-126: Auditoría integral del Manifiesto Técnico de 40 Microjuegos Híbridos,
 * 5 Escenarios con vestuarios de Tekí, motores estandarizados, Modo Arcade (15 niveles),
 * Ranking normalizado 5FN, Telemetría unificada y UI CSP-safe.
 */
class Pla126ManifiestoMicrojuegosYModoArcadeTest extends TestCase
{
    /** @var list<string> */
    private array $curpsTemporales = [];

    /** @var list<string> */
    private array $sesionesTemporales = [];

    protected function tearDown(): void
    {
        foreach ($this->sesionesTemporales as $codigoSesion) {
            DB::table('perfil_evento')->where('codigo_sesion_juego', $codigoSesion)->delete();
            DB::table('perfil_features')->where('codigo_sesion_juego', $codigoSesion)->delete();
            DB::table('perfil_sesion')->where('codigo_sesion_juego', $codigoSesion)->delete();
        }

        foreach ($this->curpsTemporales as $curp) {
            DB::table('ranking_arcade_mision')->where('curp_alumno', $curp)->delete();
            DB::table('perfil_arcade_alias')->where('curp_alumno', $curp)->delete();
            DB::table('perfil_evento')
                ->whereIn('codigo_sesion_juego', function ($q) use ($curp): void {
                    $q->select('codigo_sesion_juego')->from('perfil_sesion')->where('curp_alumno', $curp);
                })
                ->delete();
            DB::table('perfil_sesion')->where('curp_alumno', $curp)->delete();
            DB::table('alumnos')->where('curp', $curp)->delete();
            DB::table('cuentas_acceso')->where('curp', $curp)->delete();
            DB::table('personas')->where('curp', $curp)->delete();
        }

        DB::statement('CALL sp_sanear_cuentas_demo()');

        parent::tearDown();
    }

    private function crearAlumnoTemporal(string $prefijo = 'P126'): User
    {
        $curp = strtoupper(substr($prefijo, 0, 4)) . '020304HNT' . str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
        $curp = substr(str_pad($curp, 18, '0'), 0, 18);
        $correo = strtolower($curp) . '@test.itnn.edu.mx';
        $this->curpsTemporales[] = $curp;

        Persona::create([
            'curp'               => $curp,
            'nombre'             => 'Aspirante',
            'primer_apellido'    => 'Arcade',
            'segundo_apellido'   => 'Pla126',
            'codigo_genero'      => 'M',
            'fecha_nacimiento'   => '2007-04-12',
            'correo_electronico' => $correo,
            'telefono'           => '3110001122',
        ]);

        $usuario = User::create([
            'curp'              => $curp,
            'correo_acceso'     => $correo,
            'contrasena_hash'   => Hash::make('ClaveArcade#126'),
            'codigo_rol'        => 'ALUM',
            'activo'            => true,
            'cuenta_confirmada' => true,
        ]);

        Alumno::create([
            'curp'               => $curp,
            'numero_control_ems' => '2301' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
            'semestre'           => 4,
            'promedio_general'   => 9.25,
        ]);

        return $usuario->fresh();
    }

    public function test_catalogo_tiene_40_microjuegos_8_por_nivel_e_hibridos_maximo_2_mecanicas(): void
    {
        $totalBase = DB::table('cat_microjuegos_mision')->count();
        $this->assertSame(40, $totalBase, 'cat_microjuegos_mision debe sembrar exactamente 40 microjuegos.');

        $vista = DB::table('vw_mision_catalogo_microjuegos')->orderBy('numero_catalogo')->get();
        $this->assertCount(40, $vista, 'vw_mision_catalogo_microjuegos debe exponer exactamente 40 microjuegos activos.');

        // Numeración continua 1..40 y 8 por nivel N1..N5
        $this->assertSame(range(1, 40), $vista->pluck('numero_catalogo')->map(fn ($n) => (int) $n)->all());
        $porNivel = $vista->groupBy('codigo_nivel');
        foreach (['N1', 'N2', 'N3', 'N4', 'N5'] as $nivel) {
            $this->assertTrue($porNivel->has($nivel), "Debe existir el nivel {$nivel} en el catálogo.");
            $this->assertCount(8, $porNivel->get($nivel), "El nivel {$nivel} debe tener exactamente 8 microjuegos.");
        }

        $motoresPermitidos = ['GRID_ENGINE', 'CARD_ENGINE', 'GRAPH_ENGINE', 'NARRATIVE_ENGINE', 'HYBRID_ENGINE'];
        $hibridos = 0;

        foreach ($vista as $mj) {
            $this->assertContains((string) $mj->tipo_motor, $motoresPermitidos);
            $this->assertSame(15, (int) $mj->nivel_maximo, "{$mj->codigo_microjuego} debe tener escala máxima 15.");
            $this->assertNotEmpty(trim((string) $mj->mecanica_primaria));

            if ((int) $mj->es_hibrido === 1) {
                $hibridos++;
                $this->assertSame('HYBRID_ENGINE', (string) $mj->tipo_motor, "{$mj->codigo_microjuego} híbrido debe usar HYBRID_ENGINE.");
                $this->assertNotEmpty(trim((string) ($mj->mecanica_secundaria ?? '')), "{$mj->codigo_microjuego} híbrido debe declarar su 2ª mecánica.");
            }
        }

        $this->assertGreaterThanOrEqual(15, $hibridos, 'El catálogo debe incluir los microjuegos híbridos de 2 mecánicas.');
        $this->assertSame('MJ01_BLITZ_DOKU', (string) $vista->first()->codigo_microjuego);
        $this->assertSame('MJ40_SUPERVIVENCIA', (string) $vista->last()->codigo_microjuego);
    }

    public function test_tablas_arcade_cumplen_5fn_sin_autoincrement_enum_ni_json_y_nombres_en_espanol(): void
    {
        $tablasEsperadas = [
            'cat_microjuegos_mision' => ['codigo_microjuego'],
            'perfil_arcade_alias'    => ['curp_alumno'],
            'ranking_arcade_mision'  => ['codigo_registro_ranking'],
        ];

        $palabrasProhibidasIngles = ['user_id', 'game_id', 'score', 'created_at', 'updated_at', 'level', 'player_alias'];

        foreach ($tablasEsperadas as $tabla => $pkEsperada) {
            $this->assertTrue(Schema::hasTable($tabla), "La tabla {$tabla} debe existir.");

            $pk = DB::select(
                "SELECT COLUMN_NAME FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = 'PRIMARY'
                 ORDER BY SEQ_IN_INDEX",
                [$tabla]
            );
            $this->assertSame(
                $pkEsperada,
                array_map(static fn (object $c): string => (string) $c->COLUMN_NAME, $pk),
                "La PK natural de {$tabla} no coincide."
            );

            $columnas = DB::select(
                'SELECT COLUMN_NAME, DATA_TYPE, EXTRA FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$tabla]
            );
            $this->assertNotEmpty($columnas);

            foreach ($columnas as $col) {
                $nombreCol = strtolower((string) $col->COLUMN_NAME);
                $tipo = strtolower((string) $col->DATA_TYPE);
                $extra = strtolower((string) $col->EXTRA);

                $this->assertStringNotContainsString('auto_increment', $extra, "{$tabla}.{$nombreCol} no puede ser AUTO_INCREMENT.");
                $this->assertStringNotContainsString('enum', $tipo, "{$tabla}.{$nombreCol} no puede usar ENUM.");
                $this->assertStringNotContainsString('json', $tipo, "{$tabla}.{$nombreCol} no puede usar JSON relacional.");
                $this->assertNotContains($nombreCol, $palabrasProhibidasIngles, "Columna {$tabla}.{$nombreCol} debe mantenerse en español.");
            }
        }

        // Verificar que no existe tercera mecánica ni columna JSON oculta en cat_microjuegos_mision
        $colsCatalogo = Schema::getColumnListing('cat_microjuegos_mision');
        $this->assertContains('mecanica_primaria', $colsCatalogo);
        $this->assertContains('mecanica_secundaria', $colsCatalogo);
        $this->assertNotContains('mecanica_terciaria', $colsCatalogo);

        // Vistas SP-Only operativas
        DB::select('SELECT * FROM vw_mision_catalogo_microjuegos LIMIT 0');
        DB::select('SELECT * FROM vw_mision_perfil_arcade_alias LIMIT 0');
        DB::select('SELECT * FROM vw_mision_ranking_arcade LIMIT 0');
        $this->addToAssertionCount(3);
    }

    public function test_endpoints_arcade_alias_409_registro_nivel_15_desempate_privacidad_y_telemetria(): void
    {
        // 1. Seguridad: anónimo rechazado con 401
        $this->getJson('/api/mision-instinto/microjuegos')->assertStatus(401);
        $this->getJson('/api/mision-instinto/arcade/ranking')->assertStatus(401);
        $this->postJson('/api/mision-instinto/arcade/alias', ['alias' => 'Anonimo1'])->assertStatus(401);
        $this->postJson('/api/mision-instinto/arcade/registrar', ['codigo_microjuego' => 'MJ01_BLITZ_DOKU'])->assertStatus(401);
        $this->postJson('/api/telemetria', ['accion' => 'CLIC'])->assertStatus(401);
        $this->postJson('/api/mision-instinto/telemetria', ['accion' => 'CLIC'])->assertStatus(401);

        $alumA = $this->crearAlumnoTemporal('A126');
        $alumB = $this->crearAlumnoTemporal('B126');
        $alumC = $this->crearAlumnoTemporal('C126');
        $alumD = $this->crearAlumnoTemporal('D126');

        // 2. Catálogo con filtros
        $this->actingAs($alumA, 'web');
        $resCat = $this->getJson('/api/mision-instinto/microjuegos');
        $resCat->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 40)
            ->assertJsonPath('niveles_max', 15);

        $resN4Hib = $this->getJson('/api/mision-instinto/microjuegos?nivel=N4&solo_hibridos=1');
        $resN4Hib->assertOk()->assertJsonPath('success', true);
        $listaN4Hib = $resN4Hib->json('microjuegos', []);
        $this->assertNotEmpty($listaN4Hib);
        foreach ($listaN4Hib as $item) {
            $this->assertSame('N4', $item['codigo_nivel']);
            $this->assertSame(1, (int) $item['es_hibrido']);
        }

        // 3. Configurar alias único y rechazo 409 por duplicado (case-insensitive)
        $aliasUnico = 'TekiOro_' . random_int(100, 999);
        $resAliasA = $this->postJson('/api/mision-instinto/arcade/alias', [
            'alias'         => $aliasUnico,
            'codigo_avatar' => 'TEKI_AR',
            'opt_in_activo' => true,
        ]);
        $resAliasA->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('perfil_arcade.alias_jugador', $aliasUnico)
            ->assertJsonPath('perfil_arcade.codigo_avatar', 'TEKI_AR');

        // Validación de longitud < 3 -> 422
        $this->postJson('/api/mision-instinto/arcade/alias', ['alias' => 'AB'])
            ->assertStatus(422);

        // Alumno B intenta el mismo alias en minúsculas -> 409 Conflict
        $this->actingAs($alumB, 'web');
        $resDup = $this->postJson('/api/mision-instinto/arcade/alias', [
            'alias'         => strtolower($aliasUnico),
            'codigo_avatar' => 'TEKI_LAB',
        ]);
        $resDup->assertStatus(409)->assertJsonPath('success', false);

        $aliasB = 'IguanaBeta_' . random_int(100, 999);
        $this->postJson('/api/mision-instinto/arcade/alias', ['alias' => $aliasB, 'codigo_avatar' => 'TEKI_TALLER'])->assertOk();

        $this->actingAs($alumC, 'web');
        $aliasC = 'IguanaGamma_' . random_int(100, 999);
        $this->postJson('/api/mision-instinto/arcade/alias', ['alias' => $aliasC, 'codigo_avatar' => 'TEKI_MEDIADOR'])->assertOk();

        $this->actingAs($alumD, 'web');
        $aliasD = 'IguanaDelta_' . random_int(100, 999);
        $this->postJson('/api/mision-instinto/arcade/alias', ['alias' => $aliasD, 'codigo_avatar' => 'TEKI_CRISIS'])->assertOk();

        // 4. Registro hasta nivel 15 y desempate Nivel DESC -> Tiempo ASC -> Precisión DESC
        // A: Nivel 15, Tiempo 24500, Precisión 98.50 (1°)
        $this->actingAs($alumA, 'web');
        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego'    => 'MJ01_BLITZ_DOKU',
            'nivel_alcanzado'      => 15,
            'tiempo_total_ms'      => 24500,
            'errores_cometidos'    => 1,
            'precision_porcentaje' => 98.5,
            'cambio_mecanica_ms'   => 620,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('registro.nivel_alcanzado', 15)
            ->assertJsonPath('registro.cambio_mecanica_ms', 620);

        // Intento peor del mismo Alumno A NO sobreescribe su récord
        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego'    => 'MJ01_BLITZ_DOKU',
            'nivel_alcanzado'      => 12,
            'tiempo_total_ms'      => 18000,
            'errores_cometidos'    => 2,
            'precision_porcentaje' => 90.0,
        ])->assertOk()
            ->assertJsonPath('registro.nivel_alcanzado', 15)
            ->assertJsonPath('registro.tiempo_total_ms', 24500);

        // Validaciones de límite (>15 -> 422, microjuego inexistente -> 404)
        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego' => 'MJ01_BLITZ_DOKU',
            'nivel_alcanzado'   => 16,
            'tiempo_total_ms'   => 1000,
        ])->assertStatus(422);

        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego' => 'MJ99_INEXISTENTE',
            'nivel_alcanzado'   => 5,
            'tiempo_total_ms'   => 1000,
        ])->assertStatus(404);

        // C: Nivel 12, Tiempo 19000, Precisión 99.00 (2° por mayor precisión ante mismo nivel y tiempo que D)
        $this->actingAs($alumC, 'web');
        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego'    => 'MJ01_BLITZ_DOKU',
            'nivel_alcanzado'      => 12,
            'tiempo_total_ms'      => 19000,
            'errores_cometidos'    => 0,
            'precision_porcentaje' => 99.0,
            'cambio_mecanica_ms'   => 510,
        ])->assertOk();

        // D: Nivel 12, Tiempo 19000, Precisión 91.00 (3°)
        $this->actingAs($alumD, 'web');
        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego'    => 'MJ01_BLITZ_DOKU',
            'nivel_alcanzado'      => 12,
            'tiempo_total_ms'      => 19000,
            'errores_cometidos'    => 2,
            'precision_porcentaje' => 91.0,
            'cambio_mecanica_ms'   => 700,
        ])->assertOk();

        // B: Nivel 12, Tiempo 28000, Precisión 100.00 (4° por mayor tiempo pese a 100% precisión)
        $this->actingAs($alumB, 'web');
        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego'    => 'MJ01_BLITZ_DOKU',
            'nivel_alcanzado'      => 12,
            'tiempo_total_ms'      => 28000,
            'errores_cometidos'    => 0,
            'precision_porcentaje' => 100.0,
            'cambio_mecanica_ms'   => 480,
        ])->assertOk();

        // 5. Verificar orden estricto de desempate y cero fuga de CURP
        $this->actingAs($alumA, 'web');
        $resRank = $this->getJson('/api/mision-instinto/arcade/ranking?codigo_microjuego=MJ01_BLITZ_DOKU&codigo_nivel=N1');
        $resRank->assertOk()->assertJsonPath('success', true);

        $topMicro = $resRank->json('top_microjuego', []);
        $aliasesEnOrden = array_values(array_intersect(
            array_column($topMicro, 'alias_jugador'),
            [$aliasUnico, $aliasC, $aliasD, $aliasB]
        ));
        $this->assertSame(
            [$aliasUnico, $aliasC, $aliasD, $aliasB],
            $aliasesEnOrden,
            'El desempate debe respetar estrictamente Nivel DESC -> Tiempo ASC -> Precisión DESC.'
        );

        foreach (['top_microjuego', 'top_nivel', 'ranking_global'] as $listaKey) {
            $lista = $resRank->json($listaKey, []);
            $this->assertNotEmpty($lista);
            foreach ($lista as $fila) {
                $this->assertArrayNotHasKey('curp_alumno', $fila, "No debe exponerse curp_alumno en {$listaKey}.");
                $this->assertArrayNotHasKey('curp', $fila, "No debe exponerse curp en {$listaKey}.");
                $this->assertArrayHasKey('es_propio', $fila);
            }
            $serializado = json_encode($lista, JSON_UNESCAPED_UNICODE) ?: '';
            $this->assertStringNotContainsString($alumA->curp, $serializado);
            $this->assertStringNotContainsString($alumB->curp, $serializado);
            $this->assertStringNotContainsString($alumC->curp, $serializado);
            $this->assertStringNotContainsString($alumD->curp, $serializado);
        }

        // 6. Telemetría unificada (/api/telemetria y /api/mision-instinto/telemetria) -> perfil_evento
        // Sin sesión previa -> 422 claro
        $this->postJson('/api/telemetria', [
            'microjuego_id' => 'MJ01_BLITZ_DOKU',
            'accion'        => 'CLIC',
            'nivel_actual'  => 1,
        ])->assertStatus(422);

        $resIni = $this->postJson('/api/mision-instinto/iniciar', ['curp' => $alumA->curp]);
        $resIni->assertOk();
        $codigoSesion = (string) $resIni->json('codigo_sesion');
        $this->sesionesTemporales[] = $codigoSesion;

        $this->postJson('/api/telemetria', [
            'codigo_sesion'      => $codigoSesion,
            'microjuego_id'      => 'MJ01_BLITZ_DOKU',
            'accion'             => 'CAMBIO_MECANICA',
            'nivel_actual'       => 4,
            'tiempo_delta_ms'    => 850,
            'cambio_mecanica_ms' => 640,
            'dato'               => 'Doku->Blitz',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('eventos_registrados', 1);

        $this->postJson('/api/mision-instinto/telemetria', [
            'codigo_sesion' => $codigoSesion,
            'eventos'       => [
                [
                    'microjuego_id'   => 'MJ01_BLITZ_DOKU',
                    'accion'          => 'GLITCH',
                    'nivel_actual'    => 4,
                    'tiempo_delta_ms' => 420,
                    'dato'            => 'GLITCH_LVL_4',
                ],
                [
                    'microjuego_id'   => 'MJ01_BLITZ_DOKU',
                    'accion'          => 'ACIERTO',
                    'nivel_actual'    => 4,
                    'tiempo_delta_ms' => 1200,
                    'dato'            => 'ARCADE_WIN_LVL_4',
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('eventos_registrados', 2);

        $eventosDb = DB::table('perfil_evento')->where('codigo_sesion_juego', $codigoSesion)->get();
        $this->assertCount(3, $eventosDb);
        $payloadConcat = $eventosDb->pluck('payload_dato')->implode(' | ');
        $this->assertStringContainsString('mj=MJ01_BLITZ_DOKU', $payloadConcat);
        $this->assertStringContainsString('acc=CAMBIO_MECANICA', $payloadConcat);
        $this->assertStringContainsString('cmb=640', $payloadConcat);
    }

    public function test_sp_sanear_cuentas_demo_purga_ranking_y_alias_demo_conservando_reales(): void
    {
        $real = $this->crearAlumnoTemporal('R126');
        $demo = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $this->actingAs($real, 'web');
        $aliasReal = 'RealPlayer_' . random_int(100, 999);
        $this->postJson('/api/mision-instinto/arcade/alias', [
            'alias'         => $aliasReal,
            'codigo_avatar' => 'TEKI_LAB',
        ])->assertOk();
        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego'    => 'MJ02_CODE_SIMON',
            'nivel_alcanzado'      => 7,
            'tiempo_total_ms'      => 15400,
            'precision_porcentaje' => 95.0,
        ])->assertOk();

        $this->actingAs($demo, 'web');
        $this->postJson('/api/mision-instinto/arcade/alias', [
            'alias'         => 'DemoArcade_' . random_int(100, 999),
            'codigo_avatar' => 'TEKI_AR',
        ])->assertOk();
        $this->postJson('/api/mision-instinto/arcade/registrar', [
            'codigo_microjuego'    => 'MJ02_CODE_SIMON',
            'nivel_alcanzado'      => 11,
            'tiempo_total_ms'      => 11200,
            'precision_porcentaje' => 99.0,
        ])->assertOk();

        // También verificar telemetría unificada en cuenta DEMO
        $resIniDemo = $this->postJson('/api/mision-instinto/iniciar', ['curp' => $demo->curp])->assertOk();
        $sesDemo = (string) $resIniDemo->json('codigo_sesion');
        $this->sesionesTemporales[] = $sesDemo;

        $this->postJson('/api/telemetria', [
            'codigo_sesion' => $sesDemo,
            'microjuego_id' => 'MJ02_CODE_SIMON',
            'accion'        => 'START_GAME',
            'nivel_actual'  => 1,
        ])->assertOk();

        $this->assertGreaterThan(0, DB::table('perfil_arcade_alias')->where('curp_alumno', 'like', 'DEMO%')->count());
        $this->assertGreaterThan(0, DB::table('ranking_arcade_mision')->where('curp_alumno', 'like', 'DEMO%')->count());

        DB::statement('CALL sp_sanear_cuentas_demo()');

        $this->assertSame(0, DB::table('perfil_arcade_alias')->where('curp_alumno', 'like', 'DEMO%')->count());
        $this->assertSame(0, DB::table('ranking_arcade_mision')->where('curp_alumno', 'like', 'DEMO%')->count());
        $this->assertSame(1, DB::table('perfil_arcade_alias')->where('curp_alumno', $real->curp)->count());
        $this->assertSame(1, DB::table('ranking_arcade_mision')->where('curp_alumno', $real->curp)->count());
    }

    public function test_engine_js_integra_40_microjuegos_5_escenarios_motores_rejugabilidad_15_niveles_e_invariantes(): void
    {
        $enginePath = public_path('js/mision-instinto/engine.js');
        $this->assertFileExists($enginePath);
        $this->assertLessThan(3 * 1024 * 1024, filesize($enginePath), 'engine.js debe permanecer por debajo de 3 MB.');

        $engine = (string) file_get_contents($enginePath);

        // Nuevas estructuras PLA-126
        foreach ([
            'MICROGAME_CATALOG',
            'ESCENARIOS_VISUALES',
            'UNIVERSAL_ENGINES',
            'GRID_ENGINE',
            'CARD_ENGINE',
            'GRAPH_ENGINE',
            'NARRATIVE_ENGINE',
            'HYBRID_ENGINE',
            'TEKI_AR',
            'TEKI_TALLER',
            'TEKI_MEDIADOR',
            'TEKI_LAB',
            'TEKI_CRISIS',
            'drawTekiVestuarioOverlay',
            'drawTekiCardEmblem',
            'jugadosEnSesion',
            'seleccionarVarianteMicrojuego',
            'manejarFalloMicrojuego',
            'ARCADE_PLAY',
            'iniciarMicrojuegoArcade',
            'arcadeSession',
            'cambioMecanicaMs',
            'glitchActivado',
            '/api/telemetria',
            '/api/mision-instinto/arcade/registrar',
        ] as $simbolo) {
            $this->assertStringContainsString($simbolo, $engine, "engine.js debe contener {$simbolo}.");
        }

        // Exactamente los 40 códigos de catálogo en MICROGAME_CATALOG
        $codigosCatalogo = DB::table('vw_mision_catalogo_microjuegos')->pluck('codigo_microjuego')->all();
        $this->assertCount(40, $codigosCatalogo);
        foreach ($codigosCatalogo as $codigo) {
            $this->assertStringContainsString((string) $codigo, $engine, "engine.js debe incluir {$codigo} en MICROGAME_CATALOG.");
        }

        // Invariantes obligatorias de Pla123, Pla116 y Pla113
        foreach ([
            'N1', 'N2', 'N3', 'N4', 'N5',
            'SoundFX', 'AudioContext', 'MisionInstintoEngine',
            'DIALOG_SAFE_ZONE', 'minXPct: 0.28', 'maxXPct: 0.94', 'minYPct: 0.18', 'maxYPct: 0.85', 'clampDialogBox',
            '/api/mision-instinto/eventos-lote', 'CAFETERIA',
            'La Cría', 'El Escamoso', 'La Cresta de Fuego', 'El Dragón de la Selva', 'La Iguana Alfa',
            'img.naturalWidth > 0', 'CREAR_SCORES_NEUTRALES', 'ESCENARIOS_INICIALES', 'SECTORES_PROFESIONALES',
            'getDiffFactor()', 'this.abrirPaseEnDashboard()',
            'N1_MICRO1', 'N1_MICRO2', 'N2_MICRO1', 'N2_MICRO2', 'N3_MICRO1', 'N3_MICRO2', 'N4_MICRO1', 'N4_MICRO2', 'N5_MICRO1', 'N5_MICRO2',
            'MAPA_CANONICO_MACRO_AREA', 'R4_ECOSISTEMA_VIVO', 'registrarCleanup',
        ] as $invariante) {
            $this->assertStringContainsString($invariante, $engine, "Se rompió el invariante {$invariante} en engine.js.");
        }

        // Cero cadenas prohibidas en engine.js
        foreach ([
            'AREA_INTERNAL_CAR',
            'R4_CAMPUS_ITNN',
            'R-PROV-',
            'R-FRACASO-',
            'LGPDPPSO',
            'Macro-Área:',
            'Rasgo:',
            'revela tu instinto dominante',
            'RADAR 15 MACRO-ÁREAS',
            'OFERTA EDUCATIVA ITNN RECOMENDADA',
            'PERFIL STEALTH',
            'window.open(this.paseUrl',
        ] as $prohibido) {
            $this->assertStringNotContainsString($prohibido, $engine, "Cadena prohibida [{$prohibido}] detectada en engine.js.");
        }
        $this->assertSame(
            0,
            preg_match('/\b(ITIC|IGEM|IDCO)\b/', $engine),
            'engine.js no debe contener siglas de carreras ITIC/IGEM/IDCO fuera de nombres de archivo webp.'
        );
    }

    public function test_vista_mision_instinto_contiene_modal_arcade_y_ranking_csp_safe_sin_xss(): void
    {
        $bladePath = resource_path('views/dashboard/modulos/seccion_mision_instinto.blade.php');
        $blade = (string) file_get_contents($bladePath);

        $this->assertStringContainsString('data-mi-action="abrir-arcade"', $blade);
        $this->assertStringContainsString('id="modalArcadeRanking"', $blade);
        $this->assertStringContainsString('id="arcadeAliasInput"', $blade);
        $this->assertStringContainsString('id="arcadeAvatarSelect"', $blade);
        $this->assertStringContainsString('data-mi-action="guardar-alias-arcade"', $blade);
        $this->assertStringContainsString('data-arcade-tab="catalogo"', $blade);
        $this->assertStringContainsString('data-arcade-tab="ranking"', $blade);
        $this->assertStringContainsString('data-ranking-subtab="microjuego"', $blade);
        $this->assertStringContainsString('data-ranking-subtab="nivel"', $blade);
        $this->assertStringContainsString('data-ranking-subtab="global"', $blade);
        $this->assertStringContainsString('iniciarMicrojuegoArcade', $blade);
        $this->assertStringContainsString('document.createElement', $blade);
        $this->assertStringContainsString('textContent', $blade);

        // Seguridad CSP y XSS: cero onclick inline y cero .innerHTML
        $this->assertSame(0, preg_match('/\bonclick\s*=/i', $blade), 'seccion_mision_instinto.blade.php no debe usar onclick inline (CSP).');
        $this->assertStringNotContainsString('.innerHTML', $blade, 'seccion_mision_instinto.blade.php no debe usar .innerHTML para evitar XSS.');
        $this->assertStringNotContainsString('LGPDPPSO', $blade);

        // Renderizado real autenticado
        $alumno = $this->crearAlumnoTemporal('V126');
        $html = $this->actingAs($alumno, 'web')
            ->get('/estudiante/mision-instinto')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Modo Arcade y Ranking', $html);
        $this->assertStringContainsString('modalArcadeRanking', $html);
        $this->assertStringContainsString('Top por Microjuego', $html);
        $this->assertStringContainsString('Ranking Global', $html);
    }
}
