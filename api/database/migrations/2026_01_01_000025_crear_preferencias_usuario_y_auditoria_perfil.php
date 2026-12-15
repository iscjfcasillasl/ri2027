<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // =========================================================================
        // 1. CATÁLOGO DE MODOS DE TEMA (Zero ENUMs - 5NF)
        // =========================================================================
        if (!Schema::hasTable('cat_modos_tema')) {
            Schema::create('cat_modos_tema', function (Blueprint $table) {
                $table->string('codigo_modo_tema', 10)->primary()->comment('PK Natural: light, dark, system');
                $table->string('nombre_modo', 50)->comment('Nombre descriptivo del modo de interfaz');
                $table->string('descripcion', 150)->nullable();
                $table->unsignedTinyInteger('es_activo')->default(1);
            });

            DB::table('cat_modos_tema')->insertOrIgnore([
                ['codigo_modo_tema' => 'light',  'nombre_modo' => 'Modo Claro',                 'descripcion' => 'Interfaz clara de alto contraste',            'es_activo' => 1],
                ['codigo_modo_tema' => 'dark',   'nombre_modo' => 'Modo Oscuro',                'descripcion' => 'Interfaz oscura para baja fatiga visual',      'es_activo' => 1],
                ['codigo_modo_tema' => 'system', 'nombre_modo' => 'Configuración del Sistema',  'descripcion' => 'Adaptación automática a prefers-color-scheme', 'es_activo' => 1],
            ]);
        }

        // =========================================================================
        // 2. CATÁLOGO DE ESTILOS DE AVATAR (Zero ENUMs - 5NF)
        // =========================================================================
        if (!Schema::hasTable('cat_estilos_avatar')) {
            Schema::create('cat_estilos_avatar', function (Blueprint $table) {
                $table->string('codigo_estilo_avatar', 20)->primary()->comment('PK Natural: auto, genero, iniciales, imagen');
                $table->string('nombre_estilo', 50);
                $table->string('descripcion', 150)->nullable();
                $table->unsignedTinyInteger('es_activo')->default(1);
            });

            DB::table('cat_estilos_avatar')->insertOrIgnore([
                ['codigo_estilo_avatar' => 'auto',      'nombre_estilo' => 'Automático Inteligente', 'descripcion' => 'Foto > Género (M/F) > Iniciales', 'es_activo' => 1],
                ['codigo_estilo_avatar' => 'genero',    'nombre_estilo' => 'Avatar por Género',      'descripcion' => 'Ilustración vectorial según género',    'es_activo' => 1],
                ['codigo_estilo_avatar' => 'iniciales', 'nombre_estilo' => 'Monograma de Iniciales', 'descripcion' => 'Iniciales normalizadas del nombre',    'es_activo' => 1],
                ['codigo_estilo_avatar' => 'imagen',    'nombre_estilo' => 'Fotografía Personal',   'descripcion' => 'Foto personalizada cargada',            'es_activo' => 1],
            ]);
        }

        // =========================================================================
        // 3. TABLA DE PREFERENCIAS DE USUARIO (Clave Natural CURP, Cero Autoincrementales)
        // =========================================================================
        if (!Schema::hasTable('preferencias_usuario')) {
            Schema::create('preferencias_usuario', function (Blueprint $table) {
                $table->char('curp', 18)->primary()->comment('PK Natural: Vinculada a cuentas_acceso.curp');
                $table->string('codigo_modo_tema', 10)->default('system');
                $table->unsignedTinyInteger('sidebar_colapsado')->default(0)->comment('0=Expandido, 1=Colapsado');
                $table->string('codigo_estilo_avatar', 20)->default('auto');
                $table->string('secciones_abiertas', 255)->nullable()->comment('Lista CSV de acordeones abiertos');
                $table->string('ultimo_modulo', 60)->default('dashboard');
                $table->dateTime('fecha_creacion')->useCurrent();
                $table->dateTime('fecha_actualizacion')->useCurrent()->useCurrentOnUpdate();

                $table->foreign('curp')
                    ->references('curp')
                    ->on('cuentas_acceso')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');

                $table->foreign('codigo_modo_tema')
                    ->references('codigo_modo_tema')
                    ->on('cat_modos_tema')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');

                $table->foreign('codigo_estilo_avatar')
                    ->references('codigo_estilo_avatar')
                    ->on('cat_estilos_avatar')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
            });
        }

        // =========================================================================
        // 4. TABLA DE AUDITORÍA DE PERFIL DE USUARIO (Sin Autoincrementales, UUID)
        // =========================================================================
        if (!Schema::hasTable('auditoria_perfil_usuario')) {
            Schema::create('auditoria_perfil_usuario', function (Blueprint $table) {
                $table->char('id_auditoria', 36)->primary()->comment('UUID v4 generado');
                $table->char('curp_usuario', 18)->comment('Usuario afectado');
                $table->char('curp_modificador', 18)->comment('Usuario que realiza la acción');
                $table->string('campo_modificado', 60);
                $table->text('valor_anterior')->nullable();
                $table->text('valor_nuevo')->nullable();
                $table->dateTime('fecha_cambio')->useCurrent();

                $table->index('curp_usuario', 'idx_auditoria_curp_usuario');
                $table->index('fecha_cambio', 'idx_auditoria_fecha_cambio');
            });
        }

        // =========================================================================
        // 5. VISTAS SQL (Compatibilidad y Detalle Consolidado)
        // =========================================================================
        DB::statement("
            CREATE OR REPLACE VIEW user_preferences AS
            SELECT 
                curp AS id,
                curp AS user_id,
                codigo_modo_tema AS theme_mode,
                sidebar_colapsado AS sidebar_collapsed,
                codigo_estilo_avatar AS avatar_style,
                secciones_abiertas AS open_sections,
                ultimo_modulo AS last_module,
                fecha_creacion AS created_at,
                fecha_actualizacion AS updated_at
            FROM preferencias_usuario
        ");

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
            FROM preferencias_usuario p
            JOIN cuentas_acceso ca ON p.curp = ca.curp
            LEFT JOIN personas per ON p.curp = per.curp
            LEFT JOIN generos g ON per.codigo_genero = g.codigo_genero
            LEFT JOIN roles r ON ca.codigo_rol = r.codigo_rol
            LEFT JOIN cat_modos_tema cmt ON p.codigo_modo_tema = cmt.codigo_modo_tema
            LEFT JOIN cat_estilos_avatar cea ON p.codigo_estilo_avatar = cea.codigo_estilo_avatar
        ");

        // =========================================================================
        // 6. PROCEDIMIENTOS ALMACENADOS (Stored Procedures)
        // =========================================================================
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_preferencias_usuario");
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_preferencias_usuario(
                IN p_curp CHAR(18),
                IN p_modo_tema VARCHAR(10),
                IN p_sidebar_colapsado TINYINT(1),
                IN p_secciones VARCHAR(255),
                IN p_ultimo_modulo VARCHAR(60)
            )
            BEGIN
                DECLARE v_tema VARCHAR(10);
                DECLARE v_colapsado TINYINT(1);
                DECLARE v_modulo VARCHAR(60);

                SET v_tema = COALESCE(p_modo_tema, 'system');
                SET v_colapsado = COALESCE(p_sidebar_colapsado, 0);
                SET v_modulo = COALESCE(p_ultimo_modulo, 'dashboard');

                IF NOT EXISTS (SELECT 1 FROM cat_modos_tema WHERE codigo_modo_tema = v_tema) THEN
                    SET v_tema = 'system';
                END IF;

                INSERT INTO preferencias_usuario (
                    curp, codigo_modo_tema, sidebar_colapsado, secciones_abiertas, ultimo_modulo, fecha_actualizacion
                ) VALUES (
                    p_curp, v_tema, v_colapsado, p_secciones, v_modulo, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    codigo_modo_tema = VALUES(codigo_modo_tema),
                    sidebar_colapsado = VALUES(sidebar_colapsado),
                    secciones_abiertas = VALUES(secciones_abiertas),
                    ultimo_modulo = VALUES(ultimo_modulo),
                    fecha_actualizacion = NOW();

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_preferencias_usuario");
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_preferencias_usuario(
                IN p_curp CHAR(18)
            )
            BEGIN
                -- Si no existe aún registro de preferencias para este usuario, inicializarlo de manera transparente
                IF NOT EXISTS (SELECT 1 FROM preferencias_usuario WHERE curp = p_curp) THEN
                    IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                        INSERT IGNORE INTO preferencias_usuario (
                            curp, codigo_modo_tema, sidebar_colapsado, codigo_estilo_avatar, ultimo_modulo
                        ) VALUES (
                            p_curp, 'system', 0, 'auto', 'dashboard'
                        );
                    END IF;
                END IF;

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_preferencias_usuario");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_preferencias_usuario");
        DB::statement("DROP VIEW IF EXISTS vw_preferencias_usuario_detalle");
        DB::statement("DROP VIEW IF EXISTS user_preferences");
        Schema::dropIfExists('auditoria_perfil_usuario');
        Schema::dropIfExists('preferencias_usuario');
        Schema::dropIfExists('cat_estilos_avatar');
        Schema::dropIfExists('cat_modos_tema');
    }
};
