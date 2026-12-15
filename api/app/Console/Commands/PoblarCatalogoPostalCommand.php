<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class PoblarCatalogoPostalCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'retoiguana:poblar-codigos-postales 
                            {--origen= : Ruta al archivo CPdescarga.txt o CPdescarga.xls}
                            {--db=ambas : Base de datos destino (reto_iguanas, cod_post, ambas)}
                            {--limite= : Limite opcional de registros para prueba rapida}
                            {--sql-only : Generar solo los scripts SQL sin ejecutar en MySQL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Extrae el catalogo nacional oficial de codigos postales (CPdescarga.txt / CPdescarga.xls) e inserta con claves alfanumericas [00001 - ZZZZZ].';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('======================================================================');
        $this->info('RETO IGUANA ITNN - POBLACIÓN DEL CATÁLOGO POSTAL NACIONAL (SEPOMEX)');
        $this->info('======================================================================');

        $baseDir = base_path('..');
        $scriptPath = base_path('scripts/poblar_catalogo_postal_nacional.py');

        if (!file_exists($scriptPath)) {
            $this->error("No se encontro el script extractor en: {$scriptPath}");
            return Command::FAILURE;
        }

        $command = [
            'python',
            $scriptPath,
            '--db', $this->option('db') ?: 'ambas',
        ];

        if ($this->option('origen')) {
            $command[] = '--origen';
            $command[] = $this->option('origen');
        }

        if ($this->option('limite')) {
            $command[] = '--limite';
            $command[] = $this->option('limite');
        }

        if ($this->option('sql-only')) {
            $command[] = '--sql-only';
        }

        $this->line("Ejecutando motor de extraccion e ingesta masiva...");
        $process = new Process($command, base_path('..'));
        $process->setTimeout(600);

        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });

        if (!$process->isSuccessful()) {
            $this->error('Ocurrio un error durante la poblacion del catalogo postal.');
            return Command::FAILURE;
        }

        $this->info('Proceso de poblacion postal nacional completado exitosamente.');
        return Command::SUCCESS;
    }
}
