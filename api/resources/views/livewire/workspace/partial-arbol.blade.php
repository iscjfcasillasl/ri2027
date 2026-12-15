@php
    $colores = [
        'modificado' => 'text-amber-300',
        'nuevo' => 'text-emerald-300',
        'eliminado' => 'text-rose-300',
        'igual' => 'text-[var(--ri-marino-400)]',
        'sin-instantanea' => 'text-[var(--ri-marino-400)]',
    ];
    $estado = $nodo['estado'] ?? 'igual';
    $nivel = $nivel ?? 0;
@endphp

<ul class="{{ $nivel === 0 ? 'space-y-0.5' : 'ml-3 space-y-0.5 border-l border-[var(--ri-marino-700)] pl-1' }}">
    @foreach($nodos as $nodo)
        <li wire:key="arbol-{{ md5($nodo['ruta']) }}">
            @if($nodo['tipo'] === 'directorio')
                <button type="button" wire:click="alternar(@js($nodo['ruta']))"
                        class="flex w-full items-center gap-1.5 rounded-md px-1.5 py-1 text-left text-xs font-semibold text-[var(--ri-marino-100)] transition hover:bg-white/5">
                    <svg class="h-3 w-3 shrink-0 text-[var(--ri-marino-400)] transition-transform {{ $nodo['abierto'] ? 'rotate-90' : '' }}"
                         fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                    </svg>
                    <svg class="h-3.5 w-3.5 shrink-0 text-[var(--ri-accent-hover)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                    </svg>
                    <span class="truncate">{{ $nodo['nombre'] }}</span>
                    @if($estado !== 'igual' && $estado !== 'sin-instantanea')
                        <span class="ml-auto shrink-0 font-mono text-[9px] font-bold {{ $colores[$estado] ?? '' }}">{{ strtoupper(substr($estado, 0, 1)) }}</span>
                    @endif
                </button>

                @if($nodo['abierto'])
                    @if($nodo['hijos'] !== [])
                        @include('livewire.workspace.partial-arbol', ['nodos' => $nodo['hijos'], 'nivel' => $nivel + 1])
                    @else
                        <p class="pl-7 py-0.5 text-[10px] italic text-[var(--ri-marino-400)]">Carpeta vacía</p>
                    @endif
                @endif
            @else
                <button type="button" wire:click="seleccionar(@js($nodo['ruta']))"
                        class="flex w-full items-center gap-1.5 rounded-md px-1.5 py-1 text-left font-mono text-xs transition {{ $seleccion === $nodo['ruta'] ? 'bg-[var(--ri-accent)]/20 text-white' : 'text-[var(--ri-marino-100)] hover:bg-white/5' }}">
                    <svg class="h-3 w-3 shrink-0 text-[var(--ri-marino-400)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25M9.75 15h4.5m-4.5 3h4.5M8.25 3.75H5.625A2.625 2.625 0 003 6.375v11.25A2.625 2.625 0 005.625 20.25h12.75A2.625 2.625 0 0021 17.625V8.625A2.625 2.625 0 0018.375 6h-2.25" />
                    </svg>
                    <span class="truncate">{{ $nodo['nombre'] }}</span>
                    @if($estado !== 'igual' && $estado !== 'sin-instantanea')
                        <span class="ml-auto shrink-0 font-mono text-[9px] font-bold {{ $colores[$estado] ?? '' }}">{{ strtoupper(substr($estado, 0, 1)) }}</span>
                    @endif
                </button>
            @endif
        </li>
    @endforeach
</ul>
