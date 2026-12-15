<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Términos de Uso y Bases de Participación — Reto Iguana ITNN')]
class Terminos extends Component
{
    public function render()
    {
        return view('livewire.paginas.terminos');
    }
}
