<div class="w-full">
    @section('title', 'Matriks Penilaian LAM')

    {{-- Header --}}
    <div class="mb-5 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color:#DD650F;">
                <span style="width:14px;height:1px;background:#F47920;display:inline-block;"></span> Akreditasi
            </span>
            <h1 class="mt-1.5 text-2xl font-bold" style="color:#0E1F33;">Matriks Penilaian LAM</h1>
            <p class="text-sm mt-1" style="color:#5B6B7E;">Atur metode, formula, satuan &amp; ambang skor tiap indikator sesuai matriks resmi lembaga akreditasi.</p>
        </div>
        <div class="flex items-center gap-2">
            <select wire:model.live="instrumentId" class="px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white w-full sm:w-auto">
                @foreach($instruments as $i)<option value="{{ $i->id }}">{{ $i->nama }}</option>@endforeach
            </select>
            @can('akreditasi.manage')
            <button wire:click="hitungUlang" wire:loading.attr="disabled" wire:target="hitungUlang"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-white text-sm font-semibold whitespace-nowrap disabled:opacity-60" style="background:#2451a8">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span wire:loading.remove wire:target="hitungUlang">Hitung Ulang Skor</span>
                <span wire:loading wire:target="hitungUlang">Menghitung…</span>
            </button>
            @endcan
        </div>
    </div>

    @if($flash)
    <div class="mb-4 px-4 py-2.5 rounded-lg text-sm" style="background:#dcfce7;color:#166534;border:1px solid #bbf7d0;">{{ $flash }}</div>
    @endif

    @php
        $fmtA = function($a){
            if(empty($a)) return '—';
            $t = $a['tipe'] ?? 'tangga';
            if($t==='rentang') return 'Rentang '.($a['ideal_min']??0).'–'.($a['ideal_max']??0).' (skor '.($a['skor']??4).')';
            if($t==='linear') return 'Linear '.(($a['arah']??'naik')==='turun'?'≤':'≥').' '.($a['batas']??0).' (skor '.($a['skor']??4).')';
            $b = collect($a['bands']??[])->sortByDesc('skor')->first();
            return 'Tangga '.(($a['arah']??'naik')==='turun'?'≤':'≥').' '.($b['batas']??0).' (skor '.($b['skor']??4).')';
        };
        $metodeLabel = ['auto_lkps'=>'LKPS','auto_standar'=>'Standar Mutu (Monev)','auto_sasaran'=>'Sasaran','auto_iku'=>'IKU Renstra','auto_tracer'=>'Tracer','rubrik'=>'Rubrik/Manual','kualitatif'=>'Kualitatif biner (LAMEMBA)'];
    @endphp

    <div class="space-y-5">
        @forelse($criterias as $krit)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100" style="background:#f8fafc">
                <h3 class="text-sm font-bold text-slate-700">{{ $krit->kode }}. {{ $krit->nama }}</h3>
            </div>
            <div class="divide-y divide-slate-50">
                @foreach($krit->indicators as $ind)
                <div class="px-5 py-3" wire:key="ind-{{ $ind->id }}">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{{ $ind->kode }}</span>
                                <span class="text-sm font-medium text-slate-800">{{ $ind->nama }}</span>
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                <span class="font-semibold" style="color:#2451a8">{{ $metodeLabel[$ind->metode_skor] ?? $ind->metode_skor }}</span>
                                @if($ind->metode_skor === 'auto_lkps')
                                    · target {{ $fmtA($ind->lkps_ambang) }}
                                    @if($ind->satuan) · {{ $ind->satuan }}@endif
                                    @if($ind->formula) · <span class="font-mono">{{ \Illuminate\Support\Str::limit($ind->formula, 40) }}</span>@endif
                                @endif
                                @if($ind->metode_skor === 'auto_standar')
                                    · {{ $ind->standar_mapping_count }} standar tertaut
                                    @if($ind->standar_mapping_count === 0)<span class="text-amber-600 font-semibold"> (belum ada, akan pending)</span>@endif
                                @endif
                                @if($ind->metode_skor === 'auto_sasaran')
                                    · {{ $ind->sasaran_mapping_count }} butir Renop tertaut
                                    @if($ind->sasaran_mapping_count === 0)<span class="text-amber-600 font-semibold"> (belum ada, akan pending)</span>@endif
                                @endif
                                @if($ind->metode_skor === 'auto_iku')
                                    · {{ $ind->iku_mapping_count }} IKU tertaut
                                    @if($ind->iku_mapping_count === 0)<span class="text-amber-600 font-semibold"> (belum ada, akan pending)</span>@endif
                                @endif
                                @if($ind->metode_skor === 'kualitatif' && $ind->standar_mapping_count > 0)
                                    · {{ $ind->standar_mapping_count }} standar terkait <span class="text-slate-400">(referensi, tak pengaruhi skor)</span>
                                @endif
                            </div>
                        </div>
                        @can('akreditasi.manage')
                        <button wire:click="edit({{ $ind->id }})"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 text-slate-600 hover:bg-slate-50 whitespace-nowrap self-start">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Edit
                        </button>
                        @endcan
                    </div>

                    {{-- Panel edit inline --}}
                    @if($editId === $ind->id)
                    <div class="mt-3 rounded-lg border border-blue-200 p-4" style="background:#f8fafc">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Metode Penilaian</label>
                                <select wire:model.live="e_metode" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                                    @foreach(\App\Livewire\Akreditasi\Matriks\Editor::METODE as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Satuan</label>
                                <input wire:model="e_satuan" type="text" placeholder="%, rasio, judul, juta…" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                        </div>

                        @if($e_metode === 'auto_lkps')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Formula (kode metrik LKPS)</label>
                                <input wire:model="e_formula" type="text" placeholder="mis. JML_DOSEN_S3 / JML_DOSEN_TETAP * 100" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                                @error('e_formula') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Rentang tahun</label>
                                <input wire:model="e_rentang" type="number" min="1" max="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Offset tahun</label>
                                <input wire:model="e_offset" type="number" min="0" max="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Tipe ambang</label>
                                <select wire:model.live="e_tipe" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                                    <option value="tangga">Tangga (bertingkat)</option>
                                    <option value="rentang">Rentang ideal</option>
                                    <option value="linear">Linear</option>
                                </select>
                            </div>
                        </div>

                        {{-- Ambang: TANGGA --}}
                        @if($e_tipe === 'tangga')
                        <div class="mt-3">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-600">Ambang bertingkat</label>
                                <select wire:model="e_arah" class="px-2 py-1 border border-slate-300 rounded text-xs bg-white">
                                    <option value="naik">Makin besar makin baik (≥)</option>
                                    <option value="turun">Makin kecil makin baik (≤)</option>
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                @foreach($e_bands as $i => $b)
                                <div class="flex items-center gap-2" wire:key="band-{{ $i }}">
                                    <span class="text-xs text-slate-500 w-12">Skor</span>
                                    <input wire:model="e_bands.{{ $i }}.skor" type="number" min="0" max="4" class="w-16 px-2 py-1.5 border border-slate-300 rounded text-sm">
                                    <span class="text-xs text-slate-500">{{ $e_arah === 'turun' ? 'bila ≤' : 'bila ≥' }}</span>
                                    <input wire:model="e_bands.{{ $i }}.batas" type="number" step="any" class="w-28 px-2 py-1.5 border border-slate-300 rounded text-sm">
                                    <button wire:click="removeBand({{ $i }})" class="text-red-500 hover:text-red-700 text-xs">Hapus</button>
                                </div>
                                @endforeach
                            </div>
                            <button wire:click="addBand" class="mt-2 text-xs font-semibold text-blue-600 hover:text-blue-800">+ Tambah tingkat</button>
                        </div>
                        @endif

                        {{-- Ambang: RENTANG --}}
                        @if($e_tipe === 'rentang')
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-3">
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Ideal min</label><input wire:model="e_ideal_min" type="number" step="any" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm"></div>
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Ideal maks</label><input wire:model="e_ideal_max" type="number" step="any" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm">@error('e_ideal_max')<p class="text-[10px] text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Nol bawah</label><input wire:model="e_nol_bawah" type="number" step="any" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm"></div>
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Nol atas</label><input wire:model="e_nol_atas" type="number" step="any" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm"></div>
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Skor penuh</label><input wire:model="e_skor" type="number" min="1" max="4" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm"></div>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Skor penuh bila nilai di rentang ideal; menurun linear ke luar (0 di batas nol).</p>
                        @endif

                        {{-- Ambang: LINEAR --}}
                        @if($e_tipe === 'linear')
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Arah</label>
                                <select wire:model="e_arah" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm bg-white"><option value="naik">≥ (naik)</option><option value="turun">≤ (turun)</option></select>
                            </div>
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Batas skor penuh</label><input wire:model="e_batas" type="number" step="any" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm"></div>
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Skor penuh</label><input wire:model="e_skor" type="number" min="1" max="4" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm"></div>
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Dasar nilai</label><input wire:model="e_dasar_nilai" type="number" step="any" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm"></div>
                            <div><label class="block text-xs font-semibold text-slate-600 mb-1">Dasar skor</label><input wire:model="e_dasar_skor" type="number" step="any" class="w-full px-2 py-1.5 border border-slate-300 rounded text-sm"></div>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Skor penuh saat mencapai batas; interpolasi linear dari (dasar nilai, dasar skor) ke (batas, skor penuh).</p>
                        @endif
                        @endif

                        {{-- Mapping Standar Mutu (auto_standar = dipakai hitung skor; kualitatif = referensi auditor, LAMEMBA) --}}
                        @if(in_array($e_metode, ['auto_standar', 'kualitatif']))
                        <div class="mt-3">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">
                                Standar Mutu terkait
                                @if($e_metode === 'auto_standar')
                                    (skor dirata-rata dari status Monev-nya)
                                @else
                                    <span class="text-slate-400 font-normal">— referensi bantu auditor saat menilai di menu Capaian, TAK mempengaruhi skor (penilaian tetap manual)</span>
                                @endif
                            </label>
                            <input wire:model.live.debounce.300ms="e_standarSearch" type="text" placeholder="Cari kode/nama standar…"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm mb-2">
                            <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100 bg-white">
                                @forelse($standarOptions as $std)
                                <label class="flex items-start gap-2 px-3 py-2 text-xs hover:bg-slate-50 cursor-pointer">
                                    <input type="checkbox" wire:click="toggleStandarMapping({{ $std->id }})"
                                        @checked(in_array($std->id, $e_standar_ids)) class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                    <span><span class="font-semibold text-slate-700">{{ $std->kode }}</span> — {{ $std->nama }}</span>
                                </label>
                                @empty
                                <p class="text-xs text-slate-400 italic px-3 py-3">Tidak ada standar cocok.</p>
                                @endforelse
                            </div>
                            @if($e_metode === 'auto_standar')
                            <div class="grid grid-cols-2 gap-3 mt-3">
                                <div><label class="block text-xs font-semibold text-slate-600 mb-1">Rentang tahun</label><input wire:model="e_rentang" type="number" min="1" max="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"></div>
                                <div><label class="block text-xs font-semibold text-slate-600 mb-1">Offset tahun</label><input wire:model="e_offset" type="number" min="0" max="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"></div>
                            </div>
                            @endif
                        </div>
                        @endif

                        {{-- Mapping Sasaran Mutu / butir Renop (auto_sasaran) --}}
                        @if($e_metode === 'auto_sasaran')
                        <div class="mt-3">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Butir Renop (Sasaran Mutu) terkait (skor dari rata-rata realisasi/target)</label>
                            <input wire:model.live.debounce.300ms="e_sasaranSearch" type="text" placeholder="Cari judul butir, nama unit, atau nama Renop…"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm mb-2">
                            <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100 bg-white">
                                @forelse($sasaranOptions as $sm)
                                <label class="flex items-start gap-2 px-3 py-2 text-xs hover:bg-slate-50 cursor-pointer">
                                    <input type="checkbox" wire:click="toggleSasaranMapping({{ $sm->id }})"
                                        @checked(in_array($sm->id, $e_sasaran_ids)) class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                    <span>
                                        <span class="font-semibold text-slate-700">{{ $sm->judul }}</span>
                                        <span class="block text-slate-400">{{ $sm->renop?->unitKerja?->nama_unit }} · {{ $sm->renop?->nama }}</span>
                                        @php
                                            $smStdIds = array_unique(array_merge($sm->standar_mutu_id ? [$sm->standar_mutu_id] : [], $sm->related_standar_mutu_ids ?? []));
                                        @endphp
                                        @if(!empty($smStdIds))
                                        <span class="block mt-0.5">
                                            @foreach($smStdIds as $stdId)
                                            @php $stdRef = $sasaranStandarMap->get($stdId); @endphp
                                            @if($stdRef)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-violet-50 text-violet-600 mr-1">{{ $stdRef->kode }}</span>
                                            @endif
                                            @endforeach
                                        </span>
                                        @endif
                                    </span>
                                </label>
                                @empty
                                <p class="text-xs text-slate-400 italic px-3 py-3">Tidak ada butir Renop cocok.</p>
                                @endforelse
                            </div>
                            <div class="grid grid-cols-2 gap-3 mt-3">
                                <div><label class="block text-xs font-semibold text-slate-600 mb-1">Rentang tahun</label><input wire:model="e_rentang" type="number" min="1" max="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"></div>
                                <div><label class="block text-xs font-semibold text-slate-600 mb-1">Offset tahun</label><input wire:model="e_offset" type="number" min="0" max="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"></div>
                            </div>
                        </div>
                        @endif

                        {{-- Mapping IKU Renstra (auto_iku) --}}
                        @if($e_metode === 'auto_iku')
                        <div class="mt-3">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">IKU Renstra terkait (skor dari rata-rata capaian/target tahunan)</label>
                            <input wire:model.live.debounce.300ms="e_ikuSearch" type="text" placeholder="Cari nama IKU atau nama Renstra…"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm mb-2">
                            <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100 bg-white">
                                @forelse($ikuOptions as $iku)
                                <label class="flex items-start gap-2 px-3 py-2 text-xs hover:bg-slate-50 cursor-pointer">
                                    <input type="checkbox" wire:click="toggleIkuMapping({{ $iku->id }})"
                                        @checked(in_array($iku->id, $e_iku_ids)) class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                    <span>
                                        <span class="font-semibold text-slate-700">{{ $iku->nama }}</span>
                                        <span class="block text-slate-400">{{ $iku->sasaranStrategis?->renstra?->nama }}</span>
                                    </span>
                                </label>
                                @empty
                                <p class="text-xs text-slate-400 italic px-3 py-3">Tidak ada IKU cocok.</p>
                                @endforelse
                            </div>
                            <div class="grid grid-cols-2 gap-3 mt-3">
                                <div><label class="block text-xs font-semibold text-slate-600 mb-1">Rentang tahun</label><input wire:model="e_rentang" type="number" min="1" max="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"></div>
                                <div><label class="block text-xs font-semibold text-slate-600 mb-1">Offset tahun</label><input wire:model="e_offset" type="number" min="0" max="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"></div>
                            </div>
                        </div>
                        @endif

                        <div class="flex items-center gap-2 mt-4">
                            <button wire:click="save" wire:loading.attr="disabled" wire:target="save"
                                class="px-3 py-1.5 rounded-lg text-white text-sm font-semibold" style="background:#16a34a">Simpan</button>
                            <button wire:click="saveAndRecompute" wire:loading.attr="disabled" wire:target="saveAndRecompute"
                                class="px-3 py-1.5 rounded-lg text-white text-sm font-semibold" style="background:#2451a8">Simpan &amp; Hitung Ulang</button>
                            <button wire:click="cancel" class="px-3 py-1.5 rounded-lg text-sm font-semibold border border-slate-200 text-slate-600 hover:bg-slate-50">Batal</button>
                        </div>
                    </div>
                    @endif
                </div>
                @endforeach
                @if($krit->indicators->isEmpty())
                <div class="px-5 py-3 text-sm text-slate-400">Belum ada indikator.</div>
                @endif
            </div>
        </div>
        @empty
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-400">Pilih instrumen untuk melihat indikatornya.</div>
        @endforelse
    </div>
</div>
