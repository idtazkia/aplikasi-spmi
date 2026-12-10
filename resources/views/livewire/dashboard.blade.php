<div class="w-full" style="font-feature-settings:'tnum'">
@section('title', 'Dashboard')
@php
    // ── KPI ──
    $kpis = [
        ['Unit Kerja',   $stats['unit_kerja'],   'fakultas & prodi',    '#1A4F8A', route('admin.master.index')],
        ['Standar Mutu', $stats['standar_mutu'], 'SN-Dikti & internal', '#1F7A7A', route('mutu.standar.index')],
        ['Sasaran Mutu', $totalSasaranMutu,      $overdueCount.' lewat target', '#F47920', route('mutu.sasaran.index')],
        ['IKU Renstra',  $stats['iku_total'],    'indikator kinerja',   '#2B8759', route('perencanaan.renstra.index')],
        ['Inisiatif',    $totalRoadmap,          'roadmap strategis',   '#6B4EA8', route('perencanaan.renstra.index')],
    ];
    // ── PPEPP (status dari data nyata via $ppeppStatus) ──
    $ppepp = [
        ['Penetapan',    'Standar & dokumen',      $ppeppStatus['penetapan'] ?? false],
        ['Pelaksanaan',  'Sasaran mutu & IKU',     $ppeppStatus['pelaksanaan'] ?? false],
        ['Evaluasi',     'Monev & AMI',            $ppeppStatus['evaluasi'] ?? false],
        ['Pengendalian', 'RTM & tindak lanjut',    $ppeppStatus['pengendalian'] ?? false],
        ['Peningkatan',  'Continuous improvement', $ppeppStatus['peningkatan'] ?? false],
    ];
    // Tahap "saat ini" = tahap TERJAUH yang masih punya aktivitas (di situlah siklus sedang berjalan).
    // Contoh: ada Monev/AMI tapi belum ada RTM → sedang di Evaluasi (bukan sudah selesai Evaluasi).
    $ppeppCur = -1;
    foreach ($ppepp as $pi => $pit) { if ($pit[2]) $ppeppCur = $pi; }
    if ($ppeppCur < 0) $ppeppCur = 0; // belum ada apa-apa → mulai dari Penetapan
    // ── Perlu perhatian ──
    $alerts = [];
    if ($overdueCount > 0) $alerts[] = [$overdueCount, '#B3261E', 'sasaran lewat target', route('mutu.sasaran.index')];
    if (($roadmapStats['belum_dimulai'] ?? 0) > 0) $alerts[] = [$roadmapStats['belum_dimulai'], '#B85607', 'inisiatif belum dimulai', route('perencanaan.renstra.index')];
    if (($monevInstChart['belum_dinilai'] ?? 0) > 0) $alerts[] = [$monevInstChart['belum_dinilai'], '#1D4ED8', 'indikator MONEV belum dinilai', route('monev.monitoring')];
    if (($monevInstChart['menyimpang'] ?? 0) > 0) $alerts[] = [$monevInstChart['menyimpang'], '#B3261E', 'indikator menyimpang', route('monev.pelaksanaan.index')];
    if (($unitBelumRenopCount ?? 0) > 0) $alerts[] = [$unitBelumRenopCount, '#B3261E', 'unit belum punya Renop tahun ini', route('perencanaan.renop.index')];
    if (($renopBelumStandarCount ?? 0) > 0) $alerts[] = [$renopBelumStandarCount, '#B85607', 'butir Renop belum terhubung Standar Mutu', route('perencanaan.renop.index')];
    // ── Donut Capaian MONEV (conic-gradient) ──
    $capColors = ['memenuhi'=>'#16a34a','melampaui'=>'#0d9488','belum_memenuhi'=>'#f07820','menyimpang'=>'#dc2626','belum_dinilai'=>'#94a3b8'];
    $capLabels = ['memenuhi'=>'Memenuhi','melampaui'=>'Melampaui','belum_memenuhi'=>'Belum Memenuhi','menyimpang'=>'Menyimpang','belum_dinilai'=>'Belum Dinilai'];
    $capTotal = array_sum($monevInstChart);
    $acc = 0; $segs = [];
    foreach ($capColors as $k => $col) {
        $val = $monevInstChart[$k] ?? 0; if ($val <= 0) continue;
        $s = $capTotal > 0 ? round($acc / $capTotal * 360, 1) : 0; $acc += $val;
        $e = $capTotal > 0 ? round($acc / $capTotal * 360, 1) : 0;
        $segs[] = "$col {$s}deg {$e}deg";
    }
    $capGrad = $capTotal > 0 ? implode(',', $segs) : '#EDF0F5 0deg 360deg';
    $capOkPct = $capTotal > 0 ? round((($monevInstChart['memenuhi'] ?? 0) + ($monevInstChart['melampaui'] ?? 0)) / $capTotal * 100) : 0;
    // ── Temuan bars ──
    $temColors = ['kts_major'=>['KTS Major','#dc2626'],'kts_minor'=>['KTS Minor','#f07820'],'observasi'=>['Observasi','#0891b2'],'aoc'=>['AoC','#7c3aed'],'ofi'=>['OfI','#16a34a']];
    $temTotal = array_sum($temuanInstChart);
    $temMax = max(1, ...array_values($temuanInstChart));
    // ── Roadmap bars ──
    $rmBars = [
        ['Berjalan', $roadmapStats['berjalan'] ?? 0, '#F47920'],
        ['Selesai', $roadmapStats['selesai'] ?? 0, '#2B8759'],
        ['Belum dimulai', $roadmapStats['belum_dimulai'] ?? 0, '#8594A6'],
        ['Ditunda/Batal', ($roadmapStats['ditunda'] ?? 0) + ($roadmapStats['dibatalkan'] ?? 0), '#B07A0C'],
    ];
    // ── Tren bars ──
    $trenMax = count($trenTercapai) ? max(1, max($trenTercapai)) : 1;
    // ── Rantai perencanaan ──
    $chain = [
        ['VMTS', $activePeriode?->nama, $dokumenCount.' unit terisi', '#B85607', '#FDEBDA', (bool) $activePeriode],
        ['RIP', $ripAktif?->judul ?? $ripAktif?->nama, $faseAktif ? ('Fase aktif: '.($faseAktif->nama ?? '-')) : 'Rencana Induk Pengembangan', '#1D4ED8', '#EEF3FE', (bool) $ripAktif],
        ['Renstra', $renstraAktif?->judul ?? $renstraAktif?->nama, $renstraAktif ? ($stats['iku_total'].' IKU · '.$totalRoadmap.' inisiatif') : 'Rencana Strategis', '#0B7C71', '#D8F2EF', (bool) $renstraAktif],
        ['Renop', $renopAktif?->judul ?? $renopAktif?->nama, $totalSasaranMutu.' sasaran mutu', '#F47920', '#FEF1E6', (bool) $renopAktif],
    ];
    // ── Quick links ──
    $quick = [
        ['🛡️','#EEF3FE','Audit Mutu Internal','Checklist, temuan & PTK', route('ami.temuan.index')],
        ['✅','#E1F5E8','Akreditasi & LKPS','Prediksi peringkat & data', route('akreditasi.prediksi')],
        ['📈','#FEF1E6','Monev & Survei','Capaian indikator kinerja', route('monev.pelaksanaan.index')],
        ['📊','#EFEAF7','Laporan SPMI','Report center & dokumen', route('reports.center')],
    ];
@endphp

<div style="display:flex;flex-direction:column;gap:16px">

    {{-- ===== Heading ===== --}}
    <div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap">
        <div style="display:flex;flex-direction:column;gap:6px;flex:1;min-width:280px">
            <span style="display:inline-flex;align-items:center;gap:7px;align-self:flex-start;background:#EEF3FE;color:#1D4ED8;font-size:12px;font-weight:800;padding:5px 13px;border-radius:999px">
                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                {{ auth()->user()->roleLabel() }}
            </span>
            <div style="font-size:12px;font-weight:800;letter-spacing:0.1em;color:#C65A0C">— PENJAMINAN MUTU INTERNAL · SIKLUS PPEPP</div>
            <div style="font-size:26px;font-weight:800;line-height:1.2;color:#0E1F33">Dashboard <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1E4699">SPMI</span></div>
            <div style="font-size:13.5px;color:#5B6B84">Universitas Islam Tazkia @if($tahunAkademik) · Tahun Akademik {{ $tahunAkademik->nama }} @endif</div>
        </div>
        @if($activePeriode)
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:13px 18px;display:flex;align-items:center;gap:12px">
            <span style="width:38px;height:38px;border-radius:10px;background:#FDEBDA;display:flex;align-items:center;justify-content:center;flex:none">
                <svg width="17" height="17" fill="none" stroke="#DD650F" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </span>
            <div style="display:flex;flex-direction:column;gap:1px">
                <span style="font-size:10.5px;font-weight:800;letter-spacing:0.08em;color:#8592A8">PERIODE AKTIF</span>
                <span style="font-size:13.5px;font-weight:800;color:#0E1F33">{{ $activePeriode->nama ?? 'Periode VMT' }}</span>
            </div>
        </div>
        @endif
    </div>

    {{-- ===== Perlu perhatian ===== --}}
    @if(count($alerts))
    <div style="background:#FFF8F1;border:1px solid #F3CBA4;border-radius:13px;padding:13px 18px;display:flex;gap:14px;align-items:center;flex-wrap:wrap">
        <span style="font-size:12px;font-weight:800;letter-spacing:0.06em;color:#B85607;flex:none">⚡ PERLU PERHATIAN</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;flex:1">
            @foreach($alerts as $al)
            <a href="{{ $al[3] }}" style="display:inline-flex;align-items:center;gap:7px;background:#fff;border:1px solid #F3CBA4;border-radius:999px;padding:6px 13px;font-size:12.5px;font-weight:700;color:#7A4A12;text-decoration:none"
               onmouseover="this.style.background='#FDEBDA'" onmouseout="this.style.background='#fff'">
                <b style="color:{{ $al[1] }}">{{ $al[0] }}</b> {{ $al[2] }} →
            </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ===== KPI cards ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px">
        @foreach($kpis as $k)
        <a href="{{ $k[4] }}" style="background:#fff;border:1px solid #E3E7F0;border-top:3px solid {{ $k[3] }};border-radius:13px;padding:15px 17px;display:flex;flex-direction:column;gap:5px;text-decoration:none;transition:box-shadow .15s"
           onmouseover="this.style.boxShadow='0 6px 18px rgba(23,40,74,0.08)'" onmouseout="this.style.boxShadow='none'">
            <span style="font-size:10.5px;font-weight:800;letter-spacing:0.08em;color:#8592A8">{{ strtoupper($k[0]) }}</span>
            <span style="font-size:28px;font-weight:800;line-height:1;color:#0E1F33">{{ $k[1] }}</span>
            <span style="font-size:12px;color:#8592A8">{{ $k[2] }}</span>
        </a>
        @endforeach
    </div>

    {{-- ===== PPEPP stepper ===== --}}
    <style>
        @media (max-width:600px){
            .ppepp-steps{flex-direction:column !important;align-items:stretch !important}
            .ppepp-step{flex:none !important;flex-direction:row !important;align-items:flex-start !important;gap:14px !important;padding-bottom:16px}
            .ppepp-step:last-child{padding-bottom:0}
            .ppepp-lh{display:none !important}
            .ppepp-lv{display:block !important}
            .ppepp-labels{align-items:flex-start !important;text-align:left !important;padding-top:4px}
        }
    </style>
    <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:18px 22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <span style="font-size:15px;font-weight:800;flex:1;color:#0E1F33">Siklus Penjaminan Mutu — PPEPP</span>
            <span style="font-size:11px;font-weight:800;color:#B85607;background:#FDEBDA;padding:4px 11px;border-radius:999px">Permendiktisaintek 39/2025</span>
        </div>
        <div class="ppepp-steps" style="display:flex;align-items:flex-start">
            @foreach($ppepp as $i => $p)
            @php
                // Posisi relatif tahap saat ini: sebelum=selesai, tepat=saat ini, sesudah=menunggu.
                $state = $i < $ppeppCur ? 'done' : ($i === $ppeppCur ? 'current' : 'wait');
                $sty = match($state) {
                    'done'    => ['#18A24D', '#fff', '#18A24D', '#0E1F33', 'Selesai', '#137A3A'],
                    'current' => ['#F5821F', '#fff', 'rgba(245,130,31,0.30)', '#0E1F33', 'Saat ini', '#C65A0C'],
                    default   => ['#fff', '#8592A8', '#E3E7F0', '#8592A8', 'Menunggu', '#94A3B8'],
                };
                $lineGreen = ($i <= $ppeppCur);        // garis KIRI (horizontal, desktop)
                $lineDownGreen = ($i < $ppeppCur);     // garis BAWAH (vertikal, mobile)
                $isLast = $i === count($ppepp) - 1;
            @endphp
            <div class="ppepp-step" style="flex:1;display:flex;flex-direction:column;align-items:center;gap:7px;position:relative">
                @if($i > 0)
                <div class="ppepp-lh" style="position:absolute;top:16px;left:-50%;width:100%;height:3px;background:{{ $lineGreen ? '#18A24D' : '#EDF0F5' }};z-index:0"></div>
                @endif
                @if(!$isLast)
                <div class="ppepp-lv" style="display:none;position:absolute;left:15px;top:34px;bottom:-2px;width:3px;background:{{ $lineDownGreen ? '#18A24D' : '#EDF0F5' }};z-index:0"></div>
                @endif
                <div style="width:34px;height:34px;flex:none;border-radius:50%;background:{{ $sty[0] }};color:{{ $sty[1] }};display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;position:relative;z-index:1;border:3px solid #fff;box-shadow:0 0 0 {{ $state === 'current' ? '4px' : '1.5px' }} {{ $sty[2] }}">
                    @if($state === 'done')<svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>@else{{ $i + 1 }}@endif
                </div>
                <div class="ppepp-labels" style="display:flex;flex-direction:column;align-items:center;gap:2px;text-align:center">
                    <span style="font-size:13px;font-weight:800;color:{{ $sty[3] }}">{{ $p[0] }}</span>
                    <span style="font-size:11px;color:#8592A8">{{ $p[1] }}</span>
                    <span style="font-size:10px;font-weight:800;letter-spacing:0.04em;text-transform:uppercase;color:{{ $sty[5] }}">{{ $sty[4] }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ===== Charts row ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:14px;align-items:stretch">

        {{-- Tren --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:18px;display:flex;flex-direction:column;gap:14px">
            <div style="display:flex;flex-direction:column;gap:2px">
                <div style="font-size:15px;font-weight:800;color:#0E1F33">Tren Capaian MONEV</div>
                <div style="font-size:12px;color:#8592A8">% indikator tercapai per periode evaluasi</div>
            </div>
            @if(count($trenLabels))
            <div style="flex:1;display:flex;align-items:flex-end;gap:12px;min-height:150px;padding:0 4px">
                @foreach($trenLabels as $idx => $lbl)
                @php $v = $trenTercapai[$idx] ?? 0; $h = round($v / $trenMax * 120) + 4; @endphp
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end">
                    <span style="font-size:12px;font-weight:800;color:{{ $v >= 75 ? '#137A3A' : ($v >= 50 ? '#B85607' : '#B3261E') }}">{{ $v }}%</span>
                    <div style="width:100%;max-width:52px;height:{{ $h }}px;background:{{ $v >= 75 ? '#18A24D' : ($v >= 50 ? '#F5821F' : '#E0574E') }};border-radius:8px 8px 3px 3px"></div>
                    <span style="font-size:10.5px;font-weight:700;color:#8592A8;text-align:center;line-height:1.3">{{ \Illuminate\Support\Str::limit($lbl, 12) }}</span>
                </div>
                @endforeach
            </div>
            @php $trNote = count($trenTercapai) >= 2 ? (($trenTercapai[array_key_last($trenTercapai)] - $trenTercapai[0]) >= 0 ? 'Naik '.($trenTercapai[array_key_last($trenTercapai)] - $trenTercapai[0]).' poin dari periode awal.' : 'Turun '.abs($trenTercapai[array_key_last($trenTercapai)] - $trenTercapai[0]).' poin dari periode awal.') : 'Perlu ≥2 periode untuk melihat tren.'; @endphp
            <div style="font-size:12px;color:#5B6B84;border-top:1px solid #EEF1F7;padding-top:10px;line-height:1.5">{{ $trNote }}</div>
            @else
            <div style="flex:1;display:flex;align-items:center;justify-content:center;min-height:150px;font-size:13px;color:#8592A8">Belum ada periode MONEV.</div>
            @endif
        </div>

        {{-- Capaian MONEV donut --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:18px;display:flex;flex-direction:column;gap:14px">
            <div style="display:flex;flex-direction:column;gap:2px">
                <div style="font-size:15px;font-weight:800;color:#0E1F33">Capaian MONEV Institusi</div>
                <div style="font-size:12px;color:#8592A8">{{ $monevPeriodeAktif?->nama ?? 'Periode aktif —' }} · {{ $capTotal }} indikator</div>
            </div>
            <div style="display:flex;align-items:center;gap:18px;flex:1;flex-wrap:wrap">
                <div style="width:124px;height:124px;border-radius:50%;flex:none;background:conic-gradient({{ $capGrad }});display:flex;align-items:center;justify-content:center">
                    <div style="width:86px;height:86px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center">
                        <span style="font-size:21px;font-weight:800;color:#137A3A">{{ $capOkPct }}%</span>
                        <span style="font-size:10.5px;color:#8592A8">tercapai</span>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:7px;flex:1;min-width:140px">
                    @foreach($capColors as $k => $col)
                    <div style="display:flex;align-items:center;gap:8px;font-size:12.5px"><span style="width:9px;height:9px;border-radius:3px;background:{{ $col }};flex:none"></span><span style="flex:1;color:#44536E">{{ $capLabels[$k] }}</span><b style="color:#0E1F33">{{ $monevInstChart[$k] ?? 0 }}</b></div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Temuan --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:18px;display:flex;flex-direction:column;gap:14px">
            <div style="display:flex;align-items:flex-start;gap:10px">
                <div style="display:flex;flex-direction:column;gap:2px;flex:1">
                    <div style="font-size:15px;font-weight:800;color:#0E1F33">Temuan Audit per Kategori</div>
                    <div style="font-size:12px;color:#8592A8">Total {{ $temTotal }} temuan · AMI</div>
                </div>
                <a href="{{ route('ami.temuan.index') }}" style="font-size:12px;font-weight:800;flex:none;color:#1D4ED8;text-decoration:none">Detail →</a>
            </div>
            <div style="display:flex;flex-direction:column;gap:11px;flex:1;justify-content:center">
                @foreach($temColors as $k => $tc)
                @php $cnt = $temuanInstChart[$k] ?? 0; $w = round($cnt / $temMax * 100); @endphp
                <div style="display:flex;align-items:center;gap:10px">
                    <span style="width:80px;flex:none;font-size:12px;font-weight:700;color:#44536E">{{ $tc[0] }}</span>
                    <div style="flex:1;height:10px;border-radius:999px;background:#EDF0F5;overflow:hidden"><div style="width:{{ $w }}%;height:100%;background:{{ $tc[1] }}"></div></div>
                    <b style="width:26px;text-align:right;font-size:12.5px;color:#0E1F33">{{ $cnt }}</b>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ===== Bottom row ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px;align-items:start">

        {{-- Rantai perencanaan --}}
        <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;overflow:hidden">
            <div style="display:flex;flex-direction:column;gap:2px;padding:16px 18px;border-bottom:1px solid #EEF1F7">
                <span style="font-size:15px;font-weight:800;color:#0E1F33">Rantai Perencanaan Aktif</span>
                <span style="font-size:12px;color:#8592A8">Visi-Misi → RIP → Renstra → Renop</span>
            </div>
            <div style="display:flex;flex-direction:column">
                @foreach($chain as $c)
                <div style="display:flex;gap:12px;align-items:center;padding:13px 18px;{{ !$loop->last ? 'border-bottom:1px solid #F3F5F9;' : '' }}">
                    <span style="width:56px;flex:none;font-size:10.5px;font-weight:800;color:{{ $c[3] }};background:{{ $c[4] }};padding:5px 0;border-radius:8px;text-align:center">{{ $c[0] }}</span>
                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:1px">
                        <span style="font-size:13px;font-weight:800;line-height:1.35;color:#0E1F33;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $c[1] ?? 'Belum ditetapkan' }}</span>
                        <span style="font-size:11.5px;color:#8592A8">{{ $c[2] }}</span>
                    </div>
                    @if($c[5])
                    <span style="font-size:10.5px;font-weight:800;color:#137A3A;background:#E1F5E8;padding:3px 10px;border-radius:999px;flex:none">AKTIF</span>
                    @else
                    <span style="font-size:10.5px;font-weight:800;color:#8592A8;background:#F1F5F9;padding:3px 10px;border-radius:999px;flex:none">KOSONG</span>
                    @endif
                </div>
                @endforeach
            </div>
        </div>

        {{-- Roadmap + Sasaran --}}
        <div style="display:flex;flex-direction:column;gap:14px">
            <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:16px 18px;display:flex;flex-direction:column;gap:12px">
                <div style="display:flex;flex-direction:column;gap:2px">
                    <span style="font-size:15px;font-weight:800;color:#0E1F33">Status Roadmap Strategis</span>
                    <span style="font-size:12px;color:#8592A8">{{ $totalRoadmap }} inisiatif @if($renstraAktif)· {{ $renstraAktif->tahun_awal }}–{{ $renstraAktif->tahun_akhir }}@endif</span>
                </div>
                <div style="display:flex;flex-direction:column;gap:10px">
                    @foreach($rmBars as $rm)
                    @php $w = $totalRoadmap > 0 ? round($rm[1] / $totalRoadmap * 100) : 0; @endphp
                    <div style="display:flex;align-items:center;gap:10px">
                        <span style="width:96px;flex:none;font-size:12px;font-weight:700;color:#44536E">{{ $rm[0] }}</span>
                        <div style="flex:1;height:8px;border-radius:999px;background:#EDF0F5;overflow:hidden"><div style="width:{{ $w }}%;height:100%;background:{{ $rm[2] }}"></div></div>
                        <b style="width:20px;text-align:right;font-size:12.5px;color:#0E1F33">{{ $rm[1] }}</b>
                    </div>
                    @endforeach
                </div>
                @if(($roadmapStats['belum_dimulai'] ?? 0) > 0)
                <div style="font-size:12px;color:#B85607;font-weight:700;background:#FFF8F1;border:1px solid #F3CBA4;border-radius:9px;padding:8px 12px">⚠ {{ $roadmapStats['belum_dimulai'] }} inisiatif belum dimulai.</div>
                @endif
            </div>

            <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:16px 18px;display:flex;flex-direction:column;gap:10px">
                <span style="font-size:15px;font-weight:800;color:#0E1F33">Sasaran Mutu</span>
                <div style="display:flex;align-items:center;gap:22px">
                    <div style="display:flex;flex-direction:column"><span style="font-size:28px;font-weight:800;line-height:1;color:#1A4F8A">{{ $totalSasaranMutu }}</span><span style="font-size:12px;color:#8592A8">total sasaran</span></div>
                    <div style="display:flex;flex-direction:column"><span style="font-size:28px;font-weight:800;line-height:1;color:{{ $overdueCount > 0 ? '#B3261E' : '#137A3A' }}">{{ $overdueCount }}</span><span style="font-size:12px;color:#8592A8">lewat target</span></div>
                    <div style="flex:1"></div>
                    <a href="{{ route('mutu.sasaran.index') }}" style="font-size:12.5px;font-weight:800;color:#1D4ED8;text-decoration:none">Kelola →</a>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Quick actions ===== --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px">
        @foreach($quick as $qk)
        <a href="{{ $qk[4] }}" style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:15px 17px;display:flex;align-items:center;gap:12px;text-decoration:none;transition:box-shadow .15s,border-color .15s"
           onmouseover="this.style.boxShadow='0 6px 18px rgba(23,40,74,0.08)';this.style.borderColor='#C9D7F5'" onmouseout="this.style.boxShadow='none';this.style.borderColor='#E3E7F0'">
            <span style="width:38px;height:38px;border-radius:10px;background:{{ $qk[1] }};display:flex;align-items:center;justify-content:center;font-size:16px;flex:none">{{ $qk[0] }}</span>
            <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:1px">
                <span style="font-size:13.5px;font-weight:800;color:#0E1F33">{{ $qk[2] }}</span>
                <span style="font-size:11.5px;color:#8592A8">{{ $qk[3] }}</span>
            </div>
            <span style="color:#8592A8;font-size:15px">›</span>
        </a>
        @endforeach
    </div>

</div>
</div>
