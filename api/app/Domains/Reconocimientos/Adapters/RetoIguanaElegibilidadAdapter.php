<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Adapters;

use App\Domains\Reconocimientos\Contracts\DestinatariosElegiblesProvider;
use App\Domains\Reconocimientos\Contracts\PlantelHistoricoResolver;
use Illuminate\Support\Facades\DB;

final class RetoIguanaElegibilidadAdapter implements DestinatariosElegiblesProvider
{
    public function __construct(
        private readonly PlantelHistoricoResolver $plantelResolver,
    ) {}

    public function requiereAprobacionAcademica(string $codigoTipoDocumento): bool
    {
        $tipo = DB::table('vw_cat_tipos_documento_expedido')
            ->where('codigo_tipo_documento', $codigoTipoDocumento)
            ->first();

        return (bool) ($tipo->requiere_aprobacion_sub_acad ?? false);
    }

    public function obtenerElegibles(
        string $codigoConvocatoria,
        string $codigoTipoDocumento,
        ?string $codigoEje = null,
        ?string $clavePlantel = null,
    ): array {
        $tipo = strtoupper(trim($codigoTipoDocumento));

        if ($tipo === 'RECONOCIMIENTO_PLANTEL' || $tipo === 'OFICIO_COMISION') {
            $query = DB::table('vw_planteles_detalle_completo')
                ->where('activo', 1)
                ->where('participa_evento', 1);

            if ($clavePlantel !== null && $clavePlantel !== '') {
                $query->where('clave_plantel', $clavePlantel);
            }

            return $query->orderBy('nombre')->get()->map(static fn (object $row): array => [
                'tipo_destinatario' => 'PLANTEL',
                'curp' => null,
                'clave_plantel' => (string) $row->clave_plantel,
                'nombre_completo' => (string) ($row->nombre_plantel ?? $row->nombre ?? ''),
                'correo' => (string) ($row->correo_contacto ?? ''),
                'rol' => 'Plantel Participante EMS',
                'plantel' => [
                    'clave_plantel' => (string) $row->clave_plantel,
                    'nombre_oficial' => (string) ($row->nombre_plantel ?? $row->nombre ?? ''),
                    'subsistema' => (string) ($row->siglas_subsistema ?? $row->codigo_subsistema ?? ''),
                    'municipio' => (string) ($row->municipio ?? ''),
                    'entidad_federativa' => (string) ($row->estado ?? $row->entidad ?? 'Nayarit'),
                ],
                'codigo_eje' => null,
                'eje_nombre' => 'Participación Institucional',
                'premio_lugar_texto' => 'RECONOCIMIENTO INSTITUCIONAL',
            ])->all();
        }

        if ($tipo === 'CONSTANCIA_ASESOR') {
            $query = DB::table('vw_convocatoria_docentes_plantel')
                ->where('codigo_convocatoria', $codigoConvocatoria);

            if ($clavePlantel !== null && $clavePlantel !== '') {
                $query->where('clave_plantel', $clavePlantel);
            }

            return $query->get()->map(function (object $row) use ($codigoConvocatoria): array {
                $curp = (string) $row->curp_docente;
                $plantel = $this->plantelResolver->resolverPlantelEnConvocatoria($curp, $codigoConvocatoria);
                $nombre = trim(implode(' ', array_filter([
                    $row->nombre ?? '',
                    $row->primer_apellido ?? '',
                    $row->segundo_apellido ?? '',
                ])));

                return [
                    'tipo_destinatario' => 'DOCENTE',
                    'curp' => $curp,
                    'clave_plantel' => $plantel['clave_plantel'] ?? (string) $row->clave_plantel,
                    'nombre_completo' => $nombre,
                    'correo' => (string) ($row->correo_electronico ?? $row->correo_acceso ?? ''),
                    'rol' => 'Docente Asesor EMS',
                    'plantel' => $plantel,
                    'codigo_eje' => null,
                    'eje_nombre' => (string) ($row->especialidad ?? 'Asesoría Académica'),
                    'premio_lugar_texto' => 'DOCENTE ASESOR',
                ];
            })->all();
        }

        // Alumnos: participantes o ganadores
        $query = DB::table('vw_inscripciones_ejes')
            ->where('codigo_convocatoria', $codigoConvocatoria);

        if ($codigoEje !== null && $codigoEje !== '') {
            $query->where('codigo_eje', $codigoEje);
        }

        if ($clavePlantel !== null && $clavePlantel !== '') {
            $query->where('clave_plantel', $clavePlantel);
        }

        $filas = $query->limit(500)->get();
        $curps = $filas->pluck('curp_alumno')->unique()->filter()->values()->all();

        $personas = $curps === []
            ? collect()
            : DB::table('vw_personas_identidad')
                ->whereIn('curp', $curps)
                ->get()
                ->keyBy('curp');

        return $filas->map(function (object $row) use ($personas, $codigoConvocatoria, $tipo): array {
            $curp = (string) $row->curp_alumno;
            $persona = $personas->get($curp);
            $nombre = $persona
                ? trim(implode(' ', array_filter([
                    $persona->nombre ?? '',
                    $persona->primer_apellido ?? '',
                    $persona->segundo_apellido ?? '',
                ])))
                : $curp;

            $plantel = $this->plantelResolver->resolverPlantelEnConvocatoria($curp, $codigoConvocatoria);

            return [
                'tipo_destinatario' => 'ALUMNO',
                'curp' => $curp,
                'clave_plantel' => $plantel['clave_plantel'] ?? (string) $row->clave_plantel,
                'nombre_completo' => $nombre,
                'correo' => (string) ($persona->correo_electronico ?? ''),
                'rol' => 'Estudiante Participante',
                'plantel' => $plantel,
                'codigo_eje' => (string) $row->codigo_eje,
                'eje_nombre' => (string) ($row->nombre_eje ?? $row->codigo_eje),
                'premio_lugar_texto' => $tipo === 'DIPLOMA_GANADOR' ? 'GANADOR OFICIAL' : 'PARTICIPACIÓN DESTACADA',
            ];
        })->all();
    }
}
