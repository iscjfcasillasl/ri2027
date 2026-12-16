<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Adapters;

use App\Domains\Reconocimientos\Contracts\RepositorioDocumentalBridge;
use App\Services\FolioHexadecimalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RetoIguanaDocumentosBridgeAdapter implements RepositorioDocumentalBridge
{
    public function consultarVerificacionPublica(string $codigo): ?array
    {
        $limpio = strtoupper(trim($codigo));
        if ($limpio === '') {
            return null;
        }

        $folioService = app(FolioHexadecimalService::class);
        $variantes = $folioService->obtenerVariantesBusqueda($limpio);

        $row = DB::table('vw_verificacion_publica_documentos')
            ->where(function ($q) use ($variantes): void {
                $q->whereIn('folio_principal', $variantes)
                    ->orWhereIn('folio_hex_completo', $variantes)
                    ->orWhereIn('codigo_corto_qr', $variantes);
            })
            ->first();

        if ($row) {
            $curpInternaVerif = '';
            $refInternaVerif = (string) ($row->origen_registro ?? '');
            try {
                $curpExp = DB::table('vw_documentos_expedidos_detalle')
                    ->where('folio_documento', (string) $row->folio_principal)
                    ->value('curp_destinatario');
                if (is_string($curpExp) && $curpExp !== '') {
                    $curpInternaVerif = $curpExp;
                } else {
                    $curpEm = DB::table('vw_doc_emisiones_reconocimientos')
                        ->where('folio_principal', (string) $row->folio_principal)
                        ->value('destinatario_curp');
                    if (is_string($curpEm) && $curpEm !== '') {
                        $curpInternaVerif = $curpEm;
                    }
                }
            } catch (\Throwable) {
                // fallback seguro
            }

            $esSandbox = $this->esRegistroSandbox(
                (string) $row->folio_principal,
                (string) ($row->convocatoria_nombre ?? ''),
                $curpInternaVerif,
                $refInternaVerif
            );

            return [
                'emision_id' => (string) $row->emision_id,
                'origen_registro' => (string) $row->origen_registro,
                'folio_principal' => (string) $row->folio_principal,
                'folio_hex_completo' => (string) $row->folio_hex_completo,
                'codigo_corto_qr' => (string) $row->codigo_corto_qr,
                'estado' => strtoupper((string) $row->estado),
                'sha256_documento' => (string) $row->sha256_documento,
                'emitido_at' => (string) $row->emitido_at,
                'motivo_rectificacion' => $row->motivo_rectificacion ? (string) $row->motivo_rectificacion : null,
                'rectifica_a_id' => $row->rectifica_a_id ? (string) $row->rectifica_a_id : null,
                'codigo_libro' => (string) $row->codigo_libro,
                'numero_hoja' => (int) $row->numero_hoja,
                'numero_registro_en_hoja' => (int) $row->numero_registro_en_hoja,
                'id_plantilla' => (string) $row->id_plantilla,
                'plantilla_titulo' => (string) $row->plantilla_titulo,
                'tipo_documento' => (string) $row->tipo_documento,
                'tipo_documento_nombre' => (string) $row->tipo_documento_nombre,
                'plantilla_version' => (int) $row->plantilla_version,
                'destinatario_nombre' => (string) $row->destinatario_nombre,
                'plantel_nombre' => $row->plantel_nombre ? (string) $row->plantel_nombre : null,
                'eje_nombre' => $row->eje_nombre ? (string) $row->eje_nombre : null,
                'premio_texto' => $row->premio_texto ? (string) $row->premio_texto : null,
                'convocatoria_nombre' => $row->convocatoria_nombre ? (string) $row->convocatoria_nombre : null,
                'es_sandbox' => $esSandbox,
            ];
        }

        // Fallback CQRS (View-Only): documentos foliados expedidos en Libro Maestro (incluye Sandbox y ASCII-HEX)
        $exp = DB::table('vw_documentos_expedidos_detalle')
            ->where(function ($q) use ($variantes): void {
                $q->whereIn('folio_documento', $variantes)
                    ->orWhereIn('folio_registro_participante', $variantes);
            })
            ->orderByDesc('fecha_expedicion')
            ->first();

        if ($exp) {
            $folioPrincipal = (string) $exp->folio_documento;
            $folioUrlHex = $folioService->codificarFolioUrlHex($folioPrincipal);
            $curpInterna = (string) ($exp->curp_destinatario ?? '');
            $esSandbox = $this->esRegistroSandbox(
                $folioPrincipal,
                (string) ($exp->codigo_convocatoria ?? '') . ' ' . (string) ($exp->nombre_convocatoria ?? ''),
                $curpInterna,
                (string) ($exp->folio_inscripcion_alumno ?? '')
            );

            return [
                'emision_id' => $folioPrincipal,
                'origen_registro' => 'DOCUMENTOS_EXPEDIDOS',
                'folio_principal' => $folioPrincipal,
                'folio_hex_completo' => $folioUrlHex,
                'codigo_corto_qr' => $folioUrlHex,
                'estado' => strtoupper((string) ($exp->codigo_estado ?? 'EMITIDO')),
                'sha256_documento' => (string) ($exp->sello_digital_hash ?? ''),
                'emitido_at' => (string) ($exp->fecha_expedicion ?? ''),
                'motivo_rectificacion' => null,
                'rectifica_a_id' => null,
                'codigo_libro' => 'Libro ' . (string) ($exp->numero_libro ?? $exp->anio_convocatoria ?? date('Y')),
                'numero_hoja' => (int) ($exp->numero_hoja ?? 1),
                'numero_registro_en_hoja' => (int) ($exp->numero_registro_hoja ?? 1),
                'id_plantilla' => (string) ($exp->codigo_plantilla ?? ''),
                'plantilla_titulo' => (string) ($exp->nombre_plantilla ?? $exp->nombre_tipo_documento ?? 'Documento Oficial'),
                'tipo_documento' => (string) ($exp->codigo_tipo_documento ?? 'CONSTANCIA_PARTICIPANTE'),
                'tipo_documento_nombre' => (string) ($exp->nombre_tipo_documento ?? 'Reconocimiento Oficial de Participación'),
                'plantilla_version' => (int) ($exp->version_plantilla ?? 1),
                'destinatario_nombre' => (string) ($exp->nombre_impreso_destinatario ?? ''),
                'plantel_nombre' => $exp->nombre_plantel_destinatario ? (string) $exp->nombre_plantel_destinatario : null,
                'eje_nombre' => null,
                'premio_texto' => $exp->texto_distincion ? (string) $exp->texto_distincion : null,
                'convocatoria_nombre' => $exp->nombre_convocatoria ? (string) $exp->nombre_convocatoria : null,
                'es_sandbox' => $esSandbox,
            ];
        }

        // Fallback CQRS (View-Only): Carta Oficial de Aceptación y Pase a Fase 1 (Misión Instinto)
        $pase = DB::table('vw_mision_instinto_pase_oficial')
            ->whereIn('folio_pase', $variantes)
            ->first();

        if ($pase && ((int) ($pase->n1_completado ?? 0) === 1 || ! empty($pase->fecha_pase))) {
            $folioPase = (string) $pase->folio_pase;
            $folioUrlHex = $folioService->codificarFolioUrlHex($folioPase);
            $curpInterna = (string) ($pase->curp ?? '');
            $esSandbox = $this->esRegistroSandbox($folioPase, '', $curpInterna, 'MISION_INSTINTO_PASE');
            $fechaPase = (string) ($pase->fecha_pase ?? now()->toDateTimeString());
            $anioPase = preg_match('/^ITNN-(\d{4})-/', $folioPase, $mAnio) === 1 ? $mAnio[1] : date('Y');

            return [
                'emision_id' => $folioPase,
                'origen_registro' => 'MISION_INSTINTO_PASE',
                'folio_principal' => $folioPase,
                'folio_hex_completo' => $folioUrlHex,
                'codigo_corto_qr' => $folioUrlHex,
                'estado' => 'VIGENTE',
                'sha256_documento' => hash('sha256', $folioPase . '|' . (string) ($pase->folio_participante_hex ?? '') . '|' . $fechaPase),
                'emitido_at' => $fechaPase,
                'motivo_rectificacion' => null,
                'rectifica_a_id' => null,
                'codigo_libro' => 'Libro ' . $anioPase,
                'numero_hoja' => 1,
                'numero_registro_en_hoja' => 1,
                'id_plantilla' => 'CARTA_ACEPTACION_PASE',
                'plantilla_titulo' => 'Carta Oficial de Aceptación y Pase a Fase 1',
                'tipo_documento' => 'CARTA_ACEPTACION_PASE',
                'tipo_documento_nombre' => 'Carta Oficial de Aceptación y Pase a Fase 1',
                'plantilla_version' => 1,
                'destinatario_nombre' => trim((string) ($pase->nombre_completo ?? '')),
                'plantel_nombre' => $pase->nombre_plantel ? (string) $pase->nombre_plantel : null,
                'eje_nombre' => 'Misión Instinto · Orientación Vocacional',
                'premio_texto' => 'Pase Oficial a Fase 1 de la Olimpiada Regional del Conocimiento Reto Iguana',
                'convocatoria_nombre' => 'Olimpiada Regional del Conocimiento Reto Iguana ' . $anioPase,
                'es_sandbox' => $esSandbox,
            ];
        }

        return null;
    }

    private function esRegistroSandbox(string $folio, string $convocatoria, string $curpInterna, string $referencia = ''): bool
    {
        $curpUp = strtoupper(trim($curpInterna));
        if (str_starts_with($curpUp, 'DEMO') || str_starts_with($curpUp, 'SBX')) {
            return true;
        }

        $haystack = strtoupper($folio . ' ' . $convocatoria . ' ' . $referencia);

        return str_contains($haystack, 'SANDBOX')
            || str_contains($haystack, 'DEMO')
            || str_contains($haystack, 'SBX');
    }

    public function registrarAcceso(
        ?string $emisionId,
        ?string $plantillaId,
        string $tipoEvento,
        ?string $usuarioCurp = null,
        ?string $rolUsuario = null,
        ?string $ipOrigen = null,
        ?string $userAgent = null,
        ?string $detalle = null,
    ): void {
        $ulid = (string) Str::ulid();

        DB::statement(
            'CALL sp_doc_registrar_acceso_documento(?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $ulid,
                $emisionId,
                $plantillaId,
                strtoupper(trim($tipoEvento)),
                $usuarioCurp,
                $rolUsuario,
                $ipOrigen,
                $userAgent,
                $detalle,
            ]
        );
    }
}
