<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * PLA-110: Stored Procedures de elaboración y upsert multimedia para preguntas y respuestas (STEM y Psicométrico).
     */
    public function up(): void
    {
        // 1. Vistas de catálogos para consumo desacoplado SP-Only
        DB::statement("
            CREATE OR REPLACE VIEW `vw_cat_areas_vocacionales` AS
            SELECT codigo_area, nombre, descripcion
            FROM cat_areas_vocacionales
            ORDER BY nombre
        ");

        DB::statement("
            CREATE OR REPLACE VIEW `vw_cat_tipos_test_psicometrico` AS
            SELECT codigo_tipo, nombre, descripcion, es_opcional
            FROM cat_tipos_test_psicometrico
            ORDER BY codigo_tipo
        ");

        // 2. Actualizar sp_actualizar_reactivo_stem (ampliar VARCHAR(20) en tipo pregunta)
        DB::statement("DROP PROCEDURE IF EXISTS `sp_actualizar_reactivo_stem`");
        DB::statement("
            CREATE PROCEDURE `sp_actualizar_reactivo_stem`(
                IN p_clave VARCHAR(25),
                IN p_planteamiento LONGTEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_justificacion TEXT,
                IN p_nivel_dificultad INT,
                IN p_codigo_estado VARCHAR(15),
                IN p_codigo_tipo_pregunta VARCHAR(20)
            )
            BEGIN
                UPDATE reactivos
                SET
                    planteamiento = p_planteamiento,
                    ruta_imagen = p_ruta_imagen,
                    justificacion = p_justificacion,
                    nivel_dificultad = p_nivel_dificultad,
                    codigo_estado = p_codigo_estado,
                    codigo_tipo_pregunta = COALESCE(NULLIF(p_codigo_tipo_pregunta, ''), codigo_tipo_pregunta, 'OPC_UNI')
                WHERE clave_reactivo = p_clave;
            END
        ");

        // 3. Crear reactivo STEM asegurando integridad referencial 5FN de docente, plantel y subsistema
        DB::statement("DROP PROCEDURE IF EXISTS `sp_crear_reactivo_stem`");
        DB::statement("
            CREATE PROCEDURE `sp_crear_reactivo_stem`(
                IN p_clave VARCHAR(25),
                IN p_codigo_asignatura VARCHAR(20),
                IN p_curp_autor CHAR(18),
                IN p_clave_plantel_autor VARCHAR(30),
                IN p_codigo_subsistema_autor VARCHAR(50),
                IN p_planteamiento TEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_justificacion TEXT,
                IN p_nivel_dificultad TINYINT,
                IN p_codigo_tipo_pregunta VARCHAR(20),
                IN p_codigo_estado VARCHAR(15)
            )
            BEGIN
                DECLARE v_curp CHAR(18);
                DECLARE v_plantel VARCHAR(30);
                DECLARE v_subsistema VARCHAR(50);

                -- Resolver docente válido (si no está en docentes pero sí en personas, dar alta automática como autor comité)
                SELECT curp INTO v_curp FROM docentes WHERE curp = p_curp_autor LIMIT 1;
                IF v_curp IS NULL AND EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_autor) THEN
                    SELECT clave_plantel INTO v_plantel FROM planteles_medio_superior WHERE clave_plantel = p_clave_plantel_autor LIMIT 1;
                    IF v_plantel IS NULL THEN
                        SELECT clave_plantel INTO v_plantel FROM planteles_medio_superior WHERE activo = 1 LIMIT 1;
                    END IF;
                    INSERT INTO docentes (curp, clave_plantel_adscripcion, especialidad)
                    VALUES (p_curp_autor, v_plantel, 'Comité Académico ITNN');
                    SET v_curp = p_curp_autor;
                END IF;

                IF v_curp IS NULL THEN
                    SELECT curp, clave_plantel_adscripcion INTO v_curp, v_plantel FROM docentes LIMIT 1;
                END IF;

                IF v_plantel IS NULL THEN
                    SELECT clave_plantel_adscripcion INTO v_plantel FROM docentes WHERE curp = v_curp LIMIT 1;
                END IF;
                IF v_plantel IS NULL THEN
                    SELECT clave_plantel INTO v_plantel FROM planteles_medio_superior LIMIT 1;
                END IF;

                SELECT codigo_subsistema INTO v_subsistema FROM planteles_medio_superior WHERE clave_plantel = v_plantel LIMIT 1;
                IF v_subsistema IS NULL THEN
                    SET v_subsistema = NULLIF(p_codigo_subsistema_autor, '');
                END IF;
                IF v_subsistema IS NULL THEN
                    SELECT cve_subsistema INTO v_subsistema FROM cat_subsistemas LIMIT 1;
                END IF;

                INSERT INTO reactivos (
                    clave_reactivo,
                    codigo_asignatura,
                    curp_autor,
                    clave_plantel_autor,
                    codigo_subsistema_autor,
                    planteamiento,
                    ruta_imagen,
                    justificacion,
                    nivel_dificultad,
                    codigo_tipo_pregunta,
                    codigo_estado,
                    fecha_creacion,
                    fecha_aprobacion
                ) VALUES (
                    p_clave,
                    p_codigo_asignatura,
                    v_curp,
                    v_plantel,
                    v_subsistema,
                    COALESCE(p_planteamiento, ''),
                    NULLIF(p_ruta_imagen, ''),
                    NULLIF(p_justificacion, ''),
                    COALESCE(p_nivel_dificultad, 2),
                    COALESCE(NULLIF(p_codigo_tipo_pregunta, ''), 'OPC_UNI'),
                    COALESCE(NULLIF(p_codigo_estado, ''), 'APRO'),
                    NOW(),
                    CASE WHEN COALESCE(p_codigo_estado, 'APRO') = 'APRO' THEN NOW() ELSE NULL END
                );
            END
        ");

        // 4. Upsert para opciones STEM (soporta elaboración inicial, edición y adición de nuevas opciones)
        DB::statement("DROP PROCEDURE IF EXISTS `sp_actualizar_opcion_respuesta_stem`");
        DB::statement("
            CREATE PROCEDURE `sp_actualizar_opcion_respuesta_stem`(
                IN p_clave VARCHAR(25),
                IN p_letra_opcion CHAR(1),
                IN p_texto_opcion TEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_es_correcta TINYINT(1)
            )
            BEGIN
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

        // 5. Limpieza de opciones sobrantes STEM tras edición
        DB::statement("DROP PROCEDURE IF EXISTS `sp_limpiar_opciones_sobrantes_stem`");
        DB::statement("
            CREATE PROCEDURE `sp_limpiar_opciones_sobrantes_stem`(
                IN p_clave VARCHAR(25),
                IN p_letras_conservar VARCHAR(100)
            )
            BEGIN
                IF p_letras_conservar IS NOT NULL AND p_letras_conservar <> '' THEN
                    DELETE FROM opciones_respuesta
                    WHERE clave_reactivo = p_clave
                      AND FIND_IN_SET(letra_opcion, p_letras_conservar) = 0;
                END IF;
            END
        ");

        // 6. Crear reactivo psicométrico / IQ
        DB::statement("DROP PROCEDURE IF EXISTS `sp_crear_reactivo_psicometrico`");
        DB::statement("
            CREATE PROCEDURE `sp_crear_reactivo_psicometrico`(
                IN p_clave VARCHAR(25),
                IN p_codigo_tipo VARCHAR(20),
                IN p_codigo_area VARCHAR(20),
                IN p_planteamiento TEXT,
                IN p_instrucciones VARCHAR(255),
                IN p_ruta_imagen VARCHAR(255),
                IN p_orden SMALLINT,
                IN p_activo TINYINT(1)
            )
            BEGIN
                DECLARE v_orden SMALLINT;
                IF p_orden IS NULL OR p_orden <= 0 THEN
                    SELECT COALESCE(MAX(orden), 0) + 1 INTO v_orden
                    FROM reactivos_psicometricos
                    WHERE codigo_tipo = p_codigo_tipo;
                ELSE
                    SET v_orden = p_orden;
                END IF;

                INSERT INTO reactivos_psicometricos (
                    clave_reactivo_psi,
                    codigo_tipo,
                    codigo_area,
                    planteamiento,
                    instrucciones,
                    ruta_imagen,
                    orden,
                    activo
                ) VALUES (
                    p_clave,
                    p_codigo_tipo,
                    NULLIF(p_codigo_area, ''),
                    COALESCE(p_planteamiento, ''),
                    NULLIF(p_instrucciones, ''),
                    NULLIF(p_ruta_imagen, ''),
                    v_orden,
                    COALESCE(p_activo, 1)
                );
            END
        ");

        // 7. Upsert para opciones psicométricas / IQ
        DB::statement("DROP PROCEDURE IF EXISTS `sp_actualizar_opcion_psicometrica`");
        DB::statement("
            CREATE PROCEDURE `sp_actualizar_opcion_psicometrica`(
                IN p_clave VARCHAR(25),
                IN p_letra_opcion CHAR(1),
                IN p_texto_opcion TEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_es_correcta TINYINT(1),
                IN p_valor_ponderacion DECIMAL(5,2)
            )
            BEGIN
                INSERT INTO opciones_psicometricas (
                    clave_reactivo_psi,
                    letra_opcion,
                    texto_opcion,
                    ruta_imagen,
                    es_correcta,
                    valor_ponderacion
                ) VALUES (
                    p_clave,
                    UPPER(p_letra_opcion),
                    COALESCE(p_texto_opcion, ''),
                    NULLIF(p_ruta_imagen, ''),
                    COALESCE(p_es_correcta, 0),
                    COALESCE(p_valor_ponderacion, 0)
                )
                ON DUPLICATE KEY UPDATE
                    texto_opcion = VALUES(texto_opcion),
                    ruta_imagen = VALUES(ruta_imagen),
                    es_correcta = VALUES(es_correcta),
                    valor_ponderacion = VALUES(valor_ponderacion);
            END
        ");

        // 8. Limpieza de opciones sobrantes psicométricas
        DB::statement("DROP PROCEDURE IF EXISTS `sp_limpiar_opciones_sobrantes_psi`");
        DB::statement("
            CREATE PROCEDURE `sp_limpiar_opciones_sobrantes_psi`(
                IN p_clave VARCHAR(25),
                IN p_letras_conservar VARCHAR(100)
            )
            BEGIN
                IF p_letras_conservar IS NOT NULL AND p_letras_conservar <> '' THEN
                    DELETE FROM opciones_psicometricas
                    WHERE clave_reactivo_psi = p_clave
                      AND FIND_IN_SET(letra_opcion, p_letras_conservar) = 0;
                END IF;
            END
        ");
    }

    public function down(): void
    {
        DB::statement("DROP PROCEDURE IF EXISTS `sp_crear_reactivo_stem`");
        DB::statement("DROP PROCEDURE IF EXISTS `sp_limpiar_opciones_sobrantes_stem`");
        DB::statement("DROP PROCEDURE IF EXISTS `sp_crear_reactivo_psicometrico`");
        DB::statement("DROP PROCEDURE IF EXISTS `sp_limpiar_opciones_sobrantes_psi`");
        DB::statement("DROP VIEW IF EXISTS `vw_cat_areas_vocacionales`");
        DB::statement("DROP VIEW IF EXISTS `vw_cat_tipos_test_psicometrico`");
    }
};
