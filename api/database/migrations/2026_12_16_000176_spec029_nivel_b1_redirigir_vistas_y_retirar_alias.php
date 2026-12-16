<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-029 (Nivel B - Fase B1): Redirección de vistas hijas hacia `cat_*` y retiro definitivo
 * de los 5 alias legacy sin prefijo (`areas_vocacionales`, `ejes_conocimiento`, `generos`,
 * `subsistemas`, `tipos_test_psicometrico`).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Redirigir vw_reactivos_psicometricos_catalogo a cat_tipos_test_psicometrico y cat_areas_vocacionales
        DB::unprepared('DROP VIEW IF EXISTS vw_reactivos_psicometricos_catalogo');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_reactivos_psicometricos_catalogo AS
            SELECT
                rp.clave_reactivo_psi AS clave,
                rp.codigo_tipo,
                t.nombre AS nombre_tipo,
                rp.codigo_area,
                a.nombre AS nombre_area,
                rp.planteamiento,
                rp.instrucciones,
                rp.ruta_imagen,
                rp.orden,
                rp.activo
            FROM reactivos_psicometricos rp
            LEFT JOIN cat_tipos_test_psicometrico t ON rp.codigo_tipo = t.codigo_tipo
            LEFT JOIN cat_areas_vocacionales a ON rp.codigo_area = a.codigo_area
        SQL);

        // 2. Redirigir vw_cat_ejes_conocimiento_activos a cat_ejes_conocimiento
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_ejes_conocimiento_activos');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_cat_ejes_conocimiento_activos AS
            SELECT codigo_eje, nombre, descripcion, activo
            FROM cat_ejes_conocimiento
            WHERE activo = 1
        SQL);

        // 3. Redirigir vw_reactivos_stem_catalogo a cat_ejes_conocimiento
        DB::unprepared('DROP VIEW IF EXISTS vw_reactivos_stem_catalogo');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_reactivos_stem_catalogo AS
            SELECT
                r.clave_reactivo AS clave,
                r.codigo_asignatura,
                a.nombre AS nombre_asignatura,
                e.codigo_eje,
                e.nombre AS nombre_eje,
                r.planteamiento,
                r.ruta_imagen,
                r.justificacion,
                r.nivel_dificultad,
                r.codigo_tipo_pregunta,
                COALESCE(tp.nombre, 'Opción Múltiple (Respuesta Única)') AS nombre_tipo_pregunta,
                r.codigo_estado,
                r.curp_autor,
                r.clave_plantel_autor,
                pl.nombre AS nombre_plantel_autor,
                r.codigo_subsistema_autor,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_autor
            FROM reactivos r
            LEFT JOIN asignaturas a ON r.codigo_asignatura = a.codigo_asignatura
            LEFT JOIN cat_ejes_conocimiento e ON a.codigo_eje = e.codigo_eje
            LEFT JOIN cat_tipos_pregunta tp ON r.codigo_tipo_pregunta = tp.codigo_tipo
            LEFT JOIN planteles_medio_superior pl ON r.clave_plantel_autor = pl.clave_plantel
            LEFT JOIN personas p ON r.curp_autor = p.curp
        SQL);

        // 4. Redirigir vw_cat_generos a cat_generos
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_generos');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_cat_generos AS
            SELECT codigo_genero, nombre
            FROM cat_generos
        SQL);

        // 5. Redirigir vw_documentos_expedidos_detalle y vw_libro_maestro_documentos a cat_subsistemas
        DB::unprepared('DROP VIEW IF EXISTS vw_documentos_expedidos_detalle');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_documentos_expedidos_detalle AS
            SELECT
                d.folio_documento,
                d.codigo_plantilla,
                p.nombre_plantilla,
                p.version AS version_plantilla,
                d.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                c.anio AS anio_convocatoria,
                c.ruta_logotipo AS logo_evento_convocatoria,
                d.codigo_tipo_documento,
                td.nombre AS nombre_tipo_documento,
                d.tipo_destinatario,
                d.curp_destinatario,
                d.clave_plantel_destinatario,
                pl.nombre AS nombre_plantel_destinatario,
                sub.nombre AS nombre_subsistema_plantel,
                d.nombre_impreso_destinatario,
                d.texto_distincion,
                d.numero_libro,
                d.numero_hoja,
                d.numero_registro_hoja,
                d.numero_registro_consecutivo,
                d.categoria_documento,
                d.fase_premiacion,
                d.lugar_obtenido,
                d.sello_digital_hash,
                d.cadena_original_firma,
                d.codigo_qr_contenido,
                d.fecha_expedicion,
                d.codigo_estado,
                COALESCE(
                    (SELECT i.folio_participante_evento FROM inscripciones i WHERE i.curp_alumno = d.curp_destinatario ORDER BY i.fecha_inscripcion DESC LIMIT 1),
                    CONCAT('RI27-', UCASE(SUBSTR(MD5(CONCAT(COALESCE(d.curp_destinatario, d.folio_documento), '|RI27')), 1, 8)))
                ) AS folio_registro_participante,
                (SELECT i.folio_inscripcion FROM inscripciones i WHERE i.curp_alumno = d.curp_destinatario ORDER BY i.fecha_inscripcion DESC LIMIT 1) AS folio_inscripcion_alumno,
                (SELECT i.fecha_inscripcion FROM inscripciones i WHERE i.curp_alumno = d.curp_destinatario ORDER BY i.fecha_inscripcion DESC LIMIT 1) AS fecha_inscripcion_alumno,
                p.ruta_fondo,
                p.ruta_encabezado,
                p.ruta_pie_pagina,
                p.color_texto_principal,
                p.color_texto_acento,
                p.fuente_familia,
                p.orientacion,
                p.texto_introductorio,
                p.texto_motivo,
                p.texto_legal_acreditacion,
                p.nombre_firmante_1,
                p.cargo_firmante_1,
                p.ruta_sello_o_firma_1,
                p.nombre_firmante_2,
                p.cargo_firmante_2,
                p.ruta_sello_o_firma_2,
                p.incluye_codigo_qr
            FROM documentos_expedidos d
            LEFT JOIN plantillas_reconocimientos p ON d.codigo_plantilla = p.codigo_plantilla
            LEFT JOIN convocatorias c ON d.codigo_convocatoria = c.codigo_convocatoria
            LEFT JOIN cat_tipos_documento_expedido td ON d.codigo_tipo_documento = td.codigo_tipo_documento
            LEFT JOIN planteles_medio_superior pl ON d.clave_plantel_destinatario = pl.clave_plantel
            LEFT JOIN cat_subsistemas sub ON pl.codigo_subsistema = sub.cve_subsistema
        SQL);

        DB::unprepared('DROP VIEW IF EXISTS vw_libro_maestro_documentos');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_libro_maestro_documentos AS
            SELECT
                d.folio_documento,
                d.numero_libro,
                d.numero_hoja,
                d.numero_registro_hoja,
                d.numero_registro_consecutivo,
                d.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                d.codigo_tipo_documento,
                td.nombre AS nombre_tipo_documento,
                d.categoria_documento,
                COALESCE(cat.nombre, d.categoria_documento) AS nombre_categoria,
                d.fase_premiacion,
                d.lugar_obtenido,
                d.tipo_destinatario,
                d.curp_destinatario,
                d.nombre_impreso_destinatario,
                d.clave_plantel_destinatario,
                pl.nombre AS nombre_plantel_destinatario,
                sub.nombre AS nombre_subsistema_plantel,
                d.texto_distincion,
                d.sello_digital_hash,
                d.cadena_original_firma,
                d.codigo_qr_contenido,
                d.fecha_expedicion,
                d.codigo_estado
            FROM documentos_expedidos d
            LEFT JOIN convocatorias c ON d.codigo_convocatoria = c.codigo_convocatoria
            LEFT JOIN cat_tipos_documento_expedido td ON d.codigo_tipo_documento = td.codigo_tipo_documento
            LEFT JOIN cat_categorias_documento cat ON d.categoria_documento = cat.codigo_categoria
            LEFT JOIN planteles_medio_superior pl ON d.clave_plantel_destinatario = pl.clave_plantel
            LEFT JOIN cat_subsistemas sub ON pl.codigo_subsistema = sub.cve_subsistema
        SQL);

        // 6. Retirar los 5 alias legacy sin prefijo
        foreach (['areas_vocacionales', 'ejes_conocimiento', 'generos', 'subsistemas', 'tipos_test_psicometrico'] as $alias) {
            DB::unprepared("DROP VIEW IF EXISTS `{$alias}`");
        }
    }

    public function down(): void
    {
        // Las vistas canónicas cat_* y vw_* permanecen íntegras.
    }
};
