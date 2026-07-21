<div>
    @section('title', 'Manual SPMI')
    @section('breadcrumb')
        <span class="text-slate-400">Dokumen Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Manual SPMI</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Penetapan · Dokumen SPMI Wajib
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Manual <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">SPMI</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Panduan implementasi siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, Peningkatan)</p>
        </div>
        @can('dokumen.manage')
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Manual
        </button>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari judul atau nomor dokumen..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
            </div>
            <select wire:model.live="filterUnit" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Unit Kerja</option>
                @foreach($unitKerjas as $uk)
                <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="review">Review</option>
                <option value="approved">Disetujui</option>
                <option value="archived">Diarsipkan</option>
            </select>
        </div>
    </div>

    {{-- List --}}
    <div class="space-y-3">
        @forelse($manuals as $m)
        @php
            $statusMap = [
                'draft'    => ['border' => '#94a3b8', 'bg' => '#f1f5f9', 'color' => '#64748b', 'label' => 'Draft'],
                'review'   => ['border' => '#f07820', 'bg' => '#fff4ec', 'color' => '#c2410c', 'label' => 'Review'],
                'approved' => ['border' => '#16a34a', 'bg' => '#dcfce7', 'color' => '#15803d', 'label' => 'Disetujui'],
                'archived' => ['border' => '#475569', 'bg' => '#e2e8f0', 'color' => '#475569', 'label' => 'Diarsipkan'],
            ];
            $s = $statusMap[$m->status] ?? $statusMap['draft'];
            $progress = $m->progressTahapan();
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow flex"
             style="border-left:4px solid {{ $s['border'] }}">
            <div class="flex-1 px-5 py-4 min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <a href="{{ route('dokumen-mutu.manual.show', $m) }}" class="font-semibold text-sm hover:underline truncate" style="color:#2451a8">{{ $m->judul }}</a>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $s['bg'] }};color:{{ $s['color'] }}">{{ $s['label'] }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono font-semibold" style="background:#edf2fb;color:#2451a8">v{{ $m->versi }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-2">
                            <span class="font-mono">{{ $m->no_dokumen }}</span>
                            @if($m->unitKerja)<span>{{ $m->unitKerja->nama_unit }}</span>@endif
                            <span>Berlaku: {{ $m->tanggal_berlaku?->format('d M Y') }}</span>
                            @if($m->document)
                            <a href="{{ route('dokumen-mutu.dokumen.download', $m->document) }}" class="inline-flex items-center gap-1 hover:underline" style="color:#2451a8">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                SK PDF
                            </a>
                            @endif
                        </div>
                        {{-- PPEPP progress --}}
                        <div class="flex items-center gap-2">
                            <div class="flex-1 max-w-xs h-1.5 rounded-full bg-slate-100">
                                @php $bar = $progress['percent'] >= 80 ? '#16a34a' : ($progress['percent'] >= 40 ? '#2451a8' : '#f07820'); @endphp
                                <div class="h-1.5 rounded-full" style="width:{{ $progress['percent'] }}%;background:{{ $bar }}"></div>
                            </div>
                            <span class="text-xs text-slate-500">{{ $progress['filled'] }}/{{ $progress['total'] }} tahapan PPEPP</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('dokumen-mutu.manual.show', $m) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Detail
                        </a>
                        @if(auth()->user()->canManageDokumenUnit($m->unit_kerja_id))
                        <button wire:click="togglePublik({{ $m->id }})"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold"
                            style="{{ $m->is_publik ? 'background:#dcfce7;color:#166534;border:1px solid #bbf7d0' : 'background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0' }}"
                            title="{{ $m->is_publik ? 'Tampil di halaman publik — klik untuk menyembunyikan' : 'Belum publik — klik untuk menampilkan di halaman publik' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z M3.6 9h16.8 M3.6 15h16.8 M12 3a15 15 0 010 18 M12 3a15 15 0 000 18"/></svg>
                            {{ $m->is_publik ? 'Publik' : 'Privat' }}
                        </button>
                        <button wire:click="confirmDelete({{ $m->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada manual SPMI</p>
            <p class="text-xs text-slate-400 mb-4">Buat manual SPMI sebagai panduan implementasi siklus PPEPP</p>
            @can('dokumen.manage')
            <button wire:click="openCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Manual
            </button>
            @endcan
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $manuals->links() }}</div>

    {{-- Create Modal --}}
    <div x-data x-show="$wire.showCreateModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showCreateModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Tambah Manual SPMI</h3>
                <button @click="$wire.showCreateModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="create" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Manual <span class="text-red-500">*</span></label>
                    <input wire:model="newJudul" type="text" placeholder="cth. Manual SPMI Universitas Tazkia"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newJudul') border-red-400 @enderror">
                    @error('newJudul') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">No Dokumen <span class="text-red-500">*</span></label>
                        <input wire:model="newNoDokumen" type="text" placeholder="MAN-SPMI-TZK-001"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newNoDokumen') border-red-400 @enderror">
                        @error('newNoDokumen') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja <span class="text-red-500">*</span></label>
                        <select wire:model="newUnitKerjaId" @disabled(!auth()->user()->isInstitutionalManager()) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100 disabled:text-slate-500 @error('newUnitKerjaId') border-red-400 @enderror">
                            <option value="">-- Pilih --</option>
                            @foreach($formUnitKerjas as $uk)
                            <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                        @error('newUnitKerjaId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Ruang Lingkup <span class="text-red-500">*</span></label>
                    <textarea wire:model="newRuangLingkup" rows="3" placeholder="Cakupan dan batasan manual ini..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('newRuangLingkup') border-red-400 @enderror"></textarea>
                    @error('newRuangLingkup') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Terbit <span class="text-red-500">*</span></label>
                        <input wire:model="newTanggalTerbit" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Berlaku <span class="text-red-500">*</span></label>
                        <input wire:model="newTanggalBerlaku" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Dokumen SK <span class="text-slate-400 font-normal">(opsional, PDF/Word)</span></label>
                    <input wire:model="newSkFile" type="file" accept=".pdf,.doc,.docx"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    <div wire:loading wire:target="newSkFile" class="mt-1 text-xs text-blue-600">Mengunggah…</div>
                    @error('newSkFile') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <p class="text-xs text-slate-400 bg-slate-50 p-3 rounded-lg">5 tahapan PPEPP akan diisi di halaman detail dengan editor rich text per tahap.</p>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showCreateModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="create">
                        <span wire:loading.remove wire:target="create">Buat & Edit Tahapan</span>
                        <span wire:loading wire:target="create">Membuat...</span>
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Manual?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
