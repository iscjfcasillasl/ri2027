{{-- Módulo Oficial: Comunicados, Boletines y Noticias Sincronizadas del ITNN --}}
@php
    $ctxConv = $ctxConv ?? app(\App\Services\ConvocatoriaPublicadaService::class)->obtenerContextoOficial();
    $conv = $ctxConv['convocatoria'] ?? null;
    $comunicados = collect($ctxConv['comunicados'] ?? []);
    $anioConv = $conv?->anio ?? date('Y');
    $userCom = $user ?? (auth('web')->user() ?? auth('api')->user());
    $rbacCom = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $puedeGestionarPub = $userCom && (
        $rbacCom->esUsuarioRealSuperAdmin($userCom)
        || $rbacCom->tienePermiso($userCom, 'publications.create')
        || $rbacCom->tienePermiso($userCom, 'publications.approve')
    );
    $publicacionesSegmentadas = [];
    if ($userCom instanceof \App\Models\User) {
        try {
            $publicacionesSegmentadas = app(\App\Domains\Publicaciones\Services\PublicacionComboService::class)
                ->listarPublicaciones($userCom, false);
        } catch (\Throwable) {
            $publicacionesSegmentadas = [];
        }
    }
@endphp

<div class="space-y-5" id="moduloComunicadosITNN">
    <!-- Encabezado compacto e institucional -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
        <div class="min-w-0 flex-1">
            <span class="ri-section-kicker">Canal Oficial de Difusión Institucional · TecNM ITNN</span>
            <h2 class="ri-section-title text-lg sm:text-xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                <i class="fas fa-bullhorn text-teal-600 dark:text-[#ffcd65]"></i>
                <span>Comunicados y Boletines Oficiales</span>
            </h2>
            <p class="ri-help text-xs text-slate-500">
                Avisos normativos, notas académicas y resoluciones de comités sincronizados con el portal oficial del Instituto Tecnológico del Norte de Nayarit.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            @if($puedeGestionarPub)
                <a href="#publicaciones" data-nav-modulo="publicaciones"
                   class="ri-btn ri-btn-primary text-xs inline-flex items-center gap-1.5 cursor-pointer font-bold">
                    <span class="size-4 inline-flex items-center justify-center">@include('partials.heroicons.megaphone', ['solid' => false])</span>
                    <span>Abrir Editor de Publicaciones y Mensajería</span>
                </a>
            @endif
            <a href="https://nortenayarit.tecnm.mx" target="_blank" rel="noopener noreferrer"
               class="ri-btn ri-btn-outline text-xs inline-flex items-center gap-1.5 cursor-pointer"
               title="Visitar sitio oficial del ITNN">
                <i class="fas fa-globe"></i>
                <span>Portal Web ITNN</span>
                <i class="fas fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
            <span class="ri-badge ri-badge-gold font-bold">Edición Reto Iguana {{ $anioConv }}</span>
        </div>
    </div>

    @if(!empty($publicacionesSegmentadas))
        <section class="space-y-3" id="feedPublicacionesComboSegmentadas">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-black uppercase tracking-wider text-teal-800 dark:text-teal-300">
                    Publicaciones y Avisos Oficiales Dirigidos a tu Perfil ({{ count($publicacionesSegmentadas) }})
                </h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($publicacionesSegmentadas as $pubSeg)
                    <article class="ri-card p-4 rounded-2xl border border-teal-200 dark:border-teal-800 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="ri-badge ri-badge-primary font-bold">{{ $pubSeg['tipo_publicacion_nombre'] ?? 'Comunicado Oficial' }}</span>
                            <span class="ri-text-soft">{{ !empty($pubSeg['publicado_at']) ? date('d/m/Y', strtotime((string) $pubSeg['publicado_at'])) : 'Vigente' }}</span>
                        </div>
                        <h4 class="text-sm font-black text-slate-900 dark:text-white">{{ $pubSeg['titulo'] ?? '' }}</h4>
                        @if(!empty($pubSeg['subtitulo']))
                            <p class="text-xs font-semibold text-teal-700 dark:text-teal-300">{{ $pubSeg['subtitulo'] }}</p>
                        @endif
                        @if(!empty($pubSeg['resumen_corto']))
                            <p class="text-xs text-slate-600 dark:text-slate-300">{{ $pubSeg['resumen_corto'] }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Lista de Comunicados Sincronizados -->
    <div class="space-y-4">
        @forelse($comunicados as $noticia)
            <article class="ri-card p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-teal-500/50 transition-all duration-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        @if($noticia->es_destacada ?? false)
                            <span class="ri-badge ri-badge-danger font-black text-[10px] uppercase">
                                <i class="fas fa-star mr-1"></i> Destacado
                            </span>
                        @endif
                        <span class="ri-badge ri-badge-accent font-bold text-[10px]">
                            {{ $noticia->nombre_departamento ?? 'Dirección General ITNN' }}
                        </span>
                        @if(!empty($noticia->codigo_noticia))
                            <span class="text-xs font-mono font-bold text-slate-400">
                                {{ $noticia->codigo_noticia }}
                            </span>
                        @endif
                    </div>
                    <span class="text-xs text-slate-500 font-medium">
                        Publicado: {{ !empty($noticia->fecha_publicacion) ? date('d/m/Y H:i', strtotime((string) $noticia->fecha_publicacion)) : 'Fecha por confirmar' }}
                    </span>
                </div>

                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-snug">
                        {{ $noticia->titulo }}
                    </h3>
                    @if(!empty($noticia->resumen))
                        <p class="text-xs sm:text-sm font-semibold text-teal-800 dark:text-teal-300 mt-1">
                            {{ $noticia->resumen }}
                        </p>
                    @endif
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed mt-2">
                        {{ $noticia->contenido }}
                    </p>
                </div>

                <div class="mt-3 pt-3 flex flex-wrap items-center justify-between gap-3 text-xs border-t border-slate-100 dark:border-slate-800">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5">
                        <i class="fas fa-building-columns text-teal-600"></i>
                        <span>Emisor: {{ $noticia->nombre_departamento ?? 'Instituto Tecnológico del Norte de Nayarit' }}</span>
                    </span>
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-mono text-slate-400">
                            <i class="fas fa-comments mr-1"></i> {{ $noticia->total_comentarios ?? 0 }} comentarios
                        </span>
                        @if(!empty($noticia->codigo_noticia))
                            <a href="{{ url('/noticias/' . $noticia->codigo_noticia) }}" target="_blank" rel="noopener noreferrer"
                               class="ri-btn ri-btn-primary text-xs font-bold inline-flex items-center gap-1">
                                <i class="fas fa-book-open mr-1"></i> Leer Completo
                            </a>
                        @endif
                        <a href="https://nortenayarit.tecnm.mx" target="_blank" rel="noopener noreferrer"
                           class="ri-btn ri-btn-ghost text-xs text-teal-700 dark:text-[#ffcd65] font-bold">
                            <i class="fas fa-external-link-alt mr-1"></i> Portal ITNN
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="ri-card p-8 rounded-2xl border border-slate-200 dark:border-slate-800 text-center space-y-2.5">
                <div class="size-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto text-lg">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 dark:text-white">
                    Sin comunicados publicados por el momento
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                    Cuando el Comité Organizador o la Dirección General del ITNN publiquen boletines o avisos oficiales para la convocatoria {{ $conv?->codigo_convocatoria ?? 'vigente' }}, aparecerán aquí automáticamente.
                </p>
            </div>
        @endforelse
    </div>
</div>
