<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Suite SPEC-009 — Integridad Referencial Total en `noticias_reacciones` y `plantel_ventana_eje`.
 */
class Spec009IntegridadReferencialNoticiasYVentanasEjeTest extends TestCase
{
    public function test_noticias_reacciones_y_plantel_ventana_eje_poseen_todas_sus_claves_foraneas(): void
    {
        $fksNoticias = collect(DB::select(
            "SELECT CONSTRAINT_NAME
             FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'noticias_reacciones'
               AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        ))->pluck('CONSTRAINT_NAME')->all();

        $this->assertContains('fk_noticias_reacciones_noticia', $fksNoticias);
        $this->assertContains('fk_noticias_reacciones_persona', $fksNoticias);

        $fksVentana = collect(DB::select(
            "SELECT CONSTRAINT_NAME
             FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'plantel_ventana_eje'
               AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        ))->pluck('CONSTRAINT_NAME')->all();

        $this->assertContains('fk_pve_convocatoria', $fksVentana);
        $this->assertContains('fk_pve_plantel', $fksVentana);
        $this->assertContains('fk_pve_eje', $fksVentana);
        $this->assertContains('fk_pve_autorizo', $fksVentana);
    }
}
