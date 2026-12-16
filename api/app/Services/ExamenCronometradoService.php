<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Examen;
use App\Models\ExamenReactivo;
use App\Models\MetricaReactivo;
use App\Models\OpcionRespuesta;
use App\Models\Reactivo;
use App\Models\RespuestaAlumno;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ExamenCronometradoService
{
    /**
     * Inicia una nueva sesión de examen o sincroniza una sesión en curso,
     * calculando el tiempo remanente exacto en el servidor y recuperando
     * las respuestas previas en caso de reconexión o recarga.
     */
    public function iniciarOSincronizarSesion(string $folioExamen): array
    {
        return $this->obtenerOSincronizarSesion($folioExamen, true);
    }

    /**
     * Obtiene los datos del examen o sincroniza la sesión.
     * Si $autoIniciar es false y el examen está en 'PROG', no inicia el reloj todavía.
     */
    public function obtenerOSincronizarSesion(string $folioExamen, bool $autoIniciar = false): array
    {
        $examen = $this->recargarExamen($folioExamen);

        $duracionMinutos = (int) ($examen->duracion_minutos ?: 90);

        // 1. Si está PROGRAMADO y se solicita auto-inicio, se inicia formalmente la sesión mediante el SP 5FN.
        if ($examen->codigo_estado === 'PROG' && $autoIniciar) {
            DB::select('CALL sp_iniciar_examen(?)', [$folioExamen]);
            $examen = $this->recargarExamen($folioExamen);

            $tiempoLimite = $examen->fecha_inicio->copy()->addMinutes($duracionMinutos);
            Cache::put("examen:sesion:{$folioExamen}:fin", $tiempoLimite->timestamp, now()->addHours(6));
        }

        // 2. Calcular tiempo remanente estricto por servidor
        $segundosRestantes = ($duracionMinutos * 60);
        $finalizado = in_array($examen->codigo_estado, ['ENTR', 'EXPI', 'EVAL'], true);

        if ($examen->codigo_estado === 'INIC' && $examen->fecha_inicio) {
            $tiempoLimite = $examen->fecha_inicio->copy()->addMinutes($duracionMinutos);
            $segundosRestantes = (int) now()->diffInSeconds($tiempoLimite, false);

            if ($segundosRestantes <= 0) {
                // El tiempo reglamentario expiró mientras el aspirante estaba desconectado o en pausa
                $examen = $this->finalizarExamen($folioExamen, true);
                $segundosRestantes = 0;
                $finalizado = true;
            }
        } elseif ($finalizado) {
            $segundosRestantes = 0;
        }

        // 3. Recuperación de avance: obtener respuestas y evidencias previamente registradas (SPEC-035)
        $respuestasPrevias = RespuestaAlumno::where('folio_examen', $folioExamen)
            ->whereNotNull('letra_opcion_seleccionada')
            ->pluck('letra_opcion_seleccionada', 'clave_reactivo')
            ->toArray();

        $evidenciasPrevias = [];
        foreach (DB::table('vw_examen_evidencias_alumno')->where('folio_examen', $folioExamen)->whereNotNull('ruta_evidencia_imagen')->get() as $evRow) {
            $evidenciasPrevias[(string) $evRow->clave_reactivo] = [
                'ruta' => (string) $evRow->ruta_evidencia_imagen,
                'url'  => asset('storage/' . ltrim((string) $evRow->ruta_evidencia_imagen, '/')),
                'hash' => (string) ($evRow->hash_sha256_evidencia ?? ''),
            ];
        }

        // 4. Preparar lista de reactivos con orden determinista y opciones barajadas
        $reactivosFormateados = $this->prepararReactivosConAleatorizacion($examen);

        $evidenciasRequeridas = 0;
        $evidenciasCargadas = 0;
        $evidenciasPendientesClaves = [];
        $evidenciasPendientesNumeros = [];
        foreach ($reactivosFormateados as $idxR => $rItem) {
            $pideEv = (bool) ($rItem['requiere_evidencia'] ?? false)
                || in_array((string) ($rItem['codigo_tipo_pregunta'] ?? ''), ['EVI', 'ABI_EVI', 'ABI_JUS'], true);
            if ($pideEv) {
                $evidenciasRequeridas++;
                $claveR = (string) $rItem['clave_reactivo'];
                if (! empty($evidenciasPrevias[$claveR]['ruta'])) {
                    $evidenciasCargadas++;
                } else {
                    $evidenciasPendientesClaves[] = $claveR;
                    $evidenciasPendientesNumeros[] = $idxR + 1;
                }
            }
        }

        $aciertos = 0;
        if ($finalizado) {
            $aciertos = RespuestaAlumno::where('folio_examen', $folioExamen)
                ->where('es_correcta', true)
                ->count();
        }

        // CONFIDENCIALIDAD REGLAMENTARIA: Al participante no se le muestran sus resultados
        // hasta que hayan sido formalmente verificados y publicados por el Comité Evaluador
        $resultadosPublicados = (bool) ($examen->resultados_publicados ?? false);
        $calificacionVisible = $resultadosPublicados && $examen->calificacion_obtenida !== null
            ? (float) $examen->calificacion_obtenida
            : null;
        $aciertosVisibles = $resultadosPublicados ? $aciertos : null;

        return [
            'folio_examen' => $examen->folio_examen,
            'codigo_estado' => $examen->codigo_estado,
            'duracion_minutos' => $duracionMinutos,
            'fecha_inicio' => $examen->fecha_inicio?->toIso8601String(),
            'fecha_finalizacion' => $examen->fecha_finalizacion?->toIso8601String(),
            'segundos_restantes' => max(0, $segundosRestantes),
            'finalizado' => $finalizado,
            'verificado_comite' => (bool) ($examen->verificado_comite ?? false),
            'resultados_publicados' => $resultadosPublicados,
            'calificacion_obtenida' => $calificacionVisible,
            'aciertos' => $aciertosVisibles,
            'total_reactivos' => count($reactivosFormateados),
            'alumno' => [
                'curp' => $examen->curp_alumno,
                'nombre_completo' => $examen->alumno?->persona?->nombre_completo ?? 'Aspirante',
                'plantel' => $examen->plantelAlumno?->nombre ?? $examen->clave_plantel_alumno,
                'subsistema' => $examen->subsistemaAlumno?->siglas ?? $examen->codigo_subsistema_alumno,
                'codigo_eje' => $examen->codigo_eje,
            ],
            'reactivos' => $reactivosFormateados,
            'respuestas' => $respuestasPrevias,
            'evidencias' => $evidenciasPrevias,
            'resumen_evidencias' => [
                'requeridas'         => $evidenciasRequeridas,
                'cargadas'           => $evidenciasCargadas,
                'pendientes_claves'  => $evidenciasPendientesClaves,
                'pendientes_numeros' => $evidenciasPendientesNumeros,
            ],
        ];
    }

    /**
     * Registra evidencia fotográfica/PDF con hash SHA-256 para reactivos con requiere_evidencia = 1 (SPEC-035).
     */
    public function guardarEvidencia(string $folioExamen, string $claveReactivo, string $rutaEvidencia, string $hashSha256): array
    {
        $examen = Examen::findOrFail($folioExamen);
        if (in_array($examen->codigo_estado, ['TERM', 'EVAL', 'EXPI'], true)) {
            throw new \DomainException('El examen ya ha finalizado; no es posible adjuntar nuevas evidencias.');
        }

        DB::statement('CALL sp_guardar_evidencia_respuesta_hash(?, ?, ?, ?)', [
            $folioExamen,
            $claveReactivo,
            $rutaEvidencia,
            $hashSha256,
        ]);

        return [
            'folio_examen'   => $folioExamen,
            'clave_reactivo' => $claveReactivo,
            'ruta'           => $rutaEvidencia,
            'url'            => asset('storage/' . ltrim($rutaEvidencia, '/')),
            'hash'           => $hashSha256,
        ];
    }

    /**
     * Valida y publica oficialmente los resultados de un examen tras la sesión colegiada del Comité Evaluador.
     */
    public function verificarYPublicarPorComite(string $folioExamen, string $curpEvaluador): Examen
    {
        DB::select('CALL sp_verificar_publicar_examen(?, ?)', [$folioExamen, $curpEvaluador]);

        return $this->recargarExamen($folioExamen);
    }

    /**
     * Recarga el examen desde la vista 5FN con sus relaciones de dominio.
     */
    protected function recargarExamen(string $folioExamen): Examen
    {
        return Examen::with([
            'examenesReactivos.reactivo.opciones',
            'examenesReactivos.reactivo.asignatura',
            'alumno.persona',
            'plantelAlumno',
            'subsistemaAlumno',
        ])->where('folio_examen', $folioExamen)->firstOrFail();
    }

    /**
     * Guarda de forma reactiva y atómica la respuesta a un reactivo específico,
     * evaluando su corrección contra las opciones de respuesta oficiales.
     */
    public function guardarRespuesta(
        string $folioExamen,
        string $claveReactivo,
        string $letraOpcion,
        ?int $tiempoSegundos = null
    ): array {
        $examen = Examen::where('folio_examen', $folioExamen)->firstOrFail();

        if ($examen->codigo_estado !== 'INIC') {
            throw new DomainException("No se pueden registrar respuestas en un examen con estado [{$examen->codigo_estado}].");
        }

        // 1. Obtener la opción seleccionada y verificar corrección
        $opcion = OpcionRespuesta::where('clave_reactivo', $claveReactivo)
            ->where('letra_opcion', $letraOpcion)
            ->first();

        $esCorrecta = $opcion ? (bool) $opcion->es_correcta : false;

        // 2. Registro de respuesta delegando en Stored Procedure 5FN para integridad transaccional
        DB::select('CALL sp_guardar_respuesta_examen(?, ?, ?, ?, ?)', [
            $folioExamen,
            $claveReactivo,
            $letraOpcion,
            $esCorrecta ? 1 : 0,
            $tiempoSegundos ?: 0,
        ]);

        return [
            'folio_examen' => $folioExamen,
            'clave_reactivo' => $claveReactivo,
            'letra_opcion' => $letraOpcion,
            'es_correcta' => $esCorrecta,
            'guardado' => true,
        ];
    }

    /**
     * Concluye formalmente el examen, computando el puntaje y actualizando las métricas psicométricas
     * en orden determinista ascendente y vía SP atómico para evitar deadlocks bajo alta concurrencia.
     */
    public function finalizarExamen(string $folioExamen, bool $porExpiracion = false): Examen
    {
        return DB::transaction(function () use ($folioExamen, $porExpiracion) {
            $examen = Examen::where('folio_examen', $folioExamen)->lockForUpdate()->firstOrFail();

            if (in_array($examen->codigo_estado, ['ENTR', 'EXPI', 'EVAL'], true)) {
                return $examen;
            }

            // SPEC-036: Validar en backend que todos los reactivos con requiere_evidencia = 1 tengan archivo cargado
            // antes de permitir cierre manual (solo se omite cuando el reloj oficial expiró).
            if (! $porExpiracion) {
                $examenCompleto = $this->recargarExamen($folioExamen);
                $reactivosOrdenados = $this->prepararReactivosConAleatorizacion($examenCompleto);
                $evidenciasRegistradas = DB::table('vw_examen_evidencias_alumno')
                    ->where('folio_examen', $folioExamen)
                    ->whereNotNull('ruta_evidencia_imagen')
                    ->where('ruta_evidencia_imagen', '<>', '')
                    ->pluck('clave_reactivo')
                    ->all();
                $evidenciasSet = array_flip($evidenciasRegistradas);

                $faltantesNums = [];
                foreach ($reactivosOrdenados as $idxEv => $itemEv) {
                    $exige = (bool) ($itemEv['requiere_evidencia'] ?? false)
                        || in_array((string) ($itemEv['codigo_tipo_pregunta'] ?? ''), ['EVI', 'ABI_EVI', 'ABI_JUS'], true);
                    if ($exige && ! isset($evidenciasSet[$itemEv['clave_reactivo']])) {
                        $faltantesNums[] = '#' . ($idxEv + 1);
                    }
                }

                if ($faltantesNums !== []) {
                    throw new DomainException(
                        'Falta adjuntar evidencia obligatoria en ' . count($faltantesNums)
                        . ' pregunta(s) (' . implode(', ', $faltantesNums)
                        . ') antes de concluir este eje.'
                    );
                }
            }

            $nuevoEstado = $porExpiracion ? 'EXPI' : 'EVAL';

            // Computar puntaje y aciertos ordenados determinísticamente por clave_reactivo
            $reactivosAsignados = ExamenReactivo::where('folio_examen', $folioExamen)
                ->orderBy('clave_reactivo')
                ->get();
            $totalReactivos = $reactivosAsignados->count();

            $respuestas = RespuestaAlumno::where('folio_examen', $folioExamen)->get()->keyBy('clave_reactivo');

            $aciertos = 0;
            foreach ($reactivosAsignados as $er) {
                $claveReactivo = $er->clave_reactivo;
                $resp = $respuestas->get($claveReactivo);
                $fueAcierto = $resp && $resp->es_correcta;

                if ($fueAcierto) {
                    $aciertos++;
                }

                // Actualización atómica en orden ascendente vía SP 5FN (sin lockForUpdate cruzado)
                DB::select('CALL sp_actualizar_metrica_reactivo(?, ?)', [
                    $claveReactivo,
                    $fueAcierto ? 1 : 0,
                ]);
            }

            $calificacion = $totalReactivos > 0 ? round(($aciertos / $totalReactivos) * 100, 2) : 0.00;

            // Transición de estado exclusivamente por SP de la capa 5FN.
            DB::select('CALL sp_finalizar_examen(?, ?, ?)', [$folioExamen, $nuevoEstado, $calificacion]);
            $examen = $this->recargarExamen($folioExamen);

            // Limpiar caché de sesión
            Cache::forget("examen:sesion:{$folioExamen}:fin");

            // Envío automatizado diferido post-commit para no retener bloqueos de fila durante handshake SMTP
            $curpAlumno = $examen->curp_alumno;
            DB::afterCommit(function () use ($curpAlumno, $folioExamen, $calificacion, $aciertos, $totalReactivos): void {
                try {
                    $persona = DB::table('vw_personas_identidad')->where('curp', $curpAlumno)->first();
                    if ($persona && !empty($persona->correo_electronico)) {
                        $nombreCompleto = trim("{$persona->nombre} {$persona->primer_apellido} " . ($persona->segundo_apellido ?? ''));
                        Mail::to($persona->correo_electronico)->queue(
                            new \App\Mail\NotificacionResultadosEvaluacionMailable(
                                nombreAspirante: $nombreCompleto,
                                curp: $curpAlumno,
                                tipoEvaluacion: 'CONOCIMIENTOS',
                                folioReferencia: $folioExamen,
                                detallesResultados: [
                                    'calificacion' => $calificacion,
                                    'aciertos' => $aciertos,
                                    'total_reactivos' => $totalReactivos,
                                ]
                            )
                        );
                    }
                } catch (Throwable $mailErr) {
                    Log::warning("No fue posible encolar email de resultados para examen {$folioExamen}: " . $mailErr->getMessage());
                }
            });

            return $examen;
        }, 3);
    }

    /**
     * Actualiza las métricas del reactivo y detecta criticidad psicométrica (error >= 75%).
     */
    protected function actualizarMetricaReactivo(string $claveReactivo, bool $fueAcierto, ?MetricaReactivo $metricaPreCargada = null): void
    {
        DB::select('CALL sp_actualizar_metrica_reactivo(?, ?)', [
            $claveReactivo,
            $fueAcierto ? 1 : 0,
        ]);
    }

    /**
     * Estructura los reactivos con orden determinista y opciones barajadas sin exponer `es_correcta`.
     */
    protected function prepararReactivosConAleatorizacion(Examen $examen): array
    {
        $folioExamen = $examen->folio_examen;
        $ejeExamen = strtoupper(trim((string) ($examen->codigo_eje ?? '')));
        $reactivosAsignados = $examen->examenesReactivos;

        $mapaAsignaturasEje = DB::table('vw_cat_asignaturas')
            ->pluck('codigo_eje', 'codigo_asignatura')
            ->mapWithKeys(static fn ($eje, $asig): array => [
                strtoupper(trim((string) $asig)) => strtoupper(trim((string) $eje)),
            ])
            ->all();

        $lista = [];

        foreach ($reactivosAsignados as $index => $er) {
            $reactivo = $er->reactivo;
            if (!$reactivo) {
                continue;
            }

            $codigoAsigUpper = strtoupper(trim((string) ($reactivo->codigo_asignatura ?? '')));
            $ejeReactivo = $mapaAsignaturasEje[$codigoAsigUpper]
                ?? strtoupper(trim((string) ($reactivo->asignatura?->codigo_eje ?? '')));

            if ($ejeExamen !== '' && $ejeReactivo !== $ejeExamen) {
                Log::critical('Integridad monoeje violada en examen cronometrado: reactivo de eje cruzado descartado.', [
                    'folio_examen'      => $folioExamen,
                    'eje_examen'        => $ejeExamen,
                    'clave_reactivo'    => $reactivo->clave_reactivo,
                    'codigo_asignatura' => $reactivo->codigo_asignatura,
                    'eje_reactivo'      => $ejeReactivo,
                ]);
                continue;
            }

            // Opciones de respuesta barajadas determinísticamente por SHA-256
            $opcionesModel = $reactivo->opciones ?? collect();
            $opcionesArray = [];

            foreach ($opcionesModel as $op) {
                $opcionesArray[] = [
                    'letra_opcion' => $op->letra_opcion,
                    'texto_opcion' => $op->texto_opcion,
                    'ruta_imagen'  => $op->ruta_imagen,
                ];
            }

            // Fallback didáctico de alta resiliencia si no tuviera opciones en BD
            if (empty($opcionesArray)) {
                $opcionesArray = [
                    ['letra_opcion' => 'A', 'texto_opcion' => 'Opción de evaluación A (En dictaminación oficial)'],
                    ['letra_opcion' => 'B', 'texto_opcion' => 'Opción de evaluación B (En dictaminación oficial)'],
                    ['letra_opcion' => 'C', 'texto_opcion' => 'Opción de evaluación C (En dictaminación oficial)'],
                    ['letra_opcion' => 'D', 'texto_opcion' => 'Opción de evaluación D (En dictaminación oficial)'],
                ];
            }

            // Ordenamiento determinista pseudoaleatorio específico para este folio y reactivo
            usort($opcionesArray, function ($a, $b) use ($folioExamen, $reactivo) {
                $hashA = hash('sha256', $folioExamen . '_opcion_' . $reactivo->clave_reactivo . '_' . $a['letra_opcion']);
                $hashB = hash('sha256', $folioExamen . '_opcion_' . $reactivo->clave_reactivo . '_' . $b['letra_opcion']);
                return strcmp($hashA, $hashB);
            });

            $lista[] = [
                'clave_reactivo'       => $reactivo->clave_reactivo,
                'orden_presentacion'   => $er->orden_presentacion ?: ($index + 1),
                'planteamiento'        => $reactivo->planteamiento,
                'ruta_imagen'          => $reactivo->ruta_imagen,
                'nivel_dificultad'     => $reactivo->nivel_dificultad,
                'codigo_asignatura'    => $reactivo->codigo_asignatura,
                'nombre_asignatura'    => $reactivo->asignatura?->nombre ?? $reactivo->codigo_asignatura,
                'codigo_tipo_pregunta' => $reactivo->codigo_tipo_pregunta ?? 'OPC_UNI',
                'requiere_evidencia'   => (bool) ($reactivo->requiere_evidencia ?? false),
                'opciones'             => $opcionesArray,
            ];
        }

        // Ordenar las preguntas por orden_presentacion
        usort($lista, fn ($a, $b) => $a['orden_presentacion'] <=> $b['orden_presentacion']);

        return $lista;
    }
}
