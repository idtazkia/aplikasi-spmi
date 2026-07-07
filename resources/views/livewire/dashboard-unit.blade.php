<div class="w-full">
    @section('title', 'Dashboard Unit')

    {{-- Header --}}
    <div class="mb-6">
        <div class="mb-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background:#EEF2F9;color:#1A4F8A;border:1px solid #D7E3FA;">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                {{ auth()->user()->roleLabel() }}
            </span>
        </div>
        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
            <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
            Penjaminan Mutu Unit
        </span>
        <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
            Dashboard <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">{{ $unit?->nama_unit ?? 'Unit' }}</span>
        </h1>
        <p class="text-sm mt-1" style="color:#5B6B7E;">Ringkasan mutu, MONEV, dan tindak lanjut untuk unit Anda.</p>
    </div>

    {{-- Kartu info --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
        @php $monevPct = $stats['indikator_wajib'] > 0 ? round($stats['monev_terisi'] / $stats['indikator_wajib'] * 100) : 0; @endphp
        @foreach([
            ['label' => 'Indikator Wajib MONEV', 'val' => $stats['indikator_wajib'], 'c' => '#1A4F8A', 'sub' => 'PIC unit ini'],
            ['label' => 'MONEV Terisi',          'val' => $stats['monev_terisi'],    'c' => '#2B8759', 'sub' => $monevPct.'% periode aktif'],
            ['label' => 'Temuan Terbuka',         'val' => $stats['temuan_open'],     'c' => '#F47920', 'sub' => 'belum closed'],
            ['label' => 'RTL Overdue',            'val' => $stats['rtl_overdue'],     'c' => '#dc2626', 'sub' => 'lewat target'],
        ] as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#8594A6;">{{ $st['sub'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Akreditasi prodi (bila ada) --}}
    @if($prodi)
    <div class="bg-white rounded-xl p-5 mb-5" style="border:1px solid #E4E2DB;">
        <div class="flex flex-wrap items-center gap-4">
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">Akreditasi Prodi</div>
                <div class="text-sm font-semibold mt-0.5" style="color:#0E1F33;">{{ $prodi->peringkatAkreditasi() ?? 'Belum ada SK' }}</div>
            </div>
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">Lembaga</div>
                <div class="text-sm mt-0.5" style="color:#0E1F33;">{{ $prodi->instrument?->lembaga ?? '—' }}</div>
            </div>
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">Berlaku s.d.</div>
                <div class="text-sm mt-0.5 {{ $prodi->isAkreditasiExpiringSoon() ? 'text-orange-600 font-semibold' : '' }}" style="color:#0E1F33;">
                    {{ optional($prodi->akreditasiBerlakuSampai())->translatedFormat('d M Y') ?? '—' }}
                    @if($prodi->isAkreditasiExpiringSoon()) ⚠️ @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Grafik ringkas --}}
    @php
        $monevTotalIsi = $monevTerisi + $monevBelumIsi;
        $capaianTotal = array_sum($monevChart);
        $temuanTotal = array_sum($temuanKategori);
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-5" wire:ignore
         x-data="unitCharts({
            monevDone: {{ $monevTerisi }}, monevBelum: {{ $monevBelumIsi }},
            capaian: @js(array_values($monevChart)),
            temuan: @js(array_values($temuanKategori)),
         })">
        {{-- Kelengkapan MONEV --}}
        <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
            <h3 class="text-sm font-bold text-slate-700 mb-1">Kelengkapan MONEV</h3>
            <p class="text-[11px] mb-3" style="color:#8594A6">Periode {{ $monevPeriode?->nama ?? 'aktif (—)' }}</p>
            @if($monevTotalIsi > 0)
            <div class="relative" style="height:180px"><canvas x-ref="cMonev"></canvas></div>
            <p class="text-center text-xs mt-2" style="color:#5B6B7E"><strong style="color:#16a34a">{{ $monevTerisi }}</strong> terisi dari {{ $monevTotalIsi }} indikator wajib</p>
            @else
            <div class="flex items-center justify-center text-xs" style="height:180px;color:#8594A6">Belum ada indikator wajib / periode aktif.</div>
            @endif
        </div>

        {{-- Capaian MONEV --}}
        <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
            <h3 class="text-sm font-bold text-slate-700 mb-1">Capaian MONEV</h3>
            <p class="text-[11px] mb-3" style="color:#8594A6">Distribusi hasil evaluasi</p>
            @if($capaianTotal > 0)
            <div class="relative" style="height:180px"><canvas x-ref="cCapaian"></canvas></div>
            @else
            <div class="flex items-center justify-center text-xs" style="height:180px;color:#8594A6">Belum ada data capaian.</div>
            @endif
        </div>

        {{-- Temuan per kategori --}}
        <div class="bg-white rounded-xl p-5" style="border:1px solid #E4E2DB;">
            <h3 class="text-sm font-bold text-slate-700 mb-1">Temuan Audit per Kategori</h3>
            <p class="text-[11px] mb-3" style="color:#8594A6">Total {{ $temuanTotal }} temuan</p>
            @if($temuanTotal > 0)
            <div class="relative" style="height:180px"><canvas x-ref="cTemuan"></canvas></div>
            @else
            <div class="flex items-center justify-center text-xs" style="height:180px;color:#8594A6">Belum ada temuan audit.</div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Temuan unit --}}
        <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <div class="px-5 py-4 flex items-center justify-between" style="border-bottom:1px solid #EEECE4;">
                <h3 class="text-sm font-semibold text-slate-700">Temuan Audit Unit</h3>
                <a href="{{ route('ami.temuan.index') }}" class="text-xs font-semibold" style="color:#2451a8;">Tindak Lanjut →</a>
            </div>
            <div class="divide-y" style="border-color:#EEECE4;">
                @forelse($temuanUnit->sortByDesc('id')->take(6) as $t)
                <a href="{{ route('ami.temuan.show', $t) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-slate-800 truncate"><span class="font-mono text-xs text-slate-500">{{ $t->kode_temuan }}</span> · {{ $t->kategoriLabel() }}</div>
                        <div class="text-xs text-slate-400 truncate">{{ \Illuminate\Support\Str::limit($t->deskripsi_temuan, 50) }}</div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold flex-shrink-0" style="background:{{ $t->status_tindak_lanjut === 'closed' ? '#dcfce7' : '#fff4ec' }};color:{{ $t->status_tindak_lanjut === 'closed' ? '#15803d' : '#c2410c' }};">{{ ucfirst(str_replace('_',' ',$t->status_tindak_lanjut)) }}</span>
                </a>
                @empty
                <p class="px-5 py-8 text-center text-sm text-slate-400">Belum ada temuan audit untuk unit ini.</p>
                @endforelse
            </div>
        </div>

        {{-- RTL unit --}}
        <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <div class="px-5 py-4" style="border-bottom:1px solid #EEECE4;">
                <h3 class="text-sm font-semibold text-slate-700">Rencana Tindak Lanjut (RTL)</h3>
            </div>
            <div class="divide-y" style="border-color:#EEECE4;">
                @forelse($rtlUnit->sortByDesc('id')->take(6) as $r)
                <div class="flex items-center justify-between gap-3 px-5 py-3">
                    <div class="min-w-0">
                        <div class="text-sm text-slate-700 truncate">{{ \Illuminate\Support\Str::limit($r->rencana_tindak_lanjut, 55) }}</div>
                        <div class="text-xs {{ $r->isOverdue() ? 'text-red-600 font-semibold' : 'text-slate-400' }}">Target: {{ $r->target_selesai?->translatedFormat('d M Y') ?? '-' }} @if($r->isOverdue()) (overdue) @endif</div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold flex-shrink-0" style="background:{{ $r->statusColor()[1] }};color:{{ $r->statusColor()[2] }};">{{ $r->statusLabel() }}</span>
                </div>
                @empty
                <p class="px-5 py-8 text-center text-sm text-slate-400">Belum ada RTL untuk unit ini.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    function unitCharts(data) {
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
                this.donut('cMonev', ['Terisi', 'Belum'], [data.monevDone, data.monevBelum], ['#16a34a', '#E4E2DB']);
                this.donut('cCapaian', ['Memenuhi', 'Melampaui', 'Belum Memenuhi', 'Menyimpang', 'Belum Dinilai'], data.capaian, ['#16a34a', '#0d9488', '#f07820', '#dc2626', '#94a3b8']);
                if (this.$refs.cTemuan) {
                    this.charts.push(new Chart(this.$refs.cTemuan, {
                        type: 'bar',
                        data: {
                            labels: ['KTS Major', 'KTS Minor', 'Observasi', 'AoC', 'OfI'],
                            datasets: [{ data: data.temuan, backgroundColor: ['#dc2626', '#f07820', '#0891b2', '#7c3aed', '#16a34a'], borderRadius: 5, maxBarThickness: 38 }]
                        },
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
