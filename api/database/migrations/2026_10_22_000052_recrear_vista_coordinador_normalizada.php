<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-050 · Recrea la vista del coordinador sin columnas derivadas de
 * `planteles_medio_superior`; municipio y estado se hidratan por asentamiento.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_alumnos_coordinador_plantel');
        DB::statement(
            'CREATE VIEW vw_alumnos_coordinador_plantel AS
             SELECT i.folio_inscripcion,
                    i.folio_participante_evento,
                    i.curp_alumno,
                    TRIM(CONCAT(p.nombre, " ", p.primer_apellido, " ", COALESCE(p.segundo_apellido, ""))) AS nombre_completo,
                    p.nombre,
                    p.primer_apellido,
                    p.segundo_apellido,
                    p.correo_electronico,
                    p.telefono,
                    p.codigo_genero,
                    p.fecha_nacimiento,
                    pl.clave_plantel,
                    pl.nombre AS nombre_plantel,
                    COALESCE(mun.nombre_municipio, "") AS municipio_plantel,
                    COALESCE(edo.nombre_estado, "") AS estado_plantel,
                    pl.codigo_subsistema,
                    i.codigo_convocatoria,
                    c.nombre AS nombre_convocatoria,
                    i.fecha_inscripcion,
                    i.codigo_estado AS estado_inscripcion,
                    al.semestre,
                    al.promedio_general,
                    COALESCE(h.numero_control_ems, al.numero_control_ems) AS numero_control_ems,
                    (SELECT MAX(h2.numero_control_ems) FROM historial_alumnos_plantel h2
                      WHERE h2.curp = i.curp_alumno AND h2.clave_plantel = i.clave_plantel) AS numero_control_historial,
                    (SELECT GROUP_CONCAT(ie.codigo_eje SEPARATOR ", ")
                       FROM inscripciones_ejes ie WHERE ie.folio_inscripcion = i.folio_inscripcion) AS ejes_inscritos
             FROM inscripciones i
             JOIN alumnos al ON i.curp_alumno = al.curp
             JOIN personas p ON al.curp = p.curp
             JOIN planteles_medio_superior pl ON i.clave_plantel = pl.clave_plantel
             LEFT JOIN asentamientos ase ON pl.id_asentamiento = ase.id_asentamiento
             LEFT JOIN cat_municipios mun ON ase.id_municipio = mun.id_municipio
             LEFT JOIN cat_estados edo ON mun.id_estado = edo.id_estado
             JOIN convocatorias c ON i.codigo_convocatoria = c.codigo_convocatoria
             LEFT JOIN historial_alumnos_plantel h
                    ON h.curp = i.curp_alumno AND h.clave_plantel = i.clave_plantel AND h.fecha_fin IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_alumnos_coordinador_plantel');
    }
};
