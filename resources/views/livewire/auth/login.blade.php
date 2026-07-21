<div class="w-full login-card" style="max-width:980px">
    <style>
        .login-card input[type=email],
        .login-card input[type=password],
        .login-card input[type=text] { color:#1F2C44; }
        .login-card input::placeholder { color:#94a3b8; opacity:1; }
        .login-card input:focus { outline:none; border-color:#2451a8 !important; box-shadow:0 0 0 3px rgba(36,81,168,0.18); }
        .login-card [x-cloak] { display:none !important; }
        @keyframes spin { to { transform:rotate(360deg); } }
    </style>

    <div style="display:flex;flex-wrap:wrap;width:100%;border-radius:20px;overflow:hidden;box-shadow:0 30px 80px rgba(5,12,30,0.45)">

        {{-- ── Info panel (desktop) ── --}}
        <div class="hidden lg:flex" style="flex:1 1 380px;background:linear-gradient(160deg,#1C3568 0%,#16294F 100%);color:#fff;padding:44px 42px;flex-direction:column;gap:26px;position:relative;overflow:hidden">
            <div style="position:absolute;right:-70px;top:-70px;width:240px;height:240px;border-radius:50%;background:rgba(245,130,31,0.10)"></div>
            <div style="position:absolute;right:30px;bottom:-90px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,0.05)"></div>

            <div style="display:flex;align-items:center;gap:12px;position:relative">
                <div style="width:44px;height:44px;border-radius:12px;background:#fff;display:flex;align-items:center;justify-content:center;flex:none;overflow:hidden">
                    <img src="{{ asset('logo.png') }}" alt="Tazkia" style="width:32px;height:32px;object-fit:contain">
                </div>
                <div style="display:flex;flex-direction:column">
                    <div style="font-size:15px;font-weight:800;letter-spacing:0.02em">SPMI Tazkia</div>
                    <div style="font-size:11.5px;color:rgba(255,255,255,0.65)">Universitas Islam Tazkia</div>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:10px;position:relative">
                <div style="font-size:24px;font-weight:800;line-height:1.3">Sistem Penjaminan Mutu Internal</div>
                <div style="font-size:13.5px;line-height:1.7;color:rgba(255,255,255,0.75)">Satu pintu untuk siklus PPEPP — penetapan standar, monev evaluasi diri, hingga Audit Mutu Internal.</div>
            </div>

            <div style="display:flex;flex-direction:column;gap:14px;margin-top:2px;position:relative">
                @foreach([
                    ['📋','Audit Mutu Internal','Checklist penilaian, temuan & PTK dalam satu alur.'],
                    ['📈','Monev & Evaluasi Diri','Capaian indikator kinerja terpantau per periode.'],
                    ['📂','Dokumen Standar','Kebijakan, manual, standar & formulir SPMI terpusat.'],
                ] as $fitur)
                <div style="display:flex;gap:12px;align-items:flex-start">
                    <div style="width:32px;height:32px;border-radius:9px;background:rgba(245,130,31,0.18);color:#F9A55C;display:flex;align-items:center;justify-content:center;font-size:14px;flex:none">{{ $fitur[0] }}</div>
                    <div style="display:flex;flex-direction:column;gap:2px">
                        <div style="font-size:13px;font-weight:800">{{ $fitur[1] }}</div>
                        <div style="font-size:12px;line-height:1.6;color:rgba(255,255,255,0.65)">{{ $fitur[2] }}</div>
                    </div>
                </div>
                @endforeach
            </div>

            <div style="flex:1"></div>
            <div style="font-size:11.5px;color:rgba(255,255,255,0.5);position:relative">&copy; {{ date('Y') }} Universitas Islam Tazkia &middot; SPMI v1.0</div>
        </div>

        {{-- ── Form panel ── --}}
        <div style="flex:1 1 420px;background:#fff;padding:40px 32px;display:flex;flex-direction:column;gap:18px;justify-content:center">

            {{-- Brand ringkas (mobile — karena panel info disembunyikan) --}}
            <div class="flex lg:hidden" style="align-items:center;gap:10px;margin-bottom:2px">
                <div style="width:40px;height:40px;border-radius:11px;background:#12244A;display:flex;align-items:center;justify-content:center;flex:none;overflow:hidden">
                    <img src="{{ asset('logo.png') }}" alt="Tazkia" style="width:28px;height:28px;object-fit:contain">
                </div>
                <div style="display:flex;flex-direction:column">
                    <div style="font-size:14px;font-weight:800;color:#12244A">SPMI Tazkia</div>
                    <div style="font-size:11px;color:#8592A8">Universitas Islam Tazkia</div>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:4px">
                <div style="font-size:22px;font-weight:800;color:#12244A">Selamat datang kembali</div>
                <div style="font-size:13px;color:#8592A8">Masuk untuk melanjutkan ke SPMI Tazkia.</div>
            </div>

            @if ($errors->has('email'))
            <div style="display:flex;gap:10px;align-items:flex-start;background:#FBE3E1;border:1px solid #F0B6B1;border-radius:10px;padding:10px 14px">
                <span style="font-size:13px">⚠️</span>
                <span style="font-size:12.5px;font-weight:600;color:#8E1D16;line-height:1.5">{{ $errors->first('email') }}</span>
            </div>
            @endif

            {{-- Masuk dengan Google (Socialite) --}}
            <a href="{{ route('auth.google') }}"
                style="display:flex;align-items:center;justify-content:center;gap:10px;border:1px solid #D8DDE8;background:#fff;color:#2A4064;font-size:13.5px;font-weight:700;padding:11px 16px;border-radius:11px;cursor:pointer;text-decoration:none;transition:background .15s"
                onmouseover="this.style.background='#F4F6FB'" onmouseout="this.style.background='#fff'">
                <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>
                Masuk dengan Google
            </a>

            <div style="display:flex;align-items:center;gap:12px">
                <div style="flex:1;height:1px;background:#E3E7F0"></div>
                <span style="font-size:11.5px;font-weight:700;color:#8592A8">atau masuk dengan akun</span>
                <div style="flex:1;height:1px;background:#E3E7F0"></div>
            </div>

            <form wire:submit="login" style="display:flex;flex-direction:column;gap:18px">
                {{-- Username / Email --}}
                <div style="display:flex;flex-direction:column;gap:6px">
                    <label for="login-id" style="font-size:12.5px;font-weight:800;color:#2A4064">Username atau Email</label>
                    <input wire:model="email" id="login-id" type="text" autocomplete="username" placeholder="username / nama@tazkia.ac.id"
                        style="border:1px solid {{ $errors->has('email') ? '#F0B6B1' : '#D8DDE8' }};border-radius:11px;padding:12px 14px;font-size:13.5px;font-family:inherit;background:#fff;width:100%">
                </div>

                {{-- Password --}}
                <div x-data="{ show:false }" style="display:flex;flex-direction:column;gap:6px">
                    <div style="display:flex;align-items:baseline">
                        <label for="login-pw" style="font-size:12.5px;font-weight:800;color:#2A4064;flex:1">Password</label>
                        <a href="{{ route('password.request') }}" style="font-size:12px;font-weight:700;color:#C65A0C"
                           onmouseover="this.style.color='#A34A08'" onmouseout="this.style.color='#C65A0C'">Lupa password?</a>
                    </div>
                    <div style="position:relative">
                        <input wire:model="password" id="login-pw" :type="show ? 'text' : 'password'" autocomplete="current-password" placeholder="Masukkan password"
                            style="border:1px solid {{ $errors->has('password') ? '#F0B6B1' : '#D8DDE8' }};border-radius:11px;padding:12px 46px 12px 14px;font-size:13.5px;font-family:inherit;background:#fff;width:100%">
                        <button type="button" @click="show = !show" title="Tampilkan/sembunyikan password"
                            style="position:absolute;right:6px;top:50%;transform:translateY(-50%);border:none;background:transparent;color:#8592A8;cursor:pointer;padding:8px;display:flex"
                            onmouseover="this.style.color='#2A4064'" onmouseout="this.style.color='#8592A8'">
                            <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    @error('password') <span style="font-size:11.5px;font-weight:600;color:#B3261E">{{ $message }}</span> @enderror
                </div>

                {{-- Remember --}}
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;user-select:none">
                    <input wire:model="remember" type="checkbox" style="width:18px;height:18px;border-radius:5px;accent-color:#2451a8;cursor:pointer;flex:none">
                    <span style="font-size:13px;color:#44536E">Ingat saya di perangkat ini</span>
                </label>

                {{-- Submit --}}
                <button type="submit" wire:loading.attr="disabled" wire:target="login"
                    style="display:flex;align-items:center;justify-content:center;gap:10px;border:none;background:#2451a8;color:#fff;font-size:14.5px;font-weight:800;padding:13px 16px;border-radius:11px;cursor:pointer;transition:background .15s"
                    onmouseover="this.style.background='#1a3670'" onmouseout="this.style.background='#2451a8'">
                    <svg wire:loading wire:target="login" class="animate-spin" style="width:16px;height:16px" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity:0.30" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity:0.9" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="login">Masuk</span>
                    <span wire:loading wire:target="login">Memeriksa…</span>
                </button>
            </form>

            <div style="font-size:12px;color:#8592A8;text-align:center;line-height:1.6">Belum punya akses? Hubungi <span style="font-weight:700;color:#2A4064">Admin LPM</span> untuk pendaftaran akun.</div>
        </div>
    </div>
</div>
