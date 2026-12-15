<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Publicación Oficial de Resultados — Reto Iguana 2027')]
class Resultados extends Component
{
    public ?string $filtroEje = null;

    public function mount(): void
    {
        $primerEje = DB::table('vw_cat_ejes_conocimiento_activos')->first();
        if ($primerEje) {
            $this->filtroEje = $primerEje->codigo_eje;
        }
    }

    public function cambiarEje(string $codigoEje): void
    {
        $this->filtroEje = $codigoEje;
    }

    public function render()
    {
        $ejes = DB::table('vw_cat_ejes_conocimiento_activos')->get();

        // Consulta mediante Stored Procedure institucional
        $resultados = collect(DB::select('CALL sp_consultar_resultados_oficiales(?)', [$this->filtroEje]));

        $totalPublicados = DB::table('vw_resultados_oficiales_evento')->count();

        return view('livewire.paginas.resultados', [
            'ejes' => $ejes,
            'resultados' => $resultados,
            'totalPublicados' => $totalPublicados,
        ]);
    }
}
