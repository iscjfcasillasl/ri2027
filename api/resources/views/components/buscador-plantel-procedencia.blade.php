{{-- Componente: Buscador de escuela de procedencia (planteles acreditados) · PLA-041
     Conserva props, eventos Livewire, ids y textos; estilos por clases/tokens del tema. --}}
@props([
    'plantelResuelto' => false,
    'clavePlantel' => '',
    'plantelResumen' => '',
    'plantelDetalle' => [],
    'mostrarSugerencias' => false,
    'plantelesSugeridos' => [],
    'terminoBusqueda' => '',
    'wireTermino' => 'termino_busqueda_plantel',
    'wireSeleccionar' => 'seleccionarPlantel',
    'wireCambiar' => 'cambiarPlantel',
])

<div class="buscador-plantel-procedencia ri-card-flat ri-text p-4 sm:p-5 transition-all">
    @if(!$plantelResuelto)
        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label class="ri-label mb-0" for="buscador_plantel_termino">
                    Buscar Escuela de Procedencia (Planteles Inscritos) <span style="color: var(--ri-danger);">*</span>
                </label>
                <span class="text-[11px] font-bold flex items-center gap-1 ri-text-accent">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Solo planteles acreditados al evento
                </span>
            </div>

            <div class="relative">
                <input type="text"
                       id="buscador_plantel_termino"
                       wire:model.live.debounce.300ms="{{ $wireTermino }}"
                       x-data
                       @input="$el.value = $el.value.toUpperCase()"
                       placeholder="ESCRIBE NOMBRE DEL PLANTEL, CLAVE CCT O MUNICIPIO (EJ. CBTIS 100, CBTA 107, TEPIC)..."
                       class="ri-input uppercase">
                <span class="absolute right-3.5 top-3 ri-text-soft" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </span>
            </div>
            @error('clave_plantel') <span class="ri-error block">{{ $message }}</span> @enderror

            @if($mostrarSugerencias && count($plantelesSugeridos) > 0)
                <div class="max-h-60 overflow-y-auto mt-2 rounded-xl ri-scroll" style="background-color: var(--ri-surface); border: 1px solid var(--ri-border); box-shadow: var(--shadow-natural);">
                    @foreach($plantelesSugeridos as $sug)
                        <button type="button"
                                wire:click="{{ $wireSeleccionar }}('{{ $sug['clave_plantel'] }}')"
                                class="w-full text-left px-4 py-3 transition text-xs flex items-center justify-between gap-3 group hover:bg-[var(--ri-surface-muted)]"
                                style="border-bottom: 1px solid var(--ri-border-subtle);">
                            <span class="flex items-center gap-3 min-w-0">
                                @if(!empty($sug['logo_subsistema']))
                                    <img src="{{ asset($sug['logo_subsistema']) }}" alt="Logo del subsistema {{ $sug['siglas_subsistema'] ?? '' }}"
                                         class="size-8 object-contain shrink-0 rounded p-0.5"
                                         style="background-color: var(--ri-surface); border: 1px solid var(--ri-border);">
                                @else
                                    <span class="size-8 rounded flex items-center justify-center font-black text-[10px] shrink-0 ri-badge ri-badge-accent">
                                        {{ $sug['siglas_subsistema'] ?? 'EMS' }}
                                    </span>
                                @endif
                                <span class="min-w-0">
                                    <span class="font-extrabold block truncate ri-text group-hover:text-[var(--ri-accent)]">
                                        {{ $sug['nombre_plantel'] }}
                                    </span>
                                    <span class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[11px] ri-text-muted">
                                        <span class="font-semibold ri-text-secondary">{{ $sug['municipio'] }}, {{ $sug['estado'] }}</span>
                                        <span aria-hidden="true">•</span>
                                        <span class="font-bold ri-text-accent">{{ $sug['siglas_subsistema'] }}</span>
                                        <span aria-hidden="true">•</span>
                                        <span class="ri-badge {{ ($sug['tipo_sostenimiento'] ?? 'PUBLICO') === 'PRIVADO' ? 'ri-badge-gold' : 'ri-badge-primary' }}">
                                            {{ $sug['tipo_sostenimiento'] ?? 'PUBLICO' }}
                                        </span>
                                    </span>
                                </span>
                            </span>
                            <span class="font-mono font-bold px-2 py-1 rounded-md text-[11px] shrink-0 ri-text-secondary"
                                  style="background-color: var(--ri-surface-subtle); border: 1px solid var(--ri-border);">
                                {{ $sug['clave_plantel'] }}
                            </span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    @else
        <!-- Ficha de Escuela Seleccionada -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 rounded-xl p-4"
             style="background-color: var(--ri-surface); border: 2px solid var(--ri-accent); box-shadow: var(--shadow-subtle);">
            <div class="flex items-center gap-3.5 min-w-0">
                @if(!empty($plantelDetalle['logo_subsistema']))
                    <img src="{{ asset($plantelDetalle['logo_subsistema']) }}" alt="Subsistema"
                         class="size-11 object-contain shrink-0 rounded-lg p-1"
                         style="background-color: var(--ri-surface); border: 1px solid var(--ri-border);">
                @else
                    <span class="size-11 rounded-lg flex items-center justify-center font-black text-xs shrink-0 ri-badge ri-badge-accent">
                        {{ $plantelDetalle['siglas_subsistema'] ?? 'EMS' }}
                    </span>
                @endif
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] uppercase tracking-wider font-extrabold block ri-text-accent">
                            Plantel Acreditado • {{ $plantelDetalle['siglas_subsistema'] ?? 'EMS' }}
                        </span>
                        <span class="ri-badge {{ ($plantelDetalle['tipo_sostenimiento'] ?? 'PUBLICO') === 'PRIVADO' ? 'ri-badge-gold' : 'ri-badge-primary' }}">
                            {{ $plantelDetalle['tipo_sostenimiento'] ?? 'PUBLICO' }}
                        </span>
                    </div>
                    <span class="text-xs sm:text-sm font-extrabold block truncate ri-text">
                        {{ $plantelDetalle['nombre_plantel'] ?? $plantelResumen }}
                    </span>
                    <span class="text-xs block ri-text-muted">
                        CCT: <strong class="font-mono ri-text-secondary">{{ $clavePlantel }}</strong> • Ubicación: {{ $plantelDetalle['municipio'] ?? '' }}, {{ $plantelDetalle['estado'] ?? '' }}
                    </span>
                </div>
            </div>
            <button type="button"
                    wire:click="{{ $wireCambiar }}"
                    class="ri-btn ri-btn-outline shrink-0">
                Cambiar Escuela
            </button>
        </div>
    @endif
</div>
