<div class="ri-page w-full space-y-8">
    @php
        $listaEstimulos = collect($estimulos ?? ($convocatoria?->estimulos ?? []));
        $est6to = $listaEstimulos->firstWhere('codigo_estimulo', 'EST6TO');
        $estMenor = $listaEstimulos->firstWhere('codigo_estimulo', 'ESTMENOR');
        $estDocente = $listaEstimulos->firstWhere('codigo_estimulo', 'ESTDOCENTE');
        $estPlantel = $listaEstimulos->firstWhere('codigo_estimulo', 'ESTPLANTEL');
        $otrosEstimulos = $listaEstimulos->reject(fn ($e) => in_array($e->codigo_estimulo, ['EST6TO', 'ESTMENOR', 'ESTDOCENTE', 'ESTPLANTEL'], true));
        $seccionesRec = collect($seccionesReconocimientos ?? []);
    @endphp

    <!-- Encabezado de Página -->
    <header class="ri-page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 flex-1">
            <span class="ri-page-kicker inline-flex items-center gap-2">
                <i class="fas fa-trophy"></i> Estímulos Académicos e Institucionales · {{ $convocatoria?->codigo_convocatoria ?? 'Vigente' }}
            </span>
            <h1 class="ri-page-title mt-1">
                Premiación y Reconocimientos Oficiales
            </h1>
            <p class="ri-page-subtitle mt-1">
                {{ $convocatoria?->institucion_convocante ?? 'El Instituto Tecnológico del Norte de Nayarit y el TecNM' }} otorgan los siguientes estímulos a los talentos destacados en la edición {{ $convocatoria?->anio ?? date('Y') }}.
            </p>
        </div>

        <div class="shrink-0">
            <a href="{{ route('login') }}"
               class="ri-btn ri-btn-gold">
                <i class="fas fa-arrow-right-to-bracket"></i>
                <span>Acceso a Plataforma ITNN</span>
            </a>
        </div>
    </header>

    <!-- Grid de Estímulos Oficiales -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

        <!-- Tarjeta 1: Para Estudiantes de 6° Semestre -->
        <article class="ri-card border-t-4 border-[var(--ri-primary)] p-6 sm:p-8 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4 gap-2">
                    <span class="ri-badge ri-badge-primary">{{ $est6to?->tipo_destinatario ?? 'ALUMNOS 6TO' }}</span>
                    <span class="text-xs font-mono font-bold ri-text-accent">6° Semestre</span>
                </div>

                <div class="size-14 rounded-2xl bg-[var(--ri-primary)] text-white flex items-center justify-center text-2xl mb-4">
                    <i class="fas fa-graduation-cap"></i>
                </div>

                <h2 class="ri-section-title text-2xl uppercase">
                    {{ $est6to?->titulo ?? 'Estudiantes de 6° Semestre' }}
                </h2>
                <p class="ri-help mt-1">
                    1er, 2° y 3er Lugar por cada categoría disciplinar.
                </p>

                <div class="mt-5 p-4 bg-slate-50 rounded-xl border border-slate-200">
                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed font-semibold">
                        {{ $est6to?->descripcion ?? 'Pase directo a cualquier carrera de ingeniería del ITNN sin examen de admisión + Beca del 100% en inscripción del primer semestre + Medalla oficial y Diploma de Excelencia Académica.' }}
                    </p>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-200 text-xs font-semibold ri-text-accent">
                Aplica para la oferta educativa oficial de {{ $convocatoria?->institucion_convocante ?? 'Instituto Tecnológico del Norte de Nayarit' }}.
            </div>
        </article>

        <!-- Tarjeta 2: Para Estudiantes de 2° y 4° Semestre -->
        <article class="ri-card border-t-4 border-[var(--ri-amber)] p-6 sm:p-8 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4 gap-2">
                    <span class="ri-badge ri-badge-gold">{{ $estMenor?->tipo_destinatario ?? 'ALUMNOS MENORES' }}</span>
                    <span class="text-xs font-mono font-bold text-[var(--ri-oro-700)]">2° y 4° Semestre</span>
                </div>

                <div class="size-14 rounded-2xl bg-[var(--ri-gold)] text-[var(--ri-marino-950)] flex items-center justify-center text-2xl mb-4">
                    <i class="fas fa-seedling"></i>
                </div>

                <h2 class="ri-section-title text-2xl uppercase">
                    {{ $estMenor?->titulo ?? 'Estudiantes de 2° y 4° Semestre' }}
                </h2>
                <p class="ri-help mt-1">
                    Premios de consolidación y proyección de talento temprano.
                </p>

                <div class="mt-5 p-4 bg-slate-50 rounded-xl border border-slate-200">
                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed font-semibold">
                        {{ $estMenor?->descripcion ?? 'Constancia de Alto Rendimiento con valor curricular + Incorporación prioritaria al Expediente de Talento Académico ITNN + Kits tecnológicos oficiales.' }}
                    </p>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-200 text-xs font-semibold text-[var(--ri-oro-800)]">
                Impulso al talento académico regional.
            </div>
        </article>

    </div>

    <!-- Reconocimientos Institucionales (Planteles y Docentes Asesores) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
        <!-- Plantel Campeón -->
        <div class="p-6 rounded-2xl bg-[var(--ri-accent)] text-white shadow-natural flex items-center gap-5">
            <div class="size-16 rounded-2xl bg-white/15 flex items-center justify-center text-3xl shrink-0">
                <i class="fas fa-shield-cat"></i>
            </div>
            <div>
                <span class="ri-page-kicker block">{{ $estPlantel?->tipo_destinatario ?? 'PLANTEL' }}</span>
                <h3 class="font-display text-2xl uppercase mt-0.5">{{ $estPlantel?->titulo ?? 'Plantel Campeón' }}</h3>
                <p class="text-xs text-[var(--ri-cielo-100)] mt-1 leading-relaxed">
                    {{ $estPlantel?->descripcion ?? 'Trofeo Conmemorativo "Garra Iguana" al plantel con mayor puntuación global acumulada + Reconocimiento institucional a la excelencia académica y directiva.' }}
                </p>
            </div>
        </div>

        <!-- Docentes Asesores -->
        <div class="p-6 rounded-2xl bg-[var(--ri-primary)] text-white shadow-natural flex items-center gap-5">
            <div class="size-16 rounded-2xl bg-white/15 flex items-center justify-center text-3xl shrink-0">
                <i class="fas fa-chalkboard-user"></i>
            </div>
            <div>
                <span class="ri-page-kicker block">{{ $estDocente?->tipo_destinatario ?? 'DOCENTES' }}</span>
                <h3 class="font-display text-2xl uppercase mt-0.5">{{ $estDocente?->titulo ?? 'Docentes Asesores y Evaluadores' }}</h3>
                <p class="text-xs text-[var(--ri-cielo-100)] mt-1 leading-relaxed">
                    {{ $estDocente?->descripcion ?? 'Constancia institucional de asesoría y validación académica con valor curricular ante la Dirección General del TecNM.' }}
                </p>
            </div>
        </div>
    </div>

    @if($otrosEstimulos->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-4">
            @foreach($otrosEstimulos as $oe)
                <div class="ri-card p-4">
                    <span class="ri-badge ri-badge-primary mb-2">{{ $oe->tipo_destinatario }}</span>
                    <h4 class="font-bold text-sm text-slate-900">{{ $oe->titulo }}</h4>
                    <p class="text-xs text-slate-600 mt-1">{{ $oe->descripcion }}</p>
                </div>
            @endforeach
        </div>
    @endif

    @if($seccionesRec->isNotEmpty())
        <section class="ri-card p-5 space-y-3">
            <h2 class="ri-section-title text-sm uppercase flex items-center gap-2">
                <i class="fas fa-certificate ri-text-accent"></i>
                <span>Vigencia y Validación de Reconocimientos Oficiales</span>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($seccionesRec as $sr)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <strong class="block text-slate-900">{{ $sr->titulo_seccion }}</strong>
                        <p class="text-slate-600 mt-1 leading-relaxed">{{ $sr->contenido_texto }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if(!empty($casosNoPrevistos?->contenido_texto))
        <section class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs leading-relaxed">
            <strong class="uppercase tracking-wider block mb-1">
                <i class="fas fa-gavel mr-1"></i> {{ $casosNoPrevistos->titulo_seccion ?? 'Casos No Previstos' }}
            </strong>
            <span>{{ $casosNoPrevistos->contenido_texto }}</span>
        </section>
    @endif
</div>
