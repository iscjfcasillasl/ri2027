<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use App\Services\ConvocatoriaPublicadaService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Planteles EMS Validados — Reto Iguana | ITNN')]
class Planteles extends Component
{
    public function render()
    {
        $contexto = app(ConvocatoriaPublicadaService::class)->obtenerContextoOficial();
        $convocatoria = $contexto['convocatoriaModelo'] ?? $contexto['convocatoria'];
        $titulo = 'Planteles Validados — ' . ($convocatoria?->nombre ?? 'Reto Iguana') . ' | ITNN';

        return view('livewire.paginas.planteles', [
            'convocatoria'       => $convocatoria,
            'plantelesValidados' => $contexto['plantelesValidados'],
        ])->layout('components.layouts.app', [
            'title' => $titulo,
        ]);
    }
}
