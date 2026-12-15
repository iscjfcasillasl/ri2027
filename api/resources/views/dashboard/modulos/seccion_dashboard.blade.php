{{-- Módulo desacoplado: Dashboard Principal e Indicadores Clave ECB-ITNN --}}
@php
    use Illuminate\Support\Facades\DB;

    $dashUsuario = $user ?? (auth('web')->user() ?? auth('api')->user());
    $dashRbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $dashEsSandbox = app(\App\Services\SandboxGuardService::class)->esSandboxActivo(request(), $dashUsuario);

    $subsistemasSsr = collect();
    $ejesSsr = collect();
    $recientesSsr = collect();
    $rankingSsr = collect();
    $kpiAlumnos = 0;
    $kpiEvaluadores = 0;
    $kpiCoordinadores = 0;
    $kpiReactivos = 0;
    $kpiEnCurso = 0;
    $kpiFinalizados = 0;
    $plantelesActivosSsr = 0;
    $promedioGeneralSsr = 0.0;
    $esAmbitoEscuela = $dashUsuario && ($dashRbac->obtenerAmbitoEfectivo($dashUsuario) === 'SCHOOL'
        || in_array($dashRbac->obtenerRolEfectivo($dashUsuario), ['DIR_EMS', 'COORD_EMS', 'DOC_EMS', 'DIR_PLANT', 'COORD_PLANT'], true));

    try {
        $scopedSsr = app(\App\Services\ResultadosInstitucionalesService::class)
            ->obtenerResumenDashboardScoped($dashUsuario, $dashEsSandbox);

        $kpiAlumnos = (int) ($scopedSsr['alumnos'] ?? 0);
        $kpiEvaluadores = (int) ($scopedSsr['evaluadores'] ?? 0);
        $kpiCoordinadores = (int) ($scopedSsr['coordinadores'] ?? 0);
        $kpiReactivos = (int) ($scopedSsr['reactivos'] ?? 0);
        $kpiEnCurso = (int) ($scopedSsr['encurso'] ?? 0);
        $kpiFinalizados = (int) ($scopedSsr['finalizados'] ?? 0);
        $plantelesActivosSsr = (int) ($scopedSsr['planteles_activos'] ?? 0);
        $promedioGeneralSsr = (float) ($scopedSsr['promedio_general'] ?? 0);
        $subsistemasSsr = collect($scopedSsr['subsistemas'] ?? []);
        $ejesSsr = collect($scopedSsr['ejes'] ?? []);

        $qRecientesSsr = DB::table('vw_cuentas_acceso_identidad as c')
            ->join('vw_personas_identidad as p', 'c.curp', '=', 'p.curp')
            ->leftJoin('vw_rbac_roles_gestion as rg', 'rg.codigo_rol', '=', 'c.codigo_rol')
            ->select([
                'p.nombre_completo as name',
                'c.correo_acceso as email',
                'c.codigo_rol as role_code',
                DB::raw('COALESCE(rg.nombre, c.codigo_rol) as role'),
            ]);

        if (! $dashEsSandbox) {
            $qRecientesSsr->where('c.curp', 'not like', 'DEMO%')->where('c.curp', 'not like', 'SBX%');
        } else {
            $qRecientesSsr->where(static function ($q): void {
                $q->where('c.curp', 'like', 'DEMO%')->orWhere('c.curp', 'like', 'SBX%');
            });
        }

        if ($esAmbitoEscuela) {
            $plantelDash = trim((string) ($dashRbac->obtenerPlantelAutorizado($dashUsuario) ?? ''));
            $recientesSsr = $plantelDash === ''
                ? collect()
                : $qRecientesSsr->join('vw_usuarios_planteles_activos as up', 'up.curp', '=', 'c.curp')
                    ->where('up.clave_plantel', $plantelDash)
                    ->limit(5)
                    ->get();
        } else {
            $recientesSsr = $qRecientesSsr->limit(5)->get();
        }

        $qRankingSsr = DB::table('vw_resultados_oficiales_evento')
            ->select(['posicion_ranking', 'nombre_alumno', 'calificacion_obtenida', 'tiempo_invertido_seg']);

        if ($dashEsSandbox) {
            $qRankingSsr->where(static function ($q): void {
                $q->where('curp_alumno', 'like', 'DEMO%')->orWhere('curp_alumno', 'like', 'SBX%');
            });
        } else {
            $qRankingSsr->where('curp_alumno', 'not like', 'DEMO%')
                ->where('curp_alumno', 'not like', 'SBX%')
                ->where('clave_plantel', '<>', \App\Services\SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                ->where('clave_plantel', 'not like', '18DEMO%');
        }

        if ($esAmbitoEscuela) {
            $plantelRank = trim((string) ($dashRbac->obtenerPlantelAutorizado($dashUsuario) ?? ''));
            $rankingSsr = $plantelRank === ''
                ? collect()
                : $qRankingSsr->where('clave_plantel', $plantelRank)->orderBy('posicion_ranking')->orderByDesc('calificacion_obtenida')->limit(5)->get();
        } else {
            $rankingSsr = $qRankingSsr->orderBy('posicion_ranking')->orderByDesc('calificacion_obtenida')->limit(5)->get();
        }
    } catch (\Throwable) {
        // Fallback silencioso: JS actualizará vía /admin/stats si una vista no está disponible en pruebas aisladas
    }

    $maxAlumnosSub = max(1, (int) ($subsistemasSsr->max('alumnos_inscritos') ?? 1));
    $mapaRolesSsr = [
        'SUPER_ADMIN' => 'Super Administrador',
        'ADM'         => 'Super Administrador',
        'DIR_ITNN'    => 'Director del ITNN',
        'SUB_ACAD'    => 'Subdirección Académica ITNN',
        'DPTO_VINC'   => 'Departamento de Vinculación',
        'DPTO_PLAN'   => 'Departamento de Planeación',
        'DPTO_ACAD'   => 'Departamento de Desarrollo Académico',
        'DIR_EMS'     => 'Director de Plantel EMS',
        'DIR_PLANT'   => 'Director de Plantel EMS',
        'COORD'       => 'Coordinador de Plantel EMS',
        'COORD_EMS'   => 'Coordinador de Plantel EMS',
        'COORD_PLANT' => 'Coordinador de Plantel EMS',
        'DOC_EVAL'    => 'Docente Evaluador',
        'COMITE_CB'   => 'Docente Evaluador',
        'DOC_EMS'     => 'Docente de Plantel EMS',
        'DOC_ORIENT'  => 'Docente de Orientación Vocacional',
        'DOC_ASESOR'  => 'Docente Asesor EMS',
        'ALUM'        => 'Alumno Sustentante',
    ];
@endphp
<div id="sec-dashboard" class="section-panel space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-2">
        <div>
            <h2 class="ri-section-title text-lg sm:text-xl font-black flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg flex items-center justify-center bg-[var(--ri-accent-soft)] text-[var(--ri-accent)]">
                    <i class="fas fa-chart-pie text-sm" aria-hidden="true"></i>
                </span>
                <span>Vista General ECB-ITNN</span>
            </h2>
            <p class="ri-help text-xs ri-text-soft mt-1">Resumen institucional y métricas operativas en tiempo real</p>
        </div>
        <div id="liveIndicator" class="inline-flex items-center gap-2 text-[11px] font-black px-4 py-2 rounded-full border border-[var(--ri-border)] bg-[var(--ri-surface)] text-[var(--ri-text-soft)] shadow-xs">
            <div id="liveDot" class="h-2.5 w-2.5 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></div>
            <span>ACTUALIZACIONES EN TIEMPO REAL</span>
        </div>
    </div>

    {{-- Grid de Tarjetas KPI prehidratadas vía SSR --}}
    <div class="stats-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3.5" id="dashboardStatsCards">
        <div class="stat-card ri-stat-card ri-card p-4 flex items-center gap-3">
            <div class="stat-icon shrink-0 w-11 h-11 rounded-xl flex items-center justify-center text-lg bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div>
                <div class="ri-stat-value text-xl font-black ri-text" id="st-alumnos">{{ $kpiAlumnos }}</div>
                <div class="ri-stat-label text-[11px] font-bold ri-text-soft mt-0.5">Alumnos</div>
            </div>
        </div>

        <div class="stat-card ri-stat-card ri-card p-4 flex items-center gap-3">
            <div class="stat-icon shrink-0 w-11 h-11 rounded-xl flex items-center justify-center text-lg bg-teal-50 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div>
                <div class="ri-stat-value text-xl font-black ri-text" id="st-evaluadores">{{ $kpiEvaluadores }}</div>
                <div class="ri-stat-label text-[11px] font-bold ri-text-soft mt-0.5">Evaluadores</div>
            </div>
        </div>

        <div class="stat-card ri-stat-card ri-card p-4 flex items-center gap-3">
            <div class="stat-icon shrink-0 w-11 h-11 rounded-xl flex items-center justify-center text-lg bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400">
                <i class="fas fa-user-tie"></i>
            </div>
            <div>
                <div class="ri-stat-value text-xl font-black ri-text" id="st-coordinadores">{{ $kpiCoordinadores }}</div>
                <div class="ri-stat-label text-[11px] font-bold ri-text-soft mt-0.5">Coordinadores</div>
            </div>
        </div>

        <div class="stat-card ri-stat-card ri-card p-4 flex items-center gap-3">
            <div class="stat-icon shrink-0 w-11 h-11 rounded-xl flex items-center justify-center text-lg bg-orange-50 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400">
                <i class="fas fa-file-alt"></i>
            </div>
            <div>
                <div class="ri-stat-value text-xl font-black ri-text" id="st-reactivos">{{ $kpiReactivos }}</div>
                <div class="ri-stat-label text-[11px] font-bold ri-text-soft mt-0.5">Reactivos</div>
            </div>
        </div>

        <div class="stat-card ri-stat-card ri-card p-4 flex items-center gap-3">
            <div class="stat-icon shrink-0 w-11 h-11 rounded-xl flex items-center justify-center text-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400">
                <i class="fas fa-running"></i>
            </div>
            <div>
                <div class="ri-stat-value text-xl font-black ri-text" id="st-encurso">{{ $kpiEnCurso }}</div>
                <div class="ri-stat-label text-[11px] font-bold ri-text-soft mt-0.5">En curso</div>
            </div>
        </div>

        <div class="stat-card ri-stat-card ri-card p-4 flex items-center gap-3">
            <div class="stat-icon shrink-0 w-11 h-11 rounded-xl flex items-center justify-center text-lg bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                <i class="fas fa-check-double"></i>
            </div>
            <div>
                <div class="ri-stat-value text-xl font-black ri-text" id="st-finalizados">{{ $kpiFinalizados }}</div>
                <div class="ri-stat-label text-[11px] font-bold ri-text-soft mt-0.5">Finalizados</div>
            </div>
        </div>
    </div>

    {{-- Widgets del Dashboard --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Últimos Registros --}}
        <div class="ri-card p-6">
            <div class="ri-card-header flex items-center justify-between pb-3 mb-4 border-b border-[var(--ri-border-subtle)]">
                <div class="flex items-center gap-2.5 font-black text-sm ri-text">
                    <i class="fas fa-clock text-[var(--ri-accent)]"></i>
                    <span>Últimos Registros</span>
                </div>
                <a href="#usuarios" data-nav-modulo="usuarios" class="text-xs font-bold ri-text-accent hover:underline">
                    Ver Padrón
                </a>
            </div>
            <div class="table-container w-full overflow-x-auto">
                <table class="ri-table w-full text-xs">
                    <thead>
                        <tr>
                            <th class="text-left py-2 px-3">Nombre</th>
                            <th class="text-left py-2 px-3">Rol</th>
                            <th class="text-center py-2 px-3">Estado</th>
                        </tr>
                    </thead>
                    <tbody id="lastUsersBody">
                        @forelse($recientesSsr as $uRec)
                            @php
                                $codRolRec = strtoupper(trim((string) ($uRec->role_code ?? $uRec->role ?? '')));
                                $etiquetaRolRec = trim((string) ($uRec->role ?? ''));
                                if ($etiquetaRolRec === '' || strtoupper($etiquetaRolRec) === $codRolRec) {
                                    $etiquetaRolRec = $mapaRolesSsr[$codRolRec] ?? 'Participante';
                                }
                            @endphp
                            <tr class="hover:bg-[var(--ri-surface-muted)] transition">
                                <td class="py-2.5 px-3 font-extrabold ri-text">{{ $uRec->name }}</td>
                                <td class="py-2.5 px-3"><span class="ri-badge ri-badge-primary">{{ $etiquetaRolRec }}</span></td>
                                <td class="py-2.5 px-3 text-center"><span class="ri-badge ri-badge-accent">Activo</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-6 ri-text-soft">No hay registros recientes aún.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Top 5 Ranking --}}
        <div class="ri-card p-6">
            <div class="ri-card-header flex items-center justify-between pb-3 mb-4 border-b border-[var(--ri-border-subtle)]">
                <div class="flex items-center gap-2.5 font-black text-sm ri-text">
                    <i class="fas fa-trophy text-[var(--ri-gold)]"></i>
                    <span>Top 5 Ranking General</span>
                </div>
                <a href="#rankings" data-nav-modulo="rankings" class="text-xs font-bold ri-text-accent hover:underline">
                    Ver Ranking Completo →
                </a>
            </div>
            <div class="table-container w-full overflow-x-auto">
                <table class="ri-table w-full text-xs">
                    <thead>
                        <tr>
                            <th class="text-center py-2 px-3 w-10">Pos</th>
                            <th class="text-left py-2 px-3">Alumno</th>
                            <th class="text-center py-2 px-3">Puntos</th>
                            <th class="text-center py-2 px-3">Tiempo</th>
                        </tr>
                    </thead>
                    <tbody id="dashRankingBody">
                        @forelse($rankingSsr as $idx => $rRow)
                            @php
                                $seg = (int) ($rRow->tiempo_invertido_seg ?? 0);
                                $tiempoFmt = $seg > 0 ? sprintf('%02dm %02ds', intdiv($seg, 60), $seg % 60) : '-';
                            @endphp
                            <tr class="hover:bg-[var(--ri-surface-muted)] transition">
                                <td class="text-center py-2.5 px-3 font-mono font-black text-amber-500">#{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3 font-extrabold ri-text">{{ $rRow->nombre_alumno ?? 'Participante' }}</td>
                                <td class="text-center py-2.5 px-3 font-mono font-black text-teal-600 dark:text-teal-400">{{ (int) round((float) ($rRow->calificacion_obtenida ?? 0)) }} pts</td>
                                <td class="text-center py-2.5 px-3 ri-text-soft font-mono text-[11px]">{{ $tiempoFmt }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-6 ri-text-soft">Aún no hay exámenes validados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Analítica Real por Subsistema y Eje Temático (Oculta subsistema para Directores de Escuela según PLA-143) --}}
    <div class="grid grid-cols-1 {{ $esAmbitoEscuela ? 'lg:grid-cols-1' : 'lg:grid-cols-2' }} gap-6" id="dashAnaliticaGrid">
        @if(!$esAmbitoEscuela)
        <div class="ri-card p-6">
            <div class="ri-card-header flex items-center justify-between pb-3 mb-4 border-b border-[var(--ri-border-subtle)]">
                <div class="flex items-center gap-2.5 font-black text-sm ri-text">
                    <i class="fas fa-layer-group text-[var(--ri-accent)]"></i>
                    <span>Participación Real por Subsistema (Bachilleratos Inscritos)</span>
                    <span class="sr-only">Participación Real por Subsistema EMS</span>
                </div>
                <span class="text-[11px] font-bold ri-text-soft" id="dashPlantelesActivosLbl">{{ $plantelesActivosSsr }} escuelas inscritas</span>
            </div>
            <div id="dashSubsistemasBars" data-ri-autolist="gridDashSubsistemas" data-ri-empty="Sin datos de subsistemas disponibles." class="space-y-3 text-xs">
                @forelse($subsistemasSsr as $subSsr)
                    @php
                        $inscSub = (int) ($subSsr->alumnos_inscritos ?? 0);
                        $pctSub = $inscSub > 0 ? min(100, (int) round(($inscSub / $maxAlumnosSub) * 100)) : 0;
                    @endphp
                    <div data-ri-item="1">
                        <div class="flex justify-between font-bold mb-1">
                            <span class="ri-text">{{ $subSsr->nombre_subsistema ?? $subSsr->codigo_subsistema ?? '' }} ({{ (int) ($subSsr->planteles_activos ?? 0) }} escuelas)</span>
                            <span class="ri-text-accent font-mono">{{ $inscSub }} inscritos</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                            <div class="h-2 rounded-full bg-[var(--ri-accent)] transition-all duration-300 w-0" data-ri-bar-width="{{ $pctSub }}"></div>
                        </div>
                    </div>
                @empty
                    <p class="ri-text-soft" data-ri-empty-row="1">Sin datos de subsistemas disponibles.</p>
                @endforelse
            </div>
            <div class="mt-4">
                @include('partials.ri-datagrid-footer', ['gridId' => 'gridDashSubsistemas', 'etiqueta' => 'subsistemas'])
            </div>
        </div>
        @endif

        <div class="ri-card p-6">
            <div class="ri-card-header flex items-center justify-between pb-3 mb-4 border-b border-[var(--ri-border-subtle)]">
                <div class="flex items-center gap-2.5 font-black text-sm ri-text">
                    <i class="fas fa-atom text-[var(--ri-gold)]"></i>
                    <span>Desempeño Académico por Eje Temático</span>
                </div>
                <span class="text-[11px] font-bold ri-text-soft" id="dashPromedioGlobalLbl">Prom. {{ $promedioGeneralSsr }} pts</span>
            </div>
            <div id="dashEjesBars" class="space-y-3 text-xs">
                @forelse($ejesSsr as $ejeSsr)
                    @php
                        $promEje = (float) ($ejeSsr->promedio_calificacion ?? 0);
                        $pctEje = $promEje > 0 ? min(100, (int) round($promEje)) : 0;
                    @endphp
                    <div>
                        <div class="flex justify-between font-bold mb-1">
                            <span class="ri-text">{{ $ejeSsr->nombre_eje ?? $ejeSsr->codigo_eje ?? 'Eje' }}</span>
                            <span class="text-amber-600 dark:text-amber-300 font-mono">{{ (int) ($ejeSsr->total_inscritos ?? 0) }} alumnos · Prom. {{ $promEje }}</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                            <div class="h-2 rounded-full bg-amber-500 transition-all duration-300 w-0" data-ri-bar-width="{{ $pctEje }}"></div>
                        </div>
                    </div>
                @empty
                    <p class="ri-text-soft">Sin métricas registradas por eje.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
