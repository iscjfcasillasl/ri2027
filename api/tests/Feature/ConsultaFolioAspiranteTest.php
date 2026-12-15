<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ConsultaFolioAspiranteTest extends TestCase
{
    #[Test]
    public function rechaza_peticion_sin_curp_valida(): void
    {
        $response = $this->getJson('/api/consulta-folio-aspirante?curp=CURPCORTA');
        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
    }

    #[Test]
    public function retorna_404_para_curp_no_registrada(): void
    {
        $response = $this->getJson('/api/consulta-folio-aspirante?curp=CURPINEXIS00000000');
        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
        ]);
    }

    #[Test]
    public function consulta_folio_aspirante_registrado_exitosamente(): void
    {
        $inscrito = DB::table('vw_inscripciones_aspirantes')->first();
        if (!$inscrito) {
            $this->markTestSkipped('No hay aspirantes registrados para probar.');
        }

        $response = $this->getJson('/api/consulta-folio-aspirante?curp=' . $inscrito->curp_alumno);
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'registro' => [
                'folio_participante',
                'folio_inscripcion',
                'nombre_completo',
                'nombre_plantel',
                'subsistema',
                'codigo_estado',
                'estado_texto',
                'es_confirmado',
            ]
        ]);
    }
}
