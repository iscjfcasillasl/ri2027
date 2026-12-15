@props(['gridId' => 'grid', 'etiqueta' => 'registros', 'defaultPerPage' => 10, 'selectId' => null])
@php
    $idBase = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($gridId ?? 'grid'));
    $porPaginaDef = (int) ($defaultPerPage ?? 10);
    if (!in_array($porPaginaDef, [10, 20, 30], true)) {
        $porPaginaDef = 10;
    }
    $selectIdFinal = !empty($selectId) ? (string) $selectId : ($idBase . 'PerPage');
@endphp
<div id="{{ $idBase }}Footer"
     data-ri-grid-footer="{{ $idBase }}"
     class="ri-datagrid-footer mt-3 px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700/70 bg-slate-50/70 dark:bg-slate-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
    <div class="flex items-center gap-2 text-slate-600 dark:text-slate-300 font-semibold">
        <span>Mostrando</span>
        <span id="{{ $idBase }}Rango" class="font-extrabold text-slate-900 dark:text-white">0–0</span>
        <span>de</span>
        <span id="{{ $idBase }}Total" class="font-extrabold text-slate-900 dark:text-white">0</span>
        <span>{{ $etiqueta ?? 'registros' }}</span>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <label class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300 font-semibold">
            <span>Filas:</span>
            <select id="{{ $selectIdFinal }}"
                    data-ri-grid-perpage="{{ $idBase }}"
                    class="ri-select-per-page ri-input py-1 px-2 text-xs font-bold bg-white dark:bg-slate-800 rounded-lg border border-slate-300 dark:border-slate-600">
                @foreach([10, 20, 30] as $opt)
                    <option value="{{ $opt }}" {{ $porPaginaDef === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                @endforeach
            </select>
        </label>

        <div class="inline-flex items-center gap-1">
            <button type="button" id="{{ $idBase }}Prev" data-ri-grid-prev="{{ $idBase }}"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold hover:bg-slate-100 dark:hover:bg-slate-700 disabled:opacity-40 cursor-pointer"
                    disabled>
                ← Anterior
            </button>
            <span id="{{ $idBase }}Pagina" class="px-2.5 py-1 font-bold text-slate-700 dark:text-slate-200">
                Pág. 1 de 1
            </span>
            <button type="button" id="{{ $idBase }}Next" data-ri-grid-next="{{ $idBase }}"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold hover:bg-slate-100 dark:hover:bg-slate-700 disabled:opacity-40 cursor-pointer"
                    disabled>
                Siguiente →
            </button>
        </div>
    </div>
</div>
