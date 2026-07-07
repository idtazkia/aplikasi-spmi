<div class="w-full">
    @section('title', 'Akreditasi Institusi')
    @php $bisaKelola = auth()->user()->canManageAkreditasiInstitusi(); @endphp

    {{-- Header --}}
    <div class="mb-6 flex items-start justify-between gap-3 flex-wrap">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Akreditasi · Tingkat Institusi (APT)
            </span>
            <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Akreditasi <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Institusi</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">SK & peringkat akreditasi perguruan tinggi (BAN-PT IAPT).</p>
        </div>
        @if($bisaKelola)
        <button wire:click="openCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah SK Akreditasi
        </button>
        @endif
    </div>

    @if(session('success'))
    <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)" class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Daftar SK --}}
    <div class="space-y-3">
        @forelse($items as $a)
        @php $sc = $a->statusColor(); $pc = $a->peringkatColor(); @endphp
        <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold" style="background:{{ $pc[1] }};color:{{ $pc[0] }}">{{ $a->peringkat }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold" style="background:{{ $sc[1] }};color:{{ $sc[2] }}">{{ $a->statusLabel() }}</span>
                        <span class="text-xs text-slate-400">{{ $a->instrument?->nama }}</span>
                    </div>
                    <p class="text-sm font-semibold" style="color:#0E1F33;">{{ $a->unitKerja?->nama_unit ?? 'Institusi' }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                        <span>No. SK: <strong class="text-slate-600">{{ $a->no_sk }}</strong></span>
                        <span>Tgl SK: {{ $a->tanggal_sk?->translatedFormat('d M Y') ?? '-' }}</span>
                        <span>Berlaku: {{ $a->masa_berlaku_mulai?->translatedFormat('d M Y') }} – <strong class="{{ $a->masa_berlaku_akhir && $a->masa_berlaku_akhir->isPast() ? 'text-red-600' : 'text-slate-600' }}">{{ $a->masa_berlaku_akhir?->translatedFormat('d M Y') }}</strong></span>
                        @if($a->skDocument)<a href="{{ asset('storage/'.$a->skDocument->file_path) }}" target="_blank" rel="noopener" class="text-blue-600 font-semibold">SK ↗</a>@endif
                        @if($a->sertifikatDocument)<a href="{{ asset('storage/'.$a->sertifikatDocument->file_path) }}" target="_blank" rel="noopener" class="text-blue-600 font-semibold">Sertifikat ↗</a>@endif
                    </div>
                    @if($a->catatan)<p class="text-xs text-slate-400 mt-2">{{ $a->catatan }}</p>@endif
                </div>
                @if($bisaKelola)
                <div class="flex items-center gap-1 flex-shrink-0">
                    <button wire:click="openEdit({{ $a->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button wire:click="confirmDelete({{ $a->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div class="bg-white rounded-xl border border-dashed border-slate-300 py-14 text-center">
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada data akreditasi institusi</p>
            <p class="text-xs text-slate-400 mb-4">Tambahkan SK akreditasi perguruan tinggi (BAN-PT IAPT).</p>
            @if($bisaKelola)
            <button wire:click="openCreate" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background:#2451a8">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah SK Akreditasi
            </button>
            @endif
        </div>
        @endforelse
    </div>

    {{-- Form modal --}}
    @if($showFormModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(14,31,51,.45)" wire:key="form-modal">
        <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white">
                <h3 class="text-base font-bold text-slate-800">{{ $editingId ? 'Edit' : 'Tambah' }} SK Akreditasi Institusi</h3>
                <button wire:click="$set('showFormModal', false)" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Instrumen / Lembaga <span class="text-red-500">*</span></label>
                    <select wire:model="f_instrument" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                        <option value="">— Pilih instrumen institusi —</option>
                        @foreach($instruments as $ins)<option value="{{ $ins->id }}">{{ $ins->nama }} ({{ $ins->lembaga }})</option>@endforeach
                    </select>
                    @error('f_instrument')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    @if(!$instruments->count())<p class="text-xs text-amber-600 mt-1">Belum ada instrumen ber-level institusi. Tambahkan instrumen IAPT terlebih dahulu.</p>@endif
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Peringkat <span class="text-red-500">*</span></label>
                        <input wire:model="f_peringkat" type="text" placeholder="Unggul / Baik Sekali / Baik / A" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        @error('f_peringkat')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Status <span class="text-red-500">*</span></label>
                        <select wire:model="f_status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                            <option value="aktif">Aktif</option>
                            <option value="reakreditasi_proses">Reakreditasi (Proses)</option>
                            <option value="surveilan">Surveilan</option>
                            <option value="kadaluarsa">Kadaluarsa</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">No. SK <span class="text-red-500">*</span></label>
                    <input wire:model="f_no_sk" type="text" placeholder="Nomor SK akreditasi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    @error('f_no_sk')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal SK <span class="text-red-500">*</span></label>
                        <input wire:model="f_tanggal_sk" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        @error('f_tanggal_sk')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Berlaku Mulai</label>
                        <input wire:model="f_mulai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Berlaku s.d. <span class="text-red-500">*</span></label>
                        <input wire:model="f_akhir" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        @error('f_akhir')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Dokumen SK (PDF)</label>
                        <input wire:model="f_sk_file" type="file" accept="application/pdf" class="w-full text-xs">
                        @error('f_sk_file')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                        @if($editingSkDocId)<p class="text-[11px] text-slate-400 mt-1">Sudah ada dokumen SK. Unggah baru untuk mengganti.</p>@endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Sertifikat (PDF/Gambar)</label>
                        <input wire:model="f_sertifikat_file" type="file" accept="application/pdf,image/*" class="w-full text-xs">
                        @error('f_sertifikat_file')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                        @if($editingSertifikatDocId)<p class="text-[11px] text-slate-400 mt-1">Sudah ada sertifikat. Unggah baru untuk mengganti.</p>@endif
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                    <textarea wire:model="f_catatan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showFormModal', false)" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Delete modal --}}
    @if($showDeleteModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(14,31,51,.45)">
        <div class="bg-white rounded-2xl w-full max-w-sm shadow-2xl p-6 text-center">
            <div class="w-12 h-12 mx-auto rounded-full bg-red-50 flex items-center justify-center mb-3">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-base font-bold text-slate-800 mb-1">Hapus data akreditasi?</h3>
            <p class="text-sm text-slate-500 mb-5">{{ $deletingName }}</p>
            <div class="flex items-center justify-center gap-2">
                <button wire:click="$set('showDeleteModal', false)" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button wire:click="delete" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#dc2626">Hapus</button>
            </div>
        </div>
    </div>
    @endif
</div>
