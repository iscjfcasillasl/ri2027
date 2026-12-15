<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Backfill universal: TODOS los participantes (reales, Demo y Sandbox) inscritos en TODOS los ejes temáticos activos
        DB::unprepared(<<<'SQL'
            INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje)
            SELECT i.folio_inscripcion, e.codigo_eje
            FROM inscripciones i
            CROSS JOIN cat_ejes_conocimiento e
            WHERE e.activo = 1;
        SQL);

        // 2. Actualizar sp_inscribir_alumno_institucional para inscribir siempre en TODOS los ejes activos
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_inscribir_alumno_institucional');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_inscribir_alumno_institucional(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_correo VARCHAR(150),
                IN p_telefono VARCHAR(20),
                IN p_numero_control VARCHAR(50),
                IN p_semestre TINYINT,
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_codigo_eje VARCHAR(20),
                IN p_folio_inscripcion VARCHAR(25),
                IN p_folio_participante VARCHAR(50),
                IN p_contrasena_hash VARCHAR(255),
                IN p_token_activacion VARCHAR(100)
            )
            BEGIN
                DECLARE v_conv VARCHAR(20);
                DECLARE v_permite TINYINT(1) DEFAULT 1;

                SET v_conv = NULLIF(TRIM(p_codigo_convocatoria), '');
                IF v_conv IS NULL THEN
                    SELECT codigo_convocatoria INTO v_conv FROM convocatorias WHERE activo = 1 ORDER BY anio DESC LIMIT 1;
                END IF;
                IF v_conv IS NULL THEN
                    SET v_conv = 'CONV2027';
                END IF;

                SELECT COALESCE(permite_registro, 1) INTO v_permite
                FROM convocatorias
                WHERE codigo_convocatoria = v_conv
                LIMIT 1;

                IF v_permite = 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La convocatoria seleccionada tiene cerrada la ventana de inscripción de participantes.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM planteles_medio_superior WHERE clave_plantel = p_clave_plantel) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El plantel especificado no existe en el padrón oficial.';
                END IF;

                IF EXISTS (SELECT 1 FROM alumnos WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya existe un participante registrado con esa CURP.';
                END IF;

                INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, telefono, correo_electronico, fecha_registro)
                VALUES (p_curp, UPPER(TRIM(p_nombre)), UPPER(TRIM(p_primer_apellido)), NULLIF(UPPER(TRIM(p_segundo_apellido)), ''), NULLIF(TRIM(p_telefono), ''), LOWER(TRIM(p_correo)), NOW())
                ON DUPLICATE KEY UPDATE
                    telefono = COALESCE(NULLIF(TRIM(p_telefono), ''), telefono),
                    correo_electronico = COALESCE(NULLIF(LOWER(TRIM(p_correo)), ''), correo_electronico);

                INSERT INTO alumnos (curp, numero_control_ems, semestre)
                VALUES (p_curp, TRIM(p_numero_control), p_semestre);

                UPDATE historial_alumnos_plantel
                SET fecha_fin = CURDATE(), codigo_estado = 'INAC'
                WHERE curp = p_curp AND fecha_fin IS NULL;

                INSERT INTO historial_alumnos_plantel (curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado, numero_control_ems)
                VALUES (p_curp, p_clave_plantel, CURDATE(), NULL, 'ACT', TRIM(p_numero_control));

                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE correo_acceso = LOWER(TRIM(p_correo))) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El correo electrónico ya pertenece a otra cuenta registrada.';
                    END IF;

                    INSERT INTO cuentas_acceso (
                        curp, correo_acceso, contrasena_hash, codigo_rol, activo, fecha_creacion,
                        token_activacion, fecha_expiracion_token, cuenta_confirmada, metodo_autenticacion
                    ) VALUES (
                        p_curp, LOWER(TRIM(p_correo)), p_contrasena_hash, 'ALUM', 1, NOW(),
                        p_token_activacion, DATE_ADD(NOW(), INTERVAL 7 DAY), 0, 'CREDENCIALES'
                    );
                END IF;

                INSERT INTO inscripciones (
                    folio_inscripcion, folio_participante_evento, curp_alumno, clave_plantel, codigo_convocatoria, fecha_inscripcion, codigo_estado
                ) VALUES (
                    p_folio_inscripcion, p_folio_participante, p_curp, p_clave_plantel, v_conv, NOW(), 'REG'
                );

                -- Regla universal PLA-142: todo participante queda inscrito en todos los ejes temáticos activos
                INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje)
                SELECT p_folio_inscripcion, e.codigo_eje
                FROM cat_ejes_conocimiento e
                WHERE e.activo = 1;

                IF TRIM(COALESCE(p_codigo_eje, '')) <> '' THEN
                    INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje) VALUES (p_folio_inscripcion, TRIM(p_codigo_eje));
                END IF;

                SELECT p_folio_inscripcion AS folio_inscripcion, p_folio_participante AS folio_participante_evento, v_conv AS codigo_convocatoria;
            END
        SQL);

        // 3. Actualizar sp_reiniciar_alumno_sandbox para asegurar inscripción universal en todos los ejes activos al reiniciar en logout
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_reiniciar_alumno_sandbox');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_reiniciar_alumno_sandbox(IN p_curp CHAR(18))
            BEGIN
                DECLARE v_curp VARCHAR(18);
                SET v_curp = UPPER(TRIM(COALESCE(p_curp, '')));

                IF v_curp NOT LIKE 'DEMO%' AND v_curp NOT LIKE 'SBX%' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'sp_reiniciar_alumno_sandbox solo puede operar sobre cuentas DEMO o SBX.';
                END IF;

                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp;

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                WHERE rv.curp_alumno = v_curp;

                DELETE FROM reprogramacion_ventana WHERE curp_alumno = v_curp;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%';

                DELETE FROM examenes_hechos
                WHERE curp = v_curp AND folio_examen NOT LIKE 'EX-SIM-DEMO%';

                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp = v_curp;

                DELETE FROM documentos_expedidos WHERE curp_destinatario = v_curp;
                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                WHERE ea.curp_alumno = v_curp;
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno = v_curp;

                DELETE FROM alumno_insignia WHERE curp_alumno = v_curp;
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno = v_curp;
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno = v_curp;
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno = v_curp;
                DELETE FROM alumno_fracaso WHERE curp_alumno = v_curp;
                DELETE FROM perfil_consentimiento WHERE curp_alumno = v_curp;
                DELETE FROM perfil_arquetipo WHERE curp_alumno = v_curp;
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno = v_curp;
                DELETE FROM perfil_estimacion WHERE curp_alumno = v_curp;
                DELETE pf FROM perfil_features pf
                INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno = v_curp;
                DELETE ev FROM perfil_evento ev
                INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno = v_curp;
                DELETE FROM perfil_sesion WHERE curp_alumno = v_curp;
                DELETE FROM ranking_arcade_mision WHERE curp_alumno = v_curp;
                DELETE FROM perfil_arcade_alias WHERE curp_alumno = v_curp;
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante = v_curp;
                DELETE FROM seguimiento_egresados WHERE curp_alumno = v_curp;

                UPDATE inscripciones
                SET codigo_estado = 'CONF'
                WHERE curp_alumno = v_curp AND folio_inscripcion LIKE 'INS-DEMO-2027-%';

                INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje)
                SELECT i.folio_inscripcion, e.codigo_eje
                FROM inscripciones i
                CROSS JOIN cat_ejes_conocimiento e
                WHERE i.curp_alumno = v_curp AND e.activo = 1;
            END
        SQL);

        // 4. Extender vw_alumnos_inscritos_resultados con domicilio completo y bandera participa_evento
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_alumnos_inscritos_resultados AS
            SELECT
                i.folio_inscripcion AS folio_inscripcion,
                i.folio_participante_evento AS folio_participante,
                i.folio_participante_evento AS folio_participante_evento,
                i.curp_alumno AS curp_alumno,
                CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                p.nombre AS nombre,
                p.primer_apellido AS primer_apellido,
                p.segundo_apellido AS segundo_apellido,
                p.correo_electronico AS correo_electronico,
                p.telefono AS telefono_contacto,
                p.codigo_genero AS codigo_genero,
                p.fecha_nacimiento AS fecha_nacimiento,
                p.codigo_postal AS codigo_postal,
                p.id_asentamiento AS id_asentamiento,
                p.calle AS calle,
                p.numero_exterior AS numero_exterior,
                p.numero_interior AS numero_interior,
                i.clave_plantel AS clave_plantel,
                pl.nombre AS nombre_plantel,
                i.codigo_convocatoria AS codigo_convocatoria,
                i.fecha_inscripcion AS fecha_inscripcion,
                i.codigo_estado AS codigo_estado,
                CASE WHEN UPPER(COALESCE(i.codigo_estado, 'REG')) IN ('IC', 'CANCELADA', 'RECH', 'BAJA') THEN 0 ELSE 1 END AS participa_evento,
                a.numero_control_ems AS numero_control_ems,
                COALESCE(a.semestre, 6) AS semestre
            FROM inscripciones i
            JOIN personas p ON p.curp = i.curp_alumno
            LEFT JOIN alumnos a ON a.curp = i.curp_alumno
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = i.clave_plantel;
        SQL);
    }

    public function down(): void
    {
        // Conserva integridad histórica y compatibilidad de vistas
    }
};
