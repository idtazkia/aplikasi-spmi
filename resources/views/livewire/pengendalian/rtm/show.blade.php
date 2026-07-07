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
                    @if($rtm->tahunAkademik)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs bg-white/10 text-blue-100 border border-white/20">{{ $rtm->tahunAkademik->nama }}</span>
                    @endif
                </div>
                <h2 class="text-xl font-bold leading-tight text-white">{{ $rtm->nama }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        {{ $rtm->tanggal?->translatedFormat('d F Y') }}
                        @if($rtm->jam_mulai) · {{ substr($rtm->jam_mulai, 0, 5) }}@if($rtm->jam_selesai) – {{ substr($rtm->jam_selesai, 0, 5) }}@endif @endif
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
            <div class="flex items-center gap-2 flex-shrink-0">
                <a href="{{ route('pengendalian.rtm.form.notulen', $rtm) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-3 py-2 rounded-lg text-sm font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5" title="TAZ.RTM/FM.01 Notulen RTM">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Notulen
                </a>
                <a href="{{ route('pengendalian.rtm.form.monitoring-rtl', $rtm) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-3 py-2 rounded-lg text-sm font-semibold" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0" title="TAZ.RTM/FM.02 Monitoring RTL RTM">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2a4 4 0 014-4h4m0 0l-3-3m3 3l-3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0z"/></svg>
                    Monitoring RTL
                </a>
                @can('pengendalian.manage')
                <a href="{{ route('pengendalian.rtm.edit', $rtm) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white" style="background:#f07820">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5"/></svg>
                    Edit RTM
                </a>
                @endcan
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
        'peserta'   => ['label' => 'Peserta', 'count' => $stats['peserta_total']],
        'notulen'   => ['label' => 'Notulen', 'count' => null],
        'keputusan' => ['label' => 'Keputusan & RTL', 'count' => $stats['keputusan_total']],
    ];
    @endphp
    <div class="bg-slate-100 rounded-xl p-1 flex gap-1 mb-5 w-full sm:w-auto sm:inline-flex">
        @foreach($tabs as $key => $t)
        <button wire:click="setTab('{{ $key }}')"
            class="flex-1 sm:flex-none px-4 py-2 text-sm font-medium rounded-lg transition-all whitespace-nowrap"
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
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec">
                <h3 class="text-sm font-bold" style="color:#f07820">Agenda Rapat</h3>
            </div>
            <div class="px-5 py-4">
                @forelse($rtm->agenda ?? [] as $idx => $a)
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
                @empty
                <p class="text-sm text-slate-400 italic">Belum ada agenda. Edit RTM untuk menambahkan.</p>
                @endforelse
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

    {{-- Tab: Peserta --}}
    @if($activeTab === 'peserta')
    <div>
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm text-slate-500">Daftar hadir peserta RTM.</p>
            @can('pengendalian.manage')
            <button wire:click="openPesertaCreate" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Peserta
            </button>
            @endcan
        </div>
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            @forelse($rtm->pesertas as $p)
            @php
                $kc = match($p->status_kehadiran) {
                    'hadir'       => ['#16a34a', '#dcfce7'],
                    'tidak_hadir' => ['#dc2626', '#fee2e2'],
                    'izin'        => ['#f07820', '#fff4ec'],
                    default       => ['#94a3b8', '#f1f5f9'],
                };
            @endphp
            <div class="px-5 py-3 flex items-center gap-4 hover:bg-slate-50 transition-colors border-b border-slate-100 last:border-b-0">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-sm" style="background:{{ $kc[0] }}">
                    {{ strtoupper(substr($p->nama ?? '?', 0, 2)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="font-semibold text-sm text-slate-800">{{ $p->nama }}</p>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background:{{ $kc[1] }};color:{{ $kc[0] }}">{{ $p->statusLabel() }}</span>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-slate-500 mt-0.5">
                        @if($p->jabatan) <span>{{ $p->jabatan }}</span> @endif
                        @if($p->unitKerja) <span>{{ $p->unitKerja->nama_unit }}</span> @endif
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    @can('pengendalian.manage')
                    <button wire:click="openPesertaEdit({{ $p->id }})" class="p-1.5 rounded text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5"/></svg>
                    </button>
                    <button wire:click="confirmDeletePeserta({{ $p->id }})" class="p-1.5 rounded text-slate-500 hover:text-red-600 hover:bg-red-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                    @endcan
                </div>
            </div>
            @empty
            <div class="py-10 text-center text-sm text-slate-400">Belum ada peserta.</div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Tab: Notulen (Quill, inline) --}}
    @if($activeTab === 'notulen')
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between" style="background:#f8fafc">
            <h3 class="text-sm font-bold" style="color:#2451a8">Notulen Rapat</h3>
            @can('pengendalian.manage')
            <button @click="$wire.saveNotulen(window._quillInstances?.notulen?.root.innerHTML ?? '')"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background:#2451a8" wire:loading.attr="disabled" wire:target="saveNotulen">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span wire:loading.remove wire:target="saveNotulen">Simpan Notulen</span>
                <span wire:loading wire:target="saveNotulen">Menyimpan...</span>
            </button>
            @endcan
        </div>
        <div class="px-5 py-4">
            <div x-data="quillField('notulen', 'Catat jalannya rapat...', '400px')" class="quill-wrapper" wire:ignore>
                <div x-ref="editor"></div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tab: Keputusan --}}
    @if($activeTab === 'keputusan')
    <div>
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm text-slate-500">Keputusan strategis + PIC + target + tindak lanjut.</p>
            @can('pengendalian.manage')
            <button wire:click="openKeputusanCreate" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Keputusan
            </button>
            @endcan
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
                            @can('pengendalian.manage')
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
                            @endcan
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
