<div>
    @section('title', 'Periode Monev')
    @section('breadcrumb')
        <span class="text-slate-400">Monev</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Periode</span>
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
                Evaluasi · Monitoring &amp; Evaluasi
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Periode <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Monev</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Siklus monitoring bulanan, triwulan, semester, atau tahunan</p>
        </div>
        @if(auth()->user()->canManageMonevPeriode())
        <button wire:click="openCreate" class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Periode
        </button>
        @endif
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-5">
        <div class="stat"><span class="stat-bar" style="background:#1A4F8A"></span><div class="stat-l">Total</div><div class="stat-v">{{ $stats['total'] }}</div><div class="stat-s">periode monev</div></div>
        <div class="stat"><span class="stat-bar" style="background:#F47920"></span><div class="stat-l">Aktif</div><div class="stat-v">{{ $stats['aktif'] }}</div><div class="stat-s">sedang berjalan</div></div>
        <div class="stat"><span class="stat-bar" style="background:#8594A6"></span><div class="stat-l">Tutup</div><div class="stat-v">{{ $stats['tutup'] }}</div><div class="stat-s">pengisian ditutup</div></div>
        <div class="stat"><span class="stat-bar" style="background:#2B8759"></span><div class="stat-l">Finalisasi</div><div class="stat-v">{{ $stats['finalisasi'] }}</div><div class="stat-s">selesai dianalisis</div></div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama periode..." class="flex-1 min-w-52 px-3 py-2 border border-slate-300 rounded-lg text-sm">
            <select wire:model.live="filterFrekuensi" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Frekuensi</option>
                <option value="bulanan">Bulanan</option>
                <option value="triwulan">Triwulan</option>
                <option value="semester">Semester</option>
                <option value="tahunan">Tahunan</option>
            </select>
            <select wire:model.live="filterJenis" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Jenis</option>
                @foreach(\App\Models\MonevPeriode::JENIS as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="rencana">Rencana</option>
                <option value="aktif">Aktif</option>
                <option value="tutup">Tutup</option>
                <option value="finalisasi">Finalisasi</option>
            </select>
        </div>
    </div>

    <div class="space-y-3">
        @forelse($periodes as $p)
        @php
            $col = $p->statusColor();
            $pct = $p->pelaksanaans_count > 0 ? round($p->tercapai_count / $p->pelaksanaans_count * 100) : 0;
            $approaching = $p->deadlineApproaching();
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow" style="border-left:4px solid {{ $col[0] }}">
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-3 mb-2">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800">{{ $p->nama }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $p->statusLabel() }}</span>
                            @php $jc = $p->jenisColor(); @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold" style="background:{{ $jc[0] }};color:{{ $jc[1] }}">{{ $p->jenisLabel() }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-600">{{ $p->frekuensiLabel() }} #{{ $p->periode_ke }}</span>
                            @if($approaching)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-700">Deadline ≤ 7 hari</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-2">
                            @if($p->tahunAkademik) <span>{{ $p->tahunAkademik->nama }}</span> @endif
                            <span>{{ $p->tanggal_mulai?->format('d M Y') }} – {{ $p->tanggal_selesai?->format('d M Y') }}</span>
                            @if($p->deadline_pengisian) <span>Deadline: {{ $p->deadline_pengisian->format('d M Y') }}</span> @endif
                        </div>
                        @if($p->pelaksanaans_count > 0)
                        <div class="flex items-center gap-2">
                            <div class="flex-1 max-w-xs h-1.5 rounded-full bg-slate-100">
                                <div class="h-1.5 rounded-full" style="width:{{ $pct }}%;background:{{ $pct >= 80 ? '#16a34a' : ($pct >= 40 ? '#2451a8' : '#f07820') }}"></div>
                            </div>
                            <span class="text-xs text-slate-500">{{ $p->tercapai_count }}/{{ $p->pelaksanaans_count }} tercapai ({{ $pct }}%)</span>
                        </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('monev.pelaksanaan.index', ['periode' => $p->id]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                            {{ $p->pelaksanaans_count }} Data
                        </a>
                        @if(auth()->user()->canManageMonevPeriode())
                        <button wire:click="openEdit({{ $p->id }})" title="Edit periode" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="confirmDelete({{ $p->id }})" title="Hapus periode" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <p class="text-sm text-slate-400 mb-3">Belum ada periode monev</p>
            @if(auth()->user()->canManageMonevPeriode())
            <button wire:click="openCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Periode
            </button>
            @endif
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $periodes->links() }}</div>

    {{-- Create/Edit Modal --}}
    <div x-data x-show="$wire.showModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[92vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white">
                <h3 class="font-semibold text-slate-800">{{ $editingId ? 'Edit Periode' : 'Tambah Periode Monev' }}</h3>
                <button @click="$wire.showModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Periode <span class="text-red-500">*</span></label>
                    <input wire:model="nama" type="text" placeholder="cth. Monev Triwulan 1 TA 2025/2026"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('nama') border-red-400 @enderror">
                    @error('nama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Akademik <span class="text-red-500">*</span></label>
                        <select wire:model="tahun_akademik_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="">-- Pilih --</option>
                            @foreach($tahunAkademiks as $ta) <option value="{{ $ta->id }}">{{ $ta->nama }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Evaluasi</label>
                        <select wire:model="jenis" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('jenis') border-red-400 @enderror">
                            @foreach(\App\Models\MonevPeriode::JENIS as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-400">Pemantauan · Evaluasi Diri · Asesmen (Permen 39/2025). Audit dilakukan di modul AMI.</p>
                        @error('jenis')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Frekuensi</label>
                        <select wire:model="frekuensi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="bulanan">Bulanan</option>
                            <option value="triwulan">Triwulan</option>
                            <option value="semester">Semester</option>
                            <option value="tahunan">Tahunan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Periode Ke</label>
                        <input wire:model="periode_ke" type="number" min="1" max="12" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tgl Mulai</label>
                        <input wire:model="tanggal_mulai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tgl Selesai</label>
                        <input wire:model="tanggal_selesai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Deadline</label>
                        <input wire:model="deadline_pengisian" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                    <select wire:model="status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <option value="rencana">Rencana</option>
                        <option value="aktif">Aktif (Pengisian)</option>
                        <option value="tutup">Tutup</option>
                        <option value="finalisasi">Finalisasi</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                    <textarea wire:model="catatan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8">Simpan</button>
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Periode?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"{{ $deletingName }}" akan dihapus beserta semua data monev.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
