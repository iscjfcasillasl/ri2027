<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function ulid26(string $seed = ''): string
    {
        $hex = strtoupper(substr(hash('sha256', $seed . microtime(true) . random_int(1, 999999)), 0, 24));
        return '01' . $hex;
    }

    public function up(): void
    {
        // =====================================================================
        // FASE B2.1: CONSOLIDACIÓN DE MEDIOS DE CONTACTO -> plantel_medios_contacto
        // =====================================================================

        if (Schema::hasTable('plantel_medios_contacto')) {
            // 1. Asegurar respaldo de telefonos legados dentro de plantel_medios_contacto
            if (Schema::hasTable('perfil_telefonos_contacto')) {
                $telefonos = DB::table('perfil_telefonos_contacto')->get();
                foreach ($telefonos as $t) {
                    $tipo = ($t->codigo_tipo_telefono === 'WHATSAPP_INST') ? 'WHATSAPP' : 'TELEFONO';
                    $etiqueta = match ($t->codigo_tipo_telefono) {
                        'TEL_DIRECCION' => 'Oficina de Dirección',
                        'TEL_PRINCIPAL' => 'Conmutador Principal',
                        'TEL_SOPORTE' => 'Mesa de Soporte / Ayuda',
                        'WHATSAPP_INST' => 'WhatsApp Institucional',
                        default => 'Línea Directa Alterna',
                    };
                    $valor = trim((string) $t->numero);
                    if ($valor === '') {
                        continue;
                    }
                    $existente = DB::table('plantel_medios_contacto')
                        ->where('clave_plantel', $t->clave_plantel)
                        ->where('codigo_tipo_contacto', $tipo)
                        ->where('valor', $valor)
                        ->first();

                    if (!$existente) {
                        DB::table('plantel_medios_contacto')->insert([
                            'id_medio_contacto'    => $this->ulid26($t->clave_plantel . $tipo . $valor),
                            'clave_plantel'        => $t->clave_plantel,
                            'codigo_tipo_contacto' => $tipo,
                            'valor'                => $valor,
                            'etiqueta'             => $etiqueta,
                            'extension'            => $t->extension,
                            'es_principal'         => (int) ($t->es_principal ?? 0),
                            'orden'                => ((int) ($t->es_principal ?? 0) === 1) ? 5 : 15,
                            'activo'               => 1,
                            'created_at'           => $t->fecha_registro ?? now(),
                            'updated_at'           => now(),
                        ]);
                    } elseif ((int) ($t->es_principal ?? 0) === 1 && (int) $existente->es_principal === 0) {
                        DB::table('plantel_medios_contacto')
                            ->where('id_medio_contacto', $existente->id_medio_contacto)
                            ->update([
                                'es_principal' => 1,
                                'extension'    => $existente->extension ?: $t->extension,
                                'activo'       => 1,
                                'updated_at'   => now(),
                            ]);
                    }
                }
            }

            // 2. Asegurar respaldo de redes sociales legadas en plantel_medios_contacto
            if (Schema::hasTable('perfil_redes_sociales')) {
                $redes = DB::table('perfil_redes_sociales')->get();
                foreach ($redes as $r) {
                    $tipo = strtoupper(trim((string) $r->codigo_red_social));
                    $valor = trim((string) $r->url_perfil);
                    if ($valor === '' || !DB::table('cat_tipos_contacto')->where('codigo_tipo_contacto', $tipo)->exists()) {
                        continue;
                    }
                    $existente = DB::table('plantel_medios_contacto')
                        ->where('clave_plantel', $r->clave_plantel)
                        ->where('codigo_tipo_contacto', $tipo)
                        ->where('valor', $valor)
                        ->first();

                    if (!$existente) {
                        DB::table('plantel_medios_contacto')->insert([
                            'id_medio_contacto'    => $this->ulid26($r->clave_plantel . $tipo . $valor),
                            'clave_plantel'        => $r->clave_plantel,
                            'codigo_tipo_contacto' => $tipo,
                            'valor'                => $valor,
                            'etiqueta'             => $r->usuario_handle,
                            'extension'            => null,
                            'es_principal'         => (int) ($r->es_oficial ?? 1),
                            'orden'                => 35,
                            'activo'               => 1,
                            'created_at'           => $r->fecha_registro ?? now(),
                            'updated_at'           => now(),
                        ]);
                    }
                }
            }

            // 3. Migrar convocatoria_contacto hacia plantel_medios_contacto del ITNN anfitrión
            if (Schema::hasTable('convocatoria_contacto')) {
                $itnnPlantel = DB::table('perfil_institucional_itnn')->value('clave_plantel') ?? '18DIT0005W';
                $contactosConv = DB::table('convocatoria_contacto')->get();
                foreach ($contactosConv as $cc) {
                    $correo = trim((string) ($cc->correo_electronico ?? ''));
                    if ($correo !== '') {
                        $exMail = DB::table('plantel_medios_contacto')
                            ->where('clave_plantel', $itnnPlantel)
                            ->where('codigo_tipo_contacto', 'EMAIL')
                            ->where('valor', $correo)
                            ->exists();
                        if (!$exMail) {
                            DB::table('plantel_medios_contacto')->insert([
                                'id_medio_contacto'    => $this->ulid26($itnnPlantel . 'EMAIL' . $correo),
                                'clave_plantel'        => $itnnPlantel,
                                'codigo_tipo_contacto' => 'EMAIL',
                                'valor'                => $correo,
                                'etiqueta'             => trim(($cc->departamento_o_rol ?? '') . ' · ' . ($cc->nombre_titular ?? ''), ' ·'),
                                'extension'            => null,
                                'es_principal'         => 0,
                                'orden'                => 20,
                                'activo'               => (int) ($cc->activo ?? 1),
                                'created_at'           => $cc->created_at ?? now(),
                                'updated_at'           => now(),
                            ]);
                        }
                    }
                    $telRaw = trim((string) ($cc->telefono ?? ''));
                    if ($telRaw !== '') {
                        $exTel = DB::table('plantel_medios_contacto')
                            ->where('clave_plantel', $itnnPlantel)
                            ->where('codigo_tipo_contacto', 'TELEFONO')
                            ->where('valor', $telRaw)
                            ->exists();
                        if (!$exTel) {
                            DB::table('plantel_medios_contacto')->insert([
                                'id_medio_contacto'    => $this->ulid26($itnnPlantel . 'TEL' . $telRaw),
                                'clave_plantel'        => $itnnPlantel,
                                'codigo_tipo_contacto' => 'TELEFONO',
                                'valor'                => $telRaw,
                                'etiqueta'             => $cc->departamento_o_rol ?? 'Coordinación General del Certamen',
                                'extension'            => null,
                                'es_principal'         => 0,
                                'orden'                => 22,
                                'activo'               => (int) ($cc->activo ?? 1),
                                'created_at'           => $cc->created_at ?? now(),
                                'updated_at'           => now(),
                            ]);
                        }
                    }
                }
            }
        }

        // 4. Redefinir vistas de compatibilidad proyectando exclusivamente desde plantel_medios_contacto
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_perfil_telefonos_contacto AS
            SELECT
                pmc.clave_plantel,
                CASE
                    WHEN pmc.codigo_tipo_contacto = 'WHATSAPP' THEN 'WHATSAPP_INST'
                    WHEN pmc.es_principal = 1 THEN 'TEL_PRINCIPAL'
                    WHEN COALESCE(pmc.etiqueta, '') LIKE '%Soporte%' THEN 'TEL_SOPORTE'
                    WHEN COALESCE(pmc.etiqueta, '') LIKE '%Direcci%' THEN 'TEL_DIRECCION'
                    ELSE 'TEL_SECUNDARIO'
                END AS codigo_tipo_telefono,
                COALESCE(NULLIF(pmc.etiqueta, ''), ctc.nombre) AS tipo_nombre,
                pmc.valor AS numero,
                pmc.extension,
                pmc.es_principal,
                pmc.created_at AS fecha_registro
            FROM plantel_medios_contacto pmc
            JOIN cat_tipos_contacto ctc ON ctc.codigo_tipo_contacto = pmc.codigo_tipo_contacto
            WHERE pmc.activo = 1
              AND pmc.codigo_tipo_contacto IN ('TELEFONO', 'WHATSAPP');
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_perfil_telefonos_detalle AS
            SELECT
                pmc.clave_plantel,
                CASE
                    WHEN pmc.codigo_tipo_contacto = 'WHATSAPP' THEN 'WHATSAPP_INST'
                    WHEN pmc.es_principal = 1 THEN 'TEL_PRINCIPAL'
                    WHEN COALESCE(pmc.etiqueta, '') LIKE '%Soporte%' THEN 'TEL_SOPORTE'
                    WHEN COALESCE(pmc.etiqueta, '') LIKE '%Direcci%' THEN 'TEL_DIRECCION'
                    ELSE 'TEL_SECUNDARIO'
                END AS codigo_tipo_telefono,
                COALESCE(NULLIF(pmc.etiqueta, ''), ctc.nombre) AS tipo_telefono,
                pmc.valor AS numero,
                pmc.extension,
                pmc.es_principal,
                pmc.created_at AS fecha_registro
            FROM plantel_medios_contacto pmc
            JOIN cat_tipos_contacto ctc ON ctc.codigo_tipo_contacto = pmc.codigo_tipo_contacto
            WHERE pmc.activo = 1
              AND pmc.codigo_tipo_contacto IN ('TELEFONO', 'WHATSAPP');
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_perfil_redes_sociales AS
            SELECT
                pmc.clave_plantel,
                pmc.codigo_tipo_contacto AS codigo_red_social,
                COALESCE(crs.nombre, ctc.nombre, pmc.codigo_tipo_contacto) AS red_nombre,
                crs.icono_svg,
                pmc.valor AS url_perfil,
                pmc.etiqueta AS usuario_handle,
                pmc.es_principal AS es_oficial,
                pmc.created_at AS fecha_registro
            FROM plantel_medios_contacto pmc
            JOIN cat_tipos_contacto ctc ON ctc.codigo_tipo_contacto = pmc.codigo_tipo_contacto
            LEFT JOIN cat_redes_sociales crs ON crs.codigo_red_social = pmc.codigo_tipo_contacto
            WHERE pmc.activo = 1
              AND ctc.categoria = 'RED_SOCIAL';
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_perfil_redes_sociales_detalle AS
            SELECT
                pmc.clave_plantel,
                pmc.codigo_tipo_contacto AS codigo_red_social,
                COALESCE(crs.nombre, ctc.nombre, pmc.codigo_tipo_contacto) AS nombre_red_social,
                pmc.valor AS url_perfil,
                pmc.etiqueta AS usuario_handle,
                pmc.es_principal AS es_oficial,
                crs.icono_svg,
                pmc.created_at AS fecha_registro
            FROM plantel_medios_contacto pmc
            JOIN cat_tipos_contacto ctc ON ctc.codigo_tipo_contacto = pmc.codigo_tipo_contacto
            LEFT JOIN cat_redes_sociales crs ON crs.codigo_red_social = pmc.codigo_tipo_contacto
            WHERE pmc.activo = 1
              AND ctc.categoria = 'RED_SOCIAL';
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_perfil_institucional_completo AS
            SELECT
                p.clave_plantel,
                p.nombre_oficial,
                p.nombre_corto,
                p.subsistema,
                p.tipo_institucion,
                p.lema,
                p.eslogan_campana,
                p.rfc_institucional,
                p.clave_institucional,
                p.descripcion,
                pr.ruta_logo_principal,
                pr.ruta_isotipo,
                pr.ruta_logo_secundario,
                pr.ruta_banner_portada,
                pr.ruta_favicon,
                p.sitio_web,
                p.correo_institucional,
                (SELECT pt.valor FROM plantel_medios_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.activo = 1 AND pt.codigo_tipo_contacto = 'TELEFONO' ORDER BY pt.es_principal DESC, pt.orden ASC LIMIT 1) AS telefono_principal,
                (SELECT pt.extension FROM plantel_medios_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.activo = 1 AND pt.codigo_tipo_contacto = 'TELEFONO' ORDER BY pt.es_principal DESC, pt.orden ASC LIMIT 1) AS extension_telefonica,
                (SELECT pt.valor FROM plantel_medios_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.activo = 1 AND pt.codigo_tipo_contacto = 'TELEFONO' AND pt.es_principal = 0 ORDER BY pt.orden ASC LIMIT 1) AS telefono_secundario,
                (SELECT pt.valor FROM plantel_medios_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.activo = 1 AND pt.codigo_tipo_contacto = 'TELEFONO' AND COALESCE(pt.etiqueta, '') LIKE '%Soporte%' LIMIT 1) AS telefono_soporte,
                p.correo_soporte,
                p.calle,
                p.numero_exterior,
                p.numero_interior,
                p.referencia_direccion,
                p.latitud,
                p.longitud,
                p.codigo_postal,
                p.id_asentamiento,
                COALESCE(geo.asentamiento, 'El Venado') AS colonia_comunidad,
                COALESCE(geo.asentamiento, 'El Venado') AS nombre_asentamiento,
                COALESCE(geo.tipo_asentamiento, 'Colonia') AS tipo_asentamiento,
                COALESCE(geo.municipio, 'Ruiz') AS municipio,
                COALESCE(geo.municipio, 'Ruiz') AS nombre_municipio,
                COALESCE(geo.estado, 'Nayarit') AS estado,
                COALESCE(geo.estado, 'Nayarit') AS nombre_estado,
                COALESCE(geo.ciudad, geo.municipio, 'Ruiz') AS ciudad,
                COALESCE(geo.zona, 'Rural') AS zona,
                geo.clave_municipio,
                geo.clave_estado,
                (SELECT h.curp_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1) AS curp_director,
                COALESCE((SELECT h.nombre_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1), 'M.C. José de Jesús Huerta Sandoval') AS director_nombre,
                COALESCE((SELECT h.cargo_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1), 'Director del Instituto Tecnológico del Norte de Nayarit') AS director_cargo,
                COALESCE((SELECT h.correo_institucional FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1), p.correo_institucional) AS director_correo,
                (SELECT pt.valor FROM plantel_medios_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.activo = 1 AND pt.codigo_tipo_contacto = 'TELEFONO' AND COALESCE(pt.etiqueta, '') LIKE '%Direcci%' LIMIT 1) AS director_telefono,
                (SELECT pt.extension FROM plantel_medios_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.activo = 1 AND pt.codigo_tipo_contacto = 'TELEFONO' AND COALESCE(pt.etiqueta, '') LIKE '%Direcci%' LIMIT 1) AS director_extension,
                (SELECT h.fecha_inicio FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1) AS director_fecha_inicio,
                (SELECT h.fecha_fin FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1) AS director_fecha_fin,
                (SELECT h.ruta_fotografia_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1) AS director_ruta_fotografia,
                COALESCE((SELECT h.ruta_firma_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1), 'images/firmas/firma_director_itnn.png') AS firma_director,
                p.fondo_hero_url,
                COALESCE((SELECT h.cve_estatus_cargo FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1), 'ACTIVO') AS cve_estatus_cargo,
                (SELECT rs.valor FROM plantel_medios_contacto rs WHERE rs.clave_plantel = p.clave_plantel AND rs.activo = 1 AND rs.codigo_tipo_contacto = 'FACEBOOK' LIMIT 1) AS red_facebook,
                (SELECT rs.valor FROM plantel_medios_contacto rs WHERE rs.clave_plantel = p.clave_plantel AND rs.activo = 1 AND rs.codigo_tipo_contacto = 'X_TWITTER' LIMIT 1) AS red_twitter_x,
                (SELECT rs.valor FROM plantel_medios_contacto rs WHERE rs.clave_plantel = p.clave_plantel AND rs.activo = 1 AND rs.codigo_tipo_contacto = 'INSTAGRAM' LIMIT 1) AS red_instagram,
                (SELECT rs.valor FROM plantel_medios_contacto rs WHERE rs.clave_plantel = p.clave_plantel AND rs.activo = 1 AND rs.codigo_tipo_contacto = 'YOUTUBE' LIMIT 1) AS red_youtube,
                (SELECT rs.valor FROM plantel_medios_contacto rs WHERE rs.clave_plantel = p.clave_plantel AND rs.activo = 1 AND rs.codigo_tipo_contacto = 'TIKTOK' LIMIT 1) AS red_tiktok,
                (SELECT rs.valor FROM plantel_medios_contacto rs JOIN cat_tipos_contacto tc ON tc.codigo_tipo_contacto = rs.codigo_tipo_contacto WHERE rs.clave_plantel = p.clave_plantel AND rs.activo = 1 AND tc.categoria = 'RED_SOCIAL' AND rs.codigo_tipo_contacto NOT IN ('FACEBOOK','X_TWITTER','INSTAGRAM','YOUTUBE','TIKTOK') LIMIT 1) AS red_otros,
                p.cve_estatus_perfil,
                (SELECT pia.curp_actor FROM perfil_institucional_actores pia WHERE pia.clave_plantel = p.clave_plantel AND pia.cve_rol_actor = 'CREADOR' LIMIT 1) AS curp_creador,
                (SELECT pia.curp_actor FROM perfil_institucional_actores pia WHERE pia.clave_plantel = p.clave_plantel AND pia.cve_rol_actor = 'ACTUALIZADOR' LIMIT 1) AS curp_actualizador,
                (SELECT pia.curp_actor FROM perfil_institucional_actores pia WHERE pia.clave_plantel = p.clave_plantel AND pia.cve_rol_actor = 'APROBADOR' LIMIT 1) AS curp_aprobador,
                (SELECT pia.fecha_evento FROM perfil_institucional_actores pia WHERE pia.clave_plantel = p.clave_plantel AND pia.cve_rol_actor = 'APROBADOR' LIMIT 1) AS fecha_aprobacion,
                p.created_at,
                p.updated_at,
                cep.nombre_estatus AS estatus_perfil_descripcion,
                COALESCE((SELECT ecd.nombre_estatus FROM historial_directores_itnn h JOIN cat_estatus_cargo_director ecd ON ecd.cve_estatus_cargo = h.cve_estatus_cargo WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1), 'En Funciones (Titular)') AS estatus_cargo_descripcion
            FROM perfil_institucional_itnn p
            JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            LEFT JOIN vw_perfil_institucional_recursos pr ON pr.clave_plantel = p.clave_plantel
            LEFT JOIN vista_consulta_codigo_postal geo ON geo.id_asentamiento = p.id_asentamiento AND geo.codigo_postal = p.codigo_postal;
        SQL);

        // 5. Reescribir SPs de contactos y perfil institucional para operar únicamente sobre plantel_medios_contacto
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
                DECLARE v_id_efectivo CHAR(26);
                DECLARE v_id_previo CHAR(26) DEFAULT NULL;

                IF NOT EXISTS (SELECT 1 FROM cat_tipos_contacto WHERE codigo_tipo_contacto = p_codigo_tipo_contacto AND activo = 1) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de medio de contacto no existe en el catálogo oficial.';
                END IF;

                SET v_id_efectivo = p_id_medio_contacto;

                SELECT COUNT(*) INTO v_existe
                FROM plantel_medios_contacto
                WHERE id_medio_contacto = v_id_efectivo
                  AND clave_plantel = p_clave_plantel;

                IF v_existe = 0 THEN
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

                IF p_codigo_tipo_contacto = 'PAGINA_WEB' AND p_es_principal = 1 THEN
                    UPDATE perfil_institucional_itnn
                    SET sitio_web = TRIM(p_valor), updated_at = NOW()
                    WHERE clave_plantel = p_clave_plantel;
                ELSEIF p_codigo_tipo_contacto = 'EMAIL' AND p_es_principal = 1 THEN
                    UPDATE perfil_institucional_itnn
                    SET correo_institucional = TRIM(p_valor), updated_at = NOW()
                    WHERE clave_plantel = p_clave_plantel;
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
                UPDATE plantel_medios_contacto
                SET activo = 0, updated_at = NOW()
                WHERE id_medio_contacto = p_id_medio_contacto
                  AND clave_plantel = p_clave_plantel;
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_agregar_telefono_institucional');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_agregar_telefono_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_tipo VARCHAR(30),
                IN p_numero VARCHAR(20),
                IN p_extension VARCHAR(10),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                DECLARE v_tipo VARCHAR(30);
                DECLARE v_etiqueta VARCHAR(120);
                DECLARE v_id CHAR(26);

                SET v_tipo = IF(UPPER(TRIM(p_codigo_tipo)) = 'WHATSAPP_INST', 'WHATSAPP', 'TELEFONO');
                SET v_etiqueta = CASE UPPER(TRIM(p_codigo_tipo))
                    WHEN 'TEL_DIRECCION' THEN 'Oficina de Dirección'
                    WHEN 'TEL_PRINCIPAL' THEN 'Conmutador Principal'
                    WHEN 'TEL_SOPORTE' THEN 'Mesa de Soporte / Ayuda'
                    WHEN 'WHATSAPP_INST' THEN 'WhatsApp Institucional'
                    ELSE 'Línea Directa Alterna'
                END;

                IF p_es_principal = 1 THEN
                    UPDATE plantel_medios_contacto
                    SET es_principal = 0, updated_at = NOW()
                    WHERE clave_plantel = p_clave_plantel AND codigo_tipo_contacto IN ('TELEFONO', 'WHATSAPP');
                END IF;

                SET v_id = UPPER(LEFT(REPLACE(UUID(), '-', ''), 26));

                INSERT INTO plantel_medios_contacto (
                    id_medio_contacto, clave_plantel, codigo_tipo_contacto, valor, etiqueta, extension, es_principal, orden, activo, created_at, updated_at
                ) VALUES (
                    v_id, p_clave_plantel, v_tipo, TRIM(p_numero), v_etiqueta, NULLIF(TRIM(p_extension), ''), COALESCE(p_es_principal, 0),
                    IF(COALESCE(p_es_principal, 0) = 1, 5, 15), 1, NOW(), NOW()
                ) ON DUPLICATE KEY UPDATE
                    etiqueta = VALUES(etiqueta),
                    extension = VALUES(extension),
                    es_principal = VALUES(es_principal),
                    activo = 1,
                    updated_at = NOW();
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_telefono_institucional');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_eliminar_telefono_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_tipo VARCHAR(30),
                IN p_numero VARCHAR(20)
            )
            BEGIN
                DELETE FROM plantel_medios_contacto
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_contacto IN ('TELEFONO', 'WHATSAPP')
                  AND valor = TRIM(p_numero);
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_telefono_plantel');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_guardar_telefono_plantel(
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_tipo_telefono VARCHAR(30),
                IN p_numero VARCHAR(20),
                IN p_extension VARCHAR(10),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                CALL sp_agregar_telefono_institucional(p_clave_plantel, p_codigo_tipo_telefono, p_numero, p_extension, p_es_principal);

                SELECT * FROM vw_perfil_telefonos_detalle
                WHERE clave_plantel = p_clave_plantel
                  AND numero = TRIM(p_numero)
                LIMIT 1;
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_telefono_plantel');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_eliminar_telefono_plantel(
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_tipo_telefono VARCHAR(30),
                IN p_numero VARCHAR(20)
            )
            BEGIN
                DELETE FROM plantel_medios_contacto
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_contacto IN ('TELEFONO', 'WHATSAPP')
                  AND valor = TRIM(p_numero);
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_red_social_institucional');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_guardar_red_social_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_red VARCHAR(30),
                IN p_url_perfil VARCHAR(255),
                IN p_handle VARCHAR(100)
            )
            BEGIN
                DECLARE v_tipo VARCHAR(30);
                DECLARE v_id CHAR(26);
                SET v_tipo = UPPER(TRIM(p_codigo_red));
                SET v_id = UPPER(LEFT(REPLACE(UUID(), '-', ''), 26));

                INSERT INTO plantel_medios_contacto (
                    id_medio_contacto, clave_plantel, codigo_tipo_contacto, valor, etiqueta, es_principal, orden, activo, created_at, updated_at
                ) VALUES (
                    v_id, p_clave_plantel, v_tipo, TRIM(p_url_perfil), NULLIF(TRIM(p_handle), ''), 1, 30, 1, NOW(), NOW()
                ) ON DUPLICATE KEY UPDATE
                    valor = VALUES(valor),
                    etiqueta = COALESCE(VALUES(etiqueta), etiqueta),
                    es_principal = 1,
                    activo = 1,
                    updated_at = NOW();
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_red_social_institucional');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_eliminar_red_social_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_red VARCHAR(30)
            )
            BEGIN
                DELETE FROM plantel_medios_contacto
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_contacto = UPPER(TRIM(p_codigo_red));
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_red_social_plantel');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_guardar_red_social_plantel(
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_red_social VARCHAR(30),
                IN p_url_perfil VARCHAR(255),
                IN p_usuario_handle VARCHAR(100),
                IN p_es_oficial TINYINT(1)
            )
            BEGIN
                DECLARE v_tipo VARCHAR(30);
                DECLARE v_id_ex CHAR(26) DEFAULT NULL;
                SET v_tipo = UPPER(TRIM(p_codigo_red_social));

                SELECT id_medio_contacto INTO v_id_ex
                FROM plantel_medios_contacto
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_contacto = v_tipo
                LIMIT 1;

                IF v_id_ex IS NOT NULL THEN
                    UPDATE plantel_medios_contacto
                    SET valor = TRIM(p_url_perfil),
                        etiqueta = NULLIF(TRIM(COALESCE(p_usuario_handle, '')), ''),
                        es_principal = COALESCE(p_es_oficial, 1),
                        activo = 1,
                        updated_at = NOW()
                    WHERE id_medio_contacto = v_id_ex;
                ELSE
                    INSERT INTO plantel_medios_contacto (
                        id_medio_contacto, clave_plantel, codigo_tipo_contacto, valor, etiqueta, es_principal, orden, activo, created_at, updated_at
                    ) VALUES (
                        UPPER(LEFT(REPLACE(UUID(), '-', ''), 26)),
                        p_clave_plantel,
                        v_tipo,
                        TRIM(p_url_perfil),
                        NULLIF(TRIM(COALESCE(p_usuario_handle, '')), ''),
                        COALESCE(p_es_oficial, 1),
                        30, 1, NOW(), NOW()
                    );
                END IF;

                SELECT * FROM vw_perfil_redes_sociales_detalle
                WHERE clave_plantel = p_clave_plantel AND codigo_red_social = v_tipo
                LIMIT 1;
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_red_social_plantel');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_eliminar_red_social_plantel(
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_red_social VARCHAR(30)
            )
            BEGIN
                DELETE FROM plantel_medios_contacto
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_contacto = UPPER(TRIM(p_codigo_red_social));
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_perfil_institucional');
        DB::unprepared(<<<'SQL'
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
                        nombre_oficial       = p_nombre_oficial,
                        nombre_corto         = p_nombre_corto,
                        subsistema           = p_subsistema,
                        tipo_institucion     = p_tipo_institucion,
                        lema                 = p_lema,
                        eslogan_campana      = p_eslogan_campana,
                        rfc_institucional    = p_rfc_institucional,
                        clave_institucional  = p_clave_institucional,
                        descripcion          = p_descripcion,
                        sitio_web            = p_sitio_web,
                        correo_institucional = p_correo_institucional,
                        correo_soporte       = p_correo_soporte,
                        calle                = p_calle,
                        numero_exterior      = p_numero_exterior,
                        numero_interior      = p_numero_interior,
                        codigo_postal        = v_cp,
                        id_asentamiento      = v_asenta,
                        referencia_direccion = p_referencia_direccion,
                        latitud              = p_latitud,
                        longitud             = p_longitud,
                        cve_estatus_perfil   = COALESCE(NULLIF(TRIM(p_cve_estatus_perfil), ''), 'ACTIVO'),
                        updated_at           = NOW()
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
                    CALL sp_agregar_telefono_institucional(p_clave_plantel, 'TEL_PRINCIPAL', p_telefono_principal, p_extension_telefonica, 1);
                END IF;
                IF p_telefono_secundario IS NOT NULL AND TRIM(p_telefono_secundario) <> '' THEN
                    CALL sp_agregar_telefono_institucional(p_clave_plantel, 'TEL_SECUNDARIO', p_telefono_secundario, NULL, 0);
                END IF;
                IF p_telefono_soporte IS NOT NULL AND TRIM(p_telefono_soporte) <> '' THEN
                    CALL sp_agregar_telefono_institucional(p_clave_plantel, 'TEL_SOPORTE', p_telefono_soporte, NULL, 0);
                END IF;
                IF p_director_telefono IS NOT NULL AND TRIM(p_director_telefono) <> '' THEN
                    CALL sp_agregar_telefono_institucional(p_clave_plantel, 'TEL_DIRECCION', p_director_telefono, p_director_extension, 0);
                END IF;

                IF p_red_facebook IS NOT NULL AND TRIM(p_red_facebook) <> '' THEN
                    CALL sp_guardar_red_social_institucional(p_clave_plantel, 'FACEBOOK', p_red_facebook, NULL);
                END IF;
                IF p_red_twitter_x IS NOT NULL AND TRIM(p_red_twitter_x) <> '' THEN
                    CALL sp_guardar_red_social_institucional(p_clave_plantel, 'X_TWITTER', p_red_twitter_x, NULL);
                END IF;
                IF p_red_instagram IS NOT NULL AND TRIM(p_red_instagram) <> '' THEN
                    CALL sp_guardar_red_social_institucional(p_clave_plantel, 'INSTAGRAM', p_red_instagram, NULL);
                END IF;
                IF p_red_youtube IS NOT NULL AND TRIM(p_red_youtube) <> '' THEN
                    CALL sp_guardar_red_social_institucional(p_clave_plantel, 'YOUTUBE', p_red_youtube, NULL);
                END IF;
                IF p_red_tiktok IS NOT NULL AND TRIM(p_red_tiktok) <> '' THEN
                    CALL sp_guardar_red_social_institucional(p_clave_plantel, 'TIKTOK', p_red_tiktok, NULL);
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
        SQL);

        DB::statement('DROP TABLE IF EXISTS convocatoria_contacto');
        DB::statement('DROP TABLE IF EXISTS perfil_telefonos_contacto');
        DB::statement('DROP TABLE IF EXISTS perfil_redes_sociales');

        // =====================================================================
        // FASE B2.2: CONSOLIDACIÓN DE PUBLICACIONES -> pub_publicaciones
        // =====================================================================

        if (Schema::hasTable('noticias_comunicados') && Schema::hasTable('pub_publicaciones')) {
            $curpFallback = DB::table('historial_directores_itnn')->where('vigente', 'S')->value('curp_director')
                ?? DB::table('personas')->value('curp');

            $noticias = DB::table('noticias_comunicados')->whereNull('deleted_at')->get();
            foreach ($noticias as $n) {
                $yaExiste = DB::table('pub_publicaciones')
                    ->where('content_schema_json', 'like', '%"codigo_legacy":"' . $n->codigo_noticia . '"%')
                    ->exists();
                if ($yaExiste) {
                    continue;
                }

                $esComunicado = str_contains((string) $n->codigo_noticia, 'ACAD')
                    || str_contains((string) $n->codigo_noticia, 'PLAN');
                $tipoCod = $esComunicado ? 'COMUNICADO_ACADEMICO' : 'NOTICIA_EVENTO';
                $comboId = $esComunicado ? '01JPUBC0MB0ACAD00000000002' : '01JPUBC0MB0NOTI00000000003';
                $creadoPor = DB::table('personas')->where('curp', $n->curp_autor)->value('curp') ?? $curpFallback;
                $deptoCod = DB::table('cat_roles')->where('codigo_rol', $n->codigo_departamento)->value('codigo_rol') ?? 'DIR_ITNN';
                $resumenCorto = mb_substr((string) ($n->resumen ?? ''), 0, 395);

                $schemaJson = json_encode([
                    'schema_version' => '1.2',
                    'meta'           => [
                        'codigo_legacy'              => (string) $n->codigo_noticia,
                        'slug'                       => strtolower((string) $n->codigo_noticia),
                        'portada_url'                => ltrim((string) ($n->imagen_portada ?? ''), '/'),
                        'es_destacada'               => (int) ($n->es_destacada ?? 0),
                        'nombre_departamento_legacy' => (string) ($n->nombre_departamento ?? ''),
                        'curp_autor_legacy'          => (string) ($n->curp_autor ?? ''),
                        'aplicar_marco_oficial'      => true,
                    ],
                    'bloques' => [
                        [
                            'id'   => 'b1',
                            'tipo' => 'PARRAFO',
                            'html' => (string) ($n->contenido ?? ''),
                        ],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                DB::table('pub_publicaciones')->insert([
                    'id'                      => $this->ulid26('PUBLEGACY_' . $n->codigo_noticia),
                    'codigo_convocatoria'     => $n->codigo_convocatoria,
                    'tipo_publicacion_cod'    => $tipoCod,
                    'combo_id'                => $comboId,
                    'audiencia_cod'           => 'TODOS_PUBLICO',
                    'estado_cod'              => ($n->codigo_estado === 'PUBLICADA') ? 'PUBLICADA' : 'BORRADOR',
                    'mostrar_en_landing_home' => ($n->codigo_estado === 'PUBLICADA') ? 1 : 0,
                    'enviar_correo_privado'   => 0,
                    'departamento_emisor_cod' => $deptoCod,
                    'titulo'                  => mb_substr((string) $n->titulo, 0, 220),
                    'subtitulo'               => null,
                    'resumen_corto'           => $resumenCorto,
                    'content_schema_json'     => $schemaJson,
                    'creado_por_curp'         => $creadoPor,
                    'aprobado_por_curp'       => $creadoPor,
                    'publicado_at'            => $n->fecha_publicacion ?? $n->created_at ?? now(),
                    'vigente_hasta_at'        => null,
                    'created_at'              => $n->created_at ?? now(),
                    'updated_at'              => $n->updated_at ?? now(),
                ]);
            }

            // Re-apuntar noticias_reacciones y noticias_comentarios hacia pub_publicaciones(id)
            if (Schema::hasTable('noticias_reacciones')) {
                $fkExiste = DB::selectOne("
                    SELECT CONSTRAINT_NAME
                    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'noticias_reacciones'
                      AND CONSTRAINT_NAME = 'fk_noticias_reacciones_noticia'
                ");
                if ($fkExiste) {
                    DB::statement('ALTER TABLE noticias_reacciones DROP FOREIGN KEY fk_noticias_reacciones_noticia');
                }
                DB::statement('UPDATE noticias_reacciones r JOIN pub_publicaciones p ON JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, "$.meta.codigo_legacy")) = r.codigo_noticia SET r.codigo_noticia = p.id');
                DB::statement('ALTER TABLE noticias_reacciones MODIFY codigo_noticia CHAR(26) NOT NULL');
                DB::statement('ALTER TABLE noticias_reacciones ADD CONSTRAINT fk_noticias_reacciones_noticia FOREIGN KEY (codigo_noticia) REFERENCES pub_publicaciones(id) ON DELETE CASCADE ON UPDATE CASCADE');
            }

            if (Schema::hasTable('noticias_comentarios')) {
                DB::statement('UPDATE noticias_comentarios c JOIN pub_publicaciones p ON JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, "$.meta.codigo_legacy")) = c.codigo_noticia SET c.codigo_noticia = p.id');
                DB::statement('ALTER TABLE noticias_comentarios MODIFY codigo_noticia CHAR(26) NOT NULL');
                $fkComExiste = DB::selectOne("
                    SELECT CONSTRAINT_NAME
                    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'noticias_comentarios'
                      AND CONSTRAINT_NAME = 'fk_comentarios_publicacion'
                ");
                if (!$fkComExiste) {
                    DB::statement('ALTER TABLE noticias_comentarios ADD CONSTRAINT fk_comentarios_publicacion FOREIGN KEY (codigo_noticia) REFERENCES pub_publicaciones(id) ON DELETE CASCADE ON UPDATE CASCADE');
                }
            }
        }

        // Proyectar vistas de noticias desde pub_publicaciones
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_noticias_comunicados_vigentes AS
            SELECT
                COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, '$.meta.codigo_legacy')), ''), p.id) AS codigo_noticia,
                p.codigo_convocatoria,
                COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, '$.meta.curp_autor_legacy')), ''), p.creado_por_curp) AS curp_autor,
                CONCAT_WS(' ', per.nombre, per.primer_apellido, per.segundo_apellido) AS nombre_autor,
                p.departamento_emisor_cod AS codigo_departamento,
                COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, '$.meta.nombre_departamento_legacy')), ''), r.nombre, p.departamento_emisor_cod) AS nombre_departamento,
                p.titulo,
                COALESCE(p.resumen_corto, p.subtitulo, '') AS resumen,
                COALESCE(
                    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, '$.bloques[0].html')), ''),
                    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, '$.bloques[0].texto')), ''),
                    p.resumen_corto,
                    ''
                ) AS contenido,
                NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, '$.meta.portada_url')), '') AS imagen_portada,
                p.estado_cod AS codigo_estado,
                COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(p.content_schema_json, '$.meta.es_destacada')) AS UNSIGNED), 1) AS es_destacada,
                COALESCE(p.publicado_at, p.created_at) AS fecha_publicacion,
                p.created_at,
                (SELECT COUNT(*) FROM noticias_reacciones nr WHERE nr.codigo_noticia = p.id) AS total_reacciones,
                (SELECT COUNT(*) FROM noticias_comentarios nc WHERE nc.codigo_noticia = p.id AND nc.activo = 1 AND nc.deleted_at IS NULL) AS total_comentarios
            FROM pub_publicaciones p
            LEFT JOIN personas per ON per.curp = p.creado_por_curp
            LEFT JOIN cat_roles r ON r.codigo_rol = p.departamento_emisor_cod
            WHERE p.deleted_at IS NULL
              AND p.estado_cod = 'PUBLICADA'
              AND p.mostrar_en_landing_home = 1
              AND p.audiencia_cod = 'TODOS_PUBLICO'
              AND COALESCE(p.publicado_at, p.created_at) <= CURRENT_TIMESTAMP()
              AND p.codigo_convocatoria = (
                  SELECT c.codigo_convocatoria
                  FROM convocatorias c
                  WHERE c.activo = 1 AND c.es_sandbox = 0
                  ORDER BY c.anio DESC
                  LIMIT 1
              )
            ORDER BY COALESCE(p.publicado_at, p.created_at) DESC;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_noticias_comentarios_vigentes AS
            SELECT
                c.codigo_comentario,
                COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(pub.content_schema_json, '$.meta.codigo_legacy')), ''), pub.id) AS codigo_noticia,
                c.codigo_convocatoria,
                c.curp_estudiante,
                CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_estudiante,
                ca.avatar_url,
                ia.clave_plantel,
                COALESCE(pl.nombre_plantel, ia.clave_plantel, 'Plantel Acreditado') AS nombre_plantel,
                COALESCE(pl.siglas_subsistema, 'EMS') AS siglas_subsistema,
                c.comentario,
                c.me_gusta_contador,
                c.created_at
            FROM noticias_comentarios c
            JOIN pub_publicaciones pub ON pub.id = c.codigo_noticia
            JOIN personas p ON p.curp = c.curp_estudiante
            LEFT JOIN cuentas_acceso ca ON ca.curp = c.curp_estudiante
            LEFT JOIN vw_inscripciones_aspirantes ia ON ia.curp_alumno = c.curp_estudiante AND ia.codigo_convocatoria = c.codigo_convocatoria
            LEFT JOIN vw_planteles_participantes_postal pl ON pl.clave_plantel = ia.clave_plantel
            WHERE c.deleted_at IS NULL
              AND c.activo = 1
              AND c.codigo_convocatoria = (
                  SELECT conv.codigo_convocatoria
                  FROM convocatorias conv
                  WHERE conv.activo = 1 AND conv.es_sandbox = 0
                  ORDER BY conv.anio DESC
                  LIMIT 1
              )
            ORDER BY c.created_at DESC;
        SQL);

        // Reescribir SPs de reacciones y comentarios hacia pub_publicaciones
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_conmutar_reaccion_noticia');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_conmutar_reaccion_noticia(
                IN p_codigo_noticia VARCHAR(32),
                IN p_curp_usuario CHAR(18)
            )
            BEGIN
                DECLARE v_pub_id CHAR(26) DEFAULT NULL;
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_estado INT DEFAULT 0;
                DECLARE v_total INT DEFAULT 0;

                SELECT id INTO v_pub_id
                FROM pub_publicaciones
                WHERE deleted_at IS NULL
                  AND (id = p_codigo_noticia OR JSON_UNQUOTE(JSON_EXTRACT(content_schema_json, '$.meta.codigo_legacy')) = p_codigo_noticia)
                LIMIT 1;

                IF v_pub_id IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Publicación no encontrada.';
                END IF;

                SELECT COUNT(*) INTO v_existe
                FROM noticias_reacciones
                WHERE codigo_noticia = v_pub_id
                  AND curp_usuario = p_curp_usuario;

                IF v_existe > 0 THEN
                    DELETE FROM noticias_reacciones
                    WHERE codigo_noticia = v_pub_id
                      AND curp_usuario = p_curp_usuario;
                    SET v_estado = 0;
                ELSE
                    INSERT INTO noticias_reacciones (codigo_noticia, curp_usuario, created_at)
                    VALUES (v_pub_id, p_curp_usuario, NOW());
                    SET v_estado = 1;
                END IF;

                SELECT COUNT(*) INTO v_total
                FROM noticias_reacciones
                WHERE codigo_noticia = v_pub_id;

                SELECT v_estado AS estado_reaccion, v_total AS total_reacciones;
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_insertar_comentario_estudiante');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_insertar_comentario_estudiante(
                IN p_codigo_comentario VARCHAR(32),
                IN p_codigo_noticia VARCHAR(32),
                IN p_curp_estudiante CHAR(18),
                IN p_comentario TEXT
            )
            BEGIN
                DECLARE v_pub_id CHAR(26) DEFAULT NULL;
                DECLARE v_convocatoria_noticia VARCHAR(32) DEFAULT NULL;
                DECLARE v_convocatoria_activa VARCHAR(32) DEFAULT NULL;
                DECLARE v_es_confirmado INT DEFAULT 0;

                SELECT id, codigo_convocatoria INTO v_pub_id, v_convocatoria_noticia
                FROM pub_publicaciones
                WHERE deleted_at IS NULL
                  AND (id = p_codigo_noticia OR JSON_UNQUOTE(JSON_EXTRACT(content_schema_json, '$.meta.codigo_legacy')) = p_codigo_noticia)
                LIMIT 1;

                IF v_pub_id IS NULL OR v_convocatoria_noticia IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Publicación no encontrada o no vigente.';
                END IF;

                SELECT codigo_convocatoria INTO v_convocatoria_activa
                FROM convocatorias
                WHERE activo = 1 AND es_sandbox = 0
                ORDER BY anio DESC
                LIMIT 1;

                IF v_convocatoria_noticia <> v_convocatoria_activa THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La publicación no pertenece a la convocatoria activa del Reto Iguana.';
                END IF;

                SELECT COUNT(*) INTO v_es_confirmado
                FROM vw_inscripciones_aspirantes
                WHERE curp_alumno = p_curp_estudiante
                  AND codigo_convocatoria = v_convocatoria_activa
                  AND codigo_estado IN ('CONF', 'VALIDADO', 'ACTIVO');

                IF v_es_confirmado = 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Participación restringida: Solo los estudiantes confirmados en la convocatoria activa pueden comentar.';
                END IF;

                INSERT INTO noticias_comentarios (
                    codigo_comentario, codigo_noticia, codigo_convocatoria, curp_estudiante, comentario, created_at
                ) VALUES (
                    p_codigo_comentario, v_pub_id, v_convocatoria_activa, p_curp_estudiante, p_comentario, NOW()
                );
            END
        SQL);

        DB::statement('DROP TABLE IF EXISTS noticias_comunicados');
    }

    public function down(): void
    {
        // Consolidación estructural irreversible orientada a tabla única canónica
    }
};
