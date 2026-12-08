<div class="w-full" style="font-feature-settings:'tnum'">
@section('title', 'Dashboard Unit')
@php
    // Kelengkapan: monevTerisi bisa > indikatorWajib (agregasi unit anak) → cap tampilan di 100%.
    $monevPct  = $indikatorWajib > 0 ? min(100, round($monevTerisi / $indikatorWajib * 100)) : 0;
    $monevDeg  = round($monevPct / 100 * 360, 1);
    // KPI
    $kpis = [
        ['INDIKATOR WAJIB', $indikatorWajib, '#0E1F33', 'MONEV periode ini', null, null, null],
        ['MONEV TERISI', $monevTerisi, '#0E1F33', 'dari '.$indikatorWajib.' wajib', $monevPct.'%', '#137A3A', '#E1F5E8'],
        ['TEMUAN TERBUKA', $temuanOpen, $temuanOpen > 0 ? '#B3261E' : '#137A3A', 'perlu tindak lanjut', null, null, null],
        ['RTL OVERDUE', $rtlOverdue, $rtlOverdue > 0 ? '#B3261E' : '#137A3A', 'lewat batas target', null, null, null],
    ];
    $kpiAccent = ['#1D4ED8', '#18A24D', '#F5821F', '#D33A31'];
    // Capaian MONEV donut
    $capColors = ['memenuhi'=>'#16a34a','melampaui'=>'#0d9488','belum_memenuhi'=>'#f07820','menyimpang'=>'#dc2626','belum_dinilai'=>'#94a3b8'];
    $capLabels = ['memenuhi'=>'Memenuhi','melampaui'=>'Melampaui','belum_memenuhi'=>'Belum Memenuhi','menyimpang'=>'Menyimpang','belum_dinilai'=>'Belum Dinilai'];
    $capTotal = array_sum($monevChart);
    $acc = 0; $segs = [];
    foreach ($capColors as $k => $col) {
        $val = $monevChart[$k] ?? 0; if ($val <= 0) continue;
        $s = $capTotal > 0 ? round($acc / $capTotal * 360, 1) : 0; $acc += $val;
        $e = $capTotal > 0 ? round($acc / $capTotal * 360, 1) : 0;
        $segs[] = "$col {$s}deg {$e}deg";
    }
    $capGrad = $capTotal > 0 ? implode(',', $segs) : '#EDF0F5 0deg 360deg';
    $capOkPct = $capTotal > 0 ? round((($monevChart['memenuhi'] ?? 0) + ($monevChart['melampaui'] ?? 0)) / $capTotal * 100) : 0;
    // Temuan bars
    $temColors = ['kts_major'=>['KTS Major','#dc2626'],'kts_minor'=>['KTS Minor','#f07820'],'observasi'=>['Observasi','#0891b2'],'aoc'=>['AoC','#7c3aed'],'ofi'=>['OfI','#16a34a']];
    $temTotal = array_sum($temuanKategori);
    $temMax = max(1, ...array_values($temuanKategori));
    // RTL progress by status
    $rtlProg = ['open'=>[15,'#94a3b8'], 'in_progress'=>[60,'#2451a8'], 'closed'=>[100,'#16a34a'], 'overdue'=>[40,'#dc2626']];
@endphp

<div style="display:flex;flex-direction:column;gap:18px">

    {{-- ===== Heading ===== --}}
    <div style="display:flex;align-items:flex-end;gap:14px;flex-wrap:wrap">
        <div style="display:flex;flex-direction:column;gap:6px;flex:1;min-width:280px">
            <span style="display:inline-flex;align-items:center;gap:7px;align-self:flex-start;background:#EEF3FE;color:#1D4ED8;font-size:12px;font-weight:800;padding:5px 13px;border-radius:999px">
                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                {{ auth()->user()->roleLabel() }}
            </span>
            <div style="font-size:12px;font-weight:800;letter-spacing:0.1em;color:#C65A0C">— PENJAMINAN MUTU UNIT</div>
            <div style="font-size:26px;font-weight:800;line-height:1.2;color:#0E1F33">Dashboard <span style="color:#1E4699">{{ $unit?->nama_unit ?? 'Unit Kerja' }}</span></div>
            <div style="font-size:13.5px;color:#5B6B84">Ringkasan mutu, MONEV, dan tindak lanjut untuk unit Anda.</div>
        </div>
        <a href="{{ route('monev.pelaksanaan.index') }}" style="border:none;background:#F5821F;color:#fff;font-size:13px;font-weight:800;padding:11px 18px;border-radius:11px;text-decoration:none;white-space:nowrap"
           onmouseover="this.style.background='#E1730F'" onmouseout="this.style.background='#F5821F'">Isi MONEV Periode Ini →</a>
    </div>

    {{-- ===== Perlu perhatian: Renop unit ===== --}}
    @if($renopPerluBuat || $renopButirKosong > 0)
    <div style="background:#FFF8F1;border:1px solid #F3CBA4;border-radius:13px;padding:13px 18px;display:flex;gap:14px;align-items:center;flex-wrap:wrap">
        <span style="font-size:12px;font-weight:800;letter-spacing:0.06em;color:#B85607;flex:none">⚡ PERLU PERHATIAN</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;flex:1">
            @if($renopPerluBuat)
            <a href="{{ route('perencanaan.renop.index') }}" style="display:inline-flex;align-items:center;gap:7px;background:#fff;border:1px solid #F3CBA4;border-radius:999px;padding:6px 13px;font-size:12.5px;font-weight:700;color:#7A4A12;text-decoration:none"
               onmouseover="this.style.background='#FDEBDA'" onmouseout="this.style.background='#fff'">
                Unit Anda belum punya Renop tahun {{ $tahunAktif?->nama ?? 'berjalan' }} →
            </a>
            @endif
            @if($renopButirKosong > 0)
            <a href="{{ route('perencanaan.renop.show', $renopUnit) }}" style="display:inline-flex;align-items:center;gap:7px;background:#fff;border:1px solid #F3CBA4;border-radius:999px;padding:6px 13px;font-size:12.5px;font-weight:700;color:#7A4A12;text-decoration:none"
               onmouseover="this.style.background='#FDEBDA'" onmouseout="this.style.background='#fff'">
                <b style="color:#B3261E">{{ $renopButirKosong }}</b> butir Renop belum diisi target →
            </a>
            @endif
        </div>
    </div>
    @endif

    {{-- ===== KPI cards ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px">
        @foreach($kpis as $i => $k)
        <div style="background:#fff;border:1px solid #E3E7F0;border-top:3px solid {{ $kpiAccent[$i] }};border-radius:13px;padding:16px 18px;display:flex;flex-direction:column;gap:6px">
            <div style="display:flex;align-items:center;gap:8px">
                <span style="font-size:10.5px;font-weight:800;letter-spacing:0.08em;color:#8592A8;flex:1">{{ $k[0] }}</span>
                @if($k[4])<span style="font-size:10.5px;font-weight:800;color:{{ $k[5] }};background:{{ $k[6] }};padding:2px 8px;border-radius:999px">{{ $k[4] }}</span>@endif
            </div>
            <div style="font-size:30px;font-weight:800;line-height:1;color:{{ $k[2] }}">{{ $k[1] }}</div>
            <div style="font-size:12px;color:#8592A8">{{ $k[3] }}</div>
        </div>
        @endforeach
    </div>

    {{-- ===== Akreditasi prodi (bila unit = prodi) ===== --}}
    @if($prodi)
    <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:16px 18px;display:flex;align-items:center;gap:22px;flex-wrap:wrap">
        <span style="width:40px;height:40px;border-radius:11px;background:#E1F5E8;display:flex;align-items:center;justify-content:center;font-size:18px;flex:none">🎓</span>
        <div style="display:flex;flex-direction:column;gap:1px">
            <span style="font-size:10.5px;font-weight:800;letter-spacing:0.08em;color:#8592A8">AKREDITASI PRODI</span>
            <span style="font-size:16px;font-weight:800;color:#0E1F33">{{ $prodi->peringkatAkreditasi() ?? 'Belum ada SK' }}</span>
        </div>
        <div style="width:1px;height:34px;background:#EEF1F7"></div>
        <div style="display:flex;flex-direction:column;gap:1px">
            <span style="font-size:10.5px;font-weight:800;letter-spacing:0.08em;color:#8592A8">LEMBAGA</span>
            <span style="font-size:13.5px;font-weight:700;color:#44536E">{{ $prodi->instrument?->nama ?? '—' }}</span>
        </div>
        @if($prodi->akreditasiBerlakuSampai())
        <div style="flex:1"></div>
        <div style="display:flex;flex-direction:column;gap:1px;text-align:right">
            <span style="font-size:10.5px;font-weight:800;letter-spacing:0.08em;color:#8592A8">BERLAKU S.D.</span>
            <span style="font-size:13.5px;font-weight:700;color:{{ $prodi->isAkreditasiExpiringSoon() ? '#B85607' : '#44536E' }}">{{ $prodi->akreditasiBerlakuSampai()->translatedFormat('d M Y') }}</span>
        </div>
        @endif
    </div>
    @endif

    {{-- ===== Charts row ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;align-items:stretch">

        {{-- Kelengkapan MONEV --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:18px;display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;flex-direction:column;gap:2px">
                <div style="font-size:15px;font-weight:800;color:#0E1F33">Kelengkapan MONEV</div>
                <div style="font-size:12px;color:#8592A8">{{ $monevPeriode?->nama ?? 'Periode aktif —' }}</div>
            </div>
            <div style="display:flex;align-items:center;gap:18px;flex:1;flex-wrap:wrap">
                <div style="width:120px;height:120px;border-radius:50%;flex:none;background:conic-gradient(#18A24D 0deg {{ $monevDeg }}deg,#E7EAF1 {{ $monevDeg }}deg 360deg);display:flex;align-items:center;justify-content:center">
                    <div style="width:84px;height:84px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center">
                        <span style="font-size:20px;font-weight:800;color:#0E1F33">{{ $monevPct }}%</span>
                        <span style="font-size:10.5px;color:#8592A8">terisi</span>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:8px;flex:1;min-width:130px">
                    <div style="display:flex;align-items:center;gap:8px;font-size:12.5px"><span style="width:9px;height:9px;border-radius:3px;background:#18A24D;flex:none"></span><span style="flex:1;color:#44536E">Terisi</span><b style="color:#0E1F33">{{ $monevTerisi }}</b></div>
                    <div style="display:flex;align-items:center;gap:8px;font-size:12.5px"><span style="width:9px;height:9px;border-radius:3px;background:#E7EAF1;flex:none"></span><span style="flex:1;color:#44536E">Belum</span><b style="color:#0E1F33">{{ $monevBelumIsi }}</b></div>
                    <div style="font-size:12px;color:#8592A8;line-height:1.5;border-top:1px solid #EEF1F7;padding-top:8px"><b style="color:#137A3A">{{ $monevTerisi }}</b> terisi dari <b>{{ $indikatorWajib }}</b> indikator wajib</div>
                </div>
            </div>
        </div>

        {{-- Capaian MONEV --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:18px;display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;flex-direction:column;gap:2px">
                <div style="font-size:15px;font-weight:800;color:#0E1F33">Capaian MONEV</div>
                <div style="font-size:12px;color:#8592A8">Distribusi hasil evaluasi diri · {{ $capTotal }} indikator</div>
            </div>
            @if($capTotal > 0)
            <div style="display:flex;align-items:center;gap:18px;flex:1;flex-wrap:wrap">
                <div style="width:120px;height:120px;border-radius:50%;flex:none;background:conic-gradient({{ $capGrad }});display:flex;align-items:center;justify-content:center">
                    <div style="width:84px;height:84px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center">
                        <span style="font-size:20px;font-weight:800;color:#137A3A">{{ $capOkPct }}%</span>
                        <span style="font-size:10.5px;color:#8592A8">tercapai</span>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:7px;flex:1;min-width:130px">
                    @foreach($capColors as $k => $col)
                    <div style="display:flex;align-items:center;gap:8px;font-size:12.5px"><span style="width:9px;height:9px;border-radius:3px;background:{{ $col }};flex:none"></span><span style="flex:1;color:#44536E">{{ $capLabels[$k] }}</span><b style="color:#0E1F33">{{ $monevChart[$k] ?? 0 }}</b></div>
                    @endforeach
                </div>
            </div>
            @else
            <div style="flex:1;display:flex;align-items:center;justify-content:center;min-height:120px;font-size:13px;color:#8592A8">Belum ada data MONEV.</div>
            @endif
        </div>

        {{-- Temuan Audit per Kategori --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:18px;display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;flex-direction:column;gap:2px">
                <div style="font-size:15px;font-weight:800;color:#0E1F33">Temuan Audit per Kategori</div>
                <div style="font-size:12px;color:#8592A8">Total {{ $temTotal }} temuan</div>
            </div>
            @if($temTotal > 0)
            <div style="display:flex;flex-direction:column;gap:10px;flex:1;justify-content:center">
                @foreach($temColors as $k => $tc)
                @php $cnt = $temuanKategori[$k] ?? 0; @endphp
                @if($cnt > 0)
                <div style="display:flex;flex-direction:column;gap:4px">
                    <div style="display:flex;align-items:center;gap:8px;font-size:12.5px"><span style="flex:1;color:#44536E;font-weight:700">{{ $tc[0] }}</span><b style="color:#0E1F33">{{ $cnt }}</b></div>
                    <div style="height:8px;border-radius:999px;background:#EDF0F5;overflow:hidden"><div style="width:{{ round($cnt / $temMax * 100) }}%;height:100%;background:{{ $tc[1] }}"></div></div>
                </div>
                @endif
                @endforeach
            </div>
            @else
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#8592A8;min-height:120px">
                <span style="font-size:26px">🎉</span>
                <span style="font-size:13px">Belum ada temuan audit.</span>
            </div>
            @endif
        </div>
    </div>

    {{-- ===== Lists row ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(330px,1fr));gap:14px;align-items:start">

        {{-- Temuan Audit Unit --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;overflow:hidden">
            <div style="display:flex;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid #EEF1F7">
                <span style="font-size:15px;font-weight:800;flex:1;color:#0E1F33">Temuan Audit Unit</span>
                <a href="{{ route('ami.temuan.index') }}" style="font-size:12.5px;font-weight:800;color:#1D4ED8;text-decoration:none">Tindak Lanjut →</a>
            </div>
            @forelse($temuanUnit->take(5) as $t)
            @php $tcol = $t->kategoriColor(); $closed = $t->status_tindak_lanjut === 'closed'; @endphp
            <a href="{{ route('ami.temuan.show', $t) }}" style="display:flex;gap:12px;align-items:flex-start;padding:12px 18px;border-bottom:1px solid #F3F5F9;text-decoration:none"
               onmouseover="this.style.background='#F8FAFD'" onmouseout="this.style.background='#fff'">
                <span style="font-size:10.5px;font-weight:800;color:{{ $tcol[2] }};background:{{ $tcol[1] }};padding:3px 9px;border-radius:999px;flex:none;margin-top:2px">{{ $t->kategoriLabel() }}</span>
                <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:2px">
                    <div style="font-size:13px;font-weight:700;line-height:1.4;color:#0E1F33;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $t->deskripsi_temuan }}</div>
                    <div style="font-size:11.5px;color:#8592A8"><span style="font-family:ui-monospace,Menlo,monospace">{{ $t->nomorPtk() }}</span> · {{ $t->jadwal?->tanggal_pelaksanaan?->format('d M Y') ?? '—' }}</div>
                </div>
                <span style="font-size:11px;font-weight:800;color:{{ $closed ? '#15803d' : '#c2410c' }};background:{{ $closed ? '#dcfce7' : '#fff4ec' }};padding:3px 9px;border-radius:999px;flex:none">{{ ucfirst(str_replace('_',' ',$t->status_tindak_lanjut)) }}</span>
            </a>
            @empty
            <div style="padding:34px;text-align:center;color:#8592A8;font-size:13px">Belum ada temuan audit untuk unit ini.</div>
            @endforelse
        </div>

        {{-- RTL --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;overflow:hidden">
            <div style="display:flex;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid #EEF1F7">
                <span style="font-size:15px;font-weight:800;flex:1;color:#0E1F33">Rencana Tindak Lanjut (RTL)</span>
                <a href="{{ route('ami.temuan.index') }}" style="font-size:12.5px;font-weight:800;color:#1D4ED8;text-decoration:none">Kelola →</a>
            </div>
            @forelse($rtlUnit->take(5) as $r)
            @php $rcol = $r->statusColor(); $prog = $rtlProg[$r->status] ?? [15,'#94a3b8']; $over = $r->isOverdue(); @endphp
            <div style="display:flex;gap:12px;align-items:flex-start;padding:12px 18px;border-bottom:1px solid #F3F5F9">
                <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:5px">
                    <div style="font-size:13px;font-weight:700;line-height:1.4;color:#0E1F33;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $r->rencana_tindak_lanjut }}</div>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="flex:1;height:5px;border-radius:999px;background:#EDF0F5;overflow:hidden;max-width:180px"><div style="width:{{ $prog[0] }}%;height:100%;background:{{ $prog[1] }}"></div></div>
                        <span style="font-size:11px;font-weight:700;color:#8592A8">{{ $prog[0] }}%</span>
                    </div>
                    <div style="font-size:11.5px;color:{{ $over ? '#B3261E' : '#8592A8' }};font-weight:600">Target: {{ $r->target_selesai?->translatedFormat('d M Y') ?? '-' }}@if($over) · overdue @endif</div>
                </div>
                <span style="font-size:11px;font-weight:800;color:{{ $rcol[2] }};background:{{ $rcol[1] }};padding:3px 9px;border-radius:999px;flex:none">{{ $r->statusLabel() }}</span>
            </div>
            @empty
            <div style="padding:34px;text-align:center;color:#8592A8;font-size:13px">Belum ada RTL untuk unit ini.</div>
            @endforelse
        </div>
    </div>

</div>
</div>
