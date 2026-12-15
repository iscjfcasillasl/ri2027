<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Servicio del Libro Maestro Transaccional (25 registros/hoja con FOR UPDATE vía SP-Only)
 * y Actas de Rectificación Oficiales.
 */
final class LedgerBookService
{
    /**
     * Construye folios determinísticos y código corto QR a partir del prefijo, año y semilla.
     *
     * @return array{folio_principal: string, folio_hex_completo: string, codigo_corto_qr: string}
     */
    public function construirFolios(string $prefijo, int $anio, string $semilla, string $mascaraCodigo = 'STANDARD_HEX'): array
    {
        $pref = strtoupper(preg_replace('/[^A-Z0-9]/', '', $prefijo) ?: 'DOC');
        $pref = substr($pref, 0, 8);
        $hash = strtoupper(hash('sha256', $semilla . '|' . microtime(true) . '|' . bin2hex(random_bytes(4))));
        $corto = substr($hash, 0, 6);
        $mediano = substr($hash, 0, 12);
        $hex16 = substr($hash, 0, 16);
        $base36 = strtoupper(substr(str_pad(base_convert(substr($hash, 0, 12), 16, 36), 8, '0', STR_PAD_LEFT), 0, 10));
        $yy = substr((string) $anio, -2);
        $mascara = strtoupper(trim($mascaraCodigo));

        $folioPrincipal = match ($mascara) {
            'FULL_HEX' => "RI{$anio}{$pref}{$hex16}",
            'BASE36' => "RI{$yy}-{$base36}",
            default => "RI-{$anio}-{$pref}-{$corto}",
        };

        return [
            'folio_principal' => $folioPrincipal,
            'folio_hex_completo' => $mascara === 'FULL_HEX' ? "RI{$anio}{$pref}{$hex16}" : "RI{$anio}{$pref}{$mediano}",
            'codigo_corto_qr' => $mascara === 'BASE36' ? "RI{$yy}-{$base36}" : "RI{$yy}-{$pref}-{$corto}",
        ];
    }

    /**
     * Asienta de forma atómica e idempotente una emisión en `doc_libro_maestro_hojas` (25 reg/hoja)
     * y `doc_emisiones_reconocimientos` mediante `sp_doc_emitir_reconocimiento`.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function asentarEmision(array $payload): array
    {
        $emisionId = (string) ($payload['emision_id'] ?? Str::ulid());
        $nuevaHojaId = (string) Str::ulid();
        $anio = (int) ($payload['anio'] ?? date('Y'));
        $codigoLibro = (string) ($payload['codigo_libro'] ?? "LIBRO-RI-{$anio}");

        $resultado = DB::selectOne(
            'CALL sp_doc_emitir_reconocimiento(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $emisionId,
                $nuevaHojaId,
                $codigoLibro,
                $anio,
                (string) $payload['plantilla_version_id'],
                $payload['lote_emision_id'] ?? null,
                $payload['codigo_convocatoria'] ?? null,
                $payload['participante_curp'] ?? null,
                $payload['clave_plantel'] ?? null,
                $payload['documento_central_id'] ?? null,
                (string) $payload['folio_principal'],
                (string) $payload['folio_hex_completo'],
                (string) $payload['codigo_corto_qr'],
                $payload['llave_unicidad_activa'] ?? null,
                json_encode($payload['datos_hidratados'] ?? [], JSON_UNESCAPED_UNICODE),
                (string) $payload['pdf_storage_path'],
                (string) $payload['sha256_documento'],
                (string) ($payload['drm_engine'] ?? 'dompdf_fallback'),
                $payload['rectifica_a_id'] ?? null,
                $payload['motivo_rectificacion'] ?? null,
                $payload['emitido_por'] ?? null,
            ]
        );

        return $resultado ? (array) $resultado : [];
    }

    /**
     * Registra un Acta de Rectificación marcando la emisión original como RECTIFICADO
     * y liberando su llave de unicidad activa.
     *
     * @param array<string, mixed> $detalleCambios
     * @return array<string, mixed>
     */
    public function registrarRectificacion(
        string $emisionOriginalId,
        ?string $emisionNuevaId,
        string $motivo,
        array $detalleCambios,
        ?string $autorizadoPorCurp,
    ): array {
        $actaId = (string) Str::ulid();
        $folioActa = 'ACTA-RECT-' . date('Y') . '-' . strtoupper(substr(hash('sha256', $actaId), 0, 6));

        $row = DB::selectOne(
            'CALL sp_doc_registrar_rectificacion(?, ?, ?, ?, ?, ?, ?)',
            [
                $actaId,
                $folioActa,
                $emisionOriginalId,
                $emisionNuevaId,
                trim($motivo),
                json_encode($detalleCambios, JSON_UNESCAPED_UNICODE),
                $autorizadoPorCurp,
            ]
        );

        return $row ? (array) $row : [];
    }

    /**
     * Lista las hojas del Libro Maestro desde vista oficial (`vw_doc_libro_maestro_hojas`).
     *
     * @return list<array<string, mixed>>
     */
    public function listarHojas(?string $codigoLibro = null): array
    {
        $q = DB::table('vw_doc_libro_maestro_hojas')
            ->orderByDesc('anio')
            ->orderBy('codigo_libro')
            ->orderBy('numero_hoja');

        if ($codigoLibro !== null && $codigoLibro !== '') {
            $q->where('codigo_libro', $codigoLibro);
        }

        return $q->get()->map(static fn (object $r): array => (array) $r)->all();
    }
}
