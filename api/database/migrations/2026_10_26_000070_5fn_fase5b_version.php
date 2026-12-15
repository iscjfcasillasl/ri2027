<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** PLA-059 · Fase 5: registra la versión de gobierno y migración a vistas/SP. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => '5FN-5.0'],
            [
                'descripcion' => 'Fase 5: gobierno de acceso a datos, baseline y vistas/SP por agregado',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }

    public function down(): void
    {
        DB::table('esquema_versiones')->where('codigo_version', '5FN-5.0')->delete();
        DB::table('esquema_versiones')->where('codigo_version', '5FN-4.1')->update(['es_actual' => 1]);
    }
};
