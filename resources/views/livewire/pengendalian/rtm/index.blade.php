<div>
    @section('title', 'Rapat Tinjauan Manajemen')
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">RTM</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex justify-between items-end gap-6 flex-wrap mb-6">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                Pengendalian · Siklus PPEPP
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Rapat Tinjauan <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Manajemen</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Forum pimpinan untuk meninjau implementasi SPMI dan mengambil keputusan strategis</p>
        </div>
        @if(auth()->user()->canManageRtmUnit(auth()->user()->isInstitutionalManager() ? null : auth()->user()->unit_kerja_id))
        <a href="{{ route('pengendalian.rtm.create') }}"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Jadwalkan RTM
        </a>
        @endif
    </div>

    @if($bisaKelola)
    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-5">
        <div class="stat"><span class="stat-bar" style="background:#1A4F8A"></span><div class="stat-l">Total RTM</div><div class="stat-v">{{ $stats['total'] }}</div><div class="stat-s">seluruh periode</div></div>
        <div class="stat"><span class="stat-bar" style="background:#8594A6"></span><div class="stat-l">Rencana</div><div class="stat-v">{{ $stats['rencana'] }}</div><div class="stat-s">terjadwal</div></div>
        <div class="stat"><span class="stat-bar" style="background:#F47920"></span><div class="stat-l">Terlaksana</div><div class="stat-v">{{ $stats['terlaksana'] }}</div><div class="stat-s">sudah digelar</div></div>
        <div class="stat"><span class="stat-bar" style="background:#2B8759"></span><div class="stat-l">Selesai</div><div class="stat-v">{{ $stats['selesai'] }}</div><div class="stat-s">keputusan closed</div></div>
    </div>

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama RTM..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
            </div>
            <select wire:model.live="filterTa" class="w-full sm:w-auto px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Tahun Akademik</option>
                @foreach($tahunAkademiks as $ta)
                <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterUnit" class="w-full sm:w-auto px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Jenjang</option>
                <option value="universitas">Universitas</option>
                @foreach($unitKerjas as $u)
                <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="w-full sm:w-auto px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="rencana">Rencana</option>
                <option value="terlaksana">Terlaksana</option>
                <option value="tindak_lanjut">Tindak Lanjut</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>
    </div>
    @else
    <p class="text-sm text-slate-500 mb-5">Menampilkan RTM tempat Anda terdaftar sebagai peserta.</p>
    @endif

    {{-- List --}}
    <div class="space-y-3">
        @forelse($rtms as $r)
        @php
            $col = $r->statusColor();
            $pct = $r->keputusans_count > 0 ? round($r->keputusans_closed_count / $r->keputusans_count * 100) : 0;
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow flex"
             style="border-left:4px solid {{ $col[0] }}">
            {{-- Date badge --}}
            <div class="hidden sm:flex flex-shrink-0 flex-col items-center justify-center px-5 py-4" style="background:{{ $col[1] }};border-right:1px solid #f1f5f9">
                <span class="text-[10px] font-bold tracking-wider uppercase" style="color:{{ $col[2] }}">{{ $r->tanggal?->translatedFormat('M') }}</span>
                <span class="text-2xl font-bold leading-none" style="color:{{ $col[0] }}">{{ $r->tanggal?->format('d') }}</span>
                <span class="text-[10px] mt-0.5 text-slate-500">{{ $r->tanggal?->format('Y') }}</span>
            </div>

            <div class="flex-1 px-5 py-4 min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <a href="{{ route('pengendalian.rtm.show', $r) }}" class="font-semibold text-sm text-slate-800 hover:underline truncate">{{ $r->nama }}</a>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $r->statusLabel() }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">{{ $r->levelLabel() }}</span>
                            @if($r->isMultiHari())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-orange-50 text-orange-600">{{ $r->jumlahHariRapat() }} hari</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-2">
                            @if($r->isMultiHari())<span>{{ $r->rentangTanggalLabel() }}</span>@endif
                            @if($r->tahunAkademik)<span>{{ $r->tahunAkademik->nama }}</span>@endif
                            @if($jamSeragam = $r->jamSeragamLabel())<span>{{ $jamSeragam }}</span>@endif
                            @if($r->tempat)<span>{{ $r->tempat }}</span>@endif
                            <span>{{ $r->pesertas_count }} peserta</span>
                            <span>{{ $r->keputusans_count }} keputusan</span>
                        </div>
                        @if($r->keputusans_count > 0)
                        <div class="flex items-center gap-2">
                            <div class="flex-1 max-w-xs h-1.5 rounded-full bg-slate-100">
                                <div class="h-1.5 rounded-full" style="width:{{ $pct }}%;background:{{ $pct >= 80 ? '#16a34a' : ($pct >= 40 ? '#2451a8' : '#f07820') }}"></div>
                            </div>
                            <span class="text-xs text-slate-500">{{ $r->keputusans_closed_count }}/{{ $r->keputusans_count }} keputusan ditindaklanjuti</span>
                        </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('pengendalian.rtm.show', $r) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                            Detail
                        </a>
                        @if(auth()->user()->canManageRtmUnit($r->unit_kerja_id))
                        <a href="{{ route('pengendalian.rtm.edit', $r) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <button wire:click="confirmDelete({{ $r->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada RTM</p>
            <p class="text-xs text-slate-400 mb-4">Jadwalkan RTM untuk meninjau hasil audit, monev, dan menentukan langkah strategis</p>
            @if(auth()->user()->canManageRtmUnit(auth()->user()->isInstitutionalManager() ? null : auth()->user()->unit_kerja_id))
            <a href="{{ route('pengendalian.rtm.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Jadwalkan RTM
            </a>
            @endif
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $rtms->links() }}</div>

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus RTM?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus beserta semua peserta dan keputusan.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
