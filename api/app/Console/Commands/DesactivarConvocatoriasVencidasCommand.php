<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * PLA-050 · Desactiva las convocatorias cuyo ciclo de vida ya terminó.
 *
 * Se ejecuta diariamente desde el scheduler y actúa también como respaldo del
 * evento de base de datos cuando `event_scheduler` está deshabilitado.
 */
class DesactivarConvocatoriasVencidasCommand extends Command
{
    protected $signature = 'convocatorias:desactivar-vencidas';

    protected $description = 'Marca como inactivas las convocatorias cuya fecha de evento ya pasó.';

    public function handle(): int
    {
        $res = DB::select('CALL sp_desactivar_convocatorias_vencidas()');
        $desactivadas = (int) ($res[0]->desactivadas ?? 0);

        if ($desactivadas > 0) {
            try {
                app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_CONVOCATORIAS);
                app(\App\Services\ConvocatoriaPublicadaService::class)->invalidarCache();
                \App\Models\PerfilColorConvocatoria::invalidarCache();
            } catch (\Throwable) {
                // Sin caché activa
            }
        }

        $this->info("Convocatorias desactivadas por ciclo de vida: {$desactivadas}.");

        return self::SUCCESS;
    }
}
