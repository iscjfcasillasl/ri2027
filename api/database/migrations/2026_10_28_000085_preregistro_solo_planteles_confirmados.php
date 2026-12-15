<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Actualiza la vista vw_planteles_participantes_postal para que en el pre-registro
     * únicamente se listen planteles confirmados y validados al evento (codigo_estado = 'CONF').
     */
    public function up(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_planteles_participantes_postal');
        DB::unprepared(<<<'SQL'
CREATE VIEW vw_planteles_participantes_postal AS
SELECT
    p.clave_plantel,
    p.nombre AS nombre_plantel,
    p.nombre,
    p.codigo_subsistema,
    p.tipo_sostenimiento,
    p.participa_evento,
    p.activo,
    v.municipio,
    v.estado,
    v.localidad,
    v.codigo_postal,
    v.id_asentamiento,
    v.nombre_asentamiento,
    COALESCE(v.siglas_subsistema, cs.siglas, p.codigo_subsistema, 'EMS') AS siglas_subsistema,
    COALESCE(v.nombre_subsistema, cs.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
    cs.ruta_logotipo AS logo_subsistema
FROM planteles_medio_superior p
INNER JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
WHERE p.activo = 1
  AND p.deleted_at IS NULL
  AND v.deleted_at IS NULL
  AND EXISTS (
      SELECT 1
      FROM convocatoria_planteles_participantes cpp
      INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
      WHERE cpp.clave_plantel = p.clave_plantel
        AND cpp.codigo_estado = 'CONF'
        AND c.activo = 1
  )
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_planteles_participantes_postal');
        DB::unprepared(<<<'SQL'
CREATE VIEW vw_planteles_participantes_postal AS
SELECT
    p.clave_plantel,
    p.nombre AS nombre_plantel,
    p.nombre,
    p.codigo_subsistema,
    p.tipo_sostenimiento,
    p.participa_evento,
    p.activo,
    v.municipio,
    v.estado,
    v.localidad,
    v.codigo_postal,
    v.id_asentamiento,
    v.nombre_asentamiento,
    COALESCE(v.siglas_subsistema, cs.siglas, p.codigo_subsistema, 'EMS') AS siglas_subsistema,
    COALESCE(v.nombre_subsistema, cs.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
    cs.ruta_logotipo AS logo_subsistema
FROM planteles_medio_superior p
INNER JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
WHERE p.activo = 1
  AND p.deleted_at IS NULL
  AND v.deleted_at IS NULL
  AND EXISTS (
      SELECT 1
      FROM convocatoria_planteles_participantes cpp
      INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
      WHERE cpp.clave_plantel = p.clave_plantel
        AND cpp.codigo_estado IN ('PROP', 'CONF')
        AND c.activo = 1
  )
SQL);
    }
};
