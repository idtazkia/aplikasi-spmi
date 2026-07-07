<div class="w-full">
@section('title', 'Dashboard')
    @php
        $statCards = [
            ['l' => 'Unit Kerja',    'v' => $stats['unit_kerja'],   's' => 'fakultas & prodi',     'c' => '#1A4F8A'],
            ['l' => 'Standar Mutu',  'v' => $stats['standar_mutu'], 's' => 'SN-Dikti & internal',  'c' => '#1F7A7A'],
            ['l' => 'Sasaran Mutu',  'v' => $totalSasaranMutu,      's' => $overdueCount.' lewat target', 'c' => '#F47920'],
            ['l' => 'IKU Renstra',   'v' => $stats['iku_total'],    's' => 'indikator kinerja',    'c' => '#2B8759'],
            ['l' => 'Inisiatif',     'v' => $totalRoadmap,          's' => 'roadmap strategis',    'c' => '#6B4EA8'],
        ];
        $ppepp = [
            ['Penetapan',    'Standar & dokumen mutu',      $stats['standar_mutu'] > 0],
            ['Pelaksanaan',  'Sasaran mutu & IKU berjalan', $totalSasaranMutu > 0],
            ['Evaluasi',     'Monev & AMI',                 true],
            ['Pengendalian', 'RTM & tindak lanjut',         true],
            ['Peningkatan',  'Continuous improvement',      true],
        ];
    @endphp

    {{-- ===== Page head ===== --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <div class="mb-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background:#EEF2F9;color:#1A4F8A;border:1px solid #D7E3FA;">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    {{ auth()->user()->roleLabel() }}
                </span>
            </div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Penjaminan Mutu Internal · Siklus PPEPP
            </span>
            <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Dashboard <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">SPMI</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">
                Universitas Islam Tazkia
                @if($tahunAkademik) · Tahun Akademik {{ $tahunAkademik->nama }} @endif
            </p>
        </div>
        @if($activePeriode)
        <div class="inline-flex items-center gap-3 px-4 py-2.5 rounded-xl bg-white" style="border:1px solid #E4E2DB;">
            <div class="w-8 h-8 rounded-lg grid place-items-center" style="background:#FEF1E6;color:#DD650F;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <div>
                <div class="text-[10px] uppercase tracking-wider font-semibold" style="color:#8594A6;">Periode Aktif</div>
                <div class="text-sm font-semibold" style="color:#0E1F33;">{{ $activePeriode->nama ?? 'Periode VMT' }}</div>
            </div>
        </div>
        @endif
    </div>

    {{-- ===== Stat cards ===== --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3.5 mb-6">
        @foreach($statCards as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['l'] }}</div>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['v'] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#8594A6;">{{ $st['s'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- ===== PPEPP cycle ===== --}}
    <div class="bg-white rounded-xl p-5 mb-6" style="border:1px solid #E4E2DB;">
        <div class="flex justify-between items-center mb-5">
            <span class="text-sm font-semibold" style="color:#0E1F33;">Siklus Penjaminan Mutu — PPEPP</span>
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full" style="color:#DD650F;background:#FEF1E6;">Permendiktisaintek 39/2025</span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 relative">
            @foreach($ppepp as $i => $p)
            <div class="flex flex-col items-center text-center gap-2 relative">
                @if(!$loop->last)
                <span class="hidden md:block absolute h-0.5" style="top:19px;left:50%;width:100%;background:{{ $p[2] ? '#2B8759' : '#EEECE4' }};z-index:0;"></span>
                @endif
                <div class="w-10 h-10 rounded-full grid place-items-center relative z-10 font-bold text-sm"
                     style="{{ $p[2] ? 'background:#2B8759;color:#fff;border:2px solid #2B8759;' : 'background:#fff;color:#8594A6;border:2px solid #E4E2DB;' }}">
                    @if($p[2])
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
                    @else {{ $i + 1 }} @endif
                </div>
                <div>
                    <div class="text-xs font-semibold" style="color:#0E1F33;">{{ $p[0] }}</div>
                    <div class="text-[10.5px] mt-0.5" style="color:#8594A6;">{{ $p[1] }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ===== Tren capaian MONEV antar-periode ===== --}}
    <div class="bg-white rounded-xl p-5 mb-6" style="border:1px solid #E4E2DB;" wire:ignore
         x-data="trenMonevChart({ labels: @js($trenLabels), tercapai: @js($trenTercapai), rata: @js($trenRata) })">
        <div class="flex items-start justify-between gap-3 flex-wrap mb-3">
            <div>
                <h3 class="text-[15px] font-semibold" style="color:#0E1F33;">Tren Capaian MONEV Antar-Periode</h3>
                <p class="text-xs mt-0.5" style="color:#5B6B7E;">Persentase indikator tercapai &amp; rata-rata capaian per periode evaluasi</p>
            </div>
        </div>
        @if(count($trenLabels) > 0)
        <div class="relative" style="height:260px"><canvas x-ref="cTren"></canvas></div>
        @else
        <div class="flex items-center justify-center text-sm" style="height:200px;color:#8594A6">Belum ada periode MONEV untuk ditampilkan.</div>
        @endif
    </div>

    {{-- ===== Grafik institusi ===== --}}
    @php
        $roadmapVals = [$roadmapStats['berjalan'] ?? 0, $roadmapStats['selesai'] ?? 0, $roadmapStats['belum_dimulai'] ?? 0, ($roadmapStats['ditunda'] ?? 0) + ($roadmapStats['dibatalkan'] ?? 0)];
        $monevInstTotal = array_sum($monevInstChart);
        $temuanInstTotal = array_sum($temuanInstChart);
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6" wire:ignore
         x-data="instChartsData({ roadmap: @js($roadmapVals), capaian: @js(array_values($monevInstChart)), temuan: @js(array_values($temuanInstChart)) })">
        <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
            <h3 class="text-sm font-bold text-slate-700 mb-1">Status Roadmap Strategis</h3>
            <p class="text-[11px] mb-3" style="color:#8594A6">{{ $totalRoadmap }} inisiatif</p>
            @if($totalRoadmap > 0)
            <div class="relative" style="height:185px"><canvas x-ref="cRoadmap"></canvas></div>
            @else
            <div class="flex items-center justify-center text-xs" style="height:185px;color:#8594A6">Belum ada inisiatif roadmap.</div>
            @endif
        </div>
        <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
            <h3 class="text-sm font-bold text-slate-700 mb-1">Capaian MONEV Institusi</h3>
            <p class="text-[11px] mb-3" style="color:#8594A6">Periode {{ $monevPeriodeAktif?->nama ?? 'aktif (—)' }}</p>
            @if($monevInstTotal > 0)
            <div class="relative" style="height:185px"><canvas x-ref="cCapaian"></canvas></div>
            @else
            <div class="flex items-center justify-center text-xs" style="height:185px;color:#8594A6">Belum ada data MONEV.</div>
            @endif
        </div>
        <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
            <h3 class="text-sm font-bold text-slate-700 mb-1">Temuan Audit per Kategori</h3>
            <p class="text-[11px] mb-3" style="color:#8594A6">Total {{ $temuanInstTotal }} temuan</p>
            @if($temuanInstTotal > 0)
            <div class="relative" style="height:185px"><canvas x-ref="cTemuan"></canvas></div>
            @else
            <div class="flex items-center justify-center text-xs" style="height:185px;color:#8594A6">Belum ada temuan audit.</div>
            @endif
        </div>
    </div>

    {{-- ===== Planning chain + side panels ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Planning chain --}}
        <div class="lg:col-span-2 bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <div class="px-5 py-4" style="border-bottom:1px solid #EEECE4;">
                <h3 class="text-[15px] font-semibold" style="color:#0E1F33;">Rantai Perencanaan Aktif</h3>
                <p class="text-xs mt-0.5" style="color:#5B6B7E;">Visi-Misi → RIP → Renstra → Renop</p>
            </div>
            <div>
                @php
                    $chain = [
                        ['RIP', $ripAktif?->judul ?? $ripAktif?->nama, $faseAktif ? ('Fase aktif: '.($faseAktif->nama ?? '-')) : 'Rencana Induk Pengembangan', '#1A4F8A', '#EAF0F7'],
                        ['Renstra', $renstraAktif?->judul ?? $renstraAktif?->nama, $renstraAktif ? ($stats['iku_total'].' IKU · '.$totalRoadmap.' inisiatif') : 'Rencana Strategis', '#1F7A7A', '#E1F0EF'],
                        ['Renop', $renopAktif?->judul ?? $renopAktif?->nama, $totalSasaranMutu.' sasaran mutu', '#F47920', '#FEF1E6'],
                    ];
                @endphp
                @foreach($chain as $c)
                <div class="flex items-center gap-3.5 px-5 py-3.5" style="{{ !$loop->first ? 'border-top:1px solid #EEECE4;' : '' }}">
                    <div class="w-9 h-9 rounded-lg grid place-items-center flex-shrink-0 text-[11px] font-bold" style="background:{{ $c[4] }};color:{{ $c[3] }};">
                        {{ $c[0] }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-semibold truncate" style="color:#0E1F33;">{{ $c[1] ?? 'Belum ditetapkan' }}</div>
                        <div class="text-xs mt-0.5" style="color:#5B6B7E;">{{ $c[2] }}</div>
                    </div>
                    @if($c[1])
                        <span class="text-[10px] font-bold uppercase tracking-wide px-2 py-1 rounded-full" style="color:#2B8759;background:#E6F3EC;">Aktif</span>
                    @else
                        <span class="text-[10px] font-bold uppercase tracking-wide px-2 py-1 rounded-full" style="color:#8594A6;background:#F2EFE7;">Kosong</span>
                    @endif
                </div>
                @endforeach
            </div>
        </div>

        {{-- Side: roadmap + sasaran --}}
        <div class="space-y-5">
            {{-- Roadmap status --}}
            <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
                <div class="px-5 py-4" style="border-bottom:1px solid #EEECE4;">
                    <h3 class="text-[15px] font-semibold" style="color:#0E1F33;">Status Roadmap</h3>
                    <p class="text-xs mt-0.5" style="color:#5B6B7E;">{{ $totalRoadmap }} inisiatif strategis</p>
                </div>
                <div class="p-5 space-y-3">
                    @php
                        $rmMap = [
                            ['Berjalan', $roadmapStats['berjalan'] ?? 0, '#F47920'],
                            ['Selesai', $roadmapStats['selesai'] ?? 0, '#2B8759'],
                            ['Belum dimulai', $roadmapStats['belum_dimulai'] ?? 0, '#8594A6'],
                            ['Ditunda', $roadmapStats['ditunda'] ?? 0, '#B07A0C'],
                        ];
                    @endphp
                    @foreach($rmMap as $rm)
                    <div>
                        <div class="flex justify-between items-center text-xs mb-1">
                            <span style="color:#0E1F33;font-weight:500;">{{ $rm[0] }}</span>
                            <span class="font-mono font-semibold" style="color:#5B6B7E;">{{ $rm[1] }}</span>
                        </div>
                        <div class="h-1.5 rounded-full overflow-hidden" style="background:#EEECE4;">
                            <span class="block h-full rounded-full" style="width:{{ $totalRoadmap > 0 ? round($rm[1]/$totalRoadmap*100) : 0 }}%;background:{{ $rm[2] }};"></span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Sasaran mutu --}}
            <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
                <h3 class="text-[15px] font-semibold" style="color:#0E1F33;">Sasaran Mutu</h3>
                <div class="flex items-end gap-4 mt-3">
                    <div>
                        <div class="text-3xl font-semibold font-mono leading-none" style="color:#1A4F8A;">{{ $totalSasaranMutu }}</div>
                        <div class="text-[11px] mt-1" style="color:#8594A6;">total sasaran</div>
                    </div>
                    <div class="flex-1"></div>
                    <div class="text-right">
                        <div class="text-3xl font-semibold font-mono leading-none" style="color:{{ $overdueCount > 0 ? '#C0392B' : '#2B8759' }};">{{ $overdueCount }}</div>
                        <div class="text-[11px] mt-1" style="color:#8594A6;">lewat target</div>
                    </div>
                </div>
                <a href="{{ route('mutu.sasaran.index') }}" class="mt-4 inline-flex items-center gap-1 text-xs font-semibold" style="color:#1A4F8A;">
                    Kelola sasaran mutu
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>

    {{-- ===== Quick links ===== --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mt-6">
        @php
            $links = [
                ['Audit Mutu Internal', 'ami.temuan.index', '#1A4F8A', '#EAF0F7', 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                ['Akreditasi & LKPS', 'akreditasi.prediksi', '#2B8759', '#E6F3EC', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['Monev & Survei', 'monev.pelaksanaan.index', '#F47920', '#FEF1E6', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2'],
                ['Laporan SPMI', 'reports.center', '#6B4EA8', '#EFEAF7', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ];
        @endphp
        @foreach($links as $lk)
        <a href="{{ route($lk[1]) }}" class="bg-white rounded-xl p-4 flex items-center gap-3 transition hover:shadow-sm" style="border:1px solid #E4E2DB;"
           onmouseover="this.style.borderColor='{{ $lk[2] }}'" onmouseout="this.style.borderColor='#E4E2DB'">
            <div class="w-9 h-9 rounded-lg grid place-items-center flex-shrink-0" style="background:{{ $lk[3] }};color:{{ $lk[2] }};">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $lk[4] }}"/></svg>
            </div>
            <span class="text-sm font-semibold" style="color:#0E1F33;">{{ $lk[0] }}</span>
        </a>
        @endforeach
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    function trenMonevChart(data) {
        return {
            chart: null,
            init() {
                const start = () => { if (!window.Chart) return setTimeout(start, 60); this.draw(); };
                start();
            },
            draw() {
                if (!this.$refs.cTren) return;
                this.chart = new Chart(this.$refs.cTren, {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: [
                            { label: '% Indikator Tercapai', data: data.tercapai, borderColor: '#1A4F8A', backgroundColor: 'rgba(26,79,138,.08)',
                              borderWidth: 2.5, tension: .35, fill: true, pointRadius: 4, pointBackgroundColor: '#1A4F8A' },
                            { label: 'Rata-rata Capaian (%)', data: data.rata, borderColor: '#F47920', backgroundColor: 'rgba(244,121,32,.06)',
                              borderWidth: 2.5, tension: .35, fill: false, pointRadius: 4, pointBackgroundColor: '#F47920', borderDash: [5, 4] },
                        ]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 }, color: '#5B6B7E', padding: 12 } } },
                        scales: {
                            y: { beginAtZero: true, suggestedMax: 100, ticks: { color: '#8594A6', font: { size: 10 }, callback: v => v + '%' }, grid: { color: '#EEECE4' } },
                            x: { ticks: { color: '#5B6B7E', font: { size: 10 } }, grid: { display: false } }
                        }
                    }
                });
            },
        };
    }

    function instChartsData(data) {
        return {
            charts: [],
            init() {
                const start = () => { if (!window.Chart) return setTimeout(start, 60); this.draw(); };
                start();
            },
            donut(ref, labels, values, colors) {
                if (!this.$refs[ref]) return;
                this.charts.push(new Chart(this.$refs[ref], {
                    type: 'doughnut',
                    data: { labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '62%',
                        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 }, color: '#5B6B7E', padding: 10 } } } }
                }));
            },
            draw() {
                this.donut('cRoadmap', ['Berjalan', 'Selesai', 'Belum dimulai', 'Ditunda/Batal'], data.roadmap, ['#F47920', '#2B8759', '#8594A6', '#B07A0C']);
                this.donut('cCapaian', ['Memenuhi', 'Melampaui', 'Belum Memenuhi', 'Menyimpang', 'Belum Dinilai'], data.capaian, ['#16a34a', '#0d9488', '#f07820', '#dc2626', '#94a3b8']);
                if (this.$refs.cTemuan) {
                    this.charts.push(new Chart(this.$refs.cTemuan, {
                        type: 'bar',
                        data: { labels: ['KTS Major', 'KTS Minor', 'Observasi', 'AoC', 'OfI'],
                            datasets: [{ data: data.temuan, backgroundColor: ['#dc2626', '#f07820', '#0891b2', '#7c3aed', '#16a34a'], borderRadius: 5, maxBarThickness: 38 }] },
                        options: { responsive: true, maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: { y: { beginAtZero: true, ticks: { precision: 0, color: '#8594A6', font: { size: 10 } }, grid: { color: '#EEECE4' } },
                                      x: { ticks: { color: '#5B6B7E', font: { size: 10 } }, grid: { display: false } } } }
                    }));
                }
            },
        };
    }
</script>
@endpush
