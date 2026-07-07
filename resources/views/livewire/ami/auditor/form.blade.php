<div>
    @section('title', $auditor ? 'Edit Auditor' : 'Tambah Auditor')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.auditor.index') }}" class="text-slate-400 hover:text-slate-600">Master Auditor</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $auditor ? 'Edit' : 'Tambah' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('ami.auditor.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Master Auditor
        </a>
    </div>

    {{-- Header --}}
    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#2451a8">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">AMI</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">{{ $auditor ? 'Edit Auditor' : 'Tambah Auditor' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Lengkapi data identitas, sertifikasi, dan bidang kompetensi auditor</p>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- LEFT: Identitas + status --}}
            <div class="lg:col-span-1 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <h3 class="text-sm font-bold" style="color:#2451a8">Identitas Auditor</h3>
                    </div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">User <span class="text-red-500">*</span></label>
                            <select wire:model="user_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('user_id') border-red-400 @enderror">
                                <option value="">-- Pilih User --</option>
                                @foreach($availableUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->nama_lengkap }} ({{ $u->email }})</option>
                                @endforeach
                            </select>
                            @error('user_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">NIP</label>
                            <input wire:model="nip" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                            @error('nip') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kualifikasi</label>
                            <input wire:model="kualifikasi" type="text" placeholder="cth. S1/S2/S3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            @error('kualifikasi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Status auditor --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                        <h3 class="text-sm font-bold" style="color:#f07820">Kapasitas Auditor <span class="text-red-500">*</span></h3>
                        <p class="text-[11px] mt-0.5" style="color:#9a6a3c">Kapasitas/kualifikasi dasar. <strong>Peran &amp; Ketua aktual ditetapkan per periode</strong> di Periode → Tim Auditor.</p>
                    </div>
                    <div class="px-5 py-4 space-y-2">
                        @foreach([
                            'lead'    => ['#f07820', '#fff4ec', 'Layak Ketua', 'Berkapasitas memimpin tim audit (Ketua)'],
                            'member'  => ['#2451a8', '#edf2fb', 'Auditor', 'Auditor pelaksana'],
                            'trainee' => ['#64748b', '#f1f5f9', 'Trainee', 'Calon auditor dalam masa pelatihan'],
                        ] as $val => $opt)
                        <label class="cursor-pointer block">
                            <input type="radio" wire:model.live="status" value="{{ $val }}" class="sr-only peer">
                            <div class="px-3 py-2.5 rounded-lg border-2 transition-all"
                                style="border-color:{{ $status === $val ? $opt[0] : '#e2e8f0' }};background:{{ $status === $val ? $opt[1] : '#fff' }}">
                                <p class="text-sm font-semibold" style="color:{{ $status === $val ? $opt[0] : '#64748b' }}">{{ $opt[2] }}</p>
                                <p class="text-xs mt-0.5" style="color:{{ $status === $val ? $opt[0] : '#94a3b8' }};opacity:0.8">{{ $opt[3] }}</p>
                            </div>
                        </label>
                        @endforeach
                        @error('status') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Aktif --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#dcfce7">
                        <h3 class="text-sm font-bold" style="color:#16a34a">Keaktifan</h3>
                    </div>
                    <div class="px-5 py-4">
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input wire:model="aktif" type="checkbox" class="w-4 h-4 mt-0.5" style="accent-color:#16a34a">
                            <span class="text-sm text-slate-700">Auditor aktif (dapat ditugaskan ke jadwal audit)</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- RIGHT: Sertifikasi, bidang, catatan --}}
            <div class="lg:col-span-2 space-y-5">
                {{-- Sertifikasi --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #0891b2">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#cffafe">
                        <h3 class="text-sm font-bold" style="color:#0891b2">Sertifikasi</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Periode keberlakuan sertifikat auditor</p>
                    </div>
                    <div class="px-5 py-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Sertifikasi</label>
                                <input wire:model="tanggal_sertifikasi" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('tanggal_sertifikasi') border-red-400 @enderror">
                                @error('tanggal_sertifikasi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Masa Berlaku Sertifikat</label>
                                <input wire:model="masa_berlaku_sertifikat" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('masa_berlaku_sertifikat') border-red-400 @enderror">
                                @error('masa_berlaku_sertifikat') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        {{-- Berkas sertifikat (bisa lebih dari satu) --}}
                        <div class="mt-4 pt-4" style="border-top:1px dashed #EEECE4;">
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Berkas Sertifikat <span class="text-slate-400 font-normal">(boleh lebih dari satu)</span></label>

                            @if($auditor && $auditor->sertifikatDokumens->count())
                            <ul class="mb-2 space-y-1.5">
                                @foreach($auditor->sertifikatDokumens as $doc)
                                <li class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg" style="border:1px solid #E4E2DB;background:#fbfaf7;">
                                    <a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 text-xs font-medium" style="color:#0891b2;" title="{{ $doc->namaFileTampil() }}">
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span class="truncate">{{ $doc->namaFileTampil() }}</span>
                                        <span class="text-[10px] text-slate-400 flex-shrink-0">{{ $doc->fileSizeFormatted() }}</span>
                                    </a>
                                    <button type="button" wire:click="deleteSertifikat({{ $doc->id }})" wire:confirm="Hapus berkas sertifikat ini?" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </li>
                                @endforeach
                            </ul>
                            @endif

                            <input wire:model="sertifikat_files" type="file" multiple accept=".pdf,.png,.jpg,.jpeg"
                                class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-cyan-50 file:text-cyan-700">
                            <p class="mt-1 text-xs text-slate-400">PDF/Gambar · maks 25MB per berkas.</p>
                            @error('sertifikat_files.*')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            <div wire:loading wire:target="sertifikat_files" class="mt-1 text-xs text-blue-600">Mengunggah…</div>
                            @unless($auditor)<p class="mt-1 text-[11px] text-amber-600">Berkas akan terunggah setelah data auditor disimpan.</p>@endunless
                        </div>
                    </div>
                </div>

                {{-- Bidang Kompetensi --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                        <div>
                            <h3 class="text-sm font-bold" style="color:#2451a8">Bidang Kompetensi</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Area keahlian yang dikuasai auditor</p>
                        </div>
                        <button wire:click="addBidang" type="button"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white"
                            style="background-color:#2451a8">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah Bidang
                        </button>
                    </div>
                    <div class="px-5 py-4">
                        @if(count($bidang_kompetensi) === 0)
                        <div class="flex flex-col items-center justify-center py-8 rounded-lg border border-dashed border-slate-300 bg-slate-50">
                            <svg class="w-10 h-10 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada bidang kompetensi</p>
                            <p class="text-xs text-slate-400">Klik "Tambah Bidang" untuk mengisi area keahlian auditor</p>
                        </div>
                        @else
                        <div class="space-y-2">
                            @foreach($bidang_kompetensi as $idx => $b)
                            <div class="flex flex-col md:flex-row gap-2 p-3 rounded-lg border border-slate-200 bg-slate-50" wire:key="bidang-{{ $idx }}">
                                <select wire:model="bidang_kompetensi.{{ $idx }}.kelompok" class="md:w-52 px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                                    <option value="pendidikan">Pendidikan</option>
                                    <option value="penelitian">Penelitian</option>
                                    <option value="pkm">PkM</option>
                                    <option value="tata_pamong">Tata Pamong</option>
                                    <option value="sdm">SDM</option>
                                    <option value="keuangan_sarpras">Keuangan & Sarpras</option>
                                    <option value="lainnya">Lainnya</option>
                                </select>
                                <input wire:model="bidang_kompetensi.{{ $idx }}.deskripsi" type="text" placeholder="Deskripsi bidang kompetensi"
                                    class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                                <button wire:click="removeBidang({{ $idx }})" type="button" class="inline-flex items-center justify-center px-3 py-2 rounded-lg text-red-600 hover:bg-red-50 border border-slate-200 bg-white" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Catatan --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #64748b">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <h3 class="text-sm font-bold text-slate-700">Catatan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Informasi tambahan terkait auditor</p>
                    </div>
                    <div class="px-5 py-4">
                        <textarea wire:model="catatan" rows="4" placeholder="Catatan internal terkait auditor (opsional)..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('catatan') border-red-400 @enderror"></textarea>
                        @error('catatan') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom action bar --}}
        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('ami.auditor.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $auditor ? 'Simpan Perubahan' : 'Simpan Auditor' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
