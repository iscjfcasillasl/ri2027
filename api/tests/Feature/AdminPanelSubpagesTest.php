<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminPanelSubpagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_superadmin_accede_todas_las_subpaginas_sin_errores(): void
    {
        $superadmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();
        $convocatoria = Convocatoria::where('activo', true)->first() ?? Convocatoria::first();

        // 1. Crear evaluador
        $respCrearEval = $this->actingAs($superadmin, 'web')->get('/admin/evaluadores-plantel/crear');
        $respCrearEval->assertStatus(200);

        // 2. Editar convocatoria
        if ($convocatoria) {
            $respEditConv = $this->actingAs($superadmin, 'web')->get("/admin/convocatorias/{$convocatoria->codigo_convocatoria}/edit");
            $respEditConv->assertStatus(200);
        }
    }
}
