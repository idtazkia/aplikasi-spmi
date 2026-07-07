<div class="w-full space-y-5">
    @php $bisaKelola = auth()->user()->canManageAkreditasiProdi($prodiId); @endphp    <div class="flex justify-between items-end gap-6 flex-wrap">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Akreditasi · Data Kuantitatif
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Data Metrik <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">LKPS</span>
            </h1>
            @if($prodiId)
            <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                <span class="text-xs font-medium" style="color:#6b7280;">Lembaga Akreditasi:</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold" style="background:#dbe7f5;color:#1A4F8A;">{{ $lembaga ?? 'belum diset' }}</span>
            </div>
            @endif
            <p class="text-sm mt-1" style="color:#5B6B7E;">Angka kinerja prodi (dosen, mahasiswa, penelitian, dll) — sumber skor indikator otomatis. Selaras terminologi PDDikti.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#dcfce7;color:#15803d;border-left:4px solid #16a34a;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;">{{ session('error') }}</div>
    @endif

    {{-- Pemilih + aksi --}}
    <div class="bg-white rounded-xl p-4 shadow-sm">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-[220px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Program Studi</label>
                <select wire:model.live="prodiId" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
                    <option value="">— pilih prodi —</option>
                    @foreach($prodis as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }} ({{ strtoupper($p->jenjang) }}) — {{ $p->instrument?->lembaga ?? 'lembaga belum diset' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[160px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Tahun Akademik</label>
                <select wire:model.live="taId" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
                    <option value="">— pilih —</option>
                    @foreach($tahunAkademiks as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1"></div>
            <button wire:click="unduhTemplate" class="px-3 py-2 text-sm font-medium rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">
                ↓ Template Excel
            </button>
        </div>

        @if($prodiId)
        {{-- ID PDDikti prodi (untuk konektor Feeder) --}}
        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-end gap-2">
            <div class="min-w-[320px]">
                <label class="text-xs font-semibold text-slate-600 uppercase tracking-wider">ID Prodi PDDikti (UUID)</label>
                <input type="text" wire:model="idProdiPddikti" placeholder="mis. 60b4f639-c3be-43f1-916b-3235bfb3fd64"
                    class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
            </div>
            @if($bisaKelola)<button wire:click="simpanIdPddikti" class="px-3 py-2 text-xs font-semibold rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Simpan ID</button>@endif
            <div class="text-[11px] text-slate-400 max-w-md">Diisi otomatis via <code>php artisan pddikti:map-prodi</code> (cocokkan nama), atau tempel manual dari Feeder.</div>
        </div>
        @endif

        @if($prodiId && $taId && $bisaKelola)
        {{-- Import --}}
        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2">
                <input type="file" wire:model="fileImport" accept=".xlsx,.xls"
                    class="text-xs file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:text-white file:bg-[#2451a8] file:cursor-pointer">
                <button wire:click="importExcel" wire:loading.attr="disabled" wire:target="importExcel,fileImport"
                    class="px-3 py-1.5 text-xs font-semibold rounded-lg text-white" style="background:#16a34a;">
                    <span wire:loading.remove wire:target="importExcel">Impor dari Excel</span>
                    <span wire:loading wire:target="importExcel">Mengimpor…</span>
                </button>
            </div>
            <div wire:loading wire:target="fileImport" class="text-xs text-slate-500">Mengunggah…</div>
            @error('fileImport') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            <div class="text-[11px] text-slate-400">Format: kolom <code>kode_metrik</code> & <code>nilai</code> (unduh template di atas).</div>

            <div class="flex-1"></div>
            {{-- Sinkron langsung dari PDDikti Feeder (Fase 2) --}}
            <button wire:click="sinkronPddikti" wire:loading.attr="disabled" wire:target="sinkronPddikti"
                class="px-3 py-1.5 text-xs font-semibold rounded-lg text-white inline-flex items-center gap-1.5"
                style="background:#7c3aed;" title="Tarik data mahasiswa & dosen langsung dari PDDikti Feeder">
                <svg class="w-3.5 h-3.5" wire:loading.remove wire:target="sinkronPddikti" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <svg class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="sinkronPddikti" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                <span wire:loading.remove wire:target="sinkronPddikti">Sinkron PDDikti</span>
                <span wire:loading wire:target="sinkronPddikti">Menyinkron…</span>
            </button>

            {{-- Sinkron portofolio dosen dari SISTER (publikasi/penelitian/PkM) --}}
            <button wire:click="sinkronSister" wire:loading.attr="disabled" wire:target="sinkronSister"
                class="px-3 py-1.5 text-xs font-semibold rounded-lg text-white inline-flex items-center gap-1.5"
                style="background:#0e7490;" title="Tarik publikasi, penelitian & PkM dosen dari SISTER">
                <svg class="w-3.5 h-3.5" wire:loading.remove wire:target="sinkronSister" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <svg class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="sinkronSister" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                <span wire:loading.remove wire:target="sinkronSister">Sinkron SISTER</span>
                <span wire:loading wire:target="sinkronSister">Menyinkron…</span>
            </button>

            {{-- Sinkron penerimaan dari SPMB (mahasiswa diterima per prodi/tahun) --}}
            <button wire:click="sinkronSpmb" wire:loading.attr="disabled" wire:target="sinkronSpmb"
                class="px-3 py-1.5 text-xs font-semibold rounded-lg text-white inline-flex items-center gap-1.5"
                style="background:#15803d;" title="Tarik mahasiswa diterima per prodi/tahun dari sistem SPMB">
                <svg class="w-3.5 h-3.5" wire:loading.remove wire:target="sinkronSpmb" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <svg class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="sinkronSpmb" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                <span wire:loading.remove wire:target="sinkronSpmb">Sinkron SPMB</span>
                <span wire:loading wire:target="sinkronSpmb">Menyinkron…</span>
            </button>
        </div>
        @endif
    </div>

    @if($prodiId && $taId)
        {{-- Form metrik per kategori --}}
        @foreach($metrik as $kategori => $items)
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-100" style="background:#f8faff;">
                <span class="font-semibold text-sm capitalize" style="color:#0E1F33;">{{ $kategori }}</span>
            </div>
            <table class="spmi-table">
                <tbody>
                    @foreach($items as $m)
                    @php $bisaDetail = in_array($m->kode, ['JML_MHS_AKTIF','JML_DOSEN_TETAP','JML_DOSEN_S3','JML_PUBLIKASI','JML_PENELITIAN','JML_PKM','JML_DOSEN_LEKTOR','JML_DOSEN_SERDOS','JML_DITERIMA','JML_PENDAFTAR'], true); @endphp
                    <tr class="{{ $bisaDetail ? 'hover:bg-blue-50/40' : '' }}">
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs px-2 py-0.5 rounded" style="background:#dbeafe;color:#1d4ed8;">{{ $m->kode }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            @if($bisaDetail)
                                <a href="{{ route('akreditasi.lkps-detail', ['prodi' => $prodiId, 'kode' => $m->kode]) }}" wire:navigate
                                   class="font-medium hover:underline inline-flex items-center gap-1" style="color:#1d4ed8;">
                                    {{ $m->nama }}
                                    <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                                <span class="text-[10px] text-slate-400 ml-1">lihat detail</span>
                            @else
                                {{ $m->nama }}
                            @endif
                            @if($m->referensi_pddikti)<div class="text-[10px] text-slate-400">PDDikti: {{ $m->referensi_pddikti }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500 w-24">{{ $m->satuan }}</td>
                        <td class="px-4 py-3 w-44 text-right" onclick="event.stopPropagation()">
                            <input type="text" inputmode="decimal" wire:model.blur="nilai.{{ $m->id }}"
                                class="w-40 px-2 py-1.5 text-sm text-right rounded-lg border border-slate-300 focus:outline-none focus:ring-2 tabular-nums" style="--tw-ring-color:#2451a8;"
                                placeholder="0">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endforeach

        @if($bisaKelola)
        <div class="flex items-center justify-end gap-3">
            <button wire:click="simpan" class="px-5 py-2 rounded-lg text-sm font-semibold text-white shadow" style="background:#2451a8;">
                Simpan Data Metrik
            </button>
            <button wire:click="hitungSkor" class="px-5 py-2 rounded-lg text-sm font-semibold text-white shadow" style="background:#f07820;">
                Hitung Skor Akreditasi
            </button>
        </div>
        @endif
    @else
        <div class="bg-white rounded-xl p-12 shadow-sm text-center text-slate-500 text-sm">
            Pilih program studi & tahun akademik untuk mulai mengisi data LKPS.
        </div>
    @endif
</div>
