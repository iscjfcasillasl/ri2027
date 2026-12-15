<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Aviso de Privacidad — Reto Iguana ITNN')]
class Privacidad extends Component
{
    public function render()
    {
        return view('livewire.paginas.privacidad');
    }
}
