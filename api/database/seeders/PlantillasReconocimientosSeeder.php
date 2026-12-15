<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlantillasReconocimientosSeeder extends Seeder
{
    public function run(): void
    {
        $convocatoria = DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->exists()
            ? 'CONV2027'
            : (DB::table('convocatorias')->value('codigo_convocatoria') ?? 'CONV2027');

        $plantillas = [
            [
                'codigo_plantilla' => 'PLANTILLA-DIPLOMA-RI2027',
                'nombre_plantilla' => 'Diploma Oficial de Ganador Reto Iguana 2027',
                'codigo_tipo_documento' => 'DIPLOMA_GANADOR',
                'codigo_convocatoria' => $convocatoria,
                'ruta_encabezado' => 'img/encabezado_documentos_oficiales.png',
                'ruta_fondo' => 'img/fondo_diploma_reto_iguana.png',
                'ruta_pie_pagina' => 'img/pie_documentos_tecnm.png',
                'color_texto_principal' => '#1b396a',
                'color_texto_acento' => '#b45309',
                'fuente_familia' => 'Inter, sans-serif',
                'orientacion' => 'HORIZONTAL',
                'texto_introductorio' => 'El Tecnológico Nacional de México a través del Instituto Tecnológico del Norte de Nayarit y el Comité Académico de la Olimpiada Regional del Conocimiento:',
                'texto_motivo' => 'Por su brillante desempeño intelectual, dedicación y haber obtenido una posición de honor en la Gran Final Presencial.',
                'texto_legal_acreditacion' => 'Documento oficial con validez curricular expedido bajo sello digital SHA-256 y validación pública mediante código QR institucional.',
                'nombre_firmante_1' => 'M.C. Dirección General ITNN',
                'cargo_firmante_1' => 'Director General del ITNN',
                'ruta_sello_o_firma_1' => 'img/firma_director_itnn.png',
                'nombre_firmante_2' => 'Dr. Coordinación Académica',
                'cargo_firmante_2' => 'Presidente del Comité Evaluador Reto Iguana',
                'ruta_sello_o_firma_2' => 'img/firma_presidente_comite.png',
                'algoritmo_firma' => 'SHA256withRSA',
                'incluye_codigo_qr' => true,
                'url_validacion_base' => '/verificar-documento',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'codigo_plantilla' => 'PLANTILLA-PART-RI2027',
                'nombre_plantilla' => 'Constancia Oficial de Participación Estudiantil',
                'codigo_tipo_documento' => 'CONSTANCIA_PARTICIPANTE',
                'codigo_convocatoria' => $convocatoria,
                'ruta_encabezado' => 'img/encabezado_documentos_oficiales.png',
                'ruta_fondo' => 'img/fondo_diploma_reto_iguana.png',
                'ruta_pie_pagina' => 'img/pie_documentos_tecnm.png',
                'color_texto_principal' => '#1b396a',
                'color_texto_acento' => '#059669',
                'fuente_familia' => 'Inter, sans-serif',
                'orientacion' => 'HORIZONTAL',
                'texto_introductorio' => 'El Instituto Tecnológico del Norte de Nayarit y el Comité Organizador de Reto Iguana:',
                'texto_motivo' => 'Por su valiosa y comprometida participación como sustentante en la Olimpiada Regional del Conocimiento.',
                'texto_legal_acreditacion' => 'Certificado de participación estudiantil emitido por la Coordinación de Ciencias Básicas ITNN.',
                'nombre_firmante_1' => 'M.C. Dirección General ITNN',
                'cargo_firmante_1' => 'Director General del ITNN',
                'ruta_sello_o_firma_1' => 'img/firma_director_itnn.png',
                'nombre_firmante_2' => 'Dr. Coordinación Académica',
                'cargo_firmante_2' => 'Presidente del Comité Evaluador Reto Iguana',
                'ruta_sello_o_firma_2' => 'img/firma_presidente_comite.png',
                'algoritmo_firma' => 'SHA256withRSA',
                'incluye_codigo_qr' => true,
                'url_validacion_base' => '/verificar-documento',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'codigo_plantilla' => 'PLANTILLA-ASESOR-RI2027',
                'nombre_plantilla' => 'Reconocimiento a Docente Asesor / Tutor de Área',
                'codigo_tipo_documento' => 'CONSTANCIA_ASESOR',
                'codigo_convocatoria' => $convocatoria,
                'ruta_encabezado' => 'img/encabezado_documentos_oficiales.png',
                'ruta_fondo' => 'img/fondo_diploma_reto_iguana.png',
                'ruta_pie_pagina' => 'img/pie_documentos_tecnm.png',
                'color_texto_principal' => '#1b396a',
                'color_texto_acento' => '#d97706',
                'fuente_familia' => 'Inter, sans-serif',
                'orientacion' => 'HORIZONTAL',
                'texto_introductorio' => 'El Instituto Tecnológico del Norte de Nayarit reconoce y agradece:',
                'texto_motivo' => 'Por su destacada labor pedagógica, liderazgo y acompañamiento como Asesor Académico de la delegación de Educación Media Superior.',
                'texto_legal_acreditacion' => 'Constancia con valor curricular oficial para promoción docente y acreditación de asesoría extracurricular.',
                'nombre_firmante_1' => 'M.C. Dirección General ITNN',
                'cargo_firmante_1' => 'Director General del ITNN',
                'ruta_sello_o_firma_1' => 'img/firma_director_itnn.png',
                'nombre_firmante_2' => 'Dr. Coordinación Académica',
                'cargo_firmante_2' => 'Presidente del Comité Evaluador Reto Iguana',
                'ruta_sello_o_firma_2' => 'img/firma_presidente_comite.png',
                'algoritmo_firma' => 'SHA256withRSA',
                'incluye_codigo_qr' => true,
                'url_validacion_base' => '/verificar-documento',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'codigo_plantilla' => 'PLANTILLA-ESCUELA-RI2027',
                'nombre_plantilla' => 'Reconocimiento Institucional a Escuela Participante',
                'codigo_tipo_documento' => 'RECONOCIMIENTO_PLANTEL',
                'codigo_convocatoria' => $convocatoria,
                'ruta_encabezado' => 'img/encabezado_documentos_oficiales.png',
                'ruta_fondo' => 'img/fondo_diploma_reto_iguana.png',
                'ruta_pie_pagina' => 'img/pie_documentos_tecnm.png',
                'color_texto_principal' => '#1b396a',
                'color_texto_acento' => '#1b396a',
                'fuente_familia' => 'Inter, sans-serif',
                'orientacion' => 'HORIZONTAL',
                'texto_introductorio' => 'El Tecnológico Nacional de México y el Instituto Tecnológico del Norte de Nayarit otorgan el presente:',
                'texto_motivo' => 'Por su valioso impulso al talento científico y tecnológico de su comunidad estudiantil en la Olimpiada Reto Iguana 2027.',
                'texto_legal_acreditacion' => 'Distintivo de vinculación institucional EMS - TecNM / ITNN.',
                'nombre_firmante_1' => 'M.C. Dirección General ITNN',
                'cargo_firmante_1' => 'Director General del ITNN',
                'ruta_sello_o_firma_1' => 'img/firma_director_itnn.png',
                'nombre_firmante_2' => 'Dr. Coordinación Académica',
                'cargo_firmante_2' => 'Presidente del Comité Evaluador Reto Iguana',
                'ruta_sello_o_firma_2' => 'img/firma_presidente_comite.png',
                'algoritmo_firma' => 'SHA256withRSA',
                'incluye_codigo_qr' => true,
                'url_validacion_base' => '/verificar-documento',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($plantillas as $plantilla) {
            DB::table('plantillas_reconocimientos')->updateOrInsert(
                ['codigo_plantilla' => $plantilla['codigo_plantilla']],
                $plantilla
            );
        }
    }
}
