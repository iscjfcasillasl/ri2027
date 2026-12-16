<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-037:
 * 1. Eleva las 7 plantillas oficiales en `doc_plantillas` (Reconocimiento, Carta de Aceptación,
 *    Pase Directo, Constancia Asesor, Diplomas de Plantel/Subsistema/General) al formato oficial
 *    Carta Vertical (Imagen 1) usando los activos reales de `public/img` alojados en
 *    `/storage/plantillas_media/oficiales/`: fondo marco TecNM, encabezado SEP/TecNM, logos ITNN
 *    y Reto Iguana, QR con logo al centro, firma transparente del director, caja de Libro Maestro
 *    y pie de página oficial Margarita Maza / TecNM.
 * 2. Crea `sp_actualizar_imagen_opcion_psicometrica` y asigna imágenes SVG vectoriales a las
 *    preguntas visuales (10) y opciones de respuesta visuales (20) del Test IQ (`IQ_LOGICO`).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. SP CQRS para actualizar imagen en opciones de respuesta psicométricas
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_imagen_opcion_psicometrica');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_actualizar_imagen_opcion_psicometrica(
                IN p_clave_reactivo VARCHAR(25),
                IN p_letra_opcion CHAR(1),
                IN p_ruta_imagen VARCHAR(255)
            )
            BEGIN
                UPDATE opciones_psicometricas
                SET ruta_imagen = NULLIF(TRIM(p_ruta_imagen), '')
                WHERE clave_reactivo_psi = p_clave_reactivo
                  AND letra_opcion = UPPER(TRIM(p_letra_opcion));
            END
        SQL);

        // 2. Construir esquemas oficiales v3.6 (Formato Carta Vertical 215.9 × 279.4 mm, paridad 1:1 con Imagen 1)
        $definiciones = [
            '01JPLT34REC0PART1C1PANT001' => [
                'otorga'    => 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE',
                'titulo'    => 'RECONOCIMIENTO',
                'titulo_pt' => 30,
                'subtitulo' => 'RECONOCIMIENTO OFICIAL DE PARTICIPACIÓN ACADÉMICA',
                'motivo'    => 'Por su comprometida y destacada participación académica representando dignamente a su institución educativa:',
                'marco'     => 'En el marco de la <strong>{{convocatoria.nombre}}</strong>, demostrando excelencia académica, disciplina y talento en los Ejes de Conocimiento Oficiales del certamen.',
            ],
            '01JPLT34CARTAACEPTAC10N007' => [
                'otorga'    => 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT EXTIENDE LA PRESENTE',
                'titulo'    => 'CARTA DE ACEPTACIÓN Y PASE',
                'titulo_pt' => 22,
                'subtitulo' => 'PASE OFICIAL DE PARTICIPACIÓN — FASE 1 VIRTUAL',
                'motivo'    => 'Por haber completado satisfactoriamente la Etapa Inicial de Misión Instinto, quedando formalmente ACEPTADO(A) para presentar las evaluaciones oficiales representando a:',
                'marco'     => 'En el marco de la <strong>{{convocatoria.nombre}}</strong>, con acceso habilitado a la Sala Virtual de Evaluación de los Ejes de Conocimiento Oficiales.',
            ],
            '01JPLT34PASED1RECT01TNN006' => [
                'otorga'    => 'EL TECNOLÓGICO NACIONAL DE MÉXICO A TRAVÉS DEL ITNN EXPIDE EL PRESENTE',
                'titulo'    => 'PASE DIRECTO OFICIAL',
                'titulo_pt' => 25,
                'subtitulo' => 'ACREDITACIÓN DE INGRESO DIRECTO A EDUCACIÓN SUPERIOR TECNOLÓGICA',
                'motivo'    => 'Por su sobresaliente mérito académico acreditado, otorgándole el beneficio institucional de ingreso directo sin examen de admisión al ITNN, representando con honor a:',
                'marco'     => 'Derivado de su destacada participación en la <strong>{{convocatoria.nombre}}</strong>, conforme a la normatividad vigente del Instituto Tecnológico del Norte de Nayarit.',
            ],
            '01JPLT34C0NSTANC1AASES0005' => [
                'otorga'    => 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA LA PRESENTE',
                'titulo'    => 'CONSTANCIA',
                'titulo_pt' => 30,
                'subtitulo' => 'CONSTANCIA CURRICULAR PARA DOCENTE ASESOR Y EVALUADOR STEM',
                'motivo'    => 'Por su invaluable acompañamiento académico, preparación y compromiso docente impulsando el talento estudiantil de su institución educativa:',
                'marco'     => 'En el marco de la <strong>{{convocatoria.nombre}}</strong>, contribuyendo al fortalecimiento de las Ciencias Básicas y la vinculación educativa en la región.',
            ],
            '01JPLT34D1PLGANAD0RPLAN002' => [
                'otorga'    => 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE',
                'titulo'    => 'DIPLOMA DE HONOR',
                'titulo_pt' => 27,
                'subtitulo' => 'DISTINCIÓN OFICIAL · GANADOR POR PLANTEL EMS',
                'motivo'    => 'Por haber obtenido un desempeño sobresaliente como representante ganador de su institución de Educación Media Superior:',
                'marco'     => 'En el marco de la <strong>{{convocatoria.nombre}}</strong>, destacando por su alto dominio en los Ejes de Conocimiento Oficiales del certamen.',
            ],
            '01JPLT34D1PLSUBS1STEMAE003' => [
                'otorga'    => 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE',
                'titulo'    => 'DIPLOMA ESTATAL',
                'titulo_pt' => 27,
                'subtitulo' => 'EXCELENCIA ACADÉMICA POR SUBSISTEMA EDUCATIVO',
                'motivo'    => 'Por haber alcanzado los más altos estándares de desempeño académico dentro de su subsistema educativo, representando con orgullo a:',
                'marco'     => 'En el marco de la <strong>{{convocatoria.nombre}}</strong>, demostrando liderazgo intelectual y excelencia científica.',
            ],
            '01JPLT34GALARD0NGENERAL004' => [
                'otorga'    => 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE',
                'titulo'    => 'MÁXIMO GALARDÓN',
                'titulo_pt' => 26,
                'subtitulo' => 'PREMIO GENERAL DE EXCELENCIA · OLIMPIADA RETO IGUANA',
                'motivo'    => 'Por haber obtenido el más alto mérito académico general del certamen, poniendo en alto el nombre de su institución educativa:',
                'marco'     => 'En el marco de la <strong>{{convocatoria.nombre}}</strong>, acreditando excelencia sobresaliente en la evaluación colegiada del ITNN.',
            ],
        ];

        foreach ($definiciones as $idPlantilla => $cfg) {
            if (! DB::table('doc_plantillas')->where('id', $idPlantilla)->exists()) {
                continue;
            }

            $schema = $this->construirEsquemaOficialCarta($idPlantilla, $cfg);

            DB::table('doc_plantillas')
                ->where('id', $idPlantilla)
                ->update([
                    'papel_codigo'     => 'CARTA',
                    'orientacion'      => 'V',
                    'color_fondo'      => '#FFFFFF',
                    'borde_decorativo' => 0,
                    'schema_json'      => json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at'       => now(),
                ]);
        }

        // 3. Vincular 10 diagramas visuales SVG a preguntas del Test IQ (vía SP)
        $imagenesPreguntasIq = [
            ['IQ_002', 'images/tests/iq/iq002_analogia_2d_3d.svg',        'Analogía visual 2D a 3D: círculo a esfera como cuadrado a figura incógnita'],
            ['IQ_003', 'images/tests/iq/iq003_venn_silogismo.svg',       'Diagrama de Venn de conjuntos A dentro de B e intersección con C'],
            ['IQ_004', 'images/tests/iq/iq004_rotacion_matriz.svg',      'Secuencia visual de rotación horaria de 90 grados con flechas'],
            ['IQ_006', 'images/tests/iq/iq006_reloj_adelanto.svg',       'Esquema de reloj sincronizado al mediodía con adelanto de 3 minutos cada 2 horas'],
            ['IQ_007', 'images/tests/iq/iq007_analogia_poligonos.svg',   'Analogía geométrica de polígonos: triángulo a hexágono como cuadrado a incógnita'],
            ['IQ_009', 'images/tests/iq/iq009_cuadrados_visuales.svg',   'Progresión geométrica visual de áreas cuadradas 1, 4, 9, 16, 25, 36'],
            ['IQ_011', 'images/tests/iq/iq011_tren_puente.svg',          'Diagrama de tren de 200 metros cruzando puente de 400 metros a 20 m/s'],
            ['IQ_014', 'images/tests/iq/iq014_diagonales_cuadrilatero.svg', 'Comparación de diagonales entre cuadrilátero regular y figura X irregular'],
            ['IQ_017', 'images/tests/iq/iq017_engranajes_3.svg',         'Tren de 3 ruedas dentadas engranadas en línea'],
            ['IQ_018', 'images/tests/iq/iq018_triadas_nodos.svg',        'Tríadas numéricas conectadas en nodos triangulares'],
        ];

        foreach ($imagenesPreguntasIq as [$clave, $ruta, $alt]) {
            DB::statement('CALL sp_actualizar_imagen_reactivo_psicometrico(?, ?, ?)', [$clave, $ruta, $alt]);
        }

        // 4. Vincular 20 imágenes SVG visuales a las opciones de respuesta de preguntas gráficas del Test IQ (vía SP)
        $imagenesOpcionesIq = [
            ['IQ_002', 'A', 'images/tests/iq/iq002_op_a_prisma.svg'],
            ['IQ_002', 'B', 'images/tests/iq/iq002_op_b_piramide.svg'],
            ['IQ_002', 'C', 'images/tests/iq/iq002_op_c_cubo.svg'],
            ['IQ_002', 'D', 'images/tests/iq/iq002_op_d_rectangulo.svg'],

            ['IQ_004', 'A', 'images/tests/iq/iq004_op_a_izq.svg'],
            ['IQ_004', 'B', 'images/tests/iq/iq004_op_b_arr.svg'],
            ['IQ_004', 'C', 'images/tests/iq/iq004_op_c_diag_ne.svg'],
            ['IQ_004', 'D', 'images/tests/iq/iq004_op_d_diag_se.svg'],

            ['IQ_006', 'A', 'images/tests/iq/iq006_op_a_809.svg'],
            ['IQ_006', 'B', 'images/tests/iq/iq006_op_b_812.svg'],
            ['IQ_006', 'C', 'images/tests/iq/iq006_op_c_815.svg'],
            ['IQ_006', 'D', 'images/tests/iq/iq006_op_d_806.svg'],

            ['IQ_007', 'A', 'images/tests/iq/iq007_op_a_octagono.svg'],
            ['IQ_007', 'B', 'images/tests/iq/iq007_op_b_pentagono.svg'],
            ['IQ_007', 'C', 'images/tests/iq/iq007_op_c_decagono.svg'],
            ['IQ_007', 'D', 'images/tests/iq/iq007_op_d_circulo.svg'],

            ['IQ_017', 'A', 'images/tests/iq/iq017_op_a_horario.svg'],
            ['IQ_017', 'B', 'images/tests/iq/iq017_op_b_antihorario.svg'],
            ['IQ_017', 'C', 'images/tests/iq/iq017_op_c_fija.svg'],
            ['IQ_017', 'D', 'images/tests/iq/iq017_op_d_variable.svg'],
        ];

        foreach ($imagenesOpcionesIq as [$clave, $letra, $ruta]) {
            DB::statement('CALL sp_actualizar_imagen_opcion_psicometrica(?, ?, ?)', [$clave, $letra, $ruta]);
        }
    }

    /**
     * Construye el esquema v3.6 fiel 1:1 al formato oficial Carta Vertical (Imagen 1).
     *
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private function construirEsquemaOficialCarta(string $idPlantilla, array $cfg): array
    {
        $suf = substr(strtolower($idPlantilla), -4);

        return [
            'version'     => '3.6',
            'total_pages' => 1,
            'page_config' => [
                'background_image'   => '/storage/plantillas_media/oficiales/fondo_marco_tecnm.jpg',
                'background_fit'     => 'fill',
                'background_opacity' => 0.94,
                'header_height_mm'   => 0,
                'footer_height_mm'   => 0,
                'watermark_text'     => '',
                'watermark_opacity'  => 0.06,
            ],
            'elements' => [
                [
                    'id' => "img_sep_tecnm_{$suf}",
                    'type' => 'image',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Encabezado SEP · TecNM',
                    'src' => '/storage/plantillas_media/oficiales/encabezado_sep_tecnm.png',
                    'fit' => 'contain',
                    'x' => 16, 'y' => 16, 'w' => 74, 'h' => 12.5,
                    'x_mm' => 16, 'y_mm' => 16, 'w_mm' => 74, 'h_mm' => 12.5,
                    'z_index' => 5,
                ],
                [
                    'id' => "logo_itnn_{$suf}",
                    'type' => 'logo',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Logotipo ITNN',
                    'logoCode' => 'LOGO_ITNN',
                    'src' => '/storage/plantillas_media/oficiales/logo_itnn_circular.png',
                    'fit' => 'contain',
                    'x' => 164, 'y' => 14.5, 'w' => 15.5, 'h' => 15.5,
                    'x_mm' => 164, 'y_mm' => 14.5, 'w_mm' => 15.5, 'h_mm' => 15.5,
                    'z_index' => 6,
                ],
                [
                    'id' => "logo_evento_{$suf}",
                    'type' => 'logo',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Logotipo Reto Iguana',
                    'logoCode' => 'LOGO_EVENTO',
                    'src' => '/storage/plantillas_media/oficiales/logo_reto_iguana_oficial.png',
                    'fit' => 'contain',
                    'x' => 182, 'y' => 14, 'w' => 17, 'h' => 16.5,
                    'x_mm' => 182, 'y_mm' => 14, 'w_mm' => 17, 'h_mm' => 16.5,
                    'z_index' => 6,
                ],
                [
                    'id' => "txt_tecnm_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Tecnológico Nacional de México',
                    'text' => 'TECNOLÓGICO NACIONAL DE MÉXICO',
                    'x' => 18, 'y' => 33, 'w' => 179.9, 'h' => 5,
                    'x_mm' => 18, 'y_mm' => 33, 'w_mm' => 179.9, 'h_mm' => 5,
                    'z_index' => 7,
                    'style' => ['align' => 'center', 'fontSize' => 8.5, 'fontWeight' => '800', 'color' => '#475569', 'letterSpacing' => 2.0, 'textTransform' => 'uppercase'],
                ],
                [
                    'id' => "txt_itnn_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Instituto Sede',
                    'text' => '{{institucion.nombre_oficial}}',
                    'x' => 18, 'y' => 38.5, 'w' => 179.9, 'h' => 6.5,
                    'x_mm' => 18, 'y_mm' => 38.5, 'w_mm' => 179.9, 'h_mm' => 6.5,
                    'z_index' => 7,
                    'style' => ['align' => 'center', 'fontSize' => 11.5, 'fontWeight' => '900', 'color' => '#0D1B33', 'letterSpacing' => 1.6, 'textTransform' => 'uppercase'],
                ],
                [
                    'id' => "txt_sede_conv_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Sede y Convocatoria',
                    'text' => 'SEDE OFICIAL RUIZ, NAYARIT · {{convocatoria.nombre}}',
                    'x' => 14, 'y' => 45.5, 'w' => 187.9, 'h' => 5,
                    'x_mm' => 14, 'y_mm' => 45.5, 'w_mm' => 187.9, 'h_mm' => 5,
                    'z_index' => 7,
                    'style' => ['align' => 'center', 'fontSize' => 7.6, 'fontWeight' => '700', 'color' => '#0F766E', 'letterSpacing' => 1.0, 'textTransform' => 'uppercase'],
                ],
                [
                    'id' => "txt_otorga_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Leyenda de Otorgamiento',
                    'text' => (string) $cfg['otorga'],
                    'x' => 16, 'y' => 56, 'w' => 183.9, 'h' => 5.5,
                    'x_mm' => 16, 'y_mm' => 56, 'w_mm' => 183.9, 'h_mm' => 5.5,
                    'z_index' => 8,
                    'style' => ['align' => 'center', 'fontSize' => 8.8, 'fontWeight' => '700', 'color' => '#8C6D3F', 'letterSpacing' => 1.8, 'textTransform' => 'uppercase'],
                ],
                [
                    'id' => "txt_titulo_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Título Principal',
                    'text' => (string) $cfg['titulo'],
                    'x' => 12, 'y' => 64, 'w' => 191.9, 'h' => 14,
                    'x_mm' => 12, 'y_mm' => 64, 'w_mm' => 191.9, 'h_mm' => 14,
                    'z_index' => 8,
                    'style' => ['align' => 'center', 'fontSize' => (float) $cfg['titulo_pt'], 'fontWeight' => '900', 'color' => '#0D1B33', 'letterSpacing' => 3.0, 'textTransform' => 'uppercase', 'lineHeight' => 1.08],
                ],
                [
                    'id' => "txt_subtitulo_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Subtítulo Oficial',
                    'text' => (string) $cfg['subtitulo'],
                    'x' => 16, 'y' => 79, 'w' => 183.9, 'h' => 5.5,
                    'x_mm' => 16, 'y_mm' => 79, 'w_mm' => 183.9, 'h_mm' => 5.5,
                    'z_index' => 8,
                    'style' => ['align' => 'center', 'fontSize' => 8.8, 'fontWeight' => '700', 'color' => '#0F766E', 'letterSpacing' => 1.5, 'textTransform' => 'uppercase'],
                ],
                [
                    'id' => "txt_prefijo_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Prefijo de Participante',
                    'text' => '{{destinatario.prefijo_genero}}',
                    'x' => 20, 'y' => 88.5, 'w' => 175.9, 'h' => 6,
                    'x_mm' => 20, 'y_mm' => 88.5, 'w_mm' => 175.9, 'h_mm' => 6,
                    'z_index' => 8,
                    'style' => ['align' => 'center', 'fontSize' => 10.8, 'italic' => true, 'fontFamily' => 'Georgia, DejaVu Serif, serif', 'color' => '#475569'],
                ],
                [
                    'id' => "txt_nombre_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Nombre del Participante',
                    'text' => '{{destinatario.nombre_completo}}',
                    'x' => 14, 'y' => 97.5, 'w' => 187.9, 'h' => 11.5,
                    'x_mm' => 14, 'y_mm' => 97.5, 'w_mm' => 187.9, 'h_mm' => 11.5,
                    'z_index' => 9,
                    'style' => ['align' => 'center', 'fontSize' => 19.5, 'fontWeight' => '900', 'fontFamily' => 'Georgia, DejaVu Serif, serif', 'color' => '#0D1B33', 'letterSpacing' => 0.8, 'textTransform' => 'uppercase', 'lineHeight' => 1.15],
                ],
                [
                    'id' => "txt_curp_folio_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'CURP y Folio de Participante',
                    'html' => 'CURP: {{destinatario.curp}} · Folio de Participante: <strong>{{registro.folio_participante}}</strong>',
                    'x' => 16, 'y' => 109.5, 'w' => 183.9, 'h' => 5.5,
                    'x_mm' => 16, 'y_mm' => 109.5, 'w_mm' => 183.9, 'h_mm' => 5.5,
                    'z_index' => 9,
                    'style' => ['align' => 'center', 'fontSize' => 8.2, 'fontFamily' => 'DejaVu Sans Mono, Courier, monospace', 'color' => '#475569'],
                ],
                [
                    'id' => "txt_motivo_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Motivo de Distinción',
                    'text' => (string) $cfg['motivo'],
                    'x' => 24, 'y' => 120.5, 'w' => 167.9, 'h' => 11,
                    'x_mm' => 24, 'y_mm' => 120.5, 'w_mm' => 167.9, 'h_mm' => 11,
                    'z_index' => 9,
                    'style' => ['align' => 'center', 'fontSize' => 9.8, 'color' => '#334155', 'lineHeight' => 1.45],
                ],
                [
                    'id' => "txt_plantel_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Plantel de Procedencia',
                    'text' => '{{plantel.nombre_oficial}}',
                    'x' => 16, 'y' => 135.5, 'w' => 183.9, 'h' => 8,
                    'x_mm' => 16, 'y_mm' => 135.5, 'w_mm' => 183.9, 'h_mm' => 8,
                    'z_index' => 9,
                    'style' => ['align' => 'center', 'fontSize' => 11.0, 'fontWeight' => '900', 'color' => '#0D1B33', 'textTransform' => 'uppercase', 'lineHeight' => 1.25],
                ],
                [
                    'id' => "txt_plantel_meta_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'CCT, Subsistema y Municipio',
                    'html' => 'CCT: <strong>{{plantel.cct}}</strong> · {{plantel.subsistema}} · {{plantel.municipio}}, Nayarit',
                    'x' => 16, 'y' => 144, 'w' => 183.9, 'h' => 6,
                    'x_mm' => 16, 'y_mm' => 144, 'w_mm' => 183.9, 'h_mm' => 6,
                    'z_index' => 9,
                    'style' => ['align' => 'center', 'fontSize' => 8.4, 'color' => '#475569'],
                ],
                [
                    'id' => "txt_marco_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Marco del Certamen',
                    'html' => (string) $cfg['marco'],
                    'x' => 24, 'y' => 154, 'w' => 167.9, 'h' => 12,
                    'x_mm' => 24, 'y_mm' => 154, 'w_mm' => 167.9, 'h_mm' => 12,
                    'z_index' => 9,
                    'style' => ['align' => 'center', 'fontSize' => 9.6, 'color' => '#334155', 'lineHeight' => 1.45],
                ],
                [
                    'id' => "txt_fecha_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Lugar y Fecha de Expedición',
                    'text' => '{{documento.lugar_y_fecha}}',
                    'x' => 24, 'y' => 170, 'w' => 167.9, 'h' => 5.5,
                    'x_mm' => 24, 'y_mm' => 170, 'w_mm' => 167.9, 'h_mm' => 5.5,
                    'z_index' => 9,
                    'style' => ['align' => 'center', 'fontSize' => 8.8, 'fontWeight' => '700', 'color' => '#475569'],
                ],
                [
                    'id' => "qr_oficial_{$suf}",
                    'type' => 'qr_block',
                    'section' => 'Firmas',
                    'page' => 1,
                    'name' => 'Código QR con Logo ITNN',
                    'caption' => 'VALIDACIÓN PÚBLICA QR',
                    'showUrl' => false,
                    'x' => 17, 'y' => 185, 'w' => 25, 'h' => 31,
                    'x_mm' => 17, 'y_mm' => 185, 'w_mm' => 25, 'h_mm' => 31,
                    'z_index' => 11,
                ],
                [
                    'id' => "firma_director_{$suf}",
                    'type' => 'signature_block',
                    'section' => 'Firmas',
                    'page' => 1,
                    'name' => 'Firma Dirección General ITNN',
                    'signerName' => '{{institucion.director_nombre}}',
                    'signerRole' => '{{institucion.director_cargo}}',
                    'signerSubtitle' => 'Tecnológico Nacional de México · Campus Norte de Nayarit',
                    'firma_src' => '/storage/plantillas_media/oficiales/firma_director_itnn.png',
                    'x' => 62, 'y' => 183, 'w' => 92, 'h' => 34,
                    'x_mm' => 62, 'y_mm' => 183, 'w_mm' => 92, 'h_mm' => 34,
                    'z_index' => 11,
                ],
                [
                    'id' => "txt_sello_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Firmas',
                    'page' => 1,
                    'name' => 'Certificación Digital ITNN',
                    'html' => '<strong>Certificación Digital ITNN</strong><br>Sello: {{registro.sello_corto}}<br>Fase: {{registro.fase}}',
                    'x' => 155, 'y' => 196, 'w' => 44, 'h' => 20,
                    'x_mm' => 155, 'y_mm' => 196, 'w_mm' => 44, 'h_mm' => 20,
                    'z_index' => 11,
                    'style' => ['align' => 'right', 'fontSize' => 6.7, 'fontFamily' => 'DejaVu Sans Mono, Courier, monospace', 'color' => '#475569', 'lineHeight' => 1.4],
                ],
                [
                    'id' => "box_libro_bg_{$suf}",
                    'type' => 'shape_block',
                    'section' => 'Pie',
                    'page' => 1,
                    'name' => 'Fondo Caja Libro Maestro',
                    'fill' => '#F8FAFC',
                    'boxBorderStyle' => 'thin',
                    'boxBorderColor' => '#CBD5E1',
                    'borderRadiusMm' => 2,
                    'x' => 16, 'y' => 223, 'w' => 183.9, 'h' => 22,
                    'x_mm' => 16, 'y_mm' => 223, 'w_mm' => 183.9, 'h_mm' => 22,
                    'z_index' => 9,
                ],
                [
                    'id' => "tbl_libro_{$suf}",
                    'type' => 'table_block',
                    'section' => 'Pie',
                    'page' => 1,
                    'name' => 'Datos de Registro Libro Maestro',
                    'border_mode' => 'none',
                    'border_style' => 'none',
                    'cell_padding_mm' => 1.2,
                    'x' => 18.5, 'y' => 224.5, 'w' => 178.9, 'h' => 11,
                    'x_mm' => 18.5, 'y_mm' => 224.5, 'w_mm' => 178.9, 'h_mm' => 11,
                    'z_index' => 10,
                    'rows' => [
                        [
                            'cells' => [
                                ['type' => 'rich_text', 'html' => '<span style="font-size:6pt;color:#64748B;font-weight:700;">LIBRO MAESTRO</span><br><strong style="font-size:7pt;color:#0D1B33;">Libro {{registro.libro}} · Hoja {{registro.hoja}} · Reg. {{registro.numero_registro}}</strong>'],
                                ['type' => 'rich_text', 'html' => '<span style="font-size:6pt;color:#64748B;font-weight:700;">FOLIO DEL DOCUMENTO</span><br><strong style="font-size:7pt;color:#0F766E;font-family:monospace;">{{registro.folio_principal}}</strong>'],
                                ['type' => 'rich_text', 'html' => '<span style="font-size:6pt;color:#64748B;font-weight:700;">FOLIO DE PARTICIPANTE</span><br><strong style="font-size:7pt;color:#0D1B33;font-family:monospace;">{{registro.folio_participante}}</strong>'],
                                ['type' => 'rich_text', 'html' => '<span style="font-size:6pt;color:#64748B;font-weight:700;">FECHA · TITULAR</span><br><strong style="font-size:7pt;color:#1E293B;">{{registro.fecha_emision}} · {{destinatario.tipo}}</strong>'],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => "txt_verif_url_{$suf}",
                    'type' => 'text_block',
                    'section' => 'Pie',
                    'page' => 1,
                    'name' => 'URL Verificación Oficial',
                    'html' => 'Verificación oficial: <span style="color:#0F766E;text-decoration:underline;">{{registro.url_verificacion_qr}}</span>',
                    'x' => 18.5, 'y' => 237.5, 'w' => 178.9, 'h' => 6,
                    'x_mm' => 18.5, 'y_mm' => 237.5, 'w_mm' => 178.9, 'h_mm' => 6,
                    'z_index' => 10,
                    'style' => ['align' => 'left', 'fontSize' => 6.2, 'fontFamily' => 'DejaVu Sans Mono, Courier, monospace', 'color' => '#475569'],
                ],
                [
                    'id' => "img_pie_tecnm_{$suf}",
                    'type' => 'image',
                    'section' => 'Pie',
                    'page' => 1,
                    'name' => 'Pie Institucional TecNM 2026',
                    'src' => '/storage/plantillas_media/oficiales/pie_margarita_maza_tecnm.png',
                    'fit' => 'contain',
                    'x' => 18, 'y' => 248.5, 'w' => 179.9, 'h' => 13,
                    'x_mm' => 18, 'y_mm' => 248.5, 'w_mm' => 179.9, 'h_mm' => 13,
                    'z_index' => 8,
                ],
            ],
        ];
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_imagen_opcion_psicometrica');
    }
};
