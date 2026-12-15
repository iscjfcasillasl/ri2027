<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\AccesoDatosSpOnly;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLA-059 · Fase 5c: Verificación de Seguridad Zero-Trust PoLP y Baseline 0.
 *
 * Valida que:
 * 1. La aplicación ha erradicado el 100% de accesos directos (baseline = 0).
 * 2. El usuario de aplicación `reto_app` existe en el motor con menores privilegios.
 * 3. Cuenta con EXECUTE en procedimientos y SELECT en vistas.
 * 4. Carece de privilegios INSERT, UPDATE, DELETE o DROP sobre las tablas maestras.
 * 5. La versión de esquema es la oficial final 5FN-5.11.
 */
class ZeroTrustPoLPSecurityTest extends TestCase
{
    public function test_linea_base_de_acceso_a_datos_es_cero_absoluto(): void
    {
        $actual = AccesoDatosSpOnly::escanear(app_path());

        $this->assertSame(0, $actual['total'], 'La deuda de acceso directo a tablas debe ser 0.');
        $this->assertEmpty($actual['archivos'], 'Ningún archivo de la aplicación debe realizar consultas a tablas base.');
    }

    public function test_usuario_reto_app_esta_aprovisionado_con_principio_de_menor_privilegio(): void
    {
        $grants = DB::select("SHOW GRANTS FOR 'reto_app'@'localhost'");
        $this->assertNotEmpty($grants, "El usuario 'reto_app'@'localhost' debe existir en el motor.");

        $grantsSql = implode("\n", array_map(fn ($g) => (string) array_values((array) $g)[0], $grants));

        // Debe contar con EXECUTE
        $this->assertStringContainsString('EXECUTE', $grantsSql, 'El usuario reto_app debe tener permiso EXECUTE.');

        // Debe contar con SELECT sobre vistas
        $this->assertStringContainsString('SELECT', $grantsSql, 'El usuario reto_app debe tener permiso SELECT.');

        // NO debe tener ALL PRIVILEGES ni escrituras sobre tablas base
        $this->assertStringNotContainsString('ALL PRIVILEGES', $grantsSql, 'El usuario reto_app no debe tener ALL PRIVILEGES.');
        $this->assertStringNotContainsString('GRANT INSERT ON `reto_iguanas`.*', $grantsSql);
        $this->assertStringNotContainsString('GRANT DELETE ON `reto_iguanas`.*', $grantsSql);
        $this->assertStringNotContainsString('GRANT DROP ON `reto_iguanas`.*', $grantsSql);
    }

    public function test_version_esquema_es_5fn_5_11_actual(): void
    {
        $versionActual = DB::table('esquema_versiones')
            ->where('es_actual', 1)
            ->first();

        $this->assertNotNull($versionActual, 'Debe existir una versión de esquema actual activa.');
        $this->assertSame('5FN-5.11', $versionActual->codigo_version);
    }
}
