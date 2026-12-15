<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\AccesoDatosSpOnly;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class AuditarAccesoDatosSpOnlyCommand extends Command
{
    protected $signature = 'retoiguana:auditar-acceso-datos
        {--write-baseline : Escribe el baseline aprobado en tests/Fixtures}
        {--json : Imprime el inventario completo en JSON}';

    protected $description = 'Inventaría accesos directos a tablas para vigilar la regla vistas/SP (PLA-059 Fase 5).';

    public function handle(): int
    {
        $directorio = app_path();
        $resultado = AccesoDatosSpOnly::escanear($directorio);
        $rutaBaseline = base_path('tests/Fixtures/acceso_datos_baseline.json');

        if ($this->option('write-baseline')) {
            File::ensureDirectoryExists(dirname($rutaBaseline));
            File::put($rutaBaseline, json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL);
            $this->info("Baseline escrito en {$rutaBaseline} ({$resultado['total']} accesos en ".count($resultado['archivos']).' archivos).');

            return self::SUCCESS;
        }

        if ($this->option('json')) {
            $this->line(json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->info("Accesos directos detectados: {$resultado['total']} en ".count($resultado['archivos']).' archivos.');
        foreach ($resultado['archivos'] as $archivo => $conteos) {
            $this->line(sprintf('%4d  %s', $conteos['total'], $archivo));
        }

        return self::SUCCESS;
    }
}
