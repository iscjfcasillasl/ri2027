<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-151:
 * 1. Logotipo propio para los 7 planteles Demo Sandbox (excluyendo uso del logo del ITNN).
 * 2. Vista vw_inscripciones_ejes para ensamble automático de examen al activar cuenta de alumno (SP-Only).
 * 3. Vistas y SPs para el DataGrid de Imagen Institucional y Logos (editar/reemplazar/eliminar) por evento activo.
 * 4. SP sp_actualizar_fotografia_director_itnn para registrar fotografía/avatar de directores ITNN.
 * 5. Tablas normalizadas 5FN (sin AUTO_INCREMENT, sin ENUM, sin JSON) cat_bloques_plantilla,
 *    cat_alineaciones_diseno y plantilla_bloques_diseno + vista vw_plantilla_bloques_diseno +
 *    SP sp_guardar_bloque_diseno_plantilla para editor visual WYSIWYG fiel en impresión, PDF y adjunto.
 */
return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // 1. LOGOTIPO PROPIO PARA PLANTELES DEMO SANDBOX
        // =====================================================================
        $rutaLogoDemo = 'images/planteles/logo_plantel_demo_sandbox.png';
        $plantelesDemo = DB::select("SELECT clave_plantel FROM planteles_medio_superior WHERE clave_plantel LIKE '18DEMO%' OR clave_plantel LIKE 'DEMO%'");
        foreach ($plantelesDemo as $pl) {
            DB::statement('CALL sp_actualizar_logotipo_plantel(?, ?)', [
                (string) $pl->clave_plantel,
                $rutaLogoDemo,
            ]);
        }

        // =====================================================================
        // 2. VISTA SP-ONLY DE EJES POR INSCRIPCIÓN (ACTIVACIÓN -> EXAMEN)
        // =====================================================================
        DB::unprepared('DROP VIEW IF EXISTS vw_inscripciones_ejes');
        DB::unprepared("
            CREATE VIEW vw_inscripciones_ejes AS
            SELECT
                ie.folio_inscripcion,
                ie.codigo_eje,
                i.curp_alumno,
                i.clave_plantel,
                i.codigo_convocatoria,
                i.codigo_estado,
                ec.nombre AS nombre_eje
            FROM inscripciones_ejes ie
            INNER JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
            LEFT JOIN cat_ejes_conocimiento ec ON ec.codigo_eje = ie.codigo_eje
        ");

        // =====================================================================
        // 3. MEDIOS INSTITUCIONALES (DATAGRID TAB 2 · EDITAR / REEMPLAZAR / ELIMINAR)
        // =====================================================================
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_medio_institucional');
        DB::unprepared("
            CREATE VIEW vw_cat_tipos_medio_institucional AS
            SELECT cve_tipo_medio, nombre_tipo, es_activo
            FROM cat_tipos_medio_institucional
            WHERE es_activo = 1
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_medios_institucionales_catalogo');
        DB::unprepared("
            CREATE VIEW vw_medios_institucionales_catalogo AS
            SELECT
                m.id_medio,
                m.clave_plantel,
                m.cve_tipo_medio,
                COALESCE(tm.nombre_tipo, m.cve_tipo_medio) AS nombre_tipo_medio,
                m.nombre_archivo,
                m.ruta_archivo,
                m.tipo_mime,
                m.peso_bytes,
                m.texto_alternativo,
                m.es_principal,
                m.cve_estatus_perfil,
                m.curp_creador,
                m.created_at,
                m.updated_at
            FROM medios_institucionales m
            LEFT JOIN cat_tipos_medio_institucional tm ON tm.cve_tipo_medio = m.cve_tipo_medio
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_o_reemplazar_medio_institucional');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_o_reemplazar_medio_institucional(
                IN p_id_medio CHAR(36),
                IN p_clave_plantel VARCHAR(10),
                IN p_cve_tipo_medio VARCHAR(25),
                IN p_nombre_archivo VARCHAR(255),
                IN p_ruta_archivo VARCHAR(255),
                IN p_tipo_mime VARCHAR(100),
                IN p_peso_bytes INT UNSIGNED,
                IN p_texto_alternativo VARCHAR(255),
                IN p_es_principal TINYINT(1),
                IN p_curp_actor CHAR(18)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_tipo_rec VARCHAR(30) DEFAULT NULL;
                DECLARE v_ruta_efectiva VARCHAR(255);
                DECLARE v_next_ver INT DEFAULT 1;

                IF NOT EXISTS (SELECT 1 FROM cat_tipos_medio_institucional WHERE cve_tipo_medio = p_cve_tipo_medio) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de imagen institucional no existe en el catálogo oficial.';
                END IF;

                SELECT COUNT(*) INTO v_existe
                FROM medios_institucionales
                WHERE id_medio = p_id_medio AND clave_plantel = p_clave_plantel;

                IF p_es_principal = 1 THEN
                    UPDATE medios_institucionales
                    SET es_principal = 0, updated_at = NOW()
                    WHERE clave_plantel = p_clave_plantel
                      AND cve_tipo_medio = p_cve_tipo_medio
                      AND id_medio <> p_id_medio;
                END IF;

                IF v_existe > 0 THEN
                    UPDATE medios_institucionales
                    SET cve_tipo_medio = p_cve_tipo_medio,
                        nombre_archivo = COALESCE(NULLIF(TRIM(p_nombre_archivo), ''), nombre_archivo),
                        ruta_archivo = COALESCE(NULLIF(TRIM(p_ruta_archivo), ''), ruta_archivo),
                        tipo_mime = COALESCE(NULLIF(TRIM(p_tipo_mime), ''), tipo_mime),
                        peso_bytes = CASE WHEN p_peso_bytes > 0 THEN p_peso_bytes ELSE peso_bytes END,
                        texto_alternativo = COALESCE(NULLIF(TRIM(p_texto_alternativo), ''), texto_alternativo),
                        es_principal = p_es_principal,
                        cve_estatus_perfil = 'ACTIVO',
                        updated_at = NOW()
                    WHERE id_medio = p_id_medio AND clave_plantel = p_clave_plantel;
                ELSE
                    INSERT INTO medios_institucionales (
                        id_medio, clave_plantel, cve_tipo_medio, nombre_archivo,
                        ruta_archivo, tipo_mime, peso_bytes, texto_alternativo,
                        es_principal, cve_estatus_perfil, curp_creador, created_at, updated_at
                    ) VALUES (
                        p_id_medio, p_clave_plantel, p_cve_tipo_medio, p_nombre_archivo,
                        p_ruta_archivo, COALESCE(NULLIF(TRIM(p_tipo_mime), ''), 'image/png'),
                        COALESCE(p_peso_bytes, 0),
                        COALESCE(NULLIF(TRIM(p_texto_alternativo), ''), CONCAT('Imagen institucional: ', p_cve_tipo_medio)),
                        p_es_principal, 'ACTIVO', p_curp_actor, NOW(), NOW()
                    );
                END IF;

                SELECT ruta_archivo INTO v_ruta_efectiva
                FROM medios_institucionales
                WHERE id_medio = p_id_medio LIMIT 1;

                SET v_tipo_rec = CASE p_cve_tipo_medio
                    WHEN 'LOGO_PRINCIPAL' THEN 'LOGO_PRINCIPAL'
                    WHEN 'ISOTIPO' THEN 'ISOTIPO'
                    WHEN 'LOGO_SECUNDARIO' THEN 'LOGO_SECUNDARIO'
                    WHEN 'BANNER' THEN 'BANNER_PORTADA'
                    WHEN 'FAVICON' THEN 'FAVICON'
                    ELSE NULL
                END;

                IF v_tipo_rec IS NOT NULL AND v_ruta_efectiva IS NOT NULL AND v_ruta_efectiva <> '' THEN
                    SELECT COALESCE(MAX(version), 0) + 1 INTO v_next_ver
                    FROM institucional_recursos_graficos
                    WHERE clave_plantel = p_clave_plantel
                      AND codigo_tipo_recurso = v_tipo_rec;

                    UPDATE institucional_recursos_graficos
                    SET es_activo = 0
                    WHERE clave_plantel = p_clave_plantel
                      AND codigo_tipo_recurso = v_tipo_rec
                      AND es_activo = 1;

                    INSERT INTO institucional_recursos_graficos (
                        clave_plantel, codigo_tipo_recurso, version, ruta_archivo,
                        hash_sha256, es_activo, fecha_carga, curp_actor
                    ) VALUES (
                        p_clave_plantel,
                        v_tipo_rec,
                        v_next_ver,
                        v_ruta_efectiva,
                        SHA2(v_ruta_efectiva, 256),
                        1,
                        NOW(),
                        p_curp_actor
                    );
                END IF;

                IF p_cve_tipo_medio = 'FONDO_HERO' AND v_ruta_efectiva IS NOT NULL AND v_ruta_efectiva <> '' THEN
                    CALL sp_actualizar_fondo_hero(p_clave_plantel, v_ruta_efectiva);
                END IF;

                IF p_cve_tipo_medio = 'FIRMA_DIRECTOR' AND v_ruta_efectiva IS NOT NULL AND v_ruta_efectiva <> '' THEN
                    CALL sp_actualizar_firma_director(p_clave_plantel, v_ruta_efectiva);
                END IF;

                SELECT * FROM vw_medios_institucionales_catalogo WHERE id_medio = p_id_medio;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_medio_institucional');
        DB::unprepared("
            CREATE PROCEDURE sp_eliminar_medio_institucional(
                IN p_id_medio CHAR(36),
                IN p_clave_plantel VARCHAR(10)
            )
            BEGIN
                UPDATE medios_institucionales
                SET cve_estatus_perfil = 'INACTIVO',
                    es_principal = 0,
                    updated_at = NOW()
                WHERE id_medio = p_id_medio
                  AND clave_plantel = p_clave_plantel;

                SELECT ROW_COUNT() AS afectados;
            END
        ");

        // Asegurar los 6 recursos gráficos base del evento en curso para ITNN con rutas válidas
        $baseAssets = [
            ['id' => '11111111-18d1-4000-8000-000000000001', 'tipo' => 'LOGO_PRINCIPAL',    'nombre' => 'logo_itnn.png',                           'ruta' => 'images/logos/logo_itnn.png',                       'mime' => 'image/png', 'alt' => 'Logotipo Oficial ITNN'],
            ['id' => '11111111-18d1-4000-8000-000000000002', 'tipo' => 'ISOTIPO',           'nombre' => 'logo-reto-iguana.png',                    'ruta' => 'images/logos/logo-reto-iguana.png',                'mime' => 'image/png', 'alt' => 'Logotipo Oficial Reto Iguana'],
            ['id' => '11111111-18d1-4000-8000-000000000003', 'tipo' => 'LOGO_TECNM',        'nombre' => 'logo-tecnm.png',                          'ruta' => 'images/logos/logo-tecnm.png',                      'mime' => 'image/png', 'alt' => 'Logotipo Oficial TecNM'],
            ['id' => '11111111-18d1-4000-8000-000000000004', 'tipo' => 'BANNER',            'nombre' => 'banner_convocatoria_reto_iguana_2027.png','ruta' => 'img/banner_convocatoria_reto_iguana_2027.png',     'mime' => 'image/png', 'alt' => 'Banner Oficial Convocatoria'],
            ['id' => '11111111-18d1-4000-8000-000000000005', 'tipo' => 'FONDO_HERO',        'nombre' => 'building_itnn.png',                       'ruta' => 'img/building_itnn.png',                            'mime' => 'image/png', 'alt' => 'Fondo Hero del Portal ITNN'],
            ['id' => '11111111-18d1-4000-8000-000000000006', 'tipo' => 'FAVICON',           'nombre' => 'favicon.ico',                             'ruta' => 'favicon.ico',                                      'mime' => 'image/x-icon', 'alt' => 'Favicon Institucional'],
        ];

        // Desactivar registros antiguos de pruebas con rutas inexistentes de pruebas automatizadas
        DB::statement("
            UPDATE medios_institucionales
            SET cve_estatus_perfil = 'INACTIVO', es_principal = 0
            WHERE clave_plantel = '18DIT0005W'
              AND (nombre_archivo LIKE '%5fn%' OR nombre_archivo = 'logo_nuevo.png' OR ruta_archivo LIKE 'institucional/18DIT0002Z/%')
        ");

        foreach ($baseAssets as $a) {
            $existeTipoActivo = DB::selectOne(
                "SELECT id_medio FROM medios_institucionales WHERE clave_plantel = '18DIT0005W' AND cve_tipo_medio = ? AND cve_estatus_perfil = 'ACTIVO' AND es_principal = 1 LIMIT 1",
                [$a['tipo']]
            );
            if (! $existeTipoActivo) {
                $peso = is_file(public_path($a['ruta'])) ? (int) filesize(public_path($a['ruta'])) : 1024;
                DB::statement('CALL sp_actualizar_o_reemplazar_medio_institucional(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $a['id'],
                    '18DIT0005W',
                    $a['tipo'],
                    $a['nombre'],
                    $a['ruta'],
                    $a['mime'],
                    $peso,
                    $a['alt'],
                    1,
                    'ADMI010101HNNSXX01',
                ]);
            }
        }

        // =====================================================================
        // 4. SP DE FOTOGRAFÍA / AVATAR DE DIRECTOR ITNN (TAB 5)
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_fotografia_director_itnn');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_fotografia_director_itnn(
                IN p_clave_plantel CHAR(10),
                IN p_curp_director CHAR(18),
                IN p_fecha_inicio DATE,
                IN p_ruta_fotografia VARCHAR(255)
            )
            BEGIN
                IF NULLIF(TRIM(p_ruta_fotografia), '') IS NOT NULL THEN
                    UPDATE historial_directores_itnn
                    SET ruta_fotografia_director = TRIM(p_ruta_fotografia)
                    WHERE clave_plantel = p_clave_plantel
                      AND curp_director = p_curp_director
                      AND (p_fecha_inicio IS NULL OR fecha_inicio = p_fecha_inicio);
                END IF;
            END
        ");

        // =====================================================================
        // 5. DISEÑO VISUAL NORMALIZADO 5FN DE PLANTILLAS OFICIALES (CERO JSON / CERO ENUM / CERO AUTO_INCREMENT)
        // =====================================================================
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_bloques_plantilla (
                codigo_bloque VARCHAR(30) NOT NULL,
                nombre_bloque VARCHAR(120) NOT NULL,
                descripcion VARCHAR(255) NULL,
                orden_predeterminado TINYINT UNSIGNED NOT NULL DEFAULT 1,
                es_activo TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo_bloque)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_alineaciones_diseno (
                codigo_alineacion VARCHAR(15) NOT NULL,
                nombre_alineacion VARCHAR(40) NOT NULL,
                PRIMARY KEY (codigo_alineacion)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS plantilla_bloques_diseno (
                codigo_plantilla VARCHAR(40) NOT NULL,
                codigo_bloque VARCHAR(30) NOT NULL,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                visible TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                codigo_alineacion VARCHAR(15) NOT NULL DEFAULT 'CENTER',
                escala_fuente SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                margen_superior_mm SMALLINT NOT NULL DEFAULT 3,
                etiqueta_personalizada VARCHAR(255) NULL,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (codigo_plantilla, codigo_bloque),
                CONSTRAINT fk_pbd_plantilla FOREIGN KEY (codigo_plantilla)
                    REFERENCES plantillas_reconocimientos (codigo_plantilla)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_pbd_bloque FOREIGN KEY (codigo_bloque)
                    REFERENCES cat_bloques_plantilla (codigo_bloque)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_pbd_alineacion FOREIGN KEY (codigo_alineacion)
                    REFERENCES cat_alineaciones_diseno (codigo_alineacion)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            INSERT IGNORE INTO cat_alineaciones_diseno (codigo_alineacion, nombre_alineacion) VALUES
            ('LEFT', 'Izquierda'),
            ('CENTER', 'Centrado'),
            ('RIGHT', 'Derecha')
        ");

        DB::statement("
            INSERT IGNORE INTO cat_bloques_plantilla (codigo_bloque, nombre_bloque, descripcion, orden_predeterminado, es_activo) VALUES
            ('ENCABEZADO_LOGOS', 'Logotipos Institucionales', 'Cintillo superior con logos TecNM, ITNN y Reto Iguana', 1, 1),
            ('INSTITUCION_SEDE', 'Nombre de Institución y Sede', 'Encabezado Tecnológico Nacional de México / ITNN', 2, 1),
            ('ENCABEZADO_TEXTO', 'Leyenda Introductoria', 'Texto de otorgamiento previo al título', 3, 1),
            ('TITULO_DOCUMENTO', 'Título y Tipo de Documento', 'Nombre principal del reconocimiento, diploma o carta', 4, 1),
            ('DESTINATARIO', 'Nombre del Destinatario y CURP', 'Titular del documento, fotografía y folio de participante', 5, 1),
            ('MOTIVO_MERITO', 'Texto de Motivo y Mérito', 'Cuerpo principal descriptivo del logro o participación', 6, 1),
            ('PLANTEL_ADSCRIPCION', 'Plantel EMS y Subsistema', 'Escuela de procedencia, clave CCT y subsistema', 7, 1),
            ('TEXTO_LEGAL', 'Fundamento Legal y Fecha', 'Cláusula de acreditación reglamentaria y fecha/sede', 8, 1),
            ('FIRMAS_Y_QR', 'Firmas Autógrafas y Código QR', 'Firmante 1 (Dirección ITNN), Firmante 2 y QR verificable', 9, 1),
            ('PIE_VALIDACION', 'Libro Maestro y Pie Oficial', 'Registro de Libro/Hoja, Folio Oficial, URL y pie gráfico', 10, 1)
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_plantilla_bloques_diseno');
        DB::unprepared("
            CREATE VIEW vw_plantilla_bloques_diseno AS
            SELECT
                pbd.codigo_plantilla,
                pbd.codigo_bloque,
                cb.nombre_bloque,
                cb.descripcion AS descripcion_bloque,
                pbd.orden,
                pbd.visible,
                pbd.codigo_alineacion,
                pbd.escala_fuente,
                pbd.margen_superior_mm,
                pbd.etiqueta_personalizada,
                pbd.updated_at
            FROM plantilla_bloques_diseno pbd
            INNER JOIN cat_bloques_plantilla cb ON cb.codigo_bloque = pbd.codigo_bloque
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_bloque_diseno_plantilla');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_bloque_diseno_plantilla(
                IN p_codigo_plantilla VARCHAR(40),
                IN p_codigo_bloque VARCHAR(30),
                IN p_orden TINYINT UNSIGNED,
                IN p_visible TINYINT(1) UNSIGNED,
                IN p_codigo_alineacion VARCHAR(15),
                IN p_escala_fuente SMALLINT UNSIGNED,
                IN p_margen_superior_mm SMALLINT,
                IN p_etiqueta_personalizada VARCHAR(255)
            )
            BEGIN
                DECLARE v_alin VARCHAR(15);
                SET v_alin = UPPER(COALESCE(NULLIF(TRIM(p_codigo_alineacion), ''), 'CENTER'));
                IF NOT EXISTS (SELECT 1 FROM cat_alineaciones_diseno WHERE codigo_alineacion = v_alin) THEN
                    SET v_alin = 'CENTER';
                END IF;

                INSERT INTO plantilla_bloques_diseno (
                    codigo_plantilla, codigo_bloque, orden, visible,
                    codigo_alineacion, escala_fuente, margen_superior_mm, etiqueta_personalizada, updated_at
                ) VALUES (
                    p_codigo_plantilla,
                    p_codigo_bloque,
                    COALESCE(p_orden, 1),
                    IF(p_visible = 0, 0, 1),
                    v_alin,
                    LEAST(160, GREATEST(70, COALESCE(p_escala_fuente, 100))),
                    LEAST(30, GREATEST(0, COALESCE(p_margen_superior_mm, 3))),
                    NULLIF(TRIM(p_etiqueta_personalizada), ''),
                    NOW()
                )
                ON DUPLICATE KEY UPDATE
                    orden = VALUES(orden),
                    visible = VALUES(visible),
                    codigo_alineacion = VALUES(codigo_alineacion),
                    escala_fuente = VALUES(escala_fuente),
                    margen_superior_mm = VALUES(margen_superior_mm),
                    etiqueta_personalizada = VALUES(etiqueta_personalizada),
                    updated_at = NOW();
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_bloque_diseno_plantilla');
        DB::unprepared('DROP VIEW IF EXISTS vw_plantilla_bloques_diseno');
        DB::unprepared('DROP TABLE IF EXISTS plantilla_bloques_diseno');
        DB::unprepared('DROP TABLE IF EXISTS cat_alineaciones_diseno');
        DB::unprepared('DROP TABLE IF EXISTS cat_bloques_plantilla');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_fotografia_director_itnn');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_medio_institucional');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_o_reemplazar_medio_institucional');
        DB::unprepared('DROP VIEW IF EXISTS vw_medios_institucionales_catalogo');
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_medio_institucional');
        DB::unprepared('DROP VIEW IF EXISTS vw_inscripciones_ejes');
    }
};
