<div>
    @section('title', $rtm->nama)
    @section('breadcrumb')
        <span class="text-slate-400">Pengendalian</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('pengendalian.rtm.index') }}" class="text-slate-400 hover:text-slate-600">RTM</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($rtm->nama, 40) }}</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <div class="mb-4">
        <a href="{{ route('pengendalian.rtm.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    @php $col = $rtm->statusColor(); @endphp
    {{-- Hero --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/15 text-blue-100 border border-white/20">{{ $rtm->statusLabel() }}</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs bg-white/10 text-blue-100 border border-white/20">{{ $rtm->levelLabel() }}</span>
                    @if($rtm->tahunAkademik)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs bg-white/10 text-blue-100 border border-white/20">{{ $rtm->tahunAkademik->nama }}</span>
                    @endif
                </div>
                <h2 class="text-xl font-bold leading-tight text-white">{{ $rtm->nama }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        {{ $rtm->rentangTanggalLabel() }}
                        @if($rtm->isMultiHari())
                        <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-white/15 border border-white/20">{{ $rtm->jumlahHariRapat() }} hari</span>
                        @endif
                        @if($jamSeragam = $rtm->jamSeragamLabel())
                        · {{ $jamSeragam }}
                        @elseif($rtm->isMultiHari())
                        · <span class="italic">jam beda tiap hari, lihat rincian di bawah</span>
                        @endif
                    </span>
                    @if($rtm->tempat)
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                        {{ $rtm->tempat }}
                    </span>
                    @endif
                    @if($rtm->pemimpinRapat)
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Pemimpin: {{ $rtm->pemimpinRapat->nama_lengkap }}
                    </span>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                <a href="{{ route('pengendalian.rtm.form.notulen', $rtm) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-3 py-2 rounded-lg text-sm font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5" title="TAZ.RTM/FM.01 Notulen RTM">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Notulen
                </a>
                <a href="{{ route('pengendalian.rtm.form.monitoring-rtl', $rtm) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-3 py-2 rounded-lg text-sm font-semibold" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="TAZ.RTM/FM.02 Monitoring RTL RTM">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2a4 4 0 014-4h4m0 0l-3-3m3 3l-3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0z"/></svg>
                    Monitoring RTL
                </a>
                @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
                <a href="{{ route('pengendalian.rtm.edit', $rtm) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#f07820">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Edit RTM
                </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
        <div class="bg-white rounded-xl border border-slate-200 p-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 rounded-t-xl" style="background:#2451a8"></div>
            <p class="text-xs font-medium text-slate-500 mb-1">Peserta Hadir</p>
            <p class="text-2xl font-bold" style="color:#0E1F33">{{ $stats['peserta_hadir'] }}/{{ $stats['peserta_total'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 rounded-t-xl" style="background:#f07820"></div>
            <p class="text-xs font-medium text-slate-500 mb-1">Total Keputusan</p>
            <p class="text-2xl font-bold" style="color:#0E1F33">{{ $stats['keputusan_total'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 rounded-t-xl" style="background:#16a34a"></div>
            <p class="text-xs font-medium text-slate-500 mb-1">Closed</p>
            <p class="text-2xl font-bold" style="color:#0E1F33">{{ $stats['keputusan_closed'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 rounded-t-xl" style="background:#dc2626"></div>
            <p class="text-xs font-medium text-slate-500 mb-1">Overdue</p>
            <p class="text-2xl font-bold" style="color:#0E1F33">{{ $stats['keputusan_overdue'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 rounded-t-xl" style="background:#94a3b8"></div>
            <p class="text-xs font-medium text-slate-500 mb-1">Total Agenda</p>
            <p class="text-2xl font-bold" style="color:#0E1F33">{{ count($rtm->agenda ?? []) }}</p>
        </div>
    </div>

    {{-- Pill tabs --}}
    @php
    $tabs = [
        'overview'  => ['label' => 'Overview', 'count' => null],
        'kinerja'   => ['label' => 'Tinjauan Kinerja', 'count' => null],
        'peserta'   => ['label' => 'Peserta', 'count' => $stats['peserta_total']],
        'bahan'     => ['label' => 'Bahan Rapat', 'count' => $stats['bahan_total']],
        'notulen'   => ['label' => 'Notulen', 'count' => null],
        'keputusan' => ['label' => 'Keputusan & RTL', 'count' => $stats['keputusan_total']],
    ];
    @endphp
    <div class="bg-slate-100 rounded-xl p-1 flex gap-1 mb-5 overflow-x-auto sm:w-auto sm:inline-flex">
        @foreach($tabs as $key => $t)
        <button wire:click="setTab('{{ $key }}')"
            class="flex-none px-4 py-2 text-sm font-medium rounded-lg transition-all whitespace-nowrap"
            style="{{ $activeTab === $key ? 'background:#2451a8;color:#fff;box-shadow:0 1px 3px rgba(36,81,168,0.3)' : 'color:#64748b;background:transparent' }}">
            {{ $t['label'] }}
            @if($t['count'] !== null)
            <span class="ml-1 text-xs px-1.5 py-0.5 rounded-full" style="{{ $activeTab === $key ? 'background:rgba(255,255,255,0.25);color:#fff' : 'background:#e2e8f0;color:#64748b' }}">{{ $t['count'] }}</span>
            @endif
        </button>
        @endforeach
    </div>

    {{-- Tab: Overview (Agenda + deskripsi) --}}
    @if($activeTab === 'overview')
    {{-- Surat/Nota Dinas undangan RTM (dilampirkan ke email undangan peserta) — tampilan saja;
         unggah/hapus dilakukan di halaman Edit RTM. --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-5" style="border-left:4px solid #16a34a">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2" style="background:#f0fdf4">
            <h3 class="text-sm font-bold" style="color:#15803d">Surat / Nota Dinas</h3>
            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
            <a href="{{ route('pengendalian.rtm.edit', $rtm) }}" class="text-xs font-medium" style="color:#15803d">Kelola di Edit RTM →</a>
            @endif
        </div>
        <div class="px-5 py-4">
            <div class="divide-y divide-slate-100">
                @forelse($rtm->notaDinas as $doc)
                <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                    <a href="{{ $doc->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 flex-1 text-sm text-blue-700 hover:underline">
                        <svg class="w-4 h-4 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="truncate">{{ $doc->namaFileTampil() }}</span>
                    </a>
                    <span class="text-xs text-slate-400 flex-shrink-0">{{ $doc->fileSizeFormatted() }}</span>
                </div>
                @empty
                <p class="text-sm text-slate-400 italic py-1">Belum ada surat/nota dinas yang diunggah.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Dokumentasi Kegiatan — foto/berkas dokumentasi, diunggah penyelenggara RTM --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-5" style="border-left:4px solid #0891b2">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2" style="background:#ecfeff">
            <div>
                <h3 class="text-sm font-bold" style="color:#0e7490">Dokumentasi Kegiatan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Foto/berkas dokumentasi pelaksanaan RTM — terlihat semua peserta.</p>
            </div>
            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id) && !$showUploadDokumentasi)
            <button type="button" wire:click="openUploadDokumentasi" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white flex-shrink-0" style="background:#0891b2">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Unggah Dokumentasi
            </button>
            @endif
        </div>
        <div class="px-5 py-4">
            @if($showUploadDokumentasi)
            <div class="mb-3 p-3 rounded-lg border border-dashed border-slate-300 bg-slate-50">
                @if(count($dokumentasiFiles) > 0)
                <div class="mb-2 space-y-1">
                    @foreach($dokumentasiFiles as $idx => $f)
                    <div class="flex items-center justify-between gap-2 text-xs bg-white rounded px-2 py-1 border border-slate-200">
                        <span class="truncate flex-1">{{ $f->getClientOriginalName() }}</span>
                        <button type="button" wire:click="removeDokumentasiFile({{ $idx }})" class="text-slate-400 hover:text-red-600 flex-shrink-0" title="Buang">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    @endforeach
                </div>
                @endif
                <div x-data class="flex items-center gap-2 flex-wrap">
                    <input type="file" x-ref="fileDokumentasi" wire:model="dokumentasiFiles" multiple class="hidden">
                    <button type="button" @click="$refs.fileDokumentasi.click()" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-cyan-300 text-cyan-700 bg-white hover:bg-cyan-50">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Tambah File
                    </button>
                    <button wire:click="saveDokumentasi" wire:loading.attr="disabled" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#0891b2">Simpan</button>
                    <button type="button" wire:click="$set('showUploadDokumentasi', false)" class="text-xs text-slate-400 hover:text-slate-600">Batal</button>
                </div>
                <div wire:loading wire:target="dokumentasiFiles,saveDokumentasi" class="mt-1.5 text-xs text-slate-400">Mengunggah…</div>
                @error('dokumentasiFiles') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                @error('dokumentasiFiles.*') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>
            @endif

            <div class="divide-y divide-slate-100">
                @forelse($rtm->dokumentasiRtm as $dk)
                <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0" wire:key="dokumentasi-{{ $dk->id }}">
                    <a href="{{ $dk->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 flex-1 text-sm text-blue-700 hover:underline">
                        <svg class="w-4 h-4 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="truncate">{{ $dk->namaFileTampil() }}</span>
                    </a>
                    <span class="text-xs text-slate-400 flex-shrink-0">{{ $dk->fileSizeFormatted() }}</span>
                    @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
                    <button wire:click="deleteDokumentasi({{ $dk->id }})" wire:confirm="Hapus dokumentasi ini?" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @endif
                </div>
                @empty
                <p class="text-sm text-slate-400 italic py-1">Belum ada dokumentasi yang diunggah.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                <h3 class="text-sm font-bold" style="color:#f07820">Agenda Rapat</h3>
            </div>
            <div class="px-5 py-4">
                @if(empty($rtm->agenda))
                <p class="text-sm text-slate-400 italic">Belum ada agenda. Edit RTM untuk menambahkan.</p>
                @elseif($rtm->isMultiHari())
                    @foreach($rtm->agendaPerHari()->sortKeys() as $tgl => $items)
                    <div class="mb-4 last:mb-0">
                        <p class="text-xs font-bold uppercase tracking-wide mb-2" style="color:#f07820">
                            {{ \Illuminate\Support\Carbon::parse($tgl)->translatedFormat('l, d F Y') }}
                            @if($jamHari = $rtm->jamLabelUntukTanggal($tgl))
                            <span class="font-normal normal-case text-slate-400">· {{ $jamHari }}</span>
                            @endif
                        </p>
                        @foreach($items as $a)
                        <div class="flex items-start gap-3 mb-3 last:mb-0">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background:#f07820">{{ $a['nomor'] }}</div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-slate-800">{{ $a['topik'] ?? '' }}</p>
                                <div class="flex items-center gap-3 text-xs text-slate-500 mt-0.5">
                                    @if(!empty($a['presenter'])) <span>Presenter: {{ $a['presenter'] }}</span> @endif
                                    @if(!empty($a['durasi_menit'])) <span>{{ $a['durasi_menit'] }} menit</span> @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endforeach
                @else
                    @foreach($rtm->agenda as $idx => $a)
                    <div class="flex items-start gap-3 mb-3 last:mb-0">
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background:#f07820">{{ $a['nomor'] ?? ($idx + 1) }}</div>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-slate-800">{{ $a['topik'] ?? '' }}</p>
                            <div class="flex items-center gap-3 text-xs text-slate-500 mt-0.5">
                                @if(!empty($a['presenter'])) <span>Presenter: {{ $a['presenter'] }}</span> @endif
                                @if(!empty($a['durasi_menit'])) <span>{{ $a['durasi_menit'] }} menit</span> @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                @endif
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                <h3 class="text-sm font-bold" style="color:#2451a8">Deskripsi & Input Review</h3>
            </div>
            <div class="px-5 py-4 space-y-3">
                @if($rtm->deskripsi)
                <div>
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1">Deskripsi</p>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $rtm->deskripsi }}</p>
                </div>
                @endif
                <div>
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-2">Input Review SPMI</p>
                    <ul class="space-y-1 text-xs text-slate-600">
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            Hasil AMI periode sebelumnya
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                            Hasil monitoring & evaluasi
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                            Pencapaian sasaran mutu
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                            Status RTL temuan audit
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                            Survei kepuasan stakeholder
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tab: Tinjauan Kinerja (IKU Renstra + status Renop) --}}
    @if($activeTab === 'kinerja')
    <div class="space-y-6">
        <div class="p-3 rounded-lg text-xs flex items-start gap-2" style="background:#EEF4FB;color:#1A4F8A;border:1px solid #D6E4F5">
            <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Ringkasan capaian strategis untuk tahun akademik <strong>{{ $rtm->tahunAkademik?->nama }}</strong> — bahan tinjauan manajemen selain temuan AMI. Dihitung otomatis, bukan disimpan permanen.</span>
        </div>

        {{-- IKU Renstra --}}
        <div>
            <h3 class="font-semibold text-slate-800 mb-3">Capaian IKU Renstra</h3>
            @if($ikuRingkasan->isEmpty())
            <div class="text-center py-8 rounded-xl border border-dashed border-slate-300 bg-white">
                <p class="text-sm text-slate-400">Belum ada IKU terdaftar di Renstra manapun.</p>
            </div>
            @else
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wide" style="background:#f8fafc">
                            <th class="px-4 py-2.5">IKU</th>
                            <th class="px-4 py-2.5">Renstra</th>
                            <th class="px-4 py-2.5 text-right">Target</th>
                            <th class="px-4 py-2.5 text-right">Realisasi</th>
                            <th class="px-4 py-2.5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($ikuRingkasan as $ik)
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-800">{{ $ik['nama'] }}</td>
                            <td class="px-4 py-2.5 text-slate-500 text-xs">{{ $ik['renstra'] }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $ik['target'] !== null ? rtrim(rtrim(number_format((float)$ik['target'],2,'.',''),'0'),'.').' '.$ik['satuan'] : '—' }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $ik['realisasi'] !== null ? rtrim(rtrim(number_format((float)$ik['realisasi'],2,'.',''),'0'),'.').' '.$ik['satuan'] : '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                @if($ik['pct'] === null)
                                <span class="text-xs text-slate-400">belum ada data</span>
                                @elseif($ik['tercapai'])
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold" style="background:#ecfdf5;color:#047857;">Tercapai ({{ $ik['pct'] }}%)</span>
                                @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold" style="background:#fef2f2;color:#b91c1c;">Belum ({{ $ik['pct'] }}%)</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        {{-- Status Renop --}}
        <div>
            <h3 class="font-semibold text-slate-800 mb-3">Status Renop &amp; Program Kerja</h3>
            @if($renopRingkasan->isEmpty())
            <div class="text-center py-8 rounded-xl border border-dashed border-slate-300 bg-white">
                <p class="text-sm text-slate-400">Belum ada Renop untuk tahun akademik ini.</p>
            </div>
            @else
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wide" style="background:#f8fafc">
                            <th class="px-4 py-2.5">Unit</th>
                            <th class="px-4 py-2.5">Renop</th>
                            <th class="px-4 py-2.5 text-center">Butir Terisi</th>
                            <th class="px-4 py-2.5 text-center">Kegiatan Selesai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($renopRingkasan as $rn)
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-800">{{ $rn['unit'] }}</td>
                            <td class="px-4 py-2.5 text-slate-500 text-xs">{{ $rn['nama'] }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums">{{ $rn['butir_terisi'] }}/{{ $rn['total_butir'] }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums">
                                @if($rn['keg_total'] > 0)
                                    {{ $rn['keg_selesai'] }}/{{ $rn['keg_total'] }}
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Tab: Peserta --}}
    @if($activeTab === 'peserta')
    <div>
        <div class="flex items-center justify-between mb-3 gap-2 flex-wrap">
            <p class="text-sm text-slate-500">Daftar hadir peserta RTM. Ceklis manajemen dari struktur, atau tambah peserta di luar struktur.</p>
            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
            <div class="flex items-center gap-2">
                <button wire:click="openManajemenModal" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-medium border border-blue-200 text-blue-700 bg-blue-50 hover:bg-blue-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    Ceklis dari Manajemen
                </button>
                <button wire:click="openPesertaCreate" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Peserta
                </button>
            </div>
            @endif
        </div>

        {{-- Absen Hard Copy — alternatif ceklis digital: scan/foto lembar tanda tangan manual --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-4" style="border-left:4px solid #b45309">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2" style="background:#fffbeb">
                <div>
                    <h3 class="text-sm font-bold" style="color:#92400e">Absen Hard Copy</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Kalau kehadiran dicatat pakai kertas — unggah scan/foto lembar tanda tangannya di sini.</p>
                </div>
                @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id) && !$showUploadAbsen)
                <button type="button" wire:click="openUploadAbsen" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white flex-shrink-0" style="background:#b45309">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Unggah Absen
                </button>
                @endif
            </div>
            <div class="px-5 py-4">
                @if($showUploadAbsen)
                <div class="mb-3 p-3 rounded-lg border border-dashed border-slate-300 bg-slate-50">
                    @if(count($absenFiles) > 0)
                    <div class="mb-2 space-y-1">
                        @foreach($absenFiles as $idx => $f)
                        <div class="flex items-center justify-between gap-2 text-xs bg-white rounded px-2 py-1 border border-slate-200">
                            <span class="truncate flex-1">{{ $f->getClientOriginalName() }}</span>
                            <button type="button" wire:click="removeAbsenFile({{ $idx }})" class="text-slate-400 hover:text-red-600 flex-shrink-0" title="Buang">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @endforeach
                    </div>
                    @endif
                    <div x-data class="flex items-center gap-2 flex-wrap">
                        <input type="file" x-ref="fileAbsen" wire:model="absenFiles" multiple class="hidden">
                        <button type="button" @click="$refs.fileAbsen.click()" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-amber-300 text-amber-700 bg-white hover:bg-amber-50">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah File
                        </button>
                        <button wire:click="saveAbsen" wire:loading.attr="disabled" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#b45309">Simpan</button>
                        <button type="button" wire:click="$set('showUploadAbsen', false)" class="text-xs text-slate-400 hover:text-slate-600">Batal</button>
                    </div>
                    <div wire:loading wire:target="absenFiles,saveAbsen" class="mt-1.5 text-xs text-slate-400">Mengunggah…</div>
                    @error('absenFiles') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                    @error('absenFiles.*') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @endif

                <div class="divide-y divide-slate-100">
                    @forelse($rtm->absenRtm as $ab)
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0" wire:key="absen-{{ $ab->id }}">
                        <a href="{{ $ab->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 flex-1 text-sm text-blue-700 hover:underline">
                            <svg class="w-4 h-4 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="truncate">{{ $ab->namaFileTampil() }}</span>
                        </a>
                        <span class="text-xs text-slate-400 flex-shrink-0">{{ $ab->fileSizeFormatted() }}</span>
                        @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
                        <button wire:click="deleteAbsen({{ $ab->id }})" wire:confirm="Hapus absen ini?" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                    @empty
                    <p class="text-sm text-slate-400 italic py-1">Belum ada absen hard copy yang diunggah.</p>
                    @endforelse
                </div>
            </div>
        </div>

        @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id) && count($pesertaBerAkunIds) > 0)
        @php $allPesertaSelected = count($pesertaBerAkunIds) > 0 && empty(array_diff($pesertaBerAkunIds, $selectedPesertaNotif)); @endphp
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2 px-1">
            <label class="inline-flex items-center gap-2 text-xs text-slate-500 cursor-pointer select-none">
                @if($allPesertaSelected)
                <input type="checkbox" checked wire:click="$set('selectedPesertaNotif', [])" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                @else
                <input type="checkbox" wire:click="$set('selectedPesertaNotif', @js($pesertaBerAkunIds))" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                @endif
                Pilih semua yang terhubung akun ({{ count($pesertaBerAkunIds) }})
            </label>
            @if(count($selectedPesertaNotif) > 0)
            <button wire:click="kirimUlangNotifikasi" wire:loading.attr="disabled" wire:target="kirimUlangNotifikasi"
                wire:confirm="Kirim ulang notifikasi undangan (in-app + email) ke {{ count($selectedPesertaNotif) }} peserta terpilih?"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-white text-xs font-semibold disabled:opacity-60" style="background:#2451a8">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <span wire:loading.remove wire:target="kirimUlangNotifikasi">Kirim Notifikasi Ulang ({{ count($selectedPesertaNotif) }})</span>
                <span wire:loading wire:target="kirimUlangNotifikasi">Mengirim…</span>
            </button>
            @endif
        </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left" style="background:#dbeafe">
                            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id) && count($pesertaBerAkunIds) > 0)
                            <th class="px-3 py-2.5 w-9"></th>
                            @endif
                            <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600 w-10">No</th>
                            <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600">Peserta</th>
                            <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600">Unit Kerja</th>
                            <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600 w-48">Bahan Rapat</th>
                            <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600 w-32">Kehadiran</th>
                            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))<th class="px-3 py-2.5 w-20 text-right">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rtm->pesertas as $i => $p)
                        @php
                            $kc = match($p->status_kehadiran) {
                                'hadir'       => ['#16a34a', '#dcfce7'],
                                'tidak_hadir' => ['#dc2626', '#fee2e2'],
                                'izin'        => ['#f07820', '#fff4ec'],
                                default       => ['#94a3b8', '#f1f5f9'],
                            };
                            $initial = mb_strtoupper(mb_substr(trim($p->nama), 0, 1) ?: '?');
                        @endphp
                        <tr class="hover:bg-slate-50/60" wire:key="peserta-{{ $p->id }}">
                            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id) && count($pesertaBerAkunIds) > 0)
                            <td class="px-3 py-3 align-top">
                                @if($p->user_id)
                                <input type="checkbox" value="{{ $p->id }}" wire:model.live="selectedPesertaNotif" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                @endif
                            </td>
                            @endif
                            <td class="px-3 py-3 align-top text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-3 py-3 align-top">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background:{{ $p->user_id ? '#2451a8' : '#94a3b8' }}">{{ $initial }}</div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-medium text-slate-800">{{ $p->nama }}</span>
                                            @if($p->user_id)
                                            <svg class="w-3.5 h-3.5 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" title="Terhubung ke akun user — bisa menerima notifikasi"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 010 5.656l-3 3a4 4 0 01-5.656-5.656l1.5-1.5M10.172 13.828a4 4 0 010-5.656l3-3a4 4 0 015.656 5.656l-1.5 1.5"/></svg>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-400">{{ $p->jabatan ?: '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 align-top text-slate-600">{{ $p->unitKerja?->nama_unit ?? '—' }}</td>
                            <td class="px-3 py-3 align-top">
                                @php $myBahan = $p->user_id ? ($bahanByUser[$p->user_id] ?? collect()) : collect(); @endphp
                                @if($myBahan->isNotEmpty())
                                <div class="space-y-1">
                                    @foreach($myBahan as $bh)
                                    <a href="{{ $bh->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-1 text-xs text-blue-700 hover:underline min-w-0" wire:key="bahan-{{ $bh->id }}">
                                        <svg class="w-3 h-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                        <span class="truncate max-w-[160px]">{{ $bh->namaFileTampil() }}</span>
                                    </a>
                                    @endforeach
                                </div>
                                @else
                                <span class="text-xs text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 align-top">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $kc[1] }};color:{{ $kc[0] }}">{{ $p->statusLabel() }}</span>
                            </td>
                            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
                            <td class="px-3 py-3 align-top">
                                <div class="flex items-center justify-end gap-1">
                                    <button wire:click="openPesertaEdit({{ $p->id }})" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button wire:click="confirmDeletePeserta({{ $p->id }})" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50" title="Hapus">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-3 py-8 text-center text-sm text-slate-400">Belum ada peserta.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- Tab: Bahan Rapat --}}
    @if($activeTab === 'bahan')
    <div class="space-y-5">
        {{-- Template/bahan dari penyelenggara — terlihat semua orang, unggah khusus pengelola --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #7c3aed">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2" style="background:#f5f3ff">
                <div>
                    <h3 class="text-sm font-bold" style="color:#6d28d9">Template / Bahan dari Penyelenggara</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Disediakan pengelola RTM — terlihat semua peserta.</p>
                </div>
                @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id) && !$showUploadTemplate)
                <button type="button" wire:click="openUploadTemplate" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white flex-shrink-0" style="background:#7c3aed">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Unggah Template
                </button>
                @endif
            </div>
            <div class="px-5 py-4">
                @if($showUploadTemplate)
                <div class="mb-3 p-3 rounded-lg border border-dashed border-slate-300 bg-slate-50">
                    @if(count($bahanTemplateFiles) > 0)
                    <div class="mb-2 space-y-1">
                        @foreach($bahanTemplateFiles as $idx => $f)
                        <div class="flex items-center justify-between gap-2 text-xs bg-white rounded px-2 py-1 border border-slate-200">
                            <span class="truncate flex-1">{{ $f->getClientOriginalName() }}</span>
                            <button type="button" wire:click="removeBahanTemplateFile({{ $idx }})" class="text-slate-400 hover:text-red-600 flex-shrink-0" title="Buang">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @endforeach
                    </div>
                    @endif
                    <div x-data class="flex items-center gap-2 flex-wrap">
                        <input type="file" x-ref="fileTemplate" wire:model="bahanTemplateFiles" multiple class="hidden">
                        <button type="button" @click="$refs.fileTemplate.click()" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-purple-300 text-purple-700 bg-white hover:bg-purple-50">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah File
                        </button>
                        <button wire:click="saveBahanTemplate" wire:loading.attr="disabled" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#7c3aed">Simpan</button>
                        <button type="button" wire:click="$set('showUploadTemplate', false)" class="text-xs text-slate-400 hover:text-slate-600">Batal</button>
                    </div>
                    <div wire:loading wire:target="bahanTemplateFiles,saveBahanTemplate" class="mt-1.5 text-xs text-slate-400">Mengunggah…</div>
                    @error('bahanTemplateFiles') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                    @error('bahanTemplateFiles.*') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @endif

                <div class="divide-y divide-slate-100">
                    @forelse($rtm->bahanTemplate as $bh)
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0" wire:key="template-{{ $bh->id }}">
                        <a href="{{ $bh->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 flex-1 text-sm text-blue-700 hover:underline">
                            <svg class="w-4 h-4 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="truncate">{{ $bh->namaFileTampil() }}</span>
                        </a>
                        <span class="text-xs text-slate-400 flex-shrink-0">{{ $bh->fileSizeFormatted() }}</span>
                        @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
                        <button wire:click="deleteBahanTemplate({{ $bh->id }})" wire:confirm="Hapus template ini?" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                        @endif
                    </div>
                    @empty
                    <p class="text-sm text-slate-400 italic py-1">Belum ada template dari penyelenggara.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Bahan rapat saya sendiri --}}
        @if($isPeserta)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #16a34a">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2" style="background:#f0fdf4">
                <h3 class="text-sm font-bold" style="color:#15803d">Bahan Rapat Saya</h3>
                @if(!$showUploadBahanSaya)
                <button type="button" wire:click="openUploadBahanSaya" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#16a34a">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Unggah Bahan
                </button>
                @endif
            </div>
            <div class="px-5 py-4">
                @if($showUploadBahanSaya)
                <div class="mb-3 p-3 rounded-lg border border-dashed border-slate-300 bg-slate-50">
                    @if(count($bahanPesertaFiles) > 0)
                    <div class="mb-2 space-y-1">
                        @foreach($bahanPesertaFiles as $idx => $f)
                        <div class="flex items-center justify-between gap-2 text-xs bg-white rounded px-2 py-1 border border-slate-200">
                            <span class="truncate flex-1">{{ $f->getClientOriginalName() }}</span>
                            <button type="button" wire:click="removeBahanPesertaFile({{ $idx }})" class="text-slate-400 hover:text-red-600 flex-shrink-0" title="Buang">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @endforeach
                    </div>
                    @endif
                    <div x-data class="flex items-center gap-2 flex-wrap">
                        <input type="file" x-ref="fileSaya" wire:model="bahanPesertaFiles" multiple class="hidden">
                        <button type="button" @click="$refs.fileSaya.click()" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-green-300 text-green-700 bg-white hover:bg-green-50">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah File
                        </button>
                        <button wire:click="saveBahanSaya" wire:loading.attr="disabled" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#16a34a">Simpan</button>
                        <button type="button" wire:click="$set('showUploadBahanSaya', false)" class="text-xs text-slate-400 hover:text-slate-600">Batal</button>
                    </div>
                    <div wire:loading wire:target="bahanPesertaFiles,saveBahanSaya" class="mt-1.5 text-xs text-slate-400">Mengunggah…</div>
                    @error('bahanPesertaFiles') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                    @error('bahanPesertaFiles.*') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                @endif

                @php $bahanSaya = $bahanByUser[auth()->id()] ?? collect(); @endphp
                <div class="divide-y divide-slate-100">
                    @forelse($bahanSaya as $bh)
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0" wire:key="bahansaya-{{ $bh->id }}">
                        <a href="{{ $bh->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 flex-1 text-sm text-blue-700 hover:underline">
                            <svg class="w-4 h-4 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            <span class="truncate">{{ $bh->namaFileTampil() }}</span>
                        </a>
                        <span class="text-xs text-slate-400 flex-shrink-0">{{ $bh->fileSizeFormatted() }}</span>
                        <button wire:click="deleteBahanPeserta({{ $bh->id }})" wire:confirm="Hapus berkas ini?" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                    @empty
                    <p class="text-sm text-slate-400 italic py-1">Anda belum mengunggah bahan rapat.</p>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

        {{-- Bahan dari unit di bawah saya (hierarki organisasi, otomatis — tanpa perlu di-share manual) --}}
        @if($bahanBawahan->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                <h3 class="text-sm font-bold" style="color:#c2410c">Bahan dari Unit di Bawah Saya</h3>
                <p class="text-xs text-slate-500 mt-0.5">Otomatis terlihat mengikuti struktur organisasi (tanpa perlu dibagikan manual).</p>
            </div>
            <div class="px-5 py-4">
                <div class="divide-y divide-slate-100">
                    @foreach($bahanBawahan as $bh)
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0" wire:key="bawahan-{{ $bh->id }}">
                        <a href="{{ $bh->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 flex-1 text-sm text-blue-700 hover:underline">
                            <svg class="w-4 h-4 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            <span class="truncate">{{ $bh->namaFileTampil() }}</span>
                        </a>
                        <span class="text-xs text-slate-500 flex-shrink-0 w-44 truncate text-right">{{ $bh->creator?->nama_lengkap ?? '—' }} · {{ $bh->unitKerja?->nama_unit ?? '—' }}</span>
                        <span class="text-xs text-slate-400 flex-shrink-0">{{ $bh->fileSizeFormatted() }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- Semua bahan peserta (oversight penuh pengelola RTM) --}}
        @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                <h3 class="text-sm font-bold" style="color:#2451a8">Semua Bahan Rapat Peserta</h3>
                <p class="text-xs text-slate-500 mt-0.5">Terlihat oleh pengelola RTM — mencakup unggahan seluruh peserta.</p>
            </div>
            <div class="px-5 py-4">
                @if($rtm->bahanPeserta->isEmpty())
                <p class="text-sm text-slate-400 italic py-1">Belum ada bahan rapat yang diunggah peserta.</p>
                @else
                <div class="divide-y divide-slate-100">
                    @foreach($rtm->bahanPeserta as $bh)
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0" wire:key="bahansemua-{{ $bh->id }}">
                        <a href="{{ $bh->fileUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 flex-1 text-sm text-blue-700 hover:underline">
                            <svg class="w-4 h-4 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            <span class="truncate">{{ $bh->namaFileTampil() }}</span>
                        </a>
                        <span class="text-xs text-slate-500 flex-shrink-0 w-36 truncate text-right">{{ $bh->creator?->nama_lengkap ?? '—' }}</span>
                        <span class="text-xs text-slate-400 flex-shrink-0">{{ $bh->fileSizeFormatted() }}</span>
                        <button wire:click="deleteBahanPeserta({{ $bh->id }})" wire:confirm="Hapus berkas ini?" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
        @endif

        @if(!$isPeserta && !auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
        <p class="text-sm text-slate-400 italic">Anda tidak terdaftar sebagai peserta di RTM ini.</p>
        @endif
    </div>
    @endif

    {{-- Tab: Notulen (Quill, inline) --}}
    @if($activeTab === 'notulen')
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
            <h3 class="text-sm font-bold" style="color:#2451a8">Notulen Rapat</h3>
            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
            <button @click="$wire.saveNotulen(window._quillInstances?.notulen?.root.innerHTML ?? '')"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#2451a8" wire:loading.attr="disabled" wire:target="saveNotulen">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span wire:loading.remove wire:target="saveNotulen">Simpan Notulen</span>
                <span wire:loading wire:target="saveNotulen">Menyimpan...</span>
            </button>
            @endif
        </div>
        <div class="px-5 py-4">
            <div x-data="quillField('notulen', 'Catat jalannya rapat...', '400px')" class="quill-wrapper" wire:ignore>
                <div x-ref="editor"></div>
            </div>
        </div>
    </div>

    {{-- Tabel Keputusan & RTL — format sesuai formulir resmi TAZ.RTM/FM.01 --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mt-5" style="border-left:4px solid #2451a8">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2" style="background:#f8fafc">
            <h3 class="text-sm font-bold" style="color:#2451a8">Keputusan &amp; Rencana Tindak Lanjut</h3>
            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
            <button wire:click="openKeputusanCreate" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-white text-xs font-semibold" style="background:#f07820">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Baris
            </button>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left" style="background:#dbeafe">
                        <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600 w-12">No</th>
                        <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600">Subject</th>
                        <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600">Decision</th>
                        <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600 w-40">PIC</th>
                        <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600 w-32">Deadline</th>
                        <th class="px-3 py-2.5 font-semibold text-xs uppercase tracking-wide text-slate-600 w-32">Status</th>
                        @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))<th class="px-3 py-2.5 w-20"></th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rtm->keputusans->sortBy('nomor') as $i => $k)
                    @php $kc = $k->statusColor(); $overdue = $k->isOverdue(); @endphp
                    <tr class="hover:bg-slate-50/60" wire:key="not-kep-{{ $k->id }}">
                        <td class="px-3 py-2.5 align-top text-slate-500">{{ $k->nomor ?: $i + 1 }}</td>
                        <td class="px-3 py-2.5 align-top text-slate-800">{{ $k->topik }}</td>
                        <td class="px-3 py-2.5 align-top text-slate-700">{{ $k->keputusan }}</td>
                        <td class="px-3 py-2.5 align-top text-slate-600">{{ $k->picUser?->nama_lengkap ?? $k->picUnit?->nama_unit ?? '—' }}</td>
                        <td class="px-3 py-2.5 align-top {{ $overdue ? 'text-red-600 font-medium' : 'text-slate-600' }}">
                            {{ $k->target_selesai?->format('d M Y') ?? '—' }}
                        </td>
                        <td class="px-3 py-2.5 align-top">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $kc[1] }};color:{{ $kc[2] }}">{{ $k->statusLabel() }}</span>
                        </td>
                        @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
                        <td class="px-3 py-2.5 align-top">
                            <div class="flex items-center gap-1">
                                <button wire:click="openKeputusanEdit({{ $k->id }})" class="p-1 rounded text-slate-400 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button wire:click="confirmDeleteKeputusan({{ $k->id }})" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-3 py-8 text-center text-sm text-slate-400">Belum ada baris keputusan. Klik "Tambah Baris" untuk menambahkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Tab: Keputusan --}}
    @if($activeTab === 'keputusan')
    <div>
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm text-slate-500">Keputusan strategis + PIC + target + tindak lanjut.</p>
            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
            <button wire:click="openKeputusanCreate" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Keputusan
            </button>
            @endif
        </div>
        <div class="space-y-3">
            @forelse($rtm->keputusans as $k)
            @php $kc = $k->statusColor(); $overdue = $k->isOverdue(); @endphp
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $overdue ? '#dc2626' : $kc[0] }}">
                <div class="px-5 py-4">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <div class="flex items-start gap-3 flex-1 min-w-0">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background:#2451a8">#{{ $k->nomor }}</div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <p class="font-semibold text-sm text-slate-800">{{ $k->topik }}</p>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $kc[1] }};color:{{ $kc[2] }}">{{ $k->statusLabel() }}</span>
                                </div>
                                <p class="text-sm text-slate-700 mb-2">{{ $k->keputusan }}</p>
                                @if($k->latar_belakang)
                                <p class="text-xs text-slate-500 italic mb-1">Latar belakang: {{ $k->latar_belakang }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                    @if($k->picUser)
                                    <span class="inline-flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg> PIC: {{ $k->picUser->nama_lengkap }}</span>
                                    @endif
                                    @if($k->picUnit) <span>{{ $k->picUnit->nama_unit }}</span> @endif
                                    @if($k->target_selesai)
                                    <span class="inline-flex items-center gap-1" style="color:{{ $overdue ? '#dc2626' : '#64748b' }}">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/></svg>
                                        Target: {{ $k->target_selesai->format('d M Y') }}@if($overdue) (Overdue) @endif
                                    </span>
                                    @endif
                                    @if($k->tanggal_realisasi)
                                    <span class="inline-flex items-center gap-1" style="color:#16a34a">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Realisasi: {{ $k->tanggal_realisasi->format('d M Y') }}
                                    </span>
                                    @endif
                                </div>
                                @if($k->hasil_realisasi)
                                <div class="mt-2 p-2 rounded bg-green-50 border border-green-100">
                                    <p class="text-[10px] font-bold tracking-widest uppercase text-green-600 mb-0.5">Hasil Realisasi</p>
                                    <p class="text-xs text-green-700">{{ $k->hasil_realisasi }}</p>
                                </div>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            @if(auth()->user()->canManageRtmUnit($rtm->unit_kerja_id))
                            @if($k->status_tindak_lanjut !== 'closed')
                            <button wire:click="markKeputusanClosed({{ $k->id }})" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-semibold" style="background:#dcfce7;color:#15803d">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Closed
                            </button>
                            @endif
                            <button wire:click="openKeputusanEdit({{ $k->id }})" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="confirmDeleteKeputusan({{ $k->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400">Belum ada keputusan.</p>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- ── Peserta Modal (short, keep as modal) ── --}}
    <div x-data x-show="$wire.showPesertaModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showPesertaModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">{{ $editingPesertaId ? 'Edit' : 'Tambah' }} Peserta</h3>
                <button @click="$wire.showPesertaModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="savePeserta" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pilih User Internal (opsional)</label>
                    <select wire:model.live="pesertaUserId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <option value="">-- Auto-isi dari user --</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama <span class="text-red-500">*</span></label>
                    <input wire:model="pesertaNama" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('pesertaNama') border-red-400 @enderror">
                    @error('pesertaNama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Jabatan</label>
                        <input wire:model="pesertaJabatan" type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja</label>
                        <select wire:model="pesertaUnitId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="">-- Pilih --</option>
                            @foreach($unitKerjas as $uk)
                            <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status Kehadiran</label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach(['hadir' => ['#16a34a', 'Hadir'], 'tidak_hadir' => ['#dc2626', 'Tidak Hadir'], 'izin' => ['#f07820', 'Izin']] as $val => $opt)
                        <label class="cursor-pointer">
                            <input type="radio" wire:model="pesertaStatus" value="{{ $val }}" class="sr-only">
                            <div class="px-3 py-2 rounded-lg border-2 text-center text-xs font-semibold transition-all"
                                style="border-color:{{ $pesertaStatus === $val ? $opt[0] : '#e2e8f0' }};background:{{ $pesertaStatus === $val ? $opt[0] : '#fff' }};color:{{ $pesertaStatus === $val ? '#fff' : '#64748b' }}">
                                {{ $opt[1] }}
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showPesertaModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Ceklis Daftar Manajemen ── --}}
    <div x-data x-show="$wire.showManajemenModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showManajemenModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <div>
                    <h3 class="font-semibold text-slate-800">Ceklis Daftar Hadir Manajemen</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Centang pejabat yang hadir. Yang dicentang otomatis masuk sebagai peserta (Hadir).</p>
                </div>
                <button @click="$wire.showManajemenModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="px-6 pt-4">
                <div class="relative">
                    <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input wire:model.live.debounce.300ms="searchPejabat" type="text" placeholder="Cari nama, jabatan, atau unit…"
                        class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-200">
                </div>
            </div>
            <div class="px-6 py-3 overflow-y-auto flex-1">
                <div class="divide-y divide-slate-100 border border-slate-100 rounded-lg">
                    @forelse($manajemen as $p)
                    <label class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-50 cursor-pointer" wire:key="pj-{{ $p['id'] }}">
                        <input type="checkbox" value="{{ $p['id'] }}" wire:model="selectedPejabat"
                            class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-slate-800 truncate">{{ $p['nama'] }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ $p['jabatan'] }}@if($p['unit'] && $p['unit'] !== '—') · {{ $p['unit'] }}@endif</p>
                        </div>
                    </label>
                    @empty
                    <div class="px-3 py-8 text-center text-sm text-slate-400">
                        @if(trim($searchPejabat) !== '')Tidak ada pejabat yang cocok dengan pencarian.@else Belum ada data pejabat/pimpinan pada struktur.@endif
                    </div>
                    @endforelse
                </div>
            </div>
            <div class="flex items-center justify-between gap-3 px-6 py-4 border-t border-slate-200">
                <span class="text-xs text-slate-500">{{ count($selectedPejabat) }} pejabat dicentang</span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="$wire.showManajemenModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button wire:click="saveManajemen" wire:loading.attr="disabled" wire:target="saveManajemen" class="px-5 py-2 text-sm font-medium text-white rounded-lg disabled:opacity-60" style="background-color:#2451a8">
                        <span wire:loading.remove wire:target="saveManajemen">Simpan Daftar Hadir</span>
                        <span wire:loading wire:target="saveManajemen">Menyimpan…</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Keputusan Modal ── --}}
    <div x-data x-show="$wire.showKeputusanModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showKeputusanModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">{{ $editingKeputusanId ? 'Edit' : 'Tambah' }} Keputusan</h3>
                <button @click="$wire.showKeputusanModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveKeputusan" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Topik <span class="text-red-500">*</span></label>
                    <input wire:model="keputusanTopik" type="text" placeholder="cth. Penambahan dosen tetap prodi X"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('keputusanTopik') border-red-400 @enderror">
                    @error('keputusanTopik') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Isi Keputusan <span class="text-red-500">*</span></label>
                    <textarea wire:model="keputusanText" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('keputusanText') border-red-400 @enderror"></textarea>
                    @error('keputusanText') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Latar Belakang</label>
                    <textarea wire:model="keputusanLatar" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">PIC Unit</label>
                        <select wire:model="keputusanPicUnit" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="">-- Pilih --</option>
                            @foreach($unitKerjas as $uk)
                            <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">PIC Personal</label>
                        <select wire:model="keputusanPicUser" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="">-- Pilih --</option>
                            @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Selesai</label>
                        <input wire:model="keputusanTarget" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                        <select wire:model="keputusanStatus" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="open">Open</option>
                            <option value="in_progress">Sedang Berjalan</option>
                            <option value="closed">Closed</option>
                            <option value="overdue">Overdue</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showKeputusanModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Modals --}}
    @foreach([
        ['key' => 'Peserta', 'show' => 'showDeletePesertaModal', 'action' => 'deletePeserta'],
        ['key' => 'Keputusan', 'show' => 'showDeleteKeputusanModal', 'action' => 'deleteKeputusan'],
    ] as $m)
    <div x-data x-show="$wire.{{ $m['show'] }}" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.{{ $m['show'] }} = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus {{ $m['key'] }}?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">Tidak bisa dibatalkan.</p>
            <div class="flex gap-3">
                <button @click="$wire.{{ $m['show'] }} = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="{{ $m['action'] }}" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
    @endforeach
</div>
