<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Adapters;

use App\Domains\Reconocimientos\Contracts\PlantelHistoricoResolver;
use Illuminate\Support\Facades\DB;

final class RetoIguanaPlantelHistoricoAdapter implements PlantelHistoricoResolver
{
    public function resolverPlantelEnConvocatoria(string $curp, string $codigoConvocatoria): array
    {
        $clavePlantel = null;

        // 1. Prioridad absoluta: plantel congelado en la inscripción del alumno para esa convocatoria
        $inscripcion = DB::table('vw_inscripciones_ejes')
            ->where('curp_alumno', $curp)
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->first();

        if ($inscripcion && ! empty($inscripcion->clave_plantel)) {
            $clavePlantel = (string) $inscripcion->clave_plantel;
        }

        // 2. Si es docente en la convocatoria, leer plantel congelado en convocatoria_docentes_plantel
        if ($clavePlantel === null) {
            $docente = DB::table('vw_convocatoria_docentes_plantel')
                ->where('curp_docente', $curp)
                ->where('codigo_convocatoria', $codigoConvocatoria)
                ->first();

            if ($docente && ! empty($docente->clave_plantel)) {
                $clavePlantel = (string) $docente->clave_plantel;
            }
        }

        // 3. Respaldo: historial de afiliación del alumno
        if ($clavePlantel === null) {
            $hist = DB::table('vw_historial_alumnos_plantel_coordinador')
                ->where('curp', $curp)
                ->orderByDesc('fecha_inicio')
                ->first();

            if ($hist && ! empty($hist->clave_plantel)) {
                $clavePlantel = (string) $hist->clave_plantel;
            }
        }

        if ($clavePlantel === null) {
            return [
                'clave_plantel' => null,
                'nombre_oficial' => 'Plantel de Educación Media Superior',
                'subsistema' => '',
                'municipio' => '',
                'entidad_federativa' => 'Nayarit',
            ];
        }

        $plantel = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', $clavePlantel)
            ->first();

        return [
            'clave_plantel' => $clavePlantel,
            'nombre_oficial' => (string) ($plantel->nombre_plantel ?? $plantel->nombre ?? $clavePlantel),
            'subsistema' => (string) ($plantel->siglas_subsistema ?? $plantel->codigo_subsistema ?? ''),
            'municipio' => (string) ($plantel->municipio ?? ''),
            'entidad_federativa' => (string) ($plantel->estado ?? $plantel->entidad ?? 'Nayarit'),
        ];
    }
}
