<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-130:
 * 1. Agrega el estilo 'teki' al catálogo cat_estilos_avatar para permitir elegir Avatar Oficial Tekí.
 * 2. Recrea vw_preferencias_usuario_detalle respetando el modo elegido en preferencias_usuario.codigo_estilo_avatar
 *    ('iniciales', 'genero', 'teki', 'imagen', 'auto').
 * 3. Crea Stored Procedure sp_actualizar_estilo_avatar_usuario para persistencia Zero-Trust SP-Only.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cat_estilos_avatar')) {
            DB::table('cat_estilos_avatar')->updateOrInsert(
                ['codigo_estilo_avatar' => 'teki'],
                [
                    'nombre_estilo' => 'Avatar Oficial Tekí',
                    'descripcion'   => 'Ilustración institucional de Tekí Reto Iguana',
                    'es_activo'     => 1,
                ]
            );
        }

        // Recrea vista vw_preferencias_usuario_detalle respetando codigo_estilo_avatar elegido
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
                    WHEN p.codigo_estilo_avatar = 'iniciales' THEN NULL
                    WHEN p.codigo_estilo_avatar = 'genero' THEN NULL
                    WHEN p.codigo_estilo_avatar = 'teki' THEN 'images/optimized/teki-oficial.webp'
                    WHEN ca.foto_personal_url IS NOT NULL AND TRIM(ca.foto_personal_url) != '' THEN ca.foto_personal_url
                    WHEN p.codigo_estilo_avatar = 'imagen' AND ca.avatar_url IS NOT NULL AND TRIM(ca.avatar_url) != '' THEN ca.avatar_url
                    WHEN ca.avatar_url IS NOT NULL AND TRIM(ca.avatar_url) != '' THEN ca.avatar_url
                    ELSE NULL
                END AS avatar_efectivo,
                CASE
                    WHEN p.codigo_estilo_avatar = 'iniciales' THEN 'iniciales'
                    WHEN p.codigo_estilo_avatar = 'teki' THEN 'teki'
                    WHEN p.codigo_estilo_avatar = 'genero' THEN
                        CASE
                            WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('M', 'H', 'MASCULINO', 'HOMBRE') THEN 'genero_masculino'
                            WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('F', 'MUJER', 'FEMENINO') THEN 'genero_femenino'
                            ELSE 'iniciales'
                        END
                    WHEN ca.foto_personal_url IS NOT NULL AND TRIM(ca.foto_personal_url) != '' THEN 'personal'
                    WHEN ca.avatar_url IS NOT NULL AND TRIM(ca.avatar_url) != '' THEN 'google'
                    WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('M', 'H', 'MASCULINO', 'HOMBRE') THEN 'genero_masculino'
                    WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('F', 'MUJER', 'FEMENINO') THEN 'genero_femenino'
                    ELSE 'iniciales'
                END AS tipo_avatar_efectivo,
                CASE
                    WHEN p.codigo_estilo_avatar = 'iniciales' THEN 'Monograma de Iniciales (Siglas)'
                    WHEN p.codigo_estilo_avatar = 'teki' THEN 'Avatar Oficial Tekí'
                    WHEN p.codigo_estilo_avatar = 'genero' THEN
                        CASE
                            WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('M', 'H', 'MASCULINO', 'HOMBRE') THEN 'Avatar Institucional Masculino'
                            WHEN UPPER(TRIM(COALESCE(per.codigo_genero, ''))) IN ('F', 'MUJER', 'FEMENINO') THEN 'Avatar Institucional Femenino'
                            ELSE 'Monograma de Iniciales'
                        END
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

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_estilo_avatar_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_estilo_avatar_usuario(
                IN p_curp CHAR(18),
                IN p_codigo_estilo_avatar VARCHAR(20)
            )
            BEGIN
                DECLARE v_estilo VARCHAR(20);
                SET v_estilo = COALESCE(NULLIF(TRIM(p_codigo_estilo_avatar), ''), 'auto');

                IF NOT EXISTS (SELECT 1 FROM cat_estilos_avatar WHERE codigo_estilo_avatar = v_estilo AND es_activo = 1) THEN
                    SET v_estilo = 'auto';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La CURP indicada no existe en cuentas de acceso.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM preferencias_usuario WHERE curp = p_curp) THEN
                    INSERT INTO preferencias_usuario (
                        curp, codigo_modo_tema, sidebar_colapsado, codigo_estilo_avatar, ultimo_modulo, fecha_actualizacion
                    ) VALUES (
                        p_curp, 'system', 0, v_estilo, 'dashboard', NOW()
                    );
                ELSE
                    UPDATE preferencias_usuario
                    SET codigo_estilo_avatar = v_estilo,
                        fecha_actualizacion = NOW()
                    WHERE curp = p_curp;
                END IF;

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_estilo_avatar_usuario');
    }
};
