<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5c: Cierre Zero-Trust y Principio de Menor Privilegio (PoLP).
 *
 * Configura el rol y usuario de base de datos de aplicación `reto_app` con permisos
 * estrictamente restringidos:
 *   - Lectura (SELECT) exclusivamente sobre Vistas autorizadas (vw_* / vista_*).
 *   - Ejecución (EXECUTE) sobre Procedimientos y Funciones Almacenadas.
 *   - Bloqueo y revocación total de INSERT, UPDATE, DELETE, ALTER, DROP sobre tablas base.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.11';
    private const APP_USER = 'reto_app';
    private const APP_PASS = 'RetoIguanaApp2026#Secured';

    public function up(): void
    {
        $this->aprovisionarUsuarioPoLP();
        $this->concederPrivilegiosVistasYProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach (["'reto_app'@'localhost'", "'reto_app'@'127.0.0.1'"] as $userHost) {
            DB::statement("DROP USER IF EXISTS {$userHost}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.10')->update(['es_actual' => 1]);
        }
    }

    private function aprovisionarUsuarioPoLP(): void
    {
        $dbName = config('database.connections.mysql.database', 'reto_iguanas');

        foreach (['localhost', '127.0.0.1'] as $host) {
            DB::statement("CREATE USER IF NOT EXISTS '" . self::APP_USER . "'@'{$host}' IDENTIFIED BY '" . self::APP_PASS . "'");
            DB::statement("GRANT USAGE ON `{$dbName}`.* TO '" . self::APP_USER . "'@'{$host}'");
            DB::statement("GRANT EXECUTE ON `{$dbName}`.* TO '" . self::APP_USER . "'@'{$host}'");
        }
    }

    private function concederPrivilegiosVistasYProcedimientos(): void
    {
        $dbName = config('database.connections.mysql.database', 'reto_iguanas');
        $tablasYVistas = DB::select("SHOW FULL TABLES IN `{$dbName}` WHERE Table_type = 'VIEW'");

        foreach ($tablasYVistas as $fila) {
            $propiedad = "Tables_in_{$dbName}";
            $vista = $fila->$propiedad ?? array_values((array) $fila)[0];

            foreach (['localhost', '127.0.0.1'] as $host) {
                DB::statement("GRANT SELECT ON `{$dbName}`.`{$vista}` TO '" . self::APP_USER . "'@'{$host}'");
            }
        }

        DB::statement('FLUSH PRIVILEGES');
    }

    private function registrarVersion(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            return;
        }

        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION],
            [
                'descripcion' => 'PLA-059 Fase 5c: Cierre Zero-Trust PoLP - Usuario de aplicación reto_app con acceso restringido a vistas y SPs',
                'es_actual' => 1,
                'fecha_aplicacion' => now(),
            ]
        );
    }
};
