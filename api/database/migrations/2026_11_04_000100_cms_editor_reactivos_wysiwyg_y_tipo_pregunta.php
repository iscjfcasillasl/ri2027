<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Actualización de Vista y Stored Procedure para Editor CMS de Reactivos (PLA-096).
     */
    public function up(): void
    {
        // 1. Actualizar vista vw_reactivos_stem_catalogo con tipo de pregunta
        DB::statement("
            CREATE OR REPLACE VIEW `vw_reactivos_stem_catalogo` AS
            SELECT 
                r.clave_reactivo AS clave,
                r.codigo_asignatura AS codigo_asignatura,
                a.nombre AS nombre_asignatura,
                e.codigo_eje AS codigo_eje,
                e.nombre AS nombre_eje,
                r.planteamiento AS planteamiento,
                r.ruta_imagen AS ruta_imagen,
                r.justificacion AS justificacion,
                r.nivel_dificultad AS nivel_dificultad,
                r.codigo_tipo_pregunta AS codigo_tipo_pregunta,
                COALESCE(tp.nombre, 'Opción Múltiple (Respuesta Única)') AS nombre_tipo_pregunta,
                r.codigo_estado AS codigo_estado,
                r.curp_autor AS curp_autor,
                r.clave_plantel_autor AS clave_plantel_autor,
                pl.nombre AS nombre_plantel_autor,
                r.codigo_subsistema_autor AS codigo_subsistema_autor,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_autor
            FROM reactivos r
            LEFT JOIN asignaturas a ON r.codigo_asignatura = a.codigo_asignatura
            LEFT JOIN ejes_conocimiento e ON a.codigo_eje = e.codigo_eje
            LEFT JOIN cat_tipos_pregunta tp ON r.codigo_tipo_pregunta = tp.codigo_tipo
            LEFT JOIN planteles_medio_superior pl ON r.clave_plantel_autor = pl.clave_plantel
            LEFT JOIN personas p ON r.curp_autor = p.curp
        ");

        // 2. Actualizar stored procedure sp_actualizar_reactivo_stem
        DB::statement("DROP PROCEDURE IF EXISTS `sp_actualizar_reactivo_stem`");
        DB::statement("
            CREATE PROCEDURE `sp_actualizar_reactivo_stem`(
                IN p_clave VARCHAR(50),
                IN p_planteamiento LONGTEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_justificacion TEXT,
                IN p_nivel_dificultad INT,
                IN p_codigo_estado VARCHAR(10),
                IN p_codigo_tipo_pregunta VARCHAR(10)
            )
            BEGIN
                UPDATE reactivos
                SET
                    planteamiento = p_planteamiento,
                    ruta_imagen = p_ruta_imagen,
                    justificacion = p_justificacion,
                    nivel_dificultad = p_nivel_dificultad,
                    codigo_estado = p_codigo_estado,
                    codigo_tipo_pregunta = COALESCE(p_codigo_tipo_pregunta, codigo_tipo_pregunta, 'OPC_UNI')
                WHERE clave_reactivo = p_clave;
            END
        ");
    }

    public function down(): void
    {
        // Reversión idempotente
    }
};
