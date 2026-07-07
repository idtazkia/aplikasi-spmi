<div>
    @section('title', 'Editor LED: ' . $section->judul)
    @section('breadcrumb')
        <a href="{{ route('akreditasi.proses.index') }}" class="text-slate-400 hover:text-slate-600">Proses</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('akreditasi.proses.show', $section->akreditasi_proses_id) }}" class="text-slate-400 hover:text-slate-600">{{ Str::limit($section->proses->nama, 25) }}</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">LED · {{ $section->bab }}</span>
    @endsection

    @if(session('success'))
    <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">{{ session('success') }}</div>
    @endif

    <div class="mb-4">
        <a href="{{ route('akreditasi.proses.show', $section->akreditasi_proses_id) }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Proses
        </a>
    </div>

    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold text-white" style="background:#2451a8">{{ $section->bab }}@if($section->sub_bab).{{ $section->sub_bab }}@endif</span>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">LED</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">Editor Laporan Evaluasi Diri</h1>
        <p class="text-sm text-slate-500 mt-0.5">{{ $section->proses->nama }} · {{ $section->proses->programStudi?->nama }}</p>
    </div>

    <div class="space-y-5">
        {{-- Meta --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Informasi Bagian</h3></div>
            <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Bab <span class="text-red-500">*</span></label>
                    <input wire:model="bab" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Sub Bab</label>
                    <input wire:model="sub_bab" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul <span class="text-red-500">*</span></label>
                    <input wire:model="judul" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
            </div>
        </div>

        {{-- Quill Editor --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#dcfce7"><h3 class="text-sm font-bold" style="color:#16a34a">Konten Laporan</h3></div>
            <div class="px-5 py-4">
                <div x-data="quillField('konten_rich_text', 'Tuliskan isi bagian LED ini...', '500px')" class="quill-wrapper" wire:ignore>
                    <div x-ref="editor"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
        <a href="{{ route('akreditasi.proses.show', $section->akreditasi_proses_id) }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
        <button @click="$wire.save(window._quillInstances?.konten_rich_text?.root.innerHTML ?? '')"
            class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Simpan Bagian</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </div>
</div>
