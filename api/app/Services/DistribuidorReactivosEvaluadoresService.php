<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Servicio de distribución equitativa 1 a 1 de reactivos STEM entre evaluadores por eje (PLA-153 · Req #1).
 *
 * Cumple 100% con el contrato SP-Only / View-Only:
 * - Lecturas exclusivas mediante vistas `vw_reactivo_asignaciones_evaluador`, `vw_cat_ejes_conocimiento_activos`, `vw_reactivos_stem_catalogo`.
 * - Escrituras exclusivas mediante `CALL sp_distribuir_reactivos_evaluadores_eje(?, ?, ?, ?)` y `CALL sp_actualizar_estado_asignacion_reactivo(?, ?, ?, ?)`.
 */
final class DistribuidorReactivosEvaluadoresService
{
    public function __construct(
        private readonly AuditoriaAtomicaService $auditoria
    ) {}

    /**
     * Ejecuta el reparto equitativo 1 a 1 para un eje temático específico.
     *
     * @return array<string, mixed>
     */
    public function distribuirPorEje(
        string $codigoEje,
        bool $soloSandbox,
        ?string $curpEjecutor = null,
        bool $incluirBorradores = false,
        ?string $ip = null,
        ?string $userAgent = null
    ): array {
        $eje = strtoupper(trim($codigoEje));
        if ($eje === '') {
            throw new DomainException('Debes indicar un eje de conocimiento válido para ejecutar la distribución.');
        }

        $ejeRow = DB::table('vw_cat_ejes_conocimiento_activos')
            ->where('codigo_eje', $eje)
            ->first(['codigo_eje', 'nombre']);

        if (! $ejeRow) {
            throw new DomainException('El eje de conocimiento indicado no existe o no se encuentra activo.');
        }

        $ejecutorNorm = $curpEjecutor !== null && trim($curpEjecutor) !== ''
            ? strtoupper(trim($curpEjecutor))
            : null;

        $filas = DB::select('CALL sp_distribuir_reactivos_evaluadores_eje(?, ?, ?, ?)', [
            $eje,
            $soloSandbox ? 1 : 0,
            $ejecutorNorm,
            $incluirBorradores ? 1 : 0,
        ]);

        $evaluadores = [];
        $asignadosNuevos = 0;
        $cargaTotal = 0;
        $noAsignables = 0;
        $totalEvaluadores = 0;
        $mensajeSp = 'OK';

        foreach ($filas as $f) {
            $curpEval = $f->curp_evaluador !== null ? strtoupper(trim((string) $f->curp_evaluador)) : null;
            $noAsignables = max($noAsignables, (int) ($f->no_asignables ?? 0));
            $totalEvaluadores = max($totalEvaluadores, (int) ($f->total_evaluadores ?? 0));
            if (! empty($f->mensaje)) {
                $mensajeSp = (string) $f->mensaje;
            }

            if ($curpEval !== null && $curpEval !== '') {
                $nuevos = (int) ($f->asignados_nuevos ?? 0);
                $previos = (int) ($f->asignados_previos ?? 0);
                $total = (int) ($f->carga_total ?? ($previos + $nuevos));
                $asignadosNuevos += $nuevos;
                $cargaTotal += $total;

                $evaluadores[] = [
                    'curp_evaluador'    => $curpEval,
                    'nombre_evaluador'  => (string) ($f->nombre_evaluador ?? 'Docente Evaluador'),
                    'asignados_previos' => $previos,
                    'asignados_nuevos'  => $nuevos,
                    'carga_total'       => $total,
                ];
            }
        }

        $cargas = array_column($evaluadores, 'carga_total');
        $diferenciaMaxima = $cargas !== [] ? (max($cargas) - min($cargas)) : 0;

        if ($asignadosNuevos > 0) {
            $this->auditoria->registrarEvento(
                'reactivo_asignacion_evaluador',
                'INSERT',
                $eje . ($soloSandbox ? ':SBX' : ':PROD'),
                $ejecutorNorm,
                $ip,
                $userAgent,
                "Distribución equitativa de {$asignadosNuevos} reactivos en el eje {$ejeRow->nombre} entre {$totalEvaluadores} evaluadores.",
                [
                    ['nombre_campo' => 'asignados_nuevos', 'valor_anterior' => 0, 'valor_nuevo' => $asignadosNuevos],
                    ['nombre_campo' => 'no_asignables', 'valor_anterior' => 0, 'valor_nuevo' => $noAsignables],
                ]
            );
        }

        return [
            'codigo_eje'        => $eje,
            'nombre_eje'        => (string) ($ejeRow->nombre ?? $eje),
            'total_evaluadores' => $totalEvaluadores,
            'asignados_nuevos'  => $asignadosNuevos,
            'carga_total'       => $cargaTotal,
            'no_asignables'     => $noAsignables,
            'diferencia_maxima' => $diferenciaMaxima,
            'evaluadores'       => $evaluadores,
            'mensaje'           => $totalEvaluadores === 0 ? $mensajeSp : 'Distribución equitativa completada.',
        ];
    }

    /**
     * Ejecuta el reparto equitativo 1 a 1 en todos los ejes temáticos activos.
     *
     * @return array<string, mixed>
     */
    public function distribuirTodosLosEjes(
        bool $soloSandbox,
        ?string $curpEjecutor = null,
        bool $incluirBorradores = false,
        ?string $ip = null,
        ?string $userAgent = null
    ): array {
        $ejesActivos = DB::table('vw_cat_ejes_conocimiento_activos')
            ->orderBy('nombre')
            ->get(['codigo_eje', 'nombre']);

        $resultadosPorEje = [];
        $totalAsignadosNuevos = 0;
        $totalNoAsignables = 0;

        foreach ($ejesActivos as $eje) {
            $cod = strtoupper(trim((string) $eje->codigo_eje));
            if ($cod === '') {
                continue;
            }
            $resEje = $this->distribuirPorEje(
                $cod,
                $soloSandbox,
                $curpEjecutor,
                $incluirBorradores,
                $ip,
                $userAgent
            );
            $resultadosPorEje[] = $resEje;
            $totalAsignadosNuevos += (int) ($resEje['asignados_nuevos'] ?? 0);
            $totalNoAsignables += (int) ($resEje['no_asignables'] ?? 0);
        }

        return [
            'solo_sandbox'           => $soloSandbox,
            'ejes_procesados'        => count($resultadosPorEje),
            'total_asignados_nuevos' => $totalAsignadosNuevos,
            'total_no_asignables'    => $totalNoAsignables,
            'resultados_por_eje'     => $resultadosPorEje,
        ];
    }

    /**
     * Consulta la carga vigente de reactivos asignados por eje y evaluador desde vistas oficiales.
     *
     * @param array<int, string>|null $ejesPermitidos
     * @return array<string, mixed>
     */
    public function obtenerResumenDistribucion(
        ?string $codigoEje = null,
        bool $soloSandbox = false,
        ?array $ejesPermitidos = null,
        ?string $curpEvaluador = null
    ): array {
        $ejeFiltro = $codigoEje !== null ? strtoupper(trim($codigoEje)) : '';

        $qEjes = DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre');
        if ($ejesPermitidos !== null) {
            if ($ejesPermitidos === []) {
                return [
                    'ejes'         => [],
                    'evaluadores'  => [],
                    'asignaciones' => [],
                    'totales'      => [
                        'vigentes'                => 0,
                        'pendientes_sin_asignar'  => 0,
                        'mis_asignados'           => 0,
                    ],
                ];
            }
            $qEjes->whereIn('codigo_eje', $ejesPermitidos);
        }
        if ($ejeFiltro !== '' && $ejeFiltro !== 'TODOS') {
            $qEjes->where('codigo_eje', $ejeFiltro);
        }
        $ejesCat = $qEjes->get(['codigo_eje', 'nombre']);

        $qAsig = DB::table('vw_reactivo_asignaciones_evaluador')
            ->where('es_sandbox', $soloSandbox ? 1 : 0);

        if ($ejesPermitidos !== null) {
            $qAsig->whereIn('codigo_eje', $ejesPermitidos);
        }
        if ($ejeFiltro !== '' && $ejeFiltro !== 'TODOS') {
            $qAsig->where('codigo_eje', $ejeFiltro);
        }
        if ($curpEvaluador !== null && trim($curpEvaluador) !== '') {
            $qAsig->where('curp_evaluador', strtoupper(trim($curpEvaluador)));
        }

        $asignaciones = $qAsig->get();

        $qRevi = DB::table('vw_reactivos_stem_catalogo as r')
            ->where('r.codigo_estado', 'REVI');

        if ($soloSandbox) {
            $qRevi->where(static function ($q): void {
                $q->where('r.clave', 'LIKE', 'READEM%')
                    ->orWhere('r.clave', 'LIKE', 'REASBX%')
                    ->orWhere('r.curp_autor', 'LIKE', 'DEMO%');
            });
        } else {
            $qRevi->where('r.clave', 'NOT LIKE', 'READEM%')
                ->where('r.clave', 'NOT LIKE', 'REASBX%')
                ->where('r.curp_autor', 'NOT LIKE', 'DEMO%')
                ->where('r.curp_autor', 'NOT LIKE', 'SBX%');
        }

        if ($ejesPermitidos !== null) {
            $qRevi->whereIn('r.codigo_eje', $ejesPermitidos);
        }
        if ($ejeFiltro !== '' && $ejeFiltro !== 'TODOS') {
            $qRevi->where('r.codigo_eje', $ejeFiltro);
        }

        $reactivosEnRevision = $qRevi->get(['r.clave', 'r.codigo_eje']);
        $clavesAsignadasActivas = [];
        foreach ($asignaciones as $asig) {
            $clavesAsignadasActivas[strtoupper(trim((string) $asig->clave_reactivo))] = true;
        }

        $porEje = [];
        foreach ($ejesCat as $ejeObj) {
            $cod = strtoupper(trim((string) $ejeObj->codigo_eje));
            $porEje[$cod] = [
                'codigo_eje'             => $cod,
                'nombre_eje'             => (string) ($ejeObj->nombre ?? $cod),
                'asignados_vigentes'     => 0,
                'en_revision'            => 0,
                'aprobados'              => 0,
                'rechazados'             => 0,
                'pendientes_sin_asignar' => 0,
                'evaluadores_con_carga'  => 0,
            ];
        }

        $porEvaluador = [];
        $evaluadoresPorEje = [];

        foreach ($asignaciones as $asig) {
            $codEje = strtoupper(trim((string) $asig->codigo_eje));
            $curpEv = strtoupper(trim((string) $asig->curp_evaluador));
            $estRev = strtoupper(trim((string) $asig->codigo_estado_revision));

            if (! isset($porEje[$codEje])) {
                $porEje[$codEje] = [
                    'codigo_eje'             => $codEje,
                    'nombre_eje'             => (string) ($asig->nombre_eje ?? $codEje),
                    'asignados_vigentes'     => 0,
                    'en_revision'            => 0,
                    'aprobados'              => 0,
                    'rechazados'             => 0,
                    'pendientes_sin_asignar' => 0,
                    'evaluadores_con_carga'  => 0,
                ];
            }

            if (in_array($estRev, ['ASIGNADO', 'EN_REVISION'], true)) {
                $porEje[$codEje]['asignados_vigentes']++;
                if ($estRev === 'EN_REVISION') {
                    $porEje[$codEje]['en_revision']++;
                }
            } elseif ($estRev === 'APROBADO') {
                $porEje[$codEje]['aprobados']++;
            } elseif ($estRev === 'RECHAZADO') {
                $porEje[$codEje]['rechazados']++;
            }

            $evaluadoresPorEje[$codEje][$curpEv] = true;

            $claveEvalEje = $curpEv . '|' . $codEje;
            if (! isset($porEvaluador[$claveEvalEje])) {
                $porEvaluador[$claveEvalEje] = [
                    'curp_evaluador'   => $curpEv,
                    'nombre_evaluador' => (string) ($asig->nombre_evaluador ?? 'Docente Evaluador'),
                    'codigo_eje'       => $codEje,
                    'nombre_eje'       => (string) ($asig->nombre_eje ?? $codEje),
                    'carga_activa'     => 0,
                    'aprobados'        => 0,
                    'rechazados'       => 0,
                    'total_asignados'  => 0,
                ];
            }
            $porEvaluador[$claveEvalEje]['total_asignados']++;
            if (in_array($estRev, ['ASIGNADO', 'EN_REVISION'], true)) {
                $porEvaluador[$claveEvalEje]['carga_activa']++;
            } elseif ($estRev === 'APROBADO') {
                $porEvaluador[$claveEvalEje]['aprobados']++;
            } elseif ($estRev === 'RECHAZADO') {
                $porEvaluador[$claveEvalEje]['rechazados']++;
            }
        }

        $pendientesSinAsignarTotal = 0;
        foreach ($reactivosEnRevision as $rRev) {
            $claveR = strtoupper(trim((string) $rRev->clave));
            $codEjeR = strtoupper(trim((string) ($rRev->codigo_eje ?? '')));
            if (! isset($clavesAsignadasActivas[$claveR])) {
                $pendientesSinAsignarTotal++;
                if (isset($porEje[$codEjeR])) {
                    $porEje[$codEjeR]['pendientes_sin_asignar']++;
                }
            }
        }

        foreach ($porEje as $codEje => &$resEje) {
            $resEje['evaluadores_con_carga'] = count($evaluadoresPorEje[$codEje] ?? []);
        }
        unset($resEje);

        $asignacionesFormateadas = $asignaciones->map(static fn (object $a): array => [
            'codigo_asignacion'      => (string) $a->codigo_asignacion,
            'clave_reactivo'         => (string) $a->clave_reactivo,
            'codigo_eje'             => (string) $a->codigo_eje,
            'nombre_eje'             => (string) ($a->nombre_eje ?? ''),
            'nombre_asignatura'      => (string) ($a->nombre_asignatura ?? ''),
            'curp_evaluador'         => (string) $a->curp_evaluador,
            'nombre_evaluador'       => (string) ($a->nombre_evaluador ?? 'Docente Evaluador'),
            'codigo_estado_revision' => (string) $a->codigo_estado_revision,
            'nombre_estado_revision' => (string) ($a->nombre_estado_revision ?? ''),
            'fecha_asignacion'       => $a->fecha_asignacion ? (string) $a->fecha_asignacion : null,
        ])->values()->all();

        $misAsignadosActivos = 0;
        foreach ($asignaciones as $a) {
            if (in_array(strtoupper((string) $a->codigo_estado_revision), ['ASIGNADO', 'EN_REVISION'], true)) {
                $misAsignadosActivos++;
            }
        }

        return [
            'ejes'         => array_values($porEje),
            'evaluadores'  => array_values($porEvaluador),
            'asignaciones' => $asignacionesFormateadas,
            'totales'      => [
                'vigentes'               => count($asignacionesFormateadas),
                'pendientes_sin_asignar' => $pendientesSinAsignarTotal,
                'mis_asignados'          => $misAsignadosActivos,
            ],
        ];
    }

    /**
     * Actualiza el estado de la asignación vigente de un reactivo cuando cambia su estado editorial.
     */
    public function actualizarEstadoAsignacion(
        string $claveReactivo,
        string $codigoEstadoRevision,
        ?string $curpActor = null,
        ?string $observaciones = null
    ): ?object {
        $filas = DB::select('CALL sp_actualizar_estado_asignacion_reactivo(?, ?, ?, ?)', [
            trim($claveReactivo),
            strtoupper(trim($codigoEstadoRevision)),
            $curpActor !== null && trim($curpActor) !== '' ? strtoupper(trim($curpActor)) : null,
            $observaciones,
        ]);

        return $filas[0] ?? null;
    }
}
