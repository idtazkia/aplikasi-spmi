<div>
    @section('title', 'Continuous Improvement')
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Continuous Improvement</span>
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
                Peningkatan · Siklus PPEPP
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Continuous <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Improvement</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Aktivitas peningkatan berkelanjutan dari RTM, AMI, Monev, Survei, dan inisiatif internal</p>
        </div>
        @can('pengendalian.manage')
        <a href="{{ route('pengendalian.ci.create') }}"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah CI
        </a>
        @endcan
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-5">
        <div class="stat"><span class="stat-bar" style="background:#1A4F8A"></span><div class="stat-l">Total</div><div class="stat-v">{{ $stats['total'] }}</div><div class="stat-s">aktivitas kaizen</div></div>
        <div class="stat"><span class="stat-bar" style="background:#8594A6"></span><div class="stat-l">Rencana</div><div class="stat-v">{{ $stats['rencana'] }}</div><div class="stat-s">belum dimulai</div></div>
        <div class="stat"><span class="stat-bar" style="background:#F47920"></span><div class="stat-l">Sedang Berjalan</div><div class="stat-v">{{ $stats['in_progress'] }}</div><div class="stat-s">berjalan</div></div>
        <div class="stat"><span class="stat-bar" style="background:#2B8759"></span><div class="stat-l">Selesai</div><div class="stat-v">{{ $stats['selesai'] }}</div><div class="stat-s">tuntas</div></div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari judul CI..." class="flex-1 min-w-52 px-3 py-2 border border-slate-300 rounded-lg text-sm">
            <select wire:model.live="filterSumber" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Sumber</option>
                @foreach($sumberOptions as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
            </select>
            <select wire:model.live="filterKategori" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Kategori</option>
                @foreach($kategoriOptions as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="rencana">Rencana</option>
                <option value="in_progress">Sedang Berjalan</option>
                <option value="selesai">Selesai</option>
                <option value="ditunda">Ditunda</option>
                <option value="dibatalkan">Dibatalkan</option>
            </select>
        </div>
    </div>

    <div class="space-y-3">
        @forelse($items as $c)
        @php
            $col = $c->statusColor();
            $sumberColor = match($c->sumber) {
                'rtm' => '#2451a8', 'ami' => '#dc2626', 'monev' => '#f07820',
                'survei' => '#db2777', 'tracer' => '#0891b2', 'benchmarking' => '#7c3aed',
                default => '#64748b',
            };
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow" style="border-left:4px solid {{ $col[0] }}">
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-3 mb-2">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800">{{ $c->judul }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold" style="background:{{ $sumberColor }}15;color:{{ $sumberColor }};border:1px solid {{ $sumberColor }}30">{{ $c->sumberLabel() }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-600">{{ $c->kategoriLabel() }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $c->statusLabel() }}</span>
                        </div>
                        <p class="text-sm text-slate-600 mb-2">{{ Str::limit($c->deskripsi, 200) }}</p>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                            @if($c->picUser) <span>PIC: <strong class="text-slate-700">{{ $c->picUser->nama_lengkap }}</strong></span> @endif
                            @if($c->picUnit) <span>{{ $c->picUnit->nama_unit }}</span> @endif
                            @if($c->target_selesai) <span>Target: {{ $c->target_selesai->format('d M Y') }}</span> @endif
                            @if($c->tanggal_selesai) <span style="color:#16a34a">Selesai: {{ $c->tanggal_selesai->format('d M Y') }}</span> @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        @can('pengendalian.manage')
                        @if($c->status !== 'selesai')
                        <button wire:click="markSelesai({{ $c->id }})" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold" style="background:#dcfce7;color:#15803d">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Selesai
                        </button>
                        @endif
                        <a href="{{ route('pengendalian.ci.edit', $c) }}" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5"/></svg>
                        </a>
                        <button wire:click="confirmDelete({{ $c->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endcan
                    </div>
                </div>
                @if($c->dampak_terukur)
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-2">Dampak Terukur</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                        @foreach($c->dampak_terukur as $d)
                        <div class="bg-slate-50 rounded-lg p-2">
                            <p class="text-xs font-semibold text-slate-700">{{ $d['indikator'] ?? '' }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $d['sebelum'] ?? '' }} → <strong style="color:#16a34a">{{ $d['sesudah'] ?? '' }}</strong> {{ $d['satuan'] ?? '' }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <p class="text-sm text-slate-400 mb-3">Belum ada aktivitas CI</p>
            @can('pengendalian.manage')
            <a href="{{ route('pengendalian.ci.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah CI
            </a>
            @endcan
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $items->links() }}</div>

    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus CI?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"{{ $deletingName }}" akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
