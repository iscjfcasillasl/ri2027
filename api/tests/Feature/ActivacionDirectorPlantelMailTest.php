<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ActivacionDirectorPlantelMailable;
use Tests\TestCase;

/**
 * Verifica el correo de designación/activación del director de un plantel
 * participante (PLA-049): enlace de activación para cuentas nuevas y
 * confirmación para cuentas ya activas.
 */
class ActivacionDirectorPlantelMailTest extends TestCase
{
    public function test_correo_de_cuenta_nueva_incluye_enlace_de_activacion_y_datos_del_plantel(): void
    {
        $mailable = new ActivacionDirectorPlantelMailable(
            nombreDirector: 'ANA PRUEBA DIRECTORA',
            curp: 'TSTD850101HNNRRA01',
            correo: 'directora.plantel@ems-pruebas.edu.mx',
            nombrePlantel: 'CBTIS 100 - PLANTEL DIRECTOR',
            clavePlantel: '18TST0001A',
            codigoConvocatoria: 'CONV2027',
            nombreConvocatoria: 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
            enlaceActivacion: 'https://reto-iguana.test/activar-cuenta/token-de-prueba',
            cuentaNueva: true,
        );

        $html = $mailable->render();

        $this->assertStringContainsString('Activación de cuenta del director(a)', $html);
        $this->assertStringContainsString('Activar cuenta y confirmar plantel', $html);
        $this->assertStringContainsString('token-de-prueba', $html);
        $this->assertStringContainsString('18TST0001A', $html);
        $this->assertStringContainsString('directora.plantel@ems-pruebas.edu.mx', $html);
    }

    public function test_correo_de_cuenta_existente_no_incluye_enlace_de_activacion(): void
    {
        $mailable = new ActivacionDirectorPlantelMailable(
            nombreDirector: 'LUIS PRUEBA EXISTENTE',
            curp: 'TSTE900202MNNRRB02',
            correo: 'director.existente@ems-pruebas.edu.mx',
            nombrePlantel: 'CBTIS 200 - OTRO PLANTEL',
            clavePlantel: '18TST0002B',
            codigoConvocatoria: 'CONV2027',
            nombreConvocatoria: 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
            enlaceActivacion: null,
            cuentaNueva: false,
        );

        $html = $mailable->render();

        $this->assertStringContainsString('Plantel participante confirmado', $html);
        $this->assertStringContainsString('Su cuenta de acceso ya se encuentra activa', $html);
        $this->assertStringNotContainsString('Activar cuenta y confirmar plantel', $html);
        $this->assertStringNotContainsString('token-de-prueba', $html);
    }
}
