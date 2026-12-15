<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Agregar codigo_convocatoria a noticias_comunicados si no existe
        $hasCol1 = DB::select("SHOW COLUMNS FROM noticias_comunicados LIKE 'codigo_convocatoria'");
        if (empty($hasCol1)) {
            DB::statement("ALTER TABLE noticias_comunicados ADD COLUMN codigo_convocatoria VARCHAR(32) NOT NULL DEFAULT 'CONV2027' AFTER codigo_noticia");
            DB::statement("ALTER TABLE noticias_comunicados ADD INDEX idx_noticias_convocatoria (codigo_convocatoria)");
            DB::statement("ALTER TABLE noticias_comunicados ADD CONSTRAINT fk_noticias_convocatoria FOREIGN KEY (codigo_convocatoria) REFERENCES convocatorias(codigo_convocatoria) ON UPDATE CASCADE");
        }

        // 2. Agregar codigo_convocatoria a noticias_comentarios si no existe
        $hasCol2 = DB::select("SHOW COLUMNS FROM noticias_comentarios LIKE 'codigo_convocatoria'");
        if (empty($hasCol2)) {
            DB::statement("ALTER TABLE noticias_comentarios ADD COLUMN codigo_convocatoria VARCHAR(32) NOT NULL DEFAULT 'CONV2027' AFTER codigo_noticia");
            DB::statement("ALTER TABLE noticias_comentarios ADD INDEX idx_comentarios_convocatoria (codigo_convocatoria)");
            DB::statement("ALTER TABLE noticias_comentarios ADD CONSTRAINT fk_comentarios_convocatoria FOREIGN KEY (codigo_convocatoria) REFERENCES convocatorias(codigo_convocatoria) ON UPDATE CASCADE");
        }

        // 3. Vista de comunicados vinculada a la convocatoria activa
        DB::statement("CREATE OR REPLACE VIEW vw_noticias_comunicados_vigentes AS
        SELECT 
            n.codigo_noticia,
            n.codigo_convocatoria,
            n.curp_autor,
            CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_autor,
            n.codigo_departamento,
            n.nombre_departamento,
            n.titulo,
            n.resumen,
            n.contenido,
            n.imagen_portada,
            n.codigo_estado,
            n.es_destacada,
            n.fecha_publicacion,
            n.created_at,
            (SELECT COUNT(*) FROM noticias_reacciones r WHERE r.codigo_noticia = n.codigo_noticia) AS total_reacciones,
            (SELECT COUNT(*) FROM noticias_comentarios c WHERE c.codigo_noticia = n.codigo_noticia AND c.activo = 1 AND c.deleted_at IS NULL) AS total_comentarios
        FROM noticias_comunicados n
        LEFT JOIN personas p ON p.curp = n.curp_autor
        WHERE n.deleted_at IS NULL
          AND n.codigo_estado = 'PUBLICADA'
          AND n.fecha_publicacion <= CURRENT_TIMESTAMP()
          AND n.codigo_convocatoria = (
              SELECT codigo_convocatoria 
              FROM convocatorias 
              WHERE activo = 1 
              ORDER BY anio DESC 
              LIMIT 1
          )
        ORDER BY n.fecha_publicacion DESC");

        // 4. Vista de comentarios vinculada a la convocatoria activa
        DB::statement("CREATE OR REPLACE VIEW vw_noticias_comentarios_vigentes AS
        SELECT 
            c.codigo_comentario,
            c.codigo_noticia,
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
        JOIN noticias_comunicados nc ON nc.codigo_noticia = c.codigo_noticia
        JOIN personas p ON p.curp = c.curp_estudiante
        LEFT JOIN cuentas_acceso ca ON ca.curp = c.curp_estudiante
        LEFT JOIN vw_inscripciones_aspirantes ia ON ia.curp_alumno = c.curp_estudiante AND ia.codigo_convocatoria = c.codigo_convocatoria
        LEFT JOIN vw_planteles_participantes_postal pl ON pl.clave_plantel = ia.clave_plantel
        WHERE c.deleted_at IS NULL
          AND c.activo = 1
          AND c.codigo_convocatoria = (
              SELECT codigo_convocatoria 
              FROM convocatorias 
              WHERE activo = 1 
              ORDER BY anio DESC 
              LIMIT 1
          )
        ORDER BY c.created_at DESC");

        // 5. Stored Procedure con validación estricta de convocatoria activa
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_insertar_comentario_estudiante");
        DB::unprepared("CREATE PROCEDURE sp_insertar_comentario_estudiante(
            IN p_codigo_comentario VARCHAR(32),
            IN p_codigo_noticia VARCHAR(32),
            IN p_curp_estudiante CHAR(18),
            IN p_comentario TEXT
        )
        BEGIN
            DECLARE v_convocatoria_noticia VARCHAR(32);
            DECLARE v_convocatoria_activa VARCHAR(32);
            DECLARE v_es_confirmado INT DEFAULT 0;

            -- Obtener la convocatoria de la noticia
            SELECT codigo_convocatoria INTO v_convocatoria_noticia
            FROM noticias_comunicados
            WHERE codigo_noticia = p_codigo_noticia AND deleted_at IS NULL;

            IF v_convocatoria_noticia IS NULL THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Publicación no encontrada o no vigente.';
            END IF;

            -- Obtener la convocatoria activa
            SELECT codigo_convocatoria INTO v_convocatoria_activa
            FROM convocatorias
            WHERE activo = 1
            ORDER BY anio DESC
            LIMIT 1;

            -- Verificar que la publicación pertenezca a la convocatoria activa
            IF v_convocatoria_noticia <> v_convocatoria_activa THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La publicación no pertenece a la convocatoria activa del Reto Iguana.';
            END IF;

            -- Verificar que el estudiante esté confirmado específicamente en la convocatoria activa
            SELECT COUNT(*) INTO v_es_confirmado
            FROM vw_inscripciones_aspirantes
            WHERE curp_alumno = p_curp_estudiante
              AND codigo_convocatoria = v_convocatoria_activa
              AND codigo_estado IN ('CONF', 'VALIDADO', 'ACTIVO');

            IF v_es_confirmado = 0 THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Participación restringida: Solo los estudiantes confirmados en la convocatoria activa pueden comentar.';
            END IF;

            INSERT INTO noticias_comentarios (
                codigo_comentario, codigo_noticia, codigo_convocatoria, curp_estudiante, comentario, created_at
            ) VALUES (
                p_codigo_comentario, p_codigo_noticia, v_convocatoria_activa, p_curp_estudiante, p_comentario, NOW()
            );
        END");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reversible
    }
};
