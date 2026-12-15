<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Adapters;

use App\Domains\Reconocimientos\Contracts\RepositorioDocumentalBridge;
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

        $row = DB::table('vw_verificacion_publica_documentos')
            ->where('folio_principal', $limpio)
            ->orWhere('folio_hex_completo', $limpio)
            ->orWhere('codigo_corto_qr', $limpio)
            ->first();

        if (! $row) {
            return null;
        }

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
        ];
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
