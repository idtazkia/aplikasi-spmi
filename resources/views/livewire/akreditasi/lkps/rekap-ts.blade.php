<div class="w-full space-y-5">
    {{-- Header --}}
    <div class="flex items-end justify-between gap-6 flex-wrap">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Akreditasi · LKPS
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Rekap LKPS per <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">TS</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Data kinerja dalam dimensi akreditasi: TS, TS-1, TS-2 (tahun relatif terhadap Tahun Sekarang).</p>
        </div>
        <a href="{{ route('akreditasi.lkps-data') }}" wire:navigate
           class="text-sm px-3 py-2 rounded-lg border text-slate-700 hover:bg-slate-50" style="border-color:#E4E2DB;">
            ← Data per semester
        </a>
    </div>

    {{-- Selector --}}
    <div class="bg-white rounded-xl p-4" style="border:1px solid #E4E2DB;">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-[220px]">
                <label class="text-xs font-semibold uppercase tracking-wider" style="color:#5B6B7E;">Program Studi</label>
                <select wire:model.live="prodiId" class="w-full mt-1 px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2" style="border-color:#E4E2DB;--tw-ring-color:#1A4F8A;">
                    <option value="">— pilih prodi —</option>
                    @foreach($prodis as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }} ({{ strtoupper($p->jenjang) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[160px]">
                <label class="text-xs font-semibold uppercase tracking-wider" style="color:#5B6B7E;">TS (Tahun Sekarang)</label>
                <select wire:model.live="tsTahun" class="w-full mt-1 px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2" style="border-color:#E4E2DB;--tw-ring-color:#1A4F8A;">
                    @foreach($tahunOpsi as $th)
                        <option value="{{ $th }}">{{ $svc->namaTahun($th) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold uppercase tracking-wider" style="color:#5B6B7E;">Rentang</label>
                <select wire:model.live="rentang" class="mt-1 px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2" style="border-color:#E4E2DB;--tw-ring-color:#1A4F8A;">
                    <option value="3">3 tahun (TS-2 … TS)</option>
                    <option value="5">5 tahun (TS-4 … TS)</option>
                </select>
            </div>
        </div>
    </div>

    @if($prodiId)
        @foreach($metrik as $kategori => $items)
        <div class="bg-white rounded-xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <div class="px-4 py-2.5" style="border-bottom:1px solid #EEECE4;background:#FCFBF7;">
                <span class="font-semibold text-sm capitalize" style="color:#0E1F33;">{{ $kategori }}</span>
            </div>
            <table class="spmi-table">
                <thead>
                    <tr>
                        <th style="width:150px;">Metrik</th>
                        <th>Keterangan</th>
                        @foreach($kolom as $k)
                            <th class="text-center" style="width:90px;">
                                {{ $k['label'] }}
                                <div class="text-[9px] font-normal normal-case" style="color:#8594A6;">{{ $svc->namaTahun($k['tahun']) }}</div>
                            </th>
                        @endforeach
                        <th class="text-center" style="width:60px;">Tren</th>
                        <th class="text-center" style="width:90px;">Target</th>
                        <th class="text-center" style="width:110px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $m)
                    @php
                        $tr = $tren[$m->id] ?? null;
                        $tg = $target[$m->id] ?? null;
                    @endphp
                    <tr>
                        <td><span class="font-mono text-xs px-2 py-0.5 rounded" style="background:#dbeafe;color:#1d4ed8;">{{ $m->kode }}</span></td>
                        <td style="color:#0E1F33;">{{ $m->nama }}
                            @if($m->satuan)<span class="text-xs" style="color:#8594A6;"> ({{ $m->satuan }})</span>@endif
                        </td>
                        @foreach($kolom as $k)
                            @php $v = $nilai[$m->id][$k['tahun']] ?? null; @endphp
                            <td class="text-center mono" style="color:{{ $v !== null ? '#0E1F33' : '#cbd5e1' }};">
                                {{ $v !== null ? rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') : '—' }}
                            </td>
                        @endforeach
                        <td class="text-center" title="Dibanding {{ $svc->namaTahun($kolom[count($kolom)-2]['tahun'] ?? 0) }}">
                            @if($tr === 'naik')
                                <span style="color:#16a34a;font-weight:600;">▲</span>
                            @elseif($tr === 'turun')
                                <span style="color:#dc2626;font-weight:600;">▼</span>
                            @elseif($tr === 'stabil')
                                <span style="color:#94a3b8;font-weight:600;">—</span>
                            @else
                                <span style="color:#cbd5e1;">—</span>
                            @endif
                        </td>
                        <td class="text-center text-xs mono" style="color:{{ $tg ? '#0E1F33' : '#cbd5e1' }};">
                            {{ $tg ? $tg['target_label'] : '—' }}
                        </td>
                        <td class="text-center text-xs">
                            @if($tg)
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded font-semibold"
                                      style="{{ $tg['tercapai'] ? 'background-color:#f0fdf4;color:#15803d;' : 'background-color:#fff4ec;color:#c2410c;' }}"
                                      title="Skor {{ $tg['skor_tercapai'] }}/{{ $tg['skor_maks'] }} (ambang resmi auto_lkps instrumen aktif)">
                                    {{ $tg['tercapai'] ? 'Tercapai' : 'Belum Tercapai' }} ({{ $tg['skor_tercapai'] }}/{{ $tg['skor_maks'] }})
                                </span>
                            @else
                                <span style="color:#cbd5e1;">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endforeach

        <p class="text-xs" style="color:#8594A6;">
            Catatan: nilai per tahun diambil dari semester representatif (genap/akhir tahun akademik, fallback ganjil bila genap kosong). Metrik aliran (publikasi/penelitian/PkM) sebaiknya diisi sebagai total tahunan.
            Rentang tahun tiap indikator dapat disesuaikan per matriks lembaga (default 3 tahun).
            <br>Kolom <b>Tren</b> membandingkan TS vs TS-1 (selalu bisa dihitung). Kolom <b>Target & Status</b> hanya terisi bila metrik ini jadi formula TUNGGAL indikator <code>auto_lkps</code> (bukan arsip) pada instrumen aktif prodi (mis. LAMDIK/LAMSOSHUM/LAMTEKNIK) — kosong untuk LAMEMBA/LAMSPAK/BANPT karena matriksnya kualitatif/evidence-based, bukan berarti data hilang.
        </p>
    @else
        <div class="bg-white rounded-xl p-12 text-center text-sm" style="border:1px solid #E4E2DB;color:#5B6B7E;">
            Pilih program studi untuk melihat rekap LKPS dalam dimensi TS.
        </div>
    @endif
</div>
