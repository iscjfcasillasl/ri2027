@php
    $convSoporte = \Illuminate\Support\Facades\DB::table('vw_convocatorias_catalogo')->where('activo', 1)->orderByDesc('anio')->first();
    $perfilSoporte = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_completo')->first();
    $mediosSoporte = \Illuminate\Support\Facades\DB::table('vw_plantel_medios_contacto')->get();

    $nombreEventoSoporte = trim((string) ($convSoporte?->nombre ?? 'Reto Iguana'));
    $correoSoporteCanal = trim((string) (
        $perfilSoporte?->correo_soporte
        ?: $mediosSoporte->firstWhere('codigo_tipo_contacto', 'EMAIL')?->valor
        ?: $perfilSoporte?->correo_institucional
        ?: ''
    ));
    $telSoporteObj = $mediosSoporte->firstWhere('codigo_tipo_contacto', 'WHATSAPP')
        ?? $mediosSoporte->firstWhere('codigo_tipo_contacto', 'TELEFONO');
    $telSoporteVal = trim((string) ($telSoporteObj?->valor ?? $perfilSoporte?->telefono_soporte ?? $perfilSoporte?->telefono_principal ?? ''));
    $telSoporteExt = trim((string) ($telSoporteObj?->extension ?? $perfilSoporte?->extension_telefonica ?? ''));
    $ubicacionSoporte = trim(implode(', ', array_filter([
        trim((string) ($perfilSoporte?->nombre_municipio ?? $perfilSoporte?->municipio ?? '')),
        trim((string) ($perfilSoporte?->nombre_estado ?? $perfilSoporte?->estado ?? '')),
    ])));
@endphp

<div class="space-y-4">
    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="ri-section-title text-lg sm:text-xl">Mesa de Ayuda y Soporte Técnico</h2>
            <p class="ri-help">Acompañamiento a directores, docentes asesores y sustentantes de {{ $nombreEventoSoporte }}.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="ri-badge ri-badge-accent">Atención en línea 08:00 - 18:00 hrs</span>
        </div>
    </div>

    <!-- Canales directos (100 % desde BD: vw_plantel_medios_contacto / vw_perfil_institucional_completo) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="ri-card p-4">
            <div class="flex items-center gap-2 mb-1">
                <x-ui.heroicon name="envelope" class="w-4 h-4 ri-text-accent" />
                <h3 class="ri-section-title text-sm">Correo Institucional</h3>
            </div>
            <p class="ri-help">Incidencias de folios, acreditación de planteles y aclaraciones de dictamen.</p>
            @if($correoSoporteCanal !== '')
                <a href="mailto:{{ $correoSoporteCanal }}" class="mt-2 inline-block text-xs font-mono font-bold ri-text-accent break-all">
                    {{ $correoSoporteCanal }}
                </a>
            @endif
        </div>
        <div class="ri-card p-4">
            <div class="flex items-center gap-2 mb-1">
                <x-ui.heroicon name="phone" class="w-4 h-4 ri-text-accent" />
                <h3 class="ri-section-title text-sm">Asistencia Rápida</h3>
            </div>
            <p class="ri-help">Soporte directo el día de la aplicación del examen.</p>
            @if($telSoporteVal !== '')
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telSoporteVal) }}" class="mt-2 inline-block text-xs font-mono font-bold ri-text-accent">
                    Tel: {{ $telSoporteVal }}@if($telSoporteExt !== '') Ext. {{ $telSoporteExt }}@endif
                </a>
            @endif
        </div>
        <div class="ri-card p-4">
            <div class="flex items-center gap-2 mb-1">
                <x-ui.heroicon name="map-pin" class="w-4 h-4 ri-text-gold" />
                <h3 class="ri-section-title text-sm">Atención Presencial</h3>
            </div>
            <p class="ri-help">{{ $perfilSoporte?->nombre_oficial ?? 'Sede Institucional' }}.</p>
            @if($ubicacionSoporte !== '')
                <span class="mt-2 inline-block text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $ubicacionSoporte }}</span>
            @endif
        </div>
    </div>

    <!-- FAQ compacto -->
    <div class="ri-card">
        <div class="ri-card-header flex items-center gap-2">
            <i class="fas fa-question-circle ri-text-accent"></i> Preguntas Frecuentes (FAQ)
        </div>
        <div class="p-4 space-y-2 text-xs sm:text-sm">
            <details class="ri-card-flat p-3 bg-slate-50 group">
                <summary class="font-bold text-slate-800 cursor-pointer list-none flex items-center justify-between gap-2">
                    <span>¿Qué pasa si se interrumpe mi conexión durante el examen?</span>
                    <i class="fas fa-chevron-down text-slate-400 group-open:rotate-180 transition-transform"></i>
                </summary>
                <p class="text-slate-600 mt-2 leading-relaxed">
                    Tus respuestas se guardan automáticamente. Puedes reingresar dentro del tiempo límite y tu progreso se restaura íntegro.
                </p>
            </details>
            <details class="ri-card-flat p-3 bg-slate-50 group">
                <summary class="font-bold text-slate-800 cursor-pointer list-none flex items-center justify-between gap-2">
                    <span>¿Cómo se valida la exclusión de reactivos por plantel?</span>
                    <i class="fas fa-chevron-down text-slate-400 group-open:rotate-180 transition-transform"></i>
                </summary>
                <p class="text-slate-600 mt-2 leading-relaxed">
                    Cada reactivo registra la CCT del docente autor; al ensamblar tu examen se descarta cualquier pregunta de tu misma escuela.
                </p>
            </details>
            <details class="ri-card-flat p-3 bg-slate-50 group">
                <summary class="font-bold text-slate-800 cursor-pointer list-none flex items-center justify-between gap-2">
                    <span>¿Dónde descargo mi constancia oficial de participación?</span>
                    <i class="fas fa-chevron-down text-slate-400 group-open:rotate-180 transition-transform"></i>
                </summary>
                <p class="text-slate-600 mt-2 leading-relaxed">
                    Al concluir el dictamen de la Fase 1 se habilita en "Mis Resultados" la constancia PDF foliada con QR y sello digital oficial.
                </p>
            </details>
        </div>
    </div>
</div>
