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
        // 1. Vista para el catálogo dinámico de sostenimientos
        DB::statement("
            CREATE OR REPLACE VIEW vw_cat_tipos_sostenimiento AS
            SELECT codigo_sostenimiento, nombre_sostenimiento, regimen_general, descripcion, activo, orden
            FROM cat_tipos_sostenimiento
        ");

        // 2. Vista consolidada para el directorio de coordinadores de planteles EMS
        DB::statement("
            CREATE OR REPLACE VIEW vw_coordinadores_planteles_directorio AS
            SELECT 
                pc.clave_plantel,
                p.nombre AS nombre_plantel,
                p.codigo_subsistema,
                pc.curp_coordinador,
                pc.fecha_inicio,
                pc.fecha_fin,
                pc.codigo_estado,
                pc.oficio_designacion,
                per.nombre,
                per.primer_apellido,
                per.segundo_apellido,
                TRIM(CONCAT(COALESCE(per.nombre, ''), ' ', COALESCE(per.primer_apellido, ''), ' ', COALESCE(per.segundo_apellido, ''))) AS nombre_completo,
                COALESCE(ca.correo_acceso, per.correo_electronico) AS correo_contacto,
                per.telefono,
                COALESCE(ca.cuenta_confirmada, 0) AS cuenta_confirmada
            FROM plantel_coordinadores pc
            JOIN planteles_medio_superior p ON p.clave_plantel = pc.clave_plantel
            LEFT JOIN personas per ON per.curp = pc.curp_coordinador
            LEFT JOIN cuentas_acceso ca ON ca.curp = pc.curp_coordinador
        ");

        // 3. Stored Procedure para concluir periodo de coordinador de plantel
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_concluir_periodo_coordinador");
        DB::unprepared("
            CREATE PROCEDURE sp_concluir_periodo_coordinador(
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_coordinador CHAR(18)
            )
            BEGIN
                DECLARE v_filas_afectadas INT DEFAULT 0;

                UPDATE plantel_coordinadores
                   SET codigo_estado = 'CONC',
                       fecha_fin = CURDATE()
                 WHERE clave_plantel = p_clave_plantel
                   AND curp_coordinador = p_curp_coordinador
                   AND codigo_estado = 'ACT';

                SET v_filas_afectadas = ROW_COUNT();

                SELECT v_filas_afectadas AS filas_actualizadas;
            END
        ");

        // 4. Stored Procedure para actualizar datos del sustentante con auditoría 5NF inmutable
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_datos_sustentante");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_datos_sustentante(
                IN p_folio_inscripcion VARCHAR(25),
                IN p_curp_operador CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_nueva_curp CHAR(18),
                IN p_correo VARCHAR(150),
                IN p_telefono VARCHAR(20),
                IN p_semestre INT,
                IN p_numero_control_ems VARCHAR(50)
            )
            sp_bloque: BEGIN
                DECLARE v_curp_anterior CHAR(18);
                DECLARE v_clave_plantel VARCHAR(30);
                DECLARE v_existe_curp_nueva INT DEFAULT 0;
                DECLARE v_folio_auditoria CHAR(36);
                DECLARE v_hash_evento CHAR(64);
                DECLARE v_payload_auditoria TEXT;

                -- Verificar que la inscripción exista
                SELECT curp_alumno, clave_plantel 
                  INTO v_curp_anterior, v_clave_plantel
                  FROM inscripciones 
                 WHERE folio_inscripcion = p_folio_inscripcion;

                IF v_curp_anterior IS NULL THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La inscripción especificada no existe.';
                END IF;

                -- Si la CURP cambia, verificar colisión con otra persona
                IF p_nueva_curp <> v_curp_anterior THEN
                    SELECT COUNT(*) INTO v_existe_curp_nueva
                      FROM personas 
                     WHERE curp = p_nueva_curp;

                    IF v_existe_curp_nueva > 0 THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'La nueva CURP ya pertenece a otra persona registrada en el sistema.';
                    END IF;

                    -- Actualización en cascada de la clave de identidad
                    SET FOREIGN_KEY_CHECKS = 0;
                    UPDATE personas SET curp = p_nueva_curp WHERE curp = v_curp_anterior;
                    UPDATE alumnos SET curp = p_nueva_curp WHERE curp = v_curp_anterior;
                    UPDATE inscripciones SET curp_alumno = p_nueva_curp WHERE folio_inscripcion = p_folio_inscripcion;
                    UPDATE cuentas_acceso SET curp = p_nueva_curp WHERE curp = v_curp_anterior;
                    SET FOREIGN_KEY_CHECKS = 1;
                ELSE
                    SET p_nueva_curp = v_curp_anterior;
                END IF;

                -- Actualizar datos de la persona
                UPDATE personas
                   SET nombre = p_nombre,
                       primer_apellido = p_primer_apellido,
                       segundo_apellido = NULLIF(TRIM(p_segundo_apellido), ''),
                       correo_electronico = p_correo,
                       telefono = NULLIF(TRIM(p_telefono), '')
                 WHERE curp = p_nueva_curp;

                -- Actualizar semestre y/o número de control si se proporcionaron
                IF p_semestre IS NOT NULL OR p_numero_control_ems IS NOT NULL THEN
                    UPDATE alumnos
                       SET semestre = COALESCE(p_semestre, semestre),
                           numero_control_ems = COALESCE(NULLIF(TRIM(p_numero_control_ems), ''), numero_control_ems)
                     WHERE curp = p_nueva_curp;
                END IF;

                -- Registro de auditoría inmutable 5NF
                SET v_folio_auditoria = UUID();
                SET v_payload_auditoria = CONCAT(
                    '{\"folio\":\"', p_folio_inscripcion,
                    '\",\"curp_ant\":\"', v_curp_anterior,
                    '\",\"curp_nueva\":\"', p_nueva_curp,
                    '\",\"nombre\":\"', p_nombre, ' ', p_primer_apellido,
                    '\",\"correo\":\"', p_correo,
                    '\",\"operador\":\"', COALESCE(p_curp_operador, 'SISTEMA'), '\"}'
                );
                SET v_hash_evento = SHA2(CONCAT(v_folio_auditoria, ':', v_payload_auditoria), 256);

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
                    v_folio_auditoria,
                    v_hash_evento,
                    'inscripciones',
                    'ACTUALIZAR_ALUMNO',
                    p_folio_inscripcion,
                    p_folio_inscripcion,
                    v_payload_auditoria,
                    CURRENT_USER(),
                    '127.0.0.1',
                    NOW()
                );

                SELECT p_folio_inscripcion AS folio, p_nueva_curp AS curp, 1 AS actualizado;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_datos_sustentante");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_concluir_periodo_coordinador");
        DB::statement("DROP VIEW IF EXISTS vw_coordinadores_planteles_directorio");
        DB::statement("DROP VIEW IF EXISTS vw_cat_tipos_sostenimiento");
    }
};
