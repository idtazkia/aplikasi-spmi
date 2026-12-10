<div>
    @php $bisaKelolaScope = auth()->user()->can('akreditasi.manage') && ($scope === 'institusi' ? auth()->user()->canAccessAllProdi() : auth()->user()->canManageAkreditasiProdi($prodiId)); @endphp    @section('title', 'Capaian Akreditasi')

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
                Capaian <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Indikator</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Skor capaian tiap indikator per program studi & tahun akademik (otomatis dari PPEPP + rubrik)</p>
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
            <div class="flex-1">
                <label class="block text-xs font-medium mb-1.5" style="color:#374151;">Tahun Akademik</label>
                <select wire:model.live="taId"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                    onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                    onblur="this.style.borderColor=''; this.style.boxShadow=''">
                    <option value="">-- Pilih Tahun Akademik --</option>
                    @foreach($tahunAkademiks as $ta)
                    <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @if($instrument)

    {{-- Instrument info card --}}
    <div class="rounded-xl border p-4 mb-5" style="background-color:#f8faff;border-color:#c7d7f5;">
        <div class="flex flex-wrap items-center gap-4">
            <div>
                <div class="text-xs font-medium mb-0.5" style="color:#6b7280;">Lembaga Akreditasi</div>
                <div class="inline-flex items-center gap-1.5 font-semibold text-sm" style="color:#1A4F8A;">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold" style="background:#dbe7f5;color:#1A4F8A;">{{ $instrument->lembaga }}</span>
                </div>
            </div>
            <div>
                <div class="text-xs font-medium mb-0.5" style="color:#6b7280;">Instrumen Akreditasi</div>
                <div class="font-semibold text-sm" style="color:#0E1F33;">{{ $instrument->nama }}</div>
            </div>
            <div>
                <div class="text-xs font-medium mb-0.5" style="color:#6b7280;">Level</div>
                <div class="font-semibold text-sm" style="color:#0E1F33;">{{ ucfirst($instrument->level ?? '-') }}</div>
            </div>
            <div>
                <div class="text-xs font-medium mb-0.5" style="color:#6b7280;">Skor Maksimal</div>
                <div class="font-semibold text-sm" style="color:#0E1F33;">{{ number_format($instrument->skor_maksimal, 0) }}</div>
            </div>
            @if($instrument->grade_thresholds)
            <div class="flex flex-wrap gap-2 ml-auto">
                @foreach($instrument->grade_thresholds as $label => $minSkor)
                @php
                    $chipColors = [
                        'unggul'        => ['background:#dcfce7','color:#15803d'],
                        'unggul_3thn'   => ['background:#dcfce7','color:#15803d'],
                        'unggul_5thn'   => ['background:#dcfce7','color:#166534'],
                        'baik_sekali'   => ['background:#dbeafe','color:#1d4ed8'],
                        'baik'          => ['background:#fef9c3','color:#a16207'],
                        'terakreditasi' => ['background:#f1f5f9','color:#475569'],
                    ];
                    $chipStyle = isset($chipColors[$label]) ? implode(';', $chipColors[$label]) : 'background:#f1f5f9;color:#475569';
                @endphp
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium"
                      style="{{ $chipStyle }}">
                    {{ str_replace('_', ' ', ucfirst($label)) }}: ≥{{ $minSkor }}
                </span>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    {{-- Progress bar --}}
    @if($totalIndicators > 0)
    @php
        $pct = $totalIndicators > 0 ? round($filledCount / $totalIndicators * 100) : 0;
    @endphp
    <div class="mb-5">
        <div class="flex items-center justify-between text-sm mb-1.5">
            <span style="color:#374151;">
                <span class="font-semibold" style="color:#2451a8;">{{ $filledCount }}</span>
                / {{ $totalIndicators }} indikator telah diisi
            </span>
            <span class="font-semibold text-xs" style="color:#2451a8;">{{ $pct }}%</span>
        </div>
        <div class="w-full h-2.5 rounded-full" style="background-color:#e2e8f0;">
            <div class="h-2.5 rounded-full transition-all duration-500"
                 style="width:{{ $pct }}%; background-color:#2451a8;"></div>
        </div>
    </div>
    @endif

    {{-- Criteria tabs --}}
    @if($criterias->isNotEmpty())
    <div class="flex flex-wrap gap-1.5 mb-4 border-b border-slate-200 pb-3">
        @foreach($criterias as $c)
        @php
            $tabFilled = 0;
            foreach($c->indicators->where('is_arsip', false) as $ind) {
                if (isset($scores[(string) $ind->id]) && $scores[(string) $ind->id] !== '') {
                    $tabFilled++;
                }
            }
            $isActive = $activeTab === $c->kode;
        @endphp
        <button wire:click="$set('activeTab', '{{ $c->kode }}')"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
            style="{{ $isActive ? 'background-color:#2451a8;color:#ffffff;' : 'background-color:#f1f5f9;color:#374151;' }}"
            onmouseover="{{ $isActive ? '' : "this.style.backgroundColor='#e2e8f0'" }}"
            onmouseout="{{ $isActive ? '' : "this.style.backgroundColor='#f1f5f9'" }}">
            {{ $c->kode }}: {{ Str::limit($c->nama, 30) }}
            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full text-xs font-bold"
                  style="{{ $isActive ? 'background-color:rgba(255,255,255,0.25);color:#fff;' : 'background-color:#dbeafe;color:#1d4ed8;' }}">
                {{ $tabFilled }}
            </span>
        </button>
        @endforeach
    </div>

    {{-- Notice: utk LAMEMBA, status Melampaui SN-Dikti di Prediksi dihitung dari evidence dokumen
         (menu Proses Akreditasi), bukan dari pilihan dropdown di bawah — dropdown ini sbg catatan saja. --}}
    @if($instrument && $instrument->kode === 'lamemba')
    <div class="mb-4 flex items-start gap-2 px-3 py-2.5 rounded-lg border text-xs" style="background-color:#eff6ff;border-color:#bfdbfe;color:#1d4ed8;">
        <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>Status "Melampaui SN-Dikti" di halaman <b>Prediksi</b> untuk instrumen ini dihitung otomatis dari status evidence dokumen (menu <b>Proses Akreditasi</b> → tab Evidence), bukan dari pilihan dropdown di bawah. Dropdown di sini hanya catatan tambahan dan tidak memengaruhi Prediksi.</span>
    </div>
    @endif

    {{-- Active criteria table --}}
    @if($activeCriteria)
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-4">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2"
             style="background-color:#f8faff;">
            <div>
                <span class="font-semibold text-sm" style="color:#0E1F33;">{{ $activeCriteria->kode }}: {{ $activeCriteria->nama }}</span>
                @unless($instrument?->isLamBiner())
                <span class="ml-2 text-xs" style="color:#6b7280;">Bobot: {{ $activeCriteria->bobot }}%</span>
                @endunless
            </div>
            @if($bisaKelolaScope)
            <button wire:click="recomputeAuto"
                wire:loading.attr="disabled" wire:target="recomputeAuto"
                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold text-white transition-colors"
                style="background-color:#2451a8;"
                onmouseover="this.style.backgroundColor='#1a3978'" onmouseout="this.style.backgroundColor='#2451a8'">
                <svg class="w-3.5 h-3.5" wire:loading.remove wire:target="recomputeAuto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <svg class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="recomputeAuto" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                <span wire:loading.remove wire:target="recomputeAuto">Hitung Otomatis dari PPEPP</span>
                <span wire:loading wire:target="recomputeAuto">Menghitung…</span>
            </button>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="spmi-table">
                <thead>
                    <tr>
                        <th style="width:40px;">No</th>
                        <th style="width:80px;">Kode</th>
                        <th>Nama Indikator</th>
                        <th style="width:150px;">Metode / Sumber</th>
                        <th class="text-center" style="width:90px;">Rentang TS</th>
                        <th class="text-center" style="width:180px;">Penilaian</th>
                        <th class="text-center" style="width:80px;">Maks</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        // Sembunyikan indikator lama yang diarsip; kelompokkan per dimensi resmi.
                        $rows = $activeCriteria->indicators->where('is_arsip', false)->sortBy('urutan')->values();
                        $curDim = null;
                    @endphp
                    @foreach($rows as $i => $ind)
                    @php
                        $key = (string) $ind->id;
                        $isFilled = isset($scores[$key]) && $scores[$key] !== '';
                        $isAuto = $ind->isOtomatis();
                        $isBiner = $ind->metode_skor === 'kualitatif';
                        $sumber = $meta[$key]['sumber'] ?? null;
                        $maks = (int) $ind->skor_maks;
                    @endphp
                    @if($ind->dimensi && $ind->dimensi !== $curDim)
                        @php $curDim = $ind->dimensi; @endphp
                        <tr><td colspan="7" class="px-4 py-1.5 text-[11px] font-bold uppercase tracking-wide" style="background-color:#eef2ff;color:#4338ca;">{{ $curDim }}</td></tr>
                    @endif
                    <tr style="{{ $i % 2 !== 0 ? 'background-color:#fafafa;' : '' }}">
                        <td class="px-4 py-3 text-xs" style="color:#6b7280;">{{ $i + 1 }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-mono font-semibold"
                                  style="background-color:#dbeafe;color:#1d4ed8;">{{ $ind->kode }}</span>
                        </td>
                        <td class="px-4 py-3 text-sm" style="color:#0E1F33;">
                            {{ $ind->nama }}
                            @if($ind->syarat_perlu)
                                <span class="ml-1 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-bold align-middle" style="background-color:#fee2e2;color:#b91c1c;" title="Indikator syarat perlu — wajib melampaui untuk status Unggul">★ SYARAT PERLU</span>
                            @endif
                            @if(!empty($ind->related_iku_ids))
                                @php
                                    $tahunSekarang = (string) (\App\Models\TahunAkademik::find($taId)?->tahun_mulai);
                                    $relatedIkus = $ind->relatedIkus();
                                @endphp
                                <div class="mt-1 text-[10px] leading-tight" style="color:#7c3aed;">
                                    💡 Terkait Renstra FEBS:
                                    @foreach($relatedIkus as $i2 => $iku)
                                        {{ $iku->nama }} (target {{ $iku->target_tahunan[$tahunSekarang] ?? $iku->target ?? '-' }}){{ !$loop->last ? '; ' : '' }}
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($isAuto)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                      style="background-color:#ecfdf5;color:#047857;">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    {{ $ind->metodeLabel() }}
                                </span>
                                @if($sumber)
                                    <div class="text-[10px] mt-1 leading-tight" style="color:#6b7280;">{{ $sumber }}</div>
                                @endif
                            @elseif($isBiner)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                      style="background-color:#eef2ff;color:#4338ca;">{{ $maks >= 2 ? 'Memenuhi / Melampaui?' : 'Melampaui SN-Dikti?' }}</span>
                                @if(! $isFilled)
                                    @php $buktiDok = $buktiPerIndikator[$ind->id] ?? null; @endphp
                                    @if($buktiDok)
                                        @php
                                            $dokStyle = match($buktiDok['status']) {
                                                'valid' => 'background-color:#f0fdf4;color:#15803d;',
                                                'tidak_valid' => 'background-color:#fef2f2;color:#b91c1c;',
                                                'perlu_revisi' => 'background-color:#fff4ec;color:#c2410c;',
                                                default => 'background-color:#fffbeb;color:#92400e;',
                                            };
                                            $dokLabel = match($buktiDok['status']) {
                                                'valid' => '✓ Bukti dokumen: Valid',
                                                'tidak_valid' => '✗ Bukti dokumen: Tidak Valid',
                                                'perlu_revisi' => '⚠ Bukti dokumen: Perlu Revisi',
                                                default => '● Ada bukti dokumen, belum diverifikasi',
                                            };
                                        @endphp
                                        <div class="mt-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold" style="{{ $dokStyle }}"
                                             title="{{ $buktiDok['jumlah'] }} dokumen diunggah di menu Proses Akreditasi">{{ $dokLabel }}</div>
                                    @elseif(isset($buktiOrientasi))
                                        @if($buktiOrientasi['ada_bukti'])
                                            <div class="mt-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold" style="background-color:#fffbeb;color:#92400e;"
                                                 title="{{ $buktiOrientasi['jumlah_realisasi_renop'] }} realisasi Renop · {{ $buktiOrientasi['jumlah_realisasi_iku'] }} realisasi IKU, dari {{ $buktiOrientasi['jumlah_sasaran'] }} Sasaran Strategis terkait — belum ada dokumen diunggah">
                                                ● Ada realisasi Renop/IKU, belum ada dokumen
                                            </div>
                                        @else
                                            <div class="mt-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold" style="background-color:#f1f5f9;color:#64748b;">
                                                ○ Belum ada bukti
                                            </div>
                                        @endif
                                    @else
                                        <div class="mt-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold" style="background-color:#f1f5f9;color:#64748b;">
                                            ○ Belum ada bukti
                                        </div>
                                    @endif
                                @endif
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                      style="background-color:#fef3c7;color:#b45309;">Rubrik Penilaian</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            @unless($isBiner)
                            <select wire:change="setRentang({{ $ind->id }}, $event.target.value)"
                                    class="text-xs border rounded-lg px-1.5 py-1 focus:outline-none" style="border-color:#E4E2DB;color:#0E1F33;"
                                    title="Rentang tahun data (sesuai matriks lembaga)">
                                <option value="1" @selected((int)$ind->rentang_tahun === 1)>TS</option>
                                <option value="3" @selected((int)$ind->rentang_tahun === 3)>3 thn</option>
                                <option value="5" @selected((int)$ind->rentang_tahun === 5)>5 thn</option>
                            </select>
                            @else
                            <span class="text-[10px]" style="color:#cbd5e1;">—</span>
                            @endunless
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if($isAuto)
                                {{-- Otomatis: read-only, hasil hitung dari PPEPP --}}
                                <span class="inline-block px-3 py-1.5 rounded-lg text-sm font-bold"
                                      style="{{ $isFilled ? 'background-color:#ecfdf5;color:#047857;' : 'background-color:#f1f5f9;color:#94a3b8;' }}">
                                    {{ $isFilled ? number_format((float)$scores[$key], 2) : '—' }}
                                </span>
                                @unless($isFilled)
                                    <div class="text-[10px] mt-1" style="color:#94a3b8;">menunggu data PPEPP</div>
                                @endunless
                            @elseif($isBiner && $maks >= 2)
                                {{-- Ternary LAMSPAK: Tidak Memenuhi(0) / Memenuhi(1) / Melampaui SN-Dikti(2) --}}
                                <select wire:model.lazy="scores.{{ $ind->id }}"
                                    class="w-44 px-2 py-1.5 text-sm rounded-lg border focus:outline-none transition-colors"
                                    style="{{ !$isFilled ? 'background-color:#ffffff;border-color:#cbd5e1;color:#0E1F33;' : ((float)$scores[$key] >= 2 ? 'background-color:#f0fdf4;border-color:#86efac;color:#15803d;' : ((float)$scores[$key] >= 1 ? 'background-color:#eff6ff;border-color:#bfdbfe;color:#1d4ed8;' : 'background-color:#fef2f2;border-color:#fecaca;color:#b91c1c;')) }}">
                                    <option value="">— pilih —</option>
                                    <option value="2">2 — Melampaui SN-Dikti</option>
                                    <option value="1">1 — Memenuhi</option>
                                    <option value="0">0 — Tidak Memenuhi</option>
                                </select>
                            @elseif($isBiner)
                                {{-- Biner LAMEMBA: Melampaui / Belum --}}
                                <select wire:model.lazy="scores.{{ $ind->id }}"
                                    class="w-40 px-2 py-1.5 text-sm rounded-lg border focus:outline-none transition-colors"
                                    style="{{ $isFilled ? ((float)$scores[$key] >= 1 ? 'background-color:#f0fdf4;border-color:#86efac;color:#15803d;' : 'background-color:#fef2f2;border-color:#fecaca;color:#b91c1c;') : 'background-color:#ffffff;border-color:#cbd5e1;color:#0E1F33;' }}">
                                    <option value="">— pilih —</option>
                                    <option value="1">Melampaui SN-Dikti</option>
                                    <option value="0">Belum melampaui</option>
                                </select>
                            @else
                                {{-- Rubrik: pilih level, bukan ketik bebas --}}
                                <select wire:model.lazy="scores.{{ $ind->id }}"
                                    class="w-32 px-2 py-1.5 text-sm rounded-lg border focus:outline-none transition-colors"
                                    style="{{ $isFilled ? 'background-color:#f0fdf4;border-color:#86efac;color:#15803d;' : 'background-color:#ffffff;border-color:#cbd5e1;color:#0E1F33;' }}">
                                    <option value="">— pilih —</option>
                                    @for($lvl = 1; $lvl <= $maks; $lvl++)
                                        <option value="{{ $lvl }}"
                                            @if(($ind->rubrik_deskriptor['' . $lvl] ?? null)) title="{{ $ind->rubrik_deskriptor[''.$lvl] }}" @endif>
                                            {{ $lvl }} — {{ ['1'=>'Kurang','2'=>'Cukup','3'=>'Baik','4'=>'Sangat Baik'][''.$lvl] ?? 'Level '.$lvl }}
                                        </option>
                                    @endfor
                                </select>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center text-xs font-medium" style="color:#374151;">{{ $ind->skor_maks }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 flex justify-end" style="background-color:#f8faff;">
            @if($bisaKelolaScope)
            <button wire:click="saveCriteria({{ $activeCriteria->id }})"
                wire:loading.attr="disabled"
                wire:target="saveCriteria"
                class="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-semibold text-white transition-colors"
                style="background-color:#f07820;"
                onmouseover="this.style.backgroundColor='#d96010'"
                onmouseout="this.style.backgroundColor='#f07820'">
                <span wire:loading.remove wire:target="saveCriteria">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span wire:loading wire:target="saveCriteria">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                </span>
                <span wire:loading.remove wire:target="saveCriteria">Simpan Kriteria Ini</span>
                <span wire:loading wire:target="saveCriteria">Menyimpan...</span>
            </button>
            @endif
        </div>
    </div>
    @endif

    @endif

    @else
    {{-- Empty state --}}
    <div class="flex flex-col items-center justify-center py-20 rounded-xl border border-dashed border-slate-300"
         style="background-color:#f8faff;">
        <svg class="w-14 h-14 mb-4" style="color:#c7d7f5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
        </svg>
        <p class="text-base font-semibold mb-1" style="color:#0E1F33;">Pilih program studi untuk mulai mengisi data capaian</p>
        <p class="text-sm" style="color:#6b7280;">Gunakan filter di atas untuk memilih program studi dan tahun akademik.</p>
    </div>
    @endif

</div>
