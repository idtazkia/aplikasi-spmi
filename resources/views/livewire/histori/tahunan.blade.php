<div class="max-w-6xl mx-auto px-4 py-6" style="font-family:'Lexend Deca',sans-serif;">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold" style="color:#0E1F33;">Histori Tahunan</h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">
                Arsip rekapitulasi mutu per tahun akademik <span style="color:#8594A6;">(hanya-baca)</span>.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <label class="text-xs font-medium" style="color:#5B6B7E;">Tahun Akademik</label>
            <select wire:model.live="tahunId"
                class="rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-2"
                style="border:1px solid #E4E2DB;background:#FBFAF7;color:#0E1F33;min-width:200px;">
                @foreach($tahunList as $t)
                    <option value="{{ $t->id }}">
                        {{ $t->nama }}@if($t->is_aktif) — Aktif @endif
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    @if(session('rollover_msg'))
        <div class="mb-6 rounded-xl px-4 py-3 text-sm flex items-start gap-2"
             style="background:#ECFDF3;border:1px solid #B7E4C7;color:#15803d;">
            <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/></svg>
            <span>{{ session('rollover_msg') }}</span>
        </div>
    @endif

    @if($ta && $ta->is_aktif)
        <div class="mb-6 rounded-xl px-4 py-3 text-sm flex items-start gap-2"
             style="background:#FFF7ED;border:1px solid #F9D9BC;color:#9A5314;">
            <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Tahun akademik ini <strong>sedang berjalan</strong>. Angka masih dapat berubah hingga periode ditutup.</span>
        </div>
    @endif

    {{-- Ringkasan kartu --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        {{-- Standar Mutu --}}
        <div class="rounded-2xl p-5" style="background:#FBFAF7;border:1px solid #E4E2DB;">
            <div class="text-xs font-medium uppercase tracking-wide mb-2" style="color:#8594A6;">Standar Mutu</div>
            <div class="text-3xl font-semibold" style="color:#2451a8;">{{ $standarStats['sn_dikti'] + $standarStats['tambahan_pt'] + $standarStats['unit_kerja'] }}</div>
            <div class="text-xs mt-2 leading-relaxed" style="color:#5B6B7E;">
                SN-Dikti {{ $standarStats['sn_dikti'] }} · Tambahan PT {{ $standarStats['tambahan_pt'] }} · Unit {{ $standarStats['unit_kerja'] }}
            </div>
        </div>
        {{-- Monev --}}
        <div class="rounded-2xl p-5" style="background:#FBFAF7;border:1px solid #E4E2DB;">
            <div class="text-xs font-medium uppercase tracking-wide mb-2" style="color:#8594A6;">Periode Monev</div>
            <div class="text-3xl font-semibold" style="color:#2451a8;">{{ $monevPeriodes->count() }}</div>
            <div class="text-xs mt-2 leading-relaxed" style="color:#5B6B7E;">
                {{ $monevTerisi }} entri capaian · {{ $monevDinilai }} sudah dinilai
            </div>
        </div>
        {{-- AMI --}}
        <div class="rounded-2xl p-5" style="background:#FBFAF7;border:1px solid #E4E2DB;">
            <div class="text-xs font-medium uppercase tracking-wide mb-2" style="color:#8594A6;">Periode AMI</div>
            <div class="text-3xl font-semibold" style="color:#2451a8;">{{ $amiPeriodes->count() }}</div>
            <div class="text-xs mt-2 leading-relaxed" style="color:#5B6B7E;">
                {{ $amiStats['jadwal'] }} jadwal · {{ $amiStats['temuan'] }} temuan
                @if($amiStats['temuan_open']) · <span style="color:#DD650F;">{{ $amiStats['temuan_open'] }} terbuka</span>@endif
            </div>
        </div>
        {{-- RTM --}}
        <div class="rounded-2xl p-5" style="background:#FBFAF7;border:1px solid #E4E2DB;">
            <div class="text-xs font-medium uppercase tracking-wide mb-2" style="color:#8594A6;">Rapat Tinjauan (RTM)</div>
            <div class="text-3xl font-semibold" style="color:#2451a8;">{{ $rtms->count() }}</div>
            <div class="text-xs mt-2 leading-relaxed" style="color:#5B6B7E;">
                {{ $rtms->sum('keputusans_count') }} keputusan · RTL {{ $rtlStats['closed'] }}/{{ $rtlStats['total'] }} selesai
            </div>
        </div>
    </div>

    {{-- Detail Monev --}}
    <div class="mb-8">
        <h2 class="text-sm font-semibold mb-3" style="color:#0E1F33;">Periode Monitoring & Evaluasi</h2>
        <div class="rounded-2xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background:#FAFAF7;color:#5B6B7E;">
                        <th class="text-left font-medium px-4 py-2.5">Periode</th>
                        <th class="text-left font-medium px-4 py-2.5">Rentang</th>
                        <th class="text-right font-medium px-4 py-2.5">Entri Capaian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($monevPeriodes as $p)
                        <tr style="border-top:1px solid #EFEDE7;">
                            <td class="px-4 py-2.5" style="color:#0E1F33;">{{ $p->nama }}</td>
                            <td class="px-4 py-2.5" style="color:#5B6B7E;">
                                {{ $p->tanggal_mulai?->translatedFormat('d M Y') ?? '—' }}
                                – {{ $p->tanggal_selesai?->translatedFormat('d M Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-right" style="color:#2451a8;font-weight:500;">{{ $p->pelaksanaans_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center" style="color:#8594A6;">Belum ada periode Monev pada tahun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Detail AMI --}}
    <div class="mb-8">
        <h2 class="text-sm font-semibold mb-3" style="color:#0E1F33;">Periode Audit Mutu Internal</h2>
        <div class="rounded-2xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background:#FAFAF7;color:#5B6B7E;">
                        <th class="text-left font-medium px-4 py-2.5">Periode</th>
                        <th class="text-left font-medium px-4 py-2.5">Rentang</th>
                        <th class="text-right font-medium px-4 py-2.5">Jadwal</th>
                        <th class="text-left font-medium px-4 py-2.5 pl-6">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($amiPeriodes as $p)
                        <tr style="border-top:1px solid #EFEDE7;">
                            <td class="px-4 py-2.5" style="color:#0E1F33;">{{ $p->nama }}</td>
                            <td class="px-4 py-2.5" style="color:#5B6B7E;">
                                {{ $p->tanggal_mulai?->translatedFormat('d M Y') ?? '—' }}
                                – {{ $p->tanggal_selesai?->translatedFormat('d M Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-right" style="color:#2451a8;font-weight:500;">{{ $p->jadwals_count }}</td>
                            <td class="px-4 py-2.5 pl-6" style="color:#5B6B7E;">{{ ucfirst($p->status ?? '—') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center" style="color:#8594A6;">Belum ada periode AMI pada tahun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Detail RTM --}}
    <div class="mb-4">
        <h2 class="text-sm font-semibold mb-3" style="color:#0E1F33;">Rapat Tinjauan Manajemen</h2>
        <div class="rounded-2xl overflow-hidden" style="border:1px solid #E4E2DB;">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background:#FAFAF7;color:#5B6B7E;">
                        <th class="text-left font-medium px-4 py-2.5">Agenda</th>
                        <th class="text-left font-medium px-4 py-2.5">Tanggal</th>
                        <th class="text-right font-medium px-4 py-2.5">Peserta</th>
                        <th class="text-right font-medium px-4 py-2.5">Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rtms as $r)
                        <tr style="border-top:1px solid #EFEDE7;">
                            <td class="px-4 py-2.5" style="color:#0E1F33;">{{ $r->nama }}</td>
                            <td class="px-4 py-2.5" style="color:#5B6B7E;">{{ $r->tanggal?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-right" style="color:#5B6B7E;">{{ $r->pesertas_count }}</td>
                            <td class="px-4 py-2.5 text-right" style="color:#2451a8;font-weight:500;">{{ $r->keputusans_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center" style="color:#8594A6;">Belum ada RTM pada tahun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── Rollover ke tahun berikutnya (aditif) ── --}}
    @if($this->canRolloverMonev() || $this->canRolloverAmi())
    <div class="mt-10 rounded-2xl overflow-hidden" style="border:1px solid #E4E2DB;">
        <div class="flex items-center justify-between px-5 py-4" style="background:#FAFAF7;">
            <div>
                <h2 class="text-sm font-semibold" style="color:#0E1F33;">Rollover ke Tahun Berikutnya</h2>
                <p class="text-xs mt-0.5" style="color:#8594A6;">
                    Menyalin kerangka periode dari <strong>{{ $ta?->nama }}</strong> ke tahun akademik lain. Aman &amp; aditif — tidak menghapus data apa pun.
                </p>
            </div>
            <button type="button" wire:click="toggleRollover"
                class="text-sm font-medium px-4 py-2 rounded-lg flex-shrink-0"
                style="background:{{ $showRollover ? '#fff' : '#2451a8' }};color:{{ $showRollover ? '#5B6B7E' : '#fff' }};border:1px solid {{ $showRollover ? '#E4E2DB' : '#2451a8' }};">
                {{ $showRollover ? 'Tutup' : 'Mulai Rollover' }}
            </button>
        </div>

        @if($showRollover)
        <div class="px-5 py-5" style="border-top:1px solid #EFEDE7;">
            <div class="mb-5 rounded-xl px-4 py-3 text-xs flex items-start gap-2"
                 style="background:#FFF7ED;border:1px solid #F9D9BC;color:#9A5314;">
                <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Yang disalin hanya <strong>kerangka periode</strong> (nama, frekuensi, lingkup/scope). Status awal <strong>Rencana/Draft</strong> tanpa tanggal &amp; tanpa data capaian. Periode yang namanya sudah ada di tahun tujuan otomatis dilewati.</span>
            </div>

            {{-- Tahun tujuan --}}
            <div class="mb-5 flex items-center gap-2 flex-wrap">
                <label class="text-xs font-medium" style="color:#5B6B7E;">Tahun Akademik Tujuan</label>
                <select wire:model="targetTahunId"
                    class="rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-2"
                    style="border:1px solid #E4E2DB;background:#fff;color:#0E1F33;min-width:220px;">
                    <option value="">— pilih tahun tujuan —</option>
                    @foreach($tahunList as $t)
                        @if($t->id !== $tahunId)
                            <option value="{{ $t->id }}">{{ $t->nama }}@if($t->is_aktif) — Aktif @endif</option>
                        @endif
                    @endforeach
                </select>
                @error('targetTahunId') <span class="text-xs" style="color:#dc2626;">{{ $message }}</span> @enderror
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                {{-- Monev pilih --}}
                @if($this->canRolloverMonev())
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide mb-2" style="color:#8594A6;">Periode Monev</div>
                    @forelse($monevPeriodes as $p)
                        <label class="flex items-center gap-2 py-1.5 text-sm cursor-pointer" style="color:#0E1F33;">
                            <input type="checkbox" wire:model="selectedMonev" value="{{ $p->id }}"
                                   style="width:16px;height:16px;accent-color:#2451a8;">
                            <span>{{ $p->nama }}</span>
                        </label>
                    @empty
                        <p class="text-sm" style="color:#8594A6;">Tidak ada periode Monev untuk disalin.</p>
                    @endforelse
                </div>
                @endif

                {{-- AMI pilih --}}
                @if($this->canRolloverAmi())
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide mb-2" style="color:#8594A6;">Periode AMI</div>
                    @forelse($amiPeriodes as $p)
                        <label class="flex items-center gap-2 py-1.5 text-sm cursor-pointer" style="color:#0E1F33;">
                            <input type="checkbox" wire:model="selectedAmi" value="{{ $p->id }}"
                                   style="width:16px;height:16px;accent-color:#2451a8;">
                            <span>{{ $p->nama }}</span>
                        </label>
                    @empty
                        <p class="text-sm" style="color:#8594A6;">Tidak ada periode AMI untuk disalin.</p>
                    @endforelse
                </div>
                @endif
            </div>

            <div class="mt-6 flex items-center gap-3">
                <button type="button" wire:click="rollover"
                    wire:confirm="Salin periode terpilih ke tahun tujuan? Tindakan ini hanya menambah periode baru dan tidak menghapus apa pun."
                    @disabled(empty($selectedMonev) && empty($selectedAmi))
                    class="text-sm font-medium px-5 py-2.5 rounded-lg"
                    style="background:#2451a8;color:#fff;border:1px solid #2451a8;{{ (empty($selectedMonev) && empty($selectedAmi)) ? 'opacity:.5;cursor:not-allowed;' : '' }}">
                    <span wire:loading.remove wire:target="rollover">Salin Periode Terpilih</span>
                    <span wire:loading wire:target="rollover">Menyalin…</span>
                </button>
                <span class="text-xs" style="color:#8594A6;">
                    {{ count($selectedMonev) + count($selectedAmi) }} periode dipilih
                </span>
            </div>
        </div>
        @endif
    </div>
    @endif

</div>
