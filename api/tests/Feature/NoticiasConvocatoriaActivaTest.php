<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NoticiasConvocatoriaActivaTest extends TestCase
{
    #[Test]
    public function publicaciones_en_vista_vigente_pertenecen_estrictamente_a_la_convocatoria_activa(): void
    {
        $convActiva = DB::table('convocatorias')
            ->where('activo', 1)
            ->where('es_sandbox', 0)
            ->orderByDesc('anio')
            ->value('codigo_convocatoria');

        $this->assertNotNull($convActiva);

        $noticias = DB::table('vw_noticias_comunicados_vigentes')->get();
        $this->assertNotEmpty($noticias);

        foreach ($noticias as $n) {
            $this->assertEquals($convActiva, $n->codigo_convocatoria);
        }
    }

    #[Test]
    public function comentarios_vigentes_pertenecen_estrictamente_a_la_convocatoria_activa(): void
    {
        $convActiva = DB::table('convocatorias')
            ->where('activo', 1)
            ->where('es_sandbox', 0)
            ->orderByDesc('anio')
            ->value('codigo_convocatoria');

        $this->assertNotNull($convActiva);

        $comentarios = DB::table('vw_noticias_comentarios_vigentes')->get();

        foreach ($comentarios as $c) {
            $this->assertEquals($convActiva, $c->codigo_convocatoria);
        }
        $this->assertTrue(true);
    }

    #[Test]
    public function sp_insertar_comentario_rechaza_estudiante_no_confirmado(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        // Intentar registrar un comentario con un CURP no confirmado
        DB::statement('CALL sp_insertar_comentario_estudiante(?, ?, ?, ?)', [
            'COM-TEST-REJECT',
            'NOT-DIR-2027-01',
            'CURP_INEXISTENTE_00',
            'Comentario de prueba que debe ser rechazado'
        ]);
    }

    #[Test]
    public function pagina_editorial_renderiza_con_imagen_en_bloque_de_titulo(): void
    {
        $response = $this->get('/noticias/NOT-PLAN-2027-01');

        $response->assertStatus(200);
        $response->assertSee('Avance del 85.4% en la Meta de Cobertura');
        // Debe contener el contenedor de la imagen en el título
        $response->assertSee('logo-itnn.webp');
        // No debe contener el bloque antiguo de portada masiva de 460px
        $response->assertDontSee('max-h-[460px]');
    }
}
