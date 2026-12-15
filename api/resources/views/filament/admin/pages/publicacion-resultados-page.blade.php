<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Banner de Cabecera Oficial (clase del tema, sin gradientes inline) -->
        <div class="ri-page-header">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="ri-badge ri-badge-gold mb-2">
                        Comité Evaluador Institucional ITNN
                    </span>
                    <h2 class="ri-page-title tracking-tight">
                        Publicación Oficial y Colegiada de Resultados por Eje Temático
                    </h2>
                    <p class="ri-page-subtitle mt-1 max-w-2xl">
                        Conforme a la convocatoria oficial de Reto Iguana, las calificaciones de los participantes se mantienen en reserva hasta que el Comité Evaluador valida las justificaciones técnicas y aprueba formalmente la publicación por eje temático.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <div class="ri-page-kicker">Estado General</div>
                        <div class="ri-page-subtitle text-sm font-semibold">Auditoría en Curso</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjetas de Ejes Temáticos -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($this->estadisticasEjes as $eje)
                <div class="ri-card p-5 flex flex-col justify-between transition hover:shadow-md {{ $this->ejeSeleccionado === $eje['codigo_eje'] ? 'fi-publicacion-card-selected' : '' }}">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="ri-badge ri-badge-primary">
                                {{ $eje['codigo_eje'] }}
                            </span>
                            @if ($eje['esta_publicado'])
                                <span class="ri-badge ri-badge-accent">
                                    <span class="fi-dot-success w-1.5 h-1.5 rounded-full"></span> Publicado Oficialmente
                                </span>
                            @else
                                <span class="ri-badge ri-badge-gold">
                                    <span class="fi-dot-warning w-1.5 h-1.5 rounded-full"></span> Pendiente Publicación
                                </span>
                            @endif
                        </div>

                        <h3 class="font-bold text-gray-900 text-base leading-snug">
                            {{ $eje['nombre'] }}
                        </h3>
                        @if ($eje['descripcion'])
                            <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $eje['descripcion'] }}</p>
                        @endif

                        <!-- Estadísticas Clave -->
                        <div class="grid grid-cols-2 gap-2 mt-4 text-xs">
                            <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100">
                                <span class="text-gray-500 block">Exámenes Evaluados</span>
                                <span class="font-bold text-gray-900 text-sm">{{ $eje['total_evaluados'] }} / {{ $eje['total_examenes'] }}</span>
                            </div>
                            <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100">
                                <span class="text-gray-500 block">Verificados Comité</span>
                                <span class="font-bold ri-text-accent text-sm">{{ $eje['total_verificados'] }}</span>
                            </div>
                            <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100">
                                <span class="text-gray-500 block">Promedio Calificación</span>
                                <span class="font-bold text-gray-900 text-sm">{{ $eje['promedio'] }}</span>
                            </div>
                            <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100">
                                <span class="text-gray-500 block">Puntaje Máximo</span>
                                <span class="font-bold ri-text-accent text-sm">{{ $eje['maximo'] }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de Acción Colegiada -->
                    <div class="mt-5 pt-4 border-t border-gray-100 space-y-2">
                        <div class="flex items-center gap-2">
                            <button
                                wire:click="seleccionarEje('{{ $eje['codigo_eje'] }}')"
                                type="button"
                                class="flex-1 ri-btn {{ $this->ejeSeleccionado === $eje['codigo_eje'] ? 'ri-btn-primary' : 'ri-btn-outline' }}">
                                Inspeccionar Alumnos
                            </button>

                            @if (!$eje['esta_publicado'])
                                <button
                                    wire:click="publicarResultadosEje('{{ $eje['codigo_eje'] }}')"
                                    wire:confirm="¿Confirma la publicación oficial de resultados para el eje {{ $eje['nombre'] }}? A partir de este momento los alumnos podrán consultar sus calificaciones en su portal."
                                    type="button"
                                    class="ri-btn ri-btn-primary shadow-sm flex items-center gap-1">
                                    <x-filament::icon icon="heroicon-m-megaphone" class="w-4 h-4" />
                                    Publicar
                                </button>
                            @else
                                <button
                                    wire:click="ocultarResultadosEje('{{ $eje['codigo_eje'] }}')"
                                    wire:confirm="¿Desea suspender temporalmente la publicación de resultados de este eje?"
                                    type="button"
                                    class="ri-btn ri-btn-danger">
                                    Ocultar
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Tabla Detallada del Eje Seleccionado -->
        @php
            $ejeAct = $this->ejeActual;
        @endphp

        @if (!$ejeAct || !$ejeAct['esta_publicado'])
            <!-- Estado de Reserva Institucional: Si no existe publicación todavía no se muestra información -->
            <div class="bg-white rounded-xl shadow-xs border border-dashed border-slate-300 p-8 sm:p-12 text-center">
                <div class="fi-publicacion-reserva-icon w-16 h-16 mx-auto mb-4 rounded-2xl border flex items-center justify-center text-2xl">
                    <x-filament::icon icon="heroicon-o-lock-closed" class="w-8 h-8" />
                </div>
                <h3 class="font-bold text-slate-900 text-lg">Resultados Oficiales en Reserva Institucional</h3>
                <p class="text-xs text-slate-500 max-w-lg mx-auto mt-2 leading-relaxed">
                    Conforme a la convocatoria oficial de Reto Iguana, las calificaciones de este eje temático permanecen bajo estricta reserva. <strong>No se muestra información de participantes ni puntuaciones</strong> hasta que el Comité Evaluador apruebe formalmente la publicación colegiada mediante la vista y procedimiento institucional.
                </p>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <button
                        wire:click="publicarResultadosEje('{{ $this->ejeSeleccionado }}')"
                        wire:confirm="¿Aprobar colegiadamente y publicar los resultados oficiales del eje {{ $this->ejeSeleccionado }}? A partir de este momento se generará la tabla oficial de posiciones."
                        type="button"
                        class="ri-btn ri-btn-primary shadow-xs">
                        <x-filament::icon icon="heroicon-m-megaphone" class="w-4 h-4" />
                        <span>Aprobar y Publicar Resultados del Eje</span>
                    </button>
                </div>
            </div>
        @else
            <!-- Tabla Oficial de Resultados Publicados -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-5 border-b border-gray-200 bg-gray-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="ri-badge ri-badge-accent mb-1">
                            <span class="fi-dot-success w-1.5 h-1.5 rounded-full"></span> Publicación Dictaminada y Oficial
                        </div>
                        <h3 class="font-bold text-gray-900 text-base">
                            Ranking Oficial de Resultados — Eje: {{ $this->ejeSeleccionado }}
                        </h3>
                        <p class="text-xs text-gray-500">
                            Resultados verificados colegiadamente y validados por el Comité Evaluador.
                        </p>
                    </div>
                    <div>
                        <button
                            wire:click="ocultarResultadosEje('{{ $this->ejeSeleccionado }}')"
                            wire:confirm="¿Suspender temporalmente la publicación de resultados de este eje?"
                            type="button"
                            class="ri-btn ri-btn-danger">
                            <x-filament::icon icon="heroicon-m-eye-slash" class="w-4 h-4" />
                            <span>Suspender Publicación</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="ri-table w-full text-left text-xs">
                        <thead class="text-[11px] uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-center">Lugar</th>
                                <th class="px-4 py-3">Folio Participante</th>
                                <th class="px-4 py-3">Folio Examen</th>
                                <th class="px-4 py-3">Nombre del Alumno</th>
                                <th class="px-4 py-3">Plantel EMS</th>
                                <th class="px-4 py-3">Subsistema</th>
                                <th class="px-4 py-3 text-center">Puntaje Oficial</th>
                                <th class="px-4 py-3 text-center">Dictamen</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->participantesEje as $p)
                                <tr class="fi-publicacion-row transition">
                                    <td class="px-4 py-3 text-center font-bold text-gray-900">
                                        #{{ $p['posicion'] }}
                                    </td>
                                    <td class="px-4 py-3 font-mono font-semibold ri-text-accent">
                                        {{ $p['folio_participante'] }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-gray-500">
                                        {{ $p['folio_examen'] }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        {{ $p['nombre'] }}
                                        <div class="text-[10px] text-gray-400 font-mono">{{ $p['curp'] }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $p['plantel'] }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 font-semibold">
                                        {{ $p['subsistema'] }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="ri-badge {{ (float) $p['calificacion'] >= 70 ? 'ri-badge-accent' : 'ri-badge-gold' }}">
                                            {{ $p['calificacion'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="ri-badge ri-badge-accent">
                                            Publicado
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-400">
                                        No se encontraron exámenes aprobados en el procedimiento de resultados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
