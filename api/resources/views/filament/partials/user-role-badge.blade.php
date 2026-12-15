{{-- Distintivo de perfil institucional y rol activo junto al UserMenu en el Topbar --}}
@auth
<div class="hidden md:flex flex-col items-end mr-2.5 text-right leading-tight select-none">
    <span class="fi-user-badge-name text-xs font-bold tracking-tight">
        {{ auth()->user()->name }}
    </span>
    <span class="inline-flex items-center gap-1 px-2 py-0.5 mt-0.5 rounded text-[10px] font-semibold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
        <span class="fi-user-badge-dot w-1.5 h-1.5 rounded-full"></span>
        {{ auth()->user()->rol_etiqueta ?? 'Perfil Institucional' }}
    </span>
</div>
@endauth
