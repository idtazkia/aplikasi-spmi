<div>
    @section('title', 'Proses Akreditasi')
    @section('breadcrumb')
        <span class="text-slate-400">Akreditasi</span>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">Proses Akreditasi</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#2451a8">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Akreditasi</span>
            </div>
            <h1 class="text-xl font-bold text-slate-800">Proses Akreditasi (LED + LKPS)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Penyusunan LED, LKPS, dan upload evidence per indikator</p>
        </div>
        @can('akreditasi.manage')
        <button wire:click="openCreate" class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Mulai Proses Akreditasi
        </button>
        @endcan
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 gap-3.5 mb-5">
        @foreach([
            ['label' => 'Total Proses', 'val' => $stats['total'],   'c' => '#1A4F8A'],
            ['label' => 'Aktif',        'val' => $stats['aktif'],   'c' => '#F47920'],
            ['label' => 'Selesai',      'val' => $stats['selesai'], 'c' => '#2B8759'],
        ] as $st)
        <div class="bg-white rounded-xl p-4 relative overflow-hidden" style="border:1px solid #E4E2DB;">
            <span class="absolute top-0 left-0 h-0.5 w-8" style="background:{{ $st['c'] }};"></span>
            <span class="text-[10px] font-bold uppercase tracking-wider" style="color:#5B6B7E;">{{ $st['label'] }}</span>
            <div class="text-[26px] font-semibold leading-none mt-1.5 font-mono" style="color:#0E1F33;letter-spacing:-.02em;">{{ $st['val'] }}</div>
        </div>
        @endforeach
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama..." class="flex-1 min-w-52 px-3 py-2 border border-slate-300 rounded-lg text-sm">
            <select wire:model.live="filterProdi" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Prodi</option>
                @foreach($prodis as $p) <option value="{{ $p->id }}">{{ $p->nama }}</option> @endforeach
            </select>
            <select wire:model.live="filterTahap" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Tahap</option>
                <option value="persiapan">Persiapan</option>
                <option value="asesmen_kecukupan">Asesmen Kecukupan</option>
                <option value="asesmen_lapangan">Asesmen Lapangan</option>
                <option value="hasil">Hasil</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>
    </div>

    <div class="space-y-3">
        @forelse($items as $p)
        @php
            $col = $p->tahapColor();
            $prog = $p->progress();
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow" style="border-left:4px solid {{ $col[0] }}">
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-3 mb-2">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <a href="{{ route('akreditasi.proses.show', $p) }}" class="font-semibold text-sm text-slate-800 hover:underline">{{ $p->nama }}</a>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $p->tahapLabel() }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-2">
                            @if($p->programStudi) <span><strong>{{ $p->programStudi->nama }}</strong> ({{ strtoupper($p->programStudi->jenjang) }})</span> @endif
                            @if($p->instrument) <span>{{ $p->instrument->nama }}</span> @endif
                            @if($p->koordinator) <span>Koordinator: {{ $p->koordinator->nama_lengkap }}</span> @endif
                            @if($p->target_selesai) <span>Target: {{ $p->target_selesai->format('d M Y') }}</span> @endif
                        </div>
                        <div class="flex items-center gap-2 mt-2">
                            <div class="flex-1 max-w-xs h-1.5 rounded-full bg-slate-100">
                                <div class="h-1.5 rounded-full" style="width:{{ $prog['percent'] }}%;background:{{ $col[0] }}"></div>
                            </div>
                            <span class="text-xs text-slate-500">{{ $prog['current'] }}/{{ $prog['total'] }} tahap</span>
                            <span class="text-xs text-slate-500">·</span>
                            <span class="text-xs text-slate-500">{{ $p->led_sections_count }} LED</span>
                            <span class="text-xs text-slate-500">·</span>
                            <span class="text-xs text-slate-500">{{ $p->lkps_tables_count }} LKPS</span>
                            <span class="text-xs text-slate-500">·</span>
                            <span class="text-xs text-slate-500">{{ $p->evidences_count }} bukti</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('akreditasi.proses.show', $p) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">Kelola</a>
                        @if(auth()->user()->canManageAkreditasiProdi($p->program_studi_id))
                        <button wire:click="confirmDelete({{ $p->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <p class="text-sm text-slate-400 mb-3">Belum ada proses akreditasi</p>
            @can('akreditasi.manage')
            <button wire:click="openCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Mulai Proses
            </button>
            @endcan
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $items->links() }}</div>

    {{-- Create Modal --}}
    <div x-data x-show="$wire.showCreateModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showCreateModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Mulai Proses Akreditasi</h3>
                <button @click="$wire.showCreateModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="create" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Proses <span class="text-red-500">*</span></label>
                    <input wire:model="newNama" type="text" placeholder="cth. Reakreditasi 2026" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newNama') border-red-400 @enderror">
                    @error('newNama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Program Studi <span class="text-red-500">*</span></label>
                        <select wire:model="newProdiId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newProdiId') border-red-400 @enderror">
                            <option value="">-- Pilih --</option>
                            @foreach($formProdis as $p) <option value="{{ $p->id }}">{{ $p->nama }}</option> @endforeach
                        </select>
                        @error('newProdiId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Instrumen <span class="text-red-500">*</span></label>
                        <select wire:model="newInstrumentId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newInstrumentId') border-red-400 @enderror">
                            <option value="">-- Pilih --</option>
                            @foreach($instruments as $i) <option value="{{ $i->id }}">{{ $i->nama }}</option> @endforeach
                        </select>
                        @error('newInstrumentId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Pengajuan <span class="text-red-500">*</span></label>
                        <input wire:model="newTanggalPengajuan" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Selesai <span class="text-red-500">*</span></label>
                        <input wire:model="newTargetSelesai" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">TS — Tahun Sekarang (acuan LKPS) <span class="text-red-500">*</span></label>
                    <select wire:model="newTsTahun" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newTsTahun') border-red-400 @enderror">
                        @foreach(\App\Models\TahunAkademik::select('tahun_mulai')->distinct()->orderByDesc('tahun_mulai')->pluck('tahun_mulai') as $th)
                            <option value="{{ $th }}">{{ $th }}/{{ $th + 1 }} (TS-2: {{ $th-2 }}/{{ $th-1 }} · TS-1: {{ $th-1 }}/{{ $th }} · TS: {{ $th }}/{{ $th+1 }})</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-400 mt-1">Tahun acuan untuk data LKPS (TS, TS-1, TS-2 diturunkan dari sini).</p>
                    @error('newTsTahun') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showCreateModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8">Mulai</button>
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Proses?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"{{ $deletingName }}" + semua LED/LKPS/Evidence akan dihapus.</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
