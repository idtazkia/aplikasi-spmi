<div>
    @section('title', 'Renop')
    @section('breadcrumb')
        <span class="text-slate-400">Perencanaan</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Renop</span>
    @endsection

    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Page Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Perencanaan Operasional
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Rencana <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Operasional</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Kelola rencana operasional tahunan tiap unit kerja</p>
        </div>
        @php
            $exportQuery = array_filter([
                'status'  => $filterStatus,
                'renstra' => $filterRenstra,
            ]);
        @endphp
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('perencanaan.renop.export-pdf', $exportQuery) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca" title="Export PDF sesuai filter saat ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                PDF
            </a>
            <a href="{{ route('perencanaan.renop.export-excel', $exportQuery) }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="Export Excel sesuai filter saat ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Excel
            </a>
            @can('renop.manage')
            <button wire:click="openCreate"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
                style="background-color:#f07820"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Renop
            </button>
            @endcan
        </div>
    </div>

    {{-- Active Renop Banner --}}
    @if($renopAktif)
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#1a3670 0%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex-1">
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold" style="background-color:#f07820">
                        <span class="w-1.5 h-1.5 rounded-full bg-white inline-block"></span> Renop Aktif
                    </span>
                    @if($renopAktif->tahunAkademik)
                    <span class="text-blue-200 text-xs">{{ $renopAktif->tahunAkademik->nama }}</span>
                    @endif
                </div>
                <h2 class="text-lg font-bold leading-tight">{{ $renopAktif->nama }}</h2>
                @if($renopAktif->renstra)
                <p class="text-blue-200 text-sm mt-0.5">Turunan dari: {{ $renopAktif->renstra->nama }}</p>
                @endif
            </div>
            <div class="flex items-center gap-6 flex-shrink-0">
                <div class="text-center bg-white/10 rounded-xl px-5 py-3 border border-white/20">
                    <p class="text-3xl font-extrabold leading-none">{{ $renopAktif->sasaran_mutus_count }}</p>
                    <p class="text-blue-200 text-xs mt-1 font-medium">Sasaran Mutu</p>
                </div>
                <a href="{{ route('perencanaan.renop.show', $renopAktif) }}"
                    class="px-4 py-2 rounded-lg text-sm font-medium border border-white/30 hover:bg-white/10 transition-colors whitespace-nowrap text-white">
                    Lihat Detail
                </a>
            </div>
        </div>
    </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama renop..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                    onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                    onblur="this.style.borderColor=''; this.style.boxShadow=''">
            </div>
            <select wire:model.live="filterRenstra" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none text-slate-600"
                onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                <option value="">Semua Renstra</option>
                @foreach($renstras as $rs)
                <option value="{{ $rs->id }}">{{ $rs->nama }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none text-slate-600"
                onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="aktif">Aktif</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>
    </div>

    {{-- Card List --}}
    <div class="space-y-3">
        @forelse($renops as $r)
        @php
            $borderColor = match($r->status) {
                'aktif'   => '#2451a8',
                'selesai' => '#16a34a',
                default   => '#94a3b8',
            };
            $sc = match($r->status) {
                'aktif'   => 'background-color:#dbeafe;color:#1d4ed8;',
                'selesai' => 'background-color:#dcfce7;color:#15803d;',
                default   => 'background-color:#f1f5f9;color:#64748b;',
            };
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl px-5 py-4 flex items-center gap-4 hover:shadow-sm transition-shadow"
             style="border-left: 4px solid {{ $borderColor }};">
            {{-- Main info --}}
            <div class="flex-1 min-w-0">
                <a href="{{ route('perencanaan.renop.show', $r) }}"
                    class="font-semibold text-sm hover:underline truncate block" style="color:#2451a8;">
                    {{ $r->nama }}
                </a>
                @if($r->unitKerja)
                <p class="text-xs mt-0.5" style="color:#8594A6;">{{ $r->unitKerja->nama_unit }}</p>
                @endif
            </div>
            {{-- Right side meta --}}
            <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                {{-- Tahun akademik chip --}}
                @if($r->tahunAkademik)
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium"
                      style="background-color:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">
                    {{ $r->tahunAkademik->nama }}
                </span>
                @endif
                {{-- Renstra name --}}
                @if($r->renstra)
                <span class="hidden sm:inline-block text-xs truncate max-w-[140px]" style="color:#8594A6;" title="{{ $r->renstra->nama }}">
                    {{ Str::limit($r->renstra->nama, 28) }}
                </span>
                @endif
                {{-- Status badge --}}
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize" style="{{ $sc }}">
                    {{ ucfirst($r->status) }}
                </span>
                {{-- Sasaran count badge --}}
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold"
                      style="background-color:#f0f4ff;color:#2451a8;border:1px solid #c7d7f5;">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    {{ $r->sasaran_mutus_count }}
                </span>
                {{-- Action buttons --}}
                <div class="flex items-center gap-0.5">
                    <a href="{{ route('perencanaan.renop.show', $r) }}"
                        class="inline-flex p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Detail">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </a>
                    @if(auth()->user()->canManageRenopUnit($r->unit_kerja_id))
                    <button wire:click="openEdit({{ $r->id }})"
                        class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button wire:click="confirmDelete({{ $r->id }})"
                        class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <p class="text-sm text-slate-400">Belum ada data renop.</p>
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $renops->links() }}</div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">
                    {{ $editingId ? 'Edit Renop' : 'Tambah Renop' }}
                </h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Renstra <span class="text-red-500">*</span></label>
                    <select wire:model="renstra_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('renstra_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Renstra --</option>
                        @foreach($renstras as $rs)
                        <option value="{{ $rs->id }}">{{ $rs->nama }} ({{ $rs->tahun_awal }}-{{ $rs->tahun_akhir }})</option>
                        @endforeach
                    </select>
                    @error('renstra_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja <span class="text-red-500">*</span></label>
                    <select wire:model="unit_kerja_id" @disabled(!auth()->user()->isInstitutionalManager()) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none disabled:bg-slate-100 disabled:text-slate-500 @error('unit_kerja_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($unitKerjas as $uk)
                        <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                        @endforeach
                    </select>
                    @unless(auth()->user()->isInstitutionalManager())<p class="mt-1 text-[11px] text-slate-400">Otomatis atas nama unit kerja Anda.</p>@endunless
                    @error('unit_kerja_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akademik <span class="text-red-500">*</span></label>
                    <select wire:model="tahun_akademik_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_akademik_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Tahun Akademik --</option>
                        @foreach($tahunAkademiks as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->nama }} {{ $ta->is_aktif ? '(Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                    @error('tahun_akademik_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Renop <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="Nama rencana operasional"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                    <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="draft">Draft</option>
                        <option value="aktif">Aktif</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="3"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''"></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showModal = false"
                        class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-medium text-white rounded-lg transition-colors"
                        style="background-color:#2451a8"
                        onmouseover="this.style.backgroundColor='#1d4492'"
                        onmouseout="this.style.backgroundColor='#2451a8'"
                        wire:loading.attr="disabled" wire:target="save">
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Renop?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
