<div>
    @php $bisaKelola = auth()->user()->canManageAkreditasiProdi($proses->program_studi_id); @endphp
    @php $bisaImporDkps = $this->bisaImporDkps(); @endphp
    @section('title', $proses->nama)
    @section('breadcrumb')
        <span class="text-slate-400">Akreditasi</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('akreditasi.proses.index') }}" class="text-slate-400 hover:text-slate-600">Proses</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($proses->nama, 30) }}</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <div class="mb-4">
        <a href="{{ route('akreditasi.proses.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Proses
        </a>
    </div>

    @php $col = $proses->tahapColor(); $prog = $proses->progress(); @endphp
    {{-- Hero --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/15 text-blue-100 border border-white/20">{{ $proses->tahapLabel() }}</span>
                    @if($proses->instrument)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs bg-white/10 text-blue-100 border border-white/20">{{ $proses->instrument->nama }}</span>
                    @endif
                    @if($bisaKelola)
                    <button wire:click="openTsModal" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold border border-white/25 hover:bg-white/10" style="background:rgba(244,121,32,0.25);color:#fff" title="Atur TS (Tahun Sekarang)">
                        @if($proses->ts_tahun)
                            TS: {{ $proses->ts_tahun }}/{{ $proses->ts_tahun + 1 }}
                        @else
                            <span class="opacity-90">+ Atur TS</span>
                        @endif
                        <svg class="w-3 h-3 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    @elseif($proses->ts_tahun)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border border-white/25" style="background:rgba(244,121,32,0.25);color:#fff">TS: {{ $proses->ts_tahun }}/{{ $proses->ts_tahun + 1 }}</span>
                    @endif
                </div>
                <h2 class="text-xl font-bold text-white">{{ $proses->nama }}</h2>
                <p class="text-sm text-blue-200 mt-1">
                    @if($proses->programStudi) {{ $proses->programStudi->nama }} ({{ strtoupper($proses->programStudi->jenjang) }}) @endif
                    @if($proses->koordinator) · Koordinator: {{ $proses->koordinator->nama_lengkap }} @endif
                </p>
                <div class="mt-3">
                    <div class="flex items-center justify-between text-xs text-blue-200 mb-1">
                        <span>Progress Tahap</span>
                        <span class="font-semibold">{{ $prog['current'] }}/{{ $prog['total'] }} ({{ $prog['percent'] }}%)</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-white/10">
                        <div class="h-2 rounded-full" style="width:{{ $prog['percent'] }}%;background:#f07820"></div>
                    </div>
                </div>
            </div>
            @if($bisaKelola)
            <button wire:click="openTahapModal" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white flex-shrink-0" style="background:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                Update Tahap
            </button>
            @endif
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-6 gap-3.5 mb-5">
        @foreach([
            ['label' => 'LED Total',        'val' => $stats['led_total'],      'c' => '#1A4F8A'],
            ['label' => 'LED Terisi',       'val' => $stats['led_filled'],     'c' => '#2B8759'],
            ['label' => 'LKPS',             'val' => $stats['lkps_total'],     'c' => '#F47920'],
            ['label' => 'Evidence',         'val' => $stats['evidence_total'], 'c' => '#6B4EA8'],
            ['label' => 'Evidence Valid',   'val' => $stats['evidence_valid'], 'c' => '#15803d'],
            ['label' => 'Belum Verifikasi', 'val' => $stats['evidence_belum'], 'c' => '#94a3b8'],
        ] as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Tabs --}}
    @php
    $tabs = [
        'led'      => ['label' => 'LED', 'count' => $stats['led_total']],
        'lkps'     => ['label' => 'LKPS', 'count' => $stats['lkps_total']],
        'evidence' => ['label' => 'Evidence', 'count' => $stats['evidence_total']],
    ];
    @endphp
    <div class="bg-slate-100 rounded-xl p-1 flex gap-1 mb-5 w-full sm:w-auto sm:inline-flex">
        @foreach($tabs as $key => $t)
        <button wire:click="setTab('{{ $key }}')"
            class="flex-1 sm:flex-none px-4 py-2 text-sm font-medium rounded-lg transition-all whitespace-nowrap"
            style="{{ $activeTab === $key ? 'background:#2451a8;color:#fff' : 'color:#64748b;background:transparent' }}">
            {{ $t['label'] }} <span class="ml-1 text-xs px-1.5 py-0.5 rounded-full" style="{{ $activeTab === $key ? 'background:rgba(255,255,255,0.25)' : 'background:#e2e8f0' }}">{{ $t['count'] }}</span>
        </button>
        @endforeach
    </div>

    {{-- TAB: LED --}}
    @if($activeTab === 'led')
    <div>
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm text-slate-500">Laporan Evaluasi Diri — per bagian/bab dengan rich text editor.</p>
            @if($bisaKelola)
            <button wire:click="openLedAdd" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Bagian
            </button>
            @endif
        </div>
        <div class="space-y-3">
            @forelse($ledSections as $s)
            @php $isEmpty = $s->isEmpty(); @endphp
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $isEmpty ? '#94a3b8' : '#16a34a' }}">
                <div class="px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold text-white" style="background:#2451a8">{{ $s->bab }}@if($s->sub_bab).{{ $s->sub_bab }}@endif</span>
                                <p class="font-semibold text-sm text-slate-800">{{ $s->judul }}</p>
                                @if($isEmpty)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Belum diisi</span>
                                @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Terisi</span>
                                @endif
                            </div>
                            @if(!$isEmpty)
                            <p class="text-xs text-slate-500 mt-1">{{ Str::limit(strip_tags($s->konten_rich_text), 200) }}</p>
                            @endif
                            @if($s->lastEditor)
                            <p class="text-[10px] text-slate-400 mt-2">Edit terakhir: {{ $s->lastEditor->nama_lengkap }} · {{ $s->last_edited_at?->diffForHumans() }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            @if($bisaKelola)
                            <a href="{{ route('akreditasi.proses.led-editor', $s) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#2451a8">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                Edit
                            </a>
                            <button wire:click="confirmDeleteLed({{ $s->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400">Belum ada bagian LED. Klik <strong>Tambah Bagian</strong> untuk mulai.</p>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- TAB: LKPS --}}
    @if($activeTab === 'lkps')
    <div>
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm text-slate-500">Laporan Kinerja Program Studi — data numerik per tabel.</p>
            @if($bisaKelola)
            <div class="flex items-center gap-2">
                @if($this->bisaImporDkps())
                <button wire:click="openImportDkps" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#2B8759" title="Isi/perbarui tabel dari DKPS (SISTER/PDDikti live)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Impor dari DKPS
                </button>
                @endif
                <button wire:click="openLkpsAdd" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Tabel
                </button>
            </div>
            @endif
        </div>
        <div class="space-y-3">
            @forelse($lkpsTables as $t)
            @php $rowsCount = count($t->data_baris ?? []); $colsCount = count($t->headers ?? []); @endphp
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                <div class="px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold font-mono text-white" style="background:#f07820">{{ $t->nomor_tabel }}</span>
                                <p class="font-semibold text-sm text-slate-800">{{ $t->nama }}</p>
                            </div>
                            @if($t->keterangan)
                            <p class="text-xs text-slate-500 mt-1">{{ Str::limit($t->keterangan, 200) }}</p>
                            @endif
                            <p class="text-xs text-slate-400 mt-2">{{ $rowsCount }} baris · {{ $colsCount }} kolom</p>
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            @if($bisaKelola)
                            <a href="{{ route('akreditasi.proses.lkps-editor', $t) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#f07820">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                Edit Data
                            </a>
                            <button wire:click="confirmDeleteLkps({{ $t->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400">Belum ada tabel LKPS.</p>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- TAB: Evidence --}}
    @if($activeTab === 'evidence')
    <div>
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm text-slate-500">Bukti pendukung untuk indikator akreditasi. Verifikasi oleh tim review.</p>
            @if($bisaKelola)
            <div class="flex items-center gap-2">
                @if($bisaImporDkps)
                <button wire:click="openEvidenceLkps(null)" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-medium border" style="border-color:#2451a8;color:#2451a8">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 2 3 4 3h8c2 0 4-1 4-3V9l-5-5H8C6 4 4 5 4 7z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 4v4a1 1 0 001 1h4"/></svg>
                    Generate dari LKPS
                </button>
                @endif
                <button wire:click="openEvidenceUpload(null)" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Upload Evidence
                </button>
            </div>
            @endif
        </div>
        <div class="space-y-3">
            @forelse($evidences as $e)
            @php $col = $e->statusColor(); @endphp
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $col[0] }}">
                <div class="px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                @if($e->indicator)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold font-mono bg-blue-100 text-blue-700">{{ $e->indicator->kode }}</span>
                                <p class="font-semibold text-sm text-slate-800">{{ Str::limit($e->indicator->nama, 80) }}</p>
                                @else
                                <p class="font-semibold text-sm text-slate-800">{{ $e->document?->nama ?? '-' }}</p>
                                @endif
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $e->statusLabel() }}</span>
                            </div>
                            @if($e->deskripsi_bukti)
                            <p class="text-xs text-slate-600 mt-1">{{ $e->deskripsi_bukti }}</p>
                            @endif
                            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mt-2">
                                @if($e->uploader) <span>oleh {{ $e->uploader->nama_lengkap }}</span> @endif
                                <span>{{ $e->created_at->diffForHumans() }}</span>
                                @if($e->verifikator) <span>· Diverifikasi: {{ $e->verifikator->nama_lengkap }}</span> @endif
                            </div>
                            @if($e->catatan_verifikator)
                            <p class="text-xs text-slate-500 mt-1 italic">Catatan: {{ $e->catatan_verifikator }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            @if($e->document)
                            <a href="{{ route('dokumen.download', $e->document) }}" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold" style="background:#eff4ff;color:#2451a8">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                Unduh
                            </a>
                            @endif
                            @if(auth()->user()->can('akreditasi.manage') && auth()->user()->canAccessAllProdi())
                            @if($e->status_verifikasi === 'belum_diverifikasi' || $e->status_verifikasi === 'perlu_revisi')
                            <button wire:click="verifyEvidence({{ $e->id }}, 'valid')" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold" style="background:#dcfce7;color:#15803d">✓ Valid</button>
                            <button wire:click="verifyEvidence({{ $e->id }}, 'tidak_valid')" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold" style="background:#fee2e2;color:#dc2626">✗ Tolak</button>
                            @endif
                            @endif
                            @if($bisaKelola)
                            <button wire:click="confirmDeleteEvidence({{ $e->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400">Belum ada evidence yang diunggah.</p>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- ── Modals (semuanya short, OK pakai modal) ── --}}

    {{-- Tahap modal --}}
    <div x-data x-show="$wire.showTahapModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showTahapModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Update Tahap Akreditasi</h3>
                <button @click="$wire.showTahapModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <form wire:submit="updateTahap" class="px-6 py-5 space-y-3">
                @foreach(['persiapan' => 'Persiapan', 'asesmen_kecukupan' => 'Asesmen Kecukupan', 'asesmen_lapangan' => 'Asesmen Lapangan', 'hasil' => 'Hasil', 'selesai' => 'Selesai'] as $val => $label)
                <label class="cursor-pointer block">
                    <input type="radio" wire:model="newTahap" value="{{ $val }}" class="sr-only peer">
                    <div class="px-3 py-2 rounded-lg border-2 transition-all" style="border-color:{{ $newTahap === $val ? '#2451a8' : '#e2e8f0' }};background:{{ $newTahap === $val ? '#edf2fb' : '#fff' }}">
                        <p class="text-sm font-semibold" style="color:{{ $newTahap === $val ? '#2451a8' : '#0E1F33' }}">{{ $label }}</p>
                    </div>
                </label>
                @endforeach
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showTahapModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background:#2451a8">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- TS modal --}}
    <div x-data x-show="$wire.showTsModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showTsModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Atur TS — Tahun Sekarang</h3>
                <button @click="$wire.showTsModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <form wire:submit="simpanTs" class="px-6 py-5 space-y-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun acuan TS</label>
                    <select wire:model="tsTahun" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        @foreach(\App\Models\TahunAkademik::select('tahun_mulai')->distinct()->orderByDesc('tahun_mulai')->pluck('tahun_mulai') as $th)
                            <option value="{{ $th }}">{{ $th }}/{{ $th + 1 }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-400 mt-1">Data LKPS akan disajikan sebagai TS, TS-1, TS-2 relatif terhadap tahun ini.</p>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showTsModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background:#2451a8">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- LED Add modal --}}
    <div x-data x-show="$wire.showLedAddModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showLedAddModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Tambah Bagian LED</h3>
                <button @click="$wire.showLedAddModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <form wire:submit="saveLed" class="px-6 py-5 space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Bab <span class="text-red-500">*</span></label>
                        <input wire:model="ledBab" type="text" placeholder="A, B, C..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Sub Bab</label>
                        <input wire:model="ledSubBab" type="text" placeholder="1, 2..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Bagian <span class="text-red-500">*</span></label>
                    <input wire:model="ledJudul" type="text" placeholder="cth. Visi, Misi, Tujuan, dan Strategi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showLedAddModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background:#2451a8">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    {{-- LKPS Add modal --}}
    <div x-data x-show="$wire.showLkpsAddModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showLkpsAddModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Tambah Tabel LKPS</h3>
                <button @click="$wire.showLkpsAddModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <form wire:submit="saveLkps" class="px-6 py-5 space-y-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nomor Tabel <span class="text-red-500">*</span></label>
                    <input wire:model="lkpsNomor" type="text" placeholder="cth. Tabel 2.a" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Tabel <span class="text-red-500">*</span></label>
                    <input wire:model="lkpsNama" type="text" placeholder="cth. Profil Dosen Tetap" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan</label>
                    <textarea wire:model="lkpsKeterangan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showLkpsAddModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background:#2451a8">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Impor dari DKPS modal --}}
    <div x-data x-show="$wire.showImportDkpsModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showImportDkpsModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Impor dari DKPS</h3>
                <button @click="$wire.showImportDkpsModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <div class="px-6 py-5 space-y-3 text-sm text-slate-600">
                <p>Ini akan menarik data LIVE dari SISTER/PDDikti (tahun TS {{ $proses->ts_tahun }}) dan mengisi/menimpa 23 tabel LKPS resmi LAMEMBA di proses ini (Tabel 1, 2, 3a, 15, 17, 20, 23 otomatis terisi; sisanya template kosong resmi).</p>
                <p class="text-amber-600 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Tabel LKPS yang sudah Anda isi manual dengan nomor yang sama (mis. "1", "3a") akan <strong>ditimpa</strong>. Tabel dengan nomor lain tidak terpengaruh.</p>
            </div>
            <div class="flex justify-end gap-3 px-6 py-4 border-t border-slate-100">
                <button type="button" @click="$wire.showImportDkpsModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="importDariDkps" wire:loading.attr="disabled" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background:#2B8759">
                    <span wire:loading.remove wire:target="importDariDkps">Ya, Impor</span>
                    <span wire:loading wire:target="importDariDkps">Mengimpor…</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Evidence Upload modal --}}
    <div x-data x-show="$wire.showEvidenceModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showEvidenceModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Upload Evidence</h3>
                <button @click="$wire.showEvidenceModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <form wire:submit="saveEvidence" class="px-6 py-5 space-y-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Indikator Terkait</label>
                    <select wire:model="evidenceIndicatorId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <option value="">-- Opsional (jika tidak terkait indikator spesifik) --</option>
                        @foreach($indicators as $ind)
                        <option value="{{ $ind->id }}">{{ $ind->kode }} · {{ Str::limit($ind->nama, 60) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi Bukti</label>
                    <textarea wire:model="evidenceDeskripsi" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">File <span class="text-red-500">*</span></label>
                    <input wire:model="evidenceFile" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 @error('evidenceFile') border-red-400 @enderror">
                    @error('evidenceFile') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="evidenceFile" class="mt-1 text-xs text-blue-600">Mengunggah...</div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showEvidenceModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background:#2451a8" wire:loading.attr="disabled" wire:target="saveEvidence,evidenceFile">
                        <span wire:loading.remove wire:target="saveEvidence">Upload</span>
                        <span wire:loading wire:target="saveEvidence">Mengupload...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Generate Evidence dari LKPS modal --}}
    <div x-data x-show="$wire.showEvidenceLkpsModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showEvidenceLkpsModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Generate Evidence dari LKPS</h3>
                <button @click="$wire.showEvidenceLkpsModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <form wire:submit="generateEvidenceLkps" class="px-6 py-5 space-y-3">
                <p class="text-xs text-slate-500">PDF dibuat otomatis dari data SISTER/PDDikti (tabel yang sama dengan export DKPS resmi) dan langsung terlampir sebagai evidence — status tetap "belum diverifikasi" sampai direview.</p>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Indikator Terkait</label>
                    <select wire:model="evidenceLkpsIndicatorId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <option value="">-- Opsional (jika tidak terkait indikator spesifik) --</option>
                        @foreach($indicators as $ind)
                        <option value="{{ $ind->id }}">{{ $ind->kode }} · {{ Str::limit($ind->nama, 60) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tabel LKPS <span class="text-red-500">*</span></label>
                    <div class="max-h-56 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
                        @foreach($this->lkpsTablesTersedia() as [$sheet, $judul, $sumber, $auto])
                        <label class="flex items-start gap-2 px-3 py-2 text-sm hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" wire:model="evidenceLkpsSheets" value="{{ $sheet }}" class="mt-0.5 rounded border-slate-300">
                            <span>
                                <span class="font-medium text-slate-700">{{ $judul }}</span>
                                <span class="block text-xs text-slate-400">{{ $sumber }}</span>
                            </span>
                        </label>
                        @endforeach
                    </div>
                    @error('evidenceLkpsSheets') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showEvidenceLkpsModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background:#2451a8" wire:loading.attr="disabled" wire:target="generateEvidenceLkps">
                        <span wire:loading.remove wire:target="generateEvidenceLkps">Generate</span>
                        <span wire:loading wire:target="generateEvidenceLkps">Membuat PDF...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Modals --}}
    @foreach([
        ['key' => 'Bagian LED', 'show' => 'showDeleteLedModal', 'action' => 'deleteLed'],
        ['key' => 'Tabel LKPS', 'show' => 'showDeleteLkpsModal', 'action' => 'deleteLkps'],
        ['key' => 'Evidence', 'show' => 'showDeleteEvidenceModal', 'action' => 'deleteEvidence'],
    ] as $m)
    <div x-data x-show="$wire.{{ $m['show'] }}" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.{{ $m['show'] }} = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus {{ $m['key'] }}?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">Tidak bisa dibatalkan.</p>
            <div class="flex gap-3">
                <button @click="$wire.{{ $m['show'] }} = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="{{ $m['action'] }}" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
    @endforeach
</div>
