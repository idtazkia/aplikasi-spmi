<div>
    @section('title', 'Renstra')
    @section('breadcrumb')
        <span class="text-slate-400">Perencanaan</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Renstra</span>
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
                Perencanaan Strategis
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Rencana <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Strategis</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Kelola rencana strategis institusi beserta sasaran dan IKU</p>
        </div>
        @can('renstra.manage')
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820"
            onmouseover="this.style.backgroundColor='#d96010'"
            onmouseout="this.style.backgroundColor='#f07820'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Renstra
        </button>
        @endcan
    </div>

    {{-- Active Renstra Banner --}}
    @if($renstraAktif)
    <div class="rounded-xl mb-5 p-5 text-white border-b-2" style="background:linear-gradient(135deg,#1a3670 0%,#2451a8 100%);border-bottom-color:#f07820">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex-1">
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold" style="background-color:#f07820">
                        <span class="w-1.5 h-1.5 rounded-full bg-white inline-block"></span> Renstra Aktif
                    </span>
                    <span class="text-blue-200 text-xs">{{ $renstraAktif->tahun_awal }}–{{ $renstraAktif->tahun_akhir }}</span>
                </div>
                <h2 class="text-lg font-bold leading-tight">{{ $renstraAktif->nama }}</h2>
                @if($renstraAktif->rip)
                <p class="text-blue-200 text-sm mt-0.5">Turunan dari: {{ $renstraAktif->rip->nama }}</p>
                @endif
            </div>
            <div class="flex items-center gap-6 flex-shrink-0">
                <div class="text-center">
                    <p class="text-2xl font-bold">{{ $renstraAktif->sasaran_strategis_count }}</p>
                    <p class="text-blue-200 text-xs mt-0.5">Sasaran Strategis</p>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold">{{ $renstraAktif->renops_count }}</p>
                    <p class="text-blue-200 text-xs mt-0.5">Renop Terkait</p>
                </div>
                <a href="{{ route('perencanaan.renstra.show', $renstraAktif) }}"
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
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama renstra..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                    onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                    onblur="this.style.borderColor=''; this.style.boxShadow=''">
            </div>
            <select wire:model.live="filterRip" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none text-slate-600"
                onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                <option value="">Semua RIP</option>
                @foreach($rips as $rip)
                <option value="{{ $rip->id }}">{{ $rip->nama }}</option>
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
        @forelse($renstras as $r)
        @php
        $sc = match($r->status) {
            'aktif'   => 'background-color:#dbeafe;color:#1d4ed8;',
            'selesai' => 'background-color:#dcfce7;color:#15803d;',
            default   => 'background-color:#f1f5f9;color:#64748b;',
        };
        $borderColor = match($r->status) {
            'aktif'   => '#2451a8',
            'selesai' => '#16a34a',
            default   => '#94a3b8',
        };
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl p-4 flex items-center gap-4 hover:shadow-sm transition-shadow"
             style="border-left: 3px solid {{ $borderColor }}">
            {{-- Left: name + unit --}}
            <div class="flex-1 min-w-0">
                <a href="{{ route('perencanaan.renstra.show', $r) }}"
                   class="font-semibold text-sm hover:underline leading-snug block truncate" style="color:#2451a8">
                    {{ $r->nama }}
                </a>
                @if($r->unitKerja)
                <p class="text-xs mt-0.5" style="color:#8594A6">{{ $r->unitKerja->nama_unit }}</p>
                @endif
            </div>

            {{-- Center: RIP + period --}}
            <div class="hidden sm:flex flex-col items-start gap-1 flex-shrink-0 w-44">
                @if($r->rip)
                <p class="text-xs truncate max-w-full" style="color:#8594A6" title="{{ $r->rip->nama }}">{{ Str::limit($r->rip->nama, 30) }}</p>
                @endif
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                    {{ $r->tahun_awal }}–{{ $r->tahun_akhir }}
                </span>
            </div>

            {{-- Stats --}}
            <div class="hidden md:flex items-center gap-2 flex-shrink-0">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    {{ $r->sasaran_strategis_count }} Sasaran
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    {{ $r->renops_count }} Renop
                </span>
            </div>

            {{-- Status badge --}}
            <div class="flex-shrink-0">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize" style="{{ $sc }}">
                    {{ ucfirst($r->status) }}
                </span>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-1 flex-shrink-0">
                <a href="{{ route('perencanaan.renstra.show', $r) }}"
                   class="inline-flex p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Detail">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </a>
                @if(auth()->user()->canManageRenstraUnit($r->unit_kerja_id))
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
        @empty
        <div class="bg-white border border-slate-200 rounded-xl py-12 text-center text-slate-400">
            <svg class="mx-auto mb-2 opacity-30" width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Belum ada data renstra.
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $renstras->links() }}</div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">
                    {{ $editingId ? 'Edit Renstra' : 'Tambah Renstra' }}
                </h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">RIP <span class="text-red-500">*</span></label>
                    <select wire:model="rip_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('rip_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih RIP --</option>
                        @foreach($rips as $rip)
                        <option value="{{ $rip->id }}">{{ $rip->nama }} ({{ $rip->tahun_awal }}-{{ $rip->tahun_akhir }})</option>
                        @endforeach
                    </select>
                    @error('rip_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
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
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Renstra <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. Renstra 2025-2030"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Awal <span class="text-red-500">*</span></label>
                        <input wire:model="tahun_awal" type="number" min="2000" max="2100" placeholder="2025"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_awal') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_awal') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akhir <span class="text-red-500">*</span></label>
                        <input wire:model="tahun_akhir" type="number" min="2000" max="2100" placeholder="2030"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_akhir') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_akhir') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status <span class="text-red-500">*</span></label>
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
                    <textarea wire:model="deskripsi" rows="3" placeholder="Deskripsi singkat renstra..."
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Renstra?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
