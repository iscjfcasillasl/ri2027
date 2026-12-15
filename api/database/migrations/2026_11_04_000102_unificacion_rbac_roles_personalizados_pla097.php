<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PLA-097: Unificación RBAC, Roles Personalizados y Gestión Granular de Usuarios y Accesos.
     */
    public function up(): void
    {
        // 1. Procedimiento para crear Rol Personalizado (es_sistema = 0)
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_rbac_crear_rol_personalizado;
            CREATE PROCEDURE sp_rbac_crear_rol_personalizado(
                IN p_curp_actor CHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_nombre VARCHAR(50),
                IN p_descripcion VARCHAR(255),
                IN p_codigo_ambito VARCHAR(20),
                IN p_jerarquia INT
            )
            BEGIN
                DECLARE v_rol_actor VARCHAR(20);
                DECLARE v_jerarquia_actor INT DEFAULT 0;

                SELECT COALESCE(c.rol_activo, c.codigo_rol), COALESCE(r.jerarquia, 0)
                INTO v_rol_actor, v_jerarquia_actor
                FROM cuentas_acceso c
                LEFT JOIN cat_roles r ON r.codigo_rol = COALESCE(c.rol_activo, c.codigo_rol)
                WHERE c.curp = p_curp_actor
                LIMIT 1;

                IF v_rol_actor NOT IN ('SUPER_ADMIN', 'ADM') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Operación denegada: Solo el Super Administrador puede crear nuevos roles en la plataforma.';
                END IF;

                IF p_codigo_rol IS NULL OR TRIM(p_codigo_rol) = '' THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'El código del rol es obligatorio.';
                END IF;

                IF EXISTS (SELECT 1 FROM cat_roles WHERE codigo_rol = p_codigo_rol) THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Ya existe un rol registrado con ese código.';
                END IF;

                INSERT INTO cat_roles (
                    codigo_rol,
                    nombre,
                    descripcion,
                    codigo_ambito,
                    jerarquia,
                    es_sistema,
                    activo
                ) VALUES (
                    UPPER(TRIM(p_codigo_rol)),
                    TRIM(p_nombre),
                    TRIM(p_descripcion),
                    COALESCE(NULLIF(p_codigo_ambito, ''), 'GLOBAL'),
                    COALESCE(p_jerarquia, 40),
                    0,
                    1
                );

                SELECT 'OK' AS estatus, UPPER(TRIM(p_codigo_rol)) AS codigo_rol;
            END;
        ");

        // 2. Procedimiento para guardar la asignación granular de permisos a un rol
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_rbac_guardar_permisos_rol;
            CREATE PROCEDURE sp_rbac_guardar_permisos_rol(
                IN p_curp_actor CHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_permisos_csv MEDIUMTEXT
            )
            BEGIN
                DECLARE v_rol_actor VARCHAR(20);
                DECLARE v_es_sistema TINYINT(1) DEFAULT 0;
                DECLARE v_permiso VARCHAR(60);
                DECLARE v_pos INT;
                DECLARE v_csv MEDIUMTEXT;

                SELECT COALESCE(c.rol_activo, c.codigo_rol)
                INTO v_rol_actor
                FROM cuentas_acceso c
                WHERE c.curp = p_curp_actor
                LIMIT 1;

                IF v_rol_actor NOT IN ('SUPER_ADMIN', 'ADM') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Operación denegada: Solo el Super Administrador puede modificar la asignación de permisos.';
                END IF;

                SELECT es_sistema INTO v_es_sistema
                FROM cat_roles
                WHERE codigo_rol = p_codigo_rol
                LIMIT 1;

                IF p_codigo_rol IN ('SUPER_ADMIN', 'ADM') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Operación protegida: Los permisos del rol Super Administrador son canónicos e inalterables.';
                END IF;

                DELETE FROM rol_permisos WHERE codigo_rol = p_codigo_rol;

                SET v_csv = TRIM(COALESCE(p_permisos_csv, ''));
                WHILE LENGTH(v_csv) > 0 DO
                    SET v_pos = INSTR(v_csv, ',');
                    IF v_pos > 0 THEN
                        SET v_permiso = TRIM(SUBSTRING(v_csv, 1, v_pos - 1));
                        SET v_csv = TRIM(SUBSTRING(v_csv, v_pos + 1));
                    ELSE
                        SET v_permiso = TRIM(v_csv);
                        SET v_csv = '';
                    END IF;

                    IF LENGTH(v_permiso) > 0 AND EXISTS (SELECT 1 FROM cat_permisos WHERE codigo_permiso = v_permiso) THEN
                        INSERT INTO rol_permisos (codigo_rol, codigo_permiso, codigo_ambito_efectivo, activo)
                        VALUES (
                            p_codigo_rol,
                            v_permiso,
                            (SELECT codigo_ambito FROM cat_permisos WHERE codigo_permiso = v_permiso LIMIT 1),
                            1
                        )
                        ON DUPLICATE KEY UPDATE activo = 1;
                    END IF;
                END WHILE;

                SELECT 'OK' AS estatus, p_codigo_rol AS codigo_rol;
            END;
        ");

        // 3. Procedimiento para eliminar (desactivar) Rol Personalizado
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_rbac_eliminar_rol_personalizado;
            CREATE PROCEDURE sp_rbac_eliminar_rol_personalizado(
                IN p_curp_actor CHAR(18),
                IN p_codigo_rol VARCHAR(20)
            )
            BEGIN
                DECLARE v_rol_actor VARCHAR(20);
                DECLARE v_es_sistema TINYINT(1) DEFAULT 0;

                SELECT COALESCE(c.rol_activo, c.codigo_rol)
                INTO v_rol_actor
                FROM cuentas_acceso c
                WHERE c.curp = p_curp_actor
                LIMIT 1;

                IF v_rol_actor NOT IN ('SUPER_ADMIN', 'ADM') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Operación denegada: Solo el Super Administrador puede eliminar roles.';
                END IF;

                SELECT es_sistema INTO v_es_sistema
                FROM cat_roles
                WHERE codigo_rol = p_codigo_rol
                LIMIT 1;

                IF v_es_sistema = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Operación bloqueada: No se pueden eliminar los roles del sistema.';
                END IF;

                UPDATE cat_roles SET activo = 0 WHERE codigo_rol = p_codigo_rol;
                UPDATE usuario_roles SET activo = 0 WHERE codigo_rol = p_codigo_rol;

                SELECT 'OK' AS estatus, p_codigo_rol AS codigo_rol_eliminado;
            END;
        ");

        // 4. Vista para gestión integral de roles y conteo de permisos/usuarios
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_rbac_roles_gestion AS
            SELECT 
                r.codigo_rol,
                r.nombre,
                r.descripcion,
                r.codigo_ambito,
                r.jerarquia,
                r.es_sistema,
                r.activo,
                (SELECT COUNT(*) FROM rol_permisos rp WHERE rp.codigo_rol = r.codigo_rol AND rp.activo = 1) AS total_permisos,
                (SELECT COUNT(DISTINCT ur.curp) FROM usuario_roles ur WHERE ur.codigo_rol = r.codigo_rol AND ur.activo = 1) AS total_usuarios
            FROM cat_roles r;
        ");

        // 5. Vista para gestión exclusiva de usuarios y asignación de roles
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_usuarios_roles_asignacion AS
            SELECT 
                c.curp,
                c.correo_acceso,
                p.nombre,
                p.primer_apellido,
                p.segundo_apellido,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo,
                COALESCE(c.rol_activo, c.codigo_rol) AS codigo_rol_principal,
                COALESCE(cr.nombre, c.codigo_rol) AS nombre_rol_principal,
                cr.es_sistema AS rol_principal_es_sistema,
                c.es_canonico,
                c.activo,
                c.ultimo_acceso,
                (
                    SELECT GROUP_CONCAT(CONCAT(ur.codigo_rol, ':', COALESCE(cr2.nombre, ur.codigo_rol), ':', ur.es_principal) SEPARATOR '||')
                    FROM usuario_roles ur
                    LEFT JOIN cat_roles cr2 ON cr2.codigo_rol = ur.codigo_rol
                    WHERE ur.curp = c.curp AND ur.activo = 1
                ) AS roles_asignados_detalle
            FROM cuentas_acceso c
            LEFT JOIN personas p ON p.curp = c.curp
            LEFT JOIN cat_roles cr ON cr.codigo_rol = COALESCE(c.rol_activo, c.codigo_rol);
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP VIEW IF EXISTS vw_usuarios_roles_asignacion;");
        DB::unprepared("DROP VIEW IF EXISTS vw_rbac_roles_gestion;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_rbac_eliminar_rol_personalizado;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_rbac_guardar_permisos_rol;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_rbac_crear_rol_personalizado;");
    }
};
