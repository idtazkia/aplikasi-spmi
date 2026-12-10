<div>
    @php $bisaKelolaScope = auth()->user()->can('akreditasi.manage') && ($scope === 'institusi' ? auth()->user()->canAccessAllProdi() : auth()->user()->canManageAkreditasiProdi($prodiId)); @endphp    @section('title', 'Prediksi Akreditasi')

    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg border text-sm"
         style="background-color:#f0fdf4;border-color:#bbf7d0;color:#15803d;">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg border text-sm"
         style="background-color:#fef2f2;border-color:#fecaca;color:#dc2626;">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Page header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Penjaminan Mutu · Akreditasi
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Prediksi <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Peringkat</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Scoring engine BAN-PT · LAMEMBa · LAMDIK · LAMSOSHUM</p>
        </div>
    </div>

    {{-- Filter card --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-6">
        <div class="flex flex-col sm:flex-row gap-3 items-end flex-wrap">
            <div>
                <label class="block text-xs font-medium mb-1.5" style="color:#374151;">Lingkup</label>
                <div class="inline-flex p-0.5 rounded-lg" style="background:#F2EFE7;">
                    <button type="button" wire:click="$set('scope','prodi')"
                        class="px-3 py-1.5 rounded-md text-sm font-semibold transition"
                        style="{{ $scope === 'prodi' ? 'background:#fff;color:#1A4F8A;box-shadow:0 1px 2px rgba(0,0,0,.06);' : 'color:#5B6B7E;' }}">Program Studi</button>
                    <button type="button" wire:click="$set('scope','institusi')"
                        class="px-3 py-1.5 rounded-md text-sm font-semibold transition"
                        style="{{ $scope === 'institusi' ? 'background:#fff;color:#1A4F8A;box-shadow:0 1px 2px rgba(0,0,0,.06);' : 'color:#5B6B7E;' }}">Institusi</button>
                </div>
            </div>
            @if($scope === 'prodi')
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-medium mb-1.5" style="color:#374151;">Program Studi</label>
                <select wire:model.live="prodiId"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                    onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                    onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    <option value="">-- Pilih Program Studi --</option>
                    @foreach($prodis as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }} ({{ strtoupper($p->jenjang) }}) — {{ $p->instrument?->lembaga ?? 'lembaga belum diset' }}</option>
                    @endforeach
                </select>
            </div>
            @else
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-medium mb-1.5" style="color:#374151;">Institusi</label>
                <div class="w-full px-3 py-2 border rounded-lg text-sm" style="border-color:#E4E2DB;background:#FCFBF7;color:#0E1F33;">
                    {{ $univNama }} <span class="text-xs" style="color:#8594A6;">· BAN-PT IAPT</span>
                </div>
            </div>
            @endif
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-medium mb-1.5" style="color:#374151;">TS — Tahun Sekarang</label>
                <select wire:model.live="tsTahun"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                    onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                    onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    @foreach($tahunOpsi as $th)
                    <option value="{{ $th }}">TS = {{ $th }}/{{ $th + 1 }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-shrink-0">
                @if($bisaKelolaScope)
                <button wire:click="hitungPrediksi"
                    wire:loading.attr="disabled"
                    wire:target="hitungPrediksi"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-semibold text-white"
                    style="background-color:#f07820;"
                    onmouseover="this.style.backgroundColor='#d96010'"
                    onmouseout="this.style.backgroundColor='#f07820'">
                    <span wire:loading.remove wire:target="hitungPrediksi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </span>
                    <span wire:loading wire:target="hitungPrediksi">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                    </span>
                    <span wire:loading.remove wire:target="hitungPrediksi">Hitung Prediksi</span>
                    <span wire:loading wire:target="hitungPrediksi">Menghitung...</span>
                </button>
                @endif
            </div>
        </div>
    </div>

    @if($siap)

    {{-- Lembaga & instrumen akreditasi --}}
    @if($instrument)
    <div class="rounded-xl border p-4 mb-5" style="background-color:#f8faff;border-color:#c7d7f5;">
        <div class="flex flex-wrap items-center gap-4">
            <div>
                <div class="text-xs font-medium mb-0.5" style="color:#6b7280;">Lembaga Akreditasi</div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold" style="background:#dbe7f5;color:#1A4F8A;">{{ $instrument->lembaga }}</span>
            </div>
            <div>
                <div class="text-xs font-medium mb-0.5" style="color:#6b7280;">Instrumen Akreditasi</div>
                <div class="font-semibold text-sm" style="color:#0E1F33;">{{ $instrument->nama }}</div>
            </div>
            <div>
                <div class="text-xs font-medium mb-0.5" style="color:#6b7280;">Skor Maksimal</div>
                <div class="font-semibold text-sm" style="color:#0E1F33;">{{ number_format($instrument->skor_maksimal, 0) }}</div>
            </div>
        </div>
    </div>
    @endif

    {{-- Data readiness card --}}
    @if($totalIndicators > 0)
    @php
        $readinessPct = $totalIndicators > 0 ? round($filledCount / $totalIndicators * 100) : 0;
        $readinessBg     = $readinessPct >= 100 ? '#f0fdf4' : '#fffbf5';
        $readinessBorder = $readinessPct >= 100 ? '#bbf7d0' : '#fed7aa';
        $readinessBar    = $readinessPct >= 100 ? '#16a34a' : '#f07820';
        $readinessTrack  = $readinessPct >= 100 ? '#dcfce7' : '#fed7aa';
    @endphp
    <div class="rounded-xl border p-4 mb-5" style="background-color:{{ $readinessBg }};border-color:{{ $readinessBorder }};">
        <div class="flex items-center justify-between mb-2">
            <div class="text-sm font-medium" style="color:#0E1F33;">
                Kelengkapan Data:
                <span class="font-bold" style="color:{{ $readinessBar }};">{{ $filledCount }}</span>
                / {{ $totalIndicators }} indikator terisi
            </div>
            <span class="text-xs font-bold px-2 py-0.5 rounded-full"
                  style="{{ $readinessPct >= 100 ? 'background-color:#dcfce7;color:#15803d;' : 'background-color:#ffedd5;color:#c2410c;' }}">
                {{ $readinessPct }}%
            </span>
        </div>
        <div class="w-full h-2 rounded-full" style="background-color:{{ $readinessTrack }};">
            <div class="h-2 rounded-full transition-all duration-500"
                 style="width:{{ $readinessPct }}%; background-color:{{ $readinessBar }};"></div>
        </div>
        @if($readinessPct < 100)
        <div class="mt-2 text-xs" style="color:#92400e;">
            Data belum lengkap. Pastikan semua indikator terisi untuk hasil prediksi yang akurat.
            <a href="{{ route('akreditasi.capaian') }}" class="font-semibold underline" style="color:#f07820;">
                Isi Capaian Sekarang
            </a>
        </div>
        @else
        <div class="mt-2 text-xs font-medium" style="color:#15803d;">
            Semua indikator telah terisi. Data siap untuk dihitung prediksi peringkat.
        </div>
        @endif
    </div>
    @endif

    {{-- Result card --}}
    @if($result)
    @php
        $rank = $result->prediksi_peringkat ?? '-';
        $rankStyle = match(true) {
            str_contains($rank, 'Unggul')       => 'background-color:#dcfce7;color:#15803d;',
            str_contains($rank, 'Baik Sekali')  => 'background-color:#dbeafe;color:#1d4ed8;',
            str_contains($rank, 'Baik')         => 'background-color:#fef9c3;color:#a16207;',
            str_contains($rank, 'Terakreditasi')=> 'background-color:#f1f5f9;color:#475569;',
            default                             => 'background-color:#fee2e2;color:#dc2626;',
        };
        $isBiner = $instrument && $instrument->isLamBiner();
        // Tally syarat perlu (dari detail kriteria) utk instrumen LAM. "Ok" = tier tertinggi butir
        // (dinamis pakai $d['maks']: LAMEMBA skor_maks=1, LAMSPAK skor_maks=2/Pelampauan SN-Dikti).
        $spTotal = 0; $spOk = 0;
        if ($isBiner) {
            foreach ($kriteriaDetail as $rows) {
                foreach ($rows as $d) {
                    if (! empty($d['syarat_perlu'])) { $spTotal++; if (($d['skor'] ?? 0) >= ($d['maks'] ?? 1)) $spOk++; }
                }
            }
        }
        $spLengkap = $spTotal > 0 && $spOk === $spTotal;
    @endphp

    {{-- Hero result card --}}
    <div class="rounded-xl p-6 mb-5 text-white"
         style="background: linear-gradient(135deg, #2451a8 0%, #1a3a7c 100%);">
        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div class="text-center sm:text-left">
                <div class="text-xs font-medium mb-1 opacity-70">{{ $isBiner ? 'Poin Melampaui SN-Dikti' : 'Total Skor' }}</div>
                <div class="text-5xl font-bold tracking-tight">{{ $isBiner ? (int)$result->total_skor : number_format((float)$result->total_skor, 2) }}</div>
                <div class="text-sm opacity-70 mt-1">dari {{ number_format((float)$result->skor_maks, 0) }} {{ $isBiner ? 'poin' : 'maksimal' }}</div>
            </div>
            <div class="flex-1 text-center">
                <div class="text-xs font-medium mb-2 opacity-70">Prediksi Peringkat</div>
                <span class="inline-block px-6 py-2.5 rounded-full text-base font-bold"
                      style="{{ $rankStyle }}">
                    {{ $rank }}
                </span>
                @if($isBiner)
                <div class="mt-3 flex items-center justify-center">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold"
                          style="{{ $spLengkap ? 'background-color:#dcfce7;color:#15803d;' : 'background-color:#fee2e2;color:#dc2626;' }}">
                        @if($spLengkap)
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @else
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        @endif
                        Syarat Perlu: {{ $spOk }}/{{ $spTotal }} {{ $spLengkap ? 'terpenuhi' : 'belum lengkap' }}
                    </span>
                </div>
                @endif
            </div>
            <div class="text-center">
                <div class="text-xs font-medium mb-1 opacity-70">Persentase {{ $isBiner ? 'Melampaui' : 'Capaian' }}</div>
                <div class="text-4xl font-bold">{{ number_format((float)$result->persentase, 1) }}%</div>
            </div>
        </div>
    </div>

    {{-- Per-kriteria breakdown --}}
    @if($result->skor_per_kriteria && count($result->skor_per_kriteria) > 0)
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-5">
        <div class="px-4 py-3 border-b border-slate-100" style="background-color:#f8faff;">
            <h3 class="font-semibold text-sm" style="color:#0E1F33;">Rincian Skor per Kriteria</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="spmi-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kriteria</th>
                        <th class="text-center" style="width:80px;">{{ $isBiner ? 'Lampaui' : 'Skor' }}</th>
                        <th class="text-center" style="width:80px;">{{ $isBiner ? 'Total' : 'Maks' }}</th>
                        <th class="text-center" style="width:100px;">Pencapaian (%)</th>
                        <th style="width:160px;">Progress</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($result->skor_per_kriteria as $kode => $k)
                    @php
                        $pct = $k['pct'] ?? 0;
                        $barColor = $pct >= 80 ? '#22c55e' : ($pct >= 60 ? '#f07820' : '#ef4444');
                        $isOpen = $expandedKriteria === $kode;
                        $detail = $kriteriaDetail[$kode] ?? [];
                    @endphp
                    <tr class="cursor-pointer" wire:click="toggleKriteria('{{ $kode }}')" style="{{ $isOpen ? 'background:#FCFBF7;' : '' }}">
                        <td>
                            <div class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 transition-transform" style="color:#8594A6;{{ $isOpen ? 'transform:rotate(90deg);' : '' }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-mono font-semibold" style="background-color:#dbeafe;color:#1d4ed8;">{{ $kode }}</span>
                            </div>
                        </td>
                        <td style="color:#0E1F33;">{{ $k['nama'] }}
                            <span class="text-xs" style="color:#8594A6;">· {{ count($detail) }} indikator</span>
                        </td>
                        <td class="text-center font-semibold mono" style="color:#1A4F8A;">{{ $k['skor'] }}</td>
                        <td class="text-center mono" style="color:#8594A6;">{{ $k['maks'] }}</td>
                        <td class="text-center">
                            <span class="text-xs font-bold" style="color:{{ $barColor }};">{{ $pct }}%</span>
                        </td>
                        <td>
                            <div class="w-full h-2 rounded-full" style="background-color:#EEECE4;">
                                <div class="h-2 rounded-full" style="width:{{ min(100, $pct) }}%; background-color:{{ $barColor }};"></div>
                            </div>
                        </td>
                    </tr>
                    @if($isOpen && count($detail) > 0)
                    <tr>
                        <td colspan="6" style="padding:0;background:#FCFBF7;border-bottom:1px solid #EEECE4;">
                            <div class="px-6 py-3">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr style="color:#8594A6;">
                                            <th class="text-left font-semibold pb-2" style="width:90px;">Indikator</th>
                                            <th class="text-left font-semibold pb-2">Nama</th>
                                            <th class="text-left font-semibold pb-2" style="width:160px;">Metode / Sumber</th>
                                            <th class="text-center font-semibold pb-2" style="width:{{ $isBiner ? '110' : '90' }}px;">{{ $isBiner ? 'Penilaian' : 'Skor' }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $curDimP = null; @endphp
                                        @foreach($detail as $d)
                                        @if($isBiner && !empty($d['dimensi']) && $d['dimensi'] !== $curDimP)
                                            @php $curDimP = $d['dimensi']; @endphp
                                            <tr><td colspan="4" class="pt-2.5 pb-1 text-[10px] font-bold uppercase tracking-wide" style="color:#4338ca;">{{ $curDimP }}</td></tr>
                                        @endif
                                        <tr style="border-top:1px solid #EEECE4;">
                                            <td class="py-2 align-top"><span class="font-mono" style="color:#1d4ed8;">{{ $d['kode'] }}</span></td>
                                            <td class="py-2 pr-3" style="color:#0E1F33;">{{ $d['nama'] }}
                                                @if($isBiner)
                                                    @if(!empty($d['syarat_perlu']))<span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-bold align-middle" style="background:#fee2e2;color:#b91c1c;" title="Syarat perlu — wajib untuk Unggul">★ SP</span>@endif
                                                @else
                                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-semibold" style="background:#EAF0F7;color:#1A4F8A;">{{ $d['rentang'] === 1 ? 'TS' : $d['rentang'].' thn' }}</span>
                                                @endif
                                            </td>
                                            <td class="py-2 align-top">
                                                @if($d['is_auto'])
                                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold" style="background:#ecfdf5;color:#047857;">{{ $d['metode'] }}</span>
                                                @elseif($isBiner)
                                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold" style="background:#eef2ff;color:#4338ca;">Biner SN-Dikti</span>
                                                @else
                                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold" style="background:#fef3c7;color:#b45309;">Rubrik</span>
                                                @endif
                                                @if($d['sumber'])<div class="text-[10px] mt-0.5" style="color:#8594A6;">{{ $d['sumber'] }}</div>@endif
                                            </td>
                                            @if($isBiner)
                                            <td class="py-2 text-center align-top">
                                                @if($d['skor'] === null)
                                                    @php $buktiDok = $buktiPerIndikator[$d['ind_id']] ?? null; @endphp
                                                    @if($buktiDok)
                                                        @php
                                                            $dokStyle = match($buktiDok['status']) {
                                                                'valid' => 'background:#f0fdf4;color:#15803d;',
                                                                'tidak_valid' => 'background:#fef2f2;color:#b91c1c;',
                                                                'perlu_revisi' => 'background:#fff4ec;color:#c2410c;',
                                                                default => 'background:#fffbeb;color:#92400e;',
                                                            };
                                                            $dokLabel = match($buktiDok['status']) {
                                                                'valid' => '✓ Bukti: Valid',
                                                                'tidak_valid' => '✗ Bukti: Tidak Valid',
                                                                'perlu_revisi' => '⚠ Bukti: Perlu Revisi',
                                                                default => '● Ada bukti, belum diverifikasi',
                                                            };
                                                        @endphp
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" style="{{ $dokStyle }}"
                                                              title="{{ $buktiDok['jumlah'] }} dokumen diunggah di menu Proses Akreditasi">{{ $dokLabel }}</span>
                                                    @elseif($kode === 'C1' && isset($buktiOrientasi) && $buktiOrientasi['ada_bukti'])
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background:#fffbeb;color:#92400e;"
                                                              title="{{ $buktiOrientasi['jumlah_realisasi_renop'] }} realisasi Renop · {{ $buktiOrientasi['jumlah_realisasi_iku'] }} realisasi IKU — belum ada dokumen diunggah">● Ada realisasi Renop/IKU, belum ada dokumen</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background:#f1f5f9;color:#94a3b8;">○ Belum ada bukti</span>
                                                    @endif
                                                @elseif((float)$d['skor'] >= (float)($d['maks'] ?? 1))
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:#dcfce7;color:#15803d;">Melampaui</span>
                                                @elseif((float)$d['skor'] >= 1)
                                                    {{-- Tier tengah hanya muncul pd instrumen ternary (skor_maks=2, mis. LAMSPAK: 1=Memenuhi). --}}
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:#eff6ff;color:#1d4ed8;">Memenuhi</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:#fef2f2;color:#b91c1c;">{{ ($d['maks'] ?? 1) >= 2 ? 'Tidak Memenuhi' : 'Belum' }}</span>
                                                @endif
                                            </td>
                                            @else
                                            <td class="py-2 text-center font-mono font-semibold" style="color:{{ $d['skor'] !== null ? '#0E1F33' : '#cbd5e1' }};">
                                                {{ $d['skor'] !== null ? number_format((float)$d['skor'], 2) : '—' }}<span style="color:#cbd5e1;font-weight:400;"> / {{ (int)$d['maks'] }}</span>
                                            </td>
                                            @endif
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                    @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Gap analysis --}}
    @if($result->gap_analysis && count($result->gap_analysis) > 0)
    <div class="rounded-xl border p-4 mb-5" style="background-color:#eff6ff;border-color:#bfdbfe;">
        <h3 class="font-semibold text-sm mb-3" style="color:#1d4ed8;">{{ $isBiner ? 'Analisis Gap Menuju Unggul' : 'Analisis Gap — Kebutuhan Poin Tambahan' }}</h3>
        @if($isBiner)
        {{-- Biner: nilai gap sudah berupa kalimat lengkap; sajikan sebagai daftar. --}}
        <div class="flex flex-col gap-2">
            @foreach($result->gap_analysis as $label => $gap)
            @php
                $isCatatan = $label === 'Catatan';
                $isSyarat  = $label === 'Syarat Perlu';
                $isDosen   = $label === 'Kualifikasi Dosen';
                $dosenGagal = $isDosen && str_starts_with($gap, 'BELUM');
                $style = $isCatatan ? 'background-color:#fffbeb;color:#92400e;border-color:#fde68a;'
                       : (($isSyarat || $dosenGagal) ? 'background-color:#fef2f2;color:#b91c1c;border-color:#fecaca;'
                       : ($isDosen ? 'background-color:#f0fdf4;color:#15803d;border-color:#bbf7d0;'
                       : 'background-color:#dbeafe;color:#1d4ed8;border-color:#bfdbfe;'));
            @endphp
            <div class="flex items-start gap-2 px-3 py-2 rounded-lg border text-xs" style="{{ $style }}">
                <svg class="w-3.5 h-3.5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    @if($isCatatan)<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    @elseif($isSyarat || $dosenGagal)<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    @elseif($isDosen)<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    @else<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>@endif
                </svg>
                <span><span class="font-bold">{{ $label }}:</span> {{ $gap }}</span>
            </div>
            @endforeach
        </div>
        @else
        <div class="flex flex-wrap gap-2">
            @foreach($result->gap_analysis as $label => $gap)
            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium"
                 style="background-color:#dbeafe;color:#1d4ed8;">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                Butuh <span class="font-bold mx-0.5">{{ $gap }}</span> poin lagi untuk
                <span class="font-bold ml-0.5">{{ str_replace('_', ' ', ucfirst($label)) }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>
    @endif

    {{-- Calculated timestamp --}}
    @if($result->dihitung_pada)
    <div class="text-xs mb-5" style="color:#9ca3af;">
        Dihitung pada: {{ $result->dihitung_pada->format('d/m/Y H:i:s') }}
    </div>
    @endif

    @endif

    {{-- History table --}}
    @if($history->isNotEmpty())
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100" style="background-color:#f8faff;">
            <h3 class="font-semibold text-sm" style="color:#0E1F33;">Riwayat Perhitungan (5 Terakhir)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="spmi-table">
                <thead>
                    <tr>
                        <th>Tahun Akademik</th>
                        <th class="text-center" style="width:100px;">Total Skor</th>
                        <th class="text-center" style="width:160px;">Prediksi Peringkat</th>
                        <th class="text-center" style="width:160px;">Dihitung Pada</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($history as $h)
                    @php
                        $hRank = $h->prediksi_peringkat ?? '-';
                        $hStyle = match(true) {
                            str_contains($hRank, 'Unggul')        => 'background-color:#dcfce7;color:#15803d;',
                            str_contains($hRank, 'Baik Sekali')   => 'background-color:#dbeafe;color:#1d4ed8;',
                            str_contains($hRank, 'Baik')          => 'background-color:#fef9c3;color:#a16207;',
                            str_contains($hRank, 'Terakreditasi') => 'background-color:#f1f5f9;color:#475569;',
                            default                               => 'background-color:#fee2e2;color:#dc2626;',
                        };
                    @endphp
                    <tr>
                        <td class="px-4 py-3 text-sm" style="color:#0E1F33;">{{ $h->tahunAkademik?->nama ?? '—' }}</td>
                        <td class="px-4 py-3 text-center font-semibold text-sm" style="color:#2451a8;">
                            {{ number_format((float)$h->total_skor, 2) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-block px-3 py-0.5 rounded-full text-xs font-semibold"
                                  style="{{ $hStyle }}">
                                {{ $hRank }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center text-xs" style="color:#6b7280;">
                            {{ $h->dihitung_pada ? $h->dihitung_pada->format('d/m/Y H:i') : '—' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @else
    {{-- Empty state --}}
    <div class="flex flex-col items-center justify-center py-20 rounded-xl border border-dashed border-slate-300"
         style="background-color:#f8faff;">
        <svg class="w-14 h-14 mb-4" style="color:#c7d7f5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
        <p class="text-base font-semibold mb-1" style="color:#0E1F33;">Pilih program studi untuk melihat prediksi akreditasi</p>
        <p class="text-sm" style="color:#6b7280;">Gunakan filter di atas untuk memilih program studi dan tahun akademik, lalu klik "Hitung Prediksi".</p>
    </div>
    @endif

</div>
