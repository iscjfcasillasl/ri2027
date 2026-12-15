@php
    $rubricas = DB::table('vw_dictamenes_rubricas_activas')->get();
    $rubricasAgrupadas = $rubricas->groupBy('codigo_rubrica');
    $dictamenesEmitidos = DB::table('vw_dictamenes_evaluaciones_oficiales')->limit(50)->get();
    $ejesRubricasCat = DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre')->get();
    $mapaNombresEjesRubricas = [];
    foreach ($ejesRubricasCat as $ejeCat) {
        $codEje = strtoupper(trim((string) ($ejeCat->codigo_eje ?? '')));
        if ($codEje !== '') {
            $mapaNombresEjesRubricas[$codEje] = trim((string) ($ejeCat->nombre ?? 'Eje Temático'));
        }
    }
    $mapaEstatusDictamen = [
        'APROBADO' => 'Aprobado',
        'PENDIENTE' => 'Pendiente',
        'RECHAZADO' => 'Con observaciones',
        'DESEMPATE' => 'En desempate',
        'EN_REVISION' => 'En revisión',
    ];
@endphp

<div class="space-y-5" id="seccionRubricasDictamenes">
    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Evaluación Colegiada y Rigor Científico · Fase 5</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Rúbricas Oficiales de Evaluación y Dictámenes</h2>
            <p class="ri-help">Instrumentos técnicos de ponderación y resolución colegiada de empates sin conflicto de interés.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary font-bold">{{ count($rubricasAgrupadas) }} rúbricas activas</span>
            <span class="ri-badge ri-badge-accent font-bold">{{ count($dictamenesEmitidos) }} actas de dictamen</span>
            <button
                type="button"
                data-accion="abrir-doble-arbitro"
                class="ri-btn ri-btn-primary text-xs px-3.5 py-1.5 rounded-xl font-bold flex items-center gap-1.5 cursor-pointer shadow-xs"
            >
                <i class="fas fa-balance-scale text-amber-300"></i>
                <span>Doble Árbitro (3+3+2=8)</span>
            </button>
            <button
                type="button"
                data-accion="abrir-nuevo-dictamen"
                class="ri-btn ri-btn-outline text-xs px-3.5 py-1.5 rounded-xl font-bold flex items-center gap-1.5 cursor-pointer shadow-xs"
            >
                <i class="fas fa-file-signature"></i>
                <span>Dictamen Simple</span>
            </button>
        </div>
    </div>

    <!-- Regla Técnica de Conflicto de Interés -->
    <div class="ri-alert ri-alert-warning">
        <span class="text-base leading-none">⚖️</span>
        <p class="text-xs leading-relaxed">
            <strong>Regla Absoluta de Exclusión:</strong> los docentes evaluadores no pueden emitir dictámenes sobre alumnos pertenecientes a su misma institución educativa. Toda evaluación valida la coincidencia de clave de plantel antes de asentar el puntaje.
        </p>
    </div>

    <!-- RÚBRICAS ACTIVAS Y CRITERIOS PONDERADOS -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($rubricasAgrupadas as $codRubrica => $criterios)
            @php
                $primero = $criterios->first();
                $codEjeRub = strtoupper(trim((string) ($primero->codigo_eje ?? '')));
                $nombreEjeRub = $mapaNombresEjesRubricas[$codEjeRub] ?? 'Eje Temático';
            @endphp
            <div class="ri-card p-5 rounded-2xl space-y-3 border border-[var(--ri-border-subtle)]">
                <div class="flex items-center justify-between pb-2 border-b border-[var(--ri-border-subtle)]">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-100 text-teal-800 dark:bg-teal-950 dark:text-teal-300">
                            {{ $nombreEjeRub }}
                        </span>
                        <h3 class="text-sm font-extrabold text-slate-800 dark:text-slate-100 mt-1">
                            {{ $primero->titulo_rubrica }}
                        </h3>
                    </div>
                    <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-300">Instrumento #{{ $loop->iteration }}</span>
                </div>

                <p class="text-xs text-slate-600 dark:text-slate-300">
                    {{ $primero->descripcion_rubrica }}
                </p>

                <!-- Criterios de la Rúbrica -->
                <div class="space-y-2 pt-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 block">
                        Criterios y Ponderaciones:
                    </span>
                    @foreach($criterios as $crit)
                        <div class="p-2.5 rounded-xl bg-[var(--ri-surface-muted)] flex items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="font-bold text-slate-800 dark:text-slate-200">{{ $crit->nombre_criterio }}</div>
                                <div class="text-[10.5px] text-slate-500 dark:text-slate-400">{{ $crit->descripcion_criterio }}</div>
                            </div>
                            <span class="ri-badge ri-badge-primary font-bold shrink-0 font-mono">
                                {{ (int)$crit->ponderacion_maxima }} pts
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <!-- PADRÓN HISTÓRICO DE DICTÁMENES EMITIDOS -->
    <div class="ri-card p-5 space-y-3">
        <h3 class="ri-section-title text-base font-extrabold flex items-center gap-2">
            <i class="fas fa-gavel text-amber-500 dark:text-amber-300"></i>
            <span>Histórico de Dictámenes y Evaluaciones Colegiadas</span>
        </h3>
        <div class="overflow-x-auto rounded-xl border border-[var(--ri-border-subtle)]">
            <table class="ri-table text-xs w-full">
                <thead>
                    <tr>
                        <th class="p-3 text-left">Folio / Dictamen</th>
                        <th class="p-3 text-left">Sustentante Evaluado</th>
                        <th class="p-3 text-left">Docente Evaluador(a)</th>
                        <th class="p-3 text-center">Calificación</th>
                        <th class="p-3 text-center">Estatus</th>
                        <th class="p-3 text-left">Observaciones</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridDictamenes" data-ri-empty="No se han emitido actas de dictamen para la fase actual." class="divide-y divide-[var(--ri-border-subtle)]">
                    @foreach($dictamenesEmitidos as $dict)
                        @php
                            $estDictRaw = strtoupper(trim((string) ($dict->estatus_dictamen ?? 'PENDIENTE')));
                            $estDictLegible = $mapaEstatusDictamen[$estDictRaw] ?? 'Registrado';
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="p-3 font-mono font-bold text-teal-800 dark:text-teal-300">
                                {{ $dict->codigo_dictamen }}
                            </td>
                            <td class="p-3">
                                <div class="font-bold text-slate-800 dark:text-slate-100">{{ $dict->nombre_sustentante }}</div>
                                <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400">{{ $dict->curp_sustentante }}</div>
                            </td>
                            <td class="p-3">
                                <div class="font-semibold text-slate-700 dark:text-slate-300">{{ $dict->nombre_evaluador }}</div>
                                <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400">{{ $dict->curp_evaluador }}</div>
                            </td>
                            <td class="p-3 text-center font-mono font-black text-sm text-teal-700 dark:text-teal-300">
                                {{ $dict->calificacion_final }}
                            </td>
                            <td class="p-3 text-center">
                                <span class="ri-badge ri-badge-accent font-bold text-[10px]">
                                    {{ $estDictLegible }}
                                </span>
                            </td>
                            <td class="p-3 text-slate-600 dark:text-slate-300 text-xs max-w-xs truncate">
                                {{ $dict->observaciones }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridDictamenes', 'etiqueta' => 'dictámenes'])
    </div>

    <!-- MODAL PARA REGISTRAR NUEVO DICTAMEN (Estándar oficial .ri-modal-shell) -->
    <div id="modalNuevoDictamen"
         class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4"
         role="dialog" aria-modal="true" aria-labelledby="tituloModalNuevoDictamen">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-xl max-h-[92vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div>
                    <h3 id="tituloModalNuevoDictamen" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white flex items-center gap-2">
                        <i class="fas fa-stamp text-teal-700 dark:text-teal-300"></i>
                        <span>Emisión de Dictamen Académico Oficial</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Registro individual de evaluación colegiada con validación de exclusión por plantel
                    </p>
                </div>
                <button type="button" data-accion="cerrar-nuevo-dictamen" aria-label="Cerrar"
                        class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form id="formNuevoDictamen" novalidate class="p-6 space-y-4 overflow-y-auto flex-1 text-xs">
                <div>
                    <label for="dictRubrica" class="ri-label">Rúbrica Institucional Aplicable <span class="text-rose-500">*</span></label>
                    <select id="dictRubrica" name="codigo_rubrica" required class="ri-select text-xs font-bold">
                        @foreach($rubricasAgrupadas as $cod => $items)
                            <option value="{{ $cod }}">{{ $items->first()->titulo_rubrica }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="dictSustentante" class="ri-label">CURP del Alumno Sustentante <span class="text-rose-500">*</span></label>
                    <input type="text" id="dictSustentante" name="curp_sustentante" required maxlength="18" minlength="18"
                           placeholder="CURP del sustentante a calificar" class="ri-input text-xs font-mono uppercase font-bold" />
                </div>
                <div>
                    <label for="dictCalificacion" class="ri-label">Calificación Final Obtenida (0 a 100) <span class="text-rose-500">*</span></label>
                    <input type="number" id="dictCalificacion" name="calificacion_final" min="0" max="100" step="0.1" required
                           placeholder="Ej. 95.5" class="ri-input font-mono font-black text-sm" />
                </div>
                <div>
                    <label for="dictObservaciones" class="ri-label">Observaciones Técnicas y Justificación</label>
                    <textarea id="dictObservaciones" name="observaciones" rows="3" maxlength="1000"
                              placeholder="Sustento del dictamen emitido por el jurado..." class="ri-textarea text-xs"></textarea>
                </div>
                <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-[11px] text-amber-900 dark:text-amber-200">
                    <i class="fas fa-shield-alt mr-1"></i> El servidor validará automáticamente que no exista conflicto de adscripción entre el docente evaluador y el estudiante.
                </div>

                <div class="ri-modal-footer flex items-center justify-between gap-2 pt-4 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" data-accion="cerrar-nuevo-dictamen" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit" id="btnGuardarDictamen" class="ri-btn ri-btn-primary text-xs px-5 py-2 font-bold cursor-pointer">
                        Emitir Dictamen
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PARA EVALUACIÓN DOBLE ÁRBITRO OFICIAL (Estándar oficial .ri-modal-shell) -->
    <div id="modalDobleArbitro"
         class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4"
         role="dialog" aria-modal="true" aria-labelledby="tituloModalDobleArbitro">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-xl max-h-[92vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div>
                    <h3 id="tituloModalDobleArbitro" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white flex items-center gap-2">
                        <i class="fas fa-balance-scale text-teal-700 dark:text-teal-300"></i>
                        <span>Evaluación Colegiada Doble Árbitro</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Rúbrica Oficial TecNM · Ponderación 3 + 3 + 2 = 8 puntos
                    </p>
                </div>
                <button type="button" data-accion="cerrar-doble-arbitro" aria-label="Cerrar"
                        class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form id="formDobleArbitro" novalidate class="p-6 space-y-4 overflow-y-auto flex-1 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="daCurpSustentante" class="ri-label">CURP del Estudiante Evaluado <span class="text-rose-500">*</span></label>
                        <input type="text" id="daCurpSustentante" name="curp_sustentante" required maxlength="18" minlength="18"
                               placeholder="18 caracteres alfanuméricos" class="ri-input text-xs font-mono uppercase font-bold" />
                    </div>
                    <div>
                        <label for="daCodigoEje" class="ri-label">Eje de Conocimiento <span class="text-rose-500">*</span></label>
                        <select id="daCodigoEje" name="codigo_eje" required class="ri-select text-xs font-bold">
                            @foreach($ejesRubricasCat as $ejeCat)
                                <option value="{{ strtoupper((string) $ejeCat->codigo_eje) }}">{{ $ejeCat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Bloque de 3 Criterios de la Rúbrica Oficial (3+3+2=8) -->
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3">
                    <div class="flex items-center justify-between pb-1 border-b border-slate-200 dark:border-slate-700">
                        <span class="font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider text-[11px]">Criterios de Evaluación</span>
                        <span class="font-mono font-black text-teal-700 dark:text-teal-300 text-sm" id="daPuntajeTotal">Total: 0.00 / 8 pts</span>
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label for="daCriterioContenido" class="font-semibold text-slate-700 dark:text-slate-300">1. Dominio Conceptual y Contenido (0 - 3 pts):</label>
                            <span class="font-mono font-bold text-teal-700 dark:text-teal-300" id="lblDaContenido">0.00 pts</span>
                        </div>
                        <input type="range" name="criterio_contenido" id="daCriterioContenido" min="0" max="3" step="0.25" value="0"
                               class="w-full cursor-pointer accent-teal-600">
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label for="daCriterioProc" class="font-semibold text-slate-700 dark:text-slate-300">2. Procedimiento, Rigor y Metodología (0 - 3 pts):</label>
                            <span class="font-mono font-bold text-teal-700 dark:text-teal-300" id="lblDaProc">0.00 pts</span>
                        </div>
                        <input type="range" name="criterio_proc" id="daCriterioProc" min="0" max="3" step="0.25" value="0"
                               class="w-full cursor-pointer accent-teal-600">
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label for="daCriterioClaridad" class="font-semibold text-slate-700 dark:text-slate-300">3. Claridad, Argumentación y Síntesis (0 - 2 pts):</label>
                            <span class="font-mono font-bold text-teal-700 dark:text-teal-300" id="lblDaClaridad">0.00 pts</span>
                        </div>
                        <input type="range" name="criterio_claridad" id="daCriterioClaridad" min="0" max="2" step="0.25" value="0"
                               class="w-full cursor-pointer accent-teal-600">
                    </div>
                </div>

                <div>
                    <label for="daObservaciones" class="ri-label">Observaciones y Justificación Científica</label>
                    <textarea id="daObservaciones" name="observaciones" rows="2" maxlength="1000"
                              placeholder="Fundamentación técnica del dictamen ciego..." class="ri-textarea text-xs"></textarea>
                </div>

                <div class="p-3 rounded-xl bg-teal-50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800 text-[11px] text-teal-900 dark:text-teal-200">
                    <i class="fas fa-gavel mr-1 text-teal-600 dark:text-teal-300"></i> Discrepancia ≥ 20% entre Árbitro A y B activa automáticamente la asignación a Tercer Árbitro de Desempate (Árbitro C).
                </div>

                <div id="daFeedback" class="hidden p-2.5 rounded-xl font-semibold text-xs"></div>

                <div class="ri-modal-footer flex items-center justify-between gap-2 pt-4 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" data-accion="cerrar-doble-arbitro" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit" id="btnGuardarDobleArbitro" class="ri-btn ri-btn-primary text-xs px-5 py-2 font-bold cursor-pointer">
                        Registrar Evaluación Ciega
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('js/modulos/rubricas-dictamenes.js') }}?v={{ file_exists(public_path('js/modulos/rubricas-dictamenes.js')) ? filemtime(public_path('js/modulos/rubricas-dictamenes.js')) : '1' }}"></script>
