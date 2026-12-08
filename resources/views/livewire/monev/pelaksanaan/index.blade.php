<div>
    @section('title', 'Pelaksanaan Monev')
    @section('breadcrumb')
        <span class="text-slate-400">Monev</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Pelaksanaan</span>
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
                Pelaksanaan <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Monev</span>
            </h1>
            <p class="text-sm mt-1 flex items-center gap-2 flex-wrap" style="color:#5B6B7E;">
                @if($selectedPeriode)
                    @php $jc = $selectedPeriode->jenisColor(); @endphp
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold" style="background:{{ $jc[0] }};color:{{ $jc[1] }}">{{ $selectedPeriode->jenisLabel() }}</span>
                    {{ $selectedPeriode->nama }}
                @else Pilih periode @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            @can('laporan.export')
            @if($periode)
            <div class="flex items-center gap-1 pr-2 mr-1 border-r border-slate-200" title="Unduh laporan Monev{{ $filterUnit ? ' (unit terfilter)' : ' (semua unit)' }}">
                <a href="{{ route('reports.monev.pdf', ['periode' => $periode, 'unit' => $filterUnit ?: null]) }}"
                    class="text-xs font-semibold px-2.5 py-1.5 rounded" style="background:#dc2626;color:white;">PDF</a>
                <a href="{{ route('reports.monev.excel', ['periode' => $periode, 'unit' => $filterUnit ?: null]) }}"
                    class="text-xs font-semibold px-2.5 py-1.5 rounded" style="background:#16a34a;color:white;">XLSX</a>
            </div>
            @endif
            @endcan
            @can('monev.manage')
            <a href="{{ route('monev.pelaksanaan.create', ['periode' => $periode]) }}" @class(['flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium', 'opacity-50 pointer-events-none' => !$periode])
                style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Catat Capaian
            </a>
            @endcan
        </div>
    </div>

    @if($stats['total'] > 0)
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5 mb-5">
        <div class="stat"><span class="stat-bar" style="background:#1A4F8A"></span><div class="stat-l">Total Indikator</div><div class="stat-v">{{ $stats['total'] }}</div><div class="stat-s">terisi</div></div>
        <div class="stat"><span class="stat-bar" style="background:#16a34a"></span><div class="stat-l">Memenuhi</div><div class="stat-v">{{ $stats['memenuhi'] }}</div><div class="stat-s">sesuai target</div></div>
        <div class="stat"><span class="stat-bar" style="background:#0d9488"></span><div class="stat-l">Melampaui</div><div class="stat-v">{{ $stats['melampaui'] }}</div><div class="stat-s">di atas target</div></div>
        <div class="stat"><span class="stat-bar" style="background:#f07820"></span><div class="stat-l">Belum Memenuhi</div><div class="stat-v">{{ $stats['belum_memenuhi'] }}</div><div class="stat-s">di bawah target</div></div>
        <div class="stat"><span class="stat-bar" style="background:#C0392B"></span><div class="stat-l">Menyimpang</div><div class="stat-v">{{ $stats['menyimpang'] }}</div><div class="stat-s">menyimpang standar</div></div>
        <div class="stat"><span class="stat-bar" style="background:#8594A6"></span><div class="stat-l">Belum Dinilai</div><div class="stat-v">{{ $stats['belum'] }}</div><div class="stat-s">menunggu input</div></div>
    </div>
    @endif

    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-52">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Periode</label>
                <select wire:model.live="periode" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    <option value="">-- Pilih Periode --</option>
                    @foreach($periodes as $p) <option value="{{ $p->id }}">{{ $p->nama }}</option> @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-44">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Cari</label>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Indikator/sasaran..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            @if($unitKerjas->count() > 1)
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Unit</label>
                <select wire:model.live="filterUnit" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                    <option value="">Semua Unit</option>
                    @foreach($unitKerjas as $uk) <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option> @endforeach
                </select>
            </div>
            @endif
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Status</label>
                <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                    <option value="">Semua</option>
                    <option value="memenuhi">Memenuhi</option>
                    <option value="melampaui">Melampaui</option>
                    <option value="belum_memenuhi">Belum Memenuhi</option>
                    <option value="menyimpang">Menyimpang</option>
                    <option value="belum_dinilai">Belum Dinilai</option>
                </select>
            </div>
        </div>
    </div>

    @if(!$periode)
    <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
        <p class="text-sm font-medium text-slate-500">Pilih periode monev terlebih dahulu</p>
        <p class="text-xs text-slate-400 mt-1">Atau <a href="{{ route('monev.periode.index') }}" class="font-semibold" style="color:#2451a8">buat periode baru</a></p>
    </div>
    @else
    <div class="space-y-3">
        @forelse($items as $m)
        @php $col = $m->statusColor(); @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow" style="border-left:4px solid {{ $col[0] }}">
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-3 mb-2">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800">{{ $m->indikator ?? $m->sasaranMutu?->judul ?? '-' }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $m->statusLabel() }}</span>
                            @if($m->standarMutu)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono bg-slate-100 text-slate-600">{{ $m->standarMutu->kode }}</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-2">
                            <span>{{ $m->unitKerja?->nama_unit }}</span>
                            <span>{{ $m->tanggal_monev?->format('d M Y') }}</span>
                            @if($m->pelapor) <span>oleh {{ $m->pelapor->nama_lengkap }}</span> @endif
                        </div>
                        @if($m->target !== null || $m->capaian !== null)
                        <div class="grid grid-cols-{{ $m->jenis_capaian === 'huruf' ? '2' : '3' }} gap-3 mt-3 max-w-md">
                            <div class="bg-slate-50 rounded p-2 text-center">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Target</p>
                                <p class="text-sm font-bold text-slate-700">{{ $m->targetTampil() }} {{ $m->jenis_capaian === 'huruf' ? '' : $m->satuan }}</p>
                            </div>
                            <div class="bg-slate-50 rounded p-2 text-center">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Capaian</p>
                                <p class="text-sm font-bold" style="color:{{ $col[0] }}">{{ $m->capaianTampil() }} {{ $m->jenis_capaian === 'huruf' ? '' : $m->satuan }}</p>
                            </div>
                            @if($m->jenis_capaian !== 'huruf')
                            <div class="bg-slate-50 rounded p-2 text-center">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">% Capaian</p>
                                <p class="text-sm font-bold" style="color:{{ $col[0] }}">{{ $m->persen_capaian ?? '-' }}%</p>
                            </div>
                            @endif
                        </div>
                        @endif
                        @if($m->analisis)
                        <p class="text-xs text-slate-600 mt-2"><strong>Analisis:</strong> {{ Str::limit($m->analisis, 200) }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        @if($m->buktiDokumen)
                        <a href="{{ route('dokumen.download', $m->buktiDokumen) }}" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold" style="background:#fff4ec;color:#c2410c">Bukti</a>
                        @endif
                        @if(auth()->user()->canManageMonevUnit($m->unit_kerja_id))
                        <a href="{{ route('monev.pelaksanaan.edit', $m) }}" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <button wire:click="confirmDelete({{ $m->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <p class="text-sm text-slate-400 mb-3">Belum ada data monev di periode ini</p>
            @can('monev.manage')
            <a href="{{ route('monev.pelaksanaan.create', ['periode' => $periode]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Catat Capaian
            </a>
            @endcan
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
    @endif

    <div x-data x-show="$wire.showDeleteModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDeleteModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Data Monev?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"{{ $deletingName }}"</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
