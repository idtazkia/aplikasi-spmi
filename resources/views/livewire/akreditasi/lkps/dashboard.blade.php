<div class="w-full" wire:loading.class="opacity-60">
    {{-- Page head --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Akreditasi · Kinerja Program Studi
            </span>
            <h1 class="mt-1.5 text-3xl font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Dashboard <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">LKPS</span>
            </h1>
            <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                <span class="text-xs font-medium" style="color:#6b7280;">Lembaga Akreditasi:</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold" style="background:#dbe7f5;color:#1A4F8A;">{{ $lembaga ?? 'belum diset' }}</span>
            </div>
            <p class="text-sm mt-1" style="color:#5B6B7E;">
                {{ $prodiNama }} · TS {{ $tsLabel }} · {{ $metrikTerisi }}/{{ $totalMetrik }} metrik terisi
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="prodiId" class="px-3 py-2 rounded-lg text-sm bg-white" style="border:1px solid #E4E2DB;color:#0E1F33;">
                @foreach($prodis as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
            <select wire:model.live="tsTahun" class="px-3 py-2 rounded-lg text-sm bg-white" style="border:1px solid #E4E2DB;color:#0E1F33;">
                @foreach($tahunOptions as $t)
                    <option value="{{ $t->tahun_mulai }}">TS {{ $t->nama }}</option>
                @endforeach
            </select>
            @if($prodiId && $prodiInstrumentKode === 'lamemba')
            <a href="{{ route('akreditasi.lkps-dkps-pdf', ['prodi' => $prodiId, 'ts' => $tsTahun]) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-white transition" style="background:#2B8759;" title="Unduh DKPS (format resmi LAMEMBA) sebagai PDF">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Ekspor DKPS (PDF)
            </a>
            <a href="{{ route('akreditasi.lkps-dkps-excel', ['prodi' => $prodiId, 'ts' => $tsTahun]) }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-white transition" style="background:#1A4F8A;" title="Unduh DKPS (format resmi LAMEMBA) sebagai Excel">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Ekspor DKPS (Excel)
            </a>
            @else
            <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-400 bg-slate-100 cursor-not-allowed"
                  title="Ekspor DKPS baru tersedia untuk prodi berinstrumen LAMEMBA">
                Ekspor DKPS (belum tersedia utk lembaga ini)
            </span>
            @endif
        </div>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
        @foreach($kpi as $k)
        <div wire:click="openDetail('{{ $k['j'] }}')" class="group bg-white rounded-xl p-4 relative overflow-hidden cursor-pointer transition hover:-translate-y-0.5" style="border:1px solid #E4E2DB;" title="Klik untuk detail">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $k['c'] }};"></span>
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $k['label'] }}</span>
                <svg class="w-3 h-3 ml-auto opacity-0 group-hover:opacity-100 shrink-0" style="color:#8594A6;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </div>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $k['val'] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#8594A6;">{{ $k['sub'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Ringkasan Target vs Capaian --}}
    @if($capaian['ready'])
    @php $pctCapai = $capaian['total'] ? round($capaian['tercapai']/$capaian['total']*100) : 0; @endphp
    <div class="bg-white rounded-xl border border-[#E4E2DB] p-5 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <h3 class="text-sm font-semibold text-slate-700">Ketercapaian Indikator Akreditasi (TS {{ $tsLabel }})</h3>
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
    @else
    <div class="bg-white rounded-xl border border-dashed border-[#E4E2DB] p-4 mb-6 text-xs text-slate-400">
        Belum ada indikator otomatis (<code>auto_lkps</code>) aktif untuk instrumen <b>{{ $prodiInstrumentKode ? strtoupper($prodiInstrumentKode) : '-' }}</b> pada prodi ini — wajar untuk instrumen kualitatif/evidence-based seperti LAMEMBA/LAMSPAK/BANPT (status capaiannya dinilai lewat dokumen bukti di menu Proses Akreditasi, bukan dihitung dari angka LKPS).
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Tren Mahasiswa --}}
        @php $mhsMax = max(1, collect($mhsSeries)->flatMap(fn($s)=>[$s['pendaftar'],$s['diterima'],$s['aktif']])->max()); @endphp
        <div wire:click="openDetail('mahasiswa')" class="group bg-white rounded-xl border border-[#E4E2DB] p-5 cursor-pointer hover:ring-2 hover:ring-blue-200 hover:border-blue-300 transition" title="Klik untuk detail">
            <h3 class="text-sm font-semibold text-slate-700 mb-1 flex items-center justify-between">Tren Mahasiswa per Tahun
                <span class="text-[11px] font-normal text-blue-500 opacity-0 group-hover:opacity-100">Detail &rarr;</span></h3>
            <div class="flex items-center gap-4 text-[11px] text-slate-500 mb-4">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#c7d2fe"></span>Pendaftar</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#6366f1"></span>Diterima</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#1e3a8a"></span>Aktif</span>
            </div>
            <div class="flex items-end gap-3 h-48">
                @foreach($mhsSeries as $s)
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <div class="flex items-end justify-center gap-1 w-full h-full">
                        @foreach([['pendaftar','#c7d2fe'],['diterima','#6366f1'],['aktif','#1e3a8a']] as [$key,$col])
                        <div class="flex-1 max-w-[18px] rounded-t transition-all" style="height:{{ max(2,round($s[$key]/$mhsMax*100)) }}%;background:{{ $col }}" title="{{ ucfirst($key) }} {{ $s['year'] }}: {{ $s[$key] }}"></div>
                        @endforeach
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1.5">{{ $s['year'] }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Profil Dosen Tetap --}}
        <div wire:click="openDetail('dosen')" class="group bg-white rounded-xl border border-[#E4E2DB] p-5 cursor-pointer hover:ring-2 hover:ring-blue-200 hover:border-blue-300 transition" title="Klik untuk detail">
            <h3 class="text-sm font-semibold text-slate-700 mb-1 flex items-center justify-between">Profil Dosen Tetap (TS {{ $tsLabel }})
                <span class="text-[11px] font-normal text-blue-500 opacity-0 group-hover:opacity-100">Detail &rarr;</span></h3>
            <p class="text-[11px] text-slate-400 mb-4">Total {{ $dosenTetap }} dosen tetap (DTPS)</p>
            <div class="space-y-4 pt-2">
                @foreach($dosenProfil as $d)
                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-600 font-medium">{{ $d['label'] }}</span>
                        <span class="text-slate-500">{{ $d['val'] }} <span class="text-slate-400">({{ $d['pct'] }}%)</span></span>
                    </div>
                    <div class="h-3 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full transition-all" style="width:{{ $d['pct'] }}%;background:{{ $d['c'] }}"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Luaran Riset --}}
        @php $risetMax = max(1, collect($risetSeries)->flatMap(fn($s)=>[$s['publikasi'],$s['penelitian'],$s['pkm']])->max()); @endphp
        <div wire:click="openDetail('riset')" class="group bg-white rounded-xl border border-[#E4E2DB] p-5 cursor-pointer hover:ring-2 hover:ring-blue-200 hover:border-blue-300 transition" title="Klik untuk detail">
            <h3 class="text-sm font-semibold text-slate-700 mb-1 flex items-center justify-between">Luaran Penelitian &amp; PkM per Tahun
                <span class="text-[11px] font-normal text-blue-500 opacity-0 group-hover:opacity-100">Detail &rarr;</span></h3>
            <div class="flex items-center gap-4 text-[11px] text-slate-500 mb-4">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#0d9488"></span>Publikasi</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#f59e0b"></span>Penelitian</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm" style="background:#ec4899"></span>PkM</span>
            </div>
            <div class="flex items-end gap-3 h-48">
                @foreach($risetSeries as $s)
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <div class="flex items-end justify-center gap-1 w-full h-full">
                        @foreach([['publikasi','#0d9488'],['penelitian','#f59e0b'],['pkm','#ec4899']] as [$key,$col])
                        <div class="flex-1 max-w-[18px] rounded-t transition-all" style="height:{{ max(2,round($s[$key]/$risetMax*100)) }}%;background:{{ $col }}" title="{{ ucfirst($key) }} {{ $s['year'] }}: {{ $s[$key] }}"></div>
                        @endforeach
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1.5">{{ $s['year'] }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Keketatan --}}
        @php $ketMax = max(1, collect($keketatanSeries)->max('ratio')); @endphp
        <div wire:click="openDetail('keketatan')" class="group bg-white rounded-xl border border-[#E4E2DB] p-5 cursor-pointer hover:ring-2 hover:ring-blue-200 hover:border-blue-300 transition" title="Klik untuk detail">
            <h3 class="text-sm font-semibold text-slate-700 mb-1 flex items-center justify-between">Keketatan Seleksi (Pendaftar : Diterima)
                <span class="text-[11px] font-normal text-blue-500 opacity-0 group-hover:opacity-100">Detail &rarr;</span></h3>
            <p class="text-[11px] text-slate-400 mb-4">Makin tinggi = makin selektif / daya tarik kuat</p>
            <div class="flex items-end gap-3 h-44">
                @foreach($keketatanSeries as $s)
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <span class="text-[11px] font-semibold text-rose-600 mb-1">{{ $s['ratio'] ? $s['ratio'].':1' : '—' }}</span>
                    <div class="w-full max-w-[40px] mx-auto rounded-t bg-rose-500 transition-all" style="height:{{ max(2,round($s['ratio']/$ketMax*100)) }}%" title="{{ $s['year'] }}: {{ $s['ratio'] }}:1"></div>
                    <span class="text-[10px] text-slate-400 mt-1.5">{{ $s['year'] }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Perbandingan antar prodi (institusi) --}}
        @if(count($prodiCompare))
        @php $cmpMax = max(1, collect($prodiCompare)->max('val')); @endphp
        <div class="bg-white rounded-xl border border-[#E4E2DB] p-5 lg:col-span-2">
            <h3 class="text-sm font-semibold text-slate-700 mb-4">Mahasiswa Aktif per Program Studi (TS {{ $tsLabel }})</h3>
            <div class="space-y-2.5">
                @foreach($prodiCompare as $c)
                <div wire:click="setProdi({{ $c['id'] }})" class="flex items-center gap-3 cursor-pointer group" title="Lihat dashboard {{ $c['prodi'] }}">
                    <span class="w-44 shrink-0 text-xs text-slate-600 group-hover:text-blue-600 truncate text-right">{{ $c['prodi'] }}</span>
                    <div class="flex-1 h-5 bg-slate-100 rounded-md overflow-hidden">
                        <div class="h-full rounded-md bg-blue-600 flex items-center justify-end pr-2 transition-all" style="width:{{ max(3,round($c['val']/$cmpMax*100)) }}%">
                            <span class="text-[10px] font-semibold text-white">{{ $c['val'] }}</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- Tabel Target vs Capaian per indikator --}}
    @if($capaian['ready'])
    <div class="bg-white rounded-xl border border-[#E4E2DB] mt-5 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-semibold text-slate-700">Target vs Capaian per Indikator</h3>
            <p class="text-[11px] text-slate-400 mt-0.5">Diurutkan: yang perlu perbaikan di atas. Instrumen: {{ $capaian['instrumen'] ?? '-' }} ({{ $capaian['scope'] === 'institusi' ? 'Institusi' : 'Program Studi' }}).</p>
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
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-700">{{ $r['nama'] }}</div>
                            <div class="text-[11px] text-slate-400">{{ $r['kode'] }}</div>
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums font-semibold" style="color:{{ $r['sc'] }}">{{ $r['capaian'] }}</td>
                        <td class="px-3 py-3 text-right tabular-nums text-slate-500">{{ $r['target'] }}</td>
                        <td class="px-3 py-3 text-center">
                            <span class="inline-flex items-center justify-center w-9 h-6 rounded-md text-xs font-bold" style="background:{{ $r['sbg'] }};color:{{ $r['sc'] }}">{{ $r['skor'] }}/{{ $r['skorMaks'] }}</span>
                        </td>
                        <td class="px-3 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium" style="background:{{ $r['sbg'] }};color:{{ $r['sc'] }}">{{ $r['status'] }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs {{ $r['ok'] ? 'text-slate-400' : 'text-slate-600' }}">{{ $r['rekom'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @else
    <div class="mt-5 text-center text-sm text-slate-400 bg-white rounded-xl border border-dashed border-slate-300 py-8">
        Belum ada capaian indikator {{ $prodiId ? 'untuk prodi ini' : 'institusi' }} di TS {{ $tsLabel }}.
        Hitung dulu di <a href="{{ route('akreditasi.capaian') }}" class="text-blue-600 hover:underline">Capaian Akreditasi</a>.
    </div>
    @endif

    {{-- empty hint --}}
    @if($metrikTerisi === 0)
    <div class="mt-6 text-center text-sm text-slate-400 bg-white rounded-xl border border-dashed border-slate-300 py-10">
        Belum ada data LKPS untuk TS ini. Sinkronkan data di
        <a href="{{ route('akreditasi.lkps-data') }}" class="text-blue-600 hover:underline">Data Metrik LKPS</a>.
    </div>
    @endif

    {{-- Modal detail chart --}}
    @if($showDetail && $detail)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" wire:key="detail-modal">
        <div class="absolute inset-0 bg-slate-900/40" wire:click="closeDetail"></div>
        <div class="relative bg-white rounded-2xl shadow-xl border border-[#E4E2DB] w-full max-w-lg max-h-[85vh] overflow-hidden flex flex-col">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                <div>
                    <h3 class="font-semibold text-slate-800">{{ $detail['judul'] }}</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $prodiNama }}</p>
                </div>
                <button wire:click="closeDetail" class="text-slate-400 hover:text-slate-600 p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-5 overflow-y-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-[11px] uppercase tracking-wide text-slate-400 border-b border-slate-100">
                            @foreach($detail['cols'] as $i => $col)
                            <th class="pb-2 {{ $i === 0 ? '' : 'text-right' }}">{{ $col }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($detail['rows'] as $row)
                        <tr class="text-slate-700">
                            @foreach($row as $i => $cell)
                            <td class="py-2 {{ $i === 0 ? 'font-medium' : 'text-right tabular-nums' }}">{{ $cell }}</td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                @if(count($detail['links']))
                <div class="mt-5 pt-4 border-t border-slate-100">
                    <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-2">Lihat daftar lengkap</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($detail['links'] as $l)
                        <a href="{{ $l['url'] }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                            {{ $l['label'] }}
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        @endforeach
                    </div>
                </div>
                @elseif(!empty($detail['perProdi']))
                <div class="mt-5 pt-4 border-t border-slate-100">
                    <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-2">Rincian per Prodi <span class="normal-case font-normal">— klik angka untuk daftar lengkap</span></p>
                    <div class="overflow-x-auto -mx-1">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="text-slate-400 border-b border-slate-100">
                                    <th class="text-left font-medium pb-1.5 px-1">Program Studi</th>
                                    @foreach($detail['perProdi']['cols'] as $col)
                                    <th class="text-right font-medium pb-1.5 px-1">{{ $col }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach($detail['perProdi']['rows'] as $pr)
                                <tr>
                                    <td class="py-1.5 px-1 text-slate-600 truncate max-w-[140px]">{{ $pr['prodi'] }}</td>
                                    @foreach($pr['cells'] as $cell)
                                    <td class="py-1.5 px-1 text-right">
                                        <a href="{{ $cell['url'] }}" class="tabular-nums font-medium text-blue-600 hover:underline hover:text-blue-800">{{ $cell['val'] }}</a>
                                    </td>
                                    @endforeach
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
