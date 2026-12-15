<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Depurar vista de planteles validados/confirmados excluyendo fixtures de pruebas y DEMO/Sandbox
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_planteles_participantes_postal AS
            SELECT
                p.clave_plantel AS clave_plantel,
                p.nombre AS nombre_plantel,
                p.nombre AS nombre,
                p.codigo_subsistema AS codigo_subsistema,
                p.tipo_sostenimiento AS tipo_sostenimiento,
                p.participa_evento AS participa_evento,
                p.activo AS activo,
                v.municipio AS municipio,
                v.estado AS estado,
                v.localidad AS localidad,
                v.codigo_postal AS codigo_postal,
                v.id_asentamiento AS id_asentamiento,
                v.nombre_asentamiento AS nombre_asentamiento,
                COALESCE(v.siglas_subsistema, cs.siglas, p.codigo_subsistema, 'Bachillerato') AS siglas_subsistema,
                COALESCE(v.nombre_subsistema, cs.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
                cs.ruta_logotipo AS logo_subsistema,
                pc.ruta_logotipo AS logo_plantel,
                COALESCE(pc.ruta_logotipo, cs.ruta_logotipo) AS ruta_emblema
            FROM planteles_medio_superior p
            JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
            JOIN (
                SELECT DISTINCT cpp.clave_plantel AS clave_plantel
                FROM convocatoria_planteles_participantes cpp
                JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                WHERE cpp.codigo_estado = 'CONF' AND c.activo = 1
            ) act ON act.clave_plantel = p.clave_plantel
            LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
            LEFT JOIN planteles_configuracion pc ON pc.clave_plantel = p.clave_plantel
            WHERE p.activo = 1
              AND p.deleted_at IS NULL
              AND v.deleted_at IS NULL
              AND UPPER(p.clave_plantel) NOT LIKE '18TST%'
              AND UPPER(p.clave_plantel) NOT LIKE '18DEMO%'
              AND UPPER(p.clave_plantel) NOT LIKE 'DEMO%'
              AND UPPER(p.clave_plantel) NOT IN ('18DIT0001A', '18DIT0055K', '18DIT0099Z')
              AND UPPER(p.nombre) NOT LIKE '%PLANTEL ALUMNO%'
              AND UPPER(p.nombre) NOT LIKE '%PLANTEL DIRECTOR%'
              AND UPPER(p.nombre) NOT LIKE '%OTRO PLANTEL%';
        SQL);

        // 2. Crear nuevas versiones historicas (v2) respetando trigger R-PLANTILLA-1 con fondo, encabezado y pie oficiales TecNM
        $ahora = now();
        $versionesV2 = [
            [
                'codigo_plantilla' => 'PLANTILLA-PART-RI2027-V2',
                'nombre_plantilla' => 'Reconocimiento Oficial de Participación Estudiantil (TecNM v2)',
                'codigo_tipo_documento' => 'CONSTANCIA_PARTICIPANTE',
                'codigo_convocatoria' => 'CONV2027',
                'version' => 2,
                'codigo_plantilla_origen' => 'PLANTILLA-PART-RI2027',
                'ruta_encabezado' => 'img/header_logos.png',
                'ruta_fondo' => 'img/background_frame.jpg',
                'ruta_pie_pagina' => 'img/footer.png',
                'color_texto_principal' => '#0d1b33',
                'color_texto_acento' => '#0f766e',
                'fuente_familia' => 'Montserrat, Inter, sans-serif',
                'orientacion' => 'VERTICAL',
                'texto_introductorio' => 'El Tecnológico Nacional de México, a través del Instituto Tecnológico del Norte de Nayarit, otorga el presente:',
                'texto_motivo' => 'Por su comprometida y destacada participación académica en la Olimpiada Regional del Conocimiento Reto Iguana 2027.',
                'texto_legal_acreditacion' => 'Documento oficial expedido con firma autógrafa digital y verificación criptográfica en el Libro Maestro del ITNN.',
                'nombre_firmante_1' => 'Dirección General ITNN',
                'cargo_firmante_1' => 'Director del Instituto Tecnológico del Norte de Nayarit',
                'algoritmo_firma' => 'SHA256withRSA',
                'incluye_codigo_qr' => 1,
                'url_validacion_base' => '/verificar-documento',
                'activo' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'codigo_plantilla' => 'PLANTILLA-PASE-ITNN-V2',
                'nombre_plantilla' => 'Carta Oficial de Aceptación y Pase al ITNN (TecNM v2)',
                'codigo_tipo_documento' => 'PASE_DIRECTO_ITNN',
                'codigo_convocatoria' => 'CONV2027',
                'version' => 2,
                'codigo_plantilla_origen' => 'PLANTILLA-PASE-ITNN',
                'ruta_encabezado' => 'img/header_logos.png',
                'ruta_fondo' => 'img/background_frame.jpg',
                'ruta_pie_pagina' => 'img/footer.png',
                'color_texto_principal' => '#0d1b33',
                'color_texto_acento' => '#0f766e',
                'fuente_familia' => 'Montserrat, Inter, sans-serif',
                'orientacion' => 'VERTICAL',
                'texto_introductorio' => 'El Tecnológico Nacional de México, a través del Instituto Tecnológico del Norte de Nayarit, extiende la presente:',
                'texto_motivo' => 'Por haber completado satisfactoriamente la etapa oficial del certamen Reto Iguana 2027, quedando formalmente acreditado y aceptado.',
                'texto_legal_acreditacion' => 'Acreditación oficial expedida con validación criptográfica, registro en Libro Maestro y verificación institucional TecNM / ITNN.',
                'nombre_firmante_1' => 'Dirección General ITNN',
                'cargo_firmante_1' => 'Director del Instituto Tecnológico del Norte de Nayarit',
                'algoritmo_firma' => 'SHA256withRSA',
                'incluye_codigo_qr' => 1,
                'url_validacion_base' => '/verificar-documento',
                'activo' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ];

        foreach ($versionesV2 as $fila) {
            $existe = DB::table('plantillas_reconocimientos')
                ->where('codigo_plantilla', $fila['codigo_plantilla'])
                ->exists();
            if (! $existe) {
                DB::table('plantillas_reconocimientos')->insert($fila);
            }
        }

        // 3. Vista de ranking de avance de Mision Instinto (Historia) para consulta sin exponer datos sensibles
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_mision_ranking_historia AS
            SELECT
                apr.curp_alumno AS curp_alumno,
                COALESCE(
                    NULLIF(TRIM(paa.alias_jugador), ''),
                    CONCAT('AGENTE-', UPPER(SUBSTRING(SHA2(apr.curp_alumno, 256), 1, 6)))
                ) AS alias_jugador,
                COALESCE(paa.codigo_avatar, 'TEKI_AGENTE') AS codigo_avatar,
                COUNT(DISTINCT CASE WHEN apr.completado = 1 THEN apr.codigo_nivel END) AS etapas_completadas,
                COALESCE(SUM(apr.puntaje_obtenido), 0) AS puntaje_total,
                COALESCE(SUM(apr.tiempo_empleado_segundos), 0) AS tiempo_total_seg,
                MAX(COALESCE(apr.fecha_finalizacion, apr.fecha_inicio)) AS ultima_actividad
            FROM alumno_progreso_ronda apr
            LEFT JOIN perfil_arcade_alias paa ON paa.curp_alumno = apr.curp_alumno
            GROUP BY apr.curp_alumno, paa.alias_jugador, paa.codigo_avatar;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_mision_ranking_historia;');
        DB::table('plantillas_reconocimientos')
            ->whereIn('codigo_plantilla', ['PLANTILLA-PART-RI2027-V2', 'PLANTILLA-PASE-ITNN-V2'])
            ->delete();
    }
};
