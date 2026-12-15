<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class ImportarPlantelesEmsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'retoiguana:importar-planteles 
                            {--ambito=nacional : Ambito de importacion (nacional, todos, nayarit)}
                            {--estado= : Clave o nombre de estado especifico (ej: 18 o Nayarit)}
                            {--pdf= : Ruta alternativa al archivo PDF del catalogo EMS}
                            {--sql-only : Generar solo el archivo SQL sin ejecutar en MySQL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Extrae los planteles de educacion media superior del catalogo PDF oficial, asigna subsistemas y resuelve el codigo postal mas cercano.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('======================================================================');
        $this->info('RETO IGUANA ITNN - IMPORTACIÓN DE PLANTELES DE NIVEL MEDIO SUPERIOR');
        $this->info('======================================================================');

        $baseDir = base_path('..');
        $scriptPath = base_path('scripts/importar_planteles_ems.py');
        $pdfPath = $this->option('pdf') ?: $baseDir . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'Catalogo_Escuelas_MediaSuperior.pdf';

        if (!file_exists($scriptPath)) {
            $this->error("No se encontro el script extractor en: {$scriptPath}");
            return Command::FAILURE;
        }

        if (!file_exists($pdfPath)) {
            $this->error("No se encontro el archivo del catalogo PDF en: {$pdfPath}");
            return Command::FAILURE;
        }

        $command = [
            'python',
            $scriptPath,
            '--ambito', $this->option('ambito'),
            '--pdf', $pdfPath,
        ];

        if ($this->option('estado')) {
            $command[] = '--estado';
            $command[] = $this->option('estado');
        }

        if ($this->option('sql-only')) {
            $command[] = '--sql-only';
        }

        $this->line("Ejecutando extractor Python...");
        $process = new Process($command, base_path('..'));
        $process->setTimeout(300);

        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });

        if (!$process->isSuccessful()) {
            $this->error('Ocurrio un error al ejecutar la integracion de planteles.');
            return Command::FAILURE;
        }

        $this->info('Proceso de extraccion e integracion completado exitosamente.');
        return Command::SUCCESS;
    }
}
