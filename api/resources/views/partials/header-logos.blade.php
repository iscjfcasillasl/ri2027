{{-- Parcial: Franja Superior Institucional TecNM / ITNN (Excluye Gobierno de México) · PLA-076 --}}
@php
    $convocatoriaActiva = $convocatoriaActiva ?? app(\App\Services\ConvocatoriaPublicadaService::class)->obtenerContextoOficial()['convocatoria'];
    $urlLogoSep = asset('images/logos/logo-sep.webp');
    $urlLogoTecnm = !empty($convocatoriaActiva?->ruta_logo_tecnm) && file_exists(public_path($convocatoriaActiva->ruta_logo_tecnm))
        ? asset($convocatoriaActiva->ruta_logo_tecnm)
        : asset('images/logos/logo-tecnm.webp');
    $urlLogoItnn = !empty($convocatoriaActiva?->ruta_logo_institucional) && file_exists(public_path($convocatoriaActiva->ruta_logo_institucional))
        ? asset($convocatoriaActiva->ruta_logo_institucional)
        : asset('images/logos/logo-itnn.webp');
    $urlLogoRetoIguana = !empty($convocatoriaActiva?->ruta_logotipo) && file_exists(public_path($convocatoriaActiva->ruta_logotipo))
        ? asset($convocatoriaActiva->ruta_logotipo)
        : asset('images/logos/logo-reto-iguana.webp');
@endphp

<!-- Franja Superior de Identidades Educativas (SEP · TecNM · ITNN · Reto Iguana) -->
<div class="ids-band w-full bg-white border-b border-slate-200/80 shadow-xs relative z-50">
    <div class="ids-band__inner max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-1.5 sm:py-2 flex items-center justify-between gap-1.5 sm:gap-4">
        
        <!-- Bloque Institucional: SEP, TecNM, ITNN -->
        <div class="flex items-center gap-1.5 sm:gap-4 md:gap-5 min-w-0">
            {{-- 1. Logo SEP --}}
            <a class="ids-band__item shrink-0" href="https://www.gob.mx/sep" target="_blank" rel="noopener noreferrer" title="Secretaría de Educación Pública">
                <img src="{{ $urlLogoSep }}"
                     width="170" height="38"
                     alt="Secretaría de Educación Pública"
                     class="h-5 sm:h-7 md:h-8 max-w-[80px] sm:max-w-[130px] md:max-w-none w-auto object-contain"
                     data-ri-fallback-src="https://www.nortenayarit.tecnm.mx/images/optimized/logo-sep.webp">
            </a>

            {{-- 2. Logo TecNM con borde dorado --}}
            <a class="ids-band__item goldenborder shrink-0 pl-1.5 sm:pl-3 md:pl-4 border-l border-[#bc955c]/40" href="https://www.tecnm.mx/" target="_blank" rel="noopener noreferrer" title="Tecnológico Nacional de México">
                <img src="{{ $urlLogoTecnm }}"
                     width="115" height="38"
                     alt="Tecnológico Nacional de México"
                     class="h-5 sm:h-7 md:h-8 max-w-[65px] sm:max-w-[100px] md:max-w-none w-auto object-contain"
                     data-ri-fallback-src="{{ asset('images/logos/logo-tecnm.png') }}">
            </a>

            {{-- 3. Logo ITNN con borde dorado --}}
            <a class="ids-band__item goldenborder shrink-0 pl-1.5 sm:pl-3 md:pl-4 border-l border-[#bc955c]/40" href="https://www.nortenayarit.tecnm.mx" target="_blank" rel="noopener noreferrer" title="Instituto Tecnológico del Norte de Nayarit">
                <img src="{{ $urlLogoItnn }}"
                     width="105" height="38"
                     alt="Instituto Tecnológico del Norte de Nayarit"
                     class="h-5 sm:h-7 md:h-8 max-w-[60px] sm:max-w-[90px] md:max-w-none w-auto object-contain"
                     data-ri-fallback-src="{{ asset('images/logos/logo_itnn.png') }}">
            </a>
        </div>

        {{-- 4. Logo Oficial de la Convocatoria Activa --}}
        <div class="shrink-0 pl-1.5 sm:pl-3 md:pl-4 border-l border-[#bc955c]/40">
            <a class="ids-band__item flex items-center gap-1 sm:gap-2 group" href="{{ route('inicio') }}" wire:navigate title="{{ $convocatoriaActiva?->nombre ?? 'Olimpiada del Conocimiento Reto Iguana' }}">
                <img src="{{ $urlLogoRetoIguana }}"
                     width="115" height="38"
                     alt="{{ $convocatoriaActiva?->nombre ?? ('Reto Iguana ' . ($convocatoriaActiva?->anio ?? date('Y'))) }}"
                     class="h-5 sm:h-7 md:h-8 max-w-[70px] sm:max-w-[110px] md:max-w-none w-auto object-contain transition-transform group-hover:scale-105"
                     data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}">
            </a>
        </div>
    </div>
</div>
