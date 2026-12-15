<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-152: Remediación integral de BD, SPs, Vistas y Semillas Base:
 * 1. Limpieza segura de residuos de pruebas en convocatoria_planteles_participantes y cuentas_acceso.
 * 2. Reconciliación de fechas y contenido oficial de CONV2027 (Req #1, #12), sanitización Regla #15,
 *    sección SEC-17-CASOS-NO-PREVISTOS, SP sp_guardar_seccion_convocatoria y vista vw_convocatoria_bases_completas.
 * 3. Vistas de Estado Situacional participantes-only (vw_estado_situacional_planteles_activos y
 *    vw_estado_situacional_subsistemas_activos) preservando vw_convocatoria_planteles_participantes.
 * 4. Plantillas Word-Like (diseno_documento_json, usar_director_vigente), vista actualizada,
 *    clonación en sp_guardar_plantilla_documento (24 params) y sp_guardar_diseno_documento_plantilla.
 * 5. Perfil completo Director ITNN (sp_registrar_director_itnn_historico, sp_actualizar_director_itnn_historico,
 *    sp_guardar_perfil_institucional, sp_guardar_datos_personales_director, vw_historial_directores_itnn,
 *    vw_firmas_autografas_vigentes).
 * 6. Semilla base de simulación Demo (sp_sembrar_simulacion_demo_base) integrada en sp_sanear_cuentas_demo.
 * 7. Corrección de sp_resolver_reprogramacion_contingencia y folio sin colisiones en sp_reprogramar_contingencia_plantel_eje.
 * 8. Guardrails RBAC en sp_rbac_validar_gestion_usuario, sp_rbac_asignar_rol_usuario, sp_rbac_revocar_rol_usuario
 *    y creación de sp_actualizar_personal_plantel_completo (18 params).
 * 9. Bloqueo estricto de reactivos STEM en estado APRO y transición controlada en sp_transicionar_estado_reactivo_stem.
 */
return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // 1. LIMPIEZA SEGURA DE RESIDUOS DE PRUEBAS EN reto_iguanas_v2
        // =====================================================================
        DB::statement("
            DELETE FROM convocatoria_planteles_participantes
            WHERE codigo_convocatoria = 'CONV2027'
              AND clave_plantel IN ('01DBH0004I', '18DIT0001A', '18DIT0055K', '18DIT0099Z', '18TST0001X', '18TST0002Y')
        ");

        DB::statement("
            UPDATE cuentas_acceso
            SET activo = 0
            WHERE curp = 'TEST990101MNNRND01'
        ");

        // =====================================================================
        // 2. RECONCILIACIÓN DE FECHAS, CONTENIDO Y REGLAS DE CONV2027
        // =====================================================================
        DB::statement("
            UPDATE convocatorias
            SET fecha_inicio_inscripcion = '2027-02-01',
                fecha_cierre_inscripcion = '2027-04-30',
                fecha_evento = '2027-06-18',
                periodo = 'Enero - Junio 2027',
                activo = 1
            WHERE codigo_convocatoria = 'CONV2027'
        ");

        DB::statement("
            INSERT INTO fases_convocatoria (
                codigo_convocatoria, codigo_fase, numero_fase, nombre, modalidad, sede, descripcion, regla_clave, fecha_inicio, fecha_fin, activa
            ) VALUES (
                'CONV2027', 'FASE1LOC', 1,
                'Fase 1: Eliminatoria Local por Plantel',
                'En Línea Supervisada',
                'Planteles de Educación Media Superior Participantes',
                'Evaluación clasificatoria por eje temático con duración oficial de 90 minutos en servidor y exclusión estricta de reactivos del plantel de origen.',
                'Exclusión estricta de reactivos del plantel de origen y duración oficial de 90 minutos.',
                '2027-05-05 00:00:00', '2027-05-20 23:59:59', 1
            )
            ON DUPLICATE KEY UPDATE
                numero_fase = 1,
                nombre = VALUES(nombre),
                modalidad = VALUES(modalidad),
                sede = VALUES(sede),
                descripcion = VALUES(descripcion),
                regla_clave = VALUES(regla_clave),
                fecha_inicio = VALUES(fecha_inicio),
                fecha_fin = VALUES(fecha_fin),
                activa = 1
        ");

        DB::statement("
            INSERT INTO fases_convocatoria (
                codigo_convocatoria, codigo_fase, numero_fase, nombre, modalidad, sede, descripcion, regla_clave, fecha_inicio, fecha_fin, activa
            ) VALUES (
                'CONV2027', 'FASEINT', 2,
                'Fase Intermedia: Revisión Académica y Reactivos Críticos',
                'Revisión Colegiada Institucional',
                'Comité Académico Evaluador ITNN',
                'Dictamen colegiado doble árbitro, publicación de finalistas y análisis pedagógico de reactivos con alto índice de dificultad.',
                'Transparencia académica sin comprometer los bancos reservados para la Gran Final.',
                '2027-05-24 00:00:00', '2027-06-04 23:59:59', 0
            )
            ON DUPLICATE KEY UPDATE
                numero_fase = 2,
                nombre = VALUES(nombre),
                modalidad = VALUES(modalidad),
                sede = VALUES(sede),
                descripcion = VALUES(descripcion),
                regla_clave = VALUES(regla_clave),
                fecha_inicio = VALUES(fecha_inicio),
                fecha_fin = VALUES(fecha_fin),
                activa = 0
        ");

        DB::statement("
            INSERT INTO fases_convocatoria (
                codigo_convocatoria, codigo_fase, numero_fase, nombre, modalidad, sede, descripcion, regla_clave, fecha_inicio, fecha_fin, activa
            ) VALUES (
                'CONV2027', 'FASE2FIN', 3,
                'Fase 2: Gran Final Presencial en el ITNN',
                'Presencial',
                'Instituto Tecnológico del Norte de Nayarit - Campus Ruiz',
                'Jornada presencial con los mejores puntajes por eje y subsistema, dictamen colegiado y ceremonia oficial de premiación.',
                'Evaluación presencial en vivo y premiación oficial en Campus Ruiz.',
                '2027-06-17 00:00:00', '2027-06-18 23:59:59', 0
            )
            ON DUPLICATE KEY UPDATE
                numero_fase = 3,
                nombre = VALUES(nombre),
                modalidad = VALUES(modalidad),
                sede = VALUES(sede),
                descripcion = VALUES(descripcion),
                regla_clave = VALUES(regla_clave),
                fecha_inicio = VALUES(fecha_inicio),
                fecha_fin = VALUES(fecha_fin),
                activa = 0
        ");

        // Sincronizar cronograma_convocatoria
        DB::statement("
            UPDATE cronograma_convocatoria
            SET fecha_texto = '01 feb - 30 abr 2027',
                fecha_inicio = '2027-02-01 00:00:00',
                fecha_fin = '2027-04-30 23:59:59',
                actividad = 'Registro e inscripción oficial de planteles, docentes asesores y sustentantes'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_hito = 'HITO01'
        ");
        DB::statement("
            UPDATE cronograma_convocatoria
            SET fecha_texto = '01 mar - 20 abr 2027',
                fecha_inicio = '2027-03-01 00:00:00',
                fecha_fin = '2027-04-20 23:59:59'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_hito = 'HITO02'
        ");
        DB::statement("
            UPDATE cronograma_convocatoria
            SET fecha_texto = '22 abr - 30 abr 2027',
                fecha_inicio = '2027-04-22 00:00:00',
                fecha_fin = '2027-04-30 23:59:59'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_hito = 'HITO03'
        ");
        DB::statement("
            UPDATE cronograma_convocatoria
            SET fecha_texto = '05 may - 20 may 2027',
                fecha_inicio = '2027-05-05 08:00:00',
                fecha_fin = '2027-05-20 20:00:00',
                actividad = 'Fase 1: Eliminatoria Local por Plantel (ventanas diferidas de 90 minutos)'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_hito = 'HITO04'
        ");
        DB::statement("
            UPDATE cronograma_convocatoria
            SET fecha_texto = '24 may - 04 jun 2027',
                fecha_inicio = '2027-05-24 00:00:00',
                fecha_fin = '2027-06-04 23:59:59',
                actividad = 'Fase Intermedia: Revisión Académica, Finalistas y Reactivos Críticos'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_hito = 'HITO05'
        ");
        DB::statement("
            UPDATE cronograma_convocatoria
            SET fecha_texto = '17 jun - 18 jun 2027',
                fecha_inicio = '2027-06-17 08:00:00',
                fecha_fin = '2027-06-18 18:00:00',
                actividad = 'Fase 2: Gran Final Presencial en el ITNN y Ceremonia de Premiación'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_hito = 'HITO06'
        ");

        // Sincronizar convocatoria_cronograma
        DB::statement("
            UPDATE convocatoria_cronograma
            SET fecha_texto = '01 feb - 30 abr 2027',
                fecha_inicio = '2027-02-01 00:00:00',
                fecha_fin = '2027-04-30 23:59:59',
                titulo_actividad = 'Registro e inscripción oficial de planteles, docentes y alumnos'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_cronograma = 'CRON2027-01'
        ");
        DB::statement("
            UPDATE convocatoria_cronograma
            SET fecha_texto = '01 mar - 20 abr 2027',
                fecha_inicio = '2027-03-01 00:00:00',
                fecha_fin = '2027-04-20 23:59:59'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_cronograma = 'CRON2027-02'
        ");
        DB::statement("
            UPDATE convocatoria_cronograma
            SET fecha_texto = '22 abr - 30 abr 2027',
                fecha_inicio = '2027-04-22 00:00:00',
                fecha_fin = '2027-04-30 23:59:59'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_cronograma = 'CRON2027-03'
        ");
        DB::statement("
            UPDATE convocatoria_cronograma
            SET fecha_texto = '05 may - 20 may 2027',
                fecha_inicio = '2027-05-05 08:00:00',
                fecha_fin = '2027-05-20 20:00:00',
                titulo_actividad = 'Fase 1: Eliminatoria Local por Plantel (90 minutos)'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_cronograma = 'CRON2027-04'
        ");
        DB::statement("
            UPDATE convocatoria_cronograma
            SET fecha_texto = '24 may - 04 jun 2027',
                fecha_inicio = '2027-05-24 00:00:00',
                fecha_fin = '2027-06-04 23:59:59',
                titulo_actividad = 'Fase Intermedia: Revisión Académica, Finalistas y Reactivos Críticos'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_cronograma = 'CRON2027-05'
        ");
        DB::statement("
            UPDATE convocatoria_cronograma
            SET fecha_texto = '17 jun - 18 jun 2027',
                fecha_inicio = '2027-06-17 08:00:00',
                fecha_fin = '2027-06-18 18:00:00',
                titulo_actividad = 'Fase 2: Gran Final Presencial en el ITNN y Ceremonia de Premiación'
            WHERE codigo_convocatoria = 'CONV2027' AND codigo_cronograma = 'CRON2027-06'
        ");

        // Sincronizar convocatoria_hito
        DB::statement("
            UPDATE convocatoria_hito
            SET titulo = 'Apertura de Registro e Inscripción por Planteles EMS',
                descripcion = 'Registro oficial de sustentantes con CURP verificada y personal docente por parte de Directores y Coordinadores EMS.',
                fecha_inicio = '2027-02-01',
                fecha_fin = '2027-04-30',
                orden = 1,
                activo = 1
            WHERE id_convocatoria = 'CONV2027' AND codigo_hito = 'HITO-2027-01'
        ");
        DB::statement("
            UPDATE convocatoria_hito
            SET titulo = 'Fase 1: Eliminatoria Local por Plantel',
                descripcion = 'Examen virtual cronometrado de 90 minutos en ventanas diferidas por plantel y eje con exclusión estricta de reactivos propios.',
                fecha_inicio = '2027-05-05',
                fecha_fin = '2027-05-20',
                orden = 2,
                activo = 1
            WHERE id_convocatoria = 'CONV2027' AND codigo_hito = 'HITO-2027-02'
        ");
        DB::statement("
            UPDATE convocatoria_hito
            SET titulo = 'Fase Intermedia: Revisión Académica y Reactivos Críticos',
                descripcion = 'Dictamen colegiado, publicación oficial de finalistas y análisis de reactivos críticos para retroalimentación académica.',
                fecha_inicio = '2027-05-24',
                fecha_fin = '2027-06-04',
                orden = 3,
                activo = 1
            WHERE id_convocatoria = 'CONV2027' AND codigo_hito = 'HITO-2027-03'
        ");
        DB::statement("
            UPDATE convocatoria_hito
            SET titulo = 'Fase 2: Gran Final Presencial en el ITNN',
                descripcion = 'Etapa presencial en Campus Ruiz, dictamen colegiado de excelencia académica y ceremonia oficial de premiación.',
                fecha_inicio = '2027-06-17',
                fecha_fin = '2027-06-18',
                orden = 4,
                activo = 1
            WHERE id_convocatoria = 'CONV2027' AND codigo_hito = 'HITO-2027-04'
        ");

        // Catálogo de tipos de sección
        DB::statement("
            INSERT IGNORE INTO cat_tipo_seccion_convocatoria (codigo_tipo_seccion, nombre, descripcion, activo) VALUES
            ('CASOS_NO_PREVISTOS', 'Casos No Previstos', 'Disposiciones finales y facultad resolutiva del Comité Académico y Comité Organizador', 1),
            ('RECONOCIMIENTOS', 'Reconocimientos y Vigencia', 'Constancias, diplomas, vigencia institucional y validación oficial con código QR', 1)
        ");

        // Sanitización Regla #15 + unificación de 90 min + enriquecimiento de reglas/participación/evaluación/reconocimientos
        DB::statement("
            UPDATE convocatoria_bloque
            SET contenido_texto = 'Cada Plantel EMS cuenta con ventana horaria dedicada por eje temático dentro del calendario oficial para garantizar conectividad estable y aplicación ordenada en todos los subsistemas.'
            WHERE codigo_bloque = 'BLQ-SEC-05-VENTANAS-01'
        ");

        DB::statement("
            UPDATE convocatoria_bloque
            SET contenido_texto = 'Cada evidencia de procedimiento registra un código de integridad institucional verificable para prevenir colusión; al concluir el examen la sesión se cierra automáticamente en el servidor para garantizar transparencia absoluta.'
            WHERE codigo_bloque = 'BLQ-SEC-11-INTEGRIDAD-01'
        ");

        DB::statement("
            UPDATE convocatoria_bloque
            SET contenido_texto = 'Fase 1: Eliminatoria Local por Plantel en modalidad supervisada (90 minutos cronometrados en servidor, con exclusión estricta de reactivos del plantel de origen); Fase Intermedia: Revisión Académica y Reactivos Críticos; y Fase 2: Gran Final Presencial en el Campus Ruiz del ITNN.'
            WHERE codigo_bloque = 'BLQ-SEC-07-FASES-01'
        ");

        DB::statement("
            UPDATE cat_reglas_lineamientos
            SET titulo = 'Temporizador Inviolable de 90 Minutos',
                descripcion_general = 'El tiempo oficial de resolución de 90 minutos es gestionado y validado en servidor de forma inviolable con cierre y envío automático al expirar.'
            WHERE codigo_regla = 'TIEMPO_EXAMEN_SINCRONIZADO'
        ");

        DB::statement("
            UPDATE convocatoria_bloque
            SET contenido_texto = 'Estudiantes regulares inscritos y vigentes en cualquier subsistema de Educación Media Superior (DGETI, DGETAyCM, CECyTE, COBAEN, CONALEP, Telebachillerato e incorporadas) en Nayarit y la región occidente, con participación estrictamente individual por eje de conocimiento.'
            WHERE codigo_bloque = 'BLQ-SEC-02-POBLACION-01'
        ");

        DB::statement("
            UPDATE convocatoria_bloque
            SET contenido_texto = 'Los reactivos objetivos se califican automáticamente con base en el banco validado por el Comité Académico. Los reactivos abiertos con evidencia procedimental y la Gran Final son dictaminados por doble árbitro externo ciego de planteles distintos; ante discrepancia igual o superior al 20% resuelve un tercer árbitro dirimente.'
            WHERE codigo_bloque = 'BLQ-SEC-08-EVALUACION-01'
        ");

        DB::statement("
            UPDATE convocatoria_bloque
            SET contenido_texto = 'Todos los sustentantes acreditados, docentes asesores y planteles participantes reciben reconocimiento oficial con folio único, registro en Libro Maestro, firma electrónica verificable del Director del ITNN y código QR de validación institucional permanente.'
            WHERE codigo_bloque = 'BLQ-SEC-12-PREMIOS-01'
        ");

        DB::statement("
            UPDATE convocatoria_bloque
            SET contenido_texto = 'Inscripciones institucionales del 01 de febrero al 30 de abril de 2027; Fase 1 Eliminatoria Local del 05 al 20 de mayo de 2027; Fase Intermedia del 24 de mayo al 04 de junio de 2027; y Gran Final Presencial en el ITNN Campus Ruiz del 17 al 18 de junio de 2027.'
            WHERE codigo_bloque = 'BLQ-SEC-15-CRONOGRAMA-01'
        ");

        // Sección 17: Casos No Previstos
        DB::statement("
            INSERT INTO convocatoria_seccion (
                codigo_seccion, id_convocatoria, codigo_tipo_seccion, titulo, orden, activo
            ) VALUES (
                'SEC-17-CASOS-NO-PREVISTOS',
                'CONV2027',
                'CASOS_NO_PREVISTOS',
                '17. Casos No Previstos y Disposiciones Finales',
                17,
                1
            )
            ON DUPLICATE KEY UPDATE
                id_convocatoria = VALUES(id_convocatoria),
                codigo_tipo_seccion = VALUES(codigo_tipo_seccion),
                titulo = VALUES(titulo),
                orden = VALUES(orden),
                activo = 1
        ");

        DB::statement("
            INSERT INTO convocatoria_bloque (
                codigo_bloque, codigo_seccion, codigo_tipo_bloque, subtitulo, contenido_texto, orden, activo
            ) VALUES (
                'BLQ-17-COMITE-RESUELVE',
                'SEC-17-CASOS-NO-PREVISTOS',
                'ALERTA',
                'Resolución Definitiva por el Comité Académico y Comité Organizador',
                'Todo caso no previsto en la presente convocatoria, así como cualquier situación académica, técnica o administrativa extraordinaria que se presente durante el certamen, será resuelto de manera definitiva e inapelable por el Comité Académico y el Comité Organizador del Instituto Tecnológico del Norte de Nayarit (ITNN).',
                1,
                1
            )
            ON DUPLICATE KEY UPDATE
                codigo_seccion = VALUES(codigo_seccion),
                codigo_tipo_bloque = VALUES(codigo_tipo_bloque),
                subtitulo = VALUES(subtitulo),
                contenido_texto = VALUES(contenido_texto),
                orden = VALUES(orden),
                activo = 1
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_convocatoria_bases_completas');
        DB::unprepared("
            CREATE VIEW vw_convocatoria_bases_completas AS
            SELECT
                s.codigo_seccion,
                s.id_convocatoria,
                s.codigo_tipo_seccion,
                ts.nombre AS nombre_tipo_seccion,
                s.titulo AS titulo_seccion,
                s.orden AS orden_seccion,
                s.activo AS seccion_activa,
                b.codigo_bloque,
                b.codigo_tipo_bloque,
                COALESCE(tb.nombre, b.codigo_tipo_bloque) AS nombre_tipo_bloque,
                b.subtitulo,
                b.subtitulo AS titulo_bloque,
                b.contenido_texto,
                b.orden AS orden_bloque,
                b.activo AS bloque_activo
            FROM convocatoria_seccion s
            INNER JOIN cat_tipo_seccion_convocatoria ts ON ts.codigo_tipo_seccion = s.codigo_tipo_seccion
            LEFT JOIN convocatoria_bloque b ON b.codigo_seccion = s.codigo_seccion
            LEFT JOIN cat_tipo_bloque_convocatoria tb ON tb.codigo_tipo_bloque = b.codigo_tipo_bloque
            ORDER BY s.orden ASC, b.orden ASC
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_seccion_convocatoria');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_seccion_convocatoria(
                IN p_codigo_seccion VARCHAR(40),
                IN p_id_convocatoria VARCHAR(36),
                IN p_codigo_tipo_seccion VARCHAR(20),
                IN p_titulo VARCHAR(255),
                IN p_orden INT,
                IN p_codigo_bloque VARCHAR(50),
                IN p_subtitulo VARCHAR(255),
                IN p_contenido_texto TEXT,
                IN p_activo TINYINT
            )
            BEGIN
                DECLARE v_cod_sec VARCHAR(40);
                DECLARE v_id_conv VARCHAR(36);
                DECLARE v_tipo_sec VARCHAR(20);
                DECLARE v_cod_blq VARCHAR(50);
                DECLARE v_orden INT DEFAULT 1;
                DECLARE v_activo TINYINT DEFAULT 1;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET v_cod_sec = UPPER(TRIM(COALESCE(p_codigo_seccion, '')));
                SET v_id_conv = UPPER(TRIM(COALESCE(p_id_convocatoria, '')));
                SET v_tipo_sec = UPPER(TRIM(COALESCE(p_codigo_tipo_seccion, '')));
                SET v_cod_blq = NULLIF(UPPER(TRIM(COALESCE(p_codigo_bloque, ''))), '');
                SET v_orden = COALESCE(p_orden, 1);
                SET v_activo = IF(COALESCE(p_activo, 1) = 0, 0, 1);

                IF v_cod_sec = '' OR TRIM(COALESCE(p_titulo, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El código y título de la sección son obligatorios.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = v_id_conv) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La convocatoria especificada no existe.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_tipo_seccion_convocatoria WHERE codigo_tipo_seccion = v_tipo_sec) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El tipo de sección indicado no existe en el catálogo.';
                END IF;

                START TRANSACTION;

                INSERT INTO convocatoria_seccion (
                    codigo_seccion, id_convocatoria, codigo_tipo_seccion, titulo, orden, activo
                ) VALUES (
                    v_cod_sec, v_id_conv, v_tipo_sec, TRIM(p_titulo), v_orden, v_activo
                )
                ON DUPLICATE KEY UPDATE
                    id_convocatoria = VALUES(id_convocatoria),
                    codigo_tipo_seccion = VALUES(codigo_tipo_seccion),
                    titulo = VALUES(titulo),
                    orden = VALUES(orden),
                    activo = VALUES(activo),
                    updated_at = NOW();

                IF v_cod_blq IS NOT NULL THEN
                    INSERT INTO convocatoria_bloque (
                        codigo_bloque, codigo_seccion, codigo_tipo_bloque, subtitulo, contenido_texto, orden, activo
                    ) VALUES (
                        v_cod_blq,
                        v_cod_sec,
                        'PARRAFO',
                        COALESCE(NULLIF(TRIM(p_subtitulo), ''), TRIM(p_titulo)),
                        COALESCE(p_contenido_texto, ''),
                        1,
                        v_activo
                    )
                    ON DUPLICATE KEY UPDATE
                        codigo_seccion = VALUES(codigo_seccion),
                        subtitulo = COALESCE(NULLIF(TRIM(p_subtitulo), ''), subtitulo),
                        contenido_texto = VALUES(contenido_texto),
                        activo = VALUES(activo),
                        updated_at = NOW();
                END IF;

                COMMIT;

                SELECT *
                FROM vw_convocatoria_bases_completas
                WHERE codigo_seccion = v_cod_sec
                ORDER BY orden_bloque ASC;
            END
        ");

        // Preservar atomicidad sin romper DatabaseTransactions en pruebas automatizadas
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_convocatoria');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_nombre VARCHAR(150),
                IN p_anio SMALLINT,
                IN p_periodo VARCHAR(50),
                IN p_lema VARCHAR(200),
                IN p_objetivo_general TEXT,
                IN p_sede_campus VARCHAR(150),
                IN p_fecha_inicio_inscripcion DATE,
                IN p_fecha_cierre_inscripcion DATE,
                IN p_fecha_evento DATE,
                IN p_permite_registro TINYINT(1),
                IN p_activo TINYINT(1)
            )
            BEGIN
                DECLARE v_activas_otras INT DEFAULT 0;
                DECLARE v_tx_propia TINYINT(1) DEFAULT 0;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    IF v_tx_propia = 1 THEN
                        ROLLBACK;
                    ELSE
                        ROLLBACK TO SAVEPOINT sp_act_conv;
                    END IF;
                    RESIGNAL;
                END;

                IF @@in_transaction = 0 THEN
                    SET v_tx_propia = 1;
                    START TRANSACTION;
                ELSE
                    SAVEPOINT sp_act_conv;
                END IF;

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria FOR UPDATE) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La convocatoria indicada no existe.';
                END IF;

                IF TRIM(COALESCE(p_nombre, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El nombre oficial de la convocatoria es obligatorio.';
                END IF;

                IF p_fecha_cierre_inscripcion < p_fecha_inicio_inscripcion THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La fecha de cierre no puede ser anterior al inicio de inscripciones.';
                END IF;

                IF p_activo = 0 THEN
                    SELECT COUNT(*) INTO v_activas_otras
                    FROM convocatorias
                    WHERE activo = 1 AND codigo_convocatoria <> p_codigo_convocatoria;

                    IF v_activas_otras = 0 THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] No se puede desactivar la única convocatoria vigente sin activar otra.';
                    END IF;
                ELSE
                    UPDATE convocatorias SET activo = 0 WHERE codigo_convocatoria <> p_codigo_convocatoria;
                END IF;

                UPDATE convocatorias
                SET nombre = TRIM(p_nombre),
                    anio = p_anio,
                    periodo = NULLIF(TRIM(COALESCE(p_periodo, '')), ''),
                    lema = COALESCE(NULLIF(TRIM(COALESCE(p_lema, '')), ''), lema),
                    objetivo_general = p_objetivo_general,
                    sede_campus = COALESCE(NULLIF(TRIM(COALESCE(p_sede_campus, '')), ''), sede_campus),
                    fecha_inicio_inscripcion = p_fecha_inicio_inscripcion,
                    fecha_cierre_inscripcion = p_fecha_cierre_inscripcion,
                    fecha_evento = p_fecha_evento,
                    permite_registro = p_permite_registro,
                    activo = p_activo
                WHERE codigo_convocatoria = p_codigo_convocatoria;

                IF v_tx_propia = 1 THEN
                    COMMIT;
                ELSE
                    RELEASE SAVEPOINT sp_act_conv;
                END IF;

                SELECT * FROM vw_convocatorias_catalogo WHERE codigo_convocatoria = p_codigo_convocatoria LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_fase_convocatoria');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_fase_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_codigo_fase VARCHAR(20),
                IN p_nombre VARCHAR(150),
                IN p_modalidad VARCHAR(80),
                IN p_sede VARCHAR(150),
                IN p_descripcion TEXT,
                IN p_regla_clave TEXT,
                IN p_fecha_inicio DATETIME,
                IN p_fecha_fin DATETIME,
                IN p_activa TINYINT(1)
            )
            BEGIN
                DECLARE v_tx_propia TINYINT(1) DEFAULT 0;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    IF v_tx_propia = 1 THEN
                        ROLLBACK;
                    ELSE
                        ROLLBACK TO SAVEPOINT sp_act_fase;
                    END IF;
                    RESIGNAL;
                END;

                IF @@in_transaction = 0 THEN
                    SET v_tx_propia = 1;
                    START TRANSACTION;
                ELSE
                    SAVEPOINT sp_act_fase;
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM fases_convocatoria
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND codigo_fase = p_codigo_fase
                    FOR UPDATE
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La fase indicada no pertenece a la convocatoria seleccionada.';
                END IF;

                IF TRIM(COALESCE(p_nombre, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El nombre de la fase es obligatorio.';
                END IF;

                IF p_fecha_fin < p_fecha_inicio THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La fecha de cierre de la fase no puede ser anterior al inicio.';
                END IF;

                UPDATE fases_convocatoria
                SET nombre = TRIM(p_nombre),
                    modalidad = COALESCE(NULLIF(TRIM(COALESCE(p_modalidad, '')), ''), modalidad),
                    sede = COALESCE(NULLIF(TRIM(COALESCE(p_sede, '')), ''), sede),
                    descripcion = NULLIF(TRIM(COALESCE(p_descripcion, '')), ''),
                    regla_clave = NULLIF(TRIM(COALESCE(p_regla_clave, '')), ''),
                    fecha_inicio = p_fecha_inicio,
                    fecha_fin = p_fecha_fin,
                    activa = p_activa
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND codigo_fase = p_codigo_fase;

                IF v_tx_propia = 1 THEN
                    COMMIT;
                ELSE
                    RELEASE SAVEPOINT sp_act_fase;
                END IF;

                SELECT * FROM vw_fases_convocatoria
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND codigo_fase = p_codigo_fase
                LIMIT 1;
            END
        ");

        // =====================================================================
        // 3. VISTAS DE ESTADO SITUACIONAL PARTICIPANTES-ONLY (REQ #4)
        // =====================================================================
        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_subsistemas_activos');
        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_planteles_activos');

        DB::unprepared("
            CREATE VIEW vw_estado_situacional_planteles_activos AS
            SELECT
                cpp.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                cpp.clave_plantel,
                p.nombre AS nombre_plantel,
                p.nombre_corto,
                p.codigo_subsistema,
                COALESCE(cs.siglas, p.codigo_subsistema) AS siglas_subsistema,
                COALESCE(cs.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
                cpp.codigo_estado,
                COALESCE(cep.nombre, cpp.codigo_estado) AS nombre_estado,
                p.tipo_sostenimiento,
                CASE
                    WHEN cpp.clave_plantel LIKE '18DEMO%' OR cpp.clave_plantel = '18DCT0100F' THEN 1
                    ELSE 0
                END AS es_demo,
                COALESCE(ex.total_examenes_asignados, 0) AS total_examenes_asignados,
                COALESCE(ex.total_examenes_finalizados, 0) AS total_examenes_finalizados,
                COALESCE(ex.promedio_calificacion, 0) AS promedio_calificacion,
                COALESCE(rea.total_reactivos_aportados, 0) AS total_reactivos_aportados,
                COALESCE(rea.total_reactivos_aprobados, 0) AS total_reactivos_aprobados
            FROM convocatoria_planteles_participantes cpp
            INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
            LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
            LEFT JOIN cat_estados_participacion_plantel cep ON cep.codigo_estado = cpp.codigo_estado
            LEFT JOIN vw_estado_situacional_examenes_plantel ex ON ex.clave_plantel = cpp.clave_plantel
            LEFT JOIN vw_estado_situacional_reactivos_plantel rea ON rea.clave_plantel = cpp.clave_plantel
            WHERE c.activo = 1
              AND p.deleted_at IS NULL
              AND p.activo = 1
              AND UPPER(TRIM(cpp.codigo_estado)) IN ('CONF', 'APROBADO', 'ACTIVO')
              AND cpp.clave_plantel NOT LIKE 'TEST%'
              AND cpp.clave_plantel NOT LIKE '18TST%'
              AND cpp.clave_plantel NOT IN ('01DBH0004I', '18DIT0001A', '18DIT0055K', '18DIT0099Z')
              AND UPPER(COALESCE(p.nombre, '')) NOT LIKE '%TEST%'
              AND UPPER(COALESCE(p.nombre, '')) NOT LIKE '%PLANTEL ALUMNO%'
              AND UPPER(COALESCE(p.nombre, '')) NOT LIKE '%PLANTEL DIRECTOR%'
              AND UPPER(COALESCE(p.nombre, '')) NOT LIKE '%OTRO PLANTEL%'
        ");

        DB::unprepared("
            CREATE VIEW vw_estado_situacional_subsistemas_activos AS
            SELECT
                codigo_convocatoria,
                codigo_subsistema,
                siglas_subsistema,
                nombre_subsistema,
                COUNT(DISTINCT clave_plantel) AS total_planteles_activos,
                COALESCE(SUM(total_examenes_asignados), 0) AS total_examenes_asignados,
                COALESCE(SUM(total_examenes_finalizados), 0) AS total_examenes_finalizados,
                COALESCE(ROUND(AVG(NULLIF(promedio_calificacion, 0)), 2), 0) AS promedio_calificacion,
                COALESCE(SUM(total_reactivos_aportados), 0) AS total_reactivos_aportados,
                COALESCE(SUM(total_reactivos_aprobados), 0) AS total_reactivos_aprobados
            FROM vw_estado_situacional_planteles_activos
            WHERE es_demo = 0
            GROUP BY codigo_convocatoria, codigo_subsistema, siglas_subsistema, nombre_subsistema
        ");

        // =====================================================================
        // 4. PLANTILLAS WORD-LIKE + DIRECTOR DINÁMICO (REQ #5, #7)
        // =====================================================================
        $hasDisenoJson = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'plantillas_reconocimientos'
              AND COLUMN_NAME = 'diseno_documento_json'
            LIMIT 1
        ");
        if (! $hasDisenoJson) {
            DB::statement("ALTER TABLE plantillas_reconocimientos ADD COLUMN diseno_documento_json LONGTEXT NULL AFTER url_validacion_base");
        }

        $hasUsarDirVig = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'plantillas_reconocimientos'
              AND COLUMN_NAME = 'usar_director_vigente'
            LIMIT 1
        ");
        if (! $hasUsarDirVig) {
            DB::statement("ALTER TABLE plantillas_reconocimientos ADD COLUMN usar_director_vigente TINYINT(1) NOT NULL DEFAULT 1 AFTER diseno_documento_json");
        }

        DB::statement("
            UPDATE plantillas_reconocimientos
            SET usar_director_vigente = 1
            WHERE codigo_convocatoria = 'CONV2027' AND activo = 1
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_plantillas_reconocimientos_catalogo');
        DB::unprepared("
            CREATE VIEW vw_plantillas_reconocimientos_catalogo AS
            SELECT
                p.codigo_plantilla,
                p.nombre_plantilla,
                p.codigo_tipo_documento,
                td.nombre AS nombre_tipo_documento,
                td.destinatario_tipo,
                p.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                c.anio AS anio_convocatoria,
                c.activo AS convocatoria_activa,
                p.version,
                p.codigo_plantilla_origen,
                p.curp_autor,
                p.ruta_encabezado,
                p.ruta_fondo,
                p.ruta_pie_pagina,
                p.color_texto_principal,
                p.color_texto_acento,
                p.fuente_familia,
                p.orientacion,
                p.texto_introductorio,
                p.texto_motivo,
                p.texto_legal_acreditacion,
                p.nombre_firmante_1,
                p.cargo_firmante_1,
                p.ruta_sello_o_firma_1,
                p.nombre_firmante_2,
                p.cargo_firmante_2,
                p.ruta_sello_o_firma_2,
                p.algoritmo_firma,
                p.incluye_codigo_qr,
                p.url_validacion_base,
                p.activo,
                p.created_at,
                p.updated_at,
                (SELECT COUNT(1) FROM documentos_expedidos de WHERE de.codigo_plantilla = p.codigo_plantilla) AS total_documentos_emitidos,
                p.diseno_documento_json,
                p.usar_director_vigente
            FROM plantillas_reconocimientos p
            INNER JOIN cat_tipos_documento_expedido td ON td.codigo_tipo_documento = p.codigo_tipo_documento
            INNER JOIN convocatorias c ON c.codigo_convocatoria = p.codigo_convocatoria
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_plantilla_documento');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_plantilla_documento(
                IN p_codigo_plantilla VARCHAR(40),
                IN p_nombre_plantilla VARCHAR(150),
                IN p_codigo_tipo_documento VARCHAR(30),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_ruta_encabezado VARCHAR(255),
                IN p_ruta_fondo VARCHAR(255),
                IN p_ruta_pie_pagina VARCHAR(255),
                IN p_color_texto_principal VARCHAR(10),
                IN p_color_texto_acento VARCHAR(10),
                IN p_fuente_familia VARCHAR(50),
                IN p_orientacion VARCHAR(15),
                IN p_texto_introductorio TEXT,
                IN p_texto_motivo TEXT,
                IN p_texto_legal TEXT,
                IN p_nombre_firmante_1 VARCHAR(150),
                IN p_cargo_firmante_1 VARCHAR(150),
                IN p_ruta_firma_1 VARCHAR(255),
                IN p_nombre_firmante_2 VARCHAR(150),
                IN p_cargo_firmante_2 VARCHAR(150),
                IN p_ruta_firma_2 VARCHAR(255),
                IN p_incluye_qr TINYINT(1),
                IN p_url_validacion VARCHAR(255),
                IN p_activar TINYINT(1),
                IN p_curp_autor CHAR(18)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_usos INT DEFAULT 0;
                DECLARE v_version_actual INT DEFAULT 1;
                DECLARE v_origen VARCHAR(40) DEFAULT NULL;
                DECLARE v_root VARCHAR(34);
                DECLARE v_nuevo_codigo VARCHAR(40);
                DECLARE v_next_ver INT DEFAULT 2;
                DECLARE v_codigo_final VARCHAR(40);
                DECLARE v_accion VARCHAR(20) DEFAULT 'CREADA';
                DECLARE v_diseno_json LONGTEXT DEFAULT NULL;
                DECLARE v_usar_dir_vig TINYINT(1) DEFAULT 1;

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La convocatoria especificada para la plantilla no existe.';
                END IF;
                IF NOT EXISTS (SELECT 1 FROM cat_tipos_documento_expedido WHERE codigo_tipo_documento = p_codigo_tipo_documento) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de documento indicado no existe en catálogo.';
                END IF;

                SELECT COUNT(*), COALESCE(MAX(version), 1), MAX(codigo_plantilla_origen)
                INTO v_existe, v_version_actual, v_origen
                FROM plantillas_reconocimientos
                WHERE codigo_plantilla = p_codigo_plantilla;

                IF v_existe > 0 THEN
                    SELECT diseno_documento_json, COALESCE(usar_director_vigente, 1)
                    INTO v_diseno_json, v_usar_dir_vig
                    FROM plantillas_reconocimientos
                    WHERE codigo_plantilla = p_codigo_plantilla
                    LIMIT 1;

                    SELECT COUNT(*) INTO v_usos
                    FROM documentos_expedidos
                    WHERE codigo_plantilla = p_codigo_plantilla;

                    IF v_usos > 0 THEN
                        UPDATE plantillas_reconocimientos
                        SET activo = 0, updated_at = NOW()
                        WHERE codigo_plantilla = p_codigo_plantilla;

                        SET v_root = LEFT(REGEXP_REPLACE(COALESCE(v_origen, p_codigo_plantilla), '-V[0-9]+$', ''), 33);
                        SELECT COALESCE(MAX(version), v_version_actual) + 1 INTO v_next_ver
                        FROM plantillas_reconocimientos
                        WHERE codigo_plantilla_origen = COALESCE(v_origen, p_codigo_plantilla)
                           OR codigo_plantilla = COALESCE(v_origen, p_codigo_plantilla);

                        SET v_nuevo_codigo = CONCAT(v_root, '-V', v_next_ver);
                        WHILE EXISTS (SELECT 1 FROM plantillas_reconocimientos WHERE codigo_plantilla = v_nuevo_codigo) DO
                            SET v_next_ver = v_next_ver + 1;
                            SET v_nuevo_codigo = CONCAT(v_root, '-V', v_next_ver);
                        END WHILE;

                        IF p_activar = 1 THEN
                            UPDATE plantillas_reconocimientos
                            SET activo = 0, updated_at = NOW()
                            WHERE codigo_convocatoria = p_codigo_convocatoria
                              AND codigo_tipo_documento = p_codigo_tipo_documento;
                        END IF;

                        INSERT INTO plantillas_reconocimientos (
                            codigo_plantilla, nombre_plantilla, codigo_tipo_documento, codigo_convocatoria,
                            version, codigo_plantilla_origen, curp_autor,
                            ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                            color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                            texto_introductorio, texto_motivo, texto_legal_acreditacion,
                            nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                            nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                            algoritmo_firma, incluye_codigo_qr, url_validacion_base,
                            diseno_documento_json, usar_director_vigente,
                            activo, created_at, updated_at
                        ) VALUES (
                            v_nuevo_codigo, p_nombre_plantilla, p_codigo_tipo_documento, p_codigo_convocatoria,
                            v_next_ver, COALESCE(v_origen, p_codigo_plantilla), p_curp_autor,
                            p_ruta_encabezado, p_ruta_fondo, p_ruta_pie_pagina,
                            COALESCE(NULLIF(p_color_texto_principal, ''), '#1b396a'),
                            COALESCE(NULLIF(p_color_texto_acento, ''), '#bc955c'),
                            COALESCE(NULLIF(p_fuente_familia, ''), 'Inter, sans-serif'),
                            COALESCE(NULLIF(p_orientacion, ''), 'HORIZONTAL'),
                            p_texto_introductorio, p_texto_motivo, p_texto_legal,
                            p_nombre_firmante_1, p_cargo_firmante_1, p_ruta_firma_1,
                            p_nombre_firmante_2, p_cargo_firmante_2, p_ruta_firma_2,
                            'SHA256withRSA', p_incluye_qr, COALESCE(NULLIF(p_url_validacion, ''), '/verificar-documento'),
                            v_diseno_json, v_usar_dir_vig,
                            p_activar, NOW(), NOW()
                        );
                        SET v_codigo_final = v_nuevo_codigo;
                        SET v_accion = 'VERSIONADA';
                    ELSE
                        IF p_activar = 1 THEN
                            UPDATE plantillas_reconocimientos
                            SET activo = 0, updated_at = NOW()
                            WHERE codigo_convocatoria = p_codigo_convocatoria
                              AND codigo_tipo_documento = p_codigo_tipo_documento
                              AND codigo_plantilla <> p_codigo_plantilla;
                        END IF;

                        UPDATE plantillas_reconocimientos
                        SET
                            nombre_plantilla = p_nombre_plantilla,
                            codigo_tipo_documento = p_codigo_tipo_documento,
                            codigo_convocatoria = p_codigo_convocatoria,
                            ruta_encabezado = COALESCE(NULLIF(TRIM(p_ruta_encabezado), ''), ruta_encabezado),
                            ruta_fondo = COALESCE(NULLIF(TRIM(p_ruta_fondo), ''), ruta_fondo),
                            ruta_pie_pagina = COALESCE(NULLIF(TRIM(p_ruta_pie_pagina), ''), ruta_pie_pagina),
                            color_texto_principal = COALESCE(NULLIF(p_color_texto_principal, ''), color_texto_principal),
                            color_texto_acento = COALESCE(NULLIF(p_color_texto_acento, ''), color_texto_acento),
                            fuente_familia = COALESCE(NULLIF(p_fuente_familia, ''), fuente_familia),
                            orientacion = COALESCE(NULLIF(p_orientacion, ''), orientacion),
                            texto_introductorio = p_texto_introductorio,
                            texto_motivo = p_texto_motivo,
                            texto_legal_acreditacion = p_texto_legal,
                            nombre_firmante_1 = p_nombre_firmante_1,
                            cargo_firmante_1 = p_cargo_firmante_1,
                            ruta_sello_o_firma_1 = COALESCE(NULLIF(TRIM(p_ruta_firma_1), ''), ruta_sello_o_firma_1),
                            nombre_firmante_2 = p_nombre_firmante_2,
                            cargo_firmante_2 = p_cargo_firmante_2,
                            ruta_sello_o_firma_2 = COALESCE(NULLIF(TRIM(p_ruta_firma_2), ''), ruta_sello_o_firma_2),
                            incluye_codigo_qr = p_incluye_qr,
                            url_validacion_base = COALESCE(NULLIF(p_url_validacion, ''), url_validacion_base),
                            activo = p_activar,
                            updated_at = NOW()
                        WHERE codigo_plantilla = p_codigo_plantilla;

                        SET v_codigo_final = p_codigo_plantilla;
                        SET v_accion = 'ACTUALIZADA';
                    END IF;
                ELSE
                    IF p_activar = 1 THEN
                        UPDATE plantillas_reconocimientos
                        SET activo = 0, updated_at = NOW()
                        WHERE codigo_convocatoria = p_codigo_convocatoria
                          AND codigo_tipo_documento = p_codigo_tipo_documento;
                    END IF;

                    INSERT INTO plantillas_reconocimientos (
                        codigo_plantilla, nombre_plantilla, codigo_tipo_documento, codigo_convocatoria,
                        version, codigo_plantilla_origen, curp_autor,
                        ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                        color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                        texto_introductorio, texto_motivo, texto_legal_acreditacion,
                        nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                        nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                        algoritmo_firma, incluye_codigo_qr, url_validacion_base,
                        diseno_documento_json, usar_director_vigente,
                        activo, created_at, updated_at
                    ) VALUES (
                        p_codigo_plantilla, p_nombre_plantilla, p_codigo_tipo_documento, p_codigo_convocatoria,
                        1, p_codigo_plantilla, p_curp_autor,
                        p_ruta_encabezado, p_ruta_fondo, p_ruta_pie_pagina,
                        COALESCE(NULLIF(p_color_texto_principal, ''), '#1b396a'),
                        COALESCE(NULLIF(p_color_texto_acento, ''), '#bc955c'),
                        COALESCE(NULLIF(p_fuente_familia, ''), 'Inter, sans-serif'),
                        COALESCE(NULLIF(p_orientacion, ''), 'HORIZONTAL'),
                        p_texto_introductorio, p_texto_motivo, p_texto_legal,
                        p_nombre_firmante_1, p_cargo_firmante_1, p_ruta_firma_1,
                        p_nombre_firmante_2, p_cargo_firmante_2, p_ruta_firma_2,
                        'SHA256withRSA', p_incluye_qr, COALESCE(NULLIF(p_url_validacion, ''), '/verificar-documento'),
                        NULL, 1,
                        p_activar, NOW(), NOW()
                    );
                    SET v_codigo_final = p_codigo_plantilla;
                END IF;

                SELECT v_codigo_final AS codigo_plantilla, v_accion AS accion;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_diseno_documento_plantilla');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_diseno_documento_plantilla(
                IN p_codigo_plantilla VARCHAR(40),
                IN p_diseno_documento_json LONGTEXT,
                IN p_usar_director_vigente TINYINT
            )
            BEGIN
                DECLARE v_usos INT DEFAULT 0;

                IF NOT EXISTS (SELECT 1 FROM plantillas_reconocimientos WHERE codigo_plantilla = p_codigo_plantilla) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La plantilla documental especificada no existe.';
                END IF;

                SELECT COUNT(*) INTO v_usos
                FROM documentos_expedidos
                WHERE codigo_plantilla = p_codigo_plantilla;

                IF v_usos > 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] La plantilla ya cuenta con documentos expedidos y es inmutable; debe versionarse antes de modificar su diseño.';
                END IF;

                UPDATE plantillas_reconocimientos
                SET diseno_documento_json = NULLIF(TRIM(p_diseno_documento_json), ''),
                    usar_director_vigente = IF(COALESCE(p_usar_director_vigente, 1) = 0, 0, 1),
                    updated_at = NOW()
                WHERE codigo_plantilla = p_codigo_plantilla;

                SELECT *
                FROM vw_plantillas_reconocimientos_catalogo
                WHERE codigo_plantilla = p_codigo_plantilla
                LIMIT 1;
            END
        ");

        // =====================================================================
        // 5. DIRECTOR ITNN: PERFIL PERSONAL COMPLETO Y CACHE-SAFE SAVE (REQS #7, #8)
        // =====================================================================
        DB::unprepared('DROP VIEW IF EXISTS vw_historial_directores_itnn');
        DB::unprepared("
            CREATE VIEW vw_historial_directores_itnn AS
            SELECT
                h.clave_plantel,
                h.curp_director,
                h.fecha_inicio,
                h.fecha_fin,
                COALESCE(
                    NULLIF(TRIM(h.nombre_director), ''),
                    NULLIF(TRIM(CONCAT_WS(' ', per.nombre, per.primer_apellido, per.segundo_apellido)), '')
                ) AS nombre_director,
                h.cargo_director,
                h.correo_institucional,
                h.oficio_designacion,
                h.ruta_firma_director,
                h.ruta_fotografia_director,
                h.cve_estatus_cargo,
                COALESCE(ecd.nombre_estatus, h.cve_estatus_cargo) AS estatus_cargo_descripcion,
                h.vigente,
                h.created_at,
                (
                    SELECT ufa.hash_sha256_firma
                    FROM usuario_firma_autografa ufa
                    WHERE ufa.curp = h.curp_director
                    ORDER BY ufa.activo DESC, ufa.fecha_registro DESC
                    LIMIT 1
                ) AS hash_sha256_firma,
                per.nombre AS nombre_pila,
                per.primer_apellido,
                per.segundo_apellido,
                per.codigo_genero,
                per.fecha_nacimiento,
                per.telefono AS telefono_personal,
                per.correo_electronico AS correo_personal,
                per.codigo_postal,
                per.id_asentamiento,
                asen.nombre_asentamiento,
                mun.id_municipio,
                mun.nombre_municipio,
                est.id_estado,
                est.nombre_estado AS nombre_entidad,
                per.calle,
                per.numero_exterior,
                per.numero_interior
            FROM historial_directores_itnn h
            LEFT JOIN personas per ON per.curp = h.curp_director
            LEFT JOIN cat_estatus_cargo_director ecd ON ecd.cve_estatus_cargo = h.cve_estatus_cargo
            LEFT JOIN asentamientos asen ON asen.codigo_postal = per.codigo_postal AND asen.id_asentamiento = per.id_asentamiento
            LEFT JOIN cat_municipios mun ON mun.id_municipio = asen.id_municipio
            LEFT JOIN cat_estados est ON est.id_estado = mun.id_estado
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_firmas_autografas_vigentes');
        DB::unprepared("
            CREATE VIEW vw_firmas_autografas_vigentes AS
            SELECT
                ufa.codigo_firma,
                ufa.curp,
                CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_firmante,
                COALESCE(
                    (
                        SELECT h.cargo_director
                        FROM historial_directores_itnn h
                        WHERE h.curp_director = ufa.curp AND h.vigente = 'S'
                        ORDER BY h.fecha_inicio DESC
                        LIMIT 1
                    ),
                    (
                        SELECT cfa.cargo_oficial
                        FROM cat_firmante_autorizado cfa
                        WHERE cfa.curp = ufa.curp AND cfa.activo = 1
                        ORDER BY cfa.vigente_desde DESC
                        LIMIT 1
                    )
                ) AS cargo_oficial,
                (
                    SELECT cfa.institucion
                    FROM cat_firmante_autorizado cfa
                    WHERE cfa.curp = ufa.curp AND cfa.activo = 1
                    ORDER BY cfa.vigente_desde DESC
                    LIMIT 1
                ) AS institucion,
                ufa.ruta_imagen_firma,
                ufa.hash_sha256_firma,
                ufa.fecha_registro,
                ufa.activo
            FROM usuario_firma_autografa ufa
            INNER JOIN personas p ON p.curp = ufa.curp
            WHERE ufa.activo = 1
            ORDER BY
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM historial_directores_itnn h2
                        WHERE h2.curp_director = ufa.curp AND h2.vigente = 'S'
                    ) THEN 0
                    ELSE 1
                END ASC,
                ufa.fecha_registro DESC
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_director_itnn_historico');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_director_itnn_historico(
                IN p_clave_plantel CHAR(10),
                IN p_curp_director CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_cargo VARCHAR(150),
                IN p_correo VARCHAR(120),
                IN p_fecha_inicio DATE,
                IN p_oficio VARCHAR(100),
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_ruta_firma VARCHAR(255)
            )
            BEGIN
                DECLARE v_nombre_completo VARCHAR(150);
                DECLARE v_fecha DATE;
                DECLARE v_firma VARCHAR(255);
                DECLARE v_estatus VARCHAR(20);
                DECLARE v_vigente CHAR(1);

                SET v_fecha = COALESCE(p_fecha_inicio, CURDATE());
                SET v_nombre_completo = TRIM(CONCAT_WS(' ', TRIM(p_nombre), TRIM(p_primer_apellido), NULLIF(TRIM(p_segundo_apellido), '')));
                SET v_estatus = UPPER(COALESCE(NULLIF(TRIM(p_cve_estatus_cargo), ''), 'ACTIVO'));
                SET v_vigente = IF(v_estatus = 'ACTIVO', 'S', NULL);

                IF NOT EXISTS (SELECT 1 FROM cat_estatus_cargo_director WHERE cve_estatus_cargo = v_estatus) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El estatus del cargo proporcionado no existe en cat_estatus_cargo_director.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_director) THEN
                    INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico, fecha_registro)
                    VALUES (p_curp_director, TRIM(p_nombre), TRIM(p_primer_apellido), NULLIF(TRIM(p_segundo_apellido), ''), p_correo, NOW());
                ELSE
                    UPDATE personas
                    SET nombre = COALESCE(NULLIF(TRIM(p_nombre), ''), nombre),
                        primer_apellido = COALESCE(NULLIF(TRIM(p_primer_apellido), ''), primer_apellido),
                        segundo_apellido = COALESCE(NULLIF(TRIM(p_segundo_apellido), ''), segundo_apellido),
                        correo_electronico = COALESCE(NULLIF(TRIM(p_correo), ''), correo_electronico)
                    WHERE curp = p_curp_director;
                END IF;

                INSERT INTO directores (curp, correo_institucional)
                VALUES (p_curp_director, p_correo)
                ON DUPLICATE KEY UPDATE
                    correo_institucional = COALESCE(NULLIF(TRIM(p_correo), ''), correo_institucional);

                SET v_firma = COALESCE(
                    NULLIF(TRIM(p_ruta_firma), ''),
                    (SELECT ruta_firma_director FROM historial_directores_itnn WHERE clave_plantel = p_clave_plantel AND curp_director = p_curp_director ORDER BY fecha_inicio DESC LIMIT 1),
                    (SELECT ruta_firma_director FROM historial_directores_itnn WHERE clave_plantel = p_clave_plantel AND vigente = 'S' LIMIT 1),
                    'images/firmas/firma_director_itnn.png'
                );

                IF v_estatus = 'ACTIVO' THEN
                    UPDATE historial_directores_itnn
                    SET vigente = NULL,
                        fecha_fin = COALESCE(fecha_fin, v_fecha),
                        cve_estatus_cargo = 'INACTIVO'
                    WHERE clave_plantel = p_clave_plantel
                      AND vigente = 'S'
                      AND (curp_director <> p_curp_director OR fecha_inicio <> v_fecha);

                    UPDATE usuario_firma_autografa ufa
                    INNER JOIN historial_directores_itnn h ON h.curp_director = ufa.curp
                    SET ufa.activo = 0
                    WHERE h.clave_plantel = p_clave_plantel
                      AND ufa.curp <> p_curp_director;

                    UPDATE cat_firmante_autorizado cfa
                    INNER JOIN historial_directores_itnn h ON h.curp_director = cfa.curp
                    SET cfa.activo = 0,
                        cfa.vigente_hasta = COALESCE(cfa.vigente_hasta, v_fecha)
                    WHERE h.clave_plantel = p_clave_plantel
                      AND cfa.curp <> p_curp_director;

                    INSERT INTO cat_firmante_autorizado (
                        codigo_firmante, curp, cargo_oficial, institucion, vigente_desde, vigente_hasta, activo
                    ) VALUES (
                        LEFT(CONCAT('FAUT-', p_curp_director), 30),
                        p_curp_director,
                        p_cargo,
                        'Instituto Tecnológico del Norte de Nayarit',
                        v_fecha,
                        NULL,
                        1
                    )
                    ON DUPLICATE KEY UPDATE
                        cargo_oficial = VALUES(cargo_oficial),
                        vigente_hasta = NULL,
                        activo = 1;
                END IF;

                INSERT INTO historial_directores_itnn (
                    clave_plantel, curp_director, fecha_inicio, fecha_fin,
                    nombre_director, cargo_director, correo_institucional,
                    oficio_designacion, ruta_firma_director, cve_estatus_cargo, vigente, created_at
                ) VALUES (
                    p_clave_plantel, p_curp_director, v_fecha, IF(v_estatus = 'ACTIVO', NULL, v_fecha),
                    v_nombre_completo, p_cargo, p_correo,
                    NULLIF(TRIM(p_oficio), ''), v_firma, v_estatus, v_vigente, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    nombre_director = VALUES(nombre_director),
                    cargo_director = VALUES(cargo_director),
                    correo_institucional = VALUES(correo_institucional),
                    oficio_designacion = COALESCE(VALUES(oficio_designacion), oficio_designacion),
                    ruta_firma_director = COALESCE(VALUES(ruta_firma_director), ruta_firma_director),
                    cve_estatus_cargo = VALUES(cve_estatus_cargo),
                    vigente = VALUES(vigente),
                    fecha_fin = VALUES(fecha_fin);

                UPDATE perfil_institucional_itnn
                SET updated_at = NOW()
                WHERE clave_plantel = p_clave_plantel;

                SELECT * FROM vw_historial_directores_itnn
                WHERE clave_plantel = p_clave_plantel
                  AND curp_director = p_curp_director
                  AND fecha_inicio = v_fecha
                LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_director_itnn_historico');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_director_itnn_historico(
                IN p_clave_plantel CHAR(10),
                IN p_curp_director CHAR(18),
                IN p_fecha_inicio DATE,
                IN p_nombre_director VARCHAR(150),
                IN p_cargo VARCHAR(150),
                IN p_correo VARCHAR(120),
                IN p_oficio VARCHAR(100),
                IN p_fecha_fin DATE,
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_vigente CHAR(1),
                IN p_ruta_firma VARCHAR(255)
            )
            BEGIN
                DECLARE v_estatus VARCHAR(20);
                DECLARE v_vigente CHAR(1);

                SET v_estatus = UPPER(TRIM(COALESCE(p_cve_estatus_cargo, '')));
                SET v_vigente = IF(v_estatus = 'ACTIVO', 'S', NULL);

                IF NOT EXISTS (
                    SELECT 1 FROM historial_directores_itnn
                    WHERE clave_plantel = p_clave_plantel
                      AND curp_director = p_curp_director
                      AND fecha_inicio = p_fecha_inicio
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El registro histórico del director solicitado no existe.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_estatus_cargo_director WHERE cve_estatus_cargo = v_estatus) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El estatus del cargo indicado no es válido en el catálogo.';
                END IF;

                IF v_vigente = 'S' THEN
                    UPDATE historial_directores_itnn
                    SET vigente = NULL,
                        cve_estatus_cargo = 'INACTIVO',
                        fecha_fin = COALESCE(fecha_fin, CURDATE())
                    WHERE clave_plantel = p_clave_plantel
                      AND vigente = 'S'
                      AND NOT (curp_director = p_curp_director AND fecha_inicio = p_fecha_inicio);

                    UPDATE usuario_firma_autografa ufa
                    INNER JOIN historial_directores_itnn h ON h.curp_director = ufa.curp
                    SET ufa.activo = 0
                    WHERE h.clave_plantel = p_clave_plantel
                      AND ufa.curp <> p_curp_director;

                    UPDATE cat_firmante_autorizado cfa
                    INNER JOIN historial_directores_itnn h ON h.curp_director = cfa.curp
                    SET cfa.activo = 0,
                        cfa.vigente_hasta = COALESCE(cfa.vigente_hasta, CURDATE())
                    WHERE h.clave_plantel = p_clave_plantel
                      AND cfa.curp <> p_curp_director;
                END IF;

                UPDATE historial_directores_itnn
                SET nombre_director = COALESCE(NULLIF(TRIM(p_nombre_director), ''), nombre_director),
                    cargo_director = COALESCE(NULLIF(TRIM(p_cargo), ''), cargo_director),
                    correo_institucional = COALESCE(NULLIF(TRIM(p_correo), ''), correo_institucional),
                    oficio_designacion = NULLIF(TRIM(COALESCE(p_oficio, '')), ''),
                    fecha_fin = CASE WHEN v_vigente = 'S' THEN NULL ELSE COALESCE(p_fecha_fin, fecha_fin, CURDATE()) END,
                    cve_estatus_cargo = v_estatus,
                    vigente = v_vigente,
                    ruta_firma_director = COALESCE(NULLIF(TRIM(p_ruta_firma), ''), ruta_firma_director)
                WHERE clave_plantel = p_clave_plantel
                  AND curp_director = p_curp_director
                  AND fecha_inicio = p_fecha_inicio;

                INSERT INTO directores (curp, correo_institucional)
                VALUES (p_curp_director, NULLIF(TRIM(p_correo), ''))
                ON DUPLICATE KEY UPDATE
                    correo_institucional = COALESCE(NULLIF(TRIM(p_correo), ''), correo_institucional);

                UPDATE personas
                SET correo_electronico = COALESCE(NULLIF(TRIM(p_correo), ''), correo_electronico)
                WHERE curp = p_curp_director;

                IF v_vigente = 'S' THEN
                    INSERT INTO cat_firmante_autorizado (
                        codigo_firmante, curp, cargo_oficial, institucion, vigente_desde, vigente_hasta, activo
                    ) VALUES (
                        LEFT(CONCAT('FAUT-', p_curp_director), 30),
                        p_curp_director,
                        COALESCE(NULLIF(TRIM(p_cargo), ''), 'Director General del ITNN'),
                        'Instituto Tecnológico del Norte de Nayarit',
                        p_fecha_inicio,
                        NULL,
                        1
                    )
                    ON DUPLICATE KEY UPDATE
                        cargo_oficial = COALESCE(NULLIF(TRIM(p_cargo), ''), cargo_oficial),
                        vigente_hasta = NULL,
                        activo = 1;
                ELSE
                    IF NOT EXISTS (
                        SELECT 1 FROM historial_directores_itnn
                        WHERE clave_plantel = p_clave_plantel
                          AND curp_director = p_curp_director
                          AND vigente = 'S'
                    ) THEN
                        UPDATE usuario_firma_autografa
                        SET activo = 0
                        WHERE curp = p_curp_director;

                        UPDATE cat_firmante_autorizado
                        SET activo = 0,
                            vigente_hasta = COALESCE(p_fecha_fin, CURDATE())
                        WHERE curp = p_curp_director;
                    END IF;
                END IF;

                UPDATE perfil_institucional_itnn
                SET updated_at = NOW()
                WHERE clave_plantel = p_clave_plantel;

                SELECT * FROM vw_historial_directores_itnn
                WHERE clave_plantel = p_clave_plantel
                  AND curp_director = p_curp_director
                  AND fecha_inicio = p_fecha_inicio
                LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_perfil_institucional');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_perfil_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_nombre_oficial VARCHAR(200),
                IN p_nombre_corto VARCHAR(50),
                IN p_subsistema VARCHAR(100),
                IN p_tipo_institucion VARCHAR(80),
                IN p_lema VARCHAR(255),
                IN p_eslogan_campana VARCHAR(150),
                IN p_rfc_institucional VARCHAR(15),
                IN p_clave_institucional VARCHAR(30),
                IN p_descripcion VARCHAR(500),
                IN p_sitio_web VARCHAR(255),
                IN p_correo_institucional VARCHAR(120),
                IN p_telefono_principal VARCHAR(20),
                IN p_extension_telefonica VARCHAR(10),
                IN p_telefono_secundario VARCHAR(20),
                IN p_telefono_soporte VARCHAR(20),
                IN p_correo_soporte VARCHAR(120),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20),
                IN p_colonia_comunidad VARCHAR(120),
                IN p_municipio VARCHAR(80),
                IN p_estado VARCHAR(80),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(5),
                IN p_referencia_direccion VARCHAR(255),
                IN p_latitud DECIMAL(10, 7),
                IN p_longitud DECIMAL(10, 7),
                IN p_ruta_logo_principal VARCHAR(255),
                IN p_ruta_isotipo VARCHAR(255),
                IN p_ruta_logo_secundario VARCHAR(255),
                IN p_ruta_banner_portada VARCHAR(255),
                IN p_ruta_favicon VARCHAR(255),
                IN p_director_nombre VARCHAR(150),
                IN p_director_cargo VARCHAR(150),
                IN p_director_correo VARCHAR(120),
                IN p_director_telefono VARCHAR(20),
                IN p_director_extension VARCHAR(10),
                IN p_director_fecha_inicio DATE,
                IN p_director_fecha_fin DATE,
                IN p_director_ruta_fotografia VARCHAR(255),
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_red_facebook VARCHAR(255),
                IN p_red_twitter_x VARCHAR(255),
                IN p_red_instagram VARCHAR(255),
                IN p_red_youtube VARCHAR(255),
                IN p_red_tiktok VARCHAR(255),
                IN p_red_otros VARCHAR(255),
                IN p_cve_estatus_perfil VARCHAR(20),
                IN p_curp_operador CHAR(18)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_cp VARCHAR(5);
                DECLARE v_asenta VARCHAR(5);
                DECLARE v_curp_dir CHAR(18);
                DECLARE v_fecha_dir DATE;
                DECLARE v_estatus_cargo VARCHAR(20);
                DECLARE v_tiene_dir_vigente INT DEFAULT 0;

                SET v_cp = COALESCE(NULLIF(TRIM(p_codigo_postal), ''), '63400');
                SET v_asenta = COALESCE(NULLIF(TRIM(p_id_asentamiento), ''), '01XIV');

                IF NOT EXISTS (SELECT 1 FROM asentamientos WHERE codigo_postal = v_cp AND id_asentamiento = v_asenta) THEN
                    SELECT id_asentamiento INTO v_asenta
                    FROM asentamientos
                    WHERE codigo_postal = v_cp
                    LIMIT 1;
                    IF v_asenta IS NULL THEN
                        SET v_cp = '63400';
                        SET v_asenta = '01XIV';
                    END IF;
                END IF;

                SELECT COUNT(*) INTO v_existe
                FROM perfil_institucional_itnn
                WHERE clave_plantel = p_clave_plantel;

                IF v_existe > 0 THEN
                    UPDATE perfil_institucional_itnn SET
                        nombre_oficial           = p_nombre_oficial,
                        nombre_corto             = p_nombre_corto,
                        subsistema               = p_subsistema,
                        tipo_institucion         = p_tipo_institucion,
                        lema                     = p_lema,
                        eslogan_campana          = p_eslogan_campana,
                        rfc_institucional        = p_rfc_institucional,
                        clave_institucional      = p_clave_institucional,
                        descripcion              = p_descripcion,
                        sitio_web                = p_sitio_web,
                        correo_institucional     = p_correo_institucional,
                        correo_soporte           = p_correo_soporte,
                        calle                    = p_calle,
                        numero_exterior          = p_numero_exterior,
                        numero_interior          = p_numero_interior,
                        codigo_postal            = v_cp,
                        id_asentamiento          = v_asenta,
                        referencia_direccion     = p_referencia_direccion,
                        latitud                  = p_latitud,
                        longitud                 = p_longitud,
                        cve_estatus_perfil       = COALESCE(NULLIF(TRIM(p_cve_estatus_perfil), ''), 'ACTIVO'),
                        updated_at               = NOW()
                    WHERE clave_plantel = p_clave_plantel;
                ELSE
                    INSERT INTO perfil_institucional_itnn (
                        clave_plantel, nombre_oficial, nombre_corto, subsistema, tipo_institucion,
                        lema, eslogan_campana, rfc_institucional, clave_institucional, descripcion,
                        sitio_web, correo_institucional, correo_soporte, calle, numero_exterior,
                        numero_interior, codigo_postal, id_asentamiento, referencia_direccion,
                        latitud, longitud, cve_estatus_perfil, created_at, updated_at
                    ) VALUES (
                        p_clave_plantel, p_nombre_oficial, p_nombre_corto, p_subsistema, p_tipo_institucion,
                        p_lema, p_eslogan_campana, p_rfc_institucional, p_clave_institucional, p_descripcion,
                        p_sitio_web, p_correo_institucional, p_correo_soporte, p_calle, p_numero_exterior,
                        p_numero_interior, v_cp, v_asenta, p_referencia_direccion,
                        p_latitud, p_longitud, COALESCE(NULLIF(TRIM(p_cve_estatus_perfil), ''), 'ACTIVO'),
                        NOW(), NOW()
                    );
                END IF;

                -- No sobrescribir historial_directores_itnn cuando ya existe un director vigente = 'S'
                SELECT COUNT(*) INTO v_tiene_dir_vigente
                FROM historial_directores_itnn
                WHERE clave_plantel = p_clave_plantel AND vigente = 'S';

                IF v_tiene_dir_vigente = 0 THEN
                    SET v_estatus_cargo = COALESCE(NULLIF(TRIM(p_cve_estatus_cargo), ''), 'ACTIVO');
                    IF NOT EXISTS (SELECT 1 FROM cat_estatus_cargo_director WHERE cve_estatus_cargo = v_estatus_cargo) THEN
                        SET v_estatus_cargo = 'ACTIVO';
                    END IF;

                    SELECT curp_director, fecha_inicio INTO v_curp_dir, v_fecha_dir
                    FROM historial_directores_itnn
                    WHERE clave_plantel = p_clave_plantel
                    ORDER BY fecha_inicio DESC
                    LIMIT 1;

                    IF v_curp_dir IS NOT NULL THEN
                        UPDATE historial_directores_itnn
                        SET nombre_director          = COALESCE(NULLIF(TRIM(p_director_nombre), ''), nombre_director),
                            cargo_director           = COALESCE(NULLIF(TRIM(p_director_cargo), ''), cargo_director),
                            correo_institucional     = COALESCE(NULLIF(TRIM(p_director_correo), ''), correo_institucional),
                            fecha_fin                = p_director_fecha_fin,
                            ruta_fotografia_director = COALESCE(p_director_ruta_fotografia, ruta_fotografia_director),
                            cve_estatus_cargo        = v_estatus_cargo,
                            vigente                  = IF(v_estatus_cargo = 'ACTIVO', 'S', NULL)
                        WHERE clave_plantel = p_clave_plantel
                          AND curp_director = v_curp_dir
                          AND fecha_inicio = v_fecha_dir;
                    ELSE
                        SET v_curp_dir = COALESCE(
                            (SELECT curp FROM personas WHERE curp = 'DITN010101HNNDIR01' LIMIT 1),
                            (SELECT curp FROM personas LIMIT 1)
                        );
                        IF v_curp_dir IS NOT NULL THEN
                            INSERT INTO historial_directores_itnn (
                                clave_plantel, curp_director, fecha_inicio, fecha_fin,
                                nombre_director, cargo_director, correo_institucional,
                                ruta_firma_director, ruta_fotografia_director, cve_estatus_cargo, vigente, created_at
                            ) VALUES (
                                p_clave_plantel, v_curp_dir, COALESCE(p_director_fecha_inicio, CURDATE()), p_director_fecha_fin,
                                COALESCE(NULLIF(TRIM(p_director_nombre), ''), 'M.C. José de Jesús Huerta Sandoval'),
                                COALESCE(NULLIF(TRIM(p_director_cargo), ''), 'Director del Instituto Tecnológico del Norte de Nayarit'),
                                COALESCE(NULLIF(TRIM(p_director_correo), ''), p_correo_institucional),
                                'images/firmas/firma_director_itnn.png',
                                p_director_ruta_fotografia,
                                v_estatus_cargo, IF(v_estatus_cargo = 'ACTIVO', 'S', NULL), NOW()
                            );
                        END IF;
                    END IF;
                END IF;

                IF p_curp_operador IS NOT NULL AND EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_operador) THEN
                    IF NOT EXISTS (SELECT 1 FROM perfil_institucional_actores WHERE clave_plantel = p_clave_plantel AND cve_rol_actor = 'CREADOR') THEN
                        INSERT INTO perfil_institucional_actores (clave_plantel, cve_rol_actor, curp_actor, fecha_evento)
                        VALUES (p_clave_plantel, 'CREADOR', p_curp_operador, NOW());
                    END IF;

                    INSERT INTO perfil_institucional_actores (clave_plantel, cve_rol_actor, curp_actor, fecha_evento)
                    VALUES (p_clave_plantel, 'ACTUALIZADOR', p_curp_operador, NOW())
                    ON DUPLICATE KEY UPDATE curp_actor = VALUES(curp_actor), fecha_evento = NOW();
                END IF;

                IF p_telefono_principal IS NOT NULL AND TRIM(p_telefono_principal) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_PRINCIPAL';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_PRINCIPAL', TRIM(p_telefono_principal), p_extension_telefonica, 1, NOW());
                END IF;

                IF p_telefono_secundario IS NOT NULL AND TRIM(p_telefono_secundario) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_SECUNDARIO';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_SECUNDARIO', TRIM(p_telefono_secundario), NULL, 0, NOW());
                END IF;

                IF p_telefono_soporte IS NOT NULL AND TRIM(p_telefono_soporte) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_SOPORTE';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_SOPORTE', TRIM(p_telefono_soporte), NULL, 0, NOW());
                END IF;

                IF p_director_telefono IS NOT NULL AND TRIM(p_director_telefono) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_DIRECCION';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_DIRECCION', TRIM(p_director_telefono), p_director_extension, 0, NOW());
                END IF;

                IF p_red_facebook IS NOT NULL AND TRIM(p_red_facebook) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'FACEBOOK', TRIM(p_red_facebook), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_twitter_x IS NOT NULL AND TRIM(p_red_twitter_x) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'X_TWITTER', TRIM(p_red_twitter_x), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_instagram IS NOT NULL AND TRIM(p_red_instagram) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'INSTAGRAM', TRIM(p_red_instagram), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_youtube IS NOT NULL AND TRIM(p_red_youtube) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'YOUTUBE', TRIM(p_red_youtube), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_tiktok IS NOT NULL AND TRIM(p_red_tiktok) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'TIKTOK', TRIM(p_red_tiktok), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                UPDATE planteles_configuracion SET
                    nombre_institucion       = p_nombre_oficial,
                    siglas                   = p_nombre_corto,
                    codigo_postal            = v_cp,
                    id_asentamiento          = v_asenta,
                    calle_y_numero           = CONCAT(p_calle, ' ', p_numero_exterior),
                    telefono_principal       = LEFT(REGEXP_REPLACE(COALESCE(p_telefono_principal, ''), '[^0-9]', ''), 10),
                    telefono_contacto        = LEFT(REGEXP_REPLACE(COALESCE(p_telefono_principal, ''), '[^0-9]', ''), 10),
                    correo_contacto          = p_correo_institucional,
                    sitio_web                = p_sitio_web,
                    ruta_logo_institucional  = COALESCE(p_ruta_logo_principal, ruta_logo_institucional),
                    ruta_logotipo            = COALESCE(p_ruta_logo_principal, ruta_logotipo),
                    ruta_portada_itnn        = COALESCE(p_ruta_banner_portada, ruta_portada_itnn),
                    fecha_actualizacion      = NOW()
                WHERE clave_plantel = p_clave_plantel;

                SELECT * FROM vw_perfil_institucional_completo
                WHERE clave_plantel = p_clave_plantel;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_datos_personales_director');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_datos_personales_director(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_codigo_genero CHAR(1),
                IN p_fecha_nacimiento DATE,
                IN p_telefono VARCHAR(20),
                IN p_correo_personal VARCHAR(150),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(5),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20)
            )
            BEGIN
                DECLARE v_curp CHAR(18);
                DECLARE v_genero CHAR(1);
                DECLARE v_cp VARCHAR(5);
                DECLARE v_asenta VARCHAR(5);

                SET v_curp = UPPER(TRIM(COALESCE(p_curp, '')));
                IF v_curp = '' OR NOT EXISTS (SELECT 1 FROM personas WHERE curp = v_curp) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La persona directora especificada no existe en el registro.';
                END IF;

                SET v_genero = NULLIF(UPPER(TRIM(COALESCE(p_codigo_genero, ''))), '');
                IF v_genero IS NOT NULL AND NOT EXISTS (SELECT 1 FROM cat_generos WHERE codigo_genero = v_genero) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El código de género proporcionado no existe en el catálogo.';
                END IF;

                SET v_cp = NULLIF(TRIM(COALESCE(p_codigo_postal, '')), '');
                SET v_asenta = NULLIF(TRIM(COALESCE(p_id_asentamiento, '')), '');

                IF v_cp IS NOT NULL THEN
                    IF v_asenta IS NOT NULL AND NOT EXISTS (
                        SELECT 1 FROM asentamientos WHERE codigo_postal = v_cp AND id_asentamiento = v_asenta
                    ) THEN
                        SET v_asenta = (SELECT id_asentamiento FROM asentamientos WHERE codigo_postal = v_cp LIMIT 1);
                    ELSEIF v_asenta IS NULL THEN
                        SET v_asenta = (SELECT id_asentamiento FROM asentamientos WHERE codigo_postal = v_cp LIMIT 1);
                    END IF;

                    IF v_asenta IS NULL THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El código postal proporcionado no corresponde a un asentamiento SEPOMEX válido.';
                    END IF;
                END IF;

                UPDATE personas
                SET nombre = COALESCE(NULLIF(TRIM(p_nombre), ''), nombre),
                    primer_apellido = COALESCE(NULLIF(TRIM(p_primer_apellido), ''), primer_apellido),
                    segundo_apellido = CASE WHEN p_segundo_apellido IS NULL THEN segundo_apellido ELSE NULLIF(TRIM(p_segundo_apellido), '') END,
                    codigo_genero = COALESCE(v_genero, codigo_genero),
                    fecha_nacimiento = COALESCE(p_fecha_nacimiento, fecha_nacimiento),
                    telefono = COALESCE(NULLIF(TRIM(p_telefono), ''), telefono),
                    correo_electronico = COALESCE(NULLIF(LOWER(TRIM(p_correo_personal)), ''), correo_electronico),
                    codigo_postal = COALESCE(v_cp, codigo_postal),
                    id_asentamiento = COALESCE(v_asenta, id_asentamiento),
                    calle = COALESCE(NULLIF(TRIM(p_calle), ''), calle),
                    numero_exterior = COALESCE(NULLIF(TRIM(p_numero_exterior), ''), numero_exterior),
                    numero_interior = CASE WHEN p_numero_interior IS NULL THEN numero_interior ELSE NULLIF(TRIM(p_numero_interior), '') END
                WHERE curp = v_curp;

                SELECT *
                FROM vw_historial_directores_itnn
                WHERE curp_director = v_curp
                ORDER BY CASE WHEN vigente = 'S' THEN 0 ELSE 1 END, fecha_inicio DESC;
            END
        ");

        // =====================================================================
        // 6. SIMULACIÓN DEMO BASE + AUTO-REPARACIÓN EN sp_sanear_cuentas_demo
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sembrar_simulacion_demo_base');
        DB::unprepared("
            CREATE PROCEDURE sp_sembrar_simulacion_demo_base()
            BEGIN
                -- 1) Evaluaciones psicométricas (IQ_LOGICO y VOCACIONAL_RIASEC) para DEMO010101HNNSAL02..AL08 (AL01 limpio)
                INSERT INTO evaluaciones_aspirantes (
                    folio_evaluacion_psi, curp_alumno, codigo_tipo, folio_inscripcion,
                    puntaje_obtenido, percentil_estimado, perfil_resultante,
                    codigo_area_primaria, codigo_area_secundaria,
                    fecha_inicio, fecha_finalizacion, codigo_estado
                )
                SELECT
                    d.folio_iq, d.curp, 'IQ_LOGICO',
                    (SELECT i.folio_inscripcion FROM inscripciones i WHERE i.curp_alumno = d.curp AND i.codigo_convocatoria = 'CONV2027' LIMIT 1),
                    d.puntaje_iq, d.percentil_iq, d.perfil_iq,
                    NULL, NULL,
                    '2027-03-15 10:00:00', '2027-03-15 10:25:00', 'COMPLETADA'
                FROM (
                    SELECT 'EV-IQ-DEMO-2027-02' AS folio_iq, 'DEMO010101HNNSAL02' AS curp, 5.00 AS puntaje_iq, 88.00 AS percentil_iq, 'Rango Superior / Razonamiento Lógico Sólido' AS perfil_iq
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-03', 'DEMO010101HNNSAL03', 6.00, 96.00, 'Rango Muy Superior / Alto Razonamiento Lógico'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-04', 'DEMO010101HNNSAL04', 4.00, 75.00, 'Rango Medio Superior / Análisis Estructurado'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-05', 'DEMO010101HNNSAL05', 5.00, 84.00, 'Rango Superior / Razonamiento Lógico Sólido'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-06', 'DEMO010101HNNSAL06', 6.00, 98.00, 'Rango Muy Superior / Alto Razonamiento Lógico'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-07', 'DEMO010101HNNSAL07', 5.00, 86.00, 'Rango Superior / Razonamiento Lógico Sólido'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-08', 'DEMO010101HNNSAL08', 4.00, 79.00, 'Rango Medio Superior / Análisis Estructurado'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    puntaje_obtenido = VALUES(puntaje_obtenido),
                    percentil_estimado = VALUES(percentil_estimado),
                    perfil_resultante = VALUES(perfil_resultante),
                    fecha_finalizacion = VALUES(fecha_finalizacion),
                    codigo_estado = 'COMPLETADA';

                INSERT INTO evaluaciones_aspirantes (
                    folio_evaluacion_psi, curp_alumno, codigo_tipo, folio_inscripcion,
                    puntaje_obtenido, percentil_estimado, perfil_resultante,
                    codigo_area_primaria, codigo_area_secundaria,
                    fecha_inicio, fecha_finalizacion, codigo_estado
                )
                SELECT
                    d.folio_voc, d.curp, 'VOCACIONAL_RIASEC',
                    (SELECT i.folio_inscripcion FROM inscripciones i WHERE i.curp_alumno = d.curp AND i.codigo_convocatoria = 'CONV2027' LIMIT 1),
                    d.puntaje_voc, d.percentil_voc, d.perfil_voc,
                    d.area_1, d.area_2,
                    '2027-03-15 10:30:00', '2027-03-15 10:50:00', 'COMPLETADA'
                FROM (
                    SELECT 'EV-VOC-DEMO-2027-02' AS folio_voc, 'DEMO010101HNNSAL02' AS curp, 91.50 AS puntaje_voc, 90.00 AS percentil_voc, 'Perfil Investigativo-Realista (STEM)' AS perfil_voc, 'I_INVESTIGATIVO' AS area_1, 'R_REALISTA' AS area_2
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-03', 'DEMO010101HNNSAL03', 94.00, 95.00, 'Perfil Investigativo-Convencional (Ciencias Químicas)', 'I_INVESTIGATIVO', 'C_CONVENCIONAL'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-04', 'DEMO010101HNNSAL04', 87.00, 82.00, 'Perfil Investigativo-Social (Biotecnología y Salud)', 'I_INVESTIGATIVO', 'S_SOCIAL'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-05', 'DEMO010101HNNSAL05', 89.00, 86.00, 'Perfil Emprendedor-Convencional (Gestión y Finanzas)', 'E_EMPRENDEDOR', 'C_CONVENCIONAL'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-06', 'DEMO010101HNNSAL06', 96.00, 97.00, 'Perfil Realista-Investigativo (Ingeniería TIC)', 'R_REALISTA', 'I_INVESTIGATIVO'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-07', 'DEMO010101HNNSAL07', 88.50, 84.00, 'Perfil Realista-Investigativo (Ingeniería Industrial)', 'R_REALISTA', 'I_INVESTIGATIVO'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-08', 'DEMO010101HNNSAL08', 85.00, 80.00, 'Perfil Investigativo-Artístico (Innovación Tecnológica)', 'I_INVESTIGATIVO', 'A_ARTISTICO'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    puntaje_obtenido = VALUES(puntaje_obtenido),
                    percentil_estimado = VALUES(percentil_estimado),
                    perfil_resultante = VALUES(perfil_resultante),
                    codigo_area_primaria = VALUES(codigo_area_primaria),
                    codigo_area_secundaria = VALUES(codigo_area_secundaria),
                    fecha_finalizacion = VALUES(fecha_finalizacion),
                    codigo_estado = 'COMPLETADA';

                -- 2) Sesiones y estimaciones vocacionales de Misión Instinto para AL02..AL08
                INSERT INTO perfil_sesion (
                    codigo_sesion_juego, curp_alumno, fecha_inicio, fecha_fin, estado_sesion, ip_origen, user_agent
                )
                SELECT
                    d.sesion, d.curp, '2027-03-16 09:00:00', '2027-03-16 09:20:00', 'FINALIZADA', '127.0.0.1', 'Simulador Oficial Demo'
                FROM (
                    SELECT 'SES-DEMO-BASE-2027-02' AS sesion, 'DEMO010101HNNSAL02' AS curp
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a INNER JOIN personas p ON p.curp = a.curp WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    estado_sesion = 'FINALIZADA',
                    fecha_fin = VALUES(fecha_fin);

                INSERT INTO perfil_estimacion (
                    codigo_estimacion, curp_alumno, codigo_sesion_juego,
                    clave_macro_area_sugerida, carrera_itnn_recomendada,
                    porcentaje_afinidad, analisis_cualitativo, fecha_calculo
                )
                SELECT
                    d.est, d.curp, d.sesion, d.macro, d.carrera, d.afinidad, d.analisis, '2027-03-16 09:20:00'
                FROM (
                    SELECT 'EST-DEMO-BASE-2027-02' AS est, 'DEMO010101HNNSAL02' AS curp, 'SES-DEMO-BASE-2027-02' AS sesion, 'CIENCIA' AS macro, 'ITIC' AS carrera, 91.50 AS afinidad, 'Alta precisión en modelado físico-matemático y control de latencia.' AS analisis
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03', 'SES-DEMO-BASE-2027-03', 'BIO', 'IIAL', 93.20, 'Sobresaliente desempeño en análisis químico y procesos biológicos.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04', 'SES-DEMO-BASE-2027-04', 'AGRO', 'IAGR', 88.40, 'Fuerte orientación a biotecnología aplicada y desarrollo agropecuario.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05', 'SES-DEMO-BASE-2027-05', 'NEG', 'IGEM', 90.10, 'Excelente criterio en gestión estratégica y toma de decisiones.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06', 'SES-DEMO-BASE-2027-06', 'ING', 'ITIC', 95.80, 'Dominio destacado en lógica algorítmica y resolución espacial.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07', 'SES-DEMO-BASE-2027-07', 'IND', 'IIND', 89.70, 'Capacidad analítica para optimización de sistemas y manufactura.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08', 'SES-DEMO-BASE-2027-08', 'TIERRA', 'IAER', 86.50, 'Afinidad consistente con ciencias ambientales y química experimental.'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a INNER JOIN perfil_sesion ps ON ps.codigo_sesion_juego = d.sesion WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    clave_macro_area_sugerida = VALUES(clave_macro_area_sugerida),
                    carrera_itnn_recomendada = VALUES(carrera_itnn_recomendada),
                    porcentaje_afinidad = VALUES(porcentaje_afinidad),
                    analisis_cualitativo = VALUES(analisis_cualitativo),
                    fecha_calculo = VALUES(fecha_calculo);

                -- 3) Puntajes por macro-área para perfil_macro_area_puntaje (AL02..AL08)
                INSERT INTO perfil_macro_area_puntaje (
                    codigo_puntaje, codigo_sesion_juego, curp_alumno, clave_macro_area,
                    puntaje_ponderado, latencia_promedio_ms, z_score_subsistema, actualizado_en
                )
                SELECT
                    d.cod_pts, d.sesion, d.curp, d.macro, d.puntaje, d.latencia, d.zscore, '2027-03-16 09:20:00'
                FROM (
                    SELECT 'PMAP-DEMO-2027-02-CIENCIA' AS cod_pts, 'SES-DEMO-BASE-2027-02' AS sesion, 'DEMO010101HNNSAL02' AS curp, 'CIENCIA' AS macro, 91.50 AS puntaje, 1450 AS latencia, 1.350 AS zscore
                    UNION ALL SELECT 'PMAP-DEMO-2027-02-ING', 'SES-DEMO-BASE-2027-02', 'DEMO010101HNNSAL02', 'ING', 86.20, 1580, 1.050
                    UNION ALL SELECT 'PMAP-DEMO-2027-03-BIO', 'SES-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03', 'BIO', 93.20, 1390, 1.520
                    UNION ALL SELECT 'PMAP-DEMO-2027-03-CIENCIA', 'SES-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03', 'CIENCIA', 88.40, 1510, 1.180
                    UNION ALL SELECT 'PMAP-DEMO-2027-04-AGRO', 'SES-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04', 'AGRO', 88.40, 1620, 1.120
                    UNION ALL SELECT 'PMAP-DEMO-2027-04-BIO', 'SES-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04', 'BIO', 84.10, 1710, 0.890
                    UNION ALL SELECT 'PMAP-DEMO-2027-05-NEG', 'SES-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05', 'NEG', 90.10, 1490, 1.290
                    UNION ALL SELECT 'PMAP-DEMO-2027-05-IND', 'SES-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05', 'IND', 83.00, 1650, 0.780
                    UNION ALL SELECT 'PMAP-DEMO-2027-06-ING', 'SES-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06', 'ING', 95.80, 1280, 1.740
                    UNION ALL SELECT 'PMAP-DEMO-2027-06-CIENCIA', 'SES-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06', 'CIENCIA', 91.00, 1420, 1.410
                    UNION ALL SELECT 'PMAP-DEMO-2027-07-IND', 'SES-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07', 'IND', 89.70, 1540, 1.210
                    UNION ALL SELECT 'PMAP-DEMO-2027-07-ING', 'SES-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07', 'ING', 85.30, 1610, 0.940
                    UNION ALL SELECT 'PMAP-DEMO-2027-08-TIERRA', 'SES-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08', 'TIERRA', 86.50, 1680, 1.020
                    UNION ALL SELECT 'PMAP-DEMO-2027-08-BIO', 'SES-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08', 'BIO', 82.90, 1740, 0.760
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a INNER JOIN perfil_sesion ps ON ps.codigo_sesion_juego = d.sesion WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    puntaje_ponderado = VALUES(puntaje_ponderado),
                    latencia_promedio_ms = VALUES(latencia_promedio_ms),
                    z_score_subsistema = VALUES(z_score_subsistema),
                    actualizado_en = VALUES(actualizado_en);

                -- 4) Exámenes base completados (EX-SIM-DEMO-BASE-02..06) manteniendo AL01 limpio en PROG
                INSERT INTO examenes_hechos (
                    folio_examen, folio_inscripcion, curp, clave_plantel, codigo_eje, codigo_convocatoria,
                    fecha_programada, fecha_inicio, fecha_finalizacion, duracion_minutos, total_reactivos,
                    calificacion_obtenida, verificado_comite, resultados_publicados,
                    curp_evaluador_verifico, fecha_verificacion, codigo_estado
                )
                SELECT
                    d.folio_ex, d.folio_ins, d.curp, '18DCT0100F', d.eje, 'CONV2027',
                    '2027-05-06 09:00:00', '2027-05-06 09:05:00', '2027-05-06 10:15:00',
                    90, 5, d.calif, 1, 1,
                    (SELECT p.curp FROM personas p WHERE p.curp = 'DEMO010101HNNSEV04' LIMIT 1),
                    '2027-05-07 12:00:00', 'EVAL'
                FROM (
                    SELECT 'EX-SIM-DEMO-BASE-02' AS folio_ex, 'INS-DEMO-2027-02' AS folio_ins, 'DEMO010101HNNSAL02' AS curp, 'FIS' AS eje, 86.67 AS calif
                    UNION ALL SELECT 'EX-SIM-DEMO-BASE-03', 'INS-DEMO-2027-03', 'DEMO010101HNNSAL03', 'QUI', 90.00
                    UNION ALL SELECT 'EX-SIM-DEMO-BASE-04', 'INS-DEMO-2027-04', 'DEMO010101HNNSAL04', 'BIO', 83.33
                    UNION ALL SELECT 'EX-SIM-DEMO-BASE-05', 'INS-DEMO-2027-05', 'DEMO010101HNNSAL05', 'ADM', 88.00
                    UNION ALL SELECT 'EX-SIM-DEMO-BASE-06', 'INS-DEMO-2027-06', 'DEMO010101HNNSAL06', 'MAT', 93.33
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a WHERE a.curp = d.curp)
                  AND EXISTS (SELECT 1 FROM inscripciones i WHERE i.folio_inscripcion = d.folio_ins)
                  AND EXISTS (SELECT 1 FROM alumno_elegibilidad_eje aee WHERE aee.curp = d.curp AND aee.codigo_eje = d.eje AND aee.codigo_convocatoria = 'CONV2027')
                  AND EXISTS (SELECT 1 FROM alumno_sede_registro asr WHERE asr.curp = d.curp AND asr.clave_plantel = '18DCT0100F' AND asr.codigo_convocatoria = 'CONV2027')
                  AND EXISTS (SELECT 1 FROM plantel_oferta_ejes poe WHERE poe.clave_plantel = '18DCT0100F' AND poe.codigo_eje = d.eje AND poe.codigo_convocatoria = 'CONV2027')
                ON DUPLICATE KEY UPDATE
                    fecha_inicio = VALUES(fecha_inicio),
                    fecha_finalizacion = VALUES(fecha_finalizacion),
                    calificacion_obtenida = VALUES(calificacion_obtenida),
                    verificado_comite = 1,
                    resultados_publicados = 1,
                    curp_evaluador_verifico = VALUES(curp_evaluador_verifico),
                    fecha_verificacion = VALUES(fecha_verificacion),
                    codigo_estado = 'EVAL';
            END
        ");

        // Actualizar sp_sanear_cuentas_demo preservando toda la purga previa y llamando sp_sembrar_simulacion_demo_base al final
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared("
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.curp LIKE 'SBX%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.curp LIKE 'SBX%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rv FROM reprogramacion_ventana rv
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE ((eh.curp LIKE 'DEMO%' OR eh.curp LIKE 'SBX%') AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                DELETE eh FROM examenes_hechos eh
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE ((eh.curp LIKE 'DEMO%' OR eh.curp LIKE 'SBX%') AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%';

                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN reactivos r ON r.clave_reactivo = ra.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN reactivos r ON r.clave_reactivo = xr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE ij FROM imagenes_justificacion ij
                INNER JOIN reactivos r ON r.clave_reactivo = ij.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE mr FROM metricas_reactivos mr
                INNER JOIN reactivos r ON r.clave_reactivo = mr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE o FROM opciones_respuesta o
                INNER JOIN reactivos r ON r.clave_reactivo = o.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE r FROM reactivos r
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos
                SET codigo_estado = 'APRO'
                WHERE clave_reactivo LIKE 'READEM%';

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = rap.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE op FROM opciones_psicometricas op
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = op.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rp FROM reactivos_psicometricos rp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos_psicometricos
                SET activo = 1
                WHERE clave_reactivo_psi LIKE 'IQDEM%' OR clave_reactivo_psi LIKE 'VOCDEM%';

                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%' OR curp_destinatario LIKE 'SBX%';
                DELETE rap FROM respuestas_aspirantes_psi rap INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi WHERE ea.curp_alumno LIKE 'DEMO%' OR ea.curp_alumno LIKE 'SBX%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE pf FROM perfil_features pf INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%' OR ps.curp_alumno LIKE 'SBX%';
                DELETE ev FROM perfil_evento ev INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%' OR ps.curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM ranking_arcade_mision WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_arcade_alias WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%' OR curp_sustentante LIKE 'SBX%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';

                DELETE ie FROM inscripciones_ejes ie
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ie.folio_inscripcion
                INNER JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
                WHERE (srt.clave_registro IS NOT NULL OR i.curp_alumno LIKE 'SBX%')
                  AND i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE ea FROM evaluaciones_aspirantes ea
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE i FROM inscripciones i
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = i.folio_inscripcion
                WHERE (srt.clave_registro IS NOT NULL OR i.curp_alumno LIKE 'SBX%')
                  AND i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                UPDATE inscripciones SET codigo_estado = 'CONF' WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                DELETE aee FROM alumno_elegibilidad_eje aee
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = aee.curp
                WHERE (srt.clave_registro IS NOT NULL OR aee.curp LIKE 'SBX%')
                  AND aee.curp NOT LIKE 'DEMO010101%';

                DELETE asr FROM alumno_sede_registro asr
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = asr.curp
                WHERE (srt.clave_registro IS NOT NULL OR asr.curp LIKE 'SBX%')
                  AND asr.curp NOT LIKE 'DEMO010101%';

                DELETE hap FROM historial_alumnos_plantel hap
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = hap.curp
                WHERE (srt.clave_registro IS NOT NULL OR hap.curp LIKE 'SBX%')
                  AND hap.curp NOT LIKE 'DEMO010101%';

                DELETE ue FROM usuario_ejes ue
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ue.curp
                WHERE (srt.clave_registro IS NOT NULL OR ue.curp LIKE 'SBX%')
                  AND ue.curp NOT LIKE 'DEMO010101%';

                DELETE up FROM usuario_planteles up
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = up.curp
                WHERE (srt.clave_registro IS NOT NULL OR up.curp LIKE 'SBX%')
                  AND up.curp NOT LIKE 'DEMO010101%';

                DELETE ur FROM usuario_roles ur
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ur.curp
                WHERE (srt.clave_registro IS NOT NULL OR ur.curp LIKE 'SBX%')
                  AND ur.curp NOT LIKE 'DEMO010101%';

                DELETE upe FROM usuario_perfiles upe
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = upe.curp
                WHERE (srt.clave_registro IS NOT NULL OR upe.curp LIKE 'SBX%')
                  AND upe.curp NOT LIKE 'DEMO010101%';

                DELETE usec FROM usuario_secciones_estado usec
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = usec.curp
                WHERE (srt.clave_registro IS NOT NULL OR usec.curp LIKE 'SBX%')
                  AND usec.curp NOT LIKE 'DEMO010101%';

                DELETE pu FROM preferencias_usuario pu
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = pu.curp
                WHERE (srt.clave_registro IS NOT NULL OR pu.curp LIKE 'SBX%')
                  AND pu.curp NOT LIKE 'DEMO010101%';

                DELETE a FROM alumnos a
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = a.curp
                WHERE (srt.clave_registro IS NOT NULL OR a.curp LIKE 'SBX%')
                  AND a.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM inscripciones i WHERE i.curp_alumno = a.curp);

                DELETE hdp FROM historial_docentes_plantel hdp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = hdp.curp
                WHERE (srt.clave_registro IS NOT NULL OR hdp.curp LIKE 'SBX%')
                  AND hdp.curp NOT LIKE 'DEMO010101%';

                DELETE pc FROM plantel_coordinadores pc
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = pc.curp_coordinador
                WHERE (srt.clave_registro IS NOT NULL OR pc.curp_coordinador LIKE 'SBX%')
                  AND pc.curp_coordinador NOT LIKE 'DEMO010101%';

                DELETE cdp FROM convocatoria_docentes_plantel cdp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = cdp.curp_docente
                WHERE (srt.clave_registro IS NOT NULL OR cdp.curp_docente LIKE 'SBX%')
                  AND cdp.curp_docente NOT LIKE 'DEMO010101%';

                DELETE d FROM docentes d
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = d.curp
                WHERE (srt.clave_registro IS NOT NULL OR d.curp LIKE 'SBX%')
                  AND d.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM reactivos r WHERE r.curp_autor = d.curp)
                  AND NOT EXISTS (SELECT 1 FROM inscripciones_ejes ie WHERE ie.curp_docente_asesor = d.curp);

                DELETE ca FROM cuentas_acceso ca
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ca.curp
                WHERE (srt.clave_registro IS NOT NULL OR ca.curp LIKE 'SBX%')
                  AND ca.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM convocatoria_planteles_participantes cpp WHERE cpp.curp_valido_por = ca.curp);

                DELETE p FROM personas p
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = p.curp
                WHERE (srt.clave_registro IS NOT NULL OR p.curp LIKE 'SBX%')
                  AND p.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM cuentas_acceso ca WHERE ca.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM auditoria_eventos_atomicos aea WHERE aea.curp_actor = p.curp);

                UPDATE personas SET nombre = 'JUAN CARLOS', primer_apellido = 'HERNANDEZ', segundo_apellido = 'SALAZAR', codigo_genero = 'M', telefono = '3191234501', correo_electronico = 'demo.alumno@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL01';
                UPDATE alumnos SET numero_control_ems = 'DEMO-2027-01', semestre = 4 WHERE curp = 'DEMO010101HNNSAL01';
                UPDATE personas SET nombre = 'ALVARO DEMO', primer_apellido = 'MONTES', segundo_apellido = 'CASTILLO', codigo_genero = 'M', telefono = '3191234512', correo_electronico = 'alvaro.demo@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL02';
                UPDATE personas SET nombre = 'BEATRIZ DEMO', primer_apellido = 'SANDOVAL', segundo_apellido = 'LOPEZ', codigo_genero = 'F', telefono = '3191234513', correo_electronico = 'beatriz.demo@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL03';

                UPDATE personas SET nombre = 'FERNANDO', primer_apellido = 'SALGADO', segundo_apellido = 'RIOS', codigo_genero = 'M', correo_electronico = 'demo.director@retoiguana.mx', telefono = '3191234502' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE personas SET nombre = 'CARMEN', primer_apellido = 'DELGADILLO', segundo_apellido = 'LOPEZ', codigo_genero = 'F', correo_electronico = 'demo.coordinador@retoiguana.mx', telefono = '3191234503' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE personas SET nombre = 'MANUEL', primer_apellido = 'VALENZUELA', segundo_apellido = 'ORTIZ', codigo_genero = 'M', correo_electronico = 'demo.evaluador@retoiguana.mx', telefono = '3191234504' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE personas SET nombre = 'RICARDO', primer_apellido = 'MENDOZA', segundo_apellido = 'TORRES', codigo_genero = 'M', correo_electronico = 'demo.docente@retoiguana.mx', telefono = '3191234505' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE personas SET nombre = 'VALERIA', primer_apellido = 'RIOS', segundo_apellido = 'CASTILLO', codigo_genero = 'F', correo_electronico = 'demo.orientador@retoiguana.mx', telefono = '3191234507' WHERE curp = 'DEMO010101HNNSOR07';

                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.director@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.coordinador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.evaluador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.docente@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.orientador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSOR07';

                DELETE FROM sandbox_registros_temporales;

                CALL sp_sembrar_simulacion_demo_base();
            END
        ");

        DB::statement('CALL sp_sembrar_simulacion_demo_base()');

        // =====================================================================
        // 7. REPROGRAMACIONES: COLUMNAS CORRECTAS Y FOLIO SIN COLISIONES
        // =====================================================================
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
                DECLARE v_estado VARCHAR(20);
                SET v_estado = UPPER(TRIM(COALESCE(p_codigo_estado, '')));

                IF NOT EXISTS (SELECT 1 FROM reprogramacion_ventana WHERE codigo_reprogramacion = p_codigo_reprogramacion) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] No se encontró la solicitud de reprogramación indicada.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_estado_reprogramacion WHERE codigo_estado = v_estado) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El estado de reprogramación indicado no existe en el catálogo.';
                END IF;

                UPDATE reprogramacion_ventana
                SET fecha_nueva_asignada = COALESCE(p_fecha_nueva_asignada, fecha_nueva_asignada),
                    curp_aprobador = UPPER(TRIM(p_curp_autorizador)),
                    codigo_estado = v_estado,
                    observaciones_aprobador = COALESCE(NULLIF(TRIM(p_observaciones), ''), observaciones_aprobador)
                WHERE codigo_reprogramacion = p_codigo_reprogramacion;

                SELECT * FROM vw_reprogramaciones_ventana WHERE codigo_reprogramacion = p_codigo_reprogramacion LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_reprogramar_contingencia_plantel_eje');
        DB::unprepared("
            CREATE PROCEDURE sp_reprogramar_contingencia_plantel_eje(
                IN p_clave_plantel VARCHAR(20),
                IN p_codigo_eje VARCHAR(20),
                IN p_codigo_fase VARCHAR(20),
                IN p_folio_telefonico VARCHAR(40),
                IN p_motivo TEXT,
                IN p_curp_solicitante CHAR(18)
            )
            BEGIN
                DECLARE v_plantel_slug VARCHAR(12);
                DECLARE v_eje_slug VARCHAR(8);
                DECLARE v_fase_slug VARCHAR(8);
                DECLARE v_sufijo VARCHAR(3);
                DECLARE v_codigo_gen VARCHAR(50);

                SET v_plantel_slug = LEFT(UPPER(TRIM(COALESCE(p_clave_plantel, 'PLANT'))), 10);
                SET v_eje_slug = LEFT(COALESCE(NULLIF(UPPER(TRIM(p_codigo_eje)), ''), 'TODOS'), 6);
                SET v_fase_slug = LEFT(COALESCE(NULLIF(UPPER(TRIM(p_codigo_fase)), ''), 'FASE1'), 6);
                SET v_sufijo = LPAD(MOD(CONV(SUBSTR(MD5(CONCAT(UUID(), NOW(6))), 1, 6), 16, 10), 1000), 3, '0');
                SET v_codigo_gen = LEFT(CONCAT('REP-', v_plantel_slug, '-', DATE_FORMAT(NOW(6), '%y%m%d'), '-', v_eje_slug, '-', v_fase_slug, '-', v_sufijo), 50);

                WHILE EXISTS (SELECT 1 FROM reprogramacion_ventana WHERE codigo_reprogramacion = v_codigo_gen) DO
                    SET v_sufijo = LPAD(MOD(CONV(SUBSTR(MD5(CONCAT(UUID(), RAND(), NOW(6))), 1, 6), 16, 10), 1000), 3, '0');
                    SET v_codigo_gen = LEFT(CONCAT('REP-', v_plantel_slug, '-', DATE_FORMAT(NOW(6), '%y%m%d'), '-', v_eje_slug, '-', v_fase_slug, '-', v_sufijo), 50);
                END WHILE;

                INSERT INTO reprogramacion_ventana (
                    codigo_reprogramacion,
                    curp_alumno,
                    clave_plantel,
                    codigo_eje,
                    folio_examen,
                    codigo_fase,
                    folio_telefonico,
                    motivo_solicitud,
                    codigo_estado,
                    fecha_solicitud,
                    fecha_nueva_asignada,
                    curp_aprobador,
                    observaciones_aprobador
                ) VALUES (
                    v_codigo_gen,
                    NULL,
                    UPPER(TRIM(p_clave_plantel)),
                    NULLIF(UPPER(TRIM(p_codigo_eje)), ''),
                    NULL,
                    COALESCE(NULLIF(UPPER(TRIM(p_codigo_fase)), ''), 'FASE1'),
                    NULLIF(TRIM(p_folio_telefonico), ''),
                    p_motivo,
                    'SOLICITADA',
                    NOW(),
                    NULL,
                    NULL,
                    CONCAT('Solicitado por Director/Coordinador EMS (CURP: ', COALESCE(p_curp_solicitante, 'N/A'), ')')
                );

                SELECT v_codigo_gen AS codigo_reprogramacion;
            END
        ");

        // =====================================================================
        // 8. PERSONAL DEL PLANTEL: GUARDRAILS RBAC Y SP COMPLETO (REQ #10)
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_validar_gestion_usuario');
        DB::unprepared("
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
                DECLARE v_ambito_rol_solicitado VARCHAR(20) DEFAULT '';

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
                    SELECT COALESCE(jerarquia, 0), COALESCE(codigo_ambito, '')
                    INTO v_jerarquia_rol_solicitado, v_ambito_rol_solicitado
                    FROM cat_roles
                    WHERE codigo_rol = UPPER(TRIM(p_codigo_rol_objetivo)) AND activo = 1
                    LIMIT 1;

                    IF v_jerarquia_rol_solicitado = 0 THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El rol solicitado no existe o está inactivo.';
                    END IF;

                    IF v_jerarquia_rol_solicitado > v_jerarquia_actor THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] No puedes asignar un rol con jerarquía superior a la tuya.';
                    END IF;
                END IF;

                -- Guardrails estrictos para actores SCHOOL (DIR_EMS=60, COORD_EMS=55)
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
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Tu cuenta de dirección/coordinación EMS no tiene plantel activo asignado.';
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
                            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Solo puedes gestionar personal operativo de menor jerarquía dentro de tu plantel.';
                        END IF;
                    END IF;

                    IF p_codigo_rol_objetivo IS NOT NULL AND TRIM(p_codigo_rol_objetivo) <> '' THEN
                        IF v_jerarquia_rol_solicitado >= 60
                           OR v_jerarquia_rol_solicitado >= v_jerarquia_actor
                           OR v_ambito_rol_solicitado NOT IN ('SCHOOL', 'AXIS') THEN
                            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Solo puedes asignar roles operativos de plantel estrictamente inferiores a tu jerarquía.';
                        END IF;
                    END IF;
                END IF;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_asignar_rol_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_rbac_asignar_rol_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                DECLARE v_es_canonico_objetivo TINYINT(1) DEFAULT 0;
                DECLARE v_rol_canonico VARCHAR(20);
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET v_rol_canonico = CASE UPPER(TRIM(COALESCE(p_codigo_rol, '')))
                    WHEN 'COORD' THEN 'COORD_EMS'
                    WHEN 'DIR_PLANT' THEN 'DIR_EMS'
                    ELSE UPPER(TRIM(COALESCE(p_codigo_rol, '')))
                END;

                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, 0, v_rol_canonico, 0);

                IF EXISTS (
                    SELECT 1
                    FROM usuario_roles ur
                    WHERE ur.curp = p_curp_objetivo
                      AND ur.activo = 1
                      AND (
                          CASE UPPER(TRIM(ur.codigo_rol))
                              WHEN 'COORD' THEN 'COORD_EMS'
                              WHEN 'DIR_PLANT' THEN 'DIR_EMS'
                              ELSE UPPER(TRIM(ur.codigo_rol))
                          END
                      ) = v_rol_canonico
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] El usuario ya cuenta con ese rol asignado de forma activa.';
                END IF;

                START TRANSACTION;

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico_objetivo
                FROM cuentas_acceso WHERE curp = p_curp_objetivo FOR UPDATE;

                IF p_es_principal = 1 AND v_es_canonico_objetivo = 0 THEN
                    UPDATE usuario_roles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                    UPDATE cuentas_acceso SET codigo_rol = v_rol_canonico, rol_activo = v_rol_canonico WHERE curp = p_curp_objetivo;
                END IF;

                INSERT INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp_objetivo, v_rol_canonico, p_es_principal, v_es_canonico_objetivo, 1, p_curp_actor, NOW())
                ON DUPLICATE KEY UPDATE
                    activo = 1,
                    es_principal = GREATEST(es_principal, p_es_principal),
                    asignado_por_curp = p_curp_actor,
                    fecha_asignacion = NOW();

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, v_rol_canonico AS codigo_rol;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_revocar_rol_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_rbac_revocar_rol_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_rol VARCHAR(20)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;
                DECLARE v_es_principal TINYINT(1) DEFAULT 0;
                DECLARE v_roles_activos INT DEFAULT 0;
                DECLARE v_rol_canonico VARCHAR(20);
                DECLARE v_rol_real VARCHAR(20) DEFAULT NULL;
                DECLARE v_nuevo_principal VARCHAR(20) DEFAULT NULL;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET v_rol_canonico = CASE UPPER(TRIM(COALESCE(p_codigo_rol, '')))
                    WHEN 'COORD' THEN 'COORD_EMS'
                    WHEN 'DIR_PLANT' THEN 'DIR_EMS'
                    ELSE UPPER(TRIM(COALESCE(p_codigo_rol, '')))
                END;

                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, 0, v_rol_canonico, 0);

                START TRANSACTION;

                SELECT ur.codigo_rol, COALESCE(ur.es_canonico, 0), COALESCE(ur.es_principal, 0)
                INTO v_rol_real, v_es_canonico, v_es_principal
                FROM usuario_roles ur
                WHERE ur.curp = p_curp_objetivo
                  AND ur.activo = 1
                  AND (
                      ur.codigo_rol = UPPER(TRIM(p_codigo_rol))
                      OR (
                          CASE UPPER(TRIM(ur.codigo_rol))
                              WHEN 'COORD' THEN 'COORD_EMS'
                              WHEN 'DIR_PLANT' THEN 'DIR_EMS'
                              ELSE UPPER(TRIM(ur.codigo_rol))
                          END
                      ) = v_rol_canonico
                  )
                ORDER BY CASE WHEN ur.codigo_rol = UPPER(TRIM(p_codigo_rol)) THEN 0 ELSE 1 END
                LIMIT 1;

                IF v_rol_real IS NULL THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] El usuario no tiene activo el rol indicado para revocar.';
                END IF;

                IF v_es_canonico = 1 AND v_es_principal = 1 THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Operación bloqueada: no se puede revocar el rol principal de una cuenta canónica del ITNN.';
                END IF;

                SELECT COUNT(*) INTO v_roles_activos
                FROM usuario_roles WHERE curp = p_curp_objetivo AND activo = 1;

                IF v_roles_activos <= 1 THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El usuario debe conservar al menos un rol principal activo.';
                END IF;

                UPDATE usuario_roles
                SET activo = 0,
                    es_principal = 0
                WHERE curp = p_curp_objetivo AND codigo_rol = v_rol_real;

                IF v_es_principal = 1 OR NOT EXISTS (
                    SELECT 1 FROM usuario_roles WHERE curp = p_curp_objetivo AND activo = 1 AND es_principal = 1
                ) THEN
                    SELECT ur.codigo_rol INTO v_nuevo_principal
                    FROM usuario_roles ur
                    INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
                    WHERE ur.curp = p_curp_objetivo AND ur.activo = 1
                    ORDER BY r.jerarquia DESC, ur.fecha_asignacion DESC
                    LIMIT 1;

                    IF v_nuevo_principal IS NOT NULL THEN
                        UPDATE usuario_roles
                        SET es_principal = 1
                        WHERE curp = p_curp_objetivo AND codigo_rol = v_nuevo_principal;

                        UPDATE cuentas_acceso
                        SET codigo_rol = v_nuevo_principal,
                            rol_activo = v_nuevo_principal
                        WHERE curp = p_curp_objetivo;
                    END IF;
                END IF;

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, v_rol_real AS codigo_rol_revocado, v_nuevo_principal AS nuevo_rol_principal;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_personal_plantel_completo');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_personal_plantel_completo(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_codigo_genero CHAR(1),
                IN p_fecha_nacimiento DATE,
                IN p_telefono VARCHAR(20),
                IN p_correo_electronico VARCHAR(150),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(5),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20),
                IN p_especialidad VARCHAR(100),
                IN p_cedula_profesional VARCHAR(30),
                IN p_participa_convocatoria TINYINT(1),
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_convocatoria VARCHAR(20)
            )
            BEGIN
                DECLARE v_curp CHAR(18);
                DECLARE v_genero CHAR(1);
                DECLARE v_cp VARCHAR(5);
                DECLARE v_asenta VARCHAR(5);
                DECLARE v_correo VARCHAR(150);
                DECLARE v_plantel VARCHAR(30);
                DECLARE v_conv VARCHAR(20);
                DECLARE v_estado_conv VARCHAR(10);
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET v_curp = UPPER(TRIM(COALESCE(p_curp, '')));
                IF v_curp = '' OR NOT EXISTS (SELECT 1 FROM personas WHERE curp = v_curp) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La persona del plantel especificada no existe.';
                END IF;

                SET v_genero = NULLIF(UPPER(TRIM(COALESCE(p_codigo_genero, ''))), '');
                IF v_genero IS NOT NULL AND NOT EXISTS (SELECT 1 FROM cat_generos WHERE codigo_genero = v_genero) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El género indicado no es válido en el catálogo.';
                END IF;

                SET v_correo = NULLIF(LOWER(TRIM(COALESCE(p_correo_electronico, ''))), '');
                IF v_correo IS NOT NULL AND EXISTS (
                    SELECT 1 FROM cuentas_acceso WHERE correo_acceso = v_correo AND curp <> v_curp
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] El correo electrónico ya está asignado a otra cuenta.';
                END IF;

                SET v_cp = NULLIF(TRIM(COALESCE(p_codigo_postal, '')), '');
                SET v_asenta = NULLIF(TRIM(COALESCE(p_id_asentamiento, '')), '');
                IF v_cp IS NOT NULL THEN
                    IF v_asenta IS NOT NULL AND NOT EXISTS (
                        SELECT 1 FROM asentamientos WHERE codigo_postal = v_cp AND id_asentamiento = v_asenta
                    ) THEN
                        SET v_asenta = (SELECT id_asentamiento FROM asentamientos WHERE codigo_postal = v_cp LIMIT 1);
                    ELSEIF v_asenta IS NULL THEN
                        SET v_asenta = (SELECT id_asentamiento FROM asentamientos WHERE codigo_postal = v_cp LIMIT 1);
                    END IF;

                    IF v_asenta IS NULL THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El código postal no coincide con un asentamiento SEPOMEX válido.';
                    END IF;
                END IF;

                SET v_plantel = NULLIF(UPPER(TRIM(COALESCE(p_clave_plantel, ''))), '');
                SET v_conv = NULLIF(UPPER(TRIM(COALESCE(p_codigo_convocatoria, ''))), '');
                SET v_estado_conv = IF(COALESCE(p_participa_convocatoria, 1) = 1, 'ACT', 'BAJA');

                START TRANSACTION;

                UPDATE personas
                SET nombre = COALESCE(NULLIF(TRIM(p_nombre), ''), nombre),
                    primer_apellido = COALESCE(NULLIF(TRIM(p_primer_apellido), ''), primer_apellido),
                    segundo_apellido = CASE WHEN p_segundo_apellido IS NULL THEN segundo_apellido ELSE NULLIF(TRIM(p_segundo_apellido), '') END,
                    codigo_genero = COALESCE(v_genero, codigo_genero),
                    fecha_nacimiento = COALESCE(p_fecha_nacimiento, fecha_nacimiento),
                    telefono = COALESCE(NULLIF(TRIM(p_telefono), ''), telefono),
                    correo_electronico = COALESCE(v_correo, correo_electronico),
                    codigo_postal = COALESCE(v_cp, codigo_postal),
                    id_asentamiento = COALESCE(v_asenta, id_asentamiento),
                    calle = COALESCE(NULLIF(TRIM(p_calle), ''), calle),
                    numero_exterior = COALESCE(NULLIF(TRIM(p_numero_exterior), ''), numero_exterior),
                    numero_interior = CASE WHEN p_numero_interior IS NULL THEN numero_interior ELSE NULLIF(TRIM(p_numero_interior), '') END
                WHERE curp = v_curp;

                IF v_correo IS NOT NULL THEN
                    UPDATE cuentas_acceso
                    SET correo_acceso = v_correo
                    WHERE curp = v_curp;
                END IF;

                INSERT INTO docentes (curp, clave_plantel_adscripcion, cedula_profesional, especialidad)
                VALUES (
                    v_curp,
                    COALESCE(v_plantel, (SELECT clave_plantel FROM usuario_planteles WHERE curp = v_curp AND activo = 1 ORDER BY es_principal DESC LIMIT 1)),
                    NULLIF(TRIM(p_cedula_profesional), ''),
                    NULLIF(TRIM(p_especialidad), '')
                )
                ON DUPLICATE KEY UPDATE
                    clave_plantel_adscripcion = COALESCE(v_plantel, clave_plantel_adscripcion),
                    cedula_profesional = CASE WHEN p_cedula_profesional IS NULL THEN cedula_profesional ELSE NULLIF(TRIM(p_cedula_profesional), '') END,
                    especialidad = CASE WHEN p_especialidad IS NULL THEN especialidad ELSE NULLIF(TRIM(p_especialidad), '') END;

                IF v_plantel IS NOT NULL AND v_conv IS NOT NULL THEN
                    IF EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = v_conv)
                       AND EXISTS (SELECT 1 FROM planteles_medio_superior WHERE clave_plantel = v_plantel) THEN
                        INSERT INTO convocatoria_docentes_plantel (
                            codigo_convocatoria, curp_docente, clave_plantel, codigo_estado, fecha_registro
                        ) VALUES (
                            v_conv, v_curp, v_plantel, v_estado_conv, CURDATE()
                        )
                        ON DUPLICATE KEY UPDATE
                            clave_plantel = VALUES(clave_plantel),
                            codigo_estado = VALUES(codigo_estado);
                    END IF;
                END IF;

                COMMIT;

                SELECT *
                FROM vw_usuarios_roles_asignacion
                WHERE curp = v_curp
                LIMIT 1;
            END
        ");

        // =====================================================================
        // 9. BANCO DE REACTIVOS STEM: BLOQUEO ESTRICTO APRO Y TRANSICIÓN (REQ #11)
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_reactivo_stem');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_reactivo_stem(
                IN p_clave VARCHAR(25),
                IN p_planteamiento LONGTEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_justificacion TEXT,
                IN p_nivel_dificultad INT,
                IN p_codigo_estado VARCHAR(15),
                IN p_codigo_tipo_pregunta VARCHAR(20)
            )
            BEGIN
                DECLARE v_estado_actual VARCHAR(15) DEFAULT NULL;

                SELECT codigo_estado INTO v_estado_actual
                FROM reactivos
                WHERE clave_reactivo = p_clave
                LIMIT 1;

                IF v_estado_actual IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] El reactivo STEM indicado no existe.';
                END IF;

                IF v_estado_actual = 'APRO' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Un reactivo aprobado (APRO) es inmutable y no puede modificarse.';
                END IF;

                UPDATE reactivos
                SET planteamiento = p_planteamiento,
                    ruta_imagen = p_ruta_imagen,
                    justificacion = p_justificacion,
                    nivel_dificultad = p_nivel_dificultad,
                    codigo_estado = COALESCE(NULLIF(UPPER(TRIM(p_codigo_estado)), ''), codigo_estado),
                    codigo_tipo_pregunta = COALESCE(NULLIF(TRIM(p_codigo_tipo_pregunta), ''), codigo_tipo_pregunta, 'OPC_UNI')
                WHERE clave_reactivo = p_clave;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_opcion_respuesta_stem');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_opcion_respuesta_stem(
                IN p_clave VARCHAR(25),
                IN p_letra_opcion CHAR(1),
                IN p_texto_opcion TEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_es_correcta TINYINT(1)
            )
            BEGIN
                DECLARE v_estado_actual VARCHAR(15) DEFAULT NULL;

                SELECT codigo_estado INTO v_estado_actual
                FROM reactivos
                WHERE clave_reactivo = p_clave
                LIMIT 1;

                IF v_estado_actual IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] El reactivo STEM indicado no existe.';
                END IF;

                IF v_estado_actual = 'APRO' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Un reactivo aprobado (APRO) no permite modificar sus opciones de respuesta.';
                END IF;

                INSERT INTO opciones_respuesta (
                    clave_reactivo,
                    letra_opcion,
                    texto_opcion,
                    ruta_imagen,
                    es_correcta
                ) VALUES (
                    p_clave,
                    UPPER(p_letra_opcion),
                    COALESCE(p_texto_opcion, ''),
                    NULLIF(p_ruta_imagen, ''),
                    COALESCE(p_es_correcta, 0)
                )
                ON DUPLICATE KEY UPDATE
                    texto_opcion = VALUES(texto_opcion),
                    ruta_imagen = VALUES(ruta_imagen),
                    es_correcta = VALUES(es_correcta);
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_limpiar_opciones_sobrantes_stem');
        DB::unprepared("
            CREATE PROCEDURE sp_limpiar_opciones_sobrantes_stem(
                IN p_clave VARCHAR(25),
                IN p_letras_conservar VARCHAR(100)
            )
            BEGIN
                DECLARE v_estado_actual VARCHAR(15) DEFAULT NULL;

                SELECT codigo_estado INTO v_estado_actual
                FROM reactivos
                WHERE clave_reactivo = p_clave
                LIMIT 1;

                IF v_estado_actual IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] El reactivo STEM indicado no existe.';
                END IF;

                IF v_estado_actual = 'APRO' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Un reactivo aprobado (APRO) no permite eliminar opciones de respuesta.';
                END IF;

                IF p_letras_conservar IS NOT NULL AND p_letras_conservar <> '' THEN
                    DELETE FROM opciones_respuesta
                    WHERE clave_reactivo = p_clave
                      AND FIND_IN_SET(letra_opcion, p_letras_conservar) = 0;
                END IF;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_conmutar_estado_reactivo_stem');
        DB::unprepared("
            CREATE PROCEDURE sp_conmutar_estado_reactivo_stem(
                IN p_clave VARCHAR(50)
            )
            BEGIN
                DECLARE v_actual VARCHAR(15) DEFAULT NULL;
                DECLARE v_nuevo VARCHAR(15) DEFAULT 'OBSO';

                SELECT codigo_estado INTO v_actual
                FROM reactivos
                WHERE clave_reactivo = p_clave
                LIMIT 1;

                IF v_actual IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] El reactivo STEM indicado no existe.';
                END IF;

                IF v_actual IN ('APRO', 'BORR', 'REVI') THEN
                    SET v_nuevo = 'OBSO';
                ELSE
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] No se permite promover o reabrir un reactivo mediante conmutación directa.';
                END IF;

                UPDATE reactivos
                SET codigo_estado = v_nuevo
                WHERE clave_reactivo = p_clave;

                SELECT v_nuevo AS nuevo_estado;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_transicionar_estado_reactivo_stem');
        DB::unprepared("
            CREATE PROCEDURE sp_transicionar_estado_reactivo_stem(
                IN p_clave VARCHAR(25),
                IN p_nuevo_estado VARCHAR(15),
                IN p_curp_actor CHAR(18)
            )
            BEGIN
                DECLARE v_actual VARCHAR(15) DEFAULT NULL;
                DECLARE v_destino VARCHAR(15);

                SET v_destino = UPPER(TRIM(COALESCE(p_nuevo_estado, '')));

                SELECT codigo_estado INTO v_actual
                FROM reactivos
                WHERE clave_reactivo = p_clave
                LIMIT 1;

                IF v_actual IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] El reactivo STEM indicado no existe.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_estados_reactivo WHERE codigo_estado = v_destino) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El estado destino indicado no existe en el catálogo oficial.';
                END IF;

                IF v_actual = 'APRO' AND v_destino IN ('BORR', 'REVI') THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Un reactivo aprobado (APRO) no puede reabrirse a borrador ni revisión.';
                END IF;

                IF v_actual = 'OBSO' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Un reactivo dado de baja (OBSO) no puede reactivarse.';
                END IF;

                IF NOT (
                    (v_actual = 'BORR' AND v_destino IN ('REVI', 'APRO', 'OBSO'))
                    OR (v_actual = 'REVI' AND v_destino IN ('APRO', 'BORR', 'OBSO'))
                    OR (v_actual = 'APRO' AND v_destino = 'OBSO')
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Transición de estado no permitida para el reactivo STEM.';
                END IF;

                UPDATE reactivos
                SET codigo_estado = v_destino,
                    fecha_aprobacion = CASE WHEN v_destino = 'APRO' THEN COALESCE(fecha_aprobacion, NOW()) ELSE fecha_aprobacion END
                WHERE clave_reactivo = p_clave;

                SELECT
                    clave_reactivo,
                    codigo_estado AS nuevo_estado,
                    UPPER(TRIM(COALESCE(p_curp_actor, ''))) AS curp_actor,
                    fecha_aprobacion
                FROM reactivos
                WHERE clave_reactivo = p_clave
                LIMIT 1;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_transicionar_estado_reactivo_stem');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_personal_plantel_completo');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sembrar_simulacion_demo_base');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_datos_personales_director');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_diseno_documento_plantilla');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_seccion_convocatoria');
        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_subsistemas_activos');
        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_planteles_activos');
        DB::unprepared('DROP VIEW IF EXISTS vw_convocatoria_bases_completas');

        $hasUsarDirVig = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'plantillas_reconocimientos'
              AND COLUMN_NAME = 'usar_director_vigente'
            LIMIT 1
        ");
        if ($hasUsarDirVig) {
            DB::statement('ALTER TABLE plantillas_reconocimientos DROP COLUMN usar_director_vigente');
        }

        $hasDisenoJson = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'plantillas_reconocimientos'
              AND COLUMN_NAME = 'diseno_documento_json'
            LIMIT 1
        ");
        if ($hasDisenoJson) {
            DB::statement('ALTER TABLE plantillas_reconocimientos DROP COLUMN diseno_documento_json');
        }
    }
};
