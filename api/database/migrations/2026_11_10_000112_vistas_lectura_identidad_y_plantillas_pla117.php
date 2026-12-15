<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_perfil_telefonos_contacto AS
            SELECT
                t.clave_plantel,
                t.codigo_tipo_telefono,
                COALESCE(ct.nombre, t.codigo_tipo_telefono) AS tipo_nombre,
                t.numero,
                t.extension,
                t.es_principal,
                t.fecha_registro
            FROM perfil_telefonos_contacto t
            LEFT JOIN cat_tipos_telefono ct
                ON ct.codigo_tipo_telefono = t.codigo_tipo_telefono;

            CREATE OR REPLACE VIEW vw_perfil_redes_sociales AS
            SELECT
                r.clave_plantel,
                r.codigo_red_social,
                COALESCE(cr.nombre, r.codigo_red_social) AS red_nombre,
                cr.icono_svg,
                r.url_perfil,
                r.usuario_handle,
                r.es_oficial,
                r.fecha_registro
            FROM perfil_redes_sociales r
            LEFT JOIN cat_redes_sociales cr
                ON cr.codigo_red_social = r.codigo_red_social;

            CREATE OR REPLACE VIEW vw_institucional_recursos_graficos AS
            SELECT
                rg.clave_plantel,
                rg.codigo_tipo_recurso,
                rg.version,
                rg.ruta_archivo,
                rg.hash_sha256,
                rg.es_activo,
                rg.fecha_carga,
                rg.curp_actor
            FROM institucional_recursos_graficos rg;

            CREATE OR REPLACE VIEW vw_historial_directores_itnn AS
            SELECT
                h.clave_plantel,
                h.curp_director,
                h.fecha_inicio,
                h.fecha_fin,
                h.nombre_director,
                h.cargo_director,
                h.correo_institucional,
                h.oficio_designacion,
                h.ruta_firma_director,
                h.cve_estatus_cargo,
                h.vigente,
                h.created_at
            FROM historial_directores_itnn h;

            CREATE OR REPLACE VIEW vw_cat_tipos_documento_expedido AS
            SELECT
                codigo_tipo_documento,
                nombre,
                descripcion,
                destinatario_tipo,
                activo,
                created_at,
                updated_at
            FROM cat_tipos_documento_expedido;

            CREATE OR REPLACE VIEW vw_cat_tipos_telefono AS
            SELECT
                codigo_tipo_telefono,
                nombre,
                descripcion,
                activo
            FROM cat_tipos_telefono
            WHERE activo = 1;

            CREATE OR REPLACE VIEW vw_cat_redes_sociales AS
            SELECT
                codigo_red_social,
                nombre,
                icono_svg,
                activo
            FROM cat_redes_sociales
            WHERE activo = 1;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP VIEW IF EXISTS vw_cat_redes_sociales;
            DROP VIEW IF EXISTS vw_cat_tipos_telefono;
            DROP VIEW IF EXISTS vw_cat_tipos_documento_expedido;
            DROP VIEW IF EXISTS vw_historial_directores_itnn;
            DROP VIEW IF EXISTS vw_institucional_recursos_graficos;
            DROP VIEW IF EXISTS vw_perfil_redes_sociales;
            DROP VIEW IF EXISTS vw_perfil_telefonos_contacto;
        SQL);
    }
};

