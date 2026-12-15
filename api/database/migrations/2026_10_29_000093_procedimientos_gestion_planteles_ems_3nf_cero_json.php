<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PLA-083: Procedimientos Almacenados sp_activar_plantel_ems y sp_actualizar_plantel_ems,
     * vista de compatibilidad plantel_ems y persistencia 3NF Zero-Trust sin JSON.
     */
    public function up(): void
    {
        // 1. Procedimiento Almacenado: sp_activar_plantel_ems
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_activar_plantel_ems');
        DB::unprepared('
            CREATE PROCEDURE sp_activar_plantel_ems(
                IN p_clave_plantel VARCHAR(30),
                INOUT p_codigo_resultado INT,
                OUT p_mensaje_resultado VARCHAR(255)
            )
            sp_bloque: BEGIN
                DECLARE v_plantel_existe INT DEFAULT 0;
                DECLARE v_curp_director VARCHAR(18) DEFAULT NULL;
                DECLARE v_nombre_director VARCHAR(180) DEFAULT NULL;
                DECLARE v_correo VARCHAR(150) DEFAULT NULL;
                DECLARE v_convocatoria VARCHAR(30) DEFAULT NULL;

                -- Manejador de excepciones SQL con rollback atómico
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    SET p_codigo_resultado = 500;
                    SET p_mensaje_resultado = \'Error interno al procesar la activación del plantel en la base de datos.\';
                    SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
                END;

                -- 1. Verificar existencia del plantel
                SELECT COUNT(*) INTO v_plantel_existe
                FROM planteles_medio_superior
                WHERE clave_plantel = p_clave_plantel
                  AND deleted_at IS NULL;

                IF v_plantel_existe = 0 THEN
                    SET p_codigo_resultado = 404;
                    SET p_mensaje_resultado = \'El plantel especificado no existe o ha sido dado de baja.\';
                    SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
                    LEAVE sp_bloque;
                END IF;

                -- 2. Obtener datos de Director y Correo institucional del plantel
                -- Prioriza planteles_configuracion y complementa con planteles_medio_superior / historial_directores_plantel
                SELECT 
                    COALESCE(c.curp_director_actual, h.curp),
                    COALESCE(c.nombre_director_manual, CONCAT_WS(\' \', per.nombre, per.primer_apellido, per.segundo_apellido)),
                    COALESCE(NULLIF(TRIM(c.correo_contacto), \'\'), NULLIF(TRIM(p.correo_contacto), \'\'), NULLIF(TRIM(d.correo_institucional), \'\'))
                INTO 
                    v_curp_director,
                    v_nombre_director,
                    v_correo
                FROM planteles_medio_superior p
                LEFT JOIN planteles_configuracion c ON c.clave_plantel = p.clave_plantel AND c.deleted_at IS NULL
                LEFT JOIN historial_directores_plantel h ON h.clave_plantel = p.clave_plantel AND h.vigente_hdp = 1
                LEFT JOIN directores d ON d.curp = COALESCE(c.curp_director_actual, h.curp)
                LEFT JOIN personas per ON per.curp = COALESCE(c.curp_director_actual, h.curp)
                WHERE p.clave_plantel = p_clave_plantel
                LIMIT 1;

                -- 3. Validación innegociable de expediente 100% COMPLETO
                -- Requisito A: Director asignado (no nulo, no vacío)
                -- Requisito B: Correo institucional registrado y no vacío
                IF (v_curp_director IS NULL AND (v_nombre_director IS NULL OR TRIM(v_nombre_director) = \'\'))
                   OR v_correo IS NULL 
                   OR TRIM(v_correo) = \'\' THEN
                    SET p_codigo_resultado = 400;
                    SET p_mensaje_resultado = \'No se puede activar el plantel: Debe asignar un Director y registrar un correo electrónico institucional antes de proceder.\';
                    SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
                    LEAVE sp_bloque;
                END IF;

                -- 4. Obtener convocatoria activa vigente
                SELECT codigo_convocatoria INTO v_convocatoria
                FROM convocatorias
                WHERE activo = 1
                ORDER BY anio DESC
                LIMIT 1;

                IF v_convocatoria IS NULL THEN
                    SET p_codigo_resultado = 422;
                    SET p_mensaje_resultado = \'No existe una convocatoria activa vigente en el sistema para inscribir o activar planteles.\';
                    SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
                    LEAVE sp_bloque;
                END IF;

                -- 5. Transacción de activación atómica
                START TRANSACTION;

                -- Asegurar que el director esté registrado en directores para satisfacer la FK fk_cpp_director
                IF v_curp_director IS NOT NULL AND LENGTH(TRIM(v_curp_director)) = 18 THEN
                    INSERT INTO directores (curp, telefono_oficina, correo_institucional)
                    VALUES (v_curp_director, NULL, v_correo)
                    ON DUPLICATE KEY UPDATE
                        correo_institucional = COALESCE(v_correo, correo_institucional);
                END IF;

                -- Actualizar o registrar en pivote de la convocatoria como PEND_ACTIVACION
                INSERT INTO convocatoria_planteles_participantes (
                    codigo_convocatoria,
                    clave_plantel,
                    codigo_estado,
                    curp_director_responsable,
                    fecha_registro,
                    fecha_validacion
                ) VALUES (
                    v_convocatoria,
                    p_clave_plantel,
                    \'PEND_ACTIVACION\',
                    v_curp_director,
                    NOW(),
                    NOW()
                )
                ON DUPLICATE KEY UPDATE
                    codigo_estado = \'PEND_ACTIVACION\',
                    curp_director_responsable = COALESCE(v_curp_director, curp_director_responsable),
                    fecha_validacion = NOW();

                -- Habilitar bandera participa_evento en el catálogo principal de planteles
                UPDATE planteles_medio_superior
                SET participa_evento = 1
                WHERE clave_plantel = p_clave_plantel;

                COMMIT;

                SET p_codigo_resultado = 200;
                SET p_mensaje_resultado = \'Enlace de activación enviado correctamente al Director del plantel.\';

                SELECT 
                    p_codigo_resultado AS codigo_resultado, 
                    p_mensaje_resultado AS mensaje_resultado, 
                    p_clave_plantel AS clave_plantel,
                    \'PEND_ACTIVACION\' AS nuevo_estado,
                    v_curp_director AS curp_director,
                    v_nombre_director AS nombre_director,
                    v_correo AS correo_contacto,
                    v_convocatoria AS codigo_convocatoria;
            END;
        ');

        // 2. Procedimiento Almacenado: sp_actualizar_plantel_ems
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_plantel_ems');
        DB::unprepared('
            CREATE PROCEDURE sp_actualizar_plantel_ems(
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

                -- Manejador de excepciones SQL con rollback atómico
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    SET p_codigo_resultado = 500;
                    SET p_mensaje_resultado = \'Error interno al actualizar la información del plantel en la base de datos.\';
                    SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
                END;

                -- 1. Verificar existencia del plantel
                SELECT COUNT(*) INTO v_plantel_existe
                FROM planteles_medio_superior
                WHERE clave_plantel = p_clave_plantel
                  AND deleted_at IS NULL;

                IF v_plantel_existe = 0 THEN
                    SET p_codigo_resultado = 404;
                    SET p_mensaje_resultado = \'El plantel especificado no existe en el catálogo.\';
                    SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
                    LEAVE sp_bloque_act;
                END IF;

                -- 2. Validación de Normalización Geográfica 3NF
                -- Si se provee id_asentamiento, validar que exista en la tabla maestra asentamientos
                IF p_id_asentamiento IS NOT NULL AND TRIM(p_id_asentamiento) != \'\' THEN
                    SELECT COUNT(*) INTO v_asentamiento_valido
                    FROM asentamientos
                    WHERE id_asentamiento = TRIM(p_id_asentamiento)
                      AND (p_codigo_postal IS NULL OR TRIM(p_codigo_postal) = \'\' OR codigo_postal = TRIM(p_codigo_postal));

                    IF v_asentamiento_valido = 0 THEN
                        SET p_codigo_resultado = 422;
                        SET p_mensaje_resultado = \'La ubicación geográfica seleccionada no corresponde a un asentamiento válido del catálogo postal nacional.\';
                        SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
                        LEAVE sp_bloque_act;
                    END IF;
                END IF;

                -- 3. Transacción de actualización atómica (3NF: Cero cadenas de estado/municipio/colonia en la entidad)
                START TRANSACTION;

                UPDATE planteles_medio_superior
                SET nombre = COALESCE(NULLIF(TRIM(p_nombre_oficial), \'\'), nombre),
                    nombre_corto = COALESCE(NULLIF(TRIM(p_nombre_corto), \'\'), nombre_corto),
                    codigo_subsistema = COALESCE(NULLIF(TRIM(p_codigo_subsistema), \'\'), codigo_subsistema),
                    tipo_sostenimiento = COALESCE(NULLIF(TRIM(p_tipo_sostenimiento), \'\'), tipo_sostenimiento),
                    id_asentamiento = COALESCE(NULLIF(TRIM(p_id_asentamiento), \'\'), id_asentamiento),
                    codigo_postal = COALESCE(NULLIF(TRIM(p_codigo_postal), \'\'), codigo_postal),
                    calle_y_numero = COALESCE(NULLIF(TRIM(p_calle_y_numero), \'\'), calle_y_numero),
                    telefono_contacto = COALESCE(NULLIF(TRIM(p_telefono), \'\'), telefono_contacto),
                    correo_contacto = COALESCE(NULLIF(TRIM(p_correo), \'\'), correo_contacto)
                WHERE clave_plantel = p_clave_plantel;

                INSERT INTO planteles_configuracion (
                    clave_plantel,
                    nombre_corto,
                    codigo_postal,
                    id_asentamiento,
                    calle_y_numero,
                    telefono_contacto,
                    correo_contacto,
                    sitio_web,
                    curp_director_actual,
                    nombre_director_manual,
                    fecha_verificacion_datos,
                    deleted_at
                ) VALUES (
                    p_clave_plantel,
                    NULLIF(TRIM(p_nombre_corto), \'\'),
                    NULLIF(TRIM(p_codigo_postal), \'\'),
                    NULLIF(TRIM(p_id_asentamiento), \'\'),
                    NULLIF(TRIM(p_calle_y_numero), \'\'),
                    NULLIF(TRIM(p_telefono), \'\'),
                    NULLIF(TRIM(p_correo), \'\'),
                    NULLIF(TRIM(p_sitio_web), \'\'),
                    NULLIF(TRIM(p_curp_director), \'\'),
                    NULLIF(TRIM(p_nombre_director_manual), \'\'),
                    NOW(),
                    NULL
                )
                ON DUPLICATE KEY UPDATE
                    nombre_corto = COALESCE(NULLIF(TRIM(p_nombre_corto), \'\'), nombre_corto),
                    codigo_postal = COALESCE(NULLIF(TRIM(p_codigo_postal), \'\'), codigo_postal),
                    id_asentamiento = COALESCE(NULLIF(TRIM(p_id_asentamiento), \'\'), id_asentamiento),
                    calle_y_numero = COALESCE(NULLIF(TRIM(p_calle_y_numero), \'\'), calle_y_numero),
                    telefono_contacto = COALESCE(NULLIF(TRIM(p_telefono), \'\'), telefono_contacto),
                    correo_contacto = COALESCE(NULLIF(TRIM(p_correo), \'\'), correo_contacto),
                    sitio_web = COALESCE(NULLIF(TRIM(p_sitio_web), \'\'), sitio_web),
                    curp_director_actual = COALESCE(NULLIF(TRIM(p_curp_director), \'\'), curp_director_actual),
                    nombre_director_manual = COALESCE(NULLIF(TRIM(p_nombre_director_manual), \'\'), nombre_director_manual),
                    fecha_verificacion_datos = NOW(),
                    deleted_at = NULL;

                -- Si se especificó director por CURP, asegurar vigencia en historial
                IF p_curp_director IS NOT NULL AND LENGTH(TRIM(p_curp_director)) = 18 THEN
                    INSERT INTO historial_directores_plantel (
                        curp,
                        clave_plantel,
                        fecha_inicio,
                        fecha_fin,
                        codigo_estado,
                        oficio_designacion,
                        vigente_hdp
                    ) VALUES (
                        TRIM(p_curp_director),
                        p_clave_plantel,
                        CURDATE(),
                        NULL,
                        \'ACTIVO\',
                        \'OF_MODAL_EDICION\',
                        1
                    )
                    ON DUPLICATE KEY UPDATE
                        vigente_hdp = 1,
                        codigo_estado = \'ACTIVO\';
                END IF;

                COMMIT;

                SET p_codigo_resultado = 200;
                SET p_mensaje_resultado = \'Plantel actualizado correctamente.\';

                SELECT p_codigo_resultado AS codigo_resultado, p_mensaje_resultado AS mensaje_resultado, p_clave_plantel AS clave_plantel;
            END;
        ');

        // 3. Vista de compatibilidad normalizada: plantel_ems -> planteles_medio_superior
        DB::unprepared('
            CREATE OR REPLACE VIEW plantel_ems AS
            SELECT 
                p.clave_plantel,
                p.codigo_subsistema,
                p.nombre,
                p.nombre_corto,
                p.codigo_postal,
                p.id_asentamiento,
                p.calle_y_numero,
                p.telefono_contacto,
                p.correo_contacto,
                p.activo,
                p.participa_evento,
                p.tipo_sostenimiento,
                p.deleted_at
            FROM planteles_medio_superior p
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS plantel_ems');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_plantel_ems');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_activar_plantel_ems');
    }
};
