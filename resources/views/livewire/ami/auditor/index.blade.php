<div>
    @section('title', 'Master Auditor')
    @section('breadcrumb')
        <span class="text-slate-400">AMI</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Master Auditor</span>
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
                Penjaminan Mutu · Audit Mutu Internal
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Master <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Auditor</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Daftar auditor mutu internal dengan kualifikasi dan sertifikasi</p>
        </div>
        <a href="{{ route('ami.auditor.create') }}"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Auditor
        </a>
    </div>

    {{-- Stats --}}
    @php
        $statCards = [
            ['Total Auditor',  $stats['total'],    'terdaftar',        '#1A4F8A'],
            ['Aktif',          $stats['aktif'],    'siap bertugas',    '#2B8759'],
            ['Lead Auditor',   $stats['lead'],     'ketua tim',        '#F47920'],
            ['Sertifikat ≤3 Bln', $stats['expiring'], 'segera kedaluwarsa', '#C0392B'],
        ];
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-5">
        @foreach($statCards as $c)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $c[3] }};"></span>
            <div class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $c[0] }}</div>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $c[1] }}</div>
            <div class="text-[11px] mt-1.5" style="color:#8594A6;">{{ $c[2] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-52">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama auditor..."
                    class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none">
            </div>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="lead">Lead Auditor</option>
                <option value="member">Anggota</option>
                <option value="trainee">Trainee</option>
            </select>
            <select wire:model.live="filterAktif" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>
    </div>

    {{-- List --}}
    <div class="space-y-3">
        @forelse($auditors as $a)
        @php
            $statusColor = match($a->status) {
                'lead'    => ['#f07820', '#fff4ec'],
                'member'  => ['#2451a8', '#edf2fb'],
                'trainee' => ['#64748b', '#f1f5f9'],
                default   => ['#64748b', '#f1f5f9'],
            };
            $expiring = $a->sertifikatExpiringSoon();
            $expired  = $a->sertifikatExpired();
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow flex"
             style="border-left:4px solid {{ $a->aktif ? $statusColor[0] : '#cbd5e1' }}; {{ !$a->aktif ? 'opacity:0.6' : '' }}">
            <div class="hidden sm:flex flex-shrink-0 items-center justify-center px-4" style="background:{{ $statusColor[1] }}">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-sm" style="background:{{ $statusColor[0] }}">
                    {{ strtoupper(substr($a->user?->nama_lengkap ?? '?', 0, 2)) }}
                </div>
            </div>
            <div class="flex-1 px-5 py-4 min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800 truncate">{{ $a->user?->nama_lengkap ?? '-' }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold" style="background:{{ $statusColor[1] }};color:{{ $statusColor[0] }}">
                                {{ $a->statusLabel() }}
                            </span>
                            @if(!$a->aktif)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Nonaktif</span>
                            @endif
                            @if($expired)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700">Sertifikat Kadaluarsa</span>
                            @elseif($expiring)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-700">Sertifikat ≤ 3 Bln</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                            @if($a->nip)<span class="font-mono">NIP: {{ $a->nip }}</span>@endif
                            @if($a->user?->email)<span>{{ $a->user->email }}</span>@endif
                            @if($a->user?->unitKerja)<span>{{ $a->user->unitKerja->nama_unit }}</span>@endif
                            @if($a->kualifikasi)<span>{{ $a->kualifikasi }}</span>@endif
                        </div>
                        <div class="flex items-center gap-3 mt-2 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2"/></svg>
                                {{ $a->jadwals_as_lead_count }} sebagai Lead
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                {{ $a->tugas_audit_count }} tugas audit
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/></svg>
                                {{ $a->pelatihans_count }} pelatihan
                            </span>
                            @if($a->masa_berlaku_sertifikat)
                            <span class="inline-flex items-center gap-1" style="color:{{ $expired ? '#dc2626' : ($expiring ? '#f07820' : '#64748b') }}">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                Sertifikat s/d {{ $a->masa_berlaku_sertifikat->format('d M Y') }}
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('ami.auditor.edit', $a) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <button wire:click="confirmDelete({{ $a->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <svg class="mx-auto mb-3 opacity-25 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            <p class="text-sm font-medium text-slate-500 mb-1">Belum ada auditor</p>
            <p class="text-xs text-slate-400 mb-4">Daftarkan user yang akan menjadi auditor mutu internal</p>
            <a href="{{ route('ami.auditor.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Auditor
            </a>
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $auditors->links() }}</div>

    {{-- Delete Modal --}}
    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Auditor?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"<span class="font-medium text-slate-700">{{ $deletingName }}</span>" akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
