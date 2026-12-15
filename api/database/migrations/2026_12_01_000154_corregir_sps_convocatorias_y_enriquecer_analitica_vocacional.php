<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Catálogo oficial: garantizar el tipo de sección INDICACIONES para captura y publicación de indicaciones generales
        DB::statement("
            INSERT INTO cat_tipo_seccion_convocatoria (
                codigo_tipo_seccion, nombre, descripcion, activo, created_at, updated_at
            ) VALUES (
                'INDICACIONES',
                'Indicaciones Generales',
                'Indicaciones operativas, logística para planteles y recomendaciones previas al certamen',
                1,
                NOW(),
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                activo = 1,
                updated_at = NOW()
        ");

        // 2. Corregir sp_guardar_parametros_convocatoria para evitar fugas entre convocatorias en cronograma_convocatoria y fases_convocatoria
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_parametros_convocatoria');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_guardar_parametros_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_nombre VARCHAR(150),
                IN p_periodo VARCHAR(50),
                IN p_lema VARCHAR(200),
                IN p_objetivo_general TEXT,
                IN p_sede_campus VARCHAR(150),
                IN p_fecha_inicio_inscripcion DATE,
                IN p_fecha_cierre_inscripcion DATE,
                IN p_fecha_evento DATE,
                IN p_permite_registro TINYINT(1),
                IN p_ruta_banner VARCHAR(255),
                IN p_ruta_logotipo VARCHAR(255),
                IN p_ruta_logo_institucional VARCHAR(255),
                IN p_ruta_logo_tecnm VARCHAR(255),
                IN p_fase1_inicio DATETIME,
                IN p_fase1_fin DATETIME
            )
            BEGIN
                DECLARE v_codigo_conv VARCHAR(20) DEFAULT '';

                SET v_codigo_conv = UPPER(TRIM(COALESCE(p_codigo_convocatoria, '')));
                IF v_codigo_conv = '' THEN
                    SELECT codigo_convocatoria
                      INTO v_codigo_conv
                    FROM convocatorias
                    WHERE activo = 1
                    ORDER BY anio DESC
                    LIMIT 1;
                END IF;

                IF v_codigo_conv IS NULL OR v_codigo_conv = '' OR NOT EXISTS (
                    SELECT 1 FROM convocatorias WHERE codigo_convocatoria = v_codigo_conv
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La convocatoria indicada no existe.';
                END IF;

                UPDATE convocatorias
                SET
                    nombre = COALESCE(NULLIF(TRIM(p_nombre), ''), nombre),
                    periodo = COALESCE(NULLIF(TRIM(p_periodo), ''), periodo),
                    lema = COALESCE(NULLIF(TRIM(p_lema), ''), lema),
                    objetivo_general = COALESCE(NULLIF(TRIM(p_objetivo_general), ''), objetivo_general),
                    sede_campus = COALESCE(NULLIF(TRIM(p_sede_campus), ''), sede_campus),
                    fecha_inicio_inscripcion = COALESCE(p_fecha_inicio_inscripcion, fecha_inicio_inscripcion),
                    fecha_cierre_inscripcion = COALESCE(p_fecha_cierre_inscripcion, fecha_cierre_inscripcion),
                    fecha_evento = COALESCE(p_fecha_evento, fecha_evento),
                    permite_registro = COALESCE(p_permite_registro, permite_registro),
                    ruta_banner = COALESCE(NULLIF(TRIM(p_ruta_banner), ''), ruta_banner),
                    ruta_logotipo = COALESCE(NULLIF(TRIM(p_ruta_logotipo), ''), ruta_logotipo),
                    ruta_logo_institucional = COALESCE(NULLIF(TRIM(p_ruta_logo_institucional), ''), ruta_logo_institucional),
                    ruta_logo_tecnm = COALESCE(NULLIF(TRIM(p_ruta_logo_tecnm), ''), ruta_logo_tecnm)
                WHERE codigo_convocatoria = v_codigo_conv;

                IF p_fecha_inicio_inscripcion IS NOT NULL OR p_fecha_cierre_inscripcion IS NOT NULL THEN
                    UPDATE cronograma_convocatoria
                    SET
                        fecha_inicio = COALESCE(p_fecha_inicio_inscripcion, fecha_inicio),
                        fecha_fin = COALESCE(p_fecha_cierre_inscripcion, fecha_fin)
                    WHERE codigo_convocatoria = v_codigo_conv
                      AND codigo_hito = 'HITO01';
                END IF;

                IF p_fase1_inicio IS NOT NULL THEN
                    UPDATE cronograma_convocatoria
                    SET
                        fecha_inicio = DATE(p_fase1_inicio),
                        fecha_fin = DATE(COALESCE(p_fase1_fin, p_fase1_inicio))
                    WHERE codigo_convocatoria = v_codigo_conv
                      AND codigo_hito = 'HITO04';

                    UPDATE fases_convocatoria
                    SET
                        fecha_inicio = p_fase1_inicio,
                        fecha_fin = COALESCE(p_fase1_fin, p_fase1_inicio)
                    WHERE codigo_convocatoria = v_codigo_conv
                      AND (codigo_fase = 'FASE1LOC' OR numero_fase = 1);
                END IF;

                IF p_fecha_evento IS NOT NULL THEN
                    UPDATE cronograma_convocatoria
                    SET
                        fecha_inicio = p_fecha_evento,
                        fecha_fin = DATE_ADD(p_fecha_evento, INTERVAL 1 DAY)
                    WHERE codigo_convocatoria = v_codigo_conv
                      AND codigo_hito = 'HITO06';

                    UPDATE fases_convocatoria
                    SET
                        fecha_inicio = TIMESTAMP(p_fecha_evento, '08:00:00'),
                        fecha_fin = TIMESTAMP(DATE_ADD(p_fecha_evento, INTERVAL 1 DAY), '17:00:00')
                    WHERE codigo_convocatoria = v_codigo_conv
                      AND (codigo_fase = 'FASE2FIN' OR numero_fase = 3);
                END IF;
            END
        SQL);

        // 3. Nuevo SP para crear/actualizar hitos del cronograma de convocatoria (sin fugas ni escrituras directas en controladores)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_hito_convocatoria');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_guardar_hito_convocatoria(
                IN p_codigo_hito VARCHAR(30),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_orden INT,
                IN p_fecha_texto VARCHAR(100),
                IN p_fecha_inicio DATETIME,
                IN p_fecha_fin DATETIME,
                IN p_actividad VARCHAR(255),
                IN p_sede_canal VARCHAR(150)
            )
            BEGIN
                DECLARE v_cod_hito VARCHAR(30) DEFAULT '';
                DECLARE v_cod_conv VARCHAR(20) DEFAULT '';
                DECLARE v_orden INT DEFAULT 1;
                DECLARE v_tx_propia TINYINT(1) DEFAULT 0;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    IF v_tx_propia = 1 THEN
                        ROLLBACK;
                    ELSE
                        ROLLBACK TO SAVEPOINT sp_hito_conv;
                    END IF;
                    RESIGNAL;
                END;

                SET v_cod_conv = UPPER(TRIM(COALESCE(p_codigo_convocatoria, '')));
                SET v_cod_hito = UPPER(TRIM(COALESCE(p_codigo_hito, '')));
                IF v_cod_hito = '' THEN
                    SET v_cod_hito = CONCAT('HITO-', DATE_FORMAT(NOW(), '%y%m%d%H%i%s'), '-', UPPER(SUBSTRING(MD5(RAND()), 1, 4)));
                END IF;
                SET v_orden = COALESCE(p_orden, 1);

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = v_cod_conv) THEN
                    SIGNAL SQLSTATE '42200' SET MESSAGE_TEXT = '[422] La convocatoria especificada para el hito no existe.';
                END IF;

                IF TRIM(COALESCE(p_actividad, '')) = '' THEN
                    SIGNAL SQLSTATE '42200' SET MESSAGE_TEXT = '[422] La descripción de actividad del hito es obligatoria.';
                END IF;

                IF p_fecha_inicio IS NULL OR p_fecha_fin IS NULL OR p_fecha_fin < p_fecha_inicio THEN
                    SIGNAL SQLSTATE '42200' SET MESSAGE_TEXT = '[422] La fecha de término del hito debe ser igual o posterior a la fecha de inicio.';
                END IF;

                IF EXISTS (
                    SELECT 1 FROM cronograma_convocatoria
                    WHERE codigo_hito = v_cod_hito
                      AND codigo_convocatoria <> v_cod_conv
                ) THEN
                    SIGNAL SQLSTATE '42200' SET MESSAGE_TEXT = '[422] El código de hito indicado ya pertenece a otra convocatoria.';
                END IF;

                IF @@in_transaction = 0 THEN
                    SET v_tx_propia = 1;
                    START TRANSACTION;
                ELSE
                    SAVEPOINT sp_hito_conv;
                END IF;

                INSERT INTO cronograma_convocatoria (
                    codigo_hito, codigo_convocatoria, orden, fecha_texto, fecha_inicio, fecha_fin, actividad, sede_canal
                ) VALUES (
                    v_cod_hito,
                    v_cod_conv,
                    v_orden,
                    COALESCE(NULLIF(TRIM(p_fecha_texto), ''), DATE_FORMAT(p_fecha_inicio, '%d/%m/%Y')),
                    p_fecha_inicio,
                    p_fecha_fin,
                    TRIM(p_actividad),
                    NULLIF(TRIM(COALESCE(p_sede_canal, '')), '')
                )
                ON DUPLICATE KEY UPDATE
                    orden = VALUES(orden),
                    fecha_texto = VALUES(fecha_texto),
                    fecha_inicio = VALUES(fecha_inicio),
                    fecha_fin = VALUES(fecha_fin),
                    actividad = VALUES(actividad),
                    sede_canal = VALUES(sede_canal);

                IF v_tx_propia = 1 THEN
                    COMMIT;
                ELSE
                    RELEASE SAVEPOINT sp_hito_conv;
                END IF;

                SELECT *
                FROM cronograma_convocatoria
                WHERE codigo_hito = v_cod_hito
                  AND codigo_convocatoria = v_cod_conv
                LIMIT 1;
            END
        SQL);

        // 4. Enriquecer sp_obtener_evaluaciones_iq_vocacional manteniendo su firma exacta (4 IN params)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_evaluaciones_iq_vocacional');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_obtener_evaluaciones_iq_vocacional(
                IN p_curp_usuario VARCHAR(18),
                IN p_codigo_rol VARCHAR(30),
                IN p_clave_plantel VARCHAR(30),
                IN p_tipo_test VARCHAR(30)
            )
            BEGIN
                IF p_codigo_rol IN ('DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS') THEN
                    SELECT
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        COALESCE(NULLIF(TRIM(p.codigo_genero), ''), 'N') AS codigo_genero,
                        COALESCE(cg.nombre, 'Sin especificar') AS genero_etiqueta,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        COALESCE(
                            cav1.nombre,
                            CASE
                                WHEN ea.codigo_area_primaria LIKE 'R_%' THEN 'Realista / Práctico-Operativo'
                                WHEN ea.codigo_area_primaria LIKE 'I_%' THEN 'Investigativo / Científico'
                                WHEN ea.codigo_area_primaria LIKE 'A_%' THEN 'Artístico / Expresivo-Creativo'
                                WHEN ea.codigo_area_primaria LIKE 'S_%' THEN 'Social / Humanístico-Asistencial'
                                WHEN ea.codigo_area_primaria LIKE 'E_%' THEN 'Emprendedor / Liderazgo-Gestión'
                                WHEN ea.codigo_area_primaria LIKE 'C_%' THEN 'Convencional / Metódico-Organización'
                                ELSE 'Perfil Vocacional Integral'
                            END
                        ) AS area_primaria_nombre,
                        COALESCE(cav1.perfil_ocupacional_general, '') AS area_primaria_perfil,
                        ea.codigo_area_secundaria,
                        COALESCE(cav2.nombre, '') AS area_secundaria_nombre,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        COALESCE(i.clave_plantel, hap.clave_plantel) AS clave_plantel,
                        COALESCE(pl.nombre, 'Plantel Asignado') AS nombre_plantel,
                        COALESCE(NULLIF(TRIM(pl.codigo_subsistema), ''), 'GENERAL') AS codigo_subsistema,
                        COALESCE(NULLIF(TRIM(cs.siglas), ''), NULLIF(TRIM(pl.codigo_subsistema), ''), 'Sin subsistema') AS siglas_subsistema,
                        COALESCE(cs.nombre, pl.codigo_subsistema, 'Subsistema EMS') AS nombre_subsistema
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN cat_generos cg ON cg.codigo_genero = p.codigo_genero
                    LEFT JOIN inscripciones i ON i.folio_inscripcion = ea.folio_inscripcion
                    LEFT JOIN historial_alumnos_plantel hap ON hap.curp = ea.curp_alumno AND hap.fecha_fin IS NULL
                    LEFT JOIN planteles_medio_superior pl ON COALESCE(i.clave_plantel, hap.clave_plantel) = pl.clave_plantel
                    LEFT JOIN cat_subsistemas cs ON cs.codigo_subsistema = pl.codigo_subsistema
                    LEFT JOIN cat_areas_vocacionales cav1 ON cav1.codigo_area = ea.codigo_area_primaria
                    LEFT JOIN cat_areas_vocacionales cav2 ON cav2.codigo_area = ea.codigo_area_secundaria
                    WHERE COALESCE(i.clave_plantel, hap.clave_plantel) = p_clave_plantel
                      AND (p_tipo_test IS NULL OR p_tipo_test = '' OR ea.codigo_tipo LIKE CONCAT('%', p_tipo_test, '%'))
                    ORDER BY ea.fecha_finalizacion DESC;
                ELSEIF p_codigo_rol = 'ALUM' THEN
                    SELECT
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        COALESCE(NULLIF(TRIM(p.codigo_genero), ''), 'N') AS codigo_genero,
                        COALESCE(cg.nombre, 'Sin especificar') AS genero_etiqueta,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        COALESCE(
                            cav1.nombre,
                            CASE
                                WHEN ea.codigo_area_primaria LIKE 'R_%' THEN 'Realista / Práctico-Operativo'
                                WHEN ea.codigo_area_primaria LIKE 'I_%' THEN 'Investigativo / Científico'
                                WHEN ea.codigo_area_primaria LIKE 'A_%' THEN 'Artístico / Expresivo-Creativo'
                                WHEN ea.codigo_area_primaria LIKE 'S_%' THEN 'Social / Humanístico-Asistencial'
                                WHEN ea.codigo_area_primaria LIKE 'E_%' THEN 'Emprendedor / Liderazgo-Gestión'
                                WHEN ea.codigo_area_primaria LIKE 'C_%' THEN 'Convencional / Metódico-Organización'
                                ELSE 'Perfil Vocacional Integral'
                            END
                        ) AS area_primaria_nombre,
                        COALESCE(cav1.perfil_ocupacional_general, '') AS area_primaria_perfil,
                        ea.codigo_area_secundaria,
                        COALESCE(cav2.nombre, '') AS area_secundaria_nombre,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        COALESCE(i.clave_plantel, hap.clave_plantel) AS clave_plantel,
                        COALESCE(pl.nombre, 'Mi Plantel') AS nombre_plantel,
                        COALESCE(NULLIF(TRIM(pl.codigo_subsistema), ''), 'GENERAL') AS codigo_subsistema,
                        COALESCE(NULLIF(TRIM(cs.siglas), ''), NULLIF(TRIM(pl.codigo_subsistema), ''), 'Sin subsistema') AS siglas_subsistema,
                        COALESCE(cs.nombre, pl.codigo_subsistema, 'Subsistema EMS') AS nombre_subsistema
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN cat_generos cg ON cg.codigo_genero = p.codigo_genero
                    LEFT JOIN inscripciones i ON i.folio_inscripcion = ea.folio_inscripcion
                    LEFT JOIN historial_alumnos_plantel hap ON hap.curp = ea.curp_alumno AND hap.fecha_fin IS NULL
                    LEFT JOIN planteles_medio_superior pl ON COALESCE(i.clave_plantel, hap.clave_plantel) = pl.clave_plantel
                    LEFT JOIN cat_subsistemas cs ON cs.codigo_subsistema = pl.codigo_subsistema
                    LEFT JOIN cat_areas_vocacionales cav1 ON cav1.codigo_area = ea.codigo_area_primaria
                    LEFT JOIN cat_areas_vocacionales cav2 ON cav2.codigo_area = ea.codigo_area_secundaria
                    WHERE ea.curp_alumno = p_curp_usuario
                      AND (p_tipo_test IS NULL OR p_tipo_test = '' OR ea.codigo_tipo LIKE CONCAT('%', p_tipo_test, '%'))
                    ORDER BY ea.fecha_finalizacion DESC;
                ELSE
                    SELECT
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        COALESCE(NULLIF(TRIM(p.codigo_genero), ''), 'N') AS codigo_genero,
                        COALESCE(cg.nombre, 'Sin especificar') AS genero_etiqueta,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        COALESCE(
                            cav1.nombre,
                            CASE
                                WHEN ea.codigo_area_primaria LIKE 'R_%' THEN 'Realista / Práctico-Operativo'
                                WHEN ea.codigo_area_primaria LIKE 'I_%' THEN 'Investigativo / Científico'
                                WHEN ea.codigo_area_primaria LIKE 'A_%' THEN 'Artístico / Expresivo-Creativo'
                                WHEN ea.codigo_area_primaria LIKE 'S_%' THEN 'Social / Humanístico-Asistencial'
                                WHEN ea.codigo_area_primaria LIKE 'E_%' THEN 'Emprendedor / Liderazgo-Gestión'
                                WHEN ea.codigo_area_primaria LIKE 'C_%' THEN 'Convencional / Metódico-Organización'
                                ELSE 'Perfil Vocacional Integral'
                            END
                        ) AS area_primaria_nombre,
                        COALESCE(cav1.perfil_ocupacional_general, '') AS area_primaria_perfil,
                        ea.codigo_area_secundaria,
                        COALESCE(cav2.nombre, '') AS area_secundaria_nombre,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        COALESCE(i.clave_plantel, hap.clave_plantel) AS clave_plantel,
                        COALESCE(pl.nombre, 'Plantel EMS') AS nombre_plantel,
                        COALESCE(NULLIF(TRIM(pl.codigo_subsistema), ''), 'GENERAL') AS codigo_subsistema,
                        COALESCE(NULLIF(TRIM(cs.siglas), ''), NULLIF(TRIM(pl.codigo_subsistema), ''), 'Sin subsistema') AS siglas_subsistema,
                        COALESCE(cs.nombre, pl.codigo_subsistema, 'Subsistema EMS') AS nombre_subsistema
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN cat_generos cg ON cg.codigo_genero = p.codigo_genero
                    LEFT JOIN inscripciones i ON i.folio_inscripcion = ea.folio_inscripcion
                    LEFT JOIN historial_alumnos_plantel hap ON hap.curp = ea.curp_alumno AND hap.fecha_fin IS NULL
                    LEFT JOIN planteles_medio_superior pl ON COALESCE(i.clave_plantel, hap.clave_plantel) = pl.clave_plantel
                    LEFT JOIN cat_subsistemas cs ON cs.codigo_subsistema = pl.codigo_subsistema
                    LEFT JOIN cat_areas_vocacionales cav1 ON cav1.codigo_area = ea.codigo_area_primaria
                    LEFT JOIN cat_areas_vocacionales cav2 ON cav2.codigo_area = ea.codigo_area_secundaria
                    WHERE (p_clave_plantel IS NULL OR p_clave_plantel = '' OR COALESCE(i.clave_plantel, hap.clave_plantel) = p_clave_plantel)
                      AND (p_tipo_test IS NULL OR p_tipo_test = '' OR ea.codigo_tipo LIKE CONCAT('%', p_tipo_test, '%'))
                    ORDER BY ea.fecha_finalizacion DESC;
                END IF;
            END
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_hito_convocatoria');
    }
};
