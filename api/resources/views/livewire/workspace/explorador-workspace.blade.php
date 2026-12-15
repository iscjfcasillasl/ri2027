@php
    $estilosEstado = [
        'modificado' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
        'nuevo' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
        'eliminado' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
        'igual' => 'bg-slate-500/10 text-slate-400 border-slate-500/20',
        'sin-instantanea' => 'bg-slate-500/10 text-slate-400 border-slate-500/20',
    ];
    $siglasEstado = [
        'modificado' => 'M',
        'nuevo' => 'A',
        'eliminado' => 'D',
        'igual' => '·',
        'sin-instantanea' => '·',
    ];
    $formatearFecha = fn ($ts) => $ts ? \Illuminate\Support\Carbon::createFromTimestamp((int) $ts)->format('d/m/Y H:i') : '—';
    $formatearBytes = function (int $bytes): string {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return number_format($bytes / 1048576, 2) . ' MB';
    };
@endphp

<div class="min-h-screen flex flex-col">

    {{-- ============================ CABECERA ============================ --}}
    <header class="shrink-0 border-b border-[var(--ri-marino-700)] bg-[var(--ri-marino-900)] px-4 py-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[var(--ri-accent)]/20 text-[var(--ri-accent-hover)]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                    </svg>
                </div>
                <div>
                    <h1 class="font-heading text-sm font-extrabold uppercase tracking-wider text-white">Explorador del Workspace</h1>
                    <p class="text-[11px] text-[var(--ri-marino-200)]">
                        <span class="font-mono">{{ $raiz }}</span> · sólo lectura · análisis de cambios estilo VS Code
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-[var(--ri-marino-200)]">
                    Instantánea
                    <select wire:model.live="instantaneaId"
                            class="rounded-lg border border-[var(--ri-marino-600)] bg-[var(--ri-marino-950)] px-2 py-1.5 text-xs font-semibold text-white outline-none focus:border-[var(--ri-accent)]">
                        @forelse($instantaneas as $instantanea)
                            <option value="{{ $instantanea['id'] }}">{{ $instantanea['etiqueta'] }} · {{ \Illuminate\Support\Carbon::parse($instantanea['creada_en'])->format('d/m H:i') }}</option>
                        @empty
                            <option value="">Sin instantáneas</option>
                        @endforelse
                    </select>
                </label>

                <input type="text" wire:model="nuevaEtiqueta" wire:keydown.enter="crearInstantanea"
                       placeholder="Etiqueta (opcional)"
                       class="w-44 rounded-lg border border-[var(--ri-marino-600)] bg-[var(--ri-marino-950)] px-2.5 py-1.5 text-xs text-white placeholder:text-[var(--ri-marino-400)] outline-none focus:border-[var(--ri-accent)]">

                <button type="button" wire:click="crearInstantanea" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--ri-accent)] px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-white transition hover:bg-[var(--ri-accent-hover)] disabled:opacity-50">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Nueva instantánea
                </button>

                <button type="button" wire:click="refrescar"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-[var(--ri-marino-600)] px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-[var(--ri-marino-100)] transition hover:border-[var(--ri-accent)] hover:text-white">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356M3.985 14.652H8.98v4.992M4.5 9.75a7.5 7.5 0 0112.621-3.47l3.894 3.068M19.5 14.25a7.5 7.5 0 01-12.621 3.47l-3.894-3.068" />
                    </svg>
                    Refrescar
                </button>
            </div>
        </div>

        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-[11px]">
            @if($instantaneaActual)
                <span class="rounded-full border border-[var(--ri-marino-600)] px-2.5 py-1 font-semibold text-[var(--ri-marino-100)]">
                    Comparando contra <span class="text-white">{{ $instantaneaActual['etiqueta'] }}</span>
                    · {{ \Illuminate\Support\Carbon::parse($instantaneaActual['creada_en'])->format('d/m/Y H:i') }}
                    · {{ number_format((int) $instantaneaActual['archivos']) }} archivos
                </span>
            @else
                <span class="rounded-full border border-amber-500/40 bg-amber-500/10 px-2.5 py-1 font-semibold text-amber-300">
                    Sin instantáneas todavía: crea la primera para empezar a comparar cambios.
                </span>
            @endif

            <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 font-bold text-amber-300">
                M {{ $resumen['modificados'] }}
            </span>
            <span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 font-bold text-emerald-300">
                A {{ $resumen['nuevos'] }}
            </span>
            <span class="rounded-full border border-rose-500/30 bg-rose-500/10 px-2.5 py-1 font-bold text-rose-300">
                D {{ $resumen['eliminados'] }}
            </span>
            <span class="rounded-full border border-[var(--ri-marino-600)] px-2.5 py-1 font-semibold text-[var(--ri-marino-200)]">
                {{ number_format($resumen['total']) }} archivos inventariados
            </span>
        </div>

        @if($mensaje !== '')
            <div class="mt-2 rounded-lg border px-3 py-2 text-xs {{ $tipoMensaje === 'error' ? 'border-rose-500/40 bg-rose-500/10 text-rose-200' : 'border-emerald-500/40 bg-emerald-500/10 text-emerald-200' }}">
                {{ $mensaje }}
            </div>
        @endif
    </header>

    {{-- ============================ CUERPO ============================ --}}
    <div class="flex min-h-0 flex-1 flex-col lg:flex-row">

        {{-- ------------------------ PANEL IZQUIERDO ------------------------ --}}
        <aside class="flex min-h-0 w-full shrink-0 flex-col border-b border-[var(--ri-marino-700)] bg-[var(--ri-marino-900)]/60 lg:w-[390px] lg:border-b-0 lg:border-r">
            <div class="flex items-center gap-1 border-b border-[var(--ri-marino-700)] px-2 py-2">
                @foreach(['arbol' => 'Árbol', 'cambios' => 'Cambios', 'recientes' => 'Recientes'] as $clave => $texto)
                    <button type="button" wire:click="verPanel('{{ $clave }}')"
                            class="rounded-md px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider transition {{ $panel === $clave ? 'bg-[var(--ri-accent)]/20 text-white' : 'text-[var(--ri-marino-200)] hover:text-white' }}">
                        {{ $texto }}
                        @if($clave === 'cambios' && ($resumen['modificados'] + $resumen['nuevos'] + $resumen['eliminados']) > 0)
                            <span class="ml-1 text-[var(--ri-gold)]">{{ $resumen['modificados'] + $resumen['nuevos'] + $resumen['eliminados'] }}</span>
                        @endif
                    </button>
                @endforeach
            </div>

            @if($panel === 'arbol')
                <div class="border-b border-[var(--ri-marino-700)] p-2">
                    <input type="search" wire:model.live.debounce.400ms="busqueda" placeholder="Buscar archivo por ruta…"
                           class="w-full rounded-lg border border-[var(--ri-marino-600)] bg-[var(--ri-marino-950)] px-2.5 py-1.5 text-xs text-white placeholder:text-[var(--ri-marino-400)] outline-none focus:border-[var(--ri-accent)]">
                </div>
            @endif

            <div class="min-h-[300px] flex-1 overflow-auto p-1.5">
                @if($panel === 'arbol')
                    @if($busqueda !== '')
                        <p class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-[var(--ri-marino-300)]">
                            {{ count($resultadosBusqueda) }} resultado(s) para «{{ $busqueda }}»
                        </p>
                        <ul class="space-y-0.5">
                            @foreach($resultadosBusqueda as $resultado)
                                <li wire:key="busqueda-{{ md5($resultado['ruta']) }}">
                                    @include('livewire.workspace.partial-resultado', ['item' => $resultado])
                                </li>
                            @endforeach
                        </ul>
                    @else
                        @include('livewire.workspace.partial-arbol', ['nodos' => $arbol, 'nivel' => 0])
                    @endif
                @elseif($panel === 'cambios')
                    @if($cambios === [])
                        <p class="px-2 py-4 text-center text-xs text-[var(--ri-marino-300)]">
                            Sin cambios respecto a la instantánea seleccionada.
                        </p>
                    @else
                        <ul class="space-y-0.5">
                            @foreach($cambios as $cambio)
                                <li wire:key="cambio-{{ md5($cambio['ruta']) }}">
                                    @include('livewire.workspace.partial-resultado', ['item' => $cambio])
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <p class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-[var(--ri-marino-300)]">
                        Editados en las últimas 72 horas (mtime)
                    </p>
                    <ul class="space-y-0.5">
                        @foreach($recientes as $reciente)
                            <li wire:key="reciente-{{ md5($reciente['ruta']) }}">
                                @include('livewire.workspace.partial-resultado', ['item' => $reciente, 'mostrarFecha' => true])
                            </li>
                        @endforeach
                    </ul>
                    @if($recientes === [])
                        <p class="px-2 py-4 text-center text-xs text-[var(--ri-marino-300)]">Sin archivos recientes.</p>
                    @endif
                @endif
            </div>
        </aside>

        {{-- ------------------------ PANEL DERECHO ------------------------ --}}
        <main class="flex min-h-0 min-w-0 flex-1 flex-col">
            @if($seleccion === null)
                <div class="flex flex-1 flex-col items-center justify-center gap-3 p-8 text-center">
                    <svg class="h-14 w-14 text-[var(--ri-marino-500)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" />
                    </svg>
                    <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-white">Selecciona un archivo</h2>
                    <p class="max-w-md text-xs leading-relaxed text-[var(--ri-marino-200)]">
                        Navega el árbol del proyecto, abre un archivo para ver su código y cambia a la pestaña
                        <span class="font-semibold text-white">Diff</span> para analizar sus cambios respecto a la instantánea seleccionada.
                    </p>
                    @if($instantaneaActual === null)
                        <p class="max-w-lg rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-[11px] leading-relaxed text-amber-200">
                            Aún no hay instantáneas. Crea una ahora para fijar la línea base: a partir de ese momento,
                            cada edición aparecerá como <span class="font-bold">M</span>/<span class="font-bold">A</span>/<span class="font-bold">D</span>.
                            Los archivos editados antes de esa primera captura no tienen versión anterior recuperable
                            (el proyecto no estaba bajo control de versiones).
                        </p>
                    @endif
                </div>
            @else
                <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-[var(--ri-marino-700)] bg-[var(--ri-marino-900)]/60 px-3 py-2">
                    <div class="min-w-0">
                        <p class="truncate font-mono text-xs font-semibold text-white">{{ $seleccion }}</p>
                        <p class="text-[10px] text-[var(--ri-marino-300)]">
                            @if($archivo)
                                {{ $formatearBytes((int) $archivo['bytes']) }} · {{ $formatearFecha($archivo['m']) }}
                                @if(! $archivo['existe'])
                                    · <span class="font-bold text-rose-300">eliminado en el workspace</span>
                                @endif
                            @elseif($diff)
                                +{{ $diff['agregadas'] }} / -{{ $diff['eliminadas'] }} líneas
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="verVista('codigo')"
                                class="rounded-md px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider transition {{ $vista === 'codigo' ? 'bg-[var(--ri-accent)]/20 text-white' : 'text-[var(--ri-marino-200)] hover:text-white' }}">
                            Código
                        </button>
                        <button type="button" wire:click="verVista('diff')"
                                class="rounded-md px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider transition {{ $vista === 'diff' ? 'bg-[var(--ri-accent)]/20 text-white' : 'text-[var(--ri-marino-200)] hover:text-white' }}">
                            Diff
                        </button>
                    </div>
                </div>

                <div class="min-h-[320px] flex-1 overflow-auto bg-[var(--ri-marino-950)]">
                    @if($vista === 'diff')
                        @if($diff === null)
                            <p class="p-4 text-xs text-[var(--ri-marino-300)]">Selecciona una instantánea para comparar.</p>
                        @elseif(! $diff['disponible'])
                            <div class="m-4 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-200">
                                {{ $diff['motivo'] ?: 'No hay diff de texto disponible para este archivo.' }}
                            </div>
                        @elseif($diff['lineas'] === [])
                            <div class="m-4 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-3 py-2 text-xs text-emerald-200">
                                Sin diferencias de texto respecto a la instantánea.
                            </div>
                        @else
                            @if($diff['motivo'] !== '')
                                <div class="m-2 rounded-lg border border-[var(--ri-marino-600)] bg-[var(--ri-marino-900)] px-3 py-2 text-xs text-[var(--ri-marino-100)]">
                                    {{ $diff['motivo'] }}
                                </div>
                            @endif
                            @if($diff['truncado'])
                                <div class="m-2 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-200">
                                    Archivo grande: el diff se muestra truncado para proteger el rendimiento.
                                </div>
                            @endif
                            <div class="min-w-max font-mono text-[11.5px] leading-[1.55]">
                                @foreach($diff['lineas'] as $linea)
                                    @if($linea['tipo'] === 'hunk')
                                        <div class="px-3 py-1 text-cyan-300/80">{{ $linea['texto'] }}</div>
                                    @elseif($linea['tipo'] === 'add')
                                        <div class="flex bg-emerald-500/10 text-emerald-300">
                                            <span class="w-12 shrink-0 select-none border-r border-emerald-500/20 px-2 text-right text-emerald-500/70">{{ $linea['numero_actual'] }}</span>
                                            <span class="w-4 shrink-0 select-none text-center text-emerald-400">+</span>
                                            <span class="whitespace-pre px-2">{{ $linea['texto'] }}</span>
                                        </div>
                                    @elseif($linea['tipo'] === 'del')
                                        <div class="flex bg-rose-500/10 text-rose-300">
                                            <span class="w-12 shrink-0 select-none border-r border-rose-500/20 px-2 text-right text-rose-500/70">{{ $linea['numero_anterior'] }}</span>
                                            <span class="w-4 shrink-0 select-none text-center text-rose-400">−</span>
                                            <span class="whitespace-pre px-2">{{ $linea['texto'] }}</span>
                                        </div>
                                    @else
                                        <div class="flex text-slate-300">
                                            <span class="w-12 shrink-0 select-none border-r border-[var(--ri-marino-700)] px-2 text-right text-[var(--ri-marino-400)]">{{ $linea['numero_anterior'] }}</span>
                                            <span class="w-4 shrink-0 select-none text-center text-transparent">·</span>
                                            <span class="whitespace-pre px-2">{{ $linea['texto'] }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    @else
                        @if($archivo === null)
                            <p class="p-4 text-xs text-[var(--ri-marino-300)]">No fue posible leer el archivo.</p>
                        @elseif($archivo['binario'])
                            <div class="m-4 rounded-lg border border-[var(--ri-marino-600)] bg-[var(--ri-marino-900)] px-3 py-2 text-xs text-[var(--ri-marino-100)]">
                                Archivo binario ({{ $formatearBytes((int) $archivo['bytes']) }}): no se muestra su contenido.
                            </div>
                        @elseif($archivo['contenido'] === '')
                            <div class="m-4 rounded-lg border border-[var(--ri-marino-600)] bg-[var(--ri-marino-900)] px-3 py-2 text-xs text-[var(--ri-marino-100)]">
                                Archivo vacío o sin contenido disponible para mostrar.
                            </div>
                        @else
                            <div class="min-w-max font-mono text-[11.5px] leading-[1.55] text-slate-300">
                                @foreach(preg_split("/\r\n|\n|\r/", $archivo['contenido']) ?: [] as $numero => $linea)
                                    <div class="flex hover:bg-white/5">
                                        <span class="w-12 shrink-0 select-none border-r border-[var(--ri-marino-700)] px-2 text-right text-[var(--ri-marino-400)]">{{ $numero + 1 }}</span>
                                        <span class="whitespace-pre px-2">{{ $linea }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>
            @endif
        </main>
    </div>
</div>
