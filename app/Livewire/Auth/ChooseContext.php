<?php

namespace App\Livewire\Auth;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.auth')]
class ChooseContext extends Component
{
    public function mount()
    {
        // Tak perlu memilih bila hanya punya ≤1 konteks.
        if (! auth()->user()->hasMultipleContexts()) {
            return redirect()->route('dashboard');
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.auth.choose-context', [
            'contexts' => auth()->user()->availableContexts(),
        ]);
    }
}
