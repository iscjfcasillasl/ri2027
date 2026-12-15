<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ConvocatoriaPlantillaLogoService
{
    /**
     * Resuelve la tríada oficial de logotipos para una convocatoria dada.
     * Mantiene inmutables los logos institucionales del ITNN y TecNM como organizador,
     * permitiendo que cada edición o convocatoria cuente con su propio logotipo de certamen.
     *
     * @return array{logo_evento: string, logo_itnn: string, logo_tecnm: string, logo_sep: string, nombre_convocatoria: string}
     */
    public function obtenerLogosConvocatoria(?string $codigoConvocatoria = null): array
    {
        $convocatoria = null;
        if (!empty($codigoConvocatoria)) {
            $convocatoria = DB::table('vw_convocatorias_activas')
                ->where('codigo_convocatoria', $codigoConvocatoria)
                ->first();
        }

        if (!$convocatoria) {
            $convocatoria = DB::table('vw_convocatorias_activas')
                ->where('activo', 1)
                ->first()
                ?? DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        }

        // Logo del evento (dinámico por convocatoria)
        $logoEvento = !empty($convocatoria?->ruta_logotipo) && file_exists(public_path($convocatoria->ruta_logotipo))
            ? $convocatoria->ruta_logotipo
            : 'images/logos/logo-reto-iguana.png';

        // Logos institucionales de la sede y dirección académica (fijos)
        $logoItnn = !empty($convocatoria?->ruta_logo_institucional) && file_exists(public_path($convocatoria->ruta_logo_institucional))
            ? $convocatoria->ruta_logo_institucional
            : 'images/logos/logo_itnn.png';

        $logoTecnm = !empty($convocatoria?->ruta_logo_tecnm) && file_exists(public_path($convocatoria->ruta_logo_tecnm))
            ? $convocatoria->ruta_logo_tecnm
            : 'images/logos/logo-tecnm.webp';

        $logoSep = 'images/logos/logo-sep.webp';

        return [
            'logo_evento' => $logoEvento,
            'logo_itnn' => $logoItnn,
            'logo_tecnm' => $logoTecnm,
            'logo_sep' => $logoSep,
            'nombre_convocatoria' => $convocatoria?->nombre ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
            'codigo_convocatoria' => $convocatoria?->codigo_convocatoria ?? 'CONV2027',
        ];
    }
}
