<div class="ri-page w-full space-y-8" x-data="{ verPosterModal: false, verBannerModal: false }">
    @php
        $anioConv = $convocatoria?->anio ?? date('Y');
        $nombreConv = $convocatoria?->nombre ?? ("Olimpiada Regional del Conocimiento Reto Iguana {$anioConv}");
        $periodoConv = $convocatoria?->periodo ?? "Edición {$anioConv}";
        $rutaPoster = file_exists(public_path("img/poster_oficial_reto_iguana_{$anioConv}.jpg"))
            ? "img/poster_oficial_reto_iguana_{$anioConv}.jpg"
            : 'img/poster_oficial_reto_iguana_2027.jpg';
        $rutaDocx = file_exists(public_path("docs/Convocatoria Oficial_ Reto Iguana {$anioConv}.docx"))
            ? "docs/Convocatoria Oficial_ Reto Iguana {$anioConv}.docx"
            : 'docs/Convocatoria Oficial_ Reto Iguana 2027.docx';
        $rutaPosterDoc = file_exists(public_path("docs/poster_oficial_reto_iguana_{$anioConv}.jpg"))
            ? "docs/poster_oficial_reto_iguana_{$anioConv}.jpg"
            : 'docs/poster_oficial_reto_iguana_2027.jpg';
        $rutaBanner = !empty($convocatoria?->ruta_banner) && file_exists(public_path(ltrim((string) $convocatoria->ruta_banner, '/')))
            ? ltrim((string) $convocatoria->ruta_banner, '/')
            : (file_exists(public_path("img/banner_horizontal_reto_iguana_{$anioConv}.png"))
                ? "img/banner_horizontal_reto_iguana_{$anioConv}.png"
                : 'img/banner_horizontal_reto_iguana_2027.png');
        $fasesActivas = collect($fases ?? ($convocatoria?->fases ?? []))->sortBy('numero_fase');
        $correoContacto = $convocatoria?->correo_contacto ?? ($perfilInstitucional?->correo_institucional ?? 'retoiguana@nortenayarit.tecnm.mx');
    @endphp

    <!-- Encabezado de Página -->
    <header class="ri-page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 flex-1">
            <span class="ri-page-kicker inline-flex items-center gap-2">
                <i class="fas fa-file-contract"></i> Documento Normativo Oficial · {{ $convocatoria?->codigo_convocatoria ?? 'Vigente' }}
            </span>
            <h1 class="ri-page-title mt-1">
                Bases de la Convocatoria Oficial {{ $anioConv }}
            </h1>
            <p class="ri-page-subtitle mt-1">
                {{ $nombreConv }} · {{ $convocatoria?->institucion_convocante ?? 'Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit' }}.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            @if(file_exists(public_path($rutaDocx)))
                <a href="{{ asset($rutaDocx) }}" download
                   class="ri-btn ri-btn-gold">
                    <i class="fas fa-download"></i>
                    <span>Descargar Bases (.docx)</span>
                </a>
            @endif
            @if(file_exists(public_path($rutaPosterDoc)))
                <a href="{{ asset($rutaPosterDoc) }}" download="Poster_Oficial_Reto_Iguana_{{ $anioConv }}.jpg"
                   class="ri-btn text-[var(--ri-gold)] border border-[var(--ri-gold)]/60 hover:bg-[var(--ri-gold)]/10">
                    <i class="fas fa-file-image"></i>
                    <span>Póster Oficial</span>
                </a>
            @endif
            <a href="{{ route('login') }}"
               class="ri-btn text-[var(--ri-cielo-100)] border border-[var(--ri-cielo-200)] hover:bg-white/15">
                <i class="fas fa-arrow-right-to-bracket"></i>
                <span>Acceso EMS / Participantes</span>
            </a>
        </div>
    </header>

    <!-- Grid de Bases e Instrucciones -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            <!-- Sección: Lineamientos Normativos Oficiales -->
            <section class="ri-card">
                <div class="ri-card-header flex items-center justify-between gap-2 flex-wrap">
                    <span class="flex items-center gap-2">
                        <i class="fas fa-book-open ri-text-accent"></i>
                        <span>Lineamientos Normativos Oficiales ({{ count($seccionesVivas ?? []) }} Secciones)</span>
                    </span>
                    <input type="search" wire:model.live.debounce.250ms="filtroSeccion" maxlength="80"
                           placeholder="Filtrar sección o palabra clave..."
                           class="ri-input text-xs sm:w-64 py-1.5 px-3" aria-label="Filtrar secciones de la convocatoria" />
                </div>
                <div class="ri-card-body space-y-4">
                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                        {{ $convocatoria?->objetivo_general ?: 'Dirigida a todos los estudiantes regulares inscritos en los planteles de Educación Media Superior en el estado de Nayarit y región occidente: CBTA, CECyTE, COBAEN, CETIS, CBTIS, Preparatorias UAN, Telebachillerato y Colegios Particulares incorporados.' }}
                    </p>
                    @if(isset($seccionesVivas) && $seccionesVivas->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2">
                            @foreach($seccionesVivas as $secViva)
                                @php
                                    $esCasos = ($secViva->codigo_seccion ?? '') === 'SEC-17-CASOS-NO-PREVISTOS'
                                        || ($secViva->codigo_tipo_seccion ?? '') === 'CASOS_NO_PREVISTOS';
                                @endphp
                                <article class="p-3.5 rounded-xl border {{ $esCasos ? 'md:col-span-2 bg-amber-50 border-amber-300' : 'bg-slate-50 border-slate-200' }}">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <h3 class="text-xs font-black uppercase tracking-wide {{ $esCasos ? 'text-amber-900' : 'text-teal-800' }}">
                                            {{ $secViva->titulo_seccion }}
                                        </h3>
                                        @if(!empty($secViva->nombre_tipo_seccion))
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $esCasos ? 'bg-amber-200 text-amber-950' : 'bg-white text-slate-600 border border-slate-200' }}">
                                                {{ $secViva->nombre_tipo_seccion }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-700 mt-1 leading-relaxed whitespace-pre-line">{{ $secViva->contenido_texto }}</p>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                            No se encontraron secciones que coincidan con el criterio de búsqueda ingresado.
                        </div>
                    @endif
                </div>
            </section>

            <!-- Sección: Criterios de Participación y Reglas -->
            <section class="ri-card">
                <div class="ri-card-header flex items-center gap-2">
                    <i class="fas fa-clipboard-check ri-text-accent"></i> Requisitos y Criterios de Participación
                </div>
                <div class="ri-card-body space-y-3">
                    <ul class="text-xs sm:text-sm text-slate-700 space-y-2">
                        <li class="flex items-start gap-2">
                            <i class="fas fa-check-circle ri-text-accent mt-0.5"></i>
                            <span>Estar formalmente inscrito en el ciclo escolar <strong>{{ $periodoConv }}</strong> en cualquier semestre activo de Educación Media Superior.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-check-circle ri-text-accent mt-0.5"></i>
                            <span>Contar con <strong>Clave Única de Registro de Población (CURP)</strong> oficial verificada e inscripción realizada exclusivamente por tu Plantel EMS.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-check-circle ri-text-accent mt-0.5"></i>
                            <span>Registro en el periodo oficial: <strong>{{ !empty($convocatoria?->fecha_inicio_inscripcion) ? \Carbon\Carbon::parse($convocatoria->fecha_inicio_inscripcion)->format('d/m/Y') : 'Vigente' }}</strong> al <strong>{{ !empty($convocatoria?->fecha_cierre_inscripcion) ? \Carbon\Carbon::parse($convocatoria->fecha_cierre_inscripcion)->format('d/m/Y') : 'Vigente' }}</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-shield-alt ri-text-gold mt-0.5"></i>
                            <span><strong>Costo:</strong> La inscripción y participación son <strong>{{ ($convocatoria?->es_gratuita ?? true) ? '100% gratuitas' : 'oficiales' }}</strong>.</span>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Sección: Evaluación, Desempates y Fases Activas -->
            <section class="ri-card">
                <div class="ri-card-header flex items-center gap-2">
                    <i class="fas fa-layer-group ri-text-accent"></i> Fases Oficiales, Evaluación y Desempates
                </div>
                <div class="ri-card-body space-y-3">
                    @forelse($fasesActivas as $fase)
                        <div class="p-4 rounded-xl border {{ $loop->first ? 'bg-sky-50 border-sky-200' : 'bg-teal-50 border-teal-200' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 text-sm uppercase">{{ $fase->nombre }} ({{ $fase->modalidad }})</span>
                                <span class="ri-badge {{ $loop->first ? 'ri-badge-primary' : 'ri-badge-accent' }}">
                                    {{ \Carbon\Carbon::parse($fase->fecha_inicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fase->fecha_fin)->format('d/m/Y') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                {{ $fase->descripcion }}
                            </p>
                            @if(!empty($fase->regla_clave))
                                <p class="text-[11px] font-semibold text-teal-800 mt-1">
                                    <i class="fas fa-scale-balanced mr-1"></i> {{ $fase->regla_clave }}
                                </p>
                            @endif
                            @if(!empty($fase->sede))
                                <span class="text-[11px] font-semibold text-slate-700 block mt-1">
                                    <i class="fas fa-location-dot ri-text-accent mr-1"></i> Sede: {{ $fase->sede }}
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-600">Las fases oficiales de evaluación se publicarán conforme al calendario vigente.</p>
                    @endforelse

                    @if(isset($hitosVigentes) && $hitosVigentes->isNotEmpty())
                        <div class="pt-3 border-t border-slate-200 space-y-2">
                            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Hitos Oficiales de la Convocatoria Activa</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($hitosVigentes as $hito)
                                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                                        <span class="font-mono font-bold text-teal-800 block">
                                            {{ \Carbon\Carbon::parse($hito->fecha_inicio)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($hito->fecha_fin)->format('d/m/Y') }}
                                        </span>
                                        <strong class="text-slate-900 block mt-0.5">{{ $hito->titulo }}</strong>
                                        <span class="text-slate-600 block mt-0.5 leading-snug">{{ $hito->descripcion }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <!-- Cláusula Obligatoria: Casos No Previstos -->
            <section class="p-5 rounded-2xl bg-amber-50 border-2 border-amber-300 shadow-xs space-y-2">
                <div class="flex items-center gap-2 text-amber-900">
                    <i class="fas fa-gavel"></i>
                    <h2 class="text-sm font-black uppercase tracking-wider">
                        {{ $casosNoPrevistos->titulo_seccion ?? 'Casos No Previstos y Disposiciones Finales' }}
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-amber-950 leading-relaxed font-medium">
                    {{ $casosNoPrevistos->contenido_texto ?? 'Todo caso no previsto en la presente convocatoria será resuelto de manera definitiva e inapelable por el Comité Académico y el Comité Organizador del Instituto Tecnológico del Norte de Nayarit (ITNN).' }}
                </p>
            </section>
        </div>

        <!-- Columna Lateral: Cartel, Estímulos, Comité y Acceso -->
        <div class="space-y-6">
            @if(file_exists(public_path($rutaPoster)))
                <section class="ri-card p-4 text-center space-y-3">
                    <div class="text-[10px] font-black uppercase tracking-wider text-[#0d1b33] bg-[#bc955c] py-0.5 px-3 rounded-full inline-block mx-auto shadow-sm">
                        <i class="fas fa-image mr-1"></i> Cartel Oficial {{ $anioConv }}
                    </div>
                    <div class="relative group overflow-hidden rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-center cursor-pointer"
                         @click="verPosterModal = true"
                         title="Clic para ampliar el póster oficial">
                        <img src="{{ asset($rutaPoster) }}"
                             alt="Póster Oficial {{ $nombreConv }}"
                             class="w-full max-h-72 object-contain rounded-lg transition-transform group-hover:scale-105 duration-300">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-1.5 text-white text-xs font-bold">
                            <i class="fas fa-search-plus text-[#ffcd65]"></i>
                            <span>Ampliar Póster</span>
                        </div>
                    </div>
                    <div class="flex flex-col gap-2 pt-1">
                        @if(file_exists(public_path($rutaPosterDoc)))
                            <a href="{{ asset($rutaPosterDoc) }}" download="Poster_Oficial_Reto_Iguana_{{ $anioConv }}.jpg"
                               class="ri-btn ri-btn-gold text-xs w-full justify-center">
                                <i class="fas fa-download"></i>
                                <span>Descargar Póster (.jpg)</span>
                            </a>
                        @endif
                        @if(file_exists(public_path($rutaBanner)))
                            <button type="button" @click="verBannerModal = true"
                                    class="ri-btn ri-btn-secondary text-xs w-full justify-center cursor-pointer">
                                <i class="fas fa-panorama text-[var(--ri-gold)]"></i>
                                <span>Ver Banner Panorámico</span>
                            </button>
                        @endif
                    </div>
                </section>
            @endif

            @if(isset($estimulos) && $estimulos->isNotEmpty())
                <section class="ri-card p-5 space-y-3">
                    <h3 class="ri-section-title text-sm uppercase flex items-center gap-2">
                        <i class="fas fa-award text-[#bc955c]"></i>
                        <span>Reconocimientos y Estímulos</span>
                    </h3>
                    <ul class="space-y-2 text-xs text-slate-700">
                        @foreach($estimulos as $est)
                            <li class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                                <strong class="block text-slate-900">{{ $est->titulo }}</strong>
                                <span class="text-slate-600 block mt-0.5 leading-snug">{{ $est->descripcion }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="ri-page-header space-y-3">
                <h3 class="ri-page-title text-base uppercase">Comité Académico y Organizador</h3>
                <p class="ri-page-subtitle leading-relaxed">
                    Integrado por docentes investigadores del ITNN y representantes académicos designados. Sus resoluciones en dictámenes y casos no previstos son definitivas e inapelables.
                </p>
                <div class="pt-2 text-[11px] text-[var(--ri-cielo-200)]">
                    Garantía de transparencia con exclusión cruzada por plantel de procedencia.
                </div>
            </section>

            <!-- Acceso e Inscripción Vía Plantel EMS CTA -->
            <section class="ri-card p-5 text-center space-y-3">
                <div class="size-10 rounded-full bg-[var(--ri-gold)] text-[var(--ri-marino-950)] flex items-center justify-center mx-auto font-black text-sm">
                    <i class="fas fa-school"></i>
                </div>
                <h4 class="ri-section-title text-sm uppercase">¿Cómo Participar?</h4>
                <p class="ri-help">
                    Tu Plantel EMS realiza tu inscripción oficial antes del {{ !empty($convocatoria?->fecha_cierre_inscripcion) ? \Carbon\Carbon::parse($convocatoria->fecha_cierre_inscripcion)->format('d/m/Y') : 'cierre vigente' }}.
                    Dudas: <a href="mailto:{{ $correoContacto }}" class="font-bold underline">{{ $correoContacto }}</a>
                </p>
                <a href="{{ route('login') }}"
                   class="ri-btn ri-btn-primary w-full">
                    Ingresar a Plataforma
                </a>
            </section>
        </div>
    </div>

    <!-- Modal en Pantalla Completa: Póster Oficial -->
    <div x-cloak
         x-show="verPosterModal"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-50 bg-black/90 backdrop-blur-md flex items-center justify-center p-3 sm:p-6"
         @click.self="verPosterModal = false"
         @keydown.escape.window="verPosterModal = false">
        <div class="relative max-w-2xl w-full max-h-[92vh] flex flex-col items-center">
            <button type="button"
                    @click="verPosterModal = false"
                    class="self-end mb-2 px-3 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white hover:text-[#ffcd65] text-xs font-bold flex items-center gap-1.5 transition cursor-pointer border border-white/20">
                <i class="fas fa-times"></i>
                <span>Cerrar (Esc)</span>
            </button>
            <div class="w-full overflow-auto rounded-2xl border-2 border-[#bc955c] shadow-2xl bg-[#07111e] flex items-center justify-center p-1">
                <img src="{{ asset($rutaPoster) }}"
                     alt="Póster Oficial {{ $nombreConv }}"
                     class="max-h-[78vh] w-auto max-w-full object-contain">
            </div>
            @if(file_exists(public_path($rutaPosterDoc)))
                <div class="mt-3 flex gap-2">
                    <a href="{{ asset($rutaPosterDoc) }}" download="Poster_Oficial_Reto_Iguana_{{ $anioConv }}.jpg"
                       class="ri-btn ri-btn-gold text-xs">
                        <i class="fas fa-download"></i> Descargar (.jpg)
                    </a>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal en Pantalla Completa: Banner Panorámico -->
    <div x-cloak
         x-show="verBannerModal"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-50 bg-black/90 backdrop-blur-md flex items-center justify-center p-3 sm:p-6"
         @click.self="verBannerModal = false"
         @keydown.escape.window="verBannerModal = false">
        <div class="relative max-w-6xl w-full max-h-[92vh] flex flex-col items-center">
            <button type="button"
                    @click="verBannerModal = false"
                    class="self-end mb-2 px-3 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white hover:text-[#ffcd65] text-xs font-bold flex items-center gap-1.5 transition cursor-pointer border border-white/20">
                <i class="fas fa-times"></i>
                <span>Cerrar (Esc)</span>
            </button>
            <div class="w-full overflow-auto rounded-2xl border-2 border-[#bc955c] shadow-2xl bg-[#07111e] flex items-center justify-center p-1">
                <img src="{{ asset($rutaBanner) }}"
                     alt="Banner Panorámico {{ $nombreConv }}"
                     class="max-h-[78vh] w-auto max-w-full object-contain">
            </div>
            <div class="mt-3 flex gap-2">
                <a href="{{ asset($rutaBanner) }}" download="Banner_Reto_Iguana_{{ $anioConv }}.png"
                   class="ri-btn ri-btn-gold text-xs">
                    <i class="fas fa-download"></i> Descargar Banner
                </a>
            </div>
        </div>
    </div>
</div>
