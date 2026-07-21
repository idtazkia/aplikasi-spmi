<div>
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
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div class="relative">
            <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari unit kerja..."
                class="pl-9 pr-4 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none w-64"
                onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                onblur="this.style.borderColor=''; this.style.boxShadow=''">
        </div>
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium transition-colors"
            style="background-color:#f07820"
            onmouseover="this.style.backgroundColor='#d96010'"
            onmouseout="this.style.backgroundColor='#f07820'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Unit Kerja
        </button>
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
        <table class="w-full text-sm spmi-cards">
            <thead>
                <tr style="background:#FAFAF7;border-bottom:1px solid #EEECE4;">
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Nama Unit</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Tipe</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Kode</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Status</th>
                    <th class="px-4 py-2.5 text-right text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @if($isTree)
                    @forelse($unitKerjas as $unit)
                        @include('livewire.admin.master._unit-row', ['unit' => $unit, 'depth' => 0, 'unitsByParent' => $unitsByParent])
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center" style="color:#94a3b8;">
                            <svg class="mx-auto mb-2 opacity-30" width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                            Belum ada unit kerja.
                        </td></tr>
                    @endforelse
                @else
                    {{-- Hasil pencarian (datar, dengan induk) --}}
                    @forelse($unitKerjas as $unit)
                    <tr class="hover:bg-slate-50/60 transition-colors" wire:key="uk-s-{{ $unit->id }}" style="border-top:1px solid #F1EFE9;">
                        <td class="px-4 py-2.5">
                            <span class="font-medium" style="color:#0E1F33;">{{ $unit->nama_unit }}</span>
                            @if($unit->parent)<span class="block text-[11px]" style="color:#94a3b8;">↳ di bawah {{ $unit->parent->nama_unit }}</span>@endif
                        </td>
                        <td class="px-4 py-2.5" data-label="Tipe">@include('livewire.admin.master._tipe-badge', ['tipe' => $unit->tipe_unit])</td>
                        <td class="px-4 py-2.5 font-mono text-xs" style="color:#94a3b8;" data-label="Kode">{{ $unit->kode ?? '—' }}</td>
                        <td class="px-4 py-2.5" data-label="Status">
                            <button wire:click="toggleActive({{ $unit->id }})"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium transition-colors {{ $unit->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $unit->is_active ? 'bg-green-500' : 'bg-slate-400' }}"></span>
                                {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap" data-label="Aksi">
                            <button wire:click="openEdit({{ $unit->id }})" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="confirmDelete({{ $unit->id }})" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center" style="color:#94a3b8;">Tidak ada unit kerja yang cocok dengan pencarian.</td></tr>
                    @endforelse
                @endif
            </tbody>
        </table>
    </div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">
                    {{ $editingId ? 'Edit Unit Kerja' : 'Tambah Unit Kerja' }}
                </h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Unit <span class="text-red-500">*</span></label>
                        <input wire:model="nama_unit" type="text" placeholder="cth. Fakultas Ekonomi dan Bisnis Islam"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama_unit') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('nama_unit') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tipe Unit <span class="text-red-500">*</span></label>
                        <select wire:model="tipe_unit"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tipe_unit') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                            <option value="">-- Pilih Tipe --</option>
                            <option value="universitas">Universitas</option>
                            <option value="wakil_rektor">Wakil Rektor</option>
                            <option value="fakultas">Fakultas</option>
                            <option value="program_studi">Program Studi</option>
                            <option value="upt">UPT</option>
                            <option value="lembaga">Lembaga</option>
                            <option value="unit_pendukung">Unit Pendukung</option>
                        </select>
                        @error('tipe_unit') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode</label>
                        <input wire:model="kode" type="text" placeholder="cth. FEBI" maxlength="20"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm uppercase focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Induk</label>
                        <select wire:model="parent_id"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                            <option value="">— Tidak ada (root) —</option>
                            @foreach($parents as $parent)
                            <option value="{{ $parent->id }}">{{ $parent->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Urutan</label>
                        <input wire:model="urutan" type="number" min="0"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    </div>

                    <div class="col-span-2 flex items-center gap-2">
                        <input wire:model="is_active" type="checkbox" id="uk_is_active" class="w-4 h-4 rounded" style="accent-color:#2451a8">
                        <label for="uk_is_active" class="text-sm text-slate-700">Unit aktif</label>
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

    {{-- Delete Confirmation Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Unit Kerja?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">
                "<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.
            </p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false"
                    class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                    Batal
                </button>
                <button wire:click="delete"
                    class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                    Hapus
                </button>
            </div>
        </div>
    </div>
</div>
