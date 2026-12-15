{{-- Parcial: Pie de Página Institucional Oficial TecNM / ITNN (Adaptado de docs/main) · PLA-115 --}}
@php
    $statsVisitas = \App\Services\VisitasPortalService::obtenerEstadisticas();
    $perfilFooter = $identidadPublica['perfil'] ?? null;
    $telefonosFooter = $identidadPublica['telefonos'] ?? collect();
    $redesFooter = $identidadPublica['redes'] ?? collect();
    $recursosFooter = collect($identidadPublica['recursos'] ?? []);

    $logoItnnRuta = $recursosFooter->firstWhere('codigo_tipo_recurso', 'LOGO_PRINCIPAL')?->ruta_archivo
        ?? 'images/logos/logo_itnn.png';
    $logoRetoRuta = $recursosFooter->firstWhere('codigo_tipo_recurso', 'ISOTIPO')?->ruta_archivo
        ?? ($convocatoriaActiva?->ruta_logotipo ?? 'images/logos/logo-reto-iguana.png');

    $perfilPublicoVista = null;
    try {
        $perfilPublicoVista = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_publico')->first();
    } catch (\Throwable) {
        $perfilPublicoVista = null;
    }
    $perfilDireccion = $perfilPublicoVista ?? $perfilFooter;

    $nombreInstitucion = $perfilPublicoVista?->nombre_oficial ?? ($perfilFooter?->nombre_oficial ?? ($perfilFooter?->nombre_institucion ?? 'Instituto Tecnológico del Norte de Nayarit'));
    $domicilioInst = (!empty($perfilDireccion?->calle))
        ? trim(
            "{$perfilDireccion->calle} " . ($perfilDireccion->numero_exterior ?? '') .
            (!empty($perfilDireccion->numero_interior) ? " Int. {$perfilDireccion->numero_interior}" : '') .
            "\n" . (!empty($perfilDireccion->colonia_comunidad) ? "Col. {$perfilDireccion->colonia_comunidad}, " : '') .
            'C.P. ' . ($perfilDireccion->codigo_postal ?? '63620') .
            "\n" . ($perfilDireccion->municipio ?? ($perfilDireccion->nombre_municipio ?? 'Ruiz')) . ', ' .
            ($perfilDireccion->estado ?? ($perfilDireccion->nombre_estado ?? 'Nayarit')) . ', México.'
        )
        : ($perfilFooter?->domicilio ?? "Carretera Ruiz - San Pedro Km 3.5\nCentro, C.P. 63620\nRuiz, Nayarit, México.");
    $correoGeneral = $perfilPublicoVista?->correo_institucional ?? ($perfilFooter?->correo_institucional ?? ($perfilFooter?->correo_oficial ?? 'contacto@nortenayarit.tecnm.mx'));
    $correoConvocatoria = $convocatoriaActiva?->correo_contacto ?? ($perfilPublicoVista?->correo_soporte ?? ($perfilFooter?->correo_soporte ?? 'retoiguana@nortenayarit.tecnm.mx'));
    $anioPortal = $convocatoriaActiva?->anio ?? date('Y');
@endphp
<footer class="site-footer w-full mt-auto" role="contentinfo">
    <!-- Franja 1: Cintilla Institucional SEP (docs/main) -->
    <div class="footer-strip bg-white border-t border-b border-slate-200 py-4">
        <div class="footer-strip__inner max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-center gap-6">
            <span class="flex-1 h-px bg-[#bc955c]/50" aria-hidden="true"></span>
            <a class="footer-strip__logo shrink-0" href="https://www.gob.mx/sep" target="_blank" rel="noopener noreferrer" title="Secretaría de Educación Pública">
                <img src="{{ asset('images/logos/logo-sep.webp') }}"
                     width="220" height="46"
                     alt="Secretaría de Educación Pública" loading="lazy" decoding="async"
                     class="h-9 w-auto object-contain"
                     data-ri-fallback-src="{{ asset('images/optimized/logo-sep.webp') }}">
            </a>
            <span class="flex-1 h-px bg-[#bc955c]/50" aria-hidden="true"></span>
        </div>
    </div>

    <!-- Franja 2: Contacto, Ubicación, Redes y Telemetría Real (docs/main navy token · alimentada 100% desde BD) -->
    <div class="footer-contact bg-[var(--itnn-navy)] text-white pt-12 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-10 items-start">

                {{-- Columna 1: Identidad Visual Optimizada CLS, Dirección y Telemetría de Visitas --}}
                <div class="space-y-4 text-left">
                    <div class="flex items-center gap-4 sm:gap-6 flex-wrap pb-1">
                        <img src="{{ asset(ltrim((string) $logoItnnRuta, '/')) }}"
                             width="180" height="70" loading="lazy" decoding="async"
                             alt="{{ $nombreInstitucion }}"
                             data-ri-fallback-src="{{ asset('images/logos/logo_itnn.png') }}"
                             class="h-16 sm:h-20 lg:h-22 w-auto object-contain bg-transparent drop-shadow-md">
                        <img src="{{ asset(ltrim((string) $logoRetoRuta, '/')) }}"
                             width="160" height="70" loading="lazy" decoding="async"
                             alt="Reto Iguana ITNN"
                             data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}"
                             class="h-16 sm:h-20 lg:h-22 w-auto object-contain bg-transparent drop-shadow-md">
                    </div>
                    <p class="text-base font-black uppercase tracking-wider text-white border-b-2 border-[#bc955c] pb-2 inline-block">
                        {{ $nombreInstitucion }}
                    </p>
                    <address class="text-xs leading-relaxed text-[#e9eef6] not-italic whitespace-pre-line">
                        {{ $domicilioInst }}
                    </address>
                    <div class="p-3 rounded-xl bg-[#0d1b33]/70 border border-white/15 space-y-1.5 text-xs text-[#e9eef6]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5">
                                <i class="fas fa-eye text-[#ffcd65]" aria-hidden="true"></i>
                                <span>Visitas al Portal:</span>
                            </span>
                            <strong class="text-[#ffcd65] font-mono font-bold">{{ number_format($statsVisitas['total_visitas'] ?? 0) }}</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5">
                                <i class="fas fa-users text-[#bc955c]" aria-hidden="true"></i>
                                <span>Visitantes Únicos:</span>
                            </span>
                            <strong class="text-white font-mono font-bold">{{ number_format($statsVisitas['visitantes_unicos'] ?? 0) }}</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-1 border-t border-white/10 text-[11px]">
                            <span>Padrón:</span>
                            <strong class="text-[#ffcd65] font-mono">{{ $anioPortal }}</strong>
                        </div>
                    </div>
                </div>

                {{-- Columna 2: Medios de Contacto Oficial (Multi-teléfono BD) --}}
                <div class="space-y-4 text-left">
                    <p class="text-base font-black uppercase tracking-wider text-white border-b-2 border-[#bc955c] pb-2 inline-block">
                        Contacto Directo
                    </p>
                    <ul class="space-y-2.5 text-xs text-[#e9eef6]">
                        <li>
                            <a href="mailto:{{ $correoGeneral }}" class="flex items-center gap-2 hover:text-[#ffcd65] transition">
                                <i class="fas fa-envelope text-[#bc955c] text-sm"></i>
                                <span>{{ $correoGeneral }}</span>
                            </a>
                        </li>
                        @if($correoConvocatoria !== $correoGeneral)
                            <li>
                                <a href="mailto:{{ $correoConvocatoria }}" class="flex items-center gap-2 hover:text-[#ffcd65] transition">
                                    <i class="fas fa-award text-[#bc955c] text-sm"></i>
                                    <span>{{ $correoConvocatoria }}</span>
                                </a>
                            </li>
                        @endif
                        @forelse($telefonosFooter as $tel)
                            <li class="flex items-center gap-2">
                                <i class="fas {{ !empty($tel->es_principal) ? 'fa-phone' : 'fa-phone-volume' }} text-[#bc955c] text-sm"></i>
                                <span>
                                    <strong class="text-white">{{ $tel->numero }}</strong>
                                    @if(!empty($tel->extension))
                                        <span class="text-[#ffcd65]">Ext. {{ $tel->extension }}</span>
                                    @endif
                                    <span class="text-[11px] text-slate-300">({{ $tel->tipo_nombre ?? $tel->codigo_tipo_telefono }})</span>
                                </span>
                            </li>
                        @empty
                            <li class="flex items-center gap-2">
                                <i class="fas fa-phone text-[#bc955c] text-sm"></i>
                                <span>{{ $perfilFooter?->telefono ?? '319 233 0441' }}</span>
                            </li>
                        @endforelse
                    </ul>
                </div>

                {{-- Columna 3: Enlaces de la Olimpiada y Portal --}}
                <div class="space-y-4 text-left">
                    <p class="text-base font-black uppercase tracking-wider text-white border-b-2 border-[#bc955c] pb-2 inline-block">
                        Olimpiada Reto Iguana
                    </p>
                    <ul class="space-y-2 text-xs text-[#e9eef6]">
                        <li><a href="{{ route('inicio') }}" wire:navigate class="hover:text-[#ffcd65] transition flex items-center gap-1.5"><i class="fas fa-chevron-right text-[10px] text-[#bc955c]"></i> Inicio</a></li>
                        <li><a href="{{ route('convocatoria') }}" wire:navigate class="hover:text-[#ffcd65] transition flex items-center gap-1.5"><i class="fas fa-chevron-right text-[10px] text-[#bc955c]"></i> Bases Oficiales {{ $anioPortal }}</a></li>
                        <li><a href="{{ route('categorias') }}" wire:navigate class="hover:text-[#ffcd65] transition flex items-center gap-1.5"><i class="fas fa-chevron-right text-[10px] text-[#bc955c]"></i> Categorías y Ejes de Conocimiento</a></li>
                        <li><a href="{{ route('cronograma') }}" wire:navigate class="hover:text-[#ffcd65] transition flex items-center gap-1.5"><i class="fas fa-chevron-right text-[10px] text-[#bc955c]"></i> Cronograma de Fases</a></li>
                        <li><a href="{{ route('premiacion') }}" wire:navigate class="hover:text-[#ffcd65] transition flex items-center gap-1.5"><i class="fas fa-chevron-right text-[10px] text-[#bc955c]"></i> Premiación e Incentivos</a></li>
                        <li><a href="{{ route('resultados') }}" wire:navigate class="hover:text-[#ffcd65] transition flex items-center gap-1.5"><i class="fas fa-chevron-right text-[10px] text-[#bc955c]"></i> Tablero de Resultados</a></li>
                        <li><a href="{{ route('simulador.acceso') }}" wire:navigate class="hover:text-[#ffcd65] transition flex items-center gap-1.5"><i class="fas fa-chevron-right text-[10px] text-[#bc955c]"></i> Simulador Sandbox</a></li>
                        <li><a href="https://www.nortenayarit.tecnm.mx" target="_blank" rel="noopener noreferrer" class="hover:text-[#ffcd65] transition flex items-center gap-1.5 text-[#ffcd65] font-bold"><i class="fas fa-arrow-up-right-from-square text-[10px]"></i> Portal Oficial ITNN</a></li>
                    </ul>
                </div>

                {{-- Columna 4: Redes Sociales (BD) y Campus Ruiz --}}
                <div class="space-y-4 text-left">
                    <p class="text-base font-black uppercase tracking-wider text-white border-b-2 border-[#bc955c] pb-2 inline-block">
                        Sede y Redes Oficiales
                    </p>
                    <div class="flex items-center gap-2 flex-wrap">
                        @forelse($redesFooter as $red)
                            <a href="{{ $red->url_perfil }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-white/30 bg-white/10 hover:bg-[#bc955c] hover:text-slate-950 hover:border-[#bc955c] text-white text-xs transition"
                               title="{{ $red->red_nombre ?? $red->codigo_red_social }} Oficial">
                                @if(!empty($red->icono_svg))
                                    <span class="size-3.5 inline-flex items-center justify-center" aria-hidden="true">{!! $red->icono_svg !!}</span>
                                @else
                                    <i class="fas fa-globe text-xs"></i>
                                @endif
                                <span>{{ $red->red_nombre ?? ucfirst(strtolower((string) $red->codigo_red_social)) }}</span>
                            </a>
                        @empty
                            <a href="https://www.facebook.com/tecnologicodelnortedenayarit" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-white/30 bg-white/10 text-white text-xs">
                                <i class="fab fa-facebook-f text-xs"></i>
                                <span>Facebook</span>
                            </a>
                        @endforelse
                    </div>
                    <a href="https://maps.google.com/?q=Instituto+Tecnol%C3%B3gico+del+Norte+de+Nayarit,+Carretera+Ruiz+-+San+Pedro+Km+3.5,+Ruiz,+Nayarit" target="_blank" rel="noopener noreferrer"
                       class="block group overflow-hidden rounded-2xl border-2 border-white/20 hover:border-[#bc955c] transition shadow-lg relative bg-[#0d1b33]">
                        <img src="{{ asset('images/logos/footer-campus.webp') }}"
                             width="480" height="260" loading="lazy" decoding="async"
                             alt="Campus ITNN — Ruiz, Nayarit"
                             class="w-full h-52 sm:h-60 lg:h-64 object-cover group-hover:scale-105 transition-transform duration-300"
                             data-ri-fallback-src="{{ asset('img/building_itnn.png') }}">
                        <span class="block text-xs sm:text-sm font-bold text-center py-2 bg-[#0d1b33]/90 text-white group-hover:text-[#ffcd65] transition border-t border-white/10">
                            <i class="fas fa-location-dot text-[#bc955c] mr-1.5"></i> Ver ubicación en el mapa
                        </span>
                    </a>
                </div>

            </div>
        </div>
    </div>

    <!-- Franja 3: Legal institucional TecNM azul marino -> teal (sin color guinda) -->
    <div class="bg-gradient-to-r from-[#0d1b33] via-[#14294d] to-[#0f766e] text-white py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-[#e9eef6]">
                <div class="flex items-center gap-3 sm:gap-4">
                    <img src="{{ asset('images/optimized/gobmx-footer.webp') }}" width="160" height="47" loading="lazy" alt="Gobierno de México" class="h-9 sm:h-11 w-auto object-contain" data-ri-fallback-hide="1">
                    <img src="{{ asset(ltrim((string) $logoItnnRuta, '/')) }}" width="120" height="38" loading="lazy" alt="ITNN" class="h-9 sm:h-11 w-auto object-contain bg-transparent" data-ri-fallback-src="{{ asset('images/logos/logo_itnn.png') }}">
                    <img src="{{ asset(ltrim((string) $logoRetoRuta, '/')) }}" width="110" height="38" loading="lazy" alt="Reto Iguana" class="h-9 sm:h-11 w-auto object-contain bg-transparent" data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}">
                </div>
                <p class="text-center">
                    &copy; {{ date('Y') }} <strong>{{ $nombreInstitucion }}</strong> · Tecnológico Nacional de México.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 text-white">
                    <a href="{{ route('privacidad') }}" wire:navigate class="hover:text-[#ffcd65] transition">Aviso de Privacidad</a>
                    <span>·</span>
                    <a href="{{ route('terminos') }}" wire:navigate class="hover:text-[#ffcd65] transition">Términos de Uso</a>
                    <span>·</span>
                    <a href="{{ route('contacto') }}" wire:navigate class="hover:text-[#ffcd65] transition">Contacto</a>
                    <span>·</span>
                    <a href="https://www.plataformadetransparencia.org.mx" target="_blank" rel="noopener noreferrer" class="hover:text-[#ffcd65] transition">Transparencia</a>
                </div>
            </div>
        </div>
    </div>
    <div class="h-8 w-full bg-repeat-x bg-center" style="background-image: url('{{ asset('images/optimized/pleca.webp') }}'); background-size: auto 32px;" role="presentation"></div>
</footer>
