<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\RecuperacionContrasenaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PLA-052 · Historial de contraseñas y recuperación por correo/CURP.
 */
class HistorialContrasenasTest extends TestCase
{
    use DatabaseTransactions;

    private const CURP = 'HIST850101HNNRRS01';

    private const CORREO = 'historial.contra@ems-pruebas.edu.mx';

    private string $contrasenaActual = 'Anterior#1';

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('personas')->insert([
            'curp' => self::CURP,
            'nombre' => 'PRUEBA',
            'primer_apellido' => 'HISTORIAL',
            'segundo_apellido' => 'CONTRASENA',
            'correo_electronico' => self::CORREO,
            'telefono' => '3191000000',
        ]);

        DB::table('cuentas_acceso')->insert([
            'curp' => self::CURP,
            'correo_acceso' => self::CORREO,
            'contrasena_hash' => Hash::make($this->contrasenaActual),
            'codigo_rol' => 'ALUM',
            'metodo_autenticacion' => 'CREDENCIALES',
            'cuenta_confirmada' => 1,
            'activo' => 1,
        ]);

        DB::table('historial_contrasenas')->insert([
            'curp' => self::CURP,
            'contrasena_hash' => Hash::make($this->contrasenaActual),
            'fecha_cambio' => now(),
            'origen' => 'REGISTRO',
        ]);
    }

    public function test_rechaza_reutilizar_la_contrasena_actual_o_una_anterior(): void
    {
        $servicio = app(RecuperacionContrasenaService::class);

        $tokenMismo = $this->crearToken('mismo');
        $resultadoMismo = $servicio->restablecerContrasena($tokenMismo, $this->contrasenaActual, $this->contrasenaActual);
        $this->assertFalse($resultadoMismo['exito']);
        $this->assertStringContainsString('reutilizar', $resultadoMismo['mensaje']);

        $tokenNuevo = $this->crearToken('nuevo');
        $hashAnterior = (string) DB::table('cuentas_acceso')->where('curp', self::CURP)->value('contrasena_hash');
        $resultadoNuevo = $servicio->restablecerContrasena($tokenNuevo, 'Nueva#2027', 'Nueva#2027');
        $this->assertTrue($resultadoNuevo['exito']);

        $this->assertDatabaseHas('historial_contrasenas', [
            'curp' => self::CURP,
            'contrasena_hash' => $hashAnterior,
        ]);

        $tokenViejo = $this->crearToken('viejo');
        $resultadoViejo = $servicio->restablecerContrasena($tokenViejo, $this->contrasenaActual, $this->contrasenaActual);
        $this->assertFalse($resultadoViejo['exito']);
        $this->assertStringContainsString('reutilizar', $resultadoViejo['mensaje']);

        $tokenFinal = $this->crearToken('final');
        $resultadoFinal = $servicio->restablecerContrasena($tokenFinal, 'OtraClave#2027', 'OtraClave#2027');
        $this->assertTrue($resultadoFinal['exito']);
    }

    public function test_recuperacion_encuentra_correo_sin_importar_mayusculas_ni_espacios(): void
    {
        $resultado = app(RecuperacionContrasenaService::class)
            ->solicitarRecuperacion('  ' . strtoupper(self::CORREO) . '  ');

        $this->assertTrue($resultado['exito']);
        $this->assertSame(self::CORREO, $resultado['correo']);
    }

    private function crearToken(string $sufijo): string
    {
        $idToken = 'hist' . $sufijo . Str::lower(Str::random(40));

        DB::table('tokens_recuperacion_contrasena')->insert([
            'id_token' => $idToken,
            'curp' => self::CURP,
            'correo_acceso' => self::CORREO,
            'token_hash' => hash('sha256', $idToken),
            'fecha_expiracion' => now()->addHour(),
            'utilizado' => 0,
            'fecha_creacion' => now(),
        ]);

        return $idToken;
    }
}
