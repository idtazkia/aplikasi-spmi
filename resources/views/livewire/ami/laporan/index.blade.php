<div>
    @section('title', 'Laporan AMI')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Laporan</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Penjaminan Mutu · Audit Mutu Internal
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Laporan <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">AMI</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Generator laporan otomatis per periode AMI — Export PDF dan Excel</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('ami.laporan.narasi') }}"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap"
                style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Narasi &amp; Laporan Jilid
            </a>
            <button wire:click="openGenerate"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
                style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Generate Laporan
            </button>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama laporan..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
            </div>
            <select wire:model.live="filterPeriode" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Periode</option>
                @foreach($periodes as $p)
                <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- List --}}
    <div class="space-y-3">
        @forelse($laporans as $l)
        @php $st = $l->statistik ?? []; @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow" style="border-left:4px solid #2451a8">
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800 truncate">{{ $l->nama }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-600 capitalize">{{ $l->tipe }}</span>
                            @if($l->disahkan_oleh)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-50 text-green-700 border border-green-200">
                                <svg class="w-3 h-3 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Disahkan
                            </span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                            <span>{{ $l->periode?->nama }}</span>
                            <span>Dibuat: {{ $l->created_at?->format('d M Y H:i') }}</span>
                            @if($l->creator) <span>oleh {{ $l->creator->nama_lengkap }}</span> @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        @if($l->pdfDocument)
                        <a href="{{ route('dokumen.download', $l->pdfDocument) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#fee2e2;color:#dc2626;border:1px solid #fecaca">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            PDF
                        </a>
                        @endif
                        @if($l->excelDocument)
                        <a href="{{ route('dokumen.download', $l->excelDocument) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#dcfce7;color:#15803d;border:1px solid #bbf7d0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Excel
                        </a>
                        @endif
                        @unless($l->disahkan_oleh)
                        <button wire:click="regenerate({{ $l->id }})" wire:loading.attr="disabled" wire:target="regenerate({{ $l->id }})"
                            wire:confirm="Generate ulang laporan ini dengan data terbaru? File PDF/Excel lama akan diganti."
                            class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 disabled:opacity-50" title="Generate Ulang (data terbaru)">
                            <svg wire:loading wire:target="regenerate({{ $l->id }})" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <svg wire:loading.remove wire:target="regenerate({{ $l->id }})" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </button>
                        @endunless
                        <button wire:click="confirmDelete({{ $l->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
                {{-- Quick stats --}}
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 mt-3 pt-3 border-t border-slate-100">
                    <div class="text-center">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jadwal</p>
                        <p class="text-lg font-bold text-slate-800">{{ $st['jadwal']['total'] ?? 0 }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Temuan</p>
                        <p class="text-lg font-bold" style="color:#0E1F33">{{ $st['temuan']['total'] ?? 0 }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">KTS Major</p>
                        <p class="text-lg font-bold" style="color:#dc2626">{{ $st['temuan']['kts_major'] ?? 0 }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">KTS Minor</p>
                        <p class="text-lg font-bold" style="color:#f07820">{{ $st['temuan']['kts_minor'] ?? 0 }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">RTL Closed</p>
                        <p class="text-lg font-bold" style="color:#16a34a">{{ $st['rtl']['closed'] ?? 0 }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Overdue</p>
                        <p class="text-lg font-bold" style="color:#dc2626">{{ $st['rtl']['overdue'] ?? 0 }}</p>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada laporan AMI</p>
            <p class="text-xs text-slate-400 mb-4">Generate laporan otomatis dengan statistik lengkap per periode</p>
            <button wire:click="openGenerate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Generate Laporan
            </button>
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $laporans->links() }}</div>

    {{-- Generate Modal --}}
    <div x-data x-show="$wire.showGenerateModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showGenerateModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[92vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">Generate Laporan AMI</h3>
                <button @click="$wire.showGenerateModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="generate" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Periode AMI <span class="text-red-500">*</span></label>
                    <select wire:model="generatePeriodeId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('generatePeriodeId') border-red-400 @enderror">
                        <option value="">-- Pilih Periode --</option>
                        @foreach($periodes as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }} ({{ ucfirst($p->status) }})</option>
                        @endforeach
                    </select>
                    @error('generatePeriodeId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Laporan <span class="text-red-500">*</span></label>
                    <input wire:model="generateNama" type="text" placeholder="cth. Laporan AMI 2025/2026 - Siklus 1"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('generateNama') border-red-400 @enderror">
                    @error('generateNama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tipe</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach(['ringkas' => 'Ringkas (statistik saja)', 'lengkap' => 'Lengkap (statistik + detail temuan)'] as $val => $label)
                        <label class="cursor-pointer">
                            <input type="radio" wire:model="generateTipe" value="{{ $val }}" class="sr-only">
                            <div class="px-3 py-2 rounded-lg border-2 text-center text-xs font-semibold transition-all"
                                style="border-color:{{ $generateTipe === $val ? '#2451a8' : '#e2e8f0' }};background:{{ $generateTipe === $val ? '#2451a8' : '#fff' }};color:{{ $generateTipe === $val ? '#fff' : '#64748b' }}">
                                {{ $label }}
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Ringkasan Eksekutif</label>
                    <textarea wire:model="generateRingkasan" rows="3" placeholder="Ringkasan singkat hasil AMI periode ini..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Rekomendasi</label>
                    <textarea wire:model="generateRekomendasi" rows="3" placeholder="Rekomendasi tindak lanjut untuk siklus berikutnya..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Format Export</label>
                    <div class="flex gap-3">
                        <label class="flex items-center gap-2 cursor-pointer flex-1 p-3 rounded-lg border border-slate-200">
                            <input wire:model="generatePdf" type="checkbox" class="w-4 h-4" style="accent-color:#dc2626">
                            <span class="text-sm font-medium text-slate-700">PDF</span>
                            <span class="text-xs text-slate-400 ml-auto">Format formal</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer flex-1 p-3 rounded-lg border border-slate-200">
                            <input wire:model="generateExcel" type="checkbox" class="w-4 h-4" style="accent-color:#16a34a">
                            <span class="text-sm font-medium text-slate-700">Excel</span>
                            <span class="text-xs text-slate-400 ml-auto">Data analitik</span>
                        </label>
                    </div>
                </div>
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                    <p class="text-xs text-blue-700">
                        <svg class="inline w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Statistik akan di-generate otomatis dari data jadwal, temuan, dan RTL pada periode yang dipilih.
                    </p>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showGenerateModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#f07820" wire:loading.attr="disabled" wire:target="generate">
                        <span wire:loading.remove wire:target="generate">Generate Laporan</span>
                        <span wire:loading wire:target="generate">Memproses...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Laporan?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
