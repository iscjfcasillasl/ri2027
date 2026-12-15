<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5b: docentes de plantel por vistas/SP.
 *
 * Lecturas por vistas dedicadas y escrituras por procedimientos almacenados;
 * conserva las reglas de participación, ejes convocados, historial lógico,
 * cuenta DOC_EVAL y materias del docente.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.3';

    public function up(): void
    {
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach ([
            'sp_asignar_materias_docente',
            'sp_vincular_docente_convocatoria',
            'sp_crear_cuenta_docente',
            'sp_activar_docente_plantel',
            'sp_guardar_docente_plantel',
            'sp_actualizar_persona_docente',
            'sp_insertar_persona_docente',
            'sp_validar_plantel_convocatoria',
        ] as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$sp}");
        }

        foreach ([
            'vw_docente_materias',
            'vw_convocatoria_docentes_plantel',
            'vw_convocatoria_ejes_docente',
            'vw_asignaturas_docente',
            'vw_asentamientos_docente',
            'vw_cat_generos_docente',
            'vw_docentes_docente',
            'vw_personas_docente',
            'vw_cuentas_acceso_docente',
            'vw_convocatorias_docente_servicio',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.1')->update(['es_actual' => 1]);
        }
    }

    private function crearVistas(): void
    {
        DB::statement('CREATE OR REPLACE VIEW vw_convocatorias_docente_servicio AS
            SELECT codigo_convocatoria, nombre, anio, activo FROM convocatorias');

        DB::statement("CREATE OR REPLACE VIEW vw_cuentas_acceso_docente AS
            SELECT curp, correo_acceso, codigo_rol, cuenta_confirmada, activo,
                   contrasena_hash, token_activacion, fecha_expiracion_token
            FROM cuentas_acceso");

        DB::statement("CREATE OR REPLACE VIEW vw_personas_docente AS
            SELECT curp, nombre, primer_apellido, segundo_apellido, codigo_genero,
                   fecha_nacimiento, telefono, correo_electronico, codigo_postal,
                   id_asentamiento, calle, numero_exterior, numero_interior
            FROM personas");

        DB::statement('CREATE OR REPLACE VIEW vw_docentes_docente AS
            SELECT curp, clave_plantel_adscripcion, cedula_profesional, especialidad FROM docentes');

        DB::statement('CREATE OR REPLACE VIEW vw_cat_generos_docente AS
            SELECT codigo_genero, nombre FROM cat_generos');

        DB::statement('CREATE OR REPLACE VIEW vw_asentamientos_docente AS
            SELECT id_asentamiento, nombre_asentamiento FROM asentamientos');

        DB::statement('CREATE OR REPLACE VIEW vw_asignaturas_docente AS
            SELECT codigo_asignatura, codigo_eje, nombre FROM asignaturas');

        DB::statement('CREATE OR REPLACE VIEW vw_convocatoria_ejes_docente AS
            SELECT codigo_convocatoria, codigo_eje, activo FROM convocatoria_ejes');

        DB::statement("CREATE OR REPLACE VIEW vw_convocatoria_docentes_plantel AS
            SELECT
                cdp.codigo_convocatoria,
                cdp.curp_docente,
                cdp.clave_plantel,
                cdp.codigo_estado,
                cdp.fecha_registro,
                d.cedula_profesional,
                d.especialidad,
                p.nombre,
                p.primer_apellido,
                p.segundo_apellido,
                p.correo_electronico,
                c.correo_acceso,
                c.codigo_rol,
                c.cuenta_confirmada
            FROM convocatoria_docentes_plantel cdp
            INNER JOIN docentes d ON d.curp = cdp.curp_docente
            INNER JOIN personas p ON p.curp = d.curp
            LEFT JOIN cuentas_acceso c ON c.curp = cdp.curp_docente");

        DB::statement("CREATE OR REPLACE VIEW vw_docente_materias AS
            SELECT dm.codigo_convocatoria, dm.curp_docente, dm.codigo_asignatura,
                   dm.fecha_registro, a.codigo_eje, a.nombre
            FROM docente_materias dm
            INNER JOIN asignaturas a ON a.codigo_asignatura = dm.codigo_asignatura");
    }

    private function crearProcedimientos(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_validar_plantel_convocatoria');
        DB::unprepared("
            CREATE PROCEDURE sp_validar_plantel_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_clave_plantel VARCHAR(30)
            )
            BEGIN
                SELECT codigo_estado
                FROM convocatoria_planteles_participantes
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND clave_plantel = p_clave_plantel
                FOR UPDATE;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_insertar_persona_docente');
        DB::unprepared("
            CREATE PROCEDURE sp_insertar_persona_docente(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_codigo_genero CHAR(1),
                IN p_fecha_nacimiento DATE,
                IN p_telefono VARCHAR(20),
                IN p_correo_electronico VARCHAR(150),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(5),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20)
            )
            BEGIN
                INSERT INTO personas (
                    curp, nombre, primer_apellido, segundo_apellido, codigo_genero,
                    fecha_nacimiento, telefono, correo_electronico, codigo_postal,
                    id_asentamiento, calle, numero_exterior, numero_interior
                ) VALUES (
                    p_curp, p_nombre, p_primer_apellido, p_segundo_apellido, p_codigo_genero,
                    p_fecha_nacimiento, p_telefono, p_correo_electronico, p_codigo_postal,
                    p_id_asentamiento, p_calle, p_numero_exterior, p_numero_interior
                );

                SELECT ROW_COUNT() AS persona_insertada;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_persona_docente');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_persona_docente(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_codigo_genero CHAR(1),
                IN p_fecha_nacimiento DATE,
                IN p_telefono VARCHAR(20),
                IN p_correo_electronico VARCHAR(150),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(5),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20)
            )
            BEGIN
                UPDATE personas
                   SET nombre = COALESCE(p_nombre, nombre),
                       primer_apellido = COALESCE(p_primer_apellido, primer_apellido),
                       segundo_apellido = COALESCE(p_segundo_apellido, segundo_apellido),
                       codigo_genero = COALESCE(p_codigo_genero, codigo_genero),
                       fecha_nacimiento = COALESCE(p_fecha_nacimiento, fecha_nacimiento),
                       telefono = COALESCE(p_telefono, telefono),
                       correo_electronico = COALESCE(p_correo_electronico, correo_electronico),
                       codigo_postal = COALESCE(p_codigo_postal, codigo_postal),
                       id_asentamiento = COALESCE(p_id_asentamiento, id_asentamiento),
                       calle = COALESCE(p_calle, calle),
                       numero_exterior = COALESCE(p_numero_exterior, numero_exterior),
                       numero_interior = COALESCE(p_numero_interior, numero_interior)
                 WHERE curp = p_curp;

                SELECT ROW_COUNT() AS persona_actualizada;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_docente_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_docente_plantel(
                IN p_curp CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_cedula_profesional VARCHAR(30),
                IN p_especialidad VARCHAR(100)
            )
            BEGIN
                INSERT INTO docentes (curp, clave_plantel_adscripcion, cedula_profesional, especialidad)
                VALUES (p_curp, p_clave_plantel, p_cedula_profesional, p_especialidad)
                ON DUPLICATE KEY UPDATE
                    clave_plantel_adscripcion = VALUES(clave_plantel_adscripcion),
                    cedula_profesional = COALESCE(VALUES(cedula_profesional), cedula_profesional),
                    especialidad = COALESCE(VALUES(especialidad), especialidad);

                SELECT curp, clave_plantel_adscripcion, cedula_profesional, especialidad
                FROM docentes WHERE curp = p_curp;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_activar_docente_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_activar_docente_plantel(
                IN p_curp CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_fecha DATE
            )
            BEGIN
                DECLARE v_plantel_vigente VARCHAR(30) DEFAULT NULL;
                DECLARE v_fecha_inicio_vigente DATE DEFAULT NULL;
                DECLARE v_creado TINYINT DEFAULT 1;

                SELECT clave_plantel, fecha_inicio
                  INTO v_plantel_vigente, v_fecha_inicio_vigente
                FROM historial_docentes_plantel
                WHERE curp = p_curp
                  AND codigo_estado = 'ACT'
                LIMIT 1
                FOR UPDATE;

                IF v_plantel_vigente IS NULL THEN
                    IF EXISTS (
                        SELECT 1 FROM historial_docentes_plantel
                        WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                          AND fecha_inicio = p_fecha
                    ) THEN
                        UPDATE historial_docentes_plantel
                           SET fecha_fin = NULL, codigo_estado = 'ACT'
                         WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                           AND fecha_inicio = p_fecha;
                    ELSE
                        INSERT INTO historial_docentes_plantel
                            (curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado)
                        VALUES (p_curp, p_clave_plantel, p_fecha, NULL, 'ACT');
                    END IF;
                ELSEIF v_plantel_vigente = p_clave_plantel THEN
                    SET v_creado = 0;
                    UPDATE historial_docentes_plantel
                       SET fecha_fin = NULL, codigo_estado = 'ACT'
                     WHERE curp = p_curp AND clave_plantel = v_plantel_vigente
                       AND fecha_inicio = v_fecha_inicio_vigente;
                ELSE
                    UPDATE historial_docentes_plantel
                       SET fecha_fin = p_fecha, codigo_estado = 'CONC'
                     WHERE curp = p_curp AND clave_plantel = v_plantel_vigente
                       AND fecha_inicio = v_fecha_inicio_vigente;

                    IF EXISTS (
                        SELECT 1 FROM historial_docentes_plantel
                        WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                          AND fecha_inicio = p_fecha
                    ) THEN
                        UPDATE historial_docentes_plantel
                           SET fecha_fin = NULL, codigo_estado = 'ACT'
                         WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                           AND fecha_inicio = p_fecha;
                    ELSE
                        INSERT INTO historial_docentes_plantel
                            (curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado)
                        VALUES (p_curp, p_clave_plantel, p_fecha, NULL, 'ACT');
                    END IF;
                END IF;

                SELECT p_clave_plantel AS clave_plantel,
                       COALESCE(v_fecha_inicio_vigente, p_fecha) AS fecha_inicio,
                       v_creado AS creado;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_crear_cuenta_docente');
        DB::unprepared("
            CREATE PROCEDURE sp_crear_cuenta_docente(
                IN p_curp CHAR(18),
                IN p_correo VARCHAR(150),
                IN p_contrasena_hash VARCHAR(255),
                IN p_token_activacion VARCHAR(100),
                IN p_fecha_expiracion_token DATETIME
            )
            BEGIN
                INSERT INTO cuentas_acceso (
                    curp, correo_acceso, contrasena_hash, codigo_rol,
                    metodo_autenticacion, token_activacion, fecha_expiracion_token,
                    cuenta_confirmada, activo
                ) VALUES (
                    p_curp, p_correo, p_contrasena_hash, 'DOC_EVAL',
                    'CREDENCIALES', p_token_activacion, p_fecha_expiracion_token,
                    0, 1
                );

                SELECT curp, correo_acceso, codigo_rol, cuenta_confirmada, activo,
                       token_activacion, fecha_expiracion_token
                FROM cuentas_acceso WHERE curp = p_curp;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_vincular_docente_convocatoria');
        DB::unprepared("
            CREATE PROCEDURE sp_vincular_docente_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_curp_docente CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_fecha_registro DATE
            )
            BEGIN
                INSERT INTO convocatoria_docentes_plantel (
                    codigo_convocatoria, curp_docente, clave_plantel, codigo_estado, fecha_registro
                ) VALUES (
                    p_codigo_convocatoria, p_curp_docente, p_clave_plantel, 'ACT', p_fecha_registro
                )
                ON DUPLICATE KEY UPDATE
                    clave_plantel = VALUES(clave_plantel),
                    codigo_estado = 'ACT',
                    fecha_registro = VALUES(fecha_registro);

                SELECT codigo_convocatoria, curp_docente, clave_plantel, codigo_estado, fecha_registro
                FROM convocatoria_docentes_plantel
                WHERE codigo_convocatoria = p_codigo_convocatoria AND curp_docente = p_curp_docente;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asignar_materias_docente');
        DB::unprepared("
            CREATE PROCEDURE sp_asignar_materias_docente(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_curp_docente CHAR(18),
                IN p_codigos_csv TEXT
            )
            BEGIN
                DECLARE v_restante TEXT DEFAULT TRIM(COALESCE(p_codigos_csv, ''));
                DECLARE v_codigo VARCHAR(20);

                IF NOT EXISTS (
                    SELECT 1 FROM convocatoria_docentes_plantel
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND curp_docente = p_curp_docente
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El docente no está registrado en la convocatoria.';
                END IF;

                IF v_restante = '' THEN
                    DELETE FROM docente_materias
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND curp_docente = p_curp_docente;
                ELSE
                    DELETE FROM docente_materias
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND curp_docente = p_curp_docente
                      AND FIND_IN_SET(codigo_asignatura, v_restante) = 0;

                    WHILE CHAR_LENGTH(v_restante) > 0 DO
                        SET v_codigo = TRIM(SUBSTRING_INDEX(v_restante, ',', 1));
                        SET v_restante = IF(LOCATE(',', v_restante) > 0,
                                            SUBSTRING(v_restante, LOCATE(',', v_restante) + 1),
                                            '');

                        IF v_codigo <> '' THEN
                            INSERT INTO docente_materias (
                                codigo_convocatoria, curp_docente, codigo_asignatura, fecha_registro
                            ) VALUES (
                                p_codigo_convocatoria, p_curp_docente, v_codigo, CURDATE()
                            )
                            ON DUPLICATE KEY UPDATE fecha_registro = VALUES(fecha_registro);
                        END IF;
                    END WHILE;
                END IF;

                SELECT COUNT(*) AS total_materias
                FROM docente_materias
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND curp_docente = p_curp_docente;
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
                'descripcion' => 'Fase 5b 5FN: docentes de plantel integrados por vistas y procedimientos almacenados.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
