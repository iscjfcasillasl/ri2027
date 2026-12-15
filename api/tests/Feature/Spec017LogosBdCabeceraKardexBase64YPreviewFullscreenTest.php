<?php

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DynamicTokenHydratorService;
use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Spec017LogosBdCabeceraKardexBase64YPreviewFullscreenTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();
        $this->assertNotNull($user, 'Debe existir un usuario administrador en BD.');

        return $user;
    }

    public function test_kardex_cabecera_muestra_fecha_oficio_asunto_certamen_sin_duplicar_nombre(): void
    {
        $plantilla = DB::table('vw_doc_plantillas')
            ->where('codigo_tipo_documento', 'KARDEX_INTEGRAL')
            ->where('estado_codigo', 'ACTIVA')
            ->orderByDesc('updated_at')
            ->first();

        $this->assertNotNull($plantilla, 'Debe existir una plantilla KARDEX_INTEGRAL activa.');

        /** @var DynamicTokenHydratorService $hydrator */
        $hydrator = app(DynamicTokenHydratorService::class);
        /** @var DocumentRenderService $render */
        $render = app(DocumentRenderService::class);

        $datos = $hydrator->obtenerDatosSandbox();
        $datos['destinatario']['nombre_completo'] = 'VALERIA SOFÍA MENDOZA RODRÍGUEZ';
        $datos['documento']['lugar_y_fecha'] = 'Ruiz, Nayarit, a 15 de diciembre de 2026';
        $datos['documento']['numero_oficio'] = 'ITNN/SUB-ACAD/RI-2027/0042';
        $datos['documento']['asunto'] = 'Kárdex Integral de Resultados y Perfil Vocacional';
        $datos['certamen']['nombre'] = 'Olimpiada del Conocimiento Reto Iguana 2027';

        $html = $render->renderizarHtmlDocumento((array) $plantilla, $datos, true);

        $this->assertStringContainsString('Ruiz, Nayarit, a 15 de diciembre de 2026', $html);
        $this->assertStringContainsString('ITNN/SUB-ACAD/RI-2027/0042', $html);
        $this->assertStringContainsString('Kárdex Integral de Resultados y Perfil Vocacional', $html);
        $this->assertStringContainsString('Olimpiada del Conocimiento Reto Iguana 2027', $html);

        // No debe repetirse el nombre del destinatario en los 4 bloques de cabecera del oficio
        $repeticiones = substr_count($html, 'VALERIA SOFÍA MENDOZA RODRÍGUEZ');
        $this->assertLessThanOrEqual(2, $repeticiones, 'El nombre completo no debe sustituir a fecha/oficio/asunto/certamen.');
    }

    public function test_render_kardex_embebe_logos_en_base64_sin_rutas_relativas_rotas(): void
    {
        $plantilla = DB::table('vw_doc_plantillas')
            ->where('codigo_tipo_documento', 'KARDEX_INTEGRAL')
            ->where('estado_codigo', 'ACTIVA')
            ->orderByDesc('updated_at')
            ->first();

        $this->assertNotNull($plantilla);

        /** @var DynamicTokenHydratorService $hydrator */
        $hydrator = app(DynamicTokenHydratorService::class);
        /** @var DocumentRenderService $render */
        $render = app(DocumentRenderService::class);

        $html = $render->renderizarHtmlDocumento((array) $plantilla, $hydrator->obtenerDatosSandbox(), true);

        $this->assertStringContainsString('src="data:image/', $html, 'Los logotipos deben renderizarse embebidos en Base64 para evitar enlaces rotos en iframe srcdoc y PDF.');
        $this->assertStringNotContainsString('src="/storage/', $html, 'No debe haber rutas relativas /storage/ sin resolver en el HTML final.');
        $this->assertStringNotContainsString('src="/images/', $html, 'No debe haber rutas relativas /images/ sin resolver en el HTML final.');
    }

    public function test_modal_vista_previa_usa_estilos_pantalla_completa(): void
    {
        $blade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_plantillas_documentos.blade.php'));
        $css = (string) file_get_contents(public_path('css/estudio-visual-v34.css'));

        $this->assertStringContainsString('ed-preview-modal-shell', $blade);
        $this->assertStringContainsString('ed-preview-iframe', $blade);
        $this->assertStringContainsString('.ed-preview-modal-shell', $css);
        $this->assertStringContainsString('.ed-preview-iframe', $css);
    }

    public function test_subida_logo_perfil_institucional_persiste_y_sincroniza_en_bd(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $pngMinimo = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true
        );
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spec017_logo_test.png';
        file_put_contents($tmpPath, $pngMinimo);

        $archivo = new UploadedFile($tmpPath, 'logo_tecnm_spec017.png', 'image/png', null, true);

        $resp = $this->actingAs($admin)->post('/institucional/perfil-institucional/medios/guardar', [
            'cve_tipo_medio'    => 'LOGO_TECNM',
            'texto_alternativo' => 'Logo TecNM SPEC-017 Prueba',
            'es_principal'      => '1',
            'archivo_medio'     => $archivo,
        ], [
            'Accept'           => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        @unlink($tmpPath);

        $resp->assertStatus(200);
        $resp->assertJsonPath('success', true);
        $idMedio = (string) $resp->json('id_medio');
        $this->assertNotEmpty($idMedio);

        $enMedios = DB::table('vw_medios_institucionales_catalogo')
            ->where('id_medio', $idMedio)
            ->first();
        $this->assertNotNull($enMedios, 'El logotipo debe quedar persistido en medios_institucionales.');

        $enRecursos = DB::table('vw_institucional_logos_versiones')
            ->where('codigo_tipo_recurso', 'LOGO_TECNM')
            ->where('es_activo', 1)
            ->first();
        $this->assertNotNull($enRecursos, 'El logotipo debe sincronizarse en institucional_recursos_graficos.');
        $this->assertStringContainsString('logo-tecnm_', (string) ($enRecursos->ruta_archivo ?? ''));
    }
}
