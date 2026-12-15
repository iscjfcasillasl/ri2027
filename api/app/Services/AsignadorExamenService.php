<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Examen;
use App\Models\ExamenReactivo;
use App\Models\Inscripcion;
use App\Models\Reactivo;
use DomainException;
use Illuminate\Support\Facades\DB;

class AsignadorExamenService
{
    /**
     * Asigna un examen cronometrado aplicando de forma estricta:
     * 1. Regla de Exclusión por Plantel: reactivos.clave_plantel_autor != alumno.clave_plantel
     * 2. Segmentación por Subsistema: reactivos.codigo_subsistema_autor == alumno.codigo_subsistema
     */
    public function asignarExamenParaInscripcion(
        string $folioInscripcion,
        string $codigoEje,
        int $duracionMinutos = 90,
        int $totalReactivosDeseados = 30,
        bool $validarInscripcionEje = false
    ): Examen {
        return DB::transaction(function () use (
            $folioInscripcion,
            $codigoEje,
            $duracionMinutos,
            $totalReactivosDeseados,
            $validarInscripcionEje
        ) {
            $inscripcion = Inscripcion::with(['alumno', 'plantel'])->where('folio_inscripcion', $folioInscripcion)->firstOrFail();

            $curpAlumno = (string) $inscripcion->curp_alumno;
            $clavePlantelAlumno = (string) $inscripcion->clave_plantel;
            $codigoConvocatoria = (string) $inscripcion->codigo_convocatoria;
            $codigoSubsistemaAlumno = (string) ($inscripcion->plantel?->codigo_subsistema ?? 'DGETI');

            $codigoEjeNorm = strtoupper(trim($codigoEje));
            $asignaturasEjeRows = DB::table('vw_cat_asignaturas')
                ->where('codigo_eje', $codigoEjeNorm)
                ->get(['codigo_asignatura', 'codigo_eje']);

            $codigoEjeEfectivo = $codigoEjeNorm;
            if ($asignaturasEjeRows->isEmpty() && $codigoEjeNorm === 'MATEMATICAS') {
                $codigoEjeEfectivo = 'MAT';
                $asignaturasEjeRows = DB::table('vw_cat_asignaturas')
                    ->where('codigo_eje', 'MAT')
                    ->get(['codigo_asignatura', 'codigo_eje']);
            }

            $ejesEquivalentes = array_values(array_unique([$codigoEjeEfectivo, $codigoEjeNorm]));

            if ($validarInscripcionEje) {
                $tieneInscripcionEje = DB::table('vw_inscripciones_ejes')
                    ->where('folio_inscripcion', $folioInscripcion)
                    ->whereIn('codigo_eje', $ejesEquivalentes)
                    ->exists();

                if (! $tieneInscripcionEje) {
                    throw new DomainException(
                        "La inscripción [{$folioInscripcion}] no está registrada en el eje temático [{$codigoEjeEfectivo}]."
                    );
                }
            }

            // Comprobar si ya existe un examen programado para este folio y eje
            $examenExistente = Examen::where('folio_inscripcion', $folioInscripcion)
                ->whereIn('codigo_eje', $ejesEquivalentes)
                ->first();

            if ($examenExistente) {
                return $examenExistente;
            }

            $asignaturasEje = $asignaturasEjeRows
                ->pluck('codigo_asignatura')
                ->map(static fn ($c): string => (string) $c)
                ->all();

            if ($asignaturasEje === []) {
                throw new DomainException(
                    "No existen asignaturas registradas para el eje [{$codigoEjeEfectivo}]."
                );
            }

            $mapaAsignaturaEje = [];
            foreach ($asignaturasEjeRows as $asigRow) {
                $mapaAsignaturaEje[strtoupper(trim((string) $asigRow->codigo_asignatura))] = strtoupper(trim((string) $asigRow->codigo_eje));
            }

            // Detección estricta Sandbox: SOLO DEMO% / SBX% / registro temporal Sandbox (NUNCA TEST%)
            $curpUpper = strtoupper(trim($curpAlumno));
            $sandboxGuard = app(SandboxGuardService::class);
            $esAlumnoSandbox = str_starts_with($curpUpper, 'DEMO')
                || str_starts_with($curpUpper, 'SBX')
                || $sandboxGuard->estaEnRegistroTemporal('ALUMNO', $curpUpper);

            $clavesReactivosSbx = DB::table('vw_sandbox_registros_temporales')
                ->where('tipo_entidad', 'REACTIVO_STEM')
                ->pluck('clave_registro')
                ->map(static fn ($c): string => strtoupper(trim((string) $c)))
                ->filter()
                ->values()
                ->all();

            // Segmentación por subsistema (exacto, 'TRANS' o equivalencia de siglas p. ej. UEMSTIS/DGETI)
            $subsistemasCompatibles = [$codigoSubsistemaAlumno, 'TRANS'];
            $subRow = DB::table('vw_cat_subsistemas_activos')
                ->where('cve_subsistema', $codigoSubsistemaAlumno)
                ->first(['cve_subsistema', 'siglas']);
            $siglasSub = strtoupper(trim((string) ($subRow?->siglas ?? '')));
            if ($siglasSub !== '') {
                $subsistemasCompatibles[] = $siglasSub;
                $mismoSiglas = DB::table('vw_cat_subsistemas_activos')
                    ->whereRaw('UPPER(TRIM(siglas)) = ?', [$siglasSub])
                    ->pluck('cve_subsistema')
                    ->all();
                foreach ($mismoSiglas as $codS) {
                    $subsistemasCompatibles[] = (string) $codS;
                }
            }
            $subsistemasCompatibles = array_values(array_unique(array_filter($subsistemasCompatibles)));

            // Filtrado estricto monoeje con Regla de Exclusión por Plantel en Producción y banco aislado en Sandbox
            $queryReactivos = Reactivo::query()
                ->where('codigo_estado', 'APRO')
                ->whereIn('codigo_asignatura', $asignaturasEje)
                ->whereIn('codigo_subsistema_autor', $subsistemasCompatibles);

            if ($esAlumnoSandbox) {
                $queryReactivos->where(static function ($q) use ($clavesReactivosSbx): void {
                    $q->where('clave_reactivo', 'like', 'READEM%')
                        ->orWhere('clave_reactivo', 'like', 'REASBX%');
                    if ($clavesReactivosSbx !== []) {
                        $q->orWhereIn('clave_reactivo', $clavesReactivosSbx);
                    }
                });
            } else {
                // REGLA ABSOLUTA 9: Exclusión estricta por Plantel del Docente Autor en Producción
                $queryReactivos
                    ->where('clave_plantel_autor', '!=', $clavePlantelAlumno)
                    ->where('clave_reactivo', 'not like', 'READEM%')
                    ->where('clave_reactivo', 'not like', 'REASBX%');
                if ($clavesReactivosSbx !== []) {
                    $queryReactivos->whereNotIn('clave_reactivo', $clavesReactivosSbx);
                }
            }

            $reactivosDisponibles = $queryReactivos
                ->inRandomOrder()
                ->get();

            if ($reactivosDisponibles->isEmpty()) {
                throw new DomainException(
                    "No existen reactivos aprobados del subsistema [{$codigoSubsistemaAlumno}] para el eje [{$codigoEjeEfectivo}] " .
                    "que cumplan la Regla de Exclusión para el plantel [{$clavePlantelAlumno}]."
                );
            }

            // Seleccionar hasta el total deseado de reactivos disponibles
            $reactivosSeleccionados = $reactivosDisponibles->take($totalReactivosDeseados);
            $totalAsignados = $reactivosSeleccionados->count();

            // Asegurar los padres 5FN (oferta, elegibilidad y sede) de forma idempotente.
            DB::select('CALL sp_asegurar_asignacion_examen(?, ?, ?, ?, ?)', [
                $curpAlumno,
                $clavePlantelAlumno,
                $codigoEjeEfectivo,
                $codigoConvocatoria,
                now()->format('Y-m-d H:i:s'),
            ]);

            // Generar folio de examen natural (estrictamente SIN guiones y SIN espacios)
            $timestamp = date('ymdHis');
            $ejePrefijo = strtoupper((string) preg_replace('/[^A-Z0-9]/', '', substr($codigoEjeEfectivo, 0, 4)));
            $curpSufijo = strtoupper((string) preg_replace('/[^A-Z0-9]/', '', substr($curpAlumno, -4)));
            $entropia = strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));
            $folioExamen = "EX{$ejePrefijo}{$curpSufijo}{$timestamp}{$entropia}";
            $fechaProgramada = now()->addDays(7);

            DB::select('CALL sp_registrar_examen_hecho(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $folioExamen,
                $folioInscripcion,
                $curpAlumno,
                $clavePlantelAlumno,
                $codigoEjeEfectivo,
                $codigoConvocatoria,
                $fechaProgramada->format('Y-m-d H:i:s'),
                null,
                null,
                $duracionMinutos,
                $totalAsignados,
                null,
                0,
                0,
                'PROG',
            ]);

            // Asignar los reactivos al examen con orden de presentación y aserciones en defensa de profundidad
            $orden = 1;
            foreach ($reactivosSeleccionados as $reactivo) {
                $claveReacUpper = strtoupper(trim((string) $reactivo->clave_reactivo));
                $asigUpper = strtoupper(trim((string) $reactivo->codigo_asignatura));
                $ejeReactivo = $mapaAsignaturaEje[$asigUpper] ?? '';

                if ($ejeReactivo !== $codigoEjeEfectivo) {
                    throw new DomainException(
                        "Violación de aislamiento monoeje: Reactivo [{$reactivo->clave_reactivo}] pertenece al eje [{$ejeReactivo}] y no a [{$codigoEjeEfectivo}]."
                    );
                }

                $esReactivoSbx = str_starts_with($claveReacUpper, 'READEM')
                    || str_starts_with($claveReacUpper, 'REASBX')
                    || in_array($claveReacUpper, $clavesReactivosSbx, true);

                if ($esAlumnoSandbox) {
                    if (! $esReactivoSbx) {
                        throw new DomainException(
                            "Violación de aislamiento Sandbox: Reactivo [{$reactivo->clave_reactivo}] no pertenece al banco Sandbox."
                        );
                    }
                } else {
                    if ($reactivo->clave_plantel_autor === $clavePlantelAlumno) {
                        throw new DomainException("Violación crítica: Reactivo [{$reactivo->clave_reactivo}] pertenece al mismo plantel del alumno.");
                    }
                    if ($esReactivoSbx) {
                        throw new DomainException(
                            "Violación de aislamiento: Reactivo Sandbox [{$reactivo->clave_reactivo}] no puede asignarse a un examen de producción."
                        );
                    }
                }

                DB::select('CALL sp_asignar_reactivo_examen(?, ?, ?, ?)', [
                    $folioExamen,
                    $reactivo->clave_reactivo,
                    $orden++,
                    1.00,
                ]);
            }

            return Examen::with(['examenesReactivos'])
                ->where('folio_examen', $folioExamen)
                ->firstOrFail();
        });
    }

    /**
     * Valida de forma estricta que ningún reactivo asignado al examen provenga del plantel del alumno.
     */
    public function validarCumplimientoExclusion(string $folioExamen): bool
    {
        $examen = Examen::where('folio_examen', $folioExamen)->firstOrFail();

        $violaciones = ExamenReactivo::where('folio_examen', $folioExamen)
            ->join('reactivos', 'examenes_reactivos.clave_reactivo', '=', 'reactivos.clave_reactivo')
            ->where('reactivos.clave_plantel_autor', '=', $examen->clave_plantel_alumno)
            ->count();

        return $violaciones === 0;
    }
}
