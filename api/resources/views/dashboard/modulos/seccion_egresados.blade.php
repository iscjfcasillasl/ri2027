{{-- PLA-119: Seguimiento Longitudinal de Egresados ITNN y Trayectorias STEM --}}
<div id="moduloSeguimientoEgresados" class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Impacto de Estrategia Dual STEM · Trazabilidad ITNN</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Seguimiento de Egresados Participantes</h2>
            <p class="ri-help">Registro longitudinal de ingreso a ingeniería ITNN o educación superior tras el certamen Reto Iguana.</p>
        </div>
        <span class="ri-badge ri-badge-primary">{{ count($egresadosLista ?? []) }} registros</span>
    </div>

    <div class="ri-card p-5 space-y-4">
        <form id="formRegistrarEgresado" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end text-xs">
            <div>
                <label for="egrCurp" class="ri-label">CURP Participante *</label>
                <input type="text" id="egrCurp" name="curp_alumno" required maxlength="18" minlength="18" class="ri-input uppercase font-mono" />
            </div>
            <div>
                <label for="egrAnio" class="ri-label">Año Ingreso *</label>
                <input type="number" id="egrAnio" name="anio_ingreso" required min="2024" max="2045" value="2027" class="ri-input font-mono" />
            </div>
            <div>
                <label for="egrInst" class="ri-label">Institución Destino *</label>
                <input type="text" id="egrInst" name="institucion_destino" required maxlength="200" placeholder="Universidad, Instituto Tecnológico o Politécnico" class="ri-input" />
            </div>
            <div>
                <label for="egrCarrera" class="ri-label">Carrera *</label>
                <input type="text" id="egrCarrera" name="carrera_destino" required maxlength="150" placeholder="Ej. Medicina, Ingeniería, Administración, Diseño" class="ri-input" />
            </div>
            <div>
                <button type="submit" class="ri-btn ri-btn-primary w-full text-xs">
                    <i class="fas fa-graduation-cap"></i> Guardar Egresado
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="ri-table text-xs">
                <thead>
                    <tr>
                        <th>Participante / CURP</th>
                        <th>Institución</th>
                        <th>Carrera / Programa</th>
                        <th class="text-center">Año</th>
                        <th class="text-center">Estatus</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridEgresados" data-ri-empty="Sin registros de egreso aún.">
                    @foreach($egresadosLista ?? [] as $eg)
                        <tr>
                            <td>
                                <div class="font-bold text-slate-900 dark:text-slate-100">{{ $eg->nombre_completo }}</div>
                                <div class="font-mono text-[10px] text-slate-600 dark:text-slate-300">{{ $eg->curp_alumno }}</div>
                            </td>
                            <td class="text-slate-800 dark:text-slate-200">{{ $eg->institucion_destino }}</td>
                            <td class="font-semibold text-teal-800 dark:text-teal-300">{{ $eg->carrera_destino }}</td>
                            <td class="text-center font-mono">{{ $eg->anio_ingreso }}</td>
                            <td class="text-center"><span class="ri-badge ri-badge-accent">{{ $eg->estatus_academico }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridEgresados', 'etiqueta' => 'egresados'])
    </div>
</div>

<script>
document.getElementById('formRegistrarEgresado')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const base = (window.BASE_URL || '').replace(/\/+$/, '');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const payload = Object.fromEntries(new FormData(this).entries());
    payload.codigo_convocatoria_origen = 'CONV2027';
    payload.estudio_stem_itnn = true;
    const res = await fetch(`${base}/institucional/egresados/registrar`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(payload)
    });
    const data = await res.json().catch(() => null);
    window.appAlert?.(data?.message || 'Completado.', data?.success ? 'success' : 'error');
    if (data?.success) window.cargarModuloAsincrono?.('egresados');
});
</script>

