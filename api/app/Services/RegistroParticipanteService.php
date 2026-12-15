<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Inscripcion;
use DomainException;

class RegistroParticipanteService
{
    public const ALFABETO_BASE32 = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    /**
     * Genera un folio único, compacto e inmutable de 8 a 10 caracteres (formato: RI27-XXXX)
     * libre de caracteres ambiguos (excluye 0, O, 1, I) mediante codificación Base32 determinística.
     */
    public function generarFolioParticipante(string $codigoConvocatoria, string $curpAlumno): string
    {
        $curpLimpia = strtoupper(trim($curpAlumno));

        if (strlen($curpLimpia) !== 18) {
            throw new DomainException("La CURP del alumno debe contener exactamente 18 caracteres.");
        }

        // Determinar prefijo institucional compacto de 4 caracteres
        $prefijo = 'RI27';
        if (str_contains($codigoConvocatoria, '2026') || str_contains($codigoConvocatoria, '26')) {
            $prefijo = 'RI26';
        } elseif (str_contains($codigoConvocatoria, 'CB')) {
            $prefijo = 'CB26';
        }

        // Generar 4 caracteres alfanuméricos determinísticos basados en hash CRC32 de la CURP + Convocatoria
        $hashNum = crc32("{$codigoConvocatoria}:{$curpLimpia}");
        $alfabeto = self::ALFABETO_BASE32;
        $longitudAlfabeto = strlen($alfabeto);

        $codigo4 = '';
        for ($i = 0; $i < 4; $i++) {
            $indice = ($hashNum >> ($i * 5)) & 31;
            $codigo4 .= $alfabeto[$indice % $longitudAlfabeto];
        }

        return "{$prefijo}-{$codigo4}";
    }

    /**
     * Genera el folio compacto oficial de inscripción (9 caracteres: RI27-XXXX).
     */
    public function generarFolioInscripcion(string $codigoConvocatoria, string $curpAlumno): string
    {
        return $this->generarFolioParticipante($codigoConvocatoria, $curpAlumno);
    }

    /**
     * PLA-151: Genera un folio de inscripción oficial en código hexadecimal mayúsculo determinístico
     * de 23 caracteres (compatible con VARCHAR(25)), compuesto por:
     * - Segmento 1 (8 hex): Hash hexadecimal de la clave/número del plantel del alumno.
     * - Segmento 2 (7 hex): Fecha de inscripción (YYYYMMDD) convertida a hexadecimal reversible.
     * - Segmento 3 (8 hex): Hash hexadecimal de los últimos 5 caracteres de la CURP del alumno.
     */
    public function generarFolioInscripcionHex(
        string $clavePlantel,
        string $curpAlumno,
        ?string $fechaYmd = null
    ): string {
        $plantelLimpio = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim($clavePlantel)) ?? '');
        $curpLimpia = strtoupper(trim($curpAlumno));

        if ($plantelLimpio === '') {
            throw new DomainException('La clave o número del plantel es obligatoria para generar el folio hexadecimal.');
        }

        if (strlen($curpLimpia) !== 18) {
            throw new DomainException('La CURP del alumno debe contener exactamente 18 caracteres.');
        }

        $fecha = ($fechaYmd !== null && preg_match('/^[0-9]{8}$/', trim($fechaYmd)) === 1)
            ? trim($fechaYmd)
            : date('Ymd');

        $ultimos5Curp = substr($curpLimpia, -5);

        $hexPlantel = strtoupper(sprintf('%08X', crc32($plantelLimpio) & 0xFFFFFFFF));
        $hexFecha   = strtoupper(sprintf('%07X', (int) $fecha));
        $hexCurp5   = strtoupper(sprintf('%08X', crc32($ultimos5Curp) & 0xFFFFFFFF));

        return "{$hexPlantel}{$hexFecha}{$hexCurp5}";
    }

    /**
     * Retorna los componentes fuente y la representación hexadecimal ASCII completa (<= 50 chars)
     * para trazabilidad y auditoría del folio del participante.
     *
     * @return array{folio_hex: string, folio_ascii_hex: string, clave_plantel: string, fecha_ymd: string, curp_ultimos_5: string}
     */
    public function descomponerFolioInscripcionHex(
        string $clavePlantel,
        string $curpAlumno,
        ?string $fechaYmd = null
    ): array {
        $plantelLimpio = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim($clavePlantel)) ?? '');
        $curpLimpia = strtoupper(trim($curpAlumno));
        $fecha = ($fechaYmd !== null && preg_match('/^[0-9]{8}$/', trim($fechaYmd)) === 1)
            ? trim($fechaYmd)
            : date('Ymd');
        $ultimos5Curp = substr($curpLimpia, -5);
        $folioHex = $this->generarFolioInscripcionHex($plantelLimpio, $curpLimpia, $fecha);

        return [
            'folio_hex'       => $folioHex,
            'folio_ascii_hex' => strtoupper(bin2hex($plantelLimpio . $fecha . $ultimos5Curp)),
            'clave_plantel'   => $plantelLimpio,
            'fecha_ymd'       => $fecha,
            'curp_ultimos_5'  => $ultimos5Curp,
        ];
    }

    /**
     * Asigna o verifica el folio único de participante en la inscripción del evento.
     */
    public function asegurarFolioParticipante(Inscripcion $inscripcion): string
    {
        if (!empty($inscripcion->folio_participante_evento)) {
            return $inscripcion->folio_participante_evento;
        }

        $folioGenerado = $this->generarFolioParticipante(
            $inscripcion->codigo_convocatoria,
            $inscripcion->curp_alumno
        );

        $inscripcion->folio_participante_evento = $folioGenerado;
        $inscripcion->save();

        return $folioGenerado;
    }
}
