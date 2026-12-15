<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_validar_inscripcion_alumno');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_validar_inscripcion_alumno(
                IN p_folio_inscripcion VARCHAR(25),
                IN p_curp_coordinador CHAR(18),
                IN p_nuevo_estado VARCHAR(15),
                IN p_observaciones TEXT
            )
            BEGIN
                DECLARE v_clave_plantel_alumno VARCHAR(30) DEFAULT NULL;
                DECLARE v_clave_plantel_coord VARCHAR(30) DEFAULT NULL;
                DECLARE v_rol_coord VARCHAR(20) DEFAULT NULL;
                DECLARE v_existe INT DEFAULT 0;

                SELECT COUNT(*), COALESCE(MAX(clave_plantel), '')
                INTO v_existe, v_clave_plantel_alumno
                FROM inscripciones
                WHERE folio_inscripcion = p_folio_inscripcion;

                IF v_existe = 0 OR v_clave_plantel_alumno = '' THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Inscripción no encontrada en el padrón de aspirantes.';
                END IF;

                SELECT codigo_rol INTO v_rol_coord
                FROM cuentas_acceso
                WHERE curp = p_curp_coordinador
                LIMIT 1;

                IF v_rol_coord NOT IN ('ADM', 'SUPER_ADMIN') THEN
                    -- a) Coordinador activo del plantel
                    SELECT clave_plantel INTO v_clave_plantel_coord
                    FROM plantel_coordinadores
                    WHERE curp_coordinador = p_curp_coordinador
                      AND codigo_estado = 'ACT'
                      AND fecha_fin IS NULL
                    LIMIT 1;

                    -- b) Director vigente en historial_directores_plantel
                    IF v_clave_plantel_coord IS NULL THEN
                        SELECT clave_plantel INTO v_clave_plantel_coord
                        FROM historial_directores_plantel
                        WHERE curp = p_curp_coordinador
                          AND codigo_estado = 'ACT'
                          AND fecha_fin IS NULL
                        LIMIT 1;
                    END IF;

                    -- c) Director actual en planteles_configuracion
                    IF v_clave_plantel_coord IS NULL THEN
                        SELECT clave_plantel INTO v_clave_plantel_coord
                        FROM planteles_configuracion
                        WHERE curp_director_actual = p_curp_coordinador
                        LIMIT 1;
                    END IF;

                    -- d) Docente / Orientador / Evaluador vigente en historial_docentes_plantel (PK curp)
                    IF v_clave_plantel_coord IS NULL THEN
                        SELECT clave_plantel INTO v_clave_plantel_coord
                        FROM historial_docentes_plantel
                        WHERE curp = p_curp_coordinador
                          AND fecha_fin IS NULL
                        LIMIT 1;
                    END IF;

                    IF v_clave_plantel_coord IS NULL OR v_clave_plantel_coord != v_clave_plantel_alumno THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'ABAC Denegado: No cuenta con permisos para validar aspirantes de una institución distinta a la suya.';
                    END IF;
                END IF;

                UPDATE inscripciones
                SET codigo_estado = p_nuevo_estado
                WHERE folio_inscripcion = p_folio_inscripcion;

                INSERT INTO bitacora_auditoria_sistema (
                    folio_auditoria,
                    hash_evento,
                    nombre_tabla,
                    tipo_operacion,
                    clave_primaria_anterior,
                    clave_primaria_nueva,
                    descripcion_evento,
                    usuario_bd,
                    ip_cliente,
                    fecha_hora
                ) VALUES (
                    UUID(),
                    SHA2(CONCAT(p_folio_inscripcion, p_curp_coordinador, p_nuevo_estado, CURRENT_TIMESTAMP(6)), 256),
                    'inscripciones',
                    CONCAT('VALIDACION_', p_nuevo_estado),
                    p_folio_inscripcion,
                    p_folio_inscripcion,
                    CONCAT('Validación efectuada por ', p_curp_coordinador, ' al estado ', p_nuevo_estado, '. Observaciones: ', COALESCE(p_observaciones, 'Sin observaciones')),
                    CURRENT_USER(),
                    '127.0.0.1',
                    CURRENT_TIMESTAMP(6)
                );
            END;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_validar_inscripcion_alumno');
    }
};
