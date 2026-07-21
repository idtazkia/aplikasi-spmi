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
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-4">
        <p class="text-sm text-slate-500">Satu tahun akademik bisa ditetapkan sebagai <strong>aktif</strong> untuk digunakan di seluruh modul.</p>
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
            style="background-color:#f07820"
            onmouseover="this.style.backgroundColor='#d96010'"
            onmouseout="this.style.backgroundColor='#f07820'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Tahun Akademik
        </button>
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
        <table class="w-full text-sm spmi-cards">
            <thead>
                <tr style="background:#FAFAF7;border-bottom:1px solid #EEECE4;">
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Nama</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Periode</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Semester</th>
                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Status</th>
                    <th class="px-4 py-2.5 text-right text-[10px] font-bold uppercase tracking-wider" style="color:#8594A6;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tahunAkademiks as $ta)
                <tr class="hover:bg-slate-50/60 transition-colors" wire:key="ta-{{ $ta->id }}"
                    style="border-top:1px solid #F1EFE9;{{ $ta->is_aktif ? 'background:#f4f8ff;' : '' }}">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            @if($ta->is_aktif)
                            <span class="w-2 h-2 rounded-full flex-shrink-0 animate-pulse" style="background-color:#2451a8"></span>
                            @endif
                            <span class="font-semibold {{ $ta->is_aktif ? '' : 'text-slate-700' }}"
                                  style="{{ $ta->is_aktif ? 'color:#2451a8' : '' }}">
                                {{ $ta->nama }}
                            </span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-slate-600" data-label="Periode">{{ $ta->tahun_mulai }} / {{ $ta->tahun_selesai }}</td>
                    <td class="px-4 py-3" data-label="Semester">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize
                            {{ $ta->semester === 'ganjil' ? 'bg-indigo-100 text-indigo-700' : 'bg-pink-100 text-pink-700' }}">
                            {{ ucfirst($ta->semester) }}
                        </span>
                    </td>
                    <td class="px-4 py-3" data-label="Status">
                        @if($ta->is_aktif)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold"
                              style="background-color:#dbeafe;color:#1d4ed8;">
                            <span class="w-1.5 h-1.5 rounded-full" style="background-color:#2451a8"></span>
                            Aktif
                        </span>
                        @else
                        <button wire:click="setAktif({{ $ta->id }})"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">
                            Jadikan Aktif
                        </button>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap" data-label="Aksi">
                        <button wire:click="openEdit({{ $ta->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        @if(!$ta->is_aktif)
                        <button wire:click="confirmDelete({{ $ta->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @else
                        <span class="w-8 inline-block"></span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-4 py-10 text-center text-slate-400">
                        <svg class="mx-auto mb-2 opacity-30" width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Belum ada tahun akademik.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">
                    {{ $editingId ? 'Edit Tahun Akademik' : 'Tambah Tahun Akademik' }}
                </h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. 2025/2026 Ganjil"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Mulai <span class="text-red-500">*</span></label>
                        <input wire:model="tahun_mulai" type="number" min="2000" max="2100"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_mulai') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_mulai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Selesai <span class="text-red-500">*</span></label>
                        <input wire:model="tahun_selesai" type="number" min="2000" max="2100"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tahun_selesai') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                            onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        @error('tahun_selesai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Semester <span class="text-red-500">*</span></label>
                    <select wire:model="semester"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('semester') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                        <option value="">-- Pilih Semester --</option>
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                    @error('semester') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input wire:model="is_aktif" type="checkbox" id="ta_is_aktif" class="w-4 h-4 rounded" style="accent-color:#2451a8">
                    <label for="ta_is_aktif" class="text-sm text-slate-700">Jadikan tahun akademik aktif</label>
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Tahun Akademik?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
