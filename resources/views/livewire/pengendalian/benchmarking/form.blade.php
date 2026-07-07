<div>
    @section('title', $benchmarking ? 'Edit Benchmarking' : 'Tambah Benchmarking')
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('pengendalian.benchmarking.index') }}" class="text-slate-400 hover:text-slate-600">Benchmarking</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $benchmarking ? 'Edit' : 'Tambah' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('pengendalian.benchmarking.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#7c3aed">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2"/></svg>
            </div>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Peningkatan PPEPP</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">{{ $benchmarking ? 'Edit Benchmarking' : 'Tambah Aktivitas Benchmarking' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Bandingkan praktik mutu dengan PT lain, identifikasi gap, dan susun rekomendasi.</p>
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
                            <input wire:model="judul" type="text" placeholder="cth. Benchmarking SPMI ke UII Yogyakarta"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('judul') border-red-400 @enderror">
                            @error('judul') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama PT Pembanding <span class="text-red-500">*</span></label>
                            <input wire:model="nama_pt_pembanding" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('nama_pt_pembanding') border-red-400 @enderror">
                            @error('nama_pt_pembanding') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis PT</label>
                                <select wire:model="jenis_pt" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                    <option value="ptn">PTN</option>
                                    <option value="pts">PTS</option>
                                    <option value="luar_negeri">Luar Negeri</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Lokasi</label>
                                <input wire:model="lokasi_pt" type="text" placeholder="Kota" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Pelaksanaan <span class="text-red-500">*</span></label>
                            <input wire:model="tanggal_pelaksanaan" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Standar Mutu Terkait</label>
                            <select wire:model="standar_mutu_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="">-- Opsional --</option>
                                @foreach($standars as $s) <option value="{{ $s->id }}">{{ $s->kode }} · {{ Str::limit($s->nama, 35) }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                            <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="rencana">Rencana</option>
                                <option value="terlaksana">Terlaksana</option>
                                <option value="tindak_lanjut">Tindak Lanjut</option>
                                <option value="selesai">Selesai</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT --}}
            <div class="lg:col-span-2 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #64748b">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold text-slate-700">Aspek yang Dibandingkan</h3></div>
                    <div class="px-5 py-4">
                        <textarea wire:model="aspek_dibandingkan" rows="3" placeholder="cth. Tata kelola LPM, mekanisme PPEPP, sistem AMI, jumlah auditor, dll..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('aspek_dibandingkan') border-red-400 @enderror"></textarea>
                        @error('aspek_dibandingkan') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #7c3aed">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#ede9fe">
                        <div>
                            <h3 class="text-sm font-bold" style="color:#7c3aed">Hasil Observasi</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ count($hasil_observasi) }} aspek · Bandingkan kondisi Tazkia dengan PT pembanding</p>
                        </div>
                        <button type="button" wire:click="addObservasi" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#7c3aed">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah
                        </button>
                    </div>
                    <div class="px-5 py-4 space-y-3">
                        @foreach($hasil_observasi as $idx => $o)
                        <div class="border border-slate-200 rounded-lg p-3" wire:key="obs-{{ $idx }}" style="border-left:3px solid #7c3aed">
                            <div class="flex items-start gap-3">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background:#7c3aed">{{ $idx + 1 }}</div>
                                <div class="flex-1 space-y-2">
                                    <input wire:model="hasil_observasi.{{ $idx }}.aspek" type="text" placeholder="Aspek yang dibandingkan"
                                        class="w-full px-3 py-1.5 border border-slate-300 rounded text-sm font-medium">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                        <textarea wire:model="hasil_observasi.{{ $idx }}.kondisi_tazkia" rows="2" placeholder="Kondisi Tazkia saat ini..."
                                            class="px-3 py-1.5 border border-slate-300 rounded text-xs resize-y"></textarea>
                                        <textarea wire:model="hasil_observasi.{{ $idx }}.kondisi_pembanding" rows="2" placeholder="Kondisi PT pembanding..."
                                            class="px-3 py-1.5 border border-slate-300 rounded text-xs resize-y"></textarea>
                                    </div>
                                    <textarea wire:model="hasil_observasi.{{ $idx }}.gap" rows="1" placeholder="Gap / kesenjangan yang ditemukan..."
                                        class="w-full px-3 py-1.5 border border-orange-200 rounded text-xs bg-orange-50 resize-y" style="color:#9a3412"></textarea>
                                </div>
                                <button type="button" wire:click="removeObservasi({{ $idx }})" class="p-1 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>
                        @endforeach
                        @if(empty($hasil_observasi))
                        <p class="text-sm text-slate-400 italic">Belum ada observasi. Klik <strong>Tambah</strong> untuk catat hasil pembandingan.</p>
                        @endif
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#dcfce7">
                        <div>
                            <h3 class="text-sm font-bold" style="color:#16a34a">Rekomendasi</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ count($rekomendasi) }} rekomendasi tindak lanjut</p>
                        </div>
                        <button type="button" wire:click="addRekomendasi" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#16a34a">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah
                        </button>
                    </div>
                    <div class="px-5 py-4 space-y-2">
                        @foreach($rekomendasi as $idx => $r)
                        <div class="flex gap-2" wire:key="rek-{{ $idx }}">
                            <select wire:model="rekomendasi.{{ $idx }}.prioritas" class="w-32 px-3 py-1.5 border border-slate-300 rounded text-sm">
                                <option value="tinggi">Tinggi</option>
                                <option value="sedang">Sedang</option>
                                <option value="rendah">Rendah</option>
                            </select>
                            <textarea wire:model="rekomendasi.{{ $idx }}.deskripsi" rows="1" placeholder="Rekomendasi tindakan..."
                                class="flex-1 px-3 py-1.5 border border-slate-300 rounded text-sm resize-y"></textarea>
                            <button type="button" wire:click="removeRekomendasi({{ $idx }})" class="px-2 text-red-500 hover:bg-red-50 rounded">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec"><h3 class="text-sm font-bold" style="color:#f07820">Catatan Pelaksanaan</h3></div>
                    <div class="px-5 py-4">
                        <textarea wire:model="catatan_pelaksanaan" rows="4" placeholder="Catatan teknis pelaksanaan: peserta, dokumentasi, follow-up komunikasi, dll..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('pengendalian.benchmarking.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $benchmarking ? 'Simpan Perubahan' : 'Simpan Benchmarking' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
