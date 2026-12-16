    @php
        $rolActual = strtoupper((string) ($user?->codigo_rol ?? auth('web')->user()?->codigo_rol ?? ''));
        $esAlumno = ($rolActual === 'ALUM');
        $curpActual = (string) ($user?->curp ?? auth('web')->user()?->curp ?? '');
        $esDirectorEms = in_array($rolActual, ['DIR_EMS', 'DIR_PLANT'], true);
        $totalResultados = count($resultados);
        $puntajes = array_map(fn($r) => (float)($r['calificacion_obtenida'] ?? $r['puntaje_obtenido'] ?? 0), $resultados);
        $promedioPuntos = count($puntajes) > 0 ? round(array_sum($puntajes) / count($puntajes), 1) : 0;
        $maxPuntos = count($puntajes) > 0 ? max($puntajes) : 0;
        $totalFinalistas = count(array_filter($resultados, fn($r) => !empty($r['es_finalista']) || (($r['posicion_ranking'] ?? 99) <= 3)));

        // Historial personal y Pase Directo para el estudiante (SPEC-026: 100 % CQRS View-Only, cero CURP/plantel quemado)
        $ejesCatalogoResultados = \Illuminate\Support\Facades\DB::table('vw_cat_ejes_conocimiento_activos')
            ->where('codigo_eje', '<>', 'MATEMATICAS')
            ->orderBy('nombre')
            ->get();
        $historialExamenes = collect();
        $documentosHistorial = collect();
        $paseDirectoDoc = null;
        if ($esAlumno && !empty($curpActual)) {
            $ejesMapaRes = $ejesCatalogoResultados->pluck('nombre', 'codigo_eje')->all();
            $convActualRes = \Illuminate\Support\Facades\DB::table('vw_convocatorias_catalogo')
                ->where('activo', 1)
                ->orderByDesc('anio')
                ->first();
            $historialExamenes = \Illuminate\Support\Facades\DB::table('vw_resultados_alumnos_detalle')
                ->where('curp_alumno', $curpActual)
                ->orderByDesc('folio_examen')
                ->get()
                ->map(static function ($row) use ($ejesMapaRes, $convActualRes) {
                    $row->codigo_convocatoria = $row->codigo_convocatoria ?? ($convActualRes?->codigo_convocatoria ?? '');
                    $row->nombre_convocatoria = $row->nombre_convocatoria ?? ($convActualRes?->nombre ?? '');
                    $row->nombre_eje = $ejesMapaRes[$row->codigo_eje ?? ''] ?? ($row->codigo_eje ?? '');
                    $row->calificacion_obtenida = $row->puntaje_total ?? null;
                    $row->codigo_estado = $row->codigo_estado_examen ?? 'EVAL';
                    $row->nombre_estado = $row->codigo_estado_examen ?? 'Evaluado';
                    $row->fecha_programada = $row->fecha_programada ?? null;
                    return $row;
                });
            $documentosHistorial = \Illuminate\Support\Facades\DB::table('vw_documentos_expedidos_detalle')
                ->where('curp_destinatario', $curpActual)
                ->orderByDesc('fecha_expedicion')
                ->get();
            $paseDirectoDoc = $documentosHistorial->firstWhere('codigo_tipo_documento', 'PASE_DIRECTO_ITNN');

            // Expedición automática de Pase Directo si el estudiante califica por mérito
            if (!$paseDirectoDoc) {
                $esAcreedorPase = $documentosHistorial->contains('codigo_tipo_documento', 'DIPLOMA_GANADOR')
                    || $historialExamenes->where('calificacion_obtenida', '>=', 80)->isNotEmpty()
                    || (bool) (\Illuminate\Support\Facades\DB::table('vw_mision_instinto_pase_oficial')->where('curp', $curpActual)->value('n1_completado'));

                if ($esAcreedorPase) {
                    try {
                        $nombreAspirante = (string) ($user?->name ?? '');
                        $cvePlantelAsp = (string) ($user?->clave_plantel_asignada
                            ?? \Illuminate\Support\Facades\DB::table('vw_alumnos_perfil')->where('curp', $curpActual)->value('clave_plantel_actual')
                            ?? '');
                        $curpFirmante = (string) (\Illuminate\Support\Facades\DB::table('vw_historial_directores_itnn')->where('vigente', 'S')->orderByDesc('fecha_inicio')->value('curp_director') ?? '');
                        $perfilInstRes = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_completo')->first();
                        $nomInstRes = trim((string) ($perfilInstRes?->nombre_oficial ?? ''));
                        if ($cvePlantelAsp !== '' && $curpFirmante !== '') {
                            \Illuminate\Support\Facades\DB::statement('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @p_folio, @p_sello, @p_qr)', [
                                'PLANTILLA-PASE-ITNN',
                                'ALUMNO',
                                $curpActual,
                                $cvePlantelAsp,
                                $nombreAspirante,
                                'Acreditación Oficial de Pase Directo al ' . $nomInstRes . ' por Mérito y Rendimiento Sobresaliente',
                                $curpFirmante,
                            ]);
                            $documentosHistorial = \Illuminate\Support\Facades\DB::table('vw_documentos_expedidos_detalle')
                                ->where('curp_destinatario', $curpActual)
                                ->orderByDesc('fecha_expedicion')
                                ->get();
                            $paseDirectoDoc = $documentosHistorial->firstWhere('codigo_tipo_documento', 'PASE_DIRECTO_ITNN');
                        }
                    } catch (\Throwable) {}
                }
            }
        }
    @endphp

<div class="space-y-4">
    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Resultados Oficiales Dictaminados</span>
            <h2 class="ri-section-title text-lg sm:text-xl">
                @if($esDirectorEms)
                    Resultados de Exámenes de Mis Alumnos
                @else
                    Resultados Generales de Exámenes Fase 1
                @endif
            </h2>
            <p class="ri-help">
                @if($esDirectorEms)
                    Delimitado a los alumnos de tu institución · datos auditados por el Comité de Ciencias Básicas del ITNN.
                @else
                    Puntajes, tiempos y aciertos por eje de conocimiento.
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-muted">{{ $esDirectorEms ? '🏫 Plantel: ' . ($user?->clave_plantel_asignada ?? 'EMS') : ($esAlumno ? '🎓 Perfil del Sustentante' : '🌐 Vista institucional global') }}</span>
            <span class="ri-badge ri-badge-gold">Máximo: {{ $maxPuntos }} pts</span>
            @if(!$esAlumno)
                <a href="{{ route('dashboard.exportar', ['modulo' => 'resultados', 'formato' => 'pdf']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                    <i class="fas fa-file-pdf text-rose-600 mr-1"></i> Oficio PDF
                </a>
                <a href="{{ route('dashboard.exportar', ['modulo' => 'resultados', 'formato' => 'xlsx']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                    <i class="fas fa-file-excel text-emerald-600 mr-1"></i> Excel XLSX
                </a>
                <a href="{{ route('dashboard.exportar', ['modulo' => 'fortalezas-debilidades', 'formato' => 'pdf']) }}" target="_blank" class="ri-btn ri-btn-primary text-xs px-3 py-1.5">
                    <i class="fas fa-file-alt mr-1"></i> Diagnóstico Fortalezas/Debilidades PDF
                </a>
            @endif
        </div>
    </div>

    @if(!$esAlumno)
        @php
            $diagEstrategico = app(\App\Services\ResultadosInstitucionalesService::class)
                ->obtenerDiagnosticoIntegralAcademicoYVocacional($user);
        @endphp
        <div class="ri-card p-4 border border-teal-200 dark:border-teal-800 bg-teal-50/40 dark:bg-teal-950/20 space-y-2.5">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <span class="text-xs font-black uppercase tracking-wider text-teal-800 dark:text-teal-300">
                    Indicadores Estratégicos de Calidad Académica y Vocacional ({{ $diagEstrategico['ambito'] ?? 'ITNN' }})
                </span>
                <div class="flex items-center gap-3 flex-wrap">
                    @if(in_array($rolActual, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true))
                        <a href="#plantillas-documentos" data-nav-modulo="plantillas-documentos" class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300 underline">
                            Emitir Reconocimientos en Libro Maestro
                        </a>
                    @endif
                    <a href="{{ route('dashboard.exportar', ['modulo' => 'por-eje', 'formato' => 'xlsx']) }}" target="_blank" class="text-[11px] font-bold text-teal-700 dark:text-teal-300 underline">
                        Descargar Aprovechamiento por Eje (XLSX)
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-5 gap-2.5 text-xs">
                @foreach($diagEstrategico['respuestas_clave'] ?? [] as $itemD)
                    <div class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        <span class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400">{{ $itemD['label'] }}</span>
                        <span class="block font-bold text-slate-800 dark:text-slate-100 mt-0.5 leading-snug">{{ $itemD['valor'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($esAlumno && !empty($perfilIntegralAlumno))
        @php
            $evLista = collect($evaluacionesAlumnoResumen ?? []);
            $evVoc = $evLista->firstWhere('codigo_tipo', 'VOCACIONAL_RIASEC');
            $evIq = $evLista->firstWhere('codigo_tipo', 'IQ_LOGICO') ?? $evLista->firstWhere('codigo_tipo', 'IQ_RAVEN');
            $arquetiposData = $perfilIntegralAlumno['arquetipos'] ?? [];
            $fortalezasPerfil = $arquetiposData['fortalezas'] ?? [];
            $areasExplorar = $arquetiposData['areas_a_explorar'] ?? [];
            $arqRaw = $arquetiposData['arquetipo_principal'] ?? 'Explorador Sistemático';
            $arquetipoPrincipal = is_array($arqRaw) ? (string) ($arqRaw['nombre'] ?? 'Explorador Sistemático') : (string) $arqRaw;
            $nivelesRawRes = $perfilIntegralAlumno['niveles_completados'] ?? [];
            $nivelesJuego = is_array($nivelesRawRes) ? count($nivelesRawRes) : (int) $nivelesRawRes;
            $afinidadPct = round((float) ($perfilIntegralAlumno['afinidad_integral'] ?? 0), 1);
            $macroNombre = (string) ($perfilIntegralAlumno['nombre_macro_area'] ?? 'Exploración Multidisciplinaria');
            $diagTexto = (string) ($perfilIntegralAlumno['diagnostico_integral'] ?? 'Completa tus evaluaciones y Misión Instinto para enriquecer tu perfil personal.');
        @endphp

        <!-- Perfil Integral del Sustentante (Cruce de Test Vocacional + Razonamiento Lógico + Misión Instinto) -->
        <section class="ri-card p-5 sm:p-6 rounded-2xl border-2 border-teal-500/30 bg-gradient-to-br from-teal-50/60 via-white to-amber-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-teal-950/30 space-y-5 shadow-sm"
                 id="perfilVocacionalIntegralAlumno">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
                <div class="space-y-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-100 text-teal-800 border border-teal-200">
                        <i class="fas fa-compass"></i> Perfil Personal Unificado (Tests + Misión Instinto)
                    </span>
                    <h3 class="text-lg sm:text-xl font-black text-[#0d1b33] dark:text-white font-montserrat">
                        Afinidad Principal: {{ $macroNombre }}
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed max-w-3xl">
                        {{ $diagTexto }}
                    </p>
                </div>
                <div class="shrink-0 flex items-center gap-3">
                    <div class="px-4 py-2.5 rounded-2xl bg-[#0d1b33] text-white text-center">
                        <span class="text-[10px] uppercase tracking-wider text-amber-300 font-bold block">Afinidad Global</span>
                        <span class="text-xl font-black font-mono">{{ $afinidadPct }}%</span>
                    </div>
                    <div class="px-4 py-2.5 rounded-2xl bg-teal-700 text-white text-center">
                        <span class="text-[10px] uppercase tracking-wider text-teal-100 font-bold block">Estilo Detectado</span>
                        <span class="text-xs font-black block mt-0.5">{{ $arquetipoPrincipal }}</span>
                    </div>
                </div>
            </div>

            <!-- 3 Fuentes Combinadas -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                <!-- Test Vocacional -->
                <div class="p-4 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 flex flex-col justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-black uppercase text-teal-700 dark:text-teal-300"><i class="fas fa-compass mr-1"></i> Test Vocacional</span>
                            <span class="ri-badge {{ ($evVoc?->codigo_estado ?? '') === 'COMPLETADA' ? 'ri-badge-accent' : 'ri-badge-muted' }} text-[10px]">
                                {{ ($evVoc?->codigo_estado ?? '') === 'COMPLETADA' ? 'Completado' : 'Disponible' }}
                            </span>
                        </div>
                        <p class="text-sm font-black text-slate-900 dark:text-white">
                            {{ $evVoc?->perfil_resultante ?? ($perfilIntegralAlumno['dimension_vocacional'] ?? 'Por explorar') }}
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Área predominante según tus intereses y preferencias personales.
                        </p>
                    </div>
                    <button type="button" data-modulo-destino="test-vocacional" class="btn-navegar-modulo-resultados ri-btn ri-btn-outline text-xs py-1.5 w-full cursor-pointer">
                        <span>{{ ($evVoc?->codigo_estado ?? '') === 'COMPLETADA' ? 'Ver Resultados del Test' : 'Responder Test Vocacional' }}</span>
                    </button>
                </div>

                <!-- Test de Razonamiento Lógico -->
                <div class="p-4 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 flex flex-col justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-black uppercase text-amber-700 dark:text-amber-300"><i class="fas fa-brain mr-1"></i> Razonamiento Lógico</span>
                            <span class="ri-badge {{ ($evIq?->codigo_estado ?? '') === 'COMPLETADA' ? 'ri-badge-accent' : 'ri-badge-muted' }} text-[10px]">
                                {{ ($evIq?->codigo_estado ?? '') === 'COMPLETADA' ? 'Completado' : 'Disponible' }}
                            </span>
                        </div>
                        <p class="text-sm font-black text-slate-900 dark:text-white">
                            @if(($evIq?->codigo_estado ?? '') === 'COMPLETADA')
                                Percentil P{{ number_format((float) ($evIq->percentil_estimado ?? $perfilIntegralAlumno['percentil_ci'] ?? 75), 0) }}
                            @else
                                Por completar
                            @endif
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Resolución de secuencias, patrones visuales y lógica deductiva.
                        </p>
                    </div>
                    <button type="button" data-modulo-destino="test-iq" class="btn-navegar-modulo-resultados ri-btn ri-btn-outline text-xs py-1.5 w-full cursor-pointer">
                        <span>{{ ($evIq?->codigo_estado ?? '') === 'COMPLETADA' ? 'Ver Diagnóstico Lógico' : 'Responder Test Lógico' }}</span>
                    </button>
                </div>

                <!-- Misión Instinto -->
                <div class="p-4 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 flex flex-col justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-black uppercase text-emerald-700 dark:text-emerald-300"><i class="fas fa-gamepad mr-1"></i> Misión Instinto</span>
                            <span class="ri-badge {{ $nivelesJuego >= 1 ? 'ri-badge-accent' : 'ri-badge-muted' }} text-[10px]">
                                {{ $nivelesJuego }}/5 Etapas
                            </span>
                        </div>
                        <p class="text-sm font-black text-slate-900 dark:text-white">
                            {{ $nivelesJuego > 0 ? 'Desempeño Práctico: ' . round((float) ($perfilIntegralAlumno['puntaje_juego_ponderado'] ?? 0), 1) . ' pts' : 'Inicia tu aventura con Tekí' }}
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Agilidad de decisión, persistencia y análisis ante retos reales.
                        </p>
                    </div>
                    <button type="button" data-modulo-destino="mision-instinto" class="btn-navegar-modulo-resultados ri-btn ri-btn-outline text-xs py-1.5 w-full cursor-pointer">
                        <span>{{ $nivelesJuego >= 5 ? 'Explorar Retos Arcade' : 'Continuar Misión Instinto' }}</span>
                    </button>
                </div>
            </div>

            <!-- Fortalezas y Sugerencias de Exploración -->
            @if(!empty($fortalezasPerfil) || !empty($areasExplorar))
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-xs">
                    <div class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60">
                        <h4 class="font-black text-emerald-900 dark:text-emerald-200 mb-1.5"><i class="fas fa-star mr-1"></i> Tus Fortalezas Observadas</h4>
                        <ul class="list-disc list-inside space-y-1 text-slate-700 dark:text-slate-300">
                            @forelse(array_slice($fortalezasPerfil, 0, 3) as $fort)
                                <li>{{ $fort }}</li>
                            @empty
                                <li>Capacidad de análisis y curiosidad práctica al resolver problemas paso a paso.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60">
                        <h4 class="font-black text-amber-900 dark:text-amber-200 mb-1.5"><i class="fas fa-lightbulb mr-1"></i> Áreas Recomendadas por Explorar</h4>
                        <ul class="list-disc list-inside space-y-1 text-slate-700 dark:text-slate-300">
                            @forelse(array_slice($areasExplorar, 0, 3) as $areaExp)
                                <li>{{ $areaExp }}</li>
                            @empty
                                <li>Continúa practicando desafíos de lógica y organización colaborativa.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            @endif
        </section>
    @endif

    <!-- KPIs resumen (máximo 3) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="ri-stat-card">
            <span class="ri-stat-label">Total Evaluados</span>
            <span class="ri-stat-value">{{ $totalResultados }}</span>
            <span class="ri-help">Exámenes calificados</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Puntaje Promedio</span>
            <span class="ri-stat-value">{{ $promedioPuntos }} / 100</span>
            <span class="ri-help">Rendimiento global</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Clasificados / Finalistas</span>
            <span class="ri-stat-value">{{ $totalFinalistas }}</span>
            <span class="ri-help">Pase a etapa estatal</span>
        </div>
    </div>

    @if($esAlumno)
        @include('partials.centro-documentos-alumno', ['user' => $user ?? auth()->user()])
    @endif

    @if($paseDirectoDoc)
        <!-- Acreditación Oficial de Pase Directo al ITNN (PLA-128) -->
        <div class="ri-card p-6 sm:p-8 rounded-3xl border-2 border-emerald-500/40 bg-gradient-to-r from-emerald-50/90 via-teal-50/80 to-white dark:from-emerald-950/40 dark:via-teal-950/30 dark:to-slate-900 shadow-xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="size-16 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-3xl shadow-lg shrink-0">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 border border-emerald-300">
                            <i class="fas fa-check-double"></i> Distinción de Excelencia Académica
                        </span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white mt-1">
                            ¡Felicidades! Eres Acreedor(a) al Pase Directo al ITNN
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            Por tu destacado rendimiento en la Olimpiada Regional del Conocimiento Reto Iguana, has obtenido tu acreditación oficial para ingreso sin examen de admisión al Instituto Tecnológico del Norte de Nayarit.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    <a href="{{ route('reconocimiento.pdf', ['folio' => $paseDirectoDoc->folio_documento]) }}" class="ri-btn ri-btn-primary text-xs px-4 py-2.5 inline-flex items-center gap-2 shadow-md">
                        <i class="fas fa-download"></i>
                        <span>Descargar Acreditación (PDF)</span>
                    </a>
                    <a href="{{ url('/verificar-documento/' . $paseDirectoDoc->folio_documento) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-4 py-2.5 inline-flex items-center gap-1.5">
                        <i class="fas fa-shield-alt"></i>
                        <span>Verificar Autenticidad</span>
                    </a>
                </div>
            </div>
            <div class="pt-3 border-t border-emerald-200 dark:border-emerald-800/50 flex flex-wrap items-center justify-between gap-3 text-xs font-mono">
                <span class="text-slate-700 dark:text-slate-300 font-bold">FOLIO: <strong class="text-emerald-700 dark:text-emerald-400">{{ $paseDirectoDoc->folio_documento }}</strong></span>
                <span class="text-slate-500 truncate max-w-md" title="{{ $paseDirectoDoc->sello_digital_hash }}">SELLO: {{ substr($paseDirectoDoc->sello_digital_hash, 0, 28) }}...</span>
                <span class="text-slate-500 font-sans">Expedido: {{ date('d/m/Y', strtotime($paseDirectoDoc->fecha_expedicion)) }}</span>
            </div>
        </div>
    @endif

    @if($esAlumno && $historialExamenes->isNotEmpty())
        <!-- Historial de Participaciones y Eventos Anteriores (PLA-128) -->
        <div class="ri-card overflow-hidden">
            <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <span class="ri-section-kicker">Trayectoria Académica en Olimpiadas Reto Iguana</span>
                    <h3 class="ri-section-title text-base sm:text-lg flex items-center gap-2">
                        <i class="fas fa-history text-teal-600"></i>
                        <span>Mis Participaciones y Resultados Históricos</span>
                    </h3>
                </div>
                <span class="ri-badge ri-badge-accent">{{ $historialExamenes->count() }} Eventos Registrados</span>
            </div>
            <div class="overflow-x-auto">
                <table class="ri-table">
                    <thead>
                        <tr>
                            <th>Convocatoria / Periodo</th>
                            <th>Folio Examen</th>
                            <th>Eje Temático</th>
                            <th class="text-center">Fecha de Evaluación</th>
                            <th class="text-center">Puntaje Obtenido</th>
                            <th class="text-center">Estatus</th>
                            <th class="text-center">Acreditación / Documento</th>
                        </tr>
                    </thead>
                    <tbody data-ri-autolist="gridHistorialExamenesAlumno" data-ri-empty="Aún no cuentas con evaluaciones registradas en tu historial.">
                        @foreach($historialExamenes as $hex)
                            @php
                                $docAsociado = $documentosHistorial->firstWhere('codigo_convocatoria', $hex->codigo_convocatoria);
                                $ptsHex = (float) ($hex->calificacion_obtenida ?? 0);
                            @endphp
                            <tr>
                                <td class="font-bold text-slate-800 dark:text-slate-200">
                                    {{ $hex->nombre_convocatoria ?? $hex->codigo_convocatoria }}
                                </td>
                                <td class="font-mono text-xs font-semibold text-teal-700">
                                    {{ $hex->folio_examen }}
                                </td>
                                <td>
                                    <span class="ri-badge ri-badge-accent">{{ $hex->nombre_eje ?? $hex->codigo_eje }}</span>
                                </td>
                                <td class="text-center text-xs text-slate-600 font-mono">
                                    {{ $hex->fecha_programada ? date('d/m/Y H:i', strtotime($hex->fecha_programada)) : 'N/A' }}
                                </td>
                                <td class="text-center">
                                    @if($hex->calificacion_obtenida !== null)
                                        <span class="font-black text-sm {{ $ptsHex >= 80 ? 'text-emerald-600 font-bold' : 'text-slate-700' }}">
                                            {{ number_format($ptsHex, 1) }} pts
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400 italic">En proceso</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="ri-badge {{ $hex->codigo_estado === 'EVAL' || $hex->codigo_estado === 'CALIFICADO' ? 'ri-badge-accent' : 'ri-badge-muted' }}">
                                        {{ $hex->nombre_estado ?? $hex->codigo_estado }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if($docAsociado)
                                        <a href="{{ route('reconocimiento.pdf', ['folio' => $docAsociado->folio_documento]) }}" class="ri-btn ri-btn-outline text-xs px-2.5 py-1 inline-flex items-center gap-1 shadow-xs" title="Descargar documento oficial en PDF">
                                            <i class="fas fa-file-pdf text-red-500"></i>
                                            <span>{{ $docAsociado->nombre_tipo_documento ?? 'Constancia' }}</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Sin documento expedido</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridHistorialExamenesAlumno', 'etiqueta' => 'evaluaciones'])
        </div>
    @endif

    <!-- Tabla de resultados -->
    <div class="ri-card overflow-hidden">
        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200">
            <h3 class="ri-section-title text-sm">Listado Oficial de Sustentantes y Calificaciones</h3>
            <div class="ri-input-icon-wrap sm:w-64">
                <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="funnel" class="w-4 h-4" /></span>
                <select id="filtroEjeResultados" class="ri-select ri-input-with-icon text-xs w-full" aria-label="Filtrar resultados por eje temático">
                    <option value="">Todos los Ejes Temáticos</option>
                    @foreach($ejesCatalogoResultados as $ejeCat)
                        <option value="{{ $ejeCat->codigo_eje }}">{{ $ejeCat->nombre }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if(empty($resultados))
            <div class="ri-empty">
                <i class="fas fa-circle-info text-2xl"></i>
                <h4 class="ri-empty-title text-sm">Sin resultados registrados para este filtro</h4>
                <p class="ri-help">Aún no se han publicado dictámenes para los criterios seleccionados.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="ri-table" id="tablaResultadosExamen">
                    <thead>
                        <tr>
                            <th class="text-center">Lugar</th>
                            <th>Folio</th>
                            <th>Sustentante</th>
                            <th>Plantel / Subsistema</th>
                            <th>Eje Temático</th>
                            <th class="text-center">Aciertos</th>
                            <th class="text-center">Puntaje</th>
                            <th class="text-center">Estatus</th>
                        </tr>
                    </thead>
                    <tbody data-ri-autolist="gridResultados" data-ri-empty="Sin resultados registrados para este filtro.">
                        @foreach($resultados as $r)
                            @php
                                $lugar = $r['lugar_ranking'] ?? $loop->iteration;
                                $esTop3 = $lugar <= 3;
                            @endphp
                            <tr class="row-eje-{{ $r['codigo_eje'] ?? '' }}">
                                <td class="text-center">
                                    @if($lugar === 1)
                                        <span class="inline-flex items-center justify-center size-6 rounded-full bg-[var(--ri-gold)] text-[var(--ri-marino-950)] font-black text-xs" title="1er Lugar">🥇</span>
                                    @elseif($lugar === 2)
                                        <span class="inline-flex items-center justify-center size-6 rounded-full bg-slate-300 text-slate-900 font-black text-xs" title="2do Lugar">🥈</span>
                                    @elseif($lugar === 3)
                                        <span class="inline-flex items-center justify-center size-6 rounded-full bg-[var(--ri-oro-700)] text-white font-black text-xs" title="3er Lugar">🥉</span>
                                    @else
                                        <span class="text-xs font-bold text-slate-500">{{ $lugar }}°</span>
                                    @endif
                                </td>
                                <td class="font-mono font-bold ri-text-accent">
                                    {{ $r['folio_examen'] ?? $r['folio_participante_evento'] ?? 'Sin folio' }}
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 leading-tight">
                                        {{ $r['nombre_alumno'] ?? $r['nombre_completo'] ?? 'Sustentante' }}
                                    </div>
                                    <span class="text-[10px] text-slate-500 font-mono">{{ $r['curp_alumno'] ?? '' }}</span>
                                </td>
                                <td>
                                    <div class="font-semibold text-slate-700 truncate max-w-[200px]" title="{{ $r['nombre_plantel'] ?? '' }}">
                                        {{ $r['nombre_plantel'] ?? 'Plantel EMS' }}
                                    </div>
                                    <span class="text-[10px] text-slate-500 font-mono">CCT: {{ $r['clave_plantel'] ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    <span class="ri-badge ri-badge-accent">
                                        {{ $r['nombre_eje'] ?? $r['codigo_eje'] ?? 'Ciencias Básicas' }}
                                    </span>
                                </td>
                                <td class="text-center font-bold text-slate-700">
                                    {{ $r['aciertos_totales'] ?? round(((float)($r['calificacion_obtenida'] ?? $r['puntaje_obtenido'] ?? 0)) * 0.3) }} / 30
                                </td>
                                <td class="text-center">
                                    @php
                                        $pts = (float)($r['calificacion_obtenida'] ?? $r['puntaje_obtenido'] ?? 0);
                                    @endphp
                                    <span class="ri-badge {{ $pts >= 80 ? 'ri-badge-accent' : 'ri-badge-muted' }}">
                                        {{ number_format($pts, 1) }} pts
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if(!empty($r['es_finalista']) || $lugar <= 3)
                                        <span class="ri-badge ri-badge-gold">⭐ Finalista</span>
                                    @else
                                        <span class="ri-badge ri-badge-accent">✓ Dictaminado</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridResultados', 'etiqueta' => 'resultados'])
        @endif
    </div>
</div>
<script src="{{ asset('js/modulos/resultados.js') }}?v={{ filemtime(public_path('js/modulos/resultados.js')) }}"></script>

