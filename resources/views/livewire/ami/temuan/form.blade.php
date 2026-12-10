<div>
    @section('title', $temuan ? 'Edit Temuan' : 'Tambah Temuan')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.temuan.index') }}" class="text-slate-400 hover:text-slate-600">Temuan</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $temuan ? 'Edit' : 'Tambah' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('ami.temuan.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Temuan
        </a>
    </div>

    {{-- Header --}}
    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#dc2626">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">AMI</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">{{ $temuan ? 'Edit Temuan' : 'Tambah Temuan Audit' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Catat hasil audit beserta klasifikasi dan analisisnya</p>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- LEFT: Konteks audit + kategori --}}
            <div class="lg:col-span-1 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <h3 class="text-sm font-bold" style="color:#2451a8">Konteks Audit</h3>
                    </div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Jadwal Audit <span class="text-red-500">*</span></label>
                            <select wire:model="ami_jadwal_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('ami_jadwal_id') border-red-400 @enderror">
                                <option value="">-- Pilih Jadwal --</option>
                                @foreach($jadwals as $j)
                                <option value="{{ $j->id }}">{{ $j->auditiUnit?->nama_unit }} · {{ $j->tanggal_pelaksanaan?->format('d M Y') }}</option>
                                @endforeach
                            </select>
                            @error('ami_jadwal_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Standar Terkait</label>
                            <select wire:model.live="standar_mutu_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="">-- (opsional) --</option>
                                @foreach($standars as $s)
                                <option value="{{ $s->id }}">{{ $s->kode }} · {{ Str::limit($s->nama, 40) }}</option>
                                @endforeach
                            </select>
                            @if($renopTerkait->isNotEmpty())
                            <div class="mt-2 p-2.5 rounded-lg bg-violet-50 border border-violet-100">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-violet-700 mb-1">Program Renop terkait standar ini (referensi)</p>
                                <ul class="space-y-0.5">
                                    @foreach($renopTerkait as $r)
                                    <li class="text-xs text-slate-600">{{ $r->renop?->nama }} — {{ $r->judul }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kriteria — Klausul Standar yang Dilanggar</label>
                            <input wire:model="klausul_dilanggar" type="text" placeholder="cth. SN-PEND-05 pasal 3 ayat 2"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status Tindak Lanjut</label>
                            <select wire:model="status_tindak_lanjut" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="open">Open</option>
                                <option value="in_progress">Sedang Berjalan</option>
                                <option value="closed">Closed</option>
                                <option value="overdue">Overdue</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Batas Waktu Closing
                                <span class="text-[10px] font-normal text-slate-400">(tenggat perbaikan temuan)</span>
                            </label>
                            <input wire:model="deadline_closing" type="date"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('deadline_closing') border-red-400 @enderror">
                            @error('deadline_closing') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            <p class="mt-1 text-[11px] text-slate-400">
                                Saran otomatis dari kategori (Major 30 hari · Minor 60 · Observasi 90 · Positif tak butuh deadline) sejak tanggal audit — bisa diubah manual.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Kategori temuan --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #dc2626">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#fee2e2">
                        <h3 class="text-sm font-bold" style="color:#dc2626">Kategori Temuan <span class="text-red-500">*</span></h3>
                    </div>
                    <div class="px-5 py-4 space-y-2">
                        {{-- Kategori temuan sesuai Panduan AMI Tazkia 2025: Major · Minor · Observasi --}}
                        @foreach([
                            'kts_major' => ['#dc2626', '#fee2e2', 'Major', 'Ketidaksesuaian yang merugikan/serius'],
                            'kts_minor' => ['#f07820', '#fff4ec', 'Minor', 'Ketidaksesuaian persyaratan rekaman/validasi'],
                            'observasi' => ['#a16207', '#fef9c3', 'Observasi (OB)', 'Tidak melanggar aturan tapi berpotensi merusak sistem'],
                            'positif'   => ['#16a34a', '#dcfce7', 'Temuan Positif', 'Capaian memenuhi/melampaui target — praktik baik, tak butuh PTK/RTL'],
                        ] as $val => $opt)
                        <label class="cursor-pointer block">
                            <input type="radio" wire:model.live="kategori" value="{{ $val }}" class="sr-only peer">
                            <div class="px-3 py-2.5 rounded-lg border-2 transition-all"
                                style="border-color:{{ $kategori === $val ? $opt[0] : '#e2e8f0' }};background:{{ $kategori === $val ? $opt[1] : '#fff' }}">
                                <p class="text-sm font-semibold" style="color:{{ $kategori === $val ? $opt[0] : '#64748b' }}">{{ $opt[2] }}</p>
                                <p class="text-xs mt-0.5" style="color:{{ $kategori === $val ? $opt[0] : '#94a3b8' }};opacity:0.8">{{ $opt[3] }}</p>
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- RIGHT: Deskripsi + analisis --}}
            <div class="lg:col-span-2 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <h3 class="text-sm font-bold" style="color:#2451a8">Deskripsi Kondisi (Temuan)</h3>
                    </div>
                    <div class="px-5 py-4">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi <span class="text-red-500">*</span></label>
                        <textarea wire:model="deskripsi_temuan" rows="5" placeholder="Uraikan KONDISI/FAKTA yang ditemukan secara spesifik dan obyektif (mis. dokumen/bukti apa yang tidak tersedia, prosedur apa yang tidak dijalankan). Cukup kondisinya saja — penyebab, dampak, dan rekomendasi sudah punya kolom sendiri di bawah, tidak perlu diulang di sini."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('deskripsi_temuan') border-red-400 @enderror"></textarea>
                        <p class="mt-1 text-xs text-slate-400">Cukup uraikan kondisi/fakta yang diobservasi. Penyebab, dampak, dan rekomendasi masing-masing sudah punya kolom terpisah.</p>
                        @error('deskripsi_temuan') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #64748b">
                        <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                            <h3 class="text-sm font-bold text-slate-700">Akar Penyebab</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Apa penyebab mendasar temuan ini?</p>
                        </div>
                        <div class="px-5 py-4">
                            <textarea wire:model="akar_masalah" rows="4" placeholder="Analisis 5 Why atau Fishbone..."
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                        <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                            <h3 class="text-sm font-bold" style="color:#f07820">Akibat (Dampak)</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Konsekuensi jika tidak ditangani</p>
                        </div>
                        <div class="px-5 py-4">
                            <textarea wire:model="dampak" rows="4" placeholder="Dampak terhadap mutu, layanan, akreditasi, dll..."
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#dcfce7">
                        <h3 class="text-sm font-bold" style="color:#16a34a">Rekomendasi</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Saran tindakan korektif dari auditor</p>
                    </div>
                    <div class="px-5 py-4">
                        <textarea wire:model="rekomendasi" rows="4" placeholder="Rekomendasi spesifik untuk perbaikan..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom action bar --}}
        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('ami.temuan.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $temuan ? 'Simpan Perubahan' : 'Simpan Temuan' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
