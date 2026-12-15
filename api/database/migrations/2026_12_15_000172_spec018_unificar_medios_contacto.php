<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * SPEC-018 (#2): Unificación relacional de medios de contacto y redes sociales del plantel ITNN:
 *   perfil_institucional_itnn ---> plantel_medios_contacto <--- cat_tipos_contacto
 *
 * - Cero ENUM, cero AUTO_INCREMENT (PK ULID CHAR(26)), CQRS estricto (vw_* + sp_*).
 * - Migra el 100 % de la información previa (sitio_web, correo_institucional, correo_soporte,
 *   perfil_telefonos_contacto y perfil_redes_sociales) sin pérdida de datos.
 * - Mantiene compatibilidad hacia atrás con perfil_institucional_itnn / perfil_telefonos_contacto / perfil_redes_sociales.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Catálogo de tipos de medio de contacto con icono Heroicon y regla de validación
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS cat_tipos_contacto (
                codigo_tipo_contacto VARCHAR(30) NOT NULL,
                nombre VARCHAR(80) NOT NULL,
                categoria VARCHAR(20) NOT NULL DEFAULT 'CONTACTO',
                icono_heroicon VARCHAR(60) NOT NULL DEFAULT 'globe-alt',
                tipo_validacion VARCHAR(20) NOT NULL DEFAULT 'URL',
                placeholder VARCHAR(160) NULL,
                orden SMALLINT UNSIGNED NOT NULL DEFAULT 10,
                activo TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (codigo_tipo_contacto),
                KEY idx_ctc_activo_orden (activo, orden)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $tipos = [
            ['PAGINA_WEB', 'Página Web',       'WEB',        'globe-alt',             'URL',        'https://nortenayarit.tecnm.mx',           1],
            ['EMAIL',      'Correo Electrónico','EMAIL',     'envelope',              'EMAIL',      'contacto@nortenayarit.tecnm.mx',          2],
            ['TELEFONO',   'Teléfono',         'TELEFONO',   'phone',                 'TELEFONO',   '3192330440',                              3],
            ['WHATSAPP',   'WhatsApp',         'TELEFONO',   'chat-bubble-left-right','WHATSAPP',   '3192330440',                              4],
            ['FACEBOOK',   'Facebook',         'RED_SOCIAL', 'share',                 'RED_SOCIAL', 'https://facebook.com/tecnmnortenayarit',  5],
            ['INSTAGRAM',  'Instagram',        'RED_SOCIAL', 'camera',                'RED_SOCIAL', 'https://instagram.com/itnortenayarit',    6],
            ['YOUTUBE',    'YouTube',          'RED_SOCIAL', 'play-circle',           'RED_SOCIAL', 'https://youtube.com/@ITNorteNayarit',     7],
            ['X_TWITTER',  'X (Twitter)',      'RED_SOCIAL', 'at-symbol',             'RED_SOCIAL', 'https://x.com/itnortenayarit',            8],
            ['TIKTOK',     'TikTok',           'RED_SOCIAL', 'musical-note',          'RED_SOCIAL', 'https://tiktok.com/@itnortenayarit',      9],
            ['LINKEDIN',   'LinkedIn',         'RED_SOCIAL', 'briefcase',             'RED_SOCIAL', 'https://linkedin.com/school/itnn',       10],
            ['GITHUB',     'GitHub',           'RED_SOCIAL', 'code-bracket',          'RED_SOCIAL', 'https://github.com/itnortenayarit',      11],
        ];

        foreach ($tipos as [$codigo, $nombre, $cat, $icono, $val, $ph, $orden]) {
            DB::statement(
                'INSERT INTO cat_tipos_contacto (codigo_tipo_contacto, nombre, categoria, icono_heroicon, tipo_validacion, placeholder, orden, activo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), categoria = VALUES(categoria), icono_heroicon = VALUES(icono_heroicon),
                 tipo_validacion = VALUES(tipo_validacion), placeholder = VALUES(placeholder), orden = VALUES(orden), activo = 1',
                [$codigo, $nombre, $cat, $icono, $val, $ph, $orden]
            );
        }

        // 2. Entidad unificada plantel_medios_contacto (PK ULID CHAR(26))
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS plantel_medios_contacto (
                id_medio_contacto CHAR(26) NOT NULL,
                clave_plantel CHAR(10) NOT NULL,
                codigo_tipo_contacto VARCHAR(30) NOT NULL,
                valor VARCHAR(255) NOT NULL,
                etiqueta VARCHAR(120) NULL,
                extension VARCHAR(15) NULL,
                es_principal TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                orden SMALLINT UNSIGNED NOT NULL DEFAULT 10,
                activo TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id_medio_contacto),
                UNIQUE KEY uq_pmc_plantel_tipo_valor (clave_plantel, codigo_tipo_contacto, valor(180)),
                KEY idx_pmc_plantel_activo_orden (clave_plantel, activo, orden),
                KEY fk_pmc_tipo_contacto (codigo_tipo_contacto),
                CONSTRAINT fk_pmc_plantel_itnn FOREIGN KEY (clave_plantel)
                    REFERENCES perfil_institucional_itnn (clave_plantel) ON UPDATE CASCADE,
                CONSTRAINT fk_pmc_tipo_contacto FOREIGN KEY (codigo_tipo_contacto)
                    REFERENCES cat_tipos_contacto (codigo_tipo_contacto) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        // 3. Migración sin pérdida de datos desde perfil_institucional_itnn, perfil_telefonos_contacto y perfil_redes_sociales
        $insertar = static function (
            string $clavePlantel,
            string $tipo,
            string $valor,
            ?string $etiqueta,
            ?string $extension,
            int $esPrincipal,
            int $orden
        ): void {
            $valorLimpio = trim($valor);
            if ($valorLimpio === '') {
                return;
            }
            $existe = DB::selectOne(
                'SELECT id_medio_contacto FROM plantel_medios_contacto WHERE clave_plantel = ? AND codigo_tipo_contacto = ? AND valor = ? LIMIT 1',
                [$clavePlantel, $tipo, $valorLimpio]
            );
            if ($existe) {
                return;
            }
            DB::insert(
                'INSERT INTO plantel_medios_contacto (id_medio_contacto, clave_plantel, codigo_tipo_contacto, valor, etiqueta, extension, es_principal, orden, activo, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())',
                [
                    (string) Str::ulid(),
                    $clavePlantel,
                    $tipo,
                    $valorLimpio,
                    $etiqueta !== null && trim($etiqueta) !== '' ? trim($etiqueta) : null,
                    $extension !== null && trim($extension) !== '' ? trim($extension) : null,
                    $esPrincipal,
                    $orden,
                ]
            );
        };

        $perfiles = DB::select('SELECT clave_plantel, sitio_web, correo_institucional, correo_soporte FROM perfil_institucional_itnn');
        foreach ($perfiles as $p) {
            $clave = (string) $p->clave_plantel;
            if (! empty($p->sitio_web)) {
                $insertar($clave, 'PAGINA_WEB', (string) $p->sitio_web, 'Sitio Web Oficial', null, 1, 1);
            }
            if (! empty($p->correo_institucional)) {
                $insertar($clave, 'EMAIL', (string) $p->correo_institucional, 'Correo Institucional', null, 1, 2);
            }
            if (! empty($p->correo_soporte)) {
                $insertar($clave, 'EMAIL', (string) $p->correo_soporte, 'Correo Soporte Técnico', null, 0, 3);
            }
        }

        $telefonos = DB::select(<<<'SQL'
            SELECT pt.clave_plantel, pt.codigo_tipo_telefono, pt.numero, pt.extension, pt.es_principal,
                   COALESCE(ct.nombre, pt.codigo_tipo_telefono) AS etiqueta_tel
            FROM perfil_telefonos_contacto pt
            LEFT JOIN cat_tipos_telefono ct ON ct.codigo_tipo_telefono = pt.codigo_tipo_telefono
        SQL);
        $ordenTel = 10;
        foreach ($telefonos as $t) {
            $tipo = strtoupper((string) $t->codigo_tipo_telefono) === 'WHATSAPP_INST' ? 'WHATSAPP' : 'TELEFONO';
            $insertar(
                (string) $t->clave_plantel,
                $tipo,
                (string) $t->numero,
                (string) $t->etiqueta_tel,
                $t->extension !== null ? (string) $t->extension : null,
                (int) $t->es_principal,
                $ordenTel++
            );
        }

        $redes = DB::select('SELECT clave_plantel, codigo_red_social, url_perfil, usuario_handle, es_oficial FROM perfil_redes_sociales');
        $ordenRed = 30;
        foreach ($redes as $r) {
            $codigoRed = strtoupper(trim((string) $r->codigo_red_social));
            $existeTipo = DB::selectOne('SELECT 1 AS ok FROM cat_tipos_contacto WHERE codigo_tipo_contacto = ? LIMIT 1', [$codigoRed]);
            if (! $existeTipo) {
                continue;
            }
            $insertar(
                (string) $r->clave_plantel,
                $codigoRed,
                (string) $r->url_perfil,
                $r->usuario_handle !== null ? (string) $r->usuario_handle : null,
                null,
                (int) ($r->es_oficial ?? 1),
                $ordenRed++
            );
        }

        // 4. Vistas CQRS
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_contacto');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_cat_tipos_contacto AS
            SELECT codigo_tipo_contacto, nombre, categoria, icono_heroicon, tipo_validacion, placeholder, orden, activo
            FROM cat_tipos_contacto
            WHERE activo = 1
            ORDER BY orden ASC, nombre ASC
        SQL);

        DB::unprepared('DROP VIEW IF EXISTS vw_plantel_medios_contacto');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_plantel_medios_contacto AS
            SELECT
                pmc.id_medio_contacto,
                pmc.clave_plantel,
                pmc.codigo_tipo_contacto,
                ctc.nombre AS nombre_tipo_contacto,
                ctc.categoria,
                ctc.icono_heroicon,
                ctc.tipo_validacion,
                ctc.placeholder,
                crs.icono_svg,
                pmc.valor,
                pmc.etiqueta,
                pmc.extension,
                pmc.es_principal,
                pmc.orden,
                pmc.activo,
                pmc.created_at,
                pmc.updated_at
            FROM plantel_medios_contacto pmc
            INNER JOIN cat_tipos_contacto ctc ON ctc.codigo_tipo_contacto = pmc.codigo_tipo_contacto
            LEFT JOIN cat_redes_sociales crs ON crs.codigo_red_social = pmc.codigo_tipo_contacto
            WHERE pmc.activo = 1
            ORDER BY ctc.orden ASC, pmc.es_principal DESC, pmc.orden ASC, pmc.updated_at DESC
        SQL);

        // 5. Procedimientos almacenados CQRS (escritura ACID + espejo de compatibilidad)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_plantel_medio_contacto_guardar');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_plantel_medio_contacto_guardar(
                IN p_id_medio_contacto CHAR(26),
                IN p_clave_plantel CHAR(10),
                IN p_codigo_tipo_contacto VARCHAR(30),
                IN p_valor VARCHAR(255),
                IN p_etiqueta VARCHAR(120),
                IN p_extension VARCHAR(15),
                IN p_es_principal TINYINT(1),
                IN p_orden SMALLINT UNSIGNED
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_categoria VARCHAR(20) DEFAULT 'CONTACTO';
                DECLARE v_id_efectivo CHAR(26);
                DECLARE v_id_previo CHAR(26) DEFAULT NULL;

                IF NOT EXISTS (SELECT 1 FROM cat_tipos_contacto WHERE codigo_tipo_contacto = p_codigo_tipo_contacto AND activo = 1) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de medio de contacto no existe en el catálogo oficial.';
                END IF;

                SELECT categoria INTO v_categoria
                FROM cat_tipos_contacto
                WHERE codigo_tipo_contacto = p_codigo_tipo_contacto
                LIMIT 1;

                SET v_id_efectivo = p_id_medio_contacto;

                SELECT COUNT(*) INTO v_existe
                FROM plantel_medios_contacto
                WHERE id_medio_contacto = v_id_efectivo
                  AND clave_plantel = p_clave_plantel;

                IF v_existe = 0 THEN
                    -- Si ya existía un registro (incluso inactivo) con la misma terna, reutilizamos su ID
                    SELECT id_medio_contacto INTO v_id_previo
                    FROM plantel_medios_contacto
                    WHERE clave_plantel = p_clave_plantel
                      AND codigo_tipo_contacto = p_codigo_tipo_contacto
                      AND valor = TRIM(p_valor)
                    LIMIT 1;

                    IF v_id_previo IS NOT NULL AND v_id_previo <> '' THEN
                        SET v_id_efectivo = v_id_previo;
                        SET v_existe = 1;
                    END IF;
                END IF;

                IF p_es_principal = 1 THEN
                    UPDATE plantel_medios_contacto
                    SET es_principal = 0, updated_at = NOW()
                    WHERE clave_plantel = p_clave_plantel
                      AND codigo_tipo_contacto = p_codigo_tipo_contacto
                      AND id_medio_contacto <> v_id_efectivo;
                END IF;

                IF v_existe > 0 THEN
                    UPDATE plantel_medios_contacto
                    SET codigo_tipo_contacto = p_codigo_tipo_contacto,
                        valor = TRIM(p_valor),
                        etiqueta = NULLIF(TRIM(COALESCE(p_etiqueta, '')), ''),
                        extension = NULLIF(TRIM(COALESCE(p_extension, '')), ''),
                        es_principal = COALESCE(p_es_principal, 0),
                        orden = COALESCE(p_orden, 10),
                        activo = 1,
                        updated_at = NOW()
                    WHERE id_medio_contacto = v_id_efectivo
                      AND clave_plantel = p_clave_plantel;
                ELSE
                    INSERT INTO plantel_medios_contacto (
                        id_medio_contacto, clave_plantel, codigo_tipo_contacto,
                        valor, etiqueta, extension, es_principal, orden, activo, created_at, updated_at
                    ) VALUES (
                        v_id_efectivo, p_clave_plantel, p_codigo_tipo_contacto,
                        TRIM(p_valor),
                        NULLIF(TRIM(COALESCE(p_etiqueta, '')), ''),
                        NULLIF(TRIM(COALESCE(p_extension, '')), ''),
                        COALESCE(p_es_principal, 0),
                        COALESCE(p_orden, 10),
                        1, NOW(), NOW()
                    );
                END IF;

                -- Espejo de compatibilidad hacia perfil_institucional_itnn y tablas históricas
                IF p_codigo_tipo_contacto = 'PAGINA_WEB' AND p_es_principal = 1 THEN
                    UPDATE perfil_institucional_itnn
                    SET sitio_web = TRIM(p_valor), fecha_actualizacion = NOW()
                    WHERE clave_plantel = p_clave_plantel;
                ELSEIF p_codigo_tipo_contacto = 'EMAIL' AND p_es_principal = 1 THEN
                    UPDATE perfil_institucional_itnn
                    SET correo_institucional = TRIM(p_valor), fecha_actualizacion = NOW()
                    WHERE clave_plantel = p_clave_plantel;
                ELSEIF v_categoria = 'RED_SOCIAL' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, usuario_handle, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, p_codigo_tipo_contacto, TRIM(p_valor), NULLIF(TRIM(COALESCE(p_etiqueta, '')), ''), 1, NOW())
                    ON DUPLICATE KEY UPDATE
                        url_perfil = VALUES(url_perfil),
                        usuario_handle = VALUES(usuario_handle),
                        es_oficial = 1;
                ELSEIF p_codigo_tipo_contacto IN ('TELEFONO', 'WHATSAPP') THEN
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (
                        p_clave_plantel,
                        IF(p_codigo_tipo_contacto = 'WHATSAPP', 'WHATSAPP_INST', IF(p_es_principal = 1, 'TEL_PRINCIPAL', 'TEL_SECUNDARIO')),
                        LEFT(TRIM(p_valor), 20),
                        NULLIF(LEFT(TRIM(COALESCE(p_extension, '')), 10), ''),
                        COALESCE(p_es_principal, 0),
                        NOW()
                    )
                    ON DUPLICATE KEY UPDATE
                        extension = VALUES(extension),
                        es_principal = VALUES(es_principal);
                END IF;

                SELECT * FROM vw_plantel_medios_contacto WHERE id_medio_contacto = v_id_efectivo LIMIT 1;
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_plantel_medio_contacto_eliminar');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_plantel_medio_contacto_eliminar(
                IN p_id_medio_contacto CHAR(26),
                IN p_clave_plantel CHAR(10)
            )
            BEGIN
                DECLARE v_tipo VARCHAR(30) DEFAULT NULL;
                DECLARE v_valor VARCHAR(255) DEFAULT NULL;

                SELECT codigo_tipo_contacto, valor INTO v_tipo, v_valor
                FROM plantel_medios_contacto
                WHERE id_medio_contacto = p_id_medio_contacto
                  AND clave_plantel = p_clave_plantel
                LIMIT 1;

                UPDATE plantel_medios_contacto
                SET activo = 0, updated_at = NOW()
                WHERE id_medio_contacto = p_id_medio_contacto
                  AND clave_plantel = p_clave_plantel;

                IF v_tipo IS NOT NULL THEN
                    DELETE FROM perfil_redes_sociales
                    WHERE clave_plantel = p_clave_plantel
                      AND codigo_red_social = v_tipo
                      AND url_perfil = v_valor;

                    IF v_tipo IN ('TELEFONO', 'WHATSAPP') THEN
                        DELETE FROM perfil_telefonos_contacto
                        WHERE clave_plantel = p_clave_plantel
                          AND numero = LEFT(v_valor, 20);
                    END IF;
                END IF;
            END
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_plantel_medio_contacto_eliminar');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_plantel_medio_contacto_guardar');
        DB::unprepared('DROP VIEW IF EXISTS vw_plantel_medios_contacto');
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_contacto');
        DB::unprepared('DROP TABLE IF EXISTS plantel_medios_contacto');
        DB::unprepared('DROP TABLE IF EXISTS cat_tipos_contacto');
    }
};
