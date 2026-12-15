<div class="ri-page w-full space-y-8">
    @php
        $anioConv = $convocatoria?->anio ?? date('Y');
        $periodoLabel = $convocatoria?->periodo ?: ("Edición {$anioConv}");
        $listaCronograma = collect($cronograma ?? ($convocatoria?->cronograma ?? []))->sortBy('orden');
        $listaFases = collect($fases ?? [])->sortBy('numero_fase');
        $correoContacto = $convocatoria?->correo_contacto ?? ($perfilInstitucional?->correo_institucional ?? 'retoiguana@nortenayarit.tecnm.mx');
    @endphp

    <!-- Encabezado de Página -->
    <header class="ri-page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 flex-1">
            <span class="ri-page-kicker inline-flex items-center gap-2">
                <i class="fas fa-calendar-days"></i> Calendario Oficial del Proceso · {{ $convocatoria?->codigo_convocatoria ?? 'Vigente' }}
            </span>
            <h1 class="ri-page-title mt-1">
                Cronograma de Actividades ({{ $periodoLabel }})
            </h1>
            <p class="ri-page-subtitle mt-1">
                Fechas clave de registro, carga de reactivos, prácticas preparatorias, eliminatorias locales y la gran final presencial.
            </p>
        </div>

        <div class="shrink-0">
            <a href="{{ route('login') }}"
               class="ri-btn ri-btn-gold">
                <i class="fas fa-school"></i>
                <span>Registro Vía Plantel EMS</span>
            </a>
        </div>
    </header>

    <!-- Tabla Adaptativa del Cronograma Oficial -->
    <div class="ri-card w-full overflow-x-auto">
        <table class="ri-table min-w-full">
            <thead>
                <tr>
                    <th scope="col">Fecha / Periodo</th>
                    <th scope="col">Actividad Programada</th>
                    <th scope="col">Sede / Canal</th>
                    <th scope="col" class="text-center">Estado</th>
                </tr>
            </thead>
            <tbody>
                @if($listaCronograma->isNotEmpty())
                    @foreach($listaCronograma as $h)
                        @php
                            $ahora = now();
                            $inicio = $h->fecha_inicio ? \Carbon\Carbon::parse($h->fecha_inicio) : null;
                            $fin = $h->fecha_fin ? \Carbon\Carbon::parse($h->fecha_fin)->endOfDay() : null;
                        @endphp
                        <tr>
                            <td class="font-mono font-bold ri-text-accent whitespace-nowrap">
                                {{ $h->fecha_texto ?: ($inicio ? $inicio->format('d/m/Y') : 'Por definir') }}
                            </td>
                            <td>
                                <span class="font-bold text-slate-900 block">{{ $h->actividad }}</span>
                                <span class="text-xs text-slate-500">Hito oficial #{{ $h->orden }} de la convocatoria vigente</span>
                            </td>
                            <td class="text-slate-700 font-semibold whitespace-nowrap">
                                <i class="fas fa-location-dot ri-text-accent mr-1.5"></i> {{ $h->sede_canal }}
                            </td>
                            <td class="text-center">
                                @if($inicio && $fin && $ahora->between($inicio, $fin))
                                    <span class="ri-badge ri-badge-gold">En Curso</span>
                                @elseif($inicio && $ahora->lt($inicio))
                                    <span class="ri-badge ri-badge-muted">Programado</span>
                                @elseif($fin && $ahora->gt($fin))
                                    <span class="ri-badge ri-badge-primary">Concluido</span>
                                @else
                                    <span class="ri-badge ri-badge-gold">Oficial</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @elseif(isset($hitos) && $hitos->isNotEmpty())
                    @foreach($hitos as $h)
                        @php
                            $ahora = now();
                            $inicio = $h->fecha_inicio ? \Carbon\Carbon::parse($h->fecha_inicio) : null;
                            $fin = $h->fecha_fin ? \Carbon\Carbon::parse($h->fecha_fin)->endOfDay() : null;
                        @endphp
                        <tr>
                            <td class="font-mono font-bold ri-text-accent whitespace-nowrap">
                                {{ $inicio ? $inicio->format('d/m/Y') : 'Por definir' }} — {{ $fin ? $fin->format('d/m/Y') : 'Por definir' }}
                            </td>
                            <td>
                                <span class="font-bold text-slate-900 block">{{ $h->titulo }}</span>
                                <span class="text-xs text-slate-500">{{ $h->descripcion }}</span>
                            </td>
                            <td class="text-slate-700 font-semibold whitespace-nowrap">
                                <i class="fas fa-location-dot ri-text-accent mr-1.5"></i> {{ $convocatoria?->sede_campus ?? 'Sede Oficial ITNN' }}
                            </td>
                            <td class="text-center">
                                @if($inicio && $fin && $ahora->between($inicio, $fin))
                                    <span class="ri-badge ri-badge-gold">En Curso</span>
                                @elseif($inicio && $ahora->lt($inicio))
                                    <span class="ri-badge ri-badge-muted">Programado</span>
                                @elseif($fin && $ahora->gt($fin))
                                    <span class="ri-badge ri-badge-primary">Concluido</span>
                                @else
                                    <span class="ri-badge ri-badge-gold">Oficial</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="4" class="text-center py-6 text-slate-500">
                            No hay actividades registradas en el cronograma oficial de la convocatoria activa.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    @if($listaFases->isNotEmpty())
        <section class="ri-card p-5 space-y-3">
            <h2 class="ri-section-title text-sm uppercase flex items-center gap-2">
                <i class="fas fa-layer-group ri-text-accent"></i>
                <span>Fases Activas y Reglas de Aplicación ({{ $convocatoria?->codigo_convocatoria ?? 'Vigente' }})</span>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach($listaFases as $f)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">{{ $f->nombre }}</span>
                            <span class="ri-badge {{ !empty($f->activa_efectiva) ? 'ri-badge-gold' : 'ri-badge-muted' }}">
                                {{ !empty($f->activa_efectiva) ? 'Activa' : 'Programada' }}
                            </span>
                        </div>
                        <p class="text-slate-600 leading-snug">{{ $f->descripcion }}</p>
                        @if(!empty($f->regla_clave))
                            <p class="text-[11px] text-teal-800 font-semibold">{{ $f->regla_clave }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Cláusula de Casos No Previstos y Nota Informativa -->
    <div class="space-y-3">
        @if(!empty($casosNoPrevistos?->contenido_texto))
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs leading-relaxed">
                <strong class="uppercase tracking-wider block mb-1">
                    <i class="fas fa-gavel mr-1"></i> {{ $casosNoPrevistos->titulo_seccion ?? 'Casos No Previstos' }}
                </strong>
                <span>{{ $casosNoPrevistos->contenido_texto }}</span>
            </div>
        @endif

        <div class="ri-alert ri-alert-info">
            <i class="fas fa-circle-info mt-0.5"></i>
            <p class="text-xs leading-relaxed">
                <strong>Importante:</strong> Los horarios específicos de aplicación por eje se notificarán a través del correo institucional registrado en la inscripción de tu plantel. Para cualquier aclaración, contacta al Comité Organizador en <a href="mailto:{{ $correoContacto }}" class="font-bold underline">{{ $correoContacto }}</a>.
            </p>
        </div>
    </div>
</div>
