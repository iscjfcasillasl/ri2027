<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_validar_gestion_usuario');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_rbac_validar_gestion_usuario(
    IN p_curp_actor CHAR(18),
    IN p_curp_objetivo CHAR(18),
    IN p_permitir_mismo_nivel TINYINT(1),
    IN p_codigo_rol_objetivo VARCHAR(20),
    IN p_permitir_auto_edicion TINYINT(1)
)
BEGIN
    DECLARE v_rol_actor VARCHAR(20) DEFAULT '';
    DECLARE v_ambito_actor VARCHAR(20) DEFAULT 'OWN';
    DECLARE v_jerarquia_actor INT DEFAULT 0;
    DECLARE v_jerarquia_objetivo INT DEFAULT 0;
    DECLARE v_rol_primario_objetivo VARCHAR(20) DEFAULT '';
    DECLARE v_tiene_permiso_pares TINYINT(1) DEFAULT 0;
    DECLARE v_plantel_actor VARCHAR(30) DEFAULT NULL;
    DECLARE v_mismo_plantel INT DEFAULT 0;
    DECLARE v_jerarquia_rol_solicitado INT DEFAULT 0;

    SELECT
        COALESCE(MAX(r.jerarquia), 0),
        SUBSTRING_INDEX(GROUP_CONCAT(ur.codigo_rol ORDER BY r.jerarquia DESC SEPARATOR ','), ',', 1),
        SUBSTRING_INDEX(GROUP_CONCAT(r.codigo_ambito ORDER BY r.jerarquia DESC SEPARATOR ','), ',', 1)
    INTO v_jerarquia_actor, v_rol_actor, v_ambito_actor
    FROM usuario_roles ur
    INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
    WHERE ur.curp = p_curp_actor AND ur.activo = 1;

    IF v_jerarquia_actor = 0 THEN
        SELECT COALESCE(r.jerarquia, 0), ca.codigo_rol, COALESCE(r.codigo_ambito, 'OWN')
        INTO v_jerarquia_actor, v_rol_actor, v_ambito_actor
        FROM cuentas_acceso ca
        LEFT JOIN cat_roles r ON r.codigo_rol = ca.codigo_rol
        WHERE ca.curp = p_curp_actor AND ca.activo = 1
        LIMIT 1;
    END IF;

    IF v_jerarquia_actor = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] No cuentas con una cuenta activa autorizada.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp_objetivo) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El usuario objetivo no existe.';
    END IF;

    SELECT COALESCE(MAX(r.jerarquia), 0)
    INTO v_jerarquia_objetivo
    FROM usuario_roles ur
    INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
    WHERE ur.curp = p_curp_objetivo AND ur.activo = 1;

    SELECT ca.codigo_rol, GREATEST(v_jerarquia_objetivo, COALESCE(r.jerarquia, 0))
    INTO v_rol_primario_objetivo, v_jerarquia_objetivo
    FROM cuentas_acceso ca
    LEFT JOIN cat_roles r ON r.codigo_rol = ca.codigo_rol
    WHERE ca.curp = p_curp_objetivo
    LIMIT 1;

    -- Verificar permiso explícito rbac.editar_mismo_nivel en rol_permisos (sin bypass)
    SELECT CASE WHEN COUNT(*) > 0 THEN 1 ELSE 0 END
    INTO v_tiene_permiso_pares
    FROM usuario_roles ur
    INNER JOIN rol_permisos rp ON rp.codigo_rol = ur.codigo_rol AND rp.activo = 1
    WHERE ur.curp = p_curp_actor
      AND ur.activo = 1
      AND rp.codigo_permiso = 'rbac.editar_mismo_nivel';

    IF p_permitir_mismo_nivel = 1 THEN
        SET v_tiene_permiso_pares = 1;
    END IF;

    IF p_curp_actor = p_curp_objetivo AND p_permitir_auto_edicion = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Operación denegada: no puedes alterar tus propios privilegios ni desactivarte.';
    END IF;

    IF p_curp_actor <> p_curp_objetivo THEN
        IF v_jerarquia_objetivo > v_jerarquia_actor THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Violación de jerarquía: no puedes modificar cuentas de un nivel superior.';
        END IF;

        IF v_jerarquia_objetivo = v_jerarquia_actor AND v_tiene_permiso_pares = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Regla de pares: ningún usuario del mismo nivel puede alterar a otro sin permiso explícito.';
        END IF;
    END IF;

    IF p_codigo_rol_objetivo IS NOT NULL AND TRIM(p_codigo_rol_objetivo) <> '' THEN
        SELECT COALESCE(jerarquia, 0) INTO v_jerarquia_rol_solicitado
        FROM cat_roles WHERE codigo_rol = p_codigo_rol_objetivo AND activo = 1 LIMIT 1;

        IF v_jerarquia_rol_solicitado = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El rol solicitado no existe o está inactivo.';
        END IF;

        IF v_jerarquia_rol_solicitado > v_jerarquia_actor THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] No puedes asignar un rol con jerarquía superior a la tuya.';
        END IF;
    END IF;

    -- Alcance SCHOOL (Director de Plantel EMS): estrictamente limitado a su plantel y roles operativos (< jerarquía del director)
    IF v_ambito_actor = 'SCHOOL' AND v_jerarquia_actor < 70 THEN
        SELECT up.clave_plantel INTO v_plantel_actor
        FROM usuario_planteles up
        WHERE up.curp = p_curp_actor AND up.activo = 1
        ORDER BY up.es_principal DESC, up.fecha_asignacion DESC
        LIMIT 1;

        IF v_plantel_actor IS NULL OR TRIM(v_plantel_actor) = '' THEN
            SELECT hdp.clave_plantel INTO v_plantel_actor
            FROM historial_directores_plantel hdp
            WHERE hdp.curp = p_curp_actor AND (hdp.fecha_fin IS NULL OR hdp.codigo_estado = 'ACT')
            ORDER BY hdp.fecha_inicio DESC LIMIT 1;
        END IF;

        IF v_plantel_actor IS NULL OR TRIM(v_plantel_actor) = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Tu cuenta de dirección EMS no tiene plantel activo asignado.';
        END IF;

        IF p_curp_actor <> p_curp_objetivo THEN
            SELECT COUNT(*) INTO v_mismo_plantel
            FROM (
                SELECT curp, clave_plantel FROM usuario_planteles WHERE curp = p_curp_objetivo AND activo = 1
                UNION ALL
                SELECT curp, clave_plantel_adscripcion AS clave_plantel FROM docentes WHERE curp = p_curp_objetivo
                UNION ALL
                SELECT curp_coordinador AS curp, clave_plantel FROM plantel_coordinadores WHERE curp_coordinador = p_curp_objetivo AND (fecha_fin IS NULL OR codigo_estado = 'ACT')
            ) t
            WHERE t.clave_plantel = v_plantel_actor;

            IF v_mismo_plantel = 0 THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Acceso denegado: solo puedes gestionar personal asignado a tu plantel EMS.';
            END IF;

            IF v_jerarquia_objetivo >= v_jerarquia_actor OR v_rol_primario_objetivo = 'ALUM' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] El director de plantel solo gestiona personal docente/evaluador/coordinador/orientador de su plantel.';
            END IF;
        END IF;

        IF p_codigo_rol_objetivo IS NOT NULL AND TRIM(p_codigo_rol_objetivo) <> ''
           AND p_codigo_rol_objetivo NOT IN ('DOC_EVAL', 'DOC_EMS', 'COORD_EMS', 'COORD', 'DOC_ORIENT', 'DOC_ASESOR') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Solo puedes asignar roles operativos de plantel (Evaluador, Docente, Coordinador, Orientador o Asesor).';
        END IF;
    END IF;
END
SQL);
    }

    public function down(): void
    {
        // Mantiene la versión corregida del procedimiento almacenado.
    }
};
