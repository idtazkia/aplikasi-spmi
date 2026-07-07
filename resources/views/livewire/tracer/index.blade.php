<div>
    @section('title', 'Tracer Study')
    @section('breadcrumb')<span class="font-medium text-slate-600">Tracer Study</span>@endsection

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
                Evaluasi · Tracer Study
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                Tracer Study <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">Alumni</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Pelacakan alumni untuk mengukur kebermanfaatan pendidikan + masa tunggu kerja</p>
        </div>
        @can('tracer.manage')
        <a href="{{ route('tracer.create') }}" class="flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Data Alumni
        </a>
        @endcan
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-5">
        <div class="stat"><span class="stat-bar" style="background:#1A4F8A"></span><div class="stat-l">Total Alumni</div><div class="stat-v">{{ $stats['total'] }}</div><div class="stat-s">terdata</div></div>
        <div class="stat"><span class="stat-bar" style="background:#2B8759"></span><div class="stat-l">Sudah Bekerja</div><div class="stat-v">{{ $stats['bekerja'] }}</div><div class="stat-s">{{ $stats['persen_bekerja'] }}% dari total</div></div>
        <div class="stat"><span class="stat-bar" style="background:#F47920"></span><div class="stat-l">Avg Masa Tunggu</div><div class="stat-v">{{ $stats['avg_masa_tunggu'] }}</div><div class="stat-s">bulan rata-rata</div></div>
        <div class="stat"><span class="stat-bar" style="background:#6B4EA8"></span><div class="stat-l">Sesuai Bidang</div><div class="stat-v">{{ $stats['sesuai_bidang'] }}</div><div class="stat-s">{{ $stats['persen_sesuai'] }}% relevan</div></div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5">
        <div class="flex flex-wrap gap-2">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama/NIM/perusahaan..." class="flex-1 min-w-52 px-3 py-2 border border-slate-300 rounded-lg text-sm">
            <select wire:model.live="filterProdi" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Prodi</option>
                @foreach($prodis as $p) <option value="{{ $p->id }}">{{ $p->nama }}</option> @endforeach
            </select>
            <select wire:model.live="filterTahun" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Tahun</option>
                @foreach($tahunList as $th) <option value="{{ $th }}">{{ $th }}</option> @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="bekerja">Bekerja</option>
                <option value="wirausaha">Wirausaha</option>
                <option value="melanjutkan_studi">Lanjut Studi</option>
                <option value="belum_bekerja">Belum Bekerja</option>
                <option value="lainnya">Lainnya</option>
            </select>
        </div>
    </div>

    <div class="space-y-3">
        @forelse($items as $a)
        @php $statusCol = $a->statusColor(); @endphp
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-sm transition-shadow flex" style="border-left:4px solid {{ $statusCol[0] }}">
            <div class="hidden sm:flex flex-shrink-0 items-center justify-center px-5" style="background:{{ $statusCol[1] }}">
                <div class="w-12 h-12 rounded-full flex items-center justify-center text-white font-bold" style="background:{{ $statusCol[0] }}">
                    {{ strtoupper(substr($a->nama_lengkap, 0, 2)) }}
                </div>
            </div>
            <div class="flex-1 px-5 py-4 min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-semibold text-sm text-slate-800">{{ $a->nama_lengkap }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $statusCol[1] }};color:{{ $statusCol[2] }}">{{ $a->statusLabel() }}</span>
                            @if($a->nim) <span class="font-mono text-xs text-slate-500">{{ $a->nim }}</span> @endif
                            @if($a->kepuasan_pengguna_count > 0)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-blue-100 text-blue-700">{{ $a->kepuasan_pengguna_count }} penilaian pengguna</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-1">
                            @if($a->programStudi) <span>{{ $a->programStudi->nama }}</span> @endif
                            <span>Lulus {{ $a->tahun_lulus }}</span>
                            @if($a->ipk) <span>IPK {{ $a->ipk }}</span> @endif
                            @if($a->masa_tunggu_bulan !== null) <span>Masa tunggu: {{ $a->masa_tunggu_bulan }} bln</span> @endif
                        </div>
                        @if($a->status_pekerjaan === 'bekerja' || $a->status_pekerjaan === 'wirausaha')
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                            @if($a->nama_perusahaan) <span><strong>{{ $a->nama_perusahaan }}</strong>@if($a->posisi_jabatan) · {{ $a->posisi_jabatan }} @endif</span> @endif
                            @if($a->kesesuaian_bidang) <span class="px-2 py-0.5 rounded-md bg-slate-100">{{ $a->kesesuaianLabel() }}</span> @endif
                            @if($a->gaji_range) <span class="px-2 py-0.5 rounded-md bg-slate-100">{{ $a->gaji_range }}</span> @endif
                            @if($a->kota_kerja) <span>{{ $a->kota_kerja }}</span> @endif
                        </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        @if(auth()->user()->canManageTracerProdi($a->program_studi_id))
                        <a href="{{ route('tracer.edit', $a) }}" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <button wire:click="confirmDelete({{ $a->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14 rounded-xl border border-dashed border-slate-300 bg-white">
            <p class="text-sm text-slate-400 mb-3">Belum ada data alumni</p>
            @can('tracer.manage')
            <a href="{{ route('tracer.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Data Alumni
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
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus Data Alumni?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">"{{ $deletingName }}"</p>
            <div class="flex gap-3">
                <button @click="$wire.showDeleteModal = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="delete" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
</div>
