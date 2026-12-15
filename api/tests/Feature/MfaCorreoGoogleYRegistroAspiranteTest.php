<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\RegistroAspirante;
use App\Mail\NotificacionCodigoMfaMailable;
use App\Models\Convocatoria;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use App\Services\CatalogoPostalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class MfaCorreoGoogleYRegistroAspiranteTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Valida que el inicio de sesión por contraseña NO requiere comprobación MFA y redirige directamente por rol.
     */
    public function test_login_con_contrasena_no_requiere_mfa_y_redirige_directamente(): void
    {
        $response = $this->post('/login', [
            'identificador' => 'admin_service@nortenayarit.tecnm.mx',
            'password' => 'Macm1979@Ana',
        ]);

        // El post-login unificado por rol converge en el dashboard institucional.
        $response->assertRedirect('/dashboard/admin');
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertEquals('ADMI010101HNNSXX01', Auth::guard('web')->user()->curp);
        $this->assertEquals('ADM', Auth::guard('web')->user()->codigo_rol);
    }

    /**
     * Valida que el endpoint POST /auth/google directo esté bloqueado contra suplantación y que
     * el despacho interno autenticado vía callback OAuth envíe el código MFA al correo institucional.
     */
    public function test_login_con_google_despacha_mfa_a_correo_electronico(): void
    {
        Mail::fake();

        // Backdoor directo por POST sin callback OAuth verificado debe ser denegado
        $bloqueo = $this->post('/auth/google', [
            'google_id' => 'google_superadmin_itnn_2027',
        ]);
        $bloqueo->assertRedirect(route('login'));
        $this->assertFalse(Auth::guard('web')->check());

        $controlador = new class(app(\App\Services\SeguridadMfaService::class)) extends \App\Http\Controllers\LoginWebController {
            public function iniciarMfaVerificado(string $correo, ?string $googleId, ?string $avatar)
            {
                return $this->iniciarFlujoMfaGoogle($correo, $googleId, $avatar);
            }
        };

        $response = $controlador->iniciarMfaVerificado('admin_service@nortenayarit.tecnm.mx', 'google_sub_admin_service_001', null);

        $this->assertSame(route('login', ['mfa' => 1]), $response->getTargetUrl());
        $this->assertTrue((bool) session('mfa_google_requerido'));
        $this->assertSame('ADMI010101HNNSXX01', session('curp_mfa'));

        Mail::assertQueued(NotificacionCodigoMfaMailable::class, function ($mail) {
            return $mail->hasTo('admin_service@nortenayarit.tecnm.mx') && strlen($mail->codigoMfa) === 6;
        });

        $user = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $this->assertNotNull($user->codigo_mfa_correo);
        $this->assertEquals(6, strlen($user->codigo_mfa_correo));
        $this->assertNotNull($user->fecha_expiracion_mfa_correo);
    }

    /**
     * Valida que la verificación del código MFA enviado por correo autentica y redirige al panel correspondiente.
     */
    public function test_verificacion_mfa_google_con_codigo_valido_establece_sesion(): void
    {
        $user = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $user->codigo_mfa_correo = '852963';
        $user->fecha_expiracion_mfa_correo = now()->addMinutes(10);
        $user->save();

        $response = $this->withSession([
            'mfa_google_requerido' => true,
            'curp_mfa' => 'ADMI010101HNNSXX01',
        ])->post('/auth/google/verificar', [
            'curp' => 'ADMI010101HNNSXX01',
            'codigo_mfa' => '852963',
        ]);

        // El post-login unificado por rol converge en el dashboard institucional.
        $response->assertRedirect('/dashboard/admin');
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertEquals('ADMI010101HNNSXX01', Auth::guard('web')->user()->curp);

        // Se limpia el código temporal de un solo uso
        $userFresh = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $this->assertNull($userFresh->codigo_mfa_correo);
    }

    /**
     * Valida que un código MFA inválido no permita el acceso y retorne error sin filtrar datos sensibles.
     */
    public function test_verificacion_mfa_google_con_codigo_invalido_falla_amigablemente(): void
    {
        $user = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $user->codigo_mfa_correo = '999888';
        $user->fecha_expiracion_mfa_correo = now()->addMinutes(10);
        $user->save();

        $response = $this->from('/login')->withSession([
            'mfa_google_requerido' => true,
            'curp_mfa' => 'ADMI010101HNNSXX01',
        ])->post('/auth/google/verificar', [
            'curp' => 'ADMI010101HNNSXX01',
            'codigo_mfa' => '000111',
        ]);

        // Código inválido: se regresa al login con el flag MFA y el error de sesión.
        $response->assertRedirect(route('login', ['mfa' => 1]));
        $response->assertSessionHas('error_login');
        $this->assertFalse(Auth::guard('web')->check());
    }

    /**
     * Valida la búsqueda reactiva tipo lista por localidad o código postal en CatalogoPostalService.
     */
    public function test_servicio_postal_busqueda_por_localidad_o_cp_en_lista(): void
    {
        $service = new CatalogoPostalService();

        // 1. Búsqueda por CP numérico
        $resCp = $service->buscarAsentamientosPorTermino('63000');
        $this->assertNotEmpty($resCp);
        $this->assertEquals('63000', $resCp[0]['codigo_postal']);
        $this->assertArrayHasKey('id_asentamiento', $resCp[0]);
        $this->assertArrayHasKey('descripcion_completa', $resCp[0]);

        // 2. Búsqueda por texto (Nombre de localidad / asentamiento)
        $resNom = $service->buscarAsentamientosPorTermino('Centro');
        $this->assertNotEmpty($resNom);
    }

    /**
     * Valida los métodos en cascada para filtrar planteles por Estado y Municipio.
     */
    public function test_planteles_cascada_estados_municipios_y_escuelas(): void
    {
        $service = new CatalogoPostalService();

        $estados = $service->obtenerEstadosPlanteles();
        $this->assertNotEmpty($estados);
        $this->assertContains('NAYARIT', $estados);

        $municipios = $service->obtenerMunicipiosPlanteles('NAYARIT');
        $this->assertNotEmpty($municipios);
        $this->assertContains('TEPIC', $municipios);

        $planteles = $service->obtenerPlantelesPorMunicipio('NAYARIT', 'TEPIC');
        $this->assertNotEmpty($planteles);
        $this->assertArrayHasKey('clave_plantel', $planteles[0]);
    }

    /**
     * Valida que el registro de aspirantes guarde calle y número, permita múltiples ejes de conocimiento y no registre promedio.
     */
    public function test_registro_aspirante_guarda_calle_numero_y_multiples_ejes_sin_promedio(): void
    {
        $curpTest = 'TEST070809HNNRRN01';
        DB::table('inscripciones_ejes')->whereIn('folio_inscripcion', function ($q) use ($curpTest) {
            $q->select('folio_inscripcion')->from('inscripciones')->where('curp_alumno', $curpTest);
        })->delete();
        DB::table('inscripciones')->where('curp_alumno', $curpTest)->delete();
        DB::table('historial_alumnos_plantel')->where('curp', $curpTest)->delete();
        DB::table('alumnos')->where('curp', $curpTest)->delete();
        DB::table('cuentas_acceso')->where('curp', $curpTest)->delete();
        DB::table('personas')->where('curp', $curpTest)->delete();

        $asenta = DB::table('asentamientos')->where('codigo_postal', '63000')->first();
        $plantel = PlantelMedioSuperior::where('clave_plantel', '18DCT0100F')->first();

        // La procedencia exige que el plantel esté inscrito en la convocatoria activa.
        DB::table('convocatoria_planteles_participantes')->updateOrInsert(
            [
                'codigo_convocatoria' => DB::table('convocatorias')->where('activo', 1)->orderByDesc('anio')->value('codigo_convocatoria'),
                'clave_plantel' => $plantel->clave_plantel,
            ],
            ['codigo_estado' => 'CONF']
        );

        Livewire::test(RegistroAspirante::class)
            ->set('curp', $curpTest)
            ->set('nombre', 'Carlos')
            ->set('primer_apellido', 'Navarro')
            ->set('correo_electronico', 'carlos.navarro@tecnm.mx')
            ->set('codigo_postal', '63000')
            ->set('id_asentamiento', $asenta->id_asentamiento)
            ->set('calle', 'Avenida Insurgentes')
            ->set('numero_exterior', '456')
            ->set('numero_interior', 'B')
            ->set('clave_plantel', $plantel->clave_plantel)
            ->set('numero_control_ems', 'CTL-2027-99881')
            ->set('semestre', 6)
            ->set('codigos_ejes', ['MAT', 'FIS', 'QUI'])
            ->call('registrar')
            ->assertHasNoErrors()
            ->assertSet('registro_exitoso', true);

        // 1. Validar que la persona guardó calle y números
        $persona = Persona::where('curp', $curpTest)->first();
        $this->assertNotNull($persona);
        $this->assertEquals('AVENIDA INSURGENTES', $persona->calle);
        $this->assertEquals('456', $persona->numero_exterior);
        $this->assertEquals('B', $persona->numero_interior);
        $this->assertEquals('63000', $persona->codigo_postal);
        $this->assertEquals($asenta->id_asentamiento, $persona->id_asentamiento);

        // 2. Validar que el alumno NO registra promedio (es null)
        $this->assertDatabaseHas('alumnos', [
            'curp' => $curpTest,
            'semestre' => 6,
            'promedio_general' => null,
        ]);

        // 3. Validar que los 3 ejes quedaron registrados en la tabla de detalle normalizada
        $this->assertDatabaseHas('inscripciones_ejes', ['codigo_eje' => 'MAT']);
        $this->assertDatabaseHas('inscripciones_ejes', ['codigo_eje' => 'FIS']);
        $this->assertDatabaseHas('inscripciones_ejes', ['codigo_eje' => 'QUI']);
    }
}
