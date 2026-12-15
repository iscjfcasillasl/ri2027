<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Índices idempotentes validando que la entidad sea BASE TABLE y las columnas existan
        $crearIndice = static function (string $tabla, string $nombre, array $columnasValidar, string $definicion): void {
            $esTablaBase = DB::selectOne(
                "SELECT 1 AS e FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND TABLE_TYPE = 'BASE TABLE' LIMIT 1",
                [$tabla]
            );
            if (! $esTablaBase) {
                return;
            }

            foreach ($columnasValidar as $col) {
                $colExiste = DB::selectOne(
                    'SELECT 1 AS e FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
                    [$tabla, $col]
                );
                if (! $colExiste) {
                    return;
                }
            }

            $idxExiste = DB::selectOne(
                'SELECT 1 AS e FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$tabla, $nombre]
            );
            if (! $idxExiste) {
                DB::statement("ALTER TABLE `{$tabla}` ADD INDEX `{$nombre}` ({$definicion})");
            }
        };

        $crearIndice('cat_municipios', 'idx_cat_municipios_estado_nombre', ['id_estado', 'nombre_municipio'], 'id_estado, nombre_municipio(40)');
        $crearIndice('cat_municipios', 'idx_cat_municipios_nombre', ['nombre_municipio'], 'nombre_municipio(40)');
        $crearIndice('cat_estados', 'idx_cat_estados_nombre', ['nombre_estado'], 'nombre_estado(40)');
        $crearIndice('asentamientos', 'idx_asentamientos_cp_pla123', ['codigo_postal'], 'codigo_postal');
        $crearIndice('personas', 'idx_personas_correo_pla123', ['correo_electronico'], 'correo_electronico(80)');
        $crearIndice('personas', 'idx_personas_apellidos_nombre', ['primer_apellido', 'nombre'], 'primer_apellido(40), nombre(40)');
        $crearIndice('planteles_medio_superior', 'idx_planteles_activo_del', ['activo', 'deleted_at'], 'activo, deleted_at');
        $crearIndice('planteles_medio_superior', 'idx_planteles_participa_del', ['participa_evento', 'deleted_at'], 'participa_evento, deleted_at');
        $crearIndice('planteles_medio_superior', 'idx_planteles_nombre_pref', ['nombre'], 'nombre(60)');
        $crearIndice('historial_alumnos_plantel', 'idx_hap_plantel_fin_curp', ['clave_plantel', 'fecha_fin', 'curp'], 'clave_plantel, fecha_fin, curp');
        $crearIndice('historial_alumnos_plantel', 'idx_hap_curp_fin', ['curp', 'fecha_fin'], 'curp, fecha_fin');
        $crearIndice('usuario_planteles', 'idx_up_curp_act_princ_fecha', ['curp', 'activo', 'es_principal', 'fecha_asignacion'], 'curp, activo, es_principal, fecha_asignacion');
        $crearIndice('examenes_hechos', 'idx_examenes_curp_estado', ['curp', 'codigo_estado'], 'curp, codigo_estado');
        $crearIndice('reactivos', 'idx_reactivos_plantel_estado', ['clave_plantel_autor', 'codigo_estado'], 'clave_plantel_autor, codigo_estado');

        // 2. Normalizar cualquier cp_oficial con menos de 5 dígitos si existiera antes de quitar LPAD de la vista
        DB::statement("UPDATE codigos_postales SET cp_oficial = LPAD(cp_oficial, 5, '0') WHERE cp_oficial IS NOT NULL AND CHAR_LENGTH(cp_oficial) < 5");

        // 3. Vista postal optimizada sobre tablas base y sin wrapper LPAD no-sargable
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vista_consulta_codigo_postal AS
            SELECT
                cp.cp_oficial AS codigo_postal,
                ase.id_asentamiento AS id_asentamiento,
                ase.nombre_asentamiento AS asentamiento,
                ta.nombre_tipo_asenta AS tipo_asentamiento,
                mun.nombre_municipio AS municipio,
                est.nombre_estado AS estado,
                COALESCE(ciu.nombre_ciudad, mun.nombre_municipio) AS ciudad,
                COALESCE(cp.zona, 'Urbano') AS zona,
                mun.id_municipio AS clave_municipio,
                est.id_estado AS clave_estado
            FROM codigos_postales cp
            INNER JOIN asentamientos ase ON ase.codigo_postal = cp.codigo_postal
            INNER JOIN cat_municipios mun ON mun.id_municipio = ase.id_municipio
            INNER JOIN cat_estados est ON est.id_estado = mun.id_estado
            LEFT JOIN cat_ciudades ciu ON ciu.id_ciudad = ase.id_ciudad
            INNER JOIN cat_tipos_asentamiento ta ON ta.id_tipo_asenta = ase.id_tipo_asenta;
        SQL);

        // 4. Optimización de vistas pesadas (eliminación de subconsultas dependientes y estados obsoletos)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_analitica_institucional_resumen AS
            SELECT
                (SELECT COUNT(*) FROM alumnos WHERE curp NOT LIKE 'DEMO%') AS total_alumnos_reales,
                (SELECT COUNT(*) FROM inscripciones WHERE curp_alumno NOT LIKE 'DEMO%') AS total_inscripciones_reales,
                (SELECT COUNT(*) FROM docentes WHERE curp NOT LIKE 'DEMO%') AS total_docentes_reales,
                (SELECT COUNT(*) FROM planteles_medio_superior WHERE participa_evento = 1 AND deleted_at IS NULL) AS total_planteles_participantes,
                (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%') AS total_examenes_reales,
                (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND codigo_estado IN ('EVAL', 'ENTR', 'FIN')) AS examenes_finalizados,
                (SELECT COALESCE(ROUND(AVG(calificacion_obtenida), 2), 0) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND codigo_estado IN ('EVAL', 'ENTR', 'FIN') AND calificacion_obtenida IS NOT NULL) AS promedio_general_examenes,
                (SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APRO') AS total_reactivos_aprobados,
                (SELECT COUNT(*) FROM metricas_reactivos WHERE es_critico = 1 OR tasa_error >= 75) AS reactivos_criticos,
                (SELECT COUNT(*) FROM evaluaciones_aspirantes WHERE curp_alumno NOT LIKE 'DEMO%' AND codigo_estado IN ('COMPLETADA', 'FIN')) AS total_evaluaciones_psi,
                (SELECT COUNT(*) FROM alumno_progreso_ronda WHERE curp_alumno NOT LIKE 'DEMO%' AND completado = 1) AS total_rondas_mision_instinto;

            CREATE OR REPLACE VIEW vw_planteles_participantes_postal AS
            SELECT
                p.clave_plantel AS clave_plantel,
                p.nombre AS nombre_plantel,
                p.nombre AS nombre,
                p.codigo_subsistema AS codigo_subsistema,
                p.tipo_sostenimiento AS tipo_sostenimiento,
                p.participa_evento AS participa_evento,
                p.activo AS activo,
                v.municipio AS municipio,
                v.estado AS estado,
                v.localidad AS localidad,
                v.codigo_postal AS codigo_postal,
                v.id_asentamiento AS id_asentamiento,
                v.nombre_asentamiento AS nombre_asentamiento,
                COALESCE(v.siglas_subsistema, cs.siglas, p.codigo_subsistema, 'EMS') AS siglas_subsistema,
                COALESCE(v.nombre_subsistema, cs.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
                cs.ruta_logotipo AS logo_subsistema
            FROM planteles_medio_superior p
            INNER JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
            INNER JOIN (
                SELECT DISTINCT cpp.clave_plantel
                FROM convocatoria_planteles_participantes cpp
                INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                WHERE cpp.codigo_estado = 'CONF' AND c.activo = 1
            ) act ON act.clave_plantel = p.clave_plantel
            LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
            WHERE p.activo = 1 AND p.deleted_at IS NULL AND v.deleted_at IS NULL;

            CREATE OR REPLACE VIEW vw_usuarios_roles_asignacion AS
            SELECT
                c.curp AS curp,
                c.correo_acceso AS correo_acceso,
                p.nombre AS nombre,
                p.primer_apellido AS primer_apellido,
                p.segundo_apellido AS segundo_apellido,
                TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo,
                COALESCE(c.rol_activo, c.codigo_rol) AS codigo_rol_principal,
                COALESCE(cr.nombre, c.codigo_rol) AS nombre_rol_principal,
                cr.es_sistema AS rol_principal_es_sistema,
                c.es_canonico AS es_canonico,
                c.activo AS activo,
                c.ultimo_acceso AS ultimo_acceso,
                ur_det.roles_asignados_detalle AS roles_asignados_detalle,
                COALESCE(up_act.clave_plantel, ins_act.clave_plantel, hdp_act.clave_plantel, cdp_act.clave_plantel, plc_act.clave_plantel, '18DIT0005W') AS clave_plantel,
                COALESCE(pl_final.nombre, pl_final.nombre_corto, 'Instituto Tecnológico del Norte de Nayarit') AS nombre_plantel,
                COALESCE(pl_final.codigo_subsistema, 'TECNM') AS codigo_subsistema
            FROM cuentas_acceso c
            LEFT JOIN personas p ON p.curp = c.curp
            LEFT JOIN cat_roles cr ON cr.codigo_rol = COALESCE(c.rol_activo, c.codigo_rol)
            LEFT JOIN (
                SELECT
                    ur.curp,
                    GROUP_CONCAT(CONCAT(ur.codigo_rol, ':', COALESCE(cr2.nombre, ur.codigo_rol), ':', ur.es_principal) SEPARATOR '||') AS roles_asignados_detalle
                FROM usuario_roles ur
                LEFT JOIN cat_roles cr2 ON cr2.codigo_rol = ur.codigo_rol
                WHERE ur.activo = 1
                GROUP BY ur.curp
            ) ur_det ON ur_det.curp = c.curp
            LEFT JOIN (
                SELECT up1.curp, SUBSTRING_INDEX(GROUP_CONCAT(up1.clave_plantel ORDER BY up1.es_principal DESC, up1.fecha_asignacion DESC), ',', 1) AS clave_plantel
                FROM usuario_planteles up1
                WHERE up1.activo = 1
                GROUP BY up1.curp
            ) up_act ON up_act.curp = c.curp
            LEFT JOIN (
                SELECT i1.curp_alumno AS curp, SUBSTRING_INDEX(GROUP_CONCAT(i1.clave_plantel ORDER BY i1.fecha_inscripcion DESC), ',', 1) AS clave_plantel
                FROM inscripciones i1
                GROUP BY i1.curp_alumno
            ) ins_act ON ins_act.curp = c.curp
            LEFT JOIN (
                SELECT h1.curp, SUBSTRING_INDEX(GROUP_CONCAT(h1.clave_plantel ORDER BY h1.fecha_inicio DESC), ',', 1) AS clave_plantel
                FROM historial_directores_plantel h1
                WHERE h1.fecha_fin IS NULL OR h1.codigo_estado = 'ACT'
                GROUP BY h1.curp
            ) hdp_act ON hdp_act.curp = c.curp
            LEFT JOIN (
                SELECT d1.curp_docente AS curp, MAX(d1.clave_plantel) AS clave_plantel
                FROM convocatoria_docentes_plantel d1
                GROUP BY d1.curp_docente
            ) cdp_act ON cdp_act.curp = c.curp
            LEFT JOIN (
                SELECT pc1.curp_coordinador AS curp, MAX(pc1.clave_plantel) AS clave_plantel
                FROM plantel_coordinadores pc1
                WHERE pc1.fecha_fin IS NULL OR pc1.codigo_estado = 'ACT'
                GROUP BY pc1.curp_coordinador
            ) plc_act ON plc_act.curp = c.curp
            LEFT JOIN planteles_medio_superior pl_final
                ON pl_final.clave_plantel = COALESCE(up_act.clave_plantel, ins_act.clave_plantel, hdp_act.clave_plantel, cdp_act.clave_plantel, plc_act.clave_plantel);

            CREATE OR REPLACE VIEW vw_usuarios_seguridad_principal AS
            SELECT
                ca.curp AS curp,
                ca.correo_acceso AS correo_acceso,
                COALESCE(
                    NULLIF(TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), IFNULL(CONCAT(' ', p.segundo_apellido), ''))), ''),
                    ca.correo_acceso
                ) AS nombre_completo,
                ca.codigo_rol AS codigo_rol,
                COALESCE(cfg.clave_plantel, hdp.clave_plantel, pc.clave_plantel, d.clave_plantel_adscripcion, hap.clave_plantel) AS clave_plantel,
                COALESCE(ca.foto_personal_url, ca.avatar_url) AS avatar_url,
                ca.activo AS activo
            FROM cuentas_acceso ca
            LEFT JOIN personas p ON p.curp = ca.curp
            LEFT JOIN (
                SELECT curp_director_actual AS curp, MAX(clave_plantel) AS clave_plantel
                FROM planteles_configuracion
                WHERE deleted_at IS NULL AND curp_director_actual IS NOT NULL
                GROUP BY curp_director_actual
            ) cfg ON cfg.curp = ca.curp
            LEFT JOIN (
                SELECT curp, MAX(clave_plantel) AS clave_plantel
                FROM historial_directores_plantel
                WHERE fecha_fin IS NULL OR codigo_estado = 'ACT'
                GROUP BY curp
            ) hdp ON hdp.curp = ca.curp
            LEFT JOIN (
                SELECT curp_coordinador AS curp, MAX(clave_plantel) AS clave_plantel
                FROM plantel_coordinadores
                WHERE fecha_fin IS NULL OR codigo_estado = 'ACT'
                GROUP BY curp_coordinador
            ) pc ON pc.curp = ca.curp
            LEFT JOIN docentes d ON d.curp = ca.curp
            LEFT JOIN (
                SELECT curp, MAX(clave_plantel) AS clave_plantel
                FROM historial_alumnos_plantel
                WHERE fecha_fin IS NULL OR codigo_estado = 'ACT'
                GROUP BY curp
            ) hap ON hap.curp = ca.curp;
        SQL);

        // 5. Vistas SP-Only dedicadas para Estado Situacional del Plantel y Consulta Académica
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_historial_alumnos_activos_resumen AS
            SELECT
                hap.curp,
                hap.clave_plantel,
                hap.numero_control_ems,
                hap.codigo_estado,
                hap.fecha_inicio
            FROM historial_alumnos_plantel hap
            WHERE hap.fecha_fin IS NULL;

            CREATE OR REPLACE VIEW vw_estado_situacional_examenes_plantel AS
            SELECT
                hap.clave_plantel,
                COUNT(DISTINCT eh.folio_examen) AS total_examenes_asignados,
                COUNT(DISTINCT CASE WHEN eh.codigo_estado IN ('EVAL', 'ENTR', 'EXPI', 'FIN') THEN eh.folio_examen END) AS total_examenes_finalizados,
                COALESCE(ROUND(AVG(CASE WHEN eh.codigo_estado IN ('EVAL', 'ENTR', 'FIN') AND eh.calificacion_obtenida IS NOT NULL THEN eh.calificacion_obtenida END), 2), 0) AS promedio_calificacion
            FROM historial_alumnos_plantel hap
            INNER JOIN examenes_hechos eh ON eh.curp = hap.curp
            WHERE hap.fecha_fin IS NULL
            GROUP BY hap.clave_plantel;

            CREATE OR REPLACE VIEW vw_estado_situacional_macroareas_plantel AS
            SELECT
                hap.clave_plantel,
                pe.clave_macro_area_sugerida AS clave_macro_area,
                cm.nombre AS nombre_macro_area,
                cm.color_hex AS color_hex,
                COUNT(DISTINCT pe.curp_alumno) AS total_estudiantes
            FROM historial_alumnos_plantel hap
            INNER JOIN perfil_estimacion pe ON pe.curp_alumno = hap.curp
            INNER JOIN cat_macro_area_conocimiento cm ON cm.clave_macro_area = pe.clave_macro_area_sugerida
            WHERE hap.fecha_fin IS NULL
            GROUP BY hap.clave_plantel, pe.clave_macro_area_sugerida, cm.nombre, cm.color_hex;

            CREATE OR REPLACE VIEW vw_estado_situacional_reactivos_plantel AS
            SELECT
                r.clave_plantel_autor AS clave_plantel,
                COUNT(*) AS total_reactivos_aportados,
                SUM(CASE WHEN r.codigo_estado = 'APRO' THEN 1 ELSE 0 END) AS total_reactivos_aprobados
            FROM reactivos r
            GROUP BY r.clave_plantel_autor;

            CREATE OR REPLACE VIEW vw_horarios_ventanas_resumen AS
            SELECT
                v.codigo_ventana_eje,
                v.clave_plantel,
                v.nombre_plantel,
                v.codigo_subsistema,
                v.codigo_convocatoria,
                v.codigo_eje,
                COALESCE(e.nombre, v.codigo_eje) AS nombre_eje,
                v.fecha_apertura,
                v.fecha_cierre,
                v.tolerancia_minutos,
                v.activo,
                IF(v.activo = 1 AND NOW() BETWEEN v.fecha_apertura AND v.fecha_cierre, 1, 0) AS ventana_abierta_ahora
            FROM vw_plantel_ventanas_eje v
            LEFT JOIN cat_ejes_conocimiento e ON e.codigo_eje = v.codigo_eje;
        SQL);

        // 6. Stored Procedure SP-Only para actualización segura de rol de cuenta y tabla usuario_roles
        DB::unprepared(<<<'SQL'
            DROP PROCEDURE IF EXISTS sp_rbac_actualizar_rol_cuenta;
            CREATE PROCEDURE sp_rbac_actualizar_rol_cuenta(
                IN p_curp CHAR(18),
                IN p_codigo_rol VARCHAR(20)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;

                SELECT COUNT(*) INTO v_existe
                FROM cat_roles
                WHERE codigo_rol = p_codigo_rol AND activo = 1;

                IF v_existe = 0 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Código de rol inválido o inactivo en catálogo.';
                END IF;

                UPDATE cuentas_acceso
                SET codigo_rol = p_codigo_rol,
                    rol_activo = p_codigo_rol
                WHERE curp = p_curp;

                UPDATE usuario_roles
                SET es_principal = 0
                WHERE curp = p_curp;

                INSERT INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp, p_codigo_rol, 1, 0, 1, p_curp, NOW())
                ON DUPLICATE KEY UPDATE
                    es_principal = 1,
                    activo = 1;

                SELECT curp, codigo_rol, rol_activo FROM cuentas_acceso WHERE curp = p_curp;
            END;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_actualizar_rol_cuenta');
        DB::unprepared('DROP VIEW IF EXISTS vw_horarios_ventanas_resumen');
        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_reactivos_plantel');
        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_macroareas_plantel');
        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_examenes_plantel');
        DB::unprepared('DROP VIEW IF EXISTS vw_historial_alumnos_activos_resumen');
    }
};
