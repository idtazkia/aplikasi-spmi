<div class="w-full max-w-md login-card">
    <style>
        /* Pertegas beda placeholder vs teks ketikan di form login */
        .login-card input { color: #0f172a; }                 /* teks ketik: gelap (slate-900) */
        .login-card input::placeholder { color: #94a3b8; opacity: 1; }  /* placeholder: abu jelas (slate-400) */
    </style>
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 p-8">

        <!-- Logo Area -->
        <div class="text-center mb-8">
            <div class="flex justify-center mb-4">
                <img src="{{ asset('logo.png') }}" alt="Logo Tazkia" class="h-16 w-auto">
            </div>
            <h1 class="text-2xl font-bold text-slate-800">SPMI Tazkia</h1>
            <p class="text-slate-500 text-sm mt-1">Sistem Penjaminan Mutu Internal</p>
            <p class="text-slate-400 text-xs">Universitas Islam Tazkia</p>
        </div>

        <form wire:submit="login">
            @if ($errors->has('email'))
                <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg">
                    <p class="text-sm text-red-600">{{ $errors->first('email') }}</p>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
                    <input wire:model="email" type="email" placeholder="nama@tazkia.ac.id"
                        class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm transition-colors focus:outline-none focus:border-transparent @error('email') border-red-400 @enderror"
                        style="--tw-ring-color: #2451a8;"
                        onfocus="this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.2)'; this.style.borderColor='#2451a8';"
                        onblur="this.style.boxShadow=''; this.style.borderColor='';">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
                    <input wire:model="password" type="password" placeholder="••••••••"
                        class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm transition-colors focus:outline-none focus:border-transparent @error('password') border-red-400 @enderror"
                        onfocus="this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.2)'; this.style.borderColor='#2451a8';"
                        onblur="this.style.boxShadow=''; this.style.borderColor='';">
                    @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input wire:model="remember" type="checkbox"
                               class="w-4 h-4 rounded border-slate-300"
                               style="accent-color: #2451a8;">
                        <span class="text-sm text-slate-600">Ingat saya</span>
                    </label>
                    <a href="{{ route('password.request') }}"
                       class="text-sm font-medium transition-colors"
                       style="color: #f07820;"
                       onmouseover="this.style.color='#d96010'"
                       onmouseout="this.style.color='#f07820'">
                        Lupa password?
                    </a>
                </div>

                <button type="submit"
                    class="w-full py-2.5 px-4 text-white font-semibold rounded-lg transition-opacity disabled:opacity-60"
                    style="background-color: #2451a8;"
                    onmouseover="this.style.backgroundColor='#1d4492'"
                    onmouseout="this.style.backgroundColor='#2451a8'"
                    wire:loading.attr="disabled">
                    <span wire:loading.remove>Masuk</span>
                    <span wire:loading class="flex items-center justify-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Memproses...
                    </span>
                </button>
            </div>
        </form>

        <!-- Divider with brand accent -->
        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-center gap-2">
            <div class="w-3 h-0.5 rounded" style="background-color: #2451a8;"></div>
            <div class="w-3 h-0.5 rounded" style="background-color: #f07820;"></div>
        </div>

        <p class="text-center text-xs text-slate-400 mt-3">
            &copy; {{ date('Y') }} Universitas Islam Tazkia &middot; SPMI v1.0
        </p>
    </div>
</div>
