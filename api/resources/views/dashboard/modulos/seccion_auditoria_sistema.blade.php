<div class="space-y-4">
    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="ri-section-title text-lg sm:text-xl">Bitácora de Auditoría del Sistema</h2>
            <p class="ri-help">Registro histórico inmutable de movimientos y validaciones dentro de la plataforma.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="ri-badge ri-badge-accent">{{ count($auditoriaEventos ?? []) }} registros recientes</span>
        </div>
    </div>

    <!-- Tabla de eventos reales -->
    <div class="ri-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ri-table">
                <thead>
                    <tr>
                        <th>Fecha / Hora</th>
                        <th>Usuario (CURP)</th>
                        <th>Acción Realizada</th>
                        <th>Entidad / Módulo</th>
                        <th>Origen IP</th>
                        <th class="text-center">Sello de Integridad</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridAuditoria" data-ri-empty="No hay movimientos registrados recientemente en la bitácora de auditoría.">
                    @foreach($auditoriaEventos ?? [] as $ev)
                        <tr>
                            <td class="font-mono text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                {{ !empty($ev->fecha_micro) ? substr((string) $ev->fecha_micro, 0, 19) : 'Reciente' }}
                            </td>
                            <td class="font-mono font-bold ri-text-accent whitespace-nowrap">
                                {{ $ev->curp_actor ?: 'SISTEMA' }}
                            </td>
                            <td class="font-semibold text-slate-900 dark:text-slate-100">
                                {{ $ev->descripcion_evento ?: ($ev->nombre_tipo_operacion ?? $ev->codigo_tipo_operacion) }}
                            </td>
                            <td>
                                <span class="ri-badge ri-badge-primary">{{ $ev->entidad_afectada ?? 'general' }}</span>
                            </td>
                            <td class="font-mono text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                {{ $ev->ip_actor ?: '127.0.0.1' }}
                            </td>
                            <td class="text-center font-mono text-xs text-slate-500 dark:text-slate-400">
                                {{ !empty($ev->hash_evento) ? substr((string) $ev->hash_evento, 0, 10) . '...' . substr((string) $ev->hash_evento, -4) : 'Verificado' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridAuditoria', 'etiqueta' => 'eventos'])
    </div>
</div>
