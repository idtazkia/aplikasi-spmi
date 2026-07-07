<?php

namespace App\Livewire\Mutu;

use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class SasaranIndex extends Component
{
    public function render(): \Illuminate\View\View
    {
        return view('livewire.mutu.sasaran-index');
    }
}
