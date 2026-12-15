<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Media\ImagenInstitucionalService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Suite integral SPEC-003:
 * - Conciliación CSP Apache–Laravel (setifempty en vhost, frame-src blob: en middleware).
 * - Autohospedaje de tipografías Inter y Montserrat en /dashboard (cero Google Fonts).
 * - Servicio único ImagenInstitucionalService (validación binaria, canal alfa PNG, ULID, WebP y limpieza de huérfanos).
 * - Kit UI global: <x-ui.input>, <x-ui.select>, <x-ui.textarea>, <x-ui.image-dropzone> y scripts CSP-safe.
 */
class Spec003CspApacheFuentesDropzoneYFormulariosHeroiconTest extends TestCase
{
    public function test_apache_vhost_no_sobrescribe_csp_dinamico_de_laravel_y_middleware_habilita_frame_blob(): void
    {
        $vhostPath = dirname(base_path()) . '/deploy/produccion-nativo-1k/apache2/retoiguana-vhost.conf';
        $this->assertFileExists($vhostPath);

        $vhost = File::get($vhostPath);
        $this->assertStringContainsString('Header always setifempty Content-Security-Policy', $vhost);
        $this->assertStringNotContainsString('Header always set Content-Security-Policy', $vhost);
        $this->assertStringContainsString('camera=(self)', $vhost);

        $respLogin = $this->get('/login');
        $respLogin->assertStatus(200);
        $cspLogin = (string) $respLogin->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-src 'self' blob:", $cspLogin);
        $this->assertStringContainsString("script-src-attr 'none'", $cspLogin);
    }

    public function test_dashboard_layout_autohospeda_fuentes_y_carga_scripts_core_csp_safe(): void
    {
        $this->assertFileExists(public_path('css/fonts-locales.css'));
        $this->assertFileExists(public_path('js/core/ri-image-dropzone.js'));
        $this->assertFileExists(public_path('js/core/ri-form-guard.js'));

        $dashboardBlade = File::get(resource_path('views/layouts/dashboard.blade.php'));
        $this->assertStringContainsString("asset('css/fonts-locales.css')", $dashboardBlade);
        $this->assertStringNotContainsString('fonts.googleapis.com', $dashboardBlade);
        $this->assertStringContainsString("asset('js/core/ri-image-dropzone.js')", $dashboardBlade);
        $this->assertStringContainsString("asset('js/core/ri-form-guard.js')", $dashboardBlade);

        foreach (['js/core/ri-image-dropzone.js', 'js/core/ri-form-guard.js'] as $jsRel) {
            $js = File::get(public_path($jsRel));
            $this->assertStringNotContainsString('.innerHTML', $js, "{$jsRel} no debe usar .innerHTML");
            $this->assertStringNotContainsString('onclick=', $js, "{$jsRel} no debe usar onclick=");
        }
    }

    public function test_imagen_institucional_service_valida_binario_alfa_webp_y_limpia_huerfanos(): void
    {
        Storage::fake('public');
        $srv = new ImagenInstitucionalService();

        // 1) Archivo falso (texto plano disfrazado de PNG) debe fallar
        $tmpFake = tempnam(sys_get_temp_dir(), 'ri_fake_');
        file_put_contents($tmpFake, 'ESTO NO ES UNA IMAGEN PNG');
        $fakeUpload = new UploadedFile($tmpFake, 'firma.png', 'image/png', null, true);

        try {
            $srv->validarYGuardar($fakeUpload, 'firma_sello', 'pruebas/firmas', 'public');
            $this->fail('Debió rechazar un archivo corrupto disfrazado de PNG.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('formatos permitidos', $e->getMessage());
        } finally {
            @unlink($tmpFake);
        }

        // 2) PNG con canal alfa real (RGBA) para firma_sello: debe guardarse, crear WebP y limpiar anterior
        $pngAlfa = $this->crearPngTemporal(220, 100, true);
        $uploadAlfa1 = new UploadedFile($pngAlfa, 'firma_ok.png', 'image/png', null, true);

        try {
            $res1 = $srv->validarYGuardar($uploadAlfa1, 'firma_sello', 'pruebas/firmas', 'public');
            $this->assertTrue($res1['has_alpha']);
            $this->assertSame('image/png', $res1['mime']);
            $this->assertSame(220, $res1['width']);
            $this->assertSame(100, $res1['height']);
            Storage::disk('public')->assertExists($res1['path']);
            if ($res1['thumb_path'] !== null) {
                Storage::disk('public')->assertExists($res1['thumb_path']);
                $this->assertStringEndsWith('.webp', $res1['thumb_path']);
            }

            // Reemplazo: debe eliminar el archivo anterior (cero huérfanos)
            $pngAlfa2 = $this->crearPngTemporal(240, 120, true);
            $uploadAlfa2 = new UploadedFile($pngAlfa2, 'firma_v2.png', 'image/png', null, true);
            try {
                $res2 = $srv->validarYGuardar(
                    $uploadAlfa2,
                    'firma_sello',
                    'pruebas/firmas',
                    'public',
                    $res1['path'],
                    $res1['thumb_path']
                );
                Storage::disk('public')->assertMissing($res1['path']);
                Storage::disk('public')->assertExists($res2['path']);
            } finally {
                @unlink($pngAlfa2);
            }
        } finally {
            @unlink($pngAlfa);
        }

        // 3) Avatar con dimensiones insuficientes (< 200x200) debe rechazarse
        $pngChico = $this->crearPngTemporal(100, 100, true);
        $uploadChico = new UploadedFile($pngChico, 'avatar_chico.png', 'image/png', null, true);
        try {
            $srv->validarYGuardar($uploadChico, 'avatar_usuario', 'pruebas/avatares', 'public');
            $this->fail('Debió rechazar un avatar menor a 200x200 px.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Dimensiones insuficientes', $e->getMessage());
        } finally {
            @unlink($pngChico);
        }
    }

    public function test_componentes_ui_renderizan_heroicon_proporcionalidad_y_dropzone_csp_safe(): void
    {
        $htmlInput = Blade::render('<x-ui.input id="cp_test" name="cp" label="Código Postal" icon="map-pin" maxlength="5" span="xs" :required="true" />');
        $this->assertStringContainsString('ri-input-with-icon', $htmlInput);
        $this->assertStringContainsString('sm:col-span-3 lg:col-span-2', $htmlInput);
        $this->assertStringContainsString('<svg', $htmlInput);
        $this->assertStringContainsString('maxlength="5"', $htmlInput);
        $this->assertStringNotContainsString('onclick=', $htmlInput);

        $htmlDropzone = Blade::render('<x-ui.image-dropzone id="dz_test" name="firma" label="Firma Oficial" categoria="firma_sello" />');
        $this->assertStringContainsString('data-ri-dropzone="1"', $htmlDropzone);
        $this->assertStringContainsString('ri-checkered-bg', $htmlDropzone);
        $this->assertStringContainsString('accept="image/png"', $htmlDropzone);
        $this->assertStringNotContainsString('onclick=', $htmlDropzone);

        $perfilBlade = File::get(resource_path('views/dashboard/modulos/seccion_perfil.blade.php'));
        $this->assertStringContainsString('data-ri-guard-submit="1" data-ri-dirty-guard="1"', $perfilBlade);
        $this->assertStringContainsString('<x-ui.input', $perfilBlade);
        $this->assertStringContainsString('<x-ui.select', $perfilBlade);
    }

    private function crearPngTemporal(int $w, int $h, bool $conAlfa): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ri_png_') . '.png';
        $img = imagecreatetruecolor($w, $h);
        if ($conAlfa) {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $bg = imagecolorallocatealpha($img, 15, 118, 110, 64);
        } else {
            $bg = imagecolorallocate($img, 15, 118, 110);
        }
        imagefilledrectangle($img, 0, 0, $w, $h, $bg);
        imagepng($img, $path);
        imagedestroy($img);

        return $path;
    }
}
