<div>
    @php
        $tahapanMeta = [
            'penetapan'    => ['label' => 'Penetapan',    'icon' => '📝', 'color' => '#2451a8', 'bg' => '#f8faff', 'desc' => 'Tahapan menetapkan standar mutu (siapa, apa, kapan, bagaimana).'],
            'pelaksanaan'  => ['label' => 'Pelaksanaan',  'icon' => '⚙️', 'color' => '#f07820', 'bg' => '#fff4ec', 'desc' => 'Tahapan implementasi standar di lapangan.'],
            'evaluasi'     => ['label' => 'Evaluasi',     'icon' => '🔍', 'color' => '#dc2626', 'bg' => '#fef2f2', 'desc' => 'Tahapan evaluasi pencapaian melalui monev/audit.'],
            'pengendalian' => ['label' => 'Pengendalian', 'icon' => '🎯', 'color' => '#a16207', 'bg' => '#fefce8', 'desc' => 'Tahapan pengendalian deviasi & tindak lanjut.'],
            'peningkatan'  => ['label' => 'Peningkatan',  'icon' => '📈', 'color' => '#16a34a', 'bg' => '#f0fdf4', 'desc' => 'Tahapan peningkatan standar berkelanjutan.'],
        ];
        $t = $tahapanMeta[$tahapan];
    @endphp

    @section('title', 'Edit Tahapan ' . $t['label'])
    @section('breadcrumb')
        <span class="text-slate-400">Dokumen Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('dokumen-mutu.manual.index') }}" class="text-slate-400 hover:text-slate-600">Manual SPMI</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('dokumen-mutu.manual.show', $manual) }}" class="text-slate-400 hover:text-slate-600">{{ Str::limit($manual->judul, 30) }}</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Edit {{ $t['label'] }}</span>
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
                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-sm" style="background:{{ $t['color'] }}">
                    <span>{{ $t['icon'] }}</span>
                </div>
                <span class="text-xs font-bold tracking-widest uppercase" style="color:{{ $t['color'] }}">Tahapan PPEPP</span>
            </div>
            <h1 class="text-xl font-bold" style="color:{{ $t['color'] }}">Edit Tahapan {{ $t['label'] }}</h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ $t['desc'] }}</p>
            <p class="text-xs text-slate-400 mt-1">Manual: <span class="font-medium text-slate-600">{{ $manual->judul }}</span></p>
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

    {{-- Editor --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $t['color'] }}">
        <div class="px-5 py-3 border-b border-slate-100" style="background:{{ $t['bg'] }}">
            <h3 class="text-sm font-bold" style="color:{{ $t['color'] }}">Isi Tahapan {{ $t['label'] }}</h3>
        </div>
        <div class="px-5 py-4">
            <div x-data="quillField('content', 'Tuliskan tahapan...', '400px')" class="quill-wrapper" wire:ignore>
                <div x-ref="editor"></div>
            </div>
            @error('content') <p class="mt-2 text-xs text-red-500">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- Action bar --}}
    <div class="mt-6 flex items-center justify-end gap-3 p-4 bg-white rounded-xl border border-slate-200">
        <a href="{{ route('dokumen-mutu.manual.show', $manual) }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">
            Batal
        </a>
        <button type="button"
            @click="$wire.save(window._quillInstances?.content?.root.innerHTML ?? '')"
            wire:loading.attr="disabled" wire:target="save"
            class="px-5 py-2 text-sm font-medium text-white rounded-lg disabled:opacity-60" style="background-color:{{ $t['color'] }}">
            <span wire:loading.remove wire:target="save">Simpan Tahapan</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </div>
</div>
