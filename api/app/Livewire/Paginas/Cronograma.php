<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use App\Services\ConvocatoriaPublicadaService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Cronograma Oficial — Reto Iguana | ITNN')]
class Cronograma extends Component
{
    public function render()
    {
        $contexto = app(ConvocatoriaPublicadaService::class)->obtenerContextoOficial();
        $convocatoria = $contexto['convocatoriaModelo'] ?? $contexto['convocatoria'];
        $titulo = 'Cronograma Oficial — ' . ($convocatoria?->nombre ?? 'Reto Iguana') . ' | ITNN';

        return view('livewire.paginas.cronograma', [
            'convocatoria'        => $convocatoria,
            'fases'               => $contexto['fases'],
            'hitos'               => $contexto['hitos'],
            'cronograma'          => $contexto['cronograma'],
            'casosNoPrevistos'    => $contexto['casosNoPrevistos'],
            'perfilInstitucional' => $contexto['perfilInstitucional'],
        ])->layout('components.layouts.app', [
            'title' => $titulo,
        ]);
    }
}
