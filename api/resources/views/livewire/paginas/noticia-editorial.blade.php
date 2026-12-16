<div class="w-full bg-[#f8fafc] text-slate-800 min-h-screen py-8 px-4 sm:px-6 lg:px-8 font-sans">
    <link rel="stylesheet" href="{{ asset('css/publicaciones-v34.css') }}?v={{ file_exists(public_path('css/publicaciones-v34.css')) ? filemtime(public_path('css/publicaciones-v34.css')) : '1' }}">
    <div class="max-w-5xl mx-auto space-y-8">

        <!-- =========================================================================
             1. BREADCRUMB INSTITUCIONAL Y BOTÓN VOLVER
             ========================================================================= -->
        <div class="flex items-center justify-between flex-wrap gap-4 pt-2">
            <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('inicio') }}" class="hover:text-teal-700 transition flex items-center gap-1.5">
                    <i class="fas fa-home text-xs"></i>
                    <span>Inicio</span>
                </a>
                <span class="text-slate-400">/</span>
                <a href="{{ route('inicio') }}#noticias-comunicados" class="hover:text-teal-700 transition">
                    Noticias y Comunicados
                </a>
                <span class="text-slate-400">/</span>
                <span class="text-slate-800 truncate max-w-[200px] sm:max-w-xs font-bold" title="{{ $noticia->titulo }}">
                    {{ $noticia->titulo }}
                </span>
            </nav>

            <a href="{{ route('inicio') }}#noticias-comunicados"
               class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 hover:text-teal-800 shadow-xs transition cursor-pointer">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Volver al Menú Principal</span>
            </a>
        </div>

        <!-- =========================================================================
             2. ARTÍCULO EDITORIAL PRINCIPAL (FONDO BLANCO, ALTO CONTRASTE)
             ========================================================================= -->
        <article class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden p-6 sm:p-10 lg:p-12 space-y-8">
            
            <!-- Encabezado Editorial del Comunicado -->
            <header class="space-y-4 border-b border-slate-100 pb-6">
                <!-- Badges de Departamento Emisor y Tipo -->
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-teal-100 text-teal-900 border border-teal-200">
                        <i class="fas fa-building-columns text-[10px]"></i>
                        <span>{{ $noticia->nombre_departamento ?? 'Instituto Tecnológico del Norte de Nayarit' }}</span>
                    </span>

                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-200">
                        <i class="fas fa-certificate text-[10px] text-amber-700"></i>
                        <span>Comunicado Oficial</span>
                    </span>

                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold text-slate-500 bg-slate-100">
                        <i class="far fa-clock text-[10px]"></i>
                        <span>{{ $minutosLectura }} min de lectura</span>
                    </span>
                </div>

                <!-- Título Oficial con la Imagen de la Publicación a la Izquierda en Proporción al Título -->
                <div class="flex items-start sm:items-center gap-4 sm:gap-6 pt-1">
                    @if(!empty($noticia->imagen_portada))
                        <div class="shrink-0 size-20 sm:size-24 lg:size-28 rounded-2xl overflow-hidden border-2 border-teal-600/30 bg-slate-50 p-2 shadow-xs flex items-center justify-center">
                            <img src="{{ asset($noticia->imagen_portada) }}"
                                 alt="{{ $noticia->titulo }}"
                                 class="h-full w-full object-contain"
                                 data-ri-fallback-src="{{ asset('images/logos/logo_itnn.png') }}">
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight leading-tight">
                            {{ $noticia->titulo }}
                        </h1>
                    </div>
                </div>

                <!-- Resumen o Bajada Editorial -->
                @if(!empty($noticia->resumen))
                    <p class="text-base sm:text-lg text-slate-600 font-medium leading-relaxed italic border-l-4 border-teal-600 pl-4 py-1">
                        {{ $noticia->resumen }}
                    </p>
                @endif

                <!-- Metadatos de Publicación y Autoría -->
                <div class="flex items-center justify-between flex-wrap gap-4 pt-3 text-xs text-slate-500">
                    <div class="flex items-center gap-3">
                        <div class="size-10 rounded-full bg-teal-50 border border-teal-200 flex items-center justify-center text-teal-800 font-black text-sm">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div>
                            <p class="font-bold text-slate-800">{{ $noticia->nombre_autor ?? 'Dirección General ITNN' }}</p>
                            <p class="text-[11px] text-slate-500">Comité Organizador · {{ $nombreCertamenVigente }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 text-xs font-medium">
                        <span class="flex items-center gap-1.5">
                            <i class="far fa-calendar-alt text-teal-700"></i>
                            <time datetime="{{ $noticia->fecha_publicacion }}">
                                {{ \Carbon\Carbon::parse($noticia->fecha_publicacion)->translatedFormat('d \d\e F \d\e Y') }}
                            </time>
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i class="fas fa-shield-halved text-emerald-600"></i>
                            <span>Verificado Oficial</span>
                        </span>
                    </div>
                </div>
            </header>



            <!-- Contenido Editorial Enriquecido -->
            @if($esPublicacionV34)
                {{-- Portada Oficial con Marco Automático (SPEC-025) --}}
                @if(!empty($metaEditorial['portada_url']))
                    <figure class="relative max-w-3xl mx-auto rounded-2xl overflow-hidden border border-slate-200 bg-slate-50 shadow-xs aspect-video flex items-center justify-center">
                        <img src="{{ asset(ltrim($metaEditorial['portada_url'], '/')) }}"
                             alt="{{ $noticia->titulo }}"
                             class="w-full h-full object-contain">
                        @if(!empty($metaEditorial['aplicar_marco_oficial']))
                            <img src="{{ asset(ltrim($metaEditorial['marco_oficial_url'] ?? 'images/marcos/marco_oficial_publicacion.svg', '/')) }}"
                                 alt="Marco Oficial de Publicaciones"
                                 class="absolute inset-0 w-full h-full object-fill pointer-events-none">
                        @endif
                    </figure>
                @endif

                <div class="ri-editorial-doc prose prose-slate max-w-none text-slate-800 leading-relaxed text-sm sm:text-base space-y-5 flow-root">
                    @php
                        $validadorPub = app(\App\Domains\Publicaciones\Services\PublicationContentValidator::class);
                    @endphp
                    @foreach($bloquesEditorial as $bloque)
                        @php $tipoB = strtoupper((string) ($bloque['tipo'] ?? '')); @endphp
                        @if($tipoB === 'ENCABEZADO' && !empty($bloque['texto']))
                            <h2 class="text-xl font-black text-slate-900 pt-2">{{ $bloque['texto'] }}</h2>
                        @elseif(in_array($tipoB, ['PARRAFO', 'DOCUMENTO_WORD'], true) && !empty($bloque['html']))
                            @php
                                $rawHtml = (string) $bloque['html'];
                                $htmlSeguro = $validadorPub->renderizarHtmlEditorialParaWeb($rawHtml);
                            @endphp
                            <div class="ri-doc-flow flow-root">{!! $htmlSeguro !== '' ? $htmlSeguro : nl2br(e(strip_tags($rawHtml))) !!}</div>
                        @elseif($tipoB === 'LISTA_VINETAS' && !empty($bloque['items']))
                            <ul class="list-disc pl-6 space-y-1.5">
                                @foreach($bloque['items'] as $itemLista)
                                    <li>{{ $itemLista }}</li>
                                @endforeach
                            </ul>
                        @elseif($tipoB === 'RECUADRO_DESTACADO')
                            <div class="p-4 rounded-2xl border-l-4 border-teal-700 bg-teal-50/60 space-y-1">
                                @if(!empty($bloque['titulo']))
                                    <div class="font-black text-slate-900">{{ $bloque['titulo'] }}</div>
                                @endif
                                @if(!empty($bloque['texto']))
                                    <p class="text-slate-700 m-0">{{ $bloque['texto'] }}</p>
                                @endif
                            </div>
                        @elseif($tipoB === 'IMAGEN_MARCO' && !empty($bloque['url']))
                                @php
                                    $al = (string) ($bloque['alineacion'] ?? 'center');
                                    $esc = max(25, min(100, (int) ($bloque['escala_pct'] ?? 75)));
                                    $widthCls = match (true) {
                                        $al === 'full' || $esc >= 90 => 'w-full',
                                        $esc >= 65 => 'w-full sm:w-3/4',
                                        $esc >= 45 => 'w-full sm:w-1/2',
                                        default => 'w-full sm:w-2/5',
                                    };
                                    $alignCls = match ($al) {
                                        'left' => 'sm:float-left sm:mr-6 sm:mb-3 text-left',
                                        'right' => 'sm:float-right sm:ml-6 sm:mb-3 text-right',
                                        default => 'mx-auto text-center clear-both',
                                    };
                                @endphp
                            <figure class="{{ $widthCls }} {{ $alignCls }} space-y-1.5">
                                <div class="relative rounded-2xl overflow-hidden border border-slate-200 bg-white">
                                    <img src="{{ asset(ltrim((string) $bloque['url'], '/')) }}"
                                         alt="{{ $bloque['alt'] ?? $noticia->titulo }}"
                                         class="w-full h-auto block">
                                    @if(($bloque['aplicar_marco'] ?? true) !== false)
                                        <img src="{{ asset(ltrim($metaEditorial['marco_oficial_url'] ?? 'images/marcos/marco_oficial_publicacion.svg', '/')) }}"
                                             alt="Marco Oficial"
                                             class="absolute inset-0 w-full h-full object-fill pointer-events-none">
                                    @endif
                                </div>
                                @if(!empty($bloque['leyenda']))
                                    <figcaption class="text-xs text-slate-500 italic">{{ $bloque['leyenda'] }}</figcaption>
                                @endif
                            </figure>
                        @elseif($tipoB === 'BOTON_CTA' && !empty($bloque['url']) && preg_match('#^(https?://|/)#i', (string) $bloque['url']))
                            <div class="pt-2">
                                <a href="{{ $bloque['url'] }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold transition">
                                    <span>{{ $bloque['texto'] ?? 'Consultar' }}</span>
                                </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="prose prose-slate max-w-none text-slate-800 leading-relaxed text-sm sm:text-base space-y-4">
                    {!! nl2br(e($noticia->contenido)) !!}
                </div>
            @endif

            <!-- =========================================================================
                 3. BARRA INTERACTIVA: REACCIONES ("ME GUSTA") Y COMPARTIR
                 ========================================================================= -->
            <div class="border-t border-b border-slate-200 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                
                <!-- Botón de Reacción Interactivo (Me gusta) -->
                <div class="flex items-center gap-3">
                    <button type="button"
                            wire:click="conmutarReaccion"
                            class="inline-flex items-center gap-2.5 px-4 py-2 rounded-2xl font-black text-xs transition-all duration-200 cursor-pointer shadow-xs {{ $usuarioHaReaccionado ? 'bg-rose-50 text-rose-700 border-2 border-rose-300' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 hover:border-slate-400' }}">
                        <i class="{{ $usuarioHaReaccionado ? 'fas fa-heart text-rose-600 text-sm animate-bounce' : 'far fa-heart text-slate-500 text-sm' }}"></i>
                        <span>{{ $usuarioHaReaccionado ? 'Te gusta este comunicado' : 'Me gusta' }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-mono {{ $usuarioHaReaccionado ? 'bg-rose-200 text-rose-900' : 'bg-slate-100 text-slate-700' }}">
                            {{ $totalReacciones }}
                        </span>
                    </button>

                    <div class="flex items-center gap-1.5 text-xs text-slate-500 font-semibold">
                        <i class="far fa-comment-dots text-slate-400"></i>
                        <span>{{ count($comentarios) }} comentarios</span>
                    </div>
                </div>

                <!-- Botones para Compartir en Redes Sociales y Copiar Enlace -->
                <div class="flex items-center gap-2" x-data="{ copiado: false }">
                    <span class="text-xs font-bold text-slate-500 mr-1">Compartir:</span>

                    <!-- WhatsApp -->
                    <a href="https://api.whatsapp.com/send?text={{ urlencode($noticia->titulo . ' - ' . url()->current()) }}"
                       target="_blank" rel="noopener noreferrer"
                       title="Compartir por WhatsApp"
                       class="size-9 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 flex items-center justify-center transition shadow-xs">
                        <i class="fab fa-whatsapp text-sm"></i>
                    </a>

                    <!-- Facebook -->
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}"
                       target="_blank" rel="noopener noreferrer"
                       title="Compartir en Facebook"
                       class="size-9 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 flex items-center justify-center transition shadow-xs">
                        <i class="fab fa-facebook-f text-sm"></i>
                    </a>

                    <!-- X (Twitter) -->
                    <a href="https://twitter.com/intent/tweet?text={{ urlencode($noticia->titulo) }}&url={{ urlencode(url()->current()) }}"
                       target="_blank" rel="noopener noreferrer"
                       title="Compartir en X"
                       class="size-9 rounded-xl bg-slate-100 text-slate-800 hover:bg-slate-900 hover:text-white border border-slate-300 flex items-center justify-center transition shadow-xs">
                        <i class="fab fa-x-twitter text-sm"></i>
                    </a>

                    <!-- Copiar Enlace -->
                    <button type="button"
                            @click="navigator.clipboard.writeText(window.location.href); copiado = true; setTimeout(() => copiado = false, 2500)"
                            title="Copiar enlace al portapapeles"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-300 transition cursor-pointer shadow-xs">
                        <i class="fas text-[11px]" :class="copiado ? 'fa-check text-emerald-600' : 'fa-link'"></i>
                        <span x-text="copiado ? '¡Copiado!' : 'Copiar enlace'"></span>
                    </button>
                </div>
            </div>

            <!-- Avisos y Notificaciones Flash del Componente -->
            @if(!empty($mensajeEstado))
                <div class="p-4 rounded-2xl text-xs font-bold flex items-start gap-3 shadow-xs {{ $tipoMensaje === 'success' ? 'bg-emerald-50 text-emerald-900 border border-emerald-300' : ($tipoMensaje === 'error' ? 'bg-rose-50 text-rose-900 border border-rose-300' : 'bg-amber-50 text-amber-900 border border-amber-300') }}"
                     role="alert">
                    <i class="fas {{ $tipoMensaje === 'success' ? 'fa-check-circle text-emerald-600' : ($tipoMensaje === 'error' ? 'fa-triangle-exclamation text-rose-600' : 'fa-circle-info text-amber-600') }} text-sm mt-0.5 shrink-0"></i>
                    <div class="flex-1 leading-relaxed">
                        {{ $mensajeEstado }}
                    </div>
                </div>
            @endif

            <!-- =========================================================================
                 4. FORO Y COMENTARIOS: "Comentarios y opiniones de la comunidad Reto Iguana"
                 ========================================================================= -->
            <section class="space-y-6 pt-4" id="seccion-comentarios">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <div>
                        <h2 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                            <i class="fas fa-comments text-teal-700"></i>
                            <span>Comentarios y opiniones de la comunidad Reto Iguana</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Espacio exclusivo de retroalimentación e intercambio académico entre estudiantes acreditados de EMS.
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-black bg-teal-100 text-teal-900">
                        {{ count($comentarios) }}
                    </span>
                </div>

                <!-- Formulario de Participación (Estudiantes Confirmados) -->
                <div class="bg-slate-50 rounded-2xl p-4 sm:p-6 border border-slate-200 space-y-3" x-data="{ len: 0 }">
                    <label for="inputNuevoComentario" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        Escribe tu comentario o pregunta académica:
                    </label>
                    <textarea id="inputNuevoComentario"
                              wire:model="nuevoComentario"
                              @input="len = $event.target.value.length"
                              maxlength="1000"
                              rows="3"
                              placeholder="Comparte tu opinión con respeto y espíritu deportivo y académico..."
                              class="w-full text-xs sm:text-sm rounded-xl border border-slate-300 bg-white p-3.5 text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none transition resize-none"></textarea>
                    
                    <div class="flex items-center justify-between flex-wrap gap-2 pt-1 text-xs">
                        <span class="text-slate-500 font-mono text-[11px]">
                            <span x-text="len">0</span> / 1000 caracteres (mínimo 5)
                        </span>

                        <button type="button"
                                wire:click="publicarComentario"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider text-white bg-teal-700 hover:bg-teal-800 shadow-sm transition hover:scale-[1.01] cursor-pointer">
                            <i class="fas fa-paper-plane text-xs"></i>
                            <span>Publicar Comentario</span>
                        </button>
                    </div>
                </div>

                <!-- Listado Dinámico de Comentarios -->
                <div class="space-y-4">
                    @forelse($comentarios as $c)
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs flex items-start gap-3.5 transition hover:border-slate-300">
                            <!-- Avatar del Estudiante -->
                            <div class="size-10 sm:size-11 rounded-full overflow-hidden bg-teal-50 border border-teal-200 shrink-0 flex items-center justify-center font-black text-teal-800 text-sm shadow-xs">
                                @if(!empty($c->avatar_url))
                                    <img src="{{ asset($c->avatar_url) }}" alt="Avatar" class="w-full h-full object-cover">
                                @else
                                    <span>{{ strtoupper(substr($c->nombre_estudiante ?? 'E', 0, 2)) }}</span>
                                @endif
                            </div>

                            <!-- Contenido del Comentario -->
                            <div class="flex-1 space-y-1 text-xs">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-extrabold text-slate-900 text-xs sm:text-sm">
                                            {{ $c->nombre_estudiante }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            <i class="fas fa-check-circle text-[9px]"></i>
                                            <span>Estudiante Confirmado</span>
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600">
                                            {{ $c->siglas_subsistema ?? 'EMS' }} · {{ $c->nombre_plantel ?? 'Plantel Acreditado' }}
                                        </span>
                                    </div>

                                    <time class="text-[11px] text-slate-400 font-medium" datetime="{{ $c->created_at }}">
                                        {{ \Carbon\Carbon::parse($c->created_at)->diffForHumans() }}
                                    </time>
                                </div>

                                <p class="text-slate-700 leading-relaxed text-xs sm:text-sm pt-1 whitespace-pre-line">
                                    {{ $c->comentario }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 rounded-2xl bg-slate-50 border border-slate-200 text-center space-y-2">
                            <i class="far fa-comments text-3xl text-slate-400"></i>
                            <h4 class="font-bold text-sm text-slate-700">Aún no hay comentarios en este comunicado</h4>
                            <p class="text-xs text-slate-500 max-w-md mx-auto">
                                Sé el primero de tu plantel en compartir tus opiniones o formular dudas sobre los lineamientos y actividades de la olimpiada.
                            </p>
                        </div>
                    @endforelse
                </div>
            </section>
        </article>

        <!-- =========================================================================
             5. COMUNICADOS INSTITUCIONALES RELACIONADOS
             ========================================================================= -->
        @if(!empty($relacionadas))
            <section class="space-y-4 pt-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                    <h3 class="text-lg font-black text-slate-900 tracking-tight flex items-center gap-2">
                        <i class="fas fa-newspaper text-teal-700"></i>
                        <span>Más Comunicados Oficiales</span>
                    </h3>
                    <a href="{{ route('inicio') }}#noticias-comunicados" class="text-xs font-bold text-teal-700 hover:underline">
                        Ver todos →
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach($relacionadas as $rel)
                        <article class="bg-white rounded-2xl border border-slate-200 shadow-xs hover:shadow-md transition overflow-hidden flex flex-col justify-between group">
                            <div class="space-y-3">
                                <div class="relative h-40 bg-slate-100 overflow-hidden">
                                    <img src="{{ asset($rel->imagen_portada ?? 'img/building_itnn.png') }}"
                                         alt="{{ $rel->titulo }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                         data-ri-fallback-src="{{ asset('img/building_itnn.png') }}">
                                    <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-black/70 text-white backdrop-blur-md">
                                        {{ $rel->codigo_departamento }}
                                    </span>
                                </div>
                                <div class="p-4 space-y-1.5">
                                    <span class="text-[11px] text-slate-400 font-semibold block">
                                        {{ \Carbon\Carbon::parse($rel->fecha_publicacion)->translatedFormat('d M, Y') }}
                                    </span>
                                    <h4 class="font-extrabold text-sm text-slate-900 line-clamp-2 leading-snug group-hover:text-teal-700 transition">
                                        <a href="{{ route('noticias.detalle', $rel->codigo_noticia) }}">
                                            {{ $rel->titulo }}
                                        </a>
                                    </h4>
                                    <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                        {{ $rel->resumen }}
                                    </p>
                                </div>
                            </div>
                            <div class="p-4 pt-0">
                                <a href="{{ route('noticias.detalle', $rel->codigo_noticia) }}"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-teal-800 hover:text-teal-900 transition">
                                    <span>Leer Comunicado</span>
                                    <i class="fas fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

    </div>
</div>
