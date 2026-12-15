<div class="space-y-6">
    {{-- Barra de Filtros Reactivos --}}
    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200/80 dark:border-slate-700/80 p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
            {{-- Búsqueda por término --}}
            <div class="md:col-span-6 relative">
                <input 
                    type="text" 
                    wire:model.live.debounce.300ms="searchTerm" 
                    maxlength="120"
                    placeholder="Buscar por CCT, nombre de plantel o localidad..."
                    class="ri-input w-full pl-10 pr-4 py-2 rounded-lg text-sm uppercase transition"
                />
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500 dark:text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            {{-- Filtro por Subsistema --}}
            <div class="md:col-span-4">
                <select 
                    wire:model.live="subsistemaFilter"
                    class="ri-select w-full px-3 py-2 rounded-lg text-sm transition"
                >
                    <option value="">Todos los subsistemas</option>
                    @foreach($subsistemasCatalog as $sub)
                        <option value="{{ $sub->cve_subsistema ?? $sub->codigo_subsistema }}">
                            {{ $sub->siglas ?? $sub->cve_subsistema }} - {{ $sub->nombre_subsistema ?? $sub->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Checkbox Participantes --}}
            <div class="md:col-span-2 flex items-center justify-end space-x-2">
                <label class="inline-flex items-center text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                    <input 
                        type="checkbox" 
                        wire:model.live="soloParticipantes" 
                        class="rounded border-slate-300 dark:border-slate-600 text-teal-600 focus:ring-teal-500 h-4 w-4"
                    />
                    <span class="ml-2">Inscritos</span>
                </label>
            </div>
        </div>
    </div>

    {{-- Tabla de Planteles Hidratada desde ReadModels --}}
    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200/80 dark:border-slate-700/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-700 dark:text-slate-200 uppercase text-xs font-semibold tracking-wider">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left">CCT</th>
                        <th scope="col" class="px-4 py-3 text-left">Plantel</th>
                        <th scope="col" class="px-4 py-3 text-left">Subsistema</th>
                        <th scope="col" class="px-4 py-3 text-left">Ubicación</th>
                        <th scope="col" class="px-4 py-3 text-center">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @forelse($planteles as $plantel)
                        <tr wire:key="plantel-{{ $plantel->clavePlantel }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60 transition">
                            <td class="px-4 py-3 font-mono font-medium text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                {{ $plantel->clavePlantel }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900 dark:text-slate-100">{{ $plantel->nombre }}</div>
                                @if($plantel->nombreDirector)
                                    <div class="text-xs text-slate-500 dark:text-slate-400">Dir: {{ $plantel->nombreDirector }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200">
                                    {{ $plantel->siglas ?? $plantel->codigoSubsistema ?? 'EMS' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300 text-xs">
                                {{ $plantel->nombreAsentamiento ?? 'Asentamiento' }}
                                @if($plantel->codigoPostal)
                                    <span class="text-slate-500 dark:text-slate-400">· C.P. {{ $plantel->codigoPostal }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if($plantel->participaEvento)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200">
                                        Inscrito
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                        Padrón
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                                No se encontraron planteles con los criterios seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Paginación Reactiva --}}
        <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
            {{ $planteles->links() }}
        </div>
    </div>
</div>
