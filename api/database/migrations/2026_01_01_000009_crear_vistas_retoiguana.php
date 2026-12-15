<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. vista_consulta_codigo_postal
        DB::statement("
            CREATE OR REPLACE VIEW vista_consulta_codigo_postal AS
            SELECT 
                CAST(LPAD(cp.cp_oficial, 5, '0') AS CHAR(5)) COLLATE utf8mb4_unicode_ci AS codigo_postal,
                ase.id_asentamiento,
                ase.nombre_asentamiento AS asentamiento,
                ta.nombre_tipo_asenta AS tipo_asentamiento,
                mun.nombre_municipio AS municipio,
                est.nombre_estado AS estado,
                COALESCE(ciu.nombre_ciudad, mun.nombre_municipio) AS ciudad,
                COALESCE(cp.zona, 'Urbano') AS zona,
                mun.id_municipio AS clave_municipio,
                est.id_estado AS clave_estado
            FROM codigos_postales cp
            JOIN asentamientos ase ON ase.id_cp = cp.id_cp
            JOIN geo_municipios mun ON mun.id_municipio = ase.id_municipio
            JOIN geo_estados est ON est.id_estado = mun.id_estado
            LEFT JOIN geo_ciudades ciu ON ciu.id_ciudad = ase.id_ciudad
            JOIN geo_tipos_asentamiento ta ON ta.id_tipo_asenta = ase.id_tipo_asenta;
        ");

        // 2. vista_ranking_planteles
        DB::statement("
            CREATE OR REPLACE VIEW vista_ranking_planteles AS
            SELECT 
                ins.codigo_convocatoria,
                p.clave_plantel,
                p.nombre AS nombre_plantel,
                s.siglas AS subsistema,
                COUNT(DISTINCT ex.folio_examen) AS examenes_evaluados,
                ROUND(AVG(ex.calificacion_obtenida), 2) AS promedio_plantel,
                ROUND(AVG(TIMESTAMPDIFF(SECOND, ex.fecha_inicio, ex.fecha_finalizacion)), 0) AS promedio_segundos
            FROM examenes ex
            JOIN inscripciones ins ON ins.folio_inscripcion = ex.folio_inscripcion
            JOIN planteles_medio_superior p ON p.clave_plantel = ex.clave_plantel_alumno
            JOIN subsistemas s ON s.codigo_subsistema = ex.codigo_subsistema_alumno
            WHERE ex.codigo_estado = 'EVAL'
            GROUP BY ins.codigo_convocatoria, p.clave_plantel, p.nombre, s.siglas;
        ");

        // 3. vista_reactivos_criticos
        DB::statement("
            CREATE OR REPLACE VIEW vista_reactivos_criticos AS
            SELECT 
                r.clave_reactivo,
                a.codigo_eje,
                e.nombre AS nombre_eje,
                r.codigo_asignatura,
                a.nombre AS nombre_asignatura,
                r.clave_plantel_autor,
                r.codigo_subsistema_autor,
                m.total_aplicaciones,
                m.total_errores,
                m.tasa_error,
                m.es_critico
            FROM metricas_reactivos m
            JOIN reactivos r ON r.clave_reactivo = m.clave_reactivo
            JOIN asignaturas a ON a.codigo_asignatura = r.codigo_asignatura
            JOIN ejes_conocimiento e ON e.codigo_eje = a.codigo_eje
            WHERE m.es_critico = TRUE OR m.tasa_error >= 75.00;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS vista_reactivos_criticos;");
        DB::statement("DROP VIEW IF EXISTS vista_ranking_planteles;");
        DB::statement("DROP VIEW IF EXISTS vista_consulta_codigo_postal;");
    }
};
