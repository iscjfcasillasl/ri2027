@php
    $userFirmas = $user ?? auth('web')->user() ?? auth('api')->user();
    $firmas = \Illuminate\Support\Facades\DB::table('vw_firmas_autografas_vigentes')->get();
    $perfilItnn = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_publico')->first();
@endphp

<div class="space-y-4">
    <!-- Encabezado de Sección Oficial -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Gobernanza Institucional · TecNM / ITNN</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Firmas Autógrafas Certificadas</h2>
            <p class="ri-help">Gestión de firmas electrónicas avanzadas y sellos digitales para constancias, reconocimientos y diplomas oficiales.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary">{{ count($firmas) }} autoridades con firma activa</span>
            <button type="button" data-firma-accion="abrir-modal" class="ri-btn ri-btn-primary">
                <i class="fas fa-file-signature mr-1.5"></i> Registrar Firma Oficial
            </button>
        </div>
    </div>

    <!-- Catálogo de Firmas Vigentes -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($firmas as $f)
            <div class="ri-card p-5 space-y-4 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="ri-badge ri-badge-accent font-mono text-[10px]">{{ $f->codigo_firma ?? 'FIRM-OFICIAL' }}</span>
                        <span class="ri-badge ri-badge-success text-[10px]"><i class="fas fa-circle-check mr-1"></i> Vigente</span>
                    </div>
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white leading-tight">
                        {{ $f->nombre_firmante ?? 'Autoridad Institucional' }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                        {{ $f->cargo_oficial ?? 'Dirección General' }}
                    </p>
                    <p class="text-[11px] text-slate-400 font-mono">
                        CURP: {{ $f->curp ?? 'N/A' }}
                    </p>
                </div>

                <div class="p-3 bg-slate-50 dark:bg-slate-800/80 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-center min-h-[90px]">
                    @php
                        $rutaImg = $f->ruta_imagen_firma ?? 'images/firmas/firma_director_itnn.png';
                        $fullPath = public_path(ltrim((string)$rutaImg, '/'));
                    @endphp
                    @if(file_exists($fullPath))
                        <img src="{{ asset(ltrim((string)$rutaImg, '/')) }}" alt="Firma" class="max-h-16 max-w-full object-contain filter dark:brightness-125">
                    @else
                        <span class="text-xs font-mono text-slate-400 italic">Sello digital vectorizado</span>
                    @endif
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-400">
                    <span title="{{ $f->hash_sha256 ?? '' }}">
                        <i class="fas fa-fingerprint mr-1 text-teal-600 dark:text-teal-300"></i> {{ substr((string) ($f->hash_sha256 ?? 'HASH-DIGITAL'), 0, 16) }}...
                    </span>
                    <span>{{ isset($f->fecha_registro) ? date('d/m/Y', strtotime($f->fecha_registro)) : 'Activo' }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-full ri-empty p-8 text-center bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800">
                <i class="fas fa-signature text-3xl text-slate-400 mb-2"></i>
                <h4 class="font-bold text-slate-800 dark:text-slate-200 text-sm">Sin firmas autógrafas registradas</h4>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">Registra la firma del Director General del ITNN o de Directores de Plantel EMS para la expedición de documentos oficiales.</p>
            </div>
        @endforelse
    </div>
</div>

<!-- Modal para Registrar Nueva Firma -->
<div id="modalSubirFirma" class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true" aria-labelledby="tituloModalSubirFirma">
    <div class="ri-modal-shell w-full max-w-lg max-h-[92vh] overflow-hidden flex flex-col">
        <div class="ri-modal-header">
            <div class="flex items-center gap-3">
                <div class="size-9 rounded-xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 text-teal-700 dark:text-teal-300 flex items-center justify-center text-base shrink-0">
                    <i class="fas fa-file-signature"></i>
                </div>
                <div>
                    <h3 id="tituloModalSubirFirma" class="ri-modal-title">Registrar Firma Autógrafa Certificada</h3>
                    <p class="ri-modal-subtitle">Documento Rector Reto Iguana ITNN</p>
                </div>
            </div>
            <button type="button" data-firma-accion="cerrar-modal" class="ri-modal-close" aria-label="Cerrar modal">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <form id="formRegistrarFirma" class="flex-1 overflow-y-auto flex flex-col">
            <div class="p-6 space-y-3.5 text-xs flex-1">
                <div>
                    <label for="firmaCurp" class="ri-label block font-bold mb-1">CURP de la Autoridad *</label>
                    <input type="text" name="curp" id="firmaCurp" value="{{ $userFirmas?->curp ?? '' }}" maxlength="18" required
                           class="ri-input w-full font-mono uppercase">
                </div>

                <div>
                    <label for="firmaCargo" class="ri-label block font-bold mb-1">Cargo Oficial *</label>
                    <input type="text" name="cargo_oficial" id="firmaCargo" placeholder="Ej. Director General del ITNN" required
                           class="ri-input w-full">
                </div>

                <div>
                    <label for="firmaInstitucion" class="ri-label block font-bold mb-1">Institución *</label>
                    <input type="text" name="institucion" id="firmaInstitucion" value="Instituto Tecnológico del Norte de Nayarit" required
                           class="ri-input w-full">
                </div>

                <div>
                    <label for="firmaArchivo" class="ri-label block font-bold mb-1">Archivo de Firma Digitalizada (PNG con transparencia recomendado) *</label>
                    <input type="file" name="archivo_firma" id="firmaArchivo" accept="image/png,image/jpeg,image/webp"
                           class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-teal-50 dark:file:bg-teal-950/60 file:text-teal-700 dark:file:text-teal-300 hover:file:bg-teal-100 dark:hover:file:bg-teal-900/60 cursor-pointer">
                </div>

                <div id="firmaFeedback" class="hidden p-2.5 rounded-xl font-semibold text-xs"></div>
            </div>

            <div class="ri-modal-footer">
                <button type="button" data-firma-accion="cerrar-modal"
                        class="ri-btn ri-btn-outline text-xs cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" id="btnGuardarFirmaSubmit"
                        class="ri-btn ri-btn-primary text-xs cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fas fa-check"></i>
                    <span>Guardar Firma</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('modalSubirFirma');
        const form = document.getElementById('formRegistrarFirma');

        document.querySelectorAll('[data-firma-accion="abrir-modal"]').forEach((btn) => {
            btn.addEventListener('click', () => modal?.classList.remove('hidden'));
        });
        document.querySelectorAll('[data-firma-accion="cerrar-modal"]').forEach((btn) => {
            btn.addEventListener('click', () => modal?.classList.add('hidden'));
        });
        modal?.addEventListener('click', (ev) => {
            if (ev.target === modal) modal.classList.add('hidden');
        });

        function setBotonGuardando(btn, guardando) {
            if (!btn) return;
            btn.disabled = guardando;
            btn.replaceChildren();
            const icon = document.createElement('i');
            icon.className = guardando ? 'fas fa-spinner fa-spin' : 'fas fa-check';
            const span = document.createElement('span');
            span.textContent = guardando ? 'Guardando...' : 'Guardar Firma';
            btn.appendChild(icon);
            btn.appendChild(span);
        }

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fb = document.getElementById('firmaFeedback');
            const btn = document.getElementById('btnGuardarFirmaSubmit');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const formData = new FormData(form);
            setBotonGuardando(btn, true);

            try {
                const resp = await fetch('{{ route('institucional.firmas.guardar') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const data = await resp.json();
                fb.classList.remove('hidden', 'bg-red-50', 'dark:bg-rose-950/60', 'text-red-700', 'dark:text-rose-300', 'bg-emerald-50', 'dark:bg-emerald-950/60', 'text-emerald-700', 'dark:text-emerald-300');
                if (data.success) {
                    fb.classList.add('bg-emerald-50', 'dark:bg-emerald-950/60', 'text-emerald-700', 'dark:text-emerald-300');
                    fb.textContent = 'Firma autógrafa registrada y certificada exitosamente.';
                    setTimeout(() => {
                        modal?.classList.add('hidden');
                        if (typeof cargarModuloAsincrono === 'function') {
                            cargarModuloAsincrono('firmas-oficiales');
                        }
                    }, 1200);
                } else {
                    fb.classList.add('bg-red-50', 'dark:bg-rose-950/60', 'text-red-700', 'dark:text-rose-300');
                    fb.textContent = data.message || 'Error al guardar la firma.';
                    setBotonGuardando(btn, false);
                }
            } catch (err) {
                fb.classList.remove('hidden');
                fb.classList.add('bg-red-50', 'dark:bg-rose-950/60', 'text-red-700', 'dark:text-rose-300');
                fb.textContent = 'Error de conexión con el servidor.';
                setBotonGuardando(btn, false);
            }
        });
    })();
</script>

