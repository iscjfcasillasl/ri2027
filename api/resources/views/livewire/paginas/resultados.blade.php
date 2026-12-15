<div class="ri-page w-full space-y-8">
    <!-- Encabezado de Página -->
    <header class="ri-page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="ri-page-kicker inline-flex items-center gap-2">
                <i class="fas fa-bullhorn"></i> Dictamen Colegiado
            </span>
            <h1 class="ri-page-title mt-1">
                Publicación de Resultados del Evento
            </h1>
            <p class="ri-page-subtitle mt-1">
                Dictamen oficial y ranking de participantes evaluados por el Comité Académico de Reto Iguana ITNN.
            </p>
        </div>

        <div>
            <a href="{{ route('cronograma') }}" wire:navigate
               class="ri-btn ri-btn-gold">
                <i class="fas fa-calendar-alt"></i>
                <span>Ver Fechas en Cronograma</span>
            </a>
        </div>
    </header>

    <!-- Si no existen resultados publicados todavía, no se muestra información -->
    @if ($totalPublicados === 0 || $resultados->isEmpty())
        <div class="ri-empty space-y-4">
            <div class="size-20 mx-auto rounded-2xl bg-[var(--ri-amber-soft)] border border-[var(--ri-oro-300)] text-[var(--ri-amber)] flex items-center justify-center text-3xl">
                <i class="fas fa-clock-rotate-left"></i>
            </div>
            <h3 class="ri-empty-title text-2xl uppercase">
                Resultados en Proceso de Dictaminación Colegiada
            </h3>
            <p class="text-sm text-slate-600 max-w-xl mx-auto leading-relaxed">
                Conforme a la convocatoria oficial de la <strong>Olimpiada del Conocimiento Reto Iguana 2027</strong>, las evaluaciones se encuentran bajo custodia del Comité Evaluador. <strong>Aún no se ha emitido la publicación oficial de resultados</strong> para esta etapa.
            </p>
            <div class="ri-card-flat p-4 max-w-md mx-auto text-xs text-slate-500">
                <i class="fas fa-shield-halved ri-text-accent mr-1.5"></i>
                <span>Garantía de Imparcialidad y Regla de Exclusión por Plantel ITNN.</span>
            </div>
        </div>
    @else
        <!-- Filtros por Eje Temático -->
        <div class="ri-tabs flex-wrap" role="tablist" aria-label="Filtro por eje temático">
            @foreach ($ejes as $eje)
                <button wire:click="cambiarEje('{{ $eje->codigo_eje }}')"
                        type="button"
                        role="tab"
                        aria-selected="{{ $filtroEje === $eje->codigo_eje ? 'true' : 'false' }}"
                        class="ri-tab {{ $filtroEje === $eje->codigo_eje ? 'is-active' : '' }}">
                    <span>{{ $eje->nombre }}</span>
                </button>
            @endforeach
        </div>

        <!-- Tabla Oficial de Resultados -->
        <div class="ri-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ri-table">
                    <thead>
                        <tr>
                            <th class="text-center">Lugar</th>
                            <th>Folio Participante</th>
                            <th>Nombre del Alumno</th>
                            <th>Plantel de Procedencia</th>
                            <th>Subsistema</th>
                            <th class="text-center">Puntaje Oficial</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($resultados as $r)
                            <tr>
                                <td class="text-center font-black text-slate-900 text-sm">
                                    #{{ $r->posicion_ranking }}
                                </td>
                                <td class="font-mono font-bold ri-text-accent">
                                    {{ $r->folio_participante }}
                                </td>
                                <td class="font-bold text-slate-900">
                                    {{ $r->nombre_alumno }}
                                </td>
                                <td class="text-slate-600">
                                    {{ $r->nombre_plantel }}
                                </td>
                                <td class="font-semibold text-slate-700">
                                    {{ $r->subsistema_siglas }}
                                </td>
                                <td class="text-center">
                                    <span class="ri-badge ri-badge-accent">
                                        {{ number_format((float) $r->calificacion_obtenida, 2) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
