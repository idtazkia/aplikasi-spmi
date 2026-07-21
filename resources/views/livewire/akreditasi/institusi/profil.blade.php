<div class="w-full">
    @section('title', 'Profil Institusi')
    @php $bisaKelola = auth()->user()->canManageAkreditasiInstitusi(); @endphp

    <div class="mb-6">
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
            Master Data · Institusi
        </span>
        <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
            Profil <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Institusi</span>
        </h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Identitas resmi perguruan tinggi — rujukan untuk dokumen, kop, & laporan.</p>
    </div>

    @if(session('success'))
    <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)" class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <form wire:submit="save" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Logo --}}
        <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
            <h3 class="text-sm font-bold text-slate-700 mb-3">Logo Institusi</h3>
            <div class="aspect-square rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden mb-3">
                @if($logo_file)
                    <img src="{{ $logo_file->temporaryUrl() }}" class="w-full h-full object-contain p-3" alt="Preview">
                @elseif($profil->logoDocument)
                    <img src="{{ asset('storage/'.$profil->logoDocument->file_path) }}" class="w-full h-full object-contain p-3" alt="Logo">
                @else
                    <span class="text-xs text-slate-400">Belum ada logo</span>
                @endif
            </div>
            @if($bisaKelola)
            <input wire:model="logo_file" type="file" accept="image/*" class="w-full text-xs">
            @error('logo_file')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            <p class="text-[11px] text-slate-400 mt-1">PNG/JPG, maks 5MB.</p>
            @endif
        </div>

        {{-- Identitas --}}
        <div class="lg:col-span-2 bg-white rounded-xl p-5 space-y-4" style="border:1px solid #E4E2DB;">
            <h3 class="text-sm font-bold text-slate-700">Identitas Perguruan Tinggi</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Resmi <span class="text-red-500">*</span></label>
                    <input wire:model="nama_resmi" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    @error('nama_resmi')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Singkat</label>
                    <input wire:model="nama_singkat" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Badan Penyelenggara</label>
                    <input wire:model="badan_penyelenggara" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode PT (PDDikti)</label>
                    <input wire:model="kode_pt" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">NPSN</label>
                    <input wire:model="npsn" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Alamat</label>
                    <textarea wire:model="alamat" rows="2" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kota/Kabupaten</label>
                    <input wire:model="kota" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Provinsi</label>
                    <input wire:model="provinsi" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode Pos</label>
                    <input wire:model="kode_pos" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Telepon</label>
                    <input wire:model="telepon" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
                    <input wire:model="email" type="email" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    @error('email')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Website</label>
                    <input wire:model="website" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pimpinan (Rektor)</label>
                    <input wire:model="nama_pimpinan" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Jabatan Pimpinan</label>
                    <input wire:model="jabatan_pimpinan" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Berdiri</label>
                    <input wire:model="tahun_berdiri" type="number" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    @error('tahun_berdiri')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">No. SK Pendirian</label>
                    <input wire:model="no_sk_pendirian" type="text" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal SK Pendirian</label>
                    <input wire:model="tanggal_sk_pendirian" type="date" @disabled(!$bisaKelola) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
            </div>
            <div class="lg:col-span-3 rounded-xl border border-slate-200 p-4" style="background:#f8fafc">
                <h4 class="text-sm font-bold text-slate-700 mb-0.5">Publikasi Dokumen SPMI (Verifikasi Publik)</h4>
                <p class="text-xs text-slate-500 mb-2">
                    Halaman publik (Permendiktisaintek 39/2025):
                    <a href="{{ route('publik.spmi') }}" target="_blank" rel="noopener" class="text-blue-600 underline font-medium">{{ url('/dokumen-publik') }}</a>
                    — dokumen tampil publik jika ditandai <strong>Publik</strong> di menu Kebijakan/Manual/Formulir.
                </p>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model="standar_mutu_publik" @disabled(!$bisaKelola) class="rounded" style="accent-color:#2451a8">
                    Tampilkan <strong>Katalog Standar Mutu</strong> (pernyataan &amp; indikator) di halaman publik
                </label>
            </div>
            @if($bisaKelola)
            <div class="flex items-center justify-end pt-2">
                <button type="submit" class="px-5 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8">
                    <span wire:loading.remove wire:target="save">Simpan Profil</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </button>
            </div>
            @else
            <p class="text-xs text-slate-400">Anda hanya dapat melihat. Pengubahan profil institusi memerlukan peran LPM / Pimpinan Universitas.</p>
            @endif
        </div>
    </form>
</div>
