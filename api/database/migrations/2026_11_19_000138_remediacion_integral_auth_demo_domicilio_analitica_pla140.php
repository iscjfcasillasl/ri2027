<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ampliar cuentas_acceso.avatar_url a VARCHAR(512) para URLs largas de Google OAuth
        DB::statement("ALTER TABLE cuentas_acceso MODIFY COLUMN avatar_url VARCHAR(512) NULL");

        // 2. Agregar estilo 'google' al catálogo cat_estilos_avatar
        DB::statement("
            INSERT INTO cat_estilos_avatar (codigo_estilo_avatar, nombre_estilo, descripcion, es_activo)
            VALUES ('google', 'Avatar Google Workspace', 'Fotografía oficial vinculada a tu cuenta Google', 1)
            ON DUPLICATE KEY UPDATE
                nombre_estilo = VALUES(nombre_estilo),
                descripcion = VALUES(descripcion),
                es_activo = 1
        ");

        // 3. Actualizar SP sp_actualizar_mfa_google_cuenta: acepta VARCHAR(512) y siempre sincroniza avatar real de Google
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_mfa_google_cuenta");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_mfa_google_cuenta(
                IN p_curp CHAR(18),
                IN p_google_id VARCHAR(64),
                IN p_avatar_url VARCHAR(512),
                IN p_codigo_mfa VARCHAR(10),
                IN p_fecha_expiracion DATETIME
            )
            BEGIN
                UPDATE cuentas_acceso
                   SET google_id = CASE
                           WHEN p_google_id IS NOT NULL AND p_google_id <> '' AND (google_id IS NULL OR google_id = '')
                           THEN p_google_id
                           ELSE google_id
                       END,
                       avatar_url = CASE
                           WHEN p_avatar_url IS NOT NULL AND p_avatar_url <> ''
                           THEN p_avatar_url
                           ELSE avatar_url
                       END,
                       codigo_mfa_correo = p_codigo_mfa,
                       fecha_expiracion_mfa_correo = p_fecha_expiracion
                 WHERE curp = UPPER(TRIM(p_curp));
            END
        ");

        // 4. Actualizar SP sp_obtener_alumnos_inscritos_resultados para excluir estrictamente DEMO/SBX en operación real
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_alumnos_inscritos_resultados");
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_alumnos_inscritos_resultados(
                IN p_curp_usuario CHAR(18),
                IN p_rol VARCHAR(30),
                IN p_clave_plantel VARCHAR(30)
            )
            BEGIN
                DECLARE v_rol VARCHAR(30) DEFAULT UPPER(TRIM(COALESCE(p_rol, '')));
                DECLARE v_es_demo TINYINT(1) DEFAULT 0;

                IF UPPER(TRIM(COALESCE(p_curp_usuario, ''))) LIKE 'DEMO%'
                   OR UPPER(TRIM(COALESCE(p_curp_usuario, ''))) LIKE 'SBX%' THEN
                    SET v_es_demo = 1;
                END IF;

                IF v_rol IN ('DIR_EMS', 'DIR_PLANT') THEN
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE clave_plantel = p_clave_plantel
                      AND (v_es_demo = 1 OR (
                          curp_alumno NOT LIKE 'DEMO%'
                          AND curp_alumno NOT LIKE 'SBX%'
                          AND COALESCE(correo_electronico, '') NOT LIKE 'demo.%'
                          AND COALESCE(correo_electronico, '') NOT LIKE '%@retoiguana.mx'
                          AND COALESCE(clave_plantel, '') NOT LIKE '18DEMO%'
                          AND COALESCE(clave_plantel, '') NOT LIKE 'DEMO%'
                      ))
                    ORDER BY fecha_inscripcion DESC;

                ELSEIF v_rol = 'ALUM' THEN
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE curp_alumno = p_curp_usuario
                    ORDER BY fecha_inscripcion DESC;

                ELSEIF p_clave_plantel IS NULL OR TRIM(p_clave_plantel) = '' THEN
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE (v_es_demo = 1 OR (
                        curp_alumno NOT LIKE 'DEMO%'
                        AND curp_alumno NOT LIKE 'SBX%'
                        AND COALESCE(correo_electronico, '') NOT LIKE 'demo.%'
                        AND COALESCE(correo_electronico, '') NOT LIKE '%@retoiguana.mx'
                        AND COALESCE(clave_plantel, '') NOT LIKE '18DEMO%'
                        AND COALESCE(clave_plantel, '') NOT LIKE 'DEMO%'
                    ))
                    ORDER BY fecha_inscripcion DESC;

                ELSE
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE clave_plantel = p_clave_plantel
                      AND (v_es_demo = 1 OR (
                          curp_alumno NOT LIKE 'DEMO%'
                          AND curp_alumno NOT LIKE 'SBX%'
                          AND COALESCE(correo_electronico, '') NOT LIKE 'demo.%'
                          AND COALESCE(correo_electronico, '') NOT LIKE '%@retoiguana.mx'
                          AND COALESCE(clave_plantel, '') NOT LIKE '18DEMO%'
                          AND COALESCE(clave_plantel, '') NOT LIKE 'DEMO%'
                      ))
                    ORDER BY fecha_inscripcion DESC;
                END IF;
            END
        ");

        // 5. Vista SP-Only para verificar si una CURP corresponde a un alumno (para bloqueo en Coordinadores)
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_curp_es_alumno AS
            SELECT a.curp AS curp, COALESCE(ca.codigo_rol, 'ALUM') AS codigo_rol
            FROM alumnos a
            LEFT JOIN cuentas_acceso ca ON ca.curp = a.curp
            UNION
            SELECT ca.curp AS curp, ca.codigo_rol AS codigo_rol
            FROM cuentas_acceso ca
            WHERE UPPER(TRIM(ca.codigo_rol)) IN ('ALUM', 'ALUMNO', 'STUDENT')
        ");

        // 6. SP para actualizar identidad completa, domicilio y fotografía procesada de participante/estudiante
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_domicilio_y_foto_participante");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_domicilio_y_foto_participante(
                IN p_curp CHAR(18),
                IN p_codigo_genero CHAR(1),
                IN p_fecha_nacimiento DATE,
                IN p_codigo_postal VARCHAR(10),
                IN p_id_asentamiento VARCHAR(30),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(30),
                IN p_numero_interior VARCHAR(30),
                IN p_foto_personal_url VARCHAR(255)
            )
            BEGIN
                UPDATE personas
                   SET codigo_genero = COALESCE(NULLIF(UPPER(TRIM(p_codigo_genero)), ''), codigo_genero),
                       fecha_nacimiento = COALESCE(p_fecha_nacimiento, fecha_nacimiento),
                       codigo_postal = COALESCE(NULLIF(TRIM(p_codigo_postal), ''), codigo_postal),
                       id_asentamiento = COALESCE(NULLIF(TRIM(p_id_asentamiento), ''), id_asentamiento),
                       calle = COALESCE(NULLIF(TRIM(p_calle), ''), calle),
                       numero_exterior = COALESCE(NULLIF(TRIM(p_numero_exterior), ''), numero_exterior),
                       numero_interior = COALESCE(NULLIF(TRIM(p_numero_interior), ''), numero_interior)
                 WHERE curp = UPPER(TRIM(p_curp));

                IF p_foto_personal_url IS NOT NULL AND TRIM(p_foto_personal_url) <> '' THEN
                    UPDATE cuentas_acceso
                       SET foto_personal_url = TRIM(p_foto_personal_url)
                     WHERE curp = UPPER(TRIM(p_curp));
                END IF;
            END
        ");

        // 7. Vista de Estado Situacional por Eje Temático por Plantel (para gráficas reales desde BD excluyendo DEMO/SBX)
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_estado_situacional_ejes_plantel AS
            SELECT
                eh.clave_plantel AS clave_plantel,
                COALESCE(eh.codigo_eje, 'GENERAL') AS codigo_eje,
                COALESCE(ce.nombre, 'Evaluación General') AS nombre_eje,
                COUNT(DISTINCT eh.folio_examen) AS total_examenes,
                COUNT(DISTINCT CASE WHEN eh.codigo_estado IN ('EVAL','ENTR','FIN') THEN eh.folio_examen END) AS examenes_finalizados,
                COALESCE(ROUND(AVG(CASE WHEN eh.codigo_estado IN ('EVAL','ENTR','FIN') AND eh.calificacion_obtenida IS NOT NULL THEN eh.calificacion_obtenida END), 2), 0) AS promedio_calificacion
            FROM examenes_hechos eh
            LEFT JOIN cat_ejes_conocimiento ce ON ce.codigo_eje = eh.codigo_eje
            WHERE eh.curp NOT LIKE 'DEMO%'
              AND eh.curp NOT LIKE 'SBX%'
              AND COALESCE(eh.clave_plantel, '') NOT LIKE '18DEMO%'
              AND COALESCE(eh.clave_plantel, '') NOT LIKE 'DEMO%'
            GROUP BY eh.clave_plantel, eh.codigo_eje, ce.nombre
        ");

        // 8. Vista vw_preferencias_usuario_detalle actualizada para respetar estilo 'google' cuando exista avatar_url
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_preferencias_usuario_detalle AS
            SELECT
                ca.curp AS curp,
                COALESCE(pu.codigo_modo_tema, 'light') AS codigo_modo_tema,
                COALESCE(pu.sidebar_colapsado, 0) AS sidebar_colapsado,
                COALESCE(pu.codigo_estilo_avatar, 'auto') AS codigo_estilo_avatar,
                COALESCE(pu.ultimo_modulo, 'dashboard') AS ultimo_modulo,
                ca.foto_personal_url AS foto_personal_url,
                ca.avatar_url AS avatar_url,
                p.codigo_genero AS codigo_genero,
                CASE
                    WHEN COALESCE(pu.codigo_estilo_avatar, 'auto') IN ('iniciales', 'genero') THEN NULL
                    WHEN COALESCE(pu.codigo_estilo_avatar, 'auto') = 'teki' THEN 'images/optimized/teki-oficial.webp'
                    WHEN COALESCE(pu.codigo_estilo_avatar, 'auto') = 'google' THEN NULLIF(ca.avatar_url, '')
                    WHEN NULLIF(ca.foto_personal_url, '') IS NOT NULL THEN ca.foto_personal_url
                    WHEN NULLIF(ca.avatar_url, '') IS NOT NULL THEN ca.avatar_url
                    ELSE NULL
                END AS avatar_efectivo
            FROM cuentas_acceso ca
            LEFT JOIN preferencias_usuario pu ON pu.curp = ca.curp
            LEFT JOIN personas p ON p.curp = ca.curp
        ");
    }

    public function down(): void
    {
        DB::unprepared("DROP VIEW IF EXISTS vw_curp_es_alumno");
        DB::unprepared("DROP VIEW IF EXISTS vw_estado_situacional_ejes_plantel");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_domicilio_y_foto_participante");
    }
};
