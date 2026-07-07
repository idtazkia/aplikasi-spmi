<div>
    @section('title', 'Standar Mutu')
    @section('breadcrumb')
        <span class="text-slate-400">Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Standar Mutu</span>
    @endsection

    {{-- Flash --}}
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
                Penetapan · Standar Mutu
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Standar <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Mutu</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">SN-Dikti (Permendiktisaintek 39/2025 · Luaran–Proses–Masukan) + Standar Tambahan PT + Standar Unit Kerja</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('mutu.standar.export-pdf', $activeKategori) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca" title="Export PDF standar kategori ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                PDF
            </a>
            <a href="{{ route('mutu.standar.export-excel', $activeKategori) }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="Export Excel standar kategori ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Excel
            </a>
            @if(auth()->user()->canManageStandarKategori($activeKategori))
            <button wire:click="openCreate"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
                style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Standar
            </button>
            @endif
        </div>
    </div>

    {{-- Category tabs --}}
    @php
    $kategoriList = [
        'sn_dikti'    => ['label' => 'SN-Dikti', 'desc' => 'Standar Nasional Dikti', 'color' => '#2451a8'],
        'tambahan_pt' => ['label' => 'Tambahan PT', 'desc' => 'Standar Tambahan Universitas', 'color' => '#f07820'],
        'unit_kerja'  => ['label' => 'Unit Kerja', 'desc' => 'Standar internal unit kerja', 'color' => '#16a34a'],
    ];
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
        @foreach($kategoriList as $key => $kat)
        @php $isActive = $activeKategori === $key; @endphp
        <button wire:click="setKategori('{{ $key }}')"
            class="text-left p-4 rounded-xl border bg-white transition-all"
            style="{{ $isActive ? 'border-color:' . $kat['color'] . ';box-shadow:0 0 0 3px ' . $kat['color'] . '20' : 'border-color:#e2e8f0' }}">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold tracking-wider uppercase" style="color:{{ $isActive ? $kat['color'] : '#94a3b8' }}">{{ $kat['label'] }}</span>
                <span class="text-2xl font-bold" style="color:{{ $kat['color'] }}">{{ $stats[$key] }}</span>
            </div>
            <p class="text-xs text-slate-500">{{ $kat['desc'] }}</p>
        </button>
        @endforeach
    </div>

    {{-- Search --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama atau kode standar..."
                class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
        </div>
    </div>

    {{-- Tree view per kelompok --}}
    <div class="space-y-5">
        @forelse($standars as $kelompok => $items)
        @php
            $kelompokColors = [
                'pendidikan'       => '#2451a8',
                'penelitian'       => '#7c3aed',
                'pkm'              => '#16a34a',
                'tata_pamong'      => '#dc2626',
                'sdm'              => '#f07820',
                'keuangan_sarpras' => '#a16207',
                'mahasiswa'        => '#0891b2',
                'kerjasama'        => '#db2777',
                'lainnya'          => '#64748b',
            ];
            $col = $kelompokColors[$kelompok] ?? '#64748b';
        @endphp
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $col }}">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full" style="background:{{ $col }}"></div>
                    <h3 class="text-sm font-bold text-slate-800">{{ $kelompokOptions[$kelompok] ?? Str::title(str_replace('_', ' ', $kelompok)) }}</h3>
                    <span class="text-xs text-slate-400">({{ $items->count() }} standar)</span>
                </div>
            </div>
            <div class="divide-y divide-slate-100">
                @php $lastSub = null; @endphp
                @foreach($items as $s)
                @if($s->sub_kelompok && $s->sub_kelompok !== $lastSub)
                <div class="px-5 py-1.5 text-[11px] font-bold uppercase tracking-wider flex items-center gap-1.5" style="background:#fafbfc;color:{{ $col }}">
                    <span class="w-1 h-1 rounded-full" style="background:{{ $col }}"></span>
                    {{ ['luaran'=>'Luaran','proses'=>'Proses','masukan'=>'Masukan'][$s->sub_kelompok] ?? $s->sub_kelompok }} {{ $kelompokOptions[$kelompok] ?? '' }}
                </div>
                @endif
                @php $lastSub = $s->sub_kelompok; @endphp
                <div class="px-5 py-3 hover:bg-slate-50 transition-colors flex items-center gap-4">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center text-xs font-mono font-bold flex-shrink-0" style="background:{{ $col }}15;color:{{ $col }}">
                        {{ $s->urutan }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-0.5">
                            <a href="{{ route('mutu.standar.show', $s) }}" class="text-sm font-semibold hover:underline truncate" style="color:#0E1F33">{{ $s->nama }}</a>
                            @if($s->kode)
                            <span class="font-mono text-xs px-2 py-0.5 rounded-md bg-slate-100 text-slate-600">{{ $s->kode }}</span>
                            @endif
                            @if($s->sub_kelompok)
                            @php $subStyle = ['luaran'=>'background:#dcfce7;color:#15803d','proses'=>'background:#fef3c7;color:#b45309','masukan'=>'background:#dbeafe;color:#1d4ed8'][$s->sub_kelompok] ?? 'background:#f1f5f9;color:#475569'; @endphp
                            <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full uppercase tracking-wide" style="{{ $subStyle }}">{{ $s->sub_kelompok }}</span>
                            @endif
                        </div>
                        @if($s->pernyataan_standar)
                        <p class="text-xs text-slate-500 line-clamp-2">{{ Str::limit($s->pernyataan_standar, 160) }}</p>
                        @endif
                        <div class="flex items-center gap-3 mt-2 text-xs">
                            <span class="inline-flex items-center gap-1 text-slate-500">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                {{ $s->pernyataans_count }} Pernyataan
                            </span>
                            <span class="inline-flex items-center gap-1 text-slate-500">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2"/></svg>
                                {{ $s->indikators_count }} Indikator
                            </span>
                            <span class="inline-flex items-center gap-1 text-slate-500">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                {{ $s->dokumen_referensis_count }} Dokumen
                            </span>
                            @if($s->picPelaksanaan->isNotEmpty())
                            <span class="inline-flex items-center gap-1 text-slate-500" title="PIC Pelaksanaan: {{ $s->picPelaksanaan->pluck('nama_unit')->join(', ') }}">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                Pelaksana: {{ $s->picPelaksanaan->count() === 1 ? $s->picPelaksanaan->first()->nama_unit : $s->picPelaksanaan->count() . ' unit' }}
                            </span>
                            @endif
                            @if($s->picPenetapan->isNotEmpty())
                            <span class="inline-flex items-center gap-1 text-slate-400" title="PIC Penetapan: {{ $s->picPenetapan->pluck('nama_unit')->join(', ') }}">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                Penetap: {{ $s->picPenetapan->count() === 1 ? $s->picPenetapan->first()->nama_unit : $s->picPenetapan->count() . ' unit' }}
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('mutu.standar.show', $s) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                            Detail
                        </a>
                        @if(auth()->user()->canManageStandar($s))
                        <button wire:click="openEdit({{ $s->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="confirmDelete({{ $s->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada standar di kategori ini</p>
            <p class="text-xs text-slate-400 mb-4">@if($activeKategori === 'sn_dikti') Jalankan SnDiktiSeeder untuk seed 24 SN-Dikti @else Tambah standar baru sesuai kebutuhan @endif</p>
            @if(auth()->user()->canManageStandarKategori($activeKategori))
            <button wire:click="openCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Standar
            </button>
            @endif
        </div>
        @endforelse
    </div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showCreateModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showCreateModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit Standar' : 'Tambah Standar' }} <span class="text-xs font-normal text-slate-500 ml-2">{{ $kategoriList[$activeKategori]['label'] }}</span></h3>
                <button @click="$wire.showCreateModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode</label>
                        <input wire:model="newKode" type="text" placeholder="cth. ST-TZK-01"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono @error('newKode') border-red-400 @enderror">
                        @error('newKode') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kelompok <span class="text-red-500">*</span></label>
                        <select wire:model="newKelompok" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            @foreach($kelompokOptions as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Standar <span class="text-red-500">*</span></label>
                    <input wire:model="newNama" type="text" placeholder="cth. Standar Mutu Pembelajaran"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newNama') border-red-400 @enderror">
                    @error('newNama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pernyataan Standar</label>
                    <textarea wire:model="newPernyataan" rows="4" placeholder="Pernyataan singkat standar (dapat dilengkapi ABCD di halaman detail)..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja Pengelola <span class="text-red-500">*</span></label>
                    <select wire:model="newUnitKerjaId" @disabled(!auth()->user()->isInstitutionalManager()) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100 disabled:text-slate-500 @error('newUnitKerjaId') border-red-400 @enderror">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($ownerUnitKerjas as $uk)
                        <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                        @endforeach
                    </select>
                    @error('newUnitKerjaId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <p class="mt-1 text-[11px] text-slate-400">Pemilik &amp; penetap standar (yang mengelola dokumennya). Default: unit Anda.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">PIC Penetapan <span class="text-[10px] font-normal text-slate-400">(boleh banyak)</span></label>
                        <select multiple wire:model="newPicPenetapan" size="6" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-sm @error('newPicPenetapan.*') border-red-400 @enderror">
                            @foreach($unitKerjas as $uk)
                            <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                        @error('newPicPenetapan.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        <p class="mt-1 text-[11px] text-slate-400">Unit perumus/penetap standar (mis. LPM, Bidang Akademik). Tahan Ctrl/Cmd untuk pilih banyak.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">PIC Pelaksanaan <span class="text-[10px] font-normal text-slate-400">(boleh banyak)</span></label>
                        <select multiple wire:model="newPicPelaksanaan" size="6" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-sm @error('newPicPelaksanaan.*') border-red-400 @enderror">
                            @foreach($unitKerjas as $uk)
                            <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                        @error('newPicPelaksanaan.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        <p class="mt-1 text-[11px] text-slate-400">Unit yang wajib mencapai standar → menjadi <strong>pelapor MONEV</strong> &amp; <strong>auditi AMI</strong> untuk standar ini.</p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showCreateModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Standar?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus beserta semua pernyataan dan indikator terkait.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
