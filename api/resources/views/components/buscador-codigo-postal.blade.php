{{-- Componente: Buscador Unificado SEPOMEX Omnibox (Un Solo Campo · PLA-041 / PLA-152)
     Conserva props y enlaces Livewire sin selectores redundantes de Estado/Municipio. --}}
@props([
    'postalResuelto' => false,
    'codigoPostal' => '',
    'idAsentamiento' => '',
    'domicilioResumen' => '',
    'mostrarSugerencias' => false,
    'asentamientosSugeridos' => [],
    'terminoBusqueda' => '',
    'wireTermino' => 'termino_busqueda_domicilio',
    'wireSeleccionar' => 'seleccionarAsentamiento',
    'wireCambiar' => 'cambiarDomicilio',
    'modoBusqueda' => 'rapida',
    'wireCambiarModo' => 'cambiarModoBusquedaDomicilio',
    'estados' => [],
    'municipios' => [],
    'asentamientosMunicipio' => [],
    'filtroEstado' => 'Nayarit',
    'filtroMunicipio' => '',
    'terminoAsentamiento' => '',
    'wireEstado' => 'filtro_estado_domicilio',
    'wireMunicipio' => 'filtro_municipio_domicilio',
    'wireTerminoAsentamiento' => 'termino_asentamiento_municipio',
])

<div class="buscador-codigo-postal space-y-2.5 transition-all">
    @if(!$postalResuelto)
        @php
            $resultadosUnificados = !empty($asentamientosSugeridos) ? $asentamientosSugeridos : $asentamientosMunicipio;
        @endphp
        <div class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <label for="buscador_cp_termino" class="ri-label mb-0 inline-flex items-center gap-1.5 text-teal-700 dark:text-teal-400">
                        <i class="fas fa-location-dot"></i>
                        <span>Localización de domicilio</span>
                        <span class="text-rose-600">*</span>
                    </label>
                    <p class="ri-help">Busca por código postal de 5 dígitos o escribe <strong>Localidad, Municipio, Estado</strong> separados por coma.</p>
                </div>
                <span class="ri-badge ri-badge-primary shrink-0 self-start sm:self-auto">
                    <i class="fas fa-location-crosshairs mr-1"></i> Búsqueda Unificada SEPOMEX ({{ count($resultadosUnificados) }})
                </span>
            </div>

            <div class="space-y-2.5">
                <div class="relative">
                    <input type="text"
                           id="buscador_cp_termino"
                           wire:model.live.debounce.300ms="{{ $wireTermino }}"
                           x-data
                           @input="$el.value = $el.value.toUpperCase(); if ($el.value.includes(',') && $wire.get('{{ $wireEstado }}')) { $wire.set('{{ $wireEstado }}', ''); $wire.set('{{ $wireMunicipio }}', ''); }"
                           @change="$wire.set('{{ $wireTermino }}', $el.value.toUpperCase())"
                           placeholder="EJ. 63600 O LOCALIDAD, MUNICIPIO, ESTADO (EJ. CENTRO, TEPIC, NAYARIT)"
                           class="ri-input uppercase pr-9 text-xs">
                    <span class="absolute right-3.5 top-3 ri-text-soft pointer-events-none" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </span>
                </div>

                @if(count($resultadosUnificados) > 0)
                    <div class="space-y-2">
                        <div>
                            <label for="select_asentamiento_rapido" class="ri-label inline-flex items-center gap-1 ri-text-accent">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                </svg>
                                Lista de Selección (Orden Alfabético A-Z):
                            </label>
                            <span id="select_asentamiento_municipio" class="sr-only" aria-hidden="true"></span>
                            <select id="select_asentamiento_rapido"
                                    x-data
                                    @change="if ($el.value) { $wire.call('{{ $wireSeleccionar }}', $el.value); }"
                                    class="ri-select uppercase text-xs">
                                <option value="">-- SELECCIONA TU ASENTAMIENTO / LOCALIDAD (A-Z) --</option>
                                @foreach($resultadosUnificados as $sug)
                                    <option value="{{ $sug['id_asentamiento'] }}">
                                        {{ mb_strtoupper($sug['asentamiento'], 'UTF-8') }} ({{ mb_strtoupper($sug['tipo_asentamiento'], 'UTF-8') }}) • CP {{ $sug['codigo_postal'] }} • {{ mb_strtoupper($sug['municipio'], 'UTF-8') }}, {{ mb_strtoupper($sug['estado'], 'UTF-8') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="ri-sepomex-results max-h-56 overflow-y-auto ri-scroll" role="listbox" aria-label="Asentamientos encontrados">
                            @foreach($resultadosUnificados as $sug)
                                <button type="button"
                                        role="option"
                                        wire:click="{{ $wireSeleccionar }}('{{ $sug['id_asentamiento'] }}')"
                                        class="ri-sepomex-item">
                                    <span class="min-w-0">
                                        <span class="font-black block text-slate-800 dark:text-slate-100 truncate">
                                            {{ mb_strtoupper($sug['asentamiento'], 'UTF-8') }} ({{ mb_strtoupper($sug['tipo_asentamiento'], 'UTF-8') }})
                                        </span>
                                        <span class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400 block truncate">
                                            {{ mb_strtoupper($sug['municipio'], 'UTF-8') }}, {{ mb_strtoupper($sug['estado'], 'UTF-8') }}
                                        </span>
                                    </span>
                                    <span class="ri-badge ri-badge-accent font-mono shrink-0">
                                        CP {{ $sug['codigo_postal'] }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="ri-empty py-4">
                        <p class="text-xs font-semibold uppercase ri-text-soft">
                            Ingresa un C.P. de 5 dígitos o escribe Localidad, Municipio, Estado separados por coma.
                        </p>
                    </div>
                @endif
            </div>

            @error('id_asentamiento') <span class="ri-error block uppercase">{{ $message }}</span> @enderror
            @error('codigo_postal') <span class="ri-error block uppercase">{{ $message }}</span> @enderror
        </div>
    @else
        <!-- Ubicación Seleccionada -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 rounded-xl p-3 bg-white dark:bg-slate-900 border-2 border-blue-500 dark:border-teal-500 shadow-2xs">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="text-[10px] uppercase tracking-wider font-black block text-blue-700 dark:text-teal-400">
                        Ubicación seleccionada (Registro: {{ $idAsentamiento }})
                    </span>
                    <span class="text-xs sm:text-sm font-black block uppercase tracking-wide text-slate-800 dark:text-white leading-tight">
                        {{ mb_strtoupper($domicilioResumen, 'UTF-8') }}
                    </span>
                </div>
            </div>
            <button type="button"
                    wire:click="{{ $wireCambiar }}"
                    class="ri-btn ri-btn-outline shrink-0 text-xs cursor-pointer">
                <i class="fas fa-arrows-rotate"></i>
                <span>Cambiar localidad / C.P.</span>
            </button>
        </div>
    @endif
</div>
