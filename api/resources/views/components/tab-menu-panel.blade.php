{{-- Componente: Stepper/Pestañas del asistente institucional · PLA-041
     Superficies y acentos desde tokens --ri-*; conserva clases hook y lógica Livewire. --}}
@props([
    'pasos' => [],
    'pasoActual' => 1,
    'wireClick' => 'irAlPaso',
    'id' => 'tab-menu-panel-' . uniqid(),
])

<div id="{{ $id }}" class="tab-menu-panel ri-card overflow-hidden transition-all duration-200">
    <!-- Stepper / Encabezado de Pestañas Estandarizado -->
    <div class="px-4 sm:px-6 py-4" style="background-color: var(--ri-surface-muted); border-bottom: 1px solid var(--ri-border);">
        <div class="grid grid-cols-{{ count($pasos) > 0 ? count($pasos) : 3 }} gap-2 sm:gap-4">
            @foreach($pasos as $idx => $paso)
                @php
                    $numPaso = $paso['numero'] ?? ($idx + 1);
                    $esActivo = ((int) $pasoActual === (int) $numPaso);
                    $esCompletado = ((int) $pasoActual > (int) $numPaso);

                    $estiloIndicador = match (true) {
                        $esActivo => 'background-color: var(--ri-primary); color: var(--ri-text-inverse); box-shadow: var(--ri-focus-ring);',
                        $esCompletado => 'background-color: var(--ri-accent); color: var(--ri-text-inverse);',
                        default => 'background-color: var(--ri-surface-subtle); color: var(--ri-text-soft);',
                    };
                @endphp
                <button type="button"
                        @if($wireClick) wire:click="{{ $wireClick }}({{ $numPaso }})" @endif
                        @if(isset($paso['action'])) onclick="{{ $paso['action'] }}" @endif
                        class="tab-btn-item flex items-center gap-3 text-left focus:outline-none transition group {{ $esActivo ? 'opacity-100' : ($esCompletado ? 'opacity-90 hover:opacity-100' : 'opacity-60 hover:opacity-80') }}"
                        data-step="{{ $numPaso }}"
                        aria-current="{{ $esActivo ? 'step' : 'false' }}">

                    <!-- Indicador / Badge Numérico -->
                    <span class="size-9 sm:size-10 rounded-xl shrink-0 flex items-center justify-center font-bold text-sm transition-all duration-200"
                          style="{{ $estiloIndicador }}">
                        @if($esCompletado)
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        @else
                            {{ $numPaso }}
                        @endif
                    </span>

                    <!-- Etiquetas Descriptivas -->
                    <span class="hidden sm:block overflow-hidden">
                        <span class="text-[10px] uppercase tracking-wider font-extrabold block truncate ri-text-soft">
                            {{ $paso['etiqueta'] ?? ('Paso ' . $numPaso) }}
                        </span>
                        <span class="text-xs sm:text-sm font-bold block truncate ri-text">
                            {{ $paso['titulo'] ?? '' }}
                        </span>
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- Contenido del Panel -->
    <div class="tab-panel-body p-6 sm:p-8 lg:p-10">
        {{ $slot }}
    </div>
</div>
