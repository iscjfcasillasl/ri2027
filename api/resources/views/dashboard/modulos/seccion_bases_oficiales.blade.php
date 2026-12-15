@php
    $ctxConv = $ctxConv ?? app(\App\Services\ConvocatoriaPublicadaService::class)->obtenerContextoOficial();
    $conv = $ctxConv['convocatoriaModelo'] ?? $ctxConv['convocatoria'];
    $anioConv = $conv?->anio ?? date('Y');
    $codigoConv = $conv?->codigo_convocatoria ?? 'Vigente';
    $periodoConv = $conv?->periodo ?? "Edición {$anioConv}";
    $fasesConv = collect($ctxConv['fases'] ?? [])->sortBy('numero_fase');
    $gruposBases = $ctxConv['gruposBases'] ?? [
        'indicaciones' => collect(),
        'reglas' => collect(),
        'participacion' => collect(),
        'evaluacion_desempate' => collect(),
        'reconocimientos_vigencia' => collect(),
    ];
    $casosNoPrevistos = $ctxConv['casosNoPrevistos'] ?? null;
    $estimulosConv = collect($ctxConv['estimulos'] ?? []);
    $rutaPoster = !empty($conv?->ruta_banner) && file_exists(public_path(ltrim((string) $conv->ruta_banner, '/')))
        ? ltrim((string) $conv->ruta_banner, '/')
        : (file_exists(public_path('docs/Convocatoria_.png')) ? 'docs/Convocatoria_.png' : 'images/logos/logo-reto-iguana.png');
    $usrBases = $user ?? (auth('web')->user() ?? auth('api')->user());
    $rbacBases = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $rolBases = $usrBases ? $rbacBases->obtenerRolEfectivo($usrBases) : '';
    $puedeEditarConvocatoriaBases = ($usrBases && $rbacBases->esUsuarioRealSuperAdmin($usrBases))
        || in_array($rolBases, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true);
@endphp

<div class="space-y-5">
    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="ri-section-title text-lg sm:text-xl">Bases Oficiales — Olimpiada del Conocimiento Reto Iguana {{ $anioConv }}</h2>
            <p class="ri-help">Convocatoria Oficial {{ $anioConv }} ({{ $codigoConv }}) · Lineamientos jurídicos, académicos y operativos del ITNN.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-muted">Documento Oficial · {{ $periodoConv }}</span>
            @if($puedeEditarConvocatoriaBases)
                <a href="{{ route('dashboard', ['modulo' => 'fases-convocatoria', 'conv_tab' => 'bases', 'codigo_convocatoria' => $codigoConv]) }}"
                   data-ir-edicion-convocatoria="1"
                   data-codigo-conv="{{ $codigoConv }}"
                   class="ri-btn ri-btn-secondary">
                    <i class="fas fa-pen"></i>
                    <span>Editar Convocatoria, Fechas y Bases</span>
                </a>
            @endif
            <a href="{{ asset($rutaPoster) }}" target="_blank" rel="noopener noreferrer" class="ri-btn ri-btn-primary">
                <i class="fas fa-download"></i>
                <span>Ver Cartel Oficial</span>
            </a>
        </div>
    </div>

    <!-- Artículos normativos desde ConvocatoriaPublicadaService -->
    <div class="ri-card p-5 sm:p-6 space-y-5 text-sm">
        <section class="space-y-1.5">
            <h3 class="ri-section-title text-sm flex items-center gap-2">
                <span class="size-6 rounded-md bg-[var(--ri-primary-soft)] text-[var(--ri-primary)] flex items-center justify-center text-[11px] font-black">1</span>
                <span>Objetivo General, Indicaciones y Criterios de Participación</span>
            </h3>
            <p class="text-slate-600 dark:text-slate-300 leading-relaxed pl-8">
                {{ $conv?->objetivo_general ?: 'Fomentar el pensamiento lógico-matemático, científico y vocacional en estudiantes de Educación Media Superior de Nayarit y la región occidente, fortaleciendo sus competencias clave para la educación superior.' }}
            </p>
            @if(!empty($gruposBases['indicaciones']) && $gruposBases['indicaciones']->isNotEmpty())
                <div class="grid grid-cols-1 gap-3 pl-8 pt-2">
                    @foreach($gruposBases['indicaciones'] as $secInd)
                        <div class="ri-card-flat p-3 border-l-4 border-l-teal-600">
                            <span class="font-extrabold text-teal-800 dark:text-teal-300 block text-xs">{{ $secInd->titulo_seccion }}</span>
                            <p class="ri-help mt-1 whitespace-pre-line">{{ $secInd->contenido_texto }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
            @if($gruposBases['participacion']->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pl-8 pt-2">
                    @foreach($gruposBases['participacion'] as $secPart)
                        <div class="ri-card-flat p-3">
                            <span class="font-extrabold text-slate-900 dark:text-white block text-xs">{{ $secPart->titulo_seccion }}</span>
                            <p class="ri-help mt-1">{{ $secPart->contenido_texto }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if($gruposBases['reglas']->isNotEmpty())
            <section class="space-y-2">
                <h3 class="ri-section-title text-sm flex items-center gap-2">
                    <span class="size-6 rounded-md bg-[var(--ri-primary-soft)] text-[var(--ri-primary)] flex items-center justify-center text-[11px] font-black">2</span>
                    <span>Reglas Generales, Ventanas e Integridad</span>
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pl-8">
                    @foreach($gruposBases['reglas'] as $secRegla)
                        <div class="ri-card-flat p-3">
                            <span class="font-extrabold text-slate-900 dark:text-white block text-xs">{{ $secRegla->titulo_seccion }}</span>
                            <p class="ri-help mt-1">{{ $secRegla->contenido_texto }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="space-y-2">
            <h3 class="ri-section-title text-sm flex items-center gap-2">
                <span class="size-6 rounded-md bg-[var(--ri-primary-soft)] text-[var(--ri-primary)] flex items-center justify-center text-[11px] font-black">3</span>
                <span>Fases, Evaluación y Criterios de Desempate</span>
            </h3>
            @if($fasesConv->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pl-8">
                    @foreach($fasesConv as $fase)
                        <div class="ri-card-flat p-3">
                            <span class="font-extrabold ri-text-accent block text-xs">{{ $fase->nombre }} ({{ $fase->modalidad }})</span>
                            <p class="ri-help mt-1">{{ $fase->descripcion }}</p>
                            @if(!empty($fase->regla_clave))
                                <p class="text-[11px] font-semibold text-teal-700 dark:text-teal-300 mt-1">{{ $fase->regla_clave }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
            @if($gruposBases['evaluacion_desempate']->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pl-8 pt-1">
                    @foreach($gruposBases['evaluacion_desempate'] as $secEval)
                        <div class="ri-card-flat p-3">
                            <span class="font-extrabold text-slate-900 dark:text-white block text-xs">{{ $secEval->titulo_seccion }}</span>
                            <p class="ri-help mt-1">{{ $secEval->contenido_texto }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="space-y-2">
            <h3 class="ri-section-title text-sm flex items-center gap-2">
                <span class="size-6 rounded-md bg-[var(--ri-primary-soft)] text-[var(--ri-primary)] flex items-center justify-center text-[11px] font-black">4</span>
                <span>Reconocimientos, Vigencia y Estímulos Institucionales</span>
            </h3>
            @if($estimulosConv->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pl-8">
                    @foreach($estimulosConv as $est)
                        <div class="ri-card-flat p-3">
                            <span class="font-extrabold ri-text-gold block text-xs">{{ $est->titulo }}</span>
                            <p class="ri-help mt-1">{{ $est->descripcion }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
            @if($gruposBases['reconocimientos_vigencia']->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pl-8 pt-1">
                    @foreach($gruposBases['reconocimientos_vigencia'] as $secRec)
                        <div class="ri-card-flat p-3">
                            <span class="font-extrabold text-slate-900 dark:text-white block text-xs">{{ $secRec->titulo_seccion }}</span>
                            <p class="ri-help mt-1">{{ $secRec->contenido_texto }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Cláusula obligatoria de Casos No Previstos -->
        <section class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 space-y-1">
            <h3 class="text-xs font-black uppercase tracking-wider text-amber-900 dark:text-[#ffcd65] flex items-center gap-2">
                <i class="fas fa-gavel"></i>
                <span>{{ $casosNoPrevistos?->titulo_seccion ?? 'Casos No Previstos y Disposiciones Finales' }}</span>
            </h3>
            <p class="text-xs text-amber-950 dark:text-amber-100 leading-relaxed">
                {{ $casosNoPrevistos?->contenido_texto ?? 'Todo caso no previsto en la presente convocatoria será resuelto de manera definitiva e inapelable por el Comité Académico y el Comité Organizador del Instituto Tecnológico del Norte de Nayarit (ITNN).' }}
            </p>
        </section>
    </div>
</div>
