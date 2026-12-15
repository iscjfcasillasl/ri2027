<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\LedgerBookService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PLA-157 · Suite de verificación integral:
 * - Bloque B: Plantillas Combo, Publicaciones (pública + privada con audiencias),
 *   guarda anti-fuga Landing, Transactional Outbox sin CURP/DRM, RBAC 403 a ALUM/DIR_EMS
 *   y render CSP-safe de `/dashboard/publicaciones`.
 * - Brechas Bloque A: Catálogos A-01 (HALF_LETTER/LEGAL/FULL_HEX/BASE36/tipos),
 *   Rectificación A-02, Firmantes A-03 y Alias 301 `/validar-folio/{folio}` A-06.
 */
class Pla157PublicacionesComboYBrechasATest extends TestCase
{
    /** @var list<string> */
    private array $combosCreados = [];

    /** @var list<string> */
    private array $publicacionesCreadas = [];

    /** @var list<string> */
    private array $emisionesCreadas = [];

    /** @var list<string> */
    private array $autoridadesCreadas = [];

    protected function tearDown(): void
    {
        foreach ($this->publicacionesCreadas as $pubId) {
            DB::statement('DELETE FROM notification_outbox WHERE referencia_id = ?', [$pubId]);
            DB::statement('DELETE FROM pub_auditoria_eventos WHERE publicacion_id = ?', [$pubId]);
            DB::statement('DELETE FROM pub_audiencia_objetivos WHERE publicacion_id = ?', [$pubId]);
            DB::statement('DELETE FROM pub_publicaciones WHERE id = ?', [$pubId]);
        }

        foreach ($this->combosCreados as $comboId) {
            DB::statement('DELETE FROM pub_plantillas_combo WHERE id = ?', [$comboId]);
        }

        foreach ($this->emisionesCreadas as $emisionId) {
            DB::statement('DELETE FROM doc_bitacora_accesos WHERE emision_id = ?', [$emisionId]);
            DB::statement('DELETE FROM doc_actas_rectificacion WHERE emision_original_id = ?', [$emisionId]);
            DB::statement('DELETE FROM doc_emisiones_reconocimientos WHERE id = ?', [$emisionId]);
        }

        foreach ($this->autoridadesCreadas as $autId) {
            DB::statement('DELETE FROM doc_plantilla_firmantes WHERE autoridad_id = ?', [$autId]);
            DB::statement('DELETE FROM cat_autoridades_firmantes WHERE id = ?', [$autId]);
        }

        parent::tearDown();
    }

    private function obtenerUsuarioPorRol(string $rol): User
    {
        $user = User::where('codigo_rol', $rol)->where('activo', 1)->first();
        if (! $user) {
            $user = User::where('codigo_rol', $rol)->first();
        }
        $this->assertNotNull($user, "Debe existir un usuario con rol {$rol} en reto_iguanas_v2.");
        return $user;
    }

    public function test_bloque_b_crear_combo_y_publicacion_publica_y_privada_con_outbox_sin_curp(): void
    {
        $admin = $this->obtenerUsuarioPorRol('SUPER_ADMIN');
        $alum = $this->obtenerUsuarioPorRol('ALUM');
        $plantel = DB::table('vw_planteles_activos')->first();
        $clavePlantel = $plantel ? (string) $plantel->clave_plantel : '18DTA0107Z';

        // 1. Crear Plantilla Combo como SUPER_ADMIN
        $codigoCombo = 'COMBO-T157-' . strtoupper(substr((string) Str::ulid(), -6));
        $respCombo = $this->actingAs($admin, 'web')->postJson('/api/v1/publications/combos', [
            'codigo_combo' => $codigoCombo,
            'tipo_publicacion_cod' => 'COMUNICADO_ACADEMICO',
            'nombre' => 'Combo Prueba PLA-157',
            'estilo_miniatura_cod' => 'BLUR_TRANSLUCIDO',
            'color_acento_hex' => '#0F766E',
        ]);

        $respCombo->assertStatus(201)->assertJsonPath('success', true);
        $comboId = (string) $respCombo->json('combo.id');
        $this->assertNotSame('', $comboId);
        $this->combosCreados[] = $comboId;

        // 2. Crear publicación PÚBLICA para Landing-Home y aprobarla
        $respPubPublica = $this->actingAs($admin, 'web')->postJson('/api/v1/publications', [
            'tipo_publicacion_cod' => 'COMUNICADO_ACADEMICO',
            'combo_id' => $comboId,
            'audiencia_cod' => 'TODOS_PUBLICO',
            'mostrar_en_landing_home' => true,
            'enviar_correo_privado' => false,
            'departamento_emisor_cod' => 'DIR_ITNN',
            'titulo' => 'Aviso Público PLA-157 Reto Iguana',
            'subtitulo' => 'Difusión oficial en portada',
            'resumen_corto' => 'Resumen institucional de prueba.',
            'content_schema_json' => [
                'bloques' => [
                    ['id' => 'b1', 'tipo' => 'PARRAFO', 'html' => '<p>Comunicado público verificado.<script>alert(1)</script></p>'],
                    ['id' => 'b2', 'tipo' => 'BOTON_CTA', 'texto' => 'Ver panel', 'url' => '/dashboard'],
                ],
            ],
        ]);

        $respPubPublica->assertStatus(201)->assertJsonPath('success', true);
        $pubPublicaId = (string) $respPubPublica->json('publicacion.id');
        $this->publicacionesCreadas[] = $pubPublicaId;

        // Confirmar sanitización XSS en PARRAFO
        $this->assertStringNotContainsString('<script>', (string) $respPubPublica->json('publicacion.content_schema_json'));

        $respAprobarPublica = $this->actingAs($admin, 'web')->postJson("/api/v1/publications/{$pubPublicaId}/approve", [
            'mostrar_en_landing_home' => true,
        ]);
        $respAprobarPublica->assertStatus(200)
            ->assertJsonPath('publicacion.estado_cod', 'PUBLICADA')
            ->assertJsonPath('publicacion.mostrar_en_landing_home', 1);

        $enLanding = DB::table('vw_publicaciones_landing_home')->where('id', $pubPublicaId)->first();
        $this->assertNotNull($enLanding, 'La publicación pública aprobada debe aparecer en vw_publicaciones_landing_home.');

        // 3. Validar guarda anti-fuga: audiencia no pública con mostrar_en_landing_home = true debe retornar 422
        $respFuga = $this->actingAs($admin, 'web')->postJson('/api/v1/publications', [
            'tipo_publicacion_cod' => 'MENSAJE_PRIVADO',
            'audiencia_cod' => 'PRIVADO_CORREO',
            'mostrar_en_landing_home' => true,
            'enviar_correo_privado' => true,
            'titulo' => 'Intento de fuga a landing',
            'content_schema_json' => ['bloques' => [['id' => 'b1', 'tipo' => 'PARRAFO', 'html' => '<p>Privado</p>']]],
        ]);
        $respFuga->assertStatus(422);

        // 4. Crear publicación PRIVADA con objetivos (USUARIO_CURP + PLANTEL) y aprobar -> verificar Outbox sin CURP
        $respPrivada = $this->actingAs($admin, 'web')->postJson('/api/v1/publications', [
            'tipo_publicacion_cod' => 'MENSAJE_PRIVADO',
            'audiencia_cod' => 'PRIVADO_CORREO',
            'mostrar_en_landing_home' => false,
            'enviar_correo_privado' => true,
            'departamento_emisor_cod' => 'SUB_ACAD',
            'titulo' => 'Mensaje Privado PLA-157',
            'resumen_corto' => 'Notificación confidencial CID.',
            'content_schema_json' => [
                'bloques' => [
                    ['id' => 'b1', 'tipo' => 'PARRAFO', 'html' => '<p>Indicaciones privadas para participante.</p>'],
                ],
            ],
            'objetivos' => [
                ['tipo' => 'USUARIO_CURP', 'clave' => (string) $alum->curp],
                ['tipo' => 'PLANTEL', 'clave' => $clavePlantel],
            ],
        ]);

        $respPrivada->assertStatus(201)->assertJsonPath('success', true);
        $pubPrivadaId = (string) $respPrivada->json('publicacion.id');
        $this->publicacionesCreadas[] = $pubPrivadaId;

        $respAprobarPrivada = $this->actingAs($admin, 'web')->postJson("/api/v1/publications/{$pubPrivadaId}/approve", [
            'mostrar_en_landing_home' => false,
            'destinatarios_correo' => ['notificacion.pla157@itnn.edu.mx'],
        ]);
        $respAprobarPrivada->assertStatus(200)->assertJsonPath('publicacion.estado_cod', 'PUBLICADA');
        $this->assertGreaterThanOrEqual(1, (int) $respAprobarPrivada->json('publicacion.outbox_encolados'));

        // Verificar que la publicación privada JAMÁS aparece en vw_publicaciones_landing_home
        $this->assertNull(DB::table('vw_publicaciones_landing_home')->where('id', $pubPrivadaId)->first());

        // Verificar Outbox libre de CURP y clave DRM
        $outboxRow = DB::table('vw_notification_outbox')
            ->where('referencia_id', $pubPrivadaId)
            ->where('destinatario_email', 'notificacion.pla157@itnn.edu.mx')
            ->first();
        $this->assertNotNull($outboxRow, 'Debe haberse encolado el registro en notification_outbox.');
        $this->assertSame('PENDIENTE', (string) $outboxRow->estado_envio_cod);
        $this->assertStringNotContainsString((string) $alum->curp, (string) $outboxRow->payload_json);
        $this->assertStringNotContainsString('drm_owner_password', strtolower((string) $outboxRow->payload_json));
    }

    public function test_bloque_b_rbac_bloquea_403_a_alum_y_dir_ems_en_mutaciones(): void
    {
        $alum = $this->obtenerUsuarioPorRol('ALUM');
        $dirEms = $this->obtenerUsuarioPorRol('DIR_EMS');

        $payload = [
            'tipo_publicacion_cod' => 'COMUNICADO_ACADEMICO',
            'audiencia_cod' => 'TODOS_PUBLICO',
            'titulo' => 'Intento no autorizado',
            'content_schema_json' => ['bloques' => [['id' => 'b1', 'tipo' => 'PARRAFO', 'html' => '<p>Test</p>']]],
        ];

        $this->actingAs($alum, 'web')->postJson('/api/v1/publications', $payload)->assertStatus(403);
        $this->actingAs($dirEms, 'web')->postJson('/api/v1/publications', $payload)->assertStatus(403);

        $this->actingAs($alum, 'web')->postJson('/api/v1/publications/combos', [
            'codigo_combo' => 'NO-AUTH',
            'tipo_publicacion_cod' => 'COMUNICADO_ACADEMICO',
            'nombre' => 'No autorizado',
        ])->assertStatus(403);

        $this->actingAs($dirEms, 'web')->getJson('/api/v1/publications/outbox')->assertStatus(403);

        // Ambos sí pueden consultar su feed segmentado (200)
        $this->actingAs($alum, 'web')->getJson('/api/v1/publications')->assertStatus(200)->assertJsonPath('modo', 'feed_segmentado');
        $this->actingAs($dirEms, 'web')->getJson('/api/v1/publications')->assertStatus(200)->assertJsonPath('modo', 'feed_segmentado');
    }

    public function test_bloque_b_render_editor_dashboard_publicaciones_csp_safe(): void
    {
        $admin = $this->obtenerUsuarioPorRol('SUPER_ADMIN');

        $response = $this->actingAs($admin, 'web')->get('/dashboard/publicaciones');
        $response->assertStatus(200);

        $html = (string) $response->getContent();
        $this->assertStringContainsString('Publicaciones, Plantillas Combo y Mensajería Privada', $html);
        $this->assertStringNotContainsString('onclick=', strtolower($html));
        $this->assertStringNotContainsString('vw_pub_', $html);
        $this->assertStringNotContainsString('sp_pub_', $html);
    }

    public function test_brechas_bloque_a_catalogos_rectificacion_firmantes_y_alias_301(): void
    {
        $admin = $this->obtenerUsuarioPorRol('SUPER_ADMIN');
        $alum = $this->obtenerUsuarioPorRol('ALUM');

        // A-01: Catálogos y servicios
        $this->assertNotNull(DB::table('vw_cat_tamanios_papel')->where('codigo', 'HALF_LETTER')->first());
        $this->assertNotNull(DB::table('vw_cat_tamanios_papel')->where('codigo', 'LEGAL')->first());
        $this->assertNotNull(DB::table('vw_cat_mascaras_folio')->where('codigo', 'FULL_HEX')->first());
        $this->assertNotNull(DB::table('vw_cat_mascaras_folio')->where('codigo', 'BASE36')->first());
        $this->assertNotNull(DB::table('vw_cat_tipos_documento_expedido')->where('codigo_tipo_documento', 'PREMIO_GENERAL')->first());

        $render = app(DocumentRenderService::class);
        $dimHalf = $render->resolverDimensiones(['papel_codigo' => 'HALF_LETTER', 'orientacion' => 'V']);
        $this->assertSame(139.70, $dimHalf['ancho_mm']);
        $this->assertSame(215.90, $dimHalf['alto_mm']);

        $ledger = app(LedgerBookService::class);
        $foliosHex = $ledger->construirFolios('DIPL', 2027, 'semilla-test', 'FULL_HEX');
        $foliosB36 = $ledger->construirFolios('PASE', 2027, 'semilla-test', 'BASE36');
        $this->assertStringStartsWith('RI2027DIPL', $foliosHex['folio_principal']);
        $this->assertStringStartsWith('RI27-', $foliosB36['folio_principal']);

        // A-06: Alias 301 /validar-folio/{folio} -> /verificar-documento/{folio}
        $respAlias = $this->get('/validar-folio/RI27-TEST-123456');
        $respAlias->assertStatus(301);
        $this->assertStringContainsString('/verificar-documento/RI27-TEST-123456', (string) $respAlias->headers->get('Location'));

        // A-03: GET autoridades-firmantes y PUT plantillas/{id}/firmantes
        $this->actingAs($admin, 'web')->getJson('/api/reconocimientos/v34/autoridades-firmantes')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $plantilla = DB::table('vw_doc_plantillas')->first();
        if ($plantilla) {
            $autoridad = DB::table('vw_cat_autoridades_firmantes')->where('activo', 1)->first();
            if (! $autoridad) {
                $autId = (string) Str::ulid();
                DB::selectOne(
                    'CALL sp_doc_guardar_autoridad_firmante(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$autId, null, 'TEST157', 'Dr. Autoridad Prueba', 'Director General ITNN', 'Dr.', 'public', null, null, 1, 1]
                );
                $this->autoridadesCreadas[] = $autId;
                $autoridadId = $autId;
            } else {
                $autoridadId = (string) $autoridad->id;
            }

            $respFirm = $this->actingAs($admin, 'web')->putJson("/api/reconocimientos/v34/plantillas/{$plantilla->id}/firmantes", [
                'firmantes' => [
                    [
                        'slot_numero' => 1,
                        'autoridad_id' => $autoridadId,
                        'mostrar_linea' => true,
                        'mostrar_firma' => true,
                        'mostrar_cargo' => true,
                        'escala_firma' => 100,
                    ],
                ],
            ]);
            $respFirm->assertStatus(200)->assertJsonPath('success', true);
        }

        // A-02: Rectificación (403 a ALUM, 200 a SUPER_ADMIN sobre emisión de prueba)
        $version = DB::table('vw_doc_plantillas_versiones')->first();
        if ($version) {
            $emisionId = (string) Str::ulid();
            $folioUnico = 'RI-2027-T157-' . strtoupper(substr($emisionId, -6));
            $ledger->asentarEmision([
                'emision_id' => $emisionId,
                'anio' => 2027,
                'plantilla_version_id' => (string) $version->id,
                'folio_principal' => $folioUnico,
                'folio_hex_completo' => 'RI2027T157' . strtoupper(substr(hash('sha256', $emisionId), 0, 12)),
                'codigo_corto_qr' => 'RI27-T157-' . strtoupper(substr($emisionId, -6)),
                'llave_unicidad_activa' => hash('sha256', 'pla157|' . $emisionId),
                'datos_hidratados' => ['destinatario' => ['nombre_completo' => 'Prueba Rectificación']],
                'pdf_storage_path' => 'reconocimientos/test/' . $folioUnico . '.pdf',
                'sha256_documento' => hash('sha256', $folioUnico),
                'drm_engine' => 'dompdf_fallback',
                'emitido_por' => (string) $admin->curp,
            ]);
            $this->emisionesCreadas[] = $emisionId;

            $this->actingAs($alum, 'web')
                ->postJson("/api/reconocimientos/v34/emisiones/{$emisionId}/rectificar", ['motivo' => 'Intento no autorizado'])
                ->assertStatus(403);

            $respRect = $this->actingAs($admin, 'web')
                ->postJson("/api/reconocimientos/v34/emisiones/{$emisionId}/rectificar", [
                    'motivo' => 'Corrección ortográfica oficial verificada en PLA-157',
                    'detalle_cambios' => ['campo' => 'nombre_completo'],
                ]);
            $respRect->assertStatus(200)->assertJsonPath('success', true);
        }
    }
}
