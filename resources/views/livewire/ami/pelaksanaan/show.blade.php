<div id="pelaksanaan-page">
    {{-- Font Manrope khusus halaman ini (mengikuti referensi tampilan) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        #pelaksanaan-page { font-family: 'Manrope', 'Lexend Deca', system-ui, sans-serif; letter-spacing: -0.01em; }
    </style>
    @php
        $bisaJalankan = auth()->user()->canConductAmi($jadwal);
        $bisaFinalisasi = auth()->user()->canFinalizeAmi($jadwal);
    @endphp
    @section('title', 'Pelaksanaan Audit')
    @unless($bisaJalankan)
    <div class="mb-4 flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm" style="background:#fff7ed;border:1px solid #fed7aa;color:#9a3412">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
        Mode pengawasan (read-only). Anda belum ditugaskan sebagai auditor pada jadwal ini, jadi tidak bisa mengisi/menilai.
    </div>
    @endunless
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.jadwal.index') }}" class="text-slate-400 hover:text-slate-600">Jadwal</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Pelaksanaan</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <div class="mb-4 flex items-center justify-between gap-3 flex-wrap">
        <a href="{{ route('ami.jadwal.index', ['periode' => $jadwal->ami_periode_id]) }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Jadwal
        </a>
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-xs font-medium text-slate-400">Cetak Formulir:</span>
            <a href="{{ route('ami.form.surat-tugas', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="Surat Tugas / Pemberitahuan Pelaksanaan Audit">Surat Tugas</a>
            <a href="{{ route('ami.form.rencana', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5" title="FM-AMI/01 Rencana Audit">FM-01 Rencana</a>
            <a href="{{ route('ami.form.checklist', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5" title="FM-AMI/02 Checklist Audit">FM-02 Checklist</a>
            <a href="{{ route('ami.form.daftar-hadir', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5" title="FM-AMI/05 Daftar Hadir">FM-05 Daftar Hadir</a>
            <a href="{{ route('ami.form.ptk-jadwal', $jadwal) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca" title="FM-AMI/03 PTK semua temuan jadwal ini">FM-03 PTK (semua temuan)</a>
        </div>
    </div>

    {{-- Hero --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-wrap items-center gap-2 mb-2">
            @php
                $sc = match($jadwal->status) {
                    'terjadwal'   => ['bg' => 'rgba(219,234,254,0.25)', 'color' => '#93c5fd', 'label' => 'Terjadwal'],
                    'berlangsung' => ['bg' => 'rgba(254,237,213,0.25)', 'color' => '#fdba74', 'label' => 'Berlangsung'],
                    'selesai'     => ['bg' => 'rgba(220,252,231,0.2)', 'color' => '#86efac', 'label' => 'Selesai'],
                    default       => ['bg' => 'rgba(241,245,249,0.2)', 'color' => '#cbd5e1', 'label' => ucfirst($jadwal->status)],
                };
            @endphp
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border" style="background:{{ $sc['bg'] }};color:{{ $sc['color'] }};border-color:rgba(255,255,255,0.2)">{{ $sc['label'] }}</span>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs bg-white/10 text-blue-100 border border-white/20">
                {{ $jadwal->tanggal_pelaksanaan?->translatedFormat('d F Y') }}
                @if($jadwal->jam_mulai) · {{ substr($jadwal->jam_mulai, 0, 5) }}@if($jadwal->jam_selesai) – {{ substr($jadwal->jam_selesai, 0, 5) }}@endif @endif
            </span>
        </div>
        <h2 class="text-xl font-bold leading-tight text-white">{{ $jadwal->auditiUnit?->nama_unit }}</h2>
        <p class="text-sm text-blue-200 mt-1">{{ $jadwal->periode?->nama }}</p>
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
            @php $pimpinanAuditi = $jadwal->auditiUnit?->pimpinan(); @endphp
            <span class="flex items-center gap-1" title="Pimpinan unit auditi">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-2a4 4 0 014-4h4a4 4 0 014 4v2M7 7a4 4 0 108 0 4 4 0 00-8 0zm10 14v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                Pimpinan Auditi: {{ $pimpinanAuditi?->nama_lengkap ?? 'belum ditetapkan' }}
            </span>
            @if($jadwal->leadAuditor)
            <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                Lead: {{ $jadwal->leadAuditor->user?->nama_lengkap }}
            </span>
            @endif
            @if($jadwal->ruangan)
            <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                {{ $jadwal->ruangan }}
            </span>
            @endif
            <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                {{ $scopeStandars->count() }} standar scope · {{ $stats['total'] }} butir checklist
            </span>
        </div>
    </div>

    {{-- Dokumen Periode AMI (SK + Korespondensi) — dapat dibuka auditor --}}
    @php $skDoc = $jadwal->periode?->skDocument; $korDocs = $jadwal->periode?->korespondensiDocs ?? collect(); @endphp
    @if($skDoc || $korDocs->isNotEmpty())
    <div class="bg-white rounded-xl border border-slate-200 p-4 mb-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mb-2">Dokumen Periode AMI</p>
        <div class="flex flex-wrap gap-2">
            @if($skDoc)
            <a href="{{ route('ami.periode.dokumen.download', [$jadwal->ami_periode_id, $skDoc->id]) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium border border-blue-200 text-blue-700 bg-blue-50 hover:bg-blue-100">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                SK Periode
            </a>
            @endif
            @foreach($korDocs as $doc)
            <a href="{{ route('ami.periode.dokumen.download', [$jadwal->ami_periode_id, $doc->id]) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium border border-slate-200 text-slate-600 hover:bg-slate-50">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span class="truncate max-w-[180px]">{{ $doc->nama_file ?: $doc->nama }}</span>
            </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Stats (disembunyikan di tab checklist — sudah ada kartu Progres Penilaian di kolom kiri) --}}
    @if($activeTab !== 'checklist')
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-5">
        @foreach([
            ['Total Checklist', $stats['total'],          '#2451a8'],
            ['Memenuhi',        $stats['memenuhi'],        '#16a34a'],
            ['Melampaui',       $stats['melampaui'],       '#0d9488'],
            ['Belum Memenuhi',  $stats['belum_memenuhi'],  '#f07820'],
            ['Menyimpang',      $stats['menyimpang'],      '#dc2626'],
            ['Belum Dinilai',   $stats['belum'],           '#94a3b8'],
        ] as $st)
        <div class="bg-white rounded-xl border border-slate-200 p-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 rounded-t-xl" style="background:{{ $st[2] }}"></div>
            <p class="text-xs font-medium text-slate-500 mb-1">{{ $st[0] }}</p>
            <p class="text-2xl font-bold" style="color:#0E1F33">{{ $st[1] }}</p>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Absensi & Dokumentasi (menyatu dengan pelaksanaan audit) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
        {{-- Absensi (collapsible, tertutup default) --}}
        <div x-data="{open:false}" class="bg-white rounded-xl border border-slate-200 overflow-hidden self-start">
            <button type="button" @click="open=!open" class="w-full px-5 py-3 flex items-center justify-between" :style="open ? 'background:#f8fafc' : 'background:#fff'">
                <h3 class="text-sm font-bold text-slate-700 flex items-center gap-2">Absensi Pelaksanaan Audit
                    <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full text-xs font-semibold" style="background:#dbe7f5;color:#1A4F8A">{{ collect($pesertaList)->where('user_id','!=',null)->count() }}</span>
                </h3>
                <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open?'rotate-180':''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="open" x-collapse style="display:none" class="border-t border-slate-100">
            @if($bisaJalankan)
            <div class="px-4 pt-3 flex justify-end">
                <button wire:click="addPeserta" type="button" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold text-white" style="background:#2451a8">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah
                </button>
            </div>
            @endif
            <div class="p-4 pt-2 space-y-2">
                @forelse($pesertaList as $idx => $p)
                <div class="flex items-center gap-2" wire:key="abs-{{ $idx }}">
                    @if($bisaJalankan)
                    <select wire:model="pesertaList.{{ $idx }}.user_id" class="flex-1 min-w-0 px-2.5 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                        <option value="">— Pilih nama —</option>
                        @foreach($daftarUser as $du)<option value="{{ $du->id }}">{{ $du->nama_lengkap }}</option>@endforeach
                    </select>
                    <input wire:model="pesertaList.{{ $idx }}.jabatan" type="text" placeholder="Jabatan" class="w-28 px-2.5 py-2 border border-slate-300 rounded-lg text-sm">
                    <select wire:model="pesertaList.{{ $idx }}.pihak" class="w-24 px-2 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                        <option value="auditor">Auditor</option>
                        <option value="auditi">Auditi</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                    <button wire:click="removePeserta({{ $idx }})" type="button" class="p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @else
                    <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200 text-xs">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-bold text-white" style="background:{{ ($p['pihak'] ?? '') === 'auditor' ? '#2451a8' : '#f07820' }}">{{ strtoupper(substr($p['nama'] ?? '?',0,1)) }}</span>
                        <span class="font-medium text-slate-700">{{ $p['nama'] ?? '' }}</span>
                        <span class="text-slate-400">{{ $p['jabatan'] ?? '' }}</span>
                    </div>
                    @endif
                </div>
                @empty
                <p class="text-xs text-slate-400 py-4 text-center">Belum ada peserta.</p>
                @endforelse

                @if($bisaJalankan)
                <div class="pt-2 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <p class="text-[11px] text-slate-400">Nama dipilih dari pengguna terdaftar.</p>
                        @if($absensiPesan)
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-green-600" wire:loading.remove wire:target="saveAbsensi">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                {{ $absensiPesan }}
                            </span>
                        @endif
                    </div>
                    <button wire:click="saveAbsensi" type="button" wire:loading.attr="disabled" wire:target="saveAbsensi" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-white text-sm font-semibold disabled:opacity-60" style="background:#16a34a">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span wire:loading.remove wire:target="saveAbsensi">Simpan Absensi</span>
                        <span wire:loading wire:target="saveAbsensi">Menyimpan...</span>
                    </button>
                </div>
                @endif
            </div>
            </div>{{-- /x-collapse absensi --}}
        </div>

        {{-- Dokumentasi Foto (collapsible, tertutup default) --}}
        <div x-data="{open:false}" class="bg-white rounded-xl border border-slate-200 overflow-hidden self-start">
            <button type="button" @click="open=!open" class="w-full px-5 py-3 flex items-center justify-between" :style="open ? 'background:#f8fafc' : 'background:#fff'">
                <h3 class="text-sm font-bold text-slate-700 flex items-center gap-2">Dokumentasi Foto
                    <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full text-xs font-semibold" style="background:#dbe7f5;color:#1A4F8A">{{ $dokumentasiFotos->count() }}</span>
                </h3>
                <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open?'rotate-180':''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="open" x-collapse style="display:none" class="p-4 border-t border-slate-100">
                @if($bisaJalankan)
                <label class="flex flex-col items-center justify-center gap-1.5 mb-3 px-4 py-5 rounded-xl border-2 border-dashed border-slate-300 cursor-pointer hover:bg-slate-50 hover:border-blue-300 transition">
                    <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span class="text-xs font-semibold text-slate-600">Pilih foto (bisa beberapa sekaligus)</span>
                    <span class="text-[11px] text-slate-400">Otomatis terunggah · maks 10MB/foto · bisa menambah berkali-kali</span>
                    <input type="file" wire:model="fotoUploads" multiple accept="image/*" class="hidden">
                </label>
                <div wire:loading wire:target="fotoUploads" class="flex items-center gap-2 text-xs text-blue-600 mb-2">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    Mengunggah foto…
                </div>
                @error('fotoUploads.*')<p class="text-xs text-red-500 mb-2">{{ $message }}</p>@enderror
                @endif

                @if($dokumentasiFotos->count())
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                    @foreach($dokumentasiFotos as $foto)
                    <div class="rounded-lg overflow-hidden border border-slate-200 bg-white" wire:key="foto-{{ $foto->id }}">
                        <a href="{{ asset('storage/'.$foto->file_path) }}" target="_blank" rel="noopener" class="block aspect-square overflow-hidden">
                            <img src="{{ asset('storage/'.$foto->file_path) }}" alt="Dokumentasi" class="w-full h-full object-cover">
                        </a>
                        @if($bisaJalankan)
                        <button wire:click="deleteFoto({{ $foto->id }})" wire:confirm="Hapus foto dokumentasi ini?"
                                wire:loading.attr="disabled" wire:target="deleteFoto({{ $foto->id }})"
                                class="w-full flex items-center justify-center gap-1.5 px-2 py-1.5 text-xs font-semibold text-red-600 border-t border-slate-100 hover:bg-red-50 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Hapus
                        </button>
                        @endif
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-xs text-slate-400 py-4 text-center">Belum ada foto dokumentasi.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Opening/Closing dihilangkan: absensi & dokumentasi kini menyatu dengan pelaksanaan audit di atas. --}}
    @if(false)
    @php
        $jenisKey = 'opening';
        $logs = collect();
        $tabColor = '#2451a8';
    @endphp
    <div class="flex items-center justify-between mb-3">
        <p class="text-sm text-slate-500">
            @if($activeTab === 'opening') Pembukaan audit: konfirmasi scope, jadwal, dan tim auditor.
            @else Penutupan audit: penyampaian temuan, kesimpulan, dan RTL. @endif
        </p>
        @if($bisaJalankan)
        <a href="{{ route('ami.pelaksanaan.visit.create', ['jadwal' => $jadwal->id, 'jenis' => $jenisKey]) }}"
            class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Catatan
        </a>
        @endif
    </div>
    <div class="space-y-3">
        @forelse($logs as $v)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $tabColor }}">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
                <div>
                    <p class="font-semibold text-sm text-slate-800">{{ $v->jenisLabel() }}</p>
                    <p class="text-xs text-slate-500">{{ $v->tanggal_jam?->translatedFormat('d F Y · H:i') }}</p>
                </div>
                <div class="flex items-center gap-1">
                    @if($bisaJalankan)
                    <a href="{{ route('ami.pelaksanaan.visit.edit', ['jadwal' => $jadwal->id, 'visit' => $v->id]) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </a>
                    @endif
                    @if($bisaFinalisasi)
                    <button wire:click="deleteVisit({{ $v->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @endif
                </div>
            </div>
            <div class="px-5 py-4">
                @if(!empty($v->peserta))
                <div class="mb-3">
                    <h4 class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-2">Peserta ({{ count($v->peserta) }})</h4>
                    <div class="flex flex-wrap gap-2">
                        @foreach($v->peserta as $p)
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200">
                            <div class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-bold text-white" style="background:{{ $p['pihak'] === 'auditor' ? '#2451a8' : '#f07820' }}">
                                {{ strtoupper(substr($p['nama'] ?? '?', 0, 1)) }}
                            </div>
                            <div class="text-xs">
                                <p class="font-medium text-slate-700">{{ $p['nama'] ?? '' }}</p>
                                <p class="text-slate-400">{{ $p['jabatan'] ?? '' }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                @if($v->notulen)
                <h4 class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-2">Notulen</h4>
                <div class="prose prose-sm max-w-none text-slate-700">{!! $v->notulen !!}</div>
                @endif
                @if($v->pencatat)
                <p class="text-xs text-slate-400 mt-3">Dicatat oleh: {{ $v->pencatat->nama_lengkap }}</p>
                @endif
            </div>
        </div>
        @empty
        <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
            <p class="text-sm text-slate-400 mb-2">Belum ada catatan {{ $tabs[$activeTab] }}.</p>
            @if($bisaJalankan)
            <a href="{{ route('ami.pelaksanaan.visit.create', ['jadwal' => $jadwal->id, 'jenis' => $jenisKey]) }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Catatan
            </a>
            @endif
        </div>
        @endforelse
    </div>
    @endif

    {{-- Tab: Checklist --}}
    @if($activeTab === 'checklist')
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-5">
        {{-- Sidebar: progres + standar scope --}}
        <div class="lg:col-span-1 space-y-4">
            {{-- ── Progres Penilaian (gauge + rincian status) ── --}}
            @php
                $totAll = $stats['total'];
                $dinilaiAll = $totAll - $stats['belum'];
                $pctAll = $totAll > 0 ? (int) round($dinilaiAll / $totAll * 100) : 0;
                $ringAll = $pctAll >= 80 ? '#16a34a' : ($pctAll >= 40 ? '#2451a8' : '#f07820');
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xs font-bold tracking-widest uppercase text-slate-500">Progres Penilaian</h3>
                    <span class="text-xs font-bold" style="color:{{ $ringAll }}">{{ $pctAll }}%</span>
                </div>
                <div class="flex items-center gap-4">
                    <div class="relative flex-shrink-0" style="width:66px;height:66px">
                        <svg viewBox="0 0 36 36" style="width:66px;height:66px;transform:rotate(-90deg)">
                            <circle cx="18" cy="18" r="15.915" fill="none" stroke="#eef2f7" stroke-width="3.6"/>
                            <circle cx="18" cy="18" r="15.915" fill="none" stroke="{{ $ringAll }}" stroke-width="3.6" stroke-linecap="round" stroke-dasharray="{{ $pctAll }} 100"/>
                        </svg>
                        <span class="absolute inset-0 flex items-center justify-center text-sm font-bold" style="color:{{ $ringAll }}">{{ $pctAll }}%</span>
                    </div>
                    <p class="text-sm font-semibold text-slate-700 leading-snug">{{ $dinilaiAll }} dari {{ $totAll }}<br><span class="text-xs font-normal text-slate-400">butir dinilai</span></p>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 text-xs">
                    @foreach(['memenuhi'=>['Memenuhi','#16a34a'],'melampaui'=>['Melampaui','#0d9488'],'belum_memenuhi'=>['Belum Memenuhi','#f07820'],'menyimpang'=>['Menyimpang','#dc2626'],'belum'=>['Belum Dinilai','#94a3b8']] as $k => $o)
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-slate-600"><span class="w-2 h-2 rounded-full" style="background:{{ $o[1] }}"></span>{{ $o[0] }}</span>
                        <strong class="text-slate-700 tabular-nums">{{ $stats[$k] ?? 0 }}</strong>
                    </div>
                    @endforeach
                </div>
                @if($stats['belum'] > 0)
                <button wire:click="$set('filterPenilaian','belum')" class="mt-3 w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-white text-xs font-semibold" style="background:#f07820">
                    Lanjut ke butir belum dinilai
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                </button>
                @endif
            </div>

            {{-- ── Scope Standar ── --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100" style="background:#f8fafc">
                    <h3 class="text-xs font-bold tracking-widest uppercase text-slate-500">Scope Standar</h3>
                </div>
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                    @forelse($scopeStandars as $s)
                    @php
                        $count = $checklistsByStandarCount[$s->id] ?? null;
                        $total = $count?->total ?? 0;
                        $dinilai = $count?->dinilai ?? 0;
                        $pct = $total > 0 ? round($dinilai / $total * 100) : 0;
                        $isActive = $activeStandarId === $s->id;
                        $nTemuan = $temuanByStandar[$s->id] ?? 0;
                    @endphp
                    <button wire:click="setStandar({{ $s->id }})"
                        class="w-full text-left px-4 py-3 transition-colors {{ $isActive ? '' : 'hover:bg-slate-50' }}"
                        style="{{ $isActive ? 'background:#edf2fb;border-left:3px solid #2451a8' : 'border-left:3px solid transparent' }}">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-xs font-mono text-slate-500">{{ $s->kode }}</p>
                            @if($nTemuan > 0)<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold flex-shrink-0" style="background:#fff7ed;color:#c2410c">{{ $nTemuan }} temuan</span>@endif
                        </div>
                        <p class="text-sm font-semibold leading-tight mt-0.5" style="color:{{ $isActive ? '#2451a8' : '#0E1F33' }}">{{ Str::limit($s->nama, 50) }}</p>
                        @if($total > 0)
                        <div class="mt-2 flex items-center gap-2">
                            <div class="flex-1 h-1.5 rounded-full bg-slate-100">
                                <div class="h-1.5 rounded-full" style="width:{{ $pct }}%;background:{{ $pct >= 80 ? '#16a34a' : ($pct >= 40 ? '#2451a8' : '#f07820') }}"></div>
                            </div>
                            <span class="text-[10px] text-slate-500 font-medium">{{ $dinilai }}/{{ $total }}</span>
                        </div>
                        @else
                        <p class="text-[10px] text-slate-400 mt-1">Belum ada checklist</p>
                        @endif
                    </button>
                    @empty
                    <div class="p-4 text-center text-xs text-slate-400">Belum ada standar di scope jadwal ini.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Main checklist --}}
        <div class="lg:col-span-3">
            @if($activeStandar)
            {{-- ── Ringkasan MONEV (evaluasi diri unit auditi) — dapat dilipat; rincian per-butir ada di bawah ── --}}
            <div x-data="{open:false}" class="bg-white rounded-xl border overflow-hidden mb-4" style="border-color:#dbe7f5">
                <button type="button" @click="open=!open" class="w-full px-5 py-3 flex items-center justify-between gap-3" style="background:#f0f6ff;border-bottom:1px solid #dbe7f5">
                    <div class="flex items-center gap-2 text-left">
                        <svg class="w-4 h-4" style="color:#1A4F8A" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <h3 class="text-sm font-bold" style="color:#1A4F8A">Ringkasan MONEV / Evaluasi Diri Unit</h3>
                        <span class="text-xs text-slate-500 hidden sm:inline">— klaim auditi (juga tampil per butir di bawah)</span>
                    </div>
                    <span class="flex items-center gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold" style="background:#dbe7f5;color:#1A4F8A">{{ $monevCapaian->count() }} indikator</span>
                        <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </span>
                </button>
                <div x-show="open" x-collapse>
                @if($monevCapaian->isEmpty())
                <div class="px-5 py-4 text-sm text-slate-500 italic">
                    Unit belum melaporkan MONEV (capaian) untuk standar ini. Auditor menelaah langsung melalui wawancara &amp; bukti lapangan.
                </div>
                @else
                <div class="divide-y divide-slate-100">
                    @foreach($monevCapaian as $m)
                    @php $mc = $m->statusColor(); @endphp
                    <div class="px-5 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-800">{{ $m->indikator }}</p>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1 text-xs text-slate-500">
                                    @if($m->sasaranMutu)<span>Sasaran: {{ $m->sasaranMutu->judul ?? '-' }}</span>@endif
                                    @if($m->jenis_capaian === 'dokumen')
                                    <span>Jenis: <strong class="text-slate-700">Dokumen</strong></span>
                                    @elseif($m->jenis_capaian === 'huruf')
                                    <span>Target: <strong class="text-slate-700">{{ $m->targetTampil() }}</strong></span>
                                    <span>Capaian: <strong style="color:{{ $mc[0] }}">{{ $m->capaianTampil() }}</strong></span>
                                    @else
                                    <span>Target: <strong class="text-slate-700">{{ rtrim(rtrim(number_format($m->target, 2, ',', '.'), '0'), ',') }} {{ $m->satuan }}</strong></span>
                                    <span>Capaian: <strong style="color:{{ $mc[0] }}">{{ rtrim(rtrim(number_format($m->capaian, 2, ',', '.'), '0'), ',') }} {{ $m->satuan }}</strong></span>
                                    @if($m->persen_capaian !== null)<span>({{ rtrim(rtrim(number_format($m->persen_capaian, 1, ',', '.'), '0'), ',') }}%)</span>@endif
                                    @endif
                                    @if($m->tanggal_monev)<span>· {{ $m->tanggal_monev->format('d M Y') }}</span>@endif
                                    @if($m->periode)<span>· {{ $m->periode->nama }}</span>@endif
                                </div>
                                @if($m->analisis || $m->kendala || $m->rencana_perbaikan)
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                                    @if($m->analisis)<div class="bg-slate-50 rounded p-2"><p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Analisis</p><p class="text-xs text-slate-600 mt-0.5">{{ $m->analisis }}</p></div>@endif
                                    @if($m->kendala)<div class="bg-orange-50 rounded p-2 border border-orange-100"><p class="text-[9px] font-bold uppercase tracking-wider" style="color:#c2410c">Kendala</p><p class="text-xs mt-0.5" style="color:#9a3412">{{ $m->kendala }}</p></div>@endif
                                    @if($m->rencana_perbaikan)<div class="bg-blue-50 rounded p-2 border border-blue-100"><p class="text-[9px] font-bold uppercase tracking-wider" style="color:#1d4ed8">Rencana Perbaikan</p><p class="text-xs mt-0.5" style="color:#1e40af">{{ $m->rencana_perbaikan }}</p></div>@endif
                                </div>
                                @endif
                            </div>
                            <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold" style="background:{{ $mc[1] }};color:{{ $mc[2] }}">{{ $m->statusLabel() }}</span>
                                @if($m->buktiDokumen)
                                <a href="{{ $m->buktiDokumen->fileUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline" title="Bukti capaian dari MONEV">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                    Bukti Capaian
                                </a>
                                @else
                                <span class="text-[11px] text-slate-400 italic">tanpa bukti</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
                </div>{{-- /x-collapse --}}
            </div>

            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100" style="background:#f8fafc">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-mono text-slate-500">{{ $activeStandar->kode }}</p>
                            <h3 class="text-base font-bold text-slate-800">{{ $activeStandar->nama }}</h3>
                            @if($activeStandar->pernyataan_standar)
                            <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ Str::limit($activeStandar->pernyataan_standar, 200) }}</p>
                            @endif
                            @if($renopTerkait->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Program Renop terkait (referensi):</span>
                                @foreach($renopTerkait as $r)
                                <a href="{{ route('perencanaan.renop.show', $r->renop_id) }}" target="_blank"
                                   class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-violet-50 text-violet-700 hover:bg-violet-100"
                                   title="{{ $r->renop?->nama }}">
                                    {{ Str::limit($r->judul, 40) }}
                                </a>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            @if($bisaJalankan)
                            @if($activeStandar->indikators->count() > 0)
                            <button wire:click="generateChecklistFromIndikator" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Generate dari Indikator
                            </button>
                            @endif
                            <button wire:click="muatTemplateLingkup" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#ecfdf5;color:#15803d;border:1px solid #bbf7d0" title="Muat 69 butir Lingkup Audit dari Panduan AMI Tazkia 2025">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                Template Lingkup AMI
                            </button>
                            <button wire:click="openChecklistCreate" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-white text-xs font-semibold" style="background:#f07820">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                Tambah Pertanyaan
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
                {{-- Progres per standar (bar) + filter berhitung + cari --}}
                @if($checklistTotal > 0)
                @php $pctD = (int) round($checklistDinilai / max(1, $checklistTotal) * 100); @endphp
                <div class="px-5 pt-3">
                    <div class="flex items-center gap-2">
                        <div class="flex-1 h-1.5 rounded-full bg-slate-100">
                            <div class="h-1.5 rounded-full transition-all" style="width:{{ $pctD }}%;background:{{ $pctD >= 100 ? '#16a34a' : '#2451a8' }}"></div>
                        </div>
                        <span class="text-[11px] font-semibold text-slate-500 whitespace-nowrap">{{ $checklistDinilai }}/{{ $checklistTotal }} dinilai ({{ $pctD }}%)</span>
                    </div>
                </div>
                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-1.5 text-xs">
                        @foreach(['semua' => ['Semua', $checklistTotal], 'belum' => ['Belum dinilai', $filterBelumCount], 'temuan' => ['Temuan', $filterTemuanCount]] as $val => $o)
                        <button wire:click="$set('filterPenilaian','{{ $val }}')" type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full font-semibold transition-colors"
                            style="{{ $filterPenilaian === $val ? 'background:#0E1F33;color:#fff' : 'background:#f1f5f9;color:#475569' }}">
                            {{ $o[0] }}
                            <span class="inline-flex items-center justify-center min-w-4 h-4 px-1 rounded-full text-[10px]" style="{{ $filterPenilaian === $val ? 'background:rgba(255,255,255,0.22)' : 'background:#e2e8f0;color:#64748b' }}">{{ $o[1] }}</span>
                        </button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <svg class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                            <input wire:model.live.debounce.300ms="cariButir" type="text" placeholder="Cari indikator / kode…" class="pl-8 pr-3 py-1.5 border border-slate-300 rounded-lg text-xs w-52 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </div>
                        <div class="flex items-center gap-2 text-[11px] font-bold" style="color:#2451a8">
                            <button type="button" @click="$dispatch('buka-semua')" class="hover:underline">Buka semua</button>
                            <span class="text-slate-300">·</span>
                            <button type="button" @click="$dispatch('tutup-semua')" class="hover:underline">Tutup semua</button>
                        </div>
                    </div>
                </div>
                @php
                    $belumIdsVisible = $activeChecklists->where('status_pemenuhan', 'belum_dinilai')->pluck('id')->values()->all();
                    $allVisibleSelected = count($belumIdsVisible) > 0 && empty(array_diff($belumIdsVisible, $selectedChecklistIds));
                @endphp
                @if($bisaJalankan && count($belumIdsVisible) > 0)
                <div class="px-5 py-2.5 border-b border-slate-100 flex items-center gap-3 flex-wrap" style="background:#fafbfe">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                        @if($allVisibleSelected)
                        <input type="checkbox" checked wire:click="$set('selectedChecklistIds', [])" class="rounded border-slate-300">
                        @else
                        <input type="checkbox" wire:click="$set('selectedChecklistIds', @js($belumIdsVisible))" class="rounded border-slate-300">
                        @endif
                        Pilih semua belum dinilai ({{ count($belumIdsVisible) }})
                    </label>
                    @if(count($selectedChecklistIds) > 0)
                    <button wire:click="bulkDeleteChecklist" wire:confirm="Hapus {{ count($selectedChecklistIds) }} butir checklist terpilih? Hanya butir yang belum dinilai yang akan terhapus."
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#dc2626">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Hapus Terpilih ({{ count($selectedChecklistIds) }})
                    </button>
                    @endif
                </div>
                @endif
                @endif
                <div class="px-5 py-4 space-y-3">
                    @forelse($activeChecklists as $c)
                    @php
                        $col = $c->statusColor();
                        $mv = $c->standar_indikator_id ? ($monevByIndikator[$c->standar_indikator_id] ?? null) : null;
                        $mvc = $mv ? $mv->statusColor() : null;
                        $tmn = $temuanByChecklist[$c->id] ?? null;
                        $sudahDinilai = $c->status_pemenuhan !== 'belum_dinilai';
                    @endphp
                    <div x-data="{open:false, tab:'analisis'}" @buka-semua.window="open=true" @tutup-semua.window="open=false"
                         class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm" style="border-left:4px solid {{ $col[0] }}">
                        {{-- ── Header ringkas (klik untuk buka/tutup) ── --}}
                        <div @click="open=!open" class="flex items-start gap-3 px-4 py-3 cursor-pointer hover:bg-slate-50/70">
                            @if($bisaJalankan && !$sudahDinilai)
                            <input type="checkbox" value="{{ $c->id }}" wire:model.live="selectedChecklistIds" @click.stop
                                class="w-4 h-4 mt-1.5 rounded border-slate-300 flex-shrink-0">
                            @endif
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0 mt-0.5" style="background:{{ $col[0] }}">{{ $loop->iteration }}</span>
                            <div class="flex-1 min-w-0 space-y-1">
                                <p class="text-sm font-semibold text-slate-800 leading-snug">{{ $c->pertanyaan }}</p>
                                <p class="text-[11px] text-slate-400">
                                    @if($c->standarIndikator)<span class="font-mono text-slate-500">{{ $c->standarIndikator->kode }}</span> · @endif
                                    @if($c->kriteria_pemenuhan)Kriteria: {{ \Illuminate\Support\Str::limit($c->kriteria_pemenuhan, 90) }}@else{{ $c->standarIndikator?->nama }}@endif
                                </p>
                                <div class="flex items-center gap-2 flex-wrap text-xs pt-0.5">
                                    @if($mv)
                                    <span class="text-slate-500">Klaim auditi:</span>
                                    @if($mv->jenis_capaian === 'dokumen')
                                    <strong style="color:{{ $mvc[0] }}">Dokumen</strong>
                                    @elseif($mv->jenis_capaian === 'huruf')
                                    <strong style="color:{{ $mvc[0] }}">{{ $mv->capaianTampil() }}</strong><span class="text-slate-400">/ target {{ $mv->targetTampil() }}</span>
                                    @else
                                    <strong style="color:{{ $mvc[0] }}">{{ rtrim(rtrim(number_format($mv->capaian, 2, ',', '.'), '0'), ',') }} {{ $mv->satuan }}</strong>
                                    <span class="text-slate-400">/ target {{ rtrim(rtrim(number_format($mv->target, 2, ',', '.'), '0'), ',') }} {{ $mv->satuan }}@if($mv->persen_capaian !== null) ({{ rtrim(rtrim(number_format($mv->persen_capaian, 1, ',', '.'), '0'), ',') }}%)@endif</span>
                                    @endif
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:{{ $mvc[1] }};color:{{ $mvc[2] }}">{{ $mv->statusLabel() }}</span>
                                    @else
                                    <span class="inline-flex items-center gap-1 font-semibold" style="color:#c2410c">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                        Monev belum diisi
                                    </span>
                                    @if($c->standarIndikator)<span class="text-slate-400">· target <strong class="text-slate-600">{{ $c->standarIndikator->targetLabel() }}</strong></span>@endif
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $c->statusLabel() }}</span>
                                @if($tmn)
                                    @if($tmn->isPositif())
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap" style="color:#15803d;border:1px solid #bbf7d0">Temuan Positif</span>
                                    @else
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap" style="color:#b85607;border:1px solid #f3cba4">PTK {{ $tmn->nomorPtk() }}</span>
                                    @endif
                                @endif
                                <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>

                        {{-- ── Detail (collapse) ── --}}
                        <div x-show="open" x-collapse style="display:none">
                            <div class="border-t border-slate-100 px-4 py-4 space-y-3" style="background:#fafbfe">
                                <div class="grid gap-3" style="grid-template-columns:repeat(auto-fit,minmax(250px,1fr))">
                                    {{-- Kiri: klaim/acuan --}}
                                    @if($mv)
                                    <div class="rounded-lg p-3 space-y-2" style="background:#f1f5fd;border:1px solid #dce6f8">
                                        <p class="text-[10px] font-extrabold tracking-widest uppercase" style="color:#33549c">Klaim Auditi — MONEV{{ $mv->periode?->jenis ? ' ('.\Illuminate\Support\Str::title(str_replace('_',' ',$mv->periode->jenis)).')' : '' }}</p>
                                        <div class="flex items-center gap-3 flex-wrap text-[13px]">
                                            <span><span class="text-slate-500">Target:</span> <b>{{ $mv->targetTampil() }}</b></span>
                                            <span><span class="text-slate-500">Capaian:</span> <b style="color:{{ $mvc[0] }}">{{ $mv->capaianTampil() }}</b></span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:{{ $mvc[1] }};color:{{ $mvc[2] }}">{{ $mv->statusLabel() }}</span>
                                        </div>
                                        @if($sudahDinilai && $c->status_pemenuhan !== $mv->status_capaian)
                                        <p class="text-[11.5px] font-semibold" style="color:#b3261e">≠ Penilaian auditor berbeda dari klaim auditi</p>
                                        @endif
                                        @if($mv->buktiDokumen)
                                        <a href="{{ $mv->buktiDokumen->fileUrl() }}" target="_blank" rel="noopener" class="inline-block text-xs font-bold" style="color:#1d4ed8">Bukti Capaian ↗</a>
                                        @else
                                        <p class="text-xs italic text-slate-400">tanpa bukti terlampir</p>
                                        @endif
                                    </div>
                                    {{-- Kanan: detail monev bertab --}}
                                    <div class="rounded-lg p-3 space-y-2 bg-white" style="border:1px solid #e3e7f0">
                                        <div class="flex gap-1.5 flex-wrap">
                                            @foreach(['analisis'=>'Analisis','kendala'=>'Kendala','rencana'=>'Rencana Perbaikan'] as $tk => $tl)
                                            <button type="button" @click="tab='{{ $tk }}'" class="px-2.5 py-1 rounded-full text-[11.5px] font-bold" :style="tab==='{{ $tk }}' ? 'background:#0e1f33;color:#fff' : 'background:#f1f5f9;color:#5b6b84'">{{ $tl }}</button>
                                            @endforeach
                                        </div>
                                        <p class="text-[13px] leading-relaxed text-slate-600" x-show="tab==='analisis'">{{ $mv->analisis ?: '— tidak diisi —' }}</p>
                                        <p class="text-[13px] leading-relaxed text-slate-600" x-show="tab==='kendala'" style="display:none">{{ $mv->kendala ?: '— tidak diisi —' }}</p>
                                        <p class="text-[13px] leading-relaxed text-slate-600" x-show="tab==='rencana'" style="display:none">{{ $mv->rencana_perbaikan ?: '— tidak diisi —' }}</p>
                                    </div>
                                    @else
                                    <div class="rounded-lg p-3 space-y-1.5" style="background:#fffbeb;border:1px solid #fde68a;grid-column:1/-1">
                                        <p class="text-[10px] font-extrabold tracking-widest uppercase" style="color:#b45309">Acuan Standar (Penetapan) · Monev belum diisi</p>
                                        @if($c->standarIndikator)<p class="text-[13px]"><span class="text-slate-500">Target:</span> <b>{{ $c->standarIndikator->targetLabel() }}</b></p>@endif
                                        @if($c->kriteria_pemenuhan)<p class="text-[12.5px] text-slate-600"><span class="font-semibold">Kriteria:</span> {{ $c->kriteria_pemenuhan }}</p>@endif
                                        <p class="text-xs italic text-slate-400">Nilai berdasarkan bukti lapangan saat audit.</p>
                                    </div>
                                    @endif
                                </div>

                                {{-- Penilaian Auditor --}}
                                <div class="rounded-lg p-3 space-y-2.5 bg-white" style="border:1px solid #e3e7f0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-[10px] font-extrabold tracking-widest uppercase text-slate-400 flex-1">Penilaian Auditor</p>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $c->statusLabel() }}</span>
                                    </div>
                                    @if($c->jawaban_auditi || $c->temuan_auditor)
                                    <div class="grid gap-3" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
                                        <div class="space-y-1">
                                            <p class="text-[11.5px] font-bold text-slate-500">Jawaban Auditi</p>
                                            <p class="text-[13px] leading-relaxed rounded-lg px-3 py-2" style="background:#f8fafd;border:1px solid #eef1f7;color:#3a4a66">{{ $c->jawaban_auditi ?: '—' }}</p>
                                        </div>
                                        <div class="space-y-1">
                                            <p class="text-[11.5px] font-bold text-slate-500">Temuan / Catatan Auditor</p>
                                            <p class="text-[13px] leading-relaxed rounded-lg px-3 py-2" style="background:#f8fafd;border:1px solid #eef1f7;color:#3a4a66">{{ $c->temuan_auditor ?: '—' }}</p>
                                        </div>
                                    </div>
                                    @else
                                    <p class="text-[13px] text-slate-400 italic">Belum ada penilaian auditor untuk butir ini.</p>
                                    @endif
                                    <div class="flex items-center gap-2 flex-wrap border-t border-slate-100 pt-2.5">
                                        <span class="text-xs text-slate-400 flex-1 min-w-0">
                                            @if($c->penilai)Dinilai oleh <strong class="text-slate-600">{{ $c->penilai->nama_lengkap }}</strong> · {{ $c->dinilai_at?->diffForHumans() }}@else Belum dinilai @endif
                                            @if($c->buktiDokumen) · <a href="{{ route('dokumen.download', $c->buktiDokumen) }}" class="font-semibold hover:underline" style="color:#2451a8">Bukti ↗</a>@endif
                                        </span>
                                        @if(in_array($c->status_pemenuhan, ['menyimpang', 'belum_memenuhi', 'memenuhi', 'melampaui'], true))
                                            @php $statusPositif = in_array($c->status_pemenuhan, ['memenuhi', 'melampaui'], true); @endphp
                                            @if($tmn)
                                                @if($tmn->isPositif())
                                                <a href="{{ route('ami.temuan.edit', $tmn) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0">Lihat Temuan Positif</a>
                                                @else
                                                <a href="{{ route('ami.temuan.edit', $tmn) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca">Lihat PTK {{ $tmn->nomorPtk() }}</a>
                                                @endif
                                            @elseif($bisaJalankan)
                                                @if($statusPositif)
                                                <button wire:click="jadikanTemuan({{ $c->id }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#16a34a">Jadikan Temuan Positif</button>
                                                @else
                                                <button wire:click="jadikanTemuan({{ $c->id }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#dc2626">Jadikan Temuan</button>
                                                @endif
                                            @endif
                                        @endif
                                        @if($bisaJalankan)
                                        <button wire:click="openChecklistEdit({{ $c->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit Pertanyaan">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        <button wire:click="deleteChecklist({{ $c->id }})" wire:confirm="Hapus butir checklist ini? Penilaian yang terkait juga akan hilang." class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus butir checklist">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                        <button wire:click="openAssess({{ $c->id }})" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-white text-xs font-bold" style="background:{{ $sudahDinilai ? '#1d4ed8' : '#f07820' }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                            {{ $sudahDinilai ? 'Edit Penilaian' : 'Nilai Butir' }}
                                        </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="p-8 text-center rounded-xl border border-dashed border-slate-300">
                        @if($checklistTotal > 0)
                        <p class="text-sm text-slate-400 mb-3">Tidak ada butir untuk filter "<strong>{{ ['belum'=>'Belum dinilai','temuan'=>'Temuan'][$filterPenilaian] ?? 'ini' }}</strong>".</p>
                        <button wire:click="$set('filterPenilaian','semua')" class="text-sm font-semibold text-blue-600 hover:underline">Tampilkan semua butir</button>
                        @else
                        <p class="text-sm text-slate-400 mb-3">Belum ada pertanyaan checklist untuk standar ini.</p>
                        @if($bisaJalankan && $activeStandar->indikators->count() > 0)
                        <button wire:click="generateChecklistFromIndikator" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background:#2451a8">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            Generate dari {{ $activeStandar->indikators->count() }} Indikator
                        </button>
                        @endif
                        @endif
                    </div>
                    @endforelse
                </div>
            </div>
            @else
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-14 text-center">
                <p class="text-sm font-medium text-slate-500">Pilih standar di sidebar kiri</p>
            </div>
            @endif
        </div>
    </div>
    @endif

    {{-- ── Checklist Modal ── --}}
    <div x-data x-show="$wire.showChecklistModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showChecklistModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingChecklistId ? 'Edit' : 'Tambah' }} Pertanyaan Checklist</h3>
                <button @click="$wire.showChecklistModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveChecklist" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pertanyaan <span class="text-red-500">*</span></label>
                    <textarea wire:model="checklistPertanyaan" rows="3" placeholder="cth. Apakah dosen tetap telah memenuhi rasio minimum 1:30?"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('checklistPertanyaan') border-red-400 @enderror"></textarea>
                    @error('checklistPertanyaan') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kriteria Pemenuhan</label>
                    <textarea wire:model="checklistKriteria" rows="2" placeholder="Batasan / target yang harus dipenuhi..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showChecklistModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="saveChecklist">
                        <span wire:loading.remove wire:target="saveChecklist">Simpan</span>
                        <span wire:loading wire:target="saveChecklist">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Assess Modal (2 kolom, mengikuti referensi) ── --}}
    @php $mvd = $assessData['monev'] ?? null; $mvw = $mvd['warna'] ?? ['#5b6b84','#eef1f7','#5b6b84']; @endphp
    <div x-data x-show="$wire.showAssessModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none;background:rgba(13,23,46,0.5)">
        <div class="absolute inset-0" @click="$wire.showAssessModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-5xl max-h-[92vh] overflow-y-auto flex flex-col" @click.stop>
            {{-- header --}}
            <div class="flex items-start gap-3 px-6 pt-5">
                <div class="flex-1 min-w-0 space-y-0.5">
                    <p class="text-[11px] font-extrabold tracking-widest uppercase text-slate-400">Penilaian Auditor</p>
                    <h3 class="text-base font-extrabold text-slate-800 leading-snug">{{ $assessData['pertanyaan'] ?? 'Butir Checklist' }}</h3>
                    <p class="text-[11.5px] text-slate-400">
                        @if(!empty($assessData['ind_kode']))<span class="font-mono">{{ $assessData['ind_kode'] }}</span> · @endif
                        @if(!empty($assessData['kriteria']))Kriteria: {{ $assessData['kriteria'] }}@endif
                    </p>
                </div>
                <button @click="$wire.showAssessModal = false" class="flex-shrink-0 w-8 h-8 rounded-lg text-slate-500 font-bold hover:bg-slate-100" style="background:#f0f2f7">✕</button>
            </div>

            <form wire:submit="saveAssess" class="px-6 pt-4 pb-5">
                <div class="grid gap-4" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr));align-items:start">
                    {{-- KIRI: klaim auditi + detail monev / acuan --}}
                    <div class="space-y-3">
                        @if($mvd)
                        <div class="rounded-lg p-3 space-y-2 text-[13px]" style="background:#f1f5fd;border:1px solid #dce6f8">
                            <p class="text-[10.5px] font-extrabold tracking-widest uppercase" style="color:#33549c">Klaim Auditi</p>
                            <div class="flex items-center gap-3 flex-wrap">
                                <span><span class="text-slate-500">Target:</span> <b>{{ $mvd['target'] }}</b></span>
                                <span><span class="text-slate-500">Capaian:</span> <b style="color:{{ $mvw[0] }}">{{ $mvd['capaian'] }}</b></span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background:{{ $mvw[1] }};color:{{ $mvw[2] }}">{{ $mvd['status'] }}</span>
                            </div>
                            @if(!empty($mvd['bukti']))
                            <a href="{{ $mvd['bukti'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-xs font-bold rounded-lg px-3 py-1.5" style="color:#1d4ed8;background:#fff;border:1px solid #c9d7f5">📎 Lihat Bukti Capaian ↗</a>
                            @else
                            <p class="text-xs italic text-slate-400">Tanpa bukti terlampir dari auditi</p>
                            @endif
                        </div>
                        <div class="rounded-lg p-3 space-y-2.5" style="background:#fafbfe;border:1px solid #e3e7f0">
                            <p class="text-[10.5px] font-extrabold tracking-widest uppercase text-slate-400">Detail MONEV (Evaluasi Diri)</p>
                            <div class="space-y-0.5"><p class="text-[11.5px] font-bold" style="color:#33549c">Analisis</p><p class="text-[12.5px] leading-relaxed text-slate-600">{{ $mvd['analisis'] ?: '— tidak diisi —' }}</p></div>
                            <div class="space-y-0.5"><p class="text-[11.5px] font-bold" style="color:#b85607">Kendala</p><p class="text-[12.5px] leading-relaxed text-slate-600">{{ $mvd['kendala'] ?: '— tidak diisi —' }}</p></div>
                            <div class="space-y-0.5"><p class="text-[11.5px] font-bold" style="color:#137a3a">Rencana Perbaikan</p><p class="text-[12.5px] leading-relaxed text-slate-600">{{ $mvd['rencana'] ?: '— tidak diisi —' }}</p></div>
                        </div>
                        @else
                        <div class="rounded-lg p-3 space-y-1.5" style="background:#fffbeb;border:1px solid #fde68a">
                            <p class="text-[10.5px] font-extrabold tracking-widest uppercase" style="color:#b45309">Acuan Standar (Penetapan) · Monev belum diisi</p>
                            <p class="text-[12.5px] text-slate-600">Belum ada data MONEV untuk indikator ini pada periode berjalan. Nilai butir berdasarkan bukti lapangan saat audit.</p>
                        </div>
                        @endif
                        @if(!empty($assessReferensi))
                        <div class="rounded-lg p-3" style="background:#f5f3ff;border:1px solid #ddd6fe;">
                            <p class="text-[10.5px] font-extrabold tracking-widest uppercase mb-1.5" style="color:#6d28d9;">Referensi / Rujukan Penilaian</p>
                            <ul class="space-y-1">
                                @foreach($assessReferensi as $ref)
                                <li class="flex items-start gap-1.5 text-xs text-slate-600">
                                    <svg class="w-3.5 h-3.5 mt-0.5 shrink-0" style="color:#7c3aed" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
                                    <span>{{ $ref }}</span>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>

                    {{-- KANAN: form penilaian --}}
                    <div class="space-y-3.5">
                        <div>
                            <label class="block text-[12.5px] font-extrabold text-slate-700 mb-1.5">Status Pemenuhan <span class="text-red-500">*</span></label>
                            <div class="grid gap-2" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
                                @foreach(['memenuhi'=>['#16a34a','Memenuhi'],'melampaui'=>['#0d9488','Melampaui'],'belum_memenuhi'=>['#f07820','Belum Memenuhi'],'menyimpang'=>['#dc2626','Menyimpang']] as $val => $opt)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="assessStatus" value="{{ $val }}" class="sr-only">
                                    <div class="px-3 py-2.5 rounded-lg border text-center text-[13px] font-bold transition-all"
                                        style="border-color:{{ $assessStatus === $val ? $opt[0] : '#d8dde8' }};background:{{ $assessStatus === $val ? $opt[0] : '#fff' }};color:{{ $assessStatus === $val ? '#fff' : '#5b6b84' }}">{{ $opt[1] }}</div>
                                </label>
                                @endforeach
                            </div>
                            @if($mvd)<p class="mt-1 text-[11.5px] text-slate-400">Terisi otomatis dari status MONEV auditi — konfirmasi atau ubah bila hasil verifikasi berbeda.</p>@endif
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 mb-1">Jawaban Auditi</label>
                            <textarea wire:model="assessJawaban" rows="3" placeholder="Jawaban auditi saat audit…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 mb-1">Temuan / Catatan Auditor</label>
                            <textarea wire:model="assessTemuan" rows="3" placeholder="Hasil verifikasi, catatan, atau temuan…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 mb-1">Bukti Penilaian (opsional)</label>
                            <input wire:model="assessBukti" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg"
                                class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 @error('assessBukti') border-red-400 @enderror">
                            @error('assessBukti') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            <div wire:loading wire:target="assessBukti" class="mt-1 text-xs text-blue-600">Mengunggah...</div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap border-t border-slate-100 pt-3.5 mt-4">
                    <span class="text-xs text-slate-400 flex-1 min-w-0">@if(!empty($assessData['penilai']))Dinilai oleh {{ $assessData['penilai'] }} · {{ $assessData['dinilai_at'] }}@endif</span>
                    <button type="button" @click="$wire.showAssessModal = false" class="px-4 py-2 text-sm font-bold rounded-lg" style="background:#f4f6fb;color:#2a4064;border:1px solid #d8dde8">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-bold text-white rounded-lg" style="background:#1d4ed8" wire:loading.attr="disabled" wire:target="saveAssess,assessBukti">
                        <span wire:loading.remove wire:target="saveAssess">Simpan Penilaian</span>
                        <span wire:loading wire:target="saveAssess">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@script
<script>
    // Buka detail temuan di tab baru agar halaman audit tetap terbuka.
    $wire.on('open-tab', (e) => {
        const url = Array.isArray(e) ? e[0]?.url : e?.url;
        if (url) window.open(url, '_blank');
    });
</script>
@endscript
