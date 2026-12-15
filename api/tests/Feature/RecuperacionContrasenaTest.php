<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\RecuperacionContrasenaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PLA-059 · Fase 5b — Recuperación de contraseña por SP.
 *
 * Cubre tokens inválidos/usados/expirados, cambio de contraseña, historial
 * y login posterior con la nueva contraseña.
 */
class RecuperacionContrasenaTest extends TestCase
{
    use DatabaseTransactions;

    private const CURP = 'RCV5010101HNNRRC01';

    private const CORREO = 'recuperacion.sp@ems-pruebas.edu.mx';

    private const CONTRA_SENA_ACTUAL = 'Anterior#1';

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('personas')->insert([
            'curp' => self::CURP,
            'nombre' => 'PRUEBA',
            'primer_apellido' => 'RECUPERACION',
            'segundo_apellido' => 'SP',
            'correo_electronico' => self::CORREO,
            'telefono' => '3191000001',
        ]);

        DB::table('cuentas_acceso')->insert([
            'curp' => self::CURP,
            'correo_acceso' => self::CORREO,
            'contrasena_hash' => Hash::make(self::CONTRA_SENA_ACTUAL),
            'codigo_rol' => 'ALUM',
            'metodo_autenticacion' => 'CREDENCIALES',
            'cuenta_confirmada' => 1,
            'activo' => 1,
        ]);

        DB::table('historial_contrasenas')->insert([
            'curp' => self::CURP,
            'contrasena_hash' => Hash::make(self::CONTRA_SENA_ACTUAL),
            'fecha_cambio' => now()->format('Y-m-d H:i:s.u'),
            'origen' => 'REGISTRO',
        ]);
    }

    public function test_token_invalido_usado_o_expirado_es_rechazado(): void
    {
        $servicio = app(RecuperacionContrasenaService::class);
        $nueva = 'Nueva#2027';

        // Inexistente.
        $resultado = $servicio->restablecerContrasena('token-inexistente-5b', $nueva, $nueva);
        $this->assertFalse($resultado['exito']);
        $this->assertStringContainsString('inválido', $resultado['mensaje']);

        // Expirado.
        $expirado = 'tok' . Str::lower(Str::random(45));
        $this->insertarToken($expirado, now()->subMinute(), 0);

        $resultadoExpirado = $servicio->restablecerContrasena($expirado, $nueva, $nueva);
        $this->assertFalse($resultadoExpirado['exito']);
        $this->assertStringContainsString('expirado', $resultadoExpirado['mensaje']);

        // Usado.
        $usado = 'tok' . Str::lower(Str::random(45));
        $this->insertarToken($usado, now()->addHour(), 1);

        $resultadoUsado = $servicio->restablecerContrasena($usado, $nueva, $nueva);
        $this->assertFalse($resultadoUsado['exito']);
        $this->assertStringContainsString('utilizado', $resultadoUsado['mensaje']);
    }

    public function test_restablecimiento_actualiza_hash_marca_token_registra_historial_y_permite_login(): void
    {
        $servicio = app(RecuperacionContrasenaService::class);
        $token = 'tok' . Str::lower(Str::random(45));
        $this->insertarToken($token, now()->addHour(), 0);

        $hashAnterior = (string) DB::table('cuentas_acceso')->where('curp', self::CURP)->value('contrasena_hash');
        $nueva = 'Nueva#2027';

        $resultado = $servicio->restablecerContrasena($token, $nueva, $nueva);

        $this->assertTrue($resultado['exito']);

        $tokenDb = DB::table('tokens_recuperacion_contrasena')->where('id_token', $token)->first();
        $this->assertSame(1, (int) $tokenDb->utilizado);

        $hashNuevo = (string) DB::table('cuentas_acceso')->where('curp', self::CURP)->value('contrasena_hash');
        $this->assertNotSame($hashAnterior, $hashNuevo);
        $this->assertTrue(Hash::check($nueva, $hashNuevo));

        // El historial registra el hash reemplazado y el SP lo expone.
        $this->assertDatabaseHas('historial_contrasenas', [
            'curp' => self::CURP,
            'contrasena_hash' => $hashAnterior,
        ]);

        $historial = DB::select('CALL sp_listar_historial_contrasenas(?, ?)', [self::CURP, 10]);
        $this->assertNotEmpty($historial);
        $this->assertContains($hashAnterior, array_map(
            static fn (object $fila): string => (string) $fila->contrasena_hash,
            $historial
        ));

        // Login posterior con la nueva contraseña.
        $this->assertTrue(Auth::guard('web')->attempt([
            'correo_acceso' => self::CORREO,
            'password' => $nueva,
        ]));
        $this->assertSame(self::CURP, (string) Auth::guard('web')->user()?->curp);
        Auth::guard('web')->logout();
    }

    private function insertarToken(string $idToken, \DateTimeInterface $expiracion, int $utilizado): void
    {
        DB::table('tokens_recuperacion_contrasena')->insert([
            'id_token' => $idToken,
            'curp' => self::CURP,
            'correo_acceso' => self::CORREO,
            'token_hash' => hash('sha256', $idToken),
            'fecha_expiracion' => $expiracion,
            'utilizado' => $utilizado,
            'fecha_creacion' => now(),
        ]);
    }
}
