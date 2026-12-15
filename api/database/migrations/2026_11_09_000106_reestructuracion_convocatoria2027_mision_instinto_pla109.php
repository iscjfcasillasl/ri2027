<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * PLA-109: Reestructuración Integral Convocatoria 2027 y Motor Interactivo Misión Instinto.
     * Cumplimiento estricto de Reglas Reto Iguana:
     * - 0 Claves autoincrementales
     * - 0 ENUMs
     * - 0 JSON relacional
     * - Entidades 100% en español
     * - Stored Procedures y Vistas dedicadas (SP-Only Governance)
     */
    public function up(): void
    {
        // =========================================================================
        // BLOQUE 1: CONVOCATORIA OFICIAL 2027 RELACIONAL NORMALIZADA
        // =========================================================================

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_tipo_seccion_convocatoria (
                codigo_tipo_seccion VARCHAR(20) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion VARCHAR(255) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_tipo_bloque_convocatoria (
                codigo_tipo_bloque VARCHAR(20) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion VARCHAR(255) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_seccion (
                codigo_seccion VARCHAR(40) NOT NULL PRIMARY KEY,
                id_convocatoria VARCHAR(36) NULL,
                codigo_tipo_seccion VARCHAR(20) NOT NULL,
                titulo VARCHAR(255) NOT NULL,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_seccion_tipo FOREIGN KEY (codigo_tipo_seccion) REFERENCES cat_tipo_seccion_convocatoria (codigo_tipo_seccion)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_bloque (
                codigo_bloque VARCHAR(50) NOT NULL PRIMARY KEY,
                codigo_seccion VARCHAR(40) NOT NULL,
                codigo_tipo_bloque VARCHAR(20) NOT NULL,
                subtitulo VARCHAR(255) NULL,
                contenido_texto TEXT NULL,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_bloque_seccion FOREIGN KEY (codigo_seccion) REFERENCES convocatoria_seccion (codigo_seccion) ON DELETE CASCADE,
                CONSTRAINT fk_bloque_tipo FOREIGN KEY (codigo_tipo_bloque) REFERENCES cat_tipo_bloque_convocatoria (codigo_tipo_bloque)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_bloque_tabla_fila (
                codigo_fila VARCHAR(60) NOT NULL PRIMARY KEY,
                codigo_bloque VARCHAR(50) NOT NULL,
                orden INT NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_fila_bloque FOREIGN KEY (codigo_bloque) REFERENCES convocatoria_bloque (codigo_bloque) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_bloque_tabla_celda (
                codigo_celda VARCHAR(70) NOT NULL PRIMARY KEY,
                codigo_fila VARCHAR(60) NOT NULL,
                columna_indice INT NOT NULL DEFAULT 1,
                contenido TEXT NOT NULL,
                es_encabezado TINYINT(1) NOT NULL DEFAULT 0,
                CONSTRAINT fk_celda_fila FOREIGN KEY (codigo_fila) REFERENCES convocatoria_bloque_tabla_fila (codigo_fila) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_bloque_lista_item (
                codigo_item VARCHAR(60) NOT NULL PRIMARY KEY,
                codigo_bloque VARCHAR(50) NOT NULL,
                orden INT NOT NULL DEFAULT 1,
                texto TEXT NOT NULL,
                nivel INT NOT NULL DEFAULT 1,
                CONSTRAINT fk_item_bloque FOREIGN KEY (codigo_bloque) REFERENCES convocatoria_bloque (codigo_bloque) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_hito (
                codigo_hito VARCHAR(50) NOT NULL PRIMARY KEY,
                id_convocatoria VARCHAR(36) NULL,
                titulo VARCHAR(255) NOT NULL,
                descripcion TEXT NULL,
                fecha_inicio DATE NOT NULL,
                fecha_fin DATE NULL,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_sesion_comite (
                codigo_sesion VARCHAR(50) NOT NULL PRIMARY KEY,
                id_convocatoria VARCHAR(36) NULL,
                fecha_sesion DATETIME NOT NULL,
                lugar VARCHAR(255) NOT NULL,
                minuta_resumen TEXT NOT NULL,
                curp_presidente CHAR(18) NOT NULL,
                curp_secretario CHAR(18) NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_criterio_desempate (
                codigo_criterio VARCHAR(50) NOT NULL PRIMARY KEY,
                id_convocatoria VARCHAR(36) NULL,
                orden_prioridad INT NOT NULL DEFAULT 1,
                descripcion VARCHAR(255) NOT NULL,
                formula_o_regla VARCHAR(255) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_premio (
                codigo_premio VARCHAR(50) NOT NULL PRIMARY KEY,
                id_convocatoria VARCHAR(36) NULL,
                posicion_o_rango VARCHAR(50) NOT NULL,
                descripcion_premio VARCHAR(255) NOT NULL,
                monto_estimado DECIMAL(10,2) NULL,
                patrocinador VARCHAR(150) NULL,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_contacto (
                codigo_contacto VARCHAR(50) NOT NULL PRIMARY KEY,
                id_convocatoria VARCHAR(36) NULL,
                departamento_o_rol VARCHAR(150) NOT NULL,
                nombre_titular VARCHAR(200) NOT NULL,
                correo_electronico VARCHAR(150) NOT NULL,
                telefono VARCHAR(50) NULL,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS convocatoria_version_historial (
                codigo_version VARCHAR(50) NOT NULL PRIMARY KEY,
                id_convocatoria VARCHAR(36) NULL,
                numero_version VARCHAR(20) NOT NULL,
                fecha_publicacion DATETIME NOT NULL,
                curp_aprobador CHAR(18) NOT NULL,
                motivo_cambio VARCHAR(255) NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // =========================================================================
        // BLOQUE 2: MOTOR DEL VIDEOJUEGO WEB "MISIÓN INSTINTO" Y TELEMETRÍA
        // =========================================================================

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_macro_area_conocimiento (
                clave_macro_area VARCHAR(20) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion TEXT NULL,
                color_hex VARCHAR(10) NOT NULL DEFAULT '#0F766E',
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_nivel_metamorfosis (
                codigo_nivel VARCHAR(20) NOT NULL PRIMARY KEY,
                nombre_nivel VARCHAR(50) NOT NULL,
                numero_orden INT NOT NULL,
                descripcion TEXT NULL,
                avatar_asset VARCHAR(255) NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_tema_ronda (
                codigo_tema VARCHAR(30) NOT NULL PRIMARY KEY,
                codigo_nivel VARCHAR(20) NOT NULL,
                titulo VARCHAR(150) NOT NULL,
                narrativa_intro TEXT NOT NULL,
                orden INT NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_tema_nivel FOREIGN KEY (codigo_nivel) REFERENCES cat_nivel_metamorfosis (codigo_nivel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS config_dificultad_ronda (
                codigo_config VARCHAR(40) NOT NULL PRIMARY KEY,
                codigo_nivel VARCHAR(20) NOT NULL,
                tiempo_limite_segundos INT NOT NULL DEFAULT 60,
                puntos_meta INT NOT NULL DEFAULT 100,
                penalizacion_fallo INT NOT NULL DEFAULT 10,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                CONSTRAINT fk_config_nivel FOREIGN KEY (codigo_nivel) REFERENCES cat_nivel_metamorfosis (codigo_nivel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_tipo_microjuego (
                codigo_tipo_microjuego VARCHAR(30) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion TEXT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS microjuego_catalogo (
                codigo_microjuego VARCHAR(40) NOT NULL PRIMARY KEY,
                codigo_tipo_microjuego VARCHAR(30) NOT NULL,
                codigo_nivel VARCHAR(20) NOT NULL,
                titulo VARCHAR(150) NOT NULL,
                instrucciones TEXT NOT NULL,
                duracion_segundos INT NOT NULL DEFAULT 45,
                dificultad_base INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                CONSTRAINT fk_microjuego_tipo FOREIGN KEY (codigo_tipo_microjuego) REFERENCES cat_tipo_microjuego (codigo_tipo_microjuego),
                CONSTRAINT fk_microjuego_nivel FOREIGN KEY (codigo_nivel) REFERENCES cat_nivel_metamorfosis (codigo_nivel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS mision_nodo_opcion (
                codigo_nodo VARCHAR(50) NOT NULL PRIMARY KEY,
                codigo_tema VARCHAR(30) NOT NULL,
                texto_pregunta TEXT NOT NULL,
                opcion_a TEXT NOT NULL,
                opcion_b TEXT NOT NULL,
                opcion_c TEXT NOT NULL,
                opcion_d TEXT NOT NULL,
                clave_macro_area_asociada VARCHAR(20) NOT NULL,
                orden INT NOT NULL DEFAULT 1,
                CONSTRAINT fk_nodo_tema FOREIGN KEY (codigo_tema) REFERENCES cat_tema_ronda (codigo_tema),
                CONSTRAINT fk_nodo_macro FOREIGN KEY (clave_macro_area_asociada) REFERENCES cat_macro_area_conocimiento (clave_macro_area)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS mision_mensaje_teki (
                codigo_mensaje VARCHAR(50) NOT NULL PRIMARY KEY,
                codigo_nivel VARCHAR(20) NOT NULL,
                tipo_disparador VARCHAR(30) NOT NULL,
                texto_mensaje TEXT NOT NULL,
                avatar_expresion VARCHAR(50) NOT NULL DEFAULT 'NORMAL',
                CONSTRAINT fk_msg_nivel FOREIGN KEY (codigo_nivel) REFERENCES cat_nivel_metamorfosis (codigo_nivel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS alumno_progreso_ronda (
                codigo_progreso VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                codigo_nivel VARCHAR(20) NOT NULL,
                puntaje_obtenido INT NOT NULL DEFAULT 0,
                tiempo_empleado_segundos INT NOT NULL DEFAULT 0,
                completado TINYINT(1) NOT NULL DEFAULT 0,
                fecha_inicio DATETIME NOT NULL,
                fecha_finalizacion DATETIME NULL,
                CONSTRAINT fk_progreso_alumno FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE,
                CONSTRAINT fk_progreso_nivel FOREIGN KEY (codigo_nivel) REFERENCES cat_nivel_metamorfosis (codigo_nivel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_insignia (
                codigo_insignia VARCHAR(40) NOT NULL PRIMARY KEY,
                nombre_insignia VARCHAR(100) NOT NULL,
                descripcion TEXT NULL,
                icono_asset VARCHAR(255) NOT NULL,
                criterio_desbloqueo VARCHAR(255) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS alumno_insignia (
                codigo_asignacion VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                codigo_insignia VARCHAR(40) NOT NULL,
                fecha_obtenida DATETIME NOT NULL,
                CONSTRAINT fk_insignia_alumno FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE,
                CONSTRAINT fk_insignia_cat FOREIGN KEY (codigo_insignia) REFERENCES cat_insignia (codigo_insignia)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS alumno_creacion_n4 (
                codigo_creacion VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                modulos_seleccionados TEXT NOT NULL,
                balance_energia INT NOT NULL DEFAULT 100,
                impacto_comunitario INT NOT NULL DEFAULT 100,
                fecha_creacion DATETIME NOT NULL,
                CONSTRAINT fk_creacion_alumno FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS alumno_crisis_n5 (
                codigo_crisis VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                zona_confort_superada TINYINT(1) NOT NULL DEFAULT 0,
                tiempo_reaccion_ms INT NOT NULL DEFAULT 0,
                estrategia_recuperacion TEXT NOT NULL,
                fecha_registro DATETIME NOT NULL,
                CONSTRAINT fk_crisis_alumno FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS alumno_fracaso (
                codigo_fracaso VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                codigo_nivel VARCHAR(20) NOT NULL,
                codigo_microjuego VARCHAR(40) NULL,
                motivo_fallo VARCHAR(255) NOT NULL,
                tiempo_transcurrido_segundos INT NOT NULL DEFAULT 0,
                intentos_previos INT NOT NULL DEFAULT 0,
                fecha_fracaso DATETIME NOT NULL,
                CONSTRAINT fk_fracaso_alumno FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE,
                CONSTRAINT fk_fracaso_nivel FOREIGN KEY (codigo_nivel) REFERENCES cat_nivel_metamorfosis (codigo_nivel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_sesion (
                codigo_sesion_juego VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                fecha_inicio DATETIME NOT NULL,
                fecha_fin DATETIME NULL,
                estado_sesion VARCHAR(30) NOT NULL DEFAULT 'EN_CURSO',
                ip_origen VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                CONSTRAINT fk_sesion_alumno FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_evento (
                codigo_evento VARCHAR(50) NOT NULL PRIMARY KEY,
                codigo_sesion_juego VARCHAR(50) NOT NULL,
                tipo_evento VARCHAR(40) NOT NULL,
                nodo_o_pantalla VARCHAR(50) NOT NULL,
                tiempo_delta_ms INT NOT NULL DEFAULT 0,
                coordenada_x INT NULL,
                coordenada_y INT NULL,
                payload_dato VARCHAR(255) NULL,
                fecha_evento DATETIME(3) NOT NULL,
                CONSTRAINT fk_evento_sesion FOREIGN KEY (codigo_sesion_juego) REFERENCES perfil_sesion (codigo_sesion_juego) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_features (
                codigo_feature VARCHAR(50) NOT NULL PRIMARY KEY,
                codigo_sesion_juego VARCHAR(50) NOT NULL,
                tiempo_promedio_reaccion_ms INT NOT NULL DEFAULT 0,
                tasa_vacilacion DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                resiliencia_post_fallo DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                inclinacion_logica DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                inclinacion_comunitaria DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                inclinacion_gestion DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                CONSTRAINT fk_features_sesion FOREIGN KEY (codigo_sesion_juego) REFERENCES perfil_sesion (codigo_sesion_juego) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_estimacion (
                codigo_estimacion VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                codigo_sesion_juego VARCHAR(50) NOT NULL,
                clave_macro_area_sugerida VARCHAR(20) NOT NULL,
                carrera_itnn_recomendada VARCHAR(20) NOT NULL,
                porcentaje_afinidad DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                analisis_cualitativo TEXT NOT NULL,
                fecha_calculo DATETIME NOT NULL,
                CONSTRAINT fk_estimacion_alumno FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE,
                CONSTRAINT fk_estimacion_sesion FOREIGN KEY (codigo_sesion_juego) REFERENCES perfil_sesion (codigo_sesion_juego) ON DELETE CASCADE,
                CONSTRAINT fk_estimacion_macro FOREIGN KEY (clave_macro_area_sugerida) REFERENCES cat_macro_area_conocimiento (clave_macro_area)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // =========================================================================
        // BLOQUE 3: CONTINGENCIAS Y REPROGRAMACIONES
        // =========================================================================

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_estado_reprogramacion (
                codigo_estado VARCHAR(20) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS reprogramacion_ventana (
                codigo_reprogramacion VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                folio_examen VARCHAR(40) NULL,
                motivo_solicitud TEXT NOT NULL,
                codigo_estado VARCHAR(20) NOT NULL DEFAULT 'SOLICITADA',
                fecha_solicitud DATETIME NOT NULL,
                fecha_nueva_asignada DATETIME NULL,
                curp_aprobador CHAR(18) NULL,
                observaciones_aprobador TEXT NULL,
                CONSTRAINT fk_reprog_alumno FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE,
                CONSTRAINT fk_reprog_estado FOREIGN KEY (codigo_estado) REFERENCES cat_estado_reprogramacion (codigo_estado)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS reprogramacion_evidencia (
                codigo_evidencia VARCHAR(50) NOT NULL PRIMARY KEY,
                codigo_reprogramacion VARCHAR(50) NOT NULL,
                ruta_archivo_evidencia VARCHAR(255) NOT NULL,
                descripcion_evidencia VARCHAR(255) NOT NULL,
                fecha_subida DATETIME NOT NULL,
                CONSTRAINT fk_evid_reprog FOREIGN KEY (codigo_reprogramacion) REFERENCES reprogramacion_ventana (codigo_reprogramacion) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // =========================================================================
        // BLOQUE 4: TRAZABILIDAD LEGAL DE FIRMAS
        // =========================================================================

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_firmante_autorizado (
                codigo_firmante VARCHAR(30) NOT NULL PRIMARY KEY,
                curp CHAR(18) NOT NULL,
                cargo_oficial VARCHAR(150) NOT NULL,
                institucion VARCHAR(200) NOT NULL,
                vigente_desde DATE NOT NULL,
                vigente_hasta DATE NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                CONSTRAINT fk_firmante_persona FOREIGN KEY (curp) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS usuario_firma_autografa (
                codigo_firma VARCHAR(50) NOT NULL PRIMARY KEY,
                curp CHAR(18) NOT NULL,
                ruta_imagen_firma VARCHAR(255) NOT NULL,
                hash_sha256_firma VARCHAR(64) NOT NULL,
                fecha_registro DATETIME NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                CONSTRAINT fk_firma_persona FOREIGN KEY (curp) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // =========================================================================
        // SEMILLAS / CATÁLOGOS BASE NORMALIZADOS
        // =========================================================================

        // 1. Tipos de Sección Convocatoria
        DB::statement("
            INSERT IGNORE INTO cat_tipo_seccion_convocatoria (codigo_tipo_seccion, nombre, descripcion) VALUES
            ('BASES', 'Bases Generales', 'Disposiciones normativas y marco legal general de la convocatoria'),
            ('PARTICIPANTES', 'Requisitos de Participantes', 'Criterios de elegibilidad de alumnos y docentes asesores'),
            ('ETAPAS', 'Etapas del Certamen', 'Fases eliminatoria, semifinal y final presencial en el campus'),
            ('EVALUACION', 'Criterios de Evaluación', 'Ponderaciones, reactivos, cronómetro y desempates'),
            ('PREMIACION', 'Premios y Estímulos', 'Medallas, reconocimientos, becas y estímulos económicos'),
            ('COMITE', 'Comité Organizador', 'Autoridades del TecNM, directores de planteles y jurado');
        ");

        // 2. Tipos de Bloque Convocatoria
        DB::statement("
            INSERT IGNORE INTO cat_tipo_bloque_convocatoria (codigo_tipo_bloque, nombre, descripcion) VALUES
            ('PARRAFO', 'Párrafo Narrativo', 'Texto continuo formativo o explicativo'),
            ('LISTA', 'Lista de Puntos', 'Viñetas ordenadas o no ordenadas de requisitos'),
            ('TABLA', 'Tabla Comparativa', 'Estructura tabular de datos y fechas'),
            ('ALERTA', 'Aviso / Nota Destacada', 'Caja de advertencia o aclaración jurídica'),
            ('FIRMA', 'Bloque de Firmantes', 'Sección de firmas oficiales y sellos');
        ");

        // 3. Catálogo de Macroáreas (15 macroáreas del mandato rector)
        DB::statement("
            INSERT IGNORE INTO cat_macro_area_conocimiento (clave_macro_area, nombre, descripcion, color_hex, orden) VALUES
            ('MED', 'Medicina y Ciencias de la Salud', 'Salud clínica, diagnóstico y tratamiento humano', '#EF4444', 1),
            ('BIO', 'Biotecnología y Ciencias Naturales', 'Microbiología, bioquímica y procesos biológicos', '#10B981', 2),
            ('TIERRA', 'Ciencias de la Tierra y Ambientales', 'Geología, climatología y conservación ecológica', '#059669', 3),
            ('VET', 'Veterinaria y Zootecnia', 'Salud animal y sistemas pecuarios', '#D97706', 4),
            ('AGRO', 'Agronomía y Agroindustrias', 'Producción de alimentos y cultivos sostenibles', '#84CC16', 5),
            ('DER', 'Derecho y Gobernanza', 'Leyes, normatividad y justicia social', '#6366F1', 6),
            ('ARTE', 'Arte, Diseño y Humanidades', 'Creatividad visual, cultura y comunicación estética', '#EC4899', 7),
            ('ING', 'Ingeniería y Tecnologías STEM', 'Software, computación, redes e infraestructura TIC', '#0EA5E9', 8),
            ('CIENCIA', 'Ciencias Exactas y Físico-Matemáticas', 'Modelado matemático, física teórica y experimental', '#8B5CF6', 9),
            ('NEG', 'Negocios, Gestión y Finanzas', 'Estrategia empresarial, contabilidad y mercados', '#F59E0B', 10),
            ('EDU', 'Educación y Pedagogía', 'Enseñanza, didáctica y desarrollo humano', '#14B8A6', 11),
            ('IND', 'Ingeniería Industrial y Manufactura', 'Procesos, ergonomía y optimización de cadenas', '#64748B', 12),
            ('PSI', 'Psicología y Ciencias de la Conducta', 'Procesos cognitivos, emoción y sociedad', '#A855F7', 13),
            ('SALUD_PUB', 'Salud Pública y Epidemiología', 'Prevención comunitaria y gestión de sanidad', '#06B6D4', 14),
            ('COM', 'Comunicación y Medios Digitales', 'Periodismo, producción multimedia y redes', '#F43F5E', 15);
        ");

        // 4. Catálogo de Niveles de Metamorfosis (R1 a R5)
        DB::statement("
            INSERT IGNORE INTO cat_nivel_metamorfosis (codigo_nivel, nombre_nivel, numero_orden, descripcion, avatar_asset) VALUES
            ('N1', 'La Cría', 1, 'Despertar en la selva del conocimiento. Reconocimiento de habilidades base.', 'images/teki/Mascota iguana con sudadera azul.png'),
            ('N2', 'El Escamoso', 2, 'Adaptación al entorno y distribución equilibrada de recursos.', 'images/teki/Mascota Teki, desarrollo comunitario.png'),
            ('N3', 'La Cresta de Fuego', 3, 'Toma de decisiones bajo presión y resistencia a fallas imprevistas.', 'images/teki/Mascota Teki, tecnologias de la informacion.png'),
            ('N4', 'El Dragón de la Selva', 4, 'Construcción y sinergia integrando los laboratorios del ITNN.', 'images/teki/Mascota Teki, ingeniero empresarial.png'),
            ('N5', 'La Iguana Alfa', 5, 'Liderazgo supremo, resiliencia extrema y vocación STEM consolidada.', 'images/teki/Mascota Teki, logo reto iguana.png');
        ");

        // 5. Configuración de dificultad por ronda
        DB::statement("
            INSERT IGNORE INTO config_dificultad_ronda (codigo_config, codigo_nivel, tiempo_limite_segundos, puntos_meta, penalizacion_fallo) VALUES
            ('CONF_N1', 'N1', 60, 100, 5),
            ('CONF_N2', 'N2', 50, 150, 10),
            ('CONF_N3', 'N3', 45, 200, 15),
            ('CONF_N4', 'N4', 40, 250, 20),
            ('CONF_N5', 'N5', 35, 300, 25);
        ");

        // 6. Tipos de Microjuego
        DB::statement("
            INSERT IGNORE INTO cat_tipo_microjuego (codigo_tipo_microjuego, nombre, descripcion) VALUES
            ('LOGICA_BINARIA', 'Patrones Binarios', 'Secuencias numéricas y compuertas lógicas'),
            ('BALANCE_RED', 'Balance de Recursos', 'Distribución de energía y minimización de pérdidas'),
            ('TRIAGE_CRISIS', 'Triage de Decisiones', 'Resolución rápida de alertas y eventos glitch'),
            ('CONEXION_CAMPUS', 'Ecosistema STEM ITNN', 'Interconexión de carreras y módulos comunitarios'),
            ('RESILIENCIA_ALFA', 'Gestión de Crisis Extrema', 'Reconfiguración ante falla provocada');
        ");

        // 7. Catálogo de Microjuegos
        DB::statement("
            INSERT IGNORE INTO microjuego_catalogo (codigo_microjuego, codigo_tipo_microjuego, codigo_nivel, titulo, instrucciones, duracion_segundos, dificultad_base) VALUES
            ('MIC_N1_PATRON', 'LOGICA_BINARIA', 'N1', 'Patrones de la Selva', 'Completa la secuencia lógica antes de que se agote la energía solar.', 45, 1),
            ('MIC_N2_BALANCE', 'BALANCE_RED', 'N2', 'Flujo de Energía', 'Equilibra las cargas de la red comunitaria sin sobrecalentar el generador.', 40, 2),
            ('MIC_N3_GLITCH', 'TRIAGE_CRISIS', 'N3', 'Anomalía en el Servidor', 'Identifica y aísla los paquetes corruptos entre las señales válidas.', 35, 3),
            ('MIC_N4_RED_ITNN', 'CONEXION_CAMPUS', 'N4', 'Nodo Regional ITNN', 'Enlaza los laboratorios de cómputo, finanzas e invernadero en tiempo récord.', 30, 4),
            ('MIC_N5_COLAPSO', 'RESILIENCIA_ALFA', 'N5', 'Vuelo del Dragón', 'El sistema colapsó: reactiva la matriz de control eligiendo la ruta de mayor resiliencia.', 25, 5);
        ");

        // 8. Catálogo de Insignias Oficiales
        DB::statement("
            INSERT IGNORE INTO cat_insignia (codigo_insignia, nombre_insignia, descripcion, icono_asset, criterio_desbloqueo) VALUES
            ('INS_CRIA_VELOZ', 'Instinto Despierto', 'Superaste la Ronda 1 con más de 80 puntos.', 'fas fa-egg', 'Ronda 1 completada con éxito'),
            ('INS_ESTRATEGA_RED', 'Estratega de Redes', 'Lograste balance perfecto en la Ronda 2 sin fallas.', 'fas fa-network-wired', 'Ronda 2 completada sin errores'),
            ('INS_ANTIVIRUS', 'Domador de Glitches', 'Superaste el triage de decisiones en menos de 20 segundos.', 'fas fa-shield-virus', 'Ronda 3 tiempo record'),
            ('INS_ARQUITECTO_STEM', 'Líder Comunitario', 'Construiste el ecosistema ITNN con máxima eficiencia.', 'fas fa-city', 'Ronda 4 completada con balance > 90'),
            ('INS_IGUANA_ALFA', 'Iguana Alfa Legendaria', 'Superaste la crisis extrema demostrando verdadera vocación STEM.', 'fas fa-dragon', 'Ronda 5 completada');
        ");

        // 9. Estados de Reprogramación
        DB::statement("
            INSERT IGNORE INTO cat_estado_reprogramacion (codigo_estado, nombre) VALUES
            ('SOLICITADA', 'Solicitud Registrada'),
            ('EN_REVISION', 'En Revisión por Comité'),
            ('APROBADA', 'Reprogramación Autorizada'),
            ('RECHAZADA', 'Solicitud Rechazada'),
            ('CONCLUIDA', 'Examen Extraordinario Aplicado');
        ");

        // =========================================================================
        // PROCEDIMIENTOS ALMACENADOS (STORED PROCEDURES)
        // =========================================================================

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_iniciar_sesion;");
        DB::unprepared("
            CREATE PROCEDURE sp_mision_iniciar_sesion(
                IN p_curp CHAR(18),
                IN p_ip VARCHAR(45),
                IN p_ua VARCHAR(255),
                OUT p_codigo_sesion VARCHAR(50)
            )
            BEGIN
                SET p_codigo_sesion = CONCAT('SES-', p_curp, '-', UNIX_TIMESTAMP());
                
                INSERT INTO perfil_sesion (codigo_sesion_juego, curp_alumno, fecha_inicio, estado_sesion, ip_origen, user_agent)
                VALUES (p_codigo_sesion, p_curp, NOW(), 'EN_CURSO', p_ip, p_ua);
                
                SELECT p_codigo_sesion AS codigo_sesion;
            END;
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_registrar_evento;");
        DB::unprepared("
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
                SET v_codigo_evento = CONCAT('EVT-', UNIX_TIMESTAMP(), '-', FLOOR(RAND() * 10000));
                
                INSERT INTO perfil_evento (codigo_evento, codigo_sesion_juego, tipo_evento, nodo_o_pantalla, tiempo_delta_ms, coordenada_x, coordenada_y, payload_dato, fecha_evento)
                VALUES (v_codigo_evento, p_codigo_sesion, p_tipo_evento, p_nodo, p_tiempo_ms, p_x, p_y, p_dato, NOW(3));
            END;
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_guardar_progreso_ronda;");
        DB::unprepared("
            CREATE PROCEDURE sp_mision_guardar_progreso_ronda(
                IN p_curp CHAR(18),
                IN p_codigo_nivel VARCHAR(20),
                IN p_puntaje INT,
                IN p_tiempo_seg INT,
                IN p_completado TINYINT
            )
            BEGIN
                DECLARE v_codigo_progreso VARCHAR(50);
                SET v_codigo_progreso = CONCAT('PROG-', p_curp, '-', p_codigo_nivel);
                
                INSERT INTO alumno_progreso_ronda (codigo_progreso, curp_alumno, codigo_nivel, puntaje_obtenido, tiempo_empleado_segundos, completado, fecha_inicio, fecha_finalizacion)
                VALUES (v_codigo_progreso, p_curp, p_codigo_nivel, p_puntaje, p_tiempo_seg, p_completado, NOW(), CASE WHEN p_completado = 1 THEN NOW() ELSE NULL END)
                ON DUPLICATE KEY UPDATE
                    puntaje_obtenido = GREATEST(puntaje_obtenido, p_puntaje),
                    tiempo_empleado_segundos = p_tiempo_seg,
                    completado = CASE WHEN p_completado = 1 THEN 1 ELSE completado END,
                    fecha_finalizacion = CASE WHEN p_completado = 1 THEN NOW() ELSE fecha_finalizacion END;
            END;
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_asignar_insignia;");
        DB::unprepared("
            CREATE PROCEDURE sp_mision_asignar_insignia(
                IN p_curp CHAR(18),
                IN p_codigo_insignia VARCHAR(40)
            )
            BEGIN
                DECLARE v_codigo_asignacion VARCHAR(50);
                SET v_codigo_asignacion = CONCAT('INS-', p_curp, '-', p_codigo_insignia);
                
                INSERT IGNORE INTO alumno_insignia (codigo_asignacion, curp_alumno, codigo_insignia, fecha_obtenida)
                VALUES (v_codigo_asignacion, p_curp, p_codigo_insignia, NOW());
            END;
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_obtener_estado_alumno;");
        DB::unprepared("
            CREATE PROCEDURE sp_mision_obtener_estado_alumno(
                IN p_curp CHAR(18)
            )
            BEGIN
                SELECT 
                    n.codigo_nivel,
                    n.nombre_nivel,
                    n.numero_orden,
                    n.avatar_asset,
                    COALESCE(p.puntaje_obtenido, 0) AS puntaje_obtenido,
                    COALESCE(p.tiempo_empleado_segundos, 0) AS tiempo_empleado,
                    COALESCE(p.completado, 0) AS completado
                FROM cat_nivel_metamorfosis n
                LEFT JOIN alumno_progreso_ronda p ON p.codigo_nivel = n.codigo_nivel AND p.curp_alumno = p_curp
                ORDER BY n.numero_orden ASC;
            END;
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_finalizar_sesion_estimacion;");
        DB::unprepared("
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
                SET v_codigo_estimacion = CONCAT('EST-', p_curp, '-', UNIX_TIMESTAMP());
                
                UPDATE perfil_sesion
                SET fecha_fin = NOW(), estado_sesion = 'FINALIZADA'
                WHERE codigo_sesion_juego = p_codigo_sesion;
                
                INSERT INTO perfil_estimacion (codigo_estimacion, curp_alumno, codigo_sesion_juego, clave_macro_area_sugerida, carrera_itnn_recomendada, porcentaje_afinidad, analisis_cualitativo, fecha_calculo)
                VALUES (v_codigo_estimacion, p_curp, p_codigo_sesion, p_macro_area, p_carrera, p_afinidad, p_analisis, NOW());
                
                SELECT v_codigo_estimacion AS codigo_estimacion;
            END;
        ");

        // =========================================================================
        // VISTAS DE LECTURA NORMALIZADAS (CUMPLIMIENTO ACCESO SP-ONLY)
        // =========================================================================

        DB::statement("
            CREATE OR REPLACE VIEW vw_mision_instinto_catalogo_niveles AS
            SELECT 
                n.codigo_nivel,
                n.nombre_nivel,
                n.numero_orden,
                n.descripcion,
                n.avatar_asset,
                c.tiempo_limite_segundos,
                c.puntos_meta,
                c.penalizacion_fallo
            FROM cat_nivel_metamorfosis n
            LEFT JOIN config_dificultad_ronda c ON c.codigo_nivel = n.codigo_nivel
            ORDER BY n.numero_orden ASC;
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_mision_instinto_insignias_catalogo AS
            SELECT 
                codigo_insignia,
                nombre_insignia,
                descripcion,
                icono_asset,
                criterio_desbloqueo
            FROM cat_insignia
            WHERE activo = 1;
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_mision_instinto_macro_areas AS
            SELECT 
                clave_macro_area,
                nombre,
                descripcion,
                color_hex,
                orden
            FROM cat_macro_area_conocimiento
            WHERE activo = 1
            ORDER BY orden ASC;
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_convocatoria_secciones_activas AS
            SELECT 
                s.codigo_seccion,
                s.id_convocatoria,
                s.codigo_tipo_seccion,
                ts.nombre AS nombre_tipo_seccion,
                s.titulo,
                s.orden,
                s.activo
            FROM convocatoria_seccion s
            JOIN cat_tipo_seccion_convocatoria ts ON ts.codigo_tipo_seccion = s.codigo_tipo_seccion
            WHERE s.activo = 1
            ORDER BY s.orden ASC;
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_convocatoria_hitos_vigentes AS
            SELECT 
                codigo_hito,
                id_convocatoria,
                titulo,
                descripcion,
                fecha_inicio,
                fecha_fin,
                orden
            FROM convocatoria_hito
            WHERE activo = 1
            ORDER BY orden ASC, fecha_inicio ASC;
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS vw_convocatoria_hitos_vigentes;");
        DB::statement("DROP VIEW IF EXISTS vw_convocatoria_secciones_activas;");
        DB::statement("DROP VIEW IF EXISTS vw_mision_instinto_macro_areas;");
        DB::statement("DROP VIEW IF EXISTS vw_mision_instinto_insignias_catalogo;");
        DB::statement("DROP VIEW IF EXISTS vw_mision_instinto_catalogo_niveles;");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_finalizar_sesion_estimacion;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_obtener_estado_alumno;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_asignar_insignia;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_guardar_progreso_ronda;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_registrar_evento;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_mision_iniciar_sesion;");

        DB::statement("DROP TABLE IF EXISTS usuario_firma_autografa;");
        DB::statement("DROP TABLE IF EXISTS cat_firmante_autorizado;");
        DB::statement("DROP TABLE IF EXISTS reprogramacion_evidencia;");
        DB::statement("DROP TABLE IF EXISTS reprogramacion_ventana;");
        DB::statement("DROP TABLE IF EXISTS cat_estado_reprogramacion;");

        DB::statement("DROP TABLE IF EXISTS perfil_estimacion;");
        DB::statement("DROP TABLE IF EXISTS perfil_features;");
        DB::statement("DROP TABLE IF EXISTS perfil_evento;");
        DB::statement("DROP TABLE IF EXISTS perfil_sesion;");
        DB::statement("DROP TABLE IF EXISTS alumno_fracaso;");
        DB::statement("DROP TABLE IF EXISTS alumno_crisis_n5;");
        DB::statement("DROP TABLE IF EXISTS alumno_creacion_n4;");
        DB::statement("DROP TABLE IF EXISTS alumno_insignia;");
        DB::statement("DROP TABLE IF EXISTS cat_insignia;");
        DB::statement("DROP TABLE IF EXISTS alumno_progreso_ronda;");
        DB::statement("DROP TABLE IF EXISTS mision_mensaje_teki;");
        DB::statement("DROP TABLE IF EXISTS mision_nodo_opcion;");
        DB::statement("DROP TABLE IF EXISTS microjuego_catalogo;");
        DB::statement("DROP TABLE IF EXISTS cat_tipo_microjuego;");
        DB::statement("DROP TABLE IF EXISTS config_dificultad_ronda;");
        DB::statement("DROP TABLE IF EXISTS cat_tema_ronda;");
        DB::statement("DROP TABLE IF EXISTS cat_nivel_metamorfosis;");
        DB::statement("DROP TABLE IF EXISTS cat_macro_area_conocimiento;");

        DB::statement("DROP TABLE IF EXISTS convocatoria_version_historial;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_contacto;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_premio;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_criterio_desempate;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_sesion_comite;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_hito;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_bloque_lista_item;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_bloque_tabla_celda;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_bloque_tabla_fila;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_bloque;");
        DB::statement("DROP TABLE IF EXISTS convocatoria_seccion;");
        DB::statement("DROP TABLE IF EXISTS cat_tipo_bloque_convocatoria;");
        DB::statement("DROP TABLE IF EXISTS cat_tipo_seccion_convocatoria;");
    }
};
