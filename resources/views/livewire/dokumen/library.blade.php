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
        @can('dokumen.manage')
        <button wire:click="openUpload"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820"
            onmouseover="this.style.backgroundColor='#d96010'"
            onmouseout="this.style.backgroundColor='#f07820'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Unggah Dokumen
        </button>
        @endcan
    </div>

    {{-- Stats cards (selaras gaya kartu dashboard utama) --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
        @foreach([
            ['label' => 'Total Dokumen',   'val' => $stats['total'],    'c' => '#1A4F8A'],
            ['label' => 'Disetujui',       'val' => $stats['approved'], 'c' => '#2B8759'],
            ['label' => 'Sedang Direview', 'val' => $stats['review'],   'c' => '#F47920'],
            ['label' => 'Draft',           'val' => $stats['draft'],    'c' => '#94a3b8'],
        ] as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl p-3 mb-4" style="border:1px solid #E4E2DB">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama atau nomor dokumen..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none"
                    onfocus="this.style.borderColor='#2451a8'; this.style.boxShadow='0 0 0 3px rgba(36,81,168,0.15)'"
                    onblur="this.style.borderColor=''; this.style.boxShadow=''">
            </div>
            <select wire:model.live="filterTipe" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none text-slate-600">
                <option value="">Semua Tipe</option>
                @foreach($tipeOptions as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterUnit" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none text-slate-600">
                <option value="">Semua Unit Kerja</option>
                @foreach($unitKerjas as $uk)
                <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none text-slate-600">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="review">Review</option>
                <option value="approved">Disetujui</option>
                <option value="expired">Kadaluarsa</option>
                <option value="archived">Diarsipkan</option>
            </select>
        </div>
    </div>

    {{-- Documents list --}}
    <div class="space-y-3">
        @forelse($documents as $doc)
        @php
            $statusMap = [
                'draft'     => ['border' => '#94a3b8', 'bg' => '#f1f5f9', 'color' => '#64748b', 'label' => 'Draft'],
                'review'    => ['border' => '#f07820', 'bg' => '#fff4ec', 'color' => '#c2410c', 'label' => 'Review'],
                'approved'  => ['border' => '#16a34a', 'bg' => '#dcfce7', 'color' => '#15803d', 'label' => 'Disetujui'],
                'expired'   => ['border' => '#dc2626', 'bg' => '#fee2e2', 'color' => '#dc2626', 'label' => 'Kadaluarsa'],
                'archived'  => ['border' => '#475569', 'bg' => '#e2e8f0', 'color' => '#475569', 'label' => 'Diarsipkan'],
            ];
            $s = $statusMap[$doc->status] ?? $statusMap['draft'];
            $ext = strtolower($doc->fileExtension());
            $iconColor = match(true) {
                in_array($ext, ['pdf']) => '#dc2626',
                in_array($ext, ['doc', 'docx']) => '#2451a8',
                in_array($ext, ['xls', 'xlsx']) => '#16a34a',
                in_array($ext, ['ppt', 'pptx']) => '#f07820',
                in_array($ext, ['png', 'jpg', 'jpeg']) => '#8b5cf6',
                default => '#64748b',
            };
        @endphp
        <div class="group bg-white rounded-xl overflow-hidden transition-all hover:shadow-md flex items-stretch" style="border:1px solid #E4E2DB">
            {{-- File type icon (lebar dikunci agar seragam) --}}
            <div class="flex items-center justify-center" style="flex:0 0 64px;background:#FBFAF7;border-right:1px solid #EEECE4">
                <div class="flex items-center justify-center rounded-lg text-white font-bold uppercase shadow-sm"
                     style="width:42px;height:50px;font-size:11px;background:{{ $iconColor }}">
                    {{ strtoupper($ext) ?: 'DOC' }}
                </div>
            </div>

            {{-- Content --}}
            <div class="flex-1 min-w-0 px-4 sm:px-5 py-3.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-semibold leading-tight truncate" style="font-size:15px;color:#0E1F33">{{ $doc->nama }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full font-semibold flex-shrink-0" style="font-size:11px;background:{{ $s['bg'] }};color:{{ $s['color'] }}">
                                {{ $s['label'] }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-medium capitalize flex-shrink-0" style="font-size:11px;background:#F1EFE9;color:#5B6B7E">
                                {{ $tipeOptions[$doc->tipe] ?? $doc->tipe }}
                            </span>
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md font-mono font-semibold flex-shrink-0" style="font-size:11px;background:#edf2fb;color:#2451a8">
                                v{{ $doc->versi }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1 mt-0.5 min-w-0" style="font-size:11.5px;color:#2451a8" title="{{ $doc->namaFileTampil() }}">
                            <svg class="w-3 h-3 flex-shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" rel="noopener" class="truncate hover:underline">{{ $doc->namaFileTampil() }}</a>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5" style="font-size:11.5px;color:#8594A6">
                            @if($doc->no_dokumen)
                            <span class="font-mono" style="color:#5B6B7E">{{ $doc->no_dokumen }}</span>
                            @endif
                            @if($doc->unitKerja)
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                                {{ $doc->unitKerja->nama_unit }}
                            </span>
                            @endif
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                {{ $doc->fileSizeFormatted() }}
                            </span>
                            @if($doc->versions_count > 0)
                            <button wire:click="openHistory({{ $doc->id }})" class="inline-flex items-center gap-1 font-semibold hover:underline" style="color:#2451a8">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ $doc->versions_count }} versi lama
                            </button>
                            @endif
                            @if($doc->tanggal_kadaluarsa)
                            @php $daysLeft = now()->diffInDays($doc->tanggal_kadaluarsa, false); @endphp
                            <span class="inline-flex items-center gap-1 font-medium" style="color:{{ $daysLeft < 0 ? '#dc2626' : ($daysLeft <= 30 ? '#c2410c' : '#8594A6') }}">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                s/d {{ $doc->tanggal_kadaluarsa->format('d M Y') }}@if($daysLeft < 0) · kadaluarsa @elseif($daysLeft <= 30) · {{ $daysLeft }} hari lagi @endif
                            </span>
                            @endif
                        </div>
                    </div>

                    {{-- Action buttons --}}
                    <div class="flex items-center gap-0.5 flex-shrink-0">
                        <a href="{{ route('dokumen.preview', $doc) }}" target="_blank"
                           class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Preview">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </a>
                        <a href="{{ route('dokumen.download', $doc) }}"
                           class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Download">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        </a>
                        @php $bisaKelola = auth()->user()->canManageDokumenUnit($doc->unit_kerja_id); @endphp                        @if($bisaKelola)
                        <button wire:click="openVersion({{ $doc->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Upload Versi Baru">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </button>
                        @if($doc->status === 'draft')
                        <button wire:click="submitForReview({{ $doc->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-orange-600 hover:bg-orange-50 transition-colors" title="Ajukan Review">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                        </button>
                        @endif
                        @endif
                        @if($doc->status === 'review' && auth()->user()->canApproveDokumen())
                        <button wire:click="approve({{ $doc->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-green-600 hover:bg-green-50 transition-colors" title="Setujui">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </button>
                        @endif
                        @if($bisaKelola)
                        <button wire:click="openEdit({{ $doc->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit Metadata">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="confirmDelete({{ $doc->id }})"
                            class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada dokumen</p>
            <p class="text-xs text-slate-400 mb-4">Mulai dengan mengunggah dokumen pertama Anda</p>
            @can('dokumen.manage')
            <button wire:click="openUpload" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Unggah Dokumen
            </button>
            @endcan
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
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        File Dokumen {!! $editingId ? '<span class="text-xs text-slate-400 font-normal">(opsional — upload baru akan menjadi versi baru)</span>' : '<span class="text-red-500">*</span>' !!}
                    </label>
                    <input wire:model="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 @error('file') border-red-400 @enderror">
                    <p class="mt-1 text-xs text-slate-400">Maksimal 25 MB. Format: PDF, Word, Excel, PowerPoint, atau gambar.</p>
                    @error('file') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="file" class="mt-1 text-xs text-blue-600">
                        <svg class="inline w-3 h-3 animate-spin mr-1" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                        Mengunggah file...
                    </div>
                </div>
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
