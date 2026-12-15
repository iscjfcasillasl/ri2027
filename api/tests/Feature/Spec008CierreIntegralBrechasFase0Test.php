<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite integral SPEC-008 (Cierre Integral de Brechas Fase 0):
 * - FKs explícitas en `usuario_planteles` (`fk_usuario_planteles_persona`, `fk_usuario_planteles_plantel`).
 * - Cero secreto fallback quemado en `python/generador_actas_constancias.py`.
 * - Unidad `systemd` nativa para `servidor_analitica.py` (`:8005`).
 * - `README.md` raíz sincronizado con Laravel 13 / `reto_iguanas_v2` / `docs/manuales/README_MANUALES.md`.
 * - Cero `onchange=` y cero `onclick=` en `seccion_test_vocacional.blade.php`.
 */
class Spec008CierreIntegralBrechasFase0Test extends TestCase
{
    public function test_usuario_planteles_posee_claves_foraneas_integridad_abac(): void
    {
        $fks = collect(DB::select(
            "SELECT CONSTRAINT_NAME
             FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'usuario_planteles'
               AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        ))->pluck('CONSTRAINT_NAME')->all();

        $this->assertContains('fk_usuario_planteles_persona', $fks);
        $this->assertContains('fk_usuario_planteles_plantel', $fks);
    }

    public function test_python_generador_actas_sin_secreto_quemado_y_systemd_analitica_presente(): void
    {
        $root = dirname(base_path());

        $pyPath = $root . '/python/generador_actas_constancias.py';
        $this->assertFileExists($pyPath);
        $py = File::get($pyPath);
        $this->assertStringNotContainsString('ITNN_RETO_IGUANA_2026_STEM_SECRET', $py);
        $this->assertStringContainsString('RETO_IGUANA_ACTAS_SECRET', $py);

        $unitPath = $root . '/deploy/produccion-nativo-1k/systemd/retoiguana-analitica-py.service';
        $this->assertFileExists($unitPath);
        $unit = File::get($unitPath);
        $this->assertStringContainsString('servidor_analitica.py', $unit);
        $this->assertStringContainsString('127.0.0.1', $unit);
        $this->assertStringContainsString('8005', $unit);
        $this->assertStringContainsString('NoNewPrivileges=true', $unit);
    }

    public function test_readme_actualizado_y_test_vocacional_sin_onchange_ni_onclick(): void
    {
        $readme = File::get(dirname(base_path()) . '/README.md');
        $this->assertStringContainsString('Laravel | 13.x', $readme);
        $this->assertStringContainsString('DB_DATABASE=reto_iguanas_v2', $readme);
        $this->assertStringContainsString('docs/manuales/README_MANUALES.md', $readme);
        $this->assertStringNotContainsString('DB_DATABASE=reto_iguanas`', $readme);

        $vocBlade = File::get(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $this->assertStringNotContainsString('onclick=', $vocBlade);
        $this->assertStringNotContainsString('onchange=', $vocBlade);
        $this->assertStringContainsString('data-voc-change-opcion="1"', $vocBlade);
    }
}
