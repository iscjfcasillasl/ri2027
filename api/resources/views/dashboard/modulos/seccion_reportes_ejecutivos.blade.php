{{--
    SPEC-022: Centro de Reportes Ejecutivos, Analítica Real (es_sandbox = 0) y Verificación de Información Requisitada.
    100 % CQRS View-Only (vw_reporte_*), CSP-Safe y estándar Heroicon v2.0.0.
--}}
@php
    $requisitosDatos = \Illuminate\Support\Facades\DB::table('vw_reporte_integridad_datos_requisitos')->get();
    $participacionPlanteles = \Illuminate\Support\Facades\DB::table('vw_reporte_participacion_plantel')
        ->orderByDesc('alumnos_inscritos')
        ->orderBy('nombre_plantel')
        ->limit(50)
        ->get();
    $avanceEjes = \Illuminate\Support\Facades\DB::table('vw_reporte_avance_evaluaciones_y_contingencias')
        ->orderBy('codigo_eje')
        ->get();
    $emisionDocs = \Illuminate\Support\Facades\DB::table('vw_reporte_emision_documentos_resumen')
        ->orderByDesc('total_emitidos')
        ->limit(25)
        ->get();

    $completos = $requisitosDatos->where('estatus_requisito', 'COMPLETO')->count();
    $totalReq = max(1, $requisitosDatos->count());

    $catalogoReportes = [
        [
            'modulo' => 'participacion-plantel',
            'titulo' => '1. Participación y Cobertura por Plantel EMS',
            'desc'   => 'Planteles participantes reales, subsistema, matrícula inscrita, exámenes finalizados y porcentaje de avance (es_sandbox = 0).',
            'icono'  => 'building-library',
        ],
        [
            'modulo' => 'avance-evaluaciones',
            'titulo' => '2. Avance Operativo de Evaluaciones por Eje Temático',
            'desc'   => 'Inscritos por eje STEM, exámenes iniciados, concluidos, pendientes y promedio general en operación real.',
            'icono'  => 'academic-cap',
        ],
        [
            'modulo' => 'resultados',
            'titulo' => '3. Resultados Oficiales y Ranking por Eje / Plantel',
            'desc'   => 'Puntajes, aciertos y estatus de evaluación consolidado para dictaminación y pase a fase presencial.',
            'icono'  => 'check-badge',
        ],
        [
            'modulo' => 'psicometrico-vocacional',
            'titulo' => '4. Perfil Vocacional, Cognitivo y Afinidad de Carreras ITNN',
            'desc'   => 'Distribución de intereses vocacionales (Misión Instinto L1/L2) y afinidad con la oferta académica del ITNN.',
            'icono'  => 'user',
        ],
        [
            'modulo' => 'emision-documentos',
            'titulo' => '5. Consolidado de Emisión de Documentos Oficiales y Kárdex',
            'desc'   => 'Constancias, reconocimientos y kárdex emitidos por tipo y plantel en operación real con verificación QR.',
            'icono'  => 'qr-code',
        ],
    ];
@endphp

<div class="space-y-6" id="moduloReportesEjecutivosV2">
    {{-- Encabezado --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Inteligencia Institucional · Operación Real (Aislamiento Sandbox Activo)</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Centro de Reportes Ejecutivos y Verificación de Datos</h2>
            <p class="ri-help">Verifica primero que la información requisitada exista en operación real y descarga los reportes oficiales del Reto Iguana ITNN.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="ri-badge ri-badge-primary font-bold">{{ $completos }} / {{ $totalReq }} requisitos completos</span>
            <a href="{{ url('/dashboard/exportar/integridad-datos?formato=xlsx') }}" title="Exportar auditoría de requisitos a Excel" aria-label="Exportar auditoría de requisitos a Excel" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                <x-ui.heroicon name="arrow-down-tray" class="w-4 h-4" />
            </a>
        </div>
    </div>

    {{-- PANEL 1: SEMÁFORO DE INFORMACIÓN REQUISITADA EN BD (REAL VS SANDBOX) --}}
    <div class="ri-card overflow-hidden">
        <div class="p-4 border-b border-[var(--ri-border-subtle)] flex items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">1. Verificación de Información Requisitada (Operación Real vs. Sandbox)</h3>
                <p class="text-xs ri-text-soft">Los reportes oficiales consumen exclusivamente registros reales (`es_sandbox = 0`).</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="ri-table text-xs w-full">
                <thead>
                    <tr>
                        <th class="p-3 text-left">Información Requisitada</th>
                        <th class="p-3 text-center">Operación Real</th>
                        <th class="p-3 text-center">Zona Sandbox (Aislada)</th>
                        <th class="p-3 text-center">Mínimo</th>
                        <th class="p-3 text-center">Estatus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--ri-border-subtle)]">
                    @foreach($requisitosDatos as $req)
                        @php $ok = ($req->estatus_requisito ?? '') === 'COMPLETO'; @endphp
                        <tr>
                            <td class="p-3 font-bold text-slate-800 dark:text-slate-100">{{ $req->etiqueta }}</td>
                            <td class="p-3 text-center font-mono font-black text-slate-900 dark:text-white">{{ number_format((int) $req->total_real) }}</td>
                            <td class="p-3 text-center font-mono text-slate-500">{{ number_format((int) $req->total_sandbox) }}</td>
                            <td class="p-3 text-center font-mono text-slate-500">{{ (int) $req->requisito_minimo }}</td>
                            <td class="p-3 text-center">
                                @if($ok)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-black bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        <x-ui.heroicon name="check-circle" class="w-3.5 h-3.5" /> COMPLETO
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-black bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                        <x-ui.heroicon name="clock" class="w-3.5 h-3.5" /> REQUIERE CAPTURA
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- PANEL 2: CATÁLOGO DE 5 REPORTES EJECUTIVOS CON ACCIONES HEROICON --}}
    <div class="ri-card overflow-hidden">
        <div class="p-4 border-b border-[var(--ri-border-subtle)]">
            <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">2. Catálogo Oficial de Reportes del Reto Iguana ITNN</h3>
            <p class="text-xs ri-text-soft">Exportación directa en Excel (.xlsx), CSV UTF-8 y PDF institucional.</p>
        </div>
        <div class="divide-y divide-[var(--ri-border-subtle)]">
            @foreach($catalogoReportes as $rep)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-xl bg-teal-50 dark:bg-teal-900/40 text-teal-700 dark:text-[#ffcd65] inline-flex items-center justify-center shrink-0">
                            <x-ui.heroicon :name="$rep['icono']" class="w-5 h-5" />
                        </span>
                        <div>
                            <h4 class="text-xs font-black text-slate-900 dark:text-white">{{ $rep['titulo'] }}</h4>
                            <p class="text-[11px] ri-text-soft">{{ $rep['desc'] }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ url('/dashboard/exportar/' . $rep['modulo'] . '?formato=xlsx') }}" title="Descargar Excel (.xlsx)" aria-label="Descargar {{ $rep['titulo'] }} en Excel" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition">
                            <x-ui.heroicon name="arrow-down-tray" class="w-4 h-4" />
                        </a>
                        <a href="{{ url('/dashboard/exportar/' . $rep['modulo'] . '?formato=csv') }}" title="Descargar CSV UTF-8" aria-label="Descargar {{ $rep['titulo'] }} en CSV" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                            <x-ui.heroicon name="document-text" class="w-4 h-4" />
                        </a>
                        <a href="{{ url('/dashboard/exportar/' . $rep['modulo'] . '?formato=pdf') }}" title="Descargar PDF Oficial" aria-label="Descargar {{ $rep['titulo'] }} en PDF" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition">
                            <x-ui.heroicon name="eye" class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- PANEL 3: AVANCE POR EJE TEMÁTICO Y PARTICIPACIÓN POR PLANTEL (EN VIVO, OPERACIÓN REAL) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-5 ri-card overflow-hidden">
            <div class="p-4 border-b border-[var(--ri-border-subtle)]">
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Avance por Eje Temático (Real)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="ri-table text-xs w-full">
                    <thead>
                        <tr>
                            <th class="p-3 text-left">Eje</th>
                            <th class="p-3 text-center">Inscritos</th>
                            <th class="p-3 text-center">Finalizados</th>
                            <th class="p-3 text-center">Pendientes</th>
                            <th class="p-3 text-center">Prom.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--ri-border-subtle)]">
                        @forelse($avanceEjes as $eje)
                            <tr>
                                <td class="p-3 font-bold">{{ $eje->nombre_eje }}</td>
                                <td class="p-3 text-center font-mono">{{ (int) $eje->inscritos_eje }}</td>
                                <td class="p-3 text-center font-mono text-emerald-700 dark:text-emerald-300 font-bold">{{ (int) $eje->examenes_finalizados }}</td>
                                <td class="p-3 text-center font-mono text-amber-700 dark:text-amber-300">{{ (int) $eje->examenes_pendientes }}</td>
                                <td class="p-3 text-center font-mono font-bold">{{ number_format((float) $eje->promedio_eje, 1) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-center text-slate-400 italic">Sin ejes activos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="xl:col-span-7 ri-card overflow-hidden">
            <div class="p-4 border-b border-[var(--ri-border-subtle)]">
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Participación por Plantel EMS (Operación Real)</h3>
            </div>
            <div class="overflow-x-auto max-h-[380px] overflow-y-auto">
                <table class="ri-table text-xs w-full">
                    <thead>
                        <tr>
                            <th class="p-3 text-left">Plantel EMS</th>
                            <th class="p-3 text-left">Subsistema</th>
                            <th class="p-3 text-center">Inscritos</th>
                            <th class="p-3 text-center">Evaluados</th>
                            <th class="p-3 text-center">% Avance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--ri-border-subtle)]">
                        @forelse($participacionPlanteles as $pl)
                            <tr>
                                <td class="p-3 font-bold">{{ $pl->nombre_plantel }} <span class="font-mono text-[10px] text-slate-400">({{ $pl->clave_plantel }})</span></td>
                                <td class="p-3">{{ $pl->nombre_subsistema }}</td>
                                <td class="p-3 text-center font-mono font-bold">{{ (int) $pl->alumnos_inscritos }}</td>
                                <td class="p-3 text-center font-mono">{{ (int) $pl->examenes_finalizados }}</td>
                                <td class="p-3 text-center font-mono font-bold">{{ number_format((float) $pl->pct_avance_evaluacion, 1) }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-center text-slate-400 italic">Sin planteles participantes en convocatoria real activa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
