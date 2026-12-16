<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // SPEC-034: Vistas CQRS para Notificaciones Directas segmentadas a
        // planteles con participación confirmada ('CONF') y destinatarios activos
        // (Director por defecto, Docentes EMS y Alumnos) con aislamiento sandbox.
        // =====================================================================

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_pub_planteles_confirmados AS
            SELECT
                cpp.codigo_convocatoria,
                p.clave_plantel,
                p.nombre AS nombre_plantel,
                p.nombre_corto,
                p.codigo_subsistema,
                COALESCE(cs.siglas, v.siglas_subsistema, p.codigo_subsistema, 'EMS') AS siglas_subsistema,
                COALESCE(cs.nombre_subsistema, v.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
                cs.ruta_logotipo AS logo_subsistema,
                cfg.ruta_logotipo AS logo_plantel,
                p.tipo_sostenimiento,
                v.municipio,
                v.estado,
                v.codigo_postal,
                COALESCE(
                    NULLIF(cfg.curp_director_actual, ''),
                    (
                        SELECT usp.curp
                        FROM vw_usuarios_seguridad_principal usp
                        JOIN cuentas_acceso ca_d ON ca_d.curp = usp.curp
                        WHERE usp.clave_plantel = p.clave_plantel
                          AND ca_d.activo = 1
                          AND ca_d.es_sandbox = 0
                          AND UPPER(COALESCE(ca_d.rol_activo, ca_d.codigo_rol)) IN ('DIR_EMS', 'DIR_PLANT')
                        ORDER BY FIELD(UPPER(COALESCE(ca_d.rol_activo, ca_d.codigo_rol)), 'DIR_EMS', 'DIR_PLANT'), ca_d.fecha_creacion DESC
                        LIMIT 1
                    )
                ) AS curp_director,
                COALESCE(
                    NULLIF(TRIM(CONCAT_WS(' ', dir_p.nombre, dir_p.primer_apellido, dir_p.segundo_apellido)), ''),
                    NULLIF(cfg.nombre_director_manual, ''),
                    (
                        SELECT usp.nombre_completo
                        FROM vw_usuarios_seguridad_principal usp
                        JOIN cuentas_acceso ca_d ON ca_d.curp = usp.curp
                        WHERE usp.clave_plantel = p.clave_plantel
                          AND ca_d.activo = 1
                          AND ca_d.es_sandbox = 0
                          AND UPPER(COALESCE(ca_d.rol_activo, ca_d.codigo_rol)) IN ('DIR_EMS', 'DIR_PLANT')
                        ORDER BY FIELD(UPPER(COALESCE(ca_d.rol_activo, ca_d.codigo_rol)), 'DIR_EMS', 'DIR_PLANT'), ca_d.fecha_creacion DESC
                        LIMIT 1
                    ),
                    CONCAT('Dirección · ', p.nombre)
                ) AS nombre_director,
                COALESCE(
                    NULLIF(TRIM(dir_p.correo_electronico), ''),
                    (
                        SELECT ca_d.correo_acceso
                        FROM vw_usuarios_seguridad_principal usp
                        JOIN cuentas_acceso ca_d ON ca_d.curp = usp.curp
                        WHERE usp.clave_plantel = p.clave_plantel
                          AND ca_d.activo = 1
                          AND ca_d.es_sandbox = 0
                          AND UPPER(COALESCE(ca_d.rol_activo, ca_d.codigo_rol)) IN ('DIR_EMS', 'DIR_PLANT')
                        ORDER BY FIELD(UPPER(COALESCE(ca_d.rol_activo, ca_d.codigo_rol)), 'DIR_EMS', 'DIR_PLANT'), ca_d.fecha_creacion DESC
                        LIMIT 1
                    ),
                    NULLIF(TRIM(cfg.correo_contacto), '')
                ) AS correo_director,
                NULLIF(TRIM(cfg.correo_contacto), '') AS correo_contacto_plantel
            FROM convocatoria_planteles_participantes cpp
            JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
            JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
            LEFT JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
            LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
            LEFT JOIN planteles_configuracion cfg ON cfg.clave_plantel = p.clave_plantel AND cfg.deleted_at IS NULL
            LEFT JOIN personas dir_p ON dir_p.curp = cfg.curp_director_actual
            WHERE cpp.codigo_estado = 'CONF'
              AND c.activo = 1
              AND c.es_sandbox = 0
              AND p.es_sandbox = 0
              AND p.activo = 1
              AND p.deleted_at IS NULL
              AND UPPER(p.clave_plantel) NOT LIKE '18TST%'
              AND UPPER(p.clave_plantel) NOT LIKE '18DEMO%'
              AND UPPER(p.clave_plantel) NOT LIKE 'DEMO%'
              AND UPPER(p.clave_plantel) NOT IN ('18DIT0001A', '18DIT0055K', '18DIT0099Z')
              AND UPPER(p.nombre) NOT LIKE '%PLANTEL ALUMNO%'
              AND UPPER(p.nombre) NOT LIKE '%PLANTEL DIRECTOR%'
              AND UPPER(p.nombre) NOT LIKE '%OTRO PLANTEL%';
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_pub_destinatarios_confirmados AS
            SELECT
                ca.curp,
                ca.correo_acceso,
                usp.nombre_completo,
                UPPER(COALESCE(ca.rol_activo, ca.codigo_rol)) AS codigo_rol,
                CASE
                    WHEN UPPER(COALESCE(ca.rol_activo, ca.codigo_rol)) IN ('DIR_EMS', 'DIR_PLANT', 'COORD', 'COORD_EMS') THEN 'DIRECTOR'
                    WHEN UPPER(COALESCE(ca.rol_activo, ca.codigo_rol)) IN ('DOC_EMS', 'DOC_EVAL', 'DOC_ORIENT', 'DOC_ASESOR') THEN 'DOCENTE'
                    WHEN UPPER(COALESCE(ca.rol_activo, ca.codigo_rol)) = 'ALUM' THEN 'ALUMNO'
                    ELSE 'OTRO'
                END AS grupo_perfil,
                pc.clave_plantel,
                pc.nombre_plantel,
                pc.siglas_subsistema,
                pc.codigo_subsistema,
                IF(ca.curp = pc.curp_director OR UPPER(COALESCE(ca.rol_activo, ca.codigo_rol)) IN ('DIR_EMS', 'DIR_PLANT'), 1, 0) AS es_director_por_defecto
            FROM cuentas_acceso ca
            JOIN vw_usuarios_seguridad_principal usp ON usp.curp = ca.curp
            JOIN vw_pub_planteles_confirmados pc ON pc.clave_plantel = usp.clave_plantel
            WHERE ca.activo = 1
              AND ca.es_sandbox = 0
              AND ca.correo_acceso IS NOT NULL
              AND ca.correo_acceso LIKE '%@%'
              AND UPPER(COALESCE(ca.rol_activo, ca.codigo_rol)) IN (
                  'DIR_EMS', 'DIR_PLANT', 'COORD', 'COORD_EMS',
                  'DOC_EMS', 'DOC_EVAL', 'DOC_ORIENT', 'DOC_ASESOR',
                  'ALUM'
              );
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_pub_destinatarios_confirmados');
        DB::statement('DROP VIEW IF EXISTS vw_pub_planteles_confirmados');
    }
};
