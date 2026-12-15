<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Publica la hoja de tema institucional única en public/css/theme-default.css.
 *
 * FUENTE ÚNICA DE VERDAD:
 *   - resources/css/tokens.css                  (paleta, semánticos, tipografía)
 *   - resources/css/themes/theme-default.css    (componentes heredables)
 *
 * El bundle generado se sirve directamente a las vistas que no pasan por Vite
 * (layouts legacy, tests de integración visual) y debe regenerarse tras
 * cualquier cambio de diseño: php artisan retoiguana:publicar-tema
 */
class PublicarTemaCss extends Command
{
    protected $signature = 'retoiguana:publicar-tema
                            {--check : Solo verifica que el CSS publicado esté sincronizado (0 = sincronizado, 1 = desfasado)}';

    protected $description = 'Genera public/css/theme-default.css a partir de los tokens y el tema institucional únicos';

    public function handle(): int
    {
        $fuentes = [
            resource_path('css/tokens.css'),
            resource_path('css/themes/theme-default.css'),
        ];

        foreach ($fuentes as $ruta) {
            if (! is_file($ruta)) {
                $this->error("No existe la fuente de diseño: {$ruta}");

                return self::FAILURE;
            }
        }

        $destino = public_path('css/theme-default.css');

        $cabecera = <<<'CSS'
/**
 * =========================================================================
 * Plataforma Reto Iguana ITNN — theme-default.css (GENERADO, NO EDITAR)
 * =========================================================================
 * Archivo autogenerado por `php artisan retoiguana:publicar-tema`.
 * Fuente única de verdad:
 *   resources/css/tokens.css
 *   resources/css/themes/theme-default.css
 * Cualquier ajuste de identidad visual debe hacerse en las fuentes y
 * regenerar este bundle (nunca editar este archivo a mano).
 * =========================================================================
 */

CSS;

        $contenido = $cabecera
            . file_get_contents($fuentes[0])
            . "\n\n"
            . file_get_contents($fuentes[1])
            . "\n";

        if ($this->option('check')) {
            $actual = is_file($destino) ? file_get_contents($destino) : '';
            if ($actual === $contenido) {
                $this->info('theme-default.css está sincronizado con las fuentes.');

                return self::SUCCESS;
            }
            $this->warn('theme-default.css está desfasado: ejecuta `php artisan retoiguana:publicar-tema`.');

            return self::FAILURE;
        }

        if (! is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0775, true);
        }

        file_put_contents($destino, $contenido);

        $this->info(sprintf(
            'Publicado %s (%d bytes) desde %d fuentes.',
            'public/css/theme-default.css',
            strlen($contenido),
            count($fuentes)
        ));

        return self::SUCCESS;
    }
}
