{{--
    Módulo Oficial: Reconocimientos Oficiales del Plantel EMS — Reto Iguana ITNN (PLA-158)
    Aislamiento estricto ABAC por clave de plantel histórico del documento.
--}}
@php
    $usuarioActualPl = $user ?? (auth('web')->user() ?? auth('api')->user());
    $rbacSrvPl = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $rolEfectivoPl = $rbacSrvPl->obtenerRolEfectivo($usuarioActualPl instanceof \App\Models\User ? $usuarioActualPl : null);
    $esAutoridadGlobalPl = in_array($rolEfectivoPl, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_VINC', 'DPTO_ESC'], true);
    $clavePlantelScope = $esAutoridadGlobalPl
        ? trim((string) request('plantel', ''))
        : trim((string) ($rbacSrvPl->obtenerPlantelAutorizado($usuarioActualPl instanceof \App\Models\User ? $usuarioActualPl : null) ?? ''));

    $emisionesPlantel = collect();
    try {
        $queryEmPl = \Illuminate\Support\Facades\DB::table('vw_doc_emisiones_reconocimientos')
            ->where('estado_codigo', 'VIGENTE')
            ->orderByDesc('emitido_at');

        if (! $esAutoridadGlobalPl) {
            if ($clavePlantelScope === '') {
                $queryEmPl->whereRaw('1 = 0');
            } else {
                $queryEmPl->where('clave_plantel_snapshot', $clavePlantelScope);
            }
        } elseif ($clavePlantelScope !== '') {
            $queryEmPl->where('clave_plantel_snapshot', $clavePlantelScope);
        }

        $emisionesPlantel = $queryEmPl->limit(150)->get();
    } catch (\Throwable) {
        $emisionesPlantel = collect();
    }
@endphp

<div class="space-y-5" id="moduloReconocimientosPlantelV34">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Certificación Institucional · Libro Maestro ITNN</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Reconocimientos y Constancias Oficiales del Plantel</h2>
            <p class="ri-help">
                @if($esAutoridadGlobalPl && $clavePlantelScope === '')
                    Consulta consolidada de documentos vigentes registrados en el Libro Maestro con enlace temporal firmado.
                @else
                    Documentos oficiales vigentes emitidos para estudiantes y docentes adscritos a {{ $clavePlantelScope ?: 'tu plantel' }}.
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            @if($clavePlantelScope !== '')
                <span class="ri-badge ri-badge-primary font-bold">Plantel: {{ $clavePlantelScope }}</span>
            @endif
            <span class="ri-badge ri-badge-accent font-bold">{{ $emisionesPlantel->count() }} vigentes</span>
            <a href="{{ route('verificar.documento') }}" target="_blank" rel="noopener noreferrer" class="ri-btn ri-btn-outline text-xs px-3 py-2 font-bold">
                Portal Verificación QR
            </a>
        </div>
    </div>

    <div class="ri-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ri-table text-xs w-full">
                <thead>
                    <tr>
                        <th class="p-3 text-left">Folio Oficial</th>
                        <th class="p-3 text-left">Beneficiario</th>
                        <th class="p-3 text-left">Documento / Plantel</th>
                        <th class="p-3 text-center">Libro / Hoja / Reg.</th>
                        <th class="p-3 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--ri-border-subtle)]">
                    @forelse($emisionesPlantel as $emRow)
                        @php
                            $urlFirmadaRow = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                                'reconocimientos.emisiones.descargar_firmada',
                                now()->addMinutes(15),
                                ['emisionId' => (string) $emRow->id]
                            );
                            $urlQrRow = route('verificar.documento', ['folio' => (string) ($emRow->codigo_corto_qr ?: $emRow->folio_principal)]);
                        @endphp
                        <tr>
                            <td class="p-3 font-mono font-bold text-teal-800 dark:text-teal-300">
                                <div>{{ $emRow->folio_principal }}</div>
                                <div class="text-[10.5px] ri-text-soft">QR: {{ $emRow->codigo_corto_qr }}</div>
                            </td>
                            <td class="p-3 font-bold text-slate-900 dark:text-white">{{ $emRow->destinatario_nombre }}</td>
                            <td class="p-3">
                                <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $emRow->plantilla_titulo ?? 'Reconocimiento Oficial' }}</div>
                                <div class="text-[11px] ri-text-soft">{{ $emRow->nombre_plantel_snapshot ?: $emRow->clave_plantel_snapshot }}</div>
                            </td>
                            <td class="p-3 text-center font-mono text-[11px]">
                                {{ $emRow->codigo_libro }} · H-{{ $emRow->numero_hoja }} · R-{{ $emRow->numero_registro }}
                            </td>
                            <td class="p-3 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ $urlFirmadaRow }}" target="_blank" rel="noopener noreferrer" class="ri-btn ri-btn-primary text-[11px] px-2.5 py-1 font-bold">
                                        Descargar PDF
                                    </a>
                                    <a href="{{ $urlQrRow }}" target="_blank" rel="noopener noreferrer" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold">
                                        Verificar QR
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center ri-text-soft">
                                Aún no se han emitido reconocimientos oficiales vigentes para este ámbito escolar en la convocatoria actual.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
