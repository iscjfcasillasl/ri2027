<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-083 (corrección): sp_actualizar_plantel_ems escribía `vigente_hdp` (columna GENERADA)
 * y el estado inexistente 'ACTIVO' (el catálogo cat_estados_historial usa 'ACT'/'CONC'),
 * lo que disparaba el EXIT HANDLER y devolvía 500 al editar planteles con director.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_actualizar_plantel_ems`');

        DB::unprepared(<<<'SQL'
CREATE PROCEDURE `sp_actualizar_plantel_ems`(
    IN p_clave_plantel VARCHAR(30),
    IN p_nombre_oficial VARCHAR(350),
    IN p_nombre_corto VARCHAR(100),
    IN p_codigo_subsistema VARCHAR(50),
    IN p_tipo_sostenimiento VARCHAR(25),
    IN p_id_asentamiento VARCHAR(10),
    IN p_codigo_postal VARCHAR(5),
    IN p_calle_y_numero VARCHAR(180),
    IN p_telefono VARCHAR(25),
    IN p_correo VARCHAR(150),
    IN p_sitio_web VARCHAR(255),
    IN p_curp_director VARCHAR(18),
    IN p_nombre_director_manual VARCHAR(180),
    INOUT p_codigo_resultado INT,
    OUT p_mensaje_resultado VARCHAR(255)
)
sp_bloque_act: BEGIN
    DECLARE v_plantel_existe INT DEFAULT 0;
    DECLARE v_asentamiento_valido INT DEFAULT 0;
    DECLARE v_curp_cfg_actual VARCHAR(18) DEFAULT NULL;
    DECLARE v_curp_nuevo VARCHAR(18) DEFAULT NULL;
    DECLARE v_vigente_otro_plantel INT DEFAULT 0;
    DECLARE v_persona_existe INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_codigo_resultado = 500;
        SET p_mensaje_resultado = 'Error interno al actualizar la información del plantel en la base de datos.';
        SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
    END;

    SET v_curp_nuevo = NULLIF(TRIM(p_curp_director), '');

    -- 1. Existencia del plantel
    SELECT COUNT(*) INTO v_plantel_existe
    FROM planteles_medio_superior
    WHERE clave_plantel = p_clave_plantel AND deleted_at IS NULL;

    IF v_plantel_existe = 0 THEN
        SET p_codigo_resultado = 404;
        SET p_mensaje_resultado = 'El plantel especificado no existe en el catálogo.';
        SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
        LEAVE sp_bloque_act;
    END IF;

    -- 2. Normalización geográfica 3NF: la dupla (id_asentamiento, codigo_postal) debe existir en asentamientos
    IF p_id_asentamiento IS NOT NULL AND TRIM(p_id_asentamiento) != '' THEN
        SELECT COUNT(*) INTO v_asentamiento_valido
        FROM asentamientos
        WHERE id_asentamiento = TRIM(p_id_asentamiento)
          AND (p_codigo_postal IS NULL OR TRIM(p_codigo_postal) = '' OR codigo_postal = TRIM(p_codigo_postal));

        IF v_asentamiento_valido = 0 THEN
            SET p_codigo_resultado = 422;
            SET p_mensaje_resultado = 'La ubicación geográfica seleccionada no corresponde a un asentamiento válido del catálogo postal nacional.';
            SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
            LEAVE sp_bloque_act;
        END IF;
    END IF;

    -- 3. Director: solo se evalúa si el CURP realmente cambia respecto al registrado en la configuración
    SELECT curp_director_actual INTO v_curp_cfg_actual
    FROM planteles_configuracion
    WHERE clave_plantel = p_clave_plantel
    LIMIT 1;

    IF v_curp_nuevo IS NOT NULL AND LENGTH(v_curp_nuevo) = 18
       AND (v_curp_cfg_actual IS NULL OR v_curp_cfg_actual <> v_curp_nuevo) THEN

        SELECT COUNT(*) INTO v_persona_existe FROM personas WHERE curp = v_curp_nuevo;
        IF v_persona_existe = 0 THEN
            SET p_codigo_resultado = 422;
            SET p_mensaje_resultado = 'La persona designada como Director no está registrada (CURP inexistente).';
            SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
            LEAVE sp_bloque_act;
        END IF;

        -- Un director solo puede estar vigente en un plantel a la vez (uk_hdp_director_vigente)
        SELECT COUNT(*) INTO v_vigente_otro_plantel
        FROM historial_directores_plantel
        WHERE curp = v_curp_nuevo AND codigo_estado = 'ACT' AND clave_plantel <> p_clave_plantel;

        IF v_vigente_otro_plantel > 0 THEN
            SET p_codigo_resultado = 422;
            SET p_mensaje_resultado = 'El Director indicado ya se encuentra vigente en otro plantel. Debe concluirse su periodo previo.';
            SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
            LEAVE sp_bloque_act;
        END IF;
    END IF;

    START TRANSACTION;

    UPDATE planteles_medio_superior
    SET nombre = COALESCE(NULLIF(TRIM(p_nombre_oficial), ''), nombre),
        nombre_corto = COALESCE(NULLIF(TRIM(p_nombre_corto), ''), nombre_corto),
        codigo_subsistema = COALESCE(NULLIF(TRIM(p_codigo_subsistema), ''), codigo_subsistema),
        tipo_sostenimiento = COALESCE(NULLIF(TRIM(p_tipo_sostenimiento), ''), tipo_sostenimiento),
        id_asentamiento = COALESCE(NULLIF(TRIM(p_id_asentamiento), ''), id_asentamiento),
        codigo_postal = COALESCE(NULLIF(TRIM(p_codigo_postal), ''), codigo_postal),
        calle_y_numero = COALESCE(NULLIF(TRIM(p_calle_y_numero), ''), calle_y_numero),
        telefono_contacto = COALESCE(NULLIF(TRIM(p_telefono), ''), telefono_contacto),
        correo_contacto = COALESCE(NULLIF(TRIM(p_correo), ''), correo_contacto)
    WHERE clave_plantel = p_clave_plantel;

    INSERT INTO planteles_configuracion (
        clave_plantel, nombre_corto, codigo_postal, id_asentamiento, calle_y_numero,
        telefono_contacto, correo_contacto, sitio_web, curp_director_actual,
        nombre_director_manual, fecha_verificacion_datos, deleted_at
    ) VALUES (
        p_clave_plantel,
        NULLIF(TRIM(p_nombre_corto), ''),
        NULLIF(TRIM(p_codigo_postal), ''),
        NULLIF(TRIM(p_id_asentamiento), ''),
        NULLIF(TRIM(p_calle_y_numero), ''),
        NULLIF(TRIM(p_telefono), ''),
        NULLIF(TRIM(p_correo), ''),
        NULLIF(TRIM(p_sitio_web), ''),
        v_curp_nuevo,
        NULLIF(TRIM(p_nombre_director_manual), ''),
        NOW(),
        NULL
    )
    ON DUPLICATE KEY UPDATE
        nombre_corto = COALESCE(NULLIF(TRIM(p_nombre_corto), ''), nombre_corto),
        codigo_postal = COALESCE(NULLIF(TRIM(p_codigo_postal), ''), codigo_postal),
        id_asentamiento = COALESCE(NULLIF(TRIM(p_id_asentamiento), ''), id_asentamiento),
        calle_y_numero = COALESCE(NULLIF(TRIM(p_calle_y_numero), ''), calle_y_numero),
        telefono_contacto = COALESCE(NULLIF(TRIM(p_telefono), ''), telefono_contacto),
        correo_contacto = COALESCE(NULLIF(TRIM(p_correo), ''), correo_contacto),
        sitio_web = COALESCE(NULLIF(TRIM(p_sitio_web), ''), sitio_web),
        curp_director_actual = COALESCE(v_curp_nuevo, curp_director_actual),
        nombre_director_manual = COALESCE(NULLIF(TRIM(p_nombre_director_manual), ''), nombre_director_manual),
        fecha_verificacion_datos = NOW(),
        deleted_at = NULL;

    -- 4. Historial de directores (preservación histórica: se concluye el periodo previo, nunca se borra)
    IF v_curp_nuevo IS NOT NULL AND LENGTH(v_curp_nuevo) = 18
       AND (v_curp_cfg_actual IS NULL OR v_curp_cfg_actual <> v_curp_nuevo) THEN

        UPDATE historial_directores_plantel
        SET fecha_fin = CURDATE(), codigo_estado = 'CONC'
        WHERE clave_plantel = p_clave_plantel
          AND codigo_estado = 'ACT'
          AND curp <> v_curp_nuevo;

        INSERT INTO directores (curp, correo_institucional)
        VALUES (v_curp_nuevo, NULLIF(TRIM(p_correo), ''))
        ON DUPLICATE KEY UPDATE correo_institucional = COALESCE(NULLIF(TRIM(p_correo), ''), correo_institucional);

        INSERT INTO historial_directores_plantel (
            curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado, oficio_designacion
        ) VALUES (
            v_curp_nuevo, p_clave_plantel, CURDATE(), NULL, 'ACT', 'OF_MODAL_EDICION'
        )
        ON DUPLICATE KEY UPDATE fecha_fin = NULL, codigo_estado = 'ACT';
    END IF;

    COMMIT;

    SET p_codigo_resultado = 200;
    SET p_mensaje_resultado = 'Plantel actualizado correctamente.';

    SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
END
SQL);
    }

    public function down(): void
    {
        // La versión previa es defectuosa; no se restaura. El procedimiento se conserva.
    }
};
