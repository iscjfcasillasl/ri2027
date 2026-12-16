<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Servicio de Exportación Multiformato de Analítica y Padrón Institucional (PLA-102)
 * 
 * Genera exportaciones en los 4 formatos requeridos por el Prompt Maestro ITNN:
 * 1. Excel (.xlsx) nativo vía OpenXML
 * 2. CSV (.csv) con BOM UTF-8 y cabeceras normalizadas
 * 3. PDF (.pdf) tamaño Carta con maquetación institucional vía DomPDF
 * 4. Word (.docx) nativo vía OpenXML WordprocessingML
 */
class ExportacionAnaliticaService
{
    /**
     * Exporta datos en formato CSV con BOM UTF-8
     *
     * @param array<int, string> $encabezados
     * @param array<int, array<string, mixed>> $filas
     */
    public function exportarCsv(string $titulo, array $encabezados, array $filas): StreamedResponse
    {
        $nombreArchivo = $this->sanearNombreArchivo($titulo) . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($encabezados, $filas) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para garantizar acentos en Excel
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, $encabezados);

            foreach ($filas as $fila) {
                $valores = array_map(fn($v) => is_scalar($v) ? (string) $v : '', array_values($fila));
                fputcsv($handle, $valores);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Exporta datos en formato Excel (.xlsx) estándar OpenXML nativo
     *
     * @param array<int, string> $encabezados
     * @param array<int, array<string, mixed>> $filas
     */
    public function exportarExcelXlsx(string $titulo, array $encabezados, array $filas, array $resumenEstrategico = []): Response
    {
        $nombreArchivo = $this->sanearNombreArchivo($titulo) . '_' . date('Ymd_His') . '.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_');

        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo inicializar el archivo OpenXML XLSX.');
        }

        // 1. [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // 2. _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // 3. xl/_rels/workbook.xml.rels
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

        // 4. xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Reporte Reto Iguana" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // 5. xl/worksheets/sheet1.xml
        $sheetDataXml = '';
        $rowNum = 0;

        $agregarFilaTexto = function (array $celdas) use (&$sheetDataXml, &$rowNum): void {
            $rowNum++;
            $sheetDataXml .= "<row r=\"{$rowNum}\">";
            $colIndex = 1;
            foreach ($celdas as $val) {
                $colLetter = $this->obtenerLetraColumna($colIndex++);
                $valStr = is_scalar($val) ? (string) $val : '';
                $valEsc = htmlspecialchars($valStr, ENT_XML1, 'UTF-8');
                $sheetDataXml .= "<c r=\"{$colLetter}{$rowNum}\" t=\"inlineStr\"><is><t>{$valEsc}</t></is></c>";
            }
            $sheetDataXml .= '</row>';
        };

        $agregarFilaTexto(['Instituto Tecnológico del Norte de Nayarit · Reto Iguana', $titulo, 'Fecha: ' . date('d/m/Y H:i')]);
        foreach ($resumenEstrategico as $itemRes) {
            $agregarFilaTexto([$itemRes['label'] ?? 'Indicador', $itemRes['valor'] ?? '']);
        }
        $agregarFilaTexto($encabezados);
        foreach ($filas as $fila) {
            $agregarFilaTexto(is_array($fila) ? $fila : (array) $fila);
        }

        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . $sheetDataXml . '</sheetData>'
            . '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);

        $zip->close();

        $content = (string) file_get_contents($tempFile);
        @unlink($tempFile);

        return response($content, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Exporta datos en formato Microsoft Word (.docx) nativo vía OpenXML
     *
     * @param array<int, string> $encabezados
     * @param array<int, array<string, mixed>> $filas
     */
    public function exportarWordDocx(string $titulo, array $encabezados, array $filas): Response
    {
        $nombreArchivo = $this->sanearNombreArchivo($titulo) . '_' . date('Ymd_His') . '.docx';
        $tempFile = tempnam(sys_get_temp_dir(), 'docx_');

        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo inicializar el archivo OpenXML DOCX.');
        }

        // 1. [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // 2. _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // 3. Generar contenido XML de la tabla institucional
        $tblRowsXml = '';

        // Encabezados de tabla
        $tblRowsXml .= '<w:tr><w:tblHeader/>';
        foreach ($encabezados as $h) {
            $hEsc = htmlspecialchars((string) $h, ENT_XML1, 'UTF-8');
            $tblRowsXml .= '<w:tc><w:tcPr><w:shd w:val="clear" w:color="auto" w:fill="1B396A"/></w:tcPr>'
                . '<w:p><w:r><w:rPr><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="18"/></w:rPr>'
                . "<w:t>{$hEsc}</w:t></w:r></w:p></w:tc>";
        }
        $tblRowsXml .= '</w:tr>';

        // Filas de datos
        foreach ($filas as $fila) {
            $tblRowsXml .= '<w:tr>';
            foreach ($fila as $val) {
                $valStr = is_scalar($val) ? (string) $val : '';
                $valEsc = htmlspecialchars($valStr, ENT_XML1, 'UTF-8');
                $tblRowsXml .= '<w:tc><w:p><w:r><w:rPr><w:sz w:val="16"/></w:rPr>'
                    . "<w:t>{$valEsc}</w:t></w:r></w:p></w:tc>";
            }
            $tblRowsXml .= '</w:tr>';
        }

        $tituloEsc = htmlspecialchars($titulo, ENT_XML1, 'UTF-8');
        $fechaHoy = date('d/m/Y H:i');

        // Document.xml
        $perfilDocx = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_completo')->first();
        $convDocx = \Illuminate\Support\Facades\DB::table('vw_convocatorias_catalogo')->where('activo', 1)->orderByDesc('anio')->first();
        $institucionEsc = htmlspecialchars(mb_strtoupper(trim((string) ($perfilDocx?->nombre_oficial ?? '')), 'UTF-8'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $certamenEsc = htmlspecialchars(mb_strtoupper(trim((string) ($convDocx?->nombre ?? 'RETO IGUANA')), 'UTF-8'), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $docXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>'
            . '<w:p><w:pPr><w:jc w:val="center"/></w:pPr>'
            . '<w:r><w:rPr><w:b/><w:sz w:val="32"/><w:color w:val="1B396A"/></w:rPr>'
            . "<w:t>{$institucionEsc}</w:t></w:r></w:p>"
            . '<w:p><w:pPr><w:jc w:val="center"/></w:pPr>'
            . '<w:r><w:rPr><w:b/><w:sz w:val="24"/><w:color w:val="0F766E"/></w:rPr>'
            . "<w:t>{$certamenEsc} · {$tituloEsc}</w:t></w:r></w:p>"
            . '<w:p><w:pPr><w:jc w:val="right"/></w:pPr>'
            . '<w:r><w:rPr><w:i/><w:sz w:val="18"/><w:color w:val="666666"/></w:rPr>'
            . "<w:t>Generado el: {$fechaHoy}</w:t></w:r></w:p>"
            . '<w:tbl>'
            . '<w:tblPr><w:tblW w:w="0" w:type="auto"/><w:tblBorders>'
            . '<w:top w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
            . '<w:left w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
            . '<w:bottom w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
            . '<w:right w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>'
            . '</w:tblBorders></w:tblPr>'
            . $tblRowsXml
            . '</w:tbl>'
            . '<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440"/></w:sectPr>'
            . '</w:body>'
            . '</w:document>';

        $zip->addFromString('word/document.xml', $docXml);
        $zip->close();

        $content = (string) file_get_contents($tempFile);
        @unlink($tempFile);

        return response($content, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Exporta datos en formato Oficio Oficial PDF institucional Tamaño Carta.
     *
     * @param array<int, string> $encabezados
     * @param array<int, array<string, mixed>> $filas
     * @param array<int, array{label:string,valor:string}> $resumenEstrategico
     */
    public function exportarPdf(string $titulo, array $encabezados, array $filas, array $resumenEstrategico = []): Response
    {
        $nombreArchivo = $this->sanearNombreArchivo($titulo) . '_' . date('Ymd_His') . '.pdf';
        $disenoService = app(PlantillaDisenoService::class);
        $perfilService = app(PerfilInstitucionalService::class);

        $directorVigente = $perfilService->obtenerDirectorVigenteItnn();
        $perfilItnn = null;
        try {
            $perfilItnn = DB::table('vw_perfil_institucional_completo')->first();
        } catch (\Throwable) {
            // Continuar con valores institucionales predeterminados si no existe vista en prueba aislada
        }

        $logos = [
            'tecnm'          => $disenoService->resolverImagenBase64($perfilItnn?->ruta_logo_secundario ?? null, ['images/logos/logo-tecnm.png']),
            'itnn'           => $disenoService->resolverImagenBase64($perfilItnn?->ruta_logo_principal ?? null, ['images/logos/logo_itnn.png']),
            'evento'         => $disenoService->resolverImagenBase64($perfilItnn?->ruta_isotipo ?? null, ['images/logos/logo-reto-iguana.png']),
            'firma_director' => $disenoService->resolverImagenBase64($directorVigente?->ruta_firma_director ?? ($perfilItnn?->firma_director ?? null), ['images/firmas/firma_director_itnn.png']),
        ];

        $firmanteOficial = [
            'nombre' => $directorVigente?->nombre_director ?? ($perfilItnn?->director_nombre ?? 'Dirección General del Instituto Tecnológico del Norte de Nayarit'),
            'cargo'  => $directorVigente?->cargo_director ?? ($perfilItnn?->director_cargo ?? 'Director del Instituto Tecnológico del Norte de Nayarit'),
            'oficio' => $directorVigente?->oficio_designacion ?? null,
        ];

        $institucion = [
            'nombre'        => $perfilItnn?->nombre_oficial ?? 'Instituto Tecnológico del Norte de Nayarit',
            'clave_plantel' => $perfilItnn?->clave_plantel ?? '18DIT0005W',
            'ubicacion'     => 'Ruiz, Nayarit',
        ];

        $numeroOficio = 'OF-ITNN-RI-' . date('Ymd-His');
        $orientacion = count($encabezados) <= 5 ? 'portrait' : 'landscape';

        $pdfBytes = $disenoService->renderizarPdfProtegido('reportes.exportacion_tabular_pdf', [
            'titulo'             => $titulo,
            'encabezados'        => $encabezados,
            'filas'              => $filas,
            'resumenEstrategico' => $resumenEstrategico,
            'logos'              => $logos,
            'firmanteOficial'    => $firmanteOficial,
            'institucion'        => $institucion,
            'numeroOficio'       => $numeroOficio,
            'orientacion'        => $orientacion,
            'fecha'              => date('d/m/Y H:i'),
        ], $orientacion, $numeroOficio);

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Despacha el formato requerido (xlsx, csv, pdf, docx)
     *
     * @param array<int, array{label:string,valor:string}> $resumenEstrategico
     */
    public function exportarPorFormato(string $formato, string $titulo, array $encabezados, array $filas, array $resumenEstrategico = []): Response|StreamedResponse
    {
        return match (strtolower(trim($formato))) {
            'xlsx', 'excel' => $this->exportarExcelXlsx($titulo, $encabezados, $filas, $resumenEstrategico),
            'pdf'           => $this->exportarPdf($titulo, $encabezados, $filas, $resumenEstrategico),
            'docx', 'word'  => $this->exportarWordDocx($titulo, $encabezados, $filas),
            default         => $this->exportarCsv($titulo, $encabezados, $filas),
        };
    }

    private function sanearNombreArchivo(string $nombre): string
    {
        return preg_replace('/[^A-Za-z0-9_-]/', '_', trim($nombre)) ?: 'Reporte_Reto_Iguana';
    }

    private function obtenerLetraColumna(int $num): string
    {
        $letra = '';
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letra = chr(65 + $mod) . $letra;
            $num = (int) (($num - $mod) / 26);
        }
        return $letra ?: 'A';
    }
}
