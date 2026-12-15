<div class="w-full max-w-none min-h-screen bg-white text-slate-900 font-sans selection:bg-[#bc955c] selection:text-[#0d1b33]"
     x-data="{
         slideActivo: 0,
         totalSlides: {{ max(1, count($carrusel)) }},
         modalPlanteles: false,
         iniciarCarrusel() {
             if (this.totalSlides > 1) {
                 setInterval(() => {
                     this.slideActivo = (this.slideActivo + 1) % this.totalSlides;
                 }, 6000);
             }
         },
         siguienteSlide() {
             this.slideActivo = (this.slideActivo + 1) % this.totalSlides;
         },
         anteriorSlide() {
             this.slideActivo = (this.slideActivo - 1 + this.totalSlides) % this.totalSlides;
         }
     }"
     x-init="iniciarCarrusel()">

    <!-- =========================================================================
         1. HERO CARRUSEL INSTITUCIONAL (Separación elegante en blanco, veladura iluminada y botones alineados sin scroll horizontal)
         ========================================================================= -->
    <div class="h-6 sm:h-8 lg:h-10 w-full bg-white border-b border-slate-200"></div>
    <section class="relative w-full h-[470px] sm:h-[530px] lg:h-[600px] overflow-hidden bg-[#0d1b33] text-white border-b-4 border-[#bc955c]" aria-labelledby="home-title">
        @if(!empty($fondoHeroUrl))
            <img src="{{ asset(ltrim((string) $fondoHeroUrl, '/')) }}"
                 alt="Sede Oficial ITNN Campus Ruiz"
                 aria-hidden="true"
                 loading="lazy" decoding="async"
                 class="absolute inset-0 w-full h-full object-cover object-center opacity-25 pointer-events-none">
        @endif
        <!-- Slides del Carrusel Fotográfico del Campus -->
        @foreach($carrusel as $idx => $slide)
            <div x-show="slideActivo === {{ $idx }}"
                 x-transition:enter="transition ease-out duration-700"
                 x-transition:enter-start="opacity-0 scale-105"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-500"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute inset-0 w-full h-full">
                <img src="{{ asset($slide['path']) }}"
                     alt="{{ $slide['alt'] }}"
                     width="1920" height="580"
                     @if($idx === 0) fetchpriority="high" @else loading="lazy" @endif
                     decoding="async"
                     class="w-full h-full object-cover object-center brightness-125 contrast-105">
            </div>
        @endforeach

        <!-- Veladura direccional ultra iluminada para apreciar el edificio, áreas verdes y mascota manteniendo contraste -->
        <div class="absolute inset-0 z-10 pointer-events-none"
             style="background-image: linear-gradient(90deg, rgba(9, 20, 38, 0.65) 0%, rgba(9, 20, 38, 0.32) 55%, rgba(9, 20, 38, 0.04) 100%), linear-gradient(0deg, rgba(9, 20, 38, 0.30) 0%, rgba(9, 20, 38, 0) 45%);"></div>

        <!-- Controles Prev / Next del Carrusel -->
        <button type="button" @click="anteriorSlide()"
                class="absolute left-3 sm:left-5 bottom-5 z-20 size-11 rounded-full border border-white/45 bg-[#091426]/70 hover:bg-[#091426]/95 text-white flex items-center justify-center transition cursor-pointer"
                aria-label="Imagen anterior">
            <i class="fas fa-chevron-left text-sm"></i>
        </button>
        <button type="button" @click="siguienteSlide()"
                class="absolute right-3 sm:right-5 bottom-5 z-20 size-11 rounded-full border border-white/45 bg-[#091426]/70 hover:bg-[#091426]/95 text-white flex items-center justify-center transition cursor-pointer"
                aria-label="Imagen siguiente">
            <i class="fas fa-chevron-right text-sm"></i>
        </button>

        <!-- Indicadores de Slide -->
        <div class="absolute bottom-6 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#091426]/65 border border-white/15">
            @foreach($carrusel as $idx => $slide)
                <button type="button"
                        @click="slideActivo = {{ $idx }}"
                        :class="slideActivo === {{ $idx }} ? 'w-8 bg-[#bc955c]' : 'w-3 bg-white/60 hover:bg-white'"
                        class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                        aria-label="Diapositiva {{ $idx + 1 }}">
                </button>
            @endforeach
        </div>

        <!-- Contenido Hero Superpuesto (docs/main) -->
        <div class="relative z-20 max-w-7xl mx-auto h-full flex flex-col justify-center px-4 sm:px-6 lg:px-8 py-8">
            <div class="max-w-3xl space-y-4">
                <p class="text-xs sm:text-sm font-bold uppercase tracking-[0.14em] text-[#f0d9a8]">
                    Tecnológico Nacional de México · Campus Norte de Nayarit · Ruiz
                </p>

                <h1 id="home-title" class="text-3xl sm:text-5xl lg:text-[3.2rem] font-black text-white tracking-tight font-montserrat leading-[1.1] drop-shadow-md">
                    Instituto Tecnológico del Norte de Nayarit
                </h1>

                <p class="text-base sm:text-lg text-[#e9eef6] font-medium leading-relaxed max-w-2xl">
                    Educación superior tecnológica en Ruiz, Nayarit y sede oficial de la <strong class="text-white font-bold">Olimpiada del Conocimiento Reto Iguana {{ $convocatoria?->anio ?? date('Y') }}</strong>.
                    <span class="block mt-1 text-sm sm:text-base text-[#ffcd65] font-semibold italic">
                        «{{ $convocatoria?->lema ?? 'Descubre tu talento, impulsa tu futuro' }}»
                    </span>
                </p>

                <div class="inline-flex max-w-full items-center gap-2 px-3.5 py-1.5 rounded-lg bg-[#0d1b33]/85 border border-[#bc955c]/50 text-xs font-semibold text-[#f0d9a8] leading-normal">
                    <i class="fas fa-school text-[#ffcd65] shrink-0"></i>
                    <span>Inscripción institucional: cada participante es registrado directamente por su Bachillerato o Preparatoria (sin auto pre-registro).</span>
                </div>

                @php
                    $logoEventoHero = !empty($convocatoria?->ruta_logotipo)
                        ? asset(ltrim((string) $convocatoria->ruta_logotipo, '/'))
                        : asset('images/logos/logo-reto-iguana.webp');
                @endphp
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3 pt-2">
                    <a href="#bienvenida-title"
                       class="px-3.5 sm:px-5 py-2.5 sm:py-3 rounded-lg font-bold text-xs sm:text-sm text-[#1b2028] bg-[#bc955c] hover:bg-[#cda76e] shadow-md transition inline-flex items-center gap-2 whitespace-nowrap">
                        <span>Explorar áreas del certamen</span>
                        <i class="fas fa-arrow-down text-xs"></i>
                    </a>

                    <a href="{{ route('convocatoria') }}" wire:navigate
                       class="px-3.5 sm:px-5 py-2.5 sm:py-3 rounded-lg font-bold text-xs sm:text-sm text-white border border-white/75 bg-white/10 hover:bg-white hover:text-[var(--itnn-navy)] transition inline-flex items-center gap-2 whitespace-nowrap">
                        <span>{{ $convocatoria?->nombre ? 'Convocatoria ' . ($convocatoria->anio ?? date('Y')) : 'Convocatoria Vigente' }}</span>
                    </a>

                    <a href="{{ route('login') }}"
                       class="px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-lg font-bold text-xs sm:text-sm text-white bg-[#0f766e] hover:bg-[#0d9488] border border-teal-400/50 shadow-md transition inline-flex items-center gap-2.5 whitespace-nowrap">
                        <img src="{{ $logoEventoHero }}" alt="Logo Reto Iguana" width="24" height="24" class="h-6 w-auto object-contain rounded-sm bg-white/95 p-0.5 shrink-0" data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}">
                        <span>Iniciar Sesión</span>
                    </a>

                    <a href="{{ route('simulador.acceso') }}" wire:navigate
                       class="px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-lg font-bold text-xs sm:text-sm text-[#ffcd65] border border-[#ffcd65]/50 bg-[#0d1b33]/85 hover:bg-[#14294d] transition inline-flex items-center gap-2 whitespace-nowrap">
                        <i class="fas fa-flask"></i>
                        <span>Simulador Sandbox</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         2. BIENVENIDA INSTITUCIONAL ITNN (docs/main: texto blanco + welcome-panel navy)
         ========================================================================= -->
    <section class="py-16 px-4 sm:px-6 lg:px-8 bg-white border-b border-slate-200" aria-labelledby="bienvenida-title">
        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <div class="lg:col-span-7 space-y-5">
                <div>
                    <h2 id="bienvenida-title" class="text-2xl sm:text-3xl font-black text-[var(--itnn-navy)] font-montserrat pb-3 relative">
                        Bienvenida al Certamen Académico
                        <span class="block w-14 h-1 bg-[#bc955c] mt-2.5"></span>
                    </h2>
                </div>
                <p class="text-base sm:text-lg text-[#243040] font-medium leading-relaxed">
                    El <strong class="text-[var(--itnn-navy)] font-bold">Instituto Tecnológico del Norte de Nayarit</strong> (TecNM | Norte Nayarit), con sede en Ruiz, Nayarit, da la bienvenida a todas las Escuelas de Nivel Medio Superior participantes en la Olimpiada Regional del Conocimiento.
                </p>
                <p class="text-sm sm:text-base text-[#475569] leading-relaxed">
                    El certamen <strong class="text-[var(--itnn-navy)]">Reto Iguana {{ $convocatoria?->anio ?? date('Y') }}</strong> es un espacio académico neutral, científico e incluyente diseñado para reconocer el talento estudiantil de preparatorias, colegios y bachilleratos en igualdad de condiciones por subsistema.
                </p>
                <p class="text-sm text-[#475569] leading-relaxed">
                    A través de las evaluaciones de ciencias básicas y la experiencia interactiva <strong class="text-[#0f766e]">Misión Instinto</strong>, los estudiantes descubren sus fortalezas y afinidades en las 15 macroáreas universales del conocimiento con total imparcialidad vocacional.
                </p>
            </div>

            <div class="lg:col-span-5">
                <div class="welcome-panel p-7 sm:p-8 rounded-2xl text-white shadow-xl"
                     style="background-image: linear-gradient(135deg, var(--itnn-navy) 0%, #0d1b33 100%);">
                    <p class="text-lg font-bold text-[#ffcd65] mb-4">En Reto Iguana {{ $convocatoria?->anio ?? date('Y') }} puedes</p>
                    <ul class="space-y-3.5 text-sm text-[#eef2f8] mb-6">
                        <li class="flex items-start gap-2.5">
                            <i class="fas fa-check text-[#ffcd65] mt-1 shrink-0"></i>
                            <span>Representar a tu Escuela de Nivel Medio Superior bajo equidad por subsistema y exclusión de reactivos de tu mismo plantel.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fas fa-check text-[#ffcd65] mt-1 shrink-0"></i>
                            <span>Explorar tus intereses y habilidades junto a Tekí en Misión Instinto y recibir orientación vocacional universal e imparcial.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fas fa-check text-[#ffcd65] mt-1 shrink-0"></i>
                            <span>Obtener constancias y reconocimientos oficiales verificables en el Libro Maestro con firma digital y código QR.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fas fa-check text-[#ffcd65] mt-1 shrink-0"></i>
                            <span>Practicar en el Simulador Sandbox aislado antes de tu fecha programada de evaluación.</span>
                        </li>
                    </ul>
                    <a href="{{ route('convocatoria') }}" wire:navigate
                       class="inline-flex items-center justify-center gap-2 w-full py-3 px-4 rounded-lg font-bold text-sm text-[#1b2028] bg-[#bc955c] hover:bg-[#cda76e] transition shadow-md">
                        <span>Consultar Bases de la Convocatoria</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         3. ÁREAS DE CONOCIMIENTO Y ORIENTACIÓN VOCACIONAL IMPARCIAL (PLA-129)
         ========================================================================= -->
    <section id="ejes-evaluacion" class="py-16 px-4 sm:px-6 lg:px-8 bg-[#f4f6f9] border-b border-slate-200" aria-labelledby="ejes-neutral-title">
        <div class="max-w-7xl mx-auto">
            <header class="max-w-3xl mb-10">
                <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#0f766e] mb-1">
                    <i class="fas fa-scale-balanced"></i> Certamen Académico Imparcial · Estrategia de Orientación Regional
                </span>
                <h2 id="ejes-neutral-title" class="text-2xl sm:text-3xl font-black text-[var(--itnn-navy)] font-montserrat pb-3">
                    Áreas de Evaluación y Exploración Vocacional Universal
                    <span class="block w-14 h-1 bg-[#bc955c] mt-2.5"></span>
                </h2>
                <p class="text-base text-[#5b6570]">
                    La olimpiada evalúa competencias transversales de nivel medio superior y brinda un diagnóstico vocacional neutro en las 15 macroáreas del conocimiento, independiente de cualquier oferta educativa específica.
                </p>
            </header>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <article class="career-card flex flex-col p-7 rounded-xl bg-white border border-[#e2e6ea] border-t-4 border-t-[#bc955c] shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-200">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div class="size-14 rounded-2xl bg-teal-50 border border-teal-200 flex items-center justify-center text-teal-800 text-2xl">
                            <i class="fas fa-square-root-variable"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-black uppercase bg-slate-100 text-slate-800">Ciencias Exactas</span>
                    </div>
                    <h3 class="text-lg font-bold text-[var(--itnn-navy)] leading-snug mb-1.5">
                        Matemáticas, Física y Razonamiento Lógico
                    </h3>
                    <p class="text-xs font-bold text-[#0f766e] mb-3 uppercase tracking-wide">
                        Pensamiento Analítico · Resolución de Problemas
                    </p>
                    <p class="text-sm text-[#4a5568] leading-relaxed flex-1">
                        Evaluación de modelado matemático, álgebra, cálculo, física fundamental y abstracción lógica aplicada a desafíos científicos reales.
                    </p>
                    <a href="{{ route('categorias') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 mt-4 text-sm font-bold text-[var(--itnn-navy)] hover:text-[#0f766e] hover:underline transition">
                        <span>Ver ejes temáticos y categorías</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </article>

                <article class="career-card flex flex-col p-7 rounded-xl bg-white border border-[#e2e6ea] border-t-4 border-t-[#0f766e] shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-200">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div class="size-14 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-800 text-2xl">
                            <i class="fas fa-flask-vial"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-black uppercase bg-slate-100 text-slate-800">Ciencias Naturales</span>
                    </div>
                    <h3 class="text-lg font-bold text-[var(--itnn-navy)] leading-snug mb-1.5">
                        Química, Biología y Sustentabilidad
                    </h3>
                    <p class="text-xs font-bold text-[#0f766e] mb-3 uppercase tracking-wide">
                        Método Científico · Entorno y Biotecnología
                    </p>
                    <p class="text-sm text-[#4a5568] leading-relaxed flex-1">
                        Análisis experimental de sistemas químicos, biológicos y ecológicos enfocados en la preservación ambiental y el bienestar comunitario.
                    </p>
                    <a href="{{ route('categorias') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 mt-4 text-sm font-bold text-[var(--itnn-navy)] hover:text-[#0f766e] hover:underline transition">
                        <span>Ver ejes temáticos y categorías</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </article>

                <article class="career-card flex flex-col p-7 rounded-xl bg-white border border-[#e2e6ea] border-t-4 border-t-[var(--itnn-navy)] shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-200">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div class="size-14 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-800 text-2xl">
                            <i class="fas fa-compass"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-black uppercase bg-slate-100 text-slate-800">Orientación Neutra</span>
                    </div>
                    <h3 class="text-lg font-bold text-[var(--itnn-navy)] leading-snug mb-1.5">
                        Ciencias Administrativas y Perfil en 15 Macroáreas
                    </h3>
                    <p class="text-xs font-bold text-[#0f766e] mb-3 uppercase tracking-wide">
                        Gestión Estratégica · Diagnóstico Sin Sesgo
                    </p>
                    <p class="text-sm text-[#4a5568] leading-relaxed flex-1">
                        Toma de decisiones económico-administrativas y exploración vocacional universal para que cada estudiante descubra su vocación con libertad.
                    </p>
                    <a href="{{ route('convocatoria') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 mt-4 text-sm font-bold text-[var(--itnn-navy)] hover:text-[#0f766e] hover:underline transition">
                        <span>Consultar bases de participación</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </article>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         4. CONVOCATORIAS Y AVISOS CTA (Franja institucional Navy -> Teal sin guinda)
         ========================================================================= -->
    <section class="py-14 px-4 sm:px-6 lg:px-8 text-white"
             style="background-image: linear-gradient(120deg, #0d1b33 0%, #14294d 55%, #0f766e 100%);"
             aria-labelledby="convocatoria-cta-title">
        <div class="max-w-7xl mx-auto flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#f0d9a8]">Convocatorias</p>
                <h2 id="convocatoria-cta-title" class="text-2xl sm:text-3xl font-black text-white font-montserrat">
                    {{ $convocatoria?->nombre ?? 'Olimpiada del Conocimiento Reto Iguana ' . ($convocatoria?->anio ?? date('Y')) }}
                </h2>
                <p class="text-sm sm:text-base text-[#e9eef6] leading-relaxed">
                    {{ $convocatoria?->objetivo_general ?: 'Consulta las bases oficiales, el cronograma vigente, las categorías de participación y los estímulos académicos del ITNN.' }}
                </p>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-[#f0d9a8] pt-1">
                    @if(!empty($convocatoria?->periodo))
                        <span><i class="fas fa-clock mr-1"></i> Periodo: <strong>{{ $convocatoria->periodo }}</strong></span>
                        <span>·</span>
                    @endif
                    <span><i class="fas fa-calendar-day mr-1"></i> Inicio Inscripciones: <strong>{{ !empty($convocatoria?->fecha_inicio_inscripcion) ? \Carbon\Carbon::parse($convocatoria->fecha_inicio_inscripcion)->format('d/m/Y') : 'Vigente' }}</strong></span>
                    <span>·</span>
                    <span><i class="fas fa-calendar-check mr-1"></i> Cierre Registro: <strong>{{ !empty($convocatoria?->fecha_cierre_inscripcion) ? \Carbon\Carbon::parse($convocatoria->fecha_cierre_inscripcion)->format('d/m/Y') : 'Vigente' }}</strong></span>
                    <span>·</span>
                    <span><i class="fas fa-trophy mr-1"></i> Fecha Evento: <strong>{{ !empty($convocatoria?->fecha_evento) ? \Carbon\Carbon::parse($convocatoria->fecha_evento)->format('d/m/Y') : 'Por definir' }}</strong></span>
                    <span>·</span>
                    <span><i class="fas fa-location-dot mr-1"></i> Sede: <strong>{{ $convocatoria?->sede_campus ?? ($perfilItnn?->nombre_oficial ?? ($perfilItnn?->nombre_institucion ?? 'TecNM | Norte Nayarit · Campus Ruiz')) }}</strong></span>
                    <span>·</span>
                    <span><i class="fas fa-school mr-1"></i> Bachilleratos acreditados: <strong>{{ count($plantelesValidados ?? []) }}</strong></span>
                </div>
                @php
                    $fasesRender = collect($fasesConvocatoria ?? ($convocatoria?->fases ?? []))->sortBy('numero_fase');
                @endphp
                @if($fasesRender->isNotEmpty())
                    <div class="pt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
                        @foreach($fasesRender as $fasePortal)
                            <div class="px-3 py-2.5 rounded-lg bg-white/10 border border-white/20 backdrop-blur-xs">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-[#f0d9a8]">Fase {{ $fasePortal->numero_fase }} · {{ $fasePortal->modalidad }}</span>
                                <span class="block font-bold text-white">{{ $fasePortal->nombre }}</span>
                                <span class="block text-[11px] text-[#e9eef6] mt-0.5 font-mono">
                                    {{ \Carbon\Carbon::parse($fasePortal->fecha_inicio)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($fasePortal->fecha_fin)->format('d/m/Y') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if(!empty($casosNoPrevistos?->contenido_texto))
                    <div class="mt-3 p-3 rounded-lg bg-[#091426]/65 border border-[#bc955c]/40 text-xs text-[#e9eef6] leading-relaxed">
                        <strong class="text-[#ffcd65] uppercase tracking-wider text-[11px] block mb-0.5">
                            <i class="fas fa-gavel mr-1"></i> {{ $casosNoPrevistos->titulo_seccion ?? 'Casos No Previstos' }}
                        </strong>
                        <span>{{ $casosNoPrevistos->contenido_texto }}</span>
                    </div>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('convocatoria') }}" wire:navigate
                   class="px-5 py-3 rounded-lg font-bold text-sm text-[#1b2028] bg-[#bc955c] hover:bg-[#cda76e] shadow-md transition inline-flex items-center gap-2">
                    <span>Ver convocatoria vigente</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
                <a href="{{ route('premiacion') }}" wire:navigate
                   class="px-5 py-3 rounded-lg font-bold text-sm text-white border border-white/75 hover:bg-white hover:text-[#0d1b33] transition">
                    Ver premiación
                </a>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         4B. VISOR INTERACTIVO ALPINE DE CATEGORÍAS, FASES Y PREMIOS (PLA-041 / PLA-135)
         ========================================================================= -->
    @php
        $ejesUnicosPortal = collect($ejes ?? [])->unique(fn ($item) => mb_strtolower(trim((string) ($item->codigo_eje ?? $item->nombre ?? ''))))->values();
        $totalCardsCat = max(4, $ejesUnicosPortal->count() + 1);
    @endphp
    <section class="py-14 px-4 sm:px-6 lg:px-8 bg-white border-b border-slate-200"
             x-data="{
                 activeSlide: 0,
                 slidesCount: {{ $totalCardsCat }},
                 next() { this.activeSlide = (this.activeSlide + 1) % this.slidesCount; },
                 prev() { this.activeSlide = (this.activeSlide - 1 + this.slidesCount) % this.slidesCount; }
             }">
        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-7 p-6 rounded-xl bg-[#f4f6f9] border border-slate-200 flex flex-col justify-between space-y-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#0f766e]">Certamen Regional de Conocimiento</p>
                        <h3 class="text-xl font-black text-[var(--itnn-navy)] font-montserrat">Categorías y Fases del Reto</h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="prev()" class="size-8 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer" aria-label="Anterior slide">
                            <i class="fas fa-chevron-left text-xs"></i>
                        </button>
                        <button type="button" @click="next()" class="size-8 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer" aria-label="Siguiente slide">
                            <i class="fas fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @forelse($ejesUnicosPortal as $eIdx => $eje)
                        <div class="p-4 rounded-xl bg-white border border-slate-200" :class="activeSlide === {{ $eIdx }} ? 'ring-2 ring-[var(--itnn-navy)]' : ''">
                            <span class="font-black text-[var(--itnn-navy)] block mb-1">{{ $eIdx + 1 }}. {{ $eje->nombre }}</span>
                            <p class="text-slate-600">{{ $eje->descripcion ?? 'Evaluación académica con equidad por subsistema y escuela de nivel medio superior.' }}</p>
                        </div>
                    @empty
                        <div class="p-4 rounded-xl bg-white border border-slate-200" :class="activeSlide === 0 ? 'ring-2 ring-[var(--itnn-navy)]' : ''">
                            <span class="font-black text-[var(--itnn-navy)] block mb-1">1. Lógica y Ciencias Exactas</span>
                            <p class="text-slate-600">Matemáticas aplicadas, modelado algebraico y física fundamental.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200" :class="activeSlide === 1 ? 'ring-2 ring-[var(--itnn-navy)]' : ''">
                            <span class="font-black text-[var(--itnn-navy)] block mb-1">2. Económico - Administrativo</span>
                            <p class="text-slate-600">Gestión empresarial, optimización organizacional y análisis estratégico.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200" :class="activeSlide === 2 ? 'ring-2 ring-[var(--itnn-navy)]' : ''">
                            <span class="font-black text-[var(--itnn-navy)] block mb-1">3. Ciencias Naturales y Entorno</span>
                            <p class="text-slate-600">Química orgánica, biotecnología, ecología y desarrollo comunitario.</p>
                        </div>
                    @endforelse
                    <div class="p-4 rounded-xl bg-white border border-slate-200" :class="activeSlide === {{ max(3, $ejesUnicosPortal->count()) }} ? 'ring-2 ring-[var(--itnn-navy)]' : ''">
                        <span class="font-black text-[#0f766e] block mb-1">{{ max(3, $ejesUnicosPortal->count()) + 1 }}. Elegibilidad y Reglas</span>
                        <p class="text-slate-600">Sin auto pre-registro: Bachillerato o preparatoria registra → Validación de cuenta → Misión Instinto → Examen por subsistema con exclusión estricta por plantel.</p>
                    </div>
                </div>
            </div>

            @php
                $estimulosPortal = collect($estimulosConvocatoria ?? ($convocatoria?->estimulos ?? []));
            @endphp
            <div class="lg:col-span-5 p-6 rounded-xl bg-[var(--ri-gold)] text-slate-950 border border-amber-400 shadow-sm flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-white/80 text-slate-900 text-[11px] font-black uppercase tracking-wider">
                        <i class="fas fa-award text-[#0f766e]"></i> Estímulos TecNM | Norte Nayarit
                    </span>
                    <h3 class="text-xl font-black text-slate-950 font-montserrat">
                        Premios, Pases Directos y Becas del 100%
                    </h3>
                    @if($estimulosPortal->isNotEmpty())
                        <ul class="space-y-2 text-xs text-slate-900">
                            @foreach($estimulosPortal->take(4) as $estItem)
                                <li class="p-2.5 rounded-lg bg-white/65 border border-amber-300/80">
                                    <strong class="block text-slate-950">{{ $estItem->titulo }}</strong>
                                    <span class="text-slate-800 leading-snug block mt-0.5">{{ $estItem->descripcion }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-xs sm:text-sm text-slate-900 leading-relaxed">
                            Los estudiantes con mejor desempeño en las fases regionales obtienen pase directo a las ingenierías del Instituto Tecnológico del Norte de Nayarit, exención de inscripción y reconocimientos con folio en el Libro Maestro.
                        </p>
                    @endif
                </div>
                <a href="{{ route('premiacion') }}" wire:navigate
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-slate-950 text-white hover:bg-slate-800 text-xs font-bold transition">
                    <span>Conocer Bases de Premiación</span>
                    <i class="fas fa-arrow-right text-[11px]"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         5. VIDEOJUEGO INTERACTIVO "MISIÓN INSTINTO" + EJES DISCIPLINARES
         ========================================================================= -->
    <section id="mision-instinto" class="py-16 px-4 sm:px-6 lg:px-8 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto space-y-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-5 flex flex-col items-center text-center">
                    <div class="w-64 sm:w-80">
                        <img src="{{ asset('images/optimized/teki-oficial.webp') }}"
                             width="320" height="240" loading="lazy" decoding="async"
                             alt="Misión Instinto Videojuego con Tekí"
                             class="w-full h-auto object-contain rounded-2xl border border-slate-200 bg-[#f4f6f9] p-4 shadow-md"
                             data-ri-fallback-src="{{ asset('images/teki/Reto Iguana_ Misión Instinto.png') }}">
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-xs font-semibold text-[#0f766e]">
                        <span class="size-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Experiencia interactiva disponible dentro de tu panel de estudiante</span>
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-4">
                    <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#0f766e] bg-teal-50 border border-teal-200 px-3 py-1 rounded-md">
                        <i class="fas fa-dragon"></i>
                        <span>Experiencia Interactiva en Navegador</span>
                    </span>
                    <h2 class="text-2xl sm:text-4xl font-black text-[var(--itnn-navy)] font-montserrat">
                        Misión Instinto: Aventura y Exploración con Tekí
                    </h2>
                    <p class="text-sm sm:text-base text-[#475569] leading-relaxed">
                        Dentro de tu sesión de participante, <strong class="text-[var(--itnn-navy)]">Misión Instinto</strong> presenta 5 desafíos progresivos guiados por <strong class="text-[#0f766e]">Tekí</strong> para descubrir cómo resuelves retos reales:
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-[#f4f6f9] border border-slate-200">
                            <span class="text-xs font-bold text-[#0f766e] block">Nivel 1 · La Cría</span>
                            <h3 class="text-sm font-bold text-slate-900">El Primer Desafío</h3>
                            <p class="text-xs text-slate-600 mt-1">Toma decisiones ante una emergencia escolar y desbloquea tu pase dentro de tu panel.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#f4f6f9] border border-slate-200">
                            <span class="text-xs font-bold text-[#0f766e] block">Nivel 2 · El Escamoso</span>
                            <h3 class="text-sm font-bold text-slate-900">El Taller</h3>
                            <p class="text-xs text-slate-600 mt-1">Equilibra energía y recursos para mantener en operación la comunidad.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#f4f6f9] border border-slate-200">
                            <span class="text-xs font-bold text-[#0f766e] block">Nivel 3 · La Cresta</span>
                            <h3 class="text-sm font-bold text-slate-900">El Equipo</h3>
                            <p class="text-xs text-slate-600 mt-1">Intercepta alertas en movimiento y protege la comunicación del equipo.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#f4f6f9] border border-slate-200">
                            <span class="text-xs font-bold text-[#0f766e] block">Nivel 4 y 5 · Dragón / Iguana Alfa</span>
                            <h3 class="text-sm font-bold text-slate-900">La Creación y El Imprevisto</h3>
                            <p class="text-xs text-slate-600 mt-1">Diseña soluciones integrales y resuelve escenarios cambiantes con serenidad.</p>
                        </div>
                    </div>
                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        @auth
                            @php
                                $userAuth = auth()->user();
                                $esRolAlumno = $userAuth && in_array(strtoupper((string)$userAuth->codigo_rol), ['ALUM', 'STUDENT'], true);
                            @endphp
                            @if($esRolAlumno)
                                <a href="{{ url('/dashboard/admin?modulo=mision-instinto') }}"
                                   class="px-5 py-3 rounded-lg font-bold text-sm text-white bg-[var(--itnn-navy)] hover:bg-[#14294d] shadow-md transition inline-flex items-center gap-2">
                                    <i class="fas fa-gamepad text-[#ffcd65]"></i>
                                    <span>Jugar Misión Instinto</span>
                                </a>
                            @else
                                <a href="{{ url('/dashboard/admin') }}"
                                   class="px-5 py-3 rounded-lg font-bold text-sm text-white bg-[var(--itnn-navy)] hover:bg-[#14294d] shadow-md transition inline-flex items-center gap-2">
                                    <i class="fas fa-gauge text-[#ffcd65]"></i>
                                    <span>Ir a Mi Panel de Control</span>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('login') }}"
                               class="px-5 py-3 rounded-lg font-bold text-sm text-white bg-[var(--itnn-navy)] hover:bg-[#14294d] shadow-md transition inline-flex items-center gap-2">
                                <i class="fas fa-play text-[#ffcd65]"></i>
                                <span>Entrar para Jugar Misión Instinto</span>
                            </a>
                        @endauth
                        <a href="{{ route('simulador.acceso') }}" wire:navigate
                           class="px-4 py-3 rounded-lg font-bold text-sm text-[var(--itnn-navy)] border border-[var(--itnn-navy)] hover:bg-[var(--itnn-navy)] hover:text-white transition inline-flex items-center gap-2">
                            <i class="fas fa-flask"></i>
                            <span>Probar en Sandbox</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- =========================================================================
         5B. AVISOS Y COMUNICADOS OFICIALES DESDE BASE DE DATOS (docs/main)
         ========================================================================= -->
    @if(!empty($comunicadosOficiales))
        <section id="comunicados-oficiales" class="py-14 px-4 sm:px-6 lg:px-8 bg-[#f4f6f9] border-b border-slate-200" aria-labelledby="comunicados-title">
            <div class="max-w-7xl mx-auto space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#0f766e]">Tablero Oficial ITNN</p>
                        <h2 id="comunicados-title" class="text-2xl sm:text-3xl font-black text-[var(--itnn-navy)] font-montserrat">
                            Avisos y Comunicados Vigentes
                            <span class="block w-14 h-1 bg-[#bc955c] mt-2"></span>
                        </h2>
                    </div>
                    <a href="{{ route('convocatoria') }}" wire:navigate class="text-xs font-bold text-[var(--itnn-navy)] hover:text-[#0f766e] uppercase tracking-wider">
                        Ver convocatoria y bases <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach(array_slice($comunicadosOficiales, 0, 6) as $aviso)
                        @php
                            $codNoticia = $aviso->codigo_noticia ?? ($aviso->slug ?? null);
                        @endphp
                        <article class="p-5 rounded-2xl bg-white border border-slate-200 shadow-xs hover:border-[#bc955c] transition flex flex-col justify-between gap-3 overflow-hidden">
                            <div class="space-y-3">
                                @if(!empty($aviso->imagen_portada))
                                    <div class="w-full h-36 rounded-xl overflow-hidden bg-slate-100 border border-slate-100 flex items-center justify-center">
                                        <img src="{{ asset($aviso->imagen_portada) }}" alt="{{ $aviso->titulo ?? 'Comunicado' }}" class="w-full h-full object-cover">
                                    </div>
                                @endif
                                <div class="flex items-center justify-between gap-2 text-[11px] font-bold">
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#eef3fb] text-[var(--itnn-navy)] uppercase tracking-wider text-[10px] font-black">
                                        {{ $aviso->nombre_departamento ?? ($aviso->tipo_comunicado ?? 'COMUNICADO OFICIAL') }}
                                    </span>
                                    <span class="text-slate-500 font-mono text-[10px]">
                                        {{ !empty($aviso->fecha_publicacion) ? date('d/m/Y', strtotime((string) $aviso->fecha_publicacion)) : date('Y') }}
                                    </span>
                                </div>
                                <h3 class="text-base font-black text-[var(--itnn-navy)] leading-snug">
                                    {{ $aviso->titulo ?? 'Aviso Oficial Reto Iguana' }}
                                </h3>
                                <p class="text-xs text-slate-600 leading-relaxed line-clamp-3">
                                    {{ $aviso->resumen ?? $aviso->contenido ?? '' }}
                                </p>
                            </div>
                            @if(!empty($codNoticia))
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                                    <a href="{{ url('/noticias/' . $codNoticia) }}" wire:navigate class="text-xs font-bold text-[#0f766e] hover:underline inline-flex items-center gap-1.5">
                                        <span>Leer comunicado completo</span>
                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                    </a>
                                    <span class="font-mono text-[10px] text-slate-400">{{ $codNoticia }}</span>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- =========================================================================
         6. CONSULTA PÚBLICA EN EL LIBRO MAESTRO POR FOLIO DIGITAL
         ========================================================================= -->
    <section id="libro-maestro-consulta" class="py-16 px-4 sm:px-6 lg:px-8 bg-[#f4f6f9] border-b border-slate-200">
        <div class="max-w-7xl mx-auto">
            <div class="p-6 sm:p-10 rounded-2xl bg-white border border-slate-200 shadow-sm">
                <div class="max-w-3xl space-y-4">
                    <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[var(--itnn-navy)] bg-[#eef3fb] border border-[#b9d1ff] px-3.5 py-1 rounded-md">
                        <i class="fas fa-certificate text-[var(--itnn-navy)]"></i>
                        <span>Consultas · Validación Oficial Libro Maestro {{ $convocatoria?->anio ?? date('Y') }}</span>
                    </div>

                    <h2 class="text-2xl sm:text-3xl font-black text-[var(--itnn-navy)] font-montserrat">
                        Consulta y Verificación de Constancias y Folios
                    </h2>

                    <p class="text-sm text-[#475569] leading-relaxed">
                        Ingresa el folio de tu documento emitido por el Instituto Tecnológico del Norte de Nayarit para confirmar su autenticidad y fecha de registro.
                    </p>

                    <form wire:submit.prevent="buscarFolioLibroMaestro" class="pt-2 flex flex-col sm:flex-row gap-3">
                        <div class="relative flex-1">
                            <i class="fas fa-qrcode absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
                            <input type="text"
                                   wire:model.defer="folioBusqueda"
                                   maxlength="80"
                                   placeholder="Ej: ITNN-{{ $convocatoria?->anio ?? date('Y') }}-PART-00000001 o código de validación"
                                   class="w-full pl-11 pr-4 py-3 rounded-lg bg-white border border-slate-300 text-slate-900 placeholder-slate-400 text-sm focus:border-[var(--itnn-navy)] focus:ring-2 focus:ring-[var(--itnn-navy)]/20 outline-none transition">
                        </div>
                        <button type="submit"
                                class="px-6 py-3 rounded-lg font-bold text-sm text-white bg-[var(--itnn-navy)] hover:bg-[#14294d] transition-colors shadow-sm shrink-0 flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fas fa-magnifying-glass text-xs"></i>
                            <span>Consultar Folio</span>
                        </button>
                        @if($busquedaRealizada)
                            <button type="button" wire:click="limpiarBusqueda"
                                    class="px-4 py-3 rounded-lg font-semibold text-xs text-slate-800 hover:bg-slate-200 bg-slate-100 border border-slate-300 transition shrink-0 cursor-pointer">
                                Limpiar
                            </button>
                        @endif
                    </form>

                    @if($mensajeBusqueda)
                        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs mt-3 flex items-start gap-2.5">
                            <i class="fas fa-circle-exclamation text-rose-600 mt-0.5"></i>
                            <span>{{ $mensajeBusqueda }}</span>
                        </div>
                    @endif

                    @if($resultadoBusqueda)
                        <div class="p-5 rounded-xl bg-[#f8fafc] border border-emerald-300 text-slate-900 text-xs mt-4 space-y-3 shadow-xs">
                            <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                <span class="font-bold text-emerald-800 text-sm flex items-center gap-1.5">
                                    <i class="fas fa-circle-check text-emerald-600"></i>
                                    Documento Válido y Certificado en Libro Maestro
                                </span>
                                <span class="font-mono text-[var(--itnn-navy)] font-bold">{{ $resultadoBusqueda['folio'] }}</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div><strong>Destinatario:</strong> {{ $resultadoBusqueda['destinatario'] }}</div>
                                <div><strong>Tipo de Documento:</strong> {{ $resultadoBusqueda['tipo_certificacion'] }}</div>
                                <div><strong>Plantel / Sede:</strong> {{ $resultadoBusqueda['plantel'] }}</div>
                                <div><strong>Fecha de Expedición:</strong> {{ $resultadoBusqueda['fecha_expedicion'] }}</div>
                            </div>
                            <div class="pt-2 flex items-center gap-3">
                                <a href="{{ $resultadoBusqueda['verificar_url'] }}" target="_blank" rel="noopener noreferrer"
                                   class="text-xs font-bold text-[var(--itnn-navy)] hover:underline flex items-center gap-1">
                                    <i class="fas fa-arrow-up-right-from-square"></i>
                                    Ver Ficha Oficial de Validación
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         7. ESCUELAS DE NIVEL MEDIO SUPERIOR PARTICIPANTES EN NAYARIT
         ========================================================================= -->
    @if(!empty($plantelesValidados))
        <section class="py-14 px-4 sm:px-6 lg:px-8 bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#0f766e] block">Escuelas Validadas y Confirmadas</span>
                        <h3 class="text-2xl font-black text-[var(--itnn-navy)] font-montserrat">
                            Bachilleratos y Preparatorias Participantes ({{ count($plantelesValidados) }})
                        </h3>
                    </div>
                    <a href="{{ route('planteles') }}" wire:navigate
                       class="text-xs font-bold text-[var(--itnn-navy)] hover:text-[#0f766e] uppercase tracking-wider flex items-center gap-1">
                        <span>Ver Directorio Completo</span>
                        <i class="fas fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach(array_slice($plantelesValidados, 0, 12) as $plantel)
                        @php
                            $rutaEmblemaCard = trim((string) ($plantel['ruta_emblema'] ?? $plantel['logo_plantel'] ?? $plantel['logo_subsistema'] ?? ''));
                            $urlEmblemaCard = '';
                            if ($rutaEmblemaCard !== '') {
                                $urlEmblemaCard = (str_starts_with($rutaEmblemaCard, 'http://') || str_starts_with($rutaEmblemaCard, 'https://') || str_starts_with($rutaEmblemaCard, '/'))
                                    ? $rutaEmblemaCard
                                    : asset(ltrim($rutaEmblemaCard, '/'));
                            }
                            $nombrePlantelCard = $plantel['nombre_plantel'] ?? $plantel['nombre'] ?? 'Plantel Confirmado';
                        @endphp
                        <div class="p-4 rounded-2xl bg-[#f8fafc] border border-slate-200 hover:border-[#0f766e] hover:shadow-md transition text-center space-y-2.5 flex flex-col justify-between items-center shadow-xs">
                            <div class="w-full flex items-center justify-between gap-2">
                                <span class="text-[10px] font-mono font-bold text-[var(--itnn-navy)] bg-white px-2 py-0.5 rounded-md border border-slate-200">
                                    {{ $plantel['siglas_subsistema'] ?? 'Bachillerato' }}
                                </span>
                                <span class="inline-flex items-center gap-1 text-[9px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                                    <i class="fas fa-circle-check text-emerald-600"></i>
                                    Validado
                                </span>
                            </div>

                            <div class="size-16 rounded-2xl bg-white border border-slate-200 shadow-xs flex items-center justify-center p-1.5 overflow-hidden">
                                @if($urlEmblemaCard !== '')
                                    <img src="{{ $urlEmblemaCard }}"
                                         alt="Escudo oficial de {{ $nombrePlantelCard }}"
                                         class="max-h-full max-w-full object-contain"
                                         loading="lazy">
                                @else
                                    <div class="flex flex-col items-center justify-center text-[#0f766e]">
                                        <i class="fas fa-school text-xl"></i>
                                        <span class="text-[8px] font-black tracking-tight mt-0.5">{{ $plantel['siglas_subsistema'] ?? 'CCT' }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1">
                                <h4 class="text-xs font-bold text-slate-900 line-clamp-2 leading-snug" title="{{ $nombrePlantelCard }}">
                                    {{ $nombrePlantelCard }}
                                </h4>
                                <span class="text-[10px] text-slate-600 block">
                                    <i class="fas fa-location-dot text-[#bc955c] mr-0.5"></i>
                                    {{ $plantel['municipio'] ?? 'Nayarit' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

</div>
