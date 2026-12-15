{{-- Barra lateral flotante de redes sociales oficiales ITNN alimentada 100% desde perfil_redes_sociales (docs/main) --}}
@php
    $redesSticky = $identidadPublica['redes'] ?? collect();
    $colorPorRed = static function (string $codigo): string {
        return match (strtoupper($codigo)) {
            'FACEBOOK' => 'text-[#1877f2] hover:bg-[#1877f2]',
            'YOUTUBE'  => 'text-[#ff0000] hover:bg-[#ff0000]',
            'INSTAGRAM'=> 'text-[#e1306c] hover:bg-[#e1306c]',
            'TIKTOK'   => 'text-slate-900 hover:bg-slate-900',
            default    => 'text-[var(--itnn-navy)] hover:bg-[var(--itnn-navy)]',
        };
    };
@endphp
@if(count($redesSticky) > 0)
<aside class="group/sticky flex fixed right-1 sm:right-1.5 top-1/2 -translate-y-1/2 z-30 flex-col gap-1 sm:gap-1.5 p-1 sm:p-1.5 rounded-l-2xl bg-transparent hover:bg-white/95 hover:backdrop-blur-md border border-transparent hover:border-slate-200 hover:shadow-lg transition-all duration-300" aria-label="Redes sociales oficiales ITNN">
    @foreach($redesSticky as $red)
        @php
            $codigoRed = strtoupper((string) ($red->codigo_red_social ?? 'WEB'));
            $nombreRed = $red->red_nombre ?? ucfirst(strtolower($codigoRed));
        @endphp
        <a href="{{ $red->url_perfil }}" target="_blank" rel="noopener noreferrer"
           class="size-8 sm:size-9 rounded-full flex items-center justify-center bg-white/30 hover:bg-opacity-100 opacity-55 group-hover/sticky:opacity-95 hover:opacity-100 hover:scale-110 {{ $colorPorRed($codigoRed) }} hover:text-white transition-all duration-200 shadow-xs"
           title="{{ $nombreRed }} Oficial ITNN" aria-label="{{ $nombreRed }} Oficial ITNN">
            @if(!empty($red->icono_svg))
                <span class="size-4 inline-flex items-center justify-center" aria-hidden="true">{!! $red->icono_svg !!}</span>
            @else
                <i class="fas fa-globe text-sm"></i>
            @endif
        </a>
    @endforeach
</aside>
@endif

