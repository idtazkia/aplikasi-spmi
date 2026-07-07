<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Profile extends Component
{
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => 'required|current_password',
            'new_password'     => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.required'         => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini salah.',
            'new_password.required'             => 'Password baru wajib diisi.',
            'new_password.confirmed'            => 'Konfirmasi password baru tidak cocok.',
            'new_password.different'            => 'Password baru harus berbeda dari password saat ini.',
            'new_password.min'                  => 'Password baru minimal 8 karakter.',
        ]);

        auth()->user()->update(['password' => Hash::make($this->new_password)]);

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        session()->flash('success', 'Password berhasil diubah.');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.profile', ['user' => auth()->user()->loadMissing('unitKerja', 'roles')]);
    }
}
