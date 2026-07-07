<div>
    @section('title', 'Revisi Standar')
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Revisi Standar</span>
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
                Revisi <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Standar</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Usulan revisi standar mutu dengan alur approval terstruktur (diajukan → review → approved → diterapkan)</p>
        </div>
        @can('pengendalian.manage')
        <a href="{{ route('pengendalian.revisi-standar.create') }}"
            class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium whitespace-nowrap"
            style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Ajukan Revisi
        </a>
        @endcan
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3.5 mb-5">
        <div class="stat"><span class="stat-bar" style="background:#8594A6"></span><div class="stat-l">Total</div><div class="stat-v">{{ $stats['total'] }}</div><div class="stat-s">usulan revisi</div></div>
        <div class="stat"><span class="stat-bar" style="background:#5B6B7E"></span><div class="stat-l">Diajukan</div><div class="stat-v">{{ $stats['diajukan'] }}</div><div class="stat-s">menunggu</div></div>
        <div class="stat"><span class="stat-bar" style="background:#F47920"></span><div class="stat-l">Sedang Direview</div><div class="stat-v">{{ $stats['review'] }}</div><div class="stat-s">ditinjau LPM</div></div>
        <div class="stat"><span class="stat-bar" style="background:#1A4F8A"></span><div class="stat-l">Disetujui</div><div class="stat-v">{{ $stats['approved'] }}</div><div class="stat-s">disetujui</div></div>
        <div class="stat"><span class="stat-bar" style="background:#2B8759"></span><div class="stat-l">Diterapkan</div><div class="stat-v">{{ $stats['diterapkan'] }}</div><div class="stat-s">berlaku</div></div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari judul usulan..." class="flex-1 min-w-52 px-3 py-2 border border-slate-300 rounded-lg text-sm">
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="diajukan">Diajukan</option>
                <option value="review">Sedang Direview</option>
                <option value="revisi_lagi">Perlu Revisi Lagi</option>
                <option value="approved">Disetujui</option>
                <option value="rejected">Ditolak</option>
                <option value="diterapkan">Diterapkan</option>
            </select>
        </div>
    </div>

    <div class="space-y-3">
        @forelse($requests as $r)
        @php $col = $r->statusColor(); @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow" style="border-left:4px solid {{ $col[0] }}">
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <a href="{{ route('pengendalian.revisi-standar.show', $r) }}" class="font-semibold text-sm text-slate-800 hover:underline">{{ $r->judul }}</a>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $r->statusLabel() }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-600">{{ count($r->usulan_perubahan ?? []) }} field diubah</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-1">
                            @if($r->standarMutu)
                            <span class="font-mono">{{ $r->standarMutu->kode }} · {{ Str::limit($r->standarMutu->nama, 40) }}</span>
                            @endif
                            <span>Pemohon: {{ $r->pemohon?->nama_lengkap ?? '-' }}</span>
                            <span>{{ $r->created_at->translatedFormat('d M Y') }}</span>
                        </div>
                        <p class="text-xs text-slate-600 mt-1">{{ Str::limit($r->alasan_revisi, 200) }}</p>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('pengendalian.revisi-standar.show', $r) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">Detail</a>
                        @can('pengendalian.manage')
                        @if(in_array($r->status, ['diajukan', 'revisi_lagi']))
                        <a href="{{ route('pengendalian.revisi-standar.edit', $r) }}" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        @endif
                        <button wire:click="confirmDelete({{ $r->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <p class="text-sm text-slate-400 mb-3">Belum ada usulan revisi</p>
            @can('pengendalian.manage')
            <a href="{{ route('pengendalian.revisi-standar.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Ajukan Revisi
            </a>
            @endcan
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>

    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Usulan?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"{{ $deletingName }}" akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
