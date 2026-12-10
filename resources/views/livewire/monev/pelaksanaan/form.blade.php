<div>
    @section('title', $pelaksanaan ? 'Edit Data Monev' : 'Catat Capaian')
    @section('breadcrumb')
        <span class="text-slate-400">Monev</span>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('monev.pelaksanaan.index', ['periode' => $monev_periode_id]) }}" class="text-slate-400 hover:text-slate-600">Pelaksanaan</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="font-medium text-slate-600">{{ $pelaksanaan ? 'Edit' : 'Catat' }}</span>
    @endsection

    <div class="mb-4">
        <a href="{{ route('monev.pelaksanaan.index', ['periode' => $monev_periode_id]) }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Monev
        </a>
    </div>

    <div class="mb-6">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#2451a8">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10"/></svg>
            </div>
            <span class="text-xs font-bold tracking-widest uppercase" style="color:#f07820">Monitoring & Evaluasi</span>
        </div>
        <h1 class="text-xl font-bold text-slate-800">{{ $pelaksanaan ? 'Edit Data Monev' : 'Catat Capaian Indikator' }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">Status capaian + persentase dihitung otomatis dari target vs capaian.</p>
    </div>

    <form wire:submit="save">
        {{-- Ringkasan error: tampilkan semua pesan (validasi & penolakan) agar tak gagal-simpan senyap --}}
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-5 py-4">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-red-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    <div>
                        <p class="text-sm font-semibold text-red-700">Belum bisa disimpan</p>
                        <ul class="mt-1 space-y-0.5 text-sm text-red-600 list-disc list-inside">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-1 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #2451a8">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold" style="color:#2451a8">Konteks Monev</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Periode Monev <span class="text-red-500">*</span></label>
                            <select wire:model="monev_periode_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('monev_periode_id') border-red-400 @enderror">
                                <option value="">-- Pilih Periode --</option>
                                @foreach($periodes as $p) <option value="{{ $p->id }}">{{ $p->nama }}</option> @endforeach
                            </select>
                            @error('monev_periode_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Unit Kerja <span class="text-red-500">*</span></label>
                            <select wire:model.live="unit_kerja_id" @disabled(!auth()->user()->isInstitutionalManager()) class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm disabled:bg-slate-100 disabled:text-slate-500 @error('unit_kerja_id') border-red-400 @enderror">
                                <option value="">-- Pilih Unit --</option>
                                @foreach($unitKerjas as $uk) <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option> @endforeach
                            </select>
                            @unless(auth()->user()->isInstitutionalManager())<p class="mt-1 text-[11px] text-slate-400">Otomatis atas nama unit kerja Anda.</p>@endunless
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Monev <span class="text-red-500">*</span></label>
                            <input wire:model="tanggal_monev" type="date" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Standar Terkait</label>
                            <select wire:model.live="standar_mutu_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('standar_mutu_id') border-red-400 @enderror">
                                <option value="">-- Opsional --</option>
                                @foreach($standars as $s)
                                <option value="{{ $s->id }}">{{ $s->kode }} · {{ Str::limit($s->nama, 35) }}</option>
                                @endforeach
                            </select>
                            @error('standar_mutu_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            @if($standars->isEmpty())
                            <p class="mt-1 text-[11px] text-amber-600">Belum ada standar dengan unit ini sebagai <strong>PIC Pelaksanaan</strong>. Tetapkan PIC standar dulu di menu Standar Mutu.</p>
                            @else
                            <p class="mt-1 text-[11px] text-slate-400">Hanya standar yang unit ini menjadi PIC Pelaksanaan-nya.</p>
                            @endif
                        </div>
                        @if($standar_mutu_id && $renopTerkait->isNotEmpty())
                        <div class="p-3 rounded-lg bg-violet-50 border border-violet-100">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-violet-700 mb-1.5">Program Renop terkait standar ini (referensi)</p>
                            <ul class="space-y-1">
                                @foreach($renopTerkait as $r)
                                <li class="text-xs text-slate-600">
                                    <a href="{{ route('perencanaan.renop.show', $r->renop_id) }}" target="_blank" class="font-medium text-violet-700 hover:underline">{{ $r->renop?->nama }}</a>
                                    — {{ $r->judul }}
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                        @if($standar_mutu_id)
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Indikator Standar</label>
                            <select wire:model.live="standar_indikator_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('standar_indikator_id') border-red-400 @enderror">
                                <option value="">-- Pilih indikator (auto-isi target) --</option>
                                @foreach($indikators as $ind)
                                @php $terisi = in_array((int) $ind->id, $indikatorTerisi ?? [], true); @endphp
                                <option value="{{ $ind->id }}" @disabled($terisi) @if($terisi) style="color:#94a3b8;background:#f1f5f9;" @endif>
                                    {{ $ind->nama }} ({{ $ind->targetLabel() }}){{ $terisi ? ' — sudah diisi' : '' }}
                                </option>
                                @endforeach
                            </select>
                            @error('standar_indikator_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            @if($indikators->isEmpty())
                            <p class="mt-1 text-[11px] text-amber-600">Standar ini belum memiliki indikator. Lengkapi indikator di menu Standar Mutu.</p>
                            @else
                            <p class="mt-1 text-[11px] text-slate-400">Memilih indikator otomatis mengisi nama indikator, target &amp; satuan dari Penetapan. Indikator <span class="text-slate-400">redup/abu</span> sudah diisi capaiannya di periode ini.</p>
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="lg:col-span-2 space-y-5">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #f07820">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#fff4ec"><h3 class="text-sm font-bold" style="color:#f07820">Indikator & Capaian</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Indikator <span class="text-red-500">*</span></label>
                            <input wire:model="indikator" type="text" placeholder="cth. Rasio dosen-mahasiswa"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm @error('indikator') border-red-400 @enderror">
                            @error('indikator') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            <p class="mt-1 text-[11px] text-slate-400">Terisi otomatis bila memilih Indikator Standar di atas; boleh disunting untuk indikator non-standar.</p>
                        </div>
                        @if($jenis_capaian === 'dokumen')
                        {{-- Indikator dokumen: target teks (ketersediaan/kelengkapan) --}}
                        <div class="p-3 rounded-lg bg-blue-50 border border-blue-100">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-blue-700 mb-1">Target — ketersediaan/kelengkapan dokumen</p>
                            <p class="text-sm text-slate-700">{{ $target_teks ?: '—' }}</p>
                        </div>
                        <p class="text-[11px] text-amber-600">Wajib unggah <strong>bukti dokumen</strong> di bawah sebagai dasar penilaian.</p>
                        @elseif($jenis_capaian === 'huruf')
                        {{-- Indikator huruf: target huruf + capaian pilihan A–E --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="p-3 rounded-lg bg-blue-50 border border-blue-100">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-blue-700 mb-1">Target — nilai huruf</p>
                                <p class="text-sm text-slate-700 font-semibold">{{ $target_huruf ?: '—' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Capaian (Huruf)</label>
                                <select wire:model.live="capaian_huruf" class="w-full px-3 py-2 border border-green-300 rounded-lg text-sm bg-green-50">
                                    <option value="">-- Pilih --</option>
                                    @foreach(['A','B','C','D','E'] as $hrf)<option value="{{ $hrf }}">{{ $hrf }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        @if($target_huruf && $capaian_huruf)
                        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                            <p class="text-xs text-slate-500">Perbandingan: capaian <strong>{{ $capaian_huruf }}</strong> terhadap target <strong>{{ $target_huruf }}</strong> — sebagai bahan pertimbangan penilaian.</p>
                        </div>
                        @endif
                        @else
                        @if($this->lkpsTersedia())
                        <div class="flex items-center justify-between p-2.5 rounded-lg border" style="background-color:#eff6ff;border-color:#bfdbfe;">
                            <p class="text-xs" style="color:#1d4ed8;">Ada data LKPS (SISTER/PDDikti) live utk prodi ini — bisa dipakai sbg sumber capaian & bukti.</p>
                            <button type="button" wire:click="openLkpsModal" class="flex-shrink-0 ml-3 flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border" style="border-color:#2451a8;color:#2451a8;background:white;">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Pilih dari LKPS
                            </button>
                        </div>
                        @endif
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Target</label>
                                <input wire:model="target" type="number" step="0.01" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Capaian</label>
                                <input wire:model="capaian" type="number" step="0.01" class="w-full px-3 py-2 border border-green-300 rounded-lg text-sm bg-green-50">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Satuan</label>
                                <input wire:model="satuan" type="text" placeholder="%, orang..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>
                        @if($target && $capaian)
                        @php $pct = $target > 0 ? round(($capaian / $target) * 100, 2) : 0; @endphp
                        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                            <p class="text-xs text-slate-500">Persentase capaian: <strong>{{ $pct }}%</strong> · Deviasi: <strong>{{ $capaian - $target }}</strong> — sebagai bahan pertimbangan.</p>
                        </div>
                        @endif
                        @endif

                        {{-- Status Pemenuhan: DIPILIH MANUAL (4 kategori + belum dinilai), berlaku semua jenis --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status Pemenuhan <span class="text-red-500">*</span></label>
                            <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                                @foreach(['memenuhi'=>['#16a34a','#dcfce7','Memenuhi'], 'melampaui'=>['#0d9488','#ccfbf1','Melampaui'], 'belum_memenuhi'=>['#f07820','#fff4ec','Belum Memenuhi'], 'menyimpang'=>['#dc2626','#fee2e2','Menyimpang'], 'belum_dinilai'=>['#64748b','#f1f5f9','Belum Dinilai']] as $val => $opt)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="status_pilih" value="{{ $val }}" class="sr-only peer">
                                    <div class="px-2 py-2 rounded-lg border-2 text-center text-xs font-semibold"
                                        style="border-color:{{ $status_pilih === $val ? $opt[0] : '#e2e8f0' }};background:{{ $status_pilih === $val ? $opt[1] : '#fff' }};color:{{ $status_pilih === $val ? $opt[0] : '#64748b' }}">{{ $opt[2] }}</div>
                                </label>
                                @endforeach
                            </div>
                            @error('status_pilih') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            <p class="mt-1 text-[11px] text-slate-400">Dipilih manual sesuai penilaian; angka capaian di atas sebagai pendukung. <strong>Menyimpang</strong> untuk hasil yang menyimpang dari standar/rencana.</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" style="border-left:4px solid #64748b">
                    <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc"><h3 class="text-sm font-bold text-slate-700">Analisis & Tindak Lanjut</h3></div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Analisis Capaian</label>
                            <textarea wire:model="analisis" rows="3" placeholder="Interpretasi hasil capaian, faktor pendukung..."
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kendala</label>
                            <textarea wire:model="kendala" rows="2" placeholder="Hambatan yang dihadapi..."
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Rencana Perbaikan</label>
                            <textarea wire:model="rencana_perbaikan" rows="3" placeholder="Tindakan korektif/perbaikan periode berikutnya..."
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm resize-y"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Bukti Pendukung <span class="text-slate-400 font-normal">(boleh lebih dari satu)</span></label>

                            {{-- Bukti yang sudah terunggah (saat edit) --}}
                            @if($pelaksanaan && $pelaksanaan->buktiDokumens->count())
                            <ul class="mb-2 space-y-1.5">
                                @foreach($pelaksanaan->buktiDokumens as $b)
                                <li class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg" style="border:1px solid #E4E2DB;background:#fbfaf7;">
                                    <a href="{{ asset('storage/'.$b->file_path) }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 text-xs font-medium" style="color:#2451a8;" title="{{ $b->namaFileTampil() }}">
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span class="truncate">{{ $b->namaFileTampil() }}</span>
                                        <span class="text-[10px] text-slate-400 flex-shrink-0">{{ $b->fileSizeFormatted() }}</span>
                                    </a>
                                    <button type="button" wire:click="deleteBukti({{ $b->id }})" wire:confirm="Hapus bukti ini?" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </li>
                                @endforeach
                            </ul>
                            @endif

                            <input wire:model="bukti_files" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg"
                                class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700">
                            <p class="mt-1 text-xs text-slate-400">PDF/Word/Excel/Gambar · maks 25MB per berkas · <strong>total maks 30MB</strong>.</p>
                            <p class="mt-1 text-[11px] text-slate-500">📄 Ukuran PDF besar? Kompres dulu di
                                <a href="https://www.ilovepdf.com/compress_pdf" target="_blank" rel="noopener" class="font-semibold underline" style="color:#2451a8;">ilovepdf.com/compress_pdf</a>.
                            </p>
                            @error('bukti_files')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            @error('bukti_files.*')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            <div wire:loading wire:target="bukti_files" class="mt-1 text-xs text-blue-600">Mengunggah…</div>

                            {{-- Atau ambil dari pustaka Dokumen --}}
                            <div class="mt-2 flex items-center gap-2">
                                <span class="text-[11px] text-slate-400">atau</span>
                                <button type="button" wire:click="openDokumenPicker" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold" style="background:#eff4ff;color:#2451a8;border:1px solid #d7e3fa;">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    Pilih dari Dokumen
                                </button>
                            </div>

                            {{-- Dokumen pustaka yang dipilih (akan dilampirkan saat simpan) --}}
                            @if($pilihanDokumens->count())
                            <ul class="mt-2 space-y-1.5">
                                @foreach($pilihanDokumens as $p)
                                <li class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg" style="border:1px dashed #c7d7f5;background:#f8faff;">
                                    <span class="flex items-center gap-2 min-w-0 text-xs" style="color:#1d4ed8;">
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span class="truncate font-medium">{{ \Illuminate\Support\Str::limit($p->nama, 40) }}</span>
                                        <span class="text-[10px] text-slate-400 flex-shrink-0">dari pustaka</span>
                                    </span>
                                    <button type="button" wire:click="batalPilihanDokumen({{ $p->id }})" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Batal pilih">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </li>
                                @endforeach
                            </ul>
                            @endif

                            {{-- Bukti tautan website --}}
                            <div class="mt-3 pt-3" style="border-top:1px dashed #EEECE4;">
                                <label class="block text-xs font-semibold text-slate-500 mb-1.5">🔗 Tautan Website (opsional)</label>
                                @if(count($bukti_links))
                                <ul class="mb-2 space-y-1.5">
                                    @foreach($bukti_links as $i => $lnk)
                                    <li class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg" style="border:1px solid #E4E2DB;background:#fbfaf7;">
                                        <a href="{{ $lnk }}" target="_blank" rel="noopener" class="flex items-center gap-2 min-w-0 text-xs font-medium" style="color:#2451a8;" title="{{ $lnk }}">
                                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101M10.172 13.828a4 4 0 005.656 0l4-4a4 4 0 10-5.656-5.656l-1.1 1.1"/></svg>
                                            <span class="truncate">{{ $lnk }}</span>
                                        </a>
                                        <button type="button" wire:click="hapusLink({{ $i }})" class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0" title="Hapus tautan">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </li>
                                    @endforeach
                                </ul>
                                @endif
                                <div class="flex items-center gap-2">
                                    <input wire:model="link_baru" wire:keydown.enter.prevent="tambahLink" type="url" placeholder="https://contoh.com/bukti"
                                        class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                    <button type="button" wire:click="tambahLink" class="inline-flex items-center gap-1 px-3 py-2 rounded-lg text-xs font-semibold text-white flex-shrink-0" style="background:#2451a8;">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        Tambah
                                    </button>
                                </div>
                                @error('link_baru')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <a href="{{ route('monev.pelaksanaan.index', ['periode' => $monev_periode_id]) }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</a>
            <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-lg" style="background-color:#2451a8" wire:loading.attr="disabled" wire:target="save,bukti_files">
                <span wire:loading.remove wire:target="save">{{ $pelaksanaan ? 'Simpan Perubahan' : 'Simpan Capaian' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>

    {{-- Modal: Pilih dari pustaka Dokumen --}}
    @if($showDokumenPicker)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(14,31,51,.45)">
        <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[85vh] flex flex-col shadow-2xl">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Pilih dari Dokumen</h3>
                <button type="button" wire:click="$set('showDokumenPicker', false)" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="px-6 py-3 border-b border-slate-100">
                <div class="relative">
                    <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input wire:model.live.debounce.300ms="dokumenSearch" type="text" placeholder="Cari nama atau nomor dokumen…" class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
            </div>
            <div class="flex-1 overflow-y-auto px-6 py-3 space-y-1.5">
                @forelse($dokumenLibrary as $doc)
                @php $dipilih = in_array($doc->id, $pilihan_dokumen_ids); @endphp
                <button type="button" wire:click="toggleDokumenPilihan({{ $doc->id }})"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-left transition-colors {{ $dipilih ? '' : 'hover:bg-slate-50' }}"
                        style="border:1px solid {{ $dipilih ? '#2451a8' : '#E4E2DB' }};{{ $dipilih ? 'background:#eff4ff;' : '' }}">
                    <span class="w-5 h-5 rounded flex items-center justify-center flex-shrink-0" style="{{ $dipilih ? 'background:#2451a8;' : 'border:1.5px solid #cbd5e1;' }}">
                        @if($dipilih)<svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>@endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium truncate" style="color:#0E1F33;">{{ $doc->nama }}</div>
                        <div class="text-[11px] truncate" style="color:#2451a8;" title="{{ $doc->namaFileTampil() }}">🗎 {{ $doc->namaFileTampil() }}</div>
                        <div class="text-[11px] text-slate-400 flex items-center gap-2">
                            <span class="uppercase font-semibold">{{ $doc->fileExtension() }}</span>
                            <span>{{ $doc->fileSizeFormatted() }}</span>
                            @if($doc->unitKerja)<span>· {{ $doc->unitKerja->nama_unit }}</span>@endif
                        </div>
                    </div>
                    <a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" rel="noopener" onclick="event.stopPropagation()" class="text-[11px] font-semibold flex-shrink-0" style="color:#2451a8;">Lihat</a>
                </button>
                @empty
                <p class="text-center text-sm text-slate-400 py-10">{{ $dokumenSearch ? 'Tidak ada dokumen yang cocok.' : 'Belum ada dokumen di pustaka.' }}</p>
                @endforelse
            </div>
            <div class="px-6 py-3 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-500">{{ count($pilihan_dokumen_ids) }} dokumen dipilih</span>
                <button type="button" wire:click="$set('showDokumenPicker', false)" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8;">Selesai</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Modal: Pilih sumber data LKPS --}}
    @if($showLkpsModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(14,31,51,.45)">
        <div class="bg-white rounded-2xl w-full max-w-lg max-h-[85vh] flex flex-col shadow-2xl">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Pilih Sumber Data LKPS</h3>
                <button type="button" wire:click="$set('showLkpsModal', false)" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto px-6 py-4 space-y-5">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">1. Isi capaian otomatis dari metrik (opsional)</p>
                    <div class="space-y-1.5 max-h-48 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
                        @forelse($this->lkpsMetrikTersedia() as $m)
                        <button type="button" wire:click="pilihLkpsMetrik({{ $m['id'] }})"
                                class="w-full flex items-center justify-between px-3 py-2 text-left hover:bg-slate-50 {{ $lkpsMetricId === $m['id'] ? 'bg-blue-50' : '' }}">
                            <span class="text-sm text-slate-700">{{ $m['nama'] }}</span>
                            <span class="text-sm font-semibold" style="color:#2451a8;">{{ $m['nilai'] }} {{ $m['satuan'] }}</span>
                        </button>
                        @empty
                        <p class="text-center text-xs text-slate-400 py-4">Belum ada data LKPS terisi utk prodi/tahun ini.</p>
                        @endforelse
                    </div>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">2. Lampirkan tabel LKPS sbg bukti (opsional)</p>
                    <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
                        @foreach($this->lkpsTablesTersedia() as [$sheet, $judul, $sumber, $auto])
                        <label class="flex items-start gap-2 px-3 py-2 text-sm hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" wire:model="lkpsBuktiSheets" value="{{ $sheet }}" class="mt-0.5 rounded border-slate-300">
                            <span><span class="font-medium text-slate-700">{{ $judul }}</span><span class="block text-xs text-slate-400">{{ $sumber }}</span></span>
                        </label>
                        @endforeach
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400">PDF di-generate otomatis dari data live & dilampirkan sbg bukti saat capaian ini disimpan.</p>
                </div>
            </div>
            <div class="px-6 py-3 border-t border-slate-100 flex justify-end">
                <button type="button" wire:click="$set('showLkpsModal', false)" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" style="background:#2451a8;">Selesai</button>
            </div>
        </div>
    </div>
    @endif
</div>
