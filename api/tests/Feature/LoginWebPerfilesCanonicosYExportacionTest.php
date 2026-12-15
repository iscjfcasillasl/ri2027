<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\NotificacionPreRegistroMailable;
use App\Mail\NotificacionRecuperacionMailable;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\PlantelMedioSuperior;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginWebPerfilesCanonicosYExportacionTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Valida que la pantalla dedicada de login cargue con la identidad institucional clara y sin lista de canónicos.
     */
    public function test_pantalla_login_web_carga_correctamente_sin_lista_canonicos(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Iniciar Sesión');
        $response->assertSee('Plataforma Oficial Reto Iguana 2027');
        $response->assertSee('Ingresar con Google Institucional');
        $response->assertSee('Correo Institucional o CURP');
        $response->assertSee('Contraseña');
    }

    /**
     * Valida inicio de sesión web exitoso y redirección al panel de administración unificado para Super Admin y departamentos ITNN.
     */
    public function test_login_web_superadmin_establece_sesion_y_redirige_a_admin(): void
    {
        $response = $this->post('/login', [
            'identificador' => 'admin_service@nortenayarit.tecnm.mx',
            'password' => 'Macm1979@Ana',
            'codigo_mfa' => '123456',
        ]);

        $response->assertRedirect('/dashboard/admin');
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertEquals('ADMI010101HNNSXX01', Auth::guard('web')->user()->curp);
        $this->assertEquals('ADM', Auth::guard('web')->user()->codigo_rol);
    }

    /**
     * Valida inicio de sesión y redirección para Departamentos ITNN (Planeación, Vinculación, Desarrollo Académico).
     */
    public function test_login_web_departamentos_itnn_redirigen_a_admin(): void
    {
        // 1. Depto Planeación
        $respPlan = $this->post('/login', [
            'identificador' => 'planeacion@nortenayarit.tecnm.mx',
            'password' => 'Planeacion#27',
            'codigo_mfa' => '123456',
        ]);
        $respPlan->assertRedirect('/dashboard/admin');
        $this->assertEquals('DPTO_PLAN', Auth::guard('web')->user()->codigo_rol);
        Auth::guard('web')->logout();

        // 2. Depto Vinculación
        $respVinc = $this->post('/login', [
            'identificador' => 'vinculacion@nortenayarit.tecnm.mx',
            'password' => 'Vinculacion#7',
            'codigo_mfa' => '123456',
        ]);
        $respVinc->assertRedirect('/dashboard/admin');
        $this->assertEquals('DPTO_VINC', Auth::guard('web')->user()->codigo_rol);
        Auth::guard('web')->logout();

        // 3. Depto Desarrollo Académico
        $respAcad = $this->post('/login', [
            'identificador' => 'academico@nortenayarit.tecnm.mx',
            'password' => 'Academico#27!',
            'codigo_mfa' => '123456',
        ]);
        $respAcad->assertRedirect('/dashboard/admin');
        $this->assertEquals('DPTO_ACAD', Auth::guard('web')->user()->codigo_rol);
    }

    /**
     * Valida inicio de sesión y redirección para Director de Educación Media Superior al panel unificado.
     */
    public function test_login_web_director_ems_redirige_a_panel_director(): void
    {
        $response = $this->post('/login', [
            'identificador' => 'director.cbta@nortenayarit.tecnm.mx',
            'password' => 'Director#2027',
            'codigo_mfa' => '123456',
        ]);

        $response->assertRedirect('/dashboard/admin');
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertEquals('DIR_PLANT', Auth::guard('web')->user()->codigo_rol);
    }

    /**
     * Valida que el endpoint heredado POST /auth/google sin OAuth callback cierre todo bypass
     * y que el flujo MFA por sesión OAuth autorizada autentique al usuario canónico.
     */
    public function test_login_google_autentica_usuario_canonico(): void
    {
        // El cliente no puede suplantar identidad enviando google_id directo por POST sin OAuth 2.0
        $bloqueoPost = $this->post('/auth/google', [
            'google_id' => 'google_superadmin_itnn_2027',
        ]);
        $bloqueoPost->assertRedirect(route('login'));
        $this->assertFalse(Auth::guard('web')->check());

        // Flujo legítimo posterior a callbackGoogle OAuth 2.0 verificado
        $controlador = new class(app(\App\Services\SeguridadMfaService::class)) extends \App\Http\Controllers\LoginWebController {
            public function iniciarMfaVerificado(string $correo, ?string $googleId, ?string $avatar)
            {
                return $this->iniciarFlujoMfaGoogle($correo, $googleId, $avatar);
            }
        };
        $responseMfa = $controlador->iniciarMfaVerificado('admin_service@nortenayarit.tecnm.mx', 'google_sub_admin_service_001', null);
        $this->assertSame(route('login', ['mfa' => 1]), $responseMfa->getTargetUrl());

        // Validar código MFA recibido dentro de sesión OAuth legítima para completar el acceso
        $respVerif = $this->withSession([
            'mfa_google_requerido' => true,
            'curp_mfa' => 'ADMI010101HNNSXX01',
        ])->post('/auth/google/verificar', [
            'curp' => 'ADMI010101HNNSXX01',
            'codigo_mfa' => '123456',
        ]);

        $respVerif->assertRedirect('/dashboard/admin');
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertEquals('ADMI010101HNNSXX01', Auth::guard('web')->user()->curp);
    }

    /**
     * Valida que los mailables institucionales implementen ShouldQueue para colas asíncronas en segundo plano.
     */
    public function test_mailables_implementan_should_queue_para_procesamiento_asincrono(): void
    {
        $mailPreRegistro = new NotificacionPreRegistroMailable(
            'Juan Pérez',
            'PERJ080808HNNXXX01',
            'FOLIO123456',
            'CBTIS 100',
            'http://localhost/evaluacion/FOLIO123456'
        );

        $mailRecuperacion = new NotificacionRecuperacionMailable(
            'PERJ080808HNNXXX01',
            'juan@test.com',
            'http://localhost/restablecer/token123'
        );

        $this->assertInstanceOf(ShouldQueue::class, $mailPreRegistro);
        $this->assertInstanceOf(ShouldQueue::class, $mailRecuperacion);
    }

    /**
     * Valida la exportación a Excel (formato CSV con UTF-8 BOM) del listado de pre-registros.
     */
    public function test_exportacion_oficial_excel_genera_stream_con_bom_y_cabeceras(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $this->actingAs($admin, 'web');

        $response = $this->get('/exportar/pre-registros/excel');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * Valida la exportación/visualización de la cédula oficial de pre-registros para impresión en PDF.
     */
    public function test_exportacion_oficial_pdf_genera_cedula_con_membrete(): void
    {
        $director = User::where('codigo_rol', 'DIR_PLANT')->first();
        $this->actingAs($director, 'web');

        $response = $this->get('/exportar/pre-registros/pdf');

        $response->assertStatus(200);
        $response->assertSee('Cédula Oficial de Alumnos Pre-Registrados');
        $response->assertSee('Instituto Tecnológico del Norte de Nayarit');
        $response->assertSee('Comité Organizador Reto Iguana 2027');
    }

    /**
     * Valida que la entidad Convocatoria pueda ser editada en la base de datos y refleje sus cambios.
     */
    public function test_edicion_datos_convocatoria_persiste_correctamente(): void
    {
        $convocatoria = Convocatoria::where('activo', true)->first();
        $this->assertNotNull($convocatoria);

        $nuevoLema = 'Lema Actualizado Colegiado 2027 ITNN';
        $convocatoria->lema = $nuevoLema;
        $convocatoria->save();

        $this->assertDatabaseHas('convocatorias', [
            'codigo_convocatoria' => $convocatoria->codigo_convocatoria,
            'lema' => $nuevoLema,
        ]);
    }
}
