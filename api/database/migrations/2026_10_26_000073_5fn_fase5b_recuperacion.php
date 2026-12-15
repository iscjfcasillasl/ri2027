<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-059 · Fase 5b: recuperación de contraseña por SP.
 *
 * La búsqueda de usuario, la gestión de tokens, la actualización de contraseña
 * y el historial quedan detrás de procedimientos almacenados. La tabla
 * `tokens_recuperacion_contrasena` sigue siendo la fuente de verdad.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buscar_usuario_por_identificador');
        DB::unprepared("
            CREATE PROCEDURE sp_buscar_usuario_por_identificador(
                IN p_identificador VARCHAR(150)
            )
            BEGIN
                IF p_identificador IS NULL OR TRIM(p_identificador) = '' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El identificador de búsqueda es obligatorio.';
                END IF;

                IF LOCATE('@', p_identificador) > 0 THEN
                    SELECT curp, correo_acceso, contrasena_hash, activo, codigo_rol,
                           cuenta_confirmada, metodo_autenticacion
                    FROM cuentas_acceso
                    WHERE LOWER(correo_acceso) = LOWER(TRIM(p_identificador))
                    LIMIT 1;
                ELSE
                    SELECT curp, correo_acceso, contrasena_hash, activo, codigo_rol,
                           cuenta_confirmada, metodo_autenticacion
                    FROM cuentas_acceso
                    WHERE UPPER(curp) = UPPER(TRIM(p_identificador))
                    LIMIT 1;
                END IF;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_preparar_token_recuperacion');
        DB::unprepared("
            CREATE PROCEDURE sp_preparar_token_recuperacion(
                IN p_id_token VARCHAR(64),
                IN p_curp CHAR(18),
                IN p_correo VARCHAR(120),
                IN p_fecha_expiracion DATETIME
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La cuenta del usuario no existe.';
                END IF;

                IF p_id_token IS NULL OR CHAR_LENGTH(TRIM(p_id_token)) < 32 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El identificador del token de recuperación es inválido.';
                END IF;

                -- Invalida tokens previos no utilizados de la misma CURP.
                UPDATE tokens_recuperacion_contrasena
                   SET utilizado = 1
                 WHERE curp = p_curp
                   AND utilizado = 0;

                INSERT INTO tokens_recuperacion_contrasena (
                    id_token, curp, correo_acceso, token_hash,
                    fecha_expiracion, utilizado, fecha_creacion
                ) VALUES (
                    p_id_token, p_curp, p_correo, SHA2(p_id_token, 256),
                    p_fecha_expiracion, 0, NOW()
                );

                SELECT id_token, curp, correo_acceso, token_hash, fecha_expiracion,
                       utilizado, fecha_creacion
                FROM tokens_recuperacion_contrasena
                WHERE id_token = p_id_token;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_token_recuperacion_valido');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_token_recuperacion_valido(
                IN p_id_token VARCHAR(64)
            )
            BEGIN
                SELECT id_token, curp, correo_acceso, token_hash, fecha_expiracion,
                       utilizado, fecha_creacion
                FROM tokens_recuperacion_contrasena
                WHERE id_token = p_id_token
                  AND utilizado = 0
                  AND fecha_expiracion >= NOW()
                LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_marcar_token_recuperacion_usado');
        DB::unprepared("
            CREATE PROCEDURE sp_marcar_token_recuperacion_usado(
                IN p_id_token VARCHAR(64)
            )
            BEGIN
                UPDATE tokens_recuperacion_contrasena
                   SET utilizado = 1
                 WHERE id_token = p_id_token;

                SELECT ROW_COUNT() AS token_actualizado;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_contrasena_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_contrasena_usuario(
                IN p_curp CHAR(18),
                IN p_contrasena_hash VARCHAR(255)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La cuenta del usuario no existe.';
                END IF;

                UPDATE cuentas_acceso
                   SET contrasena_hash = p_contrasena_hash,
                       token_sesion_activa = NULL
                 WHERE curp = p_curp;

                SELECT ROW_COUNT() AS usuario_actualizado;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_listar_historial_contrasenas');
        DB::unprepared("
            CREATE PROCEDURE sp_listar_historial_contrasenas(
                IN p_curp CHAR(18),
                IN p_limite INT
            )
            BEGIN
                SELECT contrasena_hash, fecha_cambio
                FROM historial_contrasenas
                WHERE curp = p_curp
                ORDER BY fecha_cambio DESC
                LIMIT p_limite;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_historial_contrasena');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_historial_contrasena(
                IN p_id_historial CHAR(36),
                IN p_curp CHAR(18),
                IN p_contrasena_hash VARCHAR(255),
                IN p_origen VARCHAR(20),
                IN p_fecha_cambio DATETIME
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La cuenta del usuario no existe.';
                END IF;

                INSERT INTO historial_contrasenas (
                    id_historial, curp, contrasena_hash, fecha_cambio, origen
                ) VALUES (
                    p_id_historial, p_curp, p_contrasena_hash,
                    COALESCE(p_fecha_cambio, NOW()), COALESCE(NULLIF(p_origen, ''), 'RECUPERACION')
                );

                SELECT id_historial, curp, contrasena_hash, fecha_cambio, origen
                FROM historial_contrasenas
                WHERE id_historial = p_id_historial;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_historial_contrasena');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_listar_historial_contrasenas');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_contrasena_usuario');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_marcar_token_recuperacion_usado');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_token_recuperacion_valido');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_preparar_token_recuperacion');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buscar_usuario_por_identificador');
    }
};
