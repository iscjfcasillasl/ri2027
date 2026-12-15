<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-071: Incorporación de fotografía personal de usuario, actualización de
 * vw_preferencias_usuario_detalle con jerarquía de precedencia cuádruple y
 * procedimientos almacenados atómicos (Zero-Trust SP-Only).
 *
 * Jerarquía de visualización de avatares:
 *  1. Foto personal subida por el usuario (foto_personal_url) -> Predeterminada si existe.
 *  2. Avatar extraído de la cuenta Google OAuth (avatar_url) -> Si no hay foto personal.
 *  3. Ilustración vectorial institucional según género (personas.codigo_genero 'M'/'F').
 *  4. Monograma institucional de iniciales (User::getUserInitials).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Incorporar columna foto_personal_url en cuentas_acceso
        if (Schema::hasTable('cuentas_acceso')) {
            Schema::table('cuentas_acceso', function (Blueprint $table) {
                if (!Schema::hasColumn('cuentas_acceso', 'foto_personal_url')) {
                    $table->string('foto_personal_url', 255)
                        ->nullable()
                        ->after('avatar_url')
                        ->comment('Ruta relativa o URL de la fotografía personalizada subida por el usuario');
                }
            });
        }

        // 2. Recrear vw_preferencias_usuario_detalle con resolución de precedencia
        DB::statement("
            CREATE OR REPLACE VIEW vw_preferencias_usuario_detalle AS
            SELECT
                p.curp,
                per.nombre,
                per.primer_apellido,
                per.segundo_apellido,
                TRIM(CONCAT(COALESCE(per.nombre, ''), ' ', COALESCE(per.primer_apellido, ''), ' ', COALESCE(per.segundo_apellido, ''))) AS nombre_completo,
                per.codigo_genero,
                g.nombre AS genero_nombre,
                ca.correo_acceso,
                ca.codigo_rol,
                r.nombre AS nombre_rol,
                ca.avatar_url,
                ca.foto_personal_url,
                CASE
                    WHEN ca.foto_personal_url IS NOT NULL AND TRIM(ca.foto_personal_url) != '' THEN ca.foto_personal_url
                    WHEN ca.avatar_url IS NOT NULL AND TRIM(ca.avatar_url) != '' THEN ca.avatar_url
                    ELSE NULL
                END AS avatar_efectivo,
                CASE
                    WHEN ca.foto_personal_url IS NOT NULL AND TRIM(ca.foto_personal_url) != '' THEN 'personal'
                    WHEN ca.avatar_url IS NOT NULL AND TRIM(ca.avatar_url) != '' THEN 'google'
                    WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('M', 'H', 'MASCULINO', 'HOMBRE') THEN 'genero_masculino'
                    WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('F', 'MUJER', 'FEMENINO') THEN 'genero_femenino'
                    ELSE 'iniciales'
                END AS tipo_avatar_efectivo,
                CASE
                    WHEN ca.foto_personal_url IS NOT NULL AND TRIM(ca.foto_personal_url) != '' THEN 'Fotografía Personal'
                    WHEN ca.avatar_url IS NOT NULL AND TRIM(ca.avatar_url) != '' THEN 'Cuenta Google'
                    WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('M', 'H', 'MASCULINO', 'HOMBRE') THEN 'Avatar Masculino'
                    WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('F', 'MUJER', 'FEMENINO') THEN 'Avatar Femenino'
                    ELSE 'Monograma Institucional'
                END AS origen_avatar_etiqueta,
                p.codigo_modo_tema,
                cmt.nombre_modo AS modo_tema_nombre,
                p.sidebar_colapsado,
                p.codigo_estilo_avatar,
                cea.nombre_estilo AS estilo_avatar_nombre,
                p.secciones_abiertas,
                p.ultimo_modulo,
                p.fecha_creacion,
                p.fecha_actualizacion
            FROM vw_preferencias_usuario p
            JOIN cuentas_acceso ca ON p.curp = ca.curp
            LEFT JOIN personas per ON p.curp = per.curp
            LEFT JOIN generos g ON per.codigo_genero = g.codigo_genero
            LEFT JOIN roles r ON ca.codigo_rol = r.codigo_rol
            LEFT JOIN cat_modos_tema cmt ON p.codigo_modo_tema = cmt.codigo_modo_tema
            LEFT JOIN cat_estilos_avatar cea ON p.codigo_estilo_avatar = cea.codigo_estilo_avatar
        ");

        // 3. Stored Procedure: sp_actualizar_avatar_personal
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_avatar_personal");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_avatar_personal(
                IN p_curp CHAR(18),
                IN p_foto_personal_url VARCHAR(255)
            )
            BEGIN
                UPDATE cuentas_acceso
                SET foto_personal_url = p_foto_personal_url
                WHERE curp = p_curp;

                -- Inicializar o actualizar fecha en preferencias_usuario
                IF NOT EXISTS (SELECT 1 FROM preferencias_usuario WHERE curp = p_curp) THEN
                    IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                        INSERT IGNORE INTO preferencias_usuario (
                            curp, codigo_modo_tema, sidebar_colapsado, codigo_estilo_avatar, ultimo_modulo, fecha_actualizacion
                        ) VALUES (
                            p_curp, 'system', 0, 'auto', 'dashboard', NOW()
                        );
                    END IF;
                ELSE
                    UPDATE preferencias_usuario
                    SET fecha_actualizacion = NOW()
                    WHERE curp = p_curp;
                END IF;

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");

        // 4. Stored Procedure: sp_eliminar_avatar_personal
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_eliminar_avatar_personal");
        DB::unprepared("
            CREATE PROCEDURE sp_eliminar_avatar_personal(
                IN p_curp CHAR(18)
            )
            BEGIN
                UPDATE cuentas_acceso
                SET foto_personal_url = NULL
                WHERE curp = p_curp;

                IF EXISTS (SELECT 1 FROM preferencias_usuario WHERE curp = p_curp) THEN
                    UPDATE preferencias_usuario
                    SET fecha_actualizacion = NOW()
                    WHERE curp = p_curp;
                END IF;

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_eliminar_avatar_personal");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_avatar_personal");

        // Revertir vista sin columna foto_personal_url
        DB::statement("
            CREATE OR REPLACE VIEW vw_preferencias_usuario_detalle AS
            SELECT
                p.curp,
                per.nombre,
                per.primer_apellido,
                per.segundo_apellido,
                TRIM(CONCAT(COALESCE(per.nombre, ''), ' ', COALESCE(per.primer_apellido, ''), ' ', COALESCE(per.segundo_apellido, ''))) AS nombre_completo,
                per.codigo_genero,
                g.nombre AS genero_nombre,
                ca.correo_acceso,
                ca.codigo_rol,
                r.nombre AS nombre_rol,
                ca.avatar_url,
                p.codigo_modo_tema,
                cmt.nombre_modo AS modo_tema_nombre,
                p.sidebar_colapsado,
                p.codigo_estilo_avatar,
                cea.nombre_estilo AS estilo_avatar_nombre,
                p.secciones_abiertas,
                p.ultimo_modulo,
                p.fecha_creacion,
                p.fecha_actualizacion
            FROM vw_preferencias_usuario p
            JOIN cuentas_acceso ca ON p.curp = ca.curp
            LEFT JOIN personas per ON p.curp = per.curp
            LEFT JOIN generos g ON per.codigo_genero = g.codigo_genero
            LEFT JOIN roles r ON ca.codigo_rol = r.codigo_rol
            LEFT JOIN cat_modos_tema cmt ON p.codigo_modo_tema = cmt.codigo_modo_tema
            LEFT JOIN cat_estilos_avatar cea ON p.codigo_estilo_avatar = cea.codigo_estilo_avatar
        ");

        if (Schema::hasTable('cuentas_acceso')) {
            Schema::table('cuentas_acceso', function (Blueprint $table) {
                if (Schema::hasColumn('cuentas_acceso', 'foto_personal_url')) {
                    $table->dropColumn('foto_personal_url');
                }
            });
        }
    }
};
