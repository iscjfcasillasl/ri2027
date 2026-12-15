<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Servicio de Gestión y Validación de Folios Digitales con Dualidad Hexadecimal (PLA-102)
 * 
 * Implementa las dos estructuras hexadecimales oficiales requeridas por el Prompt Maestro ITNN:
 * 1. Máscara Hex Estándar:      ITNN-[AÑO]-[TIPO_DOC]-[SECUENCIAL_HEX8]
 *    Ejemplo: ITNN-2027-PART-00A3F9B1
 * 2. Máscara Hex Completa ASCII: [ITNN_HEX]-[AÑO]-[TIPO_DOC_HEX]-[SECUENCIAL_HEX8]
 *    Ejemplo: 49544E4E-2027-50415254-00A3F9B1 (donde 49544E4E='ITNN' y 50415254='PART')
 */
class FolioHexadecimalService
{
    /**
     * Genera la Máscara Hex Estándar (Máscara 1)
     */
    public function generarMascaraEstandar(string $anio, string $tipoDoc, int $consecutivo): string
    {
        $tipoLimpio = strtoupper(substr(trim($tipoDoc), 0, 4));
        $hexSeq = str_pad(strtoupper(dechex($consecutivo)), 8, '0', STR_PAD_LEFT);

        return "ITNN-{$anio}-{$tipoLimpio}-{$hexSeq}";
    }

    /**
     * Genera la Máscara Hex Completa ASCII (Máscara 2)
     */
    public function generarMascaraAsciiHex(string $anio, string $tipoDoc, int $consecutivo): string
    {
        $tipoLimpio = strtoupper(substr(trim($tipoDoc), 0, 4));
        $itnnHex = '49544E4E'; // bin2hex('ITNN')
        $tipoHex = strtoupper(bin2hex($tipoLimpio));
        $hexSeq = str_pad(strtoupper(dechex($consecutivo)), 8, '0', STR_PAD_LEFT);

        return "{$itnnHex}-{$anio}-{$tipoHex}-{$hexSeq}";
    }

    /**
     * Convierte una Máscara Completa ASCII a Máscara Estándar
     * Ej: 49544E4E-2027-50415254-00A3F9B1 -> ITNN-2027-PART-00A3F9B1
     */
    public function convertirAsciiHexAEstandar(string $folioAscii): ?string
    {
        $folioAscii = trim(strtoupper($folioAscii));
        if (preg_match('/^([0-9A-F]{8})-([0-9]{4})-([0-9A-F]{8})-([0-9A-F]{8})$/', $folioAscii, $m)) {
            $prefijo = @hex2bin($m[1]);
            $anio = $m[2];
            $tipo = @hex2bin($m[3]);
            $seq = $m[4];
            if ($prefijo && $tipo) {
                return "{$prefijo}-{$anio}-{$tipo}-{$seq}";
            }
        }
        return null;
    }

    /**
     * Convierte una Máscara Estándar a Máscara Completa ASCII
     * Ej: ITNN-2027-PART-00A3F9B1 -> 49544E4E-2027-50415254-00A3F9B1
     */
    public function convertirEstandarAAsciiHex(string $folioEstandar): ?string
    {
        $folioEstandar = trim(strtoupper($folioEstandar));
        if (preg_match('/^([A-Z0-9]{4})-([0-9]{4})-([A-Z0-9]{4})-([0-9A-F]{8})$/', $folioEstandar, $m)) {
            $prefijoHex = strtoupper(bin2hex($m[1]));
            $anio = $m[2];
            $tipoHex = strtoupper(bin2hex($m[3]));
            $seq = $m[4];
            return "{$prefijoHex}-{$anio}-{$tipoHex}-{$seq}";
        }
        return null;
    }

    /**
     * Codifica cualquier folio a su representación hexadecimal completa protegida para URL y QR (PLA-141).
     * Ejemplo: ITNN-2027-PART-00000045 -> 49544E4E2D323032372D504152542D3030303030303435
     */
    public function codificarFolioUrlHex(string $folio): string
    {
        $limpio = trim(strtoupper($folio));
        if ($limpio === '') {
            return '';
        }

        // Si ya viene codificado en hexadecimal completo y decodifica a un folio válido, preservarlo
        if ($this->decodificarFolioUrlHex($limpio) !== null) {
            return $limpio;
        }

        return strtoupper(bin2hex($limpio));
    }

    /**
     * Decodifica un token hexadecimal completo proveniente de URL o código QR a folio estándar.
     */
    public function decodificarFolioUrlHex(string $token): ?string
    {
        $limpio = trim(strtoupper($token));
        if (strlen($limpio) < 16 || strlen($limpio) % 2 !== 0 || ! ctype_xdigit($limpio)) {
            return null;
        }

        $bin = @hex2bin($limpio);
        if ($bin === false || ! preg_match('/^[A-Z0-9\-_]{6,64}$/', $bin)) {
            return null;
        }

        return $bin;
    }

    /**
     * Retorna un arreglo con todas las representaciones posibles del folio para búsqueda agnóstica
     */
    public function obtenerVariantesBusqueda(string $folio): array
    {
        $folio = trim(strtoupper($folio));
        $variantes = [$folio];

        $decodificadoUrl = $this->decodificarFolioUrlHex($folio);
        if ($decodificadoUrl !== null && ! in_array($decodificadoUrl, $variantes, true)) {
            $variantes[] = $decodificadoUrl;
        }

        foreach ($variantes as $base) {
            $estandar = $this->convertirAsciiHexAEstandar($base);
            if ($estandar && ! in_array($estandar, $variantes, true)) {
                $variantes[] = $estandar;
            }

            $ascii = $this->convertirEstandarAAsciiHex($base);
            if ($ascii && ! in_array($ascii, $variantes, true)) {
                $variantes[] = $ascii;
            }
        }

        return $variantes;
    }

    /**
     * Retorna metadatos duales para presentación oficial
     */
    public function formatearDualidad(string $folioDocumento): array
    {
        $folio = trim(strtoupper($folioDocumento));
        $decodificado = $this->decodificarFolioUrlHex($folio);
        if ($decodificado !== null) {
            $folio = $decodificado;
        }
        $estandar = $folio;
        $asciiHex = '';

        if (str_starts_with($folio, '49544E4E-')) {
            $asciiHex = $folio;
            $estandar = $this->convertirAsciiHexAEstandar($folio) ?? $folio;
        } else {
            $estandar = $folio;
            $asciiHex = $this->convertirEstandarAAsciiHex($folio) ?? $folio;
        }

        return [
            'folio_estandar'  => $estandar,
            'folio_ascii_hex' => $asciiHex,
            'folio_url_hex'   => $this->codificarFolioUrlHex($estandar),
            'mascara_1'       => $estandar,
            'mascara_2'       => $asciiHex,
            'es_dual'         => ($asciiHex !== $estandar),
        ];
    }
}
