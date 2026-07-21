<div>
    @section('title', 'Formulir SPMI')
    @section('breadcrumb')
        <span class="text-slate-400">Dokumen Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Formulir SPMI</span>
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
                Formulir <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">SPMI</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Template formulir baku untuk audit, monev, RTM, dan kegiatan SPMI lainnya</p>
        </div>
        @can('dokumen.manage')
        <a href="{{ route('dokumen-mutu.formulir.create') }}"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Formulir
        </a>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama atau kode formulir..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
            </div>
            <select wire:model.live="filterKategori" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Kategori</option>
                @foreach($kategoriOptions as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterUnit" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Unit Kerja</option>
                @foreach($unitKerjas as $uk)
                <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Gallery grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($formulirs as $f)
        @php
            $catColor = match($f->kategori) {
                'penetapan'    => ['#2451a8', '#edf2fb'],
                'pelaksanaan'  => ['#f07820', '#fff4ec'],
                'evaluasi'     => ['#dc2626', '#fee2e2'],
                'pengendalian' => ['#a16207', '#fef9c3'],
                'peningkatan'  => ['#16a34a', '#dcfce7'],
                'audit'        => ['#7c3aed', '#ede9fe'],
                'monitoring'   => ['#0891b2', '#cffafe'],
                'survei'       => ['#db2777', '#fce7f3'],
                'rtm'          => ['#475569', '#f1f5f9'],
                default        => ['#64748b', '#f1f5f9'],
            };
            $ext = $f->document ? strtolower($f->document->fileExtension()) : '';
            $iconColor = match(true) {
                in_array($ext, ['pdf']) => '#dc2626',
                in_array($ext, ['doc', 'docx']) => '#2451a8',
                in_array($ext, ['xls', 'xlsx']) => '#16a34a',
                default => '#64748b',
            };
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-md transition-shadow flex flex-col"
             style="{{ !$f->aktif ? 'opacity:0.6' : '' }}">
            {{-- Header --}}
            <div class="px-4 py-3 flex items-center justify-between" style="background:{{ $catColor[1] }};border-bottom:1px solid #f1f5f9">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider" style="background:{{ $catColor[0] }};color:#fff">
                    {{ $kategoriOptions[$f->kategori] ?? $f->kategori }}
                </span>
                @if(!$f->aktif)
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-200 text-slate-600">Nonaktif</span>
                @endif
            </div>

            {{-- Body --}}
            <div class="px-4 py-4 flex-1 flex flex-col">
                <div class="flex items-start gap-3 mb-2">
                    <div class="w-10 h-12 rounded-md flex flex-col items-center justify-center text-white text-[10px] font-bold uppercase flex-shrink-0" style="background:{{ $iconColor }}">
                        {{ strtoupper($ext) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-sm text-slate-800 leading-tight">{{ $f->nama }}</p>
                        <p class="font-mono text-xs text-slate-500 mt-0.5">{{ $f->kode }}</p>
                    </div>
                </div>
                @if($f->deskripsi)
                <p class="text-xs text-slate-500 mt-2 leading-relaxed flex-1">{{ Str::limit($f->deskripsi, 120) }}</p>
                @endif
                @if($f->unitKerja)
                <p class="text-xs text-slate-400 mt-2 truncate">{{ $f->unitKerja->nama_unit }}</p>
                @endif
            </div>

            {{-- Footer actions --}}
            <div class="px-4 py-3 border-t border-slate-100 flex flex-wrap items-center gap-2" style="background:#fafafa">
                @if($f->document)
                <a href="{{ route('dokumen-mutu.dokumen.download', $f->document) }}"
                   class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#2451a8">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Unduh
                </a>
                <a href="{{ route('dokumen.preview', $f->document) }}" target="_blank"
                   class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Preview">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </a>
                @endif
                @if(auth()->user()->canManageDokumenUnit($f->unit_kerja_id))
                <button wire:click="togglePublik({{ $f->id }})"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold"
                    style="{{ $f->is_publik ? 'background:#dcfce7;color:#166534;border:1px solid #bbf7d0' : 'background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0' }}"
                    title="{{ $f->is_publik ? 'Tampil di halaman publik — klik untuk menyembunyikan' : 'Belum publik — klik untuk menampilkan di halaman publik' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z M3.6 9h16.8 M3.6 15h16.8 M12 3a15 15 0 010 18 M12 3a15 15 0 000 18"/></svg>
                    {{ $f->is_publik ? 'Publik' : 'Privat' }}
                </button>
                <a href="{{ route('dokumen-mutu.formulir.edit', $f) }}"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </a>
                <button wire:click="confirmDelete({{ $f->id }})"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
                @endif
            </div>
        </div>
        @empty
        <div class="col-span-full flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada formulir SPMI</p>
            <p class="text-xs text-slate-400 mb-4">Upload template formulir untuk audit, monev, RTM, dll</p>
            @can('dokumen.manage')
            <a href="{{ route('dokumen-mutu.formulir.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Formulir
            </a>
            @endcan
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $formulirs->links() }}</div>

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Formulir?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
