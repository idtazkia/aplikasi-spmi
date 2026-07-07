<div>
    @section('title', 'Jadwal AMI')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.periode.index') }}" class="text-slate-400 hover:text-slate-600">Periode</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Jadwal</span>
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
                Jadwal <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Audit</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">@if($selectedPeriode) {{ $selectedPeriode->nama }} @else Pilih periode AMI @endif</p>
        </div>
        <div class="flex items-center gap-2">
            {{-- View toggle --}}
            <div class="inline-flex items-center bg-slate-100 rounded-lg p-1">
                <button wire:click="setView('list')" class="px-3 py-1.5 rounded text-xs font-semibold" style="{{ $viewMode === 'list' ? 'background:#fff;color:#2451a8;box-shadow:0 1px 2px rgba(0,0,0,0.05)' : 'color:#64748b' }}">List</button>
                <button wire:click="setView('calendar')" class="px-3 py-1.5 rounded text-xs font-semibold" style="{{ $viewMode === 'calendar' ? 'background:#fff;color:#2451a8;box-shadow:0 1px 2px rgba(0,0,0,0.05)' : 'color:#64748b' }}">Kalender</button>
            </div>
            @if(auth()->user()->canPlanAmiPeriode($selectedPeriode))
            <a href="{{ route('ami.jadwal.create', ['periode' => $periode]) }}" @class(['flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap', 'opacity-50 pointer-events-none' => !$periode])
                style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Jadwal
            </a>
            @elseif($selectedPeriode && $selectedPeriode->status !== 'aktif')
            <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-medium" style="background:#f1f5f9;color:#64748b;" title="Penjadwalan hanya untuk periode berstatus Aktif">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Periode {{ $selectedPeriode->statusLabel() }} — tidak bisa dijadwalkan
            </span>
            @endif
        </div>
    </div>

    {{-- Periode selector + filter --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-52">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Periode AMI</label>
                <select wire:model.live="periode" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    <option value="">-- Pilih Periode --</option>
                    @foreach($periodes as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }} ({{ ucfirst($p->status) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-44">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Cari Auditi</label>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari unit auditi..."
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Status</label>
                <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                    <option value="">Semua</option>
                    <option value="terjadwal">Terjadwal</option>
                    <option value="berlangsung">Berlangsung</option>
                    <option value="selesai">Selesai</option>
                    <option value="ditunda">Ditunda</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>
            </div>
        </div>
    </div>

    @if(!$periode)
    <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
        <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/></svg>
        <p class="text-sm font-medium text-slate-500 mb-1">Pilih periode AMI terlebih dahulu</p>
        <p class="text-xs text-slate-400">Atau <a href="{{ route('ami.periode.index') }}" class="font-semibold" style="color:#2451a8">buat periode baru</a></p>
    </div>
    @elseif($viewMode === 'list')
    {{-- List view --}}
    <div class="space-y-3">
        @forelse($jadwals as $j)
        @php
            $statusColor = match($j->status) {
                'terjadwal'   => ['#2451a8', '#edf2fb', '#1d4ed8', 'Terjadwal'],
                'berlangsung' => ['#f07820', '#fff4ec', '#c2410c', 'Berlangsung'],
                'selesai'     => ['#16a34a', '#dcfce7', '#15803d', 'Selesai'],
                'ditunda'     => ['#a16207', '#fef9c3', '#a16207', 'Ditunda'],
                'dibatalkan'  => ['#dc2626', '#fee2e2', '#dc2626', 'Dibatalkan'],
                default       => ['#94a3b8', '#f1f5f9', '#64748b', '-'],
            };
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow flex"
             style="border-left:4px solid {{ $statusColor[0] }}">
            {{-- Date badge --}}
            <div class="flex-shrink-0 flex flex-col items-center justify-center px-5 py-4" style="background:{{ $statusColor[1] }};border-right:1px solid #f1f5f9">
                <span class="text-[10px] font-bold tracking-wider uppercase" style="color:{{ $statusColor[2] }}">{{ $j->tanggal_pelaksanaan?->translatedFormat('M') }}</span>
                <span class="text-2xl font-bold leading-none" style="color:{{ $statusColor[0] }}">{{ $j->tanggal_pelaksanaan?->format('d') }}</span>
                <span class="text-[10px] mt-0.5 text-slate-500">{{ $j->tanggal_pelaksanaan?->format('Y') }}</span>
            </div>

            <div class="flex-1 px-5 py-4 min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800 truncate">{{ $j->auditiUnit?->nama_unit ?? '-' }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $statusColor[1] }};color:{{ $statusColor[2] }}">{{ $statusColor[3] }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold" style="{{ $j->tahap === 'kepatuhan' ? 'background:#ede9fe;color:#6d28d9' : 'background:#e0f2fe;color:#0369a1' }}">{{ $j->tahap === 'kepatuhan' ? 'Kepatuhan' : 'Kecukupan' }}</span>
                            @if($j->jam_mulai)
                            <span class="text-xs text-slate-500">{{ substr($j->jam_mulai, 0, 5) }}@if($j->jam_selesai) – {{ substr($j->jam_selesai, 0, 5) }}@endif</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-1">
                            @php $pimpinanAuditi = $j->auditiUnit?->pimpinan(); @endphp
                            <span class="inline-flex items-center gap-1" title="Pimpinan unit auditi">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-2a4 4 0 014-4h4a4 4 0 014 4v2M7 7a4 4 0 108 0 4 4 0 00-8 0zm10 14v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                                Pimpinan Auditi: <span class="font-medium text-slate-600">{{ $pimpinanAuditi?->nama_lengkap ?? 'belum ditetapkan' }}</span>
                            </span>
                            @if($j->leadAuditor)
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                Lead: {{ $j->leadAuditor->user?->nama_lengkap ?? '-' }}
                            </span>
                            @endif
                            @if($j->ruangan)
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ $j->ruangan }}
                            </span>
                            @endif
                            <span>{{ count($j->scope_standar_ids ?? []) }} standar scope</span>
                            <span>{{ $j->auditors->count() }} tim auditor</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        @if(auth()->user()->canViewAmiPelaksanaan($j))
                        <a href="{{ route('ami.pelaksanaan.show', $j) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#fff4ec;color:#f07820;border:1px solid #fed7aa">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            Audit
                        </a>
                        @endif
                        @if(auth()->user()->canPlanAmiPeriode($j->periode))
                        <a href="{{ route('ami.jadwal.edit', $j) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <button wire:click="confirmDelete({{ $j->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada jadwal audit di periode ini</p>
            <p class="text-xs text-slate-400 mb-4">Tambahkan jadwal audit untuk unit kerja yang akan diaudit</p>
            @if(auth()->user()->canPlanAmiPeriode($selectedPeriode))
            <a href="{{ route('ami.jadwal.create', ['periode' => $periode]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Jadwal
            </a>
            @endif
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $jadwals->links() }}</div>
    @else
    {{-- Calendar view (mini agenda) --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
            <h3 class="text-sm font-bold text-slate-800">Agenda Audit</h3>
            <p class="text-xs text-slate-500 mt-0.5">{{ $selectedPeriode?->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $selectedPeriode?->tanggal_selesai?->translatedFormat('d M Y') }}</p>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($allJadwalsInPeriode as $tgl => $items)
            <div class="px-5 py-4">
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-16 text-center">
                        <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400">{{ \Carbon\Carbon::parse($tgl)->translatedFormat('D') }}</p>
                        <p class="text-2xl font-bold leading-none text-slate-800">{{ \Carbon\Carbon::parse($tgl)->format('d') }}</p>
                        <p class="text-[10px] text-slate-500 mt-0.5">{{ \Carbon\Carbon::parse($tgl)->translatedFormat('M Y') }}</p>
                    </div>
                    <div class="flex-1 space-y-2">
                        @foreach($items as $j)
                        @php
                            $sc = match($j->status) {
                                'terjadwal'   => '#2451a8',
                                'berlangsung' => '#f07820',
                                'selesai'     => '#16a34a',
                                'ditunda'     => '#a16207',
                                'dibatalkan'  => '#dc2626',
                                default       => '#94a3b8',
                            };
                        @endphp
                        <div class="flex items-center gap-3 p-2 rounded-lg border border-slate-200 hover:shadow-sm transition-shadow" style="border-left:3px solid {{ $sc }}">
                            @if($j->jam_mulai)
                            <span class="text-xs font-mono font-semibold text-slate-600 w-12">{{ substr($j->jam_mulai, 0, 5) }}</span>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate">{{ $j->auditiUnit?->nama_unit }}</p>
                                <p class="text-xs text-slate-500">
                                    @if($j->leadAuditor)Lead: {{ $j->leadAuditor->user?->nama_lengkap }} · @endif
                                    @if($j->ruangan){{ $j->ruangan }}@endif
                                </p>
                            </div>
                            @if(auth()->user()->canPlanAmiPeriode($j->periode))
                            <a href="{{ route('ami.jadwal.edit', $j) }}" class="p-1 rounded text-slate-400 hover:text-blue-600 hover:bg-blue-50">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-sm text-slate-400">Belum ada jadwal di kalender.</div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Jadwal?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
