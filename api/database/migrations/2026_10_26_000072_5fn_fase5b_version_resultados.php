<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** PLA-059 · Fase 5b: marcador de versión de la migración de resultados. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => '5FN-5.1'],
            [
                'descripcion' => 'Fase 5b: vista y SP de resultados institucionales; baseline 189',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }

    public function down(): void
    {
        DB::table('esquema_versiones')->where('codigo_version', '5FN-5.1')->delete();
        DB::table('esquema_versiones')->where('codigo_version', '5FN-5.0')->update(['es_actual' => 1]);
    }
};
