<div class="tz-page">
    @section('title', 'Master Referensi')
    @section('breadcrumb')
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Master Referensi</span>
    @endsection

    @php $bisaKelola = auth()->user()?->can('rip.manage'); @endphp

    {{-- Flash --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Referensi & Rujukan
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Master <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Referensi</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Kumpulan rujukan (regulasi, jurnal, data, benchmark) — dipakai sebagai justifikasi Arah Strategis</p>
        </div>
        @if($bisaKelola)
        <button wire:click="openCreate"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820"
            onmouseover="this.style.backgroundColor='#d96010'"
            onmouseout="this.style.backgroundColor='#f07820'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Referensi
        </button>
        @endif
    </div>

    {{-- Toolbar: cari + filter jenis --}}
    <div style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:12px 14px;display:flex;flex-direction:column;gap:10px" class="mb-4">
        <div style="position:relative">
            <svg class="w-4 h-4" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#8592A8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari judul atau deskripsi referensi…"
                style="width:100%;padding:9px 12px 9px 34px;border:1px solid #E3E7F0;border-radius:9px;font-size:14px;outline:none">
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center">
            <span style="font-size:11px;font-weight:800;letter-spacing:0.06em;color:#8592A8">JENIS:</span>
            @foreach(\App\Models\MasterReferensi::$jenisOptions as $key => $label)
            @php $c = $jenisCounts[$key] ?? 0; $active = $filterJenis === $key; @endphp
            <button wire:click="$set('filterJenis', @js($active ? '' : $key))"
                style="padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;border:1.4px solid {{ $active ? '#A7C0F2' : '#E3E7F0' }};background:{{ $active ? '#F4F8FF' : '#fff' }};color:{{ $active ? '#1D4ED8' : '#5B6B7E' }};cursor:pointer">
                {{ $label }} @if($c)<span style="opacity:.6">· {{ $c }}</span>@endif
            </button>
            @endforeach
        </div>
    </div>

    {{-- Daftar referensi --}}
    @if($referensis->count())
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px">
        @foreach($referensis as $r)
        @php
            $doc = $r->document;
            $isLink = $r->isLink();
            $href = $r->hrefTujuan();
        @endphp
        <div wire:key="ref-{{ $r->id }}" style="background:#fff;border:1px solid #E3E7F0;border-radius:13px;padding:14px 15px;display:flex;flex-direction:column;gap:8px">
            <div class="flex items-start gap-3">
                <span style="width:38px;height:38px;border-radius:10px;flex:none;display:flex;align-items:center;justify-content:center;background:{{ $isLink ? '#E0F2FE' : '#EEF2FB' }};color:{{ $isLink ? '#0284C7' : '#1D4ED8' }}">
                    @if($isLink)
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.828 10.172a4 4 0 010 5.656l-3 3a4 4 0 01-5.656-5.656l1.5-1.5m8.656-1.828a4 4 0 000-5.656l-.001-.001a4 4 0 00-5.656 0l-1.5 1.5"/></svg>
                    @else
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    @endif
                </span>
                <div style="flex:1;min-width:0">
                    <p style="font-weight:600;color:#0E1F33;font-size:14px;line-height:1.35;word-break:break-word">{{ $r->judul }}</p>
                    <span style="display:inline-block;margin-top:3px;font-size:10.5px;font-weight:700;letter-spacing:.03em;padding:2px 8px;border-radius:999px;background:#F1F5F9;color:#475569">{{ $r->jenisLabel() }}</span>
                </div>
            </div>
            @if($r->deskripsi)
            <p style="font-size:12.5px;color:#5B6B7E;line-height:1.45;margin:0">{{ \Illuminate\Support\Str::limit($r->deskripsi, 140) }}</p>
            @endif
            <div class="flex items-center justify-between" style="margin-top:auto;padding-top:8px;border-top:1px solid #F3F5F9">
                @if($href)
                <a href="{{ $href }}" target="_blank" rel="noopener"
                    style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:600;color:{{ $isLink ? '#0284C7' : '#1D4ED8' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    {{ $isLink ? 'Buka Tautan' : 'Buka Dokumen' }}
                </a>
                @else
                <span style="font-size:12px;color:#94A3B8">Dokumen tidak tersedia</span>
                @endif
                @if($bisaKelola)
                <div class="flex items-center gap-1">
                    <button wire:click="openEdit({{ $r->id }})" title="Edit" style="padding:6px;border-radius:8px;color:#64748B" onmouseover="this.style.background='#F1F5F9'" onmouseout="this.style.background='transparent'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button wire:click="confirmDelete({{ $r->id }})" title="Hapus" style="padding:6px;border-radius:8px;color:#DC2626" onmouseover="this.style.background='#FEF2F2'" onmouseout="this.style.background='transparent'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    <div class="mt-4">{{ $referensis->links() }}</div>
    @else
    <div style="background:#fff;border:1px dashed #D5DBE6;border-radius:13px;padding:48px 20px;text-align:center">
        <svg class="w-10 h-10 mx-auto mb-3" style="color:#CBD5E1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
        <p style="color:#64748B;font-size:14px;font-weight:500">Belum ada referensi.</p>
        @if($bisaKelola)<p style="color:#94A3B8;font-size:13px;margin-top:2px">Klik "Tambah Referensi" untuk menambahkan rujukan pertama.</p>@endif
    </div>
    @endif

    {{-- ═══════════ Modal Tambah/Edit ═══════════ --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit Referensi' : 'Tambah Referensi' }}</h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Referensi <span class="text-red-500">*</span></label>
                    <input wire:model="judul" type="text" placeholder="cth. Permendiktisaintek No. 39 Tahun 2025 tentang SPMI"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none @error('judul') border-red-400 @enderror">
                    @error('judul') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis <span class="text-red-500">*</span></label>
                    <select wire:model="jenis" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
                        @foreach(\App\Models\MasterReferensi::$jenisOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="2" placeholder="Ringkasan/keterangan singkat referensi ini…"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none resize-none"></textarea>
                </div>

                {{-- Sumber dokumen: File / Tautan / Pilih dari Arsip --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Sumber Dokumen</label>
                    <div class="inline-flex flex-wrap rounded-lg border border-slate-200 p-0.5 bg-slate-50 gap-0.5">
                        <button type="button" wire:click="$set('sumber','file')"
                            class="px-3 py-1.5 rounded-md text-sm font-medium {{ $sumber === 'file' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500' }}">Unggah File</button>
                        <button type="button" wire:click="$set('sumber','link')"
                            class="px-3 py-1.5 rounded-md text-sm font-medium {{ $sumber === 'link' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500' }}">Tautan (URL)</button>
                        <button type="button" wire:click="$set('sumber','arsip')"
                            class="px-3 py-1.5 rounded-md text-sm font-medium {{ $sumber === 'arsip' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500' }}">Pilih dari Arsip</button>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">Berkas & tautan baru otomatis tercatat di Pusat Arsip.</p>
                </div>

                @if($sumber === 'file')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        Berkas {!! $editingId ? '<span class="text-xs text-slate-400 font-normal">(opsional — biarkan kosong untuk pertahankan dokumen lama)</span>' : '<span class="text-red-500">*</span>' !!}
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
                @elseif($sumber === 'link')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tautan (URL) <span class="text-red-500">*</span></label>
                    <input wire:model="url" type="url" placeholder="https://…"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('url') border-red-400 @enderror">
                    <p class="mt-1 text-xs text-slate-400">Tautan ke sumber eksternal (mis. situs regulasi, jurnal, Google Drive).</p>
                    @error('url') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @else
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pilih Dokumen dari Pusat Arsip <span class="text-red-500">*</span></label>
                    <div style="position:relative;margin-bottom:8px">
                        <svg class="w-4 h-4" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#8592A8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input wire:model.live.debounce.300ms="arsipSearch" type="text" placeholder="Cari dokumen di arsip…"
                            style="width:100%;padding:8px 10px 8px 32px;border:1px solid #E3E7F0;border-radius:9px;font-size:13px;outline:none">
                    </div>
                    <div class="max-h-56 overflow-y-auto rounded-lg border border-slate-200 divide-y divide-slate-50">
                        @forelse($arsipDocs as $ad)
                        <label class="flex items-center gap-2.5 px-3 py-2 text-sm hover:bg-slate-50 cursor-pointer" wire:key="ad-{{ $ad->id }}">
                            <input type="radio" name="pick_doc" value="{{ $ad->id }}" wire:model.live="document_id" style="accent-color:#2451a8">
                            <span style="width:26px;height:26px;border-radius:7px;flex:none;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:800;background:{{ $ad->isLink() ? '#E0F2FE' : '#EEF2FB' }};color:{{ $ad->isLink() ? '#0284C7' : '#1D4ED8' }}">
                                {{ $ad->isLink() ? 'URL' : strtoupper(pathinfo((string) $ad->file_path, PATHINFO_EXTENSION) ?: 'DOC') }}
                            </span>
                            <span style="flex:1;min-width:0;color:#334155">{{ $ad->nama }}</span>
                        </label>
                        @empty
                        <p class="px-3 py-4 text-sm text-slate-400 text-center">Tidak ada dokumen ditemukan.</p>
                        @endforelse
                    </div>
                    @error('document_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @endif

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="$wire.showModal = false"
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

    {{-- ═══════════ Modal Hapus ═══════════ --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="px-6 py-5">
                <div class="flex items-start gap-3">
                    <span style="width:40px;height:40px;border-radius:10px;flex:none;display:flex;align-items:center;justify-content:center;background:#FEF2F2;color:#DC2626">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <div>
                        <h3 class="font-semibold text-slate-800">Hapus Referensi?</h3>
                        <p class="text-sm text-slate-500 mt-1">Referensi "<span class="font-medium">{{ $deletingName }}</span>" akan dihapus. Dokumen di Pusat Arsip tidak ikut terhapus.</p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-5">
                    <button @click="$wire.showDeleteModal = false"
                        class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button wire:click="delete"
                        class="px-5 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
                </div>
            </div>
        </div>
    </div>
</div>
