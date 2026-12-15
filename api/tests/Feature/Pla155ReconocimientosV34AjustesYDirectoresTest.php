<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\LedgerBookService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Suite integral PLA-155:
 * (a) Plantillas Oficiales en Ajustes y fuera de Perfil Institucional.
 * (b) Directores del Plantel limpio sin tarjetas superiores ni tecnicismos de BD.
 * (c) Flujo completo Generador de Reconocimientos v3.4 (Estudio Visual, guardar, clonar,
 *     congelar HTTP 423, asignar convocatoria, Libro Maestro idempotente 25/hoja,
 *     PDF/HTML protegido DRM sin fuga de clave ni CURP, /verificar-documento/{codigo}
 *     VIGENTE / RECTIFICADO / NO VÁLIDO, render Estudio Visual v3.4 sin onclick=).
 * (d) /login y landing-home intactos.
 */
final class Pla155ReconocimientosV34AjustesYDirectoresTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->assertNotNull($user, 'Debe existir un usuario SUPER_ADMIN o ADM en la BD de pruebas.');

        return $user;
    }

    public function test_a_plantillas_oficiales_en_ajustes_y_fuera_de_perfil_institucional(): void
    {
        $sidebar = File::get(resource_path('views/partials/dashboard-sidebar.blade.php'));
        $this->assertStringContainsString("'modulo' => 'plantillas-documentos'", $sidebar);
        $this->assertStringContainsString("'titulo' => 'Plantillas Oficiales'", $sidebar);

        $perfilBlade = File::get(resource_path('views/dashboard/perfil_institucional/formulario.blade.php'));
        $this->assertStringNotContainsString('id="tab-btn-plantillas"', $perfilBlade);
        $this->assertStringNotContainsString('id="seccion-plantillas"', $perfilBlade);

        $plantillasBlade = File::get(resource_path('views/dashboard/modulos/seccion_plantillas_documentos.blade.php'));
        $this->assertStringContainsString('Abrir Estudio Visual v3.4', $plantillasBlade);
        $this->assertStringContainsString("route('reconocimientos.estudio')", $plantillasBlade);
        $this->assertStringContainsString('Portal Verificación QR', $plantillasBlade);
        $this->assertStringContainsString("route('verificar.documento')", $plantillasBlade);
    }

    public function test_b_directores_del_plantel_limpio_sin_tarjetas_superiores_ni_tecnicismos(): void
    {
        $perfilBlade = File::get(resource_path('views/dashboard/perfil_institucional/formulario.blade.php'));

        $posInicio = strpos($perfilBlade, 'id="seccion-autoridades"');
        $this->assertNotFalse($posInicio, 'Debe existir la sección #seccion-autoridades.');

        $posFin = strpos($perfilBlade, '</form>', $posInicio);
        $this->assertNotFalse($posFin);
        $seccionAutoridades = substr($perfilBlade, $posInicio, $posFin - $posInicio);

        $this->assertStringContainsString('Directores del Plantel', $seccionAutoridades);
        $this->assertStringContainsString('tablaHistorialDirectoresBD', $seccionAutoridades);

        // Cero tecnicismos internos de BD (Regla #15)
        foreach (['vw_', 'sp_', 'trg_', 'fn_', 'SELECT ', 'AUTO_INCREMENT', 'KPI'] as $prohibido) {
            $this->assertStringNotContainsString(
                $prohibido,
                $seccionAutoridades,
                "La sección Directores del Plantel no debe exponer tecnicismos [{$prohibido}]."
            );
        }
    }

    public function test_c_estudio_visual_v34_render_sin_inline_js_y_control_de_acceso(): void
    {
        $admin = $this->obtenerSuperAdmin();

        $resp = $this->actingAs($admin)->get(route('reconocimientos.estudio'));
        $resp->assertOk();

        $html = (string) $resp->getContent();
        $this->assertStringContainsString('Estudio Visual v3.4', $html);
        $this->assertStringContainsString('1. Inicio', $html);
        $this->assertStringContainsString('2. Insertar', $html);
        $this->assertStringContainsString('3. Campos Dinámicos', $html);
        $this->assertStringContainsString('4. Diseño y Seguridad', $html);
        $this->assertStringContainsString('5. Vista y Pre-Flight', $html);
        $this->assertStringContainsString('estudio-visual-v34.css', $html);
        $this->assertStringContainsString('estudio-visual-v34.js', $html);

        // Cero inline JS inseguro (CSP estricto)
        $this->assertStringNotContainsString('onclick=', strtolower($html));
        $this->assertStringNotContainsString('onchange=', strtolower($html));

        // 17 tipografías en selector
        foreach (['Montserrat', 'Cinzel', 'Playfair Display', 'Great Vibes', 'JetBrains Mono'] as $fuente) {
            $this->assertStringContainsString($fuente, $html);
        }

        // Un alumno no puede abrir el Estudio Visual v3.4
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if ($alumno) {
            $this->actingAs($alumno)
                ->get(route('reconocimientos.estudio'))
                ->assertForbidden();
        }
    }

    public function test_c_flujo_completo_v34_drm_libro_maestro_25_por_hoja_y_portal_qr(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $tipoDoc = DB::table('vw_cat_tipos_documento_expedido')->where('activo', 1)->first();
        $conv = DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->first();

        $this->assertNotNull($tipoDoc, 'Debe existir al menos un tipo de documento activo.');
        $this->assertNotNull($conv, 'Debe existir al menos una convocatoria en vw_convocatorias_catalogo.');

        DB::beginTransaction();

        try {
            // 1. Guardar plantilla con table_block border_mode=none y span.dyn-token
            $schema = [
                'version' => '3.4.0',
                'elements' => [
                    [
                        'id' => 'txt_titulo',
                        'type' => 'text_block',
                        'x_mm' => 20,
                        'y_mm' => 24,
                        'w_mm' => 235,
                        'h_mm' => 18,
                        'align' => 'center',
                        'html' => 'Reconocimiento para <span class="dyn-token" style="font-weight:700;color:#1B396A;">{{destinatario.nombre_completo}}</span>',
                    ],
                    [
                        'id' => 'tbl_clean',
                        'type' => 'table_block',
                        'x_mm' => 20,
                        'y_mm' => 70,
                        'w_mm' => 235,
                        'h_mm' => 30,
                        'border_mode' => 'none',
                        'border_style' => 'solid',
                        'border_width_mm' => 0.35,
                        'border_color_outer' => '#1B396A',
                        'border_color_inner' => '#94A3B8',
                        'cell_padding_mm' => 2,
                        'rows' => [
                            [
                                'cells' => [
                                    ['type' => 'rich_text', 'html' => '{{plantel.nombre_oficial}}'],
                                    ['type' => 'logo', 'label' => 'LOGO ITNN'],
                                    ['type' => 'qr'],
                                ],
                            ],
                        ],
                    ],
                ],
            ];

            $saveResp = $this->actingAs($admin)->postJson('/api/reconocimientos/v34/plantillas', [
                'titulo' => 'Diploma Oficial PLA-155 QA',
                'codigo_tipo_documento' => (string) $tipoDoc->codigo_tipo_documento,
                'codigo_convocatoria' => (string) $conv->codigo_convocatoria,
                'anio_evento' => 2027,
                'papel_codigo' => 'CARTA',
                'orientacion' => 'H',
                'color_fondo' => '#FFFFFF',
                'borde_decorativo' => true,
                'global_style_json' => [
                    'font_family' => 'Montserrat, sans-serif',
                    'font_size_pt' => 11,
                    'color' => '#1B396A',
                ],
                'schema_json' => $schema,
            ]);

            $saveResp->assertOk()->assertJsonPath('success', true);
            $plantillaId = (string) $saveResp->json('data.id');
            $idPlantilla = (string) $saveResp->json('data.id_plantilla');
            $this->assertSame(26, strlen($plantillaId));
            $this->assertStringStartsWith('PLT-ITNN-2027-', $idPlantilla);

            // 2. Clonar plantilla -> nuevo id_plantilla y nueva credencial DRM
            $cloneResp = $this->actingAs($admin)->postJson("/api/reconocimientos/v34/plantillas/{$plantillaId}/clonar", [
                'titulo' => 'Diploma Oficial PLA-155 Clon',
            ]);
            $cloneResp->assertCreated()->assertJsonPath('success', true);
            $clonIdPlantilla = (string) $cloneResp->json('data.id_plantilla');
            $this->assertNotSame($idPlantilla, $clonIdPlantilla);

            // 3. Publicar versión congelada -> intento posterior de edición retorna HTTP 423
            $pubResp = $this->actingAs($admin)->postJson("/api/reconocimientos/v34/plantillas/{$plantillaId}/publicar", [
                'congelar' => true,
            ]);
            $pubResp->assertCreated()->assertJsonPath('success', true);
            $versionId = (string) $pubResp->json('version.id');
            $this->assertSame(26, strlen($versionId));

            $lockedResp = $this->actingAs($admin)->postJson('/api/reconocimientos/v34/plantillas', [
                'id' => $plantillaId,
                'titulo' => 'Intento editar congelada',
                'codigo_tipo_documento' => (string) $tipoDoc->codigo_tipo_documento,
                'schema_json' => $schema,
            ]);
            $lockedResp->assertStatus(423);

            // 4. Asignar a convocatoria
            $assignResp = $this->actingAs($admin)->postJson('/api/reconocimientos/v34/convocatorias/asignar', [
                'codigo_convocatoria' => (string) $conv->codigo_convocatoria,
                'codigo_tipo_documento' => (string) $tipoDoc->codigo_tipo_documento,
                'plantilla_id' => $plantillaId,
                'plantilla_version_id' => $versionId,
            ]);
            $assignResp->assertCreated()->assertJsonPath('success', true);

            // 5. Exportar PDF protegido y HTML protegido offline sin exponer clave DRM ni CURP
            $drmClaveResp = $this->actingAs($admin)->getJson("/api/reconocimientos/v34/plantillas/{$plantillaId}/drm-clave");
            $drmClaveResp->assertOk();
            $claveDrmReal = (string) $drmClaveResp->json('drm_owner_password');
            $this->assertStringStartsWith("UNLOCK@{$idPlantilla}#", $claveDrmReal);

            $pdfResp = $this->actingAs($admin)->get("/api/reconocimientos/v34/plantillas/{$plantillaId}/pdf-protegido");
            $pdfResp->assertOk();
            $pdfBytes = (string) $pdfResp->getContent();
            $this->assertStringStartsWith('%PDF-', $pdfBytes);
            $this->assertStringNotContainsString($claveDrmReal, $pdfBytes);

            $htmlResp = $this->actingAs($admin)->get("/api/reconocimientos/v34/plantillas/{$plantillaId}/html-protegido");
            $htmlResp->assertOk();
            $htmlContent = (string) $htmlResp->getContent();
            $this->assertStringContainsString('sha256Pure', $htmlContent);
            $this->assertStringContainsString('OWNER_HASH', $htmlContent);
            $this->assertStringNotContainsString($claveDrmReal, $htmlContent);
            $this->assertStringNotContainsString('UNLOCK@', $htmlContent);

            // 6. Libro Maestro idempotente + corte automático de 25 registros/hoja
            $ledger = app(LedgerBookService::class);
            $codigoLibroTest = 'LIBRO-QA155-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $curpPrueba = (string) ($admin->curp ?? '');
            $this->assertSame(18, strlen($curpPrueba), 'El usuario admin debe tener CURP válida de 18 caracteres.');
            $primeraEmision = null;
            $emision26 = null;

            for ($i = 1; $i <= 26; $i++) {
                $folios = $ledger->construirFolios('QA', 2027, "{$codigoLibroTest}-{$i}");
                $asiento = $ledger->asentarEmision([
                    'codigo_libro' => $codigoLibroTest,
                    'anio' => 2027,
                    'plantilla_version_id' => $versionId,
                    'codigo_convocatoria' => (string) $conv->codigo_convocatoria,
                    'participante_curp' => $i === 1 ? $curpPrueba : null,
                    'folio_principal' => $folios['folio_principal'],
                    'folio_hex_completo' => $folios['folio_hex_completo'],
                    'codigo_corto_qr' => $folios['codigo_corto_qr'],
                    'llave_unicidad_activa' => hash('sha256', "{$codigoLibroTest}|{$i}"),
                    'datos_hidratados' => [
                        'destinatario' => ['nombre_completo' => "Participante QA {$i}"],
                        'plantel' => ['nombre_oficial' => 'Plantel QA ITNN'],
                    ],
                    'pdf_storage_path' => "private/emisiones/qa_{$i}.pdf",
                    'sha256_documento' => hash('sha256', "doc-qa-{$i}"),
                    'drm_engine' => 'dompdf_fallback',
                    'emitido_por' => (string) ($admin->curp ?? ''),
                ]);

                if ($i === 1) {
                    $primeraEmision = $asiento;
                    $this->assertSame(1, (int) ($asiento['numero_hoja'] ?? 0));
                    $this->assertSame(1, (int) ($asiento['numero_registro_en_hoja'] ?? 0));
                }
                if ($i === 25) {
                    $this->assertSame(1, (int) ($asiento['numero_hoja'] ?? 0));
                    $this->assertSame(25, (int) ($asiento['numero_registro_en_hoja'] ?? 0));
                }
                if ($i === 26) {
                    $emision26 = $asiento;
                    $this->assertSame(2, (int) ($asiento['numero_hoja'] ?? 0));
                    $this->assertSame(1, (int) ($asiento['numero_registro_en_hoja'] ?? 0));
                }
            }

            $this->assertNotNull($primeraEmision);
            $this->assertNotNull($emision26);

            // Idempotencia: reintentar con la misma llave_unicidad_activa retorna el mismo ID sin duplicar
            $foliosDup = $ledger->construirFolios('QA', 2027, "{$codigoLibroTest}-dup");
            $reintento = $ledger->asentarEmision([
                'codigo_libro' => $codigoLibroTest,
                'anio' => 2027,
                'plantilla_version_id' => $versionId,
                'codigo_convocatoria' => (string) $conv->codigo_convocatoria,
                'participante_curp' => $curpPrueba,
                'folio_principal' => $foliosDup['folio_principal'],
                'folio_hex_completo' => $foliosDup['folio_hex_completo'],
                'codigo_corto_qr' => $foliosDup['codigo_corto_qr'],
                'llave_unicidad_activa' => hash('sha256', "{$codigoLibroTest}|1"),
                'datos_hidratados' => ['destinatario' => ['nombre_completo' => 'Participante QA 1']],
                'pdf_storage_path' => 'private/emisiones/qa_1_dup.pdf',
                'sha256_documento' => hash('sha256', 'doc-qa-1-dup'),
                'drm_engine' => 'dompdf_fallback',
                'emitido_por' => (string) ($admin->curp ?? ''),
            ]);
            $this->assertSame((string) $primeraEmision['emision_id'], (string) ($reintento['emision_id'] ?? ''));
            $this->assertSame(1, (int) ($reintento['ya_existia'] ?? 0));

            // 7. Portal público /verificar-documento/{codigo} -> VIGENTE, RECTIFICADO, NO VÁLIDO sin CURP ni DRM
            $folioVigente = (string) $primeraEmision['folio_principal'];

            $qrVigenteApi = $this->getJson("/api/public/verificar-documento/{$folioVigente}");
            $qrVigenteApi->assertOk()->assertJsonPath('dictamen', 'VIGENTE');
            $this->assertStringNotContainsString($curpPrueba, (string) $qrVigenteApi->getContent());
            $this->assertStringNotContainsString($claveDrmReal, (string) $qrVigenteApi->getContent());

            $qrVigenteWeb = $this->get("/verificar-documento/{$folioVigente}");
            $qrVigenteWeb->assertOk();
            $this->assertStringContainsString('DICTAMEN: VIGENTE', (string) $qrVigenteWeb->getContent());
            $this->assertStringNotContainsString($curpPrueba, (string) $qrVigenteWeb->getContent());

            // Rectificar y verificar dictamen RECTIFICADO
            $ledger->registrarRectificacion(
                (string) $primeraEmision['emision_id'],
                (string) $emision26['emision_id'],
                'Corrección ortográfica en acta QA PLA-155',
                ['campo' => 'nombre_completo'],
                (string) ($admin->curp ?? '')
            );

            $qrRectApi = $this->getJson("/api/public/verificar-documento/{$folioVigente}");
            $qrRectApi->assertOk()->assertJsonPath('dictamen', 'RECTIFICADO');

            $qrRectWeb = $this->get("/verificar-documento/{$folioVigente}");
            $qrRectWeb->assertOk();
            $this->assertStringContainsString('DICTAMEN: RECTIFICADO', (string) $qrRectWeb->getContent());

            // Folio inexistente -> NO VÁLIDO
            $folioInvalido = 'RI-2099-NOEX-' . strtoupper(Str::random(6));
            $this->getJson("/api/public/verificar-documento/{$folioInvalido}")
                ->assertOk()
                ->assertJsonPath('dictamen', 'NO VÁLIDO');

            $qrInvalidoWeb = $this->get("/verificar-documento/{$folioInvalido}");
            $qrInvalidoWeb->assertOk();
            $this->assertStringContainsString('DICTAMEN: NO VÁLIDO', (string) $qrInvalidoWeb->getContent());
        } finally {
            DB::rollBack();
        }
    }

    public function test_d_login_y_landing_home_intactos(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $this->assertStringContainsString('id="body-home-content"', (string) $home->getContent());

        $login = $this->get('/login');
        $login->assertOk();
        $htmlLogin = (string) $login->getContent();
        $this->assertStringContainsString('login-shell', $htmlLogin);
        $this->assertStringContainsString('inputIdentificador', $htmlLogin);
        $this->assertStringContainsString('inputPassword', $htmlLogin);
    }
}
