<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * PLA-118 / PLA-153: Motor de Fusión Psicométrica Integral y Diagnóstico Vocacional (SP-Only).
 * Combina objetivamente las rondas y telemetría de "Misión Instinto", los puntajes por
 * macro-área, las evaluaciones formales (Preferencias Vocacionales RIASEC y Razonamiento Lógico)
 * y el catálogo 5FN de carreras profesionales sin fabricar etiquetas cuando el avance es 0/3.
 */
class PerfilPsicometricoIntegralService
{
    private const PESOS_NIVEL_DIFICULTAD = [
        'N1' => 1.00,
        'N2' => 1.15,
        'N3' => 1.25,
        'N4' => 1.35,
        'N5' => 1.50,
    ];

    /**
     * Catálogo universal imparcial de las 15 macro-áreas académicas y profesionales.
     */
    private const MACRO_AREAS_UNIVERSALES = [
        'MED'       => 'Medicina y Ciencias de la Salud',
        'BIO'       => 'Biotecnología y Ciencias Naturales',
        'TIERRA'    => 'Ciencias de la Tierra y Ambientales',
        'VET'       => 'Veterinaria y Zootecnia',
        'AGRO'      => 'Agronomía y Agroindustrias',
        'DER'       => 'Derecho y Gobernanza',
        'ARTE'      => 'Arte, Diseño y Humanidades',
        'ING'       => 'Ingeniería y Tecnologías STEM',
        'CIENCIA'   => 'Ciencias Exactas y Físico-Matemáticas',
        'NEG'       => 'Negocios, Gestión y Finanzas',
        'EDU'       => 'Educación y Pedagogía',
        'IND'       => 'Ingeniería Industrial y Manufactura',
        'PSI'       => 'Psicología y Ciencias de la Conducta',
        'SALUD_PUB' => 'Salud Pública y Epidemiología',
        'COM'       => 'Comunicación y Medios Digitales',
    ];

    /**
     * Mapeo imparcial de dimensiones vocacionales universales (RIASEC) hacia macro-áreas.
     */
    private const MAPA_DIMENSION_MACRO_AREAS = [
        'INVESTIGATIVO' => ['CIENCIA', 'BIO', 'MED', 'TIERRA'],
        'I_'            => ['CIENCIA', 'BIO', 'MED', 'TIERRA'],
        'REALISTA'      => ['ING', 'IND', 'AGRO', 'VET'],
        'R_'            => ['ING', 'IND', 'AGRO', 'VET'],
        'ARTISTICO'     => ['ARTE', 'COM', 'EDU'],
        'A_'            => ['ARTE', 'COM', 'EDU'],
        'SOCIAL'        => ['PSI', 'EDU', 'SALUD_PUB', 'MED'],
        'S_'            => ['PSI', 'EDU', 'SALUD_PUB', 'MED'],
        'EMPRENDEDOR'   => ['NEG', 'DER', 'COM', 'IND'],
        'E_'            => ['NEG', 'DER', 'COM', 'IND'],
        'CONVENCIONAL'  => ['NEG', 'IND', 'CIENCIA', 'ING'],
        'C_'            => ['NEG', 'IND', 'CIENCIA', 'ING'],
    ];

    /**
     * Descriptor legible del modelo RIASEC.
     */
    private const CATALOGO_RIASEC = [
        'R' => [
            'nombre'      => 'Realista (Práctico y Técnico)',
            'descripcion' => 'Preferencia por resolver problemas concretos mediante herramientas, tecnología, experimentación física y construcción tangible.',
        ],
        'I' => [
            'nombre'      => 'Investigativo (Analítico y Científico)',
            'descripcion' => 'Interés por observar fenómenos, formular hipótesis, analizar datos y comprender a profundidad cómo funcionan los sistemas.',
        ],
        'A' => [
            'nombre'      => 'Artístico (Creativo y Expresivo)',
            'descripcion' => 'Inclinación por el diseño, la comunicación visual, la innovación estética y la creación original fuera de esquemas rígidos.',
        ],
        'S' => [
            'nombre'      => 'Social (Colaborativo y de Servicio)',
            'descripcion' => 'Orientación hacia el bienestar humano, la enseñanza, el acompañamiento comunitario y la salud integral de las personas.',
        ],
        'E' => [
            'nombre'      => 'Emprendedor (Liderazgo y Gestión)',
            'descripcion' => 'Disposición para coordinar equipos, impulsar proyectos, negociar acuerdos y tomar decisiones estratégicas en organizaciones.',
        ],
        'C' => [
            'nombre'      => 'Convencional (Estructurado y Metódico)',
            'descripcion' => 'Fortaleza en el orden, la precisión numérica, el control de procesos, la calidad y el manejo confiable de información.',
        ],
    ];

    /**
     * Calcula en servidor el perfil psicométrico integral cruzando:
     * 1) Progreso ponderado + telemetría de Misión Instinto + puntajes por macro-área
     * 2) Inventario de Preferencias Vocacionales (RIASEC / VOC)
     * 3) Evaluación de Razonamiento Lógico-Abstracto (IQ)
     * 4) Catálogo 5FN de carreras profesionales orientadas por afinidad real
     */
    public function calcularPerfilIntegral(
        string $curp,
        ?string $codigoSesion = null,
        ?string $carreraJuego = null,
        ?string $macroAreaJuego = null
    ): array {
        $curpLimpia = strtoupper(trim($curp));

        $rondas = DB::table('vw_mision_instinto_progreso_rondas')
            ->where('curp_alumno', $curpLimpia)
            ->orderBy('numero_orden')
            ->get();

        // P1-3: Si no se especifica sesión, recuperar la sesión más reciente del alumno para no perder telemetría de resiliencia.
        $codigoSesionEfectiva = $codigoSesion !== null ? trim($codigoSesion) : '';
        if ($codigoSesionEfectiva === '') {
            $sesionReciente = DB::table('vw_mision_instinto_sesiones')
                ->where('curp_alumno', $curpLimpia)
                ->orderByRaw("CASE WHEN estado_sesion = 'FINALIZADA' THEN 0 ELSE 1 END")
                ->orderByDesc('fecha_inicio')
                ->first();
            $codigoSesionEfectiva = trim((string) ($sesionReciente?->codigo_sesion_juego ?? ''));
        }

        $telemetria = $codigoSesionEfectiva !== ''
            ? DB::table('vw_mision_instinto_telemetria_resumen')
                ->where('codigo_sesion_juego', $codigoSesionEfectiva)
                ->first()
            : null;

        // P1-3: Unificación de códigos de evaluaciones y estados terminales
        $evaluacionVocacional = DB::table('vw_evaluaciones_aspirantes')
            ->where('curp_alumno', $curpLimpia)
            ->whereIn('codigo_tipo', ['VOCACIONAL_RIASEC', 'RIASEC', 'VOCACIONAL', 'VOC'])
            ->whereIn('codigo_estado', ['COMPLETADA', 'FIN'])
            ->orderByDesc('fecha_finalizacion')
            ->orderByDesc('fecha_inicio')
            ->first();

        $evaluacionLogica = DB::table('vw_evaluaciones_aspirantes')
            ->where('curp_alumno', $curpLimpia)
            ->whereIn('codigo_tipo', ['IQ_LOGICO', 'IQ', 'IQ_RAVEN'])
            ->whereIn('codigo_estado', ['COMPLETADA', 'FIN'])
            ->orderByDesc('fecha_finalizacion')
            ->orderByDesc('fecha_inicio')
            ->first();

        $nivelesCompletados = [];
        $sumaPonderada = 0.0;
        $pesoTotal = 0.0;

        foreach ($rondas as $r) {
            $cod = strtoupper((string) ($r->codigo_nivel ?? 'N1'));
            $peso = self::PESOS_NIVEL_DIFICULTAD[$cod] ?? 1.0;
            $meta = max(1.0, (float) ($r->puntos_meta ?? 100));
            $puntaje = max(0.0, (float) ($r->puntaje_obtenido ?? 0));
            $ratio = min(1.25, $puntaje / $meta);

            if ((int) ($r->completado ?? 0) === 1) {
                $nivelesCompletados[] = $cod;
                $sumaPonderada += max(0.65, $ratio) * 100.0 * $peso;
            } else {
                $sumaPonderada += min(0.55, $ratio) * 100.0 * $peso;
            }
            $pesoTotal += $peso;
        }

        $tieneMision = count($nivelesCompletados) > 0;
        $tieneVocacional = $evaluacionVocacional !== null;
        $tieneLogico = $evaluacionLogica !== null;
        $pilaresCompletados = ($tieneMision ? 1 : 0) + ($tieneVocacional ? 1 : 0) + ($tieneLogico ? 1 : 0);

        // P0-6 + P1-3: Estado 0/3 honesto sin etiquetas ni macro-áreas fabricadas
        if ($pilaresCompletados === 0) {
            return $this->construirRespuestaPendiente($curpLimpia);
        }

        $scoreJuegoBase = ($tieneMision && $pesoTotal > 0)
            ? min(98.0, round($sumaPonderada / $pesoTotal, 2))
            : 0.0;

        $eventosResiliencia = (int) ($telemetria?->eventos_resiliencia ?? 0);
        $totalEventos = (int) ($telemetria?->total_eventos ?? 0);
        $bonusResiliencia = 0.0;
        if ($totalEventos >= 3) {
            $bonusResiliencia += min(3.5, round($totalEventos * 0.15, 2));
        }
        if ($eventosResiliencia > 0 && count($nivelesCompletados) > 0) {
            $bonusResiliencia += min(2.5, $eventosResiliencia * 0.8);
        }

        // Integración real de vw_perfil_macro_area_puntaje y vw_perfil_estimacion
        $catalogoMacroAreas = DB::table('vw_mision_instinto_macro_areas')
            ->orderBy('orden')
            ->get()
            ->keyBy(static fn (object $m): string => strtoupper(trim((string) ($m->clave_macro_area ?? ''))));

        $puntajesBdQuery = DB::table('vw_perfil_macro_area_puntaje')
            ->where('curp_alumno', $curpLimpia);
        if ($codigoSesionEfectiva !== '') {
            $puntajesSesion = (clone $puntajesBdQuery)
                ->where('codigo_sesion_juego', $codigoSesionEfectiva)
                ->orderByDesc('puntaje_ponderado')
                ->get();
            $puntajesMacroBd = $puntajesSesion->isNotEmpty()
                ? $puntajesSesion
                : $puntajesBdQuery->orderByDesc('actualizado_en')->orderByDesc('puntaje_ponderado')->get();
        } else {
            $puntajesMacroBd = $puntajesBdQuery->orderByDesc('actualizado_en')->orderByDesc('puntaje_ponderado')->get();
        }

        $estimacionBd = DB::table('vw_perfil_estimacion')
            ->where('curp_alumno', $curpLimpia)
            ->orderByDesc('fecha_calculo')
            ->orderByDesc('codigo_estimacion')
            ->first();

        $normalizarMacroAreaFk = static function (?string $macroBruta): ?string {
            $clave = strtoupper(trim((string) $macroBruta));
            if ($clave === '' || $clave === 'NEUTRO') {
                return null;
            }
            if (array_key_exists($clave, self::MACRO_AREAS_UNIVERSALES)) {
                return $clave;
            }
            $alias = [
                'TECH'        => 'ING',
                'TECNOLOGIA'  => 'ING',
                'ITIC'        => 'ING',
                'CIEN_EX'     => 'CIENCIA',
                'DISENO'      => 'ARTE',
                'DIS'         => 'ARTE',
                'GESTION'     => 'NEG',
                'IGEM'        => 'NEG',
                'IGE'         => 'NEG',
                'SALUD'       => 'MED',
                'NATURALEZA'  => 'BIO',
                'HUMANIDADES' => 'EDU',
                'IDCO'        => 'TIERRA',
                'IDC'         => 'TIERRA',
            ];

            return $alias[$clave] ?? null;
        };

        $pesosMacroAreas = array_fill_keys(array_keys(self::MACRO_AREAS_UNIVERSALES), 0.0);
        $puntajesRawMacro = [];

        foreach ($puntajesMacroBd as $filaMacro) {
            $claveNorm = $normalizarMacroAreaFk((string) ($filaMacro->clave_macro_area ?? ''));
            $valorMacro = (float) ($filaMacro->puntaje_ponderado ?? 0.0);
            if ($claveNorm !== null && $valorMacro > 0.0 && ! isset($puntajesRawMacro[$claveNorm])) {
                $puntajesRawMacro[$claveNorm] = $valorMacro;
                $pesosMacroAreas[$claveNorm] += $valorMacro * 0.65;
            }
        }

        if ($estimacionBd !== null) {
            $claveEst = $normalizarMacroAreaFk((string) ($estimacionBd->clave_macro_area_sugerida ?? ''));
            $afEst = (float) ($estimacionBd->porcentaje_afinidad ?? 0.0);
            if ($claveEst !== null && $afEst > 0.0) {
                $pesosMacroAreas[$claveEst] += min(18.0, $afEst * 0.18);
                if (! isset($puntajesRawMacro[$claveEst])) {
                    $puntajesRawMacro[$claveEst] = $afEst;
                }
            }
        }

        $macroJuegoNormalizada = $normalizarMacroAreaFk($macroAreaJuego ?: $carreraJuego);
        if ($tieneMision && $macroJuegoNormalizada !== null && empty($puntajesRawMacro)) {
            $pesosMacroAreas[$macroJuegoNormalizada] += $scoreJuegoBase > 0 ? ($scoreJuegoBase * 0.55) : 30.0;
        }

        // 2. Correlación imparcial con Preferencias Vocacionales (RIASEC)
        $dimensionPrimaria = strtoupper(trim((string) ($evaluacionVocacional?->codigo_area_primaria ?? '')));
        $dimensionSecundaria = strtoupper(trim((string) ($evaluacionVocacional?->codigo_area_secundaria ?? '')));
        $bonoCoherenciaVocacional = 0.0;
        $areasDimensionPrimaria = [];

        if ($tieneVocacional && $dimensionPrimaria !== '') {
            $areasDimensionPrimaria = $this->resolverMacroAreasPorDimension($dimensionPrimaria, $normalizarMacroAreaFk);
            foreach ($areasDimensionPrimaria as $idx => $claveArea) {
                $pesoVoc = max(14.0, 34.0 - ($idx * 6.5));
                $pesosMacroAreas[$claveArea] += $pesoVoc;
            }

            if ($dimensionSecundaria !== '') {
                $areasSecundarias = $this->resolverMacroAreasPorDimension($dimensionSecundaria, $normalizarMacroAreaFk);
                foreach ($areasSecundarias as $idx => $claveAreaSec) {
                    $pesoSec = max(6.0, 16.0 - ($idx * 4.0));
                    $pesosMacroAreas[$claveAreaSec] += $pesoSec;
                }
            }

            $anclaMacro = ! empty($puntajesRawMacro)
                ? (string) array_key_first($puntajesRawMacro)
                : $macroJuegoNormalizada;
            if ($anclaMacro !== null && in_array($anclaMacro, $areasDimensionPrimaria, true)) {
                $bonoCoherenciaVocacional = 8.0;
            }
        }

        // 3. Evaluación de Razonamiento Lógico-Abstracto
        $indiceLogico = null;
        $percentilLogico = $evaluacionLogica?->percentil_estimado !== null
            ? (float) $evaluacionLogica->percentil_estimado
            : null;

        if ($evaluacionLogica !== null && $percentilLogico !== null) {
            $indiceLogico = round(85.0 + ((min(100.0, max(0.0, $percentilLogico)) / 100.0) * 45.0), 2);
        } elseif ($evaluacionLogica !== null && ! empty($evaluacionLogica->perfil_resultante)
            && preg_match('/(?:Percentil|P)\s*(\d+(?:\.\d+)?)/i', (string) $evaluacionLogica->perfil_resultante, $mLog)) {
            $percentilLogico = min(100.0, max(0.0, (float) $mLog[1]));
            $indiceLogico = round(85.0 + ($percentilLogico / 100.0) * 45.0, 2);
        } elseif ($evaluacionLogica?->puntaje_obtenido !== null) {
            $puntajeBruto = (float) $evaluacionLogica->puntaje_obtenido;
            if ($puntajeBruto <= 35.0) {
                $percentilLogico = round(min(99.0, max(10.0, ($puntajeBruto / 15.0) * 100.0)), 1);
                $indiceLogico = round(85.0 + min(1.0, $puntajeBruto / 15.0) * 45.0, 2);
            } else {
                $indiceLogico = min(135.0, max(70.0, $puntajeBruto));
                $percentilLogico = round(min(99.0, max(5.0, (($indiceLogico - 85.0) / 45.0) * 100.0)), 1);
            }
        }

        $bonoCognitivo = 0.0;
        if ($indiceLogico !== null) {
            $bonoCognitivo = min(10.0, max(2.0, round(($indiceLogico - 80.0) / 5.0, 2)));
        }

        // Si únicamente se completó Razonamiento Lógico (1/3), evitar pesos 0 en todas las áreas
        if (max($pesosMacroAreas) <= 0.0 && $tieneLogico) {
            $factorLogico = max(0.5, ($percentilLogico ?? 60.0) / 100.0);
            $pesosMacroAreas['CIENCIA'] += round(28.0 * $factorLogico, 2);
            $pesosMacroAreas['ING'] += round(26.0 * $factorLogico, 2);
            $pesosMacroAreas['IND'] += round(22.0 * $factorLogico, 2);
        }

        arsort($pesosMacroAreas);
        $macroAreaDominante = (string) array_key_first($pesosMacroAreas);
        $pesoDominante = (float) ($pesosMacroAreas[$macroAreaDominante] ?? 0.0);
        if ($pesoDominante <= 0.0) {
            $macroAreaDominante = $macroJuegoNormalizada ?? 'ING';
        }

        $catalogoDom = $catalogoMacroAreas->get($macroAreaDominante);
        $nombreMacroArea = is_string($catalogoDom?->nombre ?? null) && trim((string) $catalogoDom->nombre) !== ''
            ? trim((string) $catalogoDom->nombre)
            : (self::MACRO_AREAS_UNIVERSALES[$macroAreaDominante] ?? $macroAreaDominante);

        // 4. Afinidad integral ponderada (0 - 99.5)
        $basePonderada = $tieneMision
            ? ($scoreJuegoBase * 0.65)
            : (($tieneVocacional ? 46.0 : 34.0));
        $refuerzoClasico = ($tieneVocacional ? 22.0 : 0.0) + $bonoCoherenciaVocacional + $bonoCognitivo + $bonusResiliencia;
        $afinidadCalculada = round(min(99.5, max(20.0, $basePonderada + $refuerzoClasico)), 1);
        if (! empty($puntajesRawMacro) && isset($puntajesRawMacro[$macroAreaDominante])) {
            $afinidadFinal = round(min(99.5, max(20.0, ($puntajesRawMacro[$macroAreaDominante] * 0.55) + ($afinidadCalculada * 0.45))), 1);
        } else {
            $afinidadFinal = $afinidadCalculada;
        }

        // 5. Dimensiones del radar normalizado (0 - 100, sin piso artificial 65)
        $dimLogica = $tieneLogico
            ? round(min(100.0, max(0.0, $percentilLogico ?? (($indiceLogico - 85.0) / 45.0) * 100.0)), 1)
            : 0.0;

        $dimVocacional = $this->calcularClaridadVocacionalNormalizada($evaluacionVocacional);
        $dimEscenarios = $tieneMision ? round(min(100.0, max(0.0, $scoreJuegoBase)), 1) : 0.0;

        $totalEscenarios = max(count($rondas), count($nivelesCompletados));
        $dimResiliencia = ($tieneMision || $eventosResiliencia > 0) && $totalEscenarios > 0
            ? round(min(100.0, ($eventosResiliencia / max(1, $totalEscenarios)) * 100.0), 1)
            : 0.0;

        $dimConsistencia = $this->calcularConsistenciaPerfil(
            $pilaresCompletados,
            $tieneVocacional,
            $tieneLogico,
            $tieneMision,
            $macroAreaDominante,
            $areasDimensionPrimaria,
            $dimEscenarios,
            $dimLogica,
            $dimVocacional
        );

        $radarNormalizado = [
            $dimLogica,
            $dimVocacional,
            $dimEscenarios,
            $dimResiliencia,
            $dimConsistencia,
        ];

        $radarDimensiones = [
            ['etiqueta' => 'Razonamiento Lógico', 'valor' => $dimLogica],
            ['etiqueta' => 'Claridad Vocacional', 'valor' => $dimVocacional],
            ['etiqueta' => 'Desempeño en Escenarios', 'valor' => $dimEscenarios],
            ['etiqueta' => 'Resiliencia y Adaptación', 'valor' => $dimResiliencia],
            ['etiqueta' => 'Consistencia del Perfil', 'valor' => $dimConsistencia],
        ];

        // 6. Top 3 Macro-Áreas
        $topMacroAreas = $this->construirTopMacroAreas(
            $pesosMacroAreas,
            $puntajesRawMacro,
            $catalogoMacroAreas,
            $afinidadFinal,
            $areasDimensionPrimaria
        );

        // 7. Arquetipos conductuales (solo cuando hay evidencia en Misión Instinto)
        $arquetipos = ($tieneMision || $totalEventos > 0)
            ? $this->inferirArquetiposConductuales($rondas, $telemetria, $indiceLogico, $dimensionPrimaria)
            : [
                'arquetipo_principal'  => null,
                'arquetipo_secundario' => null,
                'arquetipo_terciario'  => null,
                'top3'                 => [],
                'fortalezas'           => [],
                'areas_a_explorar'     => [],
                'nivel_confianza'      => 'SIN_EVIDENCIA',
                'rondas_completadas'   => 0,
                'latencia_promedio_ms' => 0,
                'guion_conversacion'   => '',
                'ruta_no_universitaria'=> '',
            ];

        // 8. Perfil RIASEC, fortalezas clave, áreas de oportunidad y recomendaciones concretas de carrera
        $perfilRiasecDetalle = $this->construirDetalleRiasec($evaluacionVocacional, $dimensionPrimaria, $dimensionSecundaria);
        $fortalezasClave = $this->construirFortalezasClave(
            $tieneLogico,
            $dimLogica,
            $tieneVocacional,
            $perfilRiasecDetalle,
            $tieneMision,
            $arquetipos,
            $nombreMacroArea
        );
        $areasOportunidad = $this->construirAreasOportunidad(
            $tieneVocacional,
            $tieneLogico,
            $tieneMision,
            $dimResiliencia,
            $dimConsistencia,
            $arquetipos
        );

        $carrerasRecomendadas = $this->obtenerCarrerasRecomendadas(
            $topMacroAreas,
            $perfilRiasecDetalle,
            $tieneMision,
            $tieneVocacional,
            $tieneLogico
        );

        $fuentes = [];
        if ($tieneMision) {
            $fuentes[] = 'Misión Instinto (' . count($nivelesCompletados) . ' escenarios superados)';
        }
        if ($tieneVocacional) {
            $nombreRiasec = $perfilRiasecDetalle['nombre_primario'] ?? $dimensionPrimaria;
            $fuentes[] = 'Preferencias Vocacionales (' . $nombreRiasec . ')';
        }
        if ($tieneLogico) {
            $percentilTexto = $percentilLogico !== null ? 'P' . round($percentilLogico, 0) : round((float) $indiceLogico);
            $fuentes[] = 'Razonamiento Lógico-Abstracto (' . $percentilTexto . ')';
        }

        $estadoDiagnostico = $pilaresCompletados >= 3 ? 'COMPLETO' : 'PARCIAL';
        $textoCualitativoBd = trim((string) ($estimacionBd?->analisis_cualitativo ?? ''));
        $diagnostico = sprintf(
            'Perfil integrado (%d/3 fuentes: %s). Mayor afinidad vocacional con %s (%.1f%%).%s',
            $pilaresCompletados,
            implode(' + ', $fuentes),
            $nombreMacroArea,
            $afinidadFinal,
            $textoCualitativoBd !== '' ? ' ' . $textoCualitativoBd : ''
        );

        $rutaSiguientePaso = $this->construirRutaSiguientePaso(
            $pilaresCompletados,
            $tieneVocacional,
            $tieneLogico,
            $tieneMision,
            $nombreMacroArea,
            $carrerasRecomendadas
        );

        return [
            'curp'                    => $curpLimpia,
            'estado_diagnostico'      => $estadoDiagnostico,
            'pilares_completados'     => $pilaresCompletados,
            'carrera_recomendada'     => 'NEUTRO',
            'nombre_carrera_itnn'     => null,
            'macro_area'              => $macroAreaDominante,
            'nombre_macro_area'       => $nombreMacroArea,
            'afinidad_integral'       => $afinidadFinal,
            'puntaje_juego_ponderado' => $scoreJuegoBase,
            'niveles_completados'     => $nivelesCompletados,
            'riasec_primario'         => $dimensionPrimaria !== '' ? $dimensionPrimaria : null,
            'dimension_vocacional'    => $dimensionPrimaria !== '' ? $dimensionPrimaria : null,
            'perfil_riasec_detalle'   => $perfilRiasecDetalle,
            'ci_estimado'             => $indiceLogico !== null ? round($indiceLogico) : null,
            'resolucion_practica'     => $indiceLogico !== null ? round($indiceLogico) : null,
            'percentil_resolucion'    => $percentilLogico,
            'percentil_ci'            => $percentilLogico,
            'resiliencia_eventos'     => $eventosResiliencia,
            'fuentes_usadas'          => $fuentes,
            'diagnostico_integral'    => $diagnostico,
            'radar_normalizado'       => $radarNormalizado,
            'radar_dimensiones'       => $radarDimensiones,
            'top_macro_areas'         => $topMacroAreas,
            'fortalezas_clave'        => $fortalezasClave,
            'areas_oportunidad'       => $areasOportunidad,
            'carreras_recomendadas'   => $carrerasRecomendadas,
            'ruta_siguiente_paso'     => $rutaSiguientePaso,
            'arquetipos'              => $arquetipos,
        ];
    }

    /**
     * Infiere de forma no etiquetadora los 5 arquetipos conductuales del PDF Rector
     * (Iterador rápido, Explorador sistemático, Preciso bajo presión, Intuitivo calibrado, Adaptador flexible).
     *
     * @param iterable<int, object> $rondas
     */
    public function inferirArquetiposConductuales(
        iterable $rondas,
        ?object $telemetria,
        ?float $ciEstimado = null,
        string $riasecPrimaria = ''
    ): array {
        $rondasLista = [];
        $rondasCompletadas = 0;
        $sumaRatios = 0.0;

        foreach ($rondas as $r) {
            $rondasLista[] = $r;
            if ((int) ($r->completado ?? 0) === 1) {
                $rondasCompletadas++;
            }
            $meta = max(1.0, (float) ($r->puntos_meta ?? 100));
            $sumaRatios += min(1.2, max(0.0, (float) ($r->puntaje_obtenido ?? 0)) / $meta);
        }

        $totalEventos = (int) ($telemetria?->total_eventos ?? 0);
        if ($rondasCompletadas === 0 && $totalEventos === 0 && $ciEstimado === null && trim($riasecPrimaria) === '') {
            return [
                'top3'                 => [],
                'arquetipo_principal'  => null,
                'arquetipo_secundario' => null,
                'arquetipo_terciario'  => null,
                'nivel_confianza'      => 'SIN_EVIDENCIA',
                'rondas_completadas'   => 0,
                'latencia_promedio_ms' => 0,
                'fortalezas'           => [],
                'areas_a_explorar'     => [],
                'guion_conversacion'   => '',
                'ruta_no_universitaria'=> '',
            ];
        }

        $latenciaMs = (int) round((float) ($telemetria?->latencia_promedio_ms ?? 4500));
        $eventosResiliencia = (int) ($telemetria?->eventos_resiliencia ?? 0);
        $totalRondas = count($rondasLista);
        $desempenoMedio = $rondasCompletadas > 0 ? ($sumaRatios / max(1, $totalRondas)) : 0.6;

        $puntajesArq = [
            'Iterador rápido'       => 20.0 + ($latenciaMs > 0 && $latenciaMs < 4000 ? 38.0 : 12.0) + min(25.0, $eventosResiliencia * 7.0),
            'Explorador sistemático'=> 22.0 + ($latenciaMs >= 4000 && $latenciaMs <= 9500 ? 30.0 : 14.0) + ($totalEventos >= 8 ? 18.0 : 6.0),
            'Preciso bajo presión'  => 18.0 + ($desempenoMedio >= 0.85 ? 36.0 : 14.0) + ($ciEstimado !== null && $ciEstimado >= 105 ? 16.0 : 4.0),
            'Intuitivo calibrado'   => 20.0 + ($latenciaMs > 0 && $latenciaMs < 4500 ? 28.0 : 10.0) + ($riasecPrimaria !== '' ? 16.0 : 6.0),
            'Adaptador flexible'    => 20.0 + ($rondasCompletadas >= 3 ? 28.0 : 12.0) + min(24.0, $eventosResiliencia * 8.0),
        ];

        $sumaTotal = max(1.0, array_sum($puntajesArq));
        arsort($puntajesArq);

        $top3 = [];
        $idx = 0;
        foreach ($puntajesArq as $nombre => $valor) {
            if ($idx >= 3) {
                break;
            }
            $top3[] = [
                'nombre'       => $nombre,
                'probabilidad' => round(($valor / $sumaTotal) * 100.0, 2),
            ];
            $idx++;
        }

        $confianza = match (true) {
            $rondasCompletadas >= 4 => 'ALTO',
            $rondasCompletadas >= 2 => 'MEDIO',
            default                 => 'BAJO',
        };

        $principal = $top3[0]['nombre'] ?? 'Explorador sistemático';
        $secundario = $top3[1]['nombre'] ?? null;
        $terciario = $top3[2]['nombre'] ?? null;

        $fortalezas = match ($principal) {
            'Iterador rápido'        => ['Agilidad para ensayar prototipos y corregir sobre la marcha', 'Baja parálisis ante incertidumbre inicial', 'Alta iniciativa para validar hipótesis tempranas'],
            'Preciso bajo presión'   => ['Estabilidad atencional frente a temporizadores estrictos', 'Control de errores bajo restricción de tiempo', 'Razonamiento estructurado secuencial'],
            'Intuitivo calibrado'    => ['Detección temprana de patrones visuales y espaciales', 'Síntesis rápida con mínima latencia decisoria', 'Equilibrio entre intuición y ajuste'],
            'Adaptador flexible'     => ['Reorganización efectiva cuando cambia el escenario del reto', 'Disposición para combinar enfoques interdisciplinarios', 'Recuperación resiliente posterior al fallo'],
            default                  => ['Exploración metódica de alternativas antes de comprometer recursos', 'Uso consciente de retroalimentación del entorno', 'Equilibrio sostenible entre tiempo y precisión'],
        };

        $areasExplorar = [
            'Contrastar decisiones rápidas con validación documental antes de entregas críticas',
            'Integrar perspectivas técnicas con impacto comunitario y gestión operativa en equipo',
        ];

        $guionConversacion = "Exploremos cómo te sentiste cuando cambiaron las condiciones del reto: ¿qué señal notaste primero y qué alternativa consideraste antes de decidir? "
            . "Esta conversación orienta intereses en evolución, sin etiquetas ni veredictos cerrados.";

        $rutaNoUniversitaria = $principal === 'Iterador rápido' || $principal === 'Preciso bajo presión'
            ? 'Certificación Técnica en Automatización Industrial, Soporte de Redes o Mantenimiento de Sistemas Productivos (TSU / Trayecto Dual EMS)'
            : 'Especialización Técnica en Gestión Comunitaria, Análisis de Datos Operativos o Coordinación de Proyectos Regionales (TSU / Trayecto Dual EMS)';

        return [
            'top3'                 => $top3,
            'arquetipo_principal'  => $principal,
            'arquetipo_secundario' => $secundario,
            'arquetipo_terciario'  => $terciario,
            'nivel_confianza'      => $confianza,
            'rondas_completadas'   => $rondasCompletadas,
            'latencia_promedio_ms' => $latenciaMs,
            'fortalezas'           => $fortalezas,
            'areas_a_explorar'     => $areasExplorar,
            'guion_conversacion'   => $guionConversacion,
            'ruta_no_universitaria'=> $rutaNoUniversitaria,
        ];
    }

    /**
     * Genera el comparativo grupal para el Panel Orientador aplicando estricto aislamiento
     * Sandbox vs. Producción (P0-6) y umbral de privacidad (n >= 10).
     */
    public function obtenerAnaliticaGrupoOrientador(?string $clavePlantel = null, bool $esSandbox = false): array
    {
        $query = DB::table('vw_orientador_arquetipos')
            ->where('es_sandbox', $esSandbox ? 1 : 0);

        if (! empty($clavePlantel)) {
            $query->where('clave_plantel', strtoupper(trim($clavePlantel)));
        }

        $registros = $query->limit(500)->get();
        $n = $registros->count();

        if ($n < 10) {
            return [
                'privacidad_protegida' => true,
                'n_muestra'            => $n,
                'umbral_requerido'     => 10,
                'mensaje'              => "Comparativa grupal e individual oculta por protección de privacidad y confidencialidad de datos personales (muestra actual n={$n}; se requieren al menos n >= 10 perfiles completados).",
                'distribucion'         => [],
                'macro_areas'          => [],
            ];
        }

        $conteosArq = [];
        $conteosMacro = [];

        foreach ($registros as $reg) {
            $arq = trim((string) ($reg->arquetipo_1 ?? ''));
            if ($arq !== '') {
                $conteosArq[$arq] = ($conteosArq[$arq] ?? 0) + 1;
            }
            $macroNombre = trim((string) ($reg->nombre_macro_area_sugerida ?? ''));
            if ($macroNombre !== '') {
                $conteosMacro[$macroNombre] = ($conteosMacro[$macroNombre] ?? 0) + 1;
            }
        }
        arsort($conteosArq);
        arsort($conteosMacro);

        $distribucion = [];
        foreach ($conteosArq as $arq => $cant) {
            $distribucion[] = [
                'arquetipo'  => $arq,
                'cantidad'   => $cant,
                'porcentaje' => round(($cant / $n) * 100.0, 1),
            ];
        }

        $macroAreas = [];
        foreach ($conteosMacro as $macro => $cant) {
            $macroAreas[] = [
                'macro_area' => $macro,
                'cantidad'   => $cant,
                'porcentaje' => round(($cant / $n) * 100.0, 1),
            ];
        }

        return [
            'privacidad_protegida' => false,
            'n_muestra'            => $n,
            'umbral_requerido'     => 10,
            'mensaje'              => "Distribución conductual y vocacional agregada sobre n={$n} participantes únicos (libre de etiquetas deterministas).",
            'distribucion'         => $distribucion,
            'macro_areas'          => $macroAreas,
        ];
    }

    /**
     * Respuesta honesta cuando el alumno tiene 0/3 fuentes completadas.
     *
     * @return array<string, mixed>
     */
    private function construirRespuestaPendiente(string $curpLimpia): array
    {
        return [
            'curp'                    => $curpLimpia,
            'estado_diagnostico'      => 'PENDIENTE',
            'pilares_completados'     => 0,
            'carrera_recomendada'     => 'NEUTRO',
            'nombre_carrera_itnn'     => null,
            'macro_area'              => null,
            'nombre_macro_area'       => null,
            'afinidad_integral'       => 0.0,
            'puntaje_juego_ponderado' => 0.0,
            'niveles_completados'     => [],
            'riasec_primario'         => null,
            'dimension_vocacional'    => null,
            'perfil_riasec_detalle'   => null,
            'ci_estimado'             => null,
            'resolucion_practica'     => null,
            'percentil_resolucion'    => null,
            'percentil_ci'            => null,
            'resiliencia_eventos'     => 0,
            'fuentes_usadas'          => [],
            'diagnostico_integral'    => 'Aún no cuentas con evaluaciones completadas (0/3 fuentes). Completa Misión Instinto, tu Test de Preferencias Vocacionales o el Desafío de Razonamiento Lógico para generar un diagnóstico real basado en tu desempeño.',
            'radar_normalizado'       => [0.0, 0.0, 0.0, 0.0, 0.0],
            'radar_dimensiones'       => [
                ['etiqueta' => 'Razonamiento Lógico', 'valor' => 0.0],
                ['etiqueta' => 'Claridad Vocacional', 'valor' => 0.0],
                ['etiqueta' => 'Desempeño en Escenarios', 'valor' => 0.0],
                ['etiqueta' => 'Resiliencia y Adaptación', 'valor' => 0.0],
                ['etiqueta' => 'Consistencia del Perfil', 'valor' => 0.0],
            ],
            'top_macro_areas'         => [],
            'fortalezas_clave'        => [],
            'areas_oportunidad'       => [],
            'carreras_recomendadas'   => [],
            'ruta_siguiente_paso'     => 'Completa al menos una de las tres exploraciones (Preferencias Vocacionales, Razonamiento Lógico o Misión Instinto) para desbloquear tu mapa de fortalezas y recomendaciones de carreras.',
            'arquetipos'              => [
                'arquetipo_principal'  => null,
                'arquetipo_secundario' => null,
                'arquetipo_terciario'  => null,
                'top3'                 => [],
                'fortalezas'           => [],
                'areas_a_explorar'     => [],
                'nivel_confianza'      => 'SIN_EVIDENCIA',
                'rondas_completadas'   => 0,
                'latencia_promedio_ms' => 0,
                'guion_conversacion'   => '',
                'ruta_no_universitaria'=> '',
            ],
        ];
    }

    /**
     * Resuelve las macro-áreas asociadas a un código de dimensión vocacional RIASEC.
     *
     * @param callable(?string): ?string $normalizarMacroAreaFk
     * @return list<string>
     */
    private function resolverMacroAreasPorDimension(string $dimension, callable $normalizarMacroAreaFk): array
    {
        foreach (self::MAPA_DIMENSION_MACRO_AREAS as $patron => $listaAreas) {
            if (str_contains($dimension, $patron) || str_starts_with($dimension, $patron)) {
                return $listaAreas;
            }
        }

        $areaDirecta = $normalizarMacroAreaFk($dimension);

        return $areaDirecta !== null ? [$areaDirecta] : ['CIENCIA', 'EDU'];
    }

    /**
     * Normaliza la claridad vocacional (0 - 100) directamente desde los puntajes reales, sin piso artificial 65.
     */
    private function calcularClaridadVocacionalNormalizada(?object $evaluacionVocacional): float
    {
        if ($evaluacionVocacional === null) {
            return 0.0;
        }

        $percentil = $evaluacionVocacional->percentil_estimado !== null
            ? (float) $evaluacionVocacional->percentil_estimado
            : null;
        if ($percentil !== null && $percentil > 0.0) {
            return round(min(100.0, max(0.0, $percentil)), 1);
        }

        if ($evaluacionVocacional->puntaje_obtenido !== null) {
            $puntaje = (float) $evaluacionVocacional->puntaje_obtenido;
            if ($puntaje <= 5.0) {
                return round(min(100.0, max(0.0, ($puntaje / 5.0) * 100.0)), 1);
            }

            return round(min(100.0, max(0.0, $puntaje)), 1);
        }

        return ! empty($evaluacionVocacional->codigo_area_primaria) ? 55.0 : 0.0;
    }

    /**
     * Calcula la consistencia del perfil cruzando la convergencia entre fuentes reales (0 - 100).
     *
     * @param list<string> $areasDimensionPrimaria
     */
    private function calcularConsistenciaPerfil(
        int $pilaresCompletados,
        bool $tieneVocacional,
        bool $tieneLogico,
        bool $tieneMision,
        string $macroAreaDominante,
        array $areasDimensionPrimaria,
        float $dimEscenarios,
        float $dimLogica,
        float $dimVocacional
    ): float {
        if ($pilaresCompletados <= 1) {
            $valorUnico = max($dimEscenarios, $dimLogica, $dimVocacional);

            return round(min(60.0, max(25.0, $valorUnico * 0.55)), 1);
        }

        $base = $pilaresCompletados >= 3 ? 58.0 : 44.0;
        if ($tieneVocacional && in_array($macroAreaDominante, $areasDimensionPrimaria, true)) {
            $base += 22.0;
        } elseif ($tieneVocacional) {
            $base += 8.0;
        }

        if ($tieneLogico && $tieneMision) {
            $diferencia = abs($dimLogica - $dimEscenarios);
            $base += max(4.0, 18.0 - ($diferencia * 0.2));
        } elseif ($tieneLogico && $tieneVocacional) {
            $base += 14.0;
        }

        return round(min(100.0, max(20.0, $base)), 1);
    }

    /**
     * Construye el Top 3 de macro-áreas con porcentaje normalizado y explicación en español claro.
     *
     * @param array<string, float> $pesosMacroAreas
     * @param array<string, float> $puntajesRawMacro
     * @param \Illuminate\Support\Collection<string, object> $catalogoMacroAreas
     * @param list<string> $areasDimensionPrimaria
     * @return list<array<string, mixed>>
     */
    private function construirTopMacroAreas(
        array $pesosMacroAreas,
        array $puntajesRawMacro,
        \Illuminate\Support\Collection $catalogoMacroAreas,
        float $afinidadFinal,
        array $areasDimensionPrimaria
    ): array {
        $filtradas = array_filter($pesosMacroAreas, static fn (float $v): bool => $v > 0.0);
        if ($filtradas === []) {
            return [];
        }

        $maxPeso = max($filtradas);
        $top = [];
        $rank = 0;

        foreach ($filtradas as $clave => $peso) {
            if ($rank >= 3) {
                break;
            }
            $cat = $catalogoMacroAreas->get($clave);
            $nombre = trim((string) ($cat?->nombre ?? (self::MACRO_AREAS_UNIVERSALES[$clave] ?? $clave)));
            $descCatalogo = trim((string) ($cat?->descripcion ?? ''));

            if (isset($puntajesRawMacro[$clave]) && $rank === 0) {
                $afinidadArea = $afinidadFinal;
            } elseif (isset($puntajesRawMacro[$clave])) {
                $afinidadArea = round(min(97.0, max(35.0, (float) $puntajesRawMacro[$clave])), 1);
            } else {
                $ratio = $maxPeso > 0.0 ? ($peso / $maxPeso) : 0.7;
                $afinidadArea = round(min(96.0, max(30.0, $afinidadFinal * (0.72 + (0.28 * $ratio)))), 1);
            }

            $coincideRiasec = in_array($clave, $areasDimensionPrimaria, true);
            $explicacion = $descCatalogo !== ''
                ? $descCatalogo . ($coincideRiasec ? ' Coincide directamente con tu interés vocacional principal.' : '')
                : 'Área alineada con tu desempeño en escenarios prácticos e intereses evaluados.';

            $top[] = [
                'clave_macro_area' => $clave,
                'nombre'           => $nombre,
                'afinidad_pct'     => $afinidadArea,
                'explicacion'      => $explicacion,
            ];
            $rank++;
        }

        return $top;
    }

    /**
     * Construye el descriptor comprensible del perfil RIASEC cuando existe evaluación vocacional.
     *
     * @return array<string, mixed>|null
     */
    private function construirDetalleRiasec(
        ?object $evaluacionVocacional,
        string $dimensionPrimaria,
        string $dimensionSecundaria
    ): ?array {
        if ($evaluacionVocacional === null || $dimensionPrimaria === '') {
            return null;
        }

        $extraerLetra = static function (string $cod): ?string {
            $limpio = strtoupper(trim($cod));
            if ($limpio === '') {
                return null;
            }
            $inicial = substr($limpio, 0, 1);

            return array_key_exists($inicial, self::CATALOGO_RIASEC) ? $inicial : null;
        };

        $letra1 = $extraerLetra($dimensionPrimaria) ?? 'I';
        $letra2 = $extraerLetra($dimensionSecundaria);
        $info1 = self::CATALOGO_RIASEC[$letra1];
        $info2 = $letra2 !== null ? self::CATALOGO_RIASEC[$letra2] : null;

        return [
            'codigo_primario'   => $dimensionPrimaria,
            'letra_primaria'    => $letra1,
            'nombre_primario'   => $info1['nombre'],
            'codigo_secundario' => $dimensionSecundaria !== '' ? $dimensionSecundaria : null,
            'letra_secundaria'  => $letra2,
            'nombre_secundario' => $info2['nombre'] ?? null,
            'descripcion'       => $info1['descripcion'],
            'perfil_resultante' => trim((string) ($evaluacionVocacional->perfil_resultante ?? '')),
        ];
    }

    /**
     * Deriva fortalezas clave específicas desde las fuentes reales completadas.
     *
     * @param array<string, mixed>|null $perfilRiasecDetalle
     * @param array<string, mixed> $arquetipos
     * @return list<string>
     */
    private function construirFortalezasClave(
        bool $tieneLogico,
        float $dimLogica,
        bool $tieneVocacional,
        ?array $perfilRiasecDetalle,
        bool $tieneMision,
        array $arquetipos,
        string $nombreMacroArea
    ): array {
        $lista = [];

        if ($tieneMision && ! empty($arquetipos['fortalezas'])) {
            foreach (array_slice((array) $arquetipos['fortalezas'], 0, 2) as $f) {
                $lista[] = (string) $f;
            }
        }

        if ($tieneVocacional && $perfilRiasecDetalle !== null) {
            $lista[] = sprintf(
                'Orientación vocacional definida hacia el perfil %s, con afinidad directa hacia %s.',
                $perfilRiasecDetalle['nombre_primario'],
                $nombreMacroArea
            );
        }

        if ($tieneLogico) {
            $nivelTexto = $dimLogica >= 80.0 ? 'sobresaliente' : ($dimLogica >= 55.0 ? 'sólida' : 'en consolidación');
            $lista[] = sprintf(
                'Capacidad de razonamiento lógico-abstracto %s (percentil P%.0f en evaluación estructurada).',
                $nivelTexto,
                $dimLogica
            );
        }

        return array_values(array_unique(array_slice($lista, 0, 4)));
    }

    /**
     * Identifica áreas de oportunidad reales según pilares faltantes o dimensiones con margen de mejora.
     *
     * @param array<string, mixed> $arquetipos
     * @return list<string>
     */
    private function construirAreasOportunidad(
        bool $tieneVocacional,
        bool $tieneLogico,
        bool $tieneMision,
        float $dimResiliencia,
        float $dimConsistencia,
        array $arquetipos
    ): array {
        $oportunidades = [];

        if (! $tieneVocacional) {
            $oportunidades[] = 'Completa el Test de Preferencias Vocacionales para afinar qué carreras se alinean con tus intereses diarios.';
        }
        if (! $tieneLogico) {
            $oportunidades[] = 'Realiza el Desafío de Razonamiento Lógico para incorporar tu agilidad analítica al mapa de fortalezas.';
        }
        if (! $tieneMision) {
            $oportunidades[] = 'Juega Misión Instinto para evaluar tu estilo de toma de decisiones y adaptación ante imprevistos.';
        }
        if ($tieneMision && $dimResiliencia < 50.0) {
            $oportunidades[] = 'Fortalecer estrategias de recuperación y ajuste de plan cuando cambian las condiciones de un problema.';
        }
        if ($dimConsistencia < 65.0 && $tieneVocacional && $tieneMision) {
            $oportunidades[] = 'Contrastar tus intereses declarados con retos prácticos de las macro-áreas secundarias antes de decidir carrera.';
        }

        if (count($oportunidades) < 2 && ! empty($arquetipos['areas_a_explorar'])) {
            foreach ((array) $arquetipos['areas_a_explorar'] as $extra) {
                $oportunidades[] = (string) $extra;
                if (count($oportunidades) >= 2) {
                    break;
                }
            }
        }

        return array_values(array_slice($oportunidades, 0, 3));
    }

    /**
     * Cruza el perfil del alumno contra `vw_catalogo_carreras_orientacion` (48 carreras en 15 macro-áreas)
     * para proponer de 4 a 6 carreras profesionales/TSU concretas sin sesgo institucional.
     *
     * @param list<array<string, mixed>> $topMacroAreas
     * @param array<string, mixed>|null $perfilRiasecDetalle
     * @return list<array<string, mixed>>
     */
    private function obtenerCarrerasRecomendadas(
        array $topMacroAreas,
        ?array $perfilRiasecDetalle,
        bool $tieneMision,
        bool $tieneVocacional,
        bool $tieneLogico
    ): array {
        if ($topMacroAreas === []) {
            return [];
        }

        $clavesTop = array_column($topMacroAreas, 'clave_macro_area');
        $mapaAfinidadMacro = [];
        foreach ($topMacroAreas as $idx => $tm) {
            $mapaAfinidadMacro[(string) $tm['clave_macro_area']] = [
                'rank'        => $idx,
                'afinidad'    => (float) $tm['afinidad_pct'],
                'nombre'      => (string) $tm['nombre'],
            ];
        }

        $catalogo = DB::table('vw_catalogo_carreras_orientacion')
            ->where('activa', 1)
            ->whereIn('clave_macro_area', $clavesTop)
            ->get();

        if ($catalogo->isEmpty()) {
            return [];
        }

        $letra1 = $perfilRiasecDetalle['letra_primaria'] ?? null;
        $letra2 = $perfilRiasecDetalle['letra_secundaria'] ?? null;

        $candidatas = [];
        foreach ($catalogo as $c) {
            $claveMacro = strtoupper(trim((string) ($c->clave_macro_area ?? '')));
            $metaMacro = $mapaAfinidadMacro[$claveMacro] ?? ['rank' => 2, 'afinidad' => 60.0, 'nombre' => (string) ($c->nombre_macro_area ?? $claveMacro)];
            $riasecCarrera = strtoupper(trim((string) ($c->afinidad_riasec ?? '')));
            $tokensRiasec = array_values(array_filter(array_map('trim', explode(',', $riasecCarrera))));

            $bonoRiasec = 0.0;
            $coincideLetra1 = $letra1 !== null && in_array($letra1, $tokensRiasec, true);
            $coincideLetra2 = $letra2 !== null && in_array($letra2, $tokensRiasec, true);
            if ($coincideLetra1) {
                $bonoRiasec += ($tokensRiasec[0] ?? '') === $letra1 ? 6.0 : 4.0;
            }
            if ($coincideLetra2) {
                $bonoRiasec += 2.5;
            }

            $penalizacionRank = $metaMacro['rank'] * 5.5;
            $afinidadCarrera = round(min(99.0, max(45.0, $metaMacro['afinidad'] - $penalizacionRank + $bonoRiasec)), 1);

            $motivos = [];
            $motivos[] = sprintf('Alineada con tu macro-área #%d (%s)', $metaMacro['rank'] + 1, $metaMacro['nombre']);
            if ($tieneVocacional && ($coincideLetra1 || $coincideLetra2)) {
                $motivos[] = 'compatible con tu perfil vocacional ' . ($perfilRiasecDetalle['nombre_primario'] ?? '');
            }
            if ($tieneLogico) {
                $motivos[] = 'aprovecha tu perfil de razonamiento analítico';
            }
            if ($tieneMision && $metaMacro['rank'] === 0) {
                $motivos[] = 'respaldada por tu desempeño en escenarios prácticos';
            }

            $candidatas[] = [
                'codigo_carrera'    => (string) $c->codigo_carrera,
                'nombre_carrera'    => (string) $c->nombre_carrera,
                'nivel_formativo'   => (string) ($c->nombre_nivel_formativo ?? $c->codigo_nivel_formativo),
                'clave_macro_area'  => $claveMacro,
                'nombre_macro_area' => (string) ($c->nombre_macro_area ?? $metaMacro['nombre']),
                'afinidad_pct'      => $afinidadCarrera,
                'motivo_afinidad'   => implode('; ', $motivos) . '.',
                'campo_ocupacional' => (string) ($c->campo_ocupacional ?? ''),
                'afinidad_riasec'   => $riasecCarrera,
                'ofertada_itnn'     => (int) ($c->ofertada_itnn ?? 0) === 1,
                '_orden_score'      => ($metaMacro['rank'] * -100) + $afinidadCarrera + ($bonoRiasec * 2.0),
            ];
        }

        usort($candidatas, static fn (array $a, array $b): int => $b['_orden_score'] <=> $a['_orden_score']);

        $seleccionadas = array_slice($candidatas, 0, 6);
        foreach ($seleccionadas as &$item) {
            unset($item['_orden_score']);
        }
        unset($item);

        return $seleccionadas;
    }

    /**
     * Genera una ruta práctica y accionable para que el estudiante profundice su elección profesional.
     *
     * @param list<array<string, mixed>> $carrerasRecomendadas
     */
    private function construirRutaSiguientePaso(
        int $pilaresCompletados,
        bool $tieneVocacional,
        bool $tieneLogico,
        bool $tieneMision,
        string $nombreMacroArea,
        array $carrerasRecomendadas
    ): string {
        $carreraTop = $carrerasRecomendadas[0]['nombre_carrera'] ?? null;

        if ($pilaresCompletados < 3) {
            $pendientes = [];
            if (! $tieneVocacional) {
                $pendientes[] = 'Preferencias Vocacionales';
            }
            if (! $tieneLogico) {
                $pendientes[] = 'Desafío de Razonamiento Lógico';
            }
            if (! $tieneMision) {
                $pendientes[] = 'Misión Instinto';
            }

            return sprintf(
                'Tu afinidad preliminar apunta hacia %s%s. Completa %s para consolidar tus 3 fuentes (3/3) y validar tus opciones con el Orientador Vocacional de tu plantel.',
                $nombreMacroArea,
                $carreraTop ? " (por ejemplo, {$carreraTop})" : '',
                implode(' y ', $pendientes)
            );
        }

        return sprintf(
            'Con 3/3 fuentes completas, revisa los planes de estudio y el campo ocupacional de las carreras sugeridas en %s%s, y agenda una entrevista breve con tu Orientador Vocacional para contrastar tus metas de mediano plazo.',
            $nombreMacroArea,
            $carreraTop ? " —iniciando por {$carreraTop}—" : ''
        );
    }
}
