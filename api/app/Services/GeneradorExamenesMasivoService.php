<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Generación masiva, idempotente y no bloqueante de exámenes monoeje
 * al concluir la fase de elaboración y validación de reactivos (FASE0VAL).
 *
 * Cumple estrictamente SP-Only / View-Only (cero consultas directas a tablas crudas).
 */
class GeneradorExamenesMasivoService
{
    public function __construct(
        private readonly AsignadorExamenService $asignador
    ) {}

    public static function claveCacheReporte(string $codigoConvocatoria, bool $soloSandbox): string
    {
        $cod = strtoupper(trim($codigoConvocatoria));
        return sprintf('pla153:generacion_examenes:%s:%s', $cod, $soloSandbox ? 'sbx' : 'prod');
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function obtenerUltimoReporte(string $codigoConvocatoria, bool $soloSandbox): ?array
    {
        $valor = Cache::get(self::claveCacheReporte($codigoConvocatoria, $soloSandbox));
        return is_array($valor) ? $valor : null;
    }

    /**
     * Genera exámenes pendientes para todas las tuplas (folio_inscripcion, codigo_eje)
     * confirmadas ('CONF') de la convocatoria que aún no tienen examen asignado.
     *
     * @return array{
     *   codigo_convocatoria: string,
     *   solo_sandbox: bool,
     *   generados: int,
     *   omitidos_existentes: int,
     *   pendientes_por_deficit: array<int, array<string, string>>,
     *   total_deficits: int,
     *   folios_generados: array<int, string>,
     *   ejecutado_en: string,
     *   curp_ejecutor: string
     * }
     */
    public function generarPendientesPorConvocatoria(
        string $codigoConvocatoria,
        bool $soloSandbox,
        string $curpEjecutor
    ): array {
        $codConv = strtoupper(trim($codigoConvocatoria));
        $curpActor = strtoupper(trim($curpEjecutor)) ?: 'SISTEMA';
        $lockName = sprintf(
            'ri_gen_ex_%s_%s',
            substr((string) preg_replace('/[^A-Z0-9_]/', '', $codConv), 0, 24),
            $soloSandbox ? 'sbx' : 'prod'
        );

        $lockRes = DB::select('CALL sp_obtener_lock_auditoria(?, ?)', [$lockName, 10]);
        $lockObtenido = (int) ($lockRes[0]->bloqueo ?? 0) === 1;
        if (! $lockObtenido) {
            throw new DomainException(
                'Ya existe un proceso de generación masiva de exámenes en ejecución para esta convocatoria. Intenta nuevamente en unos segundos.'
            );
        }

        try {
            $curpsSbxTmp = DB::table('vw_sandbox_registros_temporales')
                ->where('tipo_entidad', 'ALUMNO')
                ->pluck('clave_registro')
                ->map(static fn ($c): string => strtoupper(trim((string) $c)))
                ->filter()
                ->values()
                ->all();

            $qInscripciones = DB::table('vw_inscripciones_aspirantes')
                ->where('codigo_convocatoria', $codConv)
                ->where('codigo_estado', 'CONF');

            if ($soloSandbox) {
                $qInscripciones->where(static function ($q) use ($curpsSbxTmp): void {
                    $q->where('curp_alumno', 'like', 'DEMO%')
                        ->orWhere('curp_alumno', 'like', 'SBX%');
                    if ($curpsSbxTmp !== []) {
                        $q->orWhereIn('curp_alumno', $curpsSbxTmp);
                    }
                });
            } else {
                $qInscripciones
                    ->where('curp_alumno', 'not like', 'DEMO%')
                    ->where('curp_alumno', 'not like', 'SBX%')
                    ->where('clave_plantel', '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                    ->where('clave_plantel', 'not like', '18DEMO%');
                if ($curpsSbxTmp !== []) {
                    $qInscripciones->whereNotIn('curp_alumno', $curpsSbxTmp);
                }
            }

            $inscripciones = $qInscripciones
                ->orderBy('folio_inscripcion')
                ->get(['folio_inscripcion', 'curp_alumno', 'clave_plantel']);

            $folios = $inscripciones->pluck('folio_inscripcion')->filter()->unique()->values()->all();
            $inscripcionesPorFolio = $inscripciones->keyBy('folio_inscripcion');

            $generados = 0;
            $omitidosExistentes = 0;
            $pendientesPorDeficit = [];
            $foliosGenerados = [];

            if ($folios !== []) {
                $tuplasEjes = DB::table('vw_inscripciones_ejes')
                    ->whereIn('folio_inscripcion', $folios)
                    ->orderBy('folio_inscripcion')
                    ->orderBy('codigo_eje')
                    ->get(['folio_inscripcion', 'codigo_eje', 'curp_alumno', 'clave_plantel']);

                $existentesRaw = DB::table('vw_examenes_asignados')
                    ->whereIn('folio_inscripcion', $folios)
                    ->get(['folio_inscripcion', 'codigo_eje']);

                $mapaExistentes = [];
                foreach ($existentesRaw as $exRow) {
                    $f = (string) $exRow->folio_inscripcion;
                    $e = strtoupper(trim((string) $exRow->codigo_eje));
                    $mapaExistentes[$f . '|' . $e] = true;
                    if ($e === 'MAT') {
                        $mapaExistentes[$f . '|MATEMATICAS'] = true;
                    } elseif ($e === 'MATEMATICAS') {
                        $mapaExistentes[$f . '|MAT'] = true;
                    }
                }

                $hayAsignaturasMatematicas = DB::table('vw_cat_asignaturas')
                    ->where('codigo_eje', 'MATEMATICAS')
                    ->exists();

                foreach ($tuplasEjes as $tupla) {
                    $folio = (string) $tupla->folio_inscripcion;
                    $ejeRaw = strtoupper(trim((string) $tupla->codigo_eje));
                    $ejeNormalizado = ($ejeRaw === 'MATEMATICAS' && ! $hayAsignaturasMatematicas) ? 'MAT' : $ejeRaw;
                    $ins = $inscripcionesPorFolio->get($folio);
                    $curpAlum = strtoupper(trim((string) ($tupla->curp_alumno ?? $ins?->curp_alumno ?? '')));
                    $clavePlantel = strtoupper(trim((string) ($tupla->clave_plantel ?? $ins?->clave_plantel ?? '')));

                    if (isset($mapaExistentes[$folio . '|' . $ejeRaw]) || isset($mapaExistentes[$folio . '|' . $ejeNormalizado])) {
                        $omitidosExistentes++;
                        continue;
                    }

                    try {
                        $examen = $this->asignador->asignarExamenParaInscripcion($folio, $ejeRaw, 90, 30, true);
                        $generados++;
                        $foliosGenerados[] = (string) $examen->folio_examen;
                        $mapaExistentes[$folio . '|' . $ejeRaw] = true;
                        $mapaExistentes[$folio . '|' . $ejeNormalizado] = true;
                    } catch (DomainException $e) {
                        $pendientesPorDeficit[] = [
                            'folio_inscripcion' => $folio,
                            'curp_alumno'       => $curpAlum,
                            'clave_plantel'     => $clavePlantel,
                            'codigo_eje'        => $ejeNormalizado,
                            'motivo'            => $e->getMessage(),
                        ];
                    } catch (Throwable $e) {
                        Log::warning('Error inesperado generando examen en lote', [
                            'convocatoria' => $codConv,
                            'folio'        => $folio,
                            'eje'          => $ejeRaw,
                            'error'        => $e->getMessage(),
                        ]);
                        $pendientesPorDeficit[] = [
                            'folio_inscripcion' => $folio,
                            'curp_alumno'       => $curpAlum,
                            'clave_plantel'     => $clavePlantel,
                            'codigo_eje'        => $ejeNormalizado,
                            'motivo'            => 'No fue posible ensamblar el examen en este momento.',
                        ];
                    }
                }
            }

            $reporte = [
                'codigo_convocatoria'    => $codConv,
                'solo_sandbox'           => $soloSandbox,
                'generados'              => $generados,
                'omitidos_existentes'    => $omitidosExistentes,
                'pendientes_por_deficit' => $pendientesPorDeficit,
                'total_deficits'         => count($pendientesPorDeficit),
                'folios_generados'       => $foliosGenerados,
                'ejecutado_en'           => now()->toIso8601String(),
                'curp_ejecutor'          => $curpActor,
            ];

            Cache::put(self::claveCacheReporte($codConv, $soloSandbox), $reporte, now()->addDays(14));

            if ($generados > 0) {
                try {
                    app(CacheInstitucionalService::class)->invalidarNamespace(CacheInstitucionalService::NS_ANALITICA);
                } catch (Throwable) {
                    // No bloquear el reporte por caché
                }
            }

            try {
                $req = request();
                app(AuditoriaAtomicaService::class)->registrarEvento(
                    'examenes_hechos',
                    'INSERT',
                    $codConv,
                    $curpActor,
                    $req?->ip() ?? '127.0.0.1',
                    substr((string) ($req?->userAgent() ?? 'SISTEMA'), 0, 255),
                    sprintf(
                        'Generación masiva de exámenes (%s) en %s: generados=%d, omitidos=%d, deficits=%d',
                        $soloSandbox ? 'SANDBOX' : 'PRODUCCION',
                        $codConv,
                        $generados,
                        $omitidosExistentes,
                        count($pendientesPorDeficit)
                    )
                );
            } catch (Throwable $auditErr) {
                Log::warning('No se pudo auditar generación masiva de exámenes: ' . $auditErr->getMessage());
            }

            return $reporte;
        } finally {
            try {
                DB::select('CALL sp_liberar_lock_auditoria(?)', [$lockName]);
            } catch (Throwable) {
                // Evitar ocultar excepciones previas
            }
        }
    }
}
