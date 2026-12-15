<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use App\Models\Convocatoria;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Contacto y Sede Oficial — Reto Iguana ITNN')]
class Contacto extends Component
{
    public function render()
    {
        try {
            $convocatoria = Convocatoria::where('activo', true)
                ->orderByDesc('anio')
                ->first();
        } catch (\Throwable $e) {
            $convocatoria = null;
        }

        return view('livewire.paginas.contacto', [
            'convocatoria' => $convocatoria,
        ]);
    }
}
