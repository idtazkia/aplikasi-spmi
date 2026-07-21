<div>
    @section('title', 'Edit Informasi Manual')
    @section('breadcrumb')
        <span class="text-slate-400">Dokumen Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('dokumen-mutu.manual.index') }}" class="text-slate-400 hover:text-slate-600">Manual SPMI</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('dokumen-mutu.manual.show', $manual) }}" class="text-slate-400 hover:text-slate-600">{{ Str::limit($manual->judul, 30) }}</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Edit Info</span>
    @endsection

    {{-- Back --}}
    <div class="mb-4">
        <a href="{{ route('dokumen-mutu.manual.show', $manual) }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Detail
        </a>
    </div>

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 mb-6">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#2451a8">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </div>
                <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Dokumen Mutu</span>
            </div>
            <h1 class="text-xl font-bold text-slate-800">Edit Informasi Manual</h1>
            <p class="text-sm text-slate-500 mt-0.5">Perbarui metadata, ruang lingkup, tujuan, dan pihak terlibat manual SPMI.</p>
        </div>
    </div>

    {{-- Flash --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <form wire:submit="save" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- LEFT: Informasi Dasar + Ruang Lingkup + Tujuan --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Informasi Dasar --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#f8faff">
                    <h3 class="text-sm font-bold" style="color:#2451a8">Informasi Dasar</h3>
                </div>
                <div class="px-5 py-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul <span class="text-red-500">*</span></label>
                        <input wire:model="judul" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('judul') border-red-400 @enderror">
                        @error('judul') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">No Dokumen <span class="text-red-500">*</span></label>
                            <input wire:model="no_dokumen" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('no_dokumen') border-red-400 @enderror">
                            @error('no_dokumen') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja <span class="text-red-500">*</span></label>
                            <select wire:model="unit_kerja_id" @disabled(!auth()->user()->isInstitutionalManager()) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100 disabled:text-slate-500 @error('unit_kerja_id') border-red-400 @enderror">
                                <option value="">-- Pilih Unit --</option>
                                @foreach($unitKerjas as $uk)
                                <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                                @endforeach
                            </select>
                            @error('unit_kerja_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Terbit <span class="text-red-500">*</span></label>
                            <input wire:model="tanggal_terbit" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('tanggal_terbit') border-red-400 @enderror">
                            @error('tanggal_terbit') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Berlaku <span class="text-red-500">*</span></label>
                            <input wire:model="tanggal_berlaku" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('tanggal_berlaku') border-red-400 @enderror">
                            @error('tanggal_berlaku') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Upload SK --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                    <h3 class="text-sm font-bold" style="color:#f07820">Upload SK (opsional)</h3>
                </div>
                <div class="px-5 py-4">
                    @if($manual->document)
                    <div class="mb-3 flex items-center gap-2 p-2 rounded-lg bg-slate-50 border border-slate-200 text-sm">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="text-slate-700">SK saat ini: <span class="font-medium">{{ $manual->document->nama }}</span></span>
                    </div>
                    @endif
                    <input wire:model="sk_file" type="file" accept=".pdf,.doc,.docx"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="mt-1 text-xs text-slate-400">PDF/Word, maks 25MB. Bila diunggah, akan menggantikan SK sebelumnya.</p>
                    @error('sk_file') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror

                    <div wire:loading wire:target="sk_file" class="mt-2 text-xs text-slate-500 flex items-center gap-1.5">
                        <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                        Mengunggah...
                    </div>
                </div>
            </div>

            {{-- Ruang Lingkup --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#f8faff">
                    <h3 class="text-sm font-bold" style="color:#2451a8">Ruang Lingkup <span class="text-red-500">*</span></h3>
                </div>
                <div class="px-5 py-4">
                    <textarea wire:model="ruang_lingkup" rows="4" placeholder="Jelaskan ruang lingkup manual..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('ruang_lingkup') border-red-400 @enderror"></textarea>
                    @error('ruang_lingkup') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Tujuan --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                    <h3 class="text-sm font-bold" style="color:#f07820">Tujuan</h3>
                </div>
                <div class="px-5 py-4">
                    <textarea wire:model="tujuan" rows="3" placeholder="Tuliskan tujuan manual..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"></textarea>
                </div>
            </div>
        </div>

        {{-- RIGHT: Pihak Terlibat --}}
        <div class="space-y-5">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#fff4ec">
                    <h3 class="text-sm font-bold" style="color:#f07820">Pihak Terlibat</h3>
                    <button wire:click="addPihak" type="button" class="text-xs font-semibold px-2 py-1 rounded-md hover:bg-orange-100" style="color:#f07820">+ Tambah</button>
                </div>
                <div class="px-5 py-4">
                    @if(count($pihak_terlibat) === 0)
                    <p class="text-sm text-slate-400 italic">Belum ada pihak terlibat. Klik "+ Tambah" untuk menambahkan.</p>
                    @endif
                    <div class="space-y-3">
                        @foreach($pihak_terlibat as $idx => $p)
                        <div class="rounded-lg border border-slate-200 p-3 space-y-2" wire:key="pihak-{{ $idx }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-500">Pihak #{{ $idx + 1 }}</span>
                                <button wire:click="removePihak({{ $idx }})" type="button" class="p-1 rounded text-red-500 hover:bg-red-50">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <input wire:model="pihak_terlibat.{{ $idx }}.role" type="text" placeholder="Role/Jabatan" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <textarea wire:model="pihak_terlibat.{{ $idx }}.tanggung_jawab" placeholder="Tanggung jawab" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"></textarea>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Action bar --}}
        <div class="lg:col-span-3 flex items-center justify-end gap-3 p-4 bg-white rounded-xl border border-slate-200">
            <a href="{{ route('dokumen-mutu.manual.show', $manual) }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">
                Batal
            </a>
            <button type="submit"
                wire:loading.attr="disabled" wire:target="save"
                class="px-5 py-2 text-sm font-medium text-white rounded-lg disabled:opacity-60" style="background-color:#2451a8">
                <span wire:loading.remove wire:target="save">Simpan Perubahan</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
