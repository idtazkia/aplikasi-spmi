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
        @foreach(['sasaran' => 'Sasaran Strategis', 'iku' => 'IKU/IKT', 'roadmap' => 'Roadmap Inisiatif'] as $key => $label)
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
                        <span class="flex-shrink-0 px-2.5 h-7 rounded-full flex items-center justify-center text-[11px] font-bold text-white whitespace-nowrap" style="background-color:#2451a8">
                            {{ sprintf('SS-%d', $ss->urutan) }}
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-slate-800">{{ $ss->judul }}</p>
                            @if($ss->deskripsi)
                            <p class="text-sm text-slate-500 mt-0.5">{{ $ss->deskripsi }}</p>
                            @endif

                            @php
                                $links = (array) ($ss->rip_arah_keys ?? []);
                                $parentLinks = (array) ($ss->parent_sasaran_ids ?? []);
                                $manualJust  = (array) ($ss->justifikasi ?? []);
                                if (!empty($links)) {
                                    $inheritJust = collect($links)->flatMap(fn($lk) => ($ripArahByKey[$lk]['justifikasi'] ?? []))->all();
                                } elseif (!empty($parentLinks)) {
                                    $inheritJust = collect($parentLinks)->flatMap(fn($pid) => ($parentSasaranMap[$pid]['justifikasi'] ?? []))->all();
                                } else {
                                    $inheritJust = [];
                                }
                                $menaut = !empty($links) || !empty($parentLinks);
                                $justShow = $menaut ? $inheritJust : $manualJust;
                                $picUnitsShow = $ss->picUnits->isNotEmpty() ? $ss->picUnits : ($ss->picUnit ? collect([$ss->picUnit]) : collect());
                            @endphp

                            {{-- Arah Strategis RIP tertaut (Renstra Universitas) --}}
                            @if(!empty($links))
                            <div class="mt-2 flex flex-wrap gap-1.5 items-center">
                                <span style="font-size:9px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#9AA7B8">Arah RIP:</span>
                                @foreach($links as $lk)
                                    @php $arah = $ripArahByKey[$lk] ?? null; @endphp
                                    @if($arah)
                                    <span title="{{ $arah['fase_nama'] ?? '' }} ({{ $arah['tahun_awal'] ?? '' }}–{{ $arah['tahun_akhir'] ?? '' }})"
                                        style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;color:#1A4F8A;background:#EEF4FB;border:1px solid #D6E4F5;border-radius:999px;padding:3px 9px;max-width:100%">
                                        <svg width="10" height="10" style="flex-shrink:0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ \Illuminate\Support\Str::limit($arah['arah'], 46) }}</span>
                                    </span>
                                    @endif
                                @endforeach
                            </div>
                            @endif

                            {{-- Sasaran Strategis Renstra Universitas tertaut (Renstra Fakultas) --}}
                            @if(!empty($parentLinks))
                            <div class="mt-2 flex flex-wrap gap-1.5 items-center">
                                <span style="font-size:9px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#9AA7B8">Sasaran Induk:</span>
                                @foreach($parentLinks as $pid)
                                    @php $ps = $parentSasaranMap[$pid] ?? null; @endphp
                                    @if($ps)
                                    <span title="Butir Sasaran Strategis Renstra Universitas"
                                        style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;color:#7A3E00;background:#FDF2E6;border:1px solid #F5D9B8;border-radius:999px;padding:3px 9px;max-width:100%">
                                        <svg width="10" height="10" style="flex-shrink:0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M3 12h18M3 17h18"/></svg>
                                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ \Illuminate\Support\Str::limit($ps['judul'], 46) }}</span>
                                    </span>
                                    @endif
                                @endforeach
                            </div>
                            @endif

                            {{-- Justifikasi: warisan (arah RIP / sasaran induk) bila tertaut, atau manual bila tidak --}}
                            @if(!empty($justShow))
                            <div class="mt-1.5 flex flex-wrap gap-1.5 items-center">
                                <span style="font-size:9px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#9AA7B8">Justifikasi:</span>
                                @foreach($justShow as $ju)
                                    @php
                                        $jtipe = is_array($ju) ? (($ju['tipe'] ?? '') ?: (!empty($ju['instrument_criteria_id']) ? 'lam' : 'referensi')) : 'referensi';
                                        $cat = is_array($ju) ? trim((string)($ju['catatan'] ?? '')) : '';
                                        $rid = ($jtipe==='referensi') ? (is_array($ju) ? ($ju['referensi_id'] ?? null) : $ju) : null;
                                        $ref = $rid ? ($referensiMap[$rid] ?? null) : null;
                                        $lamInd = ($jtipe==='lam' && is_array($ju)) ? ($lamIndikatorAll[$ju['instrument_indicator_id'] ?? 0] ?? null) : null;
                                        $lamUnit = ($jtipe==='lam' && is_array($ju)) ? $unitKerjas->firstWhere('id', (int)($ju['unit_kerja_id'] ?? 0)) : null;
                                    @endphp
                                    @if($jtipe==='lam' && $lamInd)
                                    <span title="Matriks LAM {{ $lamInd->criteria?->instrument?->nama }} · {{ $lamUnit?->nama_unit }} · {{ $lamInd->kode }} {{ $lamInd->nama }}{{ $cat ? ' — '.$cat : '' }}"
                                        style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;color:#7A3E00;background:#FDF2E6;border:1px solid #F5D9B8;border-radius:999px;padding:3px 9px;max-width:100%">
                                        <svg width="10" height="10" style="flex-shrink:0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">LAM {{ $lamInd->kode }}: {{ \Illuminate\Support\Str::limit($lamInd->nama, 26) }}@if($lamUnit) · {{ \Illuminate\Support\Str::limit($lamUnit->nama_unit, 14) }}@endif</span>
                                    </span>
                                    @elseif($ref)
                                    <a href="{{ $ref->hrefTujuan() ?: '#' }}" @if($ref->hrefTujuan()) target="_blank" rel="noopener" @endif
                                        title="{{ $ref->jenisLabel() }}{{ $cat ? ' — '.$cat : '' }}"
                                        style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;color:#0B6E63;background:#E5F5F2;border:1px solid #C4E9E3;border-radius:999px;padding:3px 9px;max-width:100%">
                                        <svg width="10" height="10" style="flex-shrink:0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ \Illuminate\Support\Str::limit($ref->judul, 40) }}</span>
                                    </a>
                                    @endif
                                @endforeach
                                @if(!empty($links))<span style="font-size:10px;color:#9AA7B8">· warisan RIP</span>
                                @elseif(!empty($parentLinks))<span style="font-size:10px;color:#9AA7B8">· warisan Renstra Universitas</span>@endif
                            </div>
                            @endif

                            {{-- PIC (boleh lebih dari satu) --}}
                            @if($picUnitsShow->isNotEmpty())
                            <div class="mt-1.5 flex flex-wrap gap-1.5 items-center">
                                <span style="font-size:9px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#9AA7B8">PIC:</span>
                                @foreach($picUnitsShow as $pic)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-500">{{ $pic->nama_unit }}</span>
                                @endforeach
                            </div>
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
            <p class="text-sm text-slate-500">Indikator Kinerja Utama (IKU) &amp; Tambahan (IKT) untuk mengukur pencapaian sasaran strategis.</p>
            @if($bisaKelola)
            <button wire:click="openIkuCreate()"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
                style="background-color:#f07820"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah IKU/IKT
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
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Kode</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Nama IKU</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Baseline</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Target</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Realisasi &amp; Capaian</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">Satuan</th>
                            <th class="text-left px-4 py-2.5 font-medium text-slate-500">PIC</th>
                            <th class="text-right px-4 py-2.5 font-medium text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="">
                        @foreach($ss->ikus as $iku)
                        @php
                        $targetVal  = (float) $iku->target;
                        $baselineVal = (float) ($iku->baseline ?? 0);
                        // Realisasi terakhir dari data nyata (bukan baseline) — dari collection yang sudah di-load.
                        $rt = $iku->realizations->sortByDesc(fn($r) => [$r->tahun_akademik_id, $r->id])->first();
                        $capaian = ($rt && $targetVal > 0) ? round(((float) $rt->nilai_aktual / $targetVal) * 100, 1) : null;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 text-slate-500 tabular-nums whitespace-nowrap">{{ sprintf('SS-%d.%d', $ss->urutan, $iku->urutan) }}</td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-slate-800">{{ $iku->nama }}</p>
                                    <span class="text-xs px-2 py-0.5 rounded-md font-bold flex-shrink-0" style="background:{{ $iku->klasifikasi === 'ikt' ? '#fef3c7' : '#dbeafe' }};color:{{ $iku->klasifikasi === 'ikt' ? '#b45309' : '#1d4ed8' }}" title="{{ $iku->klasifikasi === 'ikt' ? 'Indikator Kinerja Tambahan' : 'Indikator Kinerja Utama' }}">{{ $iku->klasifikasiLabel() }}</span>
                                </div>
                                @if($iku->formula) <p class="text-xs text-slate-400">Formula: {{ $iku->formula }}</p> @endif
                            </td>
                            <td class="px-4 py-2.5 text-slate-500 tabular-nums">{{ $iku->baseline !== null ? number_format($baselineVal, 0) : '–' }}</td>
                            <td class="px-4 py-2.5 text-slate-600 tabular-nums">{{ number_format((float)$iku->target, 0) }}</td>
                            <td class="px-4 py-2.5">
                                @if($rt)
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-800 text-sm font-semibold tabular-nums">{{ number_format((float)$rt->nilai_aktual, 0) }}</span>
                                    @if($capaian !== null)
                                    <div class="flex-1 min-w-16 max-w-24 bg-slate-100 rounded-full h-1.5">
                                        <div class="h-1.5 rounded-full transition-all" style="width:{{ min(100, $capaian) }}%;background-color:{{ $capaian >= 100 ? '#16a34a' : '#2451a8' }}"></div>
                                    </div>
                                    <span class="text-xs tabular-nums {{ $capaian >= 100 ? 'text-green-600 font-semibold' : 'text-slate-400' }}">{{ rtrim(rtrim(number_format($capaian, 1), '0'), '.') }}%</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $rt->tahunAkademik?->nama }}@if($rt->periode) · {{ $rt->periode }}@endif</p>
                                @else
                                <span class="text-xs text-slate-400 italic">Belum ada realisasi</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $iku->satuan ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-slate-600">
                                @if($iku->picUnits->isNotEmpty())
                                <span class="text-xs">{{ $iku->picUnits->pluck('nama_unit')->implode(', ') }}</span>
                                @else
                                <span class="text-xs text-slate-300">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                @if($bisaKelola)
                                <button wire:click="openRealisasi({{ $iku->id }})" class="p-1.5 rounded text-slate-400 hover:text-green-600 hover:bg-green-50" title="Catat realisasi capaian">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                </button>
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
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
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
                {{-- PIC (boleh lebih dari satu unit) --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit PIC <span class="text-slate-400 font-normal">(boleh &gt;1)</span></label>
                    <div class="max-h-40 overflow-y-auto rounded-lg border border-slate-200 divide-y divide-slate-50">
                        @foreach($unitKerjas as $uk)
                        <label class="flex items-center gap-2 px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-50 cursor-pointer" wire:key="pic-{{ $uk->id }}">
                            <input type="checkbox" value="{{ $uk->id }}" wire:model.live="pic_unit_ids" style="accent-color:#2451a8">
                            <span>{{ $uk->nama_unit }}</span>
                        </label>
                        @endforeach
                    </div>
                    @php $picNames = $unitKerjas->whereIn('id', collect($pic_unit_ids)->map(fn($i)=>(int)$i)->all())->pluck('nama_unit'); @endphp
                    @if($picNames->isNotEmpty())<p class="mt-1 text-xs text-slate-500">Dipilih: {{ $picNames->implode(', ') }}</p>@endif
                </div>

                <div class="w-32">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Urutan</label>
                    <input wire:model="urutan" type="number" min="1"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                        onfocus="this.style.borderColor='#2451a8'" onblur="this.style.borderColor=''">
                </div>

                @if($isFakultas)
                {{-- RENSTRA FAKULTAS: Tautkan ke butir Sasaran Strategis Renstra Universitas (opsional, >1) --}}
                <div class="rounded-lg border border-slate-200 p-3" style="background:#fdf9f3">
                    <div class="mb-1">
                        <label class="text-sm font-semibold text-slate-700">Tautkan ke Sasaran Strategis Renstra Universitas <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <p class="text-xs text-slate-400">Bila ditaut, justifikasi otomatis mengikuti sasaran induk terpilih (tak perlu diisi manual).</p>
                    </div>
                    @if($parentSasaranOptions->isEmpty())
                    <p class="text-[11px] text-amber-600">Renstra Universitas induk belum punya butir Sasaran Strategis.</p>
                    @else
                    <div class="max-h-44 overflow-y-auto rounded-lg border border-slate-200 bg-white divide-y divide-slate-50">
                        @foreach($parentSasaranOptions as $opt)
                        <label class="flex items-start gap-2 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 cursor-pointer" wire:key="psas-{{ $opt['id'] }}">
                            <input type="checkbox" value="{{ $opt['id'] }}" wire:model.live="link_parent_sasaran_ids" class="mt-0.5" style="accent-color:#B45309">
                            <span class="flex-1 min-w-0">
                                <span class="block leading-snug">{{ $opt['urutan'] }}. {{ $opt['judul'] }}</span>
                            </span>
                        </label>
                        @endforeach
                    </div>
                    @endif
                </div>
                @php $menautForm = !empty($link_parent_sasaran_ids); @endphp
                @else
                {{-- RENSTRA UNIVERSITAS: Tautkan ke Arah Strategis RIP (opsional, boleh >1) --}}
                <div class="rounded-lg border border-slate-200 p-3" style="background:#f8fafc">
                    <div class="flex items-start justify-between gap-2 mb-1">
                        <div>
                            <label class="text-sm font-semibold text-slate-700">Tautkan ke Arah Strategis RIP <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <p class="text-xs text-slate-400">Bila ditaut, justifikasi otomatis mengikuti arah RIP terpilih (tak perlu diisi manual).</p>
                        </div>
                    </div>
                    @if($ripArahOptions->isEmpty())
                    <p class="text-[11px] text-amber-600">Tidak ada Arah Strategis RIP pada fase yang cocok dengan periode Renstra ini ({{ $renstra->tahun_awal }}–{{ $renstra->tahun_akhir }}).</p>
                    @else
                    <div class="max-h-44 overflow-y-auto rounded-lg border border-slate-200 bg-white divide-y divide-slate-50">
                        @foreach($ripArahOptions as $opt)
                        <label class="flex items-start gap-2 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 cursor-pointer" wire:key="arah-{{ $opt['key'] }}">
                            <input type="checkbox" value="{{ $opt['key'] }}" wire:model.live="link_arah_keys" class="mt-0.5" style="accent-color:#1A4F8A">
                            <span class="flex-1 min-w-0">
                                <span class="block leading-snug">{{ $opt['arah'] }}</span>
                                <span class="text-[10px] text-slate-400">{{ $opt['fase_nama'] }} · {{ $opt['tahun_awal'] }}–{{ $opt['tahun_akhir'] }}</span>
                            </span>
                        </label>
                        @endforeach
                    </div>
                    @endif
                </div>
                @php $menautForm = !empty($link_arah_keys); @endphp
                @endif

                {{-- Justifikasi manual — HANYA bila tidak menaut --}}
                @if(! $menautForm)
                <div class="rounded-lg border border-slate-200 p-3">
                    <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                        <div>
                            <label class="text-sm font-semibold text-slate-700">Justifikasi <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <p class="text-xs text-slate-400">Boleh dari Master Referensi atau Matriks Penilaian LAM — boleh lebih dari satu, tiap justifikasi bisa diberi catatan.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="addJustifikasiRef" @disabled($referensiOptions->isEmpty()) class="text-xs font-semibold text-blue-600 hover:text-blue-800 disabled:text-slate-300 whitespace-nowrap">+ Referensi</button>
                            <button type="button" wire:click="addJustifikasiLam" @disabled($lamProdiOptions->isEmpty()) class="text-xs font-semibold text-teal-700 hover:text-teal-900 disabled:text-slate-300 whitespace-nowrap">+ LAM</button>
                        </div>
                    </div>
                    @if($lamProdiOptions->isEmpty())
                    <p class="text-[11px] text-slate-400 mb-1.5">Justifikasi LAM aktif bila ada <span class="font-medium">prodi</span> yang dicentang di <span class="font-medium">Unit PIC</span> di atas & prodi itu punya instrumen akreditasi aktif.</p>
                    @endif

                    @forelse($ss_justifikasi as $k => $ju)
                        @php $tipe = ($ju['tipe'] ?? '') ?: (!empty($ju['instrument_criteria_id']) ? 'lam' : 'referensi'); @endphp
                        @if($tipe === 'lam')
                        {{-- Justifikasi LAM: prodi + kriteria matriks --}}
                        <div class="rounded-lg border border-teal-100 p-2 mb-1.5" style="background:#F0FBF9" wire:key="ssjust-{{ $k }}">
                            <div class="flex items-start gap-2">
                                <span class="mt-1.5 text-[9px] font-extrabold px-1.5 py-0.5 rounded" style="background:#CCEEE9;color:#0B6E63">LAM</span>
                                <div class="flex-1 space-y-1 min-w-0">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1">
                                        <select wire:model.live="ss_justifikasi.{{ $k }}.unit_kerja_id" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-sm bg-white">
                                            <option value="">— pilih prodi —</option>
                                            @foreach($lamProdiOptions as $po)
                                            <option value="{{ $po['unit_id'] }}">{{ $po['nama'] }}</option>
                                            @endforeach
                                        </select>
                                        @php $groups = $lamIndikatorMap[(int)($ju['unit_kerja_id'] ?? 0)] ?? []; @endphp
                                        <select wire:model="ss_justifikasi.{{ $k }}.instrument_indicator_id" @disabled(empty($groups)) class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-sm bg-white disabled:bg-slate-100">
                                            <option value="">— pilih indikator matriks —</option>
                                            @foreach($groups as $g)
                                            <optgroup label="{{ $g['kriteria'] }}">
                                                @foreach($g['indikator'] as $io)
                                                <option value="{{ $io['id'] }}">{{ $io['label'] }}</option>
                                                @endforeach
                                            </optgroup>
                                            @endforeach
                                        </select>
                                    </div>
                                    <input wire:model="ss_justifikasi.{{ $k }}.catatan" type="text" placeholder="Catatan (opsional)…" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                                </div>
                                <button type="button" wire:click="removeJustifikasiSs({{ $k }})" class="mt-1.5 p-1 text-red-400 hover:bg-red-50 rounded">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>
                        @else
                        {{-- Justifikasi Referensi --}}
                        <div class="flex items-start gap-2 mb-1.5" wire:key="ssjust-{{ $k }}">
                            <span class="mt-1.5 text-[9px] font-extrabold px-1.5 py-0.5 rounded" style="background:#DBEAFE;color:#1D4ED8">REF</span>
                            <div class="flex-1 space-y-1 min-w-0">
                                <select wire:model="ss_justifikasi.{{ $k }}.referensi_id" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-sm bg-white">
                                    <option value="">— pilih referensi —</option>
                                    @foreach($referensiOptions as $ro)
                                    <option value="{{ $ro->id }}">{{ $ro->judul }}</option>
                                    @endforeach
                                </select>
                                <input wire:model="ss_justifikasi.{{ $k }}.catatan" type="text" placeholder="Catatan (opsional)…" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                            </div>
                            <button type="button" wire:click="removeJustifikasiSs({{ $k }})" class="mt-1.5 p-1 text-red-400 hover:bg-red-50 rounded">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @endif
                    @empty
                    <p class="text-[11px] text-slate-400 italic">Belum ada justifikasi. Klik "+ Referensi" atau "+ LAM".</p>
                    @endforelse
                </div>
                @else
                <div class="rounded-lg border border-blue-100 bg-blue-50/60 p-3 text-xs text-blue-700">
                    Justifikasi butir ini <span class="font-semibold">mengikuti {{ $isFakultas ? 'Sasaran Strategis Renstra Universitas' : 'Arah Strategis RIP' }}</span> yang ditaut (read-only). Lepaskan semua tautan bila ingin mengisi justifikasi sendiri.
                </div>
                @endif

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
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Klasifikasi <span class="text-red-500">*</span></label>
                    <select wire:model="iku_klasifikasi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('iku_klasifikasi') border-red-400 @enderror">
                        <option value="iku">IKU — Indikator Kinerja Utama (tertaut butir akreditasi)</option>
                        <option value="ikt">IKT — Indikator Kinerja Tambahan (ambisi strategis institusi)</option>
                    </select>
                    @error('iku_klasifikasi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama IKU <span class="text-red-500">*</span></label>
                    <input wire:model="nama_iku" type="text" placeholder="Nama indikator kinerja"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama_iku') border-red-400 @enderror"
                        onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                        onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @error('nama_iku') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                {{-- PIC (boleh lebih dari satu unit) --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit PIC <span class="text-slate-400 font-normal">(boleh &gt;1)</span></label>
                    <div class="max-h-40 overflow-y-auto rounded-lg border border-slate-200 divide-y divide-slate-50">
                        @foreach($unitKerjas as $uk)
                        <label class="flex items-center gap-2 px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-50 cursor-pointer" wire:key="iku-pic-{{ $uk->id }}">
                            <input type="checkbox" value="{{ $uk->id }}" wire:model.live="pic_unit_ids_iku" style="accent-color:#2451a8">
                            <span>{{ $uk->nama_unit }}</span>
                        </label>
                        @endforeach
                    </div>
                    @php $ikuPicNames = $unitKerjas->whereIn('id', collect($pic_unit_ids_iku)->map(fn($i)=>(int)$i)->all())->pluck('nama_unit'); @endphp
                    @if($ikuPicNames->isNotEmpty())<p class="mt-1 text-xs text-slate-500">Dipilih: {{ $ikuPicNames->implode(', ') }}</p>@endif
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

    {{-- ── Realisasi IKU Modal ──────────────────────────────────────────── --}}
    <div x-data x-show="$wire.showRealisasiModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showRealisasiModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[92vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <div>
                    <h3 class="font-semibold text-slate-800">Realisasi Capaian IKU</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $realisasiIkuNama }}</p>
                </div>
                <button @click="$wire.showRealisasiModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveRealisasi" class="px-6 py-4 space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tahun Akademik <span class="text-red-500">*</span></label>
                        <select wire:model="realisasi_tahun_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white @error('realisasi_tahun_id') border-red-400 @enderror">
                            <option value="">— pilih —</option>
                            @foreach($tahunList as $ta)<option value="{{ $ta->id }}">{{ $ta->nama }}</option>@endforeach
                        </select>
                        @error('realisasi_tahun_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Periode <span class="text-slate-400">(opsional)</span></label>
                        <input wire:model="realisasi_periode" type="text" placeholder="cth. Semester Ganjil / Q1" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nilai Realisasi <span class="text-red-500">*</span></label>
                        <input wire:model="realisasi_nilai" type="number" step="any" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('realisasi_nilai') border-red-400 @enderror">
                        @error('realisasi_nilai')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-end">
                        <p class="text-xs text-slate-400">Capaian dihitung otomatis: nilai ÷ target × 100%.</p>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Keterangan <span class="text-slate-400">(opsional)</span></label>
                    <textarea wire:model="realisasi_keterangan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveRealisasi" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-white text-sm font-semibold disabled:opacity-60" style="background:#16a34a">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span wire:loading.remove wire:target="saveRealisasi">Catat Realisasi</span>
                        <span wire:loading wire:target="saveRealisasi">Menyimpan…</span>
                    </button>
                </div>
            </form>
            <div class="px-6 pb-5">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Riwayat Realisasi</p>
                @forelse($realisasiList as $r)
                <div class="flex items-center justify-between gap-3 py-2 border-b border-slate-100 last:border-0">
                    <div class="min-w-0">
                        <p class="text-sm text-slate-700"><strong class="tabular-nums">{{ number_format((float)$r->nilai_aktual, 0) }}</strong> <span class="text-slate-400">·</span> {{ $r->tahunAkademik?->nama }}@if($r->periode) · {{ $r->periode }}@endif</p>
                        @if($r->keterangan)<p class="text-xs text-slate-400 truncate">{{ $r->keterangan }}</p>@endif
                    </div>
                    @if($bisaKelola)
                    <button wire:click="deleteRealisasi({{ $r->id }})" class="p-1.5 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 shrink-0" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @endif
                </div>
                @empty
                <p class="text-sm text-slate-400 py-3 text-center">Belum ada realisasi tercatat.</p>
                @endforelse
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
