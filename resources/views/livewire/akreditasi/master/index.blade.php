<div>
    @section('title', 'Master Akreditasi Prodi')
    @section('breadcrumb')
        <span class="text-slate-400">Akreditasi</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Master Prodi</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Penjaminan Mutu · Akreditasi
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Master <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Akreditasi</span> Prodi
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Peringkat akreditasi aktif beserta masa berlaku + reminder otomatis sebelum kedaluwarsa</p>
        </div>
        @can('akreditasi.manage')
        <button wire:click="openCreate" class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#1A4F8A">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah SK Akreditasi
        </button>
        @endcan
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3.5 mb-5">
        <div class="stat"><span class="stat-bar" style="background:#1A4F8A"></span><div class="stat-l">Total Prodi</div><div class="stat-v">{{ $stats['total'] }}</div><div class="stat-s">terdaftar</div></div>
        <div class="stat"><span class="stat-bar" style="background:#2B8759"></span><div class="stat-l">Aktif</div><div class="stat-v">{{ $stats['aktif'] }}</div><div class="stat-s">akreditasi berlaku</div></div>
        <div class="stat cursor-pointer" wire:click="$set('filterReminder', 'critical')"><span class="stat-bar" style="background:#C0392B"></span><div class="stat-l">≤ 3 Bulan</div><div class="stat-v" style="color:#C0392B">{{ $stats['kadaluarsaSoon'] }}</div><div class="stat-s">segera berakhir</div></div>
        <div class="stat cursor-pointer" wire:click="$set('filterReminder', 'warning')"><span class="stat-bar" style="background:#F47920"></span><div class="stat-l">≤ 6 Bulan</div><div class="stat-v" style="color:#DD650F">{{ $stats['warning'] }}</div><div class="stat-s">perlu disiapkan</div></div>
        <div class="stat cursor-pointer" wire:click="$set('filterReminder', 'kadaluarsa')"><span class="stat-bar" style="background:#8594A6"></span><div class="stat-l">Kadaluarsa</div><div class="stat-v">{{ $stats['expired'] }}</div><div class="stat-s">sudah lewat</div></div>
    </div>

    <div class="bg-white rounded-xl p-3 mb-4" style="border:1px solid #E4E2DB">
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama prodi..." class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <select wire:model.live="filterProdi" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600 bg-white">
                <option value="">Semua Prodi</option>
                @foreach($prodis as $p) <option value="{{ $p->id }}">{{ $p->nama }}</option> @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600 bg-white">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="reakreditasi_proses">Reakreditasi (Proses)</option>
                <option value="surveilan">Surveilan</option>
                <option value="kadaluarsa">Kadaluarsa</option>
            </select>
            <select wire:model.live="filterReminder" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600 bg-white">
                <option value="">Semua Reminder</option>
                <option value="critical">≤ 3 bulan</option>
                <option value="warning">≤ 6 bulan</option>
                <option value="info">≤ 12 bulan</option>
                <option value="kadaluarsa">Kadaluarsa</option>
            </select>
            @if($search || $filterProdi || $filterStatus || $filterReminder)
            <button x-data @click="$wire.set('search',''); $wire.set('filterProdi',''); $wire.set('filterStatus',''); $wire.set('filterReminder','')"
                    class="inline-flex items-center gap-1 px-3 py-2 rounded-lg text-xs font-semibold text-slate-500 hover:bg-slate-100" title="Reset filter">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                Reset
            </button>
            @endif
        </div>
    </div>

    <div class="space-y-2.5">
        @forelse($items as $a)
        @php
            $col = $a->statusColor();
            $pkrt = $a->peringkatColor();
            $reminder = $a->reminderLevel();
            $days = $a->daysUntilExpired();
            $reminderColors = [
                'kadaluarsa' => ['#dc2626', '#fee2e2', 'Kadaluarsa'],
                'critical'   => ['#dc2626', '#fee2e2', '≤ 3 bulan'],
                'warning'    => ['#f07820', '#fff4ec', '≤ 6 bulan'],
                'info'       => ['#0891b2', '#cffafe', '≤ 12 bulan'],
            ];
            $mulai = $a->masa_berlaku_mulai; $akhir = $a->masa_berlaku_akhir;
            $totalDays = ($mulai && $akhir) ? max(1, $mulai->diffInDays($akhir)) : null;
            $pctSisa = ($totalDays !== null && $days !== null) ? max(2, min(100, round($days / $totalDays * 100))) : null;
            $barColor = $days < 0 ? '#dc2626'
                : ($reminder === 'critical' ? '#dc2626'
                : ($reminder === 'warning' ? '#f07820'
                : ($reminder === 'info' ? '#0891b2' : '#2B8759')));
        @endphp
        <div class="group bg-white rounded-xl overflow-hidden transition-all hover:shadow-md" style="border:1px solid #E4E2DB">
            <div class="flex items-stretch">
                {{-- Peringkat (lebar dikunci agar seragam di semua kartu) --}}
                <div class="flex flex-col items-center justify-center text-center px-2 py-4 overflow-hidden" style="flex:0 0 116px;background:{{ $pkrt[1] }}">
                    <span class="font-bold uppercase tracking-wider" style="font-size:9px;color:{{ $pkrt[0] }};opacity:.75">Peringkat</span>
                    <span class="font-bold leading-tight mt-1 break-words" style="font-size:17px;color:{{ $pkrt[0] }}">{{ $a->peringkat }}</span>
                    @if($a->instrument)<span class="mt-1.5 leading-tight break-words" style="font-size:9px;color:{{ $pkrt[0] }};opacity:.7">{{ $a->instrument->lembaga ?? $a->instrument->nama }}</span>@endif
                </div>

                {{-- Body --}}
                <div class="flex-1 min-w-0 px-4 sm:px-5 py-3.5" style="border-left:1px solid #EEECE4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-semibold text-[15px] leading-tight truncate" style="color:#0E1F33">{{ $a->programStudi?->nama ?? '-' }}</h3>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold flex-shrink-0" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $a->statusLabel() }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] mt-1" style="color:#8594A6">
                                <span class="font-mono">{{ $a->no_sk ?: '—' }}</span>
                                <span class="opacity-50">·</span>
                                <span>SK {{ $a->tanggal_sk?->translatedFormat('d M Y') ?? '-' }}</span>
                                @if($a->instrument)<span class="sm:hidden opacity-50">·</span><span class="sm:hidden">{{ $a->instrument->lembaga ?? $a->instrument->nama }}</span>@endif
                            </div>
                        </div>
                        {{-- Actions --}}
                        <div class="flex items-center gap-1 flex-shrink-0">
                            @if($a->skDocument)
                            <a href="{{ route('akreditasi.dokumen.download', $a->skDocument) }}" class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #d7e3fa" title="Unduh SK">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                SK
                            </a>
                            @endif
                            @if($a->sertifikatDocument)
                            <a href="{{ route('akreditasi.dokumen.download', $a->sertifikatDocument) }}" class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold" style="background:#ecfdf5;color:#047857;border:1px solid #bbf7d0" title="Unduh Sertifikat">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Sertifikat
                            </a>
                            @endif
                            @if(auth()->user()->canManageAkreditasiProdi($a->program_studi_id))
                            <button wire:click="openEdit({{ $a->id }})" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50" title="Edit SK">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="confirmDelete({{ $a->id }})" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50" title="Hapus">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                    </div>

                    {{-- Masa berlaku + progress --}}
                    <div class="mt-2.5">
                        <div class="flex items-center justify-between gap-2 text-[11px] mb-1">
                            <span style="color:#5B6B7E">Berlaku
                                <span class="font-medium" style="color:#0E1F33">{{ $mulai?->translatedFormat('M Y') ?? '-' }}</span> –
                                <span class="font-medium" style="color:#0E1F33">{{ $akhir?->translatedFormat('M Y') ?? '-' }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1 font-semibold flex-shrink-0" style="color:{{ $barColor }}">
                                @if($days < 0)
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Kadaluarsa {{ abs($days) }} hari lalu
                                @elseif($reminder)
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Sisa {{ $days }} hari
                                @else
                                Sisa {{ $days }} hari
                                @endif
                            </span>
                        </div>
                        @if($pctSisa !== null)
                        <div class="h-1.5 rounded-full overflow-hidden" style="background:#EEECE4">
                            <div class="h-full rounded-full transition-all" style="width:{{ $pctSisa }}%;background:{{ $barColor }}"></div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-16 rounded-xl bg-white" style="border:1px dashed #D8D5CC">
            <div class="w-12 h-12 rounded-full flex items-center justify-center mb-3" style="background:#FBFAF7;border:1px solid #EEECE4">
                <svg class="w-6 h-6" style="color:#8594A6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="text-sm font-medium mb-1" style="color:#5B6B7E">Belum ada data akreditasi prodi</p>
            <p class="text-xs mb-4" style="color:#8594A6">Tambahkan SK akreditasi prodi beserta masa berlakunya.</p>
            @can('akreditasi.manage')
            <button wire:click="openCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#1A4F8A">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Akreditasi
            </button>
            @endcan
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $items->links() }}</div>

    {{-- Form SK akreditasi --}}
    <div x-data x-show="$wire.showFormModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showFormModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'Tambah' }} SK Akreditasi</h3>
                <button @click="$wire.showFormModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <form wire:submit="simpan" class="px-6 py-5 space-y-3.5">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Program Studi <span class="text-red-500">*</span></label>
                        <select wire:model="f_prodi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('f_prodi') border-red-400 @enderror">
                            <option value="">— pilih —</option>
                            @foreach($formProdis as $p)<option value="{{ $p->id }}">{{ $p->nama }} ({{ strtoupper($p->jenjang) }})</option>@endforeach
                        </select>
                        @error('f_prodi')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Lembaga / Instrumen</label>
                        <select wire:model="f_instrument" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="">(ikuti instrumen prodi)</option>
                            @foreach($instruments as $i)<option value="{{ $i->id }}">{{ $i->lembaga }} — {{ $i->level }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Peringkat <span class="text-red-500">*</span></label>
                        <select wire:model="f_peringkat" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('f_peringkat') border-red-400 @enderror">
                            <option value="">— pilih —</option>
                            @foreach(\App\Livewire\Akreditasi\Master\Index::PERINGKAT as $pr)<option value="{{ $pr }}">{{ $pr }}</option>@endforeach
                        </select>
                        @error('f_peringkat')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status <span class="text-red-500">*</span></label>
                        <select wire:model="f_status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="aktif">Aktif</option>
                            <option value="proses_perpanjangan">Proses Perpanjangan</option>
                            <option value="kadaluarsa">Kadaluarsa</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nomor SK <span class="text-red-500">*</span></label>
                    <input wire:model="f_no_sk" type="text" placeholder="mis. 1234/SK/BAN-PT/Ak/S/VI/2024" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('f_no_sk') border-red-400 @enderror">
                    @error('f_no_sk')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal SK <span class="text-red-500">*</span></label>
                        <input wire:model="f_tanggal_sk" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('f_tanggal_sk') border-red-400 @enderror">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Berlaku Mulai</label>
                        <input wire:model="f_mulai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Berlaku s.d. <span class="text-red-500">*</span></label>
                        <input wire:model="f_akhir" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('f_akhir') border-red-400 @enderror">
                    </div>
                </div>
                @error('f_akhir')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan</label>
                    <input wire:model="f_catatan" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" placeholder="opsional">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Dokumen SK</label>
                        <input wire:model="f_sk_file" type="file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                            class="w-full text-sm text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-blue-50 file:text-blue-700">
                        <p class="mt-1 text-[11px] text-slate-400">PDF/Word/Gambar, maks 25MB.</p>
                        <div wire:loading wire:target="f_sk_file" class="mt-0.5 text-[11px] text-blue-600">Mengunggah…</div>
                        @error('f_sk_file')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                        @if($editingSkDocId && ($d = \App\Models\Document::find($editingSkDocId)))
                        <p class="mt-1 text-[11px] text-green-600">✓ SK saat ini: <a href="{{ route('akreditasi.dokumen.download', $d) }}" target="_blank" rel="noopener" class="underline">{{ \Illuminate\Support\Str::limit($d->nama, 30) }}</a></p>
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Sertifikat</label>
                        <input wire:model="f_sertifikat_file" type="file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                            class="w-full text-sm text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-blue-50 file:text-blue-700">
                        <p class="mt-1 text-[11px] text-slate-400">PDF/Word/Gambar, maks 25MB.</p>
                        <div wire:loading wire:target="f_sertifikat_file" class="mt-0.5 text-[11px] text-blue-600">Mengunggah…</div>
                        @error('f_sertifikat_file')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                        @if($editingSertifikatDocId && ($d = \App\Models\Document::find($editingSertifikatDocId)))
                        <p class="mt-1 text-[11px] text-green-600">✓ Sertifikat saat ini: <a href="{{ route('akreditasi.dokumen.download', $d) }}" target="_blank" rel="noopener" class="underline">{{ \Illuminate\Support\Str::limit($d->nama, 30) }}</a></p>
                        @endif
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showFormModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background:#1A4F8A">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Data Akreditasi?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"{{ $deletingName }}"</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
