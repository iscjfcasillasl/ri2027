<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-004 — Evolución Relacional Neuro-Inclusiva de Misión Instinto (Línea 1 RIASEC + Línea 2 Psicometría).
 *
 * Cumplimiento estricto de `.agent/rules/02-mision-instinto-bd-y-ux.md` y `01-arquitectura-reto-iguana.md`:
 * - Nomenclatura estricta `mi_l1_*` / `mi_l2_*`, `vw_mi_l1_*` / `vw_mi_l2_*`, `sp_mi_l1_*` / `sp_mi_l2_*`.
 * - Cero columnas `id`, `pk` o `uid`; claves primarias naturales o compuestas descriptivas.
 * - Cero `AUTO_INCREMENT`, cero `ENUM`, 100% español `snake_case` <= 64 caracteres.
 * - `esquema_visual_json` permitido únicamente para directivas de renderizado visual.
 * - Snapshots históricos obligatorios: `clave_plantel_historico`, `codigo_subsistema_historico`, `clave_generacion_escolar`.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Catálogos Línea 1 (RIASEC) y Estados de Sesión
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mi_l1_cat_dimensiones_riasec (
    codigo_dimension_riasec CHAR(1) NOT NULL,
    nombre_dimension VARCHAR(60) NOT NULL,
    descripcion_no_clinica VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (codigo_dimension_riasec)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mi_l1_cat_estados_sesion (
    codigo_estado_sesion VARCHAR(24) NOT NULL,
    nombre_estado VARCHAR(60) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (codigo_estado_sesion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        // 2. Sesiones y Respuestas Línea 1 (con Snapshots Históricos y Preferencias Neuro-Inclusivas)
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mi_l1_sesiones_vocacionales (
    folio_sesion_l1 CHAR(26) NOT NULL,
    curp_estudiante CHAR(18) NOT NULL,
    codigo_estado_sesion VARCHAR(24) NOT NULL DEFAULT 'ACTIVA',
    clave_plantel_historico VARCHAR(30) NULL,
    codigo_subsistema_historico VARCHAR(50) NULL,
    clave_generacion_escolar VARCHAR(16) NOT NULL,
    modo_dislexia_activo TINYINT(1) NOT NULL DEFAULT 0,
    audio_tts_activo TINYINT(1) NOT NULL DEFAULT 0,
    codigo_dimension_dominante CHAR(1) NULL,
    fecha_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fecha_cierre DATETIME NULL,
    PRIMARY KEY (folio_sesion_l1),
    KEY idx_mi_l1_ses_curp_estado (curp_estudiante, codigo_estado_sesion),
    KEY idx_mi_l1_ses_generacion (clave_generacion_escolar, clave_plantel_historico),
    CONSTRAINT fk_mi_l1_ses_persona
        FOREIGN KEY (curp_estudiante) REFERENCES personas (curp)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mi_l1_ses_estado
        FOREIGN KEY (codigo_estado_sesion) REFERENCES mi_l1_cat_estados_sesion (codigo_estado_sesion)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mi_l1_ses_plantel_hist
        FOREIGN KEY (clave_plantel_historico) REFERENCES planteles_medio_superior (clave_plantel)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mi_l1_ses_subsistema_hist
        FOREIGN KEY (codigo_subsistema_historico) REFERENCES cat_subsistemas (cve_subsistema)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mi_l1_ses_dim_dom
        FOREIGN KEY (codigo_dimension_dominante) REFERENCES mi_l1_cat_dimensiones_riasec (codigo_dimension_riasec)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mi_l1_respuestas_vocacionales (
    folio_sesion_l1 CHAR(26) NOT NULL,
    clave_reactivo_riasec VARCHAR(40) NOT NULL,
    codigo_dimension_riasec CHAR(1) NOT NULL,
    puntaje_likert TINYINT UNSIGNED NOT NULL,
    latencia_ms INT UNSIGNED NOT NULL DEFAULT 0,
    fecha_respuesta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (folio_sesion_l1, clave_reactivo_riasec),
    KEY idx_mi_l1_resp_dimension (codigo_dimension_riasec),
    CONSTRAINT fk_mi_l1_resp_sesion
        FOREIGN KEY (folio_sesion_l1) REFERENCES mi_l1_sesiones_vocacionales (folio_sesion_l1)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_mi_l1_resp_dimension
        FOREIGN KEY (codigo_dimension_riasec) REFERENCES mi_l1_cat_dimensiones_riasec (codigo_dimension_riasec)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        // 3. Catálogos, Sesiones e Intentos Línea 2 (Psicometría Cognitiva, Neuro-Inclusión y Micro-Juegos)
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mi_l2_cat_dominios_cognitivos (
    codigo_dominio_cognitivo VARCHAR(32) NOT NULL,
    nombre_dominio VARCHAR(80) NOT NULL,
    descripcion_no_clinica VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (codigo_dominio_cognitivo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mi_l2_catalogo_microjuegos (
    codigo_microjuego VARCHAR(40) NOT NULL,
    codigo_dominio_cognitivo VARCHAR(32) NOT NULL,
    numero_orden TINYINT UNSIGNED NOT NULL,
    nombre_microjuego VARCHAR(120) NOT NULL,
    instruccion_accesible VARCHAR(255) NOT NULL,
    esquema_visual_json JSON NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (codigo_microjuego),
    UNIQUE KEY uk_mi_l2_microjuego_orden (numero_orden),
    KEY idx_mi_l2_microjuego_dominio (codigo_dominio_cognitivo),
    CONSTRAINT fk_mi_l2_microjuego_dominio
        FOREIGN KEY (codigo_dominio_cognitivo) REFERENCES mi_l2_cat_dominios_cognitivos (codigo_dominio_cognitivo)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mi_l2_sesiones_cognitivas (
    folio_sesion_l2 CHAR(26) NOT NULL,
    curp_estudiante CHAR(18) NOT NULL,
    codigo_estado_sesion VARCHAR(24) NOT NULL DEFAULT 'ACTIVA',
    clave_plantel_historico VARCHAR(30) NULL,
    codigo_subsistema_historico VARCHAR(50) NULL,
    clave_generacion_escolar VARCHAR(16) NOT NULL,
    modo_dislexia_activo TINYINT(1) NOT NULL DEFAULT 0,
    audio_tts_activo TINYINT(1) NOT NULL DEFAULT 0,
    fecha_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fecha_cierre DATETIME NULL,
    PRIMARY KEY (folio_sesion_l2),
    KEY idx_mi_l2_ses_curp_estado (curp_estudiante, codigo_estado_sesion),
    KEY idx_mi_l2_ses_generacion (clave_generacion_escolar, clave_plantel_historico),
    CONSTRAINT fk_mi_l2_ses_persona
        FOREIGN KEY (curp_estudiante) REFERENCES personas (curp)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mi_l2_ses_estado
        FOREIGN KEY (codigo_estado_sesion) REFERENCES mi_l1_cat_estados_sesion (codigo_estado_sesion)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mi_l2_ses_plantel_hist
        FOREIGN KEY (clave_plantel_historico) REFERENCES planteles_medio_superior (clave_plantel)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mi_l2_ses_subsistema_hist
        FOREIGN KEY (codigo_subsistema_historico) REFERENCES cat_subsistemas (cve_subsistema)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mi_l2_intentos_microjuego (
    folio_sesion_l2 CHAR(26) NOT NULL,
    codigo_microjuego VARCHAR(40) NOT NULL,
    numero_intento SMALLINT UNSIGNED NOT NULL,
    latencia_promedio_ms INT UNSIGNED NOT NULL DEFAULT 0,
    indice_consistencia DECIMAL(6,4) NOT NULL DEFAULT 0.0000,
    completado TINYINT(1) NOT NULL DEFAULT 0,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (folio_sesion_l2, codigo_microjuego, numero_intento),
    KEY idx_mi_l2_int_microjuego (codigo_microjuego),
    CONSTRAINT fk_mi_l2_int_sesion
        FOREIGN KEY (folio_sesion_l2) REFERENCES mi_l2_sesiones_cognitivas (folio_sesion_l2)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_mi_l2_int_microjuego
        FOREIGN KEY (codigo_microjuego) REFERENCES mi_l2_catalogo_microjuegos (codigo_microjuego)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        // 4. Semillas Idempotentes de Catálogos (Cero Lenguaje Clínico)
        DB::unprepared(<<<'SQL'
INSERT INTO mi_l1_cat_dimensiones_riasec (codigo_dimension_riasec, nombre_dimension, descripcion_no_clinica, activo)
VALUES
    ('R', 'Realista', 'Afinidad por actividades prácticas, técnicas, laboratorio y operación de sistemas.', 1),
    ('I', 'Investigativo', 'Afinidad por observación, análisis sistemático, ciencia y solución de problemas.', 1),
    ('A', 'Artístico', 'Afinidad por expresión creativa, diseño visual, arquitectura e innovación.', 1),
    ('S', 'Social', 'Afinidad por colaboración, acompañamiento formativo y proyectos comunitarios.', 1),
    ('E', 'Emprendedor', 'Afinidad por coordinación de equipos, iniciativa estratégica y proyectos productivos.', 1),
    ('C', 'Convencional', 'Afinidad por organización, precisión operativa, análisis estructurado y calidad.', 1)
ON DUPLICATE KEY UPDATE
    nombre_dimension = VALUES(nombre_dimension),
    descripcion_no_clinica = VALUES(descripcion_no_clinica),
    activo = VALUES(activo);
SQL);

        DB::unprepared(<<<'SQL'
INSERT INTO mi_l1_cat_estados_sesion (codigo_estado_sesion, nombre_estado, activo)
VALUES
    ('ACTIVA', 'En curso', 1),
    ('PAUSADA', 'En pausa', 1),
    ('FINALIZADA', 'Completada', 1),
    ('CANCELADA', 'Cerrada sin concluir', 1)
ON DUPLICATE KEY UPDATE
    nombre_estado = VALUES(nombre_estado),
    activo = VALUES(activo);
SQL);

        DB::unprepared(<<<'SQL'
INSERT INTO mi_l2_cat_dominios_cognitivos (codigo_dominio_cognitivo, nombre_dominio, descripcion_no_clinica, activo)
VALUES
    ('ATENCION_SOSTENIDA', 'Enfoque Sostenido', 'Capacidad para mantener el foco en estímulos relevantes en secuencias prolongadas.', 1),
    ('MEMORIA_TRABAJO', 'Retención Operativa', 'Manejo activo de patrones, pasos y relaciones visuales en tareas secuenciales.', 1),
    ('FLEXIBILIDAD_COGNITIVA', 'Adaptación de Estrategia', 'Ajuste ágil ante cambios de reglas o rutas alternativas en un entorno dinámico.', 1),
    ('RAZONAMIENTO_VISOESPACIAL', 'Orientación Espacial', 'Rotación mental, conexión de redes y proyección geométrica en dos dimensiones.', 1),
    ('CONTROL_INHIBITORIO', 'Pausa Reflexiva', 'Selección serena de respuestas precisas evitando impulsos automáticos.', 1)
ON DUPLICATE KEY UPDATE
    nombre_dominio = VALUES(nombre_dominio),
    descripcion_no_clinica = VALUES(descripcion_no_clinica),
    activo = VALUES(activo);
SQL);

        DB::unprepared(<<<'SQL'
INSERT INTO mi_l2_catalogo_microjuegos (codigo_microjuego, codigo_dominio_cognitivo, numero_orden, nombre_microjuego, instruccion_accesible, activo)
VALUES
    ('MJ01_FOCO_SENAL', 'ATENCION_SOSTENIDA', 1, 'Pulso de Señal', 'Observa con calma y selecciona únicamente la señal objetivo.', 1),
    ('MJ02_SECUENCIA_ECO', 'MEMORIA_TRABAJO', 2, 'Eco de Secuencia', 'Reproduce en orden los elementos iluminados sobre el tablero.', 1),
    ('MJ03_CAMBIO_RUTA', 'FLEXIBILIDAD_COGNITIVA', 3, 'Cambio de Ruta', 'Adapta tu selección cuando cambie el criterio visual en pantalla.', 1),
    ('MJ04_CIRCUITO_ENERGIA', 'RAZONAMIENTO_VISOESPACIAL', 4, 'Circuito de Energía', 'Gira las piezas hasta conectar la fuente con la salida.', 1),
    ('MJ05_PAUSA_VERDE', 'CONTROL_INHIBITORIO', 5, 'Pausa en Franja Verde', 'Activa el control únicamente cuando el indicador pase por la franja verde.', 1)
ON DUPLICATE KEY UPDATE
    codigo_dominio_cognitivo = VALUES(codigo_dominio_cognitivo),
    nombre_microjuego = VALUES(nombre_microjuego),
    instruccion_accesible = VALUES(instruccion_accesible),
    activo = VALUES(activo);
SQL);

        // 5. Vistas CQRS de Lectura (`vw_mi_l1_*` y `vw_mi_l2_*`)
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_mi_l1_sesiones_resumen AS
SELECT
    s.folio_sesion_l1,
    s.curp_estudiante,
    s.codigo_estado_sesion,
    e.nombre_estado,
    s.clave_plantel_historico,
    s.codigo_subsistema_historico,
    s.clave_generacion_escolar,
    s.modo_dislexia_activo,
    s.audio_tts_activo,
    s.codigo_dimension_dominante,
    d.nombre_dimension AS nombre_dimension_dominante,
    s.fecha_inicio,
    s.fecha_actualizacion,
    s.fecha_cierre
FROM mi_l1_sesiones_vocacionales s
INNER JOIN mi_l1_cat_estados_sesion e ON e.codigo_estado_sesion = s.codigo_estado_sesion
LEFT JOIN mi_l1_cat_dimensiones_riasec d ON d.codigo_dimension_riasec = s.codigo_dimension_dominante;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_mi_l2_sesiones_resumen AS
SELECT
    s.folio_sesion_l2,
    s.curp_estudiante,
    s.codigo_estado_sesion,
    e.nombre_estado,
    s.clave_plantel_historico,
    s.codigo_subsistema_historico,
    s.clave_generacion_escolar,
    s.modo_dislexia_activo,
    s.audio_tts_activo,
    s.fecha_inicio,
    s.fecha_actualizacion,
    s.fecha_cierre
FROM mi_l2_sesiones_cognitivas s
INNER JOIN mi_l1_cat_estados_sesion e ON e.codigo_estado_sesion = s.codigo_estado_sesion;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_mi_l2_microjuegos_activos AS
SELECT
    m.codigo_microjuego,
    m.numero_orden,
    m.nombre_microjuego,
    m.instruccion_accesible,
    m.codigo_dominio_cognitivo,
    d.nombre_dominio,
    d.descripcion_no_clinica,
    m.esquema_visual_json
FROM mi_l2_catalogo_microjuegos m
INNER JOIN mi_l2_cat_dominios_cognitivos d ON d.codigo_dominio_cognitivo = m.codigo_dominio_cognitivo
WHERE m.activo = 1 AND d.activo = 1
ORDER BY m.numero_orden ASC;
SQL);

        // 6. Procedimientos Almacenados de Escritura (`sp_mi_l1_*` y `sp_mi_l2_*`)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mi_l1_iniciar_sesion');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_mi_l1_iniciar_sesion(
    IN p_folio_sesion_l1 CHAR(26),
    IN p_curp_estudiante CHAR(18),
    IN p_clave_plantel_historico VARCHAR(30),
    IN p_codigo_subsistema_historico VARCHAR(50),
    IN p_clave_generacion_escolar VARCHAR(16),
    IN p_modo_dislexia_activo TINYINT(1),
    IN p_audio_tts_activo TINYINT(1)
)
BEGIN
    INSERT INTO mi_l1_sesiones_vocacionales (
        folio_sesion_l1,
        curp_estudiante,
        codigo_estado_sesion,
        clave_plantel_historico,
        codigo_subsistema_historico,
        clave_generacion_escolar,
        modo_dislexia_activo,
        audio_tts_activo
    ) VALUES (
        p_folio_sesion_l1,
        UPPER(TRIM(p_curp_estudiante)),
        'ACTIVA',
        NULLIF(TRIM(p_clave_plantel_historico), ''),
        NULLIF(TRIM(p_codigo_subsistema_historico), ''),
        TRIM(p_clave_generacion_escolar),
        IFNULL(p_modo_dislexia_activo, 0),
        IFNULL(p_audio_tts_activo, 0)
    )
    ON DUPLICATE KEY UPDATE
        modo_dislexia_activo = VALUES(modo_dislexia_activo),
        audio_tts_activo = VALUES(audio_tts_activo),
        fecha_actualizacion = CURRENT_TIMESTAMP;

    SELECT * FROM vw_mi_l1_sesiones_resumen WHERE folio_sesion_l1 = p_folio_sesion_l1;
END
SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mi_l2_iniciar_sesion');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_mi_l2_iniciar_sesion(
    IN p_folio_sesion_l2 CHAR(26),
    IN p_curp_estudiante CHAR(18),
    IN p_clave_plantel_historico VARCHAR(30),
    IN p_codigo_subsistema_historico VARCHAR(50),
    IN p_clave_generacion_escolar VARCHAR(16),
    IN p_modo_dislexia_activo TINYINT(1),
    IN p_audio_tts_activo TINYINT(1)
)
BEGIN
    INSERT INTO mi_l2_sesiones_cognitivas (
        folio_sesion_l2,
        curp_estudiante,
        codigo_estado_sesion,
        clave_plantel_historico,
        codigo_subsistema_historico,
        clave_generacion_escolar,
        modo_dislexia_activo,
        audio_tts_activo
    ) VALUES (
        p_folio_sesion_l2,
        UPPER(TRIM(p_curp_estudiante)),
        'ACTIVA',
        NULLIF(TRIM(p_clave_plantel_historico), ''),
        NULLIF(TRIM(p_codigo_subsistema_historico), ''),
        TRIM(p_clave_generacion_escolar),
        IFNULL(p_modo_dislexia_activo, 0),
        IFNULL(p_audio_tts_activo, 0)
    )
    ON DUPLICATE KEY UPDATE
        modo_dislexia_activo = VALUES(modo_dislexia_activo),
        audio_tts_activo = VALUES(audio_tts_activo),
        fecha_actualizacion = CURRENT_TIMESTAMP;

    SELECT * FROM vw_mi_l2_sesiones_resumen WHERE folio_sesion_l2 = p_folio_sesion_l2;
END
SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mi_l2_registrar_intento_microjuego');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_mi_l2_registrar_intento_microjuego(
    IN p_folio_sesion_l2 CHAR(26),
    IN p_codigo_microjuego VARCHAR(40),
    IN p_numero_intento SMALLINT UNSIGNED,
    IN p_latencia_promedio_ms INT UNSIGNED,
    IN p_indice_consistencia DECIMAL(6,4),
    IN p_completado TINYINT(1)
)
BEGIN
    INSERT INTO mi_l2_intentos_microjuego (
        folio_sesion_l2,
        codigo_microjuego,
        numero_intento,
        latencia_promedio_ms,
        indice_consistencia,
        completado
    ) VALUES (
        p_folio_sesion_l2,
        UPPER(TRIM(p_codigo_microjuego)),
        p_numero_intento,
        IFNULL(p_latencia_promedio_ms, 0),
        IFNULL(p_indice_consistencia, 0.0000),
        IFNULL(p_completado, 0)
    )
    ON DUPLICATE KEY UPDATE
        latencia_promedio_ms = VALUES(latencia_promedio_ms),
        indice_consistencia = VALUES(indice_consistencia),
        completado = VALUES(completado),
        fecha_registro = CURRENT_TIMESTAMP;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mi_l2_registrar_intento_microjuego');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mi_l2_iniciar_sesion');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_mi_l1_iniciar_sesion');

        DB::unprepared('DROP VIEW IF EXISTS vw_mi_l2_microjuegos_activos');
        DB::unprepared('DROP VIEW IF EXISTS vw_mi_l2_sesiones_resumen');
        DB::unprepared('DROP VIEW IF EXISTS vw_mi_l1_sesiones_resumen');

        DB::unprepared('DROP TABLE IF EXISTS mi_l2_intentos_microjuego');
        DB::unprepared('DROP TABLE IF EXISTS mi_l2_sesiones_cognitivas');
        DB::unprepared('DROP TABLE IF EXISTS mi_l2_catalogo_microjuegos');
        DB::unprepared('DROP TABLE IF EXISTS mi_l2_cat_dominios_cognitivos');
        DB::unprepared('DROP TABLE IF EXISTS mi_l1_respuestas_vocacionales');
        DB::unprepared('DROP TABLE IF EXISTS mi_l1_sesiones_vocacionales');
        DB::unprepared('DROP TABLE IF EXISTS mi_l1_cat_estados_sesion');
        DB::unprepared('DROP TABLE IF EXISTS mi_l1_cat_dimensiones_riasec');
    }
};
