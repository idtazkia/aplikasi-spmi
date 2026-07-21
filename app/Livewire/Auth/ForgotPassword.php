<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.auth')]
class ForgotPassword extends Component
{
    public string $email = '';
    public bool $sent = false;

    /**
     * Kirim tautan reset password. Menerima email ATAU username (nip);
     * bila nip, diterjemahkan ke email pemilik. Pesan sukses selalu generik
     * (tidak membocorkan apakah akun terdaftar).
     */
    public function sendLink(): void
    {
        $this->validate(
            ['email' => 'required|string'],
            ['email.required' => 'Email atau username wajib diisi.']
        );

        $login = trim($this->email);
        $email = str_contains($login, '@')
            ? $login
            : optional(User::where('nip', $login)->first())->email;

        if ($email) {
            Password::sendResetLink(['email' => $email]);
        }

        $this->sent = true;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.auth.forgot-password');
    }
}
