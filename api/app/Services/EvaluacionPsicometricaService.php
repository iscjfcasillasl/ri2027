<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AreaVocacional;
use App\Models\EvaluacionAspirante;
use App\Models\OpcionPsicometrica;
use App\Models\ReactivoPsicometrico;
use App\Models\RespuestaAspirantePsi;
use App\Models\TipoTestPsicometrico;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\NotificacionResultadosEvaluacionMailable;

class EvaluacionPsicometricaService
{
    /**
     * Inicia una nueva evaluación psicométrica para el aspirante.
     */
    public function iniciarEvaluacion(
        string $curpAlumno,
        string $codigoTipo,
        ?string $folioInscripcion = null
    ): EvaluacionAspirante {
        $tipo = TipoTestPsicometrico::where('codigo_tipo', $codigoTipo)->first();
        if (!$tipo) {
            throw new DomainException("El tipo de test psicométrico [{$codigoTipo}] no existe.");
        }

        $tipoPrefijo = match ($codigoTipo) {
            'VOCACIONAL_RIASEC' => 'VOC',
            'IQ_LOGICO' => 'IQ',
            default => strtoupper((string) preg_replace('/[^A-Z0-9]/', '', substr($codigoTipo, 0, 4))),
        };
        $timestamp = date('ymdHis');
        $curpPrefijo = strtoupper((string) preg_replace('/[^A-Z0-9]/', '', substr($curpAlumno, 0, 8)));
        // Regla fundamental de diseño y desarrollo: folios generados estrictamente SIN guiones y SIN espacios
        $folio = "EV{$tipoPrefijo}{$curpPrefijo}{$timestamp}";

        DB::statement('CALL sp_iniciar_evaluacion_aspirante(?, ?, ?, ?)', [
            $folio,
            $curpAlumno,
            $codigoTipo,
            $folioInscripcion,
        ]);

        return EvaluacionAspirante::findOrFail($folio);
    }

    /**
     * Registra o actualiza la respuesta de un reactivo psicométrico.
     */
    public function registrarRespuesta(
        string $folioEvaluacion,
        string $claveReactivo,
        string $letraOpcion
    ): RespuestaAspirantePsi {
        $opcion = OpcionPsicometrica::where('clave_reactivo_psi', $claveReactivo)
            ->where('letra_opcion', $letraOpcion)
            ->first();

        if (!$opcion) {
            throw new DomainException("La opción [{$letraOpcion}] no es válida para el reactivo [{$claveReactivo}].");
        }

        DB::statement('CALL sp_guardar_respuesta_psicometrica(?, ?, ?, ?)', [
            $folioEvaluacion,
            $claveReactivo,
            $letraOpcion,
            $opcion->valor_ponderacion,
        ]);

        return RespuestaAspirantePsi::where('folio_evaluacion_psi', $folioEvaluacion)
            ->where('clave_reactivo_psi', $claveReactivo)
            ->firstOrFail();
    }

    /**
     * Finaliza la evaluación, calculando objetivamente el perfil sin sesgos institucionales.
     */
    public function finalizarEvaluacion(string $folioEvaluacion): EvaluacionAspirante
    {
        $resultado = DB::transaction(function () use ($folioEvaluacion) {
            $evaluacion = EvaluacionAspirante::where('folio_evaluacion_psi', $folioEvaluacion)->firstOrFail();

            if ($evaluacion->codigo_tipo === 'VOCACIONAL_RIASEC') {
                return $this->procesarResultadoVocacional($evaluacion);
            }

            if ($evaluacion->codigo_tipo === 'IQ_LOGICO') {
                return $this->procesarResultadoIQ($evaluacion);
            }

            throw new DomainException("Procesador no definido para el tipo de test [{$evaluacion->codigo_tipo}].");
        });

        // Envío asíncrono automatizado de reporte de resultados psicométricos / IQ
        try {
            $curpObjetivo = (string) ($resultado->curp_alumno ?? $resultado->curp_aspirante ?? '');
            $persona = $curpObjetivo !== ''
                ? DB::table('vw_personas_identidad')->where('curp', $curpObjetivo)->first()
                : null;
            if ($persona && !empty($persona->correo_electronico)) {
                $nombreCompleto = trim("{$persona->nombre} {$persona->primer_apellido} " . ($persona->segundo_apellido ?? ''));
                $detalles = [];

                if ($resultado->codigo_tipo === 'VOCACIONAL_RIASEC') {
                    $areasUniversales = match ($resultado->codigo_area_primaria) {
                        'I_INVESTIGATIVO', 'R_REALISTA' => [
                            'Ciencias Físico-Matemáticas y Tecnologías',
                            'Ingenierías Aplicadas y Computación',
                            'Ciencias Experimentales y Exactas',
                        ],
                        'E_EMPRENDEDOR', 'C_CONVENCIONAL' => [
                            'Ciencias Económico-Administrativas',
                            'Gestión, Finanzas y Negocios',
                            'Comercio y Logística Internacional',
                        ],
                        'A_ARTISTICO' => [
                            'Artes Visuales, Diseño y Comunicación Digital',
                            'Arquitectura y Urbanismo',
                            'Humanidades y Expresión Cultural',
                        ],
                        'S_SOCIAL' => [
                            'Ciencias Sociales, Psicología y Educación',
                            'Desarrollo Comunitario y Trabajo Social',
                            'Ciencias de la Salud y Bienestar Colectivo',
                        ],
                        default => [
                            'Tecnologías e Ingenierías',
                            'Ciencias Económico-Administrativas',
                            'Ciencias Biológicas, Ambientales y Agropecuarias',
                        ],
                    };

                    $detalles = [
                        'perfil_resultante' => $resultado->perfil_resultante,
                        'carreras_recomendadas' => $areasUniversales,
                    ];
                } elseif ($resultado->codigo_tipo === 'IQ_LOGICO') {
                    $detalles = [
                        'clasificacion_iq' => $resultado->perfil_resultante,
                        'ci_percentil' => $resultado->percentil_estimado,
                    ];
                }

                Mail::to($persona->correo_electronico)->queue(
                    new NotificacionResultadosEvaluacionMailable(
                        nombreAspirante: $nombreCompleto,
                        curp: $curpObjetivo,
                        tipoEvaluacion: $resultado->codigo_tipo,
                        folioReferencia: $resultado->folio_evaluacion_psi,
                        detallesResultados: $detalles
                    )
                );
            }
        } catch (\Throwable $mailErr) {
            Log::warning("No fue posible encolar email de resultados para evaluación {$folioEvaluacion}: " . $mailErr->getMessage());
        }

        return $resultado;
    }

    /**
     * Procesa el inventario vocacional bajo el estándar científico RIASEC (Holland).
     * Garantiza neutralidad absoluta sin direccionar hacia carreras específicas del ITNN.
     */
    protected function procesarResultadoVocacional(EvaluacionAspirante $evaluacion): EvaluacionAspirante
    {
        $respuestas = RespuestaAspirantePsi::where('folio_evaluacion_psi', $evaluacion->folio_evaluacion_psi)
            ->get();

        if ($respuestas->isEmpty()) {
            throw new DomainException("No existen respuestas registradas para la evaluación vocacional.");
        }

        // Puntajes por dimensión RIASEC
        $puntajesAreas = [
            'R_REALISTA' => 0,
            'I_INVESTIGATIVO' => 0,
            'A_ARTISTICO' => 0,
            'S_SOCIAL' => 0,
            'E_EMPRENDEDOR' => 0,
            'C_CONVENCIONAL' => 0,
        ];

        $clavesReactivos = $respuestas->pluck('clave_reactivo_psi')->unique()->filter()->values()->all();
        $reactivosPorClave = !empty($clavesReactivos)
            ? ReactivoPsicometrico::whereIn('clave_reactivo_psi', $clavesReactivos)->get()->keyBy('clave_reactivo_psi')
            : collect();

        foreach ($respuestas as $resp) {
            $reactivo = $reactivosPorClave->get($resp->clave_reactivo_psi);
            if ($reactivo && isset($puntajesAreas[$reactivo->codigo_area])) {
                $puntajesAreas[$reactivo->codigo_area] += $resp->puntaje_asignado;
            }
        }

        // Ordenar áreas de mayor a menor afinidad
        arsort($puntajesAreas);
        $areasKeys = array_keys($puntajesAreas);

        $areaPrimariaClave = $areasKeys[0];
        $areaSecundariaClave = $areasKeys[1] ?? null;

        $areaPrimaria = AreaVocacional::where('codigo_area', $areaPrimariaClave)->first();
        $areaSecundaria = $areaSecundariaClave ? AreaVocacional::where('codigo_area', $areaSecundariaClave)->first() : null;

        $totalPuntos = array_sum($puntajesAreas);
        $promedio = round($totalPuntos / count($respuestas), 2);

        $perfilTexto = "Perfil de Intereses Vocacionales: Predominio {$areaPrimaria?->nombre}";
        if ($areaSecundaria) {
            $perfilTexto .= " con afinidad complementaria en {$areaSecundaria->nombre}";
        }

        $evaluacion->update([
            'puntaje_obtenido' => $promedio,
            'codigo_area_primaria' => $areaPrimariaClave,
            'codigo_area_secundaria' => $areaSecundariaClave,
            'perfil_resultante' => $perfilTexto,
            'fecha_finalizacion' => now(),
            'codigo_estado' => 'COMPLETADA',
        ]);

        return $evaluacion;
    }

    /**
     * Procesa la prueba opcional de CI lógico abstracto.
     */
    protected function procesarResultadoIQ(EvaluacionAspirante $evaluacion): EvaluacionAspirante
    {
        $respuestas = RespuestaAspirantePsi::where('folio_evaluacion_psi', $evaluacion->folio_evaluacion_psi)
            ->get();

        $totalReactivos = ReactivoPsicometrico::where('codigo_tipo', 'IQ_LOGICO')
            ->where('activo', true)
            ->count();

        if ($totalReactivos === 0) {
            $totalReactivos = 1;
        }

        $clavesIq = $respuestas->pluck('clave_reactivo_psi')->unique()->filter()->values()->all();
        $opcionesCorrectasMapa = !empty($clavesIq)
            ? OpcionPsicometrica::whereIn('clave_reactivo_psi', $clavesIq)
                ->where('es_correcta', true)
                ->get(['clave_reactivo_psi', 'letra_opcion'])
                ->mapWithKeys(fn ($op) => [$op->clave_reactivo_psi . '|' . strtoupper((string) $op->letra_opcion) => true])
            : collect();

        $aciertos = 0;
        foreach ($respuestas as $resp) {
            $llave = $resp->clave_reactivo_psi . '|' . strtoupper((string) $resp->letra_opcion_seleccionada);
            if ($opcionesCorrectasMapa->has($llave)) {
                $aciertos++;
            }
        }

        $tasaAciertos = ($aciertos / $totalReactivos);
        $percentil = round($tasaAciertos * 100, 2);

        // Estimación psicométrica unificada en escala percentil
        $ciEstimado = round(85 + ($tasaAciertos * 45));
        $clasificacion = match (true) {
            $ciEstimado >= 120 => "Desempeño Sobresaliente en Razonamiento Lógico-Abstracto (Percentil {$percentil}%)",
            $ciEstimado >= 110 => "Desempeño Alto en Razonamiento Lógico-Abstracto (Percentil {$percentil}%)",
            $ciEstimado >= 90  => "Desempeño Consolidado en Razonamiento Lógico-Abstracto (Percentil {$percentil}%)",
            default            => "Desempeño en Desarrollo en Razonamiento Lógico-Abstracto (Percentil {$percentil}%)",
        };

        $evaluacion->update([
            'puntaje_obtenido' => (float) $aciertos,
            'percentil_estimado' => $percentil,
            'perfil_resultante' => $clasificacion,
            'fecha_finalizacion' => now(),
            'codigo_estado' => 'COMPLETADA',
        ]);

        return $evaluacion;
    }
}
