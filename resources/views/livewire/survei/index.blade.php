<div>
    @section('title', 'Survei Kepuasan')
    @section('breadcrumb')<span class="font-medium text-slate-600">Survei Kepuasan</span>@endsection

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
                Evaluasi · Survei Kepuasan
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Survei <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Kepuasan</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Buat kuesioner kepuasan dengan analisis IKM otomatis per dimensi</p>
        </div>
        @can('survei.manage')
        <a href="{{ route('survei.builder.create') }}" class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Buat Survei
        </a>
        @endcan
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-5">
        <div class="stat"><span class="stat-bar" style="background:#1A4F8A"></span><div class="stat-l">Total</div><div class="stat-v">{{ $stats['total'] }}</div><div class="stat-s">template survei</div></div>
        <div class="stat"><span class="stat-bar" style="background:#8594A6"></span><div class="stat-l">Draft</div><div class="stat-v">{{ $stats['draft'] }}</div><div class="stat-s">belum terbit</div></div>
        <div class="stat"><span class="stat-bar" style="background:#2B8759"></span><div class="stat-l">Aktif</div><div class="stat-v">{{ $stats['aktif'] }}</div><div class="stat-s">sedang berjalan</div></div>
        <div class="stat"><span class="stat-bar" style="background:#F47920"></span><div class="stat-l">Tutup</div><div class="stat-v">{{ $stats['tutup'] }}</div><div class="stat-s">selesai</div></div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama survei..." class="flex-1 min-w-52 px-3 py-2 border border-slate-300 rounded-lg text-sm">
            <select wire:model.live="filterTarget" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Target</option>
                <option value="mahasiswa">Mahasiswa</option>
                <option value="dosen">Dosen</option>
                <option value="tendik">Tendik</option>
                <option value="alumni">Alumni</option>
                <option value="pengguna_lulusan">Pengguna Lulusan</option>
                <option value="mitra">Mitra</option>
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="aktif">Aktif</option>
                <option value="tutup">Tutup</option>
            </select>
        </div>
    </div>

    <div class="space-y-3">
        @forelse($templates as $t)
        @php
            $col = $t->statusColor();
            $targetColor = match($t->target_responden) {
                'mahasiswa' => '#2451a8', 'dosen' => '#7c3aed', 'tendik' => '#0891b2',
                'alumni' => '#16a34a', 'pengguna_lulusan' => '#f07820', 'mitra' => '#db2777',
                default => '#64748b',
            };
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow" style="border-left:4px solid {{ $col[0] }}">
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800">{{ $t->nama }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $t->statusLabel() }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold uppercase tracking-wider text-white" style="background:{{ $targetColor }}">{{ $t->targetLabel() }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-2">
                            @if($t->tahunAkademik) <span>{{ $t->tahunAkademik->nama }}</span> @endif
                            <span>{{ $t->pertanyaans_count }} pertanyaan</span>
                            <span><strong class="text-slate-700">{{ $t->completed_count }}</strong>/{{ $t->respons_count }} responden</span>
                            @if($t->tanggal_tutup) <span>Tutup: {{ $t->tanggal_tutup->format('d M Y') }}</span> @endif
                        </div>
                        @if($t->status === 'aktif')
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-slate-50">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101"/></svg>
                            <code class="text-xs font-mono text-slate-600 flex-1 truncate">{{ url('/s/' . $t->slug) }}</code>
                            <button onclick="navigator.clipboard.writeText('{{ url('/s/' . $t->slug) }}'); this.innerText='Tercopy!'; setTimeout(()=>this.innerText='Copy', 2000);" class="text-xs font-semibold px-2 py-1 rounded" style="color:#2451a8;background:#eff4ff">Copy</button>
                        </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        @if($t->completed_count > 0)
                        <a href="{{ route('survei.analisis', $t) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#dcfce7;color:#15803d">Analisis</a>
                        @endif
                        @can('survei.manage')
                        <button wire:click="toggleStatus({{ $t->id }})" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#fff4ec;color:#c2410c">
                            {{ $t->status === 'aktif' ? 'Tutup' : 'Aktifkan' }}
                        </button>
                        <a href="{{ route('survei.builder.edit', $t) }}" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <button wire:click="confirmDelete({{ $t->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <p class="text-sm text-slate-400 mb-3">Belum ada survei</p>
            @can('survei.manage')
            <a href="{{ route('survei.builder.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Buat Survei
            </a>
            @endcan
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $templates->links() }}</div>

    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Survei?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"{{ $deletingName }}" + semua respons akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
