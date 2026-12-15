{{-- Componente Oficial Predeterminado: Búsqueda Unificada SEPOMEX en un Solo Input (PLA-148 / PLA-149)
     Uso obligatorio en toda entidad con campos `codigo_postal` e `id_asentamiento`.
     Soporta búsqueda por C.P. (5 dígitos) o formato "Localidad, Municipio, Estado" en un único campo limpio sin paneles anidados.
     Controlador JS desacoplado CSP-safe: public/js/core/sepomex-unificado.js --}}
@props([
    'prefix' => 'domicilio',
    'cpId' => null,
    'cpName' => 'codigo_postal',
    'cpValue' => '',
    'asentamientoId' => null,
    'asentamientoName' => 'id_asentamiento',
    'asentamientoValue' => '',
    'resumen' => '',
    'titulo' => 'Localización de domicilio',
    'requerido' => false,
    'syncColonia' => null,
    'syncMunicipio' => null,
    'syncEstado' => null,
    'syncResumen' => null,
])

@php
    $idCp = $cpId ?: ($prefix . '_codigo_postal');
    $idAsent = $asentamientoId ?: ($prefix . '_id_asentamiento');
    $tieneResuelto = trim((string) $asentamientoValue) !== '' && trim((string) $cpValue) !== '';
    $resumenTexto = trim((string) $resumen) !== ''
        ? mb_strtoupper(trim((string) $resumen), 'UTF-8')
        : ($tieneResuelto ? 'UBICACIÓN REGISTRADA · CP ' . trim((string) $cpValue) : '—');
@endphp

<div class="space-y-2.5"
     data-ri-sepomex-root="1"
     data-sepomex-prefix="{{ $prefix }}"
     data-sepomex-cp-id="{{ $idCp }}"
     data-sepomex-asent-id="{{ $idAsent }}"
     @if($syncColonia) data-sepomex-sync-colonia="{{ $syncColonia }}" @endif
     @if($syncMunicipio) data-sepomex-sync-municipio="{{ $syncMunicipio }}" @endif
     @if($syncEstado) data-sepomex-sync-estado="{{ $syncEstado }}" @endif
     @if($syncResumen) data-sepomex-sync-resumen="{{ $syncResumen }}" @endif>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <label for="{{ $prefix }}_sepomex_query" class="ri-label mb-0 inline-flex items-center gap-1.5 text-teal-700 dark:text-teal-400">
                <i class="fas fa-location-dot"></i>
                <span>{{ $titulo }}</span>
                @if($requerido)
                    <span class="text-rose-600">*</span>
                @endif
            </label>
            <p class="ri-help">Busca por código postal o escribe <strong>Localidad, Municipio, Estado</strong> separados por coma.</p>
        </div>
        <span class="ri-badge ri-badge-primary shrink-0 self-start sm:self-auto">
            <i class="fas fa-location-crosshairs mr-1"></i> Búsqueda Unificada SEPOMEX
        </span>
    </div>

    {{-- Tarjeta de Ubicación Seleccionada --}}
    <div data-sepomex-resumen-wrap class="{{ $tieneResuelto ? '' : 'hidden' }}">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 rounded-xl p-3 bg-white dark:bg-slate-900 border-2 border-blue-500 dark:border-teal-500 shadow-2xs">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="text-[10px] uppercase tracking-wider font-black block text-blue-700 dark:text-teal-400">
                        Ubicación seleccionada (Registro: <span data-sepomex-resumen-id>{{ $asentamientoValue ?: '—' }}</span>)
                    </span>
                    <div data-sepomex-resumen-texto class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white leading-tight">
                        {{ $resumenTexto }}
                    </div>
                </div>
            </div>
            <button type="button"
                    data-sepomex-btn-cambiar
                    class="ri-btn ri-btn-outline shrink-0 text-xs cursor-pointer">
                <i class="fas fa-arrows-rotate"></i>
                <span>Cambiar localidad / C.P.</span>
            </button>
        </div>
    </div>

    {{-- Buscador de un Solo Campo --}}
    <div data-sepomex-buscador class="{{ $tieneResuelto ? 'hidden ' : '' }}space-y-2">
        <div class="flex flex-col sm:flex-row items-stretch gap-2">
            <div class="relative flex-1 min-w-0">
                <input type="text"
                       id="{{ $prefix }}_sepomex_query"
                       data-sepomex-query
                       autocomplete="off"
                       role="combobox"
                       aria-autocomplete="list"
                       aria-expanded="false"
                       placeholder="EJ. 63600 O LOCALIDAD, MUNICIPIO, ESTADO (EJ. CENTRO, TEPIC, NAYARIT)"
                       class="ri-input uppercase pr-9 text-xs" />
                <span class="absolute right-3.5 top-2.5 text-slate-400 pointer-events-none" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </span>
            </div>
            <button type="button" data-sepomex-btn-buscar class="ri-btn ri-btn-secondary shrink-0 text-xs cursor-pointer">
                <i class="fas fa-magnifying-glass"></i>
                <span>Buscar</span>
            </button>
        </div>

        <div data-sepomex-resultados
             class="ri-sepomex-results hidden"
             role="listbox"
             aria-label="Asentamientos encontrados"></div>

        <span data-sepomex-estado-msg class="block text-[11px] text-slate-500 dark:text-slate-400">
            Ingresa un C.P. de 5 dígitos o escribe Localidad, Municipio, Estado separados por coma.
        </span>
    </div>

    {{-- Campos reales enlazados al formulario (compatibles 100 % con los controladores existentes) --}}
    <input type="hidden" id="{{ $idAsent }}" name="{{ $asentamientoName }}" value="{{ $asentamientoValue }}" data-sepomex-hidden-asent />
    <input type="hidden" id="{{ $idCp }}" name="{{ $cpName }}" value="{{ $cpValue }}" data-sepomex-hidden-cp />
</div>
