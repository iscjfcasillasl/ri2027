<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use App\Services\ConvocatoriaPublicadaService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Convocatoria Oficial — Reto Iguana | ITNN')]
class Convocatorias extends Component
{
    public string $filtroSeccion = '';

    public function render()
    {
        $contexto = app(ConvocatoriaPublicadaService::class)->obtenerContextoOficial();
        $convocatoria = $contexto['convocatoriaModelo'] ?? $contexto['convocatoria'];

        $seccionesVivas = $contexto['secciones'];
        $busq = mb_strtolower(trim($this->filtroSeccion));
        if ($busq !== '') {
            $seccionesVivas = $seccionesVivas->filter(function (object $row) use ($busq): bool {
                return str_contains(mb_strtolower((string) ($row->titulo_seccion ?? '')), $busq)
                    || str_contains(mb_strtolower((string) ($row->nombre_tipo_seccion ?? '')), $busq)
                    || str_contains(mb_strtolower((string) ($row->contenido_texto ?? '')), $busq);
            })->values();
        }

        $titulo = 'Convocatoria Oficial — ' . ($convocatoria?->nombre ?? 'Reto Iguana') . ' | ITNN';

        return view('livewire.paginas.convocatorias', [
            'convocatoria'        => $convocatoria,
            'fases'               => $contexto['fases'],
            'seccionesVivas'      => $seccionesVivas,
            'gruposBases'         => $contexto['gruposBases'],
            'casosNoPrevistos'    => $contexto['casosNoPrevistos'],
            'hitosVigentes'       => $contexto['hitos'],
            'estimulos'           => $contexto['estimulos'],
            'ejes'                => $contexto['ejes'],
            'perfilInstitucional' => $contexto['perfilInstitucional'],
        ])->layout('components.layouts.app', [
            'title' => $titulo,
        ]);
    }
}
