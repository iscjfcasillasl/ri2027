<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Workspace\ExploradorWorkspaceService;
use Illuminate\Console\Command;

/**
 * Crea una instantánea (snapshot) del workspace para el explorador de cambios
 * (PLA-042). Cada instantánea permite comparar el estado del proyecto y ver
 * qué archivos fueron modificados, agregados o eliminados desde entonces.
 */
class InstantaneaWorkspaceCommand extends Command
{
    protected $signature = 'retoiguana:workspace:instantanea
                            {etiqueta? : Etiqueta descriptiva de la instantánea}
                            {--origen=cli : Origen de la captura (cli, web, plan)}
                            {--listar : Sólo lista las instantáneas existentes}';

    protected $description = 'Captura una instantánea del workspace y lista las existentes para el explorador de cambios';

    public function handle(ExploradorWorkspaceService $explorador): int
    {
        if ($this->option('listar')) {
            return $this->listar($explorador);
        }

        $this->info('Inventariando el workspace y calculando huellas SHA-256…');

        try {
            $meta = $explorador->crearInstantanea(
                $this->argument('etiqueta'),
                (string) $this->option('origen')
            );
        } catch (\Throwable $e) {
            $this->error('No fue posible crear la instantánea: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(
            ['Campo', 'Valor'],
            [
                ['ID', $meta['id']],
                ['Etiqueta', $meta['etiqueta']],
                ['Archivos', number_format((int) $meta['archivos'])],
                ['Tamaño inventariado', $this->formatearBytes((int) $meta['bytes'])],
                ['Duración', $meta['duracion_ms'] . ' ms'],
                ['Creada', $meta['creada_en']],
            ]
        );

        $this->info('Instantánea creada. Visualízala en /workspace (Explorador del Workspace).');

        return self::SUCCESS;
    }

    private function listar(ExploradorWorkspaceService $explorador): int
    {
        $instantaneas = $explorador->instantaneas();
        if ($instantaneas === []) {
            $this->warn('No hay instantáneas. Ejecuta `php artisan retoiguana:workspace:instantanea` para crear la primera.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Etiqueta', 'Creada', 'Archivos', 'Tamaño', 'Duración', 'Origen'],
            array_map(fn (array $meta) => [
                $meta['id'],
                $meta['etiqueta'],
                $meta['creada_en'],
                number_format((int) $meta['archivos']),
                $this->formatearBytes((int) $meta['bytes']),
                ((int) $meta['duracion_ms']) . ' ms',
                $meta['origen'] ?? '—',
            ], $instantaneas)
        );

        return self::SUCCESS;
    }

    private function formatearBytes(int $bytes): string
    {
        $unidades = ['B', 'KB', 'MB', 'GB'];
        $indice = 0;
        $valor = (float) $bytes;
        while ($valor >= 1024 && $indice < count($unidades) - 1) {
            $valor /= 1024;
            $indice++;
        }

        return number_format($valor, $indice === 0 ? 0 : 1) . ' ' . $unidades[$indice];
    }
}
