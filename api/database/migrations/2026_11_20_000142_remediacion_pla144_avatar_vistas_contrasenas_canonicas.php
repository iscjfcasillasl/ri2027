<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ampliar cuentas_acceso.avatar_url a VARCHAR(2048) para URLs completas de Google Workspace OAuth
        DB::statement('ALTER TABLE cuentas_acceso MODIFY COLUMN avatar_url VARCHAR(2048) NULL');

        // Limpiar URLs truncadas exactamente en 512 caracteres (causaban 400/404 y avatar roto)
        DB::statement('UPDATE cuentas_acceso SET avatar_url = NULL WHERE CHAR_LENGTH(avatar_url) = 512');

        // 2. Recrear sp_actualizar_mfa_google_cuenta aceptando VARCHAR(2048)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_mfa_google_cuenta');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_mfa_google_cuenta(
                IN p_curp CHAR(18),
                IN p_google_id VARCHAR(64),
                IN p_avatar_url VARCHAR(2048),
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

        // 3. Crear las 3 vistas faltantes detectadas en auditoría de runtime (HTTP 500 -> 200)
        DB::unprepared('
            CREATE OR REPLACE VIEW vw_usuarios_planteles_activos AS
            SELECT
                up.curp,
                up.clave_plantel,
                up.es_principal,
                up.activo,
                up.fecha_asignacion
            FROM usuario_planteles up
            WHERE up.activo = 1
        ');

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_docentes_evaluadores_detalle AS
            SELECT
                d.curp AS curp_docente,
                d.curp AS curp,
                TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo,
                COALESCE(p.correo_electronico, ca.correo_acceso, '') AS correo_electronico,
                COALESCE(p.telefono, '') AS telefono,
                COALESCE(d.especialidad, 'Ciencias Básicas') AS especialidad,
                CASE WHEN COALESCE(ca.codigo_rol, '') IN ('DOC_EVAL', 'COMITE_CB') THEN 1 ELSE 0 END AS es_evaluador_acreditado,
                COALESCE(d.clave_plantel_adscripcion, '') AS clave_plantel
            FROM docentes d
            INNER JOIN personas p ON p.curp = d.curp
            LEFT JOIN cuentas_acceso ca ON ca.curp = d.curp
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_resultados_alumnos_detalle AS
            SELECT
                eh.folio_examen,
                eh.curp AS curp_alumno,
                TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_alumno,
                COALESCE(eh.clave_plantel, '') AS clave_plantel,
                COALESCE(pl.nombre, eh.clave_plantel, '') AS nombre_plantel,
                COALESCE(eh.codigo_eje, 'MAT') AS codigo_eje,
                COALESCE(eh.calificacion_obtenida, 0) AS puntaje_total,
                COALESCE(ROUND((COALESCE(eh.calificacion_obtenida, 0) / 100) * COALESCE(eh.total_reactivos, 0)), 0) AS total_aciertos,
                COALESCE(eh.codigo_estado, 'CONCLUIDO') AS codigo_estado_examen
            FROM examenes_hechos eh
            INNER JOIN personas p ON p.curp = eh.curp
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = eh.clave_plantel
        ");

        // 4. SP para resolver reprogramaciones colectivas por plantel/eje (donde curp_alumno es NULL)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_resolver_reprogramacion_contingencia');
        DB::unprepared("
            CREATE PROCEDURE sp_resolver_reprogramacion_contingencia(
                IN p_codigo_reprogramacion VARCHAR(50),
                IN p_fecha_nueva_asignada DATETIME,
                IN p_curp_autorizador CHAR(18),
                IN p_codigo_estado VARCHAR(20),
                IN p_observaciones TEXT
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM reprogramacion_ventana WHERE codigo_reprogramacion = p_codigo_reprogramacion) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se encontró la solicitud de reprogramación indicada.';
                END IF;

                UPDATE reprogramacion_ventana
                   SET fecha_nueva_asignada = COALESCE(p_fecha_nueva_asignada, fecha_nueva_asignada),
                       curp_autorizador = UPPER(TRIM(p_curp_autorizador)),
                       codigo_estado = UPPER(TRIM(p_codigo_estado)),
                       observaciones = COALESCE(NULLIF(TRIM(p_observaciones), ''), observaciones)
                 WHERE codigo_reprogramacion = p_codigo_reprogramacion;

                SELECT * FROM vw_reprogramaciones_ventana WHERE codigo_reprogramacion = p_codigo_reprogramacion LIMIT 1;
            END
        ");

        // 5. Procedimiento almacenado SP-Only para asignar contraseña hasheada a cuentas canónicas ITNN
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asignar_contrasena_cuenta_canonica');
        DB::unprepared("
            CREATE PROCEDURE sp_asignar_contrasena_cuenta_canonica(
                IN p_correo_acceso VARCHAR(150),
                IN p_contrasena_hash VARCHAR(255)
            )
            BEGIN
                UPDATE cuentas_acceso
                   SET contrasena_hash = p_contrasena_hash,
                       cuenta_confirmada = 1,
                       activo = 1
                 WHERE LOWER(TRIM(correo_acceso)) = LOWER(TRIM(p_correo_acceso))
                   AND COALESCE(es_canonico, 0) = 1;
            END
        ");

        // 6. Asignar contraseña hasheada Bcrypt 'Ret01gu@na2027' a cuentas canónicas de prueba (sin alterar SUPER_ADMIN ya iniciado)
        $hashCanonica = Hash::make('Ret01gu@na2027');
        $correosCanonicos = [
            'direccion@nortenayarit.tecnm.mx',
            'subdireccion.academica@nortenayarit.tecnm.mx',
            'subdireccion.planeacion@nortenayarit.tecnm.mx',
            'administrativa@nortenayarit.tecnm.mx',
            'vinculacion@nortenayarit.tecnm.mx',
            'planeacion@nortenayarit.tecnm.mx',
            'academico@nortenayarit.tecnm.mx',
            'ddep@nortenayarit.tecnm.mx',
            'd.ppp@nortenayarit.tecnm.mx',
            'escolares@nortenayarit.tecnm.mx',
            'ingenierias@nortenayarit.tecnm.mx',
            'recursos.financieros@nortenayarit.tecnm.mx',
            'recursos.humanos@nortenayarit.tecnm.mx',
            'recursos.materiales@nortenayarit.tecnm.mx',
            'ev.cb@nortenayarit.tecnm.mx',
            'director.cbta@nortenayarit.tecnm.mx',
            'carlos.evaluador@cecyten.edu.mx',
        ];

        foreach ($correosCanonicos as $correo) {
            DB::statement('CALL sp_asignar_contrasena_cuenta_canonica(?, ?)', [$correo, $hashCanonica]);
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asignar_contrasena_cuenta_canonica');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_resolver_reprogramacion_contingencia');
        DB::unprepared('DROP VIEW IF EXISTS vw_resultados_alumnos_detalle');
        DB::unprepared('DROP VIEW IF EXISTS vw_docentes_evaluadores_detalle');
        DB::unprepared('DROP VIEW IF EXISTS vw_usuarios_planteles_activos');
    }
};
