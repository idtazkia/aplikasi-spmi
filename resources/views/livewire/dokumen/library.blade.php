<div class="tz-page">
    @section('title', 'Dokumen')
    @section('breadcrumb')
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Dokumen</span>
    @endsection

    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Page Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Document Management System
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Pustaka <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Dokumen</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Kelola seluruh dokumen mutu, kebijakan, dan bukti pendukung</p>
        </div>
        {{-- Unggah terbuka untuk semua role terautentikasi --}}
        <button wire:click="openUpload"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820"
            onmouseover="this.style.backgroundColor='#d96010'"
            onmouseout="this.style.backgroundColor='#f07820'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Unggah Dokumen
        </button>
    </div>

    <style>
        @media (max-width:640px){
            .dok-row{flex-wrap:wrap}
            .dok-actions{width:100%;justify-content:flex-start;padding-top:8px;border-top:1px solid #F3F5F9;margin-top:2px}
        }
    </style>

    {{-- Stat cards = filter status (klik untuk menyaring) --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px" class="mb-4">
        @foreach([
            ['Total Dokumen', $stats['total'], '#1D4ED8', ''],
            ['Disetujui', $stats['approved'], '#18A24D', 'approved'],
            ['Sedang Direview', $stats['review'], '#F5821F', 'review'],
            ['Draft', $stats['draft'], '#94A3B8', 'draft'],
        ] as $sc)
        @php $active = $filterStatus === $sc[3]; $isFilter = $sc[3] !== ''; @endphp
        <button wire:click="{{ $isFilter ? "toggleStatus('".$sc[3]."')" : "\$set('filterStatus','')" }}"
            style="background:{{ $active && $isFilter ? '#F4F8FF' : '#fff' }};border:1.5px solid {{ $active && $isFilter ? '#A7C0F2' : '#E3E7F0' }};border-radius:13px;padding:13px 16px;display:flex;align-items:center;gap:12px;cursor:pointer;text-align:left;width:100%"
            onmouseover="this.style.borderColor='#A7C0F2'" onmouseout="this.style.borderColor='{{ $active && $isFilter ? '#A7C0F2' : '#E3E7F0' }}'">
            <span style="width:8px;height:34px;border-radius:999px;background:{{ $sc[2] }};flex:none"></span>
            <div style="display:flex;flex-direction:column;gap:1px;flex:1;min-width:0">
                <span style="font-size:10.5px;font-weight:800;letter-spacing:0.07em;color:#8592A8">{{ strtoupper($sc[0]) }}</span>
                <span style="font-size:24px;font-weight:800;line-height:1.1;color:#0E1F33">{{ $sc[1] }}</span>
            </div>
            @if($active && $isFilter)<span style="font-size:11px;font-weight:800;color:#1D4ED8;flex:none">✕</span>@endif
        </button>
        @endforeach
    </div>

    {{-- Toolbar: cari + unit + urutan + chip tipe --}}
    <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:12px 14px;display:flex;flex-direction:column;gap:10px" class="mb-4">
        <div class="flex flex-col sm:flex-row" style="gap:10px">
            <div style="position:relative;flex:1;min-width:0">
                <svg class="w-4 h-4" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#8592A8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari judul, nama file, atau unit kerja…"
                    style="width:100%;border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px 9px 34px;font-size:13px;background:#FAFBFD;color:#1F2C44"
                    onfocus="this.style.borderColor='#2451a8';this.style.background='#fff'" onblur="this.style.borderColor='#D8DDE8';this.style.background='#FAFBFD'">
            </div>
            <select wire:model.live="filterUnit" class="w-full sm:w-auto" style="border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px;font-size:12.5px;font-weight:700;color:#2A4064;background:#fff;max-width:100%">
                <option value="">Semua Unit Kerja</option>
                @foreach($unitKerjas as $uk)<option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>@endforeach
            </select>
            <select wire:model.live="sort" class="w-full sm:w-auto" style="border:1px solid #D8DDE8;border-radius:10px;padding:9px 12px;font-size:12.5px;font-weight:700;color:#2A4064;background:#fff">
                <option value="baru">Terbaru dulu</option>
                <option value="nama">Judul A–Z</option>
                <option value="besar">Ukuran terbesar</option>
            </select>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <span style="font-size:11px;font-weight:800;letter-spacing:0.06em;color:#8592A8">TIPE:</span>
            @foreach($tipeOptions as $key => $label)
            @php $cnt = $tipeCounts[$key] ?? 0; @endphp
            @if($cnt > 0)
            @php $ta = $filterTipe === $key; @endphp
            <button wire:click="toggleTipe('{{ $key }}')" style="border:1px solid {{ $ta ? '#1D4ED8' : '#E3E7F0' }};background:{{ $ta ? '#1D4ED8' : '#fff' }};color:{{ $ta ? '#fff' : '#44536E' }};font-size:12px;font-weight:700;padding:6px 13px;border-radius:999px;cursor:pointer">{{ $label }} · {{ $cnt }}</button>
            @endif
            @endforeach
            <div style="flex:1"></div>
            @if($search || $filterTipe || $filterUnit || $filterStatus)
            <button wire:click="resetFilters" style="font-size:12px;font-weight:800;color:#1D4ED8;background:none;border:none;cursor:pointer">Reset filter ✕</button>
            @endif
        </div>
    </div>

    {{-- Result meta --}}
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap" class="mb-3">
        <span style="font-size:12.5px;color:#5B6B84">Menampilkan <b style="color:#0E1F33">{{ $documents->firstItem() ?? 0 }}–{{ $documents->lastItem() ?? 0 }}</b> dari <b style="color:#0E1F33">{{ $documents->total() }}</b> dokumen</span>
        <div style="flex:1"></div>
        <span style="font-size:11.5px;color:#8592A8">Dikelompokkan per unit kerja</span>
    </div>

    {{-- Documents (grouped by unit) --}}
    @php $groups = $documents->getCollection()->groupBy(fn($d) => $d->unitKerja?->nama_unit ?? 'Tanpa Unit Kerja'); @endphp
    <div style="display:flex;flex-direction:column;gap:14px">
        @php
            $statusMap = [
                'draft'    => ['#f1f5f9', '#64748b', 'Draft'],
                'review'   => ['#fff4ec', '#c2410c', 'Review'],
                'approved' => ['#dcfce7', '#15803d', 'Disetujui'],
                'expired'  => ['#fee2e2', '#dc2626', 'Kadaluarsa'],
                'archived' => ['#e2e8f0', '#475569', 'Diarsipkan'],
            ];
            $btn = 'width:32px;height:32px;border:1px solid #E3E7F0;background:#fff;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;text-decoration:none;flex:none';
        @endphp
        @forelse($groups as $unitName => $docs)
        <div style="display:flex;flex-direction:column;gap:8px">
            {{-- Group header --}}
            <div style="display:flex;align-items:center;gap:9px;padding:0 2px">
                <span style="width:26px;height:26px;border-radius:8px;background:#EEF3FE;color:#1D4ED8;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex:none">{{ strtoupper(mb_substr($unitName, 0, 2)) }}</span>
                <span style="font-size:13.5px;font-weight:800;flex:1;min-width:0;color:#0E1F33;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $unitName }}</span>
                <span style="font-size:11.5px;font-weight:800;color:#5B6B84;background:#ECEFF4;padding:3px 10px;border-radius:999px;flex:none">{{ $docs->count() }} dokumen</span>
            </div>
            {{-- Rows --}}
            <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;overflow:hidden">
                @foreach($docs as $doc)
                @php
                    $s = $statusMap[$doc->status] ?? $statusMap['draft'];
                    $isLink = $doc->isLink();
                    $ext = strtolower($doc->fileExtension());
                    $iconColor = match(true) {
                        $isLink => '#0ea5e9',
                        in_array($ext, ['pdf']) => '#dc2626',
                        in_array($ext, ['doc', 'docx']) => '#2451a8',
                        in_array($ext, ['xls', 'xlsx']) => '#16a34a',
                        in_array($ext, ['ppt', 'pptx']) => '#f07820',
                        in_array($ext, ['png', 'jpg', 'jpeg']) => '#8b5cf6',
                        default => '#64748b',
                    };
                    $bisaKelola = auth()->user()->canManageDokumenUnit($doc->unit_kerja_id) || (int) $doc->created_by === (int) auth()->id();
                @endphp
                <div class="dok-row" style="display:flex;gap:12px;align-items:center;padding:11px 16px;border-bottom:1px solid #F3F5F9"
                     onmouseover="this.style.background='#F8FAFD'" onmouseout="this.style.background='#fff'">
                    <span style="width:42px;height:42px;border-radius:10px;background:{{ $iconColor }};color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;flex:none">{{ $isLink ? 'URL' : (strtoupper($ext) ?: 'DOC') }}</span>
                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:2px">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <span style="font-size:13.5px;font-weight:800;line-height:1.35;color:#0E1F33">{{ $doc->nama }}</span>
                            <span style="font-size:10px;font-weight:800;color:{{ $s[1] }};background:{{ $s[0] }};padding:2px 8px;border-radius:999px;flex:none">{{ $s[2] }}</span>
                            <span style="font-size:10px;font-weight:800;color:#5B6B84;background:#ECEFF4;padding:2px 8px;border-radius:999px;flex:none">{{ $tipeOptions[$doc->tipe] ?? $doc->tipe }}</span>
                            <span style="font-size:10px;font-weight:800;font-family:ui-monospace,Menlo,monospace;color:#2451a8;background:#edf2fb;padding:2px 8px;border-radius:999px;flex:none">v{{ $doc->versi }}</span>
                        </div>
                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:11.5px;color:#8592A8">
                            @if($isLink)
                            <a href="{{ $doc->url }}" target="_blank" rel="noopener" style="color:#0369a1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:340px" title="{{ $doc->url }}">🔗 {{ $doc->url }}</a>
                            @else
                            <a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" rel="noopener" style="color:#2451a8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:300px" title="{{ $doc->namaFileTampil() }}">📎 {{ $doc->namaFileTampil() }}</a>
                            <span style="flex:none">{{ $doc->fileSizeFormatted() }}</span>
                            @endif
                            @if($doc->no_dokumen)<span style="flex:none;font-family:ui-monospace,Menlo,monospace">{{ $doc->no_dokumen }}</span>@endif
                            <span style="flex:none">{{ $doc->created_at?->translatedFormat('d M Y') }}</span>
                            @if($doc->versions_count > 0)<button wire:click="openHistory({{ $doc->id }})" style="flex:none;font-weight:700;color:#2451a8;background:none;border:none;cursor:pointer">{{ $doc->versions_count }} versi lama</button>@endif
                            @if($doc->tanggal_kadaluarsa)
                            @php $daysLeft = now()->diffInDays($doc->tanggal_kadaluarsa, false); @endphp
                            <span style="flex:none;font-weight:700;color:{{ $daysLeft < 0 ? '#dc2626' : ($daysLeft <= 30 ? '#c2410c' : '#8592A8') }}">s/d {{ $doc->tanggal_kadaluarsa->format('d M Y') }}@if($daysLeft < 0) · kadaluarsa @elseif($daysLeft <= 30) · {{ $daysLeft }} hari @endif</span>
                            @endif
                        </div>
                    </div>
                    <div class="dok-actions" style="display:flex;gap:4px;flex:none;flex-wrap:wrap">
                        @if($isLink)
                        <a href="{{ route('dokumen.download', $doc) }}" target="_blank" rel="noopener" title="Buka Link" style="{{ $btn }};color:#0369a1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                        @else
                        <a href="{{ route('dokumen.preview', $doc) }}" target="_blank" title="Pratinjau" style="{{ $btn }};color:#44536E">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </a>
                        <a href="{{ route('dokumen.download', $doc) }}" title="Unduh" style="{{ $btn }};color:#44536E">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        </a>
                        @endif
                        @if($bisaKelola && !$isLink)
                        <button wire:click="openVersion({{ $doc->id }})" title="Versi Baru" style="{{ $btn }};color:#44536E">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </button>
                        @endif
                        @if($bisaKelola)
                        @if($doc->status === 'draft')
                        <button wire:click="submitForReview({{ $doc->id }})" title="Ajukan Review" style="{{ $btn }};color:#C65A0C">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                        </button>
                        @endif
                        @endif
                        @if($doc->status === 'review' && auth()->user()->canApproveDokumen())
                        <button wire:click="approve({{ $doc->id }})" title="Setujui" style="{{ $btn }};color:#137A3A">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </button>
                        @endif
                        @if($bisaKelola)
                        <button wire:click="openEdit({{ $doc->id }})" title="Edit" style="{{ $btn }};color:#44536E">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="confirmDelete({{ $doc->id }})" title="Hapus" style="{{ $btn }};color:#B3261E">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @empty
        <div style="border:1.5px dashed #C4CBDA;border-radius:13px;padding:36px;text-align:center;color:#5B6B84;font-size:13.5px">
            @if($search || $filterTipe || $filterUnit || $filterStatus)
            Tidak ada dokumen yang cocok dengan filter. <button wire:click="resetFilters" style="font-weight:700;color:#1D4ED8;background:none;border:none;cursor:pointer">Tampilkan semua</button>
            @else
            <p style="margin-bottom:12px">Belum ada dokumen. Mulai dengan mengunggah dokumen pertama Anda.</p>
            <button wire:click="openUpload" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Unggah Dokumen
            </button>
            @endif
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $documents->links() }}</div>

    {{-- ═══════════ Upload/Edit Modal ═══════════ --}}
    <div x-data x-show="$wire.showUploadModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showUploadModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit Dokumen' : 'Unggah Dokumen' }}</h3>
                <button @click="$wire.showUploadModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Dokumen <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. Kebijakan SPMI Universitas Tazkia"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('nama') border-red-400 @enderror">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tipe <span class="text-red-500">*</span></label>
                        <select wire:model="tipe" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
                            @foreach($tipeOptions as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nomor Dokumen</label>
                        <input wire:model="no_dokumen" type="text" placeholder="cth. KEB-SPMI-TZK-001"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja</label>
                    <select wire:model="unit_kerja_id" @disabled(!auth()->user()->isInstitutionalManager()) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none disabled:bg-slate-100 disabled:text-slate-500">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($formUnitKerjas as $uk)
                        <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                        @endforeach
                    </select>
                    @unless(auth()->user()->isInstitutionalManager())
                    <p class="mt-1 text-xs text-slate-400">Dokumen otomatis atas nama unit kerja Anda.</p>
                    @endunless
                </div>

                {{-- Berbagi ke unit lain --}}
                <div class="rounded-lg border border-slate-200 p-3 bg-slate-50/60">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Bagikan Dokumen Ke</label>
                    <label class="flex items-center gap-2 text-sm text-slate-700 mb-2 cursor-pointer">
                        <input type="checkbox" wire:model.live="share_all" class="rounded border-slate-300 text-blue-600">
                        <span>Semua unit kerja</span>
                    </label>
                    @unless($share_all)
                    <p class="text-xs text-slate-400 mb-1.5">Pilih unit yang boleh mengakses dokumen ini (selain unit pemiliknya).</p>
                    <div class="max-h-40 overflow-y-auto rounded-lg border border-slate-200 bg-white divide-y divide-slate-50">
                        @foreach($unitKerjas as $uk)
                        @if($uk->id !== (int) $unit_kerja_id)
                        <label class="flex items-center gap-2 px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-50 cursor-pointer" wire:key="share-{{ $uk->id }}">
                            <input type="checkbox" value="{{ $uk->id }}" wire:model.live="share_unit_ids" class="rounded border-slate-300 text-blue-600">
                            <span>{{ $uk->nama_unit }}</span>
                        </label>
                        @endif
                        @endforeach
                    </div>
                    @php $selectedShareNames = $unitKerjas->whereIn('id', collect($share_unit_ids)->map(fn($i) => (int) $i)->all())->pluck('nama_unit'); @endphp
                    @if($selectedShareNames->isNotEmpty())
                    <p class="text-xs text-emerald-600 mt-1.5"><span class="font-medium">Dibagikan ke:</span> {{ $selectedShareNames->implode(', ') }}</p>
                    @endif
                    @else
                    <p class="text-xs text-blue-600">Dokumen dapat diakses oleh seluruh unit kerja.</p>
                    @endunless
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="2" placeholder="Keterangan singkat tentang dokumen ini..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"></textarea>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Terbit</label>
                        <input wire:model="tanggal_terbit" type="date"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Berlaku Mulai</label>
                        <input wire:model="tanggal_berlaku" type="date"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kadaluarsa</label>
                        <input wire:model="tanggal_kadaluarsa" type="date"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('tanggal_kadaluarsa') border-red-400 @enderror">
                        @error('tanggal_kadaluarsa') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                {{-- Sumber dokumen: File atau Tautan --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Sumber</label>
                    <div class="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-50">
                        <button type="button" wire:click="$set('sumber','file')"
                            class="px-3 py-1.5 rounded-md text-sm font-medium {{ $sumber === 'file' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500' }}">Unggah File</button>
                        <button type="button" wire:click="$set('sumber','link')"
                            class="px-3 py-1.5 rounded-md text-sm font-medium {{ $sumber === 'link' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500' }}">Tautan (URL)</button>
                    </div>
                </div>

                @if($sumber === 'file')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        File Dokumen {!! $editingId ? '<span class="text-xs text-slate-400 font-normal">(opsional — upload baru akan menjadi versi baru)</span>' : '<span class="text-red-500">*</span>' !!}
                    </label>
                    @if($currentFileName)
                    <p class="mb-1.5 text-xs text-slate-500">File saat ini: <span class="font-medium text-slate-700">📎 {{ $currentFileName }}</span></p>
                    @endif
                    <input wire:model="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 @error('file') border-red-400 @enderror">
                    <p class="mt-1 text-xs text-slate-400">Maksimal 25 MB. Format: PDF, Word, Excel, PowerPoint, atau gambar.</p>
                    @error('file') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="file" class="mt-1 text-xs text-blue-600">
                        <svg class="inline w-3 h-3 animate-spin mr-1" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                        Mengunggah file...
                    </div>
                </div>
                @else
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tautan (URL) <span class="text-red-500">*</span></label>
                    <input wire:model="url" type="url" placeholder="https://…"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('url') border-red-400 @enderror">
                    <p class="mt-1 text-xs text-slate-400">Tautan ke dokumen/sumber eksternal (mis. Google Drive, situs regulasi).</p>
                    @error('url') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @endif
                <label class="flex items-center gap-2 cursor-pointer">
                    <input wire:model="is_public" type="checkbox" class="w-4 h-4" style="accent-color:#2451a8">
                    <span class="text-sm text-slate-700">Dokumen ini dapat diakses publik (tanpa login)</span>
                </label>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="$wire.showUploadModal = false"
                        class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8"
                        wire:loading.attr="disabled" wire:target="save,file">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══════════ New Version Modal ═══════════ --}}
    <div x-data x-show="$wire.showVersionModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showVersionModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Unggah Versi Baru</h3>
                <button @click="$wire.showVersionModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveNewVersion" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nomor Versi <span class="text-red-500">*</span></label>
                    <input wire:model="newVersi" type="text" placeholder="cth. 1.1, 2.0"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('newVersi') border-red-400 @enderror">
                    @error('newVersi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan Perubahan</label>
                    <textarea wire:model="changelog" rows="3" placeholder="Apa yang berubah di versi ini?"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">File Versi Baru <span class="text-red-500">*</span></label>
                    <input wire:model="newFile" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 @error('newFile') border-red-400 @enderror">
                    @error('newFile') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="newFile" class="mt-1 text-xs text-blue-600">Mengunggah...</div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showVersionModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="saveNewVersion,newFile">
                        <span wire:loading.remove wire:target="saveNewVersion">Simpan Versi</span>
                        <span wire:loading wire:target="saveNewVersion">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══════════ Version History Modal ═══════════ --}}
    <div x-data x-show="$wire.showHistoryModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showHistoryModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[80vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white">
                <div>
                    <h3 class="font-semibold text-slate-800">Riwayat Versi</h3>
                    @if($historyDoc)
                    <p class="text-xs text-slate-500 mt-0.5">{{ $historyDoc->nama }}</p>
                    @endif
                </div>
                <button @click="$wire.showHistoryModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="px-6 py-5 space-y-3">
                @if($historyDoc)
                {{-- Current version --}}
                <div class="border border-slate-200 rounded-lg p-3 flex items-start gap-3" style="border-left:3px solid #16a34a;background:#f0fdf4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-0.5">
                            <span class="font-mono font-bold text-sm" style="color:#15803d">v{{ $historyDoc->versi }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase" style="background:#dcfce7;color:#15803d">Saat Ini</span>
                        </div>
                        <p class="text-xs text-slate-500">{{ $historyDoc->fileSizeFormatted() }} · {{ $historyDoc->updated_at?->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                    <a href="{{ route('dokumen.download', $historyDoc) }}" class="text-xs font-semibold" style="color:#2451a8">Download</a>
                </div>

                @forelse($historyVersions as $v)
                <div class="border border-slate-200 rounded-lg p-3 flex items-start gap-3" style="border-left:3px solid #94a3b8">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-0.5">
                            <span class="font-mono font-bold text-sm text-slate-700">v{{ $v->versi }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mb-1">{{ $v->fileSizeFormatted() }} · {{ $v->created_at?->translatedFormat('d M Y, H:i') }}</p>
                        @if($v->changelog)
                        <p class="text-xs text-slate-600 italic">"{{ $v->changelog }}"</p>
                        @endif
                        @if($v->creator)
                        <p class="text-xs text-slate-400 mt-1">oleh {{ $v->creator->nama_lengkap ?? $v->creator->name }}</p>
                        @endif
                    </div>
                    <a href="{{ route('dokumen.download.version', $v) }}" class="text-xs font-semibold" style="color:#2451a8">Download</a>
                </div>
                @empty
                <p class="text-sm text-slate-400 italic text-center py-4">Belum ada versi lama.</p>
                @endforelse
                @endif
            </div>
        </div>
    </div>

    {{-- ═══════════ Delete Modal ═══════════ --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Dokumen?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus. Semua versi lama juga ikut terhapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
