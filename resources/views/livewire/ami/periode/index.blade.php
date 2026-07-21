<div>
    @section('title', 'Periode AMI')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Periode AMI</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Penjaminan Mutu · Audit Mutu Internal
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Periode <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">AMI</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Siklus Audit Mutu Internal tahunan</p>
        </div>
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Periode
        </button>
    </div>

    {{-- Active period banner --}}
    @if($aktifPeriode)
    @php $pct = $aktifPeriode->jadwals_count > 0 ? round($aktifPeriode->jadwals_selesai_count / $aktifPeriode->jadwals_count * 100) : 0; @endphp
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#1a3670 0%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex-1">
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold" style="background-color:#f07820">
                        <span class="w-1.5 h-1.5 rounded-full bg-white inline-block"></span> Periode Aktif
                    </span>
                    @if($aktifPeriode->tahunAkademik)
                    <span class="text-blue-200 text-xs">{{ $aktifPeriode->tahunAkademik->nama }}</span>
                    @endif
                </div>
                <h2 class="text-lg font-bold leading-tight">{{ $aktifPeriode->nama }}</h2>
                <p class="text-blue-200 text-sm mt-1">
                    {{ $aktifPeriode->tanggal_mulai?->translatedFormat('d F Y') }} —
                    {{ $aktifPeriode->tanggal_selesai?->translatedFormat('d F Y') }}
                </p>
                <div class="mt-3">
                    <div class="flex items-center justify-between text-xs text-blue-200 mb-1">
                        <span>Progress Audit</span>
                        <span class="font-semibold">{{ $aktifPeriode->jadwals_selesai_count }}/{{ $aktifPeriode->jadwals_count }} selesai ({{ $pct }}%)</span>
                    </div>
                    <div class="w-full max-w-md h-2 rounded-full bg-white/10">
                        <div class="h-2 rounded-full transition-all" style="width:{{ $pct }}%;background:#f07820"></div>
                    </div>
                </div>
            </div>
            <a href="{{ route('ami.jadwal.index', ['periode' => $aktifPeriode->id]) }}"
                class="px-4 py-2 rounded-lg text-sm font-medium border border-white/30 hover:bg-white/10 transition-colors whitespace-nowrap text-white">
                Kelola Jadwal
            </a>
        </div>
    </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama periode..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
            </div>
            <select wire:model.live="filterTa" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Tahun Akademik</option>
                @foreach($tahunAkademiks as $ta)
                <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="aktif">Aktif</option>
                <option value="selesai">Selesai</option>
                <option value="dibatalkan">Dibatalkan</option>
            </select>
        </div>
    </div>

    {{-- List --}}
    <div class="space-y-3">
        @forelse($periodes as $p)
        @php
            $statusColor = match($p->status) {
                'draft'      => ['#94a3b8', '#f1f5f9', '#64748b', 'Draft'],
                'aktif'      => ['#2451a8', '#edf2fb', '#1d4ed8', 'Aktif'],
                'selesai'    => ['#16a34a', '#dcfce7', '#15803d', 'Selesai'],
                'dibatalkan' => ['#dc2626', '#fee2e2', '#dc2626', 'Dibatalkan'],
                default      => ['#94a3b8', '#f1f5f9', '#64748b', '-'],
            };
            $pct = $p->jadwals_count > 0 ? round($p->jadwals_selesai_count / $p->jadwals_count * 100) : 0;
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow flex"
             style="border-left:4px solid {{ $statusColor[0] }}">
            <div class="flex-1 px-5 py-4 min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800 truncate">{{ $p->nama }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $statusColor[1] }};color:{{ $statusColor[2] }}">{{ $statusColor[3] }}</span>
                            @if($p->sk_no)<span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono bg-slate-100 text-slate-600">{{ $p->sk_no }}</span>@endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-2">
                            @if($p->tahunAkademik)<span>{{ $p->tahunAkademik->nama }}</span>@endif
                            <span>{{ $p->tanggal_mulai?->format('d M Y') }} – {{ $p->tanggal_selesai?->format('d M Y') }}</span>
                            <span>{{ $p->jadwals_count }} jadwal</span>
                        </div>
                        @if($p->jadwals_count > 0)
                        <div class="flex items-center gap-2">
                            <div class="flex-1 max-w-xs h-1.5 rounded-full bg-slate-100">
                                <div class="h-1.5 rounded-full" style="width:{{ $pct }}%;background:{{ $pct >= 80 ? '#16a34a' : ($pct >= 40 ? '#2451a8' : '#f07820') }}"></div>
                            </div>
                            <span class="text-xs text-slate-500">{{ $p->jadwals_selesai_count }}/{{ $p->jadwals_count }} selesai</span>
                        </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('ami.jadwal.index', ['periode' => $p->id]) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                            Jadwal
                        </a>
                        <a href="{{ route('ami.periode.tim', $p) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa" title="Tetapkan Ketua, Sekretaris & Anggota tim auditor periode ini">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6 0a3 3 0 10-2.5-4.5"/></svg>
                            Tim Auditor
                        </a>
                        <a href="{{ route('ami.periode.opening', $p) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#dcfce7;color:#15803d;border:1px solid #bbf7d0" title="Berita Acara Pembukaan periode">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            {{ $p->isDibuka() ? 'Pembukaan ✓' : 'Buka' }}
                        </a>
                        <a href="{{ route('ami.periode.closing', $p) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca" title="Berita Acara Penutupan periode">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            {{ $p->isDitutup() ? 'Penutupan ✓' : 'Tutup' }}
                        </a>
                        <a href="{{ route('ami.form.log-temuan', $p) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="FM-AMI/04 Log Temuan Audit (PDF)">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Log Temuan
                        </a>
                        <button wire:click="openEdit({{ $p->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="confirmDelete({{ $p->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada periode AMI</p>
            <p class="text-xs text-slate-400 mb-4">Buat siklus AMI baru untuk tahun akademik berjalan</p>
            <button wire:click="openCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Periode
            </button>
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $periodes->links() }}</div>

    {{-- Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit Periode' : 'Tambah Periode AMI' }}</h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akademik <span class="text-red-500">*</span></label>
                    <select wire:model="tahun_akademik_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('tahun_akademik_id') border-red-400 @enderror">
                        <option value="">-- Pilih TA --</option>
                        @foreach($tahunAkademiks as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                        @endforeach
                    </select>
                    @error('tahun_akademik_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Periode <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. AMI 2025/2026 - Siklus 1"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('nama') border-red-400 @enderror">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Mulai <span class="text-red-500">*</span></label>
                        <input wire:model="tanggal_mulai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('tanggal_mulai') border-red-400 @enderror">
                        @error('tanggal_mulai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Selesai <span class="text-red-500">*</span></label>
                        <input wire:model="tanggal_selesai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('tanggal_selesai') border-red-400 @enderror">
                        @error('tanggal_selesai') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">No SK</label>
                        <input wire:model="sk_no" type="text" placeholder="cth. SK-AMI-001/2025" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Status <span class="text-red-500">*</span></label>
                        <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="draft">Draft</option>
                            <option value="aktif">Aktif</option>
                            <option value="selesai">Selesai</option>
                            <option value="dibatalkan">Dibatalkan</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="3" placeholder="Tujuan dan cakupan siklus AMI ini..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>

                {{-- Dokumen: SK (1 file) + Korespondensi (banyak file), PDF --}}
                <div class="pt-3 border-t border-slate-100 space-y-4">
                    {{-- SK --}}
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Dokumen SK <span class="text-slate-400 font-normal">(PDF, 1 file)</span></label>
                        @if($editDocs?->skDocument)
                        <div class="flex items-center justify-between gap-2 mb-2 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200">
                            <a href="{{ route('ami.periode.dokumen.download', [$editDocs->id, $editDocs->skDocument->id]) }}" target="_blank"
                               class="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800 truncate">
                                <svg class="w-4 h-4 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                <span class="truncate">{{ $editDocs->skDocument->nama_file ?: $editDocs->skDocument->nama }}</span>
                            </a>
                            <button type="button" wire:click="hapusSk" wire:confirm="Hapus dokumen SK ini?" class="text-xs text-red-500 hover:text-red-700 flex-none">Hapus</button>
                        </div>
                        @endif
                        <input wire:model="sk_file" type="file" accept="application/pdf"
                            class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                        <div wire:loading wire:target="sk_file" class="text-xs text-slate-400 mt-1">Mengunggah…</div>
                        @error('sk_file') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        @if($editDocs?->skDocument)<p class="text-[11px] text-slate-400 mt-1">Unggah file baru untuk mengganti SK yang ada.</p>@endif
                    </div>

                    {{-- Korespondensi --}}
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Dokumen Korespondensi <span class="text-slate-400 font-normal">(PDF, boleh banyak)</span></label>
                        @if($editDocs && $editDocs->korespondensiDocs->isNotEmpty())
                        <div class="space-y-1.5 mb-2">
                            @foreach($editDocs->korespondensiDocs as $doc)
                            <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200" wire:key="kor-{{ $doc->id }}">
                                <a href="{{ route('ami.periode.dokumen.download', [$editDocs->id, $doc->id]) }}" target="_blank"
                                   class="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800 truncate">
                                    <svg class="w-4 h-4 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span class="truncate">{{ $doc->nama_file ?: $doc->nama }}</span>
                                </a>
                                <button type="button" wire:click="hapusKorespondensi({{ $doc->id }})" wire:confirm="Hapus dokumen korespondensi ini?" class="text-xs text-red-500 hover:text-red-700 flex-none">Hapus</button>
                            </div>
                            @endforeach
                        </div>
                        @endif
                        <input wire:model="korespondensi_files" type="file" accept="application/pdf" multiple
                            class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                        <div wire:loading wire:target="korespondensi_files" class="text-xs text-slate-400 mt-1">Mengunggah…</div>
                        @error('korespondensi_files.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        @if($korespondensi_files)<p class="text-[11px] text-emerald-600 mt-1">{{ count($korespondensi_files) }} file siap diunggah saat disimpan.</p>@endif
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Periode AMI?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
