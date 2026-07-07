<div class="w-full">
    @section('title', 'Disposisi')
    @php $bisaBeri = auth()->user()->canDisposisi(); @endphp

    {{-- Header --}}
    <div class="mb-6 flex items-start justify-between gap-3 flex-wrap">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Delegasi Pekerjaan
            </span>
            <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Disposisi</span> Tugas
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Pimpinan menugaskan pekerjaan (MONEV, RTL, dokumen, sasaran mutu) kepada staf.</p>
        </div>
        @if($bisaBeri)
        <button wire:click="openCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Buat Disposisi
        </button>
        @endif
    </div>

    @if(session('success'))
    <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)" class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Untuk Saya --}}
    <h2 class="text-sm font-bold mb-2.5" style="color:#0E1F33">Disposisi untuk Saya <span class="font-medium" style="color:#8594A6">({{ $masuk->whereIn('status', ['ditugaskan','dikerjakan'])->count() }} aktif)</span></h2>
    <div class="space-y-2.5 mb-8">
        @forelse($masuk as $d)
        @php $sc = $d->statusColor(); @endphp
        <div class="bg-white rounded-xl p-4" style="border:1px solid #E4E2DB;{{ $d->isOverdue() ? 'border-color:#fecaca' : '' }}">
            <div class="flex items-start justify-between gap-3 flex-wrap">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold" style="background:#F1EFE9;color:#5B6B7E">{{ $d->jenisLabel() }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold" style="background:{{ $sc[1] }};color:{{ $sc[2] }}">{{ $d->statusLabel() }}</span>
                        @if($d->isOverdue())<span class="px-2 py-0.5 rounded-full text-[11px] font-bold" style="background:#fee2e2;color:#b91c1c">Lewat tenggat</span>@endif
                    </div>
                    <p class="font-semibold text-[15px] mt-1.5" style="color:#0E1F33">{{ $d->judul }}</p>
                    @if($d->instruksi)<p class="text-sm mt-0.5" style="color:#5B6B7E">{{ $d->instruksi }}</p>@endif
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11.5px] mt-1.5" style="color:#8594A6">
                        <span>Dari: <strong style="color:#5B6B7E">{{ $d->pemberi?->nama_lengkap }}</strong></span>
                        <span>· Unit: {{ $d->unitKerja?->nama_unit ?? '-' }}</span>
                        @if($d->tenggat)<span>· Tenggat: <strong class="{{ $d->isOverdue() ? 'text-red-600' : '' }}" style="color:#5B6B7E">{{ $d->tenggat->translatedFormat('d M Y') }}</strong></span>@endif
                    </div>
                </div>
                @if($d->isAktif())
                <div class="flex items-center gap-2 flex-shrink-0">
                    @if($d->targetRoute())
                    <a href="{{ $d->targetRoute() }}" wire:click="mulai({{ $d->id }})" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-white text-sm font-semibold" style="background:#f07820">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                        Kerjakan
                    </a>
                    @endif
                    <button wire:click="openSelesai({{ $d->id }})" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-semibold" style="background:#dcfce7;color:#15803d">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Selesai
                    </button>
                </div>
                @elseif($d->status === 'selesai')
                <span class="text-[11px]" style="color:#8594A6">Selesai {{ $d->selesai_at?->translatedFormat('d M Y') }}</span>
                @endif
            </div>
            @if($d->catatan_penerima)<p class="text-xs mt-2 pt-2" style="color:#5B6B7E;border-top:1px solid #EEECE4">Catatan: {{ $d->catatan_penerima }}</p>@endif
        </div>
        @empty
        <div class="bg-white rounded-xl py-10 text-center" style="border:1px dashed #D8D5CC">
            <p class="text-sm" style="color:#8594A6">Belum ada disposisi untuk Anda.</p>
        </div>
        @endforelse
    </div>

    {{-- Saya Berikan --}}
    @if($bisaBeri)
    <h2 class="text-sm font-bold mb-2.5" style="color:#0E1F33">Disposisi yang Saya Berikan</h2>
    <div class="space-y-2.5">
        @forelse($diberikan as $d)
        @php $sc = $d->statusColor(); @endphp
        <div class="bg-white rounded-xl p-4 flex items-start justify-between gap-3 flex-wrap" style="border:1px solid #E4E2DB">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold" style="background:#F1EFE9;color:#5B6B7E">{{ $d->jenisLabel() }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold" style="background:{{ $sc[1] }};color:{{ $sc[2] }}">{{ $d->statusLabel() }}</span>
                </div>
                <p class="font-semibold text-[15px] mt-1.5" style="color:#0E1F33">{{ $d->judul }}</p>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11.5px] mt-1" style="color:#8594A6">
                    <span>Untuk: <strong style="color:#5B6B7E">{{ $d->penerima?->nama_lengkap }}</strong></span>
                    <span>· Unit: {{ $d->unitKerja?->nama_unit ?? '-' }}</span>
                    @if($d->tenggat)<span>· Tenggat: {{ $d->tenggat->translatedFormat('d M Y') }}</span>@endif
                </div>
            </div>
            @if($d->isAktif())
            <button wire:click="batalkan({{ $d->id }})" wire:confirm="Batalkan disposisi ini?" class="px-3 py-1.5 rounded-lg text-sm font-semibold text-slate-500 hover:bg-slate-100">Batalkan</button>
            @endif
        </div>
        @empty
        <div class="bg-white rounded-xl py-10 text-center" style="border:1px dashed #D8D5CC">
            <p class="text-sm" style="color:#8594A6">Anda belum memberi disposisi. Klik "Buat Disposisi" untuk menugaskan pekerjaan ke staf.</p>
        </div>
        @endforelse
    </div>
    @endif

    {{-- Modal buat disposisi --}}
    @if($showFormModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(14,31,51,.45)">
        <div class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Buat Disposisi</h3>
                <button wire:click="$set('showFormModal', false)" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Penerima (staf) <span class="text-red-500">*</span></label>
                    <select wire:model="f_penerima" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                        <option value="">— pilih staf —</option>
                        @foreach($penerimaOptions as $p)<option value="{{ $p->id }}">{{ $p->nama_lengkap }} @if($p->unitKerja)· {{ $p->unitKerja->nama_unit }}@endif</option>@endforeach
                    </select>
                    @error('f_penerima')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    @if(!$penerimaOptions->count())<p class="text-xs text-amber-600 mt-1">Belum ada staf di unit lingkup Anda.</p>@endif
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Pekerjaan <span class="text-red-500">*</span></label>
                        <select wire:model="f_jenis" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                            @foreach(\App\Models\Disposisi::JENIS as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja <span class="text-red-500">*</span></label>
                        <select wire:model="f_unit" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                            <option value="">— pilih unit —</option>
                            @foreach($unitOptions as $uk)<option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>@endforeach
                        </select>
                        @error('f_unit')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Tugas <span class="text-red-500">*</span></label>
                    <input wire:model="f_judul" type="text" placeholder="mis. Isi MONEV periode Ganjil 2025/2026" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    @error('f_judul')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Instruksi</label>
                    <textarea wire:model="f_instruksi" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none" placeholder="Detail tugas / arahan (opsional)"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tenggat</label>
                    <input wire:model="f_tenggat" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showFormModal', false)" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8">Kirim Disposisi</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal selesai --}}
    @if($showSelesaiModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(14,31,51,.45)">
        <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-800">Tandai Selesai</h3>
            </div>
            <div class="px-6 py-5 space-y-3">
                <label class="block text-sm font-medium text-slate-700">Catatan penyelesaian (opsional)</label>
                <textarea wire:model="catatan_penerima" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none" placeholder="mis. MONEV sudah diisi semua indikator unit."></textarea>
            </div>
            <div class="px-6 py-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button wire:click="$set('showSelesaiModal', false)" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button wire:click="tandaiSelesai" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#16a34a">Tandai Selesai</button>
            </div>
        </div>
    </div>
    @endif
</div>
