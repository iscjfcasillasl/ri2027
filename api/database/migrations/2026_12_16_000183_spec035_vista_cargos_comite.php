<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_cat_cargos_comite AS
            SELECT
                cc.cve_cargo_comite,
                cc.nombre_cargo,
                cc.cve_tipo_comite,
                tc.nombre_tipo AS nombre_tipo_comite,
                cc.aparece_en_constancias,
                cc.orden_jerarquico,
                cc.es_activo
            FROM cat_cargos_comite cc
            LEFT JOIN cat_tipos_comite tc ON tc.cve_tipo_comite = cc.cve_tipo_comite
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_cargos_comite');
    }
};
