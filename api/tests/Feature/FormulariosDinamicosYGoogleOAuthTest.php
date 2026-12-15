<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\RegistroAspirante;
use App\Models\Convocatoria;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class FormulariosDinamicosYGoogleOAuthTest extends TestCase
{
    /**
     * 1. Redirección de Google OAuth 2.0 con Client ID, State CSRF y restricción de dominio.
     */
    public function test_google_oauth_redirect_genera_url_correcta_con_credenciales_y_dominio(): void
    {
        $response = $this->get(route('auth.google.redirect'));

        $response->assertStatus(302);
        $targetUrl = $response->headers->get('Location');

        $expectedClientId = (string) config('services.google.client_id');
        $this->assertNotEmpty($expectedClientId);
        $this->assertStringContainsString('accounts.google.com/o/oauth2/v2/auth', $targetUrl);
        $this->assertStringContainsString('client_id=' . urlencode($expectedClientId), $targetUrl);
        $this->assertStringContainsString('hd=nortenayarit.tecnm.mx', $targetUrl);
        $this->assertStringContainsString('scope=openid+email+profile', $targetUrl);
        
        $this->assertNotNull(session('google_oauth_state'));
        $this->assertNotNull(session('google_oauth_redirect_uri'));
    }

    /**
     * 2. Callback de Google OAuth rechaza correos que no pertenecen al dominio institucional @nortenayarit.tecnm.mx.
     */
    public function test_google_oauth_callback_rechaza_dominio_externo(): void
    {
        session(['google_oauth_state' => 'fake_state_12345']);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'mock_google_token_ext',
                'expires_in' => 3600,
            ], 200),
            'www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google_sub_externo_999',
                'email' => 'externo@gmail.com',
                'email_verified' => true,
                'name' => 'Usuario Externo',
            ], 200),
        ]);

        $response = $this->get(route('auth.google.callback', [
            'state' => 'fake_state_12345',
            'code' => 'mock_google_code_externo',
        ]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error_login');
        $this->assertStringContainsString('no pertenece al dominio oficial', session('error_login'));
    }

    /**
     * 3. Callback de Google OAuth valida credenciales institucionales y activa flujo MFA por correo.
     */
    public function test_google_oauth_callback_valida_correo_institucional_y_despacha_mfa(): void
    {
        Mail::fake();
        session(['google_oauth_state' => 'fake_state_itnn_67890']);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'mock_token_itnn_valid',
                'expires_in' => 3600,
            ], 200),
            'www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google_sub_admin_service_001',
                'email' => 'admin_service@nortenayarit.tecnm.mx',
                'email_verified' => true,
                'name' => 'Super Administrador ITNN',
                'picture' => 'https://lh3.googleusercontent.com/mock_avatar.png',
            ], 200),
        ]);

        $response = $this->get(route('auth.google.callback', [
            'state' => 'fake_state_itnn_67890',
            'code' => 'valid_auth_code_itnn',
        ]));

        // El flujo MFA vigente redirige al login con el flag `?mfa=1` (PLA-015/PLA-030).
        $response->assertRedirect(route('login', ['mfa' => 1]));
        $response->assertSessionHas('mfa_google_requerido', true);
        $response->assertSessionHas('curp_mfa');

        $adminUser = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $this->assertNotNull($adminUser);
        $this->assertNotNull($adminUser->codigo_mfa_correo);
        $this->assertEquals(6, strlen($adminUser->codigo_mfa_correo));
        $this->assertEquals('google_sub_admin_service_001', $adminUser->google_id);

        Mail::assertQueued(\App\Mail\NotificacionCodigoMfaMailable::class);
    }

    /**
     * 4. RegistroAspirante provee los catálogos de generos y ejes temáticos desde la BD sin listas quemadas.
     */
    public function test_registro_aspirante_renderiza_catalogos_desde_base_de_datos(): void
    {
        $component = Livewire::test(RegistroAspirante::class);

        $component->assertViewHas('generos_catalogo', function ($generos) {
            return $generos->count() >= 3 && $generos->contains('codigo_genero', 'M');
        });

        $component->assertViewHas('ejes_catalogo', function ($ejes) {
            return $ejes->count() >= 4 && $ejes->contains('codigo_eje', 'MAT');
        });
    }

    /**
     * 5. Validación estricta en RegistroAspirante contra los catálogos normalizados de MySQL.
     */
    public function test_registro_aspirante_valida_genero_y_ejes_contra_catalogos_en_bd(): void
    {
        Livewire::test(RegistroAspirante::class)
            ->set('curp', 'TEST010101HNNNNN01')
            ->set('nombre', 'Estudiante')
            ->set('primer_apellido', 'Prueba')
            ->set('codigo_genero', 'INVALIDO')
            ->set('fecha_nacimiento', '')
            ->set('codigos_ejes', ['EJE_NO_EXISTE'])
            ->call('registrar')
            ->assertHasErrors([
                'codigo_genero' => 'exists',
                'fecha_nacimiento' => 'required',
                'codigos_ejes.0' => 'exists',
            ]);
    }

    /**
     * 6. Verificación de actualización de planteles desde el PDF con localidades actualizadas y CPs vinculados.
     */
    public function test_planteles_actualizados_desde_pdf_tienen_localidad_cp_y_asentamiento_validos(): void
    {
        // PLA-050: la ubicación ya no vive en planteles_medio_superior; se resuelve
        // por la vista normalizada (join con asentamientos/catálogos geográficos).
        $plantelesNayarit = DB::table('vw_planteles_medio_superior_detalle')
            ->where('entidad', 'NAYARIT')
            ->whereNotNull('localidad')
            ->whereNotNull('codigo_postal')
            ->get();

        $this->assertGreaterThan(50, $plantelesNayarit->count());

        foreach ($plantelesNayarit->take(10) as $plantel) {
            $this->assertNotEmpty($plantel->nombre_plantel);
            $this->assertNotEmpty($plantel->localidad);
            $this->assertEquals(5, strlen($plantel->codigo_postal));
            $this->assertMatchesRegularExpression('/^[0-9]{5}$/', $plantel->codigo_postal);
            $this->assertNotEmpty($plantel->id_asentamiento);
        }
    }

    /**
     * 7. Convocatoria entrega rutas dinámicas de imágenes almacenadas en la base de datos.
     */
    public function test_convocatoria_retorna_rutas_de_imagenes_desde_base_de_datos(): void
    {
        $convocatoria = Convocatoria::where('codigo_convocatoria', 'CONV2027')->first();

        $this->assertNotNull($convocatoria);
        $this->assertEquals('img/banner_convocatoria_reto_iguana_2027.png', $convocatoria->ruta_banner);
        $this->assertEquals('img/logo_reto_iguana_oficial.png', $convocatoria->ruta_logotipo);
        $this->assertEquals('img/logo_itnn.png', $convocatoria->ruta_logo_institucional);
        $this->assertEquals('img/TecNM.png', $convocatoria->ruta_logo_tecnm);

        $this->assertStringContainsString('img/banner_convocatoria_reto_iguana_2027.png', $convocatoria->banner_url);
        $this->assertStringContainsString('img/logo_reto_iguana_oficial.png', $convocatoria->logotipo_url);
        $this->assertStringContainsString('img/logo_itnn.png', $convocatoria->logo_institucional_url);
        $this->assertStringContainsString('img/TecNM.png', $convocatoria->logo_tecnm_url);
    }
}
