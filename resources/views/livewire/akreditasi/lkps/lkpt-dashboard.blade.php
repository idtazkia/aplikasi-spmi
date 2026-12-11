<div class="w-full" wire:loading.class="opacity-60">
    {{-- Page head --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Akreditasi · Kinerja Perguruan Tinggi
            </span>
            <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Dashboard <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">LKPT</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Laporan Kinerja Perguruan Tinggi · BAN-PT IAPT 4.0 · TS {{ $tsLabel }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="ts" class="px-3 py-2 rounded-lg text-sm bg-white" style="border:1px solid #E4E2DB;color:#0E1F33;">
                @foreach($tahunOptions as $t)
                    <option value="{{ $t->tahun_mulai }}">TS {{ $t->nama }}</option>
                @endforeach
            </select>
            <a href="{{ route('akreditasi.lkpt-export', ['ts' => $ts]) }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-white transition" style="background:#2B8759;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Unduh Excel (.xlsx)
            </a>
        </div>
    </div>

    {{-- Stat cards --}}
    @php
        $pctAuto = $totalTabel ? round($autoCount / $totalTabel * 100) : 0;
        $pctTarget = ($capaian['ready'] ?? false) && $capaian['total'] ? round($capaian['tercapai'] / $capaian['total'] * 100) : null;
        $lkptStats = [
            ['l' => 'Total Tabel LKPT', 'v' => $totalTabel, 's' => 'BAN-PT IAPT 4.0', 'c' => '#1A4F8A'],
            ['l' => 'Terisi Otomatis', 'v' => $autoCount, 's' => 'Feeder/SISTER/SPMB/Tracer', 'c' => '#2B8759'],
            ['l' => 'Input Manual', 'v' => $manualCount, 's' => 'template tersedia di Excel', 'c' => '#F47920'],
            ['l' => 'Indikator Tercapai', 'v' => $pctTarget !== null ? $pctTarget.'%' : '—', 's' => $capaian['ready'] ? $capaian['tercapai'].' / '.$capaian['total'].' indikator IAPT' : 'belum dihitung', 'c' => '#6B4EA8'],
        ];
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-3.5">
        @foreach($lkptStats as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['l'] }}</div>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['v'] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#8594A6;">{{ $st['s'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Bar kelengkapan data otomatis --}}
    <div class="bg-white rounded-xl border border-[#E4E2DB] p-4 mb-6">
        <div class="flex items-center justify-between text-xs mb-2">
            <span class="font-medium text-slate-600">Kelengkapan Data Otomatis</span>
            <span class="text-slate-500">{{ $autoCount }} dari {{ $totalTabel }} tabel ({{ $pctAuto }}%)</span>
        </div>
        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden flex">
            <div class="h-full bg-green-500" style="width:{{ $pctAuto }}%"></div>
            <div class="h-full bg-amber-300" style="width:{{ 100 - $pctAuto }}%"></div>
        </div>
    </div>

    {{-- Chart ringkas institusi --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
        {{-- Tren Mahasiswa --}}
        @php $mhsMax = max(1, collect($chartMhs)->flatMap(fn($s)=>[$s['pendaftar'],$s['diterima'],$s['aktif']])->max()); @endphp
        <div class="bg-white rounded-xl border border-[#E4E2DB] p-5">
            <h3 class="text-sm font-semibold text-slate-700 mb-1">Tren Mahasiswa (Institusi)</h3>
            <div class="flex items-center gap-4 text-[11px] text-slate-500 mb-4">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#c7d2fe"></span>Pendaftar</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#6366f1"></span>Diterima</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#1e3a8a"></span>Aktif</span>
            </div>
            <div class="flex items-end gap-3 h-44">
                @foreach($chartMhs as $s)
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <div class="flex items-end justify-center gap-1 w-full h-full">
                        @foreach([['pendaftar','#c7d2fe'],['diterima','#6366f1'],['aktif','#1e3a8a']] as [$key,$col])
                        <div class="flex-1 max-w-[18px] rounded-t" style="height:{{ max(2,round($s[$key]/$mhsMax*100)) }}%;background:{{ $col }}" title="{{ ucfirst($key) }} {{ $s['year'] }}: {{ $s[$key] }}"></div>
                        @endforeach
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1.5">{{ $s['year'] }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Luaran Riset --}}
        @php $risetMax = max(1, collect($chartRiset)->flatMap(fn($s)=>[$s['publikasi'],$s['penelitian'],$s['pkm']])->max()); @endphp
        <div class="bg-white rounded-xl border border-[#E4E2DB] p-5">
            <h3 class="text-sm font-semibold text-slate-700 mb-1">Luaran Penelitian, PkM &amp; Publikasi</h3>
            <div class="flex items-center gap-4 text-[11px] text-slate-500 mb-4">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#0d9488"></span>Publikasi</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#f59e0b"></span>Penelitian</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#ec4899"></span>PkM</span>
            </div>
            <div class="flex items-end gap-3 h-44">
                @foreach($chartRiset as $s)
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <div class="flex items-end justify-center gap-1 w-full h-full">
                        @foreach([['publikasi','#0d9488'],['penelitian','#f59e0b'],['pkm','#ec4899']] as [$key,$col])
                        <div class="flex-1 max-w-[18px] rounded-t" style="height:{{ max(2,round($s[$key]/$risetMax*100)) }}%;background:{{ $col }}" title="{{ ucfirst($key) }} {{ $s['year'] }}: {{ $s[$key] }}"></div>
                        @endforeach
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1.5">{{ $s['year'] }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Mahasiswa per Fakultas --}}
        @php $fakMax = max(1, collect($chartFak)->max('mahasiswa')); @endphp
        <div class="bg-white rounded-xl border border-[#E4E2DB] p-5">
            <h3 class="text-sm font-semibold text-slate-700 mb-4">Mahasiswa Aktif per Fakultas</h3>
            <div class="space-y-2.5">
                @foreach($chartFak as $f)
                <div class="flex items-center gap-3">
                    <span class="w-40 shrink-0 text-xs text-slate-600 truncate text-right">{{ $f['fakultas'] }}</span>
                    <div class="flex-1 h-5 bg-slate-100 rounded-md overflow-hidden">
                        <div class="h-full rounded-md bg-blue-600 flex items-center justify-end pr-2" style="width:{{ max(3,round($f['mahasiswa']/$fakMax*100)) }}%">
                            <span class="text-[10px] font-semibold text-white">{{ $f['mahasiswa'] }}</span>
                        </div>
                    </div>
                    <span class="w-14 shrink-0 text-[11px] text-slate-400 text-right">{{ $f['dosen'] }} dsn</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Profil Dosen Tetap --}}
        <a href="{{ route('akreditasi.profil-dosen', ['prodiId' => 'all']) }}"
           class="block bg-white rounded-xl border border-[#E4E2DB] p-5 hover:border-blue-300 hover:shadow-sm transition">
            <div class="flex items-center justify-between mb-1">
                <h3 class="text-sm font-semibold text-slate-700">Profil Dosen Tetap (Institusi)</h3>
                <span class="text-[11px] font-medium text-blue-600">Lihat detail →</span>
            </div>
            <p class="text-[11px] text-slate-400 mb-4">Total {{ $chartDosen['tetap'] }} dosen tetap</p>
            <div class="space-y-4 pt-2">
                @foreach($chartDosen['items'] as $d)
                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-600 font-medium">{{ $d['label'] }}</span>
                        <span class="text-slate-500">{{ $d['val'] }} <span class="text-slate-400">({{ $d['pct'] }}%)</span></span>
                    </div>
                    <div class="h-3 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full" style="width:{{ $d['pct'] }}%;background:{{ $d['c'] }}"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </a>
    </div>

    {{-- Progress LKPS per Prodi (institusi) --}}
    @if(count($progressProdi))
    <div class="bg-white rounded-xl border border-[#E4E2DB] mb-6 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100">
            <h3 class="text-sm font-semibold text-slate-700">Progress Pengisian LKPS per Program Studi</h3>
            <p class="text-[11px] text-slate-400 mt-0.5">Kelengkapan data metrik LKPS tiap prodi utk TS {{ $tsLabel }} — klik prodi utk lihat detail.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wide text-slate-400 bg-slate-50/60">
                        <th class="px-4 py-2.5">Program Studi</th>
                        <th class="px-3 py-2.5">Instrumen</th>
                        <th class="px-3 py-2.5">Kelengkapan Data</th>
                        <th class="px-3 py-2.5 text-center">Metrik Terisi</th>
                        <th class="px-4 py-2.5">Update Terakhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($progressProdi as $p)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <a href="{{ route('akreditasi.lkps-dashboard', ['prodiId' => $p['id']]) }}" wire:navigate class="font-medium hover:underline" style="color:#1A4F8A;">
                                {{ $p['nama'] }}
                            </a>
                            <span class="text-[11px] text-slate-400"> ({{ $p['jenjang'] }})</span>
                        </td>
                        <td class="px-3 py-3 text-xs">
                            @if($p['instrumen'])
                                <span class="font-mono px-1.5 py-0.5 rounded" style="background:#dbeafe;color:#1d4ed8;">{{ $p['instrumen'] }}</span>
                            @else
                                <span class="text-slate-300">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-3" style="min-width:140px;">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full" style="width:{{ $p['pct'] }}%;background:{{ $p['pct'] >= 80 ? '#16a34a' : ($p['pct'] >= 40 ? '#d97706' : '#dc2626') }};"></div>
                                </div>
                                <span class="text-xs font-semibold tabular-nums" style="color:#0E1F33;">{{ $p['pct'] }}%</span>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center text-xs tabular-nums text-slate-500">{{ $p['terisi'] }} / {{ $p['total'] }}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">
                            {{ $p['updateTerakhir'] ? $p['updateTerakhir']->translatedFormat('d M Y, H:i') : 'belum pernah' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Target vs Capaian Institusi (IAPT) --}}
    @if($capaian['ready'])
    @php $pctCapai = $capaian['total'] ? round($capaian['tercapai']/$capaian['total']*100) : 0; @endphp
    <div class="bg-white rounded-xl border border-[#E4E2DB] p-5 mb-3">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <h3 class="text-sm font-semibold text-slate-700">Ketercapaian Indikator Institusi — {{ $capaian['instrumen'] }}</h3>
            <div class="flex items-center gap-3 text-xs">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-green-500"></span>{{ $capaian['tercapai'] }} memenuhi target</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>{{ $capaian['perbaikan'] }} perlu perbaikan</span>
                @if(($capaian['belumData'] ?? 0) > 0)
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>{{ $capaian['belumData'] }} belum ada data</span>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex-1 h-3 rounded-full bg-rose-100 overflow-hidden">
                <div class="h-full rounded-full bg-green-500 transition-all" style="width:{{ $pctCapai }}%"></div>
            </div>
            <span class="text-sm font-bold text-slate-700 tabular-nums">{{ $pctCapai }}%</span>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-[#E4E2DB] mb-6 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100">
            <h3 class="text-sm font-semibold text-slate-700">Target vs Capaian per Indikator Institusi</h3>
            <p class="text-[11px] text-slate-400 mt-0.5">Diurutkan: perlu perbaikan di atas · TS {{ $tsLabel }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wide text-slate-400 bg-slate-50/60">
                        <th class="px-4 py-2.5">Indikator</th>
                        <th class="px-3 py-2.5 text-right">Capaian</th>
                        <th class="px-3 py-2.5 text-right">Target</th>
                        <th class="px-3 py-2.5 text-center">Skor</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($capaian['rows'] as $r)
                    <tr class="{{ $r['ok'] ? '' : 'bg-rose-50/30' }}">
                        <td class="px-4 py-3"><div class="font-medium text-slate-700">{{ $r['nama'] }}</div><div class="text-[11px] text-slate-400">{{ $r['kode'] }}</div></td>
                        <td class="px-3 py-3 text-right tabular-nums font-semibold" style="color:{{ $r['sc'] }}">{{ $r['capaian'] }}</td>
                        <td class="px-3 py-3 text-right tabular-nums text-slate-500">{{ $r['target'] }}</td>
                        <td class="px-3 py-3 text-center"><span class="inline-flex items-center justify-center w-9 h-6 rounded-md text-xs font-bold" style="background:{{ $r['sbg'] }};color:{{ $r['sc'] }}">{{ $r['skor'] }}/{{ $r['skorMaks'] }}</span></td>
                        <td class="px-3 py-3"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium" style="background:{{ $r['sbg'] }};color:{{ $r['sc'] }}">{{ $r['status'] }}</span></td>
                        <td class="px-4 py-3 text-xs {{ $r['ok'] ? 'text-slate-400' : 'text-slate-600' }}">{{ $r['rekom'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Per kriteria --}}
    @php $kColors = ['#2451a8', '#0891b2', '#7c3aed', '#d97706', '#0d9488']; @endphp
    @foreach($groups as $kriteria => $tabs)
    @php
        $kIdx = $loop->index % count($kColors); $kc = $kColors[$kIdx];
        $kAuto = collect($tabs)->where('auto', true)->count(); $kTotal = count($tabs);
    @endphp
    <div class="mb-6">
        <div class="flex items-center justify-between gap-3 mb-3">
            <h2 class="flex items-center gap-2.5 text-sm font-bold text-slate-700">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-white text-xs font-bold shrink-0" style="background:{{ $kc }}">{{ $loop->iteration }}</span>
                {{ $kriteria }}
            </h2>
            <span class="shrink-0 text-[11px] text-slate-400 whitespace-nowrap">{{ $kAuto }}/{{ $kTotal }} otomatis</span>
        </div>
        <div class="space-y-3">
            @foreach($tabs as $tab)
            @php
                $t = $tab['t'];
                $accent = $tab['auto'] ? '#16a34a' : '#d97706';
                $nRows = collect($t['rows'])->reject(fn ($r) => isset($r['section']))->count();
            @endphp
            <div x-data="{ open: {{ $tab['auto'] ? 'true' : 'false' }} }"
                 class="bg-white rounded-xl border border-[#E4E2DB] hover:shadow-md transition overflow-hidden border-l-[3px]"
                 style="border-left-color:{{ $accent }}">
                <button @click="open = !open" class="w-full flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50/70 transition text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="shrink-0 inline-flex items-center justify-center min-w-[2.5rem] px-2 py-1 rounded-md text-[11px] font-bold"
                              style="background:{{ $accent }}14;color:{{ $accent }}">{{ $tab['sheet'] }}</span>
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-700 truncate">{{ $tab['judul'] }}</div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                @if($tab['auto'])
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-green-700"><span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>Otomatis</span>
                                <span class="text-[10px] text-slate-400 truncate">· {{ $tab['sumber'] }}</span>
                                @else
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-700"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Input manual</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        @if($nRows > 0)<span class="text-[11px] text-slate-400 whitespace-nowrap tabular-nums">{{ $nRows }} baris</span>@endif
                        <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>
                <div x-show="open" x-collapse class="border-t border-slate-100 overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-left">
                                @foreach($t['cols'] as $col)
                                <th class="px-3 py-2 font-semibold text-[10px] uppercase tracking-wide text-slate-400 whitespace-nowrap {{ $loop->first ? '' : 'text-right' }}">{{ $col }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @forelse($t['rows'] as $r)
                                @if(isset($r['section']))
                                <tr><td colspan="{{ count($t['cols']) }}" class="px-3 py-1.5 font-bold text-[11px] uppercase tracking-wide" style="background:{{ $kc }}0d;color:{{ $kc }}">{{ $r['section'] }}</td></tr>
                                @else
                                <tr class="text-slate-700 hover:bg-slate-50/60">
                                    @foreach(array_values($r) as $i => $cell)
                                    <td class="px-3 py-2 whitespace-nowrap {{ $i === 0 ? 'text-slate-600' : 'text-right tabular-nums' }}">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                                @endif
                            @empty
                                <tr><td colspan="{{ count($t['cols']) }}" class="px-3 py-6 text-center text-slate-400">
                                    <svg class="w-7 h-7 mx-auto mb-1.5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span class="text-xs italic">Diisi manual — template tersedia di file Excel</span>
                                </td></tr>
                            @endforelse
                            @if(!empty($t['total']))
                            <tr class="font-bold text-slate-700 border-t-2 border-[#E4E2DB]" style="background:{{ $kc }}0d">
                                @foreach(array_values($t['total']) as $i => $cell)
                                <td class="px-3 py-2 whitespace-nowrap {{ $i === 0 ? '' : 'text-right tabular-nums' }}">{{ $cell }}</td>
                                @endforeach
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endforeach
</div>
