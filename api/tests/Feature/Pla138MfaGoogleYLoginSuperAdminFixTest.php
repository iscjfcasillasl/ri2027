<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Pla138MfaGoogleYLoginSuperAdminFixTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Auth::guard('web')->logout();
    }

    public function test_login_superadmin_con_contrasena_oficial_retoiguana(): void
    {
        $usuario = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();
        $hashOriginal = $usuario->contrasena_hash;
        $usuario->contrasena_hash = Hash::make('RetoIguana2027@ITNN');
        $usuario->save();

        try {
            $response = $this->post(route('login.post'), [
                'identificador' => 'retoiguana@nortenayarit.tecnm.mx',
                'password' => 'RetoIguana2027@ITNN',
            ]);

            $response->assertRedirect('/dashboard/admin');
            $this->assertTrue(Auth::guard('web')->check());
            $this->assertSame('ITNN000101HNNSAD00', Auth::guard('web')->user()->curp);
            $this->assertSame('SUPER_ADMIN', Auth::guard('web')->user()->codigo_rol);
        } finally {
            $usuario->contrasena_hash = $hashOriginal;
            $usuario->save();
        }
    }

    public function test_login_superadmin_rechaza_claves_hardcodeadas_sin_hash_valido(): void
    {
        $usuario = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();
        $hashOriginal = $usuario->contrasena_hash;
        $usuario->contrasena_hash = Hash::make('ClaveUnicaSegura#9988');
        $usuario->save();

        try {
            $response = $this->post(route('login.post'), [
                'identificador' => 'retoiguana@nortenayarit.tecnm.mx',
                'password' => 'Admin#2027!',
            ]);

            $response->assertSessionHas('error_login');
            $this->assertFalse(Auth::guard('web')->check());
        } finally {
            $usuario->contrasena_hash = $hashOriginal;
            $usuario->save();
        }
    }

    public function test_flujo_completo_mfa_google_sin_falsos_positivos_de_sesion_inactiva(): void
    {
        $usuario = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();
        $codigoMfa = '202700';
        $usuario->codigo_mfa_correo = $codigoMfa;
        $usuario->fecha_expiracion_mfa_correo = now()->addMinutes(10);
        $usuario->save();

        // 1. Visitar pantalla de verificación MFA con CURP en la query string
        $vistaResponse = $this->get(route('login', [
            'mfa' => 1,
            'curp' => $usuario->curp,
        ]));

        $vistaResponse->assertOk();
        $vistaResponse->assertSee('Validación de Código Institucional');
        $vistaResponse->assertSee($usuario->curp);

        // 2. Enviar código de verificación MFA
        $verifResponse = $this->post(route('login.google.verificar'), [
            'curp' => $usuario->curp,
            'codigo_mfa' => $codigoMfa,
        ]);

        $verifResponse->assertRedirect('/dashboard/admin');
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertSame($usuario->curp, Auth::guard('web')->user()->curp);

        // 3. Confirmar que el código temporal fue consumido
        $usuario->refresh();
        $this->assertNull($usuario->codigo_mfa_correo);
    }

    public function test_codigo_mfa_invalido_es_rechazado_y_mantiene_flujo_activo(): void
    {
        $usuario = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();
        $usuario->codigo_mfa_correo = '999111';
        $usuario->fecha_expiracion_mfa_correo = now()->addMinutes(10);
        $usuario->save();

        $this->withSession([
            'mfa_google_requerido' => true,
            'curp_mfa' => $usuario->curp,
        ]);

        $response = $this->post(route('login.google.verificar'), [
            'curp' => $usuario->curp,
            'codigo_mfa' => '000000',
        ]);

        $response->assertRedirect(route('login', ['mfa' => 1]));
        $response->assertSessionHas('error_login');
        $this->assertFalse(Auth::guard('web')->check());
    }

    public function test_reenviar_codigo_mfa_actualiza_codigo_en_bd(): void
    {
        $usuario = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();
        $usuario->codigo_mfa_correo = '111111';
        $usuario->fecha_expiracion_mfa_correo = now()->addMinutes(5);
        $usuario->save();

        $response = $this->withSession([
            'mfa_google_requerido' => true,
            'curp_mfa' => $usuario->curp,
        ])->post(route('login.google.reenviar'), [
            'curp' => $usuario->curp,
        ]);

        $response->assertRedirect(route('login', ['mfa' => 1]));
        $usuario->refresh();
        $this->assertNotSame('111111', $usuario->codigo_mfa_correo);
        $this->assertSame(6, strlen((string) $usuario->codigo_mfa_correo));
    }
}
