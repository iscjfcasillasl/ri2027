<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Suite integral y destructiva para SPEC-002 (y brechas QA de PLA-160, PLA-161 y PLA-162):
 * 1. Clausura definitiva (HTTP 410 Gone) de rutas legacy `/api/examen/*` y `/api/evaluador/*` (`reabrirExamen`).
 * 2. Titularidad estricta `OWN` en `guardarRespuestaExamen` y `finalizarExamenSesion` (bloqueo 403 a terceros/admins).
 * 3. Generación real de PDF protegido en `kardex-estudiante` (sin `?html=1`) y aislamiento CURP 403.
 * 4. Matriz RBAC granular `document_templates.{view,create_edit,publish,delete}` y desactivación lógica sin borrado físico.
 * 5. Sanitización destructiva de SVG (XSS `<script>` / `onload=`) en subida de logos y media del Estudio.
 * 6. Plantilla `VERIFICADOR_OFICIAL` en Estudio Unificado y sincronización `sp_doc_guardar_qr_portal_config` -> Portal QR sin exponer CURP/DRM.
 */
final class Spec002ClausuraLegacyKardexPdfVerificadorYRbacTest extends TestCase
{
    public function test_rutas_legacy_examen_y_evaluador_responden_410_gone_y_vistas_redirigen(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();

        $this->actingAs($admin, 'api')
            ->postJson('/api/examen/iniciar')
            ->assertStatus(410)
            ->assertJsonPath('code', 'LEGACY_ROUTE_RETIRED');

        $this->actingAs($admin, 'api')
            ->postJson('/api/evaluador/examenes/1/reabrir-examen')
            ->assertStatus(410)
            ->assertJsonPath('code', 'LEGACY_ROUTE_RETIRED');

        $this->actingAs($admin, 'api')
            ->putJson('/api/evaluador/respuestas/1/calificar', ['score' => 10])
            ->assertStatus(410)
            ->assertJsonPath('code', 'LEGACY_ROUTE_RETIRED');

        $this->actingAs($admin, 'web')
            ->get('/dashboard/evaluador')
            ->assertRedirect('/dashboard/admin');

        $this->actingAs($admin, 'web')
            ->get('/dashboard/examen')
            ->assertRedirect('/dashboard/admin');
    }

    public function test_titularidad_estricta_own_impide_que_superadmin_o_evaluador_contesten_o_cierren_examen_real(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();

        $examenReal = DB::table('vw_examenes_asignados')
            ->where('curp_alumno', 'not like', 'DEMO%')
            ->where('curp_alumno', 'not like', 'SBX%')
            ->where('folio_examen', 'not like', 'EX-SIM-DEMO%')
            ->where('curp_alumno', '!=', $admin->curp)
            ->first();

        $this->assertNotNull($examenReal, 'Debe existir al menos un examen asignado real en vw_examenes_asignados para validar aislamiento OWN.');

        $this->actingAs($admin, 'web')
            ->postJson('/dashboard/examen/guardar-respuesta', [
                'folio_examen' => (string) $examenReal->folio_examen,
                'clave_reactivo' => 'REACT-TEST-01',
                'letra_opcion' => 'A',
            ])
            ->assertStatus(403);

        $this->actingAs($admin, 'web')
            ->postJson('/dashboard/examen/finalizar', [
                'folio_examen' => (string) $examenReal->folio_examen,
            ])
            ->assertStatus(403);
    }

    public function test_pla162_kardex_estudiante_genera_pdf_real_protegido_y_bloquea_idor_entre_alumnos(): void
    {
        $alumno = User::where('codigo_rol', 'ALUM')->firstOrFail();

        // 1. Bloqueo IDOR 403 al consultar otra CURP
        $this->actingAs($alumno, 'web')
            ->getJson('/api/reconocimientos/v34/kardex-estudiante/ZZZZ010101HNNXXX99')
            ->assertStatus(403);

        // 2. Generación real de binario PDF (verifica corrección de descifrarClave y renderizarPdfProtegido)
        $resPdf = $this->actingAs($alumno, 'web')
            ->get('/api/reconocimientos/v34/kardex-estudiante/' . $alumno->curp);

        $resPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('Content-Type'));
        $bytes = (string) $resPdf->getContent();
        $this->assertStringStartsWith('%PDF-', $bytes, 'La respuesta debe ser un documento PDF válido.');
    }

    public function test_rbac_granular_document_templates_y_pla160_desactivacion_sin_borrado_fisico(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();
        $dptoAcad = User::where('codigo_rol', 'DPTO_ACAD')->first();
        $alumno = User::where('codigo_rol', 'ALUM')->firstOrFail();

        // Los 4 permisos granulares existen en vw_rbac_permisos / cat_permisos
        foreach (['document_templates.view', 'document_templates.create_edit', 'document_templates.publish', 'document_templates.delete'] as $perm) {
            $existe = DB::table('vw_rbac_permisos')->where('codigo_permiso', $perm)->exists();
            $this->assertTrue($existe, "El permiso {$perm} debe existir en el catálogo RBAC.");
        }

        // Alumno bloqueado en catálogo (403)
        $this->actingAs($alumno, 'web')
            ->getJson('/api/reconocimientos/v34/plantillas')
            ->assertStatus(403);

        $plantillaVerificador = DB::table('vw_doc_plantillas')
            ->where('codigo_tipo_documento', 'VERIFICADOR_OFICIAL')
            ->first();
        $this->assertNotNull($plantillaVerificador, 'Debe existir la plantilla oficial VERIFICADOR_OFICIAL.');

        // DPTO_ACAD tiene view + create_edit, pero NO publish ni delete
        if ($dptoAcad) {
            $this->actingAs($dptoAcad, 'web')
                ->getJson('/api/reconocimientos/v34/plantillas')
                ->assertOk();

            $this->actingAs($dptoAcad, 'web')
                ->postJson('/api/reconocimientos/v34/plantillas/' . $plantillaVerificador->id . '/publicar')
                ->assertStatus(403);

            $this->actingAs($dptoAcad, 'web')
                ->postJson('/api/reconocimientos/v34/plantillas/' . $plantillaVerificador->id . '/desactivar')
                ->assertStatus(403);
        }

        // Clonar una plantilla temporal con SUPER_ADMIN, desactivarla sin borrado físico y limpiar al final
        $clonRes = $this->actingAs($admin, 'web')
            ->postJson('/api/reconocimientos/v34/plantillas/' . $plantillaVerificador->id . '/clonar', [
                'titulo' => 'Clon Temporal Prueba PLA-160',
            ])
            ->assertStatus(201);

        $clonId = (string) ($clonRes->json('data.id') ?? '');
        $this->assertNotEmpty($clonId);

        try {
            $this->actingAs($admin, 'web')
                ->postJson('/api/reconocimientos/v34/plantillas/' . $clonId . '/desactivar')
                ->assertOk()
                ->assertJsonPath('data.estado_codigo', 'ARCHIVADA');

            $enVista = DB::table('vw_doc_plantillas')->where('id', $clonId)->first();
            $this->assertNotNull($enVista, 'La desactivación lógica jamás debe borrar físicamente la fila.');
            $this->assertSame('ARCHIVADA', (string) $enVista->estado_codigo);
        } finally {
            DB::table('doc_plantillas')->where('id', $clonId)->delete();
        }
    }

    public function test_pla161_sanitizacion_destructiva_xss_en_svg_del_estudio(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();

        $svgMalicioso = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>window.pwn=1</script><a href="javascript:alert(2)"><rect width="40" height="20" fill="#0F766E"/></a></svg>';
        $archivo = UploadedFile::fake()->createWithContent('xss_test.svg', $svgMalicioso);

        $res = $this->actingAs($admin, 'web')
            ->post('/api/reconocimientos/v34/media/upload', [
                'archivo' => $archivo,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $nombre = (string) $res->json('nombre');
        $rutaFisica = storage_path('app/public/plantillas_media/' . $nombre);

        try {
            $this->assertFileExists($rutaFisica);
            $contenidoSaneado = (string) file_get_contents($rutaFisica);
            $this->assertStringNotContainsString('<script', strtolower($contenidoSaneado));
            $this->assertStringNotContainsString('onload=', strtolower($contenidoSaneado));
            $this->assertStringNotContainsString('javascript:', strtolower($contenidoSaneado));
        } finally {
            if (is_file($rutaFisica)) {
                @unlink($rutaFisica);
            }
        }
    }

    public function test_spec002_verificador_oficial_integrado_en_estudio_y_portal_qr_sin_exponer_curp_ni_drm(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();

        // 1. La pestaña Verificador Oficial QR está integrada dentro del Estudio Unificado sin popups target="_blank"
        $htmlEstudio = (string) $this->actingAs($admin, 'web')
            ->get('/dashboard/modulo/plantillas-documentos')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-lib-cat="VERIFICADOR"', $htmlEstudio);
        $this->assertStringContainsString('Verificador Oficial QR', $htmlEstudio);
        $this->assertStringNotContainsString('target="_blank"', $htmlEstudio);

        // 2. Respaldar configuración actual del portal QR, actualizar vía SP y verificar reflejo en portal público
        $original = (array) DB::table('vw_doc_qr_portal_config')->where('codigo', 'DEFAULT_ITNN')->first();
        $this->assertNotEmpty($original);

        try {
            $this->actingAs($admin, 'web')
                ->postJson('/api/reconocimientos/v34/verificador-config', [
                    'titulo_portal' => 'Verificación Criptográfica Oficial ITNN',
                    'subtitulo_portal' => 'Portal Institucional Libro Maestro Reto Iguana',
                    'color_header' => '#1B396A',
                    'color_acento' => '#0F766E',
                    'mostrar_logos_header' => true,
                    'mostrar_preview_doc' => true,
                    'mostrar_libro_hash' => true,
                    'mostrar_sello_drm' => true,
                    'texto_vigente' => 'Constancia auténtica validada en el Libro Maestro.',
                    'texto_rectificado' => 'Constancia sustituida por acta de rectificación.',
                    'texto_no_valido' => 'Folio inexistente o revocado en el Libro Maestro ITNN.',
                    'pie_legal' => 'TecNM Campus Norte de Nayarit · Fe Pública SHA-256.',
                ])
                ->assertOk()
                ->assertJsonPath('data.titulo_portal', 'Verificación Criptográfica Oficial ITNN');

            $portalHtml = (string) $this->get('/verificar-documento/FOLIO-INEXISTENTE-9999')
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('Verificación Criptográfica Oficial ITNN', $portalHtml);
            $this->assertStringContainsString('Folio inexistente o revocado en el Libro Maestro ITNN.', $portalHtml);
            $this->assertStringNotContainsString('UNLOCK@', $portalHtml);
            $this->assertStringNotContainsString('drm_owner_password', $portalHtml);

            $apiJson = $this->getJson('/api/public/verificar-documento/FOLIO-INEXISTENTE-9999')
                ->assertOk()
                ->json();
            $this->assertSame('NO VÁLIDO', $apiJson['dictamen']);
            $this->assertSame('Folio inexistente o revocado en el Libro Maestro ITNN.', $apiJson['mensaje']);
        } finally {
            DB::selectOne('CALL sp_doc_guardar_qr_portal_config(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                'DEFAULT_ITNN',
                (string) $original['titulo_portal'],
                (string) $original['subtitulo_portal'],
                (string) $original['color_header'],
                (string) $original['color_acento'],
                (int) $original['mostrar_logos_header'],
                (int) $original['mostrar_preview_doc'],
                (int) $original['mostrar_libro_hash'],
                (int) $original['mostrar_sello_drm'],
                (string) $original['texto_vigente'],
                (string) $original['texto_rectificado'],
                (string) $original['texto_no_valido'],
                (string) $original['pie_legal'],
                $original['config_extra_json'] ?? null,
                (string) $admin->curp,
            ]);
        }
    }
}
