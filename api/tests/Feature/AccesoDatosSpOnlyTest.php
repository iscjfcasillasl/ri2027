<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\AccesoDatosSpOnly;
use Tests\TestCase;

/**
 * PLA-059 · Fase 5: guard de gobierno de acceso a datos.
 *
 * No pretende declarar que todo el legado ya usa vistas/SP; impide que el
 * número de accesos directos crezca. Cualquier acceso nuevo debe entrar por
 * una vista (lectura) o un procedimiento almacenado (escritura).
 */
class AccesoDatosSpOnlyTest extends TestCase
{
    public function test_el_acceso_directo_a_tablas_no_crece_respecto_al_baseline(): void
    {
        $ruta = base_path('tests/Fixtures/acceso_datos_baseline.json');
        $this->assertFileExists($ruta, 'Debe existir el baseline aprobado de accesos directos.');

        $baseline = json_decode((string) file_get_contents($ruta), true, 512, JSON_THROW_ON_ERROR);
        $actual = AccesoDatosSpOnly::escanear(app_path());
        $diferencias = AccesoDatosSpOnly::diferencias($baseline, $actual);

        $this->assertSame(
            [],
            $diferencias,
            "Se detectaron accesos directos nuevos o incrementados.\n".implode("\n", $diferencias)
        );
    }

    public function test_el_baseline_conserva_el_inventario_y_su_total(): void
    {
        $ruta = base_path('tests/Fixtures/acceso_datos_baseline.json');
        $baseline = json_decode((string) file_get_contents($ruta), true, 512, JSON_THROW_ON_ERROR);

        $this->assertArrayHasKey('total', $baseline);
        $this->assertArrayHasKey('archivos', $baseline);
        $this->assertGreaterThanOrEqual(0, $baseline['total']);
        $this->assertIsArray($baseline['archivos']);
        $this->assertSame($baseline['total'], array_sum(array_column($baseline['archivos'], 'total')));
    }
}
