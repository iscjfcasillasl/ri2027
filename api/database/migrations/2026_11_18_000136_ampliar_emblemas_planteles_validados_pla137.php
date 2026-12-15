<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Homologar logotipo de subsistema CECYTEN apuntando a la ruta existente
        DB::table('cat_subsistemas')
            ->where('cve_subsistema', 'CECYTEN')
            ->whereNull('ruta_logotipo')
            ->update(['ruta_logotipo' => 'images/subsistemas/sub_cecyte_1793993541.webp']);

        // 2. Extender vw_planteles_participantes_postal con logo_plantel y ruta_emblema
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_planteles_participantes_postal AS
            SELECT 
                p.clave_plantel AS clave_plantel,
                p.nombre AS nombre_plantel,
                p.nombre AS nombre,
                p.codigo_subsistema AS codigo_subsistema,
                p.tipo_sostenimiento AS tipo_sostenimiento,
                p.participa_evento AS participa_evento,
                p.activo AS activo,
                v.municipio AS municipio,
                v.estado AS estado,
                v.localidad AS localidad,
                v.codigo_postal AS codigo_postal,
                v.id_asentamiento AS id_asentamiento,
                v.nombre_asentamiento AS nombre_asentamiento,
                COALESCE(v.siglas_subsistema, cs.siglas, p.codigo_subsistema, 'EMS') AS siglas_subsistema,
                COALESCE(v.nombre_subsistema, cs.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
                cs.ruta_logotipo AS logo_subsistema,
                pc.ruta_logotipo AS logo_plantel,
                COALESCE(pc.ruta_logotipo, cs.ruta_logotipo) AS ruta_emblema
            FROM planteles_medio_superior p
            JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
            JOIN (
                SELECT DISTINCT cpp.clave_plantel AS clave_plantel
                FROM convocatoria_planteles_participantes cpp
                JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                WHERE cpp.codigo_estado = 'CONF' AND c.activo = 1
            ) act ON act.clave_plantel = p.clave_plantel
            LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
            LEFT JOIN planteles_configuracion pc ON pc.clave_plantel = p.clave_plantel
            WHERE p.activo = 1 
              AND p.deleted_at IS NULL 
              AND v.deleted_at IS NULL;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_planteles_participantes_postal AS
            SELECT 
                p.clave_plantel AS clave_plantel,
                p.nombre AS nombre_plantel,
                p.nombre AS nombre,
                p.codigo_subsistema AS codigo_subsistema,
                p.tipo_sostenimiento AS tipo_sostenimiento,
                p.participa_evento AS participa_evento,
                p.activo AS activo,
                v.municipio AS municipio,
                v.estado AS estado,
                v.localidad AS localidad,
                v.codigo_postal AS codigo_postal,
                v.id_asentamiento AS id_asentamiento,
                v.nombre_asentamiento AS nombre_asentamiento,
                COALESCE(v.siglas_subsistema, cs.siglas, p.codigo_subsistema, 'EMS') AS siglas_subsistema,
                COALESCE(v.nombre_subsistema, cs.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
                cs.ruta_logotipo AS logo_subsistema
            FROM planteles_medio_superior p
            JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
            JOIN (
                SELECT DISTINCT cpp.clave_plantel AS clave_plantel
                FROM convocatoria_planteles_participantes cpp
                JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                WHERE cpp.codigo_estado = 'CONF' AND c.activo = 1
            ) act ON act.clave_plantel = p.clave_plantel
            LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
            WHERE p.activo = 1 
              AND p.deleted_at IS NULL 
              AND v.deleted_at IS NULL;
        SQL);
    }
};
