<div>
    @section('title', $request ? 'Edit Usulan' : 'Ajukan Revisi Standar')
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('pengendalian.revisi-standar.index') }}" class="text-slate-400 hover:text-slate-600">Revisi Standar</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $request ? 'Edit' : 'Ajukan' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('pengendalian.revisi-standar.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
    </div>

    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#7c3aed">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2"/></svg>
            </div>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Peningkatan PPEPP</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">{{ $request ? 'Edit Usulan Revisi' : 'Ajukan Revisi Standar' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Usulkan perubahan pada standar mutu. Setelah disubmit akan melalui review + approval.</p>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-1 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Informasi Usulan</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Standar yang Direvisi <span class="text-red-500">*</span></label>
                            <select wire:model.live="standar_mutu_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('standar_mutu_id') border-red-400 @enderror">
                                <option value="">-- Pilih Standar --</option>
                                @foreach($standars as $s) <option value="{{ $s->id }}">{{ $s->kode }} · {{ Str::limit($s->nama, 40) }}</option> @endforeach
                            </select>
                            @error('standar_mutu_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        @if($selectedStandar)
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                            <p class="text-[10px] font-bold tracking-widest uppercase text-blue-700 mb-1">Standar Saat Ini</p>
                            <p class="text-sm font-semibold text-slate-800">{{ $selectedStandar->nama }}</p>
                            <p class="text-xs text-slate-600 mt-1">{{ Str::limit($selectedStandar->pernyataan_standar ?? $selectedStandar->deskripsi ?? '-', 150) }}</p>
                        </div>
                        @endif
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Usulan <span class="text-red-500">*</span></label>
                            <input wire:model="judul" type="text" placeholder="cth. Revisi target rasio dosen S3 menjadi 50%"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('judul') border-red-400 @enderror">
                            @error('judul') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Alasan Revisi <span class="text-red-500">*</span></label>
                            <textarea wire:model="alasan_revisi" rows="6" placeholder="Mengapa standar ini perlu direvisi? Sertakan data/temuan/justifikasi..."
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('alasan_revisi') border-red-400 @enderror"></textarea>
                            @error('alasan_revisi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Sumber Referensi --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#fff4ec">
                        <h3 class="text-sm font-bold" style="color:#f07820">Sumber Referensi</h3>
                        <button type="button" wire:click="addSumber" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold text-white" style="background:#f07820">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah
                        </button>
                    </div>
                    <div class="px-5 py-4 space-y-2">
                        @foreach($sumber_referensi as $idx => $s)
                        <div class="flex gap-2" wire:key="sumber-{{ $idx }}">
                            <select wire:model="sumber_referensi.{{ $idx }}.tipe" class="w-28 px-2 py-1.5 border border-slate-300 rounded text-sm">
                                <option value="ami">AMI</option>
                                <option value="rtm">RTM</option>
                                <option value="ci">CI</option>
                                <option value="benchmarking">Benchmark</option>
                                <option value="external">External</option>
                            </select>
                            <input wire:model="sumber_referensi.{{ $idx }}.deskripsi" type="text" placeholder="Deskripsi referensi"
                                class="flex-1 px-2 py-1.5 border border-slate-300 rounded text-sm">
                            <button type="button" wire:click="removeSumber({{ $idx }})" class="px-2 text-red-500 hover:bg-red-50 rounded">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @endforeach
                        @if(empty($sumber_referensi))
                        <p class="text-xs text-slate-400 italic">Belum ada referensi (opsional).</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- RIGHT: Usulan Perubahan --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#dcfce7">
                        <div>
                            <h3 class="text-sm font-bold" style="color:#16a34a">Usulan Perubahan</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ count($usulan_perubahan) }} field akan diubah</p>
                        </div>
                        <button type="button" wire:click="addUsulan" @disabled(!$standar_mutu_id) class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white disabled:opacity-50" style="background:#16a34a">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah Usulan
                        </button>
                    </div>
                    <div class="px-5 py-4 space-y-4">
                        @if(!$standar_mutu_id)
                        <p class="text-sm text-slate-400 italic text-center py-6">Pilih standar terlebih dahulu untuk mulai usulan perubahan.</p>
                        @endif
                        @foreach($usulan_perubahan as $idx => $u)
                        <div class="border border-slate-200 rounded-lg overflow-hidden" wire:key="usulan-{{ $idx }}" style="border-left:3px solid #16a34a">
                            <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background:#16a34a">{{ $idx + 1 }}</div>
                                    <select wire:model.live="usulan_perubahan.{{ $idx }}.field" class="px-3 py-1 border border-slate-300 rounded text-sm font-medium">
                                        @foreach($fieldOptions as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
                                    </select>
                                </div>
                                <button type="button" wire:click="removeUsulan({{ $idx }})" class="p-1 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <div class="px-4 py-3 grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1">Nilai Saat Ini</label>
                                    <textarea wire:model="usulan_perubahan.{{ $idx }}.nilai_lama" rows="3" readonly
                                        class="w-full px-3 py-2 border border-slate-200 rounded text-xs resize-y bg-slate-50 text-slate-600"></textarea>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#16a34a">Nilai Baru (Diusulkan) <span class="text-red-500">*</span></label>
                                    <textarea wire:model="usulan_perubahan.{{ $idx }}.nilai_baru" rows="3"
                                        class="w-full px-3 py-2 border border-green-200 rounded text-xs resize-y bg-green-50"></textarea>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1">Alasan Spesifik untuk Field Ini</label>
                                    <input wire:model="usulan_perubahan.{{ $idx }}.alasan" type="text" placeholder="Alasan singkat..."
                                        class="w-full px-3 py-1.5 border border-slate-300 rounded text-xs">
                                </div>
                            </div>
                        </div>
                        @endforeach
                        @error('usulan_perubahan') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('pengendalian.revisi-standar.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $request ? 'Simpan Perubahan' : 'Ajukan Usulan' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
