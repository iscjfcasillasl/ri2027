<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_historial_directores_itnn AS
            SELECT
                h.clave_plantel,
                h.curp_director,
                h.fecha_inicio,
                h.fecha_fin,
                COALESCE(
                    NULLIF(TRIM(h.nombre_director), ''),
                    NULLIF(TRIM(CONCAT_WS(' ', per.nombre, per.primer_apellido, per.segundo_apellido)), '')
                ) AS nombre_director,
                h.cargo_director,
                h.correo_institucional,
                h.oficio_designacion,
                h.ruta_firma_director,
                h.ruta_fotografia_director,
                h.cve_estatus_cargo,
                COALESCE(ecd.nombre_estatus, h.cve_estatus_cargo) AS estatus_cargo_descripcion,
                h.vigente,
                h.created_at,
                (
                    SELECT ufa.hash_sha256_firma
                    FROM usuario_firma_autografa ufa
                    WHERE ufa.curp = h.curp_director
                    ORDER BY ufa.activo DESC, ufa.fecha_registro DESC
                    LIMIT 1
                ) AS hash_sha256_firma
            FROM historial_directores_itnn h
            LEFT JOIN personas per ON per.curp = h.curp_director
            LEFT JOIN cat_estatus_cargo_director ecd ON ecd.cve_estatus_cargo = h.cve_estatus_cargo
        SQL);
    }

    public function down(): void
    {
        // Vista no destructiva
    }
};
