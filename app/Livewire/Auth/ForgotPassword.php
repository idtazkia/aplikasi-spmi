<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.auth')]
class ForgotPassword extends Component
{
    public string $email = '';

    public function render(): \Illuminate\View\View
    {
        return view('livewire.auth.forgot-password');
    }
}
