<div>
    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-2">
            <div class="relative">
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari program studi..."
                    class="pl-9 pr-4 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none w-56"
                    onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                    onblur="this.style.borderColor=''; this.style.boxShadow=''">
            </div>
            <select wire:model.live="filterJenjang"
                class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                <option value="">Semua Jenjang</option>
                <option value="d3">D3</option>
                <option value="d4">D4</option>
                <option value="s1">S1</option>
                <option value="s2">S2</option>
                <option value="s3">S3</option>
                <option value="profesi">Profesi</option>
            </select>
        </div>
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
            style="background-color:#f07820"
            onmouseover="this.style.backgroundColor='#d96010'"
            onmouseout="this.style.backgroundColor='#f07820'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Program Studi
        </button>
    </div>

    {{-- Tabel --}}
    @php $jenjangColors = ['d1'=>'#0891b2','d2'=>'#0891b2','d3'=>'#0891b2','d4'=>'#0891b2','s1'=>'#1d4ed8','s2'=>'#6d28d9','s3'=>'#a21caf','profesi'=>'#c2410c']; @endphp
    <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
        <table class="w-full text-sm spmi-cards">
            <thead>
                <tr style="background:#FAFAF7;border-bottom:1px solid #EEECE4;">
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Program Studi</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Jenjang</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Fakultas</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Akreditasi</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Status</th>
                    <th class="px-4 py-2.5 text-right text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($prodis as $prodi)
                @php $jc = $jenjangColors[$prodi->jenjang] ?? '#64748b'; @endphp
                <tr class="hover:bg-slate-50/60 transition-colors" wire:key="ps-{{ $prodi->id }}" style="border-top:1px solid #F1EFE9;">
                    <td class="px-4 py-3">
                        <div class="font-semibold" style="color:#0E1F33;">{{ $prodi->nama }}</div>
                        <div class="text-xs font-mono" style="color:#94a3b8;">{{ $prodi->kode }}</div>
                    </td>
                    <td class="px-4 py-3" data-label="Jenjang">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold uppercase" style="background:{{ $jc }}1a;color:{{ $jc }};">{{ strtoupper($prodi->jenjang) }}</span>
                    </td>
                    <td class="px-4 py-3" style="color:#5B6B7E;" data-label="Fakultas">{{ $prodi->unitKerja?->nama_unit ?? '—' }}</td>
                    <td class="px-4 py-3" data-label="Akreditasi">
                        @php $pering = $prodi->peringkatAkreditasi(); $sampai = $prodi->akreditasiBerlakuSampai(); @endphp
                        @if($pering)
                        <div class="text-xs font-semibold" style="color:#0E1F33;">{{ $pering }}</div>
                        @if($sampai)
                        <div class="text-[11px] {{ $prodi->isAkreditasiExpiringSoon() ? 'font-semibold' : '' }}" style="color:{{ $prodi->isAkreditasiExpiringSoon() ? '#c2410c' : '#94a3b8' }};">
                            s/d {{ $sampai->format('d/m/Y') }}@if($prodi->isAkreditasiExpiringSoon()) ⚠️ @endif
                        </div>
                        @endif
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium" style="background:#f1f5f9;color:#94a3b8;">Belum ada SK</span>
                        @endif
                    </td>
                    <td class="px-4 py-3" data-label="Status">
                        <button wire:click="toggleActive({{ $prodi->id }})"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium transition-colors {{ $prodi->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $prodi->is_active ? 'bg-green-500' : 'bg-slate-400' }}"></span>
                            {{ $prodi->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap" data-label="Aksi">
                        <button wire:click="openEdit({{ $prodi->id }})" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="confirmDelete({{ $prodi->id }})" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-12 text-center" style="color:#94a3b8;">
                    <svg class="mx-auto mb-2 opacity-30" width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 14l9-5-9-5-9 5 9 5z"/></svg>
                    Tidak ada program studi ditemukan.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-xl">
                <h3 class="font-semibold text-slate-800">
                    {{ $editingId ? 'Edit Program Studi' : 'Tambah Program Studi' }}
                </h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Program Studi <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. Ekonomi Syariah"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode <span class="text-red-500">*</span></label>
                        <input wire:model="kode" type="text" placeholder="cth. ES" maxlength="20"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm uppercase focus:outline-none @error('kode') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('kode') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenjang <span class="text-red-500">*</span></label>
                        <select wire:model="jenjang"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('jenjang') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                            <option value="">-- Pilih --</option>
                            <option value="d1">D1</option><option value="d2">D2</option>
                            <option value="d3">D3</option><option value="d4">D4</option>
                            <option value="s1">S1</option><option value="s2">S2</option>
                            <option value="s3">S3</option><option value="profesi">Profesi</option>
                        </select>
                        @error('jenjang') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Fakultas / Unit Induk <span class="text-red-500">*</span></label>
                    <select wire:model="unit_kerja_id"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('unit_kerja_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Unit --</option>
                        @foreach($unitKerjas as $uk)
                        <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                        @endforeach
                    </select>
                    @error('unit_kerja_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Instrumen Akreditasi</label>
                    <select wire:model="akreditasi_instrument_id"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">— Belum ditentukan —</option>
                        @foreach($instruments as $inst)
                        <option value="{{ $inst->id }}">{{ $inst->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rounded-lg p-3 text-sm" style="background:#f8faff;border:1px solid #c7d7f5;">
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0" style="color:#2451a8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <p class="text-slate-600"><strong>Status & masa berlaku akreditasi</strong> tidak diinput di sini lagi — diambil otomatis dari <strong>SK Akreditasi</strong> agar tidak dobel input.</p>
                            <a href="{{ route('akreditasi.master.index') }}" class="inline-flex items-center gap-1 mt-1 text-xs font-semibold" style="color:#2451a8">
                                Kelola SK Akreditasi
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input wire:model="is_active" type="checkbox" id="ps_is_active" class="w-4 h-4 rounded" style="accent-color:#2451a8">
                    <label for="ps_is_active" class="text-sm text-slate-700">Program studi aktif</label>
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Program Studi?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
