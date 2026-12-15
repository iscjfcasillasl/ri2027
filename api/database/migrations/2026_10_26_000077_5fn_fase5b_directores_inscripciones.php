<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5b.6: Director de Plantel e Inscripción de Planteles por Vistas/SP.
 *
 * Desacopla las operaciones de historial_directores_plantel, planteles_configuracion,
 * planteles_medio_superior y convocatoria_planteles_participantes a vistas SQL de lectura
 * y procedimientos almacenados transaccionales de escritura.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.5';

    public function up(): void
    {
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach ([
            'sp_actualizar_ubicacion_plantel_postal',
            'sp_sincronizar_configuracion_plantel_inscripcion',
            'sp_dar_de_baja_participacion_plantel',
            'sp_validar_participacion_plantel',
            'sp_actualizar_director_responsable_participacion',
            'sp_inscribir_plantel_convocatoria',
            'sp_sincronizar_director_configuracion',
            'sp_crear_cuenta_director',
            'sp_guardar_persona_director',
            'sp_asegurar_director',
            'sp_registrar_periodo_director',
            'sp_cerrar_periodo_director',
        ] as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$sp}");
        }

        foreach ([
            'vw_planteles_busqueda_completa',
            'vw_convocatoria_planteles_participantes',
            'vw_cuentas_acceso_director',
            'vw_historial_directores_plantel',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.4')->update(['es_actual' => 1]);
        }
    }

    private function crearVistas(): void
    {
        DB::statement("CREATE OR REPLACE VIEW vw_historial_directores_plantel AS
            SELECT h.curp, h.clave_plantel, h.fecha_inicio, h.fecha_fin, h.codigo_estado, h.oficio_designacion,
                   pl.nombre AS nombre_plantel,
                   p.nombre, p.primer_apellido, p.segundo_apellido, p.correo_electronico, p.telefono, p.codigo_genero,
                   d.correo_institucional, d.telefono_oficina,
                   TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo
            FROM historial_directores_plantel h
            JOIN planteles_medio_superior pl ON pl.clave_plantel = h.clave_plantel
            LEFT JOIN personas p ON p.curp = h.curp
            LEFT JOIN directores d ON d.curp = h.curp");

        DB::statement("CREATE OR REPLACE VIEW vw_cuentas_acceso_director AS
            SELECT curp, correo_acceso, codigo_rol, activo, cuenta_confirmada, token_activacion, fecha_expiracion_token
            FROM cuentas_acceso");

        DB::statement("CREATE OR REPLACE VIEW vw_convocatoria_planteles_participantes AS
            SELECT cpp.codigo_convocatoria, cpp.clave_plantel, cpp.codigo_estado,
                   ep.nombre AS nombre_estado,
                   cpp.curp_director_responsable, cpp.fecha_registro, cpp.fecha_validacion, cpp.curp_valido_por, cpp.observaciones,
                   pl.nombre AS nombre_plantel,
                   c.nombre AS nombre_convocatoria,
                   p.nombre, p.primer_apellido, p.segundo_apellido,
                   p.correo_electronico, p.telefono,
                   d.correo_institucional,
                   TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_director
            FROM convocatoria_planteles_participantes cpp
            JOIN cat_estados_participacion_plantel ep ON ep.codigo_estado = cpp.codigo_estado
            JOIN planteles_medio_superior pl ON pl.clave_plantel = cpp.clave_plantel
            JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
            LEFT JOIN personas p ON p.curp = cpp.curp_director_responsable
            LEFT JOIN directores d ON d.curp = cpp.curp_director_responsable");

        DB::statement("CREATE OR REPLACE VIEW vw_planteles_busqueda_completa AS
            SELECT pl.clave_plantel, pl.nombre, pl.codigo_subsistema, pl.participa_evento, pl.activo, pl.deleted_at,
                   s.siglas AS siglas_subsistema, COALESCE(s.nombre_subsistema, s.nombre) AS nombre_subsistema,
                   v.estado, v.municipio, v.localidad, v.codigo_postal, v.id_asentamiento
            FROM planteles_medio_superior pl
            LEFT JOIN cat_subsistemas s ON s.cve_subsistema = pl.codigo_subsistema
            LEFT JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = pl.clave_plantel");
    }

    private function crearProcedimientos(): void
    {
        // 1. sp_cerrar_periodo_director
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_cerrar_periodo_director');
        DB::unprepared("
            CREATE PROCEDURE sp_cerrar_periodo_director(
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_excluir VARCHAR(18)
            )
            BEGIN
                UPDATE historial_directores_plantel
                SET codigo_estado = 'CONC',
                    fecha_fin = COALESCE(fecha_fin, CURDATE())
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_estado = 'ACT'
                  AND (p_curp_excluir IS NULL OR p_curp_excluir = '' OR curp <> p_curp_excluir);
            END
        ");

        // 2. sp_registrar_periodo_director (retorna SELECT con accion)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_periodo_director');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_periodo_director(
                IN p_clave_plantel VARCHAR(30),
                IN p_curp CHAR(18),
                IN p_fecha_inicio DATE,
                IN p_oficio VARCHAR(100)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_accion VARCHAR(20) DEFAULT 'designado';

                SELECT COUNT(*) INTO v_existe
                FROM historial_directores_plantel
                WHERE curp = p_curp AND clave_plantel = p_clave_plantel AND fecha_inicio = p_fecha_inicio;

                IF v_existe > 0 THEN
                    UPDATE historial_directores_plantel
                    SET codigo_estado = 'ACT',
                        fecha_fin = NULL,
                        oficio_designacion = p_oficio
                    WHERE curp = p_curp AND clave_plantel = p_clave_plantel AND fecha_inicio = p_fecha_inicio;
                    SET v_accion = 'reactivado';
                ELSE
                    INSERT INTO historial_directores_plantel (
                        curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado, oficio_designacion
                    ) VALUES (
                        p_curp, p_clave_plantel, p_fecha_inicio, NULL, 'ACT', p_oficio
                    );
                    SET v_accion = 'designado';
                END IF;

                SELECT v_accion AS accion;
            END
        ");

        // 3. sp_asegurar_director
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asegurar_director');
        DB::unprepared("
            CREATE PROCEDURE sp_asegurar_director(
                IN p_curp CHAR(18),
                IN p_correo VARCHAR(150),
                IN p_telefono VARCHAR(30)
            )
            BEGIN
                INSERT INTO directores (curp, correo_institucional, telefono_oficina)
                VALUES (p_curp, p_correo, p_telefono)
                ON DUPLICATE KEY UPDATE
                    correo_institucional = COALESCE(p_correo, correo_institucional),
                    telefono_oficina = COALESCE(p_telefono, telefono_oficina);
            END
        ");

        // 4. sp_guardar_persona_director
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_persona_director');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_persona_director(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_correo VARCHAR(150),
                IN p_telefono VARCHAR(25),
                IN p_genero VARCHAR(10),
                IN p_fecha_nacimiento DATE
            )
            BEGIN
                INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico, telefono, codigo_genero, fecha_nacimiento)
                VALUES (p_curp, p_nombre, p_primer_apellido, p_segundo_apellido, p_correo, p_telefono, p_genero, p_fecha_nacimiento)
                ON DUPLICATE KEY UPDATE
                    nombre = COALESCE(p_nombre, nombre),
                    primer_apellido = COALESCE(p_primer_apellido, primer_apellido),
                    segundo_apellido = COALESCE(p_segundo_apellido, segundo_apellido),
                    correo_electronico = COALESCE(p_correo, correo_electronico),
                    telefono = COALESCE(p_telefono, telefono),
                    codigo_genero = COALESCE(p_genero, codigo_genero),
                    fecha_nacimiento = COALESCE(p_fecha_nacimiento, fecha_nacimiento);
            END
        ");

        // 5. sp_crear_cuenta_director (retorna SELECT con cuenta_creada, token_activacion, correo_acceso)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_crear_cuenta_director');
        DB::unprepared("
            CREATE PROCEDURE sp_crear_cuenta_director(
                IN p_curp CHAR(18),
                IN p_correo VARCHAR(150),
                IN p_contrasena_hash VARCHAR(255),
                IN p_token_activacion VARCHAR(64),
                IN p_fecha_expiracion DATETIME
            )
            BEGIN
                DECLARE v_curp_existente CHAR(18) DEFAULT NULL;
                DECLARE v_token_existente VARCHAR(64) DEFAULT NULL;
                DECLARE v_correo_existente VARCHAR(150) DEFAULT NULL;
                DECLARE v_rol_existente VARCHAR(20) DEFAULT NULL;

                SELECT curp, token_activacion, correo_acceso, codigo_rol
                INTO v_curp_existente, v_token_existente, v_correo_existente, v_rol_existente
                FROM cuentas_acceso
                WHERE curp = p_curp
                LIMIT 1;

                IF v_curp_existente IS NOT NULL THEN
                    IF v_rol_existente IN ('DIR_EMS', 'DIR_PLANT') AND v_rol_existente <> 'DIR_PLANT' THEN
                        UPDATE cuentas_acceso SET codigo_rol = 'DIR_PLANT' WHERE curp = p_curp;
                    END IF;
                    SELECT 0 AS cuenta_creada, v_token_existente AS token_activacion, v_correo_existente AS correo_acceso;
                ELSE
                    INSERT INTO cuentas_acceso (
                        curp, correo_acceso, contrasena_hash, codigo_rol, activo,
                        cuenta_confirmada, metodo_autenticacion, token_activacion, fecha_expiracion_token
                    ) VALUES (
                        p_curp, p_correo, p_contrasena_hash, 'DIR_PLANT', 1,
                        0, 'PASSWORD', p_token_activacion, p_fecha_expiracion
                    );
                    SELECT 1 AS cuenta_creada, p_token_activacion AS token_activacion, p_correo AS correo_acceso;
                END IF;
            END
        ");

        // 6. sp_sincronizar_director_configuracion
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sincronizar_director_configuracion');
        DB::unprepared("
            CREATE PROCEDURE sp_sincronizar_director_configuracion(
                IN p_clave_plantel VARCHAR(30),
                IN p_curp CHAR(18)
            )
            BEGIN
                INSERT INTO planteles_configuracion (clave_plantel, curp_director_actual, deleted_at)
                VALUES (p_clave_plantel, p_curp, NULL)
                ON DUPLICATE KEY UPDATE
                    curp_director_actual = p_curp,
                    deleted_at = NULL;
            END
        ");

        // 7. sp_inscribir_plantel_convocatoria (retorna SELECT con accion)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_inscribir_plantel_convocatoria');
        DB::unprepared("
            CREATE PROCEDURE sp_inscribir_plantel_convocatoria(
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_curp_director VARCHAR(18),
                IN p_observaciones TEXT,
                IN p_codigo_estado VARCHAR(15)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_accion VARCHAR(20) DEFAULT 'inscrito';

                SELECT COUNT(*) INTO v_existe
                FROM convocatoria_planteles_participantes
                WHERE clave_plantel = p_clave_plantel AND codigo_convocatoria = p_codigo_convocatoria;

                IF v_existe > 0 THEN
                    UPDATE convocatoria_planteles_participantes
                    SET curp_director_responsable = COALESCE(p_curp_director, curp_director_responsable),
                        observaciones = COALESCE(p_observaciones, observaciones),
                        codigo_estado = p_codigo_estado
                    WHERE clave_plantel = p_clave_plantel AND codigo_convocatoria = p_codigo_convocatoria;
                    SET v_accion = 'actualizado';
                ELSE
                    INSERT INTO convocatoria_planteles_participantes (
                        clave_plantel, codigo_convocatoria, curp_director_responsable,
                        codigo_estado, observaciones, fecha_registro
                    ) VALUES (
                        p_clave_plantel, p_codigo_convocatoria, p_curp_director,
                        p_codigo_estado, p_observaciones, NOW()
                    );
                    SET v_accion = 'inscrito';
                END IF;

                SELECT v_accion AS accion;
            END
        ");

        // 8. sp_sincronizar_configuracion_plantel_inscripcion
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sincronizar_configuracion_plantel_inscripcion');
        DB::unprepared("
            CREATE PROCEDURE sp_sincronizar_configuracion_plantel_inscripcion(
                IN p_clave_plantel VARCHAR(30),
                IN p_calle_y_numero VARCHAR(255),
                IN p_telefono_contacto VARCHAR(50),
                IN p_correo_contacto VARCHAR(150),
                IN p_sitio_web VARCHAR(255),
                IN p_ruta_logotipo VARCHAR(255),
                IN p_telefono_principal VARCHAR(50),
                IN p_fecha_verificacion DATETIME
            )
            BEGIN
                INSERT INTO planteles_configuracion (
                    clave_plantel, calle_y_numero, telefono_contacto, correo_contacto,
                    sitio_web, ruta_logotipo, telefono_principal, fecha_verificacion_datos, deleted_at
                ) VALUES (
                    p_clave_plantel, p_calle_y_numero, p_telefono_contacto, p_correo_contacto,
                    p_sitio_web, p_ruta_logotipo, p_telefono_principal, p_fecha_verificacion, NULL
                )
                ON DUPLICATE KEY UPDATE
                    calle_y_numero = COALESCE(p_calle_y_numero, calle_y_numero),
                    telefono_contacto = COALESCE(p_telefono_contacto, telefono_contacto),
                    correo_contacto = COALESCE(p_correo_contacto, correo_contacto),
                    sitio_web = COALESCE(p_sitio_web, sitio_web),
                    ruta_logotipo = COALESCE(p_ruta_logotipo, ruta_logotipo),
                    telefono_principal = COALESCE(p_telefono_principal, telefono_principal),
                    fecha_verificacion_datos = COALESCE(p_fecha_verificacion, fecha_verificacion_datos),
                    deleted_at = NULL;
            END
        ");

        // 9. sp_validar_participacion_plantel
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_validar_participacion_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_validar_participacion_plantel(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_validador VARCHAR(18)
            )
            BEGIN
                UPDATE convocatoria_planteles_participantes
                SET codigo_estado = 'CONF',
                    fecha_validacion = NOW(),
                    curp_valido_por = COALESCE(p_curp_validador, curp_valido_por)
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND clave_plantel = p_clave_plantel;
            END
        ");

        // 10. sp_dar_de_baja_participacion_plantel
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_dar_de_baja_participacion_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_dar_de_baja_participacion_plantel(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_usuario VARCHAR(18),
                IN p_motivo VARCHAR(255)
            )
            BEGIN
                DECLARE v_observacion_actual TEXT DEFAULT NULL;
                DECLARE v_nueva_observacion TEXT DEFAULT NULL;

                SELECT observaciones INTO v_observacion_actual
                FROM convocatoria_planteles_participantes
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND clave_plantel = p_clave_plantel;

                IF p_motivo IS NOT NULL AND p_motivo <> '' THEN
                    IF v_observacion_actual IS NOT NULL AND v_observacion_actual <> '' THEN
                        SET v_nueva_observacion = SUBSTRING(CONCAT(v_observacion_actual, ' | ', p_motivo), 1, 500);
                    ELSE
                        SET v_nueva_observacion = SUBSTRING(p_motivo, 1, 500);
                    END IF;
                ELSE
                    SET v_nueva_observacion = v_observacion_actual;
                END IF;

                UPDATE convocatoria_planteles_participantes
                SET codigo_estado = 'BAJA',
                    curp_valido_por = COALESCE(p_curp_usuario, curp_valido_por),
                    observaciones = v_nueva_observacion
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND clave_plantel = p_clave_plantel;
            END
        ");

        // 11. sp_actualizar_director_responsable_participacion
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_director_responsable_participacion');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_director_responsable_participacion(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_director VARCHAR(18)
            )
            BEGIN
                UPDATE convocatoria_planteles_participantes
                SET curp_director_responsable = p_curp_director
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND clave_plantel = p_clave_plantel;
            END
        ");

        // 12. sp_actualizar_ubicacion_plantel_postal
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_ubicacion_plantel_postal');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_ubicacion_plantel_postal(
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(10)
            )
            BEGIN
                UPDATE planteles_medio_superior
                SET codigo_postal = p_codigo_postal,
                    id_asentamiento = p_id_asentamiento
                WHERE clave_plantel = p_clave_plantel;

                INSERT INTO planteles_configuracion (
                    clave_plantel, codigo_postal, id_asentamiento, fecha_verificacion_datos, deleted_at
                ) VALUES (
                    p_clave_plantel, p_codigo_postal, p_id_asentamiento, NOW(), NULL
                )
                ON DUPLICATE KEY UPDATE
                    codigo_postal = p_codigo_postal,
                    id_asentamiento = p_id_asentamiento,
                    fecha_verificacion_datos = NOW(),
                    deleted_at = NULL;
            END
        ");
    }

    private function registrarVersion(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            return;
        }

        DB::table('esquema_versiones')->update(['es_actual' => 0]);
        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION],
            [
                'descripcion' => 'PLA-059 Fase 5b.6: Director de Plantel e Inscripción de Planteles por Vistas/SP',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
