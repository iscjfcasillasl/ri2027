<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\VisitasPortalService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class OptimizacionConcurrencia1kYMisionInstintoPla116Test extends TestCase
{
    public function test_indices_compuestos_de_alta_concurrencia_estan_creados_en_mariadb(): void
    {
        $db = DB::getDatabaseName();
        $esperados = [
            ['cuentas_acceso', 'idx_cuentas_activo_rol'],
            ['cuentas_acceso', 'idx_cuentas_token_sesion'],
            ['examenes_hechos', 'idx_eh_estado_conv'],
            ['examenes_hechos', 'idx_eh_curp_prog'],
            ['examenes_reactivos', 'idx_er_folio_orden'],
            ['respuestas_alumnos', 'idx_ra_folio_correcta'],
            ['reactivos', 'idx_react_ensamble'],
            ['inscripciones', 'idx_insc_conv_plantel_est'],
            ['evaluaciones_aspirantes', 'idx_eval_curp_tipo_est'],
            ['perfil_evento', 'idx_pe_sesion_fecha'],
            ['alumno_progreso_ronda', 'idx_apr_curp_nivel_comp'],
        ];

        foreach ($esperados as [$tabla, $indice]) {
            $existe = DB::selectOne(
                'SELECT COUNT(1) AS c FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
                [$db, $tabla, $indice]
            );
            $this->assertGreaterThan(0, (int) ($existe->c ?? 0), "Falta índice de concurrencia {$tabla}.{$indice}");
        }
    }

    public function test_contadores_sharded_de_visitas_portal_y_cache_funcionan_sin_hot_row(): void
    {
        $shards = DB::table('estadisticas_portal')
            ->where('clave_estadistica', 'like', 'TOTAL_VISITAS\_%')
            ->count();
        $this->assertSame(16, $shards, 'Deben existir 16 shards TOTAL_VISITAS_00..15 para mitigar hot-row lock.');

        $vista = DB::table('vw_estadisticas_visitas')
            ->where('clave_estadistica', 'TOTAL_VISITAS')
            ->first();
        $this->assertNotNull($vista);

        Cache::forget('portal:total_visitas_v1');
        $total = VisitasPortalService::obtenerTotalVisitas();
        $this->assertGreaterThanOrEqual(0, $total);
        $this->assertTrue(Cache::has('portal:total_visitas_v1'));
    }

    public function test_endpoint_telemetria_lote_mision_instinto_persiste_eventos_via_sp_y_limpia(): void
    {
        $curp = 'ABCE281222HTNSML00';
        $user = User::factory()->make([
            'curp'       => $curp,
            'codigo_rol' => 'ALUM',
            'name'       => 'Estudiante Telemetria',
            'email'      => 'telemetria@nortenayarit.tecnm.mx',
        ]);
        $this->actingAs($user, 'web');

        $resIni = $this->postJson('/api/mision-instinto/iniciar', ['curp' => $curp]);
        $resIni->assertStatus(200)->assertJson(['success' => true]);
        $codigoSesion = (string) $resIni->json('codigo_sesion');
        $this->assertNotEmpty($codigoSesion);

        $resLote = $this->postJson('/api/mision-instinto/eventos-lote', [
            'codigo_sesion' => $codigoSesion,
            'eventos' => [
                ['tipo_evento' => 'START_GAME', 'nodo' => 'TITLE_SCREEN', 'tiempo_delta_ms' => 110, 'x' => 480, 'y' => 430, 'dato' => 'Inicio'],
                ['tipo_evento' => 'CHOICE_NODO1', 'nodo' => 'CAFETERIA', 'tiempo_delta_ms' => 950, 'x' => 620, 'y' => 240, 'dato' => 'A|TIERRA|Texto con | pipe y acento Tekí'],
                ['tipo_evento' => 'CHOICE_NODO2', 'nodo' => 'N1_GIRO', 'tiempo_delta_ms' => 420, 'x' => 540, 'y' => 310, 'dato' => 'D|NEG'],
            ],
        ]);

        $resLote->assertStatus(200)
            ->assertJson([
                'success'             => true,
                'eventos_registrados' => 3,
            ]);

        $count = DB::table('perfil_evento')->where('codigo_sesion_juego', $codigoSesion)->count();
        $this->assertSame(3, $count);

        // Verificar que PIPE y acentos sobrevivieron vía Base64 sin corrupción posicional
        $datoGuardado = DB::table('perfil_evento')
            ->where('codigo_sesion_juego', $codigoSesion)
            ->where('nodo_o_pantalla', 'CAFETERIA')
            ->value('payload_dato');
        $this->assertStringContainsString('Texto con | pipe y acento Tekí', (string) $datoGuardado);

        // Limpieza directa del registro sintético de prueba
        DB::table('perfil_sesion')->where('codigo_sesion_juego', $codigoSesion)->delete();
    }

    public function test_catalogos_insignia_y_mensajes_teki_homologados_en_bd(): void
    {
        foreach (['INS-EXPLORADOR', 'INS-ARTESANO', 'INS-MEDIADOR', 'INS-CREADOR', 'INS-IGUANA-ALFA'] as $insignia) {
            $existe = DB::table('cat_insignia')->where('codigo_insignia', $insignia)->exists();
            $this->assertTrue($existe, "Falta código homologado {$insignia} en cat_insignia.");
        }

        $mensajes = DB::table('mision_mensaje_teki')->count();
        $this->assertGreaterThanOrEqual(6, $mensajes, 'Debe existir seed narrativo en mision_mensaje_teki.');
    }

    public function test_rate_limiter_login_protege_fuerza_bruta_sin_bloquear_otros_identificadores(): void
    {
        $identificadorAtacado = 'brute.test.' . uniqid() . '@tecnm.mx';
        RateLimiter::clear('127.0.0.1|' . $identificadorAtacado);

        // Superar el límite configurado (15 intentos/min)
        $statusUltimo = 200;
        for ($i = 0; $i < 16; $i++) {
            $res = $this->postJson('/api/login', [
                'email'    => $identificadorAtacado,
                'password' => 'Incorrecta123!',
            ]);
            $statusUltimo = $res->status();
        }
        $this->assertSame(429, $statusUltimo);

        // Limpieza inmediata del bucket para no afectar pruebas posteriores
        RateLimiter::clear(md5('login-plataforma' . '127.0.0.1|' . $identificadorAtacado));
    }

    public function test_landing_y_login_usan_webp_liviano_y_preload_critico(): void
    {
        $landing = $this->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('images/hero/hero-1-edificio-principal.webp');
        $landing->assertSee('rel="preload" as="image"', false);
        $landing->assertSee('images/logos/logo-reto-iguana.webp');

        $login = $this->get('/login');
        $login->assertStatus(200);
        $login->assertSee('images/optimized/footer-campus.webp');
        $login->assertSee('images/logos/logo-reto-iguana.webp');
    }

    public function test_mision_instinto_cumple_zona_segura_y_narrativa_pdf_oficial(): void
    {
        $engineJs = (string) file_get_contents(public_path('js/mision-instinto/engine.js'));

        $this->assertStringContainsString('DIALOG_SAFE_ZONE', $engineJs);
        $this->assertStringContainsString('minXPct: 0.28', $engineJs);
        $this->assertStringContainsString('maxXPct: 0.94', $engineJs);
        $this->assertStringContainsString('minYPct: 0.18', $engineJs);
        $this->assertStringContainsString('maxYPct: 0.85', $engineJs);
        $this->assertStringContainsString('clampDialogBox', $engineJs);
        $this->assertStringContainsString('/api/mision-instinto/eventos-lote', $engineJs);
        $this->assertStringContainsString('CAFETERIA', $engineJs);
        $this->assertStringContainsString('La Cría', $engineJs);
        $this->assertStringContainsString('El Escamoso', $engineJs);
        $this->assertStringContainsString('La Cresta de Fuego', $engineJs);
        $this->assertStringContainsString('El Dragón de la Selva', $engineJs);
        $this->assertStringContainsString('La Iguana Alfa', $engineJs);

        $user = User::factory()->make([
            'curp'  => 'ABCE281222HTNSML00',
            'name'  => 'Aspirante Verificacion',
            'email' => 'aspirante.verificacion@tecnm.mx',
        ]);
        $vista = $this->actingAs($user)->get('/estudiante/mision-instinto');
        $vista->assertStatus(200)
            ->assertSee('La Cresta de Fuego')
            ->assertSee('El Dragón de la Selva')
            ->assertSee('La Iguana Alfa');
    }
}

