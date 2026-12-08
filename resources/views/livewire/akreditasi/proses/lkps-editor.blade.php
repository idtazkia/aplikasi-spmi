<div>
    @section('title', 'Editor LKPS: ' . $tabel->nomor_tabel)
    @section('breadcrumb')
        <a href="{{ route('akreditasi.proses.index') }}" class="text-slate-400 hover:text-slate-600">Proses</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('akreditasi.proses.show', $tabel->akreditasi_proses_id) }}" class="text-slate-400 hover:text-slate-600">{{ Str::limit($tabel->proses->nama, 25) }}</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">LKPS · {{ $tabel->nomor_tabel }}</span>
    @endsection

    @if(session('success'))
    <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">{{ session('success') }}</div>
    @endif

    <div class="mb-4">
        <a href="{{ route('akreditasi.proses.show', $tabel->akreditasi_proses_id) }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Proses
        </a>
    </div>

    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold font-mono text-white" style="background:#f07820">{{ $tabel->nomor_tabel }}</span>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">LKPS</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">Editor Tabel LKPS</h1>
        <p class="text-sm text-slate-500 mt-0.5">{{ $tabel->proses->nama }} · {{ $tabel->proses->programStudi?->nama }}</p>
    </div>

    <form wire:submit="save" class="space-y-5">
        {{-- Meta --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Informasi Tabel</h3></div>
            <div class="px-5 py-4 space-y-3">
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nomor Tabel <span class="text-red-500">*</span></label>
                        <input wire:model="nomor_tabel" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Tabel <span class="text-red-500">*</span></label>
                        <input wire:model="nama" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan</label>
                    <textarea wire:model="keterangan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                </div>
            </div>
        </div>

        {{-- Spreadsheet-like editor --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#fff4ec">
                <div>
                    <h3 class="text-sm font-bold" style="color:#f07820">Data Tabel</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ count($data_baris) }} baris · {{ count($headers) }} kolom</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="addHeader" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        + Kolom
                    </button>
                    <button type="button" wire:click="addBaris" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#f07820">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        + Baris
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr style="background:#f8fafc">
                            <th class="w-12 px-3 py-2 text-center text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">#</th>
                            @foreach($headers as $hIdx => $h)
                            <th class="px-3 py-2 border-b border-slate-200 min-w-44">
                                <div class="flex items-center gap-1">
                                    <input type="text" wire:change="updateHeaderNama({{ $hIdx }}, $event.target.value)" value="{{ $h['nama'] ?? '' }}"
                                        class="flex-1 px-2 py-1 text-sm font-semibold bg-transparent border-0 focus:outline-none focus:bg-white focus:border focus:border-slate-300 focus:rounded">
                                    @if(count($headers) > 1)
                                    <button type="button" wire:click="removeHeader({{ $hIdx }})" class="text-red-500 hover:bg-red-50 rounded p-0.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                    @endif
                                </div>
                            </th>
                            @endforeach
                            <th class="w-12 px-3 py-2 border-b border-slate-200"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data_baris as $rIdx => $row)
                        <tr wire:key="row-{{ $rIdx }}" class="border-b border-slate-100 hover:bg-slate-50">
                            <td class="px-3 py-1 text-center text-xs text-slate-500">{{ $rIdx + 1 }}</td>
                            @foreach($headers as $cIdx => $h)
                            @php
                                $lampiranJenis = null;
                                if ($isTabelStatusDosen) {
                                    $lampiranJenis = match (true) {
                                        $cIdx === $statusColIdx => 'status',
                                        $jabatanColIdx >= 0 && $cIdx === $jabatanColIdx => 'jabatan',
                                        $akademisiColIdx >= 0 && $cIdx === $akademisiColIdx && str_contains(mb_strtolower((string) ($row[$cIdx] ?? '')), 'akademisi') => 'akademisi',
                                        $pendMagisterColIdx >= 0 && $cIdx === $pendMagisterColIdx && trim((string) ($row[$cIdx] ?? '')) !== '' => 'ijazah',
                                        $pendDoktorColIdx >= 0 && $cIdx === $pendDoktorColIdx && trim((string) ($row[$cIdx] ?? '')) !== '' => 'ijazah',
                                        $sertifikatPendidikColIdx >= 0 && $cIdx === $sertifikatPendidikColIdx => 'akademisi',
                                        default => null,
                                    };
                                }
                                $lampiranTitle = [
                                    'status' => 'Klik untuk lihat/kelola lampiran SK Dosen',
                                    'jabatan' => 'Klik untuk lihat/kelola lampiran SK Jabatan Fungsional',
                                    'akademisi' => 'Klik untuk lihat/kelola lampiran Sertifikat Pendidik (Serdos)',
                                    'ijazah' => 'Klik untuk lihat daftar Ijazah dari SISTER',
                                ][$lampiranJenis] ?? '';
                            @endphp
                            <td class="border-l border-slate-100">
                                @if($lampiranJenis)
                                <button type="button" wire:click="openSkModal({{ $rIdx }}, '{{ $lampiranJenis }}')"
                                    class="w-full flex items-center justify-between gap-1.5 px-3 py-2 text-sm text-left hover:bg-blue-50 rounded group"
                                    title="{{ $lampiranTitle }}">
                                    <span>{{ $row[$cIdx] ?? '' }}</span>
                                    <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                </button>
                                @else
                                <input type="text"
                                    wire:change="updateCell({{ $rIdx }}, {{ $cIdx }}, $event.target.value)"
                                    value="{{ $row[$cIdx] ?? '' }}"
                                    class="w-full px-3 py-2 text-sm bg-transparent border-0 focus:outline-none focus:bg-white focus:ring-2 focus:ring-blue-200 focus:rounded">
                                @endif
                            </td>
                            @endforeach
                            <td class="text-center">
                                <button type="button" wire:click="removeBaris({{ $rIdx }})" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                        @if(empty($data_baris))
                        <tr><td colspan="{{ count($headers) + 2 }}" class="py-10 text-center text-sm text-slate-400">Belum ada data. Klik <strong>+ Baris</strong> untuk mulai.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('akreditasi.proses.show', $tabel->akreditasi_proses_id) }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan Tabel</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>

    {{-- Modal SK Dosen --}}
    <div x-data x-show="$wire.showSkModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showSkModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <div>
                    <h3 class="font-semibold text-slate-800">{{ match($skJenis) { 'jabatan' => 'Lampiran SK Jabatan Fungsional', 'akademisi' => 'Lampiran Sertifikat Pendidik (Serdos)', 'ijazah' => 'Lampiran Ijazah', default => 'Lampiran SK Dosen' } }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $skNamaDosen }} · NIDN {{ $skNidn }}</p>
                </div>
                <button @click="$wire.showSkModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <div class="px-6 py-5 space-y-4">
                @if($skInfo)
                <div class="flex items-center gap-3 p-3 rounded-lg border {{ $skInfo['sumber'] === 'override' ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50' }}">
                    <svg class="w-8 h-8 shrink-0 {{ $skInfo['sumber'] === 'override' ? 'text-amber-500' : 'text-emerald-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-slate-800 truncate">{{ $skInfo['nama_file'] }}</p>
                        <p class="text-xs text-slate-500">
                            Sumber: <strong>{{ $skInfo['sumber'] === 'override' ? 'Diunggah manual' : 'SISTER (live)' }}</strong> · {{ $skInfo['tanggal'] }}
                        </p>
                    </div>
                    <a href="{{ route('akreditasi.dosen-sk.show', [$skNidn, $skJenis]) }}" target="_blank" class="px-3 py-1.5 text-xs font-medium text-white rounded-lg shrink-0" style="background:#2451a8">Lihat</a>
                </div>
                @if($skInfo['sumber'] === 'override')
                <button type="button" wire:click="removeSkOverride" wire:confirm="Hapus pengganti ini dan kembali memakai dokumen dari SISTER?" class="text-xs text-red-600 hover:underline">Hapus pengganti, kembali ke SISTER</button>
                @endif
                @elseif($skJenis === 'ijazah' && count($skIjazahList) > 0)
                <div class="space-y-2">
                    <p class="text-xs text-slate-500">Ditemukan {{ count($skIjazahList) }} dokumen "Ijazah" di SISTER — pilih sesuai jenjang (Magister/Doktor) dari nama filenya:</p>
                    @foreach($skIjazahList as $doc)
                    <div class="flex items-center gap-3 p-2.5 rounded-lg border border-emerald-200 bg-emerald-50">
                        <svg class="w-6 h-6 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-800 truncate">{{ $doc['nama_file'] }}</p>
                            <p class="text-xs text-slate-500">{{ substr($doc['tanggal_upload'], 0, 10) }}</p>
                        </div>
                        <a href="{{ route('akreditasi.dosen-sk.show', [$skNidn, 'ijazah']) }}?doc_id={{ urlencode($doc['id']) }}&mime={{ urlencode($doc['jenis_file'] ?? '') }}&name={{ urlencode($doc['nama_file'] ?? 'Ijazah') }}"
                           target="_blank" class="px-3 py-1.5 text-xs font-medium text-white rounded-lg shrink-0" style="background:#2451a8">Lihat</a>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="p-3 rounded-lg border border-slate-200 bg-slate-50 text-sm text-slate-500">
                    Tidak ditemukan dokumen di SISTER untuk NIDN ini, dan belum ada pengganti manual.
                </div>
                @endif

                <div class="pt-3 border-t border-slate-100">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        {{ $skInfo ? 'Ganti dengan berkas lain' : ($skJenis === 'ijazah' ? 'Atau unggah satu berkas pengganti (menimpa semua di atas)' : 'Unggah berkas manual') }}
                    </label>
                    <input type="file" wire:model="skUploadFile" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm border border-slate-300 rounded-lg px-3 py-2">
                    @error('skUploadFile') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="skUploadFile" class="text-xs text-slate-400 mt-1">Mengunggah berkas…</div>
                    @if($skUploadFile)
                    <button type="button" wire:click="uploadSkOverride" wire:loading.attr="disabled" wire:target="uploadSkOverride" class="mt-2 px-4 py-2 text-sm font-medium text-white rounded-lg" style="background:#2B8759">
                        <span wire:loading.remove wire:target="uploadSkOverride">Simpan sebagai pengganti</span>
                        <span wire:loading wire:target="uploadSkOverride">Menyimpan…</span>
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
