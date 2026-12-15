<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // CICLO 1 & 2: ÍNDICES COMPUESTOS DE ALTA CONCURRENCIA (1,000+ SESIONES)
        // =====================================================================
        $indices = [
            ['cuentas_acceso', 'idx_cuentas_activo_rol', '`activo`, `codigo_rol`'],
            ['cuentas_acceso', 'idx_cuentas_token_sesion', '`token_sesion_activa`'],
            ['examenes_hechos', 'idx_eh_estado_conv', '`codigo_estado`, `codigo_convocatoria`'],
            ['examenes_hechos', 'idx_eh_curp_prog', '`curp`, `fecha_programada`'],
            ['examenes_reactivos', 'idx_er_folio_orden', '`folio_examen`, `orden_presentacion`'],
            ['respuestas_alumnos', 'idx_ra_folio_correcta', '`folio_examen`, `es_correcta`'],
            ['reactivos', 'idx_react_ensamble', '`codigo_estado`, `codigo_asignatura`, `clave_plantel_autor`, `codigo_subsistema_autor`'],
            ['inscripciones', 'idx_insc_conv_plantel_est', '`codigo_convocatoria`, `clave_plantel`, `codigo_estado`'],
            ['evaluaciones_aspirantes', 'idx_eval_curp_tipo_est', '`curp_alumno`, `codigo_tipo`, `codigo_estado`'],
            ['perfil_evento', 'idx_pe_sesion_fecha', '`codigo_sesion_juego`, `fecha_evento`'],
            ['alumno_progreso_ronda', 'idx_apr_curp_nivel_comp', '`curp_alumno`, `codigo_nivel`, `completado`'],
        ];

        $dbName = DB::getDatabaseName();
        foreach ($indices as [$tabla, $nombreIndice, $columnas]) {
            $existe = DB::selectOne(
                'SELECT COUNT(1) AS total FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
                [$dbName, $tabla, $nombreIndice]
            );
            if ((int) ($existe->total ?? 0) === 0) {
                DB::unprepared("ALTER TABLE `{$tabla}` ADD INDEX `{$nombreIndice}` ({$columnas})");
            }
        }

        // =====================================================================
        // CICLO 3A: SHARDED COUNTERS EN estadisticas_portal (CERO HOT-ROW LOCK)
        // =====================================================================
        for ($i = 0; $i < 16; $i++) {
            $claveShard = sprintf('TOTAL_VISITAS_%02d', $i);
            DB::statement(
                'INSERT IGNORE INTO estadisticas_portal (clave_estadistica, valor_conteo, valor_unicos, ultima_actualizacion) VALUES (?, 0, 0, NOW())',
                [$claveShard]
            );
        }

        DB::unprepared('
            CREATE OR REPLACE VIEW vw_estadisticas_visitas AS
            SELECT
                "TOTAL_VISITAS" AS clave_estadistica,
                COALESCE(SUM(valor_conteo), 0) AS valor_conteo,
                COALESCE(SUM(valor_unicos), 0) AS valor_unicos,
                MAX(ultima_actualizacion) AS ultima_actualizacion
            FROM estadisticas_portal
            WHERE clave_estadistica = "TOTAL_VISITAS"
               OR clave_estadistica LIKE "TOTAL_VISITAS_%"
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_visita_portal');
        DB::unprepared('
            CREATE PROCEDURE sp_registrar_visita_portal(
                IN p_folio VARCHAR(36),
                IN p_ip_hash CHAR(64),
                IN p_ruta VARCHAR(255),
                IN p_dispositivo VARCHAR(30),
                IN p_es_unica TINYINT(1)
            )
            BEGIN
                DECLARE v_shard VARCHAR(30);
                SET v_shard = CONCAT("TOTAL_VISITAS_", LPAD(MOD(CRC32(COALESCE(p_folio, UUID())), 16), 2, "0"));

                INSERT INTO visitas_portal (folio_visita, ip_hash, ruta_visitada, dispositivo, fecha_registro)
                VALUES (p_folio, p_ip_hash, p_ruta, p_dispositivo, NOW());

                INSERT INTO estadisticas_portal (clave_estadistica, valor_conteo, valor_unicos, ultima_actualizacion)
                VALUES (v_shard, 1, IF(p_es_unica = 1, 1, 0), NOW())
                ON DUPLICATE KEY UPDATE
                    valor_conteo = valor_conteo + 1,
                    valor_unicos = valor_unicos + IF(p_es_unica = 1, 1, 0),
                    ultima_actualizacion = NOW();

                SELECT valor_conteo, valor_unicos, ultima_actualizacion
                FROM vw_estadisticas_visitas
                WHERE clave_estadistica = "TOTAL_VISITAS";
            END
        ');

        // =====================================================================
        // CICLO 3B: MÉTRICA REACTIVO ATÓMICA SIN DEADLOCK CRUZADO
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_metrica_reactivo');
        DB::unprepared('
            CREATE PROCEDURE sp_actualizar_metrica_reactivo(
                IN p_clave_reactivo VARCHAR(25),
                IN p_fue_acierto TINYINT(1)
            )
            BEGIN
                DECLARE v_acierto INT DEFAULT IF(p_fue_acierto = 1, 1, 0);
                DECLARE v_error INT DEFAULT IF(p_fue_acierto = 1, 0, 1);

                INSERT INTO metricas_reactivos (
                    clave_reactivo, total_aplicaciones, total_aciertos, total_errores, tasa_error, es_critico, ultima_actualizacion
                ) VALUES (
                    p_clave_reactivo,
                    1,
                    v_acierto,
                    v_error,
                    ROUND(v_error * 100.00, 2),
                    IF(v_error = 1, 1, 0),
                    NOW()
                )
                ON DUPLICATE KEY UPDATE
                    total_aplicaciones = total_aplicaciones + 1,
                    total_aciertos = total_aciertos + v_acierto,
                    total_errores = total_errores + v_error,
                    tasa_error = ROUND(((total_errores + v_error) / (total_aplicaciones + 1)) * 100.00, 2),
                    es_critico = IF(ROUND(((total_errores + v_error) / (total_aplicaciones + 1)) * 100.00, 2) >= 75.00, 1, 0),
                    ultima_actualizacion = NOW();
            END
        ');

        // =====================================================================
        // CICLO 3C: SPS MISIÓN INSTINTO LIBRES DE COLISIÓN Y TELEMETRÍA EN LOTE
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mision_iniciar_sesion');
        DB::unprepared('
            CREATE PROCEDURE sp_mision_iniciar_sesion(
                IN p_curp CHAR(18),
                IN p_ip VARCHAR(45),
                IN p_ua VARCHAR(255),
                OUT p_codigo_sesion VARCHAR(50)
            )
            BEGIN
                SET p_codigo_sesion = CONCAT("SES-", p_curp, "-", DATE_FORMAT(NOW(6), "%y%m%d%H%i%s%f"), "-", SUBSTR(REPLACE(UUID(), "-", ""), 1, 5));

                INSERT INTO perfil_sesion (codigo_sesion_juego, curp_alumno, fecha_inicio, estado_sesion, ip_origen, user_agent)
                VALUES (p_codigo_sesion, p_curp, NOW(), "EN_CURSO", p_ip, p_ua);

                SELECT p_codigo_sesion AS codigo_sesion;
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mision_registrar_evento');
        DB::unprepared('
            CREATE PROCEDURE sp_mision_registrar_evento(
                IN p_codigo_sesion VARCHAR(50),
                IN p_tipo_evento VARCHAR(40),
                IN p_nodo VARCHAR(50),
                IN p_tiempo_ms INT,
                IN p_x INT,
                IN p_y INT,
                IN p_dato VARCHAR(255)
            )
            BEGIN
                DECLARE v_codigo_evento VARCHAR(50);

                IF EXISTS (SELECT 1 FROM perfil_sesion WHERE codigo_sesion_juego = p_codigo_sesion) THEN
                    SET v_codigo_evento = CONCAT("EVT-", DATE_FORMAT(NOW(6), "%Y%m%d%H%i%s%f"), "-00-", SUBSTR(REPLACE(UUID(), "-", ""), 1, 8));

                    INSERT INTO perfil_evento (codigo_evento, codigo_sesion_juego, tipo_evento, nodo_o_pantalla, tiempo_delta_ms, coordenada_x, coordenada_y, payload_dato, fecha_evento)
                    VALUES (v_codigo_evento, p_codigo_sesion, p_tipo_evento, p_nodo, p_tiempo_ms, p_x, p_y, p_dato, NOW(3));
                END IF;
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mision_registrar_eventos_lote');
        DB::unprepared('
            CREATE PROCEDURE sp_mision_registrar_eventos_lote(
                IN p_codigo_sesion VARCHAR(50),
                IN p_lote MEDIUMTEXT
            )
            BEGIN
                DECLARE v_pos INT DEFAULT 1;
                DECLARE v_next INT DEFAULT 0;
                DECLARE v_len INT DEFAULT 0;
                DECLARE v_idx INT DEFAULT 0;
                DECLARE v_row TEXT;
                DECLARE v_tipo VARCHAR(40);
                DECLARE v_nodo VARCHAR(50);
                DECLARE v_delta INT;
                DECLARE v_x VARCHAR(16);
                DECLARE v_y VARCHAR(16);
                DECLARE v_dato_b64 VARCHAR(600);
                DECLARE v_dato VARCHAR(255);
                DECLARE v_codigo_evento VARCHAR(50);
                DECLARE v_insertados INT DEFAULT 0;

                IF EXISTS (SELECT 1 FROM perfil_sesion WHERE codigo_sesion_juego = p_codigo_sesion) THEN
                    SET v_len = CHAR_LENGTH(COALESCE(p_lote, ""));
                    WHILE v_pos <= v_len AND v_idx < 50 DO
                        SET v_next = LOCATE(CHAR(10), p_lote, v_pos);
                        IF v_next = 0 THEN
                            SET v_row = SUBSTRING(p_lote, v_pos);
                            SET v_pos = v_len + 1;
                        ELSE
                            SET v_row = SUBSTRING(p_lote, v_pos, v_next - v_pos);
                            SET v_pos = v_next + 1;
                        END IF;

                        IF CHAR_LENGTH(v_row) > 0 THEN
                            SET v_tipo = LEFT(SUBSTRING_INDEX(v_row, "|", 1), 40);
                            SET v_nodo = LEFT(SUBSTRING_INDEX(SUBSTRING_INDEX(v_row, "|", 2), "|", -1), 50);
                            SET v_delta = CAST(COALESCE(NULLIF(SUBSTRING_INDEX(SUBSTRING_INDEX(v_row, "|", 3), "|", -1), ""), "0") AS SIGNED);
                            SET v_x = SUBSTRING_INDEX(SUBSTRING_INDEX(v_row, "|", 4), "|", -1);
                            SET v_y = SUBSTRING_INDEX(SUBSTRING_INDEX(v_row, "|", 5), "|", -1);
                            SET v_dato_b64 = SUBSTRING_INDEX(SUBSTRING_INDEX(v_row, "|", 6), "|", -1);
                            SET v_dato = LEFT(COALESCE(CAST(FROM_BASE64(v_dato_b64) AS CHAR CHARACTER SET utf8mb4), ""), 255);
                            SET v_codigo_evento = CONCAT("EVT-", DATE_FORMAT(NOW(6), "%Y%m%d%H%i%s%f"), "-", LPAD(v_idx, 2, "0"), "-", SUBSTR(REPLACE(UUID(), "-", ""), 1, 8));

                            INSERT INTO perfil_evento (codigo_evento, codigo_sesion_juego, tipo_evento, nodo_o_pantalla, tiempo_delta_ms, coordenada_x, coordenada_y, payload_dato, fecha_evento)
                            VALUES (
                                v_codigo_evento,
                                p_codigo_sesion,
                                v_tipo,
                                v_nodo,
                                v_delta,
                                IF(v_x = "" OR v_x = "NULL", NULL, CAST(v_x AS SIGNED)),
                                IF(v_y = "" OR v_y = "NULL", NULL, CAST(v_y AS SIGNED)),
                                v_dato,
                                NOW(3)
                            );

                            SET v_insertados = v_insertados + 1;
                            SET v_idx = v_idx + 1;
                        END IF;
                    END WHILE;
                END IF;

                SELECT v_insertados AS eventos_registrados;
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mision_finalizar_sesion_estimacion');
        DB::unprepared('
            CREATE PROCEDURE sp_mision_finalizar_sesion_estimacion(
                IN p_codigo_sesion VARCHAR(50),
                IN p_curp CHAR(18),
                IN p_macro_area VARCHAR(20),
                IN p_carrera VARCHAR(20),
                IN p_afinidad DECIMAL(5,2),
                IN p_analisis TEXT
            )
            BEGIN
                DECLARE v_codigo_estimacion VARCHAR(50);
                SET v_codigo_estimacion = CONCAT("EST-", p_curp, "-", DATE_FORMAT(NOW(6), "%y%m%d%H%i%s%f"), "-", SUBSTR(REPLACE(UUID(), "-", ""), 1, 5));

                UPDATE perfil_sesion
                SET fecha_fin = NOW(), estado_sesion = "FINALIZADA"
                WHERE codigo_sesion_juego = p_codigo_sesion;

                INSERT INTO perfil_estimacion (codigo_estimacion, curp_alumno, codigo_sesion_juego, clave_macro_area_sugerida, carrera_itnn_recomendada, porcentaje_afinidad, analisis_cualitativo, fecha_calculo)
                VALUES (v_codigo_estimacion, p_curp, p_codigo_sesion, p_macro_area, p_carrera, p_afinidad, p_analisis, NOW());

                SELECT v_codigo_estimacion AS codigo_estimacion;
            END
        ');

        // =====================================================================
        // CICLO 3D: HOMOLOGACIÓN cat_insignia Y SEED NARRATIVO TEKÍ (PDF MATRIZ)
        // =====================================================================
        $insignias = [
            ['INS-EXPLORADOR', 'Instinto Despierto (Fase 1)', 'Superaste el primer desafío y obtuviste tu Pase Oficial Reto Iguana 2027.', 'fas fa-egg', 'Superar Nivel 1 La Cría'],
            ['INS-ARTESANO', 'Estratega del Taller (Fase 2)', 'Calibraste sistemas comunitarios bajo presión sin perder la calma.', 'fas fa-wrench', 'Superar Nivel 2 El Escamoso'],
            ['INS-MEDIADOR', 'Cresta de Fuego en Equipo (Fase 3)', 'Coordinaste las señales del equipo y resolviste la interferencia crítica.', 'fas fa-fire', 'Superar Nivel 3 La Cresta de Fuego'],
            ['INS-CREADOR', 'Arquitecto del Dragón (Fase 4)', 'Combinaste disciplinas y recursos regionales en un prototipo viable.', 'fas fa-city', 'Superar Nivel 4 El Dragón de la Selva'],
            ['INS-IGUANA-ALFA', 'Iguana Alfa Resiliente (Fase 5)', 'Venciste el imprevisto final fuera de tu zona de confort.', 'fas fa-crown', 'Superar Nivel 5 La Iguana Alfa'],
        ];
        foreach ($insignias as [$codigo, $nombre, $desc, $icono, $criterio]) {
            DB::statement(
                'INSERT IGNORE INTO cat_insignia (codigo_insignia, nombre_insignia, descripcion, icono_asset, criterio_desbloqueo, activo) VALUES (?, ?, ?, ?, ?, 1)',
                [$codigo, $nombre, $desc, $icono, $criterio]
            );
        }

        $mensajesTeki = [
            ['MSG-N1-ONBOARD', 'N1', 'ONBOARDING', '¡Qué onda! Soy Tekí. Antes de los libros, vamos a resolver broncas reales juntos. Aquí nadie reprueba: cada decisión dice más de ti que mil exámenes.', 'CONFIADO'],
            ['MSG-N1-GIRO', 'N1', 'GIRO', 'Ojo ahí: lo que parecía fácil acaba de complicarse. ¿Sigues tu primer impulso o cambias de jugada?', 'SORPRENDIDO'],
            ['MSG-N2-INTRO', 'N2', 'INTRO', 'Bienvenido al Taller. El generador ruge y el reloj ya corre. Veamos qué tanto aguanta tu puntería técnica.', 'DESAFIANTE'],
            ['MSG-N3-INTRO', 'N3', 'INTRO', 'Solo llegas rápido, pero en equipo llegas lejos... si logras que las señales no se crucen.', 'ENFOCADO'],
            ['MSG-N4-INTRO', 'N4', 'INTRO', 'Hora de construir algo propio para tu región y conocer cómo se mueve un campus tecnológico de verdad.', 'ENTUSIASTA'],
            ['MSG-N5-CRISIS', 'N5', 'CRISIS', '¡Ups! Tus caminos favoritos acaban de bloquearse. Aquí es donde una Iguana Alfa demuestra de qué está hecha.', 'EPICO'],
        ];
        foreach ($mensajesTeki as [$codMsg, $codNivel, $tipo, $texto, $expr]) {
            DB::statement(
                'INSERT IGNORE INTO mision_mensaje_teki (codigo_mensaje, codigo_nivel, tipo_disparador, texto_mensaje, avatar_expresion) VALUES (?, ?, ?, ?, ?)',
                [$codMsg, $codNivel, $tipo, $texto, $expr]
            );
        }
    }

    public function down(): void
    {
        // Reversible de forma segura sin eliminar datos de negocio
    }
};

