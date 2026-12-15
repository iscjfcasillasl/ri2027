<?php

declare(strict_types=1);

use App\Domains\Reconocimientos\Services\DrmPasswordService;
use App\Services\CacheInstitucionalService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-162 · Campos oficiales de Oficio, Dirección de Validación QR, Paginación Multi-Página,
 * plantilla Kárdex Integral homologada como Oficio Institucional ("A quien corresponda") y
 * plantilla base oficial para Publicaciones y Avisos.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->sembrarCamposOficioQrYPaginacion();
        $this->actualizarPlantillaKardexOficioOficial();
        $this->sembrarPlantillaPublicacionOficial();
        $this->invalidarCaches();
    }

    public function down(): void
    {
        DB::statement("DELETE FROM cat_campos_dinamicos WHERE codigo IN (
            'REGISTRO_URL_QR','DOC_NUMERO_OFICIO','DOC_ASUNTO','DOC_ACUSE',
            'DOC_LUGAR_FECHA','DOC_PAGINA_ACTUAL','DOC_TOTAL_PAGINAS',
            'DOC_PAGINACION_LARGA','DOC_PAGINACION_CORTA'
        )");
        $this->invalidarCaches();
    }

    private function sembrarCamposOficioQrYPaginacion(): void
    {
        $campos = [
            ['REGISTRO_URL_QR', 'LIBRO_MAESTRO', 'Dirección de Validación QR', '{{registro.url_verificacion_qr}}', 'doc_emisiones_reconocimientos', 'url_verificacion_qr', 'https://retoiguana.itnn.edu.mx/verificar-documento/KDX-01A4', 12],
            ['DOC_PAGINA_ACTUAL', 'LIBRO_MAESTRO', 'Página Actual', '{{documento.pagina_actual}}', 'doc_plantillas', 'pagina_actual', '1', 13],
            ['DOC_TOTAL_PAGINAS', 'LIBRO_MAESTRO', 'Total de Páginas', '{{documento.total_paginas}}', 'doc_plantillas', 'total_paginas', '1', 14],
            ['DOC_PAGINACION_LARGA', 'LIBRO_MAESTRO', 'Paginación (Página 1 de 1)', '{{documento.paginacion_texto}}', 'doc_plantillas', 'paginacion_texto', 'Página 1 de 1', 15],
            ['DOC_PAGINACION_CORTA', 'LIBRO_MAESTRO', 'Paginación Corta (1 / 1)', '{{documento.paginacion_corta}}', 'doc_plantillas', 'paginacion_corta', '1 / 1', 16],
            ['DOC_NUMERO_OFICIO', 'CERTAMEN', 'Número de Oficio / Folio', '{{documento.numero_oficio}}', 'doc_emisiones_reconocimientos', 'numero_oficio', 'ITNN/SUB-ACAD/RI-2027/0042', 12],
            ['DOC_ASUNTO', 'CERTAMEN', 'Asunto del Oficio', '{{documento.asunto}}', 'doc_plantillas', 'asunto', 'Kárdex Integral de Resultados y Perfil Vocacional — Reto Iguana 2027', 13],
            ['DOC_ACUSE', 'CERTAMEN', 'Acuse (A quien corresponda)', '{{documento.acuse_destinatario}}', 'doc_plantillas', 'acuse_destinatario', 'A QUIEN CORRESPONDA:', 14],
            ['DOC_LUGAR_FECHA', 'INSTITUCION', 'Lugar y Fecha de Emisión', '{{documento.lugar_y_fecha}}', 'perfil_institucional_itnn', 'lugar_y_fecha', 'Ruiz, Nayarit, a 15 de junio de 2027', 12],
        ];

        foreach ($campos as $c) {
            DB::statement("
                INSERT INTO cat_campos_dinamicos
                    (codigo, categoria_codigo, etiqueta_visible, placeholder_token, tabla_origen, columna_origen, valor_ejemplo_sandbox, orden, activo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE
                    etiqueta_visible = VALUES(etiqueta_visible),
                    valor_ejemplo_sandbox = VALUES(valor_ejemplo_sandbox),
                    activo = 1
            ", $c);
        }
    }

    private function actualizarPlantillaKardexOficioOficial(): void
    {
        $schemaKardex = [
            'version' => '3.6',
            'categoria_ui' => 'Kárdex y Resultados',
            'total_pages' => 1,
            'elements' => [
                [
                    'id' => 'kdx_logo_tecnm',
                    'type' => 'logo',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Logo TecNM',
                    'logoCode' => 'LOGO_TECNM',
                    'src' => '/images/logos/logo_tecnm.png',
                    'x' => 14, 'y' => 10, 'w' => 34, 'h' => 14,
                    'fit' => 'contain',
                ],
                [
                    'id' => 'kdx_hdr',
                    'type' => 'text',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Membrete Institucional',
                    'x' => 52, 'y' => 11, 'w' => 112, 'h' => 14,
                    'text' => 'INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT — RETO IGUANA',
                    'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 10.5, 'color' => '#11244D', 'bold' => true, 'align' => 'center'],
                ],
                [
                    'id' => 'kdx_logo_itnn',
                    'type' => 'logo',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Logo Oficial ITNN',
                    'logoCode' => 'LOGO_PRINCIPAL',
                    'src' => '/images/logos/logo_itnn.png',
                    'x' => 168, 'y' => 10, 'w' => 34, 'h' => 14,
                    'fit' => 'contain',
                ],
                [
                    'id' => 'kdx_line',
                    'type' => 'line',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Línea Dorada Institucional',
                    'x' => 14, 'y' => 26, 'w' => 188, 'h' => 2,
                    'color' => '#FACC15',
                ],
                [
                    'id' => 'kdx_oficio_meta',
                    'type' => 'text',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Datos de Oficio (Lugar, Fecha, Folio y Asunto)',
                    'x' => 86, 'y' => 30, 'w' => 116, 'h' => 22,
                    'text' => "{{documento.lugar_y_fecha}}\nOficio / Folio No.: {{documento.numero_oficio}}\nAsunto: {{documento.asunto}}\nEvento: {{certamen.nombre}}",
                    'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 8.5, 'color' => '#334155', 'bold' => false, 'align' => 'right', 'lineHeight' => 1.35],
                ],
                [
                    'id' => 'kdx_acuse',
                    'type' => 'text',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Acuse A Quien Corresponda',
                    'x' => 14, 'y' => 54, 'w' => 100, 'h' => 8,
                    'text' => '{{documento.acuse_destinatario}}',
                    'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 10, 'color' => '#11244D', 'bold' => true, 'align' => 'left'],
                ],
                [
                    'id' => 'kdx_cuerpo_oficio',
                    'type' => 'text',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Párrafo Oficial de Expedición',
                    'x' => 14, 'y' => 63, 'w' => 188, 'h' => 20,
                    'text' => 'Por medio del presente oficio, el Instituto Tecnológico del Norte de Nayarit hace constar los resultados académicos y el perfil orientativo de intereses obtenidos por {{destinatario.nombre_completo}} (CURP: {{destinatario.curp}}), estudiante del plantel {{plantel.nombre_oficial}}, durante su participación oficial en {{certamen.nombre}}:',
                    'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 9, 'color' => '#1E293B', 'bold' => false, 'align' => 'justify', 'lineHeight' => 1.35],
                ],
                [
                    'id' => 'kdx_grid',
                    'type' => 'data_grid',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Tabla de Resultados por Eje',
                    'x' => 14, 'y' => 86, 'w' => 188, 'h' => 62,
                    'source_code' => 'RESULTADOS_EJE',
                    'title' => '1. Desglose de Resultados por Eje Temático',
                    'borderStyle' => 'horizontal',
                    'zebra' => true,
                    'headerBg' => '#11244D',
                    'headerColor' => '#FFFFFF',
                    'columns' => [
                        ['key' => 'eje', 'label' => 'Eje Temático', 'visible' => true, 'align' => 'left'],
                        ['key' => 'aciertos', 'label' => 'Aciertos', 'visible' => true, 'align' => 'center'],
                        ['key' => 'puntaje', 'label' => 'Puntaje', 'visible' => true, 'align' => 'center'],
                        ['key' => 'porcentaje', 'label' => 'Porcentaje', 'visible' => true, 'align' => 'center'],
                        ['key' => 'nivel', 'label' => 'Nivel de Desempeño', 'visible' => true, 'align' => 'left'],
                    ],
                ],
                [
                    'id' => 'kdx_chart',
                    'type' => 'chart_block',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Gráfica de Perfil Vocacional',
                    'x' => 14, 'y' => 152, 'w' => 188, 'h' => 68,
                    'chart_type' => 'BARRAS_H',
                    'source_code' => 'PERFIL_RIASEC',
                    'title' => '2. Perfil Orientativo de Áreas de Interés Vocacional',
                    'primaryColor' => '#0F766E',
                    'accentColor' => '#11244D',
                ],
                [
                    'id' => 'kdx_firma',
                    'type' => 'signature',
                    'section' => 'Pie de página',
                    'page' => 1,
                    'name' => 'Firma de Dirección ITNN',
                    'x' => 14, 'y' => 224, 'w' => 82, 'h' => 28,
                    'signerName' => 'Dirección General del ITNN',
                    'signerRole' => 'Instituto Tecnológico del Norte de Nayarit',
                ],
                [
                    'id' => 'kdx_qr',
                    'type' => 'qr',
                    'section' => 'Pie de página',
                    'page' => 1,
                    'name' => 'Código QR de Validación Oficial',
                    'x' => 170, 'y' => 224, 'w' => 30, 'h' => 30,
                    'showLogo' => true,
                    'showUrl' => false,
                ],
                [
                    'id' => 'kdx_url_qr',
                    'type' => 'field',
                    'section' => 'Pie de página',
                    'page' => 1,
                    'name' => 'Dirección de Validación QR',
                    'x' => 14, 'y' => 255, 'w' => 154, 'h' => 8,
                    'labelText' => 'VERIFICAR EN:', 'showLabel' => true, 'labelBold' => true, 'labelColor' => '#0F766E', 'layout' => 'inline',
                    'token' => 'registro.url_verificacion_qr',
                    'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 7.5, 'color' => '#334155', 'bold' => false, 'align' => 'left'],
                ],
                [
                    'id' => 'kdx_folio',
                    'type' => 'field',
                    'section' => 'Pie de página',
                    'page' => 1,
                    'name' => 'Folio de Registro',
                    'x' => 14, 'y' => 263, 'w' => 136, 'h' => 8,
                    'labelText' => 'FOLIO OFICIAL:', 'showLabel' => true, 'labelBold' => true, 'labelColor' => '#11244D', 'layout' => 'inline',
                    'token' => 'registro.folio_principal',
                    'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 7.5, 'color' => '#475569', 'bold' => false, 'align' => 'left'],
                ],
                [
                    'id' => 'kdx_paginacion',
                    'type' => 'pagination',
                    'section' => 'Pie de página',
                    'page' => 1,
                    'name' => 'Paginación del Documento',
                    'format' => 'long',
                    'x' => 154, 'y' => 263, 'w' => 48, 'h' => 8,
                    'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 8, 'color' => '#475569', 'bold' => true, 'align' => 'right'],
                ],
            ],
        ];

        DB::table('doc_plantillas')
            ->where('id', '01JPLT59KARDEX1NTEGRAL0001')
            ->update([
                'schema_json' => json_encode($schemaKardex, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
    }

    private function sembrarPlantillaPublicacionOficial(): void
    {
        DB::statement("
            INSERT INTO cat_tipos_documento_expedido
                (codigo_tipo_documento, prefijo_folio, nombre, descripcion, destinatario_tipo, requiere_aprobacion_sub_acad, requiere_libro, regimen_foliacion, activo, created_at, updated_at)
            VALUES
                ('AVISO_PUBLICACION', 'PUB', 'Comunicado y Publicación Oficial', 'Plantilla oficial para comunicados en página principal, perfil de estudiante y planteles EMS.', 'PLANTEL', 0, 0, 'LIBRO_MAESTRO_HEX', 1, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                activo = 1,
                updated_at = NOW()
        ");

        $ulid = '01JPLT62PUBL1CAC10N0F1C001';
        if (DB::table('doc_plantillas')->where('id', $ulid)->exists()) {
            return;
        }

        $codigoConv = (string) (DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->value('codigo_convocatoria')
            ?? DB::table('convocatorias')->orderByDesc('anio')->value('codigo_convocatoria')
            ?? '');
        $anioConv = (int) (DB::table('convocatorias')->where('codigo_convocatoria', $codigoConv)->value('anio') ?? 2027);
        $curpAdmin = DB::table('personas')->whereIn('curp', ['ITNN000101HNNSAD00', 'ADMI010101HNNSXX01'])->value('curp');
        $drmService = app(DrmPasswordService::class);
        $cred = $drmService->generarCredenciales("PLT-ITNN-{$anioConv}-PUB-001");

        $schemaPub = [
            'version' => '3.6',
            'categoria_ui' => 'Publicaciones y Avisos',
            'total_pages' => 1,
            'elements' => [
                [
                    'id' => 'pub_band',
                    'type' => 'shape',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Franja Encabezado Institucional',
                    'x' => 0, 'y' => 0, 'w' => 210, 'h' => 26,
                    'fill' => '#11244D',
                ],
                [
                    'id' => 'pub_logo_tecnm',
                    'type' => 'logo',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Logo TecNM',
                    'logoCode' => 'LOGO_TECNM',
                    'src' => '/images/logos/logo_tecnm.png',
                    'x' => 12, 'y' => 6, 'w' => 34, 'h' => 14,
                    'fit' => 'contain',
                ],
                [
                    'id' => 'pub_logo_ri',
                    'type' => 'logo',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Logo Reto Iguana',
                    'logoCode' => 'LOGO_RETO_IGUANA',
                    'src' => '/images/logos/logo-reto-iguana.png',
                    'x' => 164, 'y' => 5, 'w' => 34, 'h' => 16,
                    'fit' => 'contain',
                ],
                [
                    'id' => 'pub_tag',
                    'type' => 'text',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Etiqueta de Aviso',
                    'x' => 16, 'y' => 34, 'w' => 62, 'h' => 9,
                    'bgColor' => '#FACC15',
                    'text' => 'COMUNICADO OFICIAL',
                    'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 9, 'color' => '#11244D', 'bold' => true, 'align' => 'center'],
                ],
                [
                    'id' => 'pub_title',
                    'type' => 'text',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Título de la Publicación',
                    'x' => 16, 'y' => 48, 'w' => 178, 'h' => 16,
                    'text' => 'Publicación Oficial — {{certamen.nombre}}',
                    'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 16, 'color' => '#11244D', 'bold' => true, 'align' => 'left'],
                ],
                [
                    'id' => 'pub_body',
                    'type' => 'text',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Cuerpo del Comunicado',
                    'x' => 16, 'y' => 68, 'w' => 178, 'h' => 54,
                    'text' => 'El Instituto Tecnológico del Norte de Nayarit informa a los planteles participantes, personal coordinador y estudiantes que los avisos, fechas y resultados oficiales se difunden mediante esta plantilla aprobada en la página principal y en el panel de cada perfil.',
                    'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 11, 'color' => '#1E293B', 'bold' => false, 'align' => 'left', 'lineHeight' => 1.45],
                ],
                [
                    'id' => 'pub_cta',
                    'type' => 'button',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Botón de Consulta',
                    'x' => 55, 'y' => 132, 'w' => 100, 'h' => 14,
                    'text' => 'Consultar en Plataforma',
                    'url' => '{{correo.enlace_accion}}',
                    'bgColor' => '#0F766E',
                    'textColor' => '#FFFFFF',
                ],
            ],
        ];

        $globalStyleJson = (string) json_encode([
            'font_family' => 'Montserrat, Inter, DejaVu Sans, sans-serif',
            'color' => '#11244D',
            'font_size_pt' => 10.5,
        ], JSON_UNESCAPED_UNICODE);

        DB::select('CALL sp_doc_guardar_plantilla(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $ulid,
            "PLT-ITNN-{$anioConv}-PUB-001",
            "INT-{$anioConv}-PUB-001",
            'Comunicado Oficial — Publicación en Portal y Perfiles',
            'AVISO_PUBLICACION',
            'PUB',
            'ACTIVO',
            'ACTIVA',
            $codigoConv !== '' ? $codigoConv : null,
            $anioConv,
            "Reto Iguana {$anioConv}",
            'A4',
            'V',
            'STANDARD_HEX',
            '#FFFFFF',
            0,
            0.05,
            $globalStyleJson,
            $cred['salt'],
            $cred['hash'],
            $cred['encrypted'],
            0,
            1,
            1,
            0,
            0,
            'Plantilla oficial para publicaciones en Landing Home, perfil de estudiantes y personal de planteles EMS.',
            (string) json_encode($schemaPub, JSON_UNESCAPED_UNICODE),
            $curpAdmin ? (string) $curpAdmin : null,
        ]);

        DB::select('CALL sp_doc_publicar_version_plantilla(?, ?, ?, ?, ?)', [
            '01JVER62PUBL1CAC10N0F1C001',
            $ulid,
            (string) json_encode(['itnn' => 'images/logos/logo_itnn.png', 'tecnm' => 'images/logos/logo_tecnm.png'], JSON_UNESCAPED_UNICODE),
            0,
            $curpAdmin ? (string) $curpAdmin : null,
        ]);
    }

    private function invalidarCaches(): void
    {
        try {
            app(CacheInstitucionalService::class)->invalidarTodo();
        } catch (\Throwable) {
            // Entornos sin caché inicializada
        }
    }
};
