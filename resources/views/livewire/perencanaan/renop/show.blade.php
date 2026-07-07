<div>
    @section('title', $renop->nama)
    @section('breadcrumb')
        <a href="{{ route('perencanaan.renop.index') }}" class="text-slate-400 hover:text-slate-600">Renop</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($renop->nama, 40) }}</span>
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

    {{-- Back link --}}
    <div class="mb-4">
        <a href="{{ route('perencanaan.renop.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Renop
        </a>
    </div>

    {{-- Hero banner --}}
    @php
    $scShow = match($renop->status) {
        'aktif'   => 'background-color:rgba(219,234,254,0.25);color:#93c5fd;border-color:rgba(147,197,253,0.4)',
        'selesai' => 'background-color:rgba(220,252,231,0.2);color:#86efac;border-color:rgba(134,239,172,0.4)',
        default   => 'background-color:rgba(241,245,249,0.2);color:#cbd5e1;border-color:rgba(203,213,225,0.4)',
    };
    @endphp
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border capitalize" style="{{ $scShow }}">
                        {{ ucfirst($renop->status) }}
                    </span>
                    @if($renop->tahunAkademik)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/10 text-blue-100 border border-white/20">
                        {{ $renop->tahunAkademik->nama }}
                    </span>
                    @endif
                </div>
                <h2 class="text-xl font-bold leading-tight text-white">{{ $renop->nama }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                    @if($renop->renstra)
                    <span class="text-blue-200 text-sm flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 flex-shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        Renstra: {{ $renop->renstra->nama }}
                    </span>
                    @endif
                    @if($renop->unitKerja)
                    <span class="text-blue-200 text-sm flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 flex-shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        {{ $renop->unitKerja->nama_unit }}
                    </span>
                    @endif
                </div>
                @if($renop->deskripsi)
                <p class="text-blue-100 text-sm mt-2 opacity-80">{{ $renop->deskripsi }}</p>
                @endif
            </div>
            <div class="flex-shrink-0 text-center bg-white/10 rounded-xl px-6 py-3 border border-white/20">
                <p class="text-3xl font-extrabold leading-none">{{ $sasaranMutus->count() }}</p>
                <p class="text-blue-200 text-xs mt-1 font-medium">Sasaran Mutu</p>
            </div>
        </div>
    </div>

    {{-- Sasaran Mutu Header --}}
    <div class="flex justify-between items-center mb-3">
        <div style="display:flex;align-items:center;gap:8px">
            <div style="width:4px;height:18px;border-radius:2px;background:#f07820"></div>
            <h3 class="font-semibold text-slate-800">Sasaran Mutu</h3>
        </div>
        @if(auth()->user()->canManageRenopUnit($renop->unit_kerja_id))
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
            style="background-color:#f07820"
            onmouseover="this.style.backgroundColor='#d96010'"
            onmouseout="this.style.backgroundColor='#f07820'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Sasaran Mutu
        </button>
        @endif
    </div>

    {{-- Sasaran Mutu Card List --}}
    <div class="space-y-2.5">
        @forelse($sasaranMutus as $sm)
        @php
            $daysLeft = $sm->tanggal_target ? now()->diffInDays($sm->tanggal_target, false) : null;
            $smBorder = '#94a3b8';
            if ($daysLeft !== null) {
                if ($daysLeft < 0)       $smBorder = '#dc2626';
                elseif ($daysLeft <= 30) $smBorder = '#f07820';
                else                     $smBorder = '#2451a8';
            }
        @endphp
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden hover:shadow-sm transition-shadow flex"
             style="border-left:4px solid {{ $smBorder }}">
            <div class="flex-1 px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-slate-800">{{ $sm->judul }}</p>
                        @if($sm->kriteria_pengukuran)
                        <p class="text-xs text-slate-400 mt-0.5">{{ Str::limit($sm->kriteria_pengukuran, 80) }}</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-3 mt-2">
                            @if($sm->standarMutu)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-600">
                                {{ $sm->standarMutu->nama }}
                            </span>
                            @endif
                            <span class="inline-flex items-center gap-1 text-xs text-slate-500">
                                <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                Target: <strong class="text-slate-700">{{ number_format((float)$sm->target_nilai, 0) }}</strong>{{ $sm->satuan ? ' '.$sm->satuan : '' }}
                            </span>
                            @if($sm->tanggal_target)
                            <span class="inline-flex items-center gap-1 text-xs" style="color:{{ $smBorder }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                {{ $sm->tanggal_target->format('d M Y') }}
                                @if($daysLeft !== null)
                                    @if($daysLeft < 0)
                                        <span class="font-semibold">(Terlewat)</span>
                                    @elseif($daysLeft <= 30)
                                        <span class="font-semibold">({{ $daysLeft }} hari lagi)</span>
                                    @endif
                                @endif
                            </span>
                            @endif
                            @if($sm->pic)
                            <span class="inline-flex items-center gap-1 text-xs text-slate-500">
                                <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                {{ $sm->pic->nama_lengkap }}
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        @if(auth()->user()->canManageRenopUnit($renop->unit_kerja_id))
                        <button wire:click="openEdit({{ $sm->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="confirmDelete({{ $sm->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <p class="text-sm text-slate-400">Belum ada sasaran mutu.</p>
        </div>
        @endforelse
    </div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'Tambah' }} Sasaran Mutu</h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Sasaran Mutu <span class="text-red-500">*</span></label>
                    <input wire:model="judul" type="text" placeholder="Judul sasaran mutu"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('judul') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('judul') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Standar Mutu</label>
                    <select wire:model="standar_mutu_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        <option value="">-- Pilih Standar Mutu --</option>
                        @foreach($standarMutus as $sm)
                        <option value="{{ $sm->id }}">{{ $sm->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="2"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Nilai <span class="text-red-500">*</span></label>
                        <input wire:model="target_nilai" type="number" step="0.01" min="0"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('target_nilai') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        @error('target_nilai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Satuan</label>
                        <input wire:model="satuan" type="text" placeholder="%, nilai, orang..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kriteria Pengukuran</label>
                    <textarea wire:model="kriteria_pengukuran" rows="2" placeholder="Bagaimana cara mengukur sasaran ini?"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Target <span class="text-red-500">*</span></label>
                        <input wire:model="tanggal_target" type="date"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tanggal_target') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        @error('tanggal_target') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Penanggung Jawab</label>
                        <select wire:model="pic_user_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                            <option value="">-- Pilih PIC --</option>
                            @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Sasaran Mutu?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
