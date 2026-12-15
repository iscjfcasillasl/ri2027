<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-081 · Máquina de Estados de Validación de Planteles EMS y Stored Procedures para Double Opt-In.
 *
 * Estados de participación de plantel:
 *  - PROP: Propuesto / Inscrito (esperando validación o requisitos)
 *  - PEND_ACTIVACION: Cumple requisitos y enlace de activación (TTL 48h) emitido al Director
 *  - CONF: Activo / Validado institucionalmente tras confirmación del Director
 *  - EXPIRADO: Enlace superó las 48 horas sin confirmación
 *  - BAJA: Baja de la convocatoria
 *  - RECH: Rechazado
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Asegurar estados en el catálogo cat_estados_participacion_plantel
        DB::statement("
            INSERT INTO cat_estados_participacion_plantel (codigo_estado, nombre, descripcion, activo)
            VALUES 
                ('PEND_ACTIVACION', 'Pendiente de Activación', 'Cumple requisitos y enlace de activación enviado al Director.', 1),
                ('EXPIRADO', 'Expirado', 'El enlace de activación superó las 48 horas sin confirmación.', 1)
            ON DUPLICATE KEY UPDATE 
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                activo = VALUES(activo)
        ");

        // 2. Procedimiento: sp_iniciar_activacion_plantel
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_iniciar_activacion_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_iniciar_activacion_plantel(
                IN p_codigo_convocatoria VARCHAR(30),
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_director CHAR(18),
                IN p_token_activacion VARCHAR(100),
                IN p_fecha_expiracion DATETIME
            )
            BEGIN
                -- 1. Transicionar el pivote a PEND_ACTIVACION
                UPDATE convocatoria_planteles_participantes
                SET codigo_estado = 'PEND_ACTIVACION',
                    curp_director_responsable = COALESCE(p_curp_director, curp_director_responsable)
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND clave_plantel = p_clave_plantel;

                -- 2. Guardar token y vigencia de 48h en la cuenta de acceso del director
                UPDATE cuentas_acceso
                SET token_activacion = p_token_activacion,
                    fecha_expiracion_token = p_fecha_expiracion
                WHERE curp = p_curp_director;

                SELECT 'PEND_ACTIVACION' AS nuevo_estado, p_clave_plantel AS clave_plantel;
            END
        ");

        // 3. Procedimiento: sp_confirmar_activacion_plantel
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_confirmar_activacion_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_confirmar_activacion_plantel(
                IN p_token_activacion VARCHAR(100)
            )
            BEGIN
                DECLARE v_curp CHAR(18) DEFAULT NULL;
                DECLARE v_cuenta_confirmada TINYINT DEFAULT 0;
                DECLARE v_fecha_expiracion DATETIME DEFAULT NULL;
                DECLARE v_clave_plantel VARCHAR(30) DEFAULT NULL;
                DECLARE v_codigo_convocatoria VARCHAR(30) DEFAULT NULL;
                DECLARE v_nombre_plantel VARCHAR(200) DEFAULT NULL;
                DECLARE v_estado_resultado VARCHAR(30) DEFAULT 'TOKEN_INVALIDO';

                -- Buscar cuenta por token
                SELECT curp, cuenta_confirmada, fecha_expiracion_token
                INTO v_curp, v_cuenta_confirmada, v_fecha_expiracion
                FROM cuentas_acceso
                WHERE token_activacion = p_token_activacion
                LIMIT 1;

                IF v_curp IS NOT NULL THEN
                    -- Obtener datos del plantel asociado (priorizando el que está PEND_ACTIVACION)
                    SELECT cpp.clave_plantel, cpp.codigo_convocatoria, p.nombre
                    INTO v_clave_plantel, v_codigo_convocatoria, v_nombre_plantel
                    FROM convocatoria_planteles_participantes cpp
                    JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
                    WHERE cpp.curp_director_responsable = v_curp
                    ORDER BY (cpp.codigo_estado = 'PEND_ACTIVACION') DESC, cpp.fecha_registro DESC
                    LIMIT 1;

                    -- Verificar expiración de 48 horas
                    IF v_fecha_expiracion IS NOT NULL AND v_fecha_expiracion < NOW() THEN
                        SET v_estado_resultado = 'EXPIRADO';
                        UPDATE convocatoria_planteles_participantes
                        SET codigo_estado = 'EXPIRADO'
                        WHERE curp_director_responsable = v_curp
                          AND codigo_estado = 'PEND_ACTIVACION';
                    ELSE
                        -- Token vigente: confirmar activación formal
                        SET v_estado_resultado = 'ACTIVO';
                        UPDATE convocatoria_planteles_participantes
                        SET codigo_estado = 'CONF',
                            fecha_validacion = NOW()
                        WHERE curp_director_responsable = v_curp
                          AND codigo_estado IN ('PEND_ACTIVACION', 'PROP');

                        UPDATE planteles_medio_superior p
                        JOIN convocatoria_planteles_participantes cpp ON cpp.clave_plantel = p.clave_plantel
                        SET p.participa_evento = 1
                        WHERE cpp.curp_director_responsable = v_curp;

                        -- Si la cuenta ya tenía contraseña configurada, asegurar que esté activa
                        IF v_cuenta_confirmada = 1 THEN
                            UPDATE cuentas_acceso
                            SET activo = 1
                            WHERE curp = v_curp;
                        END IF;
                    END IF;
                END IF;

                SELECT v_estado_resultado AS estado,
                       v_clave_plantel AS clave_plantel,
                       v_nombre_plantel AS nombre_plantel,
                       v_codigo_convocatoria AS codigo_convocatoria,
                       v_curp AS curp,
                       v_cuenta_confirmada AS cuenta_confirmada;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_iniciar_activacion_plantel');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_confirmar_activacion_plantel');
    }
};
