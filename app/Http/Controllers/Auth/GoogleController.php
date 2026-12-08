<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /** Alihkan ke halaman izin Google. */
    public function redirect()
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Login Google belum dikonfigurasi. Hubungi administrator.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    /** Tangani callback dari Google. */
    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Gagal masuk dengan Google. Silakan coba lagi.',
            ]);
        }

        // Cocokkan ke user SPMI yang SUDAH terdaftar (by google_id atau email). Tidak auto-daftar.
        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Email Google (' . $googleUser->getEmail() . ') belum terdaftar di SPMI. Hubungi Admin LPM.',
            ]);
        }

        if (! $user->is_active) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda tidak aktif. Hubungi administrator.',
            ]);
        }

        // Tautkan akun Google pada login pertama (lengkapi google_id & avatar).
        $user->forceFill([
            'google_id' => $user->google_id ?: $googleUser->getId(),
            'avatar' => $googleUser->getAvatar() ?: $user->avatar,
        ])->save();

        Auth::login($user, true);
        session()->regenerate();

        // Konteks tunggal → lanjut ke tautan tujuan semula (mis. dari email undangan RTM) bila
        // ada; multi-konteks → pilih konteks dulu, 'url.intended' tetap tersimpan sampai dipakai
        // ContextController setelah konteks ditetapkan.
        $tujuan = $user->hasMultipleContexts()
            ? route('context.choose')
            : session()->pull('url.intended', route('dashboard'));

        return redirect()->to($tujuan);
    }
}
