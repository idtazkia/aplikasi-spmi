<div class="w-full">
    @section('title', 'Monitoring Pengisian MONEV')

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Monitoring &amp; Evaluasi
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Monitoring <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Pengisian MONEV</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Pantau unit (PIC Pelaksanaan) yang sudah / belum melaporkan capaian pada periode terpilih.</p>
        </div>
        <select wire:model.live="periode" class="px-3 py-2 rounded-lg text-sm bg-white" style="border:1px solid #E4E2DB;color:#0E1F33;">
            @foreach($periodes as $p)
                <option value="{{ $p->id }}">{{ $p->nama }}@if($p->status === 'aktif') (Aktif)@endif</option>
            @endforeach
        </select>
    </div>

    {{-- Kartu info (gaya dashboard) --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
        @foreach([
            ['label' => 'Total Unit Wajib', 'val' => $stats['total'],    'c' => '#1A4F8A', 'f' => ''],
            ['label' => 'Lengkap',          'val' => $stats['lengkap'],  'c' => '#2B8759', 'f' => 'lengkap'],
            ['label' => 'Sebagian',         'val' => $stats['sebagian'], 'c' => '#F47920', 'f' => 'sebagian'],
            ['label' => 'Belum Mengisi',    'val' => $stats['belum'],    'c' => '#dc2626', 'f' => 'belum'],
        ] as $st)
        <button type="button" wire:click="$set('filterStatus', '{{ $st['f'] }}')"
            class="bg-white rounded-xl p-4 relative overflow-hidden text-left {{ $filterStatus === $st['f'] ? 'ring-2 ring-blue-300' : '' }}" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
        </button>
        @endforeach
    </div>

    {{-- Toolbar --}}
    <div class="bg-white rounded-xl p-3 mb-4 flex flex-wrap items-center gap-2" style="border:1px solid #E4E2DB;">
        <div class="relative flex-1 min-w-52">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari unit kerja..."
                class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
        </div>
        @if($filterStatus)
        <button wire:click="$set('filterStatus','')" class="text-xs font-semibold px-3 py-2 rounded-lg" style="background:#f1f5f9;color:#475569;">✕ Filter: {{ ucfirst($filterStatus) }}</button>
        @endif
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-xl overflow-x-auto" style="border:1px solid #E4E2DB;">
        <table class="w-full text-sm" style="table-layout:fixed;">
            <colgroup>
                <col style="width:40%"><col style="width:9%"><col style="width:15%"><col style="width:22%"><col style="width:14%">
            </colgroup>
            <thead>
                <tr class="text-left" style="background:#f8faff;color:#5B6B7E;">
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Unit Kerja</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-center" title="Jumlah standar yang mengandung indikator PIC efektif unit ini">Standar</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-center">Terisi / Target</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Pelapor Terakhir</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                @php
                    $sc = match($r['status']) {
                        'lengkap'  => ['#dcfce7', '#15803d', 'Lengkap'],
                        'sebagian' => ['#fff4ec', '#c2410c', 'Sebagian'],
                        'kosong'   => ['#f1f5f9', '#64748b', 'Tanpa Standar'],
                        default    => ['#fee2e2', '#991b1b', 'Belum Mengisi'],
                    };
                @endphp
                @php $isOpen = $expandedUnit === $r['unit']->id; @endphp
                <tr wire:click="toggleUnit({{ $r['unit']->id }})" class="cursor-pointer hover:bg-slate-50 {{ $isOpen ? 'bg-slate-50' : '' }}" style="border-top:1px solid #EEECE4;" title="Klik untuk lihat daftar standar">
                    <td class="px-4 py-3 font-medium" style="color:#0E1F33;">
                        <div class="flex items-start gap-1.5">
                            <svg class="w-3.5 h-3.5 mt-0.5 flex-shrink-0 text-slate-400 transition-transform {{ $isOpen ? 'rotate-90' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            <span class="min-w-0 break-words">{{ $r['unit']->nama_unit }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-center text-slate-600">{{ $r['standar'] }}</td>
                    <td class="px-4 py-3 text-center">
                        <span class="font-mono font-semibold" style="color:#0E1F33;">{{ $r['filled'] }}</span>
                        <span class="text-slate-400">/ {{ $r['expected'] ?: '—' }}</span>
                        @if($r['dinilai'] < $r['filled'])<span class="text-[11px] text-orange-500 block">{{ $r['filled'] - $r['dinilai'] }} belum dinilai</span>@endif
                    </td>
                    <td class="px-4 py-3">
                        @if($r['pelapor'])
                        <div class="text-slate-700">{{ $r['pelapor'] }}</div>
                        <div class="text-xs text-slate-400">{{ $r['tanggal']?->translatedFormat('d M Y, H:i') }}</div>
                        @else
                        <span class="text-xs text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold" style="background:{{ $sc[0] }};color:{{ $sc[1] }};">{{ $sc[2] }}</span>
                    </td>
                </tr>
                @if($isOpen)
                <tr style="background:#f8faff;">
                    <td colspan="5" class="px-4 py-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider mb-2" style="color:#5B6B7E;">Indikator Tanggung Jawab (per Standar) — {{ $r['unit']->nama_unit }}</div>
                        @if($detail && $detail->count())
                        <div class="space-y-1.5">
                            @foreach($detail as $d)
                            @php $dc = match($d['status']) { 'lengkap' => ['#dcfce7','#15803d','Lengkap'], 'sebagian' => ['#fff4ec','#c2410c','Sebagian'], default => ['#fee2e2','#991b1b','Belum'] }; @endphp
                            <div class="rounded-lg bg-white overflow-hidden" style="border:1px solid #E4E2DB;">
                                <div class="flex items-center justify-between gap-3 px-3 py-2" style="{{ $d['status'] !== 'lengkap' ? 'background:#fffbf5;' : '' }}">
                                    <div class="min-w-0">
                                        <span class="font-mono text-xs font-semibold" style="color:#2451a8;">{{ $d['kode'] }}</span>
                                        <span class="text-sm text-slate-700">— {{ $d['nama'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-3 flex-shrink-0">
                                        <span class="text-xs text-slate-500"><span class="font-mono font-semibold text-slate-700">{{ $d['filled'] }}</span> / {{ $d['target'] ?: '—' }} indikator</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold" style="background:{{ $dc[0] }};color:{{ $dc[1] }};">{{ $dc[2] }}</span>
                                    </div>
                                </div>
                                {{-- Butir indikator: yang belum diisi disorot --}}
                                @if(!empty($d['butir']) && $d['status'] !== 'lengkap')
                                <ul class="divide-y" style="border-top:1px solid #F1EFE9;border-color:#F1EFE9;">
                                    @foreach($d['butir'] as $b)
                                    <li class="flex items-center gap-2 px-3 py-1.5" style="{{ $b['terisi'] ? '' : 'background:#fef2f2;' }}">
                                        @if($b['terisi'])
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" style="color:#16a34a;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span class="text-xs text-slate-600 truncate min-w-0 flex-1">{{ $b['nama'] }}</span>
                                        <span class="flex-shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:#dcfce7;color:#15803d;">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                            Sudah diisi{{ ['memenuhi'=>' · Memenuhi','melampaui'=>' · Melampaui','belum_memenuhi'=>' · Belum Memenuhi','menyimpang'=>' · Menyimpang'][$b['status']] ?? '' }}
                                        </span>
                                        @else
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" style="color:#dc2626;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span class="text-xs font-semibold truncate min-w-0 flex-1" style="color:#b91c1c;" title="{{ $b['nama'] }}">{{ $b['nama'] }}</span>
                                        <span class="flex-shrink-0 inline-flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:#fee2e2;color:#b91c1c;">Belum diisi</span>
                                            @if(auth()->user()->canManageMonevUnit($r['unit']->id))
                                            <a href="{{ route('monev.pelaksanaan.create', ['periode' => $selectedPeriode?->id, 'unit' => $r['unit']->id, 'standar' => $d['id'], 'indikator' => $b['id']]) }}"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold text-white" style="background:#2451a8;" title="Isi capaian MONEV butir ini">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                Isi sekarang
                                            </a>
                                            @endif
                                        </span>
                                        @endif
                                    </li>
                                    @endforeach
                                </ul>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @else
                        <p class="text-xs text-slate-500">Tidak ada indikator aktif yang menjadi tanggung jawab unit ini (standar/indikator PIC-nya sudah dihapus atau belum punya indikator). Perlu <strong>penetapan ulang PIC</strong> di menu Standar Mutu → Indikator.</p>
                        @endif
                    </td>
                </tr>
                @endif
                @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-400 text-sm">Tidak ada unit untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(($stats['kosong'] ?? 0) > 0)
    <p class="text-xs mt-3" style="color:#64748b;">⚠ {{ $stats['kosong'] }} unit berstatus <strong>"Tanpa Standar"</strong> — tidak ada indikator aktif yang jadi tanggung jawabnya (PIC menunjuk standar/indikator yang sudah dihapus). Tidak dihitung sebagai wajib MONEV. Klik untuk detail.</p>
    @endif
    @if($selectedPeriode)
    <p class="text-xs text-slate-400 mt-3">Periode: <strong>{{ $selectedPeriode->nama }}</strong> · Target = jumlah <strong>indikator</strong> yang menjadi PIC efektif unit (override indikator atau warisan PIC Pelaksanaan standar).</p>
    @endif
</div>
