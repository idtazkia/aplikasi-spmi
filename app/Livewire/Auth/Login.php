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
            'email' => 'required|string',
            'password' => 'required|min:6',
        ], [
            'email.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Terima email ATAU username (nip): pakai kolom email bila mengandung "@", selain itu nip.
        $field = str_contains($this->email, '@') ? 'email' : 'nip';

        if (!Auth::attempt([$field => $this->email, 'password' => $this->password], $this->remember)) {
            $this->addError('email', 'Username/email atau password salah.');
            return;
        }

        if (!auth()->user()->is_active) {
            Auth::logout();
            $this->addError('email', 'Akun Anda tidak aktif. Hubungi administrator.');
            return;
        }

        session()->regenerate();

        // Pengguna dengan >1 konteks (multi-unit dan/atau auditor) → pilih konteks dulu (tautan
        // 'url.intended' — mis. dari email undangan RTM — tetap tersimpan di session sampai
        // ContextController selesai menetapkan konteks, baru dipakai dari sana).
        $tujuan = auth()->user()->hasMultipleContexts()
            ? route('context.choose')
            : session()->pull('url.intended', route('dashboard'));
        $this->redirect($tujuan, navigate: true);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.auth.login');
    }
}
