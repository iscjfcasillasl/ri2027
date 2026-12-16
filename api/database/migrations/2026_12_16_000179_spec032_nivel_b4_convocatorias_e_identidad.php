<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // FASE B4 (SPEC-032): CONSOLIDACIÓN DE CONVOCATORIAS E IDENTIDAD
        // =====================================================================

        // 1. Retirar cat_activos_institucionales (0 filas, 0 referencias) y su vista
        DB::statement('DROP VIEW IF EXISTS vw_cat_activos_institucionales');
        DB::statement('DROP TABLE IF EXISTS cat_activos_institucionales');

        // 2. Migrar convocatoria_premio -> estimulos_convocatoria y retirar duplicado
        if (Schema::hasTable('convocatoria_premio') && Schema::hasTable('estimulos_convocatoria')) {
            $premios = DB::table('convocatoria_premio')->get();
            foreach ($premios as $p) {
                $codigoEstimulo = strtoupper(str_replace('-', '', (string) $p->codigo_premio));
                if (!DB::table('estimulos_convocatoria')->where('codigo_estimulo', $codigoEstimulo)->exists()) {
                    $desc = trim((string) $p->descripcion_premio);
                    if (!empty($p->patrocinador)) {
                        $desc .= ' · Patrocinador: ' . $p->patrocinador;
                    }
                    DB::table('estimulos_convocatoria')->insert([
                        'codigo_estimulo'     => $codigoEstimulo,
                        'codigo_convocatoria' => $p->id_convocatoria,
                        'tipo_destinatario'   => 'GANADOR_ESTATAL',
                        'titulo'              => mb_substr((string) $p->posicion_o_rango, 0, 150),
                        'descripcion'         => $desc,
                    ]);
                }
            }
            DB::statement('DROP TABLE IF EXISTS convocatoria_premio');
        }

        // 3. Consolidar cronograma_convocatoria y convocatoria_hito -> convocatoria_cronograma
        if (Schema::hasTable('convocatoria_cronograma')) {
            if (Schema::hasTable('cronograma_convocatoria')) {
                $hitosLegacy = DB::table('cronograma_convocatoria')->get();
                foreach ($hitosLegacy as $h) {
                    $yaEnCanonico = DB::table('convocatoria_cronograma')
                        ->where('codigo_convocatoria', $h->codigo_convocatoria)
                        ->where(function ($q) use ($h) {
                            $q->where('codigo_cronograma', $h->codigo_hito)
                              ->orWhere('orden', $h->orden);
                        })
                        ->exists();

                    if (!$yaEnCanonico) {
                        DB::table('convocatoria_cronograma')->insert([
                            'codigo_cronograma'     => $h->codigo_hito,
                            'codigo_convocatoria'   => $h->codigo_convocatoria,
                            'codigo_tipo_actividad' => 'FASE-REGISTRO',
                            'orden'                 => (int) ($h->orden ?? 1),
                            'titulo_actividad'      => mb_substr((string) $h->actividad, 0, 150),
                            'fecha_inicio'          => $h->fecha_inicio,
                            'fecha_fin'             => $h->fecha_fin,
                            'fecha_texto'           => $h->fecha_texto,
                            'modalidad'             => 'EN_LINEA',
                            'sede_o_enlace'         => $h->sede_canal,
                            'sede_canal'            => $h->sede_canal,
                            'es_hito_critico'       => 1,
                            'created_at'            => now(),
                            'updated_at'            => now(),
                        ]);
                    }
                }
            }

            if (Schema::hasTable('convocatoria_hito')) {
                $hitosPortal = DB::table('convocatoria_hito')->get();
                foreach ($hitosPortal as $hp) {
                    $ya = DB::table('convocatoria_cronograma')
                        ->where('codigo_convocatoria', $hp->id_convocatoria)
                        ->where(function ($q) use ($hp) {
                            $q->where('codigo_cronograma', $hp->codigo_hito)
                              ->orWhere('titulo_actividad', 'like', mb_substr((string) $hp->titulo, 0, 24) . '%');
                        })
                        ->exists();
                    if (!$ya) {
                        DB::table('convocatoria_cronograma')->insert([
                            'codigo_cronograma'     => $hp->codigo_hito,
                            'codigo_convocatoria'   => $hp->id_convocatoria,
                            'codigo_tipo_actividad' => 'FASE-REGISTRO',
                            'orden'                 => (int) ($hp->orden ?? 1),
                            'titulo_actividad'      => mb_substr((string) $hp->titulo, 0, 150),
                            'fecha_inicio'          => $hp->fecha_inicio . ' 00:00:00',
                            'fecha_fin'             => $hp->fecha_fin . ' 23:59:59',
                            'fecha_texto'           => $hp->fecha_inicio . ' al ' . $hp->fecha_fin,
                            'modalidad'             => 'EN_LINEA',
                            'sede_o_enlace'         => mb_substr((string) ($hp->descripcion ?? ''), 0, 255),
                            'sede_canal'            => 'Portal Oficial Reto Iguana',
                            'es_hito_critico'       => (int) ($hp->activo ?? 1),
                            'created_at'            => $hp->created_at ?? now(),
                            'updated_at'            => now(),
                        ]);
                    }
                }
            }

            // Redefinir vw_convocatoria_hitos_vigentes desde convocatoria_cronograma
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE VIEW vw_convocatoria_hitos_vigentes AS
                SELECT
                    cc.codigo_cronograma AS codigo_hito,
                    cc.codigo_convocatoria AS id_convocatoria,
                    cc.titulo_actividad AS titulo,
                    COALESCE(NULLIF(cc.sede_o_enlace, ''), NULLIF(cc.sede_canal, ''), cc.fecha_texto, '') AS descripcion,
                    DATE(cc.fecha_inicio) AS fecha_inicio,
                    DATE(cc.fecha_fin) AS fecha_fin,
                    cc.orden
                FROM convocatoria_cronograma cc
                WHERE cc.deleted_at IS NULL
                  AND cc.es_hito_critico = 1
                ORDER BY cc.orden, cc.fecha_inicio;
            SQL);

            // Reescribir SPs para operar exclusivamente sobre convocatoria_cronograma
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
                    DECLARE v_cod_hito VARCHAR(50) DEFAULT '';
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
                        SELECT 1 FROM convocatoria_cronograma
                        WHERE codigo_cronograma = v_cod_hito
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

                    INSERT INTO convocatoria_cronograma (
                        codigo_cronograma, codigo_convocatoria, codigo_tipo_actividad, orden,
                        titulo_actividad, fecha_inicio, fecha_fin, fecha_texto,
                        modalidad, sede_o_enlace, sede_canal, es_hito_critico, created_at, updated_at
                    ) VALUES (
                        v_cod_hito, v_cod_conv, 'FASE-REGISTRO', v_orden,
                        LEFT(TRIM(p_actividad), 150), p_fecha_inicio, p_fecha_fin,
                        COALESCE(NULLIF(TRIM(p_fecha_texto), ''), DATE_FORMAT(p_fecha_inicio, '%d/%m/%Y')),
                        'EN_LINEA',
                        NULLIF(TRIM(COALESCE(p_sede_canal, '')), ''),
                        NULLIF(TRIM(COALESCE(p_sede_canal, '')), ''),
                        1, NOW(), NOW()
                    )
                    ON DUPLICATE KEY UPDATE
                        orden = VALUES(orden),
                        fecha_texto = VALUES(fecha_texto),
                        fecha_inicio = VALUES(fecha_inicio),
                        fecha_fin = VALUES(fecha_fin),
                        titulo_actividad = VALUES(titulo_actividad),
                        sede_o_enlace = VALUES(sede_o_enlace),
                        sede_canal = VALUES(sede_canal),
                        updated_at = NOW();

                    IF v_tx_propia = 1 THEN
                        COMMIT;
                    ELSE
                        RELEASE SAVEPOINT sp_hito_conv;
                    END IF;

                    SELECT
                        codigo_cronograma AS codigo_hito,
                        codigo_convocatoria,
                        orden,
                        fecha_texto,
                        fecha_inicio,
                        fecha_fin,
                        titulo_actividad AS actividad,
                        COALESCE(sede_canal, sede_o_enlace) AS sede_canal
                    FROM convocatoria_cronograma
                    WHERE codigo_cronograma = v_cod_hito
                      AND codigo_convocatoria = v_cod_conv
                    LIMIT 1;
                END
            SQL);

            DB::unprepared('DROP PROCEDURE IF EXISTS sp_crear_convocatoria');
            DB::unprepared(<<<'SQL'
                CREATE PROCEDURE sp_crear_convocatoria(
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
                    IN p_activar TINYINT(1),
                    IN p_convocatoria_plantilla_origen VARCHAR(20)
                )
                BEGIN
                    DECLARE v_origen VARCHAR(20);
                    DECLARE v_sufijo VARCHAR(10);
                    DECLARE v_codigo VARCHAR(20);

                    SET v_codigo = UPPER(TRIM(COALESCE(p_codigo_convocatoria, '')));

                    IF v_codigo = '' OR TRIM(COALESCE(p_nombre, '')) = '' THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El código y nombre de la convocatoria son obligatorios.';
                    END IF;

                    IF EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = v_codigo) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya existe una convocatoria registrada con ese código.';
                    END IF;

                    IF p_fecha_cierre_inscripcion < p_fecha_inicio_inscripcion THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fecha de cierre no puede ser anterior al inicio de inscripciones.';
                    END IF;

                    IF p_activar = 1 THEN
                        UPDATE convocatorias SET activo = 0;
                    END IF;

                    INSERT INTO convocatorias (
                        codigo_convocatoria, nombre, anio, periodo, lema,
                        institucion_convocante, objetivo_general, sitio_web, correo_contacto, redes_sociales,
                        sede_campus, es_gratuita, fecha_inicio_inscripcion, fecha_cierre_inscripcion,
                        fecha_evento, activo, permite_registro
                    ) VALUES (
                        v_codigo,
                        TRIM(p_nombre),
                        p_anio,
                        NULLIF(TRIM(p_periodo), ''),
                        COALESCE(NULLIF(TRIM(p_lema), ''), 'Descubre tu talento, impulsa tu futuro'),
                        'Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit',
                        p_objetivo_general,
                        'https://nortenayarit.tecnm.mx/retoiguana',
                        'retoiguana@nortenayarit.tecnm.mx',
                        '@ITNorteNayarit',
                        COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'Campus Ruiz, Nayarit'),
                        1,
                        p_fecha_inicio_inscripcion,
                        p_fecha_cierre_inscripcion,
                        p_fecha_evento,
                        p_activar,
                        p_permite_registro
                    );

                    INSERT IGNORE INTO fases_convocatoria (
                        codigo_convocatoria, codigo_fase, numero_fase, nombre, modalidad, sede,
                        descripcion, regla_clave, fecha_inicio, fecha_fin, activa, es_fase_examen
                    ) VALUES
                    (
                        v_codigo, 'FASE0VAL', 0,
                        'Fase 0: Elaboración y Validación de Reactivos',
                        'En línea — Banco Institucional',
                        'Planteles EMS Participantes y Comité Académico ITNN',
                        'Elaboración de reactivos por docentes de planteles EMS, asignación equitativa 1 a 1 a evaluadores externos y validación colegiada del banco oficial.',
                        'Al concluir esta fase se generan automáticamente los exámenes monoeje por subsistema con exclusión estricta por plantel.',
                        CONCAT(p_fecha_inicio_inscripcion, ' 08:00:00'),
                        CONCAT(p_fecha_cierre_inscripcion, ' 23:59:59'),
                        1, 0
                    ),
                    (
                        v_codigo, 'FASE1LOC', 1,
                        'Fase 1: Eliminatoria Local por Plantel',
                        'En Línea Supervisada',
                        'Planteles de Educación Media Superior Participantes',
                        'Evaluación clasificatoria por eje temático con duración oficial de 90 minutos en servidor y exclusión estricta de reactivos del plantel de origen.',
                        'Exclusión estricta de reactivos del plantel de origen y duración oficial de 90 minutos.',
                        CONCAT(p_fecha_inicio_inscripcion, ' 08:00:00'),
                        CONCAT(p_fecha_cierre_inscripcion, ' 23:59:59'),
                        1, 1
                    ),
                    (
                        v_codigo, 'FASE2ITNN', 2,
                        'Fase 2: Gran Final Estatal en Campus ITNN',
                        'Presencial Campus ITNN',
                        COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'Campus Ruiz, ITNN'),
                        'Evaluación presencial de mejores puntajes estatales en laboratorios y aulas del Instituto Tecnológico del Norte de Nayarit.',
                        'Evaluación colegiada con doble árbitro.',
                        CONCAT(p_fecha_evento, ' 08:00:00'),
                        CONCAT(p_fecha_evento, ' 16:00:00'),
                        0, 1
                    ),
                    (
                        v_codigo, 'FASE3PREM', 3,
                        'Fase 3: Premiación y Libro Maestro Oficial',
                        'Ceremonia Oficial',
                        COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'Sala Magna ITNN'),
                        'Publicación de ganadores, otorgamiento de becas ITNN y expedición de diplomas/constancias con sello SHA-256 y QR.',
                        'Firmado por Dirección del ITNN.',
                        CONCAT(p_fecha_evento, ' 16:30:00'),
                        CONCAT(p_fecha_evento, ' 20:00:00'),
                        0, 1
                    );

                    INSERT IGNORE INTO convocatoria_cronograma (
                        codigo_cronograma, codigo_convocatoria, codigo_tipo_actividad, orden,
                        titulo_actividad, fecha_inicio, fecha_fin, fecha_texto, modalidad,
                        sede_o_enlace, sede_canal, es_hito_critico, created_at, updated_at
                    ) VALUES
                    (CONCAT('H1-', LEFT(v_codigo, 12)), v_codigo, 'FASE-REGISTRO', 1,
                     'Confirmación de Planteles EMS y Carga de Participantes por Coordinadores',
                     CONCAT(p_fecha_inicio_inscripcion, ' 08:00:00'), CONCAT(p_fecha_cierre_inscripcion, ' 23:59:59'),
                     CONCAT(p_fecha_inicio_inscripcion, ' al ', p_fecha_cierre_inscripcion), 'EN_LINEA',
                     'Portal Institucional EMS', 'Portal Institucional EMS', 1, NOW(), NOW()),
                    (CONCAT('H2-', LEFT(v_codigo, 12)), v_codigo, 'GRAN_FINAL', 2,
                     'Jornada Final y Ceremonia de Premiación',
                     CONCAT(p_fecha_evento, ' 08:00:00'), CONCAT(p_fecha_evento, ' 20:00:00'),
                     CAST(p_fecha_evento AS CHAR), 'PRESENCIAL',
                     COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'ITNN Campus Ruiz'),
                     COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'ITNN Campus Ruiz'), 1, NOW(), NOW());

                    SET v_origen = NULLIF(TRIM(p_convocatoria_plantilla_origen), '');
                    IF v_origen IS NULL THEN
                        SELECT codigo_convocatoria INTO v_origen FROM convocatorias WHERE codigo_convocatoria <> v_codigo ORDER BY anio DESC LIMIT 1;
                    END IF;
                    SET v_sufijo = LEFT(REGEXP_REPLACE(v_codigo, '[^A-Z0-9]', ''), 8);

                    IF v_origen IS NOT NULL THEN
                        INSERT IGNORE INTO plantillas_reconocimientos (
                            codigo_plantilla, nombre_plantilla, codigo_tipo_documento, codigo_convocatoria,
                            version, codigo_plantilla_origen, ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                            color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                            texto_introductorio, texto_motivo, texto_legal_acreditacion,
                            nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                            nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                            algoritmo_firma, incluye_codigo_qr, url_validacion_base, activo, created_at, updated_at
                        )
                        SELECT
                            LEFT(CONCAT('PLT-', v_sufijo, '-', LEFT(codigo_tipo_documento, 12)), 40),
                            CONCAT(nombre_plantilla, ' (', p_anio, ')'),
                            codigo_tipo_documento,
                            v_codigo,
                            1,
                            LEFT(CONCAT('PLT-', v_sufijo, '-', LEFT(codigo_tipo_documento, 12)), 40),
                            ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                            color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                            texto_introductorio, texto_motivo, texto_legal_acreditacion,
                            nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                            nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                            algoritmo_firma, incluye_codigo_qr, url_validacion_base, 1, NOW(), NOW()
                        FROM plantillas_reconocimientos
                        WHERE codigo_convocatoria = v_origen AND activo = 1;
                    END IF;

                    SELECT * FROM vw_convocatorias_catalogo WHERE codigo_convocatoria = v_codigo;
                END
            SQL);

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
                        WHERE activo = 1 AND es_sandbox = 0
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
                        UPDATE convocatoria_cronograma
                        SET
                            fecha_inicio = COALESCE(TIMESTAMP(p_fecha_inicio_inscripcion, '00:00:00'), fecha_inicio),
                            fecha_fin = COALESCE(TIMESTAMP(p_fecha_cierre_inscripcion, '23:59:59'), fecha_fin),
                            updated_at = NOW()
                        WHERE codigo_convocatoria = v_codigo_conv
                          AND (codigo_cronograma IN ('HITO01', 'CRON2027-01') OR codigo_cronograma LIKE 'H1-%' OR orden = 1);
                    END IF;

                    IF p_fase1_inicio IS NOT NULL THEN
                        UPDATE convocatoria_cronograma
                        SET
                            fecha_inicio = p_fase1_inicio,
                            fecha_fin = COALESCE(p_fase1_fin, p_fase1_inicio),
                            updated_at = NOW()
                        WHERE codigo_convocatoria = v_codigo_conv
                          AND (codigo_cronograma IN ('HITO04', 'CRON2027-04') OR codigo_tipo_actividad = 'FASE1_LOCAL' OR orden = 4);

                        UPDATE fases_convocatoria
                        SET
                            fecha_inicio = p_fase1_inicio,
                            fecha_fin = COALESCE(p_fase1_fin, p_fase1_inicio)
                        WHERE codigo_convocatoria = v_codigo_conv
                          AND (codigo_fase = 'FASE1LOC' OR numero_fase = 1);
                    END IF;

                    IF p_fecha_evento IS NOT NULL THEN
                        UPDATE convocatoria_cronograma
                        SET
                            fecha_inicio = TIMESTAMP(p_fecha_evento, '08:00:00'),
                            fecha_fin = TIMESTAMP(DATE_ADD(p_fecha_evento, INTERVAL 1 DAY), '18:00:00'),
                            updated_at = NOW()
                        WHERE codigo_convocatoria = v_codigo_conv
                          AND (codigo_cronograma IN ('HITO06', 'CRON2027-06') OR codigo_tipo_actividad = 'GRAN_FINAL' OR orden = 6);

                        UPDATE fases_convocatoria
                        SET
                            fecha_inicio = TIMESTAMP(p_fecha_evento, '08:00:00'),
                            fecha_fin = TIMESTAMP(DATE_ADD(p_fecha_evento, INTERVAL 1 DAY), '17:00:00')
                        WHERE codigo_convocatoria = v_codigo_conv
                          AND (codigo_fase = 'FASE2FIN' OR numero_fase = 3);
                    END IF;
                END
            SQL);

            DB::statement('DROP TRIGGER IF EXISTS trg_cronograma_convocatoria_ai_sync');
            DB::statement('DROP TRIGGER IF EXISTS trg_cronograma_convocatoria_au_sync');
            DB::statement('DROP TABLE IF EXISTS convocatoria_hito');
            DB::statement('DROP TABLE IF EXISTS cronograma_convocatoria');
            DB::statement('DROP VIEW IF EXISTS cronograma_convocatoria');

            // Proyectar vista de compatibilidad cronograma_convocatoria desde convocatoria_cronograma
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE VIEW cronograma_convocatoria AS
                SELECT
                    cc.codigo_cronograma AS codigo_hito,
                    cc.codigo_convocatoria,
                    cc.orden,
                    COALESCE(cc.fecha_texto, DATE_FORMAT(cc.fecha_inicio, '%d/%m/%Y')) AS fecha_texto,
                    cc.fecha_inicio,
                    cc.fecha_fin,
                    cc.titulo_actividad AS actividad,
                    COALESCE(cc.sede_canal, cc.sede_o_enlace, '') AS sede_canal
                FROM convocatoria_cronograma cc
                WHERE cc.deleted_at IS NULL;
            SQL);
        }

        // 4. Convertir identidad_institucional en vista unificada proyectada desde perfil_institucional_itnn + convocatorias
        if (Schema::hasTable('identidad_institucional')) {
            DB::statement('DROP TABLE IF EXISTS identidad_institucional');
            DB::statement('DROP VIEW IF EXISTS identidad_institucional');

            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE VIEW identidad_institucional AS
                SELECT
                    'ITNN' AS codigo_institucion,
                    p.nombre_oficial,
                    COALESCE(p.nombre_corto, 'ITNN') AS siglas,
                    p.lema,
                    COALESCE(NULLIF(p.ruta_logo_principal, ''), '/img/logo_itnn.svg') AS ruta_logotipo_svg,
                    '/img/logo_itnn.webp' AS ruta_logotipo_webp,
                    COALESCE(NULLIF(p.ruta_logo_principal, ''), '/img/logo_itnn.png') AS ruta_logotipo_png,
                    CAST(200 AS UNSIGNED) AS dimension_ancho,
                    CAST(52 AS UNSIGNED) AS dimension_alto,
                    CONCAT_WS(', ', TRIM(CONCAT_WS(' ', p.calle, p.numero_exterior)), CONCAT('C.P. ', p.codigo_postal), p.municipio, p.estado, 'México.') AS direccion_fiscal,
                    COALESCE(p.telefono_principal, '3192330440') AS telefono_contacto,
                    p.correo_institucional AS correo_contacto,
                    p.sitio_web AS enlace_portal_oficial,
                    'https://www.plataformadetransparencia.org.mx' AS enlace_transparencia,
                    '@ITNNayaritOficial' AS redes_sociales_usuario,
                    CONCAT('© 2026-', YEAR(CURDATE()), ' ', p.nombre_oficial, ' • Tecnológico Nacional de México. Todos los derechos reservados.') AS texto_legal_derechos,
                    CAST(COALESCE((SELECT c.anio FROM convocatorias c WHERE c.activo = 1 AND c.es_sandbox = 0 ORDER BY c.anio DESC LIMIT 1), 2027) AS UNSIGNED) AS vigencia_anio,
                    1 AS activo,
                    p.created_at,
                    p.updated_at
                FROM vw_perfil_institucional_completo p
                UNION ALL
                SELECT
                    'RETO_IGUANA' AS codigo_institucion,
                    COALESCE(c.nombre, 'Olimpiada Regional del Conocimiento Reto Iguana 2027') AS nombre_oficial,
                    'RETO_IGUANA' AS siglas,
                    COALESCE(c.lema, 'Descubre tu talento, impulsa tu futuro') AS lema,
                    '/img/logo_reto_iguana_oficial.svg' AS ruta_logotipo_svg,
                    '/img/logo_reto_iguana_oficial.webp' AS ruta_logotipo_webp,
                    'images/logos/logo-reto-iguana.png' AS ruta_logotipo_png,
                    CAST(170 AS UNSIGNED) AS dimension_ancho,
                    CAST(48 AS UNSIGNED) AS dimension_alto,
                    CONCAT('Sede ITNN, ', COALESCE(p.municipio, 'Ruiz'), ', ', COALESCE(p.estado, 'Nayarit'), ', México.') AS direccion_fiscal,
                    COALESCE(p.telefono_principal, '3192330440') AS telefono_contacto,
                    COALESCE(c.correo_contacto, 'retoiguana@nortenayarit.tecnm.mx') AS correo_contacto,
                    '/convocatoria' AS enlace_portal_oficial,
                    'https://www.plataformadetransparencia.org.mx' AS enlace_transparencia,
                    '@ITNNayaritOficial' AS redes_sociales_usuario,
                    'Olimpiada del Conocimiento Reto Iguana • ITNN Tecnológico Nacional de México.' AS texto_legal_derechos,
                    CAST(COALESCE(c.anio, 2027) AS UNSIGNED) AS vigencia_anio,
                    1 AS activo,
                    NULL AS created_at,
                    NULL AS updated_at
                FROM convocatorias c
                LEFT JOIN vw_perfil_institucional_completo p ON p.clave_plantel = '18DIT0005W'
                WHERE c.codigo_convocatoria = (
                    SELECT c2.codigo_convocatoria
                    FROM convocatorias c2
                    WHERE c2.activo = 1 AND c2.es_sandbox = 0
                    ORDER BY c2.anio DESC
                    LIMIT 1
                );
            SQL);
        }
    }

    public function down(): void
    {
        // Consolidación irreversible orientada a tablas canónicas convocatoria_cronograma, estimulos_convocatoria y perfil_institucional_itnn
    }
};
