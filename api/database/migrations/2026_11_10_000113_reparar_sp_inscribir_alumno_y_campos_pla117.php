<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_inscribir_alumno_institucional');
        DB::unprepared('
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

                SET v_conv = NULLIF(TRIM(p_codigo_convocatoria), "");
                IF v_conv IS NULL THEN
                    SELECT codigo_convocatoria INTO v_conv FROM convocatorias WHERE activo = 1 ORDER BY anio DESC LIMIT 1;
                END IF;
                IF v_conv IS NULL THEN
                    SET v_conv = "CONV2027";
                END IF;

                SELECT COALESCE(permite_registro, 1) INTO v_permite
                FROM convocatorias
                WHERE codigo_convocatoria = v_conv
                LIMIT 1;

                IF v_permite = 0 THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "La convocatoria seleccionada tiene cerrada la ventana de inscripción de participantes.";
                END IF;

                IF NOT EXISTS (SELECT 1 FROM planteles_medio_superior WHERE clave_plantel = p_clave_plantel) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "El plantel EMS especificado no existe en el padrón oficial.";
                END IF;

                IF EXISTS (SELECT 1 FROM alumnos WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Ya existe un participante registrado con esa CURP.";
                END IF;

                INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, telefono, correo_electronico, fecha_registro)
                VALUES (p_curp, UPPER(TRIM(p_nombre)), UPPER(TRIM(p_primer_apellido)), NULLIF(UPPER(TRIM(p_segundo_apellido)), ""), NULLIF(TRIM(p_telefono), ""), LOWER(TRIM(p_correo)), NOW())
                ON DUPLICATE KEY UPDATE
                    telefono = COALESCE(NULLIF(TRIM(p_telefono), ""), telefono),
                    correo_electronico = COALESCE(NULLIF(LOWER(TRIM(p_correo)), ""), correo_electronico);

                INSERT INTO alumnos (curp, numero_control_ems, semestre)
                VALUES (p_curp, TRIM(p_numero_control), p_semestre);

                -- Preservar histórico de afiliación escolar sin borrar registros anteriores
                UPDATE historial_alumnos_plantel
                SET fecha_fin = CURDATE(), codigo_estado = "INAC"
                WHERE curp = p_curp AND fecha_fin IS NULL;

                INSERT INTO historial_alumnos_plantel (curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado, numero_control_ems)
                VALUES (p_curp, p_clave_plantel, CURDATE(), NULL, "ACT", TRIM(p_numero_control));

                -- Cuenta de acceso con contraseña hasheada + token activación único
                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE correo_acceso = LOWER(TRIM(p_correo))) THEN
                        SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "El correo electrónico ya pertenece a otra cuenta registrada.";
                    END IF;

                    INSERT INTO cuentas_acceso (
                        curp, correo_acceso, contrasena_hash, codigo_rol, activo, fecha_creacion,
                        token_activacion, fecha_expiracion_token, cuenta_confirmada, metodo_autenticacion
                    ) VALUES (
                        p_curp, LOWER(TRIM(p_correo)), p_contrasena_hash, "ALUM", 1, NOW(),
                        p_token_activacion, DATE_ADD(NOW(), INTERVAL 7 DAY), 0, "CREDENCIALES"
                    );
                END IF;

                INSERT INTO inscripciones (
                    folio_inscripcion, folio_participante_evento, curp_alumno, clave_plantel, codigo_convocatoria, fecha_inscripcion, codigo_estado
                ) VALUES (
                    p_folio_inscripcion, p_folio_participante, p_curp, p_clave_plantel, v_conv, NOW(), "REG"
                );

                IF TRIM(COALESCE(p_codigo_eje, "")) <> "" THEN
                    INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje) VALUES (p_folio_inscripcion, TRIM(p_codigo_eje));
                END IF;

                SELECT p_folio_inscripcion AS folio_inscripcion, p_folio_participante AS folio_participante_evento, v_conv AS codigo_convocatoria;
            END
        ');

        // Garantizar privacidad PII en vista pública omitiendo director_correo y director_telefono
        DB::unprepared('
            CREATE OR REPLACE VIEW vw_perfil_institucional_publico AS
            SELECT
                clave_plantel, nombre_oficial, nombre_corto, subsistema, tipo_institucion,
                lema, eslogan_campana, descripcion, sitio_web, correo_institucional, correo_soporte,
                telefono_principal, extension_telefonica, telefono_secundario, telefono_soporte,
                calle, numero_exterior, numero_interior, colonia_comunidad, municipio, estado, codigo_postal,
                referencia_direccion, latitud, longitud,
                ruta_logo_principal, ruta_isotipo, ruta_logo_secundario, ruta_banner_portada, ruta_favicon,
                curp_director, director_nombre, director_cargo, director_ruta_fotografia, firma_director, fondo_hero_url,
                red_facebook, red_twitter_x, red_instagram, red_youtube, red_tiktok, red_otros, cve_estatus_perfil
            FROM vw_perfil_institucional_completo
        ');
    }

    public function down(): void
    {
        // Reversible sin eliminar inscripciones existentes
    }
};
