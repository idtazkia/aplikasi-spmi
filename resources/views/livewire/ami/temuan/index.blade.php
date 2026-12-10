<div>
    @section('title', 'Temuan AMI')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Temuan & RTL</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Penjaminan Mutu · Audit Mutu Internal
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Temuan <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Audit</span> &amp; Tindak Lanjut
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">KTS Major · KTS Minor · Observasi · AOC · OFI — beserta CAR/RTL &amp; verifikasi</p>
        </div>
        <div class="flex items-center gap-2">
            @can('laporan.export')
            @if($periode)
            <div class="flex items-center gap-1 pr-2 mr-1 border-r border-slate-200" title="Unduh laporan Temuan & RTL{{ $filterUnit ? ' (unit terfilter)' : ' (semua unit)' }}">
                <a href="{{ route('reports.ami.pdf', ['periode' => $periode, 'unit' => $filterUnit ?: null]) }}"
                    class="text-xs font-semibold px-2.5 py-1.5 rounded" style="background:#dc2626;color:white;">PDF</a>
                <a href="{{ route('reports.ami.excel', ['periode' => $periode, 'unit' => $filterUnit ?: null]) }}"
                    class="text-xs font-semibold px-2.5 py-1.5 rounded" style="background:#16a34a;color:white;">XLSX</a>
                <a href="{{ route('reports.ami.form.monitoring-rtl', ['periode' => $periode, 'unit' => $filterUnit ?: null]) }}" target="_blank"
                    class="text-xs font-semibold px-2.5 py-1.5 rounded border border-slate-300 text-slate-600" title="Formulir resmi FM-AMI/06">FM-AMI/06</a>
                <a href="{{ route('reports.ami.form.monitoring-rtl-taz', ['periode' => $periode, 'unit' => $filterUnit ?: null]) }}" target="_blank"
                    class="text-xs font-semibold px-2.5 py-1.5 rounded border border-slate-300 text-slate-600" title="Formulir resmi TAZ.AMI/FM.02">TAZ.AMI/FM.02</a>
            </div>
            @endif
            @endcan
            @if(auth()->user()->canCreateTemuan())
            <a href="{{ route('ami.temuan.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-white text-sm font-semibold whitespace-nowrap"
                style="background-color:#1A4F8A;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Temuan
            </a>
            @endif
        </div>
    </div>

    {{-- Stats --}}
    @php
        $statCards = [
            ['Total Temuan', $stats['total'],     'siklus berjalan',       '#1A4F8A'],
            ['KTS Major',    $stats['kts_major'], 'wajib ditindaklanjuti', '#C0392B'],
            ['KTS Minor',    $stats['kts_minor'], 'perbaikan terjadwal',   '#B07A0C'],
            ['Open',         $stats['open'],      'belum selesai',         '#F47920'],
            ['Closed',       $stats['closed'],    'terverifikasi',         '#2B8759'],
        ];
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5 mb-5">
        @foreach($statCards as $c)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $c[3] }};"></span>
            <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $c[0] }}</div>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $c[1] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#8594A6;">{{ $c[2] }}</div>
        </div>
        @endforeach
        <button type="button" wire:click="$set('filterStatus', 'menunggu_verifikasi')"
            class="text-left rounded-xl p-4 relative overflow-hidden transition-transform hover:-translate-y-0.5"
            style="border:1px solid {{ $stats['perlu_verifikasi'] > 0 ? '#f5b878' : '#E4E2DB' }};background:{{ $stats['perlu_verifikasi'] > 0 ? '#fff7ed' : '#fff' }}">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:#f07820;"></span>
            @if($stats['perlu_verifikasi'] > 0)
            <span class="absolute top-2.5 right-2.5 w-2 h-2 rounded-full animate-pulse" style="background:#f07820"></span>
            @endif
            <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#c2410c;">Perlu Verifikasi Saya</div>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#c2410c;letter-spacing:-.02em;">{{ $stats['perlu_verifikasi'] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#c2410c;">RTL menunggu keputusan Anda</div>
        </button>
    </div>

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-44">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Periode</label>
                <select wire:model.live="periode" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    <option value="">Semua Periode</option>
                    @foreach($periodes as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-44">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Cari</label>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Kode/deskripsi temuan..."
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Kategori</label>
                <select wire:model.live="filterKategori" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                    <option value="">Semua</option>
                    <option value="kts_major">KTS Major</option>
                    <option value="kts_minor">KTS Minor</option>
                    <option value="observasi">Observasi</option>
                    <option value="aoc">AOC</option>
                    <option value="ofi">OFI</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Status RTL</label>
                <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                    <option value="">Semua</option>
                    <option value="menunggu_verifikasi">⏳ Menunggu Verifikasi Saya</option>
                    <option value="open">Open</option>
                    <option value="in_progress">Sedang Berjalan</option>
                    <option value="closed">Closed</option>
                    <option value="overdue">Overdue</option>
                </select>
            </div>
            @if($unitKerjas->count() > 1)
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Unit</label>
                <select wire:model.live="filterUnit" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                    <option value="">Semua Unit</option>
                    @foreach($unitKerjas as $uk) <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option> @endforeach
                </select>
            </div>
            @endif
        </div>
    </div>

    {{-- List --}}
    <div class="space-y-4">
        @forelse($temuans as $t)
        @php
            $col = $t->kategoriColor();
            $canVerifyThisTemuan = $t->jadwal && auth()->user()->canVerifyRtl($t->jadwal);
            $temuanNeedsVerify = $canVerifyThisTemuan && $t->carRtls->contains(fn ($r) => (bool) $r->tanggal_realisasi && $r->verifikasi_status === 'belum_diverifikasi');
        @endphp
        <div wire:key="temuan-{{ $t->id }}" x-data="{ open: false }" class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $col[0] }}">
            {{-- Header (selalu terlihat, klik untuk buka/tutup) --}}
            <div class="px-5 py-4 border-b border-slate-100" style="background:#fafafa">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
                    <div class="flex-1 min-w-0 cursor-pointer" @click="open = !open">
                        <div class="flex items-center gap-2 flex-wrap mb-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono font-bold" style="background:#fff;color:#0E1F33;border:1px solid #e2e8f0">{{ $t->nomorPtk() }}</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $t->kategoriLabel() }}</span>
                            @if($t->ami_checklist_id)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe" title="Temuan berasal dari penilaian checklist audit">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                dari Checklist
                            </span>
                            @endif
                            @php
                                $sLabel = ['open' => ['Open', '#94a3b8'], 'in_progress' => ['Sedang Berjalan', '#2451a8'], 'closed' => ['Closed', '#16a34a'], 'overdue' => ['Overdue', '#dc2626']];
                                $s = $sLabel[$t->status_tindak_lanjut] ?? ['?', '#94a3b8'];
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $s[1] }}15;color:{{ $s[1] }};border:1px solid {{ $s[1] }}30">RTL: {{ $s[0] }}</span>
                            @if($temuanNeedsVerify)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold" style="background:#fff7ed;color:#c2410c;border:1px solid #fbd0a4">
                                <span class="relative flex h-1.5 w-1.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-60" style="background:#f07820"></span>
                                    <span class="relative inline-flex rounded-full h-1.5 w-1.5" style="background:#f07820"></span>
                                </span>
                                Perlu Verifikasi Saya
                            </span>
                            @endif
                            @if($t->isOverdueClosing())
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold" style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca" title="Lewat batas waktu closing {{ $t->deadline_closing->translatedFormat('d M Y') }}">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Terlambat {{ abs($t->sisaHariClosing()) }} hari
                            </span>
                            @elseif($t->deadline_closing && $t->status_tindak_lanjut !== 'closed')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa" title="Batas closing {{ $t->deadline_closing->translatedFormat('d M Y') }}">
                                Tenggat: {{ $t->deadline_closing->translatedFormat('d M Y') }}
                            </span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                            @if($t->jadwal)
                            <span>{{ $t->jadwal->auditiUnit?->nama_unit ?? '-' }}</span>
                            <span><strong class="text-slate-600">Penanggung Jawab:</strong> {{ $t->penanggungJawab() }}</span>
                            <span>{{ $t->jadwal->periode?->nama ?? '-' }}</span>
                            <span>{{ $t->jadwal->tanggal_pelaksanaan?->format('d M Y') }}</span>
                            @endif
                            @if($t->standarMutu)
                            <span class="font-mono">{{ $t->standarMutu->kode }}</span>
                            @endif
                            @if(($renopCountByStandar[$t->standar_mutu_id] ?? 0) > 0)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-violet-50 text-violet-600" title="Jumlah butir Renop terkait standar ini">
                                {{ $renopCountByStandar[$t->standar_mutu_id] }} Renop
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0 flex-wrap w-full sm:w-auto pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                        <button type="button" @click="open = !open" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" :title="open ? 'Tutup rincian' : 'Buka rincian'">
                            <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <a href="{{ route('ami.temuan.show', $t) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Lihat detail temuan">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </a>
                        @if(auth()->user()->canHandleRtl($t->jadwal?->auditi_unit_id))
                        <button wire:click="openRtlCreate({{ $t->id }})" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#f07820">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah RTL
                        </button>
                        @endif
                        @if(auth()->user()->canManageAmi() || ($t->jadwal && auth()->user()->canConductAmi($t->jadwal)))
                        <a href="{{ route('ami.temuan.edit', $t) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <button wire:click="confirmDelete({{ $t->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Body (disembunyikan sampai header diklik) --}}
            <div x-show="open" x-collapse x-cloak>
            <div class="px-5 py-4">
                <p class="text-sm text-slate-700 leading-relaxed">{{ $t->deskripsi_temuan }}</p>
                @if($t->akar_masalah || $t->dampak || $t->rekomendasi)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                    @if($t->akar_masalah)
                    <div class="bg-slate-50 rounded-lg p-3">
                        <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1">Akar Masalah</p>
                        <p class="text-xs text-slate-700">{{ $t->akar_masalah }}</p>
                    </div>
                    @endif
                    @if($t->dampak)
                    <div class="bg-orange-50 rounded-lg p-3 border border-orange-100">
                        <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#c2410c">Dampak</p>
                        <p class="text-xs" style="color:#9a3412">{{ $t->dampak }}</p>
                    </div>
                    @endif
                    @if($t->rekomendasi)
                    <div class="bg-blue-50 rounded-lg p-3 border border-blue-100">
                        <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#1d4ed8">Rekomendasi</p>
                        <p class="text-xs" style="color:#1e40af">{{ $t->rekomendasi }}</p>
                    </div>
                    @endif
                </div>
                @endif
                @if($t->klausul_dilanggar)
                <p class="text-xs text-slate-500 mt-3"><strong>Klausul dilanggar:</strong> {{ $t->klausul_dilanggar }}</p>
                @endif
            </div>

            {{-- RTL section --}}
            @if($t->carRtls->count() > 0)
            <div class="px-5 py-4 border-t border-slate-100" style="background:#f8fafc">
                <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 mb-3">Rencana Tindak Lanjut ({{ $t->carRtls->count() }})</p>
                <div class="space-y-2">
                    @foreach($t->carRtls as $rtl)
                    @php
                        $rc = $rtl->statusColor();
                        $overdue = $rtl->isOverdue();
                        $daysLeft = $rtl->daysUntilDeadline();
                        $needsVerify = (bool) $rtl->tanggal_realisasi && $rtl->verifikasi_status === 'belum_diverifikasi';
                        $canVerifyThis = $t->jadwal && auth()->user()->canVerifyRtl($t->jadwal);
                        $vColor = match($rtl->verifikasi_status) {
                            'diterima'  => ['#16a34a', 'Diterima'],
                            'ditolak'   => ['#dc2626', 'Ditolak'],
                            default     => $needsVerify ? ['#f07820', 'Menunggu Verifikasi Anda'] : ['#94a3b8', 'Belum Diajukan'],
                        };
                    @endphp
                    <div class="bg-white rounded-lg border p-3" style="border-color:{{ $needsVerify && $canVerifyThis ? '#fbd0a4' : '#e2e8f0' }};border-left:3px solid {{ $overdue ? '#dc2626' : $rc[0] }};{{ $needsVerify && $canVerifyThis ? 'background:#fffdf9' : '' }}">
                        @if($needsVerify && $canVerifyThis)
                        <div class="flex items-center gap-1.5 mb-2 -mt-0.5">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-60" style="background:#f07820"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2" style="background:#f07820"></span>
                            </span>
                            <span class="text-[11px] font-bold uppercase tracking-wide" style="color:#c2410c">Perlu tinjauan Anda</span>
                        </div>
                        @endif
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1.5 sm:gap-3 mb-2">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-700 leading-relaxed">{{ $rtl->rencana_tindak_lanjut }}</p>
                                <div class="flex flex-wrap items-center gap-3 mt-2 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        PIC: <strong class="text-slate-700">{{ $rtl->pic?->nama_lengkap ?? '-' }}</strong>
                                    </span>
                                    <span class="inline-flex items-center gap-1" style="color:{{ $overdue ? '#dc2626' : ($daysLeft <= 7 ? '#f07820' : '#64748b') }}">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/></svg>
                                        Target: {{ $rtl->target_selesai?->format('d M Y') }}
                                        @if($overdue) <strong>(Overdue {{ abs($daysLeft) }} hari)</strong>
                                        @elseif($daysLeft >= 0 && $daysLeft <= 30) <strong>({{ $daysLeft }} hari lagi)</strong>
                                        @endif
                                    </span>
                                    @if($rtl->tanggal_realisasi)
                                    <span class="inline-flex items-center gap-1" style="color:#16a34a">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Realisasi: {{ $rtl->tanggal_realisasi->format('d M Y') }}
                                    </span>
                                    @endif
                                </div>
                                @if($rtl->dokumens->count())
                                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                    @foreach($rtl->dokumens as $doc)
                                    <a href="{{ $doc->fileUrl() }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-blue-50 text-blue-700 hover:bg-blue-100 max-w-[180px]">
                                        <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                        <span class="truncate">{{ $doc->namaFileTampil() }}</span>
                                    </a>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            <div class="flex items-center gap-1 flex-shrink-0 flex-wrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium" style="background:{{ $rc[1] }};color:{{ $rc[2] }}">{{ $rtl->statusLabel() }}</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium" style="background:{{ $vColor[0] }}15;color:{{ $vColor[0] }}">{{ $vColor[1] }}</span>
                            </div>
                        </div>
                        @if($rtl->tanggal_realisasi && ($rtl->hasil_realisasi || $rtl->buktiPenyelesaian))
                        <div class="mt-2 p-2.5 rounded-lg {{ $needsVerify ? 'bg-orange-50 border border-orange-200' : 'bg-green-50 border border-green-100' }}">
                            <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:{{ $needsVerify ? '#c2410c' : '#15803d' }}">Realisasi oleh Auditi{{ $needsVerify ? ' — menunggu verifikasi Anda' : '' }}</p>
                            @if($rtl->hasil_realisasi)
                            <p class="text-xs text-slate-700 whitespace-pre-line">{{ $rtl->hasil_realisasi }}</p>
                            @endif
                            @if($rtl->buktiPenyelesaian)
                            <a href="{{ $rtl->buktiPenyelesaian->fileUrl() }}" target="_blank" rel="noopener"
                                class="inline-flex items-center gap-1 mt-1.5 text-xs font-semibold hover:underline" style="color:{{ $needsVerify ? '#c2410c' : '#15803d' }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                Lihat Bukti Perbaikan
                            </a>
                            @endif
                            @if($needsVerify && $canVerifyThis)
                            <div class="mt-2 pt-2 border-t border-orange-200">
                                <button wire:click="openVerifikasi({{ $rtl->id }})"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-bold text-white shadow-sm" style="background:#f07820">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Verifikasi &amp; Closing Sekarang
                                </button>
                            </div>
                            @endif
                        </div>
                        @endif
                        @if($rtl->catatan_verifikasi || $rtl->dokumenVerifikasi->count())
                        <div class="mt-2 p-2 rounded bg-slate-50">
                            <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400">Catatan Verifikasi</p>
                            @if($rtl->catatan_verifikasi)
                            <p class="text-xs text-slate-700 mt-0.5">{{ $rtl->catatan_verifikasi }}</p>
                            @endif
                            @if($rtl->dokumenVerifikasi->count())
                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                @foreach($rtl->dokumenVerifikasi as $doc)
                                <a href="{{ $doc->fileUrl() }}" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-blue-50 text-blue-700 hover:bg-blue-100 max-w-[180px]">
                                    <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                    <span class="truncate">{{ $doc->namaFileTampil() }}</span>
                                </a>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @endif
                        <div class="flex items-center justify-end gap-1 mt-2">
                            @if(!$rtl->tanggal_realisasi && auth()->user()->canHandleRtl($t->jadwal?->auditi_unit_id))
                            <button wire:click="openRealize({{ $rtl->id }})"
                                title="Tandai RTL sudah dilaksanakan & lampirkan bukti perbaikan — menunggu verifikasi auditor"
                                class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold" style="background:#dcfce7;color:#15803d">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Tandai Selesai
                            </button>
                            @endif
                            @if($rtl->tanggal_realisasi && !$needsVerify && $canVerifyThis)
                            <button wire:click="openVerifikasi({{ $rtl->id }})" title="Ubah keputusan verifikasi RTL" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold" style="background:#edf2fb;color:#2451a8">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Ubah Verifikasi
                            </button>
                            @endif
                            @if(auth()->user()->canHandleRtl($t->jadwal?->auditi_unit_id))
                            <button wire:click="openRtlEdit({{ $rtl->id }})" title="Edit RTL" class="p-1 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="deleteRtl({{ $rtl->id }})" wire:confirm="Hapus RTL ini?" title="Hapus RTL" class="p-1 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada temuan</p>
            <p class="text-xs text-slate-400 mb-4">@if(auth()->user()->canManageAmi())Catat temuan audit beserta klasifikasinya (KTS Major/Minor, Observasi)@else Belum ada temuan audit atas unit Anda untuk ditindaklanjuti.@endif</p>
            @if(auth()->user()->canCreateTemuan())
            <a href="{{ route('ami.temuan.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Temuan
            </a>
            @endif
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $temuans->links() }}</div>

    {{-- ── RTL Modal ── --}}
    <div x-data x-show="$wire.showRtlModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showRtlModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingRtlId ? 'Edit RTL' : 'Tambah Rencana Tindak Lanjut' }}</h3>
                <button @click="$wire.showRtlModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveRtl" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Rencana Tindak Lanjut <span class="text-red-500">*</span></label>
                    <textarea wire:model="rtl_rencana" rows="3" placeholder="Tindakan korektif spesifik yang akan dilakukan, mis. Menyusun dan mengesahkan SOP X paling lambat akhir semester ini."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('rtl_rencana') border-red-400 @enderror"></textarea>
                    <p class="mt-1 text-xs text-slate-400">Tuliskan tindakan konkret yang akan dilakukan (bukan sekadar "akan diperbaiki") — target selesai diisi di kolom sebelah.</p>
                    @error('rtl_rencana') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">PIC <span class="text-red-500">*</span></label>
                        <select wire:model="rtl_pic_user_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('rtl_pic_user_id') border-red-400 @enderror">
                            <option value="">-- Pilih PIC --</option>
                            @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->nama_lengkap }}</option>
                            @endforeach
                        </select>
                        @error('rtl_pic_user_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Selesai <span class="text-red-500">*</span></label>
                        <input wire:model="rtl_target" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('rtl_target') border-red-400 @enderror">
                        @error('rtl_target') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                    @if($editingRtlId && in_array($rtl_status, ['closed', 'overdue'], true))
                    <div class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-50 text-slate-500">
                        {{ $rtl_status === 'closed' ? 'Closed (sudah diverifikasi auditor)' : 'Overdue' }}
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Status ini terkunci — tidak bisa diubah lewat form ini.</p>
                    @else
                    <select wire:model="rtl_status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <option value="open">Open</option>
                        <option value="in_progress">Sedang Berjalan</option>
                    </select>
                    <p class="mt-1 text-[11px] text-slate-400">Closed hanya melalui Verifikasi &amp; Closing oleh auditor. Overdue terdeteksi otomatis dari Target Selesai.</p>
                    @endif
                </div>
                {{-- Dokumen pendukung RTL (opsional, bisa lebih dari satu) --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Dokumen Pendukung <span class="text-slate-400 font-normal">(opsional, bisa lebih dari satu)</span></label>
                    @if($editingRtlId)
                        @php $rtlDocs = \App\Models\AmiCarRtl::find($editingRtlId)?->dokumens; @endphp
                        @if($rtlDocs && $rtlDocs->count())
                        <ul class="mb-2 space-y-1">
                            @foreach($rtlDocs as $doc)
                            <li class="flex items-center justify-between gap-2 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
                                <a href="{{ $doc->fileUrl() }}" target="_blank" rel="noopener" class="truncate text-blue-700 hover:underline min-w-0 flex-1">{{ $doc->namaFileTampil() }}</a>
                                <button type="button" wire:click="deleteRtlDokumen({{ $doc->id }})" class="text-red-500 hover:text-red-700 flex-shrink-0 font-bold" title="Hapus dokumen">✕</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    @endif
                    <input wire:model="rtl_files" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700">
                    @error('rtl_files.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="rtl_files" class="mt-1 text-xs text-slate-400">Mengunggah…</div>
                    @if($rtl_files)<p class="mt-1 text-xs text-slate-500">{{ count($rtl_files) }} berkas siap disimpan.</p>@endif
                    <p class="mt-1 text-[11px] text-slate-400">PDF/Word/Excel/gambar, maks 25 MB per berkas.</p>
                    <div class="mt-2">
                        <button type="button" wire:click="openRtlDocPicker" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="border:1px solid #E4E2DB;color:#2451a8;background:#fff;">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Pilih dari Dokumen
                        </button>
                        @if($rtlDocPilihan->count())
                        <ul class="mt-2 space-y-1">
                            @foreach($rtlDocPilihan as $doc)
                            <li class="flex items-center justify-between gap-2 text-xs bg-blue-50 border border-blue-100 rounded-lg px-2.5 py-1.5">
                                <span class="truncate text-blue-800 min-w-0 flex-1">{{ $doc->nama }}</span>
                                <button type="button" wire:click="batalRtlDocPilih({{ $doc->id }})" class="text-red-500 hover:text-red-700 flex-shrink-0 font-bold" title="Batal pilih">✕</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showRtlModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="saveRtl">
                        <span wire:loading.remove wire:target="saveRtl">Simpan RTL</span>
                        <span wire:loading wire:target="saveRtl">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Verifikasi Modal ── --}}
    <div x-data x-show="$wire.showVerifikasiModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showVerifikasiModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Verifikasi &amp; Closing RTL</h3>
                <button @click="$wire.showVerifikasiModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            @if($verifyRtlId)
                @php $verRtl = \App\Models\AmiCarRtl::with(['temuan', 'pic', 'buktiPenyelesaian'])->find($verifyRtlId); @endphp
                @if($verRtl)
                <div class="mx-6 mt-4 p-3.5 rounded-lg bg-slate-50 border border-slate-200">
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1">
                        Temuan {{ $verRtl->temuan?->nomorPtk() }} · RTL PIC: {{ $verRtl->pic?->nama_lengkap ?? '-' }}
                    </p>
                    <p class="text-xs text-slate-600 mb-2">{{ $verRtl->rencana_tindak_lanjut }}</p>
                    <div class="p-2.5 rounded-lg bg-white border border-slate-200">
                        <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#c2410c">Realisasi oleh Auditi ({{ $verRtl->tanggal_realisasi?->format('d M Y') }})</p>
                        @if($verRtl->hasil_realisasi)
                        <p class="text-xs text-slate-700 whitespace-pre-line">{{ $verRtl->hasil_realisasi }}</p>
                        @else
                        <p class="text-xs text-slate-400 italic">Tidak ada catatan realisasi.</p>
                        @endif
                        @if($verRtl->buktiPenyelesaian)
                        <a href="{{ $verRtl->buktiPenyelesaian->fileUrl() }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1 mt-1.5 text-xs font-semibold text-blue-700 hover:underline">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            Lihat Bukti Perbaikan
                        </a>
                        @endif
                    </div>
                </div>
                @endif
            @endif
            <form wire:submit="saveVerifikasi" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Keputusan Verifikasi <span class="text-red-500">*</span></label>
                    <p class="text-[11px] text-slate-400 -mt-1 mb-1.5">Memilih "Diterima" akan otomatis menutup (closing) RTL ini.</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach(['diterima' => ['#16a34a', 'Diterima, Closing'], 'ditolak' => ['#dc2626', 'Ditolak, Revisi'], 'belum_diverifikasi' => ['#94a3b8', 'Belum Diputuskan']] as $val => $opt)
                        <label class="cursor-pointer">
                            <input type="radio" wire:model.live="verify_status" value="{{ $val }}" class="sr-only">
                            <div class="px-3 py-2 rounded-lg border-2 text-center text-xs font-semibold transition-all"
                                style="border-color:{{ $verify_status === $val ? $opt[0] : '#e2e8f0' }};background:{{ $verify_status === $val ? $opt[0] : '#fff' }};color:{{ $verify_status === $val ? '#fff' : '#64748b' }}">
                                {{ $opt[1] }}
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Auditor Verifikator</label>
                    <select wire:model="verify_auditor_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <option value="">-- Pilih --</option>
                        @foreach($auditors as $a)
                        <option value="{{ $a->id }}">{{ $a->user?->nama_lengkap }} ({{ $a->statusLabel() }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                    <textarea wire:model="verify_catatan" rows="3" placeholder="Komentar atas penyelesaian RTL..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                {{-- Dokumen verifikasi (opsional, bisa lebih dari satu) --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Dokumen Verifikasi <span class="text-slate-400 font-normal">(opsional, bisa lebih dari satu)</span></label>
                    @if($verifyRtlId)
                        @php $verDocs = \App\Models\AmiCarRtl::find($verifyRtlId)?->dokumenVerifikasi; @endphp
                        @if($verDocs && $verDocs->count())
                        <ul class="mb-2 space-y-1">
                            @foreach($verDocs as $doc)
                            <li class="flex items-center justify-between gap-2 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
                                <a href="{{ $doc->fileUrl() }}" target="_blank" rel="noopener" class="truncate text-blue-700 hover:underline min-w-0 flex-1">{{ $doc->namaFileTampil() }}</a>
                                <button type="button" wire:click="deleteVerifikasiDokumen({{ $doc->id }})" class="text-red-500 hover:text-red-700 flex-shrink-0 font-bold" title="Hapus dokumen">✕</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    @endif
                    <input wire:model="verify_files" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700">
                    @error('verify_files.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="verify_files" class="mt-1 text-xs text-slate-400">Mengunggah…</div>
                    @if($verify_files)<p class="mt-1 text-xs text-slate-500">{{ count($verify_files) }} berkas siap disimpan.</p>@endif
                    <p class="mt-1 text-[11px] text-slate-400">Mis. laporan verifikasi / bukti re-check. PDF/Word/Excel/gambar, maks 25 MB per berkas.</p>
                    <div class="mt-2">
                        <button type="button" wire:click="openVerifDocPicker" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="border:1px solid #E4E2DB;color:#2451a8;background:#fff;">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Pilih dari Dokumen
                        </button>
                        @if($verifDocPilihan->count())
                        <ul class="mt-2 space-y-1">
                            @foreach($verifDocPilihan as $doc)
                            <li class="flex items-center justify-between gap-2 text-xs bg-blue-50 border border-blue-100 rounded-lg px-2.5 py-1.5">
                                <span class="truncate text-blue-800 min-w-0 flex-1">{{ $doc->nama }}</span>
                                <button type="button" wire:click="batalVerifDocPilih({{ $doc->id }})" class="text-red-500 hover:text-red-700 flex-shrink-0 font-bold" title="Batal pilih">✕</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showVerifikasiModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="saveVerifikasi,verify_files">
                        <span wire:loading.remove wire:target="saveVerifikasi">Simpan</span>
                        <span wire:loading wire:target="saveVerifikasi">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('livewire.ami.temuan._dok-picker', ['title' => 'Pilih dari Dokumen — Pendukung RTL', 'showProp' => 'showRtlDocPicker', 'searchProp' => 'rtlDocSearch', 'closeMethod' => 'tutupRtlDocPicker', 'toggleMethod' => 'toggleRtlDocPilih', 'library' => $rtlDocLibrary, 'selectedIds' => $rtl_pilih_ids])
    @include('livewire.ami.temuan._dok-picker', ['title' => 'Pilih dari Dokumen — Bukti Perbaikan', 'showProp' => 'showBuktiDocPicker', 'searchProp' => 'buktiDocSearch', 'closeMethod' => 'tutupBuktiDocPicker', 'toggleMethod' => 'toggleBuktiDocPilih', 'library' => $buktiDocLibrary, 'selectedIds' => $bukti_pilih_ids])
    @include('livewire.ami.temuan._dok-picker', ['title' => 'Pilih dari Dokumen — Verifikasi', 'showProp' => 'showVerifDocPicker', 'searchProp' => 'verifDocSearch', 'closeMethod' => 'tutupVerifDocPicker', 'toggleMethod' => 'toggleVerifDocPilih', 'library' => $verifDocLibrary, 'selectedIds' => $verif_pilih_ids])

    {{-- ── Tandai Selesai (Realisasi + Bukti) Modal ── --}}
    <div x-data x-show="$wire.showRealizeModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showRealizeModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Tandai RTL Selesai</h3>
                <button @click="$wire.showRealizeModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveRealize" class="px-6 py-5 space-y-4">
                <p class="text-xs text-slate-500 -mt-1">Lampirkan bukti perbaikan agar auditor dapat memverifikasi. Setelah disimpan, RTL menunggu verifikasi auditor.</p>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Uraian Hasil Realisasi <span class="text-red-500">*</span></label>
                    <textarea wire:model="realize_hasil" rows="3" placeholder="Jelaskan tindakan korektif yang telah dilakukan..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('realize_hasil') border-red-400 @enderror"></textarea>
                    @error('realize_hasil') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Bukti Perbaikan <span class="text-red-500">*</span> <span class="text-slate-400 font-normal">(bisa lebih dari satu)</span></label>
                    <input wire:model="realize_files" type="file" multiple
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 @error('realize_files.*') border border-red-400 rounded-lg @enderror">
                    <p class="mt-1 text-xs text-slate-400">PDF, Word, Excel, atau gambar (maks. 25 MB per berkas).</p>
                    <div wire:loading wire:target="realize_files" class="mt-1 text-xs text-blue-500">Mengunggah berkas...</div>
                    @if($realize_files)<p class="mt-1 text-xs text-slate-500">{{ count($realize_files) }} berkas siap disimpan.</p>@endif
                    <div class="mt-2">
                        <button type="button" wire:click="openBuktiDocPicker" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="border:1px solid #E4E2DB;color:#2451a8;background:#fff;">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Pilih dari Dokumen
                        </button>
                        @if($buktiDocPilihan->count())
                        <ul class="mt-2 space-y-1">
                            @foreach($buktiDocPilihan as $doc)
                            <li class="flex items-center justify-between gap-2 text-xs bg-green-50 border border-green-100 rounded-lg px-2.5 py-1.5">
                                <span class="truncate text-green-800 min-w-0 flex-1">{{ $doc->nama }}</span>
                                <button type="button" wire:click="batalBuktiDocPilih({{ $doc->id }})" class="text-red-500 hover:text-red-700 flex-shrink-0 font-bold" title="Batal pilih">✕</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                    @error('realize_files.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    @error('realize_files') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showRealizeModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#15803d" wire:loading.attr="disabled" wire:target="saveRealize,realize_files">
                        <span wire:loading.remove wire:target="saveRealize">Tandai Selesai &amp; Kirim Bukti</span>
                        <span wire:loading wire:target="saveRealize">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm max-h-[90vh] overflow-y-auto p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Temuan?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus beserta semua RTL.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
