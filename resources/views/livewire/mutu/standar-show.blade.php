<div>
    @section('title', $standar->nama)
    @section('breadcrumb')
        <span class="text-slate-400">Mutu</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('mutu.standar.index') }}" class="text-slate-400 hover:text-slate-600">Standar Mutu</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ Str::limit($standar->nama, 40) }}</span>
    @endsection

    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('error') }}
    </div>
    @endif

    <div class="mb-4">
        <a href="{{ route('mutu.standar.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Standar
        </a>
    </div>

    {{-- Hero banner --}}
    <div class="rounded-xl mb-5 p-5 text-white" style="background:linear-gradient(135deg,#0E1F33 0%,#1a3670 60%,#2451a8 100%)">
        <div class="flex flex-wrap items-center gap-2 mb-2">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/15 text-blue-100 border border-white/20">{{ $standar->kategoriLabel() }}</span>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/10 text-blue-100 border border-white/20">{{ $standar->kelompokLabel() }}</span>
            @if($standar->kode)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono text-blue-100 border border-white/20">{{ $standar->kode }}</span>
            @endif
        </div>
        <h2 class="text-xl font-bold leading-tight text-white">{{ $standar->nama }}</h2>
        @if($standar->pernyataan_standar)
        <p class="text-sm text-blue-100 mt-2 max-w-4xl leading-relaxed">{{ $standar->pernyataan_standar }}</p>
        @endif
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-blue-200">
            @if($standar->unitKerja)
            <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                {{ $standar->unitKerja->nama_unit }}
            </span>
            @endif
            @if($standar->picUnit)
            <span class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                PIC: {{ $standar->picUnit->nama_unit }}
            </span>
            @endif
        </div>
    </div>

    {{-- Pill tabs --}}
    @php
    $strategiCount = $standar->strategi_pencapaian ? preg_match_all('/^\d+\)/m', $standar->strategi_pencapaian) : 0;
    $tabs = [
        'pernyataan' => ['label' => 'Pernyataan ABCD', 'count' => $standar->pernyataans->count()],
        'strategi'   => ['label' => 'Strategi Pencapaian', 'count' => $strategiCount],
        'indikator'  => ['label' => 'Indikator', 'count' => $standar->indikators->count()],
        'dokumen'    => ['label' => 'Dokumen Referensi', 'count' => $standar->dokumenReferensis->count()],
        'bukti'      => ['label' => 'Katalog Bukti Dokumen', 'count' => $standar->buktiDokumens->count()],
        'sasaran'    => ['label' => 'Sasaran Terkait', 'count' => $sasaranMutuTerkait->count()],
        'akreditasi' => ['label' => 'Indikator LAM Terkait', 'count' => $akreditasiTerkait->sum(fn ($g) => $g['mappings']->count())],
    ];
    @endphp
    <div class="bg-slate-100 rounded-xl p-1 flex gap-1 mb-5 w-full sm:w-auto sm:inline-flex">
        @foreach($tabs as $key => $t)
        <button wire:click="setTab('{{ $key }}')"
            class="flex-1 sm:flex-none px-4 py-2 text-sm font-medium rounded-lg transition-all whitespace-nowrap"
            style="{{ $activeTab === $key ? 'background:#2451a8;color:#fff;box-shadow:0 1px 3px rgba(36,81,168,0.3)' : 'color:#64748b;background:transparent' }}">
            {{ $t['label'] }}
            <span class="ml-1.5 text-xs px-1.5 py-0.5 rounded-full" style="{{ $activeTab === $key ? 'background:rgba(255,255,255,0.25);color:#fff' : 'background:#e2e8f0;color:#64748b' }}">{{ $t['count'] }}</span>
        </button>
        @endforeach
    </div>

    {{-- Tab: Pernyataan ABCD --}}
    @if($activeTab === 'pernyataan')
    <div>
        <div class="flex justify-between items-center mb-3">
            <p class="text-sm text-slate-500">Struktur ABCD: <strong>A</strong>udience (siapa), <strong>B</strong>ehavior (apa), <strong>C</strong>ompetence (seberapa baik), <strong>D</strong>egree (kapan/target).</p>
            <button wire:click="openPernyataanCreate"
                class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Pernyataan
            </button>
        </div>
        <div class="space-y-3">
            @forelse($standar->pernyataans as $p)
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:3px solid #2451a8">
                <div class="px-5 py-4">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background:#2451a8">#{{ $p->urutan }}</span>
                            <p class="text-sm font-semibold text-slate-800">Pernyataan {{ $p->urutan }}</p>
                            <span class="text-xs px-2 py-0.5 rounded-md font-bold" style="background:{{ $p->klasifikasi === 'ikt' ? '#fef3c7' : '#dbeafe' }};color:{{ $p->klasifikasi === 'ikt' ? '#b45309' : '#1d4ed8' }}" title="{{ $p->klasifikasi === 'ikt' ? 'Indikator Kinerja Tambahan' : 'Indikator Kinerja Utama' }}">{{ $p->klasifikasiLabel() }}</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <button wire:click="openPernyataanEdit({{ $p->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="confirmDeletePernyataan({{ $p->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                        <div class="bg-slate-50 rounded-lg p-3"><span class="text-[10px] font-bold tracking-widest uppercase" style="color:#2451a8">A — Audience</span><p class="text-sm text-slate-700 mt-1">{{ $p->audience }}</p></div>
                        <div class="bg-slate-50 rounded-lg p-3"><span class="text-[10px] font-bold tracking-widest uppercase" style="color:#f07820">B — Behavior</span><p class="text-sm text-slate-700 mt-1">{{ $p->behavior }}</p></div>
                        <div class="bg-slate-50 rounded-lg p-3"><span class="text-[10px] font-bold tracking-widest uppercase" style="color:#16a34a">C — Competence</span><p class="text-sm text-slate-700 mt-1">{{ $p->competence }}</p></div>
                        <div class="bg-slate-50 rounded-lg p-3"><span class="text-[10px] font-bold tracking-widest uppercase" style="color:#dc2626">D — Degree</span><p class="text-sm text-slate-700 mt-1">{{ $p->degree }}</p></div>
                    </div>
                    <div class="border-t border-slate-100 pt-3">
                        <span class="text-[10px] font-bold tracking-widest uppercase text-slate-400">Kalimat Lengkap (auto)</span>
                        <p class="text-sm text-slate-700 mt-1 italic">"{{ $p->pernyataan_lengkap }}"</p>
                    </div>
                    @if(!empty($p->landasan))
                    <div class="border-t border-slate-100 pt-3 mt-3">
                        <span class="text-[10px] font-bold tracking-widest uppercase text-slate-400">Landasan / Referensi</span>
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            @foreach($p->landasan as $l)
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px]" style="background:#f5f3ff;border:1px solid #e0d7fb;color:#5b21b6;">
                                <span class="font-bold">{{ $l['jenis'] ?? '' }}</span>
                                <span style="color:#6d28d9;">{{ $l['rincian'] ?? '' }}</span>
                            </span>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @if(!empty($p->klausul_iso21001))
                    <div class="border-t border-slate-100 pt-3 mt-3">
                        <span class="text-[10px] font-bold tracking-widest uppercase text-slate-400">Klausul SNI ISO 21001:2018</span>
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            @foreach($p->klausul_iso21001 as $kl)
                            <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-mono" style="background:#ecfdf5;border:1px solid #c6f0d8;color:#047857;">{{ $kl }}</span>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @php $picPer = $p->picEfektif(); $jmlInd = $p->indikators->count(); @endphp
                    <div class="border-t border-slate-100 pt-3 mt-3 flex items-start gap-2 flex-wrap text-xs">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-medium flex-shrink-0">{{ $jmlInd }} indikator</span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-medium flex-shrink-0" style="background:#eff6ff;color:#1d4ed8">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4z"/></svg>
                            PIC Pelaksanaan
                        </span>
                        <span class="text-slate-600">{{ $picPer->pluck('nama_unit')->implode(', ') ?: ($jmlInd ? '— belum ada PIC —' : 'belum ada indikator tertaut') }}</span>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400 mb-2">Belum ada pernyataan ABCD.</p>
                <button wire:click="openPernyataanCreate" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Pernyataan
                </button>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Tab: Strategi Pencapaian / Pelaksanaan --}}
    @if($activeTab === 'strategi')
    <div>
        <p class="text-sm text-slate-500 mb-3">Strategi pelaksanaan standar ini, dikelompokkan per instrumen akreditasi sumbernya.</p>
        @if($standar->strategi_pencapaian)
        <div class="bg-white rounded-xl border border-slate-200 px-5 py-4" style="border-left:3px solid #f07820">
            <div class="text-sm text-slate-700 leading-relaxed">
                @foreach(explode("\n", $standar->strategi_pencapaian) as $line)
                    @php
                        $trimmed = trim($line);
                    @endphp
                    @if(preg_match('/^==\s*(.+?)\s*==$/', $trimmed, $m))
                    <div class="mt-3 mb-1 text-xs font-bold uppercase tracking-wide first:mt-0" style="color:#f07820">{{ $m[1] }}</div>
                    @elseif($trimmed !== '')
                    <div>{{ $line }}</div>
                    @endif
                @endforeach
            </div>
        </div>
        @else
        <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
            <p class="text-sm text-slate-400">Belum ada strategi pencapaian untuk standar ini.</p>
        </div>
        @endif
    </div>
    @endif

    {{-- Tab: Indikator --}}
    @if($activeTab === 'indikator')
    <div>
        <div class="flex justify-between items-center mb-3">
            <p class="text-sm text-slate-500">Indikator kinerja untuk mengukur pemenuhan standar.</p>
            <button wire:click="openIndikatorCreate" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Indikator
            </button>
        </div>
        <div class="space-y-2.5">
            @forelse($standar->indikators as $i)
            <div class="bg-white rounded-xl border border-slate-200 px-5 py-4 flex items-start gap-4" style="border-left:3px solid {{ $i->isDokumen() ? '#1d4ed8' : '#16a34a' }}">
                <div class="flex-1 min-w-0">
                    <div class="flex items-start gap-2 flex-wrap mb-1">
                        <span class="text-xs px-2 py-0.5 rounded-md font-bold flex-shrink-0" style="background:{{ $i->klasifikasi === 'ikt' ? '#fef3c7' : '#dbeafe' }};color:{{ $i->klasifikasi === 'ikt' ? '#b45309' : '#1d4ed8' }}" title="{{ $i->klasifikasi === 'ikt' ? 'Indikator Kinerja Tambahan' : 'Indikator Kinerja Utama' }}">{{ $i->klasifikasiLabel() }}</span>
                        <span class="font-mono text-xs px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 flex-shrink-0">{{ $i->kode }}</span>
                        @if($i->pernyataan)
                        <span class="text-xs px-2 py-0.5 rounded-md flex-shrink-0" style="background:#eff6ff;color:#2451a8" title="{{ $i->pernyataan->pernyataan_lengkap }}">↳ Pernyataan {{ $i->pernyataan->urutan }}</span>
                        @endif
                        <p class="font-semibold text-sm text-slate-800">{{ $i->nama }}</p>
                    </div>
                    <div class="flex items-center gap-2 mt-1.5 flex-wrap text-xs">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md font-medium" style="background:{{ $i->isDokumen() ? '#eff6ff' : '#f1f5f9' }};color:{{ $i->isDokumen() ? '#1d4ed8' : '#475569' }}">{{ $i->tipeSatuanLabel() }}</span>
                        @if($i->satuan)<span class="text-slate-500">Satuan: <strong class="text-slate-700">{{ $i->satuan }}</strong></span>@endif
                        <span class="text-slate-500 capitalize">{{ $i->frekuensi }}</span>
                    </div>
                    <div class="mt-1.5 text-xs">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-green-50 text-green-700 font-medium">Target: {{ $i->targetLabel() }}</span>
                    </div>
                    @php $picEf = $i->picUnits->isNotEmpty() ? $i->picUnits : $picPelaksanaanStandar; $picKhusus = $i->picUnits->isNotEmpty(); @endphp
                    <div class="mt-1.5 text-xs flex items-start gap-1.5 flex-wrap">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-medium {{ $picKhusus ? 'bg-orange-50 text-orange-700' : 'bg-slate-100 text-slate-500' }}" title="{{ $picKhusus ? 'PIC khusus indikator ini' : 'Mewarisi PIC Pelaksanaan standar' }}">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4z"/></svg>
                            PIC: {{ $picKhusus ? 'Khusus' : 'Warisan' }}
                        </span>
                        <span class="text-slate-600">{{ $picEf->pluck('nama_unit')->implode(', ') ?: '— belum ada PIC standar —' }}</span>
                    </div>
                    @if($i->strategi)
                    <p class="text-xs text-slate-500 mt-1.5"><strong>Strategi:</strong> {{ $i->strategi }}</p>
                    @endif
                    <div class="mt-2 flex items-center gap-1.5 flex-wrap">
                        <span class="text-[10px] font-bold tracking-widest uppercase text-slate-400">Bukti:</span>
                        @forelse($i->buktiDokumens as $ibd)
                        <span class="inline-flex items-center gap-1 pl-2 pr-1 py-0.5 rounded-md text-[11px] font-mono bg-emerald-50 text-emerald-700 border border-emerald-100" title="{{ $ibd->katalog?->nama }}">
                            {{ $ibd->katalog?->kode }}
                            <button type="button" wire:click="confirmDetachBukti({{ $ibd->id }}, true)" class="text-emerald-400 hover:text-red-500 leading-none">&times;</button>
                        </span>
                        @empty
                        <span class="text-[11px] text-slate-300 italic">belum ada</span>
                        @endforelse
                        <button type="button" wire:click="openBuktiAdd({{ $i->id }})" class="text-[11px] px-1.5 py-0.5 rounded-md text-blue-600 hover:bg-blue-50 font-medium">+ Tambah</button>
                    </div>
                </div>
                <div class="flex items-center gap-1 flex-shrink-0">
                    <button wire:click="openIndikatorEdit({{ $i->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button wire:click="confirmDeleteIndikator({{ $i->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400 mb-2">Belum ada indikator.</p>
                <button wire:click="openIndikatorCreate" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Indikator
                </button>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Tab: Dokumen Referensi --}}
    @if($activeTab === 'dokumen')
    <div>
        <div class="flex justify-between items-center mb-3">
            <p class="text-sm text-slate-500">Lampirkan dokumen dari Pusat Dokumen (DMS) — rujukan hukum, pendukung, atau turunan.</p>
            <button wire:click="openDokumenAdd" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Lampirkan Dokumen
            </button>
        </div>
        <div class="space-y-2.5">
            @forelse($standar->dokumenReferensis as $dr)
            @php
                $peranColor = match($dr->peran) {
                    'rujukan_hukum' => '#dc2626',
                    'pendukung'     => '#2451a8',
                    'turunan'       => '#f07820',
                    default         => '#64748b',
                };
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 px-5 py-3 flex items-center gap-3" style="border-left:3px solid {{ $peranColor }}">
                <div class="w-10 h-12 rounded-md flex items-center justify-center text-[10px] font-bold text-white" style="background:{{ $peranColor }}">{{ strtoupper($dr->document?->fileExtension() ?? '?') }}</div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap mb-0.5">
                        <p class="font-semibold text-sm text-slate-800 truncate">{{ $dr->document?->nama ?? '-' }}</p>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider text-white" style="background:{{ $peranColor }}">{{ $dr->peranLabel() }}</span>
                    </div>
                    @if($dr->catatan)
                    <p class="text-xs text-slate-500">{{ $dr->catatan }}</p>
                    @endif
                    @if($dr->document)
                    <p class="text-xs text-slate-400 font-mono mt-0.5">{{ $dr->document->no_dokumen ?? '' }} · v{{ $dr->document->versi }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-1 flex-shrink-0">
                    @if($dr->document)
                    <a href="{{ route('dokumen.download', $dr->document) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Unduh">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </a>
                    @endif
                    <button wire:click="confirmDetachDokumen({{ $dr->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Lepas">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101"/></svg>
                    </button>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400 mb-2">Belum ada dokumen referensi.</p>
                <button wire:click="openDokumenAdd" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Lampirkan Dokumen
                </button>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Tab: Katalog Bukti Dokumen --}}
    @if($activeTab === 'bukti')
    <div>
        <div class="flex justify-between items-center mb-3">
            <p class="text-sm text-slate-500">Contoh jenis bukti dokumen pemenuhan indikator yang relevan utk standar ini, dari katalog bukti bersama (kode BK).</p>
            <button wire:click="openBuktiAdd" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium flex-shrink-0" style="background-color:#f07820">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Lampirkan Katalog Bukti
            </button>
        </div>
        <div class="space-y-2.5">
            @forelse($standar->buktiDokumens as $bd)
            @php $kat = $bd->katalog; @endphp
            <div class="bg-white rounded-xl border border-slate-200 px-5 py-3.5" style="border-left:3px solid #059669">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <span class="font-mono text-xs px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold flex-shrink-0">{{ $kat?->kode }}</span>
                            <p class="font-semibold text-sm text-slate-800">{{ $kat?->nama }}</p>
                            @if($kat?->status_iso75)
                            <span class="text-[10px] px-1.5 py-0.5 rounded font-medium bg-slate-100 text-slate-500">{{ $kat->status_iso75 }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-3 flex-wrap text-xs text-slate-500">
                            @if($kat?->pic_kode)<span>PIC: <strong class="text-slate-600">{{ $kat->pic_kode }}</strong></span>@endif
                            @if($kat?->lokasi_simpan)<span>Lokasi: {{ $kat->lokasi_simpan }}</span>@endif
                            @if($kat?->frekuensi)<span>Frekuensi: {{ $kat->frekuensi }}</span>@endif
                        </div>
                        @if($bd->catatan)
                        <p class="text-xs text-slate-500 mt-1 italic">"{{ $bd->catatan }}"</p>
                        @endif
                    </div>
                    <button wire:click="confirmDetachBukti({{ $bd->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Lepas">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101"/></svg>
                    </button>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400 mb-2">Belum ada katalog bukti dokumen yang dilampirkan.</p>
                <button wire:click="openBuktiAdd" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-white text-sm font-medium" style="background-color:#2451a8">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Lampirkan Katalog Bukti
                </button>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Tab: Sasaran Mutu Terkait --}}
    @if($activeTab === 'sasaran')
    <div>
        <p class="text-sm text-slate-500 mb-3">Sasaran mutu di Renop yang mengacu ke standar ini.</p>
        <div class="space-y-2.5">
            @forelse($sasaranMutuTerkait as $sm)
            <div class="bg-white rounded-xl border border-slate-200 px-5 py-3 flex items-center gap-3" style="border-left:3px solid #2451a8">
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-sm text-slate-800">
                        {{ $sm->judul }}
                        @if((int) $sm->standar_mutu_id !== (int) $standar->id)
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-violet-50 text-violet-600 ml-1">standar tambahan</span>
                        @endif
                    </p>
                    <div class="flex items-center gap-3 text-xs text-slate-500 mt-0.5">
                        @if($sm->renop)
                        <span>Renop: {{ $sm->renop->nama }}</span>
                        @endif
                        <span>Target: {{ number_format((float)$sm->target_nilai, 0) }} {{ $sm->satuan }}</span>
                        @if($sm->tanggal_target)
                        <span>Deadline: {{ $sm->tanggal_target->format('d M Y') }}</span>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400">Belum ada sasaran mutu di Renop yang mengacu ke standar ini.</p>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Tab: Indikator LAM Terkait --}}
    @if($activeTab === 'akreditasi')
    <div>
        <p class="text-sm text-slate-500 mb-3">Indikator instrumen akreditasi (LAM/BAN-PT) di tingkat prodi/fakultas maupun institusi yang ditautkan ke standar ini lewat menu Matriks Penilaian LAM.</p>
        <div class="space-y-4">
            @forelse($akreditasiTerkait as $grup)
            @php($instrument = $grup['instrument'])
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-semibold text-sm text-slate-800">{{ $instrument->nama }}</span>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono bg-slate-100 text-slate-500 ml-1.5">{{ strtoupper($instrument->kode) }}</span>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium ml-1" style="background:{{ $instrument->level === 'institusi' ? '#ede9fe' : '#dbeafe' }};color:{{ $instrument->level === 'institusi' ? '#6d28d9' : '#1d4ed8' }}">
                            {{ $instrument->level === 'institusi' ? 'Tingkat Institusi' : 'Tingkat Program Studi' }}
                        </span>
                    </div>
                    @if($instrument->level === 'program_studi')
                    <div class="flex flex-wrap gap-1 justify-end">
                        @forelse($grup['prodis'] as $nama)
                        <span class="text-[11px] px-1.5 py-0.5 rounded bg-slate-50 text-slate-500 border border-slate-200">{{ $nama }}</span>
                        @empty
                        <span class="text-[11px] text-slate-400 italic">belum ada prodi yang memakai instrumen ini</span>
                        @endforelse
                    </div>
                    @endif
                </div>
                <div class="divide-y divide-slate-50">
                    @foreach($grup['mappings'] as $m)
                    @php($ind = $m->indicator)
                    <div class="px-5 py-2.5 flex items-start gap-3">
                        <span class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 mt-0.5 shrink-0">{{ $ind->kode }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-slate-700 leading-snug">{{ $ind->nama }}</p>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-1 text-[11px] text-slate-400">
                                <span>{{ $ind->criteria?->nama }}</span>
                                <span>&middot;</span>
                                <span>{{ $ind->metodeLabel() }}</span>
                                @if($ind->is_arsip)
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 text-amber-600 font-medium">diarsipkan</span>
                                @endif
                                @if($m->catatan)
                                <span class="italic">&ldquo;{{ $m->catatan }}&rdquo;</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @empty
            <div class="bg-white rounded-xl border border-dashed border-slate-300 py-10 text-center">
                <p class="text-sm text-slate-400">Belum ada indikator LAM yang ditautkan ke standar ini. Tautkan lewat menu <a href="{{ route('akreditasi.matriks') }}" wire:navigate class="underline" style="color:#2451a8">Matriks Penilaian LAM</a>.</p>
            </div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- ── Pernyataan Modal ── --}}
    <div x-data x-show="$wire.showPernyataanModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showPernyataanModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[92vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <div>
                    <h3 class="font-semibold text-slate-800">{{ $editingPernyataanId ? 'Edit' : 'Tambah' }} Pernyataan ABCD</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Audience · Behavior · Competence · Degree</p>
                </div>
                <button @click="$wire.showPernyataanModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="savePernyataan" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Klasifikasi <span class="text-red-500">*</span></label>
                    <select wire:model="pKlasifikasi" class="w-full md:w-80 px-3 py-2 border border-slate-300 rounded-lg text-sm @error('pKlasifikasi') border-red-400 @enderror">
                        <option value="iku">IKU — Indikator Kinerja Utama</option>
                        <option value="ikt">IKT — Indikator Kinerja Tambahan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color:#2451a8">A — Audience <span class="text-xs font-normal text-slate-400">(siapa subjek standar)</span> <span class="text-red-500">*</span></label>
                    <input wire:model="audience" type="text" placeholder="cth. Dosen Tetap Program Studi"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('audience') border-red-400 @enderror">
                    @error('audience') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color:#f07820">B — Behavior <span class="text-xs font-normal text-slate-400">(melakukan apa)</span> <span class="text-red-500">*</span></label>
                    <textarea wire:model="behavior" rows="2" placeholder="cth. memiliki publikasi internasional"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('behavior') border-red-400 @enderror"></textarea>
                    @error('behavior') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color:#16a34a">C — Competence <span class="text-xs font-normal text-slate-400">(seberapa baik / kuantitas)</span> <span class="text-red-500">*</span></label>
                    <input wire:model="competence" type="text" placeholder="cth. minimal 1 publikasi terindeks Scopus"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('competence') border-red-400 @enderror">
                    @error('competence') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color:#dc2626">D — Degree <span class="text-xs font-normal text-slate-400">(kapan / target capaian)</span> <span class="text-red-500">*</span></label>
                    <input wire:model="degree" type="text" placeholder="cth. per tahun"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('degree') border-red-400 @enderror">
                    @error('degree') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1">Preview kalimat lengkap</p>
                    <p class="text-sm text-slate-700 italic">"{{ trim(($audience ?? '').' '.($behavior ?? '').' '.($competence ?? '').' '.($degree ?? '')) ?: 'Isi keempat field di atas...' }}"</p>
                </div>

                {{-- Landasan / Referensi --}}
                <div class="pt-1">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-medium" style="color:#6d28d9;">Landasan / Referensi <span class="text-xs font-normal text-slate-400">(UU, Permendiktisaintek, BAN-PT, LAM, RIP, Renstra, dll)</span></label>
                        <button type="button" wire:click="addLandasan" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold text-white" style="background:#7c3aed;">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah
                        </button>
                    </div>
                    <div class="space-y-2">
                        @forelse($landasan as $idx => $l)
                        <div class="flex items-center gap-2" wire:key="lnd-{{ $idx }}">
                            <select wire:model="landasan.{{ $idx }}.jenis" class="w-40 flex-shrink-0 px-2 py-1.5 border border-slate-300 rounded-lg text-xs bg-white">
                                @foreach(\App\Models\StandarPernyataan::LANDASAN_JENIS as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
                            </select>
                            <input wire:model="landasan.{{ $idx }}.rincian" type="text" placeholder="cth. No. 39/2025 Pasal 5 ayat (2)" class="flex-1 min-w-0 px-3 py-1.5 border border-slate-300 rounded-lg text-xs">
                            <button type="button" wire:click="removeLandasan({{ $idx }})" class="p-1.5 text-slate-400 hover:text-red-500 flex-shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @empty
                        <p class="text-xs text-slate-400">Belum ada landasan. Klik "Tambah" untuk menautkan dasar aturan/referensi.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Klausul SNI ISO 21001:2018 --}}
                <div class="pt-1">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-medium" style="color:#047857;">Klausul SNI ISO 21001:2018 <span class="text-xs font-normal text-slate-400">(mis. 7.1.2, 8.5.5)</span></label>
                        <button type="button" wire:click="addKlausulIso21001" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold text-white" style="background:#059669;">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah
                        </button>
                    </div>
                    <div class="space-y-2">
                        @forelse($klausulIso21001 as $idx => $kl)
                        <div class="flex items-center gap-2" wire:key="iso-{{ $idx }}">
                            <input wire:model="klausulIso21001.{{ $idx }}" type="text" placeholder="cth. 7.1.2" class="flex-1 min-w-0 px-3 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <button type="button" wire:click="removeKlausulIso21001({{ $idx }})" class="p-1.5 text-slate-400 hover:text-red-500 flex-shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @empty
                        <p class="text-xs text-slate-400">Belum ada klausul ISO 21001. Klik "Tambah" untuk menautkan.</p>
                        @endforelse
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showPernyataanModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="savePernyataan">
                        <span wire:loading.remove wire:target="savePernyataan">Simpan</span>
                        <span wire:loading wire:target="savePernyataan">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Indikator Modal ── --}}
    <div x-data x-show="$wire.showIndikatorModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showIndikatorModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[92vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white z-10">
                <h3 class="font-semibold text-slate-800">{{ $editingIndikatorId ? 'Edit' : 'Tambah' }} Indikator</h3>
                <button @click="$wire.showIndikatorModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveIndikator" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pernyataan ABCD <span class="text-[10px] font-normal text-slate-400">(alat ukur dari pernyataan mana)</span></label>
                    <select wire:model="indPernyataanId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('indPernyataanId') border-red-400 @enderror">
                        <option value="">— Tidak ditautkan (langsung standar) —</option>
                        @foreach($standar->pernyataans as $pn)
                        <option value="{{ $pn->id }}">Pernyataan {{ $pn->urutan }} — {{ \Illuminate\Support\Str::limit($pn->pernyataan_lengkap, 70) }}</option>
                        @endforeach
                    </select>
                    @error('indPernyataanId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Klasifikasi <span class="text-red-500">*</span></label>
                        <select wire:model="indKlasifikasi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('indKlasifikasi') border-red-400 @enderror">
                            <option value="iku">IKU — Indikator Kinerja Utama</option>
                            <option value="ikt">IKT — Indikator Kinerja Tambahan</option>
                        </select>
                        @error('indKlasifikasi') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode <span class="text-[10px] font-normal text-slate-400">(opsional — otomatis bila kosong)</span></label>
                        <input wire:model="indKode" type="text" placeholder="otomatis"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Indikator <span class="text-red-500">*</span></label>
                    <textarea wire:model="indNama" rows="2" placeholder="cth. Adanya dokumen kurikulum yang memuat capaian pembelajaran lulusan"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('indNama') border-red-400 @enderror"></textarea>
                    @error('indNama') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Satuan <span class="text-red-500">*</span></label>
                        <select wire:model.live="indTipeSatuan" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('indTipeSatuan') border-red-400 @enderror">
                            <option value="dokumen">Dokumen (ada/tidak)</option>
                            <option value="persentase">Persentase</option>
                            <option value="angka">Angka</option>
                            <option value="huruf">Huruf (A, B, C, D)</option>
                        </select>
                        @error('indTipeSatuan') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Satuan Pencapaian</label>
                        <textarea wire:model="indSatuan" rows="2" placeholder="cth. Dokumen Kurikulum, %, orang"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                        <p class="mt-1 text-[11px] text-slate-400">Satuan deskriptif sesuai kolom PDF (mis. "Dokumen Kurikulum").</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Frekuensi</label>
                        <select wire:model="indFrekuensi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="bulanan">Bulanan</option>
                            <option value="triwulan">Triwulan</option>
                            <option value="semester">Semester</option>
                            <option value="tahunan">Tahunan</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @if(in_array($indTipeSatuan, ['persentase','angka','huruf']))
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Arah Target</label>
                        <select wire:model="indJenisTarget" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="min">Minimal (≥)</option>
                            <option value="max">Maksimal (≤)</option>
                        </select>
                    </div>
                    @endif
                    <div class="{{ in_array($indTipeSatuan, ['persentase','angka','huruf']) ? 'md:col-span-2' : 'md:col-span-3' }}">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Capaian</label>
                        @if($indTipeSatuan === 'persentase')
                        <div class="relative">
                            <input wire:model="indTargetCapaian" type="number" step="0.01" placeholder="cth. 80"
                                class="w-full px-3 py-2 pr-9 border border-slate-300 rounded-lg text-sm @error('indTargetCapaian') border-red-400 @enderror">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-sm text-slate-400">%</span>
                        </div>
                        @elseif($indTipeSatuan === 'angka')
                        <input wire:model="indTargetCapaian" type="number" step="0.01" placeholder="cth. 30"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('indTargetCapaian') border-red-400 @enderror">
                        @elseif($indTipeSatuan === 'huruf')
                        <select wire:model="indTargetCapaian" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('indTargetCapaian') border-red-400 @enderror">
                            <option value="">-- Pilih huruf --</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="E">E</option>
                        </select>
                        @else
                        <textarea wire:model="indTargetCapaian" rows="2" placeholder="cth. Tersedia dokumen kurikulum program studi"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none @error('indTargetCapaian') border-red-400 @enderror"></textarea>
                        @endif
                        @error('indTargetCapaian') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        @if(in_array($indTipeSatuan, ['persentase','angka']))
                        <p class="mt-1 text-[11px] text-slate-400">Dipakai penilaian MONEV: target {{ $indJenisTarget === 'max' ? '≤' : '≥' }} nilai ini.</p>
                        @elseif($indTipeSatuan === 'huruf')
                        <p class="mt-1 text-[11px] text-slate-400">Mis. {{ $indJenisTarget === 'max' ? 'maksimal' : 'minimal' }} B.</p>
                        @endif
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Strategi Pelaksanaan</label>
                    <textarea wire:model="indStrategi" rows="2" placeholder="cth. Melakukan kajian dan sosialisasi regulasi terkait, memantau perubahannya secara berkala"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>

                {{-- Referensi indikator (jadi saran/rujukan di penilaian auditor AMI) --}}
                <div class="pt-1">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-medium" style="color:#6d28d9;">Referensi <span class="text-xs font-normal text-slate-400">(UU, Permendiktisaintek, BAN-PT, LAM, RIP, Renstra, dll — jadi saran saat penilaian auditor)</span></label>
                        <button type="button" wire:click="addIndReferensi" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold text-white" style="background:#7c3aed;">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah
                        </button>
                    </div>
                    <div class="space-y-2">
                        @forelse($indReferensi as $idx => $r)
                        <div class="flex items-center gap-2" wire:key="indref-{{ $idx }}">
                            <select wire:model="indReferensi.{{ $idx }}.jenis" class="w-40 flex-shrink-0 px-2 py-1.5 border border-slate-300 rounded-lg text-xs bg-white">
                                @foreach(\App\Models\StandarPernyataan::LANDASAN_JENIS as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
                            </select>
                            <input wire:model="indReferensi.{{ $idx }}.rincian" type="text" placeholder="cth. No. 39/2025 Pasal 5 ayat (2)" class="flex-1 min-w-0 px-3 py-1.5 border border-slate-300 rounded-lg text-xs">
                            <button type="button" wire:click="removeIndReferensi({{ $idx }})" class="p-1.5 text-slate-400 hover:text-red-500 flex-shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        @empty
                        <p class="text-xs text-slate-400">Belum ada referensi. Klik "Tambah" untuk menautkan dasar aturan/rujukan.</p>
                        @endforelse
                    </div>
                </div>

                {{-- PIC Pelaksanaan per indikator (override; kosong = warisi PIC standar) --}}
                <div class="rounded-lg p-3" style="background:#f8faff;border:1px solid #c7d7f5;">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">PIC Pelaksanaan Indikator</label>
                    <p class="text-[11px] text-slate-500 mb-2">
                        Pilih unit khusus untuk indikator ini bila berbeda dari standar. <strong>Kosongkan = mewarisi PIC Pelaksanaan standar</strong>
                        ({{ $picPelaksanaanStandar->pluck('nama_unit')->implode(', ') ?: 'belum ada' }}).
                        Yang menentukan kelayakan MONEV & lingkup AMI.
                    </p>
                    <div class="max-h-40 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1 bg-white rounded-lg p-2" style="border:1px solid #e2e8f0;">
                        @foreach($allUnits as $unit)
                        <label class="flex items-center gap-2 px-2 py-1 rounded hover:bg-slate-50 cursor-pointer text-sm">
                            <input type="checkbox" wire:model="indPicUnits" value="{{ $unit->id }}" class="rounded" style="accent-color:#2451a8;">
                            <span class="text-slate-700 truncate">{{ $unit->nama_unit }}</span>
                        </label>
                        @endforeach
                    </div>
                    @if(count($indPicUnits))
                    <p class="text-[11px] text-orange-600 mt-1.5 font-medium">Override aktif: {{ count($indPicUnits) }} unit dipilih (tidak mewarisi standar).</p>
                    @else
                    <p class="text-[11px] text-slate-400 mt-1.5">Mode warisan: mengikuti PIC Pelaksanaan standar.</p>
                    @endif
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showIndikatorModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="saveIndikator">
                        <span wire:loading.remove wire:target="saveIndikator">Simpan</span>
                        <span wire:loading wire:target="saveIndikator">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Dokumen Modal ── --}}
    <div x-data x-show="$wire.showDokumenModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showDokumenModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-slate-800">Lampirkan Dokumen Referensi</h3>
                <button @click="$wire.showDokumenModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="attachDokumen" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pilih Dokumen dari DMS <span class="text-red-500">*</span></label>
                    <select wire:model="newDocumentId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newDocumentId') border-red-400 @enderror">
                        <option value="">-- Pilih Dokumen --</option>
                        @foreach($availableDocuments as $doc)
                        <option value="{{ $doc->id }}">[{{ $doc->tipe }}] {{ $doc->nama }} ({{ $doc->no_dokumen ?? 'v'.$doc->versi }})</option>
                        @endforeach
                    </select>
                    @error('newDocumentId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-slate-400">Belum ada dokumen yang sesuai? <a href="{{ route('dokumen.library') }}" target="_blank" class="font-semibold" style="color:#2451a8">Unggah di Pusat Dokumen</a> dulu.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Peran Dokumen</label>
                    <select wire:model="newPeran" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <option value="rujukan_hukum">Rujukan Hukum</option>
                        <option value="pendukung">Dokumen Pendukung</option>
                        <option value="turunan">Dokumen Turunan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                    <textarea wire:model="newCatatan" rows="2" placeholder="Keterangan tambahan..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showDokumenModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="attachDokumen">
                        <span wire:loading.remove wire:target="attachDokumen">Lampirkan</span>
                        <span wire:loading wire:target="attachDokumen">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Katalog Bukti Modal ── --}}
    <div x-data x-show="$wire.showBuktiModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showBuktiModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <div>
                    <h3 class="font-semibold text-slate-800">Lampirkan Katalog Bukti Dokumen</h3>
                    @if($buktiIndikatorId)
                    <p class="text-xs text-slate-400 mt-0.5">Khusus utk indikator <span class="font-mono">{{ $buktiIndikatorKode }}</span>, bukan utk seluruh standar</p>
                    @endif
                </div>
                <button @click="$wire.showBuktiModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="attachBukti" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pilih Katalog Bukti <span class="text-red-500">*</span></label>
                    <select wire:model="newBuktiKatalogId" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('newBuktiKatalogId') border-red-400 @enderror">
                        <option value="">-- Pilih Katalog Bukti --</option>
                        @foreach($availableBuktiKatalog as $kat)
                        <option value="{{ $kat->id }}">{{ $kat->kode }} — {{ \Illuminate\Support\Str::limit($kat->nama, 60) }}</option>
                        @endforeach
                    </select>
                    @error('newBuktiKatalogId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                    <textarea wire:model="newBuktiCatatan" rows="2" placeholder="Keterangan tambahan..."
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showBuktiModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-medium text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="attachBukti">
                        <span wire:loading.remove wire:target="attachBukti">Lampirkan</span>
                        <span wire:loading wire:target="attachBukti">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Modals (4) --}}
    @foreach([
        ['key' => 'Pernyataan', 'show' => 'showDeletePernyataanModal', 'action' => 'deletePernyataan'],
        ['key' => 'Indikator',  'show' => 'showDeleteIndikatorModal',  'action' => 'deleteIndikator'],
        ['key' => 'Dokumen',    'show' => 'showDeleteDokumenModal',    'action' => 'detachDokumen'],
        ['key' => 'Katalog Bukti', 'show' => 'showDeleteBuktiModal',   'action' => 'detachBukti'],
    ] as $modal)
    <div x-data x-show="$wire.{{ $modal['show'] }}" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.{{ $modal['show'] }} = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm p-6" @click.stop>
            <div class="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-center font-semibold text-slate-800 mb-2">Hapus {{ $modal['key'] }}?</h3>
            <p class="text-center text-sm text-slate-500 mb-6">Tindakan ini tidak bisa dibatalkan.</p>
            <div class="flex gap-3">
                <button @click="$wire.{{ $modal['show'] }} = false" class="flex-1 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                <button wire:click="{{ $modal['action'] }}" class="flex-1 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Hapus</button>
            </div>
        </div>
    </div>
    @endforeach
</div>
