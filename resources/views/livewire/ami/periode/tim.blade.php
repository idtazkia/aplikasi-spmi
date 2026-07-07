<div>
    @section('title', 'Tim Auditor — ' . $periode->nama)
    @section('breadcrumb')
        <a href="{{ route('ami.periode.index') }}" class="text-slate-400 hover:text-slate-600">AMI</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.periode.index') }}" class="text-slate-400 hover:text-slate-600">Periode</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Tim Auditor</span>
    @endsection

    <div class="flex items-center justify-between gap-4 mb-5">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Penjaminan Mutu · AMI
            </span>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-tight" style="color:#0E1F33;">Tim Auditor Periode</h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">{{ $periode->nama }} — tetapkan Ketua, Sekretaris &amp; Anggota (analog SK). Penjadwalan audit hanya memilih dari tim ini.</p>
        </div>
        <div class="flex items-center gap-2">
            @if($periode->ketuaTim()->exists())
            <a href="{{ route('ami.periode.sk', $periode) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold" style="background:#fff;color:#1A4F8A;border:1px solid #c7d7f5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Cetak SK (PDF)
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">{{ session('success') }}</div>
    @endif

    <form wire:submit="save" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold text-slate-700">Susunan Tim</h3></div>
                <div class="px-5 py-4 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Ketua Tim <span class="text-red-500">*</span></label>
                            <select wire:model="ketua_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('ketua_id') border-red-400 @enderror">
                                <option value="">-- Pilih Ketua --</option>
                                @foreach($auditors as $a)
                                <option value="{{ $a->id }}">{{ $a->user?->nama_lengkap }} — {{ $a->user?->unitKerja?->nama_unit ?? '-' }}</option>
                                @endforeach
                            </select>
                            @error('ketua_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Sekretaris</label>
                            <select wire:model="sekretaris_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('sekretaris_id') border-red-400 @enderror">
                                <option value="">-- Opsional --</option>
                                @foreach($auditors as $a)
                                <option value="{{ $a->id }}">{{ $a->user?->nama_lengkap }} — {{ $a->user?->unitKerja?->nama_unit ?? '-' }}</option>
                                @endforeach
                            </select>
                            @error('sekretaris_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Anggota <span class="text-[10px] font-normal text-slate-400">(boleh banyak)</span> <span class="text-red-500">*</span></label>
                        <select multiple wire:model="anggota" size="8" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-sm @error('anggota') border-red-400 @enderror">
                            @foreach($auditors as $a)
                            <option value="{{ $a->id }}">{{ $a->user?->nama_lengkap }} — {{ $a->user?->unitKerja?->nama_unit ?? '-' }} ({{ $a->statusLabel() }})</option>
                            @endforeach
                        </select>
                        @error('anggota') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        <p class="mt-1 text-[11px] text-slate-400">Tahan Ctrl/Cmd untuk memilih banyak. Ketua/Sekretaris otomatis dikeluarkan dari daftar anggota saat disimpan.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold text-slate-700">Dasar Penetapan (SK)</h3></div>
                <div class="px-5 py-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nomor SK</label>
                        <input wire:model="sk_no" type="text" placeholder="cth. 42/IT-TAZ/SK/2026" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal SK</label>
                        <input wire:model="sk_tanggal" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex flex-col gap-2">
                        <button type="submit" class="w-full px-5 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#1A4F8A" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading.remove wire:target="save">Simpan Tim</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                        <a href="{{ route('ami.periode.index') }}" class="w-full text-center px-5 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Kembali</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
