@php
    $colores = [
        'modificado' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
        'nuevo' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
        'eliminado' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
        'igual' => 'bg-slate-500/10 text-slate-400 border-slate-500/20',
        'sin-instantanea' => 'bg-slate-500/10 text-slate-400 border-slate-500/20',
    ];
    $siglas = ['modificado' => 'M', 'nuevo' => 'A', 'eliminado' => 'D', 'igual' => '·', 'sin-instantanea' => '·'];
    $estado = $item['estado'] ?? 'igual';
    $clase = $colores[$estado] ?? $colores['igual'];
    $sigla = $siglas[$estado] ?? '·';
@endphp

<button type="button" wire:click="seleccionar(@js($item['ruta']))"
        class="group flex w-full items-center gap-2 rounded-md px-2 py-1 text-left text-xs transition {{ $seleccion === $item['ruta'] ? 'bg-[var(--ri-accent)]/20 text-white' : 'text-[var(--ri-marino-100)] hover:bg-white/5' }}">
    <span class="inline-flex shrink-0 rounded border px-1 py-0.5 font-mono text-[9px] font-bold {{ $clase }}">{{ $sigla }}</span>
    <span class="min-w-0 flex-1 truncate font-mono">{{ $item['ruta'] }}</span>
    @if(! empty($mostrarFecha) && ! empty($item['m']))
        <span class="shrink-0 text-[9px] text-[var(--ri-marino-400)]">{{ \Illuminate\Support\Carbon::createFromTimestamp((int) $item['m'])->format('d/m H:i') }}</span>
    @endif
</button>
