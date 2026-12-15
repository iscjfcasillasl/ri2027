<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditoriaPerfilUsuario;
use App\Models\CatEstiloAvatar;
use App\Models\CatModoTema;
use App\Models\Persona;
use App\Models\PreferenciaUsuario;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SidebarColapsableModoOscuroYAvatarTest extends TestCase
{
    /**
     * Test 1: Verificación de estructura DDL 5NF sin ENUMs y con clave natural CURP.
     */
    public function test_tablas_preferencias_catalogos_y_vistas_cumplen_reglas_5nf(): void
    {
        // 1.1 Catálogo de Modos de Tema
        $this->assertTrue(Schema::hasTable('cat_modos_tema'));
        $modos = CatModoTema::pluck('codigo_modo_tema')->toArray();
        $this->assertContains('light', $modos);
        $this->assertContains('dark', $modos);
        $this->assertContains('system', $modos);

        // 1.2 Catálogo de Estilos de Avatar
        $this->assertTrue(Schema::hasTable('cat_estilos_avatar'));
        $estilos = CatEstiloAvatar::pluck('codigo_estilo_avatar')->toArray();
        $this->assertContains('auto', $estilos);
        $this->assertContains('genero', $estilos);
        $this->assertContains('iniciales', $estilos);
        $this->assertContains('imagen', $estilos);

        // 1.3 Tabla Preferencias Usuario (Clave natural curp, CERO id autoincremental)
        $this->assertTrue(Schema::hasTable('preferencias_usuario'));
        $this->assertTrue(Schema::hasColumn('preferencias_usuario', 'curp'));
        $this->assertTrue(Schema::hasColumn('preferencias_usuario', 'codigo_modo_tema'));
        $this->assertTrue(Schema::hasColumn('preferencias_usuario', 'sidebar_colapsado'));
        $this->assertTrue(Schema::hasColumn('preferencias_usuario', 'codigo_estilo_avatar'));
        $this->assertTrue(Schema::hasColumn('preferencias_usuario', 'ultimo_modulo'));
        $this->assertFalse(Schema::hasColumn('preferencias_usuario', 'id'), 'Prohibido usar clave id autoincremental');

        // 1.4 Auditoría de Perfil (Con UUID, sin autoincremental)
        $this->assertTrue(Schema::hasTable('auditoria_perfil_usuario'));
        $this->assertTrue(Schema::hasColumn('auditoria_perfil_usuario', 'id_auditoria'));
        $this->assertFalse(Schema::hasColumn('auditoria_perfil_usuario', 'id'), 'Prohibido usar id autoincremental en auditoría');

        // 1.5 Vistas SQL
        $dbName = DB::getDatabaseName();
        $this->assertNotNull(DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_{$dbName} = 'user_preferences'"));
        $this->assertNotNull(DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_{$dbName} = 'vw_preferencias_usuario_detalle'"));

        // 1.6 PLA-059 · Fase 1 5FN: listas atómicas, catálogos y versionado.
        $this->assertFalse(Schema::hasColumn('preferencias_usuario', 'secciones_abiertas'), 'La lista CSV de secciones debe haberse migrado a usuario_secciones_estado.');
        $this->assertFalse(Schema::hasColumn('tracks_convocatoria', 'disciplinas'), 'La lista CSV de disciplinas debe haberse migrado a track_disciplinas.');
        $this->assertTrue(Schema::hasTable('esquema_versiones'));
        $this->assertTrue(Schema::hasTable('cat_modulos'));
        $this->assertTrue(Schema::hasTable('usuario_secciones_estado'));
        $this->assertTrue(Schema::hasTable('cat_disciplinas'));
        $this->assertTrue(Schema::hasTable('track_disciplinas'));
        $this->assertGreaterThanOrEqual(50, DB::table('cat_modulos')->count(), 'El catálogo de módulos debe cubrir todos los módulos válidos.');
        $this->assertGreaterThan(0, DB::table('cat_disciplinas')->count(), 'El catálogo de disciplinas debe tener el backfill de los tracks.');
        $this->assertDatabaseHas('esquema_versiones', [
            'codigo_version' => '5FN-1.0',
        ]);
        $this->assertSame(
            1,
            DB::table('esquema_versiones')->where('es_actual', 1)->count(),
            'Debe existir exactamente una versión de esquema marcada como actual.'
        );
    }

    /**
     * Test 2: Invocación y comportamiento de los Stored Procedures de preferencias.
     */
    public function test_stored_procedures_guardar_y_obtener_preferencias_usuario(): void
    {
        $curpPrueba = 'TEST990101MNNRND01';

        // Asegurar usuario de prueba en cuentas_acceso y personas
        DB::table('personas')->insertOrIgnore([
            'curp' => $curpPrueba,
            'nombre' => 'PRUEBA',
            'primer_apellido' => 'UNITARIA',
            'segundo_apellido' => 'SISTEMAS',
            'codigo_genero' => 'M',
        ]);

        DB::table('cuentas_acceso')->insertOrIgnore([
            'curp' => $curpPrueba,
            'correo_acceso' => 'prueba.sidebar@nortenayarit.tecnm.mx',
            'contrasena_hash' => bcrypt('Password#2027'),
            'codigo_rol' => 'ADM',
            'activo' => 1,
        ]);

        // Ejecutar SP de guardar
        $resultadoGuardar = DB::select('CALL sp_guardar_preferencias_usuario(?, ?, ?, ?, ?)', [
            $curpPrueba,
            'dark',
            1,
            'examenes,resultados',
            'resultados-fase1',
        ]);

        $this->assertNotEmpty($resultadoGuardar);
        $registro = $resultadoGuardar[0];
        $this->assertEquals($curpPrueba, $registro->curp);
        $this->assertEquals('dark', $registro->codigo_modo_tema);
        $this->assertEquals(1, $registro->sidebar_colapsado);
        $this->assertEquals('resultados-fase1', $registro->ultimo_modulo);

        // Ejecutar SP de obtener
        $resultadoObtener = DB::select('CALL sp_obtener_preferencias_usuario(?)', [$curpPrueba]);
        $this->assertNotEmpty($resultadoObtener);
        $this->assertEquals($curpPrueba, $resultadoObtener[0]->curp);
        $this->assertEquals('dark', $resultadoObtener[0]->codigo_modo_tema);

        // 5FN: la lista se guarda en filas hijas, no en una columna CSV.
        $filasHijas = DB::table('usuario_secciones_estado')
            ->where('curp', $curpPrueba)
            ->orderBy('codigo_modulo')
            ->pluck('codigo_modulo')
            ->all();
        $this->assertSame(['examenes', 'resultados'], $filasHijas);
        $this->assertSame(
            2,
            DB::table('usuario_secciones_estado')->where('curp', $curpPrueba)->where('estado_expandido', 1)->count()
        );
    }

    /**
     * Test 3: Lógica robusta de iniciales y género en User y Persona.
     */
    public function test_logica_de_avatar_por_genero_e_iniciales(): void
    {
        // 3.1 Algoritmo de iniciales
        $this->assertEquals('JP', User::getUserInitials('Juan Pérez'));
        $this->assertEquals('ML', User::getUserInitials('María López'));
        $this->assertEquals('A', User::getUserInitials('Ana'));
        $this->assertEquals('C', User::getUserInitials('Carlos'));
        $this->assertEquals('JF', User::getUserInitials('José Feliciano Casillas Lomeli'));
        $this->assertEquals('DC', User::getUserInitials('Departamento de Computo'));
        $this->assertEquals('U', User::getUserInitials(''));
        $this->assertEquals('U', User::getUserInitials(null));

        // 3.2 Accesor de género y preferencias en el modelo User
        $userMale = User::whereHas('persona', fn($q) => $q->where('codigo_genero', 'M'))->first();
        if ($userMale) {
            $this->assertEquals('M', $userMale->gender);
            $this->assertNotEmpty($userMale->initials);
        }

        $userFemale = User::whereHas('persona', fn($q) => $q->where('codigo_genero', 'F'))->first();
        if ($userFemale) {
            $this->assertEquals('F', $userFemale->gender);
            $this->assertNotEmpty($userFemale->initials);
        }
    }

    /**
     * Test 4: Renderizado de la vista de Avatar según género y monograma.
     */
    public function test_componente_avatar_renderiza_diferenciado_segun_genero_e_iniciales(): void
    {
        // Caso Masculino
        $htmlMale = Blade::render('@include("partials.user-avatar", ["name" => "Pedro Ramírez", "gender" => "M"])');
        $this->assertStringContainsString('stroke="var(--ri-accent-hover)"', $htmlMale);
        $this->assertStringContainsString('Avatar de usuario: Pedro Ramírez', $htmlMale);

        // Caso Femenino
        $htmlFemale = Blade::render('@include("partials.user-avatar", ["name" => "Valeria González", "gender" => "F"])');
        $this->assertStringContainsString('stroke="var(--ri-amber)"', $htmlFemale);
        $this->assertStringContainsString('Avatar de usuario: Valeria González', $htmlFemale);

        // Caso Sin Género (Fallback Iniciales)
        $htmlNullGender = Blade::render('@include("partials.user-avatar", ["name" => "Comité Directivo", "gender" => null])');
        $this->assertStringContainsString('CD', $htmlNullGender);
        $this->assertStringContainsString('Avatar de usuario: Comité Directivo', $htmlNullGender);
    }

    /**
     * Test 5: Botón central flotante de colapso posicionado a 50% Y en el Sidebar.
     */
    public function test_sidebar_incluye_boton_flotante_central_y_heroicons(): void
    {
        $html = Blade::render('@include("partials.dashboard-sidebar")');

        // Botón central flotante en 50% Y (CSP estricto mediante data-sidebar-toggle sin onclick inline)
        $this->assertStringContainsString('id="sidebarCenterToggle"', $html);
        $this->assertStringContainsString('top-1/2 -translate-y-1/2', $html);
        $this->assertStringContainsString('aria-controls="sidebar"', $html);
        $this->assertStringContainsString('data-sidebar-toggle="colapso"', $html);

        // Presencia de chevrons izquierdo y derecho
        $this->assertStringContainsString('id="toggleChevronLeft"', $html);
        $this->assertStringContainsString('id="toggleChevronRight"', $html);

        // Presencia de tooltips accesibles
        $this->assertStringContainsString('sidebar-tooltip', $html);
        $this->assertStringContainsString('role="tooltip"', $html);

        // Presencia de submenús acordeón (desacoplados mediante data-accordion-toggle)
        $this->assertStringContainsString('submenu-accordion', $html);
        $this->assertStringContainsString('data-accordion-toggle=', $html);
        $this->assertStringContainsString('chevron-accordion', $html);
    }

    /**
     * Test 6: Endpoints de consulta y guardado asíncrono de preferencias.
     */
    public function test_endpoints_api_de_preferencias_usuario_responden_correctamente(): void
    {
        $usuario = User::first();
        if (!$usuario) {
            $this->markTestSkipped('No hay usuarios en base de datos para probar endpoints');
        }

        // 6.1 Guardar preferencia vía endpoint API protegido
        $responsePost = $this->actingAs($usuario, 'api')->postJson('/api/usuario/preferencias', [
            'theme_mode' => 'dark',
            'sidebar_collapsed' => true,
            'last_module' => 'reactivos-criticos',
        ]);

        $responsePost->assertOk();
        $responsePost->assertJsonPath('success', true);
        $responsePost->assertJsonPath('preferencias.theme_mode', 'dark');
        $responsePost->assertJsonPath('preferencias.sidebar_collapsed', true);

        // 6.2 Obtener preferencia vía endpoint API
        $responseGet = $this->actingAs($usuario, 'api')->getJson('/api/usuario/preferencias');
        $responseGet->assertOk();
        $responseGet->assertJsonPath('success', true);
        $responseGet->assertJsonPath('preferencias.theme_mode', 'dark');
        $responseGet->assertJsonPath('user.curp', $usuario->curp);

        // 6.3 También probar endpoint web con sesión de Laravel
        $responseWeb = $this->actingAs($usuario, 'web')->postJson('/usuario/preferencias', [
            'theme_mode' => 'light',
            'sidebar_collapsed' => false,
            'last_module' => 'dashboard',
        ]);
        $responseWeb->assertOk();
        $responseWeb->assertJsonPath('preferencias.theme_mode', 'light');
    }

    /**
     * Test 7: Carga asíncrona modular para navegación tipo SPA sin recarga total.
     */
    public function test_carga_asincrona_de_modulo_retorna_html_y_json(): void
    {
        $this->actingAs(User::where('codigo_rol', 'ADM')->firstOrFail(), 'web');

        $response = $this->get('/dashboard/modulo/convocatoria', [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('modulo', 'convocatoria');
        $this->assertStringContainsString('Convocatoria Oficial 2027', $response->json('html'));
        $this->assertStringContainsString('Asíncrono (SPA)', $response->json('html'));
    }

    /**
     * Test 8: El Layout principal del dashboard cuenta con Anti-FOUC y variables CSS.
     */
    public function test_layout_dashboard_incluye_anti_fouc_y_tokens_css(): void
    {
        $html = Blade::render('@extends("layouts.dashboard") @section("content") <div>Test Contenido</div> @endsection');

        $this->assertStringContainsString('localStorage.getItem(\'theme_mode\')', $html);
        $this->assertStringContainsString('--sidebar-expanded-w', $html);
        $this->assertStringContainsString('--sidebar-collapsed-w', $html);
        $this->assertStringContainsString('id="mainContent"', $html);
        $this->assertStringContainsString('id="mainContentSkeleton"', $html);
        $this->assertStringContainsString('id="moduleViewContainer"', $html);
        $this->assertStringContainsString('dashboard-shell.js', $html);
        $shellJs = file_get_contents(public_path('js/core/dashboard-shell.js')) ?: '';
        $this->assertStringContainsString('togglePlatformTheme', $shellJs);
        $this->assertStringContainsString('sincronizarDatosUsuarioUI', $shellJs);
    }

    /**
     * Test 9: Atomicidad de secciones — el SP reemplaza las filas hijas y nunca
     * escribe una columna CSV (PLA-059 · 5FN Fase 1).
     */
    public function test_sp_guardar_preferencias_reemplaza_filas_hijas_de_forma_atomica(): void
    {
        $curp = 'TSTF850101HNNRRF01';

        DB::table('personas')->insertOrIgnore([
            'curp' => $curp,
            'nombre' => 'PRUEBA',
            'primer_apellido' => 'ATOMICA',
            'segundo_apellido' => '5FN',
            'codigo_genero' => 'M',
        ]);

        DB::table('cuentas_acceso')->insertOrIgnore([
            'curp' => $curp,
            'correo_acceso' => 'prueba.5fn@nortenayarit.tecnm.mx',
            'contrasena_hash' => bcrypt('Password#2027'),
            'codigo_rol' => 'ADM',
            'activo' => 1,
        ]);

        try {
            DB::select('CALL sp_guardar_preferencias_usuario(?, ?, ?, ?, ?)', [
                $curp, 'dark', 1, 'examenes,resultados,modulo-invalido', 'examenes',
            ]);

            $this->assertSame(
                ['examenes', 'resultados'],
                DB::table('usuario_secciones_estado')->where('curp', $curp)->orderBy('codigo_modulo')->pluck('codigo_modulo')->all()
            );
            $this->assertSame(2, DB::table('usuario_secciones_estado')->where('curp', $curp)->where('estado_expandido', 1)->count());
            $this->assertDatabaseHas('preferencias_usuario', [
                'curp' => $curp,
                'codigo_modo_tema' => 'dark',
                'sidebar_colapsado' => 1,
                'ultimo_modulo' => 'examenes',
            ]);

            // Reemplazo atómico: guardar otra lista elimina las filas anteriores.
            DB::select('CALL sp_guardar_preferencias_usuario(?, ?, ?, ?, ?)', [
                $curp, 'dark', 1, 'dashboard', 'dashboard',
            ]);

            $this->assertSame(
                ['dashboard'],
                DB::table('usuario_secciones_estado')->where('curp', $curp)->orderBy('codigo_modulo')->pluck('codigo_modulo')->all()
            );

            $obtener = DB::select('CALL sp_obtener_preferencias_usuario(?)', [$curp]);
            $this->assertSame('dashboard', $obtener[0]->secciones_abiertas);

            $secciones = DB::select('CALL sp_obtener_secciones_usuario(?)', [$curp]);
            $this->assertCount(1, $secciones);
            $this->assertSame('dashboard', $secciones[0]->codigo_modulo);
        } finally {
            DB::table('usuario_secciones_estado')->where('curp', $curp)->delete();
            DB::table('preferencias_usuario')->where('curp', $curp)->delete();
            DB::table('cuentas_acceso')->where('curp', $curp)->delete();
            DB::table('personas')->where('curp', $curp)->delete();
        }
    }

    /**
     * Test 10: Atomicidad y normalización de disciplinas por track.
     */
    public function test_tracks_disciplinas_se_guardan_de_forma_atomica_y_normalizada(): void
    {
        DB::beginTransaction();

        try {
            DB::table('convocatorias')->insert([
                'codigo_convocatoria' => 'TST5FN',
                'nombre' => 'Convocatoria de prueba 5FN',
                'anio' => 2027,
                'fecha_inicio_inscripcion' => '2027-01-10',
                'fecha_cierre_inscripcion' => '2027-02-10',
                'fecha_evento' => '2027-05-20',
                'activo' => 1,
            ]);

            DB::table('tracks_convocatoria')->insert([
                'codigo_track' => 'TST5FN-TRACK',
                'codigo_convocatoria' => 'TST5FN',
                'nombre' => 'Track de prueba 5FN',
                'carrera_alineada' => 'Ingeniería de Prueba',
                'color_hex' => '#0F766E',
                'icono' => 'heroicon-o-academic-cap',
                'orden' => 1,
            ]);

            DB::select('CALL sp_guardar_track_disciplinas(?, ?)', [
                'TST5FN-TRACK', 'Química, Biología, Química, Física',
            ]);

            $filas = DB::select('CALL sp_obtener_track_disciplinas(?)', ['TST5FN-TRACK']);
            $this->assertCount(3, $filas, 'Las disciplinas duplicadas deben deduplicarse en track_disciplinas.');
            $this->assertSame(['BIOLOGIA', 'FISICA', 'QUIMICA'], array_map(
                static fn (object $fila): string => (string) $fila->codigo_disciplina,
                $filas
            ));
            $this->assertDatabaseHas('cat_disciplinas', ['codigo_disciplina' => 'QUIMICA']);
            $this->assertSame(3, DB::table('track_disciplinas')->where('codigo_track', 'TST5FN-TRACK')->count());

            // Reemplazo atómico de la lista del track.
            DB::select('CALL sp_guardar_track_disciplinas(?, ?)', [
                'TST5FN-TRACK', 'Administración',
            ]);

            $filasReemplazadas = DB::select('CALL sp_obtener_track_disciplinas(?)', ['TST5FN-TRACK']);
            $this->assertCount(1, $filasReemplazadas);
            $this->assertSame('ADMINISTRACION', $filasReemplazadas[0]->codigo_disciplina);
            $this->assertSame(1, DB::table('track_disciplinas')->where('codigo_track', 'TST5FN-TRACK')->count());
            $this->assertDatabaseHas('cat_disciplinas', ['codigo_disciplina' => 'ADMINISTRACION']);
        } finally {
            DB::rollBack();
        }
    }

    /**
     * Test 11: La capa 5FN no usa autoincrementales, ENUM ni JSON y las vistas
     * de lectura son válidas.
     */
    public function test_esquema_5fn_sin_autoincrement_ni_enum_ni_json_y_vistas_validas(): void
    {
        $tablas = ['esquema_versiones', 'cat_modulos', 'usuario_secciones_estado', 'cat_disciplinas', 'track_disciplinas'];

        foreach ($tablas as $tabla) {
            $columnas = DB::select(
                'SELECT COLUMN_NAME, COLUMN_TYPE, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$tabla]
            );

            $this->assertNotEmpty($columnas, "La tabla {$tabla} debe existir.");

            foreach ($columnas as $columna) {
                $tipo = strtolower((string) $columna->COLUMN_TYPE);
                $extra = strtolower((string) $columna->EXTRA);

                $this->assertStringNotContainsString('enum', $tipo, "{$tabla}.{$columna->COLUMN_NAME} no debe ser ENUM.");
                $this->assertStringNotContainsString('json', $tipo, "{$tabla}.{$columna->COLUMN_NAME} no debe ser JSON.");
                $this->assertStringNotContainsString('auto_increment', $extra, "{$tabla}.{$columna->COLUMN_NAME} no debe ser autoincremental.");
            }
        }

        $dbName = DB::getDatabaseName();
        $this->assertNotEmpty(DB::table('vw_preferencias_usuario')->limit(1)->get());
        $this->assertNotEmpty(DB::table('vw_tracks_disciplinas')->limit(1)->get());
        $this->assertNotNull(DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_{$dbName} = 'vw_preferencias_usuario'"));
    }

    /**
     * Test 12: `user_preferences` expone las secciones agregadas desde la tabla hija.
     */
    public function test_vista_user_preferences_agrega_secciones_atomicas(): void
    {
        $curp = 'TEST990101MNNRND01';

        DB::table('personas')->insertOrIgnore([
            'curp' => $curp,
            'nombre' => 'PRUEBA',
            'primer_apellido' => 'UNITARIA',
            'segundo_apellido' => 'SISTEMAS',
            'codigo_genero' => 'M',
        ]);

        DB::table('cuentas_acceso')->insertOrIgnore([
            'curp' => $curp,
            'correo_acceso' => 'prueba.sidebar@nortenayarit.tecnm.mx',
            'contrasena_hash' => bcrypt('Password#2027'),
            'codigo_rol' => 'ADM',
            'activo' => 1,
        ]);

        DB::select('CALL sp_guardar_preferencias_usuario(?, ?, ?, ?, ?)', [
            $curp, 'light', 0, 'dashboard,perfil', 'dashboard',
        ]);

        $preferencia = DB::table('user_preferences')->where('user_id', $curp)->first();

        $this->assertNotNull($preferencia);
        $this->assertSame('dashboard,perfil', $preferencia->open_sections);
        $this->assertSame('light', $preferencia->theme_mode);
    }

    /**
     * Test 13: El endpoint acepta `secciones` como arreglo atómico además del
     * CSV compatible `open_sections` (PLA-059 · 5FN Fase 1).
     */
    public function test_endpoint_acepta_secciones_como_arreglo_atomico(): void
    {
        $curp = 'TEST990101MNNRND01';

        DB::table('personas')->insertOrIgnore([
            'curp' => $curp,
            'nombre' => 'PRUEBA',
            'primer_apellido' => 'UNITARIA',
            'segundo_apellido' => 'SISTEMAS',
            'codigo_genero' => 'M',
        ]);

        DB::table('cuentas_acceso')->insertOrIgnore([
            'curp' => $curp,
            'correo_acceso' => 'prueba.sidebar@nortenayarit.tecnm.mx',
            'contrasena_hash' => bcrypt('Password#2027'),
            'codigo_rol' => 'ADM',
            'activo' => 1,
        ]);

        $usuario = User::where('curp', $curp)->firstOrFail();

        $response = $this->actingAs($usuario, 'api')->postJson('/api/usuario/preferencias', [
            'theme_mode' => 'dark',
            'sidebar_collapsed' => false,
            'secciones' => ['dashboard', 'perfil'],
            'last_module' => 'perfil',
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('preferencias.secciones', ['dashboard', 'perfil']);
        $response->assertJsonPath('preferencias.open_sections', 'dashboard,perfil');

        $this->assertSame(
            ['dashboard', 'perfil'],
            DB::table('usuario_secciones_estado')->where('curp', $curp)->orderBy('codigo_modulo')->pluck('codigo_modulo')->all()
        );
    }
}
