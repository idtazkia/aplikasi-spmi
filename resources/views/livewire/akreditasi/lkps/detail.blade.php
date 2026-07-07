<div class="w-full space-y-5">
    {{-- Header --}}
    <div class="flex items-end justify-between gap-6 flex-wrap">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span>
                <a href="{{ route('akreditasi.lkps-data') }}" wire:navigate class="hover:underline">Data Metrik LKPS</a>
                <span style="color:#8594A6;">›</span> Detail
            </span>
            <h1 class="mt-1.5 text-[28px] font-semibold tracking-tight" style="color:#0E1F33;letter-spacing:-.02em;">
                <span style="font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A;">{{ $judul }}</span>
            </h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">{{ $prodi->nama }} ({{ strtoupper($prodi->jenjang) }}) — live dari PDDikti Feeder</p>
        </div>
        <div class="text-right">
            <div class="text-[34px] font-semibold font-mono leading-none" style="color:#1A4F8A;letter-spacing:-.02em;">{{ number_format($total, 0, ',', '.') }}</div>
            <div class="text-[11px] mt-1" style="color:#8594A6;">{{ ['portofolio'=>'item portofolio (sumber: SISTER)','jabatan'=>'jabatan akademik (SISTER)','serdos'=>'sertifikasi (SISTER)','pendidikan'=>'pendidikan terakhir (SISTER)','diterima'=>'penerimaan (sumber: SPMB)'][$jenis] ?? $jenis }}</div>
        </div>
    </div>

    <div class="flex items-center justify-between gap-3 flex-wrap">
        <a href="{{ route('akreditasi.lkps-data') }}" wire:navigate
           class="inline-flex items-center gap-1.5 text-sm font-medium px-3 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <div class="flex items-center gap-2">
            <button wire:click="muat" wire:loading.attr="disabled" wire:target="muat"
                class="text-sm px-3 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">
                <span wire:loading.remove wire:target="muat">↻ Muat ulang</span>
                <span wire:loading wire:target="muat">Memuat…</span>
            </button>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama / NIM / NIDN…"
                class="w-64 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2" style="--tw-ring-color:#2451a8;">
        </div>
    </div>

    @if($error)
        <div class="rounded-lg px-4 py-3 text-sm" style="background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;">{{ $error }}</div>
    @else
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto" wire:loading.class="opacity-40" wire:target="muat">
            @if($jenis === 'mahasiswa')
            <table class="w-full text-sm">
                <thead style="background:#f8faff;">
                    <tr class="text-left text-xs font-semibold text-slate-600">
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">NIM</th>
                        <th class="px-4 py-2.5">Nama</th>
                        <th class="px-4 py-2.5 w-12">JK</th>
                        <th class="px-4 py-2.5 text-right w-20">IPK</th>
                        <th class="px-4 py-2.5 text-right w-20">SKS</th>
                        <th class="px-4 py-2.5">Angkatan</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($data as $i => $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2 text-slate-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-mono text-xs">{{ $r['nim'] }}</td>
                        <td class="px-4 py-2 font-medium text-slate-800">{{ $r['nama'] }}</td>
                        <td class="px-4 py-2">{{ $r['jk'] }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $r['ipk'] }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $r['sks'] }}</td>
                        <td class="px-4 py-2">{{ $r['angkatan'] }}</td>
                        <td class="px-4 py-2">{{ $r['status'] }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @elseif($jenis === 'portofolio')
            <table class="w-full text-sm">
                <thead style="background:#f8faff;">
                    <tr class="text-left text-xs font-semibold text-slate-600">
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Dosen</th>
                        <th class="px-4 py-2.5">Judul</th>
                        <th class="px-4 py-2.5 w-20 text-center">Tahun</th>
                        <th class="px-4 py-2.5 w-44">Kategori</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($data as $i => $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2 text-slate-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-medium text-slate-800 whitespace-nowrap">{{ $r['dosen'] }}</td>
                        <td class="px-4 py-2 text-slate-700">{{ $r['judul'] }}</td>
                        <td class="px-4 py-2 text-center tabular-nums {{ $r['tahun'] === '—' ? 'text-slate-300' : 'text-slate-600' }}">{{ $r['tahun'] }}</td>
                        <td class="px-4 py-2 text-xs text-slate-500">{{ $r['kategori'] }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada data portofolio.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @elseif($jenis === 'jabatan')
            <table class="w-full text-sm">
                <thead style="background:#f8faff;">
                    <tr class="text-left text-xs font-semibold text-slate-600">
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Dosen</th>
                        <th class="px-4 py-2.5">Jabatan Akademik</th>
                        <th class="px-4 py-2.5 w-32">Sejak</th>
                        <th class="px-4 py-2.5 text-center w-28">Lektor ke atas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($data as $i => $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2 text-slate-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-medium text-slate-800 whitespace-nowrap">{{ $r['dosen'] }}</td>
                        <td class="px-4 py-2 text-slate-700">{{ $r['jabatan'] }}</td>
                        <td class="px-4 py-2 text-slate-500 tabular-nums">{{ $r['sejak'] }}</td>
                        <td class="px-4 py-2 text-center">
                            @if($r['lektor'] === 'Ya')
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold" style="background:#dcfce7;color:#15803d;">Lektor+</span>
                            @else
                                <span class="text-slate-300">–</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada data jabatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @elseif($jenis === 'serdos')
            <table class="w-full text-sm">
                <thead style="background:#f8faff;">
                    <tr class="text-left text-xs font-semibold text-slate-600">
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Dosen</th>
                        <th class="px-4 py-2.5 text-center w-28">Serdos</th>
                        <th class="px-4 py-2.5">Bidang</th>
                        <th class="px-4 py-2.5 w-24 text-center">Tahun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($data as $i => $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2 text-slate-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-medium text-slate-800 whitespace-nowrap">{{ $r['dosen'] }}</td>
                        <td class="px-4 py-2 text-center">
                            @if($r['serdos'] === 'Ya')
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold" style="background:#dcfce7;color:#15803d;">Bersertifikat</span>
                            @else
                                <span class="text-slate-300">–</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-slate-600">{{ $r['bidang'] }}</td>
                        <td class="px-4 py-2 text-center tabular-nums text-slate-500">{{ $r['tahun'] }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada data sertifikasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @elseif($jenis === 'pendidikan')
            <table class="w-full text-sm">
                <thead style="background:#f8faff;">
                    <tr class="text-left text-xs font-semibold text-slate-600">
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Dosen</th>
                        <th class="px-4 py-2.5 w-20 text-center">Jenjang</th>
                        <th class="px-4 py-2.5 w-24">Gelar</th>
                        <th class="px-4 py-2.5">Bidang Studi</th>
                        <th class="px-4 py-2.5">Perguruan Tinggi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($data as $i => $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2 text-slate-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-medium text-slate-800 whitespace-nowrap">{{ $r['dosen'] }}</td>
                        <td class="px-4 py-2 text-center">
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold"
                                  style="{{ $r['jenjang'] === 'S3' ? 'background:#dcfce7;color:#15803d;' : 'background:#eff6ff;color:#1d4ed8;' }}">{{ $r['jenjang'] }}</span>
                        </td>
                        <td class="px-4 py-2 text-slate-700">{{ $r['gelar'] }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $r['bidang'] }}</td>
                        <td class="px-4 py-2 text-slate-500 text-xs">{{ $r['pt'] }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Tidak ada data pendidikan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @elseif($jenis === 'diterima')
            <table class="w-full text-sm">
                <thead style="background:#f8faff;">
                    <tr class="text-left text-xs font-semibold text-slate-600">
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Tahun Ajaran</th>
                        <th class="px-4 py-2.5 w-20 text-center">Jenjang</th>
                        <th class="px-4 py-2.5 w-32 text-right">{{ $kode === 'JML_PENDAFTAR' ? 'Pendaftar' : 'Diterima' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($data as $i => $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2 text-slate-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-medium text-slate-800">{{ $r['tahun'] }}</td>
                        <td class="px-4 py-2 text-center"><span class="px-1.5 py-0.5 rounded text-[10px] font-semibold" style="background:#eff6ff;color:#1d4ed8;">{{ $r['jenjang'] }}</span></td>
                        <td class="px-4 py-2 text-right tabular-nums font-semibold text-slate-800">{{ number_format($r['total']) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">Tidak ada data penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @else
            <table class="w-full text-sm">
                <thead style="background:#f8faff;">
                    <tr class="text-left text-xs font-semibold text-slate-600">
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">NIDN</th>
                        <th class="px-4 py-2.5">Nama</th>
                        <th class="px-4 py-2.5 w-12">JK</th>
                        <th class="px-4 py-2.5">Homebase</th>
                        <th class="px-4 py-2.5 text-center w-16">S3</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($data as $i => $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2 text-slate-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-mono text-xs">{{ $r['nidn'] }}</td>
                        <td class="px-4 py-2 font-medium text-slate-800">{{ $r['nama'] }}</td>
                        <td class="px-4 py-2">{{ $r['jk'] }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $r['homebase'] }}</td>
                        <td class="px-4 py-2 text-center">
                            @if($r['s3'] === 'Ya')
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold" style="background:#dcfce7;color:#15803d;">S3</span>
                            @else
                                <span class="text-slate-300">–</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @endif
        </div>
        @if($search !== '')
            <div class="px-4 py-2 text-xs text-slate-500 border-t border-slate-100" style="background:#fafafa;">
                Menampilkan {{ count($data) }} dari {{ $total }} data (filter: "{{ $search }}")
            </div>
        @endif
    </div>
    @endif
</div>
