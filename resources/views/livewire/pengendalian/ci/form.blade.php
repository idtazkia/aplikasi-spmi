<div>
    @section('title', $ci ? 'Edit CI' : 'Tambah CI')
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('pengendalian.ci.index') }}" class="text-slate-400 hover:text-slate-600">CI</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $ci ? 'Edit' : 'Tambah' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('pengendalian.ci.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar CI
        </a>
    </div>

    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#16a34a">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Peningkatan PPEPP</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">{{ $ci ? 'Edit Aktivitas CI' : 'Tambah Aktivitas Continuous Improvement' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Catat aktivitas peningkatan berkelanjutan beserta baseline, target, strategi, dan dampak terukur.</p>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- LEFT --}}
            <div class="lg:col-span-1 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Informasi Dasar</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul <span class="text-red-500">*</span></label>
                            <input wire:model="judul" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('judul') border-red-400 @enderror">
                            @error('judul') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Sumber <span class="text-red-500">*</span></label>
                            <select wire:model="sumber" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                @foreach($sumberOptions as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Sumber Referensi</label>
                            <input wire:model="sumber_referensi" type="text" placeholder="cth. AMI-2025-TEM-005"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kategori Peningkatan <span class="text-red-500">*</span></label>
                            <select wire:model="kategori_peningkatan" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                @foreach($kategoriOptions as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                            <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="rencana">Rencana</option>
                                <option value="in_progress">Sedang Berjalan</option>
                                <option value="selesai">Selesai</option>
                                <option value="ditunda">Ditunda</option>
                                <option value="dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec"><h3 class="text-sm font-bold" style="color:#f07820">PIC & Target</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">PIC Unit</label>
                            <select wire:model="pic_unit_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="">-- Pilih --</option>
                                @foreach($unitKerjas as $uk) <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">PIC Personal</label>
                            <select wire:model="pic_user_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="">-- Pilih --</option>
                                @foreach($users as $u) <option value="{{ $u->id }}">{{ $u->nama_lengkap }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Selesai</label>
                            <input wire:model="target_selesai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Realisasi</label>
                            <input wire:model="tanggal_selesai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT --}}
            <div class="lg:col-span-2 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #64748b">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold text-slate-700">Deskripsi & Strategi</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi Aktivitas <span class="text-red-500">*</span></label>
                            <textarea wire:model="deskripsi" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('deskripsi') border-red-400 @enderror"></textarea>
                            @error('deskripsi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Baseline (kondisi awal)</label>
                                <textarea wire:model="baseline" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Peningkatan <span class="text-red-500">*</span></label>
                                <textarea wire:model="target_peningkatan" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('target_peningkatan') border-red-400 @enderror"></textarea>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Strategi / Rencana Tindakan</label>
                            <textarea wire:model="strategi" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Hasil Capaian (setelah selesai)</label>
                            <textarea wire:model="hasil_capaian" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#dcfce7">
                        <div>
                            <h3 class="text-sm font-bold" style="color:#16a34a">Dampak Terukur</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ count($dampak_terukur) }} indikator dampak</p>
                        </div>
                        <button type="button" wire:click="addDampak" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#16a34a">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah
                        </button>
                    </div>
                    <div class="px-5 py-4 space-y-2">
                        @foreach($dampak_terukur as $idx => $d)
                        <div class="flex gap-2" wire:key="dampak-{{ $idx }}">
                            <input wire:model="dampak_terukur.{{ $idx }}.indikator" type="text" placeholder="Indikator" class="flex-1 px-3 py-1.5 border border-slate-300 rounded text-sm">
                            <input wire:model="dampak_terukur.{{ $idx }}.sebelum" type="text" placeholder="Sebelum" class="w-28 px-3 py-1.5 border border-slate-300 rounded text-sm">
                            <input wire:model="dampak_terukur.{{ $idx }}.sesudah" type="text" placeholder="Sesudah" class="w-28 px-3 py-1.5 border border-slate-300 rounded text-sm">
                            <input wire:model="dampak_terukur.{{ $idx }}.satuan" type="text" placeholder="Satuan" class="w-24 px-3 py-1.5 border border-slate-300 rounded text-sm">
                            <button type="button" wire:click="removeDampak({{ $idx }})" class="px-2 text-red-500 hover:bg-red-50 rounded">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @endforeach
                        @if(empty($dampak_terukur))
                        <p class="text-sm text-slate-400 italic">Belum ada dampak terukur. Klik <strong>Tambah</strong> untuk catat indikator (baseline → target capaian).</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('pengendalian.ci.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $ci ? 'Simpan Perubahan' : 'Simpan CI' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
