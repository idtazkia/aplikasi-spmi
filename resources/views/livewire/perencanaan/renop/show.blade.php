<div>
    @section('title', $renop->nama)
    @section('breadcrumb')
        <a href="{{ route('perencanaan.renop.index') }}" class="text-slate-400 hover:text-slate-600">Renop</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($renop->nama, 40) }}</span>
    @endsection

    {{-- Flash --}}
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

    <div class="mb-4">
        <a href="{{ route('perencanaan.renop.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Renop
        </a>
    </div>

    {{-- Hero --}}
    @php
    $scShow = match($renop->status) {
        'aktif'   => 'background-color:rgba(219,234,254,0.25);color:#93c5fd;border-color:rgba(147,197,253,0.4)',
        'selesai' => 'background-color:rgba(220,252,231,0.2);color:#86efac;border-color:rgba(134,239,172,0.4)',
        default   => 'background-color:rgba(241,245,249,0.2);color:#cbd5e1;border-color:rgba(203,213,225,0.4)',
    };
    @endphp
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border capitalize" style="{{ $scShow }}">{{ ucfirst($renop->status) }}</span>
                    @if($renop->tahunAkademik)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/10 text-blue-100 border border-white/20">{{ $renop->tahunAkademik->nama }}</span>
                    @endif
                </div>
                <h2 class="text-xl font-bold leading-tight text-white">{{ $renop->nama }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                    @if($renop->renstra)
                    <span class="text-blue-200 text-sm flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 flex-shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        Renstra: {{ $renop->renstra->nama }}
                    </span>
                    @endif
                    @if($renop->unitKerja)
                    <span class="text-blue-200 text-sm flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 flex-shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        {{ $renop->unitKerja->nama_unit }}
                    </span>
                    @endif
                </div>
                @if($renop->deskripsi)
                <p class="text-blue-100 text-sm mt-2 opacity-80">{{ $renop->deskripsi }}</p>
                @endif
            </div>
            <div class="flex-shrink-0 text-center bg-white/10 rounded-xl px-6 py-3 border border-white/20">
                <p class="text-3xl font-extrabold leading-none">{{ $totalButir }}</p>
                <p class="text-blue-200 text-xs mt-1 font-medium">Butir Renop</p>
            </div>
        </div>
    </div>

    {{-- Header + sinkronisasi --}}
    <div class="flex justify-between items-start gap-3 mb-3 flex-wrap">
        <div style="display:flex;align-items:center;gap:8px">
            <div style="width:4px;height:18px;border-radius:2px;background:#7c3aed"></div>
            <div>
                <h3 class="font-semibold text-slate-800">Butir Renop <span class="text-slate-400 font-normal text-sm">(dari Sasaran Strategis Renstra)</span></h3>
                @php
                    $kegSemua = $grouped->flatten()->flatMap(fn($b) => (array) ($b->program_kerja ?? []));
                    $kegSelesai = $kegSemua->filter(fn($k) => (bool) ($k['selesai'] ?? false))->count();
                    $kegLabel = $kegSemua->count() > 0 ? "· {$kegSelesai}/{$kegSemua->count()} kegiatan selesai" : '';
                @endphp
                <p class="text-xs text-slate-500 mt-0.5">{{ $assignedCount }} sasaran strategis tanggung jawab unit · {{ $totalButir }} butir {{ $kegLabel }} @if($belumSinkron > 0)· <span class="text-amber-600 font-semibold">{{ $belumSinkron }} belum disinkronkan</span>@endif</p>
            </div>
        </div>
        @if($bisaKelola)
        <button wire:click="sinkronkanButirRenstra" wire:loading.attr="disabled" wire:target="sinkronkanButirRenstra"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium"
            style="background-color:#7c3aed" onmouseover="this.style.backgroundColor='#6d28d9'" onmouseout="this.style.backgroundColor='#7c3aed'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" wire:loading.remove wire:target="sinkronkanButirRenstra"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" wire:loading wire:target="sinkronkanButirRenstra"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
            Sinkronkan Butir
        </button>
        @endif
    </div>

    <div class="mb-4 flex items-start gap-2 p-3 rounded-lg text-xs" style="background:#F5F3FF;color:#5B21B6;border:1px solid #E4DBFA">
        <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>Butir diambil otomatis dari <span class="font-semibold">Sasaran Strategis Renstra</span> (Universitas + Fakultas induk) yang menunjuk unit ini sebagai PIC — mendukung pencapaian sasaran 5-tahunan lewat <span class="font-semibold">target tahunan</span> &amp; <span class="font-semibold">program kerja</span>. Standar Mutu tidak digenerate di sini — evaluasinya lewat Monev/AMI langsung.</span>
    </div>

    @php $butirNo = 0; @endphp
    @forelse($grouped as $renstraNama => $butirGroup)
    <div class="mb-5">
        <div class="flex items-center gap-2 mb-2">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h4 class="text-sm font-bold text-slate-700">{{ $renstraNama }}</h4>
            <span class="text-xs text-slate-400">· {{ $butirGroup->count() }} butir</span>
        </div>
        <div class="space-y-2.5">
            @foreach($butirGroup as $b)
            @php
                $butirNo++;
                $pk  = (array) ($b->program_kerja ?? []);
                $jmlKegiatan = count($pk);
                $relatedIds = $b->related_standar_indikator_ids ?? [];
                $relatedStandarIds = $b->related_standar_mutu_ids ?? [];
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #7c3aed">
                <div class="px-5 py-4">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-0.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold text-white whitespace-nowrap" style="background-color:#7c3aed">{{ sprintf('RO-%03d', $butirNo) }}</span>
                                @if($b->sasaranStrategis)
                                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Sasaran: {{ $b->sasaranStrategis->judul }}</p>
                                @endif
                            </div>
                            <p class="font-semibold text-slate-800">{{ $b->judul }}</p>
                            @if($b->deskripsi)
                            <p class="text-xs text-slate-500 mt-1">{{ $b->deskripsi }}</p>
                            @endif

                            {{-- Target tahunan --}}
                            <div class="flex flex-wrap items-center gap-2 mt-2">
                                @if($b->target_nilai !== null)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs" style="background:#F5F3FF;color:#5B21B6;border:1px solid #E4DBFA">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                    Target tahun ini: <strong>{{ rtrim(rtrim((string) $b->target_nilai, '0'), '.') }}{{ $b->satuan ? ' '.$b->satuan : '' }}</strong>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs bg-amber-50 text-amber-700 border border-amber-200">
                                    Target tahun ini belum diisi
                                </span>
                                @endif
                                @php $realisasi = $realisasiLatestMap->get($b->id); @endphp
                                @if($realisasi)
                                @php $pct = ($b->target_nilai && (float) $b->target_nilai > 0) ? round(((float) $realisasi->nilai_aktual / (float) $b->target_nilai) * 100, 1) : null; @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs" style="background:#ecfdf5;color:#047857;border:1px solid #bbf7d0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                    Realisasi terakhir: <strong>{{ rtrim(rtrim((string) $realisasi->nilai_aktual, '0'), '.') }}{{ $b->satuan ? ' '.$b->satuan : '' }}</strong>
                                    ({{ $realisasi->tanggal_realisasi?->translatedFormat('d M Y') }}{{ $pct !== null ? " · {$pct}%" : '' }})
                                </span>
                                @endif
                            </div>
                            @if($b->kriteria_pengukuran)
                            <p class="text-xs text-slate-500 mt-1.5"><span class="font-semibold text-slate-600">Kriteria pengukuran:</span> {{ $b->kriteria_pengukuran }}</p>
                            @endif

                            {{-- Indikator Standar terkait (referensi, opsional) --}}
                            @if(!empty($relatedIds))
                            <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Terkait indikator Standar:</span>
                                @foreach($relatedIds as $rid)
                                @php $ri = $indikatorMap->get($rid); @endphp
                                @if($ri)
                                <a href="{{ route('mutu.standar.show', $ri->standar_mutu_id) }}" target="_blank"
                                   class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 hover:bg-slate-200"
                                   title="{{ $ri->nama }}">
                                    {{ $ri->kode ?: $ri->nama }}
                                </a>
                                @endif
                                @endforeach
                            </div>
                            @endif

                            {{-- Standar Mutu terkait (referensi, dari crosswalk Renop-Standar Mutu) --}}
                            @if(!empty($relatedStandarIds))
                            <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Terkait Standar Mutu:</span>
                                @foreach($relatedStandarIds as $sid)
                                @php $sm = $standarMutuMap->get($sid); @endphp
                                @if($sm)
                                <a href="{{ route('mutu.standar.show', $sm->id) }}" target="_blank"
                                   class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-violet-50 text-violet-700 hover:bg-violet-100"
                                   title="{{ $sm->nama }}">
                                    {{ $sm->kode ?: $sm->nama }}
                                </a>
                                @endif
                                @endforeach
                            </div>
                            @endif

                            {{-- Program kerja --}}
                            <div class="mt-3 pt-3 border-t border-dashed border-slate-100">
                                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400 mb-1.5">Program Kerja / Rencana Pelaksanaan</p>
                                @if($jmlKegiatan > 0)
                                <ul class="space-y-1.5">
                                    @foreach($pk as $keg)
                                    @php $selesai = (bool) ($keg['selesai'] ?? false); @endphp
                                    <li class="flex items-start gap-2">
                                        @if($selesai)
                                        <svg class="w-3.5 h-3.5 flex-shrink-0 mt-0.5 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" title="Selesai"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                        @else
                                        <svg class="w-3.5 h-3.5 flex-shrink-0 mt-0.5 text-slate-300" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" title="Belum selesai"><circle cx="12" cy="12" r="8"/></svg>
                                        @endif
                                        <div class="min-w-0">
                                            <span class="text-sm font-medium {{ $selesai ? 'text-slate-400 line-through' : 'text-slate-700' }}">{{ $keg['nama'] ?? '' }}</span>
                                            @if($selesai)<span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide" style="background:#ecfdf5;color:#047857;">Selesai</span>@endif
                                            @if(!empty($keg['jadwal']))
                                            <span class="flex flex-wrap gap-1.5 mt-1">
                                                @foreach($keg['jadwal'] as $jd)
                                                @php
                                                    $tgl = $jd['tanggal'] ?? null;
                                                    // Jadwal manual via form (input type=date) selalu ISO & ter-parse Carbon;
                                                    // jadwal hasil impor (mis. Renop dari Excel) bisa berupa rentang teks
                                                    // bebas (mis. "Des 2026–Agu 2027") — tampilkan apa adanya, jangan error.
                                                    $tglDisplay = null;
                                                    if ($tgl) {
                                                        try { $tglDisplay = \Illuminate\Support\Carbon::parse($tgl)->translatedFormat('d M Y'); }
                                                        catch (\Throwable $e) { $tglDisplay = $tgl; }
                                                    }
                                                @endphp
                                                @if($tglDisplay)
                                                <span class="inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-full" style="background:#F1F5F9;color:#475569" title="{{ $jd['keterangan'] ?? '' }}">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                                    {{ $tglDisplay }}@if(!empty($jd['keterangan'])) · {{ $jd['keterangan'] }}@endif
                                                </span>
                                                @endif
                                                @endforeach
                                            </span>
                                            @endif
                                        </div>
                                    </li>
                                    @endforeach
                                </ul>
                                @else
                                <p class="text-xs text-slate-400 italic">Belum ada program kerja.</p>
                                @endif
                            </div>
                        </div>

                        @if($bisaKelola)
                        <div class="flex-shrink-0 flex flex-col gap-1.5">
                            <button wire:click="openTargetEdit({{ $b->id }})"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#F5F3FF;color:#5B21B6;border:1px solid #E4DBFA">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10"/></svg>
                                Target &amp; Indikator
                            </button>
                            <button wire:click="openProgramKerja({{ $b->id }})"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#f5f3ff;color:#7c3aed;border:1px solid #ddd6fe">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                {{ $jmlKegiatan > 0 ? 'Ubah' : 'Isi' }} Program Kerja
                            </button>
                            <button wire:click="openRealisasi({{ $b->id }})"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#ecfdf5;color:#047857;border:1px solid #bbf7d0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                Realisasi
                            </button>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @empty
    <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white text-center px-6">
        <svg class="mb-3 opacity-25 w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <p class="text-sm font-medium text-slate-500 mb-1">Belum ada butir Renop.</p>
        @if($assignedCount > 0)
        <p class="text-xs text-slate-400 mb-4">Ada <span class="font-semibold text-slate-600">{{ $assignedCount }}</span> sasaran strategis yang menjadi tanggung jawab unit ini. Klik "Sinkronkan Butir" untuk menariknya.</p>
        @else
        <p class="text-xs text-slate-400">Unit ini belum ditetapkan sebagai PIC sasaran strategis Renstra Universitas maupun Renstra Fakultas induknya.</p>
        @endif
    </div>
    @endforelse

    {{-- ═══════ Modal Target Tahunan & Indikator Terkait ═══════ --}}
    <div x-data x-show="$wire.showTargetModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showTargetModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <div>
                    <h3 class="font-semibold text-slate-800">Target Tahunan &amp; Indikator Terkait</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $targetButirName }}</p>
                </div>
                <button @click="$wire.showTargetModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveTarget" class="px-6 py-5 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Target tahun ini</label>
                        <input wire:model="target_nilai" type="number" step="0.01" placeholder="cth. 5"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('target_nilai') border-red-400 @enderror">
                        @error('target_nilai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Satuan</label>
                        <input wire:model="satuan" type="text" placeholder="cth. kegiatan, %, dokumen"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Kriteria pengukuran (opsional)</label>
                    <textarea wire:model="kriteria_pengukuran" rows="2" placeholder="Bagaimana target ini dianggap tercapai..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Indikator Standar Mutu terkait (opsional, referensi/konteks — bukan penilaian otomatis)</label>
                    @if($indikatorScopedPic)
                    <p class="text-[11px] text-slate-400 mb-1.5">Hanya menampilkan indikator yang PIC Pelaksanaan-nya unit ini.</p>
                    @endif
                    <input wire:model.live.debounce.300ms="indikatorSearch" type="text" placeholder="Cari kode/nama indikator atau nama standar…"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm mb-2">
                    <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
                        @forelse($indikatorOptions as $opt)
                        <label class="flex items-start gap-2 px-3 py-2 text-xs hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" wire:click="toggleRelatedIndikator({{ $opt->id }})"
                                @checked(in_array($opt->id, $related_ids)) class="mt-0.5 rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                            <span>
                                <span class="font-semibold text-slate-700">{{ $opt->kode }}</span>
                                <span class="text-slate-600"> — {{ $opt->nama }}</span>
                                <span class="block text-slate-400">{{ $opt->standarMutu?->nama }}</span>
                            </span>
                        </label>
                        @empty
                        <p class="text-xs text-slate-400 italic px-3 py-3">Tidak ada indikator cocok.</p>
                        @endforelse
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="$wire.showTargetModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#7c3aed"
                        wire:loading.attr="disabled" wire:target="saveTarget">
                        <span wire:loading.remove wire:target="saveTarget">Simpan</span>
                        <span wire:loading wire:target="saveTarget">Menyimpan…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══════ Modal Realisasi Sasaran Mutu ═══════ --}}
    <div x-data x-show="$wire.showRealisasiModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showRealisasiModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <div>
                    <h3 class="font-semibold text-slate-800">Realisasi Sasaran Mutu</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $realisasiButirName }}
                        @if($realisasiTargetNilai !== null) · target {{ rtrim(rtrim((string) $realisasiTargetNilai, '0'), '.') }}{{ $realisasiSatuan ? ' '.$realisasiSatuan : '' }}@endif
                    </p>
                </div>
                <button @click="$wire.showRealisasiModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveRealisasi" class="px-6 py-5 space-y-3 border-b border-slate-100">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Catat realisasi baru</p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal realisasi</label>
                        <input wire:model="realisasi_tanggal" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('realisasi_tanggal') border-red-400 @enderror">
                        @error('realisasi_tanggal') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nilai aktual</label>
                        <input wire:model="realisasi_nilai" type="number" step="0.01" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('realisasi_nilai') border-red-400 @enderror">
                        @error('realisasi_nilai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Keterangan (opsional)</label>
                    <input wire:model="realisasi_keterangan" type="text" placeholder="cth. sumber data, catatan verifikasi…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#047857"
                        wire:loading.attr="disabled" wire:target="saveRealisasi">
                        <span wire:loading.remove wire:target="saveRealisasi">Simpan Realisasi</span>
                        <span wire:loading wire:target="saveRealisasi">Menyimpan…</span>
                    </button>
                </div>
            </form>
            <div class="px-6 py-4">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-400 mb-2">Riwayat realisasi</p>
                @forelse($realisasiHistory as $r)
                <div class="flex items-center justify-between gap-2 py-2 border-b border-slate-50 last:border-0" wire:key="real-{{ $r->id }}">
                    <div class="min-w-0">
                        <span class="text-sm font-medium text-slate-700">{{ rtrim(rtrim((string) $r->nilai_aktual, '0'), '.') }}{{ $realisasiSatuan ? ' '.$realisasiSatuan : '' }}</span>
                        <span class="text-xs text-slate-400 ml-2">{{ $r->tanggal_realisasi?->translatedFormat('d M Y') }}</span>
                        @if($r->keterangan)<p class="text-xs text-slate-400">{{ $r->keterangan }}</p>@endif
                    </div>
                    <button wire:click="deleteRealisasi({{ $r->id }})" wire:confirm="Hapus realisasi ini?"
                        class="p-1 text-red-400 hover:bg-red-50 rounded flex-shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
                @empty
                <p class="text-xs text-slate-400 italic">Belum ada realisasi tercatat.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ═══════ Modal Program Kerja ═══════ --}}
    <div x-data x-show="$wire.showPkModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showPkModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <div>
                    <h3 class="font-semibold text-slate-800">Program Kerja</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $pkButirName }}</p>
                </div>
                <button @click="$wire.showPkModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveProgramKerja" class="px-6 py-5 space-y-3">
                <div class="flex items-center justify-between">
                    <p class="text-xs text-slate-500">Tiap kegiatan boleh dijadwalkan beberapa kali (estimasi tanggal pelaksanaan).</p>
                    <button type="button" wire:click="addKegiatan" class="text-xs font-semibold text-blue-600 hover:text-blue-800 whitespace-nowrap">+ Tambah Kegiatan</button>
                </div>

                @forelse($pk_items as $i => $keg)
                <div class="rounded-lg border border-slate-200 p-3" style="background:#f8fafc" wire:key="keg-{{ $i }}">
                    <div class="flex items-start gap-2">
                        <span class="mt-2 w-5 h-5 flex-shrink-0 grid place-items-center rounded text-[11px] font-bold" style="background:#EAF0F7;color:#1A3978;border:1px solid #d0e0f0">{{ $i + 1 }}</span>
                        <input wire:model="pk_items.{{ $i }}.nama" type="text" placeholder="Nama kegiatan / program kerja…"
                            class="flex-1 px-2.5 py-1.5 border border-slate-300 rounded-lg text-sm bg-white @error('pk_items.'.$i.'.nama') border-red-400 @enderror">
                        <label class="mt-2 flex items-center gap-1.5 flex-shrink-0 text-xs font-medium cursor-pointer select-none" style="color:{{ ($keg['selesai'] ?? false) ? '#047857' : '#94a3b8' }}" title="Tandai selesai">
                            <input type="checkbox" wire:click="toggleKegiatanSelesai({{ $i }})" @checked($keg['selesai'] ?? false) class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            Selesai
                        </label>
                        <button type="button" wire:click="removeKegiatan({{ $i }})" title="Hapus kegiatan" class="mt-1.5 p-1 text-red-500 hover:bg-red-100 rounded">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                    <div class="mt-2 ml-7 space-y-1.5">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Jadwal pelaksanaan (estimasi)</p>
                        @foreach(($keg['jadwal'] ?? []) as $j => $jd)
                        <div class="flex items-center gap-2" wire:key="keg-{{ $i }}-j-{{ $j }}">
                            <input wire:model="pk_items.{{ $i }}.jadwal.{{ $j }}.tanggal" type="date"
                                class="px-2.5 py-1.5 border border-slate-300 rounded-lg text-sm bg-white @error('pk_items.'.$i.'.jadwal.'.$j.'.tanggal') border-red-400 @enderror">
                            <input wire:model="pk_items.{{ $i }}.jadwal.{{ $j }}.keterangan" type="text" placeholder="Keterangan (opsional, mis. Termin 1)…"
                                class="flex-1 px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                            <button type="button" wire:click="removeJadwal({{ $i }}, {{ $j }})" class="p-1 text-red-400 hover:bg-red-50 rounded">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @endforeach
                        <button type="button" wire:click="addJadwal({{ $i }})" class="text-xs font-semibold text-blue-600 hover:text-blue-800">+ Tambah jadwal</button>
                    </div>
                </div>
                @empty
                <p class="text-xs text-slate-400 italic py-2">Belum ada kegiatan. Klik "+ Tambah Kegiatan".</p>
                @endforelse

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="$wire.showPkModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8"
                        wire:loading.attr="disabled" wire:target="saveProgramKerja">
                        <span wire:loading.remove wire:target="saveProgramKerja">Simpan</span>
                        <span wire:loading wire:target="saveProgramKerja">Menyimpan…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
