<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use App\Services\ConvocatoriaPublicadaService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Premiación y Reconocimientos — Reto Iguana | ITNN')]
class Premiacion extends Component
{
    public function render()
    {
        $contexto = app(ConvocatoriaPublicadaService::class)->obtenerContextoOficial();
        $convocatoria = $contexto['convocatoriaModelo'] ?? $contexto['convocatoria'];
        $titulo = 'Premiación y Reconocimientos — ' . ($convocatoria?->nombre ?? 'Reto Iguana') . ' | ITNN';

        return view('livewire.paginas.premiacion', [
            'convocatoria'             => $convocatoria,
            'estimulos'                => $contexto['estimulos'],
            'seccionesReconocimientos' => $contexto['gruposBases']['reconocimientos_vigencia'],
            'casosNoPrevistos'         => $contexto['casosNoPrevistos'],
        ])->layout('components.layouts.app', [
            'title' => $titulo,
        ]);
    }
}
