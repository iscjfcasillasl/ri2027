<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ActivacionDirectorPlantelMailable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PLA-081 · Pruebas de la Máquina de Estados de Validación de Planteles EMS y Double Opt-In.
 */
class ValidacionPlantelDoubleOptInTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        if (DB::table('personas')->where('curp', 'DIRT990101HNNRXX01')->exists()) {
            DB::table('planteles_medio_superior')
                ->where('clave_plantel', '01DBH0004I')
                ->update(['correo_contacto' => 'direccion.ems@nayarit.edu.mx']);

            DB::table('planteles_configuracion')
                ->where('clave_plantel', '01DBH0004I')
                ->update([
                    'curp_director_actual' => 'DIRT990101HNNRXX01',
                    'correo_contacto' => 'direccion.ems@nayarit.edu.mx',
                ]);

            DB::table('historial_directores_plantel')
                ->where('clave_plantel', '01DBH0004I')
                ->where('curp', '!=', 'DIRT990101HNNRXX01')
                ->update([
                    'fecha_fin' => now()->toDateString(),
                    'codigo_estado' => 'CONC',
                ]);

            DB::table('historial_directores_plantel')
                ->where('clave_plantel', '01DBH0004I')
                ->where('curp', 'DIRT990101HNNRXX01')
                ->update([
                    'fecha_fin' => null,
                    'codigo_estado' => 'ACT',
                ]);

            DB::table('convocatoria_planteles_participantes')
                ->where('clave_plantel', '01DBH0004I')
                ->update([
                    'curp_director_responsable' => 'DIRT990101HNNRXX01',
                ]);
        }
    }

    /**
     * Test 1: Rechazo con HTTP 400 cuando falta el correo electrónico.
     */
    public function test_rechazo_400_cuando_falta_correo_electronico(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $convocatoria = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $this->assertNotNull($convocatoria);

        $clavePlantel = 'TEST_SIN_MAIL';
        DB::table('planteles_medio_superior')->updateOrInsert(
            ['clave_plantel' => $clavePlantel],
            [
                'nombre' => 'PLANTEL PRUEBA SIN CORREO',
                'codigo_subsistema' => 'DGB',
                'tipo_sostenimiento' => 'PUBLICO',
                'codigo_postal' => '20000',
                'id_asentamiento' => '0016K',
                'correo_contacto' => null,
                'participa_evento' => 0,
                'activo' => 1,
            ]
        );

        $curpSinCorreo = 'DIRTEST990101HNN01';
        DB::table('personas')->updateOrInsert(
            ['curp' => $curpSinCorreo],
            [
                'nombre' => 'DIRECTOR',
                'primer_apellido' => 'SIN_CORREO',
                'segundo_apellido' => null,
                'correo_electronico' => null,
            ]
        );
        DB::table('directores')->where('curp', $curpSinCorreo)->update(['correo_institucional' => null]);

        DB::table('planteles_configuracion')->updateOrInsert(
            ['clave_plantel' => $clavePlantel],
            [
                'curp_director_actual' => $curpSinCorreo,
                'nombre_director_manual' => 'DIRECTOR CON NOMBRE PERO SIN CORREO',
                'correo_contacto' => null,
            ]
        );

        $response = $this->actingAs($admin, 'web')
            ->postJson("/dashboard/planteles-ems/{$clavePlantel}/validar-participante");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'code' => 'MISSING_REQUIREMENTS',
                'missing_fields' => ['email'],
                'message' => 'No se puede iniciar el proceso de activación: el plantel no tiene un correo electrónico registrado.',
            ]);

        Mail::assertNothingQueued();
    }

    /**
     * Test 2: Rechazo con HTTP 400 cuando falta el Director asignado.
     */
    public function test_rechazo_400_cuando_falta_director_asignado(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $clavePlantel = 'TEST_SIN_DIR';
        DB::table('planteles_medio_superior')->updateOrInsert(
            ['clave_plantel' => $clavePlantel],
            [
                'nombre' => 'PLANTEL PRUEBA SIN DIRECTOR',
                'codigo_subsistema' => 'DGB',
                'tipo_sostenimiento' => 'PUBLICO',
                'codigo_postal' => '20000',
                'id_asentamiento' => '0016K',
                'participa_evento' => 0,
                'activo' => 1,
            ]
        );

        DB::table('planteles_configuracion')->updateOrInsert(
            ['clave_plantel' => $clavePlantel],
            [
                'curp_director_actual' => null,
                'nombre_director_manual' => null,
                'correo_contacto' => 'contacto.plantel@ems.edu.mx',
            ]
        );

        $response = $this->actingAs($admin, 'web')
            ->postJson("/dashboard/planteles-ems/{$clavePlantel}/validar-participante");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'code' => 'MISSING_REQUIREMENTS',
                'missing_fields' => ['director'],
                'message' => 'No se puede iniciar el proceso de activación: el plantel no tiene un Director asignado.',
            ]);

        Mail::assertNothingQueued();
    }

    /**
     * Test 3: Rechazo con HTTP 400 cuando faltan ambos requisitos.
     */
    public function test_rechazo_400_cuando_faltan_ambos_requisitos(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $clavePlantel = 'TEST_VACIO';
        DB::table('planteles_medio_superior')->updateOrInsert(
            ['clave_plantel' => $clavePlantel],
            [
                'nombre' => 'PLANTEL VACIO SIN NADA',
                'codigo_subsistema' => 'DGB',
                'tipo_sostenimiento' => 'PUBLICO',
                'codigo_postal' => '20000',
                'id_asentamiento' => '0016K',
                'participa_evento' => 0,
                'activo' => 1,
            ]
        );

        DB::table('planteles_configuracion')->updateOrInsert(
            ['clave_plantel' => $clavePlantel],
            [
                'curp_director_actual' => null,
                'nombre_director_manual' => null,
                'correo_contacto' => null,
            ]
        );

        $response = $this->actingAs($admin, 'web')
            ->postJson("/dashboard/planteles-ems/{$clavePlantel}/validar-participante");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'code' => 'MISSING_REQUIREMENTS',
                'missing_fields' => ['email', 'director'],
                'message' => 'El plantel debe contar con un Director asignado y un correo electrónico registrado para proceder con la activación.',
            ]);

        Mail::assertNothingQueued();
    }

    /**
     * Test 4: Éxito en envío de enlace (Step 1) con generación de token 48h y estado PENDIENTE_ACTIVACION.
     */
    public function test_inicio_activacion_exitoso_genera_token_48h_y_despacha_correo(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $convocatoria = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $this->assertNotNull($convocatoria);

        $clavePlantel = '01DBH0004I';
        $correoContacto = 'direccion.ems@nayarit.edu.mx';
        $curpDirector = 'DIRT990101HNNRXX01';

        $response = $this->actingAs($admin, 'web')
            ->postJson("/dashboard/planteles-ems/{$clavePlantel}/validar-participante");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'code' => 'ACTIVATION_EMAIL_SENT',
                'nuevo_estado' => 'PENDIENTE_ACTIVACION',
                'correo_enviado' => true,
            ]);

        Mail::assertQueued(ActivacionDirectorPlantelMailable::class, function ($mail) use ($correoContacto, $clavePlantel) {
            return $mail->hasTo($correoContacto)
                && $mail->clavePlantel === $clavePlantel
                && str_contains($mail->enlaceActivacion, '/activar-plantel/');
        });

        // Verificar en base de datos que el pivote está en PEND_ACTIVACION
        $participacion = DB::table('convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->first();

        $this->assertNotNull($participacion);
        $this->assertEquals('PEND_ACTIVACION', $participacion->codigo_estado);

        // Verificar token en cuentas_acceso con vigencia <= 48 horas
        $cuenta = DB::table('cuentas_acceso')->where('curp', $curpDirector)->first();
        $this->assertNotNull($cuenta);
        $this->assertNotEmpty($cuenta->token_activacion);
        $this->assertNotNull($cuenta->fecha_expiracion_token);
    }

    /**
     * Test 5: Confirmación vía Link de Activación por parte del Director (Step 2 - Web GET).
     */
    public function test_confirmacion_web_activa_plantel_y_redirige_a_activar_cuenta_si_no_tiene_password(): void
    {
        $convocatoria = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $clavePlantel = '01DBH0004I';
        $curpDirector = 'DIRT990101HNNRXX01';
        $token = Str::random(64);

        // Configurar estado en PEND_ACTIVACION y cuenta no confirmada
        DB::table('convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->update(['codigo_estado' => 'PEND_ACTIVACION']);

        DB::table('cuentas_acceso')
            ->where('curp', $curpDirector)
            ->update([
                'token_activacion' => $token,
                'fecha_expiracion_token' => now()->addHours(48),
                'cuenta_confirmada' => 0,
            ]);

        $response = $this->get("/activar-plantel/{$token}");

        // Redirige a configurar contraseña / MFA
        $response->assertRedirect('/activar-cuenta/' . $token);

        // Verificar que el plantel ahora está CONF (ACTIVO) y participa_evento = 1
        $participacion = DB::table('convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->first();
        $this->assertEquals('CONF', $participacion->codigo_estado);

        $plantel = DB::table('planteles_medio_superior')->where('clave_plantel', $clavePlantel)->first();
        $this->assertEquals(1, $plantel->participa_evento);
    }

    /**
     * Test 6: Confirmación vía API REST (Step 2 - API POST).
     */
    public function test_confirmacion_api_retorna_plantel_activated_y_nuevo_estado_activo(): void
    {
        $convocatoria = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $clavePlantel = '01DBH0004I';
        $curpDirector = 'DIRT990101HNNRXX01';
        $token = Str::random(64);

        DB::table('convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->update(['codigo_estado' => 'PEND_ACTIVACION']);

        DB::table('cuentas_acceso')
            ->where('curp', $curpDirector)
            ->update([
                'token_activacion' => $token,
                'fecha_expiracion_token' => now()->addHours(48),
                'cuenta_confirmada' => 1,
            ]);

        $response = $this->postJson('/api/planteles/confirmar-activacion', ['token' => $token]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'code' => 'PLANTEL_ACTIVATED',
                'message' => 'El plantel y su Director han sido activados correctamente en la plataforma.',
                'nuevo_estado' => 'ACTIVO',
                'clave_plantel' => $clavePlantel,
            ]);
    }

    /**
     * Test 7: Enlace expirado (> 48 horas) transiciona a estado EXPIRADO y responde HTTP 410.
     */
    public function test_enlace_expirado_transiciona_a_expirado_y_responde_410(): void
    {
        $convocatoria = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $clavePlantel = '01DBH0004I';
        $curpDirector = 'DIRT990101HNNRXX01';
        $tokenExpirado = Str::random(64);

        DB::table('convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->update(['codigo_estado' => 'PEND_ACTIVACION']);

        DB::table('cuentas_acceso')
            ->where('curp', $curpDirector)
            ->update([
                'token_activacion' => $tokenExpirado,
                'fecha_expiracion_token' => now()->subHours(50), // 50 horas en el pasado (> 48h)
            ]);

        $response = $this->get("/activar-plantel/{$tokenExpirado}");
        $response->assertStatus(410);

        // Verificar que el estado del plantel transicionó a EXPIRADO
        $participacion = DB::table('convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->first();
        $this->assertEquals('EXPIRADO', $participacion->codigo_estado);
    }
}
