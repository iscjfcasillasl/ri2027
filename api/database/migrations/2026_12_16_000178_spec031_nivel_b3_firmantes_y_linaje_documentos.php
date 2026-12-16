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
        // FASE B3 (SPEC-031): CONSOLIDACIÓN DE FIRMANTES AUTORIZADOS Y LINAJE
        // DE PLANTILLAS DOCUMENTALES (Cero pérdida de los 138 folios históricos)
        // =====================================================================

        if (Schema::hasTable('cat_firmante_autorizado') && Schema::hasTable('cat_autoridades_firmantes')) {
            $firmantes = DB::table('cat_firmante_autorizado')->get();
            foreach ($firmantes as $f) {
                $yaCurp = DB::table('cat_autoridades_firmantes')
                    ->where('curp_persona', $f->curp)
                    ->first();

                if ($yaCurp) {
                    if (empty($yaCurp->codigo_firmante_legado)) {
                        DB::table('cat_autoridades_firmantes')
                            ->where('id', $yaCurp->id)
                            ->update([
                                'codigo_firmante_legado' => $f->codigo_firmante,
                                'updated_at'             => now(),
                            ]);
                    }
                    continue;
                }

                // Vincular si existe por código legado equivalente (ej. SUB_ACAD_ITNN)
                if ($f->codigo_firmante === 'FIRM-SUB-ACAD-2027') {
                    $sub = DB::table('cat_autoridades_firmantes')
                        ->where('codigo_firmante_legado', 'SUB_ACAD_ITNN')
                        ->whereNull('curp_persona')
                        ->first();
                    if ($sub) {
                        DB::table('cat_autoridades_firmantes')
                            ->where('id', $sub->id)
                            ->update([
                                'curp_persona' => $f->curp,
                                'updated_at'   => now(),
                            ]);
                        continue;
                    }
                }

                $persona = DB::table('personas')->where('curp', $f->curp)->first();
                $nombreCompleto = $persona
                    ? trim(($persona->nombre ?? '') . ' ' . ($persona->primer_apellido ?? '') . ' ' . ($persona->segundo_apellido ?? ''))
                    : (string) $f->cargo_oficial;

                DB::table('cat_autoridades_firmantes')->insert([
                    'id'                     => $this->ulid26('FIRM_' . $f->codigo_firmante),
                    'curp_persona'           => $f->curp,
                    'codigo_firmante_legado' => $f->codigo_firmante,
                    'nombre_completo'        => $nombreCompleto !== '' ? $nombreCompleto : (string) $f->cargo_oficial,
                    'cargo_oficial'          => (string) $f->cargo_oficial,
                    'abreviatura_titulo'     => null,
                    'firma_storage_disk'     => 'public',
                    'firma_file_path'        => null,
                    'firma_svg_fallback'     => null,
                    'orden_jerarquico'       => 5,
                    'activo'                 => (int) ($f->activo ?? 1),
                    'created_at'             => now(),
                    'updated_at'             => now(),
                ]);
            }
        }

        if (Schema::hasTable('cat_autoridades_firmantes')) {
            // Redirigir vw_firmas_autografas_vigentes hacia cat_autoridades_firmantes
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE VIEW vw_firmas_autografas_vigentes AS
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
                            SELECT caf.cargo_oficial
                            FROM cat_autoridades_firmantes caf
                            WHERE caf.curp_persona = ufa.curp AND caf.activo = 1 AND caf.deleted_at IS NULL
                            ORDER BY caf.orden_jerarquico ASC, caf.created_at DESC
                            LIMIT 1
                        )
                    ) AS cargo_oficial,
                    (
                        SELECT COALESCE(pit.nombre_oficial, 'Instituto Tecnológico del Norte de Nayarit')
                        FROM perfil_institucional_itnn pit
                        LIMIT 1
                    ) AS institucion,
                    ufa.ruta_imagen_firma,
                    ufa.hash_sha256_firma,
                    ufa.fecha_registro,
                    ufa.activo
                FROM usuario_firma_autografa ufa
                JOIN personas p ON p.curp = ufa.curp
                WHERE ufa.activo = 1
                ORDER BY
                    CASE WHEN EXISTS (
                        SELECT 1 FROM historial_directores_itnn h2
                        WHERE h2.curp_director = ufa.curp AND h2.vigente = 'S'
                        LIMIT 1
                    ) THEN 0 ELSE 1 END,
                    ufa.fecha_registro DESC;
            SQL);

            // Reescribir sp_guardar_firma_autografa hacia cat_autoridades_firmantes
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_firma_autografa');
            DB::unprepared(<<<'SQL'
                CREATE PROCEDURE sp_guardar_firma_autografa(
                    IN p_codigo_firma VARCHAR(50),
                    IN p_curp CHAR(18),
                    IN p_ruta_imagen VARCHAR(255),
                    IN p_hash_sha256 VARCHAR(64),
                    IN p_cargo_oficial VARCHAR(150),
                    IN p_institucion VARCHAR(200)
                )
                BEGIN
                    DECLARE v_cod VARCHAR(50);
                    DECLARE v_cod_firmante VARCHAR(30);
                    DECLARE v_nombre_completo VARCHAR(180);
                    DECLARE v_id_aut CHAR(26) DEFAULT NULL;

                    SET v_cod = COALESCE(NULLIF(TRIM(p_codigo_firma), ''), LEFT(CONCAT('FIRM-', p_curp), 50));
                    SET v_cod_firmante = LEFT(CONCAT('FAUT-', p_curp), 30);

                    SELECT TRIM(CONCAT_WS(' ', nombre, primer_apellido, segundo_apellido))
                    INTO v_nombre_completo
                    FROM personas
                    WHERE curp = p_curp
                    LIMIT 1;

                    SET v_nombre_completo = COALESCE(NULLIF(v_nombre_completo, ''), p_cargo_oficial);

                    UPDATE usuario_firma_autografa SET activo = 0 WHERE curp = p_curp;

                    INSERT INTO usuario_firma_autografa (codigo_firma, curp, ruta_imagen_firma, hash_sha256_firma, fecha_registro, activo)
                    VALUES (v_cod, p_curp, p_ruta_imagen, p_hash_sha256, NOW(), 1)
                    ON DUPLICATE KEY UPDATE
                        ruta_imagen_firma = p_ruta_imagen,
                        hash_sha256_firma = p_hash_sha256,
                        fecha_registro = NOW(),
                        activo = 1;

                    SELECT id INTO v_id_aut
                    FROM cat_autoridades_firmantes
                    WHERE curp_persona = p_curp AND deleted_at IS NULL
                    LIMIT 1;

                    IF v_id_aut IS NOT NULL THEN
                        UPDATE cat_autoridades_firmantes
                        SET codigo_firmante_legado = COALESCE(codigo_firmante_legado, v_cod_firmante),
                            cargo_oficial = p_cargo_oficial,
                            firma_file_path = COALESCE(NULLIF(p_ruta_imagen, ''), firma_file_path),
                            activo = 1,
                            updated_at = NOW()
                        WHERE id = v_id_aut;
                    ELSE
                        INSERT INTO cat_autoridades_firmantes (
                            id, curp_persona, codigo_firmante_legado, nombre_completo, cargo_oficial,
                            firma_storage_disk, firma_file_path, orden_jerarquico, activo, created_at, updated_at
                        ) VALUES (
                            UPPER(LEFT(REPLACE(UUID(), '-', ''), 26)),
                            p_curp, v_cod_firmante, v_nombre_completo, p_cargo_oficial,
                            'public', NULLIF(p_ruta_imagen, ''), 2, 1, NOW(), NOW()
                        );
                    END IF;

                    SELECT v_cod AS codigo_firma;
                END
            SQL);

            // Reescribir sp_registrar_director_itnn_historico y sp_actualizar_director_itnn_historico hacia cat_autoridades_firmantes
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_director_itnn_historico');
            DB::unprepared(<<<'SQL'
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
                    DECLARE v_id_aut CHAR(26) DEFAULT NULL;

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

                        UPDATE cat_autoridades_firmantes caf
                        INNER JOIN historial_directores_itnn h ON h.curp_director = caf.curp_persona
                        SET caf.activo = 0, updated_at = NOW()
                        WHERE h.clave_plantel = p_clave_plantel
                          AND caf.curp_persona <> p_curp_director;

                        SELECT id INTO v_id_aut
                        FROM cat_autoridades_firmantes
                        WHERE curp_persona = p_curp_director AND deleted_at IS NULL
                        LIMIT 1;

                        IF v_id_aut IS NOT NULL THEN
                            UPDATE cat_autoridades_firmantes
                            SET nombre_completo = v_nombre_completo,
                                cargo_oficial = p_cargo,
                                firma_file_path = COALESCE(NULLIF(v_firma, ''), firma_file_path),
                                activo = 1,
                                updated_at = NOW()
                            WHERE id = v_id_aut;
                        ELSE
                            INSERT INTO cat_autoridades_firmantes (
                                id, curp_persona, codigo_firmante_legado, nombre_completo, cargo_oficial,
                                firma_storage_disk, firma_file_path, orden_jerarquico, activo, created_at, updated_at
                            ) VALUES (
                                UPPER(LEFT(REPLACE(UUID(), '-', ''), 26)),
                                p_curp_director,
                                LEFT(CONCAT('FAUT-', p_curp_director), 30),
                                v_nombre_completo,
                                p_cargo,
                                'public',
                                v_firma,
                                1, 1, NOW(), NOW()
                            );
                        END IF;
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
            SQL);

            DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_director_itnn_historico');
            DB::unprepared(<<<'SQL'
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
                    DECLARE v_id_aut CHAR(26) DEFAULT NULL;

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

                        UPDATE cat_autoridades_firmantes caf
                        INNER JOIN historial_directores_itnn h ON h.curp_director = caf.curp_persona
                        SET caf.activo = 0, updated_at = NOW()
                        WHERE h.clave_plantel = p_clave_plantel
                          AND caf.curp_persona <> p_curp_director;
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
                        SELECT id INTO v_id_aut
                        FROM cat_autoridades_firmantes
                        WHERE curp_persona = p_curp_director AND deleted_at IS NULL
                        LIMIT 1;

                        IF v_id_aut IS NOT NULL THEN
                            UPDATE cat_autoridades_firmantes
                            SET cargo_oficial = COALESCE(NULLIF(TRIM(p_cargo), ''), cargo_oficial),
                                nombre_completo = COALESCE(NULLIF(TRIM(p_nombre_director), ''), nombre_completo),
                                activo = 1,
                                updated_at = NOW()
                            WHERE id = v_id_aut;
                        ELSE
                            INSERT INTO cat_autoridades_firmantes (
                                id, curp_persona, codigo_firmante_legado, nombre_completo, cargo_oficial,
                                firma_storage_disk, orden_jerarquico, activo, created_at, updated_at
                            ) VALUES (
                                UPPER(LEFT(REPLACE(UUID(), '-', ''), 26)),
                                p_curp_director,
                                LEFT(CONCAT('FAUT-', p_curp_director), 30),
                                COALESCE(NULLIF(TRIM(p_nombre_director), ''), 'Director General del ITNN'),
                                COALESCE(NULLIF(TRIM(p_cargo), ''), 'Director General del ITNN'),
                                'public', 1, 1, NOW(), NOW()
                            );
                        END IF;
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

                            UPDATE cat_autoridades_firmantes
                            SET activo = 0, updated_at = NOW()
                            WHERE curp_persona = p_curp_director;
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
            SQL);

            DB::statement('DROP TABLE IF EXISTS cat_firmante_autorizado');
        }

        // Poblar linaje explícito codigo_plantilla_legado en doc_plantillas hacia plantillas_reconocimientos
        if (Schema::hasTable('doc_plantillas') && Schema::hasTable('plantillas_reconocimientos')) {
            $mapaLegado = [
                '01JPLT34C0NSTANC1AASES0005' => 'PLANTILLA-ASESOR-RI2027',
                '01JPLT34REC0PART1C1PANT001' => 'PLANTILLA-PART-RI2027',
                '01JPLT34PASED1RECT01TNN006' => 'PLANTILLA-PASE-ITNN',
                '01JPLT34D1PLGANAD0RPLAN002' => 'PLANTILLA-DIPLOMA-RI2027',
            ];

            foreach ($mapaLegado as $idDocTpl => $codigoLegado) {
                if (DB::table('plantillas_reconocimientos')->where('codigo_plantilla', $codigoLegado)->exists()) {
                    DB::table('doc_plantillas')
                        ->where('id', $idDocTpl)
                        ->whereNull('codigo_plantilla_legado')
                        ->update([
                            'codigo_plantilla_legado' => $codigoLegado,
                            'updated_at'              => now(),
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Consolidación incremental orientada a catálogo unificado cat_autoridades_firmantes
    }
};
