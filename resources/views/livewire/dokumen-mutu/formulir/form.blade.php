<div>
    @section('title', $formulir ? 'Edit Formulir' : 'Tambah Formulir')
    @section('breadcrumb')
        <span class="text-slate-400">Dokumen Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('dokumen-mutu.formulir.index') }}" class="text-slate-400 hover:text-slate-600">Formulir SPMI</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $formulir ? 'Edit' : 'Tambah' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('dokumen-mutu.formulir.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Formulir
        </a>
    </div>

    {{-- Header --}}
    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#2451a8">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9h6m-6 4h6"/></svg>
            </div>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Dokumen Mutu</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">{{ $formulir ? 'Edit Formulir SPMI' : 'Tambah Formulir SPMI' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Template formulir baku untuk audit, monev, RTM, dan kegiatan SPMI lainnya</p>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- LEFT: Identitas --}}
            <div class="lg:col-span-1 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <h3 class="text-sm font-bold" style="color:#2451a8">Identitas Formulir</h3>
                    </div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Formulir <span class="text-red-500">*</span></label>
                            <input wire:model="nama" type="text" placeholder="cth. Checklist AMI Standar SDM"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('nama') border-red-400 @enderror">
                            @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode <span class="text-red-500">*</span></label>
                            <input wire:model="kode" type="text" placeholder="FORM-AMI-001"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono @error('kode') border-red-400 @enderror">
                            @error('kode') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kategori <span class="text-red-500">*</span></label>
                            <select wire:model="kategori" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('kategori') border-red-400 @enderror">
                                @foreach($kategoriOptions as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('kategori') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja</label>
                            <select wire:model="unit_kerja_id" @disabled(!auth()->user()->isInstitutionalManager()) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="">-- Pilih Unit Kerja --</option>
                                @foreach($unitKerjas as $uk)
                                <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input wire:model="aktif" type="checkbox" class="w-4 h-4" style="accent-color:#2451a8">
                            <span class="text-sm text-slate-700">Formulir aktif (tersedia untuk diunduh)</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- RIGHT: Konten --}}
            <div class="lg:col-span-2 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                        <h3 class="text-sm font-bold" style="color:#f07820">File Template</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Unggah file template formulir untuk diunduh pengguna</p>
                    </div>
                    <div class="px-5 py-4 space-y-3">
                        @if($formulir && $formulir->document)
                        <div class="flex items-center gap-3 p-3 rounded-lg border border-slate-200" style="background:#f8fafc">
                            <div class="w-10 h-12 rounded-md flex items-center justify-center text-white text-[10px] font-bold uppercase flex-shrink-0" style="background:#2451a8">
                                {{ strtoupper($formulir->document->fileExtension() ?? 'FILE') }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-700 truncate">{{ $formulir->document->nama }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">File saat ini — kosongkan input di bawah untuk mempertahankan</p>
                            </div>
                        </div>
                        @endif

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                {{ $formulir ? 'Ganti File Template' : 'File Template' }}
                                {!! $formulir ? '<span class="text-xs text-slate-400 font-normal">(opsional)</span>' : '<span class="text-red-500">*</span>' !!}
                            </label>
                            <input wire:model="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx"
                                class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 @error('file') border-red-400 @enderror">
                            <p class="mt-1 text-xs text-slate-400">PDF, Word, atau Excel. Maks 25MB.</p>
                            @error('file') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            <div wire:loading wire:target="file" class="mt-1 text-xs text-blue-600">Mengunggah...</div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #64748b">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                        <h3 class="text-sm font-bold text-slate-700">Deskripsi Singkat</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Untuk apa formulir ini digunakan</p>
                    </div>
                    <div class="px-5 py-4">
                        <textarea wire:model="deskripsi" rows="3" placeholder="Untuk apa formulir ini digunakan..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('deskripsi') border-red-400 @enderror"></textarea>
                        @error('deskripsi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#dcfce7">
                        <h3 class="text-sm font-bold" style="color:#16a34a">Cara Pengisian</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Petunjuk singkat cara mengisi formulir</p>
                    </div>
                    <div class="px-5 py-4">
                        <textarea wire:model="cara_pengisian" rows="5" placeholder="Petunjuk singkat cara mengisi formulir..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('cara_pengisian') border-red-400 @enderror"></textarea>
                        @error('cara_pengisian') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom action bar --}}
        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('dokumen-mutu.formulir.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save,file">
                <span wire:loading.remove wire:target="save">{{ $formulir ? 'Simpan Perubahan' : 'Simpan Formulir' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
