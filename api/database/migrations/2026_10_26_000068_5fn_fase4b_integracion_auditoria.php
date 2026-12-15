<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 4b: sólo versionado 5FN-4.1.
 * La integración de servicios usa las tablas/SP creados en la Fase 4a.
 */
return new class extends Migration
{
    private const VERSION = '5FN-4.1';

    public function up(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            return;
        }

        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION],
            [
                'descripcion' => 'Fase 4b 5FN: integración de servicios a la auditoría atómica con serialización de cadena por GET_LOCK.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            return;
        }

        DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
        DB::table('esquema_versiones')->update(['es_actual' => 0]);
        DB::table('esquema_versiones')->where('codigo_version', '5FN-4.0')->update(['es_actual' => 1]);
    }
};
