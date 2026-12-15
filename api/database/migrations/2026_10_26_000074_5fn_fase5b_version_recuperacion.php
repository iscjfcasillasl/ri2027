<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** PLA-059 · Fase 5b: marcador de versión del flujo de recuperación por SP. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => '5FN-5.2'],
            [
                'descripcion' => 'Fase 5b: recuperación de contraseña por SP; baseline 186',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }

    public function down(): void
    {
        DB::table('esquema_versiones')->where('codigo_version', '5FN-5.2')->delete();
        DB::table('esquema_versiones')->where('codigo_version', '5FN-5.1')->update(['es_actual' => 1]);
    }
};
