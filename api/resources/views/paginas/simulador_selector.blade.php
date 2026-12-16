@php
    $perfilesPersonas = \Illuminate\Support\Facades\DB::table('vw_personas_identidad')
        ->where('curp', 'like', 'DEMO%')
        ->get()
        ->keyBy('curp');

    $examenesDemo = \Illuminate\Support\Facades\DB::table('vw_examenes_asignados')
        ->where('curp_alumno', 'like', 'DEMO%')
        ->get()
        ->keyBy('curp_alumno');

    $nombreDemo = static function (string $curp, string $fallback) use ($perfilesPersonas): string {
        $p = $perfilesPersonas->get($curp);
        if (!$p) {
            return $fallback;
        }
        $completo = trim(($p->nombre ?? '') . ' ' . ($p->primer_apellido ?? '') . ' ' . ($p->segundo_apellido ?? ''));
        return $completo !== '' ? $completo : $fallback;
    };

    $folioDemo = static function (string $curp, string $fallback) use ($examenesDemo): string {
        $ex = $examenesDemo->get($curp);
        return !empty($ex?->folio_examen) ? (string) $ex->folio_examen : $fallback;
    };

    $plantelesSandbox = \Illuminate\Support\Facades\DB::table('vw_planteles_sandbox')
        ->where('clave_plantel', 'like', '18DEMO%')
        ->orderBy('clave_plantel')
        ->get()
        ->keyBy('clave_plantel');

    $cuentasSandbox = \Illuminate\Support\Facades\DB::table('vw_usuarios_seguridad_principal')
        ->where('activo', 1)
        ->where('curp', 'like', 'DEMO%')
        ->orderBy('clave_plantel')
        ->orderBy('codigo_rol')
        ->get();

    $cuentasPorPlantelSandbox = $cuentasSandbox->groupBy('clave_plantel');
    $plantelDemoPrincipal = $plantelesSandbox->get('18DEMO0001D')?->nombre ?? 'Plantel Demo Sandbox (18DEMO0001D)';

    $tarjetasAlumnos = [
        [
            'curp' => 'DEMO010101HNNSAL01',
            'badge' => 'DEMO 01 · MATEMÁTICAS',
            'badge_class' => 'bg-teal-100 text-teal-900 border-teal-300',
            'border_hover' => 'hover:border-teal-500',
            'title_hover' => 'group-hover:text-teal-700',
            'folio_color' => 'text-teal-700',
            'btn_class' => 'text-white bg-teal-600 hover:bg-teal-500',
            'btn_label' => '⚡ Iniciar Examen Matemáticas',
            'nombre_fallback' => 'JUAN CARLOS HERNANDEZ SALAZAR',
            'plantel_label' => $plantelDemoPrincipal,
            'folio_fallback' => 'EX-SIM-DEMO-01',
            'eje_label' => 'Matemáticas y Ciencias Básicas',
        ],
        [
            'curp' => 'DEMO010101HNNSAL02',
            'badge' => 'DEMO 02 · FÍSICA',
            'badge_class' => 'bg-amber-100 text-amber-900 border-amber-300',
            'border_hover' => 'hover:border-amber-500',
            'title_hover' => 'group-hover:text-amber-700',
            'folio_color' => 'text-amber-700',
            'btn_class' => 'text-slate-950 bg-amber-400 hover:bg-amber-300',
            'btn_label' => '⚡ Iniciar Examen Física',
            'nombre_fallback' => 'ALVARO DEMO MONTES CASTILLO',
            'plantel_label' => $plantelDemoPrincipal,
            'folio_fallback' => 'EX-SIM-DEMO-02',
            'eje_label' => 'Física Aplicada',
        ],
        [
            'curp' => 'DEMO010101HNNSAL03',
            'badge' => 'DEMO 03 · QUÍMICA',
            'badge_class' => 'bg-sky-100 text-sky-900 border-sky-300',
            'border_hover' => 'hover:border-sky-500',
            'title_hover' => 'group-hover:text-sky-700',
            'folio_color' => 'text-sky-700',
            'btn_class' => 'text-white bg-sky-600 hover:bg-sky-500',
            'btn_label' => '⚡ Iniciar Examen Química',
            'nombre_fallback' => 'BEATRIZ DEMO SANDOVAL LOPEZ',
            'plantel_label' => $plantelDemoPrincipal,
            'folio_fallback' => 'EX-SIM-DEMO-03',
            'eje_label' => 'Química e Innovación',
        ],
    ];
@endphp
<x-layouts.app title="Simulador Oficial de Exámenes y Roles — Reto Iguana 2027">
    <div class="min-h-[calc(100vh-8rem)] w-full py-8 px-4 sm:px-6 lg:px-8 font-sans space-y-8 max-w-7xl mx-auto bg-white text-slate-900">

        <!-- Encabezado Monumental Institucional -->
        <div class="ri-simulador-hero rounded-3xl p-6 sm:p-8 text-white shadow-2xl border border-white/10 relative overflow-hidden">
            
            <div class="absolute -right-16 -bottom-16 size-72 rounded-full bg-teal-500/10 blur-3xl pointer-events-none"></div>
            <div class="absolute right-40 -top-16 size-56 rounded-full bg-amber-400/15 blur-2xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider text-amber-300 bg-black/40 border border-amber-400/40 shadow-xs">
                        <span class="size-2 rounded-full bg-amber-400 animate-ping"></span>
                        <span>Modo Inducción y Familiarización con la Plataforma</span>
                    </div>
                    <h1 class="text-2xl sm:text-4xl font-black text-white uppercase tracking-tight font-montserrat">
                        Simulador Oficial <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-400 via-yellow-200 to-teal-300">Reto Iguana 2027</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-200 max-w-2xl leading-relaxed">
                        Para que todos los participantes se familiaricen con la plataforma, el temporizador en servidor, el guardado automático de respuestas y la gestión institucional, <strong>el ingreso al simulador se realiza exclusivamente mediante cuentas demo</strong> preconfiguradas sin valor oficial en el certamen.
                    </p>
                </div>

                <div class="bg-black/30 backdrop-blur-md border border-white/15 rounded-2xl p-4 sm:p-5 shrink-0 space-y-2 text-xs min-w-[260px]">
                    <div class="flex items-center justify-between pb-2 border-b border-white/10">
                        <span class="text-slate-300 font-bold uppercase text-[10px]">Cuentas Demo:</span>
                        <span class="font-mono font-black text-amber-300">{{ max(14, $perfilesPersonas->count()) }} Disponibles</span>
                    </div>
                    <div class="flex items-center justify-between pb-2 border-b border-white/10">
                        <span class="text-slate-300 font-bold uppercase text-[10px]">Validez Oficial:</span>
                        <span class="font-bold text-rose-300">Sandbox (Sin Valor)</span>
                    </div>
                    <div class="flex items-center justify-between pb-2 border-b border-white/10">
                        <span class="text-slate-300 font-bold uppercase text-[10px]">Saneamiento:</span>
                        <span class="font-bold text-teal-300">Reset Atómico SP</span>
                    </div>
                    <form method="POST" action="{{ route('sandbox.reiniciar') }}" class="pt-1">
                        @csrf
                        <button type="submit" class="w-full py-2 px-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black uppercase tracking-wider text-[11px] transition cursor-pointer">
                            Reiniciar Datos Sandbox Ahora
                        </button>
                    </form>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="ri-alert ri-alert-success flex items-center gap-3 p-4 rounded-2xl text-xs font-bold">
                <i class="fas fa-check-circle text-lg"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Alerta de Política Sandbox -->
        <div class="ri-alert ri-alert-warning flex items-start gap-3 p-4 rounded-2xl">
            <span class="text-2xl leading-none">🛡️</span>
            <div class="text-xs space-y-1">
                <strong class="font-bold">Aviso Pedagógico de Seguridad y Privacidad:</strong>
                <p class="leading-relaxed">
                    Las cuentas demo operan en un entorno aislado de pruebas. Las respuestas ingresadas y evaluaciones realizadas quedan registradas para tu práctica, pero <strong>no cuentan con validez oficial ni alteran los rankings del certamen</strong>. Las cuentas demo tienen restringido el cambio de contraseña y pueden ser saneadas periódicamente por la administración central.
                </p>
            </div>
        </div>

        <!-- SECCIÓN 1: ASPIRANTES SUSTENTANTES (EXÁMENES EN VIVO) -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <span class="ri-section-kicker">Pruebas en Vivo de Ciencias Básicas</span>
                    <h2 class="text-lg sm:text-xl font-black text-slate-900">
                        Simulación como Aspirante Sustentante
                    </h2>
                </div>
                <span class="ri-badge ri-badge-primary">Examen 1x1 Activo</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach($tarjetasAlumnos as $alumCard)
                    @php
                        $nombreRealAlum = $nombreDemo($alumCard['curp'], $alumCard['nombre_fallback']);
                        $folioRealAlum = $folioDemo($alumCard['curp'], $alumCard['folio_fallback']);
                    @endphp
                    <div class="p-5 rounded-3xl bg-white border-2 border-slate-200 {{ $alumCard['border_hover'] }} transition-all shadow-md flex flex-col justify-between space-y-4 group">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $alumCard['badge_class'] }} border font-mono">
                                    {{ $alumCard['badge'] }}
                                </span>
                                <span class="text-[10px] font-mono text-slate-500">90 Min</span>
                            </div>
                            <div>
                                <h3 class="font-black text-base text-slate-900 {{ $alumCard['title_hover'] }} transition">
                                    {{ $nombreRealAlum }}
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $alumCard['plantel_label'] }} · <span class="font-mono text-[10px] text-slate-400">{{ $alumCard['curp'] }}</span>
                                </p>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">Folio Examen:</span>
                                    <span class="font-mono font-bold {{ $alumCard['folio_color'] }}">{{ $folioRealAlum }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">Ejes de Conocimiento:</span>
                                    <span class="font-bold text-slate-800">Todos los ejes · {{ $alumCard['eje_label'] }}</span>
                                </div>
                            </div>
                        </div>
                        <a href="{{ url('/simulador?curp=' . $alumCard['curp']) }}"
                           class="w-full py-2.5 px-4 rounded-xl text-xs font-bold {{ $alumCard['btn_class'] }} transition flex items-center justify-between shadow-md cursor-pointer">
                            <span>{{ $alumCard['btn_label'] }}</span>
                            <i class="fas fa-arrow-right text-[11px]"></i>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- SECCIÓN 2: PERSONAL ACADÉMICO Y DIRECTIVO DE NIVEL MEDIO SUPERIOR -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <span class="ri-section-kicker">Gestión Escolar, Reactivos, Exámenes y Dictámenes</span>
                    <h2 class="text-lg sm:text-xl font-black text-slate-900">
                        Simulación de Roles de Nivel Medio Superior (Preparatorias, Colegios y Bachilleratos)
                    </h2>
                </div>
                <span class="ri-badge ri-badge-accent">Operación Sandbox Demo</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
                <!-- Director de Plantel -->
                <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4 flex flex-col justify-between">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-100 text-indigo-900 font-mono">
                                DIRECTOR(A) PLANTEL
                            </span>
                            <span class="text-xs text-slate-500">18DEMO0001D</span>
                        </div>
                        <h3 class="font-bold text-sm text-slate-900">
                            {{ $nombreDemo('DEMO010101HNNSDR02', 'FERNANDO SALGADO RIOS') }} (Director Demo)
                        </h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Administra alumnos, docentes, coordinadores y reactivos Demo dentro de su escuela de nivel medio superior.
                        </p>
                    </div>
                    <a href="{{ url('/simulador?curp=DEMO010101HNNSDR02') }}"
                       class="w-full py-2 px-3 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition flex items-center justify-between cursor-pointer">
                        <span>⚡ Entrar como Director</span>
                        <i class="fas fa-sign-in-alt text-[10px]"></i>
                    </a>
                </div>

                <!-- Coordinador de Plantel -->
                <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4 flex flex-col justify-between">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-900 font-mono">
                                COORDINADOR(A)
                            </span>
                            <span class="text-xs text-slate-500">18DEMO0001D</span>
                        </div>
                        <h3 class="font-bold text-sm text-slate-900">
                            {{ $nombreDemo('DEMO010101HNNSCO03', 'CARMEN DELGADILLO LOPEZ') }} (Coordinadora Demo)
                        </h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Valida expedientes, ensambla exámenes y edita reactivos Demo de su bachillerato o preparatoria.
                        </p>
                    </div>
                    <a href="{{ url('/simulador?curp=DEMO010101HNNSCO03') }}"
                       class="w-full py-2 px-3 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition flex items-center justify-between cursor-pointer">
                        <span>⚡ Entrar como Coordinadora</span>
                        <i class="fas fa-sign-in-alt text-[10px]"></i>
                    </a>
                </div>

                <!-- Docente de Bachillerato -->
                <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4 flex flex-col justify-between">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-teal-100 text-teal-900 font-mono">
                                DOCENTE PLANTEL
                            </span>
                            <span class="text-xs text-slate-500">18DEMO0001D</span>
                        </div>
                        <h3 class="font-bold text-sm text-slate-900">
                            {{ $nombreDemo('DEMO010101HNNSDO05', 'RICARDO MENDOZA TORRES') }} (Docente Demo)
                        </h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Elabora, edita e ilustra reactivos Demo y consulta reactivos críticos y reporte pedagógico.
                        </p>
                    </div>
                    <a href="{{ url('/simulador?curp=DEMO010101HNNSDO05') }}"
                       class="w-full py-2 px-3 rounded-xl text-xs font-bold text-white bg-teal-700 hover:bg-teal-600 transition flex items-center justify-between cursor-pointer">
                        <span>⚡ Entrar como Docente</span>
                        <i class="fas fa-sign-in-alt text-[10px]"></i>
                    </a>
                </div>

                <!-- Docente Evaluador -->
                <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4 flex flex-col justify-between">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-purple-100 text-purple-900 font-mono">
                                EVALUADOR(A)
                            </span>
                            <span class="text-xs text-slate-500">TecNM | Norte Nayarit</span>
                        </div>
                        <h3 class="font-bold text-sm text-slate-900">
                            {{ $nombreDemo('DEMO010101HNNSEV04', 'MANUEL VALENZUELA ORTIZ') }} (Evaluador Demo)
                        </h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Edita reactivos y emite dictámenes colegiados con exclusión por plantel para total imparcialidad.
                        </p>
                    </div>
                    <a href="{{ url('/simulador?curp=DEMO010101HNNSEV04') }}"
                       class="w-full py-2 px-3 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition flex items-center justify-between cursor-pointer">
                        <span>⚡ Entrar como Evaluador</span>
                        <i class="fas fa-sign-in-alt text-[10px]"></i>
                    </a>
                </div>

                <!-- Orientador Vocacional -->
                <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4 flex flex-col justify-between">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-sky-100 text-sky-900 font-mono">
                                ORIENTADOR(A)
                            </span>
                            <span class="text-xs text-slate-500">18DEMO0001D</span>
                        </div>
                        <h3 class="font-bold text-sm text-slate-900">
                            {{ $nombreDemo('DEMO010101HNNSOR07', 'VALERIA RIOS CASTILLO') }} (Orientadora Demo)
                        </h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Acompaña perfiles vocacionales neutros de su preparatoria y analiza tendencias por macroárea.
                        </p>
                    </div>
                    <a href="{{ url('/simulador?curp=DEMO010101HNNSOR07') }}"
                       class="w-full py-2 px-3 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition flex items-center justify-between cursor-pointer">
                        <span>⚡ Entrar como Orientadora</span>
                        <i class="fas fa-sign-in-alt text-[10px]"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 3: ENTRENAMIENTO INTEGRAL POR SUBSISTEMA EMS (7 SUBSISTEMAS · CONV-SANDBOX-2027 · SPEC-035) -->
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="ri-section-kicker">Convocatoria Aislada CONV-SANDBOX-2027 · 7 Subsistemas EMS</span>
                    <h2 class="text-lg sm:text-xl font-black text-slate-900">
                        Entrenamiento por Subsistema de Nivel Medio Superior
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Cada subsistema cuenta con plantel confirmado ficticio, Director, Coordinador, Docente Evaluador, Orientador y Alumnos con exámenes mixtos (reactivos con y sin evidencia obligatoria), Misión Instinto L1/L2 y Kárdex.
                    </p>
                </div>
                <span class="ri-badge ri-badge-primary font-mono">{{ $plantelesSandbox->count() }} Subsistemas · {{ $cuentasSandbox->count() }} Cuentas</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($plantelesSandbox as $cctSbx => $plSbx)
                    @php
                        $staffSbx = $cuentasPorPlantelSandbox->get($cctSbx, collect())
                            ->filter(static fn ($c) => str_starts_with(strtoupper((string) $c->curp), 'DEMOD')
                                || str_starts_with(strtoupper((string) $c->curp), 'DEMOC')
                                || str_starts_with(strtoupper((string) $c->curp), 'DEMOE')
                                || str_starts_with(strtoupper((string) $c->curp), 'DEMOO')
                                || str_starts_with(strtoupper((string) $c->curp), 'DEMOA')
                                || str_starts_with(strtoupper((string) $c->curp), 'DEMOB'));
                        $etiquetasRolSbx = [
                            'DIR_EMS'    => 'Director',
                            'COORD_EMS'  => 'Coordinador',
                            'DOC_EVAL'   => 'Evaluador',
                            'DOC_ORIENT' => 'Orientador',
                            'ALUM'       => 'Alumno',
                        ];
                    @endphp
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-3 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-100 text-slate-800 font-mono">{{ $plSbx->codigo_subsistema ?? 'EMS' }}</span>
                                <span class="text-[10px] font-mono text-teal-700 font-bold">{{ $cctSbx }}</span>
                            </div>
                            <h3 class="font-extrabold text-xs sm:text-sm text-slate-900 leading-snug">{{ $plSbx->nombre }}</h3>
                        </div>
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @foreach($staffSbx as $ctaSbx)
                                @php
                                    $rolCodSbx = strtoupper((string) ($ctaSbx->codigo_rol ?? 'ALUM'));
                                    $etRol = $etiquetasRolSbx[$rolCodSbx] ?? $rolCodSbx;
                                    $esAl = $rolCodSbx === 'ALUM';
                                @endphp
                                <a href="{{ url('/simulador?curp=' . $ctaSbx->curp) }}"
                                   title="Entrar al Sandbox como {{ $ctaSbx->nombre_completo }} ({{ $etRol }})"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ $esAl ? 'bg-teal-50 text-teal-900 border border-teal-200 hover:bg-teal-600 hover:text-white' : 'bg-slate-100 text-slate-800 border border-slate-200 hover:bg-slate-900 hover:text-white' }}">
                                    <span>{{ $etRol }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Botón de Retorno a Inicio -->
        <div class="text-center pt-4">
            <a href="{{ route('inicio') }}" wire:navigate class="text-xs text-slate-600 hover:text-teal-700 transition font-bold inline-flex items-center gap-1.5">
                <i class="fas fa-arrow-left"></i>
                <span>Volver a la Portada Principal de la Convocatoria</span>
            </a>
        </div>

    </div>
</x-layouts.app>
