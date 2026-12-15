<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-050 · Ajusta el procedimiento de configuración de plantel al esquema
 * normalizado: `planteles_configuracion.id_asentamiento` (antes cve_asentamiento)
 * y sin columnas derivadas de ubicación en planteles_medio_superior.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_configuracion_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_configuracion_plantel(
                IN p_cve_institucion VARCHAR(30),
                IN p_cve_subsistema VARCHAR(50),
                IN p_es_sede_itnn TINYINT(1),
                IN p_nombre_institucion VARCHAR(180),
                IN p_siglas VARCHAR(30),
                IN p_codigo_postal CHAR(5),
                IN p_id_asentamiento VARCHAR(15),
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
                    id_asentamiento,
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
                    p_id_asentamiento,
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
                    id_asentamiento = VALUES(id_asentamiento),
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

                UPDATE planteles_medio_superior
                SET nombre = COALESCE(p_nombre_institucion, nombre),
                    codigo_subsistema = COALESCE(p_cve_subsistema, codigo_subsistema),
                    codigo_postal = COALESCE(p_codigo_postal, codigo_postal),
                    id_asentamiento = COALESCE(p_id_asentamiento, id_asentamiento),
                    activo = p_es_activo
                WHERE clave_plantel = p_cve_institucion;

                SELECT p_cve_institucion AS clave_plantel, 'CONFIGURACION_GUARDADA' AS estatus;
            END;
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_configuracion_plantel');
    }
};
