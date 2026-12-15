<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * PLA-126: Manifiesto Técnico de 40 Microjuegos Híbridos, Perfil Arcade Opt-in
     * y Ranking Normalizado 5FN para Misión Instinto.
     *
     * Cumplimiento estricto:
     * - Cero AUTO_INCREMENT (PKs naturales VARCHAR/CHAR).
     * - Cero ENUM.
     * - Cero columnas JSON relacionales.
     * - Dominio 100% en español.
     * - Validaciones previas (IF ... SIGNAL) antes de START TRANSACTION y handler ROLLBACK + RESIGNAL.
     */
    public function up(): void
    {
        // =========================================================================
        // 1. TABLA CATÁLOGO DE 40 MICROJUEGOS DE MISIÓN INSTINTO (`cat_microjuegos_mision`)
        // =========================================================================
        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_microjuegos_mision (
                codigo_microjuego VARCHAR(30) NOT NULL PRIMARY KEY,
                numero_catalogo TINYINT UNSIGNED NOT NULL,
                codigo_nivel VARCHAR(20) NOT NULL,
                nombre VARCHAR(80) NOT NULL,
                tipo_motor VARCHAR(30) NOT NULL,
                es_hibrido TINYINT(1) NOT NULL DEFAULT 0,
                mecanica_primaria VARCHAR(50) NOT NULL,
                mecanica_secundaria VARCHAR(50) NULL,
                diseno_visual VARCHAR(180) NOT NULL,
                aporte_psicometrico VARCHAR(180) NOT NULL,
                nivel_maximo TINYINT UNSIGNED NOT NULL DEFAULT 15,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                UNIQUE KEY uq_cmm_numero_catalogo (numero_catalogo),
                INDEX idx_cmm_nivel_activo (codigo_nivel, activo, numero_catalogo),
                INDEX idx_cmm_motor_hibrido (tipo_motor, es_hibrido, activo),
                CONSTRAINT fk_cmm_nivel FOREIGN KEY (codigo_nivel) REFERENCES cat_nivel_metamorfosis (codigo_nivel) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $microjuegos = [
            // N1 (1-8)
            ['MJ01_BLITZ_DOKU', 1, 'N1', 'Blitz-Doku', 'HYBRID_ENGINE', 1, 'Doku Grid 9x9', 'Blitz Card <2s', 'Tekí con lentes AR, tablero luz y cartas holográficas', 'Deducción espacial, reflejos visuales, resistencia a interrupción'],
            ['MJ02_CODE_SIMON', 2, 'N1', 'Code-Simon', 'GRID_ENGINE', 0, 'Simon Secuencia 3-7 luces', 'Mastermind Tablero', 'Consola central, Tekí refleja luces en sus lentes', 'Memoria de trabajo, planificación secuencial, control de impulsos'],
            ['MJ03_SET_SPOT', 3, 'N1', 'Set-Spot', 'HYBRID_ENGINE', 1, 'Trío SET 12 cartas (<10s)', 'Dobble Símbolo Idéntico (<1.5s)', 'Cartas flotantes, Tekí señala coincidencias', 'Flexibilidad cognitiva, procesamiento visual, agudeza'],
            ['MJ04_BINGO_MEMORY', 4, 'N1', 'Bingo-Memory', 'CARD_ENGINE', 0, 'Bingo 9 íconos 3s', 'Memoria Orden Secuencial', 'Cartón iluminado por Tekí sobre fondo oscuro', 'Memoria visual a corto plazo, retención espacial'],
            ['MJ05_LABERINTO_RAPIDO', 5, 'N1', 'Laberinto Rápido', 'HYBRID_ENGINE', 1, 'Path Tracking 5x5 a 10x10', 'Speed Cups 2-4 botones (<1.5s)', 'Laberinto de circuitos, Tekí al final esperando', 'Planificación visoespacial, coordinación ojo-mano, velocidad motora'],
            ['MJ06_CORTEX_REFLEX', 6, 'N1', 'Cortex Reflex', 'CARD_ENGINE', 0, 'Reto Visual Color', 'Control Inhibitorio Jungle Speed', 'Tekí en alerta, fondo cambia de color drásticamente', 'Control inhibitorio, atención dividida, decisión rápida'],
            ['MJ07_TACTICO_PUZZLE', 7, 'N1', 'Táctico-Puzzle', 'HYBRID_ENGINE', 1, 'Damas 4x4', 'Rompecabezas lateral 3x3', 'Tablero de engranajes, Tekí observando', 'Razonamiento lógico, rotación mental, anticipación'],
            ['MJ08_DOT_EYE', 8, 'N1', 'Dot-Eye', 'GRAPH_ENGINE', 0, 'Búsqueda Puntos Brillantes', 'Filtrado Visual Caótico', 'Laboratorio desordenado con puntos flotantes', 'Agudeza visual, búsqueda organizada, discriminación'],

            // N2 (9-16)
            ['MJ09_RESCATE_GEOMETRICO', 9, 'N2', 'Rescate Geométrico', 'HYBRID_ENGINE', 1, 'Rush Hour Deslizar Bloques', 'Tangram Silueta', 'Tablero de madera, Tekí atrapado al centro', 'Planificación secuencial, resolución espacial'],
            ['MJ10_PRIME_CUPS', 10, 'N2', 'Prime Cups', 'HYBRID_ENGINE', 1, 'Cálculo Mental Rápido', 'Speed Cups Cubetas', 'Tekí con pizarra, botones tipo cubeta de pintura', 'Cálculo mental, planificación motora, velocidad'],
            ['MJ11_DOMINO_QWIRKLE', 11, 'N2', 'Dominó Qwirkle', 'GRID_ENGINE', 0, 'Qwirkle Color/Forma', 'Emparejamiento Extremos Dominó', 'Tablero rústico, Tekí animando con regadera', 'Patrones visuales, estrategia a largo plazo'],
            ['MJ12_DETECTIVE_DADOS', 12, 'N2', 'Detective Dados', 'CARD_ENGINE', 0, 'Yahtzee 3 Dados Virtuales', 'Ecuación Matemática Objetivo', 'Mesa de taller, Tekí con lupa y dados de madera', 'Cálculo mental, gestión de probabilidad'],
            ['MJ13_TWISTER_LOGICO', 13, 'N2', 'Twister Lógico', 'GRAPH_ENGINE', 0, 'Instrucción Espacial Cruzada', 'Arrastrar y Soltar Secuencial', 'Tapete digital, Tekí en movimiento', 'Coordinación motora, percepción espacial'],
            ['MJ14_SUM_RUMMY', 14, 'N2', 'Sum-Rummy', 'HYBRID_ENGINE', 1, 'Secuencias Rummykub', 'Sumas y Restas Sum Swamp', 'Tablero numérico sobre terreno de taller', 'Funciones ejecutivas, cálculo, anticipación'],
            ['MJ15_TETRIS_PUZZLE', 15, 'N2', 'Tetris-Puzzle', 'GRID_ENGINE', 0, 'Encaje Tetris 10x20', 'Silueta Oculta de Tekí', 'Fondo de taller, piezas metálicas y de madera', 'Rotación mental, planificación motora, persistencia'],
            ['MJ16_LABERINTO_MEMORIA', 16, 'N2', 'Laberinto Memoria', 'GRAPH_ENGINE', 0, 'Observación Ruta 3s', 'Path Tracking Sin Guía', 'Jardín del taller, Tekí recorre la ruta', 'Memoria de trabajo visual, planificación'],

            // N3 (17-24)
            ['MJ17_EL_CULPABLE', 17, 'N3', 'El Culpable', 'CARD_ENGINE', 0, 'Pistas Visuales Similo', 'Descarte Condicional Cluedo', 'Patio escolar, Tekí señala sospechosos', 'Razonamiento deductivo, inferencia social'],
            ['MJ18_HISTORIA_RAPIDA', 18, 'N3', 'Historia Rápida', 'HYBRID_ENGINE', 1, 'Boggle Sopa de Letras', 'Redacción Resolutiva', 'Tekí con libreta y letras flotantes', 'Fluidez verbal, creatividad narrativa'],
            ['MJ19_LOST_VALLEY_DILEMA', 19, 'N3', 'Lost Valley Dilema', 'NARRATIVE_ENGINE', 0, 'Lectura Límite Typewriter', 'Mediación Ética 3 Vías', 'Conflicto simulado, Tekí narra la escena', 'Comprensión lectora, razonamiento moral'],
            ['MJ20_BANANAGRAMS_VIRUS', 20, 'N3', 'Bananagrams Virus', 'GRID_ENGINE', 0, 'Formación Rápida de Palabras', 'Contención de Avance cada 5s', 'Tekí con efecto glitch, letras cayendo', 'Fluidez léxica, velocidad bajo presión'],
            ['MJ21_SCRABBLE_UNO', 21, 'N3', 'Scrabble Uno', 'HYBRID_ENGINE', 1, 'Fichas de Letras', 'Regla Color/Valor Cartas Uno', 'Tablero escolar, cartas de colores', 'Flexibilidad cognitiva, vocabulario, estrategia'],
            ['MJ22_BRAIN_BOX_SIMILO', 22, 'N3', 'Brain Box Similo', 'NARRATIVE_ENGINE', 0, 'Observación Escena 5s', 'Pista Inferencial Similo', 'Escena del patio, Tekí señala respuesta', 'Memoria visual, inferencia, atención selectiva'],
            ['MJ23_STORY_CLUEDO', 23, 'N3', 'Story Cluedo', 'NARRATIVE_ENGINE', 0, 'Dados Narrativos Story Cubes', 'Argumentación Lógica Cluedo', 'Patio escolar, Tekí con dados en mano', 'Creatividad, razonamiento asociativo'],
            ['MJ24_ZANIMATCH_ESCALERAS', 24, 'N3', 'Zanimatch Escaleras', 'CARD_ENGINE', 0, 'Coincidencia Rápida Cartas', 'Tablero Serpientes y Escaleras', 'Tablero colorido, Tekí sube o baja', 'Atención sostenida, tolerancia a frustración'],

            // N4 (25-32)
            ['MJ25_OJO_DE_HALCON', 25, 'N4', 'Ojo de Halcón', 'HYBRID_ENGINE', 1, 'Memory Pares Dinámicos', 'Camuflaje Visual Pictureka', 'Escenario ordenado/caótico, Tekí con lupa gigante', 'Memoria de trabajo, agudeza visual'],
            ['MJ26_RED_LOGICA', 26, 'N4', 'Red Lógica', 'GRAPH_ENGINE', 0, 'Conexión Nodos Connect', 'Regla Color/Forma Qwirkle', 'Nodos de energía, Tekí al centro con bata', 'Pensamiento sistémico, visión holística'],
            ['MJ27_TANGRAM_LOGICO', 27, 'N4', 'Tangram Lógico', 'HYBRID_ENGINE', 1, 'Silueta Polígonos 2D', 'Agrupación Atributos SET', 'Piezas holográficas, Tekí con plano', 'Rotación mental, flexibilidad cognitiva'],
            ['MJ28_CONSTRUCTOR_HISTORIAS', 28, 'N4', 'Constructor Historias', 'HYBRID_ENGINE', 1, 'Apilado Secuencial de Bloques', 'Coherencia Narrativa Sistémica', 'Torre de bloques, Tekí observa con tableta', 'Razonamiento abstracto, planificación'],
            ['MJ29_PUZZLE_A_CIEGAS', 29, 'N4', 'Puzzle a Ciegas', 'GRID_ENGINE', 0, 'Memorización Imagen 10s', 'Sliding Puzzle 3x3 sin guía', 'Tekí con ojos vendados, piezas flotantes', 'Memoria fotográfica, visoespacialidad'],
            ['MJ30_CORTEX_QWIRKLE', 30, 'N4', 'Cortex Qwirkle', 'HYBRID_ENGINE', 1, 'Tablero Qwirkle', 'Micro-Reto Cortex cada 3 turnos', 'Tablero técnico, Tekí con cronómetro', 'Flexibilidad atencional, velocidad de respuesta'],
            ['MJ31_BUSQUEDA_PATRONES', 31, 'N4', 'Búsqueda Patrones', 'GRAPH_ENGINE', 0, 'Búsqueda en Desorden Visual', 'Secuencia Matemática Rummykub', 'Números esparcidos, Tekí con libreta', 'Reconocimiento de patrones, agudeza'],
            ['MJ32_LABERINTO_MENTAL', 32, 'N4', 'Laberinto Mental', 'GRAPH_ENGINE', 0, 'Laberinto Paredes Ocultas', 'Memoria Visoespacial', 'Laberinto oscuro, Tekí con linterna', 'Memoria visoespacial, persistencia'],

            // N5 (33-40)
            ['MJ33_CAOS_TOTAL', 33, 'N5', 'Caos Total', 'HYBRID_ENGINE', 1, 'Reto Cortex Veloz', 'Inhibición Jungle Speed', 'Escenario en alerta, palanca de emergencia central', 'Control inhibitorio, reflejos bajo estrés'],
            ['MJ34_CONTEO_SECRETO', 34, 'N5', 'Conteo Secreto', 'HYBRID_ENGINE', 1, 'Código Mastermind', 'Conteo Estímulos Halli Galli', 'Tekí con casco, elementos de recursos', 'Cálculo bajo estrés, deducción'],
            ['MJ35_ALARMA_EMERGENCIA', 35, 'N5', 'Alarma Emergencia', 'HYBRID_ENGINE', 1, 'Secuencia Simon', 'Evitación Panel Trampa Blitz', 'Tekí con alarma, paneles de emergencia', 'Memoria de trabajo, control inhibitorio'],
            ['MJ36_ESCAPE_RAPIDO', 36, 'N5', 'Escape Rápido', 'CARD_ENGINE', 0, 'Secuencia Rápida Ligretto', 'Liberación Rush Hour', 'Tekí corriendo, cartas-llave de acceso', 'Planificación bajo presión, velocidad'],
            ['MJ37_PACIENTE_CERO', 37, 'N5', 'Paciente Cero', 'CARD_ENGINE', 0, 'Deducción Cluedo', 'Trazado Analítico de Fallas', 'Tekí en prevención, nodos en cuarentena', 'Razonamiento deductivo, inferencia'],
            ['MJ38_DECISION_MILISEGUNDOS', 38, 'N5', 'Decisión Milisegundos', 'NARRATIVE_ENGINE', 0, 'Lectura Typewriter <2s', 'Cambio Cromático Inhibitorio', 'Megáfono en mano, dilema en pantalla', 'Velocidad de lectura, razonamiento moral'],
            ['MJ39_CODIGO_FISICO', 39, 'N5', 'Código Físico', 'GRID_ENGINE', 0, 'Botones Speed Cups', 'Deducción Exacta Mastermind', 'Panel de control, botones de emergencia', 'Memoria de trabajo, coordinación motora'],
            ['MJ40_SUPERVIVENCIA', 40, 'N5', 'Supervivencia', 'HYBRID_ENGINE', 1, 'Retos Cortex Rápidos', 'Tablero Avance/Retroceso', 'Tabla de supervivencia, escombros distractores', 'Flexibilidad cognitiva, resiliencia'],
        ];

        foreach ($microjuegos as [
            $codigoMicrojuego,
            $numeroCatalogo,
            $codigoNivel,
            $nombre,
            $tipoMotor,
            $esHibrido,
            $mecanicaPrimaria,
            $mecanicaSecundaria,
            $disenoVisual,
            $aportePsicometrico,
        ]) {
            DB::statement(
                'INSERT INTO cat_microjuegos_mision (
                    codigo_microjuego, numero_catalogo, codigo_nivel, nombre, tipo_motor,
                    es_hibrido, mecanica_primaria, mecanica_secundaria, diseno_visual,
                    aporte_psicometrico, nivel_maximo, activo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 15, 1)
                ON DUPLICATE KEY UPDATE
                    numero_catalogo = VALUES(numero_catalogo),
                    codigo_nivel = VALUES(codigo_nivel),
                    nombre = VALUES(nombre),
                    tipo_motor = VALUES(tipo_motor),
                    es_hibrido = VALUES(es_hibrido),
                    mecanica_primaria = VALUES(mecanica_primaria),
                    mecanica_secundaria = VALUES(mecanica_secundaria),
                    diseno_visual = VALUES(diseno_visual),
                    aporte_psicometrico = VALUES(aporte_psicometrico),
                    nivel_maximo = 15,
                    activo = 1',
                [
                    $codigoMicrojuego,
                    $numeroCatalogo,
                    $codigoNivel,
                    $nombre,
                    $tipoMotor,
                    $esHibrido,
                    $mecanicaPrimaria,
                    $mecanicaSecundaria,
                    $disenoVisual,
                    $aportePsicometrico,
                ]
            );
        }

        // =========================================================================
        // 2. TABLA DE PERFIL ARCADE OPT-IN (`perfil_arcade_alias`)
        // =========================================================================
        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_arcade_alias (
                curp_alumno CHAR(18) NOT NULL PRIMARY KEY,
                alias_jugador VARCHAR(20) NOT NULL,
                codigo_avatar VARCHAR(30) NOT NULL DEFAULT 'TEKI_AR',
                opt_in_activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_paa_alias_jugador (alias_jugador),
                CONSTRAINT fk_paa_persona FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // =========================================================================
        // 3. TABLA DE RANKING ARCADE NORMALIZADA (`ranking_arcade_mision`)
        // =========================================================================
        DB::statement("
            CREATE TABLE IF NOT EXISTS ranking_arcade_mision (
                codigo_registro_ranking VARCHAR(40) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                alias_jugador VARCHAR(20) NOT NULL,
                codigo_avatar VARCHAR(30) NOT NULL DEFAULT 'TEKI_AR',
                codigo_microjuego VARCHAR(30) NOT NULL,
                codigo_nivel VARCHAR(20) NOT NULL,
                nivel_alcanzado TINYINT UNSIGNED NOT NULL DEFAULT 1,
                tiempo_total_ms INT UNSIGNED NOT NULL DEFAULT 0,
                errores_cometidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
                precision_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 100.00,
                cambio_mecanica_ms INT UNSIGNED NULL,
                fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_ram_curp_microjuego (curp_alumno, codigo_microjuego),
                INDEX idx_ram_microjuego_desempate (codigo_microjuego, nivel_alcanzado, tiempo_total_ms, precision_porcentaje),
                INDEX idx_ram_nivel_desempate (codigo_nivel, nivel_alcanzado, tiempo_total_ms),
                INDEX idx_ram_curp (curp_alumno),
                CONSTRAINT fk_ram_microjuego FOREIGN KEY (codigo_microjuego) REFERENCES cat_microjuegos_mision (codigo_microjuego) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_ram_nivel FOREIGN KEY (codigo_nivel) REFERENCES cat_nivel_metamorfosis (codigo_nivel) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // =========================================================================
        // 4. VISTAS NORMALIZADAS DE LECTURA (SP-ONLY GOVERNANCE)
        // =========================================================================
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_mision_catalogo_microjuegos AS
            SELECT
                codigo_microjuego,
                numero_catalogo,
                codigo_nivel,
                nombre,
                tipo_motor,
                es_hibrido,
                mecanica_primaria,
                mecanica_secundaria,
                diseno_visual,
                aporte_psicometrico,
                nivel_maximo,
                activo
            FROM cat_microjuegos_mision
            WHERE activo = 1
            ORDER BY numero_catalogo ASC;

            CREATE OR REPLACE VIEW vw_mision_perfil_arcade_alias AS
            SELECT
                curp_alumno,
                alias_jugador,
                codigo_avatar,
                opt_in_activo,
                fecha_actualizacion
            FROM perfil_arcade_alias;

            CREATE OR REPLACE VIEW vw_mision_ranking_arcade AS
            SELECT
                ram.codigo_registro_ranking,
                ram.curp_alumno,
                ram.alias_jugador,
                ram.codigo_avatar,
                ram.codigo_microjuego,
                cmm.nombre AS nombre_microjuego,
                ram.codigo_nivel,
                cmm.tipo_motor,
                ram.nivel_alcanzado,
                ram.tiempo_total_ms,
                ram.errores_cometidos,
                ram.precision_porcentaje,
                ram.cambio_mecanica_ms,
                ram.fecha_registro
            FROM ranking_arcade_mision ram
            INNER JOIN cat_microjuegos_mision cmm
                ON cmm.codigo_microjuego = ram.codigo_microjuego;
        SQL);

        // =========================================================================
        // 5. PROCEDIMIENTOS ALMACENADOS BLINDADOS
        // =========================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mision_configurar_alias_arcade');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_mision_configurar_alias_arcade(
                IN p_curp CHAR(18),
                IN p_alias VARCHAR(60),
                IN p_avatar VARCHAR(30),
                IN p_opt_in TINYINT(1)
            )
            BEGIN
                DECLARE v_curp CHAR(18);
                DECLARE v_alias VARCHAR(60);
                DECLARE v_avatar VARCHAR(30);
                DECLARE v_opt_in TINYINT(1);
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET v_curp = UPPER(TRIM(COALESCE(p_curp, '')));
                SET v_alias = TRIM(COALESCE(p_alias, ''));
                SET v_avatar = COALESCE(NULLIF(UPPER(TRIM(COALESCE(p_avatar, ''))), ''), 'TEKI_AR');
                SET v_opt_in = IF(COALESCE(p_opt_in, 1) = 1, 1, 0);

                IF v_curp = '' OR NOT EXISTS (SELECT 1 FROM personas WHERE curp = v_curp) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] Participante no encontrado en el padrón de personas.';
                END IF;

                IF v_alias = '' OR CHAR_LENGTH(v_alias) < 3 OR CHAR_LENGTH(v_alias) > 20 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El alias debe tener entre 3 y 20 caracteres.';
                END IF;

                IF EXISTS (
                    SELECT 1
                    FROM perfil_arcade_alias
                    WHERE UPPER(alias_jugador) = UPPER(v_alias)
                      AND curp_alumno <> v_curp
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] El alias seleccionado ya está en uso por otro participante.';
                END IF;

                START TRANSACTION;

                INSERT INTO perfil_arcade_alias (
                    curp_alumno,
                    alias_jugador,
                    codigo_avatar,
                    opt_in_activo,
                    fecha_actualizacion
                )
                VALUES (
                    v_curp,
                    v_alias,
                    v_avatar,
                    v_opt_in,
                    NOW()
                )
                ON DUPLICATE KEY UPDATE
                    alias_jugador = VALUES(alias_jugador),
                    codigo_avatar = VALUES(codigo_avatar),
                    opt_in_activo = VALUES(opt_in_activo),
                    fecha_actualizacion = NOW();

                UPDATE ranking_arcade_mision
                SET alias_jugador = v_alias,
                    codigo_avatar = v_avatar
                WHERE curp_alumno = v_curp;

                COMMIT;

                SELECT
                    curp_alumno,
                    alias_jugador,
                    codigo_avatar,
                    opt_in_activo,
                    fecha_actualizacion
                FROM vw_mision_perfil_arcade_alias
                WHERE curp_alumno = v_curp
                LIMIT 1;
            END;
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mision_registrar_ranking_arcade');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_mision_registrar_ranking_arcade(
                IN p_curp CHAR(18),
                IN p_codigo_microjuego VARCHAR(60),
                IN p_nivel_alcanzado INT,
                IN p_tiempo_total_ms INT,
                IN p_errores INT,
                IN p_precision DECIMAL(8,2),
                IN p_cambio_mecanica_ms INT
            )
            BEGIN
                DECLARE v_curp CHAR(18);
                DECLARE v_codigo_microjuego VARCHAR(60);
                DECLARE v_codigo_nivel VARCHAR(20);
                DECLARE v_activo_microjuego TINYINT(1) DEFAULT 0;
                DECLARE v_nivel_maximo TINYINT UNSIGNED DEFAULT 15;
                DECLARE v_nivel TINYINT UNSIGNED DEFAULT 1;
                DECLARE v_tiempo_ms INT UNSIGNED DEFAULT 0;
                DECLARE v_errores TINYINT UNSIGNED DEFAULT 0;
                DECLARE v_precision DECIMAL(5,2) DEFAULT 100.00;
                DECLARE v_cambio_ms INT UNSIGNED DEFAULT NULL;
                DECLARE v_alias VARCHAR(20);
                DECLARE v_avatar VARCHAR(30);
                DECLARE v_codigo_registro VARCHAR(40);
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_prev_nivel TINYINT UNSIGNED DEFAULT 1;
                DECLARE v_prev_tiempo INT UNSIGNED DEFAULT 0;
                DECLARE v_prev_precision DECIMAL(5,2) DEFAULT 0.00;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET v_curp = UPPER(TRIM(COALESCE(p_curp, '')));
                SET v_codigo_microjuego = UPPER(TRIM(COALESCE(p_codigo_microjuego, '')));

                IF v_curp = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La CURP del participante es obligatoria.';
                END IF;

                IF v_codigo_microjuego = '' OR NOT EXISTS (
                    SELECT 1 FROM cat_microjuegos_mision WHERE codigo_microjuego = v_codigo_microjuego
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] El microjuego especificado no existe en el catálogo.';
                END IF;

                SELECT codigo_nivel, activo, nivel_maximo
                INTO v_codigo_nivel, v_activo_microjuego, v_nivel_maximo
                FROM cat_microjuegos_mision
                WHERE codigo_microjuego = v_codigo_microjuego
                LIMIT 1;

                IF COALESCE(v_activo_microjuego, 0) <> 1 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El microjuego especificado se encuentra inactivo.';
                END IF;

                SET v_nivel = LEAST(GREATEST(COALESCE(p_nivel_alcanzado, 1), 1), LEAST(GREATEST(COALESCE(v_nivel_maximo, 15), 1), 15));
                SET v_tiempo_ms = GREATEST(COALESCE(p_tiempo_total_ms, 0), 0);
                SET v_errores = LEAST(GREATEST(COALESCE(p_errores, 0), 0), 255);
                SET v_precision = LEAST(GREATEST(COALESCE(p_precision, 100.00), 0.00), 100.00);
                SET v_cambio_ms = IF(p_cambio_mecanica_ms IS NULL, NULL, GREATEST(p_cambio_mecanica_ms, 0));

                IF EXISTS (SELECT 1 FROM perfil_arcade_alias WHERE curp_alumno = v_curp) THEN
                    SELECT alias_jugador, codigo_avatar
                    INTO v_alias, v_avatar
                    FROM perfil_arcade_alias
                    WHERE curp_alumno = v_curp
                    LIMIT 1;
                ELSE
                    SET v_alias = CONCAT('IGUANA-', UPPER(SUBSTRING(SHA2(v_curp, 256), 1, 6)));
                    SET v_avatar = 'TEKI_AR';
                END IF;

                SET v_codigo_registro = CONCAT('RK-', UPPER(SUBSTRING(SHA2(CONCAT(v_curp, ':', v_codigo_microjuego), 256), 1, 32)));

                START TRANSACTION;

                SELECT COUNT(*) INTO v_existe
                FROM ranking_arcade_mision
                WHERE curp_alumno = v_curp
                  AND codigo_microjuego = v_codigo_microjuego
                FOR UPDATE;

                IF v_existe = 0 THEN
                    INSERT INTO ranking_arcade_mision (
                        codigo_registro_ranking,
                        curp_alumno,
                        alias_jugador,
                        codigo_avatar,
                        codigo_microjuego,
                        codigo_nivel,
                        nivel_alcanzado,
                        tiempo_total_ms,
                        errores_cometidos,
                        precision_porcentaje,
                        cambio_mecanica_ms,
                        fecha_registro
                    )
                    VALUES (
                        v_codigo_registro,
                        v_curp,
                        v_alias,
                        v_avatar,
                        v_codigo_microjuego,
                        v_codigo_nivel,
                        v_nivel,
                        v_tiempo_ms,
                        v_errores,
                        v_precision,
                        v_cambio_ms,
                        NOW()
                    );
                ELSE
                    SELECT codigo_registro_ranking, nivel_alcanzado, tiempo_total_ms, precision_porcentaje
                    INTO v_codigo_registro, v_prev_nivel, v_prev_tiempo, v_prev_precision
                    FROM ranking_arcade_mision
                    WHERE curp_alumno = v_curp
                      AND codigo_microjuego = v_codigo_microjuego
                    LIMIT 1;

                    IF (v_nivel > v_prev_nivel)
                       OR (v_nivel = v_prev_nivel AND v_tiempo_ms < v_prev_tiempo)
                       OR (v_nivel = v_prev_nivel AND v_tiempo_ms = v_prev_tiempo AND v_precision > v_prev_precision)
                    THEN
                        UPDATE ranking_arcade_mision
                        SET alias_jugador = v_alias,
                            codigo_avatar = v_avatar,
                            codigo_nivel = v_codigo_nivel,
                            nivel_alcanzado = v_nivel,
                            tiempo_total_ms = v_tiempo_ms,
                            errores_cometidos = v_errores,
                            precision_porcentaje = v_precision,
                            cambio_mecanica_ms = v_cambio_ms,
                            fecha_registro = NOW()
                        WHERE codigo_registro_ranking = v_codigo_registro;
                    END IF;
                END IF;

                COMMIT;

                SELECT
                    codigo_registro_ranking,
                    curp_alumno,
                    alias_jugador,
                    codigo_avatar,
                    codigo_microjuego,
                    nombre_microjuego,
                    codigo_nivel,
                    tipo_motor,
                    nivel_alcanzado,
                    tiempo_total_ms,
                    errores_cometidos,
                    precision_porcentaje,
                    cambio_mecanica_ms,
                    fecha_registro
                FROM vw_mision_ranking_arcade
                WHERE codigo_registro_ranking = v_codigo_registro
                LIMIT 1;
            END;
        SQL);

        // =========================================================================
        // 6. ACTUALIZACIÓN DE sp_sanear_cuentas_demo CONSERVANDO CUERPO DE 000124
        // =========================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                DECLARE v_hay_temporales INT DEFAULT 0;

                -- A. Respuestas y exámenes de cuentas canónicas DEMO base
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                DELETE er FROM evaluaciones_respuestas er
                LEFT JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                WHERE (eh.curp IS NOT NULL AND eh.curp LIKE 'DEMO%')
                   OR er.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR er.folio_examen LIKE 'EXMATEAL0%'
                   OR er.folio_examen LIKE 'EXFISIAL0%'
                   OR er.folio_examen LIKE 'EXQUIMAL0%';

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                WHERE rv.curp_alumno LIKE 'DEMO%';

                DELETE FROM reprogramacion_ventana WHERE curp_alumno LIKE 'DEMO%';

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%' AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%';

                DELETE FROM examenes_hechos
                WHERE curp LIKE 'DEMO%' AND folio_examen NOT LIKE 'EX-SIM-DEMO%';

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
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                -- B. Reactivos demo canónicos
                UPDATE reactivos
                SET codigo_estado = 'APRO'
                WHERE clave_reactivo LIKE 'READEM%';

                UPDATE reactivos_psicometricos
                SET activo = 1
                WHERE clave_reactivo_psi LIKE 'IQDEM%'
                   OR clave_reactivo_psi LIKE 'VOCDEM%';

                -- C. Datos transaccionales, psicométricos y Arcade DEMO
                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%';
                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                WHERE ea.curp_alumno LIKE 'DEMO%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%';
                DELETE pf FROM perfil_features pf
                INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE ev FROM perfil_evento ev
                INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM ranking_arcade_mision WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_arcade_alias WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%';

                UPDATE inscripciones
                SET codigo_estado = 'CONF'
                WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                -- D. Solo si existen artefactos creados en Sandbox, purgar tablas dinámicas
                SELECT COUNT(*) INTO v_hay_temporales FROM sandbox_registros_temporales;
                IF v_hay_temporales > 0 THEN
                    -- Exámenes temporales
                    DELETE ra FROM respuestas_alumnos ra
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = ra.folio_examen;

                    DELETE er FROM evaluaciones_respuestas er
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = er.folio_examen;

                    DELETE xr FROM examenes_reactivos xr
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = xr.folio_examen;

                    DELETE eh FROM examenes_hechos eh
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen;

                    -- Reactivos STEM temporales
                    DELETE ra FROM respuestas_alumnos ra
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = ra.clave_reactivo;

                    DELETE er FROM evaluaciones_respuestas er
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = er.clave_reactivo;

                    DELETE xr FROM examenes_reactivos xr
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = xr.clave_reactivo;

                    DELETE ij FROM imagenes_justificacion ij
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = ij.clave_reactivo;

                    DELETE mr FROM metricas_reactivos mr
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = mr.clave_reactivo;

                    DELETE o FROM opciones_respuesta o
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = o.clave_reactivo;

                    DELETE r FROM reactivos r
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo;

                    -- Reactivos Psicométricos temporales
                    DELETE rap FROM respuestas_aspirantes_psi rap
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rap.clave_reactivo_psi;

                    DELETE op FROM opciones_psicometricas op
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = op.clave_reactivo_psi;

                    DELETE rp FROM reactivos_psicometricos rp
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi;

                    -- Inscripciones temporales
                    DELETE ie FROM inscripciones_ejes ie
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ie.folio_inscripcion;

                    DELETE rap FROM respuestas_aspirantes_psi rap
                    INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                    DELETE ea FROM evaluaciones_aspirantes ea
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                    DELETE i FROM inscripciones i
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = i.folio_inscripcion
                    WHERE i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                    -- Alumnos y Docentes efímeros creados en Sandbox
                    DELETE ram FROM ranking_arcade_mision ram
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ram.curp_alumno
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE paa FROM perfil_arcade_alias paa
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = paa.curp_alumno
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE aee FROM alumno_elegibilidad_eje aee
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = aee.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE asr FROM alumno_sede_registro asr
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = asr.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE hap FROM historial_alumnos_plantel hap
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = hap.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE cdp FROM convocatoria_docentes_plantel cdp
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = cdp.curp_docente
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                    DELETE hdp FROM historial_docentes_plantel hdp
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = hdp.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                    DELETE pc FROM plantel_coordinadores pc
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = pc.curp_coordinador
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE ue FROM usuario_ejes ue
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ue.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE up FROM usuario_planteles up
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = up.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                    DELETE ur FROM usuario_roles ur
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ur.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                    DELETE upe FROM usuario_perfiles upe
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = upe.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE usec FROM usuario_secciones_estado usec
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = usec.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE pu FROM preferencias_usuario pu
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = pu.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE hc FROM historial_contrasenas hc
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = hc.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE trc FROM tokens_recuperacion_contrasena trc
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = trc.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE a FROM alumnos a
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = a.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND NOT EXISTS (SELECT 1 FROM inscripciones i WHERE i.curp_alumno = a.curp)
                      AND NOT EXISTS (SELECT 1 FROM evaluaciones_aspirantes ea WHERE ea.curp_alumno = a.curp)
                      AND NOT EXISTS (SELECT 1 FROM historial_alumnos_plantel hap WHERE hap.curp = a.curp);

                    DELETE d FROM docentes d
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = d.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                      AND NOT EXISTS (SELECT 1 FROM reactivos r WHERE r.curp_autor = d.curp)
                      AND NOT EXISTS (SELECT 1 FROM inscripciones_ejes ie WHERE ie.curp_docente_asesor = d.curp)
                      AND NOT EXISTS (SELECT 1 FROM convocatoria_docentes_plantel cdp WHERE cdp.curp_docente = d.curp)
                      AND NOT EXISTS (SELECT 1 FROM historial_docentes_plantel hdp WHERE hdp.curp = d.curp);

                    DELETE ca FROM cuentas_acceso ca
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ca.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                      AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM convocatoria_planteles_participantes cpp WHERE cpp.curp_valido_por = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM preferencias_usuario pu WHERE pu.curp = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM historial_contrasenas hc WHERE hc.curp = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM tokens_recuperacion_contrasena trc WHERE trc.curp = ca.curp);

                    DELETE p FROM personas p
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = p.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                      AND NOT EXISTS (SELECT 1 FROM cuentas_acceso ca WHERE ca.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM directores dir WHERE dir.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM plantel_coordinadores pc WHERE pc.curp_coordinador = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM planteles_configuracion pconf WHERE pconf.curp_director_actual = p.curp OR pconf.curp_enlace_academico = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM cat_firmante_autorizado cfa WHERE cfa.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM documentos_expedidos dexp WHERE dexp.curp_destinatario = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM reprogramacion_ventana rv WHERE rv.curp_alumno = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM dictamenes_doble_arbitro dda WHERE dda.curp_sustentante = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM evaluaciones_respuestas er WHERE er.curp_evaluador = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM examenes_hechos eh WHERE eh.curp_evaluador_verifico = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM alumno_elegibilidad_eje aee WHERE aee.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM alumno_sede_registro asr WHERE asr.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM auditoria_eventos_atomicos aea WHERE aea.curp_actor = p.curp);

                    DELETE FROM sandbox_registros_temporales;
                END IF;

                -- E. Restaurar datos canónicos de perfiles base DEMO
                UPDATE personas
                SET nombre = 'JUAN CARLOS',
                    primer_apellido = 'HERNANDEZ',
                    segundo_apellido = 'SALAZAR',
                    codigo_genero = 'M',
                    telefono = '3191234501',
                    correo_electronico = 'demo.alumno@retoiguana.mx'
                WHERE curp = 'DEMO010101HNNSAL01';

                UPDATE alumnos
                SET numero_control_ems = 'DEMO-2027-01',
                    semestre = 4
                WHERE curp = 'DEMO010101HNNSAL01';

                UPDATE personas SET nombre = 'DIRECTOR DEMO', primer_apellido = 'PLANTEL', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.director@retoiguana.mx', telefono = '3191234502' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE personas SET nombre = 'COORDINADOR DEMO', primer_apellido = 'ACADEMICO', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.coordinador@retoiguana.mx', telefono = '3191234503' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE personas SET nombre = 'DOCENTE ASESOR DEMO', primer_apellido = 'EVALUADOR', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.evaluador@retoiguana.mx', telefono = '3191234504' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE personas SET nombre = 'DOCENTE DEMO', primer_apellido = 'ACADEMICO', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.docente@retoiguana.mx', telefono = '3191234505' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE personas SET nombre = 'ORIENTADOR VOCACIONAL DEMO', primer_apellido = 'TUTORIA', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.orientador@retoiguana.mx', telefono = '3191234507' WHERE curp = 'DEMO010101HNNSOR07';

                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.director@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.coordinador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.evaluador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.docente@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.orientador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSOR07';
            END;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mision_registrar_ranking_arcade');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mision_configurar_alias_arcade');
        DB::unprepared('DROP VIEW IF EXISTS vw_mision_ranking_arcade');
        DB::unprepared('DROP VIEW IF EXISTS vw_mision_perfil_arcade_alias');
        DB::unprepared('DROP VIEW IF EXISTS vw_mision_catalogo_microjuegos');
        DB::statement('DROP TABLE IF EXISTS ranking_arcade_mision');
        DB::statement('DROP TABLE IF EXISTS perfil_arcade_alias');
        DB::statement('DROP TABLE IF EXISTS cat_microjuegos_mision');
    }
};
