<div>
    @section('title', 'Jadwal AMI')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.periode.index') }}" class="text-slate-400 hover:text-slate-600">Periode</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Jadwal</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    @php $bisaKelola = auth()->user()->canPlanAmiPeriode($selectedPeriode); @endphp

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-4">
        <div class="flex flex-col gap-1 flex-1 min-w-[280px]">
            <span class="inline-flex items-center gap-2 text-xs font-extrabold uppercase" style="color:#C65A0C;letter-spacing:0.1em;">
                — Penjaminan Mutu · Audit Mutu Internal
            </span>
            <h1 class="text-[25px] font-extrabold leading-tight" style="color:#1F2C44;">
                Jadwal <span style="color:#1E4699;">Audit</span>
            </h1>
            <p class="text-[13px]" style="color:#5B6B84;">{{ $selectedPeriode?->nama ?? 'Pilih periode AMI' }}</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            {{-- View toggle --}}
            <div class="flex rounded-[10px] p-[3px] gap-0.5" style="background:#EDF0F5;">
                <button wire:click="setView('list')" class="px-4 py-2 rounded-lg text-[12.5px] font-extrabold" style="{{ $viewMode === 'list' ? 'background:#fff;color:#1F2C44;box-shadow:0 1px 3px rgba(23,40,74,0.12)' : 'background:transparent;color:#8592A8' }}">List</button>
                <button wire:click="setView('calendar')" class="px-4 py-2 rounded-lg text-[12.5px] font-extrabold" style="{{ $viewMode === 'calendar' ? 'background:#fff;color:#1F2C44;box-shadow:0 1px 3px rgba(23,40,74,0.12)' : 'background:transparent;color:#8592A8' }}">Kalender</button>
            </div>
            @php
                $exportQuery = array_filter([
                    'periode' => $periode,
                    'status'  => $filterStatus,
                    'tahap'   => $filterTahap,
                    'search'  => $search,
                ]);
            @endphp
            <a href="{{ route('ami.jadwal.export-pdf', $exportQuery) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca" title="Export PDF rekap jadwal sesuai filter saat ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                PDF
            </a>
            <a href="{{ route('ami.jadwal.export-excel', $exportQuery) }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="Export Excel rekap jadwal sesuai filter saat ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Excel
            </a>
            @if($bisaKelola)
            <a href="{{ route('ami.jadwal.create', ['periode' => $periode]) }}" @class(['inline-flex items-center gap-1 text-white text-[13px] font-extrabold px-[18px] py-[11px] rounded-[11px] whitespace-nowrap', 'opacity-50 pointer-events-none' => !$periode])
                style="background:#F5821F" onmouseover="this.style.background='#E1730F'" onmouseout="this.style.background='#F5821F'">
                + Tambah Jadwal
            </a>
            @elseif($selectedPeriode && $selectedPeriode->status !== 'aktif')
            <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-medium" style="background:#f1f5f9;color:#64748b;" title="Penjadwalan hanya untuk periode berstatus Aktif">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Periode {{ $selectedPeriode->statusLabel() }} — tidak bisa dijadwalkan
            </span>
            @endif
        </div>
    </div>

    @if(!$periode)
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <label class="block text-xs font-medium text-slate-700 mb-1.5">Periode AMI</label>
        <select wire:model.live="periode" class="w-full sm:w-96 px-3 py-2 border border-slate-300 rounded-lg text-sm">
            <option value="">-- Pilih Periode --</option>
            @foreach($periodes as $p)
            <option value="{{ $p->id }}">{{ $p->nama }} ({{ ucfirst($p->status) }})</option>
            @endforeach
        </select>
    </div>
    @endif

    @if($periode)
    {{-- Stat cards (klik = filter status) --}}
    <div class="mb-3.5" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px">
        @foreach($statCards as $sc)
        @php $active = $filterStatus === $sc['key'] && $sc['key'] !== ''; @endphp
        <button wire:click="setStatusFilter('{{ $sc['key'] }}')"
            style="background:{{ $active ? '#EEF3FE' : '#fff' }};border:1.5px solid {{ $active ? '#2A5BD7' : '#E3E7F0' }};border-radius:13px;padding:13px 16px;display:flex;align-items:center;gap:12px;cursor:pointer;text-align:left;width:100%"
            onmouseover="this.style.borderColor='#A7C0F2'" onmouseout="this.style.borderColor='{{ $active ? '#2A5BD7' : '#E3E7F0' }}'">
            <span style="width:8px;height:34px;border-radius:999px;background:{{ $sc['accent'] }};flex:none"></span>
            <div style="display:flex;flex-direction:column;gap:1px;flex:1;min-width:0">
                <span style="font-size:10.5px;font-weight:800;letter-spacing:0.07em;color:#8592A8">{{ $sc['label'] }}</span>
                <span style="font-size:24px;font-weight:800;line-height:1.1;color:{{ $sc['valColor'] }}">{{ $sc['value'] }}</span>
            </div>
        </button>
        @endforeach
        @if($bisaLihatSemua)
        @php $unitsBelumJadwalTotal = $unitsBelumJadwal->sum(fn($g) => $g->count()); @endphp
        <button wire:click="$set('showUnitBelumModal', true)"
            style="background:{{ $unitsBelumJadwalTotal > 0 ? '#FFF8F1' : '#fff' }};border:1.5px solid {{ $unitsBelumJadwalTotal > 0 ? '#F3CBA4' : '#E3E7F0' }};border-radius:13px;padding:13px 16px;display:flex;align-items:center;gap:12px;cursor:pointer;text-align:left;width:100%"
            onmouseover="this.style.borderColor='#F3CBA4'" onmouseout="this.style.borderColor='{{ $unitsBelumJadwalTotal > 0 ? '#F3CBA4' : '#E3E7F0' }}'"
            title="Klik untuk lihat daftar unit">
            <span style="width:8px;height:34px;border-radius:999px;background:{{ $unitsBelumJadwalTotal > 0 ? '#B85607' : '#8592A8' }};flex:none"></span>
            <div style="display:flex;flex-direction:column;gap:1px;flex:1;min-width:0">
                <span style="font-size:10.5px;font-weight:800;letter-spacing:0.07em;color:#8592A8">UNIT BELUM DIJADWALKAN</span>
                <span style="font-size:24px;font-weight:800;line-height:1.1;color:{{ $unitsBelumJadwalTotal > 0 ? '#B85607' : '#137A3A' }}">{{ $unitsBelumJadwalTotal }}</span>
            </div>
        </button>
        @endif
    </div>

    {{-- Toolbar: periode + cari + status + chip TIPE --}}
    <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:12px 14px;display:flex;flex-direction:column;gap:10px" class="mb-3.5">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <select wire:model.live="periode" style="border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px;font-size:12.5px;font-weight:700;color:#2A4064;background:#fff">
                @foreach($periodes as $p)
                <option value="{{ $p->id }}">{{ $p->nama }} ({{ ucfirst($p->status) }})</option>
                @endforeach
            </select>
            <div style="position:relative;flex:1;min-width:220px">
                <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#8592A8;font-size:13px">🔎</span>
                <input wire:model.live.debounce.300ms="search" placeholder="Cari unit auditi…" style="width:100%;border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px 9px 34px;font-size:13px;background:#FAFBFD">
            </div>
            <select wire:model.live="filterStatus" style="border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px;font-size:12.5px;font-weight:700;color:#2A4064;background:#fff">
                <option value="">Semua Status</option>
                <option value="terjadwal">Terjadwal</option>
                <option value="berlangsung">Berlangsung</option>
                <option value="selesai">Selesai</option>
                <option value="ditunda">Ditunda</option>
                <option value="dibatalkan">Dibatalkan</option>
            </select>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <span style="font-size:11px;font-weight:800;letter-spacing:0.06em;color:#8592A8">TIPE:</span>
            @foreach($tahapChips as $tc)
            @php $tActive = $filterTahap === $tc['key']; @endphp
            <button wire:click="setTahapFilter('{{ $tc['key'] }}')"
                style="border:1px solid {{ $tActive ? '#1F3A73' : '#D8DDE8' }};background:{{ $tActive ? '#1F3A73' : '#fff' }};color:{{ $tActive ? '#fff' : '#44536E' }};font-size:12px;font-weight:700;padding:6px 13px;border-radius:999px;cursor:pointer">{{ $tc['label'] }} · {{ $tc['count'] }}</button>
            @endforeach
            <div style="flex:1"></div>
            @if($search !== '' || $filterStatus !== '' || $filterTahap !== '')
            <button wire:click="resetFilters" style="font-size:12px;font-weight:800;color:#1D4ED8;background:none;border:none;cursor:pointer">Reset filter ✕</button>
            @endif
        </div>
    </div>

    <div class="mb-3.5" style="font-size:12.5px;color:#5B6B84">Menampilkan <b>{{ $jadwals->total() ? $jadwals->firstItem().'–'.$jadwals->lastItem() : 0 }}</b> dari <b>{{ $jadwals->total() }}</b> data</div>
    @endif

    @if(!$periode)
    <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
        <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/></svg>
        <p class="text-sm font-medium text-slate-500 mb-1">Pilih periode AMI terlebih dahulu</p>
        <p class="text-xs text-slate-400">Atau <a href="{{ route('ami.periode.index') }}" class="font-semibold" style="color:#2451a8">buat periode baru</a></p>
    </div>
    @elseif($viewMode === 'list')
    {{-- List view (gaya kartu mockup) --}}
    <div style="display:flex;flex-direction:column;gap:10px">
        @forelse($jadwals as $j)
        @php
            $sc = match($j->status) {
                'terjadwal'   => ['fg' => '#1D4ED8', 'bg' => '#EEF3FE', 'bd' => '#2A5BD7', 'label' => 'Terjadwal'],
                'berlangsung' => ['fg' => '#C65A0C', 'bg' => '#FDEBDA', 'bd' => '#F5821F', 'label' => 'Berlangsung'],
                'selesai'     => ['fg' => '#137A3A', 'bg' => '#E1F5E8', 'bd' => '#18A24D', 'label' => 'Selesai'],
                'ditunda'     => ['fg' => '#A16207', 'bg' => '#FEF9C3', 'bd' => '#CA8A04', 'label' => 'Ditunda'],
                'dibatalkan'  => ['fg' => '#B91C1C', 'bg' => '#FEE2E2', 'bd' => '#DC2626', 'label' => 'Dibatalkan'],
                default       => ['fg' => '#64748B', 'bg' => '#F1F5F9', 'bd' => '#94A3B8', 'label' => '-'],
            };
            $tp = $j->tahap === 'kepatuhan'
                ? ['fg' => '#5A3DBF', 'bg' => '#EFEAFB', 'label' => 'Kepatuhan']
                : ['fg' => '#0B7C71', 'bg' => '#D8F2EF', 'label' => 'Kecukupan'];
            $pr = $progress[$j->id] ?? ['total' => 0, 'pct' => 0];
            $showProgress = in_array($j->status, ['berlangsung', 'selesai'], true);
            $auditBtn = match($j->status) {
                'selesai'     => ['label' => 'Lihat Hasil',      'bg' => '#ECEFF4', 'fg' => '#44536E'],
                'berlangsung' => ['label' => 'Lanjutkan Audit',  'bg' => '#F5821F', 'fg' => '#fff'],
                default       => ['label' => 'Mulai Audit',      'bg' => '#EEF3FE', 'fg' => '#1D4ED8'],
            };
            $pimpinanAuditi = $j->auditiUnit?->pimpinan();
        @endphp
        <div style="background:#fff;border:1px solid #E3E7F0;border-left:4px solid {{ $sc['bd'] }};border-radius:12px;padding:13px 16px;display:flex;gap:14px;align-items:center;flex-wrap:wrap"
             onmouseover="this.style.boxShadow='0 4px 14px rgba(23,40,74,0.06)'" onmouseout="this.style.boxShadow='none'">

            {{-- Date block --}}
            <div style="width:52px;flex:none;text-align:center;display:flex;flex-direction:column">
                <span style="font-size:10.5px;font-weight:800;letter-spacing:0.06em;color:{{ $sc['bd'] }};text-transform:uppercase">{{ $j->tanggal_pelaksanaan?->translatedFormat('M') }}</span>
                <span style="font-size:19px;font-weight:800;color:{{ $sc['bd'] }};line-height:1.1">{{ $j->tanggal_pelaksanaan?->format('d') }}</span>
                <span style="font-size:9.5px;color:#8592A8">{{ $j->tanggal_pelaksanaan?->format('Y') }}</span>
            </div>

            {{-- Main --}}
            <div style="flex:1;min-width:260px;display:flex;flex-direction:column;gap:5px">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                    <span style="font-size:14.5px;font-weight:800;line-height:1.3;color:#1F2C44">{{ $j->auditiUnit?->nama_unit ?? '-' }}</span>
                    <span style="font-size:10.5px;font-weight:800;color:{{ $sc['fg'] }};background:{{ $sc['bg'] }};padding:3px 10px;border-radius:999px">{{ $sc['label'] }}</span>
                    <span style="font-size:10.5px;font-weight:800;color:{{ $tp['fg'] }};background:{{ $tp['bg'] }};padding:3px 10px;border-radius:999px">{{ $tp['label'] }}</span>
                    @if($j->jam_mulai)
                    <span style="font-size:11.5px;color:#8592A8">{{ substr($j->jam_mulai, 0, 5) }}@if($j->jam_selesai)–{{ substr($j->jam_selesai, 0, 5) }}@endif</span>
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;font-size:12px;color:#5B6B84">
                    <span>👤 <b style="color:#2A4064">{{ $pimpinanAuditi?->nama_lengkap ?? 'belum ditetapkan' }}</b></span>
                    @if($j->leadAuditor)<span>Lead: {{ $j->leadAuditor->user?->nama_lengkap ?? '-' }}</span>@endif
                    @if($j->ruangan)<span>📍 {{ $j->ruangan }}</span>@endif
                    <span>{{ count($j->scope_standar_ids ?? []) }} standar scope</span>
                    <span>{{ $j->auditors->count() }} tim auditor</span>
                </div>
                @if($showProgress)
                <div style="display:flex;align-items:center;gap:8px;max-width:320px">
                    <div style="flex:1;height:6px;border-radius:999px;background:#EDF0F5;overflow:hidden"><div style="width:{{ $pr['pct'] }}%;height:100%;background:{{ $pr['pct'] === 100 ? '#18A24D' : '#F5821F' }}"></div></div>
                    <span style="font-size:11px;font-weight:700;color:#8592A8;white-space:nowrap">{{ $pr['pct'] }}% checklist dinilai</span>
                </div>
                @endif
            </div>

            {{-- Actions --}}
            <div style="display:flex;gap:6px;align-items:center;flex:none">
                @if(auth()->user()->canViewAmiPelaksanaan($j))
                <a href="{{ route('ami.pelaksanaan.show', $j) }}"
                   style="background:{{ $auditBtn['bg'] }};color:{{ $auditBtn['fg'] }};font-size:12px;font-weight:800;padding:8px 14px;border-radius:9px;display:inline-flex;align-items:center;gap:6px;white-space:nowrap">📋 {{ $auditBtn['label'] }}</a>
                @endif
                @if(auth()->user()->canPlanAmiPeriode($j->periode))
                <a href="{{ route('ami.jadwal.edit', $j) }}" title="Edit" style="width:32px;height:32px;border:1px solid #E3E7F0;background:#fff;border-radius:8px;color:#44536E;display:flex;align-items:center;justify-content:center"
                   onmouseover="this.style.background='#EEF3FE';this.style.borderColor='#C9D7F5'" onmouseout="this.style.background='#fff';this.style.borderColor='#E3E7F0'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </a>
                <button wire:click="confirmDelete({{ $j->id }})" title="Hapus" style="width:32px;height:32px;border:1px solid #E3E7F0;background:#fff;border-radius:8px;color:#B3261E;display:flex;align-items:center;justify-content:center;cursor:pointer"
                   onmouseover="this.style.background='#FBE3E1';this.style.borderColor='#F3C1BD'" onmouseout="this.style.background='#fff';this.style.borderColor='#E3E7F0'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
                @endif
            </div>
        </div>
        @empty
        <div style="border:1.5px dashed #C4CBDA;border-radius:13px;padding:32px;text-align:center;color:#5B6B84;font-size:13.5px">
            @if($search !== '' || $filterStatus !== '' || $filterTahap !== '')
            Tidak ada jadwal yang cocok. <button wire:click="resetFilters" style="font-weight:700;color:#1D4ED8;background:none;border:none;cursor:pointer">Tampilkan semua</button>
            @else
            <p class="font-medium mb-1" style="color:#44536E">Belum ada jadwal audit di periode ini</p>
            <p class="text-xs" style="color:#8592A8">Tambahkan jadwal audit untuk unit kerja yang akan diaudit.</p>
            @endif
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $jadwals->links() }}</div>
    @else
    {{-- Calendar view (mini agenda) --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
            <h3 class="text-sm font-bold text-slate-800">Agenda Audit</h3>
            <p class="text-xs text-slate-500 mt-0.5">{{ $selectedPeriode?->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $selectedPeriode?->tanggal_selesai?->translatedFormat('d M Y') }}</p>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($allJadwalsInPeriode as $tgl => $items)
            <div class="px-5 py-4">
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-16 text-center">
                        <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400">{{ \Carbon\Carbon::parse($tgl)->translatedFormat('D') }}</p>
                        <p class="text-2xl font-bold leading-none text-slate-800">{{ \Carbon\Carbon::parse($tgl)->format('d') }}</p>
                        <p class="text-[10px] text-slate-500 mt-0.5">{{ \Carbon\Carbon::parse($tgl)->translatedFormat('M Y') }}</p>
                    </div>
                    <div class="flex-1 space-y-2">
                        @foreach($items as $j)
                        @php
                            $sc = match($j->status) {
                                'terjadwal'   => '#2451a8',
                                'berlangsung' => '#f07820',
                                'selesai'     => '#16a34a',
                                'ditunda'     => '#a16207',
                                'dibatalkan'  => '#dc2626',
                                default       => '#94a3b8',
                            };
                        @endphp
                        <div class="flex items-center gap-3 p-2 rounded-lg border border-slate-200 hover:shadow-sm transition-shadow" style="border-left:3px solid {{ $sc }}">
                            @if($j->jam_mulai)
                            <span class="text-xs font-mono font-semibold text-slate-600 w-12">{{ substr($j->jam_mulai, 0, 5) }}</span>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate">{{ $j->auditiUnit?->nama_unit }}</p>
                                <p class="text-xs text-slate-500">
                                    @if($j->leadAuditor)Lead: {{ $j->leadAuditor->user?->nama_lengkap }} · @endif
                                    @if($j->ruangan){{ $j->ruangan }}@endif
                                </p>
                            </div>
                            @if(auth()->user()->canPlanAmiPeriode($j->periode))
                            <a href="{{ route('ami.jadwal.edit', $j) }}" class="p-1 rounded text-slate-400 hover:text-blue-600 hover:bg-blue-50">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-sm text-slate-400">Belum ada jadwal di kalender.</div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Jadwal?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>

    {{-- Unit Belum Dijadwalkan Modal --}}
    @if($bisaLihatSemua)
    <div x-data x-show="$wire.showUnitBelumModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showUnitBelumModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[85vh] overflow-y-auto p-6" @click.stop>
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800">Unit Belum Dijadwalkan — {{ $selectedPeriode?->nama }}</h3>
                <button @click="$wire.showUnitBelumModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            @php $tipeLabels = ['fakultas'=>'Fakultas','program_studi'=>'Program Studi','lembaga'=>'Lembaga','unit_pendukung'=>'Unit Pendukung','wakil_rektor'=>'Wakil Rektor']; @endphp
            @forelse($unitsBelumJadwal as $tipe => $units)
            <div class="mb-4">
                <p class="text-[10.5px] font-extrabold tracking-widest uppercase text-slate-400 mb-1.5">{{ $tipeLabels[$tipe] ?? ucfirst(str_replace('_',' ',$tipe)) }} · {{ $units->count() }}</p>
                <div class="space-y-1">
                    @foreach($units as $u)
                    <div class="text-sm text-slate-700 px-3 py-1.5 rounded-lg bg-slate-50">{{ $u->nama_unit }}</div>
                    @endforeach
                </div>
            </div>
            @empty
            <div class="text-center py-8 text-slate-400 text-sm">
                <span class="text-2xl block mb-2">🎉</span>
                Semua unit sudah dijadwalkan audit pada periode ini.
            </div>
            @endforelse
        </div>
    </div>
    @endif
</div>
