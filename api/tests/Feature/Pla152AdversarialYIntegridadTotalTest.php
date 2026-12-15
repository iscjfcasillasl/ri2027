<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\CatalogoPostalService;
use App\Services\ConvocatoriaPublicadaService;
use App\Services\PerfilInstitucionalService;
use App\Services\PlantillaDisenoService;
use App\Services\ResultadosInstitucionalesService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * PLA-152 Wave 4 — Suite Adversarial e Integridad Total (Req #1 .. Req #13).
 *
 * Diseñada para atacar activamente posibles regresiones, fugas de datos, bypasses RBAC/ABAC,
 * payloads XSS/LFI, colisiones de folios, mutabilidad indebida de reactivos APRO y deuda de UI/BD.
 * Garantiza limpieza total en tearDown() para no contaminar `reto_iguanas_v2`.
 */
class Pla152AdversarialYIntegridadTotalTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $archivosCreados = [];

    /** @var array<int, string> */
    private array $plantillasCreadas = [];

    /** @var array<int, string> */
    private array $reactivosCreados = [];

    /** @var array<int, string> */
    private array $reprogramacionesCreadas = [];

    /** @var array<string, mixed>|null */
    private ?array $snapshotDirector = null;

    /** @var array<string, mixed>|null */
    private ?array $snapshotPerfilItnn = null;

    /** @var array<string, mixed>|null */
    private ?array $snapshotDemoDocente = null;

    private bool $ejecutoSaneamientoDemo = false;

    protected function tearDown(): void
    {
        try {
            // 1. Limpiar archivos creados durante pruebas de subida
            foreach ($this->archivosCreados as $absPath) {
                if (is_file($absPath)) {
                    @unlink($absPath);
                }
            }

            // 2. Limpiar plantillas de prueba (incluyendo posibles commits de SP)
            foreach ($this->plantillasCreadas as $codPlantilla) {
                DB::table('plantilla_bloques_diseno')->where('codigo_plantilla', $codPlantilla)->delete();
                DB::table('plantillas_reconocimientos')->where('codigo_plantilla', $codPlantilla)->delete();
            }

            // 3. Limpiar reactivos STEM creados en prueba
            foreach ($this->reactivosCreados as $claveRea) {
                DB::table('auditoria_eventos_atomicos')->where('registro_id_afectado', $claveRea)->delete();
                DB::table('opciones_respuesta')->where('clave_reactivo', $claveRea)->delete();
                DB::table('sandbox_registros_temporales')->where('clave_registro', $claveRea)->delete();
                DB::table('reactivos')->where('clave_reactivo', $claveRea)->delete();
            }

            // 4. Limpiar reprogramaciones creadas en prueba
            foreach ($this->reprogramacionesCreadas as $codReprog) {
                DB::table('reprogramacion_evidencia')->where('codigo_reprogramacion', $codReprog)->delete();
                DB::table('reprogramacion_ventana')->where('codigo_reprogramacion', $codReprog)->delete();
            }

            // 5. Restaurar Director ITNN y Perfil ITNN si fueron modificados
            if ($this->snapshotDirector !== null) {
                $dir = $this->snapshotDirector['historial'];
                $per = $this->snapshotDirector['persona'];
                $firmasPrev = $this->snapshotDirector['firmas'] ?? [];

                DB::table('historial_directores_itnn')
                    ->where('clave_plantel', '18DIT0005W')
                    ->where('curp_director', $dir['curp_director'])
                    ->where('fecha_inicio', $dir['fecha_inicio'])
                    ->update($dir);

                if ($per !== null) {
                    DB::table('personas')->where('curp', $per['curp'])->update($per);
                }
                DB::table('directores')
                    ->where('curp', $dir['curp_director'])
                    ->update(['correo_institucional' => $dir['correo_institucional']]);

                // Eliminar firmas extras insertadas durante el test y restaurar estado previo
                $codigosPrev = array_column($firmasPrev, 'codigo_firma');
                if ($codigosPrev !== []) {
                    DB::table('usuario_firma_autografa')
                        ->where('curp', $dir['curp_director'])
                        ->whereNotIn('codigo_firma', $codigosPrev)
                        ->delete();
                }
                foreach ($firmasPrev as $fp) {
                    DB::table('usuario_firma_autografa')
                        ->where('codigo_firma', $fp['codigo_firma'])
                        ->update(['activo' => $fp['activo']]);
                }
            }

            if ($this->snapshotPerfilItnn !== null) {
                DB::table('perfil_institucional_itnn')
                    ->where('clave_plantel', '18DIT0005W')
                    ->update($this->snapshotPerfilItnn);
            }

            // 6. Restaurar DEMO010101HNNSDO05 si SP con START TRANSACTION comprometió cambios
            if ($this->snapshotDemoDocente !== null) {
                $snap = $this->snapshotDemoDocente;
                DB::table('personas')->where('curp', $snap['curp'])->update($snap['persona']);
                if ($snap['docente'] !== null) {
                    DB::table('docentes')->where('curp', $snap['curp'])->update($snap['docente']);
                }
                DB::table('usuario_roles')->where('curp', $snap['curp'])->delete();
                foreach ($snap['roles'] as $rolRow) {
                    DB::table('usuario_roles')->insert($rolRow);
                }
                DB::table('usuario_ejes')->where('curp', $snap['curp'])->delete();
                foreach ($snap['ejes'] as $ejeRow) {
                    DB::table('usuario_ejes')->insert($ejeRow);
                }
                DB::table('convocatoria_docentes_plantel')->where('curp_docente', $snap['curp'])->delete();
                foreach ($snap['convDoc'] as $cdpRow) {
                    DB::table('convocatoria_docentes_plantel')->insert($cdpRow);
                }
                DB::table('cuentas_acceso')
                    ->where('curp', $snap['curp'])
                    ->update([
                        'codigo_rol'    => $snap['cuenta_rol'],
                        'rol_activo'    => $snap['cuenta_rol'],
                        'correo_acceso' => $snap['cuenta_correo'],
                    ]);
            }

            if ($this->ejecutoSaneamientoDemo) {
                DB::select('CALL sp_sanear_cuentas_demo()');
            }

            app(PerfilInstitucionalService::class)->invalidarCacheIdentidad();
            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            Cache::flush();
        } catch (\Throwable) {
            // Evitar enmascarar errores originales de la aserción en PHPUnit
        }

        parent::tearDown();
    }

    private function usuarioPorRol(string $codigoRol): User
    {
        $user = User::where('codigo_rol', $codigoRol)
            ->where('activo', 1)
            ->where('curp', 'not like', 'DEMO%')
            ->where('curp', 'not like', 'SBX%')
            ->first();

        if (! $user) {
            $user = User::where('codigo_rol', $codigoRol)->where('activo', 1)->firstOrFail();
        }

        return $user;
    }

    private function usuarioPorCurp(string $curp): User
    {
        return User::where('curp', $curp)->firstOrFail();
    }

    // =========================================================================
    // REQ #1: LANDING HOME — CSS DESKTOP NAV + CONV2027 REAL HYDRATION
    // =========================================================================
    public function test_req01_landing_home_sin_colapso_css_hidden_e_hidratada_desde_bd(): void
    {
        // 1. Verificar bundles CSS publicados y Vite sin `.hidden, [hidden] { ... display: none !important }`
        $themeCssPath = public_path('css/theme-default.css');
        $this->assertFileExists($themeCssPath);
        $themeCss = (string) file_get_contents($themeCssPath);

        $this->assertDoesNotMatchRegularExpression(
            '/\.hidden\s*,\s*\[hidden\][^{]*\{[^}]*display\s*:\s*none\s*!important/is',
            $themeCss,
            'theme-default.css NO debe contener regla bare `.hidden, [hidden]` con `display: none !important` que colapsa `hidden md:flex`.'
        );
        $this->assertStringNotContainsString('.hidden, [hidden]', $themeCss);

        $viteCssFiles = glob(public_path('build/assets/*.css')) ?: [];
        $this->assertNotEmpty($viteCssFiles, 'Debe existir al menos un bundle CSS de Vite compilado en public/build/assets.');
        foreach ($viteCssFiles as $cssFile) {
            $cssContent = (string) file_get_contents($cssFile);
            $this->assertDoesNotMatchRegularExpression(
                '/\.hidden\s*,\s*\[hidden\][^{]*\{[^}]*display\s*:\s*none\s*!important/is',
                $cssContent,
                basename($cssFile) . ' NO debe romper Tailwind `hidden md:flex` con `.hidden, [hidden] { display: none !important }`.'
            );
        }

        // 2. Verificar GET / HTTP 200 y datos reales de vw_convocatorias_activas / fases / estímulos
        $convActiva = DB::table('vw_convocatorias_activas')->where('activo', 1)->orderByDesc('anio')->first();
        $this->assertNotNull($convActiva, 'Debe existir una convocatoria activa en vw_convocatorias_activas.');

        $fases = DB::table('vw_fases_convocatoria')
            ->where('codigo_convocatoria', $convActiva->codigo_convocatoria)
            ->orderBy('numero_fase')
            ->get();
        $this->assertGreaterThanOrEqual(2, $fases->count());

        $ctx = app(ConvocatoriaPublicadaService::class)->obtenerContextoOficial();
        $estimulos = collect($ctx['estimulos'] ?? []);
        $this->assertNotEmpty($estimulos, 'La convocatoria activa debe tener estímulos configurados.');

        $resp = $this->get('/');
        $resp->assertStatus(200);
        $html = $resp->getContent();
        $this->assertIsString($html);

        $resp->assertSee('hidden md:flex', false);
        $resp->assertSee((string) $convActiva->nombre, false);
        if (! empty($convActiva->periodo)) {
            $resp->assertSee((string) $convActiva->periodo, false);
        }
        foreach ($fases as $fase) {
            $resp->assertSee((string) $fase->nombre, false);
        }
        $primerEstimulo = $estimulos->first();
        if ($primerEstimulo && ! empty($primerEstimulo->titulo ?? $primerEstimulo->nombre ?? null)) {
            $resp->assertSee((string) ($primerEstimulo->titulo ?? $primerEstimulo->nombre), false);
        }
        $this->assertStringNotContainsString('COM-2027-012', $html);
    }

    // =========================================================================
    // REQ #2: CONGELAMIENTO LOGIN-HOME
    // =========================================================================
    public function test_req02_login_home_congelado_e_intacto(): void
    {
        $resp = $this->get('/login');
        $resp->assertStatus(200);
        $html = (string) $resp->getContent();

        $this->assertStringContainsString('login-shell', $html);
        $this->assertStringContainsString('login-hero', $html);
        $this->assertStringContainsString('auth-portal.js', $html);

        $this->assertFileExists(resource_path('views/auth/login_plataforma.blade.php'));
        $this->assertFileExists(app_path('Http/Controllers/LoginWebController.php'));
        $this->assertFileExists(public_path('js/modulos/auth-portal.js'));

        $themeCss = (string) file_get_contents(public_path('css/theme-default.css'));
        $this->assertStringContainsString('.login-shell {', $themeCss);
        $this->assertStringContainsString('.login-hero {', $themeCss);
    }

    // =========================================================================
    // REQ #3: SEPOMEX GLOBAL SINGLE-INPUT OMNIBOX + SERVICIO COMAS
    // =========================================================================
    public function test_req03_sepomex_omnibox_en_todos_los_modulos_y_busqueda_unificada(): void
    {
        $superAdmin = $this->usuarioPorRol('SUPER_ADMIN');

        $rutasAdmin = [
            '/institucional/perfil',
            '/dashboard/modulo/directorio-ems',
            '/dashboard/modulo/coordinadores',
            '/dashboard/modulo/docentes-plantel',
            '/dashboard/modulo/estudiantes',
        ];

        foreach ($rutasAdmin as $ruta) {
            $res = $this->actingAs($superAdmin, 'web')->get($ruta);
            $res->assertStatus(200);
            $body = (string) $res->getContent();
            $this->assertStringContainsString('data-ri-sepomex-root="1"', $body, "Falta buscador SEPOMEX unificado en {$ruta}");
            $this->assertStringNotContainsString('componente_cp_asentamiento_tab_estado', $body, "Persiste dropdown legado de estado en {$ruta}");
            $this->assertStringNotContainsString('componente_cp_asentamiento_estado', $body, "Persiste selector legado de estado en {$ruta}");
            $this->assertStringNotContainsString('componente_cp_asentamiento_municipio', $body, "Persiste selector legado de municipio en {$ruta}");
        }

        // /dashboard/modulo/perfil también debe mostrar el omnibox (tanto a ALUM como en vista directa)
        $alumno = $this->usuarioPorCurp('DEMO010101HNNSAL01');
        $resPerfilAlum = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/perfil');
        $resPerfilAlum->assertStatus(200);
        $bodyPerfilAlum = (string) $resPerfilAlum->getContent();
        $this->assertStringContainsString('data-ri-sepomex-root="1"', $bodyPerfilAlum, 'Falta buscador SEPOMEX en /dashboard/modulo/perfil');
        $this->assertStringNotContainsString('componente_cp_asentamiento_tab_estado', $bodyPerfilAlum);

        // Verificar CatalogoPostalService::buscarUbicacionesUnificadas con CP 5 dígitos y formato comas
        $postalService = app(CatalogoPostalService::class);
        $porCp = $postalService->buscarUbicacionesUnificadas('63000');
        $this->assertNotEmpty($porCp, 'La búsqueda por C.P. 63000 debe devolver asentamientos.');
        $this->assertSame('63000', (string) ($porCp[0]['codigo_postal'] ?? ''));

        $porComas = $postalService->buscarUbicacionesUnificadas('Centro, Tepic, Nayarit');
        $this->assertNotEmpty($porComas, 'La búsqueda "Centro, Tepic, Nayarit" debe devolver coincidencias reales.');
        $this->assertTrue(
            collect($porComas)->contains(fn (array $r): bool => str_contains($r['asentamiento'], 'CENTRO')
                && str_contains($r['municipio'], 'TEPIC')
                && str_contains($r['estado'], 'NAYARIT')),
            'La búsqueda separada por comas debe filtrar Localidad + Municipio + Estado.'
        );
    }

    // =========================================================================
    // REQ #4: ESTADO SITUACIONAL PARTICIPANTES-ONLY + 4 MODOS + EXCLUSIÓN DEMO/TEST
    // =========================================================================
    public function test_req04_estado_situacional_excluye_no_participantes_test_y_demo_en_produccion(): void
    {
        $superAdmin = $this->usuarioPorRol('SUPER_ADMIN');
        $this->actingAs($superAdmin, 'web');

        // 1. Verificar 4 modos de Estado Situacional
        $modosUrls = [
            'global'      => '/dashboard/modulo/estado-situacional?modo=global',
            'subsistema'  => '/dashboard/modulo/estado-situacional?modo=subsistema&subsistema=CECYTEN',
            'plantel'     => '/dashboard/modulo/estado-situacional?modo=plantel&plantel=18ETC0010X',
            'comparativo' => '/dashboard/modulo/estado-situacional?modo=comparativo&sub_a=CECYTEN&sub_b=UAC&plantel_a=18ETC0010X&plantel_b=18UBH0017C',
        ];

        foreach ($modosUrls as $modo => $url) {
            $resp = $this->get($url);
            $resp->assertStatus(200);
            $html = (string) $resp->getContent();

            $this->assertStringNotContainsString('01DBH0004I', $html, "Plantel de prueba 01DBH0004I se filtró en modo {$modo}.");
            $this->assertStringNotContainsString('TEST_COMPL_02', $html, "Plantel TEST se filtró en modo {$modo}.");
            $this->assertStringNotContainsString('TEST_INCOMPL_01', $html, "Plantel no participante TEST se filtró en modo {$modo}.");
            $this->assertStringNotContainsString('18DCT0100F', $html, "Plantel Demo 18DCT0100F se filtró en Producción en modo {$modo}.");
            $this->assertStringNotContainsString('18TST0001X', $html, "Plantel ficticio 18TST0001X se filtró en modo {$modo}.");
        }

        // 2. Búsqueda asíncrona solo_participantes=1
        $this->getJson('/dashboard/planteles/buscar?solo_participantes=1&q=01DBH0004I')
            ->assertOk()
            ->assertJsonCount(0, 'planteles');

        $this->getJson('/dashboard/planteles/buscar?solo_participantes=1&q=TEST')
            ->assertOk()
            ->assertJsonCount(0, 'planteles');

        $this->getJson('/dashboard/planteles/buscar?solo_participantes=1&q=18DCT0100F')
            ->assertOk()
            ->assertJsonCount(0, 'planteles');

        $respParticipante = $this->getJson('/dashboard/planteles/buscar?solo_participantes=1&q=18ETC0010X');
        $respParticipante->assertOk();
        $this->assertTrue(
            collect($respParticipante->json('planteles'))->contains('clave_plantel', '18ETC0010X'),
            'El plantel participante real 18ETC0010X debe aparecer en solo_participantes=1.'
        );

        // 3. Validar Blade de Estado Situacional: usa total_estudiantes (no $m['total']) y progreso 0 => 0%
        $bladeSit = (string) File::get(resource_path('views/dashboard/modulos/seccion_estado_situacional_plantel.blade.php'));
        $this->assertStringContainsString('total_estudiantes', $bladeSit);
        $this->assertStringNotContainsString("\$m['total']", $bladeSit);

        $sitService = app(ResultadosInstitucionalesService::class);
        $sitReal = $sitService->obtenerEstadoSituacionalPlantel($superAdmin, '18UBH0017C', 'plantel');
        if ((int) ($sitReal['kpis']['examenes_asignados'] ?? 0) === 0) {
            $this->assertSame(0.0, (float) ($sitReal['kpis']['tasa_evaluacion_pct'] ?? -1));
        }
        $this->assertSame('18UBH0017C', (string) ($sitReal['plantel']['clave_plantel'] ?? ''));
    }

    // =========================================================================
    // REQ #5: EDITOR WORD-LIKE + XSS / DOMPDF LFI + SUBIDA + PDF PROTEGIDO /Encrypt
    // =========================================================================
    public function test_req05_plantillas_word_like_bloquea_xss_y_lfi_y_genera_pdf_protegido(): void
    {
        $superAdmin = $this->usuarioPorRol('SUPER_ADMIN');
        $this->actingAs($superAdmin, 'web');

        $codigoPlantilla = 'PLANTILLA-ADV152';
        $this->plantillasCreadas[] = $codigoPlantilla;

        $disenoMalicioso = [
            'version'     => 1,
            'orientacion' => 'HORIZONTAL',
            'fondo_ruta'  => 'file:///etc/passwd',
            'capas'       => [
                [
                    'id'          => 'capa_xss_1',
                    'tipo'        => 'texto',
                    'x_pct'       => 10,
                    'y_pct'       => 20,
                    'w_pct'       => 80,
                    'h_pct'       => 15,
                    'z_index'     => 5,
                    'fuente'      => 'DejaVu Sans',
                    'tamano_pt'   => 14,
                    'color'       => '#0d1b33',
                    'alineacion'  => 'center',
                    'texto'       => '<p onclick="alert(1)">Reconocimiento <strong>Oficial</strong></p><script>alert(1)</script><img src=x onerror=alert(1)>',
                    'ruta_imagen' => '',
                ],
                [
                    'id'          => 'capa_lfi_file',
                    'tipo'        => 'imagen',
                    'x_pct'       => 10,
                    'y_pct'       => 40,
                    'w_pct'       => 20,
                    'h_pct'       => 20,
                    'z_index'     => 6,
                    'ruta_imagen' => 'file:///etc/passwd',
                ],
                [
                    'id'          => 'capa_ssrf_http',
                    'tipo'        => 'imagen',
                    'x_pct'       => 35,
                    'y_pct'       => 40,
                    'w_pct'       => 20,
                    'h_pct'       => 20,
                    'z_index'     => 7,
                    'ruta_imagen' => 'http://evil.local/x.png',
                ],
                [
                    'id'          => 'capa_lfi_dotdot',
                    'tipo'        => 'imagen',
                    'x_pct'       => 60,
                    'y_pct'       => 40,
                    'w_pct'       => 20,
                    'h_pct'       => 20,
                    'z_index'     => 8,
                    'ruta_imagen' => '../../.env',
                ],
                [
                    'id'          => 'capa_firma',
                    'tipo'        => 'firma_director',
                    'x_pct'       => 30,
                    'y_pct'       => 70,
                    'w_pct'       => 40,
                    'h_pct'       => 18,
                    'z_index'     => 9,
                    'texto'       => '{{DIRECTOR_NOMBRE}}<br>{{DIRECTOR_CARGO}}',
                ],
            ],
        ];

        $respGuardar = $this->postJson('/institucional/plantillas/guardar', [
            'codigo_plantilla'      => $codigoPlantilla,
            'nombre_plantilla'      => 'Plantilla Adversarial PLA-152',
            'codigo_tipo_documento' => 'CONSTANCIA_PARTICIPANTE',
            'codigo_convocatoria'   => 'CONV2027',
            'orientacion'           => 'HORIZONTAL',
            'texto_introductorio'   => 'EL ITNN OTORGA EL PRESENTE',
            'texto_motivo'          => 'Por su destacada participación en {{CONVOCATORIA}}.',
            'usar_director_vigente' => 1,
            'activo'                => 0,
            'diseno_documento_json' => json_encode($disenoMalicioso, JSON_UNESCAPED_UNICODE),
        ]);

        $respGuardar->assertStatus(200)->assertJson(['success' => true]);

        $disenoGuardado = $respGuardar->json('plantilla.diseno_documento');
        $this->assertIsArray($disenoGuardado);
        $this->assertSame('', (string) ($disenoGuardado['fondo_ruta'] ?? ''), 'El fondo file:///etc/passwd debe ser rechazado.');

        $capas = collect($disenoGuardado['capas'] ?? []);
        $this->assertFalse($capas->contains('id', 'capa_lfi_file'), 'La capa de imagen file:// debe ser descartada.');
        $this->assertFalse($capas->contains('id', 'capa_ssrf_http'), 'La capa de imagen http:// debe ser descartada.');
        $this->assertFalse($capas->contains('id', 'capa_lfi_dotdot'), 'La capa de imagen con traversal .. debe ser descartada.');

        $capaTexto = $capas->firstWhere('id', 'capa_xss_1');
        $this->assertNotNull($capaTexto);
        $textoSan = (string) ($capaTexto['texto'] ?? '');
        $this->assertStringNotContainsString('<script', strtolower($textoSan));
        $this->assertStringNotContainsString('alert(1)', strtolower($textoSan));
        $this->assertStringNotContainsString('onclick', strtolower($textoSan));
        $this->assertStringNotContainsString('onerror', strtolower($textoSan));
        $this->assertStringContainsString('<strong>Oficial</strong>', $textoSan);

        // Subida de imagen inválida debe rechazarse (422) y PNG válido aceptarse (200)
        $archivoInvalido = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->postJson('/institucional/plantillas/subir-imagen', ['imagen' => $archivoInvalido])
            ->assertStatus(422);

        $pngValido = UploadedFile::fake()->image('sello_test.png', 120, 80);
        $respImg = $this->postJson('/institucional/plantillas/subir-imagen', ['imagen' => $pngValido]);
        $respImg->assertStatus(200)->assertJson(['success' => true]);
        $rutaSubida = (string) $respImg->json('ruta');
        $this->assertStringStartsWith('img/plantillas/canvas/', $rutaSubida);
        $absSubido = public_path($rutaSubida);
        $this->assertFileExists($absSubido);
        $this->archivosCreados[] = $absSubido;

        // Exportación PDF de plantilla -> %PDF- y /Encrypt
        $respPdfPlantilla = $this->get('/institucional/plantillas/' . $codigoPlantilla . '/pdf');
        $respPdfPlantilla->assertStatus(200);
        $pdfPlantillaBytes = (string) $respPdfPlantilla->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfPlantillaBytes);
        $this->assertStringContainsString('/Encrypt', $pdfPlantillaBytes, 'El PDF de plantilla debe incluir diccionario /Encrypt de protección contra modificación.');

        // Descarga PDF de reconocimiento estudiantil -> %PDF- y /Encrypt
        $alumno = $this->usuarioPorCurp('DEMO010101HNNSAL02');
        $this->actingAs($alumno, 'web');
        $respRec = $this->getJson('/estudiante/reconocimiento');
        $respRec->assertStatus(200)->assertJson(['success' => true]);
        $folioDoc = (string) ($respRec->json('documento.folio') ?? '');
        $this->assertNotSame('', $folioDoc);

        $respPdfAlumno = $this->get('/reconocimiento/pdf/' . urlencode($folioDoc));
        $respPdfAlumno->assertStatus(200);
        $pdfAlumnoBytes = (string) $respPdfAlumno->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfAlumnoBytes);
        $this->assertStringContainsString('/Encrypt', $pdfAlumnoBytes, 'El PDF de reconocimiento estudiantil debe incluir diccionario /Encrypt.');

        // Asegurar limpieza del documento expedido a cuenta demo
        $this->ejecutoSaneamientoDemo = true;
    }

    // =========================================================================
    // REQ #6: .bs-nav-tabs SIN overflow-x-auto + CERO JERGAS + REGLA #15
    // =========================================================================
    public function test_req06_cero_nav_tabs_overflow_x_auto_cero_jerga_y_cero_estructuras_bd_en_ui(): void
    {
        $archivosBlade = File::allFiles(resource_path('views/dashboard'));
        $this->assertNotEmpty($archivosBlade);

        $jergasProhibidas = [
            'bloqueo anti-pares',
            'WYSIWYG',
            'R-PLANTILLA-1',
            'Validación ABAC',
            'Control de Acceso RBAC',
            'Control de Acceso RBAC 3 Niveles',
        ];

        $violacionesReq06 = [];

        foreach ($archivosBlade as $file) {
            $rel = str_replace(resource_path('views/dashboard') . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $contenido = (string) File::get($file->getPathname());

            if (preg_match('/<ul\b[^>]*class="[^"]*bs-nav-tabs[^"]*overflow-x-auto[^"]*"/i', $contenido) === 1) {
                $violacionesReq06[] = "Blade {$rel} conserva `ul class=\"bs-nav-tabs overflow-x-auto\"`.";
            }

            // Extraer marcado fuera de bloques @php ... @endphp y comentarios Blade {{-- ... --}}
            $sinComentarios = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $contenido);
            $sinPhp = (string) preg_replace('/@php\b.*?@endphp/s', '', $sinComentarios);
            $sinPhp = (string) preg_replace('/<\?php.*?\?>/s', '', $sinPhp);

            foreach ($jergasProhibidas as $jerga) {
                if (str_contains($sinPhp, $jerga)) {
                    $violacionesReq06[] = "Blade {$rel} expone jerga técnica prohibida '{$jerga}'.";
                }
            }

            if (preg_match('/\b(vw_[a-z0-9_]+|sp_[a-z0-9_]+|trg_[a-z0-9_]+|plantel_ventana_eje)\b/i', $sinPhp, $mBd) === 1) {
                $violacionesReq06[] = "Blade {$rel} expone nombre interno de BD '{$mBd[1]}' en marcado HTML (Regla #15).";
            }
        }

        // También inspeccionar HTML/JSON renderizado de módulos administrativos clave
        $superAdmin = $this->usuarioPorRol('SUPER_ADMIN');
        $this->actingAs($superAdmin, 'web');

        $endpointsUi = [
            '/institucional/perfil',
            '/dashboard/modulo/directorio-ems',
            '/dashboard/modulo/coordinadores',
            '/dashboard/modulo/docentes-plantel',
            '/dashboard/modulo/estudiantes',
            '/dashboard/modulo/estado-situacional',
            '/dashboard/modulo/reprogramaciones',
            '/dashboard/modulo/banco-reactivos',
            '/dashboard/modulo/tipos-usuario',
            '/dashboard/modulo/usuarios',
            '/dashboard/modulo/bases-oficiales',
            '/dashboard/modulo/cronograma',
            '/dashboard/modulo/comunicados',
            '/dashboard/modulo/fases-convocatoria',
        ];

        foreach ($endpointsUi as $endpoint) {
            $res = $this->get($endpoint);
            $res->assertStatus(200);
            $html = (string) $res->getContent();

            if (preg_match('/<ul\b[^>]*class="[^"]*bs-nav-tabs[^"]*overflow-x-auto[^"]*"/i', $html) === 1) {
                $violacionesReq06[] = "HTML renderizado de {$endpoint} contiene `ul class=\"bs-nav-tabs overflow-x-auto\"`.";
            }

            foreach ($jergasProhibidas as $jerga) {
                if (str_contains($html, $jerga)) {
                    $violacionesReq06[] = "HTML renderizado de {$endpoint} expone jerga prohibida '{$jerga}'.";
                }
            }

            if (preg_match('/\b(vw_[a-z0-9_]+|sp_[a-z0-9_]+|trg_[a-z0-9_]+|plantel_ventana_eje)\b/i', $html, $mBdHtml) === 1) {
                $violacionesReq06[] = "HTML renderizado de {$endpoint} expone identificador interno BD '{$mBdHtml[1]}' (Regla #15).";
            }
        }

        $this->assertSame([], $violacionesReq06, "Violaciones Req #6 detectadas:\n" . implode("\n", $violacionesReq06));
    }

    // =========================================================================
    // REQS #7 & #8: DIRECTOR ITNN PERFIL COMPLETO + CARGO/PLANTEL FIJOS + PROPAGACIÓN
    // =========================================================================
    public function test_req07_req08_director_itnn_perfil_completo_fijo_no_revierte_y_propaga_a_entregables(): void
    {
        $superAdmin = $this->usuarioPorRol('SUPER_ADMIN');
        $this->actingAs($superAdmin, 'web');

        $dirVigente = DB::table('historial_directores_itnn')
            ->where('clave_plantel', '18DIT0005W')
            ->where('vigente', 'S')
            ->orderByDesc('fecha_inicio')
            ->first();
        $this->assertNotNull($dirVigente, 'Debe existir un Director ITNN vigente.');

        $personaOrig = DB::table('personas')->where('curp', $dirVigente->curp_director)->first();
        $firmasOrig = DB::table('usuario_firma_autografa')
            ->where('curp', $dirVigente->curp_director)
            ->get(['codigo_firma', 'activo'])
            ->map(static fn ($r): array => (array) $r)
            ->all();
        $perfilOrig = DB::table('perfil_institucional_itnn')->where('clave_plantel', '18DIT0005W')->first();

        $this->snapshotDirector = [
            'historial' => [
                'clave_plantel'            => $dirVigente->clave_plantel,
                'curp_director'            => $dirVigente->curp_director,
                'fecha_inicio'             => $dirVigente->fecha_inicio,
                'fecha_fin'                => $dirVigente->fecha_fin,
                'nombre_director'          => $dirVigente->nombre_director,
                'cargo_director'           => $dirVigente->cargo_director,
                'correo_institucional'     => $dirVigente->correo_institucional,
                'oficio_designacion'       => $dirVigente->oficio_designacion,
                'ruta_firma_director'      => $dirVigente->ruta_firma_director,
                'ruta_fotografia_director' => $dirVigente->ruta_fotografia_director,
                'cve_estatus_cargo'        => $dirVigente->cve_estatus_cargo,
                'vigente'                  => $dirVigente->vigente,
            ],
            'persona' => $personaOrig ? (array) $personaOrig : null,
            'firmas'  => $firmasOrig,
        ];
        $this->snapshotPerfilItnn = $perfilOrig ? (array) $perfilOrig : null;

        $asent63600 = DB::table('vista_consulta_codigo_postal')->where('codigo_postal', '63600')->first();
        $this->assertNotNull($asent63600);

        // Ataque de manipulación de cargo_director y clave_plantel al editar Director ITNN
        $respEdit = $this->postJson('/institucional/perfil/director-historico/editar', [
            'curp_director'     => $dirVigente->curp_director,
            'fecha_inicio'      => $dirVigente->fecha_inicio,
            'nombre'            => 'DR. ALEJANDRO',
            'primer_apellido'   => 'MENDOZA',
            'segundo_apellido'  => 'VARGAS',
            'codigo_genero'     => 'M',
            'fecha_nacimiento'  => '1975-06-15',
            'telefono_personal' => '3191002030',
            'correo_personal'   => 'alejandro.mendoza@personal.mx',
            'codigo_postal'     => '63600',
            'id_asentamiento'   => (string) $asent63600->id_asentamiento,
            'calle'             => 'AV. INSURGENTES',
            'numero_exterior'   => '125',
            'numero_interior'   => 'A',
            'oficio'            => 'OF-DIR-ITNN-2027-99',
            'cve_estatus_cargo' => 'ACTIVO',
            'cargo_director'    => 'Cargo Inventado',
            'clave_plantel'     => '18TST0001X',
        ]);

        $respEdit->assertStatus(200)->assertJson(['success' => true]);

        $dirActualizado = DB::table('vw_historial_directores_itnn')
            ->where('curp_director', $dirVigente->curp_director)
            ->where('vigente', 'S')
            ->first();
        $this->assertNotNull($dirActualizado);
        $this->assertSame('18DIT0005W', (string) $dirActualizado->clave_plantel, 'El plantel del Director ITNN debe mantenerse fijo en 18DIT0005W.');
        $this->assertSame(
            'Director del Instituto Tecnológico del Norte de Nayarit',
            (string) $dirActualizado->cargo_director,
            'El cargo del Director ITNN debe permanecer fijo ante manipulación del request.'
        );
        $this->assertStringContainsString('ALEJANDRO', strtoupper((string) $dirActualizado->nombre_director));
        $this->assertSame('3191002030', (string) $dirActualizado->telefono_personal);
        $this->assertSame('alejandro.mendoza@personal.mx', (string) $dirActualizado->correo_personal);
        $this->assertSame('63600', (string) $dirActualizado->codigo_postal);
        $this->assertSame((string) $asent63600->id_asentamiento, (string) $dirActualizado->id_asentamiento);
        $this->assertSame('AV. INSURGENTES', (string) $dirActualizado->calle);

        // Guardar perfil institucional inmediatamente después -> NO debe revertir al Director actualizado
        $perfil = DB::table('vw_perfil_institucional_completo')->where('clave_plantel', '18DIT0005W')->first();
        $this->assertNotNull($perfil);

        $respGuardarPerfil = $this->postJson('/institucional/perfil-institucional/guardar', [
            'nombre_oficial'       => (string) $perfil->nombre_oficial,
            'nombre_corto'         => (string) $perfil->nombre_corto,
            'subsistema'           => (string) $perfil->subsistema,
            'tipo_institucion'     => (string) $perfil->tipo_institucion,
            'lema'                 => (string) $perfil->lema,
            'sitio_web'            => (string) $perfil->sitio_web,
            'correo_institucional' => (string) $perfil->correo_institucional,
            'calle'                => (string) $perfil->calle,
            'numero_exterior'      => (string) $perfil->numero_exterior,
            'colonia_comunidad'    => (string) $perfil->colonia_comunidad,
            'municipio'            => (string) $perfil->municipio,
            'estado'               => (string) $perfil->estado,
            'codigo_postal'        => (string) $perfil->codigo_postal,
            'id_asentamiento'      => (string) $perfil->id_asentamiento,
        ]);
        $respGuardarPerfil->assertStatus(200)->assertJson(['success' => true]);

        $dirPostPerfil = DB::table('vw_historial_directores_itnn')
            ->where('curp_director', $dirVigente->curp_director)
            ->where('vigente', 'S')
            ->first();
        $this->assertStringContainsString(
            'ALEJANDRO',
            strtoupper((string) ($dirPostPerfil->nombre_director ?? '')),
            'Guardar /institucional/perfil-institucional/guardar revirtió al Director ITNN recién editado.'
        );

        // Propagación a entregables: Previsualización y PDF de plantilla deben reflejar al nuevo Director ITNN
        $plantillaActiva = DB::table('vw_plantillas_reconocimientos_catalogo')
            ->where('activo', 1)
            ->where('usar_director_vigente', 1)
            ->orderByDesc('version')
            ->first();
        $this->assertNotNull($plantillaActiva);

        $respPrevia = $this->get('/institucional/plantillas/' . $plantillaActiva->codigo_plantilla . '/previsualizar');
        $respPrevia->assertStatus(200);
        $this->assertStringContainsString('ALEJANDRO MENDOZA VARGAS', strtoupper((string) $respPrevia->getContent()));

        $firmantePdf = app(PlantillaDisenoService::class)->resolverFirmantePrincipal($plantillaActiva);
        $this->assertStringContainsString('ALEJANDRO MENDOZA VARGAS', strtoupper((string) $firmantePdf['nombre']));

        $respPdf = $this->get('/institucional/plantillas/' . $plantillaActiva->codigo_plantilla . '/pdf');
        $respPdf->assertStatus(200);
        $pdfBytes = (string) $respPdf->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertStringContainsString('/Encrypt', $pdfBytes);
    }

    // =========================================================================
    // REQ #9: DEMO SEEDING + SCOPED DASHBOARD + REPROGRAMACIONES ADVERSARIAL
    // =========================================================================
    public function test_req09_demo_simulacion_y_ataques_adversariales_reprogramaciones(): void
    {
        // 1. Saneamiento Demo debe re-sembrar evaluaciones y resultados reales para 18DCT0100F
        $this->ejecutoSaneamientoDemo = true;
        DB::select('CALL sp_sanear_cuentas_demo()');

        $demoDir = $this->usuarioPorCurp('DEMO010101HNNSDR02');
        $this->actingAs($demoDir, 'web');

        $respStats = $this->getJson('/admin/stats');
        $respStats->assertStatus(200);
        $this->assertGreaterThan(0, (int) $respStats->json('alumnos'), 'El Director Demo debe ver alumnos Demo.');
        $this->assertGreaterThan(0, (int) $respStats->json('finalizados'), 'El Director Demo debe ver exámenes finalizados Demo.');
        $this->assertGreaterThan(0, (int) $respStats->json('analitica.evaluaciones_psi'), 'El Director Demo debe ver > 0 evaluaciones psicométricas Demo.');

        $respPsiMod = $this->get('/dashboard/modulo/psicometrico-vocacional');
        $respPsiMod->assertStatus(200);
        $htmlPsi = (string) $respPsiMod->getContent();
        $this->assertStringNotContainsString('<div class="ri-empty">', $htmlPsi);
        $this->assertStringContainsString('14 baterías aplicadas', $htmlPsi);
        $this->assertStringContainsString('EV-IQ-DEMO-2027-02', $htmlPsi);

        // 2. Verificar UI de reprogramaciones (.bs-nav-tabs, zero inline <script>, min-w-0 header)
        $bladeReprog = (string) File::get(resource_path('views/dashboard/modulos/seccion_reprogramaciones_y_ventanas.blade.php'));
        $this->assertStringContainsString('class="bs-nav-tabs"', $bladeReprog);
        $this->assertStringContainsString('data-ri-autolist="gridVentanasEje"', $bladeReprog);
        $this->assertStringContainsString('data-ri-autolist="gridReprogramaciones"', $bladeReprog);
        $this->assertStringContainsString('min-w-0 flex-1', $bladeReprog);
        $this->assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)[^>]*>/i', $bladeReprog, 'No debe existir <script> inline en seccion_reprogramaciones_y_ventanas.blade.php');

        // 3. Cross-plantel ABAC Attack: Demo Director (18DCT0100F) intenta solicitar para 18ETC0003C -> 403
        $this->postJson('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'    => '18ETC0003C',
            'codigo_eje'       => 'MAT',
            'codigo_fase'      => 'FASE1LOC',
            'fecha_incidencia' => '2027-05-10',
            'motivo_solicitud' => 'Intento de suplantación cross-plantel en contingencia.',
        ])->assertStatus(403);

        // 4. Invalid Phase Attack -> 422
        $this->postJson('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'    => '18DCT0100F',
            'codigo_eje'       => 'MAT',
            'codigo_fase'      => 'FASE_INEXISTENTE',
            'fecha_incidencia' => '2027-05-10',
            'motivo_solicitud' => 'Solicitud con fase inexistente para probar rechazo.',
        ])->assertStatus(422);

        // 5. Out-of-Range Date Attack -> 422
        $this->postJson('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'    => '18DCT0100F',
            'codigo_eje'       => 'MAT',
            'codigo_fase'      => 'FASE1LOC',
            'fecha_incidencia' => '2024-01-01',
            'motivo_solicitud' => 'Solicitud con fecha fuera de convocatoria 2024-01-01.',
        ])->assertStatus(422);

        // 6. Multi-Eje Same-Second Collision Attack -> 201 con 3 folios únicos <= 50 chars
        $respMulti = $this->postJson('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'    => '18DCT0100F',
            'ejes'             => ['MAT', 'FIS', 'QUI'],
            'codigo_fase'      => 'FASE1LOC',
            'fecha_incidencia' => '2027-05-10',
            'motivo_solicitud' => 'Corte eléctrico simultáneo en 3 ejes durante Fase 1.',
        ]);
        $respMulti->assertStatus(201)->assertJson(['success' => true]);
        $foliosMulti = $respMulti->json('folios');
        $this->assertIsArray($foliosMulti);
        $this->assertCount(3, $foliosMulti);
        $this->assertCount(3, array_unique($foliosMulti), 'Los 3 folios generados en el mismo segundo deben ser únicos.');
        foreach ($foliosMulti as $folioM) {
            $this->assertLessThanOrEqual(50, strlen((string) $folioM));
            $this->assertStringContainsString('18DCT0100F', (string) $folioM);
            $this->assertStringContainsString('FASE1', (string) $folioM);
            $this->reprogramacionesCreadas[] = (string) $folioM;
        }

        // 7. Solicitud con codigo_eje = 'TODOS' -> 201 con folio único <= 50 chars incluyendo TODOS
        $respTodos = $this->postJson('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'    => '18DCT0100F',
            'codigo_eje'       => 'TODOS',
            'codigo_fase'      => 'FASE1LOC',
            'fecha_incidencia' => '2027-05-10',
            'motivo_solicitud' => 'Falla general de internet en todo el plantel durante Fase 1.',
        ]);
        $respTodos->assertStatus(201)->assertJson(['success' => true]);
        $folioTodos = (string) $respTodos->json('codigo_reprogramacion');
        $this->assertNotSame('', $folioTodos);
        $this->assertLessThanOrEqual(50, strlen($folioTodos));
        $this->assertStringContainsString('TODOS', $folioTodos);
        $this->assertNotContains($folioTodos, $foliosMulti);
        $this->reprogramacionesCreadas[] = $folioTodos;

        // 8. Resolver Reprogramación por SUB_ACAD sobre plantel real (no Demo) -> 200 y persiste curp_aprobador + observaciones_aprobador
        $subAcad = $this->usuarioPorRol('SUB_ACAD');
        $this->actingAs($subAcad, 'web');

        $respSubReq = $this->postJson('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'    => '18ETC0010X',
            'codigo_eje'       => 'MAT',
            'codigo_fase'      => 'FASE1LOC',
            'fecha_incidencia' => '2027-05-11',
            'motivo_solicitud' => 'Incidencia eléctrica documentada por plantel participante.',
        ]);
        $respSubReq->assertStatus(201);
        $folioReal = (string) $respSubReq->json('codigo_reprogramacion');
        $this->reprogramacionesCreadas[] = $folioReal;

        $respResolver = $this->postJson('/institucional/reprogramaciones/resolver', [
            'codigo_reprogramacion' => $folioReal,
            'codigo_estado'         => 'APROBADA',
            'fecha_nueva_asignada'  => '2027-05-14 10:00:00',
            'observaciones'         => 'Aprobada por Subdirección Académica bajo protocolo oficial.',
        ]);
        $respResolver->assertStatus(200)->assertJson(['success' => true]);

        $filaResuelta = DB::table('vw_reprogramaciones_ventana')
            ->where('codigo_reprogramacion', $folioReal)
            ->first();
        $this->assertNotNull($filaResuelta);
        $this->assertSame('APROBADA', (string) $filaResuelta->codigo_estado);
        $this->assertSame($subAcad->curp, (string) $filaResuelta->curp_aprobador);
        $this->assertStringContainsString('Aprobada por Subdirección Académica', (string) $filaResuelta->observaciones_aprobador);
    }

    // =========================================================================
    // REQ #10: PERSONAL PLANTEL UNIFIED MODAL + PRIVILEGE ESCALATION + DUPLICATES
    // =========================================================================
    public function test_req10_personal_plantel_bloquea_escalacion_y_duplicados_y_persiste_edicion_integral(): void
    {
        $curpObjetivo = 'DEMO010101HNNSDO05';
        $personaSnap = DB::table('personas')->where('curp', $curpObjetivo)->first();
        $docenteSnap = DB::table('docentes')->where('curp', $curpObjetivo)->first();
        $cuentaSnap = DB::table('cuentas_acceso')->where('curp', $curpObjetivo)->first();
        $rolesSnap = DB::table('usuario_roles')->where('curp', $curpObjetivo)->get()->map(static fn ($r): array => (array) $r)->all();
        $ejesSnap = DB::table('usuario_ejes')->where('curp', $curpObjetivo)->get()->map(static fn ($r): array => (array) $r)->all();
        $convDocSnap = DB::table('convocatoria_docentes_plantel')->where('curp_docente', $curpObjetivo)->get()->map(static fn ($r): array => (array) $r)->all();

        $this->snapshotDemoDocente = [
            'curp'          => $curpObjetivo,
            'persona'       => (array) $personaSnap,
            'docente'       => $docenteSnap ? (array) $docenteSnap : null,
            'cuenta_rol'    => (string) ($cuentaSnap->codigo_rol ?? 'DOC_EMS'),
            'cuenta_correo' => (string) ($cuentaSnap->correo_acceso ?? 'demo.docente@retoiguana.mx'),
            'roles'         => $rolesSnap,
            'ejes'          => $ejesSnap,
            'convDoc'       => $convDocSnap,
        ];
        $this->ejecutoSaneamientoDemo = true;

        $dirEms = $this->usuarioPorCurp('DEMO010101HNNSDR02');
        $this->actingAs($dirEms, 'web');

        // 1. Ataque de escalación de privilegios vía gestionarRolPersonalPlantel (403)
        foreach (['DIR_EMS', 'ADM', 'SUPER_ADMIN'] as $rolProhibido) {
            $this->postJson('/dashboard/planteles-ems/docentes/roles', [
                'curp_objetivo' => $curpObjetivo,
                'codigo_rol'    => $rolProhibido,
                'accion'        => 'asignar',
            ])->assertStatus(403);
        }

        // Ataque de escalación de privilegios vía editarPersonalPlantel roles[] (403)
        $this->postJson('/dashboard/planteles-ems/docentes/editar', [
            'curp_objetivo'   => $curpObjetivo,
            'nombre'          => 'RICARDO',
            'primer_apellido' => 'MENDOZA',
            'correo_acceso'   => 'demo.docente@retoiguana.mx',
            'roles'           => ['SUPER_ADMIN'],
        ])->assertStatus(403);

        // 2. Ataque de roles duplicados / equivalentes (COORD + COORD_EMS y doble DOC_EVAL) -> 422
        $this->postJson('/dashboard/planteles-ems/docentes/editar', [
            'curp_objetivo'   => $curpObjetivo,
            'nombre'          => 'RICARDO',
            'primer_apellido' => 'MENDOZA',
            'correo_acceso'   => 'demo.docente@retoiguana.mx',
            'roles'           => ['COORD', 'COORD_EMS'],
        ])->assertStatus(422);

        $this->postJson('/dashboard/planteles-ems/docentes/editar', [
            'curp_objetivo'   => $curpObjetivo,
            'nombre'          => 'RICARDO',
            'primer_apellido' => 'MENDOZA',
            'correo_acceso'   => 'demo.docente@retoiguana.mx',
            'roles'           => ['DOC_EVAL', 'DOC_EVAL'],
        ])->assertStatus(422);

        // 3. Edición unificada completa (personal + domicilio SEPOMEX + participa_convocatoria + roles[] + ejes[])
        $asent63000 = DB::table('vista_consulta_codigo_postal')->where('codigo_postal', '63000')->first();
        $this->assertNotNull($asent63000);

        $respOk = $this->postJson('/dashboard/planteles-ems/docentes/editar', [
            'curp_objetivo'          => $curpObjetivo,
            'nombre'                 => 'RICARDO EDITADO',
            'primer_apellido'        => 'MENDOZA',
            'segundo_apellido'       => 'TORRES',
            'codigo_genero'          => 'M',
            'fecha_nacimiento'       => '1984-03-10',
            'telefono'               => '3192223344',
            'correo_acceso'          => 'demo.docente@retoiguana.mx',
            'codigo_postal'          => '63000',
            'id_asentamiento'        => (string) $asent63000->id_asentamiento,
            'calle'                  => 'CALLE HIDALGO',
            'numero_exterior'        => '88',
            'numero_interior'        => 'B',
            'especialidad'           => 'Física y Matemáticas',
            'participa_convocatoria' => true,
            'roles'                  => ['DOC_EVAL', 'DOC_ASESOR'],
            'ejes'                   => ['MAT', 'FIS'],
        ]);

        $respOk->assertStatus(200)->assertJson(['success' => true]);

        $personaActualizada = DB::table('personas')->where('curp', $curpObjetivo)->first();
        $this->assertSame('RICARDO EDITADO', (string) $personaActualizada->nombre);
        $this->assertSame('63000', (string) $personaActualizada->codigo_postal);
        $this->assertSame((string) $asent63000->id_asentamiento, (string) $personaActualizada->id_asentamiento);
        $this->assertSame('CALLE HIDALGO', (string) $personaActualizada->calle);

        $rolesActivos = DB::table('vw_rbac_usuario_roles')
            ->where('curp', $curpObjetivo)
            ->where('activo', 1)
            ->pluck('codigo_rol')
            ->all();
        $this->assertContains('DOC_EVAL', $rolesActivos);
        $this->assertContains('DOC_ASESOR', $rolesActivos);

        $ejesAsignados = DB::table('usuario_ejes')
            ->where('curp', $curpObjetivo)
            ->where('activo', 1)
            ->pluck('codigo_eje')
            ->all();
        $this->assertContains('MAT', $ejesAsignados);
        $this->assertContains('FIS', $ejesAsignados);

        $convDoc = DB::table('convocatoria_docentes_plantel')
            ->where('curp_docente', $curpObjetivo)
            ->where('codigo_convocatoria', 'CONV2027')
            ->first();
        $this->assertNotNull($convDoc);
        $this->assertSame('ACT', (string) $convDoc->codigo_estado);
    }

    // =========================================================================
    // REQ #11: BANCO REACTIVOS — HARD LOCK APRO + TRANSICIONES CONTROLADAS + SP LOCK
    // =========================================================================
    public function test_req11_banco_reactivos_bloquea_autoaprobacion_y_blinda_apro_en_controller_y_sp(): void
    {
        $docEms = $this->usuarioPorCurp('DEMO010101HNNSDO05');
        $dptoAcad = $this->usuarioPorRol('DPTO_ACAD');
        $superAdmin = $this->usuarioPorRol('SUPER_ADMIN');

        // 1. DOC_EMS crea reactivo intentando enviarlo activo=true / codigo_estado=APRO -> debe iniciar BORR
        $this->actingAs($docEms, 'web');
        $respCrear = $this->postJson('/dashboard/banco-reactivos/crear', [
            'seccion'              => 'stem',
            'codigo_asignatura'    => 'MAT_ALG',
            'codigo_tipo_pregunta' => 'OPC_UNI',
            'nivel_dificultad'     => 3,
            'planteamiento'        => '¿Cuál es el valor de x en 2x + 4 = 10?',
            'justificacion'        => 'Despeje lineal elemental.',
            'activo'               => true,
            'codigo_estado'        => 'APRO',
            'opciones'             => [
                ['letra_opcion' => 'A', 'texto_opcion' => '2', 'es_correcta' => false],
                ['letra_opcion' => 'B', 'texto_opcion' => '3', 'es_correcta' => true],
                ['letra_opcion' => 'C', 'texto_opcion' => '4', 'es_correcta' => false],
                ['letra_opcion' => 'D', 'texto_opcion' => '5', 'es_correcta' => false],
            ],
        ]);

        $respCrear->assertStatus(201)->assertJson(['success' => true]);
        $clave = (string) $respCrear->json('clave');
        $this->assertNotSame('', $clave);
        $this->reactivosCreados[] = $clave;
        $this->ejecutoSaneamientoDemo = true;

        $estadoInicial = DB::table('vw_reactivos_stem_catalogo')->where('clave', $clave)->value('codigo_estado');
        $this->assertSame('BORR', $estadoInicial, 'Un DOC_EMS nunca debe poder crear un reactivo directamente en estado APRO.');

        // 2. DOC_EMS intenta auto-aprobarse vía /actualizar (activo=true) -> sigue BORR
        $this->postJson('/dashboard/banco-reactivos/' . $clave . '/actualizar', [
            'seccion'       => 'stem',
            'planteamiento' => '¿Cuál es el valor de x en 2x + 4 = 10? (editado)',
            'activo'        => true,
            'opciones'      => [
                ['letra_opcion' => 'A', 'texto_opcion' => '2', 'es_correcta' => false],
                ['letra_opcion' => 'B', 'texto_opcion' => '3', 'es_correcta' => true],
            ],
        ])->assertStatus(200);
        $this->assertSame('BORR', DB::table('vw_reactivos_stem_catalogo')->where('clave', $clave)->value('codigo_estado'));

        // 3. DOC_EMS intenta auto-aprobarse vía /transicionar-estado -> APRO => 403
        $this->postJson('/dashboard/banco-reactivos/' . $clave . '/transicionar-estado', [
            'nuevo_estado' => 'APRO',
        ])->assertStatus(403);
        $this->assertSame('BORR', DB::table('vw_reactivos_stem_catalogo')->where('clave', $clave)->value('codigo_estado'));

        // 4. DOC_EMS envía propio borrador BORR -> REVI => 200
        $this->postJson('/dashboard/banco-reactivos/' . $clave . '/transicionar-estado', [
            'nuevo_estado' => 'REVI',
        ])->assertStatus(200);
        $this->assertSame('REVI', DB::table('vw_reactivos_stem_catalogo')->where('clave', $clave)->value('codigo_estado'));

        // 5. DPTO_ACAD aprueba REVI -> APRO => 200
        $this->actingAs($dptoAcad, 'web');
        $this->postJson('/dashboard/banco-reactivos/' . $clave . '/transicionar-estado', [
            'nuevo_estado' => 'APRO',
        ])->assertStatus(200);
        $this->assertSame('APRO', DB::table('vw_reactivos_stem_catalogo')->where('clave', $clave)->value('codigo_estado'));

        // 6. LOCKED EDIT ATTACK: DOC_EMS y SUPER_ADMIN intentan editar reactivo APRO -> AMBOS 403
        $this->actingAs($docEms, 'web');
        $this->postJson('/dashboard/banco-reactivos/' . $clave . '/actualizar', [
            'seccion'       => 'stem',
            'planteamiento' => 'Mutación ilegal por docente sobre reactivo aprobado',
        ])->assertStatus(403);

        $this->actingAs($superAdmin, 'web');
        $this->postJson('/dashboard/banco-reactivos/' . $clave . '/actualizar', [
            'seccion'       => 'stem',
            'planteamiento' => 'Mutación ilegal incluso por SUPER_ADMIN sobre reactivo aprobado',
        ])->assertStatus(403);

        // 7. SP HARD LOCK ATTACK: Invocación directa de sp_actualizar_reactivo_stem sobre APRO debe lanzar SQLSTATE 45000
        $lanzo45000 = false;
        try {
            DB::statement('CALL sp_actualizar_reactivo_stem(?, ?, NULL, NULL, 2, ?, ?)', [
                $clave,
                'Intento directo de bypass a BD sobre reactivo APRO',
                'APRO',
                'OPC_UNI',
            ]);
        } catch (QueryException $e) {
            $lanzo45000 = str_contains($e->getMessage(), '45000') || str_contains($e->getMessage(), '1644');
        }
        $this->assertTrue($lanzo45000, 'sp_actualizar_reactivo_stem debe lanzar SQLSTATE 45000 al intentar mutar un reactivo APRO.');
    }

    // =========================================================================
    // REQ #12: CONSISTENCIA TOTAL DE CONVOCATORIA ENTRE PORTAL Y MÓDULOS
    // =========================================================================
    public function test_req12_consistencia_total_conv2027_casos_no_previstos_y_cero_circular_falsa(): void
    {
        $convActiva = DB::table('vw_convocatorias_activas')->where('activo', 1)->orderByDesc('anio')->first();
        $this->assertNotNull($convActiva);
        $this->assertSame('CONV2027', (string) $convActiva->codigo_convocatoria);

        // Rutas públicas
        foreach (['/', '/convocatoria', '/cronograma'] as $rutaPublica) {
            $resp = $this->get($rutaPublica);
            $resp->assertStatus(200);
            $html = (string) $resp->getContent();
            $this->assertStringNotContainsString('COM-2027-012', $html, "Circular inventada detectada en {$rutaPublica}.");
            $this->assertStringContainsString((string) $convActiva->nombre, $html, "Falta nombre de convocatoria activa en {$rutaPublica}.");
        }

        // Confirmar que /convocatoria y /dashboard/modulo/bases-oficiales contienen reglas, evaluación, reconocimientos y Casos No Previstos
        $superAdmin = $this->usuarioPorRol('SUPER_ADMIN');
        $this->actingAs($superAdmin, 'web');

        $htmlConvPub = (string) $this->get('/convocatoria')->assertStatus(200)->getContent();
        $htmlBasesMod = (string) $this->get('/dashboard/modulo/bases-oficiales')->assertStatus(200)->getContent();
        $htmlCronPub = (string) $this->get('/cronograma')->assertStatus(200)->getContent();
        $htmlComMod = (string) $this->get('/dashboard/modulo/comunicados')->assertStatus(200)->getContent();
        $htmlFasesMod = (string) $this->get('/dashboard/modulo/cronograma')->assertStatus(200)->getContent();

        $alumnoCron = $this->usuarioPorCurp('DEMO010101HNNSAL01');
        $this->actingAs($alumnoCron, 'web');
        $htmlHitosMod = (string) $this->get('/dashboard/modulo/cronograma')->assertStatus(200)->getContent();

        foreach ([$htmlConvPub, $htmlBasesMod] as $docBases) {
            $this->assertStringContainsString('Comité Académico', $docBases);
            $this->assertStringContainsString('Comité Organizador', $docBases);
            $this->assertStringContainsString('Casos No Previstos', $docBases);
            $this->assertStringContainsString('90 minutos', $docBases);
            $this->assertStringContainsString('doble árbitro', mb_strtolower($docBases, 'UTF-8') === '' ? $docBases : $docBases);
            $this->assertStringContainsString('Reconocimiento', $docBases);
        }

        // Consistencia de fechas clave de CONV2027 entre portal y módulos
        foreach ([$htmlConvPub, $htmlCronPub, $htmlHitosMod] as $docFechas) {
            $this->assertMatchesRegularExpression('/01\s*feb|01\/02\/2027|2027-02-01/i', $docFechas);
            $this->assertMatchesRegularExpression('/30\s*abr|30\/04\/2027|2027-04-30/i', $docFechas);
            $this->assertMatchesRegularExpression('/17\s*jun|17\/06\/2027|2027-06-17/i', $docFechas);
            $this->assertMatchesRegularExpression('/18\s*jun|18\/06\/2027|2027-06-18/i', $docFechas);
        }

        $this->assertStringNotContainsString('COM-2027-012', $htmlComMod);
        $this->assertStringNotContainsString('COM-2027-012', $htmlBasesMod);
        $this->assertStringNotContainsString('COM-2027-012', $htmlHitosMod);
    }
}
