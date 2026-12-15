<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5b.8: Registro Aspirante por Vistas y Stored Procedures.
 *
 * Desacopla las operaciones de lectura y escritura del componente Livewire RegistroAspirante
 * mediante vistas de consulta unificadas y procedimientos almacenados transaccionales.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.7';

    public function up(): void
    {
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach ([
            'sp_crear_o_actualizar_cuenta_aspirante',
            'sp_asociar_eje_inscripcion',
            'sp_limpiar_ejes_inscripcion',
            'sp_registrar_aspirante_academico_inscripcion',
            'sp_guardar_aspirante_persona',
        ] as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$sp}");
        }

        foreach ([
            'vw_cat_ejes_conocimiento_activos',
            'vw_cat_generos',
            'vw_alumnos_perfil',
            'vw_cuentas_acceso_identidad',
            'vw_personas_identidad',
            'vw_inscripciones_aspirantes',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.6')->update(['es_actual' => 1]);
        }
    }

    private function crearVistas(): void
    {
        // 1. Inscripciones de aspirantes
        DB::statement("CREATE OR REPLACE VIEW vw_inscripciones_aspirantes AS
            SELECT 
                folio_inscripcion,
                folio_participante_evento,
                codigo_convocatoria,
                curp_alumno,
                clave_plantel,
                codigo_estado,
                fecha_inscripcion
            FROM inscripciones
        ");

        // 2. Personas e identidad (con nombre completo proyectado)
        DB::statement("CREATE OR REPLACE VIEW vw_personas_identidad AS
            SELECT
                curp,
                nombre,
                primer_apellido,
                segundo_apellido,
                CONCAT(
                    nombre, ' ', primer_apellido,
                    IF(segundo_apellido IS NOT NULL AND segundo_apellido != '', CONCAT(' ', segundo_apellido), '')
                ) AS nombre_completo,
                codigo_genero,
                fecha_nacimiento,
                correo_electronico,
                telefono,
                codigo_postal,
                id_asentamiento,
                calle,
                numero_exterior,
                numero_interior
            FROM personas
        ");

        // 3. Cuentas de acceso e identidad
        DB::statement("CREATE OR REPLACE VIEW vw_cuentas_acceso_identidad AS
            SELECT
                curp,
                correo_acceso,
                codigo_rol,
                activo,
                cuenta_confirmada,
                contrasena_hash
            FROM cuentas_acceso
        ");

        // 4. Alumnos y procedencia escolar histórica reciente
        DB::statement("CREATE OR REPLACE VIEW vw_alumnos_perfil AS
            SELECT
                a.curp,
                a.semestre,
                a.promedio_general,
                (
                    SELECT h.clave_plantel
                    FROM historial_alumnos_plantel h
                    WHERE h.curp = a.curp
                    ORDER BY h.fecha_inicio DESC
                    LIMIT 1
                ) AS clave_plantel_actual
            FROM alumnos a
        ");

        // 5. Catálogo de géneros
        DB::statement("CREATE OR REPLACE VIEW vw_cat_generos AS
            SELECT codigo_genero, nombre
            FROM generos
        ");

        // 6. Catálogo de ejes de conocimiento activos
        DB::statement("CREATE OR REPLACE VIEW vw_cat_ejes_conocimiento_activos AS
            SELECT codigo_eje, nombre, descripcion, activo
            FROM ejes_conocimiento
            WHERE activo = 1
        ");
    }

    private function crearProcedimientos(): void
    {
        // 1. Alta o actualización de persona física y domicilio
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_aspirante_persona");
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_aspirante_persona(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_codigo_genero VARCHAR(10),
                IN p_fecha_nacimiento DATE,
                IN p_telefono VARCHAR(20),
                IN p_correo_electronico VARCHAR(150),
                IN p_codigo_postal CHAR(5),
                IN p_id_asentamiento VARCHAR(20),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20)
            )
            BEGIN
                INSERT INTO personas (
                    curp, nombre, primer_apellido, segundo_apellido,
                    codigo_genero, fecha_nacimiento, telefono, correo_electronico,
                    codigo_postal, id_asentamiento, calle, numero_exterior, numero_interior
                ) VALUES (
                    p_curp, p_nombre, p_primer_apellido, p_segundo_apellido,
                    p_codigo_genero, p_fecha_nacimiento, p_telefono, p_correo_electronico,
                    p_codigo_postal, p_id_asentamiento, p_calle, p_numero_exterior, p_numero_interior
                )
                ON DUPLICATE KEY UPDATE
                    nombre = p_nombre,
                    primer_apellido = p_primer_apellido,
                    segundo_apellido = p_segundo_apellido,
                    codigo_genero = p_codigo_genero,
                    fecha_nacimiento = p_fecha_nacimiento,
                    telefono = p_telefono,
                    correo_electronico = p_correo_electronico,
                    codigo_postal = p_codigo_postal,
                    id_asentamiento = p_id_asentamiento,
                    calle = p_calle,
                    numero_exterior = p_numero_exterior,
                    numero_interior = p_numero_interior;
            END
        ");

        // 2. Registro académico e inscripción atómica
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_registrar_aspirante_academico_inscripcion");
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_aspirante_academico_inscripcion(
                IN p_curp CHAR(18),
                IN p_semestre TINYINT,
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_folio_inscripcion VARCHAR(25),
                IN p_folio_participante VARCHAR(25)
            )
            BEGIN
                -- A. Perfil de Alumno
                INSERT INTO alumnos (curp, semestre, promedio_general)
                VALUES (p_curp, p_semestre, NULL)
                ON DUPLICATE KEY UPDATE semestre = p_semestre;

                -- B. Historial de afiliación al plantel EMS
                INSERT INTO historial_alumnos_plantel (
                    curp, clave_plantel, fecha_inicio, codigo_estado, motivo_traslado
                ) VALUES (
                    p_curp, p_clave_plantel, CURDATE(), 'ACT', 'Pre-registro convocatoria oficial Reto Iguana'
                )
                ON DUPLICATE KEY UPDATE codigo_estado = 'ACT';

                -- C. Inscripción formal en convocatoria
                INSERT INTO inscripciones (
                    codigo_convocatoria, curp_alumno, folio_inscripcion, folio_participante_evento,
                    clave_plantel, codigo_estado, fecha_inscripcion
                ) VALUES (
                    p_codigo_convocatoria, p_curp, p_folio_inscripcion, p_folio_participante,
                    p_clave_plantel, 'REG', NOW()
                )
                ON DUPLICATE KEY UPDATE
                    folio_inscripcion = p_folio_inscripcion,
                    folio_participante_evento = p_folio_participante,
                    clave_plantel = p_clave_plantel,
                    codigo_estado = 'REG';
            END
        ");

        // 3. Limpieza de ejes de conocimiento de inscripción
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_limpiar_ejes_inscripcion");
        DB::unprepared("
            CREATE PROCEDURE sp_limpiar_ejes_inscripcion(
                IN p_folio_inscripcion VARCHAR(25)
            )
            BEGIN
                DELETE FROM inscripciones_ejes WHERE folio_inscripcion = p_folio_inscripcion;
            END
        ");

        // 4. Asociación de eje de conocimiento a inscripción
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_asociar_eje_inscripcion");
        DB::unprepared("
            CREATE PROCEDURE sp_asociar_eje_inscripcion(
                IN p_folio_inscripcion VARCHAR(25),
                IN p_codigo_eje VARCHAR(20),
                IN p_curp_asesor CHAR(18)
            )
            BEGIN
                INSERT INTO inscripciones_ejes (folio_inscripcion, codigo_eje, curp_docente_asesor)
                VALUES (p_folio_inscripcion, p_codigo_eje, p_curp_asesor)
                ON DUPLICATE KEY UPDATE curp_docente_asesor = p_curp_asesor;
            END
        ");

        // 5. Creación o actualización de cuenta de acceso institucional ALUM
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_crear_o_actualizar_cuenta_aspirante");
        DB::unprepared("
            CREATE PROCEDURE sp_crear_o_actualizar_cuenta_aspirante(
                IN p_curp CHAR(18),
                IN p_correo_acceso VARCHAR(150),
                IN p_contrasena_hash VARCHAR(255)
            )
            BEGIN
                INSERT INTO cuentas_acceso (
                    curp, correo_acceso, contrasena_hash, codigo_rol, activo, cuenta_confirmada, metodo_autenticacion
                ) VALUES (
                    p_curp, p_correo_acceso, p_contrasena_hash, 'ALUM', 1, 0, 'CREDENCIALES'
                )
                ON DUPLICATE KEY UPDATE
                    correo_acceso = p_correo_acceso,
                    codigo_rol = 'ALUM',
                    activo = 1;
            END
        ");
    }

    private function registrarVersion(): void
    {
        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->updateOrInsert(
                ['codigo_version' => self::VERSION],
                [
                    'descripcion' => 'PLA-059 Fase 5b.8: Vistas y Stored Procedures para RegistroAspirante Livewire',
                    'fecha_aplicacion' => now(),
                    'es_actual' => 1,
                ]
            );
        }
    }
};
