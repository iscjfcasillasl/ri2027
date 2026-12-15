<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5b: coordinador de plantel por vistas/SP.
 *
 * Reutiliza las vistas genéricas de personas/catálogos/cuentas de la Fase 5b
 * de docentes y agrega las vistas y SP propios del ciclo de coordinación:
 * periodos, confirmación de inscripción, historial de alumno-plantel y número
 * de control.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.4';

    public function up(): void
    {
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach ([
            'sp_registrar_bitacora_legacy_coordinador',
            'sp_actualizar_numero_control_alumno',
            'sp_asignar_historial_alumno_plantel',
            'sp_crear_cuenta_coordinador',
            'sp_guardar_periodo_coordinador',
            'sp_confirmar_inscripcion_coordinador',
            'sp_obtener_inscripcion_coordinador',
        ] as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$sp}");
        }

        foreach ([
            'vw_alumnos_coordinador',
            'vw_historial_alumnos_plantel_coordinador',
            'vw_plantel_coordinadores_coordinador',
            'vw_planteles_coordinador_servicio',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.3')->update(['es_actual' => 1]);
        }
    }

    private function crearVistas(): void
    {
        DB::statement("CREATE OR REPLACE VIEW vw_planteles_coordinador_servicio AS
            SELECT clave_plantel, nombre, deleted_at, activo FROM planteles_medio_superior");

        DB::statement("CREATE OR REPLACE VIEW vw_plantel_coordinadores_coordinador AS
            SELECT pc.clave_plantel, pc.curp_coordinador, pc.fecha_inicio, pc.fecha_fin,
                   pc.codigo_estado, pc.oficio_designacion, p.nombre AS nombre_plantel
            FROM plantel_coordinadores pc
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = pc.clave_plantel");

        DB::statement("CREATE OR REPLACE VIEW vw_historial_alumnos_plantel_coordinador AS
            SELECT curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado,
                   numero_control_ems, curp_asigno_numero, fecha_asignacion_numero
            FROM historial_alumnos_plantel");

        DB::statement("CREATE OR REPLACE VIEW vw_alumnos_coordinador AS
            SELECT curp, numero_control_ems FROM alumnos");
    }

    private function crearProcedimientos(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_inscripcion_coordinador');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_inscripcion_coordinador(
                IN p_folio_inscripcion VARCHAR(25)
            )
            BEGIN
                SELECT folio_inscripcion, curp_alumno, clave_plantel, codigo_convocatoria,
                       codigo_estado, fecha_inscripcion
                FROM inscripciones
                WHERE folio_inscripcion = p_folio_inscripcion
                FOR UPDATE;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_confirmar_inscripcion_coordinador');
        DB::unprepared("
            CREATE PROCEDURE sp_confirmar_inscripcion_coordinador(
                IN p_folio_inscripcion VARCHAR(25),
                IN p_codigo_estado VARCHAR(15)
            )
            BEGIN
                UPDATE inscripciones
                   SET codigo_estado = p_codigo_estado
                 WHERE folio_inscripcion = p_folio_inscripcion;

                SELECT folio_inscripcion, curp_alumno, clave_plantel, codigo_estado
                FROM inscripciones WHERE folio_inscripcion = p_folio_inscripcion;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asignar_historial_alumno_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_asignar_historial_alumno_plantel(
                IN p_curp CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_numero_control VARCHAR(50),
                IN p_curp_asigno CHAR(18),
                IN p_fecha_asignacion DATETIME
            )
            BEGIN
                DECLARE v_fecha_inicio DATE DEFAULT NULL;

                SELECT fecha_inicio INTO v_fecha_inicio
                FROM historial_alumnos_plantel
                WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                  AND codigo_estado = 'ACT'
                LIMIT 1
                FOR UPDATE;

                IF v_fecha_inicio IS NOT NULL THEN
                    UPDATE historial_alumnos_plantel
                       SET numero_control_ems = p_numero_control,
                           curp_asigno_numero = p_curp_asigno,
                           fecha_asignacion_numero = p_fecha_asignacion
                     WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                       AND fecha_inicio = v_fecha_inicio;
                ELSEIF EXISTS (
                    SELECT 1 FROM historial_alumnos_plantel
                    WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                      AND fecha_inicio = CURDATE()
                ) THEN
                    UPDATE historial_alumnos_plantel
                       SET numero_control_ems = p_numero_control,
                           curp_asigno_numero = p_curp_asigno,
                           fecha_asignacion_numero = p_fecha_asignacion,
                           fecha_fin = NULL,
                           codigo_estado = 'ACT'
                     WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                       AND fecha_inicio = CURDATE();
                ELSE
                    INSERT INTO historial_alumnos_plantel (
                        curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado,
                        numero_control_ems, curp_asigno_numero, fecha_asignacion_numero
                    ) VALUES (
                        p_curp, p_clave_plantel, CURDATE(), NULL, 'ACT',
                        p_numero_control, p_curp_asigno, p_fecha_asignacion
                    );
                END IF;

                SELECT curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado,
                       numero_control_ems, curp_asigno_numero, fecha_asignacion_numero
                FROM historial_alumnos_plantel
                WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                ORDER BY fecha_inicio DESC
                LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_numero_control_alumno');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_numero_control_alumno(
                IN p_curp CHAR(18),
                IN p_numero_control VARCHAR(50)
            )
            BEGIN
                UPDATE alumnos SET numero_control_ems = p_numero_control WHERE curp = p_curp;
                SELECT curp, numero_control_ems FROM alumnos WHERE curp = p_curp;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_crear_cuenta_coordinador');
        DB::unprepared("
            CREATE PROCEDURE sp_crear_cuenta_coordinador(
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
                    p_curp, p_correo, p_contrasena_hash, 'COORD',
                    'CREDENCIALES', p_token_activacion, p_fecha_expiracion_token,
                    0, 1
                );

                SELECT curp, correo_acceso, codigo_rol, cuenta_confirmada, activo,
                       token_activacion, fecha_expiracion_token
                FROM cuentas_acceso WHERE curp = p_curp;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_periodo_coordinador');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_periodo_coordinador(
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_coordinador CHAR(18),
                IN p_fecha_inicio DATE,
                IN p_oficio_designacion VARCHAR(100)
            )
            BEGIN
                DECLARE v_cerrados INT DEFAULT 0;

                UPDATE plantel_coordinadores
                   SET codigo_estado = 'CONC', fecha_fin = p_fecha_inicio
                 WHERE clave_plantel = p_clave_plantel
                   AND codigo_estado = 'ACT';

                SET v_cerrados = ROW_COUNT();

                IF EXISTS (
                    SELECT 1 FROM plantel_coordinadores
                    WHERE clave_plantel = p_clave_plantel
                      AND curp_coordinador = p_curp_coordinador
                      AND fecha_inicio = p_fecha_inicio
                ) THEN
                    UPDATE plantel_coordinadores
                       SET fecha_fin = NULL, codigo_estado = 'ACT',
                           oficio_designacion = p_oficio_designacion
                     WHERE clave_plantel = p_clave_plantel
                       AND curp_coordinador = p_curp_coordinador
                       AND fecha_inicio = p_fecha_inicio;
                ELSE
                    INSERT INTO plantel_coordinadores (
                        clave_plantel, curp_coordinador, fecha_inicio, fecha_fin,
                        codigo_estado, oficio_designacion
                    ) VALUES (
                        p_clave_plantel, p_curp_coordinador, p_fecha_inicio, NULL,
                        'ACT', p_oficio_designacion
                    );
                END IF;

                SELECT p_clave_plantel AS clave_plantel,
                       p_curp_coordinador AS curp_coordinador,
                       p_fecha_inicio AS fecha_inicio,
                       'ACT' AS codigo_estado,
                       p_oficio_designacion AS oficio_designacion,
                       v_cerrados AS periodos_cerrados;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_bitacora_legacy_coordinador');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_bitacora_legacy_coordinador(
                IN p_folio_auditoria CHAR(36),
                IN p_hash_evento CHAR(64),
                IN p_nombre_tabla VARCHAR(64),
                IN p_tipo_operacion VARCHAR(30),
                IN p_clave_anterior VARCHAR(100),
                IN p_clave_nueva VARCHAR(100),
                IN p_descripcion TEXT,
                IN p_ip VARCHAR(45)
            )
            BEGIN
                INSERT INTO bitacora_auditoria_sistema (
                    folio_auditoria, hash_evento, nombre_tabla, tipo_operacion,
                    clave_primaria_anterior, clave_primaria_nueva, descripcion_evento, ip_cliente
                ) VALUES (
                    p_folio_auditoria, p_hash_evento, p_nombre_tabla, p_tipo_operacion,
                    p_clave_anterior, p_clave_nueva, p_descripcion, p_ip
                );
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
                'descripcion' => 'Fase 5b 5FN: coordinador de plantel integrado por vistas y procedimientos almacenados.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
