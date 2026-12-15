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
        // 1. CATÁLOGO DE TIPOS DE COMITÉ (5NF - Erradicación de ENUMs)
        // =========================================================================
        if (!Schema::hasTable('cat_tipos_comite')) {
            Schema::create('cat_tipos_comite', function (Blueprint $table) {
                $table->string('cve_tipo_comite', 20)->primary()->comment('PK Natural: ORGANIZADOR, EVALUADOR, HONORIFICO, TECNICO');
                $table->string('nombre_tipo', 60)->comment('Nombre descriptivo del tipo de comité');
                $table->unsignedTinyInteger('es_activo')->default(1);
            });

            DB::table('cat_tipos_comite')->insertOrIgnore([
                ['cve_tipo_comite' => 'ORGANIZADOR', 'nombre_tipo' => 'Comité Organizador', 'es_activo' => 1],
                ['cve_tipo_comite' => 'EVALUADOR',   'nombre_tipo' => 'Comité Evaluador / Jurado', 'es_activo' => 1],
                ['cve_tipo_comite' => 'HONORIFICO',  'nombre_tipo' => 'Comité Honorífico / Presidium', 'es_activo' => 1],
                ['cve_tipo_comite' => 'TECNICO',     'nombre_tipo' => 'Comité Técnico y Soporte', 'es_activo' => 1],
            ]);
        }

        // =========================================================================
        // 2. CATÁLOGO DE CARGOS DEL COMITÉ (cat_cargos_comite)
        // =========================================================================
        if (!Schema::hasTable('cat_cargos_comite')) {
            Schema::create('cat_cargos_comite', function (Blueprint $table) {
                $table->string('cve_cargo_comite', 25)->primary()->comment('PK Natural: PRES-COMITE, COORD-GRAL, etc.');
                $table->string('nombre_cargo', 100);
                $table->string('cve_tipo_comite', 20);
                $table->unsignedTinyInteger('aparece_en_constancias')->default(0);
                $table->unsignedSmallInteger('orden_jerarquico')->default(1);
                $table->unsignedTinyInteger('es_activo')->default(1);

                $table->foreign('cve_tipo_comite')
                    ->references('cve_tipo_comite')
                    ->on('cat_tipos_comite')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
            });

            DB::table('cat_cargos_comite')->insertOrIgnore([
                ['cve_cargo_comite' => 'PRES-COMITE', 'nombre_cargo' => 'Presidente del Comité', 'cve_tipo_comite' => 'ORGANIZADOR', 'aparece_en_constancias' => 1, 'orden_jerarquico' => 1, 'es_activo' => 1],
                ['cve_cargo_comite' => 'COORD-GRAL',  'nombre_cargo' => 'Coordinador General', 'cve_tipo_comite' => 'ORGANIZADOR', 'aparece_en_constancias' => 1, 'orden_jerarquico' => 2, 'es_activo' => 1],
                ['cve_cargo_comite' => 'COORD-CB',    'nombre_cargo' => 'Coordinador de Ciencias Básicas', 'cve_tipo_comite' => 'EVALUADOR', 'aparece_en_constancias' => 1, 'orden_jerarquico' => 3, 'es_activo' => 1],
                ['cve_cargo_comite' => 'EVAL-CB',     'nombre_cargo' => 'Juez Evaluador de Ciencias Básicas', 'cve_tipo_comite' => 'EVALUADOR', 'aparece_en_constancias' => 1, 'orden_jerarquico' => 4, 'es_activo' => 1],
                ['cve_cargo_comite' => 'SEC-TEC',     'nombre_cargo' => 'Secretario Técnico', 'cve_tipo_comite' => 'TECNICO', 'aparece_en_constancias' => 1, 'orden_jerarquico' => 5, 'es_activo' => 1],
                ['cve_cargo_comite' => 'LOGISTICA',   'nombre_cargo' => 'Coordinador de Logística', 'cve_tipo_comite' => 'ORGANIZADOR', 'aparece_en_constancias' => 0, 'orden_jerarquico' => 6, 'es_activo' => 1],
                ['cve_cargo_comite' => 'HONORIFICO',  'nombre_cargo' => 'Vocal Honorífico', 'cve_tipo_comite' => 'HONORIFICO', 'aparece_en_constancias' => 1, 'orden_jerarquico' => 7, 'es_activo' => 1],
            ]);
        }

        // =========================================================================
        // 3. DETALLE DE COMITÉ POR CONVOCATORIA (det_convocatoria_comite)
        // Maestro (convocatorias) -> Detalle (det_convocatoria_comite) <- Catálogo (cat_cargos_comite)
        // Reutiliza: personas.curp
        // =========================================================================
        if (!Schema::hasTable('det_convocatoria_comite')) {
            Schema::create('det_convocatoria_comite', function (Blueprint $table) {
                $table->string('cve_convocatoria', 20)->comment('FK a convocatorias.codigo_convocatoria');
                $table->char('curp', 18)->comment('FK a personas.curp');
                $table->string('cve_cargo_comite', 25)->comment('FK a cat_cargos_comite');
                $table->string('grado_academico', 25)->default('M.C.')->comment('Ej. DR., M.C., ING., LIC.');
                $table->string('departamento_adscripcion', 120)->default('Depto. de Ciencias Básicas');
                $table->unsignedSmallInteger('orden_firma')->default(1);
                $table->unsignedTinyInteger('es_activo')->default(1);
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

                $table->primary(['cve_convocatoria', 'curp', 'cve_cargo_comite'], 'pk_det_convocatoria_comite');

                $table->foreign('cve_convocatoria', 'fk_det_comite_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');

                $table->foreign('curp', 'fk_det_comite_persona')
                    ->references('curp')
                    ->on('personas')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');

                $table->foreign('cve_cargo_comite', 'fk_det_comite_cargo')
                    ->references('cve_cargo_comite')
                    ->on('cat_cargos_comite')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
            });
        }

        // =========================================================================
        // 4. EXTENSIÓN 5NF EN planteles_configuracion (Sede ITNN vs. Planteles NMS)
        // =========================================================================
        Schema::table('planteles_configuracion', function (Blueprint $table) {
            if (!Schema::hasColumn('planteles_configuracion', 'es_sede_itnn')) {
                $table->unsignedTinyInteger('es_sede_itnn')->default(0)->after('clave_plantel')->comment('1 = ITNN sede anfitriona, 0 = Plantel NMS');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'cve_subsistema')) {
                $table->string('cve_subsistema', 50)->nullable()->after('es_sede_itnn');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'nombre_institucion')) {
                $table->string('nombre_institucion', 180)->nullable()->after('cve_subsistema');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'siglas')) {
                $table->string('siglas', 30)->nullable()->after('nombre_institucion');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'codigo_postal')) {
                $table->char('codigo_postal', 5)->nullable()->after('siglas');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'cve_asentamiento')) {
                $table->string('cve_asentamiento', 15)->nullable()->after('codigo_postal');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'calle_y_numero')) {
                $table->string('calle_y_numero', 180)->nullable()->after('cve_asentamiento');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'telefono_principal')) {
                $table->char('telefono_principal', 10)->nullable()->after('calle_y_numero');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'telefono_secundario')) {
                $table->char('telefono_secundario', 10)->nullable()->after('telefono_principal');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'grado_academico_director')) {
                $table->string('grado_academico_director', 30)->default('ING.')->after('curp_director_actual');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'ruta_logo_institucional')) {
                $table->string('ruta_logo_institucional', 255)->nullable()->after('grado_academico_director');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'ruta_portada_itnn')) {
                $table->string('ruta_portada_itnn', 255)->nullable()->after('ruta_logo_institucional')->comment('Exclusivo ITNN');
            }
            if (!Schema::hasColumn('planteles_configuracion', 'es_activo')) {
                $table->unsignedTinyInteger('es_activo')->default(1)->after('ruta_portada_itnn');
            }
        });

        // Asegurar que el subsistema TECNM existe en cat_subsistemas
        DB::table('cat_subsistemas')->insertOrIgnore([
            'cve_subsistema'    => 'TECNM',
            'codigo_subsistema' => 'TECNM',
            'nombre_subsistema' => 'Tecnológico Nacional de México',
            'nombre'            => 'Tecnológico Nacional de México',
            'siglas'            => 'TECNM',
            'activo'            => 1,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        // Registrar sede ITNN en planteles_medio_superior si no existe para mantener integridad de FK
        DB::table('planteles_medio_superior')->insertOrIgnore([
            'clave_plantel'     => '18DIT0002Z',
            'codigo_subsistema' => 'TECNM',
            'nombre'            => 'Instituto Tecnológico del Norte de Nayarit',
            'entidad'           => 'Nayarit',
            'municipio'         => 'Ruiz',
            'localidad'         => 'Ruiz',
            'codigo_postal'     => '63400',
            'activo'            => 1,
        ]);

        // Registrar o actualizar configuración institucional del ITNN Sede en planteles_configuracion
        DB::table('planteles_configuracion')->insertOrIgnore([
            'clave_plantel'            => '18DIT0002Z',
            'cve_subsistema'           => 'TECNM',
            'es_sede_itnn'             => 1,
            'nombre_institucion'       => 'Instituto Tecnológico del Norte de Nayarit',
            'siglas'                   => 'ITNN',
            'codigo_postal'            => '63400',
            'calle_y_numero'           => 'Carretera Ruiz-San Pedro km 3.5',
            'telefono_principal'       => '3192330440',
            'telefono_contacto'        => '3192330440',
            'correo_contacto'          => 'contacto@nortenayarit.tecnm.mx',
            'sitio_web'                => 'https://nortenayarit.tecnm.mx',
            'grado_academico_director' => 'M.C.',
            'ruta_logotipo'            => 'images/logos/logo_itnn.png',
            'ruta_logo_institucional'  => 'images/logos/logo_itnn.png',
            'ruta_portada_itnn'        => 'img/banner_convocatoria_reto_iguana_2027.png',
            'es_activo'                => 1,
        ]);

        // =========================================================================
        // 5. VISTAS DE CONSUMO 5NF
        // =========================================================================
        // Vista de compatibilidad para cat_asentamientos (SEPOMEX)
        DB::statement("
            CREATE OR REPLACE VIEW cat_asentamientos AS
            SELECT 
                id_asentamiento AS cve_asentamiento,
                id_cp AS codigo_postal,
                nombre_asentamiento
            FROM asentamientos;
        ");

        // Vista de compatibilidad para participantes -> personas
        DB::statement("
            CREATE OR REPLACE VIEW participantes AS
            SELECT 
                curp,
                nombre,
                nombre AS nombres,
                primer_apellido,
                segundo_apellido,
                correo_electronico,
                telefono AS telefono_contacto
            FROM personas;
        ");

        // Vista de Comité del Evento vinculado a la Convocatoria
        DB::statement("
            CREATE OR REPLACE VIEW vw_convocatoria_comite_detalle AS
            SELECT 
                dcc.cve_convocatoria,
                dcc.curp,
                CONCAT_WS(' ', dcc.grado_academico, p.nombre, p.primer_apellido, p.segundo_apellido) AS integrante_nombre_completo,
                p.correo_electronico,
                p.telefono AS telefono_contacto,
                dcc.cve_cargo_comite,
                cc.nombre_cargo,
                cc.cve_tipo_comite AS tipo_comite,
                tc.nombre_tipo AS nombre_tipo_comite,
                cc.aparece_en_constancias,
                dcc.grado_academico,
                dcc.departamento_adscripcion,
                dcc.orden_firma,
                dcc.es_activo
            FROM det_convocatoria_comite dcc
            INNER JOIN personas p ON dcc.curp = p.curp
            INNER JOIN cat_cargos_comite cc ON dcc.cve_cargo_comite = cc.cve_cargo_comite
            LEFT JOIN cat_tipos_comite tc ON cc.cve_tipo_comite = tc.cve_tipo_comite;
        ");

        // Vista detallada de Configuración de Planteles (ITNN Sede vs. NMS)
        DB::statement("
            CREATE OR REPLACE VIEW vw_planteles_configuracion_detalle AS
            SELECT 
                pc.clave_plantel AS cve_institucion,
                pc.clave_plantel,
                pc.es_sede_itnn,
                COALESCE(pc.nombre_institucion, pl.nombre, 'Plantel Educativo') AS nombre_institucion,
                pc.siglas,
                COALESCE(pc.cve_subsistema, pl.codigo_subsistema, 'EMS') AS cve_subsistema,
                COALESCE(cs.nombre_subsistema, cs.nombre, 'Educación Media Superior') AS nombre_subsistema,
                COALESCE(cs.siglas, 'EMS') AS siglas_subsistema,
                COALESCE(pc.codigo_postal, pl.codigo_postal) AS codigo_postal,
                COALESCE(pc.cve_asentamiento, pl.id_asentamiento) AS cve_asentamiento,
                pc.calle_y_numero,
                COALESCE(pc.telefono_principal, pc.telefono_contacto) AS telefono_principal,
                pc.telefono_secundario,
                COALESCE(pc.correo_contacto, '') AS correo_contacto,
                pc.curp_director_actual,
                pc.grado_academico_director,
                TRIM(CONCAT_WS(' ', pc.grado_academico_director, p.nombre, p.primer_apellido, p.segundo_apellido)) AS nombre_completo_director,
                p.correo_electronico AS correo_director,
                p.telefono AS telefono_director,
                COALESCE(pc.ruta_logo_institucional, pc.ruta_logotipo) AS ruta_logo_institucional,
                COALESCE(pc.ruta_logotipo, pc.ruta_logo_institucional) AS ruta_logotipo,
                pc.ruta_fachada,
                pc.ruta_portada_itnn,
                pc.es_activo,
                pc.fecha_actualizacion
            FROM planteles_configuracion pc
            LEFT JOIN planteles_medio_superior pl ON pc.clave_plantel = pl.clave_plantel
            LEFT JOIN cat_subsistemas cs ON COALESCE(pc.cve_subsistema, pl.codigo_subsistema) = cs.codigo_subsistema
            LEFT JOIN personas p ON pc.curp_director_actual = p.curp;
        ");

        // =========================================================================
        // 6. PROCEDIMIENTOS ALMACENADOS (Zero-Trust Data Layer)
        // =========================================================================
        // A. sp_guardar_configuracion_plantel
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_guardar_configuracion_plantel;
            CREATE PROCEDURE sp_guardar_configuracion_plantel(
                IN p_cve_institucion VARCHAR(30),
                IN p_cve_subsistema VARCHAR(50),
                IN p_es_sede_itnn TINYINT(1),
                IN p_nombre_institucion VARCHAR(180),
                IN p_siglas VARCHAR(30),
                IN p_codigo_postal CHAR(5),
                IN p_cve_asentamiento VARCHAR(15),
                IN p_calle_y_numero VARCHAR(180),
                IN p_telefono_principal CHAR(10),
                IN p_telefono_secundario CHAR(10),
                IN p_correo_contacto VARCHAR(120),
                IN p_curp_director_actual CHAR(18),
                IN p_grado_academico_director VARCHAR(30),
                IN p_ruta_logo_institucional VARCHAR(255),
                IN p_ruta_portada_itnn VARCHAR(255),
                IN p_es_activo TINYINT(1)
            )
            BEGIN
                DECLARE v_portada VARCHAR(255);
                -- Regla de Integridad: La portada institucional es exclusiva del ITNN Sede (18DIT0002Z)
                IF p_es_sede_itnn = 1 THEN
                    SET v_portada = p_ruta_portada_itnn;
                ELSE
                    SET v_portada = NULL;
                END IF;

                INSERT INTO planteles_configuracion (
                    clave_plantel,
                    cve_subsistema,
                    es_sede_itnn,
                    nombre_institucion,
                    siglas,
                    codigo_postal,
                    cve_asentamiento,
                    calle_y_numero,
                    telefono_principal,
                    telefono_contacto,
                    telefono_secundario,
                    correo_contacto,
                    curp_director_actual,
                    grado_academico_director,
                    ruta_logo_institucional,
                    ruta_logotipo,
                    ruta_portada_itnn,
                    es_activo,
                    fecha_actualizacion
                ) VALUES (
                    p_cve_institucion,
                    p_cve_subsistema,
                    p_es_sede_itnn,
                    p_nombre_institucion,
                    p_siglas,
                    p_codigo_postal,
                    p_cve_asentamiento,
                    p_calle_y_numero,
                    p_telefono_principal,
                    p_telefono_principal,
                    p_telefono_secundario,
                    p_correo_contacto,
                    p_curp_director_actual,
                    p_grado_academico_director,
                    p_ruta_logo_institucional,
                    p_ruta_logo_institucional,
                    v_portada,
                    p_es_activo,
                    NOW()
                ) ON DUPLICATE KEY UPDATE
                    cve_subsistema = VALUES(cve_subsistema),
                    es_sede_itnn = VALUES(es_sede_itnn),
                    nombre_institucion = VALUES(nombre_institucion),
                    siglas = VALUES(siglas),
                    codigo_postal = VALUES(codigo_postal),
                    cve_asentamiento = VALUES(cve_asentamiento),
                    calle_y_numero = VALUES(calle_y_numero),
                    telefono_principal = VALUES(telefono_principal),
                    telefono_contacto = VALUES(telefono_principal),
                    telefono_secundario = VALUES(telefono_secundario),
                    correo_contacto = VALUES(correo_contacto),
                    curp_director_actual = VALUES(curp_director_actual),
                    grado_academico_director = VALUES(grado_academico_director),
                    ruta_logo_institucional = VALUES(ruta_logo_institucional),
                    ruta_logotipo = VALUES(ruta_logotipo),
                    ruta_portada_itnn = VALUES(ruta_portada_itnn),
                    es_activo = VALUES(es_activo),
                    fecha_actualizacion = NOW();

                -- Sincronizar datos base en planteles_medio_superior si existe
                UPDATE planteles_medio_superior
                SET nombre = COALESCE(p_nombre_institucion, nombre),
                    codigo_subsistema = COALESCE(p_cve_subsistema, codigo_subsistema),
                    codigo_postal = COALESCE(p_codigo_postal, codigo_postal),
                    id_asentamiento = COALESCE(p_cve_asentamiento, id_asentamiento),
                    activo = p_es_activo
                WHERE clave_plantel = p_cve_institucion;

                SELECT p_cve_institucion AS clave_plantel, 'CONFIGURACION_GUARDADA' AS estatus;
            END;
        ");

        // B. sp_registrar_integrante_comite
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_registrar_integrante_comite;
            CREATE PROCEDURE sp_registrar_integrante_comite(
                IN p_cve_convocatoria VARCHAR(20),
                IN p_curp CHAR(18),
                IN p_cve_cargo_comite VARCHAR(25),
                IN p_grado_academico VARCHAR(25),
                IN p_departamento_adscripcion VARCHAR(120),
                IN p_orden_firma SMALLINT,
                IN p_es_activo TINYINT(1)
            )
            BEGIN
                INSERT INTO det_convocatoria_comite (
                    cve_convocatoria,
                    curp,
                    cve_cargo_comite,
                    grado_academico,
                    departamento_adscripcion,
                    orden_firma,
                    es_activo,
                    created_at,
                    updated_at
                ) VALUES (
                    p_cve_convocatoria,
                    p_curp,
                    p_cve_cargo_comite,
                    COALESCE(p_grado_academico, 'M.C.'),
                    COALESCE(p_departamento_adscripcion, 'Depto. de Ciencias Básicas'),
                    COALESCE(p_orden_firma, 1),
                    COALESCE(p_es_activo, 1),
                    NOW(),
                    NOW()
                ) ON DUPLICATE KEY UPDATE
                    grado_academico = VALUES(grado_academico),
                    departamento_adscripcion = VALUES(departamento_adscripcion),
                    orden_firma = VALUES(orden_firma),
                    es_activo = VALUES(es_activo),
                    updated_at = NOW();

                SELECT p_cve_convocatoria AS cve_convocatoria, p_curp AS curp, p_cve_cargo_comite AS cve_cargo_comite, 'REGISTRADO' AS estatus;
            END;
        ");

        // C. sp_actualizar_integrante_comite
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_actualizar_integrante_comite;
            CREATE PROCEDURE sp_actualizar_integrante_comite(
                IN p_cve_convocatoria VARCHAR(20),
                IN p_curp CHAR(18),
                IN p_cve_cargo_comite VARCHAR(25),
                IN p_grado_academico VARCHAR(25),
                IN p_departamento_adscripcion VARCHAR(120),
                IN p_orden_firma SMALLINT,
                IN p_es_activo TINYINT(1)
            )
            BEGIN
                UPDATE det_convocatoria_comite
                SET grado_academico = COALESCE(p_grado_academico, grado_academico),
                    departamento_adscripcion = COALESCE(p_departamento_adscripcion, departamento_adscripcion),
                    orden_firma = COALESCE(p_orden_firma, orden_firma),
                    es_activo = COALESCE(p_es_activo, es_activo),
                    updated_at = NOW()
                WHERE cve_convocatoria = p_cve_convocatoria
                  AND curp = p_curp
                  AND cve_cargo_comite = p_cve_cargo_comite;

                SELECT p_cve_convocatoria AS cve_convocatoria, p_curp AS curp, p_cve_cargo_comite AS cve_cargo_comite, 'ACTUALIZADO' AS estatus;
            END;
        ");

        // D. sp_eliminar_integrante_comite (Baja lógica)
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_eliminar_integrante_comite;
            CREATE PROCEDURE sp_eliminar_integrante_comite(
                IN p_cve_convocatoria VARCHAR(20),
                IN p_curp CHAR(18),
                IN p_cve_cargo_comite VARCHAR(25)
            )
            BEGIN
                UPDATE det_convocatoria_comite
                SET es_activo = 0,
                    updated_at = NOW()
                WHERE cve_convocatoria = p_cve_convocatoria
                  AND curp = p_curp
                  AND cve_cargo_comite = p_cve_cargo_comite;

                SELECT p_cve_convocatoria AS cve_convocatoria, p_curp AS curp, p_cve_cargo_comite AS cve_cargo_comite, 'DESACTIVADO' AS estatus;
            END;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_eliminar_integrante_comite;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_integrante_comite;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_registrar_integrante_comite;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_configuracion_plantel;");
        DB::statement("DROP VIEW IF EXISTS vw_convocatoria_comite_detalle;");
        DB::statement("DROP VIEW IF EXISTS participantes;");
        DB::statement("DROP VIEW IF EXISTS cat_asentamientos;");

        Schema::dropIfExists('det_convocatoria_comite');
        Schema::dropIfExists('cat_cargos_comite');
        Schema::dropIfExists('cat_tipos_comite');

        Schema::table('planteles_configuracion', function (Blueprint $table) {
            $table->dropColumn([
                'es_sede_itnn',
                'cve_subsistema',
                'nombre_institucion',
                'siglas',
                'codigo_postal',
                'cve_asentamiento',
                'calle_y_numero',
                'telefono_principal',
                'telefono_secundario',
                'grado_academico_director',
                'ruta_logo_institucional',
                'ruta_portada_itnn',
                'es_activo',
            ]);
        });
    }
};
