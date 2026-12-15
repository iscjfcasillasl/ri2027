<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-127: Remediación Relacional Perfil ITNN, Plantillas en DataGrid y Bóveda de Firmas
 *
 * 1. Saneamiento de datos históricos en historial_directores_itnn.
 * 2. Asignación formal de Foreign Key fk_hdi_estatus_cargo en historial_directores_itnn(cve_estatus_cargo)
 *    referenciando a cat_estatus_cargo_director(cve_estatus_cargo).
 * 3. Eliminación de Foreign Key fk_perfil_itnn_cargo_dir en perfil_institucional_itnn (el estatus funcional
 *    del cargo pertenece a la relación histórica del director y no al plantel físico).
 * 4. Actualización de vista vw_historial_directores_itnn con descripción normalizada del estatus.
 * 5. Recreación de Stored Procedure sp_registrar_director_itnn_historico con 11 parámetros,
 *    validación de catálogo, cierre defensivo de periodos previos y trazabilidad de firma.
 */
return new class extends Migration
{
    public function up(): void
    {
        $dbName = DB::getDatabaseName();

        // =====================================================================
        // 1. SANEAMIENTO DML PREVIO DE historial_directores_itnn
        // =====================================================================
        DB::statement("
            UPDATE historial_directores_itnn
            SET cve_estatus_cargo = 'ACTIVO'
            WHERE cve_estatus_cargo IS NULL
               OR cve_estatus_cargo = ''
               OR cve_estatus_cargo NOT IN (SELECT cve_estatus_cargo FROM cat_estatus_cargo_director)
        ");

        // =====================================================================
        // 2. CORRECCIÓN DE CLAVES FORÁNEAS (cat_estatus_cargo_director)
        // =====================================================================
        // 2.a Eliminar Foreign Key previa de perfil_institucional_itnn si existe
        $fkPerfilExiste = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'perfil_institucional_itnn' AND CONSTRAINT_NAME = 'fk_perfil_itnn_cargo_dir'",
            [$dbName]
        );
        if ($fkPerfilExiste) {
            DB::unprepared("ALTER TABLE `perfil_institucional_itnn` DROP FOREIGN KEY `fk_perfil_itnn_cargo_dir`");
        }

        // 2.b Agregar Foreign Key a historial_directores_itnn hacia cat_estatus_cargo_director
        $fkHdiExiste = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'historial_directores_itnn' AND CONSTRAINT_NAME = 'fk_hdi_estatus_cargo'",
            [$dbName]
        );
        if (!$fkHdiExiste) {
            DB::unprepared("
                ALTER TABLE `historial_directores_itnn`
                ADD CONSTRAINT `fk_hdi_estatus_cargo`
                FOREIGN KEY (`cve_estatus_cargo`)
                REFERENCES `cat_estatus_cargo_director` (`cve_estatus_cargo`)
                ON UPDATE CASCADE ON DELETE RESTRICT
            ");
        }

        // =====================================================================
        // 3. RECREACIÓN DE VISTA vw_historial_directores_itnn
        // =====================================================================
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_historial_directores_itnn AS
            SELECT
                h.clave_plantel,
                h.curp_director,
                h.fecha_inicio,
                h.fecha_fin,
                h.nombre_director,
                h.cargo_director,
                h.correo_institucional,
                h.oficio_designacion,
                h.ruta_firma_director,
                h.cve_estatus_cargo,
                COALESCE(ecd.nombre_estatus, h.cve_estatus_cargo) AS estatus_cargo_descripcion,
                h.vigente,
                h.created_at
            FROM historial_directores_itnn h
            LEFT JOIN cat_estatus_cargo_director ecd ON ecd.cve_estatus_cargo = h.cve_estatus_cargo
        ");

        // =====================================================================
        // 4. RECREACIÓN DE Stored Procedure sp_registrar_director_itnn_historico
        // =====================================================================
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_registrar_director_itnn_historico");
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_director_itnn_historico(
                IN p_clave_plantel CHAR(10),
                IN p_curp_director CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_cargo VARCHAR(150),
                IN p_correo VARCHAR(120),
                IN p_fecha_inicio DATE,
                IN p_oficio VARCHAR(100),
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_ruta_firma VARCHAR(255)
            )
            BEGIN
                DECLARE v_nombre_completo VARCHAR(150);
                DECLARE v_fecha DATE;
                DECLARE v_firma VARCHAR(255);
                DECLARE v_estatus VARCHAR(20);

                SET v_fecha = COALESCE(p_fecha_inicio, CURDATE());
                SET v_nombre_completo = TRIM(CONCAT_WS(' ', TRIM(p_nombre), TRIM(p_primer_apellido), NULLIF(TRIM(p_segundo_apellido), '')));
                SET v_estatus = COALESCE(NULLIF(TRIM(p_cve_estatus_cargo), ''), 'ACTIVO');

                IF NOT EXISTS (SELECT 1 FROM cat_estatus_cargo_director WHERE cve_estatus_cargo = v_estatus) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El estatus del cargo proporcionado no existe en cat_estatus_cargo_director.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_director) THEN
                    INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico, fecha_registro)
                    VALUES (p_curp_director, TRIM(p_nombre), TRIM(p_primer_apellido), NULLIF(TRIM(p_segundo_apellido), ''), p_correo, NOW());
                END IF;

                INSERT IGNORE INTO directores (curp, correo_institucional) VALUES (p_curp_director, p_correo);

                SET v_firma = COALESCE(
                    NULLIF(TRIM(p_ruta_firma), ''),
                    (SELECT ruta_firma_director FROM historial_directores_itnn WHERE clave_plantel = p_clave_plantel AND curp_director = p_curp_director ORDER BY fecha_inicio DESC LIMIT 1),
                    (SELECT firma_director FROM perfil_institucional_itnn WHERE clave_plantel = p_clave_plantel LIMIT 1),
                    'images/firmas/firma_director_itnn.png'
                );

                -- Cierre defensivo de periodos anteriores si hay relevo de titular o ratificación con nueva fecha
                UPDATE historial_directores_itnn
                SET vigente = NULL,
                    fecha_fin = COALESCE(fecha_fin, v_fecha),
                    cve_estatus_cargo = 'INACTIVO'
                WHERE clave_plantel = p_clave_plantel
                  AND vigente = 'S'
                  AND (curp_director <> p_curp_director OR fecha_inicio < v_fecha);

                INSERT INTO historial_directores_itnn (
                    clave_plantel, curp_director, fecha_inicio, fecha_fin,
                    nombre_director, cargo_director, correo_institucional,
                    oficio_designacion, ruta_firma_director, cve_estatus_cargo, vigente, created_at
                ) VALUES (
                    p_clave_plantel, p_curp_director, v_fecha, NULL,
                    v_nombre_completo, p_cargo, p_correo,
                    NULLIF(TRIM(p_oficio), ''), v_firma, v_estatus, 'S', NOW()
                )
                ON DUPLICATE KEY UPDATE
                    nombre_director = VALUES(nombre_director),
                    cargo_director = VALUES(cargo_director),
                    correo_institucional = VALUES(correo_institucional),
                    oficio_designacion = COALESCE(VALUES(oficio_designacion), oficio_designacion),
                    ruta_firma_director = COALESCE(VALUES(ruta_firma_director), ruta_firma_director),
                    cve_estatus_cargo = VALUES(cve_estatus_cargo),
                    vigente = 'S';

                UPDATE perfil_institucional_itnn
                SET curp_director = p_curp_director,
                    director_nombre = v_nombre_completo,
                    director_cargo = p_cargo,
                    director_correo = p_correo,
                    director_fecha_inicio = v_fecha,
                    director_fecha_fin = NULL,
                    firma_director = v_firma,
                    cve_estatus_cargo = v_estatus,
                    updated_at = NOW()
                WHERE clave_plantel = p_clave_plantel;
            END
        ");
    }

    public function down(): void
    {
        $dbName = DB::getDatabaseName();

        $fkHdiExiste = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'historial_directores_itnn' AND CONSTRAINT_NAME = 'fk_hdi_estatus_cargo'",
            [$dbName]
        );
        if ($fkHdiExiste) {
            DB::unprepared("ALTER TABLE `historial_directores_itnn` DROP FOREIGN KEY `fk_hdi_estatus_cargo`");
        }

        $fkPerfilExiste = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'perfil_institucional_itnn' AND CONSTRAINT_NAME = 'fk_perfil_itnn_cargo_dir'",
            [$dbName]
        );
        if (!$fkPerfilExiste) {
            DB::unprepared("
                ALTER TABLE `perfil_institucional_itnn`
                ADD CONSTRAINT `fk_perfil_itnn_cargo_dir`
                FOREIGN KEY (`cve_estatus_cargo`)
                REFERENCES `cat_estatus_cargo_director` (`cve_estatus_cargo`)
                ON UPDATE CASCADE ON DELETE RESTRICT
            ");
        }
    }
};
