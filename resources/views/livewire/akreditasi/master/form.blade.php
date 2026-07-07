<div>
    @section('title', $akreditasi ? 'Edit Akreditasi' : 'Tambah Akreditasi')
    @section('breadcrumb')
        <span class="text-slate-400">Akreditasi</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('akreditasi.master.index') }}" class="text-slate-400 hover:text-slate-600">Master Prodi</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $akreditasi ? 'Edit' : 'Tambah' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('akreditasi.master.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-800">{{ $akreditasi ? 'Edit Data Akreditasi' : 'Tambah Akreditasi Prodi' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Data peringkat akreditasi aktif beserta SK dan masa berlaku.</p>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- LEFT: Form --}}
            <div class="lg:col-span-2 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Informasi Akreditasi</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Program Studi <span class="text-red-500">*</span></label>
                                <select wire:model.live="program_studi_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('program_studi_id') border-red-400 @enderror">
                                    <option value="">-- Pilih Prodi --</option>
                                    @foreach($prodis as $p) <option value="{{ $p->id }}">{{ $p->nama }} ({{ strtoupper($p->jenjang) }})</option> @endforeach
                                </select>
                                @error('program_studi_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Instrumen <span class="text-red-500">*</span></label>
                                <select wire:model="akreditasi_instrument_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('akreditasi_instrument_id') border-red-400 @enderror">
                                    <option value="">-- Pilih --</option>
                                    @foreach($instruments as $i) <option value="{{ $i->id }}">{{ $i->nama }}</option> @endforeach
                                </select>
                                @error('akreditasi_instrument_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Peringkat <span class="text-red-500">*</span></label>
                            <div class="grid grid-cols-4 gap-2">
                                @foreach(['Unggul' => '#16a34a', 'Baik Sekali' => '#2451a8', 'Baik' => '#f07820', 'Terakreditasi' => '#64748b'] as $val => $color)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model="peringkat" value="{{ $val }}" class="sr-only peer">
                                    <div class="px-3 py-2 rounded-lg border-2 text-center text-sm font-semibold transition-all"
                                        style="border-color:{{ $peringkat === $val ? $color : '#e2e8f0' }};background:{{ $peringkat === $val ? $color : '#fff' }};color:{{ $peringkat === $val ? '#fff' : '#64748b' }}">
                                        {{ $val }}
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">No SK <span class="text-red-500">*</span></label>
                                <input wire:model="no_sk" type="text" placeholder="cth. 1234/SK/BAN-PT/Ak-PPJ/PT/2024"
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono @error('no_sk') border-red-400 @enderror">
                                @error('no_sk') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal SK <span class="text-red-500">*</span></label>
                                <input wire:model="tanggal_sk" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Masa Berlaku Mulai <span class="text-red-500">*</span></label>
                                <input wire:model="masa_berlaku_mulai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Masa Berlaku Akhir <span class="text-red-500">*</span></label>
                                <input wire:model="masa_berlaku_akhir" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('masa_berlaku_akhir') border-red-400 @enderror">
                                @error('masa_berlaku_akhir') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                            <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                <option value="aktif">Aktif</option>
                                <option value="reakreditasi_proses">Reakreditasi (Proses)</option>
                                <option value="surveilan">Surveilan</option>
                                <option value="kadaluarsa">Kadaluarsa</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Upload Dokumen SK</label>
                            <input wire:model="sk_file" type="file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                                class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700">
                            <p class="mt-1 text-xs text-slate-400">PDF/Word/Image, maks 25MB.</p>
                            <div wire:loading wire:target="sk_file" class="mt-1 text-xs text-blue-600">Mengunggah…</div>
                            @error('sk_file')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            @if($akreditasi && $akreditasi->skDocument)
                            <p class="mt-1 text-xs text-green-600">✓ SK saat ini:
                                <a href="{{ $akreditasi->skDocument->fileUrl() }}" target="_blank" rel="noopener" class="underline">{{ $akreditasi->skDocument->nama }}</a>
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Upload Sertifikat</label>
                            <input wire:model="sertifikat_file" type="file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                                class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700">
                            <p class="mt-1 text-xs text-slate-400">PDF/Word/Image, maks 25MB.</p>
                            <div wire:loading wire:target="sertifikat_file" class="mt-1 text-xs text-blue-600">Mengunggah…</div>
                            @error('sertifikat_file')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            @if($akreditasi && $akreditasi->sertifikatDocument)
                            <p class="mt-1 text-xs text-green-600">✓ Sertifikat saat ini:
                                <a href="{{ $akreditasi->sertifikatDocument->fileUrl() }}" target="_blank" rel="noopener" class="underline">{{ $akreditasi->sertifikatDocument->nama }}</a>
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                            <textarea wire:model="catatan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                    </div>
                </div>

                {{-- Reakreditasi: tambah ke histori --}}
                @if(!$akreditasi)
                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input wire:model.live="tambah_histori" type="checkbox" class="w-4 h-4" style="accent-color:#2451a8">
                        <span class="text-sm font-medium text-slate-700">Ini adalah reakreditasi — pindahkan akreditasi lama ke histori</span>
                    </label>
                </div>
                @endif
                @if($tambah_histori)
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #64748b">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold text-slate-700">Akreditasi Lama (Histori)</h3></div>
                    <div class="px-5 py-4 space-y-3">
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Peringkat Lama</label>
                                <input wire:model="hist_peringkat" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">No SK Lama</label>
                                <input wire:model="hist_no_sk" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Lembaga</label>
                                <input wire:model="hist_lembaga" type="text" placeholder="BAN-PT, LAMEMBA..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal SK Lama</label>
                                <input wire:model="hist_tanggal_sk" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Periode Mulai</label>
                                <input wire:model="hist_periode_mulai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Periode Akhir</label>
                                <input wire:model="hist_periode_akhir" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            {{-- RIGHT: Riwayat Akreditasi --}}
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden sticky top-4" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec"><h3 class="text-sm font-bold" style="color:#f07820">Riwayat Akreditasi</h3></div>
                    <div class="px-5 py-4">
                        @forelse($historis as $h)
                        <div class="border border-slate-100 rounded-lg p-3 mb-3 last:mb-0" style="border-left:3px solid #94a3b8">
                            <p class="text-sm font-semibold text-slate-800">{{ $h->peringkat }}</p>
                            <p class="text-xs text-slate-500 font-mono mt-1">{{ $h->no_sk }}</p>
                            <p class="text-xs text-slate-600 mt-1">{{ $h->periode_mulai?->format('M Y') }} – {{ $h->periode_akhir?->format('M Y') }}</p>
                            @if($h->lembaga) <p class="text-xs text-slate-400 mt-1">{{ $h->lembaga }}</p> @endif
                        </div>
                        @empty
                        <p class="text-sm text-slate-400 italic">@if($program_studi_id) Belum ada riwayat akreditasi @else Pilih prodi untuk lihat riwayat @endif</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('akreditasi.master.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save,sk_file,sertifikat_file">
                <span wire:loading.remove wire:target="save">{{ $akreditasi ? 'Simpan Perubahan' : 'Simpan' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
