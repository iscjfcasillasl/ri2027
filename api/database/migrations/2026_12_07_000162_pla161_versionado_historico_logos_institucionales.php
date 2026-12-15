<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-161 · Versionado histórico inmutable de logotipos institucionales
 * sobre la entidad 5FN existente `institucional_recursos_graficos`.
 *
 * Al actualizar un logotipo:
 * - Las imágenes y registros anteriores permanecen intactos (`es_activo = 0`),
 *   preservando la fidelidad histórica en todos los documentos ya emitidos.
 * - La nueva imagen se guarda en una nueva versión (`MAX(version) + 1`, `es_activo = 1`)
 *   con su huella `hash_sha256` y `curp_actor`.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            INSERT INTO cat_tipos_recurso (codigo_tipo_recurso, nombre, activo) VALUES
                ('LOGO_TECNM', 'Logotipo TecNM', 1),
                ('LOGO_SEP', 'Logotipo SEP', 1),
                ('LOGO_RETO_IGUANA', 'Logotipo Reto Iguana', 1)
            ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), activo = 1
        ");

        $clave = (string) (DB::table('perfil_institucional_itnn')->value('clave_plantel') ?? '18DIT0005W');

        $semillas = [
            ['LOGO_TECNM', 'images/logos/logo_tecnm.png'],
            ['LOGO_SEP', 'images/logos/logo_sep.png'],
            ['LOGO_RETO_IGUANA', 'images/logos/logo-reto-iguana.png'],
        ];

        foreach ($semillas as [$tipo, $ruta]) {
            $existe = DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', $clave)
                ->where('codigo_tipo_recurso', $tipo)
                ->exists();

            if (! $existe) {
                DB::statement("
                    INSERT INTO institucional_recursos_graficos
                        (clave_plantel, codigo_tipo_recurso, version, ruta_archivo, hash_sha256, es_activo, fecha_carga, curp_actor)
                    VALUES (?, ?, 1, ?, NULL, 1, NOW(), NULL)
                ", [$clave, $tipo, $ruta]);
            }
        }

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_institucional_logos_versiones AS
            SELECT
                r.clave_plantel,
                r.codigo_tipo_recurso,
                c.nombre AS nombre_recurso,
                r.version,
                r.ruta_archivo,
                r.hash_sha256,
                r.es_activo,
                r.fecha_carga,
                r.curp_actor
            FROM institucional_recursos_graficos r
            INNER JOIN cat_tipos_recurso c ON c.codigo_tipo_recurso = r.codigo_tipo_recurso
            WHERE r.codigo_tipo_recurso IN ('LOGO_PRINCIPAL', 'LOGO_SECUNDARIO', 'ISOTIPO', 'LOGO_TECNM', 'LOGO_SEP', 'LOGO_RETO_IGUANA')
            ORDER BY r.codigo_tipo_recurso ASC, r.version DESC
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_doc_registrar_nueva_version_logo');
        DB::unprepared("
            CREATE PROCEDURE sp_doc_registrar_nueva_version_logo(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_tipo_recurso VARCHAR(30),
                IN p_ruta_archivo VARCHAR(255),
                IN p_hash_sha256 CHAR(64),
                IN p_curp_actor CHAR(18)
            )
            BEGIN
                DECLARE v_next_ver SMALLINT UNSIGNED;

                SELECT COALESCE(MAX(version), 0) + 1 INTO v_next_ver
                FROM institucional_recursos_graficos
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_recurso = p_codigo_tipo_recurso;

                UPDATE institucional_recursos_graficos
                SET es_activo = 0
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_recurso = p_codigo_tipo_recurso
                  AND es_activo = 1;

                INSERT INTO institucional_recursos_graficos
                    (clave_plantel, codigo_tipo_recurso, version, ruta_archivo, hash_sha256, es_activo, fecha_carga, curp_actor)
                VALUES
                    (p_clave_plantel, p_codigo_tipo_recurso, v_next_ver, p_ruta_archivo, p_hash_sha256, 1, NOW(), NULLIF(p_curp_actor, ''));

                SELECT
                    clave_plantel,
                    codigo_tipo_recurso,
                    version,
                    ruta_archivo,
                    hash_sha256,
                    es_activo,
                    fecha_carga
                FROM institucional_recursos_graficos
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_recurso = p_codigo_tipo_recurso
                  AND version = v_next_ver
                LIMIT 1;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_doc_registrar_nueva_version_logo');
        DB::unprepared('DROP VIEW IF EXISTS vw_institucional_logos_versiones');
    }
};
