{{--
    SPEC-027 + SPEC-034: Módulo Operativo de Publicaciones y Mensajería — Reto Iguana ITNN
    1. Publicaciones (Listado y acciones Heroicon)
    2. Editor Enriquecido tipo Word (formato de texto, colores/tamaños oficiales, imágenes alineables
       en flujo de texto, JSON estructurado `content_schema_json` y vista previa fiel al publicador)
    3. Notificaciones Directas vía Modal Institucional Acoplado con selección múltiple de planteles
       confirmados y filtro progresivo individual (Director por defecto, Docente, Alumno).
    100 % Heroicons v2.0.0, CSP-Safe y conectado a BD.
--}}
@php
    $usuarioPub = $user ?? (auth('web')->user() ?? auth('api')->user());
    $pubCtrl = app(\App\Http\Controllers\PublicacionesComboController::class);
    $ctxPub = $pubCtrl->construirBootstrap($usuarioPub instanceof \App\Models\User ? $usuarioPub : null);
    $esGestion = (bool) ($ctxPub['esGestion'] ?? false);
    $bootstrap = $ctxPub['bootstrap'] ?? [];
    $puedeCombos = (bool) ($bootstrap['usuario']['puede_gestionar_combos'] ?? false);
    $puedeAprobar = (bool) ($bootstrap['usuario']['puede_aprobar'] ?? false);
    $totalPublicaciones = count($bootstrap['publicaciones'] ?? []);
    $totalConfirmados = count($bootstrap['catalogos']['planteles_confirmados'] ?? []);
    $perfilPub = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_completo')->first();
    $institucionPub = trim((string) ($perfilPub?->nombre_oficial ?? 'Instituto Tecnológico del Norte de Nayarit'));
@endphp

<div class="space-y-5" id="moduloPublicacionesComboV34">
    {{-- Encabezado Limpio --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Comunicación Oficial y Mensajería</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Publicaciones y Notificaciones</h2>
            <p class="ri-help">Diseña publicaciones enriquecidas con formato tipo documento y envía notificaciones directas a planteles confirmados o destinatarios individuales.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary font-bold" id="badgeTotalPublicacionesSpa">{{ $totalPublicaciones }} publicaciones</span>
            @if($esGestion)
                <button type="button" class="ri-btn ri-btn-primary text-xs px-3.5 py-2 font-black inline-flex items-center gap-1.5 cursor-pointer" data-pub-action="nueva-publicacion">
                    <x-ui.heroicon name="plus" class="w-4 h-4" />
                    <span>Nueva Publicación</span>
                </button>
            @endif
            @if($puedeCombos)
                <a href="#plantillas-documentos" data-nav-modulo="plantillas-documentos" title="Diseñar plantillas y marcos en el Diseñador" aria-label="Diseñar plantillas" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    <x-ui.heroicon name="swatch" class="w-4 h-4" />
                </a>
            @endif
            <x-ui.action-icon icon="arrow-path" label="Actualizar publicaciones" data-pub-action="refresh" />
        </div>
    </div>

    <div id="pubStatusBar" class="pub-status-bar is-hidden" role="status" aria-live="polite"></div>

    <div class="bs-tabs-coupled">
        <ul class="bs-nav-tabs" role="tablist" aria-label="Secciones de Publicaciones y Mensajería">
            <li class="bs-tab-item">
                <button type="button" role="tab" aria-selected="true"
                        data-pub-tab="listado" id="tabBtnPubListado"
                        class="bs-tab bs-tab-active whitespace-nowrap cursor-pointer">
                    <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.clipboard-document-list', ['solid' => false])</span>
                    <span>{{ $esGestion ? '1. Publicaciones' : 'Avisos Oficiales' }}</span>
                </button>
            </li>
            @if($esGestion)
                <li class="bs-tab-item">
                    <button type="button" role="tab" aria-selected="false"
                            data-pub-tab="editor" id="tabBtnPubEditor"
                            class="bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.megaphone', ['solid' => false])</span>
                        <span>2. Editor de Publicación</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" role="tab" aria-selected="false"
                            data-pub-tab="directas" id="tabBtnPubDirectas"
                            class="bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.bell-alert', ['solid' => false])</span>
                        <span>3. Notificaciones Directas</span>
                    </button>
                </li>
            @endif
        </ul>

        {{-- PESTAÑA 1 (POR DEFECTO): LISTADO LIMPIO DE PUBLICACIONES --}}
        <div id="panelPub_listado" data-pub-panel="listado" role="tabpanel" aria-labelledby="tabBtnPubListado" class="bs-tab-panel-wrapper pub-panel is-active space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">
                    {{ $esGestion ? 'Mensajes y Publicaciones Registradas' : 'Avisos Dirigidos a tu Perfil' }}
                </h3>
                @if($esGestion)
                    <div class="ri-input-icon-wrap w-full sm:w-56">
                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="funnel" class="w-4 h-4" /></span>
                        <select id="pubFiltroEstadoTabla" class="ri-select ri-input-with-icon text-xs font-bold w-full">
                            <option value="">Todos los estados</option>
                            <option value="BORRADOR">Borradores</option>
                            <option value="PUBLICADA">Publicadas</option>
                            <option value="CANCELADA">Canceladas</option>
                        </select>
                    </div>
                @endif
            </div>

            <div class="ri-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="ri-table text-xs w-full">
                        <thead>
                            <tr>
                                <th class="p-3 text-left">Título y Resumen</th>
                                <th class="p-3 text-left">Categoría</th>
                                <th class="p-3 text-left">Destinatarios</th>
                                <th class="p-3 text-center">Estado</th>
                                <th class="p-3 text-center">Canales</th>
                                <th class="p-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="pubTablaBody" class="divide-y divide-[var(--ri-border-subtle)]"></tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($esGestion)
            {{-- PESTAÑA 2: EDITOR ENRIQUECIDO TIPO WORD + VISTA PREVIA FIEL --}}
            <div id="panelPub_editor" data-pub-panel="editor" role="tabpanel" aria-labelledby="tabBtnPubEditor" class="hidden bs-tab-panel-wrapper pub-panel">
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                    {{-- Columna Izquierda: Editor Documental Word JSON --}}
                    <div class="xl:col-span-7 ri-card p-5 space-y-5">
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--ri-border-subtle)]">
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white" id="pubFormModeTitle">Nueva Publicación</h3>
                                <p class="text-[11px] ri-text-soft">Editor enriquecido guardado en estructura JSON limpia para portal web y correo.</p>
                            </div>
                            <x-ui.action-icon icon="x-mark" label="Limpiar formulario" data-pub-action="reset-form" />
                        </div>

                        {{-- 1. Título y Slug --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                            <div class="md:col-span-2">
                                <label for="pubTitulo" class="ri-label font-bold block mb-1">Título de la Publicación *</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="document-text" class="w-4 h-4" /></span>
                                    <input type="text" id="pubTitulo" class="ri-input ri-input-with-icon w-full text-xs font-bold" maxlength="220" placeholder="Escribe el título del aviso, nota o comunicado">
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label for="pubSlug" class="ri-label font-bold block mb-1">Enlace Web (Slug)</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="link" class="w-4 h-4" /></span>
                                    <input type="text" id="pubSlug" class="ri-input ri-input-with-icon w-full text-xs font-mono" maxlength="140" placeholder="se-genera-automaticamente">
                                </div>
                                <p class="text-[10.5px] text-slate-500 mt-0.5">Ruta pública: <span id="pubSlugPreview" class="font-mono text-teal-700 dark:text-[#ffcd65]">/noticias/...</span></p>
                            </div>
                        </div>

                        {{-- 2. Canales y Destinatarios --}}
                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 space-y-3 text-xs">
                            <div class="flex flex-wrap items-center gap-5">
                                <span class="text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">Publicar en:</span>
                                <label class="inline-flex items-center gap-2 font-bold cursor-pointer">
                                    <input type="checkbox" id="pubMostrarLanding" checked class="rounded text-teal-700">
                                    <span>Portal Web</span>
                                </label>
                                <label class="inline-flex items-center gap-2 font-bold cursor-pointer">
                                    <input type="checkbox" id="pubEnviarCorreo" checked class="rounded text-teal-700">
                                    <span>Correo Electrónico (Usuario / Plantel)</span>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="pubTipo" class="ri-label font-bold block mb-1">Tipo *</label>
                                    <div class="ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="megaphone" class="w-4 h-4" /></span>
                                        <select id="pubTipo" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                    </div>
                                </div>
                                <div>
                                    <label for="pubAudiencia" class="ri-label font-bold block mb-1">¿Quién lo verá? *</label>
                                    <div class="ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="users" class="w-4 h-4" /></span>
                                        <select id="pubAudiencia" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                    </div>
                                </div>
                            </div>
                            <div class="hidden">
                                <select id="pubCombo"></select>
                                <select id="pubConvocatoria"></select>
                            </div>

                            {{-- Destinatarios específicos (visible solo cuando se segmenta) --}}
                            <div id="pubSeccionObjetivos" class="hidden pt-2 border-t border-slate-200 dark:border-slate-700 space-y-2">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                    <select id="pubObjetivoTipo" class="sm:col-span-3 ri-select text-xs"></select>
                                    <select id="pubObjetivoCatalogo" class="sm:col-span-4 ri-select text-xs"></select>
                                    <input type="text" id="pubObjetivoClave" class="sm:col-span-3 ri-input text-xs font-mono" placeholder="CURP o Clave">
                                    <button type="button" data-pub-action="add-objetivo" class="sm:col-span-2 ri-btn ri-btn-outline text-xs py-2 font-bold cursor-pointer">+ Agregar</button>
                                </div>
                                <div id="pubObjetivosList" class="flex flex-wrap gap-1.5"></div>
                                <input type="text" id="pubCorreosManuales" class="ri-input w-full text-xs font-mono" placeholder="Correos adicionales separados por coma (opcional)">
                            </div>
                        </div>

                        {{-- 3. Portada con Marco Oficial Automático --}}
                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/30 space-y-3 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-black text-slate-800 dark:text-slate-100">Imagen de Portada (Marco Oficial)</span>
                                <label class="inline-flex items-center gap-1.5 font-bold cursor-pointer">
                                    <input type="checkbox" id="pubAplicarMarcoOficial" checked class="rounded text-teal-700">
                                    <span>Aplicar marco oficial</span>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                <div class="sm:col-span-5 relative aspect-video rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex items-center justify-center">
                                    <img id="pubPortadaPreview" src="{{ $bootstrap['portada_default_url'] ?? '/images/logos/logo-reto-iguana.png' }}" alt="Portada" class="w-full h-full object-contain">
                                    <img id="pubPortadaMarcoOverlay" src="{{ $bootstrap['marco_oficial_url'] ?? '/images/marcos/marco_oficial_publicacion.svg' }}" alt="Marco oficial" class="absolute inset-0 w-full h-full object-fill pointer-events-none">
                                </div>
                                <div class="sm:col-span-7 space-y-2">
                                    <input type="hidden" id="pubPortadaUrl" value="">
                                    <input type="file" id="pubPortadaFile" accept="image/png,image/jpeg,image/webp" class="ri-input w-full text-xs py-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" data-pub-action="reset-portada-default" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold cursor-pointer">Usar logo del evento</button>
                                        <span id="pubPortadaEstadoBadge" class="ri-badge ri-badge-muted text-[10px]">Por defecto (Logo Reto Iguana)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 4. Editor Enriquecido Tipo Documento Word (100% CSP-Safe -> JSON) --}}
                        <div class="space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="pubWordEditor" class="ri-label font-bold">Cuerpo del Documento (Editor Enriquecido) *</label>
                                <span id="pubMediaUploadBadge" class="ri-badge ri-badge-muted text-[10px]">Listo · JSON v1.3</span>
                            </div>

                            <div class="ri-word-shell">
                                {{-- Barra de Herramientas Estilo Word --}}
                                <div class="ri-word-toolbar" role="toolbar" aria-label="Formato del documento">
                                    <button type="button" class="ri-word-btn" data-word-cmd="undo" title="Deshacer">↶</button>
                                    <button type="button" class="ri-word-btn" data-word-cmd="redo" title="Rehacer">↷</button>
                                    <span class="ri-word-sep" aria-hidden="true"></span>

                                    <select id="pubWordBlockStyle" class="ri-word-select" aria-label="Estilo de párrafo">
                                        <option value="P">Párrafo normal</option>
                                        <option value="H1">Título Principal</option>
                                        <option value="H2">Subtítulo Sección</option>
                                        <option value="H3">Subtítulo Menor</option>
                                        <option value="BLOCKQUOTE">Cita Destacada</option>
                                    </select>

                                    <select id="pubWordFontSize" class="ri-word-select" aria-label="Tamaño de texto">
                                        <option value="">Tamaño: Normal</option>
                                        <option value="ri-doc-size-sm">Pequeño</option>
                                        <option value="ri-doc-size-md">Mediano</option>
                                        <option value="ri-doc-size-lg">Grande</option>
                                        <option value="ri-doc-size-xl">Destacado XL</option>
                                    </select>

                                    <select id="pubWordTone" class="ri-word-select" aria-label="Color oficial de texto">
                                        <option value="">Color: Base</option>
                                        <option value="ri-doc-tone-primary">Navy ITNN</option>
                                        <option value="ri-doc-tone-accent">Teal Institucional</option>
                                        <option value="ri-doc-tone-gold">Oro / Ámbar</option>
                                        <option value="ri-doc-tone-danger">Guinda Énfasis</option>
                                        <option value="ri-doc-tone-muted">Gris Editorial</option>
                                    </select>

                                    <span class="ri-word-sep" aria-hidden="true"></span>

                                    <button type="button" class="ri-word-btn font-black" data-word-cmd="bold" title="Negrita">B</button>
                                    <button type="button" class="ri-word-btn italic" data-word-cmd="italic" title="Cursiva">I</button>
                                    <button type="button" class="ri-word-btn underline" data-word-cmd="underline" title="Subrayado">U</button>
                                    <button type="button" class="ri-word-btn line-through" data-word-cmd="strikeThrough" title="Tachado">S</button>
                                    <button type="button" class="ri-word-btn" data-word-cmd="removeFormat" title="Limpiar formato">Tx</button>

                                    <span class="ri-word-sep" aria-hidden="true"></span>

                                    <button type="button" class="ri-word-btn" data-word-align="left" title="Alinear a la izquierda">Izq</button>
                                    <button type="button" class="ri-word-btn" data-word-align="center" title="Centrar texto">Cen</button>
                                    <button type="button" class="ri-word-btn" data-word-align="right" title="Alinear a la derecha">Der</button>
                                    <button type="button" class="ri-word-btn" data-word-align="justify" title="Justificar texto">Just</button>

                                    <span class="ri-word-sep" aria-hidden="true"></span>

                                    <button type="button" class="ri-word-btn" data-word-cmd="insertUnorderedList" title="Lista con viñetas">• Lista</button>
                                    <button type="button" class="ri-word-btn" data-word-cmd="insertOrderedList" title="Lista numerada">1. Lista</button>
                                    <button type="button" class="ri-word-btn" data-word-action="insert-hr" title="Insertar línea divisoria">—</button>
                                    <button type="button" class="ri-word-btn" data-word-action="insert-link" title="Insertar enlace web">URL</button>

                                    <span class="ri-word-sep" aria-hidden="true"></span>

                                    <button type="button" class="ri-word-btn font-mono" data-pub-insert="@{{nombre}}" title="Insertar variable nombre">@{{nombre}}</button>
                                    <button type="button" class="ri-word-btn font-mono" data-pub-insert="@{{plantel}}" title="Insertar variable plantel">@{{plantel}}</button>
                                    <button type="button" class="ri-word-btn font-mono" data-pub-insert="@{{fase}}" title="Insertar variable fase">@{{fase}}</button>
                                    <button type="button" class="ri-word-btn font-mono" data-pub-insert="@{{lugar}}" title="Insertar variable lugar">@{{lugar}}</button>
                                </div>

                                {{-- Barra para Insertar Imagen en el Texto en la Posición del Cursor --}}
                                <div class="px-3 py-2 bg-slate-50/80 dark:bg-slate-900/50 border-b border-[var(--ri-border-subtle)] flex flex-wrap items-center gap-2">
                                    <input type="file" id="pubGaleriaFile" accept="image/png,image/jpeg,image/webp" class="ri-input flex-1 text-xs py-1">
                                    <select id="pubWordNewImgAlign" class="ri-word-select" aria-label="Alineación inicial de imagen">
                                        <option value="center">Imagen Centrada</option>
                                        <option value="left">Flotar a la Izquierda en el texto</option>
                                        <option value="right">Flotar a la Derecha en el texto</option>
                                        <option value="full">Ancho Completo (100%)</option>
                                    </select>
                                    <button type="button" data-pub-action="agregar-imagen-cuerpo" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 font-bold inline-flex items-center gap-1.5 cursor-pointer">
                                        <x-ui.heroicon name="photo" class="w-4 h-4" />
                                        <span>Insertar Imagen en Documento</span>
                                    </button>
                                </div>

                                {{-- Inspector Contextual de Imagen Seleccionada dentro del Texto --}}
                                <div id="pubWordImgToolbar" class="ri-word-img-toolbar hidden">
                                    <span class="font-black text-teal-900">Imagen seleccionada:</span>
                                    <select id="pubWordImgAlign" class="ri-word-select" aria-label="Alineación de imagen seleccionada">
                                        <option value="left">Flotar Izquierda (texto rodea)</option>
                                        <option value="center">Centrada</option>
                                        <option value="right">Flotar Derecha (texto rodea)</option>
                                        <option value="full">Ancho 100%</option>
                                    </select>
                                    <select id="pubWordImgWidth" class="ri-word-select" aria-label="Tamaño de imagen seleccionada">
                                        <option value="25">25%</option>
                                        <option value="40">40%</option>
                                        <option value="50">50%</option>
                                        <option value="75">75%</option>
                                        <option value="100">100%</option>
                                    </select>
                                    <label class="inline-flex items-center gap-1 font-bold text-slate-700 cursor-pointer">
                                        <input type="checkbox" id="pubWordImgMarco" checked class="rounded text-teal-700">
                                        <span>Marco oficial</span>
                                    </label>
                                    <input type="text" id="pubWordImgCaption" class="ri-input text-xs py-1 flex-1 min-w-[140px]" placeholder="Pie de foto...">
                                    <button type="button" id="pubWordImgRemove" class="ri-btn ri-btn-outline text-[11px] px-2 py-1 font-bold text-rose-700 cursor-pointer">Quitar</button>
                                </div>

                                {{-- Lienzo Editable WYSIWYG Tipo Word --}}
                                <div id="pubWordEditor"
                                     class="ri-word-editor"
                                     contenteditable="true"
                                     role="textbox"
                                     aria-multiline="true"
                                     aria-label="Editor visual de publicación"
                                     data-placeholder="Redacta aquí tu documento institucional con títulos, formatos de texto e imágenes alineadas dentro del texto..."></div>
                            </div>

                            {{-- Campo oculto sincronizado por compatibilidad --}}
                            <textarea id="pubParrafo" class="hidden" aria-hidden="true"></textarea>
                            <div id="pubGaleriaLista" class="hidden"></div>

                            {{-- Transparencia JSON Estructurado --}}
                            <details class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 text-xs">
                                <summary class="font-bold text-slate-700 dark:text-slate-200 cursor-pointer select-none">Estructura JSON del documento (`content_schema_json`)</summary>
                                <div class="pt-2 space-y-2">
                                    <pre id="pubSchemaJsonPreview" class="p-3 rounded-lg bg-slate-950 text-emerald-300 font-mono text-[11px] overflow-x-auto max-h-48"></pre>
                                </div>
                            </details>
                        </div>

                        {{-- 5. Opciones Adicionales Colapsables --}}
                        <details class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 text-xs">
                            <summary class="font-bold text-slate-700 dark:text-slate-200 cursor-pointer select-none">Opciones adicionales (Subtítulo, Resumen, Lista, Recuadro o Botón)</summary>
                            <div class="pt-3 space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="pubSubtitulo" class="ri-label font-bold block mb-1">Subtítulo</label>
                                        <input type="text" id="pubSubtitulo" class="ri-input w-full text-xs" maxlength="260">
                                    </div>
                                    <div>
                                        <label for="pubResumen" class="ri-label font-bold block mb-1">Resumen corto</label>
                                        <input type="text" id="pubResumen" class="ri-input w-full text-xs" maxlength="400">
                                    </div>
                                </div>
                                <div>
                                    <label for="pubVinetasTexto" class="ri-label font-bold block mb-1">Lista con viñetas adicional (una línea por punto)</label>
                                    <textarea id="pubVinetasTexto" rows="2" class="ri-textarea w-full text-xs"></textarea>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <select id="pubCalloutVariante" class="ri-select text-xs">
                                        <option value="INFO">Recuadro Informativo</option>
                                        <option value="AVISO">Aviso Importante</option>
                                        <option value="EXITO">Confirmación</option>
                                        <option value="ALERTA">Atención Prioritaria</option>
                                    </select>
                                    <input type="text" id="pubCalloutTitulo" class="ri-input text-xs" placeholder="Título del recuadro" maxlength="140">
                                    <input type="text" id="pubCalloutTexto" class="ri-input text-xs" placeholder="Texto del recuadro" maxlength="800">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="text" id="pubCtaTexto" class="ri-input text-xs" placeholder="Texto del botón (ej. Consultar Bases)" maxlength="80">
                                    <input type="url" id="pubCtaUrl" class="ri-input text-xs font-mono" placeholder="https://...">
                                </div>
                            </div>
                        </details>

                        {{-- Botones de Acción Final --}}
                        <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-[var(--ri-border-subtle)]">
                            <button type="button" class="ri-btn ri-btn-outline text-xs px-4 py-2 font-bold cursor-pointer" data-pub-action="save-draft">
                                Guardar Borrador
                            </button>
                            @if($puedeAprobar)
                                <button type="button" class="ri-btn ri-btn-primary text-xs px-5 py-2 font-black cursor-pointer" data-pub-action="save-and-publish">
                                    Publicar Ahora
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Columna Derecha: Vista Previa Fiel al Publicador --}}
                    <div class="xl:col-span-5 space-y-4">
                        <div class="ri-card p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Vista Previa Fiel al Publicador</h3>
                                <span id="previewComboBadge" class="ri-badge ri-badge-primary text-[10px] font-bold">Oficial</span>
                            </div>
                            <div id="previewLandingPolicyNotice" class="p-2.5 rounded-xl text-xs font-bold border border-emerald-200 bg-emerald-50/70 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300">
                                Visible en Portal Web y paneles autorizados.
                            </div>

                            <div class="pub-preview-frame rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-white">
                                <div id="previewBannerBox" class="pub-preview-banner">
                                    <div id="previewKicker" class="pub-preview-kicker">Comunicado Oficial</div>
                                    <h3 id="previewTitulo" class="font-black">Título de la publicación</h3>
                                    <div id="previewSubtitulo" class="text-xs opacity-90 mt-1"></div>
                                </div>
                                <div id="previewCuerpo" class="pub-preview-body ri-editorial-doc bg-white text-slate-800 space-y-3">
                                    <p>Aquí verás exactamente cómo se publicará tu documento, con sus formatos e imágenes integradas.</p>
                                </div>
                                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 text-[11px] text-slate-500 text-center">
                                    {{ $institucionPub }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- PESTAÑA 3: NOTIFICACIONES DIRECTAS EN MODAL + ESCENARIOS + HISTORIAL --}}
            <div id="panelPub_directas" data-pub-panel="directas" role="tabpanel" aria-labelledby="tabBtnPubDirectas" class="hidden bs-tab-panel-wrapper pub-panel space-y-5">
                <div class="ri-card p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-[#ffcd65]">Envío Segmentado por Plantel Confirmado</span>
                            <span class="ri-badge ri-badge-accent text-[10px] font-bold" id="badgePlantelesConfirmadosCount">{{ $totalConfirmados }} planteles confirmados</span>
                        </div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Centro de Notificaciones Directas</h3>
                        <p class="text-xs ri-text-soft">Selecciona una o más escuelas confirmadas de la convocatoria vigente y filtra destinatarios individuales (Director por defecto, Docentes o Alumnos) mediante formulario modal.</p>
                    </div>
                    <div class="shrink-0">
                        <button type="button" id="btnAbrirModalNotifDirecta" data-pub-action="abrir-modal-directa" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 font-black inline-flex items-center gap-2 cursor-pointer">
                            <x-ui.heroicon name="paper-airplane" class="w-4 h-4" />
                            <span>Nueva Notificación Directa</span>
                        </button>
                    </div>
                </div>

                {{-- 10 Escenarios Automáticos (clic abre el Modal precargado) --}}
                <div class="ri-card p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">Escenarios Preconfigurados (Clic para redactar en Modal)</h4>
                    </div>
                    <div id="pubListaEventosDirectos" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5 text-xs"></div>
                </div>

                @if($puedeAprobar)
                    <div class="ri-card overflow-hidden">
                        <div class="p-4 border-b border-[var(--ri-border-subtle)] flex items-center justify-between">
                            <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Historial Reciente de Correos Enviados</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="ri-table text-xs w-full">
                                <thead>
                                    <tr>
                                        <th class="p-3 text-left">Evento</th>
                                        <th class="p-3 text-left">Destinatario</th>
                                        <th class="p-3 text-left">Asunto</th>
                                        <th class="p-3 text-center">Estado</th>
                                        <th class="p-3 text-center">Fecha</th>
                                    </tr>
                                </thead>
                                <tbody id="pubOutboxBody" class="divide-y divide-[var(--ri-border-subtle)]"></tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- MODAL INSTITUCIONAL ACOPLADO DE NOTIFICACIONES DIRECTAS (PLANTELES CONFIRMADOS + FILTRO INDIVIDUAL) --}}
            <div id="modalNotificacionDirecta" class="ri-pub-modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="modalNotifDirectaTitle">
                <div class="ri-modal-shell">
                    <div class="ri-modal-header flex items-center justify-between gap-3 px-5 py-4 border-b border-[var(--ri-border-subtle)]">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="size-9 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 flex items-center justify-center shrink-0">
                                <x-ui.heroicon name="bell-alert" class="w-5 h-5" />
                            </span>
                            <div class="min-w-0">
                                <h3 id="modalNotifDirectaTitle" class="ri-modal-title text-sm font-black text-slate-900 dark:text-white truncate">Enviar Notificación Directa a Planteles Confirmados</h3>
                                <p class="ri-modal-subtitle text-[11px] ri-text-soft truncate">Solo planteles con participación confirmada · Si no eliges personas, se envía al Director del plantel.</p>
                            </div>
                        </div>
                        <button type="button" class="ri-modal-close inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer" data-pub-action="cerrar-modal-directa" aria-label="Cerrar ventana">
                            <x-ui.heroicon name="x-mark" class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="px-5 pt-3 border-b border-[var(--ri-border-subtle)]">
                        <ul class="bs-nav-tabs" role="tablist">
                            <li class="bs-tab-item">
                                <button type="button" role="tab" aria-selected="true" id="tabBtnNotifPaso1" data-notif-step="1" class="bs-tab bs-tab-active text-xs cursor-pointer">
                                    1. Escuelas Confirmadas y Destinatarios
                                </button>
                            </li>
                            <li class="bs-tab-item">
                                <button type="button" role="tab" aria-selected="false" id="tabBtnNotifPaso2" data-notif-step="2" class="bs-tab bs-tab-inactive text-xs cursor-pointer">
                                    2. Escenario y Mensaje
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="ri-modal-body space-y-4">
                        <div id="pubModalErrorBar" class="pub-status-bar is-error is-hidden" role="alert"></div>

                        {{-- PASO 1: BUSCADOR DE PLANTELES CONFIRMADOS + FILTRO INDIVIDUAL --}}
                        <div id="panelNotifPaso1" class="space-y-4 text-xs">
                            {{-- Replicación del selector de escuelas del Módulo de Planteles --}}
                            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                                        <x-ui.heroicon name="building-library" class="w-4 h-4 text-teal-700" />
                                        <span>Seleccionar Escuela(s) con Participación Confirmada</span>
                                    </span>
                                    <span class="text-[11px] font-bold text-teal-700 dark:text-teal-300">Solo planteles confirmados en convocatoria vigente</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                                    <div class="md:col-span-6 ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="magnifying-glass" class="w-4 h-4" /></span>
                                        <input type="text" id="pubModalBuscarPlantel" class="ri-input ri-input-with-icon w-full text-xs uppercase" placeholder="Buscar plantel por nombre, CCT o municipio...">
                                    </div>
                                    <div class="md:col-span-4">
                                        <select id="pubModalFiltroSubsistema" class="ri-select w-full text-xs">
                                            <option value="">Todos los subsistemas</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2 flex items-center justify-end gap-1.5">
                                        <button type="button" data-pub-action="modal-seleccionar-todos-planteles" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 font-bold cursor-pointer">Todos</button>
                                        <button type="button" data-pub-action="modal-limpiar-planteles" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 font-bold cursor-pointer">Limpiar</button>
                                    </div>
                                </div>

                                <div id="pubModalListaPlanteles" class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 divide-y divide-slate-100 dark:divide-slate-800"></div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <span id="pubModalPlantelesCounter" class="text-[11px] font-bold text-slate-600 dark:text-slate-300">0 planteles confirmados seleccionados</span>
                                    <div id="pubModalPlantelesChips" class="flex flex-wrap gap-1.5"></div>
                                </div>
                            </div>

                            {{-- Filtro Individual Progresivo (Director / Docente / Alumno) --}}
                            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/30 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                                        <x-ui.heroicon name="users" class="w-4 h-4 text-teal-700" />
                                        <span>Filtrar Destinatarios Individuales (Opcional)</span>
                                    </span>
                                    <span id="pubModalPersonasCounter" class="ri-badge ri-badge-muted text-[10px]">Director por defecto</span>
                                </div>

                                <div class="p-2.5 rounded-lg border border-teal-200 bg-teal-50/70 dark:bg-teal-950/30 dark:border-teal-800 text-[11px] font-semibold text-teal-900 dark:text-teal-200">
                                    Si seleccionas planteles y no marcas docentes ni alumnos específicos, la notificación se enviará por defecto al <strong>Director</strong> de cada plantel elegido.
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                                    <div class="md:col-span-4">
                                        <select id="pubModalFiltroRol" class="ri-select w-full text-xs font-bold">
                                            <option value="DIRECTOR">Director (Por defecto)</option>
                                            <option value="DOCENTE">Docentes / Evaluadores</option>
                                            <option value="ALUMNO">Alumnos Inscritos</option>
                                            <option value="TODOS">Todos los perfiles del plantel</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-6 ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="magnifying-glass" class="w-4 h-4" /></span>
                                        <input type="text" id="pubModalBuscarPersona" class="ri-input ri-input-with-icon w-full text-xs" placeholder="Filtrar persona por nombre, correo o CURP...">
                                    </div>
                                    <div class="md:col-span-2 flex items-center justify-end gap-1.5">
                                        <button type="button" data-pub-action="modal-limpiar-personas" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 font-bold cursor-pointer">Por defecto</button>
                                    </div>
                                </div>

                                <div id="pubModalListaPersonas" class="max-h-44 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/40 dark:bg-slate-900 divide-y divide-slate-100 dark:divide-slate-800"></div>
                            </div>
                        </div>

                        {{-- PASO 2: ESCENARIO Y MENSAJE --}}
                        <div id="panelNotifPaso2" class="hidden space-y-3 text-xs">
                            <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 space-y-1.5">
                                <span class="text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">Resumen de Destinatarios</span>
                                <div id="pubModalResumenDestinatarios" class="text-xs font-semibold text-slate-800 dark:text-slate-100"></div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div class="md:col-span-2">
                                    <label for="pubDirectaEvento" class="ri-label font-bold block mb-1">Tipo de Notificación *</label>
                                    <div class="ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="bell-alert" class="w-4 h-4" /></span>
                                        <select id="pubDirectaEvento" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                    </div>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="pubDirectaAsunto" class="ri-label font-bold block mb-1">Asunto *</label>
                                    <div class="ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="document-text" class="w-4 h-4" /></span>
                                        <input type="text" id="pubDirectaAsunto" maxlength="220" class="ri-input ri-input-with-icon w-full text-xs font-bold">
                                    </div>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="pubDirectaCuerpo" class="ri-label font-bold block mb-1">Mensaje *</label>
                                    <textarea id="pubDirectaCuerpo" rows="5" class="ri-textarea w-full text-xs"></textarea>
                                </div>
                                <div>
                                    <label for="pubDirectaCorreo" class="ri-label font-bold block mb-1">Correo puntual adicional (Opcional)</label>
                                    <input type="email" id="pubDirectaCorreo" class="ri-input w-full text-xs font-mono" placeholder="Opcional si ya elegiste planteles confirmados">
                                </div>
                                <div>
                                    <label for="pubDirectaCurp" class="ri-label font-bold block mb-1">CURP puntual (Opcional)</label>
                                    <input type="text" id="pubDirectaCurp" maxlength="18" class="ri-input w-full text-xs font-mono uppercase" placeholder="Opcional">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ri-modal-footer flex items-center justify-between gap-2 px-5 py-3.5 border-t border-[var(--ri-border-subtle)] bg-slate-50/80 dark:bg-slate-900/60">
                        <button type="button" class="ri-btn ri-btn-outline text-xs px-4 py-2 font-bold cursor-pointer" data-pub-action="cerrar-modal-directa">
                            Cancelar
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnNotifPasoAnt" class="ri-btn ri-btn-secondary text-xs px-4 py-2 font-bold hidden cursor-pointer" data-notif-step="1">
                                Anterior
                            </button>
                            <button type="button" id="btnNotifPasoSig" class="ri-btn ri-btn-secondary text-xs px-4 py-2 font-bold cursor-pointer" data-notif-step="2">
                                Siguiente
                            </button>
                            <button type="button" id="btnEnviarNotifDirecta" class="ri-btn ri-btn-primary text-xs px-5 py-2 font-black inline-flex items-center gap-1.5 cursor-pointer" data-pub-action="enviar-notificacion-directa">
                                <x-ui.heroicon name="paper-airplane" class="w-4 h-4" />
                                <span>Enviar Notificación</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script type="application/json" id="pubV34Bootstrap">@json($bootstrap)</script>
</div>
