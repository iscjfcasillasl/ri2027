<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-073: Consolidación de roles canónicos ITNN, historial de titularidad de cuentas,
 * entidad evaluaciones_respuestas y trigger de validación de exclusión por plantel.
 */
return new class extends Migration
{
    public function up(): void
    {
        // =========================================================================
        // 1. Catálogo de Roles Oficiales e Institucionales ITNN (Sin ENUMs)
        // =========================================================================
        if (Schema::hasTable('roles')) {
            $rolesInstitucionales = [
                [
                    'codigo_rol' => 'SUPER_ADMIN',
                    'nombre'     => 'Super Administrador Plataforma',
                    'descripcion'=> 'Máxima autoridad técnica. Configuración del sistema, auditoría forense y seguridad global (Centro de Cómputo).'
                ],
                [
                    'codigo_rol' => 'ADM',
                    'nombre'     => 'Administrador General ITNN',
                    'descripcion'=> 'Administración operativa global del concurso, convocatorias, bancos y emisión de reconocimientos.'
                ],
                [
                    'codigo_rol' => 'DIR_ITNN',
                    'nombre'     => 'Director(a) General ITNN',
                    'descripcion'=> 'Dirección del Instituto Tecnológico del Norte de Nayarit. Validación ejecutiva y premiación oficial.'
                ],
                [
                    'codigo_rol' => 'SUB_ACAD',
                    'nombre'     => 'Subdirección Académica ITNN',
                    'descripcion'=> 'Validación de comités de evaluación y dictamen oficial de reactivos y ganadores de la olimpiada.'
                ],
                [
                    'codigo_rol' => 'SUB_ADM',
                    'nombre'     => 'Subdirección Administrativa ITNN',
                    'descripcion'=> 'Supervisión de logística, recursos e insumos institucionales para eventos presenciales.'
                ],
                [
                    'codigo_rol' => 'SUB_PLAN',
                    'nombre'     => 'Subdirección de Planeación ITNN',
                    'descripcion'=> 'Métricas de participación, estadísticas e impacto regional en Educación Media Superior.'
                ],
                [
                    'codigo_rol' => 'DPTO_VINC',
                    'nombre'     => 'Depto. de Vinculación ITNN',
                    'descripcion'=> 'Gestión y vinculación con planteles EMS, convenios y enlace con autoridades de bachillerato.'
                ],
                [
                    'codigo_rol' => 'DPTO_ACAD',
                    'nombre'     => 'Depto. Desarrollo Académico ITNN',
                    'descripcion'=> 'Supervisión pedagógica y análisis de reactivos de ciencias básicas de la olimpiada.'
                ],
                [
                    'codigo_rol' => 'DPTO_PPP',
                    'nombre'     => 'Depto. Planeación y Presupuesto ITNN',
                    'descripcion'=> 'Planeación presupuestal y programación operativa anual de eventos académicos.'
                ],
                [
                    'codigo_rol' => 'DPTO_DEP',
                    'nombre'     => 'División Estudios Profesionales ITNN',
                    'descripcion'=> 'Seguimiento de egresados y vinculación con la oferta de ingenierías y licenciaturas ITNN.'
                ],
                [
                    'codigo_rol' => 'DPTO_ESC',
                    'nombre'     => 'Depto. Servicios Escolares ITNN',
                    'descripcion'=> 'Validación de expedientes de aspirantes, folios y archivo histórico escolar.'
                ],
                [
                    'codigo_rol' => 'COMITE_CB',
                    'nombre'     => 'Comité Ciencias Básicas y Jurado',
                    'descripcion'=> 'Jurado dictaminador colegiado y elaboración/revisión de reactivos STEM del concurso.'
                ],
                [
                    'codigo_rol' => 'DPTO_ING',
                    'nombre'     => 'Depto. de Ingenierías ITNN',
                    'descripcion'=> 'Coordinación de áreas técnicas e ingenierías afines a los ejes del concurso.'
                ],
                [
                    'codigo_rol' => 'DPTO_FIN',
                    'nombre'     => 'Depto. Recursos Financieros ITNN',
                    'descripcion'=> 'Administración y control financiero de estímulos, becas y reconocimientos.'
                ],
                [
                    'codigo_rol' => 'DPTO_RH',
                    'nombre'     => 'Depto. Recursos Humanos ITNN',
                    'descripcion'=> 'Gestión y acreditación de personal docente y administrativo involucrado.'
                ],
                [
                    'codigo_rol' => 'DPTO_MAT',
                    'nombre'     => 'Depto. Recursos Materiales ITNN',
                    'descripcion'=> 'Soporte de infraestructura, cómputo y suministros de la olimpiada.'
                ],
                [
                    'codigo_rol' => 'DIR_EMS',
                    'nombre'     => 'Director(a) Plantel EMS',
                    'descripcion'=> 'Máxima autoridad de escuela preparatoria / bachillerato participante.'
                ],
                [
                    'codigo_rol' => 'DIR_PLANT',
                    'nombre'     => 'Director(a) de Plantel (Compatibilidad)',
                    'descripcion'=> 'Identificador alternativo para directores de EMS, vinculado a DIR_EMS.'
                ],
                [
                    'codigo_rol' => 'COORD_EMS',
                    'nombre'     => 'Coordinador(a) Plantel EMS',
                    'descripcion'=> 'Enlace operativo institucional del plantel ante la Olimpiada Reto Iguana.'
                ],
                [
                    'codigo_rol' => 'DOC_EVAL',
                    'nombre'     => 'Docente Evaluador / Jurado EMS',
                    'descripcion'=> 'Revisión y calificación de reactivos con regla de exclusión estricta de su propio plantel.'
                ],
                [
                    'codigo_rol' => 'DOC_ASESOR',
                    'nombre'     => 'Docente Asesor EMS',
                    'descripcion'=> 'Acompañamiento y preparación académica a los estudiantes sustentantes.'
                ],
                [
                    'codigo_rol' => 'ALUM',
                    'nombre'     => 'Alumno Sustentante / Aspirante',
                    'descripcion'=> 'Inscripción, sala de examen cronometrado y consulta pública de resultados.'
                ],
            ];

            foreach ($rolesInstitucionales as $rol) {
                if (Schema::hasTable('cat_roles')) {
                    DB::table('cat_roles')->updateOrInsert(
                        ['codigo_rol' => $rol['codigo_rol']],
                        ['nombre' => $rol['nombre'], 'descripcion' => $rol['descripcion']]
                    );
                }
                if (Schema::hasTable('roles')) {
                    try {
                        DB::table('roles')->updateOrInsert(
                            ['codigo_rol' => $rol['codigo_rol']],
                            ['nombre' => $rol['nombre'], 'descripcion' => $rol['descripcion']]
                        );
                    } catch (\Throwable $e) {}
                }
            }
        }

        // =========================================================================
        // 2. Tabla historial_titularidad_cuentas (Auditoría de Reasignación de Cuentas)
        // =========================================================================
        Schema::dropIfExists('historial_titularidad_cuentas');
        if (!Schema::hasTable('historial_titularidad_cuentas')) {
            Schema::create('historial_titularidad_cuentas', function (Blueprint $table) {
                $table->string('folio_movimiento', 35)->primary();
                $table->string('correo_acceso', 150);
                $table->char('curp_titular_anterior', 18)->nullable();
                $table->char('curp_titular_nuevo', 18);
                $table->string('clave_plantel', 30)->nullable();
                $table->string('codigo_rol', 20);
                $table->string('motivo_cambio', 255);
                $table->char('curp_operador_asigno', 18)->nullable();
                $table->dateTime('fecha_movimiento')->useCurrent();

                $table->foreign('curp_titular_anterior', 'fk_htc_curp_ant')
                    ->references('curp')->on('personas')
                    ->cascadeOnUpdate()->restrictOnDelete();

                $table->foreign('curp_titular_nuevo', 'fk_htc_curp_nue')
                    ->references('curp')->on('personas')
                    ->cascadeOnUpdate()->restrictOnDelete();

                $table->foreign('codigo_rol', 'fk_htc_rol')
                    ->references('codigo_rol')->on('cat_roles')
                    ->cascadeOnUpdate()->restrictOnDelete();

                $table->foreign('clave_plantel', 'fk_htc_plantel')
                    ->references('clave_plantel')->on('planteles_medio_superior')
                    ->cascadeOnUpdate()->nullOnDelete();
            });
        }

        // =========================================================================
        // 3. Tabla evaluaciones_respuestas (Calificación de Reactivos por Docente)
        // =========================================================================
        if (!Schema::hasTable('evaluaciones_respuestas')) {
            Schema::create('evaluaciones_respuestas', function (Blueprint $table) {
                $table->string('folio_evaluacion', 35)->primary();
                $table->string('folio_examen', 30);
                $table->string('clave_reactivo', 25);
                $table->char('curp_evaluador', 18);
                $table->decimal('calificacion_asignada', 5, 2)->default(0.00);
                $table->text('comentarios_revision')->nullable();
                $table->dateTime('fecha_evaluacion')->useCurrent();

                $table->foreign('curp_evaluador', 'fk_er_evaluador')
                    ->references('curp')->on('personas')
                    ->cascadeOnUpdate()->restrictOnDelete();

                $table->foreign('clave_reactivo', 'fk_er_reactivo')
                    ->references('clave_reactivo')->on('reactivos')
                    ->cascadeOnUpdate()->restrictOnDelete();
            });
        }

        // =========================================================================
        // 4. Trigger trg_validar_exclusion_plantel_evaluador (Regla de Exclusión)
        // =========================================================================
        DB::unprepared("DROP TRIGGER IF EXISTS trg_validar_exclusion_plantel_evaluador;");
        DB::unprepared("
            CREATE TRIGGER trg_validar_exclusion_plantel_evaluador
            BEFORE INSERT ON evaluaciones_respuestas
            FOR EACH ROW
            BEGIN
                DECLARE v_plantel_sustentante VARCHAR(30) DEFAULT NULL;
                DECLARE v_plantel_evaluador VARCHAR(30) DEFAULT NULL;

                -- 1. Obtener el plantel del alumno sustentante a partir del examen
                SELECT clave_plantel INTO v_plantel_sustentante
                FROM examenes_hechos
                WHERE folio_examen = NEW.folio_examen
                LIMIT 1;

                IF v_plantel_sustentante IS NULL THEN
                    SELECT clave_plantel_alumno INTO v_plantel_sustentante
                    FROM examenes
                    WHERE folio_examen = NEW.folio_examen
                    LIMIT 1;
                END IF;

                -- 2. Obtener el plantel de adscripción activo del docente evaluador
                SELECT COALESCE(d.clave_plantel_adscripcion, hd.clave_plantel) INTO v_plantel_evaluador
                FROM personas p
                LEFT JOIN docentes d ON p.curp = d.curp
                LEFT JOIN historial_docentes_plantel hd ON p.curp = hd.curp AND (hd.fecha_fin IS NULL OR hd.codigo_estado = 'ACT')
                WHERE p.curp = NEW.curp_evaluador
                LIMIT 1;

                -- 3. Si coinciden los planteles, abortar de inmediato con error SQLSTATE 45000
                IF v_plantel_sustentante IS NOT NULL 
                   AND v_plantel_evaluador IS NOT NULL 
                   AND v_plantel_sustentante = v_plantel_evaluador THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Violación de la Regla de Exclusión por Plantel: Un docente no puede calificar a alumnos de su propio plantel.';
                END IF;
            END;
        ");

        DB::unprepared("DROP TRIGGER IF EXISTS trg_validar_exclusion_plantel_evaluador_update;");
        DB::unprepared("
            CREATE TRIGGER trg_validar_exclusion_plantel_evaluador_update
            BEFORE UPDATE ON evaluaciones_respuestas
            FOR EACH ROW
            BEGIN
                DECLARE v_plantel_sustentante VARCHAR(30) DEFAULT NULL;
                DECLARE v_plantel_evaluador VARCHAR(30) DEFAULT NULL;

                SELECT clave_plantel INTO v_plantel_sustentante
                FROM examenes_hechos
                WHERE folio_examen = NEW.folio_examen
                LIMIT 1;

                IF v_plantel_sustentante IS NULL THEN
                    SELECT clave_plantel_alumno INTO v_plantel_sustentante
                    FROM examenes
                    WHERE folio_examen = NEW.folio_examen
                    LIMIT 1;
                END IF;

                SELECT COALESCE(d.clave_plantel_adscripcion, hd.clave_plantel) INTO v_plantel_evaluador
                FROM personas p
                LEFT JOIN docentes d ON p.curp = d.curp
                LEFT JOIN historial_docentes_plantel hd ON p.curp = hd.curp AND (hd.fecha_fin IS NULL OR hd.codigo_estado = 'ACT')
                WHERE p.curp = NEW.curp_evaluador
                LIMIT 1;

                IF v_plantel_sustentante IS NOT NULL 
                   AND v_plantel_evaluador IS NOT NULL 
                   AND v_plantel_sustentante = v_plantel_evaluador THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Violación de la Regla de Exclusión por Plantel: Un docente no puede calificar a alumnos de su propio plantel.';
                END IF;
            END;
        ");

        // =========================================================================
        // 5. Procedimientos Almacenados Transaccionales para Sustitución y Persona
        // =========================================================================
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_datos_persona_civil;");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_datos_persona_civil(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_telefono VARCHAR(20),
                IN p_correo_electronico VARCHAR(150),
                IN p_codigo_postal VARCHAR(5),
                IN p_fecha_nacimiento DATE,
                IN p_codigo_genero CHAR(1)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La persona con la CURP indicada no existe en el sistema.';
                END IF;

                UPDATE personas
                SET nombre = p_nombre,
                    primer_apellido = p_primer_apellido,
                    segundo_apellido = p_segundo_apellido,
                    telefono = p_telefono,
                    correo_electronico = p_correo_electronico,
                    codigo_postal = p_codigo_postal,
                    fecha_nacimiento = p_fecha_nacimiento,
                    codigo_genero = p_codigo_genero
                WHERE curp = p_curp;

                SELECT * FROM personas WHERE curp = p_curp;
            END;
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_sustituir_director_plantel_ems;");
        DB::unprepared("
            CREATE PROCEDURE sp_sustituir_director_plantel_ems(
                IN p_folio_movimiento VARCHAR(35),
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_nuevo_director CHAR(18),
                IN p_correo_institucional VARCHAR(150),
                IN p_curp_operador CHAR(18),
                IN p_motivo VARCHAR(255)
            )
            BEGIN
                DECLARE v_curp_anterior CHAR(18) DEFAULT NULL;

                -- Validar existencia del plantel
                IF NOT EXISTS (SELECT 1 FROM planteles_medio_superior WHERE clave_plantel = p_clave_plantel) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El plantel EMS especificado no existe.';
                END IF;

                -- Validar que la persona del nuevo director exista
                IF NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_nuevo_director) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La persona declarada como nuevo director no se encuentra registrada.';
                END IF;

                -- Obtener director activo actual si existe
                SELECT curp INTO v_curp_anterior
                FROM historial_directores_plantel
                WHERE clave_plantel = p_clave_plantel
                  AND (fecha_fin IS NULL OR codigo_estado = 'ACT')
                ORDER BY fecha_inicio DESC
                LIMIT 1;

                -- Concluir periodo del director anterior si aplica
                IF v_curp_anterior IS NOT NULL AND v_curp_anterior != p_curp_nuevo_director THEN
                    UPDATE historial_directores_plantel
                    SET fecha_fin = NOW(),
                        codigo_estado = 'CONC'
                    WHERE clave_plantel = p_clave_plantel
                      AND curp = v_curp_anterior
                      AND (fecha_fin IS NULL OR codigo_estado = 'ACT');
                END IF;

                -- Registrar nuevo periodo de dirección
                INSERT INTO historial_directores_plantel (
                    curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado
                ) VALUES (
                    p_curp_nuevo_director, p_clave_plantel, NOW(), NULL, 'ACT'
                ) ON DUPLICATE KEY UPDATE
                    fecha_fin = NULL,
                    codigo_estado = 'ACT';

                -- Registrar en directores
                INSERT INTO directores (curp, telefono_oficina, correo_institucional)
                VALUES (p_curp_nuevo_director, NULL, p_correo_institucional)
                ON DUPLICATE KEY UPDATE
                    correo_institucional = p_correo_institucional;

                -- Registrar en cuentas_acceso
                INSERT INTO cuentas_acceso (
                    curp, correo_acceso, contrasena_hash, codigo_rol, activo, ultimo_acceso
                ) VALUES (
                    p_curp_nuevo_director,
                    p_correo_institucional,
                    CONCAT(CHAR(36), '2y', CHAR(36), '12', CHAR(36), 'NqR5T1O0uC6Y2d5r1bQeGeE0zKx0j2mY8.Pz.Tf4cZ0g3sW1w2L7S'),
                    'DIR_EMS',
                    1,
                    NOW()
                ) ON DUPLICATE KEY UPDATE
                    correo_acceso = p_correo_institucional,
                    codigo_rol = 'DIR_EMS',
                    activo = 1;

                -- Registrar movimiento en la tabla de auditoría inmutable
                INSERT INTO historial_titularidad_cuentas (
                    folio_movimiento, correo_acceso, curp_titular_anterior,
                    curp_titular_nuevo, clave_plantel, codigo_rol,
                    motivo_cambio, curp_operador_asigno, fecha_movimiento
                ) VALUES (
                    p_folio_movimiento, p_correo_institucional, v_curp_anterior,
                    p_curp_nuevo_director, p_clave_plantel, 'DIR_EMS',
                    p_motivo, p_curp_operador, NOW()
                );

                SELECT 
                    p_folio_movimiento AS folio_movimiento,
                    p_clave_plantel AS clave_plantel,
                    v_curp_anterior AS curp_anterior,
                    p_curp_nuevo_director AS curp_nuevo_director,
                    p_correo_institucional AS correo_institucional,
                    'DIRECTOR_ACTUALIZADO' AS estatus;
            END;
        ");
    }

    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_sustituir_director_plantel_ems;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_datos_persona_civil;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_validar_exclusion_plantel_evaluador_update;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_validar_exclusion_plantel_evaluador;");

        Schema::dropIfExists('evaluaciones_respuestas');
        Schema::dropIfExists('historial_titularidad_cuentas');
    }
};
