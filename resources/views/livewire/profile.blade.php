<div class="w-full max-w-3xl">
    @section('title', 'Profil Saya')

    {{-- Header --}}
    <div class="mb-6">
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
            Akun
        </span>
        <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
            Profil <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Saya</span>
        </h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Informasi akun dan ubah password.</p>
    </div>

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-5 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Informasi akun --}}
    <div class="bg-white rounded-xl p-5 mb-5" style="border:1px solid #E4E2DB;">
        <h2 class="text-sm font-bold text-slate-700 mb-4">Informasi Akun</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">Nama Lengkap</div>
                <div class="text-sm text-slate-800 mt-0.5">{{ $user->nama_lengkap }}</div>
            </div>
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">Email</div>
                <div class="text-sm text-slate-800 mt-0.5">{{ $user->email }}</div>
            </div>
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">NIP</div>
                <div class="text-sm text-slate-800 mt-0.5">{{ $user->nip ?: '—' }}</div>
            </div>
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">Unit Kerja</div>
                <div class="text-sm text-slate-800 mt-0.5">{{ $user->unitKerja?->nama_unit ?? '—' }}</div>
            </div>
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">Peran</div>
                <div class="text-sm text-slate-800 mt-0.5">
                    @forelse($user->roles as $r)<span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold" style="background:#dbe7f5;color:#1A4F8A;">{{ $r->name }}</span> @empty — @endforelse
                </div>
            </div>
        </div>
        <p class="text-xs text-slate-400 mt-4">Untuk mengubah nama, email, unit, atau peran — hubungi admin (Manajemen Pengguna).</p>
    </div>

    {{-- Ubah password --}}
    <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
        <h2 class="text-sm font-bold text-slate-700 mb-1">Ubah Password</h2>
        <p class="text-xs text-slate-500 mb-4">Demi keamanan, masukkan password saat ini lalu password baru (minimal 8 karakter).</p>

        <form wire:submit="updatePassword" class="space-y-4 max-w-md">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Password Saat Ini <span class="text-red-500">*</span></label>
                <input wire:model="current_password" type="password" autocomplete="current-password"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('current_password') border-red-400 @enderror">
                @error('current_password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Password Baru <span class="text-red-500">*</span></label>
                <input wire:model="new_password" type="password" autocomplete="new-password" placeholder="minimal 8 karakter"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('new_password') border-red-400 @enderror">
                @error('new_password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                <input wire:model="new_password_confirmation" type="password" autocomplete="new-password"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
            </div>
            <div class="pt-1">
                <button type="submit" wire:loading.attr="disabled" wire:target="updatePassword"
                    class="px-5 py-2 text-sm font-semibold text-white rounded-lg disabled:opacity-60" style="background-color:#2451a8;">
                    <span wire:loading.remove wire:target="updatePassword">Simpan Password Baru</span>
                    <span wire:loading wire:target="updatePassword">Menyimpan…</span>
                </button>
            </div>
        </form>
    </div>
</div>
