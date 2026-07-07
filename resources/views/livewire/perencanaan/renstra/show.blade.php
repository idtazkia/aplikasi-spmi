<div>
    @php $bisaKelola = auth()->user()->canManageRenstraUnit($renstra->unit_kerja_id); @endphp    @section('title', $renstra->nama)
    @section('breadcrumb')
        <a href="{{ route('perencanaan.renstra.index') }}" class="text-slate-400 hover:text-slate-600">Renstra</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($renstra->nama, 40) }}</span>
    @endsection

    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Back link --}}
    <div class="mb-4">
        <a href="{{ route('perencanaan.renstra.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Renstra
        </a>
    </div>

    {{-- Info banner (mini navy) --}}
    @php
    $scShow = match($renstra->status) {
        'aktif'   => 'background-color:rgba(219,234,254,0.25);color:#93c5fd;border-color:rgba(147,197,253,0.4)',
        'selesai' => 'background-color:rgba(220,252,231,0.2);color:#86efac;border-color:rgba(134,239,172,0.4)',
        default   => 'background-color:rgba(241,245,249,0.2);color:#cbd5e1;border-color:rgba(203,213,225,0.4)',
    };
    @endphp
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border capitalize" style="{{ $scShow }}">
                        {{ ucfirst($renstra->status) }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/10 text-blue-100 border border-white/20">
                        {{ $renstra->tahun_awal }}–{{ $renstra->tahun_akhir }}
                    </span>
                </div>
                <h2 class="text-xl font-bold leading-tight text-white">{{ $renstra->nama }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                    @if($renstra->rip)
                    <span class="text-blue-200 text-sm flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 flex-shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        RIP: {{ $renstra->rip->nama }}
                    </span>
                    @endif
                    @if($renstra->unitKerja)
                    <span class="text-blue-200 text-sm flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 flex-shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        {{ $renstra->unitKerja->nama_unit }}
                    </span>
                    @endif
                </div>
                @if($renstra->deskripsi)
                <p class="text-blue-100 text-sm mt-2 opacity-80">{{ $renstra->deskripsi }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Pill/Segmented Tabs --}}
    <div class="bg-slate-100 rounded-xl p-1 flex gap-1 mb-5 w-full sm:w-auto sm:inline-flex">
        @foreach(['sasaran' => 'Sasaran Strategis', 'iku' => 'IKU', 'roadmap' => 'Roadmap Inisiatif'] as $key => $label)
        <button wire:click="$set('tab', '{{ $key }}')"
            class="flex-1 sm:flex-none px-4 py-2 text-sm font-medium rounded-lg transition-all duration-150 whitespace-nowrap"
            style="{{ $tab === $key ? 'background-color:#2451a8;color:#ffffff;box-shadow:0 1px 3px rgba(36,81,168,0.3)' : 'color:#64748b;background:transparent' }}">
            {{ $label }}
            @if($key === 'sasaran')
            <span class="ml-1.5 text-xs px-1.5 py-0.5 rounded-full {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-500' }}">{{ $sasaranStrategis->count() }}</span>
            @endif
        </button>
        @endforeach
    </div>

    {{-- ── Tab: Sasaran Strategis ─────────────────────────────────────── --}}
    @if($tab === 'sasaran')
    <div>
        <div class="flex justify-between items-center mb-3">
            <p class="text-sm text-slate-500">Sasaran strategis menggambarkan tujuan jangka menengah yang ingin dicapai.</p>
            @if($bisaKelola)
            <button wire:click="openSasaranCreate"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
                style="background-color:#f07820"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Sasaran
            </button>
            @endif
        </div>
        <div class="space-y-3">
            @forelse($sasaranStrategis as $ss)
            <div class="bg-white rounded-xl border border-slate-200 p-4" style="border-left: 3px solid #2451a8">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 flex-1 min-w-0">
                        <span class="flex-shrink-0 w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background-color:#2451a8">
                            {{ $ss->urutan }}
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-slate-800">{{ $ss->judul }}</p>
                            @if($ss->deskripsi)
                            <p class="text-sm text-slate-500 mt-0.5">{{ $ss->deskripsi }}</p>
                            @endif
                            @if($ss->picUnit)
                            <span class="inline-flex items-center mt-1.5 px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-500">
                                PIC: {{ $ss->picUnit->nama_unit }}
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        {{-- Mini stat chips --}}
                        <div class="hidden sm:flex items-center gap-1.5 mr-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                IKU: {{ $ss->ikus->count() }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                Roadmap: {{ $ss->roadmapInisiatifs->count() }}
                            </span>
                        </div>
                        @if($bisaKelola)
                        <button wire:click="openSasaranEdit({{ $ss->id }})"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="confirmDeleteSasaran({{ $ss->id }})"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-slate-200 py-10 text-center text-slate-400">
                <svg class="mx-auto mb-2 opacity-30" width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                Belum ada sasaran strategis. Tambahkan sasaran terlebih dahulu.
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- ── Tab: IKU ────────────────────────────────────────────────────── --}}
    @if($tab === 'iku')
    <div>
        <div class="flex justify-between items-center mb-3">
            <p class="text-sm text-slate-500">Indikator Kinerja Utama untuk mengukur pencapaian sasaran strategis.</p>
            @if($bisaKelola)
            <button wire:click="openIkuCreate()"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
                style="background-color:#f07820"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah IKU
            </button>
            @endif
        </div>
        @php $hasIku = false; @endphp
        @foreach($sasaranStrategis as $ss)
        @if($ss->ikus->isNotEmpty())
        @php $hasIku = true; @endphp
        <div class="mb-4">
            <h4 class="text-sm font-semibold text-slate-600 mb-2 flex items-center gap-2">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background-color:#2451a8">{{ $ss->urutan }}</span>
                {{ $ss->judul }}
            </h4>
            <div class="panel">
                <table class="spmi-table">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50">
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Nama IKU</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Target</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Baseline / Progress</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Satuan</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Frekuensi</th>
                            <th class="text-right px-4 py-2.5 font-medium text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="">
                        @foreach($ss->ikus as $iku)
                        @php
                        $targetVal  = (float) $iku->target;
                        $baselineVal = (float) ($iku->baseline ?? 0);
                        $pct = ($targetVal > 0) ? min(100, round(($baselineVal / $targetVal) * 100)) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5">
                                <p class="font-medium text-slate-800">{{ $iku->nama }}</p>
                                @if($iku->formula) <p class="text-xs text-slate-400">Formula: {{ $iku->formula }}</p> @endif
                            </td>
                            <td class="px-4 py-2.5 text-slate-600">{{ number_format((float)$iku->target, 0) }}</td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-600 text-sm tabular-nums">{{ $iku->baseline !== null ? number_format($baselineVal, 0) : '–' }}</span>
                                    @if($iku->baseline !== null && $targetVal > 0)
                                    <div class="flex-1 min-w-16 max-w-24 bg-slate-100 rounded-full h-1.5">
                                        <div class="h-1.5 rounded-full transition-all" style="width:{{ $pct }}%;background-color:#2451a8"></div>
                                    </div>
                                    <span class="text-xs text-slate-400 tabular-nums">{{ $pct }}%</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $iku->satuan ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-slate-600 capitalize">{{ $iku->frekuensi ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                @if($bisaKelola)
                                <button wire:click="openIkuEdit({{ $iku->id }})" class="p-1.5 rounded text-slate-400 hover:text-blue-600 hover:bg-blue-50">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button wire:click="confirmDeleteIku({{ $iku->id }})" class="p-1.5 rounded text-slate-400 hover:text-red-600 hover:bg-red-50">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
        @endforeach
        @if(!$hasIku)
        <div class="bg-white rounded-xl border border-slate-200 py-10 text-center text-slate-400">
            Belum ada IKU. Tambahkan sasaran strategis terlebih dahulu lalu tambah IKU.
        </div>
        @endif
    </div>
    @endif

    {{-- ── Tab: Roadmap ─────────────────────────────────────────────────── --}}
    @if($tab === 'roadmap')
    <div>
        <div class="flex justify-between items-center mb-3">
            <p class="text-sm text-slate-500">Inisiatif strategis beserta jadwal dan status pelaksanaan.</p>
            @if($bisaKelola)
            <button wire:click="openRoadmapCreate()"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
                style="background-color:#f07820"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Inisiatif
            </button>
            @endif
        </div>
        @php $hasRoadmap = false; @endphp
        @foreach($sasaranStrategis as $ss)
        @if($ss->roadmapInisiatifs->isNotEmpty())
        @php $hasRoadmap = true; @endphp
        <div class="mb-4">
            <h4 class="text-sm font-semibold text-slate-600 mb-2 flex items-center gap-2">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background-color:#2451a8">{{ $ss->urutan }}</span>
                {{ $ss->judul }}
            </h4>
            <div class="space-y-2">
                @foreach($ss->roadmapInisiatifs as $rm)
                @php
                $rmc = match($rm->status) {
                    'berjalan'   => 'background-color:#dbeafe;color:#1d4ed8;',
                    'selesai'    => 'background-color:#dcfce7;color:#15803d;',
                    'ditunda'    => 'background-color:#fef9c3;color:#a16207;',
                    'dibatalkan' => 'background-color:#fee2e2;color:#dc2626;',
                    default      => 'background-color:#f1f5f9;color:#64748b;',
                };
                $rmBorder = match($rm->status) {
                    'berjalan'     => '#2451a8',
                    'selesai'      => '#16a34a',
                    'ditunda'      => '#ca8a04',
                    'dibatalkan'   => '#dc2626',
                    default        => '#94a3b8',
                };
                $rml = ['belum_dimulai' => 'Belum Dimulai', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'ditunda' => 'Ditunda', 'dibatalkan' => 'Dibatalkan'];
                $progress = $rm->getProgressPersen();
                @endphp
                <div class="bg-white rounded-lg border border-slate-200 p-4" style="border-left: 3px solid {{ $rmBorder }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <p class="font-medium text-slate-800">{{ $rm->nama }}</p>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="{{ $rmc }}">{{ $rml[$rm->status] ?? $rm->status }}</span>
                            </div>
                            <p class="text-xs text-slate-400">{{ $rm->tanggal_mulai?->format('d M Y') }} – {{ $rm->tanggal_selesai?->format('d M Y') }}</p>
                            @if($rm->status === 'berjalan')
                            <div class="mt-2">
                                <div class="flex justify-between text-xs text-slate-400 mb-1">
                                    <span>Progress</span><span>{{ $progress }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5">
                                    <div class="h-1.5 rounded-full transition-all" style="width:{{ $progress }}%;background-color:#2451a8"></div>
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            @if($bisaKelola)
                            <button wire:click="openRoadmapEdit({{ $rm->id }})" class="p-1.5 rounded text-slate-400 hover:text-blue-600 hover:bg-blue-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="confirmDeleteRoadmap({{ $rm->id }})" class="p-1.5 rounded text-slate-400 hover:text-red-600 hover:bg-red-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
        @endforeach
        @if(!$hasRoadmap)
        <div class="bg-white rounded-xl border border-slate-200 py-10 text-center text-slate-400">
            Belum ada inisiatif roadmap.
        </div>
        @endif
    </div>
    @endif

    {{-- ── Sasaran Strategis Modal ─────────────────────────────────────── --}}
    <div x-data x-show="$wire.showSasaranModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showSasaranModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingSasaranId ? 'Edit' : 'Tambah' }} Sasaran Strategis</h3>
                <button @click="$wire.showSasaranModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveSasaran" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul <span class="text-red-500">*</span></label>
                    <input wire:model="judul" type="text" placeholder="Judul sasaran strategis"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('judul') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('judul') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi_ss" rows="3"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit PIC</label>
                        <select wire:model="pic_unit_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                            <option value="">-- Pilih Unit --</option>
                            @foreach($unitKerjas as $uk)
                            <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Urutan</label>
                        <input wire:model="urutan" type="number" min="1"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showSasaranModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8"
                        onmouseover="this.style.backgroundColor='#1d4492'" onmouseout="this.style.backgroundColor='#2451a8'"
                        wire:loading.attr="disabled" wire:target="saveSasaran">
                        <span wire:loading.remove wire:target="saveSasaran">Simpan</span>
                        <span wire:loading wire:target="saveSasaran">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Sasaran Delete Modal --}}
    <div x-data x-show="$wire.showSasaranDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showSasaranDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Sasaran Strategis?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingSasaranName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showSasaranDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="deleteSasaran" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>

    {{-- ── IKU Modal ──────────────────────────────────────────────────── --}}
    <div x-data x-show="$wire.showIkuModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showIkuModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingIkuId ? 'Edit' : 'Tambah' }} IKU</h3>
                <button @click="$wire.showIkuModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveIku" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Sasaran Strategis <span class="text-red-500">*</span></label>
                    <select wire:model="iku_sasaran_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('iku_sasaran_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        <option value="">-- Pilih Sasaran Strategis --</option>
                        @foreach($sasaranStrategis as $ss)
                        <option value="{{ $ss->id }}">{{ $ss->urutan }}. {{ Str::limit($ss->judul, 60) }}</option>
                        @endforeach
                    </select>
                    @error('iku_sasaran_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama IKU <span class="text-red-500">*</span></label>
                    <input wire:model="nama_iku" type="text" placeholder="Nama indikator kinerja"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama_iku') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama_iku') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Formula Perhitungan</label>
                    <input wire:model="formula" type="text" placeholder="cth. (realisasi / target) × 100"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Target <span class="text-red-500">*</span></label>
                        <input wire:model="target" type="number" step="0.01" min="0"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('target') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        @error('target') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Satuan</label>
                        <input wire:model="satuan" type="text" placeholder="%, orang..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Baseline</label>
                        <input wire:model="baseline" type="number" step="0.01"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Frekuensi Pengukuran</label>
                        <select wire:model="frekuensi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                            <option value="bulanan">Bulanan</option>
                            <option value="triwulan">Triwulan</option>
                            <option value="semesteran">Semesteran</option>
                            <option value="tahunan">Tahunan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Urutan</label>
                        <input wire:model="urutan_iku" type="number" min="1"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showIkuModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8"
                        onmouseover="this.style.backgroundColor='#1d4492'" onmouseout="this.style.backgroundColor='#2451a8'"
                        wire:loading.attr="disabled" wire:target="saveIku">
                        <span wire:loading.remove wire:target="saveIku">Simpan</span>
                        <span wire:loading wire:target="saveIku">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- IKU Delete Modal --}}
    <div x-data x-show="$wire.showIkuDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showIkuDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus IKU?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingIkuName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showIkuDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="deleteIku" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>

    {{-- ── Roadmap Modal ────────────────────────────────────────────────── --}}
    <div x-data x-show="$wire.showRoadmapModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showRoadmapModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingRoadmapId ? 'Edit' : 'Tambah' }} Inisiatif Roadmap</h3>
                <button @click="$wire.showRoadmapModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveRoadmap" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Sasaran Strategis <span class="text-red-500">*</span></label>
                    <select wire:model="roadmap_sasaran_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('roadmap_sasaran_id') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        <option value="">-- Pilih Sasaran Strategis --</option>
                        @foreach($sasaranStrategis as $ss)
                        <option value="{{ $ss->id }}">{{ $ss->urutan }}. {{ Str::limit($ss->judul, 60) }}</option>
                        @endforeach
                    </select>
                    @error('roadmap_sasaran_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Inisiatif <span class="text-red-500">*</span></label>
                    <input wire:model="nama_roadmap" type="text" placeholder="Nama inisiatif strategis"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama_roadmap') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama_roadmap') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi_roadmap" rows="2"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Mulai <span class="text-red-500">*</span></label>
                        <input wire:model="tanggal_mulai" type="date"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tanggal_mulai') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        @error('tanggal_mulai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Selesai <span class="text-red-500">*</span></label>
                        <input wire:model="tanggal_selesai" type="date"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tanggal_selesai') border-red-400 @enderror"
                            onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        @error('tanggal_selesai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                    <select wire:model="status_roadmap" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                        <option value="belum_dimulai">Belum Dimulai</option>
                        <option value="berjalan">Sedang Berjalan</option>
                        <option value="selesai">Selesai</option>
                        <option value="ditunda">Ditunda</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showRoadmapModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8"
                        onmouseover="this.style.backgroundColor='#1d4492'" onmouseout="this.style.backgroundColor='#2451a8'"
                        wire:loading.attr="disabled" wire:target="saveRoadmap">
                        <span wire:loading.remove wire:target="saveRoadmap">Simpan</span>
                        <span wire:loading wire:target="saveRoadmap">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Roadmap Delete Modal --}}
    <div x-data x-show="$wire.showRoadmapDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showRoadmapDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Inisiatif?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingRoadmapName }}</span>" akan dihapus permanen.</p>
            <div class="flex gap-3">
                <button @click="$wire.showRoadmapDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="deleteRoadmap" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
