{{--
    Módulo Dedicado en Ajustes: Plantillas de Publicaciones y Mensajería — Reto Iguana ITNN (PLA-158)
    Apartado exclusivo para diseñar, personalizar y aprobar las plantillas reutilizables que luego
    utilizarán los usuarios en "Publicaciones y Mensajería". Cero tecnicismos, cero desbordamientos.
--}}
@php
    $usuarioTplPub = $user ?? (auth('web')->user() ?? auth('api')->user());
    $pubCtrlTpl = app(\App\Http\Controllers\PublicacionesComboController::class);
    $ctxTplPub = $pubCtrlTpl->construirBootstrap($usuarioTplPub instanceof \App\Models\User ? $usuarioTplPub : null);
    $bootstrap = $ctxTplPub['bootstrap'] ?? [];
    $combosLista = $bootstrap['catalogos']['combos'] ?? [];
@endphp

<div class="space-y-5" id="moduloPlantillasPublicaciones">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Diseño Institucional · Identidad Visual de Comunicación</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Plantillas de Publicaciones y Mensajería</h2>
            <p class="ri-help">Define las plantillas oficiales (colores, encabezado institucional y formato de tarjeta o correo) que los usuarios utilizarán al redactar comunicados y mensajes.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-gold font-bold" id="badgeTotalCombosSpa">{{ count($combosLista) }} plantillas disponibles</span>
            <a href="#publicaciones" data-nav-modulo="publicaciones"
               class="ri-btn ri-btn-primary text-xs px-3.5 py-2 font-bold inline-flex items-center gap-1.5 cursor-pointer">
                <span class="size-4 inline-flex items-center justify-center">@include('partials.heroicons.megaphone', ['solid' => false])</span>
                <span>Ir a Publicaciones y Mensajes</span>
            </a>
        </div>
    </div>

    <div id="pubStatusBar" class="pub-status-bar is-hidden" role="status" aria-live="polite"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Formulario de Plantilla --}}
        <div class="lg:col-span-5 ri-card p-5 space-y-3.5 text-xs">
            <div class="pb-2 border-b border-[var(--ri-border-subtle)]">
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Diseñar o Actualizar Plantilla</h3>
                <p class="text-xs ri-text-soft">El encabezado oficial del Tecnológico y el pie institucional permanecen protegidos automáticamente en cada envío.</p>
            </div>
            <input type="hidden" id="comboEditId" value="">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="comboNombreInput" class="ri-label font-bold block mb-1">Nombre de la Plantilla *</label>
                    <input type="text" id="comboNombreInput" class="ri-input w-full text-xs font-bold" maxlength="140" placeholder="Ej. Aviso Oficial de Convocatoria">
                </div>
                <div>
                    <label for="comboCodigoInput" class="ri-label font-bold block mb-1">Clave Corta *</label>
                    <input type="text" id="comboCodigoInput" class="ri-input w-full text-xs font-mono uppercase font-bold" maxlength="32" placeholder="EJ. AVISO-OFICIAL">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="comboTipoSelect" class="ri-label font-bold block mb-1">Categoría *</label>
                    <select id="comboTipoSelect" class="ri-select w-full text-xs font-bold"></select>
                </div>
                <div>
                    <label for="comboEstiloMiniSelect" class="ri-label font-bold block mb-1">Estilo de Tarjeta</label>
                    <select id="comboEstiloMiniSelect" class="ri-select w-full text-xs font-bold"></select>
                </div>
                <div>
                    <label for="comboColorInput" class="ri-label font-bold block mb-1">Color de Acento</label>
                    <input type="color" id="comboColorInput" value="#0F766E" class="h-9 w-full rounded-lg border border-slate-300 cursor-pointer">
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" class="ri-btn ri-btn-outline text-xs px-3 py-2 font-bold cursor-pointer" data-pub-action="reset-combo-form">Nueva Plantilla</button>
                <button type="button" class="ri-btn ri-btn-primary text-xs px-4 py-2 font-bold cursor-pointer" data-pub-action="save-combo">Guardar Plantilla</button>
            </div>
        </div>

        {{-- Catálogo Activo --}}
        <div class="lg:col-span-7 ri-card overflow-hidden">
            <div class="p-4 border-b border-[var(--ri-border-subtle)] flex items-center justify-between gap-2">
                <h4 class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white">Plantillas Disponibles para Publicaciones y Mensajes</h4>
            </div>
            <div class="overflow-x-auto">
                <table class="ri-table text-xs w-full">
                    <thead>
                        <tr>
                            <th class="p-3 text-left">Nombre de la Plantilla</th>
                            <th class="p-3 text-left">Categoría</th>
                            <th class="p-3 text-center">Estilo</th>
                            <th class="p-3 text-center">Color</th>
                            <th class="p-3 text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody id="pubCombosTablaBody" class="divide-y divide-[var(--ri-border-subtle)]"></tbody>
                </table>
            </div>
        </div>
    </div>

    <script type="application/json" id="pubV34Bootstrap">@json($bootstrap)</script>
</div>
