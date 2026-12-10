<div>
    @section('title', 'Detail Temuan ' . $temuan->nomorPtk())
    @section('breadcrumb')
        <a href="{{ route('ami.temuan.index') }}" class="text-slate-400 hover:text-slate-600">AMI</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('ami.temuan.index') }}" class="text-slate-400 hover:text-slate-600">Temuan</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $temuan->nomorPtk() }}</span>
    @endsection

    @php
        $col = $temuan->kategoriColor();
        $sLabel = ['open' => ['Open', '#94a3b8'], 'in_progress' => ['Sedang Berjalan', '#2451a8'], 'closed' => ['Closed', '#16a34a'], 'overdue' => ['Overdue', '#dc2626']];
        $s = $sLabel[$temuan->status_tindak_lanjut] ?? ['?', '#94a3b8'];
        $bisaEdit = auth()->user()->canManageAmi() || ($temuan->jadwal && auth()->user()->canConductAmi($temuan->jadwal));
    @endphp

    {{-- Top bar --}}
    <div class="flex items-center justify-between gap-4 mb-5">
        <a href="{{ route('ami.temuan.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke daftar
        </a>
        <div class="inline-flex items-center gap-2">
            <a href="{{ route('ami.form.ptk', $temuan) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #c7d7f5;" title="FM-AMI/03 Temuan Audit & PTK">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Cetak PTK
            </a>
            @if($bisaEdit)
            <a href="{{ route('ami.temuan.edit', $temuan) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background-color:#1A4F8A;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Edit Temuan
            </a>
            @endif
        </div>
    </div>

    {{-- Main card --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid {{ $col[0] }}">
        {{-- Header --}}
        <div class="px-6 py-5 border-b border-slate-100" style="background:#fafafa">
            <div class="flex items-center gap-2 flex-wrap mb-3">
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-sm font-mono font-bold" style="background:#fff;color:#0E1F33;border:1px solid #e2e8f0">{{ $temuan->nomorPtk() }}</span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold" style="background:{{ $col[1] }};color:{{ $col[2] }}">{{ $temuan->kategoriLabel() }}</span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium" style="background:{{ $s[1] }}15;color:{{ $s[1] }};border:1px solid {{ $s[1] }}30">RTL: {{ $s[0] }}</span>
                @if($temuan->isOverdueClosing())
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold" style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Terlambat {{ abs($temuan->sisaHariClosing()) }} hari (deadline {{ $temuan->deadline_closing->translatedFormat('d M Y') }})
                </span>
                @elseif($temuan->deadline_closing)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa">
                    Batas Closing: {{ $temuan->deadline_closing->translatedFormat('d M Y') }}
                </span>
                @endif
                @if($temuan->ami_checklist_id)
                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe" title="Temuan berasal dari penilaian checklist audit">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    dari Checklist
                </span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-slate-500">
                @if($temuan->jadwal)
                <span class="inline-flex items-center gap-1"><strong class="text-slate-600">Unit:</strong> {{ $temuan->jadwal->auditiUnit?->nama_unit ?? '-' }}</span>
                <span class="inline-flex items-center gap-1"><strong class="text-slate-600">Penanggung Jawab:</strong> {{ $temuan->penanggungJawab() }}</span>
                <span class="inline-flex items-center gap-1"><strong class="text-slate-600">Periode:</strong> {{ $temuan->jadwal->periode?->nama ?? '-' }}</span>
                <span class="inline-flex items-center gap-1"><strong class="text-slate-600">Tgl Audit:</strong> {{ $temuan->jadwal->tanggal_pelaksanaan?->format('d M Y') ?? '-' }}</span>
                @endif
                @if($temuan->standarMutu)
                <span class="inline-flex items-center gap-1"><strong class="text-slate-600">Standar:</strong> <span class="font-mono">{{ $temuan->standarMutu->kode }}</span> {{ $temuan->standarMutu->nama }}</span>
                @endif
                <span class="inline-flex items-center gap-1"><strong class="text-slate-600">Ditemukan:</strong> {{ $temuan->penemu?->nama_lengkap ?? '-' }} · {{ $temuan->created_at?->format('d M Y') }}</span>
            </div>
            @if($renopTerkait->isNotEmpty())
            <div class="flex flex-wrap items-center gap-1.5 mt-2">
                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Program Renop terkait (referensi):</span>
                @foreach($renopTerkait as $r)
                <a href="{{ route('perencanaan.renop.show', $r->renop_id) }}" target="_blank"
                   class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-violet-50 text-violet-700 hover:bg-violet-100"
                   title="{{ $r->renop?->nama }}">
                    {{ Str::limit($r->judul, 40) }}
                </a>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Body --}}
        <div class="px-6 py-5">
            <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1.5">Deskripsi Kondisi (Temuan)</p>
            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $temuan->deskripsi_temuan }}</p>

            @if($temuan->klausul_dilanggar)
            <div class="mt-4 p-3 rounded-lg bg-red-50 border border-red-100">
                <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#b91c1c">Kriteria — Klausul Standar yang Dilanggar</p>
                <p class="text-sm" style="color:#991b1b">{{ $temuan->klausul_dilanggar }}</p>
            </div>
            @endif

            @if($temuan->akar_masalah || $temuan->dampak || $temuan->rekomendasi)
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
                @if($temuan->akar_masalah)
                <div class="bg-slate-50 rounded-lg p-3">
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-1">Akar Penyebab</p>
                    <p class="text-xs text-slate-700 whitespace-pre-line">{{ $temuan->akar_masalah }}</p>
                </div>
                @endif
                @if($temuan->dampak)
                <div class="bg-orange-50 rounded-lg p-3 border border-orange-100">
                    <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#c2410c">Akibat (Dampak)</p>
                    <p class="text-xs whitespace-pre-line" style="color:#9a3412">{{ $temuan->dampak }}</p>
                </div>
                @endif
                @if($temuan->rekomendasi)
                <div class="bg-blue-50 rounded-lg p-3 border border-blue-100">
                    <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#1d4ed8">Rekomendasi</p>
                    <p class="text-xs whitespace-pre-line" style="color:#1e40af">{{ $temuan->rekomendasi }}</p>
                </div>
                @endif
            </div>
            @endif
        </div>

        {{-- Source checklist panel --}}
        @if($temuan->checklist)
        @php $ck = $temuan->checklist; @endphp
        <div class="px-6 py-5 border-t border-slate-100" style="background:#f8fafc">
            <div class="flex items-center justify-between gap-3 mb-3">
                <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500">Sumber: Penilaian Checklist Audit</p>
                @if($temuan->jadwal && auth()->user()->canViewAmiPelaksanaan($temuan->jadwal))
                <a href="{{ route('ami.pelaksanaan.show', $temuan->jadwal) }}?tab=checklist" class="text-xs font-semibold text-blue-600 hover:underline">Buka Pelaksanaan Audit →</a>
                @endif
            </div>
            <div class="bg-white rounded-lg border border-slate-200 p-4 space-y-3">
                <div>
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-0.5">Pertanyaan / Indikator</p>
                    <p class="text-sm text-slate-700">{{ $ck->standarIndikator?->nama ?? $ck->pertanyaan }}</p>
                </div>
                @if($ck->kriteria_pemenuhan)
                <div>
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-0.5">Kriteria Pemenuhan</p>
                    <p class="text-sm text-slate-700">{{ $ck->kriteria_pemenuhan }}</p>
                </div>
                @endif
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @if($ck->jawaban_auditi)
                    <div>
                        <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-0.5">Jawaban Auditi</p>
                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $ck->jawaban_auditi }}</p>
                    </div>
                    @endif
                    @if($ck->temuan_auditor)
                    <div>
                        <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400 mb-0.5">Catatan Auditor</p>
                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $ck->temuan_auditor }}</p>
                    </div>
                    @endif
                </div>
                @php $cc = $ck->statusColor(); @endphp
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold" style="background:{{ $cc[1] }};color:{{ $cc[2] }}">{{ $ck->statusLabel() }}</span>
                    @if($ck->penilai)
                    <span class="text-xs text-slate-500">Dinilai oleh <strong class="text-slate-700">{{ $ck->penilai->nama_lengkap }}</strong>{{ $ck->dinilai_at ? ' · ' . $ck->dinilai_at->format('d M Y') : '' }}</span>
                    @endif
                </div>
            </div>
        </div>
        @endif

        {{-- RTL history --}}
        <div class="px-6 py-5 border-t border-slate-100">
            <div class="flex items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2 flex-wrap">
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500">Rencana Tindak Lanjut ({{ $temuan->carRtls->count() }})</p>
                    @if($temuan->deadline_closing)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $temuan->isOverdueClosing() ? 'bg-red-100 text-red-700' : 'bg-amber-50 text-amber-700' }}"
                          title="Batas waktu closing yang ditetapkan auditor">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Batas Closing Auditor: {{ $temuan->deadline_closing->translatedFormat('d M Y') }}
                        @if($temuan->isOverdueClosing()) · <strong>Lewat {{ abs($temuan->sisaHariClosing()) }} hari</strong>
                        @elseif($temuan->sisaHariClosing() !== null && $temuan->sisaHariClosing() <= 14) · {{ $temuan->sisaHariClosing() }} hari lagi @endif
                    </span>
                    @endif
                </div>
                @if($bolehRtl)
                <button wire:click="openRtlCreate" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white flex-shrink-0" style="background:#f07820">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah RTL
                </button>
                @endif
            </div>
            @forelse($temuan->carRtls as $rtl)
            @php
                $rc = $rtl->statusColor();
                $overdue = $rtl->isOverdue();
                $daysLeft = $rtl->daysUntilDeadline();
                $vColor = match($rtl->verifikasi_status) {
                    'diterima'  => ['#16a34a', 'Diterima'],
                    'ditolak'   => ['#dc2626', 'Ditolak'],
                    default     => ['#94a3b8', 'Belum Verifikasi'],
                };
            @endphp
            <div class="bg-white rounded-lg border border-slate-200 p-3 mb-2" style="border-left:3px solid {{ $overdue ? '#dc2626' : $rc[0] }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $rtl->rencana_tindak_lanjut }}</p>
                        <div class="flex flex-wrap items-center gap-3 mt-2 text-xs text-slate-500">
                            <span>PIC: <strong class="text-slate-700">{{ $rtl->pic?->nama_lengkap ?? '-' }}</strong></span>
                            <span style="color:{{ $overdue ? '#dc2626' : ($daysLeft <= 7 ? '#f07820' : '#64748b') }}">
                                Target: {{ $rtl->target_selesai?->format('d M Y') }}
                                @if($overdue) <strong>(Overdue {{ abs($daysLeft) }} hari)</strong>
                                @elseif($daysLeft >= 0 && $daysLeft <= 30) <strong>({{ $daysLeft }} hari lagi)</strong>
                                @endif
                            </span>
                            @if($temuan->deadline_closing && $rtl->target_selesai && $rtl->target_selesai->gt($temuan->deadline_closing))
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[11px] font-semibold bg-red-100 text-red-700"
                                  title="Target RTL auditee ({{ $rtl->target_selesai->translatedFormat('d M Y') }}) melewati batas closing auditor ({{ $temuan->deadline_closing->translatedFormat('d M Y') }})">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86a2 2 0 001.74-3L13.74 4a2 2 0 00-3.48 0L3.34 16a2 2 0 001.73 3z"/></svg>
                                Melewati batas closing auditor
                            </span>
                            @endif
                            @if($rtl->tanggal_realisasi)
                            <span style="color:#16a34a">Realisasi: {{ $rtl->tanggal_realisasi->format('d M Y') }}</span>
                            @endif
                        </div>
                        @if($rtl->dokumens->count())
                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            @foreach($rtl->dokumens as $doc)
                            <a href="{{ $doc->fileUrl() }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-blue-50 text-blue-700 hover:bg-blue-100 max-w-[180px]">
                                <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                <span class="truncate">{{ $doc->namaFileTampil() }}</span>
                            </a>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium" style="background:{{ $rc[1] }};color:{{ $rc[2] }}">{{ $rtl->statusLabel() }}</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium" style="background:{{ $vColor[0] }}15;color:{{ $vColor[0] }}">{{ $vColor[1] }}</span>
                    </div>
                </div>
                @if($rtl->tanggal_realisasi && ($rtl->hasil_realisasi || $rtl->buktis->count()))
                <div class="mt-2 p-2.5 rounded-lg bg-green-50 border border-green-100">
                    <p class="text-[10px] font-bold tracking-widest uppercase mb-1" style="color:#15803d">Realisasi oleh Auditi</p>
                    @if($rtl->hasil_realisasi)
                    <p class="text-xs text-slate-700 whitespace-pre-line">{{ $rtl->hasil_realisasi }}</p>
                    @endif
                    @if($rtl->buktis->count())
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        @foreach($rtl->buktis as $bukti)
                        <a href="{{ $bukti->fileUrl() }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-green-100 text-green-700 hover:bg-green-200 max-w-[180px]">
                            <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            <span class="truncate">{{ $bukti->namaFileTampil() }}</span>
                        </a>
                        @endforeach
                    </div>
                    @endif
                </div>
                @endif
                @if($rtl->catatan_verifikasi)
                <div class="mt-2 p-2 rounded bg-slate-50">
                    <p class="text-[10px] font-bold tracking-widest uppercase text-slate-400">Catatan Verifikasi</p>
                    <p class="text-xs text-slate-700 mt-0.5 whitespace-pre-line">{{ $rtl->catatan_verifikasi }}</p>
                </div>
                @endif
                @if($bolehRtl)
                <div class="flex items-center justify-end gap-1.5 mt-2.5 pt-2.5 border-t border-slate-100">
                    @if(!$rtl->tanggal_realisasi)
                    <button wire:click="openRealize({{ $rtl->id }})"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold" style="background:#dcfce7;color:#15803d"
                        title="Tandai RTL selesai & lampirkan bukti perbaikan (closing) — menunggu verifikasi auditor">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Tandai Selesai &amp; Upload Bukti
                    </button>
                    @endif
                    <button wire:click="openRtlEdit({{ $rtl->id }})" class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50" title="Edit RTL">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button wire:click="deleteRtl({{ $rtl->id }})" wire:confirm="Hapus RTL ini?" class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50" title="Hapus RTL">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
                @endif
            </div>
            @empty
            <div class="text-center py-6">
                <p class="text-sm text-slate-400 italic mb-3">Belum ada rencana tindak lanjut.</p>
                @if($bolehRtl)
                <button wire:click="openRtlCreate" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-medium" style="background:#f07820">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Rencana Tindak Lanjut
                </button>
                @endif
            </div>
            @endforelse
        </div>
    </div>

    {{-- Modal: Tambah/Edit RTL --}}
    <div x-data x-show="$wire.showRtlModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showRtlModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-800">{{ $editingRtlId ? 'Edit' : 'Tambah' }} Rencana Tindak Lanjut</h3>
                <button @click="$wire.showRtlModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveRtl" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Rencana Tindak Lanjut <span class="text-red-500">*</span></label>
                    <textarea wire:model="rtl_rencana" rows="3" placeholder="Uraikan langkah perbaikan yang akan dilakukan…"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('rtl_rencana') border-red-400 @enderror"></textarea>
                    @error('rtl_rencana') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Penanggung Jawab (PIC) <span class="text-red-500">*</span></label>
                        <select wire:model="rtl_pic_user_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('rtl_pic_user_id') border-red-400 @enderror">
                            <option value="">— pilih —</option>
                            @foreach($picUsers as $pu)<option value="{{ $pu->id }}">{{ $pu->nama_lengkap }}</option>@endforeach
                        </select>
                        @error('rtl_pic_user_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Selesai <span class="text-red-500">*</span></label>
                        <input wire:model.live="rtl_target" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('rtl_target') border-red-400 @enderror">
                        @error('rtl_target') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        @if($temuan->deadline_closing)
                        <p class="mt-1 text-[11px] {{ $rtl_target && $rtl_target > $temuan->deadline_closing->format('Y-m-d') ? 'text-red-600 font-semibold' : 'text-slate-400' }}">
                            Batas closing auditor: {{ $temuan->deadline_closing->translatedFormat('d M Y') }}
                            @if($rtl_target && $rtl_target > $temuan->deadline_closing->format('Y-m-d')) — target Anda melewatinya! @endif
                        </p>
                        @endif
                    </div>
                </div>
                {{-- Dokumen pendukung RTL (opsional, bisa lebih dari satu) --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Dokumen Pendukung <span class="text-slate-400 font-normal">(opsional, bisa lebih dari satu)</span></label>
                    @if($editingRtlId)
                        @php $rtlEdit = $temuan->carRtls->firstWhere('id', $editingRtlId); @endphp
                        @if($rtlEdit && $rtlEdit->dokumens->count())
                        <ul class="mb-2 space-y-1">
                            @foreach($rtlEdit->dokumens as $doc)
                            <li class="flex items-center justify-between gap-2 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
                                <a href="{{ $doc->fileUrl() }}" target="_blank" rel="noopener" class="truncate text-blue-700 hover:underline min-w-0 flex-1">{{ $doc->namaFileTampil() }}</a>
                                <button type="button" wire:click="deleteRtlDokumen({{ $doc->id }})" class="text-red-500 hover:text-red-700 flex-shrink-0 font-bold" title="Hapus dokumen">✕</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    @endif
                    <input wire:model="rtl_files" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700">
                    @error('rtl_files.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="rtl_files" class="mt-1 text-xs text-slate-400">Mengunggah…</div>
                    @if($rtl_files)
                    <p class="mt-1 text-xs text-slate-500">{{ count($rtl_files) }} berkas siap disimpan.</p>
                    @endif
                    <p class="mt-1 text-[11px] text-slate-400">PDF/Word/Excel/gambar, maks 25 MB per berkas.</p>
                    <div class="mt-2">
                        <button type="button" wire:click="openRtlDocPicker" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="border:1px solid #E4E2DB;color:#2451a8;background:#fff;">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Pilih dari Dokumen
                        </button>
                        @if($rtlDocPilihan->count())
                        <ul class="mt-2 space-y-1">
                            @foreach($rtlDocPilihan as $doc)
                            <li class="flex items-center justify-between gap-2 text-xs bg-blue-50 border border-blue-100 rounded-lg px-2.5 py-1.5">
                                <span class="truncate text-blue-800 min-w-0 flex-1">{{ $doc->nama }}</span>
                                <button type="button" wire:click="batalRtlDocPilih({{ $doc->id }})" class="text-red-500 hover:text-red-700 flex-shrink-0 font-bold" title="Batal pilih">✕</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showRtlModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-semibold text-white rounded-lg" style="background:#2451a8" wire:loading.attr="disabled" wire:target="saveRtl">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    @include('livewire.ami.temuan._dok-picker', ['title' => 'Pilih dari Dokumen — Pendukung RTL', 'showProp' => 'showRtlDocPicker', 'searchProp' => 'rtlDocSearch', 'closeMethod' => 'tutupRtlDocPicker', 'toggleMethod' => 'toggleRtlDocPilih', 'library' => $rtlDocLibrary, 'selectedIds' => $rtl_pilih_ids])
    @include('livewire.ami.temuan._dok-picker', ['title' => 'Pilih dari Dokumen — Bukti Perbaikan', 'showProp' => 'showBuktiDocPicker', 'searchProp' => 'buktiDocSearch', 'closeMethod' => 'tutupBuktiDocPicker', 'toggleMethod' => 'toggleBuktiDocPilih', 'library' => $buktiDocLibrary, 'selectedIds' => $bukti_pilih_ids])

    {{-- Modal: Tandai Selesai + Upload Bukti (closing) --}}
    <div x-data x-show="$wire.showRealizeModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
        <div class="absolute inset-0 bg-black/50" @click="$wire.showRealizeModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-800">Tandai Selesai &amp; Upload Bukti</h3>
                <button @click="$wire.showRealizeModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveRealize" class="px-6 py-5 space-y-4">
                <p class="text-xs text-slate-500">Lampirkan bukti perbaikan (wajib). Setelah ini, status menunggu <strong>verifikasi auditor</strong> untuk closing.</p>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Uraian Hasil Realisasi <span class="text-red-500">*</span></label>
                    <textarea wire:model="realize_hasil" rows="3" placeholder="Jelaskan tindakan perbaikan yang telah dilaksanakan…"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y @error('realize_hasil') border-red-400 @enderror"></textarea>
                    @error('realize_hasil') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Bukti Perbaikan <span class="text-red-500">*</span> <span class="text-slate-400 font-normal">(bisa lebih dari satu)</span></label>
                    <input wire:model="realize_files" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg"
                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700">
                    <p class="mt-1 text-[11px] text-slate-400">PDF/Word/Excel/Gambar, maks 25MB per berkas.</p>
                    <div wire:loading wire:target="realize_files" class="mt-1 text-xs text-blue-600">Mengunggah…</div>
                    @if($realize_files)<p class="mt-1 text-xs text-slate-500">{{ count($realize_files) }} berkas siap disimpan.</p>@endif
                    <div class="mt-2">
                        <button type="button" wire:click="openBuktiDocPicker" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="border:1px solid #E4E2DB;color:#2451a8;background:#fff;">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Pilih dari Dokumen
                        </button>
                        @if($buktiDocPilihan->count())
                        <ul class="mt-2 space-y-1">
                            @foreach($buktiDocPilihan as $doc)
                            <li class="flex items-center justify-between gap-2 text-xs bg-green-50 border border-green-100 rounded-lg px-2.5 py-1.5">
                                <span class="truncate text-green-800 min-w-0 flex-1">{{ $doc->nama }}</span>
                                <button type="button" wire:click="batalBuktiDocPilih({{ $doc->id }})" class="text-red-500 hover:text-red-700 flex-shrink-0 font-bold" title="Batal pilih">✕</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                    @error('realize_files.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    @error('realize_files') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" @click="$wire.showRealizeModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-5 py-2 text-sm font-semibold text-white rounded-lg" style="background:#16a34a" wire:loading.attr="disabled" wire:target="saveRealize,realize_files">
                        <span wire:loading.remove wire:target="saveRealize">Simpan &amp; Tandai Selesai</span>
                        <span wire:loading wire:target="saveRealize">Menyimpan…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
