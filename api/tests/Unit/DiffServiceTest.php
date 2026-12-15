<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Workspace\DiffService;
use Tests\TestCase;

class DiffServiceTest extends TestCase
{
    public function test_textos_iguales_no_generan_diff(): void
    {
        $diff = (new DiffService())->unificado("a\nb\nc", "a\nb\nc");

        $this->assertSame([], $diff['lineas']);
        $this->assertSame(0, $diff['agregadas']);
        $this->assertSame(0, $diff['eliminadas']);
        $this->assertFalse($diff['truncado']);
    }

    public function test_detecta_lineas_agregadas_eliminadas_y_contexto(): void
    {
        $anterior = "linea 1\nlinea 2\nlinea 3\nlinea 4";
        $actual = "linea 1\nlinea 2 modificada\nlinea 3\nlinea 5\nlinea 4";

        $diff = (new DiffService())->unificado($anterior, $actual, 1);

        $this->assertSame(2, $diff['agregadas']);
        $this->assertSame(1, $diff['eliminadas']);

        $tipos = array_column($diff['lineas'], 'tipo');
        $this->assertContains('hunk', $tipos);
        $this->assertContains('ctx', $tipos);
        $this->assertContains('add', $tipos);
        $this->assertContains('del', $tipos);
    }

    public function test_archivo_nuevo_y_eliminado(): void
    {
        $servicio = new DiffService();

        $nuevo = $servicio->unificado('', "a\nb");
        $this->assertSame(2, $nuevo['agregadas']);
        $this->assertSame(0, $nuevo['eliminadas']);

        $eliminado = $servicio->unificado("a\nb", '');
        $this->assertSame(0, $eliminado['agregadas']);
        $this->assertSame(2, $eliminado['eliminadas']);
    }

    public function test_trunca_archivos_grandes(): void
    {
        $anterior = implode("\n", array_map(fn (int $i) => 'linea ' . $i, range(1, 50)));
        $actual = $anterior . "\nlinea extra";

        $diff = (new DiffService())->unificado($anterior, $actual, 1, 10);

        $this->assertTrue($diff['truncado']);
        $this->assertLessThanOrEqual(12, count($diff['lineas']));
    }
}
