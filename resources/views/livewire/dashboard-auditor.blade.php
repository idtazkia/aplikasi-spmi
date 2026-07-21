<div class="w-full" style="font-feature-settings:'tnum'">
@section('title', $isKetua ? 'Dashboard Auditor' : 'Dashboard Anggota Tim')
@php
    $heroProg = $heroJadwal ? ($jadwalProg[$heroJadwal->id] ?? ['total'=>0,'dinilai'=>0,'pct'=>0]) : null;
    $heroTemuan = $heroJadwal ? (int) ($temuanByJadwal[$heroJadwal->id] ?? 0) : 0;
    $heroSisa = $heroProg ? ($heroProg['total'] - $heroProg['dinilai']) : 0;
    // KPI
    $kpis = [
        ['JADWAL DITUGASKAN', $stats['jadwal'], '#0E1F33', 'periode ini', null, null, null, '#1D4ED8'],
        ['BUTIR BELUM DINILAI', $checklistBelum, $checklistBelum > 0 ? '#B85607' : '#137A3A', 'checklist audit', $checklistTotal > 0 ? 'dari '.$checklistTotal : null, '#5B6B84', '#ECEFF4', '#F5821F'],
        [$isKetua ? 'TEMUAN SAYA BUAT' : 'TEMUAN SAYA CATAT', $stats['temuan'], '#0E1F33', 'ketidaksesuaian', null, null, null, '#18A24D'],
        ['TEMUAN OVERDUE', $stats['temuan_overdue'], $stats['temuan_overdue'] > 0 ? '#B3261E' : '#137A3A', 'lewat closing', null, null, null, '#D33A31'],
    ];
    $jsColor = fn($st) => match($st) {
        'terjadwal'   => ['#edf2fb','#1d4ed8','Terjadwal'],
        'berlangsung' => ['#fff4ec','#c2410c','Berlangsung'],
        'selesai'     => ['#dcfce7','#15803d','Selesai'],
        'ditunda'     => ['#fef9c3','#a16207','Ditunda'],
        'dibatalkan'  => ['#fee2e2','#dc2626','Dibatalkan'],
        default       => ['#f1f5f9','#64748b', ucfirst((string) $st)],
    };
@endphp

<div style="display:flex;flex-direction:column;gap:16px">

    {{-- ===== Heading ===== --}}
    <div style="display:flex;flex-direction:column;gap:6px">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <span style="display:inline-flex;align-items:center;gap:6px;background:#EEF3FE;color:#1D4ED8;font-size:12px;font-weight:800;padding:5px 13px;border-radius:999px">
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                {{ auth()->user()->roleLabel() }}
            </span>
            <span style="display:inline-flex;align-items:center;gap:6px;background:#FDEBDA;color:#B85607;font-size:12px;font-weight:800;padding:5px 13px;border-radius:999px">
                🛡 Mode Auditor · {{ $isKetua ? 'Ketua Tim' : 'Anggota Tim' }}
            </span>
        </div>
        <div style="font-size:12px;font-weight:800;letter-spacing:0.1em;color:#C65A0C">— AUDIT MUTU INTERNAL</div>
        <div style="font-size:26px;font-weight:800;line-height:1.2;color:#0E1F33">Dashboard <span style="color:#1E4699">{{ $isKetua ? 'Auditor' : 'Anggota Tim' }}</span></div>
        <div style="font-size:13.5px;color:#5B6B84">Tugas audit Anda{{ $periodeAktif ? ' · '.$periodeAktif->nama : '' }}</div>
    </div>

    {{-- ===== Banner "lanjutkan / tugas hari ini" ===== --}}
    @if($heroJadwal && $heroProg && $heroProg['total'] > 0)
    <div style="background:linear-gradient(115deg,#152C57 15%,#1E4699 80%);border-radius:14px;color:#fff;padding:16px 20px;display:flex;align-items:center;gap:16px;flex-wrap:wrap">
        <div style="display:flex;flex-direction:column;gap:3px;flex:1;min-width:240px">
            <span style="font-size:10.5px;font-weight:800;letter-spacing:0.1em;color:rgba(255,255,255,0.6)">{{ $isKetua ? 'LANJUTKAN PEKERJAAN ANDA' : 'TUGAS ANDA HARI INI' }}</span>
            @if($isKetua)
            <span style="font-size:16px;font-weight:800">{{ $heroJadwal->auditiUnit?->nama_unit ?? 'Audit' }} — audit berlangsung</span>
            <span style="font-size:12.5px;color:rgba(255,255,255,0.75)">{{ $heroProg['dinilai'] }} dari {{ $heroProg['total'] }} butir checklist sudah dinilai · {{ $heroTemuan }} temuan dicatat</span>
            @else
            <span style="font-size:16px;font-weight:800">{{ $heroJadwal->auditiUnit?->nama_unit ?? 'Audit' }} — {{ $heroSisa }} butir belum dinilai</span>
            <span style="font-size:12.5px;color:rgba(255,255,255,0.75)">Ketua tim: {{ $heroJadwal->leadAuditor?->user?->nama_lengkap ?? '—' }}@if($heroJadwal->jam_mulai) · pelaksanaan {{ substr($heroJadwal->jam_mulai,0,5) }}@if($heroJadwal->jam_selesai) – {{ substr($heroJadwal->jam_selesai,0,5) }}@endif @endif</span>
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:14px;flex:none">
            <div style="width:52px;height:52px;border-radius:50%;background:conic-gradient(#F5821F {{ round($heroProg['pct']/100*360) }}deg,rgba(255,255,255,0.18) 0deg);display:flex;align-items:center;justify-content:center;flex:none">
                <div style="width:38px;height:38px;border-radius:50%;background:#1E4699;display:flex;align-items:center;justify-content:center;font-size:11.5px;font-weight:800">{{ $heroProg['pct'] }}%</div>
            </div>
            <a href="{{ route('ami.pelaksanaan.show', $heroJadwal) }}" style="border:none;background:#F5821F;color:#fff;font-size:13px;font-weight:800;padding:11px 18px;border-radius:11px;text-decoration:none;white-space:nowrap" onmouseover="this.style.background='#E1730F'" onmouseout="this.style.background='#F5821F'">{{ $isKetua ? 'Lanjutkan Audit →' : 'Kerjakan Sekarang →' }}</a>
        </div>
    </div>
    @endif

    {{-- ===== KPI cards ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px">
        @foreach($kpis as $k)
        <div style="background:#fff;border:1px solid #E3E7F0;border-top:3px solid {{ $k[7] }};border-radius:13px;padding:15px 17px;display:flex;flex-direction:column;gap:5px">
            <span style="font-size:10.5px;font-weight:800;letter-spacing:0.08em;color:#8592A8">{{ $k[0] }}</span>
            <div style="display:flex;align-items:baseline;gap:8px">
                <span style="font-size:28px;font-weight:800;line-height:1;color:{{ $k[2] }}">{{ $k[1] }}</span>
                @if($k[4])<span style="font-size:10.5px;font-weight:800;color:{{ $k[5] }};background:{{ $k[6] }};padding:2px 8px;border-radius:999px">{{ $k[4] }}</span>@endif
            </div>
            <span style="font-size:12px;color:#8592A8">{{ $k[3] }}</span>
        </div>
        @endforeach
    </div>

    {{-- ===== Two columns ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:14px;align-items:start">

        {{-- Jadwal / Penugasan --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;overflow:hidden">
            <div style="display:flex;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid #EEF1F7;flex-wrap:wrap">
                <span style="font-size:15px;font-weight:800;flex:1;color:#0E1F33">{{ $isKetua ? 'Jadwal Audit Ditugaskan' : 'Penugasan Audit Saya' }}</span>
                <a href="{{ route('ami.jadwal.index') }}" style="font-size:12.5px;font-weight:800;color:#1D4ED8;text-decoration:none">Semua jadwal →</a>
            </div>
            @forelse($jadwals->take(6) as $j)
            @php $prog = $jadwalProg[$j->id] ?? ['total'=>0,'dinilai'=>0,'pct'=>0]; $jsc = $jsColor($j->status); $jt = (int) ($temuanByJadwal[$j->id] ?? 0); $sisa = $prog['total'] - $prog['dinilai']; @endphp
            <a href="{{ route('ami.pelaksanaan.show', $j) }}" style="display:flex;gap:12px;align-items:center;padding:12px 18px;border-bottom:1px solid #F3F5F9;text-decoration:none" onmouseover="this.style.background='#F8FAFD'" onmouseout="this.style.background='#fff'">
                <div style="width:40px;height:40px;border-radius:50%;flex:none;background:conic-gradient({{ $prog['pct'] >= 100 ? '#18A24D' : '#F5821F' }} {{ round($prog['pct']/100*360) }}deg,#EDF0F5 0deg);display:flex;align-items:center;justify-content:center">
                    <div style="width:29px;height:29px;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;font-size:9.5px;font-weight:800;color:#44536E">{{ $prog['pct'] }}%</div>
                </div>
                <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:2px">
                    <span style="font-size:13.5px;font-weight:800;line-height:1.35;color:#0E1F33;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $j->auditiUnit?->nama_unit ?? '-' }}</span>
                    @if($isKetua)
                    <span style="font-size:11.5px;color:#8592A8">{{ $j->tanggal_pelaksanaan?->translatedFormat('d M Y') ?? '-' }} · {{ $j->tahapLabel() }} · {{ $prog['dinilai'] }}/{{ $prog['total'] }} butir</span>
                    @else
                    <span style="font-size:11.5px;color:#8592A8">{{ $j->tanggal_pelaksanaan?->translatedFormat('d M Y') ?? '-' }} · Ketua: {{ $j->leadAuditor?->user?->nama_lengkap ?? '—' }}</span>
                    <span style="font-size:11.5px;color:#5B6B84;font-weight:700">Bagian Anda: {{ $prog['dinilai'] }}/{{ $prog['total'] }}</span>
                    @endif
                </div>
                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex:none">
                    <span style="font-size:10.5px;font-weight:800;color:{{ $jsc[1] }};background:{{ $jsc[0] }};padding:3px 10px;border-radius:999px;white-space:nowrap">{{ $jsc[2] }}</span>
                    @if($isKetua)
                        @if($jt > 0)<span style="font-size:10px;font-weight:800;color:#B85607">{{ $jt }} temuan</span>@endif
                    @else
                        @if($sisa > 0)<span style="font-size:10px;font-weight:800;color:#B85607">{{ $sisa }} butir tersisa</span>@endif
                    @endif
                </div>
            </a>
            @empty
            <div style="padding:34px;text-align:center;color:#8592A8;font-size:13px">Belum ada jadwal audit ditugaskan pada periode ini.</div>
            @endforelse
        </div>

        {{-- Temuan (+ Catatan ketua bila anggota) --}}
        <div style="display:flex;flex-direction:column;gap:14px">
            <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;overflow:hidden">
                <div style="display:flex;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid #EEF1F7;flex-wrap:wrap">
                    <span style="font-size:15px;font-weight:800;flex:1;color:#0E1F33">{{ $isKetua ? 'Temuan yang Saya Buat' : 'Temuan yang Saya Catat' }}</span>
                    @if($temuanOpen > 0)<span style="font-size:11px;font-weight:800;color:#B85607;background:#FDEBDA;padding:3px 10px;border-radius:999px">{{ $temuanOpen }} {{ $isKetua ? 'open' : 'menunggu review ketua' }}</span>@endif
                    <a href="{{ route('ami.temuan.index') }}" style="font-size:12.5px;font-weight:800;color:#1D4ED8;text-decoration:none">Semua temuan →</a>
                </div>
                @forelse($temuanSaya->take(6) as $t)
                @php $tc = $t->kategoriColor(); $closed = $t->status_tindak_lanjut === 'closed'; @endphp
                <a href="{{ route('ami.temuan.show', $t) }}" style="display:flex;gap:12px;align-items:flex-start;padding:12px 18px;border-bottom:1px solid #F3F5F9;text-decoration:none" onmouseover="this.style.background='#F8FAFD'" onmouseout="this.style.background='#fff'">
                    <span style="width:64px;flex:none;font-size:10px;font-weight:800;color:{{ $tc[2] }};background:{{ $tc[1] }};padding:4px 0;border-radius:8px;text-align:center;margin-top:2px">{{ $t->kategoriLabel() }}</span>
                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:2px">
                        <span style="font-size:13px;font-weight:800;line-height:1.4;color:#0E1F33">{{ $t->jadwal?->auditiUnit?->nama_unit ?? '-' }}</span>
                        <span style="font-size:11.5px;color:#5B6B84;line-height:1.5;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical">{{ $t->deskripsi_temuan }}</span>
                        <span style="font-size:10.5px;color:#8592A8;font-family:ui-monospace,Menlo,monospace">{{ $t->nomorPtk() }}</span>
                    </div>
                    <span style="font-size:10.5px;font-weight:800;color:{{ $closed ? '#15803d' : '#c2410c' }};background:{{ $closed ? '#dcfce7' : '#fff4ec' }};padding:3px 10px;border-radius:999px;flex:none;margin-top:2px">{{ ucfirst(str_replace('_',' ',$t->status_tindak_lanjut)) }}</span>
                </a>
                @empty
                <div style="padding:34px;text-align:center;color:#8592A8;font-size:13px">Belum ada temuan yang Anda {{ $isKetua ? 'buat' : 'catat' }}.</div>
                @endforelse
            </div>

            @unless($isKetua)
            {{-- Catatan dari Ketua Tim (anggota) --}}
            <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;overflow:hidden">
                <div style="display:flex;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid #EEF1F7">
                    <span style="font-size:15px;font-weight:800;flex:1;color:#0E1F33">Catatan dari Ketua Tim</span>
                </div>
                <div style="padding:22px 18px;text-align:center;color:#8592A8;font-size:12.5px">Belum ada catatan dari ketua tim.</div>
            </div>
            @endunless
        </div>
    </div>
</div>
</div>
