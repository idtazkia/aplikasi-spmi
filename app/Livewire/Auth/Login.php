<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;

#[Layout('layouts.auth')]
class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function login(): void
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (!Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->addError('email', 'Email atau password salah.');
            return;
        }

        if (!auth()->user()->is_active) {
            Auth::logout();
            $this->addError('email', 'Akun Anda tidak aktif. Hubungi administrator.');
            return;
        }

        session()->regenerate();

        // Pengguna dengan >1 konteks (multi-unit dan/atau auditor) → pilih konteks dulu.
        $tujuan = auth()->user()->hasMultipleContexts()
            ? route('context.choose')
            : route('dashboard');
        $this->redirect($tujuan, navigate: true);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.auth.login');
    }
}
