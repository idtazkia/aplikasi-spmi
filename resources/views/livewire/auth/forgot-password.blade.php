<div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 p-8">
        <div class="text-center mb-8">
            <div class="w-14 h-14 bg-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Lupa Password</h1>
            <p class="text-slate-500 text-sm mt-1">Masukkan email atau username Anda untuk reset password</p>
        </div>

        @if($sent)
            <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800 flex gap-2">
                <svg class="w-5 h-5 flex-none mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Jika email/username terdaftar, kami telah mengirim tautan reset password ke email terkait. Silakan cek kotak masuk (dan folder <b>Spam</b>). Tautan berlaku 60 menit.</span>
            </div>
            <div class="text-center mt-6">
                <a href="{{ route('login') }}" class="text-sm text-blue-600 hover:text-blue-700 font-medium">Kembali ke Login</a>
            </div>
        @else
            <form wire:submit="sendLink" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Email atau Username</label>
                    <input wire:model="email" type="text" placeholder="nama@tazkia.ac.id"
                        class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="sendLink"
                    class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition-colors disabled:opacity-60 inline-flex items-center justify-center gap-2">
                    <svg wire:loading wire:target="sendLink" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    <span wire:loading.remove wire:target="sendLink">Kirim Link Reset</span>
                    <span wire:loading wire:target="sendLink">Mengirim…</span>
                </button>

                <div class="text-center">
                    <a href="{{ route('login') }}" class="text-sm text-blue-600 hover:text-blue-700 font-medium">Kembali ke Login</a>
                </div>
            </form>
        @endif

        <p class="text-center text-xs text-slate-400 mt-6">
            &copy; {{ date('Y') }} Universitas Islam Tazkia &middot; SPMI v1.0
        </p>
    </div>
</div>
